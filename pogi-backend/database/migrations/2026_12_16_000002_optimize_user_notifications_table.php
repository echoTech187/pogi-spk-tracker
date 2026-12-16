<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('user_notifications')) {
            return;
        }

        if (!Schema::hasColumn('user_notifications', 'doctor_id')) {
            Schema::table('user_notifications', function (Blueprint $table) {
                $table->char('doctor_id', 36)->nullable()->after('user_id');
                $table->index('doctor_id', 'user_notifications_doctor_idx');
            });
        }

        $indexes = collect(DB::select('SHOW INDEX FROM user_notifications'))->pluck('Key_name')->unique()->all();
        if (!in_array('user_notifications_user_read_created_idx', $indexes, true)) {
            Schema::table('user_notifications', function (Blueprint $table) {
                $table->index(['user_id', 'read_at', 'created_at'], 'user_notifications_user_read_created_idx');
            });
        }

        // Bersihkan baris yatim sebelum pasang foreign key
        DB::table('user_notifications')
            ->whereNotIn('user_id', DB::table('users')->select('id'))
            ->delete();

        $fkExists = DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('CONSTRAINT_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', 'user_notifications')
            ->where('CONSTRAINT_NAME', 'user_notifications_user_id_fk')
            ->exists();

        if (!$fkExists) {
            Schema::table('user_notifications', function (Blueprint $table) {
                $table->foreign('user_id', 'user_notifications_user_id_fk')
                    ->references('id')
                    ->on('users')
                    ->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('user_notifications')) {
            return;
        }

        Schema::table('user_notifications', function (Blueprint $table) {
            try {
                $table->dropForeign('user_notifications_user_id_fk');
            } catch (\Throwable $e) {
            }
            try {
                $table->dropIndex('user_notifications_user_read_created_idx');
            } catch (\Throwable $e) {
            }
            try {
                $table->dropIndex('user_notifications_doctor_idx');
            } catch (\Throwable $e) {
            }
            if (Schema::hasColumn('user_notifications', 'doctor_id')) {
                $table->dropColumn('doctor_id');
            }
        });
    }
};
