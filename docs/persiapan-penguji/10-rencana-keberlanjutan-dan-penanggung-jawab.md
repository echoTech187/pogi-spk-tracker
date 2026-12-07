# Dokumen 10 — Rencana Keberlanjutan & Penanggung Jawab Sistem

**Sistem:** POGI SKP Tracker  
**Lingkungan Produksi:** Vercel Serverless (`vercel-php@0.7.4`) + Managed MySQL/TiDB  

---

## 1. Matriks Penanggung Jawab Sistem (RACI Matrix Lintas 5 Peran)

| Aktivitas Tata Kelola & Operasional | `SUPER_ADMIN` | `ADMIN_PUSAT` | `ADMIN_CABANG` | `ADMIN_POGI` (PIC) | `DOKTER` |
| :--- | :---: | :---: | :---: | :---: | :---: |
| Pengelolaan Hak Akses Dinamis & Peran (`/rbac`) | **R / A** | I | — | — | — |
| Penyesuaian Parameter Regulasi KMK & Master Data (`/manage`) | **A** | **R** | I | I | I |
| Pemantauan Kepatuhan & Pengiriman Follow-Up Cabang/Nasional | **A** | **R** (Nasional) | **R** (Cabangnya) | **C** | — |
| Verifikasi Logbook, Dokumen Drive, & Pendampingan Anggota | I | **C** | **R** (Cabangnya) | **R / A** (Binaannya) | **C** |
| Pemrosesan Pengajuan SIP 5+2 Tahap & Rekomendasi PDF (`/sip`) | I | **C** | **R / A** (Cabangnya) | **R** | **C** (Pemohon) |
| Unggah Tautan Bukti & Tanda Tangan Consent Kemenkes (`/portal/*`) | — | — | I | **C** | **R / A** |
| Pemeliharaan Cron Otomasi, Rotasi Secret, & Backup DB | **R / A** | I | — | — | — |

*(Keterangan: **R** = Responsible [Pelaksana], **A** = Accountable [Penanggung Jawab Akhir], **C** = Consulted [Dimintai Masukan], **I** = Informed [Diberi Informasi])*

---

## 2. Arsitektur Keberlanjutan Teknis (Tanpa Server Permanen / Biaya Operasional Efisien)

1. **Runtime Stateless & Cache Persisten (`pogi-backend/vercel.json`)**:
   * `SESSION_DRIVER=cookie` (`SESSION_ENCRYPT=true`) menjaga sesi pengguna tetap aktif lintas instance lambda serverless.
   * `CACHE_STORE=database` memastikan cache matriks RBAC dan pengaturan regulasi SKP terbagi secara konsisten antar pemanggilan lambda.
   * Kebijakan penyimpanan bukti **URL-Only Google Drive** membuat kapasitas penyimpanan server tetap mendekati nol meskipun jumlah anggota tumbuh di atas 5.000 dokter.
2. **Skalabilitas Paginasi & Kueri Agregat**:
   * Pencarian direktori dokter (`GET /api/doctors`) dan manajemen master 5 tab (`GET /api/manage/{entity}`) berjalan berbasis paginasi server agar waktu muat halaman tetap cepat seiring pertumbuhan basis data anggota.
3. **Otomasi Latar Belakang via Vercel Crons**:
   * Pengingat cutoff H-7/H-2 (`/api/cron/wa-reminder`, jadwal `0 1 * * *`) dan penguncian snapshot akhir bulan (`/api/cron/monthly-cutoff`, jadwal `59 16 28-31 * *`) berjalan otomatis tanpa membutuhkan VM terpisah.

---

## 3. Jadwal Pemeliharaan Berkala (Maintenance Plan)

| Frekuensi | Aktivitas Pemeliharaan | Penanggung Jawab | Indikator Keberhasilan |
| :---: | :--- | :--- | :--- |
| **Harian** | Pemantauan antrean pengingat `wa_message_queue`, log antrean email, & verifikasi berkas pending | `ADMIN_POGI` & `ADMIN_PUSAT` | SLA rata-rata tim tetap **< 24 jam** |
| **Mingguan** | Pemeriksaan log aktivitas `/activity` dan anomali kegagalan cron / SMTP | `SUPER_ADMIN` | Tidak ada job cron gagal berulang |
| **Bulanan** | Validasi snapshot terkunci `monthly_cutoff_snapshots` (tgl 1 tiap bulan), redistribusi PIC overload ($\ge 42$ dokter), serta backup basis data terenkripsi | `SUPER_ADMIN` & `ADMIN_PUSAT` | Snapshot bulan lalu terkunci (`is_locked = 1`) & beban PIC seimbang ($35\text{–}40$ dokter) |
| **Insidental / Per Rilis** | Pembaruan parameter KMK pada `/manage`, rotasi `CRON_SECRET` / `APP_KEY` bila diperlukan, dan eksekusi penuh `verify-pogi/verify.php --ci` sebelum deploy | `SUPER_ADMIN` / Tim TI POGI | `VERIFY RESULT: CLEAN PASS` sebelum rilis ke produksi |
