'use strict';
// QS-Suite (Phase 8b, docs/qa-suite.md): Seiten × Viewports, nur lesend (GET; Aktionen öffnen Menü, Suche, Dialog).
//   node scripts/testenv/qa-suite.cjs <baseUrl> [screenshotDir]
// Je Seite und Viewport (jeweils frisch geladen):
//   - HTTP-Status der Seite, HTTP-Fehler ≥ 400 aller Antworten, Konsolen- und Seitenfehler
//   - Netzwerk: keine Requests an fremde Hosts, nie etwas aus /reference/ (Entwurfsvorlagen, nicht Teil des Stils)
//   - horizontales Scrollen (scrollWidth > clientWidth)
//   - axe-core (lokal aus tests/qa/node_modules, kein CDN): WCAG 2.0/2.1/2.2 A und AA; Verstöße mit Regel, Gewicht,
//     Anzahl, ersten Zielen (bei color-contrast mit gemessenem Verhältnis); „incomplete“ nur gezählt
//   - Tastatur (Viewports aus LO_FOCUS_VIEWPORTS): LO_TAB_STEPS Tab-Schritte ab Seitenanfang; je Stopp sichtbar?
//     sichtbare Änderung beim Fokus (Vergleich mit demselben Element nach dem nächsten Tab)? verdeckt (elementFromPoint,
//     WCAG 2.4.11)? Rücksprünge der Reihenfolge nach oben (> 200 px) werden gezählt und ausgegeben (Sichtprüfung)
//   - optional Screenshot (ganze Seite, deviceScaleFactor 1)
// Seiten: LO_PAGES="name=/pfad[|aktion],…" (Vorgabe siehe DEFAULT_PAGES). Aktionen:
//   menu   – mobiles Hauptmenü öffnen (nur ≤ 1024 px, .pageHeaderMenuMobile)
//   search – Suche öffnen (< 1280 px #pageHeaderSearchMobile, sonst Feld #pageHeaderSearchInput fokussieren)
//   filter – Filterdialog einer Listenansicht öffnen (button[id$="_filterButton"] → woltlab-core-dialog); zusätzlich
//            Fokusfalle: 15 Tab-Schritte müssen im Dialog bleiben (Core: open steht am inneren <dialog>)
// Weitere Umgebungsvariablen: LO_VIEWPORTS (Vorgabe 1920x1080,1440x900,1024x768,768x1024,390x844), LO_STORAGE_STATE
// (vorhandene Sitzung, nur gelesen), LO_EXPECT_HTTP (RegExp für erwartete HTTP-Fehler, z. B. „403.*register“),
// LO_AXE=0 (ohne axe), LO_TAB_STEPS (Vorgabe 40), LO_TAB_WAIT (ms nach jedem Tab, Vorgabe 250), LO_FOCUS_VIEWPORTS (Vorgabe 1440,390), LO_AXE_IGNORE (Komma-Liste von
// Regeln, die nur gemeldet, aber nicht als Befund gezählt werden – Begründung gehört in docs/qa-suite.md),
// LO_BROWSER (chromium | firefox | webkit, Vorgabe chromium; Playwright-Browser, siehe docs/qa-suite.md §Browser),
// LO_LOCALE (Browsersprache, Vorgabe de-DE), LO_SYSTEM_FONTS=1 (Systemschrift „Inter“ nicht ausblenden, siehe
// tests/qa/fonts.conf), LO_FIREFOX_PROFILE (Profilvorlage mit Zertifikatsspeicher für Firefox hinter einem TLS-Proxy;
// je Viewport wird eine Kopie mit launchPersistentContext verwendet, TLS-Prüfung bleibt an).
// Ausgabe: JSON-Zeile je Seite/Viewport, am Ende Zusammenfassung; Exit 1 bei Befunden.
const playwright = require('playwright');
const fs = require('fs');
const path = require('path');
const BROWSER = process.env.LO_BROWSER || 'chromium';
if (!['chromium', 'firefox', 'webkit'].includes(BROWSER)) throw new Error(`LO_BROWSER: unbekannter Browser ${BROWSER}`);
// Sprache fest (Accept-Language): ohne Angabe lieferte WoltLab Chromium Deutsch, Firefox/WebKit Englisch (gemessen 2026-12-08)
const LOCALE = process.env.LO_LOCALE || 'de-DE';
if (process.env.LO_SYSTEM_FONTS !== '1' && !process.env.FONTCONFIG_FILE) process.env.FONTCONFIG_FILE = path.join(__dirname, '../../tests/qa/fonts.conf');
const FF_PROFILE = BROWSER === 'firefox' ? process.env.LO_FIREFOX_PROFILE || '' : '';

