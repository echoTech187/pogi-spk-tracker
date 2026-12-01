<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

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
        'regulation_name',
        'target_total_credits',
        'pct_pelayanan',
        'target_pelayanan_credits',
        'pct_pembelajaran',
        'target_pembelajaran_credits',
        'pct_pengabdian',
        'target_pengabdian_credits',
        'description',
        'updated_by',
    ];

    protected $casts = [
        'target_total_credits' => 'float',
        'pct_pelayanan' => 'float',
        'target_pelayanan_credits' => 'float',
        'pct_pembelajaran' => 'float',
        'target_pembelajaran_credits' => 'float',
        'pct_pengabdian' => 'float',
        'target_pengabdian_credits' => 'float',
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
        return 0.0;
    }

    public function getTargetFlexibilityCreditsAttribute(): float
    {
        return 0.0;
    }

    public function getMaxPctPelayananAttribute(): float
    {
        return self::MAX_PCT_PELAYANAN;
    }

    public function getMaxPelayananCreditsAttribute(): float
    {
        return round((float) $this->target_total_credits * (self::MAX_PCT_PELAYANAN / 100.0), 1);
    }

    public function getMaxPctPembelajaranAttribute(): float
    {
        return self::MAX_PCT_PEMBELAJARAN;
    }

    public function getMaxPembelajaranCreditsAttribute(): float
    {
        return round((float) $this->target_total_credits * (self::MAX_PCT_PEMBELAJARAN / 100.0), 1);
    }

    public function getMaxPctPengabdianAttribute(): float
    {
        return self::MAX_PCT_PENGABDIAN;
    }

    public function getMaxPengabdianCreditsAttribute(): float
    {
        return round((float) $this->target_total_credits * (self::MAX_PCT_PENGABDIAN / 100.0), 1);
    }

    /**
     * Evaluasi pemenuhan SKP sesuai Tabel 1 KMK 1111/2026 (Dokter dan Dokter Spesialis):
     * tiap ranah wajib memenuhi batas minimal dan kredit yang diakui terhadap target total
     * dibatasi maksimal sesuai plafon persentase ranah (Pelayanan <=80%, Pembelajaran <=40%, Pengabdian <=10%).
     */
    public function isDoctorCompositionComplete(float $pelayanan, float $pembelajaran, float $pengabdian): bool
    {
        $minPel = (float) ($this->target_pelayanan_credits ?: 96.0);
        $minPemb = (float) ($this->target_pembelajaran_credits ?: 32.0);
        $minPeng = (float) ($this->target_pengabdian_credits ?: 3.2);
        $targetTotal = (float) ($this->target_total_credits ?: 160.0);

        if ($pelayanan < $minPel || $pembelajaran < $minPemb || $pengabdian < $minPeng) {
            return false;
        }

        $countedPel = min($pelayanan, $this->max_pelayanan_credits);
        $countedPemb = min($pembelajaran, $this->max_pembelajaran_credits);
        $countedPeng = min($pengabdian, $this->max_pengabdian_credits);

        return ($countedPel + $countedPemb + $countedPeng) >= $targetTotal;
    }

    /**
     * Ambil pengaturan regulasi aktif (singleton-like row id=1) dengan fallback aman.
     */
    public static function getActiveSettings(): self
    {
        try {
            if (Schema::hasTable('skp_regulation_settings')) {
                $settings = self::query()->first();
                if ($settings) {
                    return $settings;
                }
            }
        } catch (\Throwable $e) {
            // fallback below
        }

        $fallback = new self();
        $fallback->id = 1;
        $fallback->regulation_name = 'KMK No. HK.01.07/MENKES/1111/2026';
        $fallback->target_total_credits = 160.00;
        $fallback->pct_pelayanan = 60.00;
        $fallback->target_pelayanan_credits = 96.00;
        $fallback->pct_pembelajaran = 20.00;
        $fallback->target_pembelajaran_credits = 32.00;
        $fallback->pct_pengabdian = 2.00;
        $fallback->target_pengabdian_credits = 3.20;
        $fallback->description = 'Standar resmi Kemenkes RI KMK No. HK.01.07/MENKES/1111/2026 (Dokter dan Dokter Spesialis: Pelayanan 60%-80%, Pembelajaran 20%-40%, Pengabdian 2%-10%, Tanpa Komposisi Bebas)';
        $fallback->updated_by = 'SYSTEM';
        return $fallback;
    }
}
