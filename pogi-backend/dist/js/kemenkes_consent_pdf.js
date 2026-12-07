/**
 * POGI SKP TRACKER - Official Kemenkes ID Access Consent PDF Generator
 * Menghasilkan PDF 2 halaman sesuai layout resmi "Surat Pernyataan Pemberian Akses ID Dokter_OBGYN.pdf"
 * Catatan Keamanan: Password/PIN/OTP TIDAK pernah dicetak di dalam dokumen PDF.
 */
window.PogiConsentPdf = {
  formatIndoNumericDate(rawDate) {
    if (!rawDate) return '____ / ____ / 20____';
    const trimmed = String(rawDate).trim();
    const m = trimmed.match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (m) return `${m[3]} / ${m[2]} / ${m[1]}`;
    const d = new Date(trimmed);
    if (isNaN(d.getTime())) return trimmed;
    const dd = String(d.getDate()).padStart(2, '0');
    const mm = String(d.getMonth() + 1).padStart(2, '0');
    const yyyy = d.getFullYear();
    return `${dd} / ${mm} / ${yyyy}`;
  },

  formatBirthPlaceDate(place, dateStr) {
    const p = (place || '').trim();
    const d = dateStr ? this.formatIndoNumericDate(dateStr).replace(/\s*\/\s*/g, '-') : '';
    if (p && d) return `${p}, ${d}`;
    return p || d || '-';
  },

  _lastBlobUrl: null,

  buildDoc(consentData) {
    if (!window.jspdf || !window.jspdf.jsPDF) {
      if (typeof showToast === 'function') {
        showToast('Library PDF sedang dimuat, silakan coba beberapa detik lagi.', 'warning');
      } else {
        console.warn('Library PDF belum siap. Silakan muat ulang halaman.');
      }
      return null;
    }

    const { jsPDF } = window.jspdf;
    const doc = new jsPDF({
      orientation: 'portrait',
      unit: 'mm',
      format: 'a4',
    });

    const pageW = doc.internal.pageSize.getWidth();
    const marginL = 20;
    const marginR = 20;
    const contentW = pageW - marginL - marginR;
    let y = 20;

    // Header Judul Resmi (Halaman 1)
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(12);
    doc.setTextColor(15, 23, 42);
    doc.text('SURAT PERNYATAAN DAN PERSETUJUAN', pageW / 2, y, { align: 'center' });
    y += 5.5;
    doc.setFontSize(10);
    doc.setFont('helvetica', 'normal');
    doc.text('PEMBERIAN AKSES ID KEPESERTAAN KEMENTERIAN KESEHATAN', pageW / 2, y, { align: 'center' });
    y += 5;
    doc.text('DOKTER SPESIALIS OBSTETRI DAN GINEKOLOGI (OBGYN)', pageW / 2, y, { align: 'center' });
    y += 7;

    const letterNo = consentData.letter_number || '____/____/____/20____';
    doc.setFontSize(9.5);
    doc.text(`Nomor: ${letterNo}`, pageW - marginR, y, { align: 'right' });
    y += 8;

    doc.text('Saya yang bertanda tangan di bawah ini:', marginL, y);
    y += 5;

    const drawFieldTable = (rows) => {
      const labelW = 54;
      const valX = marginL + labelW;
      const valW = contentW - labelW - 2;
      doc.setFontSize(9.2);
      rows.forEach((row, idx) => {
        const valText = String(row.value || '-');
        const valLines = doc.splitTextToSize(valText, valW);
        const rowH = Math.max(6.2, valLines.length * 4.5 + 2);

        if (idx % 2 === 1) {
          doc.setFillColor(248, 250, 252);
          doc.rect(marginL, y, contentW, rowH, 'F');
        }
        doc.setDrawColor(203, 213, 225);
        doc.line(marginL, y + rowH, pageW - marginR, y + rowH);

        doc.setFont('helvetica', 'normal');
        doc.setTextColor(30, 41, 59);
        doc.text(row.label, marginL + 1.5, y + 4.4);
        doc.text(':', valX - 3, y + 4.4);

        doc.setFont('helvetica', row.bold ? 'bold' : 'normal');
        doc.text(valLines, valX, y + 4.4);
        y += rowH;
      });
    };

    drawFieldTable([
      { label: 'Nama lengkap', value: consentData.doctor_name || '-', bold: true },
      { label: 'Gelar / spesialisasi', value: consentData.specialization || 'Spesialis Obstetri dan Ginekologi (Sp.OG)' },
      { label: 'Nomor STR (bila diperlukan)', value: consentData.str_number || '-' },
      { label: 'ID Kepesertaan Kemenkes', value: consentData.kemenkes_membership_id || '-', bold: true },
      { label: 'Tempat / tanggal lahir', value: this.formatBirthPlaceDate(consentData.birth_place, consentData.birth_date) },
      { label: 'Alamat / instansi', value: consentData.address || '-' },
      { label: 'Nomor telepon / email', value: consentData.phone_email || '-' },
    ]);

    y += 6;
    doc.setFont('helvetica', 'normal');
    doc.setFontSize(9.5);
    doc.text('Dengan ini menyatakan memberikan persetujuan kepada:', marginL, y);
    y += 4.5;

    drawFieldTable([
      { label: 'Nama penerima akses', value: consentData.recipient_name || '-', bold: true },
      { label: 'Jabatan / institusi', value: consentData.recipient_title || '-' },
      { label: 'Email / nomor kontak', value: consentData.recipient_contact || '-' },
    ]);

    y += 6.5;
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(9.5);
    doc.text('Tujuan pemberian akses:', marginL, y);
    const purposeLabelW = doc.getTextWidth('Tujuan pemberian akses: ');
    doc.setFont('helvetica', 'normal');
    const purposeLines = doc.splitTextToSize(String(consentData.purpose || '-'), contentW - purposeLabelW);
    doc.text(purposeLines, marginL + purposeLabelW, y);
    y += Math.max(5.5, purposeLines.length * 4.4) + 3;

    // Ruang lingkup
    doc.setFont('helvetica', 'bold');
    doc.text('Ruang lingkup akses yang disetujui:', marginL, y);
    y += 5;
    doc.setFont('helvetica', 'normal');
    doc.setFontSize(9.2);
    const scopes = [
      '1. Menggunakan ID Kepesertaan Kemenkes dan/atau informasi terkait hanya untuk tujuan yang disebutkan di atas.',
      '2. Melakukan pendataan atau verifikasi sebatas yang diperlukan dan sesuai kewenangan.',
      '3. Tidak mengubah kata sandi, mengambil alih akun, atau melakukan tindakan di luar persetujuan ini. Kata sandi, PIN, dan OTP tidak boleh dicantumkan atau dibagikan melalui surat ini.',
    ];
    scopes.forEach(item => {
      const lines = doc.splitTextToSize(item, contentW - 2);
      doc.text(lines, marginL, y);
      y += lines.length * 4.3 + 1.2;
    });

    y += 2;
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(9.5);
    doc.text('Ketentuan dan pernyataan:', marginL, y);
    y += 5;
    doc.setFont('helvetica', 'normal');
    doc.setFontSize(9.2);
    const validUntilFmt = this.formatIndoNumericDate(consentData.valid_until);
    const terms = [
      'a. Saya menyatakan bahwa data yang diberikan adalah benar dan saya berwenang memberikan persetujuan ini.',
      'b. Penerima akses wajib menjaga kerahasiaan data, membatasi akses hanya kepada personel berwenang, serta tidak menyebarluaskan atau mengalihkan data kepada pihak lain tanpa persetujuan atau dasar hukum yang sah.',
      'c. Data hanya digunakan dan disimpan selama diperlukan untuk tujuan tersebut, serta diamankan sesuai ketentuan yang berlaku.',
      `d. Persetujuan berlaku sejak ditandatangani sampai dengan ${validUntilFmt} atau sampai tujuan selesai, mana yang lebih dahulu, dan dapat dicabut secara tertulis.`,
      'e. Surat ini tidak menggantikan prosedur atau otorisasi resmi Kementerian Kesehatan maupun penyelenggara sistem yang berlaku.',
    ];
    terms.forEach(item => {
      const lines = doc.splitTextToSize(item, contentW - 2);
      doc.text(lines, marginL, y);
      y += lines.length * 4.2 + 1.2;
    });

    y += 3;
    const closing = 'Demikian surat pernyataan dan persetujuan ini dibuat secara sadar, tanpa paksaan dari pihak mana pun, untuk digunakan sebagaimana mestinya.';
    const closingLines = doc.splitTextToSize(closing, contentW);
    doc.text(closingLines, marginL, y);
    y += closingLines.length * 4.4 + 6;

    const signLoc = consentData.signed_location || 'Jakarta';
    const signedDateFmt = this.formatIndoNumericDate(consentData.signed_at);
    doc.text(`${signLoc}, ${signedDateFmt}`, pageW - marginR, y, { align: 'right' });

    // HALAMAN 2: TANDA TANGAN & CATATAN RESMI
    doc.addPage();
    let y2 = 28;
    const leftCenterX = marginL + 38;
    const rightCenterX = pageW - marginR - 38;

    doc.setFont('helvetica', 'bold');
    doc.setFontSize(10);
    doc.text('PENERIMA AKSES', leftCenterX, y2, { align: 'center' });
    doc.text('DOKTER / PEMBERI PERSETUJUAN', rightCenterX, y2, { align: 'center' });

    // Tempelkan TTD Dokter dari Signature Pad di kolom kanan
    if (consentData.signature_data_url && String(consentData.signature_data_url).startsWith('data:image/png')) {
      try {
        doc.addImage(consentData.signature_data_url, 'PNG', rightCenterX - 24, y2 + 4, 48, 22);
      } catch (e) { }
    }

    // Stempel otorisasi sistem untuk Penerima Akses
    doc.setFont('helvetica', 'italic');
    doc.setFontSize(8);
    doc.setTextColor(100, 116, 139);
    doc.text('Ditunjuk sebagai Admin Pendamping POGI', leftCenterX, y2 + 16, { align: 'center' });

    y2 += 30;
    doc.setFont('helvetica', 'normal');
    doc.setFontSize(9.5);
    doc.setTextColor(15, 23, 42);
    doc.text(`(  ${consentData.recipient_name || '________________________'}  )`, leftCenterX, y2, { align: 'center' });
    doc.text(`(  ${consentData.doctor_name || '________________________'}  )`, rightCenterX, y2, { align: 'center' });

    y2 += 5.5;
    doc.setFontSize(8.8);
    doc.text(`Nama jelas: ${consentData.recipient_name || '-'}`, leftCenterX, y2, { align: 'center' });
    doc.text(`Nama jelas: ${consentData.doctor_name || '-'}`, rightCenterX, y2, { align: 'center' });

    y2 += 14;
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(8.8);
    const noteText = 'Catatan: Lengkapi identitas, tujuan, ruang lingkup, dan masa berlaku sebelum ditandatangani. Jangan mencantumkan kata sandi, PIN, atau OTP. Untuk penggunaan resmi, sesuaikan dengan kebijakan institusi dan ketentuan sistem Kemenkes yang digunakan.';
    const noteLines = doc.splitTextToSize(noteText, contentW);
    doc.setFont('helvetica', 'normal');
    doc.text(noteLines, marginL, y2);

    return doc;
  },

  getBlobUrl(consentData) {
    const doc = this.buildDoc(consentData);
    if (!doc) return null;
    if (this._lastBlobUrl && typeof URL !== 'undefined' && URL.revokeObjectURL) {
      try { URL.revokeObjectURL(this._lastBlobUrl); } catch (e) {}
    }
    const blob = doc.output('blob');
    this._lastBlobUrl = URL.createObjectURL(blob);
    return this._lastBlobUrl;
  },

  getPreviewUrl(consentData) {
    const blobUrl = this.getBlobUrl(consentData);
    return blobUrl ? `${blobUrl}#toolbar=0&navpanes=0&view=FitH` : null;
  },

  download(consentData) {
    const doc = this.buildDoc(consentData);
    if (!doc) return false;
    const safeName = String(consentData.doctor_name || 'Dokter').replace(/[^a-zA-Z0-9]+/g, '_').replace(/^_|_$/g, '');
    doc.save(`Surat_Pernyataan_Akses_Kemenkes_${safeName}.pdf`);
    return true;
  }
};
