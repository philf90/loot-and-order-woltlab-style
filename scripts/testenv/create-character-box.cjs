'use strict';
// Legt die Box „Dein Charakter“ als CMS-Box vom Typ „Template“ über das ACP an und deaktiviert die Core-Box
// „Angemeldet als“ (com.woltlab.wcf.SignedInAs), die sie ersetzt (Phase 8b, Rückmeldung 2026-12-08: „Die eigene
// Benutzer Box kann auch eine Plakette vertragen … Verlinkungen bzw Elemente der Topbar“). Vorlage:
// content/boxes/character-box.tpl; mit LO_WITH_CONVERSATIONS=1 zusätzlich content/boxes/character-box-conversations.tpl
// (nur, wenn das Paket com.woltlab.wcf.conversation installiert ist: die Vorlage nutzt MODULE_CONVERSATION und den
// ConversationHandler des Pakets). Position rechte Seitenleiste, Reihenfolge wie „Angemeldet als“, Titelzeile an,
// CSS-Klasse loCharacterBox (Darstellung src/scss/_sidebar.scss), Zugang nur „Registrierte Benutzer“
// (LO_REGISTERED_GROUP, falls die Gruppe anders heißt). Danach im ACP frei bearbeitbar;
// rückgängig: Box löschen und „Angemeldet als“ wieder aktivieren (ACP → Boxen).
// Seitenzuordnung wie „Angemeldet als“ (überall sichtbar ja/nein und die angehakten Seiten werden übernommen).
//   node scripts/testenv/create-character-box.cjs [baseUrl]           anlegen
//   node scripts/testenv/create-character-box.cjs [baseUrl] --revert  Box löschen, „Angemeldet als“ aktivieren
//   node scripts/testenv/create-character-box.cjs [baseUrl] --update  nur den Vorlagentext der vorhandenen Box ersetzen
//                                                                     (ein POST; Position, Seiten, Zugang bleiben)
// Anlegen: drei POST-Anfragen (Gruppensuche der Zugangsbeschränkung per AJAX, Box anlegen, „Angemeldet als“
// deaktivieren) plus Anmeldung; bricht ab, ohne etwas
// zu ändern, wenn es die Box schon gibt oder „Angemeldet als“ nicht eindeutig gefunden wird.
// Zugangsdaten wie acp-login.cjs; LO_POST_GAP_MS wie install-package.cjs. Auf fremden Instanzen nur mit Freigabe.
const fs = require('fs');
const path = require('path');
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');
const { throttlePosts } = require('./acp-helpers.cjs');

const ARGS = process.argv.slice(2).filter((a) => a !== '--revert' && a !== '--update');
const REVERT = process.argv.includes('--revert');
const UPDATE = process.argv.includes('--update');
const BASE = (ARGS[0] || 'http://localhost').replace(/\/$/, '');
const GAP = Number(process.env.LO_POST_GAP_MS || 0);
const DIR = path.resolve(__dirname, '../../content/boxes');

const NAME = 'Loot & Order – Dein Charakter';
const TITLE = 'Dein Charakter';
const SIGNED_IN_AS = 'Angemeldet als';
const GROUP = process.env.LO_REGISTERED_GROUP || 'Registrierte Benutzer'; // Name der Gruppe mit groupType 3
let TPL = fs.readFileSync(path.join(DIR, 'character-box.tpl'), 'utf8');
const CONV = process.env.LO_WITH_CONVERSATIONS === '1'
  ? fs.readFileSync(path.join(DIR, 'character-box-conversations.tpl'), 'utf8').trimEnd() : '';
if (!TPL.includes('{*@CONVERSATIONS@*}')) throw new Error('placeholder missing in character-box.tpl');
TPL = TPL.replace('{*@CONVERSATIONS@*}', CONV.trimStart());

async function submit(page) {
  await Promise.all([
    page.waitForNavigation(),
    page.locator('.formSubmit input[type=submit], .formSubmit button[type=submit]').first().click(),
  ]);
  await page.waitForLoadState('networkidle');
  const errors = await page.locator('.innerError, p.error').allInnerTexts();
  if (errors.length) throw new Error('form rejected: ' + errors.join(' | '));
}

