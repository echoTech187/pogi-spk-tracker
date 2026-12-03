<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('doctor_kemenkes_consent_invites')) {
            return;
        }

        Schema::create('doctor_kemenkes_consent_invites', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('doctor_id', 36)->index();
            $table->char('created_by_user_id', 36)->nullable()->index();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at')->index();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_kemenkes_consent_invites');
    }
};
