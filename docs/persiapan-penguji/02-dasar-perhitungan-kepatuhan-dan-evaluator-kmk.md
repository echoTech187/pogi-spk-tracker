# Dokumen 02 — Dasar Perhitungan Kepatuhan Nasional & Evaluator Regulasi KMK 1111/2026

**Sistem:** POGI SKP Tracker  
**Komponen Kode Acuan:** `SkpRegulationSetting.php`, `SkpEvaluator.php`, `EloquentDashboardRepository.php`  

---

## 1. Perhitungan Metrik Kepatuhan Nasional & Progres Siklus

### A. Tingkat Kepatuhan Nasional (`Compliance Rate = 21,0%`)

$$\text{Compliance Rate} = \frac{\text{Jumlah Dokter Status } \texttt{COMPLETE}}{\text{Total Dokter Aktif (deleted\_at IS NULL)}} \times 100\%$$

Substitusi data aktual basis data verifikasi (`pogi_skp_tracker_test`):
$$\text{Compliance Rate} = \frac{42}{200} \times 100\% = \mathbf{21{,}0\%}$$

### B. Rata-Rata Progres Pemenuhan SKP 5 Tahun (`Average Progress = 41,52%`)

$$\text{Average Progress} = \frac{1}{N} \sum_{i=1}^{N} \min\left(100\%,\ \frac{\text{SKP Terverifikasi Efektif}_i}{\text{Target Total Siklus}_i} \times 100\%\right)$$

Pada tabel `doctor_skp_periods` ($N = 200$ periode aktif dengan target baku $160{,}00\text{ SKP}$):
* Rata-rata capaian kredit terverifikasi: **66,43 SKP** per dokter.
* Persentase rata-rata nasional:
  $$\frac{66{,}43}{160{,}00} \times 100\% = \mathbf{41{,}52\%}$$

---

## 2. Rumus Evaluasi Kecukupan Kredit & Plafon Proporsi KMK No. HK.01.07/MENKES/1111/2026

Implementasi tunggal berada pada `App\Models\SkpRegulationSetting::effectiveTotalCredits()` dan `App\Domain\Services\SkpEvaluator::isCompositionComplete()`.

### A. Pembatasan Kredit Efektif per Ranah (`effectiveTotalCredits`)

Agar penumpukan SKP pada satu ranah tidak menutupi kekurangan pada ranah lain, setiap ranah dibatasi hingga plafon maksimal tabel KMK 1111/2026:

$$\text{Pelayanan}_{\text{diakui}} = \min(\text{Pelayanan}_{\text{DONE}},\ 128{,}0)$$
$$\text{Pembelajaran}_{\text{diakui}} = \min(\text{Pembelajaran}_{\text{DONE}},\ 64{,}0)$$
$$\text{Pengabdian}_{\text{diakui}} = \min(\text{Pengabdian}_{\text{DONE}},\ 16{,}0)$$

$$\text{SKP}_{\text{efektif}} = \text{Pelayanan}_{\text{diakui}} + \text{Pembelajaran}_{\text{diakui}} + \text{Pengabdian}_{\text{diakui}}$$

### B. Empat Syarat Mutlak Status `COMPLETE` (`isCompositionComplete`)

Dokter hanya berubah menjadi **`COMPLETE` (layak diterbitkan Rekomendasi SIP)** apabila **seluruh 4 kondisi bernilai benar serentak**:
1. Tidak ada kredit pending/menunggu verifikasi ($\text{Pending SKP} \le 0{,}001$);
2. $\text{Pelayanan}_{\text{DONE}} \ge 96{,}0\text{ SKP}$ (minimal 60% dari 160);
3. $\text{Pembelajaran}_{\text{DONE}} \ge 32{,}0\text{ SKP}$ (minimal 20% dari 160);
4. $\text{Pengabdian}_{\text{DONE}} \ge 3{,}2\text{ SKP}$ (minimal 2% dari 160);
5. $\text{SKP}_{\text{efektif}} \ge 160{,}0\text{ SKP}$.

---

## 3. Contoh Simulasi Perhitungan (Kasus Lulus vs Kasus Terplafon)

| Kasus Dokter | Pelayanan | Pembelajaran | Pengabdian | Jumlah Mentah | Kredit Efektif (Terplafon KMK) | Status Akhir & Alasan |
| :--- | :---: | :---: | :---: | :---: | :---: | :--- |
| **Dokter A** | 112 | 40 | 8 | 160 | $112 + 40 + 8 = \mathbf{160}$ | **`COMPLETE`** (Memenuhi minimal 96 / 32 / 3,2 dan efektif 160) |
| **Dokter B** | 150 | 10 | 0 | **160** | $128 + 10 + 0 = \mathbf{138}$ | **`INCOMPLETE`** (Pelayanan dipotong di plafon 128; Pemb < 32 & Peng < 3,2; kurang **22 SKP** efektif) |
| **Dokter C** | 100 | 58 | 2 | **160** | $100 + 58 + 2 = \mathbf{160}$ | **`INCOMPLETE`** (Pengabdian $2 < 3{,}2$ batas minimal wajib 2%) |
| **Dokter D** | 100 | 56 | 4 + *10 pending* | 160 *(+10)* | $160$ *(ada pending)* | **`INCOMPLETE`** (Masih memiliki entri menunggu verifikasi) |

---

## 4. Rumus Pace Target Tahunan (`SkpEvaluator::calculateAnnualPace`)

Untuk memantau kepatuhan sebelum akhir siklus 5 tahun (Tahun ke-1 s.d. ke-5):

$$\text{Tahun Berjalan} = \min\left(\text{cycle\_years},\ \max\left(1,\ \left\lfloor \frac{\text{Bulan Berjalan sejak } \texttt{start\_date}}{12} \right\rfloor + 1\right)\right)$$
$$\text{Rasio Tahunan} = \min\left(1{,}0,\ \max\left(\frac{1}{\text{cycle\_years}},\ \frac{\text{Tahun Berjalan}}{\text{cycle\_years}}\right)\right)$$
$$\text{Target Tahunan} = \text{Target Total} \times \text{Rasio Tahunan}$$
$$\text{Kekurangan Tahunan} = \max\big(0,\ \text{Target Tahunan} - \text{SKP}_{\text{efektif}}\big)$$

| Tahun Siklus | Rasio | Target Total Kumulatif | Target Minimal Pelayanan | Target Minimal Pembelajaran | Target Minimal Pengabdian |
| :---: | :---: | :---: | :---: | :---: | :---: |
| **Tahun ke-1** | 20% | 32,0 SKP | 19,2 SKP | 6,4 SKP | 0,6 SKP |
| **Tahun ke-2** | 40% | 64,0 SKP | 38,4 SKP | 12,8 SKP | 1,3 SKP |
| **Tahun ke-3** | 60% | 96,0 SKP | 57,6 SKP | 19,2 SKP | 1,9 SKP |
| **Tahun ke-4** | 80% | 128,0 SKP | 76,8 SKP | 25,6 SKP | 2,6 SKP |
| **Tahun ke-5** | 100% | 160,0 SKP | 96,0 SKP | 32,0 SKP | 3,2 SKP |
