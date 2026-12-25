#!/usr/bin/env bash
set -euo pipefail

# POGI SKP Tracker — 1-Command Production Tuning & Cache Warmup Script
# Jalankan di server produksi/staging setiap selesai deploy:
#   bash pogi-backend/deploy/tune-production.sh

cd "$(dirname "$0")/.."

echo "[1/5] Menjalankan migrasi indeks performa database..."
php artisan migrate --force

echo "[2/5] Membangun cache produksi Laravel (config, routes, views, events)..."
php artisan optimize

echo "[3/5] Memverifikasi jadwal otomasi (SIP H-180/H-90/H-30 & SKP Tahunan)..."
php artisan schedule:list

echo "[4/5] Me-restart worker antrean & daemon WebSocket Reverb..."
php artisan queue:restart || true
php artisan reverb:restart || true

echo "[5/5] Selesai! Rekomendasi PHP-FPM + OPcache produksi:"
echo "  - pm = dynamic | pm.max_children = 80 | pm.start_servers = 16 | pm.min_spare_servers = 12 | pm.max_spare_servers = 32"
echo "  - opcache.enable=1 | opcache.memory_consumption=256 | opcache.max_accelerated_files=20000 | opcache.validate_timestamps=0"
echo "  - .env: APP_DEBUG=false | CACHE_STORE=redis | SESSION_DRIVER=redis | QUEUE_CONNECTION=redis | BROADCAST_CONNECTION=reverb | REVERB_SCALING_ENABLED=true"
