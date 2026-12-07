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

export function buildDocs07To12({ logoDataUri }) {
  // =========================================================================
  // 07 — NASKAH DEMONSTRASI LANGSUNG APLIKASI POGI SKP TRACKER
  // =========================================================================
  const doc07 = wrapDocumentHtml({
    title: '07 — Naskah Demonstrasi Langsung Aplikasi POGI SKP Tracker',
    docCode: 'DOK-POGI-EX-07 · Versi 2.0',
    bodyHtml: `
      ${renderLetterhead(logoDataUri)}
      ${renderHeroBanner(
        'DOKUMEN 07 · PANDUAN PRESENTASI & PENGUJIAN INTERAKTIF',
        'NASKAH DEMONSTRASI LANGSUNG APLIKASI POGI SKP TRACKER',
        'Skenario Live Demo 5 Babak (12–15 Menit) Lintas Peran Pengurus Pusat, Cabang, Admin PIC, & Portal Mandiri Dokter'
      )}

      ${renderSectionHeading(1, 'AKUN UJI DEMO & PERSIAPAN PERANGKAT')}
      ${renderIdentityTable([
        ['Rute Autentikasi Pengurus', '<code>/login</code> (Akun uji: <code>ade@pogi.or.id</code> [Super Admin], <code>sekretariat.jabar@pogi.or.id</code> [Admin Cabang], <code>sekretariat.pusat@pogi.or.id</code> [Admin POGI])'],
        ['Rute Portal Mandiri Dokter', '<code>/doctor/login</code> (Akun uji: <code>dokter.verify@pogi.or.id</code>) · Gunakan tab incognito paralel agar sesi Pengurus &amp; Dokter dapat dibandingkan langsung.'],
        ['Bahan Uji Validasi URL Drive', 'URL Sah: <code>https://drive.google.com/file/d/1DemoPogiCert/view</code> &nbsp;|&nbsp; URL Ditolak: <code>https://example.com/fake.pdf</code>'],
      ])}

      ${renderSectionHeading(2, 'URUTAN DEMONSTRASI LANGSUNG (5 BABAK TERSTRUKTUR)')}

      ${renderStageCard({
        title: 'BABAK 1 — Dashboard Kepatuhan Nasional & Follow-Up Multi-Kanal',
        badge: '3 Menit · /dashboard',
        actor: '<code>SUPER_ADMIN</code> (<code>ade@pogi.or.id</code>)',
        input: 'Data live 200 Dokter Sp.OG across 38 Cabang &amp; 38 Provinsi',
        stepsHtml: `
          <ol>
            <li>Masuk via <code>/login</code>, tunjukkan 4 kartu KPI utama: <strong>200 Total Doctors</strong>, <strong>42 Complete (21,0%)</strong>, <strong>158 Incomplete (79,0%)</strong>, dan <strong>41,52% Average Progress</strong>.</li>
            <li>Tunjukkan peta kepatuhan interaktif 38 provinsi, kartu komposisi <strong>KMK 1111/2026</strong> (60–80% / 20–40% / 2–10% / Tidak ada komposisi bebas), serta klik salah satu KPI untuk membuka <strong>KPI Drilldown Modal</strong>.</li>
            <li>Klik <strong>Kirim Follow-Up</strong>, pilih <em>5 Cabang Kepatuhan Terendah</em>, centang WhatsApp + Email, lalu kirim untuk memunculkan tautan langsung <code>wa.me</code> dan status jujur konfigurasi Email SMTP.</li>
          </ol>
        `,
        calloutBody: 'Membuktikan metrik terhitung live dari DB, follow-up menghasilkan rekam kampanye nyata di <code>wa_message_queue</code>, serta status email dilaporkan jujur.',
      })}

      ${renderStageCard({
        title: 'BABAK 2 — Matriks RBAC Dinamis & Isolasi Multi-Tenant Cabang',
        badge: '2,5 Menit · /rbac & /doctors',
        actor: '<code>SUPER_ADMIN</code> &rarr; Sesi <code>ADMIN_CABANG</code> (Jawa Barat)',
        input: '58 izin granular × 5 peran dengan atribut <code>scope_type</code>',
        stepsHtml: `
          <ol>
            <li>Pada <code>/rbac</code>, perlihatkan pengaturan hak akses menu/tombol, pembuatan peran kustom, serta cakupan isolasi (<code>NATIONAL</code>, <code>BRANCH</code>, <code>PIC</code>, <code>SELF</code>).</li>
            <li>Beralih ke akun <code>ADMIN_CABANG</code> (<code>sekretariat.jabar@pogi.or.id</code>): perlihatkan Dashboard &amp; <code>/doctors</code> hanya menampilkan dokter Jawa Barat, serta menu <code>/manage</code> &amp; <code>/rbac</code> hilang otomatis.</li>
            <li>Uji ketik langsung URL <code>/manage</code> pada address bar browser &rarr; sistem menampik dengan halaman <strong><code>HTTP 403 Forbidden</code></strong>.</li>
          </ol>
        `,
        calloutBody: 'Membuktikan keamanan otorisasi bersifat fail-closed pada middleware backend &amp; <code>AccessScopeService</code>, bukan sekadar menyembunyikan tombol CSS.',
      })}

      ${renderStageCard({
        title: 'BABAK 3 — Verifikasi Berkas Drive Ketat & Rekalkulasi Evaluator KMK',
        badge: '3 Menit · /doctor-detail',
        actor: '<code>ADMIN_POGI</code> (<code>sekretariat.pusat@pogi.or.id</code>)',
        input: 'Profil dokter binaan status <code>INCOMPLETE</code>',
        stepsHtml: `
          <ol>
            <li>Buka <code>/doctors</code>, uji kotak pencarian instan (didukung endpoint paginasi <code>GET /api/doctors</code>), dan pilih 1 dokter ke <code>/doctor-detail</code>.</li>
            <li>Klik <strong>Unggah Berkas</strong>, masukkan URL non-Drive (<code>https://example.com/fake.pdf</code>) untuk memperlihatkan penolakan <strong>HTTP 422</strong>; lalu masukkan URL resmi <code>https://drive.google.com/file/d/1DemoPogiCert/view</code>.</li>
            <li>Klik verifikasi kredit &rarr; perlihatkan pembaruan otomatis progress 3 ranah, status dokter, serta pencatatan log audit pada <code>/activity</code>.</li>
          </ol>
        `,
        calloutBody: 'Membuktikan kebijakan Anti-Storage Bloat + validasi domain resmi Drive serta penguncian status <code>COMPLETE</code> berbasis 3 ranah KMK.',
      })}

      ${renderStageCard({
        title: 'BABAK 4 — Alur Multi-SIP (5+2 Tahap) & Surat Rekomendasi PDF Resmi',
        badge: '2,5 Menit · /sip',
        actor: '<code>SUPER_ADMIN</code> / <code>ADMIN_CABANG</code>',
        input: '24 tiket permohonan SIP + slot SIP Utama/Tambahan (maks 3 praktik)',
        stepsHtml: `
          <ol>
            <li>Buka <code>/sip</code>, tunjukkan filter tahapan dan sebaran 24 pengajuan aktif dari tahap <em>Pengajuan</em> hingga <em>SIP Terbit</em>.</li>
            <li>Tunjukkan pengelolaan hingga <strong>3 lokasi SIP aktif</strong> per dokter (PP 28/2024) dan pemilihan target slot mutasi tempat (<code>target_practice_sip_id</code>).</li>
            <li>Buka tombol pratinjau/unduh <strong>Surat Rekomendasi POGI (PDF)</strong> untuk menunjukkan kop surat, tanda tangan digital/nomor surat, dan ringkasan kecukupan SKP.</li>
          </ol>
        `,
        calloutBody: 'Membuktikan pelacakan proses perizinan praktik terintegrasi dengan status kecukupan SKP sebelum surat rekomendasi diterbitkan.',
      })}

      ${renderStageCard({
        title: 'BABAK 5 — Portal Mandiri Dokter, Detektor Defisit, & Consent OTP 6-Digit',
        badge: '3 Menit · /portal/* & /consent-akses/*',
        actor: '<code>DOKTER</code> (<code>dokter.verify@pogi.or.id</code>)',
        input: 'Akun Portal Dokter &amp; Tautan Undangan Consent OTP',
        stepsHtml: `
          <ol>
            <li>Login via <code>/doctor/login</code>, perlihatkan halaman ringkasan progres tahunan (<code>/portal/skp</code>) dan <strong>Detektor Kekurangan SKP</strong> (<code>/portal/deficits</code>) beserta rekomendasi ranah.</li>
            <li>Tunjukkan halaman pengunggahan mandiri (<code>/portal/documents</code>) serta isolasi portal: upaya akses <code>/dashboard</code> langsung memicu <code>403</code>.</li>
            <li>Buka <code>/portal/consent</code> (atau tautan undangan OTP <code>/consent-akses/{token}</code>): jelaskan validasi OTP 6-digit (maks 5 kali percobaan) dan penandatanganan digital PNG langsung di layar.</li>
          </ol>
        `,
        calloutBody: 'Menutup demonstrasi end-to-end dengan membuktikan keterlibatan langsung anggota dokter dan perlindungan data pribadi UU PDP.',
      })}
    `,
  });

  // =========================================================================
  // 08 — SOP TUJUH TAHAPAN OPERASIONAL POGI SKP TRACKER (ULTRA-COMPREHENSIVE)
  // =========================================================================
  const doc08 = wrapDocumentHtml({
    title: '08 — SOP Tujuh Tahapan Operasional Layanan SKP & Rekomendasi SIP POGI',
    docCode: 'SOP-POGI-SKP-001 · Versi 2.0',
    bodyHtml: `
      ${renderLetterhead(logoDataUri)}
      ${renderHeroBanner(
        'STANDAR OPERASIONAL PROSEDUR (SOP) RESMI',
        'TUJUH TAHAPAN OPERASIONAL LAYANAN SKP & REKOMENDASI SIP POGI',
        'Sistem Pemantauan Kecukupan Satuan Kredit Profesi (POGI SKP Tracker) — End-to-End Lifecycle Pembinaan Anggota & Rekomendasi SIP'
      )}

      ${renderSectionHeading(1, 'IDENTITAS & PENGENDALIAN DOKUMEN')}
      ${renderIdentityTable([
        ['Kode Dokumen', '<code>SOP-POGI-SKP-001</code>'],
        ['Versi & Tanggal Berlaku', 'Versi 2.0 · 7 Desember 2026'],
        ['Judul SOP', 'Standar Operasional Prosedur Tujuh Tahapan Operasional Pemantauan Kecukupan SKP &amp; Rekomendasi SIP Anggota POGI'],
        ['Unit Pelaksana', 'Pengurus Pusat POGI, 38 Sekretariat POGI Cabang, Admin PIC Pendamping (<code>ADMIN_POGI</code>), &amp; Anggota Dokter Sp.OG'],
        ['Sistem Informasi Pendukung', 'POGI SKP Tracker (Konsol Nasional B2B, Portal Mandiri Dokter B2C, Gerbang Consent OTP Kemenkes, &amp; Cron Otomasi)'],
        ['Sifat Prosedur', 'Baku &amp; Mengikat — Meliputi seluruh siklus mulai onboarding consent dokter hingga snapshot cutoff bulanan terkunci'],
      ])}

      ${renderSectionHeading(2, 'LANDASAN HUKUM & PARAMETER BAKU SISTEM')}
      <ul class="std">
        <li><strong>KMK RI No. HK.01.07/MENKES/1111/2026</strong> tentang Pedoman Pengelolaan Pemenuhan Kecukupan Satuan Kredit Profesi Bagi Tenaga Medis dan Tenaga Kesehatan (Tabel 1 Dokter Spesialis: Total <strong>160 SKP / 5 Tahun</strong>).</li>
        <li><strong>Peraturan Pemerintah RI No. 28 Tahun 2024</strong> tentang Peraturan Pelaksanaan UU No. 17 Tahun 2023 tentang Kesehatan (Batas maksimal <strong>3 SIP Aktif</strong> per dokter).</li>
        <li><strong>Undang-Undang RI No. 27 Tahun 2022</strong> tentang Pelindungan Data Pribadi (UU PDP) untuk pengelolaan NIK, STR, nomor WhatsApp, serta kredensial Plataran Sehat.</li>
      </ul>

      <div class="kpi-grid-3">
        <div class="param-card">
          <div class="param-label">KOMPOSISI WAJIB KMK 1111/2026</div>
          <ul class="param-list">
            <li><span class="pill pill-teal">PELAYANAN: 60%–80%</span> (96–128 SKP)</li>
            <li><span class="pill pill-blue">PEMBELAJARAN: 20%–40%</span> (32–64 SKP)</li>
            <li><span class="pill pill-amber">PENGABDIAN: 2%–10%</span> (3,2–16 SKP)</li>
            <li>Komposisi Bebas: <strong>0% (Tidak Ada)</strong></li>
          </ul>
        </div>
        <div class="param-card amber">
          <div class="param-label">TARGET SLA &amp; OTOMASI</div>
          <ul class="param-list">
            <li>SLA Verifikasi PIC: <strong>&le; 24 Jam Kerja</strong></li>
            <li>Kapasitas Ideal: <strong>35–40 Dokter / Admin</strong></li>
            <li>Cron Pengingat: <strong>H-7 &amp; H-2</strong> (08:00 WIB)</li>
            <li>Cutoff Terkunci: <strong>Akhir Bulan 23:59 WIB</strong></li>
          </ul>
        </div>
        <div class="param-card navy">
          <div class="param-label">KONTROL MUTU &amp; ANTI-FRAUD</div>
          <ul class="param-list">
            <li>Link Bukti: <strong>HTTPS drive/docs.google.com</strong></li>
            <li>OTP Consent: <strong>6 Digit · Maks 5 Kali</strong></li>
            <li>WA Anti-Ban: <strong>15/mnt · Jitter 1,5–3 dtk</strong></li>
            <li>Maksimal Praktik: <strong>&le; 3 SIP Aktif</strong></li>
          </ul>
        </div>
      </div>

      ${renderSectionHeading(3, 'TUJUAN, RUANG LINGKUP, & PERAN AKTOR')}
      <p>SOP ini menjamin setiap kegiatan SKP, bukti fisik Google Drive, pengesahan verifikator, hingga pengajuan Surat Rekomendasi SIP tercatat pada satu sumber kebenaran tunggal (<em>Single Source of Truth</em>) dengan isolasi peran ketat dan jejak audit SHA-256 yang dapat dipertanggungjawabkan.</p>
      <table class="data-table">
        <thead>
          <tr>
            <th style="width:175px;">Aktor / Peran (<code>role</code>)</th>
            <th>Tanggung Jawab Operasional dalam Tujuh Tahapan</th>
          </tr>
        </thead>
        <tbody>
          <tr><td><strong>Dokter Anggota</strong><br><span class="pill pill-amber">DOKTER (SELF)</span></td><td>Memverifikasi Consent OTP 6-digit &amp; menandatangani surat persetujuan; mengunggah tautan Google Drive bukti kegiatan di Portal Dokter; memantau Detektor Defisit; dan mengajukan permohonan SIP (Baru/Perpanjangan/Mutasi).</td></tr>
          <tr><td><strong>Admin PIC Pendamping</strong><br><span class="pill pill-slate">ADMIN_POGI (PIC)</span></td><td>Mengirim undangan Consent OTP ke WhatsApp dokter; memeriksa keabsahan berkas bukti Drive dokter binaannya (SLA &lt; 24 jam); menyetujui/menolak entri SKP; dan membantu sinkronisasi progres ke Plataran Sehat.</td></tr>
          <tr><td><strong>Admin Cabang POGI</strong><br><span class="pill pill-teal">ADMIN_CABANG (BRANCH)</span></td><td>Memantau kepatuhan dokter khusus cabangnya; menindaklanjuti dokter <code>INCOMPLETE</code>; memproses pengajuan SIP cabang; serta menerbitkan PDF Surat Rekomendasi POGI Cabang.</td></tr>
          <tr><td><strong>Admin Pusat &amp; Pimpinan</strong><br><span class="pill pill-blue">ADMIN_PUSAT</span> &nbsp;<span class="pill pill-purple">SUPER_ADMIN</span></td><td>Memantau Dashboard 38 Cabang; mengonfigurasi RBAC (58 izin) &amp; parameter regulasi; melakukan Auto-Balance beban PIC (&ge; 42 dokter); meninjau laporan cutoff bulanan terkunci; dan menjaga cron otomasi.</td></tr>
        </tbody>
      </table>

      <div class="page-break"></div>
      ${renderSectionHeading(4, 'DIAGRAM ALUR TUJUH TAHAPAN OPERASIONAL (END-TO-END)')}
      <div class="diagram-box">
        <svg viewBox="0 0 720 440" width="100%" height="365" xmlns="http://www.w3.org/2000/svg" font-family="Segoe UI, Arial, sans-serif">
          <defs>
            <marker id="arr2" markerWidth="8" markerHeight="8" refX="6" refY="3" orient="auto">
              <path d="M0,0 L0,6 L6,3 z" fill="#334155"/>
            </marker>
          </defs>
          <!-- Tahap 1 -->
          <rect x="135" y="8" width="450" height="44" rx="6" fill="#0f172a"/>
          <text x="360" y="26" fill="#fbbf24" font-size="9.5" font-weight="800" text-anchor="middle">TAHAP 1: ONBOARDING ANGGOTA &amp; CONSENT AKSES KEMENKES</text>
          <text x="360" y="40" fill="#e2e8f0" font-size="8.2" text-anchor="middle">Tautan Undangan 7 Hari · OTP 6-Digit (Maks 5x) · Signature Pad PNG · Aktivasi Portal</text>
          <line x1="360" y1="52" x2="360" y2="68" stroke="#334155" stroke-width="1.5" marker-end="url(#arr2)"/>

          <!-- Tahap 2 -->
          <rect x="135" y="70" width="450" height="44" rx="6" fill="#0f172a"/>
          <text x="360" y="88" fill="#fbbf24" font-size="9.5" font-weight="800" text-anchor="middle">TAHAP 2: INPUT LOGBOOK &amp; UNGGAH TAUTAN GOOGLE DRIVE</text>
          <text x="360" y="102" fill="#e2e8f0" font-size="8.2" text-anchor="middle">Validasi HTTPS drive.google.com / docs.google.com · Draf (NOT_SUBMITTED) atau SUBMITTED</text>
          <line x1="360" y1="114" x2="360" y2="130" stroke="#334155" stroke-width="1.5" marker-end="url(#arr2)"/>

          <!-- Tahap 3 (3 Jalur Verifikasi) -->
          <rect x="105" y="132" width="510" height="42" rx="6" fill="#134e4a"/>
          <text x="360" y="150" fill="#ffffff" font-size="9.5" font-weight="800" text-anchor="middle">TAHAP 3: VERIFIKASI SUBSTANTIF ADMIN PIC (SLA &le; 24 JAM)</text>
          <text x="360" y="164" fill="#ccfbf1" font-size="8.2" text-anchor="middle">Cek Bukti Fisik Wajib (whereExists doctor_documents) &amp; Rekam Turnaround Time</text>
          <line x1="360" y1="174" x2="360" y2="188" stroke="#334155" stroke-width="1.5"/>
          <line x1="120" y1="188" x2="600" y2="188" stroke="#334155" stroke-width="1.5"/>
          <line x1="120" y1="188" x2="120" y2="202" stroke="#334155" stroke-width="1.5" marker-end="url(#arr2)"/>
          <line x1="360" y1="188" x2="360" y2="202" stroke="#334155" stroke-width="1.5" marker-end="url(#arr2)"/>
          <line x1="600" y1="188" x2="600" y2="202" stroke="#334155" stroke-width="1.5" marker-end="url(#arr2)"/>

          <rect x="18" y="204" width="204" height="54" rx="6" fill="#fff1f2" stroke="#e11d48" stroke-width="1.3"/>
          <text x="120" y="220" fill="#be123c" font-size="8.6" font-weight="800" text-anchor="middle">JALUR A: DITOLAK / REVISI</text>
          <text x="120" y="234" fill="#334155" font-size="7.8" text-anchor="middle">Status: REJECTED + Alasan Jelas</text>
          <text x="120" y="246" fill="#334155" font-size="7.8" text-anchor="middle">Dokter perbaiki URL Drive</text>

          <rect x="258" y="204" width="204" height="54" rx="6" fill="#ecfdf5" stroke="#059669" stroke-width="1.3"/>
          <text x="360" y="220" fill="#065f46" font-size="8.6" font-weight="800" text-anchor="middle">JALUR B: SAH DISETUJUI</text>
          <text x="360" y="234" fill="#334155" font-size="7.8" text-anchor="middle">Status: DONE + Log SLA Detik</text>
          <text x="360" y="246" fill="#334155" font-size="7.8" text-anchor="middle">Masuk Akumulasi KMK</text>

          <rect x="498" y="204" width="204" height="54" rx="6" fill="#fffbeb" stroke="#d97706" stroke-width="1.3"/>
          <text x="600" y="220" fill="#b45309" font-size="8.6" font-weight="800" text-anchor="middle">JALUR C: DRAF MANDIRI</text>
          <text x="600" y="234" fill="#334155" font-size="7.8" text-anchor="middle">Status: NOT_SUBMITTED</text>
          <text x="600" y="246" fill="#334155" font-size="7.8" text-anchor="middle">Tunggu unggah sertifikat</text>

          <line x1="360" y1="258" x2="360" y2="274" stroke="#334155" stroke-width="1.5" marker-end="url(#arr2)"/>

          <!-- Tahap 4 -->
          <rect x="135" y="276" width="450" height="42" rx="6" fill="#f0fdfa" stroke="#16b3ac" stroke-width="1.4"/>
          <text x="360" y="294" fill="#0f766e" font-size="9.3" font-weight="800" text-anchor="middle">TAHAP 4: REKALKULASI KMK 1111/2026 &amp; DETEKTOR DEFISIT</text>
          <text x="360" y="308" fill="#1e293b" font-size="8" text-anchor="middle">Plafon (128 / 64 / 16) · Pending = 0 · Status COMPLETE atau INCOMPLETE</text>
          <line x1="360" y1="318" x2="360" y2="332" stroke="#334155" stroke-width="1.5" marker-end="url(#arr2)"/>

          <!-- Tahap 5 & 6 -->
          <rect x="35" y="334" width="305" height="44" rx="6" fill="#eff6ff" stroke="#2563eb" stroke-width="1.4"/>
          <text x="187" y="352" fill="#1d4ed8" font-size="8.8" font-weight="800" text-anchor="middle">TAHAP 5: FOLLOW-UP WA H-7/H-2 &amp; EMAIL</text>
          <text x="187" y="366" fill="#1e293b" font-size="7.8" text-anchor="middle">Bagi Dokter INCOMPLETE · Jitter 1,5–3s &amp; ShouldQueue</text>

          <rect x="380" y="334" width="305" height="44" rx="6" fill="#ecfdf5" stroke="#059669" stroke-width="1.4"/>
          <text x="532" y="352" fill="#065f46" font-size="8.8" font-weight="800" text-anchor="middle">TAHAP 6: MULTI-SIP (3 LOKASI) &amp; REKOMENDASI PDF</text>
          <text x="532" y="366" fill="#1e293b" font-size="7.8" text-anchor="middle">5 Tahap SIP · Slot target_practice_sip_id · SIP_TERBIT</text>

          <line x1="187" y1="378" x2="187" y2="390" stroke="#334155" stroke-width="1.3"/>
          <line x1="532" y1="378" x2="532" y2="390" stroke="#334155" stroke-width="1.3"/>
          <line x1="187" y1="390" x2="532" y2="390" stroke="#334155" stroke-width="1.3"/>
          <line x1="360" y1="390" x2="360" y2="400" stroke="#334155" stroke-width="1.5" marker-end="url(#arr2)"/>

          <!-- Tahap 7 -->
          <rect x="135" y="401" width="450" height="34" rx="6" fill="#0f172a"/>
          <text x="360" y="416" fill="#fbbf24" font-size="9" font-weight="800" text-anchor="middle">TAHAP 7: CUTOFF BULANAN TERKUNCI (23:59 WIB), SLA &amp; AUDIT</text>
          <text x="360" y="428" fill="#cbd5e1" font-size="7.7" text-anchor="middle">monthly_cutoff_snapshots (is_locked=1) · Skor Tim Admin · Auto-Balance PIC</text>
        </svg>
      </div>

      ${renderSectionHeading(5, 'RINCIAN STANDAR OPERASIONAL PROSEDUR (7 TAHAPAN BAKU)')}

      ${renderStageCard({
        title: 'TAHAP 1 — Onboarding Anggota & Persetujuan Akses Kemenkes (Consent OTP)',
        badge: 'ONBOARDING · /consent-akses',
        actor: '<code>ADMIN_CABANG</code> / <code>ADMIN_POGI</code> &amp; <code>DOKTER</code>',
        input: 'Identitas NPA POGI, Nomor STR, WA aktif (+62), RS Utama, &amp; Periode 5 Tahun SKP',
        stepsHtml: `
          <ol>
            <li>Admin memastikan profil dokter tercatat lengkap beserta penanggung jawab <code>assigned_pic_id</code> dan mengirim tautan undangan Consent (berlaku 7 hari) plus <strong>Kode OTP 6 digit</strong> ke WhatsApp dokter.</li>
            <li>Dokter membuka <code>/consent-akses/{token}</code>, memverifikasi OTP (maksimal 5 percobaan salah), melengkapi alamat &amp; ID kepesertaan Plataran Sehat, lalu membubuhkan tanda tangan digital PNG pada layar.</li>
            <li>Dokter menetapkan kata sandi mandiri Portal Dokter (terpisah dari kredensial terenkripsi Plataran Sehat sesuai aturan UU PDP).</li>
          </ol>
        `,
        calloutBody: 'Rekord tersimpan di <code>doctors</code>, <code>doctor_skp_periods</code>, dan <code>doctor_kemenkes_consents</code> bernomor surat resmi <code>.../POGI-AKSES/...</code>.',
      })}

      ${renderStageCard({
        title: 'TAHAP 2 — Pengumpulan & Pengunggahan Tautan Bukti Google Drive',
        badge: 'UPLOAD · /portal/documents',
        actor: '<code>DOKTER</code> (Mandiri) atau <code>ADMIN_POGI</code> (Pendamping)',
        input: 'Tautan HTTPS resmi <code>drive.google.com</code> / <code>docs.google.com</code> + Ranah KMK &amp; nilai SKP',
        stepsHtml: `
          <ol>
            <li>Dokter mengunggah sertifikat/logbook ke Google Drive pribadinya dan memasukkan URL ke formulir unggah dokumen.</li>
            <li>Sistem menerapkan validasi domain ketat (<code>googleDriveUrlRules</code>), menolak protokol non-HTTPS serta domain eksternal non-Drive.</li>
            <li>Dokter dapat menyimpan sebagai draf (<code>NOT_SUBMITTED</code>) untuk melengkapi unggahan bertahap, atau mengirim langsung (<code>SUBMITTED</code>).</li>
          </ol>
        `,
        calloutBody: 'Entri masuk ke <code>skp_entries</code> dan metadata + checksum SHA-256 tautan tersimpan di <code>doctor_documents</code> tanpa membebani storage server.',
      })}

      ${renderStageCard({
        title: 'TAHAP 3 — Verifikasi Substantif Berkas & Pencatatan SLA Admin PIC',
        badge: 'VERIFIKASI · SLA ≤ 24 JAM',
        actor: '<code>ADMIN_POGI</code> (PIC Binaan)',
        input: 'Antrean entri <code>SUBMITTED</code> &amp; berkas bukti aktif di <code>doctor_documents</code>',
        stepsHtml: `
          <ol>
            <li>Admin PIC membuka antrean pending dokter binaannya, memeriksa keterbukaan URL Google Drive, nama peserta, tanggal kegiatan, dan kesesuaian ranah SKP.</li>
            <li>Sistem mencegah pengesahan apabila dokter tidak memiliki minimal 1 dokumen bukti aktif (guard <code>whereExists doctor_documents</code>).</li>
            <li>PIC mengesahkan (<code>DONE</code>) atau menolak dengan catatan alasan (<code>REJECTED</code>). Sistem langsung menghitung selisih detik verifikasi ke <code>verifier_performance_logs</code>.</li>
          </ol>
        `,
        calloutBody: 'Pembaruan status entri, catatan <code>turnaround_time_seconds</code> untuk skor SLA, dan rekam jejak di <code>audit_logs</code>.',
      })}

      ${renderStageCard({
        title: 'TAHAP 4 — Rekalkulasi Otomatis KMK 1111/2026 & Detektor Kekurangan',
        badge: 'EVALUATOR · SkpEvaluator',
        actor: 'Sistem Otomatis (<code>recalculateDoctorSkpState</code>)',
        input: 'Seluruh entri <code>DONE</code> lintas 3 ranah &amp; parameter aktif <code>skp_regulation_settings</code>',
        stepsHtml: `
          <ol>
            <li>Sistem menjumlahkan kredit <code>DONE</code> per ranah dan menerapkan plafon maksimal: Pelayanan &le; 128, Pembelajaran &le; 64, Pengabdian &le; 16.</li>
            <li>Status dokter menjadi <strong><code>COMPLETE</code></strong> hanya jika pending SKP = 0, setiap ranah mencapai batas minimal (96 / 32 / 3,2), dan total efektif &ge; 160.</li>
            <li>Untuk dokter <code>INCOMPLETE</code>, halaman <code>/portal/deficits</code> menampilkan selisih SKP tiap ranah plus daftar acara ilmiah di <code>/events</code>.</li>
          </ol>
        `,
        calloutBody: 'Pembaruan otomatis <code>doctor_skp_periods</code> &amp; <code>doctors.status</code> secara konsisten tanpa trigger DB yang tidak sinkron.',
      })}

      ${renderStageCard({
        title: 'TAHAP 5 — Follow-Up Proaktif & Otomasi Pengingat H-7 / H-2',
        badge: 'REMINDER · H-7 / H-2',
        actor: 'Cron <code>/api/cron/wa-reminder</code> &amp; <code>ADMIN_PUSAT/CABANG</code>',
        input: 'Daftar dokter <code>INCOMPLETE</code> ber-nomor WA valid + pace kekurangan tahunan',
        stepsHtml: `
          <ol>
            <li>Setiap H-7 dan H-2 akhir bulan pukul 08:00 WIB, cron otomatis menyusun pesan pengingat personal berbasis pace tahunan terplafon KMK dan melewati dokter tanpa nomor WA valid.</li>
            <li>Worker memproses antrean WA maksimal 15 pesan/menit ber-jitter 1.500–3.000 ms, atau melalui tombol <em>Buka WhatsApp</em> di modal Follow-Up Dashboard + email antrean <code>SkpFollowUpReminderMail</code> bila SMTP aktif.</li>
          </ol>
        `,
        calloutBody: 'Rekaman kampanye di <code>wa_blast_campaigns</code>, status antrean di <code>wa_message_queue</code>, &amp; laporan jujur status pengiriman email.',
      })}

      ${renderStageCard({
        title: 'TAHAP 6 — Pengurusan Multi-SIP & Penerbitan Surat Rekomendasi POGI',
        badge: 'SIP 5+2 TAHAP · /sip',
        actor: '<code>DOKTER</code>, <code>ADMIN_CABANG</code>, &amp; <code>ADMIN_POGI</code>',
        input: 'Permohonan <code>BARU</code>/<code>PERPANJANGAN</code>/<code>MUTASI_TEMPAT</code> + slot SIP (maks 3 praktik)',
        stepsHtml: `
          <ol>
            <li>Pemohon memilih slot SIP utama atau tambahan (<code>target_practice_sip_id</code>); sistem menolak pengajuan baru jika dokter sudah memiliki 3 SIP aktif (PP 28/2024).</li>
            <li>Admin memverifikasi kesiapan 160 SKP (<code>CEK_SKP_BERKAS</code>), memajukan ke <code>REKOMENDASI_POGI</code> untuk cetak <strong>PDF Surat Rekomendasi POGI</strong>, lalu melacak <code>PROSES_DINKES_PTSP</code>.</li>
            <li>Saat SIP resmi diterbitkan (<code>SIP_TERBIT</code>), nomor dan tanggal berlaku baru otomatis tersinkron ke slot praktik dokter terkait.</li>
          </ol>
        `,
        calloutBody: 'Tiket <code>sip_applications</code> tuntas, dokumen PDF rekomendasi tercetak rapi, dan profil izin praktik terbarui.',
      })}

      ${renderStageCard({
        title: 'TAHAP 7 — Cutoff Bulanan Terkunci, Audit SLA Tim, & Pelaporan',
        badge: 'CUTOFF 23:59 WIB · /reports',
        actor: 'Cron <code>pogi:monthly-cutoff</code> &amp; Pimpinan POGI',
        input: 'Status akhir bulan seluruh dokter aktif &amp; metrik kinerja PIC',
        stepsHtml: `
          <ol>
            <li>Setiap tanggal akhir bulan pukul 23:59 WIB, cron mengunci potret kepatuhan bulanan nasional &amp; per dokter (<code>monthly_cutoff_snapshots</code> &amp; <code>monthly_doctor_cutoff_details</code>).</li>
            <li>Pimpinan meninjau laporan terisolasi per cabang pada <code>/reports</code> serta skor kinerja admin (35% SLA, 30% Akurasi, 20% Volume, 15% Compliance) di <code>/admin-performance</code>.</li>
          </ol>
        `,
        calloutBody: 'Laporan PDF bulanan permanen, riwayat audit SHA-256 di <code>/activity</code>, serta pemerataan beban PIC melalui fitur Auto-Balance.',
      })}

      ${renderSectionHeading(6, 'MATRIKS RINGKASAN 7 TAHAPAN & INDIKATOR PENGAWASAN')}
      <table class="data-table compact">
        <thead>
          <tr>
            <th class="ctr" style="width:36px;">Tahap</th>
            <th>Nama Tahapan Operasional</th>
            <th>Aktor Utama</th>
            <th>Status / Kode Sistem</th>
            <th>Output &amp; Bukti Terukur</th>
          </tr>
        </thead>
        <tbody>
          <tr><td class="ctr"><strong>1</strong></td><td>Onboarding &amp; Consent OTP</td><td>Admin &amp; Dokter</td><td><code>/consent-akses/{token}</code></td><td>Token 7 hari, OTP 6-digit, tanda tangan PNG, nomor surat POGI</td></tr>
          <tr><td class="ctr"><strong>2</strong></td><td>Unggah Logbook &amp; URL Drive</td><td>Dokter / PIC</td><td><code>NOT_SUBMITTED</code> / <code>SUBMITTED</code></td><td>Validasi HTTPS Drive, checksum SHA-256 tautan</td></tr>
          <tr><td class="ctr"><strong>3</strong></td><td>Verifikasi Substantif &amp; SLA</td><td><code>ADMIN_POGI</code></td><td><code>DONE</code> / <code>REJECTED</code></td><td>Bukti wajib aktif, catatan <code>turnaround_time_seconds</code></td></tr>
          <tr><td class="ctr"><strong>4</strong></td><td>Rekalkulasi KMK &amp; Defisit</td><td>Sistem Evaluator</td><td><code>COMPLETE</code> / <code>INCOMPLETE</code></td><td>Plafon 128/64/16, pending=0, rekomendasi <code>/portal/deficits</code></td></tr>
          <tr><td class="ctr"><strong>5</strong></td><td>Follow-Up WA &amp; Email</td><td>Cron &amp; Pengurus</td><td><code>CRON_H-7</code> / <code>H-2</code></td><td>Antrean WA jitter 1,5–3s, link <code>wa.me</code>, <code>SkpFollowUpReminderMail</code></td></tr>
          <tr><td class="ctr"><strong>6</strong></td><td>Multi-SIP &amp; Rekomendasi PDF</td><td>Cabang / PIC</td><td><code>PENGAJUAN</code> &rarr; <code>SIP_TERBIT</code></td><td>Maks 3 SIP PP 28/2024, PDF Surat Rekomendasi POGI</td></tr>
          <tr><td class="ctr"><strong>7</strong></td><td>Cutoff Terkunci &amp; Audit SLA</td><td>Cron &amp; Pimpinan</td><td><code>is_locked = 1</code></td><td>Snapshot bulanan <code>/reports</code>, skor 4-bobot <code>/admin-performance</code></td></tr>
        </tbody>
      </table>

      ${renderSectionHeading(7, 'LEMBAR PENGESAHAN SOP OPERASIONAL')}
      ${renderApprovalSheet()}
    `,
  });

  // =========================================================================
  // 09 — BUKTI KOORDINASI, SOSIALISASI, & UJI COBA
  // =========================================================================
  const doc09 = wrapDocumentHtml({
    title: '09 — Bukti Koordinasi, Sosialisasi, & Uji Coba Teknis POGI SKP Tracker',
    docCode: 'DOK-POGI-EX-09 · Versi 2.0',
    bodyHtml: `
      ${renderLetterhead(logoDataUri)}
      ${renderHeroBanner(
        'DOKUMEN 09 · PEMBUKTIAN PENGUJIAN OTOMATIS & BERITA ACARA UAT',
        'BUKTI KOORDINASI, SOSIALISASI, & HASIL UJI COBA SISTEM',
        'Rekap Verifikasi Terintegrasi verify.php --ci (113 Test PASS) & Formulir Resmi Berita Acara Koordinasi/UAT'
      )}

      ${renderSectionHeading(1, 'BAGIAN A — BUKTI HASIL UJI TEKNIS OTOMATIS (7 DESEMBER 2026)')}
      <div class="kpi-grid-4">
        <div class="param-card"><div class="param-label">HASIL VERIFY HARNESS</div><div class="param-val">CLEAN PASS</div><ul class="param-list"><li><code>verify.php --ci</code> (0 error)</li></ul></div>
        <div class="param-card navy"><div class="param-label">CAKUPAN TEMPLATE</div><div class="param-val">27 / 27 Views</div><ul class="param-list"><li>0 view tanpa pemilik fitur</li></ul></div>
        <div class="param-card"><div class="param-label">MATRIKS RUTE RBAC</div><div class="param-val">26 / 26 PASS</div><ul class="param-list"><li>Guest, Admin, &amp; Dokter teruji</li></ul></div>
        <div class="param-card amber"><div class="param-label">SUITE PHPUNIT</div><div class="param-val">113 Tests PASS</div><ul class="param-list"><li><strong>1.512 assertions</strong> · 0 skipped</li></ul></div>
      </div>

      <table class="data-table compact">
        <thead>
          <tr>
            <th>Kelompok Pengujian Otomatis</th>
            <th>Berkas Test Utama</th>
            <th>Aspek yang Terbukti Lulus</th>
          </tr>
        </thead>
        <tbody>
          <tr><td><strong>Keamanan RBAC &amp; Multi-Tenant</strong></td><td><code>Prioritas1WorkflowAndScopeTest</code>, <code>AuthAndRbacMiddlewareTest</code>, <code>RbacManagementTest</code></td><td><code>scope_type</code> isolasi cabang/PIC/dokter, blokir <code>403</code>, &amp; mutasi Multi-SIP</td></tr>
          <tr><td><strong>Integritas Alur SKP &amp; SIP</strong></td><td><code>DoctorLiveSyncTest</code>, <code>SipDashboardAndCutoffTest</code>, <code>Fase2WorkflowIntegrityTest</code></td><td>Plafon KMK 1111/2026, guard bukti dokumen, &amp; 5 tahap progres SIP</td></tr>
          <tr><td><strong>Skalabilitas &amp; Performa</strong></td><td><code>Prioritas2ScalabilityAndPerformanceTest</code>, <code>Fase4ScalabilityAndFlexibilityTest</code></td><td><code>CACHE_STORE=database</code>, 0 DDL runtime, paginasi API, &amp; anti-N+1 SQL</td></tr>
          <tr><td><strong>Operasional Email, WA, &amp; Cron</strong></td><td><code>Prioritas3OperationalIntegrationTest</code></td><td>Queue <code>SkpFollowUpReminderMail</code>, skip WA kosong, host Google Drive, <code>CRON_SECRET</code></td></tr>
          <tr><td><strong>UI, Responsif, &amp; WCAG 2.1 AA</strong></td><td><code>Prioritas4UiAndAccessibilityTest</code>, <code>UiAccessibilityAndHeaderScopeTest</code></td><td>Pagination 36px bersama, kartu mobile, label <code>for</code>, <code>aria-label</code>, bahasa ID</td></tr>
        </tbody>
      </table>

      ${renderSectionHeading(2, 'BAGIAN B — FORMULIR BERITA ACARA KOORDINASI, SOSIALISASI, & UAT LAPANGAN')}
      <p style="font-size:8.4pt;"><em>Bagian berikut disiapkan untuk dilengkapi tanda tangan pejabat POGI serta dilampirkan bersama notulensi rapat, daftar hadir, dan foto/tangkapan layar sosialisasi lapangan.</em></p>
      ${renderIdentityTable([
        ['Hari / Tanggal Pelaksanaan', '........................................................................ (diisi saat pelaksanaan sosialisasi / UAT)'],
        ['Media / Lokasi Kegiatan', 'Sekretariat Pengurus Pusat POGI / Pertemuan Daring Cabang'],
        ['Peserta Terundang', 'Pengurus Pusat, Perwakilan Admin Cabang, Admin PIC (<code>ADMIN_POGI</code>), &amp; Perwakilan Anggota Dokter Sp.OG'],
      ])}

      <table class="data-table">
        <thead>
          <tr>
            <th class="ctr" style="width:32px;">No</th>
            <th>Skenario Uji Terima Lapangan (UAT)</th>
            <th>Penguji Lapangan</th>
            <th class="ctr" style="width:110px;">Status (Lulus/Revisi)</th>
            <th style="width:170px;">Paraf Penguji</th>
          </tr>
        </thead>
        <tbody>
          <tr><td class="ctr">1</td><td>Login Pengurus &amp; Pemantauan Dashboard Nasional 38 Cabang</td><td>Perwakilan PP POGI</td><td class="ctr">[ ] Lulus &nbsp; [ ] Revisi</td><td></td></tr>
          <tr><td class="ctr">2</td><td>Isolasi Akses Cabang &amp; Tindak Lanjut Dokter Incomplete</td><td>Perwakilan Admin Cabang</td><td class="ctr">[ ] Lulus &nbsp; [ ] Revisi</td><td></td></tr>
          <tr><td class="ctr">3</td><td>Verifikasi Berkas Google Drive &amp; Skor SLA PIC</td><td>Perwakilan Admin PIC</td><td class="ctr">[ ] Lulus &nbsp; [ ] Revisi</td><td></td></tr>
          <tr><td class="ctr">4</td><td>Pengajuan Multi-SIP &amp; Cetak PDF Rekomendasi POGI</td><td>Admin Cabang / PIC</td><td class="ctr">[ ] Lulus &nbsp; [ ] Revisi</td><td></td></tr>
          <tr><td class="ctr">5</td><td>Tautan Consent OTP 6-Digit, Signature Pad, &amp; Portal Dokter</td><td>Perwakilan Dokter Sp.OG</td><td class="ctr">[ ] Lulus &nbsp; [ ] Revisi</td><td></td></tr>
        </tbody>
      </table>

      <div class="callout-amber">
        <strong>Kelengkapan Lampiran Fisik Bagian B:</strong> &nbsp; [ ] Notulensi Rapat Koordinasi &nbsp; [ ] Daftar Hadir Peserta &nbsp; [ ] Foto / Tangkapan Layar Sesi Sosialisasi &amp; Uji Coba.
      </div>
      ${renderApprovalSheet({ midRole: 'Perwakilan Uji /<br>Admin Cabang POGI', midSub: 'Koordinator Lapangan' })}
    `,
  });

  // =========================================================================
  // 10 — RENCANA KEBERLANJUTAN & PENANGGUNG JAWAB
  // =========================================================================
  const doc10 = wrapDocumentHtml({
    title: '10 — Rencana Keberlanjutan & Penanggung Jawab Sistem POGI SKP Tracker',
    docCode: 'DOK-POGI-EX-10 · Versi 2.0',
    bodyHtml: `
      ${renderLetterhead(logoDataUri)}
      ${renderHeroBanner(
        'DOKUMEN 10 · TATA KELOLA & KEBERLANJUTAN OPERASIONAL',
        'RENCANA KEBERLANJUTAN & PENANGGUNG JAWAB SISTEM',
        'Matriks RACI 5 Peran Resmi POGI, Arsitektur Serverless Efisien, & Jadwal Pemeliharaan Harian–Tahunan'
      )}

      ${renderSectionHeading(1, 'MATRIKS RACI PENANGGUNG JAWAB OPERASIONAL LINTAS 5 PERAN')}
      <table class="data-table">
        <thead>
          <tr>
            <th>Aktivitas Tata Kelola &amp; Operasional Sistem</th>
            <th class="ctr"><code>SUPER_ADMIN</code></th>
            <th class="ctr"><code>ADMIN_PUSAT</code></th>
            <th class="ctr"><code>ADMIN_CABANG</code></th>
            <th class="ctr"><code>ADMIN_POGI</code></th>
            <th class="ctr"><code>DOKTER</code></th>
          </tr>
        </thead>
        <tbody>
          <tr><td>Konfigurasi Matriks RBAC (58 izin) &amp; Manajemen Peran (<code>/rbac</code>)</td><td class="ctr"><strong>R / A</strong></td><td class="ctr">I</td><td class="ctr">—</td><td class="ctr">—</td><td class="ctr">—</td></tr>
          <tr><td>Pemeliharaan Parameter Regulasi KMK &amp; Master Data (<code>/manage</code>)</td><td class="ctr"><strong>A</strong></td><td class="ctr"><strong>R</strong></td><td class="ctr">I</td><td class="ctr">I</td><td class="ctr">I</td></tr>
          <tr><td>Pemantauan Kepatuhan Nasional/Cabang &amp; Follow-Up Dashboard</td><td class="ctr"><strong>A</strong></td><td class="ctr"><strong>R</strong> (Nas)</td><td class="ctr"><strong>R</strong> (Cab)</td><td class="ctr">C</td><td class="ctr">—</td></tr>
          <tr><td>Verifikasi Berkas Drive, Kredit SKP, &amp; SLA 24 Jam</td><td class="ctr">I</td><td class="ctr">C</td><td class="ctr"><strong>R</strong> (Cab)</td><td class="ctr"><strong>R / A</strong> (PIC)</td><td class="ctr">C</td></tr>
          <tr><td>Pengajuan &amp; Penerbitan Rekomendasi SIP 5+2 Tahap (<code>/sip</code>)</td><td class="ctr">I</td><td class="ctr">C</td><td class="ctr"><strong>R / A</strong></td><td class="ctr"><strong>R</strong></td><td class="ctr">C (Pemohon)</td></tr>
          <tr><td>Unggah Mandiri Bukti &amp; Tanda Tangan Consent Kemenkes (<code>/portal/*</code>)</td><td class="ctr">—</td><td class="ctr">—</td><td class="ctr">I</td><td class="ctr">C</td><td class="ctr"><strong>R / A</strong></td></tr>
          <tr><td>Pemeliharaan Cron Otomasi, Rotasi Secret, &amp; Backup Database</td><td class="ctr"><strong>R / A</strong></td><td class="ctr">I</td><td class="ctr">—</td><td class="ctr">—</td><td class="ctr">—</td></tr>
        </tbody>
      </table>
      <p style="font-size:8pt;color:#475569;"><em>Keterangan: <strong>R</strong> = Responsible (Pelaksana Langsung), <strong>A</strong> = Accountable (Penanggung Jawab Akhir), <strong>C</strong> = Consulted, <strong>I</strong> = Informed.</em></p>

      ${renderSectionHeading(2, 'PILAR KEBERLANJUTAN ARSITEKTUR & EFISIENSI BIAYA')}
      <div class="kpi-grid-3">
        <div class="param-card">
          <div class="param-label">SERVERLESS STATELESS</div>
          <ul class="param-list">
            <li>Vercel PHP 8.2 (<code>vercel-php@0.7.4</code>)</li>
            <li><code>SESSION_DRIVER=cookie</code> terenkripsi</li>
            <li><code>CACHE_STORE=database</code> persisten antar request lambda</li>
          </ul>
        </div>
        <div class="param-card navy">
          <div class="param-label">ZERO STORAGE BLOAT</div>
          <ul class="param-list">
            <li>Tidak ada upload PDF biner ke server web</li>
            <li>Bukti memakai URL Google Drive resmi ber-SHA256</li>
            <li>Skalabel &gt; 5.000 dokter via paginasi API</li>
          </ul>
        </div>
        <div class="param-card amber">
          <div class="param-label">VERCEL CRONS OTOMATIS</div>
          <ul class="param-list">
            <li><code>/api/cron/wa-reminder</code> (<code>0 1 * * *</code> UTC)</li>
            <li><code>/api/cron/monthly-cutoff</code> (<code>59 16 28-31 * *</code>)</li>
            <li>Diamankan otorisasi ketat <code>CRON_SECRET</code></li>
          </ul>
        </div>
      </div>

      ${renderSectionHeading(3, 'JADWAL PEMELIHARAAN BERKALA (MAINTENANCE PLAN)')}
      <table class="data-table">
        <thead>
          <tr>
            <th style="width:95px;">Periode</th>
            <th>Tugas Pemeliharaan Operasional &amp; Teknis</th>
            <th>Pelaksana</th>
            <th>Indikator Keberhasilan</th>
          </tr>
        </thead>
        <tbody>
          <tr><td><strong>Harian</strong></td><td>Memantau antrean verifikasi pending, antrean WA/Email, &amp; SLA verifikator</td><td><code>ADMIN_POGI</code> &amp; <code>ADMIN_PUSAT</code></td><td>Rata-rata turnaround time &lt; 24 jam</td></tr>
          <tr><td><strong>Mingguan</strong></td><td>Pemeriksaan jejak audit <code>/activity</code> &amp; status eksekusi cron otomasi</td><td><code>SUPER_ADMIN</code></td><td>Tidak ada error job cron berulang</td></tr>
          <tr><td><strong>Bulanan</strong></td><td>Validasi snapshot cutoff <code>is_locked=1</code>, Auto-Balance PIC &ge; 42 dokter, backup DB</td><td><code>SUPER_ADMIN</code> &amp; <code>ADMIN_PUSAT</code></td><td>Snapshot lengkap &amp; beban tim seimbang</td></tr>
          <tr><td><strong>Per Rilis</strong></td><td>Eksekusi wajib <code>verify-pogi/verify.php --ci</code> &amp; rotasi berkala <code>CRON_SECRET</code></td><td><code>SUPER_ADMIN</code> / Tim TI POGI</td><td><code>VERIFY RESULT: CLEAN PASS</code></td></tr>
        </tbody>
      </table>
      ${renderApprovalSheet()}
    `,
  });

  // =========================================================================
  // 11 — PENJELASAN KEAMANAN & PENGELOLAAN DATA DOKTER (UU PDP)
  // =========================================================================
  const doc11 = wrapDocumentHtml({
    title: '11 — Penjelasan Keamanan Aplikasi & Perlindungan Data Dokter (UU PDP)',
    docCode: 'DOK-POGI-EX-11 · Versi 2.0',
    bodyHtml: `
      ${renderLetterhead(logoDataUri)}
      ${renderHeroBanner(
        'DOKUMEN 11 · ARSITEKTUR KEAMANAN & KEPATUHAN UU PDP',
        'PENJELASAN KEAMANAN APLIKASI & PENGELOLAAN DATA ANGGOTA',
        'Enkripsi NIK & Kredensial Plataran Sehat, Consent OTP Terikat Sesi, Isolasi RBAC Fail-Closed, & Audit SHA-256'
      )}

      ${renderSectionHeading(1, 'ARSITEKTUR KEAMANAN BERLAPIS (DEFENSE IN DEPTH)')}
      <div class="diagram-box">
        <svg viewBox="0 0 720 150" width="100%" height="135" xmlns="http://www.w3.org/2000/svg" font-family="Segoe UI, Arial, sans-serif">
          <rect x="8" y="16" width="165" height="114" rx="6" fill="#0f172a"/>
          <text x="90" y="38" fill="#fbbf24" font-size="8.8" font-weight="800" text-anchor="middle">1. PERIMETER &amp; SESI</text>
          <text x="90" y="58" fill="#ffffff" font-size="8" text-anchor="middle">• HTTPS + TrustProxies</text>
          <text x="90" y="74" fill="#ffffff" font-size="8" text-anchor="middle">• Cookie Session Encrypted</text>
          <text x="90" y="90" fill="#ffffff" font-size="8" text-anchor="middle">• CSRF Token Web Routes</text>
          <text x="90" y="106" fill="#ffffff" font-size="8" text-anchor="middle">• throttle:15,1 Login &amp; OTP</text>
          <text x="90" y="120" fill="#94a3b8" font-size="7.5" text-anchor="middle">CRON_SECRET fail-closed 401</text>

          <rect x="188" y="16" width="170" height="114" rx="6" fill="#134e4a"/>
          <text x="273" y="38" fill="#99f6e4" font-size="8.8" font-weight="800" text-anchor="middle">2. OTORISASI &amp; SCOPE</text>
          <text x="273" y="58" fill="#ffffff" font-size="8" text-anchor="middle">• Middleware auth + active</text>
          <text x="273" y="74" fill="#ffffff" font-size="8" text-anchor="middle">• RBAC Matriks 58 Izin</text>
          <text x="273" y="90" fill="#ffffff" font-size="8" text-anchor="middle">• AccessScopeService:</text>
          <text x="273" y="106" fill="#ccfbf1" font-size="7.6" text-anchor="middle">NATIONAL / BRANCH / PIC / SELF</text>
          <text x="273" y="120" fill="#99f6e4" font-size="7.5" text-anchor="middle">Default Fail-Closed → SELF</text>

          <rect x="373" y="16" width="168" height="114" rx="6" fill="#fffbeb" stroke="#d97706" stroke-width="1.3"/>
          <text x="457" y="38" fill="#b45309" font-size="8.8" font-weight="800" text-anchor="middle">3. DATA &amp; UU PDP</text>
          <text x="457" y="58" fill="#1e293b" font-size="8" text-anchor="middle">• NIK Encrypted + HMAC Hash</text>
          <text x="457" y="74" fill="#1e293b" font-size="8" text-anchor="middle">• Password Hash::make()</text>
          <text x="457" y="90" fill="#1e293b" font-size="8" text-anchor="middle">• Kredensial LMS Crypt::encrypt</text>
          <text x="457" y="106" fill="#1e293b" font-size="8" text-anchor="middle">• Consent OTP 6-Digit (5x)</text>
          <text x="457" y="120" fill="#78350f" font-size="7.5" text-anchor="middle">Tanda tangan PNG ≤ 512 KB</text>

          <rect x="556" y="16" width="156" height="114" rx="6" fill="#f0fdfa" stroke="#16b3ac" stroke-width="1.3"/>
          <text x="634" y="38" fill="#0f766e" font-size="8.8" font-weight="800" text-anchor="middle">4. DOKUMEN &amp; AUDIT</text>
          <text x="634" y="58" fill="#1e293b" font-size="8" text-anchor="middle">• Only HTTPS drive/docs</text>
          <text x="634" y="74" fill="#1e293b" font-size="8" text-anchor="middle">• Zero Binary File Upload</text>
          <text x="634" y="90" fill="#1e293b" font-size="8" text-anchor="middle">• Verifikasi butuh bukti ada</text>
          <text x="634" y="106" fill="#1e293b" font-size="8" text-anchor="middle">• XSS Guard pogiEscapeHtml</text>
          <text x="634" y="120" fill="#0f766e" font-size="7.5" text-anchor="middle">Audit Log SHA-256 + IP/UA</text>
        </svg>
      </div>

      ${renderSectionHeading(2, 'RINCIAN PENGAMANAN ASET DATA PRIBADI (UU NO. 27 TAHUN 2022)')}
      <table class="data-table">
        <thead>
          <tr>
            <th>Jenis Data / Titik Rawan</th>
            <th>Mekanisme Pengamanan Aktual di Kode</th>
            <th>Dampak Pencegahan Risiko</th>
          </tr>
        </thead>
        <tbody>
          <tr><td><strong>NIK Dokter (<code>doctors</code>)</strong></td><td>Kolom <code>nik_encrypted</code> + indeks <code>nik_hash</code> deterministik (HMAC/SHA-256)</td><td>Pencarian cepat tanpa membocorkan NIK mentah pada indeks atau log kueri</td></tr>
          <tr><td><strong>Akun Portal vs Akun LMS Kemenkes</strong></td><td>Password Portal di-hash satu arah (<code>Hash::make</code>); kredensial Plataran Sehat dienkripsi simetris via <code>Crypt::encryptString()</code></td><td>Pemisahan penuh (Prioritas 1): pencabutan consent tidak merusak login Portal anggota</td></tr>
          <tr><td><strong>Surat Persetujuan Digital &amp; OTP</strong></td><td>Token acak ter-hash (7 hari), OTP 6-digit terikat sesi (24 jam, maks 5 salah), batas rate 15/menit, &amp; validasi tanda tangan PNG 100B–512KB</td><td>Mencegah pembajakan tautan persetujuan serta memblokir injeksi payload gambar berbahaya</td></tr>
          <tr><td><strong>Isolasi Data Cabang &amp; PIC</strong></td><td><code>AccessScopeService</code> menerapkan filter <code>branch_id</code> / <code>assigned_pic_id</code> / <code>user_id</code> pada seluruh endpoint &amp; notifikasi lonceng</td><td>Menutup kebocoran data lintas cabang maupun lintas peran kustom (HTTP <code>403</code>)</td></tr>
          <tr><td><strong>Integritas Tautan Bukti SKP</strong></td><td><code>DoctorController::googleDriveUrlRules()</code> mewajibkan <code>https://</code> dan host <code>drive.google.com</code> atau <code>docs.google.com</code> + path valid</td><td>Mencegah tautan phishing eksternal &amp; meniadakan risiko unggahan malware biner ke server</td></tr>
          <tr><td><strong>Endpoint Otomasi Vercel Cron</strong></td><td><code>CronController::authorizeCron()</code> memvalidasi <code>hash_equals()</code> terhadap <code>CRON_SECRET</code> secara fail-closed</td><td>Mencegah pihak luar memicu pengiriman blast WA atau snapshot cutoff tanpa otorisasi (HTTP <code>401</code>)</td></tr>
        </tbody>
      </table>

      ${renderSectionHeading(3, 'MEKANISME JEJAK AUDIT KRONOLOGIS & RESPONS INSIDEN')}
      <div class="stage-card avoid-break">
        <div class="stage-head">
          <div class="stage-title">PROSEDUR AUDIT FORENSIK &amp; PENANGANAN INSIDEN AKSES</div>
          <div class="stage-tag">AUDIT TRAIL SHA-256</div>
        </div>
        <div class="stage-body stage-steps">
          <ol>
            <li><strong>Pencatatan Otomatis <code>audit_logs</code>:</strong> Setiap mutasi sensitif (verifikasi SKP, persetujuan/pencabutan consent, mutasi PIC, perubahan matriks RBAC, pengajuan SIP, hingga follow-up dashboard) merekam aktor, aksi, <code>old_values</code>/<code>new_values</code>, IP, User-Agent, dan stempel waktu.</li>
            <li><strong>Pencabutan Consent &amp; Blokir Akun Instan:</strong> Bila terjadi pergantian pengurus atau dugaan kebocoran kredensial, <code>SUPER_ADMIN</code> dapat menonaktifkan akun (<code>is_active = false</code>, ditegakkan middleware <code>ActiveUserOnly</code> pada setiap request) dan dokter dapat mencabut consent Kemenkes kapan saja via <code>/portal/consent</code>.</li>
            <li><strong>Rotasi Kunci &amp; Rahasia Lingkungan:</strong> Kunci <code>CRON_SECRET</code>, <code>WHATSAPP_GATEWAY_TOKEN</code>, dan <code>MAIL_PASSWORD</code> tersimpan sebagai environment variable terenkripsi di platform produksi tanpa pernah masuk ke repositori kode sumber.</li>
          </ol>
          <div class="callout-amber">
            <strong>Verifikasi Penguji:</strong> Bukti penegakan RBAC lintas 5 peran, penolakan 401 cron tanpa token, dan validasi ketat host Google Drive dapat diperiksa langsung pada berkas uji otomatis <code>Prioritas1WorkflowAndScopeTest</code> &amp; <code>Prioritas3OperationalIntegrationTest</code>.
          </div>
        </div>
      </div>
      ${renderApprovalSheet()}
    `,
  });

  // =========================================================================
  // 12 — BATASAN PROYEK & REKOMENDASI PENGEMBANGAN
  // =========================================================================
  const doc12 = wrapDocumentHtml({
    title: '12 — Batasan Proyek Saat Ini & Rekomendasi Pengembangan Lanjutan',
    docCode: 'DOK-POGI-EX-12 · Versi 2.0',
    bodyHtml: `
      ${renderLetterhead(logoDataUri)}
      ${renderHeroBanner(
        'DOKUMEN 12 · TRANSPARANSI BATASAN & PETA JALAN PENGEMBANGAN',
        'BATASAN PROYEK SAAT INI & REKOMENDASI PENGEMBANGAN LANJUTAN',
        'Evaluasi Objektif Batas Ruang Lingkup Sistem Versi Berjalan & Rencana Evolusi Arsitektur Tahap Berikutnya'
      )}

      ${renderSectionHeading(1, 'BATASAN PROYEK SAAT INI (CURRENT SCOPE BOUNDARIES)')}
      <table class="data-table">
        <thead>
          <tr>
            <th class="ctr" style="width:32px;">No</th>
            <th>Aspek / Batasan Sistem Saat Ini</th>
            <th>Penjelasan Teknis &amp; Kondisi Aktual</th>
            <th>Solusi Mitigasi Operasional Saat Ini</th>
          </tr>
        </thead>
        <tbody>
          <tr><td class="ctr">1</td><td><strong>Gateway WhatsApp API Pihak Ketiga</strong></td><td>Pengiriman otomatis penuh via cron memerlukan kredensial berlangganan <code>WHATSAPP_GATEWAY_URL</code> eksternal.</td><td>Antrean berstatus jujur <code>PENDING_MANUAL_WA</code> &amp; modal Dashboard langsung menyiapkan tombol kirim <code>wa.me</code>.</td></tr>
          <tr><td class="ctr">2</td><td><strong>Konfigurasi SMTP / Layanan Email Produksi</strong></td><td><code>SkpFollowUpReminderMail</code> siap antre (<code>ShouldQueue</code>), namun email tidak terkirim keluar bila driver env masih <code>log</code>.</td><td>Aplikasi melaporkan jujur <code>email_configured: false</code> (<code>SKIPPED_UNCONFIGURED</code>) tanpa klaim terkirim semu.</td></tr>
          <tr><td class="ctr">3</td><td><strong>Integrasi SATUSEHAT SDMK / Plataran Sehat</strong></td><td>Belum tersedianya API publik terbuka dua arah dari Kementerian Kesehatan RI untuk organisasi profesi.</td><td>Penyelarasan dilakukan secara asistif oleh Admin PIC menggunakan Surat Persetujuan Consent OTP dokter.</td></tr>
          <tr><td class="ctr">4</td><td><strong>Penyimpanan Bukti Berbasis URL Google Drive</strong></td><td>Aplikasi tidak menyimpan PDF biner langsung demi efisiensi serverless; keterbukaan file bergantung pada izin link Drive dokter.</td><td>Validasi ketat host <code>drive/docs.google.com</code> + pemeriksaan fisik wajib oleh PIC sebelum klik verifikasi (<code>DONE</code>).</td></tr>
          <tr><td class="ctr">5</td><td><strong>Profil Regulasi SKP Aktif Masih Tunggal (Sp.OG)</strong></td><td><code>skp_regulation_settings</code> saat ini menyimpan 1 profil aktif KMK 1111/2026 Dokter Spesialis (160 SKP / 5 tahun).</td><td>Nilai parameter sudah dinamis di <code>/manage</code> sehingga perubahan angka Sp.OG tidak memerlukan perubahan kode.</td></tr>
          <tr><td class="ctr">6</td><td><strong>Kompilasi CSS Tailwind Menggunakan Play CDN</strong></td><td>Layout konsol utama masih memuat runtime <code>cdn.tailwindcss.com</code> untuk mengakomodasi class dinamis template JS.</td><td>Halaman login dilindungi <code>login-fallback.css</code> &amp; aset inti memakai <code>public/css/style.css</code> terkompilasi lokal.</td></tr>
        </tbody>
      </table>

      ${renderSectionHeading(2, 'REKOMENDASI PENGEMBANGAN LANJUTAN (ROADMAP FASE BERIKUTNYA)')}
      <div class="stage-card avoid-break">
        <div class="stage-head">
          <div class="stage-title">RENCANA PENGEMBANGAN JANGKA MENENGAH &amp; PANJANG POGI SKP TRACKER</div>
          <div class="stage-tag">ROADMAP 5 INISIATIF</div>
        </div>
        <div class="stage-body stage-steps">
          <ol>
            <li><strong>Aktivasi WhatsApp Business API Resmi &amp; Email Transaksional <code>@pogi.or.id</code>:</strong> Menghubungkan penyedia WA API ber-webhook (<code>DELIVERED</code>/<code>READ</code>) serta layanan SMTP/Resend/SES ber-SPF &amp; DKIM pada environment produksi.</li>
            <li><strong>Dukungan Regulasi Multi-Tier (<code>SPESIALIS</code>, <code>SUBSPESIALIS</code>, <code>PPDS</code>):</strong> Menambahkan atribut <code>tier_code</code> pada <code>skp_regulation_settings</code> dan profil dokter agar sistem otomatis memilih target kredit sesuai jenjang kompetensi anggota.</li>
            <li><strong>Monitor Ketersediaan Tautan Google Drive Otomatis:</strong> Penjadwalan berkala untuk mendeteksi tautan Drive anggota yang berubah menjadi privat / 404 agar PIC mendapat peringatan dini sebelum cutoff bulanan.</li>
            <li><strong>Migrasi Penuh CSS Statis via Vite (<code>@tailwindcss/vite</code>):</strong> Menghilangkan runtime CDN Tailwind guna mempercepat rendering awal pada perangkat seluler di rumah sakit daerah dengan koneksi terbatas.</li>
            <li><strong>Konektor API Resmi Kemenkes RI (Apabila Tersedia):</strong> Membangun adaptor sinkronisasi otomatis pada layer <code>app/Infrastructure/</code> begitu Kementerian Kesehatan membuka endpoint mitra organisasi profesi.</li>
          </ol>
          <div class="callout-amber">
            <strong>Penutup untuk Penguji:</strong> Seluruh arsitektur Clean/Domain Service (<code>SkpEvaluator</code>, <code>AccessScopeService</code>, <code>RbacService</code>) sudah dibangun modular sehingga kelima pengembangan lanjutan di atas dapat ditambahkan secara bertahap tanpa merombak inti basis data maupun alur kerja berjalan.
          </div>
        </div>
      </div>

      ${renderApprovalSheet()}
    `,
  });

  return [
    ['07-naskah-demonstrasi-langsung-aplikasi-pogi', doc07],
    ['08-sop-tujuh-tahapan-operasional-pogi', doc08],
    ['09-bukti-koordinasi-sosialisasi-dan-uji-coba', doc09],
    ['10-rencana-keberlanjutan-dan-penanggung-jawab', doc10],
    ['11-penjelasan-keamanan-dan-perlindungan-data-dokter', doc11],
    ['12-batasan-proyek-dan-rekomendasi-pengembangan', doc12],
  ];
}
