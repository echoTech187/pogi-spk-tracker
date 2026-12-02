<?php

if (!in_array('--allow-demo-seed', $argv ?? [], true)) {
    fwrite(STDERR, "DIBATALKAN: Skrip demo dinonaktifkan untuk mode data riil. Jalankan dengan --allow-demo-seed hanya di lingkungan uji.\n");
    exit(1);
}

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;

echo "=== MEMULAI SINKRONISASI LOGBOOK MULTI-TAHUN SIKLUS 5 TAHUN (200 DOKTER) ===\n";

$now = Carbon::parse('2026-11-30 10:10:42');

// Categories
$catPelayanan = DB::table('event_categories')->where('domain', 'PELAYANAN')->pluck('id')->all();
$catPembelajaran = DB::table('event_categories')->where('domain', 'PEMBELAJARAN')->pluck('id')->all();
$catPengabdian = DB::table('event_categories')->where('domain', 'PENGABDIAN')->pluck('id')->all();

$titlesPelayanan = [
    'Logbook Pelayanan Tindakan Obstetri & PONEK',
    'Pelayanan Rawat Jalan & Poli Kebidanan',
    'Visite Pasien & Penanganan Kasus Maternal Resiko Tinggi',
    'Logbook Asuhan Kebidanan & Tindakan Partus Spontan/SC',
    'Pelayanan Jaga IGD Maternal & Konsultasi Rujukan Cito',
];

$titlesPembelajaran = [
    'Partisipasi Simposium Ilmiah Nasional POGI',
    'Workshop USG Fetomaternal & Deteksi Dini Anomali Janin',
    'Webinar Penanganan Kegawatdaruratan Perdarahan Pascasalin',
    'Pelatihan Keterampilan Klinis Bedah Obstetri Minimal Invasif',
    'Simposium Terpadu Penatalaksanaan Preeklampsia Berat',
];

$titlesPengabdian = [
    'Bakti Sosial & Pemeriksaan USG Gratis Ibu Hamil',
    'Penyuluhan Program KB & Deteksi Dini Kanker Serviks',
    'Edukasi Pencegahan Stunting & Nutrisi 1000 Hari Pertama Kehidupan',
    'Pelayanan Skrining Kesehatan Reproduksi Remaja & Calon Pengantin',
];

$doctors = DB::table('doctors')->orderBy('created_at')->get();
$totalDocs = count($doctors);
echo "Memproses {$totalDocs} dokter...\n";

// Bersihkan entri lama dan dokumen terkait
DB::table('doctor_documents')->truncate();
DB::table('skp_entries')->truncate();

$totalEntriesCreated = 0;
$totalDocsCreated = 0;

