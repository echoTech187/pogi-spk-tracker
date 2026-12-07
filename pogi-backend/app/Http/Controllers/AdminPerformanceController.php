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
        $authRole = $authUser?->role instanceof \App\Domain\Entities\SystemRole
            ? $authUser->role->value
            : strtoupper((string) ($authUser?->role ?? ''));

        // Ambil personil admin operasional ADMIN_POGI (untuk ADMIN_POGI, batasi hanya profil dirinya sendiri)
        $adminUsersQuery = DB::table('users')
            ->whereNull('deleted_at')
            ->where('is_active', true)
            ->whereIn('role', ['ADMIN_POGI', 'Admin POGI'])
            ->orderBy('full_name');
        if ($authRole === 'ADMIN_POGI' && $authUser) {
            $adminUsersQuery->where('id', $authUser->id);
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

        foreach ($adminUsers as $idx => $admin) {
            // 1. Hitung dokter binaan di bawah admin ini dari tabel doctors
            $docStatsQuery = DB::table('doctors')->whereNull('deleted_at');
            $docStatsQuery->where('assigned_pic_id', $admin->id);

            $docStats = $docStatsQuery->selectRaw('
                    COUNT(*) as total_docs,
                    SUM(CASE WHEN status = "COMPLETE" THEN 1 ELSE 0 END) as complete_docs
                ')->first();

            $totalDocs = (int) ($docStats->total_docs ?? 0);
            $completeDocs = (int) ($docStats->complete_docs ?? 0);
            $complianceRate = $totalDocs > 0 ? round(($completeDocs / $totalDocs) * 100, 1) : 0.0;

            // 2. Hitung jumlah berkas diverifikasi secara riil dari doctor_documents & skp_entries
            $verifiedDocsCount = DB::table('doctor_documents')
                ->where('verified_by_user_id', $admin->id)
                ->where('is_verified', 1)
                ->count();

            $verifiedSkpCount = DB::table('skp_entries')
                ->where('verified_by_user_id', $admin->id)
                ->where('status', 'DONE')
                ->count();

            $rejectedSkpCount = DB::table('skp_entries')
                ->where('verified_by_user_id', $admin->id)
                ->where('status', 'REJECTED')
                ->count();

            $totalDbActions = $verifiedDocsCount + $verifiedSkpCount + $rejectedSkpCount;

            // 3. Hitung performa SLA dari verifier_performance_logs
            $perfStats = DB::table('verifier_performance_logs')
                ->where('verifier_user_id', $admin->id)
                ->where('turnaround_time_seconds', '>', 0)
                ->selectRaw('
                    COUNT(*) as total_logs,
                    AVG(turnaround_time_seconds) as avg_turnaround
                ')
                ->first();

            $logsCount = (int) ($perfStats->total_logs ?? 0);
            $processedDocs = max($totalDbActions, $logsCount);

            // Perhitungan rata-rata SLA dalam jam (berdasarkan data riil log verifikasi)
            $avgTurnaroundHours = ($perfStats && $perfStats->avg_turnaround && $perfStats->avg_turnaround > 0)
                ? round($perfStats->avg_turnaround / 3600, 1)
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
            $slaScore = $avgTurnaroundHours > 0 ? max(0, min(100, (1 - ($avgTurnaroundHours / 24)) * 100)) : 0;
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

        // Hitung total dokter binaan khusus tim Admin POGI
        $totalNationalDocs = DB::table('doctors')
            ->whereNull('deleted_at')
            ->when($authRole === 'ADMIN_POGI' && $authUser, fn ($q) => $q->where('assigned_pic_id', $authUser->id))
            ->count();
        $totalNationalComplete = DB::table('doctors')
            ->where('status', 'COMPLETE')
            ->whereNull('deleted_at')
            ->when($authRole === 'ADMIN_POGI' && $authUser, fn ($q) => $q->where('assigned_pic_id', $authUser->id))
            ->count();

        $adminCount = max(1, count($adminsData));
        $effectiveAssignedDocs = $totalAssignedTeam ?: $totalNationalDocs;
        $effectiveCompleteDocs = $totalCompleteTeam ?: $totalNationalComplete;

        $teamSummary = [
            'avgTeamSla' => round($sumSla / $adminCount, 1),
            'avgTeamApproval' => round($sumApproval / $adminCount, 1),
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

        if (!empty($pogiAdminIds)) {
            $doctorsQuery->whereIn('doctors.assigned_pic_id', $pogiAdminIds);
        } elseif ($authRole === 'ADMIN_POGI') {
            $doctorsQuery->whereRaw('1 = 0');
        }

        $doctors = $doctorsQuery->get();

        $activities = collect();

        if (!empty($pogiAdminIds)) {
            $auditRows = DB::table('audit_logs')
                ->join('users', 'audit_logs.user_id', '=', 'users.id')
                ->whereIn('audit_logs.user_id', $pogiAdminIds)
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
