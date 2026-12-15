<?php

namespace Tests\Feature;

use App\Domain\Entities\SystemRole;
use App\Domain\Services\SkpEvaluator;
use App\Models\SkpRegulationSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class Fase4ScalabilityAndFlexibilityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_regulation_cycle_years_and_ceilings_are_dynamically_configurable(): void
    {
        $superAdmin = User::where('role', 'SUPER_ADMIN')->first();
        $this->assertNotNull($superAdmin);

        $this->actingAs($superAdmin)->postJson('/manage/settings', [
            'regulation_name' => 'KMK Revisi Konsultan 2027',
            'target_total_credits' => 200,
            'cycle_years' => 6,
            'pct_pelayanan' => 50,
            'target_pelayanan_credits' => 100,
            'max_pct_pelayanan' => 75,
            'pct_pembelajaran' => 25,
            'target_pembelajaran_credits' => 50,
            'max_pct_pembelajaran' => 45,
            'pct_pengabdian' => 5,
            'target_pengabdian_credits' => 10,
            'max_pct_pengabdian' => 15,
            'description' => 'Uji fleksibilitas siklus 6 tahun dan plafon dinamis',
        ])->assertStatus(200)->assertJsonPath('success', true);

        $reg = SkpRegulationSetting::getActiveSettings();
        $this->assertSame(6, (int) $reg->cycle_years);
        $this->assertEquals(75.0, $reg->max_pct_pelayanan);
        $this->assertEquals(150.0, $reg->max_pelayanan_credits);
        $this->assertEquals(45.0, $reg->max_pct_pembelajaran);
        $this->assertEquals(90.0, $reg->max_pembelajaran_credits);

        $pace = SkpEvaluator::calculateAnnualPace(now()->subMonths(2)->toDateString(), null, 20.0, $reg);
        $this->assertSame(6, $pace['cycle_years']);
        $this->assertSame(1, $pace['current_year']);
        $this->assertEquals(round(200 / 6, 1), $pace['year_target_total']);

        $this->actingAs($superAdmin)->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('window.ACTIVE_REGULATION_SETTINGS =', false);
    }

    public function test_server_side_paginated_doctors_and_manage_apis_respect_rbac_and_scope(): void
    {
        $superAdmin = User::where('role', 'SUPER_ADMIN')->first();
        $branches = DB::table('pogi_branches')->limit(2)->get();
        $this->assertGreaterThanOrEqual(2, $branches->count());
        $branchA = $branches[0];

        $res = $this->actingAs($superAdmin)
            ->getJson('/api/doctors?page=1&per_page=10')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.per_page', 10);

        $this->assertLessThanOrEqual(10, count($res->json('data')));
        $this->assertGreaterThan(0, (int) $res->json('meta.total'));

        // Admin Cabang hanya melihat dokter cabangnya sendiri
        $adminCabang = new User([
            'id' => (string) Str::uuid(),
            'full_name' => 'Admin Cabang Paginasi',
            'email' => 'cab-page-' . substr((string) Str::uuid(), 0, 6) . '@pogi.or.id',
            'role' => SystemRole::ADMIN_CABANG,
            'branch_id' => $branchA->id,
            'is_active' => true,
        ]);

        $cabRes = $this->actingAs($adminCabang)
            ->getJson('/api/doctors?page=1&per_page=10')
            ->assertStatus(200);
        foreach ($cabRes->json('data') as $doc) {
            $this->assertSame($branchA->id, $doc['branchId']);
        }

        // Fail-closed jika ADMIN_CABANG tidak punya branch_id
        $unassignedCabang = new User([
            'id' => (string) Str::uuid(),
            'full_name' => 'Cabang Tanpa Wilayah',
            'email' => 'cab-null-' . substr((string) Str::uuid(), 0, 6) . '@pogi.or.id',
            'role' => SystemRole::ADMIN_CABANG,
            'branch_id' => null,
            'is_active' => true,
        ]);
        $this->actingAs($unassignedCabang)
            ->getJson('/api/doctors?page=1&per_page=10')
            ->assertStatus(403);

        // Dokter diblokir dari API direktori dokter admin
        $doctorUser = new User([
            'id' => (string) Str::uuid(),
            'full_name' => 'dr. Uji Dilarang',
            'email' => 'doc-forbid-' . substr((string) Str::uuid(), 0, 6) . '@pogi.or.id',
            'role' => SystemRole::DOKTER,
            'is_active' => true,
        ]);
        $this->actingAs($doctorUser)->getJson('/api/doctors')->assertStatus(403);

        // API Manage paginated
        $this->actingAs($superAdmin)->getJson('/api/manage/doctor?page=1&per_page=5')
            ->assertStatus(200)
            ->assertJsonPath('entity', 'doctor')
            ->assertJsonPath('meta.per_page', 5);

        $this->actingAs($superAdmin)->getJson('/api/manage/user?page=1&per_page=5')
            ->assertStatus(200)
            ->assertJsonPath('entity', 'user');

        $adminPogi = new User([
            'id' => (string) Str::uuid(),
            'full_name' => 'Admin POGI Uji',
            'email' => 'pogi-api-' . substr((string) Str::uuid(), 0, 6) . '@pogi.or.id',
            'role' => SystemRole::ADMIN_POGI,
            'is_active' => true,
        ]);
        $this->actingAs($adminPogi)->getJson('/api/manage/user')->assertStatus(403);
    }

    public function test_static_dist_export_sanitizes_sensitive_pii(): void
    {
        $distManage = dirname(base_path()) . '/dist/manage.html';
        $this->assertFileExists($distManage);
        $html = file_get_contents($distManage);
        $this->assertStringNotContainsString('super@example.com', $html);
        $this->assertStringNotContainsString('cut.simatupang@pogi.or.id', $html);
    }
}
