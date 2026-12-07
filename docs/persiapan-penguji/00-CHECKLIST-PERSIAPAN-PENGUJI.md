# Checklist Persiapan Menghadapi Penguji — POGI SKP Tracker

Dokumen ini memetakan **12 item Checklist Persiapan Menghadapi Penguji** dari sistem acuan ke paket dokumen nyata milik **POGI SKP Tracker**. Seluruh angka berasal dari basis data verifikasi (`pogi_skp_tracker_test`) dan logika kode per **7 Desember 2026**.

---

## Status Keseluruhan Berkas Fisik

* **11 dari 12 item** sudah lengkap dan siap cetak/uji.
* **1 item (No. 9 — Koordinasi, Sosialisasi, & Uji Coba)** bukti uji teknis otomatis (`verify.php --ci`: 113 test, 27 view, 26 rute) sudah terlampir, tinggal **melengkapi tanda tangan & foto/notulensi kegiatan lapangan** pada Bagian B dokumen 09.

---

## Daftar 12 Dokumen Resmi & Lampiran Data Mentah

| No | Item Checklist (Setara Konteks POGI SKP Tracker) | Berkas Dokumen Nyata | Status Fisik |
| :-: | :--- | :--- | :---: |
| **1** | Data mentah **200 dokter**, **679 entri SKP**, **200 berkas**, **24 SIP**, serta klasifikasi **42 `COMPLETE` / 158 `INCOMPLETE`** | [`01-data-mentah-dan-klasifikasi-skp.md`](01-data-mentah-dan-klasifikasi-skp.md) + 4 CSV: [`data-mentah-200-dokter.csv`](lampiran/data-mentah-200-dokter.csv), [`data-mentah-679-skp-entries.csv`](lampiran/data-mentah-679-skp-entries.csv), [`data-mentah-24-sip.csv`](lampiran/data-mentah-24-sip.csv), [`data-mentah-38-cabang.csv`](lampiran/data-mentah-38-cabang.csv) | **Siap (Lengkap)** |
| **2** | Dasar perhitungan tingkat kepatuhan (**21,0%**), rata-rata progres (**41,52%** / **66,43 SKP**), plafon 3 ranah, & pace tahunan | [`02-dasar-perhitungan-kepatuhan-dan-evaluator-kmk.md`](02-dasar-perhitungan-kepatuhan-dan-evaluator-kmk.md) | **Siap (Lengkap)** |
| **3** | Dasar penetapan target (**160 SKP / 5 tahun KMK 1111/2026**, **maks 3 SIP PP 28/2024**, **SLA < 24 jam**, **35–40 dokter/admin**) | [`03-dasar-penetapan-target-regulasi-skp-sip-sla.md`](03-dasar-penetapan-target-regulasi-skp-sip-sla.md) | **Siap (Lengkap)** |
| **4** | Bukti pembagian beban **5 personil `ADMIN_POGI`** (Vivi 43, Anna 38, Dewi 38, Lily 0, Fikri 0) & rumus skor evaluasi kinerja (`35%/30%/20%/15%`) | [`04-bukti-beban-admin-dan-skor-kinerja.md`](04-bukti-beban-admin-dan-skor-kinerja.md) | **Siap (Lengkap)** |
| **5** | Bukti penggunaan otomasi WhatsApp (`wa_message_queue`, jitter 1.500–3.000 ms), tautan `wa.me`, & Email antrean (`SkpFollowUpReminderMail`) oleh **15 akun operator** | [`05-bukti-pemanfaatan-bot-wa-dan-email-operator.md`](05-bukti-pemanfaatan-bot-wa-dan-email-operator.md) | **Siap (Lengkap)** |
| **6** | Bukti perhitungan SLA waktu verifikasi (`turnaround_time_seconds` aktual **180 detik / 3 menit**) & snapshot cutoff bulanan (**Okt–Des 2026**) | [`06-bukti-perhitungan-sla-verifikasi-dan-cutoff-bulanan.md`](06-bukti-perhitungan-sla-verifikasi-dan-cutoff-bulanan.md) | **Siap (Lengkap)** |
| **7** | Skenario demonstrasi langsung aplikasi **POGI SKP Tracker** (5 babak lengkap beserta akun uji) | [`07-naskah-demonstrasi-langsung-aplikasi-pogi.md`](07-naskah-demonstrasi-langsung-aplikasi-pogi.md) | **Siap (Lengkap)** |
| **8** | SOP tujuh tahapan operasional **POGI SKP Tracker** (`SOP-POGI-SKP-001`) | [`08-sop-tujuh-tahapan-operasional-pogi.md`](08-sop-tujuh-tahapan-operasional-pogi.md) | **Siap (Lengkap)** |
| **9** | Bukti uji teknis (`verify.php --ci`: **113 test**, **27 view**, **26 rute**) + Berita Acara UAT & Daftar Hadir Koordinasi | [`09-bukti-koordinasi-sosialisasi-dan-uji-coba.md`](09-bukti-koordinasi-sosialisasi-dan-uji-coba.md) | **Perlu TTD & Foto Lapangan** |
| **10** | Rencana keberlanjutan, arsitektur Vercel Serverless + Cron, & Matriks Penanggung Jawab (RACI 5 peran) | [`10-rencana-keberlanjutan-dan-penanggung-jawab.md`](10-rencana-keberlanjutan-dan-penanggung-jawab.md) | **Siap (Lengkap)** |
| **11** | Penjelasan keamanan aplikasi, isolasi RBAC multi-tenant, Consent OTP, validasi Drive, & kepatuhan **UU PDP** | [`11-penjelasan-keamanan-dan-perlindungan-data-dokter.md`](11-penjelasan-keamanan-dan-perlindungan-data-dokter.md) | **Siap (Lengkap)** |
| **12** | Batasan proyek saat ini (transparan) & rekomendasi pengembangan lanjutan | [`12-batasan-proyek-dan-rekomendasi-pengembangan.md`](12-batasan-proyek-dan-rekomendasi-pengembangan.md) | **Siap (Lengkap)** |
