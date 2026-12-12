<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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
        if ($year < 2020 || $year > 2100 || $month < 1 || $month > 12) {
            $this->error("Parameter periode cutoff tidak valid ({$year}-{$month}).");
            return self::FAILURE;
        }

        $alreadyLocked = false;
        $savedDisk = null;
        $savedFile = null;
        try {
        DB::transaction(function () use ($year, $month, $now, &$alreadyLocked, &$totalDoctors, &$completeDoctors, &$complianceRate, &$savedDisk, &$savedFile) {
            $exists = DB::table('monthly_cutoff_snapshots')
                ->where('period_year', $year)
                ->where('period_month', $month)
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
            $reportFile = sprintf('reports/monthly/monthly_report_pogi_%04d_%02d.pdf', $year, $month);
            $cutoffTimestamp = Carbon::create($year, $month, 1, 0, 0, 0, 'Asia/Jakarta')->endOfMonth()->setTime(23, 59, 0);
            $pdfBytes = $this->renderSnapshotPdf($year, $month, $cutoffTimestamp, $totalDoctors, $completeDoctors, $incompleteDoctors, $totalVerifiedSkp, $totalPendingSkp);
            $disk = Storage::disk(config('filesystems.default'));
            if (!$disk->put($reportFile, $pdfBytes)) {
                throw new \RuntimeException('PDF cutoff tidak dapat disimpan; snapshot tidak dikunci.');
            }
            $savedDisk = $disk;
            $savedFile = $reportFile;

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
                'pdf_storage_key' => $reportFile,
                'pdf_sha256' => hash('sha256', $pdfBytes),
                'pdf_file_size_bytes' => strlen($pdfBytes),
                'is_locked' => true,
                'generated_by_user_id' => null,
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
        } catch (\Throwable $e) {
            if ($savedDisk && $savedFile) {
                try {
                    $savedDisk->delete($savedFile);
                } catch (\Throwable) {
                    // Non-fatal cleanup error
                }
            }
            throw $e;
        }

        if ($alreadyLocked) {
            $this->info("Snapshot cutoff {$year}-{$month} sudah terkunci.");
            return self::SUCCESS;
        }

        $this->info("Monthly cutoff {$year}-{$month} selesai & terkunci ({$completeDoctors}/{$totalDoctors} dokter Complete).");
        return self::SUCCESS;
    }

    /** Create a small, valid one-page PDF containing the immutable cutoff totals. */
    private function renderSnapshotPdf(
        int $year,
        int $month,
        Carbon $cutoffTimestamp,
        int $totalDoctors,
        int $completeDoctors,
        int $incompleteDoctors,
        float $totalVerifiedSkp,
        float $totalPendingSkp
    ): string {
        $lines = [
            'POGI SKP TRACKER - MONTHLY CUTOFF REPORT',
            sprintf('Period: %04d-%02d', $year, $month),
            'Cutoff: ' . $cutoffTimestamp->format('Y-m-d H:i:s T'),
            'Doctors monitored: ' . $totalDoctors,
            'Complete: ' . $completeDoctors,
            'Incomplete: ' . $incompleteDoctors,
            'Verified SKP: ' . number_format($totalVerifiedSkp, 2, '.', ''),
            'Pending SKP: ' . number_format($totalPendingSkp, 2, '.', ''),
        ];

        $content = "BT\n/F1 16 Tf\n50 780 Td\n(" . $this->pdfEscape(array_shift($lines)) . ") Tj\n/F1 11 Tf\n";
        foreach ($lines as $line) {
            $content .= "0 -24 Td\n(" . $this->pdfEscape($line) . ") Tj\n";
        }
        $content .= "ET\n";

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . "endstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1) . " 0 obj\n" . $object . "\nendobj\n";
        }
        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf('%010d 00000 n ', $offset) . "\n";
        }
        $pdf .= 'trailer << /Size ' . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xrefOffset . "\n%%EOF\n";

        return $pdf;
    }

    private function pdfEscape(string $value): string
    {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        $safe = $ascii === false ? $value : $ascii;
        $safe = preg_replace('/[^\\x20-\\x7E]/', '', $safe) ?? '';

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $safe);
    }
}
