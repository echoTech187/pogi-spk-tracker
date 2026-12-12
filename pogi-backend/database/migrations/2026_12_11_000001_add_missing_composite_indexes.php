<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $ensureIndex = function (string $table, array $columns, string $indexName): void {
            if (!Schema::hasTable($table)) {
                return;
            }
            foreach ($columns as $col) {
                if (!Schema::hasColumn($table, $col)) {
                    return;
                }
            }
            try {
                $existing = collect(Schema::getIndexes($table))->pluck('name')->all();
                if (in_array($indexName, $existing, true)) {
                    return;
                }
            } catch (\Throwable) {
                // Continue with best-effort creation
            }
            Schema::table($table, function (Blueprint $t) use ($columns, $indexName) {
                $t->index($columns, $indexName);
            });
        };

        $ensureIndex('doctor_documents', ['skp_entry_id', 'deleted_at'], 'idx_doctor_docs_entry_deleted');
        $ensureIndex('doctor_documents', ['verified_by_user_id'], 'idx_doctor_docs_verifier');
        $ensureIndex('skp_entries', ['event_id'], 'idx_skp_entries_event');
        $ensureIndex('skp_entries', ['verified_by_user_id'], 'idx_skp_entries_verifier');
        $ensureIndex('wa_message_queue', ['status', 'scheduled_at'], 'idx_wa_queue_status_sched');
        $ensureIndex('wa_message_queue', ['campaign_id'], 'idx_wa_queue_campaign');
        $ensureIndex('audit_logs', ['entity_id', 'created_at'], 'idx_audit_entity_created');
        $ensureIndex('doctors', ['assigned_pic_id', 'status'], 'idx_doctors_pic_status');
        $ensureIndex('doctors', ['sip_expiry_date'], 'idx_doctors_sip_expiry');
        $ensureIndex('verifier_performance_logs', ['doctor_id', 'created_at'], 'idx_verifier_perf_doc_date');
    }

    public function down(): void
    {
        $dropIndex = function (string $table, string $indexName): void {
            if (!Schema::hasTable($table)) {
                return;
            }
            try {
                $existing = collect(Schema::getIndexes($table))->pluck('name')->all();
                if (!in_array($indexName, $existing, true)) {
                    return;
                }
                Schema::table($table, function (Blueprint $t) use ($indexName) {
                    $t->dropIndex($indexName);
                });
            } catch (\Throwable) {
                // Ignore if already absent
            }
        };

        $dropIndex('doctor_documents', 'idx_doctor_docs_entry_deleted');
        $dropIndex('doctor_documents', 'idx_doctor_docs_verifier');
        $dropIndex('skp_entries', 'idx_skp_entries_event');
        $dropIndex('skp_entries', 'idx_skp_entries_verifier');
        $dropIndex('wa_message_queue', 'idx_wa_queue_status_sched');
        $dropIndex('wa_message_queue', 'idx_wa_queue_campaign');
        $dropIndex('audit_logs', 'idx_audit_entity_created');
        $dropIndex('doctors', 'idx_doctors_pic_status');
        $dropIndex('doctors', 'idx_doctors_sip_expiry');
        $dropIndex('verifier_performance_logs', 'idx_verifier_perf_doc_date');
    }
};
