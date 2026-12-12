<?php

namespace Tests\Feature;

use App\Mail\SkpFollowUpReminderMail;
use App\Models\Doctor;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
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

    public function test_wa_blast_supports_doctor_ids_checklist_and_fails_closed_on_unknown_target(): void
    {
        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();
        $branch = DB::table('pogi_branches')->first();
        $this->assertNotNull($branch);

        $docA = $this->createTestDoctor([
            'full_name' => 'Dr. Checklist Terpilih A',
            'branch_id' => $branch->id,
            'province_id' => $branch->province_id,
            'whatsapp_number' => '081234500001',
            'status' => 'INCOMPLETE',
        ]);
        $docB = $this->createTestDoctor([
            'full_name' => 'Dr. Checklist Tidak Dipilih B',
            'branch_id' => $branch->id,
            'province_id' => $branch->province_id,
            'whatsapp_number' => '081234500002',
            'status' => 'INCOMPLETE',
        ]);

        // 1. Kirim dengan checklist spesifik (hanya docA yang dicentang)
        $resFiltered = $this->actingAs($superAdmin)->postJson('/dashboard/send-follow-up', [
            'target' => $branch->branch_code,
            'doctor_ids' => [$docA->id],
            'channels' => ['whatsapp'],
            'message' => 'Pengingat spesifik untuk [Nama Dokter].',
        ]);
        $resFiltered->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('recipients_count', 1);

        $campaignId = $resFiltered->json('campaign_id');
        $this->assertDatabaseHas('wa_message_queue', [
            'campaign_id' => $campaignId,
            'doctor_id' => $docA->id,
        ]);
        $this->assertDatabaseMissing('wa_message_queue', [
            'campaign_id' => $campaignId,
            'doctor_id' => $docB->id,
        ]);

        // Pastikan Riwayat Aksi Terbaru di workspace dokter juga menampilkan aksi WA tersebut
        $wsRes = $this->actingAs($superAdmin)->getJson("/doctors/{$docA->id}/workspace");
        $wsRes->assertStatus(200)->assertJsonPath('success', true);
        $actions = collect($wsRes->json('admin_logs') ?? [])->pluck('action')->all();
        $this->assertTrue(
            collect($actions)->contains(fn ($a) => str_contains((string) $a, 'WhatsApp')),
            'Workspace admin_logs harus mencakup riwayat pengiriman WhatsApp dokter.'
        );

        // 2. Target wilayah tidak dikenal harus fail-closed (0 penerima, bukan broadcast nasional)
        $resUnknown = $this->actingAs($superAdmin)->postJson('/dashboard/send-follow-up', [
            'target' => 'Provinsi_Tidak_Dikenal_XYZ',
            'channels' => ['whatsapp'],
            'message' => 'Tes fail closed',
        ]);
        $resUnknown->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('recipients_count', 0)
            ->assertJsonPath('wa_queued_count', 0);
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

    public function test_wa_reminder_is_idempotent_for_repeated_cron_execution(): void
    {
        $branch = DB::table('pogi_branches')->firstOrFail();
        $doctor = $this->createTestDoctor([
            'full_name' => 'Dr. Idempotent Reminder',
            'branch_id' => $branch->id,
            'province_id' => $branch->province_id,
            'whatsapp_number' => '081234567890',
            'status' => 'INCOMPLETE',
        ]);
        Carbon::setTestNow(Carbon::create(2030, 11, 15, 8, 0, 0, 'Asia/Jakarta'));

        try {
            $this->assertSame(0, Artisan::call('pogi:wa-reminder', ['--trigger' => 'H-7']));
            $this->assertSame(0, Artisan::call('pogi:wa-reminder', ['--trigger' => 'H-7']));
        } finally {
            Carbon::setTestNow();
        }

        $campaignId = (string) \Ramsey\Uuid\Uuid::uuid5(\Ramsey\Uuid\Uuid::NAMESPACE_URL, 'pogi-wa-reminder:2030-11:H-7');
        $this->assertSame(1, DB::table('wa_blast_campaigns')->where('id', $campaignId)->count());
        $this->assertSame(1, DB::table('wa_message_queue')->where('campaign_id', $campaignId)->where('doctor_id', $doctor->id)->count());
    }

    public function test_wa_queue_does_not_process_messages_before_scheduled_at(): void
    {
        $branch = DB::table('pogi_branches')->firstOrFail();
        $doctor = $this->createTestDoctor(['branch_id' => $branch->id, 'province_id' => $branch->province_id]);
        $queueId = (string) Str::uuid();
        DB::table('wa_message_queue')->insert([
            'id' => $queueId,
            'doctor_id' => $doctor->id,
            'recipient_phone' => '081234567890',
            'recipient_name' => $doctor->full_name,
            'message_body' => 'Future scheduled test message',
            'status' => 'QUEUED',
            'retry_count' => 0,
            'jitter_ms' => 1500,
            'scheduled_at' => Carbon::now('Asia/Jakarta')->addHour(),
            'created_at' => Carbon::now('Asia/Jakarta'),
        ]);

        $this->assertSame(0, Artisan::call('pogi:wa-process-queue', ['--limit' => 1]));
        $this->assertDatabaseHas('wa_message_queue', ['id' => $queueId, 'status' => 'QUEUED']);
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

    public function test_whatsapp_gateway_supports_both_generic_and_openwa_drivers(): void
    {
        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();
        $branch = DB::table('pogi_branches')->first();
        $this->assertNotNull($branch);

        $doctor = $this->createTestDoctor([
            'full_name' => 'Dr. Uji Gateway OpenWA',
            'branch_id' => $branch->id,
            'province_id' => $branch->province_id,
            'whatsapp_number' => '081234567890',
            'status' => 'INCOMPLETE',
        ]);

        // 1. Driver OpenWA: kirim OTP via POST /api/sessions/{sessionId}/messages/send-text + X-API-Key + chatId @c.us
        Http::fake([
            'http://openwa.local:2785/*' => Http::response(['messageId' => 'msg-openwa-001'], 201),
            'https://generic-wa.local/*' => Http::response(['ok' => true], 200),
        ]);

        config([
            'services.whatsapp.driver' => 'openwa',
            'services.whatsapp.gateway_url' => 'http://openwa.local:2785',
            'services.whatsapp.gateway_token' => 'openwa-secret-key',
            'services.whatsapp.openwa_session_id' => 'pogi-otp',
        ]);

        $inviteRes = $this->actingAs($superAdmin)->postJson("/doctors/{$doctor->id}/consent-invite");
        $inviteRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('otp_dispatched_via_gateway', true)
            ->assertJsonPath('wa_dispatched_via_gateway', true)
            ->assertJsonPath('wa_url', null);

        Http::assertSent(function ($request) {
            return $request->url() === 'http://openwa.local:2785/api/sessions/pogi-otp/messages/send-text'
                && $request->hasHeader('X-API-Key', 'openwa-secret-key')
                && ($request['chatId'] ?? null) === '6281234567890@c.us'
                && str_contains((string) ($request['text'] ?? ''), '/consent-akses/');
        });

        Http::assertSent(function ($request) {
            return $request->url() === 'http://openwa.local:2785/api/sessions/pogi-otp/messages/send-text'
                && $request->hasHeader('X-API-Key', 'openwa-secret-key')
                && ($request['chatId'] ?? null) === '6281234567890@c.us'
                && str_contains((string) ($request['text'] ?? ''), 'Kode OTP Rahasia');
        });

        // 2. Uji antrean ProcessWaQueueCommand memakai OpenWA driver -> status menjadi SENT
        DB::table('wa_message_queue')
            ->where('status', 'QUEUED')
            ->update(['status' => 'SKIPPED_TEST']);

        $campaignId = (string) Str::uuid();
        DB::table('wa_blast_campaigns')->insert([
            'id' => $campaignId,
            'title' => 'Uji OpenWA Queue',
            'trigger_type' => 'MANUAL',
            'template_type' => 'REMINDER',
            'message_template' => 'Test',
            'total_recipients' => 1,
            'successful_sends' => 0,
            'failed_sends' => 0,
            'created_by_user_id' => $superAdmin->id,
            'created_at' => Carbon::now(),
        ]);

        $queueId = (string) Str::uuid();
        DB::table('wa_message_queue')->insert([
            'id' => $queueId,
            'campaign_id' => $campaignId,
            'doctor_id' => $doctor->id,
            'recipient_phone' => '081234567890',
            'recipient_name' => $doctor->full_name,
            'message_body' => 'Pengingat SKP OpenWA uji coba.',
            'status' => 'QUEUED',
            'retry_count' => 0,
            'jitter_ms' => 1500,
            'scheduled_at' => Carbon::now(),
            'created_at' => Carbon::now(),
        ]);

        $this->assertSame(0, Artisan::call('pogi:wa-process-queue', ['--limit' => 5]));
        $this->assertDatabaseHas('wa_message_queue', [
            'id' => $queueId,
            'status' => 'SENT',
        ]);
        $this->assertDatabaseHas('wa_blast_campaigns', [
            'id' => $campaignId,
            'successful_sends' => 1,
        ]);

        // 3. Driver generic tetap kompatibel mundur (Authorization Bearer + to/message)
        config([
            'services.whatsapp.driver' => 'generic',
            'services.whatsapp.gateway_url' => 'https://generic-wa.local/send',
            'services.whatsapp.gateway_token' => 'generic-bearer-token',
        ]);

        $gateway = app(\App\Infrastructure\External\WhatsApp\WhatsAppGatewayService::class);
        $genericResult = $gateway->sendText('081298765432', 'Halo Generic');
        $this->assertTrue($genericResult['sent']);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://generic-wa.local/send'
                && $request->hasHeader('Authorization', 'Bearer generic-bearer-token')
                && ($request['to'] ?? null) === '+6281298765432'
                && ($request['message'] ?? null) === 'Halo Generic';
        });

        // 4. OpenWA fallback resolusi nama sesi ("pogi-bot") -> UUID dari /api/sessions jika POST nama sesi ditolak HTTP 400
        Http::fake([
            'http://openwa-uuid.local:2785/api/sessions/pogi-bot/messages/send-text' => Http::response(['message' => 'Session is not active'], 400),
            'http://openwa-uuid.local:2785/api/sessions' => Http::response([
                ['id' => '58c165d8-cd94-4727-a211-e5add9d3dfd6', 'name' => 'pogi-bot', 'status' => 'ready'],
            ], 200),
            'http://openwa-uuid.local:2785/api/sessions/58c165d8-cd94-4727-a211-e5add9d3dfd6/messages/send-text' => Http::response(['messageId' => 'msg-uuid-ok'], 201),
        ]);
        config([
            'services.whatsapp.driver' => 'openwa',
            'services.whatsapp.gateway_url' => 'http://openwa-uuid.local:2785',
            'services.whatsapp.gateway_token' => 'openwa-secret-key',
            'services.whatsapp.openwa_session_id' => 'pogi-bot',
        ]);

        $uuidResult = $gateway->sendText('087875856918', 'Uji resolusi UUID OpenWA');
        $this->assertTrue($uuidResult['sent']);
        Http::assertSent(fn ($req) => $req->url() === 'http://openwa-uuid.local:2785/api/sessions/58c165d8-cd94-4727-a211-e5add9d3dfd6/messages/send-text');
    }

    public function test_wa_queue_retries_transient_5xx_and_fails_permanently_on_400(): void
    {
        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();
        $branch = DB::table('pogi_branches')->first();
        $this->assertNotNull($branch);

        $doctor = $this->createTestDoctor([
            'full_name' => 'Dr. Uji Retry WA',
            'branch_id' => $branch->id,
            'province_id' => $branch->province_id,
            'whatsapp_number' => '081234567899',
            'status' => 'INCOMPLETE',
        ]);

        DB::table('wa_message_queue')->where('status', 'QUEUED')->update(['status' => 'SKIPPED_TEST']);

        $campaignId = (string) Str::uuid();
        DB::table('wa_blast_campaigns')->insert([
            'id' => $campaignId,
            'title' => 'Uji Retry Transient vs 400',
            'trigger_type' => 'MANUAL',
            'template_type' => 'REMINDER',
            'message_template' => 'Test',
            'total_recipients' => 2,
            'successful_sends' => 0,
            'failed_sends' => 0,
            'created_by_user_id' => $superAdmin->id,
            'created_at' => Carbon::now(),
        ]);

        $transientId = (string) Str::uuid();
        $permanentId = (string) Str::uuid();
        DB::table('wa_message_queue')->insert([
            [
                'id' => $transientId,
                'campaign_id' => $campaignId,
                'doctor_id' => $doctor->id,
                'recipient_phone' => '+6281234567891',
                'recipient_name' => 'Transient 503',
                'message_body' => 'Retry 503',
                'status' => 'QUEUED',
                'retry_count' => 0,
                'jitter_ms' => 1500,
                'scheduled_at' => Carbon::now(),
                'created_at' => Carbon::now(),
            ],
            [
                'id' => $permanentId,
                'campaign_id' => $campaignId,
                'doctor_id' => $doctor->id,
                'recipient_phone' => '+6281234567892',
                'recipient_name' => 'Permanent 400',
                'message_body' => 'Permanent 400',
                'status' => 'QUEUED',
                'retry_count' => 0,
                'jitter_ms' => 1500,
                'scheduled_at' => Carbon::now(),
                'created_at' => Carbon::now(),
            ],
        ]);

        Http::fake([
            'https://retry-wa.local/send' => function ($request) {
                $to = (string) ($request['to'] ?? '');
                if ($to === '+6281234567891') {
                    return Http::response(['error' => 'upstream down'], 503);
                }
                return Http::response(['error' => 'not registered'], 400);
            },
        ]);
        config([
            'services.whatsapp.driver' => 'generic',
            'services.whatsapp.gateway_url' => 'https://retry-wa.local/send',
            'services.whatsapp.gateway_token' => 'retry-token',
        ]);

        $this->assertSame(0, Artisan::call('pogi:wa-process-queue', ['--limit' => 5]));

        $this->assertDatabaseHas('wa_message_queue', [
            'id' => $transientId,
            'status' => 'QUEUED',
            'retry_count' => 1,
        ]);
        $this->assertDatabaseHas('wa_message_queue', [
            'id' => $permanentId,
            'status' => 'FAILED',
            'retry_count' => 1,
        ]);
        $this->assertDatabaseHas('wa_blast_campaigns', [
            'id' => $campaignId,
            'failed_sends' => 1,
        ]);
    }

    public function test_workspace_summary_includes_consent_audit_and_immediate_wa_batch(): void
    {
        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();
        $branch = DB::table('pogi_branches')->first();
        $this->assertNotNull($branch);

        $doctor = $this->createTestDoctor([
            'full_name' => 'Dr. Consent & Immediate WA',
            'branch_id' => $branch->id,
            'province_id' => $branch->province_id,
            'whatsapp_number' => '081234567888',
            'status' => 'INCOMPLETE',
        ]);

        $consentId = (string) Str::uuid();
        DB::table('doctor_kemenkes_consents')->insert([
            'id' => $consentId,
            'doctor_id' => $doctor->id,
            'recipient_user_id' => $superAdmin->id,
            'letter_number' => 'SP-POGI-TEST-01',
            'doctor_name' => $doctor->full_name,
            'specialization' => 'Spesialis Obstetri dan Ginekologi (Sp.OG)',
            'str_number' => '32.73.100.2.21.9999',
            'kemenkes_membership_id' => 'KEM-TEST-01',
            'birth_place' => 'Jakarta',
            'birth_date' => '1985-01-01',
            'address' => 'Jl. Kesehatan No. 1, Jakarta',
            'phone_email' => '081234567888 / dr.test@pogi.or.id',
            'recipient_name' => $superAdmin->full_name,
            'recipient_title' => 'Administrator PP POGI',
            'recipient_contact' => $superAdmin->email ?? 'admin@pogi.or.id',
            'purpose' => 'Pemantauan kecukupan 160 SKP dan pengurusan SIP',
            'signature_data_url' => 'data:image/png;base64,iVBORw0KGgo=',
            'signed_location' => 'Jakarta',
            'signed_at' => Carbon::now(),
            'valid_from' => Carbon::now()->toDateString(),
            'valid_until' => Carbon::now()->addYears(5)->toDateString(),
            'status' => 'ACTIVE',
            'admin_verification_status' => 'PENDING_REVIEW',
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        DB::table('audit_logs')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $superAdmin->id,
            'action' => 'SIGN_KEMENKES_ACCESS_CONSENT',
            'entity_name' => 'doctor_kemenkes_consents',
            'entity_id' => $consentId,
            'created_at' => Carbon::now(),
        ]);

        Http::fake([
            'https://immediate-wa.local/send' => Http::response(['ok' => true], 200),
        ]);
        config([
            'services.whatsapp.driver' => 'generic',
            'services.whatsapp.gateway_url' => 'https://immediate-wa.local/send',
            'services.whatsapp.gateway_token' => 'imm-token',
        ]);

        $res = $this->actingAs($superAdmin)->postJson('/dashboard/send-follow-up', [
            'doctor_id' => $doctor->id,
            'target' => $branch->branch_code,
            'channels' => ['whatsapp'],
            'message' => 'Pengingat cepat [Nama Dokter].',
        ]);
        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('wa_dispatched_count', 1);

        $wsRes = $this->actingAs($superAdmin)->getJson("/doctors/{$doctor->id}/workspace");
        $wsRes->assertStatus(200);
        $actions = collect($wsRes->json('admin_logs') ?? [])->pluck('action')->all();
        $this->assertContains('Persetujuan Akses Kemenkes', $actions);
        $this->assertContains('Pengingat WhatsApp Terkirim', $actions);
    }
}
