<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('skp_regulation_settings') && !Schema::hasColumn('skp_regulation_settings', 'tier_code')) {
            Schema::table('skp_regulation_settings', function (Blueprint $table) {
                $table->string('tier_code', 50)->default('SP_OG')->after('id');
                $table->index('tier_code', 'idx_skp_reg_tier_code');
            });
        }

        if (Schema::hasTable('doctors') && !Schema::hasColumn('doctors', 'regulation_tier_code')) {
            Schema::table('doctors', function (Blueprint $table) {
                $table->string('regulation_tier_code', 50)->default('SP_OG')->after('specialization_title');
                $table->index('regulation_tier_code', 'idx_doctors_reg_tier_code');
            });
        }

        if (Schema::hasTable('doctor_skp_periods') && !Schema::hasColumn('doctor_skp_periods', 'regulation_tier_code')) {
            Schema::table('doctor_skp_periods', function (Blueprint $table) {
                $table->string('regulation_tier_code', 50)->default('SP_OG')->after('cycle_number');
                $table->index('regulation_tier_code', 'idx_periods_reg_tier_code');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('doctor_skp_periods') && Schema::hasColumn('doctor_skp_periods', 'regulation_tier_code')) {
            Schema::table('doctor_skp_periods', function (Blueprint $table) {
                $table->dropIndex('idx_periods_reg_tier_code');
                $table->dropColumn('regulation_tier_code');
            });
        }
        if (Schema::hasTable('doctors') && Schema::hasColumn('doctors', 'regulation_tier_code')) {
            Schema::table('doctors', function (Blueprint $table) {
                $table->dropIndex('idx_doctors_reg_tier_code');
                $table->dropColumn('regulation_tier_code');
            });
        }
        if (Schema::hasTable('skp_regulation_settings') && Schema::hasColumn('skp_regulation_settings', 'tier_code')) {
            Schema::table('skp_regulation_settings', function (Blueprint $table) {
                $table->dropIndex('idx_skp_reg_tier_code');
                $table->dropColumn('tier_code');
            });
        }
    }
};
