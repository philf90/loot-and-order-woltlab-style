'use strict';
// axe und Kontrastmessung auf Pergament für die Browsertests des Rosters (guild-hall-local.cjs, workbench-local.cjs).
// axe-core wie in tests/roster/talent-photo-local.cjs.
const AXE = [() => require.resolve('axe-core/axe.min.js'), () => require.resolve('../qa/node_modules/axe-core/axe.min.js')]
  .map((f) => { try { return f(); } catch { return null; } }).find(Boolean);
if (!AXE) throw new Error('axe-core missing (npm ci --prefix tests/qa)');

exports.accessibility = (check) => {
  async function axe(page, label, selector) {
    if (!(await page.evaluate(() => 'axe' in window))) await page.addScriptTag({ path: AXE });
    const result = await page.evaluate(async (include) => window.axe.run({ include: [include] }, {
      runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'],
    }), selector);
    // „incomplete“ zählt als geprüftes Element: Auf dem Pergament kann axe den Kontrast nicht bestimmen, siehe contrast()
    check(`axe: ${label}`, result.violations.length === 0 && result.passes.length + result.incomplete.length > 0,
      result.violations.map((v) => [v.id, v.nodes.length, v.nodes[0].target, v.nodes[0].failureSummary]));
  }
  // Kleinster Kontrast der Texte gegen die hellste und dunkelste Stelle des Pergaments, gemessen im Bildschirmfoto ohne Text,
  // Trennlinien, Balken und Symbole (auf ihnen steht kein Text)
  async function contrast(page, label, selector) {
    const element = page.locator(selector).first();
    const colors = await element.evaluate((root) => [...root.querySelectorAll('p, a:not(.button), small, strong, span:not(.badge), h2:not(.sectionTitle), h3, dt, dd, time')]
      .filter((el) => el.checkVisibility() && !el.closest('.boxTitle, .button, .badge, .lootAndOrderQuestMap, .lootAndOrderCompanionMap__number, .lootAndOrderZoneMap__sign') && [...el.childNodes].some((n) => n.nodeType === 3 && n.data.trim()))
      .map((el) => getComputedStyle(el).color)
      // Beschriftung der Felder auf den Karten bis 768 px, siehe src/scss/_cards.scss
      .concat([...root.querySelectorAll('.lootAndOrderCard__label')].filter((el) => !['none', 'normal'].includes(getComputedStyle(el, '::before').content)).map((el) => getComputedStyle(el, '::before').color)));
    const style = await page.addStyleTag({ content: `${selector} *, ${selector} *::before, ${selector} *::after { border-color: transparent !important; color: transparent !important; } ${selector} :is(img, .button, .badge, .boxTitle, .lootAndOrderArmory__icon, .lootAndOrderArmory__bar, .lootAndOrderReadiness__bar, .lootAndOrderGameIcon, .lootAndOrderQuestMap, .lootAndOrderQuestMap *, .lootAndOrderCompanionMap__number, .lootAndOrderZoneMap__sign) { visibility: hidden !important; }` });
    const png = (await element.screenshot()).toString('base64');
    await style.evaluate((el) => el.remove());
    const ratio = await page.evaluate(async ([data, list]) => {
      const image = new Image();
      image.src = `data:image/png;base64,${data}`;
      await image.decode();
      const canvas = Object.assign(document.createElement('canvas'), { width: image.width, height: image.height });
      const context = canvas.getContext('2d', { willReadFrequently: true });
      context.drawImage(image, 0, 0);
      const lum = ([r, g, b]) => [r, g, b].map((v) => v / 255).map((v) => (v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4)).reduce((sum, v, i) => sum + v * [0.2126, 0.7152, 0.0722][i], 0);
      // color-mix() liefert „color(srgb 0.1 0.2 0.3)“ statt „rgb(…)“
      const channels = (c) => c.match(/[\d.]+/g).slice(0, 3).map((v) => (c.startsWith('color(srgb') ? v * 255 : Number(v)));
      // Mitte der Tafel ohne Rahmen; 1. und 99. Perzentil gegen einzelne Ausreißer
      const [x, y] = [Math.round(image.width * 0.12), Math.round(image.height * 0.35)];
      const pixels = context.getImageData(x, y, image.width - 2 * x, Math.round(image.height * 0.4)).data;
      const lums = [];
      for (let i = 0; i < pixels.length; i += 4) lums.push(lum(pixels.slice(i, i + 3)));
      lums.sort((a, b) => a - b);
      const backgrounds = [lums[Math.floor(lums.length * 0.01)], lums[Math.floor(lums.length * 0.99)]];
      return Math.min(...list.map((c) => lum(channels(c))).flatMap((t) => backgrounds.map((b) => (Math.max(t, b) + 0.05) / (Math.min(t, b) + 0.05))));
    }, [png, colors]);
    check(`Kontrast ≥ 4,5: ${label} (${ratio.toFixed(2)} bei ${colors.length} Texten)`, colors.length > 0 && ratio >= 4.5);
  }
  return { axe, contrast };
};
