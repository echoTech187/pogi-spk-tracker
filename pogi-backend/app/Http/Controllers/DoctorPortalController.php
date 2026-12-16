<?php

namespace App\Http\Controllers;

use App\Domain\Entities\SystemRole;
use App\Models\SkpRegulationSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DoctorPortalController extends Controller
{
    private function loadDoctorWithRelationsById(string $doctorId): ?object
    {
        return DB::table('doctors as d')
            ->leftJoin('pogi_branches as b', 'd.branch_id', '=', 'b.id')
            ->leftJoin('provinces as prov', 'd.province_id', '=', 'prov.id')
            ->leftJoin('institutions as inst', 'd.primary_institution_id', '=', 'inst.id')
            ->leftJoin('users as pic', 'd.assigned_pic_id', '=', 'pic.id')
            ->select(
                'd.*',
                'b.branch_name',
                'b.branch_code',
                'prov.name as province_name',
                'inst.name as institution_name',
                'inst.city as institution_city',
                'pic.full_name as assigned_pic_name',
                'pic.email as assigned_pic_email',
                'pic.phone_number as assigned_pic_phone',
                'pic.role as assigned_pic_role'
            )
            ->whereNull('d.deleted_at')
            ->where('d.id', $doctorId)
            ->first();
    }

    private function buildRecipientInfo(object $doctor): array
    {
        $picRoleLabel = match (strtoupper((string) ($doctor->assigned_pic_role ?? ''))) {
            'SUPER_ADMIN' => 'Koordinator Pusat / PP POGI',
            'ADMIN_PUSAT' => 'Sekretariat Pusat / PP POGI',
            'ADMIN_CABANG' => 'Admin Cabang / ' . ($doctor->branch_name ?: 'POGI Cabang'),
            default => 'Admin Pendamping / ' . ($doctor->branch_name ?: 'PP POGI'),
        };
        $recipientContactParts = array_values(array_filter([
            $doctor->assigned_pic_email ?: null,
            $doctor->assigned_pic_phone ?: null,
        ]));

        return [
            'user_id' => $doctor->assigned_pic_id ?? null,
            'name' => $doctor->assigned_pic_name ?: 'Sekretariat Pusat PP POGI',
            'title' => $picRoleLabel,
            'contact' => !empty($recipientContactParts) ? implode(' / ', $recipientContactParts) : 'sekretariat@pogi.or.id',
        ];
    }

    /**
     * Ambil seluruh konteks data dokter yang sedang login untuk Portal Mandiri B2C.
     */
    private function resolvePortalContext(Request $request): ?array
    {
        $user = $request->user();
        if (!$user) {
            return null;
        }

        $doctorQuery = DB::table('doctors as d')
            ->leftJoin('pogi_branches as b', 'd.branch_id', '=', 'b.id')
            ->leftJoin('provinces as prov', 'd.province_id', '=', 'prov.id')
            ->leftJoin('institutions as inst', 'd.primary_institution_id', '=', 'inst.id')
            ->leftJoin('users as pic', 'd.assigned_pic_id', '=', 'pic.id')
            ->select(
                'd.*',
                'b.branch_name',
                'b.branch_code',
                'prov.name as province_name',
                'inst.name as institution_name',
                'inst.city as institution_city',
                'pic.full_name as assigned_pic_name',
                'pic.email as assigned_pic_email',
                'pic.phone_number as assigned_pic_phone',
                'pic.role as assigned_pic_role'
            )
            ->whereNull('d.deleted_at');

        $scopeService = app(\App\Domain\Services\AccessScopeService::class);
        $scopeService->applyDoctorQueryScope($doctorQuery, $user, 'd');
        if ($request->filled('doctor_id')) {
            $doctorQuery->where('d.id', $request->query('doctor_id'));
        }

        $doctor = $doctorQuery->orderByDesc('d.updated_at')->first();
        if (!$doctor) {
            if ($request->filled('doctor_id') && DB::table('doctors')->where('id', $request->query('doctor_id'))->whereNull('deleted_at')->exists()) {
                abort(403, 'Akses ditolak: Dokter berada di luar cakupan peran Anda.');
            }
            return null;
        }

        $period = DB::table('doctor_skp_periods')
            ->where('doctor_id', $doctor->id)
            ->where('is_active', true)
            ->first()
            ?? DB::table('doctor_skp_periods')
                ->where('doctor_id', $doctor->id)
                ->first();

        $reg = SkpRegulationSetting::getActiveSettings($doctor->regulation_tier_code ?? null);
        $targetTotal = (float) ($reg->target_total_credits ?: 160.0);
        $minPemb = (float) ($reg->target_pembelajaran_credits ?: ($targetTotal * (((float) ($reg->pct_pembelajaran ?? 20.0)) / 100.0)));
        $maxPemb = $targetTotal * (((float) ($reg->max_pct_pembelajaran ?? 40.0)) / 100.0);
        $minPel = (float) ($reg->target_pelayanan_credits ?: ($targetTotal * (((float) ($reg->pct_pelayanan ?? 60.0)) / 100.0)));
        $maxPel = $targetTotal * (((float) ($reg->max_pct_pelayanan ?? 80.0)) / 100.0);
        $minPeng = (float) ($reg->target_pengabdian_credits ?: ($targetTotal * (((float) ($reg->pct_pengabdian ?? 2.0)) / 100.0)));
        $maxPeng = $targetTotal * (((float) ($reg->max_pct_pengabdian ?? 10.0)) / 100.0);

        $pel = (float) ($period->achieved_pelayanan_credits ?? 0);
        $pemb = (float) ($period->achieved_pembelajaran_credits ?? 0);
        $peng = (float) ($period->achieved_pengabdian_credits ?? 0);
        $countedTotal = min($pel, $maxPel) + min($pemb, $maxPemb) + min($peng, $maxPeng);

        $pendingCredits = (float) DB::table('skp_entries')
            ->where('doctor_id', $doctor->id)
            ->when($period, function ($q) use ($period) {
                $q->where(function ($sub) use ($period) {
                    $sub->where('period_id', $period->id);
                    if ((int) ($period->cycle_number ?? 1) === 1) {
                        $sub->orWhereNull('period_id');
                    }
                });
            })
            ->whereIn('status', ['SUBMITTED', 'PENDING'])
            ->whereExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('doctor_documents')
                    ->whereColumn('doctor_documents.skp_entry_id', 'skp_entries.id')
                    ->whereNull('doctor_documents.deleted_at');
            })
            ->sum('credit_amount');

        $entries = DB::table('skp_entries as se')
            ->leftJoin('users as v', 'se.verified_by_user_id', '=', 'v.id')
            ->where('se.doctor_id', $doctor->id)
            ->when($period, function ($q) use ($period) {
                $q->where(function ($sub) use ($period) {
                    $sub->where('se.period_id', $period->id);
                    if ((int) ($period->cycle_number ?? 1) === 1) {
                        $sub->orWhereNull('se.period_id');
                    }
                });
            })
            ->select('se.*', 'v.full_name as verifier_name')
            ->orderByDesc('se.activity_date')
            ->orderByDesc('se.created_at')
            ->get();

        $documents = DB::table('doctor_documents as dd')
            ->leftJoin('skp_entries as se', 'dd.skp_entry_id', '=', 'se.id')
            ->leftJoin('users as v', 'dd.verified_by_user_id', '=', 'v.id')
            ->where('dd.doctor_id', $doctor->id)
            ->whereNull('dd.deleted_at')
            ->when($period, function ($q) use ($period) {
                $q->where(function ($sub) use ($period) {
                    $sub->where('se.period_id', $period->id);
                    if ((int) ($period->cycle_number ?? 1) === 1) {
                        $sub->orWhereNull('se.period_id');
                    }
                });
            })
            ->select(
                'dd.*',
                'se.domain as entry_domain',
                'se.credit_amount as entry_credit',
                'se.status as entry_status',
                'se.title as entry_title',
                'se.activity_date as entry_date',
                'se.rejection_reason as entry_rejection_reason',
                'v.full_name as verifier_name'
            )
            ->orderByDesc('dd.created_at')
            ->get();

        $verifiedEntryMap = $documents
            ->filter(fn ($d) => !empty($d->is_verified) && !empty($d->skp_entry_id))
            ->pluck('id', 'skp_entry_id')
            ->all();

        $documents = $documents->map(function ($doc) use ($verifiedEntryMap) {
            $status = 'NOT_SUBMITTED';
            $isSuperseded = false;

            if (!empty($doc->is_verified)) {
                $status = 'DONE';
            } elseif (!empty($doc->entry_status)) {
                $entryStatusUpper = strtoupper((string) $doc->entry_status);
                $hasDifferentVerifiedSibling = $entryStatusUpper === 'DONE'
                    && !empty($doc->skp_entry_id)
                    && !empty($verifiedEntryMap[$doc->skp_entry_id])
                    && (string) $verifiedEntryMap[$doc->skp_entry_id] !== (string) $doc->id;
                $isSuperseded = $hasDifferentVerifiedSibling;
                $status = $hasDifferentVerifiedSibling ? 'NOT_SUBMITTED' : $entryStatusUpper;
            }

            $doc->computed_status = $status;
            $doc->is_superseded_unverified = $isSuperseded;
            return $doc;
        });

        $latestSip = DB::table('sip_applications')
            ->where('doctor_id', $doctor->id)
            ->orderByDesc('updated_at')
            ->first();

        $sipApplications = DB::table('sip_applications as sa')
            ->leftJoin('institutions as inst', 'sa.institution_id', '=', 'inst.id')
            ->where('sa.doctor_id', $doctor->id)
            ->select('sa.*', 'inst.name as resolved_institution_name')
            ->orderByDesc('sa.updated_at')
            ->orderByDesc('sa.created_at')
            ->limit(8)
            ->get();

        $additionalSips = collect();
        if (Schema::hasTable('doctor_additional_institutions')) {
            $additionalSips = DB::table('doctor_additional_institutions as dai')
                ->leftJoin('institutions as ai', 'dai.institution_id', '=', 'ai.id')
                ->where('dai.doctor_id', $doctor->id)
                ->select('dai.*', 'ai.name as resolved_institution_name')
                ->orderByDesc('dai.is_primary')
                ->orderBy('dai.created_at')
                ->get();
        }

        $institutionsList = DB::table('institutions')
            ->orderBy('name')
            ->get(['id', 'name', 'city', 'branch_id', 'province_id']);

        $notSubmittedEntries = $entries
            ->filter(fn ($e) => in_array(strtoupper((string) ($e->status ?? '')), ['NOT_SUBMITTED', 'REJECTED'], true))
            ->values();

        $cycleYears = max(1, (int) ($reg->cycle_years ?? 5));
        $start = $period && $period->start_date ? Carbon::parse($period->start_date) : Carbon::now()->startOfYear();
        $end = $period && $period->end_date ? Carbon::parse($period->end_date) : $start->copy()->addYears($cycleYears)->subDay();
        $now = Carbon::now();
        $totalDays = max(1, $start->diffInDays($end));
        $elapsedDays = max(0, min($totalDays, $start->diffInDays($now, false) < 0 ? 0 : $start->diffInDays($now)));
        $currentYear = min($cycleYears, max(1, (int) ceil(($elapsedDays + 1) / 365.25)));
        $yearlyTarget = round($targetTotal / $cycleYears, 1);

        $years = [];
        for ($y = 1; $y <= $cycleYears; $y++) {
            $cumTarget = round($yearlyTarget * $y, 1);
            $pctYear = min(100, (int) round(($countedTotal / max(1, $cumTarget)) * 100));
            $years[] = [
                'year' => $y,
                'target' => $cumTarget,
                'pct' => $pctYear,
                'state' => $y < $currentYear ? 'PAST' : ($y === $currentYear ? 'CURRENT' : 'UPCOMING'),
            ];
        }

        $shortPemb = max(0.0, round($minPemb - $pemb, 1));
        $shortPel = max(0.0, round($minPel - $pel, 1));
        $shortPeng = max(0.0, round($minPeng - $peng, 1));
        $shortTotal = max(0.0, round($targetTotal - $countedTotal, 1));

        $hasPendingDocs = $documents->whereIn('computed_status', ['SUBMITTED', 'PENDING'])->count() > 0;
        $isComplete = ($countedTotal >= $targetTotal)
            && ($shortPemb <= 0 && $shortPel <= 0 && $shortPeng <= 0)
            && !$hasPendingDocs;

        $deficits = [
            [
                'domain' => 'PELAYANAN',
                'label' => 'Pelayanan Klinis (60% – 80%)',
                'category_param' => 'Pelayanan',
                'achieved' => round($pel, 1),
                'min_target' => round($minPel, 1),
                'max_cap' => round($maxPel, 1),
                'shortfall' => $shortPel,
                'pct_min' => min(100, (int) round(($pel / max(0.1, $minPel)) * 100)),
                'desc' => 'Logbook asuhan kebidanan, jaga IGD, persalinan SC/spontan, tindakan klinis.',
            ],
            [
                'domain' => 'PEMBELAJARAN',
                'label' => 'Pembelajaran Ilmiah (20% – 40%)',
                'category_param' => 'Pembelajaran',
                'achieved' => round($pemb, 1),
                'min_target' => round($minPemb, 1),
                'max_cap' => round($maxPemb, 1),
                'shortfall' => $shortPemb,
                'pct_min' => min(100, (int) round(($pemb / max(0.1, $minPemb)) * 100)),
                'desc' => 'Sertifikat PIT POGI, workshop USG, webinar Plataran Sehat, simposium.',
            ],
            [
                'domain' => 'PENGABDIAN',
                'label' => 'Pengabdian Masyarakat (2% – 10%)',
                'category_param' => 'Pengabdian',
                'achieved' => round($peng, 1),
                'min_target' => round($minPeng, 1),
                'max_cap' => round($maxPeng, 1),
                'shortfall' => $shortPeng,
                'pct_min' => min(100, (int) round(($peng / max(0.1, $minPeng)) * 100)),
                'desc' => 'Bakti sosial kesehatan reproduksi, skrining serviks, KIA, edukasi KB.',
            ],
        ];

        $picWaDigits = null;
        if (!empty($doctor->assigned_pic_phone)) {
            $digits = preg_replace('/\D+/', '', (string) $doctor->assigned_pic_phone);
            if ($digits !== '') {
                if (str_starts_with($digits, '0')) {
                    $digits = '62' . substr($digits, 1);
                } elseif (!str_starts_with($digits, '62')) {
                    $digits = '62' . $digits;
                }
                $picWaDigits = $digits;
            }
        }

        $activeConsent = null;
        $latestConsent = null;
        if (Schema::hasTable('doctor_kemenkes_consents')) {
            $latestConsent = DB::table('doctor_kemenkes_consents as c')
                ->leftJoin('users as av', 'c.admin_verified_by_user_id', '=', 'av.id')
                ->where('c.doctor_id', $doctor->id)
                ->select('c.*', 'av.full_name as admin_verified_by_name')
                ->orderByDesc('c.signed_at')
                ->first();

            $activeConsent = DB::table('doctor_kemenkes_consents as c')
                ->leftJoin('users as av', 'c.admin_verified_by_user_id', '=', 'av.id')
                ->where('c.doctor_id', $doctor->id)
                ->where('c.status', 'ACTIVE')
                ->whereDate('c.valid_until', '>=', Carbon::today()->toDateString())
                ->select('c.*', 'av.full_name as admin_verified_by_name')
                ->orderByDesc('c.signed_at')
                ->first();
        }

        $picRoleLabel = match (strtoupper((string) ($doctor->assigned_pic_role ?? ''))) {
            'SUPER_ADMIN' => 'Koordinator Pusat / PP POGI',
            'ADMIN_PUSAT' => 'Sekretariat Pusat / PP POGI',
            'ADMIN_CABANG' => 'Admin Cabang / ' . ($doctor->branch_name ?: 'POGI Cabang'),
            default => 'Admin Pendamping / ' . ($doctor->branch_name ?: 'PP POGI'),
        };
        $recipientContactParts = array_values(array_filter([
            $doctor->assigned_pic_email ?: null,
            $doctor->assigned_pic_phone ?: null,
        ]));
        $recipientInfo = [
            'user_id' => $doctor->assigned_pic_id ?? null,
            'name' => $doctor->assigned_pic_name ?: 'Sekretariat Pusat PP POGI',
            'title' => $picRoleLabel,
            'contact' => !empty($recipientContactParts) ? implode(' / ', $recipientContactParts) : 'sekretariat@pogi.or.id',
        ];

        return [
            'user' => $user,
            'doctor' => $doctor,
            'period' => $period,
            'reg' => $reg,
            'entries' => $entries,
            'notSubmittedEntries' => $notSubmittedEntries,
            'documents' => $documents,
            'latestSip' => $latestSip,
            'sipApplications' => $sipApplications,
            'additionalSips' => $additionalSips,
            'institutionsList' => $institutionsList,
            'picWaDigits' => $picWaDigits,
            'activeConsent' => $activeConsent,
            'latestConsent' => $latestConsent,
            'hasLmsPassword' => !empty($doctor->plataran_sehat_pass_encrypted),
            'recipientInfo' => $recipientInfo,
            'metrics' => [
                'target_total' => $targetTotal,
                'counted_total' => round($countedTotal, 1),
                'overall_pct' => min(100, (int) round(($countedTotal / max(1, $targetTotal)) * 100)),
                'short_total' => $shortTotal,
                'pelayanan' => round($pel, 1),
                'pembelajaran' => round($pemb, 1),
                'pengabdian' => round($peng, 1),
                'pending_credits' => round($pendingCredits, 1),
                'is_complete' => $isComplete,
                'cycle_start' => $start->format('d M Y'),
                'cycle_end' => $end->format('d M Y'),
                'current_year' => $currentYear,
                'years' => $years,
                'total_docs' => $documents->count(),
                'verified_docs' => $documents->where('computed_status', 'DONE')->count(),
                'pending_docs' => $documents->whereIn('computed_status', ['SUBMITTED', 'PENDING'])->count(),
                'rejected_docs' => $documents->where('computed_status', 'REJECTED')->count(),
                'has_active_consent' => (bool) $activeConsent,
            ],
            'deficits' => $deficits,
        ];
    }

    /**
     * Halaman 1 B2C Dokter: Ringkasan SKP Saya (/portal/skp)
     */
    public function overview(Request $request): View|RedirectResponse
    {
        $ctx = $this->resolvePortalContext($request);
        if (!$ctx) {
            return redirect()->route('profile')->with('error', 'Profil dokter tidak ditemukan.');
        }

        return view('doctor-portal.overview', $ctx);
    }

    /**
     * Halaman B2C Dokter: Status & Pengajuan SIP Saya (/portal/sip)
     */
    public function sip(Request $request): View|RedirectResponse
    {
        $ctx = $this->resolvePortalContext($request);
        if (!$ctx) {
            return redirect()->route('profile')->with('error', 'Profil dokter tidak ditemukan.');
        }

        return view('doctor-portal.sip', $ctx);
    }

    /**
     * Pengajuan mandiri permohonan SIP (Baru / Perpanjangan / Mutasi Tempat) oleh Dokter di Portal.
     */
    public function storeSipApplication(Request $request): JsonResponse
    {
        $ctx = $this->resolvePortalContext($request);
        if (!$ctx) {
            return response()->json(['success' => false, 'message' => 'Profil dokter tidak ditemukan.'], 404);
        }

        $doctor = $ctx['doctor'];
        $user = $ctx['user'];

        $validated = $request->validate([
            'application_type' => ['required', 'string', 'in:BARU,PERPANJANGAN,MUTASI_TEMPAT'],
            'target_practice_sip_id' => ['nullable', 'string', 'max:36'],
            'institution_id' => ['nullable', 'string', 'max:36', 'exists:institutions,id'],
            'facility_name' => ['nullable', 'string', 'max:180'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $rawTarget = trim((string) ($validated['target_practice_sip_id'] ?? ''));
        $resolvedTargetSipId = null;
        $targetExtra = null;
        $targetPracticeSlot = null;
        if ($rawTarget === 'PRIMARY') {
            $targetPracticeSlot = 'PRIMARY';
        } elseif ($rawTarget === 'NEW_ADDITIONAL') {
            $targetPracticeSlot = 'NEW_ADDITIONAL';
        } elseif ($rawTarget !== '') {
            if (!Schema::hasTable('doctor_additional_institutions')) {
                return response()->json(['success' => false, 'message' => 'Tabel multi-SIP belum tersedia.'], 422);
            }
            $targetExtra = DB::table('doctor_additional_institutions')
                ->where('id', $rawTarget)
                ->where('doctor_id', $doctor->id)
                ->first();
            if (!$targetExtra) {
                return response()->json(['success' => false, 'message' => 'Slot SIP tambahan yang dipilih tidak ditemukan pada profil Anda.'], 422);
            }
            $resolvedTargetSipId = $targetExtra->id;
            $targetPracticeSlot = 'ADDITIONAL';
        }

        if ($validated['application_type'] === 'BARU' && Schema::hasTable('doctor_additional_institutions')) {
            $activeSipCount = (!empty($doctor->sip_number) ? 1 : 0)
                + DB::table('doctor_additional_institutions')->where('doctor_id', $doctor->id)->whereNotNull('sip_number')->count();
            if ($activeSipCount >= 3) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda sudah memiliki 3 SIP aktif (batas maksimal PP 28/2024). Gunakan Perpanjangan atau Mutasi Tempat.',
                ], 422);
            }
        }

        $targetInstId = !empty($validated['institution_id']) ? (string) $validated['institution_id'] : null;
        $targetInstRow = $targetInstId ? DB::table('institutions')->where('id', $targetInstId)->first() : null;
        $resolvedInstId = $targetInstRow?->id ?? ($targetExtra?->institution_id ?? $doctor->primary_institution_id);
        $facility = trim((string) ($validated['facility_name'] ?? ''))
            ?: ($targetInstRow?->name ?: ($targetExtra?->facility_name ?: ($doctor->institution_name ?: '-')));

        $now = Carbon::now('Asia/Jakarta');
        $appId = (string) Str::uuid();
        $code = sprintf('SIP-%s-%s', $now->format('Ym'), strtoupper(Str::random(4)));
        $skpVerified = strtoupper((string) ($doctor->status ?? 'INCOMPLETE')) === 'COMPLETE';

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
            'notes' => !empty($validated['notes']) ? trim($validated['notes']) : 'Pengajuan mandiri dari Portal Dokter menunggu verifikasi admin POGI.',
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
                "Pengajuan SIP Baru ({$code})",
                "Dokter {$doctor->full_name} mengajukan permohonan SIP ({$validated['application_type']}) di {$facility}.",
                '/sip?application=' . urlencode($appId),
                "sip_app:{$appId}"
            );
        } catch (\Throwable $e) {
            // Non-blocking notification insert
        }

        DB::table('audit_logs')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'action' => 'PORTAL_SIP_APPLICATION_CREATED',
            'entity_name' => 'sip_applications',
            'entity_id' => $appId,
            'new_values' => json_encode([
                'application_code' => $code,
                'doctor_id' => $doctor->id,
                'doctor_name' => $doctor->full_name,
                'application_type' => $validated['application_type'],
                'facility_name' => $facility,
                'message' => "Dokter {$doctor->full_name} mengajukan permohonan SIP {$code} ({$validated['application_type']}) melalui Portal Mandiri.",
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 250),
            'created_at' => $now,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Permohonan SIP {$code} berhasil dikirim ke antrean POGI.",
            'application_id' => $appId,
            'application_code' => $code,
        ], 201);
    }

    /**
     * Halaman 2 B2C Dokter: Berkas & Bukti SKP (/portal/documents)
     */
    public function documents(Request $request): View|RedirectResponse
    {
        $ctx = $this->resolvePortalContext($request);
        if (!$ctx) {
            return redirect()->route('profile')->with('error', 'Profil dokter tidak ditemukan.');
        }

        return view('doctor-portal.documents', $ctx);
    }

    /**
     * Halaman 3 B2C Dokter: Detektor Kekurangan & Rekomendasi SKP (/portal/deficits)
     */
    public function deficits(Request $request): View|RedirectResponse
    {
        $ctx = $this->resolvePortalContext($request);
        if (!$ctx) {
            return redirect()->route('profile')->with('error', 'Profil dokter tidak ditemukan.');
        }

        $deficitDomains = collect($ctx['deficits'])
            ->where('shortfall', '>', 0)
            ->pluck('domain')
            ->all();

        $now = Carbon::now();
        $today = $now->toDateString();
        $nowDateTime = $now->format('Y-m-d H:i:s');
        $hasRegStart = Schema::hasColumn('skp_events', 'registration_start_date');
        $hasRegEnd = Schema::hasColumn('skp_events', 'registration_end_date');
        $hasEventTime = Schema::hasColumn('skp_events', 'event_time');

        $eventsQuery = DB::table('skp_events as e')
            ->leftJoin('event_categories as c', 'e.category_id', '=', 'c.id')
            ->select(
                'e.*',
                'c.name as category_name',
                'c.domain as category_domain'
            )
            ->when(Schema::hasColumn('skp_events', 'is_active'), fn($q) => $q->where('e.is_active', true))
            ->when($hasRegStart, function ($q) use ($today) {
                $q->whereNotNull('e.registration_start_date')
                    ->whereDate('e.registration_start_date', '<=', $today);
            })
            ->when($hasRegEnd, function ($q) use ($hasEventTime, $nowDateTime, $today) {
                $q->whereNotNull('e.registration_end_date');
                if ($hasEventTime) {
                    $q->whereRaw("CONCAT(DATE(e.registration_end_date), ' ', COALESCE(e.event_time, '23:59:59')) >= ?", [$nowDateTime]);
                } else {
                    $q->whereDate('e.registration_end_date', '>=', $today);
                }
            }, function ($q) use ($hasEventTime, $nowDateTime, $today) {
                $q->where(function ($sub) use ($hasEventTime, $nowDateTime, $today) {
                    $sub->whereNull('e.event_date');
                    if ($hasEventTime) {
                        $sub->orWhereRaw("CONCAT(DATE(e.event_date), ' ', COALESCE(e.event_time, '23:59:59')) >= ?", [$nowDateTime]);
                    } else {
                        $sub->orWhereDate('e.event_date', '>=', $today);
                    }
                });
            })
            ->orderBy('e.event_date', 'asc');

        if (!empty($deficitDomains)) {
            $eventsQuery->whereIn('c.domain', $deficitDomains);
        }

        $ctx['recommendedEvents'] = $eventsQuery->limit(8)->get();

        return view('doctor-portal.deficits', $ctx);
    }

    /**
     * Halaman 4 B2C Dokter: Surat Pernyataan & Pemberian Akses Kemenkes (/portal/consent)
     */
    public function consent(Request $request): View|RedirectResponse
    {
        $ctx = $this->resolvePortalContext($request);
        if (!$ctx) {
            return redirect()->route('profile')->with('error', 'Profil dokter tidak ditemukan.');
        }

        return view('doctor-portal.consent', $ctx);
    }

    private function validateConsentSignInput(Request $request): array
    {
        return $request->validate([
            'kemenkes_membership_id' => ['required', 'string', 'max:150'],
            'birth_place' => ['required', 'string', 'max:120'],
            'birth_date' => ['required', 'date', 'before:today'],
            'address' => ['required', 'string', 'max:500'],
            'purpose' => ['required', 'string', 'max:500'],
            'valid_until' => ['required', 'date', 'after_or_equal:today'],
            'signed_location' => ['nullable', 'string', 'max:120'],
            'signature_data_url' => ['required', 'string', 'max:700000'],
        ], [
            'kemenkes_membership_id.required' => 'ID Kepesertaan Kemenkes / Plataran Sehat wajib diisi.',
            'birth_place.required' => 'Tempat lahir wajib diisi.',
            'birth_date.required' => 'Tanggal lahir wajib diisi.',
            'address.required' => 'Alamat domisili/praktik wajib diisi.',
            'purpose.required' => 'Tujuan pemberian akses wajib diisi.',
            'valid_until.required' => 'Tanggal masa berlaku persetujuan wajib diisi.',
            'signature_data_url.required' => 'Tanda tangan dokter pada Signature Pad wajib diisi.',
        ]);
    }

    private function persistSignedConsent(object $doctor, ?string $actorUserId, array $validated, array $recipient): array
    {
        $sigUrl = trim((string) $validated['signature_data_url']);
        if (!preg_match('/^data:image\/png;base64,([A-Za-z0-9+\/=]+)$/', $sigUrl, $matches)) {
            return ['error' => 'Format tanda tangan harus berupa gambar PNG yang sah.'];
        }
        $decodedSig = base64_decode($matches[1], true);
        if ($decodedSig === false || strlen($decodedSig) < 100 || strlen($decodedSig) > 512000) {
            return ['error' => 'Tanda tangan tidak valid atau melebihi batas ukuran.'];
        }

        $now = Carbon::now();
        $romanMonths = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        $romanMonth = $romanMonths[max(0, min(11, $now->month - 1))];

        $phoneEmail = implode(' / ', array_values(array_filter([
            $doctor->whatsapp_number ?: null,
            $doctor->email ?: null,
        ])));
        $addressCombined = trim((string) $validated['address'])
            . (!empty($doctor->institution_name) ? ' — ' . $doctor->institution_name : '');

        $consentId = (string) Str::uuid();
        $signedLocation = trim((string) ($validated['signed_location'] ?? ($doctor->institution_city ?: $doctor->province_name ?: 'Jakarta')));
        $letterNumber = '';

        DB::transaction(function () use (
            $doctor,
            $actorUserId,
            $validated,
            $sigUrl,
            $now,
            $romanMonth,
            &$letterNumber,
            $phoneEmail,
            $addressCombined,
            $recipient,
            $consentId,
            $signedLocation
        ) {
            DB::table('doctors')->where('id', $doctor->id)->lockForUpdate()->first();
            $seqCount = DB::table('doctor_kemenkes_consents')
                ->whereYear('created_at', $now->year)
                ->lockForUpdate()
                ->count() + 1;
            do {
                $letterNumber = sprintf('%03d/POGI-AKSES/%s/%d', $seqCount, $romanMonth, $now->year);
                $seqCount++;
            } while (DB::table('doctor_kemenkes_consents')->where('letter_number', $letterNumber)->exists());

            DB::table('doctor_kemenkes_consents')
                ->where('doctor_id', $doctor->id)
                ->where('status', 'ACTIVE')
                ->update([
                    'status' => 'REVOKED',
                    'revoked_at' => $now,
                    'updated_at' => $now,
                ]);

            DB::table('doctors')
                ->where('id', $doctor->id)
                ->update([
                    'birth_place' => trim((string) $validated['birth_place']),
                    'birth_date' => $validated['birth_date'],
                    'address' => trim((string) $validated['address']),
                    'plataran_sehat_username' => trim((string) $validated['kemenkes_membership_id']),
                    'updated_at' => $now,
                ]);

            DB::table('doctor_kemenkes_consents')->insert([
                'id' => $consentId,
                'doctor_id' => $doctor->id,
                'recipient_user_id' => $recipient['user_id'],
                'letter_number' => $letterNumber,
                'doctor_name' => $doctor->full_name,
                'specialization' => $doctor->specialization_title ?: 'Spesialis Obstetri dan Ginekologi (Sp.OG)',
                'str_number' => $doctor->str_number ?: '-',
                'kemenkes_membership_id' => trim((string) $validated['kemenkes_membership_id']),
                'birth_place' => trim((string) $validated['birth_place']),
                'birth_date' => $validated['birth_date'],
                'address' => $addressCombined,
                'phone_email' => $phoneEmail ?: '-',
                'recipient_name' => $recipient['name'],
                'recipient_title' => $recipient['title'],
                'recipient_contact' => $recipient['contact'],
                'purpose' => trim((string) $validated['purpose']),
                'signature_data_url' => $sigUrl,
                'signed_location' => $signedLocation,
                'signed_at' => $now,
                'valid_from' => $now->toDateString(),
                'valid_until' => $validated['valid_until'],
                'status' => 'ACTIVE',
                'admin_verification_status' => 'PENDING_REVIEW',
                'admin_verified_by_user_id' => null,
                'admin_verified_at' => null,
                'admin_verification_notes' => null,
                'revoked_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('audit_logs')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => $actorUserId,
                'action' => 'SIGN_KEMENKES_ACCESS_CONSENT',
                'entity_name' => 'doctor_kemenkes_consents',
                'entity_id' => $consentId,
                'old_values' => null,
                'new_values' => json_encode([
                    'doctor_id' => $doctor->id,
                    'letter_number' => $letterNumber,
                    'kemenkes_membership_id' => trim((string) $validated['kemenkes_membership_id']),
                    'recipient_name' => $recipient['name'],
                    'valid_until' => $validated['valid_until'],
                ]),
                'ip_address' => request()->ip(),
                'user_agent' => substr((string) request()->userAgent(), 0, 250),
                'created_at' => $now,
            ]);
        });

        try {
            \App\Domain\Services\NotificationService::notifyAdminsForDoctorEvent(
                (string) $doctor->id,
                'CONSENT',
                'Persetujuan Kemenkes Ditandatangani',
                "Dokter {$doctor->full_name} telah menandatangani surat persetujuan akses Kemenkes ({$letterNumber}) dan menunggu verifikasi.",
                '/doctor-detail?id=' . urlencode((string) $doctor->id),
                "consent:{$consentId}"
            );
        } catch (\Throwable $e) {
            // Non-blocking notification insert
        }

        return ['consent' => DB::table('doctor_kemenkes_consents')->where('id', $consentId)->first()];
    }

    private function persistKemenkesCredentials(
        object $doctor,
        object $activeConsent,
        ?string $actorUserId,
        string $username,
        string $plainPassword,
        Request $request,
        bool $activatePortalUser = false
    ): ?User {
        $now = Carbon::now();
        $encryptedPass = Crypt::encryptString(trim($plainPassword));

        DB::table('doctors')
            ->where('id', $doctor->id)
            ->update([
                'plataran_sehat_username' => $username,
                'plataran_sehat_pass_encrypted' => $encryptedPass,
                'updated_at' => $now,
            ]);

        $portalUser = null;
        if ($activatePortalUser) {
            $linkedTrashed = false;
            if (!empty($doctor->user_id)) {
                $candidate = User::withTrashed()->find($doctor->user_id);
                if ($candidate && $candidate->trashed()) {
                    $linkedTrashed = true;
                } elseif ($candidate && $candidate->isDoctor()) {
                    $portalUser = $candidate;
                }
            }
            if (!$portalUser && !$linkedTrashed && !empty($doctor->email)) {
                $candidate = User::withTrashed()->where('email', strtolower(trim((string) $doctor->email)))->first();
                if ($candidate && $candidate->trashed() && $candidate->isDoctor()) {
                    $linkedTrashed = true;
                } elseif ($candidate && $candidate->isDoctor()) {
                    $portalUser = $candidate;
                }
            }
            if (!$portalUser && !$linkedTrashed) {
                $rawEmail = strtolower(trim((string) ($doctor->email ?? '')));
                $emailTaken = $rawEmail === '' || User::withTrashed()->where('email', $rawEmail)->exists();
                $cleanDocUuid = str_replace('-', '', (string) $doctor->id);
                $portalEmail = $emailTaken
                    ? ('dokter.' . $cleanDocUuid . '@portal.pogi.or.id')
                    : $rawEmail;

                $portalUser = User::create([
                    'id' => (string) Str::uuid(),
                    'role' => 'DOKTER',
                    'full_name' => $doctor->full_name,
                    'email' => $portalEmail,
                    'phone_number' => $doctor->whatsapp_number,
                    'password_hash' => Hash::make(trim($plainPassword)),
                    'branch_id' => $doctor->branch_id,
                    'is_active' => true,
                    'account_status' => 'ACTIVE',
                ]);
            } elseif ($portalUser && empty($portalUser->password_hash)) {
                $portalUser->password_hash = Hash::make(trim($plainPassword));
                $portalUser->save();
            }

            if ($portalUser && $doctor->user_id !== $portalUser->id) {
                DB::table('doctors')->where('id', $doctor->id)->update([
                    'user_id' => $portalUser->id,
                    'updated_at' => $now,
                ]);
            }
        }

        DB::table('audit_logs')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $actorUserId ?: $portalUser?->id,
            'action' => 'UPDATE_KEMENKES_ACCESS_CREDENTIALS',
            'entity_name' => 'doctors',
            'entity_id' => $doctor->id,
            'old_values' => null,
            'new_values' => json_encode([
                'consent_id' => $activeConsent->id,
                'plataran_sehat_username' => $username,
                'password_updated' => true,
                'via_invite' => $activatePortalUser,
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 250),
            'created_at' => $now,
        ]);

        return $portalUser;
    }

    /**
     * Langkah 1: Simpan formulir & tanda tangan Surat Pernyataan Pemberian Akses Kemenkes.
     */
    public function signConsent(Request $request): JsonResponse
    {
        $ctx = $this->resolvePortalContext($request);
        if (!$ctx) {
            return response()->json(['success' => false, 'message' => 'Profil dokter tidak ditemukan.'], 404);
        }

        $validated = $this->validateConsentSignInput($request);
        $result = $this->persistSignedConsent($ctx['doctor'], $ctx['user']->id, $validated, $ctx['recipientInfo']);
        if (!empty($result['error'])) {
            return response()->json(['success' => false, 'message' => $result['error']], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Surat Pernyataan dan Persetujuan berhasil ditandatangani. Silakan lanjutkan mengisi kata sandi akses Kemenkes.',
            'next_step' => 2,
            'consent' => $result['consent'],
        ]);
    }

    /**
     * Langkah 2: Simpan kredensial kata sandi Kemenkes/Plataran Sehat secara terenkripsi setelah formulir ditandatangani.
     */
    public function saveKemenkesCredentials(Request $request): JsonResponse
    {
        $ctx = $this->resolvePortalContext($request);
        if (!$ctx) {
            return response()->json(['success' => false, 'message' => 'Profil dokter tidak ditemukan.'], 404);
        }

        $doctor = $ctx['doctor'];
        $user = $ctx['user'];
        $activeConsent = $ctx['activeConsent'];

        if (!$activeConsent) {
            return response()->json([
                'success' => false,
                'message' => 'Harap isi dan tandatangani Surat Pernyataan dan Persetujuan pada Langkah 1 terlebih dahulu.',
            ], 422);
        }

        $validated = $request->validate([
            'plataran_sehat_username' => ['nullable', 'string', 'max:150'],
            'plataran_sehat_password' => ['required', 'string', 'min:8', 'max:255'],
        ], [
            'plataran_sehat_password.required' => 'Kata sandi akun Kemenkes / Plataran Sehat wajib diisi.',
            'plataran_sehat_password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        $username = trim((string) ($validated['plataran_sehat_username'] ?: $activeConsent->kemenkes_membership_id ?: $doctor->plataran_sehat_username));
        $this->persistKemenkesCredentials($doctor, $activeConsent, $user->id, $username, $validated['plataran_sehat_password'], $request, false);

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi akses Kemenkes berhasil disimpan secara terenkripsi dan siap digunakan PIC POGI.',
        ]);
    }

    /**
     * Cabut persetujuan pemberian akses Kemenkes secara tertulis.
     */
    public function revokeConsent(Request $request): JsonResponse
    {
        $ctx = $this->resolvePortalContext($request);
        if (!$ctx) {
            return response()->json(['success' => false, 'message' => 'Profil dokter tidak ditemukan.'], 404);
        }

        $doctor = $ctx['doctor'];
        $user = $ctx['user'];
        $activeConsent = $ctx['activeConsent'];
        if (!$activeConsent) {
            return response()->json(['success' => false, 'message' => 'Tidak ada persetujuan aktif untuk dicabut.'], 422);
        }

        $now = Carbon::now();
        DB::transaction(function () use ($doctor, $user, $activeConsent, $now, $request) {
            DB::table('doctor_kemenkes_consents')
                ->where('id', $activeConsent->id)
                ->update([
                    'status' => 'REVOKED',
                    'revoked_at' => $now,
                    'updated_at' => $now,
                ]);

            DB::table('doctors')
                ->where('id', $doctor->id)
                ->update([
                    'plataran_sehat_pass_encrypted' => null,
                    'updated_at' => $now,
                ]);

            DB::table('audit_logs')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'action' => 'REVOKE_KEMENKES_ACCESS_CONSENT',
                'entity_name' => 'doctor_kemenkes_consents',
                'entity_id' => $activeConsent->id,
                'old_values' => json_encode(['status' => 'ACTIVE']),
                'new_values' => json_encode(['status' => 'REVOKED', 'letter_number' => $activeConsent->letter_number]),
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 250),
                'created_at' => $now,
            ]);
        });

        try {
            \App\Domain\Services\NotificationService::notifyAdminsForDoctorEvent(
                (string) $doctor->id,
                'CONSENT',
                'Persetujuan Kemenkes Ditandatangani',
                "Dokter {$doctor->full_name} telah menandatangani surat persetujuan akses Kemenkes ({$letterNumber}) dan menunggu verifikasi.",
                '/doctor-detail?id=' . urlencode((string) $doctor->id),
                "consent:{$consentId}"
            );
        } catch (\Throwable $e) {
            // Non-blocking notification insert
        }

        return response()->json([
            'success' => true,
            'message' => 'Persetujuan akses Kemenkes telah dicabut dan kredensial kata sandi telah dihapus dari sistem.',
        ]);
    }

    /**
     * Buat tautan undangan bertoken sementara (7 hari) bagi Admin untuk dikirim via WhatsApp ke Dokter.
     */
    public function generateInvite(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        $roleVal = $user?->role instanceof SystemRole ? $user->role->value : strtoupper((string) ($user?->role ?? ''));
        if (!\App\Support\Rbac::can(['btn.doctors.consent_invite'], $user)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $doctor = $this->loadDoctorWithRelationsById($id);
        if (!$doctor) {
            return response()->json(['success' => false, 'message' => 'Dokter tidak ditemukan.'], 404);
        }
        if (!app(\App\Domain\Services\AccessScopeService::class)->canAccessDoctor($user, $doctor)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak: Anda hanya dapat membuat tautan untuk dokter dalam cakupan peran Anda.'], 403);
        }

        $now = Carbon::now();
        $expiresAt = $now->copy()->addDays(7);
        $otpExpiresAt = $now->copy()->addHours(24);
        $plainToken = Str::random(48);
        $tokenHash = hash('sha256', $plainToken);
        $plainOtp = $this->generateSecureOtpCode();
        $inviteId = (string) Str::uuid();
        $otpHmac = $this->computeInviteOtpHmac($inviteId, (string) $doctor->id, $tokenHash, $plainOtp);

        DB::transaction(function () use ($doctor, $user, $tokenHash, $otpHmac, $inviteId, $now, $expiresAt, $otpExpiresAt, $request) {
            DB::table('doctor_kemenkes_consent_invites')
                ->where('doctor_id', $doctor->id)
                ->whereNull('used_at')
                ->whereNull('superseded_at')
                ->where('expires_at', '>', $now)
                ->update([
                    'superseded_at' => $now,
                    'otp_hash' => null,
                    'updated_at' => $now,
                ]);

            DB::table('doctor_kemenkes_consent_invites')->insert([
                'id' => $inviteId,
                'doctor_id' => $doctor->id,
                'created_by_user_id' => $user->id,
                'token_hash' => $tokenHash,
                'otp_hash' => $otpHmac,
                'otp_expires_at' => $otpExpiresAt,
                'otp_attempts' => 0,
                'max_otp_attempts' => 5,
                'otp_consumed_at' => null,
                'locked_at' => null,
                'last_failed_at' => null,
                'last_failed_ip' => null,
                'expires_at' => $expiresAt,
                'verified_at' => null,
                'verified_session_hash' => null,
                'verified_ua_hash' => null,
                'verified_ip' => null,
                'verified_expires_at' => null,
                'used_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->recordInviteSecurityAudit(
                'GENERATE_KEMENKES_CONSENT_INVITE',
                $inviteId,
                [
                    'doctor_id' => $doctor->id,
                    'doctor_name' => $doctor->full_name,
                    'expires_at' => $expiresAt->toDateTimeString(),
                    'otp_expires_at' => $otpExpiresAt->toDateTimeString(),
                ],
                $request,
                $user->id
            );
        });

        $inviteUrl = route('consent.invite.show', ['token' => $plainToken]);
        $otpExpLabel = $otpExpiresAt->format('d M Y, H.i') . ' WIB';

        $waGateway = app(\App\Infrastructure\External\WhatsApp\WhatsAppGatewayService::class);
        $waDigits = $waGateway->normalizeDigits($doctor->whatsapp_number ?? '');

        $inviteDispatchedViaGateway = false;
        $otpDispatchedViaGateway = false;

        if ($waDigits !== '') {
            $inviteGatewayMessage = "Yth. {$doctor->full_name}, mohon berkenan membuka tautan khusus berikut (berlaku 7 hari, tanpa perlu login terlebih dahulu) untuk menandatangani Surat Pernyataan Pemberian Akses Kemenkes dan mengaktifkan Portal Mandiri Dokter POGI Anda:\n{$inviteUrl}\n\nKode OTP rahasia 6 digit akan dikirimkan melalui pesan terpisah. Terima kasih.";
            $inviteResult = $waGateway->sendText($waDigits, $inviteGatewayMessage, 8);
            $inviteDispatchedViaGateway = $inviteResult['sent'];

            $otpResult = $waGateway->sendText(
                $waDigits,
                "Kode OTP Rahasia TTD Surat Akses Kemenkes POGI Anda: *{$plainOtp}* (berlaku s/d {$otpExpLabel}, 1x pakai). Jangan berikan kode ini kepada siapa pun.",
                8
            );
            $otpDispatchedViaGateway = $otpResult['sent'];
        }

        $waDispatchedViaGateway = $inviteDispatchedViaGateway && $otpDispatchedViaGateway;

        $waMessage = $otpDispatchedViaGateway
            ? "Yth. {$doctor->full_name}, mohon berkenan membuka tautan khusus berikut (berlaku 7 hari) untuk menandatangani Surat Pernyataan Pemberian Akses Kemenkes POGI:\n{$inviteUrl}\n\nKode OTP 6 digit telah dikirimkan langsung ke nomor WhatsApp Anda secara terpisah. Terima kasih."
            : "Yth. {$doctor->full_name}, mohon berkenan membuka tautan khusus berikut (berlaku 7 hari, tanpa perlu login terlebih dahulu) untuk menandatangani Surat Pernyataan Pemberian Akses Kemenkes dan mengaktifkan Portal Mandiri Dokter POGI Anda:\n{$inviteUrl}\n\nKode OTP Rahasia Anda: *{$plainOtp}*\n(Berlaku s/d {$otpExpLabel}, hanya 1x pakai, maks. 5x salah input. Jangan bagikan kode OTP ini kepada siapa pun.)\nMasukkan 6 digit kode OTP di atas setelah membuka tautan untuk melanjutkan ke formulir TTD. Terima kasih.";

        $waUrl = (!$waDispatchedViaGateway && $waDigits !== '')
            ? ('https://wa.me/' . $waDigits . '?text=' . rawurlencode($waMessage))
            : null;

        return response()->json([
            'success' => true,
            'message' => match (true) {
                $waDigits === '' => 'Tautan & OTP berhasil dibuat, namun nomor WhatsApp dokter belum diisi. Salin tautan & OTP secara manual.',
                $waDispatchedViaGateway => 'Tautan undangan & Kode OTP berhasil dikirim otomatis ke WhatsApp dokter via gateway!',
                default => 'Tautan undangan & Kode OTP khusus dokter berhasil dibuat!',
            },
            'wa_missing' => ($waDigits === ''),
            'invite_url' => $inviteUrl,
            'otp_code' => $otpDispatchedViaGateway ? null : $plainOtp,
            'otp_dispatched_via_gateway' => $otpDispatchedViaGateway,
            'wa_dispatched_via_gateway' => $waDispatchedViaGateway,
            'otp_expires_at' => $otpExpLabel,
            'max_attempts' => 5,
            'expires_at' => $expiresAt->format('d M Y, H.i') . ' WIB',
            'wa_message' => $waMessage,
            'wa_url' => $waUrl,
        ]);
    }

    /**
     * Hasilkan 6 digit OTP acak CSPRNG dan hindari pola lemah/berulang/berurutan.
     */
    private function generateSecureOtpCode(): string
    {
        $weakSequences = [
            '012345', '123456', '234567', '345678', '456789',
            '987654', '876543', '765432', '654321', '543210',
            '121212', '123123', '654654', '112233',
        ];

        do {
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $allSame = count(array_unique(str_split($code))) <= 2;
        } while ($allSame || in_array($code, $weakSequences, true));

        return $code;
    }

    /**
     * Hitung HMAC-SHA256 per undangan dengan kunci khusus (ENCRYPTION_MASTER_KEY / APP_KEY) secara fail-closed.
     */
    private function computeInviteOtpHmac(string $inviteId, string $doctorId, string $tokenHash, string $plainOtp): string
    {
        $secretKey = (string) (config('app.encryption_master_key') ?: config('app.key'));
        if (trim($secretKey) === '') {
            throw new \RuntimeException('Kunci HMAC OTP belum dikonfigurasi.');
        }

        return hash_hmac('sha256', "{$inviteId}|{$doctorId}|{$tokenHash}|{$plainOtp}", $secretKey);
    }

    private function recordInviteSecurityAudit(
        string $action,
        string $inviteId,
        array $details,
        Request $request,
        ?string $actorUserId = null
    ): void {
        DB::table('audit_logs')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $actorUserId,
            'action' => $action,
            'entity_name' => 'doctor_kemenkes_consent_invites',
            'entity_id' => $inviteId,
            'old_values' => null,
            'new_values' => json_encode($details),
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 250),
            'created_at' => Carbon::now(),
        ]);
    }

    private function resolveInviteRow(string $token): ?object
    {
        $clean = trim($token);
        if ($clean === '') {
            return null;
        }

        return DB::table('doctor_kemenkes_consent_invites')
            ->where('token_hash', hash('sha256', $clean))
            ->first();
    }

    /**
     * Evaluasi berlapis status keamanan tautan & OTP sebelum memproses permintaan.
     */
    private function resolveInviteSecurityState(?object $invite): array
    {
        if (!$invite) {
            return [
                'valid' => false,
                'reason' => 'invalid',
                'http_status' => 410,
                'title' => 'Tautan Tidak Valid atau Sudah Berakhir',
                'message' => 'Tautan undangan tidak ditemukan atau tidak valid. Silakan minta Admin POGI mengirim tautan baru.',
            ];
        }

        if (!empty($invite->used_at)) {
            return [
                'valid' => false,
                'reason' => 'used',
                'http_status' => 410,
                'title' => 'Tautan Tidak Valid atau Sudah Berakhir',
                'message' => 'Tautan persetujuan ini sudah selesai digunakan untuk menandatangani surat dan aktivasi Portal Dokter.',
            ];
        }

        if (!empty($invite->superseded_at)) {
            return [
                'valid' => false,
                'reason' => 'superseded',
                'http_status' => 410,
                'title' => 'Tautan Sudah Digantikan Tautan Baru',
                'message' => 'Admin POGI telah mengirimkan tautan undangan & Kode OTP yang lebih baru. Silakan buka pesan WhatsApp terbaru untuk menggunakan tautan aktif.',
            ];
        }

        if (!empty($invite->locked_at)) {
            return [
                'valid' => false,
                'reason' => 'locked',
                'http_status' => 423,
                'title' => 'Tautan & OTP Dikunci Demi Keamanan',
                'message' => 'Akses tautan ini telah dikunci otomatis karena melewati batas maksimal kesalahan Kode OTP (5 kali). Silakan hubungi Admin POGI untuk meminta tautan & Kode OTP baru.',
            ];
        }

        $now = Carbon::now();
        if (!empty($invite->expires_at) && $now->gt(Carbon::parse($invite->expires_at))) {
            return [
                'valid' => false,
                'reason' => 'expired_link',
                'http_status' => 410,
                'title' => 'Tautan Tidak Valid atau Sudah Berakhir',
                'message' => 'Masa berlaku tautan undangan (7 hari) telah berakhir. Silakan minta Admin POGI mengirim tautan baru.',
            ];
        }

        if (empty($invite->verified_at) && !empty($invite->otp_expires_at) && $now->gt(Carbon::parse($invite->otp_expires_at))) {
            return [
                'valid' => false,
                'reason' => 'expired_otp',
                'http_status' => 410,
                'title' => 'Kode OTP Sudah Kedaluwarsa',
                'message' => 'Masa berlaku Kode OTP (24 jam) telah habis sebelum diverifikasi. Silakan minta Admin POGI mengirim tautan & Kode OTP baru.',
            ];
        }

        return [
            'valid' => true,
            'reason' => 'valid',
            'http_status' => 200,
            'title' => '',
            'message' => '',
        ];
    }

    /**
     * Verifikasi ikatan sesi & perangkat (session nonce + User-Agent + TTL 2 jam) setelah OTP berhasil dipakai.
     */
    private function hasValidInviteSession(Request $request, object $invite): bool
    {
        if (empty($invite->verified_at) || !empty($invite->locked_at) || !empty($invite->used_at)) {
            return false;
        }
        if (!empty($invite->verified_expires_at) && Carbon::now()->gt(Carbon::parse($invite->verified_expires_at))) {
            return false;
        }

        $nonce = (string) $request->session()->get('verified_consent_invite_nonce_' . $invite->id, '');
        if ($nonce === '' || empty($invite->verified_session_hash)) {
            return false;
        }
        if (!hash_equals((string) $invite->verified_session_hash, hash('sha256', $nonce))) {
            return false;
        }

        $uaHash = hash('sha256', substr((string) $request->userAgent(), 0, 250));
        if (empty($invite->verified_ua_hash) || !hash_equals((string) $invite->verified_ua_hash, $uaHash)) {
            return false;
        }

        return true;
    }

    /**
     * Halaman publik bertoken untuk Dokter (Verifikasi Berlapis Kode OTP WA -> TTD -> Input Password -> Auto-Login Portal).
     */
    public function showInvite(Request $request, string $token): View
    {
        $invite = $this->resolveInviteRow($token);
        $sec = $this->resolveInviteSecurityState($invite);
        if (!$sec['valid']) {
            return view('doctor-portal.consent-invite', [
                'inviteInvalid' => true,
                'inviteErrorReason' => $sec['reason'],
                'inviteErrorTitle' => $sec['title'],
                'inviteErrorMessage' => $sec['message'],
                'token' => $token,
            ]);
        }

        $doctor = $this->loadDoctorWithRelationsById($invite->doctor_id);
        if (!$doctor) {
            return view('doctor-portal.consent-invite', [
                'inviteInvalid' => true,
                'inviteErrorReason' => 'invalid',
                'inviteErrorTitle' => 'Profil Dokter Tidak Ditemukan',
                'inviteErrorMessage' => 'Data dokter terkait tautan ini tidak ditemukan.',
                'token' => $token,
            ]);
        }

        $isVerified = false;
        if (!empty($invite->verified_at)) {
            if ($this->hasValidInviteSession($request, $invite)) {
                $isVerified = true;
            } else {
                $this->recordInviteSecurityAudit(
                    'CONSENT_INVITE_SESSION_HIJACK_BLOCKED',
                    $invite->id,
                    ['doctor_id' => $doctor->id, 'stage' => 'show_invite'],
                    $request
                );
                return view('doctor-portal.consent-invite', [
                    'inviteInvalid' => true,
                    'inviteErrorReason' => 'session_mismatch',
                    'inviteErrorTitle' => 'Kode OTP Sudah Terpakai di Perangkat/Sesi Lain',
                    'inviteErrorMessage' => 'Demi keamanan, Kode OTP bersifat sekali pakai dan terikat pada browser/sesi yang pertama kali memverifikasinya. Jika sesi berakhir atau ingin membuka dari perangkat lain, minta Admin POGI mengirim tautan & OTP baru.',
                    'token' => $token,
                ]);
            }
        }

        $period = DB::table('doctor_skp_periods')
            ->where('doctor_id', $doctor->id)
            ->where('is_active', true)
            ->first()
            ?? DB::table('doctor_skp_periods')->where('doctor_id', $doctor->id)->first();

        $activeConsent = DB::table('doctor_kemenkes_consents')
            ->where('doctor_id', $doctor->id)
            ->where('status', 'ACTIVE')
            ->whereDate('valid_until', '>=', Carbon::today()->toDateString())
            ->orderByDesc('signed_at')
            ->first();

        $maxAttempts = (int) ($invite->max_otp_attempts ?? 5);
        $usedAttempts = (int) ($invite->otp_attempts ?? 0);

        return view('doctor-portal.consent-invite', [
            'inviteInvalid' => false,
            'invite' => $invite,
            'token' => $token,
            'isVerified' => $isVerified,
            'otpRemainingAttempts' => max(0, $maxAttempts - $usedAttempts),
            'otpMaxAttempts' => $maxAttempts,
            'otpExpiresAtLabel' => !empty($invite->otp_expires_at) ? Carbon::parse($invite->otp_expires_at)->format('d M Y, H.i') . ' WIB' : null,
            'verifiedExpiresAtLabel' => !empty($invite->verified_expires_at) ? Carbon::parse($invite->verified_expires_at)->format('d M Y, H.i') . ' WIB' : null,
            'verifiedIp' => $invite->verified_ip ?? null,
            'doctor' => $doctor,
            'period' => $period,
            'recipientInfo' => $this->buildRecipientInfo($doctor),
            'activeConsent' => $activeConsent,
        ]);
    }

    /**
     * Verifikasi berlapis Kode OTP 6 digit: HMAC-SHA256, batas 5x gagal lintas IP + lock otomatis,
     * proteksi race condition (lockForUpdate), single-use OTP burn, & pengikatan sesi/perangkat.
     */
    public function verifyInvite(Request $request, string $token): JsonResponse
    {
        $invite = $this->resolveInviteRow($token);
        $sec = $this->resolveInviteSecurityState($invite);
        if (!$sec['valid']) {
            return response()->json([
                'success' => false,
                'reason' => $sec['reason'],
                'message' => $sec['message'],
            ], $sec['http_status']);
        }

        // Lapis 1: Jika sudah diverifikasi sebelumnya, hanya izinkan sesi yang sama (anti-replay OTP)
        if (!empty($invite->verified_at)) {
            if ($this->hasValidInviteSession($request, $invite)) {
                return response()->json(['success' => true, 'message' => 'Sesi verifikasi OTP Anda masih aktif.']);
            }
            $this->recordInviteSecurityAudit(
                'CONSENT_INVITE_SESSION_HIJACK_BLOCKED',
                $invite->id,
                ['doctor_id' => $invite->doctor_id, 'stage' => 'verify_invite'],
                $request
            );
            return response()->json([
                'success' => false,
                'reason' => 'session_mismatch',
                'message' => 'Kode OTP sudah digunakan dan terikat pada perangkat/sesi lain. Silakan minta Admin POGI mengirim tautan & Kode OTP baru.',
            ], 403);
        }

        // Lapis 2: Rate limiter berbasis IP + invite untuk menahan serangan burst
        $throttleKey = 'consent_invite_verify|' . $invite->id . '|' . $request->ip();
        $tooMany = false;
        $retrySeconds = 60;
        try {
            $tooMany = RateLimiter::tooManyAttempts($throttleKey, 8);
            if ($tooMany) {
                $retrySeconds = RateLimiter::availableIn($throttleKey);
            }
        } catch (\Throwable) {
            $tooMany = false;
        }
        if ($tooMany) {
            return response()->json([
                'success' => false,
                'message' => "Terlalu banyak permintaan dari alamat IP ini. Coba lagi dalam {$retrySeconds} detik.",
            ], 429);
        }

        // Lapis 3: Validasi format ketat tepat 6 digit angka
        $rawOtp = trim((string) ($request->input('otp_code') ?? $request->input('verification_input') ?? ''));
        if (!preg_match('/^\d{6}$/', $rawOtp)) {
            return response()->json([
                'success' => false,
                'message' => 'Kode OTP wajib berupa tepat 6 digit angka dari pesan WhatsApp.',
            ], 422);
        }

        $doctor = $this->loadDoctorWithRelationsById($invite->doctor_id);
        if (!$doctor) {
            return response()->json(['success' => false, 'message' => 'Profil dokter tidak ditemukan.'], 404);
        }

        $now = Carbon::now();
        $uaHash = hash('sha256', substr((string) $request->userAgent(), 0, 250));
        $nonce = Str::random(40);
        $nonceHash = hash('sha256', $nonce);
        $verifiedExpiresAt = $now->copy()->addHours(2);

        // Lapis 4-7: Evaluasi & update atomik dengan row lock (cegah race condition & hitung percobaan gagal lintas IP)
        $outcome = DB::transaction(function () use ($invite, $doctor, $rawOtp, $now, $uaHash, $nonceHash, $verifiedExpiresAt, $request) {
            $lockedInvite = DB::table('doctor_kemenkes_consent_invites')
                ->where('id', $invite->id)
                ->lockForUpdate()
                ->first();

            $innerSec = $this->resolveInviteSecurityState($lockedInvite);
            if (!$innerSec['valid']) {
                return [
                    'ok' => false,
                    'status' => $innerSec['http_status'],
                    'reason' => $innerSec['reason'],
                    'message' => $innerSec['message'],
                ];
            }

            if (!empty($lockedInvite->verified_at) || !empty($lockedInvite->otp_consumed_at)) {
                $this->recordInviteSecurityAudit(
                    'CONSENT_INVITE_SESSION_HIJACK_BLOCKED',
                    $lockedInvite->id,
                    ['doctor_id' => $doctor->id, 'stage' => 'verify_race_or_replay'],
                    $request
                );
                return [
                    'ok' => false,
                    'status' => 403,
                    'reason' => 'otp_already_consumed',
                    'message' => 'Kode OTP sudah digunakan sebelumnya. Minta Admin POGI mengirim tautan & Kode OTP baru.',
                ];
            }

            $expectedHmac = $this->computeInviteOtpHmac(
                (string) $lockedInvite->id,
                (string) $lockedInvite->doctor_id,
                (string) $lockedInvite->token_hash,
                $rawOtp
            );
            $matched = !empty($lockedInvite->otp_hash) && hash_equals((string) $lockedInvite->otp_hash, $expectedHmac);

            if (!$matched) {
                $maxAttempts = max(1, (int) ($lockedInvite->max_otp_attempts ?? 5));
                $newAttempts = ((int) ($lockedInvite->otp_attempts ?? 0)) + 1;
                $remaining = max(0, $maxAttempts - $newAttempts);
                $shouldLock = $newAttempts >= $maxAttempts;

                DB::table('doctor_kemenkes_consent_invites')
                    ->where('id', $lockedInvite->id)
                    ->update([
                        'otp_attempts' => $newAttempts,
                        'last_failed_at' => $now,
                        'last_failed_ip' => $request->ip(),
                        'locked_at' => $shouldLock ? $now : null,
                        'otp_hash' => $shouldLock ? null : $lockedInvite->otp_hash,
                        'updated_at' => $now,
                    ]);

                $this->recordInviteSecurityAudit(
                    $shouldLock ? 'CONSENT_INVITE_OTP_LOCKED' : 'CONSENT_INVITE_OTP_FAILED',
                    $lockedInvite->id,
                    [
                        'doctor_id' => $doctor->id,
                        'attempts' => $newAttempts,
                        'max_attempts' => $maxAttempts,
                        'locked' => $shouldLock,
                    ],
                    $request
                );

                if ($shouldLock) {
                    return [
                        'ok' => false,
                        'status' => 423,
                        'reason' => 'locked',
                        'remaining_attempts' => 0,
                        'message' => 'Batas maksimal 5 kali kesalahan Kode OTP terlampaui. Tautan & OTP dikunci otomatis demi keamanan. Hubungi Admin POGI untuk tautan baru.',
                    ];
                }

                return [
                    'ok' => false,
                    'status' => 422,
                    'reason' => 'invalid_otp',
                    'remaining_attempts' => $remaining,
                    'message' => "Kode OTP tidak sesuai. Sisa percobaan: {$remaining} kali sebelum tautan dikunci otomatis.",
                ];
            }

            // OTP valid: hanguskan OTP (single-use burn) dan ikat ke sesi + browser saat ini
            DB::table('doctor_kemenkes_consent_invites')
                ->where('id', $lockedInvite->id)
                ->update([
                    'verified_at' => $now,
                    'otp_consumed_at' => $now,
                    'otp_hash' => null,
                    'verified_session_hash' => $nonceHash,
                    'verified_ua_hash' => $uaHash,
                    'verified_ip' => $request->ip(),
                    'verified_expires_at' => $verifiedExpiresAt,
                    'updated_at' => $now,
                ]);

            $this->recordInviteSecurityAudit(
                'CONSENT_INVITE_OTP_VERIFIED',
                $lockedInvite->id,
                [
                    'doctor_id' => $doctor->id,
                    'verified_expires_at' => $verifiedExpiresAt->toDateTimeString(),
                ],
                $request
            );

            return ['ok' => true];
        });

        if (empty($outcome['ok'])) {
            try {
                RateLimiter::hit($throttleKey, 60);
            } catch (\Throwable) {
                // Non-fatal bila cache backend tidak tersedia
            }
            return response()->json([
                'success' => false,
                'reason' => $outcome['reason'] ?? 'error',
                'remaining_attempts' => $outcome['remaining_attempts'] ?? null,
                'message' => $outcome['message'] ?? 'Verifikasi Kode OTP gagal.',
            ], $outcome['status'] ?? 422);
        }

        try {
            RateLimiter::clear($throttleKey);
        } catch (\Throwable) {
            // Non-fatal
        }
        $request->session()->regenerate();
        $request->session()->put('verified_consent_invite_nonce_' . $invite->id, $nonce);

        return response()->json([
            'success' => true,
            'message' => 'Verifikasi Kode OTP berhasil. Sesi aman aktif selama 2 jam.',
        ]);
    }

    /**
     * Langkah 1 dari tautan undangan WA: Simpan formulir & tanda tangan Surat Pernyataan.
     */
    public function signInviteConsent(Request $request, string $token): JsonResponse
    {
        $invite = $this->resolveInviteRow($token);
        $sec = $this->resolveInviteSecurityState($invite);
        if (!$sec['valid']) {
            return response()->json(['success' => false, 'message' => $sec['message']], $sec['http_status']);
        }
        if (!$this->hasValidInviteSession($request, $invite)) {
            $this->recordInviteSecurityAudit(
                'CONSENT_INVITE_SESSION_HIJACK_BLOCKED',
                $invite->id,
                ['doctor_id' => $invite->doctor_id, 'stage' => 'sign_consent'],
                $request
            );
            return response()->json(['success' => false, 'message' => 'Harap verifikasi Kode OTP pada sesi/perangkat ini terlebih dahulu.'], 403);
        }

        $doctor = $this->loadDoctorWithRelationsById($invite->doctor_id);
        if (!$doctor) {
            return response()->json(['success' => false, 'message' => 'Profil dokter tidak ditemukan.'], 404);
        }

        $validated = $this->validateConsentSignInput($request);
        $result = $this->persistSignedConsent($doctor, $doctor->user_id ?: null, $validated, $this->buildRecipientInfo($doctor));
        if (!empty($result['error'])) {
            return response()->json(['success' => false, 'message' => $result['error']], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Surat Pernyataan dan Persetujuan berhasil ditandatangani. Silakan lanjutkan mengisi kata sandi Kemenkes Anda.',
            'next_step' => 2,
            'consent' => $result['consent'],
        ]);
    }

    /**
     * Langkah 2 dari tautan undangan WA: Simpan password terenkripsi, tandai invite terpakai, aktifkan & auto-login Portal Dokter.
     */
    public function completeInviteCredentials(Request $request, string $token): JsonResponse
    {
        $invite = $this->resolveInviteRow($token);
        $sec = $this->resolveInviteSecurityState($invite);
        if (!$sec['valid']) {
            return response()->json(['success' => false, 'message' => $sec['message']], $sec['http_status']);
        }
        if (!$this->hasValidInviteSession($request, $invite)) {
            $this->recordInviteSecurityAudit(
                'CONSENT_INVITE_SESSION_HIJACK_BLOCKED',
                $invite->id,
                ['doctor_id' => $invite->doctor_id, 'stage' => 'complete_credentials'],
                $request
            );
            return response()->json(['success' => false, 'message' => 'Harap verifikasi Kode OTP pada sesi/perangkat ini terlebih dahulu.'], 403);
        }

        $doctor = $this->loadDoctorWithRelationsById($invite->doctor_id);
        if (!$doctor) {
            return response()->json(['success' => false, 'message' => 'Profil dokter tidak ditemukan.'], 404);
        }

        $activeConsent = DB::table('doctor_kemenkes_consents')
            ->where('doctor_id', $doctor->id)
            ->where('status', 'ACTIVE')
            ->whereDate('valid_until', '>=', Carbon::today()->toDateString())
            ->orderByDesc('signed_at')
            ->first();

        if (!$activeConsent) {
            return response()->json([
                'success' => false,
                'message' => 'Harap isi dan tandatangani Surat Pernyataan pada Langkah 1 terlebih dahulu.',
            ], 422);
        }

        $validated = $request->validate([
            'plataran_sehat_username' => ['nullable', 'string', 'max:150'],
            'plataran_sehat_password' => ['required', 'string', 'min:8', 'max:255'],
        ], [
            'plataran_sehat_password.required' => 'Kata sandi akun Kemenkes / Plataran Sehat wajib diisi.',
            'plataran_sehat_password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        $username = trim((string) ($validated['plataran_sehat_username'] ?: $activeConsent->kemenkes_membership_id ?: $doctor->plataran_sehat_username));
        $now = Carbon::now();

        $portalUser = DB::transaction(function () use ($invite, $doctor, $activeConsent, $username, $validated, $request, $now) {
            $lockedInvite = DB::table('doctor_kemenkes_consent_invites')
                ->where('id', $invite->id)
                ->lockForUpdate()
                ->first();
            if (!$lockedInvite || !empty($lockedInvite->used_at)) {
                abort(410, 'Tautan undangan ini sudah pernah digunakan.');
            }

            $userResult = $this->persistKemenkesCredentials($doctor, $activeConsent, $doctor->user_id ?: null, $username, $validated['plataran_sehat_password'], $request, true);

            DB::table('doctor_kemenkes_consent_invites')
                ->where('id', $invite->id)
                ->update([
                    'used_at' => $now,
                    'updated_at' => $now,
                ]);

            return $userResult;
        });
        $request->session()->forget('verified_consent_invite_nonce_' . $invite->id);

        $portalStatus = strtoupper((string) ($portalUser?->account_status ?? ($portalUser?->is_active ? 'ACTIVE' : 'INACTIVE')));
        $isNonDoctorSession = Auth::check() && !(Auth::user()?->isDoctor() ?? false);
        if ($portalUser && $portalUser->isDoctor() && $portalUser->is_active && $portalStatus === 'ACTIVE' && !$isNonDoctorSession) {
            Auth::login($portalUser, true);
            $request->session()->regenerate();
            $request->session()->put('auth_password_version', (int) ($portalUser->password_changed_at?->timestamp ?? 0));
        }

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi terenkripsi tersimpan & akun Portal Mandiri Dokter Anda telah aktif!',
            'redirect_url' => route('doctor.portal.overview'),
        ]);
    }
}
