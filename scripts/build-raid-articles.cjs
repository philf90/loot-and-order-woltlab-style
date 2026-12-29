#!/usr/bin/env node
// Erzeugt die Raid-Guide-Artikel für die Artikel-Kategorie „Dungeons & Raids“ aus content/articles/raids/data/*.js:
//   content/articles/raids/<raid>.html      Editor-HTML (WoltLab 6.2.9, Platzhalter {{media:<datei>}} für Mediathek-IDs)
//   content/articles/raids/images/*.png     Grafiken (Übersicht, Aufstellungskarten, Phasenbalken, Zeitleisten)
//   content/articles/raids/manifest.json    Titel, Teaser, Kategorie, Teaser-Bild, Bilder mit Titel und Alternativtext
// Die Teaser-Bilder (content/articles/raids/teaser/*.jpg) erzeugt dieser Generator nicht: scripts/build-raid-teasers.py.
//   build/raid-articles/preview.html        Vorschau (gleiche Darstellung wie das Vorschau-Artefakt)
// Aufruf: node scripts/build-raid-articles.cjs   (braucht Playwright mit Chromium sowie python3 mit Pillow)
'use strict';
const fs = require('fs');
const path = require('path');
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');

const ROOT = path.resolve(__dirname, '..');
const SRC = path.join(ROOT, 'content/articles/raids');
const OUT_IMG = path.join(SRC, 'images');
const BUILD = path.join(ROOT, 'build/raid-articles');
const FILES = ['tiefengrabhuegel', 'hyjalgipfel', 'onyxias-hort'];
const CATEGORY = 'Dungeons & Raids';
// Teaser-Bilder für Listen und Kartenansichten (Bilder vom Projektverantwortlichen, zugeschnitten mit
// scripts/build-raid-teasers.py). Der Core setzt in Karten alt="" (articleListItems.tpl); Titel und Alternativtext
// gelten für die Mediathek und jede andere Verwendung des Mediums.
const TEASERS = {
  'tiefengrabhuegel': { title: 'Tiefengrabhügel – Teaser', alt: 'Schriftzug „Tiefengrabhügel“ unter einem mit Ketten verschlossenen Tor zwischen zwei Statuen von Wächterinnen mit Mondsichelstäben, hinter dem Tor ein grün leuchtender, gehörnter Dämon. Ringsum unterirdische Brücken, violette Flammen und Kristalle; oben der Schriftzug „Loot & Order“ mit Wappen.' },
  'hyjalgipfel': { title: 'Hyjalgipfel – Teaser', alt: 'Schriftzug „Hyjalgipfel“ unter einem Heiligtum aus Steinbögen auf den Wurzeln eines riesigen Baums, ein Treppenweg mit Fackeln führt zu einer Gestalt mit Geweih hinauf. Ringsum Wälder, Wasserfälle, Berge, Mond und Polarlicht; oben der Schriftzug „Loot & Order“ mit Wappen.' },
  'onyxias-hort': { title: 'Onyxias Hort – Teaser', alt: 'Schriftzug „Onyxias Hort“ unter einem schwarzroten Drachen, der in einer Höhle Feuer über ein Lavafeld speit. Links stehen Drachkin mit Hellebarden, oben fliegt ein kleinerer Drache; oben der Schriftzug „Loot & Order“ mit Wappen.' },
};
for (const id of FILES) {
  const f = path.join(SRC, 'teaser', `${id}-teaser.jpg`);
  if (!fs.existsSync(f)) throw new Error(`Teaser-Bild fehlt: ${f} (scripts/build-raid-teasers.py)`);
}

// ---------- Daten laden ----------
global.R = [];
for (const f of FILES) require(path.join(SRC, 'data', f + '.js'));
const RAIDS = global.R;

