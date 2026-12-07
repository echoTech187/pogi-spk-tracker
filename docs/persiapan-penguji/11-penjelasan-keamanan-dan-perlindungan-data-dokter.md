# Dokumen 11 — Penjelasan Keamanan Aplikasi & Pengelolaan Data Dokter (UU PDP)

**Sistem:** POGI SKP Tracker  
**Acuan Regulasi & Standar:** UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP) & OWASP Web Security Best Practices  

---

## 1. Perlindungan Data Pribadi & Kredensial Sensitif Anggota

| Aset Data Sensitif | Mekanisme Pengamanan di Kode | Tujuan Perlindungan |
| :--- | :--- | :--- |
| **NIK Dokter (`doctors.nik_encrypted`)** | Disimpan terenkripsi + lookup deterministik menggunakan **`nik_hash`** (HMAC/SHA-256) | Memenuhi asas minimalisasi paparan data UU PDP; pencarian NIK cepat tanpa membuka teks mentah |
| **Kata Sandi Portal Login (`users.password`)** | Hashing satu arah via **`Hash::make()`** (Bcrypt/Argon) | Kata sandi login dokter tidak pernah dapat dibaca oleh admin maupun super admin |
| **Kredensial Titipan Plataran Sehat** | Enkripsi simetris via Laravel **`Crypt::encryptString()`** memakai kunci server `APP_KEY`; dipisahkan dari password login Portal (`Prioritas 1`) | Admin pendamping hanya dapat mengakses layanan atas persetujuan aktif dokter; mencabut consent tidak mengganggu akun login dokter |
| **Tanda Tangan Digital Consent (`signature_data_url`)** | Validasi ketat regex header **`data:image/png;base64,...`**, dekode biner, serta batas ukuran **100 byte – 512 KB** (`DoctorPortalController::persistSignedConsent`) | Mencegah unggahan payload berbahaya/XSS/file kebesaran pada signature pad |

---

## 2. Keamanan Alur Persetujuan Elektronik (`Consent OTP`)

* **Token Undangan Sekali Pakai**: Token pada `/consent-akses/{token}` memiliki masa kedaluwarsa **7 hari**, ter-hash di tabel `doctor_kemenkes_consent_invites`.
* **Verifikasi OTP 6-Digit Terikat Sesi Perangkat**:
  * OTP berlaku **24 jam** dengan batas keras maksimal **5 percobaan salah** (otomatis terkunci bila terlampaui).
  * Endpoint verifikasi, tanda tangan, dan kredensial dilindungi pembatasan frekuensi request **`throttle:15,1`** (maksimal 15 permintaan per menit per IP) untuk mencegah *brute-force*.

---

## 3. Kontrol Akses Berlapis (`RBAC Dinamis` + `AccessScopeService`)

1. **Autentikasi Wajib & Status Aktif (`auth`, `active`)**: Setiap rute konsol maupun portal memverifikasi sesi terenkripsi (`SESSION_ENCRYPT=true`) serta status akun `is_active = true`.
2. **Otorisasi Granular Berbasis Matriks (`RequirePermission`, `58` izin × `5+` peran)**:
   * Setiap aksi API maupun tombol UI memiliki kunci izin (`perm:btn.*` / `menu.*`), sehingga peran non-berwenang menerima **`HTTP 403`**.
3. **Isolasi Multi-Tenant Fail-Closed (`App\Domain\Services\AccessScopeService`)**:
   * Menentukan cakupan `scope_type` peran:
     * **`NATIONAL`** (`SUPER_ADMIN`, `ADMIN_PUSAT`): seluruh dokter & cabang.
     * **`BRANCH`** (`ADMIN_CABANG`): dibatasi keras pada `branch_id` pengguna.
     * **`PIC`** (`ADMIN_POGI`): dibatasi keras pada `assigned_pic_id` pengguna.
     * **`SELF`** (`DOKTER` serta default *fail-closed* peran kustom tak dikenal): hanya data dirinya sendiri.
   * Penegakan berlaku serentak pada halaman daftar (`/doctors`, `/api/doctors`), detail profil, upload/verifikasi dokumen, pengurusan SIP, notifikasi lonceng header, peluncuran Kemenkes, hingga laporan snapshot historis (`/reports`).

---

## 4. Pengamanan Dokumen, Endpoint Cron, & Jejak Audit

1. **Validasi Ketat URL Google Drive (`DoctorController::googleDriveUrlRules`)**:
   * Sistem menolak protokol non-HTTPS, menolak domain pihak ketiga sembarangan (mis. tautan phishing eksternal), dan hanya menerima **`https://drive.google.com/...`** atau **`https://docs.google.com/...`** dengan path berkas yang valid.
   * Kebijakan **URL-Only** menjamin server bebas dari unggahan executable/malware biner sekaligus menjaga stabilitas penyimpanan.
2. **Pengamanan Endpoint Otomasi Cron (`/api/cron/*`)**:
   * Seluruh rute cron dilindungi validasi `hash_equals()` terhadap **`CRON_SECRET`** (`Authorization: Bearer` atau header `X-Cron-Secret`); bila secret kosong atau tidak cocok, endpoint gagal secara tertutup (`HTTP 401`).
3. **Proteksi Input, XSS, & CSRF**:
   * Seluruh endpoint mutasi web menggunakan token **CSRF** (`bootstrap/app.php` & `navigation.js`); rendering teks dinamis JS menggunakan `window.pogiEscapeHtml()` untuk mencegah *Cross-Site Scripting* (XSS).
4. **Jejak Audit Kronologis (`audit_logs`)**:
   * Mencatat aktor (`user_id`), nama aksi (`action`), entitas target, `old_values`, `new_values`, alamat IP, User-Agent, dan checksum SHA-256 tautan dokumen untuk keperluan audit forensik maupun akuntabilitas organisasi.
