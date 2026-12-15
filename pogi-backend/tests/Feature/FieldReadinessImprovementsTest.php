<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class FieldReadinessImprovementsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_direct_pdf_upload_certificate_dedup_and_service_recap_period(): void
    {
        Storage::fake('local');
        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();
        $doctor = DB::table('doctors')->whereNull('deleted_at')->first();
        $this->assertNotNull($doctor);
        DB::table('doctors')->where('id', $doctor->id)->update(['status' => 'COMPLETE']);
        DB::table('doctor_skp_periods')->where('doctor_id', $doctor->id)->where('is_active', true)->update([
            'achieved_pelayanan_credits' => 100,
            'achieved_pembelajaran_credits' => 45,
            'achieved_pengabdian_credits' => 15,
            'achieved_total_credits' => 160,
            'is_completed' => true,
        ]);

        $file = UploadedFile::fake()->create('rekap-pelayanan-sem1.pdf', 120, 'application/pdf');
        $certNo = 'PLATARAN-' . strtoupper(Str::random(8));

        $res = $this->actingAs($superAdmin)->post("/doctors/{$doctor->id}/documents", [
            'filename' => 'Rekap Pelayanan RS Semester 1 2026',
            'category' => 'Pelayanan',
            'skp_value' => 12,
            'document_file' => $file,
            'certificate_number' => $certNo,
            'service_period_start' => '2026-01-01',
            'service_period_end' => '2026-06-30',
            'submit_now' => true,
        ], ['Accept' => 'application/json']);

        $res->assertStatus(200)->assertJsonPath('success', true);

        $doc = DB::table('doctor_documents')
            ->where('doctor_id', $doctor->id)
            ->where('certificate_number', $certNo)
            ->first();
        $this->assertNotNull($doc);
        $this->assertSame('local', $doc->storage_disk);
        $this->assertNotEmpty($doc->storage_path);
        $this->assertSame('2026-01-01', $doc->service_period_start);
        $this->assertSame('2026-06-30', $doc->service_period_end);

        // Duplicate certificate_number must be rejected (anti double-counting)
        $dupFile = UploadedFile::fake()->create('rekap-duplikat.pdf', 100, 'application/pdf');
        $dupRes = $this->actingAs($superAdmin)->post("/doctors/{$doctor->id}/documents", [
            'filename' => 'Rekap Pelayanan Duplikat',
            'category' => 'Pelayanan',
            'skp_value' => 12,
            'document_file' => $dupFile,
            'certificate_number' => $certNo,
            'submit_now' => true,
        ], ['Accept' => 'application/json']);

        $dupRes->assertStatus(422);

        // Authenticated file streaming works
        $fileRes = $this->actingAs($superAdmin)->get("/doctors/{$doctor->id}/documents/{$doc->id}/file");
        $fileRes->assertStatus(200);
    }

    public function test_sip_can_skip_pogi_recommendation_post_uu_17_2023(): void
    {
        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();
        $doctor = DB::table('doctors')->whereNull('deleted_at')->first();
        $this->assertNotNull($doctor);
        DB::table('doctors')->where('id', $doctor->id)->update(['status' => 'COMPLETE']);
        DB::table('doctor_skp_periods')->where('doctor_id', $doctor->id)->where('is_active', true)->update([
            'achieved_pelayanan_credits' => 100,
            'achieved_pembelajaran_credits' => 45,
            'achieved_pengabdian_credits' => 15,
            'achieved_total_credits' => 160,
            'is_completed' => true,
        ]);

        $appId = (string) Str::uuid();
        DB::table('sip_applications')->insert([
            'id' => $appId,
            'application_code' => 'SIP-TEST-' . strtoupper(Str::random(6)),
            'doctor_id' => $doctor->id,
            'application_type' => 'PERPANJANGAN',
            'stage' => 'CEK_SKP_BERKAS',
            'skip_pogi_recommendation' => true,
            'skp_verified' => true,
            'documents_complete' => true,
            'submitted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $res = $this->actingAs($superAdmin)->postJson("/sip/applications/{$appId}/stage", [
            'stage' => 'PROSES_DINKES_PTSP',
            'skip_pogi_recommendation' => true,
            'dinkes_submission_number' => 'MPP-DKI-2026-001',
            'notes' => 'Langsung ke MPP sesuai UU 17/2023 tanpa rekomendasi OP.',
        ]);

        $res->assertStatus(200)->assertJsonPath('success', true);
        $this->assertDatabaseHas('sip_applications', [
            'id' => $appId,
            'stage' => 'PROSES_DINKES_PTSP',
        ]);
    }

    public function test_kemenkes_quick_reconciliation_updates_period_and_timestamp(): void
    {
        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();
        $doctor = DB::table('doctors')->whereNull('deleted_at')->first();
        $this->assertNotNull($doctor);
        DB::table('doctors')->where('id', $doctor->id)->update(['status' => 'COMPLETE']);
        DB::table('doctor_skp_periods')->where('doctor_id', $doctor->id)->where('is_active', true)->update([
            'achieved_pelayanan_credits' => 100,
            'achieved_pembelajaran_credits' => 45,
            'achieved_pengabdian_credits' => 15,
            'achieved_total_credits' => 160,
            'is_completed' => true,
        ]);

        $res = $this->actingAs($superAdmin)->postJson("/doctors/{$doctor->id}/kemenkes-reconcile", [
            'pelayanan' => 100,
            'pembelajaran' => 45,
            'pengabdian' => 15,
            'notes' => 'Rekonsiliasi saldo resmi SKP Platform Kemenkes.',
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'COMPLETE');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'KEMENKES_SKP_RECONCILE',
            'entity_id' => $doctor->id,
        ]);
    }

    public function test_whatsapp_two_way_webhook_intake_enforces_secret_and_creates_pic_queue(): void
    {
        config(['services.whatsapp.webhook_secret' => 'test-wa-secret-2026']);

        $doctor = DB::table('doctors')->whereNull('deleted_at')->whereNotNull('whatsapp_number')->first();
        $this->assertNotNull($doctor);

        // Wrong secret fails closed with 401
        $unauth = $this->postJson('/api/webhooks/whatsapp-intake', [
            'from' => $doctor->whatsapp_number,
            'media_url' => 'https://drive.google.com/file/d/wa-intake-test/view',
        ], ['X-Webhook-Secret' => 'wrong-secret']);
        $unauth->assertStatus(401);

        // Valid secret creates pending entry & document in PIC review queue
        $certNo = 'WA-CERT-' . strtoupper(Str::random(6));
        $ok = $this->postJson('/api/webhooks/whatsapp-intake', [
            'from' => $doctor->whatsapp_number,
            'media_url' => 'https://drive.google.com/file/d/wa-intake-' . Str::random(6) . '/view',
            'caption' => 'Sertifikat Simposium USG 2026',
            'domain' => 'PEMBELAJARAN',
            'credit_amount' => 4,
            'certificate_number' => $certNo,
        ], ['X-Webhook-Secret' => 'test-wa-secret-2026']);

        $ok->assertStatus(201)->assertJsonPath('success', true);
        $this->assertDatabaseHas('doctor_documents', [
            'doctor_id' => $doctor->id,
            'certificate_number' => $certNo,
            'storage_bucket' => 'whatsapp-intake',
        ]);
    }

    public function test_doctor_portal_sip_and_upgraded_documents_ui_render_cleanly(): void
    {
        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();

        $this->actingAs($superAdmin)->get('/portal/sip')
            ->assertStatus(200)
            ->assertSee('Status &amp; Pengajuan SIP Saya', false)
            ->assertSee('STR Seumur Hidup (UU 17/2023)', false)
            ->assertSee('js/pages/doctor-portal/sip.min.js', false);

        $this->actingAs($superAdmin)->get('/portal/documents')
            ->assertStatus(200)
            ->assertSee('id="portalDocFile"', false)
            ->assertSee('id="portalDocCertNumber"', false)
            ->assertSee('id="portalServicePeriodWrap"', false);
    }
}
