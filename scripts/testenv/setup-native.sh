#!/usr/bin/env bash
# Prepares a local, disposable WoltLab Suite 6.2.9 test environment on Ubuntu 24.04:
# MariaDB + Apache/PHP 8.3, an empty database and the unpacked official setup files.
# It does NOT run the WoltLab installer itself (see scripts/testenv/install-wsc.cjs).
#
# Usage: sudo scripts/testenv/setup-native.sh [path/to/woltlab-suite-6.2.9.zip]
#   Without an argument the official archive is downloaded. Either way its SHA-256 is verified.
#
# Never use this against a production system. Generated credentials stay outside the repository.
set -euo pipefail

WSC_VERSION="6.2.9"
WSC_URL="https://assets.woltlab.com/release/woltlab-suite-${WSC_VERSION}.zip"
WSC_SHA256="baf6efcbbe7bc18422195a28e21ca4b48ba13effef73f341e1c867319cd8f40b"
STATE_DIR="${WSC_TESTENV_STATE:-/var/lib/wsc-testenv}"
DOCROOT="${WSC_TESTENV_DOCROOT:-/var/www/wsc}"
# Port 80 on purpose: WoltLab treats plain HTTP as a secure context only if HTTP_HOST is exactly
# "localhost", "127.0.0.1" or "*.localhost" (RouteHandler::secureContext()); "localhost:8080" fails.
PORT="${WSC_TESTENV_PORT:-80}"
DB_NAME="wsc"
DB_USER="wsc"

log() { printf '[setup] %s\n' "$*"; }

[ "$(id -u)" -eq 0 ] || { echo "run as root" >&2; exit 1; }

log "installing packages"
export DEBIAN_FRONTEND=noninteractive
# php8.3-gmp: test.php of 6.2.9 requires gmp or bcmath (not listed in the release readme); php8.3-zip: only for scripts/testenv/seed-quest-maps.php
# A fresh container has empty package lists (seen 2026-12-07: "Unable to locate package apache2")
apt-get update -q >/dev/null
apt-get install -y -q mariadb-server apache2 libapache2-mod-php8.3 php8.3-{curl,gd,gmp,intl,mbstring,mysql,xml,zip} rsync unzip >/dev/null

mkdir -p "$STATE_DIR"
chmod 700 "$STATE_DIR"

log "starting MariaDB"
if ! mysqladmin ping --silent 2>/dev/null; then
	service mariadb start >/dev/null
fi
mysql --version

if [ ! -f "$STATE_DIR/db-password" ]; then
	head -c 24 /dev/urandom | base64 | tr -dc 'A-Za-z0-9' > "$STATE_DIR/db-password"
	chmod 600 "$STATE_DIR/db-password"
fi
DB_PASSWORD="$(cat "$STATE_DIR/db-password")"
mysql <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASSWORD}';
ALTER USER '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASSWORD}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';
FLUSH PRIVILEGES;
SQL
log "database '${DB_NAME}' and user '${DB_USER}' ready (password in ${STATE_DIR}/db-password)"

ARCHIVE="${1:-}"
if [ -z "$ARCHIVE" ]; then
	ARCHIVE="$STATE_DIR/woltlab-suite-${WSC_VERSION}.zip"
	if [ ! -f "$ARCHIVE" ]; then
		log "downloading ${WSC_URL}"
		curl -fsSL --retry 4 --retry-all-errors -o "$ARCHIVE.part" "$WSC_URL"
		mv "$ARCHIVE.part" "$ARCHIVE"
	fi
fi
log "verifying SHA-256 of ${ARCHIVE}"
echo "${WSC_SHA256}  ${ARCHIVE}" | sha256sum -c --quiet -

if [ ! -f "$DOCROOT/WCFSetup.tar.gz" ] && [ ! -f "$DOCROOT/index.php" ]; then
	log "unpacking setup files into ${DOCROOT}"
	mkdir -p "$DOCROOT"
	tmp="$(mktemp -d)"
	unzip -q "$ARCHIVE" 'upload/*' -d "$tmp"
	cp "$tmp"/upload/* "$DOCROOT"/
	rm -rf "$tmp"
fi
chown -R www-data:www-data "$DOCROOT"

log "configuring Apache on 127.0.0.1:${PORT}"
LISTEN_LINE=""
[ "$PORT" = "80" ] || LISTEN_LINE="Listen 127.0.0.1:${PORT}"
cat > /etc/apache2/sites-available/wsc-testenv.conf <<APACHE
${LISTEN_LINE}
<VirtualHost 127.0.0.1:${PORT} [::1]:${PORT}>
	ServerName localhost
	DocumentRoot ${DOCROOT}
	<Directory ${DOCROOT}>
		AllowOverride All
		Require local
	</Directory>
	ErrorLog \${APACHE_LOG_DIR}/wsc-testenv-error.log
	CustomLog \${APACHE_LOG_DIR}/wsc-testenv-access.log combined
</VirtualHost>
APACHE
# revalidate_freq=0: Tests legen Daten über die Kommandozeile an; sonst liest Apache bis zu 2 s lang alte Cache-Dateien aus dem OPcache
cat > /etc/php/8.3/apache2/conf.d/99-wsc-testenv.ini <<'INI'
memory_limit = 256M
upload_max_filesize = 64M
post_max_size = 64M
max_execution_time = 300
opcache.revalidate_freq = 0
INI
a2dissite -q 000-default >/dev/null 2>&1 || true
a2ensite -q wsc-testenv >/dev/null
a2enmod -q rewrite >/dev/null
# GitHub runners ship Apache with mpm_event; mod_php needs mpm_prefork
a2dismod -q -f mpm_event mpm_worker >/dev/null 2>&1 || true
a2enmod -q mpm_prefork php8.3 >/dev/null
service apache2 restart >/dev/null

URL="http://localhost"; [ "$PORT" = "80" ] || URL="http://localhost:${PORT}"
# not grep -q: it closes the pipe at the first match and curl then fails (exit 23, pipefail)
if [ -f "$DOCROOT/install.php" ] && ! curl -fsS "$URL/install.php" | grep 'name="languageCode"' >/dev/null; then
	echo "[setup] ${URL}/install.php does not show the installer:" >&2
	curl -sS -i "$URL/install.php" | head -c 1500 >&2
	tail -5 /var/log/apache2/*error.log >&2 || true
	apache2ctl -S -M 2>&1 | head -60 >&2
	exit 1
fi
log "done: ${URL}/install.php"
