<?php

declare(strict_types=1);

/**
 * app-verification idempotent `seed` CLI for POGI SKP Tracker.
 * Operates STRICTLY on isolated `pogi_skp_tracker_test` (refuses non-test databases).
 */

$root = dirname(__DIR__, 3);
$backend = $root . DIRECTORY_SEPARATOR . 'pogi-backend';
$testDb = 'pogi_skp_tracker_test';

if (getenv('DB_DATABASE') && getenv('DB_DATABASE') !== $testDb && !str_contains((string) getenv('DB_DATABASE'), '_test')) {
    fwrite(STDERR, "[FAIL] Refusing to seed non-test database: " . getenv('DB_DATABASE') . "\n");
    exit(1);
}

$reset = in_array('--reset', $argv ?? [], true);

/**
 * Ensures a dedicated verification DOKTER user is linked to an active doctor row
 * without mutating `cut.simatupang@pogi.or.id` expected by PHPUnit fixtures.
 */
function ensureVerifyDoctorLinked(PDO $pdo, string $testDb): void
{
    $pdo->exec(
        "UPDATE `{$testDb}`.`doctors` d " .
        "JOIN `{$testDb}`.`users` u ON u.id = d.user_id " .
        "SET d.user_id = NULL WHERE u.email = 'cut.simatupang@pogi.or.id'"
    );

    $linkedCount = (int) $pdo->query(
        "SELECT COUNT(*) FROM `{$testDb}`.`doctors` d " .
        "JOIN `{$testDb}`.`users` u ON u.id = d.user_id " .
        "WHERE d.deleted_at IS NULL AND u.is_active = 1 AND u.role IN ('DOKTER', 'USER_DOKTER')"
    )->fetchColumn();

    if ($linkedCount > 0) {
        return;
    }

    $verifyEmail = 'dokter.verify@pogi.or.id';
    $docUserId = $pdo->query(
        "SELECT id FROM `{$testDb}`.`users` WHERE email = " . $pdo->quote($verifyEmail) . " LIMIT 1"
    )->fetchColumn();

    $docRow = $pdo->query(
        "SELECT id, full_name FROM `{$testDb}`.`doctors` WHERE deleted_at IS NULL AND user_id IS NULL LIMIT 1"
    )->fetch(PDO::FETCH_ASSOC);

    if (!$docRow) {
        $docRow = $pdo->query(
            "SELECT id, full_name FROM `{$testDb}`.`doctors` WHERE deleted_at IS NULL LIMIT 1"
        )->fetch(PDO::FETCH_ASSOC);
    }

    if (!$docRow) {
        return;
    }

    if (!$docUserId) {
        $docUserId = sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000, mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
        $passHash = password_hash('DokterTest#2026', PASSWORD_BCRYPT);
        $pdo->prepare(
            "INSERT INTO `{$testDb}`.`users` (id, role, full_name, email, password_hash, is_active, account_status) " .
            "VALUES (?, 'DOKTER', ?, ?, ?, 1, 'ACTIVE')"
        )->execute([$docUserId, $docRow['full_name'], $verifyEmail, $passHash]);
    }

    $pdo->prepare("UPDATE `{$testDb}`.`doctors` SET user_id = ? WHERE id = ?")
        ->execute([$docUserId, $docRow['id']]);
}

