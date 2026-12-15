<?php
/**
 * POGI SKP Tracker - Static Dist Exporter
 * Renders Laravel Blade views with live database context into static HTML pages for Vercel deployment.
 * Eliminates the need for any legacy prototype files.
 */

require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$backendDir = dirname(__DIR__);
$distDir = dirname($backendDir) . '/dist';
$publicDir = $backendDir . '/public';

echo "[export_dist] Exporting Blade views to $distDir...\n";

if (!is_dir($distDir)) {
    mkdir($distDir, 0755, true);
}

// Prune stale files in distDir before copying current public assets & fresh HTML exports
$preserveRoot = [$distDir];
$pruneDir = function (string $dir) use (&$pruneDir) {
    if (!is_dir($dir)) return;
    foreach (scandir($dir) as $item) {
        if ($item === '.' || $item === '..') continue;
        $target = $dir . DIRECTORY_SEPARATOR . $item;
        if (is_dir($target)) {
            $pruneDir($target);
            @rmdir($target);
        } else {
            @unlink($target);
        }
    }
};
foreach (['css', 'js', 'assets'] as $sub) {
    $pruneDir($distDir . DIRECTORY_SEPARATOR . $sub);
}
foreach (glob($distDir . DIRECTORY_SEPARATOR . '*.html') ?: [] as $staleHtml) {
    @unlink($staleHtml);
}

// 1. Copy public assets (css, js, assets, etc.)
function copyRecursive($src, $dst) {
    if (!file_exists($src)) return;
    if (is_dir($src)) {
        if (!is_dir($dst)) mkdir($dst, 0755, true);
        $files = scandir($src);
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') continue;
            copyRecursive("$src/$file", "$dst/$file");
        }
    } else {
        copy($src, $dst);
    }
}

$entries = scandir($publicDir);
foreach ($entries as $e) {
    if (in_array($e, ['.', '..', 'index.php', '.htaccess'])) continue;
    copyRecursive("$publicDir/$e", "$distDir/$e");
}
echo "[export_dist] Public assets copied.\n";

$allowRaw = in_array('--raw', $argv ?? [], true);
$allowProdDemo = in_array('--allow-production-demo', $argv ?? [], true);

if (app()->environment('production') && !$allowProdDemo) {
    fwrite(STDERR, "[export_dist] ABORT: Dilarang mengekspor static dist/*.html langsung dari basis data APP_ENV=production tanpa flag --allow-production-demo.\n");
    exit(1);
}

/**
 * Redact PII & sensitive operational fields from static Git-committed dist/*.html exports.
 */
function sanitizeStaticExportHtml(string $html): string
{
    $replacements = [
        // Redact decrypted & encrypted LMS passwords and credentials
        '/"plataran_sehat_password"\s*:\s*"[^"]*"/i' => '"plataran_sehat_password":""',
        '/"plataran_sehat_pass_encrypted"\s*:\s*"[^"]*"/i' => '"plataran_sehat_pass_encrypted":null',
        '/"plataran_sehat_username"\s*:\s*"[^"]*"/i' => '"plataran_sehat_username":"demo_lms_user"',
        // Redact email & recipient contact fields in embedded JSON & AUTH_USER
        '/"(email|contact_email|assigned_pic_email|phone_email|recipient_contact)"\s*:\s*"[^"]*@[^"]*"/i' => '"$1":"demo@pogi.or.id"',
        '/\b[A-Z0-9._%+\-]+@(?!pogi\.or\.id\b)[A-Z0-9.\-]+\.[A-Z]{2,}\b/i' => 'demo@pogi.or.id',
        '/\b[A-Z0-9._%+\-]+@pogi\.or\.id\b/i' => 'demo@pogi.or.id',
        // Redact phone / WhatsApp numbers in embedded JSON
        '/"(whatsapp_number|phone|phone_number|contact_phone|assigned_pic_phone|phone_email|recipient_contact)"\s*:\s*"\+?\d[\d\s\-]{5,}"/i' => '"$1":"+628000000000"',
        // Redact STR, SIP, NPA, expiry, and Kemenkes IDs in embedded JSON
        '/"(strNumber|str_number)"\s*:\s*"[^"]+"/i' => '"$1":"00.00.000.0.00.000000"',
        '/"(sipNumber|sip_number|issued_sip_number)"\s*:\s*"[^"]+"/i' => '"$1":"SIP-DEMO-000"',
        '/"npa_pogi"\s*:\s*"[^"]+"/i' => '"npa_pogi":"#POGI-DEMO-0000"',
        '/"(sip_expiry_date|sipExpiry)"\s*:\s*"[^"]+"/i' => '"$1":"2030-12-31"',
        '/"kemenkes_membership_id"\s*:\s*"[^"]+"/i' => '"kemenkes_membership_id":"-"',
        // Redact personal name & PIC/actor fields in JSON payloads
        '/"(full_name|doctor_name|user_name|assigned_pic_name|actor)"\s*:\s*"[^"]+"/i' => '"$1":"Anggota / Pengurus Demo"',
        // Redact encrypted NIK, hash, address, birth metadata, and signature data URLs
        '/"(nik_encrypted|nik_hash|nik|birth_place|birth_date|address|secretariat_address|signature_data_url)"\s*:\s*"[^"]+"/i' => '"$1":"-"',
        // Scrub physician titles inside audit log details & SSR table strings
        '/\bdr\.\s+[A-Z][^"<,\n]{2,60}/u' => 'dr. Anggota Demo, Sp.OG',
        // Redact CSRF meta token so static exports never embed live tokens
        '/<meta name="csrf-token" content="[^"]*">/i' => '<meta name="csrf-token" content="">',
        // Redact JSON-escaped localhost URLs (e.g. http:\/\/localhost:8000\/api\/doctors)
        '#https?:\\\\/\\\\/(?:localhost|127\.0\.0\.1)(?::\d+)?\\\\/#i' => '\/',
    ];

    foreach ($replacements as $pattern => $replacement) {
        $html = preg_replace($pattern, $replacement, $html) ?? $html;
    }

    // Mask real seeded admin & PIC identities if printed in sidebar/AUTH_USER/JSON
    $html = str_ireplace(
        ['super@example.com', 'cut.simatupang@pogi.or.id', 'vivi@pogi.or.id', 'Dian Imas', 'Dian Ratnasari'],
        ['demo.admin@pogi.or.id', 'dokter.demo@pogi.or.id', 'pic.demo@pogi.or.id', 'Pengurus Demo', 'Pengurus Demo'],
        $html
    );

    return $html;
}

