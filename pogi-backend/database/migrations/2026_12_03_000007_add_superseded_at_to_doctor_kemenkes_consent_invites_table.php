<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('doctor_kemenkes_consent_invites')) {
            return;
        }

        if (!Schema::hasColumn('doctor_kemenkes_consent_invites', 'superseded_at')) {
            Schema::table('doctor_kemenkes_consent_invites', function (Blueprint $table) {
                $table->timestamp('superseded_at')->nullable()->after('used_at');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('doctor_kemenkes_consent_invites')) {
            return;
        }

        if (Schema::hasColumn('doctor_kemenkes_consent_invites', 'superseded_at')) {
            Schema::table('doctor_kemenkes_consent_invites', function (Blueprint $table) {
                $table->dropColumn('superseded_at');
            });
        }
    }
};