try {
    $pdo = new PDO('mysql:host=127.0.0.1;port=3306', 'root', 'root', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $dbs = $pdo->query('SHOW DATABASES')->fetchAll(PDO::FETCH_COLUMN);
    $exists = in_array($testDb, $dbs, true);

    if ($exists && !$reset) {
        $pdo->exec("USE `{$testDb}`");
        $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        if (in_array('users', $tables, true) && in_array('doctors', $tables, true)) {
            $users = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
            $docs = (int) $pdo->query('SELECT COUNT(*) FROM doctors')->fetchColumn();
            if ($users > 0 && $docs > 0) {
                ensureVerifyDoctorLinked($pdo, $testDb);
                echo "[OK] Test DB `{$testDb}` already seeded (users={$users}, doctors={$docs}). Pass --reset to rebuild.\n";
                exit(0);
            }
        }
    }

    // Clone or initialize safely into pogi_skp_tracker_test
    $initScript = file_get_contents($backend . '/scripts/init_mysql_db.php');
    $initScript = str_replace("\$database = 'pogi_skp_tracker';", "\$database = '{$testDb}';", $initScript);
    $initScript = str_replace("__DIR__ . '/../../seeds.sql'", "'" . str_replace('\\', '/', $backend . '/database/sql/seeds.sql') . "'", $initScript);
    $initScript = str_replace("__DIR__ . '/../database/sql/seeds.sql'", "'" . str_replace('\\', '/', $backend . '/database/sql/seeds.sql') . "'", $initScript);

    $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pogi_seed_test_db.php';
    file_put_contents($tmp, $initScript);
    passthru('php ' . escapeshellarg($tmp), $code);
    @unlink($tmp);
    if ($code !== 0) {
        fwrite(STDERR, "[FAIL] Failed initializing {$testDb}.\n");
        exit(1);
    }

    $pdo->exec("USE `{$testDb}`");
    $pdo->exec('CREATE TABLE IF NOT EXISTS migrations (id int unsigned auto_increment primary key, migration varchar(255) not null, batch int not null)');
    foreach ([
        '0001_01_01_000000_create_users_table',
        '0001_01_01_000001_create_cache_table',
        '0001_01_01_000002_create_jobs_table',
    ] as $m) {
        $pdo->prepare('INSERT IGNORE INTO migrations (migration, batch) VALUES (?, 1)')->execute([$m]);
    }

    putenv("DB_DATABASE={$testDb}");
    putenv('DB_USERNAME=root');
    putenv('DB_PASSWORD=root');
    passthru('php ' . escapeshellarg($backend . '/artisan') . ' migrate --force', $migCode);
    passthru('php ' . escapeshellarg($backend . '/artisan') . ' db:seed --class=SipApplicationsSeeder --force', $seedCode);

    if (in_array('pogi_skp_tracker', $dbs, true)) {
        $pdo->exec("DELETE FROM `{$testDb}`.`skp_regulation_settings`");
        $pdo->exec("INSERT INTO `{$testDb}`.`skp_regulation_settings` SELECT * FROM `pogi_skp_tracker`.`skp_regulation_settings`");
    }

    ensureVerifyDoctorLinked($pdo, $testDb);

    // Ensure current-month cutoff snapshot & baseline event participants exist for LiveDatabaseSsrTest
    passthru('php ' . escapeshellarg($backend . '/artisan') . ' pogi:monthly-cutoff', $cutCode);
    $eventsWithoutDone = $pdo->query(
        "SELECT e.id, e.category_id, e.credit_value, e.title, e.event_date " .
        "FROM `{$testDb}`.`skp_events` e " .
        "WHERE NOT EXISTS (SELECT 1 FROM `{$testDb}`.`skp_entries` se WHERE se.event_id = e.id AND se.status = 'DONE')"
    )->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($eventsWithoutDone)) {
        $samplePeriod = $pdo->query(
            "SELECT p.id AS period_id, p.doctor_id FROM `{$testDb}`.`doctor_skp_periods` p " .
            "JOIN `{$testDb}`.`doctors` d ON d.id = p.doctor_id " .
            "WHERE d.deleted_at IS NULL AND p.is_active = 1 LIMIT 1"
        )->fetch(PDO::FETCH_ASSOC);
        $verifierId = $pdo->query(
            "SELECT id FROM `{$testDb}`.`users` WHERE role = 'SUPER_ADMIN' LIMIT 1"
        )->fetchColumn() ?: null;

        if ($samplePeriod) {
            $insertStmt = $pdo->prepare(
                "INSERT INTO `{$testDb}`.`skp_entries` " .
                "(id, doctor_id, period_id, event_id, category_id, domain, title, activity_date, credit_amount, status, verified_by_user_id, verified_at, created_at, updated_at) " .
                "VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'DONE', ?, NOW(), NOW(), NOW())"
            );
            foreach ($eventsWithoutDone as $ev) {
                $catDomain = 'PEMBELAJARAN';
                if (!empty($ev['category_id'])) {
                    $d = $pdo->query("SELECT domain FROM `{$testDb}`.`event_categories` WHERE id = " . $pdo->quote($ev['category_id']))->fetchColumn();
                    if ($d) $catDomain = $d;
                }
                $entryUuid = sprintf(
                    '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
                    mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff),
                    mt_rand(0, 0x0fff) | 0x4000, mt_rand(0, 0x3fff) | 0x8000,
                    mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
                );
                $insertStmt->execute([
                    $entryUuid,
                    $samplePeriod['doctor_id'],
                    $samplePeriod['period_id'],
                    $ev['id'],
                    $ev['category_id'],
                    $catDomain,
                    $ev['title'],
                    $ev['event_date'] ?: date('Y-m-d'),
                    $ev['credit_value'] ?: 2,
                    $verifierId,
                ]);
            }
        }
    }

    echo "[OK] Isolated test database `{$testDb}` seeded cleanly.\n";
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, "[FAIL] Seed error: " . $e->getMessage() . "\n");
    exit(1);
}
