<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Sinkronisasi daftar resmi 35 Cabang POGI sesuai https://www.pogi.or.id/branch/list
     * serta mengaktifkan default izin btn.portal.upload_doc untuk role DOKTER.
     */
    public function up(): void
    {
        $official = [
            ['code' => 'POGI-11', 'name' => 'POGI Cabang Aceh', 'prov' => '11'],
            ['code' => 'POGI-51', 'name' => 'POGI Cabang Bali', 'prov' => '51'],
            ['code' => 'POGI-19', 'name' => 'POGI Cabang Bangka Belitung', 'prov' => '19'],
            ['code' => 'POGI-36', 'name' => 'POGI Cabang Banten', 'prov' => '36'],
            ['code' => 'POGI-BMS', 'name' => 'POGI Cabang Banyumas', 'prov' => '33'],
            ['code' => 'POGI-17', 'name' => 'POGI Cabang Bengkulu', 'prov' => '17'],
            ['code' => 'POGI-75', 'name' => 'POGI Cabang Gorontalo', 'prov' => '75'],
            ['code' => 'POGI-31', 'name' => 'POGI Cabang Jakarta', 'prov' => '31'],
            ['code' => 'POGI-15', 'name' => 'POGI Cabang Jambi', 'prov' => '15'],
            ['code' => 'POGI-32', 'name' => 'POGI Cabang Jawa Barat', 'prov' => '32'],
            ['code' => 'POGI-61', 'name' => 'POGI Cabang Kalimantan Barat', 'prov' => '61'],
            ['code' => 'POGI-63', 'name' => 'POGI Cabang Kalimantan Selatan', 'prov' => '63'],
            ['code' => 'POGI-62', 'name' => 'POGI Cabang Kalimantan Tengah', 'prov' => '62'],
            ['code' => 'POGI-64', 'name' => 'POGI Cabang Kalimantan Timur', 'prov' => '64'],
            ['code' => 'POGI-65', 'name' => 'POGI Cabang Kalimantan Utara', 'prov' => '65'],
            ['code' => 'POGI-18', 'name' => 'POGI Cabang Lampung', 'prov' => '18'],
            ['code' => 'POGI-MKS', 'name' => 'POGI Cabang Makassar', 'prov' => '73'],
            ['code' => 'POGI-MLG', 'name' => 'POGI Cabang Malang', 'prov' => '35'],
            ['code' => 'POGI-81', 'name' => 'POGI Cabang Maluku', 'prov' => '81'],
            ['code' => 'POGI-82', 'name' => 'POGI Cabang Maluku Utara', 'prov' => '82'],
            ['code' => 'POGI-52', 'name' => 'POGI Cabang NTB', 'prov' => '52'],
            ['code' => 'POGI-53', 'name' => 'POGI Cabang NTT', 'prov' => '53'],
            ['code' => 'POGI-92', 'name' => 'POGI Cabang Papua', 'prov' => '92'],
            ['code' => 'POGI-91', 'name' => 'POGI Cabang Papua Barat', 'prov' => '91'],
            ['code' => 'POGI-14', 'name' => 'POGI Cabang Riau', 'prov' => '14'],
            ['code' => 'POGI-33', 'name' => 'POGI Cabang Semarang', 'prov' => '33'],
            ['code' => 'POGI-72', 'name' => 'POGI Cabang Sulawesi Tengah', 'prov' => '72'],
            ['code' => 'POGI-74', 'name' => 'POGI Cabang Sulawesi Tenggara', 'prov' => '74'],
            ['code' => 'POGI-71', 'name' => 'POGI Cabang Sulawesi Utara', 'prov' => '71'],
            ['code' => 'POGI-13', 'name' => 'POGI Cabang Sumatera Barat', 'prov' => '13'],
            ['code' => 'POGI-16', 'name' => 'POGI Cabang Sumatera Selatan', 'prov' => '16'],
            ['code' => 'POGI-12', 'name' => 'POGI Cabang Sumatera Utara', 'prov' => '12'],
            ['code' => 'POGI-35', 'name' => 'POGI Cabang Surabaya', 'prov' => '35'],
            ['code' => 'POGI-SLO', 'name' => 'POGI Cabang Surakarta', 'prov' => '33'],
            ['code' => 'POGI-34', 'name' => 'POGI Cabang Yogyakarta', 'prov' => '34'],
        ];

        $now = now();
        $validProvIds = DB::table('provinces')->pluck('id')->all();
        if (empty($validProvIds)) {
            return;
        }

        // Map old non-official branch codes to official codes before cleanup
        $remapCodes = [
            'POGI-93' => 'POGI-92', // Papua Selatan -> Papua
            'POGI-94' => 'POGI-92', // Papua Tengah -> Papua
            'POGI-95' => 'POGI-92', // Papua Pegunungan -> Papua
            'POGI-96' => 'POGI-91', // Papua Barat Daya -> Papua Barat
            'POGI-76' => 'POGI-MKS', // Sulawesi Barat -> Makassar
            'POGI-73' => 'POGI-MKS', // Sulawesi Selatan -> Makassar
        ];

        // Upsert all 35 official branches by branch_code
        foreach ($official as $b) {
            if (!in_array($b['prov'], $validProvIds, true)) {
                continue;
            }
            $existing = DB::table('pogi_branches')->where('branch_code', $b['code'])->first();
            if ($existing) {
                DB::table('pogi_branches')->where('id', $existing->id)->update([
                    'branch_name' => $b['name'],
                    'province_id' => $b['prov'],
                    'updated_at' => $now,
                ]);
            } else {
                DB::table('pogi_branches')->insert([
                    'id' => (string) Str::uuid(),
                    'province_id' => $b['prov'],
                    'branch_code' => $b['code'],
                    'branch_name' => $b['name'],
                    'secretariat_address' => 'Sekretariat ' . $b['name'],
                    'contact_email' => 'sekretariat.' . strtolower(str_replace('POGI-', '', $b['code'])) . '@pogi.or.id',
                    'contact_phone' => '081200000035',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $officialIds = DB::table('pogi_branches')
            ->whereIn('branch_code', array_column($official, 'code'))
            ->pluck('id', 'branch_code')
            ->all();

        // Remap references from legacy extra branches (73, 76, 93, 94, 95, 96)
        foreach ($remapCodes as $oldCode => $newCode) {
            $oldId = DB::table('pogi_branches')->where('branch_code', $oldCode)->value('id');
            $newId = $officialIds[$newCode] ?? null;
            if ($oldId && $newId && $oldId !== $newId) {
                DB::table('doctors')->where('branch_id', $oldId)->update(['branch_id' => $newId]);
                DB::table('institutions')->where('branch_id', $oldId)->update(['branch_id' => $newId]);
                DB::table('users')->where('branch_id', $oldId)->update(['branch_id' => $newId]);
                if (\Illuminate\Support\Facades\Schema::hasColumn('monthly_cutoff_snapshots', 'branch_id')) {
                    DB::table('monthly_cutoff_snapshots')->where('branch_id', $oldId)->delete();
                }
                DB::table('pogi_branches')->where('id', $oldId)->delete();
            }
        }

        // Enable btn.portal.upload_doc for DOKTER via RbacService
        if (DB::getSchemaBuilder()->hasTable('rbac_role_permissions')) {
            app(\App\Application\Services\RbacService::class)->updateMatrix([
                'DOKTER' => ['btn.portal.upload_doc' => true],
            ]);
        }
    }

    public function down(): void
    {
        // Non-destructive sync migration
    }
};
