<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('skp_events')) {
            return;
        }

        Schema::table('skp_events', function (Blueprint $table) {
            if (!Schema::hasColumn('skp_events', 'registration_start_date')) {
                $table->date('registration_start_date')->nullable()->after('event_date');
            }
            if (!Schema::hasColumn('skp_events', 'registration_end_date')) {
                $table->date('registration_end_date')->nullable()->after('registration_start_date');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('skp_events')) {
            return;
        }

        Schema::table('skp_events', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('skp_events', 'registration_start_date')) {
                $cols[] = 'registration_start_date';
            }
            if (Schema::hasColumn('skp_events', 'registration_end_date')) {
                $cols[] = 'registration_end_date';
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
