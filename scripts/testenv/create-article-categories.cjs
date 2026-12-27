'use strict';
// Legt Artikel-Kategorien für News und Guides über das ACP-Formular „Kategorie hinzufügen“ an (Core 6.2.9).
//   node scripts/testenv/create-article-categories.cjs <baseUrl>
// Felder auf der Testinstanz 2026-12-09 nur lesend ausgelesen: title, description, parentCategoryID, showOrder;
// isDisabled bleibt „Nein“, Rechte bleiben auf den Vorgaben (alle dürfen lesen). Vorhandene Titel werden
// übersprungen (wiederaufnehmbar). Anmeldung wie acp-login.cjs, LO_POST_GAP_MS wie install-package.cjs.
// Nur mit Freigabe auf einer fremden Instanz einsetzen.
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');
const { throttlePosts, log } = require('./acp-helpers.cjs');

const [baseArg] = process.argv.slice(2);
if (!baseArg) {
  console.error('usage: create-article-categories.cjs <baseUrl>');
  process.exit(2);
}
const BASE = baseArg.replace(/\/$/, '');
const GAP = Number(process.env.LO_POST_GAP_MS || 0);
const CATEGORIES = [
  { title: 'News', description: 'Neuigkeiten aus der Gilde und zu WoW Forever.', showOrder: 0 },
  { title: 'Guides', description: 'Anleitungen von Mitgliedern für Mitglieder.', showOrder: 1 },
  { title: 'Einsteiger', parent: 'Guides', description: 'Erste Schritte im Spiel und in der Gilde.', showOrder: 1 },
  { title: 'Klassen', parent: 'Guides', description: 'Talente, Rotation und Ausrüstung je Klasse.', showOrder: 2 },
  { title: 'Dungeons & Raids', parent: 'Guides', description: 'Taktiken und Vorbereitung für Instanzen.', showOrder: 3 },
  { title: 'Berufe', parent: 'Guides', description: 'Leveln, Rezepte und Materialien.', showOrder: 4 },
];

(async () => {
  const browser = await chromium.launch();
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  if (GAP) await throttlePosts(context, BASE, GAP);
  const page = await context.newPage();
  page.setDefaultTimeout(GAP ? 300000 : 60000);
  await acpLogin(page, BASE);

  const parentOptions = async () => page.$$eval('select[name=parentCategoryID] option', (os) => os.map((o) => ({
    value: o.value, title: o.textContent.replace(/ /g, ' ').trim(),
  })));
  for (const category of CATEGORIES) {
    await page.goto(`${BASE}/acp/index.php?article-category-add/`, { waitUntil: 'networkidle' });
    const options = await parentOptions();
    if (options.some((o) => o.title === category.title)) {
      log(`skip (exists): ${category.title}`);
      continue;
    }
    await page.fill('input[name=title]', category.title);
    await page.fill('textarea[name=description]', category.description);
    await page.fill('input[name=showOrder]', String(category.showOrder));
    if (category.parent) {
      const parent = options.find((o) => o.title === category.parent);
      if (!parent) throw new Error(`parent "${category.parent}" not found`);
      await page.selectOption('select[name=parentCategoryID]', parent.value);
    }
    const nav = page.waitForNavigation({ waitUntil: 'networkidle' });
    await page.click('.formSubmit input[type=submit], .formSubmit button[type=submit]');
    await nav;
    const errors = await page.$$eval('.innerError, p.error, woltlab-core-notice[type=error]', (e) => e.map((x) => x.textContent.trim()));
    if (errors.length) throw new Error(`${category.title}: form errors ${JSON.stringify(errors)}`);
    log(`created: ${category.title}`);
  }
  await page.goto(`${BASE}/acp/index.php?article-category-list/`, { waitUntil: 'networkidle' });
  const list = await page.$$eval('li[data-object-id]', (lis) => lis.map((li) => ({
    id: li.getAttribute('data-object-id'),
    title: (li.querySelector('.sortableNodeLabel a, a')?.textContent || '').trim(),
    parent: li.parentElement?.closest('li[data-object-id]')?.getAttribute('data-object-id') || '0',
  })));
  console.log(JSON.stringify(list));
  const missing = CATEGORIES.filter((c) => !list.some((l) => l.title === c.title));
  if (missing.length) throw new Error(`missing after run: ${missing.map((c) => c.title).join(', ')}`);
  await browser.close();
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
