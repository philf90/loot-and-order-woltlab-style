'use strict';
// Misst den tatsächlichen Textkontrast im Rendering (WCAG 2.x): je Textelement wird die Textfarbe gegen die
// Hintergrundpixel unter dem Text gemessen (Text vorher transparent geschaltet, Screenshot, 99. Perzentil des
// ungünstigsten Pixels). Erfasst Texturen, Verläufe und Schatten, die eine reine Farbwertprüfung nicht sieht;
// Farb-Alpha und die Deckkraft (opacity) des Elements und seiner Vorfahren werden mit dem Pixel darunter verrechnet.
//   node scripts/testenv/measure-contrast.cjs <baseUrl> <selectors> [css]
// <selectors> kommagetrennt, z. B. ".wbbBoardNode__title a,.wbbBoardNode__description"; optional [css] wie
// preview-css.cjs (neu gebautes individualScss vor der Installation). LO_PAGES/LO_VIEWPORTS/LO_LOGIN wie dort.
// Ausgabe: je Selektor schlechtester Wert; Exit 1, wenn ein Wert < 4,5 : 1 liegt (LO_MIN_RATIO überschreibt).
const fs = require('fs');
const path = require('path');
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');

const [baseArg, selArg, cssFile] = process.argv.slice(2);
if (!baseArg || !selArg) { console.error('usage: measure-contrast.cjs <baseUrl> <selectors> [css]'); process.exit(2); }
const BASE = baseArg.replace(/\/$/, '');
const SELECTORS = selArg.split(',').map((s) => s.trim()).filter(Boolean);
const PAGES = (process.env.LO_PAGES || 'dashboard=/').split(',').map((p) => p.split('='));
const VIEWPORTS = (process.env.LO_VIEWPORTS || '1440x900').split(',').map((v) => v.split('x').map(Number));
const MIN = Number(process.env.LO_MIN_RATIO || 4.5);
const STAGE_IMAGES = path.resolve(__dirname, '../../build/stage/images');

function lum([r, g, b]) {
  const f = (v) => { v /= 255; return v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4; };
  return 0.2126 * f(r) + 0.7152 * f(g) + 0.0722 * f(b);
}

