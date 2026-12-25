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
		curl -fsS --retry 3 --retry-delay 2 --retry-all-errors -o "$XSD_DIR/$f.tmp" "https://raw.githubusercontent.com/WoltLab/WCF/$WCF_COMMIT/XSD/$f"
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

# jede im SCSS referenzierte Bilddatei muss in images.tar liegen. Die Liste wird einmal eingelesen: Mit
# "tar -tf | grep -q" bricht grep beim ersten Treffer ab, tar erhält SIGPIPE (141) und pipefail meldet
# zeitabhängig einen Fehler, obwohl die Datei vorhanden ist.
image_list=$(tar -tf "$STAGE/style/images.tar")
while read -r img; do
	grep -qxF "$img" <<<"$image_list" || fail "referenced image missing in images.tar: $img"
done < <(grep -oE 'lo-image\("[^"]+"\)' "$STAGE/individual.scss" | sed -E 's/lo-image\("([^"]+)"\)/\1/' | sort -u)

# coverPhoto: in style.xml genannte Datei muss neben style.xml liegen und JPEG/PNG/GIF sein
# (StyleEditor::import() prüft getimagesize(): IMAGETYPE_PNG/JPEG/GIF), mindestens 500 × 200 px (UserCoverPhoto)
cover=$(sed -n 's:.*<coverPhoto><!\[CDATA\[\(.*\)\]\]></coverPhoto>.*:\1:p' "$STAGE/style/style.xml")
if [[ -n "$cover" ]]; then
	[[ -f "$STAGE/style/$cover" ]] || fail "coverPhoto $cover missing"
	python3 -I -c '
import sys, struct
d = open(sys.argv[1], "rb").read()
if d[:8] == b"\x89PNG\r\n\x1a\n": w, h = struct.unpack(">II", d[16:24])
elif d[:6] in (b"GIF87a", b"GIF89a"): w, h = struct.unpack("<HH", d[6:10])
elif d[:2] == b"\xff\xd8":
    i = 2
    while True:
        m, ln = d[i + 1], struct.unpack(">H", d[i + 2:i + 4])[0]
        if 0xC0 <= m <= 0xCF and m not in (0xC4, 0xC8, 0xCC):
            h, w = struct.unpack(">HH", d[i + 5:i + 9]); break
        i += 2 + ln
else: sys.exit("coverPhoto: not PNG/JPEG/GIF")
sys.exit(0 if w >= 500 and h >= 200 else "coverPhoto too small: %dx%d" % (w, h))
' "$STAGE/style/$cover" || fail "coverPhoto check"
fi

# files.tar: nur unterhalb von font/lootandorder/
while read -r entry; do
	[[ "$entry" == font/ || "$entry" == font/lootandorder/* ]] || fail "files.tar entry outside font/lootandorder/: $entry"
done < <(tar -tf "$STAGE/package/files.tar")

echo "validate: XML (3 files) valid against WoltLab 6.2.9 XSDs; archive rules OK"
