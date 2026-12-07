#!/usr/bin/env node
// Runs the WoltLab Suite 6.2.9 web installer (install.php) unattended with Playwright.
// Prerequisite: scripts/testenv/setup-native.sh (database, Apache, unpacked setup files).
// Accepting the licence terms is part of the installation the project owner commissioned.
//
// Usage: sudo node scripts/testenv/install-wsc.cjs [baseUrl]
// The generated administrator password is written to $WSC_TESTENV_STATE/admin-password
// (default /var/lib/wsc-testenv) and never printed or committed.
'use strict';
const { chromium } = require('playwright');
const crypto = require('crypto');
const fs = require('fs');
const path = require('path');

const BASE = (process.argv[2] || 'http://localhost').replace(/\/$/, '');
const STATE = process.env.WSC_TESTENV_STATE || '/var/lib/wsc-testenv';
const ADMIN_USER = 'TestAdmin';
const ADMIN_MAIL = 'admin@example.com'; // reserved example domain, no real mailbox

function secret(file, bytes) {
  const p = path.join(STATE, file);
  if (!fs.existsSync(p)) {
    fs.writeFileSync(p, crypto.randomBytes(bytes).toString('base64url') + 'aA1!', { mode: 0o600 });
  }
  return fs.readFileSync(p, 'utf8').trim();
}

(async () => {
  const dbPassword = fs.readFileSync(path.join(STATE, 'db-password'), 'utf8').trim();
  const adminPassword = secret('admin-password', 18);
  const browser = await chromium.launch();
  const page = await browser.newPage();
  page.setDefaultTimeout(60000);
  const heading = async () => (await page.locator('h1, h2').first().innerText().catch(() => '')).trim();
  const submit = async () => {
    await Promise.all([page.waitForLoadState('load'), page.click('form [type=submit]')]);
    await page.waitForLoadState('networkidle');
  };
  const step = async () => page.$eval('input[name=step]', (e) => e.value).catch(() => null);

  await page.goto(`${BASE}/install.php`);
  await page.selectOption('select[name=languageCode]', 'de');
  await submit();

  for (let i = 0; i < 20; i++) {
    const s = await step();
    console.log(`[install] step=${s ?? '(none)'} heading="${await heading()}"`);
    if (s === 'showLicense') {
      await page.check('input[name=accepted]');
    } else if (s === 'configureDB') {
      await page.fill('input[name=dbHost]', 'localhost');
      await page.fill('input[name=dbUser]', 'wsc');
      await page.fill('input[name=dbPassword]', dbPassword);
      await page.fill('input[name=dbName]', 'wsc');
    } else if (s === 'createUser') {
      await page.fill('input[name=username]', ADMIN_USER);
      await page.fill('input[name=email]', ADMIN_MAIL);
      await page.fill('input[name=confirmEmail]', ADMIN_MAIL);
      await page.fill('input[name=password]', adminPassword);
      await page.fill('input[name=confirmPassword]', adminPassword);
    } else if (s === null) {
      break; // no further setup form: package installation runs in the browser
    }
    const errors = await page.locator('.error, .innerError').allInnerTexts();
    if (errors.length) console.log('[install] page errors:', errors.join(' | '));
    await submit();
    if ((await step()) === s && s !== null) {
      const errs = await page.locator('.error, .innerError').allInnerTexts();
      throw new Error(`installer stuck at step ${s}: ${errs.join(' | ')}`);
    }
  }

  // The final page (acp/index.php?action=WCFSetup, "Bitte warten") installs the packages via AJAX.
  // When done it shows "Installation abgeschlossen / 100%" and a "Weiter »" button that must be clicked.
  console.log(`[install] waiting for package installation (url=${page.url()})`);
  await page.getByText('Installation abgeschlossen').waitFor({ timeout: 15 * 60 * 1000 });
  await Promise.all([
    page.waitForURL((u) => !u.href.includes('action=WCFSetup')),
    page.getByRole('button', { name: /Weiter/ }).click(),
  ]);
  await page.waitForLoadState('networkidle');
  console.log(`[install] finished, now at ${page.url()} heading="${await heading()}"`);
  await browser.close();
  console.log(`[install] admin user "${ADMIN_USER}", password stored in ${path.join(STATE, 'admin-password')}`);
})().catch((e) => { console.error('[install] FAILED:', e.message); process.exit(1); });
