'use strict';
// Legt für die neuesten Artikel Slides in einem Slider von „Teaser Slideshow Pro“ (Darkwood.Design, 6.2.2) an:
//   node scripts/testenv/create-article-slides.cjs <baseUrl> <slider-id> [anzahl=5]
// Quelle: ACP-Artikelliste (neueste zuerst) und die Artikelformulare; übernommen werden Titel, Artikelbild (imageID),
// gekürzter Einleitungstext und ein interner Link (Seite „Artikel“ + Artikel-ID). Nur veröffentlichte Artikel; ohne
// Artikelbild kein Slide, weil das Plugin ein Bild verlangt. Vorhandene Slides mit gleichem Titel bleiben unverändert.
// Das Plugin selbst übernimmt neue Artikel nicht automatisch: nach jedem neuen Artikel erneut ausführen.
// LO_DRY_RUN=1: nur anzeigen. LO_POST_GAP_MS wie install-package.cjs, LO_STORAGE_STATE: vorhandene ACP-Sitzung.
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');
const { log, throttlePosts } = require('./acp-helpers.cjs');

const [baseArg, slider, countArg] = process.argv.slice(2);
if (!baseArg || !slider) {
  console.error('usage: create-article-slides.cjs <baseUrl> <slider-id> [count]');
  process.exit(2);
}
const BASE = baseArg.replace(/\/$/, '');
const COUNT = Number(countArg || 5);
const DRY = process.env.LO_DRY_RUN === '1';
const MAX_TEXT = 170;

// ganze Sätze bis MAX_TEXT Zeichen; ist schon der erste Satz länger, an der Wortgrenze kürzen
function shorten(text) {
  const clean = text.replace(/\s+/g, ' ').trim();
  let out = '';
  for (const s of clean.match(/[^.!?]+[.!?]+(\s|$)|[^.!?]+$/g) || []) {
    if ((out + s).trim().length > MAX_TEXT) break;
    out += s;
  }
  if (out.trim()) return out.trim();
  return clean.length <= MAX_TEXT ? clean : `${clean.slice(0, MAX_TEXT).replace(/\s+\S*$/, '')} …`;
}

(async () => {
  const browser = await chromium.launch();
  const context = await browser.newContext({
    locale: 'de-DE',
    ...(process.env.LO_STORAGE_STATE ? { storageState: process.env.LO_STORAGE_STATE } : {}),
  });
  await throttlePosts(context, BASE, Number(process.env.LO_POST_GAP_MS || 0));
  const page = await context.newPage();
  await acpLogin(page, BASE);

  await page.goto(`${BASE}/acp/index.php?article-list/`, { waitUntil: 'networkidle' });
  const ids = await page.$$eval('#content a[href*="article-edit/"]', (as) => [
    ...new Set(as.map((a) => Number((a.href.match(/article-edit\/(\d+)/) || [])[1])).filter(Boolean)),
  ]);
  const slides = [];
  for (const id of ids) {
    if (slides.length === COUNT) break;
    await page.goto(`${BASE}/acp/index.php?article-edit/${id}/`, { waitUntil: 'load' });
    const a = await page.evaluate(() => {
      const v = (s) => document.querySelector(s)?.value ?? '';
      return {
        title: v('[name="title[0]"]'), teaser: v('[name="teaser[0]"]'), image: v('#imageID0'),
        published: v('[name=publicationStatus]:checked') === '1',
      };
    });
    if (!a.title || !a.published || !Number(a.image)) {
      log(`article ${id} "${a.title}" skipped (${!a.title ? 'multilingual or unreadable' : !a.published ? 'not published' : 'no article image'})`);
      continue;
    }
    slides.push({ id, title: a.title, text: shorten(a.teaser), image: a.image });
  }

  await page.goto(`${BASE}/acp/index.php?slideshow-list/`, { waitUntil: 'networkidle' });
  const present = await page.$eval('#content', (e) => e.innerText);
  for (const [i, s] of slides.entries()) {
    if (present.includes(s.title)) { log(`"${s.title}" already present, unchanged`); continue; }
    log(`${DRY ? 'would create' : 'create'} #${i + 1}: article ${s.id}, media ${s.image}, "${s.title}" – ${s.text}`);
    if (DRY) continue;
    await page.goto(`${BASE}/acp/index.php?slideshow-add/`, { waitUntil: 'networkidle' });
    await page.selectOption('[name=sliderID]', String(slider));
    await page.fill('[name=subject]', s.title);
    await page.fill('[name=message]', s.text);
    await page.$eval('[name=imageMediaID]', (e, v) => { e.value = v; }, s.image);
    // Radiofeld ist unsichtbar gestaltet; der Klick löst das Umschalten der Linkfelder durch das Skript des Core aus
    await page.$eval('[name="entryURLData[0][type]"][value=internal]', (e) => e.click());
    const articlePage = await page.$eval('[name="entryURLData[0][pageID]"]', (e) =>
      [...e.options].find((o) => /^(Artikel|Article)$/.test(o.text.trim()))?.value);
    if (!articlePage) throw new Error('page "Artikel" not found in the link select');
    await page.selectOption('[name="entryURLData[0][pageID]"]', articlePage, { force: true });
    await page.$eval('[name="entryURLData[0][pageObjectID]"]', (e, v) => { e.value = v; }, String(s.id));
    await page.fill('[name=buttonText]', 'Artikel lesen');
    await page.fill('[name=orderID]', String(i + 1));
    await Promise.all([page.waitForNavigation({ timeout: 90000 }), page.click('#submitButton')]);
    const result = await page.$$eval('.innerError, woltlab-core-notice', (e) => e.map((x) => `${x.getAttribute('type') || 'error'}: ${x.textContent.trim()}`));
    log(result.join(' | ') || 'no confirmation');
    if (!result.some((r) => r.startsWith('success'))) throw new Error(`slide "${s.title}" not saved`);
  }
  await browser.close();
})().catch((e) => { console.error(e.message); process.exit(1); });
