#!/usr/bin/env bash
# Baut für die Datenbank- und Browsertests (docs/ci.md, Job „integration“) eine leere WoltLab-Instanz mit allen Paketen
# aus dist/ auf: Core 6.2.9 (offizielles Archiv, SHA-256 geprüft), Stil, Avatare, Roster, Bewerbungen, Trophäen,
# Kalender-Ersatz (tests/raids/stub-calendar/), Raids, Winter,
# Slideshow-Ersatz (tests/slideshow/stub-slideshow/), Slideshow. Danach Testoptionen, Willkommensbanner und ein
# Schnappschuss, den scripts/ci/integration-test.sh vor jedem Test wiederherstellt.
#   sudo -E bash scripts/ci/integration-setup.sh        (vorher alle Pakete bauen)
# Nur für flüchtige Umgebungen. Bricht ab, wenn schon eine Instanz da ist (dann scripts/testenv/reset.sh, das löscht sie).
set -euo pipefail
cd "$(dirname "$0")/../.."
STATE="${WSC_TESTENV_STATE:-/var/lib/wsc-testenv}"
DOCROOT="${WSC_TESTENV_DOCROOT:-/var/www/wsc}"
[[ $EUID -eq 0 ]] || { echo "run as root" >&2; exit 1; }
[[ ! -e "$DOCROOT" ]] || { echo "$DOCROOT exists; this script only builds new instances" >&2; exit 1; }
t0=$SECONDS
step() { echo "[integration-setup] $((SECONDS - t0)) s: $*"; }

name_of() { sed -n "s/^$2_NAME=\"\(.*\)\"\$/\1/p" "packages/$1/release.conf"; }
archive_in() { # genau ein Archiv je Paket, sonst ist unklar, was getestet wird
	local found=("$1"/*.tar.gz)
	[[ ${#found[@]} -eq 1 && -f "${found[0]}" ]] || { echo "expected exactly one archive in $1" >&2; return 1; }
	echo "${found[0]}"
}
install_package() { # <archiv> <anzeigename>
	[[ -n "$2" ]] || { echo "display name missing for $1" >&2; return 1; }
	local out; out=$(node scripts/testenv/install-package.cjs "$1" "$2" 2>&1) || { echo "$out"; return 1; }
	grep -q '^page errors: none$' <<<"$out" || { echo "$out"; return 1; }
	step "installiert: $2 ($(basename "$1"))"
}

# vor der langen Installation prüfen, ob alles gebaut ist
STYLE=$(archive_in dist); AVATARS=$(archive_in dist/avatars); ROSTER=$(archive_in dist/roster)
APPLICATIONS=$(archive_in dist/applications); TROPHIES=$(archive_in dist/trophies); RAIDS=$(archive_in dist/raids)
WINTER=$(archive_in dist/winter); SLIDESHOW=$(archive_in dist/slideshow)

bash scripts/testenv/setup-native.sh
step "Server bereit"
node scripts/testenv/install-wsc.cjs | tail -2
node scripts/testenv/first-time-setup.cjs | tail -1
step "WoltLab installiert"

install_package "$STYLE" "Loot & Order – Horde Edition"
install_package "$AVATARS" "$(name_of avatars AV)"
install_package "$ROSTER" "$(name_of roster RO)"
install_package "$APPLICATIONS" "$(name_of applications AP)"
install_package "$TROPHIES" "$(name_of trophies TR)"
install_package "$(bash tests/raids/build-stub-calendar.sh)" "TEST-STUB Kalender (nur lokale Tests)"
install_package "$RAIDS" "$(name_of raids RA)"
install_package "$WINTER" "$(name_of winter WI)"
install_package "$(bash tests/slideshow/build-stub-slideshow.sh)" "TEST-STUB Slideshow (nur lokale Tests)"
install_package "$SLIDESHOW" "$(name_of slideshow SL)"

# Erfundene API-Zugangsdaten, die einige Tests voraussetzen. Der Proxy zeigt auf einen geschlossenen Port: Selbst ein
# Cronjob oder ein Test ohne eigene HTTP-Attrappe erreicht Blizzard nicht.
runuser -u www-data -- php -r '
	chdir($argv[1]); require $argv[1] . "/global.php";
	wcf\data\option\OptionEditor::import([
		"lootandorder_client_id" => "dummy", "lootandorder_client_secret" => "dummy",
		"lootandorder_guild_slug" => "test-guild", "proxy_server_http" => "http://127.0.0.1:9",
	]);' "$DOCROOT"
for want in "'PROXY_SERVER_HTTP', 'http://127.0.0.1:9'" "'LOOTANDORDER_CLIENT_ID', 'dummy'"; do
	grep -qF "$want" "$DOCROOT/options.inc.php" || { echo "option not set: $want" >&2; exit 1; }
done
node scripts/testenv/create-hero-box.cjs | tail -1
install -d -o www-data -m 0700 "${RAIDS_TESTENV_STATE:-/var/lib/wsc-testenv-raids}"

step "Schnappschuss"
mysqldump --single-transaction wsc > "$STATE/integration.sql"
tail -1 "$STATE/integration.sql" | grep -q 'Dump completed' || { echo "incomplete dump" >&2; exit 1; }
rsync -a --delete "$DOCROOT/" "$STATE/integration-files/"
step "fertig"
