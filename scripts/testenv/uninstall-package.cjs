'use strict';
// Deinstalliert ein Paket über das ACP (Paketliste → Deinstallieren → bestätigen → warten).
//   node scripts/testenv/uninstall-package.cjs <anzeigename> [baseUrl]
// LO_POST_GAP_MS wie bei install-package.cjs (Drosselung/WAF-Wiederholung); LO_PACKAGE_VERSION, falls zwei Pakete
// gleich heißen (Wechsel der Paketkennung).
// Nur für Testinstanzen; vor Einsatz auf einer fremden Instanz Freigabe einholen.
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');
const { log, throttlePosts, watchSteps, waitFor } = require('./acp-helpers.cjs');

const [displayName, baseArg] = process.argv.slice(2);
if (!displayName) { console.error('usage: uninstall-package.cjs <package-display-name> [baseUrl]'); process.exit(2); }
const BASE = (baseArg || 'http://localhost').replace(/\/$/, '');
const GAP = Number(process.env.LO_POST_GAP_MS || 0);
const VERSION = process.env.LO_PACKAGE_VERSION || '';

async function packageID(page) {
  await page.goto(`${BASE}/acp/index.php?package-list/`);
  await page.waitForLoadState('networkidle');
  // Dropdown-Menüs verschiebt WoltLab per JS aus der Zeile; die ID steht an tr.gridView__row
  // Anzeigename exakt in der Namensspalte (Spalte 2); hasText träfe auch die Autorspalte anderer Pakete
  // („Loot & Order – Horde Edition (Projekt)“). LO_PACKAGE_VERSION wählt bei gleichem Namen die Version (Spalte 4),
  // z. B. beim Wechsel der Paketkennung (alt und neu heißen gleich).
  const hits = [];
  for (const r of await page.locator('tr.gridView__row').all()) {
    const cells = (await r.locator('td').allInnerTexts()).map((c) => c.trim().replace(/\s+/g, ' '));
    if (cells[1] === displayName && (!VERSION || cells[3] === VERSION)) hits.push(await r.getAttribute('data-object-id'));
  }
  if (hits.length !== 1) { console.error('matching packages:', hits.join(', ') || 'none'); return null; }
  const id = hits[0];
  return (await page.locator(`.jsUninstallButton[data-object-id="${id}"]`).count()) ? id : null;
}

(async () => {
  const browser = await chromium.launch();
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  if (GAP) await throttlePosts(context, BASE, GAP);
  const page = await context.newPage();
  page.setDefaultTimeout(GAP ? 300000 : 60000);
  await acpLogin(page, BASE);
  const id = await packageID(page);
  if (!id) throw new Error(`package ${displayName} not found or not uninstallable`);
  console.log('packageID', id);
  // Schaltfläche liegt in einem Dropdown, daher per JS auslösen
  await page.locator(`.jsUninstallButton[data-object-id="${id}"]`).evaluate((b) => b.click());
  await page.waitForTimeout(1000);
  const state = watchSteps(page, 'uninstall-package');
  await page.locator('woltlab-core-dialog button.button.buttonPrimary, .dialogContainer button.buttonPrimary').first().click();
  await waitFor(page, state, GAP ? 30 * 60000 : 120000);
  await page.waitForTimeout(2000);
  if (await packageID(await context.newPage())) throw new Error('uninstall reported success but package is still listed');
  log('package removed');
  await browser.close();
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
