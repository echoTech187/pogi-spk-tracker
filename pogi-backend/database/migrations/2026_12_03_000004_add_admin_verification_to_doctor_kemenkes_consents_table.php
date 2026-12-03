<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('doctor_kemenkes_consents')) {
            return;
        }

        Schema::table('doctor_kemenkes_consents', function (Blueprint $table) {
            if (!Schema::hasColumn('doctor_kemenkes_consents', 'admin_verification_status')) {
                $table->string('admin_verification_status', 30)->default('PENDING_REVIEW')->index()->after('status');
            }
            if (!Schema::hasColumn('doctor_kemenkes_consents', 'admin_verified_by_user_id')) {
                $table->char('admin_verified_by_user_id', 36)->nullable()->index()->after('admin_verification_status');
            }
            if (!Schema::hasColumn('doctor_kemenkes_consents', 'admin_verified_at')) {
                $table->timestamp('admin_verified_at')->nullable()->after('admin_verified_by_user_id');
            }
            if (!Schema::hasColumn('doctor_kemenkes_consents', 'admin_verification_notes')) {
                $table->text('admin_verification_notes')->nullable()->after('admin_verified_at');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('doctor_kemenkes_consents')) {
            return;
        }

        Schema::table('doctor_kemenkes_consents', function (Blueprint $table) {
            $drop = array_values(array_filter([
                'admin_verification_status',
                'admin_verified_by_user_id',
                'admin_verified_at',
                'admin_verification_notes',
            ], fn($col) => Schema::hasColumn('doctor_kemenkes_consents', $col)));
            if (!empty($drop)) {
                $table->dropColumn($drop);
            }
        });
    }
};
