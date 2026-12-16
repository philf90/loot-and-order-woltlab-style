'use strict';
// Legt die Raid-Guides aus content/articles/raids/ als Artikel an (Core 6.2.9, ACP):
//   1. Grafiken über die Mediathek hochladen (ACP „Medien“, Upload-Schaltfläche, MediaAction::upload),
//      danach Titel und Alternativtext setzen (MediaAction::update, wie der Medien-Editor des Core).
//      Ein schon hochgeladenes Medium, dessen Datei sich von der lokalen unterscheidet (SHA-256 der Auslieferung
//      über index.php?media/<id>/), wird ersetzt (MediaAction::replaceFile, wie „Datei ersetzen“ im Medien-Editor).
//   2. {{media:<datei>}} im Editor-HTML durch die Medien-IDs ersetzen.
//   3. Artikel über „Artikel hinzufügen“ (einsprachig, isMultilingual=0) in „Dungeons & Raids“ anlegen,
//      Status „nicht veröffentlicht“, Teaser-Bild = teaserImage aus dem Manifest (teaser/*.jpg; ohne Eintrag die
//      Übersichtsgrafik), Inhalt über getCkeditorById().setHtml().
//
//   node scripts/testenv/create-raid-articles.cjs <baseUrl> [raid-id …]
//
// Andere Artikel mit gleichem Aufbau (manifest.json, images/, teaser/): LO_ARTICLE_DIR, relativ zum Repository
// (Vorgabe content/articles/raids; z. B. content/articles/guides). Kategorie: manifest.categoryID (Vorgabe 6 =
// „Dungeons & Raids“); das Formular muss danach die Kategorie manifest.category zeigen, sonst bricht das Skript ab.
//
// Wiederaufnehmbar: Medien-IDs stehen in build/raid-articles/media-<host>.json (guides: build/guide-articles/);
// schon vorhandene Medien (gleicher Dateiname in der Medienliste) und Artikel (gleicher Titel in der Artikelliste) werden übersprungen.
// LO_PUBLICATION_STATUS (Vorgabe 0 = nicht veröffentlicht). LO_MEDIA_SIZE (Vorgabe large: Vorschaubild mit Link
// zum Original; original: Datei ohne Link). LO_UPDATE=1 ersetzt bei vorhandenen Artikeln Titel, Teaser, Bilder und
// Inhalt (Status und Kategorie bleiben). Anmeldung wie acp-login.cjs, LO_POST_GAP_MS wie die
// übrigen Skripte (Testinstanz: 20000). Nur mit Freigabe auf einer fremden Instanz einsetzen.
const crypto = require('crypto');
const fs = require('fs');
const path = require('path');
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');
const { throttlePosts, log } = require('./acp-helpers.cjs');

const [baseArg, ...only] = process.argv.slice(2);
if (!baseArg) {
  console.error('usage: create-raid-articles.cjs <baseUrl> [raid-id …]');
  process.exit(2);
}
const BASE = baseArg.replace(/\/$/, '');
const GAP = Number(process.env.LO_POST_GAP_MS || 0);
const STATUS = String(process.env.LO_PUBLICATION_STATUS ?? '0');
const SIZE = process.env.LO_MEDIA_SIZE || 'large';
if (!['small', 'medium', 'large', 'original'].includes(SIZE)) throw new Error(`LO_MEDIA_SIZE ${SIZE}`);
const UPDATE = process.env.LO_UPDATE === '1';
const ROOT = path.resolve(__dirname, '../..');
const SRC = path.join(ROOT, process.env.LO_ARTICLE_DIR || 'content/articles/raids');
const manifest = JSON.parse(fs.readFileSync(path.join(SRC, 'manifest.json'), 'utf8'));
const articles = manifest.articles.filter((a) => !only.length || only.includes(a.id));
if (!articles.length) throw new Error(`no article matches ${only.join(', ')}`);
// Bilder im Artikel (images/), Teaser-Bild für Listen und Karten und eigenes Artikelbild (teaser/, falls im Manifest)
const mediaOf = (a) => [...a.images, ...[a.teaserImage, a.articleImage].filter(Boolean)];
const FILE_PATH = Object.fromEntries(manifest.articles.flatMap(mediaOf).map((m) => [m.file, path.join(SRC, m.dir || 'images', m.file)]));
const filePath = (file) => { if (!FILE_PATH[file]) throw new Error(`${file} not in manifest`); return FILE_PATH[file]; };
const teaserFile = (a) => (a.teaserImage ? a.teaserImage.file : a.image);
// Artikelbild über dem Text: articleImage, sonst das Teaser-Bild
const articleImageFile = (a) => (a.articleImage ? a.articleImage.file : teaserFile(a));
// raids -> build/raid-articles (wie bisher), guides -> build/guide-articles
const STATE_FILE = path.join(ROOT, 'build', `${path.basename(SRC).replace(/s$/, '')}-articles`, `media-${new URL(BASE).host}.json`);
const state = fs.existsSync(STATE_FILE) ? JSON.parse(fs.readFileSync(STATE_FILE, 'utf8')) : {};
const saveState = () => {
  fs.mkdirSync(path.dirname(STATE_FILE), { recursive: true });
  fs.writeFileSync(STATE_FILE, JSON.stringify(state, null, 2) + '\n');
};
const clean = (s) => s.replace(/[­​]/g, '').replace(/\s+/g, ' ').trim();

