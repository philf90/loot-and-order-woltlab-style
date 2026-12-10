#!/usr/bin/env bash
# Baut das Roster-Paket (packages/roster/, docs/roster-package.md) reproduzierbar nach dist/roster/.
#
#   scripts/build-roster.sh
#
# Ausgabe:
#   dist/roster/<paket>_v<version>.tar.gz   package.xml, files.tar, templates.tar, acptemplates.tar, option.xml, page.xml,
#                                          userMenu.xml, cronjob.xml, menuItem.xml, userGroupOption.xml, eventListener.xml,
#                                          templateListener.xml, language/*.xml
#   dist/roster/SHA256SUMS
# Zwischenstände in build/roster-stage/ (nicht versioniert). Prüft: XML gegen die WoltLab-XSDs 6.2.9 (Commit und
# SHA-256 gepinnt wie scripts/build-avatars.sh), PHP-Syntax (auch der Integrationstests), Logiktest gegen die bereinigten API-Fixtures, jede in
# PHP/Templates/XML verwendete Sprachvariable in jeder Sprachdatei, Klassen- und Volk-IDs der Fixtures übersetzt,
# Logiktests ResponseShape und Rangnamen (GuildRankNames).
set -euo pipefail
# feste Sortierung (find | sort, tar --sort) unabhängig von der Umgebung; Archive byte-gleich lokal und in der CI
export LC_ALL=C

ROOT=$(cd "$(dirname "$0")/.." && pwd)
cd "$ROOT"
PKG="$ROOT/packages/roster"

# shellcheck source=/dev/null
source "$PKG/release.conf"
: "${RO_PACKAGE:?}" "${RO_VERSION:?}" "${RO_DATE:?}" "${RO_NAME:?}" "${RO_AUTHOR:?}"
export RO_PACKAGE RO_VERSION RO_DATE RO_NAME RO_AUTHOR

EPOCH=$(date -u -d "$RO_DATE 00:00:00" +%s)
TAR=(tar --sort=name --mtime="@$EPOCH" --owner=0 --group=0 --numeric-owner --format=gnu
	--mode='u+rwX,go+rX,go-w')

STAGE="$ROOT/build/roster-stage"
OUTDIR="$ROOT/dist/roster"
rm -rf "$STAGE"
mkdir -p "$STAGE/package/language" "$STAGE/templates" "$STAGE/acptemplates" "$OUTDIR"

fail() { echo "BUILD FAILED: $*" >&2; exit 1; }

# 1) package.xml aus der Vorlage, PIP-Dateien, Sprachen
python3 -I -c '
import os, re, sys
s = open(sys.argv[1], encoding="utf-8").read()
for k in ("RO_PACKAGE", "RO_VERSION", "RO_DATE", "RO_NAME", "RO_AUTHOR"):
    s = s.replace("@@" + k + "@@", os.environ[k])
assert not re.search(r"@@[A-Z_]+@@", s), "unreplaced placeholder"
open(sys.argv[2], "w", encoding="utf-8").write(s)' "$PKG/package.xml.in" "$STAGE/package/package.xml"
cp "$PKG/option.xml" "$PKG/page.xml" "$PKG/userMenu.xml" "$PKG/cronjob.xml" "$PKG/menuItem.xml" "$PKG/userGroupOption.xml" \
	"$PKG/eventListener.xml" "$PKG/templateListener.xml" "$STAGE/package/"
