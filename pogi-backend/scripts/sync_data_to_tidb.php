<?php

echo "=== MEMULAI SINKRONISASI DATA DARI LOCAL MYSQL KE TIDB CLOUD ===\n";

function loadEnvFile(string $path): array {
    $vars = [];
    if (!is_file($path)) {
        return $vars;
    }
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        $vars[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
    }
    return $vars;
}

$localEnv = loadEnvFile(__DIR__ . '/../.env');
$tidbEnv  = loadEnvFile(__DIR__ . '/../.env.production');

$localHost = getenv('LOCAL_DB_HOST') ?: ($localEnv['DB_HOST'] ?? '127.0.0.1');
$localPort = getenv('LOCAL_DB_PORT') ?: ($localEnv['DB_PORT'] ?? '3306');
$localDb   = getenv('LOCAL_DB_NAME') ?: ($localEnv['DB_DATABASE'] ?? 'pogi_skp_tracker');
$localUser = getenv('LOCAL_DB_USER') ?: ($localEnv['DB_USERNAME'] ?? 'root');
$localPass = getenv('LOCAL_DB_PASS') ?: ($localEnv['DB_PASSWORD'] ?? 'root');

$tidbHost = getenv('TIDB_HOST') ?: ($tidbEnv['DB_HOST'] ?? '');
$tidbPort = getenv('TIDB_PORT') ?: ($tidbEnv['DB_PORT'] ?? '4000');
$tidbDb   = getenv('TIDB_DATABASE') ?: ($tidbEnv['DB_DATABASE'] ?? 'pogi_skp_tracker');
$tidbUser = getenv('TIDB_USERNAME') ?: ($tidbEnv['DB_USERNAME'] ?? '');
$tidbPass = getenv('TIDB_PASSWORD') ?: ($tidbEnv['DB_PASSWORD'] ?? '');

if (!$tidbHost || !$tidbUser || !$tidbPass) {
    fwrite(STDERR, "Error: TiDB credentials not found. Set TIDB_HOST/TIDB_USERNAME/TIDB_PASSWORD or configure pogi-backend/.env.production.\n");
    exit(1);
}

// Koneksi local MySQL
$localPdo = new PDO("mysql:host={$localHost};port={$localPort};dbname={$localDb};charset=utf8mb4", $localUser, $localPass, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => false, // streaming (unbuffered)
]);

// Koneksi TiDB Cloud
$tidbCaPath = file_exists(__DIR__ . '/../config/cacert.pem')
    ? __DIR__ . '/../config/cacert.pem'
    : '/etc/ssl/certs/ca-certificates.crt';
$connectTidb = function () use ($tidbHost, $tidbPort, $tidbDb, $tidbUser, $tidbPass, $tidbCaPath): PDO {
    $pdo = new PDO("mysql:host={$tidbHost};port={$tidbPort};dbname={$tidbDb};charset=utf8mb4", $tidbUser, $tidbPass, [
        PDO::MYSQL_ATTR_SSL_CA                 => $tidbCaPath,
        PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => true,
        PDO::ATTR_ERRMODE                      => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE         => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT                    => 120,
    ]);
    $pdo->exec("SET wait_timeout=300");
    $pdo->exec("SET interactive_timeout=300");
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
    return $pdo;
};

$tidbPdo = $connectTidb();

echo "1. Terhubung ke Local MySQL dan TiDB Cloud.\n";

