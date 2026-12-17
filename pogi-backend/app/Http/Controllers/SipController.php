<?php

namespace App\Http\Controllers;

use App\Domain\Entities\SystemRole;
use App\Models\SkpRegulationSetting;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SipController extends Controller
{
    public const STAGES = [
        'PENGAJUAN' => [
            'step' => 1,
            'label' => '1. Pengajuan SIP',
            'short' => 'Pengajuan',
            'desc' => 'Permohonan baru / perpanjangan / mutasi diterima portal.',
            'badge' => 'bg-slate-100 text-slate-700 border-slate-200',
        ],
        'CEK_SKP_BERKAS' => [
            'step' => 2,
            'label' => '2. Cek Kecukupan SKP & Berkas',
            'short' => 'Cek SKP & Berkas',
            'desc' => 'Verifikasi 160 SKP (KMK 1111/2026), STR aktif, & bukti fisik.',
            'badge' => 'bg-amber-50 text-amber-800 border-amber-200',
        ],
        'REKOMENDASI_POGI' => [
            'step' => 3,
            'label' => '3. Surat Rekomendasi POGI',
            'short' => 'Rekomendasi POGI',
            'desc' => 'Penerbitan surat rekomendasi resmi oleh POGI Cabang / Pusat.',
            'badge' => 'bg-sky-50 text-sky-700 border-sky-200',
        ],
        'PROSES_DINKES_PTSP' => [
            'step' => 4,
            'label' => '4. Proses Dinkes / PTSP',
            'short' => 'Dinkes / PTSP',
            'desc' => 'Pengajuan aktif di Dinas Kesehatan / Mal Pelayanan Publik.',
            'badge' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
        ],
        'SIP_TERBIT' => [
            'step' => 5,
            'label' => '5. SIP Resmi Terbit',
            'short' => 'SIP Terbit',
            'desc' => 'Nomor & masa berlaku SIP baru tersinkron ke profil dokter.',
            'badge' => 'bg-emerald-50 text-[#16b3ac] border-emerald-200',
        ],
    ];

    public const EXTRA_STAGES = [
        'REVISI_DITOLAK' => [
            'step' => 0,
            'label' => 'Perlu Revisi / Ditolak Dinkes',
            'short' => 'Perlu Revisi',
            'desc' => 'Berkas dikembalikan oleh POGI atau Dinkes/PTSP untuk perbaikan.',
            'badge' => 'bg-rose-50 text-rose-700 border-rose-200',
        ],
        'DIBATALKAN' => [
            'step' => 0,
            'label' => 'Permohonan Dibatalkan',
            'short' => 'Dibatalkan',
            'desc' => 'Permohonan pengurusan SIP dibatalkan dan ditutup.',
            'badge' => 'bg-slate-100 text-slate-500 border-slate-200',
        ],
    ];

    public static function allStages(): array
    {
        return array_merge(self::STAGES, self::EXTRA_STAGES);
    }

    private function resolveRole(mixed $user): string
    {
        if (!$user) {
            return '';
        }
        return $user->role instanceof SystemRole
            ? $user->role->value
            : strtoupper((string) ($user->role ?? ''));
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $scopeService = app(\App\Domain\Services\AccessScopeService::class);
        $userScope = $scopeService->resolveScope($user);
        $roleStr = $this->resolveRole($user);
        $now = Carbon::now('Asia/Jakarta');
        $todayStr = $now->toDateString();
        $threshold6MonthsStr = $now->copy()->addMonths(6)->toDateString();

        $branchId = null;
        if ($userScope === \App\Domain\Services\AccessScopeService::SCOPE_NATIONAL && $request->filled('branch')) {
            $branchId = (string) $request->query('branch');
        } elseif ($userScope === \App\Domain\Services\AccessScopeService::SCOPE_BRANCH) {
            $branchId = $user?->branch_id;
        }

        // 1. Seluruh dokter dalam scope untuk metrik masa berlaku SIP & dropdown pengajuan
        $doctorsQuery = DB::table('doctors')
            ->leftJoin('pogi_branches', 'doctors.branch_id', '=', 'pogi_branches.id')
            ->leftJoin('provinces', 'doctors.province_id', '=', 'provinces.id')
            ->leftJoin('institutions', 'doctors.primary_institution_id', '=', 'institutions.id')
            ->leftJoin('doctor_skp_periods as p', function ($j) {
                $j->on('doctors.id', '=', 'p.doctor_id')->where('p.is_active', true);
            })
            ->whereNull('doctors.deleted_at');

        $scopeService->applyDoctorQueryScope($doctorsQuery, $user, 'doctors');
        if ($userScope === \App\Domain\Services\AccessScopeService::SCOPE_NATIONAL && $branchId) {
            $doctorsQuery->where('doctors.branch_id', $branchId);
        }

        // Hitung total dokter & status SIP langsung di SQL agar tidak terpotong batas SSR 500 baris
        $fullDoctorMetrics = (clone $doctorsQuery)
            ->reorder()
            ->select([])
            ->selectRaw("
                COUNT(*) as total_doctors,
                SUM(CASE WHEN doctors.sip_expiry_date IS NULL OR doctors.sip_expiry_date < ? THEN 1 ELSE 0 END) as primary_expired,
                SUM(CASE WHEN doctors.sip_expiry_date >= ? AND doctors.sip_expiry_date <= ? THEN 1 ELSE 0 END) as primary_akan_habis,
                SUM(CASE WHEN doctors.sip_expiry_date > ? THEN 1 ELSE 0 END) as primary_aktif
            ", [$todayStr, $todayStr, $threshold6MonthsStr, $threshold6MonthsStr])
            ->first();

        $extraSipMetrics = DB::table('doctor_additional_institutions as dai')
            ->join('doctors', 'dai.doctor_id', '=', 'doctors.id')
            ->whereNull('doctors.deleted_at');
        $scopeService->applyDoctorQueryScope($extraSipMetrics, $user, 'doctors');
        if ($userScope === \App\Domain\Services\AccessScopeService::SCOPE_NATIONAL && $branchId) {
            $extraSipMetrics->where('doctors.branch_id', $branchId);
        }
        $extraMetricRow = $extraSipMetrics->selectRaw("
            SUM(CASE WHEN dai.sip_expiry_date IS NULL OR dai.sip_expiry_date < ? THEN 1 ELSE 0 END) as extra_expired,
            SUM(CASE WHEN dai.sip_expiry_date >= ? AND dai.sip_expiry_date <= ? THEN 1 ELSE 0 END) as extra_akan_habis,
            SUM(CASE WHEN dai.sip_expiry_date > ? THEN 1 ELSE 0 END) as extra_aktif
        ", [$todayStr, $todayStr, $threshold6MonthsStr, $threshold6MonthsStr])->first();

        $totalScopedDoctors = (int) ($fullDoctorMetrics->total_doctors ?? 0);
        $fullSipExpired = (int) ($fullDoctorMetrics->primary_expired ?? 0) + (int) ($extraMetricRow->extra_expired ?? 0);
        $fullSipAkanHabis = (int) ($fullDoctorMetrics->primary_akan_habis ?? 0) + (int) ($extraMetricRow->extra_akan_habis ?? 0);
        $fullSipAktif = (int) ($fullDoctorMetrics->primary_aktif ?? 0) + (int) ($extraMetricRow->extra_aktif ?? 0);

        $ssrCap = max(50, (int) config('app.ssr_doctor_limit', 500));
        $scopedDoctors = $doctorsQuery->select(
            'doctors.id',
            'doctors.full_name',
            'doctors.npa_pogi',
            'doctors.str_number',
            'doctors.sip_number',
            'doctors.sip_expiry_date',
            'doctors.primary_institution_id',
            'doctors.status as skp_status',
            'doctors.branch_id',
            'doctors.province_id',
            'pogi_branches.branch_name as branch_name',
            'provinces.name as province_name',
            'institutions.name as institution_name',
            DB::raw('COALESCE(p.achieved_total_credits, 0) as total_skp')
        )->orderByRaw('CASE WHEN doctors.sip_expiry_date IS NULL THEN 1 ELSE 0 END, doctors.sip_expiry_date ASC')->limit($ssrCap)->get();

        $additionalByDoctor = collect();
        if ($scopedDoctors->isNotEmpty()) {
            $docIds = $scopedDoctors->pluck('id')->all();
            $additionalByDoctor = DB::table('doctor_additional_institutions as dai')
                ->leftJoin('institutions as ai', 'dai.institution_id', '=', 'ai.id')
                ->whereIn('dai.doctor_id', $docIds)
                ->select('dai.*', 'ai.name as resolved_institution_name')
                ->orderByDesc('dai.is_primary')
                ->orderBy('dai.created_at')
                ->get()
                ->groupBy('doctor_id');
        }

        $evalSipExpiry = function (?string $rawDate) use ($now, $todayStr, $threshold6MonthsStr): array {
            $exp = $rawDate ? Carbon::parse($rawDate, 'Asia/Jakarta')->toDateString() : null;
            $daysLeft = $exp ? $now->copy()->startOfDay()->diffInDays(Carbon::parse($exp)->startOfDay(), false) : null;

            if (!$exp || $exp < $todayStr) {
                $status = 'EXPIRED';
            } elseif ($exp <= $threshold6MonthsStr) {
                $status = 'AKAN_HABIS';
            } else {
                $status = 'AKTIF';
            }

            return [
                'exp' => $exp,
                'exp_label' => $exp ? Carbon::parse($exp)->format('d M Y') : 'Belum Diisi',
                'days_left' => $daysLeft,
                'status' => $status,
            ];
        };

        $sipAktif = 0;
        $sipAkanHabis = 0;
        $sipExpired = 0;
        $priorityDoctors = [];
        $doctorOptions = [];

        foreach ($scopedDoctors as $doc) {
            $primaryEval = $evalSipExpiry($doc->sip_expiry_date);
            $exp = $primaryEval['exp'];
            $daysLeft = $primaryEval['days_left'];
            $sipStatus = $primaryEval['status'];

            if ($sipStatus === 'EXPIRED') {
                $sipExpired++;
            } elseif ($sipStatus === 'AKAN_HABIS') {
                $sipAkanHabis++;
            } else {
                $sipAktif++;
            }

            $extraSips = $additionalByDoctor->get($doc->id, collect())->map(function ($row) use ($evalSipExpiry, &$sipAktif, &$sipAkanHabis, &$sipExpired) {
                $extraEval = $evalSipExpiry($row->sip_expiry_date);
                if ($extraEval['status'] === 'EXPIRED') {
                    $sipExpired++;
                } elseif ($extraEval['status'] === 'AKAN_HABIS') {
                    $sipAkanHabis++;
                } else {
                    $sipAktif++;
                }

                return [
                    'id' => $row->id,
                    'institution_id' => $row->institution_id,
                    'facility_name' => $row->facility_name ?: ($row->resolved_institution_name ?: '-'),
                    'sip_number' => $row->sip_number ?: 'Belum Terdata',
                    'sip_expiry_date' => $extraEval['exp'],
                    'sip_expiry_label' => $extraEval['exp_label'],
                    'days_left' => $extraEval['days_left'],
                    'sip_status' => $extraEval['status'],
                ];
            })->values()->all();

            $item = [
                'id' => $doc->id,
                'name' => $doc->full_name,
                'npa_pogi' => $doc->npa_pogi ?: '-',
                'str_number' => $doc->str_number ?: '-',
                'sip_number' => $doc->sip_number ?: 'Belum Terdata',
                'sip_expiry_date' => $exp,
                'sip_expiry_label' => $primaryEval['exp_label'],
                'days_left' => $daysLeft,
                'sip_status' => $sipStatus,
                'skp_status' => $doc->skp_status ?: 'INCOMPLETE',
                'total_skp' => (float) $doc->total_skp,
                'branch' => $doc->branch_name ?: 'PP POGI',
                'province' => $doc->province_name ?: '-',
                'institution' => $doc->institution_name ?: 'RS Jejaring Obgyn',
                'primary_institution_id' => $doc->primary_institution_id ?? null,
                'target_practice_sip_id' => null,
                'slot_label' => 'SIP Utama',
                'additional_sips' => $extraSips,
            ];

            $doctorOptions[] = $item;
            if ($sipStatus !== 'AKTIF') {
                $priorityDoctors[] = $item;
            }
            foreach ($extraSips as $idx => $extra) {
                if ($extra['sip_status'] !== 'AKTIF') {
                    $slotNumber = $idx + 2;
                    $priorityDoctors[] = array_merge($item, [
                        'sip_number' => $extra['sip_number'],
                        'sip_expiry_date' => $extra['sip_expiry_date'],
                        'sip_expiry_label' => $extra['sip_expiry_label'],
                        'days_left' => $extra['days_left'],
                        'sip_status' => $extra['sip_status'],
                        'institution' => $extra['facility_name'],
                        'target_practice_sip_id' => $extra['id'],
                        'slot_label' => "SIP-{$slotNumber} (Tambahan)",
                    ]);
                }
            }
        }

        // 2. Permohonan pengurusan SIP dari tabel sip_applications
        $appsQuery = DB::table('sip_applications as sa')
            ->join('doctors as d', 'sa.doctor_id', '=', 'd.id')
            ->leftJoin('pogi_branches as b', 'sa.branch_id', '=', 'b.id')
            ->leftJoin('provinces as pr', 'sa.province_id', '=', 'pr.id')
            ->leftJoin('institutions as inst', 'sa.institution_id', '=', 'inst.id')
            ->leftJoin('users as h', 'sa.handled_by_user_id', '=', 'h.id')
            ->leftJoin('doctor_skp_periods as p', function ($j) {
                $j->on('d.id', '=', 'p.doctor_id')->where('p.is_active', true);
            })
            ->whereNull('d.deleted_at');

        $scopeService->applyDoctorQueryScope($appsQuery, $user, 'd');
        if ($userScope === \App\Domain\Services\AccessScopeService::SCOPE_NATIONAL && $branchId) {
            $appsQuery->where('d.branch_id', $branchId);
        }

        $rawApps = $appsQuery->select(
            'sa.*',
            'd.full_name as doctor_name',
            'd.npa_pogi',
            'd.str_number',
            'd.sip_number as current_sip_number',
            'd.sip_expiry_date as current_sip_expiry_date',
            'd.status as skp_status',
            'b.id as branch_id',
            'b.branch_name as branch_name',
            'pr.name as province_name',
            'inst.name as institution_name',
            'h.full_name as handler_name',
            DB::raw('COALESCE(p.achieved_total_credits, 0) as total_skp')
        )->orderByDesc('sa.updated_at')->orderByDesc('sa.created_at')->limit($ssrCap)->get();

        $allStages = self::allStages();
        $stageCounts = array_fill_keys(array_keys($allStages), 0);
        $applications = [];
        foreach ($rawApps as $row) {
            $stageKey = array_key_exists($row->stage, $allStages) ? $row->stage : 'PENGAJUAN';
            $stageCounts[$stageKey]++;

            $applications[] = [
                'id' => $row->id,
                'application_code' => $row->application_code,
                'doctor_id' => $row->doctor_id,
                'institution_id' => $row->institution_id,
                'target_practice_sip_id' => $row->target_practice_sip_id ?? null,
                'doctor_name' => $row->doctor_name,
                'npa_pogi' => $row->npa_pogi ?: '-',
                'str_number' => $row->str_number ?: '-',
                'current_sip_number' => $row->current_sip_number ?: '-',
                'current_sip_expiry_date' => $row->current_sip_expiry_date,
                'application_type' => $row->application_type,
                'stage' => $stageKey,
                'stage_step' => $allStages[$stageKey]['step'],
                'stage_label' => $allStages[$stageKey]['short'],
                'skp_verified' => (bool) $row->skp_verified,
                'documents_complete' => (bool) $row->documents_complete,
                'skp_status' => $row->skp_status ?: 'INCOMPLETE',
                'total_skp' => (float) $row->total_skp,
                'recommendation_letter_number' => $row->recommendation_letter_number,
                'recommendation_issued_at' => $row->recommendation_issued_at ? Carbon::parse($row->recommendation_issued_at)->format('d M Y') : null,
                'dinkes_submission_number' => $row->dinkes_submission_number,
                'dinkes_submitted_at' => $row->dinkes_submitted_at ? Carbon::parse($row->dinkes_submitted_at)->format('d M Y') : null,
                'issued_sip_number' => $row->issued_sip_number,
                'issued_sip_expiry_date' => $row->issued_sip_expiry_date,
                'issued_at' => $row->issued_at ? Carbon::parse($row->issued_at)->format('d M Y') : null,
                'facility_name' => $row->facility_name ?: ($row->institution_name ?: 'RS Jejaring Obgyn'),
                'branch_id' => $row->branch_id ?: '',
                'branch' => $row->branch_name ?: 'PP POGI',
                'province' => $row->province_name ?: '-',
                'handler_name' => $row->handler_name ?: 'Tim Admin POGI',
                'notes' => $row->notes,
                'submitted_at' => $row->submitted_at ? Carbon::parse($row->submitted_at)->format('d M Y') : '-',
                'updated_at_human' => $row->updated_at ? Carbon::parse($row->updated_at)->format('d M Y, H:i') . ' WIB' : '-',
            ];
        }

        $stageTotalRows = (clone $appsQuery)
            ->reorder()
            ->select('sa.stage', DB::raw('COUNT(*) as cnt'))
            ->groupBy('sa.stage')
            ->get();
        $fullStageCounts = array_fill_keys(array_keys($allStages), 0);
        $totalApplicationsCount = 0;
        foreach ($stageTotalRows as $stRow) {
            $stKey = array_key_exists($stRow->stage, $allStages) ? $stRow->stage : 'PENGAJUAN';
            $fullStageCounts[$stKey] += (int) $stRow->cnt;
            $totalApplicationsCount += (int) $stRow->cnt;
        }

        $inProgressCount = $fullStageCounts['PENGAJUAN']
            + $fullStageCounts['CEK_SKP_BERKAS']
            + $fullStageCounts['REKOMENDASI_POGI']
            + $fullStageCounts['PROSES_DINKES_PTSP'];

        $metrics = [
            'total_doctors' => $totalScopedDoctors,
            'sip_aktif' => $fullSipAktif,
            'sip_akan_habis' => $fullSipAkanHabis,
            'sip_expired' => $fullSipExpired,
            'total_applications' => $totalApplicationsCount,
            'in_progress' => $inProgressCount,
            'sip_terbit' => $fullStageCounts['SIP_TERBIT'],
        ];

        $branches = DB::table('pogi_branches')->orderBy('branch_name')->get(['id', 'branch_name']);
        $instQuery = DB::table('institutions')->orderBy('name');
        if ($userScope === \App\Domain\Services\AccessScopeService::SCOPE_BRANCH) {
            $instQuery->where('branch_id', $user?->branch_id ?: '__unassigned_branch__');
        } elseif ($userScope === \App\Domain\Services\AccessScopeService::SCOPE_PIC) {
            $instQuery->whereIn('id', function ($sub) use ($user) {
                $sub->select('primary_institution_id')
                    ->from('doctors')
                    ->whereNull('deleted_at')
                    ->where('assigned_pic_id', $user?->id ?: '__unassigned_pic__')
                    ->whereNotNull('primary_institution_id');
            });
        }
        $institutionsList = $instQuery->get(['id', 'name', 'city', 'branch_id', 'province_id']);

        $stageCounts = $fullStageCounts;

        return view('sip', [
            'user' => $user,
            'metrics' => $metrics,
            'stageCounts' => $stageCounts,
            'stageMeta' => self::STAGES,
            'allStageMeta' => self::allStages(),
            'applications' => $applications,
            'priorityDoctors' => $priorityDoctors,
            'doctorOptions' => $doctorOptions,
            'branches' => $branches,
            'institutionsList' => $institutionsList,
            'canManageSip' => \App\Support\Rbac::can('btn.sip.advance', $user),
            'canCreateSip' => \App\Support\Rbac::can('btn.sip.create', $user),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $roleStr = $this->resolveRole($user);
        if (!\App\Support\Rbac::can('btn.sip.create', $user)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: Peran Anda tidak memiliki izin mengajukan SIP pada Matriks RBAC.',
            ], 403);
        }

        $validated = $request->validate([
            'doctor_id' => ['required', 'string', 'exists:doctors,id'],
            'application_type' => ['required', 'string', Rule::in(['BARU', 'PERPANJANGAN', 'MUTASI_TEMPAT'])],
            'institution_id' => ['nullable', 'string', 'max:36', 'exists:institutions,id'],
            'target_practice_sip_id' => ['nullable', 'string', 'max:36'],
            'facility_name' => ['nullable', 'string', 'max:180'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $doctor = DB::table('doctors')
            ->leftJoin('institutions', 'doctors.primary_institution_id', '=', 'institutions.id')
            ->where('doctors.id', $validated['doctor_id'])
            ->whereNull('doctors.deleted_at')
            ->select('doctors.*', 'institutions.name as institution_name')
            ->first();

        if (!$doctor) {
            return response()->json(['success' => false, 'message' => 'Data dokter tidak ditemukan.'], 404);
        }

        if (!app(\App\Domain\Services\AccessScopeService::class)->canAccessDoctor($user, $doctor)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak: Dokter berada di luar cakupan peran Anda.'], 403);
        }

        $rawTargetSip = trim((string) ($validated['target_practice_sip_id'] ?? ''));
        $resolvedTargetSipId = null;
        $targetExtra = null;
        $targetPracticeSlot = null;
        if ($rawTargetSip === 'PRIMARY') {
            $targetPracticeSlot = 'PRIMARY';
        } elseif ($rawTargetSip === 'NEW_ADDITIONAL') {
            $targetPracticeSlot = 'NEW_ADDITIONAL';
        } elseif ($rawTargetSip !== '') {
            if (!Schema::hasTable('doctor_additional_institutions')) {
                return response()->json(['success' => false, 'message' => 'Tabel multi-SIP belum tersedia.'], 422);
            }
            $targetExtra = DB::table('doctor_additional_institutions')
                ->where('id', $rawTargetSip)
                ->where('doctor_id', $doctor->id)
                ->first();
            if (!$targetExtra) {
                return response()->json(['success' => false, 'message' => 'SIP praktik tambahan yang dipilih tidak ditemukan pada profil dokter ini.'], 422);
            }
            $resolvedTargetSipId = $targetExtra->id;
            $targetPracticeSlot = 'ADDITIONAL';
        }

        $targetInstId = !empty($validated['institution_id']) ? (string) $validated['institution_id'] : null;
        $targetInstRow = $targetInstId ? DB::table('institutions')->where('id', $targetInstId)->first() : null;
        $resolvedInstId = $targetInstRow?->id ?? ($targetExtra?->institution_id ?? $doctor->primary_institution_id);

        if ($validated['application_type'] === 'BARU' && Schema::hasTable('doctor_additional_institutions')) {
            $activeSipCount = (!empty($doctor->sip_number) ? 1 : 0)
                + DB::table('doctor_additional_institutions')->where('doctor_id', $doctor->id)->whereNotNull('sip_number')->count();
            if ($activeSipCount >= 3) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dokter sudah memiliki 3 SIP aktif (batas maksimal PP 28/2024). Gunakan Perpanjangan atau Mutasi Tempat.',
                ], 422);
            }
        }

        $now = Carbon::now('Asia/Jakarta');
        $appId = (string) Str::uuid();
        $code = sprintf('SIP-%s-%s', $now->format('Ym'), strtoupper(Str::random(4)));
        $skpVerified = strtoupper((string) $doctor->status) === 'COMPLETE';
        $facility = trim((string) ($validated['facility_name'] ?? '')) ?: ($targetInstRow?->name ?: ($targetExtra?->facility_name ?: ($doctor->institution_name ?: '-')));

        $insertData = [
            'id' => $appId,
            'doctor_id' => $doctor->id,
            'branch_id' => $doctor->branch_id,
            'province_id' => $doctor->province_id,
            'institution_id' => $resolvedInstId,
            'application_code' => $code,
            'application_type' => $validated['application_type'],
            'stage' => 'PENGAJUAN',
            'skp_verified' => $skpVerified,
            'documents_complete' => false,
            'facility_name' => $facility,
            'notes' => !empty($validated['notes']) ? $validated['notes'] : 'Permohonan pengurusan SIP baru diajukan dan siap masuk verifikasi SKP & berkas.',
            'handled_by_user_id' => $user->id,
            'submitted_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ];
        if (Schema::hasColumn('sip_applications', 'target_practice_sip_id')) {
            $insertData['target_practice_sip_id'] = $resolvedTargetSipId;
        }
        if (Schema::hasColumn('sip_applications', 'target_practice_slot')) {
            $insertData['target_practice_slot'] = $targetPracticeSlot;
        }
        DB::table('sip_applications')->insert($insertData);

        try {
            \App\Domain\Services\NotificationService::notifyAdminsForDoctorEvent(
                (string) $doctor->id,
                'SIP',
                "Pengajuan SIP ({$code})",
                "Permohonan SIP {$code} ({$validated['application_type']}) untuk {$doctor->full_name} telah dicatat.",
                '/sip/' . urlencode($appId),
                "sip_app:{$appId}"
            );
        } catch (\Throwable $e) {
            // Non-blocking notification insert
        }

        DB::table('audit_logs')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'action' => 'SIP_APPLICATION_CREATED',
            'entity_name' => 'sip_applications',
            'entity_id' => $appId,
            'new_values' => json_encode([
                'application_code' => $code,
                'doctor_id' => $doctor->id,
                'doctor_name' => $doctor->full_name,
                'application_type' => $validated['application_type'],
                'message' => "Pengajuan SIP {$code} ({$validated['application_type']}) dibuat untuk {$doctor->full_name}.",
            ]),
            'user_agent' => (string) $request->userAgent(),
            'created_at' => $now,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Pengajuan SIP {$code} untuk {$doctor->full_name} berhasil dicatat.",
            'application_id' => $appId,
            'application_code' => $code,
        ], 201);
    }

    public function show(Request $request, string $id): View
    {
        $user = $request->user();
        $app = DB::table('sip_applications as s')
            ->join('doctors as d', 's.doctor_id', '=', 'd.id')
            ->leftJoin('pogi_branches as b', 'd.branch_id', '=', 'b.id')
            ->leftJoin('doctor_skp_periods as sp', function ($join) {
                $join->on('sp.doctor_id', '=', 'd.id')->where('sp.is_active', '=', true);
            })
            ->whereNull('d.deleted_at')
            ->where('s.id', $id)
            ->select(
                's.*',
                'd.full_name as doctor_name',
                'd.str_number',
                'd.sip_number as current_sip_number',
                'd.branch_id as doc_branch_id',
                'd.assigned_pic_id as doc_pic_id',
                'b.branch_name',
                'sp.achieved_total_credits',
                'sp.target_total_credits'
            )
            ->first();

        if (!$app) {
            abort(404, 'Permohonan SIP tidak ditemukan.');
        }

        $doctorRef = (object) [
            'id' => $app->doctor_id,
            'branch_id' => $app->doc_branch_id,
            'assigned_pic_id' => $app->doc_pic_id,
        ];
        if (!app(\App\Domain\Services\AccessScopeService::class)->canAccessDoctor($user, $doctorRef)) {
            abort(403, 'Akses ditolak: Permohonan SIP berada di luar cakupan peran Anda.');
        }

        return view('sip.show', [
            'application' => $app,
            'stages' => self::allStages(),
        ]);
    }

    public function advanceStage(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        $roleStr = $this->resolveRole($user);
        if (!\App\Support\Rbac::can('btn.sip.advance', $user)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: Peran Anda tidak memiliki izin memproses tahapan SIP pada Matriks RBAC.',
            ], 403);
        }

        $app = DB::table('sip_applications')->where('id', $id)->first();
        if (!$app) {
            return response()->json(['success' => false, 'message' => 'Data pengurusan SIP tidak ditemukan.'], 404);
        }

        $doctor = DB::table('doctors')->where('id', $app->doctor_id)->whereNull('deleted_at')->first();
        if (!$doctor) {
            return response()->json(['success' => false, 'message' => 'Data dokter terkait tidak ditemukan.'], 404);
        }

        if (!app(\App\Domain\Services\AccessScopeService::class)->canAccessDoctor($user, $doctor)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak: Dokter berada di luar cakupan peran Anda.'], 403);
        }

        $allStages = self::allStages();
        $validated = $request->validate([
            'stage' => ['required', 'string', Rule::in(array_keys($allStages))],
            'skp_verified' => ['nullable', 'boolean'],
            'documents_complete' => ['nullable', 'boolean'],
            'recommendation_letter_number' => ['nullable', 'string', 'max:120'],
            'dinkes_submission_number' => ['nullable', 'string', 'max:120'],
            'issued_sip_number' => ['nullable', 'string', 'max:120', Rule::requiredIf(fn () => $request->input('stage') === 'SIP_TERBIT')],
            'issued_sip_expiry_date' => ['nullable', 'date', Rule::requiredIf(fn () => $request->input('stage') === 'SIP_TERBIT')],
            'start_new_cycle' => ['nullable', 'boolean'],
            'skip_pogi_recommendation' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $now = Carbon::now('Asia/Jakarta');
        $targetStage = $validated['stage'];

        if (in_array($targetStage, ['REVISI_DITOLAK', 'DIBATALKAN'], true) && trim((string) ($validated['notes'] ?? '')) === '') {
            return response()->json([
                'success' => false,
                'message' => 'Catatan alasan revisi, penolakan Dinkes, atau pembatalan wajib diisi.',
            ], 422);
        }

        $rolledOverCycle = false;

        $txOutcome = DB::transaction(function () use (
            $id,
            $doctor,
            $user,
            $now,
            $targetStage,
            $validated,
            &$rolledOverCycle,
            $allStages,
            $request
        ) {
            $lockedApp = DB::table('sip_applications')->where('id', $id)->lockForUpdate()->first();
            $lockedStage = strtoupper((string) ($lockedApp->stage ?? ''));
            if (!$lockedApp || in_array($lockedStage, ['SIP_TERBIT', 'DIBATALKAN'], true)) {
                return ['ok' => false, 'message' => 'Permohonan sudah bersifat final dan tidak dapat diproses ulang.'];
            }

            $currentStep = (int) (self::STAGES[$lockedStage]['step'] ?? 0);
            $targetStep = (int) (self::STAGES[$targetStage]['step'] ?? 0);
            $isRevisionOrCancel = in_array($targetStage, ['REVISI_DITOLAK', 'DIBATALKAN'], true);
            $isResumingFromRevision = ($lockedStage === 'REVISI_DITOLAK') && in_array($targetStage, ['PENGAJUAN', 'CEK_SKP_BERKAS', 'REKOMENDASI_POGI'], true);
            $allowSkipRecommendation = (bool) ($validated['skip_pogi_recommendation'] ?? $lockedApp->skip_pogi_recommendation ?? false);
            $isDirectToDinkes = $allowSkipRecommendation && $lockedStage === 'CEK_SKP_BERKAS' && $targetStage === 'PROSES_DINKES_PTSP';
            if (!$isRevisionOrCancel && !$isResumingFromRevision && !$isDirectToDinkes) {
                if ($targetStep !== $currentStep && $targetStep !== $currentStep + 1) {
                    return ['ok' => false, 'message' => "Transisi tahap SIP tidak valid: {$lockedStage} tidak dapat langsung ke {$targetStage}. Harus berurutan sesuai alur kepatuhan."];
                }
            }

            $lockedDoctor = DB::table('doctors')->where('id', $doctor->id)->lockForUpdate()->first() ?: $doctor;
            if (in_array($targetStage, ['REKOMENDASI_POGI', 'PROSES_DINKES_PTSP', 'SIP_TERBIT'], true)
                && strtoupper((string) ($lockedDoctor->status ?? 'INCOMPLETE')) !== 'COMPLETE') {
                return ['ok' => false, 'message' => 'Rekomendasi dan penerbitan SIP hanya dapat diproses jika kecukupan 160 SKP (3 ranah) dokter berstatus Memenuhi Syarat (COMPLETE).'];
            }

            $recNumber = trim((string) ($validated['recommendation_letter_number'] ?? $lockedApp->recommendation_letter_number ?? ''));
            $recIssuedAt = $lockedApp->recommendation_issued_at;
            $dinkesNumber = trim((string) ($validated['dinkes_submission_number'] ?? $lockedApp->dinkes_submission_number ?? ''));
            $dinkesSubmittedAt = $lockedApp->dinkes_submitted_at;

            if ($isRevisionOrCancel) {
                $recNumber = '';
                $recIssuedAt = null;
                $dinkesNumber = '';
                $dinkesSubmittedAt = null;
            } elseif (in_array($targetStage, ['REKOMENDASI_POGI', 'PROSES_DINKES_PTSP', 'SIP_TERBIT'], true)) {
                if ($recNumber === '') {
                    $recNumber = sprintf('REK-POGI/%s/%s', $now->format('Ym'), substr($lockedApp->application_code, -4));
                }
                $recIssuedAt = $recIssuedAt ?: $now;
            }

            if (in_array($targetStage, ['PROSES_DINKES_PTSP', 'SIP_TERBIT'], true)) {
                if ($dinkesNumber === '') {
                    $dinkesNumber = sprintf('PTSP-SIP/%s/%s', $now->format('Y'), substr($lockedApp->application_code, -4));
                }
                $dinkesSubmittedAt = $dinkesSubmittedAt ?: $now;
            }

            $issuedSipNumber = $validated['issued_sip_number'] ?? $lockedApp->issued_sip_number;
            $issuedSipExpiry = $validated['issued_sip_expiry_date'] ?? $lockedApp->issued_sip_expiry_date;
            $issuedAt = $lockedApp->issued_at;
            if ($targetStage === 'SIP_TERBIT') {
                $issuedAt = $issuedAt ?: $now;
            }

            $targetSlot = strtoupper((string) ($lockedApp->target_practice_slot ?? ''));
            $isTargetedSecondary = !empty($lockedApp->target_practice_sip_id) || $targetSlot === 'NEW_ADDITIONAL';
            $shouldRolloverCycle = ($targetStage === 'SIP_TERBIT')
                && ($lockedApp->application_type === 'PERPANJANGAN')
                && (array_key_exists('start_new_cycle', $validated) && $validated['start_new_cycle'] !== null
                    ? (bool) $validated['start_new_cycle']
                    : !$isTargetedSecondary);

            $app = $lockedApp;

            if ($targetStage === 'SIP_TERBIT' && $issuedSipNumber && $issuedSipExpiry) {
                $targetExtraId = $lockedApp->target_practice_sip_id ?? null;
                $hasAdditionalTable = Schema::hasTable('doctor_additional_institutions');
                $isImplicitNewAdditional = ($targetSlot === '')
                    && $lockedApp->application_type === 'BARU'
                    && $hasAdditionalTable
                    && !empty($lockedDoctor->sip_number)
                    && (
                        (!empty($lockedApp->institution_id) && !empty($lockedDoctor->primary_institution_id) && $lockedApp->institution_id !== $lockedDoctor->primary_institution_id)
                        || !empty($lockedApp->facility_name)
                    );
                $routeAsNewAdditional = ($targetSlot === 'NEW_ADDITIONAL') || ($targetSlot !== 'PRIMARY' && $isImplicitNewAdditional);

                if (!empty($targetExtraId) && $hasAdditionalTable) {
                    $existingExtra = DB::table('doctor_additional_institutions')
                        ->where('id', $targetExtraId)
                        ->where('doctor_id', $lockedDoctor->id)
                        ->lockForUpdate()
                        ->first();
                    if ($existingExtra) {
                        $nextInstId = $app->institution_id ?: $existingExtra->institution_id;
                        if ($nextInstId) {
                            $conflictOther = DB::table('doctor_additional_institutions')
                                ->where('doctor_id', $lockedDoctor->id)
                                ->where('institution_id', $nextInstId)
                                ->where('id', '!=', $existingExtra->id)
                                ->exists();
                            if ($conflictOther) {
                                return ['ok' => false, 'message' => 'Faskes tujuan sudah terdaftar pada slot SIP tambahan dokter yang lain.'];
                            }
                        }
                        DB::table('doctor_additional_institutions')->where('id', $existingExtra->id)->update([
                            'institution_id' => $nextInstId,
                            'facility_name' => $app->facility_name ?: $existingExtra->facility_name,
                            'sip_number' => $issuedSipNumber,
                            'sip_expiry_date' => $issuedSipExpiry,
                            'updated_at' => $now,
                        ]);
                    }
                } elseif ($routeAsNewAdditional && $hasAdditionalTable) {
                    $matchCriteria = !empty($app->institution_id)
                        ? ['doctor_id' => $lockedDoctor->id, 'institution_id' => $app->institution_id]
                        : ['doctor_id' => $lockedDoctor->id, 'facility_name' => $app->facility_name];

                    $existingExtra = DB::table('doctor_additional_institutions')->where($matchCriteria)->lockForUpdate()->first();
                    if ($existingExtra) {
                        DB::table('doctor_additional_institutions')->where('id', $existingExtra->id)->update([
                            'facility_name' => $app->facility_name ?: $existingExtra->facility_name,
                            'sip_number' => $issuedSipNumber,
                            'sip_expiry_date' => $issuedSipExpiry,
                            'updated_at' => $now,
                        ]);
                    } else {
                        $activeSipCount = (!empty($lockedDoctor->sip_number) ? 1 : 0)
                            + DB::table('doctor_additional_institutions')->where('doctor_id', $lockedDoctor->id)->whereNotNull('sip_number')->count();
                        if ($activeSipCount >= 3) {
                            return ['ok' => false, 'message' => 'Dokter sudah memiliki 3 SIP aktif (batas maksimal PP 28/2024). Tidak dapat menerbitkan SIP baru tambahan.'];
                        }
                        DB::table('doctor_additional_institutions')->insert([
                            'id' => (string) Str::uuid(),
                            'doctor_id' => $lockedDoctor->id,
                            'institution_id' => $app->institution_id,
                            'facility_name' => $app->facility_name ?: '-',
                            'sip_number' => $issuedSipNumber,
                            'sip_expiry_date' => $issuedSipExpiry,
                            'is_primary' => false,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }
                } else {
                    $docUpdate = [
                        'sip_number' => $issuedSipNumber,
                        'sip_expiry_date' => $issuedSipExpiry,
                        'dashboard_updated_at' => $now,
                        'updated_at' => $now,
                    ];
                    if ($app->application_type === 'MUTASI_TEMPAT' && !empty($app->institution_id)) {
                        $docUpdate['primary_institution_id'] = $app->institution_id;
                        $destInst = DB::table('institutions')->where('id', $app->institution_id)->first(['branch_id', 'province_id']);
                        if ($destInst) {
                            if (!empty($destInst->branch_id)) {
                                $docUpdate['branch_id'] = $destInst->branch_id;
                            }
                            if (!empty($destInst->province_id)) {
                                $docUpdate['province_id'] = $destInst->province_id;
                            }
                        }
                    }
                    DB::table('doctors')->where('id', $lockedDoctor->id)->update($docUpdate);
                    if (!empty($docUpdate['branch_id']) && !empty($lockedDoctor->user_id)) {
                        DB::table('users')->where('id', $lockedDoctor->user_id)->update([
                            'branch_id' => $docUpdate['branch_id'],
                            'updated_at' => $now,
                        ]);
                    }
                }

                // Rollover siklus 5 tahun saat PERPANJANGAN SIP resmi terbit
                if ($shouldRolloverCycle) {
                    $activePeriod = DB::table('doctor_skp_periods')
                        ->where('doctor_id', $lockedDoctor->id)
                        ->where('is_active', true)
                        ->orderByDesc('cycle_number')
                        ->first();

                    $nextCycleNumber = ($activePeriod->cycle_number ?? 1) + 1;
                    if ($activePeriod) {
                        DB::table('doctor_skp_periods')->where('id', $activePeriod->id)->update([
                            'is_active' => false,
                            'is_completed' => true,
                            'updated_at' => $now,
                        ]);
                    }

                    $reg = SkpRegulationSetting::getActiveSettings($lockedDoctor->regulation_tier_code ?? null);
                    $cycleYears = max(1, (int) ($reg->cycle_years ?? 5));
                    $endCarbon = Carbon::parse($issuedSipExpiry, 'Asia/Jakarta');
                    $startCarbon = $endCarbon->copy()->subYears($cycleYears)->addDay();

                    DB::table('doctor_skp_periods')->insert([
                        'id' => (string) Str::uuid(),
                        'doctor_id' => $lockedDoctor->id,
                        'cycle_number' => $nextCycleNumber,
                        'start_date' => $startCarbon->toDateString(),
                        'end_date' => $endCarbon->toDateString(),
                        'target_total_credits' => (float) ($reg->target_total_credits ?: 160.0),
                        'target_pembelajaran_credits' => (float) ($reg->target_pembelajaran_credits ?: 32.0),
                        'target_pelayanan_credits' => (float) ($reg->target_pelayanan_credits ?: 96.0),
                        'target_pengabdian_credits' => (float) ($reg->target_pengabdian_credits ?: 3.2),
                        'target_flexibility_credits' => 0.0,
                        'achieved_pembelajaran_credits' => 0.0,
                        'achieved_pelayanan_credits' => 0.0,
                        'achieved_pengabdian_credits' => 0.0,
                        'achieved_total_credits' => 0.0,
                        'is_active' => true,
                        'is_completed' => false,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                    DB::table('doctors')->where('id', $lockedDoctor->id)->update([
                        'status' => 'INCOMPLETE',
                        'dashboard_updated_at' => $now,
                        'updated_at' => $now,
                    ]);
                    $rolledOverCycle = true;

                    DB::table('audit_logs')->insert([
                        'id' => (string) Str::uuid(),
                        'user_id' => $user->id,
                        'action' => 'SIP_CYCLE_ROLLED_OVER',
                        'entity_name' => 'doctor_skp_periods',
                        'entity_id' => $lockedDoctor->id,
                        'old_values' => json_encode(['cycle_number' => $activePeriod->cycle_number ?? 1]),
                        'new_values' => json_encode([
                            'cycle_number' => $nextCycleNumber,
                            'start_date' => $startCarbon->toDateString(),
                            'end_date' => $endCarbon->toDateString(),
                            'message' => "Siklus 5 tahun baru (Siklus ke-{$nextCycleNumber}) dibuka untuk {$lockedDoctor->full_name} setelah SIP {$issuedSipNumber} terbit.",
                        ]),
                        'user_agent' => (string) $request->userAgent(),
                        'created_at' => $now,
                    ]);
                }
            }

            DB::table('sip_applications')->where('id', $id)->update([
                'stage' => $targetStage,
                'skp_verified' => array_key_exists('skp_verified', $validated) ? (bool) $validated['skp_verified'] : $lockedApp->skp_verified,
                'documents_complete' => array_key_exists('documents_complete', $validated) ? (bool) $validated['documents_complete'] : $lockedApp->documents_complete,
                'recommendation_letter_number' => $recNumber ?: null,
                'recommendation_issued_at' => $recIssuedAt,
                'dinkes_submission_number' => $dinkesNumber ?: null,
                'dinkes_submitted_at' => $dinkesSubmittedAt,
                'issued_sip_number' => $issuedSipNumber ?: null,
                'issued_sip_expiry_date' => $issuedSipExpiry ?: null,
                'issued_at' => $issuedAt,
                'notes' => array_key_exists('notes', $validated) && $validated['notes'] !== null ? $validated['notes'] : $lockedApp->notes,
                'handled_by_user_id' => $user->id,
                'updated_at' => $now,
            ]);

            $stageLabel = $allStages[$targetStage]['short'] ?? $targetStage;
            DB::table('audit_logs')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'action' => 'SIP_APPLICATION_STAGE_UPDATED',
                'entity_name' => 'sip_applications',
                'entity_id' => $id,
                'old_values' => json_encode(['stage' => $lockedApp->stage]),
                'new_values' => json_encode([
                    'application_code' => $app->application_code,
                    'stage' => $targetStage,
                    'issued_sip_number' => $issuedSipNumber,
                    'message' => "Tahap pengurusan SIP {$app->application_code} ({$lockedDoctor->full_name}) diperbarui ke {$stageLabel}.",
                ]),
                'user_agent' => (string) $request->userAgent(),
                'created_at' => $now,
            ]);

            return ['ok' => true];
        });

        if (empty($txOutcome['ok'])) {
            return response()->json([
                'success' => false,
                'message' => $txOutcome['message'] ?? 'Gagal memperbarui tahapan SIP.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => $rolledOverCycle
                ? 'SIP baru terbit & siklus 5 tahun SKP berikutnya telah dibuka.'
                : 'Status alur pengurusan SIP berhasil diperbarui.',
            'stage' => $targetStage,
            'rolled_over_cycle' => $rolledOverCycle,
        ]);
    }
}
