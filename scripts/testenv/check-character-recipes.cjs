'use strict';
// Prüft „Rezepte von <Charakter>“ (Roster 0.19.0) auf einer LOKALEN Testinstanz mit den Daten aus
// seed-character-recipes.php: Verweise im Berufe-Block der Armory, Seite mit festem Charakter (Filter, Blättern und
// Sortieren über die Schnittstelle des Core), Tooltip, Rechte (Gast, unbekannter Charakter), keine Überbreite
// (1440 px und iPhone 13), keine Skriptfehler.
//   node scripts/testenv/check-character-recipes.cjs <m01-id> <m07-id> [baseUrl] [screenshotDir]
// Anmeldung als Administrator wie acp-login.cjs (WSC_ADMIN_USER/WSC_ADMIN_PASSWORD oder Zustandsdatei); der
// Administrator sieht alle Charaktere (auch m07 außerhalb der Gilde). Nur lesend; nur für Testinstanzen.
// Erwartete Zahlen unabhängig aus den Fixtures (Python, 2026-12-17, siehe tests/roster/recipe-refresh-test.php §5a).
const fs = require('fs');
const path = require('path');
const { chromium, devices } = require('playwright');

const [m01Arg, m07Arg, baseArg, shotsArg] = process.argv.slice(2);
if (!m01Arg || !m07Arg) {
  console.error('usage: check-character-recipes.cjs <m01-id> <m07-id> [baseUrl] [screenshotDir]');
  process.exit(2);
}
const M01 = Number(m01Arg);
const M07 = Number(m07Arg);
const BASE = (baseArg || 'http://localhost').replace(/\/$/, '');
const SHOTS = shotsArg || '';
const STATE = process.env.WSC_TESTENV_STATE || '/var/lib/wsc-testenv';
const USER = process.env.WSC_ADMIN_USER || 'TestAdmin';
const PASSWORD = process.env.WSC_ADMIN_PASSWORD || fs.readFileSync(path.join(STATE, 'admin-password'), 'utf8').trim();
const GRID_VIEW = 'wcf\\system\\gridView\\user\\LootAndOrderRecipeGridView';
// m01 laut armory-professions-m01.json: Beruf → gezeigte Rezepte (mit Reagenzien)
const M01_PROFESSIONS = { Bergbau: 9, Schmiedekunst: 63, Kochkunst: 7, Angeln: 1, 'Erste Hilfe': 4 };

let checks = 0;
let failed = 0;
function check(ok, label) {
  checks++;
  if (!ok) failed++;
  console.log(`${ok ? 'ok' : 'FAIL'}: ${label}`);
}

const armoryUrl = (id) => `${BASE}/index.php?loot-and-order-character/${id}/`;
const recipesUrl = (id) => `${BASE}/index.php?loot-and-order-character-recipe-list/${id}/`;

async function login(page) {
  await page.goto(`${BASE}/index.php?login/`, { waitUntil: 'networkidle' });
  await page.fill('#content input[name=username]', USER);
  await page.fill('#content input[name=password]', PASSWORD);
  const nav = page.waitForNavigation({ waitUntil: 'networkidle' });
  await page.click('#content .formSubmit input[type=submit], #content .formSubmit button[type=submit]');
  await nav;
  if (await page.locator('#content input[name=password]').count()) throw new Error(`frontend login failed for ${USER}`);
}

async function table(page) {
  return page.evaluate(() => {
    const t = document.querySelector('#content table.gridView__table, #content .gridView table');
    if (!t) return null;
    return {
      heads: [...t.querySelectorAll('thead th')].map((th) => th.textContent.replace(/\s+/g, ' ').trim()),
      names: [...t.querySelectorAll('tbody tr')].map((tr) => (tr.querySelector('td.gridView__column--name, td') || tr).textContent.replace(/\s+/g, ' ').trim()),
    };
  });
}

// Zeilen über die Schnittstelle des Core, wie sie das Grid View beim Blättern, Sortieren und Filtern nachlädt
async function apiRows(page, params) {
  return page.evaluate(async ({ gridView, params }) => {
    const url = new URL(`${window.WSC_RPC_API_URL}core/grid-views/rows`);
    url.searchParams.set('gridView', gridView);
    // Pflichtfelder von GetRowsParameters (6.2.9); das Grid View schickt sie immer mit
    url.searchParams.set('sortField', 'name');
    url.searchParams.set('sortOrder', 'ASC');
    for (const [key, value] of Object.entries(params)) url.searchParams.set(key, value);
    const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    let json = null;
    try { json = JSON.parse(await response.text()); } catch (e) { /* keine JSON-Antwort */ }
    return { status: response.status, totalRows: json?.totalRows ?? null, pages: json?.pages ?? null };
  }, { gridView: GRID_VIEW, params });
}

