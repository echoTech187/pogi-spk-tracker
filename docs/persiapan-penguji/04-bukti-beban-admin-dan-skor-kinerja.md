# Dokumen 04 — Bukti Pembagian Beban Admin POGI & Perhitungan Skor Evaluasi Kinerja

**Sistem:** POGI SKP Tracker (`/admin-performance`)  
**Sumber Kode:** `App\Http\Controllers\AdminPerformanceController.php`  
**Sumber Data:** Basis Data Verifikasi (`pogi_skp_tracker_test`, 5 Personil `ADMIN_POGI`, 200 Dokter)  

---

## 1. Data Asli Pembagian Beban Binaan per Personil `ADMIN_POGI`

Berdasarkan query langsung terhadap tabel `users` (`role = 'ADMIN_POGI'`) dan `doctors` (`assigned_pic_id`):

| No | Nama Personil `ADMIN_POGI` | Jumlah Dokter Binaan | Dokter Tuntas (`COMPLETE`) | Tingkat Kepatuhan Binaan | Rasio vs Kapasitas Ideal (40 Dokter) | Status Beban Kerja Sistem |
| :-: | :--- | :---: | :---: | :---: | :---: | :--- |
| 1 | **Vivi** | 43 | 6 | $\frac{6}{43} = 13{,}95\%$ | $108\%$ | **Overload** ($\ge 42$) |
| 2 | **Anna (Admin POGI)** | 38 | 11 | $\frac{11}{38} = 28{,}95\%$ | $95\%$ | **Ideal** ($35\text{–}40$) |
| 3 | **Dewi Lestari** | 38 | 9 | $\frac{9}{38} = 23{,}68\%$ | $95\%$ | **Ideal** ($35\text{–}40$) |
| 4 | **Lily** | 0 | 0 | $0{,}0\%$ | $0\%$ | **Kapasitas Longgar** |
| 5 | **Fikri Ramadhan** | 0 | 0 | $0{,}0\%$ | $0\%$ | **Kapasitas Longgar** |

*(Catatan: Sebanyak 81 dokter sisanya berada pada penugasan cabang atau belum ditetapkan PIC spesifiknya dan dapat didistribusikan menggunakan fitur **Auto-Balance / Batch Assign PIC** pada `/admin-performance` atau `/doctors`.)*

---

## 2. Rumus Evaluasi Skor Kinerja Admin POGI

Sesuai implementasi aktual pada `AdminPerformanceController.php:147-161`:

$$\text{Skor Kinerja Total} = \text{round}\big((\text{Skor SLA} \times 0{,}35) + (\text{Akurasi} \times 0{,}30) + (\text{Skor Volume} \times 0{,}20) + (\text{Kepatuhan Binaan} \times 0{,}15)\big)$$

### Rincian Formula Tiap Bobot:
1. **Kecepatan SLA (Bobot 35%)**:
   $$\text{Avg Turnaround Hours} = \frac{\text{AVG}(\texttt{turnaround\_time\_seconds})}{3600}$$
   $$\text{Skor SLA} = \max\left(0,\ \min\left(100,\ \left(1 - \frac{\text{Avg Turnaround Hours}}{24}\right) \times 100\right)\right)$$
   *(Jika belum ada log verifikasi pada `verifier_performance_logs`, `Skor SLA = 0` — tanpa angka simulasi palsu).*

2. **Akurasi Lolos Verifikasi (Bobot 30%)**:
   $$\text{Akurasi} = \frac{\text{Entri } \texttt{DONE} \text{ oleh Admin}}{\text{Entri } \texttt{DONE} + \text{Entri } \texttt{REJECTED} \text{ oleh Admin}} \times 100\%$$

3. **Volume Dokter Binaan vs Kapasitas 40 (Bobot 20%)**:
   $$\text{Skor Volume} = \min\left(100,\ \frac{\text{Total Dokter Binaan}}{40} \times 100\right)$$

4. **Kepatuhan Dokter Binaan (Bobot 15%)**:
   $$\text{Kepatuhan Binaan} = \frac{\text{Dokter Binaan } \texttt{COMPLETE}}{\text{Total Dokter Binaan}} \times 100\%$$

### Klasifikasi Tier Kinerja:
* **Kinerja Unggul (`Top Performer`)**: Skor Total $\ge 85$
* **Kinerja Baik (`Good Performer`)**: Skor Total $75 \text{ s.d. } 84$
* **Perlu Pendampingan (`Needs Attention`)**: Skor Total $< 75$

---

## 3. Contoh Simulasi Perhitungan Nyata untuk Verifikasi Penguji

* **Skenario Kasus Admin `Anna` (38 dokter binaan, 11 `COMPLETE`) dengan catatan verifikasi SLA rata-rata `6 jam` dan `98` dari `100` berkas disetujui (`98%`)**:
  * $\text{Skor SLA} = \left(1 - \frac{6}{24}\right) \times 100 = 75{,}0$
  * $\text{Akurasi} = \frac{98}{100} \times 100 = 98{,}0$
  * $\text{Skor Volume} = \frac{38}{40} \times 100 = 95{,}0$
  * $\text{Kepatuhan Binaan} = \frac{11}{38} \times 100 = 28{,}95\%$
  * $\text{Skor Total} = (75{,}0 \times 0{,}35) + (98{,}0 \times 0{,}30) + (95{,}0 \times 0{,}20) + (28{,}95 \times 0{,}15)$
  * $\text{Skor Total} = 26{,}25 + 29{,}40 + 19{,}00 + 4{,}34 = \mathbf{78{,}99 \approx 79}$ (**Kinerja Baik**).

---

## 4. Mekanisme Penyeimbangan Beban (`Rebalance`)

Pada modal **Redistribusi Beban Kerja** & **Auto-Balance** (`/admin-performance`), `SUPER_ADMIN` / `ADMIN_PUSAT` dapat:
1. Mengalihkan sebagian dokter dari **Vivi (43 dokter — Overload)** ke **Lily (0 dokter)** dan **Fikri Ramadhan (0 dokter)** secara satuan maupun massal (`POST /doctors/batch-assign-pic`).
2. Setiap pengalihan tercatat otomatis pada `audit_logs` (`action = 'BATCH_ASSIGN_PIC'`) beserta `old_values` dan `new_values`.
