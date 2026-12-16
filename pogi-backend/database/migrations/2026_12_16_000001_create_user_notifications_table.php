<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('user_notifications')) {
            Schema::create('user_notifications', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->char('user_id', 36)->index();
                $table->string('notif_key', 120)->nullable();
                $table->string('type', 40)->default('SYSTEM')->index(); // FOLLOW_UP, DOCUMENT, CHAT, SYSTEM
                $table->string('title', 180);
                $table->text('message');
                $table->string('action_url', 255)->nullable();
                $table->timestamp('read_at')->nullable()->index();
                $table->timestamps();

                $table->unique(['user_id', 'notif_key'], 'user_notifications_user_key_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_notifications');
    }
};
