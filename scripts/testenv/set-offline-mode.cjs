'use strict';
// Schaltet den Wartungsmodus (ACP → Optionen → Allgemein, Reiter „Wartungsmodus“, Option `offline`) ein oder aus.
//   node scripts/testenv/set-offline-mode.cjs 0|1 [baseUrl]
// Speichert das Formular der Optionsseite unverändert bis auf `offline`; danach neu geladen und nachgelesen,
// zusätzlich Status der Startseite als Gast. Zugangsdaten wie acp-login.cjs. LO_POST_GAP_MS wie install-package.cjs.
// Nur mit Freigabe gegen eine fremde Instanz einsetzen.
// Befunde 2026-12-11 (Zielseite): Das Feld liegt in einem ausgeblendeten Reiter, und die Radiofelder sind im Stil
// außerhalb des sichtbaren Bereichs; bedient wird deshalb das Label. Die IDs sind `offline` (Ja) und `offline_no` (Nein).
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');
const { throttlePosts } = require('./acp-helpers.cjs');

const [want, baseArg] = process.argv.slice(2);
if (want !== '0' && want !== '1') { console.error('usage: set-offline-mode.cjs 0|1 [baseUrl]'); process.exit(2); }
const BASE = (baseArg || 'http://localhost').replace(/\/$/, '');
const GAP = Number(process.env.LO_POST_GAP_MS || 0);

(async () => {
  const browser = await chromium.launch();
  const context = await browser.newContext();
  if (GAP) await throttlePosts(context, BASE, GAP);
  const page = await context.newPage();
  page.setDefaultTimeout(GAP ? 120000 : 30000);
  await acpLogin(page, BASE);
  const open = async () => { await page.goto(`${BASE}/acp/index.php?option/8/`); await page.waitForLoadState('networkidle'); };
  const current = () => page.locator('input[name="values[offline]"]:checked').getAttribute('value');
  await open();
  const before = await current();
  console.log('offline before:', before);
  if (before !== want) {
    const radio = page.locator(`input[name="values[offline]"][value="${want}"]`);
    const id = await radio.getAttribute('id');
    if (!id) throw new Error('radio without id');
    const tab = await radio.evaluate((el) => { const t = el.closest('.tabMenuContent'); return t ? t.id : null; });
    if (tab) await page.locator(`a[href$="#${tab}"]`).first().click();
    await page.locator(`label[for="${id}"]`).first().click();
    if ((await current()) !== want) throw new Error('radio not switched, nothing submitted');
    await Promise.all([page.waitForNavigation(), page.locator('form input[type=submit], form button[type=submit]').first().click()]);
    await page.waitForLoadState('networkidle');
    const errors = await page.locator('.innerError, p.error').allInnerTexts();
    if (errors.length) throw new Error('save rejected: ' + errors.join(' | '));
    await open();
  }
  const after = await current();
  console.log('offline after (reloaded):', after);
  const guest = await browser.newContext();
  const res = await (await guest.newPage()).goto(`${BASE}/`);
  console.log('guest start page:', res.status());
  await browser.close();
  if (after !== want) process.exit(1);
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
