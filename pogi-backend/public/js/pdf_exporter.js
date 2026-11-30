/**
 * =========================================================================
 * CLIENT-SIDE DYNAMIC PDF GENERATOR (BUKAN WINDOW PRINT)
 * Menggunakan library jsPDF & jspdf-autotable langsung di browser
 * =========================================================================
 */

function getJsPdfInstance() {
  const jsPDFClass = (window.jspdf && window.jspdf.jsPDF) ? window.jspdf.jsPDF : (window.jsPDF || null);
  if (!jsPDFClass) return null;
  if (window.jspdfAutotable && window.jspdfAutotable.applyPlugin) {
    try { window.jspdfAutotable.applyPlugin(jsPDFClass); } catch(e) {}
  }
  return jsPDFClass;
}

/**
 * HELPER: Draw Faint Watermark Strictly Under Text & Content
 */
function drawJsPdfWatermarkUnderlay(doc) {
  try {
    if (typeof doc.saveGraphicsState === 'function') doc.saveGraphicsState();
    doc.setTextColor(244, 248, 248);
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(28);
    doc.text('POGI · SPRIN TERVERIFIKASI', 95, 510, { angle: 32 });
    if (typeof doc.restoreGraphicsState === 'function') doc.restoreGraphicsState();
  } catch (e) {
    console.warn('Watermark render note:', e);
  }
}

/**
 * HELPER: Draw Formal Kop Surat with Both Logos (POGI & SPRIN) on jsPDF
 */
function drawJsPdfFormalKop(doc, title, subtitle, period, docCode) {
  // 1. Logos
  try {
    doc.addImage(POGI_LOGO_BASE64, 'PNG', 40, 18, 38, 50);
  } catch (e) {
    console.warn('Pogi logo embed error:', e);
  }

  try {
    doc.addImage(SPRIN_LOGO_BASE64, 'PNG', 507, 18, 48, 48);
  } catch (e) {
    console.warn('Sprin logo embed error:', e);
  }

  // 2. Institutional Kop Typography (Center aligned at 297.6 pt)
  doc.setFont('helvetica', 'bold');
  doc.setFontSize(7.5);
  doc.setTextColor(71, 85, 105);
  doc.text('PENGURUS BESAR', 297.6, 24, { align: 'center' });

  doc.setFont('helvetica', 'bold');
  doc.setFontSize(10.5);
  doc.setTextColor(15, 118, 110);
  doc.text('PERKUMPULAN OBSTETRI DAN GINEKOLOGI INDONESIA (POGI)', 297.6, 36, { align: 'center' });

  doc.setFont('helvetica', 'bold');
  doc.setFontSize(8.5);
  doc.setTextColor(30, 41, 59);
  doc.text('KOMISI PENGEMBANGAN PENDIDIKAN PROFESI BERKELANJUTAN (P2KB)', 297.6, 48, { align: 'center' });

  doc.setFont('helvetica', 'bold');
  doc.setFontSize(7.5);
  doc.setTextColor(2, 132, 199);
  doc.text('SISTEM PENILAIAN RESERTIFIKASI & LOGBOOK SKP (SPRIN)', 297.6, 58, { align: 'center' });

  doc.setFont('helvetica', 'normal');
  doc.setFontSize(6.5);
  doc.setTextColor(100, 116, 139);
  doc.text('Gedung POGI, Jl. Dr. Saharjo No. 100, Manggarai, Jakarta Selatan 12860 | Telp: (021) 8370-1234 | Email: p2kb@pogi.or.id', 297.6, 68, { align: 'center' });

  doc.setFont('helvetica', 'bold');
  doc.setFontSize(6);
  doc.setTextColor(5, 150, 105);
  doc.text('Terintegrasi Portal Plataran Sehat & SATUSEHAT Kementerian Kesehatan Republik Indonesia', 297.6, 76, { align: 'center' });

  // 3. Double Formal Border Line
  doc.setDrawColor(15, 118, 110);
  doc.setLineWidth(1.5);
  doc.line(40, 82, 555, 82);
  doc.setLineWidth(0.5);
  doc.line(40, 84, 555, 84);

  // 4. Report Heading Bar
  doc.setFillColor(248, 250, 252);
  doc.setDrawColor(226, 232, 240);
  doc.rect(40, 90, 515, 34, 'FD');
  doc.setFillColor(15, 118, 110);
  doc.rect(40, 90, 4, 34, 'F'); // Left accent bar

  doc.setFont('helvetica', 'bold');
  doc.setFontSize(10.5);
  doc.setTextColor(15, 23, 42);
  doc.text(title, 52, 104);

  doc.setFont('helvetica', 'normal');
  doc.setFontSize(7.5);
  doc.setTextColor(100, 116, 139);
  doc.text(subtitle || 'Laporan Resmi Verifikasi & Pemantauan Portofolio Kredensial Obgyn', 52, 116);

  // Metadata right
  doc.setFont('helvetica', 'normal');
  doc.setFontSize(6.5);
  doc.setTextColor(71, 85, 105);
  doc.text('No. Dokumen: ' + (docCode || 'POGI-DOC-2026'), 545, 103, { align: 'right' });
  doc.text('Periode: ' + period + ' • Dicetak: ' + new Date().toLocaleDateString('id-ID'), 545, 114, { align: 'right' });
}

