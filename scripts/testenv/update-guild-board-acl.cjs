'use strict';
// Gleicht die Gruppenrechte (ACL) vorhandener Foren an die Vorgabe an (WoltLab Suite Forum 6.2.9, „Forum bearbeiten“).
//   node scripts/testenv/update-guild-board-acl.cjs <baseUrl> [vorgabe.json]
// Für jeden Eintrag der Vorgabe mit „acl“: Forum über den Titel in der Forenliste suchen, im Reiter „Berechtigungen“
// jede Gruppe der Vorgabe auf genau die genannten Werte setzen; Werte und Gruppen, die im Forum stehen, aber nicht in
// der Vorgabe, werden entfernt („Standard“). Speichern, neu laden und zurücklesen. Einträge ohne Abweichung werden
// nicht gespeichert. Nur Gruppenrechte; Rechte einzelner Benutzer bleiben unberührt.
// Selektoren wie create-guild-boards.cjs; je Recht drei Optionsfelder inherited/grant/deny (Testinstanz 2026-12-09 gelesen). Anmeldung wie acp-login.cjs, LO_POST_GAP_MS wie install-package.cjs.
// Nur mit Freigabe auf einer fremden Instanz einsetzen.
const fs = require('fs');
const path = require('path');
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');
const { throttlePosts, log } = require('./acp-helpers.cjs');

const [baseArg, specArg] = process.argv.slice(2);
if (!baseArg) {
  console.error('usage: update-guild-board-acl.cjs <baseUrl> [structure.json]');
  process.exit(2);
}
const BASE = baseArg.replace(/\/$/, '');
const GAP = Number(process.env.LO_POST_GAP_MS || 0);
const spec = JSON.parse(fs.readFileSync(specArg || path.join(__dirname, 'guild-forum-structure.json'), 'utf8'));

(async () => {
  const browser = await chromium.launch();
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  if (GAP) await throttlePosts(context, BASE, GAP);
  const page = await context.newPage();
  page.setDefaultTimeout(GAP ? 300000 : 60000);
  await acpLogin(page, BASE);

  await page.goto(`${BASE}/forum/acp/index.php?board-list/`, { waitUntil: 'networkidle' });
  const boards = await page.$$eval('li[data-object-id]', (lis) => lis.map((li) => ({
    id: li.getAttribute('data-object-id'),
    title: (li.querySelector('.sortableNodeLabel a, a')?.textContent || '').trim(),
  })));
  const container = page.locator('#userPermissionsContainer');

  // aktuelle Gruppenrechte aus dem Reiter lesen: { Gruppe: { option: grant|deny } }
  const readAcl = async () => {
    const groups = await container.locator('.aclList li[data-type=group]').evaluateAll((lis) => lis.map((li) => li.getAttribute('data-label')));
    const result = {};
    for (const group of groups) {
      await container.locator(`.aclList li[data-type=group][data-label="${group}"]`).click();
      const values = await container.locator('.aclPermissionList .aclOption').evaluateAll((rows) => Object.fromEntries(rows
        .map((r) => [r.getAttribute('data-option-name'), r.querySelector('input[data-type=grant]')?.checked ? 'grant' : r.querySelector('input[data-type=deny]')?.checked ? 'deny' : null])
        .filter(([, v]) => v)));
      if (Object.keys(values).length) result[group] = values;
    }
    return result;
  };
  const selectGroup = async (group) => {
    const listed = container.locator(`.aclList li[data-type=group][data-label="${group}"]`);
    if (await listed.count()) {
      await listed.click();
    } else {
      const input = container.locator('.aclSearchInput');
      await input.fill('');
      await input.pressSequentially(group.slice(0, 3), { delay: 60 });
      const item = page.locator(`.dropdownMenu:visible li[data-type=group][data-label="${group}"]`);
      await item.waitFor();
      await item.click();
    }
    if ((await container.locator('.aclList li.active').getAttribute('data-label')) !== group) throw new Error(`ACL: ${group} not active`);
  };
  const same = (a, b) => JSON.stringify(Object.keys(a).sort().map((g) => [g, Object.entries(a[g]).sort()]))
    === JSON.stringify(Object.keys(b).sort().map((g) => [g, Object.entries(b[g]).sort()]));

  for (const entry of spec.boards.filter((e) => e.acl)) {
    const board = boards.find((b) => b.title === entry.title);
    if (!board) throw new Error(`${entry.title}: not in the board list`);
    const open = async () => {
      await page.goto(`${BASE}/forum/acp/index.php?board-edit/${board.id}/`, { waitUntil: 'networkidle' });
      await page.locator('.tabMenu a').filter({ hasText: 'Berechtigungen' }).first().click();
    };
    await open();
    const before = await readAcl();
    if (same(before, entry.acl)) {
      log(`unchanged: ${entry.title} (ID ${board.id})`);
      continue;
    }
    for (const group of new Set([...Object.keys(before), ...Object.keys(entry.acl)])) {
      await selectGroup(group);
      const wanted = entry.acl[group] || {};
      const rows = await container.locator('.aclPermissionList .aclOption').evaluateAll((r) => r.map((x) => x.getAttribute('data-option-name')));
      for (const option of Object.keys(wanted)) if (!rows.includes(option)) throw new Error(`ACL option ${option} missing`);
      for (const option of rows) {
        const row = container.locator(`.aclPermissionList .aclOption[data-option-name="${option}"]`);
        // je Recht drei Optionsfelder: inherited („Standard“), grant, deny
        const type = wanted[option] || 'inherited';
        const input = row.locator(`input[data-type=${type}]`);
        if (!(await input.isChecked())) await row.locator(`label.${type}`).click();
        if (!(await input.isChecked())) throw new Error(`ACL ${group}/${option}/${type} not set`);
      }
    }
    const nav = page.waitForNavigation({ waitUntil: 'networkidle' });
    await page.click('.formSubmit input[type=submit], .formSubmit button[type=submit]');
    await nav;
    const errors = await page.$$eval('.innerError, p.error, woltlab-core-notice[type=error]', (e) => e.map((x) => x.textContent.trim()));
    if (errors.length) throw new Error(`${entry.title}: form errors ${JSON.stringify(errors)}`);
    await open();
    const after = await readAcl();
    if (!same(after, entry.acl)) throw new Error(`${entry.title}: ACL after saving ${JSON.stringify(after)}`);
    log(`updated: ${entry.title} (ID ${board.id}) ${JSON.stringify(before)} -> ${JSON.stringify(after)}`);
  }
  await browser.close();
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