(async () => {
  const css = cssFile ? fs.readFileSync(cssFile, 'utf8') : null;
  const browser = await chromium.launch();
  const worst = {};
  for (const [w, h] of VIEWPORTS) {
    const context = await browser.newContext({ viewport: { width: w, height: h } });
    if (css) {
      await context.route(/\/images\/style-\d+\/(.+)$/, (route) => {
        const rel = decodeURIComponent(new URL(route.request().url()).pathname.replace(/^.*\/images\/style-\d+\//, ''));
        const local = path.join(STAGE_IMAGES, rel);
        if (local.startsWith(STAGE_IMAGES) && fs.existsSync(local)) return route.fulfill({ status: 200, body: fs.readFileSync(local) });
        return route.continue();
      });
    }
    if (process.env.LO_LOGIN === '1') { const lp = await context.newPage(); await acpLogin(lp, BASE); await lp.close(); }
    for (const [name, p] of PAGES) {
      const page = await context.newPage();
      await page.goto(BASE + p);
      await page.waitForLoadState('networkidle');
      if (css) {
        const id = await page.evaluate(() => { const l = [...document.querySelectorAll('link[rel=stylesheet]')].map((e) => e.href).find((x) => /style-\d+\.css/.test(x)); return l ? l.match(/style-(\d+)\.css/)[1] : null; });
        await page.addStyleTag({ content: css.replace(/\.\.\/images\/style-0\//g, `${BASE}/images/style-${id}/`).replace(/\.\.\/font\//g, `${BASE}/font/`) });
      }
      await page.mouse.move(0, 0);
      await page.waitForTimeout(400);
      const items = await page.evaluate((sels) => {
        const out = [];
        sels.forEach((sel) => document.querySelectorAll(sel).forEach((e) => {
          // nur Elemente mit eigenem Text (z. B. nicht den Avatar-Link, der nur ein Bild enthält)
          // Custom Elements (z. B. woltlab-core-date-time) rendern ihren Text im Shadow DOM: eigene Box verwenden
          const custom = e.tagName.includes('-');
          if (!custom && ![...e.childNodes].some((n) => n.nodeType === 3 && n.textContent.trim())) return;
          const r = document.createRange(); r.selectNodeContents(e);
          const t = custom ? e.getBoundingClientRect() : r.getBoundingClientRect();
          // Textbox auf die sichtbare Box des Elements beschneiden (gekürzter Text mit overflow: hidden)
          const eb = e.getBoundingClientRect();
          const left = Math.max(t.left, eb.left), top = Math.max(t.top, eb.top);
          const b = { left, top, width: Math.min(t.right, eb.right) - left, height: Math.min(t.bottom, eb.bottom) - top };
          if (b.width < 2 || b.height < 2 || getComputedStyle(e).visibility === 'hidden') return;
          const m = getComputedStyle(e).color.match(/\d+(\.\d+)?/g).map(Number);
          // Deckkraft des Elements und aller Vorfahren (z. B. Core: .messageSignature { opacity: .6 }) wirkt auf die
          // Textfarbe; sie wird unten mit dem gemessenen Hintergrundpixel verrechnet
          let opacity = 1;
          for (let n = e; n && n.nodeType === 1; n = n.parentElement) opacity *= Number(getComputedStyle(n).opacity);
          out.push({ sel, color: m.slice(0, 3), alpha: (m[3] ?? 1) * opacity, x: b.left + scrollX, y: b.top + scrollY, w: b.width, h: b.height });
        }));
        return out;
      }, SELECTORS);
      await page.addStyleTag({ content: SELECTORS.map((s) => `${s}, ${s} *`).join(',') + '{ color: transparent !important; text-shadow: none !important; text-decoration-color: transparent !important; }' });
      await page.waitForTimeout(200);
      const png = await page.screenshot({ fullPage: true, type: 'png' });
      // PNG über Playwright selbst dekodieren: Bild in eine Canvas-Seite laden
      const pix = await (async () => {
        const cp = await context.newPage();
        await cp.setContent('<canvas id="c"></canvas>');
        const data = await cp.evaluate(async ({ b64, boxes }) => {
          const img = new Image(); img.src = 'data:image/png;base64,' + b64; await img.decode();
          const c = document.getElementById('c'); c.width = img.width; c.height = img.height;
          const ctx = c.getContext('2d'); ctx.drawImage(img, 0, 0);
          return boxes.map((bx) => { const d = ctx.getImageData(Math.max(0, Math.round(bx.x)), Math.max(0, Math.round(bx.y)), Math.max(1, Math.round(bx.w)), Math.max(1, Math.round(bx.h))).data; const px = []; for (let i = 0; i < d.length; i += 16) px.push([d[i], d[i + 1], d[i + 2]]); return px; });
        }, { b64: png.toString('base64'), boxes: items });
        await cp.close();
        return data;
      })();
      items.forEach((it, i) => {
        // effektive Textfarbe bei Transparenz (Farb-Alpha × Deckkraft): Mischung mit dem Pixel darunter
        const ratios = pix[i].map((p) => {
          const lt = lum(it.alpha < 1 ? it.color.map((c, k) => it.alpha * c + (1 - it.alpha) * p[k]) : it.color);
          const lb = lum(p);
          return (Math.max(lt, lb) + 0.05) / (Math.min(lt, lb) + 0.05);
        }).sort((a, b) => a - b);
        if (!ratios.length) return;
        const r = ratios[Math.floor(ratios.length * 0.01)];
        const key = it.sel;
        if (!worst[key] || r < worst[key].ratio) worst[key] = { ratio: Math.round(r * 100) / 100, page: name, viewport: w, color: it.color.join(','), alpha: Math.round(it.alpha * 100) / 100 };
      });
      await page.close();
    }
    await context.close();
  }
  await browser.close();
  let fail = 0;
  for (const s of SELECTORS) {
    const v = worst[s];
    if (!v) { console.log(`n/a    ${s} (nicht gefunden)`); continue; }
    const ok = v.ratio >= MIN; if (!ok) fail++;
    console.log(`${ok ? 'ok  ' : 'FAIL'}  ${v.ratio.toFixed(2).padStart(5)}  ${s}  (rgb ${v.color}${v.alpha < 1 ? ' a=' + v.alpha : ''}, ${v.page}@${v.viewport})`);
  }
  console.log(`${SELECTORS.length} selectors, ${fail} below ${MIN}`);
  process.exit(fail ? 1 : 0);
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