async function mediaOnServer(page) {
  // Dateiname -> Medien-ID aus der ACP-Medienliste (alle Seiten)
  const found = {};
  for (let pageNo = 1; pageNo < 50; pageNo++) {
    await page.goto(`${BASE}/acp/index.php?media-list/&pageNo=${pageNo}`, { waitUntil: 'networkidle' });
    const rows = await page.$$eval('tr.jsMediaRow[data-object-id]', (trs) => trs
      .filter((tr) => tr.dataset.objectId !== '0')
      .map((tr) => ({ id: Number(tr.dataset.objectId), name: tr.querySelector('.columnFilename .box48 > div > p:first-child a')?.textContent || '' })));
    rows.forEach((r) => { found[clean(r.name)] = r.id; });
    // mediaList.tpl: <woltlab-core-pagination count="…"> nur bei mehr als einer Seite
    const pagination = page.locator('woltlab-core-pagination').first();
    const pages = (await pagination.count()) ? Number(await pagination.getAttribute('count')) || 1 : 1;
    if (!rows.length || pageNo >= pages) break;
  }
  return found;
}

async function upload(page, file) {
  await page.goto(`${BASE}/acp/index.php?media-list/`, { waitUntil: 'networkidle' });
  const response = page.waitForResponse((r) => r.url().includes('ajax-upload/') && r.request().method() === 'POST', { timeout: GAP ? 300000 : 60000 });
  await page.setInputFiles('#uploadButton input[type=file]', filePath(file));
  const r = await response;
  const text = await r.text();
  let data;
  try { data = JSON.parse(text); } catch (e) { throw new Error(`${file}: upload HTTP ${r.status()}, no JSON: ${text.slice(0, 200)}`); }
  const media = Object.values(data.returnValues?.media || {});
  const errors = data.returnValues?.errors || {};
  if (media.length !== 1 || Object.keys(errors).length) throw new Error(`${file}: upload failed ${JSON.stringify(errors).slice(0, 300)}`);
  if (media[0].filename !== file || !media[0].isImage) throw new Error(`${file}: unexpected upload result ${media[0].filename} isImage=${media[0].isImage}`);
  return media[0];
}

const sha256 = (buf) => crypto.createHash('sha256').update(buf).digest('hex');

async function serverMatches(page, mediaID, file) {
  const r = await page.request.get(`${BASE}/index.php?media/${mediaID}/`);
  if (!r.ok()) throw new Error(`${file}: media ${mediaID} HTTP ${r.status()}`);
  return sha256(await r.body()) === sha256(fs.readFileSync(filePath(file)));
}

