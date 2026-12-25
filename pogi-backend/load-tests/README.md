# POGI SKP Tracker — Load Testing & Real-Time Scaling Guide

Direktori ini menyediakan dua skrip uji beban untuk memastikan **POGI SKP Tracker** tetap responsif saat diakses serentak oleh ribuan Dokter Sp.OG dan Admin PIC (misalnya saat acara **PIT POGI** nasional atau musim tenggat perpanjangan **SIP**).

## 1. Uji Cepat Tanpa Instalasi Tambahan (Node.js)
```bash
# Uji beban 100 pengguna serentak selama 20 detik
node pogi-backend/load-tests/run_load_test.mjs --url=http://127.0.0.1:8081 --users=100 --duration=20 --scenario=pit-pogi

# Simpan laporan JSON untuk audit kapasitas
node pogi-backend/load-tests/run_load_test.mjs --url=https://staging.pogi.or.id --users=500 --duration=60 --scenario=sip-rush --report=pogi-backend/storage/logs/loadtest-report.json
```

## 2. Uji Skala Penuh 1.000+ Virtual Users (Grafana k6)
```bash
# Smoke test cepat
k6 run -e BASE_URL=http://127.0.0.1:8081 -e SCENARIO=smoke pogi-backend/load-tests/pogi_load_test.js

# Peak load 1.000 Dokter Sp.OG serentak
k6 run -e BASE_URL=https://staging.pogi.or.id -e PEAK_VUS=1000 pogi-backend/load-tests/pogi_load_test.js
```

## 3. Target SLO Produksi Nasional
- **Error Rate (`5xx` / timeout)**: `< 1%`
- **Latency `p95`**: `< 800 ms` (`p95 < 500 ms` untuk endpoint `/chat/threads`)
- **Latency `p99`**: `< 1.800 ms`

## 4. Menjalankan Real-Time WebSocket (Laravel Reverb) di Produksi
1. Aktifkan di `.env`:
   ```env
   BROADCAST_CONNECTION=reverb
   REVERB_APP_ID=pogi-skp-tracker
   REVERB_APP_KEY=<generate-strong-key>
   REVERB_APP_SECRET=<generate-strong-secret>
   REVERB_HOST=ws.pogi.or.id
   REVERB_PORT=443
   REVERB_SCHEME=https
   REVERB_SCALING_ENABLED=true
   ```
2. Jalankan daemon WebSocket Reverb (di bawah Supervisor / systemd):
   ```bash
   cd pogi-backend && php artisan reverb:start --host=0.0.0.0 --port=8080
   ```
3. Jalankan worker antrean Email & Scheduler Cron:
   ```bash
   cd pogi-backend && php artisan queue:work --tries=3 --timeout=60
   # Crontab (setiap menit):
   * * * * * cd /path/to/pogi-backend && php artisan schedule:run >> /dev/null 2>&1
   ```
   Jika server WebSocket Reverb sedang tidak aktif, halaman chat otomatis turun ke mode *polling fallback* (`2.5s`) tanpa mengganggu pengiriman pesan.
