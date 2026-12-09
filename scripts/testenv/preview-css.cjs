'use strict';
// Vorschau eines neu gebauten individualScss auf einer Instanz, ohne Installation (nur GET-Anfragen):
//   node scripts/testenv/preview-css.cjs <baseUrl> <css> <screenshotDir>
// <css> = build/stage/individual.css (scripts/build.sh mit --wcf-dir/LO_WCF_DIR). Das CSS wird nach dem
// installierten Stil-CSS als <style> eingefügt (gleiche Kaskadenposition wie individualScss am Ende des
// Stil-CSS). Bildpfade ../images/style-0/ werden auf den aktiven Stil der Instanz umgeschrieben; Bilder, die
// lokal in build/stage/images liegen, werden aus dem Build ausgeliefert (route.fulfill), sodass auch neue
// Bilder vor der Installation sichtbar sind. Grenzen: Regeln der installierten Version bleiben zusätzlich
// wirksam; native Variablen der installierten Version gelten. Abschließende Prüfung nur nach Installation.
// LO_PAGES / LO_VIEWPORTS wie check-frontend.cjs; LO_FULLPAGE=0 für Viewport-Screenshots.
// LO_LOGIN=1: vorher einmal anmelden (acp-login.cjs, eine POST-Anfrage je Viewport; Zugangsdaten wie dort),
// z. B. für Zustände wie „ungelesen“, die Gäste nicht sehen. LO_STORAGE_STATE=<datei>: vorhandene Sitzung
// (Playwright storageState) statt Anmeldung; die Datei wird nur gelesen.
const fs = require('fs');
const path = require('path');
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');

const [baseArg, cssFile, outDir] = process.argv.slice(2);
if (!baseArg || !cssFile || !outDir) {
  console.error('usage: preview-css.cjs <baseUrl> <css> <screenshotDir>');
  process.exit(2);
}
const BASE = baseArg.replace(/\/$/, '');
const STAGE_IMAGES = path.resolve(__dirname, '../../build/stage/images');
const PAGES = (process.env.LO_PAGES || 'dashboard=/').split(',').map((p) => p.split('='));
const VIEWPORTS = (process.env.LO_VIEWPORTS || '1440x900').split(',').map((v) => v.split('x').map(Number));
const FULL = process.env.LO_FULLPAGE !== '0';
const TYPES = { '.webp': 'image/webp', '.png': 'image/png', '.svg': 'image/svg+xml', '.jpg': 'image/jpeg', '.xml': 'application/xml' };

(async () => {
  fs.mkdirSync(outDir, { recursive: true });
  const css = fs.readFileSync(cssFile, 'utf8');
  const browser = await chromium.launch();
  const problems = [];
  for (const [w, h] of VIEWPORTS) {
    const context = await browser.newContext({
      viewport: { width: w, height: h },
      ...(process.env.LO_STORAGE_STATE ? { storageState: process.env.LO_STORAGE_STATE } : {}),
    });
    await context.route(/\/images\/style-\d+\/(.+)$/, (route) => {
      const rel = decodeURIComponent(new URL(route.request().url()).pathname.replace(/^.*\/images\/style-\d+\//, ''));
      const local = path.join(STAGE_IMAGES, rel);
      if (local.startsWith(STAGE_IMAGES) && fs.existsSync(local)) {
        return route.fulfill({ status: 200, contentType: TYPES[path.extname(local)] || 'application/octet-stream', body: fs.readFileSync(local) });
      }
      return route.continue();
    });
    if (process.env.LO_LOGIN === '1') {
      const lp = await context.newPage();
      await acpLogin(lp, BASE);
      await lp.close();
    }
    for (const [name, p] of PAGES) {
      const page = await context.newPage();
      const errors = [];
      page.on('pageerror', (e) => errors.push(e.message));
      page.on('response', (r) => { if (r.status() >= 400) errors.push(`HTTP ${r.status()} ${r.url()}`); });
      await page.goto(BASE + p);
      await page.waitForLoadState('networkidle');
      const styleId = await page.evaluate(() => {
        const l = [...document.querySelectorAll('link[rel=stylesheet]')].map((e) => e.href).find((h) => /\/style\/style-\d+\.css/.test(h));
        return l ? l.match(/style-(\d+)\.css/)[1] : null;
      });
      const fixed = css.replace(/\.\.\/images\/style-0\//g, `${BASE}/images/style-${styleId}/`).replace(/\.\.\/font\//g, `${BASE}/font/`);
      await page.addStyleTag({ content: fixed });
      await page.waitForTimeout(500);
      const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
      if (overflow > 0) errors.push(`horizontal overflow ${overflow}px`);
      const file = path.join(outDir, `${name}-${w}.png`);
      await page.screenshot({ path: file, fullPage: FULL });
      console.log(JSON.stringify({ page: name, viewport: w, styleId, errors }));
      if (errors.length) problems.push(...errors.map((e) => `${name}@${w}: ${e}`));
      await page.close();
    }
    await context.close();
  }
  await browser.close();
  console.log('problems:', problems.length ? problems : 0);
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
