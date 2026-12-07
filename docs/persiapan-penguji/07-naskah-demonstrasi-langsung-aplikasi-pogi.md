# Dokumen 07 — Naskah Demonstrasi Langsung Aplikasi POGI SKP Tracker

**Target Waktu Demo:** 12 – 15 Menit  
**Aktor Uji Demo:** `SUPER_ADMIN` (`ade@pogi.or.id`), `ADMIN_CABANG` (`sekretariat.jabar@pogi.or.id`), `ADMIN_POGI` (`sekretariat.pusat@pogi.or.id`), dan `DOKTER` (`dokter.verify@pogi.or.id`)  

---

## Persiapan Sebelum Memulai Demo
1. Pastikan layanan web Laravel & MySQL lokal aktif (atau akses URL staging/Vercel produksi).
2. Siapkan 2 profil browser (mis. jendela utama untuk Konsol Pengurus POGI pada `/login`, dan jendela incognito untuk Portal Mandiri Dokter pada `/doctor/login`).
3. Siapkan 1 contoh URL valid Google Drive (mis. `https://drive.google.com/file/d/1DemoPogiCert/view`) dan 1 contoh URL tidak valid (mis. `https://example.com/fake.pdf`) untuk uji penolakan validasi.

---

## Skenario Demo 5 Babak

### Babak 1 — Dashboard Kepatuhan Nasional & Follow-Up Multi-Kanal (3 Menit)
* **Rute:** `/login` $\rightarrow$ `/dashboard` (login sebagai `SUPER_ADMIN`: `ade@pogi.or.id`).
* **Langkah Aksi:**
  1. Tunjukkan 4 kartu KPI utama (**200 Dokter**, **42 Complete / 21%**, **158 Incomplete / 79%**, **Rata-rata Progres 41,52%**), Komposisi 3 Ranah KMK 1111/2026 (`60–80%`, `20–40%`, `2–10%`, `0% bebas`), dan Peta Interaktif 38 Provinsi/Cabang.
  2. Klik salah satu kartu KPI (**KPI Drilldown Modal**), tunjukkan pemetaan dokter tuntas vs triase dokter incomplete (baik di desktop maupun tampilan kartu mobile).
  3. Klik tombol **Kirim Follow-Up**, pilih target **5 Cabang Kepatuhan Terendah**, centang **WhatsApp** & **Email**, lalu kirim.
* **Poin Bukti ke Penguji:** Sistem langsung menyusun daftar tautan `https://wa.me/62...` terpersonalisasi, mencatat ke `wa_message_queue`, dan melaporkan status email secara jujur (`SKIPPED_UNCONFIGURED` bila SMTP dev nonaktif atau terantre bila SMTP aktif).

### Babak 2 — Kontrol Akses RBAC Dinamis & Isolasi Multi-Tenant Cabang (2,5 Menit)
* **Rute:** `/rbac` (`SUPER_ADMIN`) $\rightarrow$ pindah sesi ke `ADMIN_CABANG` (`sekretariat.jabar@pogi.or.id`).
* **Langkah Aksi:**
  1. Buka **`/rbac`**, perlihatkan matriks **58 izin × 5 peran**, jenis `scope_type` tiap peran (`NATIONAL`, `BRANCH`, `PIC`, `SELF`), serta fitur pembuatan peran kustom baru.
  2. Gunakan sesi `ADMIN_CABANG` (Jawa Barat): tunjukkan bahwa angka dashboard & daftar `/doctors` otomatis tersaring hanya untuk dokter di **POGI Cabang Jawa Barat**, menu `/manage` dan `/rbac` hilang dari sidebar, dan percobaan akses langsung ke URL `/manage` membalas **`403 Forbidden`**.
* **Poin Bukti ke Penguji:** Isolasi cabang tidak bergantung pada UI semata, melainkan ditegakkan di backend oleh `AccessScopeService` & middleware RBAC.

### Babak 3 — Verifikasi Berkas, Validasi Domain Drive, & Evaluator KMK (3 Menit)
* **Rute:** `/doctors` $\rightarrow$ `/doctor-detail?id=...` (`ADMIN_POGI`: `sekretariat.pusat@pogi.or.id`).
* **Langkah Aksi:**
  1. Demonstrasikan pencarian instan pada `/doctors` (terhubung endpoint paginasi server `GET /api/doctors` untuk skalabilitas ribuan anggota).
  2. Buka profil 1 dokter (`INCOMPLETE`), klik **Unggah Berkas**:
     * Masukkan URL bukan Google Drive (`https://example.com/fake.pdf`) $\rightarrow$ **ditolak HTTP 422** oleh validasi domain `drive.google.com`/`docs.google.com`.
     * Masukkan URL resmi `https://drive.google.com/file/d/1DemoPogiCert/view` $\rightarrow$ berhasil masuk antrean verifikasi.
  3. Klik aksi **Verifikasi / Setujui Kredit** $\rightarrow$ tunjukkan pembaruan langsung progres ranah Pembelajaran/Pelayanan/Pengabdian dan pencatatan jejak audit di `/activity`.
* **Poin Bukti ke Penguji:** Kebijakan *Anti-Storage Bloat* (hanya URL resmi Drive) serta penguncian status `COMPLETE` yang menolak kelulusan jika salah satu dari 3 ranah masih di bawah minimal.

### Babak 4 — Alur Multi-SIP (5+2 Tahap) & Cetak Surat Rekomendasi PDF (2,5 Menit)
* **Rute:** `/sip` & `/doctor-detail` (`SUPER_ADMIN` / `ADMIN_CABANG`).
* **Langkah Aksi:**
  1. Pada `/sip`, tunjukkan **24 pengajuan aktif** pada 5 tahap resmi (`Pengajuan` $\rightarrow$ `Cek SKP & Berkas` $\rightarrow$ `Rekomendasi POGI` $\rightarrow$ `Proses Dinkes/PTSP` $\rightarrow$ `SIP Terbit`) plus 2 tahap revisi/batal.
  2. Tunjukkan bahwa 1 dokter dapat mengelola hingga **3 lokasi SIP praktik** (1 SIP Utama + 2 SIP Tambahan sesuai PP 28/2024) dan mutasi tempat menargetkan slot spesifik (`target_practice_sip_id`).
  3. Buka pratinjau **Surat Rekomendasi POGI PDF** pada pengajuan yang memenuhi syarat.

### Babak 5 — Portal Mandiri Dokter, Detektor Defisit, & Consent OTP 6-Digit (3 Menit)
* **Rute:** `/doctor/login` $\rightarrow$ `/portal/skp`, `/portal/deficits`, `/portal/documents`, `/portal/consent` (`dokter.verify@pogi.or.id`).
* **Langkah Aksi:**
  1. Login sebagai `DOKTER`, tunjukkan **Ringkasan Progres Tahunan**, daftar dokumen, dan **Detektor Kekurangan SKP** (`/portal/deficits`) yang memberi rekomendasi pemenuhan per ranah.
  2. Tunjukkan pemisahan akses: percobaan mengakses `/dashboard` oleh akun dokter langsung ditolak `403`.
  3. Buka `/portal/consent` (atau tautan undangan `/consent-akses/{token}`): jelaskan verifikasi OTP 6-digit sekali pakai (maks 5 kali percobaan), penandatanganan Signature Pad PNG digital di layar, dan penyimpanan terenkripsi kredensial akses.
