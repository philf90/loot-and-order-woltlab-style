'use strict';
// Geometrie der Dekorationen aus Phase 8a-3 bis 8a-6 gegen Viewport und Inhalt (nur GET):
//   node scripts/testenv/check-decorations.cjs <baseUrl> [pfad]
// LO_VIEWPORTS (Standard 1100x800,1440x900,1600x900,1920x1080,2560x1300,390x844), LO_STORAGE_STATE wie die übrigen
// Werkzeuge. Liest die Boxen der Pseudo-Elemente aus den berechneten Werten (left/top/right/bottom/width/height,
// relativ zur Padding-Box) und prüft: Kopf-Ecken (8a-6; bis 8a-5 Seitenketten; .pageHeader::after über die volle Breite
// mit zwei Hintergrundebenen; die Lage der Kette wird aus der Formel in _decorations.scss mit den berechneten Werten
// background-size und --wcfLayoutMaxWidth nachgerechnet: Mitte = max(Rand × 0,45, Rand − 64 px)): Speerspitze im
// Viewport und außerhalb der Inhaltsfläche inkl. 12 px Rahmenüberstand, Bild erreicht das Logo nicht; Endkappen der Leiste (.pageHeaderPanel > .layoutBoundary
// ::after) im Viewport, kein Menülink und kein Suchfeld unter einer Kappe (Fuge 62 px von außen); dauerhaftes Suchfeld
// (ab 1280 px sichtbar) zwischen den Schienen (6 px) und ohne Überschneidung mit Menü/Benutzerleiste; Banner und
// Inhaltsfläche mit dem Rahmen sidebar-frame-9slice (8a-6), Banner-Rahmen inkl. Überstand im Viewport, keine separaten
// Ornamente mehr; Footer-Szene (8a-5): Linie auf der Rahmenkante, Zierleiste mittig ohne Textüberschneidung,
// Footer-Links klickbar, Footer fängt im Überlappungsbereich keine Klicks ab (8a-6/0.6.20); Titelschilder der Seitenleiste nicht abgeschnitten; kein waagerechtes Scrollen.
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
  const header = document.querySelector('.pageHeader'); const frame = document.querySelector('.main > .layoutBoundary');
  const fr = frame.getBoundingClientRect();
  // Kopf-Ecken (8a-6, ersetzen die Seitenketten aus 8a-4): .pageHeader::after über die volle Breite, zwei
  // Hintergrundebenen; Lage der Kette aus der Formel in _decorations.scss mit den berechneten Werten nachgerechnet
  // (Mitte = max(Rand × 0,45, Rand − 64 px)); Maße des Motivs (Original 1254 px): Kette links x 214 / rechts 1050,
  // Speerspitze 117 px breit, unten bei y 1170 / 1175.
  const ch = header && pr(header, '::after');
  if (ch) { const cs = getComputedStyle(header, '::after'); const [cw] = cs.backgroundSize.split(',')[0].trim().split(' ').map(parseFloat); const k = cw / 1254;
   const maxW = parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--wcfLayoutMaxWidth')); const m = (vw - maxW) / 2; const mid = Math.max(m * 0.45, m - 64);
   const spear = 117 * k / 2; const boxes = { left: [mid - spear, mid + spear], right: [vw - mid - spear, vw - mid + spear] };
   const imgs = { left: [mid - 214 * k, mid - 214 * k + cw], right: [vw - mid + 204 * k - cw, vw - mid + 204 * k] };
   out.corners = { T: ch.T, tip: Math.round(ch.T + 1175 * k), spearL: boxes.left.map(Math.round), spearR: boxes.right.map(Math.round), imgL: imgs.left.map(Math.round), imgR: imgs.right.map(Math.round) };
   if (ch.T > 0) out.issues.push(`corner top visible at ${ch.T} (should start above the page)`);
   for (const [k2, [L, R]] of Object.entries(boxes)) {
    if (L < 0 || R > vw) out.issues.push(`corner spear ${k2} outside viewport ${Math.round(L)}..${Math.round(R)}`);
    if (R > fr.left - 12 && L < fr.right + 12) out.issues.push(`corner spear ${k2} overlaps frame incl. 12-px outset ${Math.round(L)}..${Math.round(R)} vs ${Math.round(fr.left)}..${Math.round(fr.right)}`); }
   const logo = document.querySelector('.pageHeaderLogo .pageHeaderLogoLarge, .pageHeaderLogo img');
   if (logo) { const q = logo.getBoundingClientRect(); out.corners.logo = [q.left, q.right].map(Math.round);
    if (imgs.left[1] > q.left || imgs.right[0] < q.right) out.issues.push(`corner image reaches logo ${Math.round(imgs.left[1])}/${Math.round(imgs.right[0])} vs ${Math.round(q.left)}..${Math.round(q.right)}`); } }
  const bnd = document.querySelector('.pageHeaderPanel > .layoutBoundary'); const cap = bnd && pr(bnd, '::after'); if (cap) { out.caps = cap; if (cap.L < 0 || cap.R > vw) out.issues.push(`caps outside viewport ${cap.L}..${cap.R}`); }
  // Kappen vs. Menülinks/Suchfeld: alles zwischen den Fugen (62 px von außen)
  const SEAM = 62; const vis = (e) => e && e.getBoundingClientRect().width > 0 && getComputedStyle(e).display !== 'none';
  const items = [...document.querySelectorAll('.mainMenu .boxMenu > li > a, .userPanel > ul > li > a')].filter(vis);
  const search = document.querySelector('#pageHeaderSearch'); const searchInline = vis(search) && !document.querySelector('.pageHeader.searchBarOpen');
  if (cap) { for (const e of items.concat(searchInline ? [search] : [])) { const q = e.getBoundingClientRect(); if (q.left < cap.L + SEAM || q.right > cap.R - SEAM) out.issues.push(`item under cap: ${(e.innerText || e.id).trim().slice(0, 12)} ${Math.round(q.left)}..${Math.round(q.right)}`); } }
  if (searchInline) { const q = search.getBoundingClientRect(); const pb = document.querySelector('.pageHeaderPanel').getBoundingClientRect(); out.search = [q.left, q.top + scrollY, q.width, q.height].map(Math.round);
   if (q.top < pb.top + 6 || q.bottom > pb.bottom - 6) out.issues.push(`search field over rails ${Math.round(q.top)}..${Math.round(q.bottom)} vs bar ${Math.round(pb.top)}..${Math.round(pb.bottom)}`);
   for (const e of items) { const r2 = e.getBoundingClientRect(); if (r2.left < q.right && r2.right > q.left && r2.top < q.bottom && r2.bottom > q.top) out.issues.push(`search overlaps ${(e.innerText || '').trim().slice(0, 12)}`); } }
  // Banner (8a-6): Rahmen mit Eckverzierungen statt separater Ornamente – Pseudo-Elemente dürfen keine Ornamente mehr
  // tragen; Rahmen inkl. Überstand (border-image-outset) im Viewport
  const hero = document.querySelector('.box.loHero');
  if (hero) { const hs = getComputedStyle(hero); const o = parseFloat(hs.borderImageOutset) || 0; const q = hero.getBoundingClientRect();
   out.hero = { L: Math.round(q.left - o), R: Math.round(q.right + o), outset: o, source: /sidebar-frame-9slice/.test(hs.borderImageSource) };
   if (!out.hero.source) out.issues.push('hero frame is not sidebar-frame-9slice');
   if (q.left - o < 0 || q.right + o > vw) out.issues.push(`hero frame outside viewport ${out.hero.L}..${out.hero.R}`);
   for (const pe of ['::before', '::after']) { const ps = getComputedStyle(hero, pe); if (ps.content !== 'none' && ps.backgroundImage !== 'none') out.issues.push(`hero ${pe} still carries an image`); } }
  { const fs = getComputedStyle(frame); out.frame = { source: /sidebar-frame-9slice/.test(fs.borderImageSource), outset: fs.borderImageOutset, clippedX: fr.left - (parseFloat(fs.borderImageOutset) || 0) < 0 }; }
  // Phase 8a-5: Footer-Szene und Zierleiste (ab 1025 px). Linie des Footer-Hintergrunds (Mitte bei 150/2172 der Breite)
  // muss auf der Mitte des 12-px-Rahmens des vorangehenden Elements liegen (6 px über dessen Unterkante, ±1,5 px); die
  // Zierleiste (::after des vorangehenden Elements) mittig und ohne Überschneidung mit Text; Footer-Links per
  // elementFromPoint erreichbar (0.6.13: Footer mit z-index −1 lag unter .pageContainer; die Szene liegt jetzt in ::before).
  const foot = document.querySelector('.pageFooter'); const prev = foot && foot.previousElementSibling;
  if (foot && prev && getComputedStyle(foot, '::before').backgroundImage.includes('footer-background')) {
   const fr2 = foot.getBoundingClientRect(); const lineY = fr2.top + fr2.width * 150 / 2172 + scrollY; const edgeY = prev.getBoundingClientRect().bottom - 6 + scrollY;
   out.footerLine = { lineY: Math.round(lineY * 10) / 10, edgeY: Math.round(edgeY * 10) / 10, prev: prev.className.split(' ')[0] };
   if (Math.abs(lineY - edgeY) > 1.5) out.issues.push(`footer line ${lineY.toFixed(1)} not on frame edge ${edgeY.toFixed(1)}`);
   const bar = pr(prev, '::after');
   if (bar) { out.footerBar = bar; const mid = (bar.L + bar.R) / 2; if (Math.abs(mid - vw / 2) > 1) out.issues.push(`footer bar not centred: ${mid}`);
    const tw = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT); let n; while ((n = tw.nextNode())) { if (!n.textContent.trim()) continue; const el = n.parentElement; if (!el || el.closest('script,style,noscript')) continue; const rg = document.createRange(); rg.selectNodeContents(n);
     for (const q of rg.getClientRects()) { if (!q.width) continue; const t = q.top + scrollY, b2 = q.bottom + scrollY; if (q.left < bar.R && q.right > bar.L && t < bar.B && b2 > bar.T && getComputedStyle(el).visibility !== 'hidden') out.issues.push(`footer bar overlaps text "${n.textContent.trim().slice(0, 20)}"`); } } }
   for (const a of foot.querySelectorAll('a')) { const q = a.getBoundingClientRect(); if (!q.width) continue; const cx = q.left + q.width / 2, cy = q.top + q.height / 2; if (cy < 0 || cy > innerHeight) { a.scrollIntoView({ block: 'center' }); }
    const q2 = a.getBoundingClientRect(); const hit = document.elementFromPoint(q2.left + q2.width / 2, q2.top + q2.height / 2); if (!hit || !(hit === a || a.contains(hit))) out.issues.push(`footer link not clickable: ${a.textContent.trim().slice(0, 20)}`); }
   // 0.6.19 gefunden (Avatar-Test, Profileditor „Absenden“): Der nach oben gezogene Footer überdeckte den unteren Teil
   // des vorangehenden Elements und fing dort Klicks ab (Überlappung 82/105/139 px bei 1100/1440/1920 px). Stichproben im
   // Überlappungsbereich: elementFromPoint darf nicht im Footer landen.
   { const pq = prev.getBoundingClientRect(), fq = foot.getBoundingClientRect(); const top = fq.top + scrollY, bottom = pq.bottom + scrollY;
    out.footerOverlap = Math.round(bottom - top); let blocked = 0;
    if (bottom > top) { scrollTo(0, Math.max(0, top - innerHeight / 2));
     for (let y = top + 2; y < bottom - 1; y += Math.max(4, (bottom - top) / 6)) for (const fx of [0.1, 0.3, 0.5, 0.7, 0.9]) {
      const h = document.elementFromPoint(pq.left + pq.width * fx, y - scrollY); if (h && (h === foot || foot.contains(h))) blocked++; } }
    if (blocked) out.issues.push(`footer covers ${blocked} sample points of ${prev.className.split(' ')[0]} (overlap ${out.footerOverlap} px)`); }
   scrollTo(0, 0); }
  // Titelschilder der Seitenleisten-Boxen: Text abgeschnitten (Ellipse) als Hinweis
  out.plates = [...document.querySelectorAll('.boxesSidebarLeft .boxTitle, .boxesSidebarRight .boxTitle')].filter((e) => e.offsetWidth).map((e) => ({ t: e.textContent.trim().slice(0, 24), cut: e.scrollWidth > e.clientWidth }));
  for (const pl of out.plates) if (pl.cut) out.issues.push(`sidebar title truncated: ${pl.t}`);
  out.sw = document.documentElement.scrollWidth; out.vw = vw; if (out.sw > vw) out.issues.push('horizontal overflow');
  return out; });
 if (r.issues.length) bad++;
 console.log(w, JSON.stringify(r));
 await c.close(); }
console.log('viewports with issues:', bad); await b.close(); process.exit(bad ? 1 : 0); })();
