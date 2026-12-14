<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SkpRegulationSetting extends Model
{
    public const KMK_2026_PDF_URL = 'https://skp.kemkes.go.id/skpplatform/doc/temp/KMK%20No.%20HK.01.07-MENKES-1111-2026%20ttg%20Pedoman%20Pengelolaan%20Pemenuhan%20Kecukupan%20Satuan%20Kredit%20Profesi%20Bagi%20Tenaga%20Medis%20dan%20Tenaga%20Kesehatan-signed.pdf';

    /**
     * Komposisi resmi KMK No. HK.01.07/MENKES/1111/2026 (Tabel 1: Dokter dan Dokter Spesialis).
     * Pembelajaran: 20%-40%, Pelayanan: 60%-80%, Pengabdian: 2%-10%, Pembelajaran/Pelayanan/Pengabdian: tidak ada.
     */
    public const MAX_PCT_PELAYANAN = 80.0;
    public const MAX_PCT_PEMBELAJARAN = 40.0;
    public const MAX_PCT_PENGABDIAN = 10.0;

    protected $table = 'skp_regulation_settings';

    protected $fillable = [
        'tier_code',
        'regulation_name',
        'target_total_credits',
        'cycle_years',
        'pct_pelayanan',
        'target_pelayanan_credits',
        'max_pct_pelayanan',
        'pct_pembelajaran',
        'target_pembelajaran_credits',
        'max_pct_pembelajaran',
        'pct_pengabdian',
        'target_pengabdian_credits',
        'max_pct_pengabdian',
        'max_pct_flexibility',
        'description',
        'updated_by',
    ];

    protected $casts = [
        'target_total_credits' => 'float',
        'cycle_years' => 'integer',
        'pct_pelayanan' => 'float',
        'target_pelayanan_credits' => 'float',
        'max_pct_pelayanan' => 'float',
        'pct_pembelajaran' => 'float',
        'target_pembelajaran_credits' => 'float',
        'max_pct_pembelajaran' => 'float',
        'pct_pengabdian' => 'float',
        'target_pengabdian_credits' => 'float',
        'max_pct_pengabdian' => 'float',
        'max_pct_flexibility' => 'float',
    ];

    protected $appends = [
        'pct_flexibility',
        'target_flexibility_credits',
        'max_pct_pelayanan',
        'max_pelayanan_credits',
        'max_pct_pembelajaran',
        'max_pembelajaran_credits',
        'max_pct_pengabdian',
        'max_pengabdian_credits',
    ];

    public function getPctFlexibilityAttribute(): float
    {
        return (float) ($this->attributes['max_pct_flexibility'] ?? 0.0);
    }

    public function getTargetFlexibilityCreditsAttribute(): float
    {
        $pct = $this->pct_flexibility;
        return $pct > 0 ? round((float) $this->target_total_credits * ($pct / 100.0), 1) : 0.0;
    }

    public function getMaxPctPelayananAttribute(): float
    {
        return (float) ($this->attributes['max_pct_pelayanan'] ?? self::MAX_PCT_PELAYANAN);
    }

    public function getMaxPelayananCreditsAttribute(): float
    {
        return round((float) $this->target_total_credits * ($this->max_pct_pelayanan / 100.0), 1);
    }

    public function getMaxPctPembelajaranAttribute(): float
    {
        return (float) ($this->attributes['max_pct_pembelajaran'] ?? self::MAX_PCT_PEMBELAJARAN);
    }

    public function getMaxPembelajaranCreditsAttribute(): float
    {
        return round((float) $this->target_total_credits * ($this->max_pct_pembelajaran / 100.0), 1);
    }

    public function getMaxPctPengabdianAttribute(): float
    {
        return (float) ($this->attributes['max_pct_pengabdian'] ?? self::MAX_PCT_PENGABDIAN);
    }

    public function getMaxPengabdianCreditsAttribute(): float
    {
        return round((float) $this->target_total_credits * ($this->max_pct_pengabdian / 100.0), 1);
    }

    /**
     * Hitung total kredit SKP yang diakui setelah menerapkan plafon maksimal per ranah (KMK 1111/2026).
     */
    public function effectiveTotalCredits(float $pelayanan, float $pembelajaran, float $pengabdian): float
    {
        $countedPel = min(max(0.0, $pelayanan), $this->max_pelayanan_credits);
        $countedPemb = min(max(0.0, $pembelajaran), $this->max_pembelajaran_credits);
        $countedPeng = min(max(0.0, $pengabdian), $this->max_pengabdian_credits);

        return round($countedPel + $countedPemb + $countedPeng, 2);
    }

    /**
     * Evaluasi pemenuhan SKP sesuai Tabel 1 KMK 1111/2026 (Dokter dan Dokter Spesialis):
     * tiap ranah wajib memenuhi batas minimal dan kredit yang diakui terhadap target total
     * dibatasi maksimal sesuai plafon persentase ranah (Pelayanan <=80%, Pembelajaran <=40%, Pengabdian <=10%).
     */
    public function isDoctorCompositionComplete(float $pelayanan, float $pembelajaran, float $pengabdian): bool
    {
        $minPel = (float) ($this->target_pelayanan_credits ?? 96.0);
        $minPemb = (float) ($this->target_pembelajaran_credits ?? 32.0);
        $minPeng = (float) ($this->target_pengabdian_credits ?? 3.2);
        $targetTotal = (float) ($this->target_total_credits ?? 160.0);

        if ($pelayanan < $minPel || $pembelajaran < $minPemb || $pengabdian < $minPeng) {
            return false;
        }

        return $this->effectiveTotalCredits($pelayanan, $pembelajaran, $pengabdian) >= $targetTotal;
    }

    /** @var array<string, self> */
    private static array $requestCache = [];

    protected static function booted(): void
    {
        static::saved(fn () => self::clearActiveSettingsCache());
        static::deleted(fn () => self::clearActiveSettingsCache());
    }

    public static function clearActiveSettingsCache(): void
    {
        self::$requestCache = [];
        try {
            foreach (['__default__', 'SP_OG', 'SUBSPESIALIS', 'PPDS'] as $tier) {
                Cache::forget('pogi.skp_regulation.' . $tier);
            }
        } catch (\Throwable $e) {
            // non-fatal
        }
    }

    /**
     * Ambil pengaturan regulasi aktif (mendukung multi-tier Sp.OG / Subspesialis / PPDS) dengan fallback aman.
     */
    public static function getActiveSettings(?string $tierCode = null): self
    {
        $normalizedTier = !empty($tierCode) ? strtoupper(trim($tierCode)) : '';
        $cacheKey = $normalizedTier !== '' ? $normalizedTier : '__default__';

        $isTestingRuntime = class_exists(\PHPUnit\Framework\TestCase::class, false);
        if (!$isTestingRuntime && isset(self::$requestCache[$cacheKey])) {
            return self::$requestCache[$cacheKey];
        }

        $resolver = function () use ($normalizedTier): ?self {
            try {
                if ($normalizedTier !== '') {
                    $tiered = self::query()->where('tier_code', $normalizedTier)->first();
                    if ($tiered) {
                        return $tiered;
                    }
                }

                return self::query()->where('tier_code', 'SP_OG')->first()
                    ?? self::query()->first();
            } catch (\Throwable $e) {
                try {
                    return self::query()->first();
                } catch (\Throwable $ignored) {
                    return null;
                }
            }
        };

        $resolved = null;
        if (!$isTestingRuntime) {
            try {
                $resolved = Cache::remember('pogi.skp_regulation.' . $cacheKey, 60, $resolver);
            } catch (\Throwable $e) {
                $resolved = $resolver();
            }
        } else {
            $resolved = $resolver();
        }

        if ($resolved instanceof self) {
            if (!$isTestingRuntime) {
                self::$requestCache[$cacheKey] = $resolved;
            }
            return $resolved;
        }

        $fallback = new self();
        $fallback->id = 1;
        $fallback->tier_code = !empty($tierCode) ? strtoupper(trim($tierCode)) : 'SP_OG';
        $fallback->regulation_name = 'KMK No. HK.01.07/MENKES/1111/2026';
        $fallback->target_total_credits = 160.00;
        $fallback->cycle_years = 5;
        $fallback->pct_pelayanan = 60.00;
        $fallback->target_pelayanan_credits = 96.00;
        $fallback->max_pct_pelayanan = 80.00;
        $fallback->pct_pembelajaran = 20.00;
        $fallback->target_pembelajaran_credits = 32.00;
        $fallback->max_pct_pembelajaran = 40.00;
        $fallback->pct_pengabdian = 2.00;
        $fallback->target_pengabdian_credits = 3.20;
        $fallback->max_pct_pengabdian = 10.00;
        $fallback->max_pct_flexibility = 0.00;
        $fallback->description = 'Standar resmi Kemenkes RI KMK No. HK.01.07/MENKES/1111/2026 (Dokter dan Dokter Spesialis: Pelayanan 60%-80%, Pembelajaran 20%-40%, Pengabdian 2%-10%, Tanpa Komposisi Bebas)';
        $fallback->updated_by = 'SYSTEM';
        return $fallback;
    }
}
