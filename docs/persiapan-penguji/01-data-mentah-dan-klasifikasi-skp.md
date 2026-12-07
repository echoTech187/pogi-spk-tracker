# Dokumen 01 — Data Mentah & Klasifikasi Operasional POGI SKP Tracker

**Sistem:** POGI SKP Tracker (Konsol Nasional Pemenuhan SKP & Rekomendasi SIP PP POGI)  
**Sumber Data:** Basis Data Verifikasi Terstruktur (`pogi_skp_tracker_test`)  
**Tanggal Ekspor:** 7 Desember 2026  

---

## 1. Berkas Data Mentah Terlampir (Format CSV Siap Buka di Excel)

Seluruh data mentah telah diekspor langsung dari basis data MySQL aplikasi dan tersimpan pada folder lampiran berikut:

1. **Data Mentah 200 Dokter Sp.OG & Periode SKP:** `lampiran/data-mentah-200-dokter.csv` (200 baris)
2. **Data Mentah 679 Entri Kegiatan SKP:** `lampiran/data-mentah-679-skp-entries.csv` (679 baris)
3. **Data Mentah 24 Permohonan SIP Praktik:** `lampiran/data-mentah-24-sip.csv` (24 baris)
4. **Rekap Agregasi 38 Cabang POGI / Provinsi:** `lampiran/data-mentah-38-cabang.csv` (38 baris)

---

## 2. Rekapitulasi Klasifikasi Data Mentah

### A. Klasifikasi Status Kepatuhan 200 Dokter Sp.OG (`doctors`)

| Klasifikasi Status | Jumlah Dokter | Persentase | Kriteria Penetapan Sistem |
| :--- | :---: | :---: | :--- |
| **`COMPLETE` (Tuntas)** | 42 | 21,0% | Total SKP efektif $\ge 160$, ketiga ranah memenuhi batas minimal, 0 berkas pending |
| **`INCOMPLETE` (Belum Tuntas)** | 158 | 79,0% | Belum mencapai 160 SKP efektif atau salah satu ranah masih di bawah batas minimal |
| **Total Populasi Aktif** | **200** | **100,0%** | `deleted_at IS NULL` lintas **38 Cabang POGI / 38 Provinsi** & **91 RS Jejaring** |

### B. Klasifikasi 679 Entri Kegiatan SKP (`skp_entries`) Berdasarkan Ranah & Status

| Ranah KMK 1111/2026 | Status `DONE` (Terverifikasi) | Kredit `DONE` (SKP) | Status `NOT_SUBMITTED` (Draf) | Kredit `NOT_SUBMITTED` (SKP) | Total Entri |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **Pelayanan** | 200 | 6.638,00 | 0 | 0,00 | 200 |
| **Pembelajaran** | 209 | 4.121,50 | 70 | 128,00 | 279 |
| **Pengabdian Masyarakat** | 200 | 2.539,00 | 0 | 0,00 | 200 |
| **Total Keseluruhan** | **609** | **13.298,50** | **70** | **128,00** | **679** |

*Catatan: Pada tabel `doctor_skp_periods` ($n = 200$ periode aktif), rata-rata capaian total per dokter sebesar **66,43 SKP** (**41,52%** dari target siklus 160 SKP).*

### C. Klasifikasi 200 Bukti Dokumen Digital (`doctor_documents`)

| Kebijakan Penyimpanan | Jumlah Berkas | Status Verifikasi |
| :--- | :---: | :--- |
| Tautan URL Google Drive (`storage_bucket = 'google-drive'`, `file_size_bytes = NULL`) | 200 | 200 berstatus `is_verified = 1` (bebas *storage bloat* biner di server Vercel) |

### D. Klasifikasi 24 Permohonan Pengurusan SIP (`sip_applications`)

| Tahapan (`stage`) | Jumlah Tiket | Persentase | Keterangan Operasional |
| :--- | :---: | :---: | :--- |
| 1. `PENGAJUAN` | 6 | 25,0% | Permohonan awal baru/perpanjangan/mutasi dari cabang atau portal dokter |
| 2. `CEK_SKP_BERKAS` | 6 | 25,0% | Pemeriksaan kelengkapan 160 SKP, STR aktif, dan bukti Google Drive |
| 3. `REKOMENDASI_POGI` | 4 | 16,7% | Proses penerbitan Surat Rekomendasi resmi PP/Cabang POGI |
| 4. `PROSES_DINKES_PTSP` | 4 | 16,7% | Berkas aktif diproses Dinas Kesehatan / Mal Pelayanan Publik |
| 5. `SIP_TERBIT` | 4 | 16,7% | Nomor SIP baru telah terbit dan tersinkron ke profil anggota |
| **Total Pengajuan SIP** | **24** | **100,0%** | Mencakup jenis pengajuan `BARU`, `PERPANJANGAN`, dan `MUTASI_TEMPAT` |

### E. Top 10 Cabang POGI Berdasarkan Jumlah Dokter & Kepatuhan (Data Riil DB)

| Kode | Nama Cabang POGI | Total Dokter | `COMPLETE` | `INCOMPLETE` | Rata-Rata SKP |
| :--- | :--- | :---: | :---: | :---: | :---: |
| `POGI-31` | POGI Cabang DKI Jakarta | 22 | 7 | 15 | 78,32 |
| `POGI-73` | POGI Cabang Sulawesi Selatan | 12 | 4 | 8 | 68,33 |
| `POGI-33` | POGI Cabang Jawa Tengah | 11 | 4 | 7 | 76,55 |
| `POGI-12` | POGI Cabang Sumatera Utara | 10 | 3 | 7 | 72,20 |
| `POGI-51` | POGI Cabang Bali | 10 | 1 | 9 | 50,10 |
| `POGI-35` | POGI Cabang Jawa Timur | 8 | 2 | 6 | 67,63 |
| `POGI-36` | POGI Cabang Banten | 8 | 1 | 7 | 81,50 |
| `POGI-32` | POGI Cabang Jawa Barat | 8 | 0 | 8 | 60,75 |
| `POGI-15` | POGI Cabang Jambi | 7 | 3 | 4 | 75,57 |
| `POGI-34` | POGI Cabang DI Yogyakarta | 7 | 2 | 5 | 72,29 |

*(Daftar lengkap seluruh 38 cabang tersedia pada `lampiran/data-mentah-38-cabang.csv`.)*

---

## 3. Query Audit SQL Ulang untuk Verifikasi Penguji

Penguji dapat memverifikasi ulang seluruh angka di atas secara langsung pada koneksi basis data MySQL `pogi_skp_tracker_test`:

```sql
-- 1. Klasifikasi Dokter COMPLETE vs INCOMPLETE
SELECT
  COUNT(*) AS total_dokter,
  SUM(CASE WHEN status = 'COMPLETE' THEN 1 ELSE 0 END) AS complete_cnt,
  SUM(CASE WHEN status != 'COMPLETE' THEN 1 ELSE 0 END) AS incomplete_cnt
FROM doctors
WHERE deleted_at IS NULL;

-- 2. Klasifikasi 679 Entri SKP per Ranah & Status
SELECT domain, status, COUNT(*) AS jumlah_entri, ROUND(SUM(credit_amount), 2) AS total_skp
FROM skp_entries
GROUP BY domain, status
ORDER BY domain, status;

-- 3. Klasifikasi 24 Permohonan SIP
SELECT stage, COUNT(*) AS jumlah_tiket
FROM sip_applications
GROUP BY stage;
```
