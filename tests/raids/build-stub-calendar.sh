#!/usr/bin/env bash
# Baut den TEST-STUB des Kalenders (tests/raids/stub-calendar/README.md) nach build/stub-calendar/. Nur für lokale Tests.
set -euo pipefail
export LC_ALL=C
ROOT=$(cd "$(dirname "$0")/../.." && pwd)
SRC="$ROOT/tests/raids/stub-calendar"
OUT="$ROOT/build/stub-calendar"
rm -rf "$OUT"
mkdir -p "$OUT/package"
cp "$SRC/package.xml" "$SRC/objectType.xml" "$OUT/package/"
(cd "$SRC/files" && tar -cf "$OUT/package/files.tar" acp lib)
(cd "$SRC/templates" && tar -cf "$OUT/package/templates.tar" -- *.tpl)
(cd "$OUT/package" && tar -czf "$OUT/com.woltlab.calendar_stub.tar.gz" package.xml objectType.xml files.tar templates.tar)
echo "$OUT/com.woltlab.calendar_stub.tar.gz"