(async () => {
  const browser = await chromium.launch();
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  if (GAP) await throttlePosts(context, BASE, GAP);
  const page = await context.newPage();
  page.setDefaultTimeout(GAP ? 300000 : 60000);
  await acpLogin(page, BASE);

  await page.goto(`${BASE}/acp/index.php?box-list/`);
  await page.waitForLoadState('networkidle');
  const rows = await page.$$eval('table tbody tr', (rs) => rs.map((r) => ({
    id: r.querySelector('td')?.textContent.trim() || '',
    text: r.innerText.replace(/\s+/g, ' '),
  })));
  const own = rows.filter((r) => r.text.includes(NAME));
  if (REVERT) {
    for (const r of own) {
      // Löschen über das Aktionsmenü der Zeile (GridView, Core 6.2.9) mit Bestätigungsdialog
      const row = page.locator(`tr.gridView__row[data-object-id="${r.id}"]`);
      await row.locator('.dropdownToggle').click();
      await page.locator('.dropdownMenu:visible li', { hasText: 'Löschen' }).first().click();
      // Core 6.2.9: <woltlab-core-dialog> mit <dialog open>, Bestätigen = button.dialog__control__button--primary
      await page.locator('woltlab-core-dialog dialog[open] button.dialog__control__button--primary').click();
      await page.waitForLoadState('networkidle');
      await page.waitForTimeout(1500);
      console.log('box deleted:', r.id);
    }
  } else if (UPDATE) {
    if (own.length !== 1) throw new Error(`"${NAME}" not found exactly once: ${JSON.stringify(own)}`);
    await page.goto(`${BASE}/acp/index.php?box-edit/${own[0].id}/`);
    await page.waitForLoadState('networkidle');
    if ((await page.inputValue('#name')) !== NAME) throw new Error('unexpected box name');
    const ok = await page.evaluate((tpl) => {
      const cm = document.querySelector('.CodeMirror');
      if (cm && cm.CodeMirror) cm.CodeMirror.setValue(tpl);
      document.getElementById('content0').value = tpl;
      return document.getElementById('content0').value === tpl;
    }, TPL);
    if (!ok) throw new Error('template content could not be set');
    await submit(page);
    console.log('box template updated:', NAME, '(boxID ' + own[0].id + ')');
    await browser.close();
    return;
  } else if (own.length) {
    console.log('box already exists, nothing changed:', NAME);
    await browser.close();
    return;
  }
  const sia = rows.filter((r) => r.text.includes(SIGNED_IN_AS) && /^\d+$/.test(r.id));
  if (sia.length !== 1) throw new Error(`"${SIGNED_IN_AS}" not found exactly once: ${JSON.stringify(sia)}`);
  const siaID = sia[0].id;
  await page.goto(`${BASE}/acp/index.php?box-edit/${siaID}/`);
  await page.waitForLoadState('networkidle');
  const siaName = await page.inputValue('#name');
  const showOrder = await page.inputValue('#showOrder');
  const siaPosition = await page.inputValue('#position');
  console.log(`"${SIGNED_IN_AS}": boxID ${siaID}, name "${siaName}", position ${siaPosition}, showOrder ${showOrder}`);
  if (siaName !== SIGNED_IN_AS) throw new Error('unexpected box name');
  if (REVERT) {
    const dis = page.locator('#isDisabled');
    if (await dis.isChecked()) {
      await dis.uncheck();
      await submit(page);
    }
    console.log(`"${SIGNED_IN_AS}" enabled (boxID ${siaID})`);
    await browser.close();
    return;
  }
  const siaEverywhere = await page.isChecked('#visibleEverywhere');
  const siaPages = await page.$$eval('input[name="pageIDs[]"]', (es) => es.filter((e) => e.checked).map((e) => e.value));
  console.log(`  visibleEverywhere ${siaEverywhere}, pageIDs [${siaPages.join(', ')}]`);

  // 1) Box anlegen
  await page.goto(`${BASE}/acp/index.php?box-add/&boxType=tpl`);
  await page.waitForLoadState('networkidle');
  await page.fill('#name', NAME);
  await page.selectOption('#position', siaPosition);
  await page.fill('#showOrder', showOrder);
  await page.fill('#cssClassName', 'loCharacterBox');
  const header = page.locator('#showHeader');
  if (!(await header.isChecked())) await header.check();
  // Titel und Inhalt liegen in nicht aktiven Reitern: per DOM setzen (wie create-footer-box.cjs)
  const set = await page.evaluate(({ title, tpl, everywhere, pages }) => {
    document.getElementById('title0').value = title;
    const cm = document.querySelector('.CodeMirror');
    if (cm && cm.CodeMirror) cm.CodeMirror.setValue(tpl);
    document.getElementById('content0').value = tpl;
    const e = document.getElementById('visibleEverywhere');
    if (e.checked !== everywhere) { e.checked = everywhere; e.dispatchEvent(new Event('change')); }
    for (const c of document.querySelectorAll('input[name="pageIDs[]"]')) c.checked = pages.includes(c.value);
    return { everywhere: e.checked,
      pages: [...document.querySelectorAll('input[name="pageIDs[]"]')].filter((c) => c.checked).map((c) => c.value) };
  }, { title: TITLE, tpl: TPL, everywhere: siaEverywhere, pages: siaPages });
  if (set.everywhere !== siaEverywhere || set.pages.join() !== siaPages.join()) {
    throw new Error('page assignment could not be set: ' + JSON.stringify(set));
  }
  // Zugangsbeschränkung (Reiter „Zugangsbeschränkung“, Core SimpleAcl; Box::isAccessible()): nicht für alle sichtbar,
  // Zugang für die Gruppe „Registrierte Benutzer“ (Gruppentyp 3, enthält jedes Konto) – Gäste erhalten die Box nicht.
  await page.locator('#pageTabMenuContainer .tabMenu a[href="#acl"]').click();
  await page.locator('label[for="aclAllowAll_no"]').click();
  // Vorschläge erscheinen nur bei Tastatureingabe (fill löst sie nicht aus, lokal geprüft)
  await page.locator('#aclSearchInput').pressSequentially(GROUP.slice(0, 8), { delay: 80 });
  const hit = page.locator('.dropdownMenu.dropdownOpen li', { hasText: GROUP }).first();
  await hit.waitFor();
  await hit.click();
  const granted = await page.locator('#aclAccessList > li').allInnerTexts();
  if (granted.length !== 1 || !granted[0].includes(GROUP)) throw new Error('ACL not set: ' + JSON.stringify(granted));
  console.log('  access restricted to:', granted[0].trim());
  await submit(page);
  console.log('box created:', NAME, '→', page.url());

  // 2) „Angemeldet als“ deaktivieren
  await page.goto(`${BASE}/acp/index.php?box-edit/${siaID}/`);
  await page.waitForLoadState('networkidle');
  const dis = page.locator('#isDisabled');
  if (!(await dis.isChecked())) {
    await dis.check();
    await submit(page);
  }
  console.log(`"${SIGNED_IN_AS}" disabled (boxID ${siaID})`);
  await browser.close();
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
