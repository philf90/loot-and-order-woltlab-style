#!/usr/bin/env bash
# Baut das Bewerbungspaket (packages/applications/, docs/applications-package.md) reproduzierbar nach dist/applications/.
#
#   scripts/build-applications.sh
#
# Ausgabe:
#   dist/applications/<paket>_v<version>.tar.gz   package.xml, files.tar, templates.tar, option.xml, userGroupOption.xml,
#                                                objectType.xml, userNotificationEvent.xml, page.xml, menuItem.xml,
#                                                cronjob.xml, eventListener.xml (ab 0.2.0), language/*.xml
#   dist/applications/SHA256SUMS
# Zwischenstände in build/applications-stage/ (nicht versioniert). Prüft: XML gegen die WoltLab-XSDs 6.2.9 (Commit und
# SHA-256 gepinnt wie scripts/build-roster.sh), PHP-Syntax, Logiktest der Regeln (tests/applications/), jede in
# PHP/Templates/XML verwendete Sprachvariable in jeder Sprachdatei (und keine unbenutzte), in XML genannte Klassen und
# eingebundene Templates im Paket, SCSS-Testkompilat mit scssphp 2.1.0 des Core (wenn LO_WCF_DIR gesetzt ist, wie in der
# CI; sonst Warnung).
set -euo pipefail
export LC_ALL=C

ROOT=$(cd "$(dirname "$0")/.." && pwd)
cd "$ROOT"
PKG="$ROOT/packages/applications"

# shellcheck source=/dev/null
source "$PKG/release.conf"
: "${AP_PACKAGE:?}" "${AP_VERSION:?}" "${AP_DATE:?}" "${AP_NAME:?}" "${AP_AUTHOR:?}"
export AP_PACKAGE AP_VERSION AP_DATE AP_NAME AP_AUTHOR

EPOCH=$(date -u -d "$AP_DATE 00:00:00" +%s)
TAR=(tar --sort=name --mtime="@$EPOCH" --owner=0 --group=0 --numeric-owner --format=gnu
	--mode='u+rwX,go+rX,go-w')

STAGE="$ROOT/build/applications-stage"
OUTDIR="$ROOT/dist/applications"
rm -rf "${STAGE:?}"
mkdir -p "$STAGE/package/language" "$STAGE/templates" "$OUTDIR"

fail() { echo "BUILD FAILED: $*" >&2; exit 1; }

PIPS=(option.xml userGroupOption.xml objectType.xml userNotificationEvent.xml page.xml menuItem.xml cronjob.xml eventListener.xml)

# 1) package.xml aus der Vorlage, PIP-Dateien, Sprachen
python3 -I -c '
import os, re, sys
s = open(sys.argv[1], encoding="utf-8").read()
for k in ("AP_PACKAGE", "AP_VERSION", "AP_DATE", "AP_NAME", "AP_AUTHOR"):
    s = s.replace("@@" + k + "@@", os.environ[k])
