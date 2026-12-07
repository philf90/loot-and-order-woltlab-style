#!/usr/bin/env node
// Exports a style through the regular ACP export form (Anpassung → Stile → Exportieren) of the local
// WoltLab Suite test instance and saves the downloaded archive.
// Requires $WSC_TESTENV_STATE/acp-state.json (written by first-time-setup.cjs) or the admin password.
//
// Usage: sudo node scripts/testenv/export-style.cjs <styleID> <output-file> [--templates] [--package] [baseUrl]
'use strict';
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const args = process.argv.slice(2);
const flags = new Set(args.filter((a) => a.startsWith('--')));
const [styleID, output, baseArg] = args.filter((a) => !a.startsWith('--'));
if (!styleID || !output) {
  console.error('usage: export-style.cjs <styleID> <output-file> [--templates] [--package] [baseUrl]');
  process.exit(2);
}
const BASE = (baseArg || 'http://localhost').replace(/\/$/, '');
const STATE = process.env.WSC_TESTENV_STATE || '/var/lib/wsc-testenv';

(async () => {
  const browser = await chromium.launch();
  const context = await browser.newContext({ acceptDownloads: true });
  const page = await context.newPage();
  page.setDefaultTimeout(60000);
  await page.goto(`${BASE}/acp/`);
  if (await page.locator('input[name=password]').count()) {
    await page.fill('input[name=username]', 'TestAdmin');
    await page.fill('input[name=password]', fs.readFileSync(path.join(STATE, 'admin-password'), 'utf8').trim());
    await Promise.all([page.waitForLoadState('load'), page.click('form [type=submit]')]);
  }
  await page.goto(`${BASE}/acp/index.php?style-export/${encodeURIComponent(styleID)}/`);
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
