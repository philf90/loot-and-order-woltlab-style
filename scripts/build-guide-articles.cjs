#!/usr/bin/env node
// Erzeugt Guide-Artikel (außer Raids) aus content/articles/guides/data/*.js:
//   content/articles/guides/<id>.html           Editor-HTML (WoltLab 6.2.9, Platzhalter {{media:<datei>}} für Mediathek-IDs)
//   content/articles/guides/images/*.png        Grafiken (Routenschema, Koordinatenkarte je Station)
// Die Teaser-Bilder (content/articles/guides/teaser/*-teaser.jpg) erzeugt dieser Generator nicht:
// scripts/build-guide-teasers.py (Bilder des Projektverantwortlichen).
//   content/articles/guides/manifest.json       Kategorie, Titel, Teaser, Teaser-Bild, Bilder mit Titel und Alternativtext
//   build/guide-articles/preview.html           Vorschau der Grafiken (Quelle der PNG-Dateien)
// Aufruf: node scripts/build-guide-articles.cjs   (braucht Playwright mit Chromium, python3 mit Pillow und Netzzugang
// zu Google Fonts für Cinzel und Inter in den Grafiken). Gleiche Regeln wie scripts/build-raid-articles.cjs.
'use strict';
const fs = require('fs');
const path = require('path');
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');

const ROOT = path.resolve(__dirname, '..');
const SRC = path.join(ROOT, 'content/articles/guides');
const OUT_IMG = path.join(SRC, 'images');
const BUILD = path.join(ROOT, 'build/guide-articles');
const FILES = ['gemuetlicher-schlafsack'];

global.G = [];
for (const f of FILES) require(path.join(SRC, 'data', f + '.js'));
const GUIDES = global.G;
const categories = new Set(GUIDES.map(g => `${g.categoryID}:${g.category}`));
if (categories.size !== 1) throw new Error('Alle Guides eines Manifests brauchen dieselbe Kategorie: ' + [...categories].join(', '));
// Artikelbild (über dem Text, <id>-teaser.jpg, 3 : 1) und Teaser-Bild für Listen und Karten (<id>-karte.jpg, gleiches
// Bild mit dunklem Rand oben und unten, damit der Schriftzug auch in der 288 px schmalen Karte ganz sichtbar bleibt;
// content/articles/guides/README.md, Abschnitt „Teaser-Bild“). Titel und Alternativtext für die Mediathek; die
// Kartenfassung bekommt den Titel mit dem Zusatz „für Karten“.
const TEASERS = {
  'gemuetlicher-schlafsack': { title: 'Gemütlicher Schlafsack – Teaser', alt: 'Schriftzug „Schlafsack Questreihe“ unter einem Lagerplatz an einem großen Baum: roter Schlafsack mit Fellrolle, Lagerfeuer, Rucksack, Karte, Laterne und Wegweiser. Dahinter Wasserfall, Burg, Berge und Mond; oben der Schriftzug „Loot & Order“ mit Wappen.' },
};
for (const g of GUIDES) {
  for (const name of [`${g.id}-teaser.jpg`, `${g.id}-karte.jpg`]) {
    const f = path.join(SRC, 'teaser', name);
    if (!fs.existsSync(f)) throw new Error(`Teaser-Bild fehlt: ${f} (scripts/build-guide-teasers.py)`);
  }
  if (!TEASERS[g.id] || [...TEASERS[g.id].alt].length > 255) throw new Error(`Teaser-Text fehlt oder zu lang: ${g.id}`);
}

