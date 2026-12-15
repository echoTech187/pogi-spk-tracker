<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pic_chat_threads')) {
            Schema::create('pic_chat_threads', function (Blueprint $table) {
                $table->char('id', 36)->primary();
                $table->string('ticket_code', 32)->unique();
                $table->char('doctor_id', 36)->index();
                $table->char('assigned_pic_id', 36)->nullable()->index();
                $table->char('branch_id', 36)->nullable()->index();
                $table->string('topic_code', 40);
                $table->string('topic_label', 120);
                $table->string('service_code', 60);
                $table->string('service_label', 160);
                $table->string('status', 20)->default('OPEN')->index();
                $table->unsignedInteger('unread_for_pic')->default(0);
                $table->unsignedInteger('unread_for_doctor')->default(0);
                $table->timestamp('last_message_at')->nullable()->index();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('pic_chat_messages')) {
            Schema::create('pic_chat_messages', function (Blueprint $table) {
                $table->char('id', 36)->primary();
                $table->char('thread_id', 36)->index();
                $table->char('sender_user_id', 36)->nullable();
                $table->string('sender_role', 20); // DOKTER, PIC, SYSTEM
                $table->string('sender_name', 120);
                $table->text('body');
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pic_chat_messages');
        Schema::dropIfExists('pic_chat_threads');
    }
};
