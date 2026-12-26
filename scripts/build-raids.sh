#!/usr/bin/env bash
# Baut das Raid-Paket (packages/raids/, docs/raids-package.md) reproduzierbar nach dist/raids/.
#
# Ausgabe:
#   dist/raids/<paket>_v<version>.tar.gz   package.xml, files.tar (acp/, lib/, style/), templates.tar, acptemplates.tar,
#                                          coreObject.xml, userGroupOption.xml, templateListener.xml, cronjob.xml,
#                                          eventListener.xml, language/*.xml
#   dist/raids/SHA256SUMS
#
# Zwischenstände in build/raids-stage/ (nicht versioniert). Prüft: XML gegen die WoltLab-XSDs 6.2.9 (Commit und
# SHA-256 gepinnt wie scripts/build-roster.sh), PHP-Syntax, Logiktest RaidRoster, jede verwendete Sprachvariable in
# beiden Sprachen (Variablen des Roster-Pakets gegen dessen Sprachdateien), Template-Tags nur aus einer bekannten Liste,
# jedes eingebundene Template vorhanden (eigenes oder des Roster-Pakets), Skripte in Templates syntaktisch gültig
# (node --check), jeder RPC-Endpunkt im Bootstrap registriert, style/*.scss mit scssphp und den Core-Mixins
# kompilierbar ($LO_WCF_DIR wie scripts/build.sh; ohne: übersprungen mit Warnung).
set -euo pipefail
# feste Sortierung (find | sort, tar --sort) unabhängig von der Umgebung; Archive byte-gleich lokal und in der CI
export LC_ALL=C

ROOT=$(cd "$(dirname "$0")/.." && pwd)
cd "$ROOT"
PKG="$ROOT/packages/raids"

# shellcheck source=/dev/null
source "$PKG/release.conf"
: "${RA_PACKAGE:?}" "${RA_VERSION:?}" "${RA_DATE:?}" "${RA_NAME:?}" "${RA_AUTHOR:?}"
export RA_PACKAGE RA_VERSION RA_DATE RA_NAME RA_AUTHOR

EPOCH=$(date -u -d "$RA_DATE 00:00:00" +%s)
TAR=(tar --sort=name --mtime="@$EPOCH" --owner=0 --group=0 --numeric-owner --format=gnu
	--mode='u+rwX,go+rX,go-w')

STAGE="$ROOT/build/raids-stage"
OUTDIR="$ROOT/dist/raids"
rm -rf "$STAGE"
mkdir -p "$STAGE/package/language" "$STAGE/templates" "$STAGE/acptemplates" "$OUTDIR"

fail() { echo "BUILD FAILED: $*" >&2; exit 1; }

# 1) package.xml aus der Vorlage, PIP-Dateien, Sprachen
python3 -I -c '
import os, re, sys
s = open(sys.argv[1], encoding="utf-8").read()
for k in ("RA_PACKAGE", "RA_VERSION", "RA_DATE", "RA_NAME", "RA_AUTHOR"):
    s = s.replace("@@" + k + "@@", os.environ[k])
