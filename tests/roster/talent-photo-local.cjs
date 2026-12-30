'use strict';
// Talentbaum und Gildenfoto (Roster ab 0.27.0, Stil ab 1.1.6; Pergament und Mitte: 0.27.1 und 1.1.7) im Browser auf einer LOKALEN Testinstanz mit den Testdaten aus
// scripts/testenv/seed-character-recipes.php: 390, 768, 1024, 1025 und 1440 px, im Stil „Loot & Order“ und im Core-Stil; dazu
// Tooltip, Dialog, Tastatur, die Armory einer Bewerbung und Gäste.
//   sudo -E node tests/roster/talent-photo-local.cjs
// Schreibt auf der Instanz direkt in die Datenbank (mysql, als root). Der Browser erreicht nur localhost. E2E_SHOTS=<Ordner>
// legt Bildschirmfotos ab. axe-core wie in tests/raids/leadership-local.cjs.
const { execFileSync } = require('child_process');
const { chromium } = require('playwright');
const { acpLogin } = require('../../scripts/testenv/acp-login.cjs');

const BASE = 'http://localhost';
const AXE = [() => require.resolve('axe-core/axe.min.js'), () => require.resolve('../qa/node_modules/axe-core/axe.min.js')]
  .map((f) => { try { return f(); } catch { return null; } }).find(Boolean);
if (!AXE) throw new Error('axe-core missing (npm ci --prefix tests/qa)');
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
  check(`axe: ${label}`, result.violations.length === 0 && result.passes.length > 0,
    result.violations.map((v) => [v.id, v.nodes.length, v.nodes[0].target, v.nodes[0].failureSummary]));
}

