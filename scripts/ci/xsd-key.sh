#!/usr/bin/env bash
# Schlüssel des Zwischenspeichers für build/xsd (docs/ci.md „Zwischenspeicher der XSD-Dateien“): WoltLab-Commit und alle in den
# Build-Skripten eingetragenen Prüfsummen. Ändert sich davon etwas, passt kein alter Stand mehr und die Dateien werden neu geladen.
set -euo pipefail
cd "$(dirname "$0")/../.."
export LC_ALL=C
lines=$(grep -ohE '^WCF_COMMIT=[0-9a-f]{40}|\[[A-Za-z]+\.xsd\]=[0-9a-f]{64}' scripts/validate.sh scripts/build-*.sh | sort -u)
grep -q '^WCF_COMMIT=' <<<"$lines" && grep -q '\.xsd\]=' <<<"$lines" || { echo "no XSD checksums found in the build scripts" >&2; exit 1; }
echo "xsd-$(sha256sum <<<"$lines" | cut -c1-64)"
