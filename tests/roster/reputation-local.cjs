'use strict';
// Ruf auf der Armory-Seite (ab Roster 0.38.0, Farben ab Stil 1.1.11) im Browser auf einer LOKALEN Testinstanz: erst
// scripts/testenv/seed-guild-hall.php (Benutzer HallMember mit und HallUser ohne Recht der Gildenhalle), dann
// scripts/testenv/seed-character-recipes.php (Charaktere mit Armory und Ruf aus den Fixtures). 390 bis 1920 px im Stil „Loot & Order“ und
// im Core-Stil, Rechte, Einklappen, Tastatur, Farben, alle acht Rufstufen, Schalter, Bewerbung.
//   sudo -E node tests/roster/reputation-local.cjs
// Schreibt auf der Instanz direkt in die Datenbank (mysql, als root). Der Browser erreicht nur localhost. E2E_SHOTS=<Ordner>
// legt Bildschirmfotos ab.
const { execFileSync } = require('child_process');
const { chromium } = require('playwright');
const { acpLogin } = require('../../scripts/testenv/acp-login.cjs');
const { accessibility } = require('./accessibility.cjs');

const BASE = 'http://localhost';
const PASSWORD = 'e2e-Kennwort-1';
const SHOTS = process.env.E2E_SHOTS;
const sql = (query) => execFileSync('mysql', ['wsc', '-N', '-B', '--default-character-set=utf8mb4', '-e', query], { encoding: 'utf8' }).trim();
let passed = 0;
let failed = 0;
function check(name, ok, detail = '') {
  ok ? passed++ : failed++;
  console.log(`${ok ? 'ok  ' : 'FAIL'} ${name}${ok ? '' : ` ${JSON.stringify(detail)}`}`);
}
const { axe, contrast } = accessibility(check);
const same = (a, b) => JSON.stringify(a) === JSON.stringify(b);
const PANEL = '.lootAndOrderArmory__panel--reputation';

const inspect = () => {
  const panel = document.querySelector('.lootAndOrderArmory__panel--reputation');
  const text = (el) => el.innerText.replace(/\s+/g, ' ').trim();
  const rect = (el) => el.getBoundingClientRect();
  const width = document.documentElement.clientWidth;
  const groups = [...panel.querySelectorAll('.lootAndOrderReputation__group')];
  const factions = [...panel.querySelectorAll('.lootAndOrderReputation__faction')];
  const visible = factions.filter((el) => el.checkVisibility());
  const hit = (a, b) => a.left < b.right - 0.5 && b.left < a.right - 0.5 && a.top < b.bottom - 0.5 && b.top < a.bottom - 0.5;
  return {
    last: panel === [...document.querySelectorAll('.lootAndOrderArmory__panel')].pop(),
    parchment: getComputedStyle(panel).backgroundImage.includes('parchment-light.webp'),
    fullWidth: Math.abs(rect(panel).width - rect(panel.parentElement).width) < 1,
    titles: groups.map((g) => text([...g.querySelectorAll('h3, summary')].find((el) => el.checkVisibility()))),
    open: groups.map((g) => g.querySelector('ul').checkVisibility()),
    columns: new Set(groups.map((g) => Math.round(rect(g).left))).size,
    texts: visible.map(text),
    // Name, Stufe, Balken und Punkte dürfen sich nicht überlagern
    overlaps: visible.filter((f) => [...f.children].some((a, i, all) => all.slice(i + 1).some((b) => hit(rect(a), rect(b))))).map(text),
    tierOffset: Math.max(...visible.map((f) => Math.abs(rect(f.querySelector('.lootAndOrderReputation__name')).top - rect(f.querySelector('.lootAndOrderReputation__tier')).top))),
    bars: factions.map((f) => {
      const bar = f.querySelector('.lootAndOrderArmory__bar');
      const fill = bar.firstElementChild;
      return [f.className.split('--')[1], getComputedStyle(fill).backgroundColor, bar.checkVisibility() ? Math.round((rect(fill).width / rect(bar).width) * 100) : null];
    }),
    toggles: [...panel.querySelectorAll('summary')].filter((s) => s.checkVisibility()).map((s) => rect(s).height),
    scroll: document.documentElement.scrollWidth > width,
    outside: [...panel.querySelectorAll('*')].filter((el) => el.checkVisibility() && rect(el).right > width + 0.5).map((el) => el.className),
  };
};

