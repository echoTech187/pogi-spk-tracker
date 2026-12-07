<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('doctor_additional_institutions')) {
            return;
        }

        Schema::create('doctor_additional_institutions', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('doctor_id', 36)->index();
            $table->char('institution_id', 36)->nullable()->index();
            $table->string('facility_name', 180)->nullable();
            $table->string('sip_number', 80)->nullable();
            $table->date('sip_expiry_date')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->unique(['doctor_id', 'institution_id'], 'uniq_doctor_add_inst');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_additional_institutions');
    }
};
