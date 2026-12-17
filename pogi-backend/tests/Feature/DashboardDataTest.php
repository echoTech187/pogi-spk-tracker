<?php

namespace Tests\Feature;

use App\Application\DTOs\DashboardSummaryDto;
use App\Domain\Contracts\DashboardRepositoryInterface;
use App\Domain\Entities\SystemRole;
use App\Models\User;
use Tests\TestCase;

class DashboardDataTest extends TestCase
{
    public function test_guest_is_redirected_to_login_when_accessing_dashboard(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_super_admin_can_access_dashboard_with_summary_data(): void
    {
        $user = new User([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'role' => SystemRole::SUPER_ADMIN,
            'full_name' => 'Super Admin Test',
            'email' => 'super@example.com',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertViewIs('dashboard');
        $response->assertViewHas('summary');
        $response->assertViewHas('user');

        $summary = $response->viewData('summary');
        $this->assertInstanceOf(DashboardSummaryDto::class, $summary);
        $this->assertGreaterThan(0, $summary->totalDoctors);
        $this->assertGreaterThanOrEqual(0, $summary->avgProgressPct);
        $this->assertNotEmpty($summary->lowestProvinces);
        $this->assertNotEmpty($summary->highestProvinces);
        $this->assertCount(38, $summary->provincesData);
        $this->assertGreaterThanOrEqual(35, count($summary->topBranchesPreview));

        // Verify HTML contains dynamic numbers and interactive drill-down / scope filter
        $response->assertSee('Total Doctors');
        $response->assertSee((string) $summary->totalDoctors);
        $response->assertSee((string) $summary->avgProgressPct . '%');
        $response->assertSee((string) $summary->completeCount);
        $response->assertSee((string) $summary->incompleteCount);
        $response->assertSee('Average Progress (5 Thn)');
        $response->assertSee('kpiDrilldownModal', false);
        $response->assertSee('dashboardBranchScopeSelect', false);
        $response->assertSee('20%–40%');
        $response->assertSee('60%–80%');
        $response->assertSee('2%–10%');
        $response->assertSee('Tidak ada');
        $response->assertDontSee('4. Akumulasi Bebas');
        $response->assertDontSee('100% Sp.OG Aktif');
    }

    public function test_admin_cabang_can_access_dashboard_with_branch_scoping(): void
    {
        $jabarBranch = \App\Infrastructure\Persistence\Eloquent\PogiBranch::where('branch_code', 'POGI-32')->first();

        $user = new User([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'role' => SystemRole::ADMIN_CABANG,
            'full_name' => 'Admin Cabang Jabar',
            'email' => 'cabang.jabar@example.com',
            'branch_id' => $jabarBranch ? $jabarBranch->id : null,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertStatus(200);
        $summary = $response->viewData('summary');
        $this->assertInstanceOf(DashboardSummaryDto::class, $summary);
        $this->assertEquals('POGI Cabang Jawa Barat', $summary->activeScopeLabel);
    }

    public function test_query_scope_filter_works_correctly(): void
    {
        $user = new User([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'role' => SystemRole::SUPER_ADMIN,
            'full_name' => 'Super Admin Test',
            'email' => 'super@example.com',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get('/dashboard?scope=dki');

        $response->assertStatus(200);
        $summary = $response->viewData('summary');
        $this->assertInstanceOf(DashboardSummaryDto::class, $summary);
        $this->assertStringContainsString('Jakarta', (string) $summary->activeScopeLabel);
        $this->assertGreaterThanOrEqual(1, $summary->totalDoctors);
        $this->assertNotEmpty($summary->topInstitutionsPreview);
        $this->assertEquals($summary->totalDoctors, collect($summary->topInstitutionsPreview)->sum('total'));
        $response->assertSee('topInstitutionsPreview', false);
    }

    public function test_repository_interface_is_properly_bound_in_container(): void
    {
        $repo = app(DashboardRepositoryInterface::class);
        $this->assertInstanceOf(DashboardRepositoryInterface::class, $repo);

        $summary = $repo->getDashboardSummary();
        $this->assertInstanceOf(DashboardSummaryDto::class, $summary);
    }

    public function test_super_admin_can_send_follow_up_to_database_queue(): void
    {
        $user = new User([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'role' => SystemRole::SUPER_ADMIN,
            'full_name' => 'Super Admin Test',
            'email' => 'super@example.com',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->postJson('/dashboard/send-follow-up', [
            'target' => 'lowest_5',
            'channels' => ['whatsapp'],
            'message' => 'Pengingat kelengkapan 160 SKP resmi POGI.'
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);
        $recipients = $response->json('recipients');
        $this->assertIsArray($recipients);
        $this->assertNotEmpty($recipients);
        $hasValidWaUrl = collect($recipients)->contains(fn($r) => !empty($r['wa_url']) && str_starts_with($r['wa_url'], 'https://wa.me/62'));
        $this->assertTrue($hasValidWaUrl, 'Response recipients harus menyediakan tautan https://wa.me/62... yang valid.');

        $this->assertDatabaseHas('wa_blast_campaigns', [
            'template_type' => 'FOLLOW_UP_REMINDER'
        ]);
    }

    public function test_province_hospitals_endpoint_returns_hospitals_and_doctors_for_province(): void
    {
        $user = new User([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'role' => SystemRole::SUPER_ADMIN,
            'full_name' => 'Super Admin Test',
            'email' => 'super.prov@example.com',
            'is_active' => true,
        ]);

        $dkiId = (string) \Illuminate\Support\Facades\DB::table('provinces')->where('name', 'DKI Jakarta')->value('id');
        $response = $this->actingAs($user)->getJson('/dashboard/province-hospitals?province_id=' . urlencode($dkiId));
        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('province.name', 'DKI Jakarta');

        $hospitals = $response->json('hospitals');
        $this->assertIsArray($hospitals);
        $this->assertNotEmpty($hospitals);
        $this->assertArrayHasKey('total_doctors', $hospitals[0]);
        $this->assertArrayHasKey('doctors', $hospitals[0]);

        // Branch ID lookup check (POGI Cabang Yogyakarta -> DI Yogyakarta)
        $diyBranchId = (string) \Illuminate\Support\Facades\DB::table('pogi_branches')->where('branch_name', 'like', '%Yogyakarta%')->value('id');
        $aliasRes = $this->actingAs($user)->getJson('/dashboard/province-hospitals?branch_id=' . urlencode($diyBranchId));
        $aliasRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('province.name', 'DI Yogyakarta');
    }
}
