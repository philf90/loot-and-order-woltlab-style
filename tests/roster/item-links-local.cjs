'use strict';
// Gegenstandslinks (Roster 0.32.0) im Browser auf einer LOKALEN Testinstanz mit den Testdaten aus scripts/testenv/seed-guild-hall.php
// (Benutzer) und seed-items.php (Verzeichnis, Artikel): Anzeige, Tooltip mit Maus, Tippen und Tastatur, Suche und Einfügen in Kommentar
// und ACP, Vorschau, Bearbeiten, Zitieren, Rechte, 390 bis 1920 px im Stil „Loot & Order“ und im Core-Stil, axe, Kontrast.
//   sudo -E node tests/roster/item-links-local.cjs <wsc-dir>
// Schreibt auf der Instanz, auch direkt in die Datenbank (mysql, als root). E2E_SHOTS=<Ordner> legt Bildschirmfotos ab.
const { execFileSync } = require('child_process');
const path = require('path');
const { chromium } = require('playwright');
const { acpLogin } = require('../../scripts/testenv/acp-login.cjs');
const { accessibility } = require('./accessibility.cjs');

const BASE = 'http://localhost';
const WSC = process.argv[2];
if (!WSC) throw new Error('usage: item-links-local.cjs <wsc-dir>');
const PASSWORD = 'e2e-Kennwort-1';
const SHOTS = process.env.E2E_SHOTS;
const sql = (query) => execFileSync('mysql', ['wsc', '-N', '-B', '--default-character-set=utf8mb4', '-e', query], { encoding: 'utf8' }).trim();
const seed = (file, ...args) => execFileSync('runuser', ['-u', 'www-data', '--', 'php', path.join(__dirname, `../../scripts/testenv/${file}`), WSC, ...args], { encoding: 'utf8' });
let passed = 0;
let failed = 0;
function check(name, ok, detail = '') {
  ok ? passed++ : failed++;
  console.log(`${ok ? 'ok  ' : 'FAIL'} ${name}${ok ? '' : ` ${JSON.stringify(detail)}`}`);
}
const { axe, contrast } = accessibility(check);
const same = (a, b) => JSON.stringify(a) === JSON.stringify(b);
const flat = async (locator) => (await locator.innerText()).replace(/\s+/g, ' ').trim();
const ITEM = '.lootAndOrderItem';
const POPOVER = '.lootAndOrderArmoryTooltip__popover';
const PICKER = '.lootAndOrderItemPicker';
const RESULT = `${PICKER}__item`;
const DIALOG = 'dialog[open]';