assert not re.search(r"@@[A-Z_]+@@", s), "unreplaced placeholder"
open(sys.argv[2], "w", encoding="utf-8").write(s)' "$PKG/package.xml.in" "$STAGE/package/package.xml"
for f in "${PIPS[@]}"; do cp "$PKG/$f" "$STAGE/package/"; done
cp "$PKG"/language/*.xml "$STAGE/package/language/"

# 2) files.tar (PHP-Klassen, Datenbankskript), templates.tar
cp -r "$PKG/files" "$STAGE/files"
cp "$PKG"/templates/*.tpl "$STAGE/templates/"

# 3) Prüfungen
XSD_DIR="$ROOT/build/xsd"
WCF_COMMIT=a0c961b3c1613fa115f10e6560cf8e457e707b78   # WoltLab/WCF Tag 6.2.9
declare -A XSD_SHA=(
	[types.xsd]=bb839507bd1d473838f8df63711704e4feb7c9032c75294d7e7dec1f94b9eb24
	[package.xsd]=ef32b5f1124dca1ab7e5633d2923fe38befd268525c50b69815f12ad2d1ddf92
	[language.xsd]=f00c9b25c25fc734f81c71e7ef1c7997d3790a431ae30ec2904e51abf9093f1a
	[optionTypes.xsd]=bd51d76012ef7915f5b3334c2b7a145a2d25930e6fc2bdf0d7eb8830bec29a67
	[option.xsd]=0756db4f0d6afe080d461f5bf974ddae808db160d0e84196b7e7f27af8991447
	[userGroupOption.xsd]=8bb5d9c4f1295e0594d28f117f59e6bcb9673ddc6631ed201a8e1222367d31f1
	[objectType.xsd]=738133290322d54865724ab9d8533059ff515585c8f96ad4e9f8ab67d5edf748
	[userNotificationEvent.xsd]=3ae549ffd017da8d2f4ea1edc9b9f890435f182c014da6315d84adb6a119a0d4
	[page.xsd]=446becfc0edd978372d8ac12313d48bf0528acda64da06691989846bca642653
	[menuItem.xsd]=dbb04f0d467364d100078d1f7e735a922bc78ad8affd7703116dac3b029ca09a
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
# Spalten des Core (wcf1_package, varchar(255)): längere Texte lassen das Update im letzten Schritt mit HTTP 500
# scheitern (lokal beim ersten Build von 0.2.0 aufgetreten)
python3 -I - "$STAGE/package/package.xml" <<'PY'
import sys, xml.etree.ElementTree as ET
W = "{http://www.woltlab.com}"
root = ET.parse(sys.argv[1]).getroot()
for tag in ("packagename", "packagedescription"):
    for e in root.iter(W + tag):
        assert len(e.text or "") <= 255, (tag, e.get("language"), len(e.text or ""))
PY
for f in "${PIPS[@]}"; do xmllint --noout --schema "$XSD_DIR/${f%.xml}.xsd" "$STAGE/package/$f"; done
for f in "$STAGE"/package/language/*.xml; do xmllint --noout --schema "$XSD_DIR/language.xsd" "$f"; done
find "$STAGE/files" -name '*.php' -print0 | xargs -0 -n1 php -l > /dev/null
php -l tests/applications/application-rules-test.php > /dev/null
php tests/sensitive-parameters-test.php "$STAGE/files/lib" | tail -1
php tests/applications/application-rules-test.php "$STAGE/files/lib" | tail -1

python3 -I - "$STAGE" "$ROOT/packages/roster" <<'PY'
import re, sys, xml.etree.ElementTree as ET
from pathlib import Path
stage = Path(sys.argv[1])
roster = Path(sys.argv[2])
W = "{http://www.woltlab.com}"
lib = stage / "files/lib"
langs = {lf.name: {i.get("name") for i in ET.parse(lf).getroot().iter(W + "item")}
         for lf in sorted((stage / "package/language").glob("*.xml"))}
assert set(langs) == {"de.xml", "en.xml"}, sorted(langs)

def php(rel):
    return (lib / rel).read_text(encoding="utf-8")

def class_file(name):
    assert name.startswith("wcf\\"), name
    return lib / (name[4:].replace("\\", "/") + ".class.php")

needed = set()
sources = list((stage / "files").rglob("*.php")) + list((stage / "templates").glob("*.tpl"))
for p in sources:
    # nicht innerhalb längerer Bezeichner wie com.woltlab.wcf.PrivacyPolicy
    for m in re.findall(r"(?<![A-Za-z0-9_.])wcf\.[A-Za-z0-9_.]*[A-Za-z0-9_]", p.read_text(encoding="utf-8")):
        needed.add(m)
P = "wcf.lootandorder.application."
N = "wcf.user.notification.de.pf90.lootandorder.application"
# Phrasen des Core; Übersetzungen von Klasse und Volk liegen im Roster-Paket (Voraussetzung)
needed -= {"wcf.page.error.flood", "wcf.page.pageNo", "wcf.lootandorder", "wcf.lootandorder.class", "wcf.lootandorder.race"}
# Präfixe mit Variablenanteil; die vollständigen Namen kommen unten aus den Konstanten bzw. XML-Dateien
needed -= {P + "role", P + "day", P + "action", P + "manage", N + ".notification"}
rules = php("system/lootandorder/application/ApplicationRules.class.php")
def const_list(name):
    m = re.search(r"const " + name + r" = \[([^\]]*)\]", rules)
    return re.findall(r"'([a-z]+)'", m.group(1))
statuses = re.findall(r"const STATUS_[A-Z]+ = '([a-z]+)'", rules)
assert statuses == ["new", "review", "accepted", "rejected"], statuses
needed |= {P + "status." + s for s in statuses}
needed |= {P + "role." + r for r in const_list("ROLES")}
needed |= {P + "day." + d for d in const_list("DAYS")}
needed |= {P + "action." + s for s in statuses[1:]}
# Rückfragen der Status-Schnellaktion (ab 0.2.2): nur Annehmen und Ablehnen, „In Prüfung“ ohne Rückfrage
needed.discard(P + "status.quick.confirm")
needed |= {P + "status.quick.confirm." + s for s in statuses[2:]}
actions = re.findall(r"const ACTION_[A-Z_]+ = '([A-Za-z]+)'",
                     php("data/lootandorder/application/log/ApplicationLogEntry.class.php"))
assert len(actions) == 9, actions
# Statuswechsel schreiben den Zielstatus als Aktion (ApplicationService::changeStatus)
assert set(statuses[1:]) <= set(actions), actions
needed |= {P + "log." + a for a in actions}
manage = re.findall(r"\$result = '([A-Za-z]+)'", php("action/LootAndOrderApplicationManageAction.class.php"))
assert sorted(manage) == ["deleted", "messageSent", "statusChanged"], manage
needed |= {P + "manage." + r for r in manage}
events_const = re.search(r"const EVENTS = (\[[^\]]*\])",
                         php("system/lootandorder/application/ApplicationNotifications.class.php")).group(1)
for e in ET.parse(stage / "package/userNotificationEvent.xml").getroot().iter(W + "event"):
    name = e.find(W + "name").text
    # Öffnen der Detailseite bestätigt jedes Ereignis (ab 0.3.1)
    assert f"'{name}'" in events_const, name
    needed |= {f"{N}.notification.{name}", f"{N}.notification.{name}.title", f"{N}.notification.{name}.message"}
    assert class_file(e.find(W + "classname").text).is_file()
# Objekttypen: Benachrichtigungskategorie, Klassen im Paket
for t in ET.parse(stage / "package/objectType.xml").getroot().iter(W + "type"):
    cat = t.find(W + "category")
    if cat is not None:
        needed.add("wcf.user.notification." + cat.text)
    cls = t.find(W + "classname")
    if cls is not None:
        assert class_file(cls.text).is_file(), cls.text
for c in ET.parse(stage / "package/cronjob.xml").getroot().iter(W + "cronjob"):
    assert class_file(c.find(W + "classname").text).is_file()
for pg in ET.parse(stage / "package/page.xml").getroot().iter(W + "page"):
    assert class_file(pg.find(W + "controller").text).is_file()
# Optionen und Gruppenrechte
opt = ET.parse(stage / "package/option.xml").getroot()
for c in opt.iter(W + "category"):
    needed |= {"wcf.acp.option.category." + c.get("name"), "wcf.acp.option.category." + c.get("name") + ".description"}
for o in opt.iter(W + "option"):
    needed |= {"wcf.acp.option." + o.get("name"), "wcf.acp.option." + o.get("name") + ".description"}
ugo = ET.parse(stage / "package/userGroupOption.xml").getroot()
for c in ugo.iter(W + "category"):
    needed.add("wcf.acp.group.option.category." + c.get("name"))
for o in ugo.iter(W + "option"):
    needed |= {"wcf.acp.group.option." + o.get("name"), "wcf.acp.group.option." + o.get("name") + ".description"}
# Event-Listener: Klassen im Paket (ab 0.2.0)
for l in ET.parse(stage / "package/eventListener.xml").getroot().iter(W + "eventlistener"):
    assert class_file(l.find(W + "listenerclassname").text).is_file()
# eingebundene Templates: eigene im Paket, Armory-Templates des Roster-Pakets (ab Roster 0.8.3) und das Rollen-Symbol
# (ab Roster 0.9.0), sonst Core
core_templates = {"header", "footer", "comments"}
roster_templates = {"__lootAndOrderArmoryDoll", "__lootAndOrderArmoryPanels", "__lootAndOrderRoleIcon"}
for t in roster_templates:
    assert (roster / "templates" / (t + ".tpl")).is_file(), t
# Rollen (ab 0.2.3): gleiche Werte und Reihenfolge wie GameData::ROLES des Rosters, jedes Symbol liegt dort
roster_roles = re.findall(r"const ROLE_[A-Z]+ = '([a-z]+)'",
                          (roster / "files/lib/system/lootandorder/GameData.class.php").read_text(encoding="utf-8"))
assert const_list("ROLES") == roster_roles, (const_list("ROLES"), roster_roles)
for r in roster_roles:
    for size in (32, 64):
        assert (roster / "files/images/lootandorder/roles" / f"{r}-{size}.png").is_file(), (r, size)
# Voraussetzung: Roster ab 0.26.0 (ab Bewerbungen 0.7.0: Anmeldebaustein TBattleNetOauth und ArmoryImages; zuvor 0.24.0: Kartenansicht,
# TLootAndOrderCardColumns, davor 0.16.0: Anmeldung mit Battle.net, LootAndOrderBattleNetAuthAction;
# davor 0.9.0 für Rollen-Symbole und Template __lootAndOrderRoleIcon)
for cls in ("action/LootAndOrderBattleNetAuthAction", "system/lootandorder/TBattleNetOauth", "system/lootandorder/ArmoryImages"):
    assert (roster / "files/lib" / (cls + ".class.php")).is_file(), cls
pkg = (stage / "package/package.xml").read_text(encoding="utf-8")
m = re.search(r'<requiredpackage minversion="([0-9.]+)">de\.pf90\.lootandorder\.roster<', pkg)
assert m and m.group(1) == "0.26.0", m and m.group(1)
for t in (stage / "templates").glob("*.tpl"):
    for inc in re.findall(r"\{include file='([A-Za-z0-9_]+)'", t.read_text(encoding="utf-8")):
        assert inc in core_templates or inc in roster_templates or (stage / "templates" / (inc + ".tpl")).is_file(), (t.name, inc)
# Phrasen der Armory aus dem Roster-Paket (Voraussetzung): müssen dort in beiden Sprachen stehen
roster_langs = [{i.get("name") for i in ET.parse(lf).getroot().iter(W + "item")} for lf in sorted((roster / "language").glob("*.xml"))]
from_roster = {n for n in needed if n.startswith(("wcf.lootandorder.armory.", "wcf.lootandorder.character."))}
for items in roster_langs:
    assert not sorted(from_roster - items), ("roster", sorted(from_roster - items))
needed -= from_roster
for m in re.findall(r"templateName\('([A-Za-z0-9_]+)'\)", php("form/LootAndOrderApplicationForm.class.php")):
    assert (stage / "templates" / (m + ".tpl")).is_file(), m
for name, items in langs.items():
    missing = sorted(needed - items)
    assert not missing, (name, missing)
    unused = sorted(items - needed)
    assert not unused, (name, "unused", unused)
assert langs["de.xml"] == langs["en.xml"], sorted(langs["de.xml"] ^ langs["en.xml"])
print(f"applications: {len(needed)} phrases referenced, {len(langs['de.xml'])} per language – OK")
PY

# SCSS (style/*.scss, vom Core in jeden Stil kompiliert): Testkompilat ohne Core-Mixins und Stilvariablen
if [[ -n "${LO_WCF_DIR:-}" ]]; then
	for f in "$STAGE"/files/style/*.scss; do
		php -r 'require $argv[1] . "/lib/system/api/autoload.php";
			if (ScssPhp\ScssPhp\Version::VERSION !== "2.1.0") { fwrite(STDERR, "scssphp " . ScssPhp\ScssPhp\Version::VERSION . ", expected 2.1.0\n"); exit(1); }
			(new ScssPhp\ScssPhp\Compiler())->compileString(file_get_contents($argv[2]))->getCss();' "$LO_WCF_DIR" "$f"
		echo "scss ok: $(basename "$f")"
	done
else
	echo "WARNING: LO_WCF_DIR not set, SCSS test compile skipped" >&2
fi

# 4) Paket
(cd "$STAGE/files" && "${TAR[@]}" -cf "$STAGE/package/files.tar" acp lib style)
(cd "$STAGE/templates" && "${TAR[@]}" -cf "$STAGE/package/templates.tar" -- *.tpl)
OUT="${AP_PACKAGE}_v${AP_VERSION}.tar.gz"
rm -f "${OUTDIR:?}"/*.tar.gz "${OUTDIR:?}/SHA256SUMS"
(cd "$STAGE/package" && "${TAR[@]}" -cf - package.xml files.tar templates.tar "${PIPS[@]}" language | gzip -n -9 > "$OUTDIR/$OUT")
(cd "$OUTDIR" && sha256sum "$OUT" > SHA256SUMS)
stat -c '%s bytes' "$OUTDIR/$OUT"
cat "$OUTDIR/SHA256SUMS"