// 2. Set synthetic Super Admin session for UI shell rendering (no real user identity leaked)
$user = new App\Models\User([
    'id' => '00000000-0000-4000-8000-000000000001',
    'full_name' => 'Pengurus Demo POGI',
    'email' => 'demo.admin@pogi.or.id',
    'role' => 'SUPER_ADMIN',
    'branch' => 'Pusat',
    'is_active' => true,
    'account_status' => 'ACTIVE',
]);
$user->id = '00000000-0000-4000-8000-000000000001';
Auth::login($user);

// 3. Define view render routes
$pages = [
    'dashboard' => [App\Http\Controllers\DashboardController::class, 'index'],
    'doctors' => [App\Http\Controllers\DoctorController::class, 'index'],
    'sip' => [App\Http\Controllers\SipController::class, 'index'],
    'doctor-detail' => [App\Http\Controllers\DoctorController::class, 'show'],
    'events' => [App\Http\Controllers\EventController::class, 'index'],
    'activity' => [App\Http\Controllers\ActivityController::class, 'index'],
    'provinces' => [App\Http\Controllers\ProvinceController::class, 'index'],
    'reports' => [App\Http\Controllers\ReportController::class, 'index'],
    'admin-performance' => [App\Http\Controllers\AdminPerformanceController::class, 'index'],
    'manage' => [App\Http\Controllers\ManageController::class, 'index'],
    'rbac' => [App\Http\Controllers\RbacController::class, 'index'],
    'profile' => [App\Http\Controllers\ProfileController::class, 'index'],
];

// 4. Render Login & Doctor Login views specifically (logout temporarily, then re-login)
try {
    Auth::logout();
    $loginHtml = view('login', ['errors' => new Illuminate\Support\ViewErrorBag()])->render();
    $loginHtml = preg_replace('#https?://(?:localhost|127\.0\.0\.1)(?::\d+)?/#', '/', $loginHtml);
    file_put_contents("$distDir/login.html", $loginHtml);
    echo "  [OK] login.html (" . strlen($loginHtml) . " bytes)\n";

    $doctorLoginHtml = view('doctor-login', ['errors' => new Illuminate\Support\ViewErrorBag()])->render();
    $doctorLoginHtml = preg_replace('#https?://(?:localhost|127\.0\.0\.1)(?::\d+)?/#', '/', $doctorLoginHtml);
    file_put_contents("$distDir/doctor-login.html", $doctorLoginHtml);
    echo "  [OK] doctor-login.html (" . strlen($doctorLoginHtml) . " bytes)\n";
} catch (Throwable $e) {
    echo "  [FAIL] login: " . $e->getMessage() . "\n";
}

// Re-login Super Admin after logout (critical: without this, AUTH_USER.name = 'Pengguna')
Auth::login($user);

$req = Illuminate\Http\Request::create('/', 'GET');
$req->setUserResolver(fn () => $user);

foreach ($pages as $slug => [$ctrlClass, $method]) {
    try {
        $controller = app($ctrlClass);
        $result = $controller->$method($req);
        if ($result instanceof Illuminate\Http\RedirectResponse) {
            echo "  [SKIP] $slug.html (redirect target: " . $result->getTargetUrl() . ")\n";
            continue;
        }
        $html = $result->render();

        // Fix asset URLs to be root-relative for static hosting (e.g. Vercel)
        $html = preg_replace('#https?://(?:localhost|127\.0\.0\.1)(?::\d+)?/#', '/', $html);

        if (!$allowRaw) {
            $html = sanitizeStaticExportHtml($html);
        }

        file_put_contents("$distDir/$slug.html", $html);
        echo "  [OK] $slug.html (" . strlen($html) . " bytes)\n";

        if ($slug === 'dashboard') {
            file_put_contents("$distDir/index.html", $html);
            echo "  [OK] index.html (dashboard copy)\n";
        }
    } catch (Throwable $e) {
        echo "  [FAIL] $slug: " . $e->getMessage() . "\n";
    }
}

echo "[export_dist] Export completed successfully!\n";
