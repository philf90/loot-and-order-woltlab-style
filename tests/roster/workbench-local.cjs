'use strict';
// Werkbank der Gildenhalle, Kachel im Überblick, Boxen „Marktpreise“ und „Spielstatus“ und die ACP-Anzeige (Roster 0.30.0, Suche ab 0.31.0) im Browser auf
// einer LOKALEN Testinstanz mit den erfundenen Testdaten aus scripts/testenv/seed-guild-hall.php und seed-workbench.php: Inhalt, Rechte,
// Suche, Filter, Sortierung, Tastatur, 390 bis 1920 px im Stil „Loot & Order“ und im Core-Stil, axe, Kontrast.
//   sudo -E node tests/roster/workbench-local.cjs <wsc-dir>
// Schreibt auf der Instanz direkt in die Datenbank (mysql, als root). E2E_SHOTS=<Ordner> legt Bildschirmfotos ab.
const { execFileSync } = require('child_process');
const path = require('path');
const { chromium } = require('playwright');
const { acpLogin } = require('../../scripts/testenv/acp-login.cjs');
const { accessibility } = require('./accessibility.cjs');

const BASE = 'http://localhost';
const WSC = process.argv[2];
if (!WSC) throw new Error('usage: workbench-local.cjs <wsc-dir>');
const PASSWORD = 'e2e-Kennwort-1';
const SHOTS = process.env.E2E_SHOTS;
const sql = (query) => execFileSync('mysql', ['wsc', '-N', '-B', '--default-character-set=utf8mb4', '-e', query], { encoding: 'utf8' }).trim();
const seed = (file, ...args) => execFileSync('runuser', ['-u', 'www-data', '--', 'php', path.join(__dirname, `../../scripts/testenv/${file}`), WSC, ...args], { encoding: 'utf8' });
const status = (field, changes) => sql(`UPDATE wcf1_registry SET fieldValue = JSON_SET(fieldValue, ${Object.entries(changes).map(([key, value]) => `'$.${key}', ${value}`).join(', ')}) WHERE field = '${field}'`);
let passed = 0;
let failed = 0;
function check(name, ok, detail = '') {
  ok ? passed++ : failed++;
  console.log(`${ok ? 'ok  ' : 'FAIL'} ${name}${ok ? '' : ` ${JSON.stringify(detail)}`}`);
}
const { axe, contrast } = accessibility(check);
const same = (a, b) => JSON.stringify(a) === JSON.stringify(b);
const flat = async (locator) => (await locator.innerText()).replace(/\s+/g, ' ').trim();
const HALL = 'loot-and-order-guild-hall/';
const WORKBENCH = 'loot-and-order-guild-hall-workbench/';
const PRICES = '[data-box-identifier="de.pf90.lootandorder.roster.MarketPrices"]';
const RULESET = '[data-box-identifier="de.pf90.lootandorder.roster.RulesetStatus"]';
const QUESTS = '[data-box-identifier="de.pf90.lootandorder.roster.Quests"]';

