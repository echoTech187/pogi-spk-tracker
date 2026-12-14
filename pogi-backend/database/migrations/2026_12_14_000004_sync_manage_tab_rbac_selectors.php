<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('rbac_permissions')) {
            return;
        }

        $selectorsByKey = [
            'menu.manage.doctor' => ['[data-rbac="menu.manage.doctor"]', '#tab-btn-doctor'],
            'menu.manage.institution' => ['[data-rbac="menu.manage.institution"]', '#tab-btn-institution'],
            'menu.manage.branch' => ['[data-rbac="menu.manage.branch"]', '#tab-btn-branch'],
            'menu.manage.event' => ['[data-rbac="menu.manage.event"]', '#tab-btn-event'],
            'menu.manage.category' => ['[data-rbac="menu.manage.category"]', '#tab-btn-category'],
            'menu.manage.user' => ['[data-rbac="menu.manage.user"]', '#tab-btn-user'],
            'menu.manage.settings' => ['[data-rbac="menu.manage.settings"]', '#tab-btn-settings'],
        ];

        $now = now();
        foreach ($selectorsByKey as $key => $selectors) {
            DB::table('rbac_permissions')
                ->where('key', $key)
                ->update([
                    'ui_selectors' => json_encode($selectors, JSON_UNESCAPED_SLASHES),
                    'updated_at' => $now,
                ]);
        }

        try {
            app(\App\Application\Services\RbacService::class)->clearCache();
        } catch (\Throwable $e) {
            // non-fatal
        }
    }

    public function down(): void
    {
        // No destructive rollback needed for ui_selectors enrichment
    }
};
