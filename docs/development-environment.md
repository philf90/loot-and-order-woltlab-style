# Entwicklungs- und Testumgebung

Stand: 2026-12-07 · Status: **Core-Testinstanz umgesetzt und getestet** (native Variante, Abschnitt 3).
Forum: **blockiert** (Abschnitt 5). Docker-Variante: Entwurf, **ungetestet** (Abschnitt 4).

## 1. Ausgangslage

- WoltLab Suite Core 6.2.9 ist frei verfügbar (LGPL-2.1+):
  `https://assets.woltlab.com/release/woltlab-suite-6.2.9.zip`,
  12 723 891 Byte, SHA-256 `baf6efcbbe7bc18422195a28e21ca4b48ba13effef73f341e1c867319cd8f40b` (Abruf 2026-12-06).
  Inhalt: `upload/WCFSetup.tar.gz`, `upload/install.php`, `upload/test.php`, Readme/Lizenztexte.
  `WCFSetup.tar.gz` enthält unter `install/packages/` **nur** `com.woltlab.wcf.tar` (kein Forum).
- Das vom Projektverantwortlichen am 2026-12-07 hochgeladene `woltlab-suite-6.2.9.zip` ist **byte-identisch**
  mit diesem öffentlichen Core-Archiv (gleicher SHA-256) – es enthält also **kein** Forum.
- **WoltLab Suite Forum** ist kommerziell lizenziert und wird nicht aus öffentlichen Quellen bezogen.
  Lizenzschlüssel, Zugangsdaten und Archive werden **nie** ins Repository übernommen.
- Auf der Zielseite werden außer Core + Forum **keine weiteren Plugins** eingesetzt (Auskunft des
  Projektverantwortlichen vom 2026-12-07, V3 erledigt).

## 2. Systemanforderungen (verifiziert, Details in `technical-analysis.md` 6.11)

- PHP 8.3 (Setup akzeptiert 8.1.2–8.4.x, Readme nennt 8.1.2+/8.2/8.3), 64 Bit, `memory_limit` ≥ 128 MiB
- Erweiterungen: ctype, curl, dom, exif, fileinfo, intl, libxml, mbstring, openssl, pdo, pdo_mysql (mysqlnd),
  zlib, **gmp oder bcmath**, GD **oder** Imagick jeweils mit WebP.
  `fileinfo` und `gmp|bcmath` prüft erst `test.php`; die Release-Readme nennt sie nicht.
- MariaDB ≥ 10.5.15 oder MySQL ≥ 8.0.30 (InnoDB)
- **Sicherer Kontext:** HTTPS oder ein `HTTP_HOST`, der *exakt* `localhost`, `127.0.0.1` oder `*.localhost`
  lautet (`RouteHandler::secureContext()`). Ein Host mit Port (`localhost:8080`) gilt **nicht** als sicher und
  wird von `test.php` abgelehnt. Die lokale Instanz läuft deshalb auf **Port 80**.
- ausgehende HTTPS-Verbindungen (u. a. für den Schriften-Download von `fonts.woltlab.com`)

## 3. Native Testinstanz (umgesetzt, getestet am 2026-12-07)

Skripte unter `scripts/testenv/` (Ubuntu 24.04, Root-Rechte, nur für flüchtige Test-Container):

| Skript | Zweck |
|---|---|
| `setup-native.sh [zip]` | installiert MariaDB, Apache, mod_php 8.3, php8.3-gmp; legt DB `wsc`/Benutzer `wsc` mit Zufallspasswort an; prüft den SHA-256 des Core-Archivs (lädt es ohne Argument offiziell herunter); entpackt `upload/*` nach `/var/www/wsc`; Apache-VHost auf `127.0.0.1:80`, `Require local` |
| `install-wsc.cjs` | führt `install.php` per Playwright unbeaufsichtigt aus (Sprache Deutsch, Lizenz, DB, Administrator `TestAdmin` / `admin@example.com`) und wartet auf „Installation abgeschlossen“ |
| `first-time-setup.cjs` | durchläuft die ACP-Ersteinrichtung: Lizenzschritt **ohne** Lizenzdaten übersprungen, Seitentitel „Loot & Order (Testinstanz)“, Zeitzone Europe/Berlin, E-Mail-Defaults (example.com) unverändert; beendet damit den Wartungsmodus |
| `export-style.cjs <id> <datei> [--templates] [--package]` | exportiert einen Stil über das reguläre ACP-Formular (`style-export/<id>/`) |
| `reset.sh` | leert die Datenbank und löscht `/var/www/wsc` für einen Neuaufbau |

