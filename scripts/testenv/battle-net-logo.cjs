'use strict';
// Misst das Battle.net-Logo auf einem Knopf (Playwright-Locator): Symbol des Core, wirklich gezeichnet und in der Zeile mit
// dem Text. „Gezeichnet“: Der Knopf sieht anders aus, wenn das Symbol unsichtbar geschaltet ist (unabhängig vom Aufbau im Core).
// Genutzt von tests/roster/battlenet-link-local.cjs und tests/applications/e2e-local.cjs.
async function battleNetLogo(button) {
  const icon = button.locator('fa-brand');
  let drawn = false;
  if (await icon.count()) {
    await button.scrollIntoViewIfNeeded();
    const shown = await button.screenshot({ animations: 'disabled' });
    const again = await button.screenshot({ animations: 'disabled' });
    await icon.evaluate((e) => { e.style.visibility = 'hidden'; });
    const hidden = await button.screenshot({ animations: 'disabled' });
    await icon.evaluate((e) => { e.style.visibility = ''; });
    drawn = shown.equals(again) && !shown.equals(hidden);
  }
  return { drawn, ...await button.evaluate((a) => {
    const [i, t, b] = [a.querySelector('fa-brand'), a.querySelector('span'), a].map((e) => e && e.getBoundingClientRect());
    return { text: a.innerText.trim(), centered: !!i && Math.abs(i.top + i.height / 2 - (t.top + t.height / 2)) < 2,
      before: !!i && i.right <= t.left, inside: !!i && i.left >= b.left && t.right <= b.right, height: Math.round(b.height) };
  }) };
}
const logoOk = (logo, text) => logo.text === text && logo.drawn && logo.centered && logo.before && logo.inside;

module.exports = { battleNetLogo, logoOk };
