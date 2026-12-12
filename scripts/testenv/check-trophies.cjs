'use strict';
// Prüft das Trophäen-Formular im ACP mit Roster 0.13.0 und Trophäen-Paket 0.1.0 (docs/trophies-package.md):
//   node scripts/testenv/check-trophies.cjs <trophyID heerschar> <trophyID vielseitig> <trophyID geduld-des-anglers> [baseUrl]
// 1) Reiter „Loot & Order“ unter den Bedingungen, 8 Bedingungen mit ihren Feldern
// 2) Bearbeiten einer angelegten Trophäe zeigt die gespeicherten Werte (Höchststufe, Anzahl 3; Rollen; Beruf und
//    Fertigkeit); Speichern ohne Änderung meldet Erfolg (Datenbankvergleich macht der Aufrufer)
// 3) Fehler: Mindeststufe und Höchststufe zugleich, Beruf ohne Fertigkeit, Fertigkeit außerhalb des Bereichs; die
//    Trophäe wird dabei nicht gespeichert
// Screenshots nach $OUT (Standard: build/check-trophies/). Nur für Testinstanzen.
const fs = require('fs');
const path = require('path');
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');

const [heerschar, vielseitig, angler, baseArg] = process.argv.slice(2);
if (!heerschar || !vielseitig || !angler) {
  console.error('usage: check-trophies.cjs <heerschar-id> <vielseitig-id> <angler-id> [baseUrl]');
  process.exit(2);
}
const BASE = (baseArg || 'http://localhost').replace(/\/$/, '');
const OUT = process.env.OUT || path.join(__dirname, '../../build/check-trophies');
fs.mkdirSync(OUT, { recursive: true });

let checks = 0;
let failed = 0;
function check(ok, label) {
  checks++;
  if (!ok) {
    failed++;
    console.log(`FAIL: ${label}`);
  }
}
const f = (key, field) => `[name="lootAndOrderTrophy_${key}_${field}"]`;

async function openTab(page) {
  await page.click('a[href="#user_lootAndOrder"]');
  await page.waitForSelector('#user_lootAndOrder', { state: 'visible' });
}

// Erfolgsmeldung des Core 6.2: <woltlab-core-notice type="success">
const saved = async (page) => (await page.locator('woltlab-core-notice[type=success], p.success').count()) > 0;

// Titel nach dem Speichern erneut laden: das Sprachfeld muss beide Sprachen behalten (JS-Werte der Seite)
async function titleValues(page, id) {
  const response = await page.goto(`${BASE}/acp/index.php?trophy-edit/&id=${id}`);
  const html = await response.text();
  const m = html.match(/var values = (\{[^}]*\});\s*\n\s*var element = elById\('title'\)/);
  return m ? m[1] : null;
}

async function submit(page) {
  await Promise.all([page.waitForLoadState('load'), page.click('.formSubmit input[type=submit], .formSubmit button[type=submit]')]);
}

