<?php

namespace Tests\Feature;

use App\Application\Services\RbacService;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class RbacManagementTest extends TestCase
{
    private function makeUser(string $role, ?string $branchId = null): User
    {
        $user = new User();
        $user->id = (string) Str::uuid();
        $user->role = $role;
        $user->full_name = "Tester {$role}";
        $user->email = strtolower($role) . '.' . Str::random(5) . '@pogi.or.id';
        $user->branch_id = $branchId;
        $user->is_active = true;
        $user->account_status = 'ACTIVE';
        return $user;
    }

    public function test_rbac_console_only_accessible_by_super_admin(): void
    {
        $superAdmin = $this->makeUser('SUPER_ADMIN');
        $adminPusat = $this->makeUser('ADMIN_PUSAT');
        $adminPogi = $this->makeUser('ADMIN_POGI');
        $adminCabang = $this->makeUser('ADMIN_CABANG', (string) Str::uuid());
        $doctor = $this->makeUser('DOKTER');

        $this->actingAs($superAdmin)
            ->get('/rbac')
            ->assertStatus(200)
            ->assertSee('Manajemen Matriks RBAC')
            ->assertSee('data-rbac="menu.rbac"', false);

        foreach ([$adminPusat, $adminPogi, $adminCabang, $doctor] as $nonSuper) {
            $this->actingAs($nonSuper)->get('/rbac')->assertStatus(403);
            $this->actingAs($nonSuper)->postJson('/rbac/matrix', ['changes' => []])->assertStatus(403);
            $this->actingAs($nonSuper)->postJson('/rbac/roles', ['code' => 'NOPE', 'name' => 'Nope'])->assertStatus(403);
            $this->actingAs($nonSuper)->postJson('/rbac/permissions', ['key' => 'custom.nope', 'label' => 'Nope'])->assertStatus(403);
        }
    }

    public function test_dynamic_toggle_updates_both_ui_visibility_and_backend_enforcement(): void
    {
        $superAdmin = $this->makeUser('SUPER_ADMIN');
        $branchId = DB::table('pogi_branches')->value('id');
        $adminCabang = $this->makeUser('ADMIN_CABANG', $branchId);

        // Baseline: ADMIN_CABANG sees /sip, cannot see Tambah Dokter on /doctors, cannot create SIP
        $this->actingAs($adminCabang)->get('/sip')->assertStatus(200);
        $this->actingAs($adminCabang)->get('/doctors')
            ->assertStatus(200)
            ->assertDontSee('data-rbac="btn.doctors.add"', false);
        $this->actingAs($adminCabang)->postJson('/doctors', ['name' => 'Blocked', 'str' => '123'])->assertStatus(403);

        // Super Admin dynamically grants btn.doctors.add & btn.doctors.wa_blast & revokes menu.sip for ADMIN_CABANG
        $this->actingAs($superAdmin)->postJson('/rbac/matrix', [
            'changes' => [
                'ADMIN_CABANG' => [
                    'btn.doctors.add' => true,
                    'btn.doctors.wa_blast' => true,
                    'menu.sip' => false,
                ],
            ],
        ])->assertStatus(200)->assertJsonPath('success', true);

        // Immediately reflected in BOTH SSR UI (WA Blast) & Route Middleware without restart
        $this->actingAs($adminCabang)->get('/doctors')
            ->assertStatus(200)
            ->assertSee('data-rbac="btn.doctors.wa_blast"', false)
            ->assertDontSee('data-rbac="btn.doctors.add"', false);

        // Wait until validation triggers instead of 403 -> proves RBAC middleware passed
        $this->actingAs($adminCabang)->postJson('/doctors', [])->assertStatus(422);

        // /sip is now blocked with 403 and hidden from sidebar
        $this->actingAs($adminCabang)->get('/sip')->assertStatus(403);
        $this->actingAs($adminCabang)->get('/dashboard')
            ->assertStatus(200)
            ->assertDontSee('data-rbac="menu.sip"', false);

        // Audit log recorded
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'UPDATE_RBAC_MATRIX',
        ]);
    }

    public function test_custom_role_and_custom_ui_selector_permission_lifecycle(): void
    {
        $superAdmin = $this->makeUser('SUPER_ADMIN');

        // 1. Create custom role cloned from ADMIN_PUSAT
        $this->actingAs($superAdmin)->postJson('/rbac/roles', [
            'code' => 'AUDITOR_TIMUR',
            'name' => 'Auditor Wilayah Timur',
            'color' => 'amber',
            'copy_from_role' => 'ADMIN_PUSAT',
            'description' => 'Audit kepatuhan wilayah Indonesia Timur.',
        ])->assertStatus(200)->assertJsonPath('success', true);

        $auditorUser = $this->makeUser('AUDITOR_TIMUR');
        $this->actingAs($auditorUser)->get('/dashboard')->assertStatus(200);
        $this->actingAs($auditorUser)->get('/reports')->assertStatus(200);
        $this->actingAs($auditorUser)->postJson('/manage/settings', [])->assertStatus(403);

        // 2. Create custom UI selector rule (allow ADMIN_PUSAT, deny AUDITOR_TIMUR)
        $permRes = $this->actingAs($superAdmin)->postJson('/rbac/permissions', [
            'key' => 'custom.widget_eksekutif',
            'module' => 'Aturan UI Kustom',
            'type' => 'CUSTOM_UI',
            'label' => 'Widget Panel Eksekutif',
            'ui_selectors' => ['#executiveWidget', '.promo-banner'],
            'initial_roles' => ['SUPER_ADMIN', 'ADMIN_PUSAT'],
        ])->assertStatus(200);

        $createdPerm = collect($permRes->json('data.permissions'))->firstWhere('key', 'custom.widget_eksekutif');
        $this->assertNotNull($createdPerm);

        // Verify AUTH_RBAC_RULES injects selector config cleanly to frontend views
        $this->actingAs($auditorUser)->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('custom.widget_eksekutif', false)
            ->assertSee('#executiveWidget', false);

        // 3. Update custom permission label & delete custom permission + delete custom role
        $this->actingAs($superAdmin)->postJson("/rbac/permissions/{$createdPerm['id']}/update", [
            'label' => 'Widget Panel Eksekutif v2',
            'module' => 'Aturan UI Kustom',
            'type' => 'CUSTOM_UI',
            'ui_selectors' => '#executiveWidgetV2',
        ])->assertStatus(200);

        $this->actingAs($superAdmin)->deleteJson("/rbac/permissions/{$createdPerm['id']}")->assertStatus(200);
        $this->actingAs($superAdmin)->deleteJson('/rbac/roles/AUDITOR_TIMUR')->assertStatus(200);
    }

    public function test_super_admin_cannot_be_locked_out_and_presets_reset_cleanly(): void
    {
        $superAdmin = $this->makeUser('SUPER_ADMIN');
        $adminCabang = $this->makeUser('ADMIN_CABANG', DB::table('pogi_branches')->value('id'));

        // Attempting to turn off menu.rbac for SUPER_ADMIN is safely ignored (fail-safe)
        $this->actingAs($superAdmin)->postJson('/rbac/matrix', [
            'changes' => [
                'SUPER_ADMIN' => ['menu.rbac' => false, 'menu.dashboard' => false],
            ],
        ])->assertStatus(200);

        $this->assertTrue(app(RbacService::class)->can($superAdmin, 'menu.rbac'));

        // Apply OPERATIONAL preset to ADMIN_CABANG then reset defaults
        $this->actingAs($superAdmin)->postJson('/rbac/preset', [
            'role_code' => 'ADMIN_CABANG',
            'preset' => 'OPERATIONAL',
        ])->assertStatus(200);

        $this->assertTrue(app(RbacService::class)->can($adminCabang, 'btn.sip.create'));

        $this->actingAs($superAdmin)->postJson('/rbac/reset')->assertStatus(200);
        $this->assertFalse(app(RbacService::class)->can($adminCabang, 'btn.sip.create'));
    }

    public function test_rbac_preset_and_reset_use_batched_queries_and_render_loading_overlay(): void
    {
        $superAdmin = $this->makeUser('SUPER_ADMIN');
        $rbacService = app(RbacService::class);
        $rbacService->getMatrix(); // warm bootstrap

        $this->actingAs($superAdmin)->get('/rbac')
            ->assertStatus(200)
            ->assertSee('id="rbacLoadingOverlay"', false)
            ->assertSee('js/pages/rbac.min.js', false);
        $this->assertStringContainsString('setRbacLoading(', (string) file_get_contents(resource_path('js/pages/rbac.js')));

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($superAdmin)->postJson('/rbac/preset', [
            'role_code' => 'ADMIN_CABANG',
            'preset' => 'VIEW_ONLY',
        ])->assertStatus(200);
        $presetQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(20, $presetQueries, "Expected batched VIEW_ONLY preset query count <= 20, got {$presetQueries}");

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($superAdmin)->postJson('/rbac/reset')->assertStatus(200);
        $resetQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(20, $resetQueries, "Expected batched reset query count <= 20, got {$resetQueries}");
    }
}