const BASE = (process.argv[2] || 'http://localhost').replace(/\/$/, '');
const SHOTS = process.argv[3] || '';
const AXE = path.join(__dirname, '../../tests/qa/node_modules/axe-core/axe.min.js');
const DEFAULT_PAGES = [
  ['dashboard', '/'],
  ['members', '/index.php?members-list/'],
  ['members-filter', '/index.php?members-list/|filter'],
  ['search', '/index.php?search/'],
  ['search-open', '/|search'],
  ['menu-open', '/|menu'],
  ['login', '/index.php?login/'],
  ['register', '/index.php?register/'],
];
const parseList = (v, d) => (v ? v.split(',').map((s) => s.trim()).filter(Boolean) : d);
const PAGES = process.env.LO_PAGES
  ? parseList(process.env.LO_PAGES).map((e) => { const i = e.indexOf('='); return [e.slice(0, i), e.slice(i + 1)]; })
  : DEFAULT_PAGES;
const VIEWPORTS = parseList(process.env.LO_VIEWPORTS, ['1920x1080', '1440x900', '1024x768', '768x1024', '390x844']).map((v) => v.split('x').map(Number));
const FOCUS_VW = parseList(process.env.LO_FOCUS_VIEWPORTS, ['1440', '390']).map(Number);
const TAB_STEPS = Number(process.env.LO_TAB_STEPS || 40);
const TAB_WAIT = Number(process.env.LO_TAB_WAIT || 250);
const EXPECT_HTTP = process.env.LO_EXPECT_HTTP ? new RegExp(process.env.LO_EXPECT_HTTP) : null;
const AXE_IGNORE = new Set(parseList(process.env.LO_AXE_IGNORE, []));
const USE_AXE = process.env.LO_AXE !== '0';
// Einordnung von axe-Knoten, die der Stil (nur CSS, ohne Templates) nicht verursacht und nicht beheben kann. Ein Verstoß
// wird nur dann als Hinweis statt als Befund gezählt, wenn ALLE seine Knoten eingeordnet sind. Belege in
// docs/qa-suite.md §Einordnung:
//   markup – Regeln, die ausschließlich HTML-Attribute/Rollen auswerten (CSS hat keinen Einfluss)
//   core   – belegte Einzelfälle aus Core-/Forum-Markup oder -JavaScript (Selektor-Muster)
//   inline – target-size bei Links innerhalb einer Textzeile mit weiterem Text (WCAG 2.5.8 Ausnahme „Inline“: Größe
//            durch die Zeilenhöhe des umgebenden Texts begrenzt)
//   covered – target-size eines Ziels hinter dem geöffneten Mobilmenü (Aktion menu): nur wenn das Menü offen ist
//            (.pageHeaderMenuMobile aria-expanded="true"), das Ziel nicht im Menü liegt und an allen Prüfpunkten
//            (Raster 8 px) seines sichtbaren Teils im Fenster ein Element des Menüs (.pageMenuContainer) obenauf liegt –
//            das Ziel ist dann nicht erreichbar, solange das Menü offen ist (Fall 0.6.30: freier Streifen unterhalb der
//            Fensterkante, docs/qa-suite.md §Endlauf 0.6.30). Freigabe des Projektverantwortlichen 2026-12-08.
const MARKUP_RULES = ['aria-prohibited-attr'];
const CORE_PATTERNS = [
  // WoltLabSuite.Core.min.js erzeugt die Scroll-Schaltflächen schmaler Reitermenüs als <button> nur mit Icon
  ['button-name', '\\.tabMenuOverlay(Left|Right)\\b'],
  // Forum: Teilen-Knopf am Beitrag zeigt „#1“, aria-label „Teilen“; Core: Reaktionsübersicht zeigt die Anzahl,
  // aria-label „Reaktionen auflisten“
  ['label-content-name-mismatch', '\\.wsShareButton|\\.reactionSummary'],
  // Forum: Auswahl-Checkbox der Zwischenablage <label class="messageClipboardCheckbox"><input class="jsClipboardItem">
  // ohne Text (nur für Moderatoren)
  ['label', '\\.jsClipboardItem'],
];

