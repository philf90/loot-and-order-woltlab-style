'use strict';
// Installiert ein Paketarchiv über das ACP (Paket hochladen → Installation bestätigen → warten).
//   node scripts/testenv/install-package.cjs <archiv.tar.gz> <anzeigename> [baseUrl]
// <anzeigename> = <packagename> aus package.xml (die Paketliste zeigt nicht die Kennung).
// Zugangsdaten wie acp-login.cjs (WSC_ADMIN_USER/WSC_ADMIN_PASSWORD oder Zustandsdatei).
// Nur für Testinstanzen; vor Einsatz auf einer fremden Instanz Freigabe einholen.
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');

const [archive, displayName, baseArg] = process.argv.slice(2);
if (!archive || !displayName) {
  console.error('usage: install-package.cjs <archive> <package-display-name> [baseUrl]');
  process.exit(2);
}
const BASE = (baseArg || 'http://localhost').replace(/\/$/, '');

async function installedVersion(page) {
  await page.goto(`${BASE}/acp/index.php?package-list/`);
  await page.waitForLoadState('networkidle');
  const rows = await page.locator('#packageListTableContainer tr, table tr').evaluateAll((trs) => trs.map((tr) => tr.innerText.replace(/\s+/g, ' ')));
  return rows.filter((t) => t.includes(displayName));
}

(async () => {
  const browser = await chromium.launch();
  const page = await (await browser.newContext({ viewport: { width: 1440, height: 900 } })).newPage();
  page.setDefaultTimeout(60000);
  const errors = [];
  page.on('pageerror', (e) => errors.push(e.message));
  await acpLogin(page, BASE);

  await page.goto(`${BASE}/acp/index.php?package-start-install/`);
  // Seite vollständig initialisieren lassen, sonst ist das XSRF-Token (Feld "t") beim Absenden leer
  await page.waitForLoadState('networkidle');
  await page.waitForFunction(() => { const t = document.querySelector('#packageUploadDialog input[name=t]'); return !t || t.value !== ''; });
  await page.setInputFiles('#uploadPackage', archive);
  // Upload-Dialog ist ein statisches, verstecktes Formular (siehe docs/development-environment.md)
  await page.locator('#packageUploadDialog input[name=action]').evaluate((e) => { e.value = 'install'; });
  await Promise.all([page.waitForNavigation(), page.locator('#packageUploadDialog form').evaluate((f) => f.submit())]);
  await page.waitForLoadState('networkidle');
  const uploadErrors = await page.locator('.innerError, p.error').allInnerTexts();
  if (uploadErrors.length) throw new Error('upload rejected: ' + uploadErrors.join(' | '));
  if (!(await page.locator('#submitButton').count())) throw new Error('no install confirmation button on ' + page.url());

  await page.click('#submitButton');
  // Abschluss über die Paketliste in einem zweiten Tab erkennen (der Dialogtext ist nicht verlässlich)
  const probe = await page.context().newPage();
  let rows = [];
  for (let i = 0; i < 24 && !rows.length; i++) {
    await page.waitForTimeout(5000);
    const dlg = (await page.locator('woltlab-core-dialog, .dialogContainer').allInnerTexts().catch(() => [])).join(' ').replace(/\s+/g, ' ');
    if (/fehler|error/i.test(dlg)) throw new Error('installation dialog reports: ' + dlg.slice(0, 300));
    rows = await installedVersion(probe);
  }
  if (!rows.length) throw new Error('package not listed within 120 s');
  console.log('package list:', rows.join(' || '));
  console.log('page errors:', errors.length ? errors.join(' | ') : 'none');
  await browser.close();
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
