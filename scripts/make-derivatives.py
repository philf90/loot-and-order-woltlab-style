#!/usr/bin/env python3
"""Erzeugt technische Ableitungen bereits freigegebener Assets (einmalig, Ergebnis wird versioniert).

Aufruf: python3 -I scripts/make-derivatives.py

- assets/logo/guild-logo-compact-160.webp  aus assets/logo/guild-logo-compact.webp (pageLogoMobile,
  Anzeige ≤ 30 px Höhe im mobilen Header, 160 px decken auch 3x-Displays ab)
- assets/favicon/favicon-template.png + die 6 Größen, die WoltLab aus einer 512-px-Vorlage erzeugt
  (StyleAction::updateFavicons(): favicon-48x48, android-chrome-192/256/512, apple-touch-icon 180,
  mstile-150x150), aus assets/logo/favicon-512.png
- assets/textures/parchment-light.webp aus assets/textures/parchment.webp: 50 % mit #ECD9B8 aufgehellt (Pergament-
  zeilen der Forenlisten), WebP q80. Prüft danach WCAG-Kontraste der Textfarben gegen das dunkelste Prozent der
  Pixel, auch mit dem Hover-Overlay (7 % Tinte) – bricht ab, wenn ein Wert < 4,5 : 1 liegt.
- assets/backgrounds/cover-photo.jpg aus assets/backgrounds/hero-background.webp: Standard-Titelbild des Stils
  (style.xml <coverPhoto>; StyleEditor::import() übernimmt nur PNG/JPEG/GIF, daher JPEG q85, gleiche Größe)
- assets/backgrounds/header-background-md.webp aus assets/backgrounds/header-background.webp: dekorativer Kopf
  ≤ 1024 px (.pageHeaderContainer::before), 1536 px breit (768-px-Tablet bei 2x ohne Hochskalierung), WebP q75
- assets/decorations/corner-top-right-160.webp und corner-top-left-160.webp aus
  assets/decorations/corner-top-right.webp: auf die Pixel mit Alpha > 32 zugeschnitten (Box 36,3–653,621), 160 px
  (80 CSS-px bei 2x), links = horizontal gespiegelt; Eckornamente der Inhaltsfläche ab 1600 px, WebP q85
- assets/frames/sidebar-frame-9slice.webp, sidebar-title-plate.webp aus frames/sidebar-widget-frame.webp und
  assets/frames/footer-bar-560.webp aus frames/footer-bar.webp (Phase 8a-5, Details unten)
- assets/decorations/header-corner-left-1254.webp und header-corner-right-1254.webp aus
  assets/decorations/header-corner-top-left/right.webp: unten zugeschnitten (1254 × 1180), volle Breite, WebP q85;
  Kopf-Ecken ab 1600 px (Phase 8a-6, ersetzen chain-long.webp aus 8a-4)
- assets/textures/metal-256.webp aus assets/textures/metal.webp: 256 px statt 512 px (Navigationsleiste, Phase 8a-3;
  337 KB wären für eine 50-px-Leiste unverhältnismäßig), WebP q70
Die Quellen werden nur gelesen. Skalierung: Pillow, LANCZOS.
"""
import shutil
from pathlib import Path

from PIL import Image, ImageChops, ImageDraw

ROOT = Path(__file__).resolve().parent.parent
A = ROOT / "assets"

logo = Image.open(A / "logo/guild-logo-compact.webp").convert("RGBA")
logo.resize((160, 160), Image.LANCZOS).save(A / "logo/guild-logo-compact-160.webp", "WEBP", quality=90, method=6)

src = A / "logo/favicon-512.png"
fav = Image.open(src)
assert fav.size == (512, 512), fav.size
out = A / "favicon"
out.mkdir(exist_ok=True)
shutil.copyfile(src, out / "favicon-template.png")
sizes = {
    "favicon-48x48.png": 48,
    "android-chrome-192x192.png": 192,
    "android-chrome-256x256.png": 256,
    "android-chrome-512x512.png": 512,
    "apple-touch-icon.png": 180,
    "mstile-150x150.png": 150,
}
for name, size in sizes.items():
    img = fav if size == 512 else fav.resize((size, size), Image.LANCZOS)
    img.save(out / name, "PNG", optimize=True)

