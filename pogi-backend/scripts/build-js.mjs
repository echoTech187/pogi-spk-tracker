import { readdirSync, mkdirSync, statSync } from 'node:fs';
import { join, relative, dirname, basename, extname } from 'node:path';
import { fileURLToPath } from 'node:url';
import * as esbuild from 'esbuild';

const __filename = fileURLToPath(import.meta.url);
const __dirname = dirname(__filename);
const rootDir = join(__dirname, '..');
const srcDir = join(rootDir, 'resources', 'js', 'pages');
const outDir = join(rootDir, 'public', 'js', 'pages');

function walkJsFiles(dir, acc = []) {
  try {
    for (const entry of readdirSync(dir)) {
      const full = join(dir, entry);
      const st = statSync(full);
      if (st.isDirectory()) {
        walkJsFiles(full, acc);
      } else if (extname(entry) === '.js') {
        acc.push(full);
      }
    }
  } catch {
    // Directory does not exist yet
  }
  return acc;
}

async function main() {
  mkdirSync(outDir, { recursive: true });
  const files = walkJsFiles(srcDir);
  if (files.length === 0) {
    console.log('[js:build] No page scripts found in resources/js/pages.');
    return;
  }

  let totalRaw = 0;
  let totalMin = 0;

  for (const file of files) {
    const rel = relative(srcDir, file);
    const outFile = join(outDir, dirname(rel), `${basename(rel, '.js')}.min.js`);
    mkdirSync(dirname(outFile), { recursive: true });

    await esbuild.build({
      entryPoints: [file],
      outfile: outFile,
      bundle: false,
      minifyWhitespace: true,
      minifySyntax: true,
      minifyIdentifiers: false,
      target: ['es2020'],
      charset: 'utf8',
      legalComments: 'none',
    });

    const rawSize = statSync(file).size;
    const minSize = statSync(outFile).size;
    totalRaw += rawSize;
    totalMin += minSize;
    const pct = rawSize > 0 ? (((rawSize - minSize) / rawSize) * 100).toFixed(1) : '0.0';
    console.log(`  [OK] ${rel} -> ${relative(rootDir, outFile)} (${rawSize}B -> ${minSize}B, -${pct}%)`);
  }

  const totalPct = totalRaw > 0 ? (((totalRaw - totalMin) / totalRaw) * 100).toFixed(1) : '0.0';
  console.log(`[js:build] Built ${files.length} file(s): ${(totalRaw / 1024).toFixed(1)}KB -> ${(totalMin / 1024).toFixed(1)}KB (-${totalPct}%)`);
}

main().catch((err) => {
  console.error('[js:build] Failed:', err);
  process.exit(1);
});
