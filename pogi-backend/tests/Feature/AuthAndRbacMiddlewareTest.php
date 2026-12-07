<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthAndRbacMiddlewareTest extends TestCase
{
    /**
     * Helper to create a user with a given role
     */
    private function makeUser(string $role, ?string $branchId = null, bool $isActive = true): User
    {
        $user = new User();
        $user->id = (string) Str::uuid();
        $user->role = $role;
        $user->full_name = "User {$role}";
        $user->email = strtolower($role) . "@pogi.or.id";
        $user->branch_id = $branchId;
        $user->is_active = $isActive;
        return $user;
    }

    public function test_guest_is_redirected_to_login_when_accessing_dashboard(): void
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');
    }

    public function test_login_page_renders_successfully(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('POGI SKP TRACKER');
    }

    public function test_super_admin_can_access_dashboard_and_manage_module(): void
    {
        $superAdmin = $this->makeUser('SUPER_ADMIN');

        $this->actingAs($superAdmin)
            ->get('/dashboard')
            ->assertStatus(200);

        $this->actingAs($superAdmin)
            ->get('/manage')
            ->assertStatus(200);
    }

    public function test_admin_pusat_can_access_all_menu_modules_including_manage(): void
    {
        $adminPusat = $this->makeUser('ADMIN_PUSAT');

        $menuUrls = [
            '/dashboard',
            '/admin-performance',
            '/doctors',
            '/sip',
            '/doctor-detail',
            '/provinces',
            '/events',
            '/activity',
            '/reports',
            '/manage',
            '/manage/settings',
        ];

        foreach ($menuUrls as $url) {
            $this->actingAs($adminPusat)
                ->get($url)
                ->assertStatus(200);
        }

        // Pastikan seluruh menu PENGATURAN DATA (MANAGE) tampil di sidebar untuk ADMIN_PUSAT
        $manageHtml = $this->actingAs($adminPusat)->get('/manage');
        $manageHtml->assertSee('/manage?tab=doctor')
            ->assertSee('/manage?tab=institution')
            ->assertSee('/manage?tab=event')
            ->assertSee('/manage?tab=category')
            ->assertSee('/manage?tab=user')
            ->assertSee('/manage?tab=settings');
    }

    public function test_admin_cabang_is_forbidden_from_manage_module(): void
    {
        $adminCabang = $this->makeUser('ADMIN_CABANG', (string) Str::uuid());

        // Can access dashboard
        $this->actingAs($adminCabang)
            ->get('/dashboard')
            ->assertStatus(200);

        // Forbidden from manage module (403)
        $this->actingAs($adminCabang)
            ->get('/manage')
            ->assertStatus(403);
    }

    public function test_admin_pogi_can_access_admin_performance_module_but_admin_cabang_is_forbidden(): void
    {
        $adminPogi = $this->makeUser('ADMIN_POGI');
        $adminCabang = $this->makeUser('ADMIN_CABANG', (string) Str::uuid());

        // Admin POGI can view performance & SLA metrics
        $this->actingAs($adminPogi)
            ->get('/admin-performance')
            ->assertStatus(200);

        // Admin Cabang is strictly forbidden from admin performance (hanya cek cabang sendiri di dashboard)
        $this->actingAs($adminCabang)
            ->get('/admin-performance')
            ->assertStatus(403);
    }

    public function test_doctor_can_access_doctor_detail_portfolio(): void
    {
        $linkedDoctor = \Illuminate\Support\Facades\DB::table('doctors')
            ->whereNotNull('user_id')
            ->whereNull('deleted_at')
            ->first();
        $doctorUser = $linkedDoctor ? User::find($linkedDoctor->user_id) : null;
        if ($doctorUser) {
            $this->actingAs($doctorUser)
                ->get('/doctor-detail')
                ->assertStatus(200);
        }

        // Dokter yang belum tertaut profil tidak boleh melihat portofolio dokter lain
        $unlinkedDoctor = $this->makeUser('USER_DOKTER');
        $this->actingAs($unlinkedDoctor)
            ->get('/doctor-detail')
            ->assertStatus(403);
    }

    public function test_inactive_user_is_blocked_by_active_middleware(): void
    {
        $inactiveUser = $this->makeUser('SUPER_ADMIN', null, false);

        $this->actingAs($inactiveUser)
            ->get('/dashboard')
            ->assertRedirect('/login');
    }

    public function test_user_can_login_via_post_and_redirects_to_dashboard(): void
    {
        $response = $this->post('/login', [
            'email'    => 'super@example.com',
            'password' => 'Super2026!Master',
            'remember' => 'on',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_doctor_login_redirects_to_doctor_portfolio(): void
    {
        $response = $this->post('/login', [
            'email'    => 'cut.simatupang@pogi.or.id',
            'password' => 'DokterCut2026!',
        ]);

        $response->assertRedirect(route('doctors.show', ['id' => 'doc-001']));
        $this->assertAuthenticated();
    }

    public function test_unknown_email_cannot_login(): void
    {
        $response = $this->post('/login', [
            'email'    => 'ekosuesanto25@gmail.com',
            'password' => 'AnyPassword123!',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_authenticated_user_can_logout(): void
    {
        $superAdmin = $this->makeUser('SUPER_ADMIN');

        $this->actingAs($superAdmin)
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_authenticated_user_can_logout_via_get(): void
    {
        $superAdmin = $this->makeUser('SUPER_ADMIN');

        $this->actingAs($superAdmin)
            ->get('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_login_with_wrong_password_fails(): void
    {
        $response = $this->post('/login', [
            'email'    => 'super@example.com',
            'password' => 'WrongPassword2026!',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_guest_is_redirected_to_login_for_all_protected_modules(): void
    {
        $protectedUrls = [
            '/profile',
            '/dashboard',
            '/doctors',
            '/doctor-detail',
            '/provinces',
            '/events',
            '/reports',
            '/admin-performance',
            '/activity',
            '/manage',
        ];

        foreach ($protectedUrls as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_non_super_admin_cannot_switch_role(): void
    {
        $adminCabang = $this->makeUser('ADMIN_CABANG');

        $this->actingAs($adminCabang)
            ->post('/switch-role', ['role' => 'SUPER_ADMIN'])
            ->assertStatus(403);
    }

    public function test_admin_cabang_cannot_access_doctor_outside_their_branch(): void
    {
        // Branch 1 user
        $branchId1 = (string) Str::uuid();
        $adminCabang = $this->makeUser('ADMIN_CABANG', $branchId1);

        // Find a doctor in database that has a different branch_id or create query
        $otherDoctor = \Illuminate\Support\Facades\DB::table('doctors')
            ->whereNotNull('branch_id')
            ->where('branch_id', '!=', $branchId1)
            ->first();

        if ($otherDoctor) {
            $response = $this->actingAs($adminCabang)
                ->get('/doctor-detail?id=' . $otherDoctor->id);

            $response->assertStatus(403);
        }
    }

    public function test_brand_color_is_teal_16b3ac_in_css(): void
    {
        $cssPath = public_path('css/style.css');
        $this->assertFileExists($cssPath);
        $cssContent = file_get_contents($cssPath);
        $this->assertStringContainsString('#16b3ac', $cssContent);
        $this->assertStringNotContainsString('#006948', $cssContent);
    }

    public function test_view_only_roles_enforce_strict_read_only_backend_and_ui_policy(): void
    {
        $doctor = \Illuminate\Support\Facades\DB::table('doctors')->whereNull('deleted_at')->first();
        $event = \Illuminate\Support\Facades\DB::table('skp_events')->first();
        $this->assertNotNull($doctor);

        $adminPusat = $this->makeUser('ADMIN_PUSAT');
        $adminCabang = $this->makeUser('ADMIN_CABANG', $doctor->branch_id ?? null);
        $doctorUser = User::where('role', 'DOKTER')
            ->where('is_active', true)
            ->whereIn('id', \Illuminate\Support\Facades\DB::table('doctors')->whereNotNull('user_id')->whereNull('deleted_at')->pluck('user_id'))
            ->first();
        if (!$doctorUser) {
            $doctorUser = $this->makeUser('DOKTER');
            \Illuminate\Support\Facades\DB::table('doctors')->where('id', $doctor->id)->update(['user_id' => $doctorUser->id]);
        }

        // 1. ADMIN_PUSAT: bisa GET halaman audit/master view, tombol mutasi hilang, seluruh POST/DELETE/mutasi ditolak 403
        $manageRes = $this->actingAs($adminPusat)->get('/manage');
        $manageRes->assertStatus(200)
            ->assertDontSee('onclick="openActiveAddModal()"', false)
            ->assertDontSee('id="btnSaveSkpSettings"', false)
            ->assertDontSee('id="rowActionMenu"', false)
            ->assertDontSee('onclick="resetSkpSettingsToDefault()"', false)
            ->assertSee('Perubahan Regulasi hanya oleh Super Admin')
            ->assertSee('CAN_MUTATE_MASTER = false', false);

        $this->actingAs($adminPusat)->postJson('/manage/store', ['entity_type' => 'category', 'name' => 'Blocked', 'type' => 'PEMBELAJARAN'])->assertStatus(403);
        $this->actingAs($adminPusat)->postJson('/manage/settings', ['regulation_name' => 'Blocked'])->assertStatus(403);
        $this->actingAs($adminPusat)->postJson('/api/settings/skp-regulation', ['regulation_name' => 'Blocked'])->assertStatus(403);
        $this->actingAs($adminPusat)->postJson('/activity/cron-simulation', ['trigger' => 'H-7'])->assertStatus(403);
        $this->actingAs($adminPusat)->postJson('/sip/applications', ['doctor_id' => $doctor->id])->assertStatus(403);
        $this->actingAs($adminPusat)->postJson("/doctors/{$doctor->id}/verify-credits")->assertStatus(403);

        // 2. ADMIN_CABANG: bisa GET /sip wilayah cabang tanpa tombol buat pengajuan, mutasi SIP ditolak 403
        $sipRes = $this->actingAs($adminCabang)->get('/sip');
        $sipRes->assertStatus(200)
            ->assertDontSee('onclick="openCreateSipModal()"', false)
            ->assertSee('const CAN_CREATE_SIP = false;', false)
            ->assertSee('const CAN_MANAGE_SIP = false;', false)
            ->assertSee('Mode Hanya-Lihat');
        $this->actingAs($adminCabang)->postJson('/sip/applications', ['doctor_id' => $doctor->id])->assertStatus(403);

        // 3. DOKTER: hanya bisa /portal/consent/* & /profile/*, mutasi dokumen & daftar event ditolak 403
        if ($doctorUser) {
            $this->actingAs($doctorUser)->get('/portal/consent')->assertStatus(200);
            $this->actingAs($doctorUser)->get('/profile')->assertStatus(200);
            $this->actingAs($doctorUser)->postJson("/doctors/{$doctor->id}/documents", [
                'filename' => 'BlockedDokter.pdf',
                'category' => 'Pembelajaran',
                'skp_value' => 2.0,
                'google_drive_url' => 'https://drive.google.com/file/d/BlockedDoc/view',
            ])->assertStatus(403);

            if ($event) {
                $this->actingAs($doctorUser)->postJson("/events/{$event->id}/register")->assertStatus(403);
            }
        }
    }
}
