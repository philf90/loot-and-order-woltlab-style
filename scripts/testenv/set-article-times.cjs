'use strict';
// Setzt die Veröffentlichungszeit veröffentlichter Artikel über das ACP-Formular „Artikel bearbeiten“ (Core 6.2.9,
// ArticleEditForm: Feld „time“, Format Y-m-d\TH:i:sP). Alle anderen Felder bleiben, wie das Formular sie lädt.
//   node scripts/testenv/set-article-times.cjs <baseUrl> <id>=<unix-zeit>[,<id>=<unix-zeit>…]
// Anlass: Artikel, die in einer Aktion veröffentlicht wurden, haben dieselbe Zeit; ArticlePage sucht den Vor- und
// Nachfolger nur mit strikt kleinerer bzw. größerer Zeit derselben Kategorie und zeigt dann keine Navigation.
// Anmeldung wie acp-login.cjs; LO_POST_GAP_MS wie die übrigen Skripte (Testinstanz und Zielseite: 20000).
// Nur mit Freigabe auf einer fremden Instanz einsetzen.
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');
const { log, throttlePosts } = require('./acp-helpers.cjs');

const [baseArg, spec] = process.argv.slice(2);
if (!baseArg || !spec) {
  console.error('usage: set-article-times.cjs <baseUrl> <id>=<unix-time>[,…]');
  process.exit(2);
}
const BASE = baseArg.replace(/\/$/, '');
const GAP = Number(process.env.LO_POST_GAP_MS || 0);
const TARGETS = spec.split(',').map((e) => e.split('=').map(Number));
if (TARGETS.some(([id, t]) => !(id > 0) || !(t > 0))) throw new Error(`invalid spec ${spec}`);

async function readForm(page, id) {
  await page.goto(`${BASE}/acp/index.php?article-edit/&id=${id}`, { waitUntil: 'networkidle' });
  return page.evaluate(() => ({
    title: document.getElementById('title0')?.value,
    status: document.querySelector('input[name=publicationStatus]:checked')?.value,
    time: require('WoltLabSuite/Core/Date/Picker').getValue('time'),
  }));
}

(async () => {
  const now = Math.floor(Date.now() / 1000);
  if (TARGETS.some(([, t]) => t > now)) throw new Error('time in the future (published articles need time <= now)');
  const browser = await chromium.launch();
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  if (GAP) await throttlePosts(context, BASE, GAP);
  const page = await context.newPage();
  page.setDefaultTimeout(GAP ? 300000 : 60000);
  const pageErrors = [];
  page.on('pageerror', (e) => pageErrors.push(e.message));
  await acpLogin(page, BASE);
  const result = [];
  for (const [id, unix] of TARGETS) {
    const before = await readForm(page, id);
    if (before.status !== '1') throw new Error(`article ${id}: publicationStatus ${before.status}, expected 1 (published)`);
    await page.evaluate((ms) => require('WoltLabSuite/Core/Date/Picker').setDate('time', new Date(ms)), unix * 1000);
    const nav = page.waitForNavigation({ waitUntil: 'networkidle' });
    await page.click('.formSubmit input[type=submit], .formSubmit button[type=submit]');
    await nav;
    const errors = await page.$$eval('.innerError, p.error, woltlab-core-notice[type=error]', (e) => e.map((x) => x.textContent.trim()));
    if (errors.length) throw new Error(`article ${id}: form errors ${JSON.stringify(errors)}`);
    const after = await readForm(page, id);
    const got = Math.floor(new Date(after.time).getTime() / 1000);
    log(`article ${id} "${before.title}": ${before.time} -> ${after.time} (status ${after.status})`);
    if (got !== unix || after.status !== '1' || after.title !== before.title) throw new Error(`article ${id}: read back ${JSON.stringify(after)}, expected ${unix}`);
    result.push({ id, before: before.time, after: after.time });
  }
  console.log(JSON.stringify(result));
  console.log('page errors:', pageErrors.length ? pageErrors : 'none');
  await browser.close();
})().catch((e) => { console.error('FAILED', e.message); process.exit(1); });
