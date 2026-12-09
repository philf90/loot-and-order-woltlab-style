'use strict';
// Prüft die Rechte der Forenstruktur aus scripts/testenv/guild-forum-structure.json aus Sicht eines Benutzers.
//   node scripts/testenv/check-guild-permissions.cjs <baseUrl> [--guest] [--acp | --acp-only]
// Anmeldung im Frontend mit LO_CHECK_USER / LO_CHECK_PASSWORD (ohne --guest). Danach nur GET-Abrufe; der Core sendet
// je Seitenaufruf eigene Hintergrund-POSTs (LO_POST_GAP_MS wie install-package.cjs drosselt sie).
// Je Eintrag: in der Forenliste verlinkt?, Forenseite aufrufbar? (HTTP 404 mit „Es ist kein Thema …“ = leeres Forum,
// gilt als aufrufbar), Knopf „Thema erstellen“ vorhanden? Mit --acp zusätzlich ACP-Anmeldung desselben Benutzers und
// die Einträge des ACP-Menüs (für Offiziere erwartet: nur „Charaktere zuordnen“).
// LO_THREAD_IDS (Bezeichnung=Themen-ID,…): je Thema sichtbar? und Antworten möglich? (Schnellantwort/„Antworten“).
const path = require('path');
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');
const { throttlePosts } = require('./acp-helpers.cjs');

const args = process.argv.slice(2);
const baseArg = args.find((a) => !a.startsWith('--'));
if (!baseArg) {
  console.error('usage: check-guild-permissions.cjs <baseUrl> [--guest] [--acp | --acp-only]');
  process.exit(2);
}
const BASE = baseArg.replace(/\/$/, '');
const GUEST = args.includes('--guest');
const ACP = args.includes('--acp') || args.includes('--acp-only');
const ACP_ONLY = args.includes('--acp-only');
const GAP = Number(process.env.LO_POST_GAP_MS || 0);
const spec = require(path.join(__dirname, 'guild-forum-structure.json'));

(async () => {
  const browser = await chromium.launch();
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  if (GAP) await throttlePosts(context, BASE, GAP);
  const page = await context.newPage();
  page.setDefaultTimeout(GAP ? 300000 : 60000);
  const user = GUEST ? 'Gast' : process.env.LO_CHECK_USER;
  if (!GUEST) {
    if (!process.env.LO_CHECK_USER || !process.env.LO_CHECK_PASSWORD) throw new Error('LO_CHECK_USER/LO_CHECK_PASSWORD missing');
    await page.goto(`${BASE}/index.php?login/`, { waitUntil: 'networkidle' });
    await page.fill('#content input[name=username]', process.env.LO_CHECK_USER);
    await page.fill('#content input[name=password]', process.env.LO_CHECK_PASSWORD);
    const nav = page.waitForNavigation({ waitUntil: 'networkidle' });
    await page.click('#content .formSubmit input[type=submit], #content .formSubmit button[type=submit]');
    await nav;
    const name = await page.$eval('#userMenu, .userPanelAvatar, [data-user-id]', () => true).catch(() => false);
    if (!name || (await page.locator('#content input[name=password]').count())) throw new Error('frontend login failed');
  }

  if (!ACP_ONLY) {
    await page.goto(`${BASE}/forum/`, { waitUntil: 'networkidle' });
    const index = await page.$$eval('a[href*="board/"]', (as) => as.map((a) => ({
      title: a.textContent.replace(/\s+/g, ' ').trim(), id: (a.href.match(/board\/(\d+)-/) || [])[1],
    })).filter((x) => x.id));
    // IDs aus der Liste; nicht verlinkte Einträge aus LO_BOARD_IDS (Titel=ID,…), sonst „?“
    const known = Object.fromEntries((process.env.LO_BOARD_IDS || '').split(',').filter(Boolean).map((p) => p.split('=')));
    const rows = [];
    for (const entry of spec.boards) {
      const linked = index.find((x) => x.title === entry.title);
      const id = linked?.id || known[entry.title];
      const row = { title: entry.title, linked: Boolean(linked), id: id || '?', status: '-', open: '-', start: '-' };
      if (id) {
        const response = await page.goto(`${BASE}/forum/index.php?board/${id}/`, { waitUntil: 'networkidle' });
        row.status = response.status();
        const heading = (await page.locator('.contentTitle, h1').first().innerText().catch(() => '')).trim();
        row.open = heading === entry.title;
        row.start = row.open ? (await page.locator(`a[href*="thread-add/"][href*="id=${id}"], a[href*="thread-add/${id}"]`).count()) > 0 : false;
      }
      rows.push(row);
    }
    console.log(`== ${user}`);
    for (const r of rows) console.log(`${r.title.padEnd(28)} ID ${String(r.id).padEnd(3)} Liste:${r.linked ? 'ja ' : 'nein'} HTTP ${String(r.status).padEnd(3)} betretbar:${r.open === true ? 'ja ' : r.open === false ? 'nein' : '-  '} Thema-erstellen:${r.start === true ? 'ja' : r.start === false ? 'nein' : '-'}`);

    // Themen aus LO_THREAD_IDS (Bezeichnung=ID,…): sichtbar? antworten möglich (Schnellantwort oder Knopf „Antworten“)?
    const threads = (process.env.LO_THREAD_IDS || '').split(',').filter(Boolean).map((p) => p.split('='));
    for (const [label, threadId] of threads) {
      const response = await page.goto(`${BASE}/forum/index.php?thread/${threadId}/`, { waitUntil: 'networkidle' });
      const visible = response.status() === 200 && (await page.locator('article.message').count()) > 0;
      const reply = visible && (await page.locator('#messageQuickReply, a.jsQuickReply').count()) > 0;
      console.log(`Thema ${label.padEnd(22)} ID ${String(threadId).padEnd(3)} HTTP ${response.status()} sichtbar:${visible ? 'ja ' : 'nein'} antworten:${reply ? 'ja' : 'nein'}`);
    }
  }

  if (ACP && !GUEST) {
    process.env.WSC_ADMIN_USER = process.env.LO_CHECK_USER;
    process.env.WSC_ADMIN_PASSWORD = process.env.LO_CHECK_PASSWORD;
    await acpLogin(page, BASE);
    await page.goto(`${BASE}/acp/index.php`, { waitUntil: 'networkidle' });
    const menu = await page.$$eval('#acpPageMenu a, .acpPageMenuLink, nav#acpPageSubMenu a, .acpPageSubMenuLink', (as) => [...new Set(as.map((a) => a.textContent.replace(/\s+/g, ' ').trim()).filter(Boolean))]);
    console.log(`ACP-Menü: ${JSON.stringify(menu)}`);
  }
  await browser.close();
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
