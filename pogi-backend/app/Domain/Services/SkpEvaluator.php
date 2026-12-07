<?php

namespace App\Domain\Services;

use App\Models\SkpRegulationSetting;
use Carbon\Carbon;

/**
 * Evaluator tunggal aturan kecukupan SKP (KMK 1111/2026) dan target bertahap tahunan POGI.
 */
class SkpEvaluator
{
    /**
     * Pastikan seluruh 3 ranah memenuhi batas minimal, tidak melebihi plafon proporsi,
     * dan tidak ada entri pending sebelum dokter dinyatakan COMPLETE (layak SIP).
     */
    public static function isCompositionComplete(
        float $pelayanan,
        float $pembelajaran,
        float $pengabdian,
        float $pendingCredits = 0.0,
        ?SkpRegulationSetting $reg = null
    ): bool {
        if ($pendingCredits > 0.001) {
            return false;
        }
        $settings = $reg ?? SkpRegulationSetting::getActiveSettings();
        return $settings->isDoctorCompositionComplete($pelayanan, $pembelajaran, $pengabdian);
    }

    /**
     * Hitung target bertahap tahunan (Tahun ke-1..5) berdasarkan tanggal mulai/akhir periode aktif.
     *
     * @return array{
     *   current_year: int,
     *   cycle_years: int,
     *   year_ratio: float,
     *   target_total: float,
     *   target_pel: float,
     *   target_pemb: float,
     *   target_peng: float,
     *   year_target_total: float,
     *   year_target_pel: float,
     *   year_target_pemb: float,
     *   year_target_peng: float,
     *   year_shortfall: float,
     *   year_pct: int
     * }
     */
    public static function calculateAnnualPace(
        ?string $startDate,
        ?string $endDate,
        float $achievedTotal,
        ?SkpRegulationSetting $reg = null,
        ?Carbon $now = null,
        ?object $periodRow = null
    ): array {
        $settings = $reg ?? SkpRegulationSetting::getActiveSettings();
        $nowCarbon = $now ? $now->copy() : Carbon::now('Asia/Jakarta');

        $targetTotal = (float) ($periodRow->target_total_credits ?? $settings->target_total_credits ?? 160.0);
        $targetPel = (float) ($periodRow->target_pelayanan_credits ?? $settings->target_pelayanan_credits ?? 96.0);
        $targetPemb = (float) ($periodRow->target_pembelajaran_credits ?? $settings->target_pembelajaran_credits ?? 32.0);
        $targetPeng = (float) ($periodRow->target_pengabdian_credits ?? $settings->target_pengabdian_credits ?? 3.2);

        $cycleYears = max(1, (int) ($settings->cycle_years ?? 5));
        $currentYear = 1;
        if (!empty($startDate)) {
            $start = Carbon::parse($startDate);
            $elapsedMonths = $start->gt($nowCarbon)
                ? 0
                : (int) round(min($cycleYears * 12, max(0, $start->diffInMonths($nowCarbon))));
            $currentYear = min($cycleYears, max(1, (int) floor($elapsedMonths / 12) + 1));
        }

        $yearRatio = min(1.0, max(1.0 / $cycleYears, $currentYear / $cycleYears));
        $yearTargetTotal = round($targetTotal * $yearRatio, 1);
        $yearTargetPel = round($targetPel * $yearRatio, 1);
        $yearTargetPemb = round($targetPemb * $yearRatio, 1);
        $yearTargetPeng = round($targetPeng * $yearRatio, 1);

        $yearShortfall = max(0.0, round($yearTargetTotal - $achievedTotal, 1));
        $yearPct = $yearTargetTotal > 0
            ? (int) min(100, round(($achievedTotal / $yearTargetTotal) * 100))
            : 0;

        return [
            'current_year' => $currentYear,
            'cycle_years' => $cycleYears,
            'year_ratio' => $yearRatio,
            'target_total' => $targetTotal,
            'target_pel' => $targetPel,
            'target_pemb' => $targetPemb,
            'target_peng' => $targetPeng,
            'year_target_total' => $yearTargetTotal,
            'year_target_pel' => $yearTargetPel,
            'year_target_pemb' => $yearTargetPemb,
            'year_target_peng' => $yearTargetPeng,
            'year_shortfall' => $yearShortfall,
            'year_pct' => $yearPct,
        ];
    }
}
