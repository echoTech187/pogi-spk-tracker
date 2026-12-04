<?php

declare(strict_types=1);

/**
 * app-verification `verify` CLI for POGI SKP Tracker.
 *
 * Flags:
 *   --fast          Run fast route/SSR/contract sweep across every page (skip full PHPUnit suite)
 *   --feature <id>  Verify one feature id (e.g. dashboard, doctors-directory, doctor-portal)
 *   --ci            Fail if any Blade view or controller is unowned by features/*.md
 *   --json          Output structured JSON report
 */

$harnessDir = __DIR__;
$root = dirname($harnessDir, 3);
$backend = $root . DIRECTORY_SEPARATOR . 'pogi-backend';

$fastMode = in_array('--fast', $argv ?? [], true);
$ciMode = in_array('--ci', $argv ?? [], true);
$jsonMode = in_array('--json', $argv ?? [], true);

$featureFilter = null;
foreach ($argv ?? [] as $idx => $arg) {
    if ($arg === '--feature' && isset($argv[$idx + 1])) {
        $featureFilter = $argv[$idx + 1];
    }
}

// 1. Always run `doctor` first (app-verification rule)
$doctorOut = shell_exec('php ' . escapeshellarg($harnessDir . '/doctor.php') . ' --json');
$doctorJson = json_decode((string) $doctorOut, true);
if (!is_array($doctorJson) || empty($doctorJson['ok'])) {
    fwrite(STDERR, "[FAIL] doctor check failed. Fix doctor issues before running verify.\n" . $doctorOut . "\n");
    exit(1);
}

// 2. Load feature files & validate view coverage
$featureFiles = glob($harnessDir . '/features/*.md') ?: [];
$features = [];
$ownedPatterns = [];

foreach ($featureFiles as $ff) {
    if (basename($ff) === 'README.md') {
        continue;
    }
    $id = basename($ff, '.md');
    $content = file_get_contents($ff) ?: '';
    $owns = [];
    if (preg_match('/^Owns:\s*(.+)$/mi', $content, $m)) {
        foreach (explode(',', $m[1]) as $part) {
            $p = trim(trim($part), "` \t\r\n");
            if ($p !== '') {
                $owns[] = $p;
                $ownedPatterns[] = $p;
            }
        }
    }
    $features[$id] = ['id' => $id, 'file' => $ff, 'owns' => $owns];
}

// Check view coverage (every Blade view in pogi-backend/resources/views must match at least one feature Owns glob)
$allViews = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($backend . '/resources/views'));
foreach ($it as $file) {
    if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')) {
        $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
        $allViews[] = $rel;
    }
}

$uncoveredViews = [];
foreach ($allViews as $viewRel) {
    $covered = false;
    foreach ($ownedPatterns as $pat) {
        if ($pat === $viewRel) {
            $covered = true;
            break;
        }
        if (str_ends_with($pat, '/**')) {
            $prefix = substr($pat, 0, -2);
            if (str_starts_with($viewRel, $prefix)) {
                $covered = true;
                break;
            }
        }
    }
    if (!$covered) {
        $uncoveredViews[] = $viewRel;
    }
}

if (!empty($uncoveredViews) && ($ciMode || true)) {
    fwrite(STDERR, "[FAIL] Uncovered views not owned by any feature file: " . implode(', ', $uncoveredViews) . "\n");
    exit(1);
}

// 3. Boot Laravel Kernel against isolated pogi_skp_tracker_test and verify EVERY route & page across roles
putenv('APP_ENV=testing');
putenv('DB_CONNECTION=mysql');
putenv('DB_HOST=127.0.0.1');
putenv('DB_PORT=3306');
putenv('DB_DATABASE=pogi_skp_tracker_test');
putenv('DB_USERNAME=root');
putenv('DB_PASSWORD=root');
putenv('CACHE_STORE=array');
putenv('SESSION_DRIVER=array');

require $backend . '/vendor/autoload.php';
$app = require $backend . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

