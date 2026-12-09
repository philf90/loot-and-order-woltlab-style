'use strict';
// Legt ein Testthema über das Frontend-Formular „Thema erstellen“ an (Forum 6.2.9), z. B. eine Testbewerbung im
// Forum mit Themenformular oder ein Thema zur Prüfung der Antwortrechte.
//   LO_THREAD_USER=… LO_THREAD_PASSWORD=… node scripts/testenv/create-test-thread.cjs <baseUrl> <boardID> <titel> [werte.json]
// werte.json (optional): Felder des Themenformulars nach Bezeichnung, z. B.
//   {"Charaktername": "Testbewerber", "Volk": "Orc", "Gewünschte Rolle": ["Tank"]}
// Textfelder/Zahlen als Text, Auswahllisten mit der angezeigten Bezeichnung, Kontrollkästchen als Liste der
// Bezeichnungen. Der Titel muss „(Test)“ enthalten. Ein Thema gleichen Titels im Forum wird nicht doppelt angelegt.
// Drosselung mit LO_POST_GAP_MS wie install-package.cjs. Nur mit Freigabe auf einer fremden Instanz einsetzen.
const fs = require('fs');
const { chromium } = require('playwright');
const { throttlePosts, log } = require('./acp-helpers.cjs');

const [baseArg, boardId, subject, valuesFile] = process.argv.slice(2);
if (!baseArg || !/^\d+$/.test(boardId || '') || !subject) {
  console.error('usage: create-test-thread.cjs <baseUrl> <boardID> <titel> [werte.json]');
  process.exit(2);
}
if (!subject.includes('(Test)')) {
  console.error('Titel muss „(Test)“ enthalten');
  process.exit(2);
}
const BASE = baseArg.replace(/\/$/, '');
const GAP = Number(process.env.LO_POST_GAP_MS || 0);
const MESSAGE = process.env.LO_THREAD_MESSAGE || 'Testthema für die Rechteprüfung der Gildenforen. Kann gelöscht werden.';
const values = valuesFile ? JSON.parse(fs.readFileSync(valuesFile, 'utf8')) : {};

async function frontendLogin(page) {
  const { LO_THREAD_USER: user, LO_THREAD_PASSWORD: password } = process.env;
  if (!user || !password) throw new Error('LO_THREAD_USER/LO_THREAD_PASSWORD missing');
  await page.goto(`${BASE}/index.php?login/`, { waitUntil: 'networkidle' });
  await page.fill('#content input[name=username]', user);
  await page.fill('#content input[name=password]', password);
  const nav = page.waitForNavigation({ waitUntil: 'networkidle' });
  await page.click('#content .formSubmit input[type=submit], #content .formSubmit button[type=submit]');
  await nav;
  if (await page.locator('#content input[name=password]').count()) throw new Error('frontend login failed');
}

(async () => {
  const browser = await chromium.launch();
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  if (GAP) await throttlePosts(context, BASE, GAP);
  const page = await context.newPage();
  page.setDefaultTimeout(GAP ? 300000 : 60000);
  await frontendLogin(page);

  await page.goto(`${BASE}/forum/index.php?board/${boardId}/`, { waitUntil: 'networkidle' });
  const existing = await page.$$eval('a[href*="thread/"]', (as, s) => {
    const a = as.find((x) => x.textContent.trim() === s);
    return a ? (a.href.match(/thread\/(\d+)/) || [])[1] : null;
  }, subject);
  if (existing) {
    log(`exists: thread ${existing}`);
    await browser.close();
    return;
  }

  await page.goto(`${BASE}/forum/index.php?thread-add/&id=${boardId}`, { waitUntil: 'networkidle' });
  if (!(await page.locator('input[name=subject]').count())) throw new Error('thread-add form not available');
  await page.fill('input[name=subject]', subject);

  for (const [label, value] of Object.entries(values)) {
    const dl = page.locator('#content form dl').filter({ has: page.locator('dt', { hasText: label }) }).first();
    if (!(await dl.count())) throw new Error(`field "${label}" not found`);
    if (Array.isArray(value)) {
      for (const item of value) await dl.locator('label', { hasText: item }).locator('input[type=checkbox]').check();
    } else if (await dl.locator('select').count()) {
      await dl.locator('select').selectOption({ label: value });
    } else {
      await dl.locator('input, textarea').first().fill(String(value));
    }
  }

  await page.locator('.ck-editor__editable').first().click();
  await page.keyboard.type(MESSAGE);
  const nav = page.waitForNavigation({ waitUntil: 'networkidle' });
  await page.click('#content .formSubmit input[type=submit]');
  await nav;
  const errors = await page.$$eval('.innerError, woltlab-core-notice[type=error]', (e) => e.map((x) => x.textContent.trim()));
  if (errors.length) throw new Error(`form errors ${JSON.stringify(errors)}`);
  // nach dem Absenden folgt eine Zwischenseite (Adresse noch thread-add/…), danach die Weiterleitung zum Thema
  await page.waitForURL(/thread\/\d+/, { timeout: GAP ? 120000 : 30000 }).catch(() => {});
  const id = (page.url().match(/thread\/(\d+)/) || [])[1];
  if (!id) {
    const hints = await page.$$eval('[class*="rror"], .warning, woltlab-core-notice, .info', (e) => [...new Set(e.map((x) => x.textContent.replace(/\s+/g, ' ').trim()).filter(Boolean))].slice(0, 8));
    throw new Error(`no thread URL after submit: ${page.url().replace(/[?&]t=[^&]+/, '')} ${JSON.stringify(hints)}`);
  }
  log(`created: thread ${id} in board ${boardId}`);
  await browser.close();
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