Vollständiger Ablauf (getestet, Laufzeit ca. 27 s nach Paketinstallation):

```bash
sudo scripts/testenv/reset.sh                       # nur bei vorhandener Instanz
sudo scripts/testenv/setup-native.sh
sudo node scripts/testenv/install-wsc.cjs
sudo node scripts/testenv/first-time-setup.cjs
```

Ergebnis des Testlaufs: Installationsprotokoll endet mit `nodeType: end`; Frontend `http://localhost/` liefert
HTTP 200; Optionen `offline = 0`, Seitentitel und Zeitzone wie oben gesetzt.

Geheimnisse: DB-Passwort, Administratorpasswort und ACP-Sitzung liegen ausschließlich in
`/var/lib/wsc-testenv/` (Verzeichnis 0700, Dateien 0600), außerhalb des Repositorys, und werden nicht ausgegeben.

Einschränkungen:
- Die Cloud-Arbeitsumgebung ist flüchtig; nach einem Neustart muss der Ablauf wiederholt werden.
- Kein TLS, nur lokal erreichbar. Nicht gegen produktive Systeme verwenden.

## 4. Variante Docker Compose (lokal beim Entwickler, Entwurf – ungetestet)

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
    ports: ["127.0.0.1:80:80"]      # Port 80 zwingend, siehe Abschnitt 2 (sicherer Kontext)
    volumes: [wsc:/var/www/html]
    depends_on: [db]