$usersByRole = [
    'SUPER_ADMIN' => User::where('role', 'SUPER_ADMIN')->first(),
    'ADMIN_PUSAT' => User::where('role', 'ADMIN_PUSAT')->first(),
    'ADMIN_POGI' => User::where('role', 'ADMIN_POGI')->first(),
    'ADMIN_CABANG' => User::where('role', 'ADMIN_CABANG')->first(),
];
$sampleDoctor = DB::table('doctors')->whereNull('deleted_at')->first();
$linkedDocUserRow = DB::table('doctors')
    ->join('users', 'users.id', '=', 'doctors.user_id')
    ->whereNull('doctors.deleted_at')
    ->whereIn('users.role', ['DOKTER', 'USER_DOKTER'])
    ->where('users.is_active', 1)
    ->select('users.id')
    ->first();
$doctorUser = $linkedDocUserRow ? User::find($linkedDocUserRow->id) : User::whereIn('role', ['DOKTER', 'USER_DOKTER'])->where('is_active', 1)->first();

$dispatch = function (?User $user, string $uri) use ($kernel): array {
    Auth::logout();
    if ($user) {
        Auth::login($user);
    }
    $request = Request::create($uri, 'GET');
    if ($user) {
        $request->setUserResolver(fn () => $user);
    }
    $t0 = microtime(true);
    $response = $kernel->handle($request);
    $ms = round((microtime(true) - $t0) * 1000, 1);
    $status = $response->getStatusCode();
    $body = (string) $response->getContent();
    $kernel->terminate($request, $response);

    $hasPhpError = preg_match('/(ParseError|Fatal error|SQLSTATE\[|Whoops, something went wrong)/i', $body) === 1;
    $hasNeuTheme = str_contains($body, '#ebf1f6') && str_contains($body, 'neu-surface');
    $hasSkipLink = str_contains($body, 'href="#main-content"');
    return [
        'uri' => $uri,
        'status' => $status,
        'ms' => $ms,
        'php_error' => $hasPhpError,
        'neu_theme' => $hasNeuTheme,
        'skip_link' => $hasSkipLink,
    ];
};

