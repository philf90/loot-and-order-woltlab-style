#!/usr/bin/env python3
"""Bereinigt echte Antworten der Blizzard-API (WoW Forever) zu Testdaten für das Repository.

Ersetzt Charakternamen, Nachnamen, Slugs und Charakter-IDs durch Platzhalter (m01 … mNN, IDs 900001 …), entfernt
Zeitstempel des letzten Logins und Erfahrungspunkte und behält die Struktur, Level, Klassen-/Volks-IDs und Ränge.
Gilde, Regelwerk und statische Spieldaten (Klassen, Völker) bleiben unverändert, weil sie nicht personenbezogen sind.

Aufruf: python3 -I scripts/sanitize-blizzard-fixtures.py <rohdaten-verzeichnis> <ziel-verzeichnis>
Erwartet im Rohdaten-Verzeichnis: guild-loot-and-order.json, guild-roster.json, guild-achievements.json,
guild-activity.json, profile-m<N>.json und status-m<N>.json (N = Position im Roster), nf.json (404-Antwort),
classes.json, races.json.
"""
import json
import pathlib
import re
import sys

src = pathlib.Path(sys.argv[1])
dst = pathlib.Path(sys.argv[2])
dst.mkdir(parents=True, exist_ok=True)

roster = json.loads((src / "guild-roster.json").read_text(encoding="utf-8"))
mapping = {}  # echter Wert -> Platzhalter (Namen, Nachnamen, Slugs, IDs)
for i, member in enumerate(roster["members"], 1):
    c = member["character"]
    tag = f"m{i:02d}"
    mapping[c["slug"]] = f"{tag}-surname"
    mapping[c["name"]] = tag.capitalize()
    if c.get("surname"):
        mapping[c["surname"]] = "Surname"
    mapping[c["id"]] = 900000 + i

DROP = {"last_login_timestamp", "experience"}


def clean(obj):
    if isinstance(obj, dict):
        return {k: clean(v) for k, v in obj.items() if k not in DROP}
    if isinstance(obj, list):
        return [clean(v) for v in obj]
    if isinstance(obj, bool):
        return obj
    if isinstance(obj, int):
        return mapping.get(obj, obj)
    if isinstance(obj, str):
        if obj in mapping:
            return mapping[obj]
        # Slugs in URLs ersetzen (…/character/<slug>[/…|?…])
        obj = re.sub(
            r"(/character/)([^/?]+)",
            lambda m: m.group(1) + str(mapping.get(m.group(2), "unknown-surname")),
            obj,
        )
        # Namen in zusammengesetzten Texten ersetzen (z. B. name_search „Vorname Nachname“), längste zuerst
        for real in sorted((k for k in mapping if isinstance(k, str)), key=len, reverse=True):
            obj = re.sub(r"\b" + re.escape(real) + r"\b", str(mapping[real]), obj, flags=re.IGNORECASE)
        return obj
    return obj


def write(name, data):
    text = json.dumps(data, ensure_ascii=False, indent=1, sort_keys=True) + "\n"
    for real in (k for k in mapping if isinstance(k, str)):
        if re.search(r"\b" + re.escape(real) + r"\b", text, re.IGNORECASE):
            sys.exit(f"{name}: unmasked value left")
    (dst / name).write_text(text, encoding="utf-8")


for name in ("guild-loot-and-order.json", "guild-roster.json", "guild-achievements.json", "guild-activity.json",
             "classes.json", "races.json", "nf.json"):
    write(name.replace("guild-loot-and-order", "guild").replace("nf", "character-not-found"),
          clean(json.loads((src / name).read_text(encoding="utf-8"))))
for i in range(1, len(roster["members"]) + 1):
    for kind in ("profile", "status"):
        write(f"character-{kind}-m{i:02d}.json", clean(json.loads((src / f"{kind}-m{i}.json").read_text(encoding="utf-8"))))
print(f"{len(list(dst.glob('*.json')))} files written to {dst}")
