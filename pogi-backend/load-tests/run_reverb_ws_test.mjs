#!/usr/bin/env node
/**
 * Zero-dependency WebSocket Load Test for Laravel Reverb (Pusher Protocol v7).
 * Menguji ratusan koneksi WebSocket bersamaan (handshake + ping/pong RTT).
 *
 * Contoh:
 *   node pogi-backend/load-tests/run_reverb_ws_test.mjs --url=ws://127.0.0.1:8095 --key=pogi-reverb-key --clients=150
 */

import fs from 'node:fs';
import path from 'node:path';
import { performance } from 'node:perf_hooks';

function parseArgs(argv) {
  const out = {
    url: 'ws://127.0.0.1:8095',
    key: 'pogi-reverb-key',
    clients: 150,
    timeoutMs: 8000,
    report: '',
  };
  for (const arg of argv.slice(2)) {
    const m = arg.match(/^--([^=]+)=(.*)$/);
    if (!m) continue;
    const [, k, v] = m;
    if (k === 'url') out.url = v.replace(/\/+$/, '');
    else if (k === 'key') out.key = v;
    else if (k === 'clients') out.clients = Math.max(1, Number(v) || 150);
    else if (k === 'timeout') out.timeoutMs = Math.max(1000, Number(v) || 8000);
    else if (k === 'report') out.report = v;
  }
  return out;
}

function percentile(sorted, p) {
  if (!sorted.length) return 0;
  const idx = Math.min(sorted.length - 1, Math.max(0, Math.ceil((p / 100) * sorted.length) - 1));
  return sorted[idx];
}

async function runClient(wsUrl, timeoutMs) {
  return new Promise((resolve) => {
    const tStart = performance.now();
    let tEstablished = 0;
    let tPingSent = 0;
    let done = false;
    let ws;

    const finish = (ok, handshakeMs, pingRttMs, err = null) => {
      if (done) return;
      done = true;
      clearTimeout(timer);
      try { ws?.close(); } catch {}
      resolve({ ok, handshakeMs, pingRttMs, err });
    };

    const timer = setTimeout(() => finish(false, 0, 0, 'timeout'), timeoutMs);

    try {
      ws = new WebSocket(wsUrl);
    } catch (e) {
      finish(false, 0, 0, String(e?.message || e));
      return;
    }

    ws.addEventListener('message', (ev) => {
      let frame;
      try { frame = JSON.parse(ev.data); } catch { return; }
      if (frame?.event === 'pusher:connection_established') {
        tEstablished = performance.now();
        tPingSent = performance.now();
        ws.send(JSON.stringify({ event: 'pusher:ping', data: {} }));
      } else if (frame?.event === 'pusher:pong') {
        const pongAt = performance.now();
        finish(true, tEstablished - tStart, pongAt - tPingSent, null);
      }
    });

    ws.addEventListener('error', () => finish(false, 0, 0, 'ws_error'));
  });
}

async function main() {
  const cfg = parseArgs(process.argv);
  const wsUrl = `${cfg.url}/app/${encodeURIComponent(cfg.key)}?protocol=7&client=pogi-ws-loadtest&version=1.0&flash=false`;

  console.log(`\n=== POGI Laravel Reverb WebSocket Load Test ===`);
  console.log(`Target  : ${cfg.url}`);
  console.log(`Clients : ${cfg.clients} concurrent WebSocket connections\n`);

  const t0 = performance.now();
  const results = await Promise.all(Array.from({ length: cfg.clients }, () => runClient(wsUrl, cfg.timeoutMs)));
  const totalSec = Math.max(0.001, (performance.now() - t0) / 1000);

  const okList = results.filter((r) => r.ok);
  const failed = results.length - okList.length;
  const handshakes = okList.map((r) => r.handshakeMs).sort((a, b) => a - b);
  const pings = okList.map((r) => r.pingRttMs).sort((a, b) => a - b);
  const errPct = Number(((failed / results.length) * 100).toFixed(2));

  const summary = {
    timestamp: new Date().toISOString(),
    target: cfg.url,
    concurrent_clients: cfg.clients,
    succeeded: okList.length,
    failed,
    error_rate_percent: errPct,
    duration_seconds: Number(totalSec.toFixed(2)),
    handshake_ms: {
      p50: Number(percentile(handshakes, 50).toFixed(1)),
      p95: Number(percentile(handshakes, 95).toFixed(1)),
      p99: Number(percentile(handshakes, 99).toFixed(1)),
    },
    ping_pong_rtt_ms: {
      p50: Number(percentile(pings, 50).toFixed(1)),
      p95: Number(percentile(pings, 95).toFixed(1)),
      p99: Number(percentile(pings, 99).toFixed(1)),
    },
    slo_pass: errPct < 1.0 && percentile(handshakes, 95) < 500 && percentile(pings, 95) < 150,
  };

  console.log(`Connected  : ${summary.succeeded}/${cfg.clients} (${errPct}% failed) in ${summary.duration_seconds}s`);
  console.log(`Handshake  : p50=${summary.handshake_ms.p50}ms | p95=${summary.handshake_ms.p95}ms | p99=${summary.handshake_ms.p99}ms`);
  console.log(`Ping/Pong  : p50=${summary.ping_pong_rtt_ms.p50}ms | p95=${summary.ping_pong_rtt_ms.p95}ms | p99=${summary.ping_pong_rtt_ms.p99}ms`);
  console.log(`SLO Status : ${summary.slo_pass ? 'PASS' : 'NEEDS TUNING'}\n`);

  if (cfg.report) {
    const outPath = path.resolve(cfg.report);
    fs.mkdirSync(path.dirname(outPath), { recursive: true });
    fs.writeFileSync(outPath, JSON.stringify(summary, null, 2));
    console.log(`JSON report saved to: ${outPath}`);
  }

  process.exit(summary.slo_pass ? 0 : 1);
}

main();
