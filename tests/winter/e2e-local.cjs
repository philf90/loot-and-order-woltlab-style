'use strict';
// Oberflächenprüfung des Winter-Pakets auf der lokalen Testinstanz (scripts/testenv/, Stil, Roster und Winter installiert,
// Willkommensbanner aus create-hero-box.cjs). Ändert die Winter-Optionen im ACP und stellt die Vorgaben wieder her.
//   node tests/winter/e2e-local.cjs [baseUrl] [screenshotDir]
// Liegt heute außerhalb des voreingestellten Zeitraums (01.12.–06.01.), setzt der Test ihn vorher auf gestern bis morgen
// und am Ende zurück. „Heute“ gilt in der Zeitzone des Aufrufs; sie muss zur Instanz passen (TZ=Europe/Berlin).
const path = require('path');
const { chromium } = require('playwright');
const { acpLogin } = require('../../scripts/testenv/acp-login.cjs');

const BASE = (process.argv[2] || 'http://localhost').replace(/\/$/, '');
const SHOTS = process.argv[3];
if (!/^http:\/\/(localhost|127\.0\.0\.1)$/.test(BASE)) throw new Error('local instance only');

let ok = 0;
const failed = [];
const check = (name, pass, detail = '') => {
  if (pass) ok++; else failed.push(name);
  console.log(`${pass ? 'ok  ' : 'FAIL'} ${name}${detail === '' ? '' : ` (${detail})`}`);
};
const day = (offset) => {
  const d = new Date(Date.now() + offset * 86400000);
  return `${String(d.getDate()).padStart(2, '0')}.${String(d.getMonth() + 1).padStart(2, '0')}.`;
};
const isWinter = async (page, url = `${BASE}/`) => {
  await page.goto(url, { waitUntil: 'load' });
  return page.evaluate(() => document.documentElement.classList.contains('loWinter') && !!document.querySelector('script[src*="winter.js"]'));
};
const geometry = (page) => page.evaluate(() => JSON.stringify([...document.querySelectorAll('#pageContainer *')]
  .filter((e) => !e.matches('.loWinterSnow, .loWinterToggle'))
  .map((e) => { const r = e.getBoundingClientRect(); return [r.x, r.y, r.width, r.height].map(Math.round); })));
const covered = (page) => page.evaluate(() => [...document.querySelectorAll('a, button, input')].filter((e) => {
  const r = e.getBoundingClientRect();
  if (!r.width || r.top < 0 || r.bottom > innerHeight || !e.checkVisibility({ opacityProperty: true, visibilityProperty: true })) return false;
  const hit = document.elementFromPoint(r.x + r.width / 2, r.y + r.height / 2);
  return hit && (hit.matches('.loWinterSnow, .loWinterToggle')) && hit !== e;
}).map((e) => e.textContent.trim() || e.className));