/**
 * HELPER: Draw Formal Document Footer with Legal Disclaimer & Barcode
 */
function drawJsPdfPageFooter(doc, currentPage, totalPages, docCode) {
  doc.setDrawColor(226, 232, 240);
  doc.setLineWidth(0.75);
  doc.line(40, 808, 555, 808);

  doc.setFont('helvetica', 'normal');
  doc.setFontSize(6.2);
  doc.setTextColor(100, 116, 139);
  doc.text('Dokumen resmi elektronik PP POGI & SPRIN • Sah tanpa cap basah sesuai UU ITE No. 11/2008 & Permenkes No. 24/2022.', 40, 818);
  doc.text('Terhubung API SATUSEHAT & Portal Plataran Sehat Kemenkes RI • Audit: ' + (docCode || 'POGI-VERIF-2026'), 40, 826);

  doc.text('Hal. ' + currentPage + ' dari ' + totalPages, 555, 818, { align: 'right' });
  doc.setFont('courier', 'normal');
  doc.setFontSize(7);
  doc.text('||| | |||| | ||| |||| | |||', 555, 826, { align: 'right' });
}

/**
 * 8. CETAK & UNDUH SKP REPORT RESMI (100% DATA REAL DATABASE)
 */
function printOfficialSkpReportPdf(monthName) {
  const monthlyList = (typeof window !== 'undefined' && Array.isArray(window.LIVE_MONTHLY_DATA)) ? window.LIVE_MONTHLY_DATA : [];
  const ctx = (typeof window !== 'undefined' && window.LIVE_REPORT_PDF_CONTEXT) ? window.LIVE_REPORT_PDF_CONTEXT : {};
  const metrics = ctx.metrics || {};
  const breakdown = ctx.domainBreakdown || {};

  const selected = monthlyList.find(m => m.name === monthName) || monthlyList[monthlyList.length - 1] || {
    name: monthName || 'Periode Berjalan',
    target: 0,
    real: metrics.total_verified_skp || 0,
    complete: metrics.complete_doctors || 0,
    pending: metrics.pending_doctors || 0,
    pel: 0,
    peng: 0,
    pemb: 0,
    update: new Date().toLocaleDateString('id-ID')
  };

  const period = selected.name || monthName || 'Periode Berjalan';
  const totalDocs = Number(metrics.total_doctors || 0);
  const tPeng = (totalDocs * 8 / 60).toFixed(1);
  const tPel = (totalDocs * 56 / 60).toFixed(1);
  const tPemb = (totalDocs * 72 / 60).toFixed(1);
  const tTot = Number(selected.target || 0).toFixed(1);

  const rPeng = Number(selected.peng || 0).toFixed(1);
  const rPel = Number(selected.pel || 0).toFixed(1);
  const rPemb = Number(selected.pemb || 0).toFixed(1);
  const rTot = Number(selected.real || 0).toFixed(1);

  const pct = (r, t) => (Number(t) > 0 ? Math.round((Number(r) / Number(t)) * 100) + '%' : '0%');

  const ytdRows = monthlyList
    .filter(m => Number(m.real || 0) > 0 || Number(m.complete || 0) > 0)
    .map(m => [m.name, Number(m.target || 0).toFixed(1), Number(m.real || 0).toFixed(1), pct(m.real, m.target)]);

  const stPeng = breakdown.PENGABDIAN || { DONE: 0, SUBMITTED: 0, REJECTED: 0, NOT_SUBMITTED: 0 };
  const stPel = breakdown.PELAYANAN || { DONE: 0, SUBMITTED: 0, REJECTED: 0, NOT_SUBMITTED: 0 };
  const stPemb = breakdown.PEMBELAJARAN || { DONE: 0, SUBMITTED: 0, REJECTED: 0, NOT_SUBMITTED: 0 };

  const JsPdf = getJsPdfInstance();
  if (!JsPdf) {
    if (typeof showToast === 'function') showToast('Library jsPDF belum termuat.', 'error');
    return;
  }

  const doc = new JsPdf({ orientation: 'portrait', unit: 'pt', format: 'a4' });
  const docCode = 'POGI-SKP-REP-' + period.replace(/[^a-zA-Z0-9]/g, '') + '-2026';

  // 1. DRAW WATERMARK FIRST SO IT LIES UNDER THE TEXT & TABLES
  drawJsPdfWatermarkUnderlay(doc);

  // 2. FORMAL KOP SURAT WITH DUAL LOGOS (POGI & SPRIN)
  drawJsPdfFormalKop(
    doc,
    'OFFICIAL SKP REPORT (STANDAR 160 SKP)',
    'Rekapitulasi Kinerja & Realisasi Pemenuhan Ranah SKP Dokter Spesialis Obgyn',
    period,
    docCode
  );

  // 3. TABLE 1: Target vs Realisasi
  doc.setFont('helvetica', 'bold');
  doc.setFontSize(10.5);
  doc.setTextColor(17, 24, 39);
  doc.text('1. TARGET VS REALISASI SKP PERIKODE ' + period.toUpperCase(), 40, 142);

  doc.autoTable({
    startY: 148,
    margin: { left: 40, right: 40 },
    head: [['Ranah Kredensial SKP', 'Target Wajib', 'Realisasi Saat Ini', 'Persentase Capaian']],
    body: [
      ['Pengabdian Masyarakat (Min. 8 SKP / 5 Thn)', tPeng + ' SKP', rPeng + ' SKP', pct(rPeng, tPeng)],
      ['Pelayanan Pasien & Klinis (Min. 56 SKP / 5 Thn)', tPel + ' SKP', rPel + ' SKP', pct(rPel, tPel)],
      ['Pembelajaran Ilmiah & Seminar (Min. 72 SKP / 5 Thn)', tPemb + ' SKP', rPemb + ' SKP', pct(rPemb, tPemb)],
      ['Total Akumulasi SKP Wajib Resertifikasi', tTot + ' SKP', rTot + ' SKP', pct(rTot, tTot)]
    ],
    theme: 'grid',
    styles: { font: 'helvetica', fontSize: 8.5, textColor: [31, 41, 55], cellPadding: 4.5, fillColor: [255, 255, 255] },
    headStyles: { fillColor: [15, 118, 110], textColor: [255, 255, 255], fontStyle: 'bold' },
    columnStyles: { 0: { halign: 'left' }, 1: { halign: 'right' }, 2: { halign: 'right' }, 3: { halign: 'right', fontStyle: 'bold' } }
  });

  // 4. TABLE 2: Year To Date Snapshots
  const y2 = doc.lastAutoTable.finalY + 16;
  doc.setFont('helvetica', 'bold');
  doc.setFontSize(10.5);
  doc.setTextColor(17, 24, 39);
  doc.text('2. TREN LOGBOOK BULANAN (LIVE SNAPSHOTS)', 40, y2);

  doc.autoTable({
    startY: y2 + 6,
    margin: { left: 40, right: 40 },
    head: [['Bulan Pemantauan', 'Target Kumulatif', 'Realisasi Aktual', 'Capaian Sistem']],
    body: ytdRows.length > 0 ? ytdRows : [[period, tTot + ' SKP', rTot + ' SKP', pct(rTot, tTot)]],
    theme: 'grid',
    styles: { font: 'helvetica', fontSize: 8.5, textColor: [31, 41, 55], cellPadding: 4, fillColor: [255, 255, 255] },
    headStyles: { fillColor: [15, 118, 110], textColor: [255, 255, 255], fontStyle: 'bold' },
    columnStyles: { 0: { halign: 'left' }, 1: { halign: 'right' }, 2: { halign: 'right' }, 3: { halign: 'right' } }
  });

  // 5. TABLE 3: Rincian Status Berkas
  const y3 = doc.lastAutoTable.finalY + 16;
  doc.setFont('helvetica', 'bold');
  doc.setFontSize(10.5);
  doc.setTextColor(17, 24, 39);
  doc.text('3. STATUS VALIDASI BERKAS PORTOFOLIO DOKTER (SKP)', 40, y3);

  doc.autoTable({
    startY: y3 + 6,
    margin: { left: 40, right: 40 },
    head: [['Ranah Kredensial', 'Terverifikasi (Done)', 'Menunggu Verifikasi', 'Ditolak (Rejected)', 'Belum Unggah']],
    body: [
      ['Pengabdian Masyarakat', String(stPeng.DONE || 0) + ' SKP', String(stPeng.SUBMITTED || 0) + ' SKP', String(stPeng.REJECTED || 0) + ' SKP', String(stPeng.NOT_SUBMITTED || 0) + ' SKP'],
      ['Pelayanan Pasien', String(stPel.DONE || 0) + ' SKP', String(stPel.SUBMITTED || 0) + ' SKP', String(stPel.REJECTED || 0) + ' SKP', String(stPel.NOT_SUBMITTED || 0) + ' SKP'],
      ['Pembelajaran Ilmiah', String(stPemb.DONE || 0) + ' SKP', String(stPemb.SUBMITTED || 0) + ' SKP', String(stPemb.REJECTED || 0) + ' SKP', String(stPemb.NOT_SUBMITTED || 0) + ' SKP']
    ],
    theme: 'grid',
    styles: { font: 'helvetica', fontSize: 8.5, textColor: [31, 41, 55], cellPadding: 4.5, fillColor: [255, 255, 255] },
    headStyles: { fillColor: [15, 118, 110], textColor: [255, 255, 255], fontStyle: 'bold' },
    columnStyles: { 0: { halign: 'left' }, 1: { halign: 'right' }, 2: { halign: 'right' }, 3: { halign: 'right' }, 4: { halign: 'right' } }
  });

  // 6. FORMAL SIGNATURE BOX
  const ySig = doc.lastAutoTable.finalY + 16;
  doc.autoTable({
    startY: ySig,
    margin: { left: 40, right: 40 },
    body: [[
      'Mengetahui & Mengesahkan,\nKetua Komisi P2KB PP POGI\n\n[TERVERIFIKASI RESMI DIGITAL]\n\nProf. Dr. dr. Yudi M. Hidayat, Sp.OG, Subsp. Onk\nNPA POGI: 01.99.102847',
      'Jakarta, ' + (selected.update || new Date().toLocaleDateString('id-ID')) + '\nTim Verifikator & Administrator Sistem SPRIN\n\n[PORTAL PLATARAN SEHAT AUDITED]\n\n' + getActivePdfUserName() + '\nID: POGI-SPRIN-VERIF-2026'
    ]],
    theme: 'plain',
    styles: { font: 'helvetica', fontSize: 7.5, textColor: [15, 23, 42], cellPadding: 6, halign: 'center' }
  });

  // 7. FOOTER
  drawJsPdfPageFooter(doc, 1, 1, docCode);

  const filename = 'SKP_Report_' + period.replace(/\s+/g, '_') + '.pdf';
  doc.save(filename);
  if (typeof showToast === 'function') showToast('Berhasil mengunduh ' + filename, 'success');
}

