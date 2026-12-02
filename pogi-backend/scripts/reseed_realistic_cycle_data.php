<?php
/**
 * Script untuk membuat variasi realistis 200 dokter POGI:
 * - Siklus 5 tahun tersebar merata di Tahun 1, Tahun 2, Tahun 3, Tahun 4, dan Tahun 5.
 * - Tanggal mulai (start_date) dan tanggal berakhir (end_date) berbeda-beda untuk tiap dokter.
 * - Capaian kredit SKP di 3 ranah proporsional sesuai KMK No. HK.01.07/MENKES/1111/2026.
 */

require __DIR__ . '/../vendor/autoload.php';
if (!in_array('--allow-demo-seed', $argv ?? [], true)) {
    fwrite(STDERR, "DIBATALKAN: Skrip demo dinonaktifkan untuk mode data riil. Jalankan dengan --allow-demo-seed hanya di lingkungan uji.\n");
    exit(1);
}
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\SkpRegulationSetting;

$settings = SkpRegulationSetting::getActiveSettings();
$now = Carbon::parse('2026-11-30 10:00:00');

echo "Menyiapkan variasi data 200 dokter berdasarkan KMK 1111/2026...\n";
echo "Target: Total={$settings->target_total_credits}, Pelayanan={$settings->target_pelayanan_credits}, Pembelajaran={$settings->target_pembelajaran_credits}, Pengabdian={$settings->target_pengabdian_credits}\n\n";

$doctors = DB::table('doctors')->orderBy('id')->get();
$totalDocs = $doctors->count();
echo "Total dokter ditemukan di database: {$totalDocs}\n";

$pelCategories = DB::table('event_categories')->where('domain', 'PELAYANAN')->pluck('id')->all();
$pembCategories = DB::table('event_categories')->where('domain', 'PEMBELAJARAN')->pluck('id')->all();
$pengCategories = DB::table('event_categories')->where('domain', 'PENGABDIAN')->pluck('id')->all();
$adminId = DB::table('users')->where('role', 'SUPER_ADMIN')->value('id') ?? DB::table('users')->value('id');

$yearCounts = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
$completeCount = 0;
$incompleteCount = 0;

