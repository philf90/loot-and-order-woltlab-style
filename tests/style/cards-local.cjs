'use strict';
// Kartenansicht der Tabellen bis 768 px (src/scss/_cards.scss, Roster 0.24.0, Bewerbungen 0.6.0) auf einer LOKALEN
// Testinstanz mit den Testdaten aus scripts/testenv/seed-character-recipes.php und tests/raids/seed-local.php:
//   sudo -E node tests/style/cards-local.cjs
// Schreibt auf der Instanz direkt in die Datenbank (mysql, als root). Der Browser erreicht nur localhost.
const { execFileSync } = require('child_process');
const { chromium } = require('playwright');
const { acpLogin } = require('../../scripts/testenv/acp-login.cjs');

const BASE = 'http://localhost';
const sql = (query) => execFileSync('mysql', ['wsc', '-N', '-B', '-e', query], { encoding: 'utf8' }).trim();
const VIEWS = {
  roster: { path: 'loot-and-order-roster', wanted: ['name', 'level', 'classID', 'raceID', 'role', 'guildRank', 'userID', 'lastLogin'] },
  berufe: { path: 'loot-and-order-profession-list', wanted: ['professionID', 'characterName', 'skill', 'isPrimary', 'userID'] },
  rezepte: { path: 'loot-and-order-recipe-list', wanted: ['name', 'craftedItemName', 'professionID', 'knownBy'], hidden: ['knownCount'] },
  bewerbungen: { path: 'loot-and-order-application-list', wanted: ['time', 'characterName', 'classID', 'level', 'roles', 'status', 'lastActivity'], dark: true },
};
// $lo-parchment-ink; Pergament ab Stil 1.1.10 (src/scss/_workbench.scss), Bewerbungen bleiben dunkel
const INK = 'rgb(30, 14, 10)';
let failed = 0;
let passed = 0;
function check(name, ok, detail = '') {
  ok ? passed++ : failed++;
  console.log(`${ok ? 'ok  ' : 'FAIL'} ${name}${ok ? '' : ` ${JSON.stringify(detail)}`}`);
}

// Zustand der Tabelle: Karten?, Felder der ersten vollständigen Zeile, Überstand, Zielhöhen
const inspect = () => {
  const table = document.querySelector('.gridView__table');
  const width = document.documentElement.clientWidth;
  const ids = [...table.tHead.rows[0].cells].map((th) => th.dataset.id);
  const rows = [...table.tBodies[0].rows];
  const shown = (el) => el.getClientRects().length > 0 && el.getBoundingClientRect().width > 0;
  const visible = {};
  const label = {};
  for (const row of rows) {
    [...row.cells].forEach((td, i) => {
      if (!shown(td)) return;
      visible[ids[i]] = true;
      const marker = td.querySelector('.lootAndOrderCard__label');
      const content = marker ? getComputedStyle(marker, '::before').content : 'none';
      if (content !== 'none') label[ids[i]] = content;
    });
  }
  const over = [...table.querySelectorAll('*')].filter((el) => shown(el) && el.getBoundingClientRect().right > width).map((el) => el.className || el.tagName);
  // Zeilenverweis (Bewerbungen): Ziel ist über ::before die ganze Zelle
  const small = [...table.querySelectorAll('tbody a, thead button')].filter(shown)
    .map((el) => (el.matches('.gridView__rowLink, .gridView__headerColumn__button') ? el.closest('td, th') : el))
    .filter((el) => el.getBoundingClientRect().height < 23.99).map((el) => `${el.className} ${el.innerText.trim()} ${el.getBoundingClientRect().height}`);
  // Beschriftung (::before, absolut links) und Wert dürfen sich nicht überlagern: Der Wert beginnt rechts der Beschriftung
  const overlap = [...table.querySelectorAll('td.lootAndOrderCard__column--field')].filter(shown).filter((td) => {
    const marker = td.querySelector('.lootAndOrderCard__label');
    if (!marker || getComputedStyle(marker, '::before').content === 'none') return false; // breite Tabelle, leeres Feld
    const probe = document.createElement('span');
    const style = getComputedStyle(marker, '::before');
    probe.textContent = marker.dataset.label;
    probe.style.cssText = `position:absolute;visibility:hidden;white-space:nowrap;font:${style.font}`;
    document.body.append(probe);
    const wide = probe.getBoundingClientRect().width;
    probe.remove();
    return parseFloat(getComputedStyle(td).paddingLeft) < wide;
  }).map((td) => td.innerText.trim());
  const surface = getComputedStyle(rows[0]);
  // Datumsangaben des Core stehen im Shadow-DOM, innerText ist dort leer
  return {
    cards: getComputedStyle(rows[0]).display === 'flex',
    scroll: table.parentElement.scrollWidth > table.parentElement.clientWidth || document.documentElement.scrollWidth > width,
    visible: Object.keys(visible), label, over, small, overlap,
    parchment: rows.every((row) => /parchment-light/.test(getComputedStyle(row).backgroundImage)), ink: surface.color,
    emptyShown: rows.flatMap((row) => [...row.cells]).filter((td) => shown(td) && !td.innerText.trim() && !td.querySelector('img, svg, fa-icon, woltlab-core-date-time')).length,
    sortBar: getComputedStyle(table.tHead.rows[0], '::before').content,
    titles: rows.map((row) => row.querySelector('.gridView__column--title').innerText.trim()),
  };
};
const same = (a, b) => JSON.stringify([...a].sort()) === JSON.stringify([...b].sort());

