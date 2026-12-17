<?php

namespace App\Http\Controllers;

use App\Application\UseCases\Doctor\GetDashboardSummaryUseCase;
use App\Domain\Entities\SystemRole;
use App\Mail\SkpFollowUpReminderMail;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly GetDashboardSummaryUseCase $getDashboardSummaryUseCase
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $branchId = null;

        // Multi-tenant automatic scoping via RBAC scope_type (NATIONAL, BRANCH, PIC, SELF)
        $scopeService = app(\App\Domain\Services\AccessScopeService::class);
        $scope = $scopeService->resolveScope($user);
        $picUserId = null;
        if ($scope === \App\Domain\Services\AccessScopeService::SCOPE_BRANCH) {
            $branchId = $user?->branch_id ?: '__unassigned_branch__';
        } elseif ($scope === \App\Domain\Services\AccessScopeService::SCOPE_PIC) {
            $picUserId = $user?->id;
        } elseif ($scope === \App\Domain\Services\AccessScopeService::SCOPE_SELF) {
            $branchId = '__self_isolated__';
        } elseif (\App\Support\Rbac::can('btn.dashboard.switch_scope', $user)) {
            if ($request->filled('branch')) {
                $branchId = (string) $request->query('branch');
            } elseif ($request->filled('scope') && $request->query('scope') !== 'all') {
                $branchId = (string) $request->query('scope');
            }
        }

        $summary = $this->getDashboardSummaryUseCase->execute($branchId, $picUserId);

        return view('dashboard', [
            'summary' => $summary,
            'user' => $user,
        ]);
    }

    /**
     * Daftar Rumah Sakit / Faskes beserta dokter binaan di dalam provinsi terpilih (Master-Detail Modal).
     */
    public function provinceHospitals(Request $request): JsonResponse
    {
        $rawProvince = trim((string) $request->query('province', ''));
        $rawProvinceId = trim((string) $request->query('province_id', ''));
        $rawBranchId = trim((string) $request->query('branch_id', ''));

        if ($rawProvince === '' && $rawProvinceId === '' && $rawBranchId === '') {
            return response()->json(['success' => false, 'message' => 'Parameter provinsi wajib diisi.'], 422);
        }

        $normalizeProv = static function (string $name): string {
            $n = strtolower(trim($name));
            $n = preg_replace('/^(pogi\s+cabang|provinsi|propinsi|daerah khusus ibukota|daerah istimewa)\s+/i', '', $n) ?? $n;
            $n = str_replace(['d.i. ', 'd.i.', 'di '], '', $n);
            $n = preg_replace('/\s+/', ' ', trim($n)) ?? $n;
            return match ($n) {
                'jakarta', 'jakarta raya' => 'dki jakarta',
                'yogyakarta', 'jogjakarta' => 'di yogyakarta',
                'bangka belitung' => 'kepulauan bangka belitung',
                'kep. riau', 'kepulauan riau' => 'kepulauan riau',
                default => $n,
            };
        };

        $provinces = DB::table('provinces')->orderBy('name')->get(['id', 'name', 'region_island']);
        $matchedProvince = null;
        if ($rawProvinceId !== '') {
            $matchedProvince = $provinces->firstWhere('id', $rawProvinceId);
        }
        if (!$matchedProvince && $rawBranchId !== '') {
            $branchProvId = DB::table('pogi_branches')->where('id', $rawBranchId)->value('province_id');
            if ($branchProvId) {
                $matchedProvince = $provinces->firstWhere('id', $branchProvId);
            }
        }
        if (!$matchedProvince && $rawProvince !== '') {
            $branchMatch = DB::table('pogi_branches')
                ->where('id', $rawProvince)
                ->orWhereRaw('LOWER(branch_name) = ?', [strtolower($rawProvince)])
                ->first(['province_id']);
            if ($branchMatch && !empty($branchMatch->province_id)) {
                $matchedProvince = $provinces->firstWhere('id', $branchMatch->province_id);
            }
        }
        if (!$matchedProvince && $rawProvince !== '') {
            $lowerRaw = strtolower($rawProvince);
            $normTarget = $normalizeProv($rawProvince);
            $matchedProvince = $provinces->first(function ($p) use ($lowerRaw, $normTarget, $normalizeProv) {
                $pLower = strtolower((string) $p->name);
                if ($pLower === $lowerRaw) {
                    return true;
                }
                return $normalizeProv((string) $p->name) === $normTarget;
            }) ?? $provinces->first(function ($p) use ($normTarget, $normalizeProv) {
                $pNorm = $normalizeProv((string) $p->name);
                return $normTarget !== '' && (str_contains($pNorm, $normTarget) || str_contains($normTarget, $pNorm));
            });
        }

        if (!$matchedProvince) {
            return response()->json(['success' => false, 'message' => 'Provinsi tidak ditemukan.'], 404);
        }

        $user = $request->user();
        $scopeService = app(\App\Domain\Services\AccessScopeService::class);
        $userScope = $scopeService->resolveScope($user);

        if ($userScope === \App\Domain\Services\AccessScopeService::SCOPE_BRANCH) {
            $userBranchProvId = $user?->branch_id
                ? DB::table('pogi_branches')->where('id', $user->branch_id)->value('province_id')
                : null;
            if (empty($userBranchProvId) || (string) $userBranchProvId !== (string) $matchedProvince->id) {
                return response()->json(['success' => false, 'message' => 'Akses ditolak untuk wilayah di luar cabang Anda.'], 403);
            }
        }

        $branchRow = DB::table('pogi_branches')
            ->where('province_id', $matchedProvince->id)
            ->when($userScope === \App\Domain\Services\AccessScopeService::SCOPE_BRANCH, fn($q) => $q->where('id', $user->branch_id))
            ->orderBy('branch_name')
            ->first(['id', 'branch_name', 'branch_code']);

        $institutionsQuery = DB::table('institutions')
            ->where('province_id', $matchedProvince->id)
            ->when($userScope === \App\Domain\Services\AccessScopeService::SCOPE_BRANCH, fn ($q) => $q->where('branch_id', $user->branch_id))
            ->when($userScope === \App\Domain\Services\AccessScopeService::SCOPE_PIC, function ($q) use ($user) {
                $q->whereIn('id', function ($sub) use ($user) {
                    $sub->select('primary_institution_id')
                        ->from('doctors')
                        ->where('assigned_pic_id', $user?->id ?: '__none__')
                        ->whereNull('deleted_at')
                        ->whereNotNull('primary_institution_id');
                });
            })
            ->when($userScope === \App\Domain\Services\AccessScopeService::SCOPE_SELF, function ($q) use ($user, $scopeService) {
                $q->whereIn('id', function ($sub) use ($user, $scopeService) {
                    $sub->select('primary_institution_id')
                        ->from('doctors')
                        ->whereNull('deleted_at')
                        ->whereNotNull('primary_institution_id');
                    $scopeService->applyDoctorQueryScope($sub, $user, 'doctors');
                });
            })
            ->orderBy('name');
        $institutions = $institutionsQuery->get([
            'id', 'name', 'code', 'institution_type', 'hospital_class', 'city', 'address', 'branch_id'
        ]);

        $doctorsQuery = DB::table('doctors as d')
            ->leftJoin('doctor_skp_periods as p', function ($j) {
                $j->on('d.id', '=', 'p.doctor_id')->where('p.is_active', true);
            })
            ->leftJoin('pogi_branches as b', 'd.branch_id', '=', 'b.id')
            ->leftJoin('users as pic', 'd.assigned_pic_id', '=', 'pic.id')
            ->whereNull('d.deleted_at')
            ->where('d.province_id', $matchedProvince->id);

        $scopeService->applyDoctorQueryScope($doctorsQuery, $user, 'd');

        $doctors = $doctorsQuery->orderBy('d.full_name')->get([
            'd.id',
            'd.full_name',
            'd.npa_pogi',
            'd.str_number',
            'd.sip_number',
            'd.whatsapp_number',
            'd.email',
            'd.primary_institution_id',
            'd.status',
            'd.kemenkes_updated_at',
            'b.branch_name',
            'pic.full_name as pic_name',
            DB::raw('COALESCE(p.achieved_total_credits, 0) as total_credits'),
            DB::raw('COALESCE(p.target_total_credits, 160) as target_total_credits'),
            DB::raw('COALESCE(p.achieved_pembelajaran_credits, 0) as pembelajaran_credits'),
            DB::raw('COALESCE(p.target_pembelajaran_credits, 32) as target_pembelajaran_credits'),
            DB::raw('COALESCE(p.achieved_pelayanan_credits, 0) as pelayanan_credits'),
            DB::raw('COALESCE(p.target_pelayanan_credits, 96) as target_pelayanan_credits'),
            DB::raw('COALESCE(p.achieved_pengabdian_credits, 0) as pengabdian_credits'),
            DB::raw('COALESCE(p.target_pengabdian_credits, 3.2) as target_pengabdian_credits'),
            DB::raw('COALESCE(p.is_completed, 0) as is_completed'),
        ]);

        $doctorIds = $doctors->pluck('id')->all();
        $pendingCounts = empty($doctorIds)
            ? collect()
            : DB::table('skp_entries')
                ->whereIn('doctor_id', $doctorIds)
                ->where('status', 'SUBMITTED')
                ->selectRaw('doctor_id, COUNT(*) as cnt')
                ->groupBy('doctor_id')
                ->pluck('cnt', 'doctor_id');

        $reg = \App\Models\SkpRegulationSetting::getActiveSettings();
        $formatDoctor = static function ($d) use ($pendingCounts, $reg): array {
            $pel = (float) $d->pelayanan_credits;
            $pem = (float) $d->pembelajaran_credits;
            $pen = (float) $d->pengabdian_credits;
            $tot = (float) $d->total_credits;
            $target = max(1.0, (float) $d->target_total_credits);
            $isComp = \App\Domain\Services\SkpEvaluator::isCompositionComplete($pel, $pem, $pen, 0.0, $reg)
                && strtoupper((string) $d->status) === 'COMPLETE';
            $pendingCnt = (int) ($pendingCounts[$d->id] ?? 0);

            $rawPhone = trim((string) ($d->whatsapp_number ?? ''));
            $waDigits = preg_replace('/\D+/', '', $rawPhone);
            if ($waDigits !== '') {
                if (str_starts_with($waDigits, '0')) {
                    $waDigits = '62' . substr($waDigits, 1);
                } elseif (!str_starts_with($waDigits, '62')) {
                    $waDigits = '62' . $waDigits;
                }
            }

            return [
                'id' => $d->id,
                'name' => $d->full_name,
                'npa_pogi' => $d->npa_pogi ?: '-',
                'str_number' => $d->str_number ?: '-',
                'sip_number' => $d->sip_number ?: '-',
                'phone' => $rawPhone !== '' ? $rawPhone : null,
                'wa_digits' => $waDigits !== '' ? $waDigits : null,
                'email' => $d->email ?: null,
                'branch' => $d->branch_name ?: '-',
                'pic_name' => $d->pic_name ?: '-',
                'status' => $isComp ? 'COMPLETE' : 'INCOMPLETE',
                'is_complete' => $isComp,
                'total_credits' => round($tot, 1),
                'target_credits' => round($target, 1),
                'completion_pct' => (int) min(100, round(($tot / $target) * 100)),
                'pembelajaran' => round($pem, 1),
                'target_pembelajaran' => round((float) $d->target_pembelajaran_credits, 1),
                'pelayanan' => round($pel, 1),
                'target_pelayanan' => round((float) $d->target_pelayanan_credits, 1),
                'pengabdian' => round($pen, 1),
                'target_pengabdian' => round((float) $d->target_pengabdian_credits, 1),
                'pending_docs_count' => $pendingCnt,
            ];
        };

        $doctorsByInst = $doctors->groupBy(fn($d) => $d->primary_institution_id ?: '__unassigned__');
        $hospitals = [];

        $buildHospitalPayload = static function (string $id, string $name, ?string $code, string $type, ?string $class, ?string $city, ?string $address, $docRows) use ($formatDoctor): array {
            $mappedDocs = collect($docRows)->map($formatDoctor)->values()->all();
            $totalDocs = count($mappedDocs);
            $completeDocs = collect($mappedDocs)->where('is_complete', true)->count();
            $incompleteDocs = $totalDocs - $completeDocs;
            $pendingDocs = collect($mappedDocs)->sum('pending_docs_count');
            $avgSkp = $totalDocs > 0 ? round(collect($mappedDocs)->avg('total_credits'), 1) : 0.0;
            $rate = $totalDocs > 0 ? round(($completeDocs / $totalDocs) * 100, 1) : 0.0;

            return [
                'id' => $id,
                'name' => $name,
                'code' => $code ?: '-',
                'institution_type' => $type,
                'hospital_class' => $class ?: '-',
                'city' => $city ?: '-',
                'address' => $address ?: '-',
                'total_doctors' => $totalDocs,
                'complete_doctors' => $completeDocs,
                'incomplete_doctors' => $incompleteDocs,
                'pending_docs_count' => $pendingDocs,
                'avg_skp' => $avgSkp,
                'completion_rate' => $rate,
                'doctors' => $mappedDocs,
            ];
        };

        foreach ($institutions as $inst) {
            $docRows = $doctorsByInst->get($inst->id, collect());
            $hospitals[] = $buildHospitalPayload(
                (string) $inst->id,
                (string) $inst->name,
                $inst->code,
                (string) ($inst->institution_type ?: 'RS Jejaring'),
                $inst->hospital_class,
                $inst->city,
                $inst->address,
                $docRows
            );
        }

        $unassignedDocs = $doctorsByInst->get('__unassigned__', collect());
        if ($unassignedDocs->isNotEmpty()) {
            $hospitals[] = $buildHospitalPayload(
                '__unassigned__',
                'Belum Terpetakan RS / Faskes',
                '-',
                'Non-RS',
                '-',
                $matchedProvince->name,
                '-',
                $unassignedDocs
            );
        }

        usort($hospitals, static function (array $a, array $b): int {
            if ($b['total_doctors'] !== $a['total_doctors']) {
                return $b['total_doctors'] <=> $a['total_doctors'];
            }
            if ($b['pending_docs_count'] !== $a['pending_docs_count']) {
                return $b['pending_docs_count'] <=> $a['pending_docs_count'];
            }
            return strcasecmp($a['name'], $b['name']);
        });

        $totalProvDocs = $doctors->count();
        $completeProvDocs = collect($hospitals)->sum('complete_doctors');
        $provRate = $totalProvDocs > 0 ? round(($completeProvDocs / $totalProvDocs) * 100, 1) : 0.0;

        return response()->json([
            'success' => true,
            'province' => [
                'id' => $matchedProvince->id,
                'name' => $matchedProvince->name,
                'region_island' => $matchedProvince->region_island ?? '-',
                'branch_id' => $branchRow?->id,
                'branch_name' => $branchRow?->branch_name ?? ('POGI Cabang ' . $matchedProvince->name),
                'total_hospitals' => $institutions->count(),
                'total_doctors' => $totalProvDocs,
                'complete_doctors' => $completeProvDocs,
                'incomplete_doctors' => $totalProvDocs - $completeProvDocs,
                'completion_rate' => $provRate,
            ],
            'hospitals' => $hospitals,
        ]);
    }

    /**
     * Kirimkan follow-up pemenuhan SKP ke antrean pesan database riil (wa_blast_campaigns & wa_message_queue).
     */
    public function sendFollowUp(Request $request): JsonResponse
    {
        if (!\App\Support\Rbac::can(['btn.dashboard.follow_up', 'btn.doctors.wa_blast', 'btn.doctors.send_reminder'], $request->user())) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: Peran Anda tidak memiliki izin mengirim pengingat pada Matriks RBAC.',
            ], 403);
        }

        $validated = $request->validate([
            'target' => 'required|string',
            'doctor_id' => 'nullable|string',
            'doctor_ids' => 'nullable|array',
            'doctor_ids.*' => 'string',
            'channels' => 'nullable|array',
            'channels.*' => 'string|in:whatsapp,email',
            'message' => 'required|string',
        ]);

        $user = $request->user();
        $target = $validated['target'];
        $doctorId = $validated['doctor_id'] ?? null;
        $doctorIds = array_values(array_unique(array_filter(
            array_map(static fn ($v) => trim((string) $v), (array) ($validated['doctor_ids'] ?? [])),
            static fn (string $v): bool => $v !== ''
        )));
        $messageTemplate = $validated['message'];
        $channels = $validated['channels'] ?? ['whatsapp'];

        if (empty($doctorId) && !\App\Support\Rbac::can(['btn.dashboard.follow_up', 'btn.doctors.wa_blast'], $user)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: Peran Anda hanya diizinkan mengirim pengingat per dokter.',
            ], 403);
        }

        // Query dokter target dari basis data MySQL live
        $query = DB::table('doctors')
            ->leftJoin('pogi_branches', 'doctors.branch_id', '=', 'pogi_branches.id')
            ->leftJoin('provinces', 'doctors.province_id', '=', 'provinces.id')
            ->whereNull('doctors.deleted_at');

        // Gunakan AccessScopeService untuk isolasi konsisten antar-peran
        app(\App\Domain\Services\AccessScopeService::class)->applyDoctorQueryScope($query, $user, 'doctors');

        $targetLabel = 'Semua Dokter Incomplete';

        if ($doctorId) {
            $query->where('doctors.id', $doctorId);
            $scopedDoc = (clone $query)->select('doctors.full_name')->first();
            if (!$scopedDoc) {
                return response()->json(['success' => false, 'message' => 'Akses ditolak atau dokter tidak ditemukan dalam cakupan Anda.'], 403);
            }
            $targetLabel = $scopedDoc->full_name ?: 'Dokter Terpilih';
        } elseif ($target === 'filtered_table') {
            if (empty($doctorIds)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('doctors.id', $doctorIds);
            }
            $targetLabel = 'Filter Halaman & Dokter Terpilih';
        } else {
            $query->where('doctors.status', '!=', 'COMPLETE');
            if ($target === 'lowest_5') {
                // Ambil 5 cabang dengan kepatuhan terendah (abaikan dokter soft-deleted)
                $lowestBranches = DB::table('pogi_branches')
                    ->leftJoin('doctors', function ($j) {
                        $j->on('pogi_branches.id', '=', 'doctors.branch_id')
                            ->whereNull('doctors.deleted_at');
                    })
                    ->select(
                        'pogi_branches.id',
                        DB::raw('COUNT(doctors.id) as total_docs'),
                        DB::raw("SUM(CASE WHEN doctors.status = 'COMPLETE' THEN 1 ELSE 0 END) as complete_docs")
                    )
                    ->groupBy('pogi_branches.id')
                    ->havingRaw('COUNT(doctors.id) > 0')
                    ->orderByRaw("(SUM(CASE WHEN doctors.status = 'COMPLETE' THEN 1 ELSE 0 END) * 1.0 / NULLIF(COUNT(doctors.id), 0)) ASC")
                    ->limit(5)
                    ->pluck('id')
                    ->all();

                $query->whereIn('doctors.branch_id', $lowestBranches);
                $targetLabel = '5 Cabang Kepatuhan Terendah';
            } elseif ($target !== 'all_incomplete') {
                $targetSpaced = str_replace(['-', '_'], ' ', $target);
                $escapedTarget = addcslashes($target, '%_\\');
                $escapedTargetSpaced = addcslashes($targetSpaced, '%_\\');
                $matchedBranch = DB::table('pogi_branches')
                    ->where(function ($q) use ($target, $escapedTarget, $escapedTargetSpaced) {
                        $q->where('branch_code', $target)
                            ->when(\Illuminate\Support\Str::isUuid($target), fn ($sub) => $sub->orWhere('id', $target))
                            ->orWhere('branch_name', 'like', "%{$escapedTarget}%")
                            ->orWhere('branch_name', 'like', "%{$escapedTargetSpaced}%");
                    })
                    ->first();

                if ($matchedBranch) {
                    $query->where('doctors.branch_id', $matchedBranch->id);
                    $targetLabel = "Cabang {$matchedBranch->branch_name}";
                } else {
                    $matchedProvince = DB::table('provinces')
                        ->where(function ($q) use ($target, $escapedTarget, $escapedTargetSpaced) {
                            $q->where('id', $target)
                                ->orWhere('name', 'like', "%{$escapedTarget}%")
                                ->orWhere('name', 'like', "%{$escapedTargetSpaced}%");
                        })
                        ->first();
                    if ($matchedProvince) {
                        $query->where('doctors.province_id', $matchedProvince->id);
                        $targetLabel = "Provinsi {$matchedProvince->name}";
                    } else {
                        // Fail-closed: jangan pernah broadcast ke seluruh dokter bila target wilayah tidak dikenal
                        $query->whereRaw('1 = 0');
                        $targetLabel = $target;
                    }
                }
            }

            if (!empty($doctorIds)) {
                $query->whereIn('doctors.id', $doctorIds);
            }
        }

        $targetDoctors = $query->select(
            'doctors.id',
            'doctors.full_name',
            'doctors.whatsapp_number',
            'doctors.email',
            'pogi_branches.branch_name',
            'provinces.name as province_name'
        )->get();

        $campaignId = (string) Str::uuid();
        $totalRecipients = $targetDoctors->count();

        // 1. Simpan kampanye ke wa_blast_campaigns
        DB::table('wa_blast_campaigns')->insert([
            'id' => $campaignId,
            'title' => "Follow-Up Pemenuhan SKP - {$targetLabel}",
            'trigger_type' => 'MANUAL_DASHBOARD',
            'template_type' => 'FOLLOW_UP_REMINDER',
            'message_template' => $messageTemplate,
            'target_filters' => json_encode(['target' => $target, 'channels' => $channels]),
            'total_recipients' => $totalRecipients,
            'successful_sends' => 0,
            'failed_sends' => 0,
            'created_by_user_id' => $user?->id,
            'created_at' => Carbon::now(),
        ]);

        // 2. Masukkan ke wa_message_queue riil (hanya bila kanal WhatsApp & nomor valid) dan antrekan Email riil bila SMTP aktif
        $now = Carbon::now();
        $wantsWa = in_array('whatsapp', $channels, true);
        $wantsEmail = in_array('email', $channels, true);
        $waGateway = app(\App\Infrastructure\External\WhatsApp\WhatsAppGatewayService::class);
        $waGatewayConfigured = trim((string) config('services.whatsapp.gateway_url', '')) !== '';
        $mailDriver = (string) config('mail.default', 'log');
        $emailConfigured = !in_array($mailDriver, ['log', 'array', '', null], true)
            && ($mailDriver !== 'smtp' || !empty(config('mail.mailers.smtp.host')));

        $queueRows = [];
        $recipientList = [];
        $emailQueuedCount = 0;
        $waSentViaGatewayByDocId = [];
        $personalMsgByDocId = [];

        foreach ($targetDoctors as $doc) {
            $personalMsg = str_replace(
                ['[Nama Dokter]', '[Provinsi]', '[Cabang]'],
                [$doc->full_name, $doc->province_name ?? '-', $doc->branch_name ?? '-'],
                $messageTemplate
            );
            $personalMsgByDocId[$doc->id] = $personalMsg;

            $rawPhone = trim((string) ($doc->whatsapp_number ?? ''));
            $waDigits = $waGateway->normalizeDigits($rawPhone);
            $hasValidWa = $wantsWa && $waDigits !== '' && strlen($waDigits) >= 9;
            $waUrl = ($hasValidWa && !$waGatewayConfigured)
                ? ('https://wa.me/' . $waDigits . '?text=' . rawurlencode($personalMsg))
                : null;

            $recipientEmail = trim((string) ($doc->email ?? ''));
            $emailSentToDoc = false;
            if ($wantsEmail && $emailConfigured && $recipientEmail !== '' && filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
                Mail::to($recipientEmail)->queue(new SkpFollowUpReminderMail(
                    doctorName: (string) $doc->full_name,
                    branchName: (string) ($doc->branch_name ?? ($doc->province_name ?? '-')),
                    messageBody: $personalMsg,
                    targetLabel: $targetLabel
                ));
                $emailQueuedCount++;
                $emailSentToDoc = true;
            }

            $recipientList[] = [
                'id' => $doc->id,
                'name' => $doc->full_name,
                'phone' => $rawPhone !== '' ? $rawPhone : null,
                'email' => $recipientEmail !== '' ? $recipientEmail : null,
                'email_queued' => $emailSentToDoc,
                'branch' => $doc->branch_name ?? ($doc->province_name ?? '-'),
                'wa_url' => $waUrl,
                'wa_sent_via_gateway' => false,
            ];

            if ($hasValidWa) {
                $queueRows[] = [
                    'id' => (string) Str::uuid(),
                    'campaign_id' => $campaignId,
                    'doctor_id' => $doc->id,
                    'recipient_phone' => '+' . $waDigits,
                    'recipient_name' => $doc->full_name,
                    'message_body' => $personalMsg,
                    'status' => 'QUEUED',
                    'retry_count' => 0,
                    'jitter_ms' => rand(2500, 6000),
                    'scheduled_at' => $now,
                    'created_at' => $now,
                ];
            }
        }

        $isImmediateWaBatch = $wantsWa && $waGatewayConfigured && count($queueRows) > 0 && count($queueRows) <= 5;
        if ($isImmediateWaBatch) {
            foreach ($queueRows as &$qRow) {
                $qRow['status'] = 'PROCESSING';
            }
            unset($qRow);
        }

        if (!empty($queueRows)) {
            foreach (array_chunk($queueRows, 50) as $chunk) {
                DB::table('wa_message_queue')->insert($chunk);
            }
        }

        // Untuk batch kecil (<= 5 penerima) saat gateway WA aktif, langsung kirim via gateway agar tidak menunggu cron per menit
        $waDispatchedCount = 0;
        $waFailedCount = 0;
        if ($isImmediateWaBatch) {
            $batchIndex = 0;
            foreach ($queueRows as $qRow) {
                if ($batchIndex > 0 && !app()->environment('testing')) {
                    usleep(rand(350000, 750000));
                }
                $batchIndex++;
                $sendRes = $waGateway->sendText($qRow['recipient_phone'], $qRow['message_body'], 8);
                if ($sendRes['sent']) {
                    DB::table('wa_message_queue')
                        ->where('id', $qRow['id'])
                        ->update([
                            'status' => 'SENT',
                            'sent_at' => Carbon::now(),
                            'failure_reason' => null,
                        ]);
                    $waDispatchedCount++;
                    $waSentViaGatewayByDocId[$qRow['doctor_id']] = true;
                } else {
                    $statusCode = $sendRes['status_code'] ?? null;
                    $isTransient = $statusCode === null || $statusCode >= 500;
                    if ($isTransient) {
                        DB::table('wa_message_queue')
                            ->where('id', $qRow['id'])
                            ->update([
                                'status' => 'QUEUED',
                                'retry_count' => 1,
                                'scheduled_at' => Carbon::now('Asia/Jakarta')->addMinutes(2),
                                'failure_reason' => $sendRes['error'],
                            ]);
                    } else {
                        DB::table('wa_message_queue')
                            ->where('id', $qRow['id'])
                            ->update([
                                'status' => 'FAILED',
                                'retry_count' => 1,
                                'failure_reason' => $sendRes['error'],
                            ]);
                        $waFailedCount++;
                    }
                }
            }

            if ($waDispatchedCount > 0 || $waFailedCount > 0) {
                DB::table('wa_blast_campaigns')
                    ->where('id', $campaignId)
                    ->update([
                        'successful_sends' => $waDispatchedCount,
                        'failed_sends' => $waFailedCount,
                    ]);
            }

            foreach ($recipientList as &$rec) {
                if (!empty($waSentViaGatewayByDocId[$rec['id']])) {
                    $rec['wa_sent_via_gateway'] = true;
                    $rec['wa_url'] = null;
                } elseif ($wantsWa && !empty($rec['phone'])) {
                    $digitsFallback = $waGateway->normalizeDigits($rec['phone']);
                    if ($digitsFallback !== '' && strlen($digitsFallback) >= 9) {
                        $rec['wa_url'] = 'https://wa.me/' . $digitsFallback . '?text=' . rawurlencode($personalMsgByDocId[$rec['id']] ?? $messageTemplate);
                    }
                }
            }
            unset($rec);
        }

        // L-2 Hybrid Smart Dispatch: target kecil (<= 5 email) langsung dikirim sebelum respons kembali agar tidak menunggu cron harian
        $mailDrainedImmediately = false;
        if ($emailQueuedCount > 0 && $emailQueuedCount <= 5
            && config('queue.default', 'database') !== 'sync'
            && !(Mail::getFacadeRoot() instanceof \Illuminate\Support\Testing\Fakes\MailFake)) {
            try {
                \Illuminate\Support\Facades\Artisan::call('queue:work', [
                    '--stop-when-empty' => true,
                    '--max-time' => 10,
                    '--tries' => 3,
                ]);
                $mailDrainedImmediately = true;
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $emailStatus = match (true) {
            !$wantsEmail => 'NOT_REQUESTED',
            !$emailConfigured => 'SKIPPED_UNCONFIGURED',
            $emailQueuedCount === 0 => 'NO_VALID_RECIPIENT_EMAIL',
            $mailDrainedImmediately => 'SENT',
            default => 'QUEUED',
        };

        $summaryParts = ["{$totalRecipients} dokter target dicatat ({$targetLabel})"];
        if ($wantsWa) {
            if (count($queueRows) === 0) {
                $summaryParts[] = 'tidak ada nomor WhatsApp valid untuk diantrekan';
            } elseif ($waDispatchedCount > 0) {
                $summaryParts[] = "{$waDispatchedCount} pesan WhatsApp terkirim via gateway";
            } elseif ($waGatewayConfigured) {
                $summaryParts[] = count($queueRows) . ' pesan WhatsApp masuk antrean kirim otomatis';
            } else {
                $summaryParts[] = count($queueRows) . ' antrean/tautan WhatsApp siap dibuka';
            }
        }
        if ($wantsEmail) {
            if (!$emailConfigured) {
                $summaryParts[] = 'kanal Email dilewati karena SMTP belum dikonfigurasi pada server';
            } elseif ($emailQueuedCount > 0) {
                $summaryParts[] = "{$emailQueuedCount} email masuk antrean kirim";
            } else {
                $summaryParts[] = 'tidak ada alamat email dokter valid';
            }
        }

        // 3. Catat di audit_logs
        DB::table('audit_logs')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $user?->id,
            'action' => 'SEND_FOLLOW_UP_NOTIFICATION',
            'entity_name' => 'wa_blast_campaigns',
            'entity_id' => $campaignId,
            'new_values' => json_encode([
                'target' => $targetLabel,
                'recipients' => $totalRecipients,
                'channels' => $channels,
                'wa_queued_count' => count($queueRows),
                'wa_dispatched_count' => $waDispatchedCount,
                'wa_gateway_configured' => $waGatewayConfigured,
                'email_configured' => $emailConfigured,
                'email_queued_count' => $emailQueuedCount,
                'email_status' => $emailStatus,
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => $now,
        ]);

        return response()->json([
            'success' => true,
            'campaign_id' => $campaignId,
            'recipients_count' => $totalRecipients,
            'wa_queued_count' => count($queueRows),
            'wa_dispatched_count' => $waDispatchedCount,
            'wa_gateway_configured' => $waGatewayConfigured,
            'email_configured' => $emailConfigured,
            'email_queued_count' => $emailQueuedCount,
            'email_status' => $emailStatus,
            'target_label' => $targetLabel,
            'recipients' => $recipientList,
            'message' => implode('; ', $summaryParts) . '.',
        ]);
    }
}
