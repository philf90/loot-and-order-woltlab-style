#!/usr/bin/env python3
"""Teaser-Bilder der Guides (content/articles/guides) aus den Bildern des Projektverantwortlichen erzeugen.

    python3 -I scripts/build-guide-teasers.py <verzeichnis-mit-originalen>

Erwartet im Verzeichnis gemuetlicher-schlafsack.png (2172 x 724, Prüfsumme unten) und schreibt nach
content/articles/guides/teaser/:

- <id>-teaser.jpg (Artikelbild über dem Text): wie scripts/build-raid-teasers.py. Das Original hat schon das
  empfohlene Format 3 : 1 (docs/article-images.md) und wird unbeschnitten nur nach JPEG umgewandelt.
- <id>-karte.jpg (Teaser-Bild in Listen und Karten): dasselbe Bild, unverändert und unskaliert, auf einer um
  CARD_PAD Pixel oben und unten höheren Fläche in der Farbe des schon vorhandenen dunklen Außenrands. Karten zeigen
  das Bild 150 px hoch mit object-fit: cover; in der schmalsten (288 x 150) ist dann mehr Breite sichtbar, so dass der
  Schriftzug „Schlafsack Questreihe“ (x 330-1772) nicht angeschnitten wird. Rechnung: content/articles/guides/README.md.
Herkunft und Prüfung der Bildzonen: content/articles/guides/README.md, Abschnitt „Teaser-Bild“.
"""
import hashlib
import os
import sys

from PIL import Image

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.join(ROOT, 'content', 'articles', 'guides', 'teaser')
SOURCES = {
    'gemuetlicher-schlafsack': 'f3bc41120648342d9c4343a58f9d8bd3a358e201a7089a7e921500fa06f335c0',
}
SIZE = (2172, 724)
# Rand oben und unten je Bild; Farbe = Mittel der obersten 8 Zeilen des Originals (10, 8, 7), gerundet wie unten
CARD_PAD = {'gemuetlicher-schlafsack': 52}
CARD_FILL = (10, 8, 6)


def main():
    if len(sys.argv) != 2:
        sys.exit('usage: build-guide-teasers.py <verzeichnis-mit-originalen>')
    os.makedirs(OUT, exist_ok=True)
    for gid, expected in SOURCES.items():
        src = os.path.join(sys.argv[1], gid + '.png')
        with open(src, 'rb') as f:
            digest = hashlib.sha256(f.read()).hexdigest()
        if digest != expected:
            sys.exit(f'{src}: SHA-256 {digest}, erwartet {expected}')
        im = Image.open(src).convert('RGB')
        if im.size != SIZE:
            sys.exit(f'{src}: {im.size}, erwartet {SIZE}')
        dst = os.path.join(OUT, gid + '-teaser.jpg')
        im.save(dst, 'JPEG', quality=88, optimize=True, progressive=True)
        print(dst, os.path.getsize(dst), 'Byte')
        pad = CARD_PAD[gid]
        card = Image.new('RGB', (im.width, im.height + 2 * pad), CARD_FILL)
        card.paste(im, (0, pad))
        dst = os.path.join(OUT, gid + '-karte.jpg')
        card.save(dst, 'JPEG', quality=88, optimize=True, progressive=True)
        print(dst, card.size, os.path.getsize(dst), 'Byte')


if __name__ == '__main__':
    main()
