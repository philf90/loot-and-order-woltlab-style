'use strict';
// Prüft das Avatar-Paket (packages/avatars/, docs/avatar-package.md) im Browser.
//   node scripts/testenv/check-avatars.cjs <baseUrl> <fall> [<fall> …]
//   <fall> = <userID>:<volk>:<klasse>:<erwartete Datei>   z. B. 1:troll:priest:troll-priest.png, 1:0:0:default.png
//            Volk/Klasse „-“ = nicht setzen, nur prüfen. Erwartete Datei „!“ = eigenes (hochgeladenes) Bild erwartet, also
//            kein Bild des Pakets (Vorrang des eigenen Avatars). Erwartete Datei „reject“ = das Speichern muss abgelehnt
//            werden (ab Paket 1.0.0: unerlaubte Kombination Volk/Klasse): Antwort ≠ 200, Fehlermeldung des Pakets im
//            Dialog, gespeicherte Werte unverändert (Vergleich „Über mich“ vorher/nachher).
// Je Fall: optional Volk und Klasse über den Profileditor des Core setzen (Profil → „Profil bearbeiten“, Inline-Editor,
// UserProfileAction::save – derselbe Weg wie für Benutzer), danach das Profil neu laden und prüfen:
//   - Avatar im Profilkopf zeigt images/lootandorder/avatars/<erwartete Datei> (HTTP 200, 256 × 256 px geladen)
//   - gibt die im Reiter „Über mich“ angezeigten Werte für Volk/Klasse aus (Sichtprüfung der Ausgabe)
// Schreibt nur bei gesetzten Werten (ein POST je Fall). Anmeldung: LO_STORAGE_STATE (Sitzung mit Bearbeitungsrecht) oder
// ACP-Anmeldung wie acp-login.cjs. LO_POST_GAP_MS wie install-package.cjs. Nur für Testinstanzen; vor Einsatz auf einer
// fremden Instanz Freigabe einholen (Profilwerte sind Testdaten).
const { chromium } = require('playwright');
const { acpLogin } = require('./acp-login.cjs');
const { throttlePosts } = require('./acp-helpers.cjs');

const [baseArg, ...cases] = process.argv.slice(2);
if (!baseArg || !cases.length) {
  console.error('usage: check-avatars.cjs <baseUrl> <userID>:<race>:<class>:<file> …');
  process.exit(2);
}
const BASE = baseArg.replace(/\/$/, '');
const GAP = Number(process.env.LO_POST_GAP_MS || 0);
const PATH = '/images/lootandorder/avatars/';

// Werte für Volk/Klasse aus dem Reiter „Über mich“ (wird erst mit #about nachgeladen; ohne Eintrag bei „Keine Angabe“)
async function readAbout(page, profile) {
  await page.goto('about:blank');
  await page.goto(`${profile}#about`);
  await page.waitForLoadState('networkidle');
  await page.waitForFunction(() => document.querySelector('#about')?.children.length > 0, null, { timeout: 15000 }).catch(() => {});
  return page.evaluate(() => {
    const out = {};
    for (const dt of document.querySelectorAll('#about dl dt')) {
      const label = dt.textContent.trim();
      if (/^(Volk|Klasse|Race|Class)$/.test(label)) out[label] = dt.nextElementSibling?.textContent.trim() ?? '';
    }
    return out;
  });
}

