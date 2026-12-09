#!/usr/bin/env python3
"""Zentriert die Rahmen der Volk-Klasse-Avatare (Avatar-Paket, docs/avatar-package.md) und schreibt die 256-px-Fassungen.

Aufruf:
    python3 -I scripts/recenter-avatars.py <quellordner-512> [--check]

<quellordner-512>: die 28 Dateien `<volk>-<klasse>.png` in 512 × 512 px aus Commit 6508ab2 (Branch `main`,
`assets/avatars/horde/<volk>/512/`), flach in einem Ordner, z. B.:
    for f in $(git ls-tree -r --name-only origin/main assets/avatars/horde | grep /512/); do
        git show "origin/main:$f" > "$DIR/$(basename "$f")"; done

Befund (Rückmeldung 2026-12-08, „Letzte Aktivitäten“): Bei 15 von 28 Bildern sitzt der sechseckige Rahmen nicht in der
Bildmitte, sondern bis zu 42 px (von 512) links davon; die linke Spitze ist abgeschnitten, rechts steht ein Rest des
Nachbarbilds. Die Klassenbilder (`assets/avatars/256/*.png`, Schild auf Schwarz) sind zentriert und bleiben unverändert.

Verfahren je Bild (512 px):
1. Rahmenachse x: Spiegelachse der silbernen Rahmenlinien (Pixel mit max(RGB) > 140 und max−min < 60) in der Randzone
   außerhalb eines Kreises mit Radius 200 px um die Bildmitte (das Motiv in der Mitte ist nicht symmetrisch). Gesucht
   wird die Achse 200,0–312,0 in 0,5-px-Schritten mit der höchsten normierten Überdeckung Maske ↔ gespiegelte Maske.
2. Rahmenmitte y: erste und letzte Zeile mit ≥ 3 Rahmenpixeln in derselben Randzone.
3. Verschiebung auf die Bildmitte (255,5 | 255,5), ganzzahlig gerundet. Frei werdende Spalten werden mit der gespiegelten
   Gegenseite gefüllt (Rahmen ist achsensymmetrisch), Übergang über 8 px weich überblendet; frei werdende Zeilen (≤ 8 px,
   dunkler Grund) mit der letzten Bildzeile.
4. Verkleinerung auf 256 px mit LANCZOS (so entstanden auch die bisherigen 256-px-Fassungen: mittlere Abweichung
   0,36 von 255 je Kanal gegenüber LANCZOS aus 512 px, gemessen 2026-12-08), PNG optimiert.
Bilder mit |Δx| und |Δy| < 2 px (bei 512 px, also < 1 px bei 256 px) werden nicht angefasst.

--check: nur messen und die Tabelle ausgeben, nichts schreiben.
"""
import sys
from pathlib import Path

import numpy as np
from PIL import Image

ROOT = Path(__file__).resolve().parent.parent
OUT = ROOT / "assets/avatars/horde"
SIZE = 512
C = (SIZE - 1) / 2
FEATHER = 8
MIN_SHIFT = 2


def frame_mask(a):
    mx = a.max(2)
    mn = a.min(2)
    m = ((mx > 140) & (mx - mn < 60)).astype(float)
    yy, xx = np.mgrid[0:SIZE, 0:SIZE]
    ring = (((xx - C) / 200) ** 2 + ((yy - C) / 200) ** 2) > 1.0
    return m * ring


def axis_x(m):
    xs = np.arange(SIZE)
    best = (-1.0, C)
    for c2 in range(400, 625):
        xm = c2 - xs
        valid = (xm >= 0) & (xm < SIZE)
        a = m[:, valid]
        b = m[:, xm[valid]]
        score = (a * b).sum() / max(1.0, np.sqrt((a * a).sum() * (b * b).sum()))
        if score > best[0]:
            best = (score, c2 / 2)
    return best


def center_y(m):
    rows = np.where(m.sum(1) >= 3)[0]
    return int(rows[0]), int(rows[-1])


def recenter(a, dx, dy):
    out = np.zeros_like(a)
    # horizontal verschieben
    if dx >= 0:
        out[:, dx:] = a[:, : SIZE - dx]
    else:
        out[:, : SIZE + dx] = a[:, -dx:]
    if dx:
        mirrored = out[:, ::-1]
        if dx > 0:
            out[:, :dx] = mirrored[:, :dx]
            for i in range(FEATHER):
                x = dx + i
                w = (i + 1) / (FEATHER + 1)
                out[:, x] = w * out[:, x] + (1 - w) * mirrored[:, x]
        else:
            k = -dx
            out[:, SIZE - k:] = mirrored[:, SIZE - k:]
            for i in range(FEATHER):
                x = SIZE - k - 1 - i
                w = (i + 1) / (FEATHER + 1)
                out[:, x] = w * out[:, x] + (1 - w) * mirrored[:, x]
    # vertikal verschieben
    if dy > 0:
        out[dy:] = out[: SIZE - dy].copy()
        out[:dy] = out[dy]
    elif dy < 0:
        k = -dy
        out[: SIZE - k] = out[k:].copy()
        out[SIZE - k:] = out[SIZE - k - 1]
    return out


def main():
    args = [x for x in sys.argv[1:] if not x.startswith("--")]
    check = "--check" in sys.argv
    if len(args) != 1:
        sys.exit(__doc__)
    src = Path(args[0])
    files = sorted(src.glob("*-*.png"))
    if len(files) != 28:
        sys.exit(f"expected 28 race-class images in {src}, found {len(files)}")
    changed = 0
    for f in files:
        im = Image.open(f).convert("RGB")
        if im.size != (SIZE, SIZE):
            sys.exit(f"{f.name}: {im.size}, expected 512 × 512")
        a = np.asarray(im).astype(float)
        m = frame_mask(a)
        score, ax = axis_x(m)
        top, bot = center_y(m)
        dx = int(round(C - ax))
        dy = int(round(C - (top + bot) / 2))
        act = abs(dx) >= MIN_SHIFT or abs(dy) >= MIN_SHIFT
        print(f"{f.name:22s} axis {ax:6.1f} score {score:.3f} frame y {top:3d}-{bot:3d} shift dx {dx:+3d} dy {dy:+3d}"
              f" {'-> recenter' if act else 'unchanged'}")
        if check or not act:
            continue
        race = f.name.split("-")[0]
        dst = OUT / race / "256" / f.name
        if not dst.exists():
            sys.exit(f"target missing: {dst}")
        res = recenter(a, dx, dy)
        img = Image.fromarray(np.clip(np.rint(res), 0, 255).astype(np.uint8), "RGB")
        img.resize((256, 256), Image.LANCZOS).save(dst, "PNG", optimize=True)
        changed += 1
    print(f"{'would change' if check else 'changed'}: {changed if not check else '-'} of {len(files)}")


if __name__ == "__main__":
    main()
