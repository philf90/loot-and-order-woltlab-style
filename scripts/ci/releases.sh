#!/usr/bin/env bash
# Veröffentlichte Paketversionen unter releases/<paket>/<version>/ (docs/ci.md). Erwartet die Build-Ausgabe in dist/
# (scripts/build.sh, scripts/build-avatars.sh, scripts/build-roster.sh, scripts/build-applications.sh,
# scripts/build-trophies.sh, scripts/build-raids.sh, scripts/build-winter.sh, scripts/build-slideshow.sh).
#
#   scripts/ci/releases.sh check     Pull Request / Branch: prüft gegen den veröffentlichten Stand auf $LO_RELEASE_BASE
#                                    (Standard origin/main), schreibt nichts
#   scripts/ci/releases.sh publish   main (Release-Workflow): wie check gegen das Arbeitsverzeichnis, legt neue
#                                    Versionen unter releases/ ab und schreibt deren Liste nach $GITHUB_OUTPUT (new=…)
#
# Regeln:
#   - Eine veröffentlichte Version ist unveränderlich: baut dieselbe Version heute andere Bytes, schlägt die Prüfung fehl
#     (Quellen geändert, Version nicht erhöht).
#   - Eine neue Version muss größer sein als jede veröffentlichte Version des Pakets (sort -V), die Form x.y.z haben und
#     Versionshinweise haben: Stil „## <version>“ in docs/release-notes.md, Avatar-Paket „## Versionshinweise <version>“
#     in docs/avatar-package.md, Roster-Paket „## Versionshinweise <version>“ in docs/roster-package.md,
#     Bewerbungs-Paket „## Versionshinweise <version>“ in docs/applications-package.md, Trophäen-Paket
#     „## Versionshinweise <version>“ in docs/trophies-package.md, Raid-Paket „## Versionshinweise <version>“ in
#     docs/raids-package.md, Winter-Paket „## Versionshinweise <version>“ in docs/winter-package.md,
#     Slideshow-Paket „## Versionshinweise <version>“ in docs/slideshow-package.md.
#   - releases/ schreibt nur der Release-Workflow; ein Branch darf dort nichts ändern.
#   - Jede veröffentlichte Version hat eine SHA256SUMS, die zu ihren Dateien passt.
set -euo pipefail
ROOT=$(cd "$(dirname "$0")/../.." && pwd)
cd "$ROOT"
export LC_ALL=C
MODE=${1:-}
[[ "$MODE" == check || "$MODE" == publish ]] || { echo "usage: releases.sh check|publish" >&2; exit 2; }
BASE=${LO_RELEASE_BASE:-origin/main}

fail=0
err() { echo "::error::$*"; fail=1; }
note() { echo "::notice::$*"; }

# shellcheck source=/dev/null
source src/release.conf
# shellcheck source=/dev/null
source packages/avatars/release.conf
# shellcheck source=/dev/null
source packages/roster/release.conf
# shellcheck source=/dev/null
source packages/applications/release.conf
# shellcheck source=/dev/null
source packages/trophies/release.conf
# shellcheck source=/dev/null
source packages/raids/release.conf
# shellcheck source=/dev/null
source packages/winter/release.conf
# shellcheck source=/dev/null
source packages/slideshow/release.conf
PKGS=(style avatars roster applications trophies raids winter slideshow)
declare -A VER=([style]=$LO_VERSION [avatars]=$AV_VERSION [roster]=$RO_VERSION [applications]=$AP_VERSION
	[trophies]=$TR_VERSION [raids]=$RA_VERSION [winter]=$WI_VERSION [slideshow]=$SL_VERSION)
declare -A CONF=([style]=src/release.conf [avatars]=packages/avatars/release.conf [roster]=packages/roster/release.conf
	[applications]=packages/applications/release.conf [trophies]=packages/trophies/release.conf
	[raids]=packages/raids/release.conf [winter]=packages/winter/release.conf
	[slideshow]=packages/slideshow/release.conf)
declare -A NOTES=([style]=docs/release-notes.md [avatars]=docs/avatar-package.md [roster]=docs/roster-package.md
	[applications]=docs/applications-package.md [trophies]=docs/trophies-package.md
	[raids]=docs/raids-package.md [winter]=docs/winter-package.md
	[slideshow]=docs/slideshow-package.md)
declare -A HEAD=([style]="## " [avatars]="## Versionshinweise " [roster]="## Versionshinweise " [applications]="## Versionshinweise "
	[trophies]="## Versionshinweise " [raids]="## Versionshinweise " [winter]="## Versionshinweise "
	[slideshow]="## Versionshinweise ")