const inspectTalents = () => {
  const panel = document.querySelector('.lootAndOrderArmory__panel--talents');
  const rect = (el) => el.getBoundingClientRect();
  const width = document.documentElement.clientWidth;
  const trees = [...panel.querySelectorAll('.lootAndOrderTalentTree')];
  const open = trees.filter((t) => t.checkVisibility());
  const buttons = open.flatMap((t) => [...t.querySelectorAll('.lootAndOrderTalent')]);
  // Verbindungen: Mitte der Linie = Mitte eines Talents, beide Enden unter einem Symbol
  const badLinks = open.flatMap((t) => [...t.querySelectorAll('.lootAndOrderTalentTree__link')].filter((link) => {
    const l = rect(link);
    const vertical = link.classList.contains('lootAndOrderTalentTree__link--vertical');
    const icons = [...t.querySelectorAll('.lootAndOrderTalent__icon')].map(rect);
    const end = (x, y) => icons.some((i) => x >= i.left && x <= i.right && y >= i.top && y <= i.bottom
      && Math.abs(vertical ? (i.left + i.right) / 2 - x : (i.top + i.bottom) / 2 - y) <= 1);
    return vertical ? !(end(l.left + l.width / 2, l.top) && end(l.left + l.width / 2, l.bottom)) : !(end(l.left, l.top + l.height / 2) && end(l.right, l.top + l.height / 2));
  }));
  return {
    trees: trees.length,
    open: open.map((t) => t.getAttribute('aria-label')),
    // Zeilen, auf die sich die offenen Bäume verteilen
    rows: new Set(open.map((el) => Math.round(rect(el).top))).size,
    collapsed: [...panel.querySelectorAll('details')].filter((d) => d.checkVisibility()).map((d) => [d.open, d.querySelector('summary').innerText.replace(/\s+/g, ' ').trim()]),
    points: open.map((t) => [...t.querySelectorAll('.lootAndOrderTalent__rank')].reduce((s, r) => s + Number(r.textContent.split('/')[0]), 0)),
    small: buttons.filter((b) => rect(b).width < 44 || rect(b).height < 44).length,
    outside: [...panel.querySelectorAll('*')].filter((el) => el.checkVisibility() && rect(el).right > width + 0.5 && !el.closest('.lootAndOrderTalent__label')).map((el) => el.className),
    scroll: document.documentElement.scrollWidth > width,
    badLinks: badLinks.length,
    links: open.reduce((s, t) => s + t.querySelectorAll('.lootAndOrderTalentTree__link').length, 0),
    broken: buttons.map((b) => b.querySelector('img')).filter((i) => i && i.complete && !i.naturalWidth).length,
    // Mitte jedes offenen Baums: nebeneinander mittig als Gruppe, untereinander jeder für sich (ab 0.27.1)
    offCenter: (() => {
      const p = rect(panel);
      const rows = {};
      for (const box of open.map((el) => el.closest('.lootAndOrderTalentTrees__tree')).map(rect)) (rows[Math.round(box.top)] ??= []).push(box);
      return Math.max(...Object.values(rows).map((r) => Math.abs((Math.min(...r.map((b) => b.left)) + Math.max(...r.map((b) => b.right))) / 2 - (p.left + p.right) / 2)));
    })(),
    name: buttons[0].innerText.replace(/\s+/g, ' ').trim(),
  };
};
// Flächen der Armory (Stil ab 1.1.7): Ausrüstung und alle Bereiche auf Pergament, die Figur ab 1.1.8 ohne eigenen Hintergrund
const inspectSheets = () => {
  const bg = (el) => getComputedStyle(el).backgroundImage;
  const sheets = [document.querySelector('.section.lootAndOrderArmory'), ...document.querySelectorAll('.lootAndOrderArmory__panel')];
  return {
    sheets: sheets.length,
    parchment: sheets.filter((el) => bg(el).includes('parchment-light.webp')).length,
    figureFree: ['.lootAndOrderArmory__figure', '.lootAndOrderArmory__figure img'].every((selector) => {
      const el = document.querySelector(selector);
      return !el || (bg(el) === 'none' && getComputedStyle(el).backgroundColor === 'rgba(0, 0, 0, 0)' && getComputedStyle(el).borderTopWidth === '0px');
    }),
  };
};
const inspectPhoto = () => {
  const scene = document.querySelector('.lootAndOrderGuildPhoto__scene');
  const stage = scene.querySelector('.lootAndOrderGuildPhoto__stage').getBoundingClientRect();
  const caption = scene.querySelector('.lootAndOrderGuildPhoto__caption').getBoundingClientRect();
  const figures = [...scene.querySelectorAll('img')];
  return {
    figures: figures.length,
    loaded: figures.every((i) => i.complete && i.naturalWidth > 0),
    outside: figures.map((i) => i.getBoundingClientRect()).filter((r) => r.left < stage.left - 1 || r.right > stage.right + 1 || r.top < stage.top - 1 || r.bottom > stage.bottom + 1).length,
    ratio: stage.width / stage.height,
    captionBelow: caption.top >= stage.bottom - 1,
    names: document.querySelectorAll('.lootAndOrderGuildPhoto__names a').length,
    smallNames: [...document.querySelectorAll('.lootAndOrderGuildPhoto__names a')].filter((a) => a.closest('li').getBoundingClientRect().height < 20).length,
    scroll: document.documentElement.scrollWidth > document.documentElement.clientWidth,
    background: getComputedStyle(scene).backgroundImage,
  };
};

