<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProfileManagementTest extends TestCase
{
    private array $createdUserIds = [];

    protected function tearDown(): void
    {
        if (!empty($this->createdUserIds)) {
            DB::table('audit_logs')->whereIn('user_id', $this->createdUserIds)->delete();
            DB::table('users')->whereIn('id', $this->createdUserIds)->delete();
            $this->createdUserIds = [];
        }
        parent::tearDown();
    }

    private function createLiveUser(string $role = 'ADMIN_CABANG', string $plainPassword = 'Password123!'): User
    {
        $id = (string) Str::uuid();
        $email = 'profile.test.' . substr($id, 0, 8) . '@pogi.or.id';
        $user = User::create([
            'id' => $id,
            'role' => $role,
            'full_name' => 'Pengguna Test Profil',
            'email' => $email,
            'phone_number' => '081200001111',
            'password_hash' => Hash::make($plainPassword),
            'is_active' => true,
            'account_status' => 'ACTIVE',
        ]);
        $this->createdUserIds[] = $id;
        return $user;
    }

    public function test_all_roles_can_access_profile_page_and_see_profile_dropdown_links(): void
    {
        foreach (['SUPER_ADMIN', 'ADMIN_PUSAT', 'ADMIN_POGI', 'ADMIN_CABANG', 'DOKTER'] as $role) {
            $user = new User([
                'id' => (string) Str::uuid(),
                'role' => $role,
                'full_name' => "Test {$role}",
                'email' => strtolower($role) . '.prof@pogi.or.id',
                'is_active' => true,
            ]);

            $response = $this->actingAs($user)->get('/profile');
            $response->assertStatus(200)
                ->assertSee('Profil Saya')
                ->assertSee('Ubah Password')
                ->assertSee('/profile?tab=password', false)
                ->assertDontSee('Pengelolaan Master Data');
        }
    }

    public function test_user_can_update_own_profile(): void
    {
        $user = $this->createLiveUser('ADMIN_CABANG');
        $newEmail = 'updated.' . substr($user->id, 0, 8) . '@pogi.or.id';

        $response = $this->actingAs($user)->post('/profile', [
            'full_name' => 'dr. Cabang Jakarta Updated',
            'email' => $newEmail,
            'phone_number' => '081299998888',
        ]);

        $response->assertRedirect(route('profile'));
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'full_name' => 'dr. Cabang Jakarta Updated',
            'email' => $newEmail,
            'phone_number' => '081299998888',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'UPDATE_OWN_PROFILE',
            'entity_id' => $user->id,
        ]);
    }

    public function test_user_cannot_change_password_with_wrong_current_password(): void
    {
        $user = $this->createLiveUser('ADMIN_CABANG', 'LamaPass2026!');

        $response = $this->actingAs($user)->post('/profile/password', [
            'current_password' => 'SalahPass2026!',
            'new_password' => 'BaruPass2026!',
            'new_password_confirmation' => 'BaruPass2026!',
        ]);

        $response->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('LamaPass2026!', $user->fresh()->password_hash));
    }

    public function test_user_can_change_own_password_and_audit_log_is_recorded(): void
    {
        $user = $this->createLiveUser('ADMIN_CABANG', 'LamaPass2026!');

        $response = $this->actingAs($user)->post('/profile/password', [
            'current_password' => 'LamaPass2026!',
            'new_password' => 'BaruKuat2026!',
            'new_password_confirmation' => 'BaruKuat2026!',
        ]);

        $response->assertRedirect(route('profile', ['tab' => 'password']));
        $this->assertTrue(Hash::check('BaruKuat2026!', $user->fresh()->password_hash));
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'CHANGE_OWN_PASSWORD',
            'entity_id' => $user->id,
        ]);
    }
}
