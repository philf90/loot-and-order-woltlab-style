#!/usr/bin/env bash
# Statische Analyse aller Pakete mit PHPStan (tests/ci/phpstan/, Version über composer.lock gepinnt) gegen den echten Core
# 6.2.9 aus scripts/ci/setup-wcf.sh. Findet z. B. Aufrufe fehlender Methoden und falsche Parameterzahlen (docs/ci.md).
#   bash scripts/ci/phpstan.sh [weitere PHPStan-Optionen]
set -euo pipefail
ROOT=$(cd "$(dirname "$0")/../.." && pwd)
cd "$ROOT/tests/ci/phpstan"
bash "$ROOT/scripts/ci/setup-wcf.sh" > /dev/null   # nach build/wcf/, von phpstan.neon eingelesen
composer install --no-interaction --no-progress --quiet
vendor/bin/phpstan analyse --no-progress --memory-limit=2G "$@"
