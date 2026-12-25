<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addIndexSafely('doctors', ['sip_expiry_date', 'deleted_at'], 'idx_doctors_sip_expiry_active');
        $this->addIndexSafely('doctors', ['assigned_pic_id', 'status', 'deleted_at'], 'idx_doctors_pic_status');
        $this->addIndexSafely('doctors', ['branch_id', 'status', 'deleted_at'], 'idx_doctors_branch_status');
        $this->addIndexSafely('pic_chat_threads', ['assigned_pic_id', 'status', 'last_message_at'], 'idx_pic_chat_pic_status_last');
        $this->addIndexSafely('pic_chat_threads', ['doctor_id', 'last_message_at'], 'idx_pic_chat_doctor_last');
        $this->addIndexSafely('pic_chat_messages', ['thread_id', 'created_at'], 'idx_pic_chat_msg_thread_created');
        $this->addIndexSafely('wa_message_queue', ['status', 'scheduled_at'], 'idx_wa_queue_status_sched');
    }

    public function down(): void
    {
        $this->dropIndexSafely('doctors', 'idx_doctors_sip_expiry_active');
        $this->dropIndexSafely('doctors', 'idx_doctors_pic_status');
        $this->dropIndexSafely('doctors', 'idx_doctors_branch_status');
        $this->dropIndexSafely('pic_chat_threads', 'idx_pic_chat_pic_status_last');
        $this->dropIndexSafely('pic_chat_threads', 'idx_pic_chat_doctor_last');
        $this->dropIndexSafely('pic_chat_messages', 'idx_pic_chat_msg_thread_created');
        $this->dropIndexSafely('wa_message_queue', 'idx_wa_queue_status_sched');
    }

    private function addIndexSafely(string $table, array $columns, string $indexName): void
    {
        if (!Schema::hasTable($table)) {
            return;
        }
        foreach ($columns as $col) {
            if (!Schema::hasColumn($table, $col)) {
                return;
            }
        }
        try {
            Schema::table($table, function (Blueprint $t) use ($columns, $indexName) {
                $t->index($columns, $indexName);
            });
        } catch (\Throwable) {
            // Index already exists on this database engine
        }
    }

    private function dropIndexSafely(string $table, string $indexName): void
    {
        if (!Schema::hasTable($table)) {
            return;
        }
        try {
            Schema::table($table, function (Blueprint $t) use ($indexName) {
                $t->dropIndex($indexName);
            });
        } catch (\Throwable) {
            // Non-fatal
        }
    }
};
