<?php

declare(strict_types=1);

if (!in_array('--confirm', $argv ?? [], true)) {
    fwrite(STDERR, "DIBATALKAN: Tambahkan flag --confirm untuk mencadangkan dan menghapus data dummy pada Local MySQL dan TiDB Cloud.\n");
    exit(1);
}

function loadEnvVars(string $path): array
{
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

function dumpDatabaseViaPdo(PDO $pdo, string $dbName, string $outputPath): void
{
    $fh = fopen($outputPath, 'wb');
    if ($fh === false) {
        throw new RuntimeException("Tidak dapat membuka file backup: {$outputPath}");
    }

    fwrite($fh, "-- Backup {$dbName} created at " . date('c') . "\n");
    fwrite($fh, "SET FOREIGN_KEY_CHECKS=0;\n\n");

    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_NUM);
    foreach ($tables as $row) {
        $table = (string) $row[0];
        $createRow = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_NUM);
        if ($createRow && isset($createRow[1])) {
            fwrite($fh, "DROP TABLE IF EXISTS `{$table}`;\n");
            fwrite($fh, $createRow[1] . ";\n\n");
        }

        $stmt = $pdo->query("SELECT * FROM `{$table}`");
        $cols = null;
        while ($record = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if ($cols === null) {
                $cols = array_map(static fn ($c) => "`{$c}`", array_keys($record));
            }
            $vals = [];
            foreach ($record as $val) {
                if ($val === null) {
                    $vals[] = 'NULL';
                } elseif (is_int($val) || is_float($val)) {
                    $vals[] = (string) $val;
                } else {
                    $vals[] = $pdo->quote((string) $val);
                }
            }
            fwrite($fh, "INSERT INTO `{$table}` (" . implode(', ', $cols) . ') VALUES (' . implode(', ', $vals) . ");\n");
        }
        fwrite($fh, "\n");
    }

    fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
    fclose($fh);
}

function getTableCounts(PDO $pdo): array
{
    $counts = [];
    foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_NUM) as $row) {
        $table = (string) $row[0];
        $counts[$table] = (int) $pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
    }
    ksort($counts);
    return $counts;
}

function ensureNullableDoctorColumns(PDO $pdo, string $label): void
{
    $pdo->exec('ALTER TABLE `doctors` MODIFY `npa_pogi` VARCHAR(50) NULL, MODIFY `sip_expiry_date` DATE NULL, MODIFY `whatsapp_number` VARCHAR(30) NULL');
    echo "   [{$label}] Kolom opsional doctors (npa_pogi, sip_expiry_date, whatsapp_number) dikonfirmasi NULLABLE.\n";
}

function purgeDummyData(PDO $pdo, string $label): array
{
    $tablesToPurge = [
        'doctor_documents',
        'skp_entries',
        'doctor_skp_periods',
        'doctor_additional_institutions',
        'sip_applications',
        'monthly_doctor_cutoff_details',
        'monthly_cutoff_snapshots',
        'wa_message_queue',
        'wa_blast_campaigns',
        'verifier_performance_logs',
        'audit_logs',
        'user_refresh_tokens',
        'doctors',
    ];

    $existingTables = array_flip(
        array_map(static fn ($r) => (string) $r[0], $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_NUM))
    );

    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    try {
        foreach ($tablesToPurge as $table) {
            if (!isset($existingTables[$table])) {
                continue;
            }
            $deleted = $pdo->exec("DELETE FROM `{$table}`");
            echo "   [{$label}] {$table}: {$deleted} baris dihapus\n";
        }
        $deletedDoctorUsers = $pdo->exec("DELETE FROM `users` WHERE UPPER(role) IN ('DOKTER', 'USER_DOKTER')");
        echo "   [{$label}] users (role DOKTER/USER_DOKTER): {$deletedDoctorUsers} baris dihapus\n";
    } finally {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }

    return getTableCounts($pdo);
}

$localEnv = loadEnvVars(__DIR__ . '/../.env');
$tidbEnv = loadEnvVars(__DIR__ . '/../.env.production');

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
    fwrite(STDERR, "GAGAL: Kredensial TiDB Cloud tidak ditemukan di pogi-backend/.env.production.\n");
    exit(1);
}

