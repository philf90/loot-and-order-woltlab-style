'use strict';
// Questlinks (Roster 0.33.0, Beginn und Abgabe ab 0.34.0) im Browser auf einer LOKALEN Testinstanz mit den Testdaten aus scripts/testenv/seed-guild-hall.php (Benutzer,
// offene Quests), seed-items.php (Belohnungen) und seed-quests.php (Verzeichnis, Artikel): Anzeige, Tooltip mit Maus, Tippen und Tastatur,
// Suche und Einfügen in Kommentar und ACP, gleichnamige Quests, Vorschau, Bearbeiten, Zitieren, Rechte, Quest-Gefährten, 390 bis 1920 px im
// Stil „Loot & Order“ und im Core-Stil, axe, Kontrast. Was Gegenstände und Quests teilen, prüft item-links-local.cjs genauer.
//   sudo -E node tests/roster/quest-links-local.cjs <wsc-dir>
// Schreibt auf der Instanz, auch direkt in die Datenbank (mysql, als root). E2E_SHOTS=<Ordner> legt Bildschirmfotos ab.
const { execFileSync } = require('child_process');
const path = require('path');
const { chromium } = require('playwright');
const { acpLogin } = require('../../scripts/testenv/acp-login.cjs');
const { accessibility } = require('./accessibility.cjs');

const BASE = 'http://localhost';
const WSC = process.argv[2];
if (!WSC) throw new Error('usage: quest-links-local.cjs <wsc-dir>');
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
const QUEST = '.lootAndOrderQuest';
const POPOVER = '.lootAndOrderArmoryTooltip__popover';
const PICKER = '.lootAndOrderItemPicker';
const RESULT = `${PICKER}__item`;
const DIALOG = 'dialog[open]';
/** Quest mit den längsten geladenen Orten (seed-quests.php) */
const LOADED = 'Ein Fluss, zwei Ufer';
const LONG = 'Der "lange" Weg & zurück';
const PLACES = {
  'Eitriggs Weisheit': 'Quest · Orgrimmar Beginn Kriegsherr Goretooth Ödland 5,8 / 47,6 Abgabe Thrall Orgrimmar 32,0 / 37,8 Ortsdaten von Hand gepflegt „Fragt den Weisen.“ 550 Erfahrung',
  'Der Champion der Horde': 'Quest · Orgrimmar Beginn Thrall Orgrimmar 31,9 / 37,7 Abgabe Rexxar Desolace, läuft umher Ortsdaten von ForeverDB.net, Abgabe von Hand ergänzt Text und Belohnungen sind noch nicht geladen.',
  Trittsteine: 'Quest · Brachland Beginn Festgenagelte Planke Westfall 37,1 / 50,1 (Horde) Brachland 46,1 / 74,3 (Allianz) Abgabe Taschenmüll Steinkrallengebirge 40,8 / 52,6 Ortsdaten von ForeverDB.net, Beginn von Hand ergänzt 1.950 Erfahrung',
  'In die Tiefen': 'Dungeon-Quest · Versunkener Tempel Beginn Marvon Rivetseeker Tanaris 52,8 / 46,0 Abgabe Altar von Hakkar Versunkener Tempel Ortsdaten von ForeverDB.net, Abgabe von Hand ergänzt Text und Belohnungen sind noch nicht geladen.',
  // oben die Quests der Liste (ab 0.35.1 haben geladene Orte Vorrang), hier nur geladen: Name des Gegenstands und Zone in der Sprache des Forums, Quelle genannt
  "Lakota'mani": 'Quest · Brachland Beginn Bronzene Axt startet die Quest Abgabe Jorn Skyseer Brachland 44,9 / 59,1 Ortsdaten von ForeverDB.net 875 Erfahrung',
  'Ein Fluss, zwei Ufer': 'Quest · Flusslande Beginn Gorgegut Flusslande 69,6 / 25,9 auch: Leonid Barthalomew the Revered Abgabe Hamur Flusslande 67,2 / 21,7 Stand Classic, für Forever nicht bestätigt Ortsdaten von ForeverDB.net 1.200 Erfahrung',
};
const TOOLTIP = `${LONG} Quest · Steinkrallengebirge „Gut, dass Ihr da seid, <Name>! Ein <Klasse> vom Volk der <Volk> kommt mir <räuspert sich> gerade recht. Folgt dem Pfad nach Norden, bis Ihr an …“ `
  + 'Ihr erhaltet Goldbarren Trank ohne Eintrag Zur Wahl Kupferner "Schlägel" & Co. Bronzene Axt Kupferhelm der alten Welt '
  + 'Nur Horde Klassen: Jäger 1.750 Erfahrung 2 Gold 43 Silber 5 Kupfer 1.500 Ruf bei: Orgrimmar';

