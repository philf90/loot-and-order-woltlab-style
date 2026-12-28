'use strict';
// Gildenhalle (Reiter ab Roster 0.29.0), Boxen „Quest-Gefährten“ und „Dungeon-Siege“ und die Schalter je Charakter im Browser auf einer
// LOKALEN Testinstanz mit den erfundenen Testdaten aus scripts/testenv/seed-guild-hall.php: Rechte als Gast, Benutzer,
// Gildenmitglied und Administrator, 390 bis 1440 px im Stil „Loot & Order“ und im Core-Stil, Tastatur, axe.
//   sudo -E node tests/roster/guild-hall-local.cjs <wsc-dir>
// Schreibt auf der Instanz direkt in die Datenbank (mysql, als root). Der Browser erreicht nur localhost. E2E_SHOTS=<Ordner>
// legt Bildschirmfotos ab. axe-core wie in tests/roster/talent-photo-local.cjs.
const { execFileSync } = require('child_process');
const path = require('path');
const { chromium } = require('playwright');
const { acpLogin } = require('../../scripts/testenv/acp-login.cjs');

const BASE = 'http://localhost';
const WSC = process.argv[2];
if (!WSC) throw new Error('usage: guild-hall-local.cjs <wsc-dir>');
const AXE = [() => require.resolve('axe-core/axe.min.js'), () => require.resolve('../qa/node_modules/axe-core/axe.min.js')]
  .map((f) => { try { return f(); } catch { return null; } }).find(Boolean);
if (!AXE) throw new Error('axe-core missing (npm ci --prefix tests/qa)');
const PASSWORD = 'e2e-Kennwort-1';
const SHOTS = process.env.E2E_SHOTS;
const sql = (query) => execFileSync('mysql', ['wsc', '-N', '-B', '--default-character-set=utf8mb4', '-e', query], { encoding: 'utf8' }).trim();
let passed = 0;
let failed = 0;
function check(name, ok, detail = '') {
  ok ? passed++ : failed++;
  console.log(`${ok ? 'ok  ' : 'FAIL'} ${name}${ok ? '' : ` ${JSON.stringify(detail)}`}`);
}
async function axe(page, label, selector) {
  if (!(await page.evaluate(() => 'axe' in window))) await page.addScriptTag({ path: AXE });
  const result = await page.evaluate(async (include) => window.axe.run({ include: [include] }, {
    runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'],
  }), selector);
  // „incomplete“ zählt als geprüftes Element: Auf dem Pergament kann axe den Kontrast nicht bestimmen, siehe contrast()
  check(`axe: ${label}`, result.violations.length === 0 && result.passes.length + result.incomplete.length > 0,
    result.violations.map((v) => [v.id, v.nodes.length, v.nodes[0].target, v.nodes[0].failureSummary]));
}
// Kleinster Kontrast der Texte gegen die hellste und dunkelste Stelle des Pergaments, gemessen im Bildschirmfoto ohne Text
// und ohne Trennlinien (auf ihnen steht kein Text)
async function contrast(page, label, selector) {
  const element = page.locator(selector).first();
  const colors = await element.evaluate((root) => [...root.querySelectorAll('p, a:not(.button), small, strong, span:not(.badge), h2:not(.sectionTitle), h3, dt, dd, time')]
    .filter((el) => el.checkVisibility() && !el.closest('.boxTitle, .button, .badge') && [...el.childNodes].some((n) => n.nodeType === 3 && n.data.trim()))
    .map((el) => getComputedStyle(el).color));
  const style = await page.addStyleTag({ content: `${selector} * { border-color: transparent !important; color: transparent !important; } ${selector} :is(img, .button, .badge, .boxTitle) { visibility: hidden !important; }` });
  const png = (await element.screenshot()).toString('base64');
  await style.evaluate((el) => el.remove());
  const ratio = await page.evaluate(async ([data, list]) => {
    const image = new Image();
    image.src = `data:image/png;base64,${data}`;
    await image.decode();
    const canvas = Object.assign(document.createElement('canvas'), { width: image.width, height: image.height });
    const context = canvas.getContext('2d', { willReadFrequently: true });
    context.drawImage(image, 0, 0);
    const lum = ([r, g, b]) => [r, g, b].map((v) => v / 255).map((v) => (v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4)).reduce((sum, v, i) => sum + v * [0.2126, 0.7152, 0.0722][i], 0);
    // Mitte der Tafel ohne Rahmen; 1. und 99. Perzentil gegen einzelne Ausreißer
    const [x, y] = [Math.round(image.width * 0.12), Math.round(image.height * 0.35)];
    const pixels = context.getImageData(x, y, image.width - 2 * x, Math.round(image.height * 0.4)).data;
    const lums = [];
    for (let i = 0; i < pixels.length; i += 4) lums.push(lum(pixels.slice(i, i + 3)));
    lums.sort((a, b) => a - b);
    const backgrounds = [lums[Math.floor(lums.length * 0.01)], lums[Math.floor(lums.length * 0.99)]];
    return Math.min(...list.map((c) => lum(c.match(/[\d.]+/g).map(Number))).flatMap((t) => backgrounds.map((b) => (Math.max(t, b) + 0.05) / (Math.min(t, b) + 0.05))));
  }, [png, colors]);
  check(`Kontrast ≥ 4,5: ${label} (${ratio.toFixed(2)} bei ${colors.length} Texten)`, colors.length > 0 && ratio >= 4.5);
}
// Inhalt der Halle: Abschnitt => Gebiet => Quests mit ihren Charakteren
const inspectHall = () => {
  const text = (el) => el.innerText.replace(/\s+/g, ' ').trim();
  const width = document.documentElement.clientWidth;
  const panels = [...document.querySelectorAll('.lootAndOrderGuildHall > .lootAndOrderArmory__panel, .lootAndOrderHallCard')];
  return {
    sections: Object.fromEntries(panels.map((panel) => [text(panel.querySelector('h2, h3')), Object.fromEntries(
      [...panel.querySelectorAll('.lootAndOrderQuests')].map((area) => [text(area.querySelector('h3')), [...area.querySelectorAll('.lootAndOrderQuests__quest')]
        .map((q) => [text(q.querySelector('.lootAndOrderQuests__title')), ...[...q.querySelectorAll('.lootAndOrderQuests__characters li')].map(text)])]),
    )])),
    counts: [...document.querySelectorAll('.lootAndOrderQuests__count')].map(text),
    parchment: panels.filter((el) => getComputedStyle(el).backgroundImage.includes('parchment-light.webp')).length,
    widths: new Set(panels.map((el) => Math.round(el.getBoundingClientRect().width))).size,
    scroll: document.documentElement.scrollWidth > width,
    outside: [...document.querySelectorAll('.lootAndOrderGuildHall *, .lootAndOrderHall *, .lootAndOrderGuildHall__intro *, .lootAndOrderLevelUps *')]
      .filter((el) => el.checkVisibility() && el.getBoundingClientRect().right > width + 0.5).map((el) => el.className),
    // Ziele nach WCAG 2.2 (2.5.8): mindestens 24 px hoch
    small: [...document.querySelectorAll('.lootAndOrderQuests__characters a')].filter((a) => a.closest('li').getBoundingClientRect().height < 24).length,
  };
};
const HALL = 'loot-and-order-guild-hall/';
const QUESTPAGE = 'loot-and-order-guild-hall-quests/';
const CHRONICLE = 'loot-and-order-guild-hall-chronicle/';
const FAME = 'loot-and-order-guild-hall-fame/';
const QUESTS = '[data-box-identifier="de.pf90.lootandorder.roster.Quests"]';
const KILLS = '[data-box-identifier="de.pf90.lootandorder.roster.BossKills"]';
const LEVELS = '[data-box-identifier="de.pf90.lootandorder.roster.LevelUps"]';

