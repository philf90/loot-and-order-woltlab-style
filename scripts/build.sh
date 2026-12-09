#!/usr/bin/env bash
# Baut das Installationspaket (A1 = b) reproduzierbar nach dist/.
#
#   scripts/build.sh [--wcf-dir DIR]
#
#   --wcf-dir DIR  WoltLab-Suite-6.2.9-Installation (WCF_DIR) für das SCSS-Testkompilat mit deren
#                  scssphp 2.1.0 und Core-Mixins; wird nur gelesen. Ohne Angabe: $LO_WCF_DIR, sonst
#                  wird das Testkompilat übersprungen (Warnung).
#
# Ausgabe:
#   dist/<paket>_v<version>.tar.gz   Paket: package.xml, files.tar (Cinzel + OFL), style.tgz
#   dist/<paket>_v<version>_import.tgz  eigenständiges Stilarchiv (ACP-Import, ohne Cinzel; Schritt 9)
#   dist/SHA256SUMS
# Zwischenstände in build/stage/ (nicht versioniert).
set -euo pipefail
# feste Sortierung (find | sort, tar --sort) unabhängig von der Umgebung; Archive byte-gleich lokal und in der CI
export LC_ALL=C

ROOT=$(cd "$(dirname "$0")/.." && pwd)
cd "$ROOT"

WCF_DIR=${LO_WCF_DIR:-}
while [[ $# -gt 0 ]]; do
	case "$1" in
		--wcf-dir) WCF_DIR=$2; shift 2 ;;
		*) echo "unknown argument: $1" >&2; exit 2 ;;
	esac
done

# shellcheck source=/dev/null
source src/release.conf
: "${LO_PACKAGE:?}" "${LO_VERSION:?}" "${LO_DATE:?}" "${LO_STYLENAME:?}" "${LO_AUTHOR:?}"
export LO_PACKAGE LO_VERSION LO_DATE LO_STYLENAME LO_AUTHOR

# feste Zeitstempel für reproduzierbare Archive
EPOCH=$(date -u -d "$LO_DATE 00:00:00" +%s)
TAR=(tar --sort=name --mtime="@$EPOCH" --owner=0 --group=0 --numeric-owner --format=gnu
	--mode='u+rwX,go+rX,go-w')

STAGE="$ROOT/build/stage"
rm -rf "$STAGE"
mkdir -p "$STAGE/style" "$STAGE/package" "$STAGE/files/font/lootandorder" "$ROOT/dist"

# 1) individualScss aus src/scss/ in der Reihenfolge von order.txt
: > "$STAGE/individual.scss"
grep -vE '^\s*(#|$)' src/scss/order.txt | while read -r partial; do
	[[ -f "src/scss/$partial" ]] || { echo "missing partial: $partial" >&2; exit 1; }
	printf '/* ---- %s ---- */\n' "$partial" >> "$STAGE/individual.scss"
	cat "src/scss/$partial" >> "$STAGE/individual.scss"
	printf '\n' >> "$STAGE/individual.scss"
done
sed -i "s/@@LO_VERSION@@/$LO_VERSION/g" "$STAGE/individual.scss"
if grep -q ']]>' "$STAGE/individual.scss"; then echo "individualScss must not contain ']]>'" >&2; exit 1; fi
if grep -qE '^\s*@(use|forward)\b' "$STAGE/individual.scss"; then echo "@use/@forward not supported by scssphp 2.1.0" >&2; exit 1; fi