volumes: { db: {}, wsc: {} }
```

```dockerfile
# docker/web/Dockerfile (Entwurf)
FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends \
      libicu-dev libpng-dev libjpeg-dev libwebp-dev libfreetype6-dev libgmp-dev unzip \
 && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
 && docker-php-ext-install gd intl exif pdo_mysql gmp \
 && rm -rf /var/lib/apt/lists/*
RUN echo "memory_limit=256M" > /usr/local/etc/php/conf.d/wsc.ini
```

Die Playwright-Skripte aus Abschnitt 3 sind mit `baseUrl http://localhost` auch gegen diese Variante nutzbar
(DB-Host dann `db` statt `localhost` – im Skript anzupassen). Nicht getestet.

## 5. Forum (WoltLab Suite Forum 6.2.9) – blockiert

Weg 1 (freigegeben): Paketserver mit der Lizenz des Projektverantwortlichen.

- Endpunkt: `POST https://update.woltlab.com/6.2/` mit `packageName=com.woltlab.wbb`,
  `packageVersion=6.2.9`, `apiVersion=2.1`; Authentifizierung per HTTP Basic (Lizenznummer als Benutzer,
  Seriennummer als Passwort). Ohne Zugangsdaten antwortet der Server mit `401`, Realm
  „Official WoltLab Package Database“.
- Die Zugangsdaten sind als Netzwerk-Secret „WoltLab Lizenz (Paketserver)“ der Umgebung „Standard“
  hinterlegt und werden vom Proxy eingefügt – nicht im Repository, nicht in der Testdatenbank.
- **Stand 2026-12-07:** Der Server lehnt die hinterlegten Daten ab
  (`401`, Header `Wcf-Update-Server-Auth: rejected`). Kein weiterer Versuch, bis die Werte geprüft sind.

Weitere Versuche am 2026-12-07 (nach Korrektur in den Einstellungen und erneutem Speichern über das sichere
Formular): viermal `401`, Antworttext „Please enter a valid WoltLab license number and serial.“ Laut
Projektverantwortlichem sind die Werte korrekt; ob der Fehler beim Proxy oder bei WoltLab liegt, ist aus dieser
Umgebung nicht feststellbar. **Entscheidung:** Der Projektverantwortliche stellt eine eigene Core+Forum-Testinstanz
bereit (Anforderungen siehe Abschnitt 5a).

### 5a. Anforderungen an die bereitgestellte Core+Forum-Testinstanz

- WoltLab Suite Core 6.2.9 + Forum 6.2.9, frische Installation, eigene Datenbank, **keine Produktivdaten**
- aus dieser Cloud-Umgebung per HTTPS erreichbar (z. B. Test-Subdomain mit gültigem Zertifikat);
  optional zusätzlich HTTP-Basic-Auth vor der ganzen Instanz (wird als Netzwerk-Secret hinterlegt)
- eigenes Test-Administratorkonto nur für diese Instanz (Stile verwalten, Pakete installieren)
- synthetische Testdaten: mehrere Kategorien/Foren, Unterforen, Themen mit Antworten, Umfrage, Anhang,
  Zitat, Code-Block, Spoiler, ungelesene Themen, Benutzer mit verschiedenen Gruppen/Rängen
- Debug-Modus aktiv (lesbares CSS); vor Stil-Importen eine Sicherung bzw. ein Snapshot

### 5b. Stand der bereitgestellten Instanz (geprüft 2026-12-07, nur lesend, ohne Login)

- URL: `https://woltlab.pf90.de/` (Repository ist privat; die URL ist kein Geheimnis, Zugangsdaten stehen nicht hier)
- erreichbar per HTTPS, HTTP 200; Server nginx (Plesk), **PHP 8.4.28** (vom Setup akzeptiert: 8.1.2–8.4.x)
- Footer: „WoltLab Suite™ 6.2.9“ (Core-Version); Forum vorhanden (`/forum/`, `data-application="wbb"`,
  Template `boardList`). Die **Forum-Version** ist ohne ACP-Zugang nicht ablesbar – noch zu prüfen.
- Testdaten: nur die Standardforen „Main Category“ und „Default Forum“, **0 Themen, 0 Beiträge**.
- Standardstil `style-1`, Farbschema `system` (Hell/Dunkel nach Systemeinstellung).
- Forenübersicht nutzt in 6.2.9 BEM-Klassen, z. B. `wbbBoardNodeContainerList`, `wbbBoardNodeContainer__header`,
  `wbbBoardNodeList`, `wbbBoardNode__title`, `wbbBoardNode__stats`, `wbbBoardNode__lastPosts`,
  `wbbBoardNode__unreadIcon` (aus dem ausgelieferten HTML, vollständiges Inventar folgt mit Testdaten).
- ACP-Login mit dem Testkonto: **noch nicht möglich**, die Umgebungsvariable `WSC_TEST_ADMIN_PASSWORD` ist in der
  laufenden Sitzung nicht gesetzt (Variablen greifen erst beim nächsten Sitzungsstart).

Alternative (bisheriger Plan): Paketdatei `com.woltlab.wbb.tar` aus dem WoltLab-Kundenbereich bereitstellen; sie wird nur im
flüchtigen Scratch-Verzeichnis gehalten und über ACP → Pakete installiert, nie committet.

## 6. Arbeitsablauf (geplant)

1. `scripts/build.sh` → `dist/…`
2. Import bzw. Paketinstallation in der Testinstanz
3. Playwright-Tests und Screenshots (`tests/`)
4. Für Re-Import-Tests: Stil aus Testinstanz entfernen oder bewusst Update-Pfad testen (Update übernimmt nur SCSS!)
5. Debug-Modus der Testinstanz aktivieren, damit das kompilierte CSS unkomprimiert lesbar ist
   (`StyleCompiler::makeCompiler()`: expandierte Ausgabe bei `ENABLE_DEBUG_MODE` und `ENABLE_DEVELOPER_TOOLS`).

## 7. Offene Punkte

- Forum-Zugang (V2): Lizenzdaten prüfen/korrigieren oder Paketdatei bereitstellen
- Nach Forum-Installation: synthetische Testdaten, Core+Forum-Stilexport, Forum-Selektor-Inventar,
  Prüfung Schrift-Zielpfad (A2) und `hasDarkMode = 0` (A5)
