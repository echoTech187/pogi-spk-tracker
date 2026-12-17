<?php

namespace Tests\Feature;

use App\Domain\Entities\SystemRole;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class UiAccessibilityAndHeaderScopeTest extends TestCase
{
    use DatabaseTransactions;

    public function test_sign_in_pages_enforce_accessibility_autocomplete_and_no_js_void_links(): void
    {
        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('meta name="description"', false)
            ->assertSee('for="inputEmail"', false)
            ->assertSee('for="inputPassword"', false)
            ->assertSee('autocomplete="username"', false)
            ->assertSee('autocomplete="current-password"', false)
            ->assertSee('id="btnLoginSubmit"', false)
            ->assertDontSee('javascript:void(0)', false);

        $this->get(route('doctor.login'))
            ->assertStatus(200)
            ->assertSee('meta name="description"', false)
            ->assertSee('autocomplete="username"', false)
            ->assertSee('autocomplete="current-password"', false)
            ->assertSee('id="btnDoctorLoginSubmit"', false);
    }

    public function test_authenticated_layout_includes_skip_link_preconnect_fonts_and_scoped_header_notifications(): void
    {
        $branches = DB::table('pogi_branches')->limit(2)->get();
        $this->assertGreaterThanOrEqual(2, $branches->count(), 'Seeded test DB must have at least 2 POGI branches.');
        $branchA = DB::table('pogi_branches as b')
            ->join('doctors as d', 'd.branch_id', '=', 'b.id')
            ->whereNull('d.deleted_at')
            ->where('d.status', 'INCOMPLETE')
            ->select('b.*')
            ->first() ?? $branches[0];

        $branchAIncomplete = DB::table('doctors')
            ->whereNull('deleted_at')
            ->where('status', 'INCOMPLETE')
            ->where('branch_id', $branchA->id)
            ->count();

        $globalIncomplete = DB::table('doctors')
            ->whereNull('deleted_at')
            ->where('status', 'INCOMPLETE')
            ->count();

        $adminCabangA = new User([
            'id' => (string) Str::uuid(),
            'full_name' => 'Admin Cabang A',
            'email' => 'cabang-a-' . substr((string) Str::uuid(), 0, 6) . '@pogi.or.id',
            'role' => SystemRole::ADMIN_CABANG,
            'branch_id' => $branchA->id,
            'is_active' => true,
        ]);

        $response = $this->actingAs($adminCabangA)
            ->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('href="#main-content"', false)
            ->assertSee('rel="preconnect"', false)
            ->assertSee('role="dialog"', false)
            ->assertSee('aria-modal="true"', false)
            ->assertSee($branchAIncomplete . ' Dokter Obgyn', false);

        if ($globalIncomplete !== $branchAIncomplete) {
            $response->assertDontSee($globalIncomplete . ' Dokter Obgyn', false);
        }
    }

    public function test_fase3_ui_polyfills_mobile_guards_and_indonesian_copy_consistency(): void
    {
        $styleCss = file_get_contents(public_path('css/style.css'));
        $this->assertStringContainsString('@keyframes scaleIn', $styleCss);
        $this->assertStringContainsString('.shadow-2xs', $styleCss);
        $this->assertStringContainsString('.backdrop-blur-xs', $styleCss);

        $navJs = file_get_contents(public_path('js/navigation.js'));
        $this->assertStringContainsString('window.pogiEscapeHtml', $navJs);
        $this->assertStringContainsString("modal.id === 'doctorQuickActionModal'", $navJs);
        $this->assertStringNotContainsString('calc(100% + 32px)', $navJs);

        $superAdmin = User::where('role', 'SUPER_ADMIN')->first();
        $this->assertNotNull($superAdmin);

        $drawerCss = file_get_contents(public_path('css/drawer-bottom.css'));
        $this->assertStringContainsString('.pogi-modal-overlay:has(.pogi-modal-card)', $drawerCss);
        $this->assertStringContainsString('.pogi-drawer-sheet.pogi-drawer-active', $drawerCss);

        $this->actingAs($superAdmin)->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('css/drawer-bottom.css', false)
            ->assertSee('js/drawer-bottom.js', false)
            ->assertDontSee('>unfold_more<', false)
            ->assertSee('>logout<', false);

        $this->actingAs($superAdmin)->get('/reports')
            ->assertStatus(200)
            ->assertSee('Target vs Realisasi')
            ->assertSee('Menunggu Validasi')
            ->assertDontSee('Waiting for Validation');

        $this->actingAs($superAdmin)->get('/sip')
            ->assertStatus(200)
            ->assertSee('id="sipMobileCards"', false)
            ->assertSee('id="priorityMobileCards"', false);
    }
}
