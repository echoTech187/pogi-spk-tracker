<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('doctors')) {
            return;
        }

        Schema::table('doctors', function (Blueprint $table) {
            if (!Schema::hasColumn('doctors', 'birth_place')) {
                $table->string('birth_place', 120)->nullable()->after('specialization_title');
            }
            if (!Schema::hasColumn('doctors', 'birth_date')) {
                $table->date('birth_date')->nullable()->after('birth_place');
            }
            if (!Schema::hasColumn('doctors', 'address')) {
                $table->text('address')->nullable()->after('whatsapp_number');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('doctors')) {
            return;
        }

        Schema::table('doctors', function (Blueprint $table) {
            $drop = array_values(array_filter(
                ['birth_place', 'birth_date', 'address'],
                fn($col) => Schema::hasColumn('doctors', $col)
            ));
            if (!empty($drop)) {
                $table->dropColumn($drop);
            }
        });
    }
};
