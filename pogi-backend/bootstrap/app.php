<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // TrustProxies reads config('trustedproxy.proxies') at request time (safe under config:cache)
        $middleware->append(\App\Http\Middleware\SecurityHeadersMiddleware::class);
        $middleware->validateCsrfTokens(except: [
            'api/cron/*',
            'api/v1/integration/*',
        ]);
        $middleware->alias([
            'role'         => \App\Http\Middleware\RequireRole::class,
            'perm'         => \App\Http\Middleware\RequirePermission::class,
            'branch.scope' => \App\Http\Middleware\EnsureBranchAccess::class,
            'active'       => \App\Http\Middleware\ActiveUserOnly::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

if (isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL']) || getenv('VERCEL')) {
    $app->useStoragePath('/tmp/storage');
}

return $app;