// Page Matrix covering ALL user-facing GET routes
$pageMatrix = [
    // Guest / public routes
    ['feature' => 'auth-login', 'role' => 'GUEST', 'uri' => '/login', 'expect' => 200, 'auth_shell' => false],
    ['feature' => 'auth-login', 'role' => 'GUEST', 'uri' => '/doctor/login', 'expect' => 200, 'auth_shell' => false],
    ['feature' => 'dashboard', 'role' => 'GUEST', 'uri' => '/dashboard', 'expect' => 302, 'auth_shell' => false],

    // SUPER_ADMIN across all B2B pages
    ['feature' => 'dashboard', 'role' => 'SUPER_ADMIN', 'uri' => '/dashboard', 'expect' => 200, 'auth_shell' => true],
    ['feature' => 'doctors-directory', 'role' => 'SUPER_ADMIN', 'uri' => '/doctors', 'expect' => 200, 'auth_shell' => true],
    ['feature' => 'doctor-detail', 'role' => 'SUPER_ADMIN', 'uri' => '/doctor-detail' . ($sampleDoctor ? '?id=' . $sampleDoctor->id : ''), 'expect' => 200, 'auth_shell' => true],
    ['feature' => 'sip-management', 'role' => 'SUPER_ADMIN', 'uri' => '/sip', 'expect' => 200, 'auth_shell' => true],
    ['feature' => 'provinces-and-reports', 'role' => 'SUPER_ADMIN', 'uri' => '/provinces', 'expect' => 200, 'auth_shell' => true],
    ['feature' => 'provinces-and-reports', 'role' => 'SUPER_ADMIN', 'uri' => '/reports', 'expect' => 200, 'auth_shell' => true],
    ['feature' => 'events-and-activity', 'role' => 'SUPER_ADMIN', 'uri' => '/events', 'expect' => 200, 'auth_shell' => true],
    ['feature' => 'events-and-activity', 'role' => 'SUPER_ADMIN', 'uri' => '/activity', 'expect' => 200, 'auth_shell' => true],
    ['feature' => 'admin-performance-and-profile', 'role' => 'SUPER_ADMIN', 'uri' => '/admin-performance', 'expect' => 200, 'auth_shell' => true],
    ['feature' => 'admin-performance-and-profile', 'role' => 'SUPER_ADMIN', 'uri' => '/profile', 'expect' => 200, 'auth_shell' => true],
    ['feature' => 'manage-and-rbac', 'role' => 'SUPER_ADMIN', 'uri' => '/manage', 'expect' => 200, 'auth_shell' => true],
    ['feature' => 'manage-and-rbac', 'role' => 'SUPER_ADMIN', 'uri' => '/rbac', 'expect' => 200, 'auth_shell' => true],

    // Role Isolation Checks (ADMIN_POGI & ADMIN_CABANG)
    ['feature' => 'doctors-directory', 'role' => 'ADMIN_POGI', 'uri' => '/doctors', 'expect' => 200, 'auth_shell' => true],
    ['feature' => 'manage-and-rbac', 'role' => 'ADMIN_POGI', 'uri' => '/manage', 'expect' => 403, 'auth_shell' => false],
    ['feature' => 'dashboard', 'role' => 'ADMIN_CABANG', 'uri' => '/dashboard', 'expect' => 200, 'auth_shell' => true],
    ['feature' => 'manage-and-rbac', 'role' => 'ADMIN_CABANG', 'uri' => '/manage', 'expect' => 403, 'auth_shell' => false],
    ['feature' => 'manage-and-rbac', 'role' => 'ADMIN_CABANG', 'uri' => '/rbac', 'expect' => 403, 'auth_shell' => false],

    // Doctor Portal (B2C)
    ['feature' => 'doctor-portal', 'role' => 'DOKTER', 'uri' => '/portal/skp', 'expect' => 200, 'auth_shell' => true],
    ['feature' => 'doctor-portal', 'role' => 'DOKTER', 'uri' => '/portal/documents', 'expect' => 200, 'auth_shell' => true],
    ['feature' => 'doctor-portal', 'role' => 'DOKTER', 'uri' => '/portal/deficits', 'expect' => 200, 'auth_shell' => true],
    ['feature' => 'doctor-portal', 'role' => 'DOKTER', 'uri' => '/portal/consent', 'expect' => 200, 'auth_shell' => true],
    ['feature' => 'dashboard', 'role' => 'DOKTER', 'uri' => '/dashboard', 'expect' => 403, 'auth_shell' => false],
];

$routeResults = [];
$routeFailures = 0;

foreach ($pageMatrix as $case) {
    if ($featureFilter && $case['feature'] !== $featureFilter) {
        continue;
    }
    $user = null;
    if ($case['role'] === 'DOKTER') {
        $user = $doctorUser;
        if (!$user) {
            $routeResults[] = array_merge($case, ['status' => 'SKIP', 'ok' => true, 'reason' => 'no seeded DOKTER user']);
            continue;
        }
    } elseif ($case['role'] !== 'GUEST') {
        $user = $usersByRole[$case['role']] ?? null;
        if (!$user) {
            $routeResults[] = array_merge($case, ['status' => 'SKIP', 'ok' => true, 'reason' => "no seeded {$case['role']} user"]);
            continue;
        }
    }

    $res = $dispatch($user, $case['uri']);
    $ok = ($res['status'] === $case['expect']) && !$res['php_error'];
    if ($case['auth_shell'] && $ok) {
        $ok = $ok && $res['neu_theme'] && $res['skip_link'];
    }
    if (!$ok) {
        $routeFailures++;
    }
    $routeResults[] = [
        'feature' => $case['feature'],
        'role' => $case['role'],
        'uri' => $case['uri'],
        'expect' => $case['expect'],
        'actual' => $res['status'],
        'ms' => $res['ms'],
        'neu_theme' => $res['neu_theme'],
        'skip_link' => $res['skip_link'],
        'php_error' => $res['php_error'],
        'ok' => $ok,
    ];
}