assert not re.search(r"@@[A-Z_]+@@", s), "unreplaced placeholder"
open(sys.argv[2], "w", encoding="utf-8").write(s)' "$PKG/package.xml.in" "$STAGE/package/package.xml"
cp "$PKG/coreObject.xml" "$PKG/userGroupOption.xml" "$PKG/templateListener.xml" "$PKG/cronjob.xml" "$PKG/eventListener.xml" "$STAGE/package/"
cp "$PKG"/language/*.xml "$STAGE/package/language/"

# 2) files.tar (PHP-Klassen, Bootstrap, Datenbank- und Installationsskript, style/*.scss), templates.tar, acptemplates.tar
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
	[userGroupOption.xsd]=8bb5d9c4f1295e0594d28f117f59e6bcb9673ddc6631ed201a8e1222367d31f1
	[templateListener.xsd]=c19b69e497e90283f69c004d034daee7d8bdfd93810fa98a1a1793989c955966
	[coreObject.xsd]=0d87478aef8cd74756cd4eb7e627ee36d26802690d5caf2fd1e88b79174a6acd
	[cronjob.xsd]=e6f4c397ee291de2abf4687d9fb3db08c679bcad98ce074885ca60a3ba8a3f80
	[eventListener.xsd]=28dcee0c697167d1dbb94c121b1adff9a708c49367b065af5daf27f621f0ed43
)
mkdir -p "$XSD_DIR"
for f in "${!XSD_SHA[@]}"; do
	if [[ ! -f "$XSD_DIR/$f" ]]; then
		curl -fsS --retry 6 --retry-all-errors -o "$XSD_DIR/$f.tmp" "https://raw.githubusercontent.com/WoltLab/WCF/$WCF_COMMIT/XSD/$f"
		mv "$XSD_DIR/$f.tmp" "$XSD_DIR/$f"
	fi
	echo "${XSD_SHA[$f]}  $XSD_DIR/$f" | sha256sum -c --quiet - || fail "checksum mismatch for $f"
done
xmllint --noout --schema "$XSD_DIR/package.xsd" "$STAGE/package/package.xml"
xmllint --noout --schema "$XSD_DIR/userGroupOption.xsd" "$STAGE/package/userGroupOption.xml"
xmllint --noout --schema "$XSD_DIR/templateListener.xsd" "$STAGE/package/templateListener.xml"
xmllint --noout --schema "$XSD_DIR/coreObject.xsd" "$STAGE/package/coreObject.xml"
xmllint --noout --schema "$XSD_DIR/cronjob.xsd" "$STAGE/package/cronjob.xml"
xmllint --noout --schema "$XSD_DIR/eventListener.xsd" "$STAGE/package/eventListener.xml"
for f in "$STAGE"/package/language/*.xml; do xmllint --noout --schema "$XSD_DIR/language.xsd" "$f"; done
find "$STAGE/files" -name '*.php' -print0 | xargs -0 -n1 php -l > /dev/null
php -l tests/raids/raid-roster-test.php > /dev/null
php tests/raids/raid-roster-test.php "$STAGE/files/lib" | tail -1

# Stil-Dateien: der StyleCompiler nimmt nur style/<name>.scss aus dem Datei-Log (StyleCompiler::getFiles, 6.2.9)
for f in "$STAGE"/files/style/*; do
	[[ "$(basename "$f")" =~ ^[a-zA-Z0-9.-]+\.scss$ ]] || fail "style file not compiled by WoltLab: $f"
done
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

# Skripte in Templates: Inhalt jedes <script> ohne Template-Tags muss gültiges JavaScript sein
mkdir -p "$STAGE/js-check"
python3 -I - "$STAGE" <<'PY'
import re, sys
from pathlib import Path
stage = Path(sys.argv[1])
n = 0
for t in sorted((stage / "templates").glob("*.tpl")):
    for i, body in enumerate(re.findall(r"<script[^>]*>(.*?)</script>", t.read_text(encoding="utf-8"), re.S)):
        # Template-Tags (z. B. {$var}) kämen vom Compiler; in diesen Skripten nicht erwartet
        assert not re.search(r"\{(?=\S)[^}]*?(?<=\S)\}", body.replace("{}", "")), (t.name, "template tag in script")
        (stage / "js-check" / f"{t.stem}-{i}.js").write_text(body, encoding="utf-8")
        n += 1
assert n >= 2, n
PY
for f in "$STAGE"/js-check/*.js; do node --check "$f" || fail "JavaScript syntax: $f"; done

python3 -I - "$STAGE" "$ROOT/packages/roster" <<'PY'
import re, sys, xml.etree.ElementTree as ET
from pathlib import Path
stage, roster = Path(sys.argv[1]), Path(sys.argv[2])
W = "{http://www.woltlab.com}"
def items(path):
    return {i.get("name") for i in ET.parse(path).getroot().iter(W + "item")}
langs = {lf.name: items(lf) for lf in sorted((stage / "package/language").glob("*.xml"))}
assert set(langs) == {"de.xml", "en.xml"}, sorted(langs)
assert langs["de.xml"] == langs["en.xml"], sorted(langs["de.xml"] ^ langs["en.xml"])
rosterLang = {name: items(roster / "language" / name) for name in ("de.xml", "en.xml")}

tpls = sorted((stage / "templates").glob("*.tpl")) + sorted((stage / "acptemplates").glob("*.tpl"))
php = sorted((stage / "files").rglob("*.php"))
needed = set()
for p in php + tpls:
    for m in re.findall(r"(?<![A-Za-z0-9_.$])wcf\.[A-Za-z0-9_.]*[A-Za-z0-9_]", p.read_text(encoding="utf-8")):
        needed.add(m)
# keine Sprachvariablen: Muster und Kategorie der Raid-Namen (TI18nDatabaseObjectAction), Präfixe mit Variablenanteil,
# Elternknoten des Core im ACP-Menü, Phrasen des Core
needed -= {"wcf.lootandorder.raid.title.raid", "wcf.lootandorder.raid", "wcf.lootandorder.role",
           "wcf.lootandorder.specialization", "wcf.lootandorder.raid.roster.warning", "wcf.acp.lootandorder.raid",
           "wcf.acp.menu.link.application", "wcf.global.objectID", "wcf.global.showOrder", "wcf.global.button.delete",
           "wcf.lootandorder.raid.buff", "wcf.lootandorder.raid.effects", "wcf.lootandorder.raid.effects.state",
           "wcf.lootandorder.raid.effects.source"}
# dynamische Teile: Warnungen aus RaidRoster, Gruppenrechte
roster_php = (stage / "files/lib/system/lootandorder/raid/RaidRoster.class.php").read_text()
warnings = set(re.findall(r"'key' => '([A-Za-z]+)'", roster_php))
assert warnings == {"roleOver", "overSize", "companions", "ineligible", "leaderNotConfirmed"}, warnings
needed |= {"wcf.lootandorder.raid.roster.warning." + w for w in warnings}
# Buffs und Werkzeuge (E21–E25): Namen je Schlüssel aus RaidBuffs::EFFECTS, Arten, Zustände und Quellen
buffs_php = (stage / "files/lib/system/lootandorder/raid/RaidBuffs.class.php").read_text()
effects = re.findall(r"^\s+'([A-Za-z]+)' => \[self::KIND_", buffs_php, re.M)
assert len(effects) == 14 and len(set(effects)) == 14, effects
needed |= {"wcf.lootandorder.raid.buff." + e for e in effects}
for prefix, group in (("effects", "KIND"), ("effects.source", "SOURCE"), ("effects.state", "STATE")):
    values = re.findall(rf"public const {group}_[A-Z]+ = '([a-z]+)';", buffs_php)
    assert values, group
    needed |= {f"wcf.lootandorder.raid.{prefix}.{v}" for v in values}
needed |= {f"wcf.acp.lootandorder.raid.{a}" for a in ("add", "edit")}
needed |= {f"wcf.lootandorder.raid.edit.decision.{d}" for d in ("yes", "maybe", "no")}
for o in ET.parse(stage / "package/userGroupOption.xml").getroot().iter(W + "option"):
    needed |= {"wcf.acp.group.option." + o.get("name"), "wcf.acp.group.option." + o.get("name") + ".description"}
# Sprachvariablen des Roster-Pakets (vorausgesetzt): Rollen und Spezialisierungen
external = {"wcf.lootandorder.role." + r for r in ("tank", "healer", "damage")}
gamedata = (roster / "files/lib/system/lootandorder/GameData.class.php").read_text()
specs = set(re.findall(r"(\d+) => \[self::ROLE_", gamedata))
assert len(specs) == 27, len(specs)
external |= {"wcf.lootandorder.specialization." + s for s in specs}
for name in ("de.xml", "en.xml"):
    missing = sorted(external - rosterLang[name])
    assert not missing, ("roster", name, missing)
    missing = sorted(needed - langs[name])
    assert not missing, (name, missing)

# Template-Tags: nur bekannte Tags (Tippfehler fielen sonst erst beim Kompilieren auf der Instanz auf)
known = {"if", "else", "elseif", "/if", "foreach", "/foreach", "include", "assign", "lang", "/lang", "user", "icon",
         "implode", "/implode", "event", "link", "/link", "unsafe", "time"}
tags = 0
for t in tpls:
    s = re.sub(r"\{\*.*?\*\}", "", t.read_text(encoding="utf-8"), flags=re.S)
    s = re.sub(r"<script[^>]*>.*?</script>", "", s, flags=re.S)
    for tag in re.findall(r"\{(?=\S)(.*?)(?<=\S)\}", s, re.S):
        tags += 1
        if tag.startswith(("$", "#$")):
            continue
        name = re.match(r"(/?[a-z]+)", tag).group(1)
        assert name in known, (t.name, tag)
    for inc in re.findall(r"\{include file='([A-Za-z0-9_]+)'", s):
        assert (stage / t.parent.name / f"{inc}.tpl").is_file() or (roster / "templates" / f"{inc}.tpl").is_file() \
            or inc in ("header", "footer"), (t.name, inc)
# Template-Listener: Handler-Variable abgesichert (K18), aufgerufene Methoden und gerenderte Templates vorhanden
handler_php = (stage / "files/lib/system/lootandorder/raid/LootAndOrderRaidHandler.class.php").read_text()
for inc in re.findall(r"'(__lootAndOrderRaid\w+)'", handler_php):
    assert (stage / "templates" / f"{inc}.tpl").is_file(), inc
for l in ET.parse(stage / "package/templateListener.xml").getroot().iter(W + "templatelistener"):
    code = l.find(W + "templatecode").text
    assert code.startswith("{if $lootAndOrderRaidHandler|isset"), l.get("name")
    for method in re.findall(r"\$lootAndOrderRaidHandler->(\w+)", code):
        assert f"public function {method}(" in handler_php, method

# Event-Listener und Cronjobs: Klassen vorhanden
for xml_name, tag, field in (("eventListener.xml", "eventlistener", "listenerclassname"), ("cronjob.xml", "cronjob", "classname")):
    for e in ET.parse(stage / "package" / xml_name).getroot().iter(W + tag):
        cls = e.find(W + field).text
        assert (stage / "files/lib" / (cls.split("\\", 1)[1].replace("\\", "/") + ".class.php")).is_file(), (xml_name, cls)
# RPC-Endpunkte: jede Klasse unter system/endpoint ist im Bootstrap registriert
boot = (stage / "files/lib/bootstrap/de.pf90.lootandorder.raids.php").read_text()
endpoints = sorted(p.name[:-len(".class.php")] for p in (stage / "files/lib/system/endpoint").rglob("*.class.php"))
for e in endpoints:
    assert f"new {e}()" in boot, ("endpoint not registered", e)
# Core-Objekt nur noch entfernen (ab 0.3.0, K18); Templates greifen nicht mehr über $__wcf darauf zu
core = ET.parse(stage / "package/coreObject.xml").getroot()
assert core.find(f"{W}import") is None and core.find(f"{W}delete/{W}coreobject") is not None, "coreObject.xml"
for f in tpls + [stage / "package/templateListener.xml"]:
    assert "getLootAndOrderRaidHandler" not in f.read_text(encoding="utf-8"), f.name
# jede Anweisung der package.xml liegt im Paket (die Dateiliste unten ist fest)
packed = {"files.tar", "templates.tar", "acptemplates.tar", "coreObject.xml", "userGroupOption.xml", "templateListener.xml",
          "cronjob.xml", "eventListener.xml", "language/*.xml"}
for ins in ET.parse(stage / "package/package.xml").getroot().iter(W + "instruction"):
    assert ins.text in packed or (stage / "files" / ins.text).is_file(), ("instruction not packed", ins.text)
print(f"raids: {len(needed)} phrases referenced, {len(langs['de.xml'])} per language, {len(external)} roster phrases, "
      f"{tags} template tags, {len(endpoints)} endpoints – OK")
PY

# 4) Paket
(cd "$STAGE/files" && "${TAR[@]}" -cf "$STAGE/package/files.tar" acp lib style)
(cd "$STAGE/templates" && "${TAR[@]}" -cf "$STAGE/package/templates.tar" -- *.tpl)
(cd "$STAGE/acptemplates" && "${TAR[@]}" -cf "$STAGE/package/acptemplates.tar" -- *.tpl)
OUT="${RA_PACKAGE}_v${RA_VERSION}.tar.gz"
rm -f "$OUTDIR"/*.tar.gz "$OUTDIR/SHA256SUMS"
(cd "$STAGE/package" && "${TAR[@]}" -cf - package.xml files.tar templates.tar acptemplates.tar coreObject.xml userGroupOption.xml templateListener.xml cronjob.xml eventListener.xml language | gzip -n -9 > "$OUTDIR/$OUT")
(cd "$OUTDIR" && sha256sum "$OUT" > SHA256SUMS)
stat -c '%s bytes' "$OUTDIR/$OUT"
cat "$OUTDIR/SHA256SUMS"
