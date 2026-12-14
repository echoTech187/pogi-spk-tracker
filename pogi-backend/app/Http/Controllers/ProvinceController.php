<?php

namespace App\Http\Controllers;

use App\Domain\Entities\SystemRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProvinceController extends Controller
{
    /**
     * Tampilkan data capaian kepatuhan 38 provinsi secara live dari basis data MySQL.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $scopeService = app(\App\Domain\Services\AccessScopeService::class);
        $scope = $scopeService->resolveScope($user);
        $picUserId = $scope === \App\Domain\Services\AccessScopeService::SCOPE_PIC ? $user?->id : null;
        $branchId = $scope === \App\Domain\Services\AccessScopeService::SCOPE_BRANCH ? ($user?->branch_id ?: '__unassigned_branch__') : null;
        $selfUserId = $scope === \App\Domain\Services\AccessScopeService::SCOPE_SELF ? $user?->id : null;

        $query = DB::table('provinces')
            ->leftJoin('doctors', function ($join) use ($picUserId, $branchId, $selfUserId, $user) {
                $join->on('provinces.id', '=', 'doctors.province_id')
                     ->whereNull('doctors.deleted_at');
                if ($picUserId) {
                    $join->where('doctors.assigned_pic_id', '=', $picUserId);
                }
                if ($branchId) {
                    $join->where('doctors.branch_id', '=', $branchId);
                }
                if ($selfUserId !== null || ($picUserId === null && $branchId === null && !$user)) {
                    if ($selfUserId && !empty($user?->email)) {
                        $emailLower = strtolower(trim((string) $user->email));
                        $join->where(function ($sub) use ($selfUserId, $emailLower) {
                            $sub->where('doctors.user_id', '=', $selfUserId)
                                ->orWhere(function ($legacy) use ($emailLower) {
                                    $legacy->whereNull('doctors.user_id')
                                        ->whereRaw('LOWER(doctors.email) = ?', [$emailLower]);
                                });
                        });
                    } else {
                        $join->where('doctors.user_id', '=', $selfUserId ?: '__none__');
                    }
                }
            })
            ->select('provinces.id', 'provinces.name', 'provinces.region_island')
            ->selectRaw('COUNT(doctors.id) as doctors_count')
            ->selectRaw("SUM(CASE WHEN doctors.status = 'COMPLETE' THEN 1 ELSE 0 END) as complete_count")
            ->selectRaw("SUM(CASE WHEN doctors.status = 'INCOMPLETE' THEN 1 ELSE 0 END) as incomplete_count")
            ->selectRaw("SUM(CASE WHEN doctors.status = 'PENDING_REVIEW' THEN 1 ELSE 0 END) as pending_count")
            ->groupBy('provinces.id', 'provinces.name', 'provinces.region_island');

        if ($picUserId || $branchId || $scope === \App\Domain\Services\AccessScopeService::SCOPE_SELF) {
            $query->havingRaw('COUNT(doctors.id) > 0');
        }

        $provinceRows = $query
            ->orderBy('provinces.name')
            ->get();

        $provincesData = [];
        $totalDoctorsAll = 0;
        $totalCompleteAll = 0;
        $totalIncompleteAll = 0;

        foreach ($provinceRows as $p) {
            $docs = (int) $p->doctors_count;
            $comp = (int) ($p->complete_count ?? 0);
            $incomp = (int) ($p->incomplete_count ?? 0);
            $rate = $docs > 0 ? round(($comp / $docs) * 100, 1) : 0.0;

            $totalDoctorsAll += $docs;
            $totalCompleteAll += $comp;
            $totalIncompleteAll += $incomp;

            $provincesData[] = [
                'id' => (string) $p->id,
                'name' => (string) $p->name,
                'region' => (string) ($p->region_island ?: 'Wilayah Nasional'),
                'doctors' => $docs,
                'complete' => $comp,
                'incomplete' => $incomp,
                'pending' => (int) ($p->pending_count ?? 0),
                'completionRate' => $rate,
            ];
        }

        // Urutkan provinsi berdasarkan completion rate tertinggi untuk peringkat
        $rankedProvinces = $provincesData;
        usort($rankedProvinces, fn($a, $b) => $b['completionRate'] <=> $a['completionRate'] ?: $b['doctors'] <=> $a['doctors']);

        $topProvince = !empty($rankedProvinces) ? $rankedProvinces[0] : null;
        $lowestProvinces = array_values(array_filter($rankedProvinces, fn($p) => $p['doctors'] > 0));
        $lowestProvince = !empty($lowestProvinces) ? end($lowestProvinces) : null;

        $nationalSummary = [
            'total_provinces' => count($provincesData),
            'total_branches' => 0,
            'total_doctors' => $totalDoctorsAll,
            'total_complete' => $totalCompleteAll,
            'total_incomplete' => $totalIncompleteAll,
            'avg_compliance' => $totalDoctorsAll > 0 ? round(($totalCompleteAll / $totalDoctorsAll) * 100, 1) : 0,
            'top_province' => $topProvince ? $topProvince['name'] . ' (' . $topProvince['completionRate'] . '%)' : '-',
            'lowest_province' => $lowestProvince ? $lowestProvince['name'] . ' (' . $lowestProvince['completionRate'] . '%)' : '-',
        ];

        $buildBranchQuery = function (bool $includeChair) use ($picUserId, $branchId, $selfUserId, $user, $scope) {
            $q = DB::table('pogi_branches as b')
                ->leftJoin('provinces as prov', 'b.province_id', '=', 'prov.id')
                ->leftJoin('doctors', function ($join) use ($picUserId, $branchId, $selfUserId, $user) {
                    $join->on('b.id', '=', 'doctors.branch_id')
                         ->whereNull('doctors.deleted_at');
                    if ($picUserId) {
                        $join->where('doctors.assigned_pic_id', '=', $picUserId);
                    }
                    if ($branchId) {
                        $join->where('doctors.branch_id', '=', $branchId);
                    }
                    if ($selfUserId !== null || ($picUserId === null && $branchId === null && !$user)) {
                        if ($selfUserId && !empty($user?->email)) {
                            $emailLower = strtolower(trim((string) $user->email));
                            $join->where(function ($sub) use ($selfUserId, $emailLower) {
                                $sub->where('doctors.user_id', '=', $selfUserId)
                                    ->orWhere(function ($legacy) use ($emailLower) {
                                        $legacy->whereNull('doctors.user_id')
                                            ->whereRaw('LOWER(doctors.email) = ?', [$emailLower]);
                                    });
                            });
                        } else {
                            $join->where('doctors.user_id', '=', $selfUserId ?: '__none__');
                        }
                    }
                });

            $selectCols = [
                'b.id',
                'b.branch_code',
                'b.branch_name',
                'b.secretariat_address',
                'b.contact_email',
                'b.contact_phone',
                'prov.name as province_name',
            ];
            $groupCols = [
                'b.id',
                'b.branch_code',
                'b.branch_name',
                'b.secretariat_address',
                'b.contact_email',
                'b.contact_phone',
                'prov.name',
            ];
            if ($includeChair) {
                $selectCols[] = 'b.chair_name';
                $selectCols[] = 'b.chair_title';
                $groupCols[] = 'b.chair_name';
                $groupCols[] = 'b.chair_title';
            }

            $q->select($selectCols)
                ->selectRaw('COUNT(doctors.id) as doctors_count')
                ->selectRaw("SUM(CASE WHEN doctors.status = 'COMPLETE' THEN 1 ELSE 0 END) as complete_count")
                ->selectRaw("SUM(CASE WHEN doctors.status = 'INCOMPLETE' THEN 1 ELSE 0 END) as incomplete_count")
                ->selectRaw("SUM(CASE WHEN doctors.status = 'PENDING_REVIEW' THEN 1 ELSE 0 END) as pending_count")
                ->groupBy($groupCols);

            if ($picUserId || $branchId || $scope === \App\Domain\Services\AccessScopeService::SCOPE_SELF) {
                $q->havingRaw('COUNT(doctors.id) > 0');
            }

            return $q->orderBy('b.branch_name')->get();
        };

        try {
            $branchRows = $buildBranchQuery(true);
        } catch (\Throwable $e) {
            $branchRows = $buildBranchQuery(false);
        }

        $branchesData = $branchRows
            ->map(function ($b) {
                $docs = (int) $b->doctors_count;
                $comp = (int) ($b->complete_count ?? 0);
                $incomp = (int) ($b->incomplete_count ?? 0);
                return [
                    'id' => (string) $b->id,
                    'code' => (string) $b->branch_code,
                    'name' => (string) $b->branch_name,
                    'provinceName' => (string) ($b->province_name ?: $b->branch_name),
                    'chairName' => (string) (($b->chair_name ?? null) ?: '-'),
                    'chairTitle' => (string) (($b->chair_title ?? null) ?: 'Ketua Cabang'),
                    'address' => (string) ($b->secretariat_address ?: '-'),
                    'email' => (string) ($b->contact_email ?: '-'),
                    'phone' => (string) ($b->contact_phone ?: '-'),
                    'doctors' => $docs,
                    'complete' => $comp,
                    'incomplete' => $incomp,
                    'pending' => (int) ($b->pending_count ?? 0),
                    'completionRate' => $docs > 0 ? round(($comp / $docs) * 100, 1) : 0.0,
                ];
            })
            ->values()
            ->all();

        $nationalSummary['total_branches'] = count($branchesData);

        return view('provinces', [
            'provinces' => $provincesData,
            'branches' => $branchesData,
            'rankedProvinces' => $rankedProvinces,
            'nationalSummary' => $nationalSummary,
        ]);
    }
}
