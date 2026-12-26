'use strict';
// Oberflächenprüfung der Battle.net-Verknüpfung auf der lokalen Testinstanz (Roster 0.22.0): Kennwortabfrage vor der
// Weiterleitung zu Blizzard, Benachrichtigung, Rückfrage beim Trennen.
//   node tests/roster/battlenet-link-local.cjs <wsc-dir> [screenshotDir]      (als root; Helfer läuft als www-data)
// Der Browser erreicht nur localhost (ohne Proxy, jeder andere Name unauflösbar): Es geht keine Anfrage an Blizzard,
// geprüft wird nur, dass die Weiterleitung dorthin kommt oder ausbleibt. page.route() genügt dafür nicht, es greift bei
// Weiterleitungen des Servers nicht.
const { execFileSync } = require('child_process');
const path = require('path');
const { chromium } = require('playwright');

const BASE = 'http://localhost';
const WSC = process.argv[2];
const SHOTS = process.argv[3];
if (!WSC) throw new Error('usage: battlenet-link-local.cjs <wsc-dir> [screenshotDir]');
const PASSWORD = 'e2e-Kennwort-1';
const helper = (...args) => JSON.parse(execFileSync('runuser', ['-u', 'www-data', '--', 'php',
  path.join(__dirname, 'battlenet-link-test.php'), WSC, 'e2e', ...args.map(String)], { encoding: 'utf8' }));

let ok = 0;
const failed = [];
const check = (name, pass, detail = '') => {
  if (pass) ok++; else failed.push(name);
  console.log(`${pass ? 'ok  ' : 'FAIL'} ${name}${detail === '' ? '' : ` (${detail})`}`);
};
const LIST = `${BASE}/index.php?loot-and-order-character-list/`;

