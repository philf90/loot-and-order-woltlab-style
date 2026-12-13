'use strict';
// Prüft die Spalte „Zuletzt online“ im Gilden-Roster (Roster 0.14.0) mit und ohne Gruppenrecht
// user.lootandorder.canViewLastLogin: Kopf, Zellen, Hinweistext, Sortierung über die Seite und über die Schnittstelle
// des Core (`core/grid-views/rows`), keine Überbreite (1440 und 390 px).
//   LO_WITH_USER=… LO_WITH_PASSWORD=… LO_WITHOUT_USER=… LO_WITHOUT_PASSWORD=… \
//     node scripts/testenv/check-roster-last-login.cjs [baseUrl] [screenshotDir]
// LO_WITH_*: Benutzer einer Gruppe mit dem Recht, LO_WITHOUT_*: Benutzer ohne das Recht (beide mit Roster-Recht).
// Nur lesend; für Testinstanzen.
const { chromium } = require('playwright');

const BASE = (process.argv[2] || 'http://localhost').replace(/\/$/, '');
const SHOTS = process.argv[3] || '';
const GRID_VIEW = 'wcf\\system\\gridView\\user\\LootAndOrderRosterGridView';
const LABEL = 'Zuletzt online';

let checks = 0;
let failed = 0;
function check(ok, label) {
  checks++;
  if (!ok) {
    failed++;
    console.log(`FAIL: ${label}`);
  } else {
    console.log(`ok: ${label}`);
  }
}

async function login(page, user, password) {
  await page.goto(`${BASE}/index.php?login/`, { waitUntil: 'networkidle' });
  await page.fill('#content input[name=username]', user);
  await page.fill('#content input[name=password]', password);
  const nav = page.waitForNavigation({ waitUntil: 'networkidle' });
  await page.click('#content .formSubmit input[type=submit], #content .formSubmit button[type=submit]');
  await nav;
  if (await page.locator('#content input[name=password]').count()) throw new Error(`frontend login failed for ${user}`);
}

async function readTable(page) {
  return page.evaluate(() => {
    const table = document.querySelector('#content table.gridView__table, #content .gridView table');
    if (!table) return null;
    const heads = [...table.querySelectorAll('thead th')].map((th) => th.textContent.replace(/\s+/g, ' ').trim());
    const rows = [...table.querySelectorAll('tbody tr')].map((tr) => ({
      name: (tr.querySelector('td a') || tr.querySelector('td')).textContent.replace(/\s+/g, ' ').trim(),
      times: [...tr.querySelectorAll('woltlab-core-date-time')].map((t) => t.getAttribute('date')),
    }));
    return { heads, rows };
  });
}

// Zeilen über die Schnittstelle des Core, wie sie das Grid View beim Sortieren nachlädt
async function apiRows(page, sortField, sortOrder) {
  return page.evaluate(async ({ gridView, sortField, sortOrder }) => {
    const url = new URL(`${window.WSC_RPC_API_URL}core/grid-views/rows`);
    url.searchParams.set('gridView', gridView);
    url.searchParams.set('pageNo', '1');
    url.searchParams.set('sortField', sortField);
    url.searchParams.set('sortOrder', sortOrder);
    const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    const body = await response.text();
    let json = null;
    try { json = JSON.parse(body); } catch (e) { /* keine JSON-Antwort */ }
    const doc = new DOMParser().parseFromString(`<table><tbody>${json?.template || ''}</tbody></table>`, 'text/html');
    const rows = [...doc.querySelectorAll('tbody tr')].map((tr) => ({
      name: (tr.querySelector('td a') || tr.querySelector('td')).textContent.replace(/\s+/g, ' ').trim(),
      times: [...tr.querySelectorAll('woltlab-core-date-time')].map((t) => t.getAttribute('date')),
    }));
    return { status: response.status, rows };
  }, { gridView: GRID_VIEW, sortField, sortOrder });
}

async function overflow(page) {
  return page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
}

const sortedDesc = (values) => values.every((v, i) => i === 0 || values[i - 1] >= v);

