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

TESTS=(api-client armory-lock armory-refresh battlenet-link character-store game-icons guild-member-group incomplete-responses log-secrets recipe-refresh
	application-store applications trophies raids winter winter-install)

restore() {
	service apache2 stop >/dev/null 2>&1
	mysql -e 'DROP DATABASE IF EXISTS `wsc`; CREATE DATABASE `wsc` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;' \
		&& mysql wsc < "$STATE/integration.sql" \
		&& rsync -a --delete "$STATE/integration-files/" "$DOCROOT/" \
		&& service apache2 start >/dev/null 2>&1 \
		&& curl -fsS -o /dev/null --retry 5 --retry-connrefused --retry-delay 1 http://localhost/
}
as_www() { timeout 300 runuser -u www-data -- "$@"; }
run() {
	case "$1" in
		application-store) as_www php tests/applications/application-store-test.php "$DOCROOT" ;;
		applications) timeout 300 node tests/applications/e2e-local.cjs "$DOCROOT" ;;
		trophies) as_www php tests/trophies/install-check.php "$DOCROOT" ;;
		raids)
			local seed; seed=$(as_www php tests/raids/seed-local.php "$DOCROOT") || { echo "$seed"; return 1; }
			timeout 300 node tests/raids/e2e-local.cjs "$seed" || return 1
			as_www php tests/raids/cleanup-local.php "$DOCROOT" "$(python3 -I -c 'import json,sys; print(json.loads(sys.argv[1])["raidDate"])' "$seed")" ;;
		winter) timeout 300 node tests/winter/e2e-local.cjs ;;
		winter-install)
			node scripts/testenv/uninstall-package.cjs "$(sed -n 's/^WI_NAME="\(.*\)"$/\1/p' packages/winter/release.conf)" \
				&& timeout 300 bash tests/winter/install-window.sh dist/winter/*.tar.gz ;;
		battlenet-link)
			as_www php tests/roster/battlenet-link-test.php "$DOCROOT" && timeout 120 node tests/roster/battlenet-link-local.cjs "$DOCROOT" ;;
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
		sed 's/^/     /' "$out" | tail -60
		# Kopfzeilen der letzten Einträge im Fehlerprotokoll; manche Tests schreiben absichtlich welche
		grep -hE '^(Message|File|Request URI):' "$DOCROOT"/log/*.txt 2>/dev/null | tail -9 | cut -c1-300 | sed 's/^/     log: /'
		[[ -z "${GITHUB_ACTIONS:-}" ]] || echo "::error::integration test failed: $name"
	fi
done
[[ -z "${GITHUB_STEP_SUMMARY:-}" ]] || printf '### Datenbank- und Browsertests\n\n| Test | Ergebnis | Dauer | Letzte Zeile |\n|---|---|---|---|\n%s' "$summary" >> "$GITHUB_STEP_SUMMARY"
if [[ ${#failed[@]} -gt 0 ]]; then echo "integration: ${#failed[@]} of ${#TESTS[@]} FAILED: ${failed[*]}"; exit 1; fi
echo "integration: ${#TESTS[@]} of ${#TESTS[@]} tests ok"
