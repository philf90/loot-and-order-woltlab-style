#!/usr/bin/env python3
"""Teaser-Bilder der Raid-Guides aus den Bildern des Projektverantwortlichen zuschneiden.

    python3 -I scripts/build-raid-teasers.py <verzeichnis-mit-originalen>

Erwartet im Verzeichnis onyxias-hort.png, hyjalgipfel.png und tiefengrabhuegel.png (je 1555 x 1011, Prüfsummen unten)
und schreibt content/articles/raids/teaser/<id>-teaser.jpg.

Zuschnitt: volle Breite, Zeilen 170-690 (2,99 : 1). Die Artikelkarten des Core zeigen das Bild 150 px hoch mit
object-fit: cover, gemessen 288-477 px breit (1,9 : 1 bis 3,2 : 1). Der Raid-Name steht in den Originalen in Zeile
705-890 und der Schriftzug "Loot & Order" mit Wappen in Zeile 30-165; beides würde bei breiten Karten angeschnitten.
Der Ausschnitt enthält nur die Szene; den Raid-Namen zeigt die Karte als Titel darunter.
"""
import hashlib
import os
import sys

from PIL import Image

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.join(ROOT, 'content', 'articles', 'raids', 'teaser')
SOURCES = {
    'onyxias-hort': '003c24503a0be36bb59217d00d77bbe9028ff3228b0be7126fe6756000829883',
    'hyjalgipfel': 'aaa4967241857b0606fdb60e8365114860977528299c7c12826ad9cee6fc62fb',
    'tiefengrabhuegel': '83b0623748eacd6a2602a3069b159b19469eff94cba854357423557a50e3675f',
}
SIZE = (1555, 1011)
BOX = (0, 170, 1555, 690)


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
        im.crop(BOX).save(dst, 'JPEG', quality=88, optimize=True, progressive=True)
        print(dst, os.path.getsize(dst), 'Byte')


if __name__ == '__main__':
    main()