// ---------- Vorschau bauen (Quelle der Grafiken) ----------
fs.mkdirSync(BUILD, { recursive: true });
// Gegenstands- und Questlinks, [item=NUMMER]Name[/item] und [quest=NUMMER]Name[/quest] (Paket Roster), stehen nur im Artikel; Vorschau, Grafiken, Bild- und Teaser-Texte zeigen den Namen
const plainItems = s => String(s).replace(/\[(item|quest)=\d+\]([^\[]*)\[\/\1\]/g, '$2');
const tpl = fs.readFileSync(path.join(SRC, 'preview/template.html'), 'utf8');
const data = FILES.map(f => fs.readFileSync(path.join(SRC, 'data', f + '.js'), 'utf8')).join('');
const preview = tpl.replace('/*DATA*/', () => plainItems(data)).replace('/*APP*/', () => fs.readFileSync(path.join(SRC, 'preview/app.js'), 'utf8'));
fs.writeFileSync(path.join(BUILD, 'preview.html'), preview);

// ---------- Text-Helfer ----------
const strip = s => plainItems(s).replace(/<[^>]+>/g, '').replace(/&amp;/g, '&').replace(/\s+/g, ' ').trim();
const esc = s => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
// eigene Inhalte enthalten nur <b>, <ul>, <ol>, <li> und Entitäten; <b> wird zu <strong> wie im Editor
const rich = s => String(s).replace(/<b>/g, '<strong>').replace(/<\/b>/g, '</strong>');
const evText = { gut: 'gut belegt (mehrere unabhängige Guides)', zwei: 'zwei Hauptquellen (WT und CC)', eine: 'eine Hauptquelle (nur CC mit voller Taktik)', offen: 'nicht verifiziert (nur Spieldaten, kein Kill)' };
const fmt = t => Math.floor(t / 60) + ':' + String(Math.round(t % 60)).padStart(2, '0');

const images = {}; // raidId -> [{file, title, alt, caption, selector}]
// Der Core speichert Titel und Alternativtext eines Mediums mit höchstens 255 Zeichen (MediaAction::update(),
// mb_substr) und verwirft das alt-Attribut im Artikel (HtmlInputNodeImg::handleMedium()). Längere Texte werden
// deshalb an einer Satzgrenze gekürzt; was dabei wegfällt, steht vollständig in der Bildunterschrift im Artikel.
const ALT_MAX = 255;
function shortAlt(alt, suffix) {
  if ([...alt].length <= ALT_MAX) return alt;
  let out = '';
  for (const sentence of alt.split(/(?<=\.)\s+/)) {
    const next = out ? out + ' ' + sentence : sentence;
    if ([...next].length + [...suffix].length > ALT_MAX) break;
    out = next;
  }
  if (!out) throw new Error('Alternativtext ohne kurzen ersten Satz: ' + alt.slice(0, 80));
  return out + suffix;
}
function addImage(r, file, selector, title, alt, caption, inText = false) {
  caption = caption || '';
  // inText: der volle Text steht schon im Artikel (Teaser bzw. gleiche Bildunterschrift)
  if ([...alt].length > ALT_MAX && !inText && caption !== alt) caption = alt + (caption ? ' ' + caption : '');
  const shortened = shortAlt(alt, inText || caption === alt ? '' : ' Vollständig in der Bildunterschrift.');
  (images[r.id] ||= []).push({ file, selector, title, alt: shortened, caption });
  return `<figure class="image"><img src="" class="woltlabSuiteMedia" data-media-id="{{media:${file}}}" data-media-size="original" alt="${esc(shortened)}"></figure>` +
    (caption ? `<p><em>${esc(caption)}</em></p>` : '');
}

function phaseAlt(b) {
  return 'Phasenverlauf ' + b.name + ': ' + b.ph.map(p => `${p[4] !== undefined ? p[4] : p[0] + ' %'} ${p[2]} (${strip(p[3])})`).join(', ') + '.';
}
function timelineAlt(b) {
  const t = b.tl;
  return 'Zeitleiste ' + b.name + ' (Quelle ' + t.src + '): ' + t.rows.map(r => {
    const parts = [];
    if (r.bars) parts.push(r.bars.map(x => fmt(x[0]) + '–' + fmt(x[0] + x[1])).join(', '));
    if (r.m) parts.push(r.m.map(fmt).join(', '));
    if (r.note) parts.push(strip(r.note));
    return r.l + ' ' + parts.join('; ');
  }).join('. ') + (t.enrage ? '. Enrage nach ' + fmt(t.enrage) : '') + '.';
}

// ---------- Artikel-HTML ----------
function bossHtml(r, b, i) {
  const id = `${r.id}-${b.id}`;
  let h = `<h2>${esc(b.name)}</h2>`;
  h += `<p><em>Boss ${i + 1}${b.locked ? ' · hinter der Tür' : ''} · ${esc(strip(b.sub))}</em></p>`;
  const meta = [];
  if (b.meta.diff !== '–') meta.push(`<strong>Schwierigkeit:</strong> ${esc(b.meta.diff)} (Method)`);
  if (b.meta.dur !== '–') meta.push(`<strong>Dauer:</strong> ${esc(b.meta.dur)}`);
  if (b.meta.comp) meta.push(`<strong>Tank / Heiler / Schaden:</strong> ${b.meta.comp.join(' / ')}`);
  meta.push(`<strong>Enrage:</strong> ${esc(b.meta.enr)}`);
  meta.push(`<strong>Quellenlage:</strong> ${evText[b.ev]}`);
  h += `<ul>${meta.map(m => `<li>${m}</li>`).join('')}</ul>`;
  h += `<p>${rich(b.intro)}</p>`;
  if (b.flow) h += `<h3>Ablauf</h3><ol>${b.flow.map(f => `<li><strong>${esc(f[0])}:</strong> ${rich(f[1])}</li>`).join('')}</ol>`;
  if (b.map) h += addImage(r, `${id}-karte.png`, `#${id} .map`, `${r.name}: ${b.name} – Aufstellung`, strip(b.map.cap), strip(b.map.cap));
  if (b.ph) h += addImage(r, `${id}-phasen.png`, `#${id} .ph`, `${r.name}: ${b.name} – Phasen`, phaseAlt(b), b.phNote ? strip(b.phNote) : '');
  if (b.tl) h += addImage(r, `${id}-zeitleiste.png`, `#${id} .tl`, `${r.name}: ${b.name} – Zeitleiste`, timelineAlt(b), `Zeitleiste: Quelle ${b.tl.src}, ungefähre Werte.`);
  if (b.prio) {
    h += `<h4>${esc(b.prio.t)}</h4><table><thead><tr><th>Quelle</th><th>Reihenfolge</th></tr></thead><tbody>` +
      b.prio.rows.map(p => `<tr><td>${esc(p[0])}</td><td><strong>${esc(p[1])}</strong></td></tr>`).join('') + `</tbody></table><p>${rich(b.prio.rec)}</p>`;
  }
  h += `<h3>Fähigkeiten</h3>`;
  if (b.locked) h += `<p><strong>Hinweis:</strong> Nur aus den Spieldateien gelesen (Talents Forever), im Kampf noch nicht gesehen. Kann sich ändern.</p>`;
  h += `<table><thead><tr><th>Fähigkeit</th><th>Wirkung</th><th>Werte</th><th>Reaktion</th></tr></thead><tbody>` +
    b.ab.map(a => a.length === 1
      ? `<tr><td colspan="4"><strong>${esc(a[0].slice(1))}</strong></td></tr>`
      : `<tr><td><strong>${rich(a[0])}</strong></td><td>${rich(a[1])}</td><td>${rich(a[2])}</td><td>${rich(a[3])}</td></tr>`).join('') +
    `</tbody></table>`;
  h += `<h3>Kurz für deine Rolle</h3>`;
  if (b.roles) {
    for (const [k, n] of [['t', 'Tank'], ['h', 'Heiler'], ['d', 'Schaden']]) h += `<h4>${n}</h4><ul>${b.roles[k].map(x => `<li>${rich(x)}</li>`).join('')}</ul>`;
  } else {
    h += `<p><strong>Rollen-Kurzfassung folgt nach den ersten Kills.</strong> Für diesen Boss gibt es noch keine erprobte Taktik. Aus den Fähigkeitsnamen allein wären die Hinweise geraten, deshalb bleiben sie bewusst weg.</p>`;
  }
  if (b.diff) h += `<woltlab-spoiler data-label="Abweichungen zwischen den Quellen"><ul>${b.diff.map(d => `<li>${rich(d)}</li>`).join('')}</ul></woltlab-spoiler>`;
  h += `<p><em>Quellen: ${b.src.map(esc).join(', ')} (siehe Quellenverzeichnis am Ende)</em></p>`;
  return h;
}

function raidHtml(r) {
  let h = `<p><strong>Quellenlage:</strong> ${rich(r.status)}</p>`;
  h += `<table><thead><tr>${r.facts.map(f => `<th>${esc(f[1])}</th>`).join('')}</tr></thead><tbody><tr>${r.facts.map(f => `<td>${esc(f[0])}</td>`).join('')}</tr></tbody></table>`;
  h += addImage(r, `${r.id}-uebersicht.png`, `#${r.id} .hv`, `${r.name} – Übersicht`, strip(r.lead), '', true);
  h += `<p><strong>Bosse in diesem Guide:</strong> ${r.bosses.map(b => esc(b.name)).join(' · ')}</p>`;
  h += `<h2>Überblick</h2>` + r.overview.map(o => `<h3>${o[0]}</h3>${blocks(o[1])}`).join('');
  h += r.bosses.map((b, i) => bossHtml(r, b, i)).join('');
  h += `<h2>Quellen</h2><p>Abgerufen am 14.12.2026. Die Texte sind eigene Zusammenfassungen, die Grafiken eigene schematische Darstellungen (nicht maßstabsgetreu). Fremde Inhalte und Bilder wurden nicht übernommen. Mehrere Seiten gehören Boost-Anbietern, das ist vermerkt. Entfernungen in Spiel-Metern; die englischen Guides nennen „yards“. Fähigkeitsnamen sind englisch, weil keine Quelle die deutschen Spielnamen belegt.</p>`;
  h += `<ul>${r.sources.map(s => `<li><strong>${esc(s[0])}</strong>: <a href="${esc(s[2])}">${esc(s[1])}</a>${s[3] ? ` (${esc(s[3])})` : ''}</li>`).join('')}</ul>`;
  return h;
}

// Text mit eingebetteten Listen: Listen bleiben Blöcke, Text davor und danach wird je ein Absatz
function blocks(s) {
  return String(s).split(/(<(?:ul|ol)>[^]*?<\/(?:ul|ol)>)/).map(part => {
    if (/^<(?:ul|ol)>/.test(part)) return rich(part);
    return part.trim() ? `<p>${rich(part.trim())}</p>` : '';
  }).join('');
}

(async () => {
  fs.rmSync(OUT_IMG, { recursive: true, force: true });
  fs.mkdirSync(OUT_IMG, { recursive: true });
  const manifest = { category: CATEGORY, language: 'de', generatedFrom: 'content/articles/raids/data', articles: [] };
  for (const r of RAIDS) {
    const html = raidHtml(r);
    fs.writeFileSync(path.join(SRC, r.id + '.html'), html + '\n');
    manifest.articles.push({
      id: r.id,
      file: r.id + '.html',
      // bis 2026-12-15 mit dem Zusatz „(WoW Forever)“; auf der Zielseite von Hand gekürzt, Manifest angeglichen
      title: `Raid-Guide: ${r.name}`,
      teaser: strip(r.lead),
      image: `${r.id}-uebersicht.png`,
      teaserImage: { file: `${r.id}-teaser.jpg`, dir: 'teaser', ...TEASERS[r.id] },
      bosses: r.bosses.map(b => b.name),
      images: images[r.id].map(({ file, title, alt, caption }) => ({ file, title, alt, caption })),
    });
  }
  const browser = await chromium.launch();
  const page = await browser.newPage({ viewport: { width: 1200, height: 900 }, deviceScaleFactor: 2 });
  const errors = [];
  page.on('pageerror', e => errors.push(e.message));
  await page.goto('file://' + path.join(BUILD, 'preview.html'));
  // Bildunterschriften stehen im Artikeltext, nicht im Bild
  await page.addStyleTag({ content: '.map figcaption{display:none}.raid{display:block!important}.raid[hidden]{display:block!important}.ph{margin:0;border-radius:0}.tl{margin:0;border-radius:0}.hv{border-radius:0}.map{border-radius:0}' });
  await page.evaluate(() => document.querySelectorAll('.raid').forEach(a => { a.hidden = false; }));
  let n = 0;
  for (const r of RAIDS) {
    for (const im of images[r.id]) {
      const el = page.locator(im.selector).first();
      if (!(await el.count())) throw new Error('Element fehlt: ' + im.selector);
      // Phasenbalken und Zeitleisten auf feste Breite, damit alle Bilder gleich aussehen
      await el.evaluate(e => { e.style.width = e.matches('.ph,.tl') ? '1000px' : e.matches('.map') ? '620px' : '760px'; });
      await el.screenshot({ path: path.join(OUT_IMG, im.file) });
      n++;
    }
  }
  await browser.close();
  if (errors.length) throw new Error('Seitenfehler: ' + errors.join('; '));
  // Palette mit 256 Farben (Pillow, wie scripts/make-derivatives.py): etwa ein Viertel der Dateigröße
  execFileSync('python3', ['-I', '-c', `
import sys, glob
from PIL import Image
for f in sorted(glob.glob(sys.argv[1] + '/*.png')):
    Image.open(f).convert('RGB').quantize(colors=256, method=Image.Quantize.MEDIANCUT, dither=Image.Dither.FLOYDSTEINBERG).save(f, optimize=True)
`, OUT_IMG], { stdio: 'inherit' });
  fs.writeFileSync(path.join(SRC, 'manifest.json'), JSON.stringify(manifest, null, 2) + '\n');
  console.log(`Artikel: ${RAIDS.length}, Bilder: ${n}`);
})().catch(e => { console.error(e); process.exit(1); });
