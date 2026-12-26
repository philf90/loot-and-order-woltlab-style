#!/usr/bin/env bash
# Ruft Seiten als Gast ab, WÄHREND ein Paket installiert, aktualisiert oder deinstalliert wird. Anlass: Fehler
# „Undefined constant LOOTANDORDER_WINTER_ENABLE“ während der Erstinstallation von Winter 0.1.1 auf der Zielseite
# (2026-12-24); Raids 0.2.1 hatte bei der Deinstallation dasselbe Problem (K18).
# Nur für die lokale Instanz (scripts/testenv/). Die Schritte laufen in der angegebenen Reihenfolge.
#   bash tests/install-window.sh '<Paketname>' '<Pfade, durch Leerzeichen getrennt>' <archiv|uninstall> […]
# LO_POST_GAP_MS (Vorgabe 1500) hält die Schritte auseinander, damit jeder Zwischenstand abgefragt wird.
set -euo pipefail
cd "$(dirname "$0")/.."
[ $# -ge 3 ] || { echo "usage: install-window.sh <name> <paths> <archive|uninstall> [...]" >&2; exit 2; }
BASE=http://localhost NAME=$1
read -ra PATHS <<<"$2"; shift 2
export LO_POST_GAP_MS="${LO_POST_GAP_MS:-1500}"
CODES=$(mktemp); trap 'rm -f "${CODES:?}" "${CODES:?}.log"' EXIT
failed=0
phase() { # <bezeichnung> <befehl…>
	local label=$1 rc=0; shift; : >"$CODES"
	"$@" >"$CODES.log" 2>&1 & local pid=$!
	while kill -0 "$pid" 2>/dev/null; do
		for path in "${PATHS[@]}"; do
			curl -s -m 20 -o /dev/null -w "%{http_code} $path\n" "$BASE$path" >>"$CODES" || true
		done
	done
	wait "$pid" || rc=$?
	grep -qE 'step=success' "$CODES.log" || rc=1
	local total bad; total=$(wc -l <"$CODES"); bad=$(grep -vc '^200 ' "$CODES" || true)
	echo "$label: $total Abrufe, $bad Fehler, Vorgang $([ "$rc" = 0 ] && echo ok || echo FEHLGESCHLAGEN)"
	[ "$bad" = 0 ] || sort "$CODES" | uniq -c | sed 's/^/  /'
	[ "$rc" = 0 ] || tail -5 "$CODES.log"
	[ "$rc" = 0 ] && [ "$bad" = 0 ] && [ "$total" -ge 20 ] || failed=1
}
for step in "$@"; do
	if [ "$step" = uninstall ]; then
		phase "Deinstallation" node scripts/testenv/uninstall-package.cjs "$NAME" "$BASE"
	else
		phase "Installation $(basename "$step")" node scripts/testenv/install-package.cjs "$step" "$NAME" "$BASE"
	fi
done
[ "$failed" = 0 ] && echo "install-window: OK" || { echo "install-window: FAILED"; exit 1; }
