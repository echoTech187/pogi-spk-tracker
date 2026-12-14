<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('event_categories') && !Schema::hasColumn('event_categories', 'is_active')) {
            Schema::table('event_categories', function (Blueprint $table) {
                $table->boolean('is_active')->default(true)->after('description');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('event_categories') && Schema::hasColumn('event_categories', 'is_active')) {
            Schema::table('event_categories', function (Blueprint $table) {
                $table->dropColumn('is_active');
            });
        }
    }
};