(async () => {
  const id = (slug) => sql(`SELECT characterID FROM wcf1_lootandorder_character WHERE slug = '${slug}-surname'`);
  const [m01, m03, m07] = ['m01', 'm03', 'm07'].map(id);
  const page01 = `loot-and-order-character/${m01}/`;
  const styles = { 'Loot & Order': sql('SELECT styleID FROM wcf1_style WHERE isDefault = 1'), Core: sql('SELECT MIN(styleID) FROM wcf1_style WHERE isDefault = 0') };
  const browser = await chromium.launch({ args: ['--no-proxy-server', '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE localhost'] });
  const errors = [];
  const states = { guest: undefined };
  for (const [key, name] of [['member', 'HallMember'], ['user', 'HallUser'], ['admin', '']]) {
    const context = await browser.newContext({ locale: 'de-DE' });
    const page = await context.newPage();
    if (key === 'admin') {
      await acpLogin(page, BASE);
    } else {
      await page.goto(`${BASE}/index.php?login/`);
      await page.fill('input[name=username]', name);
      await page.fill('input[name=password]', PASSWORD);
      await Promise.all([page.waitForNavigation(), page.locator('input[name=password]').press('Enter')]);
    }
    states[key] = await context.storageState();
    await context.close();
  }
  const open = async (who, url, width = 1440) => {
    const context = await browser.newContext({ locale: 'de-DE', viewport: { width, height: 900 }, reducedMotion: 'reduce', storageState: states[who], deviceScaleFactor: SHOTS ? 2 : 1 });
    const page = await context.newPage();
    page.on('pageerror', (e) => errors.push(e.message));
    const response = await page.goto(`${BASE}/index.php?${url}`, { waitUntil: 'networkidle' });
    check(`${who} ${url} ${width} px: HTTP 200`, response.status() === 200, response.status());
    return page;
  };
  const shot = async (page, name) => { if (SHOTS) await page.locator(PANEL).screenshot({ path: `${SHOTS}/${name}.png` }); };

  // 1) Rechte: nur mit dem Recht der Gildenhalle; die übrige Seite bleibt für alle gleich
  // Gäste sehen die Seite nur, wenn „Jeder“ das Roster sehen darf (wie auf der Zielseite)
  sql("UPDATE wcf1_user_group_option_value SET optionValue = 1 WHERE groupID = 1 AND optionID = (SELECT optionID FROM wcf1_user_group_option WHERE optionName = 'user.lootandorder.canViewRoster')");
  execFileSync('bash', ['-c', 'rm -f /var/www/wsc/cache/cache.*']);
  for (const [who, count] of [['guest', 0], ['user', 0], ['member', 1], ['admin', 1]]) {
    const page = await open(who, page01);
    check(`${who}: Ruf ${count ? 'sichtbar' : 'nicht im Quelltext'}`, await page.locator(PANEL).count() === count && (await page.content()).includes('Magramklan') === (count === 1), await page.locator(PANEL).count());
    check(`${who}: Berufe sichtbar`, await page.locator('.lootAndOrderArmory__professions').count() === 1);
    await page.context().close();
  }

  // 2) Aufbau und Darstellung je Breite und Stil
  const titles = ['Horde 4', 'Steamwheedle-Kartell 5', 'Weitere Fraktionen 6', 'Verfeindet 2'];
  for (const [style, styleID] of Object.entries(styles)) {
    sql(`UPDATE wcf1_user SET styleID = ${styleID} WHERE username = 'HallMember'`);
    for (const width of [1920, 1440, 1201, 1200, 1024, 769, 768, 390, 320]) {
      const page = await open('member', page01, width);
      const p = await page.evaluate(inspect);
      const label = `${style} ${width} px`;
      const phone = width <= 768;
      check(`${label}: vier Gruppen, Block ganz unten über die volle Breite`, same(p.titles, titles) && p.last && p.fullWidth, p);
      check(`${label}: ${phone ? 'nur Horde offen' : 'alles offen'}`, same(p.open, phone ? [true, false, false, false] : [true, true, true, true]) && p.toggles.length === (phone ? 3 : 0) && p.toggles.every((h) => h >= 24), [p.open, p.toggles]);
      check(`${label}: Spalten`, p.columns === (phone ? 1 : width <= 1200 ? 2 : 4), p.columns);
      check(`${label}: Rufstufe neben der ersten Zeile des Namens`, p.tierOffset <= 1, p.tierOffset);
      check(`${label}: nichts überlagert, kein seitliches Scrollen`, !p.overlaps.length && !p.scroll && !p.outside.length, [p.overlaps, p.scroll, p.outside]);
      if (style !== 'Core') check(`${label}: Pergament`, p.parchment);
      if (width === 1440) {
        check(`${label}: Text je Fraktion`, same([p.texts[0], p.texts[1], p.texts[16]], ['Undercity Respektvoll 1.306 / 21.000', 'Orgrimmar Wohlwollend 8.448 / 12.000', 'Blutsegelbukaniere Hasserfüllt 13.350 / 36.000']), p.texts);
        check(`${label}: Balkenlänge`, p.bars[1][2] === 70 && p.bars[0][2] === 6 && p.bars[15][2] === 68, p.bars);
      }
      const color = (kind) => new Set(p.bars.filter((b) => b[0] === kind).map((b) => b[1]));
      const colors = ['friendly', 'neutral', 'hostile'].map(color);
      check(`${label}: je Haltung eine eigene Farbe`, colors.every((c) => c.size === 1) && new Set(colors.map((c) => [...c][0])).size === 3, p.bars);
      if (style !== 'Core') check(`${label}: Farben des Stils`, same(colors.map((c) => [...c][0]), ['rgb(61, 107, 31)', 'rgb(125, 88, 10)', 'rgb(122, 17, 13)']), colors.map((c) => [...c]));
      if ([1440, 390].includes(width)) await axe(page, label, PANEL);
      if (style !== 'Core' && [1440, 390].includes(width)) await contrast(page, label, PANEL);
      await shot(page, `ruf-${style === 'Core' ? 'core' : 'lo'}-${width}`);
      if (width === 390) {
        // Tastatur: Gruppe auf- und zuklappen
        const summary = page.locator(`${PANEL} summary`).nth(2);
        await summary.focus();
        check(`${label}: Fokus sichtbar`, await summary.evaluate((el) => { const s = getComputedStyle(el); return s.outlineStyle !== 'none' && parseFloat(s.outlineWidth) > 0; }));
        await page.keyboard.press('Enter');
        check(`${label}: Eingabetaste öffnet „Verfeindet“`, same((await page.evaluate(inspect)).open, [true, false, false, true]));
        await axe(page, `${label}, geöffnet`, PANEL);
        await shot(page, `ruf-offen-${style === 'Core' ? 'core' : 'lo'}-390`);
        await page.keyboard.press('Space');
        check(`${label}: Leertaste schließt sie`, same((await page.evaluate(inspect)).open, [true, false, false, false]));
      }
      await page.context().close();
    }
  }
  sql(`UPDATE wcf1_user SET styleID = ${styles['Loot & Order']} WHERE username = 'HallMember'`);

  // 3) Balken gegen das Pergament: 3 : 1 an der hellsten und dunkelsten Stelle (Perzentile wie in accessibility.cjs)
  {
    const page = await open('member', page01);
    await page.addStyleTag({ content: `${PANEL} .lootAndOrderReputation, ${PANEL} p { visibility: hidden !important; }` });
    const png = (await page.locator(PANEL).screenshot()).toString('base64');
    // Mitte der Tafel ohne Titelleiste und Rahmen, wie in accessibility.cjs
    const ratios = await page.evaluate(async (data) => {
      const image = new Image();
      image.src = `data:image/png;base64,${data}`;
      await image.decode();
      const canvas = Object.assign(document.createElement('canvas'), { width: image.width, height: image.height });
      const context = canvas.getContext('2d');
      context.drawImage(image, 0, 0);
      const lum = (c) => c.map((v) => v / 255).map((v) => (v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4)).reduce((sum, v, i) => sum + v * [0.2126, 0.7152, 0.0722][i], 0);
      const pixels = context.getImageData(...[image.width * 0.12, image.height * 0.35, image.width * 0.76, image.height * 0.4].map(Math.round)).data;
      const lums = [];
      for (let i = 0; i < pixels.length; i += 4) lums.push(lum([...pixels.slice(i, i + 3)]));
      lums.sort((a, b) => a - b);
      return [[61, 107, 31], [125, 88, 10], [122, 17, 13]].map(lum).map((l) => (lums[Math.floor(lums.length * 0.01)] + 0.05) / (l + 0.05));
    }, png);
    check(`Balken ≥ 3 : 1 zum Pergament (grün, ocker, rot: ${ratios.map((r) => r.toFixed(2)).join(', ')})`, ratios.every((r) => r >= 3), ratios);
    await page.context().close();
  }

  // 4) Kleiner Charakter und alle acht Rufstufen
  let page = await open('member', `loot-and-order-character/${m03}/`);
  let p = await page.evaluate(inspect);
  check('m03: Fraktion mit 0 Punkten fehlt', p.bars.length === 11 && !p.texts.some((t) => t.includes('Durotar')), p.texts);
  await page.context().close();
  const tiers = ['Hasserfüllt', 'Feindselig', 'Unfreundlich', 'Neutral', 'Freundlich', 'Wohlwollend', 'Respektvoll', 'Ehrfürchtig'];
  sql(`DELETE FROM wcf1_lootandorder_character_reputation WHERE characterID = ${m03};
    INSERT INTO wcf1_lootandorder_character_reputation (characterID, factionID, name, tier, tierName, value, valueMax) VALUES ${tiers.map((t, i) => `(${m03}, ${5000 + i}, 'Ein sehr langer Name einer Fraktion ${i} <b>&', ${i}, '${t}', 999, ${i === 7 ? 1000 : 3000})`).join(', ')};`);
  for (const width of [1440, 390]) {
    page = await open('member', `loot-and-order-character/${m03}/`, width);
    await page.evaluate((selector) => document.querySelectorAll(`${selector} details`).forEach((d) => { d.open = true; }), PANEL);
    p = await page.evaluate(inspect);
    check(`acht Stufen ${width} px: Gruppen und Reihenfolge`, same(p.titles, ['Weitere Fraktionen 5', 'Verfeindet 3']) && same(p.texts.map((t) => tiers.findIndex((x) => t.includes(x))), [7, 6, 5, 4, 3, 2, 1, 0]), [p.titles, p.texts]);
    check(`acht Stufen ${width} px: Ehrfürchtig mit vollem Balken, ohne Punkte`, p.bars[0][2] === 100 && !p.texts[0].includes('999') && p.texts[1].includes('999 / 3.000'), [p.bars[0], p.texts[0]]);
    check(`acht Stufen ${width} px: langer Name maskiert und nicht überlagert`, p.texts[0].includes('<b>&') && !p.overlaps.length && !p.scroll, p.overlaps);
    await page.context().close();
  }

  // 5) Schalter unter „Meine Charaktere“
  sql(`INSERT INTO wcf1_lootandorder_character_to_user (characterID, userID, verification, time) SELECT ${m01}, userID, 'battlenet', UNIX_TIMESTAMP() FROM wcf1_user WHERE username = 'HallMember'`);
  const stored = () => Number(sql(`SELECT COUNT(*) FROM wcf1_lootandorder_character_reputation WHERE characterID = ${m01}`));
  const edit = `loot-and-order-character-edit/${m01}/`;
  const save = (form) => Promise.all([form.waitForNavigation(), form.locator('#main .formSubmit input[type=submit], #main .formSubmit button[type=submit]').first().click()]);
  page = await open('member', edit, 390);
  check('Schalter: Vorgabe an', await page.locator('input[name=showReputation][value="1"]').isChecked());
  check('Formular 390 px: kein seitliches Scrollen', await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth));
  await axe(page, 'Formular', '#main form');
  if (SHOTS) await page.screenshot({ path: `${SHOTS}/schalter-390.png`, fullPage: true });
  await save(page);
  check('Schalter: Speichern ohne Änderung behält die Werte', stored() === 17, stored());
  await page.goto(`${BASE}/index.php?${edit}`);
  await page.locator('label[for="showReputation_no"]').click();
  await save(page);
  check('Schalter: Werte gelöscht, Badge in „Meine Charaktere“', stored() === 0 && await page.getByText('Ruf verborgen', { exact: true }).count() === 1, stored());
  await page.goto(`${BASE}/index.php?${page01}`, { waitUntil: 'networkidle' });
  check('Schalter: Block fehlt, Berufe bleiben', await page.locator(PANEL).count() === 0 && await page.locator('.lootAndOrderArmory__professions').count() === 1);
  await page.goto(`${BASE}/index.php?${edit}`);
  check('Schalter: Formular zeigt „Nein“', await page.locator('input[name=showReputation][value="0"]').isChecked());
  await page.context().close();

  // 6) außerhalb der Gilde und in der Bewerbung kein Ruf
  sql(`INSERT IGNORE INTO wcf1_lootandorder_character_reputation (characterID, factionID, name, tier, tierName, value, valueMax) VALUES (${m07}, 76, 'Orgrimmar', 4, 'Freundlich', 1, 6000);
    UPDATE wcf1_lootandorder_character SET guildRank = NULL WHERE characterID = ${m07}`);
  page = await open('admin', `loot-and-order-character/${m07}/`);
  check('außerhalb der Gilde: kein Ruf', await page.locator(PANEL).count() === 0);
  await page.context().close();
  sql(`DELETE FROM wcf1_lootandorder_application;
    INSERT INTO wcf1_lootandorder_application (applicationID, status, accessTokenHash, accountHash, region, characterName, level, classID,
      raceID, characterUpdated, roles, playDays, experience, motivation, time, lastActivity) VALUES
      (1, 'new', 'a1', 'b1', 'eu', 'Bewerbereins', 42, 2, 2, UNIX_TIMESTAMP(), 'damage', 'mon', 'x', 'x', UNIX_TIMESTAMP(), UNIX_TIMESTAMP());
    INSERT INTO wcf1_lootandorder_application_armory (applicationID, data, lastFetch, lastAttempt, status)
      SELECT 1, data, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'ok' FROM wcf1_lootandorder_character_armory WHERE characterID = ${m01};`);
  page = await open('admin', 'loot-and-order-application-detail/1/');
  check('Bewerbung: Berufe, kein Ruf', await page.locator('.lootAndOrderArmory__professions').count() === 1 && await page.locator(PANEL).count() === 0);
  await page.context().close();

  check('keine Skriptfehler', errors.length === 0, errors);
  await browser.close();
  console.log(`reputation-local: ${passed} passed, ${failed} failed`);
  process.exit(failed ? 1 : 0);
})().catch((e) => { console.error(e); process.exit(1); });
