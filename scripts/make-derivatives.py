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
- assets/decorations/chain-long.webp aus assets/decorations/chain.webp: Glieder 19-mal wiederholt (Periode 129 px,
  Naht Zeile 132) plus Endstück mit Speerspitze, ohne Halterung; 84 px breit (42 CSS-px bei 2x); Seitenketten ab
  1600 px (Phase 8a-4, ersetzt chain-136.webp aus 8a-3), WebP q82
- assets/textures/metal-256.webp aus assets/textures/metal.webp: 256 px statt 512 px (Navigationsleiste, Phase 8a-3;
  337 KB wären für eine 50-px-Leiste unverhältnismäßig), WebP q70
Die Quellen werden nur gelesen. Skalierung: Pillow, LANCZOS.
"""
import shutil
from pathlib import Path

from PIL import Image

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

chain = Image.open(A / "decorations/chain.webp").convert("RGBA")
cbox = chain.getchannel("A").point(lambda v: 255 if v > 32 else 0).getbbox()
assert cbox == (154, 10, 350, 715), cbox
# Glieder wiederholen sich mit 129 px Periode (mittlere Abweichung Zeile y zu y + 129 im Bereich 140–380: 2,5 / 255);
# Naht bei Zeile 132 (Abweichung 1,2 / 255). Lange Kette = 19 × Periode (Zeilen 132–260) + Rest ab Zeile 261 (zwei
# weitere Glieder und Speerspitze), ohne Halterung: Die Oberkante liegt oberhalb der Seite (_decorations.scss).
period, seam, repeats = 129, 132, 19
tile = chain.crop((0, seam, chain.width, seam + period))
rest = chain.crop((0, seam + period, chain.width, chain.height))
long = Image.new("RGBA", (chain.width, period * repeats + rest.height), (0, 0, 0, 0))
for i in range(repeats):
    long.paste(tile, (0, i * period))
long.paste(rest, (0, period * repeats))
long = long.crop((cbox[0], 0, cbox[2], long.height))  # waagerecht auf die sichtbaren Pixel
lw = 84  # 42 CSS-px bei 2x
chain_l = long.resize((lw, round(long.height * lw / long.width)), Image.LANCZOS)
chain_l.save(A / "decorations/chain-long.webp", "WEBP", quality=82, method=6)
print("chain-long", chain_l.size, long.size)

metal = Image.open(A / "textures/metal.webp").convert("RGB")
metal.resize((256, 256), Image.LANCZOS).save(A / "textures/metal-256.webp", "WEBP", quality=70, method=6)
print("metal-256", (256, 256))
print("ok")
