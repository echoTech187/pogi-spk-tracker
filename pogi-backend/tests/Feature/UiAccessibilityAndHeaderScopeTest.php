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
        $branchA = $branches[0];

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
            ->assertSee($branchAIncomplete . ' Perlu FU', false);

        if ($globalIncomplete !== $branchAIncomplete) {
            $response->assertDontSee($globalIncomplete . ' Perlu FU', false);
        }
    }
}
