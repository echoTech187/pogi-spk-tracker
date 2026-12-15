<?php

namespace Tests\Feature;

use App\Models\SkpRegulationSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class FaseCScalabilityAndFlexTest extends TestCase
{
    use DatabaseTransactions;

    private function createTestUser(string $role, ?string $branchId = null): User
    {
        return User::create([
            'id' => (string) Str::uuid(),
            'role' => $role,
            'full_name' => 'FaseC ' . $role,
            'email' => 'fasec.' . strtolower($role) . '.' . Str::random(6) . '@pogi-test.example',
            'password_hash' => Hash::make('TestPass#123'),
            'branch_id' => $branchId,
            'is_active' => true,
            'account_status' => 'ACTIVE',
        ]);
    }

    public function test_api_doctors_supports_work_agenda_presets_and_pipeline(): void
    {
        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();

        $this->actingAs($superAdmin)->getJson('/api/doctors?preset=urgent&per_page=10')
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->actingAs($superAdmin)->getJson('/api/doctors?preset=sip_critical&per_page=10')
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->actingAs($superAdmin)->getJson('/api/doctors?pipeline=pending&per_page=10')
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $doctorsSource = (string) file_get_contents(resource_path('views/doctors.blade.php'))
            . "\n" . (string) file_get_contents(resource_path('js/pages/doctors.js'));
        $this->assertStringNotContainsString('&& !activeWorkAgendaPreset', $doctorsSource);
        $this->assertStringContainsString('preset: activeWorkAgendaPreset', $doctorsSource);
    }

    public function test_event_index_for_doctor_and_doctor_detail_audit_logs_are_sql_dialect_safe(): void
    {
        $branch = DB::table('pogi_branches')->first();
        $docUser = $this->createTestUser('DOKTER', $branch->id);
        $pic = $this->createTestUser('ADMIN_POGI', $branch->id);
        $docId = (string) Str::uuid();
        $now = Carbon::now();

        DB::table('doctors')->insert([
            'id' => $docId,
            'user_id' => $docUser->id,
            'npa_pogi' => 'NPA-FC-' . Str::upper(Str::random(6)),
            'nik_hash' => hash('sha256', $docId),
            'str_number' => 'STR-FC-' . Str::upper(Str::random(6)),
            'full_name' => 'dr. Dialect Safe Test, Sp.OG',
            'email' => $docUser->email,
            'branch_id' => $branch->id,
            'province_id' => $branch->province_id,
            'assigned_pic_id' => $pic->id,
            'status' => 'INCOMPLETE',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // GET /events sebagai DOKTER menggunakan filter tanggal lintas driver
        $this->actingAs($docUser)->get('/events')->assertStatus(200);

        // GET /doctor-detail menggunakan entity_id lookup tanpa LIKE pada JSON
        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();
        $this->actingAs($superAdmin)->get('/doctor-detail?id=' . $docId)->assertStatus(200);
    }

    public function test_multi_tier_regulation_lookup_and_dynamic_cycle_years(): void
    {
        SkpRegulationSetting::create([
            'tier_code' => 'SUBSPESIALIS',
            'regulation_name' => 'Regulasi Konsultan Uji Coba',
            'target_total_credits' => 120.0,
            'cycle_years' => 4,
            'pct_pelayanan' => 60.0,
            'target_pelayanan_credits' => 72.0,
            'max_pct_pelayanan' => 80.0,
            'pct_pembelajaran' => 20.0,
            'target_pembelajaran_credits' => 24.0,
            'max_pct_pembelajaran' => 40.0,
            'pct_pengabdian' => 5.0,
            'target_pengabdian_credits' => 6.0,
            'max_pct_pengabdian' => 10.0,
            'max_pct_flexibility' => 0.0,
            'description' => 'Tier khusus konsultan',
            'updated_by' => 'TEST',
        ]);

        $spogReg = SkpRegulationSetting::getActiveSettings('SP_OG');
        $subReg = SkpRegulationSetting::getActiveSettings('SUBSPESIALIS');
        $this->assertEquals(5, (int) $spogReg->cycle_years);
        $this->assertEquals(4, (int) $subReg->cycle_years);
        $this->assertEquals(120.0, (float) $subReg->target_total_credits);

        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();
        $branch = DB::table('pogi_branches')->first();
        $provName = DB::table('provinces')->where('id', $branch->province_id)->value('name');

        $storeRes = $this->actingAs($superAdmin)->postJson('/doctors', [
            'name' => 'Prof. Dr. Konsultan Subspesialis, Sp.OG(K)',
            'specialization_title' => 'Sp.OG(K)',
            'regulation_tier_code' => 'SUBSPESIALIS',
            'pogi_id' => 'NPA-SUB-' . Str::upper(Str::random(5)),
            'str' => 'STR-SUB-' . Str::upper(Str::random(5)),
            'sip' => 'SIP-SUB-' . Str::upper(Str::random(5)),
            'province' => $provName,
            'branch_id' => $branch->id,
            'email' => 'konsultan.' . Str::random(5) . '@pogi-test.example',
            'period_start' => '2026-01-01',
        ])->assertStatus(200);

        $createdDocId = $storeRes->json('doctor.id');
        $period = DB::table('doctor_skp_periods')->where('doctor_id', $createdDocId)->first();
        $this->assertEquals('2030-01-01', $period->end_date); // +4 tahun sesuai cycle_years tier SUBSPESIALIS
    }

    public function test_legacy_skp_numbers_removed_and_excel_assets_hardened(): void
    {
        $pdfJs = (string) file_get_contents(public_path('js/pdf_exporter.js'));
        $this->assertStringNotContainsString('Min 80', $pdfJs);
        $this->assertStringNotContainsString('Min 30', $pdfJs);
        $this->assertStringNotContainsString('Min 50', $pdfJs);

        $manageSource = (string) file_get_contents(resource_path('views/manage.blade.php'))
            . "\n" . (string) file_get_contents(resource_path('js/pages/manage.js'));
        $this->assertStringNotContainsString('${item.pelayanan?.achieved || 0} / 56', $manageSource);
        $this->assertStringNotContainsString('${item.pembelajaran?.achieved || 0} / 72', $manageSource);
        $this->assertStringContainsString('pogiSafeExcelRows', $manageSource);

        $navJs = (string) file_get_contents(public_path('js/navigation.js'));
        $this->assertStringContainsString('window.pogiSafeExcelCell', $navJs);
        $this->assertStringContainsString('window.pogiInitAllSelect2(el)', $navJs);

        $appLayout = (string) file_get_contents(resource_path('views/layouts/app.blade.php'));
        $this->assertStringContainsString('Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap', $appLayout);
        $this->assertStringContainsString('tailwind.bundle.css', $appLayout);
    }
}
