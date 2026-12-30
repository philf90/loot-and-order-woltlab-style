'use strict';
// Raid-Bereitschaft (ab Roster 0.39.0, Farben ab Stil 1.1.12) im Browser auf einer LOKALEN Testinstanz: Reiter „Raid“, Kachel im Überblick,
// Block „Raid-Vorbereitung“ der Armory-Seite, Rechte, Leerzustand, Schalter. 390 bis 1920 px im Stil „Loot & Order“ und im Core-Stil.
//   sudo -E node tests/roster/raid-readiness-local.cjs /var/www/wsc
// Legt die Testdaten selbst an (scripts/testenv/seed-guild-hall.php, seed-raid.php) und schreibt direkt in die Datenbank (mysql, als root). Der
// Browser erreicht nur localhost. E2E_SHOTS=<Ordner> legt Bildschirmfotos ab.
const { execFileSync } = require('child_process');
const path = require('path');
const { chromium } = require('playwright');
const { acpLogin } = require('../../scripts/testenv/acp-login.cjs');
const { accessibility } = require('./accessibility.cjs');

const WSC = process.argv[2] || '/var/www/wsc';
const BASE = 'http://localhost';
const PASSWORD = 'e2e-Kennwort-1';
const SHOTS = process.env.E2E_SHOTS;
const WIDTHS = [1920, 1440, 1201, 1200, 1024, 769, 768, 390];
const sql = (query) => execFileSync('mysql', ['wsc', '-N', '-B', '--default-character-set=utf8mb4', '-e', query], { encoding: 'utf8' }).trim();
const seed = (script, ...args) => execFileSync('runuser', ['-u', 'www-data', '--', 'php', path.join(__dirname, `../../scripts/testenv/${script}.php`), WSC, ...args], { encoding: 'utf8' });
let passed = 0;
let failed = 0;
function check(name, ok, detail = '') {
  ok ? passed++ : failed++;
  console.log(`${ok ? 'ok  ' : 'FAIL'} ${name}${ok ? '' : ` ${JSON.stringify(detail)}`}`);
}
const { axe, contrast } = accessibility(check);
const same = (a, b) => JSON.stringify(a) === JSON.stringify(b);
const RAID = 'loot-and-order-guild-hall-raid/';
const HALL = 'loot-and-order-guild-hall/';
const PANEL = '.lootAndOrderArmory__panel--readiness';

const inspect = () => {
  const text = (el) => el.innerText.replace(/\s+/g, ' ').trim();
  const width = document.documentElement.clientWidth;
  const visible = (el) => el.checkVisibility();
  const root = document.querySelector('.lootAndOrderReadiness');
  const panels = [...document.querySelectorAll('.lootAndOrderReadiness > .lootAndOrderArmory__panel, .lootAndOrderArmory__panel--readiness')];
  return {
    titles: panels.map((el) => text(el.querySelector('h2'))),
    parchment: panels.every((el) => getComputedStyle(el).backgroundImage.includes('parchment-light.webp')),
    rows: [...root.querySelectorAll('.lootAndOrderReadiness__table')].map((table) => [...table.querySelectorAll('tbody tr')].map(text)),
    bars: [...root.querySelectorAll('.lootAndOrderReadiness__bar')].map((bar) => [...bar.children].map((part) => Math.round((part.firstElementChild.getBoundingClientRect().width / part.getBoundingClientRect().width) * 100))),
    companions: [...root.querySelectorAll('.lootAndOrderReadiness__companions > li')].map(text),
    scroll: document.documentElement.scrollWidth > width,
    outside: [...root.querySelectorAll('*')].filter((el) => visible(el) && el.getBoundingClientRect().right > width + 0.5).map((el) => el.className),
    // Ziele nach WCAG 2.2 (2.5.8): mindestens 24 px hoch
    small: [...root.querySelectorAll('a, button, summary')].filter((el) => visible(el) && el.getBoundingClientRect().height < 23.9).map(text),
    stages: [...root.querySelectorAll('.lootAndOrderReadiness__stage')].map((s) => [text([...s.querySelectorAll('h3, summary')].find(visible)), visible(s.querySelector('ol'))]),
    columns: new Set([...root.querySelectorAll('.lootAndOrderReadiness__stage')].map((s) => Math.round(s.getBoundingClientRect().left))).size,
    steps: [...root.querySelectorAll('.lootAndOrderReadiness__step')].map((s) => s.className.split('--')[1]),
    facts: [...root.querySelectorAll('.lootAndOrderReadiness__facts > div')].map(text),
  };
};

