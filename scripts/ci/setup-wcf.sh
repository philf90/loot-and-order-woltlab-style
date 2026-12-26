#!/usr/bin/env bash
# Holt die für den Build nötigen Teile von WoltLab Suite Core 6.2.9 (LGPL, github.com/WoltLab/WCF) nach build/wcf/:
# lib/ (scssphp 2.1.0 samt Autoloader; Klassen für PHPStan, scripts/ci/phpstan.sh) und die Core-Mixins (style/bootstrap/) für
# das SCSS-Testkompilat von scripts/build.sh. Nur lesend, nicht versioniert (build/ ist ausgeschlossen). Commit wie scripts/validate.sh.
# Ausgabe: Pfad für LO_WCF_DIR (build/wcf/wcfsetup/install/files).
set -euo pipefail
ROOT=$(cd "$(dirname "$0")/../.." && pwd)
COMMIT=$(sed -n 's/^WCF_COMMIT=\([0-9a-f]\{40\}\).*/\1/p' "$ROOT/scripts/validate.sh")
[[ -n "$COMMIT" ]] || { echo "WCF_COMMIT not found in scripts/validate.sh" >&2; exit 1; }
AV=$(sed -n 's/^WCF_COMMIT=\([0-9a-f]\{40\}\).*/\1/p' "$ROOT/scripts/build-avatars.sh")
[[ "$AV" == "$COMMIT" ]] || { echo "WCF_COMMIT differs between validate.sh and build-avatars.sh" >&2; exit 1; }
DIR="$ROOT/build/wcf"
# lib/data/: fehlt in Kopien aus der Zeit vor PHPStan
if [[ "$(git -C "$DIR" rev-parse HEAD 2>/dev/null || true)" != "$COMMIT" || ! -d "$DIR/wcfsetup/install/files/lib/data" ]]; then
	rm -rf "$DIR"
	git init -q "$DIR"
	git -C "$DIR" remote add origin https://github.com/WoltLab/WCF.git
	git -C "$DIR" sparse-checkout set --no-cone /wcfsetup/install/files/lib/ /wcfsetup/install/files/style/bootstrap/
	# bis zu 4 Versuche: GitHub antwortet gelegentlich mit 5xx (2026-12-25). Auch checkout lädt nach (blob:none).
	for try in 1 2 3 4; do
		if git -C "$DIR" fetch -q --depth 1 --filter=blob:none origin "$COMMIT" && git -C "$DIR" checkout -q FETCH_HEAD; then break; fi
		[[ "$try" -lt 4 ]] || { echo "WCF download failed after $try attempts" >&2; exit 1; }
		sleep $((try * 5))
	done
fi
[[ "$(git -C "$DIR" rev-parse HEAD)" == "$COMMIT" ]] || { echo "unexpected WCF commit" >&2; exit 1; }
OUT="$DIR/wcfsetup/install/files"
for f in lib/system/api/autoload.php style/bootstrap/mixin.scss; do [[ -f "$OUT/$f" ]] || { echo "missing $f in WCF checkout" >&2; exit 1; }; done
echo "$OUT"
