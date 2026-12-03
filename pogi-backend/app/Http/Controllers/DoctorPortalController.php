<?php

namespace App\Http\Controllers;

use App\Models\SkpRegulationSetting;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DoctorPortalController extends Controller
{
    /**
     * Pastikan kolom biodata dokter & tabel persetujuan Kemenkes tersedia di runtime serverless.
     */
    private function ensureConsentSchema(): void
    {
        if (Schema::hasTable('doctors')) {
            if (!Schema::hasColumn('doctors', 'birth_place') || !Schema::hasColumn('doctors', 'birth_date') || !Schema::hasColumn('doctors', 'address')) {
                Schema::table('doctors', function ($table) {
                    if (!Schema::hasColumn('doctors', 'birth_place')) {
                        $table->string('birth_place', 120)->nullable()->after('specialization_title');
                    }
                    if (!Schema::hasColumn('doctors', 'birth_date')) {
                        $table->date('birth_date')->nullable()->after('birth_place');
                    }
                    if (!Schema::hasColumn('doctors', 'address')) {
                        $table->text('address')->nullable()->after('whatsapp_number');
                    }
                });
            }
        }

        if (!Schema::hasTable('doctor_kemenkes_consents')) {
            Schema::create('doctor_kemenkes_consents', function ($table) {
                $table->char('id', 36)->primary();
                $table->char('doctor_id', 36)->index();
                $table->char('recipient_user_id', 36)->nullable()->index();
                $table->string('letter_number', 80)->index();
                $table->string('doctor_name', 180);
                $table->string('specialization', 180);
                $table->string('str_number', 120)->nullable();
                $table->string('kemenkes_membership_id', 150);
                $table->string('birth_place', 120)->nullable();
                $table->date('birth_date')->nullable();
                $table->text('address')->nullable();
                $table->string('phone_email', 180)->nullable();
                $table->string('recipient_name', 180);
                $table->string('recipient_title', 180);
                $table->string('recipient_contact', 180)->nullable();
                $table->text('purpose');
                $table->longText('signature_data_url');
                $table->string('signed_location', 120)->nullable();
                $table->timestamp('signed_at');
                $table->date('valid_from');
                $table->date('valid_until');
                $table->string('status', 30)->default('ACTIVE')->index();
                $table->timestamp('revoked_at')->nullable();
                $table->timestamps();
            });
        }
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

        $activeConsent = null;
        $latestConsent = null;
        if (Schema::hasTable('doctor_kemenkes_consents')) {
            $latestConsent = DB::table('doctor_kemenkes_consents')
                ->where('doctor_id', $doctor->id)
                ->orderByDesc('signed_at')
                ->first();

            $activeConsent = DB::table('doctor_kemenkes_consents')
                ->where('doctor_id', $doctor->id)
                ->where('status', 'ACTIVE')
                ->whereDate('valid_until', '>=', Carbon::today()->toDateString())
                ->orderByDesc('signed_at')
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
            'documents' => $documents,
            'latestSip' => $latestSip,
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

    /**
     * Halaman 4 B2C Dokter: Surat Pernyataan & Pemberian Akses Kemenkes (/portal/consent)
     */
    public function consent(Request $request): View|RedirectResponse
    {
        $this->ensureConsentSchema();
        $ctx = $this->resolvePortalContext($request);
        if (!$ctx) {
            return redirect()->route('profile')->with('error', 'Profil dokter tidak ditemukan.');
        }

        return view('doctor-portal.consent', $ctx);
    }

    /**
     * Langkah 1: Simpan formulir & tanda tangan Surat Pernyataan Pemberian Akses Kemenkes.
     */
    public function signConsent(Request $request): JsonResponse
    {
        $this->ensureConsentSchema();
        $ctx = $this->resolvePortalContext($request);
        if (!$ctx) {
            return response()->json(['success' => false, 'message' => 'Profil dokter tidak ditemukan.'], 404);
        }

        $doctor = $ctx['doctor'];
        $user = $ctx['user'];

        $validated = $request->validate([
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

        $sigUrl = trim((string) $validated['signature_data_url']);
        if (!preg_match('/^data:image\/png;base64,([A-Za-z0-9+\/=]+)$/', $sigUrl, $matches)) {
            return response()->json(['success' => false, 'message' => 'Format tanda tangan harus berupa gambar PNG yang sah.'], 422);
        }
        $decodedSig = base64_decode($matches[1], true);
        if ($decodedSig === false || strlen($decodedSig) < 100 || strlen($decodedSig) > 512000) {
            return response()->json(['success' => false, 'message' => 'Tanda tangan tidak valid atau melebihi batas ukuran.'], 422);
        }

        $now = Carbon::now();
        $romanMonths = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        $romanMonth = $romanMonths[max(0, min(11, $now->month - 1))];
        $seqCount = DB::table('doctor_kemenkes_consents')
            ->whereYear('created_at', $now->year)
            ->count() + 1;
        $letterNumber = sprintf('%03d/POGI-AKSES/%s/%d', $seqCount, $romanMonth, $now->year);

        $phoneEmail = implode(' / ', array_values(array_filter([
            $doctor->whatsapp_number ?: null,
            $doctor->email ?: null,
        ])));
        $addressCombined = trim((string) $validated['address'])
            . (!empty($doctor->institution_name) ? ' — ' . $doctor->institution_name : '');

        $recipient = $ctx['recipientInfo'];
        $consentId = (string) Str::uuid();
        $signedLocation = trim((string) ($validated['signed_location'] ?? ($doctor->institution_city ?: $doctor->province_name ?: 'Jakarta')));

        DB::transaction(function () use (
            $doctor,
            $user,
            $validated,
            $sigUrl,
            $now,
            $letterNumber,
            $phoneEmail,
            $addressCombined,
            $recipient,
            $consentId,
            $signedLocation
        ) {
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
                'revoked_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('audit_logs')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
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

        $savedConsent = DB::table('doctor_kemenkes_consents')->where('id', $consentId)->first();

        return response()->json([
            'success' => true,
            'message' => 'Surat Pernyataan dan Persetujuan berhasil ditandatangani. Silakan lanjutkan mengisi kata sandi akses Kemenkes.',
            'next_step' => 2,
            'consent' => $savedConsent,
        ]);
    }

    /**
     * Langkah 2: Simpan kredensial kata sandi Kemenkes/Plataran Sehat secara terenkripsi setelah formulir ditandatangani.
     */
    public function saveKemenkesCredentials(Request $request): JsonResponse
    {
        $this->ensureConsentSchema();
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
            'plataran_sehat_password' => ['required', 'string', 'min:4', 'max:255'],
        ], [
            'plataran_sehat_password.required' => 'Kata sandi akun Kemenkes / Plataran Sehat wajib diisi.',
            'plataran_sehat_password.min' => 'Kata sandi minimal 4 karakter.',
        ]);

        $now = Carbon::now();
        $username = trim((string) ($validated['plataran_sehat_username'] ?: $activeConsent->kemenkes_membership_id ?: $doctor->plataran_sehat_username));
        $encryptedPass = Crypt::encryptString(trim((string) $validated['plataran_sehat_password']));

        DB::table('doctors')
            ->where('id', $doctor->id)
            ->update([
                'plataran_sehat_username' => $username,
                'plataran_sehat_pass_encrypted' => $encryptedPass,
                'updated_at' => $now,
            ]);

        DB::table('audit_logs')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'action' => 'UPDATE_KEMENKES_ACCESS_CREDENTIALS',
            'entity_name' => 'doctors',
            'entity_id' => $doctor->id,
            'old_values' => null,
            'new_values' => json_encode([
                'consent_id' => $activeConsent->id,
                'plataran_sehat_username' => $username,
                'password_updated' => true,
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 250),
            'created_at' => $now,
        ]);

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
        $this->ensureConsentSchema();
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

        return response()->json([
            'success' => true,
            'message' => 'Persetujuan akses Kemenkes telah dicabut dan kredensial kata sandi telah dihapus dari sistem.',
        ]);
    }
}
