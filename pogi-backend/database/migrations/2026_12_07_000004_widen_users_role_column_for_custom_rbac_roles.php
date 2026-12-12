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
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                DB::statement('ALTER TABLE `users` MODIFY COLUMN `role` VARCHAR(64) NOT NULL');
            } elseif ($driver === 'pgsql') {
                DB::statement('ALTER TABLE users ALTER COLUMN role TYPE VARCHAR(64) USING role::text');
            }
        }
    }

    public function down(): void
    {
        // Intentionally left non-destructive so custom RBAC roles remain valid strings
    }
};
