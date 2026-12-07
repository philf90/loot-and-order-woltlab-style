'use strict';
// Geometrie der Dekorationen aus Phase 8a-3 gegen Viewport und Inhalt (nur GET):
//   node scripts/testenv/check-decorations.cjs <baseUrl> [pfad]
// LO_VIEWPORTS (Standard 1100x800,1440x900,1600x900,1920x1080,2560x1300,390x844), LO_STORAGE_STATE wie die übrigen
// Werkzeuge. Liest die Boxen der Pseudo-Elemente aus den berechneten Werten (left/top/right/bottom/width/height,
// relativ zur Padding-Box) und prüft: Seitenketten (.pageHeaderPanel::before/::after) im Viewport und außerhalb der
// Inhaltsfläche inkl. 10 px Ornament-Überstand; Endkappen der Leiste (.pageHeaderPanel > .layoutBoundary::after) im
// Viewport und kein Menülink unter einer Kappe (60 px); Eckornamente des Banners (.box.loHero::before/::after, je zwei
// quadratische Ecken) ohne Überschneidung mit Textzeilen (Range-Rechtecke) und Schaltflächen; kein waagerechtes Scrollen.
// Ausgabe JSON je Viewport, Exit 1 bei Befund.
const { chromium } = require('playwright');
const [base, path] = process.argv.slice(2);
if (!base) { console.error('usage: check-decorations.cjs <baseUrl> [pfad]'); process.exit(2); }
const VPS = (process.env.LO_VIEWPORTS || '1100x800,1440x900,1600x900,1920x1080,2560x1300,390x844').split(',').map((v) => v.split('x').map(Number));
(async () => { const b = await chromium.launch(); let bad = 0;
for (const [w, h] of VPS) { const c = await b.newContext({ viewport: { width: w, height: h }, ...(process.env.LO_STORAGE_STATE ? { storageState: process.env.LO_STORAGE_STATE } : {}) }); const p = await c.newPage();
 await p.goto(base + (path || '/'), { waitUntil: 'networkidle' });
 const r = await p.evaluate(() => {
  const pr = (el, pe) => { const s = getComputedStyle(el, pe); if (s.content === 'none' || s.display === 'none') return null; const q = el.getBoundingClientRect(); const bl = parseFloat(getComputedStyle(el).borderLeftWidth), bt = parseFloat(getComputedStyle(el).borderTopWidth);
   // absolute Pseudo-Elemente: left/top/right/bottom in px relativ zur Padding-Box des Elements
   const W = parseFloat(s.width), H = parseFloat(s.height); const pbL = q.left + bl, pbT = q.top + bt, pbW = el.clientWidth, pbH = el.clientHeight;
   const L = s.left !== 'auto' ? pbL + parseFloat(s.left) : pbL + pbW - parseFloat(s.right) - W; const T = s.top !== 'auto' ? pbT + parseFloat(s.top) : pbT + pbH - parseFloat(s.bottom) - H;
   return { L: Math.round(L), T: Math.round(T + scrollY), R: Math.round(L + W), B: Math.round(T + H + scrollY) }; };
  const out = { issues: [] }; const vw = document.documentElement.clientWidth;
  const panel = document.querySelector('.pageHeaderPanel'); const frame = document.querySelector('.main > .layoutBoundary');
  const fr = frame.getBoundingClientRect();
  for (const pe of ['::before', '::after']) { const x = panel && pr(panel, pe); if (!x) continue; out['chain' + pe] = x;
   if (x.L < 0 || x.R > vw) out.issues.push(`chain${pe} outside viewport ${x.L}..${x.R}`);
   if (x.R > fr.left - 10 && x.L < fr.right + 10) out.issues.push(`chain${pe} overlaps frame/ornament zone ${x.L}..${x.R} vs ${Math.round(fr.left)}..${Math.round(fr.right)}`); }
  const bnd = document.querySelector('.pageHeaderPanel > .layoutBoundary'); const cap = bnd && pr(bnd, '::after'); if (cap) { out.caps = cap; if (cap.L < 0 || cap.R > vw) out.issues.push(`caps outside viewport ${cap.L}..${cap.R}`); }
  // Kappen vs. Menülinks: Menülinks müssen rechts der linken Kappe beginnen
  if (cap) { const items = [...document.querySelectorAll('.mainMenu .boxMenu > li > a, .userPanel > ul > li > a')].filter((e) => e.getBoundingClientRect().width > 0); for (const e of items) { const q = e.getBoundingClientRect(); if (q.left < cap.L + 60 || q.right > cap.R - 60) out.issues.push(`menu item under cap: ${e.innerText.trim().slice(0, 12)} ${Math.round(q.left)}..${Math.round(q.right)}`); } }
  const hero = document.querySelector('.box.loHero');
  if (hero) { const kids = []; const tw = document.createTreeWalker(hero, NodeFilter.SHOW_TEXT); let n; while ((n = tw.nextNode())) { if (!n.textContent.trim()) continue; const rg = document.createRange(); rg.selectNodeContents(n); kids.push(...[...rg.getClientRects()].filter((q) => q.width > 0)); }
   kids.push(...[...hero.querySelectorAll('.button')].map((e) => e.getBoundingClientRect()));
   for (const pe of ['::before', '::after']) { const x = pr(hero, pe); if (!x) continue; out['hero' + pe] = x; const size = x.B - x.T;
    const boxes = [[x.L, x.T, x.L + size, x.B], [x.R - size, x.T, x.R, x.B]];
    for (const [a, t, z, bt] of boxes) for (const q of kids) { const qt = q.top + scrollY, qb = q.bottom + scrollY; if (q.left < z && q.right > a && qt < bt && qb > t) out.issues.push(`hero ornament ${pe} box ${a},${t} overlaps content ${Math.round(q.left)},${Math.round(qt)}`); }
    if (x.L < 0 || x.R > vw) out.issues.push(`hero ornament outside viewport ${x.L}..${x.R}`); } }
  out.sw = document.documentElement.scrollWidth; out.vw = vw; if (out.sw > vw) out.issues.push('horizontal overflow');
  return out; });
 if (r.issues.length) bad++;
 console.log(w, JSON.stringify(r));
 await c.close(); }
console.log('viewports with issues:', bad); await b.close(); process.exit(bad ? 1 : 0); })();