foreach ($doctors as $idx => $doc) {
    // Tentukan tahun berjalan siklus (1 sampai 5)
    // Dian Aini diposisikan khusus di Tahun 5 (tertinggal) untuk demonstrasi fitur Kritis/Butuh Percepatan
    $isDianAini = ($doc->id === 'c0bcdd9e-284f-4da9-a79e-e63a2b3d1cda');
    
    if ($isDianAini) {
        $cycleYear = 5;
    } else {
        // Distribusi 40 dokter per tahun (40 x 5 = 200)
        $cycleYear = ($idx % 5) + 1;
    }
    $yearCounts[$cycleYear]++;

    // Variasikan tanggal mulai (start_date) berdasarkan tahun berjalan
    // Tahun 1: lewat 1-11 bulan (mulai akhir 2025 - 2026)
    // Tahun 2: lewat 13-23 bulan (mulai akhir 2024 - 2025)
    // Tahun 3: lewat 25-35 bulan (mulai akhir 2023 - 2024)
    // Tahun 4: lewat 37-47 bulan (mulai akhir 2022 - 2023)
    // Tahun 5: lewat 49-59 bulan (mulai akhir 2021 - 2022)
    $monthOffset = (($cycleYear - 1) * 12) + (($idx * 7) % 11) + 1;
    
    // Variasi hari (1 s/d 28)
    $day = (($idx * 13 + 3) % 27) + 1;
    
    if ($isDianAini) {
        $startDate = Carbon::create(2022, 3, 1, 0, 0, 0);
    } else {
        $startDate = $now->copy()->subMonths($monthOffset)->day($day);
    }
    $endDate = $startDate->copy()->addYears(5);

    // Hitung status dan capaian kredit SKP berdasarkan tahun berjalan
    $isComplete = false;
    
    if ($cycleYear === 1) {
        // Tahun 1: Prorata ~32 SKP
        $pel = round(12.0 + (($idx * 3.5) % 15), 1);   // 12.0 - 26.5
        $pemb = round(6.0 + (($idx * 2.1) % 9), 1);     // 6.0 - 14.5
        $peng = round(1.0 + (($idx * 0.7) % 2.5), 1);   // 1.0 - 3.4
        $total = $pel + $pemb + $peng;                  // ~19 - 44
    } elseif ($cycleYear === 2) {
        // Tahun 2: Prorata ~64 SKP
        $pel = round(30.0 + (($idx * 3.2) % 22), 1);   // 30.0 - 51.5
        $pemb = round(12.0 + (($idx * 2.3) % 12), 1);   // 12.0 - 23.5
        $peng = round(1.5 + (($idx * 0.8) % 3.0), 1);   // 1.5 - 4.4
        $total = $pel + $pemb + $peng;                  // ~44 - 78
    } elseif ($cycleYear === 3) {
        // Tahun 3: Prorata ~96 SKP
        $pel = round(50.0 + (($idx * 3.7) % 26), 1);   // 50.0 - 75.5
        $pemb = round(18.0 + (($idx * 2.5) % 14), 1);   // 18.0 - 31.5
        $peng = round(2.0 + (($idx * 0.9) % 4.0), 1);   // 2.0 - 5.9
        $total = $pel + $pemb + $peng;                  // ~70 - 112
    } elseif ($cycleYear === 4) {
        // Tahun 4: Prorata ~128 SKP
        // Sebagian kecil (misal 8 dokter) berprestasi tinggi / lulus lebih awal
        if (($idx % 5) === 0) {
            $isComplete = true;
            $pel = round(98.0 + (($idx * 2.1) % 14), 1);   // 98 - 111 (min 96)
            $pemb = round(34.0 + (($idx * 1.7) % 10), 1);  // 34 - 43 (min 32)
            $peng = round(4.0 + (($idx * 1.1) % 6), 1);    // 4 - 9.5 (min 3.2)
            $total = $pel + $pemb + $peng;                 // 160+
            if ($total < 160.0) $total = 160.5;
        } else {
            $pel = round(68.0 + (($idx * 3.1) % 24), 1);   // 68 - 91
            $pemb = round(22.0 + (($idx * 2.1) % 10), 1);  // 22 - 31.5
            $peng = round(2.5 + (($idx * 0.8) % 4.0), 1);  // 2.5 - 6.4
            $total = $pel + $pemb + $peng;                 // ~93 - 128
        }
    } else { // cycleYear === 5
        // Tahun 5: Target penuh 160 SKP
        if ($isDianAini) {
            // Sesuai screenshot: Pelayanan=24, Pembelajaran=16, Pengabdian=8, Total=48 (Tertinggal)
            $pel = 24.0;
            $pemb = 16.0;
            $peng = 8.0;
            $total = 48.0;
            $isComplete = false;
        } elseif (($idx % 3) !== 0) {
            // ~67% dokter tahun ke-5 telah memenuhi syarat (Complete)
            $isComplete = true;
            $pel = round(102.0 + (($idx * 2.3) % 16), 1);  // 102 - 117 (min 96)
            $pemb = round(35.0 + (($idx * 1.5) % 12), 1);  // 35 - 46 (min 32)
            $peng = round(5.0 + (($idx * 1.2) % 8), 1);    // 5 - 12.5 (min 3.2)
            $total = $pel + $pemb + $peng;                 // 162+
            if ($total < 160.0) $total = 162.0;
        } else {
            // Tertinggal di tahun ke-5 (butuh percepatan)
            $pel = round(55.0 + (($idx * 3.1) % 30), 1);   // 55 - 84 (defisit < 96)
            $pemb = round(22.0 + (($idx * 1.8) % 12), 1);  // 22 - 33
            $peng = round(2.5 + (($idx * 0.9) % 5), 1);    // 2.5 - 7
            $total = $pel + $pemb + $peng;                 // ~80 - 120
            $isComplete = false;
        }
    }

    if ($isComplete) {
        $completeCount++;
        $statusStr = 'COMPLETE';
    } else {
        $incompleteCount++;
        $statusStr = 'INCOMPLETE';
    }

    $flexTarget = round($settings->target_total_credits - ($settings->target_pelayanan_credits + $settings->target_pembelajaran_credits + $settings->target_pengabdian_credits), 1);

    // Update doctor_skp_periods
    DB::table('doctor_skp_periods')
        ->where('doctor_id', $doc->id)
        ->where('is_active', true)
        ->update([
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'target_total_credits' => (float) $settings->target_total_credits,
            'target_pelayanan_credits' => (float) $settings->target_pelayanan_credits,
            'target_pembelajaran_credits' => (float) $settings->target_pembelajaran_credits,
            'target_pengabdian_credits' => (float) $settings->target_pengabdian_credits,
            'target_flexibility_credits' => $flexTarget,
            'achieved_pelayanan_credits' => $pel,
            'achieved_pembelajaran_credits' => $pemb,
            'achieved_pengabdian_credits' => $peng,
            'achieved_total_credits' => $total,
            'is_completed' => $isComplete,
            'updated_at' => $now,
        ]);

    // Update doctors table
    DB::table('doctors')
        ->where('id', $doc->id)
        ->update([
            'status' => $statusStr,
            'sip_expiry_date' => $endDate->toDateString(),
            'dashboard_updated_at' => $now,
            'kemenkes_updated_at' => $now,
            'updated_at' => $now,
        ]);

    // Sync skp_entries to match achieved credits
    DB::table('skp_entries')
        ->where('doctor_id', $doc->id)
        ->where('domain', 'PELAYANAN')
        ->where('status', 'DONE')
        ->update(['credit_amount' => $pel]);

    DB::table('skp_entries')
        ->where('doctor_id', $doc->id)
        ->where('domain', 'PEMBELAJARAN')
        ->where('status', 'DONE')
        ->update(['credit_amount' => $pemb]);

    DB::table('skp_entries')
        ->where('doctor_id', $doc->id)
        ->where('domain', 'PENGABDIAN')
        ->where('status', 'DONE')
        ->update(['credit_amount' => $peng]);
}

echo "\n================ HASIL SINKRONISASI 200 DOKTER ================\n";
echo "Distribusi Tahun Berjalan:\n";
foreach ($yearCounts as $yr => $cnt) {
    echo "- Tahun ke-{$yr}: {$cnt} dokter\n";
}
echo "Status Akhir:\n";
echo "- COMPLETE: {$completeCount} dokter (" . round(($completeCount / $totalDocs) * 100, 1) . "%)\n";
echo "- INCOMPLETE: {$incompleteCount} dokter (" . round(($incompleteCount / $totalDocs) * 100, 1) . "%)\n";
echo "Semua tanggal start_date dan end_date telah dibuat unik bervariasi!\n";
echo "===============================================================\n";
