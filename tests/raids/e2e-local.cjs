'use strict';
// Ende-zu-Ende-Test des Raid-Pakets auf einer LOKALEN Testinstanz mit dem Kalender-Stub (tests/raids/stub-calendar/)
// und den Daten aus tests/raids/seed-local.php. Ablauf: docs/raids-package.md, Abschnitt „Tests“.
//   node tests/raids/e2e-local.cjs '<JSON-Ausgabe von seed-local.php>' [baseUrl]
// ACP-Anmeldung wie scripts/testenv/acp-login.cjs (TestAdmin). Die Passwörter der Testbenutzer liest das Skript aus
// $RAIDS_TESTENV_STATE (Standard /var/lib/wsc-testenv-raids) und gibt sie nicht aus. Schreibt auf der Instanz
// (Vorlage, Anmeldungen, Kennzeichen). Nicht gegen Testinstanz oder Zielseite einsetzen: der Stub ist kein Kalender.
const fs = require('fs');
const path = require('path');
const { chromium } = require('playwright');
const { acpLogin } = require('../../scripts/testenv/acp-login.cjs');

const [seedArg, baseArg] = process.argv.slice(2);
if (!seedArg) {
  console.error("usage: e2e-local.cjs '<seed json>' [baseUrl]");
  process.exit(2);
}
const SEED = JSON.parse(seedArg);
const BASE = (baseArg || 'http://localhost').replace(/\/$/, '');
if (!/^http:\/\/(localhost|127\.0\.0\.1)(:\d+)?$/.test(BASE)) {
  console.error('refusing: only for a local instance');
  process.exit(2);
}
const STATE = process.env.RAIDS_TESTENV_STATE || '/var/lib/wsc-testenv-raids';
const password = (name) => fs.readFileSync(path.join(STATE, `${name.toLowerCase()}-password`), 'utf8').trim();

let failed = 0;
function check(label, ok, detail = '') {
  console.log(`${ok ? 'ok  ' : 'FAIL'} ${label}${detail ? ` (${detail})` : ''}`);
  if (!ok) failed++;
}
const text = async (locator) => (await locator.innerText()).replace(/\s+/g, ' ').trim();

function watch(page, sink) {
  page.on('pageerror', (e) => sink.push(`pageerror: ${e.message}`));
  page.on('console', (m) => { if (m.type() === 'error') sink.push(`console: ${m.text()}`); });
}

async function frontendLogin(context, user) {
  const page = await context.newPage();
  await page.goto(`${BASE}/index.php?login/`, { waitUntil: 'networkidle' });
  await page.fill('#content input[name=username]', user);
  await page.fill('#content input[name=password]', password(user));
  await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle' }), page.click('#content .formSubmit [type=submit]')]);
  if (await page.locator('#content input[name=password]').count()) throw new Error(`frontend login as ${user} failed`);
  return page;
}

const eventUrl = (id) => `${BASE}/index.php?stub-calendar-event/&id=${id}`;
const roster = (page) => page.locator('[data-lootandorder-raid-part=roster]');
const summary = (page) => page.locator('[data-lootandorder-raid-part=summary]');
const slot = (page, user) => roster(page).locator('.lootAndOrderRaidRoster__slot', { hasText: user }).first();
// 0.1.2: offene Plätze je Rolle in einer Zeile „N Plätze offen“ (Massentest auf der Testinstanz, 2026-12-14)
async function openRows(page) {
  return roster(page).locator('.lootAndOrderRaidRoster__group:not(.lootAndOrderRaidRoster__group--none):not(.lootAndOrderRaidRoster__group--maybe)').evaluateAll((groups) => groups.map((g) => {
    const [count, target] = g.querySelector('.lootAndOrderRaidRoster__count').textContent.trim().split('/').map(Number);
    const rows = [...g.querySelectorAll('.lootAndOrderRaidRoster__slot--open')].map((r) => r.textContent.replace(/\s+/g, ' ').trim());
    const open = Math.max(0, target - count);
    const want = open === 0 ? [] : [`${open} ${open === 1 ? 'Platz' : 'Plätze'} offen`];
    return { ok: JSON.stringify(rows) === JSON.stringify(want), rows, want };
  }));
}

