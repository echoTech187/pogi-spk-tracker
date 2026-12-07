# Dokumen 05 — Bukti Pemanfaatan Kanal Otomasi WhatsApp, Antrean Jitter, & Email oleh Operator

**Sistem:** POGI SKP Tracker  
**Komponen Kode Acuan:** `DashboardController::sendFollowUp()`, `RunWaReminderCommand`, `ProcessWaQueueCommand`, `SkpFollowUpReminderMail`, `CronController`  

---

## 1. Populasi Akun Operator & Pengguna Sistem (`users = 15 Akun`)

Sebaran resmi akun operasional per peran RBAC pada basis data verifikasi (`pogi_skp_tracker_test`):

| Peran (`role`) | `scope_type` Isolasi Data | Jumlah Akun | Fungsi Utama pada Kanal Komunikasi |
| :--- | :---: | :---: | :--- |
| `SUPER_ADMIN` | `NATIONAL` | 3 | Pengelolaan RBAC, Cron Automation, Follow-Up Nasional |
| `ADMIN_PUSAT` | `NATIONAL` | 2 | Koordinasi nasional & tindak lanjut 5 cabang kepatuhan terendah |
| `ADMIN_CABANG` | `BRANCH` | 3 | Follow-up khusus dokter `INCOMPLETE` di cabangnya |
| `ADMIN_POGI` | `PIC` | 5 | Pengiriman tautan Consent OTP & pendampingan dokter binaan |
| `DOKTER` | `SELF` | 2 | Penerima notifikasi pengingat & pelapor mandiri Portal |
| **Total Akun Terdaftar** | — | **15** | Seluruh akses terikat matriks RBAC dinamis (58 izin) |

---

## 2. Bukti Rekaman Kampanye & Antrean Otomasi di Basis Data

Dari hasil inspeksi tabel `wa_blast_campaigns` dan `wa_message_queue` pada basis data verifikasi:

| Tabel | Rekaman Aktual Terverifikasi | Keterangan |
| :--- | :--- | :--- |
| **`wa_blast_campaigns`** | `"Peringatan H-7 Cutoff Bulanan 1 Desember 2026"` (`trigger_type: CRON_H_MINUS_7`) | Kampanye pengingat cutoff bulanan otomatis |
| **`wa_message_queue`** | ID: `f5365aaa-b9d3-4b4e-88d4-59e2c3d33de3` \| Penerima: `Nurul Anggraini` \| Status: **`SENT`** \| `jitter_ms: 1850` | Terkirim dengan jeda anti-ban jitter `1.850 ms` |

---

## 3. Arsitektur Kanal Notifikasi Multi-Channel (`Prioritas 3`)

1. **Follow-Up Langsung via Dashboard (`POST /dashboard/send-follow-up`)**:
   * **Kanal WhatsApp**: Normalisasi nomor `0...` $\rightarrow$ `+62...` (hanya nomor valid $\ge 9$ digit yang masuk ke `wa_message_queue`, dokter tanpa nomor valid dilewati); operator langsung mendapat daftar tombol **`Buka WhatsApp →`** (`https://wa.me/62...`) berisi pesan terpersonalisasi (`[Nama Dokter]`, `[Provinsi]`, `[Cabang]`).
   * **Kanal Email Terantre (`SkpFollowUpReminderMail implements ShouldQueue`)**: Apabila driver SMTP/remote aktif, email otomatis masuk antrean ke alamat dokter valid; apabila SMTP belum diaktifkan (`log`/`array`), respons API jujur mengembalikan `email_configured: false` & `email_status: "SKIPPED_UNCONFIGURED"`.

2. **Otomasi Scheduler H-7 & H-2 (`pogi:wa-reminder`)**:
   * Dijadwalkan pukul `08:00 WIB` setiap H-7 dan H-2 sebelum akhir bulan (`routes/console.php` & Vercel Cron `/api/cron/wa-reminder` ber-`CRON_SECRET`).
   * Menghitung kekurangan SKP tahunan berdasarkan **kredit efektif terplafon KMK** (`SkpRegulationSetting::effectiveTotalCredits()`), sehingga pesan pengingat akurat sesuai aturan Kementerian Kesehatan.

3. **Worker Anti-Ban (`pogi:wa-process-queue`)**:
   * Memproses maksimal **15 pesan per menit** (`--limit=15`) dengan jeda acak (`usleep`) antara **1.500 ms s.d. 3.000 ms** per pesan sebelum memanggil `WHATSAPP_GATEWAY_URL`.
   * Apabila gateway WA API pihak ketiga belum dipasang di environment, status antrean ditandai secara jujur sebagai `PENDING_MANUAL_WA` agar admin menindaklanjuti via link `wa.me` tanpa klaim terkirim semu.
