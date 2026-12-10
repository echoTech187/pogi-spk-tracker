<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SipDashboardAndCutoffTest extends TestCase
{
    public function test_meeting_minutes_wording_and_haki_updates(): void
    {
        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();

        $doctorsRes = $this->actingAs($superAdmin)->get('/doctors');
        $doctorsRes->assertStatus(200)
            ->assertSee('Direktori Kecukupan SKP Anggota POGI')
            ->assertSee('Cari Nama Dokter / Cabang / No POGI')
            ->assertDontSee('Tenaga Kesehatan')
            ->assertDontSee('Direktori Tenaga Medis');

        $reportsRes = $this->actingAs($superAdmin)->get('/reports');
        $reportsRes->assertStatus(200)
            ->assertSee('Cutoff: Akhir Bulan (23:59 WIB)')
            ->assertSee('Sistem Penyimpanan Terpadu PP POGI')
            ->assertDontSee('Impruve.Id')
            ->assertDontSee('Setiap tgl 1');

        $perfRes = $this->actingAs($superAdmin)->get('/admin-performance');
        $perfRes->assertStatus(200)
            ->assertSee('menjelang akhir bulan')
            ->assertDontSee('menjelang tanggal 1');
    }

    public function test_scheduler_registers_end_of_month_cutoff_and_h7_h2_reminders(): void
    {
        $events = collect(app(Schedule::class)->events());

        $cutoffEvent = $events->first(fn($e) => str_contains((string) $e->command, 'pogi:monthly-cutoff'));
        $h7Event = $events->first(fn($e) => str_contains((string) $e->command, '--trigger=H-7'));
        $h2Event = $events->first(fn($e) => str_contains((string) $e->command, '--trigger=H-2'));

        $this->assertNotNull($cutoffEvent);
        $this->assertNotNull($h7Event);
        $this->assertNotNull($h2Event);

        $this->assertSame('Asia/Jakarta', $cutoffEvent->timezone);
        $this->assertStringStartsWith('59 23 ', $cutoffEvent->expression);
        $this->assertStringStartsWith('0 8 ', $h7Event->expression);
        $this->assertStringStartsWith('0 8 ', $h2Event->expression);
    }

    public function test_monthly_cutoff_command_uses_end_of_month_timestamp(): void
    {
        $year = 2030;
        $month = 2; // Februari non-kabisat -> 28 Feb 2030 23:59

        DB::table('monthly_cutoff_snapshots')
            ->where('period_year', $year)
            ->where('period_month', $month)
            ->delete();

        $this->artisan('pogi:monthly-cutoff', ['--year' => $year, '--month' => $month])
            ->assertExitCode(0);

        $snapshot = DB::table('monthly_cutoff_snapshots')
            ->where('period_year', $year)
            ->where('period_month', $month)
            ->first();

        $this->assertNotNull($snapshot);
        $this->assertEquals('2030-02-28 23:59:00', Carbon::parse($snapshot->cutoff_timestamp)->format('Y-m-d H:i:s'));

        $disk = Storage::disk(config('filesystems.default'));
        $this->assertTrue($disk->exists($snapshot->pdf_storage_key));
        $pdfBytes = $disk->get($snapshot->pdf_storage_key);
        $this->assertStringStartsWith('%PDF-', $pdfBytes);
        $this->assertSame(hash('sha256', $pdfBytes), $snapshot->pdf_sha256);
        $this->assertSame(strlen($pdfBytes), (int) $snapshot->pdf_file_size_bytes);

        // Cleanup synthetic snapshot and generated artifact.
        $disk->delete($snapshot->pdf_storage_key);
        DB::table('monthly_doctor_cutoff_details')->where('snapshot_id', $snapshot->id)->delete();
        DB::table('monthly_cutoff_snapshots')->where('id', $snapshot->id)->delete();
        DB::table('audit_logs')->where('entity_id', $snapshot->id)->delete();
    }

    public function test_sip_dashboard_renders_workflow_and_supports_application_lifecycle(): void
    {
        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();

        $page = $this->actingAs($superAdmin)->get('/sip');
        $page->assertStatus(200)
            ->assertSee('Dashboard Pengurusan &amp; Pemantauan SIP', false)
            ->assertSee('Pengajuan')
            ->assertSee('Cek SKP & Berkas')
            ->assertSee('Rekomendasi POGI')
            ->assertSee('Dinkes / PTSP')
            ->assertSee('SIP Terbit');

        $applications = $page->viewData('applications');
        $this->assertNotEmpty($applications);

        // Pilih satu dokter nyata dan simpan nilai SIP aslinya agar dapat dikembalikan setelah tes
        $doctor = DB::table('doctors')->whereNull('deleted_at')->first();
        $this->assertNotNull($doctor);
        $origSip = $doctor->sip_number;
        $origExpiry = $doctor->sip_expiry_date;
        $origStatus = $doctor->status;

        $createRes = $this->actingAs($superAdmin)->postJson('/sip/applications', [
            'doctor_id' => $doctor->id,
            'application_type' => 'PERPANJANGAN',
            'facility_name' => 'RS Uji Coba POGI',
            'notes' => 'Pengujian alur SIP otomatis PHPUnit',
        ]);

        $createRes->assertStatus(201)->assertJsonPath('success', true);
        $appId = $createRes->json('application_id');
        $this->assertNotEmpty($appId);

        try {
            // Tahap 2: Cek Kecukupan SKP & Berkas
            $checkRes = $this->actingAs($superAdmin)->postJson("/sip/applications/{$appId}/stage", [
                'stage' => 'CEK_SKP_BERKAS',
                'documents_complete' => true,
            ]);
            $checkRes->assertStatus(200)->assertJsonPath('stage', 'CEK_SKP_BERKAS');

            // Tolak lompat tahap langsung ke SIP_TERBIT
            $this->actingAs($superAdmin)->postJson("/sip/applications/{$appId}/stage", [
                'stage' => 'SIP_TERBIT',
                'issued_sip_number' => 'SKIP-TEST',
                'issued_sip_expiry_date' => '2031-12-31',
            ])->assertStatus(422);

            // Jika dokter masih INCOMPLETE, blokir penerbitan Rekomendasi POGI (422)
            DB::table('doctors')->where('id', $doctor->id)->update(['status' => 'INCOMPLETE']);
            $this->actingAs($superAdmin)->postJson("/sip/applications/{$appId}/stage", [
                'stage' => 'REKOMENDASI_POGI',
                'skp_verified' => false,
                'documents_complete' => true,
            ])->assertStatus(422);

            // Set status dokter menjadi COMPLETE untuk melanjutkan alur SIP resmi
            DB::table('doctors')->where('id', $doctor->id)->update(['status' => 'COMPLETE']);

            // Tahap 3: Surat Rekomendasi POGI
            $recRes = $this->actingAs($superAdmin)->postJson("/sip/applications/{$appId}/stage", [
                'stage' => 'REKOMENDASI_POGI',
                'skp_verified' => true,
                'documents_complete' => true,
                'recommendation_letter_number' => 'REK-POGI/TEST/001',
                'notes' => 'Rekomendasi terbit untuk pengujian',
            ]);
            $recRes->assertStatus(200)->assertJsonPath('stage', 'REKOMENDASI_POGI');

            // Tahap 4: Proses Dinkes / PTSP
            $dinkesRes = $this->actingAs($superAdmin)->postJson("/sip/applications/{$appId}/stage", [
                'stage' => 'PROSES_DINKES_PTSP',
                'skp_verified' => true,
                'documents_complete' => true,
                'dinkes_submission_number' => 'PTSP/TEST/001',
            ]);
            $dinkesRes->assertStatus(200)->assertJsonPath('stage', 'PROSES_DINKES_PTSP');

            // Tahap 5: SIP Terbit -> otomatis sinkron ke tabel doctors
            $issuedRes = $this->actingAs($superAdmin)->postJson("/sip/applications/{$appId}/stage", [
                'stage' => 'SIP_TERBIT',
                'skp_verified' => true,
                'documents_complete' => true,
                'issued_sip_number' => '503/SIP.TEST/2026/999',
                'issued_sip_expiry_date' => '2031-12-31',
                'notes' => 'SIP terbit resmi',
            ]);
            $issuedRes->assertStatus(200)->assertJsonPath('stage', 'SIP_TERBIT');

            $freshDoctor = DB::table('doctors')->where('id', $doctor->id)->first();
            $this->assertSame('503/SIP.TEST/2026/999', $freshDoctor->sip_number);
            $this->assertSame('2031-12-31', $freshDoctor->sip_expiry_date);
        } finally {
            // Pulihkan data dokter & bersihkan baris tes agar database live tetap bersih
            DB::table('doctors')->where('id', $doctor->id)->update([
                'sip_number' => $origSip,
                'sip_expiry_date' => $origExpiry,
                'status' => $origStatus,
            ]);
            DB::table('sip_applications')->where('id', $appId)->delete();
            DB::table('audit_logs')->where('entity_id', $appId)->delete();
        }
    }
}
