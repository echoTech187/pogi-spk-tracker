import fs from 'node:fs';
import path from 'node:path';
import os from 'node:os';
import { execFileSync } from 'node:child_process';
import { pathToFileURL } from 'node:url';
import { loadLogoDataUri, parseCsv } from './lib/pdf_theme.mjs';
import { buildDocs00To06 } from './lib/docs_00_06.mjs';
import { buildDocs07To12 } from './lib/docs_07_12.mjs';

const scriptDir = path.dirname(new URL(import.meta.url).pathname.replace(/^\/([A-Za-z]:)/, '$1'));
const backendDir = path.resolve(scriptDir, '..');
const repoRoot = path.resolve(backendDir, '..');
const lampiranDir = path.join(repoRoot, 'docs', 'persiapan-penguji', 'lampiran');
const pdfOutDir = path.join(repoRoot, 'docs', 'persiapan-penguji', 'pdf');

const chromeCandidates = [
  'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
  'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
  'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
  'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
];
const chromePath = chromeCandidates.find(p => fs.existsSync(p));
if (!chromePath) {
  console.error('ERROR: Headless Chrome/Edge executable not found.');
  process.exit(1);
}

fs.mkdirSync(pdfOutDir, { recursive: true });
const tempDir = fs.mkdtempSync(path.join(os.tmpdir(), 'pogi-pdf-'));

const logoDataUri = loadLogoDataUri(repoRoot);
const doctors = parseCsv(path.join(lampiranDir, 'data-mentah-200-dokter.csv'));
const entries = parseCsv(path.join(lampiranDir, 'data-mentah-679-skp-entries.csv'));
const sips = parseCsv(path.join(lampiranDir, 'data-mentah-24-sip.csv'));
const branches = parseCsv(path.join(lampiranDir, 'data-mentah-38-cabang.csv'));

const allDocs = [
  ...buildDocs00To06({ logoDataUri, doctors, entries, sips, branches }),
  ...buildDocs07To12({ logoDataUri }),
];

for (const [slug, html] of allDocs) {
  const htmlFile = path.join(tempDir, `${slug}.html`);
  const pdfFile = path.join(pdfOutDir, `${slug}.pdf`);
  fs.writeFileSync(htmlFile, html, 'utf8');

  execFileSync(chromePath, [
    '--headless=new',
    '--disable-gpu',
    '--no-sandbox',
    '--no-pdf-header-footer',
    `--print-to-pdf=${pdfFile}`,
    pathToFileURL(htmlFile).href,
  ], { stdio: 'pipe' });

  const sizeKb = (fs.statSync(pdfFile).size / 1024).toFixed(1);
  console.log(`[PDF OK] ${slug}.pdf (${sizeKb} KB)`);
}

fs.rmSync(tempDir, { recursive: true, force: true });
console.log(`\nSelesai: ${allDocs.length} file PDF dibuat di ${pdfOutDir}`);