(async () => {
  const { users } = JSON.parse(seed('seed-guild-hall.php', PASSWORD));
  const { url } = JSON.parse(seed('seed-items.php'));
  const styles = { 'Loot & Order': sql('SELECT styleID FROM wcf1_style WHERE isDefault = 1'), Core: sql('SELECT MIN(styleID) FROM wcf1_style WHERE isDefault = 0') };
  const browser = await chromium.launch({ args: ['--no-proxy-server', '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE localhost'] });
  const errors = [];
  const admin = await browser.newContext({ locale: 'de-DE', viewport: { width: 1440, height: 1000 }, deviceScaleFactor: SHOTS ? 2 : 1, reducedMotion: 'reduce' });
  admin.setDefaultTimeout(10000);
  const acp = await admin.newPage();
  await acpLogin(acp, BASE);
  const shot = async (page, name, options = {}) => { if (SHOTS) await page.screenshot({ path: `${SHOTS}/${name}.png`, ...options }); };
  const watch = (page) => { page.on('pageerror', (e) => errors.push(e.message)); return page; };
  const login = async (name) => {
    const context = await browser.newContext({ locale: 'de-DE', viewport: { width: 1440, height: 1000 }, reducedMotion: 'reduce' });
    context.setDefaultTimeout(10000);
    const page = watch(await context.newPage());
    await page.goto(`${BASE}/index.php?login/`);
    await page.fill('input[name=username]', name);
    await page.fill('input[name=password]', PASSWORD);
    await Promise.all([page.waitForNavigation(), page.locator('input[name=password]').press('Enter')]);
    return page;
  };
  const open = async (width, touch = false) => {
    const context = await browser.newContext({ locale: 'de-DE', viewport: { width, height: 900 }, hasTouch: touch, reducedMotion: 'reduce', deviceScaleFactor: SHOTS ? 2 : 1 });
    context.setDefaultTimeout(10000);
    const page = watch(await context.newPage());
    await page.goto(url, { waitUntil: 'networkidle' });
    return page;
  };

  // 1) Artikel als Gast: Namen aus dem Verzeichnis, unbekannte Nummern als Text, nichts eingeschleust
  let page = await open(1440);
  const names = await page.locator(`.htmlContent ${ITEM}`).allInnerTexts();
  check('Namen aus dem Verzeichnis', same(names, ['Kupferner "Schlägel" & Co.', 'Bronzene Axt', 'Goldbarren', 'Kupferhelm der alten Welt', 'Kupferkrone', 'Kupferkessel', 'Kupfer_100%', 'Kupfer <b>fett</b>']), names);
  const text = await flat(page.locator('.htmlContent').first());
  check('Satzzeichen ohne Abstand', /Goldbarren und Kupferhelm der alten Welt\./.test(text), text);
  check('unbekannte Nummer als Text, falsche Schreibweise unverändert', /Unbekannt: Schwert des Nirgendwo\. Falsch: \[item=abc\]Text\[\/item\] und \[item\]ohne Nummer\[\/item\]\./.test(text), text);
  check('kein HTML aus Namen', await page.locator(`.htmlContent ${ITEM} b`).count() === 0);
  check('Symbole geladen, sonst nur der Name', same(await page.locator(`.htmlContent ${ITEM} img`).evaluateAll((l) => l.map((i) => [i.naturalWidth, i.offsetWidth])), [[56, 22], [56, 22], [56, 22], [56, 22]]));

  // 2) Tooltip: Maus, Tastatur
  const axeButton = page.locator(ITEM).nth(1);
  await axeButton.hover();
  await page.waitForSelector(`${POPOVER}:not([hidden])`);
  const tooltip = await flat(page.locator(POPOVER));
  check('Maus: Einblendung mit Werten', /^Bronzene Axt Selten Wird beim Anlegen gebunden Einhändig Axt 20 - 38 Schaden Tempo 2,50 .*\+3 Stärke.*Haltbarkeit 65 \/ 65 Benötigt Stufe 18/.test(tooltip), tooltip);
  await shot(page, 'beitrag-1440');
  const placed = [];
  for (const height of [900, 700, 330]) {
    await page.mouse.move(5, 5);
    await page.setViewportSize({ width: 1440, height });
    await axeButton.evaluate((e, h) => scrollTo(0, scrollY + e.getBoundingClientRect().bottom - (h === 900 ? 300 : h - 60)), height);
    await page.waitForTimeout(100);
    await axeButton.hover();
    await page.waitForSelector(`${POPOVER}:not([hidden])`);
    placed.push(await page.locator(POPOVER).evaluate((e) => {
      const [r, b] = [e.getBoundingClientRect(), document.querySelectorAll('.lootAndOrderItem')[1].getBoundingClientRect()];
      return [r.top >= 0 && r.bottom <= innerHeight, Math.abs(r.left - b.left) < 1, r.top > b.bottom ? 'unten' : r.bottom < b.top ? 'oben' : 'daneben'];
    }));
  }
  check('Einblendung unter, bei wenig Platz über dem Gegenstand, immer ganz im Fenster', same(placed, [[true, true, 'unten'], [true, true, 'oben'], [true, true, 'daneben']]), placed);
  await page.setViewportSize({ width: 1440, height: 900 });
  await page.mouse.move(5, 5);
  check('Maus weg: Einblendung weg', await page.locator(POPOVER).isHidden());
  await page.locator(ITEM).nth(3).focus();
  await page.keyboard.press('Enter');
  await page.waitForSelector(DIALOG);
  check('Tastatur: Dialog mit Hinweis statt Werten', /Die Werte in WoW Forever sind noch nicht bekannt\./.test(await flat(page.locator(DIALOG))), await flat(page.locator(DIALOG)));
  await axe(page, 'Dialog des Tooltips', DIALOG);
  await page.keyboard.press('Escape');
  check('Escape schließt, Fokus zurück', await page.locator(DIALOG).count() === 0 && await page.locator(ITEM).nth(3).evaluate((e) => e === document.activeElement));
  check('Gast: kein Editor-Skript geladen', await page.evaluate(() => !document.querySelector('script[src*="itemPicker"]')));
  await page.context().close();

  // Maus liegt schon auf dem Gegenstand, während das Skript noch lädt (0.32.1)
  for (const rests of [true, false]) {
    const context = await browser.newContext({ locale: 'de-DE', viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
    context.setDefaultTimeout(10000);
    const late = watch(await context.newPage());
    let release;
    const released = new Promise((resolve) => { release = resolve; });
    await late.route(/lootandorder\/itemTooltip\.js/, async (route) => { await released; await route.continue(); });
    const requested = late.waitForRequest(/lootandorder\/itemTooltip\.js/);
    await late.goto(url, { waitUntil: 'domcontentloaded' });
    await requested;
    await late.locator(ITEM).nth(1).hover();
    if (!rests) await late.mouse.move(5, 5);
    release();
    await late.waitForFunction(() => new Promise((resolve) => { require(['lootandorder/itemTooltip'], () => setTimeout(() => resolve(true), 200)); }));
    const shown = await late.locator(`${POPOVER}:not([hidden])`).allInnerTexts();
    check(`Maus vor dem Skript ${rests ? 'auf dem Gegenstand: Einblendung' : 'wieder weg: keine Einblendung'}`, rests ? shown.length === 1 && /Bronzene Axt/.test(shown[0]) : shown.length === 0, shown);
    await context.close();
  }

  // 3) Breiten in beiden Stilen; Tippen bis 768 px
  for (const [style, styleID] of Object.entries(styles)) {
    sql(`UPDATE wcf1_style SET isDefault = (styleID = ${Number(styleID)})`);
    execFileSync('bash', ['-c', `rm -f ${WSC}/cache/cache.wcf_StyleCacheBuilder*`]);
    // Der erste Aufruf mit einem Stil erzeugt dessen CSS (StyleHandler); fünf gleichzeitig dauerten auf GitHub über 10 Sekunden
    execFileSync('curl', ['-fsS', '-m', '60', '-o', '/dev/null', url]);
    await Promise.all([390, 768, 1024, 1440, 1920].map(async (width) => {
      const label = `${style} ${width} px`;
      const view = await open(width, width <= 768);
      check(`${label}: kein seitliches Scrollen`, await view.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
      check(`${label}: Text und Symbol in einer Zeile`, await view.locator(ITEM).nth(1).evaluate((e) => {
        const [a, b] = [e.querySelector('img').getBoundingClientRect(), e.querySelector('span').getClientRects()[0]];
        return a.top < b.bottom && b.top < a.bottom;
      }));
      await axe(view, `${label}: Beitrag`, '.htmlContent');
      await contrast(view, `${label}: Beitrag`, '.htmlContent');
      if (width <= 768) {
        await view.locator(ITEM).nth(1).tap();
        await view.waitForSelector(DIALOG);
        check(`${label}: Tippen öffnet den Dialog`, /20 - 38 Schaden/.test(await flat(view.locator(DIALOG))) && await view.locator(`${POPOVER}:not([hidden])`).count() === 0);
        const box = await view.locator(DIALOG).boundingBox();
        check(`${label}: Dialog passt ins Fenster`, box.x >= 0 && box.x + box.width <= width, box);
        await view.waitForTimeout(300);
        await shot(view, `tippen-${style === 'Core' ? 'core' : 'lo'}-${width}`);
      } else {
        await view.locator(ITEM).nth(1).hover();
        await view.waitForSelector(`${POPOVER}:not([hidden])`);
        const box = await view.locator(POPOVER).boundingBox();
        check(`${label}: Einblendung im Fenster`, box.x >= 0 && box.x + box.width <= width, box);
        await shot(view, `beitrag-${style === 'Core' ? 'core' : 'lo'}-${width}`);
      }
      await view.context().close();
    }));
  }
  sql(`UPDATE wcf1_style SET isDefault = (styleID = ${Number(styles['Loot & Order'])})`);
  execFileSync('bash', ['-c', `rm -f ${WSC}/cache/cache.wcf_StyleCacheBuilder*`]);

  // 4) Einfügen im Kommentar
  const editorOf = (target) => target.locator('.ck-editor__editable:visible').first();
  const pressButton = async (target) => {
    const button = target.locator('.ck-button[data-cke-tooltip-text="Gegenstand einfügen"], .ck-button:has-text("Gegenstand einfügen")').locator('visible=true').first();
    if (!await button.isVisible()) await target.locator('.ck-toolbar__grouped-dropdown > .ck-button').locator('visible=true').first().click();
    await button.click();
    await target.waitForSelector(`${PICKER}__input`);
  };
  const type = async (target, value) => {
    await target.fill(`${PICKER}__input`, '');
    await Promise.all([target.waitForResponse((r) => /roster(\/|%2F)items.*query=/.test(r.url())), target.locator(`${PICKER}__input`).pressSequentially(value, { delay: 10 })]);
    await target.waitForTimeout(150);
    return target.locator(RESULT).allInnerTexts().then((l) => l.map((t) => t.replace(/\s+/g, ' ').trim()));
  };
  const statusOf = (target) => target.locator(`${PICKER}__status`).innerText();
  page = watch(await admin.newPage());
  await page.goto(url, { waitUntil: 'networkidle' });
  await page.locator('.commentListAddComment__form, .commentListAddComment, .commentAdd').first().click();
  await editorOf(page).click();
  await page.keyboard.type('Nimm ');
  await pressButton(page);
  check('Dialog: Suchfeld hat den Fokus und eine Beschriftung', await page.getByLabel('Name oder Nummer des Gegenstands').evaluate((e) => e === document.activeElement));
  check('Dialog: Hinweis vor der Suche', /Mindestens zwei Zeichen/.test(await statusOf(page)));
  let hits = await type(page, 'kupfer');
  check('Treffer: Forever nach Länge, Classic zuletzt', same(hits, ['Kupfer_100% Artefakt, Nr. 905', 'Kupferkrone Legendär, Nr. 903', 'Kupferkessel Schlecht, Nr. 904', 'Kupfer <b>fett</b> Erbstück, Nr. 906', 'Kupferner "Schlägel" & Co. Rar, Nr. 901', 'Kupferhelm der alten Welt Episch, Nr. 902']), hits);
  check('Trefferzahl', await statusOf(page) === '6 Treffer', await statusOf(page));
  await page.waitForTimeout(1000);
  await shot(page, 'dialog-1440');
  await axe(page, 'Dialog der Suche', DIALOG);
  hits = await type(page, 'stiefel');
  check('mehr als 20 Treffer: Hinweis', hits.length === 20 && await statusOf(page) === 'Die ersten 20 Treffer. Genauer suchen für weitere.', [hits.length, await statusOf(page)]);
  check('kein Treffer', (await type(page, 'gibtesnicht')).length === 0 && await statusOf(page) === 'Kein Gegenstand gefunden.');
  check('Nummer', same(await type(page, '2849'), ['Bronzene Axt Selten, Nr. 2849']));
  await page.route(/query=/, (route) => route.fulfill({ status: 500, body: '{}' }), { times: 1 });
  await type(page, 'axt');
  check('Fehler: Hinweis statt Treffern', /gerade nicht möglich/.test(await statusOf(page)) && await page.locator(RESULT).count() === 0);
  await type(page, 'kupfer');
  await page.keyboard.press('ArrowDown');
  await page.keyboard.press('ArrowDown');
  await page.keyboard.press('ArrowUp');
  check('Pfeiltasten wandern durch die Treffer', await page.locator(RESULT).first().evaluate((e) => e === document.activeElement));
  await page.keyboard.press('ArrowUp');
  check('und zurück ins Suchfeld', await page.locator(`${PICKER}__input`).evaluate((e) => e === document.activeElement));
  for (let i = 0; i < 5; i++) await page.keyboard.press('ArrowDown');
  await page.keyboard.press('Enter');
  await page.waitForSelector(PICKER, { state: 'detached' });
  await page.waitForTimeout(200);
  await page.keyboard.type(' mit.');
  check('Kürzel an der Schreibmarke, Schreiben geht weiter', await flat(editorOf(page)) === 'Nimm [item=901]Kupferner "Schlägel" & Co.[/item] mit.', await flat(editorOf(page)));
  await pressButton(page);
  await page.keyboard.press('Escape');
  await page.waitForSelector(PICKER, { state: 'detached' });
  check('Escape: nichts eingefügt', await flat(editorOf(page)) === 'Nimm [item=901]Kupferner "Schlägel" & Co.[/item] mit.');

  // Vorschau, falls der Editor eine anbietet, Absenden, Bearbeiten
  const preview = page.getByRole('button', { name: 'Vorschau', exact: true }).locator('visible=true').first();
  check('Vorschau vorhanden', await preview.count() === 1);
  await preview.click();
  await page.waitForSelector(`${DIALOG} ${ITEM}`);
  check('Vorschau zeigt den Gegenstand', await page.locator(`${DIALOG} ${ITEM}`).innerText() === 'Kupferner "Schlägel" & Co.');
  await page.locator(`${DIALOG} ${ITEM}`).hover();
  await page.waitForSelector(`${POPOVER}:not([hidden])`);
  // die Einblendung nimmt keine Zeigerereignisse an; nur für die Prüfung einschalten, was an ihrer Stelle zuoberst liegt
  const place = await page.locator(POPOVER).evaluate((e) => {
    e.style.pointerEvents = 'auto';
    const [r, b] = [e.getBoundingClientRect(), document.querySelector('dialog[open] .lootAndOrderItem').getBoundingClientRect()];
    const hit = document.elementsFromPoint(r.x + r.width / 2, r.y + r.height / 2).some((x) => e.contains(x));
    e.style.pointerEvents = '';
    return [hit || e.matches(':popover-open'), Math.abs(r.x - b.x) < 2, r.y - b.bottom >= 0 && r.y - b.bottom < 12, r.width > 100 && r.width < 420];
  });
  check('Einblendung über der Vorschau, direkt unter dem Gegenstand', place.every(Boolean), place);
  await shot(page, 'vorschau-1440');
  await page.keyboard.press('Escape');
  await page.waitForSelector(DIALOG, { state: 'detached' });
  await page.getByRole('button', { name: 'Absenden', exact: true }).locator('visible=true').first().click();
  const comment = page.locator('.commentList .comment, .commentList woltlab-core-comment').first();
  await comment.locator(ITEM).waitFor();
  check('Kommentar ohne Neuladen: Gegenstand', await flat(comment.locator('.comment__message')) === 'Nimm Kupferner "Schlägel" & Co. mit.', await flat(comment.locator('.comment__message')));
  await comment.locator(ITEM).click();
  await page.waitForSelector(DIALOG);
  check('Kommentar: Klick öffnet genau einen Dialog', await page.locator(DIALOG).count() === 1);
  await page.keyboard.press('Escape');
  await page.waitForSelector(DIALOG, { state: 'detached' });
  check('gemerkt für den Hintergrundabruf', sql("SELECT COUNT(*) FROM wcf1_message_embedded_object o JOIN wcf1_object_type t ON t.objectTypeID = o.messageObjectTypeID WHERE t.objectType = 'com.woltlab.wcf.comment' AND o.embeddedObjectID = 901") !== '0');
  // Nach dem Absenden rollt der Core zum neuen Kommentar, und beim Scrollen schließt er offene Menüs (Ui/Dropdown/Simple). Auf langsamen
  // Rechnern überschneidet sich das; deshalb erst warten, bis die Seite 300 ms ruht.
  await comment.locator('.dropdownToggle').first().evaluate((e) => new Promise((resolve) => {
    let timer = setTimeout(resolve, 300);
    addEventListener('scroll', () => { clearTimeout(timer); timer = setTimeout(resolve, 300); });
    e.scrollIntoView({ block: 'center' });
  }));
  await comment.locator('.dropdownToggle').first().click();
  await page.locator('.comment__option--edit:visible').click();
  await page.waitForSelector('.comment .ck-editor__editable, woltlab-core-comment .ck-editor__editable');
  const editing = page.locator('.comment .ck-editor__editable, woltlab-core-comment .ck-editor__editable').first();
  check('Bearbeiten: Kürzel wieder als Text', await flat(editing) === `Nimm [item='901']Kupferner "Schlägel" & Co.[/item] mit.`, await flat(editing));

  // 5) Zitieren: markierter Text des Artikels
  await page.reload({ waitUntil: 'networkidle' });
  const selection = await page.evaluate(() => {
    const p = document.querySelector('.htmlContent p');
    const range = document.createRange();
    range.selectNodeContents(p);
    getSelection().removeAllRanges();
    getSelection().addRange(range);
    return getSelection().toString();
  });
  check('markierter Text: Namen, ohne Inhalt der Tooltips', selection.replace(/\s+/g, ' ').trim() === 'Als Waffe empfehle ich den Kupferner "Schlägel" & Co., dazu Bronzene Axt, Goldbarren und Kupferhelm der alten Welt.', selection);
  await page.close();

  // 6) Rechte: BBCode für die Gruppe gesperrt; ohne Anmeldung keine Abrufe bei Blizzard
  let member = await login('HallMember');
  await member.goto(url, { waitUntil: 'networkidle' });
  await member.locator('.commentListAddComment__form, .commentListAddComment, .commentAdd').first().click();
  await editorOf(member).click();
  await pressButton(member);
  check('Mitglied: Suche', (await type(member, 'goldb')).length === 1);
  await member.context().close();
  sql("INSERT INTO wcf1_user_group_option_value (groupID, optionID, optionValue) SELECT g.groupID, o.optionID, 'html,item' FROM wcf1_user_group g JOIN wcf1_user_group_option o ON o.optionName = 'user.comment.disallowedBBCodes' WHERE g.groupType IN (1, 3) ON DUPLICATE KEY UPDATE optionValue = 'html,item'");
  execFileSync('bash', ['-c', `rm -f ${WSC}/cache/cache.*`]);
  member = await login('HallUser');
  await member.goto(url, { waitUntil: 'networkidle' });
  await member.locator('.commentListAddComment__form, .commentListAddComment, .commentAdd').first().click();
  await editorOf(member).click();
  check('BBCode gesperrt: kein Knopf', await member.locator('.ck-button[data-cke-tooltip-text="Gegenstand einfügen"], .ck-button:has-text("Gegenstand einfügen")').count() === 0);
  await member.context().close();

  // 7) Endpunkte: falsche Eingaben
  const api = async (target, method, route, body) => target.evaluate(async ([m, r, b]) => {
    const response = await fetch(`${window.WSC_RPC_API_URL}lootandorder/roster/${r}`, { method: m, headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-Xsrf-Token': document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ? decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)[1]) : '', ...(b ? { 'Content-Type': 'application/json' } : {}) }, body: b && JSON.stringify(b) });
    return [response.status, await response.json().catch(() => null)];
  }, [method, route, body]);
  await acp.goto(url);
  const invalid = await Promise.all([
    api(acp, 'GET', 'items&query=a'), api(acp, 'GET', `items&query=${'x'.repeat(101)}`), api(acp, 'GET', 'items'),
    api(acp, 'POST', 'items/icons', { itemIDs: [] }), api(acp, 'POST', 'items/icons', { itemIDs: Array.from({ length: 21 }, (_, i) => i + 1) }), api(acp, 'POST', 'items/icons', { itemIDs: ['x'] }),
  ]);
  check('Endpunkte weisen falsche Eingaben ab', invalid.every(([code]) => code === 400), invalid);
  const icons = await api(acp, 'POST', 'items/icons', { itemIDs: [901, 903] });
  check('Symbole nur, wo gespeichert', icons[0] === 200 && same(Object.keys(icons[1].icons), ['901']), icons);
  check('unbekannte Route', (await api(acp, 'POST', 'items/0/prepare'))[0] === 404);

  // 8) ACP: Knopf im Artikel, Übersicht
  watch(acp);
  await acp.goto(`${BASE}/acp/index.php?article-add/&isMultilingual=0`, { waitUntil: 'networkidle' });
  await editorOf(acp).click();
  await pressButton(acp);
  hits = await type(acp, 'goldb');
  check('ACP: Suche', same(hits, ['Goldbarren Selten, Nr. 3577']), hits);
  await acp.waitForTimeout(300);
  await shot(acp, 'dialog-acp-1440');
  await axe(acp, 'Dialog im ACP', DIALOG);
  await acp.locator(RESULT).first().click();
  await acp.waitForSelector(PICKER, { state: 'detached' });
  check('ACP: Kürzel eingefügt', await flat(editorOf(acp)) === '[item=3577]Goldbarren[/item]', await flat(editorOf(acp)));
  await acp.goto(`${BASE}/acp/index.php?loot-and-order-character-overview/`);
  const section = acp.locator('#content section.section', { has: acp.getByRole('heading', { name: 'Gegenstände in Beiträgen' }) });
  const overview = await flat(section);
  check('ACP-Übersicht', /erfolgreich/.test(overview) && /34 Gegenstände: 7 aus WoW Forever, 26 aus WoW Classic, 1 aus der Ausrüstung der Gilde/.test(overview) && /In Beiträgen 8 verschiedene Gegenstände, davon 5 ohne bekannte Werte/.test(overview), overview);
  if (SHOTS) await section.screenshot({ path: `${SHOTS}/acp-uebersicht.png` });

  // 9) Leeres Verzeichnis nach der Installation
  sql('DELETE FROM wcf1_lootandorder_item');
  await acp.goto(`${BASE}/acp/index.php?article-add/&isMultilingual=0`, { waitUntil: 'networkidle' });
  await editorOf(acp).click();
  await pressButton(acp);
  await type(acp, 'gold');
  check('leeres Verzeichnis: Hinweis', /wird gerade aufgebaut/.test(await statusOf(acp)), await statusOf(acp));
  page = await open(1440);
  check('leeres Verzeichnis: Beitrag zeigt den Text', await page.locator(ITEM).count() === 0 && /dazu x, x und x\./.test(await flat(page.locator('.htmlContent').first())));

  check('keine JavaScript-Fehler', errors.length === 0, errors);
  await browser.close();
  console.log(`item-links-local: ${passed} ok, ${failed} failed`);
  process.exit(failed ? 1 : 0);
})().catch((e) => { console.error(e); process.exit(1); });
