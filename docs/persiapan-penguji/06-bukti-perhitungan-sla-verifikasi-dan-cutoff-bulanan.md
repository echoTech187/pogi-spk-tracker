# Dokumen 06 — Bukti Perhitungan SLA Waktu Pemrosesan Berkas & Snapshot Cutoff Bulanan

**Sistem:** POGI SKP Tracker  
**Komponen Kode Acuan:** `DoctorController::verifyCredits()`, `AdminPerformanceController`, `RunMonthlyCutoffCommand`, `ReportController`  

---

## 1. Perhitungan Waktu Layanan Verifikasi Berkas (SLA Turnaround Time)

### A. Cara Pencatatan Otomatis (`verifier_performance_logs`)
Setiap kali Admin PIC atau Verifikator mengesahkan atau memverifikasi berkas/kredit SKP dokter, sistem mencatat durasi pemrosesan (`turnaround_time_seconds`) berdasarkan selisih waktu sejak berkas diajukan/diunggah hingga disahkan:

$$\text{Turnaround Time (Detik)} = t_{\text{verifikasi}} - t_{\text{pengajuan}}$$

$$\text{Rata-Rata SLA per Admin (Jam)} = \text{round}\left(\frac{\text{AVG}(\texttt{turnaround\_time\_seconds})}{3600},\ 1\right)$$

### B. Bukti Log Aktual Basis Data Verifikasi (`verifier_performance_logs`)

Dari hasil inspeksi tabel `verifier_performance_logs` pada `pogi_skp_tracker_test`:

| Verifikator (`users.full_name`) | Jenis Aksi (`action_type`) | Durasi (`turnaround_time_seconds`) | Konversi Menit / Jam | Timestamp Tercatat |
| :--- | :---: | :---: | :---: | :--- |
| **Bp. Ircham** | `VERIFIED` | **180 detik** | **3 menit 0 detik** (**0,05 jam**) | `2026-12-04 09:43:54` |

*Catatan Transparansi Audit:* Pada `AdminPerformanceController::index()`, metrik SLA tim tidak pernah memakai nilai *hardcode/random*; apabila seorang admin belum memiliki catatan di `verifier_performance_logs`, sistem menampilkan `0 Jam` apa adanya sampai aksi verifikasi nyata dilakukan.

---

## 2. Bukti Eksekusi Snapshot Cutoff Bulanan (`monthly_cutoff_snapshots`)

Sistem menjalankan konsolidasi akhir bulan (`php artisan pogi:monthly-cutoff` setiap akhir bulan pukul **23:59 WIB** atau melalui Vercel Cron `/api/cron/monthly-cutoff`). Snapshot terkunci (`is_locked = 1`) sehingga angka laporan historis tidak berubah meski data masa depan diperbarui.

### Rekaman Historis 3 Periode Cutoff Bulanan di Basis Data:

| Periode (`YYYY-MM`) | Dokter Dipantau | Status `COMPLETE` | Status `INCOMPLETE` | Total SKP Terverifikasi | Total SKP Pending | Status Kunci |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **2026-10 (Okt 2026)** | 200 | 52 (26,0%) | 148 (74,0%) | 16.210,00 SKP | 480,00 SKP | Terkunci (`is_locked = 1`) |
| **2026-11 (Nov 2026)** | 200 | 68 (34,0%) | 132 (66,0%) | 18.450,00 SKP | 342,50 SKP | Terkunci (`is_locked = 1`) |
| **2026-12 (Des 2026)** | 200 | 42 (21,0%) | 158 (79,0%) | 13.285,00 SKP | 0,00 SKP | Terkunci (`is_locked = 1`) |

### Isolasi Data Laporan Historis untuk Cabang (`ReportController`)
* Untuk pengguna `SUPER_ADMIN` / `ADMIN_PUSAT` (`NATIONAL`), halaman **`/reports`** menampilkan agregat nasional di atas.
* Untuk pengguna `ADMIN_CABANG` (`BRANCH`) atau `ADMIN_POGI` (`PIC`), sistem menggabungkan (`JOIN`) **`monthly_doctor_cutoff_details`** dengan **`doctors`** sehingga admin cabang hanya melihat metrik kepatuhan dokter di cabangnya pada bulan snapshot tersebut — bukan angka nasional.
