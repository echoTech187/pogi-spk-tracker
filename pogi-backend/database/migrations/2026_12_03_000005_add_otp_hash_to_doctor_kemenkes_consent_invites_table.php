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

        if (!Schema::hasColumn('doctor_kemenkes_consent_invites', 'otp_hash')) {
            Schema::table('doctor_kemenkes_consent_invites', function (Blueprint $table) {
                $table->string('otp_hash', 64)->nullable()->after('token_hash');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('doctor_kemenkes_consent_invites')) {
            return;
        }

        if (Schema::hasColumn('doctor_kemenkes_consent_invites', 'otp_hash')) {
            Schema::table('doctor_kemenkes_consent_invites', function (Blueprint $table) {
                $table->dropColumn('otp_hash');
            });
        }
    }
};
