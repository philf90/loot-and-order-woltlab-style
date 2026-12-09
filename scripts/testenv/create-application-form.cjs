'use strict';
// Legt das Themenformular „Bewerbung“ (WoltLab Suite Forum 6.2.9, Forum-ACP → Themenformulare) an und weist es dem
// Forum „Bewerbung einreichen“ zu.
//   node scripts/testenv/create-application-form.cjs <baseUrl>
// Formular auf der Testinstanz 2026-12-09 nur lesend ausgelesen: title, boardIDs[]; Felder („Optionen“) über den
// Dialog „Option hinzufügen“ (AJAX, ThreadFormOptionAction, vor dem Absenden an threadFormTmpHash gebunden):
// optionTitle, optionDescription, showOrder, optionType (boolean, checkboxes, date, integer, float, multiSelect,
// radioButton, select, text, textarea, URL), defaultValue, selectOptions (eine Auswahl je Zeile, „schlüssel:Text“),
// validationPattern, required. Bricht ab, wenn es das Formular schon gibt. Anmeldung wie acp-login.cjs,
// LO_POST_GAP_MS wie install-package.cjs. Nur mit Freigabe auf einer fremden Instanz einsetzen.
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');
const { throttlePosts, log } = require('./acp-helpers.cjs');

const [baseArg] = process.argv.slice(2);
if (!baseArg) {
  console.error('usage: create-application-form.cjs <baseUrl>');
  process.exit(2);
}
const BASE = baseArg.replace(/\/$/, '');
const GAP = Number(process.env.LO_POST_GAP_MS || 0);
const TITLE = 'Bewerbung';
const BOARD = 'Bewerbung einreichen';
// Volk und Klasse wie im Avatar-Paket (packages/avatars, CharacterRules und Sprachdatei)
const OPTIONS = [
  { title: 'Charaktername', type: 'text', required: true, description: 'Name des Charakters, mit dem du in die Gilde möchtest.' },
  { title: 'Volk', type: 'select', required: true, select: ['orc:Orc', 'skyborne:Himmelsgeborenen', 'tauren:Tauren', 'troll:Troll', 'undead:Untote'] },
  { title: 'Klasse', type: 'select', required: true, select: ['druid:Druide', 'hunter:Jäger', 'mage:Magier', 'paladin:Paladin', 'priest:Priester', 'rogue:Schurke', 'shaman:Schamane', 'warlock:Hexenmeister', 'warrior:Krieger'] },
  { title: 'Stufe', type: 'integer', required: true, description: 'Aktuelle Stufe des Charakters.' },
  { title: 'Gewünschte Rolle', type: 'checkboxes', required: true, select: ['tank:Tank', 'healer:Heiler', 'damage:Schaden'] },
  { title: 'An welchen Abenden spielst du meistens?', type: 'checkboxes', required: false, select: ['mon:Montag', 'tue:Dienstag', 'wed:Mittwoch', 'thu:Donnerstag', 'fri:Freitag', 'sat:Samstag', 'sun:Sonntag'] },
  { title: 'Ab wann bist du abends meistens online?', type: 'text', required: false, description: 'Zum Beispiel „ab 20 Uhr“.' },
  { title: 'Bisherige Erfahrung und Gilden', type: 'textarea', required: false },
  { title: 'Warum möchtest du zu Loot & Order?', type: 'textarea', required: true },
  { title: 'Gildenregeln', type: 'checkboxes', required: true, select: ['rules:Ich habe „Gildeninfo & Regeln“ gelesen.'] },
];

(async () => {
  const browser = await chromium.launch();
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  if (GAP) await throttlePosts(context, BASE, GAP);
  const page = await context.newPage();
  page.setDefaultTimeout(GAP ? 300000 : 60000);
  await acpLogin(page, BASE);

  const forms = async () => {
    await page.goto(`${BASE}/forum/acp/index.php?thread-form-list/`, { waitUntil: 'networkidle' });
    return page.locator('#content').innerText();
  };
  if ((await forms()).includes(TITLE)) throw new Error(`thread form "${TITLE}" already exists`);

  await page.goto(`${BASE}/forum/acp/index.php?thread-form-add/`, { waitUntil: 'networkidle' });
  await page.fill('input[name=title]', TITLE);
  const boardValue = await page.$$eval('input[name="boardIDs[]"]', (els, title) => {
    const el = els.find((e) => (e.closest('label') || e.parentElement).innerText.trim() === title);
    return el ? el.value : null;
  }, BOARD);
  if (!boardValue) throw new Error(`board "${BOARD}" not offered`);
  await page.check(`input[name="boardIDs[]"][value="${boardValue}"]`);

  for (const [index, option] of OPTIONS.entries()) {
    // Der Dialog wird beim ersten Öffnen per AJAX geladen (getDialogAddForm) und danach wiederverwendet
    await page.click('#addThreadFormOptionButton');
    const dialog = page.locator('.dialogContainer[aria-hidden=false]').last();
    await dialog.locator('#optionTitle').waitFor({ state: 'visible' });
    await dialog.locator('#optionTitle').fill(option.title);
    await dialog.locator('#optionDescription').fill(option.description || '');
    await dialog.locator('#showOrder').fill(String(index + 1));
    await dialog.locator('#optionType').selectOption(option.type);
    // bei Typen ohne Auswahl ist das Feld ausgeblendet: Wert direkt setzen (leert Reste aus dem wiederverwendeten Dialog)
    await dialog.locator('#selectOptions').evaluate((el, v) => { el.value = v; }, option.select ? option.select.join('\n') : '');
    await dialog.locator('#required').setChecked(Boolean(option.required), { force: true });
    const saved = page.waitForResponse((r) => r.request().method() === 'POST' && /ThreadFormOptionAction/.test(decodeURIComponent(r.request().postData() || '')) && !/getDialogAddForm/.test(r.request().postData() || ''));
    await dialog.locator('.formSubmit input[type=submit], input[type=submit][value="Absenden"]').first().click();
    const response = await saved;
    if (response.status() !== 200) throw new Error(`${option.title}: HTTP ${response.status()}`);
    await page.locator('#threadFormOptionsList li').nth(index).waitFor();
    const inner = await dialog.locator('.innerError').allInnerTexts().catch(() => []);
    if (inner.length) throw new Error(`${option.title}: ${inner.join(' ')}`);
    log(`option ${index + 1}/${OPTIONS.length}: ${option.title} (${option.type}${option.required ? ', Pflicht' : ''})`);
  }
  const listed = await page.locator('#threadFormOptionsList li').count();
  if (listed !== OPTIONS.length) throw new Error(`${listed} options listed, expected ${OPTIONS.length}`);

  const nav = page.waitForNavigation({ waitUntil: 'networkidle' });
  await page.click('.formSubmit input[type=submit]');
  await nav;
  const errors = await page.$$eval('.innerError, p.error, woltlab-core-notice[type=error]', (e) => e.map((x) => x.textContent.trim()));
  if (errors.length) throw new Error(`form errors ${JSON.stringify(errors)}`);
  const list = await forms();
  if (!list.includes(TITLE)) throw new Error('form not in the list after saving');
  console.log(list.replace(/\s+/g, ' ').slice(0, 400));
  await browser.close();
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
