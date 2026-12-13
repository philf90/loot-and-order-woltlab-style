'use strict';
// Setzt einzelne Gruppenrechte (Ja/Nein-Optionen) einer Benutzergruppe („Benutzergruppe bearbeiten“).
//   node scripts/testenv/set-group-options.cjs <baseUrl> <Gruppenname> <option>=<wert> [<option>=<wert> …]
// Gruppe über den Namen in der Gruppenliste; je Option wird das Radiofeld mit dem Wert gewählt. Ohne Abweichung wird
// nicht gespeichert. Danach neu geladen und nachgelesen: die genannten Optionen müssen den Wert haben, alle übrigen
// Felder der Seite müssen unverändert sein. Anmeldung wie acp-login.cjs, LO_POST_GAP_MS wie install-package.cjs.
// Nur mit Freigabe gegen eine fremde Instanz einsetzen.
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');
const { throttlePosts, log } = require('./acp-helpers.cjs');

const [baseArg, groupName, ...pairs] = process.argv.slice(2);
if (!baseArg || !groupName || !pairs.length || pairs.some((p) => !/^[\w.]+=-?\d+$/.test(p))) {
  console.error('usage: set-group-options.cjs <baseUrl> <group name> <option>=<value> [...]');
  process.exit(2);
}
const BASE = baseArg.replace(/\/$/, '');
const GAP = Number(process.env.LO_POST_GAP_MS || 0);
const WANT = Object.fromEntries(pairs.map((p) => p.split('=')));

(async () => {
  const browser = await chromium.launch();
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  if (GAP) await throttlePosts(context, BASE, GAP);
  const page = await context.newPage();
  page.setDefaultTimeout(GAP ? 300000 : 60000);
  await acpLogin(page, BASE);

  await page.goto(`${BASE}/acp/index.php?user-group-list/`, { waitUntil: 'networkidle' });
  const groups = await page.$$eval('table tbody tr', (rows) => rows.map((r) => ({
    id: (r.querySelector('a[href*="user-group-edit/"]')?.href.match(/user-group-edit\/(\d+)/) || [])[1],
    name: r.querySelector('td.gridView__column--title')?.textContent.trim().replace(/\s+/g, ' ') || '',
  })));
  const group = groups.find((g) => g.name === groupName);
  if (!group?.id) throw new Error(`group "${groupName}" not found`);
  const url = `${BASE}/acp/index.php?user-group-edit/${group.id}/`;
  const state = () => page.$$eval('#content form [name]', (els) => {
    const v = {};
    for (const e of els) {
      if (!e.name || e.type === 'submit' || e.name === 't') continue;
      if ((e.type === 'radio' || e.type === 'checkbox') && !e.checked) continue;
      (v[e.name] = v[e.name] || []).push(e.value);
    }
    return Object.fromEntries(Object.entries(v).map(([k, x]) => [k, x.join(',')]));
  });

  await page.goto(url, { waitUntil: 'networkidle' });
  const before = await state();
  const todo = Object.entries(WANT).filter(([n, v]) => before[`values[${n}]`] !== v);
  log(`group ${group.id} ${groupName}: ${JSON.stringify(Object.fromEntries(Object.keys(WANT).map((n) => [n, before[`values[${n}]`] ?? null])))}`);
  if (todo.length) {
    const missing = await page.evaluate((list) => {
      const miss = [];
      for (const [n, v] of list) {
        const input = [...document.querySelectorAll(`input[name="values[${n}]"]`)].find((i) => i.value === v);
        if (!input) { miss.push(n); continue; }
        input.checked = true;
        input.dispatchEvent(new Event('change', { bubbles: true }));
      }
      return miss;
    }, todo);
    if (missing.length) throw new Error(`options not found, nothing saved: ${missing.join(', ')}`);
    const saved = page.waitForNavigation({ waitUntil: 'networkidle' });
    await page.click('#content .formSubmit input[type=submit], #content .formSubmit button[type=submit]');
    await saved;
    const errors = await page.$$eval('.innerError, p.error, woltlab-core-notice[type=error]', (e) => e.map((x) => x.textContent.trim()));
    if (errors.length) throw new Error(`form errors: ${JSON.stringify(errors)}`);
    await page.goto(url, { waitUntil: 'networkidle' });
  }
  const after = await state();
  const expected = { ...before, ...Object.fromEntries(Object.entries(WANT).map(([n, v]) => [`values[${n}]`, v])) };
  const wrong = Object.keys({ ...expected, ...after }).filter((k) => expected[k] !== after[k]);
  log(`after (reloaded): ${JSON.stringify(Object.fromEntries(Object.keys(WANT).map((n) => [n, after[`values[${n}]`] ?? null])))}; `
    + `fields ${Object.keys(after).length}, unexpected changes: ${wrong.length ? wrong.join(', ') : 'none'}`);
  await browser.close();
  if (wrong.length) process.exit(1);
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
