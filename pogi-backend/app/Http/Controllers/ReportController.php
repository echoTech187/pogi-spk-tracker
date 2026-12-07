<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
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
        $roleStr = $user?->role instanceof \App\Domain\Entities\SystemRole
            ? $user->role->value
            : strtoupper((string) ($user?->role ?? ''));
        $branchId = $roleStr === 'ADMIN_CABANG' ? ($user?->branch_id ?: '__unassigned_branch__') : null;
        $picUserId = $roleStr === 'ADMIN_POGI' ? $user?->id : null;

        $now = Carbon::now('Asia/Jakarta');
        $currentYear = (int) $now->year;
        $currentMonth = (int) $now->month;

        // Pastikan snapshot cutoff akhir bulan berjalan hanya dibuat otomatis oleh Super Admin
        $hasCurrentSnapshot = DB::table('monthly_cutoff_snapshots')
            ->where('period_year', $currentYear)
            ->where('period_month', $currentMonth)
            ->exists();

        if (!$hasCurrentSnapshot && $roleStr === 'SUPER_ADMIN') {
            try {
                Artisan::call('pogi:monthly-cutoff', [
                    '--year' => $currentYear,
                    '--month' => $currentMonth,
                ]);
            } catch (\Throwable $e) {
                // Non-fatal fallback
            }
        }

        $snapshots = DB::table('monthly_cutoff_snapshots')
            ->leftJoin('users', 'monthly_cutoff_snapshots.generated_by_user_id', '=', 'users.id')
            ->select(
                'monthly_cutoff_snapshots.*',
                'users.full_name as generated_by_name'
            )
            ->orderBy('period_year', 'desc')
            ->orderBy('period_month', 'desc')
            ->get();

        // Total metrik riil dari basis data (terisolasi sesuai cabang/PIC)
        $scopedDocBase = fn () => DB::table('doctors')
            ->whereNull('deleted_at')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($picUserId, fn ($q) => $q->where('assigned_pic_id', $picUserId));

        $totalReports = $snapshots->count();
        $totalDoctors = $scopedDocBase()->count();
        $completeDoctors = $scopedDocBase()->where('status', 'COMPLETE')->count();
        $incompleteDoctors = $scopedDocBase()->where('status', 'INCOMPLETE')->count();
        $pendingDoctors = $scopedDocBase()->where('status', 'PENDING_REVIEW')->count();
        $avgCompliance = $totalDoctors > 0 ? round(($completeDoctors / $totalDoctors) * 100, 1) : 0;

        $periodAgg = DB::table('doctor_skp_periods')
            ->join('doctors', 'doctor_skp_periods.doctor_id', '=', 'doctors.id')
            ->whereNull('doctors.deleted_at')
            ->where('doctor_skp_periods.is_active', true)
            ->when($branchId, fn ($q) => $q->where('doctors.branch_id', $branchId))
            ->when($picUserId, fn ($q) => $q->where('doctors.assigned_pic_id', $picUserId))
            ->selectRaw('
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
        $pendingSkpRow = DB::table('skp_entries')
            ->join('doctors', 'skp_entries.doctor_id', '=', 'doctors.id')
            ->whereNull('doctors.deleted_at')
            ->when($branchId, fn ($q) => $q->where('doctors.branch_id', $branchId))
            ->when($picUserId, fn ($q) => $q->where('doctors.assigned_pic_id', $picUserId))
            ->whereIn('skp_entries.status', ['SUBMITTED', 'PENDING'])
            ->selectRaw('COALESCE(SUM(skp_entries.credit_amount), 0) as pending_skp, COUNT(DISTINCT skp_entries.doctor_id) as pending_docs')
            ->first();
        $pendingSkp = round((float) ($pendingSkpRow->pending_skp ?? 0), 1);
        $pendingDocsCount = (int) ($pendingSkpRow->pending_docs ?? $pendingDoctors);

        // Targets per domain per month based on active regulation standard
        $regSettings = SkpRegulationSetting::getActiveSettings();
        $targetTotalMonth = round($totalDoctors * ((float) $regSettings->target_total_credits / 60.0), 2);
        $targetPelMonth = round($totalDoctors * ((float) $regSettings->target_pelayanan_credits / 60.0), 2);
        $targetPengMonth = round($totalDoctors * ((float) $regSettings->target_pengabdian_credits / 60.0), 2);
        $targetPembMonth = round($totalDoctors * ((float) $regSettings->target_pembelajaran_credits / 60.0), 2);

        // Konteks Data Riil Database untuk Ekspor PDF & Chart
        $entryStats = DB::table('skp_entries')
            ->join('doctors', 'skp_entries.doctor_id', '=', 'doctors.id')
            ->whereNull('doctors.deleted_at')
            ->when($branchId, fn ($q) => $q->where('doctors.branch_id', $branchId))
            ->when($picUserId, fn ($q) => $q->where('doctors.assigned_pic_id', $picUserId))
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
            if ($st === 'PENDING') $st = 'NOT_SUBMITTED';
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

        $monthlyData = [];
        for ($m = 1; $m <= 12; $m++) {
            $snap = $snapshotByMonth->get($m);
            $isCurrent = $m === $currentMonth;

            if ($snap) {
                $snapTotalDoctors = (int) ($snap->total_doctors_monitored ?? $snap->total_doctors ?? $totalDoctors);
                $snapComplete = (int) ($snap->total_complete_doctors ?? $snap->complete_doctors ?? 0);
                $snapIncomplete = (int) ($snap->total_incomplete_doctors ?? $snap->incomplete_doctors ?? max(0, $snapTotalDoctors - $snapComplete));
                $snapVerifiedSkp = (float) ($snap->total_skp_verified ?? $snap->total_verified_skp ?? 0);
                $snapUpdate = $snap->created_at
                    ? Carbon::parse($snap->created_at)->format('d M Y, H:i') . ' WIB'
                    : "Snapshot {$monthShorts[$m]} {$currentYear}";

                $monthlyData[] = [
                    'period_month' => $m,
                    'period_year' => $currentYear,
                    'name' => "{$monthNames[$m]} {$currentYear}",
                    'short' => $monthShorts[$m],
                    'target' => $targetTotalMonth,
                    'target_pel' => $targetPelMonth,
                    'target_peng' => $targetPengMonth,
                    'target_pemb' => $targetPembMonth,
                    'real' => $isCurrent ? $totalSkp : $snapVerifiedSkp,
                    'total_doctors' => $snapTotalDoctors,
                    'complete' => $snapComplete,
                    'incomplete' => $snapIncomplete,
                    'pending_skp' => $isCurrent ? $pendingSkp : (float) ($snap->total_skp_pending ?? 0),
                    'pending_doctors' => $pendingDocsCount,
                    'pel' => $isCurrent ? $pelSkp : 0,
                    'peng' => $isCurrent ? $pengSkp : 0,
                    'pemb' => $isCurrent ? $pembSkp : 0,
                    'status_breakdown' => $domainBreakdown,
                    'update' => $snapUpdate,
                ];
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

        $metrics = [
            'total_reports' => $totalReports,
            'total_verified_skp' => $totalSkp,
            'total_doctors' => $totalDoctors,
            'complete_doctors' => $completeDoctors,
            'incomplete_doctors' => $incompleteDoctors,
            'pending_doctors' => $pendingDoctors,
            'compliance_rate' => $avgCompliance,
        ];

        $topDoctors = DB::table('doctors')
            ->leftJoin('provinces', 'doctors.province_id', '=', 'provinces.id')
            ->leftJoin('doctor_skp_periods as p', function ($j) {
                $j->on('doctors.id', '=', 'p.doctor_id')->where('p.is_active', true);
            })
            ->whereNull('doctors.deleted_at')
            ->when($branchId, fn ($q) => $q->where('doctors.branch_id', $branchId))
            ->when($picUserId, fn ($q) => $q->where('doctors.assigned_pic_id', $picUserId))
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

        $topEvents = DB::table('skp_events')
            ->leftJoin('event_categories', 'skp_events.category_id', '=', 'event_categories.id')
            ->leftJoin('skp_entries', 'skp_events.id', '=', 'skp_entries.event_id')
            ->leftJoin('doctors', function ($j) {
                $j->on('skp_entries.doctor_id', '=', 'doctors.id')->whereNull('doctors.deleted_at');
            })
            ->when($branchId, fn ($q) => $q->where('doctors.branch_id', $branchId))
            ->when($picUserId, fn ($q) => $q->where('doctors.assigned_pic_id', $picUserId))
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
            ->leftJoin('doctors', function ($j) use ($branchId, $picUserId) {
                $j->on('provinces.id', '=', 'doctors.province_id')->whereNull('doctors.deleted_at');
                if ($branchId) {
                    $j->where('doctors.branch_id', $branchId);
                }
                if ($picUserId) {
                    $j->where('doctors.assigned_pic_id', $picUserId);
                }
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
