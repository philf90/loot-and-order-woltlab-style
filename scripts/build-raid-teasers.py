#!/usr/bin/env python3
"""Teaser-Bilder der Raid-Guides aus den Bildern des Projektverantwortlichen erzeugen.

    python3 -I scripts/build-raid-teasers.py <verzeichnis-mit-originalen>

Erwartet im Verzeichnis onyxias-hort.png, hyjalgipfel.png und tiefengrabhuegel.png (je 2172 x 724, Prüfsummen unten)
und schreibt content/articles/raids/teaser/<id>-teaser.jpg.

Dritte Fassung (2026-12-15): Die Originale sind schon im empfohlenen Format 3 : 1 (docs/article-images.md) mit
Raid-Name unten mittig und Schriftzug "Loot & Order" oben mittig, der Schriftzug gegenüber der zweiten Fassung tiefer
(Befund A). Sie werden unbeschnitten nur nach JPEG umgewandelt. Raid-Name und Schriftzug liegen in jeder gemessenen
Karte (288-477 x 150 px, object-fit: cover) im sichtbaren Bereich.
Zweite Fassung (gleiches Format, Schriftzug am oberen Rand): Git-Verlauf bis Commit b3f05fb.
Erste Fassung (1555 x 1011, Ausschnitt Zeilen 170-690 ohne Schrift): Git-Verlauf bis Commit 5a7d70a.
"""
import hashlib
import os
import sys

from PIL import Image

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.join(ROOT, 'content', 'articles', 'raids', 'teaser')
SOURCES = {
    'onyxias-hort': '67306eee6801d09ec26fc6adbdc91d9b5adbfeb407a3a97c16675fae1b0b1e06',
    'hyjalgipfel': '4b9a5b179a40e78f07de7dd3c016200a0f3fc584938bfe21c05a9b19f52991c8',
    'tiefengrabhuegel': '8c6afcfa283495700c67f052eb38b4f3557512620a6297b4626400555eed3740',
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