foreach ($doctors as $idx => $doc) {
    $period = DB::table('doctor_skp_periods')
        ->where('doctor_id', $doc->id)
        ->where('is_active', true)
        ->first();

    if (!$period) continue;

    $startDate = Carbon::parse($period->start_date);
    $endDate = Carbon::parse($period->end_date);
    $elapsedMonths = min(60, max(0, $startDate->diffInMonths($now)));
    $cycleYear = min(5, max(1, (int) floor($elapsedMonths / 12) + 1));

    $totalPel = (float) $period->achieved_pelayanan_credits;
    $totalPemb = (float) $period->achieved_pembelajaran_credits;
    $totalPeng = (float) $period->achieved_pengabdian_credits;

    // Tentukan bobot pembagian kredit per tahun (1 .. $cycleYear)
    // Supaya progres tiap tahun terlihat proporsional bertahap
    $yearWeights = [];
    $weightSum = 0;
    for ($y = 1; $y <= $cycleYear; $y++) {
        // Berat dasar ~ 1.0, tahun terakhir sedikit variasi
        $w = ($y === $cycleYear) ? 0.9 : 1.0;
        $yearWeights[$y] = $w;
        $weightSum += $w;
    }

    $accumulatedPel = 0;
    $accumulatedPemb = 0;
    $accumulatedPeng = 0;

    for ($y = 1; $y <= $cycleYear; $y++) {
        $yearStart = $startDate->copy()->addYears($y - 1);
        $yearEnd = ($y === $cycleYear) ? $now->copy() : $startDate->copy()->addYears($y);

        // Jika tahun berjalan dan rentang tanggal sempit, pastikan tidak error
        if ($yearEnd->lte($yearStart)) {
            $yearEnd = $yearStart->copy()->addDays(20);
        }

        $fraction = $yearWeights[$y] / $weightSum;

        if ($y === $cycleYear) {
            $yPel = round($totalPel - $accumulatedPel, 1);
            $yPemb = round($totalPemb - $accumulatedPemb, 1);
            $yPeng = round($totalPeng - $accumulatedPeng, 1);
        } else {
            $yPel = round($totalPel * $fraction, 1);
            $yPemb = round($totalPemb * $fraction, 1);
            $yPeng = round($totalPeng * $fraction, 1);
            $accumulatedPel += $yPel;
            $accumulatedPemb += $yPemb;
            $accumulatedPeng += $yPeng;
        }

        $spanDays = max(5, $yearStart->diffInDays($yearEnd));

        // 1. Entri Pelayanan untuk Tahun $y
        if ($yPel > 0) {
            $datePel = $yearStart->copy()->addDays(rand(2, max(3, (int) ($spanDays * 0.4))));
            if ($datePel->gt($now)) $datePel = $now->copy()->subDays(rand(1, 10));

            $entryId = Str::uuid()->toString();
            $catId = $catPelayanan[array_rand($catPelayanan)];
            $title = $titlesPelayanan[($idx + $y) % count($titlesPelayanan)] . " (Thn-{$y})";

            DB::table('skp_entries')->insert([
                'id' => $entryId,
                'doctor_id' => $doc->id,
                'period_id' => $period->id,
                'event_id' => null,
                'category_id' => $catId,
                'domain' => 'PELAYANAN',
                'title' => $title,
                'activity_date' => $datePel->toDateString(),
                'credit_amount' => $yPel,
                'status' => 'DONE',
                'verified_at' => $datePel->copy()->addDays(2),
                'created_at' => $datePel,
                'updated_at' => $datePel,
            ]);
            $totalEntriesCreated++;

            // Berkas bukti
            $docId = Str::uuid()->toString();
            DB::table('doctor_documents')->insert([
                'id' => $docId,
                'doctor_id' => $doc->id,
                'skp_entry_id' => $entryId,
                'document_type' => 'LOGBOOK_PELAYANAN',
                'file_name' => "Logbook_Klinis_Thn{$y}_{$doc->id}.pdf",
                'google_drive_url' => "https://drive.google.com/file/d/1pel{$idx}yr{$y}abc/view?usp=sharing",
                'file_size_bytes' => rand(1500000, 3500000),
                'mime_type' => 'application/pdf',
                'is_verified' => 1,
                'created_at' => $datePel,
            ]);
            $totalDocsCreated++;
        }

        // 2. Entri Pembelajaran untuk Tahun $y
        if ($yPemb > 0) {
            $datePemb = $yearStart->copy()->addDays(rand(max(4, (int) ($spanDays * 0.45)), max(5, (int) ($spanDays * 0.75))));
            if ($datePemb->gt($now)) $datePemb = $now->copy()->subDays(rand(2, 12));

            $entryId = Str::uuid()->toString();
            $catId = $catPembelajaran[array_rand($catPembelajaran)];
            $title = $titlesPembelajaran[($idx + $y) % count($titlesPembelajaran)] . " (Thn-{$y})";

            DB::table('skp_entries')->insert([
                'id' => $entryId,
                'doctor_id' => $doc->id,
                'period_id' => $period->id,
                'event_id' => null,
                'category_id' => $catId,
                'domain' => 'PEMBELAJARAN',
                'title' => $title,
                'activity_date' => $datePemb->toDateString(),
                'credit_amount' => $yPemb,
                'status' => 'DONE',
                'verified_at' => $datePemb->copy()->addDays(1),
                'created_at' => $datePemb,
                'updated_at' => $datePemb,
            ]);
            $totalEntriesCreated++;

            $docId = Str::uuid()->toString();
            DB::table('doctor_documents')->insert([
                'id' => $docId,
                'doctor_id' => $doc->id,
                'skp_entry_id' => $entryId,
                'document_type' => 'SERTIFIKAT_PEMBELAJARAN',
                'file_name' => "Sertifikat_Simposium_Thn{$y}_{$doc->id}.pdf",
                'google_drive_url' => "https://drive.google.com/file/d/1pemb{$idx}yr{$y}xyz/view?usp=sharing",
                'file_size_bytes' => rand(1200000, 2800000),
                'mime_type' => 'application/pdf',
                'is_verified' => 1,
                'created_at' => $datePemb,
            ]);
            $totalDocsCreated++;
        }

        // 3. Entri Pengabdian untuk Tahun $y
        if ($yPeng > 0) {
            $datePeng = $yearStart->copy()->addDays(rand(max(6, (int) ($spanDays * 0.8)), max(7, $spanDays - 2)));
            if ($datePeng->gt($now)) $datePeng = $now->copy()->subDays(rand(3, 14));

            $entryId = Str::uuid()->toString();
            $catId = $catPengabdian[array_rand($catPengabdian)];
            $title = $titlesPengabdian[($idx + $y) % count($titlesPengabdian)] . " (Thn-{$y})";

            DB::table('skp_entries')->insert([
                'id' => $entryId,
                'doctor_id' => $doc->id,
                'period_id' => $period->id,
                'event_id' => null,
                'category_id' => $catId,
                'domain' => 'PENGABDIAN',
                'title' => $title,
                'activity_date' => $datePeng->toDateString(),
                'credit_amount' => $yPeng,
                'status' => 'DONE',
                'verified_at' => $datePeng->copy()->addDays(3),
                'created_at' => $datePeng,
                'updated_at' => $datePeng,
            ]);
            $totalEntriesCreated++;

            $docId = Str::uuid()->toString();
            DB::table('doctor_documents')->insert([
                'id' => $docId,
                'doctor_id' => $doc->id,
                'skp_entry_id' => $entryId,
                'document_type' => 'SURAT_TUGAS_PENGABDIAN',
                'file_name' => "SuratTugas_Baksos_Thn{$y}_{$doc->id}.pdf",
                'google_drive_url' => "https://drive.google.com/file/d/1peng{$idx}yr{$y}qwe/view?usp=sharing",
                'file_size_bytes' => rand(900000, 2200000),
                'mime_type' => 'application/pdf',
                'is_verified' => 1,
                'created_at' => $datePeng,
            ]);
            $totalDocsCreated++;
        }
    }

    // Cek apakah dokter memenuhi syarat COMPLETE:
    // 1. Total SKP >= 160 SKP
    // 2. Tiga ranah wajib sudah 100% semua (Pelayanan, Pengabdian, Pembelajaran)
    $targetTotal = (float) ($period->target_total_credits ?: 160.0);
    $achievedTotal = (float) ($period->achieved_total_credits ?: ($totalPel + $totalPemb + $totalPeng));
    $isCompleteDoc = ($achievedTotal >= $targetTotal)
        && ($period->achieved_pelayanan_credits >= ($period->target_pelayanan_credits ?: 96))
        && ($period->achieved_pengabdian_credits >= ($period->target_pengabdian_credits ?: 3.2))
        && ($period->achieved_pembelajaran_credits >= ($period->target_pembelajaran_credits ?: 32));

    if ($isCompleteDoc) {
        // Dokter COMPLETE: Seluruh dokumen dan kredit sudah terverifikasi 100%, tidak ada kredit tertinggal/pending
        DB::table('doctors')->where('id', $doc->id)->update([
            'status' => 'COMPLETE',
            'dashboard_updated_at' => $now,
            'kemenkes_updated_at' => $now,
        ]);
        DB::table('doctor_skp_periods')->where('id', $period->id)->update(['is_completed' => 1]);
    } else {
        DB::table('doctors')->where('id', $doc->id)->update([
            'status' => 'INCOMPLETE',
            'dashboard_updated_at' => $now,
            'kemenkes_updated_at' => $now,
        ]);
        DB::table('doctor_skp_periods')->where('id', $period->id)->update(['is_completed' => 0]);

        // 4. Tambahkan 1 entri PENDING di tahun berjalan HANYA untuk dokter INCOMPLETE untuk simulasi verifikasi
        $pendingCredit = 3.5;
        $pendingDate = $now->copy()->subDays(rand(1, 8));
        $pendingEntryId = Str::uuid()->toString();
        $catId = $catPembelajaran[array_rand($catPembelajaran)];

        DB::table('skp_entries')->insert([
            'id' => $pendingEntryId,
            'doctor_id' => $doc->id,
            'period_id' => $period->id,
            'event_id' => null,
            'category_id' => $catId,
            'domain' => 'PEMBELAJARAN',
            'title' => "Pengajuan Verifikasi Bukti Fisik Webinar Obgyn (Tahun Berjalan)",
            'activity_date' => $pendingDate->toDateString(),
            'credit_amount' => $pendingCredit,
            'status' => 'SUBMITTED',
            'verified_at' => null,
            'created_at' => $pendingDate,
            'updated_at' => $pendingDate,
        ]);
        $totalEntriesCreated++;

        // Tambahkan berkas Google Drive untuk entri pending ini agar statusnya "Menunggu Verifikasi"
        $docId = Str::uuid()->toString();
        DB::table('doctor_documents')->insert([
            'id' => $docId,
            'doctor_id' => $doc->id,
            'skp_entry_id' => $pendingEntryId,
            'document_type' => 'SERTIFIKAT_PEMBELAJARAN',
            'file_name' => "Sertifikat_Webinar_Pending_{$doc->id}.pdf",
            'google_drive_url' => "https://drive.google.com/file/d/1pend{$idx}xyz/view?usp=sharing",
            'file_size_bytes' => rand(1200000, 2500000),
            'mime_type' => 'application/pdf',
            'is_verified' => 0,
            'created_at' => $pendingDate,
        ]);
        $totalDocsCreated++;
    }
}

echo "\n================ HASIL SINKRONISASI LOGBOOK ================\n";
echo "Total Entri SKP Dibuat: {$totalEntriesCreated}\n";
echo "Total Berkas Dokumen Dibuat: {$totalDocsCreated}\n";
echo "Setiap dokter sekarang memiliki entri kegiatan yang tersebar di tahun ke-1 s/d tahun berjalannya!\n";
echo "============================================================\n";
