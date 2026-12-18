'use strict';
// Oberflächenprüfung der Spezialisierungs-Symbole (Roster 0.20.0) auf einer LOKALEN Testinstanz, nur lesend:
//   node scripts/testenv/check-specialization-icons.cjs <m01-id> <m03-id> <m07-id> [baseUrl] [screenshotDir]
// Voraussetzung: Charaktere aus scripts/testenv/seed-character-recipes.php, mit TestAdmin verknüpft und mit
// Spezialisierung m01 184 (Vergeltung), m03 613 (Disziplin), m07 134 (Wilder Kampf); Symbole `spec-<id>` gespeichert
// (Gildenabgleich bzw. CharacterArmory::storeGameIcons()). Prüft „Meine Charaktere“, das Gilden-Roster (m01 und m03 sind
// Gildenmitglieder) und die Armory-Seiten (Kopf und Talente) bei 1440 px und iPhone 13: Symbol vorhanden, vom eigenen
// Server geladen (56 × 56), Reihenfolge Rollen-Symbol → Spezialisierungs-Symbol → Name, keine Konsolenfehler, keine
// fehlgeschlagenen Anfragen, keine Anfrage an fremde Hosts.
const fs = require('fs');
const path = require('path');
const { chromium, devices } = require('playwright');

const [m01Arg, m03Arg, m07Arg, baseArg, shotsArg] = process.argv.slice(2);
if (!m01Arg || !m03Arg || !m07Arg) {
  console.error('usage: check-specialization-icons.cjs <m01-id> <m03-id> <m07-id> [baseUrl] [screenshotDir]');
  process.exit(2);
}
const IDS = { m01: Number(m01Arg), m03: Number(m03Arg), m07: Number(m07Arg) };
const SPEC = { m01: 184, m03: 613, m07: 134 };
const BASE = (baseArg || 'http://localhost').replace(/\/$/, '');
const HOST = new URL(BASE).host;
const SHOTS = shotsArg || '';
const STATE = process.env.WSC_TESTENV_STATE || '/var/lib/wsc-testenv';
const USER = process.env.WSC_ADMIN_USER || 'TestAdmin';
const PASSWORD = process.env.WSC_ADMIN_PASSWORD || fs.readFileSync(path.join(STATE, 'admin-password'), 'utf8').trim();

let checks = 0;
let failed = 0;
function check(ok, label) {
  checks++;
  if (!ok) failed++;
  console.log(`${ok ? 'ok' : 'FAIL'}: ${label}`);
}

async function login(page) {
  await page.goto(`${BASE}/index.php?login/`, { waitUntil: 'networkidle' });
  await page.fill('#content input[name=username]', USER);
  await page.fill('#content input[name=password]', PASSWORD);
  const nav = page.waitForNavigation({ waitUntil: 'networkidle' });
  await page.click('#content .formSubmit input[type=submit], #content .formSubmit button[type=submit]');
  await nav;
  if (await page.locator('#content input[name=password]').count()) throw new Error(`frontend login failed for ${USER}`);
}

// Alle Spezialisierungs-Symbole unter einem Selektor: Schlüssel, geladen, Größe, Reihenfolge in .lootAndOrderRoleText
async function icons(page, scope) {
  return page.evaluate((scope) => [...document.querySelectorAll(`${scope} img[src*="key=spec-"]`)].map((img) => {
    const text = img.closest('.lootAndOrderRoleText');
    const kids = text ? [...text.children] : [];
    const i = kids.indexOf(img);
    return {
      key: new URL(img.src).searchParams.get('key'),
      host: new URL(img.src).host,
      loaded: img.complete && img.naturalWidth === 56 && img.naturalHeight === 56,
      width: img.getBoundingClientRect().width,
      alt: img.getAttribute('alt'),
      title: img.getAttribute('title'),
      // in Rolle/Spezialisierung: davor das Rollen-Symbol, danach der Name
      order: text ? (i > 0 && kids[i - 1].classList.contains('lootAndOrderRoleIcon') && kids[i + 1] && kids[i + 1].tagName === 'SPAN') : null,
    };
  }), scope);
}

