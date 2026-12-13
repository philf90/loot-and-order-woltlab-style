'use strict';
// Setzt eine Ja/Nein-Option des ACP (Optionsseiten „index.php?option/<Kategorie>/“) auf einen Wert.
//   node scripts/testenv/set-acp-option.cjs <baseUrl> <optionName> <0|1>
// Sucht die Optionsseite, die das Feld values[<optionName>] enthält, wechselt in dessen Reiter, bedient das Label des
// Radiofelds (die Felder selbst liegen im Stil außerhalb des sichtbaren Bereichs, wie set-offline-mode.cjs) und
// speichert. Danach neu geladen und nachgelesen; zusätzlich wird geprüft, dass alle übrigen Felder der Seite
// unverändert sind (Vergleich über SHA-256 der Werte, Werte werden nicht ausgegeben). Ohne Änderung wird nicht
// gespeichert. Anmeldung wie acp-login.cjs, LO_POST_GAP_MS wie install-package.cjs.
// Nur mit Freigabe gegen eine fremde Instanz einsetzen.
const crypto = require('crypto');
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');
const { throttlePosts, log } = require('./acp-helpers.cjs');

const [baseArg, name, want] = process.argv.slice(2);
if (!baseArg || !name || (want !== '0' && want !== '1')) {
  console.error('usage: set-acp-option.cjs <baseUrl> <optionName> <0|1>');
  process.exit(2);
}
const BASE = baseArg.replace(/\/$/, '');
const GAP = Number(process.env.LO_POST_GAP_MS || 0);
const FIELD = `values[${name}]`;

(async () => {
  const browser = await chromium.launch();
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  if (GAP) await throttlePosts(context, BASE, GAP);
  const page = await context.newPage();
  page.setDefaultTimeout(GAP ? 300000 : 60000);
  await acpLogin(page, BASE);

  await page.goto(`${BASE}/acp/index.php`, { waitUntil: 'networkidle' });
  const pages = await page.$$eval('a[href*="index.php?option/"]', (as) => [...new Set(as.map((a) => a.href))]);
  let url = null;
  for (const p of pages) {
    await page.goto(p, { waitUntil: 'networkidle' });
    if (await page.locator(`input[name="${FIELD}"]`).count()) { url = p; break; }
  }
  if (!url) throw new Error(`option ${name} not found on ${pages.length} option pages`);
  const snapshot = () => page.$$eval('#content form [name^="values["]', (els, field) => {
    const v = {};
    for (const e of els) {
      if (e.name === field) continue;
      if ((e.type === 'radio' || e.type === 'checkbox') && !e.checked) continue;
      (v[e.name] = v[e.name] || []).push(e.value);
    }
    return v;
  }, FIELD).then((v) => Object.fromEntries(Object.entries(v).map(([k, x]) => [k, crypto.createHash('sha256').update(x.join('|')).digest('hex')])));
  const current = () => page.locator(`input[name="${FIELD}"]:checked`).getAttribute('value');

  const before = await current();
  const others = await snapshot();
  log(`${name} on ${url.replace(BASE, '')}: before ${before}`);
  if (before !== want) {
    const radio = page.locator(`input[name="${FIELD}"][value="${want}"]`);
    const id = await radio.getAttribute('id');
    if (!id) throw new Error('radio without id');
    const tab = await radio.evaluate((el) => el.closest('.tabMenuContent')?.id || null);
    if (tab) await page.locator(`a[href$="#${tab}"]`).first().click();
    await page.locator(`label[for="${id}"]`).first().click();
    if ((await current()) !== want) throw new Error('radio not switched, nothing submitted');
    await Promise.all([page.waitForNavigation(), page.locator('#content form .formSubmit [type=submit]').first().click()]);
    await page.waitForLoadState('networkidle');
    const errors = await page.locator('.innerError, p.error, woltlab-core-notice[type=error]').allInnerTexts();
    if (errors.length) throw new Error('save rejected: ' + errors.join(' | '));
    await page.goto(url, { waitUntil: 'networkidle' });
  }
  const after = await current();
  const othersAfter = await snapshot();
  const changed = Object.keys({ ...others, ...othersAfter }).filter((k) => others[k] !== othersAfter[k]);
  log(`${name}: after (reloaded) ${after}; other fields on the page: ${Object.keys(others).length}, changed: ${changed.length ? changed.join(', ') : 'none'}`);
  await browser.close();
  if (after !== want || changed.length) process.exit(1);
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
