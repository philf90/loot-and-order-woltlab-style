'use strict';
// Druck, Kontrastmodus und reduzierte Bewegung des Stils (src/scss/_media.scss, Stil 1.1.0) auf einer LOKALEN Testinstanz:
//   node tests/style/media-local.cjs [baseUrl]
// Nur GET nach der Anmeldung. Gegenprobe je Bereich: ohne die Einstellung müssen Schmuckbilder, Rahmenbilder und
// Übergänge vorhanden sein, sonst prüfte der Test nichts.
const { chromium } = require('playwright');
const { acpLogin } = require('../../scripts/testenv/acp-login.cjs');

const BASE = (process.argv[2] || 'http://localhost').replace(/\/$/, '');
if (!/^http:\/\/(localhost|127\.0\.0\.1)(:\d+)?$/.test(BASE)) {
  console.error('nur lokale Testinstanz');
  process.exit(2);
}
const PAGES = {
  Startseite: '/',
  Mitglieder: '/index.php?members-list/',
  Roster: '/index.php?loot-and-order-roster/',
  Rezepte: '/index.php?loot-and-order-recipe-list/',
  Charakter: '/index.php?loot-and-order-character/1/',
  Artikel: '/index.php?article-list/',
};
let failed = 0;
let passed = 0;
function check(name, ok, detail = '') {
  ok ? passed++ : failed++;
  console.log(`${ok ? 'ok  ' : 'FAIL'} ${name}${ok ? '' : ` ${JSON.stringify(detail)}`}`);
}

// Zählt je Seite Elemente rechts außerhalb des Blatts, Schmuckbilder, Rahmenbilder und bewegte Elemente
const measure = () => {
  const width = document.documentElement.clientWidth;
  const out = { over: [], edge: [], images: [], frames: [], moving: [] };
  for (const el of document.querySelectorAll('html, body, body *')) {
    const rect = el.getBoundingClientRect();
    const name = `${el.tagName}.${el.className.baseVal ?? el.className}`;
    if (rect.width > 1 && rect.height > 1 && rect.right > width + 1 && rect.left < 5000) out.over.push(name);
    // Rahmenlinien bündig mit der Blattkante gehen im Druck verloren (gebrochene Blattbreite)
    if (rect.width > 1 && rect.height > 1 && rect.right > width - 1 && rect.left < 5000
      && parseFloat(getComputedStyle(el).borderRightWidth) > 0) out.edge.push(name);
    for (const pseudo of [null, '::before', '::after']) {
      const style = getComputedStyle(el, pseudo);
      if (pseudo && style.content === 'none') continue;
      const max = (value) => Math.max(...value.split(',').map((v) => parseFloat(v) || 0));
      if (max(style.transitionDuration) > 0.01 || (style.animationName !== 'none' && max(style.animationDuration) > 0.01)) out.moving.push(name);
      if (!rect.width || !rect.height) continue;
      if (style.backgroundImage !== 'none' && !/guild-logo-compact/.test(style.backgroundImage)
        && !el.matches('.userProfileCoverPhoto, .userCard__header__background__image')) out.images.push(name);
      if (style.borderImageSource !== 'none') out.frames.push(name);
    }
  }
  return out;
};

