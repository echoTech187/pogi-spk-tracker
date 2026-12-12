#!/bin/sh
set -eu

cd /var/www/html

if [ -z "${APP_KEY:-}" ] || [ -z "${ENCRYPTION_MASTER_KEY:-}" ]; then
    echo "[entrypoint] ERROR: APP_KEY dan ENCRYPTION_MASTER_KEY wajib diisi di .env.docker!" >&2
    echo "[entrypoint] Salin .env.docker.example -> .env.docker lalu generate key sesuai DOCKER_DEPLOY.md." >&2
    exit 1
fi

mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    storage/app/private \
    storage/app/public \
    bootstrap/cache

if [ "$(id -u)" -eq 0 ]; then
    chown -R www-data:www-data storage bootstrap/cache
fi

# Always rebuild clean package manifest to match installed vendor/ (avoids stale host dev caches)
rm -f bootstrap/cache/*.php
php artisan package:discover --no-interaction

if [ "${APP_WAIT_FOR_DB:-true}" = "true" ] && [ "${DB_CONNECTION:-mysql}" != "sqlite" ]; then
    DB_H="${DB_HOST:-db}"
    DB_P="${DB_PORT:-3306}"
    echo "[entrypoint] Waiting for database ${DB_H}:${DB_P}..."
    php -r '
        $h = getenv("DB_HOST") ?: "db";
        $p = (int) (getenv("DB_PORT") ?: 3306);
        for ($i = 0; $i < 45; $i++) {
            $fp = @fsockopen($h, $p, $errno, $errstr, 2);
            if ($fp) { fclose($fp); exit(0); }
            sleep(2);
        }
        fwrite(STDERR, "[entrypoint] Database unreachable after 90s.\n");
        exit(1);
    '
fi

if [ "${APP_AUTO_BOOTSTRAP_DB:-true}" = "true" ] && [ "${DB_CONNECTION:-mysql}" = "mysql" ]; then
    php /usr/local/bin/bootstrap-db.php
fi

if [ "${APP_RUN_MIGRATIONS:-false}" = "true" ]; then
    echo "[entrypoint] Running Laravel migrations..."
    php artisan migrate --force --no-interaction
fi

if [ "${APP_SEED_DEMO_DATA:-false}" = "true" ] && [ "${APP_RUN_MIGRATIONS:-false}" = "true" ]; then
    HAS_SIP=$(php -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        echo (\Illuminate\Support\Facades\Schema::hasTable("sip_applications") && \Illuminate\Support\Facades\DB::table("sip_applications")->count() === 0) ? "1" : "0";
    ' 2>/dev/null || echo "0")
    if [ "$HAS_SIP" = "1" ]; then
        php artisan db:seed --class=SipApplicationsSeeder --force --no-interaction || true
    fi
fi

if [ ! -L public/storage ] && [ "$(id -u)" -eq 0 ]; then
    php artisan storage:link --no-interaction || true
fi

if [ "${APP_ENV:-production}" = "production" ] && [ "${APP_CACHE_ON_BOOT:-true}" = "true" ]; then
    php artisan config:cache --no-interaction
    php artisan route:cache --no-interaction
    php artisan view:cache --no-interaction
fi

if [ "$(id -u)" -eq 0 ]; then
    chown -R www-data:www-data storage bootstrap/cache
fi

exec "$@"
