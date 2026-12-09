'use strict';
// Prüft, ob der Tastatur-Fokusrahmen sichtbarer Schaltflächen von einem Vorfahren mit overflow ≠ visible
// abgeschnitten wird (WCAG 2.4.7). Je Schaltfläche wird :focus-visible über das DevTools-Protokoll erzwungen
// (CSS.forcePseudoState), die tatsächliche Ausdehnung des Rahmens (outline-width + outline-offset) gelesen und mit
// dem Innenbereich (Padding-Box) jedes abschneidenden Vorfahren verglichen. Nur GET-Anfragen.
//   node scripts/testenv/check-focus-clip.cjs <baseUrl> [css]
// [css] wie preview-css.cjs (neu gebautes individualScss vor der Installation einspielen).
// LO_PAGES="name=/pfad,…", LO_VIEWPORTS="1440x900,390x844", LO_STORAGE_STATE=<datei> wie die übrigen Werkzeuge.
// LO_FOCUS_SELECTOR=<css>: andere Elemente als Schaltflächen prüfen (z. B. Links der Hauptnavigation).
// LO_OPEN_DETAILS=1: vor der Messung alle <details> aufklappen (z. B. erweiterte Suchfilter).
// Ausgabe: je betroffener Schaltfläche Seite@Breite, Text, Klasse, Ausdehnung und abschneidende Vorfahren mit
// abgeschnittenen Seiten (L/R/T/B in px); „NO OUTLINE“ = kein Fokusrahmen. Exit 1 bei mindestens einem Befund.
// Grenze: Schaltflächen, die erst nach einer Interaktion erscheinen (Dialoge, Dropdowns), werden nicht erfasst.
const fs = require('fs');
const { chromium } = require('playwright');

const [baseArg, cssFile] = process.argv.slice(2);
if (!baseArg) {
  console.error('usage: check-focus-clip.cjs <baseUrl> [css]');
  process.exit(2);
}
const BASE = baseArg.replace(/\/$/, '');
const PAGES = (process.env.LO_PAGES || 'dashboard=/,members=/index.php?members-list/,login=/index.php?login/')
  .split(',').map((e) => { const i = e.indexOf('='); return [e.slice(0, i), e.slice(i + 1)]; });
const VIEWPORTS = (process.env.LO_VIEWPORTS || '1440x900,390x844').split(',').map((v) => v.split('x').map(Number));
const SELECTOR = process.env.LO_FOCUS_SELECTOR || 'input[type=button],input[type=reset],input[type=submit],.button,a.button';

(async () => {
  const css = cssFile ? fs.readFileSync(cssFile, 'utf8') : null;
  const browser = await chromium.launch();
  let total = 0;
  let findings = 0;
  for (const [w, h] of VIEWPORTS) {
    const context = await browser.newContext({
      viewport: { width: w, height: h },
      ...(process.env.LO_STORAGE_STATE ? { storageState: process.env.LO_STORAGE_STATE } : {}),
    });
    for (const [name, url] of PAGES) {
      const page = await context.newPage();
      await page.goto(BASE + url, { waitUntil: 'networkidle' });
      if (css) {
        const styleId = await page.evaluate(() => {
          const l = [...document.querySelectorAll('link[rel=stylesheet]')].map((e) => e.href).find((x) => /style-\d+\.css/.test(x));
          return l ? l.match(/style-(\d+)/)[1] : '0';
        });
        await page.addStyleTag({ content: css.replace(/\.\.\/images\/style-0\//g, `${BASE}/images/style-${styleId}/`) });
      }
      if (process.env.LO_OPEN_DETAILS === '1') {
        await page.evaluate(() => document.querySelectorAll('details:not([open])').forEach((d) => { d.open = true; }));
        await page.waitForTimeout(200);
      }
      await page.evaluate((sel) => { document.querySelectorAll(sel).forEach((e, i) => e.setAttribute('data-lo-focusclip', String(i))); }, SELECTOR);
      const cdp = await context.newCDPSession(page);
      await cdp.send('DOM.enable');
      await cdp.send('CSS.enable');
      const { root } = await cdp.send('DOM.getDocument', { depth: -1 });
      const { nodeIds } = await cdp.send('DOM.querySelectorAll', { nodeId: root.nodeId, selector: '[data-lo-focusclip]' });
      for (const nodeId of nodeIds) {
        await cdp.send('CSS.forcePseudoState', { nodeId, forcedPseudoClasses: ['focus', 'focus-visible'] });
      }
      const result = await page.evaluate(() => {
        const out = [];
        for (const el of document.querySelectorAll('[data-lo-focusclip]')) {
          const r = el.getBoundingClientRect();
          if (r.width < 2 || r.height < 2) continue;
          // unsichtbar: display/visibility/content-visibility (z. B. zugeklapptes <details>) und Deckkraft 0
          if (!el.checkVisibility({ contentVisibilityAuto: true, opacityProperty: true, visibilityProperty: true })) continue;
          const text = (el.innerText || el.value || el.getAttribute('aria-label') || el.title || '').trim().replace(/\s+/g, ' ').slice(0, 30);
          const cls = String(el.className).trim().slice(0, 60);
          const fs = getComputedStyle(el);
          if (fs.outlineStyle === 'none' || parseFloat(fs.outlineWidth) === 0) {
            out.push({ text, cls, ext: null, clips: ['NO OUTLINE'] });
            continue;
          }
          const ext = parseFloat(fs.outlineWidth) + parseFloat(fs.outlineOffset);
          const clips = [];
          if (ext > 0) {
            const ring = { l: r.left - ext, t: r.top - ext, r: r.right + ext, b: r.bottom + ext };
            for (let x = el.parentElement; x && x !== document.documentElement; x = x.parentElement) {
              const s = getComputedStyle(x);
              if (s.overflowX === 'visible' && s.overflowY === 'visible') continue;
              const pr = x.getBoundingClientRect();
              const box = {
                l: pr.left + parseFloat(s.borderLeftWidth), t: pr.top + parseFloat(s.borderTopWidth),
                r: pr.right - parseFloat(s.borderRightWidth), b: pr.bottom - parseFloat(s.borderBottomWidth),
              };
              const cut = [];
              if (s.overflowX !== 'visible') {
                if (ring.l < box.l - 0.5) cut.push(`L${(box.l - ring.l).toFixed(1)}`);
                if (ring.r > box.r + 0.5) cut.push(`R${(ring.r - box.r).toFixed(1)}`);
              }
              if (s.overflowY !== 'visible') {
                if (ring.t < box.t - 0.5) cut.push(`T${(box.t - ring.t).toFixed(1)}`);
                if (ring.b > box.b + 0.5) cut.push(`B${(ring.b - box.b).toFixed(1)}`);
              }
              if (cut.length) {
                const c = String(x.className).trim().split(/\s+/).filter(Boolean).slice(0, 2).join('.');
                clips.push(`${x.tagName.toLowerCase()}${c ? '.' + c : ''}[${s.overflowX}/${s.overflowY}]:${cut.join(',')}`);
              }
            }
          }
          out.push({ text, cls, ext, clips });
        }
        return out;
      });
      for (const it of result) {
        total++;
        if (it.clips.length) {
          findings++;
          console.log(JSON.stringify({ page: name, viewport: w, ...it }));
        }
      }
      await page.close();
    }
    await context.close();
  }
  console.log(`buttons: ${total}, focus ring clipped: ${findings}`);
  await browser.close();
  process.exit(findings ? 1 : 0);
})();
