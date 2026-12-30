#!/usr/bin/env bash
# Baut das Roster-Paket (packages/roster/, docs/roster-package.md) reproduzierbar nach dist/roster/.
#
#   scripts/build-roster.sh
#
# Ausgabe:
#   dist/roster/<paket>_v<version>.tar.gz   package.xml, files.tar (acp/, images/, js/, lib/, style/), templates.tar, acptemplates.tar,
#                                          option.xml, page.xml,
#                                          userMenu.xml, cronjob.xml, menuItem.xml, userGroupOption.xml, eventListener.xml,
#                                          templateListener.xml, objectType.xml, box.xml (ab 0.10.0), bbcode.xml und
#                                          templateDelete.xml (ab 0.32.0), language/*.xml
#   dist/roster/SHA256SUMS
# Zwischenstände in build/roster-stage/ (nicht versioniert). Prüft: XML gegen die WoltLab-XSDs 6.2.9 (Commit und
# SHA-256 gepinnt wie scripts/build-avatars.sh), PHP-Syntax (auch der Integrationstests), Logiktest gegen die bereinigten API-Fixtures, jede in
# PHP/Templates/XML verwendete Sprachvariable in jeder Sprachdatei, Klassen- und Volk-IDs der Fixtures übersetzt,
# Logiktests ResponseShape und Rangnamen (GuildRankNames), ab 0.8.0 Armory (ArmoryData gegen die Armory-Fixtures,
# Bildzuschnitt ArmoryImageProcessor, braucht php-gd), style/*.scss mit scssphp und den Core-Mixins kompilierbar
# ($LO_WCF_DIR wie scripts/build.sh, aus scripts/ci/setup-wcf.sh; ohne: übersprungen mit Warnung), Sprachvariablen der Plätze, Werte, Wertegruppen und
# Status aus den Konstanten von ArmoryData/CharacterArmory, jedes eingebundene Paket-Template vorhanden, ab 0.8.2 die
# Variablen jeder {lang …}-Verwendung in Templates mit eigener Seite (übergeben, im Template gesetzt oder zugewiesen).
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
	"$PKG/eventListener.xml" "$PKG/templateListener.xml" "$PKG/objectType.xml" "$PKG/box.xml" \
	"$PKG/userNotificationEvent.xml" "$PKG/bbcode.xml" "$PKG/templateDelete.xml" "$STAGE/package/"
