#!/usr/bin/env bash
# Baut das Trophäen-Paket (packages/trophies/, docs/trophies-package.md) reproduzierbar nach dist/trophies/.
#
#   scripts/build-trophies.sh
#
# Ausgabe:
#   dist/trophies/<paket>_v<version>.tar.gz   package.xml, files.tar (acp/, images/, lib/)
#   dist/trophies/SHA256SUMS
# Zwischenstände in build/trophies-stage/ (nicht versioniert). Prüft: package.xml gegen die WoltLab-XSD 6.2.9 (Commit
# und SHA-256 gepinnt wie scripts/build-roster.sh), PHP-Syntax, Bilder des Inhabers (assets/trophies/128/) gegen
# docs/trophy-assets-sha256.txt, quadratisch 128 × 128 px (Core: mindestens 64 px, Hochladen im ACP verkleinert auf
# 128 px, TrophyAction::upload 6.2.9), Katalog gegen assets/trophies/manifest.json (Schlüssel, Namen, Kategorien), jede
# Bedingung gegen die Objekttypen des Core bzw. des Roster-Pakets und gegen die Felder der Roster-Bedingungsklassen,
# Entzugsregel des Inhabers (2026-12-12: Zustand wird entzogen, Erfolg bleibt).
set -euo pipefail
# feste Sortierung (find | sort, tar --sort) unabhängig von der Umgebung; Archive byte-gleich lokal und in der CI
export LC_ALL=C

ROOT=$(cd "$(dirname "$0")/.." && pwd)
cd "$ROOT"
PKG="$ROOT/packages/trophies"

# shellcheck source=/dev/null
source "$PKG/release.conf"
: "${TR_PACKAGE:?}" "${TR_VERSION:?}" "${TR_DATE:?}" "${TR_NAME:?}" "${TR_AUTHOR:?}"
export TR_PACKAGE TR_VERSION TR_DATE TR_NAME TR_AUTHOR

EPOCH=$(date -u -d "$TR_DATE 00:00:00" +%s)
TAR=(tar --sort=name --mtime="@$EPOCH" --owner=0 --group=0 --numeric-owner --format=gnu
	--mode='u+rwX,go+rX,go-w')

STAGE="$ROOT/build/trophies-stage"
OUTDIR="$ROOT/dist/trophies"
IMAGES="$STAGE/files/images/lootandorder/trophies"
rm -rf "$STAGE"
mkdir -p "$STAGE/package" "$IMAGES" "$OUTDIR"

fail() { echo "BUILD FAILED: $*" >&2; exit 1; }

# 1) package.xml aus der Vorlage
python3 -I -c '
import os, re, sys
s = open(sys.argv[1], encoding="utf-8").read()
for k in ("TR_PACKAGE", "TR_VERSION", "TR_DATE", "TR_NAME", "TR_AUTHOR"):
    s = s.replace("@@" + k + "@@", os.environ[k])
assert not re.search(r"@@[A-Z_]+@@", s), "unreplaced placeholder"
open(sys.argv[2], "w", encoding="utf-8").write(s)' "$PKG/package.xml.in" "$STAGE/package/package.xml"

