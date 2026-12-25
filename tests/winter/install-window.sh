#!/usr/bin/env bash
# Ruft Seiten als Gast ab, WÄHREND das Winter-Paket installiert, aktualisiert und deinstalliert wird. Anlass: Fehler
# „Undefined constant LOOTANDORDER_WINTER_ENABLE“ während der Erstinstallation von 0.1.1 auf der Zielseite (2026-12-24).
# Nur für die lokale Instanz (scripts/testenv/). Das Paket darf vorher nicht installiert sein, danach ist es entfernt.
#   bash tests/winter/install-window.sh <archiv> [<update-archiv>]
# LO_POST_GAP_MS (Vorgabe 1500) hält die Schritte auseinander, damit jeder Zwischenstand abgefragt wird.
set -euo pipefail
cd "$(dirname "$0")/../.."
BASE=http://localhost NAME='Loot & Order – Winter'
export LO_POST_GAP_MS="${LO_POST_GAP_MS:-1500}"
CODES=$(mktemp); trap 'rm -f "${CODES:?}"' EXIT
failed=0
phase() { # <bezeichnung> <befehl…>
	local label=$1 rc=0; shift; : >"$CODES"
	"$@" >"$CODES.log" 2>&1 & local pid=$!
	while kill -0 "$pid" 2>/dev/null; do
		for path in / '/index.php?article-list/' '/index.php?members-list/'; do
			curl -s -m 20 -o /dev/null -w '%{http_code}\n' "$BASE$path" >>"$CODES" || true
		done
	done
	wait "$pid" || rc=$?
	grep -qE 'step=success' "$CODES.log" || rc=1
	local total bad; total=$(wc -l <"$CODES"); bad=$(grep -vc '^200$' "$CODES" || true)
	echo "$label: $total Abrufe, $bad Fehler ($(sort "$CODES" | uniq -c | xargs)), Vorgang $([ "$rc" = 0 ] && echo ok || echo FEHLGESCHLAGEN)"
	rm -f "$CODES.log"
	[ "$rc" = 0 ] && [ "$bad" = 0 ] && [ "$total" -ge 20 ] || failed=1
}
phase "Installation $(basename "$1")" node scripts/testenv/install-package.cjs "$1" "$NAME" "$BASE"
[ -z "${2:-}" ] || phase "Update $(basename "$2")" node scripts/testenv/install-package.cjs "$2" "$NAME" "$BASE"
phase "Deinstallation" node scripts/testenv/uninstall-package.cjs "$NAME" "$BASE"
[ "$failed" = 0 ] && echo "install-window: OK" || { echo "install-window: FAILED"; exit 1; }
