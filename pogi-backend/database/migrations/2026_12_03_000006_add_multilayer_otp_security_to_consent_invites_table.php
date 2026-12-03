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

        Schema::table('doctor_kemenkes_consent_invites', function (Blueprint $table) {
            if (!Schema::hasColumn('doctor_kemenkes_consent_invites', 'otp_expires_at')) {
                $table->timestamp('otp_expires_at')->nullable()->after('otp_hash');
            }
            if (!Schema::hasColumn('doctor_kemenkes_consent_invites', 'otp_attempts')) {
                $table->unsignedSmallInteger('otp_attempts')->default(0)->after('otp_expires_at');
            }
            if (!Schema::hasColumn('doctor_kemenkes_consent_invites', 'max_otp_attempts')) {
                $table->unsignedSmallInteger('max_otp_attempts')->default(5)->after('otp_attempts');
            }
            if (!Schema::hasColumn('doctor_kemenkes_consent_invites', 'otp_consumed_at')) {
                $table->timestamp('otp_consumed_at')->nullable()->after('max_otp_attempts');
            }
            if (!Schema::hasColumn('doctor_kemenkes_consent_invites', 'locked_at')) {
                $table->timestamp('locked_at')->nullable()->index()->after('otp_consumed_at');
            }
            if (!Schema::hasColumn('doctor_kemenkes_consent_invites', 'last_failed_at')) {
                $table->timestamp('last_failed_at')->nullable()->after('locked_at');
            }
            if (!Schema::hasColumn('doctor_kemenkes_consent_invites', 'last_failed_ip')) {
                $table->string('last_failed_ip', 45)->nullable()->after('last_failed_at');
            }
            if (!Schema::hasColumn('doctor_kemenkes_consent_invites', 'verified_session_hash')) {
                $table->string('verified_session_hash', 64)->nullable()->after('verified_at');
            }
            if (!Schema::hasColumn('doctor_kemenkes_consent_invites', 'verified_ua_hash')) {
                $table->string('verified_ua_hash', 64)->nullable()->after('verified_session_hash');
            }
            if (!Schema::hasColumn('doctor_kemenkes_consent_invites', 'verified_ip')) {
                $table->string('verified_ip', 45)->nullable()->after('verified_ua_hash');
            }
            if (!Schema::hasColumn('doctor_kemenkes_consent_invites', 'verified_expires_at')) {
                $table->timestamp('verified_expires_at')->nullable()->after('verified_ip');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('doctor_kemenkes_consent_invites')) {
            return;
        }

        $cols = array_values(array_filter([
            'otp_expires_at',
            'otp_attempts',
            'max_otp_attempts',
            'otp_consumed_at',
            'locked_at',
            'last_failed_at',
            'last_failed_ip',
            'verified_session_hash',
            'verified_ua_hash',
            'verified_ip',
            'verified_expires_at',
        ], fn(string $c) => Schema::hasColumn('doctor_kemenkes_consent_invites', $c)));

        if (!empty($cols)) {
            Schema::table('doctor_kemenkes_consent_invites', function (Blueprint $table) use ($cols) {
                $table->dropColumn($cols);
            });
        }
    }
};
