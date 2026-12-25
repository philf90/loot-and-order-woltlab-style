#!/usr/bin/env bash
# Baut das Winter-Paket (packages/winter/, docs/winter-package.md) reproduzierbar nach dist/winter/.
#
# Ausgabe:
#   dist/winter/<paket>_v<version>.tar.gz   package.xml, files.tar (images/, js/, lib/, style/), option.xml,
#                                           eventListener.xml, templateListener.xml, coreObject.xml,
#                                           templateDelete.xml, language/*.xml
#   dist/winter/SHA256SUMS
#
# Zwischenstände in build/winter-stage/ (nicht versioniert). Prüft: XML gegen die WoltLab-XSDs 6.2.9 (Commit und
# SHA-256 gepinnt wie scripts/build-roster.sh), PHP- und JavaScript-Syntax, Logiktests WinterSeason und Handler, Grafiken gleich der
# Ausgabe von scripts/generate-winter-assets.py und vom Stylesheet verwendet, Sprachvariablen in beiden Sprachen,
# Stil-Kennung gleich src/release.conf, style/*.scss mit scssphp und den Core-Mixins kompilierbar ($LO_WCF_DIR wie
# scripts/build.sh; ohne: übersprungen mit Warnung).
set -euo pipefail
# feste Sortierung unabhängig von der Umgebung; Archive byte-gleich lokal und in der CI
export LC_ALL=C

ROOT=$(cd "$(dirname "$0")/.." && pwd)
cd "$ROOT"
PKG="$ROOT/packages/winter"

# shellcheck source=/dev/null
source "$PKG/release.conf"
: "${WI_PACKAGE:?}" "${WI_VERSION:?}" "${WI_DATE:?}" "${WI_NAME:?}" "${WI_AUTHOR:?}"
export WI_PACKAGE WI_VERSION WI_DATE WI_NAME WI_AUTHOR

EPOCH=$(date -u -d "$WI_DATE 00:00:00" +%s)
TAR=(tar --sort=name --mtime="@$EPOCH" --owner=0 --group=0 --numeric-owner --format=gnu
	--mode='u+rwX,go+rX,go-w')

STAGE="$ROOT/build/winter-stage"
OUTDIR="$ROOT/dist/winter"
rm -rf "${STAGE:?}"
mkdir -p "$STAGE/package/language" "$OUTDIR"

fail() { echo "BUILD FAILED: $*" >&2; exit 1; }

# 1) package.xml aus der Vorlage, PIP-Dateien, Sprachen, Dateien
python3 -I -c '
import os, re, sys
s = open(sys.argv[1], encoding="utf-8").read()
for k in ("WI_PACKAGE", "WI_VERSION", "WI_DATE", "WI_NAME", "WI_AUTHOR"):
    s = s.replace("@@" + k + "@@", os.environ[k])
