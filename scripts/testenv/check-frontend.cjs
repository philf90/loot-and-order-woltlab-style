'use strict';
// Frontend-Prüfung eines installierten Stils (nur lesend, als Gast; LO_STORAGE_STATE=<datei>: vorhandene Sitzung
// (Playwright storageState, wird nur gelesen), z. B. für Konversationen, die Gäste nicht sehen).
//   node scripts/testenv/check-frontend.cjs [baseUrl] [screenshotDir]
// Je Seite und Viewport: Konsolen-/Seitenfehler, HTTP-Fehler ≥ 400, Requests an fremde Hosts,
// horizontales Scrollen (scrollWidth > clientWidth), berechnete Basis-Styles, geladene Schriften.
// Ausgabe als JSON-Zeilen; Exit-Code 1 bei Fehlern. Screenshots (deviceScaleFactor 1) optional.
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const BASE = (process.argv[2] || 'http://localhost').replace(/\/$/, '');
const SHOTS = process.argv[3] || '';
// LO_PAGES="name=/pfad,name2=/pfad2" und LO_VIEWPORTS="1440x900,390x844" überschreiben die Vorgaben.
const DEFAULT_PAGES = [
  ['dashboard', '/'],
  ['members', '/index.php?members-list/'],
  ['login', '/index.php?login/'],
  ['register', '/index.php?register/'],
];
const PAGES = process.env.LO_PAGES
  ? process.env.LO_PAGES.split(',').map((e) => { const i = e.indexOf('='); return [e.slice(0, i), e.slice(i + 1)]; })
  : DEFAULT_PAGES;
const VIEWPORTS = process.env.LO_VIEWPORTS
  ? process.env.LO_VIEWPORTS.split(',').map((v) => v.split('x').map(Number))
  : [[1920, 1080], [1440, 900], [1024, 768], [768, 1024], [390, 844]];

(async () => {
  const host = new URL(BASE).host;
  const browser = await chromium.launch();
  let problems = 0;
  if (SHOTS) fs.mkdirSync(SHOTS, { recursive: true });
  for (const [w, h] of VIEWPORTS) {
    const context = await browser.newContext({ viewport: { width: w, height: h }, deviceScaleFactor: 1, ...(process.env.LO_STORAGE_STATE ? { storageState: process.env.LO_STORAGE_STATE } : {}) });
    for (const [name, url] of PAGES) {
      const page = await context.newPage();
      const issues = [];
      page.on('console', (m) => { if (m.type() === 'error') issues.push('console: ' + m.text()); });
      page.on('pageerror', (e) => issues.push('pageerror: ' + e.message));
      page.on('response', (r) => { if (r.status() >= 400) issues.push(`http ${r.status()}: ${r.url()}`); });
      page.on('request', (r) => { const u = new URL(r.url()); if (/^https?:$/.test(u.protocol) && u.host !== host) issues.push('external: ' + r.url()); });
      await page.goto(BASE + url, { waitUntil: 'networkidle' });
      await page.evaluate(() => document.fonts.ready);
      const info = await page.evaluate(() => {
        const cs = (sel, prop) => { const e = document.querySelector(sel); return e ? getComputedStyle(e)[prop] : null; };
        const de = document.documentElement;
        return {
          colorScheme: de.dataset.colorScheme,
          scrollOverflow: de.scrollWidth - de.clientWidth,
          bodyBg: cs('body', 'backgroundColor'),
          bodyBgImage: (cs('body', 'backgroundImage') || '').replace(/^.*\/images\//, 'images/').replace(/"\)$/, ''),
          bodyBgAttachment: cs('body', 'backgroundAttachment'),
          bodyFont: cs('body', 'fontFamily'),
          headingFont: cs('.contentTitle, .sectionTitle, .boxTitle', 'fontFamily'),
          boundaryPadding: cs('.main > .layoutBoundary, .layoutBoundary', 'paddingLeft'),
          fontsLoaded: [...document.fonts].filter((f) => f.status === 'loaded').map((f) => `${f.family.replace(/"/g, '')} ${f.weight}`),
          cinzelOk: document.fonts.check('600 16px Cinzel'),
        };
      });
      if (info.scrollOverflow > 0) issues.push(`horizontal overflow ${info.scrollOverflow}px`);
      problems += issues.length;
      console.log(JSON.stringify({ viewport: `${w}x${h}`, page: name, ...info, issues }));
      if (SHOTS) await page.screenshot({ path: path.join(SHOTS, `${name}-${w}.png`) });
      await page.close();
    }
    await context.close();
  }
  await browser.close();
  console.log(`problems: ${problems}`);
  process.exit(problems ? 1 : 0);
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