(async () => {
  const { users } = JSON.parse(seed('seed-guild-hall.php', PASSWORD));
  const styles = { 'Loot & Order': sql('SELECT styleID FROM wcf1_style WHERE isDefault = 1'), Core: sql('SELECT MIN(styleID) FROM wcf1_style WHERE isDefault = 0') };
  const browser = await chromium.launch({ args: ['--no-proxy-server', '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE localhost'] });
  const errors = [];
  const states = { guest: undefined };
  const admin = await browser.newContext({ locale: 'de-DE' });
  admin.setDefaultTimeout(10000);
  const acp = await admin.newPage();
  await acpLogin(acp, BASE);
  states.admin = await admin.storageState();
  await Promise.all([['member', 'HallMember'], ['user', 'HallUser']].map(async ([key, name]) => {
    const context = await browser.newContext({ locale: 'de-DE' });
    const page = await context.newPage();
    await page.goto(`${BASE}/index.php?login/`);
    await page.fill('input[name=username]', name);
    await page.fill('input[name=password]', PASSWORD);
    await Promise.all([page.waitForNavigation(), page.locator('input[name=password]').press('Enter')]);
    states[key] = await context.storageState();
    await context.close();
  }));
  const open = async (who, url, width = 1440, code = 200) => {
    const context = await browser.newContext({ locale: 'de-DE', viewport: { width, height: 900 }, reducedMotion: 'reduce', storageState: states[who], deviceScaleFactor: SHOTS ? 2 : 1 });
    context.setDefaultTimeout(10000);
    const page = await context.newPage();
    page.on('pageerror', (e) => errors.push(e.message));
    const response = await page.goto(`${BASE}/index.php?${url}`, { waitUntil: 'networkidle' });
    check(`${who} ${url} ${width} px: HTTP ${code}`, response.status() === code, response.status());
    return page;
  };
  const shot = async (page, name) => { if (SHOTS) await page.screenshot({ path: `${SHOTS}/${name}.png`, fullPage: true }); };
  const table = (page) => page.locator('.gridView__row').evaluateAll((rows) => rows.map((row) => [...row.querySelectorAll('td')].map((cell) => cell.innerText.replace(/\s+/g, ' ').trim())));
  // Warten, bis der Core die Zeilen ausgetauscht hat
  const reload = async (page, action) => { await Promise.all([page.waitForResponse((r) => /grid-views\/rows/.test(decodeURIComponent(r.url()))), action()]); await page.waitForTimeout(150); };

  // 1) Vor dem ersten Abruf: Hinweis, keine Boxen
  let page = await open('member', WORKBENCH);
  check('vor dem ersten Abruf: Hinweis statt Liste', /Noch keine Preise/.test(await page.locator('#main').innerText()) && await page.locator('.gridView').count() === 0);
  await page.goto(`${BASE}/index.php?${HALL}`);
  check('vor dem ersten Abruf: Hinweis in der Kachel', /^Werkbank Noch keine Preise/.test(await flat(page.locator('.lootAndOrderHallTile').nth(3))));
  await page.goto(`${BASE}/index.php?dashboard/`);
  check('vor dem ersten Abruf: keine Boxen', await page.locator(`${PRICES}, ${RULESET}`).count() === 0);
  await page.context().close();
  seed('seed-workbench.php');

  // 2) Inhalt
  page = await open('member', WORKBENCH);
  let rows = await table(page);
  check('Lohnt sich: Differenz absteigend, ab 10 Stück', same(rows, [
    ['Veredelter Mithrilzylinder 5 × Moosachat, 1 × Goldbarren', '1G 18S', '3G', '+ 1G 82S', '142', 'Halka Donnerhuf'],
    ['Schwerer Kupferschlägel 12 × Kupferbarren, 2 × Rauer Schleifstein', '15S 10K', '1G 95S', '+ 1G 80S', '25', 'Tharok Aschenfaust Zinji Knochenlied'],
    ['Kräutergebackenes Ei 1 × Rauer Schleifstein', '35K', '13S 74K', '+ 13S 39K', '440', rows[2]?.[5]],
  ]) && /und 2 weitere/.test(rows[2][5]), rows);
  check('Kopfzeile', same(await page.locator('th').allInnerTexts().then((l) => l.map((t) => t.trim())), ['Gegenstand', 'Material', 'Marktpreis', 'Differenz', 'Angebote', 'Kann herstellen']));
  const HINT = '.lootAndOrderWorkbench__hint';
  const hint = await flat(page.locator(HINT));
  check('Hinweis: Haus, Stand, Preisregel', /^Auktionshaus der Horde\. Stand: /.test(hint) && /ab 10 angebotenen Stücken/.test(hint) && /ohne Gebühren/.test(hint) && !/seitdem keine neuen|kein Verkauf/.test(hint), hint);
  check('Hinweis steht über der Liste', await page.evaluate((s) => document.querySelector(s).getBoundingClientRect().bottom <= document.querySelector('.gridView__tableContainer').getBoundingClientRect().top, HINT));
  await page.locator(`${HINT} summary`).focus();
  await page.keyboard.press('Enter');
  check('Hinweis: Erklärung per Tastatur', /„Differenz“ ist Marktpreis minus Material.*Ein Angebot ist kein Verkauf.*etwa stündlich.*Händler im Spiel/.test(await flat(page.locator(HINT))), await flat(page.locator(HINT)));
  check('ohne Recht am Roster kein Verweis auf das Verzeichnis, sonst schon', await page.locator('.lootAndOrderWorkbench__notes a').count() === (sql(`SELECT COUNT(*) FROM wcf1_user_group_option_value v JOIN wcf1_user_group_option o USING (optionID) JOIN wcf1_user_to_group g USING (groupID) WHERE o.optionName = 'user.lootandorder.canViewRoster' AND v.optionValue = '1' AND g.userID = ${Number(users.HallMember)}`) > 0 ? 1 : 0));
  check('Klassensymbole', await page.locator('.lootAndOrderRecipe__knownBy img.lootAndOrderGameIcon').count() === 8);
  check('Umschalter: aktive Ansicht', await page.locator('.lootAndOrderWorkbench__views [aria-current=page]').innerText() === 'Lohnt sich');
  // Tooltip per Tastatur
  await page.locator('[data-recipe-tooltip]').first().focus();
  await page.keyboard.press('Enter');
  check('Tooltip des Gegenstands als Dialog', await page.locator('dialog[open], woltlab-core-dialog dialog[open]').first().isVisible());
  await page.keyboard.press('Escape');
  await Promise.all([page.waitForNavigation(), page.getByRole('link', { name: 'Alle Rezepte', exact: true }).click()]);
  rows = await table(page);
  check('Alle Rezepte: auch Verlust, wenige Angebote und Verzauberungen', rows.length === 7 && rows[0][0].startsWith('Großer Umhang') && rows[0][4] === '3'
    && same(rows.find((r) => r[0].startsWith('Goldener Ring')).slice(1, 5), ['38S 95K', '7S', '− 31S 95K', '30'])
    && same(rows.find((r) => r[0].startsWith('Waffe - Schwaches Schlagen')).slice(1, 5), ['–', '–', '–', '0'])
    && same(rows.find((r) => r[0].startsWith('Armschiene')).slice(1, 5), ['20S 50K', '–', '–', '0']), rows);

  // Sortierung und Filter: Zeilen lädt der Core über seine Schnittstelle nach
  await reload(page, () => page.locator('th[data-id=materialCost] button').click());
  rows = await table(page);
  check('Sortierung nach Material', rows.length === 7 && rows.at(-1)[1] === '1G 18S' && rows[1][1] === '35K', rows.map((r) => r[1]));
  await page.locator('.gridView__filterButton button').click();
  const dialog = page.locator('dialog[open]');
  await dialog.locator('input[type=text]').first().fill('schlägel');
  await reload(page, () => dialog.locator('.dialog__control__button--primary, button[type=submit], .button.buttonPrimary').first().click());
  rows = await table(page);
  check('Suche', rows.length === 1 && rows[0][0].startsWith('Schwerer Kupferschlägel'), rows);
  await page.reload({ waitUntil: 'networkidle' });
  check('Suche und Ansicht stehen in der Adresse', (await table(page)).length === 1 && /view=all/.test(page.url()), page.url());
  await page.goto(`${BASE}/index.php?${WORKBENCH}&view=all&filters[professionID]=333`);
  check('Filter Beruf', (await table(page)).length === 2);
  await page.goto(`${BASE}/index.php?${WORKBENCH}&view=quatsch&sortField=quatsch&sortOrder=quatsch&pageNo=99`);
  check('unbekannte Angaben in der Adresse: Vorgabe', (await table(page)).length === 3 && (await page.locator('.lootAndOrderWorkbench__views [aria-current=page]').innerText()) === 'Lohnt sich');
  await page.goto(`${BASE}/index.php?${WORKBENCH}&view=material`);
  rows = await table(page);
  check('Material: nach Bedarf, ohne reine Waren der Box', rows.length === 7 && same(rows.find((r) => r[0] === 'Goldbarren'), ['Goldbarren', '14S 80K', '90', '2 Rezepte der Gilde'])
    && same(rows.find((r) => r[0] === 'Seltene Schuppe'), ['Seltene Schuppe', '–', '0', '1 Rezept der Gilde']) && !rows.some((r) => /Stahlbarren|Wilddornrose/.test(r[0])), rows);

  // Suche über das ganze Auktionshaus: aus jeder Ansicht, auch für Gegenstände ohne Bezug zur Gilde
  const search = async (text) => { await page.fill('input[name=itemSearch]', text); await Promise.all([page.waitForNavigation(), page.locator('input[name=itemSearch]').press('Enter')]); await page.waitForLoadState('networkidle'); };
  await search('  KUPFER ');
  rows = await table(page);
  check('Suche: Treffer nach Stückzahl, Varianten, Bezug zur Gilde', same(rows, [
    ['Kupfererz', '1S 85K', '6.112', '–'],
    ['Kupferbarren', '1S 20K', '5.040', 'Material für 1 Rezept'],
    ['Kupferrute', '40K', '77', rows[2]?.[3]],
    ['Kupferne Kettenrüstung', 'ab 4S 40K', '39', '–'],
    ['Schwerer Kupferschlägel', '1G 95S Varianten ab 1G 20S (4 Stück)', '25', 'Tharok Aschenfaust Zinji Knochenlied'],
    ['Bauplan: Kupfermodulator', '40G 10S', '9', '–'],
  ]), rows);
  check('Suche: Spalten, Adresse, Ansicht, Feld behält den Text', same(await page.locator('th').allInnerTexts().then((l) => l.map((t) => t.trim())), ['Gegenstand', 'Günstigstes Angebot', 'Angebotene Stücke', 'In der Gilde'])
    && /view=auctions&search=KUPFER$/.test(page.url()) && await page.locator('.lootAndOrderWorkbench__views [aria-current=page]').innerText() === 'Auktionshaus' && await page.inputValue('input[name=itemSearch]') === 'KUPFER', page.url());
  check('Suche: Trefferzahl und fehlende Namen im Hinweis', /^6 Treffer für „KUPFER“\. Auktionshaus der Horde\..*Für 1 angebotenen Gegenstand fehlt noch der Name/.test(await flat(page.locator(HINT))), await flat(page.locator(HINT)));
  check('Suche: Qualität am Namen', await page.locator('.gridView__row .lootAndOrderRecipe__itemName--uncommon').count() === 2);
  await reload(page, () => page.locator('th[data-id=price] button').click());
  rows = await table(page);
  check('Suche bleibt beim Sortieren nach Preis', rows.length === 6 && rows[0][0] === 'Kupferrute' && rows[2][0] === 'Kupfererz' && rows.at(-1)[0].startsWith('Bauplan'), rows);
  sql('UPDATE wcf1_lootandorder_market_item SET lastNameFetch = 0 WHERE itemID IN (954, 955)');
  await page.reload({ waitUntil: 'networkidle' });
  check('Suche: mehrere fehlende Namen', /Für 2 angebotene Gegenstände fehlt noch der Name/.test(await flat(page.locator(HINT))), await flat(page.locator(HINT)));
  sql('UPDATE wcf1_lootandorder_market_item SET lastNameFetch = 1 WHERE itemID = 954');
  await search('kette kupfer');
  check('Suche: jedes Wort, Reihenfolge egal', same((await table(page)).map((r) => r[0]), ['Kupferne Kettenrüstung']));
  await search('<b>"%\'');
  check('Suche: kein Treffer, Sonderzeichen als Text', (await table(page)).length === 0 && (await flat(page.locator(HINT))).startsWith('Kein Gegenstand mit „<b>"%\'“ wird gerade angeboten.') && await page.inputValue('input[name=itemSearch]') === '<b>"%\'', await flat(page.locator(HINT)));
  await search('helm von gestern');
  check('Suche: nicht mehr angeboten', (await table(page)).length === 0);
  await search('');
  check('leere Suche: ganzes Auktionshaus, nur Angebote mit Namen', (await table(page)).length === 16 && !/Treffer/.test(await flat(page.locator(HINT))) && !/search=/.test(page.url()), (await table(page)).map((r) => r[0]));
  await Promise.all([page.waitForNavigation(), page.getByRole('link', { name: 'Lohnt sich', exact: true }).click()]);
  check('zurück zu „Lohnt sich“', (await table(page)).length === 3 && await page.inputValue('input[name=itemSearch]') === '');
  await page.goto(`${BASE}/index.php?${WORKBENCH}&view=auctions&search[]=x&filters[search]=x&sortField=quatsch`);
  check('Suche: unbrauchbare Angaben in der Adresse', (await table(page)).length === 16);

  await page.goto(`${BASE}/index.php?${HALL}`);
  const tile = page.locator('.lootAndOrderHallTile').nth(3);
  check('Kachel im Überblick', /^Werkbank 3 Rezepte, deren Angebotspreis über dem Material liegt \(ab 10 angebotenen Stücken\) Veredelter Mithrilzylinder Material 1G 18S, angeboten ab 3G \+ 1G 82S Schwerer Kupferschlägel .* Kräutergebackenes Ei .* Zur Werkbank$/.test(await flat(tile))
    && (await tile.locator('a.button').getAttribute('href')).includes(WORKBENCH), await flat(tile));
  await page.context().close();

  // Seite „Rezepte“: Verweis zur Werkbank nur für Mitglieder
  for (const [who, count] of [['member', 1], ['user', 0]]) {
    page = await open(who, 'loot-and-order-recipe-list/');
    check(`${who}: Verweis von „Rezepte“ zur Werkbank ${count ? 'da' : 'fehlt'}`, await page.locator(`#main a[href*="${WORKBENCH.slice(0, -1)}"]`).count() === count && (await table(page)).length === 7);
    if (count) {
      await axe(page, 'Rezepte', '#main .section');
      await shot(page, 'rezepte-1440');
      await Promise.all([page.waitForNavigation(), page.locator(`#main a[href*="${WORKBENCH.slice(0, -1)}"]`).click()]);
      check('Verweis führt zur Werkbank', (await table(page)).length === 3);
    }
    await page.context().close();
  }

  // 3) Boxen
  page = await open('member', 'dashboard/');
  check('Box „Marktpreise“', same(await page.locator(`${PRICES} li`).allInnerTexts().then((l) => l.map((t) => t.replace(/\s+/g, ' ').trim())),
    ['Silberbarren 9S 35K', 'Goldbarren 14S 80K', 'Stahlbarren 22S 14K', 'Seidenstoff 2S 4K', 'Wilddornrose –']), await flat(page.locator(PRICES)));
  check('Box „Spielstatus“', /Normal: Verfügbar WoW Forever\. Stand:/.test(await flat(page.locator(RULESET))) && await page.locator(`${RULESET} .lootAndOrderRulesetStatus--up`).count() === 1);
  check('Boxen: Spielstatus, Marktpreise, Quest-Gefährten', await page.evaluate((list) => {
    const boxes = list.map((s) => document.querySelector(s));
    return boxes.every((b, i) => i === 0 || boxes[i - 1].compareDocumentPosition(b) & Node.DOCUMENT_POSITION_FOLLOWING);
  }, [RULESET, PRICES, QUESTS]));
  await Promise.all([page.waitForNavigation(), page.locator(`${PRICES} a.button`).click()]);
  check('Box: Knopf führt zur Werkbank', page.url().includes(WORKBENCH.slice(0, -1)));
  await page.goto(`${BASE}/index.php?members-list/`);
  check('andere Seiten ohne die Boxen', await page.locator(`${PRICES}, ${RULESET}`).count() === 0);
  await page.context().close();

  // 4) Rechte
  for (const who of ['guest', 'user']) {
    for (const view of ['', '&view=all', '&view=material', '&view=auctions&search=kupfer']) {
      page = await open(who, WORKBENCH + view, 1440, 403);
      check(`${who}: Werkbank${view} gesperrt, ohne Inhalt`, !/Kupferschlägel|Kupferbarren|Tharok|lootAndOrderCoins/.test(await page.content()));
      if (view === '') {
        // auch über die Schnittstelle des Core
        const codes = await page.evaluate(async (classes) => Promise.all(classes.map(async ([name, parameters]) => {
          const url = new URL('index.php?api/rpc/core/grid-views/rows', location.origin);
          Object.entries({ gridView: name, pageNo: 1, sortField: '', sortOrder: 'ASC', ...parameters }).forEach(([k, v]) => url.searchParams.set(k, v));
          const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
          return [response.status, /Kupfer/.test(await response.text())];
        })), [['wcf\\system\\gridView\\user\\LootAndOrderWorkbenchGridView', { 'gridViewParameters[onlyWorthwhile]': '0' }], ['wcf\\system\\gridView\\user\\LootAndOrderMarketItemGridView', {}], ['wcf\\system\\gridView\\user\\LootAndOrderAuctionGridView', { 'gridViewParameters[search]': 'kupfer' }]]);
        check(`${who}: Schnittstelle gibt nichts heraus`, codes.every(([code, content]) => code >= 400 && !content), codes);
      }
      await page.context().close();
    }
    page = await open(who, 'dashboard/');
    check(`${who}: Spielstatus ja, Marktpreise nein`, await page.locator(RULESET).count() === 1 && await page.locator(PRICES).count() === 0 && !(await page.content()).includes('Silberbarren'));
    await page.context().close();
  }
  page = await open('admin', WORKBENCH);
  check('Administrator: sieht die Werkbank', (await table(page)).length === 3);
  await page.context().close();

  // 5) Darstellung je Stil und Breite
  for (const [style, styleID] of Object.entries(styles)) {
    sql(`UPDATE wcf1_user SET styleID = ${Number(styleID)} WHERE userID = ${Number(users.HallMember)}`);
    // Stil einmal allein kompilieren lassen, siehe talent-photo-local.cjs
    await (await open('member', WORKBENCH)).context().close();
    await Promise.all([390, 768, 1024, 1440, 1920].map(async (width) => {
      for (const view of ['worthwhile', 'all', 'material', 'auctions']) {
        const label = `${view}, ${style} ${width} px`;
        const tab = await open('member', `${WORKBENCH}&view=${view}`, width);
        const r = await tab.evaluate(() => {
          const visible = (el) => el.checkVisibility();
          const table = document.querySelector('.gridView__tableContainer');
          const active = document.querySelector('.lootAndOrderGuildHall__tabs .active').getBoundingClientRect();
          return {
            scroll: document.documentElement.scrollWidth > innerWidth, tableScroll: table.scrollWidth > table.clientWidth + 1,
            parchment: [...document.querySelectorAll('.gridView__row')].filter((el) => getComputedStyle(el).backgroundImage.includes('parchment-light.webp')).length,
            rows: document.querySelectorAll('.gridView__row').length,
            // Hinweis über der Liste, Liste in voller Breite
            below: table.getBoundingClientRect().top >= document.querySelector('.lootAndOrderWorkbench__hint').getBoundingClientRect().bottom && table.getBoundingClientRect().width >= document.querySelector('.lootAndOrderWorkbench__search').getBoundingClientRect().width - 1,
            tab: active.left >= 0 && active.right <= innerWidth + 0.5,
            // Ziele nach WCAG 2.2 (2.5.8)
            small: [...document.querySelectorAll('.lootAndOrderWorkbench :is(a, button, summary)')].filter(visible).filter((el) => el.getBoundingClientRect().height < 23.5 && !el.closest('p, th')).map((el) => el.outerHTML.slice(0, 80)),
            broken: [...document.querySelectorAll('.lootAndOrderWorkbench img')].filter((i) => i.complete && i.naturalWidth === 0).length,
            split: [...document.querySelectorAll('.lootAndOrderCoins')].filter(visible).filter((el) => el.getClientRects().length > 1).length,
          };
        });
        check(`${label}: passt`, !r.scroll && (style === 'Core' && width < 1024 ? true : !r.tableScroll) && r.below && r.tab && r.small.length === 0 && r.broken === 0 && r.split === 0, r);
        check(`${label}: Pergament nur im Stil „Loot & Order“`, r.parchment === (style === 'Core' ? 0 : r.rows) && r.rows > 0, r);
        // Core-Stil: gedämpfte Schrift des Core unter 4,5 : 1 (siehe talent-photo-local.cjs), dort nur ohne Kontrast
        await axe(tab, label, '.lootAndOrderWorkbench');
        if (style !== 'Core') for (const i of [0, r.rows - 1]) await contrast(tab, `${label} Zeile ${i + 1}`, `.gridView__row:nth-child(${i + 1})`);
        await shot(tab, `werkbank-${view}-${style === 'Core' ? 'core' : 'lo'}-${width}`);
        await tab.context().close();
      }
      const hall = await open('member', HALL, width);
      check(`Kachel, ${style} ${width} px: passt`, await hall.evaluate(() => document.documentElement.scrollWidth <= innerWidth && [...document.querySelectorAll('.lootAndOrderHallTile:last-child *')].every((el) => el.getBoundingClientRect().right <= innerWidth)));
      await axe(hall, `Kachel, ${style} ${width} px`, '.lootAndOrderHallTile:last-child');
      if (style !== 'Core') await contrast(hall, `Kachel, ${style} ${width} px`, '.lootAndOrderHallTile:last-child');
      await shot(hall, `ueberblick-${style === 'Core' ? 'core' : 'lo'}-${width}`);
      await hall.context().close();
      const dashboard = await open('member', 'dashboard/', width);
      check(`Boxen, ${style} ${width} px: passen`, await dashboard.evaluate((list) => document.documentElement.scrollWidth <= innerWidth && list.every((s) => { const b = document.querySelector(s); const { left, right } = b.getBoundingClientRect(); return b.checkVisibility() && [...b.querySelectorAll('*')].every((el) => { const r = el.getBoundingClientRect(); return !el.checkVisibility() || (r.left >= left - 0.5 && r.right <= right + 0.5); }); }), [PRICES, RULESET]));
      if (style !== 'Core') for (const [name, box] of [['Marktpreise', PRICES], ['Spielstatus', RULESET]]) {
        await axe(dashboard, `${name}, ${width} px`, box);
        await contrast(dashboard, `${name}, ${width} px`, box);
      }
      await shot(dashboard, `boxen-${style === 'Core' ? 'core' : 'lo'}-${width}`);
      await dashboard.context().close();
    }));
  }
  sql(`UPDATE wcf1_user SET styleID = 0 WHERE userID = ${Number(users.HallMember)}`);

  // 6) Alte Preise, anderer und unbekannter Spielstatus
  status('marketRefresh', { dataTime: 'UNIX_TIMESTAMP() - 3 * 3600 - 60' });
  status('rulesetStatus', { type: "'DOWN'", label: "'Wartung'" });
  page = await open('member', 'dashboard/');
  check('Preise älter als drei Stunden: gekennzeichnet', /Blizzard hat seitdem keine neuen Preise geliefert/.test(await flat(page.locator(PRICES))));
  check('anderer Status: Text von Blizzard, kein grüner Punkt', /Normal: Wartung/.test(await flat(page.locator(RULESET))) && await page.locator('.lootAndOrderRulesetStatus--up').count() === 0);
  status('rulesetStatus', { type: "'UP'", label: "'Verfügbar'", dataTime: 'UNIX_TIMESTAMP() - 3700' });
  await page.reload();
  check('Status älter als eine Stunde: unbekannt', /Normal: Status unbekannt/.test(await flat(page.locator(RULESET))) && await page.locator('.lootAndOrderRulesetStatus--unknown').count() === 1);
  await page.goto(`${BASE}/index.php?${WORKBENCH}`);
  check('Werkbank: alter Stand gekennzeichnet', /seitdem keine neuen Preise/.test(await flat(page.locator(HINT))));
  sql('UPDATE wcf1_lootandorder_recipe_value SET offers = 9');
  await page.reload({ waitUntil: 'networkidle' });
  check('nichts lohnt sich: Liste leer mit Hinweis des Core', (await table(page)).length === 0 && await page.locator('.gridView woltlab-core-notice, .gridView .info').first().isVisible());
  await page.goto(`${BASE}/index.php?${HALL}`);
  check('nichts lohnt sich: Kachel mit 0', /^Werkbank 0 Rezepte/.test(await flat(page.locator('.lootAndOrderHallTile').nth(3))));
  await page.context().close();

  // 7) ACP: Stand des Abrufs und Einstellungen
  await acp.goto(`${BASE}/acp/index.php?loot-and-order-character-overview/`);
  const overview = await flat(acp.locator('#content section.section', { has: acp.getByRole('heading', { name: 'Auktionshaus und Spielstatus' }) }));
  check('ACP-Übersicht', /Auktionshaus Auktionshaus der Horde \(114\)/.test(overview) && /286\.749 Angebote gelesen/.test(overview) && /Angebotene Gegenstände \d+, davon \d+ mit Namen, 1 noch nicht gesucht/.test(overview) && /Spielstatus Normal \(2\): Verfügbar UP/.test(overview), overview);
  const categoryID = sql("SELECT categoryID FROM wcf1_option_category WHERE categoryName = 'lootandorder'");
  await acp.goto(`${BASE}/acp/index.php?option/${categoryID}/`);
  const fields = await acp.evaluate(() => ['lootandorder_ruleset', 'lootandorder_auction_house', 'lootandorder_market_items', 'lootandorder_namespace_dynamic'].map((id) => document.querySelector(`[name="values[${id}]"]`)?.value));
  check('ACP-Einstellungen mit Vorgaben', same(fields, ['2', '114', '2842, 3577, 3859, 4306, 2450', 'dynamic-forever-eu']), fields);
  const pane = await acp.evaluate(() => document.querySelector('[name="values[lootandorder_market_items]"]').closest('.tabMenuContent').id);
  await acp.locator(`.tabMenu a[href$="#${pane}"], .menu a[href$="#${pane}"]`).first().click();
  await acp.locator('[name="values[lootandorder_market_items]"]').fill('4306, 3577');
  await Promise.all([acp.waitForNavigation(), acp.locator('.formSubmit input[type=submit], .formSubmit button[type=submit]').first().click()]);
  page = await open('member', 'dashboard/');
  check('Waren der Box aus dem ACP, in dieser Reihenfolge', same(await page.locator(`${PRICES} .lootAndOrderRecipe__itemName`).allInnerTexts(), ['Seidenstoff', 'Goldbarren']), await page.locator(`${PRICES} .lootAndOrderRecipe__itemName`).allInnerTexts());
  await page.context().close();

  check('keine JavaScript-Fehler', errors.length === 0, errors);
  await browser.close();
  console.log(`workbench-local: ${passed} ok, ${failed} failed`);
  process.exit(failed ? 1 : 0);
})().catch((e) => { console.error(e); process.exit(1); });
