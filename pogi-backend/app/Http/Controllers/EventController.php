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
use Illuminate\View\View;

class EventController extends Controller
{
    /**
     * Resolve profil dokter aktif milik user yang sedang login.
     */
    private function resolveAuthenticatedDoctor($user): ?object
    {
        if (!$user) {
            return null;
        }

        $q = DB::table('doctors')->whereNull('deleted_at');
        if ($user->isDoctor()) {
            $q->where(function ($sub) use ($user) {
                $sub->where('user_id', $user->id);
                if (!empty($user->email)) {
                    $sub->orWhere(function ($emailSub) use ($user) {
                        $emailSub->whereNull('user_id')
                            ->whereRaw('LOWER(email) = ?', [strtolower(trim((string) $user->email))]);
                    });
                }
            });
            return $q->first();
        }

        // Non-dokter tidak boleh fallback ke dokter acak saat mendaftar event
        return null;
    }

    /**
     * Tampilkan agenda acara ilmiah & kategori SKP secara live dari basis data MySQL.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $scopeService = app(\App\Domain\Services\AccessScopeService::class);
        $userScope = $scopeService->resolveScope($user);
        $isDoctor = ($user?->isDoctor() ?? false) || $userScope === \App\Domain\Services\AccessScopeService::SCOPE_SELF;
        $branchId = $userScope === \App\Domain\Services\AccessScopeService::SCOPE_BRANCH ? ($user?->branch_id ?: '__unassigned_branch__') : null;
        $picUserId = $userScope === \App\Domain\Services\AccessScopeService::SCOPE_PIC ? $user?->id : null;

        $authDoctor = $isDoctor ? $this->resolveAuthenticatedDoctor($user) : null;
        $registeredMap = $authDoctor
            ? DB::table('skp_entries')
                ->where('doctor_id', $authDoctor->id)
                ->whereNotNull('event_id')
                ->pluck('status', 'event_id')
                ->all()
            : [];

        $eventsQuery = DB::table('skp_events')
            ->leftJoin('event_categories', 'skp_events.category_id', '=', 'event_categories.id')
            ->select(
                'skp_events.*',
                'event_categories.name as category_name',
                'event_categories.domain as category_domain'
            );

        if ($isDoctor) {
            $eventsQuery->where('skp_events.is_active', true);
            $now = Carbon::now();
            $today = $now->toDateString();
            $nowTime = $now->format('H:i:s');

            $eventsQuery->whereNotNull('skp_events.registration_start_date')
                ->whereDate('skp_events.registration_start_date', '<=', $today)
                ->whereNotNull('skp_events.registration_end_date')
                ->where(function ($q) use ($today, $nowTime) {
                    $q->whereDate('skp_events.registration_end_date', '>', $today)
                        ->orWhere(function ($eq) use ($today, $nowTime) {
                            $eq->whereDate('skp_events.registration_end_date', '=', $today)
                                ->whereRaw("COALESCE(skp_events.event_time, '23:59:59') >= ?", [$nowTime]);
                        });
                })
                ->orderBy('skp_events.event_date', 'asc');
        } else {
            $eventsQuery->orderBy('skp_events.event_date', 'desc');
        }

        $ssrEventCap = max(50, (int) config('app.ssr_doctor_limit', 500));
        $rawEvents = $eventsQuery->limit($ssrEventCap)->get();
        $loadedEventIds = $rawEvents->pluck('id')->all();

        $participantRows = empty($loadedEventIds)
            ? collect()
            : DB::table('skp_entries')
                ->join('doctors', 'skp_entries.doctor_id', '=', 'doctors.id')
                ->leftJoin('provinces', 'doctors.province_id', '=', 'provinces.id')
                ->leftJoin('institutions', 'doctors.primary_institution_id', '=', 'institutions.id')
                ->whereNull('doctors.deleted_at')
                ->whereIn('skp_entries.event_id', $loadedEventIds)
                ->whereIn('skp_entries.status', ['NOT_SUBMITTED', 'SUBMITTED', 'PENDING', 'DONE'])
            ->when($isDoctor, fn($q) => $authDoctor ? $q->where('doctors.id', $authDoctor->id) : $q->whereRaw('1 = 0'))
            ->when($branchId, fn($q) => $q->where('doctors.branch_id', $branchId))
            ->when($picUserId, fn($q) => $q->where('doctors.assigned_pic_id', $picUserId))
            ->select(
                'skp_entries.event_id',
                'doctors.id as doctor_id',
                'doctors.full_name as name',
                'doctors.npa_pogi as pogiId',
                'provinces.name as province',
                'institutions.name as institution',
                DB::raw("CASE MAX(CASE skp_entries.status WHEN 'DONE' THEN 3 WHEN 'SUBMITTED' THEN 2 WHEN 'PENDING' THEN 2 ELSE 1 END) WHEN 3 THEN 'DONE' WHEN 2 THEN 'SUBMITTED' ELSE 'NOT_SUBMITTED' END as entry_status"),
                DB::raw('MAX(skp_entries.credit_amount) as earned_credits')
            )
            ->groupBy(
                'skp_entries.event_id',
                'doctors.id',
                'doctors.full_name',
                'doctors.npa_pogi',
                'provinces.name',
                'institutions.name'
            )
            ->orderBy('doctors.full_name')
            ->get();

        $participantsByEvent = $participantRows->groupBy('event_id');

        $events = $rawEvents->map(function ($e) use ($participantsByEvent, $registeredMap) {
            $domain = ucfirst(strtolower($e->category_domain ?: 'Pembelajaran'));
            $evParticipants = $participantsByEvent->get($e->id, collect());
            $registeredCount = $evParticipants->count();
            $doneCount = $evParticipants->where('entry_status', 'DONE')->count();
            $summaryLabel = $registeredCount > 0
                ? "{$registeredCount} terdaftar ({$doneCount} tuntas)"
                : '0 peserta';
            $nowCarbon = Carbon::now();
            $todayCarbon = $nowCarbon->copy()->startOfDay();
            $regStart = $e->registration_start_date ?? null;
            $regEnd = $e->registration_end_date ?? null;
            $eventTimeStr = !empty($e->event_time) ? substr((string) $e->event_time, 0, 5) : null;
            $cutoffAt = !empty($regEnd)
                ? Carbon::parse($regEnd . ' ' . (!empty($e->event_time) ? $e->event_time : '23:59:59'))
                : null;
            $isRegOpen = (bool) ($e->is_active ?? true)
                && !empty($regStart)
                && !empty($regEnd)
                && Carbon::parse($regStart)->startOfDay()->lte($todayCarbon)
                && ($cutoffAt && $nowCarbon->lt($cutoffAt));
            $dateText = $e->event_date ? Carbon::parse($e->event_date)->format('d M Y') : '-';
            if ($dateText !== '-' && $eventTimeStr) {
                $dateText .= ' • ' . $eventTimeStr . ' WIB';
            }
            return [
                'id' => (string) $e->id,
                'title' => $e->title,
                'type' => $domain,
                'category' => $e->category_name ?: 'Simposium',
                'credits' => (float) $e->credit_value,
                'creditsDisplay' => (string) $e->credit_value,
                'date' => $dateText,
                'eventTime' => $eventTimeStr,
                'registrationStartDate' => $regStart,
                'registrationEndDate' => $e->registration_end_date ?? null,
                'venue' => $e->organizer ?: 'PP POGI / Daring',
                'accreditation' => $e->kemenkes_accreditation_number ?: null,
                'course_id' => $e->plataran_sehat_course_id ?: null,
                'isActive' => $isRegOpen,
                'registrationStatus' => $registeredMap[$e->id] ?? null,
                'registeredCount' => $registeredCount,
                'doneCount' => $doneCount,
                'doctors' => $summaryLabel,
                'participants' => $evParticipants->map(fn($p) => [
                    'id' => (string) $p->doctor_id,
                    'name' => $p->name,
                    'pogiId' => $p->pogiId ? (str_starts_with($p->pogiId, '#') ? $p->pogiId : "#{$p->pogiId}") : ('#POGI-' . substr((string) $p->doctor_id, 0, 8)),
                    'province' => $p->province ?: '-',
                    'institution' => $p->institution ?: '-',
                    'status' => (string) ($p->entry_status ?? 'NOT_SUBMITTED'),
                    'credits' => (float) $p->earned_credits,
                ])->values()->all(),
            ];
        })->all();

        $categories = DB::table('event_categories')
            ->select('event_categories.*')
            ->selectRaw('(SELECT COUNT(*) FROM skp_events WHERE skp_events.category_id = event_categories.id) as events_count')
            ->orderBy('name')
            ->get();

        $totalEvents = $rawEvents->count();
        $totalSkpCredits = $rawEvents->sum('credit_value');
        $now = Carbon::now()->toDateString();
        $upcomingEvents = $rawEvents->where('event_date', '>=', $now)->count();

        $metrics = [
            'total_events' => $totalEvents,
            'total_credits' => round($totalSkpCredits, 1),
            'upcoming_events' => $upcomingEvents,
            'total_categories' => $categories->count(),
        ];

        $doctors = $isDoctor
            ? collect()
            : DB::table('doctors')
                ->leftJoin('pogi_branches', 'doctors.branch_id', '=', 'pogi_branches.id')
                ->leftJoin('institutions', 'doctors.primary_institution_id', '=', 'institutions.id')
                ->leftJoin('provinces', 'doctors.province_id', '=', 'provinces.id')
                ->whereNull('doctors.deleted_at')
                ->when($branchId, fn($q) => $q->where('doctors.branch_id', $branchId))
                ->when($picUserId, fn($q) => $q->where('doctors.assigned_pic_id', $picUserId))
                ->select(
                    'doctors.id',
                    'doctors.full_name as name',
                    'doctors.npa_pogi as pogiId',
                    'provinces.name as province',
                    'institutions.name as institution'
                )
                ->take(15)
                ->get();

        return view('events', [
            'events' => $events,
            'categories' => $categories,
            'metrics' => $metrics,
            'doctors' => $doctors,
            'isDoctor' => $isDoctor,
        ]);
    }

    /**
     * Pendaftaran mandiri dokter ke salah satu Event SKP Terakreditasi (Portal B2C).
     */
    public function register(Request $request, string $eventId): JsonResponse
    {
        $user = $request->user();
        if (!\App\Support\Rbac::can('btn.events.register', $user)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: Peran Anda tidak memiliki izin pendaftaran kegiatan mandiri pada Matriks RBAC.',
            ], 403);
        }

        $event = DB::table('skp_events as e')
            ->leftJoin('event_categories as c', 'e.category_id', '=', 'c.id')
            ->where('e.id', $eventId)
            ->select('e.*', 'c.domain as category_domain')
            ->first();

        if (!$event) {
            return response()->json([
                'success' => false,
                'message' => 'Kegiatan / Event SKP tidak ditemukan.',
            ], 404);
        }

        $now = Carbon::now();
        $todayCarbon = $now->copy()->startOfDay();
        $regStart = $event->registration_start_date ?? null;
        $regEnd = $event->registration_end_date ?? null;
        $cutoffAt = !empty($regEnd)
            ? Carbon::parse($regEnd . ' ' . (!empty($event->event_time) ? $event->event_time : '23:59:59'))
            : null;
        $isInactive = (isset($event->is_active) && !$event->is_active)
            || empty($regStart)
            || empty($regEnd)
            || Carbon::parse($regStart)->startOfDay()->gt($todayCarbon)
            || ($cutoffAt && $now->gte($cutoffAt));

        if ($isInactive) {
            return response()->json([
                'success' => false,
                'message' => 'Pendaftaran tidak tersedia: kegiatan nonaktif, jadwal pendaftaran belum ditetapkan, belum dibuka, atau sudah berakhir.',
            ], 422);
        }

        $scopeService = app(\App\Domain\Services\AccessScopeService::class);
        $userScope = $scopeService->resolveScope($user);
        $doctor = null;
        if (($user && $user->isDoctor()) || $userScope === \App\Domain\Services\AccessScopeService::SCOPE_SELF) {
            $doctor = $this->resolveAuthenticatedDoctor($user);
        } elseif ($request->filled('doctor_id')) {
            $doctor = DB::table('doctors')->where('id', $request->input('doctor_id'))->whereNull('deleted_at')->first();
            if ($doctor && !$scopeService->canAccessDoctor($user, $doctor)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak: Anda tidak berwenang mendaftarkan dokter di luar cakupan wilayah/binaan Anda.',
                ], 403);
            }
        }
        if (!$doctor) {
            return response()->json([
                'success' => false,
                'message' => 'Profil dokter aktif tidak ditemukan atau parameter doctor_id belum dipilih.',
            ], 422);
        }

        $now = Carbon::now();
        $domain = strtoupper((string) ($event->category_domain ?: 'PEMBELAJARAN'));
        $resolvedCategoryId = $event->category_id
            ?: DB::table('event_categories')->where('domain', $domain)->value('id')
            ?: DB::table('event_categories')->value('id');
        if (!$resolvedCategoryId) {
            return response()->json([
                'success' => false,
                'message' => 'Kategori kegiatan SKP tidak ditemukan di master data.',
            ], 422);
        }

        $regTx = DB::transaction(function () use ($doctor, $event, $user, $now, $domain, $resolvedCategoryId) {
            DB::table('doctors')->where('id', $doctor->id)->lockForUpdate()->first();

            $existing = DB::table('skp_entries')
                ->where('doctor_id', $doctor->id)
                ->where('event_id', $event->id)
                ->first();

            if ($existing) {
                return [
                    'already_registered' => true,
                    'status' => $existing->status,
                    'entry_id' => $existing->id,
                ];
            }

            $period = DB::table('doctor_skp_periods')
                ->where('doctor_id', $doctor->id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first()
                ?? DB::table('doctor_skp_periods')
                    ->where('doctor_id', $doctor->id)
                    ->lockForUpdate()
                    ->first();

            if (!$period) {
                $periodId = (string) Str::uuid();
                $reg = SkpRegulationSetting::getActiveSettings($doctor->regulation_tier_code ?? null);
                $cycleYears = max(1, (int) ($reg->cycle_years ?? 5));
                DB::table('doctor_skp_periods')->insert([
                    'id' => $periodId,
                    'doctor_id' => $doctor->id,
                    'cycle_number' => 1,
                    'start_date' => $now->copy()->startOfYear()->toDateString(),
                    'end_date' => $now->copy()->addYears($cycleYears)->subDay()->toDateString(),
                    'target_total_credits' => (float) $reg->target_total_credits,
                    'target_pembelajaran_credits' => (float) $reg->target_pembelajaran_credits,
                    'target_pelayanan_credits' => (float) $reg->target_pelayanan_credits,
                    'target_pengabdian_credits' => (float) $reg->target_pengabdian_credits,
                    'target_flexibility_credits' => 0.00,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                $periodId = $period->id;
            }

            $entryId = (string) Str::uuid();
            DB::table('skp_entries')->insert([
                'id' => $entryId,
                'doctor_id' => $doctor->id,
                'period_id' => $periodId,
                'event_id' => $event->id,
                'category_id' => $resolvedCategoryId,
                'domain' => $domain,
                'title' => $event->title,
                'activity_date' => $event->event_date ?: $now->toDateString(),
                'credit_amount' => (float) $event->credit_value,
                'status' => 'NOT_SUBMITTED',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('audit_logs')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => $user?->id,
                'action' => 'DOCTOR_REGISTER_EVENT',
                'entity_name' => 'skp_entries',
                'entity_id' => $entryId,
                'new_values' => json_encode([
                    'doctor_id' => $doctor->id,
                    'event_id' => $event->id,
                    'event_title' => $event->title,
                    'credit_amount' => (float) $event->credit_value,
                    'domain' => $domain,
                ]),
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
                'created_at' => $now,
            ]);

            return [
                'already_registered' => false,
                'status' => 'NOT_SUBMITTED',
                'entry_id' => $entryId,
            ];
        });

        if (!empty($regTx['already_registered'])) {
            return response()->json([
                'success' => true,
                'already_registered' => true,
                'status' => $regTx['status'],
                'entry_id' => $regTx['entry_id'],
                'message' => 'Anda sudah terdaftar pada kegiatan "' . $event->title . '".',
            ]);
        }

        $entryId = $regTx['entry_id'];

        return response()->json([
            'success' => true,
            'already_registered' => false,
            'status' => 'NOT_SUBMITTED',
            'entry_id' => $entryId,
            'message' => 'Berhasil mendaftar ke kegiatan "' . $event->title . '".',
        ]);
    }
}
