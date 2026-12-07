<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'role')) {
            $driver = DB::getDriverName();
            if ($driver === 'mysql') {
                DB::statement('ALTER TABLE `users` MODIFY COLUMN `role` VARCHAR(64) NOT NULL');
            }
        }
    }

    public function down(): void
    {
        // Intentionally left non-destructive so custom RBAC roles remain valid strings
    }
};
