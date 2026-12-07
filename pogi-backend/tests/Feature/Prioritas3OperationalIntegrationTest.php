<?php

namespace Tests\Feature;

use App\Mail\SkpFollowUpReminderMail;
use App\Models\Doctor;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class Prioritas3OperationalIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    private function createTestDoctor(array $overrides = []): object
    {
        $template = (array) DB::table('doctors')->whereNull('deleted_at')->first();
        $id = (string) Str::uuid();
        $now = Carbon::now();

        $row = array_merge($template, [
            'id' => $id,
            'user_id' => null,
            'npa_pogi' => 'NPA-P3-' . Str::upper(Str::random(8)),
            'nik_hash' => hash('sha256', $id . Str::random(8)),
            'str_number' => 'STR-P3-' . Str::upper(Str::random(8)),
            'sip_number' => 'SIP-P3-' . Str::upper(Str::random(8)),
            'created_at' => $now,
            'updated_at' => $now,
            'deleted_at' => null,
        ], $overrides);

        DB::table('doctors')->insert($row);

        return (object) $row;
    }

    public function test_dashboard_followup_honestly_reports_unconfigured_smtp_and_queues_real_email_when_smtp_configured(): void
    {
        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();
        $branch = DB::table('pogi_branches')->first();
        $this->assertNotNull($branch);

        $docEmail = 'dokter.followup.' . Str::lower(Str::random(6)) . '@pogi-test.example';
        $docWithEmailNoWa = $this->createTestDoctor([
            'full_name' => 'Dr. Email Only FollowUp',
            'branch_id' => $branch->id,
            'province_id' => $branch->province_id,
            'email' => $docEmail,
            'whatsapp_number' => '',
            'status' => 'INCOMPLETE',
        ]);
        $docWithEmailNoWaId = $docWithEmailNoWa->id;

        // 1. Ketika MAIL_MAILER=log (SMTP belum dikonfigurasi), response harus jujur & WA kosong tidak diantrekan
        config([
            'mail.default' => 'log',
            'mail.mailers.smtp.host' => null,
        ]);

        $resUnconf = $this->actingAs($superAdmin)->postJson('/dashboard/send-follow-up', [
            'target' => $branch->branch_code,
            'channels' => ['whatsapp', 'email'],
            'message' => 'Mohon lengkapi SKP [Nama Dokter].',
        ]);

        $resUnconf->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('email_configured', false)
            ->assertJsonPath('email_status', 'SKIPPED_UNCONFIGURED')
            ->assertJsonPath('email_queued_count', 0);

        $this->assertStringContainsString('SMTP belum dikonfigurasi', (string) $resUnconf->json('message'));

        $campaignIdUnconf = $resUnconf->json('campaign_id');
        $this->assertDatabaseMissing('wa_message_queue', [
            'campaign_id' => $campaignIdUnconf,
            'doctor_id' => $docWithEmailNoWaId,
        ]);
        $this->assertSame(
            0,
            DB::table('wa_message_queue')
                ->where('campaign_id', $campaignIdUnconf)
                ->where('recipient_phone', '')
                ->count()
        );

        // 2. Ketika MAIL_MAILER=smtp & host aktif, Mail::queue wajib menerima SkpFollowUpReminderMail
        Mail::fake();
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => 'smtp.pogi-test.local',
        ]);

        $resConf = $this->actingAs($superAdmin)->postJson('/dashboard/send-follow-up', [
            'target' => $branch->branch_code,
            'channels' => ['email'],
            'message' => 'Pengingat resmi SKP untuk [Nama Dokter].',
        ]);

        $resConf->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('email_configured', true)
            ->assertJsonPath('email_status', 'QUEUED');

        $this->assertGreaterThanOrEqual(1, (int) $resConf->json('email_queued_count'));
        Mail::assertQueued(SkpFollowUpReminderMail::class, function (SkpFollowUpReminderMail $mail) use ($docEmail) {
            return $mail->hasTo($docEmail);
        });
    }

    public function test_wa_reminder_command_skips_missing_phone_and_uses_kmk_capped_pace(): void
    {
        $branch = DB::table('pogi_branches')->first();
        $this->assertNotNull($branch);

        $now = Carbon::now('Asia/Jakarta');
        $startYear5 = $now->copy()->subYears(4)->subMonths(3)->toDateString();
        $endYear5 = $now->copy()->addMonths(9)->toDateString();

        // Dokter A tanpa nomor WA -> wajib dilewati (tidak boleh pakai fallback +6281200000000)
        $docNoPhone = $this->createTestDoctor([
            'full_name' => 'Dr. Tanpa Nomor WA',
            'branch_id' => $branch->id,
            'province_id' => $branch->province_id,
            'whatsapp_number' => '',
            'status' => 'INCOMPLETE',
        ]);
        $docNoPhoneId = $docNoPhone->id;

        // Dokter B dengan nomor WA & kredit Pelayanan melampaui plafon 80% (150 SKP -> capped 128 SKP + 10 Pembelajaran = 138 SKP; raw = 160)
        $validWa = '081234567890';
        $docCapped = $this->createTestDoctor([
            'full_name' => 'Dr. Capped Pace Check',
            'branch_id' => $branch->id,
            'province_id' => $branch->province_id,
            'whatsapp_number' => $validWa,
            'status' => 'INCOMPLETE',
        ]);
        $docCappedId = $docCapped->id;
        DB::table('doctor_skp_periods')->insert([
            'id' => (string) Str::uuid(),
            'doctor_id' => $docCappedId,
            'cycle_number' => 1,
            'start_date' => $startYear5,
            'end_date' => $endYear5,
            'target_total_credits' => 160.0,
            'target_pelayanan_credits' => 96.0,
            'target_pembelajaran_credits' => 32.0,
            'target_pengabdian_credits' => 3.2,
            'achieved_total_credits' => 160.0,
            'achieved_pelayanan_credits' => 150.0,
            'achieved_pembelajaran_credits' => 10.0,
            'achieved_pengabdian_credits' => 0.0,
            'is_active' => true,
            'is_completed' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $exit = Artisan::call('pogi:wa-reminder', ['--trigger' => 'H-7']);
        $this->assertSame(0, $exit);

        $latestCampaign = DB::table('wa_blast_campaigns')
            ->where('trigger_type', 'H-7')
            ->orderByDesc('created_at')
            ->first();
        $this->assertNotNull($latestCampaign);

        // Pastikan tidak ada nomor dummy fallback +6281200000000
        $this->assertDatabaseMissing('wa_message_queue', [
            'campaign_id' => $latestCampaign->id,
            'doctor_id' => $docNoPhoneId,
        ]);
        $this->assertDatabaseMissing('wa_message_queue', [
            'campaign_id' => $latestCampaign->id,
            'recipient_phone' => '+6281200000000',
        ]);

        // Dokter B masuk antrean dengan kekurangan terhitung berbasis plafon KMK (160 - 138 = 22 SKP)
        $queuedRow = DB::table('wa_message_queue')
            ->where('campaign_id', $latestCampaign->id)
            ->where('doctor_id', $docCappedId)
            ->first();
        $this->assertNotNull($queuedRow);
        $this->assertSame('+6281234567890', $queuedRow->recipient_phone);
        $this->assertStringContainsString('22 SKP', (string) $queuedRow->message_body);
    }

    public function test_doctor_document_upload_and_update_enforce_strict_google_drive_domain(): void
    {
        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();
        $doctor = Doctor::whereNull('deleted_at')->firstOrFail();

        // 1. Tolak host eksternal non-Google Drive pada uploadDocument
        $this->actingAs($superAdmin)->postJson("/doctors/{$doctor->id}/documents", [
            'filename' => 'Sertifikat Palsu.pdf',
            'category' => 'Pembelajaran',
            'skp_value' => 5,
            'google_drive_url' => 'https://evil-phishing.example.com/file.pdf',
        ])->assertStatus(422)->assertJsonValidationErrors(['google_drive_url']);

        // 2. Tolak HTTP (non-HTTPS) pada Google Drive
        $this->actingAs($superAdmin)->postJson("/doctors/{$doctor->id}/documents", [
            'filename' => 'Sertifikat Non HTTPS.pdf',
            'category' => 'Pembelajaran',
            'skp_value' => 5,
            'google_drive_url' => 'http://drive.google.com/file/d/abc123/view',
        ])->assertStatus(422)->assertJsonValidationErrors(['google_drive_url']);

        // 3. Tolak domain Drive tanpa path berkas
        $this->actingAs($superAdmin)->postJson("/doctors/{$doctor->id}/documents", [
            'filename' => 'Link Kosong.pdf',
            'category' => 'Pembelajaran',
            'skp_value' => 5,
            'google_drive_url' => 'https://drive.google.com/',
        ])->assertStatus(422)->assertJsonValidationErrors(['google_drive_url']);

        // 4. Terima URL resmi HTTPS drive.google.com
        $uploadOk = $this->actingAs($superAdmin)->postJson("/doctors/{$doctor->id}/documents", [
            'filename' => 'Sertifikat Resmi.pdf',
            'category' => 'Pembelajaran',
            'skp_value' => 4,
            'google_drive_url' => 'https://drive.google.com/file/d/1OfficialPogiCert/view',
        ]);
        $uploadOk->assertStatus(200)->assertJsonPath('success', true);

        $docId = DB::table('doctor_documents')
            ->where('doctor_id', $doctor->id)
            ->where('file_name', 'Sertifikat Resmi.pdf')
            ->orderByDesc('created_at')
            ->value('id');
        $this->assertNotNull($docId);

        // 5. Tolak host non-Drive pada updateDocument
        $this->actingAs($superAdmin)->putJson("/doctors/{$doctor->id}/documents/{$docId}", [
            'file_name' => 'Sertifikat Resmi Edit.pdf',
            'google_drive_url' => 'https://dropbox.com/s/fake/file.pdf',
        ])->assertStatus(422)->assertJsonValidationErrors(['google_drive_url']);

        // 6. Terima docs.google.com resmi pada updateDocument
        $this->actingAs($superAdmin)->putJson("/doctors/{$doctor->id}/documents/{$docId}", [
            'file_name' => 'Sertifikat Resmi Edit.pdf',
            'google_drive_url' => 'https://docs.google.com/document/d/1OfficialPogiDoc/edit',
        ])->assertStatus(200)->assertJsonPath('success', true);
    }

    public function test_cron_endpoints_enforce_cron_secret_and_vercel_json_declares_crons(): void
    {
        // 1. Fail-closed ketika CRON_SECRET belum di-set
        config(['services.cron.secret' => '']);
        $this->getJson('/api/cron/wa-reminder?trigger=H-7')->assertStatus(401);

        // 2. Tolak request tanpa token atau token salah ketika CRON_SECRET aktif
        config(['services.cron.secret' => 'pogi-cron-secret-2026']);
        $this->getJson('/api/cron/wa-reminder?trigger=H-7')->assertStatus(401);
        $this->withHeader('Authorization', 'Bearer wrong-token')
            ->getJson('/api/cron/monthly-cutoff?year=2029&month=5')
            ->assertStatus(401);

        // 3. Eksekusi berhasil dengan Bearer CRON_SECRET valid
        $this->withHeader('Authorization', 'Bearer pogi-cron-secret-2026')
            ->getJson('/api/cron/wa-reminder?trigger=H-7')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('executed', true)
            ->assertJsonPath('trigger', 'H-7');

        $this->withHeader('X-Cron-Secret', 'pogi-cron-secret-2026')
            ->postJson('/api/cron/monthly-cutoff', ['year' => 2029, 'month' => 5])
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('executed', true);

        $this->assertDatabaseHas('monthly_cutoff_snapshots', [
            'period_year' => 2029,
            'period_month' => 5,
            'is_locked' => true,
        ]);

        // 4. Pastikan vercel.json memiliki konfigurasi crons resmi
        $vercel = json_decode((string) file_get_contents(base_path('vercel.json')), true);
        $cronPaths = array_column($vercel['crons'] ?? [], 'path');
        $this->assertContains('/api/cron/wa-reminder', $cronPaths);
        $this->assertContains('/api/cron/monthly-cutoff', $cronPaths);
    }
}