(async () => {
  for (const name of ['LO_WITH_USER', 'LO_WITH_PASSWORD', 'LO_WITHOUT_USER', 'LO_WITHOUT_PASSWORD']) {
    if (!process.env[name]) throw new Error(`${name} missing`);
  }
  const browser = await chromium.launch();
  const errors = [];

  for (const variant of ['with', 'without']) {
    const user = process.env[variant === 'with' ? 'LO_WITH_USER' : 'LO_WITHOUT_USER'];
    const password = process.env[variant === 'with' ? 'LO_WITH_PASSWORD' : 'LO_WITHOUT_PASSWORD'];
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();
    page.on('pageerror', (e) => errors.push(`${variant}: ${e.message}`));
    await login(page, user, password);

    const response = await page.goto(`${BASE}/index.php?loot-and-order-roster/`, { waitUntil: 'networkidle' });
    check(response.status() === 200, `${variant}: roster HTTP 200`);
    const table = await readTable(page);
    check(table !== null && table.rows.length > 0, `${variant}: roster has rows (${table?.rows.length})`);
    const hint = await page.locator('.lootAndOrderRoster__hint').innerText();
    const allTimes = table.rows.flatMap((r) => r.times);

    if (variant === 'with') {
      check(table.heads.includes(LABEL), `with: column header "${LABEL}"`);
      check(table.heads.indexOf(LABEL) === table.heads.length - 1, 'with: column is the last one');
      check(table.rows.every((r) => r.times.length === 1), 'with: every row has one date-time');
      check(hint.includes('Ob ein Charakter gerade spielt'), 'with: hint about the API limit shown');
      // <woltlab-core-date-time> zeichnet seinen Text in ein Shadow DOM (relativ, z. B. „Vor 1 Stunde“)
      const shown = await page.evaluate(() => [...document.querySelectorAll('#content tbody woltlab-core-date-time')]
        .map((t) => ((t.shadowRoot && t.shadowRoot.querySelector('time')) || t).textContent.replace(/\s+/g, ' ').trim()));
      check(shown.length > 0 && shown.every((t) => t !== ''), `with: date-time rendered as text (${shown.join(' | ')})`);
      const desc = await apiRows(page, 'lastLogin', 'DESC');
      const descTimes = desc.rows.map((r) => r.times[0]);
      check(desc.status === 200 && desc.rows.length === table.rows.length, 'with: API rows sorted by lastLogin HTTP 200');
      check(sortedDesc(descTimes), `with: API DESC order newest first (${descTimes.join(', ')})`);
      const asc = await apiRows(page, 'lastLogin', 'ASC');
      check(JSON.stringify(asc.rows.map((r) => r.times[0])) === JSON.stringify([...descTimes].reverse()), 'with: API ASC is reverse of DESC');
      // Klick auf den Spaltenkopf sortiert über die Oberfläche
      await page.locator('#content thead th', { hasText: LABEL }).locator('button, a').first().click();
      await page.waitForLoadState('networkidle');
      await page.waitForTimeout(500);
      const clicked = (await readTable(page)).rows.map((r) => r.times[0]);
      check(sortedDesc(clicked) || sortedDesc([...clicked].reverse()), `with: header click sorts (${clicked.join(', ')})`);
    } else {
      check(!table.heads.includes(LABEL), 'without: no column header');
      check(allTimes.length === 0, 'without: no date-time in the table');
      check(!hint.includes('Ob ein Charakter gerade spielt'), 'without: no hint');
      const html = await page.content();
      check(!html.includes('lastLogin'), 'without: "lastLogin" nowhere in the page');
      const defaultOrder = table.rows.map((r) => r.name);
      const viaUrl = await page.goto(`${BASE}/index.php?loot-and-order-roster/&sortField=lastLogin&sortOrder=DESC`, { waitUntil: 'networkidle' });
      const urlTable = await readTable(page);
      check(viaUrl.status() === 200 && urlTable.rows.flatMap((r) => r.times).length === 0, 'without: sortField=lastLogin via URL ignored, HTTP 200, no dates');
      check(JSON.stringify(urlTable.rows.map((r) => r.name)) === JSON.stringify(defaultOrder), 'without: URL sort keeps default order');
      const api = await apiRows(page, 'lastLogin', 'DESC');
      check(api.status === 200 && api.rows.every((r) => r.times.length === 0), 'without: API sortField=lastLogin HTTP 200, no dates');
      check(JSON.stringify(api.rows.map((r) => r.name)) === JSON.stringify(defaultOrder), 'without: API sort by lastLogin ignored (default order)');
    }

    check(await overflow(page) <= 0, `${variant}: no horizontal overflow at 1440 px`);
    if (SHOTS) await page.screenshot({ path: `${SHOTS}/roster-last-login-${variant}-1440.png`, fullPage: true });
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto(`${BASE}/index.php?loot-and-order-roster/`, { waitUntil: 'networkidle' });
    check(await overflow(page) <= 0, `${variant}: no horizontal overflow at 390 px`);
    if (SHOTS) await page.screenshot({ path: `${SHOTS}/roster-last-login-${variant}-390.png`, fullPage: true });
    await context.close();
  }

  check(errors.length === 0, `no page errors${errors.length ? `: ${errors.join(' | ')}` : ''}`);
  await browser.close();
  console.log(`check-roster-last-login: ${checks} checks, ${failed} failed`);
  process.exit(failed === 0 ? 0 : 1);
})().catch((e) => {
  console.error(e);
  process.exit(1);
});
