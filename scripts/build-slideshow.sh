#!/usr/bin/env bash
# Baut das Slideshow-Paket (packages/slideshow/, docs/slideshow-package.md) reproduzierbar nach dist/slideshow/.
#
# Ausgabe:
#   dist/slideshow/<paket>_v<version>.tar.gz   package.xml, files.tar (acp/, js/, lib/), objectType.xml, box.xml, language/*.xml
#   dist/slideshow/SHA256SUMS
#
# Zwischenstände in build/slideshow-stage/ (nicht versioniert). Prüft: XML gegen die WoltLab-XSDs 6.2.9 (Commit und
# SHA-256 gepinnt wie scripts/build-roster.sh), PHP-Syntax, Logiktest ArticleSlide (braucht $LO_WCF_DIR; ohne: übersprungen
# mit Warnung), Sprachvariablen in beiden Sprachen, Controller und CSS-Klasse der Box, Slide-Eigenschaften gegen das Template
# des Test-Stubs.
set -euo pipefail
# feste Sortierung unabhängig von der Umgebung; Archive byte-gleich lokal und in der CI
export LC_ALL=C

ROOT=$(cd "$(dirname "$0")/.." && pwd)
cd "$ROOT"
PKG="$ROOT/packages/slideshow"

# shellcheck source=/dev/null
source "$PKG/release.conf"
: "${SL_PACKAGE:?}" "${SL_VERSION:?}" "${SL_DATE:?}" "${SL_NAME:?}" "${SL_AUTHOR:?}"
export SL_PACKAGE SL_VERSION SL_DATE SL_NAME SL_AUTHOR

EPOCH=$(date -u -d "$SL_DATE 00:00:00" +%s)
TAR=(tar --sort=name --mtime="@$EPOCH" --owner=0 --group=0 --numeric-owner --format=gnu
	--mode='u+rwX,go+rX,go-w')

STAGE="$ROOT/build/slideshow-stage"
OUTDIR="$ROOT/dist/slideshow"
rm -rf "${STAGE:?}"
mkdir -p "$STAGE/package/language" "$OUTDIR"

fail() { echo "BUILD FAILED: $*" >&2; exit 1; }

# 1) package.xml aus der Vorlage, PIP-Dateien, Sprachen, Dateien
python3 -I -c '
import os, re, sys
s = open(sys.argv[1], encoding="utf-8").read()
for k in ("SL_PACKAGE", "SL_VERSION", "SL_DATE", "SL_NAME", "SL_AUTHOR"):
    s = s.replace("@@" + k + "@@", os.environ[k])
