#!/usr/bin/env node
'use strict';
// Stilarchiv über das reguläre ACP-Formular importieren (Anpassung → Stile → Importieren) bzw. einen importierten
// Stil wieder löschen (dieselbe RPC-Schnittstelle wie der Löschen-Eintrag der Stilliste, DELETE core/styles/{id};
// der Core erlaubt das nur für Stile, die nicht Standard sind).
//   node scripts/testenv/import-style.cjs <archiv.tgz> [baseUrl]
//   node scripts/testenv/import-style.cjs --delete <styleID> [baseUrl]
//   node scripts/testenv/import-style.cjs --set-default <styleID> [baseUrl]   (POST core/styles/{id}/set-as-default)
// Anmeldung wie acp-login.cjs. Ein Paketarchiv (package.xml) leitet der Core auf die Paketinstallation um; dafür
// install-package.cjs verwenden. Nur für Testinstanzen; vor Einsatz auf einer fremden Instanz Freigabe einholen.
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');

const args = process.argv.slice(2);
const mode = ['--delete', '--set-default'].includes(args[0]) ? args[0] : 'import';
const rpc = mode !== 'import';
const target = rpc ? args[1] : args[0];
const BASE = ((rpc ? args[2] : args[1]) || 'http://localhost').replace(/\/$/, '');
if (!target) { console.error('usage: import-style.cjs <archive.tgz> [baseUrl] | --delete|--set-default <styleID> [baseUrl]'); process.exit(2); }

(async () => {
  const browser = await chromium.launch();
  const page = await (await browser.newContext()).newPage();
  page.setDefaultTimeout(120000);
  const errors = [];
  page.on('pageerror', (e) => errors.push(e.message));
  await acpLogin(page, BASE);
  if (rpc) {
    await page.goto(`${BASE}/acp/index.php?style-list/`);
    await page.waitForLoadState('networkidle');
    const result = await page.evaluate(([id, m]) => new Promise((resolve) => {
      const done = (r) => resolve(r.ok ? 'ok' : `error: ${JSON.stringify(r.error ?? r)}`.slice(0, 300));
      if (m === '--delete') {
        require(['WoltLabSuite/Core/Api/DeleteObject'], async ({ deleteObject }) => done(await deleteObject(`${window.WSC_RPC_API_URL}core/styles/${id}`)));
      } else {
        require(['WoltLabSuite/Core/Api/PostObject'], async ({ postObject }) => done(await postObject(`${window.WSC_RPC_API_URL}core/styles/${id}/set-as-default`)));
      }
    }), [Number(target), mode]);
    console.log(`[import-style] ${mode.slice(2)} style ${target}: ${result}`);
    if (result !== 'ok') process.exitCode = 1;
  } else {
    await page.goto(`${BASE}/acp/index.php?style-import/`);
    await page.setInputFiles('#source', target);
    await Promise.all([page.waitForNavigation(), page.click('form[action*="style-import"] input[type=submit]')]);
    const ok = await page.locator('woltlab-core-notice[type="success"]').count();
    const err = await page.locator('.innerError').allTextContents();
    console.log(`[import-style] ${target}: ${ok ? 'success' : 'no success notice'}${err.length ? ' error: ' + err.join(' | ') : ''} (url ${page.url()})`);
    if (!ok) process.exitCode = 1;
  }
  console.log(`[import-style] page errors: ${errors.length ? errors.join(' | ') : 'none'}`);
  await browser.close();
})().catch((e) => { console.error('[import-style] FAILED:', e.message); process.exit(1); });
