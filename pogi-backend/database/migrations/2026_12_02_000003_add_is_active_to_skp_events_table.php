<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('skp_events') && !Schema::hasColumn('skp_events', 'is_active')) {
            Schema::table('skp_events', function (Blueprint $table) {
                $table->boolean('is_active')->default(true)->after('event_date');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('skp_events') && Schema::hasColumn('skp_events', 'is_active')) {
            Schema::table('skp_events', function (Blueprint $table) {
                $table->dropColumn('is_active');
            });
        }
    }
};
