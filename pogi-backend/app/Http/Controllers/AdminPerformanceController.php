<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminPerformanceController extends Controller
{
    /**
     * Tampilkan pemantauan kinerja & metrik SLA tim Admin POGI secara live dari basis data MySQL.
     */
    public function index(Request $request): View
    {
        $authUser = $request->user();
        $scopeService = app(\App\Domain\Services\AccessScopeService::class);
        $authScope = $scopeService->resolveScope($authUser);

        // Ambil personil admin operasional ber-scope PIC (ADMIN_POGI maupun role kustom PIC) sesuai cakupan peran
        $picRoleCodes = ['ADMIN_POGI', 'Admin POGI'];
        if (\Illuminate\Support\Facades\Schema::hasTable('rbac_roles') && \Illuminate\Support\Facades\Schema::hasColumn('rbac_roles', 'scope_type')) {
            $dynamicPicRoles = DB::table('rbac_roles')->where('scope_type', 'PIC')->pluck('code')->all();
            if (!empty($dynamicPicRoles)) {
                $picRoleCodes = array_values(array_unique(array_merge($picRoleCodes, $dynamicPicRoles)));
            }
        }
        $adminUsersQuery = DB::table('users')
            ->whereNull('deleted_at')
            ->where('is_active', true)
            ->whereIn('role', $picRoleCodes)
            ->orderBy('full_name');
        if ($authScope === \App\Domain\Services\AccessScopeService::SCOPE_PIC && $authUser) {
            $adminUsersQuery->where('id', $authUser->id);
        } elseif ($authScope === \App\Domain\Services\AccessScopeService::SCOPE_BRANCH) {
            $branchId = $authUser?->branch_id ?: '__unassigned_branch__';
            $adminUsersQuery->whereIn('id', function ($sub) use ($branchId) {
                $sub->select('assigned_pic_id')
                    ->from('doctors')
                    ->whereNull('deleted_at')
                    ->where('branch_id', $branchId)
                    ->whereNotNull('assigned_pic_id');
            });
        } elseif ($authScope === \App\Domain\Services\AccessScopeService::SCOPE_SELF) {
            $adminUsersQuery->whereRaw('1 = 0');
        }
        $adminUsers = $adminUsersQuery->get();

        $adminsData = [];
        $totalProcessedTeam = 0;
        $totalAssignedTeam = 0;
        $totalCompleteTeam = 0;
        $sumSla = 0;
        $sumApproval = 0;

        $colorPalette = [
            'bg-[#16b3ac] text-white',
            'bg-emerald-600 text-white',
            'bg-teal-600 text-white',
            'bg-sky-700 text-white',
            'bg-indigo-600 text-white',
            'bg-purple-600 text-white',
        ];

        $adminIds = $adminUsers->pluck('id')->filter()->values()->all();
        $docStatsByAdmin = collect();
        $verifiedDocsByAdmin = collect();
        $skpCountsByAdmin = collect();
        $perfStatsByAdmin = collect();

        $scopedBranchId = ($authScope === \App\Domain\Services\AccessScopeService::SCOPE_BRANCH)
            ? ($authUser?->branch_id ?: '__unassigned_branch__')
            : null;

        if (!empty($adminIds)) {
            $docStatsByAdmin = DB::table('doctors')
                ->whereNull('deleted_at')
                ->when($scopedBranchId, fn ($q) => $q->where('branch_id', $scopedBranchId))
                ->whereIn('assigned_pic_id', $adminIds)
                ->groupBy('assigned_pic_id')
                ->selectRaw("
                    assigned_pic_id,
                    COUNT(*) as total_docs,
                    SUM(CASE WHEN status = 'COMPLETE' THEN 1 ELSE 0 END) as complete_docs
                ")
                ->get()
                ->keyBy('assigned_pic_id');

            $verifiedDocsByAdmin = DB::table('doctor_documents')
                ->when($scopedBranchId, function ($q) use ($scopedBranchId) {
                    $q->join('doctors as dd_doc', 'doctor_documents.doctor_id', '=', 'dd_doc.id')
                        ->whereNull('dd_doc.deleted_at')
                        ->where('dd_doc.branch_id', $scopedBranchId);
                })
                ->whereNull('doctor_documents.deleted_at')
                ->whereIn('doctor_documents.verified_by_user_id', $adminIds)
                ->where('doctor_documents.is_verified', 1)
                ->groupBy('doctor_documents.verified_by_user_id')
                ->selectRaw('doctor_documents.verified_by_user_id, COUNT(*) as cnt')
                ->pluck('cnt', 'verified_by_user_id');

            $skpCountsByAdmin = DB::table('skp_entries')
                ->when($scopedBranchId, function ($q) use ($scopedBranchId) {
                    $q->join('doctors as se_doc', 'skp_entries.doctor_id', '=', 'se_doc.id')
                        ->whereNull('se_doc.deleted_at')
                        ->where('se_doc.branch_id', $scopedBranchId);
                })
                ->whereIn('skp_entries.verified_by_user_id', $adminIds)
                ->whereIn('skp_entries.status', ['DONE', 'REJECTED'])
                ->groupBy('skp_entries.verified_by_user_id')
                ->selectRaw("
                    skp_entries.verified_by_user_id,
                    SUM(CASE WHEN skp_entries.status = 'DONE' THEN 1 ELSE 0 END) as verified_cnt,
                    SUM(CASE WHEN skp_entries.status = 'REJECTED' THEN 1 ELSE 0 END) as rejected_cnt
                ")
                ->get()
                ->keyBy('verified_by_user_id');

            $perfStatsByAdmin = DB::table('verifier_performance_logs')
                ->when($scopedBranchId, function ($q) use ($scopedBranchId) {
                    $q->join('doctors as vp_doc', 'verifier_performance_logs.doctor_id', '=', 'vp_doc.id')
                        ->whereNull('vp_doc.deleted_at')
                        ->where('vp_doc.branch_id', $scopedBranchId);
                })
                ->whereIn('verifier_performance_logs.verifier_user_id', $adminIds)
                ->where('verifier_performance_logs.turnaround_time_seconds', '>', 0)
                ->groupBy('verifier_performance_logs.verifier_user_id')
                ->selectRaw('
                    verifier_performance_logs.verifier_user_id,
                    COUNT(*) as total_logs,
                    AVG(verifier_performance_logs.turnaround_time_seconds) as avg_turnaround
                ')
                ->get()
                ->keyBy('verifier_user_id');
        }

        foreach ($adminUsers as $idx => $admin) {
            // 1. Ambil metrik dokter binaan hasil agregasi GROUP BY
            $docStats = $docStatsByAdmin->get($admin->id);
            $totalDocs = (int) ($docStats->total_docs ?? 0);
            $completeDocs = (int) ($docStats->complete_docs ?? 0);
            $complianceRate = $totalDocs > 0 ? round(($completeDocs / $totalDocs) * 100, 1) : 0.0;

            // 2. Ambil jumlah berkas diverifikasi dari doctor_documents & skp_entries hasil GROUP BY
            $verifiedDocsCount = (int) ($verifiedDocsByAdmin->get($admin->id) ?? 0);
            $skpCounts = $skpCountsByAdmin->get($admin->id);
            $verifiedSkpCount = (int) ($skpCounts->verified_cnt ?? 0);
            $rejectedSkpCount = (int) ($skpCounts->rejected_cnt ?? 0);

            // Hindari double-counting jika admin memverifikasi dokumen & entri SKP secara bersamaan
            $totalDbActions = max($verifiedDocsCount, $verifiedSkpCount) + $rejectedSkpCount;

            // 3. Ambil performa SLA hasil agregasi GROUP BY verifier_performance_logs
            $perfStats = $perfStatsByAdmin->get($admin->id);
            $logsCount = (int) ($perfStats->total_logs ?? 0);
            $processedDocs = max($totalDbActions, $logsCount);

            // Perhitungan rata-rata SLA dalam jam (berdasarkan data riil log verifikasi)
            $rawAvgSeconds = ($perfStats && $perfStats->avg_turnaround && $perfStats->avg_turnaround > 0)
                ? (float) $perfStats->avg_turnaround
                : 0.0;
            $avgHoursExact = $rawAvgSeconds > 0 ? ($rawAvgSeconds / 3600) : 0.0;
            $avgTurnaroundHours = $rawAvgSeconds > 0
                ? round($avgHoursExact, 1)
                : 0.0;

            // 4. Akurasi & penolakan berkas dari data riil
            $totalEvaluated = $verifiedSkpCount + $rejectedSkpCount;
            if ($totalEvaluated > 0) {
                $approvalRate = round(($verifiedSkpCount / $totalEvaluated) * 100, 1);
                $rejections = $rejectedSkpCount;
            } else {
                $approvalRate = 0.0;
                $rejections = 0;
            }

            // 5. Formula Skor RULES.md #6.2:
            // Score = (SLA * 0.35) + (Accuracy * 0.30) + (Volume * 0.20) + (Compliance * 0.15)
            // Gunakan $rawAvgSeconds > 0 agar admin sangat cepat (< 180s -> 0.0 jam) tidak terkena penalti skor 0
            $slaScore = $rawAvgSeconds > 0 ? max(0, min(100, (1 - ($avgHoursExact / 24)) * 100)) : 0;
            $volScore = min(100, ($totalDocs / 40) * 100);
            $overallScore = round(($slaScore * 0.35) + ($approvalRate * 0.30) + ($volScore * 0.20) + ($complianceRate * 0.15));

            $tier = 'Good Performer';
            $tierBadgeClass = 'bg-emerald-50 text-emerald-800 border-emerald-200';
            if ($overallScore >= 85) {
                $tier = 'Top Performer 🌟';
                $tierBadgeClass = 'bg-emerald-100 text-[#16b3ac] border-emerald-300';
            } elseif ($overallScore < 75) {
                $tier = 'Needs Attention ⚠️';
                $tierBadgeClass = 'bg-amber-50 text-amber-800 border-amber-200';
            }

            // Inisial avatar
            $cleanName = trim(preg_replace('/\(.*?\)/', '', $admin->full_name));
            $words = array_values(array_filter(explode(' ', $cleanName)));
            $avatar = strtoupper(substr($words[0] ?? 'A', 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : (strlen($words[0] ?? '') > 1 ? substr($words[0], 1, 1) : '')));
            $avatarBg = $colorPalette[$idx % count($colorPalette)];

            // Status kapasitas beban kerja (Rekomendasi 35-40 dokter)
            if ($totalDocs >= 42) {
                $workloadStatus = 'Overload (' . round(($totalDocs / 40) * 100) . '%)';
                $workloadClass = 'bg-rose-50 text-rose-700 border-rose-200';
            } elseif ($totalDocs >= 35) {
                $workloadStatus = 'Ideal (' . round(($totalDocs / 40) * 100) . '%)';
                $workloadClass = 'bg-emerald-50 text-[#16b3ac] border-emerald-200';
            } elseif ($totalDocs > 0) {
                $workloadStatus = 'Under Capacity (' . round(($totalDocs / 40) * 100) . '%)';
                $workloadClass = 'bg-sky-50 text-sky-700 border-sky-200';
            } else {
                $workloadStatus = 'Kapasitas Longgar (0%)';
                $workloadClass = 'bg-slate-50 text-slate-500 border-slate-200';
            }

            $adminsData[] = [
                'id' => (string) $admin->id,
                'name' => $cleanName,
                'displayName' => $words[0] ?? $cleanName,
                'avatar' => $avatar,
                'avatarBg' => $avatarBg,
                'initials' => $avatar,
                'role' => 'Admin POGI',
                'doctorCount' => $totalDocs,
                'completeCount' => $completeDocs,
                'complianceRate' => $complianceRate,
                'processedDocs' => $processedDocs,
                'avgSla' => $avgTurnaroundHours,
                'approvalRate' => $approvalRate,
                'rejections' => $rejections,
                'overallScore' => $overallScore,
                'tier' => $tier,
                'tierBadgeClass' => $tierBadgeClass,
                'workloadStatus' => $workloadStatus,
                'workloadClass' => $workloadClass,
            ];

            $totalProcessedTeam += $processedDocs;
            $totalAssignedTeam += $totalDocs;
            $totalCompleteTeam += $completeDocs;
            $sumSla += $avgTurnaroundHours;
            $sumApproval += $approvalRate;
        }

        // Urutkan leaderboard dari overallScore tertinggi ke terendah
        usort($adminsData, fn($a, $b) => $b['overallScore'] <=> $a['overallScore']);

        // Hitung total dokter binaan sesuai cakupan peran
        $totalNationalDocsQuery = DB::table('doctors')->whereNull('deleted_at');
        $scopeService->applyDoctorQueryScope($totalNationalDocsQuery, $authUser);
        $totalNationalDocs = $totalNationalDocsQuery->count();

        $totalNationalCompleteQuery = DB::table('doctors')->where('status', 'COMPLETE')->whereNull('deleted_at');
        $scopeService->applyDoctorQueryScope($totalNationalCompleteQuery, $authUser);
        $totalNationalComplete = $totalNationalCompleteQuery->count();

        $activeAdmins = collect($adminsData)->filter(fn ($a) => ($a['processedDocs'] ?? 0) > 0);
        $activeAdminCount = max(1, $activeAdmins->count() ?: count($adminsData));
        $effectiveAssignedDocs = $totalAssignedTeam ?: $totalNationalDocs;
        $effectiveCompleteDocs = $totalCompleteTeam ?: $totalNationalComplete;

        $teamSummary = [
            'avgTeamSla' => round($sumSla / $activeAdminCount, 1),
            'avgTeamApproval' => round($sumApproval / $activeAdminCount, 1),
            'totalProcessedDocs' => $totalProcessedTeam,
            'totalAssignedDocs' => $effectiveAssignedDocs,
            'totalCompleteDocs' => $effectiveCompleteDocs,
            'teamComplianceRate' => $effectiveAssignedDocs > 0 ? round(($effectiveCompleteDocs / $effectiveAssignedDocs) * 100, 1) : 0,
        ];

        $pogiAdminIds = $adminUsers->pluck('id')->filter()->values()->toArray();

        $doctorsQuery = DB::table('doctors')
            ->leftJoin('pogi_branches', 'doctors.branch_id', '=', 'pogi_branches.id')
            ->leftJoin('institutions', 'doctors.primary_institution_id', '=', 'institutions.id')
            ->leftJoin('users as pic', 'doctors.assigned_pic_id', '=', 'pic.id')
            ->leftJoin('doctor_skp_periods as period', function ($join) {
                $join->on('doctors.id', '=', 'period.doctor_id')
                     ->where('period.is_active', true);
            })
            ->whereNull('doctors.deleted_at')
            ->select(
                'doctors.id',
                'doctors.full_name as name',
                'doctors.str_number as strNumber',
                'institutions.name as hospital',
                'doctors.status',
                'doctors.assigned_pic_id as assignedPicId',
                'pic.full_name as assignedTo',
                DB::raw('COALESCE(period.achieved_total_credits, 0) as q4Credits')
            );

        $scopeService->applyDoctorQueryScope($doctorsQuery, $authUser, 'doctors');
        if (!empty($pogiAdminIds)) {
            $doctorsQuery->whereIn('doctors.assigned_pic_id', $pogiAdminIds);
        } elseif ($authScope !== \App\Domain\Services\AccessScopeService::SCOPE_NATIONAL) {
            $doctorsQuery->whereRaw('1 = 0');
        }

        $doctors = $doctorsQuery->limit(max(50, (int) config('app.ssr_doctor_limit', 500)))->get();

        $activities = collect();

        if (!empty($pogiAdminIds)) {
            $auditRowsQuery = DB::table('audit_logs')
                ->join('users', 'audit_logs.user_id', '=', 'users.id')
                ->whereIn('audit_logs.user_id', $pogiAdminIds);
            if ($scopedBranchId) {
                $auditRowsQuery->whereIn('audit_logs.entity_id', function ($sub) use ($scopedBranchId) {
                    $sub->select('id')->from('doctors')
                        ->whereNull('deleted_at')
                        ->where('branch_id', $scopedBranchId);
                });
            }
            $auditRows = $auditRowsQuery
                ->select(
                    'audit_logs.id',
                    'audit_logs.user_id as actor_id',
                    'audit_logs.action',
                    'audit_logs.entity_name',
                    'audit_logs.new_values',
                    'audit_logs.created_at',
                    'users.full_name as actor'
                )
                ->orderBy('audit_logs.created_at', 'desc')
                ->limit(100)
                ->get();

            foreach ($auditRows as $act) {
                $parsed = null;
                if ($act->new_values) {
                    $decoded = json_decode((string) $act->new_values, true);
                    if (is_array($decoded)) {
                        $parsed = $decoded;
                    }
                }

                $actionUpper = strtoupper((string) ($act->action ?? ''));
                $actionLabel = match ($actionUpper) {
                    'VERIFY_DOCTOR_CREDITS' => 'Verifikasi Kredit SKP',
                    'APPROVE_CREDITS' => 'Persetujuan Kredit SKP',
                    'REJECT_CREDITS' => 'Penolakan Kredit SKP',
                    'UPLOAD_DOCUMENT' => 'Unggah Dokumen Bukti',
                    'UPDATE_DOC_STATUS' => 'Pembaruan Status Dokumen',
                    'KEMENKES_PORTAL_ACCESS' => 'Akses Portal SATUSEHAT',
                    'SEND_FOLLOW_UP_NOTIFICATION' => 'Kirim Notifikasi Follow-Up',
                    default => $act->action,
                };

                $detailsText = (string) ($act->entity_name ?: 'Aktivitas Kredensial');
                if ($parsed) {
                    if (!empty($parsed['message'])) {
                        $detailsText = (string) $parsed['message'];
                    } elseif (!empty($parsed['doctor_name']) && isset($parsed['total_credits'])) {
                        $detailsText = "{$parsed['doctor_name']} — Total: {$parsed['total_credits']} SKP";
                    } elseif (!empty($parsed['filename'])) {
                        $detailsText = "Berkas: {$parsed['filename']}" . (!empty($parsed['status']) ? " ({$parsed['status']})" : '');
                    } elseif (!empty($parsed['event'])) {
                        $detailsText = (string) $parsed['event'];
                    }
                }

                $activities->push((object) [
                    'id' => (string) $act->id,
                    'actorId' => (string) $act->actor_id,
                    'actor' => $act->actor,
                    'action' => $actionLabel,
                    'details' => $detailsText,
                    'timestamp' => $act->created_at ? Carbon::parse($act->created_at)->format('d M Y, H.i') : 'Baru saja',
                    'sortTs' => $act->created_at ? Carbon::parse($act->created_at)->timestamp : 0,
                ]);
            }

            $perfRows = DB::table('verifier_performance_logs as v')
                ->join('users', 'v.verifier_user_id', '=', 'users.id')
                ->leftJoin('doctors', 'v.doctor_id', '=', 'doctors.id')
                ->when($scopedBranchId, fn ($q) => $q->where('doctors.branch_id', $scopedBranchId))
                ->whereIn('v.verifier_user_id', $pogiAdminIds)
                ->select(
                    'v.id',
                    'v.verifier_user_id as actor_id',
                    'v.action_type',
                    'v.turnaround_time_seconds',
                    'v.created_at',
                    'users.full_name as actor',
                    'doctors.full_name as doctor_name'
                )
                ->orderBy('v.created_at', 'desc')
                ->limit(100)
                ->get();

            foreach ($perfRows as $pLog) {
                $actionUpper = strtoupper((string) ($pLog->action_type ?? ''));
                $actionLabel = match ($actionUpper) {
                    'DOCUMENT_VERIFIED' => 'Verifikasi Dokumen Dokter',
                    'VERIFIED', 'APPROVED' => 'Verifikasi Kredit SKP',
                    'REJECTED' => 'Penolakan Berkas SKP',
                    'KEMENKES_ACCESS' => 'Akses Portal SATUSEHAT',
                    default => $pLog->action_type ?: 'Aktivitas Verifikator',
                };

                $slaMins = $pLog->turnaround_time_seconds > 0
                    ? ' (SLA: ' . max(1, (int) round($pLog->turnaround_time_seconds / 60)) . ' mnt)'
                    : '';
                $detailsText = ($pLog->doctor_name ? "Dokter: {$pLog->doctor_name}" : 'Portofolio Dokter') . $slaMins;

                $activities->push((object) [
                    'id' => 'perf-' . $pLog->id,
                    'actorId' => (string) $pLog->actor_id,
                    'actor' => $pLog->actor,
                    'action' => $actionLabel,
                    'details' => $detailsText,
                    'timestamp' => $pLog->created_at ? Carbon::parse($pLog->created_at)->format('d M Y, H.i') : 'Baru saja',
                    'sortTs' => $pLog->created_at ? Carbon::parse($pLog->created_at)->timestamp : 0,
                ]);
            }

            $activities = $activities
                ->sortByDesc('sortTs')
                ->values();
        }

        return view('admin-performance', [
            'admins' => $adminsData,
            'summary' => $teamSummary,
            'doctors' => $doctors,
            'activities' => $activities,
        ]);
    }
}
