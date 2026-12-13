'use strict';
// Löscht eine Benutzergruppe über das ACP (Core 6.2.9: Gruppe bearbeiten → „Mehr Optionen“ → „Löschen“, DeleteInteraction
// auf `core/users/groups/<id>`), nur wenn sie laut Gruppenliste 0 Mitglieder hat.
//   node scripts/testenv/delete-user-group.cjs <baseUrl> <Gruppenname>
// Nur für Gruppen vom Typ „Sonstige“ (der Core bietet „Löschen“ nur für löschbare Gruppen an, UserGroup::isDeletable()).
// Prüft danach die Gruppenliste. Anmeldung wie acp-login.cjs, LO_POST_GAP_MS wie install-package.cjs. Nur mit
// Freigabe auf einer fremden Instanz einsetzen.
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');
const { throttlePosts, log } = require('./acp-helpers.cjs');

const [baseArg, NAME] = process.argv.slice(2);
if (!baseArg || !NAME) {
  console.error('usage: delete-user-group.cjs <baseUrl> <group-name>');
  process.exit(2);
}
const BASE = baseArg.replace(/\/$/, '');
const GAP = Number(process.env.LO_POST_GAP_MS || 0);

(async () => {
  const browser = await chromium.launch();
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  if (GAP) await throttlePosts(context, BASE, GAP);
  const page = await context.newPage();
  page.setDefaultTimeout(GAP ? 300000 : 60000);
  page.on('request', (r) => { if (!['GET', 'POST'].includes(r.method())) log(`${r.method()} ${new URL(r.url()).pathname}`); });
  page.on('response', (r) => { if (r.request().method() === 'DELETE') log(`DELETE ${r.status()} ${new URL(r.url()).pathname}`); });
  await acpLogin(page, BASE);

  const groups = async () => {
    await page.goto(`${BASE}/acp/index.php?user-group-list/`, { waitUntil: 'networkidle' });
    return page.$$eval('table tbody tr', (rows) => rows.map((r) => {
      const cells = [...r.querySelectorAll('td')].map((c) => c.textContent.trim().replace(/\s+/g, ' '));
      return {
        id: cells[0] || '',
        name: r.querySelector('td.gridView__column--title')?.textContent.trim().replace(/\s+/g, ' ') || '',
        members: cells[2] ?? '',
      };
    }));
  };
  const before = await groups();
  const target = before.find((g) => g.name === NAME);
  if (!target) throw new Error(`group "${NAME}" not found`);
  log(`target: ID ${target.id}, members ${target.members}`);
  if (target.members !== '0') throw new Error(`group has members (${target.members}), not deleted`);

  await page.goto(`${BASE}/acp/index.php?user-group-edit/${target.id}/`, { waitUntil: 'networkidle' });
  await page.locator('.contentHeaderNavigation button.dropdownToggle').first().click();
  const del = page.locator('.dropdownMenu:visible [data-interaction=delete]');
  if (!(await del.count())) throw new Error('no delete interaction offered');
  await del.first().click();
  const dialog = page.locator('dialog[open]');
  await dialog.waitFor();
  const response = page.waitForResponse((r) => r.request().method() === 'DELETE', { timeout: GAP ? 300000 : 60000 });
  await dialog.locator('.dialog__control button.button--primary, .dialog__control button[type=submit]').first().click();
  const resp = await response;
  if (resp.status() >= 300) throw new Error(`DELETE failed: HTTP ${resp.status()}`);
  await page.waitForLoadState('networkidle');

  const after = await groups();
  console.log(`groups: ${JSON.stringify(after.map(({ id, name, members }) => ({ id, name, members })))}`);
  if (after.some((g) => g.id === target.id)) throw new Error('group still listed');
  await browser.close();
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
