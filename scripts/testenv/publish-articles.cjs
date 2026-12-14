'use strict';
// Veröffentlicht nicht veröffentlichte Artikel über die Core-Aktion ArticleAction::publish (wie der Knopf
// „Veröffentlichen“): Status 1, Zeit = jetzt, Benachrichtigung an Beobachter der Kategorie. Inhalt bleibt unverändert.
//   node scripts/testenv/publish-articles.cjs <baseUrl> <id,id,…>
// Zugangsdaten wie acp-login.cjs. LO_POST_GAP_MS=20000 für die Testinstanz des Projektverantwortlichen.
// Bricht ohne Schreibanfrage ab, wenn eine ID fehlt oder schon veröffentlicht ist. Vor Einsatz Freigabe einholen.
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');
const { throttlePosts, log } = require('./acp-helpers.cjs');

const [baseArg, idArg] = process.argv.slice(2);
if (!baseArg || !idArg) {
  console.error('usage: publish-articles.cjs <baseUrl> <id,id,…>');
  process.exit(2);
}
const BASE = baseArg.replace(/\/$/, '');
const IDS = idArg.split(',').map(Number);
const GAP = Number(process.env.LO_POST_GAP_MS || 0);

async function status(page) {
  await page.goto(`${BASE}/acp/index.php?article-list/`, { waitUntil: 'networkidle' });
  const rows = await page.$$eval('tr.gridView__row[data-object-id]', (trs) => trs.map((tr) => {
    const cell = tr.querySelector('.gridView__column--title');
    return {
      id: Number(tr.dataset.objectId),
      // die Titelzelle enthält bei nicht veröffentlichten Artikeln das Abzeichen „Unveröffentlicht“
      unpublished: !!cell && /Unveröffentlicht|Unpublished/.test(cell.textContent),
      delayed: !!cell && /Zeitgesteuert|Delayed/.test(cell.textContent),
    };
  }));
  return Object.fromEntries(rows.map((r) => [r.id, r]));
}

(async () => {
  const browser = await chromium.launch();
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  if (GAP) await throttlePosts(context, BASE, GAP);
  const page = await context.newPage();
  page.setDefaultTimeout(GAP ? 300000 : 60000);
  const pageErrors = [];
  page.on('pageerror', (e) => pageErrors.push(e.message));
  let exit = 0;
  try {
    await acpLogin(page, BASE);
    const before = await status(page);
    for (const id of IDS) {
      const r = before[id];
      if (!r) throw new Error(`article ${id} not in the ACP list`);
      if (!r.unpublished || r.delayed) throw new Error(`article ${id} is not plain unpublished (${JSON.stringify(r)})`);
    }
    log(`before: ${IDS.map((id) => `${id}=unpublished`).join(' ')}`);
    const result = await page.evaluate(async (ids) => {
      try {
        await require('WoltLabSuite/Core/Ajax').dboAction('publish', 'wcf\\data\\article\\ArticleAction').objectIds(ids).dispatch();
        return 'ok';
      } catch (e) {
        return `error: ${e && e.message ? e.message : String(e)}`;
      }
    }, IDS);
    log(`publish ${IDS.join(',')}: ${result}`);
    const after = await status(page);
    for (const id of IDS) {
      const ok = after[id] && !after[id].unpublished;
      log(`after: article ${id} ${ok ? 'published' : 'NOT published'}`);
      if (!ok) exit = 1;
    }
    if (result !== 'ok') exit = 1;
  } catch (e) {
    console.error(e.message);
    exit = 1;
  }
  log(`page errors: ${pageErrors.length ? pageErrors.join(' | ') : 'none'}`);
  if (pageErrors.length) exit = 1;
  await browser.close();
  process.exit(exit);
})();
