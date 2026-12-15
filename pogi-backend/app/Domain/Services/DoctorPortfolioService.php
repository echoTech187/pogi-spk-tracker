<?php

namespace App\Domain\Services;

use App\Models\SkpRegulationSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DoctorPortfolioService
{
    public function recalculateSkpState(string $id, Carbon $now): array
    {
        $activePeriod = DB::table('doctor_skp_periods')
            ->where('doctor_id', $id)
            ->where('is_active', true)
            ->first();

        $applyPeriodFilter = function ($query) use ($activePeriod) {
            if ($activePeriod) {
                $query->where(function ($sub) use ($activePeriod) {
                    $sub->where('period_id', $activePeriod->id);
                    if ((int) ($activePeriod->cycle_number ?? 1) === 1) {
                        $sub->orWhereNull('period_id');
                    }
                });
            }
            return $query;
        };

        $pelayananSum = (float) $applyPeriodFilter(
            DB::table('skp_entries')
                ->where('doctor_id', $id)
                ->whereIn('status', ['DONE', 'VERIFIED'])
                ->where('domain', 'like', '%PELAYANAN%')
        )->sum('credit_amount');

        $pengabdianSum = (float) $applyPeriodFilter(
            DB::table('skp_entries')
                ->where('doctor_id', $id)
                ->whereIn('status', ['DONE', 'VERIFIED'])
                ->where('domain', 'like', '%PENGABDIAN%')
        )->sum('credit_amount');

        $pembelajaranSum = (float) $applyPeriodFilter(
            DB::table('skp_entries')
                ->where('doctor_id', $id)
                ->whereIn('status', ['DONE', 'VERIFIED'])
                ->where('domain', 'like', '%PEMBELAJARAN%')
        )->sum('credit_amount');

        $pendingSum = (float) $applyPeriodFilter(
            DB::table('skp_entries')
                ->where('doctor_id', $id)
                ->whereIn('status', ['PENDING', 'SUBMITTED'])
                ->whereExists(function ($sub) {
                    $sub->select(DB::raw(1))
                        ->from('doctor_documents')
                        ->whereColumn('doctor_documents.skp_entry_id', 'skp_entries.id')
                        ->whereNull('doctor_documents.deleted_at');
                })
        )->sum('credit_amount');

        $totalSum = $pelayananSum + $pengabdianSum + $pembelajaranSum;
        $doctorTier = $this->resolveDoctorRegulationTier($id);
        $regSettings = SkpRegulationSetting::getActiveSettings($doctorTier);
        $countedTotal = $regSettings->effectiveTotalCredits($pelayananSum, $pembelajaranSum, $pengabdianSum);
        $isPeriodComplete = SkpEvaluator::isCompositionComplete($pelayananSum, $pembelajaranSum, $pengabdianSum, $pendingSum, $regSettings);

        DB::table('doctor_skp_periods')
            ->where('doctor_id', $id)
            ->where('is_active', true)
            ->update([
                'achieved_pelayanan_credits' => $pelayananSum,
                'achieved_pengabdian_credits' => $pengabdianSum,
                'achieved_pembelajaran_credits' => $pembelajaranSum,
                'achieved_total_credits' => $countedTotal,
                'is_completed' => $isPeriodComplete,
                'updated_at' => $now,
            ]);

        $newDocStatus = $isPeriodComplete ? 'COMPLETE' : 'INCOMPLETE';
        DB::table('doctors')
            ->where('id', $id)
            ->update([
                'status' => $newDocStatus,
                'dashboard_updated_at' => $now,
                'kemenkes_updated_at' => $now,
                'updated_at' => $now,
            ]);

        return [
            'doctorStatus' => $newDocStatus === 'COMPLETE' ? 'Complete' : 'Incomplete',
            'rawStatus' => $newDocStatus,
            'totalCredits' => $countedTotal,
            'rawTotalCredits' => $totalSum,
            'pendingCredits' => $pendingSum,
            'pelayanan' => $pelayananSum,
            'pengabdian' => $pengabdianSum,
            'pembelajaran' => $pembelajaranSum,
            'timestamp' => $now->format('d M Y, H.i') . ' WIB',
        ];
    }

    public function buildSnapshot(?object $doctorRow): array
    {
        $period = null;
        if ($doctorRow) {
            $period = DB::table('doctor_skp_periods')
                ->where('doctor_id', $doctorRow->id)
                ->where('is_active', true)
                ->first();
        }

        $regulationSettings = SkpRegulationSetting::getActiveSettings($doctorRow?->regulation_tier_code ?? null);
        $cycleYears = max(1, (int) ($regulationSettings->cycle_years ?? 5));

        $nowCarbon = Carbon::now();
        $startCarbon = $period && $period->start_date ? Carbon::parse($period->start_date) : $nowCarbon->copy()->subYears(2);
        $endCarbon = $period && $period->end_date ? Carbon::parse($period->end_date) : $startCarbon->copy()->addYears($cycleYears);

        $computeCycleYear = function ($rawDate) use ($startCarbon, $cycleYears): int {
            $parsed = $rawDate ? Carbon::parse($rawDate) : null;
            if (!$parsed || !$startCarbon || $parsed->lt($startCarbon)) {
                return 1;
            }
            return min($cycleYears, max(1, (int) floor($startCarbon->diffInMonths($parsed) / 12) + 1));
        };

        $applySnapshotPeriodScope = function ($query, string $col = 'period_id') use ($period) {
            if ($period) {
                $query->where(function ($sub) use ($period, $col) {
                    $sub->where($col, $period->id);
                    if ((int) ($period->cycle_number ?? 1) === 1) {
                        $sub->orWhereNull($col);
                    }
                });
            }
            return $query;
        };

        $documents = [];
        if ($doctorRow) {
            $rawDocQuery = DB::table('doctor_documents')
                ->leftJoin('skp_entries', 'doctor_documents.skp_entry_id', '=', 'skp_entries.id')
                ->where('doctor_documents.doctor_id', $doctorRow->id)
                ->whereNull('doctor_documents.deleted_at');
            if ($period) {
                $rawDocQuery->where(function ($sub) use ($period) {
                    $sub->where('skp_entries.period_id', $period->id);
                    if ((int) ($period->cycle_number ?? 1) === 1) {
                        $sub->orWhereNull('skp_entries.period_id');
                    }
                });
            }
            $rawDocRows = $rawDocQuery
                ->select(
                    'doctor_documents.*',
                    'skp_entries.domain',
                    'skp_entries.title as entry_title',
                    'skp_entries.credit_amount',
                    'skp_entries.status as entry_status',
                    'skp_entries.activity_date as entry_activity_date'
                )
                ->orderBy('doctor_documents.created_at', 'desc')
                ->get();

            $verifiedEntryMap = $rawDocRows
                ->filter(fn ($d) => !empty($d->is_verified) && !empty($d->skp_entry_id))
                ->pluck('id', 'skp_entry_id')
                ->all();

            $documents = $rawDocRows
                ->map(function ($doc) use ($computeCycleYear, $verifiedEntryMap) {
                    $status = 'NOT_SUBMITTED';
                    if ($doc->is_verified) {
                        $status = 'DONE';
                    } elseif ($doc->entry_status) {
                        $hasDifferentVerifiedSibling = strtoupper((string) $doc->entry_status) === 'DONE'
                            && !empty($doc->skp_entry_id)
                            && !empty($verifiedEntryMap[$doc->skp_entry_id])
                            && (string) $verifiedEntryMap[$doc->skp_entry_id] !== (string) $doc->id;
                        $status = $hasDifferentVerifiedSibling ? 'NOT_SUBMITTED' : $doc->entry_status;
                    }

                    $rawCat = strtoupper((string) ($doc->domain ?: ($doc->document_type ?: 'PEMBELAJARAN')));
                    $category = match (true) {
                        str_contains($rawCat, 'PELAYANAN') => 'Pelayanan',
                        str_contains($rawCat, 'PENGABDIAN') => 'Pengabdian',
                        str_contains($rawCat, 'ADMIN') => 'Administrasi',
                        default => 'Pembelajaran',
                    };

                    $internalDate = $doc->created_at ? Carbon::parse($doc->created_at)->format('d M Y, H.i') . ' WIB' : '-';
                    $kemenkesDate = $doc->verified_at
                        ? Carbon::parse($doc->verified_at)->format('d M Y, H.i') . ' WIB'
                        : ($doc->is_verified ? Carbon::parse($doc->created_at)->format('d M Y, H.i') . ' WIB' : 'Menunggu Sinkronisasi');
                    $cycleYear = $computeCycleYear($doc->entry_activity_date ?: $doc->created_at);
                    $createdShort = $doc->created_at ? Carbon::parse($doc->created_at)->format('d M Y') : '-';

                    return [
                        'id' => (string) $doc->id,
                        'skp_entry_id' => $doc->skp_entry_id ? (string) $doc->skp_entry_id : null,
                        'filename' => $doc->file_name,
                        'file_name' => $doc->file_name,
                        'name' => $doc->file_name,
                        'category' => $category,
                        'domain' => $category,
                        'cycle_year' => $cycleYear,
                        'skpValue' => (float) ($doc->credit_amount ?: 0),
                        'status' => $status,
                        'sync_status' => $status === 'DONE' ? 'TERVERIFIKASI' : ($status === 'REJECTED' ? 'DITOLAK' : 'MENUNGGU VERIFIKASI'),
                        'driveUrl' => $doc->google_drive_url,
                        'drive_url' => $doc->google_drive_url,
                        'size' => $doc->file_size_bytes ? round($doc->file_size_bytes / 1048576, 1) . ' MB' : ($doc->google_drive_url ? 'Tautan Google Drive' : '-'),
                        'uploadedInternal' => $internalDate,
                        'uploadedKemenkes' => $kemenkesDate,
                        'uploaded_at' => $createdShort,
                        'createdAt' => $createdShort,
                    ];
                })
                ->all();
        }

        $formattedEntries = [];
        if ($doctorRow) {
            $rawEntriesQuery = DB::table('skp_entries')
                ->where('doctor_id', $doctorRow->id);
            $applySnapshotPeriodScope($rawEntriesQuery, 'skp_entries.period_id');
            $rawEntries = $rawEntriesQuery
                ->orderBy('activity_date', 'desc')
                ->orderBy('created_at', 'desc')
                ->get();

            $entryDocMap = DB::table('doctor_documents')
                ->where('doctor_id', $doctorRow->id)
                ->whereNull('deleted_at')
                ->whereNotNull('skp_entry_id')
                ->pluck('id', 'skp_entry_id')
                ->all();

            $formattedEntries = $rawEntries->map(function ($e) use ($doctorRow, $entryDocMap, $startCarbon, $cycleYears) {
                $rawDomain = strtoupper((string) ($e->domain ?: 'PEMBELAJARAN'));
                $category = match (true) {
                    str_contains($rawDomain, 'PELAYANAN') => 'Pelayanan',
                    str_contains($rawDomain, 'PENGABDIAN') => 'Pengabdian',
                    default => 'Pembelajaran',
                };

                $rawStat = strtoupper($e->status ?: '');
                $isDone = in_array($rawStat, ['DONE', 'VERIFIED']);
                $isRejected = ($rawStat === 'REJECTED');
                $hasDoc = !empty($entryDocMap[$e->id]);

                $isPending = !$isDone && !$isRejected && ($hasDoc || $rawStat === 'SUBMITTED' || $rawStat === 'PENDING');
                if ($rawStat === 'NOT_SUBMITTED' && !$hasDoc) {
                    $isPending = false;
                }

                $statusLabel = match (true) {
                    $isDone => '✓ Terverifikasi Kemenkes',
                    $isRejected => '✕ Ditolak',
                    $isPending => 'Menunggu Verifikasi',
                    default => 'Belum Ada Berkas',
                };

                $statusClass = match (true) {
                    $isDone => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                    $isRejected => 'bg-rose-50 text-rose-700 border border-rose-200',
                    $isPending => 'bg-amber-50 text-amber-700 border border-amber-200',
                    default => 'bg-slate-100 text-slate-600 border border-slate-200',
                };

                $actDate = $e->activity_date ? Carbon::parse($e->activity_date) : null;
                $cycleYear = 1;
                if ($actDate && $startCarbon) {
                    if ($actDate->lt($startCarbon)) {
                        $cycleYear = 1;
                    } else {
                        $diffMonths = $startCarbon->diffInMonths($actDate);
                        $cycleYear = min($cycleYears, max(1, (int) floor($diffMonths / 12) + 1));
                    }
                }

                return [
                    'id' => (string) $e->id,
                    'title' => $e->title,
                    'category' => $category,
                    'domain' => $category,
                    'date' => $e->activity_date ? Carbon::parse($e->activity_date)->format('d M Y') : '-',
                    'raw_date' => $e->activity_date,
                    'cycle_year' => $cycleYear,
                    'credit' => (float) ($e->credit_amount ?: 0),
                    'credits' => (float) ($e->credit_amount ?: 0),
                    'organizer' => ($doctorRow->institution_name ?? null) ?: 'PP POGI / RS Jejaring',
                    'status' => $isPending ? 'PENDING' : ($isDone ? 'DONE' : ($isRejected ? 'REJECTED' : 'NOT_SUBMITTED')),
                    'rawStatus' => $rawStat,
                    'statusLabel' => $statusLabel,
                    'statusClass' => $statusClass,
                    'has_document' => $hasDoc,
                    'eventId' => $e->event_id ? substr($e->event_id, 0, 8) : null,
                ];
            })->all();

            $pendingCreditsTotal = collect($formattedEntries)
                ->where('status', 'PENDING')
                ->where('has_document', true)
                ->sum('credit');

            $doctorRow->pending_credits = (float) $pendingCreditsTotal;
        }

        $targetTotal = (float) ($regulationSettings->target_total_credits ?: 160.0);
        $targetPel = (float) ($regulationSettings->target_pelayanan_credits ?: 96.0);
        $targetPeng = (float) ($regulationSettings->target_pengabdian_credits ?: 3.2);
        $targetPemb = (float) ($regulationSettings->target_pembelajaran_credits ?: 32.0);

        $achievedTotal = (float) ($period->achieved_total_credits ?? 0);
        $achPel = (float) ($period->achieved_pelayanan_credits ?? 0);
        $achPeng = (float) ($period->achieved_pengabdian_credits ?? 0);
        $achPemb = (float) ($period->achieved_pembelajaran_credits ?? 0);
        $countedTotal = $regulationSettings->effectiveTotalCredits($achPel, $achPemb, $achPeng);

        $totalCycleDays = max(1, $startCarbon->diffInDays($endCarbon));
        $elapsedDays = min($totalCycleDays, max(0, $startCarbon->diffInDays($nowCarbon)));
        $elapsedMonths = (int) round(min($cycleYears * 12, max(0, $startCarbon->diffInMonths($nowCarbon))));
        $pace = SkpEvaluator::calculateAnnualPace(
            $period?->start_date,
            $period?->end_date,
            $achievedTotal,
            $regulationSettings,
            $nowCarbon,
            $period
        );
        $currentCycleYear = $pace['current_year'];
        $yearRatio = $pace['year_ratio'];
        $yearTargetTotal = $pace['year_target_total'];
        $yearTargetPel = $pace['year_target_pel'];
        $yearTargetPemb = $pace['year_target_pemb'];
        $yearTargetPeng = $pace['year_target_peng'];

        $missingFileItems = [];
        $shortfallItems = [];
        $validDocCategories = collect($documents)
            ->filter(fn ($d) => strtoupper((string) ($d['status'] ?? '')) !== 'REJECTED')
            ->pluck('category')
            ->unique()
            ->all();

        $fmtShort = fn (float $v): string => rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.');

        if (!in_array('Pelayanan', $validDocCategories)) {
            $missingFileItems[] = [
                'code' => 'DOC-REQ-01',
                'name' => 'Logbook Pelayanan Klinis / Bedah Maternal',
                'domain' => 'Pelayanan',
                'isHardMissing' => true,
                'status' => 'Wajib Segera (Missing)',
                'statusBadgeClass' => 'bg-rose-50 text-rose-700 border-rose-200',
                'reason' => "Belum ada berkas logbook pelayanan untuk target Tahun ke-{$currentCycleYear} minimal " . $fmtShort($yearTargetPel) . " SKP (dari total {$fmtShort($targetPel)} SKP / 5 tahun).",
            ];
        } elseif ($achPel < $yearTargetPel) {
            $diffPel = round($yearTargetPel - $achPel, 1);
            $shortfallItems[] = [
                'code' => 'DOC-SKP-01',
                'name' => 'Tambahan Bukti Pelayanan Klinis (Kurang ' . $fmtShort($diffPel) . ' SKP)',
                'domain' => 'Pelayanan',
                'isHardMissing' => false,
                'shortfall' => $diffPel,
                'status' => 'Kurang SKP (' . $fmtShort($achPel) . '/' . $fmtShort($yearTargetPel) . ')',
                'statusBadgeClass' => 'bg-amber-50 text-amber-800 border-amber-200',
                'reason' => "Berkas sudah ada, namun kredit Pelayanan terverifikasi baru " . $fmtShort($achPel) . " dari target Tahun ke-{$currentCycleYear} minimal " . $fmtShort($yearTargetPel) . " SKP (5 tahun: {$fmtShort($targetPel)}–{$fmtShort($regulationSettings->max_pelayanan_credits)} SKP).",
            ];
        }

        if (!in_array('Pembelajaran', $validDocCategories)) {
            $missingFileItems[] = [
                'code' => 'DOC-REQ-02',
                'name' => 'Sertifikat PIT POGI / Simposium Terakreditasi',
                'domain' => 'Pembelajaran',
                'isHardMissing' => true,
                'status' => 'Wajib Segera (Missing)',
                'statusBadgeClass' => 'bg-rose-50 text-rose-700 border-rose-200',
                'reason' => "Belum ada bukti sertifikat simposium/workshop untuk target Tahun ke-{$currentCycleYear} minimal " . $fmtShort($yearTargetPemb) . " SKP (dari total {$fmtShort($targetPemb)} SKP / 5 tahun).",
            ];
        } elseif ($achPemb < $yearTargetPemb) {
            $diffPemb = round($yearTargetPemb - $achPemb, 1);
            $shortfallItems[] = [
                'code' => 'DOC-SKP-02',
                'name' => 'Tambahan Sertifikat Pembelajaran Ilmiah (Kurang ' . $fmtShort($diffPemb) . ' SKP)',
                'domain' => 'Pembelajaran',
                'isHardMissing' => false,
                'shortfall' => $diffPemb,
                'status' => 'Kurang SKP (' . $fmtShort($achPemb) . '/' . $fmtShort($yearTargetPemb) . ')',
                'statusBadgeClass' => 'bg-amber-50 text-amber-800 border-amber-200',
                'reason' => "Berkas sudah ada, namun kredit Pembelajaran terverifikasi baru " . $fmtShort($achPemb) . " dari target Tahun ke-{$currentCycleYear} minimal " . $fmtShort($yearTargetPemb) . " SKP (5 tahun: {$fmtShort($targetPemb)}–{$fmtShort($regulationSettings->max_pembelajaran_credits)} SKP).",
            ];
        }

        if (!in_array('Pengabdian', $validDocCategories)) {
            $missingFileItems[] = [
                'code' => 'DOC-REQ-03',
                'name' => 'Surat Tugas / Bukti Pengabdian Masyarakat',
                'domain' => 'Pengabdian',
                'isHardMissing' => true,
                'status' => 'Peringatan (Warning)',
                'statusBadgeClass' => 'bg-amber-50 text-amber-800 border-amber-200',
                'reason' => "Perlu bukti kegiatan bakti sosial, edukasi KB, atau penyuluhan untuk target Tahun ke-{$currentCycleYear} minimal " . $fmtShort($yearTargetPeng) . " SKP (5 tahun: {$fmtShort($targetPeng)} SKP).",
            ];
        } elseif ($achPeng < $yearTargetPeng) {
            $diffPeng = round($yearTargetPeng - $achPeng, 1);
            $shortfallItems[] = [
                'code' => 'DOC-SKP-03',
                'name' => 'Tambahan Bukti Pengabdian Masyarakat (Kurang ' . $fmtShort($diffPeng) . ' SKP)',
                'domain' => 'Pengabdian',
                'isHardMissing' => false,
                'shortfall' => $diffPeng,
                'status' => 'Kurang SKP (' . $fmtShort($achPeng) . '/' . $fmtShort($yearTargetPeng) . ')',
                'statusBadgeClass' => 'bg-amber-50 text-amber-800 border-amber-200',
                'reason' => "Berkas sudah ada, namun kredit Pengabdian terverifikasi baru " . $fmtShort($achPeng) . " dari target Tahun ke-{$currentCycleYear} minimal " . $fmtShort($yearTargetPeng) . " SKP (5 tahun: {$fmtShort($targetPeng)}–{$fmtShort($regulationSettings->max_pengabdian_credits)} SKP).",
            ];
        }

        if (empty($missingFileItems) && empty($shortfallItems) && $countedTotal < $yearTargetTotal) {
            $remYearTotal = round(max(0, $yearTargetTotal - $countedTotal), 1);
            if ($remYearTotal > 0) {
                $shortfallItems[] = [
                    'code' => 'DOC-SKP-04',
                    'name' => "Tambahan Berkas Lintas 3 Ranah Target Thn ke-{$currentCycleYear} (Kurang " . $fmtShort($remYearTotal) . ' SKP)',
                    'domain' => 'Pelayanan',
                    'isHardMissing' => false,
                    'shortfall' => $remYearTotal,
                    'status' => 'Kurang Total (' . $fmtShort($countedTotal) . '/' . $fmtShort($yearTargetTotal) . ')',
                    'statusBadgeClass' => 'bg-amber-50 text-amber-800 border-amber-200',
                    'reason' => "Minimal tiap ranah Tahun ke-{$currentCycleYear} terpenuhi, namun total SKP terakui baru " . $fmtShort($countedTotal) . ' dari target ' . $fmtShort($yearTargetTotal) . ' SKP.',
                ];
            }
        }

        $allDetectorItems = array_merge($missingFileItems, $shortfallItems);
        $hasHardMissing = count($missingFileItems) > 0;
        $detectorSummary = match (true) {
            $hasHardMissing => "Terdeteksi " . count($missingFileItems) . " kategori berkas wajib belum memiliki dokumen bukti untuk target Tahun ke-{$currentCycleYear} ({$fmtShort($yearTargetTotal)} SKP).",
            count($shortfallItems) > 0 => "Terdeteksi " . count($shortfallItems) . " kekurangan kredit SKP terhadap target Tahun ke-{$currentCycleYear} ({$fmtShort($yearTargetTotal)} SKP). Silakan unggah berkas tambahan.",
            default => "Target berkas & kredit SKP Tahun ke-{$currentCycleYear} ({$fmtShort($yearTargetTotal)} SKP) telah terpenuhi.",
        };

        $detector = [
            'hasMissing' => $hasHardMissing,
            'hasShortfall' => count($shortfallItems) > 0,
            'missingCount' => count($allDetectorItems),
            'summary' => $detectorSummary,
            'items' => $allDetectorItems,
        ];

        $currentYearEndCarbon = $startCarbon->copy()->addYears($currentCycleYear);
        if ($currentYearEndCarbon->gt($endCarbon)) {
            $currentYearEndCarbon = $endCarbon->copy();
        }
        $rawRemainingMonths = max(0, $nowCarbon->diffInMonths($currentYearEndCarbon));
        $remainingMonths = (int) ceil($rawRemainingMonths);
        $remainingMonthsLabel = $rawRemainingMonths <= 0
            ? '0 Bulan'
            : ((abs($rawRemainingMonths - round($rawRemainingMonths)) < 0.001)
                ? ((int) round($rawRemainingMonths)) . ' Bulan'
                : '< ' . ((int) ceil($rawRemainingMonths)) . ' Bulan');

        $pendingCreditsVal = (float) ($doctorRow->pending_credits ?? 0);
        $isDocComplete = $regulationSettings->isDoctorCompositionComplete($achPel, $achPemb, $achPeng) && ($pendingCreditsVal <= 0.001) && !$hasHardMissing;
        if ($doctorRow) {
            $doctorRow->status = $isDocComplete ? 'COMPLETE' : 'INCOMPLETE';
        }

        $proratedTarget = round(min($targetTotal, ($elapsedDays / $totalCycleDays) * $targetTotal), 1);
        $paceDiff = round($achievedTotal - $proratedTarget, 1);

        $paceStatus = match (true) {
            $achievedTotal >= $targetTotal => 'COMPLETED',
            $achievedTotal >= $proratedTarget => 'ON_TRACK',
            $achievedTotal >= ($proratedTarget * 0.70) => 'BEHIND',
            default => 'CRITICAL',
        };

        $milestoneYears = [];
        $annualTarget = round($targetTotal / 5, 1);
        for ($i = 1; $i <= 5; $i++) {
            $yearTarget = round($annualTarget * $i, 1);
            $yStart = $startCarbon->copy()->addYears($i - 1)->format('Y');
            $yEnd = $startCarbon->copy()->addYears($i)->format('Y');
            $yEndDate = $startCarbon->copy()->addYears($i);
            $isCur = ($i === $currentCycleYear);

            $entriesCumForYear = (float) collect($formattedEntries)
                ->filter(function ($e) use ($yEndDate) {
                    if ($e['status'] !== 'DONE') {
                        return false;
                    }
                    if (empty($e['raw_date'])) {
                        return false;
                    }
                    return Carbon::parse($e['raw_date'])->lt($yEndDate);
                })
                ->sum('credit');

            if ($i > $currentCycleYear) {
                $cumAchievedForYear = ($achievedTotal + 0.0001 >= $yearTarget) ? $achievedTotal : 0;
                $isComplete = ($achievedTotal + 0.0001 >= $yearTarget);
                $statusLabel = $isComplete ? '✓ Terpenuhi' : 'Mendatang';
                $progPct = $isComplete ? 100 : 0;
            } elseif ($i === $currentCycleYear) {
                $cumAchievedForYear = max($entriesCumForYear, $achievedTotal);
                $isComplete = ($cumAchievedForYear + 0.0001 >= $yearTarget);
                $statusLabel = $isComplete ? '✓ Terpenuhi' : 'Sedang Berjalan';
                $rawPct = ($cumAchievedForYear / max(1, $yearTarget)) * 100;
                $progPct = $isComplete ? 100 : min(99, (int) floor($rawPct));
            } else {
                $cumAchievedForYear = max($entriesCumForYear, $achievedTotal);
                $isComplete = ($cumAchievedForYear + 0.0001 >= $yearTarget);
                $statusLabel = $isComplete ? '✓ Terpenuhi' : '⚠️ Tertinggal';
                $rawPct = ($cumAchievedForYear / max(1, $yearTarget)) * 100;
                $progPct = $isComplete ? 100 : min(99, (int) floor($rawPct));
            }

            $milestoneYears[] = [
                'year_num' => $i,
                'label' => "Tahun {$i} ({$yStart}–{$yEnd})",
                'target_cumulative' => $yearTarget,
                'achieved_cumulative' => $cumAchievedForYear,
                'is_current' => $isCur,
                'is_complete' => $isComplete,
                'status_label' => $statusLabel,
                'progress_pct' => $progPct,
            ];
        }

        $milestoneTracker = [
            'start_date' => $startCarbon->format('d M Y'),
            'end_date' => $endCarbon->format('d M Y'),
            'current_year' => $currentCycleYear,
            'elapsed_months' => $elapsedMonths,
            'remaining_months' => $remainingMonths,
            'remaining_months_label' => $remainingMonthsLabel,
            'achieved_total' => $achievedTotal,
            'target_total' => $targetTotal,
            'prorated_target' => $proratedTarget,
            'pace_diff' => $paceDiff,
            'pace_status' => $paceStatus,
            'years' => $milestoneYears,
        ];

        $kemenkesConsent = null;
        $hasActiveConsent = false;
        if ($doctorRow && Schema::hasTable('doctor_kemenkes_consents')) {
            $activeConsent = DB::table('doctor_kemenkes_consents as c')
                ->leftJoin('users as av', 'c.admin_verified_by_user_id', '=', 'av.id')
                ->where('c.doctor_id', $doctorRow->id)
                ->where('c.status', 'ACTIVE')
                ->whereDate('c.valid_until', '>=', Carbon::today()->toDateString())
                ->select('c.*', 'av.full_name as admin_verified_by_name')
                ->orderByDesc('c.signed_at')
                ->first();
            $hasActiveConsent = (bool) $activeConsent;
            $kemenkesConsent = $activeConsent ?? DB::table('doctor_kemenkes_consents as c')
                ->leftJoin('users as av', 'c.admin_verified_by_user_id', '=', 'av.id')
                ->where('c.doctor_id', $doctorRow->id)
                ->select('c.*', 'av.full_name as admin_verified_by_name')
                ->orderByDesc('c.signed_at')
                ->first();
        }

        return [
            'period' => $period,
            'documents' => $documents,
            'entries' => $formattedEntries,
            'detector' => $detector,
            'regulationSettings' => $regulationSettings,
            'milestoneTracker' => $milestoneTracker,
            'kemenkesConsent' => $kemenkesConsent,
            'hasActiveConsent' => $hasActiveConsent,
        ];
    }

    public function resolveDoctorRegulationTier(string $doctorId): ?string
    {
        static $hasTierCol = null;
        if ($hasTierCol === null) {
            $hasTierCol = Schema::hasColumn('doctors', 'regulation_tier_code');
        }
        if (!$hasTierCol) {
            return null;
        }

        $val = DB::table('doctors')->where('id', $doctorId)->whereNull('deleted_at')->value('regulation_tier_code');
        return $val ? (string) $val : null;
    }
}
