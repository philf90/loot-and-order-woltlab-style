'use strict';
// Gegenprüfung zu qa-suite.cjs (docs/qa-suite.md §Kontrast): axe-core kann den Kontrast von Text über Pseudo-Elementen
// (Rahmen, Ecken, Plaketten des Stils) nicht berechnen und meldet ihn nur als „incomplete“ (messageKey pseudoContent).
// Dieses Skript sammelt je Seite die Selektoren dieser Knoten und schreibt sie kommagetrennt in eine Datei, die
// measure-contrast.cjs (Pixelmessung im Rendering) als Selektorliste übernimmt:
//   node scripts/testenv/axe-incomplete-selectors.cjs <baseUrl> <BxH> <outDir> name=/pfad [name=/pfad …]
//   LO_PAGES="name=/pfad" LO_VIEWPORTS=<BxH> node scripts/testenv/measure-contrast.cjs <baseUrl> "$(cat <outDir>/name-<B>.txt)"
// Nur lesend (GET), axe lokal aus tests/qa/node_modules (kein CDN). LO_STORAGE_STATE wie qa-suite.cjs.
// Selektoren mit Komma werden ausgelassen (measure-contrast.cjs trennt die Liste am Komma).
// Grenzen von measure-contrast.cjs beachten: Elemente ohne eigenen Textknoten (input, select) werden dort als „nicht
// gefunden“ übersprungen; Kindelemente mit eigenem Hintergrund (z. B. .badge im Titel) zählen in der Textbox mit.
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const [baseArg, vw, outDir, ...pages] = process.argv.slice(2);
if (!baseArg || !vw || !outDir || !pages.length) {
  console.error('usage: axe-incomplete-selectors.cjs <baseUrl> <BxH> <outDir> name=/path …');
  process.exit(2);
}
const BASE = baseArg.replace(/\/$/, '');
const [w, h] = vw.split('x').map(Number);
const AXE = fs.readFileSync(path.join(__dirname, '../../tests/qa/node_modules/axe-core/axe.min.js'), 'utf8');

(async () => {
  fs.mkdirSync(outDir, { recursive: true });
  const browser = await chromium.launch();
  const context = await browser.newContext({ viewport: { width: w, height: h }, ...(process.env.LO_STORAGE_STATE ? { storageState: process.env.LO_STORAGE_STATE } : {}) });
  const page = await context.newPage();
  for (const entry of pages) {
    const i = entry.indexOf('=');
    const [name, rel] = [entry.slice(0, i), entry.slice(i + 1)];
    await page.goto(BASE + rel, { waitUntil: 'networkidle' });
    await page.addScriptTag({ content: AXE });
    const res = await page.evaluate(async () => {
      const r = await window.axe.run(document, { runOnly: ['color-contrast'] });
      const sel = [];
      const keys = {};
      for (const item of r.incomplete) {
        for (const n of item.nodes) {
          for (const a of n.any) { const k = a.data?.messageKey || 'other'; keys[k] = (keys[k] || 0) + 1; }
          if (n.any.some((a) => a.data?.messageKey === 'pseudoContent')) sel.push(n.target.join(' '));
        }
      }
      return { sel, keys };
    });
    const list = [...new Set(res.sel.filter((s) => !s.includes(',')))];
    const file = path.join(outDir, `${name}-${w}.txt`);
    fs.writeFileSync(file, list.join(','));
    console.log(`${name} ${w}: ${list.length} selectors (incomplete reasons ${JSON.stringify(res.keys)}) → ${file}`);
  }
  await browser.close();
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
