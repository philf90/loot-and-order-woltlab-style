'use strict';
// Legt die Gildenzeile des Footers als CMS-Box über das ACP-Formular an (box-add, Typ "html"; Phase 8a-6, freigegeben
// 2026-12-08: „zu 1: ja“). Mockup: links im Footer „Loot & Order – World of Warcraft Gilde“; der Core hat dafür keinen
// Text, der Stil bleibt ohne Templates – die Zeile ist Inhalt (Box an Position "footer", überall sichtbar, ohne
// Titelzeile, CSS-Klasse loFooterGuild; Darstellung src/scss/_footer.scss). Danach im ACP frei bearbeitbar.
//   node scripts/testenv/create-footer-box.cjs [baseUrl]
// Bricht ab, ohne etwas anzulegen, wenn eine Box mit gleichem Namen schon existiert.
// Zugangsdaten wie acp-login.cjs; LO_POST_GAP_MS wie install-package.cjs.
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');
const { throttlePosts } = require('./acp-helpers.cjs');

const BASE = (process.argv[2] || 'http://localhost').replace(/\/$/, '');
const GAP = Number(process.env.LO_POST_GAP_MS || 0);

const NAME = 'Loot & Order – Gildenzeile im Footer';
const TITLE = 'Gildenzeile';
const CONTENT = '<p>Loot &amp; Order – World of Warcraft Gilde</p>';

(async () => {
  const browser = await chromium.launch();
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  if (GAP) await throttlePosts(context, BASE, GAP);
  const page = await context.newPage();
  page.setDefaultTimeout(GAP ? 300000 : 60000);
  await acpLogin(page, BASE);

  await page.goto(`${BASE}/acp/index.php?box-list/`);
  await page.waitForLoadState('networkidle');
  if ((await page.locator('body').innerText()).includes(NAME)) {
    console.log('box already exists, nothing created:', NAME);
    await browser.close();
    return;
  }

  await page.goto(`${BASE}/acp/index.php?box-add/&boxType=html`);
  await page.waitForLoadState('networkidle');
  await page.fill('#name', NAME);
  await page.selectOption('#position', 'footer');
  await page.fill('#cssClassName', 'loFooterGuild');
  const header = page.locator('#showHeader');
  if (await header.isChecked()) await header.uncheck();
  // Titel und Inhalt liegen in nicht aktiven Reitern (hidden): Werte per DOM setzen. CodeMirror ersetzt die Textarea;
  // der Editor schreibt beim Absenden in die Textarea zurück. Sichtbarkeit: überall (Vorgabe des Formulars, geprüft).
  const everywhere = await page.evaluate(({ title, html }) => {
    document.getElementById('title0').value = title;
    const cm = document.querySelector('.CodeMirror');
    if (cm && cm.CodeMirror) cm.CodeMirror.setValue(html);
    document.getElementById('content0').value = html;
    const e = document.getElementById('visibleEverywhere');
    if (!e.checked) { e.checked = true; e.dispatchEvent(new Event('change')); }
    return e.checked;
  }, { title: TITLE, html: CONTENT });
  if (!everywhere) throw new Error('visibleEverywhere could not be set');
  await Promise.all([
    page.waitForNavigation(),
    page.locator('#formSubmit input[type=submit], .formSubmit input[type=submit], .formSubmit button[type=submit]').first().click(),
  ]);
  await page.waitForLoadState('networkidle');
  const errors = await page.locator('.innerError, p.error').allInnerTexts();
  if (errors.length) throw new Error('form rejected: ' + errors.join(' | '));
  const ok = await page.locator('p.success, woltlab-core-notice[type=success]').count();
  console.log(ok ? 'box created:' : 'submitted (no success notice found):', NAME, '→', page.url());
  await browser.close();
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
