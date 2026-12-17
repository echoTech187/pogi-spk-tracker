<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LiveDatabaseSsrTest extends TestCase
{
    private function getSuperAdmin(): User
    {
        return User::where('role', 'SUPER_ADMIN')->firstOrFail();
    }

    public function test_reports_page_renders_live_database_data(): void
    {
        $superAdmin = $this->getSuperAdmin();
        $now = now('Asia/Jakarta');

        $response = $this->actingAs($superAdmin)->get('/reports');

        $response->assertStatus(200)
            ->assertViewHas('snapshots')
            ->assertViewHas('monthlyData')
            ->assertViewHas('metrics');

        $this->assertNotEmpty($response->viewData('monthlyData'));

        $snapshots = collect($response->viewData('snapshots'));
        $hasCurrentMonthSnapshot = $snapshots->contains(function ($s) use ($now) {
            return (int) $s->period_year === (int) $now->year && (int) $s->period_month === (int) $now->month;
        });
        $this->assertTrue($hasCurrentMonthSnapshot, 'Snapshot cutoff akhir bulan berjalan harus otomatis tersedia di arsip laporan.');
        $response->assertSee("Bulan {$now->month}/{$now->year} (Aktif)");
    }

    public function test_provinces_page_renders_38_provinces_live(): void
    {
        $superAdmin = $this->getSuperAdmin();

        $response = $this->actingAs($superAdmin)->get('/provinces');

        $response->assertStatus(200)
            ->assertViewHas('provinces')
            ->assertViewHas('nationalSummary');

        $provinces = $response->viewData('provinces');
        $this->assertCount(38, $provinces);

        $response->assertSee('js/pages/provinces.min.js', false);
        $provincesJs = (string) file_get_contents(resource_path('js/pages/provinces.js'));
        $this->assertStringContainsString('/doctors?branch_id=', $provincesJs);
        $this->assertStringContainsString('/doctors?province_id=', $provincesJs);
        $this->assertStringNotContainsString('/doctors?province=', $provincesJs);
        $this->assertStringNotContainsString('/doctors?search=${encodeURIComponent(p.name)}', $provincesJs);
    }

    public function test_events_page_renders_live_events_and_categories(): void
    {
        $superAdmin = $this->getSuperAdmin();

        $response = $this->actingAs($superAdmin)->get('/events');

        $response->assertStatus(200)
            ->assertViewHas('events')
            ->assertViewHas('categories')
            ->assertViewHas('metrics');

        $events = collect($response->viewData('events'));
        $this->assertNotEmpty($events);
        $this->assertTrue(
            $events->every(fn($ev) => ($ev['doneCount'] ?? 0) > 0 && count($ev['participants'] ?? []) === (int) ($ev['registeredCount'] ?? $ev['doneCount'])),
            'Setiap event terakreditasi harus menampilkan daftar peserta sesuai skp_entries terdaftar maupun tuntas.'
        );
    }

    public function test_activity_page_renders_live_audit_logs(): void
    {
        $superAdmin = $this->getSuperAdmin();

        $response = $this->actingAs($superAdmin)->get('/activity');

        $response->assertStatus(200)
            ->assertViewHas('logs')
            ->assertViewHas('metrics');

        $logs = $response->viewData('logs');
        $this->assertNotEmpty($logs);
        $categories = collect($logs)->pluck('category')->unique();
        $this->assertTrue($categories->contains('SKP'));
        $this->assertTrue($categories->contains('Automation'));

        foreach ($logs as $log) {
            $this->assertContains($log['category'], ['SKP', 'MasterData', 'Security', 'Automation']);
            if (strtoupper($log['action'] ?? '') === 'VERIFY_DOCTOR_CREDITS') {
                $this->assertEquals('SKP', $log['category']);
            }
        }

        $response->assertSee('js/pages/activity.min.js', false);
        $activityJs = (string) file_get_contents(resource_path('js/pages/activity.js'));
        $this->assertStringContainsString('resolveActivityCategory', $activityJs);
        $this->assertStringNotContainsString("cat = 'FollowUp'", $activityJs);
        $this->assertStringNotContainsString("cat = 'Verification'", $activityJs);
    }

    public function test_activity_cron_simulation_records_audit_log(): void
    {
        $superAdmin = $this->getSuperAdmin();

        $response = $this->actingAs($superAdmin)->postJson('/activity/cron-simulation', [
            'trigger' => 'H-7'
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('trigger', 'H-7')
            ->assertJsonPath('log.category', 'Automation');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'CRON_TRIGGER_H7_REMINDER',
            'entity_name' => 'cron_scheduler'
        ]);
    }

    public function test_admin_performance_renders_live_team_metrics(): void
    {
        $superAdmin = $this->getSuperAdmin();

        $response = $this->actingAs($superAdmin)->get('/admin-performance');

        $response->assertStatus(200)
            ->assertViewHas('admins')
            ->assertViewHas('summary')
            ->assertViewHas('activities')
            ->assertSee('Riwayat Aktivitas Admin POGI')
            ->assertDontSee('allActs.slice(0, 3)', false);

        $adminIds = collect($response->viewData('admins'))->pluck('id')->all();
        foreach ($response->viewData('activities') as $act) {
            $this->assertContains($act->actorId, $adminIds, 'Aktivitas pada Admin Performance hanya boleh milik personil ADMIN_POGI.');
            $this->assertNotEquals('CRON_MONTHLY_CUTOFF', $act->action);
        }
    }

    public function test_manage_page_renders_all_master_entities(): void
    {
        $superAdmin = $this->getSuperAdmin();

        $response = $this->actingAs($superAdmin)->get('/manage');

        $response->assertStatus(200)
            ->assertViewHas('users')
            ->assertViewHas('branches')
            ->assertViewHas('doctors')
            ->assertViewHas('provinces')
            ->assertViewHas('institutions')
            ->assertViewHas('categories')
            ->assertViewHas('events')
            ->assertSee(\App\Models\SkpRegulationSetting::KMK_2026_PDF_URL, false)
            ->assertSee('KMK 2026');
    }

    public function test_doctors_page_renders_live_directory(): void
    {
        $superAdmin = $this->getSuperAdmin();

        $response = $this->actingAs($superAdmin)->get('/doctors');

        $response->assertStatus(200)
            ->assertViewHas('doctors')
            ->assertViewHas('metrics')
            ->assertViewHas('myWorkStats')
            ->assertViewHas('provinces')
            ->assertViewHas('institutions')
            ->assertSee('doctorsWorkspaceMode', false)
            ->assertSee('workspaceDetailPane', false)
            ->assertSee('wsProcessSteps', false)
            ->assertSee('adminWorkAgendaStrip', false)
            ->assertSee('wsInlinePendingBox', false)
            ->assertSee('quickUploadSkpModal', false)
            ->assertSee('trackAndOpenKemenkesForSelected', false)
            ->assertSee('picFilter', false)
            ->assertSee('sipStatusFilter', false)
            ->assertDontSee('quarterFilter', false)
            ->assertSee('js/pages/doctors.min.js', false);

        $doctorsJs = (string) file_get_contents(resource_path('js/pages/doctors.js'));
        $this->assertStringContainsString('workspaceLoadMoreSentinel', $doctorsJs);
        $this->assertStringContainsString('handleInlineDocVerify', $doctorsJs);
        $this->assertStringContainsString('loadMoreWorkspaceDoctors', $doctorsJs);
        $this->assertStringContainsString("params.get('branch_id')", $doctorsJs);
        $this->assertStringContainsString("params.get('province_id')", $doctorsJs);
        $this->assertStringContainsString('d.province.trim().toLowerCase() === provNorm', $doctorsJs);

        $firstDoc = collect($response->viewData('doctors'))->first();
        if ($firstDoc) {
            $this->assertArrayHasKey('sipStatus', $firstDoc);
            $this->actingAs($superAdmin)
                ->getJson("/doctors/{$firstDoc['id']}/workspace")
                ->assertStatus(200)
                ->assertJsonPath('success', true)
                ->assertJsonStructure(['entries', 'documents', 'pending_items', 'last_kemenkes_check', 'last_followup', 'admin_logs', 'my_recent_logs', 'peers']);

            $followRes = $this->actingAs($superAdmin)->postJson('/dashboard/send-follow-up', [
                'doctor_id' => $firstDoc['id'],
                'target' => $firstDoc['branch'] ?? 'all_incomplete',
                'channels' => ['whatsapp'],
                'message' => 'Pengujian single-doctor follow-up PHPUnit',
            ]);
            $followRes->assertStatus(200)
                ->assertJsonPath('success', true)
                ->assertJsonPath('recipients_count', 1);

            $cid = $followRes->json('campaign_id');
            if ($cid) {
                DB::table('wa_message_queue')->where('campaign_id', $cid)->delete();
                DB::table('wa_blast_campaigns')->where('id', $cid)->delete();
                DB::table('audit_logs')->where('entity_id', $cid)->delete();
            }
        }
    }
}
