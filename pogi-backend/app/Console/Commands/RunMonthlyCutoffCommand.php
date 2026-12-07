<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RunMonthlyCutoffCommand extends Command
{
    protected $signature = 'pogi:monthly-cutoff {--year=} {--month=}';
    protected $description = 'Eksekusi Monthly Cutoff Snapshot setiap akhir bulan pukul 23:59 WIB';

    public function handle(): int
    {
        $now = Carbon::now('Asia/Jakarta');
        $year = (int) ($this->option('year') ?: $now->year);
        $month = (int) ($this->option('month') ?: $now->month);

        $alreadyLocked = false;
        DB::transaction(function () use ($year, $month, $now, &$alreadyLocked, &$totalDoctors, &$completeDoctors, &$complianceRate) {
            $exists = DB::table('monthly_cutoff_snapshots')
                ->where('period_year', $year)
                ->where('period_month', $month)
                ->where('is_locked', true)
                ->lockForUpdate()
                ->exists();

            if ($exists) {
                $alreadyLocked = true;
                return;
            }

            $totalDoctors = DB::table('doctors')->whereNull('deleted_at')->count();
            $completeDoctors = DB::table('doctors')->whereNull('deleted_at')->where('status', 'COMPLETE')->count();
            $incompleteDoctors = max(0, $totalDoctors - $completeDoctors);
            $complianceRate = $totalDoctors > 0 ? round(($completeDoctors / $totalDoctors) * 100, 2) : 0;

            $totalVerifiedSkp = (float) DB::table('doctor_skp_periods')
                ->join('doctors', 'doctor_skp_periods.doctor_id', '=', 'doctors.id')
                ->whereNull('doctors.deleted_at')
                ->where('doctor_skp_periods.is_active', true)
                ->sum('doctor_skp_periods.achieved_total_credits');

            $totalPendingSkp = (float) DB::table('skp_entries')
                ->join('doctors', 'skp_entries.doctor_id', '=', 'doctors.id')
                ->whereNull('doctors.deleted_at')
                ->whereIn('skp_entries.status', ['SUBMITTED', 'PENDING'])
                ->whereExists(function ($sub) {
                    $sub->select(DB::raw(1))
                        ->from('doctor_documents as dd')
                        ->whereColumn('dd.skp_entry_id', 'skp_entries.id')
                        ->whereNull('dd.deleted_at');
                })
                ->sum('skp_entries.credit_amount');

            $snapshotId = (string) Str::uuid();
            $reportFile = sprintf('monthly_report_pogi_%04d_%02d.pdf', $year, $month);
            $cutoffTimestamp = Carbon::create($year, $month, 1, 0, 0, 0, 'Asia/Jakarta')->endOfMonth()->setTime(23, 59, 0);

            DB::table('monthly_cutoff_snapshots')->insert([
                'id' => $snapshotId,
                'period_year' => $year,
                'period_month' => $month,
                'cutoff_timestamp' => $cutoffTimestamp,
                'total_doctors_monitored' => $totalDoctors,
                'total_complete_doctors' => $completeDoctors,
                'total_incomplete_doctors' => $incompleteDoctors,
                'total_skp_verified' => $totalVerifiedSkp,
                'total_skp_pending' => $totalPendingSkp,
                'pdf_storage_key' => "pogi-medcred-vault/reports/{$reportFile}",
                'pdf_sha256' => hash('sha256', "{$snapshotId}|{$year}|{$month}|{$totalDoctors}|{$completeDoctors}"),
                'pdf_file_size_bytes' => 0,
                'is_locked' => true,
                'generated_by_user_id' => DB::table('users')->whereNull('deleted_at')->where('role', 'SUPER_ADMIN')->value('id'),
                'created_at' => $now,
            ]);

            // Simpan detail per dokter secara bertahap (chunk) di dalam transaksi yang sama
            DB::table('doctors')
                ->whereNull('doctors.deleted_at')
                ->leftJoin('doctor_skp_periods as p', function ($j) {
                    $j->on('doctors.id', '=', 'p.doctor_id')->where('p.is_active', true);
                })
                ->select(
                    'doctors.id as doctor_id',
                    'doctors.branch_id',
                    'doctors.status',
                    DB::raw('COALESCE(p.achieved_total_credits, 0) as total_credits'),
                    DB::raw('COALESCE(p.achieved_pembelajaran_credits, 0) as pembelajaran_credits'),
                    DB::raw('COALESCE(p.achieved_pelayanan_credits, 0) as pelayanan_credits'),
                    DB::raw('COALESCE(p.achieved_pengabdian_credits, 0) as pengabdian_credits')
                )
                ->orderBy('doctors.id')
                ->chunkById(250, function ($chunkDocs) use ($snapshotId) {
                    $detailRows = [];
                    foreach ($chunkDocs as $doc) {
                        $detailRows[] = [
                            'id' => (string) Str::uuid(),
                            'snapshot_id' => $snapshotId,
                            'doctor_id' => $doc->doctor_id,
                            'branch_id' => $doc->branch_id,
                            'total_achieved_credits' => (float) $doc->total_credits,
                            'status' => $doc->status ?: 'INCOMPLETE',
                            'pembelajaran_credits' => (float) $doc->pembelajaran_credits,
                            'pelayanan_credits' => (float) $doc->pelayanan_credits,
                            'pengabdian_credits' => (float) $doc->pengabdian_credits,
                        ];
                    }
                    if (!empty($detailRows)) {
                        DB::table('monthly_doctor_cutoff_details')->insert($detailRows);
                    }
                }, 'doctors.id', 'doctor_id');

            DB::table('audit_logs')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => null,
                'action' => 'CRON_MONTHLY_CUTOFF',
                'entity_name' => 'monthly_cutoff_snapshots',
                'entity_id' => $snapshotId,
                'new_values' => json_encode([
                    'message' => "Monthly Cutoff {$year}-{$month} terkunci: {$completeDoctors}/{$totalDoctors} Complete ({$complianceRate}%).",
                ]),
                'user_agent' => 'Laravel Scheduler (pogi:monthly-cutoff)',
                'created_at' => $now,
            ]);
        });

        if ($alreadyLocked) {
            $this->info("Snapshot cutoff {$year}-{$month} sudah terkunci.");
            return self::SUCCESS;
        }

        $this->info("Monthly cutoff {$year}-{$month} selesai & terkunci ({$completeDoctors}/{$totalDoctors} dokter Complete).");
        return self::SUCCESS;
    }
}