(async () => {
  const stamp = Date.now();
  const member = `linkmember${stamp}`;
  const userID = helper('user', member, PASSWORD);
  const browser = await chromium.launch({ args: ['--no-proxy-server', '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE localhost'] });
  const context = await browser.newContext({ viewport: { width: 1280, height: 900 }, locale: 'de-DE' });
  const oauth = [];
  const page = await context.newPage();
  const errors = [];
  page.on('pageerror', (e) => errors.push(e.message));
  page.on('request', (r) => { if (new URL(r.url()).hostname.endsWith('battle.net')) oauth.push(r.url()); });
  const reached = [];
  page.on('response', (r) => { if (!r.url().startsWith(BASE) && r.url().startsWith('http')) reached.push(r.url()); });
  const shot = async (name) => { if (SHOTS) await page.screenshot({ path: path.join(SHOTS, `${name}.png`), fullPage: false }); };

  await page.goto(`${BASE}/index.php?login/`);
  await page.fill('main input[name=username], #main input[name=username], input[name=username]', member);
  await page.fill('input[name=password]', PASSWORD);
  await Promise.all([page.waitForNavigation(), page.locator('input[name=password]').press('Enter')]);

  // Kennwort vor der Verknüpfung
  const connect = () => page.locator('.lootAndOrderBattleNet__actions a.buttonPrimary');
  // Battle.net-Logo auf dem Knopf (Roster 0.26.1): Symbol des Core, wirklich gezeichnet und in der Zeile mit dem Text.
  // „Gezeichnet“: Der Knopf sieht anders aus, wenn das Symbol unsichtbar geschaltet ist (unabhängig vom Aufbau im Core).
  const logo = async () => {
    const icon = connect().locator('fa-brand');
    let drawn = false;
    if (await icon.count()) {
      await connect().scrollIntoViewIfNeeded();
      const shown = await connect().screenshot({ animations: 'disabled' });
      const again = await connect().screenshot({ animations: 'disabled' });
      await icon.evaluate((e) => { e.style.visibility = 'hidden'; });
      const hidden = await connect().screenshot({ animations: 'disabled' });
      await icon.evaluate((e) => { e.style.visibility = ''; });
      drawn = shown.equals(again) && !shown.equals(hidden);
    }
    return { drawn, ...await connect().evaluate((a) => {
      const span = a.querySelector('span');
      const [i, t, b] = [a.querySelector('fa-brand'), span, a].map((e) => e && e.getBoundingClientRect());
      return { text: a.innerText.trim(), centered: !!i && Math.abs(i.top + i.height / 2 - (t.top + t.height / 2)) < 2,
        before: !!i && i.right <= t.left, inside: !!i && i.left >= b.left && t.right <= b.right, height: Math.round(b.height) };
    }) };
  };
  const logoOk = (l, text) => l.text === text && l.drawn && l.centered && l.before && l.inside;
  await page.goto(LIST);
  await page.waitForTimeout(300);
  let state = await logo();
  check('Knopf „Mit Battle.net verknüpfen“ mit Logo', logoOk(state, 'Mit Battle.net verknüpfen'), JSON.stringify(state));
  await shot('verknuepfen');
  await connect().click();
  await page.waitForSelector('input[name=password]');
  check('Verknüpfen: Kennwortabfrage statt Weiterleitung', page.url().includes('reauthentication') && !oauth.length, page.url());
  await shot('kennwort');
  await page.fill('input[name=password]', 'falsch');
  await Promise.all([page.waitForNavigation(), page.locator('input[name=password]').press('Enter')]);
  check('falsches Kennwort: Fehlermeldung, keine Weiterleitung', await page.locator('.innerError').count() > 0 && !oauth.length);
  await page.goto(LIST);
  await connect().click();
  await page.waitForSelector('input[name=password]');
  check('nach falschem Kennwort weiter gesperrt', !oauth.length);
  await page.fill('input[name=password]', PASSWORD);
  await page.locator('input[name=password]').press('Enter');
  await page.waitForURL('chrome-error://**', { timeout: 15000 }).catch(() => {}); // Blizzard ist hier nicht erreichbar
  const target = oauth[0] ? new URL(oauth[0]) : null;
  check('richtiges Kennwort: weiter zu Blizzard', target !== null && target.host === 'oauth.battle.net' && target.pathname === '/authorize'
    && (target.searchParams.get('state') || '') !== '', target ? target.host + target.pathname : 'keine Weiterleitung');
  check('ohne Rückkehr von Blizzard nichts verknüpft', helper('accounts', userID).length === 0);

  // Rückfrage beim Trennen
  helper('link', userID);
  helper('notify', userID);
  await page.goto(LIST);
  await page.waitForTimeout(300);
  state = await logo();
  check('Knopf „Charaktere neu einlesen“ mit Logo', logoOk(state, 'Charaktere neu einlesen'), JSON.stringify(state));
  await page.setViewportSize({ width: 320, height: 700 });
  state = await logo();
  check('Logo auch bei 320 px im Knopf', logoOk(state, 'Charaktere neu einlesen'), JSON.stringify(state));
  await shot('neu-einlesen-320');
  await page.setViewportSize({ width: 1280, height: 900 });
  await shot('neu-einlesen');
  const disconnect = page.locator('#lootAndOrderBattleNetDisconnect button');
  await disconnect.click();
  const dialog = page.locator('dialog[open]');
  await dialog.waitFor();
  await page.waitForTimeout(400);
  check('Trennen: Rückfrage mit Erklärung', (await dialog.innerText()).length > 60, (await dialog.innerText()).replace(/\s+/g, ' '));
  await shot('trennen');
  await dialog.locator('.dialog__control__button--cancel, button[value=cancel]').first().click();
  await page.waitForTimeout(500);
  check('Abbrechen: Verknüpfung bleibt', helper('accounts', userID).length === 1 && page.url().includes('character-list'));

  // Benachrichtigung
  await page.goto(`${BASE}/index.php?notification-list/`);
  const text = (await page.locator('#main, main').first().innerText()).replace(/\s+/g, ' ');
  check('Benachrichtigung in der Liste', /Battle\.net-Konto/.test(text), text.match(/[^.]*Battle\.net-Konto[^.]*\./)?.[0] || '');
  await shot('benachrichtigung');
  await page.goto(`${BASE}/index.php?notification-settings/`);
  check('Benachrichtigung in den Einstellungen benannt', /Loot & Order|Battle\.net/.test(await page.locator('#main, main').first().innerText())
    && !/wcf\.user\.notification\./.test(await page.locator('#main, main').first().innerText()));
  await shot('einstellungen');

  await page.goto(LIST);
  await disconnect.click();
  await dialog.waitFor();
  await Promise.all([page.waitForNavigation(), dialog.locator('.dialog__control__button--primary, button[value=ok]').first().click()]);
  check('Bestätigen: Verknüpfung getrennt', helper('accounts', userID).length === 0 && await page.locator('#lootAndOrderBattleNetDisconnect').count() === 0);
  check('kein fremder Server erreicht', !reached.length, reached.join(' | '));
  check('keine Skriptfehler', !errors.length, errors.join(' | '));

  await browser.close();
  console.log(`battlenet-link-local: ${ok} ok, ${failed.length} failed`);
  process.exit(failed.length ? 1 : 0);
})().catch((e) => { console.error(e); process.exit(1); });