(async () => {
  const browser = await chromium.launch({ args: ['--no-proxy-server'] });
  const loginContext = await browser.newContext({ locale: 'de-DE' });
  await acpLogin(await loginContext.newPage(), BASE);
  const storageState = await loginContext.storageState();

  const open = async (path, options, media) => {
    const context = await browser.newContext({ locale: 'de-DE', viewport: { width: 1440, height: 900 }, storageState, ...options });
    const page = await context.newPage();
    const errors = [];
    page.on('pageerror', (e) => errors.push(e.message));
    if (media) await page.emulateMedia({ media });
    const response = await page.goto(BASE + path, { waitUntil: 'load' });
    await page.waitForTimeout(400);
    return { page, errors, status: response.status(), close: () => context.close() };
  };
  const run = async (path, options, media) => {
    const view = await open(path, options, media);
    const result = { status: view.status, errors: view.errors, ...(await view.page.evaluate(measure)) };
    await view.close();
    return result;
  };

  const plain = await run('/', {});
  check('Gegenprobe: normale Ansicht hat Schmuckbilder, Rahmenbilder und Übergänge',
    plain.images.length > 0 && plain.frames.length > 0 && plain.moving.length > 0,
    [plain.images.length, plain.frames.length, plain.moving.length]);

  await Promise.all(Object.entries(PAGES).map(async ([name, path]) => {
    // A4 mit 10 mm Rand: 190 mm = 718 px
    const print = await run(path, { viewport: { width: 718, height: 1000 } }, 'print');
    check(`Druck ${name}: nichts über dem rechten Rand`, print.status === 200 && print.over.length === 0, print.over.slice(0, 4));
    check(`Druck ${name}: keine Rahmenlinie an der Blattkante`, print.edge.length === 0, print.edge.slice(0, 4));
    check(`Druck ${name}: kein Rahmenbild`, print.frames.length === 0, print.frames.slice(0, 4));
    const forced = await run(path, { forcedColors: 'active' });
    check(`Kontrastmodus ${name}: keine Schmuck- und Rahmenbilder, 0 Skriptfehler`,
      forced.images.length + forced.frames.length + forced.errors.length === 0,
      [...forced.images, ...forced.frames, ...forced.errors].slice(0, 4));
    const reduced = await run(path, { reducedMotion: 'reduce' });
    check(`Reduzierte Bewegung ${name}: keine Übergänge`, reduced.moving.length === 0, reduced.moving.slice(0, 4));
  }));

  // Artikelkarten (Startseite, Artikelliste): Der Core schreibt im Druck das volle Datum aus, die Fußzeile der Karte war einzeilig
  const cards = await open(PAGES.Artikel, { viewport: { width: 718, height: 1000 } }, 'print');
  const meta = await cards.page.evaluate(() => [...document.querySelectorAll('.entryCardList__item')].map((card) => {
    const box = (selector) => card.querySelector(selector).getBoundingClientRect();
    const edge = box('.entryCardList__item__meta').right;
    const date = box('.entryCardList__item__meta__time woltlab-core-date-time');
    const icons = box('.entryCardList__item__meta__icons');
    const overlap = icons.width > 0 && date.right > icons.left + 1 && date.bottom > icons.top && date.top < icons.bottom;
    return { cut: Math.round(Math.max(date.right, icons.right) - edge), overlap, buttons: box('.entryCardList__item__buttons').width };
  }));
  check('Druck Artikelkarten: Datum vollständig, nicht über den Symbolen, keine Bedienknöpfe',
    meta.length === 3 && meta.every((m) => m.cut <= 0 && !m.overlap && m.buttons === 0), meta);
  await cards.close();

  // Benutzerkarten: gleicher Grund (Core: eine Zeile, Rest verborgen)
  const users = await open(PAGES.Mitglieder, { viewport: { width: 718, height: 1000 } }, 'print');
  const hidden = await users.page.evaluate(() => [...document.querySelectorAll('.userCard__details dd')].map((dd) => {
    const date = dd.querySelector('woltlab-core-date-time');
    return date ? Math.round(Math.max(...[...date.getClientRects()].map((r) => r.bottom)) - dd.getBoundingClientRect().bottom) : 0;
  }));
  check('Druck Benutzerkarten: Datum vollständig', hidden.length > 0 && hidden.every((h) => h <= 2), hidden);
  await users.close();

  // Metallrahmen (12 px) ohne Rahmenbild: 1 px statt breiter Balken; Forum gibt es auf der lokalen Instanz nicht
  for (const [name, options, media] of [['Druck', { viewport: { width: 718, height: 1000 } }, 'print'], ['Kontrastmodus', { forcedColors: 'active' }, null]]) {
    const list = await open(PAGES.Artikel, options, media);
    const width = await list.page.locator('.content > .entryCardList__container').evaluate((el) => getComputedStyle(el).borderLeftWidth);
    check(`${name} Artikelliste: Rahmen 1 px`, width === '1px', width);
    await list.close();
  }

  const more = await run('/', { contrast: 'more' });
  check('Erhöhter Kontrast: Hintergrundbilder weg, Rahmen (Fläche der Schaltflächen) bleiben',
    more.images.length === 0 && more.frames.length > 0, [more.images.slice(0, 4), more.frames.length]);

  // Kontrastmodus: Schaltflächen und aktiver Reiter erkennbar; Logo auf dem Handy bleibt
  let view = await open('/index.php?members-list/', { forcedColors: 'active' });
  const outline = (selector) => view.page.locator(selector).first().evaluate((el) => {
    const s = getComputedStyle(el);
    return `${s.outlineStyle} ${s.outlineWidth}`;
  });
  check('Kontrastmodus: Schaltfläche mit Kontur', (await outline('.main .button')) === 'solid 1px', await outline('.main .button'));
  check('Kontrastmodus: aktiver Reiter markiert', (await outline('.mainMenu li.active > a')) === 'solid 2px');
  await view.close();
  view = await open('/', { forcedColors: 'active', viewport: { width: 390, height: 844 } });
  check('Kontrastmodus Handy: Kopflogo bleibt', /guild-logo-compact/.test(await view.page.locator('.pageHeaderContainer')
    .evaluate((el) => getComputedStyle(el, '::before').backgroundImage)));
  await view.close();

  // Core-Dialoge warten auf animationend/transitionend: müssen sich weiter öffnen und schließen lassen
  view = await open('/index.php?loot-and-order-roster/', { reducedMotion: 'reduce' });
  await view.page.waitForLoadState('networkidle');
  await view.page.locator('.gridView__filterButton button').click();
  await view.page.locator('dialog[open]').waitFor({ timeout: 10000 });
  await view.page.keyboard.press('Escape');
  await view.page.waitForFunction(() => !document.querySelector('dialog[open]'), null, { timeout: 10000 }).catch(() => {});
  check('Reduzierte Bewegung: Filterdialog öffnet und schließt',
    (await view.page.locator('dialog[open]').count()) === 0 && view.errors.length === 0, view.errors);
  await view.close();

  await browser.close();
  console.log(`${passed} ok, ${failed} fehlgeschlagen`);
  process.exit(failed ? 1 : 0);
})().catch((error) => {
  console.error('ABBRUCH', error.message);
  process.exit(1);
});
