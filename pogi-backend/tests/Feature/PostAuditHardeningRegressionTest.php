<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class PostAuditHardeningRegressionTest extends TestCase
{
    use DatabaseTransactions;

    private function createTestUser(string $role, ?string $branchId = null): User
    {
        return User::create([
            'id' => (string) Str::uuid(),
            'role' => $role,
            'full_name' => 'Audit Reg ' . $role,
            'email' => 'auditreg.' . strtolower($role) . '.' . Str::random(6) . '@pogi-test.example',
            'password_hash' => Hash::make('AuditReg#2026'),
            'branch_id' => $branchId,
            'is_active' => true,
            'account_status' => 'ACTIVE',
        ]);
    }

    public function test_soft_deleted_doctor_user_cannot_bypass_deletion_or_crash_via_doctor_login(): void
    {
        $branch = DB::table('pogi_branches')->first();
        $docUser = $this->createTestUser('DOKTER', $branch->id);
        $docId = (string) Str::uuid();
        $strNum = '32.73.999.2.26.' . rand(1000, 9999);
        $plainLms = 'LmsPass!999';
        $now = Carbon::now();

        DB::table('doctors')->insert([
            'id' => $docId,
            'user_id' => $docUser->id,
            'npa_pogi' => 'NPA-DEL-' . Str::upper(Str::random(5)),
            'full_name' => 'dr. Soft Deleted Dokter, Sp.OG',
            'nik_hash' => hash('sha256', $docId),
            'str_number' => $strNum,
            'sip_number' => 'SIP-DEL-' . rand(100, 999),
            'sip_expiry_date' => $now->copy()->addYear()->toDateString(),
            'email' => $docUser->email,
            'whatsapp_number' => '0812' . rand(10000000, 99999999),
            'branch_id' => $branch->id,
            'province_id' => $branch->province_id,
            'status' => 'INCOMPLETE',
            'plataran_sehat_pass_encrypted' => Crypt::encryptString($plainLms),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Soft delete via repository (mimics admin user deletion)
        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();
        $this->actingAs($superAdmin)->deleteJson("/manage/user/{$docUser->id}")->assertStatus(200);
        Auth::logout();

        $beforeUsersCount = DB::table('users')->where('email', $docUser->email)->count();
        $res = $this->post('/doctor/login', [
            'identifier' => $strNum,
            'password' => $plainLms,
        ]);

        $res->assertSessionHasErrors('identifier');
        $this->assertGuest();
        $this->assertSame($beforeUsersCount, DB::table('users')->where('email', $docUser->email)->count());
    }

    public function test_admin_cabang_cannot_bypass_branch_isolation_with_null_branch_id_or_admin_pogi_shift_branch(): void
    {
        $branches = DB::table('pogi_branches')->limit(2)->get();
        $this->assertGreaterThanOrEqual(2, $branches->count());
        $branchA = $branches[0];
        $branchB = $branches[1];
        $provBName = DB::table('provinces')->where('id', $branchB->province_id)->value('name');

        $cabangA = $this->createTestUser('ADMIN_CABANG', $branchA->id);
        $picA = $this->createTestUser('ADMIN_POGI', $branchA->id);
        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();

        // Temporarily grant manage create/edit via RBAC matrix and verify branch_id: null is blocked with 403
        $this->actingAs($superAdmin)->postJson('/rbac/matrix', [
            'changes' => [
                'ADMIN_CABANG' => [
                    'btn.manage.create' => true,
                    'btn.manage.edit' => true,
                ],
                'ADMIN_POGI' => [
                    'btn.manage.edit' => true,
                ],
            ],
        ])->assertStatus(200);

        $this->actingAs($cabangA)->postJson('/manage/store', [
            'entity_type' => 'user',
            'name' => 'Bypass Unbranched PIC',
            'email' => 'bypass.' . Str::random(6) . '@pogi-test.example',
            'role' => 'ADMIN_POGI',
            'branch_id' => null,
            'account_status' => 'ACTIVE',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ])->assertStatus(403);

        // Create doctor under branchA assigned to picA, then try shifting province to branchB as picA
        $docId = (string) Str::uuid();
        $now = Carbon::now();
        DB::table('doctors')->insert([
            'id' => $docId,
            'npa_pogi' => 'NPA-PIC-' . Str::upper(Str::random(5)),
            'full_name' => 'dr. Branch Locked, Sp.OG',
            'nik_hash' => hash('sha256', $docId),
            'str_number' => '32.73.888.2.26.' . rand(1000, 9999),
            'sip_number' => 'SIP-PIC-' . rand(100, 999),
            'sip_expiry_date' => $now->copy()->addYear()->toDateString(),
            'email' => 'branchlocked.' . Str::random(5) . '@pogi-test.example',
            'branch_id' => $branchA->id,
            'province_id' => $branchA->province_id,
            'assigned_pic_id' => $picA->id,
            'status' => 'INCOMPLETE',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->actingAs($picA)->postJson("/manage/doctor/{$docId}/update", [
            'name' => 'dr. Branch Locked Updated, Sp.OG',
            'province' => $provBName,
        ])->assertStatus(200)->assertJsonPath('success', true);

        $updatedDoc = DB::table('doctors')->where('id', $docId)->first();
        $this->assertSame($branchA->id, $updatedDoc->branch_id);
        $this->assertSame($branchA->province_id, $updatedDoc->province_id);
    }

    public function test_manage_store_returns_422_on_duplicate_str_and_doctors_branch_all_works(): void
    {
        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();
        $existingDoc = DB::table('doctors')->whereNull('deleted_at')->whereNotNull('str_number')->first();
        $this->assertNotNull($existingDoc);
        $provName = DB::table('provinces')->where('id', $existingDoc->province_id)->value('name') ?: 'DKI Jakarta';

        $this->actingAs($superAdmin)->postJson('/manage/store', [
            'entity_type' => 'doctor',
            'name' => 'dr. Duplicate STR Test, Sp.OG',
            'str_number' => $existingDoc->str_number,
            'province' => $provName,
        ])->assertStatus(422)->assertJsonValidationErrors('str_number');

        $this->actingAs($superAdmin)->get('/doctors?branch=all')->assertStatus(200);
        $resAll = $this->actingAs($superAdmin)->getJson('/api/doctors?branch=all&per_page=5');
        $resAll->assertStatus(200)->assertJsonPath('success', true);
        $this->assertGreaterThan(0, (int) $resAll->json('meta.total'));
    }

    public function test_cycle_2_isolation_prevents_cycle_1_pending_leak_and_sip_rejects_stage_skip(): void
    {
        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();
        $branch = DB::table('pogi_branches')->first();
        $cat = DB::table('event_categories')->first();
        $docId = (string) Str::uuid();
        $period1Id = (string) Str::uuid();
        $period2Id = (string) Str::uuid();
        $entry1Id = (string) Str::uuid();
        $now = Carbon::now();

        DB::table('doctors')->insert([
            'id' => $docId,
            'npa_pogi' => 'NPA-CYC-' . Str::upper(Str::random(5)),
            'full_name' => 'dr. Cycle Two Isolated, Sp.OG',
            'nik_hash' => hash('sha256', $docId),
            'str_number' => '32.73.777.2.26.' . rand(1000, 9999),
            'sip_number' => 'SIP-CYC-' . rand(100, 999),
            'sip_expiry_date' => $now->copy()->addYears(4)->toDateString(),
            'email' => 'cycle2.' . Str::random(5) . '@pogi-test.example',
            'branch_id' => $branch->id,
            'province_id' => $branch->province_id,
            'status' => 'INCOMPLETE',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('doctor_skp_periods')->insert([
            [
                'id' => $period1Id,
                'doctor_id' => $docId,
                'cycle_number' => 1,
                'start_date' => $now->copy()->subYears(5)->toDateString(),
                'end_date' => $now->copy()->subDay()->toDateString(),
                'target_total_credits' => 160,
                'target_pembelajaran_credits' => 32,
                'target_pelayanan_credits' => 96,
                'target_pengabdian_credits' => 3.2,
                'target_flexibility_credits' => 28.8,
                'achieved_total_credits' => 160,
                'achieved_pembelajaran_credits' => 32,
                'achieved_pelayanan_credits' => 96,
                'achieved_pengabdian_credits' => 32,
                'is_active' => false,
                'is_completed' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => $period2Id,
                'doctor_id' => $docId,
                'cycle_number' => 2,
                'start_date' => $now->toDateString(),
                'end_date' => $now->copy()->addYears(5)->toDateString(),
                'target_total_credits' => 160,
                'target_pembelajaran_credits' => 32,
                'target_pelayanan_credits' => 96,
                'target_pengabdian_credits' => 3.2,
                'target_flexibility_credits' => 28.8,
                'achieved_total_credits' => 0,
                'achieved_pembelajaran_credits' => 0,
                'achieved_pelayanan_credits' => 0,
                'achieved_pengabdian_credits' => 0,
                'is_active' => true,
                'is_completed' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        // Pending entry + document attached in Cycle 1 only
        DB::table('skp_entries')->insert([
            'id' => $entry1Id,
            'doctor_id' => $docId,
            'period_id' => $period1Id,
            'category_id' => $cat->id,
            'domain' => 'PEMBELAJARAN',
            'title' => 'Cycle 1 Stale Pending',
            'activity_date' => $now->copy()->subYears(2)->toDateString(),
            'credit_amount' => 10,
            'status' => 'SUBMITTED',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('doctor_documents')->insert([
            'id' => (string) Str::uuid(),
            'doctor_id' => $docId,
            'skp_entry_id' => $entry1Id,
            'document_type' => 'SERTIFIKAT_PEMBELAJARAN',
            'file_name' => 'Cycle1Doc.pdf',
            'google_drive_url' => 'https://drive.google.com/file/d/' . Str::random(12) . '/view',
            'sha256_checksum' => hash('sha256', Str::random(16)),
            'is_verified' => false,
            'created_at' => $now,
        ]);

        // Cycle 2 verify-credits MUST NOT pick up Cycle 1 submitted entry
        $this->actingAs($superAdmin)->postJson("/doctors/{$docId}/verify-credits")
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        // SIP stage skip check (PENGAJUAN -> REKOMENDASI_POGI rejected with 422)
        $sipAppId = (string) Str::uuid();
        DB::table('sip_applications')->insert([
            'id' => $sipAppId,
            'doctor_id' => $docId,
            'branch_id' => $branch->id,
            'province_id' => $branch->province_id,
            'application_code' => 'SIP-SKIP-' . rand(1000, 9999),
            'application_type' => 'PERPANJANGAN',
            'stage' => 'PENGAJUAN',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->actingAs($superAdmin)->postJson("/sip/applications/{$sipAppId}/stage", [
            'stage' => 'REKOMENDASI_POGI',
        ])->assertStatus(422)->assertJsonPath('success', false);
    }
}
