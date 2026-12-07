<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('skp_regulation_settings')) {
            return;
        }

        Schema::table('skp_regulation_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('skp_regulation_settings', 'cycle_years')) {
                $table->unsignedTinyInteger('cycle_years')->default(5)->after('target_total_credits');
            }
            if (!Schema::hasColumn('skp_regulation_settings', 'max_pct_pelayanan')) {
                $table->decimal('max_pct_pelayanan', 5, 2)->default(80.00)->after('target_pelayanan_credits');
            }
            if (!Schema::hasColumn('skp_regulation_settings', 'max_pct_pembelajaran')) {
                $table->decimal('max_pct_pembelajaran', 5, 2)->default(40.00)->after('target_pembelajaran_credits');
            }
            if (!Schema::hasColumn('skp_regulation_settings', 'max_pct_pengabdian')) {
                $table->decimal('max_pct_pengabdian', 5, 2)->default(10.00)->after('target_pengabdian_credits');
            }
            if (!Schema::hasColumn('skp_regulation_settings', 'max_pct_flexibility')) {
                $table->decimal('max_pct_flexibility', 5, 2)->default(0.00)->after('max_pct_pengabdian');
            }
        });

        DB::table('skp_regulation_settings')->where('id', 1)->update([
            'cycle_years' => 5,
            'max_pct_pelayanan' => 80.00,
            'max_pct_pembelajaran' => 40.00,
            'max_pct_pengabdian' => 10.00,
            'max_pct_flexibility' => 0.00,
        ]);
    }

    public function down(): void
    {
        if (!Schema::hasTable('skp_regulation_settings')) {
            return;
        }

        Schema::table('skp_regulation_settings', function (Blueprint $table) {
            $cols = [];
            foreach (['cycle_years', 'max_pct_pelayanan', 'max_pct_pembelajaran', 'max_pct_pengabdian', 'max_pct_flexibility'] as $c) {
                if (Schema::hasColumn('skp_regulation_settings', $c)) {
                    $cols[] = $c;
                }
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