async function runAction(page, action, w) {
  if (!action) return null;
  if (action === 'menu') {
    if (w > 1024) return 'skipped (desktop)';
    await page.click('.pageHeaderMenuMobile');
    await page.waitForFunction(() => document.querySelector('.pageHeaderMenuMobile')?.getAttribute('aria-expanded') === 'true');
    await page.waitForTimeout(400); // Einblendung
    return 'menu open';
  }
  if (action === 'search') {
    if (w < 1280) {
      await page.click('#pageHeaderSearchMobile');
      await page.waitForTimeout(400);
    } else await page.click('#pageHeaderSearchInput');
    const ok = await page.evaluate(() => document.activeElement?.id === 'pageHeaderSearchInput');
    return ok ? 'search open, input focused' : 'search open, input NOT focused';
  }
  if (action === 'filter') {
    await page.click('button[id$="_filterButton"]');
    await page.waitForSelector('woltlab-core-dialog dialog[open]', { state: 'visible' });
    await page.waitForLoadState('networkidle');
    await page.waitForTimeout(300);
    return 'dialog open';
  }
  throw new Error(`unknown action ${action}`);
}

// Tab-Reihenfolge ab dem aktuellen Zustand; within: CSS-Selektor, in dem der Fokus bleiben muss (Fokusfalle)
async function tabWalk(page, steps, within) {
  await page.evaluate(() => { window.__qa = []; });
  const stops = [];
  for (let i = 0; i < steps; i++) {
    await page.keyboard.press('Tab');
    // Übergänge des Core (z. B. .boxEditButton opacity 0.12 s) abwarten, sonst Zwischenstand gemessen
    await page.waitForTimeout(TAB_WAIT);
    const s = await page.evaluate((within) => {
      const el = document.activeElement;
      const style = (e) => { const c = getComputedStyle(e); return [c.outlineStyle, c.outlineWidth, c.outlineColor, c.outlineOffset, c.boxShadow, c.borderColor, c.backgroundColor, c.backgroundImage.slice(0, 80), c.color, c.textDecorationLine, c.opacity, c.visibility].join('|'); };
      // Stil des vorherigen Stopps jetzt ohne Fokus (für den Vergleich „sichtbare Änderung“)
      const prev = window.__qa[window.__qa.length - 1];
      if (prev) prev.blurred = style(prev.el);
      if (!el || el === document.body) return { body: true };
      // Firefox (Playwright, headless): am Ende der Tab-Reihenfolge bleibt der Fokus auf dem letzten Element stehen
      // (:focus-visible bleibt, gemessen 2026-12-08) – Ende des Durchlaufs; sonst würde dasselbe Element erneut gezählt
      // und mit sich selbst verglichen („keine sichtbare Änderung“). Den Stil ohne Fokus trägt der Nachlauf unten nach.
      if (prev && prev.el === el) return { leftDocument: true };
      // vollständiger Durchlauf: erster Stopp wieder erreicht (kurze Seiten) – hier aufhören
      if (window.__qa.length > 1 && window.__qa[0].el === el) return { cycle: true };
      const r = el.getBoundingClientRect();
      const cx = r.left + r.width / 2, cy = r.top + r.height / 2;
      const hit = cx >= 0 && cy >= 0 && cx < innerWidth && cy < innerHeight ? document.elementFromPoint(cx, cy) : null;
      const unrelated = hit && hit !== el && !el.contains(hit) && !hit.contains(el) && !(el.shadowRoot && el.shadowRoot.contains(hit));
      // Verdeckung nur durch sichtbar gemalte Ebenen: transparente „Stretched Links“ des Core (.userCard__link::before,
      // .mobileLinkShadow) liegen über der Karte/Zeile, verdecken den Fokusrahmen aber nicht (WCAG 2.4.11)
      const hs = hit && getComputedStyle(hit), hb = hit && getComputedStyle(hit, '::before');
      const alpha = (col) => { const m = /rgba?\(([^)]*)\)/.exec(col || ''); if (!m) return 1; const v = m[1].split(/[\s,/]+/).filter(Boolean); return v.length >= 4 ? Number(v[3]) : 1; };
      const paints = (c) => !!c && (alpha(c.backgroundColor) > 0 || c.backgroundImage !== 'none');
      const opaque = unrelated && (/^(IMG|SVG|VIDEO|CANVAS|IFRAME)$/i.test(hit.tagName) || paints(hs) || (hb.content !== 'none' && hb.content !== 'normal' && paints(hb)));
      const entry = { el, focused: style(el) };
      window.__qa.push(entry);
      const label = (el.getAttribute('aria-label') || el.textContent || el.getAttribute('title') || el.value || '').trim().replace(/\s+/g, ' ').slice(0, 40);
      return {
        desc: `${el.tagName.toLowerCase()}${el.id ? '#' + el.id : ''}${el.classList.length ? '.' + [...el.classList].slice(0, 3).join('.') : ''} „${label}“`,
        visible: r.width > 0 && r.height > 0 && el.checkVisibility({ checkOpacity: true, checkVisibilityCSS: true }),
        inViewport: r.bottom > 0 && r.top < innerHeight && r.right > 0 && r.left < innerWidth,
        obscuredBy: opaque ? `${hit.tagName.toLowerCase()}.${[...hit.classList].slice(0, 3).join('.')}` : null,
        underTransparent: unrelated && !opaque ? `${hit.tagName.toLowerCase()}.${[...hit.classList].slice(0, 3).join('.')}` : null,
        docY: Math.round(r.top + scrollY),
        focusVisible: el.matches(':focus-visible'),
        inside: within ? !!el.closest(within) : true,
        // Core: .visuallyHidden bleibt auch im Fokus 1 × 1 px (layout/global.scss), z. B. „Menü anzeigen“ an
        // Hauptmenüpunkten mit Untermenü – Core-Lücke, getrennt gemeldet
        coreHidden: el.matches('.visuallyHidden'),
      };
    }, within || null);
    if (s.cycle) { stops.cycled = true; break; }
    if (s.leftDocument) { stops.cycled = true; stops.leftDocument = true; break; }
    stops.push(s);
  }
  // letzter Stopp: Stil ohne Fokus nachtragen
  await page.evaluate(() => { const p = window.__qa[window.__qa.length - 1]; if (p) { const a = document.activeElement; a?.blur?.(); const c = getComputedStyle(p.el); p.blurred = [c.outlineStyle, c.outlineWidth, c.outlineColor, c.outlineOffset, c.boxShadow, c.borderColor, c.backgroundColor, c.backgroundImage.slice(0, 80), c.color, c.textDecorationLine, c.opacity, c.visibility].join('|'); } });
  const changed = await page.evaluate(() => window.__qa.map((e) => e.focused !== e.blurred));
  let k = 0;
  for (const s of stops) if (!s.body) s.indicator = changed[k++];
  return stops;
}

