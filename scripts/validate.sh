#!/usr/bin/env bash
# Validiert die Build-Ausgabe: XML gegen die offiziellen WoltLab-XSDs (Tag 6.2.9, Commit gepinnt,
# SHA-256 geprüft) und Archivinhalte gegen die Regeln des Imports (StyleEditor::import()).
# Aufruf: scripts/validate.sh <stage-verzeichnis>   (wird von scripts/build.sh aufgerufen)
set -euo pipefail

STAGE=${1:?usage: validate.sh <stage-dir>}
ROOT=$(cd "$(dirname "$0")/.." && pwd)
XSD_DIR="$ROOT/build/xsd"
WCF_COMMIT=a0c961b3c1613fa115f10e6560cf8e457e707b78   # WoltLab/WCF Tag 6.2.9
declare -A XSD_SHA=(
	[types.xsd]=bb839507bd1d473838f8df63711704e4feb7c9032c75294d7e7dec1f94b9eb24
	[style.xsd]=eabae77fb862b1f15dcd02e946ce439bc8ff9b73751d060b5982f349053aa12c
	[styleVariables.xsd]=5fa0309c5a3478a054ccce0c03af6801285d5439a3c119803f800e0312f7d51c
	[package.xsd]=ef32b5f1124dca1ab7e5633d2923fe38befd268525c50b69815f12ad2d1ddf92
)

fail() { echo "VALIDATION FAILED: $*" >&2; exit 1; }

mkdir -p "$XSD_DIR"
for f in "${!XSD_SHA[@]}"; do
	if [[ ! -f "$XSD_DIR/$f" ]]; then
		curl -fsS -o "$XSD_DIR/$f.tmp" "https://raw.githubusercontent.com/WoltLab/WCF/$WCF_COMMIT/XSD/$f"
		mv "$XSD_DIR/$f.tmp" "$XSD_DIR/$f"
	fi
	echo "${XSD_SHA[$f]}  $XSD_DIR/$f" | sha256sum -c --quiet - || fail "checksum mismatch for $f"
done

xmllint --noout --schema "$XSD_DIR/style.xsd" "$STAGE/style/style.xml"
xmllint --noout --schema "$XSD_DIR/styleVariables.xsd" "$STAGE/style/variables.xml"
# Bekannte Abweichung: <instruction type="style" default="true"> wertet der Style-PIP aus
# (StylePackageInstallationPlugin::install(), isset), package.xsd 6.2.9 kennt das Attribut aber nicht.
# Validiert wird daher eine Kopie ohne genau dieses Attribut; sonst muss die Datei schemakonform sein.
[[ $(grep -c 'default="true"' "$STAGE/package/package.xml") -eq 1 ]] || fail "expected exactly one default=\"true\""
sed 's/<instruction type="style" default="true">/<instruction type="style">/' "$STAGE/package/package.xml" > "$STAGE/package.xsdcheck.xml"
xmllint --noout --schema "$XSD_DIR/package.xsd" "$STAGE/package.xsdcheck.xml"
rm -f "$STAGE/package.xsdcheck.xml"

# A5: <hasDarkMode> darf nicht vorkommen, auch nicht mit 0
! grep -q '<hasDarkMode' "$STAGE/style/style.xml" || fail "style.xml contains <hasDarkMode>"
[[ ! -e "$STAGE/style/variables_dark.xml" ]] || fail "variables_dark.xml must not be shipped"

# images.tar: nur erlaubte Endungen (StyleEditor::VALID_IMAGE_EXTENSIONS), keine ../
while read -r entry; do
	[[ "$entry" == */ ]] && continue
	[[ "$entry" != *../* ]] || fail "images.tar entry with ../: $entry"
	ext=${entry##*.}
	case "${ext,,}" in gif|jpg|jpeg|png|svg|xml|json|webp|ico) ;; *) fail "images.tar entry with disallowed extension: $entry" ;; esac
done < <(tar -tf "$STAGE/style/images.tar")

# jede im SCSS referenzierte Bilddatei muss in images.tar liegen
grep -oE 'lo-image\("[^"]+"\)' "$STAGE/individual.scss" | sed -E 's/lo-image\("([^"]+)"\)/\1/' | sort -u | while read -r img; do
	tar -tf "$STAGE/style/images.tar" | grep -qxF "$img" || fail "referenced image missing in images.tar: $img"
done

# files.tar: nur unterhalb von font/lootandorder/
while read -r entry; do
	[[ "$entry" == font/ || "$entry" == font/lootandorder/* ]] || fail "files.tar entry outside font/lootandorder/: $entry"
done < <(tar -tf "$STAGE/package/files.tar")

echo "validate: XML (3 files) valid against WoltLab 6.2.9 XSDs; archive rules OK"
