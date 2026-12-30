#!/usr/bin/env bash
# Führt die Datenbank- und Browsertests gegen die Instanz aus scripts/ci/integration-setup.sh aus. Vor jedem Test werden
# Datenbank und Dateien auf den Schnappschuss zurückgesetzt, damit sich Testdaten nicht überschneiden.
#   sudo -E bash scripts/ci/integration-test.sh [test …]      ohne Angabe alle; Namen siehe TESTS
# Exit-Code 1, wenn ein Test fehlschlägt oder nicht bis zum Ende läuft; die übrigen laufen trotzdem.
set -uo pipefail
cd "$(dirname "$0")/../.." || exit 1
STATE="${WSC_TESTENV_STATE:-/var/lib/wsc-testenv}"
DOCROOT="${WSC_TESTENV_DOCROOT:-/var/www/wsc}"
export RAIDS_TESTENV_STATE="${RAIDS_TESTENV_STATE:-/var/lib/wsc-testenv-raids}"
export TZ=Europe/Berlin   # wie die Instanz, sonst weicht „heute“ um Mitternacht ab
[[ $EUID -eq 0 ]] || { echo "run as root" >&2; exit 1; }
[[ -s "$STATE/integration.sql" && -d "$STATE/integration-files" ]] || { echo "no snapshot, run scripts/ci/integration-setup.sh first" >&2; exit 1; }

TESTS=(api-client armory-lock armory-refresh battlenet-link character-store game-icons guild-member-group incomplete-responses log-secrets recipe-refresh talent-tree-refresh guild-photo talent-photo guild-hall market-refresh item-refresh quest-link-refresh quest-place-refresh quest-map guild-hall-browser workbench-browser item-links-browser quest-links-browser quest-maps-browser companion-map-browser reputation-browser raid-readiness-browser roster-uninstall
	avatars application-store applications trophies raids raids-leadership raids-store raids-install privacy style-media style-cards winter winter-install slideshow slideshow-install)

