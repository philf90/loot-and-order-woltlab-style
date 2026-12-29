'use strict';
// Ersetzt nur den Inhalt vorhandener Raid-Guide-Artikel (Core 6.2.9, ACP-Formular „Artikel bearbeiten“).
// Titel, Teaser, Status, Veröffentlichungszeit, Artikelbild und Teaser-Bild bleiben, wie das Formular sie lädt.
// Anders als create-raid-articles.cjs mit LO_UPDATE=1 sucht das Skript die Artikel nicht über den Titel (auf der
// Zielseite wurden die Titel nachträglich gekürzt) und überschreibt weder Titel noch Teaser.
//
// LO_ARTICLE_DIR (Vorgabe content/articles/raids) nimmt andere Artikel mit gleichem Aufbau, z. B. content/articles/guides.
// LO_MEDIA_SIZE (Vorgabe large) ist die Bildgröße, mit der die Artikel angelegt wurden (create-raid-articles.cjs).
//
//   LO_EXPECT_REV=<git-rev> node scripts/testenv/update-raid-article-content.cjs <baseUrl> <raid-id>=<artikel-id>[,…]
//
// Schutz vor dem Überschreiben fremder Änderungen: Vor dem Speichern wird der Inhalt auf dem Server mit dem Stand
// von <LO_ARTICLE_DIR>/<artikel>.html in LO_EXPECT_REV verglichen (beide durch den Editor geschickt, Medien-src
// und data-list-item-id entfernt, weil der Core sie je Instanz bzw. zufällig setzt). Weicht er ab, bricht das Skript
// ab, ohne zu speichern. Ist der Inhalt schon gleich dem neuen Stand, wird nicht gespeichert.
// LO_IGNORE_TEL_LINKS=1 übergeht dabei <a href="tel:…">-Links (siehe unten). LO_DUMP_DIR legt die verglichenen Stände ab.
// LO_DRY_RUN=1 vergleicht nur (eine POST-Anfrage: die Anmeldung). Medien-IDs aus der ACP-Medienliste (Dateiname).
// Nach dem Speichern werden alle Felder zurückgelesen und verglichen. Anmeldung wie acp-login.cjs, LO_POST_GAP_MS wie
// die übrigen Skripte (Testinstanz und Zielseite: 20000). Nur mit Freigabe auf einer fremden Instanz einsetzen.
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');
const { log, throttlePosts } = require('./acp-helpers.cjs');

const [baseArg, spec] = process.argv.slice(2);
const REV = process.env.LO_EXPECT_REV;
if (!baseArg || !spec || !REV) {
  console.error('usage: LO_EXPECT_REV=<git-rev> update-raid-article-content.cjs <baseUrl> <raid-id>=<article-id>[,…]');
  process.exit(2);
}
const BASE = baseArg.replace(/\/$/, '');
const GAP = Number(process.env.LO_POST_GAP_MS || 0);
const DRY = process.env.LO_DRY_RUN === '1';
const SIZE = process.env.LO_MEDIA_SIZE || 'large';
if (!['small', 'medium', 'large', 'original'].includes(SIZE)) throw new Error(`LO_MEDIA_SIZE ${SIZE}`);
const ROOT = path.resolve(__dirname, '../..');
const DIR = process.env.LO_ARTICLE_DIR || 'content/articles/raids';
const SRC = path.join(ROOT, DIR);
const manifest = JSON.parse(fs.readFileSync(path.join(SRC, 'manifest.json'), 'utf8'));
const TARGETS = spec.split(',').map((e) => {
  const [raid, id] = e.split('=');
  const article = manifest.articles.find((a) => a.id === raid);
  if (!article || !(Number(id) > 0)) throw new Error(`invalid entry ${e}`);
  return { article, id: Number(id) };
});
const clean = (s) => s.replace(/[­​]/g, '').replace(/\s+/g, ' ').trim();

