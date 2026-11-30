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
        $admin = User::where('role', 'ADMIN_POGI')->first();
        $doctor = DB::table('doctors')->first();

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

    public function test_super_admin_can_update_skp_regulation_settings(): void
    {
        $superAdmin = User::where('role', 'SUPER_ADMIN')->first();
        $this->assertNotNull($superAdmin);

        $getRes = $this->actingAs($superAdmin)->getJson('/manage/settings');
        $getRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('settings.regulation_name', 'KMK No. HK.01.07/MENKES/1111/2026');

        $postRes = $this->actingAs($superAdmin)->postJson('/manage/settings', [
            'regulation_name' => 'KMK No. HK.01.07/MENKES/1111/2026',
            'target_total_credits' => 160.0,
            'pct_pelayanan' => 35.0,
            'target_pelayanan_credits' => 56.0,
            'pct_pembelajaran' => 45.0,
            'target_pembelajaran_credits' => 72.0,
            'pct_pengabdian' => 5.0,
            'target_pengabdian_credits' => 8.0,
            'description' => 'Diperbarui via test',
        ]);

        $postRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('settings.description', 'Diperbarui via test');

        // Test updating to Dokter Spesialis preset (60% Pelayanan, 20% Pembelajaran, 2% Pengabdian)
        $postResSpesialis = $this->actingAs($superAdmin)->postJson('/manage/settings', [
            'regulation_name' => 'KMK No. HK.01.07/MENKES/1111/2026',
            'target_total_credits' => 160.0,
            'pct_pelayanan' => 60.0,
            'target_pelayanan_credits' => 96.0,
            'pct_pembelajaran' => 20.0,
            'target_pembelajaran_credits' => 32.0,
            'pct_pengabdian' => 2.0,
            'target_pengabdian_credits' => 3.2,
            'description' => 'Preset Dokter Spesialis Obgyn POGI (Poin 1 KMK 1111/2026)',
        ]);
        $postResSpesialis->assertStatus(200)
            ->assertJsonPath('settings.pct_pelayanan', fn($val) => (float) $val === 60.0)
            ->assertJsonPath('settings.target_pelayanan_credits', fn($val) => (float) $val === 96.0);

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
}