restore() {
	service apache2 stop >/dev/null 2>&1
	mysql -e 'DROP DATABASE IF EXISTS `wsc`; CREATE DATABASE `wsc` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;' \
		&& mysql wsc < "$STATE/integration.sql" \
		&& rsync -a --delete "$STATE/integration-files/" "$DOCROOT/" \
		&& service apache2 start >/dev/null 2>&1 \
		&& curl -fsS -o /dev/null --retry 5 --retry-connrefused --retry-delay 1 http://localhost/
}
# Testdaten des Raid-Pakets; JSON in SEED
raid_seed() { SEED=$(as_www php tests/raids/seed-local.php "$DOCROOT") || { echo "$SEED"; return 1; }; }
seed_value() { python3 -I -c 'import json,sys; print(json.loads(sys.argv[1])[sys.argv[2]])' "$SEED" "$1"; }
as_www() { timeout 300 runuser -u www-data -- "$@"; }
run() {
	case "$1" in
		application-store)
			as_www php tests/applications/application-store-test.php "$DOCROOT" && as_www php tests/applications/application-login-test.php "$DOCROOT" ;;
		applications) timeout 300 node tests/applications/e2e-local.cjs "$DOCROOT" ;;
		trophies)
			as_www php tests/trophies/install-check.php "$DOCROOT" && as_www php tests/trophies/resume-test.php "$DOCROOT" ;;
		avatars) as_www php tests/avatars/query-count-test.php "$DOCROOT" ;;
		raids)
			raid_seed && timeout 300 node tests/raids/e2e-local.cjs "$SEED" \
				&& as_www php tests/raids/cleanup-local.php "$DOCROOT" "$(seed_value raidDate)" ;;
		raids-leadership) raid_seed && timeout 300 node tests/raids/leadership-local.cjs "$SEED" ;;
		raids-store) raid_seed && as_www php tests/raids/signup-store-test.php "$DOCROOT" "$SEED" ;;
		raids-install)
			# Terminseite mit Raid-Roster, sonst laufen die Template-Listener nicht
			raid_seed && mysql wsc -e "INSERT IGNORE INTO wcf1_lootandorder_raid_category (categoryID, raidID) VALUES ($(seed_value raidCategory), 1)" \
				&& curl -fsS "http://localhost/index.php?stub-calendar-event/&id=$(seed_value raidDate)" | grep 'data-lootandorder-raid-part="roster"' >/dev/null \
				&& timeout 300 bash tests/install-window.sh "$(sed -n 's/^RA_NAME="\(.*\)"$/\1/p' packages/raids/release.conf)" \
					"/ /index.php?stub-calendar-event/&id=$(seed_value raidDate) /index.php?members-list/" uninstall dist/raids/*.tar.gz ;;
		privacy)
			raid_seed && as_www php tests/privacy/merge-store-test.php "$DOCROOT" "$SEED" \
				&& timeout 300 node tests/privacy/privacy-local.cjs "$DOCROOT" "$SEED" ;;
		style-media)
			as_www php scripts/testenv/seed-character-recipes.php "$DOCROOT" >/dev/null \
				&& as_www php scripts/testenv/seed-articles.php "$DOCROOT" && timeout 300 node tests/style/media-local.cjs ;;
		style-cards)
			as_www php scripts/testenv/seed-character-recipes.php "$DOCROOT" >/dev/null && raid_seed && timeout 300 node tests/style/cards-local.cjs ;;
		winter)
			timeout 300 node tests/winter/e2e-local.cjs && as_www php tests/winter/tainted-style-test.php "$DOCROOT" ;;
		winter-install)
			node scripts/testenv/uninstall-package.cjs "$(sed -n 's/^WI_NAME="\(.*\)"$/\1/p' packages/winter/release.conf)" \
				&& timeout 300 bash tests/install-window.sh "$(sed -n 's/^WI_NAME="\(.*\)"$/\1/p' packages/winter/release.conf)" \
					'/ /index.php?article-list/ /index.php?members-list/' dist/winter/*.tar.gz uninstall ;;
		slideshow) as_www php tests/slideshow/articles-test.php "$DOCROOT" ;;
		slideshow-install)
			# mit Artikeln, sonst gibt die Box während der Schritte nichts aus; Neuinstallation und Update von 0.1.0
			as_www php scripts/testenv/seed-articles.php "$DOCROOT" >/dev/null \
				&& timeout 300 bash tests/install-window.sh "$(sed -n 's/^SL_NAME="\(.*\)"$/\1/p' packages/slideshow/release.conf)" \
					'/ /index.php?article-list/ /index.php?members-list/' uninstall dist/slideshow/*.tar.gz uninstall releases/slideshow/0.1.0/*.tar.gz dist/slideshow/*.tar.gz ;;
		battlenet-link)
			as_www php tests/roster/battlenet-link-test.php "$DOCROOT" && timeout 120 node tests/roster/battlenet-link-local.cjs "$DOCROOT" ;;
		talent-photo)
			as_www php scripts/testenv/seed-character-recipes.php "$DOCROOT" >/dev/null && timeout 300 node tests/roster/talent-photo-local.cjs ;;
		guild-hall-browser) timeout 300 node tests/roster/guild-hall-local.cjs "$DOCROOT" ;;
		workbench-browser) timeout 300 node tests/roster/workbench-local.cjs "$DOCROOT" ;;
		item-links-browser) timeout 300 node tests/roster/item-links-local.cjs "$DOCROOT" ;;
		quest-place-refresh)
			as_www php tests/roster/quest-place-refresh-test.php "$DOCROOT" && as_www php tests/roster/quest-place-refresh-test.php "$DOCROOT" disabled ;;
		quest-links-browser) timeout 300 node tests/roster/quest-links-local.cjs "$DOCROOT" ;;
		quest-map)
			local maps; maps=$(mktemp -d) && chmod 777 "$maps" && as_www php scripts/testenv/seed-quest-maps.php "$DOCROOT" "$maps" >/dev/null \
				&& as_www php tests/roster/quest-map-test.php "$DOCROOT" "$maps" && rm -r "$maps" ;;
		quest-maps-browser) timeout 300 node tests/roster/quest-maps-local.cjs "$DOCROOT" ;;
		companion-map-browser) timeout 300 node tests/roster/companion-map-local.cjs "$DOCROOT" ;;
		reputation-browser)
			# Benutzer und Gruppe „Hallentest“ aus dem ersten Skript, Charaktere mit Armory aus dem zweiten
			as_www php scripts/testenv/seed-guild-hall.php "$DOCROOT" e2e-Kennwort-1 >/dev/null \
				&& as_www php scripts/testenv/seed-character-recipes.php "$DOCROOT" >/dev/null && timeout 300 node tests/roster/reputation-local.cjs ;;
		raid-readiness-browser) timeout 300 node tests/roster/raid-readiness-local.cjs "$DOCROOT" ;;
		roster-uninstall) timeout 300 bash tests/roster/uninstall-local.sh "$DOCROOT" ;;
		*) [[ -f "tests/roster/$1-test.php" ]] || { echo "unknown test: $1"; return 2; }
			as_www php "tests/roster/$1-test.php" "$DOCROOT" ;;
	esac
}

[[ $# -eq 0 ]] || TESTS=("$@")
out=$(mktemp); trap 'rm -f "$out"' EXIT
failed=(); summary=""
for name in "${TESTS[@]}"; do
	t=$SECONDS; rc=0
	if restore; then run "$name" >"$out" 2>&1 || rc=$?; else echo "restore failed" >"$out"; rc=99; fi
	last=$(grep -v '^\s*$' "$out" | tail -1)
	if [[ $rc -eq 0 ]]; then
		summary+="| $name | ok | $((SECONDS - t)) s | ${last//|/ } |"$'\n'
		echo "ok   $name ($((SECONDS - t)) s): $last"
	else
		failed+=("$name")
		summary+="| $name | **FEHLER** | $((SECONDS - t)) s | ${last//|/ } |"$'\n'
		echo "FAIL $name ($((SECONDS - t)) s, exit $rc)"
		# alle fehlgeschlagenen Prüfungen, dann das Ende der Ausgabe: lange Tests haben sie weit vor den letzten 60 Zeilen
		grep -a '^FAIL' "$out" | head -40 | cut -c1-1000 | sed 's/^/     /'
		sed 's/^/     /' "$out" | tail -60
		# Kopfzeilen der letzten Einträge im Fehlerprotokoll; manche Tests schreiben absichtlich welche
		grep -hE '^(Message|File|Request URI):' "$DOCROOT"/log/*.txt 2>/dev/null | tail -9 | cut -c1-300 | sed 's/^/     log: /'
		[[ -z "${GITHUB_ACTIONS:-}" ]] || echo "::error::integration test failed: $name"
	fi
done
[[ -z "${GITHUB_STEP_SUMMARY:-}" ]] || printf '### Datenbank- und Browsertests\n\n| Test | Ergebnis | Dauer | Letzte Zeile |\n|---|---|---|---|\n%s' "$summary" >> "$GITHUB_STEP_SUMMARY"
if [[ ${#failed[@]} -gt 0 ]]; then echo "integration: ${#failed[@]} of ${#TESTS[@]} FAILED: ${failed[*]}"; exit 1; fi
echo "integration: ${#TESTS[@]} of ${#TESTS[@]} tests ok"
