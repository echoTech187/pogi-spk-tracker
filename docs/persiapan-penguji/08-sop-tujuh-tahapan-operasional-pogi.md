# Dokumen 08 — SOP Tujuh Tahapan Operasional POGI SKP Tracker

| Atribut Dokumen | Keterangan |
| :--- | :--- |
| **Nomor SOP** | SOP-POGI-SKP-001 |
| **Ruang Lingkup** | Seluruh Pengurus Pusat POGI, 38 POGI Cabang, Admin PIC, & Dokter Spesialis Obgyn |
| **Dasar Regulasi** | KMK No. HK.01.07/MENKES/1111/2026, PP No. 28 Tahun 2024, UU PDP No. 27/2022 |
| **SLA Standar Verifikasi** | Maksimal **24 Jam** kerja per pengajuan berkas |

---

## Ringkasan Alur 7 Tahapan Operasional

```
[1. Onboarding & Consent OTP] -> [2. Unggah Logbook & URL Drive] -> [3. Verifikasi & SLA PIC]
             -> [4. Rekalkulasi KMK & Detektor Defisit] -> [5. Follow-Up WA H-7/H-2 & Email]
             -> [6. Pengurusan Multi-SIP & Rekomendasi POGI] -> [7. Cutoff Bulanan & Audit Laporan]
```

---

## Rincian Prosedur Setiap Tahap

### Tahap 1 — Onboarding Anggota & Persetujuan Akses Kemenkes (Consent OTP)
* **Pelaksana:** `ADMIN_CABANG` / `ADMIN_POGI` (PIC) dan `DOKTER`.
* **Langkah Prosedur:**
  1. Admin memverifikasi data profil dokter (`npa_pogi`, `STR`, nomor WA aktif `+62`, cabang POGI, RS jejaring utama, serta periode siklus SKP 5 tahun) melalui `/doctors` atau `/manage`.
  2. Admin memilih tombol **Kirim Undangan Consent** untuk menerbitkan token unik (berlaku 7 hari) dan **Kode OTP 6 digit** (berlaku 24 jam, maksimal 5 percobaan) ke WhatsApp dokter.
  3. Dokter membuka tautan `/consent-akses/{token}`, memasukkan Kode OTP, mengisi data identitas, menandatangani surat persetujuan secara digital pada layar (*Signature Pad PNG*), dan menetapkan kata sandi login Portal Mandiri.
* **Keluaran:** Rekord persetujuan bernomor surat resmi (`.../POGI-AKSES/...`) pada `doctor_kemenkes_consents` serta akun Portal Dokter aktif.

### Tahap 2 — Penginputan Logbook SKP & Tautan Bukti Google Drive
* **Pelaksana:** `DOKTER` melalui Portal (`/portal/documents`, `/portal/skp`) atau dibantu `ADMIN_POGI` di `/doctor-detail`.
* **Langkah Prosedur:**
  1. Dokter mengunggah berkas sertifikat/logbook ke Google Drive pribadinya dan menyalin tautan resmi (`https://drive.google.com/...` atau `https://docs.google.com/...`).
  2. Dokter memilih ranah kegiatan sesuai bukti fisik (`Pelayanan`, `Pembelajaran`, atau `Pengabdian Masyarakat`), mengisi estimasi nilai SKP, lalu mengirim sebagai `SUBMITTED` atau menyimpannya sebagai draf (`NOT_SUBMITTED`).
  3. Sistem memvalidasi format HTTPS + domain resmi Google Drive/Docs serta mencatat hash SHA-256 tautan (`Anti-Storage Bloat`).
* **Keluaran:** Entri baru di `skp_entries` dan tautan metadata di `doctor_documents`.

### Tahap 3 — Verifikasi Substantif & Penilaian SLA Verifikator
* **Pelaksana:** `ADMIN_POGI` (PIC Pengampu) dalam batas waktu **SLA < 24 jam**.
* **Langkah Prosedur:**
  1. Admin PIC membuka daftar dokter binaan dengan filter `Pending Verifikasi` (`/doctors?filter=pending`).
  2. PIC membuka pratinjau tautan Google Drive, mencocokkan nama peserta, tanggal kegiatan dalam rentang siklus aktif, ranah KMK, dan jumlah SKP.
  3. Sistem menolak pengesahan secara otomatis apabila dokter belum memiliki minimal 1 berkas bukti aktif (`doctor_documents`).
  4. PIC memilih **Verifikasi / Setujui (`DONE`)** atau **Tolak dengan Alasan (`REJECTED`)**.
* **Keluaran:** Status entri diperbarui; sistem merekam durasi penyelesaian (`turnaround_time_seconds`) ke `verifier_performance_logs` dan jejak audit `audit_logs`.

