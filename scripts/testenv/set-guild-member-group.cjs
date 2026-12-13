'use strict';
// Setzt die Option „Gruppe für Gildenmitglieder“ (Roster ab 0.15.0, `lootandorder_guild_member_group`) über das ACP.
//   node scripts/testenv/set-guild-member-group.cjs <baseUrl> <Gruppenname|none>
// Sucht die Optionsseite mit dem Feld, wählt die Gruppe nach ihrem angezeigten Namen (oder „keine“), speichert,
// lädt neu und prüft: gewählter Wert, keine Fehlermeldung, alle übrigen Felder der Seite unverändert (SHA-256 je Feld,
// wie set-acp-option.cjs). Gibt die angebotenen Gruppen aus. Anmeldung wie acp-login.cjs, LO_POST_GAP_MS wie
// install-package.cjs. Nur mit Freigabe auf einer fremden Instanz einsetzen.
const crypto = require('crypto');
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');
const { throttlePosts, log } = require('./acp-helpers.cjs');

const [baseArg, groupName] = process.argv.slice(2);
if (!baseArg || !groupName) {
  console.error('usage: set-guild-member-group.cjs <baseUrl> <group-name|none>');
  process.exit(2);
}
const BASE = baseArg.replace(/\/$/, '');
const GAP = Number(process.env.LO_POST_GAP_MS || 0);
const FIELD = 'values[lootandorder_guild_member_group]';

(async () => {
  const browser = await chromium.launch();
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  if (GAP) await throttlePosts(context, BASE, GAP);
  const page = await context.newPage();
  page.setDefaultTimeout(GAP ? 300000 : 60000);
  await acpLogin(page, BASE);

  await page.goto(`${BASE}/acp/index.php`, { waitUntil: 'networkidle' });
  const pages = await page.$$eval('a[href*="index.php?option/"]', (as) => [...new Set(as.map((a) => a.href))]);
  let url = null;
  for (const p of pages) {
    await page.goto(p, { waitUntil: 'networkidle' });
    if (await page.locator(`select[name="${FIELD}"]`).count()) { url = p; break; }
  }
  if (!url) throw new Error(`option not found on ${pages.length} option pages (Roster 0.15.0 installed?)`);
  const select = page.locator(`select[name="${FIELD}"]`);
  const choices = () => select.locator('option').evaluateAll((os) => os.map((o) => ({ value: o.value, text: o.textContent.trim(), selected: o.selected })));
  const snapshot = () => page.$$eval('#content form [name^="values["]', (els, field) => {
    const v = {};
    for (const e of els) {
      if (e.name === field) continue;
      if ((e.type === 'radio' || e.type === 'checkbox') && !e.checked) continue;
      (v[e.name] = v[e.name] || []).push(e.value);
    }
    return v;
  }, FIELD).then((v) => Object.fromEntries(Object.entries(v).map(([k, x]) => [k, crypto.createHash('sha256').update(x.join('|')).digest('hex')])));

  const before = await choices();
  log(`offered: ${JSON.stringify(before.map((c) => c.text))}; selected: ${before.find((c) => c.selected)?.text}`);
  const target = groupName === 'none' ? before.find((c) => c.value === '0') : before.find((c) => c.text === groupName);
  if (!target) throw new Error(`group "${groupName}" not offered`);
  const others = await snapshot();
  if (!target.selected) {
    const tab = await select.evaluate((el) => el.closest('.tabMenuContent')?.id || null);
    if (tab) await page.locator(`a[href$="#${tab}"]`).first().click();
    await select.selectOption(target.value);
    await Promise.all([page.waitForNavigation(), page.locator('#content form .formSubmit [type=submit]').first().click()]);
    await page.waitForLoadState('networkidle');
    const errors = await page.locator('.innerError, p.error, woltlab-core-notice[type=error]').allInnerTexts();
    if (errors.length) throw new Error('save rejected: ' + errors.join(' | '));
    await page.goto(url, { waitUntil: 'networkidle' });
  }
  const after = await choices();
  const othersAfter = await snapshot();
  const changed = Object.keys({ ...others, ...othersAfter }).filter((k) => others[k] !== othersAfter[k]);
  const selected = after.find((c) => c.selected);
  log(`after (reloaded): ${selected?.text} (value ${selected?.value}); other fields: ${Object.keys(others).length}, changed: ${changed.length ? changed.join(', ') : 'none'}`);
  await browser.close();
  if (selected?.value !== target.value || changed.length) process.exit(1);
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
