'use strict';
// Legt den Willkommensbanner als CMS-Box über das ACP-Formular an (box-add, Typ "html").
//   node scripts/testenv/create-hero-box.cjs [baseUrl] [seitenkennung,...]
// Seitenkennungen = wcf1_page.identifier (Checkbox-Attribut data-identifier im Formular), Standard:
// com.woltlab.wcf.Dashboard. Position contentTop, CSS-Klasse loHero (src/scss/_hero.scss).
// Inhalt ist synthetischer Testinhalt; die Box ist danach im ACP frei bearbeitbar.
// Bricht ab, ohne etwas anzulegen, wenn eine Box mit gleichem Namen schon existiert.
// Zugangsdaten wie acp-login.cjs; LO_POST_GAP_MS wie install-package.cjs.
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');
const { throttlePosts } = require('./acp-helpers.cjs');

const BASE = (process.argv[2] || 'http://localhost').replace(/\/$/, '');
const PAGES = (process.argv[3] || 'com.woltlab.wcf.Dashboard').split(',').map((s) => s.trim()).filter(Boolean);
const GAP = Number(process.env.LO_POST_GAP_MS || 0);

const NAME = 'Loot & Order – Willkommensbanner (Testinhalt)';
const TITLE = 'Willkommen bei Loot & Order';
const CONTENT = [
  '<p class="loHero__kicker">WoW Forever · Horde-Gilde</p>',
  '<p class="loHero__lead">Gemeinsam raiden, fair verteilen, Ordnung halten.</p>',
  '<p>Testinhalt: Neue Mitglieder stellen sich im Forum vor und melden sich im Bewerbungsbereich.</p>',
  '<div class="loHero__actions">',
  '\t<a class="button buttonPrimary" href="index.php?register/">Mitglied werden</a>',
  '\t<a class="button" href="index.php?members-list/">Mitglieder ansehen</a>',
  '</div>',
].join('\n');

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
  await page.selectOption('#position', 'contentTop');
  await page.fill('#cssClassName', 'loHero');
  await page.locator('#showHeader').check();
  // Titel, Inhalt und Sichtbarkeit liegen in nicht aktiven Reitern (hidden): Werte per DOM setzen.
  // CodeMirror ersetzt die Textarea; der Editor schreibt beim Absenden in die Textarea zurück.
  const missing = await page.evaluate(({ title, html, pages }) => {
    document.getElementById('title0').value = title;
    const cm = document.querySelector('.CodeMirror');
    if (cm && cm.CodeMirror) cm.CodeMirror.setValue(html);
    document.getElementById('content0').value = html;
    const everywhere = document.getElementById('visibleEverywhere');
    if (everywhere.checked) { everywhere.checked = false; everywhere.dispatchEvent(new Event('change')); }
    const notFound = [];
    for (const id of pages) {
      const box = document.querySelector(`#boxVisibilitySettings input[data-identifier="${id}"]`);
      if (box) box.checked = true; else notFound.push(id);
    }
    return notFound;
  }, { title: TITLE, html: CONTENT, pages: PAGES });
  if (missing.length) throw new Error('page identifier not found in form: ' + missing.join(', '));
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
