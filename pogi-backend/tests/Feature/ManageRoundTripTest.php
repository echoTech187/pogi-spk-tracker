<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ManageRoundTripTest extends TestCase
{
    use DatabaseTransactions;

    private function superAdmin(): User
    {
        return User::where('role', 'SUPER_ADMIN')->firstOrFail();
    }

    public function test_branch_crud_round_trip(): void
    {
        $admin = $this->superAdmin();

        $storeRes = $this->actingAs($admin)->postJson('/manage/store', [
            'entity_type' => 'branch',
            'branch_code' => 'TST98',
            'branch_name' => 'POGI Cabang Uji 98',
            'province_id' => '31',
            'chair_name' => 'dr. Ketua Uji, Sp.OG',
            'contact_email' => 'uji98@pogi.or.id',
        ]);
        $storeRes->assertStatus(200)->assertJsonPath('success', true);
        $branchId = $storeRes->json('item.id');
        $this->assertNotEmpty($branchId);

        $updateRes = $this->actingAs($admin)->postJson("/manage/branch/{$branchId}/update", [
            'branch_code' => 'TST98',
            'branch_name' => 'POGI Cabang Uji 98 Revisi',
            'province_id' => '31',
        ]);
        $updateRes->assertStatus(200)->assertJsonPath('success', true);
        $this->assertDatabaseHas('pogi_branches', [
            'id' => $branchId,
            'branch_name' => 'POGI Cabang Uji 98 Revisi',
        ]);

        $this->actingAs($admin)->deleteJson("/manage/branch/{$branchId}")
            ->assertStatus(200)
            ->assertJsonPath('success', true);
        $this->assertDatabaseMissing('pogi_branches', ['id' => $branchId]);
    }

    public function test_official_excel_import_headers_succeed_for_all_four_entities(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin)->postJson('/manage/import', [
            'entity_type' => 'doctor',
            'rows' => [[
                'ID POGI / No Anggota' => 'POGI-RT-98',
                'Nama Lengkap' => 'dr. Round Trip, Sp.OG',
                'Gelar Spesialis' => 'Sp.OG(K)',
                'Provinsi' => 'DKI Jakarta',
                'Rumah Sakit / Faskes' => 'RS Cipto',
                'No STR' => '98.1.2.345',
                'No WhatsApp / HP' => '081288887777',
                'Email' => 'roundtrip98@example.com',
                'Status' => 'Active',
            ]],
        ])->assertStatus(200)->assertJsonPath('success_count', 1);

        $this->actingAs($admin)->postJson('/manage/import', [
            'entity_type' => 'institution',
            'rows' => [[
                'Nama Rumah Sakit / Faskes' => 'RS Round Trip 98',
                'Provinsi' => 'DKI Jakarta',
                'Kota / Kabupaten' => 'Jakarta Selatan',
                'Status' => 'ACTIVE',
            ]],
        ])->assertStatus(200)->assertJsonPath('success_count', 1);
        $this->assertDatabaseHas('institutions', [
            'name' => 'RS Round Trip 98',
            'city' => 'Jakarta Selatan',
        ]);

        $this->actingAs($admin)->postJson('/manage/import', [
            'entity_type' => 'event',
            'rows' => [[
                'Judul Kegiatan Ilmiah' => 'Simposium Round Trip 98',
                'Ranah SKP' => 'PEMBELAJARAN',
                'Nilai Kredit SKP' => 5.5,
                'No Akreditasi Kemenkes' => 'AKR-RT-98',
            ]],
        ])->assertStatus(200)->assertJsonPath('success_count', 1);
        $this->assertDatabaseHas('skp_events', [
            'title' => 'Simposium Round Trip 98',
            'credit_value' => 5.5,
            'kemenkes_accreditation_number' => 'AKR-RT-98',
        ]);

        $this->actingAs($admin)->postJson('/manage/import', [
            'entity_type' => 'category',
            'rows' => [[
                'Nama Kategori' => 'Kategori Round Trip 98',
                'Ranah SKP' => 'PENGABDIAN',
                'Default Nilai SKP' => 3.5,
                'Status' => 'INACTIVE',
            ]],
        ])->assertStatus(200)->assertJsonPath('success_count', 1);
        $this->assertDatabaseHas('event_categories', [
            'name' => 'Kategori Round Trip 98',
            'default_credit_value' => 3.5,
        ]);
    }

    public function test_category_status_and_event_is_active_and_regulation_zero_persist(): void
    {
        $admin = $this->superAdmin();

        $catStore = $this->actingAs($admin)->postJson('/manage/store', [
            'entity_type' => 'category',
            'name' => 'Kat Status Uji',
            'type' => 'PEMBELAJARAN',
            'default_credit_value' => 2,
            'status' => 'INACTIVE',
        ])->assertStatus(200);
        $catId = $catStore->json('item.id');
        if (Schema::hasColumn('event_categories', 'is_active')) {
            $this->assertEquals(0, (int) DB::table('event_categories')->where('id', $catId)->value('is_active'));
        }

        $evStore = $this->actingAs($admin)->postJson('/manage/store', [
            'entity_type' => 'event',
            'name' => 'Event Active Uji',
            'type' => 'PEMBELAJARAN',
            'credits' => 2,
            'date' => '2026-12-30',
            'is_active' => true,
        ])->assertStatus(200);
        $evId = $evStore->json('item.id');
        $this->actingAs($admin)->postJson("/manage/event/{$evId}/update", [
            'name' => 'Event Active Uji',
            'type' => 'PEMBELAJARAN',
            'credits' => 2,
            'date' => '2026-12-30',
            'is_active' => false,
        ])->assertStatus(200);
        $this->assertEquals(0, (int) DB::table('skp_events')->where('id', $evId)->value('is_active'));

        $this->actingAs($admin)->postJson('/manage/settings', [
            'regulation_name' => 'Uji Nol',
            'target_total_credits' => 160,
            'cycle_years' => 5,
            'pct_pelayanan' => 60,
            'target_pelayanan_credits' => 96,
            'max_pct_pelayanan' => 80,
            'pct_pembelajaran' => 40,
            'target_pembelajaran_credits' => 64,
            'max_pct_pembelajaran' => 40,
            'pct_pengabdian' => 0,
            'target_pengabdian_credits' => 0,
            'max_pct_pengabdian' => 0,
            'description' => '',
        ])->assertStatus(200)->assertJsonPath('success', true);

        $setting = \App\Models\SkpRegulationSetting::getActiveSettings();
        $this->assertEquals(0.0, (float) $setting->pct_pengabdian);
        $this->assertNull($setting->description);

        $this->actingAs($admin)->getJson('/api/manage/institution?page=1&per_page=5&status=ACTIVE')->assertStatus(200);
        $this->actingAs($admin)->getJson('/api/manage/event?page=1&per_page=5&status=Dibuka')->assertStatus(200);
    }
}