async function viewport(browser, [width, height]) {
  const context = await browser.newContext({ viewport: { width, height } });
  const page = await context.newPage();
  const errors = [];
  const bad = [];
  page.on('pageerror', (e) => errors.push(e.message));
  page.on('response', (r) => { if (/winter/i.test(r.url()) && r.status() !== 200) bad.push(`${r.status()} ${r.url()}`); });
  const loaded = new Set();
  page.on('response', (r) => { if (/lootandorder\/winter/.test(r.url())) loaded.add(path.basename(new URL(r.url()).pathname)); });
  const active = await isWinter(page);
  await page.waitForTimeout(700);
  const caps = await page.evaluate(() => ['.box.loHero', '.main > .layoutBoundary', '.pageHeaderPanel']
    .map((s, i) => getComputedStyle(document.querySelector(s), i === 2 ? '::after' : '::before').borderImageSource.includes('.svg')));
  const wide = width >= 1025;
  check(`${width}: aktiv, Hauben an den vorgesehenen Stellen`, active && caps[0] && caps[1] === wide && caps[2] === wide, caps.join());
  check(`${width}: Grafiken und Skript geladen`, !bad.length && loaded.has('winter.js') && loaded.has('cap-ice.svg'), [...loaded, ...bad].join());
  // warten statt einmal ablesen: Auf einem ausgelasteten Rechner kommt das erste Bild später (CI, 2026-12-25)
  check(`${width}: Schneefall gezeichnet`, await page.waitForFunction(() => {
    const c = document.querySelector('.loWinterSnow');
    return c.getContext('2d').getImageData(0, 0, c.width, c.height).data.some((v) => v > 0);
  }, null, { polling: 100, timeout: 15000 }).then(() => true, () => false));
  // Kopfleiste ausgespart (ab 0.1.4): schmal beginnt die Zeichenfläche unter der fixierten Leiste
  const [bar, top, bottom, area] = await page.evaluate(() => {
    const r = (s) => document.querySelector(s).getBoundingClientRect();
    return [r('#pageHeader').bottom, r('.loWinterSnow').top, r('.loWinterSnow').bottom, r('#pageHeaderContainer').bottom].map(Math.round);
  });
  check(`${width}: Kopfleiste ausgespart, Schnee endet mit dem Kopfbild`, wide ? top === 0 : top === bar && bar > 0 && bottom === area, [bar, top, bottom, area].join());
  const hits = await covered(page);
  check(`${width}: nichts verdeckt`, !hits.length, hits.join());
  if (SHOTS) await page.screenshot({ path: path.join(SHOTS, `winter-${width}.png`) });
  // Kopfleiste bleibt beim Scrollen stehen, Schalter und Schnee wandern mit dem Kopfbild darunter durch (ab 0.1.3)
  await page.evaluate(() => { document.body.style.minHeight = '4000px'; });
  const over = new Set();
  let passed = 0;
  for (let y = 0; y <= 480; y += 12) {
    await page.evaluate((top) => scrollTo(0, top), y);
    for (const name of await covered(page)) over.add(`${name} bei ${y}`);
    const top = await page.evaluate(() => document.querySelector('.loWinterToggle').getBoundingClientRect().bottom);
    if (top < 0) passed++;
    if (SHOTS && width === 390 && y === 156) await page.screenshot({ path: path.join(SHOTS, `winter-${width}-scroll.png`) });
  }
  check(`${width}: beim Scrollen nichts verdeckt`, !over.size && passed > 0, [...over].slice(0, 4).join());
  await page.evaluate(() => { scrollTo(0, 0); document.body.style.minHeight = ''; });
  const winter = await geometry(page);
  await page.evaluate(() => document.documentElement.classList.remove('loWinter'));
  check(`${width}: Layout unverändert`, winter === await geometry(page));
  check(`${width}: kein seitliches Scrollen`, await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
  check(`${width}: keine Skriptfehler`, !errors.length, errors.join(' | '));
  await context.close();
}

// Der Schalter liegt auf schmalen Bildschirmen neben dem Logo, nicht darauf (Logo mittig, 112 px breit; ab 0.1.4)
async function beside(browser) {
  for (const width of [430, 412, 390, 360, 320]) {
    const context = await browser.newContext({ viewport: { width, height: 700 } });
    const page = await context.newPage();
    await isWinter(page);
    const box = await page.locator('.loWinterToggle').boundingBox();
    check(`${width}: Schalter neben dem Logo, mindestens 24 px hoch`, box.x >= width / 2 + 56 && box.x + box.width <= width && box.height >= 24,
      `${Math.round(box.x)}–${Math.round(box.x + box.width)}, ${Math.round(box.height)} hoch`);
    await context.close();
  }
}

async function behaviour(browser) {
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  const page = await context.newPage();
  await isWinter(page);
  const toggle = page.locator('.loWinterToggle');
  const snow = page.locator('.loWinterSnow');
  check('Schalter: Beschriftung', (await toggle.textContent()) === 'Schnee ausschalten');
  await toggle.click();
  check('Schalter: Schneefall aus', !(await snow.isVisible()) && (await toggle.textContent()) === 'Schnee einschalten');
  await page.reload();
  check('Schalter: Wahl bleibt nach Neuladen', !(await snow.isVisible()));
  await toggle.focus();
  await page.keyboard.press('Enter');
  check('Schalter: per Tastatur wieder an', await snow.isVisible());
  const frames = () => page.evaluate(async () => {
    const c = document.querySelector('.loWinterSnow').getContext('2d');
    let n = 0; const original = c.clearRect; c.clearRect = function (...a) { n++; return original.apply(this, a); };
    await new Promise((r) => { setTimeout(r, 600); }); c.clearRect = original; return n;
  });
  // bis zu 10 Messungen, bis die Bewegung läuft bzw. steht (langsame Rechner)
  const measure = async (done) => { let n; for (let i = 0; i < 10; i++) { n = await frames(); if (done(n)) break; } return n; };
  const shown = await measure((n) => n > 5);
  await page.evaluate(() => { document.body.style.minHeight = '4000px'; scrollTo(0, 2500); });
  await page.waitForTimeout(200);
  const hidden = await measure((n) => n === 0);
  check('Schneefall pausiert, wenn der Kopf weggescrollt ist', shown > 5 && hidden === 0, `${shown}/${hidden}`);
  await context.close();

  const calm = await browser.newContext({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
  const q = await calm.newPage();
  check('Weniger Bewegung: Hauben ja, Schneefall und Schalter nein', (await isWinter(q))
    && !(await q.locator('.loWinterSnow').isVisible()) && !(await q.locator('.loWinterToggle').isVisible()));
  await calm.close();
}

const PRESET = { from: '01.12.', to: '06.01.' };
const today = new Date();
const inPreset = today.getMonth() === 11 || (today.getMonth() === 0 && today.getDate() <= 6);
const SEASON = inPreset ? PRESET : { from: day(-1), to: day(1) };

async function optionsPage(browser) {
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  const page = await context.newPage();
  page.setDefaultTimeout(20000);
  await acpLogin(page, BASE);
  check('ACP bleibt ohne Winter', !(await page.evaluate(() => document.documentElement.classList.contains('loWinter'))));
  const links = await page.$$eval('a[href*="index.php?option/"]', (as) => [...new Set(as.map((a) => a.href))]);
  let url;
  for (const l of links) {
    await page.goto(l);
    if (await page.locator('input[name="values[lootandorder_winter_from]"]').count()) { url = l; break; }
  }
  if (!url) throw new Error('winter options not found in ACP');
  const save = async ({ enable = 1, from = SEASON.from, to = SEASON.to }) => {
    await page.goto(url, { waitUntil: 'networkidle' });
    await page.evaluate(({ enable, from, to }) => {
      document.querySelector(`input[name="values[lootandorder_winter_enable]"][value="${enable}"]`).checked = true;
      for (const [k, v] of Object.entries({ from, to })) {
        const e = document.querySelector(`input[name="values[lootandorder_winter_${k}]"]`);
        e.disabled = false; e.value = v;
      }
    }, { enable, from, to });
    await Promise.all([page.waitForNavigation(), page.locator('#content form .formSubmit [type=submit]').first().click()]);
    await page.waitForLoadState('networkidle');
    return page.locator('.innerError').allInnerTexts();
  };
  return { context, page, url, save };
}

async function acp(browser, { context, page, url, save }) {
  const guestContext = await browser.newContext();
  const guest = await guestContext.newPage();
  await page.goto(url, { waitUntil: 'networkidle' });
  const tab = await page.locator('input[name="values[lootandorder_winter_from]"]').evaluate((e) => e.closest('.tabMenuContent')?.id);
  if (tab) await page.locator(`a[href$="#${tab}"]`).first().click();
  if (SHOTS) await page.screenshot({ path: path.join(SHOTS, 'winter-acp.png') });
  try {
    check('Optionen: Zeitraum heute bis heute', !(await save({ from: day(0), to: day(0) })).length && await isWinter(guest));
    check('Optionen: Zeitraum ab morgen → aus', !(await save({ from: day(1), to: day(20) })).length && !(await isWinter(guest)));
    check('Optionen: Zeitraum bis gestern → aus', !(await save({ from: day(-20), to: day(-1) })).length && !(await isWinter(guest)));
    check('Optionen: abgeschaltet → aus', !(await save({ enable: 0 })).length && !(await isWinter(guest)));
    const errors = await save({ from: '1. Dezember' });
    check('Optionen: falsches Format wird abgelehnt', errors.length === 1, errors.join());
  } finally {
    await save({});
  }
  check('Optionen: Zeitraum wieder aktiv', await isWinter(guest));

  // Benutzerprofil: zwei Inhaltsflächen, nur die erste hat eine obere Rahmenleiste
  await guest.setViewportSize({ width: 1440, height: 900 });
  await isWinter(guest, `${BASE}/index.php?user/1/`);
  const areas = await guest.evaluate(() => [...document.querySelectorAll('.main > .layoutBoundary')]
    .map((e) => getComputedStyle(e, '::before').borderImageSource.includes('.svg')));
  check('Profil: Schnee nur auf der ersten Inhaltsfläche', areas.join() === 'true,false', areas.join());

  // angemeldet: Benutzermenü liegt über dem Schnee
  check('Angemeldet: aktiv', await isWinter(page));
  await page.locator('#topMenu .userPanelItems > li > a, .userPanel .userPanelItems a').first().click();
  await page.waitForTimeout(800);
  const blocked = await covered(page);
  check('Angemeldet: Menü nicht verdeckt', !blocked.length, blocked.join());
  if (SHOTS) await page.screenshot({ path: path.join(SHOTS, 'winter-user.png') });
  if (!inPreset) await save(PRESET);
  await context.close();
  await guestContext.close();
}

(async () => {
  const browser = await chromium.launch();
  const options = await optionsPage(browser);
  if (!inPreset) await options.save({});
  await Promise.all([[1920, 1000], [1440, 900], [1024, 900], [768, 900], [390, 844]].map((v) => viewport(browser, v)).concat(behaviour(browser), beside(browser)));
  await acp(browser, options);
  await browser.close();
  console.log(`winter e2e: ${ok}/${ok + failed.length}${failed.length ? ' FAILED' : ' OK'}`);
  process.exit(failed.length ? 1 : 0);
})().catch((e) => { console.error('FAILED:', e); process.exit(1); });
