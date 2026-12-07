import fs from 'node:fs';
import path from 'node:path';

export function loadLogoDataUri(repoRoot) {
  const logoPath = path.join(repoRoot, 'pogi-backend', 'public', 'logo.png');
  if (!fs.existsSync(logoPath)) return '';
  const b64 = fs.readFileSync(logoPath).toString('base64');
  return `data:image/png;base64,${b64}`;
}

export function esc(val) {
  return String(val ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

export function parseCsv(filePath) {
  let raw = fs.readFileSync(filePath, 'utf8').replace(/^\uFEFF/, '');
  const rows = [];
  let row = [];
  let field = '';
  let inQuotes = false;

  for (let i = 0; i < raw.length; i++) {
    const c = raw[i];
    if (inQuotes) {
      if (c === '"' && raw[i + 1] === '"') {
        field += '"';
        i++;
      } else if (c === '"') {
        inQuotes = false;
      } else {
        field += c;
      }
    } else if (c === '"') {
      inQuotes = true;
    } else if (c === ',') {
      row.push(field);
      field = '';
    } else if (c === '\n') {
      row.push(field.replace(/\r$/, ''));
      rows.push(row);
      row = [];
      field = '';
    } else {
      field += c;
    }
  }
  if (field.length > 0 || row.length > 0) {
    row.push(field.replace(/\r$/, ''));
    rows.push(row);
  }
  if (rows.length === 0) return [];
  const headers = rows[0];
  return rows.slice(1).filter(r => r.some(x => x !== '')).map(r => {
    const obj = {};
    headers.forEach((h, idx) => { obj[h] = r[idx] ?? ''; });
    return obj;
  });
}

export function renderLetterhead(logoDataUri, subOrg = 'Pengurus Pusat · Sekretariat Nasional POGI SKP & SIP Tracker') {
  return `
    <header class="letterhead">
      <div class="lh-logo">
        ${logoDataUri ? `<img src="${logoDataUri}" alt="Logo POGI" />` : ''}
      </div>
      <div class="lh-text">
        <div class="lh-sup">ORGANISASI PROFESI DOKTER SPESIALIS OBSTETRI &amp; GINEKOLOGI</div>
        <div class="lh-org">PERKUMPULAN OBSTETRI DAN GINEKOLOGI INDONESIA (POGI)</div>
        <div class="lh-sub">${esc(subOrg)}</div>
      </div>
    </header>
  `;
}

export function renderHeroBanner(kicker, title, subtitle) {
  return `
    <section class="hero-banner">
      <div class="hero-stripe"></div>
      <div class="hero-inner">
        <div class="hero-kicker">${esc(kicker)}</div>
        <h1 class="hero-title">${esc(title)}</h1>
        <p class="hero-sub">${esc(subtitle)}</p>
      </div>
    </section>
  `;
}

export function renderSectionHeading(num, title) {
  return `
    <div class="sec-head">
      <span class="sec-num">${esc(num)}</span>
      <h2 class="sec-title">${esc(title)}</h2>
    </div>
  `;
}

export function renderIdentityTable(rows) {
  return `
    <table class="id-table">
      <tbody>
        ${rows.map(([k, v]) => `
          <tr>
            <th>${esc(k)}</th>
            <td>${v}</td>
          </tr>
        `).join('')}
      </tbody>
    </table>
  `;
}

export function renderStageCard({ badge, tag, title, actor, input, stepsHtml, calloutTitle, calloutBody }) {
  return `
    <article class="stage-card avoid-break">
      <div class="stage-head">
        <div class="stage-title">${esc(title)}</div>
        <div class="stage-tag">${esc(badge || tag || '')}</div>
      </div>
      <div class="stage-body">
        <div class="meta-pair">
          <div class="meta-box"><strong>Pelaksana:</strong> ${actor}</div>
          <div class="meta-box"><strong>Input:</strong> ${input}</div>
        </div>
        <div class="stage-steps">${stepsHtml}</div>
        ${calloutBody ? `
          <div class="callout-amber">
            <strong>${esc(calloutTitle || 'Output & Bukti Penguji')}:</strong> ${calloutBody}
          </div>
        ` : ''}
      </div>
    </article>
  `;
}

export function renderApprovalSheet({ leftTitle = 'Disusun Oleh,', leftRole = 'Tim Teknis / Pengembang<br>POGI SKP Tracker', leftSub = 'Penanggung Jawab Teknis', midTitle = 'Diperiksa Oleh,', midRole = 'Sekretariat Pusat /<br>Koordinator Verifikator', midSub = 'Koordinator Admin POGI', rightTitle = 'Disahkan Oleh,', rightRole = 'Pimpinan Organisasi', rightSub = 'Ketua / Pengurus Pusat POGI', cityDate = 'Jakarta, 7 Desember 2026' } = {}) {
  return `
    <section class="approval-grid avoid-break">
      <div class="app-box">
        <div class="app-head">${esc(leftTitle)}<br><strong>${leftRole}</strong></div>
        <div class="app-line"></div>
        <div class="app-name">${esc(leftSub)}</div>
        <div class="app-date">${esc(cityDate)}</div>
      </div>
      <div class="app-box">
        <div class="app-head">${esc(midTitle)}<br><strong>${midRole}</strong></div>
        <div class="app-line"></div>
        <div class="app-name">${esc(midSub)}</div>
        <div class="app-date">${esc(cityDate)}</div>
      </div>
      <div class="app-box">
        <div class="app-head">${esc(rightTitle)}<br><strong>${rightRole}</strong></div>
        <div class="app-line"></div>
        <div class="app-name">${esc(rightSub)}</div>
        <div class="app-date">${esc(cityDate)}</div>
      </div>
    </section>
  `;
}

export function wrapDocumentHtml({ title, bodyHtml, docCode = '' }) {
  return `<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <title>${esc(title)}</title>
  <style>
    @page {
      size: A4;
      margin: 13mm 13mm 15mm 13mm;
    }
    * {
      box-sizing: border-box;
      -webkit-print-color-adjust: exact !important;
      print-color-adjust: exact !important;
    }
    body {
      margin: 0;
      padding: 0;
      font-family: "Segoe UI", "Inter", system-ui, -apple-system, Arial, sans-serif;
      color: #1e293b;
      font-size: 9.6pt;
      line-height: 1.48;
      background: #ffffff;
    }
    .doc-footer-note {
      margin-top: 14px;
      padding-top: 6px;
      border-top: 1px solid #cbd5e1;
      font-size: 7.8pt;
      color: #64748b;
      display: flex;
      justify-content: space-between;
    }
    /* Letterhead */
    .letterhead {
      display: flex;
      align-items: center;
      gap: 14px;
      padding-bottom: 10px;
      border-bottom: 2.5px solid #0f172a;
      margin-bottom: 12px;
      position: relative;
    }
    .letterhead::after {
      content: "";
      position: absolute;
      left: 0;
      right: 0;
      bottom: -5px;
      height: 1px;
      background: #16b3ac;
    }
    .lh-logo img {
      width: 56px;
      height: 56px;
      object-fit: contain;
      display: block;
    }
    .lh-text {
      flex: 1;
      text-align: center;
      padding-right: 40px;
    }
    .lh-sup {
      font-size: 8.5pt;
      font-weight: 700;
      letter-spacing: 0.08em;
      color: #0f766e;
    }
    .lh-org {
      font-size: 13pt;
      font-weight: 800;
      color: #0f172a;
      letter-spacing: 0.02em;
      margin: 1px 0 2px;
    }
    .lh-sub {
      font-size: 8.2pt;
      color: #475569;
      font-weight: 500;
    }

    /* Hero Banner */
    .hero-banner {
      background: linear-gradient(135deg, #0f172a 0%, #134e4a 100%);
      border-radius: 8px;
      overflow: hidden;
      margin-bottom: 14px;
      color: #ffffff;
      box-shadow: 0 2px 8px rgba(15, 23, 42, 0.12);
    }
    .hero-stripe {
      height: 4px;
      background: linear-gradient(90deg, #16b3ac 0%, #f59e0b 100%);
    }
    .hero-inner {
      padding: 13px 18px 14px;
      text-align: center;
    }
    .hero-kicker {
      font-size: 8pt;
      font-weight: 800;
      letter-spacing: 0.1em;
      color: #fbbf24;
      text-transform: uppercase;
      margin-bottom: 4px;
    }
    .hero-title {
      font-size: 14pt;
      font-weight: 900;
      margin: 0 0 4px;
      letter-spacing: 0.02em;
      text-transform: uppercase;
    }
    .hero-sub {
      margin: 0;
      font-size: 8.8pt;
      color: #cbd5e1;
    }

    /* Section Head */
    .sec-head {
      display: flex;
      align-items: center;
      gap: 8px;
      margin: 14px 0 8px;
      padding-bottom: 4px;
      border-bottom: 1.5px solid #e2e8f0;
      break-after: avoid;
      page-break-after: avoid;
    }
    .sec-num {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 20px;
      height: 20px;
      padding: 0 5px;
      background: #0f172a;
      color: #ffffff;
      font-size: 8.5pt;
      font-weight: 800;
      border-radius: 4px;
    }
    .sec-title {
      margin: 0;
      font-size: 10.5pt;
      font-weight: 800;
      color: #0f172a;
      text-transform: uppercase;
      letter-spacing: 0.02em;
    }

    /* Tables */
    table {
      width: 100%;
      border-collapse: collapse;
      margin: 6px 0 10px;
      font-size: 8.6pt;
    }
    .id-table th {
      width: 28%;
      background: #f8fafc;
      color: #0f172a;
      font-weight: 700;
      text-align: left;
      padding: 6px 9px;
      border: 1px solid #cbd5e1;
      vertical-align: top;
    }
    .id-table td {
      padding: 6px 9px;
      border: 1px solid #cbd5e1;
      color: #334155;
      vertical-align: top;
    }
    .data-table th {
      background: #0f172a;
      color: #ffffff;
      font-weight: 700;
      text-align: left;
      padding: 6.5px 8px;
      border: 1px solid #0f172a;
      font-size: 8.2pt;
    }
    .data-table td {
      padding: 5.5px 8px;
      border: 1px solid #cbd5e1;
      vertical-align: top;
      color: #1e293b;
    }
    .data-table tr:nth-child(even) td {
      background: #f8fafc;
    }
    .data-table.compact td, .data-table.compact th {
      padding: 4px 6px;
      font-size: 7.6pt;
    }
    .num { text-align: right !important; font-variant-numeric: tabular-nums; }
    .ctr { text-align: center !important; }

    /* Param 3-cards */
    .kpi-grid-3 {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 9px;
      margin: 8px 0 10px;
    }
    .kpi-grid-4 {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 8px;
      margin: 8px 0 10px;
    }
    .param-card {
      border: 1px solid #cbd5e1;
      border-top: 3px solid #16b3ac;
      border-radius: 6px;
      background: #f8fafc;
      padding: 8px 10px;
      break-inside: avoid;
    }
    .param-card.amber { border-top-color: #d97706; }
    .param-card.navy { border-top-color: #0f172a; }
    .param-label {
      font-size: 7.4pt;
      font-weight: 800;
      color: #475569;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      margin-bottom: 5px;
    }
    .param-val {
      font-size: 13pt;
      font-weight: 900;
      color: #0f172a;
      margin-bottom: 3px;
    }
    .param-list {
      margin: 0;
      padding: 0;
      list-style: none;
      font-size: 8pt;
      color: #334155;
    }
    .param-list li {
      margin: 2px 0;
    }

    /* Pills & Badges */
    .pill {
      display: inline-block;
      padding: 1.5px 6px;
      border-radius: 4px;
      font-size: 7.3pt;
      font-weight: 800;
      font-family: "Consolas", "Courier New", monospace;
    }
    .pill-teal { background: #ccfbf1; color: #0f766e; border: 1px solid #99f6e4; }
    .pill-blue { background: #dbeafe; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .pill-amber { background: #fef3c7; color: #b45309; border: 1px solid #fde68a; }
    .pill-rose { background: #ffe4e6; color: #be123c; border: 1px solid #fecdd3; }
    .pill-slate { background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; }
    .pill-purple { background: #f3e8ff; color: #6b21a8; border: 1px solid #e9d5ff; }
    code {
      font-family: "Consolas", "Courier New", monospace;
      font-size: 8pt;
      background: #f1f5f9;
      padding: 1px 4px;
      border-radius: 3px;
      color: #0f172a;
    }

    /* Callouts */
    .callout-teal {
      background: #f0fdfa;
      border: 1px solid #99f6e4;
      border-left: 4px solid #16b3ac;
      border-radius: 6px;
      padding: 8px 11px;
      font-size: 8.6pt;
      margin: 8px 0;
      break-inside: avoid;
    }
    .callout-amber {
      background: #fffbeb;
      border: 1px solid #fde68a;
      border-left: 4px solid #d97706;
      border-radius: 6px;
      padding: 7px 10px;
      font-size: 8.4pt;
      color: #78350f;
      margin-top: 8px;
      break-inside: avoid;
    }
    .formula-box {
      background: #f8fafc;
      border: 1px solid #cbd5e1;
      border-left: 4px solid #0f172a;
      border-radius: 6px;
      padding: 8px 11px;
      margin: 6px 0 10px;
      font-family: "Consolas", "Courier New", monospace;
      font-size: 8.5pt;
      color: #0f172a;
      break-inside: avoid;
    }

    /* Stage Cards (matching attached PDF style) */
    .stage-card {
      border: 1px solid #cbd5e1;
      border-radius: 7px;
      overflow: hidden;
      margin: 10px 0;
      background: #ffffff;
    }
    .stage-head {
      background: #0f172a;
      color: #ffffff;
      padding: 7px 12px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 10px;
    }
    .stage-title {
      font-size: 9.4pt;
      font-weight: 800;
    }
    .stage-tag {
      background: rgba(22, 179, 172, 0.22);
      border: 1px solid rgba(94, 234, 212, 0.5);
      color: #99f6e4;
      font-family: "Consolas", monospace;
      font-size: 7.4pt;
      font-weight: 700;
      padding: 2px 7px;
      border-radius: 4px;
      white-space: nowrap;
    }
    .stage-body {
      padding: 9px 12px 10px;
    }
    .meta-pair {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 8px;
      margin-bottom: 7px;
    }
    .meta-box {
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 5px;
      padding: 5px 8px;
      font-size: 8.1pt;
      color: #334155;
    }
    .stage-steps ol, .stage-steps ul {
      margin: 4px 0 0 18px;
      padding: 0;
    }
    .stage-steps li {
      margin-bottom: 4px;
      font-size: 8.7pt;
    }

    /* Flowchart container */
    .diagram-box {
      border: 1px solid #cbd5e1;
      border-radius: 8px;
      background: #f8fafc;
      padding: 10px;
      margin: 8px 0 12px;
      text-align: center;
      break-inside: avoid;
    }

    /* Approval Sheet */
    .approval-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 12px;
      margin-top: 12px;
    }
    .app-box {
      border: 1px solid #cbd5e1;
      border-radius: 7px;
      padding: 10px 10px 11px;
      text-align: center;
      background: #ffffff;
    }
    .app-head {
      font-size: 8.2pt;
      color: #1e293b;
      min-height: 36px;
    }
    .app-line {
      height: 44px;
      border-bottom: 1px solid #334155;
      margin: 6px 10px 6px;
    }
    .app-name {
      font-size: 8.3pt;
      font-weight: 800;
      color: #0f172a;
    }
    .app-date {
      font-size: 7.5pt;
      color: #64748b;
      margin-top: 2px;
    }

    p { margin: 4px 0 7px; }
    ul.std, ol.std { margin: 4px 0 8px 18px; padding: 0; }
    ul.std li, ol.std li { margin-bottom: 3.5px; }
    .avoid-break { break-inside: avoid; page-break-inside: avoid; }
    .page-break { page-break-before: always; break-before: page; }
  </style>
</head>
<body>
  ${bodyHtml}
  <div class="doc-footer-note">
    <span>POGI SKP Tracker · Dokumen Resmi Persiapan Evaluasi &amp; Uji Penguji</span>
    <span>${esc(docCode)} · Dicetak 7 Desember 2026</span>
  </div>
</body>
</html>`;
}