# Pergament: aufgehellte, kleinere Textur; Werte müssen zu src/scss/_variables.scss passen
PARCH_TINT = (0xEC, 0xD9, 0xB8)
PARCH_ALPHA = 0.5
INK, DIMMED, LINK = (0x1E, 0x0E, 0x0A), (0x4E, 0x3B, 0x2C), (0x7A, 0x11, 0x0D)
HOVER_ALPHA = 0.07  # $lo-parchment-hover: rgba($lo-ink, 0.07)

tex = Image.open(A / "textures/parchment.webp").convert("RGB")
light = Image.blend(tex, Image.new("RGB", tex.size, PARCH_TINT), PARCH_ALPHA)
light.save(A / "textures/parchment-light.webp", "WEBP", quality=80, method=6)


def lum(c):
    def ch(v):
        v /= 255
        return v / 12.92 if v <= 0.03928 else ((v + 0.055) / 1.055) ** 2.4
    return 0.2126 * ch(c[0]) + 0.7152 * ch(c[1]) + 0.0722 * ch(c[2])


check = Image.open(A / "textures/parchment-light.webp").convert("RGB")
for label, img in (("normal", check), ("hover", Image.blend(check, Image.new("RGB", check.size, INK), HOVER_ALPHA))):
    raw = img.tobytes()  # RGB, 3 Byte je Pixel (getdata() meldet Pillow 13.0.0 als veraltet, Entfernung in Pillow 14)
    px = [tuple(raw[i:i + 3]) for i in range(0, len(raw), 3)]
    ls = sorted(lum(p) for p in px)
    dark = ls[len(ls) // 100]
    mean = tuple(round(sum(p[i] for p in px) / len(ls)) for i in range(3))
    for name, col in (("ink", INK), ("dimmed", DIMMED), ("link", LINK)):
        r = (dark + 0.05) / (lum(col) + 0.05)
        print(f"parchment {label:6} mean #{mean[0]:02X}{mean[1]:02X}{mean[2]:02X} {name:6} {r:.2f} (darkest 1 %)")
        assert r >= 4.5, (label, name, r)

hero = Image.open(A / "backgrounds/hero-background.webp").convert("RGB")
assert hero.size[0] >= 500 and hero.size[1] >= 200, hero.size  # UserCoverPhoto::MIN_WIDTH/MIN_HEIGHT
hero.save(A / "backgrounds/cover-photo.jpg", "JPEG", quality=85, optimize=True)
print("cover-photo", hero.size)

header = Image.open(A / "backgrounds/header-background.webp").convert("RGB")
w = 1536
header_md = header.resize((w, round(header.size[1] * w / header.size[0])), Image.LANCZOS)
header_md.save(A / "backgrounds/header-background-md.webp", "WEBP", quality=75, method=6)
print("header-background-md", header_md.size)

corner = Image.open(A / "decorations/corner-top-right.webp").convert("RGBA")
bbox = corner.getchannel("A").point(lambda v: 255 if v > 32 else 0).getbbox()
assert bbox == (36, 3, 653, 621), bbox  # Quelle unverändert; Zuschnitt ist in _decorations.scss eingerechnet
tr = corner.crop(bbox).resize((160, 160), Image.LANCZOS)
tr.save(A / "decorations/corner-top-right-160.webp", "WEBP", quality=85, method=6)
tr.transpose(Image.FLIP_LEFT_RIGHT).save(A / "decorations/corner-top-left-160.webp", "WEBP", quality=85, method=6)
print("corner", tr.size)

# Phase 8a-6: Kopf-Ecken (decorations/header-corner-top-left/right.webp, Commit b74bd2d) ersetzen die lange Kette aus
# 8a-4 (Rückmeldung 2026-12-08: „aktuelle Ketten ersetzen bzw vorerst entfernen“). Unten auf die Pixel mit Alpha > 32
# zugeschnitten (links bis Zeile 1173, rechts bis 1178 → 1180), volle Breite 1254 px (1,65x bei höchstens 760 CSS-px
# Anzeige), WebP q85. 0.6.19 nutzte 1064 px / q80, weil die Testinstanz Pakete über ≈ 2 MiB ablehnte (0.6.18 mit
# 1254 px / q85 = 2 147 426 Byte: „größer als das PHP-Limit upload_max_filesize und/oder post_max_size“); das Limit ist
# seit 2026-12-08 auf 16M angehoben, auf der Zielseite ebenso (Angabe des Projektverantwortlichen).
# Lage der Kette im Original (gemessen, Alpha > 128): links Mitte x 214 (Glieder 189–239), rechts Mitte x 1050
# (1017–1084); Spitze unten bei y 1170 / 1175. Das rechte Bild ist kein exakter Spiegel des linken.
for side in ("left", "right"):
    corner = Image.open(A / f"decorations/header-corner-top-{side}.webp").convert("RGBA")
    assert corner.size == (1254, 1254), corner.size
    cb = corner.getchannel("A").point(lambda v: 255 if v > 32 else 0).getbbox()
    assert cb[3] <= 1180, cb
    out = corner.crop((0, 0, 1254, 1180))
    out.save(A / f"decorations/header-corner-{side}-1254.webp", "WEBP", quality=85, method=6)
    print(f"header-corner-{side}-1254", out.size, cb)

# Phase 8a-5 (Elemente aus docs/asset-addendum-step-10.md, Commit b74bd2d auf main):
# 1) Rahmen der Seitenleisten-Boxen als Nine-Slice aus frames/sidebar-widget-frame.webp. Das Bild ist ein ganzes Panel
#    (Rahmen + Titelschild + Steinfläche); als Nine-Slice umgebaut: Ausschnitt 50 px um die deckende Außenkante
#    (x 104–1345, y 125–950, gemessen), daraus Ecken 175 × 175 px und je 150 px saubere Kantenstücke (ohne die
#    Zierspitzen in der Mitte der Seiten, y 470–570, und ohne das Titelschild links oben, x 138–670). Links oben ist
#    die gespiegelte Ecke rechts oben (dort liegt im Original die Spitze des Titelschilds in der Ecke). Innenfläche
#    innerhalb der feinen Innenlinie (x 148/1299, y 178/898, Schräge 24 px) transparent: Inhalt/Pergament liegt dort.
#    Ergebnis 500 × 500 → 160 × 160 (2x für Slice 28 CSS-px; Faktor 0,16 zum Original).
frame = Image.open(A / "frames/sidebar-widget-frame.webp").convert("RGBA")
assert frame.size == (1448, 1086), frame.size
R = Image.new("RGBA", (1341, 925), (0, 0, 0, 0))
R.paste(frame.crop((54, 75, 1392, 1000)), (0, 0))
C, E = 175, 150
comp = Image.new("RGBA", (2 * C + E, 2 * C + E), (0, 0, 0, 0))
tr_c = R.crop((R.width - C, 0, R.width, C))
comp.paste(tr_c.transpose(Image.FLIP_LEFT_RIGHT), (0, 0))
comp.paste(tr_c, (C + E, 0))
comp.paste(R.crop((0, R.height - C, C, R.height)), (0, C + E))
comp.paste(R.crop((R.width - C, R.height - C, R.width, R.height)), (C + E, C + E))
comp.paste(R.crop((850 - 54, 0, 850 - 54 + E, C)), (C, 0))
comp.paste(R.crop((700 - 54, R.height - C, 700 - 54 + E, R.height)), (C, C + E))
comp.paste(R.crop((0, 300 - 75, C, 300 - 75 + E)), (0, C))
comp.paste(R.crop((R.width - C, 300 - 75, R.width, 300 - 75 + E)), (C + E, C))
x0, y0, x1, y1, ch = 95, 103, comp.width - 96, comp.height - 102, 24
mask = Image.new("L", comp.size, 255)
ImageDraw.Draw(mask).polygon([(x0 + ch, y0), (x1 - ch, y0), (x1, y0 + ch), (x1, y1 - ch), (x1 - ch, y1), (x0 + ch, y1),
                              (x0, y1 - ch), (x0, y0 + ch)], fill=0)
comp.putalpha(ImageChops.multiply(comp.getchannel("A"), mask))
comp = comp.resize((160, 160), Image.LANCZOS)
comp.save(A / "frames/sidebar-frame-9slice.webp", "WEBP", quality=88, method=6)
print("sidebar-frame-9slice", comp.size)

# 2) Titelschild aus demselben Bild (x 138–670, y 116–218): Sechseck mit spitzen Enden, außerhalb transparent
#    (Rahmen dahinter entfernt). Höhe 76 px (2x für 38 CSS-px); Enden links 52, rechts 44 Original-px → Slice 39/33 (bis 0.6.27).
#    Phase 8b (Rückmeldung 2026-12-08: „Kappen … wirken gespiegelt und verdreht und nicht einheitlich links und
#    rechts“): Das Schild im Original ist nicht spiegelsymmetrisch – Spitze links bei y 54, rechts bei y 44 (von 0–101),
#    Ende links 46 px, rechts 36 px breit, also um 180° gedreht statt gespiegelt. Seit 0.6.28 daher linkes Ende (x 0–61) links
#    und gespiegelt rechts, dazwischen die Mitte des Originals (x 62–469): 532 × 102, beide Enden gleich (Slice 39/39 bei 76 px Höhe).
plate = frame.crop((138, 116, 670, 218))
pm = Image.new("L", plate.size, 0)
ImageDraw.Draw(pm).polygon([(1, 54), (46, 1), (495, 1), (531, 44), (487, 101), (33, 101)], fill=255)
plate.putalpha(ImageChops.multiply(plate.getchannel("A"), pm))
cap = plate.crop((0, 0, 62, 102))           # linkes Ende samt Übergang (Kanten ab x 46 waagerecht)
mid = plate.crop((62, 0, 470, 102))         # Mitte des Originals (Kanten oben/unten waagerecht bis x 487)
plate = Image.new("RGBA", (532, 102), (0, 0, 0, 0))
plate.paste(cap, (0, 0))
plate.paste(mid, (62, 0))
plate.paste(cap.transpose(Image.FLIP_LEFT_RIGHT), (470, 0))
#    Phase 8b (Rückmeldung 2026-12-08 zu 0.6.30: „auf der rechten Seite passt der Hintergrund bei der Kappe nicht zum Rest
#    des Badges“): Das gespiegelte linke Ende trägt den dunklen Steingrund des linken Rands (Helligkeit innen x 470–483,
#    y 30–71: 25,1) neben dem hellen Grund am rechten Ende der Mitte (x 450–469: 50,6). Seit 0.6.31 wird in jeder Zeile
#    alles zwischen Naht (x 470) und erster heller Metallspalte (L ≥ 120 oder Alpha 0) durch die an der Naht gespiegelte
#    Mitte ersetzt – damit an der Naht stetig, auch das dunkle Band unten; 3 px vor dem Metall bleibt das Original
#    (innere Schattenlinie), Übergang über 4 px. Nachher innen 50,1.
pp, pl = plate.load(), plate.convert("L")
for y in range(plate.height):
    xb = next((x for x in range(470, plate.width) if pp[x, y][3] == 0 or pl.getpixel((x, y)) >= 120), plate.width)
    stop = xb - 3
    for x in range(470, stop):
        src, own = pp[2 * 470 - 1 - x, y], pp[x, y]
        w = 1.0 if stop - x > 4 else (stop - x) / 5
        pp[x, y] = tuple(round(src[i] * w + own[i] * (1 - w)) for i in range(3)) + (own[3],)
plate = plate.resize((396, 76), Image.LANCZOS)
plate.save(A / "frames/sidebar-title-plate.webp", "WEBP", quality=88, method=6)
print("sidebar-title-plate", plate.size)

# 3) Zierleiste des Footers: frames/footer-bar.webp auf die sichtbaren Pixel (Alpha > 32: x 11–2161, y 232–561)
#    zugeschnitten, 1120 px breit (2x für 560 CSS-px). Mitte des dunklen Bands: Zeile 355 → 123 px unter der Oberkante.
bar = Image.open(A / "frames/footer-bar.webp").convert("RGBA")
bbox = bar.getchannel("A").point(lambda v: 255 if v > 32 else 0).getbbox()
assert bbox == (11, 232, 2161, 561), bbox
bar = bar.crop(bbox).resize((1120, round(329 * 1120 / 2150)), Image.LANCZOS)
bar.save(A / "frames/footer-bar-560.webp", "WEBP", quality=85, method=6)
print("footer-bar-560", bar.size)

metal = Image.open(A / "textures/metal.webp").convert("RGB")
metal.resize((256, 256), Image.LANCZOS).save(A / "textures/metal-256.webp", "WEBP", quality=70, method=6)
print("metal-256", (256, 256))
print("ok")