// WoltLab schließt offene Dropdowns bei jedem Scroll-Ereignis (Ui/Dropdown/Simple.js, onScroll); Playwright scrollt
// vor dem Klick, daher erst scrollen, kurz warten, dann klicken.
async function menuOf(page, user) {
  const toggle = slot(page, user).locator('.dropdownToggle');
  if (!(await toggle.count())) return null;
  await toggle.scrollIntoViewIfNeeded();
  await page.waitForTimeout(400);
  await toggle.click();
  await page.waitForTimeout(300);
  return page.locator('.dropdownMenu.dropdownOpen a');
}

async function mark(page, user, label) {
  const items = await menuOf(page, user);
  if (items === null) throw new Error(`no mark menu for ${user}`);
  const item = items.filter({ hasText: label }).first();
  await item.waitFor({ state: 'visible', timeout: 5000 });
  const [response] = await Promise.all([page.waitForResponse((r) => r.url().includes('/marks')), item.click()]);
  const status = response.status();
  await page.waitForResponse((r) => r.url() === page.url() && r.request().method() === 'GET').catch(() => {});
  await page.waitForTimeout(800);
  return status;
}

async function submitForm(page) {
  await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle' }), page.click('#content .formSubmit [type=submit]')]);
}

async function rpc(page, pathPart, body) {
  return page.evaluate(([p, b]) => new Promise((resolve) => {
    require(['WoltLabSuite/Core/Ajax/Backend'], (Backend) => {
      Backend.prepareRequest(window.WSC_RPC_API_URL + p).post(b).fetchAsJson()
        .then((r) => resolve({ status: 200, body: r }), (e) => resolve({ status: e.response ? e.response.status : 0 }));
    });
  }), [pathPart, body]);
}

