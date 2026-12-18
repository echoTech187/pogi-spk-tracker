<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pic_chat_messages')) {
            return;
        }

        Schema::table('pic_chat_messages', function (Blueprint $table) {
            if (!Schema::hasColumn('pic_chat_messages', 'attachment_path')) {
                $table->string('attachment_path', 255)->nullable()->after('body');
            }
            if (!Schema::hasColumn('pic_chat_messages', 'attachment_name')) {
                $table->string('attachment_name', 180)->nullable()->after('attachment_path');
            }
            if (!Schema::hasColumn('pic_chat_messages', 'attachment_mime')) {
                $table->string('attachment_mime', 80)->nullable()->after('attachment_name');
            }
            if (!Schema::hasColumn('pic_chat_messages', 'attachment_size')) {
                $table->unsignedInteger('attachment_size')->nullable()->after('attachment_mime');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('pic_chat_messages')) {
            return;
        }

        Schema::table('pic_chat_messages', function (Blueprint $table) {
            foreach (['attachment_size', 'attachment_mime', 'attachment_name', 'attachment_path'] as $col) {
                if (Schema::hasColumn('pic_chat_messages', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
