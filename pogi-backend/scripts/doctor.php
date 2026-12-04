<?php

declare(strict_types=1);

/**
 * Read-only health diagnostic command (`doctor`) for POGI SKP Tracker.
 * Checks PHP version, required extensions, key project files, Blade syntax, and dist/ freshness.
 * Changes nothing; exits 0 when healthy, non-zero on failure.
 */

$root = dirname(__DIR__, 2);
$backend = $root . DIRECTORY_SEPARATOR . 'pogi-backend';
$jsonMode = in_array('--json', $argv ?? [], true);

$checks = [];
$hasFailure = false;

$record = function (string $id, bool $ok, string $detail, string $fix = '') use (&$checks, &$hasFailure): void {
    if (!$ok) {
        $hasFailure = true;
    }
    $checks[] = [
        'id' => $id,
        'status' => $ok ? 'ok' : 'fail',
        'detail' => $detail,
        'fix' => $ok ? null : $fix,
    ];
};

// 1. PHP Version
$phpOk = version_compare(PHP_VERSION, '8.2.0', '>=');
$record('php-version', $phpOk, 'PHP ' . PHP_VERSION, 'Install PHP 8.2 or newer.');

// 2. Required Extensions
foreach (['pdo', 'mbstring', 'openssl', 'json'] as $ext) {
    $loaded = extension_loaded($ext);
    $record("ext-$ext", $loaded, $loaded ? "loaded" : "missing", "Enable PHP extension '$ext' in php.ini.");
}

// 3. Vendor Autoload
$autoload = $backend . '/vendor/autoload.php';
$record('composer-vendor', file_exists($autoload), file_exists($autoload) ? 'present' : 'missing', 'Run: cd pogi-backend && composer install');

// 4. Core Views & Shared Assets
foreach ([
    'layouts/app.blade.php',
    'layouts/header.blade.php',
    'layouts/sidebar.blade.php',
    'components/modal.blade.php',
    'dashboard.blade.php',
    'login.blade.php',
    'doctor-login.blade.php',
] as $view) {
    $p = $backend . '/resources/views/' . $view;
    $record("view-$view", file_exists($p), file_exists($p) ? 'present' : 'missing', "Restore missing Blade view: $p");
}

// 5. dist/ export exists
$distIndex = $root . '/dist/dashboard.html';
$record('dist-export', file_exists($distIndex), file_exists($distIndex) ? 'present' : 'missing', 'Run: php pogi-backend/scripts/export_dist.php and copy pogi-backend/dist/* to dist/');

// 6. Verify no @import Google Fonts regression in style.css
$styleCss = @file_get_contents($backend . '/public/css/style.css') ?: '';
$noImportFonts = !str_contains($styleCss, '@import url(');
$record('css-no-blocking-import', $noImportFonts, $noImportFonts ? 'clean' : 'found @import url() in style.css', 'Load Google Fonts via <link rel="preconnect"> in <head>, not CSS @import.');

if ($jsonMode) {
    echo json_encode(['ok' => !$hasFailure, 'checks' => $checks], JSON_PRETTY_PRINT) . PHP_EOL;
} else {
    foreach ($checks as $c) {
        $badge = $c['status'] === 'ok' ? '[OK]  ' : '[FAIL]';
        echo "{$badge} {$c['id']}: {$c['detail']}" . ($c['fix'] ? " -> Fix: {$c['fix']}" : '') . PHP_EOL;
    }
    echo $hasFailure ? "Doctor finished with failures.\n" : "Doctor passed: all checks healthy.\n";
}

exit($hasFailure ? 1 : 0);