// 1. Pastikan skp_regulation_settings ada di TiDB
$tidbPdo->exec("
    CREATE TABLE IF NOT EXISTS `skp_regulation_settings` (
      `id` bigint unsigned NOT NULL AUTO_INCREMENT,
      `regulation_name` varchar(150) NOT NULL DEFAULT 'KMK HK.01.07/MENKES/1111/2026',
      `target_total_credits` decimal(5,2) NOT NULL DEFAULT '160.00',
      `pct_pelayanan` decimal(5,2) NOT NULL DEFAULT '60.00',
      `target_pelayanan_credits` decimal(5,2) NOT NULL DEFAULT '96.00',
      `pct_pembelajaran` decimal(5,2) NOT NULL DEFAULT '20.00',
      `target_pembelajaran_credits` decimal(5,2) NOT NULL DEFAULT '32.00',
      `pct_pengabdian` decimal(5,2) NOT NULL DEFAULT '2.00',
      `target_pengabdian_credits` decimal(5,2) NOT NULL DEFAULT '3.20',
      `description` text,
      `updated_by` varchar(100) DEFAULT NULL,
      `created_at` timestamp NULL DEFAULT NULL,
      `updated_at` timestamp NULL DEFAULT NULL,
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");
echo "2. Skema skp_regulation_settings di TiDB terverifikasi.\n";

// 2. Pastikan kolom account_status ada di doctor_skp_periods di TiDB
$cols = $tidbPdo->query("SHOW COLUMNS FROM `doctor_skp_periods` LIKE 'account_status'")->fetchAll();
if (empty($cols)) {
    $tidbPdo->exec("ALTER TABLE `doctor_skp_periods` ADD COLUMN `account_status` ENUM('ACTIVE','INACTIVE','BLOCK') NOT NULL DEFAULT 'ACTIVE'");
    echo "3. Menambahkan kolom account_status ke doctor_skp_periods di TiDB.\n";
} else {
    echo "3. Kolom account_status di doctor_skp_periods TiDB sudah ada.\n";
}

// 3. Pastikan sip_applications ada di TiDB
$tidbPdo->exec("
    CREATE TABLE IF NOT EXISTS `sip_applications` (
      `id` char(36) NOT NULL,
      `doctor_id` char(36) NOT NULL,
      `branch_id` char(36) DEFAULT NULL,
      `province_id` varchar(16) DEFAULT NULL,
      `institution_id` char(36) DEFAULT NULL,
      `application_code` varchar(50) NOT NULL,
      `application_type` varchar(30) NOT NULL DEFAULT 'PERPANJANGAN',
      `stage` varchar(40) NOT NULL DEFAULT 'PENGAJUAN',
      `skp_verified` tinyint(1) NOT NULL DEFAULT '0',
      `documents_complete` tinyint(1) NOT NULL DEFAULT '0',
      `recommendation_letter_number` varchar(120) DEFAULT NULL,
      `recommendation_issued_at` timestamp NULL DEFAULT NULL,
      `dinkes_submission_number` varchar(120) DEFAULT NULL,
      `dinkes_submitted_at` timestamp NULL DEFAULT NULL,
      `issued_sip_number` varchar(120) DEFAULT NULL,
      `issued_sip_expiry_date` date DEFAULT NULL,
      `issued_at` timestamp NULL DEFAULT NULL,
      `facility_name` varchar(180) DEFAULT NULL,
      `notes` text,
      `handled_by_user_id` char(36) DEFAULT NULL,
      `submitted_at` timestamp NULL DEFAULT NULL,
      `created_at` timestamp NULL DEFAULT NULL,
      `updated_at` timestamp NULL DEFAULT NULL,
      PRIMARY KEY (`id`),
      UNIQUE KEY `sip_applications_application_code_unique` (`application_code`),
      KEY `sip_applications_doctor_id_index` (`doctor_id`),
      KEY `sip_applications_branch_id_index` (`branch_id`),
      KEY `sip_applications_province_id_index` (`province_id`),
      KEY `sip_applications_institution_id_index` (`institution_id`),
      KEY `sip_applications_stage_index` (`stage`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");
echo "4. Skema sip_applications di TiDB terverifikasi.\n";

$tables = [
    'provinces',
    'pogi_branches',
    'institutions',
    'users',
    'doctors',
    'doctor_additional_institutions',
    'sip_applications',
    'event_categories',
    'skp_events',
    'doctor_skp_periods',
    'skp_entries',
    'doctor_documents',
    'doctor_kemenkes_consents',
    'doctor_kemenkes_consent_invites',
    'skp_regulation_settings',
    'rbac_roles',
    'rbac_permissions',
    'rbac_role_permissions',
    'monthly_cutoff_snapshots',
    'monthly_doctor_cutoff_details',
    'audit_logs',
    'verifier_performance_logs',
    'wa_blast_campaigns',
    'wa_message_queue',
];

$CHUNK = 100; // batch multi-row insert per 100 rows agar super cepat dan tidak timeout TiDB

$tidbPdo->exec("SET FOREIGN_KEY_CHECKS = 0;");

foreach ($tables as $table) {
    $localHasTable = !empty($localPdo->query("SHOW TABLES LIKE '{$table}'")->fetchAll());
    $tidbHasTable = !empty($tidbPdo->query("SHOW TABLES LIKE '{$table}'")->fetchAll());
    if (!$localHasTable || !$tidbHasTable) {
        echo "Lewati tabel `{$table}` (belum ada di salah satu DB).\n";
        continue;
    }

    echo "Menyinkronkan tabel: `{$table}`... ";
    flush();

    // Hitung total di local
    $total = (int) $localPdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();

    // Hapus data lama di TiDB
    $tidbPdo->exec("DELETE FROM `{$table}`");

    if ($total === 0) {
        echo "0 baris (tabel kosong).\n";
        flush();
        continue;
    }

    // Ambil kolom dari local (pakai LIMIT 1 agar ringan)
    $sampleRow    = $localPdo->query("SELECT * FROM `{$table}` LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    $columns      = array_keys($sampleRow);
    $colList      = implode('`, `', $columns);
    $rowHolder    = '(' . implode(', ', array_fill(0, count($columns), '?')) . ')';
    $orderClause  = in_array('id', $columns, true) ? ' ORDER BY `id`' : '';

    $offset    = 0;
    $inserted  = 0;

    while ($offset < $total) {
        // Ambil chunk dari local MySQL
        $chunkRows = $localPdo
            ->query("SELECT * FROM `{$table}`{$orderClause} LIMIT {$CHUNK} OFFSET {$offset}")
            ->fetchAll(PDO::FETCH_ASSOC);

        if (empty($chunkRows)) break;

        $placeholders = implode(', ', array_fill(0, count($chunkRows), $rowHolder));
        $sql          = "INSERT INTO `{$table}` (`{$colList}`) VALUES {$placeholders}";
        $params       = [];
        foreach ($chunkRows as $row) {
            foreach ($row as $val) {
                $params[] = $val;
            }
        }

        // Insert batch ke TiDB (dengan retry 1x jika koneksi SSL terputus)
        $attempts = 0;
        while (true) {
            try {
                $stmt = $tidbPdo->prepare($sql);
                $stmt->execute($params);
                break;
            } catch (PDOException $e) {
                $attempts++;
                if ($attempts >= 2) {
                    throw $e;
                }
                echo "[reconnect]";
                $tidbPdo = $connectTidb();
            }
        }

        $inserted += count($chunkRows);
        $offset += count($chunkRows);
        echo "."; // progress dot per chunk
        flush();
    }

    echo " {$inserted}/{$total} baris berhasil disalin ke TiDB.\n";
    flush();
}

$tidbPdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

echo "\n================ HASIL SINKRONISASI TIDB CLOUD ================\n";
$cntComplete    = $tidbPdo->query("SELECT COUNT(*) FROM doctors WHERE status = 'COMPLETE'")->fetchColumn();
$cntIncomplete  = $tidbPdo->query("SELECT COUNT(*) FROM doctors WHERE status = 'INCOMPLETE'")->fetchColumn();
$totalDoctors   = $tidbPdo->query("SELECT COUNT(*) FROM doctors")->fetchColumn();
$totalEntries   = $tidbPdo->query("SELECT COUNT(*) FROM skp_entries")->fetchColumn();
$totalDocs      = $tidbPdo->query("SELECT COUNT(*) FROM doctor_documents")->fetchColumn();
$totalRegul     = $tidbPdo->query("SELECT COUNT(*) FROM skp_regulation_settings")->fetchColumn();
$totalSnapshots = $tidbPdo->query("SELECT COUNT(*) FROM monthly_cutoff_snapshots")->fetchColumn();

echo "Total Dokter di TiDB          : {$totalDoctors}\n";
echo "Dokter Status COMPLETE        : {$cntComplete}\n";
echo "Dokter Status INCOMPLETE      : {$cntIncomplete}\n";
echo "Total Entri SKP di TiDB       : {$totalEntries}\n";
echo "Total Berkas Dokumen di TiDB  : {$totalDocs}\n";
echo "skp_regulation_settings       : {$totalRegul}\n";
echo "monthly_cutoff_snapshots      : {$totalSnapshots}\n";

// Spot-check dr. Asep Wijaya
$asep = $tidbPdo->query(
    "SELECT d.id, d.full_name, d.status, p.achieved_total_credits,
        (SELECT COUNT(*) FROM skp_entries WHERE doctor_id = d.id AND status = 'SUBMITTED') AS pending_count
     FROM doctors d
     JOIN doctor_skp_periods p ON d.id = p.doctor_id
     WHERE d.full_name LIKE '%Asep Wijaya%'
     LIMIT 1"
)->fetch(PDO::FETCH_ASSOC);

if ($asep) {
    echo "\nVerifikasi dr. Asep Wijaya di TiDB:\n";
    echo "  Nama             : {$asep['full_name']}\n";
    echo "  Status           : {$asep['status']}\n";
    echo "  Capaian Total SKP: {$asep['achieved_total_credits']} SKP\n";
    echo "  Entri Pending    : {$asep['pending_count']}\n";
}
echo "===============================================================\n";
echo "SINKRONISASI SELESAI!\n";
