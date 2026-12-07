#!/usr/bin/env node
// Completes the ACP "first-time setup" of a fresh WoltLab Suite 6.2.9 test instance with Playwright:
// skips the licence step (licence data is never stored in the test database), sets title and time
// zone, keeps the example.com e-mail defaults. Afterwards the instance leaves maintenance mode.
// Stores the ACP session in $WSC_TESTENV_STATE/acp-state.json for later scripts.
//
// Usage: sudo node scripts/testenv/first-time-setup.cjs [baseUrl]
'use strict';
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const BASE = (process.argv[2] || 'http://localhost').replace(/\/$/, '');
const STATE = process.env.WSC_TESTENV_STATE || '/var/lib/wsc-testenv';

async function acpLogin(page) {
  await page.goto(`${BASE}/acp/`);
  if (await page.locator('input[name=password]').count()) {
    await page.fill('input[name=username]', 'TestAdmin');
    await page.fill('input[name=password]', fs.readFileSync(path.join(STATE, 'admin-password'), 'utf8').trim());
    await Promise.all([page.waitForLoadState('load'), page.click('form [type=submit]')]);
  }
  await page.waitForLoadState('networkidle');
}

(async () => {
  const browser = await chromium.launch();
  const context = await browser.newContext();
  const page = await context.newPage();
  page.setDefaultTimeout(60000);
  await acpLogin(page);

  for (let i = 0; i < 10; i++) {
    const url = page.url();
    const m = url.match(/first-time-setup-([a-z-]+)\//);
    if (!m) break;
    const stepName = m[1];
    console.log(`[first-time-setup] step ${stepName}`);
    if (stepName === 'completed') break;
    if (stepName === 'license') {
      await page.check('input[name=noCredentialsConfirm]');
    } else if (stepName === 'options') {
      await page.fill('input[name=page_title]', 'Loot & Order (Testinstanz)');
      await page.selectOption('select[name="values[timezone]"]', 'Europe/Berlin');
    } else if (stepName === 'options-email') {
      // keep the example.com defaults taken from the installer
    } else {
      throw new Error(`unknown first-time-setup step: ${stepName}`);
    }
    await Promise.all([page.waitForLoadState('load'), page.click('#content form [type=submit]')]);
    await page.waitForLoadState('networkidle');
    if (page.url() === url) throw new Error(`first-time-setup stuck at ${stepName}`);
  }

  await context.storageState({ path: path.join(STATE, 'acp-state.json') });
  fs.chmodSync(path.join(STATE, 'acp-state.json'), 0o600);
  const res = await page.request.get(`${BASE}/`);
  console.log(`[first-time-setup] done; frontend HTTP ${res.status()}`);
  await browser.close();
  if (res.status() !== 200) process.exit(1);
})().catch((e) => { console.error('[first-time-setup] FAILED:', e.message); process.exit(1); });
