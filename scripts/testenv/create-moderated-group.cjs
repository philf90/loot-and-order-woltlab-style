'use strict';
// Legt eine Testgruppe des Plugins „Moderierte Benutzergruppen“ (com.woltlab.wcf.moderatedUserGroup) im ACP an.
//   node scripts/testenv/create-moderated-group.cjs <baseUrl> <Gruppenname> <Gruppenleiter[,…]> [groupType]
// Formular ACP „Benutzergruppe hinzufügen“ (/acp/index.php?user-group-add/), Felder auf der Testinstanz 2026-12-08
// ausgelesen: groupName, groupDescription, groupType (4 geschlossen, 5 offen, 6 moderiert, 7 geschlossen moderiert),
// leader (Benutzernamen, kommagetrennt). Alle übrigen Felder und Rechte bleiben auf den Vorgaben des Formulars.
// Vorgabe groupType 6: Benutzer bewerben sich, Gruppenleiter bearbeiten Bewerbungen.
// Genau ein POST (Absenden). Bricht ab, wenn es schon eine Gruppe dieses Namens gibt. Anmeldung wie acp-login.cjs,
// LO_POST_GAP_MS wie install-package.cjs. Nur mit Freigabe auf einer fremden Instanz einsetzen.
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');
const { throttlePosts } = require('./acp-helpers.cjs');

const [baseArg, name, leader, type = '6'] = process.argv.slice(2);
if (!baseArg || !name || !leader) {
  console.error('usage: create-moderated-group.cjs <baseUrl> <name> <leader[,…]> [groupType]');
  process.exit(2);
}
const BASE = baseArg.replace(/\/$/, '');
const GAP = Number(process.env.LO_POST_GAP_MS || 0);
const DESCRIPTION = process.env.LO_GROUP_DESCRIPTION
  || 'Testgruppe für die Stilprüfung Loot & Order (Phase 8b). Kann nach der Abnahme gelöscht werden.';

(async () => {
  const browser = await chromium.launch();
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  if (GAP) await throttlePosts(context, BASE, GAP);
  const page = await context.newPage();
  page.setDefaultTimeout(GAP ? 300000 : 60000);
  await acpLogin(page, BASE);

  const groups = async () => {
    await page.goto(`${BASE}/acp/index.php?user-group-list/`, { waitUntil: 'networkidle' });
    // Core 6.2.9: GridView, erste Spalte ID, Titel in .gridView__column--title (lokal 2026-12-08 ausgelesen)
    return page.$$eval('table tbody tr', (rows) => rows.map((r) => ({
      id: r.querySelector('td')?.textContent.trim() || '',
      name: r.querySelector('td.gridView__column--title')?.textContent.trim().replace(/\s+/g, ' ') || '',
    })));
  };
  const before = await groups();
  if (before.some((g) => g.name.includes(name))) throw new Error(`group "${name}" already exists`);

  await page.goto(`${BASE}/acp/index.php?user-group-add/`, { waitUntil: 'networkidle' });
  await page.fill('#groupName', name);
  await page.fill('#groupDescription', DESCRIPTION);
  await page.selectOption('select[name=groupType]', type);
  await page.fill('#leader', leader);
  await page.keyboard.press('Escape'); // Vorschlagsliste des Feldes schließen
  const nav = page.waitForNavigation({ waitUntil: 'networkidle' });
  await page.click('.formSubmit input[type=submit]');
  await nav;
  const errors = await page.$$eval('.innerError, p.error', (e) => e.map((x) => x.textContent.trim()));
  const success = await page.$$eval('.success', (e) => e.map((x) => x.textContent.trim()));
  console.log(`submit: success=${JSON.stringify(success)} errors=${JSON.stringify(errors)}`);
  if (errors.length) throw new Error('form errors, group not saved');

  // maßgeblich ist die Gruppenliste (neue ID), nicht die Erfolgsmeldung
  const after = await groups();
  const created = after.filter((g) => !before.some((b) => b.id === g.id));
  console.log(`created: ${JSON.stringify(created)}`);
  if (!created.length) throw new Error('no new group in the list');
  await browser.close();
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