cp "$PKG"/language/*.xml "$STAGE/package/language/"

# 2) files.tar (PHP-Klassen, Bootstrap, Datenbankskript), templates.tar, acptemplates.tar
cp -r "$PKG/files" "$STAGE/files"
cp "$PKG"/templates/*.tpl "$STAGE/templates/"
cp "$PKG"/acptemplates/*.tpl "$STAGE/acptemplates/"

# 3) Prüfungen
XSD_DIR="$ROOT/build/xsd"
WCF_COMMIT=a0c961b3c1613fa115f10e6560cf8e457e707b78   # WoltLab/WCF Tag 6.2.9
declare -A XSD_SHA=(
	[types.xsd]=bb839507bd1d473838f8df63711704e4feb7c9032c75294d7e7dec1f94b9eb24
	[package.xsd]=ef32b5f1124dca1ab7e5633d2923fe38befd268525c50b69815f12ad2d1ddf92
	[language.xsd]=f00c9b25c25fc734f81c71e7ef1c7997d3790a431ae30ec2904e51abf9093f1a
	[optionTypes.xsd]=bd51d76012ef7915f5b3334c2b7a145a2d25930e6fc2bdf0d7eb8830bec29a67
	[option.xsd]=0756db4f0d6afe080d461f5bf974ddae808db160d0e84196b7e7f27af8991447
	[page.xsd]=446becfc0edd978372d8ac12313d48bf0528acda64da06691989846bca642653
	[userMenu.xsd]=b316cd6495b6589f695a5e8708ecb48ce901164d519a5f51903892ec3529213f
	[cronjob.xsd]=e6f4c397ee291de2abf4687d9fb3db08c679bcad98ce074885ca60a3ba8a3f80
	[menuItem.xsd]=dbb04f0d467364d100078d1f7e735a922bc78ad8affd7703116dac3b029ca09a
	[userGroupOption.xsd]=8bb5d9c4f1295e0594d28f117f59e6bcb9673ddc6631ed201a8e1222367d31f1
	[eventListener.xsd]=28dcee0c697167d1dbb94c121b1adff9a708c49367b065af5daf27f621f0ed43
	[templateListener.xsd]=c19b69e497e90283f69c004d034daee7d8bdfd93810fa98a1a1793989c955966
)
mkdir -p "$XSD_DIR"
for f in "${!XSD_SHA[@]}"; do
	if [[ ! -f "$XSD_DIR/$f" ]]; then
		curl -fsS -o "$XSD_DIR/$f.tmp" "https://raw.githubusercontent.com/WoltLab/WCF/$WCF_COMMIT/XSD/$f"
		mv "$XSD_DIR/$f.tmp" "$XSD_DIR/$f"
	fi
	echo "${XSD_SHA[$f]}  $XSD_DIR/$f" | sha256sum -c --quiet - || fail "checksum mismatch for $f"
done
xmllint --noout --schema "$XSD_DIR/package.xsd" "$STAGE/package/package.xml"
xmllint --noout --schema "$XSD_DIR/option.xsd" "$STAGE/package/option.xml"
xmllint --noout --schema "$XSD_DIR/page.xsd" "$STAGE/package/page.xml"
xmllint --noout --schema "$XSD_DIR/userMenu.xsd" "$STAGE/package/userMenu.xml"
xmllint --noout --schema "$XSD_DIR/cronjob.xsd" "$STAGE/package/cronjob.xml"
xmllint --noout --schema "$XSD_DIR/menuItem.xsd" "$STAGE/package/menuItem.xml"
xmllint --noout --schema "$XSD_DIR/userGroupOption.xsd" "$STAGE/package/userGroupOption.xml"
xmllint --noout --schema "$XSD_DIR/eventListener.xsd" "$STAGE/package/eventListener.xml"
xmllint --noout --schema "$XSD_DIR/templateListener.xsd" "$STAGE/package/templateListener.xml"
for f in "$STAGE"/package/language/*.xml; do xmllint --noout --schema "$XSD_DIR/language.xsd" "$f"; done
find "$STAGE/files" -name '*.php' -print0 | xargs -0 -n1 php -l > /dev/null
php -l tests/roster/character-store-test.php > /dev/null
php -l tests/roster/api-client-test.php > /dev/null
php tests/roster/character-data-test.php "$STAGE/files/lib" | tail -1
php tests/roster/response-shape-test.php "$STAGE/files/lib" | tail -1
php tests/roster/slug-check-test.php "$STAGE/files/lib" | tail -1
php tests/roster/guild-rank-names-test.php "$STAGE/files/lib" | tail -1

python3 -I - "$STAGE" "$ROOT/tests/fixtures/blizzard-forever" <<'PY'
import json, re, sys, xml.etree.ElementTree as ET
from pathlib import Path
stage, fixtures = Path(sys.argv[1]), Path(sys.argv[2])
W = "{http://www.woltlab.com}"
langs = {lf.name: {i.get("name") for i in ET.parse(lf).getroot().iter(W + "item")}
         for lf in sorted((stage / "package/language").glob("*.xml"))}
assert set(langs) == {"de.xml", "en.xml"}, sorted(langs)

needed = set()
# feste Sprachvariablen in PHP und Templates; Präfixe mit Variablenanteil (".{$…}", "{$type}") werden unten aufgelöst
sources = (list((stage / "files").rglob("*.php")) + list((stage / "templates").glob("*.tpl"))
           + list((stage / "acptemplates").glob("*.tpl")))
for p in sources:
    for m in re.findall(r"wcf\.[A-Za-z0-9_.]*[A-Za-z0-9_]", p.read_text(encoding="utf-8")):
        needed.add(m)
# keine Sprachvariablen: Core-Elternknoten des Benutzermenüs; Präfixe aus "wcf.lootandorder.{$type}.{$id}" und dem
# Kommentar dazu (die vollständigen Namen kommen unten aus den Fixtures)
needed -= {"wcf.user.menu.profile", "wcf.lootandorder", "wcf.lootandorder.class", "wcf.lootandorder.race"}
# Phrasen des Core (Elternknoten im ACP-Menü, Spaltentitel); Präfix der dynamischen Abgleich-Ergebnisse
needed -= {"wcf.acp.menu.link.user.management", "wcf.user.username", "wcf.acp.lootandorder.guildSync.result", "wcf.page.pageNo"}
# Optionen: Kategorien, Optionen, Auswahlwerte
opt = ET.parse(stage / "package/option.xml").getroot()
for c in opt.iter(W + "category"):
    needed.add("wcf.acp.option.category." + c.get("name"))
for o in opt.iter(W + "option"):
    needed.add("wcf.acp.option." + o.get("name"))
    so = o.find(W + "selectoptions")
    if so is not None:
        needed |= {l.split(":", 1)[1].strip() for l in so.text.strip().splitlines()}
# Gruppenrechte: Kategorien, Optionen mit Beschreibung
ugo = ET.parse(stage / "package/userGroupOption.xml").getroot()
for c in ugo.iter(W + "category"):
    needed.add("wcf.acp.group.option.category." + c.get("name"))
for o in ugo.iter(W + "option"):
    needed |= {"wcf.acp.group.option." + o.get("name"), "wcf.acp.group.option." + o.get("name") + ".description"}
# Benutzermenü
for m in ET.parse(stage / "package/userMenu.xml").getroot().iter(W + "usermenuitem"):
    needed.add(m.get("name"))
# dynamische Teile: Nachweisarten aus CharacterStore, Klassen und Völker aus den Fixtures
store = (stage / "files/lib/system/lootandorder/CharacterStore.class.php").read_text()
for v in re.findall(r"const VERIFICATION_[A-Z]+ = '([a-z]+)'", store):
    needed.add("wcf.lootandorder.character.verification." + v)
sync = (stage / "files/lib/system/lootandorder/GuildRosterSync.class.php").read_text()
results = re.findall(r"const RESULT_[A-Z_]+ = '([A-Za-z]+)'", sync)
assert len(results) == 6, results
needed |= {"wcf.acp.lootandorder.guildSync.result." + r for r in results}
# Ergebnis der Main-Auswahl ("wcf.lootandorder.character.main.{$mainResult}"), Werte aus der Aktion
main = (stage / "files/lib/action/LootAndOrderCharacterMainAction.class.php").read_text()
mainResults = re.findall(r"\? '([a-z]+)' : '([a-z]+)'", main)
assert mainResults == [("saved", "removed")], mainResults
needed |= {"wcf.lootandorder.character.main." + r for r in mainResults[0]}
# Ergebnis von „Entfernen“ im ACP-Formular ("wcf.acp.lootandorder.assign.{$unassignResult}"), Werte aus der Aktion
unassign = (stage / "files/lib/acp/action/LootAndOrderCharacterUnassignAction.class.php").read_text()
unassignResults = re.findall(r"register\(self::SESSION_RESULT, '([a-z]+)'\)", unassign)
assert unassignResults == ["removed"], unassignResults
needed.discard("wcf.acp.lootandorder.assign")
needed |= {"wcf.acp.lootandorder.assign." + r for r in unassignResults}
# Ergebnis der 30-Tage-Aktualisierung ("wcf.acp.lootandorder.profileRefresh.result.{$…[result]}")
refresh = (stage / "files/lib/system/lootandorder/ProfileRefresh.class.php").read_text()
refreshResults = re.findall(r"const RESULT_[A-Z_]+ = '([A-Za-z]+)'", refresh)
assert sorted(refreshResults) == ["error", "notConfigured", "ok"], refreshResults
needed.discard("wcf.acp.lootandorder.profileRefresh.result")
needed |= {"wcf.acp.lootandorder.profileRefresh.result." + r for r in refreshResults}
classes = [c["id"] for c in json.load(open(fixtures / "classes.json"))["classes"]]
races = [r["id"] for r in json.load(open(fixtures / "races.json"))["races"]]
needed |= {f"wcf.lootandorder.class.{i}" for i in classes} | {f"wcf.lootandorder.race.{i}" for i in races}
# Listener: Klasse und eingebundenes Template müssen im Paket liegen
for l in ET.parse(stage / "package/eventListener.xml").getroot().iter(W + "eventlistener"):
    cls = l.find(W + "listenerclassname").text
    assert cls.startswith("wcf\\"), cls
    path = stage / "files/lib" / (cls[4:].replace("\\", "/") + ".class.php")
    assert path.is_file(), cls
for l in ET.parse(stage / "package/templateListener.xml").getroot().iter(W + "templatelistener"):
    for t in re.findall(r"\{include file='([A-Za-z0-9_]+)'\}", l.find(W + "templatecode").text):
        assert (stage / "templates" / (t + ".tpl")).is_file(), t
for name, items in langs.items():
    missing = sorted(needed - items)
    assert not missing, (name, missing)
assert langs["de.xml"] == langs["en.xml"], sorted(langs["de.xml"] ^ langs["en.xml"])
print(f"roster: {len(needed)} phrases referenced, {len(langs['de.xml'])} per language, "
      f"{len(classes)} classes, {len(races)} races translated – OK")
PY

# 4) Paket
(cd "$STAGE/files" && "${TAR[@]}" -cf "$STAGE/package/files.tar" acp lib)
(cd "$STAGE/templates" && "${TAR[@]}" -cf "$STAGE/package/templates.tar" -- *.tpl)
(cd "$STAGE/acptemplates" && "${TAR[@]}" -cf "$STAGE/package/acptemplates.tar" -- *.tpl)
OUT="${RO_PACKAGE}_v${RO_VERSION}.tar.gz"
rm -f "$OUTDIR"/*.tar.gz "$OUTDIR/SHA256SUMS"
(cd "$STAGE/package" && "${TAR[@]}" -cf - package.xml files.tar templates.tar acptemplates.tar option.xml page.xml userMenu.xml cronjob.xml menuItem.xml userGroupOption.xml eventListener.xml templateListener.xml language | gzip -n -9 > "$OUTDIR/$OUT")
(cd "$OUTDIR" && sha256sum "$OUT" > SHA256SUMS)
stat -c '%s bytes' "$OUTDIR/$OUT"
cat "$OUTDIR/SHA256SUMS"
