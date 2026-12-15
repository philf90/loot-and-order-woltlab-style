'use strict';
// Setzt das Artikelbild („Bild“, Feld imageID) vorhandener Artikel über das ACP-Formular „Artikel bearbeiten“
// (Core 6.2.9, ArticleEditForm). Alle anderen Felder bleiben, wie das Formular sie lädt; nach dem Speichern werden
// Titel, Status, Veröffentlichungszeit, Teaser-Bild und Artikelbild zurückgelesen und verglichen.
//   node scripts/testenv/set-article-image.cjs <baseUrl> <artikel-id>=<medien-id>[,…]
// Anmeldung wie acp-login.cjs; LO_POST_GAP_MS wie die übrigen Skripte (Testinstanz und Zielseite: 20000).
// Nur mit Freigabe auf einer fremden Instanz einsetzen.
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');
const { log, throttlePosts } = require('./acp-helpers.cjs');

const [baseArg, spec] = process.argv.slice(2);
if (!baseArg || !spec) {
  console.error('usage: set-article-image.cjs <baseUrl> <article-id>=<media-id>[,…]');
  process.exit(2);
}
const BASE = baseArg.replace(/\/$/, '');
const GAP = Number(process.env.LO_POST_GAP_MS || 0);
const TARGETS = spec.split(',').map((e) => e.split('=').map(Number));
if (TARGETS.some(([id, m]) => !(id > 0) || !(m > 0))) throw new Error(`invalid spec ${spec}`);

async function readForm(page, id) {
  await page.goto(`${BASE}/acp/index.php?article-edit/&id=${id}`, { waitUntil: 'networkidle' });
  return page.evaluate(() => ({
    title: document.getElementById('title0')?.value,
    status: document.querySelector('input[name=publicationStatus]:checked')?.value,
    time: require('WoltLabSuite/Core/Date/Picker').getValue('time'),
    imageID: document.getElementById('imageID0')?.value,
    teaserImageID: document.getElementById('teaserImageID0')?.value,
  }));
}

(async () => {
  const browser = await chromium.launch();
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  if (GAP) await throttlePosts(context, BASE, GAP);
  const page = await context.newPage();
  page.setDefaultTimeout(GAP ? 300000 : 60000);
  const pageErrors = [];
  page.on('pageerror', (e) => pageErrors.push(e.message));
  await acpLogin(page, BASE);
  const result = [];
  for (const [id, mediaID] of TARGETS) {
    const before = await readForm(page, id);
    if (before.imageID === undefined) throw new Error(`article ${id}: field imageID0 not found`);
    if (before.imageID === String(mediaID)) {
      log(`article ${id} "${before.title}": imageID already ${mediaID}, not saved`);
      result.push({ id, before: before.imageID, after: before.imageID, saved: false });
      continue;
    }
    await page.$eval('#imageID0', (e, v) => { e.value = v; }, String(mediaID));
    const nav = page.waitForNavigation({ waitUntil: 'networkidle' });
    await page.click('.formSubmit input[type=submit], .formSubmit button[type=submit]');
    await nav;
    const errors = await page.$$eval('.innerError, p.error, woltlab-core-notice[type=error]', (e) => e.map((x) => x.textContent.trim()));
    if (errors.length) throw new Error(`article ${id}: form errors ${JSON.stringify(errors)}`);
    const after = await readForm(page, id);
    log(`article ${id} "${before.title}": imageID "${before.imageID}" -> "${after.imageID}"`);
    const same = ['title', 'status', 'time', 'teaserImageID'].filter((k) => after[k] !== before[k]);
    if (after.imageID !== String(mediaID) || same.length) throw new Error(`article ${id}: read back ${JSON.stringify(after)}, before ${JSON.stringify(before)}`);
    result.push({ id, before: before.imageID, after: after.imageID, saved: true });
  }
  console.log(JSON.stringify(result));
  console.log('page errors:', pageErrors.length ? pageErrors : 'none');
  await browser.close();
})().catch((e) => { console.error('FAILED', e.message); process.exit(1); });