async function mediaOnServer(page) {
  // Dateiname -> Medien-ID aus der ACP-Medienliste (alle Seiten), wie create-raid-articles.cjs
  const found = {};
  for (let pageNo = 1; pageNo < 50; pageNo++) {
    await page.goto(`${BASE}/acp/index.php?media-list/&pageNo=${pageNo}`, { waitUntil: 'networkidle' });
    const rows = await page.$$eval('tr.jsMediaRow[data-object-id]', (trs) => trs
      .filter((tr) => tr.dataset.objectId !== '0')
      .map((tr) => ({ id: Number(tr.dataset.objectId), name: tr.querySelector('.columnFilename .box48 > div > p:first-child a')?.textContent || '' })));
    rows.forEach((r) => { found[clean(r.name)] = r.id; });
    const pagination = page.locator('woltlab-core-pagination').first();
    const pages = (await pagination.count()) ? Number(await pagination.getAttribute('count')) || 1 : 1;
    if (!rows.length || pageNo >= pages) break;
  }
  return found;
}

function withMedia(html, media) {
  // wie articleHtml() in create-raid-articles.cjs (Größe LO_MEDIA_SIZE)
  return html.trim().replace(/<img src="" class="woltlabSuiteMedia" data-media-id="\{\{media:([^}]+)\}\}" data-media-size="original"/g, (m, file) => {
    if (!media[file]) throw new Error(`no media ID for ${file}`);
    const src = SIZE === 'original' ? '' : `${BASE}/index.php?media/${media[file]}/&amp;thumbnail=${SIZE}`;
    return `<img src="${src}" class="woltlabSuiteMedia" data-media-id="${media[file]}" data-media-size="${SIZE}"`;
  });
}

// Der Core speichert Mediathek-Bilder als [wsm=ID,Größe,…] und gibt sie ohne alt und mit data-width und
// image_resized zurück (HtmlInputNodeImg::handleMedium()); verglichen werden deshalb nur Medien-ID und Größe.
// BBCodes gibt er mit Anführungszeichen um die Nummer zurück ([item='2840']).
const normalize = (h) => h.replace(/ data-list-item-id="[^"]*"/g, '')
  .replace(/\[(item|quest)='(\d+)'\]/g, '[$1=$2]')
  .replace(/<img [^>]*>/g, (img) => {
    const id = (img.match(/data-media-id="(\d+)"/) || [])[1];
    const size = (img.match(/data-media-size="(\w+)"/) || [])[1];
    return id ? `<img media="${id}" size="${size}">` : img;
  })
  .replace(/<figure class="image[^"]*"[^>]*>/g, '<figure class="image">');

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

// HTML durch den Editor schicken (setHtml/getHtml), damit beide Seiten gleich normalisiert sind
const roundtrip = (page, h) => page.evaluate((x) => {
  const editor = require('WoltLabSuite/Core/Component/Ckeditor').getCkeditorById('content0');
  editor.setHtml(x, false);
  return editor.getHtml();
}, h);

function firstDiff(a, b) {
  let i = 0;
  while (i < a.length && a[i] === b[i]) i++;
  return `at ${i}: server "${a.slice(Math.max(0, i - 80), i + 120)}" vs expected "${b.slice(Math.max(0, i - 80), i + 120)}"`;
}

