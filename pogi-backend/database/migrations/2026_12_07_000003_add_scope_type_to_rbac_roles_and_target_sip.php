<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rbac_roles') && ! Schema::hasColumn('rbac_roles', 'scope_type')) {
            Schema::table('rbac_roles', function (Blueprint $table): void {
                $table->string('scope_type', 16)->default('NATIONAL')->after('color');
            });

            DB::table('rbac_roles')->where('code', 'SUPER_ADMIN')->update(['scope_type' => 'NATIONAL']);
            DB::table('rbac_roles')->where('code', 'ADMIN_PUSAT')->update(['scope_type' => 'NATIONAL']);
            DB::table('rbac_roles')->where('code', 'ADMIN_POGI')->update(['scope_type' => 'PIC']);
            DB::table('rbac_roles')->where('code', 'ADMIN_CABANG')->update(['scope_type' => 'BRANCH']);
            DB::table('rbac_roles')->where('code', 'DOKTER')->update(['scope_type' => 'SELF']);
        }

        if (Schema::hasTable('sip_applications') && ! Schema::hasColumn('sip_applications', 'target_practice_sip_id')) {
            Schema::table('sip_applications', function (Blueprint $table): void {
                $table->string('target_practice_sip_id', 36)->nullable()->after('institution_id');
                $table->index('target_practice_sip_id', 'idx_sip_apps_target_sip');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('sip_applications') && Schema::hasColumn('sip_applications', 'target_practice_sip_id')) {
            Schema::table('sip_applications', function (Blueprint $table): void {
                $table->dropIndex('idx_sip_apps_target_sip');
                $table->dropColumn('target_practice_sip_id');
            });
        }

        if (Schema::hasTable('rbac_roles') && Schema::hasColumn('rbac_roles', 'scope_type')) {
            Schema::table('rbac_roles', function (Blueprint $table): void {
                $table->dropColumn('scope_type');
            });
        }
    }
};
