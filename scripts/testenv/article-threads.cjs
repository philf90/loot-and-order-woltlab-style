'use strict';
// Diskussionsthemen für Artikel (WoltLab Suite Forum 6.2.9): Forum je Artikel-Kategorie setzen, Nachhol-Lauf starten.
//   node scripts/testenv/article-threads.cjs <baseUrl> boards ['{"News":"Ankündigungen","Hilfe":"Guides & Hilfe",…}']
//   node scripts/testenv/article-threads.cjs <baseUrl> rebuild
// boards:  setzt in „Kategorie bearbeiten“ das Auswahlfeld „Forum“ (nur vorhanden, wenn die Option „Einheitliches Forum
//          für alle Kategorien verwenden“ auf Nein steht: set-acp-option.cjs <baseUrl> wbb_article_thread_single_board 0),
//          speichert nur bei Abweichung, lädt neu und liest zurück. LO_DRY_RUN=1: nur lesen, nichts speichern.
// rebuild: startet unter „Anzeigen aktualisieren“ genau einen Lauf, „Diskussions-Themen für Artikel aktualisieren“
//          (wbb\system\worker\ArticleThreadsRebuildDataWorker), und wartet auf den Abschluss.
// Beschrieben in docs/article-threads.md. Anmeldung wie acp-login.cjs, LO_POST_GAP_MS wie install-package.cjs.
// Nur mit Freigabe auf einer fremden Instanz einsetzen.
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');
const { throttlePosts, log } = require('./acp-helpers.cjs');

const [baseArg, mode, mapArg] = process.argv.slice(2);
if (!baseArg || !['boards', 'rebuild'].includes(mode)) {
  console.error('usage: article-threads.cjs <baseUrl> boards [json] | rebuild');
  process.exit(2);
}
const BASE = baseArg.replace(/\/$/, '');
const GAP = Number(process.env.LO_POST_GAP_MS || 0);
const DRY = Boolean(process.env.LO_DRY_RUN);
const WORKER = 'wbb\\system\\worker\\ArticleThreadsRebuildDataWorker';
const GUIDES = 'Guides & Hilfe';
const MAP = mapArg ? JSON.parse(mapArg) : {
  News: 'Ankündigungen', Hilfe: GUIDES, Guides: GUIDES, Einsteiger: GUIDES, Klassen: GUIDES, 'Dungeons & Raids': GUIDES, Berufe: GUIDES,
};
const clean = (s) => s.replace(/\u00a0/g, ' ').trim();

(async () => {
  const browser = await chromium.launch();
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  if (GAP) await throttlePosts(context, BASE, GAP);
  const page = await context.newPage();
  page.setDefaultTimeout(GAP ? 300000 : 60000);
  await acpLogin(page, BASE);

  if (mode === 'boards') {
    await page.goto(`${BASE}/acp/index.php?article-category-list/`, { waitUntil: 'networkidle' });
    const cats = await page.$$eval('li[data-object-id]', (lis) => lis.map((li) => ({ id: li.getAttribute('data-object-id'), title: (li.querySelector('a')?.textContent || '').trim() })));
    const missing = Object.keys(MAP).filter((t) => !cats.some((c) => c.title === t));
    if (missing.length) throw new Error(`categories missing: ${missing.join(', ')}`);
    log(`not in the map: ${cats.filter((c) => !MAP[c.title]).map((c) => c.title).join(', ') || 'none'}`);
    // das Forum-Feld über seine Bezeichnung und die Forentitel finden
    const read = () => page.evaluate(() => {
      const s = [...document.querySelectorAll('#content form select')].find((x) => /board/i.test(x.name));
      return s ? { name: s.name, value: s.value, text: s.selectedOptions[0]?.textContent || '', options: [...s.options].map((o) => ({ value: o.value, title: o.textContent })) } : null;
    });
    for (const [title, board] of Object.entries(MAP)) {
      const { id } = cats.find((c) => c.title === title);
      const url = `${BASE}/acp/index.php?article-category-edit/${id}/`;
      await page.goto(url, { waitUntil: 'networkidle' });
      const field = await read();
      if (!field) throw new Error(`${title}: no board field (option wbb_article_thread_single_board still on?)`);
      const target = field.options.filter((o) => clean(o.title) === board);
      if (target.length !== 1) throw new Error(`${title}: board "${board}" found ${target.length} times`);
      if (field.value === target[0].value) { log(`unchanged: ${title} (${id}) -> ${board} (${field.value})`); continue; }
      if (DRY) { log(`dry run: ${title} (${id}) ${field.name}: ${clean(field.text)} -> ${board} (${target[0].value})`); continue; }
      await page.selectOption(`select[name="${field.name}"]`, target[0].value);
      const nav = page.waitForNavigation({ waitUntil: 'networkidle' });
      await page.click('#content .formSubmit [type=submit]');
      await nav;
      const errors = await page.$$eval('.innerError, p.error, woltlab-core-notice[type=error]', (e) => e.map((x) => x.textContent.trim()));
      if (errors.length) throw new Error(`${title}: ${JSON.stringify(errors)}`);
      await page.goto(url, { waitUntil: 'networkidle' });
      const after = await read();
      if (after.value !== target[0].value) throw new Error(`${title}: read back ${after.value}`);
      log(`set: ${title} (${id}) ${clean(field.text)} -> ${board} (${after.value})`);
    }
  } else {
    await page.goto(`${BASE}/acp/index.php?rebuild-data/`, { waitUntil: 'networkidle' });
    const button = page.locator('.jsRebuildDataWorker').filter({ hasText: /./ }).and(page.locator(`[data-class-name="${WORKER.replace(/\\/g, '\\\\')}"]`));
    if ((await button.count()) !== 1) throw new Error('worker button not found');
    let done = false;
    page.on('response', async (r) => {
      if (r.request().method() !== 'POST' || !/worker/i.test(r.url())) return;
      const d = await r.json().catch(() => null);
      log(`worker HTTP ${r.status()} ${d ? `progress=${d.progress} loop=${d.loopCount}` : 'non-JSON'}`);
      if (r.status() === 200 && d && Number(d.progress) >= 100) done = true;
    });
    await button.click();
    for (let i = 0; i < 300 && !done; i++) await page.waitForTimeout(1000);
    if (!done) throw new Error('worker did not report 100 %');
    await page.waitForTimeout(1500);
    log(`dialog: ${(await page.locator('.dialogContainer:visible, woltlab-core-dialog[open], dialog[open]').allInnerTexts()).join(' | ').replace(/\s+/g, ' ').slice(0, 200)}`);
  }
  await browser.close();
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
