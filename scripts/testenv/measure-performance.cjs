'use strict';
// Performance-Messung (Phase 8, docs/qa-suite.md §Performance), nur lesend (GET):
//   node scripts/testenv/measure-performance.cjs <baseUrl> [ausgabe.json]
// Je Seite und Viewport: kalter Aufruf (neuer Kontext, leerer Cache) und warmer Aufruf (Neuladen im selben Kontext).
// Gemessen über die Resource-Timing-API des Browsers (alle Ressourcen same-origin): Anzahl Requests, übertragene Bytes
// (transferSize, inkl. Header; 0 = aus dem Cache), Bytes ohne Kompression (decodedBodySize), getrennt nach Typ; Anteil
// des Stils (Pfade /images/style-N/, /font/lootandorder/, style-N.css); FCP, LCP (wo unterstützt), DOMContentLoaded,
// load. Optional LO_THROTTLE=4g (nur Chromium, CDP: 9 Mbit/s, 1,5 Mbit/s hoch, 170 ms RTT – vergleichbare Ladezeiten
// unabhängig vom Testrechner). Weitere Variablen: LO_BROWSER, LO_VIEWPORTS (Vorgabe 1920x1080,390x844), LO_PAGES
// (name=/pfad,…), LO_STORAGE_STATE, LO_GAP_MS (Pause zwischen Seitenaufrufen, Vorgabe 2000).
const playwright = require('playwright');
const fs = require('fs');
const path = require('path');
// wie qa-suite.cjs: Systemschrift „Inter“ ausblenden, sonst lädt der Browser die Inter-Datei nicht (local() in der
// @font-face des Core) und die Schrift-Bytes fehlen in der Messung
if (process.env.LO_SYSTEM_FONTS !== '1' && !process.env.FONTCONFIG_FILE) process.env.FONTCONFIG_FILE = path.join(__dirname, '../../tests/qa/fonts.conf');

const BASE = (process.argv[2] || 'http://localhost').replace(/\/$/, '');
const OUT = process.argv[3] || '';
const BROWSER = process.env.LO_BROWSER || 'chromium';
const list = (v, d) => (v ? v.split(',').map((x) => x.trim()).filter(Boolean) : d);
const VIEWPORTS = list(process.env.LO_VIEWPORTS, ['1920x1080', '390x844']).map((v) => v.split('x').map(Number));
const PAGES = list(process.env.LO_PAGES, ['dashboard=/', 'forum=/forum/', 'thread=/forum/index.php?thread/7/', 'members=/index.php?members-list/', 'login=/index.php?login/'])
  .map((e) => { const i = e.indexOf('='); return [e.slice(0, i), e.slice(i + 1)]; });
const GAP = Number(process.env.LO_GAP_MS || 2000);
const THROTTLE = process.env.LO_THROTTLE || '';

const collect = () => {
  const nav = performance.getEntriesByType('navigation')[0];
  const res = performance.getEntriesByType('resource');
  const kind = (e) => {
    const u = new URL(e.name); const p = u.pathname;
    if (/\.css$/.test(p) || e.initiatorType === 'link' && /\.css/.test(p)) return 'css';
    if (/\.(woff2?|ttf|otf)$/.test(p)) return 'font';
    if (/\.(png|jpe?g|gif|webp|avif|svg|ico)$/.test(p)) return 'img';
    if (/\.m?js$/.test(p) || e.initiatorType === 'script') return 'js';
    return 'other';
  };
  const isStyle = (e) => /\/images\/style-\d+\/|\/font\/lootandorder\/|\/style\/style-\d+\.css/.test(new URL(e.name).pathname);
  const sum = {};
  const add = (k, e) => { const s = sum[k] || (sum[k] = { n: 0, transfer: 0, decoded: 0 }); s.n++; s.transfer += e.transferSize || 0; s.decoded += e.decodedBodySize || 0; };
  add('document', nav);
  for (const e of res) { add(kind(e), e); if (isStyle(e)) add('style', e); }
  const total = Object.entries(sum).filter(([k]) => k !== 'style').reduce((a, [, s]) => ({ n: a.n + s.n, transfer: a.transfer + s.transfer, decoded: a.decoded + s.decoded }), { n: 0, transfer: 0, decoded: 0 });
  const top = [...res].filter(isStyle).sort((a, b) => b.decodedBodySize - a.decodedBodySize).slice(0, 8)
    .map((e) => ({ path: new URL(e.name).pathname.replace(/^.*?(\/(images|font|style)\/)/, '$1'), transfer: e.transferSize, decoded: e.decodedBodySize }));
  const fcp = performance.getEntriesByName('first-contentful-paint')[0];
  return { total, byKind: sum, top, fcp: fcp ? Math.round(fcp.startTime) : null, lcp: window.__lcp != null ? Math.round(window.__lcp) : null,
    dcl: Math.round(nav.domContentLoadedEventEnd), load: Math.round(nav.loadEventEnd), status: nav.responseStatus ?? null, foreign: res.filter((e) => new URL(e.name).origin !== location.origin).length };
};

(async () => {
  const browser = await playwright[BROWSER].launch();
  console.log(`browser: ${BROWSER} ${browser.version()}${THROTTLE ? ' throttle ' + THROTTLE : ''}`);
  const results = [];
  for (const [w, h] of VIEWPORTS) {
    for (const [name, p] of PAGES) {
      const ctx = await browser.newContext({ viewport: { width: w, height: h }, locale: 'de-DE', ...(process.env.LO_STORAGE_STATE ? { storageState: process.env.LO_STORAGE_STATE } : {}) });
      await ctx.addInitScript(() => { try { new PerformanceObserver((l) => { for (const e of l.getEntries()) window.__lcp = e.startTime; }).observe({ type: 'largest-contentful-paint', buffered: true }); } catch (e) { /* LCP nicht unterstützt */ } });
      const page = await ctx.newPage();
      if (THROTTLE === '4g' && BROWSER === 'chromium') {
        const cdp = await ctx.newCDPSession(page);
        await cdp.send('Network.enable');
        await cdp.send('Network.emulateNetworkConditions', { offline: false, latency: 170, downloadThroughput: 9e6 / 8, uploadThroughput: 1.5e6 / 8 });
      }
      const out = { viewport: `${w}x${h}`, page: name };
      for (const run of ['cold', 'warm']) {
        if (run === 'cold') await page.goto(BASE + p, { waitUntil: 'load' }); else await page.reload({ waitUntil: 'load' });
        await page.waitForLoadState('networkidle');
        await page.waitForTimeout(500);
        out[run] = await page.evaluate(collect);
        await page.waitForTimeout(GAP);
      }
      console.log(JSON.stringify(out));
      results.push(out);
      await ctx.close();
    }
  }
  await browser.close();
  if (OUT) fs.writeFileSync(OUT, JSON.stringify({ base: BASE, browser: BROWSER, throttle: THROTTLE, results }, null, 1));
})();
