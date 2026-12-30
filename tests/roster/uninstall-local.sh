#!/usr/bin/env bash
# Deinstalliert das Roster mit Gegenständen und Quests in Artikeln und ruft dabei laufend Seiten ab (install-window.sh). Danach darf vom Paket nichts übrig
# sein, und in den Artikeln steht das Kürzel mit dem Namen. Pakete, die das Roster voraussetzen, entfernt das Skript vorher.
# Nur für die lokale Instanz (scripts/testenv/); verändert sie dauerhaft.
#   bash tests/roster/uninstall-local.sh <WoltLab-Verzeichnis>
set -euo pipefail
cd "$(dirname "$0")/../.."
DOCROOT=$1
name_of() { sed -n "s/^$2_NAME=\"\(.*\)\"\$/\1/p" "packages/$1/release.conf"; }
url=$(runuser -u www-data -- php scripts/testenv/seed-items.php "$DOCROOT" | python3 -I -c 'import json,sys; print(json.load(sys.stdin)["url"])')
quest_url=$(runuser -u www-data -- php scripts/testenv/seed-quests.php "$DOCROOT" | python3 -I -c 'import json,sys; print(json.load(sys.stdin)["url"])')
curl -fsS "$url" | grep 'data-item-tooltip' >/dev/null || { echo "no item in $url" >&2; exit 1; }
curl -fsS "$quest_url" | grep 'data-quest-tooltip' >/dev/null || { echo "no quest in $quest_url" >&2; exit 1; }
for package in "applications AP" "raids RA" "trophies TR" "winter WI"; do
	# shellcheck disable=SC2086
	node scripts/testenv/uninstall-package.cjs "$(name_of $package)" >/dev/null
done

# O17: Ein Aufruf, der beim Abmelden schon lange lief, schreibt den Cache der Object Types danach mit dem alten Stand zurück; ohne die Klassen antwortet
# dann jede Seite mit 500. Selten von allein, deshalb legt hier das Deinstallationsskript des Pakets den alten Cache hin, bevor es selbst etwas tut.
cache="$DOCROOT/cache/cache.wcf_ObjectTypeCacheBuilder.v3.php"
stale="$DOCROOT/tmp/stale-object-types.php"
script="$DOCROOT/acp/uninstall/de.pf90.lootandorder.roster.php"
curl -fsS -o /dev/null "$url"
grep -q 'LootAndOrderItemMessageEmbeddedObjectHandler' "$cache" || { echo "object type cache without the package: $cache" >&2; exit 1; }
install -o www-data -m 0644 "$cache" "$stale"
sed -i "s|^ItemUninstallGuard::|rename('$stale', '$cache');\n&|" "$script"
grep -q "^rename" "$script" || { echo "nothing to inject into $script" >&2; exit 1; }
bash tests/install-window.sh "$(name_of roster RO)" "/ /index.php?article-list/ ${url#http://localhost} ${quest_url#http://localhost}" uninstall
[[ ! -e "$stale" ]] || { echo "uninstall script did not run" >&2; exit 1; }

left=$(mysql wsc -N -B -e "
	SELECT 'package', package FROM wcf1_package WHERE package = 'de.pf90.lootandorder.roster'
	UNION ALL SELECT 'table', table_name FROM information_schema.tables WHERE table_schema = 'wsc' AND table_name LIKE 'wcf1\_lootandorder\_%'
	UNION ALL SELECT 'bbcode', bbcodeTag FROM wcf1_bbcode WHERE bbcodeTag IN ('item', 'quest', 'karte')
	UNION ALL SELECT 'cronjob', cronjobName FROM wcf1_cronjob WHERE cronjobName LIKE '%lootandorder.roster%'
	UNION ALL SELECT 'object type', objectType FROM wcf1_object_type WHERE objectType LIKE '%lootandorder.roster%'
	UNION ALL SELECT 'template listener', name FROM wcf1_template_listener WHERE templateCode LIKE '%lootAndOrderItem%'
	UNION ALL SELECT 'option', optionName FROM wcf1_option WHERE optionName LIKE 'lootandorder\_%' AND optionName NOT LIKE '%slideshow%'
	UNION ALL SELECT 'group option', optionName FROM wcf1_user_group_option WHERE optionName LIKE '%QuestMaps'
	UNION ALL SELECT 'phrase', languageItem FROM wcf1_language_item WHERE languageItem LIKE 'wcf.lootandorder.item.%' OR languageItem LIKE 'wcf.lootandorder.quest.%' OR languageItem LIKE '%.lootandorder.questMaps%'")
files=$(find "$DOCROOT" -path "$DOCROOT/log" -prune -o -path '*compiled*' -prune -o \( -iname '*lootandorderitem*' -o -iname '*lootandorderquest*' \) -print -o -path '*js/lootandorder/item*' -print -o -path '*system/lootandorder/Quest*' -print)
[[ -z "$left$files" ]] || { printf 'left behind:\n%s\n%s\n' "$left" "$files"; exit 1; }
curl -fsS "$url" | grep -F ']Schlägel[/item]' >/dev/null || { echo "item text missing after uninstall" >&2; exit 1; }
curl -fsS "$quest_url" | grep -F ']Umweg[/quest]' >/dev/null || { echo "quest text missing after uninstall" >&2; exit 1; }
echo "roster-uninstall: OK"
