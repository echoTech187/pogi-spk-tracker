import http from 'k6/http';
import { check, group, sleep } from 'k6';
import { Rate, Trend } from 'k6/metrics';

/**
 * POGI SKP Tracker — k6 Load & Stress Test Suite
 *
 * Simulasi akses bersamaan ribuan Dokter Sp.OG & Admin PIC saat puncak trafik
 * (misalnya acara PIT POGI nasional atau musim tenggat perpanjangan SIP).
 *
 * Cara menjalankan:
 *   k6 run -e BASE_URL=http://127.0.0.1:8081 -e SCENARIO=pit-pogi pogi-backend/load-tests/pogi_load_test.js
 *   k6 run -e BASE_URL=https://staging.pogi.or.id -e PEAK_VUS=1000 pogi-backend/load-tests/pogi_load_test.js
 */

const BASE_URL = (__ENV.BASE_URL || 'http://127.0.0.1:8081').replace(/\/+$/, '');
const PEAK_VUS = Number(__ENV.PEAK_VUS || 500);
const SCENARIO = (__ENV.SCENARIO || 'pit-pogi').toLowerCase();
const DOCTOR_LOGIN_ID = __ENV.DOCTOR_LOGIN_ID || '32.73.100.2.21.0050';
const DOCTOR_PASSWORD = __ENV.DOCTOR_PASSWORD || 'DemoPogi#2026';

const errorRate = new Rate('pogi_error_rate');
const portalOverviewLatency = new Trend('pogi_portal_overview_ms');
const chatThreadsLatency = new Trend('pogi_chat_threads_ms');

export const options = {
  stages:
    SCENARIO === 'smoke'
      ? [
          { duration: '15s', target: 20 },
          { duration: '30s', target: 50 },
          { duration: '15s', target: 0 },
        ]
      : [
          { duration: '30s', target: Math.round(PEAK_VUS * 0.25) }, // Warm-up
          { duration: '1m', target: Math.round(PEAK_VUS * 0.6) },   // Ramp-up peserta PIT POGI
          { duration: '2m', target: PEAK_VUS },                     // Peak load (500 - 2000+ VU)
          { duration: '1m', target: Math.round(PEAK_VUS * 0.4) },   // Cool-down
          { duration: '30s', target: 0 },
        ],
  thresholds: {
    http_req_failed: ['rate<0.01'],           // < 1% HTTP failure
    pogi_error_rate: ['rate<0.01'],
    http_req_duration: ['p(95)<800', 'p(99)<1800'],
    pogi_portal_overview_ms: ['p(95)<900'],
    pogi_chat_threads_ms: ['p(95)<500'],
  },
};

function extractCsrf(html) {
  const m = String(html || '').match(/name="csrf-token"\s+content="([^"]+)"/i);
  return m ? m[1] : '';
}

export default function () {
  const jar = http.cookieJar();

  group('01_health_and_entry', () => {
    const up = http.get(`${BASE_URL}/up`, { tags: { name: 'GET /up' } });
    const ok = check(up, { 'health 200': (r) => r.status === 200 });
    errorRate.add(!ok);
  });

  group('02_doctor_login_and_portal_journey', () => {
    const loginPage = http.get(`${BASE_URL}/doctor/login`, { tags: { name: 'GET /doctor/login' } });
    const csrf = extractCsrf(loginPage.body);
    const loginPageOk = check(loginPage, { 'doctor login page 200': (r) => r.status === 200 && csrf.length > 10 });
    errorRate.add(!loginPageOk);
    if (!loginPageOk) return;

    const loginRes = http.post(
      `${BASE_URL}/doctor/login`,
      {
        _token: csrf,
        login_identifier: DOCTOR_LOGIN_ID,
        password: DOCTOR_PASSWORD,
      },
      {
        redirects: 5,
        tags: { name: 'POST /doctor/login' },
      }
    );

    // Tolerate 429 during synthetic single-account bursts while flagging 5xx
    const authOk = check(loginRes, {
      'doctor login non-5xx': (r) => r.status < 500,
    });
    errorRate.add(!authOk);

    if (loginRes.status === 200 && String(loginRes.url || '').includes('/portal')) {
      const skpRes = http.get(`${BASE_URL}/portal/skp`, { tags: { name: 'GET /portal/skp' } });
      portalOverviewLatency.add(skpRes.timings.duration);
      errorRate.add(!check(skpRes, { 'portal skp 200': (r) => r.status === 200 }));

      const deficitsRes = http.get(`${BASE_URL}/portal/deficits`, { tags: { name: 'GET /portal/deficits' } });
      errorRate.add(!check(deficitsRes, { 'portal deficits 200': (r) => r.status === 200 }));

      const sipRes = http.get(`${BASE_URL}/portal/sip`, { tags: { name: 'GET /portal/sip' } });
      errorRate.add(!check(sipRes, { 'portal sip 200': (r) => r.status === 200 }));

      const chatRes = http.get(`${BASE_URL}/chat/threads`, {
        headers: { Accept: 'application/json' },
        tags: { name: 'GET /chat/threads' },
      });
      chatThreadsLatency.add(chatRes.timings.duration);
      errorRate.add(!check(chatRes, { 'chat threads 200': (r) => r.status === 200 }));
    }
  });

  // Realistic doctor think time between clicks
  sleep(1 + Math.random() * 2);
}