echo "1. Menghubungkan Local MySQL ({$localDb}) dan TiDB Cloud ({$tidbHost})...\n";

try {
    $localPdo = new PDO("mysql:host={$localHost};port={$localPort};dbname={$localDb};charset=utf8mb4", $localUser, $localPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $tidbPdo = new PDO("mysql:host={$tidbHost};port={$tidbPort};dbname={$tidbDb};charset=utf8mb4", $tidbUser, $tidbPass, [
        PDO::MYSQL_ATTR_SSL_CA => true,
        PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => false,
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 60,
    ]);
} catch (Throwable $e) {
    fwrite(STDERR, "GAGAL TERHUBUNG (belum ada data yang dihapus): " . $e->getMessage() . "\n");
    exit(1);
}

echo "2. Mencadangkan database sebelum pembersihan...\n";
$backupDir = __DIR__ . '/../storage/app/backups';
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0775, true);
}
$ts = date('Ymd_His');

$localBackupFile = "{$backupDir}/local_pre_purge_{$ts}.sql";
$mysqldumpExe = 'C:\\laragon\\bin\\mysql\\mysql-8.4.11-winx64\\bin\\mysqldump.exe';
if (is_file($mysqldumpExe)) {
    $cmd = sprintf(
        '"%s" -h %s -P %s -u %s -p%s --single-transaction --routines --triggers %s --result-file="%s" 2>&1',
        $mysqldumpExe,
        $localHost,
        $localPort,
        $localUser,
        $localPass,
        $localDb,
        $localBackupFile
    );
    exec($cmd, $outLines, $exitCode);
    if ($exitCode !== 0 || !is_file($localBackupFile) || filesize($localBackupFile) === 0) {
        echo "   Peringatan mysqldump exit={$exitCode}, beralih ke backup PDO untuk Local MySQL.\n";
        dumpDatabaseViaPdo($localPdo, $localDb, $localBackupFile);
    }
} else {
    dumpDatabaseViaPdo($localPdo, $localDb, $localBackupFile);
}

$tidbBackupFile = "{$backupDir}/tidb_pre_purge_{$ts}.sql";
dumpDatabaseViaPdo($tidbPdo, $tidbDb, $tidbBackupFile);

if (!is_file($localBackupFile) || filesize($localBackupFile) === 0 || !is_file($tidbBackupFile) || filesize($tidbBackupFile) === 0) {
    fwrite(STDERR, "GAGAL: File cadangan kosong atau tidak terbentuk. Pembersihan dibatalkan.\n");
    exit(1);
}
echo "   Backup Local : {$localBackupFile} (" . filesize($localBackupFile) . " bytes)\n";
echo "   Backup TiDB  : {$tidbBackupFile} (" . filesize($tidbBackupFile) . " bytes)\n\n";

echo "3. Menyamakan skema kolom opsional doctors...\n";
ensureNullableDoctorColumns($localPdo, 'LOCAL');
ensureNullableDoctorColumns($tidbPdo, 'TIDB');

echo "\n4. Jumlah baris SEBELUM pembersihan:\n";
echo json_encode([
    'local_before' => getTableCounts($localPdo),
    'tidb_before'  => getTableCounts($tidbPdo),
], JSON_PRETTY_PRINT) . "\n\n";

echo "5. Menghapus data dummy transaksi, dokter dummy, dan akun login dokter...\n";
$localAfter = purgeDummyData($localPdo, 'LOCAL');
$tidbAfter  = purgeDummyData($tidbPdo, 'TIDB');

echo "\n6. Jumlah baris SESUDAH pembersihan (Master Data & 14 Akun Admin tetap utuh):\n";
echo json_encode([
    'local_after' => $localAfter,
    'tidb_after'  => $tidbAfter,
    'local_users_roles' => $localPdo->query('SELECT role, COUNT(*) AS total FROM users GROUP BY role')->fetchAll(),
    'tidb_users_roles'  => $tidbPdo->query('SELECT role, COUNT(*) AS total FROM users GROUP BY role')->fetchAll(),
], JSON_PRETTY_PRINT) . "\n";

echo "\n=== PEMBERSIHAN DATA DUMMY LOCAL MYSQL & TIDB CLOUD SELESAI ===\n";
