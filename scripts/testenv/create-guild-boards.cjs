'use strict';
// Legt die Forenstruktur aus einer JSON-Vorgabe über das Forum-ACP (WoltLab Suite Forum 6.2.9, „Forum hinzufügen“) an.
//   node scripts/testenv/create-guild-boards.cjs <baseUrl> [vorgabe.json]
// Vorgabe: scripts/testenv/guild-forum-structure.json (Aufbau dort beschrieben). Einträge, deren Titel es schon gibt,
// werden übersprungen (wiederaufnehmbar). Je Eintrag: Seite laden, ggf. Rechte (ACL) je Gruppe setzen (eine Suche je
// Gruppe), absenden. Formularfelder auf der Testinstanz 2026-12-09 nur lesend ausgelesen: boardType (0 Forum,
// 1 Kategorie, 2 Link), title, description, externalURL (nur Link), parentID, isPrivate („Themen sind privat“),
// enableBestAnswer; Rechte im
// Reiter „Berechtigungen“ (#userPermissionsContainer: Suchfeld .aclSearchInput, Optionen .aclOption[data-option-name]
// mit label.grant / label.deny). Anmeldung wie acp-login.cjs, LO_POST_GAP_MS wie install-package.cjs.
// Nur mit Freigabe auf einer fremden Instanz einsetzen.
const fs = require('fs');
const path = require('path');
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');
const { throttlePosts, log } = require('./acp-helpers.cjs');

const [baseArg, specArg] = process.argv.slice(2);
if (!baseArg) {
  console.error('usage: create-guild-boards.cjs <baseUrl> [structure.json]');
  process.exit(2);
}
const BASE = baseArg.replace(/\/$/, '');
const GAP = Number(process.env.LO_POST_GAP_MS || 0);
const spec = JSON.parse(fs.readFileSync(specArg || path.join(__dirname, 'guild-forum-structure.json'), 'utf8'));
const TYPES = { board: '0', category: '1', link: '2' };
// LO_DRY_RUN=<Titel>: nur diesen Eintrag ausfüllen (ohne übergeordnetes Forum), nicht absenden – prüft die Selektoren
const DRY = process.env.LO_DRY_RUN || '';

(async () => {
  const browser = await chromium.launch();
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  if (GAP) await throttlePosts(context, BASE, GAP);
  const page = await context.newPage();
  page.setDefaultTimeout(GAP ? 300000 : 60000);
  await acpLogin(page, BASE);

  const boards = async () => {
    await page.goto(`${BASE}/forum/acp/index.php?board-list/`, { waitUntil: 'networkidle' });
    return page.$$eval('li[data-object-id]', (lis) => lis.map((li) => ({
      id: li.getAttribute('data-object-id'),
      title: (li.querySelector('.sortableNodeLabel a, a')?.textContent || '').trim(),
      parent: li.parentElement?.closest('li[data-object-id]')?.getAttribute('data-object-id') || '0',
    })));
  };

  let existing = await boards();
  log(`boards before: ${existing.length}`);
  for (const entry of spec.boards) {
    if (DRY && entry.title !== DRY) continue;
    if (existing.some((b) => b.title === entry.title)) {
      log(`skip (exists): ${entry.title}`);
      continue;
    }
    await page.goto(`${BASE}/forum/acp/index.php?board-add/`, { waitUntil: 'networkidle' });
    await page.check(`input[name=boardType][value="${TYPES[entry.type]}"]`);
    await page.fill('input[name=title]', entry.title);
    await page.fill('textarea[name=description]', entry.description || '');
    if (entry.type === 'link') {
      // Zieladresse; {base} = Basisadresse der Instanz (Bewerbungsseite des Bewerbungs-Pakets, E9 2026-12-10)
      await page.fill('input[name=externalURL]', (entry.externalURL || '').replace('{base}', BASE));
    }
    if (entry.parent && !DRY) {
      const value = await page.$eval('select[name=parentID]', (s, title) => {
        const o = [...s.options].find((x) => x.textContent.replace(/ /g, ' ').trim() === title);
        return o ? o.value : null;
      }, entry.parent);
      if (!value) throw new Error(`parent "${entry.parent}" not in parentID`);
      await page.selectOption('select[name=parentID]', value);
    }
    for (const flag of ['isPrivate', 'enableBestAnswer']) {
      if (!entry[flag]) continue;
      // Reiter kann verborgen sein: Zustand direkt setzen
      await page.$eval(`input[name=${flag}]`, (i) => { i.checked = true; i.dispatchEvent(new Event('change', { bubbles: true })); });
    }
    if (entry.acl) {
      await page.locator('.tabMenu a').filter({ hasText: 'Berechtigungen' }).first().click();
      const container = page.locator('#userPermissionsContainer');
      for (const [group, options] of Object.entries(entry.acl)) {
        const input = container.locator('.aclSearchInput');
        await input.fill('');
        await input.pressSequentially(group.slice(0, 3), { delay: 60 });
        const item = page.locator(`.dropdownMenu:visible li[data-type=group][data-label="${group}"]`);
        await item.waitFor();
        await item.click();
        const active = container.locator('.aclList li.active');
        if ((await active.getAttribute('data-label')) !== group) throw new Error(`ACL: ${group} not active`);
        for (const [option, value] of Object.entries(options)) {
          const row = container.locator(`.aclPermissionList .aclOption[data-option-name="${option}"]`);
          if (!(await row.count())) throw new Error(`ACL option ${option} missing`);
          await row.locator(`label.${value}`).click();
          if (!(await row.locator(`input[data-type=${value}]`).isChecked())) throw new Error(`ACL ${group}/${option} not set`);
        }
        log(`acl ${entry.title}: ${group} ${JSON.stringify(options)}`);
      }
    }
    if (DRY) {
      log(`dry run: ${entry.title} filled, not submitted; parsed boards: ${JSON.stringify(existing.slice(0, 4))}`);
      break;
    }
    const nav = page.waitForNavigation({ waitUntil: 'networkidle' });
    await page.click('.formSubmit input[type=submit], .formSubmit button[type=submit]');
    await nav;
    const errors = await page.$$eval('.innerError, p.error, woltlab-core-notice[type=error]', (e) => e.map((x) => x.textContent.trim()));
    if (errors.length) throw new Error(`${entry.title}: form errors ${JSON.stringify(errors)}`);
    existing = await boards();
    const created = existing.find((b) => b.title === entry.title);
    if (!created) throw new Error(`${entry.title}: not in the board list after saving`);
    log(`created: ${entry.title} (ID ${created.id}, parent ${created.parent})`);
  }
  console.log(JSON.stringify(existing));
  await browser.close();
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
