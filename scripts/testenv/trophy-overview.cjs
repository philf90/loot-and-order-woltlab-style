'use strict';
// Liest die Trophäen einer Instanz nur lesend aus (docs/trophies-package.md): ACP-Trophäenliste (Anzahl, Bild-Trophäen,
// deaktivierte), Trophäenseiten im Frontend als Gast (Kategorien, Bilder erreichbar) und die Zahl der Inhaber je
// Trophäe. Ausgegeben werden nur Titel der Trophäen und Zählwerte, keine Benutzernamen. Außer der Anmeldung keine
// POST-Anfrage (wird gezählt und gemeldet).
//   node scripts/testenv/trophy-overview.cjs [baseUrl]
// Zugangsdaten wie acp-login.cjs.
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');

const BASE = (process.argv[2] || 'http://localhost').replace(/\/$/, '');

(async () => {
  const browser = await chromium.launch();
  const posts = [];
  const errors = [];
  const watch = (page) => {
    page.on('request', (r) => { if (r.method() === 'POST') posts.push(new URL(r.url()).search.slice(0, 40)); });
    page.on('pageerror', (e) => errors.push(e.message));
  };

  // Gast: Trophäenliste mit Bildern
  const guest = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  const g = await guest.newPage();
  watch(g);
  const res = await g.goto(`${BASE}/index.php?trophy-list/`);
  const status = res.status();
  const images = await g.locator('img[src*="images/trophy/trophyImage-"]').evaluateAll((els) => els.map((e) => ({
    src: e.getAttribute('src'), ok: e.complete && e.naturalWidth > 0, w: e.naturalWidth,
  })));
  const trophyLinks = await g.locator('a[href*="trophy/"]').evaluateAll((els) => [...new Set(els.map((e) => e.href))]
    .filter((h) => /trophy\/\d+/.test(h)));
  console.log(`guest trophy-list: HTTP ${status}, ${images.length} images on page 1, ${images.filter((i) => i.ok).length} loaded, widths ${[...new Set(images.map((i) => i.w))].join('/')}, ${trophyLinks.length} trophy links`);

  // Administrator: Inhaber je Trophäe (Trophäenseite, Zahl der Einträge), ACP-Liste
  const admin = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  const a = await admin.newPage();
  await acpLogin(a, BASE);
  const loginPosts = posts.length;
  watch(a);
  let acpRows = [];
  for (let pageNo = 1; pageNo <= 5; pageNo++) {
    await a.goto(`${BASE}/acp/index.php?trophy-list/&pageNo=${pageNo}`);
    await a.waitForLoadState('networkidle');
    const rows = await a.locator('table tbody tr').evaluateAll((trs) => trs.map((tr) => tr.innerText.replace(/\s+/g, ' ').trim()));
    if (!rows.length) break;
    acpRows = acpRows.concat(rows);
    if (!(await a.locator(`a[href*="pageNo=${pageNo + 1}"]`).count())) break;
  }
  console.log(`acp trophy-list: ${acpRows.length} rows`);

  // Inhaber je Trophäe: Kopfzeile der Trophäenseite „N Mal vergeben“ (Core-Template trophy.tpl)
  const ids = acpRows.map((r) => Number((r.match(/^(\d+)\s/) || [])[1])).filter(Boolean);
  const counts = [];
  let total = 0;
  for (const id of ids) {
    await a.goto(`${BASE}/index.php?trophy/${id}/`);
    const title = (await a.locator('h1.contentTitle').first().innerText()).trim();
    const meta = await a.locator('.contentHeaderMetaData').first().innerText().catch(() => '');
    const m = meta.match(/(\d+)\s*(Mal vergeben|times? awarded)/i);
    const n = m ? Number(m[1]) : 0;
    total += n;
    counts.push(`${title}: ${m ? n : '0 (keine Angabe)'}`);
  }
  console.log(`holders per trophy (${ids.length} trophies, ${total} awards):\n  ${counts.join('\n  ')}`);
  console.log(`POST after login: ${posts.length - loginPosts} (${posts.slice(loginPosts).join(', ')}); page errors: ${errors.length}`);
  await browser.close();
})().catch((e) => { console.error(e); process.exit(1); });