(async () => {
  const browser = await chromium.launch();
  const context = await browser.newContext({
    viewport: { width: 1440, height: 900 },
    ...(process.env.LO_STORAGE_STATE ? { storageState: process.env.LO_STORAGE_STATE } : {}),
  });
  if (GAP) await throttlePosts(context, BASE, GAP);
  const page = await context.newPage();
  page.setDefaultTimeout(GAP ? 300000 : 60000);
  const pageErrors = [];
  page.on('pageerror', (e) => pageErrors.push(e.message));
  if (!process.env.LO_STORAGE_STATE) await acpLogin(page, BASE);

  let failures = 0;
  for (const c of cases) {
    const [userID, race, cls, file] = c.split(':');
    const profile = `${BASE}/index.php?user/${userID}/`;
    const expectReject = file === 'reject';
    const before = expectReject ? await readAbout(page, profile) : null;
    if (race !== '-' || cls !== '-') {
      await page.goto(profile);
      await page.waitForLoadState('networkidle');
      await page.click('.jsButtonEditProfile');
      await page.waitForSelector('#lootAndOrderRace');
      // der Editor bindet „Absenden“ erst nach dem Einfügen der Vorlage (WCF.User.js); vorher bleibt ein Klick wirkungslos
      await page.waitForLoadState('networkidle');
      if (race !== '-') await page.selectOption('#lootAndOrderRace', race);
      if (cls !== '-') await page.selectOption('#lootAndOrderClass', cls);
      const saved = page.waitForResponse((r) => r.request().method() === 'POST' && r.url().includes('ajax-proxy'));
      await page.locator('.formSubmit > button[data-type=save]:visible').click();
      const res = await saved;
      if (expectReject) {
        const body = await res.json().catch(() => ({}));
        const dialog = page.locator('.dialog__document, .dialogContainer, [role=alertdialog], [role=dialog]').filter({ hasText: /nicht wählbar|not available/ });
        const dialogShown = await dialog.first().waitFor({ timeout: 10000 }).then(() => true).catch(() => false);
        const dialogText = dialogShown ? (await dialog.first().innerText()).replace(/\s+/g, ' ').slice(0, 140) : '';
        const after = await readAbout(page, profile);
        const problems = [];
        if (res.status() === 200) problems.push('save returned HTTP 200');
        if (!/nicht wählbar|not available/.test(body.message || '')) problems.push(`response message ${JSON.stringify((body.message || '').slice(0, 80))}`);
        if (!dialogShown) problems.push('no error dialog');
        if (JSON.stringify(before) !== JSON.stringify(after)) problems.push(`values changed ${JSON.stringify(before)} → ${JSON.stringify(after)}`);
        console.log(`${problems.length ? 'FAIL' : 'ok  '} user ${userID} race=${race} class=${cls} → rejected (HTTP ${res.status()}), dialog: ${dialogText || '–'}${problems.length ? ' – ' + problems.join('; ') : ''}`);
        console.log(`     Über mich vorher/nachher: ${JSON.stringify(before)} / ${JSON.stringify(after)}`);
        failures += problems.length ? 1 : 0;
        continue;
      }
      if (res.status() !== 200) throw new Error(`save returned HTTP ${res.status()}`);
      await page.waitForSelector('#lootAndOrderRace', { state: 'detached' });
    }
    await page.goto(profile);
    await page.waitForLoadState('networkidle');
    const img = page.locator('.userProfileHeader img.userAvatarImage, .contentHeader img.userAvatarImage').first();
    const info = await img.evaluate((el) => ({ src: el.getAttribute('src'), w: el.naturalWidth, h: el.naturalHeight, ok: el.complete && el.naturalWidth > 0 }));
    const status = (await page.request.get(info.src)).status();
    // Werte im Reiter „Über mich“ (wird erst mit #about nachgeladen; dl: dt Bezeichnung, dd Wert; ohne Eintrag bei
    // „Keine Angabe“, SelectOptionsUserOptionOutput gibt dann nichts aus)
    // vollständig neu laden: goto(profil#about) von derselben Seite ist nur ein Hash-Wechsel, die Wartebedingung unten
    // war dann schon durch einen Platzhalter erfüllt (Testinstanz 2026-12-08: Werte gespeichert, aber nicht gelesen)
    await page.goto('about:blank');
    await page.goto(`${profile}#about`);
    await page.waitForLoadState('networkidle');
    await page.waitForFunction(() => document.querySelector('#about')?.children.length > 0, null, { timeout: 15000 }).catch(() => {});
    const shown = await page.evaluate(() => {
      const out = {};
      for (const dt of document.querySelectorAll('#about dl dt')) {
        const label = dt.textContent.trim();
        if (/^(Volk|Klasse|Race|Class)$/.test(label)) out[label] = dt.nextElementSibling?.textContent.trim() ?? '';
      }
      return out;
    });
    const expectedSrc = `${BASE}${PATH}${file}`;
    const problems = [];
    if (file === '!') {
      if (info.src.includes(PATH)) problems.push(`src ${info.src} is a package image, uploaded avatar expected`);
    } else if (info.src !== expectedSrc) problems.push(`src ${info.src} ≠ ${expectedSrc}`);
    if (status !== 200 || !info.ok) problems.push(`HTTP ${status}, loaded ${info.ok}`);
    if (file !== '!' && info.ok && (info.w !== 256 || info.h !== 256)) problems.push(`natural size ${info.w}×${info.h}`);
    console.log(`${problems.length ? 'FAIL' : 'ok  '} user ${userID} race=${race} class=${cls} → ${info.src.replace(BASE, '')} (HTTP ${status}, ${info.w}×${info.h})${problems.length ? ' – ' + problems.join('; ') : ''}`);
    console.log(`     Über mich: ${Object.keys(shown).length ? Object.entries(shown).map(([k, v]) => `${k} = ${v}`).join(', ') : '(keine Angabe sichtbar)'}`);
    failures += problems.length ? 1 : 0;
  }
  // Seitenprüfung: Solange das Paket aktiv ist, darf kein Initialen-Avatar des Core (DefaultAvatar, data:image/svg+xml)
  // erscheinen (0.1.0: Box „Team-Mitglieder online“ nutzt die Unterklasse UserOnline – Listener ohne inherit griff nicht).
  // Seiten: LO_AVATAR_PAGES (Komma-getrennt, relativ zu baseUrl), Vorgabe Startseite und Mitgliederliste.
  for (const rel of (process.env.LO_AVATAR_PAGES || '/,index.php?members-list/').split(',')) {
    await page.goto(`${BASE}/${rel.replace(/^\//, '')}`);
    await page.waitForLoadState('networkidle');
    const found = await page.locator('img.userAvatarImage').evaluateAll((is) => is.map((i) => i.getAttribute('src') || ''));
    const initials = found.filter((s) => s.startsWith('data:image/svg+xml'));
    const pkg = found.filter((s) => s.includes('/images/lootandorder/avatars/')).length;
    console.log(`${initials.length ? 'FAIL' : 'ok  '} page /${rel.replace(/^\//, '')}: ${found.length} avatars, ${pkg} from package, ${initials.length} core initials`);
    if (initials.length) failures++;
  }
  console.log(`cases: ${cases.length}, failures: ${failures}, page errors: ${pageErrors.length ? pageErrors.join(' | ') : 'none'}`);
  await browser.close();
  process.exit(failures || pageErrors.length ? 1 : 0);
})().catch((e) => { console.error('FAILED:', e.message); process.exit(1); });
