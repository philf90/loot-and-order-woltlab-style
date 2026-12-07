'use strict';
// Phase-4-Prüfungen der zentralen Komponenten (Gast, nur lesend, GET):
//   node scripts/testenv/check-components.cjs [baseUrl]
// - Maße: Header-/Navigationshöhe, Logobreite, Spalten- und Seitenleistenbreite, Abstand Inhalt↔Seitenleiste
// - Dropdown der Hauptnavigation: sichtbar und oberhalb der Inhaltsfläche (elementFromPoint)
// - Suche: ab 1280 px dauerhaftes Feld in der Leiste (klickbar, fokussiert, Bereichsauswahl öffnet, kein Suchknopf),
//   darunter Overlay: öffnet, Eingabefeld fokussiert und klickbar, kein horizontales Scrollen
// - Tastatur: erste Tab-Stopps mit sichtbarem Fokusring (outline-style ≠ none)
// Ausgabe JSON-Zeilen; Exit 1 bei Verstoß gegen die Sollwerte aus docs/layout-specification.md.
const { chromium } = require('playwright');

const BASE = (process.argv[2] || 'http://localhost').replace(/\/$/, '');
const problems = [];
const check = (cond, msg) => { if (!cond) problems.push(msg); };

(async () => {
  const browser = await chromium.launch();

  for (const [w, h] of [[1920, 1080], [1440, 900], [1280, 800], [1100, 800]]) {
    const p = await browser.newPage({ viewport: { width: w, height: h } });
    await p.goto(`${BASE}/index.php?members-list/`);
    await p.waitForLoadState('networkidle');
    const m = await p.evaluate(() => {
      const r = (s) => { const e = document.querySelector(s); return e ? e.getBoundingClientRect() : null; };
      const c = r('.main .content'), s = r('.main .sidebar');
      return {
        facadeH: r('.pageHeaderFacade')?.height, navH: r('.pageHeaderPanel')?.height,
        logoW: r('.pageHeaderLogoLarge')?.width, sidebarW: s?.width,
        gap: c && s ? Math.round(s.left - c.right) : null,
        overflowX: document.documentElement.scrollWidth - document.documentElement.clientWidth,
      };
    });
    console.log(JSON.stringify({ check: 'metrics', viewport: w, ...m }));
    check(m.facadeH >= 220 && m.facadeH <= 280, `${w}: header ${m.facadeH}px not in 220–280`);
    check(m.navH >= 48 && m.navH <= 56, `${w}: navigation ${m.navH}px not in 48–56`);
    check(m.logoW >= 200 && m.logoW <= 240, `${w}: logo ${m.logoW}px not in 200–240`);
    check(m.sidebarW >= 300 && m.sidebarW <= 320, `${w}: sidebar ${m.sidebarW}px not in 300–320`);
    check(m.gap === 16, `${w}: gap ${m.gap}px ≠ 16`);
    check(m.overflowX <= 0, `${w}: horizontal overflow ${m.overflowX}px`);
    await p.close();
  }

  {
    const p = await browser.newPage({ viewport: { width: 1440, height: 900 } });
    const errors = [];
    p.on('pageerror', (e) => errors.push(e.message));
    await p.goto(`${BASE}/`);
    await p.waitForLoadState('networkidle');
    const parent = p.locator('.mainMenu .boxMenu > li.boxMenuHasChildren').first();
    if (await parent.count()) {
      await parent.hover();
      await p.waitForTimeout(400);
      const dd = await p.evaluate(() => {
        const d = document.querySelector('.mainMenu .boxMenuHasChildren .boxMenuDepth1');
        const r = d.getBoundingClientRect();
        const cs = getComputedStyle(d);
        return { visible: cs.visibility === 'visible' && cs.opacity !== '0' && r.height > 0, onTop: d.contains(document.elementFromPoint(r.left + 10, r.bottom - 10)) };
      });
      console.log(JSON.stringify({ check: 'dropdown', ...dd }));
      check(dd.visible && dd.onTop, 'dropdown not visible or covered');
      await p.mouse.move(700, 800);
    }
    const tabs = [];
    for (let i = 0; i < 10; i++) {
      await p.keyboard.press('Tab');
      tabs.push(await p.evaluate(() => {
        const e = document.activeElement;
        // Eingabe der Kopfsuche: Fokusring liegt am umgebenden Feld (_header.scss, :has(:focus-visible))
        const cs = getComputedStyle(e.id === 'pageHeaderSearchInput' ? e.closest('.pageHeaderSearchInputContainer') : e);
        return { el: e.tagName.toLowerCase() + (e.id ? '#' + e.id : ''), text: (e.innerText || e.getAttribute('aria-label') || '').trim().slice(0, 20), outline: cs.outlineStyle !== 'none' && parseFloat(cs.outlineWidth) >= 2 };
      }));
    }
    console.log(JSON.stringify({ check: 'focus', stops: tabs }));
    check(tabs.every((t) => t.outline), 'focus stop without ≥ 2px outline: ' + tabs.filter((t) => !t.outline).map((t) => t.el).join(', '));
    await p.close();
    check(!errors.length, 'page errors: ' + errors.join(' | '));
  }

  // Suche: ab 1280 px dauerhaft in der Leiste (Phase 8a-4, kein Suchknopf), 1025–1279 px Overlay über den Suchknopf,
  // ≤ 1024 px Core-Overlay über den mobilen Knopf
  for (const [w, h, sel] of [[1440, 900, null], [1100, 800, '#userPanelSearchButton'], [1024, 768, '#pageHeaderSearchMobile'], [390, 844, '#pageHeaderSearchMobile']]) {
    const p = await browser.newPage({ viewport: { width: w, height: h } });
    await p.goto(`${BASE}/`);
    await p.waitForLoadState('networkidle');
    await p.click(sel || '#pageHeaderSearchInput');
    await p.waitForTimeout(700);
    const s = await p.evaluate(() => {
      const inp = document.getElementById('pageHeaderSearchInput');
      const r = inp.getBoundingClientRect();
      const nav = document.querySelector('.pageHeaderPanel').getBoundingClientRect();
      const btn = document.getElementById('userPanelSearchButton');
      return {
        open: !!document.querySelector('.searchBarOpen'), focused: document.activeElement === inp,
        clickable: document.elementFromPoint(r.left + 5, r.top + 5) === inp, top: Math.round(r.top), navBottom: Math.round(nav.bottom),
        searchButtonVisible: !!btn && btn.getBoundingClientRect().width > 0,
        overflowX: document.documentElement.scrollWidth - document.documentElement.clientWidth,
      };
    });
    if (!sel) {
      // Bereichsauswahl im dauerhaften Feld: Dropdown öffnet und liegt sichtbar über dem Inhalt
      await p.click('#pageHeaderSearchTypeSelect');
      await p.waitForTimeout(400);
      s.typeMenu = await p.evaluate(() => { const m = [...document.querySelectorAll('.dropdownMenu')].find((e) => e.querySelector('[data-object-type="everywhere"]'));
        if (!m) return null; const r = m.getBoundingClientRect(); const it = m.querySelector('a'); const q = it.getBoundingClientRect();
        return { visible: r.width > 0 && r.height > 0, onTop: document.elementFromPoint(q.left + 5, q.top + q.height / 2)?.closest('.dropdownMenu') === m }; });
    }
    console.log(JSON.stringify({ check: 'search', viewport: w, mode: sel ? 'overlay' : 'inline', ...s }));
    if (sel) check(s.open && s.focused && s.clickable && s.overflowX <= 0, `${w}: search overlay not usable`);
    else check(!s.searchButtonVisible && s.focused && s.clickable && s.overflowX <= 0 && s.top < s.navBottom && s.typeMenu?.visible && s.typeMenu?.onTop, `${w}: inline search not usable`);
    await p.close();
  }

  await browser.close();
  console.log('problems:', problems.length ? problems : 0);
  process.exit(problems.length ? 1 : 0);
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
