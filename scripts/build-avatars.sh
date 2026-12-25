#!/usr/bin/env bash
# Baut das Avatar-Paket (packages/avatars/, docs/avatar-package.md) reproduzierbar nach dist/avatars/.
#
#   scripts/build-avatars.sh
#
# Ausgabe:
#   dist/avatars/<paket>_v<version>.tar.gz   package.xml, files.tar, userOption.xml, eventListener.xml, fileDelete.xml,
#                                            language/*.xml
#   dist/avatars/SHA256SUMS
# Zwischenstände in build/avatars-stage/ (nicht versioniert). Prüft: XML gegen die WoltLab-XSDs 6.2.9 (Commit und
# SHA-256 gepinnt wie scripts/validate.sh), PHP-Syntax und Logiktest, Zuordnung Listener ↔ Bilder (jedes Bild
# vorhanden, jedes ausgelieferte Bild erreichbar), Bildgröße 256 × 256 px, Werte der Auswahlfelder = Werte in
# CharacterRules, fileDelete.xml = die bis 0.1.4 ausgelieferten Volk-Klasse-Bilder.
set -euo pipefail
# feste Sortierung (find | sort, tar --sort) unabhängig von der Umgebung; Archive byte-gleich lokal und in der CI
export LC_ALL=C

ROOT=$(cd "$(dirname "$0")/.." && pwd)
cd "$ROOT"
PKG="$ROOT/packages/avatars"

# shellcheck source=/dev/null
source "$PKG/release.conf"
: "${AV_PACKAGE:?}" "${AV_VERSION:?}" "${AV_DATE:?}" "${AV_NAME:?}" "${AV_AUTHOR:?}"
export AV_PACKAGE AV_VERSION AV_DATE AV_NAME AV_AUTHOR

EPOCH=$(date -u -d "$AV_DATE 00:00:00" +%s)
TAR=(tar --sort=name --mtime="@$EPOCH" --owner=0 --group=0 --numeric-owner --format=gnu
	--mode='u+rwX,go+rX,go-w')

STAGE="$ROOT/build/avatars-stage"
OUTDIR="$ROOT/dist/avatars"
rm -rf "$STAGE"
mkdir -p "$STAGE/package/language" "$STAGE/files/images/lootandorder/avatars" "$OUTDIR"

fail() { echo "BUILD FAILED: $*" >&2; exit 1; }

# 1) package.xml aus der Vorlage
python3 -I -c '
import os, re, sys
s = open(sys.argv[1], encoding="utf-8").read()
for k in ("AV_PACKAGE", "AV_VERSION", "AV_DATE", "AV_NAME", "AV_AUTHOR"):
    s = s.replace("@@" + k + "@@", os.environ[k])
