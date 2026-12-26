'use strict';
// Browsertest der Raid-Anmeldung ab 0.3.0 auf einer LOKALEN Testinstanz mit dem Kalender-Stub, nach
// tests/raids/seed-local.php: Anmeldeschluss und Raidleitung (F6), gleiche Antwort für verborgene und fehlende Termine
// (K17), Meldung bei gescheitertem Speichern (K16), Fehler am Feld und Bedienung nur mit der Tastatur (K19).
//   node tests/raids/leadership-local.cjs '<JSON-Ausgabe von seed-local.php>' [screenshotDir]
// Schreibt auf der Instanz, auch direkt in die Datenbank (mysql, als root). Der Browser erreicht nur localhost.
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');
const { chromium } = require('playwright');
const { acpLogin } = require('../../scripts/testenv/acp-login.cjs');

const [seedArg, SHOTS] = process.argv.slice(2);
if (!seedArg) throw new Error("usage: leadership-local.cjs '<seed json>' [screenshotDir]");
const SEED = JSON.parse(seedArg);
const BASE = 'http://localhost';
const STATE = process.env.RAIDS_TESTENV_STATE || '/var/lib/wsc-testenv-raids';
const sql = (query) => execFileSync('mysql', ['wsc', '-N', '-B', '-e', query], { encoding: 'utf8' }).trim();
// axe-core: in der CI aus tests/ci (NODE_PATH), lokal aus tests/qa (npm ci --prefix tests/qa)
const AXE = [() => require.resolve('axe-core/axe.min.js'), () => require.resolve('../qa/node_modules/axe-core/axe.min.js')]
  .map((find) => { try { return find(); } catch { return null; } }).find(Boolean);
if (!AXE) throw new Error('axe-core missing (npm ci --prefix tests/qa)');
const DATE = SEED.raidDate;
const deadline = (seconds) => sql(`UPDATE wcf1_stubcal_event_date SET participationEndTime = UNIX_TIMESTAMP() + (${seconds}) WHERE eventDateID = ${DATE}`);
const signupOf = (userID) => sql(`SELECT CONCAT_WS(' ', characterID, specializationID, role, decision, isOverride) FROM wcf1_lootandorder_raid_signup WHERE eventDateID = ${DATE} AND userID = ${userID}`);
const calendarOf = (userID) => sql(`SELECT decision FROM wcf1_stubcal_participation WHERE eventDateID = ${DATE} AND userID = ${userID}`);

let ok = 0;
const failed = [];
const check = (name, pass, detail = '') => {
  if (pass) ok++; else failed.push(name);
  console.log(`${pass ? 'ok  ' : 'FAIL'} ${name}${detail === '' ? '' : ` (${detail})`}`);
};
const text = async (locator) => (await locator.innerText()).replace(/\s+/g, ' ').trim();
const errors = [];
const eventUrl = (id) => `${BASE}/index.php?stub-calendar-event/&id=${id}`;
const editUrl = (id, userID) => `${BASE}/index.php?loot-and-order-raid-signup-edit/${id}/&userID=${userID}`;
const roster = (page) => page.locator('[data-lootandorder-raid-part=roster]');
const slot = (page, userID) => roster(page).locator(`.lootAndOrderRaidRoster__slot[data-user-id="${userID}"]`);
const group = (page, name) => roster(page).locator(`.lootAndOrderRaidRoster__group--${name}`);
const dialogOf = (page) => page.locator('woltlab-core-dialog dialog[open]');
const shot = async (page, name) => { if (SHOTS) await page.screenshot({ path: path.join(SHOTS, `${name}.png`) }); };

