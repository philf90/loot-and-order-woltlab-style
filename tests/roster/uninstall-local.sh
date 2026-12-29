#!/usr/bin/env bash
# Deinstalliert das Roster mit Gegenständen in einem Artikel und ruft dabei laufend Seiten ab (install-window.sh). Danach darf vom Paket nichts übrig
# sein, und im Artikel steht das Kürzel mit dem Namen. Pakete, die das Roster voraussetzen, entfernt das Skript vorher.
# Nur für die lokale Instanz (scripts/testenv/); verändert sie dauerhaft.
#   bash tests/roster/uninstall-local.sh <WoltLab-Verzeichnis>
set -euo pipefail
cd "$(dirname "$0")/../.."
DOCROOT=$1
name_of() { sed -n "s/^$2_NAME=\"\(.*\)\"\$/\1/p" "packages/$1/release.conf"; }
url=$(runuser -u www-data -- php scripts/testenv/seed-items.php "$DOCROOT" | python3 -I -c 'import json,sys; print(json.load(sys.stdin)["url"])')
curl -fsS "$url" | grep 'data-item-tooltip' >/dev/null || { echo "no item in $url" >&2; exit 1; }
for package in "applications AP" "raids RA" "trophies TR" "winter WI"; do
	# shellcheck disable=SC2086
	node scripts/testenv/uninstall-package.cjs "$(name_of $package)" >/dev/null
done
bash tests/install-window.sh "$(name_of roster RO)" "/ /index.php?article-list/ ${url#http://localhost}" uninstall

left=$(mysql wsc -N -B -e "
	SELECT 'package', package FROM wcf1_package WHERE package = 'de.pf90.lootandorder.roster'
	UNION ALL SELECT 'table', table_name FROM information_schema.tables WHERE table_schema = 'wsc' AND table_name LIKE 'wcf1\_lootandorder\_%'
	UNION ALL SELECT 'bbcode', bbcodeTag FROM wcf1_bbcode WHERE bbcodeTag = 'item'
	UNION ALL SELECT 'cronjob', cronjobName FROM wcf1_cronjob WHERE cronjobName LIKE '%lootandorder.roster%'
	UNION ALL SELECT 'object type', objectType FROM wcf1_object_type WHERE objectType LIKE '%lootandorder.roster%'
	UNION ALL SELECT 'template listener', name FROM wcf1_template_listener WHERE templateCode LIKE '%lootAndOrderItem%'
	UNION ALL SELECT 'option', optionName FROM wcf1_option WHERE optionName LIKE 'lootandorder\_%' AND optionName NOT LIKE '%slideshow%'
	UNION ALL SELECT 'phrase', languageItem FROM wcf1_language_item WHERE languageItem LIKE 'wcf.lootandorder.item.%'")
files=$(find "$DOCROOT" -path "$DOCROOT/log" -prune -o -path '*compiled*' -prune -o -iname '*lootandorderitem*' -print -o -path '*js/lootandorder/item*' -print)
[[ -z "$left$files" ]] || { printf 'left behind:\n%s\n%s\n' "$left" "$files"; exit 1; }
curl -fsS "$url" | grep -F ']Schlägel[/item]' >/dev/null || { echo "item text missing after uninstall" >&2; exit 1; }
echo "roster-uninstall: OK"