assert not re.search(r"@@[A-Z_]+@@", s), "unreplaced placeholder"
open(sys.argv[2], "w", encoding="utf-8").write(s)' "$PKG/package.xml.in" "$STAGE/package/package.xml"
cp "$PKG/objectType.xml" "$PKG/box.xml" "$STAGE/package/"
cp "$PKG"/language/*.xml "$STAGE/package/language/"
cp -r "$PKG/files" "$STAGE/files"

# 2) Prüfungen
XSD_DIR="$ROOT/build/xsd"
WCF_COMMIT=a0c961b3c1613fa115f10e6560cf8e457e707b78   # WoltLab/WCF Tag 6.2.9
declare -A XSD_SHA=(
	[types.xsd]=bb839507bd1d473838f8df63711704e4feb7c9032c75294d7e7dec1f94b9eb24
	[package.xsd]=ef32b5f1124dca1ab7e5633d2923fe38befd268525c50b69815f12ad2d1ddf92
	[language.xsd]=f00c9b25c25fc734f81c71e7ef1c7997d3790a431ae30ec2904e51abf9093f1a
	[objectType.xsd]=738133290322d54865724ab9d8533059ff515585c8f96ad4e9f8ab67d5edf748
	[box.xsd]=09ae6e4952800854a97a3e16965d82bc19dce86128a5498c1135e8e28e326bf3
)
mkdir -p "$XSD_DIR"
for f in "${!XSD_SHA[@]}"; do
	if [[ ! -f "$XSD_DIR/$f" ]]; then
		curl -fsS --retry 6 --retry-all-errors -o "$XSD_DIR/$f.tmp" "https://raw.githubusercontent.com/WoltLab/WCF/$WCF_COMMIT/XSD/$f"
		mv "$XSD_DIR/$f.tmp" "$XSD_DIR/$f"
	fi
	echo "${XSD_SHA[$f]}  $XSD_DIR/$f" | sha256sum -c --quiet - || fail "checksum mismatch for $f"
done
for f in package objectType box; do
	xmllint --noout --schema "$XSD_DIR/$f.xsd" "$STAGE/package/$f.xml"
done
for f in "$STAGE"/package/language/*.xml; do xmllint --noout --schema "$XSD_DIR/language.xsd" "$f"; done
find "$STAGE/files" -name '*.php' -print0 | xargs -0 -n1 php -l > /dev/null

WCF_DIR=${LO_WCF_DIR:-}
if [[ -n "$WCF_DIR" ]]; then
	[[ -f "$WCF_DIR/lib/util/StringUtil.class.php" ]] || fail "LO_WCF_DIR has no Core: $WCF_DIR"
	php tests/slideshow/article-slide-test.php "$STAGE/files/lib" "$WCF_DIR/lib"
else
	echo "WARNING: no LO_WCF_DIR given, article-slide-test skipped" >&2
fi

python3 -I - "$STAGE" "$ROOT" <<'PY'
import re, sys, xml.etree.ElementTree as ET
from pathlib import Path
stage, root = Path(sys.argv[1]), Path(sys.argv[2])
W = "{http://www.woltlab.com}"
langs = {f.name: {i.get("name") for i in ET.parse(f).getroot().iter(W + "item")}
         for f in sorted((stage / "package/language").glob("*.xml"))}
assert set(langs) == {"de.xml", "en.xml"}, sorted(langs)
types = {t.findtext(W + "name"): t.findtext(W + "classname")
         for t in ET.parse(stage / "package/objectType.xml").getroot().iter(W + "type")}
needed = {"wcf.acp.box.boxController." + t for t in types}
for p in (stage / "files").rglob("*.php"):
    needed |= set(re.findall(r"'(wcf\.[\w.]+)'", p.read_text(encoding="utf-8")))
for name, items in langs.items():
    assert needed == items, (name, sorted(needed ^ items))
for cls in types.values():
    assert (stage / "files/lib" / (cls.removeprefix("wcf\\").replace("\\", "/") + ".class.php")).is_file(), cls

# Box: Controller aus diesem Paket, CSS-Klasse, die der Stil gestaltet
boxes = list(ET.parse(stage / "package/box.xml").getroot().iter(W + "box"))
scss = (root / "src/scss/_slideshow.scss").read_text(encoding="utf-8")
for b in boxes:
    assert b.findtext(W + "objectType") in types, b.get("identifier")
    assert f".box.{b.findtext(W + 'cssClassName')}" in scss, "Box ohne Regeln in _slideshow.scss"

# Alles, was das Template von einem Slide liest, muss ArticleSlide anbieten
slide = (stage / "files/lib/system/lootandorder/slideshow/ArticleSlide.class.php").read_text(encoding="utf-8")
tpl = (root / "tests/slideshow/stub-slideshow/templates/boxTeaserSlideshow.tpl").read_text(encoding="utf-8")
members = set(re.findall(r"\$slide->(\w+(?:\(\))?)", tpl))
for m in members:
    pattern = rf"public function {m[:-2]}\(" if m.endswith("()") else rf"public (?:readonly )?\w+ \${m}\b"
    assert re.search(pattern, slide), ("ArticleSlide fehlt", m)
print(f"slideshow: {len(boxes)} box, {len(needed)} phrases per language, {len(members)} slide members – OK")
PY

# 3) Paket
(cd "$STAGE/files" && "${TAR[@]}" -cf "$STAGE/package/files.tar" acp js lib)
OUT="${SL_PACKAGE}_v${SL_VERSION}.tar.gz"
rm -f "${OUTDIR:?}"/*.tar.gz "${OUTDIR:?}/SHA256SUMS"
(cd "$STAGE/package" && "${TAR[@]}" -cf - package.xml files.tar objectType.xml box.xml language | gzip -n -9 > "$OUTDIR/$OUT")
(cd "$OUTDIR" && sha256sum "$OUT" > SHA256SUMS)
stat -c '%s bytes' "$OUTDIR/$OUT"
cat "$OUTDIR/SHA256SUMS"
