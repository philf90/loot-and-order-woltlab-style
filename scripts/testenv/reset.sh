#!/usr/bin/env bash
# Removes the local WoltLab test instance (database content and document root) so that
# setup-native.sh + install-wsc.cjs can start from a clean state. Local test environment only.
set -euo pipefail
DOCROOT="${WSC_TESTENV_DOCROOT:-/var/www/wsc}"
STATE_DIR="${WSC_TESTENV_STATE:-/var/lib/wsc-testenv}"
[ "$(id -u)" -eq 0 ] || { echo "run as root" >&2; exit 1; }
case "$DOCROOT" in /var/www/*) ;; *) echo "refusing to delete unexpected docroot: $DOCROOT" >&2; exit 1;; esac
mysql -e 'DROP DATABASE IF EXISTS `wsc`; CREATE DATABASE `wsc` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;'
rm -rf "$DOCROOT"
rm -f "$STATE_DIR/admin-password"
echo "[reset] database emptied, ${DOCROOT} removed; run setup-native.sh again"
