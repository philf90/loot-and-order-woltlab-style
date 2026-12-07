'use strict';
// Installiert ein Paketarchiv über das ACP (Paket hochladen → Installation bestätigen → warten).
//   node scripts/testenv/install-package.cjs <archiv.tar.gz> <anzeigename> [baseUrl]
// <anzeigename> = <packagename> aus package.xml (die Paketliste zeigt nicht die Kennung).
// Zugangsdaten wie acp-login.cjs (WSC_ADMIN_USER/WSC_ADMIN_PASSWORD oder Zustandsdatei).
// Nur für Testinstanzen; vor Einsatz auf einer fremden Instanz Freigabe einholen.
// LO_POST_GAP_MS=<ms>: POST-Anfragen an baseUrl serialisieren, Mindestabstand <ms>; serverseitige
// Apache-403 (WAF, keine WoltLab-Antwort) bis zu 3-mal nach 20 s wiederholen. Für die Testinstanz des
// Projektverantwortlichen: LO_POST_GAP_MS=20000 (docs/development-environment.md §5c).
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');
const { log, throttlePosts, watchSteps, waitFor } = require('./acp-helpers.cjs');

const [archive, displayName, baseArg] = process.argv.slice(2);
if (!archive || !displayName) {
  console.error('usage: install-package.cjs <archive> <package-display-name> [baseUrl]');
  process.exit(2);
}
const BASE = (baseArg || 'http://localhost').replace(/\/$/, '');
const GAP = Number(process.env.LO_POST_GAP_MS || 0);

async function installedVersion(page) {
  await page.goto(`${BASE}/acp/index.php?package-list/`);
  await page.waitForLoadState('networkidle');
  const rows = await page.locator('#packageListTableContainer tr, table tr').evaluateAll((trs) => trs.map((tr) => tr.innerText.replace(/\s+/g, ' ')));
  return rows.filter((t) => t.includes(displayName));
}

(async () => {
  const browser = await chromium.launch();
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  if (GAP) await throttlePosts(context, BASE, GAP);
  const page = await context.newPage();
  page.setDefaultTimeout(GAP ? 300000 : 60000);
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

  // Fertig ist die Installation erst, wenn install-package mit "step":"success" antwortet
  // (InstallPackageAction::stepInstall()); der Paketeintrag existiert schon nach dem Knoten "package".
  const state = watchSteps(page, 'install-package');
  await page.click('#submitButton');
  await waitFor(page, state, GAP ? 30 * 60000 : 120000);
  await page.waitForTimeout(2000);
  const rows = await installedVersion(await page.context().newPage());
  if (!rows.length) throw new Error('installation reported success but package is not listed');
  console.log('package list:', rows.join(' || '));
  console.log('page errors:', errors.length ? errors.join(' | ') : 'none');
  await browser.close();
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
