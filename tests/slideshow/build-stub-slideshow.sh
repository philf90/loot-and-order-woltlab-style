#!/usr/bin/env bash
# Baut den TEST-STUB der Slideshow (tests/slideshow/stub-slideshow/README.md) nach build/stub-slideshow/. Nur für lokale Tests.
set -euo pipefail
export LC_ALL=C
ROOT=$(cd "$(dirname "$0")/../.." && pwd)
SRC="$ROOT/tests/slideshow/stub-slideshow"
OUT="$ROOT/build/stub-slideshow"
rm -rf "${OUT:?}"
mkdir -p "$OUT/package"
cp "$SRC/package.xml" "$OUT/package/"
(cd "$SRC/templates" && tar -cf "$OUT/package/templates.tar" -- *.tpl)
(cd "$OUT/package" && tar -czf "$OUT/de.darkwood-studios.wcf.slideshow_stub.tar.gz" package.xml templates.tar)
echo "$OUT/de.darkwood-studios.wcf.slideshow_stub.tar.gz"
