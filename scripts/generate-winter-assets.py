#!/usr/bin/env python3
"""Erzeugt die Schneehauben des Winter-Pakets (packages/winter/files/images/lootandorder/winter/*.svg).

Jede Grafik besteht aus linkem Ende, nahtlos wiederholbarer Mitte und rechtem Ende für `border-image` (Breiten wie in
style/lootAndOrderWinter.scss: 56 bzw. 26 px). Feste Startwerte, die Ausgabe ist reproduzierbar.
Aufruf: scripts/generate-winter-assets.py [Zielordner]
"""
import math
import random
import sys
from pathlib import Path


def cap(end, middle, height, base, amp, drip, seed, icicles=False):
    rnd = random.Random(seed)
    phase = [rnd.random() * 2 * math.pi for _ in range(8)]
    width = 2 * end + middle

    def wave(x, k, i):  # ganze Perioden je Mitte: nahtlos
        return math.sin(2 * math.pi * k * (x - end) / middle + phase[i])

    def ease(x):  # Enden runden
        t = min(1, min(x, width - x) / end)
        return math.sqrt(1 - (1 - t) ** 2)

    def top(x):
        return base - (base - 3 - amp) * ease(x) - ease(x) * amp * (
            .5 * wave(x, 1, 0) + .3 * wave(x, 3, 1) + .2 * wave(x, 5, 2))

    def bottom(x):
        return base + ease(x) * drip * (.55 + .3 * wave(x, 2, 3) + .3 * wave(x, 5, 4) + .2 * wave(x, 9, 5))

    n = width // 4
    xs = [width * i / n for i in range(n + 1)]

    def points(pairs):
        return " ".join(f"{x:.0f} {y:.1f}" for x, y in pairs)

    lower = points((x, bottom(x)) for x in reversed(xs))
    snow = f"M{points((x, top(x)) for x in xs)}L{lower}z"
    shade = f"M{points((x, top(x) + (bottom(x) - top(x)) * .62) for x in xs)}L{lower}z"
    ice = ""
    if icicles:
        x = end * .9
        while x < width - end * .9:
            length = rnd.uniform(7, height - base - drip - 1)
            half = rnd.uniform(2, 3.4)
            y = bottom(x) - 2
            ice += f"M{x - half:.1f} {y:.1f}L{x + half:.1f} {y:.1f}L{x + .3:.1f} {y + length:.1f}z"
            x += rnd.uniform(9, 30)
        ice = f'<path d="{ice}" fill="#cfe6f7" fill-opacity=".82"/>'
    return (f'<svg xmlns="http://www.w3.org/2000/svg" width="{width}" height="{height}" viewBox="0 0 {width} {height}">'
            f'{ice}<path d="{snow}" fill="#f4f8fc"/><path d="{shade}" fill="#b9cbdd"/></svg>\n')


if __name__ == "__main__":
    out = Path(sys.argv[1]) if len(sys.argv) > 1 else (
        Path(__file__).resolve().parent.parent / "packages/winter/files/images/lootandorder/winter")
    out.mkdir(parents=True, exist_ok=True)
    (out / "cap-small.svg").write_text(cap(26, 150, 20, 13, 3, 5, 9), encoding="utf-8")
    (out / "cap-ice.svg").write_text(cap(56, 240, 46, 20, 5, 7, 4, True), encoding="utf-8")
