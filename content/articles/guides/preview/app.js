// Zeichnet die Grafiken der Guides aus G (data/*.js). Quelle der PNG-Dateien in images/ und teaser/
// (scripts/build-guide-articles.cjs nimmt die Elemente per Screenshot auf).
(() => {
const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const de = v => v.toFixed(1).replace('.', ',');
const F = 'font-family="Inter"';

// Koordinatenkarte: 0–100-Raster der Zonenkarte, X nach rechts, Y nach unten (wie im Spiel)
function grid(pts, title, ghost) {
  const P = 48, W = 360, s = W / 100, X = v => P + v * s, Y = v => P + v * s;
  let g = `<rect width="${W + 2 * P}" height="${W + 2 * P}" fill="#0c0a09"/>`;
  g += `<rect x="${P}" y="${P}" width="${W}" height="${W}" fill="#1e1a16" stroke="#6b5d4c" stroke-width="2"/>`;
  for (let i = 10; i < 100; i += 10) {
    const c = i % 50 ? '#2c2620' : '#3d342b';
    g += `<line x1="${X(i)}" y1="${P}" x2="${X(i)}" y2="${P + W}" stroke="${c}"/><line x1="${P}" y1="${Y(i)}" x2="${P + W}" y2="${Y(i)}" stroke="${c}"/>`;
  }
  for (let i = 0; i <= 100; i += 20) {
    g += `<text x="${X(i)}" y="${P - 10}" fill="#b9b2a8" font-size="13" text-anchor="middle" ${F}>${i}</text>`;
    g += `<text x="${P - 10}" y="${Y(i) + 4}" fill="#b9b2a8" font-size="13" text-anchor="end" ${F}>${i}</text>`;
  }
  g += `<text x="${P + W}" y="${P - 26}" fill="#d8bc94" font-size="13" text-anchor="end" ${F}>X →</text>`;
  g += `<text x="${P - 10}" y="${P + W + 24}" fill="#d8bc94" font-size="13" text-anchor="end" ${F}>Y ↓</text>`;
  g += `<text x="${P + W}" y="${P + W + 24}" fill="#d8bc94" font-size="13" text-anchor="end" ${F}>Norden ist oben</text>`;
  g += `<text x="${P + 12}" y="${P + 26}" fill="#d8bc94" font-size="18" font-family="Cinzel" font-weight="700">${esc(title)}</text>`;
  const main = pts.filter(p => p.k !== 'sub'), sub = pts.filter(p => p.k === 'sub');
  for (const p of sub) g += `<circle cx="${X(p.x)}" cy="${Y(p.y)}" r="6" fill="#100e0d" stroke="#b9b2a8" stroke-width="2"/>`;
  for (const p of main) {
    g += `<line x1="${X(p.x)}" y1="${P + W}" x2="${X(p.x)}" y2="${Y(p.y)}" stroke="#e9a52b" stroke-dasharray="5 5" stroke-width="1.5"/>`;
    g += `<line x1="${P}" y1="${Y(p.y)}" x2="${X(p.x)}" y2="${Y(p.y)}" stroke="#e9a52b" stroke-dasharray="5 5" stroke-width="1.5"/>`;
    g += `<rect x="${X(p.x) - 22}" y="${P + W - 23}" width="44" height="20" rx="4" fill="#e9a52b"/><text x="${X(p.x)}" y="${P + W - 8}" fill="#100e0d" font-size="13" font-weight="700" text-anchor="middle" ${F}>${de(p.x)}</text>`;
    g += `<rect x="${P + 3}" y="${Y(p.y) - 10}" width="44" height="20" rx="4" fill="#e9a52b"/><text x="${P + 25}" y="${Y(p.y) + 5}" fill="#100e0d" font-size="13" font-weight="700" text-anchor="middle" ${F}>${de(p.y)}</text>`;
  }
  for (const p of main) g += `<circle cx="${X(p.x)}" cy="${Y(p.y)}" r="16" fill="#c51b14" fill-opacity=".25"/><circle cx="${X(p.x)}" cy="${Y(p.y)}" r="8" fill="#c51b14" stroke="#e9a52b" stroke-width="3"/>`;
  const near = (a, list) => list.some(m => Math.abs(m.x - a.x) < 12 && Math.abs(m.y - a.y) < 6);
  const lab = (p, dy, col, bold) => {
    if (p.dy !== undefined) dy = p.dy;
    const right = p.side ? p.side === 'right' : p.x < 62, tx = X(p.x) + (right ? 16 : -16);
    return `<text x="${tx}" y="${Y(p.y) + dy}" fill="${col}" font-size="15" ${bold ? 'font-weight="700"' : ''} text-anchor="${right ? 'start' : 'end'}" ${F} stroke="#0c0a09" stroke-width="4" paint-order="stroke">${esc(p.l)}</text>`;
  };
  for (const p of sub) g += lab(p, near(p, main) && p.y > main[0].y ? 22 : -12, '#b9b2a8', false);
  for (const p of main) g += lab(p, near(p, sub) ? -12 : 5, '#fff', true);
  if (ghost) {
    g += `<circle cx="${X(ghost.x)}" cy="${Y(ghost.y)}" r="7" fill="none" stroke="#b9b2a8" stroke-dasharray="3 3" stroke-width="2"/>`;
    g += `<text x="${X(ghost.x) + 12}" y="${Y(ghost.y) + 24}" fill="#b9b2a8" font-size="13" ${F} stroke="#0c0a09" stroke-width="4" paint-order="stroke">${esc(ghost.l)}</text>`;
  }
  return `<svg viewBox="0 0 456 456" role="img" aria-label="${esc(title)}">${g}</svg>`;
}

function station(gd, s) {
  const rows = s.way.map((w, i) => {
    const p = s.wayp ? s.pts[s.wayp[i]] : s.pts.find(q => q.k !== 'sub');
    return `<div class="c"><b>${de(p.x)} / ${de(p.y)}</b><span>${esc(s.wayl ? s.wayl[i] : 'Zonenkarte ' + s.zone)}</span></div>`;
  }).join('');
  return `<figure class="st" id="${gd.id}-station-${s.n}">${grid(s.pts, s.zone, s.ghost)}
  <div class="pn"><div class="k">Station ${s.n} von ${gd.steps.length} · Route der Horde</div>
  <h2><span class="num">${s.n}</span>${esc(s.zone)}</h2><div class="en">${esc(s.en)} · ${esc(s.place)}</div>${rows}
  <div class="o"><i>Anklicken:</i> ${esc(s.objShort)}</div></div></figure>`;
}

function route(gd) {
  const R = gd.route.nodes, T = gd.route.legs;
  let r = `<rect x="10" y="12" width="700" height="138" rx="14" fill="#2a1a12" stroke="#5c3a26"/><text x="30" y="40" fill="#d8bc94" font-family="Cinzel" font-weight="700" font-size="17">Kalimdor</text>`;
  r += `<rect x="180" y="188" width="810" height="138" rx="14" fill="#1a1d1f" stroke="#3a4248"/><text x="200" y="216" fill="#d8bc94" font-family="Cinzel" font-weight="700" font-size="17">Östliche Königreiche</text>`;
  for (let i = 0; i < R.length - 1; i++) {
    const a = R[i], b = R[i + 1], mx = (a.x + b.x) / 2, my = (a.y + b.y) / 2, flat = a.y === b.y;
    r += `<path d="M${a.x} ${a.y} Q ${mx} ${my - (flat ? 36 : 0)} ${b.x} ${b.y}" fill="none" stroke="#c51b14" stroke-width="3" stroke-dasharray="${flat && a.y < 150 ? '0' : '9 7'}"/>`;
    r += `<text x="${mx}" y="${flat ? a.y - 42 : my + 4}" fill="#ece6dc" font-size="13" text-anchor="middle" ${F} stroke="#100e0d" stroke-width="4" paint-order="stroke">${esc(T[i])}</text>`;
  }
  for (const p of R) {
    r += `<circle cx="${p.x}" cy="${p.y}" r="22" fill="#c51b14" stroke="#e9a52b" stroke-width="3"/><text x="${p.x}" y="${p.y + 7}" fill="#fff" font-size="20" font-weight="700" text-anchor="middle" font-family="Cinzel">${p.n}</text>`;
    r += `<text x="${p.x}" y="${p.y + 44}" fill="#fff" font-size="15" font-weight="600" text-anchor="middle" ${F}>${esc(p.z)}</text><text x="${p.x}" y="${p.y + 62}" fill="#e9a52b" font-size="14" font-weight="700" text-anchor="middle" ${F}>${esc(p.c)}</text>`;
  }
  return `<figure class="route" id="${gd.id}-route"><svg viewBox="0 0 1000 340" role="img" aria-label="Route">${r}</svg></figure>`;
}

// Teaser-Bild 1200 × 400 (3 : 1, docs/article-images.md): Motiv in x 216–984, oben links frei für Plaketten
function teaser(gd) {
  let t = `<defs><linearGradient id="tg" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#3a0d0a"/><stop offset="1" stop-color="#100e0d"/></linearGradient></defs>`;
  t += `<rect width="1200" height="400" fill="url(#tg)"/>`;
  t += `<text x="600" y="150" fill="#ece6dc" font-family="Cinzel" font-weight="700" font-size="50" text-anchor="middle">${esc(gd.name)}</text>`;
  const xs = [260, 396, 532, 668, 804, 940], y = 245;
  t += `<path d="M${xs[0]} ${y} L${xs[5]} ${y}" stroke="#c51b14" stroke-width="4" stroke-dasharray="12 9"/>`;
  xs.forEach((x, i) => {
    t += `<circle cx="${x}" cy="${y}" r="30" fill="#c51b14" stroke="#e9a52b" stroke-width="4"/><text x="${x}" y="${y + 10}" fill="#fff" font-family="Cinzel" font-weight="700" font-size="28" text-anchor="middle">${i + 1}</text>`;
  });
  t += `<text x="600" y="335" fill="#e9a52b" font-size="30" font-weight="600" text-anchor="middle" ${F}>6 Stationen · 5 Zonen · +3 % Erfahrung</text>`;
  return `<figure class="teaser" id="${gd.id}-teaser"><svg viewBox="0 0 1200 400" role="img" aria-label="Teaser">${t}</svg></figure>`;
}

document.getElementById('app').innerHTML = G.map(gd => `<section class="guide"><h1>${esc(gd.title)}</h1><p>Grafiken für den Artikel</p>
  ${teaser(gd)}${route(gd)}${gd.steps.map(s => station(gd, s)).join('')}</section>`).join('');
})();
