# Entwicklungs- und Testumgebung (Vorschlag)

Stand: 2026-12-06 · Status: **Vorschlag, nicht umgesetzt, nicht getestet**. Umsetzung in Phase 2 nach Freigabe.

## 1. Ausgangslage (geprüft in Phase 1)

- Es existiert **keine** WoltLab-Suite-6.2.9-Testinstallation.
- WoltLab Suite Core 6.2.9 ist frei verfügbar (LGPL-2.1+):
  `https://assets.woltlab.com/release/woltlab-suite-6.2.9.zip`,
  12 723 891 Byte, SHA-256 `baf6efcbbe7bc18422195a28e21ca4b48ba13effef73f341e1c867319cd8f40b` (Abruf 2026-12-06).
  Inhalt: `upload/WCFSetup.tar.gz`, `upload/install.php`, `upload/test.php`, Readme/Lizenztexte.
- **WoltLab Suite Forum** ist kommerziell lizenziert und wird **nicht** aus öffentlichen Quellen bezogen.
  Bereitstellung durch den Projektverantwortlichen (Installationsarchiv aus dem WoltLab-Kundenbereich oder
  Paketserver-Zugang). Lizenzschlüssel, Zugangsdaten und Archive werden **nie** ins Repository übernommen.
- Arbeitsumgebung der Analyse: PHP 8.3.6 mit allen geforderten Erweiterungen (GD 2.3.3 mit WebP), Composer,
  Playwright/Chromium vorhanden; kein Datenbankserver; Docker-Client und `dockerd` installiert, Daemon nicht
  gestartet. Die Analyseumgebung ist flüchtig – eine dort installierte Instanz muss per Skript reproduzierbar sein.

## 2. Systemanforderungen (verifiziert, Details in `technical-analysis.md` 6.11)

- PHP 8.3 (empfohlen; Setup akzeptiert 8.1.2–8.4.x, Readme nennt 8.1.2+/8.2/8.3), 64 Bit, `memory_limit` ≥ 128 MiB
- Erweiterungen: ctype, curl, dom, exif, intl, libxml, mbstring, openssl, pdo, pdo_mysql (mysqlnd), zlib,
  GD **oder** Imagick jeweils mit WebP
- MariaDB ≥ 10.5.15 oder MySQL ≥ 8.0.30 (InnoDB)
- Aufruf über `http://localhost` (gilt im Setup als sicherer Kontext) oder HTTPS
- ausgehende HTTPS-Verbindungen (u. a. für den Schriften-Download von `fonts.woltlab.com`)

## 3. Empfohlene Variante: Docker Compose (lokal beim Entwickler)

Reproduzierbar, getrennt vom Produktivsystem, beliebig oft neu aufsetzbar. Skizze – **ungetestet**:

```yaml
# docker/compose.yaml (Entwurf)
services:
  db:
    image: mariadb:10.11            # erfüllt >= 10.5.15
    environment:
      MARIADB_DATABASE: wsc
      MARIADB_USER: wsc
      MARIADB_PASSWORD: ${WSC_DB_PASSWORD:?set in .env}   # .env ist per .gitignore ausgeschlossen
      MARIADB_RANDOM_ROOT_PASSWORD: "1"
    volumes: [db:/var/lib/mysql]
  web:
    build: ./web                    # php:8.3-apache + Erweiterungen, siehe unten
    ports: ["127.0.0.1:8080:80"]
    volumes: [wsc:/var/www/html]
    depends_on: [db]
volumes: { db: {}, wsc: {} }
```

```dockerfile
# docker/web/Dockerfile (Entwurf)
FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends \
      libicu-dev libpng-dev libjpeg-dev libwebp-dev libfreetype6-dev unzip \
 && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
 && docker-php-ext-install gd intl exif pdo_mysql \
 && rm -rf /var/lib/apt/lists/*
RUN echo "memory_limit=256M" > /usr/local/etc/php/conf.d/wsc.ini
```

Ablauf:
1. `scripts/fetch-woltlab-core.sh` (Phase 2) lädt das offizielle ZIP und bricht ab, wenn der SHA-256 nicht dem
   oben dokumentierten Wert entspricht; entpackt `upload/*` in das Web-Volume.
2. `http://localhost:8080/install.php` aufrufen, Setup durchlaufen (DB-Host `db`). Der Setup-Code kennt einen
   Entwicklermodus (`install.php?dev=1`) mit DB-Zugangsdaten aus Umgebungsvariablen (`WCFSETUP_DBHOST` usw.,
   `WCFSetup.class.php` Z. 455–461); ob sich damit eine vollständig automatische Installation erreichen lässt,
   wird in Phase 2 geprüft.
3. Forum-Paket (sofern bereitgestellt) über ACP → Pakete installieren.
4. Testdaten anlegen (Skript oder dokumentierte manuelle Schritte), danach Datenbank-Dump als Ausgangszustand
   (enthält keine Produktivdaten, wird nicht committet).

## 4. Alternative: Native Installation in der Cloud-Arbeitsumgebung

Für automatisierte Tests durch den Coding-Agenten: MariaDB aus den Distributionspaketen, PHP 8.3 mit eingebautem
Webserver oder Apache, Aufruf über `http://localhost`. Vorteil: sofort nutzbar ohne Docker-Daemon. Nachteil:
Umgebung ist flüchtig; Installation muss bei jeder Sitzung skriptgesteuert wiederholt werden. Forum nur, wenn das
Lizenzpaket in der Sitzung bereitgestellt wird (nicht im Repository).

Hinweis: Ob in der Cloud-Umgebung Paketinstallationen (MariaDB) und das Starten von `dockerd` zulässig sind, wird zu
Beginn von Phase 2 geprüft.

## 5. Arbeitsablauf (geplant)

1. `scripts/build.sh` → `dist/…`
2. Import bzw. Paketinstallation in der Testinstanz
3. Playwright-Tests und Screenshots (`tests/`)
4. Für Re-Import-Tests: Stil aus Testinstanz entfernen oder bewusst Update-Pfad testen (Update übernimmt nur SCSS!)
5. Debug-Modus der Testinstanz aktivieren, damit das kompilierte CSS unkomprimiert lesbar ist
   (`StyleCompiler::makeCompiler()`: expandierte Ausgabe bei `ENABLE_DEBUG_MODE` und `ENABLE_DEVELOPER_TOOLS`).

## 6. Offene Punkte

- Bereitstellung WoltLab Suite Forum (V2)
- Liste der produktiv installierten Apps/Plugins und Versionen (V3)
- Entscheidung Docker lokal vs. native Cloud-Instanz (beides wird vorbereitet, sofern technisch möglich)
