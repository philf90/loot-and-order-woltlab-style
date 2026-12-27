'use strict';
// Legt die Benutzergruppe „Offizier“ als Kopie einer Vorlage (Standard: „Moderatoren“) an und gibt ihr die Rechte des
// Roster-Pakets.
//   node scripts/testenv/create-officer-group.cjs <baseUrl> [Vorlage]
// Ablauf (Core 6.2.9, lokal 2026-12-09 ausgelesen):
//   1. ACP → Benutzergruppe der Vorlage bearbeiten → „Mehr Optionen“ → „Kopieren“ (UserGroupCopyAction):
//      Mitglieder kopieren: Nein, Berechtigungen kopieren: Ja, Objekt-Berechtigungen (ACL, z. B. Foren) kopieren: Ja.
//      Der Core legt „<Vorlage> (2)“ an und leitet auf deren Bearbeitungsseite weiter.
//   2. Bearbeitungsseite: Name, Beschreibung und die Rechte aus RIGHTS setzen, speichern, danach nachlesen.
// Bricht ab, wenn es schon eine Gruppe dieses Namens gibt. Anmeldung wie acp-login.cjs, LO_POST_GAP_MS wie
// install-package.cjs. Nur mit Freigabe auf einer fremden Instanz einsetzen.
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');
const { throttlePosts, log } = require('./acp-helpers.cjs');

const [baseArg, template = 'Moderatoren'] = process.argv.slice(2);
if (!baseArg) {
  console.error('usage: create-officer-group.cjs <baseUrl> [template-group-name]');
  process.exit(2);
}
const BASE = baseArg.replace(/\/$/, '');
const GAP = Number(process.env.LO_POST_GAP_MS || 0);
const NAME = 'Offizier';
const DESCRIPTION = 'Gildenoffiziere von Loot & Order: moderieren das Forum wie die Moderatoren, sehen private '
  + 'Bewerbungen und den Offiziersbereich, ordnen im ACP Charaktere Benutzern zu.';
// Rechte zusätzlich zur Vorlage: ACP-Zugang nur für die Roster-Zuordnung (ohne weitere admin.*-Rechte zeigt das ACP
// nur „Charaktere zuordnen“, lokal mit 0.5.0 geprüft), Roster-Seite sehen. Seit 2026-12-27 eigene Artikel (News) mit
// eigenen Bildern (docs/article-threads.md).
const RIGHTS = {
  'admin.general.canUseAcp': '1',
  'admin.lootandorder.canAssignCharacters': '1',
  'user.lootandorder.canViewRoster': '1',
  'admin.content.article.canManageOwnArticles': '1',
  'admin.content.cms.canUseMedia': '1',
  'admin.content.cms.canManageMedia': '1',
  'admin.content.cms.canOnlyAccessOwnMedia': '1',
};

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

  // 1. Kopie anlegen
  await page.goto(`${BASE}/acp/index.php?user-group-edit/${source.id}/`, { waitUntil: 'networkidle' });
  await page.locator('.contentHeaderNavigation button.dropdownToggle').first().click();
  await page.locator('.dropdownMenu:visible button[data-interaction=copy]').click();
  const dialog = page.locator('dialog[open]');
  await dialog.waitFor();
  const choose = async (field, yes) => {
    const id = `wcf\\acp\\action\\UserGroupCopyAction_${field}${yes ? '' : '_no'}`;
    // Backslashes der Form-Builder-IDs für den CSS-Selektor verdoppeln
    await dialog.locator(`.flexibleButtonGroup label[for="${id.replace(/\\/g, '\\\\')}"]`).click();
  };
  await choose('copyMembers', false);
  await choose('copyUserGroupOptions', true);
  await choose('copyACLOptions', true);
  // Der Core leitet 2 s nach dem Speichern auf die Bearbeitungsseite der neuen Gruppe weiter
  const nav = page.waitForURL((url) => {
    const m = String(url).match(/user-group-edit\/(\d+)\//);
    return m !== null && m[1] !== source.id;
  }, { timeout: GAP ? 300000 : 60000 });
  await dialog.locator('.dialog__control button[type=submit], .formSubmit button[type=submit], button.button--primary').first().click();
  await nav;
  const newId = page.url().match(/user-group-edit\/(\d+)\//)[1];
  if (newId === source.id) throw new Error('still on the template group');
  log(`copy created: ID ${newId}`);

  // 2. Name, Beschreibung, Rechte
  await page.waitForLoadState('networkidle');
  // Der Name der Vorlage ist eine Sprachvariable, das Feld ist daher mehrsprachig (Sprachauswahl vor dem Feld).
  // „einsprachig“ wählen: der Name wird ein fester Text in allen Sprachen.
  const toggle = page.locator('.inputAddon[data-input-id=groupName] .dropdownToggle');
  if (await toggle.count()) {
    await toggle.click();
    await page.locator('.dropdownMenu:visible li').filter({ hasText: 'einsprachig' }).first().click();
    log('name field switched to monolingual');
  }
  await page.fill('#groupName', NAME);
  await page.fill('#groupDescription', DESCRIPTION);
  const missing = await page.evaluate((rights) => {
    const miss = [];
    for (const [name, value] of Object.entries(rights)) {
      const inputs = [...document.querySelectorAll(`input[name="values[${name}]"]`)];
      const target = inputs.find((i) => i.value === value);
      if (!target) { miss.push(name); continue; }
      target.checked = true;
      target.dispatchEvent(new Event('change', { bubbles: true }));
    }
    return miss;
  }, RIGHTS);
  if (missing.length) throw new Error(`options not found: ${missing.join(', ')}`);
  const saved = page.waitForNavigation({ waitUntil: 'networkidle' });
  await page.click('.formSubmit input[type=submit], .formSubmit button[type=submit]');
  await saved;
  const errors = await page.$$eval('.innerError, p.error, woltlab-core-notice[type=error]', (e) => e.map((x) => x.textContent.trim()));
  if (errors.length) throw new Error(`form errors: ${JSON.stringify(errors)}`);

  // nachlesen
  await page.goto(`${BASE}/acp/index.php?user-group-edit/${newId}/`, { waitUntil: 'networkidle' });
  const state = await page.evaluate((names) => ({
    name: document.querySelector('#groupName')?.value,
    values: Object.fromEntries(names.map((n) => [n, [...document.querySelectorAll(`input[name="values[${n}]"]`)].find((i) => i.checked)?.value ?? null])),
    admin: [...document.querySelectorAll('input[name^="values[admin."]')].filter((i) => i.checked && i.value === '1').map((i) => i.name.slice(7, -1)),
    mod: [...document.querySelectorAll('input[name^="values[mod."]')].filter((i) => i.checked && i.value === '1').length,
  }), Object.keys(RIGHTS));
  console.log(`group ${newId}: ${JSON.stringify(state)}`);
  const bad = Object.entries(RIGHTS).filter(([n, v]) => state.values[n] !== v);
  if (state.name !== NAME || bad.length) throw new Error(`verification failed: ${JSON.stringify(bad)}`);
  const after = await groups();
  console.log(`groups: ${JSON.stringify(after)}`);
  await browser.close();
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
