<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use App\Models\SkpRegulationSetting;

class ReportController extends Controller
{
    /**
     * Tampilkan laporan bulanan resmi (Monthly Cutoff Snapshots) dari basis data MySQL.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $scopeService = app(\App\Domain\Services\AccessScopeService::class);
        $scope = $scopeService->resolveScope($user);
        $roleStr = $user?->role instanceof \App\Domain\Entities\SystemRole
            ? $user->role->value
            : strtoupper((string) ($user?->role ?? ''));
        $branchId = $scope === \App\Domain\Services\AccessScopeService::SCOPE_BRANCH ? ($user?->branch_id ?: '__unassigned_branch__') : null;
        $picUserId = $scope === \App\Domain\Services\AccessScopeService::SCOPE_PIC ? $user?->id : null;

        $now = Carbon::now('Asia/Jakarta');
        $currentYear = (int) $now->year;
        $currentMonth = (int) $now->month;

        // Read-only snapshot query (cutoff snapshots dijalankan melalui CLI scheduler / endpoint POST terotorisasi)
        $snapshots = DB::table('monthly_cutoff_snapshots')
            ->leftJoin('users', 'monthly_cutoff_snapshots.generated_by_user_id', '=', 'users.id')
            ->select(
                'monthly_cutoff_snapshots.*',
                'users.full_name as generated_by_name'
            )
            ->orderBy('period_year', 'desc')
            ->orderBy('period_month', 'desc')
            ->get();

        // Agregasi detail cutoff per snapshot (wajib terisolasi untuk BRANCH/PIC/SELF, dan memperkaya 3 ranah historis)
        $snapshotDetailsById = [];
        if (Schema::hasTable('monthly_doctor_cutoff_details')) {
            $detQuery = DB::table('monthly_doctor_cutoff_details as dcd')
                ->join('doctors as doc', 'dcd.doctor_id', '=', 'doc.id')
                ->whereNull('doc.deleted_at');
            $scopeService->applyDoctorQueryScope($detQuery, $user, 'doc');
            $detRows = $detQuery->selectRaw("
                    dcd.snapshot_id,
                    COUNT(*) as scoped_total,
                    SUM(CASE WHEN dcd.status = 'COMPLETE' THEN 1 ELSE 0 END) as scoped_complete,
                    SUM(CASE WHEN dcd.status != 'COMPLETE' THEN 1 ELSE 0 END) as scoped_incomplete,
                    COALESCE(SUM(dcd.total_achieved_credits), 0) as scoped_total_skp,
                    COALESCE(SUM(dcd.pelayanan_credits), 0) as scoped_pel,
                    COALESCE(SUM(dcd.pengabdian_credits), 0) as scoped_peng,
                    COALESCE(SUM(dcd.pembelajaran_credits), 0) as scoped_pemb
                ")
                ->groupBy('dcd.snapshot_id')
                ->get();

            foreach ($detRows as $dr) {
                $snapshotDetailsById[(string) $dr->snapshot_id] = $dr;
            }
        }

        if ($scope !== \App\Domain\Services\AccessScopeService::SCOPE_NATIONAL) {
            $snapshots = $snapshots->map(function ($snap) use ($snapshotDetailsById) {
                $det = $snapshotDetailsById[(string) $snap->id] ?? null;
                $scopedTotal = (int) ($det->scoped_total ?? 0);
                $scopedComplete = (int) ($det->scoped_complete ?? 0);
                $scopedIncomplete = (int) ($det->scoped_incomplete ?? max(0, $scopedTotal - $scopedComplete));
                $snap->total_doctors_monitored = $scopedTotal;
                $snap->total_complete_doctors = $scopedComplete;
                $snap->total_incomplete_doctors = $scopedIncomplete;
                $snap->total_skp_verified = round((float) ($det->scoped_total_skp ?? 0), 1);
                $snap->compliance_percentage = $scopedTotal > 0 ? round(($scopedComplete / $scopedTotal) * 100, 1) : 0.0;
                $snap->scoped_pel = round((float) ($det->scoped_pel ?? 0), 1);
                $snap->scoped_peng = round((float) ($det->scoped_peng ?? 0), 1);
                $snap->scoped_pemb = round((float) ($det->scoped_pemb ?? 0), 1);
                return $snap;
            });
        }

        // Total metrik riil dari basis data (terisolasi sesuai cakupan peran)
        $scopedDocBase = function () use ($scopeService, $user) {
            $q = DB::table('doctors')->whereNull('deleted_at');
            return $scopeService->applyDoctorQueryScope($q, $user);
        };

        $totalReports = $snapshots->count();
        $totalDoctors = $scopedDocBase()->count();
        $completeDoctors = $scopedDocBase()->where('status', 'COMPLETE')->count();
        $incompleteDoctors = $scopedDocBase()->where('status', 'INCOMPLETE')->count();
        $pendingDoctors = $scopedDocBase()->where('status', 'PENDING_REVIEW')->count();
        $avgCompliance = $totalDoctors > 0 ? round(($completeDoctors / $totalDoctors) * 100, 1) : 0;

        $periodAggQuery = DB::table('doctor_skp_periods')
            ->join('doctors', 'doctor_skp_periods.doctor_id', '=', 'doctors.id')
            ->whereNull('doctors.deleted_at')
            ->where('doctor_skp_periods.is_active', true);
        $scopeService->applyDoctorQueryScope($periodAggQuery, $user, 'doctors');
        $periodAgg = $periodAggQuery->selectRaw('
                COALESCE(SUM(doctor_skp_periods.achieved_total_credits), 0) as total_skp,
                COALESCE(SUM(doctor_skp_periods.achieved_pelayanan_credits), 0) as pel_skp,
                COALESCE(SUM(doctor_skp_periods.achieved_pengabdian_credits), 0) as peng_skp,
                COALESCE(SUM(doctor_skp_periods.achieved_pembelajaran_credits), 0) as pemb_skp
            ')
            ->first();

        $totalSkp = round((float) ($periodAgg->total_skp ?? 0), 1);
        $pelSkp = round((float) ($periodAgg->pel_skp ?? 0), 1);
        $pengSkp = round((float) ($periodAgg->peng_skp ?? 0), 1);
        $pembSkp = round((float) ($periodAgg->pemb_skp ?? 0), 1);

        // Pending SKP entries calculation
        $pendingSkpQuery = DB::table('skp_entries')
            ->join('doctors', 'skp_entries.doctor_id', '=', 'doctors.id')
            ->whereNull('doctors.deleted_at')
            ->whereIn('skp_entries.status', ['SUBMITTED', 'PENDING']);
        $scopeService->applyDoctorQueryScope($pendingSkpQuery, $user, 'doctors');
        $pendingSkpRow = $pendingSkpQuery
            ->selectRaw('COALESCE(SUM(skp_entries.credit_amount), 0) as pending_skp, COUNT(DISTINCT skp_entries.doctor_id) as pending_docs')
            ->first();
        $pendingSkp = round((float) ($pendingSkpRow->pending_skp ?? 0), 1);
        $pendingDocsCount = (int) ($pendingSkpRow->pending_docs ?? $pendingDoctors);

        // Targets per domain per month based on active regulation standard & cycle_years
        $regSettings = SkpRegulationSetting::getActiveSettings();
        $cycleMonths = max(1, ((int) ($regSettings->cycle_years ?? 5)) * 12.0);
        $targetTotalMonth = round($totalDoctors * ((float) $regSettings->target_total_credits / $cycleMonths), 2);
        $targetPelMonth = round($totalDoctors * ((float) $regSettings->target_pelayanan_credits / $cycleMonths), 2);
        $targetPengMonth = round($totalDoctors * ((float) $regSettings->target_pengabdian_credits / $cycleMonths), 2);
        $targetPembMonth = round($totalDoctors * ((float) $regSettings->target_pembelajaran_credits / $cycleMonths), 2);

        // Konteks Data Riil Database untuk Ekspor PDF & Chart
        $entryStatsQuery = DB::table('skp_entries')
            ->join('doctors', 'skp_entries.doctor_id', '=', 'doctors.id')
            ->whereNull('doctors.deleted_at');
        $scopeService->applyDoctorQueryScope($entryStatsQuery, $user, 'doctors');
        $entryStats = $entryStatsQuery
            ->select('skp_entries.domain', 'skp_entries.status', DB::raw('COUNT(*) as entry_count'), DB::raw('COALESCE(SUM(skp_entries.credit_amount), 0) as total_credits'))
            ->groupBy('skp_entries.domain', 'skp_entries.status')
            ->get();

        $domainBreakdown = [
            'PEMBELAJARAN' => ['DONE' => 0.0, 'SUBMITTED' => 0.0, 'REJECTED' => 0.0, 'NOT_SUBMITTED' => 0.0],
            'PELAYANAN' => ['DONE' => 0.0, 'SUBMITTED' => 0.0, 'REJECTED' => 0.0, 'NOT_SUBMITTED' => 0.0],
            'PENGABDIAN' => ['DONE' => 0.0, 'SUBMITTED' => 0.0, 'REJECTED' => 0.0, 'NOT_SUBMITTED' => 0.0],
        ];
        $totalRecords = 0;
        foreach ($entryStats as $row) {
            $dom = strtoupper((string) $row->domain);
            $st = strtoupper((string) $row->status);
            if ($st === 'PENDING') $st = 'SUBMITTED';
            if ($st === 'VERIFIED') $st = 'DONE';
            if (isset($domainBreakdown[$dom][$st])) {
                $domainBreakdown[$dom][$st] += round((float) $row->total_credits, 1);
            }
            $totalRecords += (int) $row->entry_count;
        }

        if ($domainBreakdown['PEMBELAJARAN']['DONE'] == 0 && $pembSkp > 0) $domainBreakdown['PEMBELAJARAN']['DONE'] = $pembSkp;
        if ($domainBreakdown['PELAYANAN']['DONE'] == 0 && $pelSkp > 0) $domainBreakdown['PELAYANAN']['DONE'] = $pelSkp;
        if ($domainBreakdown['PENGABDIAN']['DONE'] == 0 && $pengSkp > 0) $domainBreakdown['PENGABDIAN']['DONE'] = $pengSkp;

        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $monthShorts = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
        ];

        $snapshotByMonth = $snapshots
            ->where('period_year', $currentYear)
            ->keyBy('period_month');

        $buildSnapshotEntry = function ($snap, int $year, int $m, bool $isCurrent) use (
            $snapshotDetailsById,
            $scope,
            $totalDoctors,
            $completeDoctors,
            $incompleteDoctors,
            $totalSkp,
            $pendingSkp,
            $pendingDocsCount,
            $pelSkp,
            $pengSkp,
            $pembSkp,
            $domainBreakdown,
            $targetTotalMonth,
            $targetPelMonth,
            $targetPengMonth,
            $targetPembMonth,
            $monthNames,
            $monthShorts
        ) {
            $det = $snapshotDetailsById[(string) $snap->id] ?? null;
            $snapTotalDoctors = $scope === \App\Domain\Services\AccessScopeService::SCOPE_NATIONAL
                ? (int) ($snap->total_doctors_monitored ?? $snap->total_doctors ?? $totalDoctors)
                : (int) ($det->scoped_total ?? 0);
            $snapComplete = $scope === \App\Domain\Services\AccessScopeService::SCOPE_NATIONAL
                ? (int) ($snap->total_complete_doctors ?? $snap->complete_doctors ?? 0)
                : (int) ($det->scoped_complete ?? 0);
            $snapIncomplete = $scope === \App\Domain\Services\AccessScopeService::SCOPE_NATIONAL
                ? (int) ($snap->total_incomplete_doctors ?? $snap->incomplete_doctors ?? max(0, $snapTotalDoctors - $snapComplete))
                : (int) ($det->scoped_incomplete ?? max(0, $snapTotalDoctors - $snapComplete));
            $snapVerifiedSkp = $scope === \App\Domain\Services\AccessScopeService::SCOPE_NATIONAL
                ? (float) ($snap->total_skp_verified ?? $snap->total_verified_skp ?? 0)
                : round((float) ($det->scoped_total_skp ?? 0), 1);
            $snapPel = round((float) ($det->scoped_pel ?? 0), 1);
            $snapPeng = round((float) ($det->scoped_peng ?? 0), 1);
            $snapPemb = round((float) ($det->scoped_pemb ?? 0), 1);
            $snapUpdate = $snap->created_at
                ? Carbon::parse($snap->created_at)->format('d M Y, H:i') . ' WIB'
                : "Snapshot {$monthShorts[$m]} {$year}";

            return [
                'period_month' => $m,
                'period_year' => $year,
                'name' => "{$monthNames[$m]} {$year}",
                'short' => $monthShorts[$m],
                'target' => $targetTotalMonth,
                'target_pel' => $targetPelMonth,
                'target_peng' => $targetPengMonth,
                'target_pemb' => $targetPembMonth,
                'real' => $isCurrent ? $totalSkp : $snapVerifiedSkp,
                'total_doctors' => $isCurrent ? $totalDoctors : $snapTotalDoctors,
                'complete' => $isCurrent ? $completeDoctors : $snapComplete,
                'incomplete' => $isCurrent ? $incompleteDoctors : $snapIncomplete,
                'pending_skp' => $isCurrent ? $pendingSkp : ($scope === \App\Domain\Services\AccessScopeService::SCOPE_NATIONAL ? (float) ($snap->total_skp_pending ?? 0) : 0.0),
                'pending_doctors' => $isCurrent ? $pendingDocsCount : 0,
                'pel' => $isCurrent ? $pelSkp : $snapPel,
                'peng' => $isCurrent ? $pengSkp : $snapPeng,
                'pemb' => $isCurrent ? $pembSkp : $snapPemb,
                'status_breakdown' => $isCurrent ? $domainBreakdown : [
                    'PEMBELAJARAN' => ['DONE' => $snapPemb, 'SUBMITTED' => 0.0, 'REJECTED' => 0.0, 'NOT_SUBMITTED' => 0.0],
                    'PELAYANAN' => ['DONE' => $snapPel, 'SUBMITTED' => 0.0, 'REJECTED' => 0.0, 'NOT_SUBMITTED' => 0.0],
                    'PENGABDIAN' => ['DONE' => $snapPeng, 'SUBMITTED' => 0.0, 'REJECTED' => 0.0, 'NOT_SUBMITTED' => 0.0],
                ],
                'update' => $snapUpdate,
            ];
        };

        $monthlyData = [];
        for ($m = 1; $m <= 12; $m++) {
            $snap = $snapshotByMonth->get($m);
            $isCurrent = $m === $currentMonth;

            if ($snap) {
                $monthlyData[] = $buildSnapshotEntry($snap, $currentYear, $m, $isCurrent);
            } elseif ($isCurrent) {
                $monthlyData[] = [
                    'period_month' => $m,
                    'period_year' => $currentYear,
                    'name' => "{$monthNames[$m]} {$currentYear}",
                    'short' => $monthShorts[$m],
                    'target' => $targetTotalMonth,
                    'target_pel' => $targetPelMonth,
                    'target_peng' => $targetPengMonth,
                    'target_pemb' => $targetPembMonth,
                    'real' => $totalSkp,
                    'total_doctors' => $totalDoctors,
                    'complete' => $completeDoctors,
                    'incomplete' => $incompleteDoctors,
                    'pending_skp' => $pendingSkp,
                    'pending_doctors' => $pendingDocsCount,
                    'pel' => $pelSkp,
                    'peng' => $pengSkp,
                    'pemb' => $pembSkp,
                    'status_breakdown' => $domainBreakdown,
                    'update' => $now->format('d M Y, H:i') . ' WIB',
                ];
            } else {
                $monthlyData[] = [
                    'period_month' => $m,
                    'period_year' => $currentYear,
                    'name' => "{$monthNames[$m]} {$currentYear}",
                    'short' => $monthShorts[$m],
                    'target' => $targetTotalMonth,
                    'target_pel' => $targetPelMonth,
                    'target_peng' => $targetPengMonth,
                    'target_pemb' => $targetPembMonth,
                    'real' => 0,
                    'total_doctors' => $totalDoctors,
                    'complete' => 0,
                    'incomplete' => 0,
                    'pending_skp' => 0,
                    'pending_doctors' => 0,
                    'pel' => 0,
                    'peng' => 0,
                    'pemb' => 0,
                    'status_breakdown' => [
                        'PEMBELAJARAN' => ['DONE' => 0, 'SUBMITTED' => 0, 'REJECTED' => 0, 'NOT_SUBMITTED' => 0],
                        'PELAYANAN' => ['DONE' => 0, 'SUBMITTED' => 0, 'REJECTED' => 0, 'NOT_SUBMITTED' => 0],
                        'PENGABDIAN' => ['DONE' => 0, 'SUBMITTED' => 0, 'REJECTED' => 0, 'NOT_SUBMITTED' => 0],
                    ],
                    'update' => $m < $currentMonth ? 'Belum Ada Snapshot' : ('Belum Cutoff (' . Carbon::create($currentYear, $m, 1)->endOfMonth()->day . " {$monthShorts[$m]} {$currentYear})"),
                ];
            }
        }
        foreach ($snapshots->where('period_year', '!=', $currentYear) as $priorSnap) {
            $py = (int) ($priorSnap->period_year ?? 0);
            $pm = (int) ($priorSnap->period_month ?? 0);
            if ($py > 0 && $pm >= 1 && $pm <= 12) {
                $monthlyData[] = $buildSnapshotEntry($priorSnap, $py, $pm, false);
            }
        }

        $metrics = [
            'total_reports' => $totalReports,
            'total_verified_skp' => $totalSkp,
            'total_doctors' => $totalDoctors,
            'complete_doctors' => $completeDoctors,
            'incomplete_doctors' => $incompleteDoctors,
            'pending_doctors' => $pendingDoctors,
            'compliance_rate' => $avgCompliance,
        ];

        $topDoctorsQuery = DB::table('doctors')
            ->leftJoin('provinces', 'doctors.province_id', '=', 'provinces.id')
            ->leftJoin('doctor_skp_periods as p', function ($j) {
                $j->on('doctors.id', '=', 'p.doctor_id')->where('p.is_active', true);
            })
            ->whereNull('doctors.deleted_at');
        $scopeService->applyDoctorQueryScope($topDoctorsQuery, $user, 'doctors');
        $topDoctors = $topDoctorsQuery
            ->orderByDesc('p.achieved_total_credits')
            ->limit(10)
            ->select(
                'doctors.full_name as name',
                'provinces.name as province',
                'doctors.status',
                DB::raw('COALESCE(p.achieved_total_credits, 0) as total_skp'),
                DB::raw('COALESCE(p.achieved_pembelajaran_credits, 0) as pemb_skp'),
                DB::raw('COALESCE(p.achieved_pelayanan_credits, 0) as pel_skp'),
                DB::raw('COALESCE(p.achieved_pengabdian_credits, 0) as peng_skp')
            )
            ->get();

        $topEventsQuery = DB::table('skp_events')
            ->leftJoin('event_categories', 'skp_events.category_id', '=', 'event_categories.id')
            ->leftJoin('skp_entries', 'skp_events.id', '=', 'skp_entries.event_id')
            ->leftJoin('doctors', function ($j) {
                $j->on('skp_entries.doctor_id', '=', 'doctors.id')->whereNull('doctors.deleted_at');
            });
        if ($scope !== \App\Domain\Services\AccessScopeService::SCOPE_NATIONAL) {
            $scopeService->applyDoctorQueryScope($topEventsQuery, $user, 'doctors');
        }
        $topEvents = $topEventsQuery
            ->groupBy('skp_events.id', 'skp_events.title', 'skp_events.event_date', 'skp_events.credit_value', 'event_categories.domain')
            ->orderByDesc(DB::raw('COUNT(DISTINCT skp_entries.doctor_id)'))
            ->limit(8)
            ->select(
                'skp_events.title',
                'skp_events.event_date',
                'skp_events.credit_value',
                'event_categories.domain',
                DB::raw('COUNT(DISTINCT skp_entries.doctor_id) as participants')
            )
            ->get();

        $topProvinces = DB::table('provinces')
            ->leftJoin('doctors', function ($j) use ($scopeService, $user) {
                $j->on('provinces.id', '=', 'doctors.province_id')->whereNull('doctors.deleted_at');
                $scopeService->applyDoctorQueryScope($j, $user, 'doctors');
            })
            ->groupBy('provinces.id', 'provinces.name')
            ->havingRaw('COUNT(doctors.id) > 0')
            ->orderByDesc(DB::raw('COUNT(doctors.id)'))
            ->limit(10)
            ->select(
                'provinces.name',
                DB::raw('COUNT(doctors.id) as doctors_count'),
                DB::raw("SUM(CASE WHEN doctors.status = 'COMPLETE' THEN 1 ELSE 0 END) as complete_count")
            )
            ->get();

        $pdfContext = [
            'metrics' => $metrics,
            'regulation' => $regSettings->toArray(),
            'totalRecords' => $totalRecords,
            'domainBreakdown' => $domainBreakdown,
            'topDoctors' => $topDoctors,
            'topEvents' => $topEvents,
            'topProvinces' => $topProvinces,
        ];

        return view('reports', [
            'snapshots' => $snapshots,
            'monthlyData' => $monthlyData,
            'metrics' => $metrics,
            'pdfContext' => $pdfContext,
            'currentMonthIndex' => $currentMonth - 1,
            'currentMonthName' => "{$monthNames[$currentMonth]} {$currentYear}",
            'currentMonthShort' => $monthShorts[$currentMonth],
            'currentYear' => $currentYear,
        ]);
    }
}