(async () => {
  sql(`UPDATE wcf1_lootandorder_character SET lastLogin = UNIX_TIMESTAMP() - characterID * 90000;
    INSERT IGNORE INTO wcf1_lootandorder_character_to_user (characterID, userID, verification, isMain, time)
      SELECT characterID, 1, 'officer', 0, UNIX_TIMESTAMP() FROM wcf1_lootandorder_character WHERE characterID = 1;
    DELETE FROM wcf1_lootandorder_application;
    INSERT INTO wcf1_lootandorder_application (applicationID, status, accessTokenHash, accountHash, region, characterName, level, classID,
      raceID, characterUpdated, roles, playDays, experience, motivation, time, lastActivity) VALUES
      (1, 'new', 'a1', 'b1', 'eu', 'Bewerbereins', 42, 3, 2, UNIX_TIMESTAMP(), 'damage', 'mon', 'x', 'x', UNIX_TIMESTAMP() - 7200, UNIX_TIMESTAMP() - 7200),
      (2, 'review', 'a2', 'b2', 'eu', 'Bewerberzwei', 0, 0, 0, UNIX_TIMESTAMP(), 'healer,damage', 'mon', 'x', 'x', UNIX_TIMESTAMP() - 180000, UNIX_TIMESTAMP() - 90000);`);
  const browser = await chromium.launch({ args: ['--no-proxy-server', '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE localhost'] });
  const loginContext = await browser.newContext({ locale: 'de-DE' });
  await acpLogin(await loginContext.newPage(), BASE);
  const storageState = await loginContext.storageState();
  const errors = [];
  const open = async (path, width) => {
    const context = await browser.newContext({ locale: 'de-DE', viewport: { width, height: 900 }, storageState });
    const page = await context.newPage();
    page.on('pageerror', (e) => errors.push(e.message));
    const response = await page.goto(`${BASE}/index.php?${path}/`, { waitUntil: 'networkidle' });
    if (response.status() !== 200) throw new Error(`${path}: HTTP ${response.status()}`);
    return page;
  };

  await Promise.all(Object.entries(VIEWS).map(async ([name, view]) => {
    const page = await open(view.path, 390);
    for (const width of [390, 320, 768]) {
      await page.setViewportSize({ width, height: 900 });
      const state = await page.evaluate(inspect);
      check(`${name} ${width} px: Karten, alle Felder sichtbar, nichts außerhalb`,
        state.cards && !state.scroll && state.over.length === 0 && same(state.visible, view.wanted), state);
      check(`${name} ${width} px: Beschriftung und Wert überlagern sich nicht`, state.overlap.length === 0, state.overlap.slice(0, 4));
      check(`${name} ${width} px: ${view.dark ? 'dunkle Karten' : 'Karten auf Pergament mit dunkler Schrift'}`,
        view.dark ? !state.parchment : state.parchment && state.ink === INK, [state.parchment, state.ink]);
      check(`${name} ${width} px: Ziele ≥ 24 px, keine leeren Felder`, state.small.length === 0 && state.emptyShown === 0, [state.small.slice(0, 4), state.emptyShown]);
    }
    await page.setViewportSize({ width: 769, height: 900 });
    const wide = await page.evaluate(inspect);
    check(`${name} 769 px: Tabelle ohne Beschriftung`, !wide.cards && Object.keys(wide.label).length === 0 && same(wide.visible, [...view.wanted, ...(view.hidden || [])]), wide.visible);

    check(`${name} 769 px: ${view.dark ? 'dunkle Tabelle' : 'Zeilen auf Pergament'}`, view.dark ? !wide.parchment : wide.parchment && wide.ink === INK, [wide.parchment, wide.ink]);

    // PC: Die Markierungen dürfen Maße und Text nicht verändern
    await page.setViewportSize({ width: 1440, height: 900 });
    const boxes = () => page.evaluate(() => [...document.querySelectorAll('.gridView__table th, .gridView__table td')]
      .map((el) => { const r = el.getBoundingClientRect(); return [r.x, r.y, r.width, r.height, el.innerText]; }));
    const before = JSON.stringify(await boxes());
    const markers = await page.evaluate(() => {
      const found = document.querySelectorAll('.lootAndOrderCard__label');
      found.forEach((el) => el.remove());
      return found.length;
    });
    check(`${name} 1440 px: Tabelle mit und ohne Markierung gleich`, markers > 0 && before === JSON.stringify(await boxes()), markers);
    await page.context().close();
  }));

  // Sortieren über die Leiste, auch mit der Tastatur; die Zeilen werden nachgeladen
  let page = await open(VIEWS.roster.path, 390);
  const sortBy = async (id, act) => {
    const reloaded = page.waitForResponse((r) => /grid-views/.test(r.url()));
    await act(page.locator(`th[data-id="${id}"] button`));
    await reloaded;
    await page.waitForTimeout(300);
    return page.evaluate(inspect);
  };
  let state = await page.evaluate(inspect);
  check('Beschriftung: Rang, Spieler, Zuletzt online; Leiste „Sortieren:“',
    JSON.stringify(state.label) === JSON.stringify({ guildRank: '"Rang"', userID: '"Spieler"', lastLogin: '"Zuletzt online"' }) && state.sortBar === '"Sortieren:"',
    [state.label, state.sortBar]);
  const expected = (order) => sql(`SELECT name FROM wcf1_lootandorder_character WHERE guildRank IS NOT NULL ORDER BY name ${order}`).split('\n');
  const names = (list) => list.map((title) => title.split(' ')[0]);
  state = await sortBy('name', (button) => button.click());
  check('Sortieren nach Name: Reihenfolge stimmt, Karten bleiben', state.cards && same(state.visible, VIEWS.roster.wanted)
    && (JSON.stringify(names(state.titles)) === JSON.stringify(expected('ASC'))), [names(state.titles), expected('ASC')]);
  state = await sortBy('name', async (button) => { await button.focus(); await page.keyboard.press('Enter'); });
  check('Sortieren mit der Tastatur kehrt die Reihenfolge um', state.cards && JSON.stringify(names(state.titles)) === JSON.stringify(expected('DESC')), names(state.titles));

  // Filter ohne Treffer: Hinweis statt leerer Sortierleiste
  await page.goto(`${BASE}/index.php?${VIEWS.roster.path}/&filters[name]=gibtesnicht`, { waitUntil: 'networkidle' });
  check('Filter ohne Treffer: Hinweis sichtbar, Tabelle verborgen',
    await page.locator('[id$="_noItemsNotice"]').isVisible() && !(await page.locator('.gridView__table').isVisible()));
  await page.context().close();

  // Blättern
  page = await open(VIEWS.rezepte.path, 390);
  const first = (await page.evaluate(inspect)).titles[0];
  check('Seitenauswahl steht unter der Liste', await page.evaluate(() => {
    const footer = document.querySelector('.gridView__footer');
    return getComputedStyle(footer).position === 'static' && footer.getBoundingClientRect().top >= document.querySelector('.gridView__table').getBoundingClientRect().bottom;
  }));
  const loaded = page.waitForResponse((r) => /grid-views/.test(r.url()));
  await page.locator('.gridView__pagination button, .gridView__pagination a').filter({ visible: true }).last().click();
  await loaded;
  await page.waitForTimeout(300);
  state = await page.evaluate(inspect);
  check('Blättern: andere Einträge, Karten bleiben', state.cards && state.titles[0] !== first && same(state.visible, VIEWS.rezepte.wanted), [first, state.titles[0]]);
  await page.context().close();

  // Rezepte eines Charakters: gleiche Tabelle ohne „Bekannt bei“
  page = await open('loot-and-order-character-recipe-list/1', 390);
  state = await page.evaluate(inspect);
  check('Rezepte eines Charakters: Karten ohne Überstand', state.cards && !state.scroll && state.over.length === 0
    && same(state.visible, ['name', 'craftedItemName', 'professionID']), state.visible);
  check('Rezepte eines Charakters: auf Pergament, nichts überlagert', state.parchment && state.ink === INK && state.overlap.length === 0, [state.parchment, state.ink, state.overlap]);
  await page.context().close();

  // Antippen einer Bewerbung öffnet sie
  page = await open(VIEWS.bewerbungen.path, 390);
  await page.locator('.gridView__row').first().locator('.lootAndOrderCard__column--field').last().click();
  await page.waitForLoadState('load');
  check('Bewerbung antippen öffnet die Detailseite', /application-detail\/1/.test(page.url()), page.url());
  await page.context().close();

  // Höchststufe hervorgehoben, nur dort; Berufe mit Symbol oder Platzhalter vor dem Namen (Roster 0.25.0)
  page = await open(VIEWS.roster.path, 390);
  const levels = await page.locator('.lootAndOrderMeter').evaluateAll((list) => list.map((el) => [
    Number(el.innerText.trim()), el.classList.contains('lootAndOrderMeter--maxLevel'),
  ]));
  check('Roster: genau die Charaktere auf Höchststufe hervorgehoben', levels.some(([, max]) => max) && levels.some(([, max]) => !max)
    && levels.every(([level, max]) => max === (level >= 60)), levels);
  await page.context().close();
  page = await open(VIEWS.berufe.path, 390);
  const professions = await page.locator('td.lootAndOrderCard__column--aside').evaluateAll((list) => list.map((td) => [
    td.innerText.trim(), td.querySelectorAll('.lootAndOrderGameIcon').length, Math.round(td.getBoundingClientRect().height),
  ]));
  check('Berufe: Symbol vor jedem Berufsnamen, einzeilig, keine Hervorhebung voller Fertigkeit', professions.length > 0
    && professions.every(([name, icons, height]) => name !== '' && icons === 1 && height < 40)
    && (await page.locator('.lootAndOrderMeter--maxLevel').count()) === 0, professions.slice(0, 3));
  await page.context().close();

  // Englisch
  const old = sql('SELECT languageID FROM wcf1_user WHERE userID = 1');
  sql("UPDATE wcf1_user SET languageID = (SELECT languageID FROM wcf1_language WHERE languageCode = 'en') WHERE userID = 1");
  page = await open(VIEWS.roster.path, 390);
  state = await page.evaluate(inspect);
  check('Englisch: „Sort by:“ und englische Beschriftung', state.sortBar === '"Sort by:"' && state.label.guildRank === '"Rank"' && !state.scroll, [state.sortBar, state.label]);
  await page.context().close();
  sql(`UPDATE wcf1_user SET languageID = ${Number(old)} WHERE userID = 1`);

  check('0 Skriptfehler', errors.length === 0, errors.slice(0, 3));
  await browser.close();
  console.log(`${passed} ok, ${failed} fehlgeschlagen`);
  process.exit(failed ? 1 : 0);
})().catch((error) => {
  console.error('ABBRUCH', error.message);
  process.exit(1);
});