assert not re.search(r"@@[A-Z_]+@@", s), "unreplaced placeholder"
open(sys.argv[2], "w", encoding="utf-8").write(s)' "$PKG/package.xml.in" "$STAGE/package/package.xml"
cp "$PKG/userOption.xml" "$PKG/eventListener.xml" "$PKG/fileDelete.xml" "$STAGE/package/"
cp "$PKG"/language/*.xml "$STAGE/package/language/"

# 2) files.tar: PHP-Klassen und Bilder. Ab 1.0.0 nur die Medaillons aus assets/avatars/256/ (default.png und
#    <klasse>.png; Entscheidung 2026-12-09 „Nur diese verwenden“); die Volk-Klasse-Bilder werden nicht mehr ausgeliefert.
cp -r "$PKG/files/lib" "$STAGE/files/"
cp assets/avatars/256/*.png "$STAGE/files/images/lootandorder/avatars/"

# 3) Prüfungen
XSD_DIR="$ROOT/build/xsd"
WCF_COMMIT=a0c961b3c1613fa115f10e6560cf8e457e707b78   # WoltLab/WCF Tag 6.2.9
declare -A XSD_SHA=(
	[types.xsd]=bb839507bd1d473838f8df63711704e4feb7c9032c75294d7e7dec1f94b9eb24
	[package.xsd]=ef32b5f1124dca1ab7e5633d2923fe38befd268525c50b69815f12ad2d1ddf92
	[eventListener.xsd]=28dcee0c697167d1dbb94c121b1adff9a708c49367b065af5daf27f621f0ed43
	[userOption.xsd]=1f7a0ab29736a60c6fb6280c8cc04f7da0882a9aeb45ab599a4e944ac562c7f0
	[language.xsd]=f00c9b25c25fc734f81c71e7ef1c7997d3790a431ae30ec2904e51abf9093f1a
	[optionTypes.xsd]=bd51d76012ef7915f5b3334c2b7a145a2d25930e6fc2bdf0d7eb8830bec29a67
	[fileDelete.xsd]=f0acd9291c73dcbb3bef2a371f9462877c7790e01139c6ce22487d912f925fbc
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
xmllint --noout --schema "$XSD_DIR/eventListener.xsd" "$STAGE/package/eventListener.xml"
xmllint --noout --schema "$XSD_DIR/fileDelete.xsd" "$STAGE/package/fileDelete.xml"
# Bekannte Abweichung: <askduringregistration> wertet UserOptionPackageInstallationPlugin 6.2.9 aus (Installation und
# Update), userOption.xsd 6.2.9 kennt das Element nicht. Geprüft wird eine Kopie ohne genau dieses Element; zusätzlich
# muss das Original ohne Entfernen ausschließlich an diesem Element scheitern (sonst Abbruch).
UO_CHECK="$ROOT/build/avatars-userOption-xsdcheck.xml"
grep -v '^[[:space:]]*<askduringregistration>[01]</askduringregistration>[[:space:]]*$' "$STAGE/package/userOption.xml" > "$UO_CHECK"
xmllint --noout --schema "$XSD_DIR/userOption.xsd" "$UO_CHECK"
if UO_ERR=$(xmllint --noout --schema "$XSD_DIR/userOption.xsd" "$STAGE/package/userOption.xml" 2>&1); then
	: # XSD kennt das Element inzwischen (dann Abweichung entfernen)
else
	[[ -z $(grep -v "askduringregistration\|fails to validate" <<< "$UO_ERR") ]] || fail "userOption.xml: unexpected XSD errors: $UO_ERR"
fi
for f in "$STAGE"/package/language/*.xml; do xmllint --noout --schema "$XSD_DIR/language.xsd" "$f"; done
find "$STAGE/files/lib" -name '*.php' -print0 | xargs -0 -n1 php -l > /dev/null
php tests/avatars/listener-test.php "$STAGE/files/lib" | tail -1

python3 -I - "$STAGE" <<'PY'
import re, sys, xml.etree.ElementTree as ET
from pathlib import Path
from PIL import Image
stage = Path(sys.argv[1])
php = (stage / "files/lib/system/lootandorder/CharacterRules.class.php").read_text()
race_block = re.search(r"RACE_CLASSES = \[(.*?)\];", php, re.S).group(1)
race_classes = {r: re.findall(r"'([a-z]+)'", cl) for r, cl in re.findall(r"'([a-z]+)' => \[([^\]]*)\]", race_block)}
classes = re.findall(r"'([a-z]+)'", re.search(r"const CLASSES = \[(.*?)\];", php, re.S).group(1))
imgdir = stage / "files/images/lootandorder/avatars"
shipped = {p.name for p in imgdir.glob("*.png")}
expected = {"default.png"} | {f"{c}.png" for c in classes}
assert shipped == expected, f"missing {sorted(expected - shipped)}, unreachable {sorted(shipped - expected)}"
for p in imgdir.glob("*.png"):
    assert Image.open(p).size == (256, 256), (p.name, Image.open(p).size)
assert all(set(cl) <= set(classes) for cl in race_classes.values()), "unknown class in RACE_CLASSES"
# fileDelete.xml: genau die bis 0.1.4 ausgelieferten Volk-Klasse-Bilder, keines davon wird noch ausgeliefert
deleted = {e.text for e in ET.parse(stage / "package/fileDelete.xml").getroot().iter("{http://www.woltlab.com}file")}
old = {f"images/lootandorder/avatars/{r}-{c}.png" for r, cl in race_classes.items() for c in cl}
assert deleted == old, (sorted(deleted - old), sorted(old - deleted))
assert not {d.rsplit("/", 1)[1] for d in deleted} & shipped
ns = {"w": "http://www.woltlab.com"}
root = ET.parse(stage / "package/userOption.xml").getroot()
def keys(name):
    o = root.find(f".//w:option[@name='{name}']/w:selectoptions", ns).text.strip().splitlines()
    return [l.split(":", 1)[0] for l in o]
assert keys("lootAndOrderRace") == ["0"] + sorted(race_classes), keys("lootAndOrderRace")
assert keys("lootAndOrderClass") == ["0"] + classes, keys("lootAndOrderClass")
# jede Sprachvariable der Auswahlfelder in jeder Sprachdatei vorhanden
needed = {l.split(":", 1)[1] for n in ("lootAndOrderRace", "lootAndOrderClass")
          for l in root.find(f".//w:option[@name='{n}']/w:selectoptions", ns).text.strip().splitlines()} - {"wcf.global.noDeclaration"}
needed |= {"wcf.user.option.category.profile.lootAndOrder", "wcf.user.option.lootAndOrderRace", "wcf.user.option.lootAndOrderClass",
           "wcf.user.option.error.lootAndOrderClassNotForRace"}
for lf in (stage / "package/language").glob("*.xml"):
    items = {i.get("name") for i in ET.parse(lf).getroot().iter("{http://www.woltlab.com}item")}
    assert needed <= items, (lf.name, sorted(needed - items))
print(f"avatars: {len(shipped)} images, {len(race_classes)} races, {len(classes)} classes, "
      f"{sum(map(len, race_classes.values()))} allowed combinations, {len(deleted)} files to delete on update – OK")
PY

# 4) Paket
(cd "$STAGE/files" && "${TAR[@]}" -cf "$STAGE/package/files.tar" lib images)
OUT="${AV_PACKAGE}_v${AV_VERSION}.tar.gz"
rm -f "$OUTDIR"/*.tar.gz "$OUTDIR/SHA256SUMS"
(cd "$STAGE/package" && "${TAR[@]}" -cf - package.xml files.tar userOption.xml eventListener.xml fileDelete.xml language | gzip -n -9 > "$OUTDIR/$OUT")
(cd "$OUTDIR" && sha256sum "$OUT" > SHA256SUMS)
stat -c '%s bytes' "$OUTDIR/$OUT"
cat "$OUTDIR/SHA256SUMS"
