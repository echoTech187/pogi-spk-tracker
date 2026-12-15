<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class FaseDLocalizationAndA11yTest extends TestCase
{
    use DatabaseTransactions;

    public function test_indonesian_locale_and_validation_messages_are_active(): void
    {
        $this->assertEquals('id', config('app.locale'));
        $this->assertFileExists(base_path('lang/id/validation.php'));
        $this->assertFileExists(base_path('lang/id/auth.php'));

        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();

        // Memicu pesan validasi standar Laravel tanpa pesan kustom per field -> harus berbahasa Indonesia
        $res = $this->actingAs($superAdmin)->postJson('/manage/settings', []);
        $res->assertStatus(422);
        $msg = (string) $res->json('message');
        $this->assertStringContainsString('wajib diisi', strtolower($msg));
        $this->assertStringNotContainsString('field is required', strtolower($msg));
    }

    public function test_consent_pdf_date_formatter_handles_iso_without_utc_shift(): void
    {
        $consentPdfJs = (string) file_get_contents(public_path('js/kemenkes_consent_pdf.js'));
        $matchPos = strpos($consentPdfJs, 'trimmed.match(/^(\d{4})-(\d{2})-(\d{2})/)');
        $newDatePos = strpos($consentPdfJs, 'new Date(trimmed)');
        $this->assertNotFalse($matchPos);
        $this->assertNotFalse($newDatePos);
        $this->assertLessThan($newDatePos, $matchPos, 'ISO YYYY-MM-DD match harus dieksekusi sebelum new Date() agar bebas offset UTC-x');
    }

    public function test_select2_modal_dropdown_parent_and_wcag_fixes_present(): void
    {
        $navJs = (string) file_get_contents(public_path('js/navigation.js'));
        $this->assertStringContainsString("sel.classList.contains('no-select2')", $navJs);
        $this->assertStringContainsString('pogi-modal-card bg-[#ebf1f6]', $navJs);
        $this->assertStringContainsString('opts.dropdownParent = window.jQuery(modalEl)', $navJs);
        $this->assertStringContainsString('window.pogiSyncSelect2 =', $navJs);

        $dashboard = (string) file_get_contents(resource_path('views/dashboard.blade.php'));
        $this->assertStringContainsString('<x-drawer-bottom', $dashboard);
        $this->assertStringContainsString('id="provModalDetailPanel"', $dashboard);

        $adminPerf = (string) file_get_contents(resource_path('views/admin-performance.blade.php'))
            . "\n" . (string) file_get_contents(resource_path('js/pages/admin-performance.js'));
        $this->assertStringNotContainsString('.select2(', $adminPerf);
        $this->assertStringContainsString('window.pogiInitAllSelect2', $adminPerf);

        $docDetail = (string) file_get_contents(resource_path('views/doctor-detail.blade.php'))
            . "\n" . (string) file_get_contents(resource_path('js/pages/doctor-detail.js'));
        $this->assertStringNotContainsString('.select2(', $docDetail);
        $this->assertStringContainsString('window.pogiInitAllSelect2', $docDetail);
        $this->assertStringContainsString('title-id="previewDocTitle"', $docDetail);
        $this->assertStringContainsString('title-id="doctorVerificationSuccessTitle"', $docDetail);
        $this->assertStringContainsString('<x-drawer-bottom', $docDetail);

        $rbac = (string) file_get_contents(resource_path('views/rbac.blade.php'));
        $this->assertStringContainsString('title-id="rbacRoleModalTitle"', $rbac);
        $this->assertStringContainsString('title-id="rbacPermModalTitle"', $rbac);
        $this->assertStringContainsString('title-id="rbacCopyPresetTitle"', $rbac);
        $this->assertStringContainsString('<x-drawer-bottom', $rbac);

        $manage = (string) file_get_contents(resource_path('views/manage.blade.php'));
        $this->assertStringContainsString('title-id="manageAddModalTitle"', $manage);
        $this->assertStringContainsString('title-id="manageImportModalTitle"', $manage);
        $this->assertStringContainsString('<x-drawer-bottom', $manage);
        $this->assertStringNotContainsString('.select2(', $manage);

        $superAdmin = \App\Models\User::where('role', 'SUPER_ADMIN')->firstOrFail();
        $this->actingAs($superAdmin)->get('/rbac')
            ->assertStatus(200)
            ->assertSee('aria-labelledby="rbacRoleModalTitle"', false)
            ->assertSee('aria-labelledby="rbacPermModalTitle"', false)
            ->assertSee('aria-labelledby="rbacCopyPresetTitle"', false);
        $this->actingAs($superAdmin)->get('/manage')
            ->assertStatus(200)
            ->assertSee('aria-labelledby="manageAddModalTitle"', false)
            ->assertSee('aria-labelledby="manageImportModalTitle"', false);

        $doctors = (string) file_get_contents(resource_path('views/doctors.blade.php'))
            . "\n" . (string) file_get_contents(resource_path('js/pages/doctors.js'));
        $this->assertStringContainsString('for="waBlastTargetSelect"', $doctors);
        $this->assertStringContainsString('h-9 min-h-[36px]', $doctors);
        $this->assertStringContainsString('<x-drawer-bottom', $doctors);
        $this->assertStringContainsString('id="workspaceDetailPane"', $doctors);
        $this->assertStringContainsString('PogiDrawer.openResponsiveDrawer', $doctors);
        $this->assertStringContainsString('closeMobileWorkspaceDetail()', $doctors);
        $this->assertStringNotContainsString('.select2(', $doctors);

        $drawerComponent = (string) file_get_contents(resource_path('views/components/drawer-bottom.blade.php'));
        $this->assertStringContainsString('pogi-drawer-sheet', $drawerComponent);
        $this->assertStringContainsString('pogi-modal-card', $drawerComponent);

        $modalWrapper = (string) file_get_contents(resource_path('views/components/modal.blade.php'));
        $this->assertStringContainsString('<x-drawer-bottom', $modalWrapper);

        $inviteView = (string) file_get_contents(resource_path('views/doctor-portal/consent-invite.blade.php'));
        $this->assertStringContainsString('<x-fullscreen-pdf-preview', $inviteView);
        $this->assertStringContainsString('invConsentPdfPreviewModal', $inviteView);

        $docDetailView = (string) file_get_contents(resource_path('views/doctor-detail.blade.php'));
        $this->assertStringContainsString('<x-fullscreen-doc-preview', $docDetailView);
        $this->assertStringContainsString('<x-fullscreen-pdf-preview', $docDetailView);

        $portalConsentView = (string) file_get_contents(resource_path('views/doctor-portal/consent.blade.php'));
        $this->assertStringContainsString('<x-fullscreen-pdf-preview', $portalConsentView);

        $portalDocsView = (string) file_get_contents(resource_path('views/doctor-portal/documents.blade.php'));
        $this->assertStringContainsString('<x-fullscreen-doc-preview', $portalDocsView);

        $consentPdfJs = (string) file_get_contents(public_path('js/kemenkes_consent_pdf.js'));
        $this->assertStringContainsString('#toolbar=0&navpanes=0&view=FitH', $consentPdfJs);
    }

    public function test_all_public_javascript_bundles_pass_node_syntax_check(): void
    {
        $jsFiles = [
            public_path('js/drawer-bottom.js'),
            public_path('js/navigation.js'),
            public_path('js/pdf_exporter.js'),
            public_path('js/kemenkes_consent_pdf.js'),
            public_path('js/pogi_lottie.js'),
        ];

        foreach ($jsFiles as $file) {
            $this->assertFileExists($file);
            $output = [];
            $code = 0;
            exec('node --check ' . escapeshellarg($file) . ' 2>&1', $output, $code);
            $this->assertSame(0, $code, "Syntax check failed for {$file}: " . implode("\n", $output));
        }

        $pdfExporter = (string) file_get_contents(public_path('js/pdf_exporter.js'));
        $this->assertStringNotContainsString('[TERVERIFIKASI RESMI DIGITAL]', $pdfExporter);
        $this->assertStringNotContainsString('[PORTAL PLATARAN SEHAT AUDITED]', $pdfExporter);
        $this->assertStringNotContainsString('class="sig-digital-seal"', $pdfExporter);
    }
}