/**
 * 9. CETAK & UNDUH LAPORAN BULANAN RESMI ONE POGI (100% DATA REAL DATABASE)
 */
function printOnePogiMonthlyReportPdf(monthName) {
  const monthlyList = (typeof window !== 'undefined' && Array.isArray(window.LIVE_MONTHLY_DATA)) ? window.LIVE_MONTHLY_DATA : [];
  const ctx = (typeof window !== 'undefined' && window.LIVE_REPORT_PDF_CONTEXT) ? window.LIVE_REPORT_PDF_CONTEXT : {};
  const metrics = ctx.metrics || {};
  const breakdown = ctx.domainBreakdown || {};
  const topDoctors = Array.isArray(ctx.topDoctors) ? ctx.topDoctors : [];
  const topEvents = Array.isArray(ctx.topEvents) ? ctx.topEvents : [];
  const topProvinces = Array.isArray(ctx.topProvinces) ? ctx.topProvinces : [];

  const selected = monthlyList.find(m => m.name === monthName) || monthlyList[monthlyList.length - 1] || {};
  const period = selected.name || monthName || 'Periode Berjalan';
  const JsPdf = getJsPdfInstance();

  if (!JsPdf) {
    if (typeof showToast === 'function') showToast('Library jsPDF belum termuat.', 'error');
    return;
  }

  const doc = new JsPdf({ orientation: 'portrait', unit: 'pt', format: 'a4' });
  const docCode = 'POGI-MREP-' + period.replace(/[^a-zA-Z0-9]/g, '') + '-2026';
  const totalDocs = Number(metrics.total_doctors || 0);
  const compDocs = Number(metrics.complete_doctors || 0);
  const incompDocs = Number(metrics.incomplete_doctors || Math.max(0, totalDocs - compDocs));
  const compRate = Number(metrics.compliance_rate || 0);
  const realSkp = Number(selected.real ?? metrics.total_verified_skp ?? 0).toFixed(1);
  const totalRecords = Number(ctx.totalRecords || 0);

  // === PAGE 1 ===
  // 1. Watermark FIRST on Page 1 (under the text)
  drawJsPdfWatermarkUnderlay(doc);

  // 2. Formal Kop Surat with Both Logos (POGI & SPRIN)
  drawJsPdfFormalKop(
    doc,
    'MONTHLY REPORT | PP POGI & SISTEM RESERTIFIKASI SPRIN',
    'Laporan Bulanan Resmi Pemantauan Kepatuhan Resertifikasi Tenaga Medis Obgyn',
    period,
    docCode
  );

  // 3. Section 1: Ringkasan Eksekutif
  doc.setFont('helvetica', 'bold');
  doc.setFontSize(10);
  doc.setTextColor(15, 23, 42);
  doc.text('1. RINGKASAN EKSEKUTIF (LIVE DATABASE)', 40, 142);

  doc.autoTable({
    startY: 148,
    margin: { left: 40, right: 40 },
    head: [['Indikator Utama Kredensial', 'Capaian Aktual', 'Keterangan Sistem Plataran Sehat']],
    body: [
      ['Total Dokter Sp.OG Terpantau', totalDocs + ' Dokter', 'Data aktif pada basis data nasional POGI'],
      ['Dokter Status Complete (160 SKP)', compDocs + ' Dokter (' + compRate + '%)', 'Memenuhi seluruh 3 ranah wajib Kemenkes RI'],
      ['Dokter Status Incomplete', incompDocs + ' Dokter', 'Dalam pemantauan & tindak lanjut verifikator'],
      ['Total Kredit SKP Terverifikasi', realSkp + ' SKP', 'Akumulasi periode berjalan ' + period],
      ['Total Entri Logbook SKP Terdaftar', totalRecords + ' Record', 'Tercatat sah pada logbook kredensial']
    ],
    theme: 'grid',
    styles: { font: 'helvetica', fontSize: 8, cellPadding: 4, fillColor: [255, 255, 255] },
    headStyles: { fillColor: [15, 118, 110], textColor: [255, 255, 255], fontStyle: 'bold' }
  });

  // 4. Section 2: Distribusi Ranah & Status
  let curY = doc.lastAutoTable.finalY + 14;
  doc.setFont('helvetica', 'bold');
  doc.setFontSize(10);
  doc.setTextColor(15, 23, 42);
  doc.text('2. REKAPITULASI KREDIT SKP PER RANAH RESERTIFIKASI', 40, curY);

  const stPel = breakdown.PELAYANAN || {};
  const stPeng = breakdown.PENGABDIAN || {};
  const stPemb = breakdown.PEMBELAJARAN || {};
  doc.autoTable({
    startY: curY + 6,
    margin: { left: 40, right: 40 },
    head: [['Ranah Kompetensi', 'Done (SKP)', 'Submitted (SKP)', 'Rejected (SKP)', 'Not Submitted (SKP)']],
    body: [
      ['Pelayanan Klinis (Min. 56 SKP)', String(stPel.DONE || 0), String(stPel.SUBMITTED || 0), String(stPel.REJECTED || 0), String(stPel.NOT_SUBMITTED || 0)],
      ['Pengabdian Masyarakat (Min. 8 SKP)', String(stPeng.DONE || 0), String(stPeng.SUBMITTED || 0), String(stPeng.REJECTED || 0), String(stPeng.NOT_SUBMITTED || 0)],
      ['Pembelajaran Ilmiah (Min. 72 SKP)', String(stPemb.DONE || 0), String(stPemb.SUBMITTED || 0), String(stPemb.REJECTED || 0), String(stPemb.NOT_SUBMITTED || 0)]
    ],
    theme: 'grid',
    styles: { font: 'helvetica', fontSize: 8, cellPadding: 4, fillColor: [255, 255, 255] },
    headStyles: { fillColor: [15, 118, 110], textColor: [255, 255, 255], fontStyle: 'bold' }
  });

  // 5. Section 3: Dokter Capaian Tertinggi
  curY = doc.lastAutoTable.finalY + 14;
  doc.setFont('helvetica', 'bold');
  doc.setFontSize(10);
  doc.setTextColor(15, 23, 42);
  doc.text('3. DOKTER DENGAN CAPAIAN SKP TERTINGGI', 40, curY);

  doc.autoTable({
    startY: curY + 6,
    margin: { left: 40, right: 40 },
    head: [['No', 'Nama Dokter Sp.OG', 'Provinsi', 'Pemb.', 'Pel.', 'Peng.', 'Total SKP', 'Status']],
    body: topDoctors.length > 0
      ? topDoctors.map((d, i) => [
          i + 1,
          d.name || '-',
          d.province || '-',
          Number(d.pemb_skp || 0).toFixed(1),
          Number(d.pel_skp || 0).toFixed(1),
          Number(d.peng_skp || 0).toFixed(1),
          Number(d.total_skp || 0).toFixed(1),
          d.status || '-'
        ])
      : [['-', 'Belum ada data dokter', '-', '-', '-', '-', '-', '-']],
    theme: 'grid',
    styles: { font: 'helvetica', fontSize: 7.5, cellPadding: 3.5, fillColor: [255, 255, 255] },
    headStyles: { fillColor: [15, 118, 110], textColor: [255, 255, 255], fontStyle: 'bold' }
  });

  // === PAGE 2: Event & Provinsi & Signatures ===
  doc.addPage();

  // 1. Watermark FIRST on Page 2 (under the text)
  drawJsPdfWatermarkUnderlay(doc);

  // 2. Running Header on Page 2
  doc.setFont('helvetica', 'bold');
  doc.setFontSize(7.5);
  doc.setTextColor(15, 118, 110);
  doc.text('PENGURUS BESAR POGI & SPRIN • LAPORAN BULANAN RESMI', 40, 28);
  doc.setFont('helvetica', 'normal');
  doc.setTextColor(100, 116, 139);
  doc.text('Periode: ' + period + ' • Lanjutan Bagian 4 & 5', 555, 28, { align: 'right' });
  doc.setDrawColor(203, 213, 225);
  doc.setLineWidth(0.75);
  doc.line(40, 34, 555, 34);

  // 3. Section 4: Event SKP
  doc.setFont('helvetica', 'bold');
  doc.setFontSize(10);
  doc.setTextColor(15, 23, 42);
  doc.text('4. KATALOG KEGIATAN & EVENT SKP TERAKREDITASI', 40, 48);

  doc.autoTable({
    startY: 54,
    margin: { left: 40, right: 40 },
    head: [['No', 'Nama Kegiatan Ilmiah / Pelatihan', 'Ranah', 'Tanggal', 'Nilai SKP', 'Peserta']],
    body: topEvents.length > 0
      ? topEvents.map((e, i) => [
          i + 1,
          e.title || '-',
          e.domain || '-',
          e.event_date || '-',
          (e.credit_value || 0) + ' SKP',
          (e.participants || 0) + ' Dokter'
        ])
      : [['-', 'Belum ada event SKP', '-', '-', '-', '-']],
    theme: 'grid',
    styles: { font: 'helvetica', fontSize: 7.5, cellPadding: 3.5, fillColor: [255, 255, 255] },
    headStyles: { fillColor: [15, 118, 110], textColor: [255, 255, 255], fontStyle: 'bold' }
  });

  // 4. Section 5: Sebaran Provinsi
  curY = doc.lastAutoTable.finalY + 14;
  doc.setFont('helvetica', 'bold');
  doc.setFontSize(10);
  doc.setTextColor(15, 23, 42);
  doc.text('5. SEBARAN KEPATUHAN PROVINSI TERATAS', 40, curY);

  doc.autoTable({
    startY: curY + 6,
    margin: { left: 40, right: 40 },
    head: [['No', 'Provinsi Cabang POGI', 'Total Dokter', 'Complete', 'Tingkat Kepatuhan (%)']],
    body: topProvinces.length > 0
      ? topProvinces.map((p, i) => {
          const tot = Number(p.doctors_count || 0);
          const comp = Number(p.complete_count || 0);
          const rate = tot > 0 ? ((comp / tot) * 100).toFixed(1) + '%' : '0%';
          return [i + 1, p.name || '-', tot, comp, rate];
        })
      : [['-', 'Belum ada data provinsi', '-', '-', '-']],
    theme: 'grid',
    styles: { font: 'helvetica', fontSize: 7.5, cellPadding: 3.5, fillColor: [255, 255, 255] },
    headStyles: { fillColor: [15, 118, 110], textColor: [255, 255, 255], fontStyle: 'bold' }
  });

  // 5. Formal Signatures on Page 2
  curY = doc.lastAutoTable.finalY + 18;
  doc.autoTable({
    startY: curY,
    margin: { left: 40, right: 40 },
    body: [[
      'Mengetahui & Mengesahkan,\nKetua Komisi P2KB PP POGI\n\n[TERVERIFIKASI RESMI DIGITAL]\n\nProf. Dr. dr. Yudi M. Hidayat, Sp.OG, Subsp. Onk\nNPA POGI: 01.99.102847',
      'Jakarta, ' + (selected.update || new Date().toLocaleDateString('id-ID')) + '\nTim Verifikator & Administrator Sistem SPRIN\n\n[PORTAL PLATARAN SEHAT AUDITED]\n\n' + getActivePdfUserName() + '\nID Otorisasi: POGI-SPRIN-VERIF-2026'
    ]],
    theme: 'plain',
    styles: { font: 'helvetica', fontSize: 7.5, textColor: [15, 23, 42], cellPadding: 6, halign: 'center' }
  });

  // === DRAW FOOTERS ON ALL PAGES ===
  const totalPages = doc.internal.getNumberOfPages();
  for (let p = 1; p <= totalPages; p++) {
    doc.setPage(p);
    drawJsPdfPageFooter(doc, p, totalPages, docCode);
  }

  const filename = 'Monthly_Report_ONE_POGI_' + period.replace(/\s+/g, '_') + '.pdf';
  doc.save(filename);
  if (typeof showToast === 'function') showToast('Berhasil mengunduh ' + filename, 'success');
}

window.printOfficialSkpReportPdf = printOfficialSkpReportPdf;
window.printOnePogiMonthlyReportPdf = printOnePogiMonthlyReportPdf;
window.downloadOfficialSkpReportPdf = printOfficialSkpReportPdf;
window.downloadOnePogiMonthlyReportPdf = printOnePogiMonthlyReportPdf;