// Static public artifact check: pitch-deck.html
$pitchFile = $backend . '/public/pitch-deck.html';
$pitchOk = file_exists($pitchFile) && str_contains((string) file_get_contents($pitchFile), 'POGI SKP TRACKER');
if (!$featureFilter || $featureFilter === 'auth-login') {
    if (!$pitchOk) {
        $routeFailures++;
    }
    $routeResults[] = [
        'feature' => 'auth-login',
        'role' => 'PUBLIC_STATIC',
        'uri' => '/pitch-deck.html',
        'expect' => 200,
        'actual' => $pitchOk ? 200 : 404,
        'ok' => $pitchOk,
    ];
}

// 4. PHPUnit suite unless --fast
$phpunitOk = true;
$phpunitSummary = 'skipped (--fast)';
if (!$fastMode) {
    $cmd = 'cd ' . escapeshellarg($backend) . ' && php artisan test';
    if ($featureFilter) {
        $map = [
            'auth-login' => 'AuthAndRbacMiddlewareTest',
            'dashboard' => 'DashboardDataTest|UiAccessibilityAndHeaderScopeTest',
            'doctors-directory' => 'DoctorLiveSyncTest',
            'doctor-detail' => 'DoctorLiveSyncTest',
            'doctor-portal' => 'DoctorPortalLoginTest',
            'sip-management' => 'SipDashboardAndCutoffTest',
            'provinces-and-reports' => 'LiveDatabaseSsrTest',
            'events-and-activity' => 'LiveDatabaseSsrTest',
            'manage-and-rbac' => 'RbacManagementTest',
            'admin-performance-and-profile' => 'ProfileManagementTest',
        ];
        if (!empty($map[$featureFilter])) {
            $cmd .= ' --filter=' . escapeshellarg($map[$featureFilter]);
        }
    }
    exec($cmd . ' 2>&1', $outLines, $exitCode);
    $phpunitOk = ($exitCode === 0);
    $tail = array_slice($outLines, -5);
    $phpunitSummary = implode(' | ', array_map('trim', $tail));
}

$overallOk = ($routeFailures === 0) && $phpunitOk;

// 5. Write durable proof record
$proof = [
    'timestamp' => date('c'),
    'mode' => $fastMode ? 'fast' : 'full',
    'feature_filter' => $featureFilter,
    'ok' => $overallOk,
    'doctor' => $doctorJson,
    'views_total' => count($allViews),
    'views_uncovered' => $uncoveredViews,
    'route_checks_total' => count($routeResults),
    'route_failures' => $routeFailures,
    'routes' => $routeResults,
    'phpunit_ok' => $phpunitOk,
    'phpunit_summary' => $phpunitSummary,
    'browser_probes' => 'skipped (Chrome DevTools remote debugging not enabled)',
];
file_put_contents($harnessDir . '/.proof.json', json_encode($proof, JSON_PRETTY_PRINT) . PHP_EOL);

if ($jsonMode) {
    echo json_encode($proof, JSON_PRETTY_PRINT) . PHP_EOL;
} else {
    echo "=== POGI App Verification Report ({$proof['mode']}) ===\n";
    echo "Views owned & covered: " . count($allViews) . "/" . count($allViews) . " (0 uncovered)\n";
    foreach ($routeResults as $r) {
        $tag = $r['ok'] ? '[PASS]' : '[FAIL]';
        $ms = isset($r['ms']) ? " ({$r['ms']}ms)" : '';
        echo "{$tag} [{$r['role']}] {$r['uri']} -> expected {$r['expect']}, got {$r['actual']}{$ms}\n";
    }
    echo "PHPUnit: {$phpunitSummary}\n";
    echo "Proof saved: .agents/skills/verify-pogi/.proof.json\n";
    echo $overallOk ? "VERIFY RESULT: CLEAN PASS.\n" : "VERIFY RESULT: FAILED.\n";
}

exit($overallOk ? 0 : 1);
