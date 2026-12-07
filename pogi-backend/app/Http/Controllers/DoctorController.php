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
     * Tampilkan halaman direktori dokter dengan data live dari basis data MySQL.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $branchId = null;

        // Isolasi Cabang Otomatis untuk ADMIN_CABANG & Isolasi PIC Binaan untuk ADMIN_POGI
        $roleStr = $user?->role instanceof SystemRole ? $user->role->value : strtoupper((string) ($user?->role ?? ''));
        $picUserId = null;
        if ($roleStr === 'ADMIN_CABANG') {
            $branchId = $user?->branch_id ?: '__unassigned_branch__';
        } elseif ($roleStr === 'ADMIN_POGI') {
            $picUserId = $user->id;
        } elseif ($request->filled('branch')) {
            $branchId = (string) $request->query('branch');
        } elseif ($request->filled('scope') && $request->query('scope') !== 'all') {
            $branchId = (string) $request->query('scope');
        }

        // Resolve branch ID if provided as code or alias
        if ($branchId && $branchId !== 'all') {
            $matchedBranch = DB::table('pogi_branches')
                ->where('id', $branchId)
                ->orWhere('branch_code', $branchId)
                ->orWhere('branch_name', 'like', "%{$branchId}%")
                ->first();
            if ($matchedBranch) {
                $branchId = $matchedBranch->id;
            }
        }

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

        // Filter status jika ada
        if ($request->filled('status') && $request->query('status') !== 'ALL') {
            $query->where('doctors.status', strtoupper($request->query('status')));
        }

        // Filter PIC jika ada
        if ($request->filled('pic') && $request->query('pic') !== 'ALL') {
            $query->where('doctors.assigned_pic_id', $request->query('pic'));
        }

        $rawDoctors = $query->orderBy('doctors.full_name')->get();

        // Hitung metrik ringkasan dari query
        $total = $rawDoctors->count();
        $complete = $rawDoctors->where('status', 'COMPLETE')->count();
        $incomplete = $rawDoctors->where('status', 'INCOMPLETE')->count();
        $pendingReview = $rawDoctors->filter(fn($doc) => (float) ($doc->pending_credits ?? 0) > 0)->count();

        $now = Carbon::now();
        $critical = $rawDoctors->filter(function ($doc) use ($now) {
            if ($doc->status === 'COMPLETE') return false;
            if (!$doc->sip_expiry_date) return false;
            $expiry = Carbon::parse($doc->sip_expiry_date);
            return $expiry->diffInMonths($now, false) > -6; // Sisa masa berlaku < 6 bulan
        })->count();

        $regulationSettings = SkpRegulationSetting::getActiveSettings();

        // Format data dokter untuk Blade SSR dan sinkronisasi ke JavaScript
        $formattedDoctors = $rawDoctors->map(function ($d) use ($regulationSettings, $now) {
            $target = (float) ($d->target_total_credits ?: $regulationSettings->target_total_credits);
            $achieved = (float) ($d->achieved_total_credits ?: 0.0);
            $pct = $target > 0 ? round(($achieved / $target) * 100, 1) : 0.0;

            // Perhitungan Tahun Berjalan Siklus 5 Tahun (hanya jika periode terdaftar)
            $hasPeriod = !empty($d->start_date) && !empty($d->end_date);
            $startDate = $hasPeriod ? Carbon::parse($d->start_date) : null;
            $endDate = $hasPeriod ? Carbon::parse($d->end_date) : null;
            if ($hasPeriod) {
                $elapsedMonths = (int) round(min(60, max(0, $startDate->diffInMonths($now))));
                $currentYear = min(5, max(1, (int) floor($elapsedMonths / 12) + 1));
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

            // Inisial nama dokter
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

            $targetTot = (float) ($target ?: 160.0);
            $targetPel = (float) ($d->target_pelayanan_credits ?: $regulationSettings->target_pelayanan_credits);
            $targetPeng = (float) ($d->target_pengabdian_credits ?: $regulationSettings->target_pengabdian_credits);
            $targetPemb = (float) ($d->target_pembelajaran_credits ?: $regulationSettings->target_pembelajaran_credits);

            $achPel = (float) ($d->achieved_pelayanan_credits ?: 0);
            $achPeng = (float) ($d->achieved_pengabdian_credits ?: 0);
            $achPemb = (float) ($d->achieved_pembelajaran_credits ?: 0);
            $pendingCredits = (float) ($d->pending_credits ?? 0);

            $isDocComplete = SkpEvaluator::isCompositionComplete($achPel, $achPemb, $achPeng, $pendingCredits, $regulationSettings);
            $cleanStatus = $isDocComplete ? 'Complete' : 'Incomplete';

            // Hitung status masa berlaku SIP (AKTIF | AKAN_HABIS | EXPIRED)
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
                'pendingCredits' => (float) ($d->pending_credits ?? 0),
                'pelayananCredits' => (float) ($d->achieved_pelayanan_credits ?: 0),
                'pengabdianCredits' => (float) ($d->achieved_pengabdian_credits ?: 0),
                'pembelajaranCredits' => (float) ($d->achieved_pembelajaran_credits ?: 0),
                'targetPelayananCredits' => (float) ($d->target_pelayanan_credits ?: $regulationSettings->target_pelayanan_credits),
                'targetPengabdianCredits' => (float) ($d->target_pengabdian_credits ?: $regulationSettings->target_pengabdian_credits),
                'targetPembelajaranCredits' => (float) ($d->target_pembelajaran_credits ?: $regulationSettings->target_pembelajaran_credits),
                'targetFlexibilityCredits' => 0.0,
                'lastActivity' => $d->kemenkes_updated_at ? Carbon::parse($d->kemenkes_updated_at)->format('d M Y, H.i') : '-',
                'dashboardUpdatedAt' => $d->dashboard_updated_at ? Carbon::parse($d->dashboard_updated_at)->format('d M Y H:i') : '-',
                'kemenkesUpdatedAt' => $d->kemenkes_updated_at ? Carbon::parse($d->kemenkes_updated_at)->format('d M Y H:i') : '-',
            ];
        })->values()->all();

        // Ambil data referensi filter
        $branches = DB::table('pogi_branches')->orderBy('branch_name')->get();
        $provinces = DB::table('provinces')->orderBy('name')->get();
        $institutions = DB::table('institutions')
            ->leftJoin('provinces', 'institutions.province_id', '=', 'provinces.id')
            ->select('institutions.*', 'provinces.name as province')
            ->orderBy('institutions.name')
            ->get();
        $adminPogiList = DB::table('users')->where('role', 'ADMIN_POGI')->where('is_active', true)->orderBy('full_name')->get();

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
                        $q->orWhereRaw('LOWER(email) = ?', [strtolower(trim((string) $user->email))]);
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
        if (!$doctorRow) {
            // Ambil dokter pertama jika ID tidak ditemukan (dengan filter cabang jika Admin Cabang)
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

            $showRoleStr = $user?->role instanceof SystemRole ? $user->role->value : strtoupper((string) ($user?->role ?? ''));
            if ($user && $user->isAdminCabang() && $user->branch_id) {
                $fallbackQuery->where('doctors.branch_id', $user->branch_id);
            } elseif ($showRoleStr === 'ADMIN_POGI') {
                $fallbackQuery->where('doctors.assigned_pic_id', $user->id);
            }

            $doctorRow = $fallbackQuery->first();
        }

        if (!$doctorRow) {
            return redirect()->route('doctors.index')
                ->with('info', 'Data dokter belum tersedia atau tidak ditemukan.');
        }

        // Isolasi multi-tenant ketat untuk ADMIN_CABANG & PIC binaan untuk ADMIN_POGI
        $showRoleStr = $user?->role instanceof SystemRole ? $user->role->value : strtoupper((string) ($user?->role ?? ''));
        if ($user && $user->isAdminCabang()) {
            if (empty($user->branch_id) || ($doctorRow && $doctorRow->branch_id !== $user->branch_id)) {
                abort(403, 'Akses ditolak: Anda hanya berwenang memantau dokter di wilayah cabang Anda sendiri.');
            }
        } elseif ($showRoleStr === 'ADMIN_POGI') {
            if ($doctorRow && $doctorRow->assigned_pic_id !== $user->id) {
                abort(403, 'Akses ditolak: Anda hanya berwenang memantau dokter binaan PIC Anda sendiri.');
            }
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

        // Audit logs untuk dokter ini
        $auditLogs = [];
        if ($doctorRow) {
            $auditLogs = DB::table('audit_logs')
                ->leftJoin('users', 'audit_logs.user_id', '=', 'users.id')
                ->where('audit_logs.entity_id', $doctorRow->id)
                ->orWhere('audit_logs.new_values', 'like', "%{$doctorRow->id}%")
                ->select('audit_logs.*', 'users.full_name as actor_name', 'users.role as actor_role')
                ->orderBy('audit_logs.created_at', 'desc')
                ->limit(10)
                ->get();
        }

        $adminPogiList = DB::table('users')->where('role', 'ADMIN_POGI')->where('is_active', true)->orderBy('full_name')->get();

        $decryptedLmsPass = null;
        $canViewLmsPass = $doctorRow && !empty($doctorRow->plataran_sehat_pass_encrypted) && (
            $showRoleStr === 'SUPER_ADMIN'
            || ($showRoleStr === 'ADMIN_POGI' && $doctorRow->assigned_pic_id === $user?->id)
            || ($user && method_exists($user, 'isDoctor') && $user->isDoctor() && ($doctorRow->user_id === $user->id || strcasecmp((string) $doctorRow->email, (string) $user->email) === 0))
        );
        if ($canViewLmsPass) {
            try {
                $decryptedLmsPass = Crypt::decryptString($doctorRow->plataran_sehat_pass_encrypted);
            } catch (\Throwable) {
                $decryptedLmsPass = (string) $doctorRow->plataran_sehat_pass_encrypted;
            }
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

        // Resolve branch / province
        $province = $request->filled('province')
            ? DB::table('provinces')->where('name', 'like', '%' . $request->input('province') . '%')->first()
            : null;
        $branch = null;
        if ($request->filled('branch_id')) {
            $branch = DB::table('pogi_branches')->where('id', $request->input('branch_id'))->first();
        }
        if (!$branch && $province) {
            $branch = DB::table('pogi_branches')->where('province_id', $province->id)->first();
        }
        if (!$branch) {
            $branch = DB::table('pogi_branches')->first();
        }

        // Resolve institution
        $institution = $request->filled('institution')
            ? DB::table('institutions')->where('name', 'like', '%' . $request->input('institution') . '%')->first()
            : null;

        // Resolve PIC: hanya boleh ADMIN_POGI
        $pic = null;
        if ($request->filled('assigned_pic_id')) {
            $pic = DB::table('users')
                ->where('role', 'ADMIN_POGI')
                ->where('is_active', true)
                ->where('id', $request->input('assigned_pic_id'))
                ->first();
        } elseif ($request->filled('assigned_to')) {
            $pic = DB::table('users')
                ->where('role', 'ADMIN_POGI')
                ->where('is_active', true)
                ->where('full_name', 'like', '%' . $request->input('assigned_to') . '%')
                ->first();
        }

        $npaPogi = $request->filled('npa_pogi') ? trim((string) $request->input('npa_pogi')) : null;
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

        $insertData = [
            'id' => $doctorId,
            'user_id' => null,
            'npa_pogi' => $npaPogi,
            'full_name' => $request->input('name'),
            'specialization_title' => 'Sp.OG',
            'nik_encrypted' => $rawNik !== '' ? NikCipher::encrypt($rawNik) : null,
            'nik_hash' => $rawNik !== '' ? NikCipher::hash($rawNik) : null,
            'str_number' => $request->input('str'),
            'sip_number' => $sipNumber,
            'sip_expiry_date' => $sipExpiryDate,
            'email' => $email,
            'whatsapp_number' => $phone,
            'branch_id' => $request->input('branch_id') ?: $branch?->id,
            'province_id' => $province?->id ?? ($branch?->province_id ?? '31'),
            'primary_institution_id' => $institution?->id,
            'assigned_pic_id' => $pic?->id,
            'plataran_sehat_username' => $lmsUser ? trim($lmsUser) : null,
            'plataran_sehat_pass_encrypted' => $lmsPass ? Crypt::encryptString(trim($lmsPass)) : null,
            'status' => 'INCOMPLETE',
            'dashboard_updated_at' => $now,
            'kemenkes_updated_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ];
        if (Schema::hasColumn('doctors', 'birth_place')) {
            $insertData['birth_place'] = $birthPlace;
        }
        if (Schema::hasColumn('doctors', 'birth_date')) {
            $insertData['birth_date'] = $birthDate;
        }
        if (Schema::hasColumn('doctors', 'address')) {
            $insertData['address'] = $address;
        }

        DB::table('doctors')->insert($insertData);

        // Parse period dates
        $periodStartVal = $request->input('period_start');
        $periodEndVal = $request->input('period_end');
        try {
            $startDate = $periodStartVal ? Carbon::parse($periodStartVal)->toDateString() : $now->copy()->startOfYear()->toDateString();
        } catch (\Throwable $e) {
            $startDate = $now->copy()->startOfYear()->toDateString();
        }
        try {
            $endDate = $periodEndVal ? Carbon::parse($periodEndVal)->toDateString() : Carbon::parse($startDate)->addYears(5)->toDateString();
        } catch (\Throwable $e) {
            $endDate = Carbon::parse($startDate)->addYears(5)->toDateString();
        }

        $regSettings = SkpRegulationSetting::getActiveSettings();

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
        $pelayananSum = (float) DB::table('skp_entries')
            ->where('doctor_id', $id)
            ->where('status', 'DONE')
            ->where('domain', 'like', '%PELAYANAN%')
            ->sum('credit_amount');

        $pengabdianSum = (float) DB::table('skp_entries')
            ->where('doctor_id', $id)
            ->where('status', 'DONE')
            ->where('domain', 'like', '%PENGABDIAN%')
            ->sum('credit_amount');

        $pembelajaranSum = (float) DB::table('skp_entries')
            ->where('doctor_id', $id)
            ->where('status', 'DONE')
            ->where('domain', 'like', '%PEMBELAJARAN%')
            ->sum('credit_amount');

        $pendingSum = (float) DB::table('skp_entries')
            ->where('doctor_id', $id)
            ->whereIn('status', ['PENDING', 'SUBMITTED'])
            ->whereExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('doctor_documents')
                    ->whereColumn('doctor_documents.skp_entry_id', 'skp_entries.id')
                    ->whereNull('doctor_documents.deleted_at');
            })
            ->sum('credit_amount');

        $totalSum = $pelayananSum + $pengabdianSum + $pembelajaranSum;
        $regSettings = SkpRegulationSetting::getActiveSettings();
        $isPeriodComplete = SkpEvaluator::isCompositionComplete($pelayananSum, $pembelajaranSum, $pengabdianSum, $pendingSum, $regSettings);

        DB::table('doctor_skp_periods')
            ->where('doctor_id', $id)
            ->where('is_active', true)
            ->update([
                'achieved_pelayanan_credits' => $pelayananSum,
                'achieved_pengabdian_credits' => $pengabdianSum,
                'achieved_pembelajaran_credits' => $pembelajaranSum,
                'achieved_total_credits' => $totalSum,
                'is_completed' => $isPeriodComplete,
                'updated_at' => $now,
            ]);

        $newDocStatus = $isPeriodComplete ? 'COMPLETE' : 'INCOMPLETE';
        DB::table('doctors')
            ->where('id', $id)
            ->update([
                'status' => $newDocStatus,
                'dashboard_updated_at' => $now,
                'kemenkes_updated_at' => $now,
                'updated_at' => $now,
            ]);

        return [
            'doctorStatus' => $newDocStatus === 'COMPLETE' ? 'Complete' : 'Incomplete',
            'rawStatus' => $newDocStatus,
            'totalCredits' => $totalSum,
            'pendingCredits' => $pendingSum,
            'pelayanan' => $pelayananSum,
            'pengabdian' => $pengabdianSum,
            'pembelajaran' => $pembelajaranSum,
            'timestamp' => $now->format('d M Y, H.i') . ' WIB',
        ];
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
        if ($roleVal === 'ADMIN_CABANG' && (empty($user->branch_id) || $doctor->branch_id !== $user->branch_id)) {
            return response()->json(['success' => false, 'status' => 'error', 'message' => 'Akses ditolak untuk dokter di luar cabang Anda.'], 403);
        }
        if ($roleVal === 'ADMIN_POGI' && $doctor->assigned_pic_id !== $user->id) {
            return response()->json(['success' => false, 'status' => 'error', 'message' => 'Akses ditolak untuk dokter di luar binaan PIC Anda.'], 403);
        }

        $now = Carbon::now();

        $submittedEntries = DB::table('skp_entries')
            ->where('doctor_id', $id)
            ->whereIn('status', ['SUBMITTED', 'PENDING'])
            ->select('id', 'created_at', 'updated_at')
            ->get();

        if ($submittedEntries->isEmpty()) {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'Tidak ada berkas berstatus Diajukan yang menunggu verifikasi.',
            ], 422);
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

        return response()->json([
            'success' => true,
            'status' => 'success',
            'message' => "Kredit SKP dokter {$doctor->full_name} berhasil diverifikasi dan disinkronkan ke basis data!",
            'data' => $recalc,
        ]);
    }

    /**
     * Unggah berkas baru dokter ke database.
     */
    public function uploadDocument(Request $request, string $id): JsonResponse
    {
        $user = Auth::user();
        $roleVal = $user?->role instanceof SystemRole ? $user->role->value : strtoupper((string) ($user?->role ?? ''));
        if (!$user || !\App\Support\Rbac::can(['btn.doctor_detail.upload_doc', 'btn.portal.upload_doc'], $user)) {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'Akses ditolak: Peran Anda tidak memiliki izin mengunggah berkas SKP dokter pada Matriks RBAC.',
            ], 403);
        }

        $doctor = DB::table('doctors')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$doctor) {
            return response()->json(['success' => false, 'status' => 'error', 'message' => 'Dokter tidak ditemukan.'], 404);
        }
        $isDoctorUser = in_array($roleVal, ['USER_DOKTER', 'DOKTER'], true);
        if ($isDoctorUser) {
            $ownsDoctor = ($doctor->user_id && $doctor->user_id === $user->id)
                || ($doctor->email && strcasecmp((string) $doctor->email, (string) $user->email) === 0);
            if (!$ownsDoctor) {
                return response()->json(['success' => false, 'status' => 'error', 'message' => 'Akses ditolak: Anda hanya berwenang mengunggah berkas milik Anda sendiri.'], 403);
            }
        } elseif ($roleVal === 'ADMIN_CABANG' && (empty($user->branch_id) || $doctor->branch_id !== $user->branch_id)) {
            return response()->json(['success' => false, 'status' => 'error', 'message' => 'Akses ditolak untuk dokter di luar cabang Anda.'], 403);
        } elseif ($roleVal === 'ADMIN_POGI' && $doctor->assigned_pic_id !== $user->id) {
            return response()->json(['success' => false, 'status' => 'error', 'message' => 'Akses ditolak untuk dokter di luar binaan PIC Anda.'], 403);
        }

        $request->validate([
            'filename' => 'required|string|max:255',
            'category' => 'required|string|in:Pembelajaran,Pelayanan,Pengabdian,Administrasi',
            'skp_value' => 'nullable|numeric|min:0',
            'google_drive_url' => 'required|url',
            'doc_req_code' => 'nullable|string|max:50',
            'doc_req_name' => 'nullable|string|max:255',
            'skp_entry_id' => 'nullable|string|max:36',
            'submit_now' => 'nullable|boolean',
        ], [
            'google_drive_url.required' => 'Tautan Google Drive wajib diisi sesuai kebijakan Anti-Storage Bloat (RULES.md Bab 8).',
            'google_drive_url.url' => 'Format tautan Google Drive tidak valid.',
        ]);

        $now = Carbon::now();
        $domain = strtoupper($request->input('category', 'PEMBELAJARAN'));
        $skpValue = (float) ($request->input('skp_value') ?: 0);
        $docReqCode = $request->input('doc_req_code');
        $docReqName = $request->input('doc_req_name');
        $reqEntryId = trim((string) $request->input('skp_entry_id', ''));

        $existingEntry = null;
        if ($reqEntryId !== '') {
            $existingEntry = DB::table('skp_entries')
                ->where('id', $reqEntryId)
                ->where('doctor_id', $id)
                ->first();

            if (!$existingEntry) {
                return response()->json([
                    'success' => false,
                    'status' => 'error',
                    'message' => 'Entri kegiatan SKP tidak ditemukan untuk dokter ini.',
                ], 404);
            }
        }

        $entryStatus = $request->boolean('submit_now', $existingEntry !== null) ? 'SUBMITTED' : 'NOT_SUBMITTED';
        $entryTitle = $existingEntry
            ? (string) $existingEntry->title
            : ($docReqCode
                ? "[{$docReqCode}] " . ($docReqName ?: 'Pemenuhan Dokumen') . ': ' . $request->input('filename')
                : 'Pengajuan Bukti Fisik: ' . $request->input('filename'));
        
        $period = DB::table('doctor_skp_periods')->where('doctor_id', $id)->where('is_active', true)->first();
        if (!$period) {
            $period = DB::table('doctor_skp_periods')->where('doctor_id', $id)->first();
        }
        if (!$period) {
            $periodId = (string) Str::uuid();
            $regSettings = SkpRegulationSetting::getActiveSettings();
            DB::table('doctor_skp_periods')->insert([
                'id' => $periodId,
                'doctor_id' => $id,
                'cycle_number' => 1,
                'start_date' => $now->toDateString(),
                'end_date' => Carbon::now()->addYears(5)->toDateString(),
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
            $period = (object) ['id' => $periodId];
        }

        $categoryRow = DB::table('event_categories')->where('domain', $domain)->first()
            ?? DB::table('event_categories')->first();
        $categoryId = $categoryRow?->id ?? (string) Str::uuid();

        $resolvedDomain = $existingEntry
            ? (string) ($existingEntry->domain ?: (in_array($domain, ['PEMBELAJARAN', 'PELAYANAN', 'PENGABDIAN']) ? $domain : 'PEMBELAJARAN'))
            : (in_array($domain, ['PEMBELAJARAN', 'PELAYANAN', 'PENGABDIAN']) ? $domain : 'PEMBELAJARAN');
        $resolvedSkpValue = ($existingEntry && $skpValue <= 0)
            ? (float) ($existingEntry->credit_amount ?? 0)
            : $skpValue;

        if ($existingEntry && !empty($existingEntry->period_id)) {
            $entryPeriod = DB::table('doctor_skp_periods')->where('id', $existingEntry->period_id)->first();
            if ($entryPeriod) {
                $period = $entryPeriod;
            }
        }

        // 1. Attach to existing SKP Entry OR Insert a new SKP Entry
        if ($existingEntry) {
            $entryId = (string) $existingEntry->id;
            DB::table('skp_entries')->where('id', $entryId)->update([
                'credit_amount' => $resolvedSkpValue,
                'status' => $entryStatus,
                'rejection_reason' => null,
                'verified_by_user_id' => null,
                'verified_at' => null,
                'updated_at' => $now,
            ]);
        } else {
            $entryId = (string) Str::uuid();
            DB::table('skp_entries')->insert([
                'id' => $entryId,
                'doctor_id' => $id,
                'period_id' => $period->id,
                'event_id' => null,
                'category_id' => $categoryId,
                'domain' => $resolvedDomain,
                'title' => $entryTitle,
                'activity_date' => $now->toDateString(),
                'credit_amount' => $resolvedSkpValue,
                'status' => $entryStatus,
                'verified_by_user_id' => null,
                'verified_at' => null,
                'rejection_reason' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 2. Insert Doctor Document (URL-only storage; binary metadata remains null)
        $docId = (string) Str::uuid();
        $driveUrl = (string) $request->input('google_drive_url');
        $docType = $docReqCode ?: ('SERTIFIKAT_' . $resolvedDomain);
        DB::table('doctor_documents')->insert([
            'id' => $docId,
            'doctor_id' => $id,
            'skp_entry_id' => $entryId,
            'document_type' => $docType,
            'file_name' => $request->input('filename'),
            'google_drive_url' => $driveUrl,
            'file_size_bytes' => null,
            'mime_type' => 'application/pdf',
            'storage_bucket' => 'google-drive',
            'storage_object_key' => null,
            'sha256_checksum' => hash('sha256', $driveUrl),
            'is_verified' => false,
            'verified_by_user_id' => null,
            'verified_at' => null,
            'uploaded_by_user_id' => $user->id,
            'created_at' => $now,
            'deleted_at' => null,
        ]);

        DB::table('doctors')->where('id', $id)->update([
            'dashboard_updated_at' => $now,
            'updated_at' => $now,
        ]);

        if ($entryStatus === 'SUBMITTED') {
            $this->recalculateDoctorSkpState($id, $now);
        }

        DB::table('audit_logs')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'action' => 'UPLOAD_DOCUMENT',
            'entity_name' => 'doctor_documents',
            'entity_id' => $docId,
            'new_values' => json_encode([
                'doctor_id' => $id,
                'skp_entry_id' => $entryId,
                'file_name' => $request->input('filename'),
                'domain' => $resolvedDomain,
                'credit_amount' => $resolvedSkpValue,
                'google_drive_url' => $driveUrl,
                'status' => $entryStatus,
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => $now,
        ]);

        $cycleYearNow = 1;
        $targetDate = ($existingEntry && !empty($existingEntry->activity_date))
            ? Carbon::parse($existingEntry->activity_date)
            : $now;
        if (!empty($period->start_date)) {
            $periodStart = Carbon::parse($period->start_date);
            if ($targetDate->gte($periodStart)) {
                $cycleYearNow = min(5, max(1, (int) floor($periodStart->diffInMonths($targetDate) / 12) + 1));
            }
        }

        return response()->json([
            'success' => true,
            'status' => 'success',
            'skp_entry_id' => $entryId,
            'entry_status' => $entryStatus,
            'message' => $entryStatus === 'SUBMITTED'
                ? 'Tautan bukti SKP berhasil disimpan dan diajukan untuk verifikasi.'
                : 'Tautan bukti SKP berhasil disimpan sebagai draf.',
            'entry' => [
                'id' => $entryId,
                'title' => $entryTitle,
                'category' => $request->input('category'),
                'domain' => $request->input('category'),
                'cycle_year' => $cycleYearNow,
                'credit' => $resolvedSkpValue,
                'credits' => $resolvedSkpValue,
                'status' => $entryStatus,
            ],
            'document' => [
                'id' => $docId,
                'skp_entry_id' => $entryId,
                'filename' => $request->input('filename'),
                'name' => $request->input('filename'),
                'category' => $request->input('category'),
                'domain' => $request->input('category'),
                'cycle_year' => $cycleYearNow,
                'skpValue' => $resolvedSkpValue,
                'driveUrl' => $driveUrl,
                'size' => null,
                'status' => $entryStatus,
                'uploadedInternal' => $now->format('d M Y, H.i') . ' WIB',
                'uploadedKemenkes' => 'Menunggu Verifikasi',
                'doc_req_code' => $docReqCode,
            ],
        ]);
    }

    /**
     * Ubah status siklus verifikasi dokumen dokter di database sesuai alur kepatuhan.
     */
    public function updateDocumentStatus(Request $request, string $id, string $docId): JsonResponse
    {
        $user = Auth::user();
        $roleVal = $user?->role instanceof SystemRole ? $user->role->value : strtoupper((string) ($user?->role ?? ''));
        if (!$user || !\App\Support\Rbac::can(['btn.doctor_detail.doc_status', 'btn.portal.upload_doc'], $user)) {
            return response()->json(['success' => false, 'status' => 'error', 'message' => 'Akses ditolak.'], 403);
        }

        $request->validate([
            'status' => 'required|string|in:NOT_SUBMITTED,SUBMITTED,DONE,REJECTED',
            'verified_credit_amount' => 'nullable|numeric|min:0|max:160',
            'reason' => 'nullable|string|max:500',
        ]);

        $status = strtoupper((string) $request->input('status'));
        $now = Carbon::now();

        $doctor = DB::table('doctors')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$doctor) {
            return response()->json(['success' => false, 'status' => 'error', 'message' => 'Dokter tidak ditemukan.'], 404);
        }

        $isDoctorUser = in_array($roleVal, ['USER_DOKTER', 'DOKTER'], true);
        if ($isDoctorUser) {
            $ownsDoctor = ($doctor->user_id && $doctor->user_id === $user->id)
                || ($doctor->email && strcasecmp((string) $doctor->email, (string) $user->email) === 0);
            if (!$ownsDoctor || $status !== 'SUBMITTED') {
                return response()->json(['success' => false, 'status' => 'error', 'message' => 'Akses ditolak: Dokter hanya berwenang mengajukan berkas miliknya sendiri.'], 403);
            }
        } else {
            if ($roleVal === 'ADMIN_CABANG' && (empty($user->branch_id) || $doctor->branch_id !== $user->branch_id)) {
                return response()->json(['success' => false, 'status' => 'error', 'message' => 'Akses ditolak untuk dokter di luar cabang Anda.'], 403);
            }
            if ($roleVal === 'ADMIN_POGI' && $doctor->assigned_pic_id !== $user->id) {
                return response()->json(['success' => false, 'status' => 'error', 'message' => 'Akses ditolak untuk dokter di luar binaan PIC Anda.'], 403);
            }
            if (in_array($status, ['DONE', 'REJECTED'], true) && !\App\Support\Rbac::can('btn.doctor_detail.doc_status', $user)) {
                return response()->json(['success' => false, 'status' => 'error', 'message' => 'Akses ditolak: Peran Anda tidak memiliki izin mengesahkan atau menolak berkas pada Matriks RBAC.'], 403);
            }
        }

        $doc = DB::table('doctor_documents')->where('id', $docId)->where('doctor_id', $id)->whereNull('deleted_at')->first();
        if (!$doc) {
            return response()->json(['success' => false, 'status' => 'error', 'message' => 'Dokumen tidak ditemukan.'], 404);
        }

        $entry = $doc->skp_entry_id ? DB::table('skp_entries')->where('id', $doc->skp_entry_id)->first() : null;
        $currentStatus = strtoupper((string) ($entry?->status ?? ($doc->is_verified ? 'DONE' : 'NOT_SUBMITTED')));

        if ($currentStatus === 'DONE') {
            return response()->json(['success' => false, 'status' => 'error', 'message' => 'Dokumen yang sudah disahkan (DONE) bersifat final dan tidak dapat diubah kembali.'], 422);
        }
        if ($currentStatus === 'NOT_SUBMITTED' && $status !== 'SUBMITTED') {
            return response()->json(['success' => false, 'status' => 'error', 'message' => 'Berkas masih berstatus Draf dan harus diajukan (SUBMITTED) sebelum diverifikasi.'], 422);
        }
        if ($currentStatus === 'REJECTED' && $status !== 'SUBMITTED') {
            return response()->json(['success' => false, 'status' => 'error', 'message' => 'Berkas yang ditolak harus diajukan ulang (SUBMITTED) terlebih dahulu.'], 422);
        }
        if (in_array($currentStatus, ['SUBMITTED', 'PENDING'], true) && !in_array($status, ['DONE', 'REJECTED'], true)) {
            return response()->json(['success' => false, 'status' => 'error', 'message' => 'Berkas yang telah diajukan hanya dapat disahkan (DONE) atau ditolak (REJECTED).'], 422);
        }

        $isVerified = ($status === 'DONE');
        DB::table('doctor_documents')->where('id', $docId)->update([
            'is_verified' => $isVerified,
            'verified_by_user_id' => $isVerified ? $user->id : null,
            'verified_at' => $isVerified ? $now : null,
        ]);

        $oldCredit = $entry ? (float) $entry->credit_amount : null;
        $newCredit = $oldCredit;
        if ($doc->skp_entry_id) {
            $entryUpdate = [
                'status' => $status,
                'verified_by_user_id' => $isVerified ? $user->id : null,
                'verified_at' => $isVerified ? $now : null,
                'rejection_reason' => $status === 'REJECTED' ? ($request->input('reason') ?: 'Ditolak oleh Admin Verifikator') : null,
                'updated_at' => $now,
            ];
            if ($isVerified && $request->filled('verified_credit_amount')) {
                $newCredit = round((float) $request->input('verified_credit_amount'), 2);
                $entryUpdate['credit_amount'] = $newCredit;
            }
            DB::table('skp_entries')->where('id', $doc->skp_entry_id)->update($entryUpdate);
        }

        $recalc = $this->recalculateDoctorSkpState($id, $now);

        if (in_array($status, ['DONE', 'REJECTED'], true)) {
            $submittedAt = Carbon::parse($entry?->updated_at ?? $doc->created_at ?? $now);
            $turnaroundSeconds = max(1, (int) $submittedAt->diffInSeconds($now));

            DB::table('verifier_performance_logs')->insert([
                'id' => (string) Str::uuid(),
                'verifier_user_id' => $user->id,
                'doctor_id' => $id,
                'document_id' => $docId,
                'action_type' => $status === 'DONE' ? 'DOCUMENT_VERIFIED' : 'DOCUMENT_REJECTED',
                'turnaround_time_seconds' => $turnaroundSeconds,
                'created_at' => $now,
            ]);
            DB::table('audit_logs')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'action' => $status === 'DONE' ? 'VERIFY_DOCUMENT_INLINE' : 'REJECT_DOCUMENT_INLINE',
                'entity_name' => 'doctor_documents',
                'entity_id' => $docId,
                'old_values' => json_encode([
                    'status' => $currentStatus,
                    'credit_amount' => $oldCredit,
                ]),
                'new_values' => json_encode([
                    'doctor_id' => $id,
                    'file_name' => $doc->file_name,
                    'status' => $status,
                    'old_credit' => $oldCredit,
                    'new_credit' => $newCredit,
                    'total_credits' => $recalc['totalCredits'],
                ]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => $now,
            ]);
        } elseif ($status === 'SUBMITTED') {
            DB::table('audit_logs')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'action' => 'SUBMIT_DOCUMENT',
                'entity_name' => 'doctor_documents',
                'entity_id' => $docId,
                'old_values' => json_encode(['status' => $currentStatus]),
                'new_values' => json_encode([
                    'doctor_id' => $id,
                    'file_name' => $doc->file_name,
                    'status' => 'SUBMITTED',
                ]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => $now,
            ]);
        }

        return response()->json([
            'success' => true,
            'status' => 'success',
            'message' => "Status berkas {$doc->file_name} berhasil diperbarui menjadi: {$status}",
            'timestamp' => $recalc['timestamp'],
            'data' => $recalc,
        ]);
    }

    /**
     * Validasi otorisasi operasional & lingkup PIC/Cabang untuk perubahan dokumen atau entri SKP.
     *
     * @return array{doctor: ?object, error: ?JsonResponse}
     */
    private function resolveOperationalDoctorScope(string $id): array
    {
        $user = Auth::user();
        $roleVal = $user?->role instanceof SystemRole ? $user->role->value : strtoupper((string) ($user?->role ?? ''));
        if (!$user || !\App\Support\Rbac::can(['btn.doctor_detail.doc_status', 'btn.doctor_detail.upload_doc'], $user)) {
            return ['doctor' => null, 'error' => response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403)];
        }

        $doctor = DB::table('doctors')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$doctor) {
            return ['doctor' => null, 'error' => response()->json(['success' => false, 'message' => 'Dokter tidak ditemukan.'], 404)];
        }

        if ($roleVal === 'ADMIN_CABANG' && (empty($user->branch_id) || $doctor->branch_id !== $user->branch_id)) {
            return ['doctor' => null, 'error' => response()->json(['success' => false, 'message' => 'Akses ditolak untuk dokter di luar cabang Anda.'], 403)];
        }
        if ($roleVal === 'ADMIN_POGI' && $doctor->assigned_pic_id !== $user->id) {
            return ['doctor' => null, 'error' => response()->json(['success' => false, 'message' => 'Akses ditolak untuk dokter di luar binaan PIC Anda.'], 403)];
        }
        if (in_array($roleVal, ['USER_DOKTER', 'DOKTER'], true)) {
            $ownsDoctor = ($doctor->user_id && $doctor->user_id === $user->id)
                || ($doctor->email && strcasecmp((string) $doctor->email, (string) $user->email) === 0);
            if (!$ownsDoctor) {
                return ['doctor' => null, 'error' => response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403)];
            }
        }

        return ['doctor' => $doctor, 'error' => null];
    }

    /**
     * Periksa apakah dokumen bukti sudah disahkan/terverifikasi sehingga bersifat final.
     */
    private function isDocumentVerifiedLocked(object $doc): bool
    {
        if (!empty($doc->is_verified)) {
            return true;
        }
        if (!empty($doc->skp_entry_id)) {
            $entryStatus = strtoupper((string) (DB::table('skp_entries')->where('id', $doc->skp_entry_id)->value('status') ?? ''));
            if (in_array($entryStatus, ['DONE', 'VERIFIED'], true)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Periksa apakah entri kegiatan SKP sudah terverifikasi sehingga bersifat final.
     */
    private function isSkpEntryVerifiedLocked(object $entry): bool
    {
        return in_array(strtoupper((string) ($entry->status ?? '')), ['DONE', 'VERIFIED'], true);
    }

    /**
     * Perbarui metadata berkas bukti SKP (nama berkas, tautan G-Drive, ranah, & nilai SKP terkait).
     */
    public function updateDocument(Request $request, string $id, string $docId): JsonResponse
    {
        $scope = $this->resolveOperationalDoctorScope($id);
        if ($scope['error']) {
            return $scope['error'];
        }

        $validated = $request->validate([
            'file_name' => 'required|string|max:255',
            'google_drive_url' => 'required|url|max:1000',
            'domain' => 'nullable|string|in:PEMBELAJARAN,PELAYANAN,PENGABDIAN',
            'credit_amount' => 'nullable|numeric|min:0|max:160',
        ]);

        $doc = DB::table('doctor_documents')
            ->where('id', $docId)
            ->where('doctor_id', $id)
            ->whereNull('deleted_at')
            ->first();

        if (!$doc) {
            return response()->json(['success' => false, 'message' => 'Dokumen tidak ditemukan.'], 404);
        }
        if ($this->isDocumentVerifiedLocked($doc)) {
            return response()->json(['success' => false, 'message' => 'Berkas yang sudah disahkan/terverifikasi bersifat final dan tidak dapat diedit atau dihapus.'], 422);
        }

        $user = Auth::user();
        $now = Carbon::now();
        $newFileName = trim($validated['file_name']);
        $newDriveUrl = trim($validated['google_drive_url']);

        DB::transaction(function () use ($doc, $docId, $validated, $newFileName, $newDriveUrl, $now) {
            $docUpdate = [
                'file_name' => $newFileName,
                'google_drive_url' => $newDriveUrl,
                'sha256_checksum' => hash('sha256', $newDriveUrl),
            ];
            if (!empty($validated['domain'])) {
                $docUpdate['document_type'] = 'SERTIFIKAT_' . $validated['domain'];
            }
            DB::table('doctor_documents')->where('id', $docId)->update($docUpdate);

            if ($doc->skp_entry_id) {
                $entryUpdate = ['updated_at' => $now];
                if (!empty($validated['domain'])) {
                    $catRow = DB::table('event_categories')->where('domain', $validated['domain'])->first();
                    $entryUpdate['domain'] = $validated['domain'];
                    if ($catRow) {
                        $entryUpdate['category_id'] = $catRow->id;
                    }
                }
                if (array_key_exists('credit_amount', $validated) && $validated['credit_amount'] !== null) {
                    $entryUpdate['credit_amount'] = round((float) $validated['credit_amount'], 2);
                }
                DB::table('skp_entries')->where('id', $doc->skp_entry_id)->update($entryUpdate);
            }
        });

        $recalc = $this->recalculateDoctorSkpState($id, $now);

        DB::table('audit_logs')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'action' => 'UPDATE_DOCTOR_DOCUMENT',
            'entity_name' => 'doctor_documents',
            'entity_id' => $docId,
            'old_values' => json_encode([
                'file_name' => $doc->file_name,
                'google_drive_url' => $doc->google_drive_url,
            ]),
            'new_values' => json_encode([
                'doctor_id' => $id,
                'file_name' => $newFileName,
                'google_drive_url' => $newDriveUrl,
                'total_credits' => $recalc['totalCredits'],
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => $now,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Berkas {$newFileName} berhasil diperbarui.",
            'data' => $recalc,
        ]);
    }

    /**
     * Hapus lunak (soft-delete) berkas bukti SKP dokter & hitung ulang akumulasi pending/total SKP.
     */
    public function deleteDocument(Request $request, string $id, string $docId): JsonResponse
    {
        $scope = $this->resolveOperationalDoctorScope($id);
        if ($scope['error']) {
            return $scope['error'];
        }

        $doc = DB::table('doctor_documents')
            ->where('id', $docId)
            ->where('doctor_id', $id)
            ->whereNull('deleted_at')
            ->first();

        if (!$doc) {
            return response()->json(['success' => false, 'message' => 'Dokumen tidak ditemukan.'], 404);
        }
        if ($this->isDocumentVerifiedLocked($doc)) {
            return response()->json(['success' => false, 'message' => 'Berkas yang sudah disahkan/terverifikasi bersifat final dan tidak dapat diedit atau dihapus.'], 422);
        }

        $user = Auth::user();
        $now = Carbon::now();

        DB::transaction(function () use ($doc, $docId, $now) {
            DB::table('doctor_documents')->where('id', $docId)->update([
                'deleted_at' => $now,
                'is_verified' => false,
            ]);

            if ($doc->skp_entry_id) {
                $remainingDocs = DB::table('doctor_documents')
                    ->where('skp_entry_id', $doc->skp_entry_id)
                    ->whereNull('deleted_at')
                    ->count();
                if ($remainingDocs === 0) {
                    $entry = DB::table('skp_entries')->where('id', $doc->skp_entry_id)->first();
                    if ($entry && strtoupper((string) $entry->status) !== 'DONE') {
                        DB::table('skp_entries')->where('id', $doc->skp_entry_id)->update([
                            'status' => 'NOT_SUBMITTED',
                            'updated_at' => $now,
                        ]);
                    }
                }
            }
        });

        $recalc = $this->recalculateDoctorSkpState($id, $now);

        DB::table('audit_logs')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'action' => 'DELETE_DOCTOR_DOCUMENT',
            'entity_name' => 'doctor_documents',
            'entity_id' => $docId,
            'old_values' => json_encode([
                'doctor_id' => $id,
                'file_name' => $doc->file_name,
                'google_drive_url' => $doc->google_drive_url,
            ]),
            'new_values' => json_encode([
                'deleted_at' => $now->toIso8601String(),
                'total_credits' => $recalc['totalCredits'],
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => $now,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Berkas {$doc->file_name} berhasil dihapus.",
            'data' => $recalc,
        ]);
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

        $validated = $request->validate([
            'title' => 'required|string|max:250',
            'domain' => 'required|string|in:PEMBELAJARAN,PELAYANAN,PENGABDIAN',
            'activity_date' => 'required|date',
            'credit_amount' => 'required|numeric|min:0|max:160',
        ]);

        $entry = DB::table('skp_entries')
            ->where('id', $entryId)
            ->where('doctor_id', $id)
            ->first();

        if (!$entry) {
            return response()->json(['success' => false, 'message' => 'Entri kegiatan SKP tidak ditemukan.'], 404);
        }
        if ($this->isSkpEntryVerifiedLocked($entry)) {
            return response()->json(['success' => false, 'message' => 'Kegiatan SKP yang sudah terverifikasi bersifat final dan tidak dapat diedit atau dihapus.'], 422);
        }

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

        DB::table('skp_entries')->where('id', $entryId)->update($updatePayload);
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

        $entry = DB::table('skp_entries')
            ->where('id', $entryId)
            ->where('doctor_id', $id)
            ->first();

        if (!$entry) {
            return response()->json(['success' => false, 'message' => 'Entri kegiatan SKP tidak ditemukan.'], 404);
        }
        if ($this->isSkpEntryVerifiedLocked($entry)) {
            return response()->json(['success' => false, 'message' => 'Kegiatan SKP yang sudah terverifikasi bersifat final dan tidak dapat diedit atau dihapus.'], 422);
        }

        $user = Auth::user();
        $now = Carbon::now();

        DB::transaction(function () use ($entryId, $now) {
            DB::table('doctor_documents')
                ->where('skp_entry_id', $entryId)
                ->update(['skp_entry_id' => null]);

            DB::table('skp_entries')->where('id', $entryId)->delete();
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
        if (!$user || !\App\Support\Rbac::can('btn.doctors.pic_assign', $user)) {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'Akses ditolak: Peran Anda tidak memiliki izin menentukan Admin PIC pengelola dokter.',
            ], 403);
        }

        $request->validate([
            'assigned_pic_id' => 'required|uuid|exists:users,id',
        ]);

        $doctor = DB::table('doctors')->where('id', $id)->first();
        if (!$doctor) {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'Data dokter tidak ditemukan.',
            ], 404);
        }

        $targetPic = DB::table('users')->where('id', $request->input('assigned_pic_id'))->first();
        if (!$targetPic || strtoupper($targetPic->role) !== 'ADMIN_POGI') {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'Admin PIC tujuan harus ber-role ADMIN_POGI.',
            ], 422);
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

        $targetPic = DB::table('users')->where('id', $request->input('assigned_pic_id'))->first();
        if (!$targetPic || strtoupper($targetPic->role) !== 'ADMIN_POGI') {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'Admin PIC tujuan harus ber-role ADMIN_POGI.',
            ], 422);
        }

        $doctorIds = $request->input('doctor_ids');
        $now = Carbon::now();

        // Update database in batch
        DB::table('doctors')->whereIn('id', $doctorIds)->update([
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
        $period = null;
        if ($doctorRow) {
            $period = DB::table('doctor_skp_periods')
                ->where('doctor_id', $doctorRow->id)
                ->where('is_active', true)
                ->first();
        }

        $nowCarbon = Carbon::now();
        $startCarbon = $period && $period->start_date ? Carbon::parse($period->start_date) : $nowCarbon->copy()->subYears(2);
        $endCarbon = $period && $period->end_date ? Carbon::parse($period->end_date) : $startCarbon->copy()->addYears(5);

        $computeCycleYear = function ($rawDate) use ($startCarbon): int {
            $parsed = $rawDate ? Carbon::parse($rawDate) : null;
            if (!$parsed || !$startCarbon || $parsed->lt($startCarbon)) {
                return 1;
            }
            return min(5, max(1, (int) floor($startCarbon->diffInMonths($parsed) / 12) + 1));
        };

        $documents = [];
        if ($doctorRow) {
            $rawDocRows = DB::table('doctor_documents')
                ->leftJoin('skp_entries', 'doctor_documents.skp_entry_id', '=', 'skp_entries.id')
                ->where('doctor_documents.doctor_id', $doctorRow->id)
                ->whereNull('doctor_documents.deleted_at')
                ->select(
                    'doctor_documents.*',
                    'skp_entries.domain',
                    'skp_entries.title as entry_title',
                    'skp_entries.credit_amount',
                    'skp_entries.status as entry_status',
                    'skp_entries.activity_date as entry_activity_date'
                )
                ->orderBy('doctor_documents.created_at', 'desc')
                ->get();

            $verifiedEntryMap = $rawDocRows
                ->filter(fn ($d) => !empty($d->is_verified) && !empty($d->skp_entry_id))
                ->pluck('id', 'skp_entry_id')
                ->all();

            $documents = $rawDocRows
                ->map(function ($doc) use ($computeCycleYear, $verifiedEntryMap) {
                    $status = 'NOT_SUBMITTED';
                    if ($doc->is_verified) {
                        $status = 'DONE';
                    } elseif ($doc->entry_status) {
                        $hasDifferentVerifiedSibling = strtoupper((string) $doc->entry_status) === 'DONE'
                            && !empty($doc->skp_entry_id)
                            && !empty($verifiedEntryMap[$doc->skp_entry_id])
                            && (string) $verifiedEntryMap[$doc->skp_entry_id] !== (string) $doc->id;
                        $status = $hasDifferentVerifiedSibling ? 'NOT_SUBMITTED' : $doc->entry_status;
                    }

                    $rawCat = strtoupper((string) ($doc->domain ?: ($doc->document_type ?: 'PEMBELAJARAN')));
                    $category = match (true) {
                        str_contains($rawCat, 'PELAYANAN') => 'Pelayanan',
                        str_contains($rawCat, 'PENGABDIAN') => 'Pengabdian',
                        str_contains($rawCat, 'ADMIN') => 'Administrasi',
                        default => 'Pembelajaran',
                    };

                    $internalDate = $doc->created_at ? Carbon::parse($doc->created_at)->format('d M Y, H.i') . ' WIB' : '-';
                    $kemenkesDate = $doc->verified_at
                        ? Carbon::parse($doc->verified_at)->format('d M Y, H.i') . ' WIB'
                        : ($doc->is_verified ? Carbon::parse($doc->created_at)->format('d M Y, H.i') . ' WIB' : 'Menunggu Sinkronisasi');
                    $cycleYear = $computeCycleYear($doc->entry_activity_date ?: $doc->created_at);
                    $createdShort = $doc->created_at ? Carbon::parse($doc->created_at)->format('d M Y') : '-';

                    return [
                        'id' => (string) $doc->id,
                        'skp_entry_id' => $doc->skp_entry_id ? (string) $doc->skp_entry_id : null,
                        'filename' => $doc->file_name,
                        'file_name' => $doc->file_name,
                        'name' => $doc->file_name,
                        'category' => $category,
                        'domain' => $category,
                        'cycle_year' => $cycleYear,
                        'skpValue' => (float) ($doc->credit_amount ?: 0),
                        'status' => $status,
                        'sync_status' => $status === 'DONE' ? 'TERVERIFIKASI' : ($status === 'REJECTED' ? 'DITOLAK' : 'MENUNGGU VERIFIKASI'),
                        'driveUrl' => $doc->google_drive_url,
                        'drive_url' => $doc->google_drive_url,
                        'size' => $doc->file_size_bytes ? round($doc->file_size_bytes / 1048576, 1) . ' MB' : ($doc->google_drive_url ? 'Tautan Google Drive' : '-'),
                        'uploadedInternal' => $internalDate,
                        'uploadedKemenkes' => $kemenkesDate,
                        'uploaded_at' => $createdShort,
                        'createdAt' => $createdShort,
                    ];
                })
                ->all();
        }

        $formattedEntries = [];
        if ($doctorRow) {
            $rawEntries = DB::table('skp_entries')
                ->where('doctor_id', $doctorRow->id)
                ->orderBy('activity_date', 'desc')
                ->orderBy('created_at', 'desc')
                ->get();

            $entryDocMap = DB::table('doctor_documents')
                ->where('doctor_id', $doctorRow->id)
                ->whereNull('deleted_at')
                ->whereNotNull('skp_entry_id')
                ->pluck('id', 'skp_entry_id')
                ->all();

            $formattedEntries = $rawEntries->map(function ($e) use ($doctorRow, $entryDocMap, $startCarbon) {
                $rawDomain = strtoupper((string) ($e->domain ?: 'PEMBELAJARAN'));
                $category = match (true) {
                    str_contains($rawDomain, 'PELAYANAN') => 'Pelayanan',
                    str_contains($rawDomain, 'PENGABDIAN') => 'Pengabdian',
                    default => 'Pembelajaran',
                };

                $rawStat = strtoupper($e->status ?: '');
                $isDone = in_array($rawStat, ['DONE', 'VERIFIED']);
                $isRejected = ($rawStat === 'REJECTED');
                $hasDoc = !empty($entryDocMap[$e->id]);

                $isPending = !$isDone && !$isRejected && ($hasDoc || $rawStat === 'SUBMITTED' || $rawStat === 'PENDING');
                if ($rawStat === 'NOT_SUBMITTED' && !$hasDoc) {
                    $isPending = false;
                }

                $statusLabel = match (true) {
                    $isDone => '✓ Terverifikasi Kemenkes',
                    $isRejected => '✕ Ditolak',
                    $isPending => 'Menunggu Verifikasi',
                    default => 'Belum Ada Berkas',
                };

                $statusClass = match (true) {
                    $isDone => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                    $isRejected => 'bg-rose-50 text-rose-700 border border-rose-200',
                    $isPending => 'bg-amber-50 text-amber-700 border border-amber-200',
                    default => 'bg-slate-100 text-slate-600 border border-slate-200',
                };

                $actDate = $e->activity_date ? Carbon::parse($e->activity_date) : null;
                $cycleYear = 1;
                if ($actDate && $startCarbon) {
                    if ($actDate->lt($startCarbon)) {
                        $cycleYear = 1;
                    } else {
                        $diffMonths = $startCarbon->diffInMonths($actDate);
                        $cycleYear = min(5, max(1, (int) floor($diffMonths / 12) + 1));
                    }
                }

                return [
                    'id' => (string) $e->id,
                    'title' => $e->title,
                    'category' => $category,
                    'domain' => $category,
                    'date' => $e->activity_date ? Carbon::parse($e->activity_date)->format('d M Y') : '-',
                    'raw_date' => $e->activity_date,
                    'cycle_year' => $cycleYear,
                    'credit' => (float) ($e->credit_amount ?: 0),
                    'credits' => (float) ($e->credit_amount ?: 0),
                    'organizer' => ($doctorRow->institution_name ?? null) ?: 'PP POGI / RS Jejaring',
                    'status' => $isPending ? 'PENDING' : ($isDone ? 'DONE' : ($isRejected ? 'REJECTED' : 'NOT_SUBMITTED')),
                    'rawStatus' => $rawStat,
                    'statusLabel' => $statusLabel,
                    'statusClass' => $statusClass,
                    'has_document' => $hasDoc,
                    'eventId' => $e->event_id ? substr($e->event_id, 0, 8) : null,
                ];
            })->all();

            $pendingCreditsTotal = collect($formattedEntries)
                ->where('status', 'PENDING')
                ->sum('credit');

            $doctorRow->pending_credits = (float) $pendingCreditsTotal;
        }

        $regulationSettings = SkpRegulationSetting::getActiveSettings();

        $targetTotal = (float) ($regulationSettings->target_total_credits ?: 160.0);
        $targetPel = (float) ($regulationSettings->target_pelayanan_credits ?: 96.0);
        $targetPeng = (float) ($regulationSettings->target_pengabdian_credits ?: 3.2);
        $targetPemb = (float) ($regulationSettings->target_pembelajaran_credits ?: 32.0);

        $achievedTotal = (float) ($period->achieved_total_credits ?? 0);
        $achPel = (float) ($period->achieved_pelayanan_credits ?? 0);
        $achPeng = (float) ($period->achieved_pengabdian_credits ?? 0);
        $achPemb = (float) ($period->achieved_pembelajaran_credits ?? 0);

        $totalCycleDays = max(1, $startCarbon->diffInDays($endCarbon));
        $elapsedDays = min($totalCycleDays, max(0, $startCarbon->diffInDays($nowCarbon)));
        $elapsedMonths = (int) round(min(60, max(0, $startCarbon->diffInMonths($nowCarbon))));
        $pace = SkpEvaluator::calculateAnnualPace(
            $period?->start_date,
            $period?->end_date,
            $achievedTotal,
            $regulationSettings,
            $nowCarbon,
            $period
        );
        $currentCycleYear = $pace['current_year'];
        $yearRatio = $pace['year_ratio'];
        $yearTargetTotal = $pace['year_target_total'];
        $yearTargetPel = $pace['year_target_pel'];
        $yearTargetPemb = $pace['year_target_pemb'];
        $yearTargetPeng = $pace['year_target_peng'];

        $missingFileItems = [];
        $shortfallItems = [];
        $validDocCategories = collect($documents)
            ->filter(fn ($d) => strtoupper((string) ($d['status'] ?? '')) !== 'REJECTED')
            ->pluck('category')
            ->unique()
            ->all();

        $fmtShort = fn (float $v): string => rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.');

        if (!in_array('Pelayanan', $validDocCategories)) {
            $missingFileItems[] = [
                'code' => 'DOC-REQ-01',
                'name' => 'Logbook Pelayanan Klinis / Bedah Maternal',
                'domain' => 'Pelayanan',
                'isHardMissing' => true,
                'status' => 'Wajib Segera (Missing)',
                'statusBadgeClass' => 'bg-rose-50 text-rose-700 border-rose-200',
                'reason' => "Belum ada berkas logbook pelayanan untuk target Tahun ke-{$currentCycleYear} minimal " . $fmtShort($yearTargetPel) . " SKP (dari total {$fmtShort($targetPel)} SKP / 5 tahun).",
            ];
        } elseif ($achPel < $yearTargetPel) {
            $diffPel = round($yearTargetPel - $achPel, 1);
            $shortfallItems[] = [
                'code' => 'DOC-SKP-01',
                'name' => 'Tambahan Bukti Pelayanan Klinis (Kurang ' . $fmtShort($diffPel) . ' SKP)',
                'domain' => 'Pelayanan',
                'isHardMissing' => false,
                'shortfall' => $diffPel,
                'status' => 'Kurang SKP (' . $fmtShort($achPel) . '/' . $fmtShort($yearTargetPel) . ')',
                'statusBadgeClass' => 'bg-amber-50 text-amber-800 border-amber-200',
                'reason' => "Berkas sudah ada, namun kredit Pelayanan terverifikasi baru " . $fmtShort($achPel) . " dari target Tahun ke-{$currentCycleYear} minimal " . $fmtShort($yearTargetPel) . " SKP (5 tahun: {$fmtShort($targetPel)}–{$fmtShort($regulationSettings->max_pelayanan_credits)} SKP).",
            ];
        }

        if (!in_array('Pembelajaran', $validDocCategories)) {
            $missingFileItems[] = [
                'code' => 'DOC-REQ-02',
                'name' => 'Sertifikat PIT POGI / Simposium Terakreditasi',
                'domain' => 'Pembelajaran',
                'isHardMissing' => true,
                'status' => 'Wajib Segera (Missing)',
                'statusBadgeClass' => 'bg-rose-50 text-rose-700 border-rose-200',
                'reason' => "Belum ada bukti sertifikat simposium/workshop untuk target Tahun ke-{$currentCycleYear} minimal " . $fmtShort($yearTargetPemb) . " SKP (dari total {$fmtShort($targetPemb)} SKP / 5 tahun).",
            ];
        } elseif ($achPemb < $yearTargetPemb) {
            $diffPemb = round($yearTargetPemb - $achPemb, 1);
            $shortfallItems[] = [
                'code' => 'DOC-SKP-02',
                'name' => 'Tambahan Sertifikat Pembelajaran Ilmiah (Kurang ' . $fmtShort($diffPemb) . ' SKP)',
                'domain' => 'Pembelajaran',
                'isHardMissing' => false,
                'shortfall' => $diffPemb,
                'status' => 'Kurang SKP (' . $fmtShort($achPemb) . '/' . $fmtShort($yearTargetPemb) . ')',
                'statusBadgeClass' => 'bg-amber-50 text-amber-800 border-amber-200',
                'reason' => "Berkas sudah ada, namun kredit Pembelajaran terverifikasi baru " . $fmtShort($achPemb) . " dari target Tahun ke-{$currentCycleYear} minimal " . $fmtShort($yearTargetPemb) . " SKP (5 tahun: {$fmtShort($targetPemb)}–{$fmtShort($regulationSettings->max_pembelajaran_credits)} SKP).",
            ];
        }

        if (!in_array('Pengabdian', $validDocCategories)) {
            $missingFileItems[] = [
                'code' => 'DOC-REQ-03',
                'name' => 'Surat Tugas / Bukti Pengabdian Masyarakat',
                'domain' => 'Pengabdian',
                'isHardMissing' => true,
                'status' => 'Peringatan (Warning)',
                'statusBadgeClass' => 'bg-amber-50 text-amber-800 border-amber-200',
                'reason' => "Perlu bukti kegiatan bakti sosial, edukasi KB, atau penyuluhan untuk target Tahun ke-{$currentCycleYear} minimal " . $fmtShort($yearTargetPeng) . " SKP (5 tahun: {$fmtShort($targetPeng)} SKP).",
            ];
        } elseif ($achPeng < $yearTargetPeng) {
            $diffPeng = round($yearTargetPeng - $achPeng, 1);
            $shortfallItems[] = [
                'code' => 'DOC-SKP-03',
                'name' => 'Tambahan Bukti Pengabdian Masyarakat (Kurang ' . $fmtShort($diffPeng) . ' SKP)',
                'domain' => 'Pengabdian',
                'isHardMissing' => false,
                'shortfall' => $diffPeng,
                'status' => 'Kurang SKP (' . $fmtShort($achPeng) . '/' . $fmtShort($yearTargetPeng) . ')',
                'statusBadgeClass' => 'bg-amber-50 text-amber-800 border-amber-200',
                'reason' => "Berkas sudah ada, namun kredit Pengabdian terverifikasi baru " . $fmtShort($achPeng) . " dari target Tahun ke-{$currentCycleYear} minimal " . $fmtShort($yearTargetPeng) . " SKP (5 tahun: {$fmtShort($targetPeng)}–{$fmtShort($regulationSettings->max_pengabdian_credits)} SKP).",
            ];
        }

        if (empty($missingFileItems) && empty($shortfallItems) && $countedTotal < $yearTargetTotal) {
            $remYearTotal = round(max(0, $yearTargetTotal - $countedTotal), 1);
            if ($remYearTotal > 0) {
                $shortfallItems[] = [
                    'code' => 'DOC-SKP-04',
                    'name' => "Tambahan Berkas Lintas 3 Ranah Target Thn ke-{$currentCycleYear} (Kurang " . $fmtShort($remYearTotal) . ' SKP)',
                    'domain' => 'Pelayanan',
                    'isHardMissing' => false,
                    'shortfall' => $remYearTotal,
                    'status' => 'Kurang Total (' . $fmtShort($countedTotal) . '/' . $fmtShort($yearTargetTotal) . ')',
                    'statusBadgeClass' => 'bg-amber-50 text-amber-800 border-amber-200',
                    'reason' => "Minimal tiap ranah Tahun ke-{$currentCycleYear} terpenuhi, namun total SKP terakui baru " . $fmtShort($countedTotal) . ' dari target ' . $fmtShort($yearTargetTotal) . ' SKP.',
                ];
            }
        }

        $allDetectorItems = array_merge($missingFileItems, $shortfallItems);
        $hasHardMissing = count($missingFileItems) > 0;
        $detectorSummary = match (true) {
            $hasHardMissing => "Terdeteksi " . count($missingFileItems) . " kategori berkas wajib belum memiliki dokumen bukti untuk target Tahun ke-{$currentCycleYear} ({$fmtShort($yearTargetTotal)} SKP).",
            count($shortfallItems) > 0 => "Terdeteksi " . count($shortfallItems) . " kekurangan kredit SKP terhadap target Tahun ke-{$currentCycleYear} ({$fmtShort($yearTargetTotal)} SKP). Silakan unggah berkas tambahan.",
            default => "Target berkas & kredit SKP Tahun ke-{$currentCycleYear} ({$fmtShort($yearTargetTotal)} SKP) telah terpenuhi.",
        };

        $detector = [
            'hasMissing' => $hasHardMissing,
            'hasShortfall' => count($shortfallItems) > 0,
            'missingCount' => count($allDetectorItems),
            'summary' => $detectorSummary,
            'items' => $allDetectorItems,
        ];

        $currentYearEndCarbon = $startCarbon->copy()->addYears($currentCycleYear);
        if ($currentYearEndCarbon->gt($endCarbon)) {
            $currentYearEndCarbon = $endCarbon->copy();
        }
        $rawRemainingMonths = max(0, $nowCarbon->diffInMonths($currentYearEndCarbon));
        $remainingMonths = (int) ceil($rawRemainingMonths);
        $remainingMonthsLabel = $rawRemainingMonths <= 0
            ? '0 Bulan'
            : ((abs($rawRemainingMonths - round($rawRemainingMonths)) < 0.001)
                ? ((int) round($rawRemainingMonths)) . ' Bulan'
                : '< ' . ((int) ceil($rawRemainingMonths)) . ' Bulan');

        $pendingCreditsVal = (float) ($doctorRow->pending_credits ?? 0);
        $isDocComplete = $regulationSettings->isDoctorCompositionComplete($achPel, $achPemb, $achPeng) && ($pendingCreditsVal <= 0.001) && !$hasHardMissing;
        if ($doctorRow) {
            $doctorRow->status = $isDocComplete ? 'COMPLETE' : 'INCOMPLETE';
        }

        $proratedTarget = round(min($targetTotal, ($elapsedDays / $totalCycleDays) * $targetTotal), 1);
        $paceDiff = round($achievedTotal - $proratedTarget, 1);

        $paceStatus = match (true) {
            $achievedTotal >= $targetTotal => 'COMPLETED',
            $achievedTotal >= $proratedTarget => 'ON_TRACK',
            $achievedTotal >= ($proratedTarget * 0.70) => 'BEHIND',
            default => 'CRITICAL',
        };

        $milestoneYears = [];
        $annualTarget = round($targetTotal / 5, 1);
        for ($i = 1; $i <= 5; $i++) {
            $yearTarget = round($annualTarget * $i, 1);
            $yStart = $startCarbon->copy()->addYears($i - 1)->format('Y');
            $yEnd = $startCarbon->copy()->addYears($i)->format('Y');
            $yEndDate = $startCarbon->copy()->addYears($i);
            $isCur = ($i === $currentCycleYear);

            $entriesCumForYear = (float) collect($formattedEntries)
                ->filter(function ($e) use ($yEndDate) {
                    if ($e['status'] !== 'DONE') {
                        return false;
                    }
                    if (empty($e['raw_date'])) {
                        return false;
                    }
                    return Carbon::parse($e['raw_date'])->lt($yEndDate);
                })
                ->sum('credit');

            if ($i > $currentCycleYear) {
                $cumAchievedForYear = ($achievedTotal + 0.0001 >= $yearTarget) ? $achievedTotal : 0;
                $isComplete = ($achievedTotal + 0.0001 >= $yearTarget);
                $statusLabel = $isComplete ? '✓ Terpenuhi' : 'Mendatang';
                $progPct = $isComplete ? 100 : 0;
            } elseif ($i === $currentCycleYear) {
                $cumAchievedForYear = max($entriesCumForYear, $achievedTotal);
                $isComplete = ($cumAchievedForYear + 0.0001 >= $yearTarget);
                $statusLabel = $isComplete ? '✓ Terpenuhi' : 'Sedang Berjalan';
                $rawPct = ($cumAchievedForYear / max(1, $yearTarget)) * 100;
                $progPct = $isComplete ? 100 : min(99, (int) floor($rawPct));
            } else {
                $cumAchievedForYear = max($entriesCumForYear, $achievedTotal);
                $isComplete = ($cumAchievedForYear + 0.0001 >= $yearTarget);
                $statusLabel = $isComplete ? '✓ Terpenuhi' : '⚠️ Tertinggal';
                $rawPct = ($cumAchievedForYear / max(1, $yearTarget)) * 100;
                $progPct = $isComplete ? 100 : min(99, (int) floor($rawPct));
            }

            $milestoneYears[] = [
                'year_num' => $i,
                'label' => "Tahun {$i} ({$yStart}–{$yEnd})",
                'target_cumulative' => $yearTarget,
                'achieved_cumulative' => $cumAchievedForYear,
                'is_current' => $isCur,
                'is_complete' => $isComplete,
                'status_label' => $statusLabel,
                'progress_pct' => $progPct,
            ];
        }

        $milestoneTracker = [
            'start_date' => $startCarbon->format('d M Y'),
            'end_date' => $endCarbon->format('d M Y'),
            'current_year' => $currentCycleYear,
            'elapsed_months' => $elapsedMonths,
            'remaining_months' => $remainingMonths,
            'remaining_months_label' => $remainingMonthsLabel,
            'achieved_total' => $achievedTotal,
            'target_total' => $targetTotal,
            'prorated_target' => $proratedTarget,
            'pace_diff' => $paceDiff,
            'pace_status' => $paceStatus,
            'years' => $milestoneYears,
        ];

        $kemenkesConsent = null;
        $hasActiveConsent = false;
        if ($doctorRow && Schema::hasTable('doctor_kemenkes_consents')) {
            $activeConsent = DB::table('doctor_kemenkes_consents as c')
                ->leftJoin('users as av', 'c.admin_verified_by_user_id', '=', 'av.id')
                ->where('c.doctor_id', $doctorRow->id)
                ->where('c.status', 'ACTIVE')
                ->whereDate('c.valid_until', '>=', Carbon::today()->toDateString())
                ->select('c.*', 'av.full_name as admin_verified_by_name')
                ->orderByDesc('c.signed_at')
                ->first();
            $hasActiveConsent = (bool) $activeConsent;
            $kemenkesConsent = $activeConsent ?? DB::table('doctor_kemenkes_consents as c')
                ->leftJoin('users as av', 'c.admin_verified_by_user_id', '=', 'av.id')
                ->where('c.doctor_id', $doctorRow->id)
                ->select('c.*', 'av.full_name as admin_verified_by_name')
                ->orderByDesc('c.signed_at')
                ->first();
        }

        return [
            'period' => $period,
            'documents' => $documents,
            'entries' => $formattedEntries,
            'detector' => $detector,
            'regulationSettings' => $regulationSettings,
            'milestoneTracker' => $milestoneTracker,
            'kemenkesConsent' => $kemenkesConsent,
            'hasActiveConsent' => $hasActiveConsent,
        ];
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

        if ($roleStr === 'ADMIN_CABANG' && $doctor->branch_id !== $user->branch_id) {
            return response()->json(['success' => false, 'message' => 'Akses cabang ditolak.'], 403);
        }
        if ($roleStr === 'ADMIN_POGI' && $doctor->assigned_pic_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Akses PIC binaan ditolak.'], 403);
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

        if ($roleStr === 'ADMIN_POGI') {
            $peersQuery->where('doctors.assigned_pic_id', $user->id);
        }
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
                default => $raw
                    ? ucwords(strtolower(str_replace('_', ' ', $raw)))
                    : 'Tindakan Pengelola',
            };
        };

        $adminLogs = DB::table('verifier_performance_logs as vpl')
            ->leftJoin('users as u', 'vpl.verifier_user_id', '=', 'u.id')
            ->where('vpl.doctor_id', $id)
            ->select('vpl.action_type', 'vpl.created_at', 'u.full_name as actor_name')
            ->orderByDesc('vpl.created_at')
            ->limit(15)
            ->get()
            ->map(fn($l) => [
                'action' => $formatActionLabel($l->action_type),
                'actor' => $l->actor_name ?: 'Admin POGI',
                'date' => $l->created_at ? Carbon::parse($l->created_at)->format('d M Y, H:i') : '-',
            ]);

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
        if ($roleVal === 'ADMIN_CABANG' && (empty($user->branch_id) || $doctor->branch_id !== $user->branch_id)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak untuk dokter di luar cabang Anda.'], 403);
        }
        if ($roleVal === 'ADMIN_POGI' && $doctor->assigned_pic_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak untuk dokter di luar binaan PIC Anda.'], 403);
        }

        if (!Schema::hasTable('doctor_additional_institutions')) {
            return response()->json(['success' => false, 'message' => 'Tabel multi-SIP belum tersedia.'], 422);
        }

        $validated = $request->validate([
            'institution_id' => ['nullable', 'string', 'max:36', 'exists:institutions,id'],
            'facility_name' => ['required', 'string', 'max:180'],
            'sip_number' => ['required', 'string', 'max:80'],
            'sip_expiry_date' => ['required', 'date'],
        ]);

        $existingCount = DB::table('doctor_additional_institutions')->where('doctor_id', $id)->count();
        if ($existingCount >= 2) {
            return response()->json([
                'success' => false,
                'message' => 'Maksimal 2 SIP praktik tambahan (total 3 SIP termasuk SIP Utama sesuai PP 28/2024).',
            ], 422);
        }

        $now = Carbon::now();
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
        if ($roleVal === 'ADMIN_CABANG' && (empty($user->branch_id) || $doctor->branch_id !== $user->branch_id)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak untuk dokter di luar cabang Anda.'], 403);
        }
        if ($roleVal === 'ADMIN_POGI' && $doctor->assigned_pic_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak untuk dokter di luar binaan PIC Anda.'], 403);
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
        $roleStr = $user?->role instanceof SystemRole ? $user->role->value : strtoupper((string) ($user?->role ?? ''));
        $branchId = $roleStr === 'ADMIN_CABANG' ? ($user->branch_id ?: '__unassigned_branch__') : null;
        $picUserId = $roleStr === 'ADMIN_POGI' ? $user->id : null;

        $escaped = addcslashes($rawQuery, '%_\\');
        $like = '%' . $escaped . '%';
        $cleanIdQuery = ltrim($rawQuery, '#');
        $likeCleanId = '%' . addcslashes($cleanIdQuery, '%_\\') . '%';

        // 1. Cari dokter yang sesuai kata kunci di seluruh database dalam cakupan RBAC
        $rawDoctors = DB::table('doctors as d')
            ->leftJoin('pogi_branches as b', 'd.branch_id', '=', 'b.id')
            ->leftJoin('provinces as pr', 'd.province_id', '=', 'pr.id')
            ->leftJoin('institutions as i', 'd.primary_institution_id', '=', 'i.id')
            ->leftJoin('doctor_skp_periods as period', function ($join) {
                $join->on('d.id', '=', 'period.doctor_id')
                    ->where('period.is_active', '=', true);
            })
            ->whereNull('d.deleted_at')
            ->when($branchId, fn($q) => $q->where('d.branch_id', $branchId))
            ->when($picUserId, fn($q) => $q->where('d.assigned_pic_id', $picUserId))
            ->where(function ($sub) use ($like, $likeCleanId) {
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
                'url' => '/doctors?search=' . urlencode((string) $b->branch_name),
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
                'url' => ((int) ($inst->doctors_count ?? 0) > 0 ? '/doctors?institution=' : '/doctors?search=') . urlencode((string) $inst->name),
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
        if ($roleVal === 'ADMIN_CABANG' && (empty($user->branch_id) || $doctor->branch_id !== $user->branch_id)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak: Anda hanya berwenang memverifikasi surat dokter di cabang Anda.'], 403);
        }
        if ($roleVal === 'ADMIN_POGI' && $doctor->assigned_pic_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak: Anda hanya berwenang memverifikasi surat milik dokter binaan Anda.'], 403);
        }

        if (!Schema::hasTable('doctor_kemenkes_consents')) {
            return response()->json(['success' => false, 'message' => 'Tabel persetujuan belum tersedia.'], 422);
        }
        if (!Schema::hasColumn('doctor_kemenkes_consents', 'admin_verification_status')) {
            Schema::table('doctor_kemenkes_consents', function ($table) {
                $table->string('admin_verification_status', 30)->default('PENDING_REVIEW')->index()->after('status');
                $table->char('admin_verified_by_user_id', 36)->nullable()->index()->after('admin_verification_status');
                $table->timestamp('admin_verified_at')->nullable()->after('admin_verified_by_user_id');
                $table->text('admin_verification_notes')->nullable()->after('admin_verified_at');
            });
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
}
