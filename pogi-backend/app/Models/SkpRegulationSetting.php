<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class SkpRegulationSetting extends Model
{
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
        $fallback->regulation_name = 'KMK HK.01.07/MENKES/1561/2024';
        $fallback->target_total_credits = 160.00;
        $fallback->pct_pelayanan = 35.00;
        $fallback->target_pelayanan_credits = 56.00;
        $fallback->pct_pembelajaran = 45.00;
        $fallback->target_pembelajaran_credits = 72.00;
        $fallback->pct_pengabdian = 5.00;
        $fallback->target_pengabdian_credits = 8.00;
        $fallback->description = 'Standar resmi Kemenkes RI KMK 1561/2024 (3 Poin Penilaian: Pelayanan, Pembelajaran, Pengabdian)';
        $fallback->updated_by = 'SYSTEM';
        return $fallback;
    }
}