async function run(browser, label, contextOptions) {
  const context = await browser.newContext(contextOptions);
  const page = await context.newPage();
  const errors = [];
  const foreign = new Set();
  const bad = [];
  page.on('console', (m) => { if (m.type() === 'error') errors.push(m.text()); });
  page.on('pageerror', (e) => errors.push(String(e)));
  page.on('request', (r) => { const h = new URL(r.url()).host; if (h !== HOST && !r.url().startsWith('data:')) foreign.add(h); });
  page.on('response', (r) => { if (r.status() >= 400) bad.push(`${r.status()} ${r.url()}`); });
  await login(page);

  // „Meine Charaktere“: alle drei mit Symbol
  await page.goto(`${BASE}/index.php?loot-and-order-character-list/`, { waitUntil: 'networkidle' });
  let list = await icons(page, '#content .lootAndOrderCharacterList__role');
  check(list.map((i) => i.key).sort().join() === ['spec-134', 'spec-184', 'spec-613'].join(), `${label} my characters: 3 spec icons (${list.map((i) => i.key)})`);
  check(list.every((i) => i.loaded && i.host === HOST && i.width === 20 && i.alt === '' && i.order === true), `${label} my characters: loaded locally, 20 px, decorative, after the role icon`);
  if (SHOTS) await page.screenshot({ path: path.join(SHOTS, `${label}-my-characters.png`), fullPage: true });

  // Gilden-Roster: m01 und m03 (Gildenmitglieder)
  await page.goto(`${BASE}/index.php?loot-and-order-roster/`, { waitUntil: 'networkidle' });
  const roster = await icons(page, '#content');
  check(roster.map((i) => i.key).sort().join() === ['spec-184', 'spec-613'].join(), `${label} roster: spec icons of the 2 guild members (${roster.map((i) => i.key)})`);
  check(roster.every((i) => i.loaded && i.order === true), `${label} roster: loaded, after the role icon`);
  if (SHOTS) await page.screenshot({ path: path.join(SHOTS, `${label}-roster.png`), fullPage: true });

  // Armory: Kopf mit der gewählten Spezialisierung, Talente mit einem Symbol je Baum mit ID
  for (const [name, id] of Object.entries(IDS)) {
    await page.goto(`${BASE}/index.php?loot-and-order-character/${id}/`, { waitUntil: 'networkidle' });
    const head = await icons(page, '.contentHeader');
    check(head.length === 1 && head[0].key === `spec-${SPEC[name]}` && head[0].loaded && head[0].order === true, `${label} armory ${name}: header spec-${SPEC[name]}`);
    const trees = await page.evaluate(() => [...document.querySelectorAll('.lootAndOrderArmory__panel dl dt')].map((dt) => {
      const img = dt.querySelector('img.lootAndOrderGameIcon');
      return { name: dt.textContent.trim(), key: img ? new URL(img.src).searchParams.get('key') : null, loaded: img ? img.complete && img.naturalWidth === 56 : false, none: !!dt.querySelector('.lootAndOrderGameIcon--none') };
    }).filter((t) => t.key !== null || t.none));
    check(trees.length > 0 && trees.every((t) => t.key !== null && t.loaded), `${label} armory ${name}: talent trees with icons (${trees.map((t) => `${t.name}=${t.key}`).join(', ')})`);
    // je Baum stehen Begriff und Wert auf einer Zeile (Core: dt float left, dd float right; 0.20.0 clear: both)
    const rows = await page.evaluate(() => [...document.querySelectorAll('.lootAndOrderArmory__talents > dt')].map((dt) => {
      const dd = dt.nextElementSibling;
      return Math.abs(dt.getBoundingClientRect().top - dd.getBoundingClientRect().top) < 1 && dt.getBoundingClientRect().left === dt.parentElement.getBoundingClientRect().left;
    }));
    check(rows.length === trees.length && rows.every(Boolean), `${label} armory ${name}: each talent row aligned (term left, value on the same line)`);
    if (SHOTS && name === 'm01') await page.screenshot({ path: path.join(SHOTS, `${label}-armory-m01.png`), fullPage: true });
  }

  check(errors.length === 0, `${label}: no console errors${errors.length ? ` (${errors.join(' | ')})` : ''}`);
  check(bad.length === 0, `${label}: no failed requests${bad.length ? ` (${bad.join(' | ')})` : ''}`);
  check(foreign.size === 0, `${label}: no foreign hosts${foreign.size ? ` (${[...foreign].join(', ')})` : ''}`);
  const overflow = await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth);
  check(!overflow, `${label}: no horizontal overflow on the last page`);
  await context.close();
}

(async () => {
  if (SHOTS) fs.mkdirSync(SHOTS, { recursive: true });
  const browser = await chromium.launch();
  try {
    await run(browser, '1440', { viewport: { width: 1440, height: 900 } });
    await run(browser, 'iphone13', { ...devices['iPhone 13'] });
  } finally {
    await browser.close();
  }
  console.log(`check-specialization-icons: ${checks} checks, ${failed} failed`);
  process.exit(failed === 0 ? 0 : 1);
})().catch((e) => { console.error(e); process.exit(1); });
