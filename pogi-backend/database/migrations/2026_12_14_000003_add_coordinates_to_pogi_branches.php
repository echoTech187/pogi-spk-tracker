<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pogi_branches')) {
            return;
        }

        Schema::table('pogi_branches', function (Blueprint $table) {
            if (!Schema::hasColumn('pogi_branches', 'latitude')) {
                $table->decimal('latitude', 9, 6)->nullable()->after('contact_phone');
            }
            if (!Schema::hasColumn('pogi_branches', 'longitude')) {
                $table->decimal('longitude', 9, 6)->nullable()->after('latitude');
            }
        });

        $coordsByCode = [
            'POGI-11'  => [5.548300, 95.323800],
            'POGI-12'  => [3.595200, 98.672200],
            'POGI-13'  => [-0.947100, 100.417200],
            'POGI-14'  => [0.507100, 101.447800],
            'POGI-21'  => [1.045600, 104.030500],
            'POGI-15'  => [-1.610100, 103.613100],
            'POGI-16'  => [-2.976100, 104.775400],
            'POGI-17'  => [-3.792800, 102.260800],
            'POGI-18'  => [-5.429200, 105.261000],
            'POGI-19'  => [-2.131600, 106.116900],
            'POGI-36'  => [-6.199400, 106.631700],
            'POGI-31'  => [-6.208800, 106.845600],
            'POGI-32'  => [-6.917500, 107.619100],
            'POGI-BMS' => [-7.424300, 109.230200],
            'POGI-33'  => [-6.966700, 110.416700],
            'POGI-SLO' => [-7.575500, 110.824300],
            'POGI-34'  => [-7.795600, 110.369500],
            'POGI-35'  => [-7.257500, 112.752100],
            'POGI-MLG' => [-7.966600, 112.632600],
            'POGI-51'  => [-8.670500, 115.212600],
            'POGI-52'  => [-8.583300, 116.116700],
            'POGI-53'  => [-10.177200, 123.607000],
            'POGI-61'  => [-0.026300, 109.342500],
            'POGI-62'  => [-2.216100, 113.913500],
            'POGI-63'  => [-3.319400, 114.590800],
            'POGI-64'  => [-1.237900, 116.852900],
            'POGI-65'  => [3.300000, 117.633300],
            'POGI-71'  => [1.474800, 124.842100],
            'POGI-75'  => [0.543500, 123.056800],
            'POGI-72'  => [-0.891700, 119.870700],
            'POGI-MKS' => [-5.147700, 119.432700],
            'POGI-74'  => [-3.998500, 122.512900],
            'POGI-81'  => [-3.695400, 128.181400],
            'POGI-82'  => [0.789300, 127.365800],
            'POGI-91'  => [-0.883300, 131.266700],
            'POGI-92'  => [-2.591600, 140.669000],
        ];

        foreach ($coordsByCode as $code => [$lat, $lng]) {
            DB::table('pogi_branches')
                ->where('branch_code', $code)
                ->update(['latitude' => $lat, 'longitude' => $lng]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('pogi_branches')) {
            return;
        }

        Schema::table('pogi_branches', function (Blueprint $table) {
            $cols = [];
            foreach (['latitude', 'longitude'] as $c) {
                if (Schema::hasColumn('pogi_branches', $c)) {
                    $cols[] = $c;
                }
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
