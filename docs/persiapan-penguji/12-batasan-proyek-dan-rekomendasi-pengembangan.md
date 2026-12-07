# Dokumen 12 — Batasan Proyek Saat Ini & Rekomendasi Pengembangan Lanjutan

**Sistem:** POGI SKP Tracker  
**Tujuan:** Memberikan gambaran objektif dan jujur kepada penguji mengenai batas cakupan versi berjalan saat ini serta peta jalan penyempurnaan di tahap berikutnya.

---

## 1. Batasan Proyek Saat Ini (Current Scope Boundaries)

| No | Batasan Sistem Saat Ini | Penjelasan Teknis & Dampak di Lapangan | Mitigasi Operasional Saat Ini |
| :-: | :--- | :--- | :--- |
| 1 | **Pengiriman WhatsApp Massal Otomatis Bergantung pada Gateway Pihak Ketiga (`WHATSAPP_GATEWAY_URL`)** | Aplikasi sudah memiliki antrean `wa_message_queue` dan rate-limiter `15 pesan/menit`, namun pengiriman *background* penuh memerlukan API Gateway WA resmi yang berlangganan eksternal. | Jika gateway belum terpasang, antrean berstatus `PENDING_MANUAL_WA` dan operator langsung membuka tautan `wa.me` siap kirim dari modal Dashboard. |
| 2 | **Pengiriman Email Notifikasi Membutuhkan SMTP / Layanan Transaksional Aktif** | Mailable antrean (`SkpFollowUpReminderMail implements ShouldQueue`) sudah terpasang, tetapi pada environment tanpa kredensial SMTP produksi (`MAIL_MAILER=log`), email tidak keluar ke internet. | Aplikasi melaporkan status secara transparan (`email_configured: false` / `SKIPPED_UNCONFIGURED`) dan mengarahkan operator memakai tautan WhatsApp. |
| 3 | **Integrasi Portal SATUSEHAT SDMK / Plataran Sehat Bersifat Asistif (Semi-Otomatis)** | Kementerian Kesehatan RI belum menyediakan API publik terbuka dua arah bagi organisasi profesi untuk menarik atau memvalidasi nilai SKP secara langsung dari server ke server. | Penyelarasan data dilakukan oleh Admin PIC secara terverifikasi berbekal Surat Persetujuan Consent OTP resmi dari dokter. |
| 4 | **Penyimpanan Bukti Fisik Bersifat Tautan URL Google Drive (`Anti-Storage Bloat`)** | Sistem tidak menyimpan file PDF biner pada server aplikasi Vercel demi efisiensi biaya dan batas ukuran lambda. Ketersediaan file bergantung pada izin akses tautan di Google Drive dokter. | Validasi ketat memblokir URL di luar HTTPS `drive.google.com`/`docs.google.com` dan PIC memverifikasi keterbukaan file sebelum menyetujui kredit (`DONE`). |
| 5 | **Profil Regulasi SKP Aktif Masih Tunggal (`Sp.OG 160 SKP / 5 Tahun`)** | Tabel `skp_regulation_settings` saat ini menyimpan 1 baris aturan baku untuk Dokter Spesialis Obgyn (Tabel 1 KMK 1111/2026) dan belum memisahkan aturan khusus bila kelak diberlakukan target berbeda bagi Subspesialis atau PPDS. | Parameter target & persentase sudah dinamis melalui `/manage` sehingga perubahan angka KMK Sp.OG tidak membutuhkan perubahan kode. |
| 6 | **Kompilasi CSS Tailwind Menggunakan Play CDN** | Layout masih memanfaatkan CDN Tailwind (`cdn.tailwindcss.com`) agar seluruh kelas dinamis JS terkompilasi tanpa build pipeline tambahan saat export statis. | Halaman login dilengkapi fallback CSS lokal (`login-fallback.css`) dan bundle CSS lokal (`style.css`). |

---

## 2. Rekomendasi Pengembangan Lanjutan (Roadmap Fase Berikutnya)

1. **Integrasi WhatsApp Business API Resmi & Transactional Email (SMTP/Resend `@pogi.or.id`)**
   * Menghubungkan gateway WhatsApp resmi POGI lengkap dengan *webhook delivery status* (`DELIVERED`, `READ`, `FAILED`) dan mengonfigurasi driver email transaksional ber-SPF/DKIM pada environment Vercel produksi.
2. **Dukungan Multi-Tier Regulasi (`SPESIALIS`, `SUBSPESIALIS`, `PPDS`)**
   * Menambahkan kolom `tier_code` pada `skp_regulation_settings` dan `regulation_tier_code` pada tabel `doctors` agar evaluasi kredit otomatis menyesuaikan kategori anggota.
3. **Pengecekan Aksesibilitas Tautan Google Drive Secara Berkala**
   * Menambahkan tugas latar belakang ringan untuk mengecek status HTTP publik tautan Google Drive agar admin mendapat peringatan dini apabila tautan berubah menjadi *private* / 404.
4. **Kompilasi CSS Statis Penuh via Vite (`@tailwindcss/vite`)**
   * Memindahkan `cdn.tailwindcss.com` ke build CSS terkompilasi statis saat deployment CI guna memangkas waktu muat awal pada perangkat seluler di fasilitas kesehatan dengan jaringan terbatas.
5. **Konektor API Resmi SATUSEHAT SDMK (Saat Tersedia dari Kemenkes)**
   * Menambahkan modul adaptor sinkronisasi otomatis pada layer Infrastructure (`app/Infrastructure/`) begitu API integrasi resmi mitra profesi dibuka oleh Kementerian Kesehatan RI.
