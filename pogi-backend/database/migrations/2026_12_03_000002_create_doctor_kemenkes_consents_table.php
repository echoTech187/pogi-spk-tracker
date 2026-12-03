<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('doctor_kemenkes_consents')) {
            return;
        }

        Schema::create('doctor_kemenkes_consents', function (Blueprint $table) {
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
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_kemenkes_consents');
    }
};
