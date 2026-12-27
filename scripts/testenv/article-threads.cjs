'use strict';
// Diskussionsthemen für Artikel (WoltLab Suite Forum 6.2.9): Forum je Artikel-Kategorie setzen, Nachhol-Lauf starten.
//   node scripts/testenv/article-threads.cjs <baseUrl> boards ['{"News":"Ankündigungen","Hilfe":"Guides & Hilfe",…}']
//   node scripts/testenv/article-threads.cjs <baseUrl> message
//   node scripts/testenv/article-threads.cjs <baseUrl> rebuild
// boards:  setzt in „Kategorie bearbeiten“ das Auswahlfeld „Forum“ (nur vorhanden, wenn die Option „Einheitliches Forum
//          für alle Kategorien verwenden“ auf Nein steht: set-acp-option.cjs <baseUrl> wbb_article_thread_single_board 0),
//          speichert nur bei Abweichung, lädt neu und liest zurück. LO_DRY_RUN=1: nur lesen, nichts speichern.
// message: Startbeitrag ohne Zitat des Teasers (die Artikelkarte [wsa] zeigt ihn schon): setzt für jede Sprache in
//          „Texte verwalten“ zu wbb.thread.articleThread.message „Eigene Version verwenden“ auf Ja, Inhalt = Original ohne
//          <woltlab-quote>…</woltlab-quote>, und liest zurück. Gilt nur für danach angelegte Themen, also vor rebuild.
//          Zurück: im selben Dialog „Eigene Version verwenden“ auf Nein. LO_DRY_RUN=1: nur anzeigen.
// rebuild: startet unter „Anzeigen aktualisieren“ genau einen Lauf, „Diskussions-Themen für Artikel aktualisieren“
//          (wbb\system\worker\ArticleThreadsRebuildDataWorker), und wartet auf den Abschluss.
// Beschrieben in docs/article-threads.md. Anmeldung wie acp-login.cjs, LO_POST_GAP_MS wie install-package.cjs.
// Nur mit Freigabe auf einer fremden Instanz einsetzen.
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');
const { throttlePosts, log } = require('./acp-helpers.cjs');

const [baseArg, mode, mapArg] = process.argv.slice(2);
if (!baseArg || !['boards', 'message', 'rebuild'].includes(mode)) {
  console.error('usage: article-threads.cjs <baseUrl> boards [json] | message | rebuild');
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
  } else if (mode === 'message') {
    const ITEM = 'wbb.thread.articleThread.message';
    const PREFIX = 'wcf\\acp\\action\\LanguageItemEditAction_';
    const list = `${BASE}/acp/index.php?language-item-list/&filters[languageItem]=${ITEM}`;
    const field = (name) => page.locator(`dialog[open] [name="${`${PREFIX}${name}`.replace(/\\/g, '\\\\')}"]`);
    const open = async (id) => {
      await page.goto(list, { waitUntil: 'networkidle' });
      await page.locator(`tr[data-object-id="${id}"] .gridView__rowLink`).first().click();
      await field('languageItemValue').waitFor();
    };
    const state = async () => ({
      original: await field('languageItemValue').inputValue(),
      use: await field('languageUseCustomValue').evaluateAll((r) => r.find((x) => x.checked)?.value),
      custom: await field('languageCustomItemValue').inputValue(),
    });
    await page.goto(list, { waitUntil: 'networkidle' });
    const rows = await page.$$eval('table tbody tr', (rs) => rs.map((r) => ({ id: r.dataset.objectId, cells: [...r.querySelectorAll('td')].map((c) => c.innerText.trim()) })));
    const items = rows.filter((r) => r.cells[0] === ITEM);
    if (!items.length) throw new Error(`${ITEM} not found`);
    for (const { id, cells } of items) {
      await open(id);
      const before = await state();
      const wanted = before.original.replace(/\s*<woltlab-quote>[\s\S]*<\/woltlab-quote>\s*$/, '');
      if (wanted === before.original || !wanted.includes('[wsa]')) throw new Error(`${cells[1]}: unexpected original text`);
      if (before.use === '1') {
        if (before.custom.trim() !== wanted) throw new Error(`${cells[1]}: another custom text is in use, nothing changed`);
        log(`unchanged: ${cells[1]} (${id})`);
        continue;
      }
      if (DRY) { log(`dry run: ${cells[1]} (${id}) -> ${wanted}`); continue; }
      await field('languageUseCustomValue').and(page.locator('[value="1"]')).evaluate((e) => (e.labels[0] || e).click());
      await field('languageCustomItemValue').fill(wanted);
      const saved = page.waitForResponse((r) => r.request().method() === 'POST' && r.url().includes('language-item-edit'));
      await page.locator('dialog[open] .dialog__control__button--primary, dialog[open] .formSubmit .buttonPrimary').first().click();
      const response = await saved;
      if (response.status() !== 200) throw new Error(`${cells[1]}: HTTP ${response.status()}`);
      await page.waitForTimeout(1000);
      await open(id);
      const after = await state();
      if (after.use !== '1' || after.custom.trim() !== wanted || after.original !== before.original) throw new Error(`${cells[1]}: read back ${JSON.stringify(after)}`);
      log(`set: ${cells[1]} (${id}) -> ${after.custom}`);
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
