<?php

namespace App\Infrastructure\Persistence\Repositories;

use App\Application\DTOs\DashboardSummaryDto;
use App\Domain\Contracts\DashboardRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\Doctor;
use App\Infrastructure\Persistence\Eloquent\DoctorSkpPeriod;
use App\Infrastructure\Persistence\Eloquent\PogiBranch;
use App\Infrastructure\Persistence\Eloquent\Province;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class EloquentDashboardRepository implements DashboardRepositoryInterface
{
    /**
     * Ambil ringkasan data metrik dashboard langsung dari basis data Eloquent
     */
    public function getDashboardSummary(?string $branchId = null, ?string $picUserId = null): DashboardSummaryDto
    {
        // Resolve branch if specified (UUID, code, or alias like 'dki' / 'jabar')
        $isIsolatedSentinel = in_array($branchId, ['__unassigned_branch__', '__self_isolated__'], true);
        $targetBranch = null;
        if ($branchId && $branchId !== 'all' && !$isIsolatedSentinel) {
            $lookupBranch = strtolower($branchId) === 'dki' ? 'Jakarta' : $branchId;
            $escapedBranch = addcslashes($lookupBranch, '%_\\');
            $targetBranch = PogiBranch::query()
                ->when(Str::isUuid($branchId), fn ($q) => $q->where('id', $branchId))
                ->orWhere('branch_code', $branchId)
                ->orWhere('branch_name', 'like', "%{$escapedBranch}%")
                ->first();
        }
        $resolvedBranchId = $isIsolatedSentinel ? null : ($targetBranch ? $targetBranch->id : (Str::isUuid((string) $branchId) ? $branchId : null));

        $doctorQuery = Doctor::query()
            ->whereNull('deleted_at')
            ->when($isIsolatedSentinel, fn ($q) => $q->whereRaw('1 = 0'))
            ->when($resolvedBranchId, fn ($q) => $q->where('branch_id', $resolvedBranchId))
            ->when($picUserId, fn ($q) => $q->where('assigned_pic_id', $picUserId));

        $totalDoctors = (clone $doctorQuery)->count();
        $completeCount = (clone $doctorQuery)->where('status', 'COMPLETE')->count();
        $incompleteCount = (clone $doctorQuery)->where('status', 'INCOMPLETE')->count();
        $pendingCount = (clone $doctorQuery)->where('status', 'PENDING_REVIEW')->count();

        $hasPeriodAccountStatus = Schema::hasColumn('doctor_skp_periods', 'account_status');
        $accountStatusSql = $hasPeriodAccountStatus
            ? "SUM(CASE WHEN COALESCE(doctor_skp_periods.account_status, 'ACTIVE') = 'ACTIVE' THEN 1 ELSE 0 END) as active_accounts,
                SUM(CASE WHEN doctor_skp_periods.account_status = 'INACTIVE' THEN 1 ELSE 0 END) as inactive_accounts,
                SUM(CASE WHEN doctor_skp_periods.account_status = 'BLOCK' THEN 1 ELSE 0 END) as block_accounts,"
            : "COUNT(*) as active_accounts,
                0 as inactive_accounts,
                0 as block_accounts,";

        // 3 Subbidang Mandatory Progress via doctor_skp_periods
        $periodAggregates = DB::table('doctor_skp_periods')
            ->join('doctors', 'doctor_skp_periods.doctor_id', '=', 'doctors.id')
            ->when($isIsolatedSentinel, fn ($q) => $q->whereRaw('1 = 0'))
            ->when($resolvedBranchId, fn($q) => $q->where('doctors.branch_id', $resolvedBranchId))
            ->when($picUserId, fn($q) => $q->where('doctors.assigned_pic_id', $picUserId))
            ->whereNull('doctors.deleted_at')
            ->where('doctor_skp_periods.is_active', true)
            ->selectRaw("
                AVG(CASE WHEN target_total_credits > 0 THEN (achieved_total_credits / target_total_credits) * 100 ELSE 0 END) as avg_progress,
                AVG(CASE WHEN target_pelayanan_credits > 0 THEN (achieved_pelayanan_credits / target_pelayanan_credits) * 100 ELSE 0 END) as avg_pelayanan,
                AVG(CASE WHEN target_pengabdian_credits > 0 THEN (achieved_pengabdian_credits / target_pengabdian_credits) * 100 ELSE 0 END) as avg_pengabdian,
                AVG(CASE WHEN target_pembelajaran_credits > 0 THEN (achieved_pembelajaran_credits / target_pembelajaran_credits) * 100 ELSE 0 END) as avg_pembelajaran,
                COALESCE(AVG(achieved_total_credits), 0) as avg_total_skp,
                COALESCE(SUM(achieved_total_credits), 0) as sum_total_skp,
                COALESCE(AVG(achieved_pelayanan_credits), 0) as avg_pelayanan_skp,
                COALESCE(AVG(achieved_pengabdian_credits), 0) as avg_pengabdian_skp,
                COALESCE(AVG(achieved_pembelajaran_credits), 0) as avg_pembelajaran_skp,
                {$accountStatusSql}
                AVG(target_pelayanan_credits) as target_pelayanan,
                AVG(target_pengabdian_credits) as target_pengabdian,
                AVG(target_pembelajaran_credits) as target_pembelajaran,
                AVG(target_total_credits) as target_total
            ")
            ->first();

        $avgProgressPct = (int) round($periodAggregates->avg_progress ?? 0);
        $avgPelayananPct = round((float) ($periodAggregates->avg_pelayanan ?? 0), 1);
        $avgPengabdianPct = round((float) ($periodAggregates->avg_pengabdian ?? 0), 1);
        $avgPembelajaranPct = round((float) ($periodAggregates->avg_pembelajaran ?? 0), 1);
        $avgAccumulationPct = round(($avgPelayananPct + $avgPengabdianPct + $avgPembelajaranPct) / 3, 1);
        $avgTotalSkp = round((float) ($periodAggregates->avg_total_skp ?? 0), 1);
        $sumTotalSkp = round((float) ($periodAggregates->sum_total_skp ?? 0), 1);
        $avgPelayananSkp = round((float) ($periodAggregates->avg_pelayanan_skp ?? 0), 1);
        $avgPengabdianSkp = round((float) ($periodAggregates->avg_pengabdian_skp ?? 0), 1);
        $avgPembelajaranSkp = round((float) ($periodAggregates->avg_pembelajaran_skp ?? 0), 1);
        $activeAccountsCount = (int) ($periodAggregates->active_accounts ?? $totalDoctors);
        $inactiveAccountsCount = (int) ($periodAggregates->inactive_accounts ?? 0);
        $blockAccountsCount = (int) ($periodAggregates->block_accounts ?? 0);

        $settings = \App\Models\SkpRegulationSetting::getActiveSettings();
        $targetPelayanan = round((float) ($periodAggregates->target_pelayanan ?? $settings->target_pelayanan_credits ?? 96.0), 1);
        $targetPengabdian = round((float) ($periodAggregates->target_pengabdian ?? $settings->target_pengabdian_credits ?? 3.2), 1);
        $targetPembelajaran = round((float) ($periodAggregates->target_pembelajaran ?? $settings->target_pembelajaran_credits ?? 32.0), 1);
        $targetTotal = round((float) ($periodAggregates->target_total ?? $settings->target_total_credits ?? 160.0), 1);
        $targetFleksibilitas = 0.0;
        $avgFleksibilitasPct = 0.0;

        // Audit Breakdown & Drill-down Data (1 query ringan untuk seluruh dokter dalam scope)
        $pendingEntryMap = DB::table('skp_entries')
            ->join('doctors', 'skp_entries.doctor_id', '=', 'doctors.id')
            ->whereNull('doctors.deleted_at')
            ->when($isIsolatedSentinel, fn ($q) => $q->whereRaw('1 = 0'))
            ->when($resolvedBranchId, fn ($q) => $q->where('doctors.branch_id', $resolvedBranchId))
            ->when($picUserId, fn ($q) => $q->where('doctors.assigned_pic_id', $picUserId))
            ->whereIn('skp_entries.status', ['SUBMITTED', 'PENDING'])
            ->whereExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('doctor_documents')
                    ->whereColumn('doctor_documents.skp_entry_id', 'skp_entries.id')
                    ->whereNull('doctor_documents.deleted_at');
            })
            ->selectRaw('skp_entries.doctor_id, COUNT(*) as pending_items, COALESCE(SUM(skp_entries.credit_amount), 0) as pending_skp')
            ->groupBy('skp_entries.doctor_id')
            ->get()
            ->keyBy('doctor_id');

        $detailRows = DB::table('doctors')
            ->leftJoin('doctor_skp_periods', function ($join) {
                $join->on('doctors.id', '=', 'doctor_skp_periods.doctor_id')
                     ->where('doctor_skp_periods.is_active', '=', true);
            })
            ->leftJoin('pogi_branches', 'doctors.branch_id', '=', 'pogi_branches.id')
            ->leftJoin('provinces', 'doctors.province_id', '=', 'provinces.id')
            ->leftJoin('institutions', 'doctors.primary_institution_id', '=', 'institutions.id')
            ->whereNull('doctors.deleted_at')
            ->when($isIsolatedSentinel, fn ($q) => $q->whereRaw('1 = 0'))
            ->when($resolvedBranchId, fn($q) => $q->where('doctors.branch_id', $resolvedBranchId))
            ->when($picUserId, fn($q) => $q->where('doctors.assigned_pic_id', $picUserId))
            ->select(
                'doctors.id',
                'doctors.full_name',
                'doctors.npa_pogi',
                'doctors.status',
                'doctors.branch_id',
                'doctors.primary_institution_id',
                'pogi_branches.branch_name',
                'provinces.name as province_name',
                'institutions.name as institution_name',
                'doctor_skp_periods.start_date',
                'doctor_skp_periods.target_total_credits',
                'doctor_skp_periods.target_pelayanan_credits',
                'doctor_skp_periods.target_pembelajaran_credits',
                'doctor_skp_periods.target_pengabdian_credits',
                'doctor_skp_periods.achieved_total_credits',
                'doctor_skp_periods.achieved_pelayanan_credits',
                'doctor_skp_periods.achieved_pembelajaran_credits',
                'doctor_skp_periods.achieved_pengabdian_credits'
            )
            ->get();

        $distinctBranches = [];
        $distinctInstitutions = [];
        $cycleYears = max(1, (int) ($settings->cycle_years ?? 5));
        $cycleYearCounts = array_fill(1, $cycleYears, 0);
        $progressDistribution = ['0-24' => 0, '25-49' => 0, '50-74' => 0, '75-99' => 0, '100' => 0];
        $branchSummaryMap = [];
        $instSummaryMap = [];
        $completeDoctorsList = [];
        $incompleteDoctorsList = [];
        $incompleteTriage = [
            'waitingVerification' => 0,
            'criticalYear45' => 0,
            'deficitPelayanan' => 0,
            'deficitPembelajaran' => 0,
            'deficitPengabdian' => 0,
        ];
        $nowCarbon = Carbon::now();

        foreach ($detailRows as $row) {
            if ($row->branch_id) $distinctBranches[$row->branch_id] = true;
            if ($row->primary_institution_id) $distinctInstitutions[$row->primary_institution_id] = true;

            $startDate = $row->start_date ? Carbon::parse($row->start_date) : $nowCarbon->copy()->startOfYear();
            $cycleYear = $startDate->gt($nowCarbon)
                ? 1
                : min($cycleYears, max(1, (int) floor($startDate->diffInMonths($nowCarbon) / 12) + 1));
            $cycleYearCounts[$cycleYear] = ($cycleYearCounts[$cycleYear] ?? 0) + 1;

            $docTgtTot = (float) ($row->target_total_credits ?: $targetTotal);
            $docTgtPel = (float) ($row->target_pelayanan_credits ?: $targetPelayanan);
            $docTgtPemb = (float) ($row->target_pembelajaran_credits ?: $targetPembelajaran);
            $docTgtPeng = (float) ($row->target_pengabdian_credits ?: $targetPengabdian);

            $achTot = round((float) ($row->achieved_total_credits ?? 0), 1);
            $achPel = round((float) ($row->achieved_pelayanan_credits ?? 0), 1);
            $achPemb = round((float) ($row->achieved_pembelajaran_credits ?? 0), 1);
            $achPeng = round((float) ($row->achieved_pengabdian_credits ?? 0), 1);
            $pct = $docTgtTot > 0 ? round(($achTot / $docTgtTot) * 100, 1) : 0.0;

            if ($pct >= 100) $progressDistribution['100']++;
            elseif ($pct >= 75) $progressDistribution['75-99']++;
            elseif ($pct >= 50) $progressDistribution['50-74']++;
            elseif ($pct >= 25) $progressDistribution['25-49']++;
            else $progressDistribution['0-24']++;

            $bKey = (string) ($row->branch_name ?: $row->province_name ?: 'Pusat');
            if (!isset($branchSummaryMap[$bKey])) {
                $branchSummaryMap[$bKey] = [
                    'id' => (string) ($row->branch_id ?: ''),
                    'name' => $bKey,
                    'total' => 0,
                    'complete' => 0,
                ];
            }
            $branchSummaryMap[$bKey]['total']++;
            if ($row->status === 'COMPLETE') {
                $branchSummaryMap[$bKey]['complete']++;
            }

            $iName = (string) ($row->institution_name ?: 'RS Jejaring / Belum Ditentukan');
            $iKey = (string) ($row->primary_institution_id ?: $iName);
            if (!isset($instSummaryMap[$iKey])) {
                $instSummaryMap[$iKey] = [
                    'id' => (string) ($row->primary_institution_id ?: ''),
                    'name' => $iName,
                    'total' => 0,
                    'complete' => 0,
                ];
            }
            $instSummaryMap[$iKey]['total']++;
            if ($row->status === 'COMPLETE') {
                $instSummaryMap[$iKey]['complete']++;
            }

            $pendObj = $pendingEntryMap->get($row->id);
            $pendingItems = (int) ($pendObj->pending_items ?? 0);
            $pendingSkp = round((float) ($pendObj->pending_skp ?? 0), 1);

            if ($row->status === 'COMPLETE') {
                $completeDoctorsList[] = [
                    'id' => (string) $row->id,
                    'name' => (string) $row->full_name,
                    'branch' => $bKey,
                    'province' => (string) ($row->province_name ?: '-'),
                    'pemb' => $achPemb,
                    'pel' => $achPel,
                    'peng' => $achPeng,
                    'total' => $achTot,
                    'cycleYear' => $cycleYear,
                ];
            } else {
                $shortages = [];
                if ($achPel < $docTgtPel) {
                    $incompleteTriage['deficitPelayanan']++;
                    $shortages[] = 'Pelayanan -' . round($docTgtPel - $achPel, 1);
                }
                if ($achPemb < $docTgtPemb) {
                    $incompleteTriage['deficitPembelajaran']++;
                    $shortages[] = 'Pembelajaran -' . round($docTgtPemb - $achPemb, 1);
                }
                if ($achPeng < $docTgtPeng) {
                    $incompleteTriage['deficitPengabdian']++;
                    $shortages[] = 'Pengabdian -' . round($docTgtPeng - $achPeng, 1);
                }
                if ($pendingItems > 0) {
                    $incompleteTriage['waitingVerification']++;
                }
                if ($cycleYear >= 4) {
                    $incompleteTriage['criticalYear45']++;
                }

                $incompleteDoctorsList[] = [
                    'id' => (string) $row->id,
                    'name' => (string) $row->full_name,
                    'branch' => $bKey,
                    'province' => (string) ($row->province_name ?: '-'),
                    'total' => $achTot,
                    'targetTotal' => $docTgtTot,
                    'pct' => $pct,
                    'cycleYear' => $cycleYear,
                    'pendingItems' => $pendingItems,
                    'pendingSkp' => $pendingSkp,
                    'shortages' => $shortages,
                ];
            }
        }

        $topBranchesPreview = array_values($branchSummaryMap);
        usort($topBranchesPreview, fn($a, $b) => $b['total'] <=> $a['total'] ?: strcmp($a['name'], $b['name']));

        $topInstitutionsPreview = array_values($instSummaryMap);
        usort($topInstitutionsPreview, fn($a, $b) => $b['total'] <=> $a['total']);
        if (!$resolvedBranchId) {
            $topInstitutionsPreview = array_slice($topInstitutionsPreview, 0, 8);
        }

        usort($completeDoctorsList, fn($a, $b) => $b['total'] <=> $a['total']);
        $completeDoctorsList = array_slice($completeDoctorsList, 0, 50);

        usort($incompleteDoctorsList, function ($a, $b) {
            // Prioritaskan yang siap verifikasi dulu, lalu Tahun 4-5 terendah capaiannya
            $pA = ($a['pendingItems'] > 0 ? 2 : 0) + ($a['cycleYear'] >= 4 ? 1 : 0);
            $pB = ($b['pendingItems'] > 0 ? 2 : 0) + ($b['cycleYear'] >= 4 ? 1 : 0);
            return $pB <=> $pA ?: $a['pct'] <=> $b['pct'];
        });
        $incompleteDoctorsList = array_slice($incompleteDoctorsList, 0, 50);

        $branchesCount = count($distinctBranches);
        $institutionsCount = count($distinctInstitutions);

        // Province Stats for Interactive Map & Ranking
        $provinceRows = DB::table('provinces')
            ->leftJoin('doctors', function ($join) use ($resolvedBranchId, $picUserId, $isIsolatedSentinel) {
                $join->on('provinces.id', '=', 'doctors.province_id')
                     ->whereNull('doctors.deleted_at');
                if ($isIsolatedSentinel) {
                    $join->whereRaw('1 = 0');
                }
                if ($resolvedBranchId) {
                    $join->where('doctors.branch_id', '=', $resolvedBranchId);
                }
                if ($picUserId) {
                    $join->where('doctors.assigned_pic_id', '=', $picUserId);
                }
            })
            ->select('provinces.id', 'provinces.name')
            ->selectRaw('COUNT(doctors.id) as doctors_count')
            ->selectRaw("SUM(CASE WHEN doctors.status = 'COMPLETE' THEN 1 ELSE 0 END) as complete_count")
            ->selectRaw("SUM(CASE WHEN doctors.status = 'INCOMPLETE' THEN 1 ELSE 0 END) as incomplete_count")
            ->groupBy('provinces.id', 'provinces.name')
            ->orderBy('provinces.name')
            ->get();

        $registeredBranchProvinceIds = DB::table('pogi_branches')
            ->whereNotNull('province_id')
            ->pluck('province_id')
            ->map(fn ($id) => (string) $id)
            ->flip()
            ->all();

        $provincesData = [];
        foreach ($provinceRows as $row) {
            $docs = (int) $row->doctors_count;
            $comp = (int) ($row->complete_count ?? 0);
            $incomp = (int) ($row->incomplete_count ?? 0);
            $rate = $docs > 0 ? round(($comp / $docs) * 100, 1) : 0.0;

            $provincesData[] = [
                'id' => (string) $row->id,
                'name' => (string) $row->name,
                'hasBranch' => isset($registeredBranchProvinceIds[(string) $row->id]),
                'doctors' => $docs,
                'complete' => $comp,
                'incomplete' => $incomp,
                'completionRate' => $rate,
            ];
        }

        // Lowest & Highest Provinces (filter provinces with doctors > 0)
        $withDoctors = array_filter($provincesData, fn($p) => $p['doctors'] > 0);

        usort($withDoctors, fn($a, $b) => $a['completionRate'] <=> $b['completionRate'] ?: $b['doctors'] <=> $a['doctors']);
        $lowestProvinces = array_slice(array_map(fn($p) => [
            'name' => $p['name'],
            'total' => $p['doctors'],
            'complete' => $p['complete'],
            'pct' => (int) round($p['completionRate']),
        ], $withDoctors), 0, 5);

        usort($withDoctors, fn($a, $b) => $b['completionRate'] <=> $a['completionRate'] ?: $b['doctors'] <=> $a['doctors']);
        $highestProvinces = array_slice(array_map(fn($p) => [
            'name' => $p['name'],
            'total' => $p['doctors'],
            'complete' => $p['complete'],
            'pct' => (int) round($p['completionRate']),
        ], $withDoctors), 0, 5);

        // Provinsi dengan kepatuhan SKP tertinggi (wajib memiliki minimal 1 dokter & 1 instansi/RS)
        $instCountByProv = DB::table('institutions')
            ->selectRaw('province_id, COUNT(*) as cnt')
            ->groupBy('province_id')
            ->pluck('cnt', 'province_id');

        $byCompliance = array_values(array_filter(
            $provincesData,
            static fn(array $p): bool => ($p['doctors'] ?? 0) > 0 && (int) ($instCountByProv[$p['id']] ?? 0) > 0
        ));
        usort($byCompliance, static function (array $a, array $b): int {
            $rateCmp = $b['completionRate'] <=> $a['completionRate'];
            if ($rateCmp !== 0) {
                return $rateCmp;
            }
            $docCmp = $b['doctors'] <=> $a['doctors'];
            if ($docCmp !== 0) {
                return $docCmp;
            }
            return strcasecmp((string) $a['name'], (string) $b['name']);
        });
        $topProvinces = array_slice(array_map(fn($p) => [
            'name' => $p['name'],
            'doctors' => $p['doctors'],
            'completionRate' => $p['completionRate'],
        ], $byCompliance), 0, 8);

        // Scope options for branch selector
        $scopeOptions = ($resolvedBranchId || $picUserId || $isIsolatedSentinel)
            ? []
            : [['id' => 'all', 'name' => 'Semua Wilayah Nasional (35 Cabang)', 'count' => $totalDoctors]];
        $branches = PogiBranch::withCount([
            'doctors' => function ($q) use ($picUserId) {
                $q->whereNull('deleted_at')
                    ->when($picUserId, fn ($sub) => $sub->where('assigned_pic_id', $picUserId));
            },
        ])
            ->when($isIsolatedSentinel, fn ($q) => $q->whereRaw('1 = 0'))
            ->when($resolvedBranchId, fn ($q) => $q->where('id', $resolvedBranchId))
            ->orderBy('branch_name')
            ->get();
        $branchPreviewById = [];
        foreach ($topBranchesPreview as $idx => $bp) {
            if (!empty($bp['id'])) {
                $branchPreviewById[$bp['id']] = $idx;
            }
        }
        foreach ($branches as $branch) {
            $bId = (string) $branch->id;
            $scopeOptions[] = [
                'id' => $bId,
                'name' => $branch->branch_name,
                'count' => $branch->doctors_count,
            ];
            if (isset($branchPreviewById[$bId])) {
                $idx = $branchPreviewById[$bId];
                $topBranchesPreview[$idx]['code'] = (string) ($branch->branch_code ?? '');
                $topBranchesPreview[$idx]['chairName'] = (string) ($branch->chair_name ?? '');
                $topBranchesPreview[$idx]['latitude'] = isset($branch->latitude) ? (float) $branch->latitude : null;
                $topBranchesPreview[$idx]['longitude'] = isset($branch->longitude) ? (float) $branch->longitude : null;
            } elseif (!$resolvedBranchId && !$picUserId) {
                $topBranchesPreview[] = [
                    'id' => $bId,
                    'code' => (string) ($branch->branch_code ?? ''),
                    'name' => (string) $branch->branch_name,
                    'chairName' => (string) ($branch->chair_name ?? ''),
                    'latitude' => isset($branch->latitude) ? (float) $branch->latitude : null,
                    'longitude' => isset($branch->longitude) ? (float) $branch->longitude : null,
                    'total' => 0,
                    'complete' => 0,
                ];
            }
        }
        usort($topBranchesPreview, fn($a, $b) => $b['total'] <=> $a['total'] ?: strcmp($a['name'], $b['name']));

        $activeScope = $targetBranch ? $targetBranch->id : ($branchId ?: 'all');
        $activeScopeLabel = $targetBranch ? $targetBranch->branch_name : ($picUserId ? 'Dokter Binaan PIC Saya' : 'Semua Wilayah Nasional (35 Cabang)');
        $recentActivities = $isIsolatedSentinel
            ? []
            : $this->getRecentActivitiesFromDatabase($resolvedBranchId, $picUserId);

        return new DashboardSummaryDto(
            totalDoctors: $totalDoctors,
            avgProgressPct: $avgProgressPct,
            completeCount: $completeCount,
            incompleteCount: $incompleteCount,
            pendingCount: $pendingCount,
            avgPelayananPct: $avgPelayananPct,
            avgPengabdianPct: $avgPengabdianPct,
            avgPembelajaranPct: $avgPembelajaranPct,
            avgAccumulationPct: $avgAccumulationPct,
            lowestProvinces: $lowestProvinces,
            highestProvinces: $highestProvinces,
            provincesData: $provincesData,
            topProvinces: $topProvinces,
            scopeOptions: $scopeOptions,
            recentActivities: $recentActivities,
            activeScope: $activeScope,
            activeScopeLabel: $activeScopeLabel,
            isFromLiveDatabase: true,
            targetPelayanan: $targetPelayanan,
            targetPengabdian: $targetPengabdian,
            targetPembelajaran: $targetPembelajaran,
            targetTotal: $targetTotal,
            targetFleksibilitas: $targetFleksibilitas,
            avgFleksibilitasPct: $avgFleksibilitasPct,
            avgTotalSkp: $avgTotalSkp,
            sumTotalSkp: $sumTotalSkp,
            avgPelayananSkp: $avgPelayananSkp,
            avgPengabdianSkp: $avgPengabdianSkp,
            avgPembelajaranSkp: $avgPembelajaranSkp,
            activeAccountsCount: $activeAccountsCount,
            inactiveAccountsCount: $inactiveAccountsCount,
            blockAccountsCount: $blockAccountsCount,
            branchesCount: $branchesCount,
            institutionsCount: $institutionsCount,
            cycleYearCounts: $cycleYearCounts,
            progressDistribution: $progressDistribution,
            topBranchesPreview: $topBranchesPreview,
            topInstitutionsPreview: $topInstitutionsPreview,
            incompleteTriage: $incompleteTriage,
            completeDoctorsList: $completeDoctorsList,
            incompleteDoctorsList: $incompleteDoctorsList,
            syncedAt: Carbon::now()->format('d M Y, H.i') . ' WIB',
        );
    }

    /**
     * Ambil aktivitas terbaru dari logbook SKP di basis data
     */
    private function getRecentActivitiesFromDatabase(?string $branchId, ?string $picUserId = null): array
    {
        try {
            $recentRows = DB::table('skp_entries')
                ->join('doctors', 'skp_entries.doctor_id', '=', 'doctors.id')
                ->leftJoin('users', 'skp_entries.verified_by_user_id', '=', 'users.id')
                ->whereNull('doctors.deleted_at')
                ->when($branchId, fn($q) => $q->where('doctors.branch_id', $branchId))
                ->when($picUserId, fn($q) => $q->where('doctors.assigned_pic_id', $picUserId))
                ->orderByDesc('skp_entries.created_at')
                ->limit(5)
                ->select([
                    'skp_entries.title',
                    'skp_entries.domain',
                    'skp_entries.credit_amount',
                    'skp_entries.status',
                    'skp_entries.created_at',
                    'doctors.full_name as doctor_name',
                    'users.full_name as verifier_name',
                ])
                ->get();

            if ($recentRows->isNotEmpty()) {
                return $recentRows->map(function ($row) {
                    $isVerified = $row->status === 'DONE';
                    $actor = $row->verifier_name ?: ($isVerified ? 'Verifikator POGI' : $row->doctor_name);
                    $action = $isVerified ? 'Verifikasi Kredit SKP' : 'Pengajuan Berkas SKP';
                    $category = $isVerified ? 'Verification' : 'Submission';

                    return [
                        'actor' => $actor,
                        'action' => $action,
                        'details' => "{$row->title} ({$row->credit_amount} SKP {$row->domain}) - {$row->doctor_name}",
                        'timestamp' => Carbon::parse($row->created_at)->diffForHumans(),
                        'category' => $category,
                    ];
                })->toArray();
            }
        } catch (\Throwable $e) {}

        return [];
    }
}