async function login(browser, user) {
  const context = await browser.newContext({ locale: 'de-DE', viewport: { width: 1280, height: 1000 } });
  context.setDefaultTimeout(10000);
  const page = await context.newPage();
  page.on('pageerror', (e) => errors.push(e.message));
  if (user === 'TestAdmin') {
    await acpLogin(page, BASE);
  } else {
    await page.goto(`${BASE}/index.php?login/`);
    await page.fill('#content input[name=username]', user);
    await page.fill('#content input[name=password]', fs.readFileSync(path.join(STATE, `${user.toLowerCase()}-password`), 'utf8').trim());
    await Promise.all([page.waitForNavigation(), page.click('#content .formSubmit [type=submit]')]);
  }
  return page;
}
// Antwort eines Endpunkts oder einer Seite wie sie das Skript des Kalenders bzw. der Dialog abruft
async function request(page, url, body) {
  return page.evaluate(async ([u, b]) => {
    const token = document.cookie.match(/XSRF-TOKEN=([^;]+)/);
    const r = await fetch(u, { method: b ? 'POST' : 'GET', body: b ? JSON.stringify(b) : undefined, headers: {
      ...(b ? { 'Content-Type': 'application/json' } : {}), Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-XSRF-TOKEN': token ? decodeURIComponent(token[1]) : '' } });
    return { status: r.status, body: await r.text() };
  }, [url, body]);
}
const rpc = (page, id, action, body) => request(page, `${BASE}/index.php?api/rpc/lootandorder/raids/dates/${id}/${action}`, body);
async function openSignup(page, decision) {
  await page.goto(eventUrl(DATE));
  await page.click('#stubParticipate');
  await page.waitForSelector('#stubSubmit');
  await page.selectOption('#eventDateParticipationDecision', decision);
}
async function menuItem(page, userID, label) {
  const toggle = slot(page, userID).locator('.dropdownToggle');
  await toggle.scrollIntoViewIfNeeded();
  await page.waitForTimeout(300);
  await toggle.click();
  await page.locator('.dropdownMenu.dropdownOpen a', { hasText: label }).click();
}
// WCAG 2.0/2.1/2.2 A und AA wie scripts/testenv/qa-suite.cjs, nur für die Elemente des Raid-Pakets
async function axe(page, label, include) {
  await page.waitForTimeout(400); // Einblendung des Dialogs, sonst misst axe halbtransparente Farben
  if (!(await page.evaluate(() => 'axe' in window))) await page.addScriptTag({ path: AXE });
  const result = await page.evaluate(async (selector) => window.axe.run({ include: [selector] }, {
    runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] } }), include);
  check(`axe: ${label}`, result.violations.length === 0 && result.passes.length > 0,
    result.violations.map((v) => `${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(', ')}`).join(' | ') || `${result.passes.length} Regeln bestanden`);
}
// Aktion ausführen und warten, bis das Skript das Roster ausgetauscht hat
async function refreshed(page, action) {
  await roster(page).evaluate((element) => { element.dataset.stale = '1'; });
  await action();
  await page.locator('[data-lootandorder-raid-part=roster]:not([data-stale])').waitFor();
  await page.waitForTimeout(200);
}
const save = (page) => refreshed(page, () => dialogOf(page).locator('.dialog__control button[value=primary]').click());

(async () => {
  // Kategorie der Vorlage zuordnen, RaidMember einen berechtigten Charakter und eine eigene Zusage geben, RaidHealer als
  // Raidleiter ohne Gruppenrecht setzen
  const hunter = SEED.characters.memberHunter;
  sql(`REPLACE INTO wcf1_lootandorder_raid_category (categoryID, raidID) VALUES (${SEED.raidCategory}, 1);
       UPDATE wcf1_lootandorder_character SET level = 60 WHERE characterID = ${hunter};
       UPDATE wcf1_stubcal_participation SET decision = 'yes' WHERE eventDateID = ${DATE} AND userID = ${SEED.member};
       REPLACE INTO wcf1_lootandorder_raid_signup (eventDateID, userID, characterID, specializationID, role, decision, time) VALUES (${DATE}, ${SEED.member}, ${hunter}, 163, 'damage', 'yes', UNIX_TIMESTAMP());
       REPLACE INTO wcf1_lootandorder_raid_date (eventDateID, leaderUserID, setByUserID, time) VALUES (${DATE}, ${SEED.healer}, ${SEED.admin}, UNIX_TIMESTAMP())`);

  const browser = await chromium.launch({ args: ['--no-proxy-server', '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE localhost'] });
  const [admin, leader, member] = await Promise.all(['TestAdmin', 'RaidHealer', 'RaidMember'].map((user) => login(browser, user)));

  // --- K19: Fehler am Feld ---------------------------------------------------------------------------------------------
  await openSignup(admin, 'yes');
  check('Dialog: Anmeldeschluss genannt', /Anmeldeschluss: .*\d{4}/.test(await text(admin.locator('.lootAndOrderRaidSignup__closing'))), await text(admin.locator('.lootAndOrderRaidSignup__closing')));
  await admin.selectOption('#lootAndOrderRaidRole', '');
  await admin.click('#stubSubmit');
  const role = admin.locator('#lootAndOrderRaidRole');
  const described = (await role.getAttribute('aria-describedby')).split(' ');
  check('Fehler: Feld als ungültig markiert und fokussiert', (await role.getAttribute('aria-invalid')) === 'true' && (await role.evaluate((e) => e === document.activeElement)));
  check('Fehler: Meldung mit dem Feld verknüpft', (await text(admin.locator(`#${described[0]}`))) === 'Bitte wähle eine Rolle.' && described[1] === 'lootAndOrderRaidRoleDescription');
  await axe(admin, 'Anmeldefelder mit Fehler', '#lootAndOrderRaidSignup');
  await shot(admin, 'fehler-am-feld');
  await admin.click('#stubSubmit');
  check('Fehler: nach erneutem Absenden nur einmal', (await admin.locator('#stubDialog small.innerError').count()) === 1);
  await role.selectOption('tank');
  check('Fehler: verschwindet nach der Auswahl', (await role.getAttribute('aria-invalid')) === null && (await admin.locator('#stubDialog small.innerError').count()) === 0
    && (await role.getAttribute('aria-describedby')) === 'lootAndOrderRaidRoleDescription');

  // --- K16: Speichern scheitert ----------------------------------------------------------------------------------------
  let requests = 0;
  const isSignup = (url) => url.href.endsWith('/signup'); // ohne URL-Umschreibung: index.php?api/rpc/…/signup
  await admin.route(isSignup, (route) => { requests++; return route.fulfill({ status: 200, contentType: 'application/json', body: '{"saved":false}' }); });
  await admin.click('#stubSubmit');
  const failure = dialogOf(admin);
  await failure.waitFor({ timeout: 20000 });
  check('Nicht gespeichert: Meldung nach 8 Versuchen', requests === 8 && /nicht gespeichert/.test(await text(failure)), `${requests}`);
  check('Nicht gespeichert: noch keine Rolle auf dem Server', signupOf(SEED.admin) === '');
  await axe(admin, 'Meldung „nicht gespeichert“', 'dialog[open]');
  await shot(admin, 'nicht-gespeichert');
  await admin.unroute(isSignup);
  await admin.route(isSignup, (route) => { requests++; return route.fulfill({ status: 500, contentType: 'application/json', body: '{}' }); });
  requests = 0;
  await admin.waitForTimeout(300);
  check('Nicht gespeichert: Fokus im Dialog', await admin.evaluate(() => document.activeElement.closest('dialog') !== null));
  await failure.locator('button[value=primary]').press('Enter');
  await admin.waitForTimeout(1500);
  await failure.waitFor();
  check('Serverfehler: Meldung sofort, keine Schleife', requests === 1 && /nicht gespeichert/.test(await text(failure)), `${requests}`);
  await admin.unroute(isSignup);
  const saved = admin.waitForResponse((r) => isSignup(new URL(r.url())));
  await failure.locator('button[value=primary]').press('Enter');
  check('Erneut versuchen: gespeichert', (await (await saved).json()).saved === true && signupOf(SEED.admin) === `${SEED.characters.adminWarrior} 257 tank yes 0`, signupOf(SEED.admin));

  // --- F6: Anmeldeschluss ----------------------------------------------------------------------------------------------
  const change = { decision: 'yes', role: 'damage', characterID: hunter, specializationID: 0 };
  deadline(-10);
  const grace = await rpc(member, DATE, 'signup', change);
  check('Nachlauf: Rolle bis 30 s nach dem Anmeldeschluss angenommen', grace.status === 200 && signupOf(SEED.member) === `${hunter} damage yes 0`, signupOf(SEED.member));
  deadline(-60);
  const late = await rpc(member, DATE, 'signup', { ...change, specializationID: 163 });
  check('Mitglied nach dem Anmeldeschluss: abgelehnt', late.status === 400 && JSON.parse(late.body).param === 'participation' && signupOf(SEED.member) === `${hunter} damage yes 0`, late.body);
  const own = await rpc(leader, DATE, 'signup', { decision: 'yes', role: 'healer', characterID: SEED.characters.healerDruid, specializationID: 573 });
  check('Raidleiter nach dem Anmeldeschluss: eigene Rolle angenommen', own.status === 200, own.body);

  await member.goto(eventUrl(DATE));
  check('Mitglied: Hinweis „geschlossen“, keine Aktionen', (await member.locator('.lootAndOrderRaidRoster__closed').count()) === 1
    && (await roster(member).locator('.dropdownToggle, [data-lootandorder-raid-edit]').count()) === 0);
  const forbidden = await request(member, editUrl(DATE, SEED.admin));
  check('Mitglied: Dialog der Raidleitung verweigert', forbidden.status === 403, `${forbidden.status}`);

  // Raidleiter ohne Gruppenrecht ändert die Anmeldung eines anderen, nimmt ihn heraus und trägt ihn wieder ein
  await leader.goto(eventUrl(DATE), { waitUntil: 'networkidle' });
  await menuItem(leader, SEED.member, 'Anmeldung bearbeiten');
  await dialogOf(leader).waitFor();
  check('Raidleiter: Dialog vorbelegt', (await leader.locator('#lootAndOrderRaidEdit_raidDecision').inputValue()) === 'yes' && (await leader.locator('#lootAndOrderRaidEdit_raidCharacter').inputValue()) === String(hunter)
    && (await leader.locator('#lootAndOrderRaidEdit_raidSelection3').inputValue()) === '0:damage');
  await leader.selectOption('#lootAndOrderRaidEdit_raidDecision', 'no');
  check('Raidleiter: „nicht dabei“ blendet Charakter und Rolle aus', !(await leader.locator('#lootAndOrderRaidEdit_raidCharacter').isVisible()) && !(await leader.locator('#lootAndOrderRaidEdit_raidSelection3').isVisible()));
  await leader.selectOption('#lootAndOrderRaidEdit_raidDecision', 'maybe');
  await leader.selectOption('#lootAndOrderRaidEdit_raidSelection3', '163:damage');
  await axe(leader, 'Dialog der Raidleitung', 'dialog[open]');
  await shot(leader, 'raidleitung-bearbeiten');
  await save(leader);
  check('Raidleiter: Anmeldung eines anderen geändert', signupOf(SEED.member) === `${hunter} 163 damage maybe 1` && (await text(group(leader, 'maybe'))).includes('durch Raidleitung'), signupOf(SEED.member));
  check('Kalender: Entscheidung unverändert', calendarOf(SEED.member) === 'yes');
  check('Raidleiter: Fokus zurück am Menü des Eintrags', await slot(leader, SEED.member).locator('.dropdownToggle').evaluate((e) => e === document.activeElement));
  await menuItem(leader, SEED.member, 'Anmeldung bearbeiten');
  await dialogOf(leader).waitFor();
  check('Raidleiter: Vorbelegung nennt den geänderten Stand', (await leader.locator('#lootAndOrderRaidEdit_raidDecision').inputValue()) === 'maybe');
  await leader.selectOption('#lootAndOrderRaidEdit_raidDecision', 'no');
  await save(leader);
  check('Raidleiter: Mitglied herausgenommen', (await slot(leader, SEED.member).count()) === 0 && signupOf(SEED.member).endsWith('no 1'), signupOf(SEED.member));

  // Mitglied eintragen, das im Kalender fehlt
  sql(`DELETE FROM wcf1_stubcal_participation WHERE eventDateID = ${DATE} AND userID = ${SEED.member}`);
  await leader.locator('[data-lootandorder-raid-edit][data-user-id="0"]').click();
  await dialogOf(leader).waitFor();
  const options = await leader.locator('#lootAndOrderRaidEdit_raidCharacter option').allInnerTexts();
  check('Eintragen: nur berechtigte Charaktere mit Mitglied', options.length === 4 && options.some((o) => /Testjaeger · 60 · .*\(RaidMember\)/.test(o)) && !options.some((o) => /Testmagier|Testkaempfer/.test(o)), options.join(' | '));
  await leader.selectOption('#lootAndOrderRaidEdit_raidCharacter', String(SEED.characters.adminPriest));
  check('Eintragen: Rollen der Klasse', (await leader.locator('#lootAndOrderRaidEdit_raidSelection5').isVisible()) && !(await leader.locator('#lootAndOrderRaidEdit_raidSelection3').isVisible()));
  await leader.selectOption('#lootAndOrderRaidEdit_raidCharacter', String(hunter));
  await leader.selectOption('#lootAndOrderRaidEdit_raidDecision', 'yes');
  await save(leader);
  check('Eintragen: Mitglied ergänzt, obwohl es im Kalender fehlt', (await text(group(leader, 'damage'))).includes('RaidMember') && calendarOf(SEED.member) === '' && signupOf(SEED.member).endsWith('yes 1'), signupOf(SEED.member));

  // Nicht berechtigtes Mitglied: nur „nicht dabei“
  await menuItem(leader, SEED.recruit, 'Anmeldung bearbeiten');
  await dialogOf(leader).waitFor();
  check('Ohne berechtigten Charakter: nur „nicht dabei“, Grund genannt', (await leader.locator('#lootAndOrderRaidEdit_raidDecision option').allInnerTexts()).join() === 'Nicht dabei'
    && (await leader.locator('#lootAndOrderRaidEdit_raidCharacter').count()) === 0 && (await text(dialogOf(leader))).includes('Stufe 60'));
  await dialogOf(leader).locator('button[value=cancel]').click();

  // Kein Mitglied mit berechtigtem Charakter: Hinweis statt Knopf und kein leerer Dialog
  sql('UPDATE wcf1_lootandorder_raid SET minLevel = 70 WHERE raidID = 1');
  await leader.goto(eventUrl(DATE), { waitUntil: 'networkidle' });
  check('Niemand berechtigt: Hinweis statt „Mitglied eintragen“', (await leader.locator('[data-lootandorder-raid-edit][data-user-id="0"]').count()) === 0
    && /ab Stufe 70/.test(await text(leader.locator('.lootAndOrderRaidRoster__tools'))));
  const gap = await leader.evaluate(() => document.querySelector('.lootAndOrderRaidRoster__tools').getBoundingClientRect().top
    - document.querySelector('.lootAndOrderRaidRoster__closed').getBoundingClientRect().bottom);
  check('Niemand berechtigt: Abstand des Hinweises zur Info-Box', gap >= 14, `${gap} px`);
  check('Niemand berechtigt: kein leerer Dialog', (await request(leader, editUrl(DATE, 0))).status === 404);
  sql('UPDATE wcf1_lootandorder_raid SET minLevel = 60 WHERE raidID = 1');

  // Gruppenrecht genügt, auch ohne Raidleiter zu sein; nur mit der Tastatur
  await admin.goto(eventUrl(DATE), { waitUntil: 'networkidle' });
  await slot(admin, SEED.member).locator('.dropdownToggle').focus();
  await admin.waitForTimeout(500); // der Fokus scrollt die Seite, und beim Scrollen schließt der Core offene Menüs
  await admin.keyboard.press('Enter');
  await admin.waitForTimeout(300);
  // Das Menü des Core setzt den Fokus beim Öffnen auf den ersten Eintrag
  const focused = await admin.evaluate(() => (document.activeElement.nodeName === 'LI' ? document.activeElement.textContent.trim() : document.activeElement.nodeName));
  check('Tastatur: Menüeintrag erreichbar', focused.includes('Anmeldung bearbeiten'), focused.slice(0, 40));
  await admin.keyboard.press('Enter');
  await dialogOf(admin).waitFor();
  await admin.waitForTimeout(300);
  for (let i = 0; i < 6 && (await admin.evaluate(() => document.activeElement.id)) !== 'lootAndOrderRaidEdit_raidDecision'; i++) await admin.keyboard.press('Tab');
  await admin.keyboard.press('ArrowDown');
  check('Tastatur: Auswahl geändert', (await admin.locator('#lootAndOrderRaidEdit_raidDecision').inputValue()) === 'maybe');
  for (let i = 0; i < 6 && (await admin.evaluate(() => document.activeElement.value)) !== 'primary'; i++) await admin.keyboard.press('Tab');
  await refreshed(admin, () => admin.keyboard.press('Enter'));
  check('Tastatur: gespeichert, Fokus zurück am Eintrag', signupOf(SEED.member).endsWith('maybe 1') && (await slot(admin, SEED.member).locator('.dropdownToggle').evaluate((e) => e === document.activeElement)), signupOf(SEED.member));
  await axe(admin, 'Raid-Roster', '.lootAndOrderRaidRoster');
  await shot(admin, 'roster-geschlossen');

  // Entscheidet sich das Mitglied im Kalender neu (Frist verlängert), gilt wieder seine Entscheidung
  deadline(3600);
  await member.waitForTimeout(1000);
  await openSignup(member, 'yes');
  const again = member.waitForResponse((r) => isSignup(new URL(r.url())));
  await member.click('#stubSubmit');
  await again;
  await member.waitForTimeout(1000);
  check('Frist verlängert: eigene Entscheidung gilt wieder', signupOf(SEED.member).endsWith('yes 0') && !(await text(slot(member, SEED.member))).includes('durch Raidleitung'), signupOf(SEED.member));

  // --- K17: verborgene Termine antworten wie fehlende --------------------------------------------------------------------
  for (const [name, call] of [
    ['Anmeldung', (id) => rpc(member, id, 'signup', change)],
    ['Kennzeichen', (id) => rpc(member, id, 'marks', { mark: 'main', userID: SEED.admin })],
    ['Dialog der Raidleitung', (id) => request(member, editUrl(id, SEED.admin))],
  ]) {
    const [hidden, missing] = [await call(SEED.hiddenDate), await call(999999)];
    const same = (r) => r.body.replace(/hidden|\d+/g, '');
    check(`Verborgen wie nicht vorhanden: ${name}`, hidden.status === missing.status && hidden.status >= 400 && same(hidden) === same(missing), `${hidden.status}/${missing.status} ${hidden.body.slice(0, 80)}`);
  }
  check('Verborgener Termin für Berechtigte erreichbar', (await rpc(admin, SEED.hiddenDate, 'marks', { mark: 'leader', userID: 0 })).status === 200);

  // --- F7: 90 Tage nach dem Ende --------------------------------------------------------------------------------------------
  sql(`UPDATE wcf1_stubcal_event_date SET startTime = UNIX_TIMESTAMP() - 91 * 86400, endTime = UNIX_TIMESTAMP() - 90 * 86400 - 60, participationEndTime = 0 WHERE eventDateID = ${DATE}`);
  await admin.goto(eventUrl(DATE));
  const old = admin.locator('.lootAndOrderRaidRoster');
  check('Nach 90 Tagen: Hinweis statt Roster', await old.count() === 1 && (await text(old)).includes('90 Tage nach dem Raid gelöscht') && await admin.locator('[data-lootandorder-raid-part], .lootAndOrderRaidRoster__slot, [data-lootandorder-raid-edit]').count() === 0, await text(old));
  await axe(admin, 'Hinweis nach 90 Tagen', '.lootAndOrderRaidRoster');
  await shot(admin, 'roster-abgelaufen');
  for (const [name, call] of [
    ['Anmeldung', (id) => rpc(admin, id, 'signup', change)],
    ['Kennzeichen', (id) => rpc(admin, id, 'marks', { mark: 'leader', userID: 0 })],
    ['Dialog der Raidleitung', (id) => request(admin, editUrl(id, 0))],
  ]) {
    const [expired, missing] = [await call(DATE), await call(999999)];
    check(`Nach 90 Tagen kein neuer Eintrag: ${name}`, expired.status === missing.status && expired.status >= 400, `${expired.status}/${missing.status}`);
  }

  check('keine JS-Fehler', errors.length === 0, errors.join(' | '));
  await browser.close();
  console.log(`leadership-local: ${ok} ok, ${failed.length} failed${failed.length ? `: ${failed.join('; ')}` : ''}`);
  process.exit(failed.length ? 1 : 0);
})().catch((e) => { console.error('FAILED:', e.stack); process.exit(1); });
