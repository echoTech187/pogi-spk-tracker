<?php

declare(strict_types=1);

/**
 * app-verification `doctor` CLI for POGI SKP Tracker.
 * Read-only ordered diagnostic check:
 *   context -> toolchain -> deps -> env -> db -> migrations -> seed -> build -> feature-map -> driver
 * Changes nothing; exits 0 when healthy, non-zero otherwise. Supports --json.
 */

$harnessDir = __DIR__;
$root = dirname($harnessDir, 3);
$backend = $root . DIRECTORY_SEPARATOR . 'pogi-backend';
$jsonMode = in_array('--json', $argv ?? [], true);

$results = [];
$hasFailure = false;
$failedIds = [];

$record = function (string $name, bool $ok, string $detail, ?string $fix = null, ?string $blockedBy = null) use (&$results, &$hasFailure, &$failedIds): bool {
    if (!$ok) {
        $hasFailure = true;
        $failedIds[$name] = true;
    }
    $results[] = [
        'name' => $name,
        'ok' => $ok,
        'detail' => $blockedBy ? "blocked by {$blockedBy}" : $detail,
        'fix' => $blockedBy ? null : ($ok ? null : $fix),
    ];
    return $ok;
};

// 1. context
$contextOk = is_dir($backend) && file_exists($backend . '/artisan');
$record('context', $contextOk, "root={$root}", 'Run from within the pogi-spk-tracker checkout root.');

// 2. toolchain
$phpOk = version_compare(PHP_VERSION, '8.2.0', '>=');
$extMissing = array_filter(['pdo', 'pdo_mysql', 'mbstring', 'openssl', 'json'], fn ($e) => !extension_loaded($e));
$toolchainOk = $phpOk && empty($extMissing);
$record(
    'toolchain',
    $toolchainOk,
    'PHP ' . PHP_VERSION . (empty($extMissing) ? ' (all extensions loaded)' : ' missing: ' . implode(',', $extMissing)),
    'Install PHP 8.2+ with extensions pdo, pdo_mysql, mbstring, openssl, json.'
);

// 3. deps
$depsOk = $contextOk && file_exists($backend . '/vendor/autoload.php');
$record('deps', $depsOk, $depsOk ? 'composer vendor present' : 'vendor/autoload.php missing', 'Run: cd pogi-backend && composer install', !$contextOk ? 'context' : null);

// 4. env
$phpunitXml = @file_get_contents($backend . '/phpunit.xml') ?: '';
$testDbName = 'pogi_skp_tracker_test';
if (preg_match('/name="DB_DATABASE"\s+value="([^"]+)"/', $phpunitXml, $m)) {
    $testDbName = $m[1];
}
$envOk = $contextOk && str_contains($testDbName, '_test') && file_exists($backend . '/.env.example');
$record(
    'env',
    $envOk,
    "isolated test DB={$testDbName}",
    'Configure phpunit.xml DB_DATABASE to an isolated *_test database.',
    !$contextOk ? 'context' : null
);

// 5. db (isolated test DB reachable)
$pdo = null;
$dbOk = false;
if (!$toolchainOk || !$envOk) {
    $record('db', false, '', null, !$toolchainOk ? 'toolchain' : 'env');
} else {
    try {
        $pdo = new PDO("mysql:host=127.0.0.1;port=3306;dbname={$testDbName}", 'root', 'root', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 2,
        ]);
        $dbOk = ($testDbName !== 'pogi_skp_tracker');
        $record('db', $dbOk, "MySQL reachable ({$testDbName})", "Ensure DB is isolated *_test, not main pogi_skp_tracker.");
    } catch (Throwable $e) {
        $record('db', false, $e->getMessage(), "Start MySQL on 127.0.0.1:3306 and run: php .agents/skills/verify-pogi/seed.php");
    }
}

// 6. migrations
$migOk = false;
if (!$dbOk || !$pdo) {
    $record('migrations', false, '', null, 'db');
} else {
    try {
        $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        $needed = ['users', 'doctors', 'pogi_branches', 'rbac_permissions', 'skp_regulation_settings', 'sip_applications'];
        $missing = array_diff($needed, $tables);
        $migOk = empty($missing);
        $record('migrations', $migOk, $migOk ? count($tables) . ' tables present' : 'Missing tables: ' . implode(', ', $missing), 'Run: php .agents/skills/verify-pogi/seed.php');
    } catch (Throwable $e) {
        $record('migrations', false, $e->getMessage(), 'Run: cd pogi-backend && php artisan migrate --force');
    }
}

// 7. seed
if (!$migOk || !$pdo) {
    $record('seed', false, '', null, 'migrations');
} else {
    try {
        $docCnt = (int) $pdo->query('SELECT COUNT(*) FROM doctors')->fetchColumn();
        $userCnt = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $seedOk = ($docCnt > 0 && $userCnt > 0);
        $record('seed', $seedOk, "users={$userCnt}, doctors={$docCnt}", 'Run: php .agents/skills/verify-pogi/seed.php');
    } catch (Throwable $e) {
        $record('seed', false, $e->getMessage(), 'Run: php .agents/skills/verify-pogi/seed.php');
    }
}

// 8. build (static dist freshness)
$distDash = $root . '/dist/dashboard.html';
$srcDash = $backend . '/resources/views/dashboard.blade.php';
$buildOk = file_exists($distDash) && file_exists($srcDash) && (filemtime($distDash) >= filemtime($srcDash) - 5);
$record(
    'build',
    $buildOk,
    file_exists($distDash) ? 'dist/ exported and up-to-date' : 'dist/ missing or stale',
    'Run: php pogi-backend/scripts/export_dist.php && Copy-Item -Path pogi-backend/dist/* -Destination dist/ -Recurse -Force'
);

// 9. feature-map completeness
$featureFiles = glob($harnessDir . '/features/*.md') ?: [];
$featureFiles = array_values(array_filter($featureFiles, fn ($f) => basename($f) !== 'README.md'));
$mapOk = count($featureFiles) >= 5;
$record('feature-map', $mapOk, count($featureFiles) . ' feature specs present', 'Add feature files under .agents/skills/verify-pogi/features/*.md');

// 10. driver (Chrome DevTools optional for live browser probes vs Laravel HTTP Kernel CLI driver)
$chromePortFile = getenv('LOCALAPPDATA') . '/Google/Chrome/User Data/DevToolsActivePort';
$hasChrome = $chromePortFile && file_exists($chromePortFile);
$record(
    'driver',
    true,
    $hasChrome ? 'Laravel HTTP Kernel CLI + Chrome DevTools active' : 'Laravel HTTP Kernel CLI active (Chrome remote debugging inactive; browser probes will report skipped)',
    null
);

$ok = !$hasFailure;

if ($jsonMode) {
    echo json_encode(['ok' => $ok, 'results' => $results], JSON_PRETTY_PRINT) . PHP_EOL;
} else {
    echo "=== POGI App Verification Doctor ===\n";
    foreach ($results as $r) {
        $tag = $r['ok'] ? '[OK]  ' : '[FAIL]';
        echo "{$tag} {$r['name']}: {$r['detail']}" . ($r['fix'] ? " -> Fix: {$r['fix']}" : '') . "\n";
    }
    echo $ok ? "Doctor result: HEALTHY.\n" : "Doctor result: FAILED.\n";
}

exit($ok ? 0 : 1);