(async () => {
  const seed = JSON.parse(execFileSync('runuser', ['-u', 'www-data', '--', 'php',
    path.join(__dirname, '../../scripts/testenv/seed-guild-hall.php'), WSC, PASSWORD], { encoding: 'utf8' }));
  const styles = { 'Loot & Order': sql('SELECT styleID FROM wcf1_style WHERE isDefault = 1'), Core: sql('SELECT MIN(styleID) FROM wcf1_style WHERE isDefault = 0') };
  const browser = await chromium.launch({ args: ['--no-proxy-server', '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE localhost'] });
  const errors = [];
  const states = { guest: undefined };
  const admin = await browser.newContext({ locale: 'de-DE' });
  await acpLogin(await admin.newPage(), BASE);
  states.admin = await admin.storageState();
  for (const [key, name] of [['member', 'HallMember'], ['user', 'HallUser']]) {
    const context = await browser.newContext({ locale: 'de-DE' });
    const page = await context.newPage();
    await page.goto(`${BASE}/index.php?login/`);
    await page.fill('input[name=username]', name);
    await page.fill('input[name=password]', PASSWORD);
    await Promise.all([page.waitForNavigation(), page.locator('input[name=password]').press('Enter')]);
    states[key] = await context.storageState();
    await context.close();
  }
  const open = async (who, url, width = 1440, status = 200) => {
    const context = await browser.newContext({ locale: 'de-DE', viewport: { width, height: 900 }, reducedMotion: 'reduce', storageState: states[who], deviceScaleFactor: SHOTS ? 2 : 1 });
    const page = await context.newPage();
    page.on('pageerror', (e) => errors.push(e.message));
    const response = await page.goto(`${BASE}/index.php?${url}`, { waitUntil: 'networkidle' });
    check(`${who} ${url} ${width} px: HTTP ${status}`, response.status() === status, response.status());
    return page;
  };
  const shot = async (page, name, options = { fullPage: true }) => { if (SHOTS) await page.screenshot({ path: `${SHOTS}/${name}.png`, ...options }); };

  // 1) Inhalt der Halle aus Sicht eines Mitglieds mit zwei Charakteren
  let page = await open('member', QUESTPAGE);
  let h = await page.evaluate(inspectHall);
  const du = (name) => `${name} Du`;
  const tharok = 'Tharok Aschenfaust Stufe 24';
  const zinji = 'Zinji Knochenlied Stufe 17';
  const ysra = 'Ysra Nachtfunke Stufe 25';
  const vela = 'Vela Windschnitt Stufe 19';
  const halka = 'Halka Donnerhuf Stufe 22';
  const murgan = 'Murgan Steinhuf Stufe 23';
  // Reihenfolge (ab 0.28.1): Gebiete mit eigenen Charakteren zuerst, dann nach Anzahl der Quests; eigene Charaktere vorn
  const wantDungeons = {
    Ragefireabgrund: [['Die Suche nach dem verloren gegangenen Ranzen', du(zinji), ysra], ['Verborgene Feinde', du(tharok), ysra], ['Vernichtung der Bestie', du(tharok), ysra]],
    'Die Höhlen des Wehklagens': [['Anführer der Giftzähne', du(tharok), vela]],
  };
  const wantShared = {
    Brachland: [['Die vergessenen Teiche', du(tharok), du(zinji), vela], ['Ebenenschreiter-Bedrohung', du(zinji), vela], ['Pilzsporen', du(tharok), murgan], ['Von Hass zerfressen', du(zinji), vela]],
    Orgrimmar: [['Verborgene Feinde', du(tharok), vela]],
    'Ohne Gebiet': [["Craftsman's Writ: Star Belt", du(tharok), halka]],
    Mulgore: [['Die überfallene Karawane', halka, murgan], ['Thunderhorn-Totem', halka, murgan]],
    'Tausend Nadeln': [['Arikara Elite', halka, murgan]],
  };
  const wantWanted = { 'Die Höhlen des Wehklagens': [['Klugheitstränke', du(tharok)]], 'Blackfathom-Tiefe': [["Die Essenz von Aku'mai", ysra]] };
  const same = (a, b) => JSON.stringify(a) === JSON.stringify(b);
  check('Halle: Dungeons', same(h.sections['Gemeinsam in den Dungeon'], wantDungeons), h.sections['Gemeinsam in den Dungeon']);
  check('Halle: gemeinsame Quests nach Gebiet', same(h.sections['Gemeinsame Quests'], wantShared), h.sections['Gemeinsame Quests']);
  check('Halle: Mitstreiter gesucht', same(h.sections['Mitstreiter gesucht'], wantWanted), h.sections['Mitstreiter gesucht']);
  check('Halle: Zähler je Gebiet', h.counts[0] === '3 Charaktere, 3 Quests' && h.counts[1] === '2 Charaktere, 1 Quest' && h.counts.at(-1) === '1 Charakter, 1 Quest', h.counts);
  const main = () => page.evaluate(() => document.querySelector('#main').innerText);
  check('Halle: weder Ausgetretene noch zu lange Abwesende', !/Ragna|Borok/.test(await main()));
  // Zeitangabe im Shadow DOM: innerText der Zeile enthält sie nicht, der Locator des Elements schon
  const updated = page.locator('.contentHeaderDescription woltlab-core-date-time');
  const updatedText = await updated.evaluate((el) => (el.shadowRoot ?? el).querySelector('time').textContent.trim());
  check('Halle: Stand der Quests', /Stand der Quests:/.test(await page.locator('.contentHeaderDescription').innerText()) && updatedText === 'Vor 10 Minuten', updatedText);
  check('Halle: aktiver Menüpunkt vor „Gilden-Roster“', await page.evaluate(() => {
    const titles = [...document.querySelectorAll('.boxMenuDepth1 .boxMenuLinkTitle')].map((el) => el.textContent.trim());
    return titles.indexOf('Gildenhalle') >= 0 && titles.indexOf('Gildenhalle') === titles.indexOf('Gilden-Roster') - 1;
  }));
  const kills = (await page.locator(KILLS).innerText()).replace(/\s+/g, ' ');
  check('Box „Dungeon-Siege“', /Tharok Aschenfaust.*Sieg über Bazzalan \(Flammenschlund\).*Ysra Nachtfunke.*4\. Sieg über Bazzalan \(Flammenschlund\).*Vela Windschnitt.*Ein anders aufgebauter Name: 2/.test(kills) && !/Ragna|Uhr|\d\d:\d\d/.test(kills), kills);
  check('Box „Aufstiege“ unter „Dungeon-Siege“', await page.evaluate(([a, b]) => Boolean(document.querySelector(a).compareDocumentPosition(document.querySelector(b)) & Node.DOCUMENT_POSITION_FOLLOWING), [KILLS, LEVELS]).catch(() => false));

  // Filter mit der Tastatur
  await page.getByRole('link', { name: 'Nur mit meinen Charakteren' }).focus();
  await Promise.all([page.waitForNavigation(), page.keyboard.press('Enter')]);
  h = await page.evaluate(inspectHall);
  check('Filter: nur Quests eigener Charaktere', same(h.sections['Gemeinsam in den Dungeon'], wantDungeons) && same(Object.keys(h.sections['Gemeinsame Quests']), ['Brachland', 'Orgrimmar', 'Ohne Gebiet'])
    && same(h.sections['Mitstreiter gesucht'], { 'Die Höhlen des Wehklagens': wantWanted['Die Höhlen des Wehklagens'] }), h.sections);
  await Promise.all([page.waitForNavigation(), page.getByRole('link', { name: 'Alle Quests zeigen' }).click()]);
  check('Filter: zurück', Object.keys((await page.evaluate(inspectHall)).sections['Gemeinsame Quests']).length === 5);
  await page.context().close();

  // 2) Rechte
  page = await open('admin', QUESTPAGE);
  h = await page.evaluate(inspectHall);
  check('Administrator: sieht alles, nichts ist „Du“', same(Object.keys(h.sections), ['Gemeinsam in den Dungeon', 'Gemeinsame Quests', 'Mitstreiter gesucht']) && !JSON.stringify(h.sections).includes(' Du"') && await page.getByRole('link', { name: 'Nur mit meinen Charakteren' }).count() === 0);
  await page.context().close();
  const secrets = ['Die vergessenen Teiche', 'Verborgene Feinde', 'Vernichtung der Bestie', 'Ragefireabgrund', 'Brachland', 'Mulgore', 'Bazzalan'];
  for (const who of ['guest', 'user']) {
    page = await open(who, QUESTPAGE, 1440, 403);
    let html = await page.content();
    check(`${who}: Halle gesperrt, ohne Inhalt`, secrets.every((s) => !html.includes(s)) && await page.locator('.lootAndOrderGuildHall').count() === 0);
    await page.context().close();
    page = await open(who, 'dashboard/');
    html = await page.content();
    const box = (await page.locator(QUESTS).innerText()).replace(/\s+/g, ' ');
    check(`${who}: Box nennt nur die Anzahl`, /13 offene Quests haben gerade mindestens zwei Charaktere/.test(box) && secrets.every((s) => !html.includes(s)) && !/Tharok|Zinji|Ysra|Vela|Halka|Murgan/.test(box), box);
    check(`${who}: Knopf „Anmelden“ nur für Gäste`, await page.locator(`${QUESTS} a.button`).count() === (who === 'guest' ? 1 : 0));
    check(`${who}: kein Verweis auf die Halle`, !html.includes('loot-and-order-guild-hall'));
    await axe(page, `${who} Box`, QUESTS);
    await contrast(page, `${who} Box`, QUESTS);
    await shot(page, `dashboard-${who}-1440`);
    if (who === 'guest') {
      await Promise.all([page.waitForNavigation(), page.locator(`${QUESTS} a.button`).click()]);
      check('Gast: „Anmelden“ führt zur Anmeldung', await page.locator('input[name=password]').count() > 0, page.url());
    }
    await page.context().close();
  }

  // 3) Dashboard des Mitglieds
  page = await open('member', 'dashboard/');
  const areas = (await page.locator(`${QUESTS} li`).allInnerTexts()).map((t) => t.replace(/\s+/g, ' ').trim());
  check('Box: drei Gebiete, Dungeons zuerst', same(areas, ['Ragefireabgrund 3 gemeinsame Dungeon-Quests, 3 mit dir', 'Die Höhlen des Wehklagens 1 gemeinsame Dungeon-Quest, 1 mit dir', 'Brachland 4 gemeinsame Quests, 4 mit dir']), areas);
  check('Box vor „Statistiken“', await page.evaluate((q) => {
    const statistics = document.querySelector('[data-box-identifier="com.woltlab.wcf.Statistics"]');
    return !statistics || Boolean(document.querySelector(q).compareDocumentPosition(statistics) & Node.DOCUMENT_POSITION_FOLLOWING);
  }, QUESTS));
  await Promise.all([page.waitForNavigation(), page.locator(`${QUESTS} a.button`).click()]);
  check('Box: Knopf führt zur Halle', await page.locator('.lootAndOrderGuildHall').count() > 0, page.url());
  await page.context().close();
  page = await open('member', 'members-list/');
  check('andere Seiten ohne die Boxen', await page.locator(`${QUESTS}, ${KILLS}`).count() === 0);
  await page.context().close();

  // 4) Darstellung je Stil und Breite
  for (const [style, styleID] of Object.entries(styles)) {
    sql(`UPDATE wcf1_user SET styleID = ${Number(styleID)} WHERE userID = ${Number(seed.users.HallMember)}`);
    // Stil einmal allein kompilieren lassen, siehe talent-photo-local.cjs
    await (await open('member', QUESTPAGE)).context().close();
    await Promise.all([390, 768, 1024, 1440].map(async (width) => {
      const label = `${style} ${width} px`;
      const slug = `${style === 'Core' ? 'core' : 'lo'}-${width}`;
      const hall = await open('member', QUESTPAGE, width);
      const css = await hall.evaluate(() => [...document.querySelectorAll('link[rel=stylesheet]')].map((l) => l.href).join());
      check(`${label}: Stil aktiv`, css.includes(`style-${styleID}.css`), css);
      const r = await hall.evaluate(inspectHall);
      check(`${label}: Halle passt, Abschnitte gleich breit`, !r.scroll && r.outside.length === 0 && r.small === 0 && r.widths === 1, r);
      check(`${label}: Pergament nur im Stil „Loot & Order“`, r.parchment === (style === 'Core' ? 0 : 3), r.parchment);
      await axe(hall, `${label} Halle`, '.lootAndOrderGuildHall');
      await axe(hall, `${label} Einleitung`, '.lootAndOrderGuildHall__intro');
      // Core-Stil ohne die Boxen: gedämpfte Schrift des Core hat dort 4,44 : 1 (siehe talent-photo-local.cjs)
      if (style !== 'Core') {
        await axe(hall, `${label} Box „Dungeon-Siege“`, KILLS);
        await contrast(hall, `${label} Box „Dungeon-Siege“`, KILLS);
        await contrast(hall, `${label} Halle`, '.lootAndOrderGuildHall > .lootAndOrderArmory__panel');
      }
      await shot(hall, `halle-${slug}`);
      await hall.context().close();
      const dashboard = await open('member', 'dashboard/', width);
      check(`${label}: Box passt`, await dashboard.evaluate((q) => document.documentElement.scrollWidth <= document.documentElement.clientWidth && document.querySelector(q).checkVisibility(), QUESTS));
      if (style !== 'Core') await axe(dashboard, `${label} Box`, QUESTS);
      await shot(dashboard, `dashboard-${slug}`);
      if (SHOTS) await dashboard.locator(QUESTS).screenshot({ path: `${SHOTS}/box-${slug}.png` });
      await dashboard.context().close();
    }));
  }
  sql(`UPDATE wcf1_user SET styleID = 0 WHERE userID = ${Number(seed.users.HallMember)}`);

  // 4a) Reiter, Überblick, Chronik und Ruhmeshalle (ab 0.29.0)
  const PAGES = { Überblick: HALL, 'Quest-Gefährten': QUESTPAGE, 'Dungeon-Chronik': CHRONICLE, Ruhmeshalle: FAME };
  const flat = async (locator) => (await locator.innerText()).replace(/\s+/g, ' ').trim();
  const zone = sql("SELECT optionValue FROM wcf1_option WHERE optionName = 'timezone'") || 'Europe/Berlin';
  const now = Number(sql("SELECT MAX(time) FROM wcf1_lootandorder_character_boss_kill WHERE statisticID = 1093"));
  const date = (days, options) => new Intl.DateTimeFormat('de-DE', { timeZone: zone, ...options }).format(new Date((now - days * 86400) * 1000));
  const dayMonth = (days) => date(days, { day: 'numeric', month: 'short' });
  for (const [name, url] of Object.entries(PAGES)) {
    page = await open('member', url);
    check(`${name}: Überschrift, Fenstertitel, Brotkrumen und Menü`, await page.locator('h1').innerText() === 'Gildenhalle'
      && (await page.title()).startsWith(name === 'Überblick' ? 'Gildenhalle' : name) && await page.locator('.boxMenuDepth1 li.active .boxMenuLinkTitle').first().textContent() === 'Gildenhalle'
      && (name === 'Überblick' || (await page.locator('.breadcrumbs').innerText()).includes('Gildenhalle')), [await page.title(), await page.locator('h1').innerText()]);
    const tabs = await page.locator('.lootAndOrderGuildHall__tabs a').evaluateAll((list) => list.map((a) => [a.textContent, new URL(a.href).search.replace(/^\?/, ''), a.getAttribute('aria-current')]));
    check(`${name}: Reiter`, same(tabs, Object.entries(PAGES).map(([n, u]) => [n, u, n === name ? 'page' : null])), tabs);
    check(`${name}: Boxen nur auf Überblick und Quest-Gefährten`, await page.locator(KILLS).count() === (url === HALL || url === QUESTPAGE ? 1 : 0));
    await page.context().close();
    for (const who of ['guest', 'user']) {
      page = await open(who, url, 1440, 403);
      const html = await page.content();
      check(`${who}: ${name} gesperrt, ohne Inhalt`, !/Tharok|Zinji|Ysra|Bazzalan|Mutanus|9\.008|lootAndOrderGuildHall/.test(html));
      await page.context().close();
    }
  }
  page = await open('member', `${HALL}&onlyMine=1`);
  check('alte Adresse mit Filter führt zu den Quest-Gefährten', page.url().includes(QUESTPAGE.slice(0, -1)) && page.url().includes('onlyMine=1') && await page.getByRole('link', { name: 'Alle Quests zeigen' }).count() === 1, page.url());
  await page.context().close();

  page = await open('member', HALL);
  const tiles = page.locator('.lootAndOrderHallTile');
  const questTile = await flat(tiles.nth(0));
  check('Überblick: Quest-Gefährten', /Ragefireabgrund 3 gemeinsame Dungeon-Quests (?:Tharok Aschenfaust Zinji Knochenlied|Zinji Knochenlied Tharok Aschenfaust) Ysra Nachtfunke Die Höhlen des Wehklagens 1 gemeinsame Dungeon-Quest .* Brachland und 4 weitere Gebiete 9 gemeinsame Quests 5 Charaktere Mitstreiter gesucht 2 Dungeon-Quests, die bisher nur ein Mitglied offen hat 2 Charaktere Zu den Quest-Gefährten$/.test(questTile), questTile);
  const chronicleTile = await flat(tiles.nth(1));
  check('Überblick: Dungeon-Chronik', chronicleTile.includes('3 verschiedene Endgegner besiegt') && chronicleTile.includes(`Zuletzt neu: Bazzalan Flammenschlund, bis ${dayMonth(2)}`) && /Ysra Nachtfunke/.test(chronicleTile) && !/Ragna|Cleef/.test(chronicleTile), chronicleTile);
  const fameTile = await flat(tiles.nth(2));
  check('Überblick: Ruhmeshalle ohne Namen und Tode', fameTile.startsWith('Ruhmeshalle Kreaturen besiegt 12.312 Quests abgeschlossen 779 Dungeons betreten 19 Flugrouten bereist 162') && !/Tharok|Tode/.test(fameTile), fameTile);
  for (const [i, url] of [QUESTPAGE, CHRONICLE, FAME].entries()) check(`Überblick: Knopf ${i + 1}`, (await tiles.nth(i).locator('a.button').getAttribute('href')).includes(url));
  await page.context().close();

  page = await open('member', CHRONICLE);
  const entries = (await page.locator('.lootAndOrderChronicle__entry').allInnerTexts()).map((t) => t.replace(/\s+/g, ' ').trim());
  check('Chronik: Einträge, neueste zuerst', entries.length === 3
    && entries[0] === `Flammenschlund Bazzalan 5 Siege bis ${dayMonth(2)} Ysra Nachtfunke Außerdem: Tharok Aschenfaust`
    && entries[1] === `Ein anders aufgebauter Name 2 Siege bis ${dayMonth(3)} Vela Windschnitt`
    && entries[2] === `Die Höhlen des Wehklagens Mutanus der Verschlinger 3 Siege ${dayMonth(60)} Tharok Aschenfaust Zinji Knochenlied Außerdem: Vela Windschnitt`, entries);
  const banner = await flat(page.locator('.lootAndOrderHallBanner'));
  check('Chronik: Banner mit dem neuesten Erstsieg', banner === `Neuester Erstsieg: Bazzalan Flammenschlund, bis ${dayMonth(2)} Ysra Nachtfunke`, banner);
  check('Chronik: Anzahl, Monate, Erklärung', (await page.locator('.contentHeaderDescription').innerText()).trim() === '3 Endgegner, 10 Siege'
    && (await page.locator('.lootAndOrderChronicle__month').allInnerTexts()).at(-1) === date(60, { month: 'long', year: 'numeric' }) && /spätestens an diesem Tag/.test(await main()));
  await page.context().close();

  page = await open('member', FAME);
  const sums = Object.fromEntries(await page.locator('.lootAndOrderFame').evaluateAll((list) => list.map((el) => [el.querySelector('h2').textContent, [...el.querySelectorAll('.lootAndOrderFame__sum p')].map((d) => d.textContent.trim())])));
  const monthName = date(0, { month: 'long' });
  check('Ruhmeshalle: Summen', same(sums, {
    'Kreaturen besiegt': ['12.312', `+420 im ${monthName}`], 'Quests abgeschlossen': ['779', `+9 im ${monthName}`], 'Dungeons betreten': ['19', `+2 im ${monthName}`],
    'Flugrouten bereist': ['162', `+0 im ${monthName}`], 'Fische geangelt': ['74', `+10 im ${monthName}`], 'Getränke verbraucht': ['0', `+0 im ${monthName}`],
    'Heiltränke verbraucht': ['70', `+4 im ${monthName}`], Tode: ['67', `+4 im ${monthName}`],
  }), sums);
  const bestRows = () => page.locator('.lootAndOrderFame:has(.lootAndOrderFame__best)').evaluateAll((list) => list.map((card) => [card.querySelector('h2').textContent,
    ...[...card.querySelectorAll('.lootAndOrderFame__best dd')].map((cell) => [...cell.querySelectorAll('a')].map((a) => a.textContent.split(' ')[0]).concat(cell.querySelector('.lootAndOrderFame__value')?.textContent ?? '–').join(' '))]));
  const best = await bestRows();
  check('Ruhmeshalle: Bestwerte, Gleichstand, Tode fehlen', same(best, [['Kreaturen besiegt', 'Zinji 300', 'Tharok 9.008'], ['Quests abgeschlossen', 'Tharok 9', 'Tharok 779'], ['Dungeons betreten', 'Tharok 2', 'Tharok 19'],
    ['Flugrouten bereist', '–', 'Tharok 162'], ['Fische geangelt', 'Ysra Zinji 5', 'Zinji 55'], ['Heiltränke verbraucht', 'Zinji 4', 'Tharok Zinji 35']]), best);
  check('Ruhmeshalle: Stand', /Stand der Werte:/.test(await page.locator('.contentHeaderDescription').innerText()));
  const other = page.locator('.lootAndOrderGuildHall__intro a.button');
  await Promise.all([page.waitForNavigation(), other.click()]);
  check('Ruhmeshalle: voriger Monat', /^\+10 im /.test(await page.locator('.lootAndOrderFame__gain').nth(0).innerText()) && (await bestRows())[1][1] === 'Tharok 40', await bestRows());
  await Promise.all([page.waitForNavigation(), other.click()]);
  check('Ruhmeshalle: zurück', (await page.locator('.lootAndOrderFame__gain').nth(0).innerText()).startsWith('+420'));
  sql(`UPDATE wcf1_registry SET fieldValue = '${now}' WHERE field = 'statisticsSince'`);
  await page.goto(`${BASE}/index.php?${FAME}`);
  check('Ruhmeshalle: „seit“ im ersten Monat', (await page.locator('.lootAndOrderFame__gain').nth(0).innerText()) === `+420 seit ${date(0, { day: 'numeric', month: 'long' })}`, await page.locator('.lootAndOrderFame__gain').nth(0).innerText());
  sql(`UPDATE wcf1_registry SET fieldValue = '${now - 90 * 86400}' WHERE field = 'statisticsSince'`);
  await page.context().close();

  for (const [style, styleID] of Object.entries(styles)) {
    sql(`UPDATE wcf1_user SET styleID = ${Number(styleID)} WHERE userID = ${Number(seed.users.HallMember)}`);
    await Promise.all([390, 768, 1024, 1440].flatMap((width) => Object.entries(PAGES).filter(([, url]) => url !== QUESTPAGE).map(async ([name, url]) => {
      const label = `${name}, ${style} ${width} px`;
      const tab = await open('member', url, width);
      const r = await tab.evaluate(inspectHall);
      check(`${label}: passt`, !r.scroll && r.outside.length === 0, [r.scroll, r.outside]);
      check(`${label}: Pergament nur im Stil „Loot & Order“`, r.parchment === (style === 'Core' ? 0 : { Überblick: 3, 'Dungeon-Chronik': 3, Ruhmeshalle: 8 }[name]), r.parchment);
      check(`${label}: aktiver Reiter sichtbar, Links ≥ 24 px`, await tab.evaluate(() => {
        const a = document.querySelector('.lootAndOrderGuildHall__tabs .active').getBoundingClientRect();
        return a.left >= 0 && a.right <= innerWidth + 0.5 && [...document.querySelectorAll('.lootAndOrderHallCharacters a')].every((el) => el.closest('li').getBoundingClientRect().height >= 24);
      }));
      const area = url === HALL ? '.lootAndOrderGuildHall' : '.lootAndOrderHall';
      const columns = await tab.locator(url === HALL ? '.lootAndOrderHallSums' : '.lootAndOrderHallCards').last()
        .evaluate((el) => getComputedStyle(el).gridTemplateColumns.split(' ').length);
      check(`${label}: Spalten`, columns === { Überblick: { 390: 2, 768: 2, 1024: 2, 1440: 2 }, 'Dungeon-Chronik': { 390: 2, 768: 3, 1024: 4, 1440: 5 }, Ruhmeshalle: { 390: 1, 768: 2, 1024: 3, 1440: 4 } }[name][width], columns);
      check(`${label}: Zahlen in einer Zeile`, await tab.locator('.lootAndOrderHallNumber, .lootAndOrderFame__value, .lootAndOrderChronicle__kills')
        .evaluateAll((list) => list.length > 0 && list.every((el) => el.getBoundingClientRect().height < parseFloat(getComputedStyle(el).fontSize) * 1.9)));
      // Zierschrift und Rot der Zahlen wie im Entwurf nur im Stil „Loot & Order“ (ab 0.29.1)
      const title = await tab.locator(url === CHRONICLE ? '.lootAndOrderChronicle__dungeon' : '.lootAndOrderHallNumber').first()
        .evaluate((el) => [getComputedStyle(el).fontFamily.startsWith('Cinzel'), document.fonts.check('700 32px Cinzel') && [...document.fonts].some((f) => /Cinzel/.test(f.family) && f.status === 'loaded'), getComputedStyle(el).color]);
      check(`${label}: Zierschrift`, title[0] && title[1] === (style !== 'Core') && (style === 'Core' || url === CHRONICLE || title[2] === 'rgb(122, 17, 13)'), title);
      const broken = await tab.locator(`${area} img`).evaluateAll((list) => list.filter((i) => i.complete && i.naturalWidth === 0).map((i) => i.src));
      check(`${label}: Bilder`, broken.length === 0 && await tab.locator('img[src*="lootandorder/statistics/"]').count() === { Überblick: 0, 'Dungeon-Chronik': 1, Ruhmeshalle: 8 }[name], broken);
      await axe(tab, label, area);
      await axe(tab, `${label} Reiter`, '.lootAndOrderGuildHall__tabs');
      if (style !== 'Core') await contrast(tab, label, url === HALL ? '.lootAndOrderGuildHall > .lootAndOrderArmory__panel' : '.lootAndOrderHallCard');
      if (url === CHRONICLE) await contrast(tab, `${label} Banner`, '.lootAndOrderHallBanner');
      await shot(tab, `${url.replace(/loot-and-order-|\//g, '')}-${style === 'Core' ? 'core' : 'lo'}-${width}`);
      await tab.context().close();
    })));
  }
  sql(`UPDATE wcf1_user SET styleID = 0 WHERE userID = ${Number(seed.users.HallMember)}`);

  // 5) Schalter je Charakter
  page = await open('member', `loot-and-order-character-edit/${seed.characters.Tharok}/`);
  check('Schalter: Vorgabe an', await page.locator('input[name=showQuests][value="1"]').isChecked());
  await axe(page, 'Formular', '#main form');
  await shot(page, 'schalter-1440');
  await page.locator('label[for="showQuests_no"]').click();
  await Promise.all([page.waitForNavigation(), page.locator('#main .formSubmit input[type=submit], #main .formSubmit button[type=submit]').first().click()]);
  check('Schalter: gespeichert, Badge in „Meine Charaktere“', page.url().includes('character-list') && await page.getByText('Quests verborgen', { exact: true }).count() === 1, page.url());
  await shot(page, 'meine-charaktere-1440');
  await page.context().close();
  page = await open('member', QUESTPAGE);
  h = await page.evaluate(inspectHall);
  check('Schalter: Tharok fehlt in der Halle', !JSON.stringify(h.sections).includes('Tharok') && same(h.sections['Gemeinsam in den Dungeon'], { Ragefireabgrund: [wantDungeons.Ragefireabgrund[0]] }), h.sections);
  await page.context().close();
  page = await open('member', `loot-and-order-character-edit/${seed.characters.Tharok}/`);
  check('Schalter: Formular zeigt „Nein“', await page.locator('input[name=showQuests][value="0"]').isChecked());
  await page.context().close();
  page = await open('member', `loot-and-order-character-edit/${seed.characters.Tharok}/`);
  check('Schalter Bestwerte: Vorgabe an', await page.locator('input[name=showStatistics][value="1"]').isChecked());
  await page.locator('label[for="showStatistics_no"]').click();
  await Promise.all([page.waitForNavigation(), page.locator('#main .formSubmit input[type=submit], #main .formSubmit button[type=submit]').first().click()]);
  check('Schalter Bestwerte: Badge in „Meine Charaktere“', await page.getByText('Nicht in den Bestwerten', { exact: true }).count() === 1);
  await page.goto(`${BASE}/index.php?${FAME}`);
  check('Schalter Bestwerte: nicht genannt, zählt in den Summen', !(await main()).includes('Tharok') && (await main()).includes('12.312'));
  await page.context().close();
  page = await open('admin', 'dashboard/');
  check('Administrator: Box zählt ohne Tharok', (await page.locator(`${QUESTS} li`).allInnerTexts()).some((t) => /Brachland\s+3 gemeinsame Quests$/.test(t.trim())), await page.locator(`${QUESTS} li`).allInnerTexts());
  await page.context().close();

  // 6) „Mehr anzeigen“ (ab 0.28.1): 5 Gebiete, 6 Charaktere je Quest, 5 von höchstens 25 Siegen
  const MORE = '.lootAndOrderMore';
  sql('UPDATE wcf1_lootandorder_character_to_user SET hideQuests = 0; DELETE FROM wcf1_lootandorder_character_boss_kill WHERE statisticID = 900');
  page = await open('member', QUESTPAGE);
  check('Mehr anzeigen: kein Knopf, solange nichts verdeckt ist', await page.locator(MORE).count() === 0);
  await page.context().close();
  const [halkaID, murganID] = [seed.characters.Halka, seed.characters.Murgan];
  const range = (n) => Array.from({ length: n }, (_, i) => i + 1);
  sql(range(7).map((i) => `INSERT INTO wcf1_lootandorder_quest (questID, title, areaName, typeID, typeName, locale, status, lastFetch) VALUES (${800000 + i}, 'Testquest ${i}', 'Testgebiet ${i}', 0, '', 'de_DE', 'ok', UNIX_TIMESTAMP());
    INSERT INTO wcf1_lootandorder_character_quest (characterID, questID) VALUES (${halkaID}, ${800000 + i}), (${murganID}, ${800000 + i});`).join('\n'));
  sql(range(5).map((i) => `INSERT INTO wcf1_lootandorder_character (region, blizzardCharacterID, slug, name, surname, level, classID, raceID, faction, guildRank, lastUpdate, time, lastLogin) VALUES ('eu', ${991000 + i}, 'test-${i}', 'Testheld', '${'ABCDE'[i - 1]}', 20, 1, 2, 'HORDE', 5, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), UNIX_TIMESTAMP());
    INSERT INTO wcf1_lootandorder_character_activity (characterID, questLogin, questTime, bossKillLogin, bossKillTime) SELECT characterID, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 0, 0 FROM wcf1_lootandorder_character WHERE blizzardCharacterID = ${991000 + i};
    INSERT INTO wcf1_lootandorder_character_quest (characterID, questID) SELECT characterID, 870 FROM wcf1_lootandorder_character WHERE blizzardCharacterID = ${991000 + i};`).join('\n'));
  sql(range(30).map((i) => `INSERT INTO wcf1_lootandorder_character_boss_kill (characterID, statisticID, name, quantity, time) VALUES (${halkaID}, ${700000 + i}, 'Siege über Testboss ${i} (Testdungeon)', 1, UNIX_TIMESTAMP() - ${i} * 3600)`).join(';'));
  const visible = (selector) => page.evaluate((sel) => [...document.querySelectorAll(sel)].filter((el) => el.checkVisibility()).length, selector);
  const SHARED = '#main .lootAndOrderQuests:has(~ p [data-more-target=shared])';
  for (const [style, id] of Object.entries(styles)) {
    sql(`UPDATE wcf1_user SET styleID = ${id} WHERE username = 'HallMember'`);
    for (const width of [1440, 768, 390]) {
      const label = `Mehr anzeigen, ${style}, ${width} px`;
      page = await open('member', QUESTPAGE, width);
      await page.waitForFunction(() => document.documentElement.dataset.lootAndOrderMore === 'true');
      const buttons = await page.locator(MORE).evaluateAll((list) => list.map((b) => [b.dataset.moreTarget.replace(/\d+$/, ''), b.textContent.trim(), b.getAttribute('aria-expanded'), b.getBoundingClientRect().height >= 24]));
      check(`${label}: Knöpfe`, same(buttons.sort(), [['bossKills', 'Mehr anzeigen (20 weitere)', 'false', true], ['shared', 'Mehr anzeigen (7 weitere Gebiete)', 'false', true], ['shared-', 'und 2 weitere', 'false', true]]), buttons);
      const areas = page.locator(MORE).and(page.locator('[data-more-target=shared]'));
      check(`${label}: 5 Gebiete, eigene zuerst`, await visible(SHARED) === 5 && same((await page.locator(`${SHARED} h3`).allInnerTexts()).slice(0, 5).map((t) => t.trim()), ['Brachland', 'Orgrimmar', 'Ohne Gebiet', 'Mulgore', 'Tausend Nadeln']), await visible(SHARED));
      check(`${label}: 5 Siege`, await visible(`${KILLS} li`) === 5);
      check(`${label}: 6 Charaktere, eigene vorn`, await visible('[data-more-target="shared-870"]') === 1 && await page.evaluate(() => {
        const list = document.querySelector('[data-more-target="shared-870"]').closest('ul');
        const names = [...list.querySelectorAll(':scope > li:not([hidden]) > a')].map((a) => a.textContent);
        return names.length === 6 && names[0] === 'Tharok Aschenfaust' && names[1] === 'Zinji Knochenlied';
      }));
      if (width !== 768) await shot(page, `mehr-zu-${style === 'Core' ? 'core' : 'lo'}-${width}`);
      // Tastatur: Fokus springt zum ersten neuen Eintrag, die Beschriftung wechselt
      await areas.focus();
      await page.keyboard.press('Enter');
      check(`${label}: aufgeklappt per Tastatur`, await visible(SHARED) === 12 && await areas.innerText() === 'Weniger anzeigen' && await areas.getAttribute('aria-expanded') === 'true'
        && await page.evaluate(() => document.activeElement.closest('.lootAndOrderQuests')?.querySelector('h3').textContent === 'Testgebiet 1'));
      await page.locator('[data-more-target="shared-870"]').click();
      await page.locator(`${KILLS} ${MORE}`).click();
      check(`${label}: 8 Charaktere und 25 Siege`, await visible(`${KILLS} li`) === 25 && await page.evaluate(() => document.querySelector('[data-more-target="shared-870"]').closest('ul').querySelectorAll(':scope > li:not([hidden]) > a').length) === 8);
      h = await page.evaluate(inspectHall);
      check(`${label}: nichts ragt hinaus`, !h.scroll && h.outside.length === 0 && h.small === 0, [h.scroll, h.outside, h.small]);
      await axe(page, label, '.lootAndOrderGuildHall');
      if (width !== 768) await shot(page, `mehr-auf-${style === 'Core' ? 'core' : 'lo'}-${width}`);
      await areas.scrollIntoViewIfNeeded();
      const top = () => areas.evaluate((el) => new Promise((done) => { requestAnimationFrame(() => requestAnimationFrame(() => done(el.getBoundingClientRect().top))); }));
      const topBefore = await top();
      await areas.click();
      const topAfter = await top();
      check(`${label}: Knopf bleibt beim Einklappen an seiner Stelle`, Math.abs(topAfter - topBefore) <= 1, [topBefore, topAfter]);
      check(`${label}: wieder eingeklappt`, await visible(SHARED) === 5 && await areas.innerText() === 'Mehr anzeigen (7 weitere Gebiete)' && await areas.getAttribute('aria-expanded') === 'false'
        && await visible(`${KILLS} li`) === 25, [await visible(SHARED), await areas.innerText(), await visible(`${KILLS} li`)]);
      await page.context().close();
    }
  }
  sql("UPDATE wcf1_user SET styleID = 0 WHERE username = 'HallMember'");
  page = await open('admin', 'dashboard/');
  check('Dashboard-Box: weiterhin 3 Gebiete, kein Knopf', await page.locator(`${QUESTS} ${MORE}`).count() === 0 && await page.locator(QUESTS).count() === 1);
  await page.context().close();

  // 7) Leere Zustände
  sql("UPDATE wcf1_lootandorder_character_activity SET questLogin = 1");
  page = await open('member', QUESTPAGE);
  check('ohne gemeinsame Quests: Hinweis', /Gerade gibt es keine gemeinsame Quest/.test(await page.locator('#main').innerText()));
  await page.context().close();
  page = await open('guest', 'dashboard/');
  check('ohne gemeinsame Quests: keine Box', await page.locator(QUESTS).count() === 0);
  await page.context().close();
  sql('DELETE FROM wcf1_lootandorder_character_activity');
  page = await open('member', QUESTPAGE);
  check('ohne Questdaten: Hinweis, kein Stand', /Noch keine Questdaten/.test(await page.locator('#main').innerText()) && !/Stand der Quests/.test(await page.locator('body').innerText()));
  await page.context().close();

  for (const [url, hint, table] of [[CHRONICLE, /Noch ist kein Sieg/, 'boss_kill'], [FAME, /Noch sind keine Werte/, 'statistic']]) {
    sql(`DELETE FROM wcf1_lootandorder_character_${table}`);
    page = await open('member', url);
    check(`${url}: leer mit Hinweis`, hint.test(await main()));
    await page.context().close();
  }
  page = await open('member', HALL);
  check('Überblick: alles leer', /keine gemeinsame Quest.*Noch ist kein Sieg.*Noch sind keine Werte/s.test(await main()));
  await axe(page, 'leerer Überblick', '.lootAndOrderGuildHall');
  await shot(page, 'leer-1440');
  await page.context().close();

  // 8) ACP: Abschnitt „Quests im Hintergrund“
  const acp = await admin.newPage();
  await acp.goto(`${BASE}/acp/index.php?loot-and-order-character-overview/`, { waitUntil: 'networkidle' });
  const acpText = await acp.locator('#content').innerText();
  check('ACP: Quests im Hintergrund', /Quests im Hintergrund/.test(acpText) && /\d+ von \d+ offenen Quests mit Angaben in der Forensprache/.test(acpText));

  check('keine Skriptfehler', errors.length === 0, errors);
  await browser.close();
  console.log(`guild-hall-local: ${passed} ok, ${failed} failed`);
  process.exit(failed ? 1 : 0);
})().catch((e) => { console.error(e); process.exit(1); });
