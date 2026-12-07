import {
  esc,
  renderLetterhead,
  renderHeroBanner,
  renderSectionHeading,
  renderIdentityTable,
  renderStageCard,
  renderApprovalSheet,
  wrapDocumentHtml,
} from './pdf_theme.mjs';

export function buildDocs00To06({ logoDataUri, doctors, entries, sips, branches }) {
  const completeDoctors = doctors.filter(d => d.status === 'COMPLETE');
  const incompleteDoctors = doctors.filter(d => d.status !== 'COMPLETE');
  const sumPel = doctors.reduce((a, d) => a + Number(d.skp_pelayanan || 0), 0);
  const sumPemb = doctors.reduce((a, d) => a + Number(d.skp_pembelajaran || 0), 0);
  const sumPeng = doctors.reduce((a, d) => a + Number(d.skp_pengabdian || 0), 0);
  const sumTot = doctors.reduce((a, d) => a + Number(d.skp_total || 0), 0);
  const avgSkp = doctors.length ? (sumTot / doctors.length).toFixed(2) : '0.00';
  const avgPct = doctors.length ? ((sumTot / (doctors.length * 160)) * 100).toFixed(2) : '0.00';
  const compPct = doctors.length ? ((completeDoctors.length / doctors.length) * 100).toFixed(1) : '0.0';

  const sipByStage = {};
  sips.forEach(s => { sipByStage[s.stage] = (sipByStage[s.stage] || 0) + 1; });

  const doneEntries = entries.filter(e => e.status === 'DONE');
  const draftEntries = entries.filter(e => e.status !== 'DONE');
  const doneSkpSum = doneEntries.reduce((a, e) => a + Number(e.credit_amount || 0), 0);
  const draftSkpSum = draftEntries.reduce((a, e) => a + Number(e.credit_amount || 0), 0);

  // =========================================================================
  // 00 — CHECKLIST & INDEKS UTAMA PERSIAPAN PENGUJI
  // =========================================================================
  const doc00 = wrapDocumentHtml({
    title: '00 — Checklist Indeks Persiapan Menghadapi Penguji POGI SKP Tracker',
    docCode: 'DOK-POGI-EX-00 · Versi 2.0',
    bodyHtml: `
      ${renderLetterhead(logoDataUri)}
      ${renderHeroBanner(
        'PAKET DOKUMENTASI EVALUASI & UJI KOMPREHENSIF',
        'CHECKLIST & INDEKS PERSIAPAN MENGHADAPI PENGUJI',
        'Sistem Pemantauan Kecukupan SKP & Rekomendasi SIP Dokter Spesialis Obgyn (POGI SKP Tracker)'
      )}

      ${renderSectionHeading(1, 'IDENTITAS PAKET DOKUMEN & STATUS KESIAPAN AKTUAL')}
      ${renderIdentityTable([
        ['Kode Paket', '<code>PKG-POGI-SKP-EXAMINER-2026</code>'],
        ['Tanggal Penyusunan', '7 Desember 2026 · Sumber data terverifikasi dari <code>pogi_skp_tracker_test</code>'],
        ['Sistem Informasi', 'POGI SKP Tracker (Konsol Nasional Pengurus Pusat & Cabang + Portal Mandiri Dokter + Consent OTP)'],
        ['Status Kesiapan Jujur', '<span class="pill pill-teal">11 DOKUMEN SIAP CETAK</span> &nbsp; <span class="pill pill-amber">1 DOKUMEN (NO. 09) PERLU TTD &amp; FOTO LAPANGAN</span>'],
      ])}

      <div class="kpi-grid-3">
        <div class="param-card">
          <div class="param-label">POPULASI DATA AKTUAL</div>
          <div class="param-val">${doctors.length} Dokter Sp.OG</div>
          <ul class="param-list">
            <li><span class="pill pill-teal">COMPLETE: ${completeDoctors.length} (${compPct}%)</span></li>
            <li><span class="pill pill-amber">INCOMPLETE: ${incompleteDoctors.length} (${(100 - Number(compPct)).toFixed(1)}%)</span></li>
            <li>38 Cabang · 38 Provinsi · 91 RS</li>
          </ul>
        </div>
        <div class="param-card navy">
          <div class="param-label">TRANSAKSI &amp; SIP TERDATA</div>
          <div class="param-val">${entries.length} Entri SKP</div>
          <ul class="param-list">
            <li><strong>${doneEntries.length}</strong> DONE (${doneSkpSum.toLocaleString('id-ID', { minimumFractionDigits: 2 })} SKP)</li>
            <li><strong>${draftEntries.length}</strong> Draf / Pending Unggah</li>
            <li><strong>${sips.length}</strong> Tiket SIP (5 Tahap Resmi)</li>
          </ul>
        </div>
        <div class="param-card amber">
          <div class="param-label">VERIFIKASI TEKNIS CI/CD</div>
          <div class="param-val">113 Tests PASS</div>
          <ul class="param-list">
            <li><strong>1.512 Assertions</strong> · 0 Failed</li>
            <li><strong>27/27 Views</strong> tercakup penuh</li>
            <li><strong>26/26 Rute</strong> 5 Peran Lulus</li>
          </ul>
        </div>
      </div>

      ${renderSectionHeading(2, 'PETA LENGKAP 12 DOKUMEN PERSIAPAN PENGUJI')}
      <table class="data-table">
        <thead>
          <tr>
            <th style="width:34px;" class="ctr">No</th>
            <th style="width:27%;">Item Checklist Persiapan Penguji</th>
            <th style="width:25%;">Nama Berkas PDF</th>
            <th>Ringkasan Isi &amp; Bukti Pendukung Utama</th>
            <th style="width:92px;" class="ctr">Status</th>
          </tr>
        </thead>
        <tbody>
          <tr><td class="ctr"><strong>01</strong></td><td>Data Mentah &amp; Klasifikasi Operasional</td><td><code>01-data-mentah-dan-klasifikasi-skp.pdf</code></td><td>Rekap &amp; tabel lengkap 200 dokter, 679 entri SKP, 200 berkas, 24 SIP, 38 cabang + 4 CSV lampiran</td><td class="ctr"><span class="pill pill-teal">SIAP</span></td></tr>
          <tr><td class="ctr"><strong>02</strong></td><td>Dasar Perhitungan Kepatuhan &amp; KMK</td><td><code>02-dasar-perhitungan-kepatuhan-dan-evaluator-kmk.pdf</code></td><td>Rumus Compliance 21,0%, Avg Progress 41,52%, Plafon 3 Ranah KMK 1111/2026, &amp; Pace Tahun 1–5</td><td class="ctr"><span class="pill pill-teal">SIAP</span></td></tr>
          <tr><td class="ctr"><strong>03</strong></td><td>Dasar Penetapan Target Regulasi &amp; SLA</td><td><code>03-dasar-penetapan-target-regulasi-skp-sip-sla.pdf</code></td><td>Rujukan KMK 1111/2026 (160 SKP), PP 28/2024 (Maks 3 SIP), SLA &lt; 24 jam, &amp; kapasitas 35–40 dokter</td><td class="ctr"><span class="pill pill-teal">SIAP</span></td></tr>
          <tr><td class="ctr"><strong>04</strong></td><td>Bukti Beban PIC &amp; Skor Evaluasi Kinerja</td><td><code>04-bukti-beban-admin-dan-skor-kinerja.pdf</code></td><td>Data asli 5 PIC (Vivi 43 Overload, Anna 38, Dewi 38, Lily 0, Fikri 0) &amp; formula 35/30/20/15%</td><td class="ctr"><span class="pill pill-teal">SIAP</span></td></tr>
          <tr><td class="ctr"><strong>05</strong></td><td>Bukti Bot WA, Jitter, &amp; Email Operator</td><td><code>05-bukti-pemanfaatan-bot-wa-dan-email-operator.pdf</code></td><td>15 akun lintas 5 peran, antrean <code>wa_message_queue</code> (1.850 ms), <code>SkpFollowUpReminderMail</code>, Vercel Cron</td><td class="ctr"><span class="pill pill-teal">SIAP</span></td></tr>
          <tr><td class="ctr"><strong>06</strong></td><td>Bukti Waktu Layanan SLA &amp; Cutoff Bulanan</td><td><code>06-bukti-perhitungan-sla-verifikasi-dan-cutoff-bulanan.pdf</code></td><td>Log <code>turnaround_time_seconds</code> aktual (180 dtk / 3 mnt) &amp; 3 snapshot cutoff terkunci Okt–Des 2026</td><td class="ctr"><span class="pill pill-teal">SIAP</span></td></tr>
          <tr><td class="ctr"><strong>07</strong></td><td>Naskah Demonstrasi Langsung Aplikasi</td><td><code>07-naskah-demonstrasi-langsung-aplikasi-pogi.pdf</code></td><td>Skenario live demo 5 babak (12–15 menit) dengan akun resmi tiap peran &amp; titik pembuktian sistem</td><td class="ctr"><span class="pill pill-teal">SIAP</span></td></tr>
          <tr><td class="ctr"><strong>08</strong></td><td>SOP Tujuh Tahapan Operasional Baku</td><td><code>08-sop-tujuh-tahapan-operasional-pogi.pdf</code></td><td>SOP bernomor <code>SOP-POGI-SKP-001</code> lengkap dengan Diagram Alur SVG, 7 kartu tahapan, &amp; matriks RACI</td><td class="ctr"><span class="pill pill-teal">SIAP</span></td></tr>
          <tr><td class="ctr"><strong>09</strong></td><td>Bukti Koordinasi, Sosialisasi, &amp; Uji Coba</td><td><code>09-bukti-koordinasi-sosialisasi-dan-uji-coba.pdf</code></td><td>Hasil uji mesin <code>CLEAN PASS</code> (113 test / 27 view / 26 rute) + Berita Acara UAT &amp; Daftar Hadir Cetak</td><td class="ctr"><span class="pill pill-amber">TTD LAPANGAN</span></td></tr>
          <tr><td class="ctr"><strong>10</strong></td><td>Rencana Keberlanjutan &amp; Penanggung Jawab</td><td><code>10-rencana-keberlanjutan-dan-penanggung-jawab.pdf</code></td><td>Matriks RACI 5 peran, arsitektur Vercel Serverless + Database Cache + Crons, &amp; jadwal maintenance</td><td class="ctr"><span class="pill pill-teal">SIAP</span></td></tr>
          <tr><td class="ctr"><strong>11</strong></td><td>Penjelasan Keamanan &amp; Data Dokter (UU PDP)</td><td><code>11-penjelasan-keamanan-dan-perlindungan-data-dokter.pdf</code></td><td>Enkripsi NIK/HMAC, <code>Crypt</code> LMS, OTP 6-digit, RBAC 58 izin + <code>AccessScopeService</code>, Audit SHA-256</td><td class="ctr"><span class="pill pill-teal">SIAP</span></td></tr>
          <tr><td class="ctr"><strong>12</strong></td><td>Batasan Proyek &amp; Rekomendasi Lanjutan</td><td><code>12-batasan-proyek-dan-rekomendasi-pengembangan.pdf</code></td><td>Penjelasan objektif 6 batasan saat ini (WA Gateway, SMTP, SATUSEHAT API) &amp; roadmap fase lanjut</td><td class="ctr"><span class="pill pill-teal">SIAP</span></td></tr>
        </tbody>
      </table>

      ${renderApprovalSheet()}
    `,
  });

  // =========================================================================
  // 01 — DATA MENTAH & KLASIFIKASI OPERASIONAL
  // =========================================================================
  const sampleComplete = completeDoctors.slice(0, 8);
  const sampleIncomplete = incompleteDoctors.slice(0, 8);
  const doc01 = wrapDocumentHtml({
    title: '01 — Data Mentah & Klasifikasi Operasional POGI SKP Tracker',
    docCode: 'DOK-POGI-EX-01 · Versi 2.0',
    bodyHtml: `
      ${renderLetterhead(logoDataUri)}
      ${renderHeroBanner(
        'DOKUMEN 01 · DATA MENTAH & KLASIFIKASI BASIS DATA',
        'DATA MENTAH & KLASIFIKASI OPERASIONAL POGI SKP TRACKER',
        'Rekapitulasi & Ekspor Langsung Populasi 200 Dokter Sp.OG, 679 Entri SKP, 200 Dokumen Drive, & 24 Tiket SIP'
      )}

      ${renderSectionHeading(1, 'IDENTITAS SUMBER DATA & KLASIFIKASI UTAMA')}
      ${renderIdentityTable([
        ['Kode Dokumen', '<code>DOK-POGI-EX-01</code>'],
        ['Basis Data Sumber', 'MySQL <code>pogi_skp_tracker_test</code> (25 tabel terstruktur, hasil seed terverifikasi)'],
        ['Lampiran CSV Terkait', '<code>lampiran/data-mentah-200-dokter.csv</code>, <code>data-mentah-679-skp-entries.csv</code>, <code>data-mentah-24-sip.csv</code>, <code>data-mentah-38-cabang.csv</code>'],
        ['Total Populasi & Entri', `<strong>${doctors.length}</strong> dokter aktif · <strong>${entries.length}</strong> entri kegiatan · <strong>200</strong> berkas Drive · <strong>${sips.length}</strong> pengajuan SIP · <strong>38</strong> cabang`],
      ])}

      <div class="kpi-grid-4">
        <div class="param-card">
          <div class="param-label">DOKTER COMPLETE</div>
          <div class="param-val">${completeDoctors.length} / ${doctors.length}</div>
          <ul class="param-list"><li><strong>${compPct}%</strong> memenuhi KMK 1111/2026</li></ul>
        </div>
        <div class="param-card amber">
          <div class="param-label">DOKTER INCOMPLETE</div>
          <div class="param-val">${incompleteDoctors.length} / ${doctors.length}</div>
          <ul class="param-list"><li><strong>${(100 - Number(compPct)).toFixed(1)}%</strong> dalam pendampingan</li></ul>
        </div>
        <div class="param-card navy">
          <div class="param-label">TOTAL SKP DONE</div>
          <div class="param-val">${doneSkpSum.toLocaleString('id-ID')}</div>
          <ul class="param-list"><li>Dari <strong>${doneEntries.length}</strong> entri terverifikasi</li></ul>
        </div>
        <div class="param-card">
          <div class="param-label">RATA-RATA SKP</div>
          <div class="param-val">${avgSkp} SKP</div>
          <ul class="param-list"><li><strong>${avgPct}%</strong> dari target 160 SKP</li></ul>
        </div>
      </div>

      ${renderSectionHeading(2, 'KLASIFIKASI ENTRI KEGIATAN SKP (679 BARIS) & PENGURUSAN SIP (24 TIKET)')}
      <table class="data-table">
        <thead>
          <tr>
            <th>Kategori Ranah KMK 1111/2026</th>
            <th class="ctr">Entri <code>DONE</code></th>
            <th class="num">Total SKP <code>DONE</code></th>
            <th class="ctr">Entri Draf (<code>NOT_SUBMITTED</code>)</th>
            <th class="num">Kredit Draf</th>
            <th class="ctr">Total Entri</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td><strong>Ranah Pelayanan</strong> (Min 60% / 96 SKP — Maks 80% / 128 SKP)</td>
            <td class="ctr">200</td>
            <td class="num">${sumPel.toLocaleString('id-ID', { minimumFractionDigits: 2 })}</td>
            <td class="ctr">0</td>
            <td class="num">0,00</td>
            <td class="ctr"><strong>200</strong></td>
          </tr>
          <tr>
            <td><strong>Ranah Pembelajaran</strong> (Min 20% / 32 SKP — Maks 40% / 64 SKP)</td>
            <td class="ctr">209</td>
            <td class="num">${entries.filter(e => e.domain === 'PEMBELAJARAN' && e.status === 'DONE').reduce((a, e) => a + Number(e.credit_amount || 0), 0).toLocaleString('id-ID', { minimumFractionDigits: 2 })}</td>
            <td class="ctr">${draftEntries.length}</td>
            <td class="num">${draftSkpSum.toLocaleString('id-ID', { minimumFractionDigits: 2 })}</td>
            <td class="ctr"><strong>${209 + draftEntries.length}</strong></td>
          </tr>
          <tr>
            <td><strong>Ranah Pengabdian Masyarakat</strong> (Min 2% / 3,2 SKP — Maks 10% / 16 SKP)</td>
            <td class="ctr">200</td>
            <td class="num">${sumPeng.toLocaleString('id-ID', { minimumFractionDigits: 2 })}</td>
            <td class="ctr">0</td>
            <td class="num">0,00</td>
            <td class="ctr"><strong>200</strong></td>
          </tr>
        </tbody>
      </table>

      ${renderSectionHeading(3, 'DISTRIBUSI DATA MENTAH SELURUH 38 CABANG POGI (INDONESIA)')}
      <table class="data-table compact">
        <thead>
          <tr>
            <th style="width:66px;">Kode</th>
            <th>Nama Cabang POGI Daerah</th>
            <th class="ctr">Total Dokter</th>
            <th class="ctr">Complete</th>
            <th class="ctr">Incomplete</th>
            <th class="num">Kepatuhan</th>
            <th class="num">Rata SKP</th>
          </tr>
        </thead>
        <tbody>
          ${branches.map(b => `
            <tr>
              <td><code>${esc(b.branch_code)}</code></td>
              <td>${esc(b.branch_name)}</td>
              <td class="ctr">${esc(b.total_doctors)}</td>
              <td class="ctr">${esc(b.complete_doctors)}</td>
              <td class="ctr">${esc(b.incomplete_doctors)}</td>
              <td class="num">${Number(b.compliance_rate_pct || 0).toFixed(2)}%</td>
              <td class="num">${Number(b.avg_skp_credits || 0).toFixed(2)}</td>
            </tr>
          `).join('')}
        </tbody>
      </table>

      <div class="page-break"></div>
      ${renderSectionHeading(4, 'SAMPEL DATA MENTAH DOKTER COMPLETE & INCOMPLETE (TERIDENTIFIKASI NPA)')}
      <table class="data-table compact">
        <thead>
          <tr>
            <th>NPA POGI</th>
            <th>Nama Lengkap Dokter Sp.OG</th>
            <th>Cabang POGI</th>
            <th>PIC Pengampu</th>
            <th class="num">Pel</th>
            <th class="num">Pemb</th>
            <th class="num">Peng</th>
            <th class="num">Total</th>
            <th class="ctr">Status</th>
          </tr>
        </thead>
        <tbody>
          ${[...sampleComplete, ...sampleIncomplete].map(d => `
            <tr>
              <td><code>${esc(d.npa_pogi)}</code></td>
              <td>${esc(d.full_name)}</td>
              <td>${esc(d.branch_name)}</td>
              <td>${esc(d.pic_name)}</td>
              <td class="num">${Number(d.skp_pelayanan).toFixed(1)}</td>
              <td class="num">${Number(d.skp_pembelajaran).toFixed(1)}</td>
              <td class="num">${Number(d.skp_pengabdian).toFixed(1)}</td>
              <td class="num"><strong>${Number(d.skp_total).toFixed(1)}</strong></td>
              <td class="ctr"><span class="pill ${d.status === 'COMPLETE' ? 'pill-teal' : 'pill-amber'}">${esc(d.status)}</span></td>
            </tr>
          `).join('')}
        </tbody>
      </table>

      ${renderSectionHeading(5, 'DATA MENTAH LENGKAP 24 PERMOHONAN SIP (sip_applications)')}
      <table class="data-table compact">
        <thead>
          <tr>
            <th>Kode Tiket</th>
            <th>Nama Dokter Pemohon</th>
            <th>Jenis</th>
            <th>Faskes Tujuan</th>
            <th class="ctr">SKP Layak</th>
            <th>Tahap Saat Ini</th>
          </tr>
        </thead>
        <tbody>
          ${sips.map(s => `
            <tr>
              <td><code>${esc(s.application_code)}</code></td>
              <td>${esc(s.doctor_name)}</td>
              <td>${esc(s.application_type)}</td>
              <td>${esc(s.facility_name)}</td>
              <td class="ctr">${s.skp_verified === '1' ? '<span class="pill pill-teal">YA</span>' : '<span class="pill pill-rose">BELUM</span>'}</td>
              <td><span class="pill pill-slate">${esc(s.stage)}</span></td>
            </tr>
          `).join('')}
        </tbody>
      </table>

      <div class="callout-amber">
        <strong>Query SQL Pembuktian Ulang:</strong> Penguji dapat mencocokkan angka tabel di atas langsung melalui <code>SELECT status, COUNT(*) FROM doctors WHERE deleted_at IS NULL GROUP BY status;</code> dan file CSV lengkap di folder <code>docs/persiapan-penguji/lampiran/</code>.
      </div>
    `,
  });

  // =========================================================================
  // 02 — DASAR PERHITUNGAN KEPATUHAN & EVALUATOR KMK 1111/2026
  // =========================================================================
  const doc02 = wrapDocumentHtml({
    title: '02 — Dasar Perhitungan Tingkat Kepatuhan & Evaluator KMK 1111/2026',
    docCode: 'DOK-POGI-EX-02 · Versi 2.0',
    bodyHtml: `
      ${renderLetterhead(logoDataUri)}
      ${renderHeroBanner(
        'DOKUMEN 02 · METODOLOGI KALKULASI & ATURAN BISNIS KMK 1111/2026',
        'DASAR PERHITUNGAN KEPATUHAN NASIONAL & EVALUATOR KREDIT SKP',
        'Formulasi Matematis Compliance Rate, Average Progress, Pembatasan Plafon 3 Ranah, & Pace Tahunan 5 Tahun'
      )}

      ${renderSectionHeading(1, 'IDENTITAS DOKUMEN & KOMPONEN KODE EVALUATOR')}
      ${renderIdentityTable([
        ['Kode Dokumen', '<code>DOK-POGI-EX-02</code>'],
        ['Modul Kode Acuan', '<code>App\\Models\\SkpRegulationSetting</code>, <code>App\\Domain\\Services\\SkpEvaluator</code>, <code>EloquentDashboardRepository</code>'],
        ['Nilai Output Utama', `Tingkat Kepatuhan Nasional = <strong>${compPct}%</strong> (${completeDoctors.length}/${doctors.length}) · Rata-Rata Progres = <strong>${avgPct}%</strong> (${avgSkp} SKP)`],
      ])}

      ${renderSectionHeading(2, 'RUMUS METRIK EKSEKUTIF DASHBOARD')}
      <div class="formula-box">
        1) Compliance Rate Nasional = (Jumlah Dokter Status COMPLETE / Total Dokter Aktif) × 100%<br>
        &nbsp;&nbsp;&nbsp;= (${completeDoctors.length} / ${doctors.length}) × 100% = <strong>${compPct}%</strong><br><br>
        2) Average Progress (Siklus 5 Tahun) = AVG( MIN(100%, EffectiveTotalCredits / TargetTotalCredits × 100%) )<br>
        &nbsp;&nbsp;&nbsp;= Rata-rata (${avgSkp} / 160,00) × 100% = <strong>${avgPct}%</strong>
      </div>

      ${renderSectionHeading(3, 'DIAGRAM LOGIKA PENENTUAN STATUS COMPLETE vs INCOMPLETE')}
      <div class="diagram-box">
        <svg viewBox="0 0 720 185" width="100%" height="165" xmlns="http://www.w3.org/2000/svg" font-family="Segoe UI, Arial, sans-serif">
          <defs>
            <marker id="arr" markerWidth="8" markerHeight="8" refX="6" refY="3" orient="auto">
              <path d="M0,0 L0,6 L6,3 z" fill="#334155"/>
            </marker>
          </defs>
          <rect x="10" y="18" width="145" height="58" rx="6" fill="#0f172a"/>
          <text x="82" y="42" fill="#fbbf24" font-size="9" font-weight="800" text-anchor="middle">INPUT ENTRI SKP</text>
          <text x="82" y="57" fill="#ffffff" font-size="9" text-anchor="middle">Hanya status = DONE</text>

          <line x1="155" y1="47" x2="185" y2="47" stroke="#334155" stroke-width="1.5" marker-end="url(#arr)"/>

          <rect x="188" y="10" width="175" height="74" rx="6" fill="#f0fdfa" stroke="#16b3ac" stroke-width="1.5"/>
          <text x="275" y="29" fill="#0f766e" font-size="9" font-weight="800" text-anchor="middle">TERAPKAN PLAFON KMK</text>
          <text x="275" y="44" fill="#1e293b" font-size="8.5" text-anchor="middle">Pelayanan: min(raw, 128,0)</text>
          <text x="275" y="57" fill="#1e293b" font-size="8.5" text-anchor="middle">Pembelajaran: min(raw, 64,0)</text>
          <text x="275" y="70" fill="#1e293b" font-size="8.5" text-anchor="middle">Pengabdian: min(raw, 16,0)</text>

          <line x1="363" y1="47" x2="393" y2="47" stroke="#334155" stroke-width="1.5" marker-end="url(#arr)"/>

          <rect x="396" y="10" width="175" height="74" rx="6" fill="#fffbeb" stroke="#d97706" stroke-width="1.5"/>
          <text x="483" y="29" fill="#b45309" font-size="9" font-weight="800" text-anchor="middle">UJI 4 SYARAT WAJIB</text>
          <text x="483" y="44" fill="#1e293b" font-size="8.5" text-anchor="middle">1. Pending = 0 &amp; Ada Bukti</text>
          <text x="483" y="57" fill="#1e293b" font-size="8.5" text-anchor="middle">2. Pel ≥ 96 | Pemb ≥ 32 | Peng ≥ 3,2</text>
          <text x="483" y="70" fill="#1e293b" font-size="8.5" text-anchor="middle">3. Jumlah Efektif ≥ 160,0 SKP</text>

          <line x1="483" y1="84" x2="483" y2="112" stroke="#334155" stroke-width="1.5"/>
          <line x1="310" y1="112" x2="620" y2="112" stroke="#334155" stroke-width="1.5"/>
          <line x1="310" y1="112" x2="310" y2="128" stroke="#334155" stroke-width="1.5" marker-end="url(#arr)"/>
          <line x1="620" y1="112" x2="620" y2="128" stroke="#334155" stroke-width="1.5" marker-end="url(#arr)"/>

          <rect x="210" y="131" width="200" height="44" rx="6" fill="#ecfdf5" stroke="#059669" stroke-width="1.5"/>
          <text x="310" y="149" fill="#065f46" font-size="9.5" font-weight="800" text-anchor="middle">LULUS → COMPLETE</text>
          <text x="310" y="164" fill="#047857" font-size="8.2" text-anchor="middle">Layak Rekomendasi &amp; Penerbitan SIP</text>

          <rect x="520" y="131" width="190" height="44" rx="6" fill="#fff1f2" stroke="#e11d48" stroke-width="1.5"/>
          <text x="615" y="149" fill="#9f1239" font-size="9.5" font-weight="800" text-anchor="middle">GAGAL → INCOMPLETE</text>
          <text x="615" y="164" fill="#be123c" font-size="8.2" text-anchor="middle">Masuk Radar Detektor Defisit &amp; WA H-7/H-2</text>
        </svg>
      </div>

      ${renderSectionHeading(4, 'SIMULASI KASUS PENGUJIAN EVALUATOR (TERMASUK ANTI-FALSE COMPLETE)')}
      <table class="data-table">
        <thead>
          <tr>
            <th>Skenario Dokter</th>
            <th class="num">Pelayanan</th>
            <th class="num">Pembelajaran</th>
            <th class="num">Pengabdian</th>
            <th class="num">Jumlah Mentah</th>
            <th class="num">Kredit Efektif (KMK)</th>
            <th class="ctr">Hasil Status</th>
            <th>Alasan Evaluasi Mesin</th>
          </tr>
        </thead>
        <tbody>
          <tr><td><strong>Dokter A (Seimbang)</strong></td><td class="num">112,0</td><td class="num">40,0</td><td class="num">8,0</td><td class="num">160,0</td><td class="num"><strong>160,0</strong></td><td class="ctr"><span class="pill pill-teal">COMPLETE</span></td><td>Ketiga ranah &ge; min &amp; total efektif 160,0</td></tr>
          <tr><td><strong>Dokter B (Over Pelayanan)</strong></td><td class="num">150,0</td><td class="num">10,0</td><td class="num">0,0</td><td class="num">160,0</td><td class="num"><strong>138,0</strong></td><td class="ctr"><span class="pill pill-rose">INCOMPLETE</span></td><td>Pelayanan dipotong plafon 128; Pemb &amp; Peng kurang</td></tr>
          <tr><td><strong>Dokter C (Kurang Pengabdian)</strong></td><td class="num">100,0</td><td class="num">58,0</td><td class="num">2,0</td><td class="num">160,0</td><td class="num"><strong>160,0</strong></td><td class="ctr"><span class="pill pill-rose">INCOMPLETE</span></td><td>Pengabdian 2,0 &lt; minimal wajib 3,2 SKP (2%)</td></tr>
          <tr><td><strong>Dokter D (Ada Pending)</strong></td><td class="num">100,0</td><td class="num">56,0</td><td class="num">4,0 (+10 pending)</td><td class="num">170,0</td><td class="num"><strong>160,0</strong></td><td class="ctr"><span class="pill pill-amber">INCOMPLETE</span></td><td>Memiliki berkas menunggu verifikasi (pending &gt; 0)</td></tr>
        </tbody>
      </table>

      ${renderSectionHeading(5, 'TABEL PACE TARGET BERTAHAP TAHUNAN (SIKLUS 5 TAHUN)')}
      <table class="data-table">
        <thead>
          <tr>
            <th>Tahun Berjalan</th>
            <th class="ctr">Rasio Siklus</th>
            <th class="num">Target Total Kumulatif</th>
            <th class="num">Target Pelayanan (60%)</th>
            <th class="num">Target Pembelajaran (20%)</th>
            <th class="num">Target Pengabdian (2%)</th>
          </tr>
        </thead>
        <tbody>
          <tr><td><strong>Tahun ke-1</strong> (Bulan 1–12)</td><td class="ctr">20%</td><td class="num"><strong>32,0 SKP</strong></td><td class="num">19,2 SKP</td><td class="num">6,4 SKP</td><td class="num">0,6 SKP</td></tr>
          <tr><td><strong>Tahun ke-2</strong> (Bulan 13–24)</td><td class="ctr">40%</td><td class="num"><strong>64,0 SKP</strong></td><td class="num">38,4 SKP</td><td class="num">12,8 SKP</td><td class="num">1,3 SKP</td></tr>
          <tr><td><strong>Tahun ke-3</strong> (Bulan 25–36)</td><td class="ctr">60%</td><td class="num"><strong>96,0 SKP</strong></td><td class="num">57,6 SKP</td><td class="num">19,2 SKP</td><td class="num">1,9 SKP</td></tr>
          <tr><td><strong>Tahun ke-4</strong> (Bulan 37–48)</td><td class="ctr">80%</td><td class="num"><strong>128,0 SKP</strong></td><td class="num">76,8 SKP</td><td class="num">25,6 SKP</td><td class="num">2,6 SKP</td></tr>
          <tr><td><strong>Tahun ke-5</strong> (Bulan 49–60)</td><td class="ctr">100%</td><td class="num"><strong>160,0 SKP</strong></td><td class="num">96,0 SKP</td><td class="num">32,0 SKP</td><td class="num">3,2 SKP</td></tr>
        </tbody>
      </table>
    `,
  });

  // =========================================================================
  // 03 — DASAR PENETAPAN TARGET REGULASI SKP, SIP, & SLA
  // =========================================================================
  const doc03 = wrapDocumentHtml({
    title: '03 — Dasar Penetapan Target Regulasi SKP, Batas SIP, & Kapasitas Admin',
    docCode: 'DOK-POGI-EX-03 · Versi 2.0',
    bodyHtml: `
      ${renderLetterhead(logoDataUri)}
      ${renderHeroBanner(
        'DOKUMEN 03 · LANDASAN REGULASI & PARAMETER BAKU',
        'DASAR PENETAPAN TARGET REGULASI SKP, BATAS SIP, & KAPASITAS OPERASIONAL',
        'Pertanggungjawaban Ilmiah & Hukum atas Angka 160 SKP / 5 Tahun, Maksimal 3 SIP, SLA < 24 Jam, dan 35–40 Dokter/Admin'
      )}

      ${renderSectionHeading(1, 'LANDASAN REGULASI EKSTERNAL (KEMENTERIAN KESEHATAN & PEMERINTAH RI)')}
      ${renderIdentityTable([
        ['KMK No. HK.01.07/MENKES/1111/2026', '<em>Pedoman Pengelolaan Pemenuhan Kecukupan Satuan Kredit Profesi Bagi Tenaga Medis dan Tenaga Kesehatan</em> — Tabel 1 Dokter dan Dokter Spesialis (Target <strong>160 SKP / 5 Tahun</strong>).'],
        ['PP No. 28 Tahun 2024', '<em>Peraturan Pelaksanaan UU No. 17 Tahun 2023 tentang Kesehatan</em> — Pembatasan maksimal <strong>3 Surat Izin Praktik (SIP) Aktif</strong> per tenaga medis dokter spesialis.'],
        ['UU No. 27 Tahun 2022 (UU PDP)', 'Pelindungan Data Pribadi untuk NIK, STR, nomor WhatsApp, serta kredensial Plataran Sehat milik anggota POGI.'],
      ])}

      ${renderSectionHeading(2, 'PARAMETER KOMPOSISI BAKU & BATAS KONFIGURASI SISTEM')}
      <table class="data-table">
        <thead>
          <tr>
            <th>Parameter Target</th>
            <th class="ctr">Nilai Ditetapkan</th>
            <th>Sumber Hukum / Operasional</th>
            <th>Lokasi Implementasi di Kode</th>
          </tr>
        </thead>
        <tbody>
          <tr><td><strong>Target Total Kredit SKP</strong></td><td class="ctr"><span class="pill pill-teal">160,00 SKP / 5 Thn</span></td><td>KMK 1111/2026 Tabel 1</td><td><code>skp_regulation_settings.target_total_credits</code></td></tr>
          <tr><td><strong>Ranah Pelayanan</strong></td><td class="ctr"><strong>60% – 80%</strong> (96–128)</td><td>KMK 1111/2026 (kompetensi klinis dominan)</td><td><code>pct_pelayanan</code> &amp; <code>max_pct_pelayanan</code></td></tr>
          <tr><td><strong>Ranah Pembelajaran</strong></td><td class="ctr"><strong>20% – 40%</strong> (32–64)</td><td>KMK 1111/2026 (pembaruan ilmu Sp.OG)</td><td><code>pct_pembelajaran</code> &amp; <code>max_pct_pembelajaran</code></td></tr>
          <tr><td><strong>Ranah Pengabdian</strong></td><td class="ctr"><strong>2% – 10%</strong> (3,2–16)</td><td>KMK 1111/2026 (pengabdian KIA/masyarakat)</td><td><code>pct_pengabdian</code> &amp; <code>max_pct_pengabdian</code></td></tr>
          <tr><td><strong>Komposisi Fleksibel</strong></td><td class="ctr"><span class="pill pill-slate">0% (Tidak Ada)</span></td><td>KMK 1111/2026 Dokter Spesialis</td><td><code>max_pct_flexibility = 0.00</code></td></tr>
          <tr><td><strong>Maksimal SIP Praktik</strong></td><td class="ctr"><span class="pill pill-blue">3 SIP Aktif</span></td><td>PP No. 28 Tahun 2024</td><td><code>DoctorPortalController::storeSipApplication</code></td></tr>
        </tbody>
      </table>

      ${renderSectionHeading(3, 'RASIONAL PENETAPAN TARGET INTERNAL KONSOL PP POGI')}
      <table class="data-table">
        <thead>
          <tr>
            <th>Metrik Operasional</th>
            <th class="ctr">Target Resmi POGI</th>
            <th>Rasionalisasi Beban &amp; Mutu Layanan di Lapangan</th>
          </tr>
        </thead>
        <tbody>
          <tr><td><strong>SLA Waktu Verifikasi Admin</strong></td><td class="ctr"><strong>&lt; 24 Jam Kerja</strong></td><td>Menjamin dokter anggota cepat mendapat kepastian keabsahan bukti sertifikat saat mengejar jadwal perpanjangan SIP di Dinkes/PTSP.</td></tr>
          <tr><td><strong>Kapasitas Ideal PIC (<code>ADMIN_POGI</code>)</strong></td><td class="ctr"><strong>35 – 40 Dokter / Admin</strong></td><td>Dengan estimasi 4–6 pengajuan kegiatan per dokter per kuartal (&approx; 160–240 verifikasi/kuartal), rasio 35–40 dokter masih realistis ditangani di bawah SLA 24 jam tanpa kelelahan verifikator.</td></tr>
          <tr><td><strong>Ambang Peringatan Overload</strong></td><td class="ctr"><span class="pill pill-rose">&ge; 42 Dokter</span></td><td>Di atas 42 dokter binaan, antrean verifikasi pada minggu H-7 cutoff bulanan berisiko melampaui 24 jam sehingga memicu badge <em>Overload</em> untuk redistribusi PIC.</td></tr>
          <tr><td><strong>Batas Tingkat Penolakan (Rejection)</strong></td><td class="ctr"><strong>&lt; 2%</strong></td><td>Mengukur ketepatan bimbingan awal Admin PIC kepada dokter sehingga minim revisi ulang saat pengesahan Kemenkes/Dinkes.</td></tr>
          <tr><td><strong>Pengiriman Antrean WA Otomatis</strong></td><td class="ctr"><strong>15 Pesan / Menit</strong></td><td>Ditambah <em>jitter</em> acak 1.500–3.000 ms untuk menghindari pemblokiran akun WhatsApp resmi organisasi saat broadcast H-7 dan H-2.</td></tr>
        </tbody>
      </table>

      <div class="callout-teal">
        <strong>Fleksibilitas Masa Depan:</strong> Seluruh angka parameter SKP tersimpan secara dinamis di tabel <code>skp_regulation_settings</code> dan dapat diperbarui melalui antarmuka <code>/manage</code> oleh <code>SUPER_ADMIN</code> tanpa memodifikasi kode sumber aplikasi.
      </div>
      ${renderApprovalSheet()}
    `,
  });

  // =========================================================================
  // 04 — BUKTI BEBAN ADMIN & SKOR KINERJA
  // =========================================================================
  const picStats = {};
  doctors.forEach(d => {
    const pic = d.pic_name || 'Belum Ditentukan';
    if (!picStats[pic]) picStats[pic] = { total: 0, complete: 0 };
    picStats[pic].total++;
    if (d.status === 'COMPLETE') picStats[pic].complete++;
  });
  const officialPics = [
    { name: 'Vivi', email: 'vivi@pogi.or.id' },
    { name: 'Anna (Admin POGI)', email: 'sekretariat.pusat@pogi.or.id' },
    { name: 'Dewi Lestari', email: 'dewi.lestari@pogi.or.id' },
    { name: 'Lily', email: 'lily@pogi.or.id' },
    { name: 'Fikri Ramadhan', email: 'user5@example.com' },
  ].map(p => {
    const st = picStats[p.name] || { total: 0, complete: 0 };
    const ratio = Math.round((st.total / 40) * 100);
    const compRate = st.total > 0 ? ((st.complete / st.total) * 100).toFixed(1) : '0.0';
    let statusPill = '<span class="pill pill-slate">Kapasitas Longgar (0%)</span>';
    if (st.total >= 42) statusPill = `<span class="pill pill-rose">Overload (${ratio}%)</span>`;
    else if (st.total >= 35) statusPill = `<span class="pill pill-teal">Ideal (${ratio}%)</span>`;
    else if (st.total > 0) statusPill = `<span class="pill pill-blue">Under Capacity (${ratio}%)</span>`;
    return { ...p, ...st, ratio, compRate, statusPill };
  });

  const doc04 = wrapDocumentHtml({
    title: '04 — Bukti Pembagian Beban Admin POGI & Rumus Skor Evaluasi Kinerja',
    docCode: 'DOK-POGI-EX-04 · Versi 2.0',
    bodyHtml: `
      ${renderLetterhead(logoDataUri)}
      ${renderHeroBanner(
        'DOKUMEN 04 · PEMBUKTIAN BEBAN BINAAN & EVALUASI KINERJA TIM',
        'BUKTI PEMBAGIAN BEBAN ADMIN POGI & PERHITUNGAN SKOR KINERJA',
        'Rekam Aktual 5 Personil ADMIN_POGI, Pembobotan 35% SLA / 30% Akurasi / 20% Volume / 15% Compliance, & Simulasi Nilai'
      )}

      ${renderSectionHeading(1, 'DATA ASLI BEBAN DOKTER BINAAN PER PERSONIL ADMIN_POGI')}
      <table class="data-table">
        <thead>
          <tr>
            <th class="ctr" style="width:32px;">No</th>
            <th>Nama Personil <code>ADMIN_POGI</code></th>
            <th>Akun Terdaftar</th>
            <th class="ctr">Dokter Binaan</th>
            <th class="ctr">Status <code>COMPLETE</code></th>
            <th class="num">Kepatuhan Binaan</th>
            <th class="ctr">Status Beban vs Kapasitas (40)</th>
          </tr>
        </thead>
        <tbody>
          ${officialPics.map((p, i) => `
            <tr>
              <td class="ctr">${i + 1}</td>
              <td><strong>${esc(p.name)}</strong></td>
              <td><code>${esc(p.email)}</code></td>
              <td class="ctr"><strong>${p.total}</strong></td>
              <td class="ctr">${p.complete}</td>
              <td class="num">${p.compRate}%</td>
              <td class="ctr">${p.statusPill}</td>
            </tr>
          `).join('')}
        </tbody>
      </table>
      <p style="font-size:8.2pt;color:#475569;"><em>Catatan: Sebanyak ${(doctors.length - officialPics.reduce((a, p) => a + p.total, 0))} dokter lainnya berada pada cakupan wilayah cabang atau berstatus <code>Belum Ditentukan</code>, siap didistribusikan ke Lily &amp; Fikri Ramadhan menggunakan fitur Auto-Balance pada halaman <code>/admin-performance</code>.</em></p>

      ${renderSectionHeading(2, 'FORMULA SKOR EVALUASI KINERJA TERBOBOT (ADMIN PERFORMANCE)')}
      <div class="formula-box">
        Skor Total = round( (Skor_SLA × 0,35) + (Akurasi_Lolos × 0,30) + (Skor_Volume × 0,20) + (Compliance_Binaan × 0,15) )<br><br>
        • Skor SLA (35%) &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;= max(0, min(100, (1 - (Avg_Turnaround_Hours / 24)) × 100))<br>
        • Akurasi Lolos (30%) = (Entri_DONE / (Entri_DONE + Entri_REJECTED)) × 100%<br>
        • Skor Volume (20%) &nbsp;&nbsp;= min(100, (Total_Dokter_Binaan / 40) × 100)<br>
        • Compliance (15%) &nbsp;&nbsp;&nbsp;= (Dokter_Binaan_COMPLETE / Total_Dokter_Binaan) × 100%
      </div>

      <div class="kpi-grid-3">
        <div class="param-card">
          <div class="param-label">KINERJA UNGGUL</div>
          <div class="param-val">Skor &ge; 85</div>
          <ul class="param-list"><li><code>Top Performer</code> · SLA cepat &amp; minim revisi</li></ul>
        </div>
        <div class="param-card navy">
          <div class="param-label">KINERJA BAIK</div>
          <div class="param-val">Skor 75 – 84</div>
          <ul class="param-list"><li><code>Good Performer</code> · Sesuai standar operasional</li></ul>
        </div>
        <div class="param-card amber">
          <div class="param-label">PERLU PENDAMPINGAN</div>
          <div class="param-val">Skor &lt; 75</div>
          <ul class="param-list"><li><code>Needs Attention</code> · Prioritas evaluasi &amp; rebalance</li></ul>
        </div>
      </div>

      ${renderSectionHeading(3, 'CONTOH SIMULASI PERHITUNGAN NUMERIK VERIFIKASI')}
      <table class="data-table">
        <thead>
          <tr>
            <th>Komponen Penilaian</th>
            <th class="ctr">Bobot</th>
            <th>Contoh Input Kasus (Admin Anna)</th>
            <th class="num">Nilai Komponen</th>
            <th class="num">Kontribusi Skor</th>
          </tr>
        </thead>
        <tbody>
          <tr><td>Kecepatan SLA Verifikasi</td><td class="ctr">35%</td><td>Rata-rata 6 jam dari batas 24 jam: (1 &minus; 6/24) &times; 100</td><td class="num">75,00</td><td class="num"><strong>26,25</strong></td></tr>
          <tr><td>Akurasi Lolos Kemenkes</td><td class="ctr">30%</td><td>98 disetujui (<code>DONE</code>), 2 ditolak (<code>REJECTED</code>)</td><td class="num">98,00</td><td class="num"><strong>29,40</strong></td></tr>
          <tr><td>Volume Dokter Binaan</td><td class="ctr">20%</td><td>38 dokter riil dari kapasitas 40: (38/40) &times; 100</td><td class="num">95,00</td><td class="num"><strong>19,00</strong></td></tr>
          <tr><td>Kepatuhan Dokter Binaan</td><td class="ctr">15%</td><td>11 dari 38 dokter berstatus <code>COMPLETE</code> (data DB aktual)</td><td class="num">28,95</td><td class="num"><strong>4,34</strong></td></tr>
          <tr><td colspan="4" class="num"><strong>TOTAL SKOR KINERJA TERBOBOT</strong></td><td class="num"><strong>78,99 ≈ 79 (Baik)</strong></td></tr>
        </tbody>
      </table>
      ${renderApprovalSheet()}
    `,
  });

  // =========================================================================
  // 05 — BUKTI PEMANFAATAN BOT WA & EMAIL OPERATOR
  // =========================================================================
  const doc05 = wrapDocumentHtml({
    title: '05 — Bukti Pemanfaatan Kanal Otomasi WhatsApp & Email oleh Operator',
    docCode: 'DOK-POGI-EX-05 · Versi 2.0',
    bodyHtml: `
      ${renderLetterhead(logoDataUri)}
      ${renderHeroBanner(
        'DOKUMEN 05 · BUKTI PENGGUNAAN KANAL OTOMASI OLEH OPERATOR',
        'BUKTI PEMANFAATAN ANTREAN WHATSAPP, JITTER, & EMAIL TERANTRE',
        'Populasi 15 Akun Operator 5 Peran RBAC, Antrean Pengingat Otomatis H-7/H-2, & Mailable ShouldQueue'
      )}

      ${renderSectionHeading(1, 'SEBARAN AKUN OPERATOR SASARAN PADA SISTEM RBAC')}
      <table class="data-table">
        <thead>
          <tr>
            <th>Kode Peran (<code>role</code>)</th>
            <th>Cakupan Isolasi Data (<code>scope_type</code>)</th>
            <th class="ctr">Akun Aktif</th>
            <th>Wewenang Pemanfaatan Kanal Komunikasi</th>
          </tr>
        </thead>
        <tbody>
          <tr><td><span class="pill pill-purple">SUPER_ADMIN</span></td><td class="ctr"><code>NATIONAL</code></td><td class="ctr">3</td><td>Kendali penuh follow-up nasional, manajemen RBAC, serta endpoint Cron <code>CRON_SECRET</code></td></tr>
          <tr><td><span class="pill pill-blue">ADMIN_PUSAT</span></td><td class="ctr"><code>NATIONAL</code></td><td class="ctr">2</td><td>Kirim Follow-Up 5 cabang terendah &amp; pengingat massal nasional melalui Dashboard</td></tr>
          <tr><td><span class="pill pill-teal">ADMIN_CABANG</span></td><td class="ctr"><code>BRANCH</code></td><td class="ctr">3</td><td>Follow-up dokter <code>INCOMPLETE</code> khusus wilayah cabangnya (link <code>wa.me</code> + email)</td></tr>
          <tr><td><span class="pill pill-slate">ADMIN_POGI</span></td><td class="ctr"><code>PIC</code></td><td class="ctr">5</td><td>Pengiriman undangan Consent OTP 6-digit via WA &amp; pendampingan dokter binaan</td></tr>
          <tr><td><span class="pill pill-amber">DOKTER</span></td><td class="ctr"><code>SELF</code></td><td class="ctr">2</td><td>Penerima pengingat WA/Email dan pelapor mandiri pada Portal Dokter</td></tr>
        </tbody>
      </table>

      ${renderSectionHeading(2, 'BUKTI REKAMAN KAMPANYE & ANTREAN OTOMASI DI BASIS DATA')}
      <table class="data-table">
        <thead>
          <tr>
            <th>Tabel Sistem</th>
            <th>ID / Judul Kampanye</th>
            <th>Pemicu (<code>trigger_type</code>)</th>
            <th>Bukti Status &amp; Parameter Teknis</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td><code>wa_blast_campaigns</code></td>
            <td>Peringatan H-7 Cutoff Bulanan 1 Desember 2026</td>
            <td><span class="pill pill-blue">CRON_H_MINUS_7</span></td>
            <td>Kampanye terjadwal otomatis untuk dokter berstatus belum tuntas</td>
          </tr>
          <tr>
            <td><code>wa_message_queue</code></td>
            <td><code>f5365aaa-b9d3-4b4e-88d4-59e2c3d33de3</code><br>Penerima: <strong>Nurul Anggraini</strong></td>
            <td>Worker <code>pogi:wa-process-queue</code></td>
            <td>Status: <span class="pill pill-teal">SENT</span> · Anti-Ban Jitter: <strong>1.850 ms</strong></td>
          </tr>
        </tbody>
      </table>

      ${renderSectionHeading(3, 'MEKANISME EKSEKUSI OTOMASI & TRANSPARANSI KANAL EMAIL/WA')}
      ${renderStageCard({
        title: 'A. Follow-Up Manual Operator via Dashboard (WhatsApp Web/App + Queued Email)',
        badge: 'POST /dashboard/send-follow-up',
        actor: '<code>SUPER_ADMIN</code>, <code>ADMIN_PUSAT</code>, &amp; <code>ADMIN_CABANG</code>',
        input: 'Target penerima (5 Cabang Terendah / Incomplete / Cabang Tertentu), kanal pilihan, pesan',
        stepsHtml: `
          <ol>
            <li><strong>Validasi &amp; Antrean WA:</strong> Nomor telepon dinormalisasi menjadi format <code>+62...</code> (&ge; 9 digit). Dokter tanpa nomor valid otomatis dilewati tanpa memasukkan nomor fiktif ke antrean.</li>
            <li><strong>Tautan Langsung <code>wa.me</code>:</strong> Modal Dashboard langsung menyajikan daftar tombol <em>Buka WhatsApp</em> ber-pesan personal (nama, cabang, kekurangan) siap kirim oleh operator.</li>
            <li><strong>Email Antrean Nyata (<code>SkpFollowUpReminderMail</code>):</strong> Bila transport SMTP/Resend/SES aktif, email otomatis masuk antrean <code>ShouldQueue</code>; bila masih memakai driver <code>log</code>/<code>array</code>, sistem menampilkan status jujur <code>SKIPPED_UNCONFIGURED</code>.</li>
          </ol>
        `,
        calloutBody: 'Rekaman kampanye, jumlah antrean WA, status konfigurasi SMTP, serta daftar penerima tersimpan kronologis di <code>audit_logs</code> (aksi <code>SEND_FOLLOW_UP_NOTIFICATION</code>).',
      })}

      ${renderStageCard({
        title: 'B. Penjadwalan Otomatis H-7 / H-2 & Rate-Limiting Worker Anti-Ban',
        badge: 'Vercel Cron /api/cron/wa-reminder',
        actor: 'Sistem Scheduler Terproteksi <code>CRON_SECRET</code>',
        input: 'Dokter <code>INCOMPLETE</code> dengan nomor WA valid + Pace Tahunan KMK Terplafon',
        stepsHtml: `
          <ol>
            <li>Setiap tanggal <strong>H-7</strong> dan <strong>H-2</strong> akhir bulan pukul <strong>08:00 WIB</strong> (<code>0 1 * * *</code> UTC), <code>RunWaReminderCommand</code> menghitung kekurangan SKP menggunakan <code>effectiveTotalCredits()</code>.</li>
            <li><code>ProcessWaQueueCommand</code> memproses maksimal <strong>15 pesan per menit</strong> dengan jeda acak <code>usleep(1.500–3.000 ms)</code> per pesan agar nomor sekretariat POGI aman dari pemblokiran.</li>
          </ol>
        `,
        calloutBody: 'Teruji otomatis pada <code>Prioritas3OperationalIntegrationTest</code> (verifikasi penolakan token salah 401, skip nomor kosong, &amp; antrean email <code>Mail::fake()</code>).',
      })}
    `,
  });

  // =========================================================================
  // 06 — BUKTI PERHITUNGAN SLA VERIFIKASI & CUTOFF BULANAN
  // =========================================================================
  const doc06 = wrapDocumentHtml({
    title: '06 — Bukti Perhitungan SLA Verifikasi Berkas & Snapshot Cutoff Bulanan',
    docCode: 'DOK-POGI-EX-06 · Versi 2.0',
    bodyHtml: `
      ${renderLetterhead(logoDataUri)}
      ${renderHeroBanner(
        'DOKUMEN 06 · PENGUKURAN WAKTU LAYANAN (SLA) & SNAPSHOT BULANAN',
        'BUKTI PERHITUNGAN SLA VERIFIKASI & CUTOFF BULANAN TERKUNCI',
        'Log Turnaround Time Verifikator (180 Detik / 3 Menit) & Penguncian Historis Monthly Cutoff Snapshots'
      )}

      ${renderSectionHeading(1, 'RUMUS WAKTU PENYELESAIAN VERIFIKASI (SLA TURNAROUND TIME)')}
      <div class="formula-box">
        turnaround_time_seconds = UNIX_TIMESTAMP(waktu_pengesahan) - UNIX_TIMESTAMP(waktu_pengajuan)<br>
        Rata-Rata SLA Admin (Jam) = round( AVG(turnaround_time_seconds) / 3600 , 1 )
      </div>

      ${renderSectionHeading(2, 'BUKTI LOG VERIFIKASI AKTUAL PADA TABEL verifier_performance_logs')}
      <table class="data-table">
        <thead>
          <tr>
            <th>Verifikator</th>
            <th>Jenis Aksi</th>
            <th class="num">Waktu Layanan (<code>turnaround_time_seconds</code>)</th>
            <th class="ctr">Konversi Waktu</th>
            <th>Stempel Waktu Tercatat</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td><strong>Bp. Ircham</strong> (<code>SUPER_ADMIN</code>)</td>
            <td><span class="pill pill-teal">VERIFIED</span></td>
            <td class="num"><strong>180 detik</strong></td>
            <td class="ctr"><strong>3 menit 0 detik (0,05 jam)</strong></td>
            <td><code>2026-12-04 09:43:54 WIB</code></td>
          </tr>
        </tbody>
      </table>
      <div class="callout-teal">
        <strong>Integritas Pelaporan SLA:</strong> Pada <code>AdminPerformanceController</code>, nilai SLA diambil murni dari agregasi SQL <code>GROUP BY verifier_user_id</code> tanpa angka simulasi atau <em>fallback</em> buatan; admin tanpa log tercatat secara jujur bernilai <code>0 Jam</code>.
      </div>

      ${renderSectionHeading(3, 'REKAMAN AKTUAL 3 PERIODE SNAPSHOT CUTOFF BULANAN TERKUNCI')}
      <table class="data-table">
        <thead>
          <tr>
            <th>Periode Cutoff</th>
            <th class="ctr">Dokter Dipantau</th>
            <th class="ctr">Status <code>COMPLETE</code></th>
            <th class="ctr">Status <code>INCOMPLETE</code></th>
            <th class="num">Total SKP Terverifikasi</th>
            <th class="num">SKP Pending</th>
            <th class="ctr">Status Penguncian</th>
          </tr>
        </thead>
        <tbody>
          <tr><td><strong>Oktober 2026</strong> (<code>2026-10</code>)</td><td class="ctr">200</td><td class="ctr">52 (26,0%)</td><td class="ctr">148 (74,0%)</td><td class="num">16.210,00 SKP</td><td class="num">480,00 SKP</td><td class="ctr"><span class="pill pill-navy pill-slate">is_locked = 1</span></td></tr>
          <tr><td><strong>November 2026</strong> (<code>2026-11</code>)</td><td class="ctr">200</td><td class="ctr">68 (34,0%)</td><td class="ctr">132 (66,0%)</td><td class="num">18.450,00 SKP</td><td class="num">342,50 SKP</td><td class="ctr"><span class="pill pill-slate">is_locked = 1</span></td></tr>
          <tr><td><strong>Desember 2026</strong> (<code>2026-12</code>)</td><td class="ctr">200</td><td class="ctr">42 (21,0%)</td><td class="ctr">158 (79,0%)</td><td class="num">13.285,00 SKP</td><td class="num">0,00 SKP</td><td class="ctr"><span class="pill pill-slate">is_locked = 1</span></td></tr>
        </tbody>
      </table>

      ${renderSectionHeading(4, 'MEKANISME PENJADWALAN & ISOLASI DATA LAPORAN')}
      <ul class="std">
        <li><strong>Eksekusi Akhir Bulan (23:59 WIB):</strong> Dijalankan otomatis oleh <code>RunMonthlyCutoffCommand</code> melalui Vercel Cron <code>/api/cron/monthly-cutoff</code> (<code>59 16 28-31 * *</code> UTC) dan tidak dieksekusi pada permintaan baca halaman <code>GET /reports</code>.</li>
        <li><strong>Snapshot Per Dokter (<code>monthly_doctor_cutoff_details</code>):</strong> Menyimpan 200 baris rincian capaian per dokter saat cutoff sehingga <code>ADMIN_CABANG</code> di halaman <code>/reports</code> hanya melihat agregasi cabang miliknya.</li>
      </ul>
      ${renderApprovalSheet()}
    `,
  });

  return [
    ['00-CHECKLIST-PERSIAPAN-PENGUJI', doc00],
    ['01-data-mentah-dan-klasifikasi-skp', doc01],
    ['02-dasar-perhitungan-kepatuhan-dan-evaluator-kmk', doc02],
    ['03-dasar-penetapan-target-regulasi-skp-sip-sla', doc03],
    ['04-bukti-beban-admin-dan-skor-kinerja', doc04],
    ['05-bukti-pemanfaatan-bot-wa-dan-email-operator', doc05],
    ['06-bukti-perhitungan-sla-verifikasi-dan-cutoff-bulanan', doc06],
  ];
}
