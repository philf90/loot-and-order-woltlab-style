'use strict';
// Setzt nur den Titel vorhandener Raid-Guide-Artikel auf den Titel aus content/articles/raids/manifest.json (Core 6.2.9,
// ACP-Formular „Artikel bearbeiten“). Alle anderen Felder bleiben, wie das Formular sie lädt; nach dem Speichern werden
// Teaser, Status, Veröffentlichungszeit, Kategorie, Artikelbild, Teaser-Bild und Inhalt zurückgelesen und verglichen.
//   node scripts/testenv/set-raid-article-titles.cjs <baseUrl> <raid-id>=<artikel-id>[,…]
// Ein Artikel, dessen Titel weder der Manifest-Titel noch dieser mit dem früheren Zusatz „(WoW Forever)“ ist, wird nicht
// angefasst (Abbruch). LO_DRY_RUN=1 liest nur. Anmeldung wie acp-login.cjs; LO_POST_GAP_MS wie die übrigen Skripte
// (Testinstanz und Zielseite: 20000). Nur mit Freigabe auf einer fremden Instanz einsetzen.
const fs = require('fs');
const path = require('path');
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');
const { log, throttlePosts } = require('./acp-helpers.cjs');

const [baseArg, spec] = process.argv.slice(2);
if (!baseArg || !spec) {
  console.error('usage: set-raid-article-titles.cjs <baseUrl> <raid-id>=<article-id>[,…]');
  process.exit(2);
}
const BASE = baseArg.replace(/\/$/, '');
const GAP = Number(process.env.LO_POST_GAP_MS || 0);
const DRY = process.env.LO_DRY_RUN === '1';
const manifest = JSON.parse(fs.readFileSync(path.resolve(__dirname, '../../content/articles/raids/manifest.json'), 'utf8'));
const TARGETS = spec.split(',').map((e) => {
  const [raid, id] = e.split('=');
  const article = manifest.articles.find((a) => a.id === raid);
  if (!article || !(Number(id) > 0)) throw new Error(`invalid entry ${e}`);
  return { article, id: Number(id) };
});
// data-list-item-id vergibt der Editor bei jedem Laden neu
const normalize = (h) => h.replace(/ data-list-item-id="[^"]*"/g, '');

async function readForm(page, id) {
  await page.goto(`${BASE}/acp/index.php?article-edit/&id=${id}`, { waitUntil: 'networkidle' });
  await page.waitForFunction(() => !!require('WoltLabSuite/Core/Component/Ckeditor').getCkeditorById('content0', false));
  return page.evaluate(() => ({
    title: document.getElementById('title0')?.value,
    teaser: document.getElementById('teaser0')?.value,
    status: document.querySelector('input[name=publicationStatus]:checked')?.value,
    time: require('WoltLabSuite/Core/Date/Picker').getValue('time'),
    imageID: document.getElementById('imageID0')?.value,
    teaserImageID: document.getElementById('teaserImageID0')?.value,
    category: document.querySelector('select[name=categoryID]')?.selectedOptions[0]?.textContent.trim(),
    content: require('WoltLabSuite/Core/Component/Ckeditor').getCkeditorById('content0').getHtml(),
  }));
}

(async () => {
  const browser = await chromium.launch();
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  if (GAP) await throttlePosts(context, BASE, GAP);
  let loggedIn = false;
  let posts = 0;
  let blocked = 0;
  context.on('request', (r) => { if (r.method() === 'POST') posts++; });
  if (DRY) await context.route('**/*', (r) => (r.request().method() === 'POST' && loggedIn ? (blocked++, r.abort()) : r.continue()));
  const page = await context.newPage();
  page.setDefaultTimeout(GAP ? 300000 : 60000);
  const pageErrors = [];
  page.on('pageerror', (e) => pageErrors.push(e.message));
  page.on('dialog', (d) => { log(`dialog: ${d.message()}`); d.dismiss(); });
  await acpLogin(page, BASE);
  loggedIn = true;
  const result = [];
  for (const { article, id } of TARGETS) {
    const before = await readForm(page, id);
    if (before.title === article.title) {
      log(`article ${id}: title already "${article.title}", not saved`);
      result.push({ id, saved: false, title: before.title });
      continue;
    }
    if (before.title !== `${article.title} (WoW Forever)`) throw new Error(`article ${id}: unexpected title "${before.title}"`);
    if (DRY) {
      log(`article ${id}: "${before.title}" -> "${article.title}" (dry run, not saved)`);
      result.push({ id, saved: false, title: before.title });
      continue;
    }
    await page.fill('#title0', article.title);
    // Editor-Inhalt wie beim Absenden des Formulars übernehmen
    await page.evaluate(() => { document.getElementById('content0').value = require('WoltLabSuite/Core/Component/Ckeditor').getCkeditorById('content0').getHtml(); });
    const nav = page.waitForNavigation({ waitUntil: 'networkidle' });
    await page.click('.formSubmit input[type=submit], .formSubmit button[type=submit]');
    await nav;
    const errors = await page.$$eval('.innerError, p.error, woltlab-core-notice[type=error]', (e) => e.map((x) => x.textContent.trim()));
    if (errors.length) throw new Error(`article ${id}: form errors ${JSON.stringify(errors)}`);
    const after = await readForm(page, id);
    const changed = ['teaser', 'status', 'time', 'imageID', 'teaserImageID', 'category'].filter((k) => after[k] !== before[k]);
    if (normalize(after.content) !== normalize(before.content)) changed.push('content');
    if (after.title !== article.title || changed.length) throw new Error(`article ${id}: title "${after.title}", changed ${changed.join(', ')}`);
    log(`article ${id}: "${before.title}" -> "${after.title}", other fields unchanged`);
    result.push({ id, saved: true, title: after.title, status: after.status, time: after.time });
  }
  console.log(JSON.stringify(result));
  console.log('POST requests:', posts, 'blocked:', blocked, 'page errors:', pageErrors.length ? pageErrors : 'none');
  await browser.close();
})().catch((e) => { console.error('FAILED', e.message); process.exit(1); });
