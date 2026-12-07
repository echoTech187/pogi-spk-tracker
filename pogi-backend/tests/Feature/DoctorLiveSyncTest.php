<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DoctorLiveSyncTest extends TestCase
{
    protected function tearDown(): void
    {
        DB::table('doctors')->where('full_name', 'like', '%Test Live Sync%')->delete();
        DB::table('skp_entries')->where('title', 'like', '%Live Test%')->delete();
        DB::table('doctor_documents')->where('file_name', 'like', '%Live_Test%')->delete();
        DB::table('doctor_documents')->where('file_name', 'like', '%Dokumen_Status_Test%')->delete();
        parent::tearDown();
    }

    protected function getSuperAdmin(): User
    {
        return User::where('role', 'SUPER_ADMIN')->first()
            ?? User::factory()->create([
                'id' => (string) \Illuminate\Support\Str::uuid(),
                'role' => 'SUPER_ADMIN',
                'is_active' => true,
            ]);
    }

    protected function getAdminPogi(): User
    {
        return User::where('role', 'ADMIN_POGI')->first()
            ?? User::factory()->create([
                'id' => (string) \Illuminate\Support\Str::uuid(),
                'role' => 'ADMIN_POGI',
                'is_active' => true,
            ]);
    }

    protected function getAdminCabang(): User
    {
        return User::where('role', 'ADMIN_CABANG')->first()
            ?? User::factory()->create([
                'id' => (string) \Illuminate\Support\Str::uuid(),
                'role' => 'ADMIN_CABANG',
                'is_active' => true,
            ]);
    }

    public function test_doctors_page_renders_with_live_data_and_status(): void
    {
        $admin = $this->getSuperAdmin();

        $response = $this->actingAs($admin)->get('/doctors');

        $response->assertStatus(200);
        $response->assertViewHas('doctors');
        $response->assertSee('LIVE_DATABASE_DOCTORS', false);
    }

    public function test_doctor_detail_renders_with_live_documents_and_detector(): void
    {
        $admin = $this->getSuperAdmin();
        $doctor = DB::table('doctors')->first();
        $this->assertNotNull($doctor, 'Database should have at least one doctor');

        $response = $this->actingAs($admin)->get('/doctor-detail?id=' . $doctor->id);

        $response->assertStatus(200);
        $response->assertViewHas('doctor');
        $response->assertViewHas('documents');
        $response->assertViewHas('skpEntries');
        $response->assertViewHas('missingDocs');
        $response->assertViewHas('milestoneTracker');
        $response->assertViewHas('regulationSettings');
        $response->assertSee('LIVE_SERVER_DOCTOR', false);
        $response->assertSee('LIVE_SERVER_MISSING_DOCS', false);
        $response->assertSee('Ritme &amp; Proyeksi Pemenuhan 5 Tahun', false);
        $response->assertSee('20%–40%');
        $response->assertSee('60%–80%');
        $response->assertSee('2%–10%');
        $response->assertSee('sharedDetailFilterBar', false);
        $response->assertSee('repoFilterSummaryCount', false);
        $response->assertDontSee('4. Akumulasi Bebas', false);

        $docs = $response->viewData('documents');
        if (!empty($docs)) {
            $this->assertArrayHasKey('cycle_year', $docs[0]);
        }

        // Dokter INCOMPLETE meskipun punya berkas di 3 kategori harus memunculkan shortfall di Missing Document Detector
        $incompleteDoc = DB::table('doctors')->where('status', 'INCOMPLETE')->first();
        if ($incompleteDoc) {
            $incRes = $this->actingAs($admin)->get('/doctor-detail?id=' . $incompleteDoc->id);
            $incRes->assertStatus(200);
            $incMissing = $incRes->viewData('missingDocs');
            $this->assertGreaterThan(0, $incMissing['missingCount']);
            $this->assertNotEmpty($incMissing['items']);
        }

        // ADMIN_PUSAT bersifat hanya-lihat pada /doctor-detail (tidak melihat tombol Unggah Berkas Baru)
        $adminPusat = User::where('role', 'ADMIN_PUSAT')->first();
        if ($adminPusat) {
            $pusatRes = $this->actingAs($adminPusat)->get('/doctor-detail?id=' . $doctor->id);
            $pusatRes->assertStatus(200)
                ->assertDontSee('Unggah Berkas Baru');
        }
    }

    public function test_super_admin_can_store_new_doctor_in_database(): void
    {
        $admin = $this->getSuperAdmin();

        $name = 'dr. Test Live Sync, Sp.OG';
        $str = '32.73.999.2.26.' . rand(1000, 9999);

        $response = $this->actingAs($admin)->postJson('/doctors', [
            'name' => $name,
            'birth_place' => 'Bandung',
            'birth_date' => '1986-08-17',
            'address' => 'Jl. Pasteur No. 38, Bandung',
            'str' => $str,
            'phone' => '+6281299999999',
            'province' => 'DKI Jakarta',
            'institution' => 'RSUP Dr. Cipto Mangunkusumo',
            'assigned_to' => 'Siti Rahma',
            'period_start' => '1 Jan 2026',
            'period_end' => '31 Des 2030',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'status' => 'success',
        ]);

        $doctorId = $response->json('doctor.id');
        $this->assertNotNull($doctorId);

        // Verify inserted in DB without fabricated random identifiers
        $dbDoctor = DB::table('doctors')->where('id', $doctorId)->first();
        $this->assertNotNull($dbDoctor);
        $this->assertEquals($name, $dbDoctor->full_name);
        $this->assertEquals('Bandung', $dbDoctor->birth_place);
        $this->assertEquals('1986-08-17', $dbDoctor->birth_date);
        $this->assertEquals('Jl. Pasteur No. 38, Bandung', $dbDoctor->address);
        $this->assertNull($dbDoctor->npa_pogi);
        $this->assertNull($dbDoctor->sip_number);
        $this->assertNull($dbDoctor->kemenkes_updated_at);

        // Verify SKP period created
        $dbPeriod = DB::table('doctor_skp_periods')->where('doctor_id', $doctorId)->first();
        $this->assertNotNull($dbPeriod);
        $this->assertEquals(160.0, (float) $dbPeriod->target_total_credits);
    }

    public function test_super_admin_can_update_doctor_via_manage_modal(): void
    {
        $admin = $this->getSuperAdmin();
        $doctor = DB::table('doctors')->first();
        $this->assertNotNull($doctor, 'Database should have at least one doctor');

        $origName = $doctor->full_name;
        $origStr = $doctor->str_number;
        $origBirthPlace = $doctor->birth_place ?? null;
        $origBirthDate = $doctor->birth_date ?? null;
        $origAddress = $doctor->address ?? null;

        $updatedName = 'dr. Test Live Sync Updated, Sp.OG';
        $uniqueStr = '99.73.100.2.21.' . rand(1000, 9999);
        $response = $this->actingAs($admin)->postJson('/manage/doctor/' . $doctor->id . '/update', [
            'name' => $updatedName,
            'specialization_title' => 'Sp.OG',
            'birth_place' => 'Semarang',
            'birth_date' => '1984-03-21',
            'address' => 'Jl. Pemuda No. 55, Semarang',
            'str_number' => $uniqueStr,
            'phone' => '+6281238492463',
            'email' => 'updated.doctor@test.com',
            'province' => 'Jawa Barat',
            'branch_id' => null,
            'institution_id' => null,
            'assigned_pic_id' => null,
            'assigned_to' => 'Lily (Admin POGI)',
            'status' => 'ACTIVE',
            'period_start' => '2026-01-01',
            'period_end' => '2030-12-31',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        $dbDoctor = DB::table('doctors')->where('id', $doctor->id)->first();
        $this->assertNotNull($dbDoctor);
        $this->assertEquals($updatedName, $dbDoctor->full_name);
        $this->assertEquals('Semarang', $dbDoctor->birth_place);
        $this->assertEquals('1984-03-21', $dbDoctor->birth_date);
        $this->assertEquals('Jl. Pemuda No. 55, Semarang', $dbDoctor->address);

        // Modal tambah & edit di /doctors dan /manage harus menampilkan field baru
        $this->actingAs($admin)->get('/doctors')
            ->assertStatus(200)
            ->assertSee('newDocBirthPlace', false)
            ->assertSee('newDocBirthDate', false)
            ->assertSee('newDocAddress', false);
        $this->actingAs($admin)->get('/manage')
            ->assertStatus(200)
            ->assertSee('addDocBirthPlace', false)
            ->assertSee('editDocBirthPlace', false)
            ->assertSee('editDocBirthDate', false)
            ->assertSee('editDocAddress', false);

        // Restore original doctor data so tearDown does not delete the seeded doctor
        DB::table('doctors')->where('id', $doctor->id)->update([
            'full_name' => $origName,
            'str_number' => $origStr,
            'birth_place' => $origBirthPlace,
            'birth_date' => $origBirthDate,
            'address' => $origAddress,
        ]);
    }

    public function test_verify_credits_updates_pending_entries_and_period(): void
    {
        $admin = $this->getSuperAdmin();
        $doctor = DB::table('doctors')->first();
        $this->assertNotNull($doctor);

        $period = DB::table('doctor_skp_periods')->where('doctor_id', $doctor->id)->first();
        $category = DB::table('event_categories')->first();

        // Insert dummy pending skp entry
        $entryId = (string) \Illuminate\Support\Str::uuid();
        DB::table('skp_entries')->insert([
            'id' => $entryId,
            'doctor_id' => $doctor->id,
            'period_id' => $period ? $period->id : (string) \Illuminate\Support\Str::uuid(),
            'category_id' => $category ? $category->id : (string) \Illuminate\Support\Str::uuid(),
            'title' => 'Simposium Obgyn Live Test',
            'domain' => 'PEMBELAJARAN',
            'activity_date' => now()->toDateString(),
            'credit_amount' => 5.0,
            'status' => 'SUBMITTED',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Sertakan berkas bukti fisik agar lolos guard verifikasi berkas
        DB::table('doctor_documents')->insert([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'doctor_id' => $doctor->id,
            'skp_entry_id' => $entryId,
            'document_type' => 'SERTIFIKAT_PEMBELAJARAN',
            'file_name' => 'Sertifikat Simposium Obgyn Live Test.pdf',
            'google_drive_url' => 'https://drive.google.com/file/d/live-test-cert/view',
            'mime_type' => 'application/pdf',
            'storage_bucket' => 'google-drive',
            'sha256_checksum' => hash('sha256', 'https://drive.google.com/file/d/live-test-cert/view'),
            'is_verified' => false,
            'uploaded_by_user_id' => $admin->id,
            'created_at' => now(),
        ]);

        $response = $this->actingAs($admin)->postJson("/doctors/{$doctor->id}/verify-credits");

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'status' => 'success',
        ]);

        // Entry should now be DONE
        $updatedEntry = DB::table('skp_entries')->where('id', $entryId)->first();
        $this->assertEquals('DONE', $updatedEntry->status);
    }

    public function test_upload_document_creates_database_record(): void
    {
        $admin = $this->getAdminPogi();
        $doctor = DB::table('doctors')->where('assigned_pic_id', $admin->id)->whereNull('deleted_at')->first()
            ?? DB::table('doctors')->whereNull('deleted_at')->first();
        if ($doctor && $doctor->assigned_pic_id !== $admin->id) {
            $admin = User::find($doctor->assigned_pic_id) ?? $this->getSuperAdmin();
        }
        $this->assertNotNull($doctor);

        $filename = 'Sertifikat_Pelayanan_Live_Test.pdf';
        $response = $this->actingAs($admin)->postJson("/doctors/{$doctor->id}/documents", [
            'filename' => $filename,
            'category' => 'Pelayanan',
            'skp_value' => 3.5,
            'google_drive_url' => 'https://drive.google.com/file/d/test-doc/view',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'status' => 'success',
        ]);

        $docId = $response->json('document.id');
        $this->assertNotNull($docId);

        $dbDoc = DB::table('doctor_documents')->where('id', $docId)->first();
        $this->assertNotNull($dbDoc);
        $this->assertEquals($filename, $dbDoc->file_name);
        $this->assertEquals('https://drive.google.com/file/d/test-doc/view', $dbDoc->google_drive_url);
        $this->assertNull($dbDoc->file_size_bytes);
        $this->assertNull($dbDoc->storage_object_key);

        // ADMIN_PUSAT bersifat hanya-lihat sehingga tidak dapat mengunggah berkas bukti dokter
        $adminPusat = User::where('role', 'ADMIN_PUSAT')->first();
        if ($adminPusat) {
            $pusatUpload = $this->actingAs($adminPusat)->postJson("/doctors/{$doctor->id}/documents", [
                'filename' => 'Sertifikat_Pusat_Live_Test.pdf',
                'category' => 'Pembelajaran',
                'skp_value' => 2.5,
                'google_drive_url' => 'https://drive.google.com/file/d/test-pusat/view',
            ]);
            $pusatUpload->assertStatus(403);
        }
    }

    public function test_update_document_status_persists_in_database(): void
    {
        $admin = $this->getSuperAdmin();
        $doctor = DB::table('doctors')->first();
        $this->assertNotNull($doctor);

        // 1. Upload draft document (NOT_SUBMITTED)
        $uploadRes = $this->actingAs($admin)->postJson("/doctors/{$doctor->id}/documents", [
            'filename' => 'Dokumen_Status_Test.pdf',
            'category' => 'Pembelajaran',
            'skp_value' => 2.0,
            'google_drive_url' => 'https://drive.google.com/test-doc',
            'submit_now' => false,
        ]);
        $uploadRes->assertStatus(200);
        $docId = $uploadRes->json('document.id');
        $entryId = $uploadRes->json('entry.id');
        $this->assertNotNull($docId);
        $this->assertNotNull($entryId);

        // Direct NOT_SUBMITTED -> DONE must be rejected (422)
        $this->actingAs($admin)->postJson("/doctors/{$doctor->id}/documents/{$docId}/status", [
            'status' => 'DONE',
        ])->assertStatus(422);

        // 2. Submit draft: NOT_SUBMITTED -> SUBMITTED
        $this->actingAs($admin)->postJson("/doctors/{$doctor->id}/documents/{$docId}/status", [
            'status' => 'SUBMITTED',
        ])->assertStatus(200);

        // 3. Approve submitted document with verifier credit adjustment: SUBMITTED -> DONE
        $response = $this->actingAs($admin)->postJson("/doctors/{$doctor->id}/documents/{$docId}/status", [
            'status' => 'DONE',
            'verified_credit_amount' => 4.0,
        ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'success']);

        $updatedDoc = DB::table('doctor_documents')->where('id', $docId)->first();
        $this->assertTrue((bool) $updatedDoc->is_verified);

        $updatedEntry = DB::table('skp_entries')->where('id', $entryId)->first();
        $this->assertEquals('DONE', $updatedEntry->status);
        $this->assertEquals(4.0, (float) $updatedEntry->credit_amount);

        $perfLog = DB::table('verifier_performance_logs')->where('document_id', $docId)->latest('created_at')->first();
        $this->assertNotNull($perfLog);
        $this->assertGreaterThanOrEqual(1, (int) $perfLog->turnaround_time_seconds);

        // 4. Immutable DONE document cannot be changed again (422)
        $this->actingAs($admin)->postJson("/doctors/{$doctor->id}/documents/{$docId}/status", [
            'status' => 'REJECTED',
        ])->assertStatus(422);
    }

    public function test_admin_cabang_cannot_verify_doctor_credits_or_modify_documents(): void
    {
        $adminCabang = $this->getAdminCabang();
        $doctor = DB::table('doctors')->first();
        $this->assertNotNull($doctor);

        $response = $this->actingAs($adminCabang)->postJson("/doctors/{$doctor->id}/verify-credits");
        $response->assertStatus(403);

        $response2 = $this->actingAs($adminCabang)->postJson("/doctors/{$doctor->id}/documents", [
            'filename' => 'Unauthorized.pdf',
            'category' => 'Pembelajaran',
        ]);
        $response2->assertStatus(403);
    }

    public function test_attach_document_to_existing_not_submitted_skp_entry(): void
    {
        $adminPogi = $this->getAdminPogi();
        $doctor = DB::table('doctors')->where('assigned_pic_id', $adminPogi->id)->whereNull('deleted_at')->first()
            ?? DB::table('doctors')->whereNull('deleted_at')->first();
        if ($doctor && $doctor->assigned_pic_id !== $adminPogi->id) {
            $adminPogi = User::find($doctor->assigned_pic_id) ?? $this->getSuperAdmin();
        }
        $this->assertNotNull($doctor);

        $period = DB::table('doctor_skp_periods')->where('doctor_id', $doctor->id)->first();
        $category = DB::table('event_categories')->first();

        $entryId = (string) \Illuminate\Support\Str::uuid();
        DB::table('skp_entries')->insert([
            'id' => $entryId,
            'doctor_id' => $doctor->id,
            'period_id' => $period ? $period->id : (string) \Illuminate\Support\Str::uuid(),
            'category_id' => $category ? $category->id : (string) \Illuminate\Support\Str::uuid(),
            'title' => 'Simposium Akhir Tahun Kardiologi Klinis',
            'domain' => 'PEMBELAJARAN',
            'activity_date' => now()->toDateString(),
            'credit_amount' => 1.5,
            'status' => 'NOT_SUBMITTED',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $countBefore = DB::table('skp_entries')->where('doctor_id', $doctor->id)->count();

        $response = $this->actingAs($adminPogi)->postJson("/doctors/{$doctor->id}/documents", [
            'filename' => 'Sertifikat_Simposium_Akhir_Tahun.pdf',
            'category' => 'Pembelajaran',
            'skp_value' => 1.5,
            'google_drive_url' => 'https://drive.google.com/file/d/manual-event-cert/view',
            'skp_entry_id' => $entryId,
            'submit_now' => true,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'skp_entry_id' => $entryId,
            'entry_status' => 'SUBMITTED',
        ]);

        $countAfter = DB::table('skp_entries')->where('doctor_id', $doctor->id)->count();
        $this->assertEquals($countBefore, $countAfter, 'Harus melampirkan ke entri SKP yang sudah ada tanpa membuat duplikat.');

        $updatedEntry = DB::table('skp_entries')->where('id', $entryId)->first();
        $this->assertEquals('SUBMITTED', $updatedEntry->status);

        $docId = $response->json('document.id');
        $dbDoc = DB::table('doctor_documents')->where('id', $docId)->first();
        $this->assertNotNull($dbDoc);
        $this->assertEquals($entryId, $dbDoc->skp_entry_id);

        // Reject invalid / foreign skp_entry_id
        $notFound = $this->actingAs($adminPogi)->postJson("/doctors/{$doctor->id}/documents", [
            'filename' => 'Invalid_Entry.pdf',
            'category' => 'Pembelajaran',
            'skp_value' => 1.0,
            'google_drive_url' => 'https://drive.google.com/file/d/invalid-entry/view',
            'skp_entry_id' => (string) \Illuminate\Support\Str::uuid(),
        ]);
        $notFound->assertStatus(404);
    }

    public function test_cumulative_milestone_years_mark_completed_when_achieved_reaches_target(): void
    {
        $admin = $this->getSuperAdmin();
        $branch = DB::table('pogi_branches')->first();
        $docId = (string) \Illuminate\Support\Str::uuid();
        $periodId = (string) \Illuminate\Support\Str::uuid();

        $startDate = now()->subYears(3)->subMonths(3)->toDateString();
        $endDate = now()->addYears(1)->addMonths(9)->toDateString();

        DB::table('doctors')->insert([
            'id' => $docId,
            'full_name' => 'dr. Milestone Kumulatif Test, Sp.OG',
            'specialization_title' => 'Sp.OG',
            'npa_pogi' => 'POGI-MS-' . rand(100, 999),
            'str_number' => '32.73.555.2.26.' . rand(1000, 9999),
            'email' => 'milestone.' . substr($docId, 0, 8) . '@pogi.or.id',
            'branch_id' => $branch?->id,
            'province_id' => $branch?->province_id ?? '31',
            'status' => 'INCOMPLETE',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('doctor_skp_periods')->insert([
            'id' => $periodId,
            'doctor_id' => $docId,
            'cycle_number' => 1,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'target_total_credits' => 160.0,
            'target_pembelajaran_credits' => 32.0,
            'target_pelayanan_credits' => 96.0,
            'target_pengabdian_credits' => 3.2,
            'target_flexibility_credits' => 0.0,
            'achieved_pembelajaran_credits' => 32.0,
            'achieved_pelayanan_credits' => 90.0,
            'achieved_pengabdian_credits' => 6.0,
            'achieved_total_credits' => 128.0,
            'is_active' => true,
            'is_completed' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            $res = $this->actingAs($admin)->get('/doctor-detail?id=' . $docId);
            $res->assertStatus(200);
            $ms = $res->viewData('milestoneTracker');
            $this->assertEquals(4, $ms['current_year']);

            foreach ($ms['years'] as $yr) {
                if ($yr['year_num'] <= 4) {
                    $this->assertTrue($yr['is_complete'], "Tahun {$yr['year_num']} harus Terpenuhi saat kumulatif 128 SKP.");
                    $this->assertEquals(100, $yr['progress_pct']);
                    $this->assertEquals('✓ Terpenuhi', $yr['status_label']);
                } else {
                    $this->assertFalse($yr['is_complete']);
                    $this->assertEquals('Mendatang', $yr['status_label']);
                }
            }
        } finally {
            DB::table('doctor_skp_periods')->where('doctor_id', $docId)->delete();
            DB::table('doctors')->where('id', $docId)->delete();
        }
    }

    public function test_global_search_matches_name_branch_str_sip_and_respects_rbac(): void
    {
        $superAdmin = $this->getSuperAdmin();
        $adminPogi = $this->getAdminPogi();
        $adminCabang = $this->getAdminCabang();
        $branches = DB::table('pogi_branches')->limit(2)->get();
        $this->assertGreaterThanOrEqual(2, $branches->count(), 'Perlu minimal 2 cabang untuk uji isolasi Global Search');

        $branchA = $branches[0];
        $branchB = $branches[1];

        if ($adminCabang->branch_id !== $branchA->id) {
            $adminCabang->branch_id = $branchA->id;
            $adminCabang->save();
        }

        $docAId = (string) \Illuminate\Support\Str::uuid();
        $docBId = (string) \Illuminate\Support\Str::uuid();
        $instAId = (string) \Illuminate\Support\Str::uuid();
        $instBId = (string) \Illuminate\Support\Str::uuid();
        $uniq = strtoupper(substr($docAId, 0, 6));

        DB::table('institutions')->insert([
            [
                'id' => $instAId,
                'province_id' => $branchA->province_id ?? '31',
                'branch_id' => $branchA->id,
                'code' => "INST-GSA-{$uniq}",
                'name' => "RSUD Uji GlobalSearch {$uniq} A",
                'institution_type' => 'RSUD',
                'city' => 'Kota Uji A',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => $instBId,
                'province_id' => $branchB->province_id ?? '32',
                'branch_id' => $branchB->id,
                'code' => "INST-GSB-{$uniq}",
                'name' => "RSUD Uji GlobalSearch {$uniq} B",
                'institution_type' => 'RSUD',
                'city' => 'Kota Uji B',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('doctors')->insert([
            [
                'id' => $docAId,
                'full_name' => "dr. Test Live Sync GlobalA {$uniq}, Sp.OG",
                'specialization_title' => 'Sp.OG',
                'npa_pogi' => "POGI-GS-{$uniq}",
                'str_number' => "STR.GS.{$uniq}.01",
                'sip_number' => "SIP.GS.{$uniq}.02",
                'email' => "globala.{$uniq}@pogi.or.id",
                'branch_id' => $branchA->id,
                'province_id' => $branchA->province_id ?? '31',
                'primary_institution_id' => $instAId,
                'assigned_pic_id' => $adminPogi->id,
                'status' => 'INCOMPLETE',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => $docBId,
                'full_name' => "dr. Test Live Sync GlobalB {$uniq}, Sp.OG",
                'specialization_title' => 'Sp.OG',
                'npa_pogi' => "POGI-GSB-{$uniq}",
                'str_number' => "STR.GSB.{$uniq}.99",
                'sip_number' => "SIP.GSB.{$uniq}.88",
                'email' => "globalb.{$uniq}@pogi.or.id",
                'branch_id' => $branchB->id,
                'province_id' => $branchB->province_id ?? '32',
                'primary_institution_id' => $instBId,
                'assigned_pic_id' => $superAdmin->id,
                'status' => 'COMPLETE',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $dokterUser = User::factory()->create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'role' => 'DOKTER',
            'is_active' => true,
        ]);

        try {
            // 1. Cari berdasarkan nama dokter -> temukan docA
            $byName = $this->actingAs($superAdmin)->getJson('/global-search?q=' . urlencode("GlobalA {$uniq}"));
            $byName->assertStatus(200)->assertJsonPath('success', true);
            $this->assertTrue(collect($byName->json('doctors'))->contains('id', $docAId));

            // 2. Cari berdasarkan nomor STR -> temukan docA
            $byStr = $this->actingAs($superAdmin)->getJson('/global-search?q=' . urlencode("STR.GS.{$uniq}"));
            $byStr->assertStatus(200);
            $this->assertTrue(collect($byStr->json('doctors'))->contains('id', $docAId));

            // 3. Cari berdasarkan nomor SIP -> temukan docA
            $bySip = $this->actingAs($superAdmin)->getJson('/global-search?q=' . urlencode("SIP.GS.{$uniq}"));
            $bySip->assertStatus(200);
            $this->assertTrue(collect($bySip->json('doctors'))->contains('id', $docAId));

            // 4. Cari berdasarkan nama cabang POGI -> kembalikan branches dan doctors di cabang tsb
            $byBranch = $this->actingAs($superAdmin)->getJson('/global-search?q=' . urlencode($branchA->branch_name));
            $byBranch->assertStatus(200);
            $this->assertTrue(collect($byBranch->json('branches'))->contains('id', (string) $branchA->id));

            // 4b. Cari berdasarkan RS / Institusi -> kembalikan institutions dan doctors terkait
            $byInst = $this->actingAs($superAdmin)->getJson('/global-search?q=' . urlencode("RSUD Uji GlobalSearch {$uniq} A"));
            $byInst->assertStatus(200);
            $this->assertTrue(collect($byInst->json('institutions'))->contains('id', $instAId));
            $this->assertTrue(collect($byInst->json('doctors'))->contains('id', $docAId));

            // 5. RBAC ADMIN_POGI: hanya lihat dokter & RS binaannya (docA/instA), tidak docB/instB
            $pogiRes = $this->actingAs($adminPogi)->getJson('/global-search?q=' . urlencode($uniq));
            $pogiRes->assertStatus(200);
            $pogiDocIds = collect($pogiRes->json('doctors'))->pluck('id')->all();
            $pogiInstIds = collect($pogiRes->json('institutions'))->pluck('id')->all();
            $this->assertContains($docAId, $pogiDocIds);
            $this->assertNotContains($docBId, $pogiDocIds);
            $this->assertContains($instAId, $pogiInstIds);
            $this->assertNotContains($instBId, $pogiInstIds);

            // 6. RBAC ADMIN_CABANG: hanya lihat dokter/cabang/RS branchA, tidak branchB
            $cabangRes = $this->actingAs($adminCabang)->getJson('/global-search?q=' . urlencode($uniq));
            $cabangRes->assertStatus(200);
            $cabangDocIds = collect($cabangRes->json('doctors'))->pluck('id')->all();
            $cabangInstIds = collect($cabangRes->json('institutions'))->pluck('id')->all();
            $this->assertContains($docAId, $cabangDocIds);
            $this->assertNotContains($docBId, $cabangDocIds);
            $this->assertContains($instAId, $cabangInstIds);
            $this->assertNotContains($instBId, $cabangInstIds);

            // 7. Role DOKTER tidak diizinkan mengakses endpoint B2B global search
            $this->actingAs($dokterUser)->getJson('/global-search?q=' . urlencode($uniq))
                ->assertStatus(403);
        } finally {
            DB::table('doctors')->whereIn('id', [$docAId, $docBId])->delete();
            DB::table('institutions')->whereIn('id', [$instAId, $instBId])->delete();
            DB::table('users')->where('id', $dokterUser->id)->delete();
        }
    }

    public function test_admin_can_edit_and_delete_logbook_entry_and_document_with_recalc_and_rbac(): void
    {
        $superAdmin = $this->getSuperAdmin();
        $adminPogi = $this->getAdminPogi();
        $adminPusat = User::where('role', 'ADMIN_PUSAT')->first()
            ?? User::factory()->create([
                'id' => (string) \Illuminate\Support\Str::uuid(),
                'role' => 'ADMIN_PUSAT',
                'is_active' => true,
            ]);
        $adminCabang = $this->getAdminCabang();
        $branch = DB::table('pogi_branches')->first();
        $catRow = DB::table('event_categories')->first();

        $doctorId = (string) \Illuminate\Support\Str::uuid();
        $periodId = (string) \Illuminate\Support\Str::uuid();
        $entryId = (string) \Illuminate\Support\Str::uuid();
        $docId = (string) \Illuminate\Support\Str::uuid();

        DB::table('doctors')->insert([
            'id' => $doctorId,
            'full_name' => 'dr. Edit Hapus Logbook Test, Sp.OG',
            'specialization_title' => 'Sp.OG',
            'npa_pogi' => 'POGI-ED-' . rand(100, 999),
            'str_number' => '32.73.888.2.26.' . rand(1000, 9999),
            'email' => 'edithapus.' . substr($doctorId, 0, 8) . '@pogi.or.id',
            'branch_id' => $branch?->id,
            'province_id' => $branch?->province_id ?? '31',
            'assigned_pic_id' => $adminPogi->id,
            'status' => 'INCOMPLETE',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('doctor_skp_periods')->insert([
            'id' => $periodId,
            'doctor_id' => $doctorId,
            'cycle_number' => 1,
            'start_date' => now()->startOfYear()->toDateString(),
            'end_date' => now()->addYears(5)->subDay()->toDateString(),
            'target_total_credits' => 160.0,
            'target_pembelajaran_credits' => 32.0,
            'target_pelayanan_credits' => 96.0,
            'target_pengabdian_credits' => 3.2,
            'target_flexibility_credits' => 0.0,
            'achieved_pembelajaran_credits' => 5.0,
            'achieved_pelayanan_credits' => 0.0,
            'achieved_pengabdian_credits' => 0.0,
            'achieved_total_credits' => 5.0,
            'is_active' => true,
            'is_completed' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('skp_entries')->insert([
            'id' => $entryId,
            'doctor_id' => $doctorId,
            'period_id' => $periodId,
            'category_id' => $catRow->id,
            'domain' => 'PEMBELAJARAN',
            'title' => 'Simposium Salah Input',
            'activity_date' => now()->toDateString(),
            'credit_amount' => 5.0,
            'status' => 'DONE',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('doctor_documents')->insert([
            'id' => $docId,
            'doctor_id' => $doctorId,
            'skp_entry_id' => $entryId,
            'document_type' => 'SERTIFIKAT_PEMBELAJARAN',
            'file_name' => 'Berkas_Salah_Nama.pdf',
            'google_drive_url' => 'https://drive.google.com/file/d/old123/view',
            'is_verified' => true,
            'uploaded_by_user_id' => $superAdmin->id,
            'created_at' => now(),
        ]);

        try {
            // View-only roles (ADMIN_PUSAT & ADMIN_CABANG) harus ditolak 403
            $this->actingAs($adminPusat)->putJson("/doctors/{$doctorId}/entries/{$entryId}", [
                'title' => 'Ditolak',
                'domain' => 'PELAYANAN',
                'activity_date' => now()->toDateString(),
                'credit_amount' => 10,
            ])->assertStatus(403);

            $this->actingAs($adminCabang)->deleteJson("/doctors/{$doctorId}/documents/{$docId}")
                ->assertStatus(403);

            // 0. Item berstatus DONE (terverifikasi) TIDAK BOLEH diedit atau dihapus (422)
            $this->actingAs($adminPogi)->putJson("/doctors/{$doctorId}/entries/{$entryId}", [
                'title' => 'Harus Ditolak Karena Final',
                'domain' => 'PELAYANAN',
                'activity_date' => now()->toDateString(),
                'credit_amount' => 10,
            ])->assertStatus(422);

            $this->actingAs($adminPogi)->deleteJson("/doctors/{$doctorId}/entries/{$entryId}")
                ->assertStatus(422);

            $this->actingAs($superAdmin)->putJson("/doctors/{$doctorId}/documents/{$docId}", [
                'file_name' => 'Harus_Ditolak.pdf',
                'google_drive_url' => 'https://drive.google.com/file/d/blocked/view',
            ])->assertStatus(422);

            $this->actingAs($adminPogi)->deleteJson("/doctors/{$doctorId}/documents/{$docId}")
                ->assertStatus(422);

            // Kembalikan ke status belum diverifikasi (SUBMITTED) untuk uji edit & hapus normal
            DB::table('skp_entries')->where('id', $entryId)->update(['status' => 'SUBMITTED']);
            DB::table('doctor_documents')->where('id', $docId)->update(['is_verified' => false]);

            // 1. Admin POGI mengedit entri logbook (ubah ranah ke PELAYANAN & kredit pending ke 12.5)
            $editEntryRes = $this->actingAs($adminPogi)->putJson("/doctors/{$doctorId}/entries/{$entryId}", [
                'title' => 'Workshop Fetomaternal Terkoreksi',
                'domain' => 'PELAYANAN',
                'activity_date' => now()->subDay()->toDateString(),
                'credit_amount' => 12.5,
            ]);
            $editEntryRes->assertStatus(200)
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.pendingCredits', 12.5);

            // 2. Super Admin mengedit metadata dokumen & kredit terkait
            $editDocRes = $this->actingAs($superAdmin)->putJson("/doctors/{$doctorId}/documents/{$docId}", [
                'file_name' => 'Sertifikat_Fetomaternal_Benar.pdf',
                'google_drive_url' => 'https://drive.google.com/file/d/new999/view',
                'domain' => 'PENGABDIAN',
                'credit_amount' => 4.0,
            ]);
            $editDocRes->assertStatus(200)
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.pendingCredits', 4);

            $updatedDoc = DB::table('doctor_documents')->where('id', $docId)->first();
            $this->assertEquals('Sertifikat_Fetomaternal_Benar.pdf', $updatedDoc->file_name);
            $this->assertEquals('https://drive.google.com/file/d/new999/view', $updatedDoc->google_drive_url);

            // 3. Hapus dokumen (soft delete) -> pendingCredits turun menjadi 0
            $delDocRes = $this->actingAs($adminPogi)->deleteJson("/doctors/{$doctorId}/documents/{$docId}");
            $delDocRes->assertStatus(200)
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.pendingCredits', 0);
            $this->assertNotNull(DB::table('doctor_documents')->where('id', $docId)->value('deleted_at'));

            // 4. Hapus entri logbook -> entri terhapus & kredit tetap 0
            $delEntryRes = $this->actingAs($adminPogi)->deleteJson("/doctors/{$doctorId}/entries/{$entryId}");
            $delEntryRes->assertStatus(200)
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.totalCredits', 0)
                ->assertJsonPath('data.pendingCredits', 0);

            $this->assertNull(DB::table('skp_entries')->where('id', $entryId)->first());
        } finally {
            DB::table('doctor_documents')->where('doctor_id', $doctorId)->delete();
            DB::table('skp_entries')->where('doctor_id', $doctorId)->delete();
            DB::table('doctor_skp_periods')->where('doctor_id', $doctorId)->delete();
            DB::table('audit_logs')->whereIn('entity_id', [$entryId, $docId])->delete();
            DB::table('doctors')->where('id', $doctorId)->delete();
        }
    }
}
