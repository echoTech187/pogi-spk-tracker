<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('doctors')) {
            Schema::table('doctors', function (Blueprint $table): void {
                if (! Schema::hasColumn('doctors', 'birth_place')) {
                    $table->string('birth_place', 120)->nullable()->after('specialization_title');
                }
                if (! Schema::hasColumn('doctors', 'birth_date')) {
                    $table->date('birth_date')->nullable()->after('birth_place');
                }
                if (! Schema::hasColumn('doctors', 'address')) {
                    $table->text('address')->nullable()->after('whatsapp_number');
                }
            });
        }

        if (! Schema::hasTable('doctor_kemenkes_consents')) {
            Schema::create('doctor_kemenkes_consents', function (Blueprint $table): void {
                $table->char('id', 36)->primary();
                $table->char('doctor_id', 36)->index();
                $table->char('recipient_user_id', 36)->nullable()->index();
                $table->string('letter_number', 80)->index();
                $table->string('doctor_name', 180);
                $table->string('specialization', 180);
                $table->string('str_number', 120)->nullable();
                $table->string('kemenkes_membership_id', 150);
                $table->string('birth_place', 120)->nullable();
                $table->date('birth_date')->nullable();
                $table->text('address')->nullable();
                $table->string('phone_email', 180)->nullable();
                $table->string('recipient_name', 180);
                $table->string('recipient_title', 180);
                $table->string('recipient_contact', 180)->nullable();
                $table->text('purpose');
                $table->longText('signature_data_url');
                $table->string('signed_location', 120)->nullable();
                $table->timestamp('signed_at');
                $table->date('valid_from');
                $table->date('valid_until');
                $table->string('status', 30)->default('ACTIVE')->index();
                $table->string('admin_verification_status', 30)->default('PENDING_REVIEW')->index();
                $table->char('admin_verified_by_user_id', 36)->nullable()->index();
                $table->timestamp('admin_verified_at')->nullable();
                $table->text('admin_verification_notes')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->timestamps();
            });
        } elseif (! Schema::hasColumn('doctor_kemenkes_consents', 'admin_verification_status')) {
            Schema::table('doctor_kemenkes_consents', function (Blueprint $table): void {
                $table->string('admin_verification_status', 30)->default('PENDING_REVIEW')->index()->after('status');
                $table->char('admin_verified_by_user_id', 36)->nullable()->index()->after('admin_verification_status');
                $table->timestamp('admin_verified_at')->nullable()->after('admin_verified_by_user_id');
                $table->text('admin_verification_notes')->nullable()->after('admin_verified_at');
            });
        }

        if (! Schema::hasTable('doctor_kemenkes_consent_invites')) {
            Schema::create('doctor_kemenkes_consent_invites', function (Blueprint $table): void {
                $table->char('id', 36)->primary();
                $table->char('doctor_id', 36)->index();
                $table->char('created_by_user_id', 36)->nullable()->index();
                $table->string('token_hash', 64)->unique();
                $table->string('otp_hash', 64)->nullable();
                $table->timestamp('otp_expires_at')->nullable();
                $table->unsignedSmallInteger('otp_attempts')->default(0);
                $table->unsignedSmallInteger('max_otp_attempts')->default(5);
                $table->timestamp('otp_consumed_at')->nullable();
                $table->timestamp('locked_at')->nullable()->index();
                $table->timestamp('last_failed_at')->nullable();
                $table->string('last_failed_ip', 45)->nullable();
                $table->timestamp('expires_at')->index();
                $table->timestamp('verified_at')->nullable();
                $table->string('verified_session_hash', 64)->nullable();
                $table->string('verified_ua_hash', 64)->nullable();
                $table->string('verified_ip', 45)->nullable();
                $table->timestamp('verified_expires_at')->nullable();
                $table->timestamp('used_at')->nullable();
                $table->timestamp('superseded_at')->nullable();
                $table->timestamps();
            });
        } else {
            Schema::table('doctor_kemenkes_consent_invites', function (Blueprint $table): void {
                if (! Schema::hasColumn('doctor_kemenkes_consent_invites', 'otp_hash')) {
                    $table->string('otp_hash', 64)->nullable()->after('token_hash');
                }
                if (! Schema::hasColumn('doctor_kemenkes_consent_invites', 'otp_expires_at')) {
                    $table->timestamp('otp_expires_at')->nullable()->after('otp_hash');
                }
                if (! Schema::hasColumn('doctor_kemenkes_consent_invites', 'otp_attempts')) {
                    $table->unsignedSmallInteger('otp_attempts')->default(0)->after('otp_expires_at');
                }
                if (! Schema::hasColumn('doctor_kemenkes_consent_invites', 'max_otp_attempts')) {
                    $table->unsignedSmallInteger('max_otp_attempts')->default(5)->after('otp_attempts');
                }
                if (! Schema::hasColumn('doctor_kemenkes_consent_invites', 'otp_consumed_at')) {
                    $table->timestamp('otp_consumed_at')->nullable()->after('max_otp_attempts');
                }
                if (! Schema::hasColumn('doctor_kemenkes_consent_invites', 'locked_at')) {
                    $table->timestamp('locked_at')->nullable()->index()->after('otp_consumed_at');
                }
                if (! Schema::hasColumn('doctor_kemenkes_consent_invites', 'last_failed_at')) {
                    $table->timestamp('last_failed_at')->nullable()->after('locked_at');
                }
                if (! Schema::hasColumn('doctor_kemenkes_consent_invites', 'last_failed_ip')) {
                    $table->string('last_failed_ip', 45)->nullable()->after('last_failed_at');
                }
                if (! Schema::hasColumn('doctor_kemenkes_consent_invites', 'verified_session_hash')) {
                    $table->string('verified_session_hash', 64)->nullable()->after('verified_at');
                }
                if (! Schema::hasColumn('doctor_kemenkes_consent_invites', 'verified_ua_hash')) {
                    $table->string('verified_ua_hash', 64)->nullable()->after('verified_session_hash');
                }
                if (! Schema::hasColumn('doctor_kemenkes_consent_invites', 'verified_ip')) {
                    $table->string('verified_ip', 45)->nullable()->after('verified_ua_hash');
                }
                if (! Schema::hasColumn('doctor_kemenkes_consent_invites', 'verified_expires_at')) {
                    $table->timestamp('verified_expires_at')->nullable()->after('verified_ip');
                }
                if (! Schema::hasColumn('doctor_kemenkes_consent_invites', 'superseded_at')) {
                    $table->timestamp('superseded_at')->nullable()->after('used_at');
                }
            });
        }
    }

    public function down(): void
    {
        // Schema migration is additive and idempotent
    }
};