# 2) Vorlagen füllen (Python statt sed: Werte enthalten '&')
fill() { python3 -I -c '
import os, re, sys
s = open(sys.argv[1], encoding="utf-8").read()
for k in ("LO_PACKAGE", "LO_VERSION", "LO_DATE", "LO_STYLENAME", "LO_AUTHOR"):
    s = s.replace("@@" + k + "@@", os.environ[k])
assert not re.search(r"@@[A-Z_]+@@", s), "unreplaced placeholder"
open(sys.argv[2], "w", encoding="utf-8").write(s)' "$1" "$2"; }
fill src/style/style.xml.in "$STAGE/style/style.xml"
fill src/package/package.xml.in "$STAGE/package/package.xml"

# 3) variables.xml = variables.base.xml + individualScss
python3 -I -c '
import sys
base = open(sys.argv[1], encoding="utf-8").read()
scss = open(sys.argv[2], encoding="utf-8").read()
assert base.count("</variables>") == 1 and "individualScss" not in base.split("-->", 1)[-1]
entry = "\t<variable name=\"individualScss\"><![CDATA[" + scss + "]]></variable>\n"
open(sys.argv[3], "w", encoding="utf-8").write(base.replace("</variables>", entry + "</variables>"))
' src/style/variables.base.xml "$STAGE/individual.scss" "$STAGE/style/variables.xml"

# 4) images.tar laut src/style/images.txt ("quelle [=> ziel]", Quelle relativ zu assets/)
mkdir -p "$STAGE/images"
while read -r line; do
	src=${line%%=>*}; src=$(echo "$src" | xargs)
	if [[ "$line" == *"=>"* ]]; then dst=$(echo "${line#*=>}" | xargs); else dst=$src; fi
	[[ -f "assets/$src" ]] || { echo "missing image: assets/$src" >&2; exit 1; }
	mkdir -p "$STAGE/images/$(dirname "$dst")"
	cp "assets/$src" "$STAGE/images/$dst"
done < <(grep -vE '^\s*(#|$)' src/style/images.txt)
cp src/style/browserconfig.xml "$STAGE/images/browserconfig.xml"
(cd "$STAGE/images" && "${TAR[@]}" -cf "$STAGE/style/images.tar" $(find . -type f -printf '%P\n' | sort))

# 5) style.tgz
# Standard-Titelbild (style.xml <coverPhoto>; StyleEditor::import() liest es aus dem Stilarchiv, nur PNG/JPEG/GIF)
cp assets/backgrounds/cover-photo.jpg "$STAGE/style/coverPhoto.jpg"
(cd "$STAGE/style" && "${TAR[@]}" -cf - style.xml variables.xml images.tar coverPhoto.jpg | gzip -n -9 > "$STAGE/package/style.tgz")

# 6) files.tar (File-PIP, Anwendung wcf → WCF_DIR/font/lootandorder/)
cp assets/fonts/cinzel-wght.woff2 assets/fonts/LICENSE-Cinzel-OFL.txt "$STAGE/files/font/lootandorder/"
(cd "$STAGE/files" && "${TAR[@]}" -cf "$STAGE/package/files.tar" font)

# 7) Validierung, Kontrastmessung und SCSS-Testkompilat
scripts/validate.sh "$STAGE"
python3 -I scripts/check-contrast.py > "$STAGE/contrast.txt" || { cat "$STAGE/contrast.txt"; echo "contrast check failed" >&2; exit 1; }
tail -1 "$STAGE/contrast.txt"
if [[ -n "$WCF_DIR" ]]; then
	php scripts/compile-scss.php "$WCF_DIR" "$STAGE/individual.scss" "$STAGE/style/variables.xml" "$STAGE/individual.css"
else
	echo "WARNING: no --wcf-dir/LO_WCF_DIR given, SCSS test compile skipped" >&2
fi

# 8) Paket und Prüfsummen
OUT="${LO_PACKAGE}_v${LO_VERSION}.tar.gz"
rm -f dist/*.tar.gz dist/SHA256SUMS
(cd "$STAGE/package" && "${TAR[@]}" -cf - package.xml files.tar style.tgz | gzip -n -9 > "$ROOT/dist/$OUT")

# 9) Eigenständiges Stilarchiv für ACP → Stile → Importieren (A1-Zusatz): gleicher Stil ohne Paket, daher ohne
#    Cinzel (der File-PIP fehlt, die Datei gäbe 404). Entfernt werden genau der @font-face-Block und der
#    Preload-Block; Überschriften fallen auf den Stapel von $lo-font-heading zurück (Georgia, Times New Roman,
#    serif). Das Paket aus 8) bleibt davon unberührt.
IMP="$STAGE/import"
mkdir -p "$IMP/style"
python3 -I -c '
import re, sys
s = open(sys.argv[1], encoding="utf-8").read()
blocks = [r"@font-face \{[^{}]*\$lo-font-file-cinzel[^{}]*\}\n", r"woltlab-suite-preload:root \{\n[^\n]*\$lo-font-file-cinzel[^\n]*\n\}\n"]
for b in blocks:
    s, n = re.subn(b, "", s)
    assert n == 1, "expected exactly one block: " + b
rest = [l for l in s.splitlines() if "lo-font-file-cinzel" in l and not l.lstrip().startswith("$lo-font-file-cinzel:")]
assert not rest, rest
open(sys.argv[2], "w", encoding="utf-8").write(s)
' "$STAGE/individual.scss" "$IMP/individual.scss"
python3 -I -c '
import sys
base = open(sys.argv[1], encoding="utf-8").read()
scss = open(sys.argv[2], encoding="utf-8").read()
entry = "\t<variable name=\"individualScss\"><![CDATA[" + scss + "]]></variable>\n"
open(sys.argv[3], "w", encoding="utf-8").write(base.replace("</variables>", entry + "</variables>"))
' src/style/variables.base.xml "$IMP/individual.scss" "$IMP/style/variables.xml"
cp "$STAGE/style/style.xml" "$STAGE/style/images.tar" "$STAGE/style/coverPhoto.jpg" "$IMP/style/"
xmllint --noout --schema "$ROOT/build/xsd/styleVariables.xsd" "$IMP/style/variables.xml"
if [[ -n "$WCF_DIR" ]]; then
	php scripts/compile-scss.php "$WCF_DIR" "$IMP/individual.scss" "$IMP/style/variables.xml" "$IMP/individual.css" >/dev/null
	! grep -qi 'cinzel-wght\|font/lootandorder' "$IMP/individual.css" || { echo "import archive still references Cinzel" >&2; exit 1; }
fi
IMPOUT="${LO_PACKAGE}_v${LO_VERSION}_import.tgz"
rm -f dist/*.tgz
(cd "$IMP/style" && "${TAR[@]}" -cf - style.xml variables.xml images.tar coverPhoto.jpg | gzip -n -9 > "$ROOT/dist/$IMPOUT")

(cd dist && sha256sum "$OUT" "$IMPOUT" > SHA256SUMS)
cat dist/SHA256SUMS
