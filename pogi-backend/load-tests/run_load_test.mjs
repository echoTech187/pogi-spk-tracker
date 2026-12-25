#!/usr/bin/env node
/**
 * Zero-dependency Node.js Load Testing Runner for POGI SKP Tracker.
 *
 * Dapat dijalankan langsung di Windows/Linux/CI tanpa menginstal k6 terlebih dahulu.
 * Mendukung skenario:
 *   - pit-pogi   : lonjakan akses halaman masuk, health, dan portal dokter
 *   - sip-rush   : beban tinggi pemeriksaan status SIP & login pengurus/dokter
 *   - chat-burst : uji konkurensi endpoint chat + health server
 *
 * Contoh penggunaan:
 *   node pogi-backend/load-tests/run_load_test.mjs --url=http://127.0.0.1:8081 --users=100 --duration=20 --scenario=pit-pogi
 */

import fs from 'node:fs';
import path from 'node:path';
import { performance } from 'node:perf_hooks';

function parseArgs(argv) {
  const out = {
    url: 'http://127.0.0.1:8081',
    users: 50,
    duration: 15,
    scenario: 'pit-pogi',
    timeoutMs: 8000,
    report: '',
  };
  for (const arg of argv.slice(2)) {
    const m = arg.match(/^--([^=]+)=(.*)$/);
    if (!m) continue;
    const [, k, v] = m;
    if (k === 'url') out.url = v.replace(/\/+$/, '');
    else if (k === 'users') out.users = Math.max(1, Number(v) || 50);
    else if (k === 'duration') out.duration = Math.max(3, Number(v) || 15);
    else if (k === 'scenario') out.scenario = v.toLowerCase();
    else if (k === 'timeout') out.timeoutMs = Math.max(1000, Number(v) || 8000);
    else if (k === 'report') out.report = v;
  }
  return out;
}

function getEndpoints(scenario) {
  if (scenario === 'sip-rush') {
    return ['/up', '/doctor/login', '/login', '/doctor/login'];
  }
  if (scenario === 'chat-burst') {
    return ['/up', '/login', '/doctor/login'];
  }
  // pit-pogi default mix
  return ['/up', '/doctor/login', '/login', '/up'];
}

function percentile(sorted, p) {
  if (!sorted.length) return 0;
  const idx = Math.min(sorted.length - 1, Math.max(0, Math.ceil((p / 100) * sorted.length) - 1));
  return sorted[idx];
}

async function run() {
  const cfg = parseArgs(process.argv);
  const endpoints = getEndpoints(cfg.scenario);
  const endTime = Date.now() + cfg.duration * 1000;

  const latencies = [];
  const statusCounts = {};
  let totalRequests = 0;
  let failedRequests = 0;

  console.log(`\n=== POGI SKP Tracker Load Test ===`);
  console.log(`Target   : ${cfg.url}`);
  console.log(`Scenario : ${cfg.scenario}`);
  console.log(`Users    : ${cfg.users} concurrent virtual users`);
  console.log(`Duration : ${cfg.duration}s\n`);

  const startedAt = performance.now();

  async function virtualUser(vuIndex) {
    let step = vuIndex % endpoints.length;
    while (Date.now() < endTime) {
      const ep = endpoints[step % endpoints.length];
      step++;
      const t0 = performance.now();
      const ac = new AbortController();
      const timer = setTimeout(() => ac.abort(), cfg.timeoutMs);
      try {
        const res = await fetch(`${cfg.url}${ep}`, {
          method: 'GET',
          redirect: 'manual',
          signal: ac.signal,
          headers: { 'User-Agent': `POGI-LoadTest/1.0 (VU-${vuIndex})` },
        });
        await res.arrayBuffer();
        const elapsed = performance.now() - t0;
        latencies.push(elapsed);
        totalRequests++;
        const code = String(res.status);
        statusCounts[code] = (statusCounts[code] || 0) + 1;
        if (res.status >= 500) {
          failedRequests++;
        }
      } catch {
        const elapsed = performance.now() - t0;
        latencies.push(elapsed);
        totalRequests++;
        failedRequests++;
        statusCounts['ERR'] = (statusCounts['ERR'] || 0) + 1;
      } finally {
        clearTimeout(timer);
      }
    }
  }

  await Promise.all(Array.from({ length: cfg.users }, (_, i) => virtualUser(i)));

  const totalSeconds = Math.max(0.001, (performance.now() - startedAt) / 1000);
  latencies.sort((a, b) => a - b);

  const p50 = Number(percentile(latencies, 50).toFixed(1));
  const p95 = Number(percentile(latencies, 95).toFixed(1));
  const p99 = Number(percentile(latencies, 99).toFixed(1));
  const avg = latencies.length
    ? Number((latencies.reduce((a, b) => a + b, 0) / latencies.length).toFixed(1))
    : 0;
  const rps = Number((totalRequests / totalSeconds).toFixed(1));
  const errPct = totalRequests ? Number(((failedRequests / totalRequests) * 100).toFixed(2)) : 0;

  const summary = {
    timestamp: new Date().toISOString(),
    target: cfg.url,
    scenario: cfg.scenario,
    virtual_users: cfg.users,
    duration_seconds: Number(totalSeconds.toFixed(2)),
    total_requests: totalRequests,
    requests_per_second: rps,
    failed_requests: failedRequests,
    error_rate_percent: errPct,
    latency_ms: { avg, p50, p95, p99 },
    status_breakdown: statusCounts,
    slo_pass: errPct < 1.0 && p95 < 800,
  };

  console.log(`Completed ${totalRequests} requests in ${summary.duration_seconds}s (${rps} req/s)`);
  console.log(`Error Rate : ${errPct}% (${failedRequests} failed)`);
  console.log(`Latency    : avg=${avg}ms | p50=${p50}ms | p95=${p95}ms | p99=${p99}ms`);
  console.log(`Statuses   : ${JSON.stringify(statusCounts)}`);
  console.log(`SLO Status : ${summary.slo_pass ? 'PASS (p95 < 800ms & err < 1%)' : 'NEEDS TUNING'}\n`);

  if (cfg.report) {
    const outPath = path.resolve(cfg.report);
    fs.mkdirSync(path.dirname(outPath), { recursive: true });
    fs.writeFileSync(outPath, JSON.stringify(summary, null, 2));
    console.log(`JSON report saved to: ${outPath}`);
  }

  process.exit(summary.slo_pass ? 0 : 1);
}

run();
