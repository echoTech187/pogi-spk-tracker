<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sip_applications')) {
            return;
        }

        Schema::create('sip_applications', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('doctor_id', 36)->index();
            $table->char('branch_id', 36)->nullable()->index();
            $table->string('province_id', 16)->nullable()->index();
            $table->char('institution_id', 36)->nullable()->index();
            $table->string('application_code', 50)->unique();
            $table->string('application_type', 30)->default('PERPANJANGAN'); // BARU | PERPANJANGAN | MUTASI_TEMPAT
            $table->string('stage', 40)->default('PENGAJUAN')->index(); // PENGAJUAN | CEK_SKP_BERKAS | REKOMENDASI_POGI | PROSES_DINKES_PTSP | SIP_TERBIT
            $table->boolean('skp_verified')->default(false);
            $table->boolean('documents_complete')->default(false);
            $table->string('recommendation_letter_number', 120)->nullable();
            $table->timestamp('recommendation_issued_at')->nullable();
            $table->string('dinkes_submission_number', 120)->nullable();
            $table->timestamp('dinkes_submitted_at')->nullable();
            $table->string('issued_sip_number', 120)->nullable();
            $table->date('issued_sip_expiry_date')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->string('facility_name', 180)->nullable();
            $table->text('notes')->nullable();
            $table->char('handled_by_user_id', 36)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sip_applications');
    }
};
