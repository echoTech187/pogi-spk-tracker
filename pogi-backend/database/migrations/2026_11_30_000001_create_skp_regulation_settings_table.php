<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('skp_regulation_settings')) {
            Schema::create('skp_regulation_settings', function (Blueprint $table) {
                $table->id();
                $table->string('regulation_name', 150)->default('KMK HK.01.07/MENKES/1561/2024');
                $table->decimal('target_total_credits', 5, 2)->default(160.00);
                $table->decimal('pct_pelayanan', 5, 2)->default(35.00);
                $table->decimal('target_pelayanan_credits', 5, 2)->default(56.00);
                $table->decimal('pct_pembelajaran', 5, 2)->default(45.00);
                $table->decimal('target_pembelajaran_credits', 5, 2)->default(72.00);
                $table->decimal('pct_pengabdian', 5, 2)->default(5.00);
                $table->decimal('target_pengabdian_credits', 5, 2)->default(8.00);
                $table->text('description')->nullable();
                $table->string('updated_by', 100)->nullable();
                $table->timestamps();
            });

            DB::table('skp_regulation_settings')->insert([
                'id' => 1,
                'regulation_name' => 'KMK HK.01.07/MENKES/1561/2024',
                'target_total_credits' => 160.00,
                'pct_pelayanan' => 35.00,
                'target_pelayanan_credits' => 56.00,
                'pct_pembelajaran' => 45.00,
                'target_pembelajaran_credits' => 72.00,
                'pct_pengabdian' => 5.00,
                'target_pengabdian_credits' => 8.00,
                'description' => 'Standar resmi Kemenkes RI KMK 1561/2024 (3 Poin Penilaian: Pelayanan, Pembelajaran, Pengabdian)',
                'updated_by' => 'SYSTEM',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('skp_regulation_settings');
    }
};
