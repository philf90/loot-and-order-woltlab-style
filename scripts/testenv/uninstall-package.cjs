'use strict';
// Deinstalliert ein Paket über das ACP (Paketliste → Deinstallieren → bestätigen → warten).
//   node scripts/testenv/uninstall-package.cjs <anzeigename> [baseUrl]
// Nur für Testinstanzen; vor Einsatz auf einer fremden Instanz Freigabe einholen.
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');

const [displayName, baseArg] = process.argv.slice(2);
if (!displayName) { console.error('usage: uninstall-package.cjs <package-display-name> [baseUrl]'); process.exit(2); }
const BASE = (baseArg || 'http://localhost').replace(/\/$/, '');

async function packageID(page) {
  await page.goto(`${BASE}/acp/index.php?package-list/`);
  await page.waitForLoadState('networkidle');
  // Dropdown-Menüs verschiebt WoltLab per JS aus der Zeile; die ID steht an tr.gridView__row
  const row = page.locator('tr.gridView__row').filter({ hasText: displayName });
  if ((await row.count()) !== 1) return null;
  const id = await row.getAttribute('data-object-id');
  return (await page.locator(`.jsUninstallButton[data-object-id="${id}"]`).count()) ? id : null;
}

(async () => {
  const browser = await chromium.launch();
  const page = await (await browser.newContext({ viewport: { width: 1440, height: 900 } })).newPage();
  await acpLogin(page, BASE);
  const id = await packageID(page);
  if (!id) throw new Error(`package ${displayName} not found or not uninstallable`);
  console.log('packageID', id);
  // Schaltfläche liegt in einem Dropdown, daher per JS auslösen
  await page.locator(`.jsUninstallButton[data-object-id="${id}"]`).evaluate((b) => b.click());
  await page.waitForTimeout(1000);
  await page.locator('woltlab-core-dialog button.button.buttonPrimary, .dialogContainer button.buttonPrimary').first().click();
  for (let i = 0; i < 120; i++) {
    await page.waitForTimeout(1000);
    if (i % 5 === 4 && !(await packageID(page))) { console.log('package removed after ~', i + 1, 's'); await browser.close(); return; }
  }
  throw new Error('uninstall did not finish within 120 s');
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
