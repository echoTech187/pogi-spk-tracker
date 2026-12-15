import { chromium } from 'playwright';

const BASE_URL = (process.env.E2E_BASE_URL || 'http://127.0.0.1:8081').replace(/\/+$/, '');
const EMAIL = process.env.E2E_EMAIL || 'super@example.com';
const PASSWORD = process.env.E2E_PASSWORD || 'Super2026!Master';

async function main() {
  const browser = await chromium.launch({ headless: true });
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  const page = await context.newPage();

  const consoleErrors = [];
  const pageErrors = [];
  const serverErrors = [];

  page.on('console', (msg) => {
    if (msg.type() === 'error') {
      const txt = msg.text();
      if (!/favicon\.ico|ERR_CONNECTION_REFUSED.*fonts|net::ERR_NAME_NOT_RESOLVED/i.test(txt)) {
        consoleErrors.push(txt);
      }
    }
  });
  page.on('pageerror', (err) => {
    pageErrors.push(String(err));
  });
  page.on('response', (res) => {
    if (res.status() >= 500) {
      serverErrors.push(`${res.status()} ${res.url()}`);
    }
  });

  try {
    console.log(`[E2E] Visiting ${BASE_URL}/login`);
    await page.goto(`${BASE_URL}/login`, { waitUntil: 'networkidle' });

    const emailInput = page.locator('input[name="email"], input[type="email"]').first();
    const passInput = page.locator('input[name="password"], input[type="password"]').first();
    await emailInput.fill(EMAIL);
    await passInput.fill(PASSWORD);

    await Promise.all([
      page.waitForURL((url) => !url.pathname.endsWith('/login'), { timeout: 15000 }),
      page.locator('button[type="submit"]').first().click(),
    ]);
    console.log(`[E2E] Logged in -> ${page.url()}`);

    // 1. /manage
    console.log('[E2E] Checking /manage');
    await page.goto(`${BASE_URL}/manage`, { waitUntil: 'networkidle' });
    await page.locator('#pane-doctor').waitFor({ state: 'visible', timeout: 10000 });

    await page.locator('#tab-btn-branch').click();
    await page.locator('#pane-branch').waitFor({ state: 'visible', timeout: 10000 });

    await page.locator('#tab-btn-doctor').click();
    await page.locator('#pane-doctor').waitFor({ state: 'visible', timeout: 10000 });

    const addDoctorBtn = page.locator('button[data-rbac="btn.manage.doctor.create"]').first();
    if (await addDoctorBtn.count()) {
      await addDoctorBtn.click();
      const docModal = page.locator('#manageDoctorAddModal:not(.hidden), #manageAddModal:not(.hidden)').first();
      await docModal.waitFor({ state: 'visible', timeout: 5000 });
      await page.keyboard.press('Escape');
    }

    // 2. /rbac
    console.log('[E2E] Checking /rbac');
    await page.goto(`${BASE_URL}/rbac`, { waitUntil: 'networkidle' });
    const rbacHeading = page.locator('h1, h2').first();
    await rbacHeading.waitFor({ state: 'visible', timeout: 10000 });

    const editRuleBtn = page.locator('button[onclick*="openEditRuleModal"], button[title*="Edit Aturan"]').first();
    if (await editRuleBtn.count()) {
      await editRuleBtn.click();
      const dialog = page.locator('[role="dialog"]:not(.hidden)').first();
      await dialog.waitFor({ state: 'visible', timeout: 5000 });
    }

    // 3. /doctors
    console.log('[E2E] Checking /doctors');
    await page.goto(`${BASE_URL}/doctors`, { waitUntil: 'networkidle' });
    await page.locator('h1, h2').first().waitFor({ state: 'visible', timeout: 10000 });

    // 4. /doctor-detail
    console.log('[E2E] Checking /doctor-detail');
    await page.goto(`${BASE_URL}/doctor-detail`, { waitUntil: 'networkidle' });
    await page.locator('h1, h2').first().waitFor({ state: 'visible', timeout: 10000 });

    // 5. Doctor Portal login page smoke (/doctor/login)
    console.log('[E2E] Checking /doctor/login');
    const docContext = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const docPage = await docContext.newPage();
    docPage.on('console', (msg) => {
      if (msg.type() === 'error') consoleErrors.push(`[doctor] ${msg.text()}`);
    });
    docPage.on('pageerror', (err) => pageErrors.push(`[doctor] ${String(err)}`));
    docPage.on('response', (res) => {
      if (res.status() >= 500) serverErrors.push(`[doctor] ${res.status()} ${res.url()}`);
    });
    await docPage.goto(`${BASE_URL}/doctor/login`, { waitUntil: 'networkidle' });
    await docPage.locator('input[name="str_number"], input[type="text"]').first().waitFor({ state: 'visible', timeout: 10000 });
    await docContext.close();

    if (consoleErrors.length || pageErrors.length || serverErrors.length) {
      console.error('[E2E] Errors detected:', { consoleErrors, pageErrors, serverErrors });
      process.exitCode = 1;
    } else {
      console.log('[E2E] PASS: All critical routes & modals rendered with 0 console/page/5xx errors.');
    }
  } finally {
    await browser.close();
  }
}

main().catch((err) => {
  console.error('[E2E] Fatal error:', err);
  process.exit(1);
});
