'use strict';
// Responsive-Prüfung (Phase 7, nur lesend): je Seite und Viewport Messwerte des Layouts und Befunde.
//   node scripts/testenv/check-responsive.cjs [baseUrl] [screenshotDir]
// LO_PAGES="name=/pfad,…", LO_VIEWPORTS="2560x1440,…" wie check-frontend.cjs; LO_LOGIN=1 (eine Anmeldung je
// Viewport über acp-login.cjs) oder LO_STORAGE_STATE=<datei> (vorhandene Sitzung, wird nur gelesen).
// Gemessen: horizontales Scrollen und Elemente, die über den Viewport ragen; Höhe des Kopfbereichs (Desktop:
// .pageHeaderFacade, ≤ 1024 px: dekorativer Kopf .pageHeaderContainer::before) und Navigation; Logobreite;
// Rahmenbreite der Inhaltsfläche; Gutter; Seitenleiste neben/unter dem Inhalt; Hintergrund fixiert ja/nein;
// Dekorationen (.loDecoration sowie Eckornamente ::before/::after der Inhaltsfläche) im Viewport, ohne
// Interaktion und ohne Überdeckung der Inhaltsbox; abgeschnittene Texte
// (text-overflow: ellipsis mit scrollWidth > clientWidth); kleinste Schriftgröße sichtbarer Texte;
// Bedienelemente in Kopf/Navigation unter 24 × 24 px (WCAG 2.2, 2.5.8).
// Befunde (Exit 1): Overflow, überstehende Elemente, Dekoration über Inhalt/Bedienelementen, Schrift < 12 px,
// Schaltflächen teilweise außerhalb des sichtbaren Bereichs eines Scroll-/Clip-Containers (seit v0.6.3).
// Abgeschnittene Texte und kleine Ziele werden berichtet, sind aber kein Abbruchgrund (oft Core-Verhalten).
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const { acpLogin } = require('./acp-login.cjs');

const BASE = (process.argv[2] || 'http://localhost').replace(/\/$/, '');
const SHOTS = process.argv[3] || '';
const PAGES = (process.env.LO_PAGES || 'dashboard=/,members=/index.php?members-list/,login=/index.php?login/')
  .split(',').map((e) => { const i = e.indexOf('='); return [e.slice(0, i), e.slice(i + 1)]; });
const VIEWPORTS = (process.env.LO_VIEWPORTS || '2560x1440,1920x1080,1440x900,1280x800,1024x768,768x1024,390x844,360x780')
  .split(',').map((v) => v.split('x').map(Number));

