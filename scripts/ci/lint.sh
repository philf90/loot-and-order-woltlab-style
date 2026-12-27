#!/usr/bin/env bash
# Schnelle Syntaxprüfungen für Pull Requests (docs/ci.md): Shell, PHP, Node, Python, JSON; keine Umgebungsdateien.
set -euo pipefail
ROOT=$(cd "$(dirname "$0")/../.." && pwd)
cd "$ROOT"
export LC_ALL=C
fail=0
err() { echo "::error file=$1::$2"; fail=1; }

while IFS= read -r -d '' f; do bash -n "$f" 2>/tmp/lint.$$ || err "$f" "bash -n: $(head -c 300 /tmp/lint.$$)"; done < <(git ls-files -z '*.sh')
while IFS= read -r -d '' f; do php -l "$f" >/tmp/lint.$$ 2>&1 || err "$f" "php -l: $(head -c 300 /tmp/lint.$$)"; done < <(git ls-files -z '*.php')
while IFS= read -r -d '' f; do node --check "$f" 2>/tmp/lint.$$ || err "$f" "node --check: $(head -c 300 /tmp/lint.$$)"; done < <(git ls-files -z '*.cjs' '*.js' '*.mjs')
while IFS= read -r -d '' f; do python3 -I -c 'import ast, sys; ast.parse(open(sys.argv[1], encoding="utf-8").read(), sys.argv[1])' "$f" 2>/tmp/lint.$$ || err "$f" "python: $(tail -c 300 /tmp/lint.$$)"; done < <(git ls-files -z '*.py')
while IFS= read -r -d '' f; do python3 -I -m json.tool "$f" >/dev/null 2>/tmp/lint.$$ || err "$f" "json: $(head -c 300 /tmp/lint.$$)"; done < <(git ls-files -z '*.json')
# {lang} mit festem Namen in einem Sprachtext wird schon beim Übersetzen der Kategorie aufgelöst: Zeigt er auf dieselbe Kategorie,
# antwortet jede Seite mit Fehler 500 („Circular dependency detected“). Namen mit Variablen löst erst die Anzeige auf.
while IFS= read -r m; do err "${m%%:*}" "{lang} with a fixed name inside a phrase: ${m:0:200}"; done < <(git ls-files '*/language/*.xml' | xargs grep -HnE '\{lang\}[^{]*\{/lang\}' || true)
# keine Umgebungs- oder Zugangsdateien im Repository (AGENTS.md: no secrets in Git)
while IFS= read -r f; do err "$f" "environment file must not be committed"; done < <(git ls-files | grep -E '(^|/)\.env($|\.)' | grep -v '\.env\.example$' || true)
rm -f /tmp/lint.$$
[[ $fail -eq 0 ]] && echo "lint: ok ($(git ls-files '*.sh' '*.php' '*.cjs' '*.js' '*.mjs' '*.py' '*.json' | wc -l) files)"
exit $fail
