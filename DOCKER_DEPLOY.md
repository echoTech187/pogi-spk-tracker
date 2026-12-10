# Panduan Docker & Deployment — POGI SKP Tracker

Proyek ini sudah dikemas dalam container multi-layanan siap produksi menggunakan Docker Compose:

- **`web`** (`nginx:1.27-alpine`): Reverse proxy + aset statis `public/` pada port `${APP_PORT:-8080}` (`docker/nginx/default.conf`).
- **`app`** (`php:8.3-fpm-bookworm`): Runtime Laravel 12 (`pdo_mysql`, `pdo_pgsql`, `redis`, `gd`, `intl`, `opcache`), inisialisasi DB otomatis (`docker/bootstrap-db.php`) & migrasi.
- **`queue`**: Menjalankan `php artisan queue:work` secara persisten.
- **`scheduler`**: Menjalankan `php artisan schedule:work` untuk cron `Asia/Jakarta` (`pogi:monthly-cutoff`, `pogi:wa-reminder`, `pogi:wa-process-queue`).
- **`db`**: *(Opsional — aktifkan dengan `--profile local-db`)* MySQL 8.4 lokal dengan volume persisten `mysql_data`. Secara default `docker compose up -d` terhubung ke database eksternal (`DB_HOST` di `.env.docker`, misalnya **TiDB Cloud** atau Managed MySQL/PostgreSQL).
- **`redis`**: Redis 7 dengan persistence AOF untuk session, cache, dan antrean.

---

## 1. Uji Coba Lokal (Laptop / Staging)

1. Pastikan **Docker Desktop** sedang menyala.
2. Siapkan environment di `.env.docker` (salin dari `.env.docker.example`).
   - Untuk terhubung ke **TiDB Cloud / DB Eksternal**: isi `DB_HOST`, `DB_PORT=4000`, `DB_URL`, `MYSQL_ATTR_SSL_CA=/etc/ssl/certs/ca-certificates.crt`, dan samakan `APP_KEY` serta `ENCRYPTION_MASTER_KEY` dengan kunci yang dipakai database tersebut (`APP_AUTO_BOOTSTRAP_DB=false`, `APP_SEED_DEMO_DATA=false`).
   - Untuk memakai **MySQL lokal di dalam Docker**: set `DB_HOST=db`, `DB_PORT=3306`, lalu jalankan dengan `--profile local-db`.
3. Build dan jalankan seluruh layanan:
   ```bash
   # Menggunakan database eksternal / TiDB Cloud:
   docker compose up -d

   # Atau jika memakai MySQL container lokal:
   docker compose --profile local-db up -d
   ```
4. Pantau status container hingga sehat (*healthy*):
   ```bash
   docker compose ps
   docker compose logs -f app
   ```
5. Buka aplikasi di browser: **`http://localhost:8080`** (healthcheck: `http://localhost:8080/up`).

---

## 2. Deployment Produksi (`https://www.pogi-spktracker.org`)

1. Pada server VPS Ubuntu / Coolify / Dokploy:
   - Clone repository, salin `.env.docker.example` menjadi `.env.docker`.
   - Generate kunci rahasia baru & simpan salinan `ENCRYPTION_MASTER_KEY` di brankas organisasi POGI:
     ```bash
     php -r "echo 'APP_KEY=base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
     php -r "echo 'ENCRYPTION_MASTER_KEY=base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
     ```
   - Set parameter produksi di `.env.docker`:
     - `APP_ENV=production`
     - `APP_DEBUG=false`
     - `APP_URL=https://www.pogi-spktracker.org`
     - `SESSION_SECURE_COOKIE=true`
     - `APP_SEED_DEMO_DATA=false` *(agar tidak memasukkan data demo; hanya memuat 38 Provinsi & 38 Cabang POGI + regulasi awal)*
     - Isi `DB_PASSWORD`, `CRON_SECRET`, `WHATSAPP_GATEWAY_URL`, `WHATSAPP_GATEWAY_TOKEN`, serta konfigurasi email/S3.
2. Jalankan stack produksi:
   ```bash
   docker compose --env-file .env.docker up -d --build
   ```
3. Pasang reverse proxy SSL di host (Caddy / Nginx + Certbot Let's Encrypt / Cloudflare Tunnel) yang meneruskan trafik HTTPS `www.pogi-spktracker.org` -> `http://127.0.0.1:8080` beserta header standar `X-Forwarded-Proto https` dan `Host`.
   *(Laravel sudah mengaktifkan `trustProxies(at: '*')` di `pogi-backend/bootstrap/app.php`.)*

---

## 3. Mengaktifkan Gateway WhatsApp Self-Hosted OpenWA (`--profile openwa`)

1. Jalankan stack beserta kontainer `openwa` (`rmyndharis/openwa:latest` dengan engine `baileys`):
   ```bash
   docker compose --profile openwa up -d
   ```
2. Ambil API Key OpenWA dari volume kontainer:
   ```bash
   docker exec pogi-openwa cat /app/data/.api-key
   ```
3. Buka dashboard OpenWA di `http://127.0.0.1:2785` *(atau via SSH tunnel `ssh -L 2785:127.0.0.1:2785 user@ip-vps` jika di VPS)*, buat sesi bernama **`pogi-otp`**, lalu scan QR code dari nomor WhatsApp khusus notifikasi POGI.
4. Setel parameter berikut di `.env.docker`:
   ```dotenv
   WHATSAPP_DRIVER=openwa
   WHATSAPP_GATEWAY_URL=http://openwa:2785
   WHATSAPP_GATEWAY_TOKEN=<hasil_api_key_openwa>
   WHATSAPP_OPENWA_SESSION_ID=pogi-otp
   ```
5. Reload kontainer Laravel agar konfigurasi baru aktif:
   ```bash
   docker compose --profile openwa up -d --force-recreate app queue scheduler
   ```