declare -A FILES=(
	[style]="dist/${LO_PACKAGE}_v${LO_VERSION}.tar.gz dist/${LO_PACKAGE}_v${LO_VERSION}_import.tgz"
	[avatars]="dist/avatars/${AV_PACKAGE}_v${AV_VERSION}.tar.gz"
	[roster]="dist/roster/${RO_PACKAGE}_v${RO_VERSION}.tar.gz"
	[applications]="dist/applications/${AP_PACKAGE}_v${AP_VERSION}.tar.gz"
	[trophies]="dist/trophies/${TR_PACKAGE}_v${TR_VERSION}.tar.gz"
	[raids]="dist/raids/${RA_PACKAGE}_v${RA_VERSION}.tar.gz"
	[winter]="dist/winter/${WI_PACKAGE}_v${WI_VERSION}.tar.gz"
	[slideshow]="dist/slideshow/${SL_PACKAGE}_v${SL_VERSION}.tar.gz"
)

# veröffentlichter Stand
if [[ "$MODE" == check ]]; then
	PUB=$(mktemp -d); trap 'rm -rf "$PUB"' EXIT
	git rev-parse --verify -q "$BASE^{commit}" >/dev/null || { echo "::error::base $BASE not found (fetch it first)"; exit 1; }
	if git cat-file -e "$BASE:releases" 2>/dev/null; then git archive "$BASE" releases | tar -x -C "$PUB"; fi
	PUB="$PUB/releases"
	changed=$(git diff --name-only "$BASE...HEAD" -- releases/ || true)
	[[ -z "$changed" ]] || err "releases/ is written only by the release workflow; this branch changes: $(echo "$changed" | tr '\n' ' ')"
else
	PUB="$ROOT/releases"
fi

# Integrität aller veröffentlichten Versionen
if [[ -d "$PUB" ]]; then
	while IFS= read -r -d '' sums; do
		d=$(dirname "$sums")
		(cd "$d" && sha256sum -c --quiet SHA256SUMS) || err "checksum mismatch in ${d#"$PUB"/}"
		listed=$(awk '{print $2}' "$sums" | sort | tr '\n' ' ')
		present=$(cd "$d" && find . -maxdepth 1 -type f ! -name SHA256SUMS -printf '%P\n' | sort | tr '\n' ' ')
		[[ "$listed" == "$present" ]] || err "${d#"$PUB"/}: files ($present) differ from SHA256SUMS ($listed)"
	done < <(find "$PUB" -mindepth 3 -maxdepth 3 -name SHA256SUMS -print0)
fi

NEW=()
for p in "${PKGS[@]}"; do
	v=${VER[$p]}
	[[ "$v" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]] || { err "$p: version '$v' (${CONF[$p]}) must have the form x.y.z"; continue; }
	missing=0
	for f in ${FILES[$p]}; do [[ -f "$f" ]] || { err "$p: build output $f missing"; missing=1; }; done
	[[ $missing -eq 0 ]] || continue
	for f in ${FILES[$p]}; do note "$p $v: $(basename "$f") $(stat -c %s "$f") bytes, sha256 $(sha256sum "$f" | cut -c1-64)"; done
	dir="$PUB/$p/$v"
	if [[ -d "$dir" ]]; then
		same=1
		for f in ${FILES[$p]}; do
			if ! cmp -s "$f" "$dir/$(basename "$f")"; then
				same=0
				err "$p $v is already released, but the build differs ($(basename "$f")): sources changed without a version bump – raise the version in ${CONF[$p]} and add release notes to ${NOTES[$p]}"
			fi
		done
		[[ $same -eq 1 ]] && echo "$p $v: released, build identical"
		continue
	fi
	latest=$( [[ -d "$PUB/$p" ]] && find "$PUB/$p" -mindepth 1 -maxdepth 1 -type d -printf '%f\n' | sort -V | tail -1 || true)
	if [[ -n "$latest" && "$(printf '%s\n%s\n' "$latest" "$v" | sort -V | tail -1)" != "$v" ]]; then
		err "$p $v is lower than the released version $latest (${CONF[$p]})"; continue
	fi
	vre=${v//./\\.}
	grep -qE "^${HEAD[$p]}${vre}( |$)" "${NOTES[$p]}" || { err "$p $v: no release notes heading '${HEAD[$p]}$v' in ${NOTES[$p]}"; continue; }
	NEW+=("$p $v")
	if [[ "$MODE" == publish && $fail -eq 0 ]]; then
		mkdir -p "$dir"
		for f in ${FILES[$p]}; do cp "$f" "$dir/"; done
		(cd "$dir" && find . -maxdepth 1 -type f ! -name SHA256SUMS -printf '%P\n' | sort | xargs sha256sum > SHA256SUMS)
		echo "$p $v: published to releases/$p/$v/"
	else
		echo "$p $v: new version, will be published after merge into main"
	fi
done

if [[ "$MODE" == publish && -n "${GITHUB_OUTPUT:-}" ]]; then
	{ echo "new=$(IFS=,; echo "${NEW[*]}")"; } >> "$GITHUB_OUTPUT"
fi
[[ $fail -eq 0 ]] && echo "releases $MODE: ok"
exit $fail
