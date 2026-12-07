<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sip_applications') && ! Schema::hasColumn('sip_applications', 'target_practice_slot')) {
            Schema::table('sip_applications', function (Blueprint $table): void {
                $table->string('target_practice_slot', 24)->nullable()->after('target_practice_sip_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('sip_applications') && Schema::hasColumn('sip_applications', 'target_practice_slot')) {
            Schema::table('sip_applications', function (Blueprint $table): void {
                $table->dropColumn('target_practice_slot');
            });
        }
    }
};
