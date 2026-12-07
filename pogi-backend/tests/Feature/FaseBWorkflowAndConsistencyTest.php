<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\SkpRegulationSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class FaseBWorkflowAndConsistencyTest extends TestCase
{
    use DatabaseTransactions;

    private function createTestUser(string $role, ?string $branchId = null, string $plainPass = 'TestPass#123'): User
    {
        return User::create([
            'id' => (string) Str::uuid(),
            'role' => $role,
            'full_name' => 'FaseB ' . $role,
            'email' => 'faseb.' . strtolower($role) . '.' . Str::random(6) . '@pogi-test.example',
            'password_hash' => Hash::make($plainPass),
            'branch_id' => $branchId,
            'is_active' => true,
            'account_status' => 'ACTIVE',
        ]);
    }

    private function createDoctorWithPeriod(User $pic, ?string $branchId, ?User $docUser = null, array $extraDoc = []): array
    {
        $docId = (string) Str::uuid();
        $periodId = (string) Str::uuid();
        $now = Carbon::now();

        DB::table('doctors')->insert(array_merge([
            'id' => $docId,
            'user_id' => $docUser?->id,
            'npa_pogi' => 'NPA-FB-' . Str::upper(Str::random(6)),
            'nik_hash' => hash('sha256', $docId),
            'str_number' => 'STR-FB-' . Str::upper(Str::random(6)),
            'full_name' => 'dr. Fase B Test, Sp.OG',
            'email' => $docUser?->email ?? ('doc.fb.' . Str::random(6) . '@pogi-test.example'),
            'branch_id' => $branchId,
            'province_id' => $branchId ? DB::table('pogi_branches')->where('id', $branchId)->value('province_id') : null,
            'assigned_pic_id' => $pic->id,
            'status' => 'INCOMPLETE',
            'created_at' => $now,
            'updated_at' => $now,
        ], $extraDoc));

        DB::table('doctor_skp_periods')->insert([
            'id' => $periodId,
            'doctor_id' => $docId,
            'start_date' => $now->copy()->startOfYear()->toDateString(),
            'end_date' => $now->copy()->addYears(5)->toDateString(),
            'target_total_credits' => 160.0,
            'target_pelayanan_credits' => 96.0,
            'target_pembelajaran_credits' => 32.0,
            'target_pengabdian_credits' => 3.2,
            'achieved_total_credits' => 0.0,
            'achieved_pelayanan_credits' => 0.0,
            'achieved_pembelajaran_credits' => 0.0,
            'achieved_pengabdian_credits' => 0.0,
            'is_completed' => false,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [$docId, $periodId];
    }

    public function test_kmk_ceiling_caps_achieved_total_credits_and_fast_sla_is_not_zeroed(): void
    {
        $branch = DB::table('pogi_branches')->first();
        $pic = $this->createTestUser('ADMIN_POGI', $branch->id);
        [$docId] = $this->createDoctorWithPeriod($pic, $branch->id);

        // Unggah & sahkan Pembelajaran 70 SKP (melebihi plafon 40% dari 160 = 64 SKP)
        $uploadRes = $this->actingAs($pic)->postJson("/doctors/{$docId}/documents", [
            'filename' => 'Sertifikat_Pembelajaran_Plafon.pdf',
            'category' => 'Pembelajaran',
            'skp_value' => 70,
            'google_drive_url' => 'https://drive.google.com/file/d/FaseBCapCheck123/view',
            'submit_now' => true,
        ])->assertStatus(200);

        $docFileId = $uploadRes->json('document.id');
        $this->assertNotEmpty($docFileId);

        $verifyRes = $this->actingAs($pic)->postJson("/doctors/{$docId}/documents/{$docFileId}/status", [
            'status' => 'DONE',
        ])->assertStatus(200);

        $period = DB::table('doctor_skp_periods')->where('doctor_id', $docId)->where('is_active', true)->first();
        $expectedCapped = SkpRegulationSetting::getActiveSettings()->effectiveTotalCredits(0.0, 70.0, 0.0);
        $this->assertEquals(64.0, (float) $expectedCapped);
        $this->assertEquals(70.0, (float) $period->achieved_pembelajaran_credits);
        $this->assertEquals(64.0, (float) $period->achieved_total_credits);
        $this->assertEquals(64.0, (float) $verifyRes->json('data.totalCredits'));

        // Uji AdminPerformance: turnaround 60 detik (0.0 jam jika dibulatkan 1 desimal) tetap dapat skor SLA > 0 & tidak double count
        DB::table('verifier_performance_logs')
            ->where('verifier_user_id', $pic->id)
            ->where('doctor_id', $docId)
            ->update(['turnaround_time_seconds' => 60]);

        $superAdmin = User::where('role', 'SUPER_ADMIN')->first();
        $perfRes = $this->actingAs($superAdmin)->get('/admin-performance')->assertStatus(200);
        $adminsData = $perfRes->viewData('admins');
        $row = collect($adminsData)->firstWhere('id', $pic->id);
        $this->assertNotNull($row);
        $this->assertEquals(1, $row['processedDocs']); // max(1 doc, 1 skp_entry, 1 log) = 1, bukan 2
        $this->assertEquals(0.0, (float) $row['avgSla']);
        $this->assertGreaterThanOrEqual(64, $row['overallScore']); // SLA ~99.9 * 0.35 + Accuracy 100 * 0.30 >= 64
    }

    public function test_event_import_handles_partial_failures_and_defaults_registration_dates(): void
    {
        $superAdmin = User::where('role', 'SUPER_ADMIN')->first();
        $eventTitle = 'Simposium Uji Partial Import ' . Str::random(5);

        $res = $this->actingAs($superAdmin)->postJson('/manage/import', [
            'entity_type' => 'event',
            'rows' => [
                [
                    'Judul Kegiatan' => $eventTitle,
                    'Ranah SKP' => 'Pembelajaran',
                    'Nilai Kredit SKP' => 3.5,
                    'Tanggal Pelaksanaan' => Carbon::now()->addDays(14)->toDateString(),
                ],
                [
                    'Judul Kegiatan' => '', // Invalid row
                    'Ranah SKP' => 'Pembelajaran',
                    'Nilai Kredit SKP' => 2.0,
                ],
            ],
        ])->assertStatus(200)
          ->assertJsonPath('success', true)
          ->assertJsonPath('success_count', 1)
          ->assertJsonPath('failed_count', 1);

        $createdId = $res->json('items.0.id');
        $eventRow = DB::table('skp_events')->where('id', $createdId)->first();
        $this->assertNotNull($eventRow);
        $this->assertNotNull($eventRow->registration_start_date);
        $this->assertNotNull($eventRow->registration_end_date);
    }

    public function test_consent_invite_warns_when_whatsapp_missing(): void
    {
        $branch = DB::table('pogi_branches')->first();
        $pic = $this->createTestUser('ADMIN_POGI', $branch->id);
        [$docId] = $this->createDoctorWithPeriod($pic, $branch->id, null, ['whatsapp_number' => null]);

        $this->actingAs($pic)->postJson("/doctors/{$docId}/consent-invite")
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('wa_missing', true)
            ->assertJsonPath('wa_url', null);
    }

    public function test_portal_password_change_prevents_old_lms_password_overwrite(): void
    {
        $branch = DB::table('pogi_branches')->first();
        $pic = $this->createTestUser('ADMIN_POGI', $branch->id);
        $oldLmsPass = 'LmsLama#123';
        $newPortalPass = 'PortalBaru#999';
        $docUser = $this->createTestUser('DOKTER', $branch->id, $oldLmsPass);
        [$docId] = $this->createDoctorWithPeriod($pic, $branch->id, $docUser, [
            'plataran_sehat_pass_encrypted' => \Illuminate\Support\Facades\Crypt::encryptString($oldLmsPass),
        ]);
        $strNum = DB::table('doctors')->where('id', $docId)->value('str_number');

        $this->actingAs($docUser)->post('/profile/password', [
            'current_password' => $oldLmsPass,
            'new_password' => $newPortalPass,
            'new_password_confirmation' => $newPortalPass,
        ])->assertRedirect(route('profile', ['tab' => 'password']));

        $docUser->refresh();
        $this->assertNotNull($docUser->password_changed_at);

        auth()->logout();
        // Login menggunakan password LMS lama harus ditolak & tidak menimpa password_hash
        $this->post('/doctor/login', [
            'identifier' => $strNum,
            'password' => $oldLmsPass,
        ])->assertSessionHasErrors('password');

        $docUser->refresh();
        $this->assertTrue(Hash::check($newPortalPass, $docUser->password_hash));

        // Login menggunakan password Portal baru berhasil
        $this->post('/doctor/login', [
            'identifier' => $strNum,
            'password' => $newPortalPass,
        ])->assertRedirect(route('doctor.portal.overview'));
    }

    public function test_doctor_can_edit_resubmit_and_delete_own_non_final_documents_only(): void
    {
        $branch = DB::table('pogi_branches')->first();
        $pic = $this->createTestUser('ADMIN_POGI', $branch->id);
        $docUser = $this->createTestUser('DOKTER', $branch->id);
        $otherDocUser = $this->createTestUser('DOKTER', $branch->id);

        $rbac = app(\App\Application\Services\RbacService::class);
        $rbac->updateMatrix(['DOKTER' => ['btn.portal.upload_doc' => true]]);
        try {
            [$docId, $periodId] = $this->createDoctorWithPeriod($pic, $branch->id, $docUser);
            [$otherDocId] = $this->createDoctorWithPeriod($pic, $branch->id, $otherDocUser);

            $upRes = $this->actingAs($docUser)->postJson("/doctors/{$docId}/documents", [
                'filename' => 'Sertifikat_Awal.pdf',
                'category' => 'Pembelajaran',
                'skp_value' => 4,
                'google_drive_url' => 'https://drive.google.com/file/d/PortalSelfDoc1/view',
                'submit_now' => true,
            ])->assertStatus(200);
            $fileId = $upRes->json('document.id');

            // PIC menolak berkas dengan alasan
            $this->actingAs($pic)->postJson("/doctors/{$docId}/documents/{$fileId}/status", [
                'status' => 'REJECTED',
                'reason' => 'Foto sertifikat kurang jelas',
            ])->assertStatus(200);

            // Portal context harus menampilkan entry REJECTED di opsi resubmisi
            $portalRes = $this->actingAs($docUser)->get('/portal/documents')->assertStatus(200);
            $notSubmittedEntries = $portalRes->viewData('notSubmittedEntries');
            $this->assertGreaterThan(0, $notSubmittedEntries->count());

            // Dokter memperbaiki berkas & mengajukan ulang
            $this->actingAs($docUser)->putJson("/doctors/{$docId}/documents/{$fileId}", [
                'file_name' => 'Sertifikat_Revisi_Jelas.pdf',
                'google_drive_url' => 'https://drive.google.com/file/d/PortalSelfDoc1Revised/view',
                'domain' => 'PEMBELAJARAN',
                'credit_amount' => 4,
                'submit_now' => true,
            ])->assertStatus(200)->assertJsonPath('success', true);

            $docRecord = DB::table('doctor_documents')->where('id', $fileId)->first();
            $entryRecord = DB::table('skp_entries')->where('id', $docRecord->skp_entry_id)->first();
            $this->assertEquals('SUBMITTED', $entryRecord->status);
            $this->assertNull($entryRecord->rejection_reason);

            // Dokter lain tidak boleh mengedit/menghapus berkas milik dokter ini
            $this->actingAs($otherDocUser)->putJson("/doctors/{$docId}/documents/{$fileId}", [
                'file_name' => 'Hack.pdf',
                'google_drive_url' => 'https://drive.google.com/file/d/Other123/view',
            ])->assertStatus(403);

            // Dokter dapat menghapus berkas miliknya yang belum final (DELETE)
            $this->actingAs($docUser)->deleteJson("/doctors/{$docId}/documents/{$fileId}")
                ->assertStatus(200)
                ->assertJsonPath('success', true);
        } finally {
            $rbac->updateMatrix(['DOKTER' => ['btn.portal.upload_doc' => false]]);
        }
    }

    public function test_lifecycle_session_invalidation_headers_invalid_id_settings_and_scope(): void
    {
        $branchA = DB::table('pogi_branches')->orderBy('branch_name')->first();
        $branchB = DB::table('pogi_branches')->orderBy('branch_name')->skip(1)->first();
        $picA = $this->createTestUser('ADMIN_POGI', $branchA->id);
        $cabangA = $this->createTestUser('ADMIN_CABANG', $branchA->id);
        $superAdmin = User::where('role', 'SUPER_ADMIN')->first();

        // L-7: Security Headers & Session Invalidation saat password diubah
        $userPass = 'ValidPass#123';
        $testAdmin = $this->createTestUser('ADMIN_CABANG', $branchA->id, $userPass);

        $loginRes = $this->post('/login', [
            'email' => $testAdmin->email,
            'password' => $userPass,
        ])->assertRedirect(route('dashboard'));
        $loginRes->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $loginRes->assertHeader('X-Content-Type-Options', 'nosniff');
        $loginRes->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Simulasikan perubahan password dari perangkat lain -> password_changed_at lebih baru dari session auth_password_version
        DB::table('users')->where('id', $testAdmin->id)->update([
            'password_changed_at' => Carbon::now()->addSeconds(10),
        ]);
        auth()->getUser()->refresh();

        $this->get('/dashboard')->assertRedirect(route('login'));

        // L-6: Delete doctor menonaktifkan akun Portalnya, & delete user menggunakan soft-delete
        $docUser = $this->createTestUser('DOKTER', $branchA->id);
        [$docId] = $this->createDoctorWithPeriod($picA, $branchA->id, $docUser);
        $this->actingAs($superAdmin)->deleteJson("/manage/doctor/{$docId}")->assertStatus(200);
        $this->assertFalse((bool) DB::table('users')->where('id', $docUser->id)->value('is_active'));

        $this->actingAs($superAdmin)->deleteJson("/manage/user/{$picA->id}")->assertStatus(200);
        $deletedUserRow = DB::table('users')->where('id', $picA->id)->first();
        $this->assertNotNull($deletedUserRow);
        $this->assertNotNull($deletedUserRow->deleted_at);
        $this->assertFalse((bool) $deletedUserRow->is_active);

        // L-8: ?id= tidak ditemukan -> redirect ke doctors.index (bukan fallback diam-diam)
        $this->actingAs($superAdmin)->get('/doctor-detail?id=' . Str::uuid())
            ->assertRedirect(route('doctors.index'));

        // L-9: Validasi komposisi regulation settings melebihi 100% / melebihi target_total
        $this->actingAs($superAdmin)->postJson('/manage/settings', [
            'regulation_name' => 'Uji Invalid',
            'target_total_credits' => 160,
            'pct_pelayanan' => 70,
            'target_pelayanan_credits' => 112,
            'pct_pembelajaran' => 30,
            'target_pembelajaran_credits' => 48,
            'pct_pengabdian' => 10,
            'target_pengabdian_credits' => 16,
        ])->assertStatus(422);

        // L-15: Cron simulation ADMIN_CABANG hanya menghitung cabang sendiri
        $rbac = app(\App\Application\Services\RbacService::class);
        $rbac->updateMatrix(['ADMIN_CABANG' => ['btn.activity.cron_sim' => true]]);
        try {
            $picB = $this->createTestUser('ADMIN_POGI', $branchB->id);
            $this->createDoctorWithPeriod($picB, $branchB->id, null, ['status' => 'INCOMPLETE']);
            $branchAExpectedIncomplete = DB::table('doctors')
                ->whereNull('deleted_at')
                ->where('branch_id', $branchA->id)
                ->where('status', '!=', 'COMPLETE')
                ->count();
            $nationalIncomplete = DB::table('doctors')
                ->whereNull('deleted_at')
                ->where('status', '!=', 'COMPLETE')
                ->count();
            $this->assertGreaterThan($branchAExpectedIncomplete, $nationalIncomplete);

            $cronRes = $this->actingAs($cabangA)->postJson('/activity/cron-simulation', ['trigger' => 'H-7'])->assertStatus(200);
            $this->assertEquals($branchAExpectedIncomplete, (int) $cronRes->json('count'));
        } finally {
            $rbac->updateMatrix(['ADMIN_CABANG' => ['btn.activity.cron_sim' => false]]);
        }

        // L-17: Link notif header ke /doctors?status=INCOMPLETE & label Custom Role bukan 'Pengurus'
        $customRoleKey = 'CUSTOM_HEADER_' . Str::upper(Str::random(4));
        $rbac->createRole([
            'code' => $customRoleKey,
            'name' => 'Verifikator Regional Khusus',
            'description' => 'Role uji header',
            'color' => 'teal',
            'scope_type' => 'BRANCH',
        ]);
        $rbac->updateMatrix([
            $customRoleKey => [
                'menu.doctors' => true,
                'header.notifications' => true,
            ],
        ]);
        $customUser = $this->createTestUser($customRoleKey, $branchA->id);

        $this->actingAs($customUser)->get('/doctors')
            ->assertStatus(200)
            ->assertSee('Verifikator Regional Khusus')
            ->assertSee('/doctors?status=INCOMPLETE', false);
    }
}