cp "$PKG"/language/*.xml "$STAGE/package/language/"

# 2) files.tar (PHP-Klassen, Bootstrap, Datenbankskript, style/*.scss), templates.tar, acptemplates.tar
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
	[objectType.xsd]=738133290322d54865724ab9d8533059ff515585c8f96ad4e9f8ab67d5edf748
	[userNotificationEvent.xsd]=3ae549ffd017da8d2f4ea1edc9b9f890435f182c014da6315d84adb6a119a0d4
	[bbcode.xsd]=cf3a24a2100ec16e65820bcd472199ae6e23ac32778df880ad0df7df42196b79
	[templateDelete.xsd]=80aaae3c40e3e37da5140ae6034471396ca7545472d47ef930f44255cc62e046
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
xmllint --noout --schema "$XSD_DIR/package.xsd" "$STAGE/package/package.xml"
xmllint --noout --schema "$XSD_DIR/option.xsd" "$STAGE/package/option.xml"
xmllint --noout --schema "$XSD_DIR/page.xsd" "$STAGE/package/page.xml"
xmllint --noout --schema "$XSD_DIR/userMenu.xsd" "$STAGE/package/userMenu.xml"
xmllint --noout --schema "$XSD_DIR/cronjob.xsd" "$STAGE/package/cronjob.xml"
xmllint --noout --schema "$XSD_DIR/menuItem.xsd" "$STAGE/package/menuItem.xml"
xmllint --noout --schema "$XSD_DIR/userGroupOption.xsd" "$STAGE/package/userGroupOption.xml"
xmllint --noout --schema "$XSD_DIR/eventListener.xsd" "$STAGE/package/eventListener.xml"
xmllint --noout --schema "$XSD_DIR/templateListener.xsd" "$STAGE/package/templateListener.xml"
xmllint --noout --schema "$XSD_DIR/objectType.xsd" "$STAGE/package/objectType.xml"
xmllint --noout --schema "$XSD_DIR/box.xsd" "$STAGE/package/box.xml"
xmllint --noout --schema "$XSD_DIR/bbcode.xsd" "$STAGE/package/bbcode.xml"
xmllint --noout --schema "$XSD_DIR/templateDelete.xsd" "$STAGE/package/templateDelete.xml"
xmllint --noout --schema "$XSD_DIR/userNotificationEvent.xsd" "$STAGE/package/userNotificationEvent.xml"
for f in "$STAGE"/package/language/*.xml; do xmllint --noout --schema "$XSD_DIR/language.xsd" "$f"; done
find "$STAGE/files" -name '*.php' -print0 | xargs -0 -n1 php -l > /dev/null
php -l tests/roster/character-store-test.php > /dev/null
php -l tests/roster/guild-member-group-test.php > /dev/null
php -l tests/roster/incomplete-responses-test.php > /dev/null
php -l tests/roster/api-client-test.php > /dev/null
php -l tests/roster/armory-refresh-test.php > /dev/null
php -l tests/roster/game-icons-test.php > /dev/null
php -l tests/roster/recipe-refresh-test.php > /dev/null
php -l tests/roster/battlenet-link-test.php > /dev/null
php -l tests/roster/talent-tree-refresh-test.php > /dev/null
php -l tests/roster/guild-photo-test.php > /dev/null
php -l tests/roster/armory-lock-test.php > /dev/null
php -l tests/roster/guild-hall-test.php > /dev/null
php -l tests/roster/market-refresh-test.php > /dev/null
php -l tests/roster/item-refresh-test.php > /dev/null
php tests/sensitive-parameters-test.php "$STAGE/files/lib" | tail -1
php tests/roster/character-data-test.php "$STAGE/files/lib" | tail -1
php tests/roster/response-shape-test.php "$STAGE/files/lib" | tail -1
php tests/roster/slug-check-test.php "$STAGE/files/lib" | tail -1
php tests/roster/guild-rank-names-test.php "$STAGE/files/lib" | tail -1
php tests/roster/armory-data-test.php "$STAGE/files/lib" | tail -1
php tests/roster/recipe-data-test.php "$STAGE/files/lib" | tail -1
php tests/roster/armory-image-test.php "$STAGE/files/lib" | tail -1
php tests/roster/game-data-test.php "$STAGE/files/lib" | tail -1
php tests/roster/trophy-condition-test.php "$STAGE/files/lib" | tail -1
php tests/roster/battlenet-login-test.php "$STAGE/files/lib" | tail -1
php tests/roster/avatar-suggestion-test.php "$STAGE/files/lib" | tail -1
php tests/roster/refresh-backoff-test.php "$STAGE/files/lib" | tail -1
php tests/roster/talent-tree-data-test.php "$STAGE/files/lib" | tail -1
php tests/roster/guild-photo-layout-test.php "$STAGE/files/lib" | tail -1
php tests/roster/activity-data-test.php "$STAGE/files/lib" | tail -1
php tests/roster/raid-readiness-test.php "$STAGE/files/lib" | tail -1
php tests/roster/quest-companions-test.php "$STAGE/files/lib" | tail -1
php tests/roster/quest-places-test.php "$STAGE/files/lib" | tail -1
php tests/roster/quest-map-view-test.php "$STAGE/files/lib" | tail -1
php tests/roster/quest-companion-map-test.php "$STAGE/files/lib" | tail -1
php tests/roster/dungeon-chronicle-test.php "$STAGE/files/lib" | tail -1
php tests/roster/hall-of-fame-test.php "$STAGE/files/lib" | tail -1
php tests/roster/market-prices-test.php "$STAGE/files/lib" | tail -1
for f in "$STAGE"/files/js/lootandorder/*.js; do node --check "$f"; done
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
# Armory: Konstanten für die dynamischen Sprachvariablen (Plätze, Werte, Wertegruppen)
php -r '
	require $argv[1] . "/system/lootandorder/ArmoryData.class.php";
	use wcf\system\lootandorder\ArmoryData;
	echo json_encode([
		"slots" => array_merge(ArmoryData::SLOTS_LEFT, ArmoryData::SLOTS_RIGHT, ArmoryData::SLOTS_BOTTOM),
		"statGroups" => array_keys(ArmoryData::STAT_GROUPS),
		"stats" => array_merge(...array_map("array_keys", array_values(ArmoryData::STAT_GROUPS))),
		"qualities" => ArmoryData::QUALITIES,
	]);' "$STAGE/files/lib" > "$STAGE/armory-constants.json"

python3 -I - "$STAGE" "$ROOT/tests/fixtures/blizzard-forever" "$STAGE/armory-constants.json" <<'PY'
import json, re, sys, xml.etree.ElementTree as ET
from pathlib import Path
stage, fixtures, armory = Path(sys.argv[1]), Path(sys.argv[2]), json.load(open(sys.argv[3]))
W = "{http://www.woltlab.com}"
langs = {lf.name: {i.get("name") for i in ET.parse(lf).getroot().iter(W + "item")}
         for lf in sorted((stage / "package/language").glob("*.xml"))}
assert set(langs) == {"de.xml", "en.xml"}, sorted(langs)

needed = set()
# feste Sprachvariablen in PHP und Templates; Präfixe mit Variablenanteil (".{$…}", "{$type}") werden unten aufgelöst
sources = (list((stage / "files").rglob("*.php")) + list((stage / "templates").glob("*.tpl"))
           + list((stage / "acptemplates").glob("*.tpl")))
for p in sources:
    for m in re.findall(r"(?<![A-Za-z0-9_.])wcf\.[A-Za-z0-9_.]*[A-Za-z0-9_]", p.read_text(encoding="utf-8")):
        needed.add(m)
# keine Sprachvariablen: Core-Elternknoten des Benutzermenüs; Präfixe aus "wcf.lootandorder.{$type}.{$id}" und dem
# Kommentar dazu (die vollständigen Namen kommen unten aus den Fixtures)
needed -= {"wcf.user.menu.profile", "wcf.lootandorder", "wcf.lootandorder.class", "wcf.lootandorder.race",
           "wcf.lootandorder.specialization", "wcf.lootandorder.role"}
# Phrasen des Core (Elternknoten im ACP-Menü, Spaltentitel); Präfix der dynamischen Abgleich-Ergebnisse
needed -= {"wcf.acp.menu.link.user.management", "wcf.user.username", "wcf.user.button.login", "wcf.acp.lootandorder.guildSync.result", "wcf.page.pageNo",
           "wcf.acp.lootandorder.guildMemberGroup.result"}
# ab 0.17.0 (AvatarProfile::getLabel()): „keine Angabe“ des Core; Präfix der Auswahlwerte des Avatar-Pakets
# (wcf.user.option.lootAndOrderRace.* / lootAndOrderClass.*, dort definiert und nur bei installiertem Paket genutzt)
needed -= {"wcf.global.noDeclaration", "wcf.user.option"}
# ab 0.36.0: Phrasen des Core im Formular der Questkarten
needed -= {"wcf.global.button.submit", "wcf.global.form.error.empty"}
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
assert len(results) == 7, results
needed |= {"wcf.acp.lootandorder.guildSync.result." + r for r in results}
# ab 0.15.0: Gruppe für Gildenmitglieder – Abgleich-Ergebnisse, Gründe „nicht wählbar“ (Optionstyp), Fehler der Option
memberSync = (stage / "files/lib/system/lootandorder/GuildMemberGroupSync.class.php").read_text()
memberResults = re.findall(r"const RESULT_[A-Z_]+ = '([A-Za-z]+)'", memberSync)
assert sorted(memberResults) == ["disabled", "groupMissing", "groupNotEligible", "ok"], memberResults
needed |= {"wcf.acp.lootandorder.guildMemberGroup.result." + r for r in memberResults}
reasons = re.findall(r"const NOT_ELIGIBLE_[A-Z_]+ = '([A-Za-z]+)'", memberSync)
assert sorted(reasons) == ["admin", "rights", "type"], reasons
memberType = (stage / "files/lib/system/option/LootAndOrderGuildMemberGroupOptionType.class.php").read_text()
assert "'missing'" in memberType and "'notAccessible'" in memberType, "reasons of the option type changed"
needed |= {"wcf.acp.option.lootandorder_guild_member_group.invalid." + r for r in reasons + ["missing", "notAccessible"]}
needed |= {"wcf.acp.option.error." + e for e in re.findall(r"UserInputException\(\$option->optionName, '(\w+)'\)", memberType)}
assert "wcf.acp.option.error.lootAndOrderGroupNotEligible" in needed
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
assert sorted(refreshResults) == ["error", "notConfigured", "ok", "throttled"], refreshResults
needed.discard("wcf.acp.lootandorder.profileRefresh.result")
needed |= {"wcf.acp.lootandorder.profileRefresh.result." + r for r in refreshResults}
# Armory: Plätze ("wcf.lootandorder.armory.slot." . strtolower(ohne "_")), Werte, Wertegruppen, Status
needed -= {"wcf.lootandorder.armory.slot", "wcf.lootandorder.armory.stat", "wcf.lootandorder.armory.statGroup"}
assert len(armory["slots"]) == 19 and len(armory["stats"]) == 28 and len(armory["statGroups"]) == 7, armory
needed |= {"wcf.lootandorder.armory.slot." + s.replace("_", "").lower() for s in armory["slots"]}
needed |= {"wcf.lootandorder.armory.stat." + s for s in armory["stats"]}
needed |= {"wcf.lootandorder.armory.statGroup." + g for g in armory["statGroups"]}
# Rang-Badges (ab 0.12.0): "wcf.lootandorder.rankBadge.{badge}[.title]" (Character::getRankBadgeHtml()) und die Auswahl
# im ACP ("wcf.acp.option.lootandorder_guild_rank_names.badge.{$badge}"), Werte aus GuildRankNames::BADGES
rankNames = (stage / "files/lib/system/lootandorder/GuildRankNames.class.php").read_text()
badgeConsts = dict(re.findall(r"const BADGE_([A-Z]+) = '([a-z]+)'", rankNames))
assert badgeConsts == {"LEADERSHIP": "leadership", "OFFICER": "officer", "NONE": "none"}, badgeConsts
assert "BADGES = [self::BADGE_NONE, self::BADGE_LEADERSHIP, self::BADGE_OFFICER]" in rankNames
needed.discard("wcf.lootandorder.rankBadge")
needed |= {"wcf.lootandorder.rankBadge." + b + suffix for b in ("leadership", "officer") for suffix in ("", ".title")}
needed |= {"wcf.acp.option.lootandorder_guild_rank_names.badge." + b for b in badgeConsts.values()}
# Trophäen-Bedingungen (ab 0.13.0): Core-Phrase „Keine Auswahl“, Fehlermeldungen aus fail(…, '<typ>'), Überschrift
# des Reiters je Bedingungsgruppe aus objectType.xml; jede Bedingung erbt von der Grundklasse
needed.discard("wcf.global.noSelection")
needed.discard("wcf.lootandorder.trophyCondition.error")
condDir = stage / "files/lib/system/condition"
errors = set()
for p in condDir.glob("*.php"):
    errors |= set(re.findall(r"->fail\([^,()]+, '(\w+)'\)", p.read_text(encoding="utf-8")))
assert errors >= {"range", "noValidSelection", "levelOrMaxLevel", "required"}, errors
needed |= {"wcf.lootandorder.trophyCondition.error." + e for e in errors}
condTypes = [t for t in ET.parse(stage / "package/objectType.xml").getroot().iter(W + "type")
             if t.find(W + "definitionname").text == "com.woltlab.wcf.condition.trophy"]
assert len(condTypes) == 8, len(condTypes)
for t in condTypes:
    needed.add("wcf.user.condition.conditionGroup." + t.find(W + "conditiongroup").text)
    cls = t.find(W + "classname").text
    src = (stage / "files/lib" / (cls[4:].replace("\\", "/") + ".class.php")).read_text(encoding="utf-8")
    assert "extends AbstractLootAndOrderTrophyCondition" in src, cls
armoryClass = (stage / "files/lib/system/lootandorder/CharacterArmory.class.php").read_text()
statuses = re.findall(r"const STATUS_[A-Z_]+ = '([A-Za-z]+)'", armoryClass)
assert sorted(statuses) == ["busy", "error", "idMismatch", "notConfigured", "notFound", "ok", "throttled"], statuses
tpl = (stage / "templates/lootAndOrderCharacter.tpl").read_text()
# jeder Status ohne Daten hat einen Hinweis (idMismatch und notFound teilen „notFound“), mit Daten zeigt „stale“ den Stand
for st in ("notConfigured", "error", "busy", "throttled"):
    assert f"$armoryStatus === '{st}'" in tpl, st
needed |= {"wcf.lootandorder.armory.status." + s for s in ("notConfigured", "error", "notFound", "stale", "busy")}
# Rezepte nutzen die Ergebnis-Texte der Armory ("…armoryRefresh.result.{$recipeRefresh[result]}")
recipeResults = re.findall(r"const RESULT_[A-Z_]+ = '([A-Za-z]+)'", (stage / "files/lib/system/lootandorder/RecipeRefresh.class.php").read_text())
assert sorted(recipeResults) == ["error", "notConfigured", "ok", "throttled"], recipeResults
# ab 0.27.0: Talentbäume ebenso; Seitenverhältnis des Gildenfotos in PHP und SCSS gleich
treeResults = re.findall(r"const RESULT_[A-Z_]+ = '([A-Za-z]+)'", (stage / "files/lib/system/lootandorder/TalentTreeRefresh.class.php").read_text())
assert sorted(treeResults) == ["error", "notConfigured", "ok", "throttled"], treeResults
# ab 0.28.0: Quests ebenso
questResults = re.findall(r"const RESULT_[A-Z_]+ = '([A-Za-z]+)'", (stage / "files/lib/system/lootandorder/QuestRefresh.class.php").read_text())
assert sorted(questResults) == ["error", "notConfigured", "ok", "throttled"], questResults
# ab 0.30.0: Auktionshaus und Spielstatus ebenso; Ansichten der Werkbank und Münzen ("wcf.lootandorder.workbench.view.{$…}" usw.)
for name in ("MarketRefresh", "RulesetStatus", "ItemRefresh", "QuestLinkRefresh"):
    marketResults = re.findall(r"const RESULT_[A-Z_]+ = '([A-Za-z]+)'", (stage / f"files/lib/system/lootandorder/{name}.class.php").read_text())
    assert sorted(marketResults) == ["error", "notConfigured", "ok", "throttled"], (name, marketResults)
workbench = (stage / "files/lib/page/LootAndOrderGuildHallWorkbenchPage.class.php").read_text()
views = re.findall(r"'(\w+)'", re.search(r"const VIEWS = \[(.*?)\];", workbench).group(1))
assert views == ["worthwhile", "all", "material", "auctions"], views
needed -= {"wcf.lootandorder.workbench.view", "wcf.lootandorder.workbench.hint", "wcf.lootandorder.coin"}
needed |= {f"wcf.lootandorder.workbench.{k}.{v}" for k in ("view", "hint") for v in views}
needed |= {f"wcf.lootandorder.coin.{c}" for c in ("gold", "silver", "copper")}
# ab 0.32.0: Qualität ("wcf.lootandorder.item.quality.{…}"); der Dialog bekommt jede seiner Sprachvariablen vom Skript im Editor; BBCode-Klasse
# im Paket, Vorlagen aus render() ebenso; gelöschte Vorlagen liegen nicht mehr im Paket
needed.discard("wcf.lootandorder.item.quality")
needed |= {"wcf.lootandorder.item.quality." + q.lower() for q in armory["qualities"]}
picker = (stage / "files/js/lootandorder/itemPicker.js").read_text(encoding="utf-8")
# ab 0.33.0 für Gegenstände und Quests: phrase("…") im Dialog, die Nummer in describe()
pickerPhrases = {n for call in re.findall(r"phrase\((.*)\)", picker) for n in re.findall(r'"([a-z][\w.]*)"', call)} | {"number"}
bbcodes = [bb.get("name") for bb in ET.parse(stage / "package/bbcode.xml").getroot().iter(W + "bbcode")]
# ab 0.37.0: `karte` ohne Knopf im Editor
assert bbcodes == ["item", "quest", "karte"], bbcodes
pickerPhrases = {f"wcf.lootandorder.{kind}.{n}" for kind in ("item", "quest") for n in pickerPhrases}
registered = set(re.findall(r"(?:jsphrase name=|registerPhrase\()'([\w.]+)'", (stage / "templates/shared_lootAndOrderItemPickerScript.tpl").read_text(encoding="utf-8")))
assert pickerPhrases == registered and len(registered) == 18, pickerPhrases ^ registered
for bb in ET.parse(stage / "package/bbcode.xml").getroot().iter(W + "bbcode"):
    if bb.find(W + "buttonlabel") is not None:
        needed.add(bb.find(W + "buttonlabel").text)
    else:
        assert bb.get("name") == "karte" and bb.find(W + "wysiwygicon") is None, bb.get("name")
    src = (stage / "files/lib" / (bb.find(W + "classname").text[4:].replace("\\", "/") + ".class.php")).read_text(encoding="utf-8")
    for t in re.findall(r"render\('wcf', '(\w+)'", src):
        assert (stage / "templates" / (t + ".tpl")).is_file(), t
for t in ET.parse(stage / "package/templateDelete.xml").getroot().iter(W + "template"):
    assert not (stage / "templates" / (t.text + ".tpl")).exists(), t.text
# ab 0.33.0: zusammengesetzte Sprachvariablen der Quests; Questlinks lesen ausschließlich den Namespace von WoW Forever
needed = {n for n in needed if not re.fullmatch(r"wcf\.lootandorder\.quest(\.(money|placeholder|rewards))?", n)}
needed |= {"wcf.lootandorder.quest." + k for k in ("money.gold", "money.silver", "money.copper", "placeholder.name", "placeholder.class",
           "placeholder.race", "rewards.items", "rewards.choices", "classes", "races")}
# ab 0.34.0: Beginn und Abgabe ("wcf.lootandorder.quest.place.{$…}", Schlüssel aus QuestPlaces::get()); Dezimalzeichen des Core
needed -= {"wcf.global.decimalPoint", "wcf.lootandorder.quest.place"}
needed |= {"wcf.lootandorder.quest.place." + k for k in ("start", "end", "horde", "alliance")}
# ab 0.37.0: Karte der Gefährten, Arten aus QuestCompanionMap
needed.discard("wcf.lootandorder.guildHall.map.legend")
needed |= {f"wcf.lootandorder.{k}.{v}" for k in ("quest.place", "guildHall.map.legend") for v in ("goal", "end", "start")}
# ab 0.35.0: weitere Texte aus Quest::getSpots() und Ergebnisse von QuestPlaceRefresh; Seiten fragen nie bei der Datenbank nach
needed.discard("wcf.acp.lootandorder.questPlaces.result")
needed |= {"wcf.acp.lootandorder.questPlaces.result." + r for r in ("ok", "paused")}
needed |= {"wcf.lootandorder.quest.place." + k for k in ("also", "classic", "item", "several", "severalZones", "source", "unnamed")}
users = {str(f.relative_to(stage / "files/lib")) for f in (stage / "files/lib").rglob("*.php") if "QuestPlaceRefresh::run(" in f.read_text(encoding="utf-8")}
assert users == {"system/cronjob/LootAndOrderQuestLinkRefreshCronjob.class.php"}, users
# ab 0.36.0: Texte zu den Karten; Gründe aus QuestMapImport, Fehler aus dem Formular; kein Kartenbild im Paket
needed -= {"wcf.lootandorder.quest.map", "wcf.acp.lootandorder.questMaps.rejected", "wcf.acp.lootandorder.questMaps.error"}
needed |= {"wcf.lootandorder.quest.map." + k for k in ("start", "end", "both")}
rejections = set(re.findall(r"->reject\([^,]+, '(\w+)'\)", (stage / "files/lib/system/lootandorder/QuestMapImport.class.php").read_text(encoding="utf-8")))
assert rejections == {"archive", "tooMany", "name", "size", "type", "width", "ratio"}, rejections
needed |= {"wcf.acp.lootandorder.questMaps.rejected"} | {"wcf.acp.lootandorder.questMaps.rejected." + r for r in rejections}
needed |= {"wcf.acp.lootandorder.questMaps.error." + e for e in ("tooLarge", "uploadFailed")}
assert not [f for f in stage.rglob("*") if re.match(r"(?:m(?:apde-)?)?\d{4}\D.*(?:webp|png|jpe?g|zip)$", f.name)], "Kartenbild im Paket"
api = (stage / "files/lib/system/lootandorder/BlizzardApiClient.class.php").read_text(encoding="utf-8")
# die Lizenz der Orte (GPL-3.0) gilt nicht für dieses Paket: keine Datendatei darin; Name und Adresse der Quelle in jeder Sprache
assert not [f for f in stage.rglob("*") if f.suffix == ".lua"], "Datendatei im Paket"
for f in (stage / "language").glob("*.xml"):
    assert "{$placeSource[url]}" in f.read_text(encoding="utf-8") and "{$placeSource[name]}" in f.read_text(encoding="utf-8"), f
assert "return 'static-forever-' . self::getRegion();" in api
groups = api[api.index("function getQuestGroupIndexes("):api.index("return $this->requestMany($requests, $errors);", api.index("function getQuestGroups("))]
assert groups.count("self::getForeverNamespace()") == 2 and "getStaticNamespace" not in groups, "Quest-Gruppen: Namespace"
for name in ("QuestDetails", "QuestDirectory", "QuestLinkRefresh"):
    src = (stage / f"files/lib/system/lootandorder/{name}.class.php").read_text(encoding="utf-8")
    assert "getStaticNamespace" not in src and "getClassicNamespace" not in src, name
    assert src.count("->getQuests(") == src.count("$errors, BlizzardApiClient::getForeverNamespace())"), name
# ab 0.29.0: Reiter der Gildenhalle ("wcf.lootandorder.guildHall.tab.{$…}") und Werte der Ruhmeshalle ("wcf.lootandorder.statistic.{$…}")
hallPage = (stage / "files/lib/page/AbstractLootAndOrderGuildHallPage.class.php").read_text()
hallTabs = re.findall(r"^        '(\w+)' => LootAndOrderGuildHall\w*Page::class,$", hallPage, re.M)
assert hallTabs == ["overview", "quests", "chronicle", "fame", "workbench", "raid"], hallTabs
activity = (stage / "files/lib/system/lootandorder/ActivityData.class.php").read_text()
statistics = re.findall(r"^        '(\w+)' => \d+,$", activity[activity.index("const STATISTICS = ["):], re.M)
assert len(statistics) == 8, statistics
# ab 0.29.1: ein Bild je Wert (images/lootandorder/statistics/, 144 px für 72 px Anzeige)
statisticImages = {f.name for f in (stage / "files/images/lootandorder/statistics").iterdir()}
assert statisticImages == {f"{s}.webp" for s in statistics}, sorted(statisticImages)
needed -= {"wcf.lootandorder.guildHall.tab", "wcf.lootandorder.statistic"}
needed |= {"wcf.lootandorder.guildHall.tab." + t for t in hallTabs} | {"wcf.lootandorder.statistic." + s for s in statistics}
# ab 0.38.0: Gruppen des Rufs auf der Armory-Seite ("wcf.lootandorder.armory.reputation.group.{$…}")
reputation = (stage / "files/lib/system/lootandorder/CharacterReputation.class.php").read_text(encoding="utf-8")
reputationGroups = re.findall(r"^        '(\w+)' => \[\d+[\d, ]*\],$", reputation[reputation.index("const GROUPS = ["):], re.M) + ["other", "hostile"]
assert len(reputationGroups) == 5, reputationGroups
needed -= {"wcf.lootandorder.armory.reputation.group"}
needed |= {"wcf.lootandorder.armory.reputation.group." + g for g in reputationGroups}
# ab 0.39.0: Etappen der Einstimmung (RaidAttunement), Zustände der Schritte und Plätze aus GearCheck; Vorsilbe „readiness“, weil
# "wcf.lootandorder.raid." dem Raid-Paket gehört
attunement = (stage / "files/lib/system/lootandorder/RaidAttunement.class.php").read_text(encoding="utf-8")
stages = re.findall(r"^        '(\w+)' => \[[^\]]*\],$", attunement[attunement.index("const STAGES = ["):attunement.index("const ALIASES")], re.M)
assert len(stages) == 4, stages
needed -= {"wcf.lootandorder.readiness." + k for k in ("stage", "step", "slot")}
needed |= {"wcf.lootandorder.readiness.stage." + k for k in stages} | {"wcf.lootandorder.readiness.step." + k for k in ("done", "next", "open")}
needed |= {"wcf.lootandorder.readiness.slot." + k for k in [s for s in armory["slots"] if s not in ("SHIRT", "TABARD")] + ["SHIELD", "RELIC"]}
ratio = re.search(r"const ASPECT_RATIO = ([\d.]+);", (stage / "files/lib/system/lootandorder/GuildPhotoLayout.class.php").read_text())
stageRatio = re.search(r"\.lootAndOrderGuildPhoto__stage \{\s*aspect-ratio: ([\d.]+);", (stage / "files/style/lootAndOrderCharacter.scss").read_text())
assert float(ratio.group(1)) == float(stageRatio.group(1)), (ratio, stageRatio)
# Benachrichtigungen (ab 0.22.0): Object Type und Klasse im Paket, Texte je Ereignis
types = {t.find(W + "name").text: t for t in ET.parse(stage / "package/objectType.xml").getroot().iter(W + "type")}
for ev in ET.parse(stage / "package/userNotificationEvent.xml").getroot().iter(W + "event"):
    ot, cls = ev.find(W + "objecttype").text, ev.find(W + "classname").text
    assert ot in types and (stage / "files/lib" / (cls[4:].replace("\\", "/") + ".class.php")).is_file(), (ot, cls)
    key = f"wcf.user.notification.{ot}.{ev.find(W + 'name').text}"
    needed |= {"wcf.user.notification." + types[ot].find(W + "category").text, key, key + ".title", key + ".message"}
needed.discard("wcf.user.notification.de.pf90.lootandorder.roster.battleNetAccount.linked.")
# Qualitätsränder: SCSS-Klassen …__icon--<qualität klein> (ArmoryView::slot(), bis 0.8.2 LootAndOrderCharacterPage) für genau QUALITIES
scss = (stage / "files/style/lootAndOrderArmory.scss").read_text(encoding="utf-8")
qmap = re.search(r"\$lootAndOrderArmoryQualities:\s*\((.*?)\);", scss, re.S)
assert qmap, "quality map missing in lootAndOrderArmory.scss"
scssQualities = re.findall(r'"([a-z_]+)":\s*#[0-9a-f]{6}', qmap.group(1))
assert scssQualities == [q.lower() for q in armory["qualities"]], (scssQualities, armory["qualities"])
view = (stage / "files/lib/system/lootandorder/ArmoryView.class.php").read_text(encoding="utf-8")
assert "'quality' => \\strtolower(" in view, "slot quality is no longer lowercased"
# geteilte Armory-Templates (ab 0.8.3): die Charakterseite bindet beide ein, keines greift auf $character zu
for t in ("__lootAndOrderArmoryDoll", "__lootAndOrderArmoryPanels"):
    assert "{include file='" + t + "'" in tpl, t
    assert "$character" not in (stage / "templates" / (t + ".tpl")).read_text(encoding="utf-8"), t
# jedes eingebundene Template, das nicht aus dem Core kommt, liegt im Paket
CORE_TEMPLATES = {"header", "footer", "userMenuSidebar", "shared_formError"}
for p in list((stage / "templates").glob("*.tpl")):
    for t in re.findall(r"\{include file='([A-Za-z0-9_]+)'", p.read_text(encoding="utf-8")):
        if t not in CORE_TEMPLATES:
            assert (stage / "templates" / (t + ".tpl")).is_file(), (p.name, t)
for p in list((stage / "acptemplates").glob("*.tpl")):
    for t in re.findall(r"\{include file='([A-Za-z0-9_]+)'", p.read_text(encoding="utf-8")):
        if t not in CORE_TEMPLATES:
            assert (stage / "acptemplates" / (t + ".tpl")).is_file(), (p.name, t)
# Ergebnis des Armory-Hintergrundabrufs ("wcf.acp.lootandorder.armoryRefresh.result.{$…[result]}", ab 0.8.1)
armoryRefresh = (stage / "files/lib/system/lootandorder/ArmoryRefresh.class.php").read_text()
armoryResults = re.findall(r"const RESULT_[A-Z_]+ = '([A-Za-z]+)'", armoryRefresh)
assert sorted(armoryResults) == ["error", "notConfigured", "ok", "throttled"], armoryResults
needed.discard("wcf.acp.lootandorder.armoryRefresh.result")
needed |= {"wcf.acp.lootandorder.armoryRefresh.result." + r for r in armoryResults}
# Box-Controller (ab 0.10.0): Klasse im Paket, Object Type der Box vorhanden, Box-Template im Paket; Seiten der
# Sichtbarkeit aus page.xml oder dem Core-Dashboard
otypes = {t.find(W + "name").text: t.find(W + "classname").text for t in ET.parse(stage / "package/objectType.xml").getroot().iter(W + "type")
          if t.find(W + "definitionname").text != "com.woltlab.wcf.floodControl"}
for cls in otypes.values():
    assert cls.startswith("wcf\\") and (stage / "files/lib" / (cls[4:].replace("\\", "/") + ".class.php")).is_file(), cls
pages = {p.get("identifier") for p in ET.parse(stage / "package/page.xml").getroot().iter(W + "page")} | {"com.woltlab.wcf.Dashboard"}
for b in ET.parse(stage / "package/box.xml").getroot().iter(W + "box"):
    assert b.find(W + "objectType").text in otypes, b.get("identifier")
    for pg in b.iter(W + "page"):
        assert pg.text in pages, pg.text
    # ab 0.11.0 (Wunsch des Inhabers 2026-12-11): Boxen auf dem Gilden-Roster stehen unter der Mitgliederliste
    if b.find(W + "visibleEverywhere").text == "0" and "de.pf90.lootandorder.roster.Roster" in {pg.text for pg in b.iter(W + "page")}:
        assert b.find(W + "position").text == "contentBottom", ("Roster-Box nicht unter der Liste", b.get("identifier"))
# Skripte (ab 0.11.0): Datei liegt im Paket (Pfad relativ zum WCF-Verzeichnis, also unter files/)
for ins in ET.parse(stage / "package/package.xml").getroot().iter(W + "instruction"):
    if ins.get("type") == "script":
        assert (stage / "files" / ins.text).is_file(), ins.text
for cls in otypes.values():
    src = (stage / "files/lib" / (cls[4:].replace("\\", "/") + ".class.php")).read_text(encoding="utf-8")
    for t in re.findall(r"render\('wcf', '(\w+)'", src):
        assert (stage / "templates" / (t + ".tpl")).is_file(), (cls, t)
# Cronjobs: Klasse muss im Paket liegen
for c in ET.parse(stage / "package/cronjob.xml").getroot().iter(W + "cronjob"):
    cls = c.find(W + "classname").text
    assert cls.startswith("wcf\\"), cls
    assert (stage / "files/lib" / (cls[4:].replace("\\", "/") + ".class.php")).is_file(), cls
classes = [c["id"] for c in json.load(open(fixtures / "classes.json"))["classes"]]
# Spezialisierungen (ab 0.9.0): Namen je Sprache genau wie in der API (de_DE bzw. en_US), Rollen aus GameData::ROLES;
# jedes Rollen-Symbol in 32 und 64 px
specNames = {"de.xml": {s["id"]: s["name"] for s in json.load(open(fixtures / "specializations.json"))["character_specializations"]},
             "en.xml": {s["id"]: s["name"] for s in json.load(open(fixtures / "specializations-en.json"))["character_specializations"]}}
assert len(specNames["de.xml"]) == 27 and specNames["de.xml"].keys() == specNames["en.xml"].keys()
needed |= {f"wcf.lootandorder.specialization.{i}" for i in specNames["de.xml"]}
for lf, names in specNames.items():
    texts = {i.get("name"): i.text for i in ET.parse(stage / "package/language" / lf).getroot().iter(W + "item")}
    for i, n in names.items():
        assert texts.get(f"wcf.lootandorder.specialization.{i}") == n, (lf, i, n)
gamedata = (stage / "files/lib/system/lootandorder/GameData.class.php").read_text(encoding="utf-8")
# Berufe (ab 0.10.0): GameData::PROFESSIONS = IDs der API ohne 2933 (Test-Beruf), Namen je Sprache genau wie in der API
profNames = {lf: {p["id"]: p.get("name") for p in json.load(open(fixtures / f"profession-index-{l}.json"))["professions"] if p["id"] != 2933}
             for lf, l in (("de.xml", "de"), ("en.xml", "en"))}
profConst = [int(i) for i in re.search(r"const PROFESSIONS = \[([0-9, ]+)\]", gamedata).group(1).split(",")]
assert profConst == list(profNames["de.xml"]) and len(profConst) == 12, profConst
needed |= {f"wcf.lootandorder.profession.{i}" for i in profConst}
for lf, names in profNames.items():
    texts = {i.get("name"): i.text for i in ET.parse(stage / "package/language" / lf).getroot().iter(W + "item")}
    for i, n in names.items():
        assert n and texts.get(f"wcf.lootandorder.profession.{i}") == n, (lf, i, n)
roles = re.findall(r"const ROLE_[A-Z]+ = '([a-z]+)'", gamedata)
assert roles == ["tank", "healer", "damage"], roles
needed |= {f"wcf.lootandorder.role.{r}" for r in roles}
for r in roles:
    for size in (32, 64):
        png = stage / "files/images/lootandorder/roles" / f"{r}-{size}.png"
        head = png.read_bytes()[:24]
        assert head[:8] == b"\x89PNG\r\n\x1a\n" and int.from_bytes(head[16:20], "big") == size == int.from_bytes(head[20:24], "big"), png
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
# {lang a=…}x{/lang}: Jede Variable der Sprachvariable x muss als Argument übergeben, im Template gesetzt (foreach,
# assign, capture) oder von der Seite/dem Formular des Templates zugewiesen sein (nur oberste Ebene von assign([…]),
# Template-Name aus $templateName oder dem Klassennamen). Sonst „Undefined array key“ und HTTP 500 (0.8.1 auf der
# Testinstanz). Eingebundene Templates ohne eigene Seite werden übersprungen.
itemvars = {}
for lf in (stage / "package/language").glob("*.xml"):
    for i in ET.parse(lf).getroot().iter(W + "item"):
        itemvars.setdefault(i.get("name"), set()).update(
            v for v in re.findall(r"\$([A-Za-z_]\w*)", i.text or "") if not v.startswith("__"))
assigned = {}
for p in (stage / "files/lib").rglob("*.class.php"):
    s = p.read_text(encoding="utf-8")
    cls = p.name[:-len(".class.php")]
    m = re.search(r"\$templateName\s*=\s*'(\w+)'", s)
    if m:
        tpl = m.group(1)
    elif re.search(r"(Page|Form)$", cls):
        # wie AbstractPage::show() (6.2.9): Endung Page/Form weg, „…Edit“ wird zu „…Add“ (0.9.0 lokal mit HTTP 500 gefunden)
        base = re.sub(r"(Page|Form)$", "", cls)
        base = base[:-4] + "Add" if base.endswith("Edit") else base
        tpl = base[0].lower() + base[1:]
    else:
        continue
    # Seiten und Formulare (nicht abstrakt): ihr Template liegt im Paket (Frontend templates/, ACP acptemplates/)
    rel = p.relative_to(stage / "files/lib").parts
    if rel[0] in ("page", "form") or rel[:2] in (("acp", "page"), ("acp", "form")):
        if not re.search(r"^abstract class ", s, re.M):
            tdir = "acptemplates" if rel[0] == "acp" else "templates"
            assert (stage / tdir / (tpl + ".tpl")).is_file(), (p.name, tdir, tpl)
    keys = assigned.setdefault(tpl, set())
    for start in [m.end() for m in re.finditer(r"assign(?:Variables)?\(\s*\[", s)]:
        depth, i = 0, start
        while depth >= 0:
            c = s[i]
            if c in "([{":
                depth += 1
            elif c in ")]}":
                depth -= 1
            elif depth == 0 and (km := re.match(r"'(\w+)'\s*=>", s[i:])):
                keys.add(km.group(1))
                i += km.end() - 1
            i += 1
langCalls, langProblems = 0, []
for t in sorted(list((stage / "templates").glob("*.tpl")) + list((stage / "acptemplates").glob("*.tpl"))):
    if t.stem not in assigned:
        continue
    s = t.read_text(encoding="utf-8")
    local = (set(re.findall(r"\{(?:assign|capture)[^}]*?var=(\w+)", s))
             | set(re.findall(r"\{foreach[^}]*?(?:item|key)=\$?(\w+)", s)))
    for m in re.finditer(r"\{lang((?:\s+\w+=[^}]*?)?)\}([\w.]+)((?:\{\$\w+\})?)\{/lang\}", s):
        args = set(re.findall(r"(\w+)=", m.group(1)))
        prefix = m.group(2)
        keys = ([k for k in itemvars if k.startswith(prefix) and "." not in k[len(prefix):]] if m.group(3) else [prefix])
        for k in keys:
            langCalls += 1
            miss = itemvars.get(k, set()) - args - local - assigned[t.stem]
            if miss:
                langProblems.append(f"{t.parent.name}/{t.name}:{s[:m.start()].count(chr(10)) + 1} {k}: {sorted(miss)}")
assert not langProblems, langProblems
assert langCalls > 100, langCalls
for name, items in langs.items():
    missing = sorted(needed - items)
    assert not missing, (name, missing)
assert langs["de.xml"] == langs["en.xml"], sorted(langs["de.xml"] ^ langs["en.xml"])
print(f"roster: {len(needed)} phrases referenced, {len(langs['de.xml'])} per language, "
      f"{len(classes)} classes, {len(races)} races translated, {langCalls} lang calls with their variables – OK")
PY

# 4) Paket
(cd "$STAGE/files" && "${TAR[@]}" -cf "$STAGE/package/files.tar" acp images js lib style)
(cd "$STAGE/templates" && "${TAR[@]}" -cf "$STAGE/package/templates.tar" -- *.tpl)
(cd "$STAGE/acptemplates" && "${TAR[@]}" -cf "$STAGE/package/acptemplates.tar" -- *.tpl)
OUT="${RO_PACKAGE}_v${RO_VERSION}.tar.gz"
rm -f "$OUTDIR"/*.tar.gz "$OUTDIR/SHA256SUMS"
(cd "$STAGE/package" && "${TAR[@]}" -cf - package.xml files.tar templates.tar acptemplates.tar option.xml page.xml userMenu.xml cronjob.xml menuItem.xml userGroupOption.xml eventListener.xml templateListener.xml objectType.xml box.xml userNotificationEvent.xml bbcode.xml templateDelete.xml language | gzip -n -9 > "$OUTDIR/$OUT")
# jede Anweisung aus package.xml liegt im Archiv; sonst lehnt WoltLab das Paket erst bei der Installation ab
python3 -I - "$OUTDIR/$OUT" <<'PY' || fail "archive incomplete"
import fnmatch, sys, tarfile, xml.etree.ElementTree as ET
W = "{http://www.woltlab.com}"
with tarfile.open(sys.argv[1]) as tar:
    names = tar.getnames()
    for ins in ET.fromstring(tar.extractfile("package.xml").read()).iter(W + "instruction"):
        # database und script liegen in files.tar (oben geprüft)
        if ins.get("type") not in ("database", "script"):
            assert fnmatch.filter(names, ins.text), ins.text
PY
(cd "$OUTDIR" && sha256sum "$OUT" > SHA256SUMS)
stat -c '%s bytes' "$OUTDIR/$OUT"
cat "$OUTDIR/SHA256SUMS"