async function replaceFile(page, mediaID, file) {
  // wie WoltLabSuite/Core/Media/Replace (Upload mit action "replaceFile" und objectIDs)
  const data = await page.evaluate(async ({ mediaID, file, b64 }) => {
    const bytes = Uint8Array.from(atob(b64), (c) => c.charCodeAt(0));
    const form = new FormData();
    form.append('__files[0]', new Blob([bytes], { type: 'image/png' }), file);
    form.append('actionName', 'replaceFile');
    form.append('className', 'wcf\\data\\media\\MediaAction');
    form.append('objectIDs[0]', String(mediaID));
    const url = `${window.WSC_API_URL}index.php?ajax-upload/&t=${require('WoltLabSuite/Core/Core').getXsrfToken()}`;
    const r = await fetch(url, { method: 'POST', body: form, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    return { status: r.status, text: await r.text() };
  }, { mediaID, file, b64: fs.readFileSync(filePath(file)).toString('base64') });
  let json;
  try { json = JSON.parse(data.text); } catch (e) { throw new Error(`${file}: replace HTTP ${data.status}, no JSON: ${data.text.slice(0, 200)}`); }
  const media = Object.values(json.returnValues?.media || {});
  if (media.length !== 1 || media[0].mediaID !== mediaID || Object.keys(json.returnValues?.errors || {}).length) {
    throw new Error(`${file}: replace failed ${data.text.slice(0, 300)}`);
  }
  return media[0];
}

async function describe(page, mediaID, title, altText) {
  // wie WoltLabSuite/Core/Media/Editor (_saveData): einsprachig, Sprache des Mediums bzw. der Sitzung
  return page.evaluate(async ({ mediaID, title, altText }) => {
    const Ajax = require('WoltLabSuite/Core/Ajax');
    const languageID = window.LANGUAGE_ID;
    await Ajax.dboAction('update', 'wcf\\data\\media\\MediaAction').objectIds([mediaID]).payload({
      title: { [languageID]: title },
      altText: { [languageID]: altText },
      caption: { [languageID]: '' },
      data: { captionEnableHtml: 0, categoryID: 0, isMultilingual: 0, languageID },
    }).dispatch();
    return languageID;
  }, { mediaID, title, altText });
}

function articleHtml(article) {
  // Platzhalter -> Medien-ID; bei einer Vorschaugröße zeigt src auf das Vorschaubild, denn der Core liest die Größe
  // aus „thumbnail=…“ im src (HtmlInputNodeImg::handleMedium()); nur dann verlinkt die Ausgabe auf das Original
  // (Lightbox, shared_bbcode_wsm.tpl)
  const html = fs.readFileSync(path.join(SRC, article.file), 'utf8').trim();
  return html.replace(/<img src="" class="woltlabSuiteMedia" data-media-id="\{\{media:([^}]+)\}\}" data-media-size="original"/g, (m, file) => {
    if (!state[file]) throw new Error(`no media ID for ${file}`);
    const id = state[file].mediaID;
    const src = SIZE === 'original' ? '' : `${BASE}/index.php?media/${id}/&amp;thumbnail=${SIZE}`;
    return `<img src="${src}" class="woltlabSuiteMedia" data-media-id="${id}" data-media-size="${SIZE}"`;
  });
}

async function articleIDs(page) {
  await page.goto(`${BASE}/acp/index.php?article-list/`, { waitUntil: 'networkidle' });
  return page.$$eval('tr.gridView__row[data-object-id]', (trs) => trs.map((tr) => ({
    id: Number(tr.dataset.objectId),
    title: (tr.querySelector('.gridView__column--title')?.textContent || '').replace(/\s+/g, ' ').trim(),
  })));
}

(async () => {
  const browser = await chromium.launch();
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  if (GAP) await throttlePosts(context, BASE, GAP);
  const page = await context.newPage();
  page.setDefaultTimeout(GAP ? 300000 : 60000);
  const pageErrors = [];
  page.on('pageerror', (e) => pageErrors.push(e.message));
  page.on('dialog', (d) => { log(`dialog: ${d.message()}`); d.dismiss(); });
  await acpLogin(page, BASE);

  const existing = await mediaOnServer(page);
  for (const article of articles) {
    for (const image of mediaOf(article)) {
      const entry = state[image.file] || (existing[image.file] ? { mediaID: existing[image.file], described: false } : null);
      if (entry) state[image.file] = entry;
      if (!entry) {
        const media = await upload(page, image.file);
        state[image.file] = { mediaID: media.mediaID, described: false };
        saveState();
        log(`uploaded ${image.file} -> ${media.mediaID} (${media.width}×${media.height})`);
      }
      else if (!(await serverMatches(page, entry.mediaID, image.file))) {
        if (!page.url().includes('/acp/')) await page.goto(`${BASE}/acp/index.php?media-list/`, { waitUntil: 'networkidle' });
        const media = await replaceFile(page, entry.mediaID, image.file);
        log(`replaced ${image.file} (${entry.mediaID}, ${media.width}×${media.height})`);
      }
      if (!state[image.file].described) {
        if (!page.url().includes('/acp/')) await page.goto(`${BASE}/acp/index.php?media-list/`, { waitUntil: 'networkidle' });
        await describe(page, state[image.file].mediaID, image.title, image.alt);
        state[image.file].described = true;
        saveState();
        log(`described ${image.file} (${state[image.file].mediaID})`);
      }
    }
  }

  const before = await articleIDs(page);
  const result = [];
  for (const article of articles) {
    // die Titelzelle enthält bei nicht veröffentlichten Artikeln zusätzlich das Abzeichen „Unveröffentlicht“
    // bis 2026-12-15 hießen die Artikel „Raid-Guide: <Raid> (WoW Forever)“ (Testinstanz noch so); beide Fassungen gelten
    const titles = [article.title, `${article.title} (WoW Forever)`];
    const known = before.find((a) => titles.some((t) => a.title.endsWith(t)));
    if (known && !UPDATE) {
      log(`skip (exists): ${article.title} = article ${known.id}`);
      result.push({ id: article.id, articleID: known.id, created: false });
      continue;
    }
    const html = articleHtml(article);
    if (known) {
      await page.goto(`${BASE}/acp/index.php?article-edit/&id=${known.id}`, { waitUntil: 'networkidle' });
      if (!titles.includes(await page.inputValue('#title0'))) throw new Error(`article ${known.id}: edit form shows another title`);
    } else {
      await page.goto(`${BASE}/acp/index.php?article-add/&isMultilingual=0&categoryID=${manifest.categoryID ?? 6}`, { waitUntil: 'networkidle' });
      await page.check(`input[name=publicationStatus][value="${STATUS}"]`);
    }
    const category = await page.$eval('select[name=categoryID]', (s) => s.options[s.selectedIndex].textContent.trim());
    if (category !== manifest.category) throw new Error(`category "${category}", expected "${manifest.category}"`);
    await page.fill('#title0', article.title);
    await page.fill('#teaser0', article.teaser);
    // Das Teaser-Banner (3 : 1) ist Teaser-Bild (Listen, Karten) und Artikelbild (über dem Text, in der höchstens
    // 1000 px breiten Spalte ohne Zuschnitt, docs/article-images.md). Auftrag „Setze die Bilder auch als Artikel
    // Bilder“ (2026-12-15); vorher leer, als das Teaser-Bild noch die Übersichtsgrafik aus dem Inhalt war.
    // Guides: articleImage (Original 3 : 1) über dem Text, teaserImage (mit Rand oben und unten) in den Karten.
    await page.$eval('#imageID0', (e, v) => { e.value = v; }, String(state[articleImageFile(article)].mediaID));
    await page.$eval('#teaserImageID0', (e, v) => { e.value = v; }, String(state[teaserFile(article)].mediaID));
    await page.waitForFunction(() => !!require('WoltLabSuite/Core/Component/Ckeditor').getCkeditorById('content0', false));
    await page.evaluate((h) => {
      const editor = require('WoltLabSuite/Core/Component/Ckeditor').getCkeditorById('content0');
      editor.setHtml(h, false);
      document.getElementById('content0').value = editor.getHtml();
    }, html);
    const nav = page.waitForNavigation({ waitUntil: 'networkidle' });
    await page.click('.formSubmit input[type=submit], .formSubmit button[type=submit]');
    await nav;
    const errors = await page.$$eval('.innerError, p.error, woltlab-core-notice[type=error]', (e) => e.map((x) => x.textContent.trim()));
    if (errors.length) throw new Error(`${article.title}: form errors ${JSON.stringify(errors)}`);
    if (known) {
      log(`updated: ${article.title} = article ${known.id}`);
      result.push({ id: article.id, articleID: known.id, updated: true });
      continue;
    }
    const after = await articleIDs(page);
    const created = after.find((a) => a.title.endsWith(article.title));
    if (!created) throw new Error(`${article.title}: not in the article list after saving`);
    log(`created: ${article.title} = article ${created.id}`);
    result.push({ id: article.id, articleID: created.id, created: true });
  }
  console.log(JSON.stringify({ media: Object.fromEntries(Object.entries(state).map(([f, s]) => [f, s.mediaID])), articles: result }));
  if (pageErrors.length) console.log('page errors:', JSON.stringify(pageErrors));
  await browser.close();
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
