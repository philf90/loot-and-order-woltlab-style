#!/usr/bin/env python3
"""Erzeugt technische Ableitungen bereits freigegebener Assets (einmalig, Ergebnis wird versioniert).

Aufruf: python3 -I scripts/make-derivatives.py

- assets/logo/guild-logo-compact-160.webp  aus assets/logo/guild-logo-compact.webp (pageLogoMobile,
  Anzeige ≤ 30 px Höhe im mobilen Header, 160 px decken auch 3x-Displays ab)
- assets/favicon/favicon-template.png + die 6 Größen, die WoltLab aus einer 512-px-Vorlage erzeugt
  (StyleAction::updateFavicons(): favicon-48x48, android-chrome-192/256/512, apple-touch-icon 180,
  mstile-150x150), aus assets/logo/favicon-512.png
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
print("ok")