// Kontext je Viewport. Firefox mit LO_FIREFOX_PROFILE: Kopie der Profilvorlage (Zertifikatsspeicher mit der CA eines
// TLS-Proxys) über launchPersistentContext; die Sitzung aus LO_STORAGE_STATE wird als Cookies und localStorage übernommen.
async function newContext(browser, w, h) {
  const opts = { viewport: { width: w, height: h }, deviceScaleFactor: 1, locale: LOCALE };
  if (!FF_PROFILE) return browser.newContext({ ...opts, ...(process.env.LO_STORAGE_STATE ? { storageState: process.env.LO_STORAGE_STATE } : {}) });
  const dir = fs.mkdtempSync(path.join(require('os').tmpdir(), 'lo-ff-'));
  fs.cpSync(FF_PROFILE, dir, { recursive: true });
  const context = await playwright.firefox.launchPersistentContext(dir, opts);
  context.__loProfile = dir;
  // leere Startseite des Profils bleibt offen (ohne offenes Fenster scheitert newPage in Firefox)
  if (process.env.LO_STORAGE_STATE) {
    const state = JSON.parse(fs.readFileSync(process.env.LO_STORAGE_STATE, 'utf8'));
    await context.addCookies(state.cookies || []);
    for (const o of state.origins || []) {
      await context.addInitScript(([origin, items]) => { if (location.origin === origin) for (const { name, value } of items) localStorage.setItem(name, value); }, [o.origin, o.localStorage || []]);
    }
  }
  return context;
}

