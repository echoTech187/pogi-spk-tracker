<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('doctors')) {
            return;
        }

        $driver = DB::getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE `doctors` MODIFY `npa_pogi` VARCHAR(50) NULL, MODIFY `sip_expiry_date` DATE NULL, MODIFY `whatsapp_number` VARCHAR(30) NULL');
        } elseif ($driver === 'pgsql') {
            DB::statement('ALTER TABLE doctors ALTER COLUMN npa_pogi DROP NOT NULL, ALTER COLUMN sip_expiry_date DROP NOT NULL, ALTER COLUMN whatsapp_number DROP NOT NULL');
        }
    }

    public function down(): void
    {
        // Leave columns nullable safely without risking data truncation
    }
};