### Tahap 4 — Rekalkulasi Otomatis Regulasi KMK 1111/2026 & Deteksi Defisit
* **Pelaksana:** Sistem Otomatis (`SkpEvaluator` & `DoctorController::recalculateDoctorSkpState`).
* **Langkah Prosedur:**
  1. Setiap mutasi verifikasi atau edit/hapus entri memicu penjumlahan ulang kredit `DONE` per ranah.
  2. Sistem menerapkan pembatasan plafon maksimal (`Pelayanan <= 128`, `Pembelajaran <= 64`, `Pengabdian <= 16`).
  3. Status dokter ditetapkan **`COMPLETE`** hanya apabila pending SKP = `0`, ketiga ranah memenuhi batas minimal (`>= 96`, `>= 32`, `>= 3,2`), dan total efektif `>= 160`.
  4. Untuk dokter yang masih `INCOMPLETE`, menu **Detektor Kekurangan SKP** (`/portal/deficits`) menampilkan selisih SKP tiap ranah dan rekomendasi kegiatan ilmiah POGI di `/events`.
* **Keluaran:** Pembaruan real-time `doctor_skp_periods`, `doctors.status`, dan indikator kesiapan SIP.

### Tahap 5 — Follow-Up Proaktif H-7 / H-2 & Eskalasi Kepatuhan
* **Pelaksana:** Otomasi Cron (`/api/cron/wa-reminder` / `pogi:wa-reminder`) serta `ADMIN_PUSAT` / `ADMIN_CABANG` via Dashboard.
* **Langkah Prosedur:**
  1. Pada **H-7** dan **H-2** sebelum akhir bulan pukul `08:00 WIB`, sistem menyeleksi seluruh dokter `INCOMPLETE` yang memiliki nomor WhatsApp valid (dokter tanpa nomor valid dilewati dan dicatat di audit).
  2. Sistem menghitung target pace tahun berjalan menggunakan kredit terplafon KMK dan memasukkan pesan ke `wa_message_queue` dengan jeda anti-ban **1.500–3.000 ms** (`maks 15 pesan/menit`).
  3. Secara manual kapan saja, Pengurus Pusat/Cabang dapat menjalankan modal **Kirim Follow-Up** di `/dashboard` untuk membuka pesan `wa.me` langsung dan mengantrekan email pengingat `SkpFollowUpReminderMail` (bila SMTP aktif).
* **Keluaran:** Log kampanye `wa_blast_campaigns`, antrean `wa_message_queue`, dan email pengingat terantre.

### Tahap 6 — Pengurusan Multi-SIP & Penerbitan Surat Rekomendasi POGI
* **Pelaksana:** `DOKTER`, `ADMIN_CABANG`, & `ADMIN_POGI`.
* **Langkah Prosedur:**
  1. Dokter atau Admin mengajukan permohonan SIP (`BARU`, `PERPANJANGAN`, atau `MUTASI_TEMPAT`) melalui `/sip` atau `/portal/skp` dengan memilih slot SIP Utama atau SIP Tambahan (`doctor_additional_institutions`, batas PP 28/2024 maksimal **3 SIP aktif**).
  2. Admin memverifikasi kelayakan 160 SKP (`CEK_SKP_BERKAS`) lalu memajukan status ke **`REKOMENDASI_POGI`** untuk mencetak **Surat Rekomendasi POGI (PDF)** bernomor resmi.
  3. Setelah berkas masuk ke Dinas Kesehatan / PTSP (`PROSES_DINKES_PTSP`) dan terbit, Admin menginput nomor & tanggal kadaluarsa SIP baru pada tahap **`SIP_TERBIT`** (otomatis memperbarui slot SIP dokter terkait). Jika ada kekurangan berkas, tiket diarahkan ke `REVISI_DITOLAK`.
* **Keluaran:** Tiket SIP tuntas, arsip PDF Surat Rekomendasi POGI, serta pembaruan masa aktif praktik pada profil dokter.

### Tahap 7 — Cutoff Bulanan Terkunci, Audit SLA Tim, & Pelaporan Eksekutif
* **Pelaksana:** Otomasi Cron (`pogi:monthly-cutoff` / `/api/cron/monthly-cutoff`) & `SUPER_ADMIN` / `ADMIN_PUSAT`.
* **Langkah Prosedur:**
  1. Setiap tanggal terakhir bulan pukul **23:59 WIB**, sistem mengambil snapshot status seluruh dokter (`monthly_cutoff_snapshots` + `monthly_doctor_cutoff_details`) dan menguncinya (`is_locked = 1`).
  2. Pimpinan meninjau tren bulanan per cabang di **`/reports`** (terisolasi sesuai cakupan `BRANCH`/`NATIONAL`) dan mengekspor laporan PDF 1 halaman.
  3. Koordinator Pusat meninjau skor SLA & beban binaan admin di **`/admin-performance`**, serta menjalankan **Auto-Balance PIC** bila ditemukan verifikator dengan beban $\ge 42$ dokter.
* **Keluaran:** Laporan bulanan permanen yang dapat diaudit, skor KPI tim, dan pemerataan beban kerja periode berikutnya.
