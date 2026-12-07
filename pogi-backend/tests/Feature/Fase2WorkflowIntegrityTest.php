<?php

namespace Tests\Feature;

use App\Domain\Services\SkpEvaluator;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class Fase2WorkflowIntegrityTest extends TestCase
{
    use DatabaseTransactions;

    private function createTestDoctorWithPeriod(bool $complete = true): array
    {
        $superAdmin = User::where('role', 'SUPER_ADMIN')->first();
        $branch = DB::table('pogi_branches')->first();
        $inst1 = DB::table('institutions')->first();
        $inst2Id = (string) Str::uuid();
        DB::table('institutions')->insert([
            'id' => $inst2Id,
            'province_id' => $branch->province_id,
            'branch_id' => $branch->id,
            'code' => 'RS-ADD-' . Str::upper(Str::random(4)),
            'name' => 'RS Mitra Tambahan ' . Str::random(4),
            'institution_type' => 'RS Swasta',
            'hospital_class' => 'B',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $docId = (string) Str::uuid();
        DB::table('doctors')->insert([
            'id' => $docId,
            'npa_pogi' => 'POGI-F2-' . rand(10000, 99999),
            'full_name' => 'dr. Fase Dua Uji, Sp.OG',
            'specialization_title' => 'Sp.OG',
            'str_number' => '32.73.100.2.26.' . rand(100000, 999999),
            'sip_number' => 'SIP-UTAMA-001',
            'sip_expiry_date' => now()->addMonths(3)->toDateString(),
            'email' => 'fase2_' . Str::random(6) . '@pogi.or.id',
            'whatsapp_number' => '+628123456' . rand(1000, 9999),
            'branch_id' => $branch->id,
            'province_id' => $branch->province_id,
            'primary_institution_id' => $inst1?->id,
            'status' => $complete ? 'COMPLETE' : 'INCOMPLETE',
            'dashboard_updated_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $periodId = (string) Str::uuid();
        DB::table('doctor_skp_periods')->insert([
            'id' => $periodId,
            'doctor_id' => $docId,
            'cycle_number' => 1,
            'start_date' => now()->subMonths(2)->toDateString(),
            'end_date' => now()->addYears(5)->subMonths(2)->toDateString(),
            'target_total_credits' => 160.0,
            'target_pelayanan_credits' => 96.0,
            'target_pembelajaran_credits' => 32.0,
            'target_pengabdian_credits' => 3.2,
            'target_flexibility_credits' => 0.0,
            'achieved_pelayanan_credits' => $complete ? 110.0 : 10.0,
            'achieved_pembelajaran_credits' => $complete ? 45.0 : 5.0,
            'achieved_pengabdian_credits' => $complete ? 6.0 : 0.0,
            'achieved_total_credits' => $complete ? 161.0 : 15.0,
            'is_active' => true,
            'is_completed' => $complete,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return compact('superAdmin', 'branch', 'inst1', 'inst2Id', 'docId', 'periodId');
    }

    public function test_multi_sip_does_not_overwrite_primary_sip_and_enforces_max_3(): void
    {
        $ctx = $this->createTestDoctorWithPeriod(true);
        $admin = $ctx['superAdmin'];
        $docId = $ctx['docId'];

        // 1. Tambah SIP-2 & SIP-3 langsung
        $res2 = $this->actingAs($admin)->postJson("/doctors/{$docId}/sips", [
            'institution_id' => $ctx['inst2Id'],
            'facility_name' => 'RS Mitra Tambahan',
            'sip_number' => 'SIP-DUA-002',
            'sip_expiry_date' => now()->addYears(4)->toDateString(),
        ])->assertStatus(201);

        $this->actingAs($admin)->postJson("/doctors/{$docId}/sips", [
            'facility_name' => 'Klinik Utama Tiga',
            'sip_number' => 'SIP-TIGA-003',
            'sip_expiry_date' => now()->addYears(3)->toDateString(),
        ])->assertStatus(201);

        // 2. Tambah ke-4 (melebihi 3 SIP) ditolak 422
        $this->actingAs($admin)->postJson("/doctors/{$docId}/sips", [
            'facility_name' => 'RS Empat',
            'sip_number' => 'SIP-EMPAT-004',
            'sip_expiry_date' => now()->addYears(3)->toDateString(),
        ])->assertStatus(422);

        // Hapus SIP-3 dulu lalu uji jalur permohonan SIP_TERBIT untuk RS tambahan (inst2Id)
        $sip2Id = $res2->json('sip_id');
        $this->actingAs($admin)->deleteJson("/doctors/{$docId}/sips/{$sip2Id}")->assertStatus(200);

        $createRes = $this->actingAs($admin)->postJson('/sip/applications', [
            'doctor_id' => $docId,
            'application_type' => 'BARU',
            'institution_id' => $ctx['inst2Id'],
            'facility_name' => 'RS Mitra Tambahan',
        ])->assertStatus(201);

        $appId = $createRes->json('application_id');
        foreach (['CEK_SKP_BERKAS', 'REKOMENDASI_POGI', 'PROSES_DINKES_PTSP'] as $st) {
            $this->actingAs($admin)->postJson("/sip/applications/{$appId}/stage", ['stage' => $st])->assertStatus(200);
        }
        $this->actingAs($admin)->postJson("/sip/applications/{$appId}/stage", [
            'stage' => 'SIP_TERBIT',
            'issued_sip_number' => 'SIP-BARU-INST2-999',
            'issued_sip_expiry_date' => now()->addYears(5)->toDateString(),
        ])->assertStatus(200);

        // SIP Utama dokter tetap SIP-UTAMA-001 (tidak tertimpa!) & RS tambahan tersimpan di doctor_additional_institutions
        $freshDoc = DB::table('doctors')->where('id', $docId)->first();
        $this->assertSame('SIP-UTAMA-001', $freshDoc->sip_number);
        $this->assertDatabaseHas('doctor_additional_institutions', [
            'doctor_id' => $docId,
            'institution_id' => $ctx['inst2Id'],
            'sip_number' => 'SIP-BARU-INST2-999',
        ]);
    }

    public function test_perpanjangan_sip_terbit_rolls_over_5_year_cycle_and_supports_revision_cancel(): void
    {
        $ctx = $this->createTestDoctorWithPeriod(true);
        $admin = $ctx['superAdmin'];
        $docId = $ctx['docId'];

        // A. Uji Revisi/Ditolak & Resume
        $revApp = $this->actingAs($admin)->postJson('/sip/applications', [
            'doctor_id' => $docId,
            'application_type' => 'MUTASI_TEMPAT',
            'facility_name' => 'RS Tujuan Mutasi',
        ])->assertStatus(201);
        $revId = $revApp->json('application_id');

        // Menolak tanpa catatan ditolak 422
        $this->actingAs($admin)->postJson("/sip/applications/{$revId}/stage", [
            'stage' => 'REVISI_DITOLAK',
            'notes' => '',
        ])->assertStatus(422);

        // Menolak dengan catatan berhasil, bisa resume ke CEK_SKP_BERKAS, lalu dibatalkan
        $this->actingAs($admin)->postJson("/sip/applications/{$revId}/stage", [
            'stage' => 'REVISI_DITOLAK',
            'notes' => 'Berkas rekom cabang kurang stempel',
        ])->assertStatus(200)->assertJsonPath('stage', 'REVISI_DITOLAK');

        $this->actingAs($admin)->postJson("/sip/applications/{$revId}/stage", [
            'stage' => 'CEK_SKP_BERKAS',
        ])->assertStatus(200)->assertJsonPath('stage', 'CEK_SKP_BERKAS');

        $this->actingAs($admin)->postJson("/sip/applications/{$revId}/stage", [
            'stage' => 'DIBATALKAN',
            'notes' => 'Dokter menunda mutasi praktik',
        ])->assertStatus(200)->assertJsonPath('stage', 'DIBATALKAN');

        // B. Uji Rollover Siklus 5 Tahun saat PERPANJANGAN -> SIP_TERBIT
        $renewApp = $this->actingAs($admin)->postJson('/sip/applications', [
            'doctor_id' => $docId,
            'application_type' => 'PERPANJANGAN',
            'institution_id' => $ctx['inst1']?->id,
        ])->assertStatus(201);
        $renewId = $renewApp->json('application_id');

        foreach (['CEK_SKP_BERKAS', 'REKOMENDASI_POGI', 'PROSES_DINKES_PTSP'] as $st) {
            $this->actingAs($admin)->postJson("/sip/applications/{$renewId}/stage", ['stage' => $st])->assertStatus(200);
        }

        $newExp = now()->addYears(5)->toDateString();
        $issueRes = $this->actingAs($admin)->postJson("/sip/applications/{$renewId}/stage", [
            'stage' => 'SIP_TERBIT',
            'issued_sip_number' => 'SIP-PERPANJANGAN-2031',
            'issued_sip_expiry_date' => $newExp,
            'start_new_cycle' => true,
        ]);
        $issueRes->assertStatus(200)
            ->assertJsonPath('rolled_over_cycle', true);

        $this->assertDatabaseHas('doctor_skp_periods', [
            'id' => $ctx['periodId'],
            'is_active' => 0,
            'is_completed' => 1,
        ]);
        $this->assertDatabaseHas('doctor_skp_periods', [
            'doctor_id' => $docId,
            'cycle_number' => 2,
            'is_active' => 1,
            'achieved_total_credits' => 0.00,
        ]);
        $this->assertDatabaseHas('doctors', [
            'id' => $docId,
            'sip_number' => 'SIP-PERPANJANGAN-2031',
            'status' => 'INCOMPLETE',
        ]);
    }

    public function test_wa_reminder_and_queue_commands_work_with_schema_and_annual_pace(): void
    {
        // Isolasi antrean dalam transaksi agar hanya dokter uji ini yang diproses oleh --limit=5
        DB::table('wa_message_queue')->where('status', 'QUEUED')->delete();
        DB::table('doctors')->where('status', '!=', 'COMPLETE')->update(['status' => 'COMPLETE']);

        $ctx = $this->createTestDoctorWithPeriod(false);
        $docId = $ctx['docId'];

        $pace = SkpEvaluator::calculateAnnualPace(now()->subMonths(2)->toDateString(), null, 15.0);
        $this->assertSame(1, $pace['current_year']);
        $this->assertSame(32.0, $pace['year_target_total']);
        $this->assertSame(17.0, $pace['year_shortfall']);

        $this->artisan('pogi:wa-reminder --trigger=H-7')->assertExitCode(0);

        $queuedRow = DB::table('wa_message_queue')->where('doctor_id', $docId)->first();
        $this->assertNotNull($queuedRow);
        $this->assertStringContainsString('Tahun ke-1', $queuedRow->message_body);
        $this->assertStringContainsString('17 SKP', $queuedRow->message_body);

        $this->artisan('pogi:wa-process-queue --limit=5')->assertExitCode(0);
        $processed = DB::table('wa_message_queue')->where('id', $queuedRow->id)->first();
        $this->assertSame('PENDING_MANUAL_WA', $processed->status);
    }
}
