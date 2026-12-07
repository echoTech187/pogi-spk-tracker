# Dokumen 03 — Dasar Penetapan Target Regulasi SKP, Batas SIP, & Kapasitas Admin

**Sistem:** POGI SKP Tracker  
**Acuan Regulasi Utama:** KMK No. HK.01.07/MENKES/1111/2026 & PP No. 28 Tahun 2024  

---

## 1. Penetapan Target Kecukupan SKP (Regulasi Eksternal Kemenkes RI)

Seluruh parameter target dan plafon kredit di dalam database tabel `skp_regulation_settings` mengacu langsung pada **Keputusan Menteri Kesehatan RI No. HK.01.07/MENKES/1111/2026** tentang *Pedoman Pengelolaan Pemenuhan Kecukupan Satuan Kredit Profesi Bagi Tenaga Medis dan Tenaga Kesehatan* (Tabel 1: Kategori Profesi **Dokter dan Dokter Spesialis**):

| Parameter Regulasi | Nilai Baku di Sistem | Dasar Hukum & Rasional Penetapan |
| :--- | :---: | :--- |
| **Target Total SKP per Siklus** | **160,00 SKP** | Standar kecukupan resmi Dokter Spesialis untuk perpanjangan SIP setiap 1 periode siklus |
| **Durasi Siklus Berlaku** | **5 Tahun** (`cycle_years = 5`) | Masa berlaku Surat Izin Praktik (SIP) sesuai UU Kesehatan No. 17/2023 & KMK 1111/2026 |
| **Proporsi Ranah Pelayanan** | **Min 60% (96 SKP) — Maks 80% (128 SKP)** | Memastikan kompetensi klinis pelayanan pasien menjadi kontributor utama tanpa menihilkan pembelajaran |
| **Proporsi Ranah Pembelajaran** | **Min 20% (32 SKP) — Maks 40% (64 SKP)** | Memastikan dokter Sp.OG mengikuti pembaruan ilmu kedokteran (seminar/kongres/pelatihan PIT POGI) |
| **Proporsi Ranah Pengabdian** | **Min 2% (3,2 SKP) — Maks 10% (16 SKP)** | Memastikan keterlibatan dokter dalam pengabdian masyarakat, KIA, dan penanggulangan stunting/AKI |
| **Komposisi Bebas / Fleksibel** | **0% (Tidak Ada)** | Tabel 1 KMK 1111/2026 tidak mengizinkan ranah bebas di luar ketiga ranah utama |

*Fleksibilitas Konfigurasi:* Nilai-nilai tersebut disimpan sebagai data dinamis di `skp_regulation_settings` dan dapat disesuaikan oleh `SUPER_ADMIN` melalui halaman `/manage` tab **Pengaturan Regulasi SKP** apabila Kemenkes menerbitkan pembaruan KMK di masa mendatang.

---

## 2. Dasar Penetapan Batas Tempat Praktik SIP (PP No. 28 Tahun 2024)

* **Batas Maksimal Praktik:** **3 SIP Aktif per Dokter** (1 SIP Utama + maksimal 2 SIP Tambahan di `doctor_additional_institutions`).
* **Dasar Penetapan:** Pasal-pasal izin praktik tenaga medis dalam **Peraturan Pemerintah No. 28 Tahun 2024** tentang Peraturan Pelaksanaan Undang-Undang Nomor 17 Tahun 2023 tentang Kesehatan.
* **Penegakan Sistem:** Pada `DoctorController::upsertPracticeSip()` dan `DoctorPortalController::storeSipApplication()`, pengajuan permohonan `BARU` otomatis ditolak dengan status HTTP `422` apabila jumlah SIP aktif dokter sudah mencapai **3 lokasi praktik**.

---

## 3. Dasar Penetapan Target Operasional Internal PP POGI (Admin PIC)

| Indikator Target | Nilai Target | Rasional Operasional di Lingkungan POGI |
| :--- | :---: | :--- |
| **Target SLA Verifikasi Admin (`turnaround_time`)** | **< 24 Jam** | Dokter anggota membutuhkan kepastian cepat saat mengunggah sertifikat menjelang batas kadaluarsa SIP atau cutoff bulanan. |
| **Target Kapasitas Ideal PIC (`ADMIN_POGI`)** | **35 – 40 Dokter / Admin** | Simulasi beban verifikasi berkas: rata-rata 4–6 transaksi SKP per dokter per kuartal ($\approx 160\text{–}240$ verifikasi/kuartal/admin) dapat diselesaikan di bawah SLA 24 jam jika rasio binaan berada di rentang 35–40 dokter. |
| **Ambang Batas Overload** | **$\ge 42$ Dokter / Admin** | Beban di atas 42 dokter memicu risiko keterlambatan verifikasi (`> 24 jam`) pada minggu terakhir sebelum *monthly cutoff*. Sistem memicu alert `Overload` di `/admin-performance`. |
| **Target Akurasi / Penolakan** | **Penolakan < 2%** | Menjaga kualitas verifikasi dokumen bukti Google Drive sebelum pengesahan akhir agar meminimalisasi revisi dari Dinas Kesehatan/PTSP maupun Plataran Sehat. |
| **Batas Pemrosesan Antrean WA (`anti-ban`)** | **Maks 15 Pesan / Menit** + **Jitter 1.500–3.000 ms** | Menghindari pemblokiran nomor resmi sekretariat POGI oleh sistem anti-spam WhatsApp saat pengiriman massal H-7 / H-2. |
