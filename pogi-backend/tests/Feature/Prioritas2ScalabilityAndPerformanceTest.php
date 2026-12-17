<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\SkpRegulationSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class Prioritas2ScalabilityAndPerformanceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_vercel_uses_failover_cache_and_controllers_contain_no_runtime_ddl(): void
    {
        $vercelPath = base_path('vercel.json');
        $this->assertFileExists($vercelPath);
        $vercel = json_decode((string) file_get_contents($vercelPath), true);
        $this->assertSame('failover', $vercel['env']['CACHE_STORE'] ?? null);

        // Pastikan POST /login tetap aman (bukan HTTP 500) meski store cache DB belum memiliki tabel cache
        config(['cache.stores.broken_db' => ['driver' => 'database', 'table' => 'missing_cache_table_xyz']]);
        config(['cache.stores.broken_failover' => ['driver' => 'failover', 'stores' => ['broken_db', 'array']]]);
        config(['cache.default' => 'broken_failover']);
        $this->post('/login', [
            'email' => 'tidak.ada@pogi.or.id',
            'password' => 'Salah123!',
        ])->assertStatus(302);

        config(['cache.default' => 'broken_db']);
        $this->post('/login', [
            'email' => 'tidak.ada@pogi.or.id',
            'password' => 'Salah123!',
        ])->assertStatus(302);

        $portalSrc = (string) file_get_contents(app_path('Http/Controllers/DoctorPortalController.php'));
        $doctorSrc = (string) file_get_contents(app_path('Http/Controllers/DoctorController.php'));

        $this->assertStringNotContainsString('ensureConsentSchema', $portalSrc);
        $this->assertStringNotContainsString('Schema::create(', $portalSrc);
        $this->assertStringNotContainsString('Schema::table(', $portalSrc);
        $this->assertStringNotContainsString('Schema::table(', $doctorSrc);
    }

    public function test_get_activity_and_get_reports_perform_zero_db_writes_and_reports_scope_cutoff_details(): void
    {
        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();

        // 1. GET /activity must not insert synthetic CRON_ rows
        DB::table('audit_logs')->where('entity_name', 'cron_scheduler')->delete();
        $beforeAuditCount = DB::table('audit_logs')->count();
        $this->actingAs($superAdmin)->get('/activity')->assertStatus(200);
        $afterAuditCount = DB::table('audit_logs')->count();
        $this->assertSame($beforeAuditCount, $afterAuditCount);

        // 2. GET /reports must not synchronously insert monthly_cutoff_snapshots
        $now = Carbon::now('Asia/Jakarta');
        DB::table('monthly_cutoff_snapshots')
            ->where('period_year', (int) $now->year)
            ->where('period_month', (int) $now->month)
            ->delete();
        $beforeSnapCount = DB::table('monthly_cutoff_snapshots')->count();
        $this->actingAs($superAdmin)->get('/reports')->assertStatus(200);
        $afterSnapCount = DB::table('monthly_cutoff_snapshots')->count();
        $this->assertSame($beforeSnapCount, $afterSnapCount);

        // 3. Historical snapshots in GET /reports are isolated by monthly_doctor_cutoff_details for ADMIN_CABANG
        $branches = DB::table('pogi_branches')->limit(2)->get();
        if ($branches->count() >= 2) {
            $branchA = $branches[0];
            $branchB = $branches[1];
            $docA = Doctor::where('branch_id', $branchA->id)->whereNull('deleted_at')->first();
            $docB = Doctor::where('branch_id', $branchB->id)->whereNull('deleted_at')->first();

            if ($docA && $docB) {
                $snapId = (string) Str::uuid();
                DB::table('monthly_cutoff_snapshots')->insert([
                    'id' => $snapId,
                    'period_year' => 2029,
                    'period_month' => 4,
                    'cutoff_timestamp' => '2029-04-30 23:59:00',
                    'total_doctors_monitored' => 999,
                    'total_complete_doctors' => 888,
                    'total_incomplete_doctors' => 111,
                    'total_skp_verified' => 9999.0,
                    'total_skp_pending' => 0.0,
                    'pdf_storage_key' => 'snapshots/2029-04.pdf',
                    'pdf_sha256' => hash('sha256', '2029-04'),
                    'pdf_file_size_bytes' => 1024,
                    'is_locked' => true,
                    'generated_by_user_id' => $superAdmin->id,
                    'created_at' => now(),
                ]);

                DB::table('monthly_doctor_cutoff_details')->insert([
                    [
                        'id' => (string) Str::uuid(),
                        'snapshot_id' => $snapId,
                        'doctor_id' => $docA->id,
                        'branch_id' => $branchA->id,
                        'total_achieved_credits' => 170.0,
                        'status' => 'COMPLETE',
                        'pembelajaran_credits' => 40.0,
                        'pelayanan_credits' => 120.0,
                        'pengabdian_credits' => 10.0,
                    ],
                    [
                        'id' => (string) Str::uuid(),
                        'snapshot_id' => $snapId,
                        'doctor_id' => $docB->id,
                        'branch_id' => $branchB->id,
                        'total_achieved_credits' => 50.0,
                        'status' => 'INCOMPLETE',
                        'pembelajaran_credits' => 10.0,
                        'pelayanan_credits' => 38.0,
                        'pengabdian_credits' => 2.0,
                    ],
                ]);

                $cabangUser = User::create([
                    'id' => (string) Str::uuid(),
                    'role' => 'ADMIN_CABANG',
                    'full_name' => 'Scoped Report Tester',
                    'email' => 'scoped.rep.' . Str::random(6) . '@pogi.or.id',
                    'password_hash' => Hash::make('Secret#123'),
                    'branch_id' => $branchA->id,
                    'is_active' => true,
                    'account_status' => 'ACTIVE',
                ]);

                $repRes = $this->actingAs($cabangUser)->get('/reports')->assertStatus(200);
                $scopedSnaps = collect($repRes->viewData('snapshots'));
                $snapRow = $scopedSnaps->firstWhere('id', $snapId);
                $this->assertNotNull($snapRow);
                $this->assertSame(1, (int) $snapRow->total_doctors_monitored);
                $this->assertSame(1, (int) $snapRow->total_complete_doctors);
                $this->assertSame(170.0, (float) $snapRow->total_skp_verified);
            }
        }
    }

    public function test_admin_performance_uses_grouped_queries_without_n_plus_one(): void
    {
        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $resBefore = $this->actingAs($superAdmin)->get('/admin-performance');
        $countBefore = count(DB::getQueryLog());
        DB::disableQueryLog();
        $resBefore->assertStatus(200)->assertViewHas('admins');

        // Seed 5 extra ADMIN_POGI accounts; grouped queries must keep query count strictly flat O(1)
        for ($i = 1; $i <= 5; $i++) {
            User::create([
                'id' => (string) Str::uuid(),
                'role' => 'ADMIN_POGI',
                'full_name' => 'PIC Bench ' . $i,
                'email' => 'pic.bench.' . $i . '.' . Str::random(5) . '@pogi.or.id',
                'password_hash' => Hash::make('Secret#123'),
                'is_active' => true,
                'account_status' => 'ACTIVE',
            ]);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $res = $this->actingAs($superAdmin)->get('/admin-performance');
        $countAfter = count(DB::getQueryLog());
        DB::disableQueryLog();

        $res->assertStatus(200)->assertViewHas('admins');
        $this->assertLessThanOrEqual($countBefore, $countAfter, "Query count grew from {$countBefore} to {$countAfter} when adding 5 admins (N+1 detected).");
    }

    public function test_api_doctors_and_api_manage_support_filters_and_ui_wiring(): void
    {
        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();
        $sampleDoc = DB::table('doctors as d')
            ->leftJoin('provinces as p', 'd.province_id', '=', 'p.id')
            ->leftJoin('institutions as i', 'd.primary_institution_id', '=', 'i.id')
            ->whereNull('d.deleted_at')
            ->select('d.id', 'd.full_name', 'd.province_id', 'p.name as province_name', 'i.name as institution_name')
            ->first();

        $this->assertNotNull($sampleDoc);

        $docApi = $this->actingAs($superAdmin)->getJson('/api/doctors?page=1&per_page=10&q=' . urlencode((string) $sampleDoc->full_name));
        $docApi->assertStatus(200)->assertJsonPath('success', true);
        $this->assertNotEmpty($docApi->json('data'));

        if ($sampleDoc->province_id) {
            $provApi = $this->actingAs($superAdmin)->getJson('/api/doctors?province_id=' . urlencode((string) $sampleDoc->province_id));
            $provApi->assertStatus(200)->assertJsonPath('success', true);
        }

        $manageInst = $this->actingAs($superAdmin)->getJson('/api/manage/institution?per_page=10');
        $manageInst->assertStatus(200)->assertJsonPath('success', true)->assertJsonPath('entity', 'institution');

        $manageUser = $this->actingAs($superAdmin)->getJson('/api/manage/user?role=ADMIN_POGI&per_page=10');
        $manageUser->assertStatus(200)->assertJsonPath('success', true)->assertJsonPath('entity', 'user');

        $doctorsSource = (string) file_get_contents(resource_path('views/doctors.blade.php'))
            . "\n" . (string) file_get_contents(resource_path('js/pages/doctors.js'));
        $manageSource = (string) file_get_contents(resource_path('views/manage.blade.php'))
            . "\n" . (string) file_get_contents(resource_path('js/pages/manage.js'));
        $this->assertStringContainsString('fetchServerDoctorPage', $doctorsSource);
        $this->assertStringContainsString('fetchManageTabFromServer', $manageSource);
        $this->assertStringContainsString('MANAGE_SERVER_PAGINATION', $manageSource);
    }

    public function test_dynamic_regulation_ceilings_and_cycle_years_are_respected_in_portal_and_doctor_validation(): void
    {
        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();
        $reg = SkpRegulationSetting::getActiveSettings();
        $reg->update([
            'target_total_credits' => 200.0,
            'cycle_years' => 4,
            'max_pct_pembelajaran' => 50.0,
        ]);

        $doc = Doctor::whereNull('deleted_at')->firstOrFail();
        $docUser = User::find($doc->user_id);
        if (!$docUser || !$docUser->isDoctor()) {
            $docUser = User::where('role', 'DOKTER')->first();
        }

        if ($docUser && $docUser->isDoctor()) {
            $portal = $this->actingAs($docUser)->get('/portal/skp');
            $portal->assertStatus(200);
            $metrics = $portal->viewData('metrics');
            $this->assertCount(4, $metrics['years']);
        }

        // Logbook entry validation accepts > 160 credits when target_total_credits = 200
        $cat = DB::table('event_categories')->first();
        $entryId = (string) Str::uuid();
        DB::table('skp_entries')->insert([
            'id' => $entryId,
            'doctor_id' => $doc->id,
            'period_id' => (string) Str::uuid(),
            'category_id' => $cat?->id ?? (string) Str::uuid(),
            'title' => 'Kongres Internasional Dynamic Cap',
            'domain' => 'PEMBELAJARAN',
            'activity_date' => now()->toDateString(),
            'credit_amount' => 10.0,
            'status' => 'SUBMITTED',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $updRes = $this->actingAs($superAdmin)->putJson("/doctors/{$doc->id}/entries/{$entryId}", [
            'title' => 'Kongres Internasional Dynamic Cap',
            'domain' => 'PEMBELAJARAN',
            'activity_date' => now()->toDateString(),
            'credit_amount' => 180.0,
        ]);
        $updRes->assertStatus(200);
    }
}
