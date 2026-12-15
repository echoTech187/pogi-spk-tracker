<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class Prioritas4UiAndAccessibilityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_shared_js_helpers_and_deduplicated_pagination_are_present(): void
    {
        $navSrc = (string) file_get_contents(public_path('js/navigation.js'));

        $this->assertStringContainsString('window.pogiRenderPagination =', $navSrc);
        $this->assertStringContainsString('window.pogiGetCsrfToken =', $navSrc);
        $this->assertStringContainsString('window.pogiEscapeHtml =', $navSrc);
        $this->assertStringContainsString('w-9 h-9', $navSrc);
        $this->assertStringContainsString('__pogiRoleButtonBound', $navSrc);

        // Semua 5 halaman list mendelegasikan pagination ke window.pogiRenderPagination (zero duplicate HTML builder & w-7 h-7 buttons)
        foreach ([
            'activity.blade.php' => 'activity.js',
            'doctors.blade.php' => 'doctors.js',
            'events.blade.php' => 'events.js',
            'manage.blade.php' => 'manage.js',
            'provinces.blade.php' => 'provinces.js',
        ] as $viewFile => $pageJs) {
            $viewSrc = (string) file_get_contents(resource_path('views/' . $viewFile));
            if ($pageJs !== null && file_exists(resource_path('js/pages/' . $pageJs))) {
                $viewSrc .= "\n" . (string) file_get_contents(resource_path('js/pages/' . $pageJs));
            }
            $this->assertStringContainsString('window.pogiRenderPagination(', $viewSrc, "{$viewFile} should delegate pagination to window.pogiRenderPagination");
            $this->assertStringNotContainsString('onPageChangeFn}(${p})" class="w-7 h-7', $viewSrc, "{$viewFile} should not keep old 28px pagination buttons");
        }
    }

    public function test_mobile_cards_css_hygiene_and_wcag_fixes_across_views(): void
    {
        // 1. Dashboard Complete KPI Drilldown memiliki kartu mobile sm:hidden
        $dashSrc = (string) file_get_contents(resource_path('views/dashboard.blade.php'))
            . "\n" . (string) file_get_contents(resource_path('js/pages/dashboard.js'));
        $this->assertStringContainsString('<div class="sm:hidden space-y-2">${completeCardsHtml}</div>', $dashSrc);

        // 2. Manage Import Modal memiliki pratinjau mobile cards & tabel tanpa min-w-[950px] paksa
        $manageSrc = (string) file_get_contents(resource_path('views/manage.blade.php'));
        $this->assertStringContainsString('id="importPreviewMobileCards"', $manageSrc);
        $this->assertStringNotContainsString('min-w-[950px]', $manageSrc);
        $this->assertStringNotContainsString('min-w-[850px]', $manageSrc);

        // 3. Consent Invite bebas dari CSS selector typo ". {" dan memakai Manrope
        $inviteSrc = (string) file_get_contents(resource_path('views/doctor-portal/consent-invite.blade.php'));
        $this->assertStringNotContainsString("\n    . {\n", $inviteSrc);
        $this->assertStringContainsString('.neu-pill {', $inviteSrc);
        $this->assertStringContainsString('Manrope', $inviteSrc);

        // 4. Doctor form partial memiliki for="..." terikat pada seluruh input IDs
        $formSrc = (string) file_get_contents(resource_path('views/partials/doctor-form-fields.blade.php'));
        $this->assertStringContainsString('for="{{ $prefix }}Name"', $formSrc);
        $this->assertStringContainsString('for="{{ $prefix }}PlataranPass"', $formSrc);
        $this->assertStringContainsString('aria-label="Tampilkan atau sembunyikan kata sandi LMS"', $formSrc);

        // 5. Render SSR login & halaman kritis berjalan dengan label aksesibel & label bahasa Indonesia konsisten
        $this->get('/login')->assertStatus(200)->assertSee('for="rememberLogin"', false);
        $this->get('/doctor/login')->assertStatus(200)->assertSee('for="rememberDoctorLogin"', false);

        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();

        $this->actingAs($superAdmin)->get('/activity')
            ->assertStatus(200)
            ->assertSee('Pengguna Aktif')
            ->assertSee('Total Catatan Audit')
            ->assertDontSee('Active Users');

        $this->actingAs($superAdmin)->get('/admin-performance')
            ->assertStatus(200)
            ->assertSee('Tingkat penolakan &lt; 2%', false)
            ->assertDontSee('Rejection rate');

        $this->actingAs($superAdmin)->get('/reports')
            ->assertStatus(200)
            ->assertSee('aria-label="Bulan Sebelumnya"', false)
            ->assertSee('aria-label="Bulan Berikutnya"', false);
    }
}