(async () => {
  const host = new URL(BASE).host;
  if (USE_AXE && !fs.existsSync(AXE)) throw new Error(`axe-core missing: ${AXE} (cd tests/qa && npm ci)`);
  const browser = FF_PROFILE ? null : await playwright[BROWSER].launch();
  console.log(`browser: ${BROWSER} ${browser ? browser.version() : '(persistent profile ' + FF_PROFILE + ')'}`);
  if (SHOTS) fs.mkdirSync(SHOTS, { recursive: true });
  const summary = { runs: 0, findings: 0, axeRules: {}, axeIgnored: {}, axeClassified: {} };
  for (const [w, h] of VIEWPORTS) {
    const context = await newContext(browser, w, h);
    for (const [name, spec] of PAGES) {
      const [url, action] = spec.split('|');
      const page = await context.newPage();
      page.setDefaultTimeout(30000);
      const issues = [];
      const notes = [];
      page.on('console', (m) => {
        if (m.type() !== 'error') return;
        // Chromium meldet jede Antwort ≥ 400 zusätzlich als Konsolenfehler; erwartete (LO_EXPECT_HTTP) gelten als Hinweis
        const st = /^Failed to load resource: the server responded with a status of (\d+)/.exec(m.text());
        if (st && EXPECT_HTTP && EXPECT_HTTP.test(`http ${st[1]}: ${m.location().url}`)) { notes.push('expected console ' + m.text().slice(0, 120)); return; }
        issues.push('console: ' + m.text().slice(0, 200));
      });
      page.on('pageerror', (e) => {
        // WebKit: Öffnen des Core-Filterdialogs (woltlab-core-dialog) löst die ResizeObserver-Warnung aus – mit dem
        // Core-Standardstil genauso (lokal 3/3 gegen 3/3, docs/qa-suite.md §Browser); nur genau dieser Fall ist Hinweis
        if (BROWSER === 'webkit' && action === 'filter' && /^ResizeObserver loop completed with undelivered notifications\.?$/.test(e.message)) { notes.push('core: webkit ResizeObserver loop (filter dialog)'); return; }
        issues.push('pageerror: ' + e.message.slice(0, 200));
      });
      page.on('response', (r) => {
        if (r.status() < 400) return;
        const line = `http ${r.status()}: ${r.url()}`;
        if (EXPECT_HTTP && EXPECT_HTTP.test(line)) notes.push('expected ' + line); else issues.push(line);
      });
      page.on('request', (r) => {
        const u = new URL(r.url());
        if (/^https?:$/.test(u.protocol) && u.host !== host) issues.push('external: ' + r.url());
        if (/\/reference\//.test(u.pathname)) issues.push('reference asset loaded: ' + r.url());
      });
      const res = await page.goto(BASE + url, { waitUntil: 'networkidle' });
      await page.evaluate(() => document.fonts.ready);
      const out = { viewport: `${w}x${h}`, page: name, status: res.status() };
      try { out.action = await runAction(page, action, w); } catch (e) { issues.push(`action ${action}: ${e.message.split('\n')[0]}`); }
      out.overflowX = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
      if (out.overflowX > 0) issues.push(`horizontal overflow ${out.overflowX}px`);
      if (res.status() >= 400 && !(EXPECT_HTTP && EXPECT_HTTP.test(`http ${res.status()}: ${res.url()}`))) issues.push(`page status ${res.status()}`);

      if (USE_AXE) {
        await page.addScriptTag({ path: AXE });
        const ax = await page.evaluate(async ([markupRules, corePatterns]) => {
          const r = await window.axe.run(document, { runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] }, resultTypes: ['violations', 'incomplete'] });
          return {
            violations: r.violations.map((v) => ({
              id: v.id, impact: v.impact, count: v.nodes.length,
              classes: v.nodes.map((n) => {
                if (markupRules.includes(v.id)) return 'markup';
                const t = n.target.join(' ');
                if (corePatterns.some(([id, re]) => id === v.id && new RegExp(re).test(t))) return 'core';
                // Core-Zähler: Menü-/Benutzerleisten-Links mit Badge (aria-label „Forum (2 neue Einträge)“ bzw.
                // „Moderation“, sichtbar zusätzlich die Zahl im .badge)
                if (v.id === 'label-content-name-mismatch' && document.querySelector(n.target[0])?.querySelector('.badge')) return 'core';
                if (v.id === 'target-size') {
                  const el = document.querySelector(n.target[0]);
                  const box = el && el.closest('ul, ol, p, dd, td');
                  if (box && box.textContent.replace(/\s+/g, ' ').trim().length - el.textContent.trim().length >= 3) return 'inline';
                  const menu = document.querySelector('.pageMenuContainer');
                  if (el && menu && !menu.contains(el) && document.querySelector('.pageHeaderMenuMobile[aria-expanded="true"]')) {
                    const r = el.getBoundingClientRect();
                    const x0 = Math.max(r.left, 0), x1 = Math.min(r.right, innerWidth), y0 = Math.max(r.top, 0), y1 = Math.min(r.bottom, innerHeight);
                    let points = 0, covered = 0;
                    for (let y = y0 + 0.5; y < y1; y += 8) for (let x = x0 + 0.5; x < x1; x += 8) {
                      points++;
                      const hit = document.elementFromPoint(x, y);
                      if (hit && menu.contains(hit)) covered++;
                    }
                    if (points === covered) return 'covered';
                  }
                }
                return null;
              }),
              nodes: v.nodes.slice(0, 4).map((n) => {
                const d = n.any.concat(n.all, n.none).find((c) => c.data && c.data.contrastRatio !== undefined)?.data;
                // color-contrast: Vorder-/Hintergrund; link-in-text-block: Linkfarbe gegen umgebenden Text
                const info = d && (d.fgColor ? `${d.contrastRatio}:1 ${d.fgColor} on ${d.bgColor}, ${d.fontSize} ${d.fontWeight}` : `${d.contrastRatio}:1 link ${d.nodeColor} vs text ${d.parentColor}`);
                return n.target.join(' ') + (info ? ` (${info})` : '');
              }),
            })),
            incomplete: r.incomplete.map((v) => `${v.id}×${v.nodes.length}`),
          };
        }, [MARKUP_RULES, CORE_PATTERNS]);
        out.axe = ax.violations;
        out.axeIncomplete = ax.incomplete;
        for (const v of ax.violations) {
          const classified = v.classes.every(Boolean);
          if (!classified && v.classes.some(Boolean)) v.partlyClassified = v.classes.map((c) => c || '-').join(',');
          const kinds = [...new Set(v.classes.filter(Boolean))].join('+');
          delete v.classes;
          if (classified) { v.classified = kinds; notes.push(`axe ${v.id} ×${v.count} (${kinds})`); summary.axeClassified[`${v.id} (${kinds})`] = (summary.axeClassified[`${v.id} (${kinds})`] || 0) + v.count; continue; }
          const bucket = AXE_IGNORE.has(v.id) ? summary.axeIgnored : summary.axeRules;
          bucket[v.id] = (bucket[v.id] || 0) + v.count;
          if (!AXE_IGNORE.has(v.id)) issues.push(`axe ${v.id} (${v.impact}) ×${v.count}`);
        }
      }

      if (FOCUS_VW.includes(w) && (!action || action === 'filter')) {
        const within = action === 'filter' ? 'woltlab-core-dialog dialog[open]' : null;
        const stops = await tabWalk(page, action === 'filter' ? 15 : TAB_STEPS, within);
        const real = stops.filter((s) => !s.body);
        const core = real.filter((s) => s.coreHidden);
        const bad = real.filter((s) => !s.coreHidden && (!s.visible || !s.indicator || s.obscuredBy || !s.inside));
        if (core.length) notes.push(`core visually hidden focus stops: ${core.length} (${[...new Set(core.map((s) => s.desc))].join('; ')})`);
        const under = real.filter((s) => s.underTransparent && !s.coreHidden);
        if (under.length) notes.push(`focus stops under transparent overlay: ${under.length} (${[...new Set(under.map((s) => s.underTransparent))].join('; ')})`);
        let jumps = 0;
        for (let i = 1; i < real.length; i++) if (real[i].docY < real[i - 1].docY - 200) jumps++;
        out.focus = { stops: real.length, cycleComplete: !!stops.cycled, ...(stops.leftDocument ? { leftDocument: true } : {}), bodyStops: stops.length - real.length, upwardJumps: jumps, first: real.slice(0, 3).map((s) => s.desc) };
        for (const s of bad) issues.push(`focus ${s.desc}: ${[!s.visible && 'invisible', !s.indicator && 'no visible change', s.obscuredBy && 'obscured by ' + s.obscuredBy, !s.inside && 'left dialog'].filter(Boolean).join(', ')}`);
        if (process.env.LO_FOCUS_LIST) out.focus.list = real.map((s) => `${s.docY} ${s.desc}`);
      }
      if (SHOTS) {
        await page.evaluate(() => document.activeElement?.blur?.());
        await page.screenshot({ path: path.join(SHOTS, `${name}-${w}.png`), fullPage: !action });
      }
      out.issues = issues;
      if (notes.length) out.notes = notes;
      summary.runs++;
      summary.findings += issues.length;
      console.log(JSON.stringify(out));
      await page.close();
    }
    await context.close();
    if (context.__loProfile) fs.rmSync(context.__loProfile, { recursive: true, force: true });
  }
  if (browser) await browser.close();
  console.log(`summary: ${JSON.stringify(summary)}`);
  process.exit(summary.findings ? 1 : 0);
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
