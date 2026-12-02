<?php

namespace App\Http\Controllers;

use App\Models\SkpRegulationSetting;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DoctorPortalController extends Controller
{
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
                'pic.phone_number as assigned_pic_phone'
            )
            ->whereNull('d.deleted_at');

        if ($user->isDoctor()) {
            $doctorQuery->where(function ($q) use ($user) {
                $q->where('d.user_id', $user->id);
                if (!empty($user->email)) {
                    $q->orWhereRaw('LOWER(d.email) = ?', [strtolower(trim((string) $user->email))]);
                }
            });
        } elseif ($request->filled('doctor_id')) {
            $doctorQuery->where('d.id', $request->query('doctor_id'));
        }

        $doctor = $doctorQuery->orderByDesc('d.updated_at')->first();
        if (!$doctor) {
            return null;
        }

        $period = DB::table('doctor_skp_periods')
            ->where('doctor_id', $doctor->id)
            ->where('is_active', true)
            ->first()
            ?? DB::table('doctor_skp_periods')
                ->where('doctor_id', $doctor->id)
                ->first();

        $reg = SkpRegulationSetting::getActiveSettings();
        $targetTotal = (float) ($reg->target_total_credits ?: 160.0);
        $minPemb = (float) ($reg->target_pembelajaran_credits ?: ($targetTotal * 0.20));
        $maxPemb = $targetTotal * 0.40;
        $minPel = (float) ($reg->target_pelayanan_credits ?: ($targetTotal * 0.60));
        $maxPel = $targetTotal * 0.80;
        $minPeng = (float) ($reg->target_pengabdian_credits ?: ($targetTotal * 0.02));
        $maxPeng = $targetTotal * 0.10;

        $pel = (float) ($period->achieved_pelayanan_credits ?? 0);
        $pemb = (float) ($period->achieved_pembelajaran_credits ?? 0);
        $peng = (float) ($period->achieved_pengabdian_credits ?? 0);
        $countedTotal = min($pel, $maxPel) + min($pemb, $maxPemb) + min($peng, $maxPeng);

        $pendingCredits = (float) DB::table('skp_entries')
            ->where('doctor_id', $doctor->id)
            ->whereIn('status', ['SUBMITTED', 'PENDING'])
            ->sum('credit_amount');

        $entries = DB::table('skp_entries as se')
            ->leftJoin('users as v', 'se.verified_by_user_id', '=', 'v.id')
            ->where('se.doctor_id', $doctor->id)
            ->select('se.*', 'v.full_name as verifier_name')
            ->orderByDesc('se.activity_date')
            ->orderByDesc('se.created_at')
            ->get();

        $documents = DB::table('doctor_documents as dd')
            ->leftJoin('skp_entries as se', 'dd.skp_entry_id', '=', 'se.id')
            ->leftJoin('users as v', 'dd.verified_by_user_id', '=', 'v.id')
            ->where('dd.doctor_id', $doctor->id)
            ->whereNull('dd.deleted_at')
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

        $start = $period && $period->start_date ? Carbon::parse($period->start_date) : Carbon::now()->startOfYear();
        $end = $period && $period->end_date ? Carbon::parse($period->end_date) : $start->copy()->addYears(5)->subDay();
        $now = Carbon::now();
        $totalDays = max(1, $start->diffInDays($end));
        $elapsedDays = max(0, min($totalDays, $start->diffInDays($now, false) < 0 ? 0 : $start->diffInDays($now)));
        $currentYear = min(5, max(1, (int) ceil(($elapsedDays + 1) / 365.25)));
        $yearlyTarget = round($targetTotal / 5, 1);

        $years = [];
        for ($y = 1; $y <= 5; $y++) {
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

        return [
            'user' => $user,
            'doctor' => $doctor,
            'period' => $period,
            'reg' => $reg,
            'entries' => $entries,
            'documents' => $documents,
            'latestSip' => $latestSip,
            'picWaDigits' => $picWaDigits,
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
                    $q->whereRaw("CONCAT(DATE(e.registration_end_date), ' ', COALESCE(e.event_time, '00:00:00')) > ?", [$nowDateTime]);
                } else {
                    $q->whereDate('e.registration_end_date', '>=', $today);
                }
            }, function ($q) use ($hasEventTime, $nowDateTime, $today) {
                $q->where(function ($sub) use ($hasEventTime, $nowDateTime, $today) {
                    $sub->whereNull('e.event_date');
                    if ($hasEventTime) {
                        $sub->orWhereRaw("CONCAT(DATE(e.event_date), ' ', COALESCE(e.event_time, '00:00:00')) > ?", [$nowDateTime]);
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
}