// Speichern wie der Kalender, aber ohne Dialog und Skript (umgeht die Prüfung im Browser): Ajax-Proxy des Core
async function proxySave(page, eventDateID, decision) {
  return page.evaluate(async ([id, d]) => {
    const body = new URLSearchParams({ actionName: 'save', className: 'calendar\\data\\event\\date\\EventDateAction',
      'objectIDs[0]': String(id), 'parameters[decision]': d, 'parameters[companions]': '0', 'parameters[username]': '' });
    const r = await fetch('index.php?ajax-proxy/&t=' + window.SECURITY_TOKEN, { method: 'POST', body, credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    const json = await r.json().catch(() => null);
    return { status: r.status, message: json && (json.message || json.errorMessage) || '' };
  }, [eventDateID, decision]);
}

async function openDialog(page) {
  await page.click('#stubParticipate');
  await page.waitForSelector('#stubSubmit');
  await page.waitForTimeout(300);
}

async function submitDialog(page, expectSignup) {
  const signup = expectSignup ? page.waitForResponse((r) => r.url().includes('/signup'), { timeout: 20000 }) : null;
  await page.click('#stubSubmit');
  if (signup) {
    const r = await signup;
    const body = await r.json().catch(() => null);
    await page.waitForTimeout(2500);
    return { status: r.status(), body };
  }
  await page.waitForTimeout(800);
  return null;
}

(async () => {
  const browser = await chromium.launch();
  const errors = [];
  const expected400 = [];

  // --- ACP ---------------------------------------------------------------------------------------------------------
  const adminContext = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  const acp = await adminContext.newPage();
  watch(acp, errors);
  await acpLogin(acp, BASE);
  await acp.goto(`${BASE}/acp/index.php?loot-and-order-raid-list/`, { waitUntil: 'networkidle' });
  const rows = await acp.locator('table tbody tr').allInnerTexts();
  check('ACP: 3 Vorlagen aus der Installation', rows.length === 3, `${rows.length}`);
  check('ACP: Vorbelegung 10 / 2/2/6', rows.some((r) => /10\s+2 \/ 2 \/ 6/.test(r)));

  check('ACP: Liste zeigt Mindeststufe 60 (E19)', rows.every((r) => /\b60\b/.test(r)), rows.join(' | '));
  await acp.goto(`${BASE}/acp/index.php?loot-and-order-raid-edit/1/`, { waitUntil: 'networkidle' });
  check('ACP: Mindeststufe der Vorlage 60 (E19)', (await acp.locator('#minLevel').inputValue()) === '60');
  await acp.locator('select[name="categoryIDs[]"]').selectOption({ label: 'Raids' });
  await submitForm(acp);
  check('ACP: Kategorie „Raids“ zugeordnet', (await acp.locator('woltlab-core-notice[type=success], .success').count()) > 0);

  // Neue Vorlage: dieselbe Kategorie ist belegt → Fehler; Summe der Plätze > Spielerzahl → Fehler
  await acp.goto(`${BASE}/acp/index.php?loot-and-order-raid-add/`, { waitUntil: 'networkidle' });
  check('ACP: neue Vorlage mit Mindeststufe 60 vorbelegt', (await acp.locator('#minLevel').inputValue()) === '60');
  await acp.locator('#content input[id=title]').fill('E2E-Testraid');
  await acp.fill('#raidSize', '5');
  await acp.fill('#tanks', '2');
  await acp.fill('#healers', '2');
  await acp.fill('#damage', '6');
  await acp.locator('select[name="categoryIDs[]"]').selectOption({ label: 'Raids' });
  await submitForm(acp);
  const addErrors = await acp.locator('.innerError').allInnerTexts();
  check('ACP: Plätze > Spielerzahl abgelehnt', addErrors.some((e) => /übersteigen die Spielerzahl/.test(e)), addErrors.join(' | '));
  check('ACP: belegte Kategorie abgelehnt', addErrors.some((e) => /anderen Vorlage zugeordnet/.test(e)), addErrors.join(' | '));
  await acp.fill('#raidSize', '10');
  await acp.locator('select[name="categoryIDs[]"]').selectOption([]);
  await submitForm(acp);
  check('ACP: neue Vorlage gespeichert', (await acp.locator('woltlab-core-notice[type=success], .success').count()) > 0,
    (await acp.locator('.innerError').allInnerTexts()).join(' | '));

  await acp.goto(`${BASE}/acp/index.php?loot-and-order-raid-list/`, { waitUntil: 'networkidle' });
  const newRow = acp.locator('tr.gridView__row', { hasText: 'E2E-Testraid' });
  check('ACP: neue Vorlage gelistet', (await newRow.count()) === 1);
  check('ACP: Liste zeigt Kategorie „Raids“', (await text(acp.locator('tr.gridView__row', { hasText: 'Tiefengrabhügel' }))).includes('Raids'));
  await newRow.locator('.dropdownToggle').click();
  await acp.locator('.dropdownMenu:visible [data-interaction=delete]').first().click();
  const dialog = acp.locator('dialog[open]');
  await dialog.waitFor();
  const del = acp.waitForResponse((r) => r.request().method() === 'DELETE');
  await dialog.locator('.dialog__control button.button--primary, .dialog__control button[type=submit]').first().click();
  check('ACP: Vorlage gelöscht (DELETE)', (await del).status() < 300);
  await acp.goto(`${BASE}/acp/index.php?loot-and-order-raid-list/`, { waitUntil: 'networkidle' });
  check('ACP: gelöschte Vorlage nicht mehr gelistet', (await acp.locator('tr.gridView__row', { hasText: 'E2E-Testraid' }).count()) === 0);

  // --- Frontend als TestAdmin (Ersteller des Termins, darf verwalten) ----------------------------------------------
  const page = await adminContext.newPage();
  watch(page, errors);
  page.on('response', (r) => { if (r.status() === 400) expected400.push(r.url()); });

  await page.goto(eventUrl(SEED.otherDate), { waitUntil: 'networkidle' });
  check('Termin ohne Raid-Kategorie: kein Roster', (await page.locator('[data-lootandorder-raid]').count()) === 0);
  await openDialog(page);
  check('Termin ohne Raid-Kategorie: keine Rollenfelder', (await page.locator('#lootAndOrderRaidSignup').count()) === 0);
  check('Termin ohne Raid-Kategorie: Begleiter sichtbar', await page.locator('#eventDateParticipationCompanionsContainer').isVisible());

  await page.goto(eventUrl(SEED.raidDate), { waitUntil: 'networkidle' });
  check('Raid-Termin: Roster und Kurzfassung', (await roster(page).count()) === 1 && (await summary(page).count()) === 1);
  // wie im Kalender: Roster in .htmlContent, Kurzfassung in dl.dataList (Testinstanz 2026-12-14)
  const listStyle = await roster(page).locator('.lootAndOrderRaidRoster__list').first().evaluate((e) => {
    const c = getComputedStyle(e);
    return { inHtmlContent: e.closest('.htmlContent') !== null, marginLeft: c.marginLeft, paddingLeft: c.paddingLeft, listStyle: c.listStyleType };
  });
  check('Roster in .htmlContent ohne Listeneinzug', listStyle.inHtmlContent && listStyle.marginLeft === '0px' && listStyle.paddingLeft === '0px' && listStyle.listStyle === 'none', JSON.stringify(listStyle));
  check('Kurzfassung in dl.dataList', await summary(page).evaluate((e) => e.parentElement.matches('dl.dataList')));
  check('Roster: Heiler-Anmeldung aus dem Seed', (await text(slot(page, 'RaidHealer'))).includes('Testdruide'));
  check('Roster: Begleiter-Warnung', (await text(roster(page))).includes('Begleiter'));
  check('Roster: „vielleicht“ getrennt', (await text(roster(page).locator('.lootAndOrderRaidRoster__group--maybe'))).includes('RaidMember'));
  check('Kurzfassung: Belegung 3/10 (Heiler mit Begleiter, Rekrut)', (await text(summary(page))).includes('3/10'), await text(summary(page)));
  // E20: Zusage ohne berechtigten Charakter
  const ineligible = roster(page).locator('.lootAndOrderRaidRoster__group--none');
  check('Roster: Gruppe „Nicht berechtigt“ mit RaidRecruit', (await text(ineligible)).includes('Nicht berechtigt') && (await text(ineligible)).includes('RaidRecruit'));
  check('Roster: Warnung „keinen Gildencharakter ab Stufe 60“', (await text(roster(page).locator('.lootAndOrderRaidRoster__warnings'))).includes('keinen Gildencharakter ab Stufe 60'));
  check('Roster: „vielleicht“ ohne Charakter als „nicht berechtigt“ markiert', (await text(slot(page, 'RaidMember'))).includes('nicht berechtigt'));
  // ab 0.3.0 hat jeder Eintrag für die Raidleitung „Anmeldung bearbeiten“ (F6), aber weiter keine Kennzeichen
  const recruitItems = await (await menuOf(page, 'RaidRecruit')).allInnerTexts();
  check('Roster: keine Kennzeichen für nicht Berechtigte', recruitItems.length === 1 && recruitItems[0].trim() === 'Anmeldung bearbeiten', recruitItems.join(' | '));
  await page.keyboard.press('Escape');
  // E21–E25: Chips aus den Zusagen „ja“ mit berechtigtem Charakter (Seed: Druide Wiederherstellung)
  const chip = (p, key) => roster(p).locator(`.lootAndOrderRaidChip[data-effect=${key}]`);
  check('Buffs: 14 Chips (10 Buffs, 4 Werkzeuge)', (await roster(page).locator('.lootAndOrderRaidChip').count()) === 14);
  check('Buffs: Mal der Wildnis abgedeckt (Druide)', (await chip(page, 'markOfTheWild').getAttribute('data-state')) === 'covered'
    && (await text(chip(page, 'markOfTheWild'))).includes('Verbessertes Mal der Wildnis: abgedeckt durch 1'));
  check('Buffs: Battle Shout fehlt (Krieger des Rekruten ist nicht berechtigt und zählt nicht)', (await chip(page, 'battleShout').getAttribute('data-state')) === 'missing');
  check('Buffs: Community-Einträge gestrichelt, Blizzard-Einträge nicht',
    (await chip(page, 'battleShout').evaluate((e) => getComputedStyle(e).borderTopStyle)) === 'dashed'
    && (await chip(page, 'markOfTheWild').evaluate((e) => getComputedStyle(e).borderTopStyle)) === 'solid');
  check('Buffs: Chips ohne Listenrand aus .htmlContent', (await chip(page, 'battleShout').evaluate((e) => getComputedStyle(e).margin)) === '0px');
  const open1 = await openRows(page);
  check('Roster: offene Plätze je Rolle in einer Zeile', open1.length === 3 && open1.every((g) => g.ok), JSON.stringify(open1));

  await openDialog(page);
  check('Dialog: Rollenfelder vorhanden', (await page.locator('#lootAndOrderRaidRole').count()) === 1);
  check('Dialog: Begleiter ausgeblendet (E12)', !(await page.locator('#eventDateParticipationCompanionsContainer').isVisible()));
  check('Dialog: Main-Charakter vorbelegt', (await page.locator('#lootAndOrderRaidCharacter').inputValue()) === String(SEED.characters.adminWarrior));
  check('Dialog: Rolle aus Charakter vorbelegt', (await page.locator('#lootAndOrderRaidRole').inputValue()) === 'tank');
  check('Dialog: keine Option „ohne Charakter“', (await page.locator('#lootAndOrderRaidCharacter option[value="0"]').count()) === 0);
  const brings = page.locator('.lootAndOrderRaidSignup__brings');
  check('Dialog: Krieger bringt Battle Shout (E24)', (await brings.isVisible()) && (await text(brings)).includes('Battle Shout'), await text(brings));
  const missing = await text(page.locator('.lootAndOrderRaidSignup__missing'));
  check('Dialog: „Im Raid fehlt noch“ ohne Mal der Wildnis, mit Göttlicher Wille', missing.includes('Göttlicher Wille') && !missing.includes('Mal der Wildnis'), missing);
  const specs = await page.locator('#lootAndOrderRaidSpecialization option').evaluateAll((os) => os.filter((o) => !o.hidden && !o.disabled).map((o) => o.value));
  check('Dialog: nur Spezialisierungen der Klasse', specs.length === 4 && specs.includes('257'), specs.join(','));
  await page.selectOption('#lootAndOrderRaidCharacter', String(SEED.characters.adminPriest));
  check('Dialog: Charakterwechsel übernimmt Rolle', (await page.locator('#lootAndOrderRaidRole').inputValue()) === 'healer');
  check('Dialog: Priester bringt Göttlicher Wille', (await text(brings)).includes('Göttlicher Wille') && !(await text(brings)).includes('Battle Shout'), await text(brings));
  await page.selectOption('#lootAndOrderRaidCharacter', String(SEED.characters.adminWarrior));

  await page.selectOption('#eventDateParticipationDecision', 'yes');
  await page.selectOption('#lootAndOrderRaidRole', '');
  await submitDialog(page, false);
  check('Prüfung: „ja“ ohne Rolle blockiert', (await page.locator('#stubDialog small.innerError').count()) === 1 && (await page.locator('#stubDialog').isVisible()));

  await page.selectOption('#lootAndOrderRaidRole', 'tank');
  let signupRequests = 0;
  const countSignup = (r) => { if (r.url().includes('/signup')) signupRequests++; };
  page.on('request', countSignup);
  const saved = await submitDialog(page, true);
  await page.waitForTimeout(2000);
  page.off('request', countSignup);
  check('Speichern: Rolle gespeichert', saved.status === 200 && saved.body && saved.body.saved === true, JSON.stringify(saved));
  check('Speichern: genau eine Anfrage', signupRequests === 1, `${signupRequests}`);

  // Langsamer Kalender (wie auf der Testinstanz beobachtet): Der Zeitgeber (1 s) sendet, bevor der Kalender den
  // Container ersetzt; der MutationObserver darf dann keine zweite Anfrage auslösen, solange die erste läuft.
  const delay = (ms) => async (route) => { const response = await route.fetch(); await new Promise((r) => setTimeout(r, ms)); await route.fulfill({ response }); };
  const isSave = (url) => url.href.includes('ajax-proxy');
  await page.route(isSave, delay(1500));
  await page.route('**/lootandorder/raids/dates/*/signup', delay(3000));
  await openDialog(page);
  await page.selectOption('#eventDateParticipationDecision', 'yes');
  await page.selectOption('#lootAndOrderRaidRole', 'tank');
  signupRequests = 0;
  page.on('request', countSignup);
  const slow = await submitDialog(page, true);
  await page.waitForTimeout(3000);
  page.off('request', countSignup);
  await page.unroute(isSave);
  await page.unroute('**/lootandorder/raids/dates/*/signup');
  check('Langsamer Kalender: gespeichert mit genau einer Anfrage', slow.status === 200 && slow.body && slow.body.saved === true && signupRequests === 1, `${signupRequests}, ${JSON.stringify(slow)}`);
  check('Roster: TestAdmin als Tank', (await text(roster(page).locator('.lootAndOrderRaidRoster__group--tank'))).includes('TestAdmin'));
  check('Kurzfassung: Belegung 4/10 nach Anmeldung', (await text(summary(page))).includes('4/10'));
  check('Buffs: Battle Shout nach Anmeldung des Kriegers abgedeckt', (await chip(page, 'battleShout').getAttribute('data-state')) === 'covered');
  const open2 = await openRows(page);
  check('Roster: offene Plätze nach Anmeldung neu gezählt', open2.length === 3 && open2.every((g) => g.ok), JSON.stringify(open2));

  const containerBefore = await page.locator('.dropdownMenuContainer > .dropdownMenu').count();
  check('Kennzeichen: Raidleiter setzen', (await mark(page, 'RaidHealer', 'Raidleiter')) === 200);
  check('Roster: RL-Abzeichen', (await text(slot(page, 'RaidHealer'))).includes('RL'));
  check('Kennzeichen: Main Tank setzen', (await mark(page, 'TestAdmin', 'Main Tank')) === 200);
  check('Kurzfassung: Main Tank', /Main Tank:? ?TestAdmin/.test(await text(summary(page))), await text(summary(page)));
  check('Kennzeichen: Off Tank setzen', (await mark(page, 'TestAdmin', 'Off Tank')) === 200);
  check('Kurzfassung: Main Tank frei, Off Tank gesetzt', /Off Tanks:? ?TestAdmin/.test(await text(summary(page))));
  check('Kennzeichen: entfernen', (await mark(page, 'TestAdmin', 'entfernen')) === 200);
  check('Roster: keine Tank-Abzeichen', !/\b(MT|OT)\b/.test(await text(slot(page, 'TestAdmin'))));
  check('Kennzeichen: Main Tank erneut', (await mark(page, 'TestAdmin', 'Main Tank')) === 200);
  const containerAfter = await page.locator('.dropdownMenuContainer > .dropdownMenu').count();
  check('Dropdown-Menüs nach Neuladen nicht angesammelt', containerAfter <= containerBefore, `${containerBefore} → ${containerAfter}`);

  const offOnHealer = await rpc(page, `lootandorder/raids/dates/${SEED.raidDate}/marks`, { mark: 'off', userID: SEED.healer });
  check('Server: Off Tank für Heiler abgelehnt', offOnHealer.status === 400, JSON.stringify(offOnHealer));
  const badRole = await rpc(page, `lootandorder/raids/dates/${SEED.raidDate}/signup`, { decision: 'yes', role: 'pet', characterID: 0, specializationID: 0 });
  check('Server: unbekannte Rolle abgelehnt', badRole.status === 400, JSON.stringify(badRole));
  const foreign = await rpc(page, `lootandorder/raids/dates/${SEED.raidDate}/signup`, { decision: 'yes', role: 'healer', characterID: SEED.characters.healerDruid, specializationID: 0 });
  check('Server: fremder Charakter abgelehnt', foreign.status === 400, JSON.stringify(foreign));
  const noChar = await rpc(page, `lootandorder/raids/dates/${SEED.raidDate}/signup`, { decision: 'yes', role: 'tank', characterID: 0, specializationID: 0 });
  check('Server: „ja“ ohne Charakter abgelehnt (E20)', noChar.status === 400, JSON.stringify(noChar));
  const recruitLeader = await rpc(page, `lootandorder/raids/dates/${SEED.raidDate}/marks`, { mark: 'leader', userID: SEED.recruit });
  check('Server: Raidleiter für nicht Berechtigten abgelehnt (E20)', recruitLeader.status === 400, JSON.stringify(recruitLeader));

  // Teilnahme für einen anderen Benutzer: Rollenfelder ausgeblendet (E6)
  await openDialog(page);
  await page.locator('input[name=eventDateParticipationUsername][value="1"]').check();
  await page.waitForTimeout(200);
  check('Dialog: anderer Benutzer → Rollenfelder ausgeblendet (E6)', !(await page.locator('#lootAndOrderRaidSignup').isVisible()));
  await page.locator('input[name=eventDateParticipationUsername][value="0"]').check();
  await page.waitForTimeout(200);
  check('Dialog: eigener Benutzer → Rollenfelder sichtbar', await page.locator('#lootAndOrderRaidSignup').isVisible());
  await page.goto(eventUrl(SEED.raidDate), { waitUntil: 'networkidle' });

  // --- RaidHealer (Raidleiter, ohne Gruppenrecht) und RaidMember -----------------------------------------------------
  const healerContext = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  const healer = await frontendLogin(healerContext, 'RaidHealer');
  watch(healer, errors);
  healer.on('response', (r) => { if (r.status() === 400) expected400.push(r.url()); });
  await healer.goto(eventUrl(SEED.raidDate), { waitUntil: 'networkidle' });
  const healerMenu = await menuOf(healer, 'TestAdmin');
  const healerItems = healerMenu ? await healerMenu.allInnerTexts() : [];
  check('Raidleiter: darf Tank-Kennzeichen setzen', healerItems.some((t) => t.includes('Off Tank')), healerItems.join(' | '));
  check('Raidleiter: darf keinen Raidleiter setzen', !healerItems.some((t) => t.includes('Raidleiter')));
  await healer.reload({ waitUntil: 'networkidle' });
  const healerLeader = await rpc(healer, `lootandorder/raids/dates/${SEED.raidDate}/marks`, { mark: 'leader', userID: SEED.admin });
  check('Server: Raidleiter ohne Recht abgelehnt', healerLeader.status === 400 || healerLeader.status === 403, JSON.stringify(healerLeader));
  check('Raidleiter setzt Off Tank', (await mark(healer, 'TestAdmin', 'Off Tank')) === 200);

  const memberContext = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  const member = await frontendLogin(memberContext, 'RaidMember');
  watch(member, errors);
  member.on('response', (r) => { if (r.status() === 400) expected400.push(r.url()); });
  await member.goto(eventUrl(SEED.raidDate), { waitUntil: 'networkidle' });
  check('Mitglied: keine Kennzeichen-Aktionen', (await roster(member).locator('.dropdownToggle').count()) === 0);
  const memberMark = await rpc(member, `lootandorder/raids/dates/${SEED.raidDate}/marks`, { mark: 'main', userID: SEED.admin });
  check('Server: Kennzeichen ohne Recht abgelehnt', memberMark.status === 400 || memberMark.status === 403, JSON.stringify(memberMark));
  // E20: Gildencharakter unter Stufe 60 und Charakter außerhalb der Gilde – beide abgelehnt (Kalender-Entscheidung „vielleicht“)
  const lowLevel = await rpc(member, `lootandorder/raids/dates/${SEED.raidDate}/signup`, { decision: 'maybe', role: 'damage', characterID: SEED.characters.memberHunter, specializationID: 0 });
  check('Server: Gildencharakter unter Mindeststufe abgelehnt', lowLevel.status === 400, JSON.stringify(lowLevel));
  const noGuild = await rpc(member, `lootandorder/raids/dates/${SEED.raidDate}/signup`, { decision: 'maybe', role: 'damage', characterID: SEED.characters.memberMage, specializationID: 0 });
  check('Server: Charakter außerhalb der Gilde abgelehnt', noGuild.status === 400, JSON.stringify(noGuild));
  // E20 Punkt 5: Zusage am Skript vorbei über den Ajax-Proxy – serverseitig gesperrt, Kalender speichert nichts
  const bypass = await proxySave(member, SEED.raidDate, 'yes');
  check('Server: Zusage ohne berechtigten Charakter am Skript vorbei gesperrt', bypass.status === 400 && bypass.message.includes('Stufe 60'), JSON.stringify(bypass));
  await member.reload({ waitUntil: 'networkidle' });
  check('Kalender: Entscheidung nach gesperrter Zusage unverändert „vielleicht“', (await text(roster(member).locator('.lootAndOrderRaidRoster__group--maybe'))).includes('RaidMember'));
  await openDialog(member);
  const notice = member.locator('#lootAndOrderRaidSignup woltlab-core-notice');
  check('Mitglied ohne berechtigten Charakter: Hinweis statt Auswahl', (await notice.count()) === 1
    && (await text(notice)).includes('Stufe 60') && (await member.locator('#lootAndOrderRaidCharacter, #lootAndOrderRaidRole').count()) === 0);
  await member.selectOption('#eventDateParticipationDecision', 'maybe');
  await submitDialog(member, false);
  check('Prüfung: „vielleicht“ ohne berechtigten Charakter blockiert', (await member.locator('#stubDialog small.innerError').count()) === 1 && (await member.locator('#stubDialog').isVisible()));
  await member.selectOption('#eventDateParticipationDecision', 'no');
  const memberNo = await submitDialog(member, true);
  check('Mitglied: „nein“ möglich', memberNo.status === 200 && memberNo.body && memberNo.body.saved === true, JSON.stringify(memberNo));
  await member.goto(eventUrl(SEED.raidDate), { waitUntil: 'networkidle' });
  check('Roster: RaidMember nach „nein“ nicht mehr gelistet', (await roster(member).locator('.lootAndOrderRaidRoster__slot', { hasText: 'RaidMember' }).count()) === 0);

  // --- Absage: Anmeldung und Kennzeichen entfallen -------------------------------------------------------------------
  await page.goto(eventUrl(SEED.raidDate), { waitUntil: 'networkidle' });
  await openDialog(page);
  await page.selectOption('#eventDateParticipationDecision', 'no');
  const no = await submitDialog(page, true);
  check('Absage: Anmeldung entfernt', no.status === 200, JSON.stringify(no));
  await page.goto(eventUrl(SEED.raidDate), { waitUntil: 'networkidle' });
  check('Roster: TestAdmin nach Absage nicht mehr gelistet', (await roster(page).locator('.lootAndOrderRaidRoster__slot', { hasText: 'TestAdmin' }).count()) === 0);
  check('Kurzfassung: kein Main/Off Tank nach Absage', !(await text(summary(page))).includes('TestAdmin'));

  // Die Ablehnungen oben (8× 400, 2× 403) meldet der Browser als „Failed to load resource“; genau diese, sonst nichts
  const rejected = errors.filter((e) => /Failed to load resource: .*status of (400|403)/.test(e));
  const unexpected = errors.filter((e) => !rejected.includes(e));
  check('Ablehnungen: genau die erwarteten 10 (400/403)', rejected.length === 10 && expected400.length === 8, `${rejected.length}, davon 400: ${expected400.length}`);
  check('keine unerwarteten JS-Fehler', unexpected.length === 0, unexpected.join(' | '));
  await browser.close();
  console.log(failed ? `${failed} check(s) FAILED` : 'all checks passed');
  process.exit(failed ? 1 : 0);
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
