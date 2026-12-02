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

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE `doctors` MODIFY `npa_pogi` VARCHAR(50) NULL, MODIFY `sip_expiry_date` DATE NULL, MODIFY `whatsapp_number` VARCHAR(30) NULL');
        }
    }

    public function down(): void
    {
        // Leave columns nullable safely without risking data truncation
    }
};
