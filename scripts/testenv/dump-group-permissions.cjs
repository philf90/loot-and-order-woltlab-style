'use strict';
// Liest die Rechte aller Benutzergruppen einer Instanz aus (nur lesend) und schreibt sie als JSON.
//   node scripts/testenv/dump-group-permissions.cjs <baseUrl> <ausgabe.json> [--no-acl]
// Inhalt: installierte Pakete, Gruppenliste (ID, Name, Mitglieder, Priorität), je Gruppe alle Felder der Seite
// „Benutzergruppe bearbeiten“ (Name, Beschreibung, Priorität, Online-Markierung, jede Gruppenoption values[…] mit
// Bezeichnung, Reiter und Abschnitt), automatische Gruppenzuweisungen und – ohne --no-acl – die Gruppenrechte (ACL)
// jedes Forums („Forum bearbeiten“ → „Berechtigungen“) sowie der Artikel-, Kalender- und Medien-Kategorien.
// Nur GET-Seitenaufrufe; nichts wird gespeichert. Der Core sendet beim Laden der ACL-Liste und je Seitenaufruf eigene
// Hintergrund-POSTs (lesend); LO_POST_GAP_MS wie install-package.cjs drosselt sie. Anmeldung wie acp-login.cjs.
const fs = require('fs');
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');
const { throttlePosts, log } = require('./acp-helpers.cjs');

const args = process.argv.slice(2);
const [baseArg, outArg] = args.filter((a) => !a.startsWith('--'));
if (!baseArg || !outArg) {
  console.error('usage: dump-group-permissions.cjs <baseUrl> <output.json> [--no-acl]');
  process.exit(2);
}
const BASE = baseArg.replace(/\/$/, '');
const GAP = Number(process.env.LO_POST_GAP_MS || 0);
const WITH_ACL = !args.includes('--no-acl');

