<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('skp_events') && !Schema::hasColumn('skp_events', 'event_time')) {
            Schema::table('skp_events', function (Blueprint $table) {
                $table->time('event_time')->nullable()->after('event_date');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('skp_events') && Schema::hasColumn('skp_events', 'event_time')) {
            Schema::table('skp_events', function (Blueprint $table) {
                $table->dropColumn('event_time');
            });
        }
    }
};
