<?php

namespace App\Http\Controllers;

use App\Domain\Entities\SystemRole;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        $roleStr = $this->resolveRole($user);
        $now = Carbon::now('Asia/Jakarta');
        $todayStr = $now->toDateString();
        $threshold6MonthsStr = $now->copy()->addMonths(6)->toDateString();

        $branchId = null;
        $picUserId = null;
        if ($roleStr === 'ADMIN_CABANG') {
            $branchId = $user?->branch_id;
        } elseif ($roleStr === 'ADMIN_POGI') {
            $picUserId = $user?->id;
        } elseif ($request->filled('branch')) {
            $branchId = (string) $request->query('branch');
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

        if ($branchId) {
            $doctorsQuery->where('doctors.branch_id', $branchId);
        }
        if ($picUserId) {
            $doctorsQuery->where('doctors.assigned_pic_id', $picUserId);
        }

        $scopedDoctors = $doctorsQuery->select(
            'doctors.id',
            'doctors.full_name',
            'doctors.npa_pogi',
            'doctors.str_number',
            'doctors.sip_number',
            'doctors.sip_expiry_date',
            'doctors.status as skp_status',
            'doctors.branch_id',
            'doctors.province_id',
            'pogi_branches.branch_name as branch_name',
            'provinces.name as province_name',
            'institutions.name as institution_name',
            DB::raw('COALESCE(p.achieved_total_credits, 0) as total_skp')
        )->orderByRaw('CASE WHEN doctors.sip_expiry_date IS NULL THEN 1 ELSE 0 END, doctors.sip_expiry_date ASC')->get();

        $sipAktif = 0;
        $sipAkanHabis = 0;
        $sipExpired = 0;
        $priorityDoctors = [];
        $doctorOptions = [];

        foreach ($scopedDoctors as $doc) {
            $exp = $doc->sip_expiry_date ? Carbon::parse($doc->sip_expiry_date, 'Asia/Jakarta')->toDateString() : null;
            $daysLeft = $exp ? $now->copy()->startOfDay()->diffInDays(Carbon::parse($exp)->startOfDay(), false) : null;

            if (!$exp || $exp < $todayStr) {
                $sipStatus = 'EXPIRED';
                $sipExpired++;
            } elseif ($exp <= $threshold6MonthsStr) {
                $sipStatus = 'AKAN_HABIS';
                $sipAkanHabis++;
            } else {
                $sipStatus = 'AKTIF';
                $sipAktif++;
            }

            $item = [
                'id' => $doc->id,
                'name' => $doc->full_name,
                'npa_pogi' => $doc->npa_pogi ?: '-',
                'str_number' => $doc->str_number ?: '-',
                'sip_number' => $doc->sip_number ?: 'Belum Terdata',
                'sip_expiry_date' => $exp,
                'sip_expiry_label' => $exp ? Carbon::parse($exp)->format('d M Y') : 'Belum Diisi',
                'days_left' => $daysLeft,
                'sip_status' => $sipStatus,
                'skp_status' => $doc->skp_status ?: 'INCOMPLETE',
                'total_skp' => (float) $doc->total_skp,
                'branch' => $doc->branch_name ?: 'PP POGI',
                'province' => $doc->province_name ?: '-',
                'institution' => $doc->institution_name ?: 'RS Jejaring Obgyn',
            ];

            $doctorOptions[] = $item;
            if ($sipStatus !== 'AKTIF') {
                $priorityDoctors[] = $item;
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

        if ($branchId) {
            $appsQuery->where('d.branch_id', $branchId);
        }
        if ($picUserId) {
            $appsQuery->where('d.assigned_pic_id', $picUserId);
        }

        $rawApps = $appsQuery->select(
            'sa.*',
            'd.full_name as doctor_name',
            'd.npa_pogi',
            'd.str_number',
            'd.sip_number as current_sip_number',
            'd.sip_expiry_date as current_sip_expiry_date',
            'd.status as skp_status',
            'b.branch_name as branch_name',
            'pr.name as province_name',
            'inst.name as institution_name',
            'h.full_name as handler_name',
            DB::raw('COALESCE(p.achieved_total_credits, 0) as total_skp')
        )->orderByDesc('sa.updated_at')->orderByDesc('sa.created_at')->get();

        $stageCounts = array_fill_keys(array_keys(self::STAGES), 0);
        $applications = [];
        foreach ($rawApps as $row) {
            $stageKey = array_key_exists($row->stage, self::STAGES) ? $row->stage : 'PENGAJUAN';
            $stageCounts[$stageKey]++;

            $applications[] = [
                'id' => $row->id,
                'application_code' => $row->application_code,
                'doctor_id' => $row->doctor_id,
                'doctor_name' => $row->doctor_name,
                'npa_pogi' => $row->npa_pogi ?: '-',
                'str_number' => $row->str_number ?: '-',
                'current_sip_number' => $row->current_sip_number ?: '-',
                'current_sip_expiry_date' => $row->current_sip_expiry_date,
                'application_type' => $row->application_type,
                'stage' => $stageKey,
                'stage_step' => self::STAGES[$stageKey]['step'],
                'stage_label' => self::STAGES[$stageKey]['short'],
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
                'branch' => $row->branch_name ?: 'PP POGI',
                'province' => $row->province_name ?: '-',
                'handler_name' => $row->handler_name ?: 'Tim Admin POGI',
                'notes' => $row->notes,
                'submitted_at' => $row->submitted_at ? Carbon::parse($row->submitted_at)->format('d M Y') : '-',
                'updated_at_human' => $row->updated_at ? Carbon::parse($row->updated_at)->format('d M Y, H:i') . ' WIB' : '-',
            ];
        }

        $inProgressCount = $stageCounts['PENGAJUAN']
            + $stageCounts['CEK_SKP_BERKAS']
            + $stageCounts['REKOMENDASI_POGI']
            + $stageCounts['PROSES_DINKES_PTSP'];

        $metrics = [
            'total_doctors' => $scopedDoctors->count(),
            'sip_aktif' => $sipAktif,
            'sip_akan_habis' => $sipAkanHabis,
            'sip_expired' => $sipExpired,
            'total_applications' => count($applications),
            'in_progress' => $inProgressCount,
            'sip_terbit' => $stageCounts['SIP_TERBIT'],
        ];

        $branches = DB::table('pogi_branches')->orderBy('branch_name')->pluck('branch_name')->toArray();

        return view('sip', [
            'user' => $user,
            'metrics' => $metrics,
            'stageCounts' => $stageCounts,
            'stageMeta' => self::STAGES,
            'applications' => $applications,
            'priorityDoctors' => $priorityDoctors,
            'doctorOptions' => $doctorOptions,
            'branches' => $branches,
            'canManageSip' => in_array($roleStr, ['SUPER_ADMIN', 'ADMIN_POGI'], true),
            'canCreateSip' => in_array($roleStr, ['SUPER_ADMIN', 'ADMIN_POGI'], true),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $roleStr = $this->resolveRole($user);
        if (!in_array($roleStr, ['SUPER_ADMIN', 'ADMIN_POGI'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: Peran Anda bersifat hanya-lihat (view-only) pada modul SIP.',
            ], 403);
        }

        $validated = $request->validate([
            'doctor_id' => ['required', 'string', 'exists:doctors,id'],
            'application_type' => ['required', 'string', Rule::in(['BARU', 'PERPANJANGAN', 'MUTASI_TEMPAT'])],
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

        if ($roleStr === 'ADMIN_CABANG' && $doctor->branch_id !== $user->branch_id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak untuk dokter di luar cabang Anda.'], 403);
        }
        if ($roleStr === 'ADMIN_POGI' && $doctor->assigned_pic_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak untuk dokter di luar binaan PIC Anda.'], 403);
        }

        $now = Carbon::now('Asia/Jakarta');
        $appId = (string) Str::uuid();
        $code = sprintf('SIP-%s-%s', $now->format('Ym'), strtoupper(Str::random(4)));
        $skpVerified = strtoupper((string) $doctor->status) === 'COMPLETE';
        $facility = trim((string) ($validated['facility_name'] ?? '')) ?: ($doctor->institution_name ?: '-');

        DB::table('sip_applications')->insert([
            'id' => $appId,
            'doctor_id' => $doctor->id,
            'branch_id' => $doctor->branch_id,
            'province_id' => $doctor->province_id,
            'institution_id' => $doctor->primary_institution_id,
            'application_code' => $code,
            'application_type' => $validated['application_type'],
            'stage' => 'PENGAJUAN',
            'skp_verified' => $skpVerified,
            'documents_complete' => false,
            'facility_name' => $facility,
            'notes' => $validated['notes'] ?: 'Permohonan pengurusan SIP baru diajukan dan siap masuk verifikasi SKP & berkas.',
            'handled_by_user_id' => $user->id,
            'submitted_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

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

    public function advanceStage(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        $roleStr = $this->resolveRole($user);
        if (!in_array($roleStr, ['SUPER_ADMIN', 'ADMIN_POGI'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: Peran Anda bersifat hanya-lihat (view-only) pada modul SIP.',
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

        if ($roleStr === 'ADMIN_POGI' && $doctor->assigned_pic_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak untuk dokter di luar binaan PIC Anda.'], 403);
        }

        $validated = $request->validate([
            'stage' => ['required', 'string', Rule::in(array_keys(self::STAGES))],
            'skp_verified' => ['nullable', 'boolean'],
            'documents_complete' => ['nullable', 'boolean'],
            'recommendation_letter_number' => ['nullable', 'string', 'max:120'],
            'dinkes_submission_number' => ['nullable', 'string', 'max:120'],
            'issued_sip_number' => ['nullable', 'string', 'max:120', Rule::requiredIf(fn () => $request->input('stage') === 'SIP_TERBIT')],
            'issued_sip_expiry_date' => ['nullable', 'date', Rule::requiredIf(fn () => $request->input('stage') === 'SIP_TERBIT')],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $now = Carbon::now('Asia/Jakarta');
        $targetStage = $validated['stage'];
        $currentStage = strtoupper((string) ($app->stage ?? 'PENGAJUAN'));

        $currentStep = (int) (self::STAGES[$currentStage]['step'] ?? 1);
        $targetStep = (int) (self::STAGES[$targetStage]['step'] ?? 1);

        if ($targetStep !== $currentStep && $targetStep !== $currentStep + 1) {
            return response()->json([
                'success' => false,
                'message' => "Transisi tahap SIP tidak valid: {$currentStage} tidak dapat langsung ke {$targetStage}. Harus berurutan sesuai alur kepatuhan.",
            ], 422);
        }

        if (in_array($targetStage, ['REKOMENDASI_POGI', 'PROSES_DINKES_PTSP', 'SIP_TERBIT'], true)) {
            if (strtoupper((string) ($doctor->status ?? 'INCOMPLETE')) !== 'COMPLETE') {
                return response()->json([
                    'success' => false,
                    'message' => 'Rekomendasi dan penerbitan SIP hanya dapat diproses jika kecukupan 160 SKP (3 ranah) dokter berstatus Memenuhi Syarat (COMPLETE).',
                ], 422);
            }
        }

        $recNumber = trim((string) ($validated['recommendation_letter_number'] ?? $app->recommendation_letter_number ?? ''));
        $recIssuedAt = $app->recommendation_issued_at;
        if (in_array($targetStage, ['REKOMENDASI_POGI', 'PROSES_DINKES_PTSP', 'SIP_TERBIT'], true)) {
            if ($recNumber === '') {
                $recNumber = sprintf('REK-POGI/%s/%s', $now->format('Ym'), substr($app->application_code, -4));
            }
            $recIssuedAt = $recIssuedAt ?: $now;
        }

        $dinkesNumber = trim((string) ($validated['dinkes_submission_number'] ?? $app->dinkes_submission_number ?? ''));
        $dinkesSubmittedAt = $app->dinkes_submitted_at;
        if (in_array($targetStage, ['PROSES_DINKES_PTSP', 'SIP_TERBIT'], true)) {
            if ($dinkesNumber === '') {
                $dinkesNumber = sprintf('PTSP-SIP/%s/%s', $now->format('Y'), substr($app->application_code, -4));
            }
            $dinkesSubmittedAt = $dinkesSubmittedAt ?: $now;
        }

        $issuedSipNumber = $validated['issued_sip_number'] ?? $app->issued_sip_number;
        $issuedSipExpiry = $validated['issued_sip_expiry_date'] ?? $app->issued_sip_expiry_date;
        $issuedAt = $app->issued_at;
        if ($targetStage === 'SIP_TERBIT') {
            $issuedAt = $issuedAt ?: $now;
        }

        DB::transaction(function () use (
            $id,
            $app,
            $doctor,
            $user,
            $now,
            $targetStage,
            $validated,
            $recNumber,
            $recIssuedAt,
            $dinkesNumber,
            $dinkesSubmittedAt,
            $issuedSipNumber,
            $issuedSipExpiry,
            $issuedAt,
            $request
        ) {
            DB::table('sip_applications')->where('id', $id)->update([
                'stage' => $targetStage,
                'skp_verified' => array_key_exists('skp_verified', $validated) ? (bool) $validated['skp_verified'] : $app->skp_verified,
                'documents_complete' => array_key_exists('documents_complete', $validated) ? (bool) $validated['documents_complete'] : $app->documents_complete,
                'recommendation_letter_number' => $recNumber ?: null,
                'recommendation_issued_at' => $recIssuedAt,
                'dinkes_submission_number' => $dinkesNumber ?: null,
                'dinkes_submitted_at' => $dinkesSubmittedAt,
                'issued_sip_number' => $issuedSipNumber ?: null,
                'issued_sip_expiry_date' => $issuedSipExpiry ?: null,
                'issued_at' => $issuedAt,
                'notes' => array_key_exists('notes', $validated) && $validated['notes'] !== null ? $validated['notes'] : $app->notes,
                'handled_by_user_id' => $user->id,
                'updated_at' => $now,
            ]);

            if ($targetStage === 'SIP_TERBIT' && $issuedSipNumber && $issuedSipExpiry) {
                DB::table('doctors')->where('id', $doctor->id)->update([
                    'sip_number' => $issuedSipNumber,
                    'sip_expiry_date' => $issuedSipExpiry,
                    'dashboard_updated_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $stageLabel = self::STAGES[$targetStage]['short'];
            DB::table('audit_logs')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'action' => 'SIP_APPLICATION_STAGE_UPDATED',
                'entity_name' => 'sip_applications',
                'entity_id' => $id,
                'old_values' => json_encode(['stage' => $app->stage]),
                'new_values' => json_encode([
                    'application_code' => $app->application_code,
                    'stage' => $targetStage,
                    'issued_sip_number' => $issuedSipNumber,
                    'message' => "Tahap pengurusan SIP {$app->application_code} ({$doctor->full_name}) diperbarui ke {$stageLabel}.",
                ]),
                'user_agent' => (string) $request->userAgent(),
                'created_at' => $now,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Status alur pengurusan SIP berhasil diperbarui.',
            'stage' => $targetStage,
        ]);
    }
}