assert not re.search(r"@@[A-Z_]+@@", s), "unreplaced placeholder"
open(sys.argv[2], "w", encoding="utf-8").write(s)' "$PKG/package.xml.in" "$STAGE/package/package.xml"
cp "$PKG/option.xml" "$PKG/eventListener.xml" "$PKG/coreObject.xml" "$PKG/templateListener.xml" "$PKG/templateDelete.xml" "$STAGE/package/"
cp "$PKG"/language/*.xml "$STAGE/package/language/"
cp -r "$PKG/files" "$STAGE/files"

# 2) Prüfungen
XSD_DIR="$ROOT/build/xsd"
WCF_COMMIT=a0c961b3c1613fa115f10e6560cf8e457e707b78   # WoltLab/WCF Tag 6.2.9
declare -A XSD_SHA=(
	[types.xsd]=bb839507bd1d473838f8df63711704e4feb7c9032c75294d7e7dec1f94b9eb24
	[package.xsd]=ef32b5f1124dca1ab7e5633d2923fe38befd268525c50b69815f12ad2d1ddf92
	[language.xsd]=f00c9b25c25fc734f81c71e7ef1c7997d3790a431ae30ec2904e51abf9093f1a
	[optionTypes.xsd]=bd51d76012ef7915f5b3334c2b7a145a2d25930e6fc2bdf0d7eb8830bec29a67
	[option.xsd]=0756db4f0d6afe080d461f5bf974ddae808db160d0e84196b7e7f27af8991447
	[templateListener.xsd]=c19b69e497e90283f69c004d034daee7d8bdfd93810fa98a1a1793989c955966
	[templateDelete.xsd]=80aaae3c40e3e37da5140ae6034471396ca7545472d47ef930f44255cc62e046
	[eventListener.xsd]=28dcee0c697167d1dbb94c121b1adff9a708c49367b065af5daf27f621f0ed43
	[coreObject.xsd]=0d87478aef8cd74756cd4eb7e627ee36d26802690d5caf2fd1e88b79174a6acd
)
mkdir -p "$XSD_DIR"
for f in "${!XSD_SHA[@]}"; do
	if [[ ! -f "$XSD_DIR/$f" ]]; then
		curl -fsS --retry 3 --retry-delay 2 --retry-all-errors -o "$XSD_DIR/$f.tmp" "https://raw.githubusercontent.com/WoltLab/WCF/$WCF_COMMIT/XSD/$f"
		mv "$XSD_DIR/$f.tmp" "$XSD_DIR/$f"
	fi
	echo "${XSD_SHA[$f]}  $XSD_DIR/$f" | sha256sum -c --quiet - || fail "checksum mismatch for $f"
done
for f in package option eventListener coreObject templateListener templateDelete; do
	xmllint --noout --schema "$XSD_DIR/$f.xsd" "$STAGE/package/$f.xml"
done
for f in "$STAGE"/package/language/*.xml; do xmllint --noout --schema "$XSD_DIR/language.xsd" "$f"; done
find "$STAGE/files" -name '*.php' -print0 | xargs -0 -n1 php -l > /dev/null
find "$STAGE/files" -name '*.js' -print0 | xargs -0 -n1 node --check
php tests/winter/winter-season-test.php "$STAGE/files/lib"
php tests/winter/winter-handler-test.php "$STAGE/files/lib/system/lootandorder/winter"

python3 -I scripts/generate-winter-assets.py "$STAGE/assets-check"
diff -r "$STAGE/assets-check" "$STAGE/files/images/lootandorder/winter" \
	|| fail "images differ from scripts/generate-winter-assets.py"

WCF_DIR=${LO_WCF_DIR:-}
if [[ -n "$WCF_DIR" ]]; then
	[[ -f "$WCF_DIR/lib/system/api/autoload.php" && -f "$WCF_DIR/style/bootstrap/mixin/mediaQuery.scss" ]] \
		|| fail "LO_WCF_DIR has no scssphp/Core mixins: $WCF_DIR"
	php -r '
		require $argv[1] . "/lib/system/api/autoload.php";
		$src = "";
		foreach (glob($argv[1] . "/style/bootstrap/mixin/*.scss") as $m) { $src .= file_get_contents($m) . "\n"; }
		foreach (array_slice($argv, 2) as $f) { (new \ScssPhp\ScssPhp\Compiler())->compileString($src . file_get_contents($f)); }
		echo "scss: " . (count($argv) - 2) . " file(s) compiled – OK\n";' "$WCF_DIR" "$STAGE"/files/style/*.scss
else
	echo "WARNING: no LO_WCF_DIR given, SCSS test compile of style/*.scss skipped" >&2
fi

LO_PACKAGE=$(sed -n 's/^LO_PACKAGE=//p' src/release.conf | tr -d '"')
python3 -I - "$STAGE" "$LO_PACKAGE" <<'PY'
import re, sys, xml.etree.ElementTree as ET
from pathlib import Path
stage, style = Path(sys.argv[1]), sys.argv[2]
W = "{http://www.woltlab.com}"
langs = {f.name: {i.get("name") for i in ET.parse(f).getroot().iter(W + "item")}
         for f in sorted((stage / "package/language").glob("*.xml"))}
assert set(langs) == {"de.xml", "en.xml"}, sorted(langs)
needed = {"wcf.acp.option.category.lootandorder.winter", "wcf.acp.option.category.lootandorder.winter.description"}
options = [o.get("name") for o in ET.parse(stage / "package/option.xml").getroot().iter(W + "option")]
for o in options:
    needed |= {f"wcf.acp.option.{o}", f"wcf.acp.option.{o}.description"}
listener = (stage / "package/templateListener.xml").read_text(encoding="utf-8")
needed |= set(re.findall(r"\{lang\}([\w.]+)\{/lang\}", listener))
for name, items in langs.items():
    assert needed == items, (name, sorted(needed ^ items))

# Handler: Kennung des Stils und Optionen wie ausgeliefert
handler = (stage / "files/lib/system/lootandorder/winter/LootAndOrderWinterHandler.class.php").read_text(encoding="utf-8")
assert f"STYLE_PACKAGE = '{style}'" in handler, ("style package", style)
assert set(re.findall(r"\\(LOOTANDORDER_\w+)", handler)) == {o.upper() for o in options}

# Grafiken und Skript: verwendet und vorhanden
scss = (stage / "files/style/lootAndOrderWinter.scss").read_text(encoding="utf-8")
images = {p.name for p in (stage / "files/images/lootandorder/winter").iterdir()}
assert set(re.findall(r'"([\w-]+\.svg)"', scss)) == images, images
scripts = re.findall(r"getPath\(\)\}([\w/.]+)", listener)
assert scripts, "no script in template listener"
assert "{include" not in listener and "$__wcf->getLoot" not in listener, "eigenes Template oder Core-Objekt fehlt während der Deinstallation (0.1.2)"
# neue Optionen fehlen während der Erstinstallation noch in options.inc.php (0.1.2)
for o in options:
    assert f"\\defined('{o.upper()}')" in handler, ("no defined() guard", o)
for src in scripts:
    assert (stage / "files" / src).is_file(), src
print(f"winter: {len(options)} options, {len(needed)} phrases per language, {len(images)} images – OK")
PY

# 3) Paket
(cd "$STAGE/files" && "${TAR[@]}" -cf "$STAGE/package/files.tar" images js lib style)
OUT="${WI_PACKAGE}_v${WI_VERSION}.tar.gz"
rm -f "${OUTDIR:?}"/*.tar.gz "${OUTDIR:?}/SHA256SUMS"
(cd "$STAGE/package" && "${TAR[@]}" -cf - package.xml files.tar option.xml eventListener.xml templateListener.xml coreObject.xml templateDelete.xml language | gzip -n -9 > "$OUTDIR/$OUT")
(cd "$OUTDIR" && sha256sum "$OUT" > SHA256SUMS)
stat -c '%s bytes' "$OUTDIR/$OUT"
cat "$OUTDIR/SHA256SUMS"