(async () => {
  const browser = await chromium.launch();
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  if (GAP) await throttlePosts(context, BASE, GAP);
  const page = await context.newPage();
  page.setDefaultTimeout(GAP ? 300000 : 60000);
  const writes = [];
  page.on('request', (r) => { if (r.method() !== 'GET') writes.push(`${r.method()} ${r.url().replace(BASE, '').replace(/([?&]t=)[^&]+/, '$1…')}`); });
  await acpLogin(page, BASE);
  const result = { base: BASE, readAt: new Date().toISOString(), packages: [], groups: [], assignments: [], boards: [] };

  // Pakete (alle Seiten der Paketliste)
  for (let p = 1; p < 20; p++) {
    await page.goto(`${BASE}/acp/index.php?package-list/&pageNo=${p}`, { waitUntil: 'networkidle' });
    const rows = await page.$$eval('table tbody tr', (rs) => rs.map((r) => {
      const cells = [...r.querySelectorAll('td')].map((c) => c.innerText.replace(/\s+/g, ' ').trim());
      const link = r.querySelector('a[href*="package/"]');
      return { id: (link?.href.match(/package\/(\d+)/) || [])[1] || cells[0], cells };
    }));
    const fresh = rows.filter((r) => !result.packages.some((x) => x.id === r.id));
    if (!fresh.length) break;
    result.packages.push(...fresh);
  }
  log(`packages: ${result.packages.length}`);

  // Gruppenliste
  await page.goto(`${BASE}/acp/index.php?user-group-list/`, { waitUntil: 'networkidle' });
  const headers = await page.$$eval('table thead th', (ths) => ths.map((t) => t.innerText.replace(/\s+/g, ' ').trim()));
  const list = await page.$$eval('table tbody tr', (rs) => rs.map((r) => ({
    id: (r.querySelector('a[href*="user-group-edit/"]')?.href.match(/user-group-edit\/(\d+)/) || [])[1],
    cells: [...r.querySelectorAll('td')].map((c) => c.innerText.replace(/\s+/g, ' ').trim()),
    owner: Boolean(r.querySelector('fa-icon[name="shield-halved"], .fa-shield-halved, [title*="Inhaber"]')),
  })));
  log(`groups: ${list.map((g) => `${g.id}:${g.cells[1]}`).join(', ')}`);

  for (const g of list) {
    if (!g.id) { result.groups.push({ ...g, error: 'no edit link' }); continue; }
    await page.goto(`${BASE}/acp/index.php?user-group-edit/${g.id}/`, { waitUntil: 'networkidle' });
    const data = await page.evaluate(() => {
      const form = document.querySelector('#content form');
      if (!form) return { error: 'no form' };
      const meta = {};
      for (const n of ['groupName', 'groupDescription', 'priority', 'userOnlineMarking', 'showOnTeamPage', 'allowMention', 'requireMultifactor']) {
        const els = [...form.querySelectorAll(`[name="${n}"]`)];
        if (!els.length) continue;
        const el = els.find((e) => (e.type !== 'radio' && e.type !== 'checkbox') || e.checked);
        meta[n] = el ? el.value : (els[0].type === 'checkbox' ? '0' : null);
      }
      const options = {};
      for (const el of form.querySelectorAll('[name^="values["]')) {
        const name = el.name.replace(/^values\[/, '').replace(/\](\[\])?$/, '');
        if (!options[name]) {
          const dl = el.closest('dl');
          const section = el.closest('section, .section');
          const tab = el.closest('.tabMenuContent');
          options[name] = {
            label: dl?.querySelector('dt')?.innerText.replace(/\s+/g, ' ').trim() || '',
            section: section?.querySelector('h2, .sectionTitle')?.innerText.replace(/\s+/g, ' ').trim() || '',
            tab: tab ? (document.querySelector(`.tabMenu a[href="#${tab.id}"]`)?.innerText.trim() || tab.id) : '',
            kind: el.type || el.tagName.toLowerCase(),
            value: undefined,
          };
        }
        const o = options[name];
        if (el.name.endsWith('[]')) {
          // Listen (z. B. „Zugängliche Benutzergruppen“): angehakte Kästchen und versteckte Felder (gesperrte Kästchen
          // senden ihren Wert über ein verstecktes Feld gleichen Namens)
          o.value = Array.isArray(o.value) ? o.value : [];
          if ((el.type === 'hidden' || el.checked) && !o.value.includes(el.value)) o.value.push(el.value);
        } else if (el.type === 'radio') { if (el.checked) o.value = el.value; }
        else if (el.type === 'checkbox') {
          if (el.checked) o.value = el.value; else if (o.value === undefined) o.value = '0';
        } else if (el.tagName === 'SELECT' && el.multiple) o.value = [...el.selectedOptions].map((x) => x.value);
        else o.value = el.value;
      }
      for (const o of Object.values(options)) if (Array.isArray(o.value)) o.value = o.value.slice().sort().join(',');
      return { meta, options };
    });
    result.groups.push({ id: g.id, name: g.cells[1], members: g.cells[2], priority: g.cells[3], listCells: g.cells, ...data });
    log(`group ${g.id} ${g.cells[1]}: ${data.error || `${Object.keys(data.options).length} options`}`);
  }

  // automatische Gruppenzuweisungen
  const assignResp = await page.goto(`${BASE}/acp/index.php?user-group-assignment-list/`, { waitUntil: 'networkidle' });
  result.assignmentsStatus = assignResp.status();
  result.assignments = await page.$$eval('table tbody tr', (rs) => rs.map((r) => [...r.querySelectorAll('td')].map((c) => c.innerText.replace(/\s+/g, ' ').trim())));
  result.assignmentsNotice = await page.$$eval('#content woltlab-core-notice, #content .info', (n) => n.map((x) => x.textContent.replace(/\s+/g, ' ').trim()));

  if (WITH_ACL) {
    await page.goto(`${BASE}/forum/acp/index.php?board-list/`, { waitUntil: 'networkidle' });
    const boards = await page.$$eval('li[data-object-id]', (lis) => lis.map((li) => ({
      id: li.getAttribute('data-object-id'),
      title: (li.querySelector('.sortableNodeLabel a, a')?.textContent || '').trim(),
      depth: (() => { let d = 0; let p = li.parentElement; while (p) { if (p.matches?.('li[data-object-id]')) d++; p = p.parentElement; } return d; })(),
    })));
    const readAcl = async (container) => {
      await container.locator('.aclList').first().waitFor({ state: 'attached' });
      await page.waitForLoadState('networkidle');
      const groups = await container.locator('.aclList li[data-type=group]').evaluateAll((lis) => lis.map((li) => li.getAttribute('data-label')));
      const acl = {};
      for (const group of groups) {
        await container.locator(`.aclList li[data-type=group][data-label="${group}"]`).click();
        acl[group] = await container.locator('.aclPermissionList .aclOption').evaluateAll((rows) => Object.fromEntries(rows
          .map((r) => [r.getAttribute('data-option-name'), r.querySelector('input[data-type=grant]')?.checked ? 'grant' : r.querySelector('input[data-type=deny]')?.checked ? 'deny' : null])
          .filter(([, v]) => v)));
      }
      const users = await container.locator('.aclList li[data-type=user]').evaluateAll((lis) => lis.map((li) => li.getAttribute('data-label')));
      return { acl, users };
    };
    for (const b of boards) {
      await page.goto(`${BASE}/forum/acp/index.php?board-edit/${b.id}/`, { waitUntil: 'networkidle' });
      const type = await page.$$eval('input[name=boardType]', (els) => els.find((e) => e.checked)?.value ?? null).catch(() => null);
      await page.locator('.tabMenu a').filter({ hasText: 'Berechtigungen' }).first().click();
      const { acl, users } = await readAcl(page.locator('#userPermissionsContainer'));
      result.boards.push({ ...b, type, acl, users });
      log(`board ${b.id} ${b.title}: ${Object.keys(acl).length} groups, ${users.length} users`);
    }
    // Kategorien mit Gruppenrechten (Artikel, Kalender, Medien; nur, wenn die Liste existiert)
    result.categories = [];
    for (const [kind, listPath] of [['article', '/acp/index.php?article-category-list/'], ['calendar', '/calendar/acp/index.php?category-list/'], ['media', '/acp/index.php?media-category-list/']]) {
      const resp = await page.goto(`${BASE}${listPath}`, { waitUntil: 'networkidle' });
      if (resp.status() !== 200) { result.categories.push({ kind, status: resp.status() }); continue; }
      const cats = await page.$$eval('a[href*="category-edit/"]', (as) => {
        const seen = new Map();
        for (const a of as) { const id = (a.href.match(/category-edit\/(\d+)/) || [])[1]; if (id && (!seen.get(id) || a.textContent.trim())) seen.set(id, { id, href: a.href, title: a.textContent.trim() || seen.get(id)?.title || '' }); }
        return [...seen.values()];
      });
      for (const c of cats) {
        await page.goto(c.href, { waitUntil: 'networkidle' });
        const container = page.locator('#permissionsContainer');
        if (!(await container.count())) { result.categories.push({ kind, ...c, acl: null }); continue; }
        const { acl, users } = await readAcl(container);
        result.categories.push({ kind, id: c.id, title: c.title, acl, users });
        log(`${kind} category ${c.id} ${c.title}: ${Object.keys(acl).length} groups`);
      }
    }
  }
  result.nonGetRequests = writes;
  fs.writeFileSync(outArg, JSON.stringify(result, null, 1));
  log(`written ${outArg}; non-GET requests: ${writes.length} (${[...new Set(writes.map((w) => w.split('?')[0] + '?' + (w.split('?')[1] || '').split('/')[0]))].join(', ')})`);
  await browser.close();
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
