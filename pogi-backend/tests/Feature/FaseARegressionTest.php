<?php

namespace Tests\Feature;

use App\Application\Services\RbacService;
use App\Domain\Services\AccessScopeService;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class FaseARegressionTest extends TestCase
{
    use DatabaseTransactions;

    private function createTestUser(string $role, ?string $branchId = null): User
    {
        return User::create([
            'id' => (string) Str::uuid(),
            'role' => $role,
            'full_name' => 'FaseA Test ' . $role,
            'email' => 'fasea.' . strtolower($role) . '.' . Str::random(6) . '@pogi-test.example',
            'password_hash' => Hash::make('TestPass#123'),
            'branch_id' => $branchId,
            'is_active' => true,
            'account_status' => 'ACTIVE',
        ]);
    }

    public function test_idor_email_takeover_via_profile_and_scope_service_is_blocked(): void
    {
        $branch = DB::table('pogi_branches')->first();
        $this->assertNotNull($branch);

        $seniorEmail = 'dr.senior.' . Str::random(6) . '@pogi-test.example';
        $seniorDocId = (string) Str::uuid();
        $now = Carbon::now();

        DB::table('doctors')->insert([
            'id' => $seniorDocId,
            'user_id' => null,
            'npa_pogi' => 'NPA-SNR-' . Str::upper(Str::random(6)),
            'nik_hash' => hash('sha256', $seniorDocId),
            'str_number' => 'STR-SNR-' . Str::upper(Str::random(6)),
            'full_name' => 'Prof. Dr. Senior Sp.OG',
            'email' => $seniorEmail,
            'branch_id' => $branch->id,
            'province_id' => $branch->province_id,
            'status' => 'INCOMPLETE',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $attackerDocUser = $this->createTestUser('DOKTER', $branch->id);
        $attackerDocId = (string) Str::uuid();
        DB::table('doctors')->insert([
            'id' => $attackerDocId,
            'user_id' => $attackerDocUser->id,
            'npa_pogi' => 'NPA-ATK-' . Str::upper(Str::random(6)),
            'nik_hash' => hash('sha256', $attackerDocId),
            'str_number' => 'STR-ATK-' . Str::upper(Str::random(6)),
            'full_name' => 'dr. Attacker Sp.OG',
            'email' => $attackerDocUser->email,
            'branch_id' => $branch->id,
            'province_id' => $branch->province_id,
            'status' => 'INCOMPLETE',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Attempt to change email to Senior Doctor's email via /profile must fail with 422
        $res = $this->actingAs($attackerDocUser)->postJson('/profile', [
            'full_name' => $attackerDocUser->full_name,
            'email' => $seniorEmail,
        ]);
        $res->assertStatus(422);

        // Even if claimed by another user_id, AccessScopeService must deny access even on equal email
        $otherUser = $this->createTestUser('DOKTER', $branch->id);
        $claimedDoc = (object) [
            'id' => $seniorDocId,
            'user_id' => $otherUser->id,
            'email' => $attackerDocUser->email,
            'branch_id' => $branch->id,
            'assigned_pic_id' => null,
        ];
        $this->assertFalse(app(AccessScopeService::class)->canAccessDoctor($attackerDocUser, $claimedDoc));
    }

    public function test_doctor_store_and_manage_enforce_branch_isolation_and_national_only_events(): void
    {
        $branches = DB::table('pogi_branches')->limit(2)->get();
        $this->assertGreaterThanOrEqual(2, $branches->count());
        $branchA = $branches[0];
        $branchB = $branches[1];

        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();
        app(RbacService::class)->updateMatrix([
            'ADMIN_CABANG' => [
                'btn.doctors.add' => true,
                'btn.manage.edit' => true,
                'btn.manage.delete' => true,
            ],
        ], $superAdmin->id);

        $cabangA = $this->createTestUser('ADMIN_CABANG', $branchA->id);

        // Cross-branch injection on POST /doctors must return 403
        $this->actingAs($cabangA)->postJson('/doctors', [
            'name' => 'dr. Cross Branch',
            'str' => 'STR-CB-' . Str::random(6),
            'branch_id' => $branchB->id,
        ])->assertStatus(403);

        // L-10: ADMIN_CABANG cannot edit or delete national SKP event/category even with btn.manage.edit/delete
        $event = DB::table('skp_events')->first();
        $category = DB::table('event_categories')->first();
        if ($event) {
            $this->actingAs($cabangA)->postJson("/manage/event/{$event->id}/update", [
                'name' => 'Event Bajakan Cabang',
                'credits' => 10,
            ])->assertStatus(403);
            $this->actingAs($cabangA)->deleteJson("/manage/event/{$event->id}")->assertStatus(403);
        }
        if ($category) {
            $this->actingAs($cabangA)->deleteJson("/manage/category/{$category->id}")->assertStatus(403);
        }

        // Fail-closed institution check when ADMIN_CABANG has null branch_id
        $orphanCabang = $this->createTestUser('ADMIN_CABANG', null);
        $inst = DB::table('institutions')->first();
        if ($inst) {
            $this->actingAs($orphanCabang)->deleteJson("/manage/institution/{$inst->id}")->assertStatus(403);
        }
    }

    public function test_doctor_detail_does_not_crash_on_counted_total_and_blocks_duplicate_drive_url(): void
    {
        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();
        $branch = DB::table('pogi_branches')->first();
        $docId = (string) Str::uuid();
        $periodId = (string) Str::uuid();
        $now = Carbon::now();

        DB::table('doctors')->insert([
            'id' => $docId,
            'npa_pogi' => 'NPA-CT-' . Str::upper(Str::random(6)),
            'nik_hash' => hash('sha256', $docId),
            'str_number' => 'STR-CT-' . Str::upper(Str::random(6)),
            'full_name' => 'dr. Uji CountedTotal Sp.OG',
            'branch_id' => $branch->id,
            'province_id' => $branch->province_id,
            'status' => 'INCOMPLETE',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Set start_date 4 years ago so currentCycleYear=5 (yearTargetTotal=160) while domain targets met locally via small values
        DB::table('doctor_skp_periods')->insert([
            'id' => $periodId,
            'doctor_id' => $docId,
            'cycle_number' => 1,
            'start_date' => $now->copy()->subDays(10)->toDateString(),
            'end_date' => $now->copy()->addYears(5)->toDateString(),
            'target_total_credits' => 160,
            'target_pelayanan_credits' => 96,
            'target_pembelajaran_credits' => 32,
            'target_pengabdian_credits' => 3.2,
            'target_flexibility_credits' => 0,
            'achieved_pelayanan_credits' => 20,
            'achieved_pembelajaran_credits' => 7,
            'achieved_pengabdian_credits' => 1,
            'achieved_total_credits' => 28,
            'is_active' => true,
            'is_completed' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Attach 1 valid document for each of Pelayanan, Pembelajaran, Pengabdian so missingFileItems & shortfallItems are both empty while countedTotal < yearTargetTotal
        $catPel = DB::table('event_categories')->where('domain', 'PELAYANAN')->first();
        $catPemb = DB::table('event_categories')->where('domain', 'PEMBELAJARAN')->first();
        $catPeng = DB::table('event_categories')->where('domain', 'PENGABDIAN')->first();

        foreach ([
            ['Pelayanan', $catPel?->id, 20],
            ['Pembelajaran', $catPemb?->id, 7],
            ['Pengabdian', $catPeng?->id, 1],
        ] as $idx => [$dom, $catId, $cred]) {
            $driveUrl = "https://drive.google.com/file/d/fasea-doc-{$idx}-" . Str::random(6) . '/view';
            $res = $this->actingAs($superAdmin)->postJson("/doctors/{$docId}/documents", [
                'filename' => "Sertifikat_{$dom}.pdf",
                'category' => $dom,
                'skp_value' => $cred,
                'google_drive_url' => $driveUrl,
                'submit_now' => false,
            ]);
            $res->assertStatus(200);
        }

        // Duplicate Google Drive URL upload must fail with 422 (L-5)
        $dupUrl = 'https://drive.google.com/file/d/fasea-dup-check-' . Str::random(6) . '/view';
        $this->actingAs($superAdmin)->postJson("/doctors/{$docId}/documents", [
            'filename' => 'Sertifikat_Pertama.pdf',
            'category' => 'Pembelajaran',
            'skp_value' => 2,
            'google_drive_url' => $dupUrl,
            'submit_now' => true,
        ])->assertStatus(200);

        $this->actingAs($superAdmin)->postJson("/doctors/{$docId}/documents", [
            'filename' => 'Sertifikat_Duplikat.pdf',
            'category' => 'Pembelajaran',
            'skp_value' => 2,
            'google_drive_url' => $dupUrl,
            'submit_now' => true,
        ])->assertStatus(422);

        // Rendering /doctor-detail must succeed 200 without Undefined variable $countedTotal crash
        $this->actingAs($superAdmin)->get("/doctor-detail?id={$docId}")->assertStatus(200);
    }

    public function test_sip_explicit_slot_routing_revocation_and_cron_tick_work(): void
    {
        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();
        $branches = DB::table('pogi_branches')->limit(2)->get();
        $branchA = $branches[0];
        $branchB = $branches->count() >= 2 ? $branches[1] : $branches[0];
        $instB = DB::table('institutions')->where('branch_id', $branchB->id)->first()
            ?: DB::table('institutions')->first();

        $docId = (string) Str::uuid();
        $docUser = $this->createTestUser('DOKTER', $branchA->id);
        $now = Carbon::now();

        DB::table('doctors')->insert([
            'id' => $docId,
            'user_id' => $docUser->id,
            'npa_pogi' => 'NPA-SIP-' . Str::upper(Str::random(6)),
            'nik_hash' => hash('sha256', $docId),
            'str_number' => 'STR-SIP-' . Str::upper(Str::random(6)),
            'sip_number' => 'SIP-UTAMA-OLD',
            'sip_expiry_date' => $now->copy()->addYear()->toDateString(),
            'full_name' => 'dr. Mutasi & Slot Test Sp.OG',
            'branch_id' => $branchA->id,
            'province_id' => $branchA->province_id,
            'status' => 'COMPLETE',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // 1. Explicit target_practice_sip_id='NEW_ADDITIONAL' with PERPANJANGAN must NOT overwrite Primary SIP or roll over cycle
        $resNew = $this->actingAs($superAdmin)->postJson('/sip/applications', [
            'doctor_id' => $docId,
            'application_type' => 'PERPANJANGAN',
            'target_practice_sip_id' => 'NEW_ADDITIONAL',
            'facility_name' => 'RS Praktik Tambahan Explicit',
        ])->assertStatus(201);
        $appNewId = $resNew->json('application_id');
        foreach (['CEK_SKP_BERKAS', 'REKOMENDASI_POGI', 'PROSES_DINKES_PTSP'] as $st) {
            $this->actingAs($superAdmin)->postJson("/sip/applications/{$appNewId}/stage", ['stage' => $st])->assertStatus(200);
        }
        $finishNew = $this->actingAs($superAdmin)->postJson("/sip/applications/{$appNewId}/stage", [
            'stage' => 'SIP_TERBIT',
            'issued_sip_number' => 'SIP-ADD-EXPLICIT-01',
            'issued_sip_expiry_date' => $now->copy()->addYears(5)->toDateString(),
        ])->assertStatus(200);

        $this->assertFalse((bool) $finishNew->json('rolled_over_cycle'));
        $this->assertSame('SIP-UTAMA-OLD', DB::table('doctors')->where('id', $docId)->value('sip_number'));
        $this->assertDatabaseHas('doctor_additional_institutions', [
            'doctor_id' => $docId,
            'sip_number' => 'SIP-ADD-EXPLICIT-01',
        ]);

        // 2. Rejecting back to REVISI_DITOLAK revokes/clears recommendation_letter_number
        $resRev = $this->actingAs($superAdmin)->postJson('/sip/applications', [
            'doctor_id' => $docId,
            'application_type' => 'MUTASI_TEMPAT',
            'target_practice_sip_id' => 'PRIMARY',
            'institution_id' => $instB?->id,
            'facility_name' => $instB?->name ?: 'RS Tujuan B',
        ])->assertStatus(201);
        $appRevId = $resRev->json('application_id');
        foreach (['CEK_SKP_BERKAS', 'REKOMENDASI_POGI'] as $st) {
            $this->actingAs($superAdmin)->postJson("/sip/applications/{$appRevId}/stage", ['stage' => $st])->assertStatus(200);
        }
        $this->assertNotEmpty(DB::table('sip_applications')->where('id', $appRevId)->value('recommendation_letter_number'));
        $this->actingAs($superAdmin)->postJson("/sip/applications/{$appRevId}/stage", [
            'stage' => 'REVISI_DITOLAK',
            'notes' => 'Berkas perlu perbaikan ulang.',
        ])->assertStatus(200);
        $this->assertNull(DB::table('sip_applications')->where('id', $appRevId)->value('recommendation_letter_number'));

        // 3. Vercel cron tick configuration & auth check (L-2)
        $vercel = json_decode((string) file_get_contents(base_path('vercel.json')), true);
        $cronPaths = collect($vercel['crons'] ?? [])->pluck('path')->all();
        $this->assertContains('/api/cron/tick', $cronPaths);
        config(['services.cron.secret' => 'fase-a-cron-secret']);
        $this->withHeaders(['X-Cron-Secret' => 'fase-a-cron-secret'])
            ->postJson('/api/cron/tick')
            ->assertStatus(200)
            ->assertJsonPath('success', true);
    }
}