const overflow = (page) => page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);

(async () => {
  const browser = await chromium.launch();
  const errors = [];
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  const page = await context.newPage();
  page.on('pageerror', (e) => errors.push(e.message));
  page.on('console', (m) => { if (m.type() === 'error') errors.push(m.text()); });
  await login(page);

  // 1) Armory: Verweise im Berufe-Block
  await page.goto(armoryUrl(M01), { waitUntil: 'networkidle' });
  const links = await page.$$eval('.lootAndOrderArmory__professionLink', (as) => as.map((a) => ({
    text: a.textContent.replace(/\s+/g, ' ').trim(), href: a.getAttribute('href'),
  })));
  for (const [name, count] of Object.entries(M01_PROFESSIONS)) {
    const link = links.find((l) => l.text.startsWith(`${name} `));
    check(link && link.text === `${name} ${count === 1 ? '1 Rezept' : `${count} Rezepte`}`
      && /loot-and-order-character-recipe-list\/\d+-[^/]+\/&filters%5BprofessionID%5D=\d+$/.test(link.href),
    `armory: "${name}" links to the character's recipes with ${count} (${link ? `${link.text} → ${link.href}` : 'missing'})`);
  }
  check(links.length === 5, `armory: 5 profession links (${links.length})`);
  const all = page.locator('.lootAndOrderArmory__professionsLink a');
  check(await all.count() === 1 && (await all.textContent()).trim() === 'Alle 84 Rezepte anzeigen', 'armory: link "Alle 84 Rezepte anzeigen"');
  check(await overflow(page) <= 0, 'armory: no horizontal overflow at 1440 px');
  if (SHOTS) await page.locator('.lootAndOrderArmory__professions').locator('..').screenshot({ path: path.join(SHOTS, 'armory-professions.png') });

  // 2) Verweis „Bergbau“: Seite mit festem Charakter und vorgewähltem Beruf
  await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle' }), page.click('.lootAndOrderArmory__professionLink:has-text("Bergbau")')]);
  let t = await table(page);
  check((await page.locator('h1.contentTitle').textContent()).trim() === 'Rezepte von M01 Surname', 'recipes page: title "Rezepte von M01 Surname"');
  check(t && t.names.length === 9, `recipes page (Bergbau): 9 rows (${t && t.names.length})`);
  check(t && !t.heads.includes('Bekannt bei') && !t.heads.includes('Anzahl') && t.heads.includes('Rezept') && t.heads.includes('Beruf'),
    `recipes page: columns without "Bekannt bei"/"Anzahl" (${t && t.heads.join(' | ')})`);
  check(t && t.names.some((n) => n.includes('Gold verhütten')), 'recipes page (Bergbau): "Gold verhütten" listed');
  const crumbs = (await page.$$eval('.breadcrumbs a, nav.breadcrumbs a', (as) => as.map((a) => a.textContent.trim())));
  check(crumbs.includes('Gilden-Roster') && crumbs.includes('M01 Surname'), `breadcrumbs: roster and armory (${crumbs.join(' › ')})`);
  check(await page.locator('.contentHeaderDescription a[href*="loot-and-order-character/"]').count() === 1, 'recipes page: link back to the armory');
  if (SHOTS) await page.screenshot({ path: path.join(SHOTS, 'character-recipes-mining.png'), fullPage: true });

  // 3) alle Rezepte; Blättern im Browser (Nachladen durch den Core) bleibt beim Charakter
  await page.goto(recipesUrl(M01), { waitUntil: 'networkidle' });
  t = await table(page);
  check(t && t.names.length === 50, `recipes page: page 1 with 50 rows (${t && t.names.length})`);
  const next = page.locator('#content woltlab-core-pagination');
  if (await next.count()) {
    await page.evaluate(() => {
      const pagination = document.querySelector('#content woltlab-core-pagination');
      pagination.page = 2;
      pagination.dispatchEvent(new CustomEvent('switchPage', { detail: 2 }));
    });
    await page.waitForLoadState('networkidle');
    await page.waitForTimeout(500);
    t = await table(page);
    check(t && t.names.length === 34, `recipes page: page 2 after reload by the core with 34 rows (${t && t.names.length})`);
  } else {
    check(false, 'recipes page: pagination present');
  }

  // 4) Schnittstelle des Core: mit gridViewParameters nur m01, ohne die Gilde
  const own = await apiRows(page, { pageNo: '1', 'gridViewParameters[characterID]': String(M01) });
  check(own.status === 200 && own.totalRows === 84 && own.pages === 2, `api: character m01 84 rows on 2 pages (${JSON.stringify(own)})`);
  const sorted = await apiRows(page, { pageNo: '2', sortField: 'name', sortOrder: 'DESC', 'gridViewParameters[characterID]': String(M01) });
  check(sorted.status === 200 && sorted.totalRows === 84, `api: sorted page 2 stays with m01 (${JSON.stringify(sorted)})`);
  const foreign = await apiRows(page, { pageNo: '1', 'filters[search]': 'Kojotensteak', 'gridViewParameters[characterID]': String(M01) });
  check(foreign.status === 200 && foreign.totalRows === 0, `api: "Kojotensteak" (only m03) not in m01's list (${JSON.stringify(foreign)})`);
  const guild = await apiRows(page, { pageNo: '1', 'filters[search]': 'Kojotensteak' });
  check(guild.status === 200 && guild.totalRows === 1, `api: guild list unchanged, "Kojotensteak" found (${JSON.stringify(guild)})`);
  const mining = await apiRows(page, { pageNo: '1', 'filters[professionID]': '186', 'gridViewParameters[characterID]': String(M01) });
  check(mining.status === 200 && mining.totalRows === 9, `api: filter Bergbau 9 rows (${JSON.stringify(mining)})`);

  // 5) Tooltip wie auf der Seite „Rezepte“
  await page.goto(`${recipesUrl(M01)}&filters%5BprofessionID%5D=186`, { waitUntil: 'networkidle' });
  const button = page.locator('[data-recipe-tooltip]').first();
  await button.scrollIntoViewIfNeeded();
  await button.hover();
  await page.waitForTimeout(200);
  check(await page.locator('.lootAndOrderArmoryTooltip__popover:not([hidden])').count() === 1, 'tooltip: shown on hover');

  // 6) Charakter außerhalb der Gilde (Administrator sieht alle): 24 Rezepte, 7425 noch nicht geladen
  await page.goto(recipesUrl(M07), { waitUntil: 'networkidle' });
  const m07 = await apiRows(page, { pageNo: '1', 'gridViewParameters[characterID]': String(M07) });
  check(m07.status === 200 && m07.totalRows === 24, `m07 outside the guild: 24 rows (${JSON.stringify(m07)})`);
  check(await page.locator('#content', { hasText: 'Noch nicht geladen' }).count() === 1, 'm07: pending recipe marked "Noch nicht geladen"');

  // 7) unbekannter Charakter (die 404-Meldung des Browsers dazu ist erwartet und zählt nicht als Fehler)
  const errorsBefore = errors.length;
  let response = await page.goto(recipesUrl(999999), { waitUntil: 'networkidle' });
  check(response.status() === 404, `unknown character: 404 (${response.status()})`);
  errors.splice(errorsBefore, errors.length - errorsBefore, ...errors.slice(errorsBefore).filter((e) => !e.includes('404 (Not Found)')));

  // 8) iPhone 13: keine Überbreite
  const phone = await browser.newContext({ ...devices['iPhone 13'] });
  const phonePage = await phone.newPage();
  phonePage.on('pageerror', (e) => errors.push(e.message));
  await phonePage.context().addCookies(await context.cookies());
  await phonePage.goto(recipesUrl(M01), { waitUntil: 'networkidle' });
  check(await overflow(phonePage) <= 0, 'iPhone 13: recipes page without horizontal overflow');
  await phonePage.goto(armoryUrl(M01), { waitUntil: 'networkidle' });
  check(await overflow(phonePage) <= 0, 'iPhone 13: armory without horizontal overflow');
  if (SHOTS) await phonePage.locator('.lootAndOrderArmory__professions').locator('..').screenshot({ path: path.join(SHOTS, 'armory-professions-iphone.png') });
  await phone.close();

  // 9) Gast
  const guestContext = await browser.newContext();
  const guest = await guestContext.newPage();
  response = await guest.goto(armoryUrl(M01), { waitUntil: 'networkidle' });
  const armoryStatus = response.status();
  response = await guest.goto(recipesUrl(M01), { waitUntil: 'networkidle' });
  check(response.status() === armoryStatus, `guest: recipes page m01 like the armory (${response.status()} / ${armoryStatus})`);
  response = await guest.goto(recipesUrl(M07), { waitUntil: 'networkidle' });
  check(response.status() === 404, `guest: m07 outside the guild 404 (${response.status()})`);
  await guest.goto(`${BASE}/`, { waitUntil: 'networkidle' });
  const guestApi = await apiRows(guest, { pageNo: '1', 'gridViewParameters[characterID]': String(M07) });
  check(guestApi.status === 403, `guest: api with m07 refused (${guestApi.status})`);
  await guestContext.close();

  check(errors.length === 0, `no script errors (${errors.join(' | ')})`);
  await browser.close();
  console.log(`check-character-recipes: ${checks} checks, ${failed} failed`);
  process.exit(failed === 0 ? 0 : 1);
})().catch((e) => {
  console.error(e);
  process.exit(1);
});
