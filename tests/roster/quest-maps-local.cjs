'use strict';
// Questkarten (Roster 0.36.0) im Browser auf einer LOKALEN Testinstanz mit den Testdaten aus seed-guild-hall.php, seed-items.php,
// seed-quests.php und den erfundenen Karten aus seed-quest-maps.php: Hochladen im ACP, Gast ohne Karten, Einblendung, Dialog, große Karte
// mit Reitern, Lage jeder Markierung, 390 bis 1920 px im Stil „Loot & Order“ und im Core-Stil, axe, Kontrast, Einstellung aus, Löschen.
//   sudo -E node tests/roster/quest-maps-local.cjs <wsc-dir>
// Schreibt auf der Instanz, auch direkt in die Datenbank (mysql, als root). E2E_SHOTS=<Ordner> legt Bildschirmfotos ab, E2E_MAPS=<ZIP-Datei>
// nimmt für sie andere Karten.
const { execFileSync } = require('child_process');
const fs = require('fs');
const os = require('os');
const path = require('path');
const { chromium } = require('playwright');
const { acpLogin } = require('../../scripts/testenv/acp-login.cjs');
const { accessibility } = require('./accessibility.cjs');

const BASE = 'http://localhost';
const WSC = process.argv[2];
if (!WSC) throw new Error('usage: quest-maps-local.cjs <wsc-dir>');
const PASSWORD = 'e2e-Kennwort-1';
const SHOTS = process.env.E2E_SHOTS;
const sql = (query) => execFileSync('mysql', ['wsc', '-N', '-B', '--default-character-set=utf8mb4', '-e', query], { encoding: 'utf8' }).trim();
const seed = (file, ...args) => execFileSync('runuser', ['-u', 'www-data', '--', 'php', path.join(__dirname, `../../scripts/testenv/${file}`), WSC, ...args], { encoding: 'utf8' });
let passed = 0;
let failed = 0;
function check(name, ok, detail = '') {
  ok ? passed++ : failed++;
  console.log(`${ok ? 'ok  ' : 'FAIL'} ${name}${ok ? '' : ` ${JSON.stringify(detail)}`}`);
}
const { axe: runAxe, contrast } = accessibility(check);
// axe kennt die oberste Ebene des Browsers nicht: Ein Knopf der Seite hinter dem modalen Dialog gilt ihm als Hindernis davor. Er ist dort weder
// sichtbar noch bedienbar, deshalb blendet das hier alles außer den Dialogen aus.
async function axe(page, label, selector) {
  const style = selector.startsWith('dialog') ? await page.addStyleTag({ content: '* { transition: none !important; } body { visibility: hidden !important; } dialog[open] { visibility: visible !important; }' }) : null;
  await runAxe(page, label, selector);
  if (style) await style.evaluate((e) => e.remove());
}
// Beschriftungen und Markierungen liegen auf dem Bild und brauchen deshalb einen eigenen, deckenden Hintergrund
const labels = (maps) => Math.min(...maps.flatMap((map) => [...map.querySelectorAll('.lootAndOrderQuestMap__zone, .lootAndOrderQuestMap__enlarge, .lootAndOrderQuestMap__copyright, .lootAndOrderQuestMap__marker')]).map((e) => {
  const style = getComputedStyle(e);
  if (!/^rgb\(/.test(style.backgroundColor)) return 0;
  const [a, b] = [style.color, style.backgroundColor].map((c) => c.match(/\d+/g).map((v) => v / 255).map((v) => (v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4)).reduce((sum, v, i) => sum + v * [0.2126, 0.7152, 0.0722][i], 0));
  return (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
}));
const same = (a, b) => JSON.stringify(a) === JSON.stringify(b);
const flatten = (text) => text.replace(/\s+/g, ' ').trim();
const flat = async (locator) => flatten(await locator.innerText());
const QUEST = '.lootAndOrderQuest';
const POPOVER = '.lootAndOrderArmoryTooltip__popover:not([hidden])';
const DIALOG = 'dialog[open]';
const MAP = '.lootAndOrderQuestMap';
const LARGE = `${DIALOG} .lootAndOrderQuestMaps`;
// Quest => Ausschnitte [Art, Zone, Markierungen]
const EXPECTED = {
  'Eitriggs Weisheit': [['normal', 'Ödland', '!'], ['normal', 'Orgrimmar', '?']],
  'Der Champion der Horde': [['normal', 'Orgrimmar', '!'], ['zone', 'Desolace', '']],
  Trittsteine: [['normal', 'Westfall (Horde)', '!'], ['normal', 'Brachland (Allianz)', '!'], ['normal', 'Steinkrallengebirge', '?']],
  'In die Tiefen': [['normal', 'Tanaris', '!']],
  "Lakota'mani": [['normal', 'Brachland', '?']],
  'Ein Fluss, zwei Ufer': [['near', 'Flusslande', '!?']],
};
/** Liegt jede Markierung (höchstens 1 px daneben, seitlich versetzte eine halbe Breite) an ihrem Punkt und im Ausschnitt? */
const geometry = (maps) => maps.map((map) => {
  const box = map.getBoundingClientRect();
  const image = map.querySelector('img').getBoundingClientRect();
  return {
    covered: image.left <= box.left + 1.5 && image.top <= box.top + 1.5 && image.right >= box.right - 1.5 && image.bottom >= box.bottom - 1.5,
    ratio: Math.abs(image.width / image.height - 1.5) < 0.01,
    loaded: map.querySelector('img').naturalWidth > 0,
    markers: [...map.querySelectorAll('.lootAndOrderQuestMap__marker')].every((marker) => {
      const m = marker.getBoundingClientRect();
      const side = marker.className.includes('--left') ? -0.58 : marker.className.includes('--right') ? 0.58 : 0;
      const x = image.left + image.width * parseFloat(marker.style.left) / 100 + side * m.width;
      const y = image.top + image.height * parseFloat(marker.style.top) / 100;
      return Math.abs(m.left + m.width / 2 - x) < 1 && Math.abs(m.top + m.height / 2 - y) < 1 && m.left + m.width / 2 >= box.left && m.right - m.width / 2 <= box.right && m.top + m.height / 2 >= box.top && m.bottom - m.height / 2 <= box.bottom;
    }),
  };
});
const good = (list) => list.length > 0 && list.every((g) => g.covered && g.ratio && g.loaded && g.markers);
const loaded = (page, scope) => page.waitForFunction((s) => [...document.querySelectorAll(`${s} .lootAndOrderQuestMap img`)].filter((i) => i.checkVisibility()).every((i) => i.complete), scope);

(async () => {
  JSON.parse(seed('seed-guild-hall.php', PASSWORD));
  seed('seed-items.php');
  const { url } = JSON.parse(seed('seed-quests.php'));
  const files = fs.mkdtempSync(path.join(os.tmpdir(), 'quest-maps-'));
  fs.chmodSync(files, 0o777);
  seed('seed-quest-maps.php', files);
  const styles = { 'Loot & Order': sql('SELECT styleID FROM wcf1_style WHERE isDefault = 1'), Core: sql('SELECT MIN(styleID) FROM wcf1_style WHERE isDefault = 0') };
  const setStyle = (id) => {
    sql(`UPDATE wcf1_style SET isDefault = (styleID = ${Number(id)})`);
    execFileSync('bash', ['-c', `rm -f ${WSC}/cache/cache.wcf_StyleCacheBuilder*`]);
    execFileSync('curl', ['-fsS', '-m', '60', '-o', '/dev/null', url]);
  };
  const browser = await chromium.launch({ args: ['--no-proxy-server', '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE localhost'] });
  const errors = [];
  const shot = async (page, name, options = {}) => { if (SHOTS) await page.screenshot({ path: `${SHOTS}/${name}.png`, ...options }); };
  const watch = (page) => { page.on('pageerror', (e) => errors.push(e.message)); return page; };
  const newContext = async (width, options = {}) => {
    const context = await browser.newContext({ locale: 'de-DE', viewport: { width, height: 900 }, reducedMotion: 'reduce', deviceScaleFactor: SHOTS ? 2 : 1, ...options });
    context.setDefaultTimeout(10000);
    return context;
  };
  const admin = await newContext(1440);
  const acp = watch(await admin.newPage());
  await acpLogin(acp, BASE);

  // 1) ACP: Hochladen
  const FORM = `${BASE}/acp/index.php?loot-and-order-quest-map/`;
  const submit = async (names, deleteAll = false) => {
    await acp.goto(FORM);
    await acp.waitForSelector('#content form .xsrfTokenInputHandled', { state: 'attached' });
    await acp.setInputFiles('#maps', names.map((n) => (path.isAbsolute(n) ? n : path.join(files, n))));
    if (deleteAll) await acp.check('input[name=deleteAll]');
    await Promise.all([acp.waitForNavigation(), acp.locator('#content input[type=submit]').click()]);
  };
  await acp.goto(FORM);
  check('ACP: 54 Zonen ohne Karte', await acp.locator('#content table tbody tr').count() === 54 && await acp.locator('#content td', { hasText: 'keine Karte' }).count() === 54 && /0 von 54 Zonen/.test(await flat(acp.locator('#content'))));
  check('ACP: Menüpunkt aktiv', await acp.locator('.active > .acpPageSubMenuLink', { hasText: 'Questkarten' }).count() === 1);
  await submit([]);
  check('ACP: ohne Datei ein Fehler am Feld', await acp.locator('dl.formError .innerError').count() === 1);
  await submit(['karten.zip']);
  check('ACP: ZIP-Datei übernommen', /54 Karten gespeichert\./.test(await flat(acp.locator('woltlab-core-notice[type=success]'))) && await acp.locator('#content td', { hasText: '1.002 × 668' }).count() === 54, await flat(acp.locator('#content')));
  await submit(['gemischt.zip', 'kaputt.zip', 'viele.zip', '1455.webp', '1456 <b>x<b>.webp']);
  const rejected = await acp.locator('woltlab-core-notice[type=warning] li').allInnerTexts();
  check('ACP: Gründe je Datei, Name kodiert', /3 Karten gespeichert\./.test(await flat(acp.locator('woltlab-core-notice[type=success]'))) && rejected.length === 14
    && rejected.includes('1456 <b>x<b>.webp: kein lesbares Bild (WebP, PNG, JPEG)') && rejected.includes('kaputt.zip: lässt sich nicht lesen') && rejected.includes('viele.zip: enthält zu viele Dateien') && rejected.includes('1419.webp: nicht im Verhältnis 3:2'), rejected);
  await acp.waitForTimeout(200);
  await shot(acp, 'karten-acp-1440');
  // ohne die Kopfzeile: Deren Farbe gibt das ACP des Cores vor (4,44)
  await axe(acp, 'ACP-Formular', '#content form');
  await axe(acp, 'ACP-Tabelle', '#content .tabularBox');
  await acp.setViewportSize({ width: 390, height: 900 });
  check('ACP 390 px: kein seitliches Scrollen', await acp.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
  await acp.setViewportSize({ width: 1440, height: 900 });
  await submit([process.env.E2E_MAPS || 'karten.zip'], true);
  check('ACP: vorher löschen', /Alle bisherigen Karten gelöscht\. 54 Karten gespeichert\./.test(await flat(acp.locator('woltlab-core-notice[type=success]'))));
  await acp.goto(`${BASE}/acp/index.php?loot-and-order-character-overview/`);
  check('ACP-Übersicht nennt die Karten', /Questkarten 54 von 54 Zonen/.test(await flat(acp.locator('#content section.section', { has: acp.getByRole('heading', { name: 'Quests in Beiträgen' }) }))));

  // 2) Gast: Text und Link, keine Karte, kein Bild
  let context = await newContext(1440);
  let page = watch(await context.newPage());
  const requests = [];
  page.on('request', (r) => { if (r.url().includes('quest-map')) requests.push(r.url()); });
  await page.goto(url, { waitUntil: 'networkidle' });
  await page.locator(QUEST, { hasText: 'Eitriggs Weisheit' }).click();
  await page.waitForSelector(DIALOG);
  check('Gast: keine Karte, auch nicht im Quelltext', await page.locator(`${DIALOG} ${MAP}`).count() === 0 && requests.length === 0 && !(await page.content()).includes('data-quest-map'));
  const links = await page.locator(`${DIALOG} dl a`).evaluateAll((l) => l.map((a) => [a.textContent, a.getAttribute('href')]));
  check('Gast: Koordinaten führen zur Karte von ForeverDB.net', same(links.map(([text, href]) => [flatten(text), href]), [
    ['Ödland 5,8 / 47,6', 'https://foreverdb.net/maps/1418?pin=5.8%2C47.6%2CKriegsherr%20Goretooth'], ['Orgrimmar 32,0 / 37,8', 'https://foreverdb.net/maps/1454?pin=32.0%2C37.8%2CThrall'],
  ]), links);
  await contrast(page, 'Gast: Dialog', DIALOG);
  await shot(page, 'karten-gast-1440');
  const imageStatus = async (p, map) => (await p.request.get(`${BASE}/index.php?loot-and-order-quest-map/&map=${map}`)).status();
  check('Gast: Bild gesperrt', await imageStatus(page, 1454) === 403);
  await context.close();

  // 3) Mitglied: Anmeldung einmal, jede Breite in beiden Stilen
  context = await newContext(1440);
  page = watch(await context.newPage());
  await page.goto(`${BASE}/index.php?login/`);
  await page.fill('input[name=username]', 'HallMember');
  await page.fill('input[name=password]', PASSWORD);
  await Promise.all([page.waitForNavigation(), page.locator('input[name=password]').press('Enter')]);
  const storageState = await context.storageState();
  check('Mitglied: Bild abrufbar, unbekannte Karte nicht', await imageStatus(page, 1454) === 200 && await imageStatus(page, 9999) === 404);
  await context.close();

  for (const [style, styleID] of Object.entries(styles)) {
    setStyle(styleID);
    await Promise.all([390, 768, 1024, 1440, 1920].map(async (width) => {
      const label = `${style} ${width} px`;
      const touch = width <= 768;
      const own = await newContext(width, { storageState, hasTouch: touch });
      const view = watch(await own.newPage());
      const images = [];
      view.on('request', (r) => { if (r.url().includes('loot-and-order-quest-map')) images.push(r.url()); });
      await view.goto(url, { waitUntil: 'networkidle' });
      check(`${label}: Bilder erst beim Öffnen`, images.length === 0, images);
      const target = touch ? DIALOG : POPOVER;
      const suffix = `${style === 'Core' ? 'core' : 'lo'}-${width}`;
      for (const [i, [name, expected]] of Object.entries(EXPECTED).entries()) {
        const quest = view.locator(QUEST, { hasText: name });
        await quest.evaluate((e) => scrollTo(0, e.getBoundingClientRect().top + scrollY - 200));
        await view.waitForTimeout(100);
        await quest[touch ? 'tap' : 'hover']();
        await view.waitForFunction(([s, n]) => document.querySelector(`${s} .lootAndOrderArmoryTooltip__name`)?.textContent === n, [target, name]);
        await loaded(view, target);
        const crops = await view.locator(`${target} ${MAP}`).evaluateAll((l) => l.map((m) => [m.className.match(/--(\w+)/)[1], m.querySelector('.lootAndOrderQuestMap__zone').textContent, [...m.querySelectorAll('.lootAndOrderQuestMap__marker')].map((x) => x.textContent).join('')]));
        check(`${label}, ${name}: Ausschnitte`, same(crops, expected), crops);
        const boxes = await view.locator(`${target} ${MAP}`).evaluateAll(geometry);
        check(`${label}, ${name}: Karte füllt den Ausschnitt, Markierungen am Punkt`, good(boxes), boxes);
        const box = await view.locator(target).boundingBox();
        check(`${label}, ${name}: passt ins Fenster`, box.x >= 0 && box.x + box.width <= width && box.y >= 0 && box.y + box.height <= 900, box);
        check(`${label}, ${name}: läuft nicht über`, await view.locator(`${target} .lootAndOrderArmoryTooltip`).evaluate((e) => [e, ...e.querySelectorAll('dl, dl > div, dt, dd > strong, p')].every((n) => n.scrollWidth <= n.clientWidth + 1 || getComputedStyle(n).display === 'inline')));
        check(`${label}, ${name}: Urheber genannt`, (await flat(view.locator(`${target} .lootAndOrderQuestTooltip__source`))).endsWith('Karten © Blizzard Entertainment'));
        check(`${label}, ${name}: Symbol zum Vergrößern nur im Dialog`, await view.locator(`${target} .lootAndOrderQuestMap__enlarge:visible`).count() === (touch ? expected.length : 0));
        const ratio = await view.locator(`${target} ${MAP}`).evaluateAll(labels);
        check(`${label}, ${name}: Beschriftung auf der Karte lesbar`, ratio >= 4.5, ratio);
        if (i < 3) await axe(view, `${label}, ${name}`, target);
        await contrast(view, `${label}, ${name}`, `${target} .lootAndOrderQuestTooltip__places`);
        await view.waitForTimeout(200);
        await shot(view, `karten-${i}-${suffix}`);

        // große Karte
        if (!touch) {
          await quest.click();
          await view.waitForSelector(`${DIALOG} ${MAP}`);
        }
        await view.locator(`${DIALOG} ${MAP}`).last()[touch ? 'tap' : 'click']();
        await view.waitForSelector(LARGE);
        await loaded(view, LARGE);
        const panel = view.locator(`${LARGE}__panel:visible`);
        const tabs = await view.locator(`${LARGE} [role=tab]`).allInnerTexts();
        const count = expected[0][0] === 'near' ? 1 : expected.length;
        check(`${label}, ${name}: je Zone ein Reiter, der angeklickte offen`, tabs.length === (count > 1 ? count : 0) && await panel.count() === 1
          && (count === 1 || await view.locator(`${LARGE} [role=tab]`).last().getAttribute('aria-selected') === 'true'), tabs);
        const large = await panel.locator(MAP).evaluateAll(geometry);
        check(`${label}, ${name}: große Karte, Markierungen am Punkt`, good(large), large);
        const dialogBox = await view.locator(DIALOG).last().boundingBox();
        check(`${label}, ${name}: große Karte passt ins Fenster`, dialogBox.x >= 0 && dialogBox.x + dialogBox.width <= width && await view.locator(LARGE).evaluate((e) => e.scrollWidth <= e.clientWidth), dialogBox);
        const hidden = await view.locator(LARGE).evaluate((e) => { let max = 0; for (let n = e; n; n = n.parentElement) if (/auto|scroll/.test(getComputedStyle(n).overflowY)) max = Math.max(max, n.scrollHeight - n.clientHeight); return max; });
        check(`${label}, ${name}: große Karte ohne Scrollen im Dialog`, hidden <= 1, hidden);
        const largeRatio = await panel.locator(MAP).evaluateAll(labels);
        check(`${label}, ${name}: Beschriftung auf der großen Karte lesbar`, largeRatio >= 4.5, largeRatio);
        if (i < 3) await axe(view, `${label}, ${name}: große Karte`, LARGE);
        await contrast(view, `${label}, ${name}: große Karte`, `${LARGE}__panel:not([hidden]) .lootAndOrderQuestMaps__places`);
        await view.waitForTimeout(200);
        await shot(view, `karten-gross-${i}-${suffix}`);
        await view.keyboard.press('Escape');
        await view.waitForSelector(LARGE, { state: 'detached' });
        check(`${label}, ${name}: Escape schließt nur die große Karte`, await view.locator(DIALOG).count() === 1);
        await view.keyboard.press('Escape');
        await view.waitForSelector(DIALOG, { state: 'detached' });
        await view.mouse.move(5, 5);
      }
      await own.close();
    }));
  }
  setStyle(styles['Loot & Order']);

  // 4) Tastatur
  context = await newContext(1440, { storageState });
  page = watch(await context.newPage());
  await page.goto(url, { waitUntil: 'networkidle' });
  await page.locator(QUEST, { hasText: 'Trittsteine' }).focus();
  await page.keyboard.press('Enter');
  await page.waitForSelector(`${DIALOG} ${MAP}`);
  check('Ausschnitt mit Beschriftung', same(await page.locator(`${DIALOG} ${MAP}`).evaluateAll((l) => l.map((e) => e.getAttribute('aria-label'))), ['Karte vergrößern: Beginn, Westfall (Horde)', 'Karte vergrößern: Beginn, Brachland (Allianz)', 'Karte vergrößern: Abgabe, Steinkrallengebirge']));
  await page.locator(`${DIALOG} ${MAP}`).nth(1).focus();
  await page.keyboard.press('Enter');
  await page.waitForSelector(LARGE);
  const selected = () => page.locator(`${LARGE} [role=tab][aria-selected=true]`).allInnerTexts();
  check('Tastatur: große Karte mit dem richtigen Reiter', same(await selected(), ['Beginn · Brachland (Allianz)']), await selected());
  await page.locator(`${LARGE} [role=tab][aria-selected=true]`).focus();
  const walk = [];
  for (const key of ['ArrowRight', 'ArrowRight', 'ArrowLeft', 'Home', 'End']) {
    await page.keyboard.press(key);
    walk.push((await selected()).join());
    check(`Tastatur ${key}: Fokus auf dem Reiter, genau eine Karte sichtbar`, await page.evaluate(() => document.activeElement.getAttribute('aria-selected') === 'true') && await page.locator(`${LARGE}__panel:visible`).count() === 1);
  }
  check('Pfeiltasten, Pos1 und Ende', same(walk, ['Abgabe · Steinkrallengebirge', 'Beginn · Westfall (Horde)', 'Abgabe · Steinkrallengebirge', 'Beginn · Westfall (Horde)', 'Abgabe · Steinkrallengebirge']), walk);
  check('große Karte: Ort und Link', await flat(page.locator(`${LARGE}__panel:visible .lootAndOrderQuestMaps__places`)) === 'Abgabe Taschenmüll Steinkrallengebirge 40,8 / 52,6 Auf ForeverDB.net öffnen', await flat(page.locator(`${LARGE}__panel:visible .lootAndOrderQuestMaps__places`)));
  await page.keyboard.press('Escape');
  await page.waitForSelector(LARGE, { state: 'detached' });
  check('Fokus zurück auf dem Ausschnitt', await page.locator(`${DIALOG} ${MAP}`).nth(1).evaluate((e) => e === document.activeElement));

  // 5) Quest-Gefährten: Beginn und Abgabe am selben Ort
  await page.goto(`${BASE}/index.php?loot-and-order-guild-hall-quests/`, { waitUntil: 'networkidle' });
  const last = page.locator(QUEST).last();
  await last.evaluate((e) => e.scrollIntoView({ block: 'center' }));
  await page.waitForTimeout(200);
  await last.hover();
  await page.waitForSelector(`${POPOVER} ${MAP}`);
  await loaded(page, POPOVER);
  const pair = await page.locator(`${POPOVER} .lootAndOrderQuestMap__marker`).evaluateAll((l) => l.map((e) => { const r = e.getBoundingClientRect(); return [e.textContent, r.left, r.right]; }));
  check('selber Ort: beide Markierungen nebeneinander, ohne Überdeckung', pair.length === 2 && pair[0][0] === '!' && pair[1][0] === '?' && pair[0][2] <= pair[1][1] && good(await page.locator(`${POPOVER} ${MAP}`).evaluateAll(geometry)), pair);
  await page.waitForTimeout(200);
  await shot(page, 'karten-gefaehrten-1440');

  await last.click();
  await page.waitForSelector(`${DIALOG} ${MAP}`);
  await page.locator(`${DIALOG} ${MAP}`).click();
  await page.waitForSelector(LARGE);
  await loaded(page, LARGE);
  check('selber Ort: eine große Karte ohne Reiter', await page.locator(DIALOG).count() === 2 && await page.locator(`${LARGE} [role=tab]`).count() === 0 && good(await page.locator(`${LARGE} ${MAP}`).evaluateAll(geometry)));
  await page.keyboard.press('Escape');
  await page.waitForSelector(LARGE, { state: 'detached' });

  // 6) Einstellung aus, dann löschen
  const option = (value) => {
    execFileSync('runuser', ['-u', 'www-data', '--', 'php', '-r', 'chdir($argv[1]); require $argv[1] . "/global.php"; wcf\\data\\option\\OptionEditor::import(["lootandorder_quest_maps" => $argv[2]]);', WSC, value]);
  };
  option('0');
  await page.goto(url, { waitUntil: 'networkidle' });
  check('Einstellung aus: keine Karte, kein Bild', !(await page.content()).includes('data-quest-map') && await imageStatus(page, 1454) === 404 && await page.locator(QUEST).count() === 11);
  await acp.goto(FORM);
  check('Einstellung aus: Hinweis im ACP', await acp.locator('woltlab-core-notice[type=info]').count() === 1);
  option('1');
  await submit([], true);
  check('ACP: alle gelöscht', /^Alle bisherigen Karten gelöscht\.$/.test(await flat(acp.locator('woltlab-core-notice[type=success]'))) && sql('SELECT COUNT(*) FROM wcf1_lootandorder_quest_map') === '0', await flat(acp.locator('woltlab-core-notice[type=success]')));
  await page.goto(url, { waitUntil: 'networkidle' });
  check('ohne Karten: Tooltip wie bisher', !(await page.content()).includes('data-quest-map') && await page.locator(QUEST).count() === 11);
  check('Formular nur mit Recht', (await page.request.get(FORM)).status() === 403 || /login/.test((await page.request.get(FORM)).url()));

  check('keine JavaScript-Fehler', errors.length === 0, errors);
  await browser.close();
  fs.rmSync(files, { recursive: true });
  console.log(`quest-maps-local: ${passed} ok, ${failed} failed`);
  process.exit(failed ? 1 : 0);
})().catch((error) => {
  console.error(error);
  process.exit(1);
});