(async () => {
  const browser = await chromium.launch();
  let problems = 0;
  if (SHOTS) fs.mkdirSync(SHOTS, { recursive: true });
  for (const [w, h] of VIEWPORTS) {
    const context = await browser.newContext({
      viewport: { width: w, height: h }, deviceScaleFactor: 1,
      ...(process.env.LO_STORAGE_STATE ? { storageState: process.env.LO_STORAGE_STATE } : {}),
    });
    if (process.env.LO_LOGIN === '1') { const lp = await context.newPage(); await acpLogin(lp, BASE); await lp.close(); }
    for (const [name, url] of PAGES) {
      const page = await context.newPage();
      const errors = [];
      page.on('pageerror', (e) => errors.push(e.message));
      await page.goto(BASE + url, { waitUntil: 'networkidle' });
      await page.evaluate(() => document.fonts.ready);
      await page.mouse.move(0, 0);
      await page.waitForTimeout(300);
      const m = await page.evaluate(() => {
        const vw = document.documentElement.clientWidth;
        const q = (s) => document.querySelector(s);
        const box = (e) => (e ? e.getBoundingClientRect() : null);
        // unsichtbar auch bei Deckkraft 0 eines Vorfahren (Core discussionList: Optionsmenü ohne Hover opacity: 0 und
        // auf Breite 0 geschoben – ragt unsichtbar über den Rand, Befund Konversationsliste 390 px)
        const transparent = (e) => { for (let a = e; a && a.nodeType === 1; a = a.parentElement) if (getComputedStyle(a).opacity === '0') return true; return false; };
        const visible = (e) => { const s = getComputedStyle(e); const r = e.getBoundingClientRect(); return s.display !== 'none' && s.visibility !== 'hidden' && r.width > 0 && r.height > 0 && !transparent(e); };
        // Elemente, die rechts über den Viewport ragen und nicht in einem eigenen Scroll-/Clip-Container liegen
        const clipped = (e) => { for (let p = e.parentElement; p && p !== document.body; p = p.parentElement) { const s = getComputedStyle(p); if (/(auto|scroll|hidden|clip)/.test(s.overflowX)) return true; } return false; };
        const offenders = [];
        for (const e of document.body.querySelectorAll('*')) {
          if (offenders.length >= 5) break;
          const r = e.getBoundingClientRect();
          // ganz links außerhalb liegende Elemente sind die übliche Technik für visuell versteckte Felder (kein Scrollen)
          if (r.width && (r.right > vw + 1 || (r.left < -1 && r.right > 0)) && visible(e) && getComputedStyle(e).position !== 'fixed' && !clipped(e)) {
            offenders.push(`${e.tagName.toLowerCase()}${e.id ? '#' + e.id : ''}.${String(e.className).trim().split(/\s+/).slice(0, 2).join('.')} [${Math.round(r.left)}…${Math.round(r.right)}]`);
          }
        }
        const facade = q('.pageHeaderFacade');
        const before = q('.pageHeaderContainer') ? getComputedStyle(q('.pageHeaderContainer'), '::before') : null;
        const decoHeader = before && before.content !== 'none' && before.display !== 'none' ? parseFloat(before.height) : 0;
        const logo = [...document.querySelectorAll('.pageHeaderLogo img')].find(visible);
        const frame = q('.main > .layoutBoundary');
        const fs_ = frame ? getComputedStyle(frame) : null;
        const content = q('.main .content');
        const sidebar = [...document.querySelectorAll('.main .sidebar')].find(visible);
        const cb = box(content), sb = box(sidebar);
        // Dekorationen (Phase 7): dürfen weder Inhaltsfläche noch Bedienelemente überdecken
        const decoIssues = [];
        const decos = [...document.querySelectorAll('.loDecoration')].filter(visible);
        const mainBox = box(frame);
        // Eckornamente als Pseudo-Elemente (_decorations.scss): Box aus den berechneten Werten relativ zur
        // Padding-Box der Fläche; geprüft werden Viewport, pointer-events und der Abstand zur Inhaltsbox
        // (Fläche minus Rahmen minus Innenabstand). Das Motiv ist L-förmig: Die Box selbst ragt über die
        // Inhaltsbox; maßgeblich ist, wie tief das Motiv hinter beide Außenkanten reicht (≤ Rahmen + Innenabstand).
        const ornaments = [];
        const frames = [...document.querySelectorAll('.main > .layoutBoundary')];
        frames.forEach((f, i) => ['::before', '::after'].forEach((pe) => {
          const ps = getComputedStyle(f, pe);
          if (ps.content === 'none' || ps.display === 'none' || ps.position !== 'absolute') return;
          const fr = f.getBoundingClientRect(), fs2 = getComputedStyle(f);
          const bl = parseFloat(fs2.borderLeftWidth), bt = parseFloat(fs2.borderTopWidth), br = parseFloat(fs2.borderRightWidth), bb = parseFloat(fs2.borderBottomWidth);
          const pad = { l: bl + parseFloat(fs2.paddingLeft), t: bt + parseFloat(fs2.paddingTop), r: br + parseFloat(fs2.paddingRight), b: bb + parseFloat(fs2.paddingBottom) };
          const left = fr.left + bl + parseFloat(ps.left), right = fr.right - br - parseFloat(ps.right);
          const h = parseFloat(ps.height);
          // ::before = obere Ecken (top), ::after = untere Ecken (bottom); getComputedStyle liefert für beide
          // Seiten aufgelöste Werte, daher nach Pseudo-Element unterscheiden
          const upper = pe === '::before';
          const top = upper ? fr.top + bt + parseFloat(ps.top) : fr.bottom - bb - parseFloat(ps.bottom) - h;
          const size = parseFloat(ps.backgroundSize);
          // Überstand über die Außenkante der Fläche (links/rechts und oben bzw. unten)
          const outX = Math.max(fr.left - left, right - fr.right);
          const outY = upper ? fr.top - top : top + h - fr.bottom;
          const o = { frame: i, pe, depth: Math.ceil(size * 0.3) - Math.min(outX, outY), left: Math.round(left), right: Math.round(right), top: Math.round(top), h, size, outX, outY, pointerEvents: ps.pointerEvents, bg: (ps.backgroundImage.match(/url\(/g) || []).length };
          if (ps.pointerEvents !== 'none') decoIssues.push(`ornament ${pe} pointer-events not none`);
          if (left < 0 || right > vw) decoIssues.push(`ornament ${pe} outside viewport [${Math.round(left)}…${Math.round(right)}]`);
          // Motivtiefe hinter beiden Außenkanten: deckende Pixel reichen höchstens 30 % der Kantenlänge weit
          // (Alphakanal von corner-top-right.webp, gemessen für 48–96 px: 14/17/19/22/24/29 px) minus Überstand
          const depth = Math.ceil(size * 0.3) - Math.min(outX, outY);
          const room = Math.min(pad.l, pad.r, upper ? pad.t : pad.b); // Rahmen + Innenabstand an den betroffenen Kanten
          if (depth > room) decoIssues.push(`ornament ${pe} reaches content box (${depth}px > ${room}px)`);
          if (outX !== outY) decoIssues.push(`ornament ${pe} offset not symmetric (${outX}/${outY})`);
          ornaments.push(o);
        }));
        decos.forEach((d) => {
          const r = d.getBoundingClientRect();
          if (getComputedStyle(d).pointerEvents !== 'none') decoIssues.push('pointer-events not none');
          if (mainBox && r.left < mainBox.right && r.right > mainBox.left && r.top < mainBox.bottom && r.bottom > mainBox.top) decoIssues.push('overlaps content frame');
          if (r.left < 0 || r.right > vw) decoIssues.push('outside viewport');
        });
        // abgeschnittene Texte (Ellipsis)
        const truncated = [];
        for (const e of document.querySelectorAll('.main *')) {
          const s = getComputedStyle(e);
          if (s.textOverflow === 'ellipsis' && e.scrollWidth > e.clientWidth + 1 && visible(e) && e.textContent.trim()) {
            truncated.push(`${e.tagName.toLowerCase()}.${String(e.className).trim().split(/\s+/).slice(0, 2).join('.')}`);
          }
        }
        // Schaltflächen, die in einem Scroll-/Clip-Container teilweise außerhalb seines sichtbaren Bereichs liegen
        // (v0.6.3: Core-Interaktionsleiste scrollte seitlich, letzte Schaltfläche bei 430 px abgeschnitten – vom
        // Overflow-Test oben nicht erfasst, weil er Scroll-Container ausnimmt)
        const clippedButtons = [];
        for (const e of document.querySelectorAll('input[type=button],input[type=reset],input[type=submit],.button,a.button')) {
          if (!visible(e) || !e.checkVisibility({ contentVisibilityAuto: true }) || e.closest('.pageAction')) continue;
          const r = e.getBoundingClientRect();
          if (r.width < 2) continue;
          for (let x = e.parentElement; x && x !== document.body; x = x.parentElement) {
            const s = getComputedStyle(x);
            if (s.display === 'contents' || (s.overflowX === 'visible' && s.overflowY === 'visible')) continue;
            const c = x.getBoundingClientRect();
            const l = c.left + x.clientLeft, rt = l + x.clientWidth, t = c.top + x.clientTop, b = t + x.clientHeight;
            if (r.left < l - 1 || r.right > rt + 1 || (s.overflowY !== 'visible' && (r.top < t - 1 || r.bottom > b + 1))) {
              clippedButtons.push(`${(e.innerText || e.value || e.getAttribute('aria-label') || '').trim().slice(0, 24)} in ${x.tagName.toLowerCase()}.${String(x.className).trim().split(/\s+/)[0] || ''}`);
            }
          }
        }
        // kleinste Schrift sichtbarer Texte (Elemente mit eigenem Textknoten)
        let minFont = 99, minFontEl = '';
        for (const e of document.body.querySelectorAll('*')) {
          if (![...e.childNodes].some((n) => n.nodeType === 3 && n.textContent.trim()) || !visible(e)) continue;
          if (e.closest('.invisible, .screen-reader-text, [aria-hidden="true"]')) continue;
          const f = parseFloat(getComputedStyle(e).fontSize);
          if (f < minFont) { minFont = f; minFontEl = `${e.tagName.toLowerCase()}.${String(e.className).trim().split(/\s+/)[0] || ''}`; }
        }
        // kleine Ziele in Kopf/Navigation
        const small = [...document.querySelectorAll('.pageHeader a, .pageHeader button')].filter(visible)
          .filter((e) => { const r = e.getBoundingClientRect(); return r.width > 1 && r.height > 1 && (r.width < 24 || r.height < 24); })
          .map((e) => `${e.tagName.toLowerCase()}.${String(e.className).trim().split(/\s+/)[0] || ''} ${Math.round(e.getBoundingClientRect().width)}×${Math.round(e.getBoundingClientRect().height)}`);
        return {
          overflowX: document.documentElement.scrollWidth - vw,
          offenders,
          headerH: facade && visible(facade) ? Math.round(box(facade).height) : 0,
          decoHeaderH: decoHeader,
          navH: q('.mainMenu') && visible(q('.mainMenu')) ? Math.round(box(q('.mainMenu')).height) : 0,
          logoW: logo ? Math.round(box(logo).width) : 0,
          frameW: fs_ ? fs_.borderLeftWidth : null,
          framePad: fs_ ? fs_.paddingLeft : null,
          contentW: cb ? Math.round(cb.width) : 0,
          sidebar: sb ? ((sb.left >= cb.right - 1 || sb.right <= cb.left + 1) ? 'beside' : (sb.top >= cb.bottom - 1 ? 'below' : 'above')) + ` ${Math.round(sb.width)}px` : 'none',
          bgAttachment: getComputedStyle(document.body).backgroundAttachment,
          decorations: decos.length, ornaments: ornaments.map((o) => `${o.frame}${o.pe} ${o.left}…${o.right} y${o.top} out${o.outX}/${o.outY} depth${o.depth}`), decoIssues,
          truncated: [...new Set(truncated)].slice(0, 6), truncatedCount: truncated.length,
          minFont, minFontEl, smallTargets: small.slice(0, 6), clippedButtons,
        };
      });
      const issues = [];
      if (m.overflowX > 0) issues.push(`horizontal overflow ${m.overflowX}px`);
      if (m.offenders.length) issues.push('elements beyond viewport: ' + m.offenders.join(', '));
      if (m.decoIssues.length) issues.push('decoration: ' + [...new Set(m.decoIssues)].join(', '));
      if (m.minFont < 12) issues.push(`font below 12px: ${m.minFont}px (${m.minFontEl})`);
      if (m.clippedButtons.length) issues.push('buttons clipped by scroll/clip container: ' + [...new Set(m.clippedButtons)].join(', '));
      errors.forEach((e) => issues.push('pageerror: ' + e));
      problems += issues.length;
      console.log(JSON.stringify({ viewport: `${w}x${h}`, page: name, ...m, issues }));
      if (SHOTS) await page.screenshot({ path: path.join(SHOTS, `${name}-${w}.png`), fullPage: true });
      await page.close();
    }
    await context.close();
  }
  await browser.close();
  console.log(`problems: ${problems}`);
  process.exit(problems ? 1 : 0);
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
