'use strict';
// Ende-zu-Ende-Test des Bewerbungspakets auf einer LOKALEN Testinstanz (scripts/ci/integration-setup.sh): Bewerbung
// absenden bei hängender Blizzard-API, geheimer Link, Antworten, gleichzeitige Entscheidungen, Kommentar, Übernahme,
// Zurückziehen nach Ablehnung, Löschen. Die Anmeldung mit Battle.net ersetzt eine Charakterauswahl in der Sitzung.
//   node tests/applications/e2e-local.cjs [wsc-dir] [baseUrl]        (als root oder www-data)
// Schreibt auf der Instanz. Keine Anfrage an Blizzard: Der Proxy der Instanz zeigt auf 127.0.0.1:9; dort lauscht
// zeitweise dieser Test und antwortet nie.
const net = require('net');
const { execFileSync } = require('child_process');
const { chromium, devices } = require('playwright');
const { acpLogin } = require('../../scripts/testenv/acp-login.cjs');
const { battleNetLogo, logoOk } = require('../../scripts/testenv/battle-net-logo.cjs');

const WSC = process.argv[2] || '/var/www/wsc';
const BASE = (process.argv[3] || 'http://localhost').replace(/\/$/, '');
if (!/^http:\/\/(localhost|127\.0\.0\.1)(:\d+)?$/.test(BASE)) {
  console.error('refusing: only for a local instance');
  process.exit(2);
}
const helper = (...args) => JSON.parse(execFileSync('php', [`${__dirname}/e2e-helper.php`, WSC, ...args.map(String)], { encoding: 'utf8' }));
let checks = 0;
let failed = 0;
function check(label, ok, detail = '') {
  checks++;
  console.log(`${ok ? 'ok  ' : 'FAIL'} ${label}${detail !== '' ? ` (${detail})` : ''}`);
  if (!ok) failed++;
}
const body = async (page) => (await page.locator('body').innerText()).replace(/\s+/g, ' ');
// Zeitangaben stehen im Schatten-DOM von woltlab-core-date-time; Vergleich über das Attribut (Sekunden Abweichung erlaubt)
const showsTime = (page, time) => page.locator('woltlab-core-date-time').evaluateAll(
  (list, want) => list.some((e) => Math.abs(new Date(e.getAttribute('date')).getTime() - want) < 120000), time);
const STATUS = `${BASE}/index.php?loot-and-order-application-status/`;
const submit = async (page, button) => {
  // wie in acp-login.cjs: erst absenden, wenn der Core das XSRF-Token eingetragen hat
  await page.waitForFunction(() => [...document.querySelectorAll('form input[name=t]')].every((e) => e.value !== ''));
  await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), button.click()]);
  // Bestätigungsseite des Core mit verzögerter Weiterleitung: gleich folgen, sonst unterbricht sie einen späteren Aufruf
  const refresh = page.locator('meta[http-equiv=refresh]');
  if (await refresh.count()) {
    await page.goto((await refresh.getAttribute('content')).replace(/^\d+;\s*URL=/i, ''), { waitUntil: 'load' });
  }
};
const shot = async (page, name) => { if (process.env.E2E_SHOTS) await page.screenshot({ path: `${process.env.E2E_SHOTS}/${name}.png`, fullPage: true }); };