# 2) files.tar: Klassen, Skript, Bilder (128 px; Prüfsummen des Inhabers)
cp -r "$PKG/files/lib" "$PKG/files/acp" "$STAGE/files/"
grep ' assets/trophies/128/' docs/trophy-assets-sha256.txt | sha256sum -c --quiet - || fail "trophy images differ from docs/trophy-assets-sha256.txt"
cp assets/trophies/128/*.png "$IMAGES/"

# 3) Prüfungen
XSD_DIR="$ROOT/build/xsd"
WCF_COMMIT=a0c961b3c1613fa115f10e6560cf8e457e707b78   # WoltLab/WCF Tag 6.2.9
declare -A XSD_SHA=(
	[types.xsd]=bb839507bd1d473838f8df63711704e4feb7c9032c75294d7e7dec1f94b9eb24
	[package.xsd]=ef32b5f1124dca1ab7e5633d2923fe38befd268525c50b69815f12ad2d1ddf92
)
mkdir -p "$XSD_DIR"
for f in "${!XSD_SHA[@]}"; do
	if [[ ! -f "$XSD_DIR/$f" ]]; then
		curl -fsS --retry 3 --retry-delay 2 --retry-all-errors -o "$XSD_DIR/$f.tmp" "https://raw.githubusercontent.com/WoltLab/WCF/$WCF_COMMIT/XSD/$f"
		mv "$XSD_DIR/$f.tmp" "$XSD_DIR/$f"
	fi
	echo "${XSD_SHA[$f]}  $XSD_DIR/$f" | sha256sum -c --quiet - || fail "checksum mismatch for $f"
done
xmllint --noout --schema "$XSD_DIR/package.xsd" "$STAGE/package/package.xml"
find "$STAGE/files" -name '*.php' -print0 | xargs -0 -n1 php -l > /dev/null
php -l tests/trophies/install-check.php > /dev/null
# Katalog als JSON (ohne Core ladbar)
php -r 'require $argv[1]; echo json_encode(["categories" => wcf\system\lootandorder\trophy\TrophyCatalog::CATEGORIES,
	"trophies" => wcf\system\lootandorder\trophy\TrophyCatalog::trophies()], JSON_UNESCAPED_UNICODE);' \
	"$STAGE/files/lib/system/lootandorder/trophy/TrophyCatalog.class.php" > "$STAGE/catalog.json"

python3 -I - "$STAGE" "$ROOT" <<'PY'
import json, re, sys, xml.etree.ElementTree as ET
from pathlib import Path
from PIL import Image
stage, root = Path(sys.argv[1]), Path(sys.argv[2])
cat = json.loads((stage / "catalog.json").read_text(encoding="utf-8"))
trophies, categories = cat["trophies"], cat["categories"]
manifest = json.loads((root / "assets/trophies/manifest.json").read_text(encoding="utf-8"))
man = {t["id"]: t for t in manifest["trophies"]}

# Katalog = Manifest: gleiche Schlüssel, deutscher Titel = Name, Kategorie = Kategoriename
assert list(trophies) == list(man), ("order/keys differ", sorted(set(trophies) ^ set(man)))
for key, t in trophies.items():
    assert t["title"][0] == man[key]["name"], (key, t["title"][0], man[key]["name"])
    assert categories[t["category"]][0] == man[key]["category"], (key, t["category"], man[key]["category"])
    assert all(isinstance(x, str) and x.strip() for x in t["title"] + t["description"]), key
    assert len(t["title"]) == 2 and len(t["description"]) == 2, key

# Bilder: genau eines je Trophäe, quadratisch 128 px
imgdir = stage / "files/images/lootandorder/trophies"
shipped = {p.stem for p in imgdir.glob("*.png")}
assert shipped == set(trophies), ("images", sorted(shipped ^ set(trophies)))
for p in imgdir.glob("*.png"):
    assert Image.open(p).size == (128, 128), (p.name, Image.open(p).size)

# Bedingungen: Objekttypen des Core (Definition com.woltlab.wcf.condition.trophy, 6.2.9) und des Roster-Pakets
core = {"com.woltlab.wcf.activityPoints", "com.woltlab.wcf.likesReceived", "com.woltlab.wcf.trophyPoints",
        "com.woltlab.wcf.registrationDateInterval"}
ns = {"w": "http://www.woltlab.com"}
rosterTypes = {}
for t in ET.parse(root / "packages/roster/objectType.xml").getroot().iterfind(".//w:type", ns):
    if t.findtext("w:definitionname", namespaces=ns) == "com.woltlab.wcf.condition.trophy":
        rosterTypes[t.findtext("w:name", namespaces=ns)] = t.findtext("w:classname", namespaces=ns)
assert len(rosterTypes) == 8, rosterTypes
condDir = root / "packages/roster/files/lib/system/condition"
fields = {}
for name, cls in rosterTypes.items():
    php = (condDir / (cls.rsplit("\\", 1)[1] + ".class.php")).read_text(encoding="utf-8")
    body = re.search(r"function fields\(\): array\s*\{(.*?)\n    \}", php, re.S).group(1)
    fields[name] = dict(re.findall(r"'(\w+)' => \[\s*'type' => '(\w+)'", body))
    assert fields[name], name
php_types = {"int": int, "bool": int, "select": str, "multi": list}
game = (root / "packages/roster/files/lib/system/lootandorder/GameData.class.php").read_text(encoding="utf-8")
professions = set(re.findall(r"\d+", re.search(r"const PROFESSIONS = \[(.*?)\];", game, re.S).group(1)))
used = set()
for key, t in trophies.items():
    t["conditions"] = t["conditions"] or {}   # PHP [] wird in JSON zur Liste
    assert t["auto"] == bool(t["conditions"]), key
    assert not (t["revoke"] and not t["auto"]), key
    for name, data in t["conditions"].items():
        used.add(name)
        if name in core:
            assert set(data) == {"greaterThan"} and isinstance(data["greaterThan"], int) and data["greaterThan"] >= 0, (key, data)
            continue
        assert name in rosterTypes, (key, name)
        for f, v in data.items():
            assert f in fields[name], (key, name, f)
            assert isinstance(v, php_types[fields[name][f]]), (key, name, f, v)
            if fields[name][f] == "bool":
                assert v == 1, (key, f, v)   # Formular speichert gesetzte Felder als 1, leere gar nicht
        if name.endswith(".profession"):
            assert data["profession"] == "primary" or data["profession"] in professions, (key, data)
assert set(rosterTypes) <= used, ("roster condition without trophy", sorted(set(rosterTypes) - used))

# Entzugsregel des Inhabers (2026-12-12): Rang, Rolle, Verknüpfung, Mitgliedschaft (Zustand) werden entzogen;
# Stufe, Beruf, Treue (Erfolg) bleiben
state = {"blut-und-ehre", "unter-dem-banner", "grossfamilie", "frisch-aufgestiegen", "schildwall", "heilende-haende",
         "vielseitig", "einziger-seiner-art", "gildenleitung", "offizier"} | {k for k in trophies if k.startswith("klassenwappen-")}
revoked = {k for k, t in trophies.items() if t["revoke"]}
assert revoked == state, ("revoke", sorted(revoked ^ state))
manual = [k for k, t in trophies.items() if not t["auto"]]
print(f"trophies: {len(trophies)} trophies in {len(categories)} categories, {len(trophies) - len(manual)} automatic "
      f"({len(revoked)} revocable), {len(manual)} manual, {len(shipped)} images, "
      f"{len(used & core)} core and {len(used & set(rosterTypes))} roster conditions – OK")
PY

# 4) Paket
(cd "$STAGE/files" && "${TAR[@]}" -cf "$STAGE/package/files.tar" acp images lib)
OUT="${TR_PACKAGE}_v${TR_VERSION}.tar.gz"
rm -f "$OUTDIR"/*.tar.gz "$OUTDIR/SHA256SUMS"
(cd "$STAGE/package" && "${TAR[@]}" -cf - package.xml files.tar | gzip -n -9 > "$OUTDIR/$OUT")
(cd "$OUTDIR" && sha256sum "$OUT" > SHA256SUMS)
stat -c '%s bytes' "$OUTDIR/$OUT"
cat "$OUTDIR/SHA256SUMS"