(async () => {
  const browser = await chromium.launch();
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  if (GAP) await throttlePosts(context, BASE, GAP);
  let posts = 0;
  context.on('request', (r) => { if (r.method() === 'POST') posts++; });
  // im Probelauf jede POST-Anfrage nach der Anmeldung sperren
  let loggedIn = false;
  let blocked = 0;
  if (DRY) await context.route('**/*', (r) => (r.request().method() === 'POST' && loggedIn ? (blocked++, r.abort()) : r.continue()));
  const page = await context.newPage();
  page.setDefaultTimeout(GAP ? 300000 : 60000);
  const pageErrors = [];
  page.on('pageerror', (e) => pageErrors.push(e.message));
  page.on('dialog', (d) => { log(`dialog: ${d.message()}`); d.dismiss(); });
  await acpLogin(page, BASE);
  loggedIn = true;
  const media = await mediaOnServer(page);
  const result = [];
  for (const { article, id } of TARGETS) {
    const oldHtml = withMedia(execFileSync('git', ['-C', ROOT, 'show', `${REV}:${DIR}/${article.file}`], { encoding: 'utf8' }), media);
    const newHtml = withMedia(fs.readFileSync(path.join(SRC, article.file), 'utf8'), media);
    const before = await readForm(page, id);
    const base = (t) => t.replace(/ \(WoW Forever\)$/, '');
    if (base(before.title || '') !== base(article.title)) throw new Error(`article ${id}: title "${before.title}" does not belong to ${article.id}`);
    if (before.category !== manifest.category) throw new Error(`article ${id}: category "${before.category}"`);
    const oldN = normalize(await roundtrip(page, oldHtml));
    const newN = await roundtrip(page, newHtml);
    // LO_IGNORE_TEL_LINKS=1: <a href="tel:…"> um Zahlen im Server-Inhalt beim Vergleich mit dem alten Stand
    // übergehen. Solche Links entstehen durch Telefonnummern-Erkennung beim Bearbeiten (Zielseite 15.12.2026:
    // „+ 140–156“ Schaden je Sekunde wurde zu tel:+140156); das Speichern entfernt sie.
    const telLinks = (before.content.match(/<a href="tel:[^"]*">/g) || []).length;
    const cur = normalize(process.env.LO_IGNORE_TEL_LINKS === '1' ? before.content.replace(/<a href="tel:[^"]*">([^<]*)<\/a>/g, '$1') : before.content);
    if (telLinks) log(`article ${id}: ${telLinks} tel: link(s) on server${process.env.LO_IGNORE_TEL_LINKS === '1' ? ', ignored in comparison, removed on save' : ''}`);
    if (cur === normalize(newN)) {
      log(`article ${id} "${before.title}": content already up to date, not saved`);
      result.push({ id, raid: article.id, saved: false, state: 'up-to-date' });
      continue;
    }
    if (process.env.LO_DUMP_DIR) {
      // Vergleichsstände zum Nachsehen ablegen (nur lokal)
      fs.mkdirSync(process.env.LO_DUMP_DIR, { recursive: true });
      fs.writeFileSync(path.join(process.env.LO_DUMP_DIR, `${new URL(BASE).host}-${id}-server.html`), cur);
      fs.writeFileSync(path.join(process.env.LO_DUMP_DIR, `${new URL(BASE).host}-${id}-expected.html`), oldN);
    }
    if (cur !== oldN) {
      const msg = `article ${id}: content on server differs from ${REV} ${firstDiff(cur, oldN)}`;
      if (!DRY) throw new Error(msg);
      log(msg);
      result.push({ id, raid: article.id, saved: false, state: 'differs' });
      continue;
    }
    log(`article ${id} "${before.title}": content equals ${REV} (${cur.length} chars)${DRY ? ', dry run, not saved' : ''}`);
    if (DRY) { result.push({ id, raid: article.id, saved: false, state: 'matches-expected' }); continue; }
    await page.evaluate(() => { document.getElementById('content0').value = require('WoltLabSuite/Core/Component/Ckeditor').getCkeditorById('content0').getHtml(); });
    const nav = page.waitForNavigation({ waitUntil: 'networkidle' });
    await page.click('.formSubmit input[type=submit], .formSubmit button[type=submit]');
    await nav;
    const errors = await page.$$eval('.innerError, p.error, woltlab-core-notice[type=error]', (e) => e.map((x) => x.textContent.trim()));
    if (errors.length) throw new Error(`article ${id}: form errors ${JSON.stringify(errors)}`);
    const after = await readForm(page, id);
    const changed = ['title', 'teaser', 'status', 'time', 'imageID', 'teaserImageID', 'category'].filter((k) => after[k] !== before[k]);
    if (changed.length) throw new Error(`article ${id}: fields changed ${changed.join(', ')}`);
    if (normalize(after.content) !== normalize(newN)) throw new Error(`article ${id}: content read back differs ${firstDiff(normalize(after.content), normalize(newN))}`);
    log(`article ${id} "${before.title}": content saved and read back (${normalize(after.content).length} chars), other fields unchanged`);
    result.push({ id, raid: article.id, saved: true, title: after.title, status: after.status, time: after.time });
  }
  console.log(JSON.stringify(result));
  console.log('POST requests:', posts, 'blocked:', blocked, 'page errors:', pageErrors.length ? pageErrors : 'none');
  await browser.close();
})().catch((e) => { console.error('FAILED', e.message); process.exit(1); });
