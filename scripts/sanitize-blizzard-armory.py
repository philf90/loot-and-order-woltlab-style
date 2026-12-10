#!/usr/bin/env python3
"""Bereinigt echte Armory-Antworten der Blizzard-API (WoW Forever) zu Testdaten für das Repository (Roster 0.8.0).

Gleiche Ersetzungen wie scripts/sanitize-blizzard-fixtures.py (Namen → M01 …, Nachnamen → Surname, Slugs →
m01-surname, Charakter-IDs → 900001 …, Position im Roster), zusätzlich:
- Bildadressen der Charakterbilder (`render.worldofwarcraft.com/…/character/<a>/<b>/<id>-<art>.<ext>`) →
  `…/character/0000/000/<platzhalter-id>-<art>.<ext>`;
- Charakter-IDs innerhalb von Texten.
Entfernt wie dort `last_login_timestamp` und `experience`. Statische Spieldaten (Items, Zauber, Talente, Berufe,
Reittiere) bleiben unverändert, weil sie nicht personenbezogen sind.

Aufruf: python3 -I scripts/sanitize-blizzard-armory.py <rohdaten-verzeichnis> <ziel-verzeichnis> <N> [<N> …]
Erwartet im Rohdaten-Verzeichnis: roster.json (Gilden-Roster) und je Position N die Dateien
a-<art>-m<N>.json für die Arten profile, equipment, character-media, statistics, pvp-summary, specializations,
professions, collections_mounts. Schreibt armory-<art>-mNN.json.
"""
import json
import pathlib
import re
import sys

src = pathlib.Path(sys.argv[1])
dst = pathlib.Path(sys.argv[2])
positions = [int(n) for n in sys.argv[3:]]
assert positions, "positions missing"
dst.mkdir(parents=True, exist_ok=True)

roster = json.loads((src / "roster.json").read_text(encoding="utf-8"))
mapping = {}
ids = {}
for i, member in enumerate(roster["members"], 1):
    c = member["character"]
    tag = f"m{i:02d}"
    mapping[c["slug"]] = f"{tag}-surname"
    mapping[c["name"]] = tag.capitalize()
    if c.get("surname"):
        mapping[c["surname"]] = "Surname"
    ids[c["id"]] = 900000 + i

DROP = {"last_login_timestamp", "experience"}
RENDER = re.compile(r"(https://render\.worldofwarcraft\.com/[^/]+/character/)\d+/\d+/(\d+)(-[a-z-]+\.(?:png|jpg))")


def clean(obj):
    if isinstance(obj, dict):
        return {k: clean(v) for k, v in obj.items() if k not in DROP}
    if isinstance(obj, list):
        return [clean(v) for v in obj]
    if isinstance(obj, bool):
        return obj
    if isinstance(obj, int):
        return ids.get(obj, obj)
    if isinstance(obj, str):
        if obj in mapping:
            return mapping[obj]
        obj = RENDER.sub(lambda m: m.group(1) + "0000/000/" + str(ids.get(int(m.group(2)), 0)) + m.group(3), obj)
        obj = re.sub(
            r"(/profile/wow/character/)([^/?]+)",
            lambda m: m.group(1) + str(mapping.get(m.group(2), "unknown-surname")),
            obj,
        )
        for real, fake in ids.items():
            obj = re.sub(r"\b" + str(real) + r"\b", str(fake), obj)
        for real in sorted((k for k in mapping if isinstance(k, str)), key=len, reverse=True):
            obj = re.sub(r"\b" + re.escape(real) + r"\b", str(mapping[real]), obj, flags=re.IGNORECASE)
        return obj
    return obj


def write(name, data):
    text = json.dumps(data, ensure_ascii=False, indent=1, sort_keys=True) + "\n"
    for real in mapping:
        if re.search(r"\b" + re.escape(real) + r"\b", text, re.IGNORECASE):
            sys.exit(f"{name}: unmasked name left")
    for real in ids:
        if re.search(r"\b" + str(real) + r"\b", text):
            sys.exit(f"{name}: unmasked id left")
    (dst / name).write_text(text, encoding="utf-8")


KINDS = ("profile", "equipment", "character-media", "statistics", "pvp-summary", "specializations", "professions",
         "collections_mounts")
count = 0
for n in positions:
    for kind in KINDS:
        write(f"armory-{kind}-m{n:02d}.json", clean(json.loads((src / f"a-{kind}-m{n}.json").read_text(encoding="utf-8"))))
        count += 1
print(f"{count} files written to {dst}")