(async () => {
  const { users } = JSON.parse(seed('seed-guild-hall.php', PASSWORD));
  seed('seed-items.php');
  const { url } = JSON.parse(seed('seed-quests.php'));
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
    const context = await browser.newContext({ locale: 'de-DE', viewport: { width: 1440, height: 1000 }, reducedMotion: 'reduce', deviceScaleFactor: SHOTS ? 2 : 1 });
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

  // 1) Artikel als Gast
  let page = await open(1440);
  const names = await page.locator(`.htmlContent ${QUEST}`).allInnerTexts();
  check('Namen aus dem Verzeichnis', same(names, [LONG, 'Verborgene Feinde', 'Das Geheimnis', 'Geheim_100%', 'Geheim <b>fett</b>', 'Eitriggs Weisheit', 'Der Champion der Horde', 'Trittsteine', 'In die Tiefen', "Lakota'mani", 'Ein Fluss, zwei Ufer']), names);
  const text = await flat(page.locator('.htmlContent').first());
  check('Satzzeichen ohne Abstand', text.includes(`Sprecht zuerst über ${LONG}, danach folgt Verborgene Feinde.`), text);
  check('unbekannte Nummer als Text, falsche Schreibweise unverändert', text.includes('Unbekannt: Suche nach dem Nirgendwo. Falsch: [quest=abc]Text[/quest]. Dazu Bronzene Axt.'), text);
  check('kein HTML aus Namen, Schriftrolle vor jedem', await page.locator(`.htmlContent ${QUEST} b`).count() === 0 && await page.locator(`.htmlContent ${QUEST} fa-icon[name="scroll"]`).count() === 11);

  // 2) Tooltip: Maus, Tastatur
  await page.locator(QUEST).first().hover();
  await page.waitForSelector(`${POPOVER}:not([hidden])`);
  let tooltip = await flat(page.locator(POPOVER));
  check('Maus: Einblendung mit allen Angaben', tooltip === TOOLTIP, tooltip);
  await page.waitForFunction((s) => [...document.querySelectorAll(`${s} img`)].every((i) => i.complete), POPOVER);
  const icons = await page.locator(`${POPOVER} li img`).evaluateAll((l) => l.map((i) => [i.naturalWidth, i.offsetWidth]));
  check('Symbole der Belohnungen, ohne Eintrag ein leerer Rahmen', same(icons, [[56, 22], [56, 22], [56, 22], [56, 22]]) && await page.locator(`${POPOVER} .lootAndOrderQuestTooltip__noIcon`).count() === 1, icons);
  await page.waitForTimeout(200);
  await shot(page, 'quest-beitrag-1440');
  await page.mouse.move(5, 5);
  check('Maus weg: Einblendung weg', await page.locator(POPOVER).isHidden());
  check('ohne bekannte Orte keine leere Liste', await page.locator(QUEST).first().evaluate((e) => e.nextElementSibling.content.querySelector('dl') === null));
  for (const [name, expected] of Object.entries(PLACES)) {
    await page.locator(QUEST, { hasText: name }).hover();
    await page.waitForFunction(([s, n]) => document.querySelector(`${s}:not([hidden]) .lootAndOrderArmoryTooltip__name`)?.textContent === n, [POPOVER, name]);
    tooltip = await flat(page.locator(POPOVER));
    check(`Beginn und Abgabe: ${name}`, tooltip === `${name} ${expected}`, tooltip);
    check(`${name}: genau zwei Einträge, Koordinaten in einer Zeile`, await page.locator(`${POPOVER} dl dt`).count() === 2
      && await page.locator(`${POPOVER} dl span`).evaluateAll((l) => l.every((e) => e.offsetHeight < 30)));
    await page.waitForTimeout(200);
    await shot(page, `quest-orte-${Object.keys(PLACES).indexOf(name)}-1440`);
    await page.mouse.move(5, 5);
  }
  await page.locator(QUEST).nth(2).focus();
  await page.keyboard.press('Enter');
  await page.waitForSelector(DIALOG);
  tooltip = await flat(page.locator(DIALOG));
  check('Tastatur: Dialog mit Hinweis statt Angaben', tooltip === 'Das Geheimnis Das Geheimnis Quest · Winterspring Text und Belohnungen sind noch nicht geladen.', tooltip);
  await axe(page, 'Dialog des Tooltips', DIALOG);
  await page.keyboard.press('Escape');
  check('Escape schließt, Fokus zurück', await page.locator(DIALOG).count() === 0 && await page.locator(QUEST).nth(2).evaluate((e) => e === document.activeElement));
  await page.context().close();

  // 3) Breiten in beiden Stilen; Tippen bis 768 px
  for (const [style, styleID] of Object.entries(styles)) {
    sql(`UPDATE wcf1_style SET isDefault = (styleID = ${Number(styleID)})`);
    execFileSync('bash', ['-c', `rm -f ${WSC}/cache/cache.wcf_StyleCacheBuilder*`]);
    execFileSync('curl', ['-fsS', '-m', '60', '-o', '/dev/null', url]);
    await Promise.all([390, 768, 1024, 1440, 1920].map(async (width) => {
      const label = `${style} ${width} px`;
      const view = await open(width, width <= 768);
      check(`${label}: kein seitliches Scrollen`, await view.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
      check(`${label}: Schriftrolle und Name in einer Zeile`, await view.locator(QUEST).first().evaluate((e) => {
        const [a, b] = [e.querySelector('fa-icon').getBoundingClientRect(), e.querySelector('span').getClientRects()[0]];
        return a.top < b.bottom && b.top < a.bottom;
      }));
      await axe(view, `${label}: Beitrag`, '.htmlContent');
      await contrast(view, `${label}: Beitrag`, '.htmlContent');
      const target = width <= 768 ? DIALOG : `${POPOVER}:not([hidden])`;
      await view.locator(QUEST).first()[width <= 768 ? 'tap' : 'hover']();
      await view.waitForSelector(target);
      check(`${label}: Angaben`, (await flat(view.locator(target))).endsWith(TOOLTIP), await flat(view.locator(target)));
      const box = await view.locator(target).boundingBox();
      check(`${label}: passt ins Fenster`, box.x >= 0 && box.x + box.width <= width && box.y >= 0 && box.y + box.height <= 900, box);
      check(`${label}: Tooltip läuft nicht über`, await view.locator(`${target} .lootAndOrderArmoryTooltip`).evaluate((e) => e.scrollWidth <= e.clientWidth));
      await contrast(view, `${label}: Tooltip`, target);
      await view.waitForTimeout(300);
      await shot(view, `quest-${width <= 768 ? 'tippen' : 'beitrag'}-${style === 'Core' ? 'core' : 'lo'}-${width}`);
      if (width <= 768) {
        await view.keyboard.press('Escape');
        await view.waitForSelector(DIALOG, { state: 'detached' });
      }
      for (const [i, name] of ['Trittsteine', LOADED].entries()) {
        const placesQuest = view.locator(QUEST, { hasText: name });
        await placesQuest[width <= 768 ? 'tap' : 'hover']();
        await view.waitForFunction(([s, n]) => document.querySelector(`${s} .lootAndOrderArmoryTooltip__name`)?.textContent === n, [target, name]);
        check(`${label}, ${name}: Orte vollständig`, (await flat(view.locator(target))).endsWith(PLACES[name]), await flat(view.locator(target)));
        check(`${label}, ${name}: Orte laufen nicht über`, await view.locator(`${target} .lootAndOrderQuestTooltip__places`).evaluate((e) => [e, ...e.querySelectorAll('*')].every((n) => n.scrollWidth <= n.clientWidth || getComputedStyle(n).display === 'inline')));
        await contrast(view, `${label}, ${name}: Orte`, target);
        await axe(view, `${label}, ${name}: Orte`, target);
        await view.waitForTimeout(300);
        await shot(view, `quest-orte${i || ''}-${style === 'Core' ? 'core' : 'lo'}-${width}`);
        // Den Link der Quelle (Lizenz) erreicht nur der Dialog; die Einblendung ist für Maus und Tastatur nicht bedienbar
        if (name === LOADED) {
          const source = view.locator(`${target} .lootAndOrderQuestTooltip__source a`);
          check(`${label}: Quelle verlinkt`, await source.getAttribute('href') === 'https://foreverdb.net' && await source.evaluate((e) => {
            e.focus();
            return document.activeElement === e;
          }) === (width <= 768));
        }
        if (width <= 768) {
          await view.keyboard.press('Escape');
          await view.waitForSelector(DIALOG, { state: 'detached' });
        } else {
          await view.mouse.move(5, 5);
        }
      }
      await view.context().close();
    }));
  }
  sql(`UPDATE wcf1_style SET isDefault = (styleID = ${Number(styles['Loot & Order'])})`);
  execFileSync('bash', ['-c', `rm -f ${WSC}/cache/cache.wcf_StyleCacheBuilder*`]);

  // 4) Einfügen im Kommentar
  const editorOf = (target) => target.locator('.ck-editor__editable:visible').first();
  const buttonOf = (target) => target.locator('.ck-button[data-cke-tooltip-text="Quest einfügen"], .ck-button:has-text("Quest einfügen")').locator('visible=true').first();
  const pressButton = async (target) => {
    if (!await buttonOf(target).isVisible()) await target.locator('.ck-toolbar__grouped-dropdown > .ck-button').locator('visible=true').first().click();
    await buttonOf(target).click();
    await target.waitForSelector(`${PICKER}__input`);
  };
  const results = (target) => target.locator(RESULT).allInnerTexts().then((l) => l.map((t) => t.replace(/\s+/g, ' ').trim()));
  const type = async (target, value) => {
    await target.fill(`${PICKER}__input`, '');
    await Promise.all([target.waitForResponse((r) => /roster(\/|%2F)quests.*query=/.test(r.url())), target.locator(`${PICKER}__input`).pressSequentially(value, { delay: 10 })]);
    await target.waitForTimeout(150);
    return results(target);
  };
  const statusOf = (target) => target.locator(`${PICKER}__status`).innerText();
  const openComment = (target) => target.locator('.commentListAddComment__form, .commentListAddComment, .commentAdd').first().click();
  page = watch(await admin.newPage());
  await page.goto(url, { waitUntil: 'networkidle' });
  await openComment(page);
  await editorOf(page).click();
  await page.keyboard.type('Danach kommt ');
  await pressButton(page);
  check('Dialog: Titel, Suchfeld mit Fokus und Beschriftung', await page.locator(`${DIALOG} .dialog__title`).innerText() === 'Quest einfügen' && await page.getByLabel('Name oder Nummer der Quest').evaluate((e) => e === document.activeElement));

  // gleichnamige Quests: Der Dialog lädt fehlende Belohnungen nach; Blizzard ist hier nicht erreichbar, deshalb setzt der Test sie ein
  const detailRequests = [];
  await page.route(/roster(\/|%2F)quests(\/|%2F)details/, async (route) => {
    detailRequests.push(route.request().postDataJSON());
    sql(`UPDATE wcf1_lootandorder_quest_directory SET details = '{"experience":725,"money":24300}' WHERE questID = 811`);
    await route.continue();
  });
  let hits = await type(page, 'geheim');
  check('Treffer nach Länge, Gebiet und Nummer', same(hits, [
    'Geheim_100% Tanaris, Nr. 814', 'Geheim <b>fett</b> Schlachtzug, Nr. 815', 'Das Geheimnis Elite, Tanaris, Nr. 813', 'Das Geheimnis Winterspring, Nr. 811',
    'Das Geheimnis Winterspring, 725 Erfahrung, 90 Silber, Brosche, Nr. 812',
  ]), hits);
  hits = await type(page, 'das geheim');
  check('gleicher Name: Gebiet, Art und bekannte Belohnung', same(hits, [
    'Das Geheimnis Elite, Tanaris, Nr. 813', 'Das Geheimnis Winterspring, Nr. 811', 'Das Geheimnis Winterspring, 725 Erfahrung, 90 Silber, Brosche, Nr. 812',
  ]), hits);
  await page.waitForResponse((r) => /quests(\/|%2F)details/.test(r.url()));
  await page.waitForTimeout(150);
  hits = await results(page);
  check('fehlende Belohnung nachgeladen, nur für gleichen Namen im selben Gebiet', same(detailRequests, [{ questIDs: [811] }]) && hits[1] === 'Das Geheimnis Winterspring, 725 Erfahrung, 2 Gold 43 Silber, Nr. 811', [detailRequests, hits]);
  await shot(page, 'quest-dialog-1440');
  await axe(page, 'Dialog der Suche', DIALOG);
  hits = await type(page, 'botengang');
  check('mehr als 20 Treffer: Hinweis', hits.length === 20 && await statusOf(page) === 'Die ersten 20 Treffer. Genauer suchen für weitere.', [hits.length, await statusOf(page)]);
  check('kein Treffer', (await type(page, 'gibtesnicht')).length === 0 && await statusOf(page) === 'Keine Quest gefunden.');
  check('Gegenstände stehen nicht bei den Quests', (await type(page, 'goldbarren')).length === 0);
  check('Nummer', same(await type(page, '801'), [`${LONG} Steinkrallengebirge, 1.750 Erfahrung, 2 Gold 43 Silber 5 Kupfer, Goldbarren, Trank ohne Eintrag, Kupferner "Schlägel" & Co., Bronzene Axt, Kupferhelm der alten Welt, Nr. 801`]), await results(page));
  await page.keyboard.press('ArrowDown');
  await page.keyboard.press('Enter');
  await page.waitForSelector(PICKER, { state: 'detached' });
  await page.waitForTimeout(200);
  await page.keyboard.type('!');
  check('Kürzel an der Schreibmarke, Schreiben geht weiter', await flat(editorOf(page)) === `Danach kommt [quest=801]${LONG}[/quest]!`, await flat(editorOf(page)));

  // Vorschau, Absenden, Bearbeiten
  await page.getByRole('button', { name: 'Vorschau', exact: true }).locator('visible=true').first().click();
  await page.waitForSelector(`${DIALOG} ${QUEST}`);
  await page.locator(`${DIALOG} ${QUEST}`).hover();
  await page.waitForSelector(`${POPOVER}:not([hidden])`);
  check('Vorschau zeigt Quest und Einblendung', await page.locator(`${DIALOG} ${QUEST}`).innerText() === LONG && await flat(page.locator(POPOVER)) === TOOLTIP);
  await page.keyboard.press('Escape');
  await page.waitForSelector(DIALOG, { state: 'detached' });
  await page.getByRole('button', { name: 'Absenden', exact: true }).locator('visible=true').first().click();
  const comment = page.locator('.commentList .comment, .commentList woltlab-core-comment').first();
  await comment.locator(QUEST).waitFor();
  check('Kommentar ohne Neuladen: Quest', await flat(comment.locator('.comment__message')) === `Danach kommt ${LONG}!`, await flat(comment.locator('.comment__message')));
  await comment.locator(QUEST).click();
  await page.waitForSelector(DIALOG);
  check('Kommentar: Klick öffnet genau einen Dialog', await page.locator(DIALOG).count() === 1);
  await page.keyboard.press('Escape');
  await page.waitForSelector(DIALOG, { state: 'detached' });
  check('gemerkt für den Hintergrundabruf', sql("SELECT COUNT(*) FROM wcf1_message_embedded_object o JOIN wcf1_object_type t ON t.objectTypeID = o.messageObjectTypeID WHERE t.objectType = 'com.woltlab.wcf.comment' AND o.embeddedObjectID = 801") === '1');
  // Nach dem Absenden rollt der Core zum neuen Kommentar und schließt dabei offene Menüs; warten, bis die Seite 300 ms ruht
  await comment.locator('.dropdownToggle').first().evaluate((e) => new Promise((resolve) => {
    let timer = setTimeout(resolve, 300);
    addEventListener('scroll', () => { clearTimeout(timer); timer = setTimeout(resolve, 300); });
    e.scrollIntoView({ block: 'center' });
  }));
  await comment.locator('.dropdownToggle').first().click();
  await page.locator('.comment__option--edit:visible').click();
  await page.waitForSelector('.comment .ck-editor__editable, woltlab-core-comment .ck-editor__editable');
  const editing = page.locator('.comment .ck-editor__editable, woltlab-core-comment .ck-editor__editable').first();
  check('Bearbeiten: Kürzel wieder als Text', await flat(editing) === `Danach kommt [quest='801']${LONG}[/quest]!`, await flat(editing));

  // Zitieren: markierter Text des Artikels
  await page.reload({ waitUntil: 'networkidle' });
  const selection = await page.evaluate(() => {
    const range = document.createRange();
    range.selectNodeContents(document.querySelector('.htmlContent p'));
    getSelection().removeAllRanges();
    getSelection().addRange(range);
    return getSelection().toString();
  });
  check('markierter Text: Namen, ohne Inhalt der Tooltips', selection.replace(/\s+/g, ' ').trim() === `Sprecht zuerst über ${LONG}, danach folgt Verborgene Feinde.`, selection);
  await page.close();

  // 5) Quest-Gefährten: Name aus dem Verzeichnis mit Tooltip, sonst wie bisher
  const member = await login('HallMember');
  await member.goto(`${BASE}/index.php?loot-and-order-guild-hall-quests/`, { waitUntil: 'networkidle' });
  const titles = await member.locator('.lootAndOrderQuests__title').evaluateAll((l) => l.map((e) => [e.innerText.replace(/\s+/g, ' ').trim(), e.querySelector('button') !== null]));
  check('Quest-Gefährten: Tooltip nur für Quests aus dem Verzeichnis', same(titles.filter(([, linked]) => linked), [['Verborgene Feinde', true], ['Die vergessenen Teiche', true]]) && titles.some(([name, linked]) => name === 'Ebenenschreiter-Bedrohung' && !linked), titles);
  // Rollen schließt die Einblendung, deshalb vorher in die Mitte
  await member.locator(QUEST).last().evaluate((e) => e.scrollIntoView({ block: 'center' }));
  await member.waitForTimeout(200);
  await member.locator(QUEST).last().hover();
  await member.waitForSelector(`${POPOVER}:not([hidden])`);
  tooltip = await flat(member.locator(POPOVER));
  check('Quest-Gefährten: Einblendung', tooltip === 'Die vergessenen Teiche Quest · Brachland Beginn Tonga Runetotem Brachland 52,2 / 31,9 Abgabe Tonga Runetotem Brachland 52,2 / 31,9 Ortsdaten von ForeverDB.net „Seht nach den Teichen.“ 420 Erfahrung', tooltip);
  await member.waitForTimeout(200);
  await shot(member, 'quest-gefaehrten-1440');
  await member.mouse.move(5, 5);
  await axe(member, 'Quest-Gefährten', '#main');
  await contrast(member, 'Quest-Gefährten', '.lootAndOrderArmory__panel');
  for (const width of [390, 768, 1024, 1920]) {
    await member.setViewportSize({ width, height: 900 });
    check(`Quest-Gefährten ${width} px: kein seitliches Scrollen`, await member.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
    await shot(member, `quest-gefaehrten-${width}`);
  }

  // 6) Rechte: BBCode für die Gruppe gesperrt
  await member.setViewportSize({ width: 1440, height: 1000 });
  await member.goto(url, { waitUntil: 'networkidle' });
  await openComment(member);
  await editorOf(member).click();
  await pressButton(member);
  check('Mitglied: Suche', (await type(member, 'teiche')).length === 1);
  await member.context().close();
  sql("INSERT INTO wcf1_user_group_option_value (groupID, optionID, optionValue) SELECT g.groupID, o.optionID, 'html,quest' FROM wcf1_user_group g JOIN wcf1_user_group_option o ON o.optionName = 'user.comment.disallowedBBCodes' WHERE g.groupType IN (1, 3) ON DUPLICATE KEY UPDATE optionValue = 'html,quest'");
  execFileSync('bash', ['-c', `rm -f ${WSC}/cache/cache.*`]);
  const user = await login('HallUser');
  await user.goto(url, { waitUntil: 'networkidle' });
  await openComment(user);
  await editorOf(user).click();
  if (!await user.locator('.ck-button[data-cke-tooltip-text="Gegenstand einfügen"], .ck-button:has-text("Gegenstand einfügen")').locator('visible=true').first().isVisible()) {
    await user.locator('.ck-toolbar__grouped-dropdown > .ck-button').locator('visible=true').first().click();
  }
  check('BBCode gesperrt: kein Knopf für Quests, der für Gegenstände bleibt', await user.locator('.ck-button[data-cke-tooltip-text="Quest einfügen"], .ck-button:has-text("Quest einfügen")').count() === 0
    && await user.locator('.ck-button[data-cke-tooltip-text="Gegenstand einfügen"], .ck-button:has-text("Gegenstand einfügen")').count() > 0);
  await user.context().close();

  // 7) Endpunkte: falsche Eingaben
  const api = async (target, method, route, body) => target.evaluate(async ([m, r, b]) => {
    const token = document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '';
    const response = await fetch(`${window.WSC_RPC_API_URL}lootandorder/roster/${r}`, { method: m, headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-Xsrf-Token': decodeURIComponent(token), ...(b ? { 'Content-Type': 'application/json' } : {}) }, body: b && JSON.stringify(b) });
    return [response.status, await response.json().catch(() => null)];
  }, [method, route, body]);
  await acp.goto(url);
  const invalid = await Promise.all([
    api(acp, 'GET', 'quests&query=a'), api(acp, 'GET', `quests&query=${'x'.repeat(101)}`), api(acp, 'GET', 'quests'),
    api(acp, 'POST', 'quests/details', { questIDs: [] }), api(acp, 'POST', 'quests/details', { questIDs: Array.from({ length: 21 }, (_, i) => i + 1) }), api(acp, 'POST', 'quests/details', { questIDs: ['x'] }),
  ]);
  check('Endpunkte weisen falsche Eingaben ab', invalid.every(([code]) => code === 400), invalid);
  const details = await api(acp, 'POST', 'quests/details', { questIDs: [812, 814, 999999] });
  check('Belohnungen nur, wo gespeichert', details[0] === 200 && same(details[1].summaries, { 812: 'Winterspring, 725 Erfahrung, 90 Silber, Brosche' }), details);
  check('Vorbereiten: unbekannte Nummer ohne Fehler, ungültige Route', (await api(acp, 'POST', 'quests/999999/prepare'))[0] === 200 && (await api(acp, 'POST', 'quests/0/prepare'))[0] === 404);

  // 8) ACP: Knopf im Artikel, Übersicht
  watch(acp);
  await acp.goto(`${BASE}/acp/index.php?article-add/&isMultilingual=0`, { waitUntil: 'networkidle' });
  await editorOf(acp).click();
  await pressButton(acp);
  hits = await type(acp, 'teiche');
  check('ACP: Suche', same(hits, ['Die vergessenen Teiche Brachland, 420 Erfahrung, Nr. 870']), hits);
  await acp.waitForTimeout(300);
  await shot(acp, 'quest-dialog-acp-1440');
  await axe(acp, 'Dialog im ACP', DIALOG);
  await acp.locator(RESULT).first().click();
  await acp.waitForSelector(PICKER, { state: 'detached' });
  check('ACP: Kürzel eingefügt', await flat(editorOf(acp)) === '[quest=870]Die vergessenen Teiche[/quest]', await flat(editorOf(acp)));
  await acp.goto(`${BASE}/acp/index.php?loot-and-order-character-overview/`);
  const section = acp.locator('#content section.section', { has: acp.getByRole('heading', { name: 'Quests in Beiträgen' }) });
  const overview = await flat(section);
  // verlinkt: 801, 5728, 811, 814, 815, 4941, 6567, 79192, 3446, 883, 95183; dazu offen: 870
  check('ACP-Übersicht', /erfolgreich/.test(overview) && /39 Quests aus WoW Forever\. Stand:/.test(overview) && /11 in Beiträgen, mit den offenen der Charaktere 12, davon 9 mit Text und Belohnungen/.test(overview), overview);
  // in der Liste: 4941, 6567, 79192, 3446, 870; geladen: 883, 95183. Die Zeitpunkte stehen nicht im auslesbaren Text
  check('ACP-Übersicht: Orte', /Beginn und Abgabe bei 7 von 12 Quests in Beiträgen und bei Charakteren bekannt Letzter Abruf: – pausiert bis \(HTTP 429 for \/downloads\/addon-manifest\.json\) Datenstand 2026-12-29\.test, Orte zu 2 von 39 Quests des Verzeichnisses\. Quelle: ForeverDB\.net \(GPL-3\.0\)/.test(overview), overview);
  if (SHOTS) await section.screenshot({ path: `${SHOTS}/quest-acp-uebersicht.png` });

  // 9) Leeres Verzeichnis nach der Installation
  sql('DELETE FROM wcf1_lootandorder_quest_directory');
  await acp.goto(`${BASE}/acp/index.php?article-add/&isMultilingual=0`, { waitUntil: 'networkidle' });
  await editorOf(acp).click();
  await pressButton(acp);
  await type(acp, 'teiche');
  check('leeres Verzeichnis: Hinweis', /wird gerade aufgebaut/.test(await statusOf(acp)), await statusOf(acp));
  page = await open(1440);
  check('leeres Verzeichnis: Beitrag zeigt den Text', await page.locator(QUEST).count() === 0 && /Sprecht zuerst über Umweg, danach folgt x\./.test(await flat(page.locator('.htmlContent').first())));

  check('Benutzer der Testdaten', Object.keys(users).length === 2);
  check('keine JavaScript-Fehler', errors.length === 0, errors);
  await browser.close();
  console.log(`quest-links-local: ${passed} ok, ${failed} failed`);
  process.exit(failed ? 1 : 0);
})().catch((error) => {
  console.error(error);
  process.exit(1);
});
