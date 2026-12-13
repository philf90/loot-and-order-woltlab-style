'use strict';
// Legt die Benutzergruppe „Gildenmitglied“ als Kopie von „Registrierte Benutzer“ an (docs/guild-member-group.md §3,
// Entscheidung des Inhabers 2026-12-13 „Zu 1: Gruppe soll Gildenmitglied heißen“).
//   node scripts/testenv/create-guild-member-group.cjs <baseUrl> [Vorlage]
// Ablauf wie create-officer-group.cjs (Core 6.2.9, UserGroupCopyAction): Mitglieder kopieren Nein, Berechtigungen Ja,
// Objekt-Berechtigungen (ACL) Ja. Danach Name und Beschreibung einsprachig, Priorität 50, speichern, nachlesen.
// Keine Rechte werden geändert: die Kopie hat genau die Rechte der Vorlage (Vergleich danach mit
// dump-group-permissions.cjs). Bricht ab, wenn es schon eine Gruppe dieses Namens gibt. Anmeldung wie acp-login.cjs,
// LO_POST_GAP_MS wie install-package.cjs. Nur mit Freigabe auf einer fremden Instanz einsetzen.
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');
const { throttlePosts, log } = require('./acp-helpers.cjs');

const [baseArg, template = 'Registrierte Benutzer'] = process.argv.slice(2);
if (!baseArg) {
  console.error('usage: create-guild-member-group.cjs <baseUrl> [template-group-name]');
  process.exit(2);
}
const BASE = baseArg.replace(/\/$/, '');
const GAP = Number(process.env.LO_POST_GAP_MS || 0);
const NAME = 'Gildenmitglied';
const DESCRIPTION = 'Mitglieder der Gilde Loot & Order mit mindestens einem nachgewiesenen Charakter im Gildenroster.';
const PRIORITY = '50';

(async () => {
  const browser = await chromium.launch();
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  if (GAP) await throttlePosts(context, BASE, GAP);
  const page = await context.newPage();
  page.setDefaultTimeout(GAP ? 300000 : 60000);
  await acpLogin(page, BASE);

  const groups = async () => {
    await page.goto(`${BASE}/acp/index.php?user-group-list/`, { waitUntil: 'networkidle' });
    return page.$$eval('table tbody tr', (rows) => rows.map((r) => ({
      id: r.querySelector('td')?.textContent.trim() || '',
      name: r.querySelector('td.gridView__column--title')?.textContent.trim().replace(/\s+/g, ' ') || '',
    })));
  };
  const before = await groups();
  if (before.some((g) => g.name === NAME)) throw new Error(`group "${NAME}" already exists`);
  const source = before.find((g) => g.name === template);
  if (!source) throw new Error(`template group "${template}" not found`);
  log(`template: ${template} (ID ${source.id})`);

  await page.goto(`${BASE}/acp/index.php?user-group-edit/${source.id}/`, { waitUntil: 'networkidle' });
  await page.locator('.contentHeaderNavigation button.dropdownToggle').first().click();
  await page.locator('.dropdownMenu:visible button[data-interaction=copy]').click();
  const dialog = page.locator('dialog[open]');
  await dialog.waitFor();
  const choose = async (field, yes) => {
    const id = `wcf\\acp\\action\\UserGroupCopyAction_${field}${yes ? '' : '_no'}`;
    await dialog.locator(`.flexibleButtonGroup label[for="${id.replace(/\\/g, '\\\\')}"]`).click();
  };
  await choose('copyMembers', false);
  await choose('copyUserGroupOptions', true);
  await choose('copyACLOptions', true);
  const nav = page.waitForURL((url) => {
    const m = String(url).match(/user-group-edit\/(\d+)\//);
    return m !== null && m[1] !== source.id;
  }, { timeout: GAP ? 300000 : 60000 });
  await dialog.locator('.dialog__control button[type=submit], .formSubmit button[type=submit], button.button--primary').first().click();
  await nav;
  const newId = page.url().match(/user-group-edit\/(\d+)\//)[1];
  if (newId === source.id) throw new Error('still on the template group');
  log(`copy created: ID ${newId}`);

  await page.waitForLoadState('networkidle');
  for (const field of ['groupName', 'groupDescription']) {
    const toggle = page.locator(`.inputAddon[data-input-id=${field}] .dropdownToggle`);
    if (await toggle.count()) {
      await toggle.click();
      await page.locator('.dropdownMenu:visible li').filter({ hasText: 'einsprachig' }).first().click();
      log(`${field} switched to monolingual`);
    }
  }
  await page.fill('#groupName', NAME);
  await page.fill('#groupDescription', DESCRIPTION);
  await page.fill('#priority', PRIORITY);
  const saved = page.waitForNavigation({ waitUntil: 'networkidle' });
  await page.click('.formSubmit input[type=submit], .formSubmit button[type=submit]');
  await saved;
  const errors = await page.$$eval('.innerError, p.error, woltlab-core-notice[type=error]', (e) => e.map((x) => x.textContent.trim()));
  if (errors.length) throw new Error(`form errors: ${JSON.stringify(errors)}`);

  await page.goto(`${BASE}/acp/index.php?user-group-edit/${newId}/`, { waitUntil: 'networkidle' });
  const state = await page.evaluate(() => ({
    name: document.querySelector('#groupName')?.value,
    description: document.querySelector('#groupDescription')?.value,
    priority: document.querySelector('#priority')?.value,
    adminYes: [...document.querySelectorAll('input[name^="values[admin."]')].filter((i) => i.checked && i.value === '1').map((i) => i.name.slice(7, -1)),
    modYes: [...document.querySelectorAll('input[name^="values[mod."]')].filter((i) => i.checked && i.value === '1').map((i) => i.name.slice(7, -1)),
  }));
  console.log(`group ${newId}: ${JSON.stringify(state)}`);
  if (state.name !== NAME || state.description !== DESCRIPTION || state.priority !== PRIORITY) {
    throw new Error('verification of name/description/priority failed');
  }
  const after = await groups();
  console.log(`groups: ${JSON.stringify(after)}`);
  await browser.close();
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
