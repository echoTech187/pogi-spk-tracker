<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class Fase1SecurityHardeningTest extends TestCase
{
    use DatabaseTransactions;

    private function createPersistentUser(string $role, ?string $branchId = null): User
    {
        $user = new User();
        $user->id = (string) Str::uuid();
        $user->role = $role;
        $user->full_name = "Security Test {$role}";
        $user->email = 'sec_' . strtolower($role) . '_' . Str::random(6) . '@pogi.or.id';
        $user->password_hash = Hash::make('TestSec2026!');
        $user->branch_id = $branchId;
        $user->is_active = true;
        $user->account_status = 'ACTIVE';
        $user->save();

        return $user;
    }

    public function test_admin_pogi_cannot_escalate_to_super_admin_or_create_non_doctor_via_manage_store(): void
    {
        $adminPogi = $this->createPersistentUser('ADMIN_POGI');

        // 1. Mencoba membuat user SUPER_ADMIN lewat /manage/store harus ditolak 403
        $this->actingAs($adminPogi)
            ->postJson('/manage/store', [
                'entity_type' => 'user',
                'name' => 'Rogue Super',
                'email' => 'rogue_' . Str::random(5) . '@pogi.or.id',
                'role' => 'SUPER_ADMIN',
                'password' => 'StrongPass123',
                'password_confirmation' => 'StrongPass123',
            ])
            ->assertStatus(403);

        // 2. Mencoba membuat institusi/user biasa tanpa btn.manage.create harus ditolak 403
        $this->actingAs($adminPogi)
            ->postJson('/manage/store', [
                'entity_type' => 'institution',
                'name' => 'RS Unauthorized',
                'province' => 'DKI Jakarta',
            ])
            ->assertStatus(403);
    }

    public function test_admin_pusat_does_not_receive_plaintext_lms_passwords_on_manage(): void
    {
        $adminPusat = $this->createPersistentUser('ADMIN_PUSAT');

        $doctorWithPass = DB::table('doctors')
            ->whereNotNull('plataran_sehat_pass_encrypted')
            ->whereNull('deleted_at')
            ->first();

        $res = $this->actingAs($adminPusat)->get('/manage');
        $res->assertStatus(200);

        $doctorsViewData = $res->viewData('doctors') ?? [];
        foreach ($doctorsViewData as $docObj) {
            $pass = is_object($docObj) ? ($docObj->plataran_sehat_password ?? '') : ($docObj['plataran_sehat_password'] ?? '');
            $this->assertSame('', (string) $pass, 'ADMIN_PUSAT tidak boleh menerima password LMS plaintext di /manage.');
        }

        if ($doctorWithPass) {
            $matched = collect($doctorsViewData)->first(fn ($d) => (is_object($d) ? $d->id : $d['id']) === $doctorWithPass->id);
            if ($matched) {
                $hasFlag = is_object($matched) ? ($matched->has_plataran_sehat_password ?? false) : ($matched['has_plataran_sehat_password'] ?? false);
                $this->assertTrue((bool) $hasFlag);
            }
        }
    }

    public function test_admin_pogi_cannot_mutate_or_track_doctor_outside_their_pic_scope(): void
    {
        $otherPicDoctor = DB::table('doctors')
            ->whereNotNull('assigned_pic_id')
            ->whereNull('deleted_at')
            ->first();
        $this->assertNotNull($otherPicDoctor);

        $differentAdminPogi = $this->createPersistentUser('ADMIN_POGI');

        $this->actingAs($differentAdminPogi)
            ->postJson("/doctors/{$otherPicDoctor->id}/verify-credits")
            ->assertStatus(403);

        $this->actingAs($differentAdminPogi)
            ->postJson("/doctors/{$otherPicDoctor->id}/documents", [
                'filename' => 'IDOR_Attempt.pdf',
                'category' => 'Pembelajaran',
                'skp_value' => 2.0,
                'google_drive_url' => 'https://drive.google.com/file/d/idor-attempt/view',
            ])
            ->assertStatus(403);

        $this->actingAs($differentAdminPogi)
            ->postJson('/kemenkes/track-access', [
                'doctor_id' => $otherPicDoctor->id,
                'source' => 'idor_test',
            ])
            ->assertStatus(403);
    }

    public function test_admin_cabang_with_null_branch_fails_closed(): void
    {
        $unassignedBranchAdmin = $this->createPersistentUser('ADMIN_CABANG', null);
        $anyDoctor = DB::table('doctors')->whereNull('deleted_at')->first();
        $this->assertNotNull($anyDoctor);

        $this->actingAs($unassignedBranchAdmin)
            ->get('/doctor-detail?id=' . $anyDoctor->id)
            ->assertStatus(403);

        $dkiId = (string) DB::table('provinces')->where('name', 'DKI Jakarta')->value('id');
        $this->actingAs($unassignedBranchAdmin)
            ->getJson('/dashboard/province-hospitals?province_id=' . urlencode($dkiId))
            ->assertStatus(403);
    }

    public function test_dokter_cannot_call_kemenkes_tracker_and_root_redirects_to_portal(): void
    {
        $doctorUser = $this->createPersistentUser('DOKTER');

        $this->actingAs($doctorUser)
            ->postJson('/kemenkes/track-access', ['source' => 'bypass'])
            ->assertStatus(403);

        $this->actingAs($doctorUser)
            ->get('/kemenkes/launch')
            ->assertStatus(403);

        $this->actingAs($doctorUser)
            ->get('/')
            ->assertRedirect(route('doctor.portal.overview'));
    }
}
