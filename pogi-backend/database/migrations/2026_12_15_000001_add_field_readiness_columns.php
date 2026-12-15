<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('doctor_documents')) {
            Schema::table('doctor_documents', function (Blueprint $table) {
                if (!Schema::hasColumn('doctor_documents', 'storage_disk')) {
                    $table->string('storage_disk', 32)->nullable()->after('google_drive_url');
                }
                if (!Schema::hasColumn('doctor_documents', 'storage_path')) {
                    $table->string('storage_path', 512)->nullable()->after('storage_disk');
                }
                if (!Schema::hasColumn('doctor_documents', 'certificate_number')) {
                    $table->string('certificate_number', 120)->nullable()->after('file_name');
                    $table->index(['doctor_id', 'certificate_number'], 'idx_doc_doctor_cert_no');
                }
                if (!Schema::hasColumn('doctor_documents', 'service_period_start')) {
                    $table->date('service_period_start')->nullable()->after('certificate_number');
                }
                if (!Schema::hasColumn('doctor_documents', 'service_period_end')) {
                    $table->date('service_period_end')->nullable()->after('service_period_start');
                }
            });
        }

        if (Schema::hasTable('doctors')) {
            Schema::table('doctors', function (Blueprint $table) {
                if (!Schema::hasColumn('doctors', 'str_is_lifetime')) {
                    $table->boolean('str_is_lifetime')->default(true)->after('str_number');
                }
            });
        }

        if (Schema::hasTable('sip_applications')) {
            Schema::table('sip_applications', function (Blueprint $table) {
                if (!Schema::hasColumn('sip_applications', 'skip_pogi_recommendation')) {
                    $table->boolean('skip_pogi_recommendation')->default(false)->after('stage');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('sip_applications') && Schema::hasColumn('sip_applications', 'skip_pogi_recommendation')) {
            Schema::table('sip_applications', function (Blueprint $table) {
                $table->dropColumn('skip_pogi_recommendation');
            });
        }

        if (Schema::hasTable('doctors') && Schema::hasColumn('doctors', 'str_is_lifetime')) {
            Schema::table('doctors', function (Blueprint $table) {
                $table->dropColumn('str_is_lifetime');
            });
        }

        if (Schema::hasTable('doctor_documents')) {
            Schema::table('doctor_documents', function (Blueprint $table) {
                $cols = array_values(array_filter(
                    ['storage_disk', 'storage_path', 'certificate_number', 'service_period_start', 'service_period_end'],
                    fn ($col) => Schema::hasColumn('doctor_documents', $col)
                ));
                if (in_array('certificate_number', $cols, true)) {
                    try {
                        $table->dropIndex('idx_doc_doctor_cert_no');
                    } catch (\Throwable) {
                    }
                }
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
