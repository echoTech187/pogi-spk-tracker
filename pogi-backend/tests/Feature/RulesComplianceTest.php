<?php

namespace Tests\Feature;

use App\Infrastructure\Security\NikCipher;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RulesComplianceTest extends TestCase
{
    public function test_nik_cipher_encrypts_with_aes_256_gcm_and_hashes_deterministically(): void
    {
        $nik = '3171012345670001';
        $encrypted = NikCipher::encrypt($nik);

        $this->assertStringStartsWith('GCM1:', $encrypted);
        $this->assertNotEquals($nik, $encrypted);
        $this->assertEquals($nik, NikCipher::decrypt($encrypted));

        $hash1 = NikCipher::hash($nik);
        $hash2 = NikCipher::hash('  ' . $nik . ' ');
        $this->assertEquals(64, strlen($hash1));
        $this->assertEquals($hash1, $hash2);
    }

    public function test_upload_document_requires_mandatory_google_drive_url(): void
    {
        $doctor = DB::table('doctors')->whereNotNull('assigned_pic_id')->whereNull('deleted_at')->first()
            ?? DB::table('doctors')->whereNull('deleted_at')->first();
        $admin = ($doctor && $doctor->assigned_pic_id)
            ? (User::find($doctor->assigned_pic_id) ?? User::where('role', 'ADMIN_POGI')->first())
            : User::where('role', 'ADMIN_POGI')->first();

        $response = $this->actingAs($admin)->postJson("/doctors/{$doctor->id}/documents", [
            'filename' => 'Sertifikat_Tanpa_Drive.pdf',
            'category' => 'Pembelajaran',
            'skp_value' => 2.0,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['google_drive_url']);
    }

    public function test_artisan_scheduler_commands_are_registered(): void
    {
        $this->artisan('list pogi')
            ->expectsOutputToContain('pogi:monthly-cutoff')
            ->expectsOutputToContain('pogi:wa-reminder')
            ->expectsOutputToContain('pogi:wa-process-queue')
            ->assertExitCode(0);
    }

    public function test_admin_pogi_only_sees_assigned_pic_doctors(): void
    {
        $anna = User::where('role', 'ADMIN_POGI')->first();
        $expectedCount = DB::table('doctors')
            ->whereNull('deleted_at')
            ->where('assigned_pic_id', $anna->id)
            ->count();

        $dashboard = $this->actingAs($anna)->get('/dashboard');
        $dashboard->assertStatus(200);
        $summary = $dashboard->viewData('summary');
        $this->assertEquals($expectedCount, $summary->totalDoctors);

        $doctorsPage = $this->actingAs($anna)->get('/doctors');
        $doctorsPage->assertStatus(200);
        $this->assertCount($expectedCount, $doctorsPage->viewData('doctors'));

        $provincesPage = $this->actingAs($anna)->get('/provinces');
        $provincesPage->assertStatus(200);
        foreach ($provincesPage->viewData('provinces') as $prov) {
            $this->assertGreaterThan(0, $prov['doctors']);
        }

        $otherDoctor = DB::table('doctors')
            ->whereNull('deleted_at')
            ->where('assigned_pic_id', '!=', $anna->id)
            ->first();
        if ($otherDoctor) {
            $this->actingAs($anna)->get("/doctor-detail?id={$otherDoctor->id}")->assertStatus(403);
        }
    }

    public function test_plataran_sehat_lms_password_is_two_way_encrypted_in_database(): void
    {
        $doctor = \App\Models\Doctor::first();
        $plainPass = 'SandiRahasia2026!';

        $doctor->plataran_sehat_pass_encrypted = $plainPass;
        $doctor->save();

        $rawDbValue = DB::table('doctors')->where('id', $doctor->id)->value('plataran_sehat_pass_encrypted');
        $this->assertNotEquals($plainPass, $rawDbValue);
        $this->assertStringStartsWith('eyJ', $rawDbValue);

        $fresh = $doctor->fresh();
        $this->assertEquals($plainPass, $fresh->plataran_sehat_pass_encrypted);

        // Reset to null
        $fresh->plataran_sehat_pass_encrypted = null;
        $fresh->save();
        $this->assertNull(DB::table('doctors')->where('id', $doctor->id)->value('plataran_sehat_pass_encrypted'));
    }

    public function test_manage_store_and_update_preserve_and_return_decrypted_lms_password(): void
    {
        $superAdmin = User::where('role', 'SUPER_ADMIN')->first();
        $this->assertNotNull($superAdmin);

        $plainPass = 'LmsPlataran#2026';
        $province = DB::table('provinces')->first();
        $provName = $province ? $province->name : 'Banten';

        $storeRes = $this->actingAs($superAdmin)->postJson('/manage/store', [
            'entity_type' => 'doctor',
            'name' => 'dr. Uji Enkripsi LMS, Sp.OG',
            'province' => $provName,
            'email' => 'uji.lms.' . uniqid() . '@pogi.or.id',
            'phone' => '081299988877',
            'plataran_sehat_username' => 'uji_lms_user',
            'plataran_sehat_password' => $plainPass,
        ]);

        $storeRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('item.plataran_sehat_password', $plainPass);

        $docId = $storeRes->json('item.id');
        $this->assertNotEmpty($docId);

        try {
            // Raw DB column must stay encrypted (not plaintext)
            $rawDbValue = DB::table('doctors')->where('id', $docId)->value('plataran_sehat_pass_encrypted');
            $this->assertNotEquals($plainPass, $rawDbValue);
            $this->assertStringStartsWith('eyJ', (string) $rawDbValue);

            // Eloquent accessor decrypts it cleanly
            $docModel = \App\Models\Doctor::find($docId);
            $this->assertEquals($plainPass, $docModel->plataran_sehat_pass_encrypted);

            // Updating doctor with empty/null password must NOT wipe the stored encrypted password
            $updateRes = $this->actingAs($superAdmin)->postJson("/manage/doctor/{$docId}/update", [
                'name' => 'dr. Uji Enkripsi LMS Updated, Sp.OG',
                'province' => $provName,
                'plataran_sehat_username' => 'uji_lms_user',
                'plataran_sehat_password' => null,
            ]);
            $updateRes->assertStatus(200)->assertJsonPath('success', true);

            $docModel->refresh();
            $this->assertEquals($plainPass, $docModel->plataran_sehat_pass_encrypted);
        } finally {
            DB::table('doctor_skp_periods')->where('doctor_id', $docId)->delete();
            DB::table('doctors')->where('id', $docId)->delete();
        }
    }

    public function test_super_admin_can_update_skp_regulation_settings(): void
    {
        $superAdmin = User::where('role', 'SUPER_ADMIN')->first();
        $this->assertNotNull($superAdmin);

        $getRes = $this->actingAs($superAdmin)->getJson('/manage/settings');
        $getRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('settings.regulation_name', 'KMK No. HK.01.07/MENKES/1111/2026')
            ->assertJsonPath('settings.pct_flexibility', fn($val) => (float) $val === 0.0);

        // Pastikan tampilan /manage, /dashboard, dan /doctor-detail hanya memakai komposisi Dokter & Dokter Spesialis tanpa komposisi bebas / Dokter Gigi
        $manageRes = $this->actingAs($superAdmin)->get('/manage?tab=settings');
        $manageRes->assertStatus(200)
            ->assertSee('20% – 40%')
            ->assertSee('60% – 80%')
            ->assertSee('2% – 10%')
            ->assertSee('Tidak Ada')
            ->assertDontSee('Dokter Gigi, Spesialis Gigi');

        $dashRes = $this->actingAs($superAdmin)->get('/dashboard');
        $dashRes->assertStatus(200)
            ->assertSee('20%–40%')
            ->assertSee('60%–80%')
            ->assertSee('2%–10%')
            ->assertDontSee('4. Akumulasi Bebas');

        // Verifikasi logika komposisi & plafon maksimal Dokter dan Dokter Spesialis (Pel 60-80%, Pemb 20-40%, Peng 2-10%)
        $reg = \App\Models\SkpRegulationSetting::getActiveSettings();
        $this->assertTrue($reg->isDoctorCompositionComplete(107.0, 45.0, 11.0));
        // Overloading Pembelajaran >64 (40%) tidak bisa menutupi kekurangan Pelayanan (<96)
        $this->assertFalse($reg->isDoctorCompositionComplete(85.0, 72.0, 5.0));
        // Overloading Pembelajaran = 90 (capped 64) + Pel 96 + Peng 3.2 => 64+96+3.2 = 163.2 >= 160 (tetap memenuhi)
        $this->assertTrue($reg->isDoctorCompositionComplete(96.0, 90.0, 3.2));
        // Raw 160 (Pel 96 + Pemb 61? No, Pel 96 + Pemb 60? 96+60+3.2 = 159.2 < 160; sedangkan Pemb 68 capped 64 + Pel 90? sudah gagal min Pel; tes Pemb 70 capped 64 + Pel 96 + Peng 0 -> gagal min Peng)
        $this->assertFalse($reg->isDoctorCompositionComplete(96.0, 70.0, 0.0));
        // Raw = 160 (Pemb 80 capped 64, Pel 92 < 96 min) -> false
        $this->assertFalse($reg->isDoctorCompositionComplete(92.0, 80.0, 4.0));
        // Raw = 162 (Pemb 80 capped 64, Pel 92, Peng 10 => counted 64+92+10) -> tetap false karena Pel < 96
        // Raw = 165 (Pel 96, Pemb 30 < 32, Peng 39 capped 16 => counted 96+30+16 = 142) -> false
        $this->assertFalse($reg->isDoctorCompositionComplete(96.0, 30.0, 39.0));

        // Update ke standar baku Dokter Spesialis Obgyn POGI (Pel 60%, Pemb 20%, Peng 2%)
        $postResSpesialis = $this->actingAs($superAdmin)->postJson('/manage/settings', [
            'regulation_name' => 'KMK No. HK.01.07/MENKES/1111/2026',
            'target_total_credits' => 160.0,
            'pct_pelayanan' => 60.0,
            'target_pelayanan_credits' => 96.0,
            'pct_pembelajaran' => 20.0,
            'target_pembelajaran_credits' => 32.0,
            'pct_pengabdian' => 2.0,
            'target_pengabdian_credits' => 3.2,
            'description' => 'Standar resmi Kemenkes RI KMK No. HK.01.07/MENKES/1111/2026 (Dokter dan Dokter Spesialis: Pembelajaran 20%-40%, Pelayanan 60%-80%, Pengabdian 2%-10%, Tanpa Komposisi Bebas)',
        ]);
        $postResSpesialis->assertStatus(200)
            ->assertJsonPath('settings.pct_pelayanan', fn($val) => (float) $val === 60.0)
            ->assertJsonPath('settings.target_pelayanan_credits', fn($val) => (float) $val === 96.0)
            ->assertJsonPath('settings.pct_flexibility', fn($val) => (float) $val === 0.0);

        // Non-super admin is forbidden
        $adminPogi = User::where('role', 'ADMIN_POGI')->first();
        if ($adminPogi) {
            $this->actingAs($adminPogi)->postJson('/manage/settings', [
                'regulation_name' => 'Hacked',
                'target_total_credits' => 100,
                'pct_pelayanan' => 30,
                'target_pelayanan_credits' => 30,
                'pct_pembelajaran' => 40,
                'target_pembelajaran_credits' => 40,
                'pct_pengabdian' => 10,
                'target_pengabdian_credits' => 10,
            ])->assertStatus(403);
        }
    }

    public function test_credentials_and_secrets_hygiene_fail_closed_and_config_cache_safe(): void
    {
        // 1. Sesi terenkripsi aktif di aplikasi & vercel.json
        $this->assertTrue((bool) config('session.encrypt'));
        $vercel = json_decode((string) file_get_contents(base_path('vercel.json')), true);
        $this->assertEquals('true', $vercel['env']['SESSION_ENCRYPT'] ?? null);

        // 2. Config services whatsapp & encryption_master_key terdaftar + terdokumentasi di .env.example
        $this->assertArrayHasKey('whatsapp', config('services'));
        $this->assertArrayHasKey('encryption_master_key', config('app'));
        $envExample = (string) file_get_contents(base_path('.env.example'));
        $this->assertStringContainsString('ENCRYPTION_MASTER_KEY=', $envExample);
        $this->assertStringContainsString('APP_PREVIOUS_KEYS=', $envExample);
        $this->assertStringContainsString('WHATSAPP_GATEWAY_URL=', $envExample);
        $this->assertStringContainsString('WHATSAPP_GATEWAY_TOKEN=', $envExample);
        $this->assertStringContainsString('SESSION_ENCRYPT=true', $envExample);

        // 3. Tidak ada pemanggilan env() langsung di dalam folder app/
        $appIterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(app_path()));
        foreach ($appIterator as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }
            $src = (string) file_get_contents($file->getPathname());
            $this->assertDoesNotMatchRegularExpression('/\benv\s*\(/', $src, 'Direct env() call found in ' . $file->getFilename());
        }

        // 4. NikCipher terpisah dari APP_KEY, mendukung transisi APP_KEY lama, dan fail-closed jika semua kunci kosong
        $origAppKey = config('app.key');
        $origMasterKey = config('app.encryption_master_key');
        $origPrev = config('app.previous_keys');
        try {
            config([
                'app.key' => 'base64:' . base64_encode(str_repeat('A', 32)),
                'app.encryption_master_key' => null,
                'app.previous_keys' => [],
            ]);
            $legacyCiphertext = NikCipher::encrypt('3171012345670001');

            $masterKeyA = 'base64:' . base64_encode(str_repeat('B', 32));
            config([
                'app.key' => 'base64:' . base64_encode(str_repeat('C', 32)),
                'app.encryption_master_key' => $masterKeyA,
                'app.previous_keys' => ['base64:' . base64_encode(str_repeat('A', 32))],
            ]);
            // Dekripsi data lama tetap berhasil selama masa transisi
            $this->assertEquals('3171012345670001', NikCipher::decrypt($legacyCiphertext));

            // Hash & enkripsi baru mengikuti ENCRYPTION_MASTER_KEY meski APP_KEY berubah lagi
            $newCipher = NikCipher::encrypt('3171012345670001');
            $hash1 = NikCipher::hash('3171012345670001');
            config(['app.key' => 'base64:' . base64_encode(str_repeat('D', 32))]);
            $this->assertEquals('3171012345670001', NikCipher::decrypt($newCipher));
            $this->assertEquals($hash1, NikCipher::hash('3171012345670001'));

            // Fail-closed tanpa hardcoded fallback jika semua kunci kosong
            config([
                'app.key' => null,
                'app.encryption_master_key' => null,
                'app.previous_keys' => [],
            ]);
            $this->expectException(\RuntimeException::class);
            NikCipher::encrypt('3171012345670001');
        } finally {
            config([
                'app.key' => $origAppKey,
                'app.encryption_master_key' => $origMasterKey,
                'app.previous_keys' => $origPrev,
            ]);
        }
    }

    public function test_lottie_motion_assets_and_views_are_properly_wired(): void
    {
        $this->assertFileExists(public_path('js/vendor/lottie.min.js'));
        $this->assertFileExists(public_path('js/pogi_lottie.js'));
        foreach ([
            'pogi-pulse-shield.json',
            'pogi-verified-check.json',
            'pogi-telemetry-orbit.json',
            'pogi-sync-wave.json',
        ] as $asset) {
            $path = public_path('assets/lottie/' . $asset);
            $this->assertFileExists($path);
            $decoded = json_decode((string) file_get_contents($path), true);
            $this->assertIsArray($decoded);
            $this->assertNotEmpty($decoded['layers'] ?? []);
        }

        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('/js/vendor/lottie.min.js', false)
            ->assertSee('/js/pogi_lottie.js', false)
            ->assertSee('pogi-telemetry-orbit.json', false);

        $this->get('/doctor/login')
            ->assertStatus(200)
            ->assertSee('/js/vendor/lottie.min.js', false)
            ->assertSee('/js/pogi_lottie.js', false)
            ->assertSee('pogi-sync-wave.json', false);

        $superAdmin = User::where('role', 'SUPER_ADMIN')->first();
        if ($superAdmin) {
            $this->actingAs($superAdmin)->get('/dashboard')
                ->assertStatus(200)
                ->assertSee('pogi_lottie.js', false)
                ->assertSee('pogi-telemetry-orbit.json', false);
        }
    }
}
