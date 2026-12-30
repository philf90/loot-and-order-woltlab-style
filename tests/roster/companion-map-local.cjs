'use strict';
// Karte der Gefährten und BBCode `karte` (Roster 0.37.0) im Browser auf einer LOKALEN Testinstanz mit den Testdaten aus seed-guild-hall.php,
// seed-items.php, seed-quests.php und seed-companion-map.php: Gast und Mitglied, Zonenwahl, Lage der Markierungen, große Karte, Sprung zur Quest,
// Tastatur, „Nur meine“, 390 bis 1920 px im Stil „Loot & Order“ und im Core-Stil, axe, Kontrast, Bearbeiten im ACP, Einstellung aus.
//   sudo -E node tests/roster/companion-map-local.cjs <wsc-dir>
// Schreibt auf der Instanz. E2E_SHOTS=<Ordner> legt Bildschirmfotos ab, E2E_MAPS=<Ordner mit <Nummer>.webp> nimmt für sie andere Karten.
const { execFileSync } = require('child_process');
const path = require('path');
const { chromium } = require('playwright');
const { acpLogin } = require('../../scripts/testenv/acp-login.cjs');
const { accessibility } = require('./accessibility.cjs');

const BASE = 'http://localhost';
const WSC = process.argv[2];
if (!WSC) throw new Error('usage: companion-map-local.cjs <wsc-dir>');
const PASSWORD = 'e2e-Kennwort-1';
const SHOTS = process.env.E2E_SHOTS;
const sql = (query) => execFileSync('mysql', ['wsc', '-N', '-B', '--default-character-set=utf8mb4', '-e', query], { encoding: 'utf8' }).trim();
const php = (...args) => execFileSync('runuser', ['-u', 'www-data', '--', 'php', ...args], { encoding: 'utf8' });
const seed = (file, ...args) => php(path.join(__dirname, `../../scripts/testenv/${file}`), WSC, ...args);
let passed = 0;
let failed = 0;
function check(name, ok, detail = '') {
  ok ? passed++ : failed++;
  console.log(`${ok ? 'ok  ' : 'FAIL'} ${name}${ok ? '' : ` ${JSON.stringify(detail)}`}`);
}
const { axe: runAxe, contrast } = accessibility(check);
// Seite hinter dem modalen Dialog ausblenden, siehe quest-maps-local.cjs
async function axe(page, label, selector) {
  const style = selector.startsWith('dialog') ? await page.addStyleTag({ content: '* { transition: none !important; } body { visibility: hidden !important; } dialog[open] { visibility: visible !important; }' }) : null;
  await runAxe(page, label, selector);
  if (style) await style.evaluate((e) => e.remove());
}
const same = (a, b) => JSON.stringify(a) === JSON.stringify(b);
const flatten = (text) => text.replace(/\s+/g, ' ').trim();
const flat = async (locator) => flatten(await locator.innerText());
const HALL = `${BASE}/index.php?loot-and-order-guild-hall-quests/`;
const MAP = '.lootAndOrderCompanionMap';
const PANEL = `${MAP}__panel:not([hidden])`;
const PLACE = '.lootAndOrderPlaceMap';
const DIALOG = 'dialog[open]';

