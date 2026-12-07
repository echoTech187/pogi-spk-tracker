<?php

namespace Tests\Feature;

use App\Application\Services\RbacService;
use App\Models\Doctor;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class Prioritas1WorkflowAndScopeTest extends TestCase
{
    use DatabaseTransactions;

    public function test_rbac_scope_type_inheritance_and_custom_branch_isolation(): void
    {
        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();

        // 1. Copy from ADMIN_CABANG inherits BRANCH scope
        $resCopy = $this->actingAs($superAdmin)->postJson('/rbac/roles', [
            'code' => 'TEST_CABANG_OPS',
            'name' => 'Tester Cabang Ops',
            'copy_from_role' => 'ADMIN_CABANG',
        ]);
        $resCopy->assertStatus(200);
        $this->assertSame('BRANCH', DB::table('rbac_roles')->where('code', 'TEST_CABANG_OPS')->value('scope_type'));

        // 2. Blank custom role defaults fail-closed to SELF scope
        $resBlank = $this->actingAs($superAdmin)->postJson('/rbac/roles', [
            'code' => 'TEST_BLANK_ROLE',
            'name' => 'Tester Blank Role',
        ]);
        $resBlank->assertStatus(200);
        $this->assertSame('SELF', DB::table('rbac_roles')->where('code', 'TEST_BLANK_ROLE')->value('scope_type'));

        // Enable KEMENKES access & doctors access on TEST_CABANG_OPS to verify row isolation on custom role
        app(RbacService::class)->updateMatrix([
            'TEST_CABANG_OPS' => [
                'menu.doctors' => true,
                'header.portal_kemenkes' => true,
            ],
        ], $superAdmin->id);

        $branches = DB::table('pogi_branches')->limit(2)->get();
        if ($branches->count() >= 2) {
            $branchA = $branches[0];
            $branchB = $branches[1];

            $customUser = User::create([
                'id' => (string) Str::uuid(),
                'role' => 'TEST_CABANG_OPS',
                'full_name' => 'Custom Branch Tester',
                'email' => 'custom.branch.' . Str::random(6) . '@pogi.or.id',
                'password_hash' => Hash::make('Secret#123'),
                'branch_id' => $branchA->id,
                'is_active' => true,
                'account_status' => 'ACTIVE',
            ]);

            $otherDoc = Doctor::where('branch_id', $branchB->id)->whereNull('deleted_at')->first();
            if ($otherDoc) {
                $this->actingAs($customUser)->get('/doctor-detail?id=' . $otherDoc->id)->assertStatus(403);
                $this->actingAs($customUser)->get('/kemenkes/launch?doctor_id=' . $otherDoc->id)->assertStatus(403);
            }
        }
    }

    public function test_header_bell_is_fail_closed_for_admin_cabang_without_branch_and_kemenkes_launch_aborts(): void
    {
        $branchA = DB::table('pogi_branches')->first();
        $orphanCabang = User::create([
            'id' => (string) Str::uuid(),
            'role' => 'ADMIN_CABANG',
            'full_name' => 'Cabang Tanpa Branch',
            'email' => 'orphan.cabang.' . Str::random(6) . '@pogi.or.id',
            'password_hash' => Hash::make('Secret#123'),
            'branch_id' => null,
            'is_active' => true,
            'account_status' => 'ACTIVE',
        ]);

        // View composer for layouts.header must yield notifPendingCount === 0 (not national count)
        $this->actingAs($orphanCabang);
        $view = view('layouts.header', ['user' => $orphanCabang]);
        $view->render();
        $data = $view->getData();
        $this->assertSame(0, (int) ($data['notifPendingCount'] ?? -1));

        // Ensure ADMIN_CABANG cannot abuse /kemenkes/launch to bypass trackAccess 403
        if ($branchA) {
            $otherDoc = Doctor::where('branch_id', '!=', $branchA->id)->whereNull('deleted_at')->first();
            if ($otherDoc) {
                $cabangUser = User::where('role', 'ADMIN_CABANG')->whereNotNull('branch_id')->first();
                if ($cabangUser && $cabangUser->branch_id !== $otherDoc->branch_id) {
                    $this->actingAs($cabangUser)->get('/kemenkes/launch?doctor_id=' . $otherDoc->id)->assertStatus(403);
                }
            }
        }
    }

    public function test_portal_context_invite_event_register_and_manage_escalation_are_strictly_scoped(): void
    {
        $cabangUser = User::where('role', 'ADMIN_CABANG')->whereNotNull('branch_id')->firstOrFail();
        $otherDoc = Doctor::where('branch_id', '!=', $cabangUser->branch_id)->whereNull('deleted_at')->first();

        if ($otherDoc) {
            $this->actingAs($cabangUser)->get('/portal/skp?doctor_id=' . $otherDoc->id)->assertStatus(403);
            $this->actingAs($cabangUser)->postJson("/doctors/{$otherDoc->id}/consent-invite")->assertStatus(403);

            $event = DB::table('skp_events')
                ->where('is_active', true)
                ->whereNotNull('registration_start_date')
                ->whereNotNull('registration_end_date')
                ->first();
            if ($event) {
                DB::table('skp_events')->where('id', $event->id)->update([
                    'registration_start_date' => Carbon::yesterday()->toDateString(),
                    'registration_end_date' => Carbon::tomorrow()->toDateString(),
                ]);
                $this->actingAs($cabangUser)->postJson('/events/register', [
                    'event_id' => $event->id,
                    'doctor_id' => $otherDoc->id,
                ])->assertStatus(403);
            }
        }

        // Privilege escalation guard on ManageController for non-SUPER_ADMIN
        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();
        $adminPusat = User::where('role', 'ADMIN_PUSAT')->first();

        app(RbacService::class)->createRole([
            'code' => 'OPERATOR_USER_MGR',
            'name' => 'Operator Manajemen',
            'scope_type' => 'NATIONAL',
        ], $superAdmin->id);
        app(RbacService::class)->updateMatrix([
            'OPERATOR_USER_MGR' => [
                'menu.manage' => true,
                'menu.manage.user' => true,
                'btn.manage.create' => true,
                'btn.manage.edit' => true,
            ],
        ], $superAdmin->id);

        $opUser = User::create([
            'id' => (string) Str::uuid(),
            'role' => 'OPERATOR_USER_MGR',
            'full_name' => 'Operator Manage Tester',
            'email' => 'op.mgr.' . Str::random(6) . '@pogi.or.id',
            'password_hash' => Hash::make('Secret#123'),
            'is_active' => true,
            'account_status' => 'ACTIVE',
        ]);

        // Non-SUPER_ADMIN cannot create ADMIN_PUSAT / NATIONAL role
        $this->actingAs($opUser)->postJson('/manage/store', [
            'entity_type' => 'user',
            'name' => 'Escalate Pusat',
            'email' => 'escalate.' . Str::random(6) . '@pogi.or.id',
            'role' => 'ADMIN_PUSAT',
            'password' => 'Secret#123',
            'password_confirmation' => 'Secret#123',
        ])->assertStatus(403);

        // Non-SUPER_ADMIN cannot deactivate self or mutate ADMIN_PUSAT
        $this->actingAs($opUser)->postJson("/manage/users/{$opUser->id}/status", [
            'account_status' => 'INACTIVE',
        ])->assertStatus(403);

        if ($adminPusat) {
            $this->actingAs($opUser)->postJson("/manage/users/{$adminPusat->id}/status", [
                'account_status' => 'INACTIVE',
            ])->assertStatus(403);
        }
    }

    public function test_multi_sip_targeting_mutasi_and_secondary_perpanjangan_without_cycle_reset(): void
    {
        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();
        $institutions = DB::table('institutions')->limit(2)->get();
        $instA = $institutions[0] ?? null;
        $instB = $institutions[1] ?? $instA;
        $branch = DB::table('pogi_branches')->first();

        $docId = (string) Str::uuid();
        Doctor::create([
            'id' => $docId,
            'full_name' => 'dr. Multi SIP Uji, Sp.OG',
            'specialization_title' => 'Sp.OG',
            'npa_pogi' => 'POGI-MSIP-' . rand(100, 999),
            'str_number' => '31.71.999.2.26.' . rand(1000, 9999),
            'sip_number' => 'SIP-UTAMA-OLD',
            'sip_expiry_date' => Carbon::now()->addYears(3)->toDateString(),
            'primary_institution_id' => $instA?->id,
            'branch_id' => $branch?->id,
            'province_id' => $branch?->province_id ?? '31',
            'status' => 'COMPLETE',
        ]);

        $periodId = (string) Str::uuid();
        DB::table('doctor_skp_periods')->insert([
            'id' => $periodId,
            'doctor_id' => $docId,
            'cycle_number' => 1,
            'start_date' => Carbon::now()->subYears(2)->toDateString(),
            'end_date' => Carbon::now()->addYears(3)->toDateString(),
            'target_total_credits' => 160.0,
            'target_pembelajaran_credits' => 32.0,
            'target_pelayanan_credits' => 96.0,
            'target_pengabdian_credits' => 3.2,
            'achieved_total_credits' => 165.0,
            'is_active' => true,
            'is_completed' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Add 2 additional SIPs (SIP-2 expiring soon, SIP-3 active) -> also test upsertPracticeSip update mode!
        $resSip2 = $this->actingAs($superAdmin)->postJson("/doctors/{$docId}/sips", [
            'institution_id' => $instB?->id,
            'facility_name' => 'RS Praktik Kedua Awal',
            'sip_number' => 'SIP-2-OLD',
            'sip_expiry_date' => Carbon::now()->addMonths(2)->toDateString(),
        ]);
        $resSip2->assertStatus(201);
        $sip2Id = $resSip2->json('sip_id');

        $resSip3 = $this->actingAs($superAdmin)->postJson("/doctors/{$docId}/sips", [
            'facility_name' => 'Klinik Ketiga',
            'sip_number' => 'SIP-3-ACT',
            'sip_expiry_date' => Carbon::now()->addYears(2)->toDateString(),
        ]);
        $resSip3->assertStatus(201);

        // Editing existing SIP-2 by passing sip_id must succeed even when doctor already has 2 additional SIPs
        $this->actingAs($superAdmin)->postJson("/doctors/{$docId}/sips", [
            'sip_id' => $sip2Id,
            'institution_id' => $instB?->id,
            'facility_name' => 'RS Praktik Kedua Terupdate',
            'sip_number' => 'SIP-2-OLD',
            'sip_expiry_date' => Carbon::now()->addMonths(2)->toDateString(),
        ])->assertStatus(200);
        $this->assertSame('RS Praktik Kedua Terupdate', DB::table('doctor_additional_institutions')->where('id', $sip2Id)->value('facility_name'));

        // Priority list on /sip must surface expiring SIP-2 even while Primary SIP is active for 3 years!
        $this->actingAs($superAdmin)->get('/sip')
            ->assertStatus(200)
            ->assertSee('dr. Multi SIP Uji, Sp.OG')
            ->assertSee('SIP-2-OLD');

        // 1. Targeted PERPANJANGAN of SIP-2 must NOT reset SKP Cycle or overwrite Primary SIP
        $createSecondary = $this->actingAs($superAdmin)->postJson('/sip/applications', [
            'doctor_id' => $docId,
            'application_type' => 'PERPANJANGAN',
            'target_practice_sip_id' => $sip2Id,
        ])->assertStatus(201);
        $app2Id = $createSecondary->json('application_id');

        foreach (['CEK_SKP_BERKAS', 'REKOMENDASI_POGI', 'PROSES_DINKES_PTSP'] as $st) {
            $this->actingAs($superAdmin)->postJson("/sip/applications/{$app2Id}/stage", ['stage' => $st])->assertStatus(200);
        }
        $finish2 = $this->actingAs($superAdmin)->postJson("/sip/applications/{$app2Id}/stage", [
            'stage' => 'SIP_TERBIT',
            'issued_sip_number' => 'SIP-2-BARU-2026',
            'issued_sip_expiry_date' => Carbon::now()->addYears(5)->toDateString(),
        ])->assertStatus(200);

        $this->assertFalse((bool) $finish2->json('rolled_over_cycle'));
        $this->assertSame('SIP-2-BARU-2026', DB::table('doctor_additional_institutions')->where('id', $sip2Id)->value('sip_number'));
        $this->assertSame('SIP-UTAMA-OLD', DB::table('doctors')->where('id', $docId)->value('sip_number'));
        $this->assertTrue((bool) DB::table('doctor_skp_periods')->where('id', $periodId)->value('is_active'));

        // 2. Primary MUTASI_TEMPAT without target_practice_sip_id updates primary_institution_id cleanly without inserting duplicate additional row
        $beforeExtraCount = DB::table('doctor_additional_institutions')->where('doctor_id', $docId)->count();
        $createMutasi = $this->actingAs($superAdmin)->postJson('/sip/applications', [
            'doctor_id' => $docId,
            'application_type' => 'MUTASI_TEMPAT',
            'institution_id' => $instB?->id,
            'facility_name' => $instB?->name ?: 'RS Mutasi Tujuan',
        ])->assertStatus(201);
        $mutAppId = $createMutasi->json('application_id');

        foreach (['CEK_SKP_BERKAS', 'REKOMENDASI_POGI', 'PROSES_DINKES_PTSP'] as $st) {
            $this->actingAs($superAdmin)->postJson("/sip/applications/{$mutAppId}/stage", ['stage' => $st])->assertStatus(200);
        }
        $this->actingAs($superAdmin)->postJson("/sip/applications/{$mutAppId}/stage", [
            'stage' => 'SIP_TERBIT',
            'issued_sip_number' => 'SIP-MUTASI-FINAL',
            'issued_sip_expiry_date' => Carbon::now()->addYears(5)->toDateString(),
        ])->assertStatus(200);

        $this->assertSame('SIP-MUTASI-FINAL', DB::table('doctors')->where('id', $docId)->value('sip_number'));
        if ($instB) {
            $this->assertSame($instB->id, DB::table('doctors')->where('id', $docId)->value('primary_institution_id'));
        }
        $this->assertSame($beforeExtraCount, DB::table('doctor_additional_institutions')->where('doctor_id', $docId)->count());
    }

    public function test_portal_overview_stages_consent_revocation_auth_and_certificate_verification_guard(): void
    {
        $branch = DB::table('pogi_branches')->first();
        $docId = (string) Str::uuid();
        $plainPass = 'PortalAuth#2026';
        $email = 'portal.rev.' . substr($docId, 0, 8) . '@pogi.or.id';

        Doctor::create([
            'id' => $docId,
            'full_name' => 'dr. Portal Uji Lengkap, Sp.OG',
            'specialization_title' => 'Sp.OG',
            'npa_pogi' => 'POGI-PRT-' . rand(100, 999),
            'str_number' => '31.71.888.2.26.' . rand(1000, 9999),
            'email' => $email,
            'branch_id' => $branch?->id,
            'province_id' => $branch?->province_id ?? '31',
            'plataran_sehat_username' => 'lms_' . substr($docId, 0, 8),
            'plataran_sehat_pass_encrypted' => $plainPass,
            'status' => 'INCOMPLETE',
        ]);

        // 1. Doctor logs in -> auto creates DOKTER user
        $this->post('/doctor/login', ['identifier' => $email, 'password' => $plainPass])
            ->assertRedirect('/portal/skp');
        $docUser = User::find(Doctor::find($docId)->user_id);

        // 2. Doctor signs consent, then revokes consent -> MUST STILL be able to log into /doctor/login!
        $sigPngBytes = "\x89PNG\r\n\x1a\n" . str_repeat('A', 120);
        $sigDataUrl = 'data:image/png;base64,' . base64_encode($sigPngBytes);

        $this->actingAs($docUser)->postJson('/portal/consent/sign', [
            'birth_place' => 'Jakarta',
            'birth_date' => '1985-05-12',
            'address' => 'Jl. Salemba Raya No. 6 Jakarta',
            'purpose' => 'Pendampingan SKP & Pengurusan SIP POGI',
            'valid_until' => Carbon::now()->addYear()->toDateString(),
            'kemenkes_membership_id' => '31.71.888.2.26.0001',
            'signature_method' => 'DIGITAL_DRAW',
            'signature_data_url' => $sigDataUrl,
            'agreed_statement' => true,
        ])->assertStatus(200);

        $this->actingAs($docUser)->postJson('/portal/consent/revoke')->assertStatus(200);
        $this->assertNull(DB::table('doctors')->where('id', $docId)->value('plataran_sehat_pass_encrypted'));

        $this->post('/logout');
        $this->post('/doctor/login', ['identifier' => $email, 'password' => $plainPass])
            ->assertRedirect('/portal/skp');

        // 3. Doctor submits self-service SIP application via Portal -> CEK_SKP_BERKAS stage renders properly on /portal/skp!
        $portalSipRes = $this->actingAs($docUser)->postJson('/portal/sip-applications', [
            'application_type' => 'BARU',
            'facility_name' => 'RS Portal Mandiri Test',
        ])->assertStatus(201);
        $portalAppId = $portalSipRes->json('application_id');

        DB::table('sip_applications')->where('id', $portalAppId)->update(['stage' => 'CEK_SKP_BERKAS']);
        $this->actingAs($docUser)->get('/portal/skp')
            ->assertStatus(200)
            ->assertSee('Cek Kecukupan SKP')
            ->assertDontSee('Belum ada pengajuan SIP');

        // 4. Certificate upload guard: verifyCredits refuses SUBMITTED entries lacking physical doctor_documents
        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();
        $cat = DB::table('event_categories')->first();
        $unattachedEntryId = (string) Str::uuid();
        DB::table('skp_entries')->insert([
            'id' => $unattachedEntryId,
            'doctor_id' => $docId,
            'period_id' => (string) Str::uuid(),
            'category_id' => $cat?->id ?? (string) Str::uuid(),
            'title' => 'Kegiatan Tanpa Sertifikat',
            'domain' => 'PEMBELAJARAN',
            'activity_date' => now()->toDateString(),
            'credit_amount' => 4.0,
            'status' => 'SUBMITTED',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($superAdmin)->postJson("/doctors/{$docId}/verify-credits")->assertStatus(422);

        // Attach physical document -> verifyCredits succeeds cleanly!
        DB::table('doctor_documents')->insert([
            'id' => (string) Str::uuid(),
            'doctor_id' => $docId,
            'skp_entry_id' => $unattachedEntryId,
            'document_type' => 'SERTIFIKAT_PEMBELAJARAN',
            'file_name' => 'Sertifikat_Terlampir.pdf',
            'google_drive_url' => 'https://drive.google.com/file/d/verified-cert/view',
            'mime_type' => 'application/pdf',
            'storage_bucket' => 'google-drive',
            'sha256_checksum' => hash('sha256', 'https://drive.google.com/file/d/verified-cert/view'),
            'is_verified' => false,
            'uploaded_by_user_id' => $superAdmin->id,
            'created_at' => now(),
        ]);

        $this->actingAs($superAdmin)->postJson("/doctors/{$docId}/verify-credits")->assertStatus(200);
        $this->assertSame('DONE', DB::table('skp_entries')->where('id', $unattachedEntryId)->value('status'));
    }
}