(async () => {
  const browser = await chromium.launch();
  const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
  const errors = [];
  page.on('pageerror', (e) => errors.push(e.message));
  await acpLogin(page, BASE);

  // 1) neue Trophäe: Reiter und Felder
  await page.goto(`${BASE}/acp/index.php?trophy-add/`);
  await page.waitForLoadState('networkidle');
  // Bedingungen zeigt der Core erst bei „Automatisch vergeben“ (trophyAdd.tpl, .conditionSection)
  await page.check('input[name=awardAutomatically]');
  const tab = page.locator('a[href="#user_lootAndOrder"]');
  check(await tab.count() === 1 && (await tab.innerText()).trim() === 'Loot & Order', 'tab "Loot & Order" present');
  await openTab(page);
  const expected = {
    battleNet: ['battleNet'], guildCharacters: ['minCharacters'], level: ['minLevel', 'maxLevel', 'minCount', 'minClasses'],
    levelUp: ['days'], roleClass: ['roles[]', 'classID'], profession: ['profession', 'minSkill'],
    recipes: ['minRecipes', 'uniqueRecipe'], rank: ['rankBadge'],
  };
  for (const [key, fields] of Object.entries(expected)) {
    for (const field of fields) check(await page.locator(f(key, field)).count() > 0, `field ${key}.${field}`);
  }
  check(await page.locator(`${f('roleClass', 'classID')} option`).count() === 10, 'class select: no selection + 9 classes');
  check(await page.locator(`${f('profession', 'profession')} option`).count() === 14, 'profession select: no selection + primary + 12 professions');
  const tabText = await page.locator('#user_lootAndOrder').innerText();
  check(!/\bwcf\.[a-z]/.test(tabText), `labels translated: ${(tabText.match(/wcf\.[\w.]+/g) || []).join(', ')}`);
  await page.screenshot({ path: path.join(OUT, 'trophy-add-tab.png'), fullPage: true });

  // 3) Fehler (in derselben neuen Trophäe; Titel gesetzt, damit nur die Bedingungen scheitern)
  await page.fill('input[name=title]', 'Prüftrophäe');
  await page.selectOption('select[name=categoryID]', { index: 1 });
  await openTab(page);
  await page.fill(f('level', 'minLevel'), '10');
  await page.check(f('level', 'maxLevel'));
  await page.selectOption(f('profession', 'profession'), '185');
  await submit(page);
  await openTab(page).catch(() => {});
  // der Core bricht bei der ersten fehlerhaften Bedingung ab (TrophyAddForm::validate 6.2.9): Fehler nacheinander
  const errorsShown = () => page.locator('#user_lootAndOrder small.innerError').allInnerTexts();
  let errs = await errorsShown();
  check(JSON.stringify(errs) === JSON.stringify(['Entweder eine Mindeststufe oder die Höchststufe wählen, nicht beides.']), `error: level and max level: ${JSON.stringify(errs)}`);
  await page.screenshot({ path: path.join(OUT, 'trophy-add-errors.png'), fullPage: true });
  await page.fill(f('level', 'minLevel'), '');
  await submit(page);
  await openTab(page).catch(() => {});
  errs = await errorsShown();
  check(JSON.stringify(errs) === JSON.stringify(['Bitte ausfüllen.']), `error: profession without skill: ${JSON.stringify(errs)}`);
  // Serverprüfung des Bereichs: min/max des Eingabefelds entfernen, sonst sendet der Browser gar nicht ab
  await page.locator(f('profession', 'minSkill')).evaluate((e) => { e.removeAttribute('max'); e.removeAttribute('min'); });
  await page.fill(f('profession', 'minSkill'), '5000');
  await submit(page);
  await openTab(page).catch(() => {});
  errs = await errorsShown();
  check(JSON.stringify(errs) === JSON.stringify(['Der Wert liegt außerhalb des erlaubten Bereichs.']), `error: skill out of range: ${JSON.stringify(errs)}`);

  // 2) gespeicherte Werte im Bearbeitungsformular, Speichern ohne Änderung
  await page.goto(`${BASE}/acp/index.php?trophy-edit/&id=${heerschar}`);
  await page.waitForLoadState('networkidle');
  await openTab(page);
  check(await page.locator(f('level', 'maxLevel')).isChecked(), 'heerschar: max level checked');
  check(await page.locator(f('level', 'minCount')).inputValue() === '3', 'heerschar: count 3');
  check(await page.locator(f('level', 'minLevel')).inputValue() === '', 'heerschar: no min level');
  await page.screenshot({ path: path.join(OUT, 'trophy-edit-heerschar.png'), fullPage: true });
  await submit(page);
  check(await saved(page), 'heerschar: saved unchanged');
  check(await titleValues(page, heerschar) === "{ '1': 'Heerschar', '2': 'Warhost' }", 'heerschar: both languages kept after saving');

  await page.goto(`${BASE}/acp/index.php?trophy-edit/&id=${vielseitig}`);
  await page.waitForLoadState('networkidle');
  await openTab(page);
  const roles = await page.locator(`${f('roleClass', 'roles[]')}:checked`).evaluateAll((els) => els.map((e) => e.value));
  check(JSON.stringify(roles.sort()) === JSON.stringify(['damage', 'healer', 'tank']), `vielseitig: roles ${roles}`);
  await submit(page);
  check(await saved(page), 'vielseitig: saved unchanged');
  check(await titleValues(page, vielseitig) === "{ '1': 'Vielseitig', '2': 'Versatile' }", 'vielseitig: both languages kept after saving');

  await page.goto(`${BASE}/acp/index.php?trophy-edit/&id=${angler}`);
  await page.waitForLoadState('networkidle');
  await openTab(page);
  check(await page.locator(f('profession', 'profession')).inputValue() === '356', 'angler: profession fishing');
  check(await page.locator(f('profession', 'minSkill')).inputValue() === '150', 'angler: skill 150');
  await submit(page);
  check(await saved(page), 'angler: saved unchanged');
  check(await titleValues(page, angler) === "{ '1': 'Geduld des Anglers', '2': 'Patience of the Angler' }", 'angler: both languages kept after saving');

  check(errors.length === 0, `page errors: ${errors.join(' | ')}`);
  await browser.close();
  console.log(`check-trophies: ${checks} checks, ${failed} failed`);
  process.exit(failed === 0 ? 0 : 1);
})().catch((e) => {
  console.error(e);
  process.exit(1);
});
