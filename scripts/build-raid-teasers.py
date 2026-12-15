#!/usr/bin/env python3
"""Teaser-Bilder der Raid-Guides aus den Bildern des Projektverantwortlichen erzeugen.

    python3 -I scripts/build-raid-teasers.py <verzeichnis-mit-originalen>

Erwartet im Verzeichnis onyxias-hort.png, hyjalgipfel.png und tiefengrabhuegel.png (je 2172 x 724, Prüfsummen unten)
und schreibt content/articles/raids/teaser/<id>-teaser.jpg.

Zweite Fassung (2026-12-15): Die Originale sind schon im empfohlenen Format 3 : 1 (docs/article-images.md) mit
Raid-Name unten mittig und Schriftzug "Loot & Order" oben mittig. Sie werden unbeschnitten nur nach JPEG umgewandelt.
Der Raid-Name liegt in jeder gemessenen Karte (288-477 x 150 px, object-fit: cover) im sichtbaren Bereich.
Erste Fassung (1555 x 1011, Ausschnitt Zeilen 170-690 ohne Schrift): Git-Verlauf bis Commit 5a7d70a.
"""
import hashlib
import os
import sys

from PIL import Image

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.join(ROOT, 'content', 'articles', 'raids', 'teaser')
SOURCES = {
    'onyxias-hort': '6d52d9912684ecba75cfa66062101109baa631ecd86ffc2bd0057f1922329b26',
    'hyjalgipfel': 'c71c50627010a6bde47f756c21d1838d13642d37b846f464a24c51ee411db747',
    'tiefengrabhuegel': '67f2dfa8d1ba84addc0852f6329883bd798cddd4209bba72899562b79e27f759',
}
SIZE = (2172, 724)


def main():
    if len(sys.argv) != 2:
        sys.exit('usage: build-raid-teasers.py <verzeichnis-mit-originalen>')
    os.makedirs(OUT, exist_ok=True)
    for rid, expected in SOURCES.items():
        src = os.path.join(sys.argv[1], rid + '.png')
        with open(src, 'rb') as f:
            digest = hashlib.sha256(f.read()).hexdigest()
        if digest != expected:
            sys.exit(f'{src}: SHA-256 {digest}, erwartet {expected}')
        im = Image.open(src).convert('RGB')
        if im.size != SIZE:
            sys.exit(f'{src}: {im.size}, erwartet {SIZE}')
        dst = os.path.join(OUT, rid + '-teaser.jpg')
        im.save(dst, 'JPEG', quality=88, optimize=True, progressive=True)
        print(dst, os.path.getsize(dst), 'Byte')


if __name__ == '__main__':
    main()