(async () => {
  const browser = await chromium.launch();
  const errors = [];
  const context = async (name, options = {}) => {
    const c = await browser.newContext({ locale: 'de-DE', ...options, ...(name ? { userAgent: `lo-e2e-${name}` } : {}) });
    c.setDefaultTimeout(10000);
    c.on('page', (p) => p.on('pageerror', (e) => errors.push(`${name}: ${e.message}`)));
    return c;
  };
  const select = async (page, name, ...nrs) => {
    // networkidle: Der Hintergrundaufruf der Seite schreibt sonst die alte Sitzung über die Auswahl
    await page.goto(`${BASE}/`, { waitUntil: 'networkidle' });
    helper('selection', `lo-e2e-${name}`, ...nrs);
    await page.goto(`${BASE}/index.php?loot-and-order-application/`, { waitUntil: 'load' });
  };
  const fill = async (page) => {
    await page.locator('input[name^="roles"]').first().check();
    await page.fill('textarea[name=motivation]', 'Testtext');
    await page.locator('input[name=rules]').check();
    await page.locator('input[name=privacy]').check();
  };
  const apply = async (page, name, nr) => {
    await select(page, name, nr);
    await fill(page);
    await submit(page, page.locator('#content .formSubmit [type=submit]').first());
    return Number(helper('scalar', 'SELECT MAX(applicationID) FROM wcf1_lootandorder_application'));
  };

  // ---- Absenden bei hängender API (K10), Link nur einmal (A1) ----
  const { defaultBrowserType, ...iphone } = devices['iPhone 13'];
  const guest = await context('guest', { ...iphone, permissions: ['clipboard-read', 'clipboard-write'] });
  const page = await guest.newPage();
  await select(page, 'guest', 1);
  await fill(page);
  const sockets = [];
  const silent = net.createServer((s) => { sockets.push(s); s.on('error', () => {}); });
  await new Promise((resolve, reject) => silent.once('error', reject).listen(9, '127.0.0.1', resolve));
  const start = Date.now();
  await submit(page, page.locator('#content .formSubmit [type=submit]').first());
  const seconds = (Date.now() - start) / 1000;
  const id = Number(helper('scalar', 'SELECT MAX(applicationID) FROM wcf1_lootandorder_application'));
  check('K10: status page while the API hangs', seconds < 5, `${seconds.toFixed(1)} s`);
  check('A1: address contains only the number', page.url().includes('application-status/') && !/key=/.test(page.url()), page.url());
  const link = await page.locator('#lootAndOrderApplicationLink').getAttribute('href').catch(() => null);
  const token = (/key=([0-9a-f]{40})/.exec(link || '') || [])[1] || 'missing';
  check('A1: link shown after submitting', token.length === 40);
  check('K10: retrieval announced', (await body(page)).includes('Die Armory wird gerade im Hintergrund abgerufen'));
  check('page fits the phone', await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth));
  // Safari zeigt den Knopf wie Chromium, sobald es die Zwischenablage gibt; hier zählt nur der Abstand
  await page.locator('#lootAndOrderApplicationLinkCopy').waitFor();
  const gaps = await page.evaluate(() => {
    const box = (e) => e.getBoundingClientRect();
    const link = document.querySelector('#lootAndOrderApplicationLink').closest('p');
    return [box(link).top - box(link.previousElementSibling).bottom,
      box(document.querySelector('#lootAndOrderApplicationLinkCopy')).top - box(link).bottom].map(Math.round);
  });
  check('distance between text, link and button', gaps.every((g) => g >= 8 && g <= 16), `${gaps.join(' and ')} px`);
  await shot(page, 'issued-m');
  await page.locator('#lootAndOrderApplicationLinkCopy').click();
  await page.locator('#systemNotification.active, .systemNotification.active, #systemNotification').first().waitFor().catch(() => {});
  check('A1: button copies the link', await page.evaluate(() => navigator.clipboard.readText()) === link);
  check('A1: key in no session table', helper('token', token) === 0);
  await page.reload({ waitUntil: 'load' });
  check('A1: link shown only once', (await page.locator('#lootAndOrderApplicationLink').count()) === 0 && (await body(page)).includes('Testtext'));
  for (const s of sockets) s.destroy();
  await new Promise((resolve) => { silent.close(resolve); });
  for (let i = 0; i < 10 && helper('jobs') > 0; i++) await guest.request.post(`${BASE}/index.php?background-queue-perform/`);
  check('K10: background job done, attempt stored', helper('jobs') === 0
    && helper('scalar', `SELECT status FROM wcf1_lootandorder_application_armory WHERE applicationID = ${id}`) === 'error');

  // ---- 0.4.1: Charaktere der Gilde nicht zur Auswahl, Abstand des Knopfs ----
  helper('icons');
  helper('guild', 51);
  helper('guild', 52);
  const member = await context('member', { ...iphone });
  const p3 = await member.newPage();
  await select(p3, 'member', 51, 53, 54);
  const options = (await p3.locator('input[name=character]').evaluateAll((l) => l.map((e) => `${e.value}${e.checked ? '*' : ''}`))).join(' ');
  check('guild: only characters outside the guild, the first one selected', options === '980053* 980054', options);
  // Liste wie in der Auswahl: Name, Stufe, Klasse, Volk und beide Symbole (vom Test gespeichert)
  const members = async () => p3.locator('.lootAndOrderApplicationGuildMembers li').evaluateAll((l) => l.map((e) => {
    const images = [...e.querySelectorAll('img')];
    return `${e.innerText.trim()} | ${images.map((i) => i.title).join('+')} | ${images.every((i) => i.complete && i.naturalWidth > 0)}`;
  }).join(' ; '));
  await p3.locator('.lootAndOrderApplicationGuildMembers img').last().evaluate((i) => i.decode()).catch(() => {});
  const listed = await members();
  check('guild: notice lists the character with icons and level', (await body(p3)).includes('bereits in der Gilde und deshalb nicht zur Auswahl')
    && listed === 'Testtroll51 – Stufe 20 Krieger (Troll) | Krieger+Troll | true', listed);
  const slots = await p3.locator('label:has(input[name=character])').evaluateAll((l) => l.map(
    (e) => `${e.querySelectorAll('img').length}+${e.querySelectorAll('.lootAndOrderApplicationOption__image--none').length}`).join(' '));
  check('placeholder for a race without a known icon', slots === '2+0 1+1', slots);
  await shot(p3, 'guild-m');
  await p3.locator('input[name=character]').first().evaluate((e) => { e.value = '980051'; });
  await fill(p3);
  const count = helper('scalar', 'SELECT COUNT(*) FROM wcf1_lootandorder_application');
  await submit(p3, p3.locator('#content .formSubmit [type=submit]').first());
  check('guild: manipulated choice is refused', helper('scalar', 'SELECT COUNT(*) FROM wcf1_lootandorder_application') === count);
  await select(p3, 'member', 51, 52);
  check('guild: all characters are members', p3.url().includes('application-apply') || p3.url().includes('order-apply'), p3.url());
  await p3.locator('.lootAndOrderApplicationGuildMembers img').last().evaluate((i) => i.decode()).catch(() => {});
  const all = await members();
  check('guild: notice for this case', (await body(p3)).includes('Dafür brauchst du keine Bewerbung')
    && all === [51, 52].map((nr) => `Testtroll${nr} – Stufe 20 Krieger (Troll) | Krieger+Troll | true`).join(' ; '), all);
  await shot(p3, 'guild-all-m');
  await p3.goto(`${BASE}/index.php?loot-and-order-apply/`, { waitUntil: 'load' });
  check('guild: notice only once', !(await body(p3)).includes('Testtroll51'));
  const gap = await p3.evaluate(() => {
    const button = document.querySelector('.formSubmit a.buttonPrimary');
    const text = [...button.closest('section').querySelectorAll('.htmlContent p')].pop();
    return Math.round(button.getBoundingClientRect().top - text.getBoundingClientRect().bottom);
  });
  check('distance between text and button', gap >= 15 && gap <= 24, `${gap} px`);
  // ab 0.7.1: Battle.net-Logo auf dem Anmeldeknopf
  const logo = await battleNetLogo(p3.locator('.formSubmit a.buttonPrimary'));
  check('login button with Battle.net logo', logoOk(logo, 'Mit Battle.net anmelden'), JSON.stringify(logo));

  // ---- geheimer Link in einem anderen Browser ----
  const other = await context('other');
  const p2 = await other.newPage();
  const denied = await p2.goto(`${STATUS}&id=${id}`, { waitUntil: 'load' }).then(() => body(p2));
  const unknown = await p2.goto(`${STATUS}&id=999999`, { waitUntil: 'load' }).then(() => body(p2));
  check('A1: no access without the link', denied.includes('keine Bewerbung für dich geöffnet') && !denied.includes('Testtext'));
  check('A1: unknown number looks the same', denied === unknown);
  await shot(p2, 'no-access-d');
  const wrong = await p2.goto(`${STATUS}&key=${'0'.repeat(40)}`);
  check('A1: invalid link', wrong.status() === 404, wrong.status());
  const redirect = await other.request.get(link, { maxRedirects: 0 });
  check('A1: link redirects', redirect.status() === 302 && !redirect.headers().location.includes(token) && redirect.headers()['referrer-policy'] === 'no-referrer', redirect.status());
  check('A1: key not stored by the request with the link', helper('token', token) === 0);
  await p2.goto(link, { waitUntil: 'load' });
  check('A1: existing link still opens the application', !p2.url().includes(token) && (await body(p2)).includes('Testtext'));
  check('A1: page does not contain the key', !(await p2.content()).includes(token));
  await p2.fill('textarea[name=message]', 'Antwort vom Bewerber');
  await submit(p2, p2.locator('form:has(textarea[name=message]) [type=submit]').first());
  check('reply without the key', (await body(p2)).includes('Antwort vom Bewerber') && !p2.url().includes('key='));

  // ---- Grenze von 5 Antworten je Stunde: Hinweis mit Zeitpunkt, Text bleibt stehen (0.8.3) ----
  const replyText = 'Von deinem Internetanschluss wurden in den letzten 60 Minuten bereits 5 Antworten gesendet';
  const replyField = 'textarea[name=message]';
  const replies = () => Number(helper('scalar', `SELECT COUNT(*) FROM wcf1_lootandorder_application_message WHERE applicationID = ${id} AND fromApplicant = 1`));
  // Überschrift unter der festen Kopfleiste sichtbar, Abstand zwischen Meldung und Feld
  const position = (tab) => tab.locator('#reply').evaluate((e) => {
    const box = (x) => x.getBoundingClientRect();
    return { title: Math.round(box(e.querySelector('h2')).top - box(document.querySelector('.pageHeaderPanel, #pageHeaderPanel')).bottom),
      gap: Math.round(box(e.querySelector('form dt')).top - box(e.querySelector('woltlab-core-notice')).bottom) };
  });
  await page.goto(`${STATUS}&id=${id}`, { waitUntil: 'load' });
  helper('floodReply', 60, 120, 180, 240);
  await page.fill(replyField, 'Fünfte Antwort');
  await submit(page, page.locator(`form:has(${replyField}) [type=submit]`).first());
  check('reply limit: after the fifth reply a notice with the time replaces the field', (await body(page)).includes('Fünfte Antwort') && (await body(page)).includes(replyText)
    && await showsTime(page, Date.now() + 3360000) && (await page.locator(replyField).count()) === 0 && replies() === 2, `${replies()} replies`);
  check('reply limit: notice fits the phone', await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth));
  await page.locator('#reply').scrollIntoViewIfNeeded();
  await shot(page, 'reply-limit-m');
  helper('floodReply', 60, 120, 180, 240);
  await page.goto(`${STATUS}&id=${id}`, { waitUntil: 'load' });
  check('reply limit: no notice after four replies', !(await body(page)).includes('Internetanschluss') && await page.locator(replyField).isVisible());
  await page.fill(replyField, 'Text <b>bleibt</b> stehen');
  helper('floodReply', 60, 120, 180, 240, 3000);
  await submit(page, page.locator(`form:has(${replyField}) [type=submit]`).first());
  const refused = await body(page);
  check('reply limit: reached while writing: message with time in the form', refused.includes('Deine Antwort wurde nicht gesendet') && refused.includes(replyText)
    && await showsTime(page, Date.now() + 600000) && !refused.includes('zu viele Aktionen'), refused.slice(0, 200));
  check('reply limit: text stays, nothing stored, page at the field', (await page.inputValue(replyField)) === 'Text <b>bleibt</b> stehen' && replies() === 2);
  const at = await position(page);
  check('reply limit: page at the field, title below the header, distance to the field', at.title >= 0 && at.title < 120 && at.gap >= 12, JSON.stringify(at));
  if (process.env.E2E_SHOTS) await page.screenshot({ path: `${process.env.E2E_SHOTS}/reply-form-m.png` });
  helper('floodReply', 60, 120, 180, 240, 3601);
  await submit(page, page.locator(`form:has(${replyField}) [type=submit]`).first());
  check('reply limit: same text accepted after an hour', replies() === 3 && (await body(page)).includes('Text <b>bleibt</b> stehen'));
  helper('floodReply');

  // ---- Gilde: gleichzeitige Entscheidungen (K9), Kommentar (K11) ----
  const admin = await context('');
  const tabA = await admin.newPage();
  await acpLogin(tabA, BASE);
  const detail = `${BASE}/index.php?loot-and-order-application-detail/&id=${id}`;
  const tabB = await admin.newPage();
  await tabA.goto(detail, { waitUntil: 'load' });
  await tabB.goto(detail, { waitUntil: 'load' });
  // ab 0.8.0: eine Spalte, Aktionen als Knopfzeile, Formulare erst auf Klick
  const titles = await tabA.locator('#content > section h2').evaluateAll((l) => l.map((e) => e.innerText.replace(/\s*\d+$/, '').trim().toLowerCase()));
  check('order of the sections', titles.join(',') === 'aktionen,angaben,armory,nachrichten,verlauf,interne kommentare', titles.join(', '));
  const actions = () => tabA.evaluate(() => {
    const buttons = [...document.querySelectorAll('.lootAndOrderApplicationActions__buttons button')];
    return {
      labels: buttons.map((b) => b.innerText.trim()).join(' | '),
      places: JSON.stringify(buttons.map((b) => { const r = b.getBoundingClientRect(); return [Math.round(r.left), Math.round(r.top + scrollY)]; })),
      rows: new Set(buttons.map((b) => Math.round(b.getBoundingClientRect().top))).size,
      expanded: buttons.filter((b) => b.getAttribute('aria-expanded') === 'true').map((b) => b.innerText.trim()).join(),
      open: [...document.querySelectorAll('.lootAndOrderApplicationActions__panel')].filter((f) => f.offsetHeight > 0).map((f) => f.getAttribute('id').replace(/.*_/, '')).join(),
    };
  });
  const facts = await tabA.locator('.lootAndOrderApplicationFacts > dl').evaluateAll((l) => l.map((e) => Math.round(e.getBoundingClientRect().top)));
  check('facts next to each other at the same height', facts.length === 6 && new Set(facts).size === 1, facts.join(' '));
  const openAction = (tab, name) => tab.locator(`[aria-controls=lootAndOrderApplicationAction_${name}]`).click();
  const closed = await actions();
  check('actions: one row, forms closed', closed.labels === 'In Prüfung nehmen | Annehmen … | Ablehnen … | Löschen …' && closed.rows === 1 && closed.open === '' && closed.expanded === '', JSON.stringify(closed));
  const opened = [];
  for (const name of ['accepted', 'rejected', 'delete']) {
    await openAction(tabA, name);
    const now = await actions();
    opened.push(`${now.open}/${now.expanded}/${now.places === closed.places}`);
  }
  check('actions: one form at a time, buttons stay in place', opened.join(' ') === 'accepted/Annehmen …/true rejected/Ablehnen …/true delete/Löschen …/true', opened.join(' '));
  await openAction(tabA, 'delete');
  check('actions: second click closes the form', (await actions()).open === '');
  const phone = await context('phone', { ...devices['iPhone 13'], storageState: await admin.storageState() });
  const tabP = await phone.newPage();
  const phoneStatus = (await tabP.goto(detail, { waitUntil: 'load' })).status();
  const phoneWidth = await tabP.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
  check('detail page on a phone', phoneStatus === 200 && await tabP.locator('.lootAndOrderApplicationActions').count() === 1 && phoneWidth === 0, `${phoneStatus}, ${phoneWidth} px too wide`);
  await shot(tabP, 'detail-m');
  await phone.close();
  await tabA.fill('#applicationMessage', 'Nachricht der Gilde');
  await submit(tabA, tabA.locator('.lootAndOrderApplication__messageForm [type=submit]'));
  await tabA.goto(detail, { waitUntil: 'load' });
  check('message of the guild', (await tabA.locator('#messages').innerText()).includes('Nachricht der Gilde'));
  await p2.goto(`${STATUS}&id=${id}`, { waitUntil: 'load' });
  const applicantPage = await body(p2);
  check('status page: no actions, message visible, own form', applicantPage.includes('Nachricht der Gilde') && !/Aktionen|Annehmen|Löschen …/i.test(applicantPage)
    && await p2.locator('.lootAndOrderApplication__messageForm, .lootAndOrderApplicationActions, .lootAndOrderApplicationFacts').count() === 0 && await p2.locator('textarea[name=message]').count() === 1);
  // Kein Armory-Profil: unter Stufe 10 mit dem richtigen Grund
  const reasons = [];
  for (const level of [3, 10]) {
    helper('armoryNotFound', id, level);
    await tabB.goto(detail, { waitUntil: 'load' });
    reasons.push(/Er war bei der Bewerbung Stufe 3, ein Profil gibt es erst ab Stufe 10\./.test(await body(tabB)) ? 'level'
      : (await body(tabB)).includes('derzeit kein Armory-Profil') ? 'not found' : 'none');
  }
  check('no armory profile: reason by level', reasons.join(' ') === 'level not found', reasons.join(', '));
  // Porträt neben dem Armory-Titel: Der Text daneben darf seinen Rahmen nicht zusammendrücken (0.8.2)
  helper('avatar', id);
  for (const [label, tab, url] of [['guild', tabB, detail], ['applicant', page, `${STATUS}&id=${id}`]]) {
    const size = tab.viewportSize();
    await tab.goto(url, { waitUntil: 'load' });
    const frames = [];
    for (const width of [320, 390, 768, 1024, 1440]) {
      await tab.setViewportSize({ width, height: 844 });
      frames.push(await tab.locator('.lootAndOrderArmory__avatar').evaluate((e) => {
        const { width: w, height: h } = e.getBoundingClientRect();
        return `${Math.round(w)}x${Math.round(h)}`;
      }));
    }
    check(`portrait keeps its size (${label})`, frames.every((f) => f === '64x64'), frames.join(' '));
    await tab.setViewportSize(size);
  }
  const decide = async (tab, status) => {
    await openAction(tab, status);
    await tab.fill(`#statusMessage_${status}`, `Nachricht ${status}`);
    await submit(tab, tab.locator(`form:has(input[name=status][value=${status}]) [type=submit]`).first());
  };
  await decide(tabA, 'accepted');
  await decide(tabB, 'rejected');
  const conflict = await body(tabB);
  check('K9: second decision gets a notice', conflict.includes('Der Status wurde nicht geändert') && conflict.includes('Angenommen') && conflict.includes('TestAdmin'), conflict.slice(0, 260));
  await shot(tabB, 'conflict-d');
  check('K9: nothing overwritten, no message sent', helper('row', id).status === 'accepted'
    && Number(helper('scalar', `SELECT COUNT(*) FROM wcf1_lootandorder_application_message WHERE applicationID = ${id} AND fromApplicant = 0`)) === 2);
  await tabB.goto(detail, { waitUntil: 'networkidle' });
  helper('scalar', 'SELECT 1');
  const before = helper('row', id);
  const commented = await tabB.evaluate(async (objectID) => {
    const list = document.querySelector('#lootAndOrderApplicationCommentList');
    const token = decodeURIComponent((/XSRF-TOKEN=([^;]+)/.exec(document.cookie) || [])[1] || '');
    const r = await fetch(`${window.WSC_RPC_API_URL}core/comments`, {
      method: 'POST', headers: { 'content-type': 'application/json', 'x-xsrf-token': token },
      body: JSON.stringify({ objectTypeID: Number(list.dataset.objectTypeId), objectID, message: '<p>Interner Test</p>', guestToken: '' }),
    });
    return `${r.status} ${(await r.text()).slice(0, 200)}`;
  }, id);
  const after = helper('row', id);
  check('K11: comment through the core', /^20\d/.test(commented) && Number(after.comments) === 1, commented);
  check('K11: comment counts as activity', Number(after.lastActivity) > Number(before.lastActivity) || Number(after.lastActivity) >= Math.floor(Date.now() / 1000) - 30);

  // ---- Übernahme mit Registrierung (E13) ohne Schlüssel im Formular ----
  await p2.goto(`${STATUS}&id=${id}`, { waitUntil: 'load' });
  check('comments stay internal', !(await body(p2)).includes('Interner Test'));
  await submit(p2, p2.locator('.lootAndOrderApplicationClaim [type=submit]').first());
  check('claim leads to the registration', /register|disclaimer/i.test(p2.url()), p2.url());

  // ---- Zurückziehen nach Ablehnung (A2) ----
  helper('status', id, 'rejected', 10 * 86400);
  await page.goto(`${STATUS}&id=${id}`, { waitUntil: 'load' });
  const date = Date.now() + 20 * 86400000;
  check('A2: date before withdrawing', (await body(page)).includes('Neu bewerben kannst du dich ab dem') && await showsTime(page, date));
  await shot(page, 'rejected-m');
  await page.locator('form:has(input[name=confirm]) input[name=confirm]').last().check();
  await submit(page, page.locator('form:has(input[name=confirm]) [type=submit]').last());
  check('A2: withdrawn', helper('row', id) === null && Number(helper('scalar', 'SELECT COUNT(*) FROM wcf1_lootandorder_application_block')) === 1);
  await select(page, 'guest', 1);
  await fill(page);
  await submit(page, page.locator('#content .formSubmit [type=submit]').first());
  const reapply = await body(page);
  check('A2: new application refused with the date', reapply.includes('wurde abgelehnt') && await showsTime(page, date) && Number(helper('scalar', 'SELECT COUNT(*) FROM wcf1_lootandorder_application')) === 0, reapply.slice(0, 200));
  await shot(page, 'reapply-m');

  // ---- offene Bewerbung zurückziehen: sofort wieder möglich ----
  const second = await apply(page, 'guest', 2);
  await page.locator('form:has(input[name=confirm]) input[name=confirm]').last().check();
  await submit(page, page.locator('form:has(input[name=confirm]) [type=submit]').last());
  const third = await apply(page, 'guest', 2);
  check('A2: open application: apply again at once', second > id && third > second);

  // ---- Löschung durch die Gilde (K11) ----
  helper('status', third, 'rejected', 0);
  await tabA.goto(`${BASE}/index.php?loot-and-order-application-detail/&id=${third}`, { waitUntil: 'load' });
  await openAction(tabA, 'delete');
  check('A2: officer sees the waiting period', (await body(tabA)).includes('nimm die Bewerbung vor dem Löschen in Prüfung'));
  await tabA.locator('form:has(input[name=do][value=delete]) input[name=confirm]').check();
  await shot(tabA, 'detail-d');
  await submit(tabA, tabA.locator('form:has(input[name=do][value=delete]) [type=submit]'));
  await tabA.goto(`${BASE}/index.php?loot-and-order-application-list/`, { waitUntil: 'load' });
  const list = await body(tabA);
  check('K11: deletion with number, status and person', list.includes(`Bewerbung Nr. ${third}, Status „Abgelehnt“ (TestAdmin)`) && !list.includes('Testtroll'));
  await shot(tabA, 'list-d');

  // ---- Grenze von 3 Bewerbungen in 24 Stunden: Hinweis vor dem Ausfüllen, Texte bleiben erhalten (0.8.1) ----
  const day = 86400;
  const applyLink = `${BASE}/index.php?loot-and-order-apply/`;
  const limitText = 'Von deinem Internetanschluss wurden in den letzten 24 Stunden bereits 3 Bewerbungen abgeschickt';
  await page.goto(applyLink, { waitUntil: 'load' });
  check('limit: notice on the start page after three real applications', (await body(page)).includes(limitText) && await showsTime(page, start + day * 1000));
  await select(page, 'guest', 3);
  check('limit: form not reachable, notice instead', /loot-and-order-apply\//.test(page.url()) && (await body(page)).includes(limitText)
    && (await page.locator('textarea[name=motivation]').count()) === 0, page.url());
  check('limit: sign-in stays possible for existing applications', (await body(page)).includes('Hast du dich schon beworben?')
    && await page.locator('a.buttonPrimary[href*="application-auth"]').isVisible());
  check('limit: notice fits the phone', await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth));
  await shot(page, 'limit-m');
  helper('flood', 100, 200);
  await page.goto(applyLink, { waitUntil: 'load' });
  check('limit: no notice after two applications', !(await body(page)).includes('Internetanschluss'));
  await select(page, 'guest', 3);
  await fill(page);
  await page.fill('textarea[name=motivation]', 'Langer Text <b>bleibt</b> stehen');
  helper('flood', 100, 200, day - 3600);
  const stored = Number(helper('scalar', 'SELECT COUNT(*) FROM wcf1_lootandorder_application'));
  const expected = Date.now() + 3600000;
  await submit(page, page.locator('#content .formSubmit [type=submit]').first());
  const limited = await body(page);
  check('limit: reached while filling in: message with time, no sign-in box', limited.includes('Deine Bewerbung wurde nicht abgeschickt') && limited.includes(limitText)
    && await showsTime(page, expected) && !limited.includes('nur angemeldeten Benutzern'), limited.slice(0, 200));
  check('limit: texts stay in the form, nothing stored', (await page.inputValue('textarea[name=motivation]')) === 'Langer Text <b>bleibt</b> stehen'
    && await page.locator('input[name=rules]').isChecked() && Number(helper('scalar', 'SELECT COUNT(*) FROM wcf1_lootandorder_application')) === stored);
  await shot(page, 'limit-form-m');
  helper('flood', 100, 200, day + 1);
  await submit(page, page.locator('#content .formSubmit [type=submit]').first());
  check('limit: same form accepted after 24 hours', Number(helper('scalar', 'SELECT COUNT(*) FROM wcf1_lootandorder_application')) === stored + 1
    && helper('scalar', 'SELECT motivation FROM wcf1_lootandorder_application ORDER BY applicationID DESC LIMIT 1') === 'Langer Text <b>bleibt</b> stehen');

  check('no script errors', errors.length === 0, errors.slice(0, 3).join(' | '));
  await browser.close();
  console.log(`application e2e: ${checks} checks, ${failed} failed`);
  process.exit(failed ? 1 : 0);
})().catch((e) => { console.error(`aborted: ${e.stack.slice(0, 900)}`); process.exit(1); });