(async () => {
  const { characters } = JSON.parse(seed('seed-guild-hall', PASSWORD));
  seed('seed-raid', 'none');
  const styles = { 'Loot & Order': sql('SELECT styleID FROM wcf1_style WHERE isDefault = 1'), Core: sql('SELECT MIN(styleID) FROM wcf1_style WHERE isDefault = 0') };
  // Gäste sehen die Armory-Seite nur, wenn „Jeder“ das Roster sehen darf (wie auf der Zielseite)
  sql("UPDATE wcf1_user_group_option_value SET optionValue = 1 WHERE groupID = 1 AND optionID = (SELECT optionID FROM wcf1_user_group_option WHERE optionName = 'user.lootandorder.canViewRoster')");
  execFileSync('bash', ['-c', `rm -f ${WSC}/cache/cache.*`]);
  const browser = await chromium.launch({ args: ['--no-proxy-server', '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE localhost'] });
  const errors = [];
  const states = { guest: undefined };
  for (const [key, name] of [['member', 'HallMember'], ['user', 'HallUser'], ['admin', '']]) {
    const context = await browser.newContext({ locale: 'de-DE' });
    const page = await context.newPage();
    if (key === 'admin') {
      await acpLogin(page, BASE);
    } else {
      await page.goto(`${BASE}/index.php?login/`);
      await page.fill('input[name=username]', name);
      await page.fill('input[name=password]', PASSWORD);
      await Promise.all([page.waitForNavigation(), page.locator('input[name=password]').press('Enter')]);
    }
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
  const shot = async (page, name, selector = '#main') => { if (SHOTS) await page.locator(selector).first().screenshot({ path: `${SHOTS}/${name}.png` }); };
  const flat = async (locator) => (await locator.innerText()).replace(/\s+/g, ' ').trim();
  const armory = (name) => `loot-and-order-character/${characters[name]}/`;

  // 1) Leerzustand: niemand hat Stufe 55
  let page = await open('admin', RAID, 390);
  let p = await page.evaluate(inspect);
  const empty = 'Noch kein Charakter der Gilde hat Stufe 55. Vorher lässt sich die Questreihe für das Drachenfeueramulett nicht beginnen. Am nächsten dran: Borok Staubwind Hexenmeister, Stufe 30 Ysra Nachtfunke Magier, Stufe 25 Tharok Aschenfaust Krieger, Stufe 24';
  check('leer: nur eine Tafel mit den drei Höchsten', same(p.titles, ['Einstimmung für Onyxias Hort']) && (await flat(page.locator('.lootAndOrderReadiness section'))).endsWith(empty), [p.titles, await flat(page.locator('.lootAndOrderReadiness section'))]);
  check('leer: kein seitliches Scrollen', !p.scroll && !p.outside.length, p.outside);
  await axe(page, 'leer', '.lootAndOrderReadiness');
  await shot(page, 'leer-390');
  await page.context().close();
  page = await open('member', HALL);
  check('leer: Kachel ganz unten', (await flat(page.locator('.lootAndOrderHallTile').last())) === `Raid ${empty} Zur Raid-Bereitschaft`, await flat(page.locator('.lootAndOrderHallTile').last()));
  await shot(page, 'kachel-leer', '.lootAndOrderHallTile--wide:last-of-type');
  await page.context().close();
  seed('seed-raid');

  // 2) Rechte
  for (const who of ['guest', 'user']) {
    page = await open(who, RAID, 1440, 403);
    await page.context().close();
  }
  page = await open('member', RAID);
  p = await page.evaluate(inspect);
  check('Mitglied: keine Ausrüstung, auch nicht im Quelltext', same(p.titles, ['Einstimmung für Onyxias Hort', 'Gemeinsam weiter']) && !/Haltbarkeit|Feuerresistenz|Reparieren/.test(await page.content()), p.titles);
  await page.context().close();

  // 3) Inhalt aus Sicht der Raidleitung
  page = await open('admin', RAID);
  p = await page.evaluate(inspect);
  const skull = (name) => `Die Prüfung der Schädel, ${name}`;
  check('Einstimmung: Reihenfolge, Zahl und nächster Schritt', same(p.rows[0], [
    'Ysra Nachtfunke Magier, Stufe 60 15 / 15 Eingestimmt',
    `Tharok Aschenfaust Krieger, Stufe 60 10 / 15 ${skull('Scryer')} ${skull('Chronalis')}`,
    `Vela Windschnitt Jäger, Stufe 58 9 / 15 ${skull('Scryer')} ${skull('Somnus')} ${skull('Chronalis')}`,
    'Murgan Steinhuf Schamane, Stufe 60 4 / 15 Was der Wind erzählt',
    'Zinji Knochenlied Priester, Stufe 57 2 / 15 Eitriggs Weisheit',
    'Borok Staubwind Hexenmeister, Stufe 55 0 / 15 Blut und Donner',
    'Halka Donnerhuf Druide, Stufe 56 keine Angabe',
  ]), p.rows[0]);
  check('Einstimmung: Balken je Etappe', same(p.bars.slice(0, 3), [[100, 100, 100, 100], [100, 100, 40, 0], [100, 100, 20, 0]]), p.bars);
  check('Einstimmung: 1 von 6', /^1 von 6 Charakteren ab Stufe 55 ist eingestimmt$/i.test(await flat(page.locator('.lootAndOrderReadiness__count'))), await flat(page.locator('.lootAndOrderReadiness__count')));
  const place = 'Schlachtzug-Quest · Marschen von Dustwallow';
  check('Gemeinsam weiter', same(p.companions, [`${skull('Scryer')} ${place} ${skull('Chronalis')} ${place} Tharok Aschenfaust Vela Windschnitt`]), p.companions);
  check('Ausrüstung: Hinweise je Charakter', p.rows[1].length === 7
    && p.rows[1][0].startsWith('Ysra Nachtfunke Magier, Stufe 60 8 von 8 keine 96 % 85')
    && p.rows[1][1].startsWith('Tharok Aschenfaust Krieger, Stufe 60 7 von 8 Es fehlt: Umhang keine 85 % 48')
    && p.rows[1][2].startsWith('Vela Windschnitt Jäger, Stufe 58 6 von 8 Es fehlt: Handgelenke, Waffe 2. Ring 67 % Reparieren (Füße: 0 %) 22')
    && p.rows[1][4].startsWith('Zinji Knochenlied Priester, Stufe 57 0 von 7 Es fehlt: Brust, Beine, Hände, Füße, Handgelenke, Umhang, Waffe 2. Schmuckstück, Schildhand 29 % Reparieren (Hände: 12 %) 10')
    && p.rows[1][6].startsWith('Halka Donnerhuf Druide, Stufe 56 7 von 8 Es fehlt: Brust Relikt 100 % 0'), p.rows[1]);
  check('Ausrüstung: veraltet ab sieben Tagen', same(p.rows[1].map((r) => r.endsWith('veraltet')), [false, false, false, false, false, true, true]), p.rows[1]);
  // Questlink per Tastatur
  await page.locator('.lootAndOrderReadiness .lootAndOrderQuest').first().focus();
  await page.keyboard.press('Enter');
  await page.waitForTimeout(400);
  check('Questlink: Eingabetaste öffnet die Angaben', await page.getByText('Schlachtzug-Quest').locator('visible=true').count() > 2, await page.getByText('Schlachtzug-Quest').locator('visible=true').count());
  await page.context().close();
  page = await open('member', HALL);
  check('Kachel mit Zahl, für alle ohne Ausrüstung', /^Raid Einstimmung für Onyxias Hort 1 von 6 Charakteren ab Stufe 55 ist eingestimmt Zur Raid-Bereitschaft$/i.test(await flat(page.locator('.lootAndOrderHallTile').last())), await flat(page.locator('.lootAndOrderHallTile').last()));
  await axe(page, 'Kachel', '.lootAndOrderGuildHall');
  await shot(page, 'halle-1440');
  await page.context().close();

  // 4) Rechte auf der Armory-Seite; Tharok gehört HallMember, Ysra niemandem
  for (const [who, name, blocks, facts] of [['guest', 'Ysra', 0, 0], ['user', 'Ysra', 0, 0], ['member', 'Ysra', 1, 0], ['member', 'Tharok', 1, 4], ['admin', 'Ysra', 1, 4], ['admin', 'Ragna', 0, 0]]) {
    page = await open(who, armory(name));
    const html = await page.content();
    check(`Armory ${name} als ${who}: Block ${blocks}, Ausrüstung ${facts ? 'ja' : 'nein'}`, await page.locator(PANEL).count() === blocks
      && await page.locator('.lootAndOrderReadiness__facts > div').count() === facts && html.includes('Zusätzlich möglich') === (who === 'member' && facts > 0) && (facts > 0 || !html.includes('Dazu kommen Buffs')));
    if (facts) check(`Armory ${name} als ${who}: wer es sieht`, (await flat(page.locator('.lootAndOrderReadiness__gearFacts > p'))).includes(who === 'admin' ? 'sehen nur der Spieler und die Raidleitung' : 'siehst nur du und die Raidleitung'));
    await page.context().close();
  }

  // 5) Darstellung je Breite und Stil
  const checkWidth = async (style, width) => {
    const label = `${style} ${width} px`;
    const phone = width <= 768;
    const [hall, own] = await Promise.all([open('admin', RAID, width), open('member', armory('Tharok'), width)]);
    let r = await hall.evaluate(inspect);
    check(`Reiter ${label}: drei Tafeln, nichts ragt hinaus, Ziele ≥ 24 px`, r.titles.length === 3 && !r.scroll && !r.outside.length && !r.small.length, [r.titles, r.scroll, r.outside, r.small]);
    if (style !== 'Core') check(`Reiter ${label}: Pergament`, r.parchment);
    const labels = await hall.evaluate(() => getComputedStyle(document.querySelector('td[data-label]'), '::before').content);
    check(`Reiter ${label}: Beschriftung ${phone ? 'je Feld' : 'im Tabellenkopf'}`, phone ? labels === '"Verzaubert"' : labels === 'none', labels);
    r = await own.evaluate(inspect);
    const titles = ['Blackrockspitze 4 / 4', 'Rexxars Auftrag 4 / 4', 'Die Prüfung der Drachen 2 / 5', 'Das Amulett 0 / 2'];
    check(`Armory ${label}: Etappen, ${phone ? 'nur die laufende offen' : 'alle offen'}`, same(r.stages, titles.map((t, i) => [t, !phone || i === 2])) && r.columns === (phone ? 1 : width <= 1200 ? 2 : 4), [r.stages, r.columns]);
    check(`Armory ${label}: nichts ragt hinaus, Ziele ≥ 24 px`, !r.scroll && !r.outside.length && !r.small.length, [r.scroll, r.outside, r.small]);
    if (width === 1440) {
      check(`Armory ${label}: Schritte`, same(r.steps, [...Array(9).fill('done'), 'next', 'done', 'next', 'open', 'open', 'open']), r.steps);
      check(`Armory ${label}: Ausrüstung`, same(r.facts, ['Verzaubert 7 von 8 Es fehlt: Umhang Zusätzlich möglich: Kopf, Schultern, Hals, Distanzwaffe', 'Leere Plätze 0', 'Haltbarkeit 85 % Am niedrigsten: Beine, 61 %', 'Feuerresistenz 48 Dazu kommen Buffs und Tränke.']), r.facts);
    }
    if ([1440, 390].includes(width)) {
      for (const [page_, name, selector] of [[hall, 'Reiter', '.lootAndOrderReadiness'], [own, 'Armory', PANEL]]) {
        await axe(page_, `${name} ${label}`, selector);
        if (style !== 'Core') {
          const panels = name === 'Armory' ? [PANEL] : [1, 2, 3].map((n) => `.lootAndOrderReadiness > section:nth-of-type(${n})`);
          for (const panel of panels) await contrast(page_, `${name} ${label} ${panel.slice(-15)}`, panel);
        }
        await shot(page_, `${name.toLowerCase()}-${style === 'Core' ? 'core' : 'lo'}-${width}`, name === 'Armory' ? PANEL : '#main');
      }
    }
    if (width === 390) {
      const summary = own.locator(`${PANEL} summary`).first();
      await summary.focus();
      check(`Armory ${label}: Fokus sichtbar`, await summary.evaluate((el) => { const s = getComputedStyle(el); return s.outlineStyle !== 'none' && parseFloat(s.outlineWidth) > 0; }));
      await own.keyboard.press('Enter');
      check(`Armory ${label}: Eingabetaste öffnet die Etappe`, same((await own.evaluate(inspect)).stages.map((s) => s[1]), [true, false, true, false]));
      await axe(own, `Armory ${label}, geöffnet`, PANEL);
    }
    await Promise.all([hall.context().close(), own.context().close()]);
  };
  for (const [style, styleID] of Object.entries(styles)) {
    sql(`UPDATE wcf1_user SET styleID = ${styleID} WHERE username = 'HallMember' OR userID = 1`);
    // erst ein einzelner Aufruf: Fehlt das CSS des Stils, schreibt es der Core (StyleCompiler::writeCss(), 6.2.9) direkt in die Zieldatei. Bei
    // gleichzeitigen Aufrufen ist sie kurz leer, eine Seite stünde dann ohne CSS da (2026-12-30 gemessen: 6 von 6 Durchgängen, einzeln 0 von 6)
    await (await open('admin', RAID)).context().close();
    for (let i = 0; i < WIDTHS.length; i += 2) await Promise.all(WIDTHS.slice(i, i + 2).map((width) => checkWidth(style, width)));
  }
  sql(`UPDATE wcf1_user SET styleID = ${styles['Loot & Order']} WHERE username = 'HallMember' OR userID = 1`);

  // 6) Schalter unter „Meine Charaktere“: löscht die Einstimmung; Besitzer und Raidleitung sehen „keine Angabe“, die Ausrüstung bleibt
  const edit = `loot-and-order-character-edit/${characters.Tharok}/`;
  const stored = () => Number(sql(`SELECT COUNT(*) FROM wcf1_lootandorder_character_attunement WHERE characterID = ${characters.Tharok}`));
  page = await open('member', edit, 390);
  check('Schalter: beschriftet', await page.getByText('Quests und Einstimmung in der Gildenhalle zeigen').count() === 1 && await page.locator('input[name=showQuests][value="1"]').isChecked() && stored() === 2);
  await page.locator('label[for="showQuests_no"]').click();
  await Promise.all([page.waitForNavigation(), page.locator('#main .formSubmit input[type=submit], #main .formSubmit button[type=submit]').first().click()]);
  check('Schalter: Fortschritt gelöscht', stored() === 0, stored());
  await page.goto(`${BASE}/index.php?${armory('Tharok')}`, { waitUntil: 'networkidle' });
  check('Schalter: Besitzer sieht den Hinweis und die Ausrüstung', /noch keine Angabe\. Die Quests dieses Charakters sind .* verborgen\./.test(await flat(page.locator(PANEL))) && await page.locator('.lootAndOrderReadiness__facts > div').count() === 4, await flat(page.locator(PANEL)));
  await page.context().close();
  page = await open('admin', RAID);
  p = await page.evaluate(inspect);
  check('Schalter: Raidleitung sieht „keine Angabe“', p.rows[0].some((r) => r.startsWith('Tharok Aschenfaust Krieger, Stufe 60 keine Angabe Die Quests dieses Charakters')) && p.rows[1].length === 7 && p.companions.length === 0, [p.rows[0], p.companions]);
  await page.context().close();

  // 7) nur verborgene oder noch nicht abgerufene Charaktere ab Stufe 55: weder „noch kein Charakter“ noch „0 von 0“
  sql(`UPDATE wcf1_lootandorder_character SET level = 54 WHERE name NOT IN ('Tharok', 'Halka')`);
  for (const [label, prepare] of [['nicht abgerufen', 'SELECT 1'], ['verborgen', "UPDATE wcf1_lootandorder_character SET level = 54 WHERE name = 'Halka'"]]) {
    sql(prepare);
    page = await open('member', HALL);
    check(`Kachel, nur ${label}`, (await flat(page.locator('.lootAndOrderHallTile').last())).endsWith('Zur Einstimmung für Onyxias Hort gibt es noch keine Angabe. Zur Raid-Bereitschaft'), await flat(page.locator('.lootAndOrderHallTile').last()));
    await page.context().close();
  }

  check('keine Skriptfehler', errors.length === 0, errors);
  await browser.close();
  console.log(`raid-readiness-local: ${passed} passed, ${failed} failed`);
  process.exit(failed ? 1 : 0);
})().catch((e) => { console.error(e); process.exit(1); });