fs.mkdirSync(BUILD, { recursive: true });
// Gegenstands- und Questlinks, [item=NUMMER]Name[/item] und [quest=NUMMER]Name[/quest] (Paket Roster), stehen nur im Artikel; Vorschau, Grafiken, Bild- und Teaser-Texte zeigen den Namen
const plainItems = s => String(s).replace(/\[(item|quest)=\d+\]([^\[]*)\[\/\1\]/g, '$2');
const tpl = fs.readFileSync(path.join(SRC, 'preview/template.html'), 'utf8');
const data = FILES.map(f => fs.readFileSync(path.join(SRC, 'data', f + '.js'), 'utf8')).join('');
const preview = tpl.replace('/*DATA*/', () => plainItems(data)).replace('/*APP*/', () => fs.readFileSync(path.join(SRC, 'preview/app.js'), 'utf8'));
fs.writeFileSync(path.join(BUILD, 'preview.html'), preview);

const strip = s => plainItems(s).replace(/<[^>]+>/g, '').replace(/&amp;/g, '&').replace(/\s+/g, ' ').trim();
const esc = s => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
// eigene Inhalte enthalten nur <b>, <em> und Entitäten; <b> wird zu <strong> wie im Editor
const rich = s => String(s).replace(/<b>/g, '<strong>').replace(/<\/b>/g, '</strong>');
const de = v => v.toFixed(1).replace('.', ',');

// Der Core speichert Titel und Alternativtext eines Mediums mit höchstens 255 Zeichen (MediaAction::update()) und
// verwirft das alt-Attribut im Artikel (HtmlInputNodeImg::handleMedium()); wie build-raid-articles.cjs.
const ALT_MAX = 255;
const images = {};
function addImage(g, file, selector, title, alt, caption) {
  if ([...alt].length > ALT_MAX) throw new Error(`Alternativtext zu lang (${[...alt].length}): ${file}`);
  if ([...title].length > ALT_MAX) throw new Error(`Titel zu lang: ${file}`);
  (images[g.id] ||= []).push({ file, selector, title, alt, caption: caption || '' });
  return `<figure class="image"><img src="" class="woltlabSuiteMedia" data-media-id="{{media:${file}}}" data-media-size="original" alt="${esc(alt)}"></figure>` +
    (caption ? `<p><em>${esc(caption)}</em></p>` : '');
}

function stationAlt(s) {
  const main = s.pts.filter(p => p.k !== 'sub'), sub = s.pts.filter(p => p.k === 'sub');
  let a = `Station ${s.n}, schematische Koordinatenkarte ${s.zone} (Raster 0–100 der Zonenkarte, keine Spielgrafik): `;
  a += main.map(p => `${p.l} bei ${de(p.x)} / ${de(p.y)}`).join(', ');
  if (sub.length) a += '; zur Orientierung ' + sub.map(p => `${p.l} bei ${de(p.x)} / ${de(p.y)}`).join(', ');
  return a + `. Anklicken: ${s.objShort}.`;
}

function stepHtml(g, s) {
  let h = `<h3>Station ${s.n}: ${esc(s.zone)}</h3>`;
  h += `<p><em>${esc(s.en)} · ${esc(s.place)}</em></p>`;
  // BBCode `karte` (Paket Roster ab 0.37.0): Wer Karten sehen darf, sieht die Karte der Zone, alle anderen das Bild darin. Hauptpunkt zuerst.
  const points = [...s.pts].sort((a, b) => (a.k === 'sub') - (b.k === 'sub')).map(p => `${p.x.toFixed(1)}/${p.y.toFixed(1)} ${p.full || p.l}`).join('; ');
  if (/[';\]\[\\]/.test(points.replace(/; /g, ''))) throw new Error('Zeichen im Punktnamen nicht erlaubt: ' + points);
  h += `<p>[karte=${s.map},'${esc(points)}']</p>`;
  h += addImage(g, `${g.id}-station-${s.n}.png`, `#${g.id}-station-${s.n}`, `${g.name}: Station ${s.n} – ${s.zone}`, stationAlt(s));
  h += '<p>[/karte]</p>';
  const items = s.way.map((w, i) => {
    const p = s.wayp ? s.pts[s.wayp[i]] : s.pts.find(q => q.k !== 'sub');
    const label = s.wayl ? ` (${esc(s.wayl[i])})` : '';
    return `<li><strong>Koordinaten${label}:</strong> ${de(p.x)} / ${de(p.y)} · TomTom: ${esc(w)}</li>`;
  });
  items.push(`<li><strong>Anklicken:</strong> ${esc(s.obj)}</li>`);
  items.push(`<li><strong>Quest:</strong> ${rich(s.quest)}</li>`);
  items.push(`<li><strong>Anreise:</strong> ${esc(s.go)}</li>`);
  if (s.tip) items.push(`<li><strong>Tipp:</strong> ${esc(s.tip)}</li>`);
  return h + `<ul>${items.join('')}</ul>`;
}

function guideHtml(g) {
  let h = `<p><strong>Quellenlage:</strong> ${rich(g.status)}</p>`;
  // Liste statt Tabelle: Der Core setzt das Inhaltsverzeichnis rechts neben den Textanfang, eine Tabelle mit sechs
  // Spalten wurde daneben abgeschnitten (Testinstanz, 16.12.2026)
  h += `<p><strong>Auf einen Blick:</strong></p><ul>${g.facts.map(f => `<li><strong>${esc(f[1])}:</strong> ${esc(f[0])}</li>`).join('')}</ul>`;
  h += addImage(g, `${g.id}-route.png`, `#${g.id}-route`, `${g.name}: Route der Horde`, g.route.alt,
    'Schema der Route der Horde, keine Landkarte. Die Allianz tauscht Station 1 und 2.');
  h += `<h2>So lest ihr die Koordinaten</h2>` + g.coords.map(p => `<p>${rich(p)}</p>`).join('');
  h += `<h2>Vorbereitung</h2>` + g.prep.map(([t, l]) => `<h3>${esc(t)}</h3><ul>${l.map(x => `<li>${rich(x)}</li>`).join('')}</ul>`).join('');
  h += `<h2>Die sechs Stationen (Route der Horde)</h2><p>${rich(g.stepsIntro)}</p>`;
  h += g.steps.map(s => stepHtml(g, s)).join('');
  h += `<h2>Allianz: nur der Anfang ist anders</h2><p>${rich(g.alliance.intro)}</p>`;
  h += `<table><thead><tr><th>Station</th><th>Zone, Koordinaten</th><th>Anklicken</th><th>Quest</th></tr></thead><tbody>` +
    g.alliance.rows.map(r => `<tr>${r.map(c => `<td>${esc(c)}</td>`).join('')}</tr>`).join('') + `</tbody></table>`;
  h += `<h3>Reisewege der Allianz</h3><ul>${g.alliance.travel.map(x => `<li>${rich(x)}</li>`).join('')}</ul>`;
  // „Belohnung (Spieldaten)“ gibt der Spalte ihre Breite (Tabellenköpfe brechen nicht um): Gegenstandslinks dürfen überall umbrechen, mit „Belohnung“ schrumpfte sie auf dem
  // iPhone auf 111 px und die Tabelle wurde doppelt so hoch (29.12.2026)
  h += `<h2>Alle Quests und Belohnungen</h2><p>${rich(g.questsIntro)}</p>`;
  h += `<table><thead><tr><th>ID</th><th>Quest (deutsch / englisch)</th><th>Abgabe an</th><th>Belohnung (Spieldaten)</th></tr></thead><tbody>` +
    g.quests.map(r => `<tr>${r.map(c => `<td>${esc(c)}</td>`).join('')}</tr>`).join('') + `</tbody></table>`;
  h += `<woltlab-spoiler data-label="Optional: Neu entfachen (Lagerfeuer-Quest)"><p>${rich(g.rekindle)}</p></woltlab-spoiler>`;
  h += `<h2>Der Schlafsack: 1 % pro Minute, höchstens 3 %</h2><p>${rich(g.bag.intro)}</p>`;
  h += `<h3>Regeln laut Guides</h3><ul>${g.bag.rules.map(x => `<li>${rich(x)}</li>`).join('')}</ul>`;
  h += `<h2>Wo sich die Quellen widersprechen</h2><woltlab-spoiler data-label="Abweichungen zwischen den Quellen"><ul>${g.diffs.map(x => `<li>${rich(x)}</li>`).join('')}</ul></woltlab-spoiler>`;
  h += `<h2>Quellen</h2><p>${rich(g.sourcesNote)}</p>`;
  h += `<ul>${g.sources.map(s => `<li><strong>${esc(s[0])}</strong>: <a href="${esc(s[2])}">${esc(s[1])}</a>${s[3] ? ` (${esc(s[3])})` : ''}</li>`).join('')}</ul>`;
  return h;
}

(async () => {
  fs.rmSync(OUT_IMG, { recursive: true, force: true });
  fs.mkdirSync(OUT_IMG, { recursive: true });
  const g0 = GUIDES[0];
  const manifest = { category: g0.category, categoryID: g0.categoryID, language: 'de', generatedFrom: 'content/articles/guides/data', articles: [] };
  const shots = [];
  for (const g of GUIDES) {
    fs.writeFileSync(path.join(SRC, g.id + '.html'), guideHtml(g) + '\n');
    const articleImage = { file: `${g.id}-teaser.jpg`, dir: 'teaser', ...TEASERS[g.id] };
    const teaser = { file: `${g.id}-karte.jpg`, dir: 'teaser', title: `${TEASERS[g.id].title} für Karten`, alt: TEASERS[g.id].alt };
    for (const im of images[g.id]) shots.push({ selector: im.selector, out: path.join(OUT_IMG, im.file) });
    manifest.articles.push({
      id: g.id, file: g.id + '.html', title: g.title, teaser: strip(g.lead),
      image: images[g.id][0].file, teaserImage: teaser, articleImage,
      images: images[g.id].map(({ file, title, alt, caption }) => ({ file, title, alt, caption })),
    });
  }
  const browser = await chromium.launch();
  const page = await browser.newPage({ viewport: { width: 1300, height: 900 }, deviceScaleFactor: 2 });
  const errors = [];
  page.on('pageerror', e => errors.push(e.message));
  await page.goto('file://' + path.join(BUILD, 'preview.html'), { waitUntil: 'networkidle' });
  await page.evaluate(() => document.fonts.ready);
  const fonts = await page.evaluate(() => ['Cinzel', 'Inter'].map(f => document.fonts.check(`700 20px "${f}"`)));
  if (fonts.includes(false)) throw new Error('Schriften nicht geladen (Cinzel, Inter): ' + fonts);
  for (const s of shots) {
    const el = page.locator(s.selector);
    if ((await el.count()) !== 1) throw new Error('Element fehlt: ' + s.selector);
    await el.screenshot({ path: s.out });
  }
  await browser.close();
  if (errors.length) throw new Error('Seitenfehler: ' + errors.join('; '));
  // Palette mit 256 Farben wie build-raid-articles.cjs
  execFileSync('python3', ['-I', '-c', `
import sys, glob
from PIL import Image
for d in sys.argv[1:]:
    for f in sorted(glob.glob(d + '/*.png')):
        Image.open(f).convert('RGB').quantize(colors=256, method=Image.Quantize.MEDIANCUT, dither=Image.Dither.FLOYDSTEINBERG).save(f, optimize=True)
`, OUT_IMG], { stdio: 'inherit' });
  fs.writeFileSync(path.join(SRC, 'manifest.json'), JSON.stringify(manifest, null, 2) + '\n');
  console.log(`Artikel: ${GUIDES.length}, Bilder: ${shots.length}`);
})().catch(e => { console.error(e); process.exit(1); });
