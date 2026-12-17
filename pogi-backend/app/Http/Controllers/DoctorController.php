<?php

namespace App\Http\Controllers;

use App\Domain\Entities\SystemRole;
use App\Domain\Services\SkpEvaluator;
use App\Infrastructure\Security\NikCipher;
use App\Models\SkpRegulationSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DoctorController extends Controller
{
    /**
     * Bangun query dasar daftar dokter terisolasi cabang/PIC + filter standar.
     */
    private function buildScopedDoctorsQuery(Request $request, ?string &$resolvedBranchId = null)
    {
        $user = $request->user();
        $branchId = null;

        // Isolasi otomatis sesuai RBAC scope_type (NATIONAL, BRANCH, PIC, SELF)
        $scopeService = app(\App\Domain\Services\AccessScopeService::class);
        $userScope = $scopeService->resolveScope($user);
        $picUserId = null;
        if ($userScope === \App\Domain\Services\AccessScopeService::SCOPE_BRANCH) {
            $branchId = $user?->branch_id ?: '__unassigned_branch__';
        } elseif ($userScope === \App\Domain\Services\AccessScopeService::SCOPE_PIC) {
            $picUserId = $user?->id ?: '__unassigned_pic__';
        } elseif ($userScope === \App\Domain\Services\AccessScopeService::SCOPE_SELF) {
            $branchId = '__self_isolated__';
        } elseif ($request->filled('branch') && strtolower(trim((string) $request->query('branch'))) !== 'all') {
            $branchId = trim((string) $request->query('branch'));
        } elseif ($request->filled('scope') && strtolower(trim((string) $request->query('scope'))) !== 'all') {
            $branchId = trim((string) $request->query('scope'));
        }

        // Resolve branch ID if provided as code or alias
        if ($branchId && strtolower($branchId) !== 'all' && $branchId !== '__unassigned_branch__') {
            $escapedBranch = $this->escapeLike($branchId);
            $matchedBranch = DB::table('pogi_branches')
                ->where('id', $branchId)
                ->orWhere('branch_code', $branchId)
                ->orWhere('branch_name', 'like', "%{$escapedBranch}%")
                ->first();
            if ($matchedBranch) {
                $branchId = $matchedBranch->id;
            }
        }
        $resolvedBranchId = $branchId;

        // Query dokter dengan relasi lengkap dan subquery pending credits
        $query = DB::table('doctors')
            ->leftJoin('pogi_branches', 'doctors.branch_id', '=', 'pogi_branches.id')
            ->leftJoin('provinces', 'doctors.province_id', '=', 'provinces.id')
            ->leftJoin('institutions', 'doctors.primary_institution_id', '=', 'institutions.id')
            ->leftJoin('users as pic', 'doctors.assigned_pic_id', '=', 'pic.id')
            ->leftJoin('doctor_skp_periods as period', function ($join) {
                $join->on('doctors.id', '=', 'period.doctor_id')
                     ->where('period.is_active', '=', true);
            })
            ->select(
                'doctors.id',
                'doctors.npa_pogi',
                'doctors.full_name',
                'doctors.specialization_title',
                'doctors.nik_hash',
                'doctors.str_number',
                'doctors.sip_number',
                'doctors.sip_expiry_date',
                'doctors.email',
                'doctors.whatsapp_number',
                'doctors.status',
                'doctors.dashboard_updated_at',
                'doctors.kemenkes_updated_at',
                'pogi_branches.id as branch_id',
                'pogi_branches.branch_name',
                'provinces.id as province_id',
                'provinces.name as province_name',
                'institutions.id as institution_id',
                'institutions.name as institution_name',
                'pic.id as assigned_pic_id',
                'pic.full_name as assigned_pic_name',
                'period.start_date',
                'period.end_date',
                'period.cycle_number',
                'period.target_total_credits',
                'period.achieved_total_credits',
                'period.achieved_pelayanan_credits',
                'period.achieved_pengabdian_credits',
                'period.achieved_pembelajaran_credits',
                'period.target_pelayanan_credits',
                'period.target_pengabdian_credits',
                'period.target_pembelajaran_credits',
                'period.target_flexibility_credits'
            )
            ->selectSub(function ($q) {
                $q->from('skp_entries')
                    ->whereColumn('skp_entries.doctor_id', 'doctors.id')
                    ->whereIn('skp_entries.status', ['PENDING', 'SUBMITTED'])
                    ->where(function ($pSub) {
                        $pSub->whereNull('period.id')
                            ->orWhereColumn('skp_entries.period_id', 'period.id')
                            ->orWhere(function ($c1) {
                                $c1->whereNull('skp_entries.period_id')
                                    ->where('period.cycle_number', 1);
                            });
                    })
                    ->whereExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('doctor_documents')
                            ->whereColumn('doctor_documents.skp_entry_id', 'skp_entries.id')
                            ->whereNull('doctor_documents.deleted_at');
                    })
                    ->selectRaw('COALESCE(SUM(credit_amount), 0)');
            }, 'pending_credits')
            ->whereNull('doctors.deleted_at')
            ->when($branchId, fn($q) => $q->where('doctors.branch_id', $branchId))
            ->when($picUserId, fn($q) => $q->where('doctors.assigned_pic_id', $picUserId));

        if ($request->filled('status') && strtoupper((string) $request->query('status')) !== 'ALL') {
            $reqStatus = strtoupper((string) $request->query('status'));
            if ($reqStatus === 'PENDING_REVIEW') {
                $query->whereExists(function ($sub) {
                    $sub->select(DB::raw(1))
                        ->from('skp_entries as pe')
                        ->whereColumn('pe.doctor_id', 'doctors.id')
                        ->whereIn('pe.status', ['PENDING', 'SUBMITTED'])
                        ->whereExists(function ($dsub) {
                            $dsub->select(DB::raw(1))
                                ->from('doctor_documents as pdd')
                                ->whereColumn('pdd.skp_entry_id', 'pe.id')
                                ->whereNull('pdd.deleted_at');
                        });
                });
            } else {
                $query->where('doctors.status', $reqStatus);
            }
        }
        if ($request->filled('pic') && strtoupper((string) $request->query('pic')) !== 'ALL') {
            $picFilter = (string) $request->query('pic');
            if (strtoupper($picFilter) === 'UNASSIGNED') {
                $query->whereNull('doctors.assigned_pic_id');
            } else {
                $query->where('doctors.assigned_pic_id', $picFilter);
            }
        }
        if ($request->filled('province') && strtoupper((string) $request->query('province')) !== 'ALL') {
            $provRaw = trim((string) $request->query('province'));
            $prov = $this->escapeLike($provRaw);
            $query->where(function ($sub) use ($provRaw, $prov) {
                $sub->where('provinces.id', $provRaw)
                    ->orWhere('pogi_branches.id', $provRaw)
                    ->orWhere('provinces.name', 'like', "%{$prov}%")
                    ->orWhere('pogi_branches.branch_name', 'like', "%{$prov}%");
            });
        }
        if ($request->filled('institution') && strtoupper((string) $request->query('institution')) !== 'ALL') {
            $instRaw = trim((string) $request->query('institution'));
            $inst = $this->escapeLike($instRaw);
            $query->where(function ($sub) use ($instRaw, $inst) {
                $sub->where('institutions.id', $instRaw)
                    ->orWhere('institutions.name', 'like', "%{$inst}%");
            });
        }
        if ($request->filled('q')) {
            $term = $this->escapeLike(trim((string) $request->query('q')));
            $query->where(function ($sub) use ($term) {
                $sub->where('doctors.full_name', 'like', "%{$term}%")
                    ->orWhere('doctors.npa_pogi', 'like', "%{$term}%")
                    ->orWhere('doctors.str_number', 'like', "%{$term}%")
                    ->orWhere('doctors.sip_number', 'like', "%{$term}%")
                    ->orWhere('pogi_branches.branch_name', 'like', "%{$term}%")
                    ->orWhere('institutions.name', 'like', "%{$term}%");
            });
        }

        return $query;
    }

    /**
     * Format satu baris query dokter ke struktur payload frontend.
     */
    private function formatDoctorRow(object $d, SkpRegulationSetting $regulationSettings, Carbon $now): array
    {
        $target = (float) ($d->target_total_credits ?: $regulationSettings->target_total_credits);
        $achieved = (float) ($d->achieved_total_credits ?: 0.0);
        $pct = $target > 0 ? round(($achieved / $target) * 100, 1) : 0.0;

        $cycleYears = max(1, (int) ($regulationSettings->cycle_years ?? 5));
        $cycleMonths = $cycleYears * 12;

        $hasPeriod = !empty($d->start_date) && !empty($d->end_date);
        $startDate = $hasPeriod ? Carbon::parse($d->start_date) : null;
        $endDate = $hasPeriod ? Carbon::parse($d->end_date) : null;
        if ($hasPeriod) {
            $elapsedMonths = (int) round(min($cycleMonths, max(0, $startDate->diffInMonths($now))));
            $currentYear = min($cycleYears, max(1, (int) floor($elapsedMonths / 12) + 1));
            $currentYearEndDate = $startDate->copy()->addYears($currentYear);
            if ($currentYearEndDate->gt($endDate)) {
                $currentYearEndDate = $endDate->copy();
            }
            $rawRemainingMonths = max(0, $now->diffInMonths($currentYearEndDate));
            $remainingMonths = (int) ceil($rawRemainingMonths);
            $remainingMonthsLabel = $rawRemainingMonths <= 0
                ? '0 Bulan'
                : ((abs($rawRemainingMonths - round($rawRemainingMonths)) < 0.001)
                    ? ((int) round($rawRemainingMonths)) . ' Bulan'
                    : '< ' . ((int) ceil($rawRemainingMonths)) . ' Bulan');
            $yearPeriodLabel = $startDate->format('Y') . '–' . $endDate->format('Y');
        } else {
            $currentYear = null;
            $remainingMonths = 0;
            $remainingMonthsLabel = '-';
            $yearPeriodLabel = '-';
        }

        $words = explode(' ', preg_replace('/^(dr\.|drg\.|Prof\.|Sp\.OG|\,)/i', '', $d->full_name));
        $initials = '';
        foreach ($words as $w) {
            $trimmed = trim($w);
            if ($trimmed !== '') {
                $initials .= strtoupper($trimmed[0]);
                if (strlen($initials) >= 2) break;
            }
        }
        if ($initials === '') $initials = 'DR';

        $targetPel = (float) ($d->target_pelayanan_credits ?: $regulationSettings->target_pelayanan_credits);
        $targetPeng = (float) ($d->target_pengabdian_credits ?: $regulationSettings->target_pengabdian_credits);
        $targetPemb = (float) ($d->target_pembelajaran_credits ?: $regulationSettings->target_pembelajaran_credits);

        $achPel = (float) ($d->achieved_pelayanan_credits ?: 0);
        $achPeng = (float) ($d->achieved_pengabdian_credits ?: 0);
        $achPemb = (float) ($d->achieved_pembelajaran_credits ?: 0);
        $pendingCredits = (float) ($d->pending_credits ?? 0);

        $isDocComplete = SkpEvaluator::isCompositionComplete($achPel, $achPemb, $achPeng, $pendingCredits, $regulationSettings);
        $cleanStatus = $isDocComplete ? 'Complete' : 'Incomplete';

        $sipExpiryStr = $d->sip_expiry_date ? Carbon::parse($d->sip_expiry_date)->toDateString() : null;
        $todayStr = $now->toDateString();
        $threshold6m = $now->copy()->addMonths(6)->toDateString();
        if (!$sipExpiryStr || $sipExpiryStr < $todayStr) {
            $sipStatus = 'EXPIRED';
        } elseif ($sipExpiryStr <= $threshold6m) {
            $sipStatus = 'AKAN_HABIS';
        } else {
            $sipStatus = 'AKTIF';
        }

        $sipDaysLeft = $sipExpiryStr
            ? (int) $now->copy()->startOfDay()->diffInDays(Carbon::parse($sipExpiryStr)->startOfDay(), false)
            : null;

        return [
            'id' => (string) $d->id,
            'pogiId' => $d->npa_pogi ? (str_starts_with($d->npa_pogi, '#') ? $d->npa_pogi : "#{$d->npa_pogi}") : '-',
            'name' => $d->full_name,
            'specialization' => $d->specialization_title ?: 'Spesialis Obstetri & Ginekologi',
            'initials' => $initials,
            'nik' => '-',
            'strNumber' => $d->str_number ?: '-',
            'sipNumber' => $d->sip_number ?: '-',
            'sipExpiry' => $d->sip_expiry_date ? Carbon::parse($d->sip_expiry_date)->format('d M Y') : '-',
            'rawSipExpiry' => $d->sip_expiry_date,
            'sipStatus' => $sipStatus,
            'sipDaysLeft' => $sipDaysLeft,
            'email' => $d->email ?: '-',
            'phone' => $d->whatsapp_number ?: '-',
            'hospital' => $d->institution_name ?: '-',
            'institution' => $d->institution_name ?: '-',
            'institutionId' => $d->institution_id,
            'branch' => $d->branch_name ?: '-',
            'branchId' => $d->branch_id,
            'province' => $d->province_name ?: '-',
            'provinceId' => $d->province_id,
            'assignedTo' => $d->assigned_pic_name ?: 'Belum Ditentukan',
            'assignedPicId' => $d->assigned_pic_id,
            'status' => $cleanStatus,
            'rawStatus' => $d->status ?: 'INCOMPLETE',
            'startDate' => $startDate ? $startDate->format('d M Y') : '-',
            'endDate' => $endDate ? $endDate->format('d M Y') : '-',
            'currentYear' => $currentYear,
            'currentYearLabel' => $currentYear ? "Tahun ke-{$currentYear}" : '-',
            'remainingMonths' => $remainingMonths,
            'remainingMonthsLabel' => $remainingMonthsLabel,
            'cyclePeriodLabel' => $yearPeriodLabel,
            'achievedCredits' => $achieved,
            'targetCredits' => $target,
            'progressPct' => $pct,
            'q4Credits' => $achieved,
            'pendingCredits' => $pendingCredits,
            'pelayananCredits' => $achPel,
            'pengabdianCredits' => $achPeng,
            'pembelajaranCredits' => $achPemb,
            'targetPelayananCredits' => $targetPel,
            'targetPengabdianCredits' => $targetPeng,
            'targetPembelajaranCredits' => $targetPemb,
            'targetFlexibilityCredits' => 0.0,
            'lastActivity' => $d->kemenkes_updated_at ? Carbon::parse($d->kemenkes_updated_at)->format('d M Y, H.i') : '-',
            'dashboardUpdatedAt' => $d->dashboard_updated_at ? Carbon::parse($d->dashboard_updated_at)->format('d M Y H:i') : '-',
            'kemenkesUpdatedAt' => $d->kemenkes_updated_at ? Carbon::parse($d->kemenkes_updated_at)->format('d M Y H:i') : '-',
        ];
    }

    /**
     * Server-side paginated endpoint direktori dokter untuk skalabilitas >5.000 anggota.
     */
    public function paginatedList(Request $request): JsonResponse
    {
        $now = Carbon::now();
        $regulationSettings = SkpRegulationSetting::getActiveSettings();
        $query = $this->buildScopedDoctorsQuery($request);

        $sipStatusFilter = strtoupper((string) $request->query('sip_status', 'ALL'));
        if ($sipStatusFilter === 'EXPIRED') {
            $query->where(function ($q) use ($now) {
                $q->whereNull('doctors.sip_expiry_date')
                    ->orWhere('doctors.sip_expiry_date', '<', $now->toDateString());
            });
        } elseif ($sipStatusFilter === 'AKAN_HABIS') {
            $query->whereNotNull('doctors.sip_expiry_date')
                ->where('doctors.sip_expiry_date', '>=', $now->toDateString())
                ->where('doctors.sip_expiry_date', '<=', $now->copy()->addMonths(6)->toDateString());
        } elseif ($sipStatusFilter === 'AKTIF') {
            $query->whereNotNull('doctors.sip_expiry_date')
                ->where('doctors.sip_expiry_date', '>', $now->copy()->addMonths(6)->toDateString());
        }

        $pipeline = strtolower(trim((string) $request->query('pipeline', 'all')));
        if ($pipeline === 'complete') {
            $query->where('doctors.status', 'COMPLETE');
        } elseif ($pipeline === 'incomplete') {
            $query->where('doctors.status', '!=', 'COMPLETE');
        } elseif ($pipeline === 'pending') {
            $query->whereExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('skp_entries as pe')
                    ->whereColumn('pe.doctor_id', 'doctors.id')
                    ->whereIn('pe.status', ['PENDING', 'SUBMITTED'])
                    ->whereExists(function ($dsub) {
                        $dsub->select(DB::raw(1))
                            ->from('doctor_documents as pdd')
                            ->whereColumn('pdd.skp_entry_id', 'pe.id')
                            ->whereNull('pdd.deleted_at');
                    });
            });
        }

        $preset = strtolower(trim((string) $request->query('preset', '')));
        if ($preset === 'urgent') {
            $cycleYears = max(1, (int) ($regulationSettings->cycle_years ?? 5));
            $year4CutoffDate = $now->copy()->subYears(max(1, $cycleYears - 2))->toDateString();
            $defaultTargetTotal = (float) ($regulationSettings->target_total_credits ?: 160.0);
            $query->where('doctors.status', '!=', 'COMPLETE')
                ->where(function ($sub) use ($year4CutoffDate, $defaultTargetTotal) {
                    $sub->where('period.start_date', '<=', $year4CutoffDate)
                        ->orWhereRaw('COALESCE(period.achieved_total_credits, 0) < (COALESCE(period.target_total_credits, ?) * 0.60)', [$defaultTargetTotal]);
                });
        } elseif ($preset === 'sip_critical') {
            $query->where(function ($q) use ($now) {
                $q->whereNull('doctors.sip_expiry_date')
                    ->orWhere('doctors.sip_expiry_date', '<=', $now->copy()->addMonths(6)->toDateString());
            });
        }

        $perPage = min(100, max(5, (int) $request->query('per_page', 25)));
        $paginator = $query->orderBy('doctors.full_name')->paginate($perPage);

        $items = collect($paginator->items())
            ->map(fn ($d) => $this->formatDoctorRow($d, $regulationSettings, $now))
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'data' => $items,
            'meta' => [
                'total' => $paginator->total(),
                'page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    /**
     * Tampilkan halaman direktori dokter dengan data live dari basis data MySQL.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $authScope = app(\App\Domain\Services\AccessScopeService::class)->resolveScope($user);
        $branchId = null;
        $now = Carbon::now();
        $sixMonthsFromNowStr = $now->copy()->addMonths(6)->toDateString();
        $regulationSettings = SkpRegulationSetting::getActiveSettings();
        $ssrLimit = max(50, (int) config('app.ssr_doctor_limit', 500));

        // 1. Hitung metrik agregat di SQL langsung (tanpa menarik ribuan baris ke PHP)
        $scopedBase = $this->buildScopedDoctorsQuery($request, $branchId);
        $metricRow = (clone $scopedBase)
            ->reorder()
            ->select([])
            ->selectRaw("
                COUNT(*) as total_count,
                SUM(CASE WHEN doctors.status = 'COMPLETE' THEN 1 ELSE 0 END) as complete_count,
                SUM(CASE WHEN doctors.status = 'INCOMPLETE' THEN 1 ELSE 0 END) as incomplete_count,
                SUM(CASE WHEN doctors.sip_expiry_date IS NULL OR doctors.sip_expiry_date <= ? THEN 1 ELSE 0 END) as critical_count,
                SUM(CASE WHEN EXISTS (
                    SELECT 1 FROM skp_entries pe
                    INNER JOIN doctor_documents pdd ON pdd.skp_entry_id = pe.id AND pdd.deleted_at IS NULL
                    WHERE pe.doctor_id = doctors.id AND pe.status IN ('PENDING', 'SUBMITTED')
                ) THEN 1 ELSE 0 END) as pending_review_count
            ", [$sixMonthsFromNowStr])
            ->first();

        $total = (int) ($metricRow->total_count ?? 0);
        $complete = (int) ($metricRow->complete_count ?? 0);
        $incomplete = (int) ($metricRow->incomplete_count ?? 0);
        $pendingReview = (int) ($metricRow->pending_review_count ?? 0);
        $critical = (int) ($metricRow->critical_count ?? 0);

        // 2. Tarik maksimal $ssrLimit baris untuk payload awal Blade & JS (skala 5.000+ dokter memakai /api/doctors)
        $rawDoctors = $this->buildScopedDoctorsQuery($request, $branchId)
            ->orderBy('doctors.full_name')
            ->limit($ssrLimit)
            ->get();

        $formattedDoctors = $rawDoctors
            ->map(fn ($d) => $this->formatDoctorRow($d, $regulationSettings, $now))
            ->values()
            ->all();

        // Ambil data referensi filter
        $branches = DB::table('pogi_branches')->orderBy('branch_name')->get();
        $provinces = DB::table('provinces')->orderBy('name')->get();
        $institutions = DB::table('institutions')
            ->leftJoin('provinces', 'institutions.province_id', '=', 'provinces.id')
            ->select('institutions.*', 'provinces.name as province')
            ->orderBy('institutions.name')
            ->get();
        $adminPogiList = DB::table('users')
            ->where('role', 'ADMIN_POGI')
            ->whereNull('deleted_at')
            ->where('is_active', true)
            ->where('account_status', 'ACTIVE')
            ->when($authScope === \App\Domain\Services\AccessScopeService::SCOPE_BRANCH && !empty($user?->branch_id), fn ($q) => $q->where('branch_id', $user->branch_id))
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'email', 'branch_id']);

        $metrics = [
            'total' => $total,
            'complete' => $complete,
            'incomplete' => $incomplete,
            'pending_review' => $pendingReview,
            'critical' => $critical,
            'compliance_rate' => $total > 0 ? round(($complete / $total) * 100, 1) : 0,
        ];

        $myWorkStats = [
            'actions_today' => $user ? (int) DB::table('verifier_performance_logs')
                ->where('verifier_user_id', $user->id)
                ->where('created_at', '>=', $now->copy()->startOfDay())
                ->count() : 0,
            'actions_this_month' => $user ? (int) DB::table('verifier_performance_logs')
                ->where('verifier_user_id', $user->id)
                ->where('created_at', '>=', $now->copy()->startOfMonth())
                ->count() : 0,
        ];

        return view('doctors', [
            'doctors' => $formattedDoctors,
            'serverPagination' => [
                'enabled' => $total > $ssrLimit,
                'total' => $total,
                'loaded' => count($formattedDoctors),
                'per_page' => 50,
                'api_url' => route('api.doctors.index'),
            ],
            'metrics' => $metrics,
            'myWorkStats' => $myWorkStats,
            'branches' => $branches,
            'provinces' => $provinces,
            'institutions' => $institutions,
            'adminPogiList' => $adminPogiList,
            'selectedBranch' => $branchId,
            'regulationSettings' => $regulationSettings,
        ]);
    }

    /**
     * Tampilkan detail portofolio dokter secara live dari basis data MySQL.
     */
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $doctorId = $request->query('id');

        // Jika dokter yang login, arahkan HANYA ke data dirinya sendiri
        if ($user && $user->isDoctor()) {
            $selfDoc = DB::table('doctors')
                ->whereNull('deleted_at')
                ->where(function ($q) use ($user) {
                    $q->where('user_id', $user->id);
                    if (!empty($user->email)) {
                        $q->orWhere(function ($sub) use ($user) {
                            $sub->whereNull('user_id')
                                ->whereRaw('LOWER(email) = ?', [strtolower(trim((string) $user->email))]);
                        });
                    }
                })
                ->first();
            if (!$selfDoc) {
                abort(403, 'Akses ditolak: Profil dokter untuk akun Anda belum tertaut.');
            }
            $doctorId = $selfDoc->id;
        }

        // Ambil dokter berdasarkan ID atau fallback ke dokter pertama di database
        $doctorQuery = DB::table('doctors')
            ->leftJoin('pogi_branches', 'doctors.branch_id', '=', 'pogi_branches.id')
            ->leftJoin('provinces', 'doctors.province_id', '=', 'provinces.id')
            ->leftJoin('institutions', 'doctors.primary_institution_id', '=', 'institutions.id')
            ->leftJoin('users as pic', 'doctors.assigned_pic_id', '=', 'pic.id')
            ->select(
                'doctors.*',
                'pogi_branches.branch_name',
                'pogi_branches.branch_code',
                'provinces.name as province_name',
                'institutions.name as institution_name',
                'institutions.city as institution_city',
                'pic.full_name as assigned_pic_name',
                'pic.email as assigned_pic_email',
                'pic.phone_number as assigned_pic_phone'
            )
            ->whereNull('doctors.deleted_at');

        if ($doctorId) {
            $doctorQuery->where('doctors.id', $doctorId);
        }

        $doctorRow = $doctorQuery->first();
        if (!$doctorRow && !empty($doctorId)) {
            return redirect()->route('doctors.index')
                ->with('error', 'Data dokter tidak ditemukan atau telah dihapus.');
        }

        if (!$doctorRow) {
            // Ambil dokter pertama hanya jika ?id= kosong (sesuai filter peran)
            $fallbackQuery = DB::table('doctors')
                ->leftJoin('pogi_branches', 'doctors.branch_id', '=', 'pogi_branches.id')
                ->leftJoin('provinces', 'doctors.province_id', '=', 'provinces.id')
                ->leftJoin('institutions', 'doctors.primary_institution_id', '=', 'institutions.id')
                ->leftJoin('users as pic', 'doctors.assigned_pic_id', '=', 'pic.id')
                ->select(
                    'doctors.*',
                    'pogi_branches.branch_name',
                    'pogi_branches.branch_code',
                    'provinces.name as province_name',
                    'institutions.name as institution_name',
                    'institutions.city as institution_city',
                    'pic.full_name as assigned_pic_name',
                    'pic.email as assigned_pic_email',
                    'pic.phone_number as assigned_pic_phone'
                )
                ->whereNull('doctors.deleted_at');

            $scopeService = app(\App\Domain\Services\AccessScopeService::class);
            $scopeService->applyDoctorQueryScope($fallbackQuery, $user, 'doctors');

            $doctorRow = $fallbackQuery->first();
        }

        if (!$doctorRow) {
            return redirect()->route('doctors.index')
                ->with('info', 'Data dokter belum tersedia atau tidak ditemukan.');
        }

        // Isolasi multi-tenant ketat via AccessScopeService
        $scopeService = app(\App\Domain\Services\AccessScopeService::class);
        $showScope = $scopeService->resolveScope($user);
        $showRoleStr = $user?->role instanceof SystemRole ? $user->role->value : strtoupper((string) ($user?->role ?? ''));
        if (!$scopeService->canAccessDoctor($user, $doctorRow)) {
            abort(403, 'Akses ditolak: Anda hanya berwenang memantau dokter di cakupan wilayah atau binaan peran Anda.');
        }

        $snapshot = $this->buildDoctorPortfolioSnapshot($doctorRow);
        $period = $snapshot['period'];
        $documents = $snapshot['documents'];
        $formattedEntries = $snapshot['entries'];
        $detector = $snapshot['detector'];
        $regulationSettings = $snapshot['regulationSettings'];
        $milestoneTracker = $snapshot['milestoneTracker'];
        $kemenkesConsent = $snapshot['kemenkesConsent'];
        $hasActiveConsent = $snapshot['hasActiveConsent'];

        // Audit logs untuk dokter ini (hindari LIKE pada kolom JSON agar kompatibel PostgreSQL JSONB)
        $auditLogs = [];
        if ($doctorRow) {
            $docRelatedIds = collect([(string) $doctorRow->id])
                ->merge(collect($documents)->pluck('id')->map(fn($v) => (string) $v))
                ->merge(collect($formattedEntries)->pluck('id')->map(fn($v) => (string) $v))
                ->unique()
                ->values()
                ->all();

            $auditLogs = DB::table('audit_logs')
                ->leftJoin('users', 'audit_logs.user_id', '=', 'users.id')
                ->whereIn('audit_logs.entity_id', $docRelatedIds)
                ->select('audit_logs.*', 'users.full_name as actor_name', 'users.role as actor_role')
                ->orderBy('audit_logs.created_at', 'desc')
                ->limit(10)
                ->get();
        }

        $adminPogiList = DB::table('users')
            ->where('role', 'ADMIN_POGI')
            ->whereNull('deleted_at')
            ->where('is_active', true)
            ->where('account_status', 'ACTIVE')
            ->when($showScope === \App\Domain\Services\AccessScopeService::SCOPE_BRANCH && !empty($user?->branch_id), fn ($q) => $q->where('branch_id', $user->branch_id))
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'email', 'branch_id']);

        $hasEncryptedPass = !empty($doctorRow->plataran_sehat_pass_encrypted);
        $decryptedLmsPass = null;
        $canViewLmsPass = $doctorRow && $hasEncryptedPass && (
            $showRoleStr === 'SUPER_ADMIN'
            || ($showRoleStr === 'ADMIN_POGI' && $doctorRow->assigned_pic_id === $user?->id)
            || ($user && method_exists($user, 'isDoctor') && $user->isDoctor() && ($doctorRow->user_id === $user->id || strcasecmp((string) $doctorRow->email, (string) $user->email) === 0))
        );
        if ($canViewLmsPass) {
            try {
                $decryptedLmsPass = Crypt::decryptString($doctorRow->plataran_sehat_pass_encrypted);
            } catch (\Throwable) {
                $decryptedLmsPass = null;
            }
        }

        if ($doctorRow) {
            $doctorRow->has_plataran_sehat_password = $hasEncryptedPass;
            unset(
                $doctorRow->nik_encrypted,
                $doctorRow->nik_hash,
                $doctorRow->plataran_sehat_pass_encrypted
            );
        }

        return view('doctor-detail', [
            'doctor' => $doctorRow,
            'period' => $period,
            'documents' => $documents,
            'skpEntries' => $formattedEntries,
            'missingDocs' => $detector,
            'auditLogs' => $auditLogs,
            'adminPogiList' => $adminPogiList,
            'regulationSettings' => $regulationSettings,
            'milestoneTracker' => $milestoneTracker,
            'kemenkesConsent' => $kemenkesConsent,
            'hasActiveConsent' => $hasActiveConsent,
            'decryptedLmsPass' => $decryptedLmsPass,
        ]);
    }

    /**
     * Daftarkan Dokter Baru ke basis data MySQL (RFC 4122 UUID).
     */
    public function store(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user || !\App\Support\Rbac::can(['btn.doctors.add', 'btn.manage.create'], $user)) {
            return response()->json(['success' => false, 'status' => 'error', 'message' => 'Akses ditolak.'], 403);
        }

        $scopeService = app(\App\Domain\Services\AccessScopeService::class);
        $actorScope = $scopeService->resolveScope($user);
        if ($actorScope === \App\Domain\Services\AccessScopeService::SCOPE_SELF) {
            return response()->json(['success' => false, 'status' => 'error', 'message' => 'Akses ditolak: Peran Anda tidak berwenang mendaftarkan dokter baru.'], 403);
        }
        if ($actorScope === \App\Domain\Services\AccessScopeService::SCOPE_BRANCH && empty($user->branch_id)) {
            return response()->json(['success' => false, 'status' => 'error', 'message' => 'Akses ditolak: Akun cabang belum ditautkan ke cabang POGI.'], 403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'birth_place' => 'nullable|string|max:120',
            'birth_date' => 'nullable|date',
            'address' => 'nullable|string|max:500',
            'str' => 'required|string|max:100',
            'npa_pogi' => 'nullable|string|max:50',
            'nik' => 'nullable|string|max:64',
            'sip_number' => 'nullable|string|max:50',
            'sip_expiry_date' => 'nullable|string|max:50',
            'phone' => 'nullable|string|max:50',
            'province' => 'nullable|string|max:100',
            'branch_id' => 'nullable|string|max:100',
            'institution' => 'nullable|string|max:255',
            'assigned_to' => 'nullable|string|max:100',
            'assigned_pic_id' => 'nullable|string|max:100',
            'email' => 'nullable|email|max:150',
            'status' => 'nullable|string|max:50',
            'period_start' => 'nullable|string|max:50',
            'period_end' => 'nullable|string|max:50',
            'plataran_sehat_username' => 'nullable|string|max:150',
            'plataran_sehat_password' => 'nullable|string|max:255',
        ]);

        $now = Carbon::now();
        $doctorId = (string) Str::uuid();

        // Resolve branch / province (terisolasi ketat sesuai scope aktor)
        $provInput = trim((string) $request->input('province', ''));
        $province = $provInput !== ''
            ? DB::table('provinces')->where('id', $provInput)->orWhere('name', 'like', '%' . $provInput . '%')->first()
            : null;
        $branch = null;
        if ($actorScope === \App\Domain\Services\AccessScopeService::SCOPE_BRANCH) {
            if ($request->filled('branch_id') && (string) $request->input('branch_id') !== (string) $user->branch_id) {
                return response()->json(['success' => false, 'status' => 'error', 'message' => 'Akses ditolak: Anda hanya dapat menambahkan dokter pada cabang POGI Anda sendiri.'], 403);
            }
            $branch = DB::table('pogi_branches')->where('id', $user->branch_id)->first();
            if ($branch && !empty($branch->province_id)) {
                $province = DB::table('provinces')->where('id', $branch->province_id)->first() ?: $province;
            }
        } else {
            if ($request->filled('branch_id')) {
                $branch = DB::table('pogi_branches')->where('id', $request->input('branch_id'))->first();
            }
            if (!$branch && $province) {
                $branch = DB::table('pogi_branches')->where('province_id', $province->id)->first();
            }
            if (!$branch) {
                $branch = DB::table('pogi_branches')->first();
            }
        }

        // Resolve institution
        $institution = $request->filled('institution_id')
            ? DB::table('institutions')->where('id', $request->input('institution_id'))->first()
            : ($request->filled('institution')
                ? DB::table('institutions')->where('name', 'like', '%' . $request->input('institution') . '%')->first()
                : null);

        // Resolve PIC: hanya boleh ADMIN_POGI aktif (terkunci ke actor jika SCOPE_PIC, dan cabang jika SCOPE_BRANCH)
        $pic = null;
        if ($actorScope === \App\Domain\Services\AccessScopeService::SCOPE_PIC) {
            $pic = $user;
        } elseif ($request->filled('assigned_pic_id')) {
            $pic = DB::table('users')
                ->whereNull('deleted_at')
                ->where('role', 'ADMIN_POGI')
                ->where('is_active', true)
                ->where('account_status', 'ACTIVE')
                ->when($actorScope === \App\Domain\Services\AccessScopeService::SCOPE_BRANCH && $branch, fn ($q) => $q->where('branch_id', $branch->id))
                ->where('id', $request->input('assigned_pic_id'))
                ->first();
        } elseif ($request->filled('assigned_to')) {
            $pic = DB::table('users')
                ->whereNull('deleted_at')
                ->where('role', 'ADMIN_POGI')
                ->where('is_active', true)
                ->where('account_status', 'ACTIVE')
                ->when($actorScope === \App\Domain\Services\AccessScopeService::SCOPE_BRANCH && $branch, fn ($q) => $q->where('branch_id', $branch->id))
                ->where('full_name', 'like', '%' . addcslashes((string) $request->input('assigned_to'), '%_\\') . '%')
                ->first();
        }

        $npaPogi = $request->filled('npa_pogi') ? trim((string) $request->input('npa_pogi')) : null;
        $strClean = trim((string) $request->input('str'));
        $rawNikCheck = trim((string) ($request->input('nik') ?? ''));
        $dupCheck = DB::table('doctors')
            ->whereNull('deleted_at')
            ->where(function ($q) use ($strClean, $npaPogi, $rawNikCheck) {
                $q->where('str_number', $strClean);
                if (!empty($npaPogi)) {
                    $q->orWhere('npa_pogi', $npaPogi);
                }
                if ($rawNikCheck !== '') {
                    $q->orWhere('nik_hash', NikCipher::hash($rawNikCheck));
                }
            })
            ->exists();
        if ($dupCheck) {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'Data dokter duplikat: Nomor STR, NPA POGI, atau NIK sudah terdaftar.',
            ], 422);
        }
        $sipNumber = $request->filled('sip_number') ? trim((string) $request->input('sip_number')) : null;
        $sipExpiryDate = null;
        if ($request->filled('sip_expiry_date')) {
            try {
                $sipExpiryDate = Carbon::parse($request->input('sip_expiry_date'))->toDateString();
            } catch (\Throwable $e) {
                $sipExpiryDate = null;
            }
        }

        $rawNik = trim((string) ($request->input('nik') ?? ''));

        $phone = $request->filled('phone') ? trim((string) $request->input('phone')) : null;
        if ($phone !== null && $phone !== '') {
            if (str_starts_with($phone, '0')) {
                $phone = '+62' . substr($phone, 1);
            } elseif (!str_starts_with($phone, '+')) {
                $phone = '+62' . $phone;
            }
        } else {
            $phone = null;
        }

        $email = $request->filled('email') ? trim((string) $request->input('email')) : null;
        $lmsUser = $request->input('plataran_sehat_username') ?: $request->input('lms_username');
        $lmsPass = $request->input('plataran_sehat_password') ?: $request->input('lms_password');

        $birthPlace = $request->filled('birth_place') ? trim((string) $request->input('birth_place')) : null;
        $birthDate = null;
        if ($request->filled('birth_date')) {
            try {
                $birthDate = Carbon::parse($request->input('birth_date'))->toDateString();
            } catch (\Throwable $e) {
                $birthDate = null;
            }
        }
        $address = $request->filled('address') ? trim((string) $request->input('address')) : null;

        $specTitle = $request->filled('specialization_title') ? trim((string) $request->input('specialization_title')) : 'Sp.OG';
        $tierCode = strtoupper(trim((string) ($request->input('regulation_tier_code') ?: 'SP_OG')));

        $insertData = [
            'id' => $doctorId,
            'user_id' => null,
            'npa_pogi' => $npaPogi,
            'full_name' => $request->input('name'),
            'specialization_title' => $specTitle,
            'nik_encrypted' => $rawNik !== '' ? NikCipher::encrypt($rawNik) : null,
            'nik_hash' => $rawNik !== '' ? NikCipher::hash($rawNik) : null,
            'str_number' => $request->input('str'),
            'sip_number' => $sipNumber,
            'sip_expiry_date' => $sipExpiryDate,
            'email' => $email,
            'whatsapp_number' => $phone,
            'branch_id' => $branch?->id ?? ($actorScope === \App\Domain\Services\AccessScopeService::SCOPE_BRANCH ? $user->branch_id : $request->input('branch_id')),
            'province_id' => $province?->id ?? ($branch?->province_id ?? '31'),
            'primary_institution_id' => $institution?->id,
            'assigned_pic_id' => $pic?->id,
            'plataran_sehat_username' => $lmsUser ? trim($lmsUser) : null,
            'plataran_sehat_pass_encrypted' => $lmsPass ? Crypt::encryptString(trim($lmsPass)) : null,
            'status' => in_array(strtoupper((string) $request->input('status', '')), ['COMPLETE', 'INCOMPLETE', 'PENDING_REVIEW'], true)
                ? strtoupper((string) $request->input('status'))
                : 'INCOMPLETE',
            'birth_place' => $birthPlace,
            'birth_date' => $birthDate,
            'address' => $address,
            'dashboard_updated_at' => $now,
            'kemenkes_updated_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        if (Schema::hasColumn('doctors', 'is_active')) {
            if ($request->has('is_active')) {
                $insertData['is_active'] = $request->boolean('is_active');
            } else {
                $rawDocStatus = strtoupper(trim((string) $request->input('status', 'ACTIVE')));
                $insertData['is_active'] = !in_array($rawDocStatus, ['INACTIVE', 'NON-ACTIVE', 'NONAKTIF', '0', 'FALSE'], true);
            }
        }

        if (Schema::hasColumn('doctors', 'regulation_tier_code')) {
            $insertData['regulation_tier_code'] = $tierCode;
        }

        DB::table('doctors')->insert($insertData);

        $regSettings = SkpRegulationSetting::getActiveSettings($tierCode);
        $cycleYears = max(1, (int) ($regSettings->cycle_years ?? 5));

        // Parse period dates
        $periodStartVal = $request->input('period_start');
        $periodEndVal = $request->input('period_end');
        try {
            $startDate = $periodStartVal ? Carbon::parse($periodStartVal)->toDateString() : $now->copy()->startOfYear()->toDateString();
        } catch (\Throwable $e) {
            $startDate = $now->copy()->startOfYear()->toDateString();
        }
        try {
            $endDate = $periodEndVal ? Carbon::parse($periodEndVal)->toDateString() : Carbon::parse($startDate)->addYears($cycleYears)->toDateString();
        } catch (\Throwable $e) {
            $endDate = Carbon::parse($startDate)->addYears($cycleYears)->toDateString();
        }

        // Create initial SKP period
        DB::table('doctor_skp_periods')->insert([
            'id' => (string) Str::uuid(),
            'doctor_id' => $doctorId,
            'cycle_number' => 1,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'target_total_credits' => (float) $regSettings->target_total_credits,
            'target_pembelajaran_credits' => (float) $regSettings->target_pembelajaran_credits,
            'target_pelayanan_credits' => (float) $regSettings->target_pelayanan_credits,
            'target_pengabdian_credits' => (float) $regSettings->target_pengabdian_credits,
            'target_flexibility_credits' => (float) $regSettings->target_flexibility_credits,
            'achieved_pembelajaran_credits' => 0.0,
            'achieved_pelayanan_credits' => 0.0,
            'achieved_pengabdian_credits' => 0.0,
            'achieved_total_credits' => 0.0,
            'is_active' => true,
            'is_completed' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return response()->json([
            'success' => true,
            'status' => 'success',
            'message' => "Dokter {$request->input('name')} berhasil didaftarkan ke sistem & database!",
            'doctor' => [
                'id' => $doctorId,
                'name' => $request->input('name'),
                'pogiId' => $npaPogi ?: '-',
                'strNumber' => $request->input('str'),
                'hospital' => $institution?->name ?? '-',
                'province' => $province?->name ?? '-',
                'assignedTo' => $pic?->full_name ?? 'Belum Ditentukan',
                'status' => 'Incomplete',
            ],
        ]);
    }

    /**
     * Hitung ulang akumulasi SKP 3 ranah, pending credits, & status dokter dari skp_entries.
     */
    private function recalculateDoctorSkpState(string $id, Carbon $now): array
    {
        return app(\App\Domain\Services\DoctorPortfolioService::class)->recalculateSkpState($id, $now);
    }

    /**
     * Verifikasi dan setujui kredit SKP dokter secara live ke database.
     */
    public function verifyCredits(Request $request, string $id): JsonResponse
    {
        $user = Auth::user();
        $roleVal = $user?->role instanceof SystemRole ? $user->role->value : strtoupper((string) ($user?->role ?? ''));
        if (!$user || !\App\Support\Rbac::can(['btn.doctor_detail.verify_credits', 'btn.doctors.approve_pending'], $user)) {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'Akses ditolak: Peran Anda tidak memiliki izin untuk memverifikasi kredit SKP dokter pada Matriks RBAC.',
            ], 403);
        }

        $doctor = DB::table('doctors')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$doctor) {
            return response()->json(['success' => false, 'status' => 'error', 'message' => 'Dokter tidak ditemukan.'], 404);
        }
        if (!app(\App\Domain\Services\AccessScopeService::class)->canAccessDoctor($user, $doctor)) {
            return response()->json(['success' => false, 'status' => 'error', 'message' => 'Akses ditolak: Dokter berada di luar cakupan peran Anda.'], 403);
        }

        $now = Carbon::now();

        $outcome = DB::transaction(function () use ($id, $user, $doctor, $now, $request) {
            $activePeriod = DB::table('doctor_skp_periods')
                ->where('doctor_id', $id)
                ->where('is_active', true)
                ->first()
                ?? DB::table('doctor_skp_periods')->where('doctor_id', $id)->orderByDesc('cycle_number')->first();

            $submittedEntries = DB::table('skp_entries')
                ->where('doctor_id', $id)
                ->when($activePeriod, function ($q) use ($activePeriod) {
                    $q->where(function ($sub) use ($activePeriod) {
                        $sub->where('period_id', $activePeriod->id);
                        if ((int) ($activePeriod->cycle_number ?? 1) === 1) {
                            $sub->orWhereNull('period_id');
                        }
                    });
                })
                ->whereIn('status', ['SUBMITTED', 'PENDING'])
                ->whereExists(function ($q) use ($id) {
                    $q->select(DB::raw(1))
                        ->from('doctor_documents as dd')
                        ->where('dd.doctor_id', $id)
                        ->whereColumn('dd.skp_entry_id', 'skp_entries.id')
                        ->whereNull('dd.deleted_at');
                })
                ->select('id', 'created_at', 'updated_at')
                ->lockForUpdate()
                ->get();

            if ($submittedEntries->isEmpty()) {
                $hasUnattached = DB::table('skp_entries')
                    ->where('doctor_id', $id)
                    ->whereIn('status', ['SUBMITTED', 'PENDING'])
                    ->exists();

                return [
                    'ok' => false,
                    'status' => 422,
                    'message' => $hasUnattached
                        ? 'Pengajuan SKP belum memiliki berkas sertifikat bukti terlampir. Unggah & tautkan sertifikat Google Drive terlebih dahulu.'
                        : 'Tidak ada berkas berstatus Diajukan yang menunggu verifikasi.',
                ];
            }

            $entryIds = $submittedEntries->pluck('id')->all();
            $oldestSubmittedAt = $submittedEntries
                ->map(fn($e) => Carbon::parse($e->updated_at ?? $e->created_at ?? $now))
                ->sort()
                ->first();
            $turnaroundSeconds = max(1, (int) $oldestSubmittedAt->diffInSeconds($now));

            // 1. Update ONLY submitted/pending SKP entries to DONE (never auto-verify NOT_SUBMITTED drafts)
            DB::table('skp_entries')
                ->where('doctor_id', $id)
                ->whereIn('id', $entryIds)
                ->update([
                    'status' => 'DONE',
                    'verified_by_user_id' => $user->id,
                    'verified_at' => $now,
                    'updated_at' => $now,
                ]);

            // 2. Update only doctor_documents linked to those submitted SKP entries
            DB::table('doctor_documents')
                ->where('doctor_id', $id)
                ->whereIn('skp_entry_id', $entryIds)
                ->where('is_verified', false)
                ->update([
                    'is_verified' => true,
                    'verified_by_user_id' => $user->id,
                    'verified_at' => $now,
                ]);

            // 3. Recalculate SKP Period totals & update status + logs
            $recalc = $this->recalculateDoctorSkpState($id, $now);

            // 5. Log activity with real turnaround time
            DB::table('verifier_performance_logs')->insert([
                'id' => (string) Str::uuid(),
                'verifier_user_id' => $user->id,
                'doctor_id' => $id,
                'action_type' => 'DOCUMENT_VERIFIED',
                'turnaround_time_seconds' => $turnaroundSeconds,
                'created_at' => $now,
            ]);

            DB::table('audit_logs')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'action' => 'VERIFY_DOCTOR_CREDITS',
                'entity_name' => 'doctors',
                'entity_id' => $id,
                'old_values' => json_encode(['status' => $doctor->status]),
                'new_values' => json_encode([
                    'doctor_name' => $doctor->full_name,
                    'new_status' => $recalc['rawStatus'],
                    'total_credits' => $recalc['totalCredits'],
                    'pelayanan' => $recalc['pelayanan'],
                    'pengabdian' => $recalc['pengabdian'],
                    'pembelajaran' => $recalc['pembelajaran'],
                ]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => $now,
            ]);

            return ['ok' => true, 'recalc' => $recalc];
        });

        if (empty($outcome['ok'])) {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => $outcome['message'],
            ], $outcome['status'] ?? 422);
        }

        $recalc = $outcome['recalc'];

        return response()->json([
            'success' => true,
            'status' => 'success',
            'message' => "Kredit SKP dokter {$doctor->full_name} berhasil diverifikasi dan disinkronkan ke basis data!",
            'data' => $recalc,
        ]);
    }

    /**
     * Aturan validasi ketat untuk tautan Google Drive / Google Docs resmi (Anti-Phishing & Anti-Storage Bloat).
     */
    public function uploadDocument(Request $request, string $id): JsonResponse
    {
        return app(\App\Domain\Services\DoctorDocumentService::class)->uploadDocument($request, $id);
    }

    public function updateDocumentStatus(Request $request, string $id, string $docId): JsonResponse
    {
        return app(\App\Domain\Services\DoctorDocumentService::class)->updateDocumentStatus($request, $id, $docId);
    }

    private function resolveOperationalDoctorScope(string $id): array
    {
        return app(\App\Domain\Services\DoctorDocumentService::class)->resolveOperationalDoctorScope($id);
    }

    private function isSkpEntryVerifiedLocked(object $entry): bool
    {
        return app(\App\Domain\Services\DoctorDocumentService::class)->isSkpEntryVerifiedLocked($entry);
    }

    public function updateDocument(Request $request, string $id, string $docId): JsonResponse
    {
        return app(\App\Domain\Services\DoctorDocumentService::class)->updateDocument($request, $id, $docId);
    }

    public function deleteDocument(Request $request, string $id, string $docId): JsonResponse
    {
        return app(\App\Domain\Services\DoctorDocumentService::class)->deleteDocument($request, $id, $docId);
    }

    /**
     * Perbarui entri logbook kegiatan SKP dokter (judul, ranah, tanggal, & kredit) dan hitung ulang SKP.
     */
    public function updateSkpEntry(Request $request, string $id, string $entryId): JsonResponse
    {
        $scope = $this->resolveOperationalDoctorScope($id);
        if ($scope['error']) {
            return $scope['error'];
        }

        $doctorTier = $this->resolveDoctorRegulationTier($id);
        $maxCreditCap = max(160, (float) (SkpRegulationSetting::getActiveSettings($doctorTier)->target_total_credits ?: 160));
        $validated = $request->validate([
            'title' => 'required|string|max:250',
            'domain' => 'required|string|in:PEMBELAJARAN,PELAYANAN,PENGABDIAN',
            'activity_date' => 'required|date',
            'credit_amount' => 'required|numeric|min:0|max:' . $maxCreditCap,
        ]);

        $user = Auth::user();
        $now = Carbon::now();
        $catRow = DB::table('event_categories')->where('domain', $validated['domain'])->first();

        $updatePayload = [
            'title' => trim($validated['title']),
            'domain' => $validated['domain'],
            'activity_date' => Carbon::parse($validated['activity_date'])->toDateString(),
            'credit_amount' => round((float) $validated['credit_amount'], 2),
            'updated_at' => $now,
        ];
        if ($catRow) {
            $updatePayload['category_id'] = $catRow->id;
        }

        $entry = DB::transaction(function () use ($id, $entryId, $updatePayload) {
            $lockedEntry = DB::table('skp_entries')
                ->where('id', $entryId)
                ->where('doctor_id', $id)
                ->lockForUpdate()
                ->first();
            if (!$lockedEntry) {
                abort(404, 'Entri kegiatan SKP tidak ditemukan.');
            }
            if ($this->isSkpEntryVerifiedLocked($lockedEntry)) {
                abort(422, 'Kegiatan SKP yang sudah terverifikasi bersifat final dan tidak dapat diedit atau dihapus.');
            }
            DB::table('skp_entries')->where('id', $entryId)->update($updatePayload);
            return $lockedEntry;
        });
        $recalc = $this->recalculateDoctorSkpState($id, $now);

        DB::table('audit_logs')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'action' => 'UPDATE_SKP_ENTRY',
            'entity_name' => 'skp_entries',
            'entity_id' => $entryId,
            'old_values' => json_encode([
                'title' => $entry->title,
                'domain' => $entry->domain,
                'activity_date' => $entry->activity_date,
                'credit_amount' => (float) $entry->credit_amount,
            ]),
            'new_values' => json_encode([
                'doctor_id' => $id,
                'title' => $updatePayload['title'],
                'domain' => $updatePayload['domain'],
                'activity_date' => $updatePayload['activity_date'],
                'credit_amount' => $updatePayload['credit_amount'],
                'total_credits' => $recalc['totalCredits'],
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => $now,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Kegiatan SKP \"{$updatePayload['title']}\" berhasil diperbarui.",
            'data' => $recalc,
        ]);
    }

    /**
     * Hapus entri logbook kegiatan SKP dokter & hitung ulang akumulasi 3 ranah.
     */
    public function deleteSkpEntry(Request $request, string $id, string $entryId): JsonResponse
    {
        $scope = $this->resolveOperationalDoctorScope($id);
        if ($scope['error']) {
            return $scope['error'];
        }

        $user = Auth::user();
        $now = Carbon::now();

        $entry = DB::transaction(function () use ($id, $entryId) {
            $lockedEntry = DB::table('skp_entries')
                ->where('id', $entryId)
                ->where('doctor_id', $id)
                ->lockForUpdate()
                ->first();
            if (!$lockedEntry) {
                abort(404, 'Entri kegiatan SKP tidak ditemukan.');
            }
            if ($this->isSkpEntryVerifiedLocked($lockedEntry)) {
                abort(422, 'Kegiatan SKP yang sudah terverifikasi bersifat final dan tidak dapat diedit atau dihapus.');
            }
            DB::table('doctor_documents')
                ->where('skp_entry_id', $entryId)
                ->update(['skp_entry_id' => null]);

            DB::table('skp_entries')->where('id', $entryId)->delete();
            return $lockedEntry;
        });

        $recalc = $this->recalculateDoctorSkpState($id, $now);

        DB::table('audit_logs')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'action' => 'DELETE_SKP_ENTRY',
            'entity_name' => 'skp_entries',
            'entity_id' => $entryId,
            'old_values' => json_encode([
                'doctor_id' => $id,
                'title' => $entry->title,
                'domain' => $entry->domain,
                'credit_amount' => (float) $entry->credit_amount,
                'status' => $entry->status,
            ]),
            'new_values' => json_encode([
                'deleted' => true,
                'total_credits' => $recalc['totalCredits'],
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => $now,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Kegiatan SKP \"{$entry->title}\" berhasil dihapus.",
            'data' => $recalc,
        ]);
    }

    /**
     * Alihkan / Tentukan Admin PIC pengelola dokter.
     * HANYA DAPAT DIAKSES OLEH SUPER_ADMIN.
     */
    public function assignPic(Request $request, string $id): JsonResponse
    {
        $user = Auth::user();

        // Otorisasi berbasis Matriks RBAC (default: Super Admin)
        if (!$user || (!\App\Support\Rbac::can('btn.doctors.pic_assign', $user) && !\App\Support\Rbac::can('btn.performance.rebalance', $user))) {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'Akses ditolak: Peran Anda tidak memiliki izin menentukan Admin PIC pengelola dokter.',
            ], 403);
        }

        $request->validate([
            'assigned_pic_id' => 'required|uuid|exists:users,id',
        ]);

        $doctor = DB::table('doctors')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$doctor) {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'Data dokter tidak ditemukan.',
            ], 404);
        }

        $scopeService = app(\App\Domain\Services\AccessScopeService::class);
        if (!$scopeService->canAccessDoctor($user, $doctor)) {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'Akses ditolak: Dokter berada di luar cakupan peran Anda.',
            ], 403);
        }

        $targetPic = DB::table('users')
            ->where('id', $request->input('assigned_pic_id'))
            ->whereNull('deleted_at')
            ->where('is_active', true)
            ->where('account_status', 'ACTIVE')
            ->first();
        if (!$targetPic || strtoupper($targetPic->role) !== 'ADMIN_POGI') {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'Admin PIC tujuan harus ber-role ADMIN_POGI dan berstatus aktif.',
            ], 422);
        }
        if ($scopeService->resolveScope($user) === \App\Domain\Services\AccessScopeService::SCOPE_BRANCH
            && (string) ($targetPic->branch_id ?? '') !== (string) ($user->branch_id ?? '')) {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'Admin PIC tujuan berada di luar cabang Anda.',
            ], 403);
        }

        $oldPicId = $doctor->assigned_pic_id;
        $now = Carbon::now();

        // Update database
        DB::table('doctors')->where('id', $id)->update([
            'assigned_pic_id' => $targetPic->id,
            'updated_at' => $now,
        ]);

        // Rekam ke jejak audit audit_logs
        DB::table('audit_logs')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'action' => 'REASSIGN_DOCTOR_PIC',
            'entity_name' => 'doctors',
            'entity_id' => $id,
            'old_values' => json_encode(['assigned_pic_id' => $oldPicId]),
            'new_values' => json_encode([
                'doctor_name' => $doctor->full_name,
                'new_pic_id' => $targetPic->id,
                'new_pic_name' => $targetPic->full_name,
                'new_pic_role' => $targetPic->role,
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => $now,
        ]);

        return response()->json([
            'success' => true,
            'status' => 'success',
            'message' => "PIC Dokter {$doctor->full_name} berhasil dialihkan ke {$targetPic->full_name}.",
            'pic' => [
                'id' => $targetPic->id,
                'name' => $targetPic->full_name,
                'role' => $targetPic->role,
            ],
        ]);
    }

    /**
     * Batch / Mass Reassign Doctor PIC (Eksklusif SUPER_ADMIN)
     */
    public function batchAssignPic(Request $request): JsonResponse
    {
        $user = Auth::user();

        if (!$user || !\App\Support\Rbac::can(['btn.doctors.pic_assign', 'btn.performance.rebalance'], $user)) {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'Akses ditolak: Peran Anda tidak memiliki izin melakukan pengalihan massal dokter binaan.',
            ], 403);
        }

        $request->validate([
            'doctor_ids' => 'required|array|min:1',
            'doctor_ids.*' => 'uuid|exists:doctors,id',
            'assigned_pic_id' => 'required|uuid|exists:users,id',
        ]);

        $targetPic = DB::table('users')
            ->where('id', $request->input('assigned_pic_id'))
            ->whereNull('deleted_at')
            ->where('is_active', true)
            ->where('account_status', 'ACTIVE')
            ->first();
        if (!$targetPic || strtoupper($targetPic->role) !== 'ADMIN_POGI') {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'Admin PIC tujuan harus ber-role ADMIN_POGI dan berstatus aktif.',
            ], 422);
        }

        $scopeService = app(\App\Domain\Services\AccessScopeService::class);
        $doctorIds = array_values(array_unique($request->input('doctor_ids', [])));
        $targetDoctors = DB::table('doctors')->whereIn('id', $doctorIds)->whereNull('deleted_at')->get();
        if ($targetDoctors->count() !== count($doctorIds)) {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'Sebagian data dokter tidak ditemukan atau telah dihapus.',
            ], 422);
        }
        foreach ($targetDoctors as $docItem) {
            if (!$scopeService->canAccessDoctor($user, $docItem)) {
                return response()->json([
                    'success' => false,
                    'status' => 'error',
                    'message' => 'Akses ditolak: Terdapat dokter di luar cakupan peran Anda.',
                ], 403);
            }
        }
        if ($scopeService->resolveScope($user) === \App\Domain\Services\AccessScopeService::SCOPE_BRANCH
            && (string) ($targetPic->branch_id ?? '') !== (string) ($user->branch_id ?? '')) {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'Admin PIC tujuan berada di luar cabang Anda.',
            ], 403);
        }

        $now = Carbon::now();

        // Update database in batch
        DB::table('doctors')->whereIn('id', $doctorIds)->whereNull('deleted_at')->update([
            'assigned_pic_id' => $targetPic->id,
            'updated_at' => $now,
        ]);

        // Rekam jejak audit (entity_id harus berupa 1 UUID/maks 36 char)
        try {
            DB::table('audit_logs')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'action' => 'BATCH_REASSIGN_DOCTOR_PIC',
                'entity_name' => 'doctors',
                'entity_id' => (string) ($doctorIds[0] ?? Str::uuid()),
                'old_values' => json_encode(['affected_count' => count($doctorIds)]),
                'new_values' => json_encode([
                    'target_pic_id' => $targetPic->id,
                    'target_pic_name' => $targetPic->full_name,
                    'doctor_count' => count($doctorIds),
                    'sample_doctor_ids' => array_slice($doctorIds, 0, 5),
                ]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => $now,
            ]);
        } catch (\Throwable $e) {
            // Non-fatal audit log error
        }

        return response()->json([
            'success' => true,
            'status' => 'success',
            'message' => count($doctorIds) . " dokter binaan berhasil dialihkan ke {$targetPic->full_name}.",
            'affected_count' => count($doctorIds),
            'pic' => [
                'id' => $targetPic->id,
                'name' => $targetPic->full_name,
                'role' => $targetPic->role,
            ],
        ]);
    }

    /**
     * Bangun snapshot lengkap portofolio dokter (dokumen, entri logbook, detector KMK,
     * milestone 5 tahun, dan consent Kemenkes) agar halaman /doctor-detail dan API
     * /doctors/{id}/workspace memiliki paritas data 100%.
     */
    private function buildDoctorPortfolioSnapshot(?object $doctorRow): array
    {
        return app(\App\Domain\Services\DoctorPortfolioService::class)->buildSnapshot($doctorRow);
    }

    /**
     * Ringkasan cepat timeline SKP, berkas cloud, status SIP, & rekan cabang
     * untuk panel kanan Master-Detail di halaman Direktori Dokter.
     */
    public function workspaceSummary(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        $roleStr = $user?->role instanceof SystemRole ? $user->role->value : strtoupper((string) ($user?->role ?? ''));

        $doctor = DB::table('doctors')
            ->leftJoin('institutions', 'doctors.primary_institution_id', '=', 'institutions.id')
            ->leftJoin('pogi_branches', 'doctors.branch_id', '=', 'pogi_branches.id')
            ->leftJoin('provinces', 'doctors.province_id', '=', 'provinces.id')
            ->leftJoin('users as pic', 'doctors.assigned_pic_id', '=', 'pic.id')
            ->where('doctors.id', $id)
            ->whereNull('doctors.deleted_at')
            ->select(
                'doctors.*',
                'institutions.name as institution_name',
                'pogi_branches.branch_name',
                'provinces.name as province_name',
                'pic.full_name as assigned_pic_name'
            )
            ->first();

        if (!$doctor) {
            return response()->json(['success' => false, 'message' => 'Dokter tidak ditemukan.'], 404);
        }

        $scopeService = app(\App\Domain\Services\AccessScopeService::class);
        if (!$scopeService->canAccessDoctor($user, $doctor)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak: Dokter berada di luar cakupan peran Anda.'], 403);
        }

        $snapshot = $this->buildDoctorPortfolioSnapshot($doctor);
        $entries = $snapshot['entries'];
        $documents = $snapshot['documents'];
        $period = $snapshot['period'];

        $latestSipApp = DB::table('sip_applications')
            ->where('doctor_id', $id)
            ->orderByDesc('updated_at')
            ->first();

        $peersQuery = DB::table('doctors')
            ->leftJoin('institutions', 'doctors.primary_institution_id', '=', 'institutions.id')
            ->whereNull('doctors.deleted_at')
            ->where('doctors.id', '!=', $id);

        $scopeService->applyDoctorQueryScope($peersQuery, $user, 'doctors');
        if ($doctor->branch_id) {
            $peersQuery->where('doctors.branch_id', $doctor->branch_id);
        } elseif ($doctor->province_id) {
            $peersQuery->where('doctors.province_id', $doctor->province_id);
        }

        $peers = $peersQuery
            ->select('doctors.id', 'doctors.full_name', 'doctors.status', 'institutions.name as hospital')
            ->orderBy('doctors.full_name')
            ->limit(4)
            ->get()
            ->map(fn($p) => [
                'id' => $p->id,
                'name' => $p->full_name,
                'status' => $p->status,
                'hospital' => $p->hospital ?: '-',
            ]);

        $buildDocQueueItems = static function (array $statuses) use ($id) {
            return DB::table('doctor_documents as dd')
                ->join('skp_entries as se', 'dd.skp_entry_id', '=', 'se.id')
                ->leftJoin('event_categories as ec', 'se.category_id', '=', 'ec.id')
                ->where('dd.doctor_id', $id)
                ->whereNull('dd.deleted_at')
                ->whereIn('se.status', $statuses)
                ->select(
                    'dd.id as doc_id',
                    'dd.file_name',
                    'dd.google_drive_url',
                    'dd.created_at as doc_created_at',
                    'se.id as entry_id',
                    'se.title',
                    'se.credit_amount',
                    'se.status as entry_status',
                    'se.domain',
                    'ec.domain as category_domain'
                )
                ->orderByDesc('dd.created_at')
                ->get()
                ->map(fn($p) => [
                    'doc_id' => $p->doc_id,
                    'entry_id' => $p->entry_id,
                    'title' => $p->title ?: $p->file_name,
                    'file_name' => $p->file_name,
                    'drive_url' => $p->google_drive_url,
                    'credit' => (float) $p->credit_amount,
                    'domain' => $p->domain ?: ($p->category_domain ?: 'PEMBELAJARAN'),
                    'status' => $p->entry_status,
                    'uploaded_at' => $p->doc_created_at ? Carbon::parse($p->doc_created_at)->format('d M Y') : '-',
                ]);
        };

        $pendingItems = $buildDocQueueItems(['SUBMITTED', 'PENDING']);
        $draftItems = $buildDocQueueItems(['NOT_SUBMITTED']);

        $latestFollowUp = DB::table('wa_message_queue')
            ->where('doctor_id', $id)
            ->orderByDesc('created_at')
            ->first();

        $formatActionLabel = static function (?string $raw): string {
            $rawAction = strtoupper((string) ($raw ?? ''));
            return match ($rawAction) {
                'KEMENKES_SYNC_SESSION', 'KEMENKES_PORTAL_ACCESS', 'KEMENKES_ACCESS' => 'Pengecekan Portal SATUSEHAT',
                'VERIFY_DOCTOR_CREDITS' => 'Verifikasi Kredit SKP',
                'DOCUMENT_VERIFIED', 'VERIFY_DOCUMENT_INLINE' => 'Berkas SKP Disetujui',
                'DOCUMENT_REJECTED', 'REJECT_DOCUMENT_INLINE' => 'Berkas SKP Ditolak',
                'UPLOAD_DOCUMENT' => 'Unggah Berkas SKP',
                'REASSIGN_DOCTOR_PIC' => 'Penugasan Pengelola (PIC)',
                'GENERATE_KEMENKES_CONSENT_INVITE' => 'Kirim Tautan & OTP TTD Kemenkes',
                'SIGN_KEMENKES_ACCESS_CONSENT', 'VERIFY_KEMENKES_CONSENT', 'KEMENKES_CONSENT_SIGNED' => 'Persetujuan Akses Kemenkes',
                'REQUEST_KEMENKES_CONSENT_REVISION' => 'Permintaan Revisi TTD Kemenkes',
                'REVOKE_KEMENKES_ACCESS_CONSENT' => 'Pencabutan Akses Kemenkes',
                'UPDATE_KEMENKES_ACCESS_CREDENTIALS' => 'Pembaruan Kredensial Plataran Sehat',
                'SIP_APPLICATION_CREATED', 'PORTAL_SIP_APPLICATION_CREATED' => 'Pengajuan SIP Baru',
                'SIP_APPLICATION_ADVANCED', 'SIP_APPLICATION_STAGE_UPDATED' => 'Pembaruan Tahap SIP',
                'SIP_CYCLE_ROLLED_OVER' => 'Pembukaan Siklus 5 Tahun Baru',
                'UPDATE_DOCTOR' => 'Pembaruan Data Dokter',
                'CREATE_DOCTOR' => 'Pendaftaran Dokter Baru',
                'DOCTOR_PORTAL_UPLOAD_DOCUMENT' => 'Unggah Berkas Portal Dokter',
                'DOCTOR_PORTAL_EDIT_ENTRY' => 'Ubah Logbook Portal Dokter',
                default => $raw
                    ? ucwords(strtolower(str_replace('_', ' ', $raw)))
                    : 'Tindakan Pengelola',
            };
        };

        $combinedAdminLogs = collect();

        $vplRows = DB::table('verifier_performance_logs as vpl')
            ->leftJoin('users as u', 'vpl.verifier_user_id', '=', 'u.id')
            ->where('vpl.doctor_id', $id)
            ->select('vpl.action_type', 'vpl.created_at', 'u.full_name as actor_name')
            ->orderByDesc('vpl.created_at')
            ->limit(15)
            ->get();

        foreach ($vplRows as $l) {
            $ts = $l->created_at ? Carbon::parse($l->created_at) : null;
            $combinedAdminLogs->push([
                'action' => $formatActionLabel($l->action_type),
                'actor' => $l->actor_name ?: 'Admin POGI',
                'date' => $ts ? $ts->format('d M Y, H:i') : '-',
                '_ts' => $ts ? $ts->getTimestamp() : 0,
            ]);
        }

        if (Schema::hasTable('wa_message_queue')) {
            $waRows = DB::table('wa_message_queue as wmq')
                ->leftJoin('wa_blast_campaigns as wbc', 'wmq.campaign_id', '=', 'wbc.id')
                ->leftJoin('users as u', 'wbc.created_by_user_id', '=', 'u.id')
                ->where('wmq.doctor_id', $id)
                ->select('wmq.status', 'wmq.sent_at', 'wmq.created_at', 'u.full_name as actor_name')
                ->orderByDesc('wmq.created_at')
                ->limit(10)
                ->get();

            foreach ($waRows as $w) {
                $statusUpper = strtoupper((string) ($w->status ?? 'QUEUED'));
                $waAction = match ($statusUpper) {
                    'SENT' => 'Pengingat WhatsApp Terkirim',
                    'FAILED' => 'Pengingat WhatsApp Gagal',
                    default => 'Pengingat WhatsApp Dijadwalkan',
                };
                $rawTime = $w->sent_at ?: $w->created_at;
                $ts = $rawTime ? Carbon::parse($rawTime) : null;
                $combinedAdminLogs->push([
                    'action' => $waAction,
                    'actor' => $w->actor_name ?: 'Sistem POGI',
                    'date' => $ts ? $ts->format('d M Y, H:i') : '-',
                    '_ts' => $ts ? $ts->getTimestamp() : 0,
                ]);
            }
        }

        if (Schema::hasTable('audit_logs')) {
            $relatedEntityIds = collect([(string) $id]);
            if (Schema::hasTable('sip_applications')) {
                $relatedEntityIds = $relatedEntityIds->merge(
                    DB::table('sip_applications')->where('doctor_id', $id)->pluck('id')->map(fn ($v) => (string) $v)
                );
            }
            if (Schema::hasTable('doctor_kemenkes_consent_invites')) {
                $relatedEntityIds = $relatedEntityIds->merge(
                    DB::table('doctor_kemenkes_consent_invites')->where('doctor_id', $id)->pluck('id')->map(fn ($v) => (string) $v)
                );
            }
            if (Schema::hasTable('doctor_kemenkes_consents')) {
                $relatedEntityIds = $relatedEntityIds->merge(
                    DB::table('doctor_kemenkes_consents')->where('doctor_id', $id)->pluck('id')->map(fn ($v) => (string) $v)
                );
            }
            $relatedEntityIds = $relatedEntityIds
                ->merge(collect($documents)->pluck('id')->map(fn ($v) => (string) $v))
                ->merge(collect($entries)->pluck('id')->map(fn ($v) => (string) $v))
                ->unique()
                ->values()
                ->all();

            $duplicateVplActions = [
                'KEMENKES_SYNC_SESSION',
                'KEMENKES_PORTAL_ACCESS',
                'KEMENKES_ACCESS',
                'VERIFY_DOCTOR_CREDITS',
                'DOCUMENT_VERIFIED',
                'VERIFY_DOCUMENT_INLINE',
                'DOCUMENT_REJECTED',
                'REJECT_DOCUMENT_INLINE',
                'UPLOAD_DOCUMENT',
                'REASSIGN_DOCTOR_PIC',
            ];

            $auditRows = DB::table('audit_logs as al')
                ->leftJoin('users as u', 'al.user_id', '=', 'u.id')
                ->whereIn('al.entity_id', $relatedEntityIds)
                ->whereNotIn('al.action', $duplicateVplActions)
                ->select('al.action', 'al.created_at', 'u.full_name as actor_name')
                ->orderByDesc('al.created_at')
                ->limit(15)
                ->get();

            foreach ($auditRows as $a) {
                $ts = $a->created_at ? Carbon::parse($a->created_at) : null;
                $combinedAdminLogs->push([
                    'action' => $formatActionLabel($a->action),
                    'actor' => $a->actor_name ?: 'Admin POGI',
                    'date' => $ts ? $ts->format('d M Y, H:i') : '-',
                    '_ts' => $ts ? $ts->getTimestamp() : 0,
                ]);
            }
        }

        $adminLogs = $combinedAdminLogs
            ->sortByDesc('_ts')
            ->take(15)
            ->map(fn ($item) => [
                'action' => $item['action'],
                'actor' => $item['actor'],
                'date' => $item['date'],
            ])
            ->values();

        $authUser = Auth::user();
        $myRecentQuery = DB::table('verifier_performance_logs as vpl')
            ->leftJoin('users as u', 'vpl.verifier_user_id', '=', 'u.id')
            ->leftJoin('doctors as doc', 'vpl.doctor_id', '=', 'doc.id')
            ->select(
                'vpl.doctor_id',
                'vpl.action_type',
                'vpl.created_at',
                'u.full_name as actor_name',
                'doc.full_name as doctor_name'
            );

        if ($authUser) {
            $myOwnCount = (clone $myRecentQuery)->where('vpl.verifier_user_id', $authUser->id)->count();
            if ($myOwnCount > 0 || !in_array(strtoupper((string) ($authUser->role instanceof SystemRole ? $authUser->role->value : $authUser->role)), ['SUPER_ADMIN', 'ADMIN_PUSAT'], true)) {
                $myRecentQuery->where('vpl.verifier_user_id', $authUser->id);
            }
        }

        $myRecentLogs = $myRecentQuery
            ->orderByDesc('vpl.created_at')
            ->limit(25)
            ->get()
            ->map(fn($l) => [
                'doctor_id' => $l->doctor_id,
                'doctor_name' => $l->doctor_name ?: 'Anggota POGI',
                'action' => $formatActionLabel($l->action_type),
                'actor' => $l->actor_name ?: 'Admin POGI',
                'date' => $l->created_at ? Carbon::parse($l->created_at)->format('d M Y, H:i') : '-',
            ]);

        $additionalSips = [];
        if (Schema::hasTable('doctor_additional_institutions')) {
            $additionalSips = DB::table('doctor_additional_institutions as dai')
                ->leftJoin('institutions as inst', 'dai.institution_id', '=', 'inst.id')
                ->where('dai.doctor_id', $id)
                ->select('dai.*', 'inst.name as resolved_institution_name')
                ->orderBy('dai.created_at')
                ->get()
                ->map(fn($s) => [
                    'id' => $s->id,
                    'institution_id' => $s->institution_id,
                    'facility_name' => $s->facility_name ?: ($s->resolved_institution_name ?: '-'),
                    'sip_number' => $s->sip_number ?: '-',
                    'sip_expiry_date' => $s->sip_expiry_date,
                    'sip_expiry_label' => $s->sip_expiry_date ? Carbon::parse($s->sip_expiry_date)->format('d M Y') : '-',
                ])
                ->all();
        }

        return response()->json([
            'success' => true,
            'doctor_id' => $id,
            'entries' => $entries,
            'documents' => $documents,
            'missing_docs' => $snapshot['detector'],
            'milestone_tracker' => $snapshot['milestoneTracker'],
            'kemenkes_consent' => $snapshot['kemenkesConsent'],
            'has_active_consent' => $snapshot['hasActiveConsent'],
            'additional_sips' => $additionalSips,
            'period' => $period ? [
                'target_total_credits' => (float) $period->target_total_credits,
                'target_pelayanan_credits' => (float) $period->target_pelayanan_credits,
                'target_pengabdian_credits' => (float) $period->target_pengabdian_credits,
                'target_pembelajaran_credits' => (float) $period->target_pembelajaran_credits,
                'achieved_total_credits' => (float) $period->achieved_total_credits,
                'achieved_pelayanan_credits' => (float) $period->achieved_pelayanan_credits,
                'achieved_pengabdian_credits' => (float) $period->achieved_pengabdian_credits,
                'achieved_pembelajaran_credits' => (float) $period->achieved_pembelajaran_credits,
            ] : null,
            'doctor_meta' => [
                'id' => $doctor->id,
                'npa_pogi' => $doctor->npa_pogi,
                'full_name' => $doctor->full_name,
                'str_number' => $doctor->str_number,
                'sip_number' => $doctor->sip_number,
                'sip_expiry_date' => $doctor->sip_expiry_date ? Carbon::parse($doctor->sip_expiry_date)->format('d M Y') : '-',
                'assigned_pic_id' => $doctor->assigned_pic_id,
                'assigned_pic_name' => $doctor->assigned_pic_name ?: 'Belum Ditentukan',
                'institution_name' => $doctor->institution_name ?: '-',
                'branch_name' => $doctor->branch_name ?: '-',
                'province_name' => $doctor->province_name ?: '-',
                'pending_credits' => (float) ($doctor->pending_credits ?? 0),
                'status' => $doctor->status ?: 'INCOMPLETE',
            ],
            'pending_items' => $pendingItems,
            'draft_items' => $draftItems,
            'last_kemenkes_check' => $doctor->kemenkes_updated_at
                ? Carbon::parse($doctor->kemenkes_updated_at)->format('d M Y, H:i') . ' WIB'
                : 'Belum pernah dicek',
            'last_followup' => $latestFollowUp ? [
                'date' => Carbon::parse($latestFollowUp->created_at)->format('d M Y, H:i') . ' WIB',
                'status' => $latestFollowUp->status,
            ] : null,
            'admin_logs' => $adminLogs,
            'my_recent_logs' => $myRecentLogs,
            'sip_application' => $latestSipApp ? [
                'id' => $latestSipApp->id,
                'code' => $latestSipApp->application_code,
                'stage' => $latestSipApp->stage,
                'type' => $latestSipApp->application_type,
                'institution_id' => $latestSipApp->institution_id,
                'facility_name' => $latestSipApp->facility_name,
                'notes' => $latestSipApp->notes,
                'recommendation_number' => $latestSipApp->recommendation_letter_number,
                'updated_at' => $latestSipApp->updated_at ? Carbon::parse($latestSipApp->updated_at)->format('d M Y') : '-',
            ] : null,
            'peers' => $peers,
        ]);
    }

    /**
     * Tambahkan atau perbarui SIP praktik tambahan (SIP-2 / SIP-3) dokter (maksimal 3 SIP total).
     */
    public function upsertPracticeSip(Request $request, string $id): JsonResponse
    {
        $user = Auth::user();
        $roleVal = $user?->role instanceof SystemRole ? $user->role->value : strtoupper((string) ($user?->role ?? ''));
        if (!$user || !\App\Support\Rbac::can(['btn.sip.create', 'btn.doctor_detail.upload_doc'], $user)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $doctor = DB::table('doctors')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$doctor) {
            return response()->json(['success' => false, 'message' => 'Dokter tidak ditemukan.'], 404);
        }
        if (!app(\App\Domain\Services\AccessScopeService::class)->canAccessDoctor($user, $doctor)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak: Dokter berada di luar cakupan peran Anda.'], 403);
        }

        if (!Schema::hasTable('doctor_additional_institutions')) {
            return response()->json(['success' => false, 'message' => 'Tabel multi-SIP belum tersedia.'], 422);
        }

        $validated = $request->validate([
            'sip_id' => ['nullable', 'string', 'max:36'],
            'institution_id' => ['nullable', 'string', 'max:36', 'exists:institutions,id'],
            'facility_name' => ['required', 'string', 'max:180'],
            'sip_number' => ['required', 'string', 'max:80'],
            'sip_expiry_date' => ['required', 'date'],
        ]);

        $now = Carbon::now();
        if (!empty($validated['sip_id'])) {
            $existing = DB::table('doctor_additional_institutions')
                ->where('id', $validated['sip_id'])
                ->where('doctor_id', $id)
                ->first();
            if (!$existing) {
                return response()->json(['success' => false, 'message' => 'Data SIP tambahan yang akan diubah tidak ditemukan.'], 404);
            }

            $nextInstId = $validated['institution_id'] ?? $existing->institution_id;
            if ($nextInstId) {
                $conflict = DB::table('doctor_additional_institutions')
                    ->where('doctor_id', $id)
                    ->where('institution_id', $nextInstId)
                    ->where('id', '!=', $existing->id)
                    ->exists();
                if ($conflict) {
                    return response()->json(['success' => false, 'message' => 'Faskes tersebut sudah terdaftar pada slot SIP tambahan dokter yang lain.'], 422);
                }
            }

            DB::table('doctor_additional_institutions')->where('id', $existing->id)->update([
                'institution_id' => $nextInstId,
                'facility_name' => trim($validated['facility_name']),
                'sip_number' => trim($validated['sip_number']),
                'sip_expiry_date' => Carbon::parse($validated['sip_expiry_date'])->toDateString(),
                'updated_at' => $now,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'SIP praktik tambahan berhasil diperbarui.',
                'sip_id' => $existing->id,
            ]);
        }

        $sipId = DB::transaction(function () use ($id, $validated, $now) {
            DB::table('doctors')->where('id', $id)->lockForUpdate()->first();

            $existingCount = DB::table('doctor_additional_institutions')->where('doctor_id', $id)->lockForUpdate()->count();
            if ($existingCount >= 2) {
                abort(422, 'Maksimal 2 SIP praktik tambahan (total 3 SIP termasuk SIP Utama sesuai PP 28/2024).');
            }

            if (!empty($validated['institution_id'])) {
                $duplicateInst = DB::table('doctor_additional_institutions')
                    ->where('doctor_id', $id)
                    ->where('institution_id', $validated['institution_id'])
                    ->exists();
                if ($duplicateInst) {
                    abort(422, 'Faskes tersebut sudah terdaftar sebagai SIP tambahan pada dokter ini. Silakan perbarui slot SIP yang sudah ada.');
                }
            }

            $sipId = (string) Str::uuid();
            DB::table('doctor_additional_institutions')->insert([
                'id' => $sipId,
                'doctor_id' => $id,
                'institution_id' => $validated['institution_id'] ?? null,
                'facility_name' => trim($validated['facility_name']),
                'sip_number' => trim($validated['sip_number']),
                'sip_expiry_date' => Carbon::parse($validated['sip_expiry_date'])->toDateString(),
                'is_primary' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return $sipId;
        });

        return response()->json([
            'success' => true,
            'message' => 'SIP praktik tambahan berhasil disimpan.',
            'sip_id' => $sipId,
        ], 201);
    }

    /**
     * Hapus entri SIP praktik tambahan (SIP-2 / SIP-3) milik dokter.
     */
    public function deletePracticeSip(Request $request, string $id, string $sipId): JsonResponse
    {
        $user = Auth::user();
        $roleVal = $user?->role instanceof SystemRole ? $user->role->value : strtoupper((string) ($user?->role ?? ''));
        if (!$user || !\App\Support\Rbac::can(['btn.sip.create', 'btn.doctor_detail.upload_doc'], $user)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $doctor = DB::table('doctors')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$doctor) {
            return response()->json(['success' => false, 'message' => 'Dokter tidak ditemukan.'], 404);
        }
        if (!app(\App\Domain\Services\AccessScopeService::class)->canAccessDoctor($user, $doctor)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak: Dokter berada di luar cakupan peran Anda.'], 403);
        }

        $deleted = Schema::hasTable('doctor_additional_institutions')
            ? DB::table('doctor_additional_institutions')->where('id', $sipId)->where('doctor_id', $id)->delete()
            : 0;

        if (!$deleted) {
            return response()->json(['success' => false, 'message' => 'Data SIP tambahan tidak ditemukan.'], 404);
        }

        return response()->json(['success' => true, 'message' => 'SIP praktik tambahan berhasil dihapus.']);
    }

    /**
     * Pencarian global live untuk topbar B2B (nama dokter, cabang POGI, provinsi, faskes, NPA, STR, SIP).
     * Mengembalikan daftar cabang dan dokter sesuai cakupan RBAC pengguna.
     */
    public function globalSearch(Request $request): JsonResponse
    {
        $rawQuery = trim((string) $request->query('q', ''));
        if (mb_strlen($rawQuery) < 2) {
            return response()->json([
                'success' => true,
                'query' => $rawQuery,
                'doctors' => [],
                'branches' => [],
                'institutions' => [],
            ]);
        }

        $user = $request->user();
        $scopeService = app(\App\Domain\Services\AccessScopeService::class);
        $userScope = $scopeService->resolveScope($user);
        $roleStr = $user?->role instanceof SystemRole ? $user->role->value : strtoupper((string) ($user?->role ?? ''));
        $branchId = $userScope === \App\Domain\Services\AccessScopeService::SCOPE_BRANCH ? ($user?->branch_id ?: '__unassigned_branch__') : null;
        $picUserId = $userScope === \App\Domain\Services\AccessScopeService::SCOPE_PIC ? ($user?->id ?: '__unassigned_pic__') : null;
        if ($userScope === \App\Domain\Services\AccessScopeService::SCOPE_SELF) {
            $branchId = '__self_isolated__';
        }

        $escaped = addcslashes($rawQuery, '%_\\');
        $like = '%' . $escaped . '%';
        $cleanIdQuery = ltrim($rawQuery, '#');
        $likeCleanId = '%' . addcslashes($cleanIdQuery, '%_\\') . '%';

        // 1. Cari dokter yang sesuai kata kunci di seluruh database dalam cakupan RBAC
        $rawDoctorsQuery = DB::table('doctors as d')
            ->leftJoin('pogi_branches as b', 'd.branch_id', '=', 'b.id')
            ->leftJoin('provinces as pr', 'd.province_id', '=', 'pr.id')
            ->leftJoin('institutions as i', 'd.primary_institution_id', '=', 'i.id')
            ->leftJoin('doctor_skp_periods as period', function ($join) {
                $join->on('d.id', '=', 'period.doctor_id')
                    ->where('period.is_active', '=', true);
            })
            ->whereNull('d.deleted_at');
        $scopeService->applyDoctorQueryScope($rawDoctorsQuery, $user, 'd');
        $rawDoctors = $rawDoctorsQuery->where(function ($sub) use ($like, $likeCleanId) {
                $sub->where('d.full_name', 'like', $like)
                    ->orWhere('d.npa_pogi', 'like', $likeCleanId)
                    ->orWhere('d.str_number', 'like', $like)
                    ->orWhere('d.sip_number', 'like', $like)
                    ->orWhere('d.email', 'like', $like)
                    ->orWhere('d.whatsapp_number', 'like', $like)
                    ->orWhere('b.branch_name', 'like', $like)
                    ->orWhere('b.branch_code', 'like', $like)
                    ->orWhere('pr.name', 'like', $like)
                    ->orWhere('i.name', 'like', $like)
                    ->orWhere('i.city', 'like', $like)
                    ->orWhere('i.code', 'like', $like)
                    ->orWhere('i.institution_type', 'like', $like);
            })
            ->select(
                'd.id',
                'd.full_name',
                'd.npa_pogi',
                'd.str_number',
                'd.sip_number',
                'd.status',
                'b.branch_name',
                'pr.name as province_name',
                'i.name as institution_name',
                'period.achieved_total_credits',
                'period.target_total_credits'
            )
            ->orderByRaw('CASE WHEN d.full_name LIKE ? THEN 0 ELSE 1 END', [$escaped . '%'])
            ->orderBy('d.full_name')
            ->limit(8)
            ->get();

        $doctors = $rawDoctors->map(function ($d) {
            $words = explode(' ', preg_replace('/^(dr\.|drg\.|Prof\.|Sp\.OG|\,)/i', '', (string) $d->full_name));
            $initials = '';
            foreach ($words as $w) {
                $trimmed = trim($w);
                if ($trimmed !== '') {
                    $initials .= strtoupper($trimmed[0]);
                    if (strlen($initials) >= 2) {
                        break;
                    }
                }
            }
            if ($initials === '') {
                $initials = 'DR';
            }

            $achieved = (float) ($d->achieved_total_credits ?? 0);
            $target = (float) ($d->target_total_credits ?? 160);
            $isComplete = strtoupper((string) ($d->status ?? '')) === 'COMPLETE';

            return [
                'id' => (string) $d->id,
                'name' => $d->full_name,
                'initials' => $initials,
                'pogiId' => $d->npa_pogi ? (str_starts_with($d->npa_pogi, '#') ? $d->npa_pogi : "#{$d->npa_pogi}") : '-',
                'branch' => $d->branch_name ?: '-',
                'province' => $d->province_name ?: '-',
                'hospital' => $d->institution_name ?: '-',
                'strNumber' => $d->str_number ?: '-',
                'sipNumber' => $d->sip_number ?: '-',
                'achievedCredits' => $achieved,
                'targetCredits' => $target,
                'status' => $isComplete ? 'Complete' : 'Incomplete',
            ];
        })->values();

        // 2. Cari cabang POGI yang cocok (terbatas sesuai RBAC pengguna)
        $branchQuery = DB::table('pogi_branches as b')
            ->leftJoin('provinces as pr', 'b.province_id', '=', 'pr.id')
            ->select(
                'b.id',
                'b.branch_name',
                'b.branch_code',
                'pr.name as province_name'
            )
            ->selectSub(function ($sub) use ($picUserId) {
                $sub->from('doctors as d_cnt')
                    ->whereColumn('d_cnt.branch_id', 'b.id')
                    ->whereNull('d_cnt.deleted_at')
                    ->when($picUserId, fn($q) => $q->where('d_cnt.assigned_pic_id', $picUserId))
                    ->selectRaw('COUNT(*)');
            }, 'doctors_count')
            ->when($branchId, fn($q) => $q->where('b.id', $branchId))
            ->where(function ($sub) use ($like) {
                $sub->where('b.branch_name', 'like', $like)
                    ->orWhere('b.branch_code', 'like', $like)
                    ->orWhere('pr.name', 'like', $like);
            })
            ->orderBy('b.branch_name')
            ->limit(8)
            ->get();

        if ($picUserId) {
            $branchQuery = $branchQuery->filter(fn($b) => (int) ($b->doctors_count ?? 0) > 0);
        }

        $branches = $branchQuery->take(4)->map(function ($b) {
            return [
                'id' => (string) $b->id,
                'branchName' => $b->branch_name,
                'branchCode' => $b->branch_code ?: '-',
                'province' => $b->province_name ?: '-',
                'doctorsCount' => (int) ($b->doctors_count ?? 0),
                'url' => '/branches/' . urlencode((string) $b->id),
            ];
        })->values();

        // 3. Cari Rumah Sakit / Faskes yang cocok (terbatas sesuai RBAC pengguna)
        $instQuery = DB::table('institutions as i')
            ->leftJoin('pogi_branches as b', 'i.branch_id', '=', 'b.id')
            ->leftJoin('provinces as pr', 'i.province_id', '=', 'pr.id')
            ->select(
                'i.id',
                'i.name',
                'i.code',
                'i.institution_type',
                'i.city',
                'b.branch_name',
                'pr.name as province_name'
            )
            ->selectSub(function ($sub) use ($branchId, $picUserId) {
                $sub->from('doctors as d_cnt')
                    ->whereColumn('d_cnt.primary_institution_id', 'i.id')
                    ->whereNull('d_cnt.deleted_at')
                    ->when($branchId, fn($q) => $q->where('d_cnt.branch_id', $branchId))
                    ->when($picUserId, fn($q) => $q->where('d_cnt.assigned_pic_id', $picUserId))
                    ->selectRaw('COUNT(*)');
            }, 'doctors_count')
            ->when($branchId, function ($q) use ($branchId) {
                $q->where(function ($w) use ($branchId) {
                    $w->where('i.branch_id', $branchId)
                        ->orWhereExists(function ($ex) use ($branchId) {
                            $ex->select(DB::raw(1))
                                ->from('doctors as dx')
                                ->whereColumn('dx.primary_institution_id', 'i.id')
                                ->where('dx.branch_id', $branchId)
                                ->whereNull('dx.deleted_at');
                        });
                });
            })
            ->where(function ($sub) use ($like) {
                $sub->where('i.name', 'like', $like)
                    ->orWhere('i.code', 'like', $like)
                    ->orWhere('i.city', 'like', $like)
                    ->orWhere('i.institution_type', 'like', $like);
            })
            ->orderByRaw('CASE WHEN i.name LIKE ? THEN 0 ELSE 1 END', [$escaped . '%'])
            ->orderBy('i.name')
            ->limit(8)
            ->get();

        if ($picUserId) {
            $instQuery = $instQuery->filter(fn($inst) => (int) ($inst->doctors_count ?? 0) > 0);
        }

        $institutions = $instQuery->take(4)->map(function ($inst) {
            return [
                'id' => (string) $inst->id,
                'name' => $inst->name,
                'type' => $inst->institution_type ?: 'Faskes',
                'city' => $inst->city ?: ($inst->province_name ?: '-'),
                'branch' => $inst->branch_name ?: '-',
                'doctorsCount' => (int) ($inst->doctors_count ?? 0),
                'url' => '/institutions/' . urlencode((string) $inst->id),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'query' => $rawQuery,
            'scope' => $roleStr,
            'doctors' => $doctors,
            'branches' => $branches,
            'institutions' => $institutions,
        ]);
    }

    /**
     * Verifikasi dan konfirmasi keabsahan Surat Pernyataan Pemberian Akses Kemenkes oleh Admin POGI / Super Admin.
     */
    public function verifyConsent(Request $request, string $id, string $consentId): JsonResponse
    {
        $user = Auth::user();
        $roleVal = $user?->role instanceof SystemRole ? $user->role->value : strtoupper((string) ($user?->role ?? ''));
        if (!$user || !\App\Support\Rbac::can('btn.doctor_detail.verify_consent', $user)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak: Peran Anda tidak memiliki izin memverifikasi surat persetujuan pada Matriks RBAC.'], 403);
        }

        $doctor = DB::table('doctors')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$doctor) {
            return response()->json(['success' => false, 'message' => 'Dokter tidak ditemukan.'], 404);
        }
        if (!app(\App\Domain\Services\AccessScopeService::class)->canAccessDoctor($user, $doctor)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak: Dokter berada di luar cakupan peran Anda.'], 403);
        }

        $consent = DB::table('doctor_kemenkes_consents')
            ->where('id', $consentId)
            ->where('doctor_id', $id)
            ->first();
        if (!$consent) {
            return response()->json(['success' => false, 'message' => 'Dokumen surat pernyataan tidak ditemukan.'], 404);
        }
        if (strtoupper((string) $consent->status) !== 'ACTIVE') {
            return response()->json(['success' => false, 'message' => 'Hanya surat pernyataan yang berstatus Aktif yang dapat diverifikasi.'], 422);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:VERIFIED,REVISION_REQUIRED'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $newVerStatus = strtoupper((string) $validated['status']);
        $notes = trim((string) ($validated['notes'] ?? ''));
        if ($newVerStatus === 'REVISION_REQUIRED' && $notes === '') {
            $notes = 'Mohon dokter meninjau ulang dan menandatangani kembali surat pernyataan akses Kemenkes.';
        } elseif ($newVerStatus === 'VERIFIED' && $notes === '') {
            $notes = 'Dokumen PDF Surat Pernyataan dan tanda tangan dokter telah dicek dan dikonfirmasi benar.';
        }

        $now = Carbon::now();
        DB::transaction(function () use ($id, $consentId, $consent, $user, $newVerStatus, $notes, $now, $request) {
            DB::table('doctor_kemenkes_consents')
                ->where('id', $consentId)
                ->update([
                    'admin_verification_status' => $newVerStatus,
                    'admin_verified_by_user_id' => $user->id,
                    'admin_verified_at' => $now,
                    'admin_verification_notes' => $notes,
                    'updated_at' => $now,
                ]);

            $turnaroundSeconds = max(1, (int) Carbon::parse($consent->signed_at ?? $now)->diffInSeconds($now));
            DB::table('verifier_performance_logs')->insert([
                'id' => (string) Str::uuid(),
                'verifier_user_id' => $user->id,
                'doctor_id' => $id,
                'document_id' => null,
                'action_type' => $newVerStatus === 'VERIFIED' ? 'KEMENKES_CONSENT_VERIFIED' : 'KEMENKES_CONSENT_REVISION',
                'turnaround_time_seconds' => $turnaroundSeconds,
                'created_at' => $now,
            ]);

            DB::table('audit_logs')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'action' => $newVerStatus === 'VERIFIED' ? 'VERIFY_KEMENKES_CONSENT' : 'REQUEST_KEMENKES_CONSENT_REVISION',
                'entity_name' => 'doctor_kemenkes_consents',
                'entity_id' => $consentId,
                'old_values' => json_encode(['admin_verification_status' => $consent->admin_verification_status ?? 'PENDING_REVIEW']),
                'new_values' => json_encode([
                    'doctor_id' => $id,
                    'letter_number' => $consent->letter_number,
                    'admin_verification_status' => $newVerStatus,
                    'notes' => $notes,
                ]),
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 250),
                'created_at' => $now,
            ]);
        });

        $updatedConsent = DB::table('doctor_kemenkes_consents as c')
            ->leftJoin('users as av', 'c.admin_verified_by_user_id', '=', 'av.id')
            ->where('c.id', $consentId)
            ->select('c.*', 'av.full_name as admin_verified_by_name')
            ->first();

        return response()->json([
            'success' => true,
            'message' => $newVerStatus === 'VERIFIED'
                ? 'Dokumen Surat Pernyataan berhasil diverifikasi dan dikonfirmasi benar.'
                : 'Permintaan perbaikan surat pernyataan telah dicatat.',
            'consent' => $updatedConsent,
        ]);
    }

    public function streamDocumentFile(Request $request, string $id, string $docId)
    {
        return app(\App\Domain\Services\DoctorDocumentService::class)->streamDocumentFile($request, $id, $docId);
    }

    /**
     * Rekonsiliasi cepat 3 ranah SKP (Pembelajaran, Pelayanan, Pengabdian) dari SKP Platform Kemenkes.
     */
    public function reconcileKemenkesSkp(Request $request, string $id): JsonResponse
    {
        $user = Auth::user();
        if (!$user || !\App\Support\Rbac::can(['btn.doctor_detail.verify_credits', 'btn.doctors.approve_pending'], $user)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak: Anda tidak berwenang melakukan rekonsiliasi SKP Kemenkes.'], 403);
        }

        $doctor = DB::table('doctors')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$doctor || !app(\App\Domain\Services\AccessScopeService::class)->canAccessDoctor($user, $doctor)) {
            return response()->json(['success' => false, 'message' => 'Dokter tidak ditemukan atau di luar cakupan peran Anda.'], 403);
        }

        $validated = $request->validate([
            'pelayanan' => 'required|numeric|min:0|max:500',
            'pembelajaran' => 'required|numeric|min:0|max:500',
            'pengabdian' => 'required|numeric|min:0|max:500',
            'notes' => 'nullable|string|max:500',
        ]);

        $now = Carbon::now('Asia/Jakarta');
        $pel = round((float) $validated['pelayanan'], 2);
        $pemb = round((float) $validated['pembelajaran'], 2);
        $peng = round((float) $validated['pengabdian'], 2);
        $reg = SkpRegulationSetting::getActiveSettings($doctor->regulation_tier_code ?? null);
        $countedTotal = $reg->effectiveTotalCredits($pel, $pemb, $peng);
        $isComplete = SkpEvaluator::isCompositionComplete($pel, $pemb, $peng, 0.0, $reg);
        $newStatus = $isComplete ? 'COMPLETE' : 'INCOMPLETE';

        DB::transaction(function () use ($id, $pel, $pemb, $peng, $countedTotal, $isComplete, $newStatus, $now, $user, $validated, $request) {
            $period = DB::table('doctor_skp_periods')
                ->where('doctor_id', $id)
                ->where('is_active', true)
                ->first();

            if ($period) {
                DB::table('doctor_skp_periods')->where('id', $period->id)->update([
                    'achieved_pelayanan_credits' => $pel,
                    'achieved_pembelajaran_credits' => $pemb,
                    'achieved_pengabdian_credits' => $peng,
                    'achieved_total_credits' => $countedTotal,
                    'is_completed' => $isComplete,
                    'updated_at' => $now,
                ]);
            }

            DB::table('doctors')->where('id', $id)->update([
                'status' => $newStatus,
                'kemenkes_updated_at' => $now,
                'dashboard_updated_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('audit_logs')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'action' => 'KEMENKES_SKP_RECONCILE',
                'entity_name' => 'doctors',
                'entity_id' => $id,
                'new_values' => json_encode([
                    'pelayanan' => $pel,
                    'pembelajaran' => $pemb,
                    'pengabdian' => $peng,
                    'counted_total' => $countedTotal,
                    'status' => $newStatus,
                    'notes' => $validated['notes'] ?? null,
                ]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => $now,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Saldo SKP berhasil direkonsiliasi dengan SKP Platform Kemenkes.',
            'data' => [
                'pelayanan' => $pel,
                'pembelajaran' => $pemb,
                'pengabdian' => $peng,
                'counted_total' => $countedTotal,
                'status' => $newStatus,
                'kemenkes_updated_at' => $now->format('d M Y, H.i') . ' WIB',
            ],
        ]);
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '\\%_');
    }

    private function resolveDoctorRegulationTier(string $doctorId): ?string
    {
        return app(\App\Domain\Services\DoctorPortfolioService::class)->resolveDoctorRegulationTier($doctorId);
    }
}
