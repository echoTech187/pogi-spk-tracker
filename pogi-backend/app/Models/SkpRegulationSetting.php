<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class SkpRegulationSetting extends Model
{
    public const KMK_2026_PDF_URL = 'https://skp.kemkes.go.id/skpplatform/doc/temp/KMK%20No.%20HK.01.07-MENKES-1111-2026%20ttg%20Pedoman%20Pengelolaan%20Pemenuhan%20Kecukupan%20Satuan%20Kredit%20Profesi%20Bagi%20Tenaga%20Medis%20dan%20Tenaga%20Kesehatan-signed.pdf';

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
    ];

    public function getPctFlexibilityAttribute(): float
    {
        return (float) max(0, round(100.0 - ($this->pct_pelayanan + $this->pct_pembelajaran + $this->pct_pengabdian), 1));
    }

    public function getTargetFlexibilityCreditsAttribute(): float
    {
        return (float) max(0, round($this->target_total_credits - ($this->target_pelayanan_credits + $this->target_pembelajaran_credits + $this->target_pengabdian_credits), 1));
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
        $fallback->description = 'Standar resmi Kemenkes RI KMK No. HK.01.07/MENKES/1111/2026 (Poin 1: Target & Komposisi Dokter dan Dokter Spesialis)';
        $fallback->updated_by = 'SYSTEM';
        return $fallback;
    }
}