/** Kleinster Kontrast der Texte auf der Karte gegen ihren eigenen, deckenden Hintergrund */
const labels = (map) => Math.min(...[...map.querySelectorAll('.lootAndOrderZoneMap__sign, .lootAndOrderCompanionMap__number, .lootAndOrderZoneMap__pin, .lootAndOrderZoneMap__label, .lootAndOrderZoneMap__icon, .lootAndOrderZoneMap__copyright')].map((e) => {
  const style = getComputedStyle(e);
  if (!/^rgb\(/.test(style.backgroundColor)) return 0;
  const [a, b] = [style.color, style.backgroundColor].map((c) => c.match(/\d+/g).map((v) => v / 255).map((v) => (v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4)).reduce((sum, v, i) => sum + v * [0.2126, 0.7152, 0.0722][i], 0));
  return (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
}));
/** Bild geladen und 3:2, Punkte genau am Ort, Markierungen und Namen in der Karte und ohne Überdeckung untereinander, Nummern mindestens 24 px */
const geometry = (map) => {
  const box = map.querySelector('img').getBoundingClientRect();
  const image = map.querySelector('img');
  const rects = [...map.querySelectorAll('.lootAndOrderZoneMap__pin, .lootAndOrderZoneMap__label')].map((e) => e.getBoundingClientRect());
  const problems = [];
  if (!image.naturalWidth) problems.push('Bild fehlt');
  if (Math.abs(box.width / box.height - 1.5) > 0.01) problems.push(`Verhältnis ${box.width / box.height}`);
  for (const point of map.querySelectorAll('.lootAndOrderZoneMap__dot, .lootAndOrderZoneMap__spot')) {
    const p = point.getBoundingClientRect();
    const [x, y] = [box.left + box.width * parseFloat(point.style.left) / 100, box.top + box.height * parseFloat(point.style.top) / 100];
    if (Math.abs(p.left + p.width / 2 - x) > 1 || Math.abs(p.top + p.height / 2 - y) > 1) problems.push(`Punkt ${point.style.left}`);
  }
  rects.forEach((a, i) => {
    if (a.left < box.left - 1 || a.right > box.right + 1 || a.top < box.top - 1 || a.bottom > box.bottom + 1) problems.push(`Markierung ${i} ragt hinaus`);
    rects.slice(i + 1).forEach((b, j) => { if (a.left < b.right && b.left < a.right && a.top < b.bottom && b.top < a.bottom) problems.push(`Markierungen ${i} und ${i + 1 + j} überdecken sich`); });
  });
  for (const link of map.querySelectorAll('a')) {
    const r = link.getBoundingClientRect();
    if (r.width < 23.9 || r.height < 23.9) problems.push(`Nummer ${link.textContent}: ${r.width} × ${r.height}`);
  }
  return problems;
};
const loaded = (page, scope) => page.waitForFunction((s) => { const list = [...document.querySelectorAll(`${s} .lootAndOrderZoneMap img`)].filter((i) => i.checkVisibility()); return list.length > 0 && list.every((i) => i.complete && i.naturalWidth); }, scope);
const show = async (page, locator) => { await locator.evaluate((e) => scrollTo(0, e.getBoundingClientRect().top + scrollY - 120)); await page.waitForTimeout(150); };

(async () => {
  JSON.parse(seed('seed-guild-hall.php', PASSWORD));
  seed('seed-items.php');
  seed('seed-quests.php');
  const { url, articleID } = JSON.parse(seed('seed-companion-map.php', ...(process.env.E2E_MAPS ? [process.env.E2E_MAPS] : [])));
  const styles = { 'Loot & Order': sql('SELECT styleID FROM wcf1_style WHERE isDefault = 1'), Core: sql('SELECT MIN(styleID) FROM wcf1_style WHERE isDefault = 0') };
  const setStyle = (id) => {
    sql(`UPDATE wcf1_style SET isDefault = (styleID = ${Number(id)})`);
    execFileSync('bash', ['-c', `rm -f ${WSC}/cache/cache.wcf_StyleCacheBuilder*`]);
    execFileSync('curl', ['-fsS', '-m', '60', '-o', '/dev/null', url]);
  };
  const browser = await chromium.launch({ args: ['--no-proxy-server', '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE localhost'] });
  const errors = [];
  const shot = async (target, name) => { if (SHOTS) await target.screenshot({ path: `${SHOTS}/${name}.png` }); };
  const watch = (page) => { page.on('pageerror', (e) => errors.push(e.message)); return page; };
  const newContext = async (width, options = {}) => {
    const context = await browser.newContext({ locale: 'de-DE', viewport: { width, height: 900 }, reducedMotion: 'reduce', deviceScaleFactor: SHOTS ? 2 : 1, ...options });
    context.setDefaultTimeout(10000);
    return context;
  };

  // 1) Gast: Inhalt des Befehls statt der Karte, auch im Quelltext nichts davon; Gildenhalle gesperrt
  let context = await newContext(1440);
  let page = watch(await context.newPage());
  await page.goto(url, { waitUntil: 'networkidle' });
  const guest = await page.locator('.htmlContent').first().innerText();
  check('Gast: Bild aus dem Befehl statt der Karte', await page.locator('.htmlContent img[src*="media/"]').count() === 1 && await page.locator(PLACE).count() === 0 && !(await page.content()).includes('loot-and-order-quest-map'));
  check('Gast: Inhalt aller anderen Befehle', ['nur Text', 'Zone ohne Karte', 'falsche Angabe', '[karte]ohne Angaben[/karte]'].every((text) => guest.includes(text)), guest);
  check('Gast: Gildenhalle gesperrt', (await page.request.get(HALL)).status() === 403);
  await context.close();

  // 2) Mitglied
  context = await newContext(1440);
  page = watch(await context.newPage());
  await page.goto(`${BASE}/index.php?login/`);
  await page.fill('input[name=username]', 'HallMember');
  await page.fill('input[name=password]', PASSWORD);
  await Promise.all([page.waitForNavigation(), page.locator('input[name=password]').press('Enter')]);
  const storageState = await context.storageState();

  const images = [];
  page.on('request', (r) => { const m = r.url().match(/quest-map\/&map=(\d+)/); if (m) images.push(Number(m[1])); });
  await page.goto(HALL, { waitUntil: 'networkidle' });
  await loaded(page, MAP);
  const zones = async () => (await page.locator(`${MAP} [data-companion-zone]`).allInnerTexts()).map(flatten);
  check('Zonen: die meisten gemeinsamen Quests zuerst', same(await page.locator(`${MAP} [data-companion-zone]:visible`).allInnerTexts().then((l) => l.map(flatten)), ['Brachland 4', 'Orgrimmar 3', 'Mulgore 3', 'Thunder Bluff 2', 'Durotar 1']), await zones());
  check('nur das sichtbare Bild lädt', same([...new Set(images)], [1413]), images);
  const quests = async () => (await page.locator(`${PANEL} ${MAP}__quests > li`).allInnerTexts()).map(flatten);
  check('Brachland: Quests mit Charakteren, Ziel und Abgabe', same(await quests(), [
    '1 Die vergessenen Teiche Tharok Aschenfaust Zinji Knochenlied Vela Windschnitt Ziel: Brachland 45,0 / 22,5 Abgabe: Tonga Runetotem · Brachland 52,2 / 31,9',
    '2 Ebenenschreiter-Bedrohung Zinji Knochenlied Vela Windschnitt Abgabe: Sergra Darkthorn · Brachland 52,2 / 31,0',
    '3 Pilzsporen Tharok Aschenfaust Murgan Steinhuf Ziel: Brachland 54,0 / 41,0 Abgabe: Apothecary Helbrim · Brachland, an mehreren Stellen',
    '4 Von Hass zerfressen Zinji Knochenlied Vela Windschnitt Abgabe: Mankrik · Brachland 52,0 / 31,6',
    '5 Klugheitstränke Tharok Aschenfaust Ziel: Brachland 47,4 / 32,7 Abgabe: Mebok Mizzyrix · Brachland 62,4 / 37,6',
  ]), await quests());
  const pins = async (scope = PANEL) => (await page.locator(`${scope} .lootAndOrderZoneMap__pin`).evaluateAll((l) => l.map((e) => `${e.className.match(/--(\w+)/)[1]} ${[...e.querySelectorAll('a')].map((a) => a.textContent).join('+')}`)));
  check('Brachland: Markierungen, selber Ort geteilt', same(await pins(), ['goal 1', 'end 1+2+4', 'goal 3', 'goal 5', 'end 5']), await pins());
  check('Brachland: jeder Punkt am genauen Ort', await page.locator(`${PANEL} .lootAndOrderZoneMap__dot--goal`).count() === 7 && await page.locator(`${PANEL} .lootAndOrderZoneMap__dot--end`).count() === 4);
  check('Nummern haben Namen', same(await page.locator(`${PANEL} .lootAndOrderZoneMap__pin a`).evaluateAll((l) => l.map((a) => a.getAttribute('aria-label'))), ['Quest 1, Ziel', 'Quest 1, Abgabe', 'Quest 2, Abgabe', 'Quest 4, Abgabe', 'Quest 3, Ziel', 'Quest 5, Ziel', 'Quest 5, Abgabe']));
  const hint = page.locator('#companionMapCount');
  check('Hinweis zur Zahl, auch für Vorleseprogramme', /gemeinsamen Quests der Zone: Mindestens zwei Spieler/.test(await flat(hint)) && await hint.isVisible() && await page.locator(`${MAP}__zones`).getAttribute('aria-describedby') === 'companionMapCount');
  const names = await page.locator(`${MAP}__quests .lootAndOrderQuests__characters > li:not(:has(button))`).evaluateAll((l) => l.map((e) => { const icon = e.querySelector('img.lootAndOrderGameIcon'); return Boolean(icon && icon.title && icon.nextElementSibling?.matches('a')); }));
  check('Klassensymbol vor jedem Charakter', names.length > 10 && names.every(Boolean), names);
  check('Legende und Quellen', await flat(page.locator(`${PANEL} ${MAP}__legend`)) === '1 Ziel, von Spielern in Forever gesehen 1 ? Abgabe' && await flat(page.locator(`${MAP}__source`)) === 'Ortsdaten von ForeverDB.net · Karten © Blizzard Entertainment' && await page.locator(`${MAP}__source a`).getAttribute('href') === 'https://foreverdb.net', await flat(page.locator(MAP)));
  check('Listen darunter unverändert', await page.locator('.lootAndOrderGuildHall > section').count() === 4 && await page.locator('.lootAndOrderQuests').count() > 5);

  // Tastatur: Zone wechseln, weitere Zonen, Sprung zur Quest
  await page.locator(`${MAP} [data-companion-zone]`).nth(2).focus();
  await page.keyboard.press('Enter');
  await loaded(page, MAP);
  check('Zone gewechselt', same(await page.locator(`${MAP} [data-companion-zone][aria-pressed=true]`).allInnerTexts().then((l) => l.map(flatten)), ['Mulgore 3']) && await page.locator(PANEL).count() === 1 && images.includes(1412) && !images.includes(1454), images);
  check('Mulgore: ohne Karte der Abgabe steht der Beginn', same(await pins(), ['goal 1', 'end 1', 'end 2', 'start 3']) && (await quests())[2] === '3 Arikara Elite Halka Donnerhuf Murgan Steinhuf Beginn: Magatha · Mulgore 99,0 / 1,0 Abgabe: Dorn · Tausend Nadeln 53,9 / 41,5', [await pins(), await quests()]);
  await page.locator(`${MAP} .lootAndOrderMore`).focus();
  await page.keyboard.press('Enter');
  check('weitere Zonen eingeblendet', await page.locator(`${MAP} [data-companion-zone]:visible`).count() === 6 && await flat(page.locator(`${MAP} .lootAndOrderMore`)) === 'Weniger anzeigen', await flat(page.locator(`${MAP}__zones`)));
  await page.locator(`${PANEL} .lootAndOrderZoneMap__pin a`).nth(2).focus();
  await page.keyboard.press('Enter');
  await page.waitForTimeout(200);
  const target = page.locator('#companion-1412-2');
  check('Nummer führt zur Quest daneben', await target.evaluate((e) => e.matches(':target') && e.getBoundingClientRect().top >= 60 && e.getBoundingClientRect().bottom <= innerHeight));
  await target.locator('.lootAndOrderQuest').click();
  await page.waitForSelector(DIALOG);
  check('Name öffnet den gewohnten Tooltip, ohne Ziel', (await flat(page.locator(DIALOG))).includes('Mull Thunderhorn') && !/Ziel/.test(await flat(page.locator(DIALOG))) && await page.locator(`${DIALOG} .lootAndOrderQuestMap`).count() === 1, await flat(page.locator(DIALOG)));
  await page.keyboard.press('Escape');
  await page.waitForSelector(DIALOG, { state: 'detached' });

  // große Karte
  await page.locator(`${PANEL} .lootAndOrderZoneMap__open`).focus();
  await page.keyboard.press('Enter');
  await page.waitForSelector(DIALOG);
  await loaded(page, DIALOG);
  check('große Karte mit denselben Markierungen', same(await pins(DIALOG), ['goal 1', 'end 1', 'end 2', 'start 3']) && await page.locator(`${DIALOG} .lootAndOrderZoneMap__open`).count() === 0 && (await flat(page.locator(DIALOG))).includes('Mulgore'));
  await page.keyboard.press('Escape');
  await page.waitForSelector(DIALOG, { state: 'detached' });
  check('Fokus zurück auf der Karte', await page.locator(`${PANEL} .lootAndOrderZoneMap__open`).evaluate((e) => e === document.activeElement));
  await page.locator(`${PANEL} .lootAndOrderZoneMap__open`).click({ position: { x: 20, y: 200 } });
  await page.waitForSelector(DIALOG);
  await page.locator(`${DIALOG} .lootAndOrderZoneMap__pin a`).first().click();
  await page.waitForSelector(DIALOG, { state: 'detached' });
  await page.waitForTimeout(200);
  check('Nummer auf der großen Karte schließt sie und führt zur Quest', await page.locator('#companion-1412-1').evaluate((e) => e.matches(':target') && e.getBoundingClientRect().top >= 60 && e.getBoundingClientRect().bottom <= innerHeight));

  // „Nur meine“ filtert mit
  await page.goto(`${HALL}&onlyMine=1`, { waitUntil: 'networkidle' });
  const mine = await zones();
  check('nur meine Quests', same(mine, ['Brachland 4', 'Orgrimmar 3', 'Thunder Bluff 2', 'Durotar 1']), mine);

  // Beitrag
  await page.goto(url, { waitUntil: 'networkidle' });
  await show(page, page.locator(PLACE).first());
  await loaded(page, PLACE);
  const places = await page.locator(`${PLACE}__info`).evaluateAll((l) => l.map((e) => e.innerText));
  check('Mitglied: Karte statt Inhalt, wo sie geht', same(places.map(flatten), ['Steinkrallengebirge Lager 40,6 / 52,4 Auf ForeverDB.net öffnen Einstieg Bergpfad 50,9 / 52,3 Auf ForeverDB.net öffnen', 'Vorgebirge von Hillsbrad "Wagen" <> 87,3 / 49,6 Auf ForeverDB.net öffnen']), places);
  const member = await page.locator('.htmlContent').first().innerText();
  check('Mitglied: sonst der Inhalt', !member.includes('nur Text') && member.includes('Zone ohne Karte') && member.includes('falsche Angabe') && await page.locator('.htmlContent img[src*="media/"]').count() === 0, member);
  check('Links zu ForeverDB.net', same(await page.locator(`${PLACE} a`).evaluateAll((l) => l.map((a) => a.getAttribute('href'))), ['https://foreverdb.net/maps/1442?pin=40.6%2C52.4%2CLager', 'https://foreverdb.net/maps/1442?pin=50.9%2C52.3%2CEinstieg%20Bergpfad', 'https://foreverdb.net/maps/1424?pin=87.3%2C49.6%2C%22Wagen%22%20%3C%3E']));
  await page.locator(`${PLACE} .lootAndOrderZoneMap__open`).first().focus();
  await page.keyboard.press('Enter');
  await page.waitForSelector(DIALOG);
  await loaded(page, DIALOG);
  check('Beitrag: große Karte', await page.locator(`${DIALOG} .lootAndOrderZoneMap__spot`).count() === 2 && await page.locator(`${DIALOG} .lootAndOrderZoneMap__label`).count() === 2);
  await context.close();

  // 3) Breiten und Stile
  for (const [style, styleID] of Object.entries(styles)) {
    setStyle(styleID);
    await Promise.all([390, 768, 1024, 1440, 1920].map(async (width) => {
      const suffix = `${style === 'Core' ? 'core' : 'lo'}-${width}`;
      const own = await newContext(width, { storageState, hasTouch: width <= 768 });
      const view = watch(await own.newPage());
      for (const [name, address, scope, large] of [['Gefährten', HALL, MAP, `${PANEL}`], ['Beitrag', url, PLACE, PLACE]]) {
        const label = `${style} ${width} px, ${name}`;
        await view.goto(address, { waitUntil: 'networkidle' });
        await show(view, view.locator(scope).first());
        await loaded(view, scope);
        check(`${label}: kein seitliches Scrollen`, await view.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
        const maps = view.locator(`${scope} .lootAndOrderZoneMap:visible`);
        const problems = (await maps.evaluateAll((l, f) => l.map((map) => eval(`(${f})`)(map)), geometry.toString())).flat();
        check(`${label}: Karte und Markierungen`, problems.length === 0, problems);
        const ratio = await view.locator(scope).first().evaluate(labels);
        check(`${label}: Nummern und Beschriftung auf der Karte lesbar`, ratio >= 4.5, ratio);
        check(`${label}: läuft nicht über`, await view.locator(scope).first().evaluate((e) => [e, ...e.querySelectorAll('div, li, p, ul, ol')].filter((n) => n.checkVisibility()).every((n) => n.scrollWidth <= n.clientWidth + 1)));
        if (name === 'Gefährten') {
          // Badge mit der Zahl: gegen den Knopf bzw. dessen Hintergrund mindestens 3 : 1, die Zahl darauf 4,5 : 1
          const badges = await view.locator(`${MAP} [data-companion-zone]:visible`).evaluateAll((l) => l.map((button) => {
            const light = (c) => { const v = c.match(/[\d.]+/g).map(Number); return v[3] === 0 ? null : v.slice(0, 3).map((x) => x / 255).map((x) => (x <= 0.04045 ? x / 12.92 : ((x + 0.055) / 1.055) ** 2.4)).reduce((sum, x, i) => sum + x * [0.2126, 0.7152, 0.0722][i], 0); };
            const ratio = (a, b) => (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
            const badge = getComputedStyle(button.querySelector('.lootAndOrderCompanionMap__badge'));
            const own = light(badge.backgroundColor);
            // unausgewählt durchsichtig: Pergament (rund #d9bf94) bzw. Weiß im Core, hier der dunklere der beiden
            return { active: button.getAttribute('aria-pressed'), text: ratio(light(badge.color), own), button: ratio(own, light(getComputedStyle(button).backgroundColor) ?? 0.54) };
          }));
          check(`${label}: Badge hebt sich vom Knopf ab`, badges.length === 5 && badges.filter((b) => b.active === 'true').length === 1 && badges.every((b) => b.text >= 4.5 && b.button >= 3), badges);
        }
        await axe(view, label, scope);
        await contrast(view, label, name === 'Beitrag' ? `${PLACE}__info` : `${PANEL} ${MAP}__quests`);
        if (name === 'Gefährten') {
          await contrast(view, `${label}, Legende`, `${PANEL} ${MAP}__legend`);
          const small = await view.locator(`${scope} :is(a, button):visible`).evaluateAll((l) => l.filter((e) => e.getBoundingClientRect().height < 23.9 && !e.closest(`p:not([class]), .lootAndOrderCompanionMap__source`)).map((e) => e.textContent));
          check(`${label}: Ziele mindestens 24 px`, small.length === 0, small);
        }
        await shot(view.locator(scope).first(), `karte-${name === 'Beitrag' ? 'beitrag' : 'gefaehrten'}-${suffix}`);
        await view.locator(`${large} .lootAndOrderZoneMap__open`).first().click({ position: { x: 20, y: 60 } });
        await view.waitForSelector(DIALOG);
        await loaded(view, DIALOG);
        await view.waitForTimeout(150);
        const box = await view.locator(DIALOG).boundingBox();
        check(`${label}: große Karte passt ins Fenster`, box.x >= 0 && box.x + box.width <= width && box.y >= 0 && box.y + box.height <= 900, box);
        const hidden = await view.locator(`${DIALOG} .lootAndOrderZoneMap`).evaluate((e) => { let max = 0; for (let n = e.parentElement; n; n = n.parentElement) if (/auto|scroll/.test(getComputedStyle(n).overflowY) && n.closest('dialog')) max = Math.max(max, n.scrollHeight - n.clientHeight, n.scrollWidth - n.clientWidth); return max; });
        check(`${label}: große Karte ohne Scrollen`, hidden <= 1, hidden);
        const largeProblems = await view.locator(`${DIALOG} .lootAndOrderZoneMap`).evaluate(geometry);
        check(`${label}: große Karte und Markierungen`, largeProblems.length === 0, largeProblems);
        await axe(view, `${label}, große Karte`, `${DIALOG} .lootAndOrderZoneMap`);
        await shot(view, `karte-gross-${name === 'Beitrag' ? 'beitrag' : 'gefaehrten'}-${suffix}`);
        await view.keyboard.press('Escape');
      }
      await own.close();
    }));
  }
  setStyle(styles['Loot & Order']);

  // 4) Bearbeiten im ACP: Der Editor zeigt den Befehl als Text, Speichern ändert nichts
  const stored = () => sql(`SELECT content FROM wcf1_article_content WHERE articleID = ${Number(articleID)}`);
  const before = stored();
  const admin = await newContext(1440);
  const acp = watch(await admin.newPage());
  await acpLogin(acp, BASE);
  await acp.goto(`${BASE}/acp/index.php?article-edit/${articleID}/`);
  await acp.waitForSelector('.ck-editor__editable');
  await acp.waitForSelector('#content form .xsrfTokenInputHandled', { state: 'attached' });
  const editor = await flat(acp.locator('.ck-editor__editable').first());
  check('Editor zeigt den Befehl', editor.includes("[karte='1442','40.6/52.4 Lager; 50.9/52.3 Einstieg Bergpfad']") && editor.includes('[/karte]'), editor);
  await Promise.all([acp.waitForNavigation(), acp.locator('#content .formSubmit input[type=submit]').click()]);
  check('Speichern im Editor ändert nichts', stored() === before, [before, stored()]);

  // 5) Einstellung aus, dann ohne Karten
  const option = (value) => php('-r', 'chdir($argv[1]); require $argv[1] . "/global.php"; wcf\\data\\option\\OptionEditor::import(["lootandorder_quest_maps" => $argv[2]]);', WSC, value);
  context = await newContext(1440, { storageState });
  page = watch(await context.newPage());
  const without = async (label) => {
    await page.goto(url, { waitUntil: 'networkidle' });
    check(`${label}: Beitrag zeigt den Inhalt`, await page.locator(PLACE).count() === 0 && (await page.locator('.htmlContent').first().innerText()).includes('nur Text'));
    await page.goto(HALL, { waitUntil: 'networkidle' });
    check(`${label}: Reiter wie bisher`, await page.locator(MAP).count() === 0 && await page.locator('.lootAndOrderGuildHall > section').count() === 3);
  };
  option('0');
  await without('Einstellung aus');
  option('1');
  sql('DELETE FROM wcf1_lootandorder_quest_map');
  await without('keine Karten');

  check('keine JavaScript-Fehler', errors.length === 0, errors);
  await browser.close();
  console.log(`companion-map-local: ${passed} ok, ${failed} failed`);
  process.exit(failed ? 1 : 0);
})().catch((error) => {
  console.error(error);
  process.exit(1);
});
