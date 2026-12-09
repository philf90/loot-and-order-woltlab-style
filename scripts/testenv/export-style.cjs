#!/usr/bin/env node
// Exports a style through the regular ACP export form (Anpassung → Stile → Exportieren) of the local
// WoltLab Suite test instance and saves the downloaded archive.
// Login: see acp-login.cjs (defaults: TestAdmin + $WSC_TESTENV_STATE/admin-password;
// override with WSC_ADMIN_USER / WSC_ADMIN_PASSWORD for an external instance).
//
// Usage: sudo node scripts/testenv/export-style.cjs <styleID> <output-file> [--templates] [--package] [baseUrl]
'use strict';
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');

const args = process.argv.slice(2);
const flags = new Set(args.filter((a) => a.startsWith('--')));
const [styleID, output, baseArg] = args.filter((a) => !a.startsWith('--'));
if (!styleID || !output) {
  console.error('usage: export-style.cjs <styleID> <output-file> [--templates] [--package] [baseUrl]');
  process.exit(2);
}
const BASE = (baseArg || 'http://localhost').replace(/\/$/, '');

(async () => {
  const browser = await chromium.launch();
  const context = await browser.newContext({ acceptDownloads: true });
  const page = await context.newPage();
  page.setDefaultTimeout(60000);
  await acpLogin(page, BASE);
  await page.goto(`${BASE}/acp/index.php?style-export/${encodeURIComponent(styleID)}/`);
  // Without waiting for the ACP scripts, the click sometimes did not trigger the download (2 of 3 runs
  // against an external instance, 2026-12-07).
  await page.waitForLoadState('networkidle');
  if (flags.has('--templates')) await page.check('input[name=exportTemplates]');
  if (flags.has('--package')) await page.check('input[name=exportAsPackage]');
  const [download] = await Promise.all([
    page.waitForEvent('download'),
    page.click('form[action*="style-export"] [type=submit]'),
  ]);
  await download.saveAs(output);
  console.log(`[export-style] style ${styleID} -> ${output} (suggested name: ${download.suggestedFilename()})`);
  await browser.close();
})().catch((e) => { console.error('[export-style] FAILED:', e.message); process.exit(1); });