(async () => {
  const characterID = sql("SELECT characterID FROM wcf1_lootandorder_character WHERE slug = 'm01-surname'");
  // Bewerbung mit demselben Armory-Stand
  sql(`DELETE FROM wcf1_lootandorder_application;
    INSERT INTO wcf1_lootandorder_application (applicationID, status, accessTokenHash, accountHash, region, characterName, level, classID,
      raceID, characterUpdated, roles, playDays, experience, motivation, time, lastActivity) VALUES
      (1, 'new', 'a1', 'b1', 'eu', 'Bewerbereins', 42, 2, 2, UNIX_TIMESTAMP(), 'damage', 'mon', 'x', 'x', UNIX_TIMESTAMP(), UNIX_TIMESTAMP());
    INSERT INTO wcf1_lootandorder_application_armory (applicationID, data, lastFetch, lastAttempt, status)
      SELECT 1, data, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'ok' FROM wcf1_lootandorder_character_armory WHERE characterID = ${characterID};`);
  const styles = { 'Loot & Order': sql('SELECT styleID FROM wcf1_style WHERE isDefault = 1'), Core: sql('SELECT MIN(styleID) FROM wcf1_style WHERE isDefault = 0') };

  const browser = await chromium.launch({ args: ['--no-proxy-server', '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE localhost'] });
  const login = await browser.newContext({ locale: 'de-DE' });
  await acpLogin(await login.newPage(), BASE);
  const storageState = await login.storageState();
  const errors = [];
  const open = async (path, width, options = { storageState }) => {
    const context = await browser.newContext({ locale: 'de-DE', viewport: { width, height: 900 }, reducedMotion: 'reduce', ...options });
    const page = await context.newPage();
    page.on('pageerror', (e) => errors.push(e.message));
    const response = await page.goto(`${BASE}/index.php?${path}`, { waitUntil: 'networkidle' });
    if (response.status() !== 200) throw new Error(`${path}: HTTP ${response.status()}`);
    return page;
  };
  const shot = async (page, selector, name) => {
    if (process.env.E2E_SHOTS) await page.locator(selector).first().screenshot({ path: `${process.env.E2E_SHOTS}/${name}.png` });
  };
  const character = `loot-and-order-character/${characterID}/`;

  for (const [style, styleID] of Object.entries(styles)) {
    sql(`UPDATE wcf1_user SET styleID = ${Number(styleID)} WHERE userID = 1`);
    // Stil einmal allein kompilieren lassen: Der Core schreibt die CSS-Datei nicht in einem Schritt, gleichzeitige erste
    // Aufrufe bekommen sonst eine leere Datei (nachgestellt 2026-12-27: 2 von 4 Durchgängen, danach 0 von 4)
    await (await open(character, 390)).context().close();
    await Promise.all([390, 768, 1024, 1025, 1440].map(async (width) => {
      const label = `${style} ${width} px`;
      const slug = `${style === 'Core' ? 'core' : 'lo'}-${width}`;
      const page = await open(character, width);
      const css = await page.evaluate(() => [...document.querySelectorAll('link[rel=stylesheet]')].map((l) => l.href).join());
      check(`${label}: Stil aktiv`, css.includes(`style-${styleID}.css`), css);
      await page.locator('.lootAndOrderArmory__panel--talents').scrollIntoViewIfNeeded();
      await page.waitForLoadState('networkidle');
      const t = await page.evaluate(inspectTalents);
      // ab 0.27.2: Baum ohne Punkte nur in der mobilen Ansicht (bis 1024 px) eingeklappt, darüber alle drei in einer Zeile
      const mobile = width <= 1024;
      check(`${label}: Talente vollständig`, t.trees === 3 && t.broken === 0 && (mobile
        ? t.open.join() === 'Vergeltung,Heilig' && t.points.join() === '31,10' && JSON.stringify(t.collapsed) === '[[false,"Schutz 0 Punkte"]]'
        : t.open.join() === 'Vergeltung,Heilig,Schutz' && t.points.join() === '31,10,0' && t.collapsed.length === 0 && t.rows === 1), t);
      check(`${label}: Talente passen, Ziele ≥ 44 px`, !t.scroll && t.outside.length === 0 && t.small === 0, t);
      check(`${label}: Verbindungen treffen die Symbole`, t.links >= 5 && t.badLinks === 0, t);
      check(`${label}: Bäume mittig`, t.offCenter <= 1, t.offCenter);
      const s = await page.evaluate(inspectSheets);
      // Ausrüstung, Werte, Talente, Berufe und ab 0.38.0 der Ruf
      check(`${label}: Pergament nur im Stil „Loot & Order“`, s.sheets === 5 && s.parchment === (style === 'Core' ? 0 : 5) && s.figureFree, s);
      await axe(page, `${label} Ausrüstung`, '.section.lootAndOrderArmory');
      // Core-Stil nur die Talente: Die Datenlisten daneben sind Core-Bausteine, deren gedämpfte Schrift dort 4,44 : 1 hat
      await axe(page, `${label} ${style === 'Core' ? 'Talente' : 'Werte, Talente, Berufe'}`, style === 'Core' ? '.lootAndOrderArmory__panel--talents' : '.lootAndOrderArmory__panels');
      await shot(page, '.section.lootAndOrderArmory', `armory-${slug}`);
      await shot(page, '.lootAndOrderArmory__panel--talents', `talente-${slug}`);
      await page.context().close();

      const roster = await open('loot-and-order-roster/', width);
      await roster.locator('.lootAndOrderGuildPhoto').scrollIntoViewIfNeeded();
      await roster.waitForLoadState('networkidle');
      const p = await roster.evaluate(inspectPhoto);
      check(`${label}: Gildenfoto`, p.figures === 2 && p.loaded && p.outside === 0 && Math.abs(p.ratio - 2.4) < 0.02 && p.captionBelow && p.names === 2 && p.smallNames === 0 && !p.scroll, p);
      check(`${label}: Kulisse nur im Stil „Loot & Order“`, p.background.includes('body-background.webp') === (style !== 'Core'), p.background);
      await axe(roster, `${label} Gildenfoto`, '.lootAndOrderGuildPhoto');
      await shot(roster, '.lootAndOrderGuildPhoto', `foto-${slug}`);
      await roster.context().close();
    }));
  }
  sql('UPDATE wcf1_user SET styleID = 0 WHERE userID = 1');

  // Maus: Tooltip mit aktuellem und nächstem Rang, verschwindet wieder
  let page = await open(character, 1440);
  const talent = (name) => page.locator('.lootAndOrderTalent', { hasText: name }).first();
  check('Name für Screenreader', await page.getByRole('button', { name: 'Abwehr, Rang 5 von 5', exact: true }).count() === 1);
  // vorher scrollen: Scrollen blendet den Tooltip aus
  await page.locator('.lootAndOrderTalentTree').first().evaluate((el) => el.scrollIntoView({ block: 'center' }));
  await page.waitForTimeout(500);
  await talent('Segnung').hover();
  const popover = page.locator('.lootAndOrderArmoryTooltip__popover');
  await popover.waitFor();
  let text = await popover.innerText();
  check('Tooltip ohne Punkte: erster Rang', /Segnung/.test(text) && /Rang 0 von 5/.test(text) && /Mit dem ersten Rang/.test(text), text);
  const partial = page.locator('.lootAndOrderTalent--partial').first();
  await partial.hover();
  text = await popover.innerText();
  check('Tooltip teilweise: nächster Rang', /Rang \d von \d/.test(text) && /Nächster Rang/.test(text), text);
  await talent('Entfesselter Zorn').hover();
  text = await popover.innerText();
  check('Tooltip nennt die Voraussetzung', /Benötigt Buße/.test(text), text);
  const box = await popover.boundingBox();
  check('Tooltip im Fenster', box.x >= 0 && box.x + box.width <= 1440, box);
  await page.mouse.move(5, 5);
  check('Tooltip verschwindet', await popover.isHidden());

  // Tastatur: Fokus sichtbar, Eingabe öffnet den Dialog, Escape schließt ihn und gibt den Fokus zurück
  await page.locator('.lootAndOrderTalentTree').first().locator('.lootAndOrderTalent').first().focus();
  await page.keyboard.press('Tab');
  const focus = await page.evaluate(() => { const s = getComputedStyle(document.activeElement); return [document.activeElement.className, s.outlineStyle, parseFloat(s.outlineWidth)]; });
  check('Tab: nächstes Talent, Fokus sichtbar', focus[0].includes('lootAndOrderTalent') && focus[1] !== 'none' && focus[2] >= 2, focus);
  await page.keyboard.press('Enter');
  const dialog = page.locator('dialog[open]');
  await dialog.waitFor();
  check('Dialog mit Titel und Beschreibung', /Segnung/.test(await dialog.innerText()) && /Rang 0 von 5/.test(await dialog.innerText()), await dialog.innerText());
  await axe(page, 'Dialog', 'dialog[open]');
  await page.keyboard.press('Escape');
  await dialog.waitFor({ state: 'hidden' });
  check('Escape schließt, Fokus zurück', await page.evaluate(() => document.activeElement.dataset.armoryTitle) === 'Segnung');
  await page.context().close();

  // Mobil: Baum ohne Punkte mit der Tastatur auf- und zuklappen
  page = await open(character, 390);
  const emptyTalent = page.locator('.lootAndOrderTalentTrees__tree--empty .lootAndOrderTalent').first();
  await page.locator('.lootAndOrderTalentTrees__toggle summary').focus();
  await page.keyboard.press('Enter');
  check('Mobil: Baum ohne Punkte aufklappbar', await emptyTalent.isVisible());
  await axe(page, 'Mobil: Baum ohne Punkte', '.lootAndOrderTalentTrees__tree--empty');
  await shot(page, '.lootAndOrderArmory__panel--talents', 'talente-lo-390-offen');
  await page.keyboard.press('Enter');
  check('Mobil: wieder eingeklappt', await emptyTalent.isHidden());
  await page.context().close();

  // Telefon: Tippen öffnet den Dialog, kein Tooltip
  page = await open(character, 390, { storageState, hasTouch: true, isMobile: true });
  await talent('Abwehr').tap();
  await page.locator('dialog[open]').waitFor();
  check('Tippen: Dialog, kein Tooltip', /Parierchance um 5%/.test(await page.locator('dialog[open]').innerText()) && await page.locator('.lootAndOrderArmoryTooltip__popover').count() === 0);
  await page.context().close();

  // Armory einer Bewerbung: dieselben Bausteine ohne Charakterobjekt
  page = await open('loot-and-order-application-detail/1/', 1024);
  let t = await page.locator('.lootAndOrderArmory__panel--talents').count() ? await page.evaluate(inspectTalents) : null;
  check('Bewerbung: Talentbäume', t !== null && t.trees === 3 && t.points.join() === '31,10' && !t.scroll && t.badLinks === 0, t ?? page.url());
  if (t !== null) {
    const s = await page.evaluate(inspectSheets);
    check('Bewerbung: Pergament', s.sheets >= 3 && s.parchment === s.sheets && s.figureFree && t.offCenter <= 1, [s, t.offCenter]);
    await axe(page, 'Bewerbung: Armory', '.section.lootAndOrderArmory');
    await axe(page, 'Bewerbung: Werte, Talente, Berufe', '.lootAndOrderArmory__panels');
    if (process.env.E2E_SHOTS) await page.screenshot({ path: `${process.env.E2E_SHOTS}/bewerbung-1024.png`, fullPage: true });
    await page.locator('.lootAndOrderTalent').first().click();
    await page.locator('dialog[open]').waitFor();
    check('Bewerbung: Dialog', /Abwehr/.test(await page.locator('dialog[open]').innerText()));
  }
  await page.context().close();

  // Dashboard, auch für Gäste (Entscheidung E5: dasselbe Recht wie das Roster)
  page = await open('dashboard/', 1440, {});
  const guestSees = sql("SELECT v.optionValue FROM wcf1_user_group_option_value v INNER JOIN wcf1_user_group_option o ON o.optionID = v.optionID INNER JOIN wcf1_user_group g ON g.groupID = v.groupID WHERE o.optionName = 'user.lootandorder.canViewRoster' AND g.groupType = 1") === '1';
  check(`Dashboard als Gast: Foto ${guestSees ? 'sichtbar' : 'fehlt'} wie das Roster-Recht`, (await page.locator('.lootAndOrderGuildPhoto').count() === 1) === guestSees);
  await page.context().close();
  page = await open('dashboard/', 390);
  check('Dashboard angemeldet: Foto', await page.locator('.lootAndOrderGuildPhoto').count() === 1 && !(await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth)));
  await page.context().close();
  page = await open('members-list/', 1440);
  check('andere Seiten ohne Foto', await page.locator('.lootAndOrderGuildPhoto').count() === 0);
  await page.context().close();

  check('keine Skriptfehler', errors.length === 0, errors);
  await browser.close();
  console.log(`talent-photo-local: ${passed} ok, ${failed} failed`);
  process.exit(failed ? 1 : 0);
})().catch((e) => { console.error(e); process.exit(1); });
