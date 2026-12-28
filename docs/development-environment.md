# Entwicklungs- und Testumgebung

Stand: 2026-12-07 · Status: **Core-Testinstanz umgesetzt und getestet** (native Variante, Abschnitt 3; Neuaufbau
am 2026-12-07 erneut getestet, A2/A5 geprüft: §3a, §3b). Forum: über die **Core+Forum-Testinstanz des
Projektverantwortlichen** gelöst (ACP-Zugang, Stilexport, synthetische Testdaten: §5b–§5e).
Docker-Variante: Entwurf, **ungetestet** (Abschnitt 4).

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
| `export-style.cjs <id> <datei> [--templates] [--package] [baseUrl]` | exportiert einen Stil über das reguläre ACP-Formular (`style-export/<id>/`) |
| `acp-login.cjs` | gemeinsamer ACP-Login der Skripte; Benutzer/Passwort über `WSC_ADMIN_USER`/`WSC_ADMIN_PASSWORD` überschreibbar (Standard: `TestAdmin` + Passwortdatei) |
| `set-offline-mode.cjs 0\|1 [baseUrl]` | schaltet den Wartungsmodus aus bzw. ein (Option `offline`, Reiter „Wartungsmodus“ der Optionsseite „Allgemein“), liest neu geladen nach und ruft die Startseite als Gast auf; `LO_POST_GAP_MS` wie `install-package.cjs` |
| `dump-group-permissions.cjs <baseUrl> <ausgabe.json> [--no-acl]` | liest nur lesend alle Gruppen mit allen Gruppenrechten, die Gruppenrechte (ACL) aller Foren und der Artikel-/Kalender-/Medien-Kategorien, Pakete und automatische Gruppenzuweisungen als JSON (2026-12-13, `docs/guild-member-group.md`) |
| `set-acp-option.cjs <baseUrl> <option> 0\|1` | setzt eine Ja/Nein-Option des ACP, liest nach und prüft, dass die übrigen Felder der Optionsseite unverändert sind |
| `set-group-options.cjs <baseUrl> <Gruppe> <option>=<wert> …` | setzt einzelne Gruppenrechte einer Gruppe, liest nach und prüft, dass sich sonst kein Feld geändert hat |
| `create-guild-member-group.cjs <baseUrl> [Vorlage]` | legt „Gildenmitglied“ als Kopie von „Registrierte Benutzer“ an (Mitglieder nein, Rechte und ACL ja), Name und Beschreibung einsprachig, Priorität 50, liest nach (2026-12-13) |
| `delete-user-group.cjs <baseUrl> <Gruppe>` | löscht eine Gruppe über das ACP, nur wenn sie laut Gruppenliste 0 Mitglieder hat; prüft die Liste danach |
| `update-raid-article-content.cjs <baseUrl> <raid>=<artikel-id>[,…]` | ersetzt nur den Inhalt vorhandener Raid-Guides; speichert nur, wenn der Server-Inhalt dem Stand `LO_EXPECT_REV` entspricht; `LO_DRY_RUN=1` vergleicht nur; liest alle Felder zurück |
| `set-raid-article-titles.cjs <baseUrl> <raid>=<artikel-id>[,…]` | setzt nur den Titel aus `manifest.json` (nur wenn der alte Titel der Manifest-Titel mit „(WoW Forever)“ ist); `LO_DRY_RUN=1` liest nur; liest alle übrigen Felder und den Inhalt zurück |
| `set-guild-member-group.cjs <baseUrl> <Gruppe\|none>` | setzt die Roster-Option „Gruppe für Gildenmitglieder“ (ab 0.15.0), liest nach, prüft die übrigen Felder der Seite |
| `seed-guild-member.php <wsc-dir>` | nur lokal: Roster-Fixture anwenden und Benutzer `TestMember` anlegen (für die Prüfung von Roster 0.15.0) |
| `seed-character-recipes.php <wsc-dir>` | nur lokal: leert die Charakter-, Rezept- und Bildtabellen des Roster-Pakets, legt m01, m03 und m07 an und lädt Armory und Rezepte aus den Fixtures (Attrappe, keine Anfrage an Blizzard; für die Prüfung von Roster 0.19.0) |
| `check-character-recipes.cjs <m01-id> <m07-id> [baseUrl] [screenshotDir]` | Oberflächenprüfung „Rezepte von <Charakter>“ (Roster 0.19.0) mit den Daten aus `seed-character-recipes.php`, nur lesend |
| `check-specialization-icons.cjs <m01-id> <m03-id> <m07-id> [baseUrl] [screenshotDir]` | Oberflächenprüfung der Spezialisierungs-Symbole (Roster 0.20.0): „Meine Charaktere“, Gilden-Roster, Armory-Kopf und Talente bei 1440 px und iPhone 13; Charaktere aus `seed-character-recipes.php`, mit TestAdmin verknüpft (m01 184, m03 613, m07 134), Symbole gespeichert; nur lesend. Nicht zusammen mit `tests/raids/seed-local.php` (gleiche Blizzard-IDs) |
| `create-article-slides.cjs <baseUrl> <slider-id> [anzahl]` | legt Slides der neuesten Artikel in „Teaser Slideshow Pro“ an (Titel, Bild, Text, Link); `LO_DRY_RUN=1` zeigt nur an |
| `check-slideshow-blog.cjs <baseUrl> <screenshotDir> [css]` | prüft Teaser-Slideshow, Blog-Artikel und leere Kartenliste, nur lesend (ab Stil 1.1.4) |
| `reset.sh` | leert die Datenbank und löscht `/var/www/wsc` für einen Neuaufbau |

Vollständiger Ablauf (getestet, Laufzeit ca. 27 s nach Paketinstallation):

```bash
sudo scripts/testenv/reset.sh                       # nur bei vorhandener Instanz
sudo scripts/testenv/setup-native.sh
node scripts/testenv/install-wsc.cjs                # als root, aber OHNE sudo (siehe unten)
node scripts/testenv/first-time-setup.cjs
```

Korrekturen nach dem Neuaufbau am 2026-12-07 (frischer Container):
- `setup-native.sh` brach ab (`E: Unable to locate package apache2`, Exit 100), weil die Paketlisten im frischen
  Container leer sind. Das Skript ruft jetzt vorher `apt-get update` auf; danach lief es durch (Exit 0).
- `sudo node …` fand Playwright nicht (`Cannot find module 'playwright'`): `sudo` verwirft `NODE_PATH`
  (`/usr/local/lib/node_modules_global`). Die Sitzung läuft bereits als root, die Node-Skripte werden daher ohne
  `sudo` gestartet (alternativ `sudo env NODE_PATH="$NODE_PATH" node …`). Danach Installation und Ersteinrichtung
  erfolgreich (`first-time-setup` meldet Frontend HTTP 200).

Externe Instanz (Benutzer und Passwort aus der Umgebung, lokales Verhalten unverändert):

```bash
WSC_ADMIN_USER=claude_test WSC_ADMIN_PASSWORD="$WSC_TEST_ADMIN_PASSWORD" \
  node scripts/testenv/export-style.cjs 1 /pfad/ausserhalb/des/repos/style.tgz https://woltlab.pf90.de
```

Ergebnis des Testlaufs: Installationsprotokoll endet mit `nodeType: end`; Frontend `http://localhost/` liefert
HTTP 200; Optionen `offline = 0`, Seitentitel und Zeitzone wie oben gesetzt.

Geheimnisse: DB-Passwort, Administratorpasswort und ACP-Sitzung liegen ausschließlich in
`/var/lib/wsc-testenv/` (Verzeichnis 0700, Dateien 0600), außerhalb des Repositorys, und werden nicht ausgegeben.

Einschränkungen:
- Die Cloud-Arbeitsumgebung ist flüchtig; nach einem Neustart muss der Ablauf wiederholt werden.
- Kein TLS, nur lokal erreichbar. Nicht gegen produktive Systeme verwenden.

### 3a. A2 – Ablageort von Schriftdateien (geprüft 2026-12-07, lokale Instanz)

Quellcode der installierten Instanz (`/var/www/wsc`):
- `FontManager::getCssFilename()` (`lib/system/style/FontManager.class.php` Z. 64–70): heruntergeladene Familien
  liegen unter `WCF_DIR . 'font/families/<Familie>/'` (mit `font.css`). Im Auslieferungszustand liegt dort bereits
  `font/families/Open Sans/` (10 `woff2` + `LICENSE.txt` + `font.css`, aus dem Core-Paket).
- `StyleCompiler` (Z. 613–622) stellt im SCSS die Funktion `getFont($filename, $family: "/", $version: "")`
  bereit; Rückgabe `"../font/" + $family + $filename + $version`, wobei ein nicht leeres `$family` zu
  `families/<Familie>/` wird. Mit `$family = ""` ergibt sich `../font/<datei>`, relativ zu `style/style-<id>.css`
  also `WCF_DIR/font/<datei>`.

Praxistest mit einem minimalen lokalen Testpaket `com.example.lootandorder.a2a5test` (nur in der flüchtigen
Instanz, nicht im Repository): `package.xml` mit `<instruction type="file">files.tar</instruction>` und
`<instruction type="style">style.tgz</instruction>`; `files.tar` enthält `font/lootandorder-a2test/a2-test.woff2`
(77-Byte-Platzhalter, keine echte Schrift); `individualScss` des Stils enthält
`src: url(getFont("lootandorder-a2test/a2-test.woff2", ""))`.

| Prüfung | Ergebnis |
|---|---|
| Installation über ACP → Pakete (Upload) | „Installation abgeschlossen 100%“; Paket-ID 2 |
| Ablage | `/var/www/wsc/font/lootandorder-a2test/a2-test.woff2`; `wcf1_package_installation_file_log`: `application = wcf` |
| HTTP | `GET http://localhost/font/lootandorder-a2test/a2-test.woff2` → `200`, `Content-Type: font/woff2` (Apache) |
| Kompiliertes CSS (`style/style-3.css`, nach Neuinstallation) | `@font-face{font-family:"LoA2Test";src:url("../font/lootandorder-a2test/a2-test.woff2") format("woff2")}` |
| Deinstallation | Paket, Stil, Datei, Verzeichnis `font/lootandorder-a2test/` und `images/style-2/` entfernt; File-Log leer |

**Ergebnis A2:** Zielpfad für Cinzel: `font/lootandorder/` (eigener Unterordner unter `WCF_DIR/font/`, nicht
`font/families/`), File-PIP ohne `application`-Attribut (= `wcf`), Einbindung im `individualScss` per
`url(getFont("lootandorder/<datei>.woff2", ""))`. Die Paketform A1 (File-PIP + Style-PIP) ist damit lokal
installier- und deinstallierbar. Offen: Test mit der echten Cinzel-Datei und auf nginx (Content-Type der
Zielumgebung) – erst mit Freigabe einer Paketinstallation dort.

### 3b. A5 – Verhalten bei `hasDarkMode = 0` (geprüft 2026-12-07, lokale Instanz)

Wichtiger Befund aus dem Quellcode (`lib/data/style/StyleEditor.class.php`):
- `readStyleData()` Z. 336–338: `case 'hasDarkMode': $data[$element->tagName] = true;` – **allein das Vorhandensein
  des Elements** setzt den Dunkelmodus, der Inhalt wird nicht ausgewertet. `<hasDarkMode>0</hasDarkMode>` ergibt
  also `hasDarkMode = 1`. Am Testpaket bestätigt: erste Installation mit `<hasDarkMode>0</hasDarkMode>` →
  `wcf1_style.hasDarkMode = 1`.
- `export()` Z. 1010–1012 schreibt das Element nur, wenn der Dunkelmodus aktiv ist; `create()` Z. 1352–1354 setzt
  `hasDarkMode = 1`, sobald Dunkelmodus-Variablen vorhanden sind.
- **Konsequenz für den Build:** Für `hasDarkMode = 0` muss `style.xml` das Element **weglassen** und es darf keine
  `variables_dark.xml`/`variablesDarkMode` geben. Nach Neuinstallation ohne Element: `hasDarkMode = 0`.

Verhalten im Frontend (Teststil als Standardstil per Style-PIP-Attribut `default="true"`):

| Prüfung | `hasDarkMode = 0` (lokal, Stil 3) | Vergleich `hasDarkMode = 1` (extern, Stil 1) |
|---|---|---|
| `html[data-color-scheme]`, Gast, System hell | `light` | `light` |
| `html[data-color-scheme]`, Gast, System dunkel (Playwright `colorScheme: 'dark'`) | `light`, Hintergrund `rgb(250, 250, 250)` | `dark`, Hintergrund `rgb(26, 29, 33)` |
| angemeldeter Benutzer, System dunkel | `light` | – |
| Dark-Variablenblock im CSS (`html[data-color-scheme=dark]{--wcf…}`) | fehlt | vorhanden (284 Deklarationen) |
| statische Core-Regeln `html[data-color-scheme=dark]` | 105 (wirkungslos, da Attribut immer `light`) | 110 |
| Auswahl „Farbschema“ in Einstellungen (`index.php?settings/`, `select#colorScheme`) | **weiterhin angezeigt** | – |

Ursache der letzten Zeile: `templates/settings.tpl` Z. 83–93 zeigt die Auswahl ohne Bedingung an;
`StyleHandler::getColorScheme()` (Z. 324–328) liefert bei `!hasDarkMode` im Frontend aber immer `light`.

**Ergebnis A5:** `hasDarkMode = 0` funktioniert wie geplant (immer helles Farbschema-Attribut, kein
Dark-Variablensatz); unser dunkles Design kommt dann vollständig aus den hellen Variablen + SCSS. Einschränkung:
Die Farbschema-Auswahl in den Benutzereinstellungen bleibt sichtbar, hat aber keine Wirkung. Ausblenden wäre nur per
CSS möglich (Selektor `#colorScheme` bzw. dessen `dl`) – Entscheidung in Phase 3/6.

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

## 5. Forum (WoltLab Suite Forum 6.2.9) – gelöst über bereitgestellte Instanz (§5b–§5e)

Weg 1 (freigegeben, **erledigt/aufgegeben**: der Paketserver wird nicht mehr angesprochen): Paketserver mit der Lizenz des Projektverantwortlichen.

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

### 5b. Stand der bereitgestellten Instanz (erste Prüfung 2026-12-07, nur lesend, ohne Login)

- URL: `https://woltlab.pf90.de/` (Repository ist privat; die URL ist kein Geheimnis, Zugangsdaten stehen nicht hier)
- erreichbar per HTTPS, HTTP 200; Server nginx (Plesk), **PHP 8.4.28** (vom Setup akzeptiert: 8.1.2–8.4.x)
- Footer: „WoltLab Suite™ 6.2.9“ (Core-Version); Forum vorhanden (`/forum/`, `data-application="wbb"`,
  Template `boardList`). Forum-Version: siehe §5c (6.2.9).
- Testdaten vor dem 2026-12-07: nur die Standardforen „Main Category“ und „Default Forum“, 0 Themen (seitdem §5d).
- Standardstil `style-1`, Farbschema `system` (Hell/Dunkel nach Systemeinstellung).
- Forenübersicht nutzt in 6.2.9 BEM-Klassen, z. B. `wbbBoardNodeContainerList`, `wbbBoardNodeContainer__header`,
  `wbbBoardNodeList`, `wbbBoardNode__title`, `wbbBoardNode__stats`, `wbbBoardNode__lastPosts`,
  `wbbBoardNode__unreadIcon` (aus dem ausgelieferten HTML, vollständiges Inventar folgt mit Testdaten).
- Ein leeres Forum (`board/2-default-forum/`) lieferte HTTP 404 mit der normalen Seite „Es ist kein Thema in diesem
  Forum vorhanden.“ – nicht weiter bewertet (Forum 2 wurde nicht verändert). Die neuen Testforen mit Themen liefern 200.

### 5c. ACP-Befund (2026-12-07, Login als `claude_test`, nur lesend)

ACP-Login per Playwright erfolgreich (Variable `WSC_TEST_ADMIN_PASSWORD` gesetzt, Länge geprüft, Wert nie ausgegeben).

Installierte Pakete (ACP → Pakete, Paketdetailseiten):

| ID | Paket | Bezeichner | Version |
|---:|---|---|---|
| 1 | WoltLab Suite Core | `com.woltlab.wcf` | **6.2.9** |
| 2 | WoltLab Suite Core: Konversationen | `com.woltlab.wcf.conversation` | 6.2.7 |
| 3 | WoltLab Suite Core: Verwarnungen | `com.woltlab.wcf.infraction` | 6.2.9 |
| 4 | WoltLab Suite Forum | `com.woltlab.wbb` | **6.2.9** |
| 5 | WoltLab Suite Core: Importer | `com.woltlab.wcf.exporter` | 6.2.9 |
| 6 | WoltLab Suite Core: Impressum | `com.woltlab.wcf.legalNotice` | 6.2.0 |
| 7 | WoltLab Suite Core: Moderierte Benutzergruppen | `com.woltlab.wcf.moderatedUserGroup` | 6.2.8 |

Core und Forum sind 6.2.9 (Anforderung erfüllt). **Abweichung zu V3:** Neben Core und Forum sind fünf weitere
WoltLab-Pakete installiert (mit dem Forum ausgelieferte Zusatzpakete). Laut V3 laufen auf der Zielseite nur Core
und Forum – Rückmeldung erforderlich, ob die Zielseite diese Pakete ebenfalls hat (Konversationen, Verwarnungen und
Impressum erzeugen eigene Seiten/Elemente).
**Entschieden 2026-12-07 (Projektverantwortlicher):** Die Zielseite hat zum Start dieselben fünf Zusatzpakete;
weitere Pakete folgen erst nach dem Go-live in späteren Sessions. Konversationen, Verwarnungen, Impressum und
Moderierte Benutzergruppen sind damit Teil des Testumfangs (Phase 6); der Importer hat keine Frontend-Seiten.

Testkonto `claude_test`: Benutzer-ID 2, Gruppen **Administratoren** und **Moderatoren** (zusätzlich implizit
„Jeder“, „Registrierte Benutzer“); das ACP-Menü bietet u. a. Pakete installieren, Stile importieren/bearbeiten,
Optionen, Benutzer- und Forenverwaltung – also volle Administratorrechte. Die hinterlegte E-Mail-Adresse des
Testkontos ist eine echte Adresse und wird hier nicht dokumentiert.

Weitere Befunde: ein Stil (ID 1 „WoltLab Suite Core 6.0“, Version 6.0.0, Standard); Seitentitel
„Loot & Order (Test)“; `ENABLE_DEBUG_MODE = false` (laut JS-Konstante im ACP), das ausgelieferte CSS ist minimiert
(`style-1.css`, 401 609 Byte, 8 Zeilen) – die Anforderung „Debug-Modus aktiv“ aus §5a ist **nicht** erfüllt
(Änderung von Systemoptionen war zu diesem Zeitpunkt nicht freigegeben, daher nicht geändert).
**Debug-Modus aktiviert 2026-12-07** nach Freigabe des Projektverantwortlichen: ACP → Optionen → Allgemein → Modul
(`option/1/`), nur `enable_debug_mode` gesetzt. Kontrolle nach dem Speichern („Die Änderungen wurden gespeichert.“):
`enable_debug_mode = 1`, `enable_production_debug_mode = 1` (unverändert), `enable_developer_tools = 0`; Frontend-JS
meldet `ENABLE_DEBUG_MODE = true`, `ENABLE_DEVELOPER_TOOLS = false`. Unkomprimiertes CSS erfordert zusätzlich
`ENABLE_DEVELOPER_TOOLS` (`StyleCompiler.class.php` Z. 77–78) – **nicht** freigegeben, daher nicht gesetzt; das CSS
bleibt minimiert. Rückgängig: dieselbe Option wieder abwählen.

Stilexport (ACP-Formular, ohne Templates, ohne Paket; `export-style.cjs` mit `WSC_ADMIN_*`): siehe
`technical-analysis.md` §7 – inhaltlich identisch mit dem Core-Export, daher nicht als eigene Referenz abgelegt.

Netzwerkverhalten: Bei Schreibzugriffen antwortete der Server sporadisch mit einem **serverseitigen** `403 Forbidden`
(Apache-Fehlerseite „You don't have permission to access this resource“, keine WoltLab-Antwort), zuerst bei
Schnellantworten im Abstand von ca. 8–10 s; Anfrageinhalt und Token waren bei abgelehnten und angenommenen
Anfragen bis auf den Nachrichtentext identisch, Ablehnung und Annahme wechselten sich ab. Wiederholung nach 20 s
war jeweils erfolgreich. Vermutlich Ratenbegrenzung/WAF (ModSecurity o. Ä.) vor WoltLab – **nicht verifiziert**,
Auskunft des Projektverantwortlichen nötig, bevor Lasttests oder Stilimporte mit vielen Anfragen laufen.
**Auskunft 2026-12-07:** Die WAF läuft mit den Plesk-Standardeinstellungen und wird nicht geändert. Konsequenz für
alle Skripte: Schreibzugriffe auf die Testinstanz mit ≥ 20 s Abstand, bei `403` einmalig nach 20 s wiederholen,
keine parallelen Schreibzugriffe.

### 5c-2. Installation des Stilpakets v0.1.0 (freigegeben 2026-12-07)

Ablauf (Konto `claude_test`, `LO_POST_GAP_MS=20000`, d. h. ≥ 20 s zwischen POST-Anfragen):

1. **Erster Versuch, abgebrochen durch einen Fehler meines Skripts:** `install-package.cjs` wertete „Paket steht in
   der Paketliste“ als Abschluss. Der Paketeintrag entsteht aber schon beim Knoten `package`, vor den PIPs. Das Skript
   schloss den Browser nach dem 3. von 5 `install-package`-Schritten. Zustand danach (lesend geprüft): Paket 8
   registriert, **kein** Stil angelegt, `font/lootandorder/` nicht vorhanden (HTTP 404), Frontend unverändert auf
   `style-1.css`. Lokal exakt nachgestellt (Queue-Eintrag `done = 0`, Knoten `start`/`package` erledigt,
   `pip file`/`pip style`/`end` offen).
2. **Rückweg, zuerst lokal getestet:** Deinstallation des unvollständigen Pakets über das ACP (`uninstall-package`
   bis `step=success`) entfernt Paket und Einträge; eine anschließende Neuinstallation läuft vollständig. Auf der
   Testinstanz ausgeführt: Paket 8 deinstalliert (4 Schritte, alle HTTP 200).
3. **Neuinstallation:** 5 `install-package`-Schritte bis `step=success`, keine WAF-403. Ergebnis: Paket 9
   `com.example.lootandorder.style` 0.1.0, Stil 2 „Loot & Order – Horde Edition“ ist Standardstil, Frontend lädt
   `style-2.css`.

Rest des Zwischenfalls: Ein verwaister Eintrag in `wcf1_package_installation_queue` (lokal nachgewiesen:
`packageID` NULL, `done = 0`, 5 Knotenzeilen) bleibt nach der Deinstallation stehen; über das ACP nicht entfernbar,
ohne erkennbare Wirkung (lokale Neuinstallation danach fehlerfrei). Auf der Testinstanz vermutlich gleich, nicht
prüfbar ohne Datenbankzugriff.

Korrektur der Skripte: Abschluss jetzt nur bei `"step":"success"` der JSON-Antwort (`acp-helpers.cjs`,
`watchSteps()`); Drosselung und WAF-Wiederholung auch für die Deinstallation; Multipart-Uploads werden nur verzögert
und unverändert durchgereicht (`route.fetch()` beschädigte den Upload, lokal festgestellt).

Prüfung nach der Installation (Gast, nur GET): Cinzel unter nginx mit `content-type: font/woff2`, 47 888 Byte;
Lizenzdatei `text/plain`; Preload für Inter und Cinzel im HTML; `check-frontend.cjs` mit 6 Seiten (Dashboard,
Forenübersicht, Forum, Thema mit BBCodes, Mitgliederliste, Anmeldung) × 3 Viewports (1440/1024/390): 0 Konsolenfehler,
0 HTTP-Fehler, keine externen Requests, kein horizontales Scrollen. Screenshots nur im Arbeitsverzeichnis (die Box
„Benutzer online“ kann echte Benutzernamen zeigen). Sichtbefund: Bei 1440 px stehen Kategorietitel direkt auf hellen
Bildbereichen des Seitenhintergrunds (schlecht lesbar) → Phase 4 (dunkle Inhaltsfläche/Rahmen).

Entfernen: ACP → Pakete → „Loot & Order – Horde Edition“ deinstallieren (stellt Stil 1 als Standard wieder her) oder
`LO_POST_GAP_MS=20000 node scripts/testenv/uninstall-package.cjs "Loot & Order – Horde Edition" https://woltlab.pf90.de`.

### 5c-3. Neuinstallation v0.2.0 und Willkommensbanner (Phase 4, freigegeben 2026-12-07)

Weg: Deinstallation + Neuinstallation statt Update, weil ein Update keine nativen Variablen übernimmt (§6 Punkt 4)
und 0.2.0 die Logo-Variablen einführt. Konto `claude_test`, `LO_POST_GAP_MS=20000`; alle POST-Antworten HTTP 200,
keine WAF-403. Protokoll (Uhrzeiten 2026-12-07):

1. 12:54–12:55 `uninstall-package.cjs`: Paket 9 (0.1.0) deinstalliert, `step=success`, Paket nicht mehr gelistet.
2. 12:55–12:57 `install-package.cjs dist/com.example.lootandorder.style_v0.2.0.tar.gz` (SHA-256
   `030905a2afdda502450aa570269dec75437374b399ea45b0bec8412dd2322298`): 5 Schritte bis `step=success`; Paketliste
   zeigt ID 10, Version 0.2.0; Frontend lädt den neuen Stil aus `images/style-3/`.
3. 12:58 `create-hero-box.cjs https://woltlab.pf90.de com.woltlab.wcf.Dashboard`: Box „Loot & Order –
   Willkommensbanner (Testinhalt)“ angelegt (HTML-Box, `contentTop`, Klasse `loHero`, nur Dashboard = Startseite).

Prüfung danach (Gast, nur GET): `check-frontend.cjs` 6 Seiten (Dashboard, Forenübersicht, Forum 5, Thema 7,
Mitgliederliste, Anmeldung) × 4 Viewports (1920/1440/1024/390): 0 Konsolen-/HTTP-Fehler, keine externen Requests,
kein horizontales Scrollen, Cinzel geladen. `check-components.cjs`: Header 260 px, Navigation 53 px, Logo 220 px,
Seitenleiste 310 px, Abstand 16 px (1100–1920 px), Dropdown über der Inhaltsfläche, Such-Overlay an 1440/1024/390 px
bedienbar, 10 Tab-Stopps mit Fokusring – 0 Verstöße. Favicon, `browserconfig.xml`, Logo und Rahmen-PNG HTTP 200 mit
passendem Content-Type. Sichtbefund: Kategorietitel stehen jetzt auf der dunklen Inhaltsfläche (Befund aus §5c-2
behoben). Screenshots nur im Arbeitsverzeichnis (Box „Team-Mitglieder online“ zeigt echte Benutzernamen).

Entfernen: ACP → Boxen → Banner-Box löschen; Paket wie in §5c-2 deinstallieren.

### 5c-4. Update auf v0.3.0 (Phase 5, freigegeben 2026-12-07)

Vorab, ohne Installation (nur GET): Das neu gebaute `individualScss` wurde mit `preview-css.cjs` in die
ausgelieferten Seiten der Testinstanz injiziert und an 1440/768/390 px geprüft (Forenübersicht, Forum 4/5,
Themen 3/6/7: 0 Fehler, kein Overflow); Kontraste mit `measure-contrast.cjs` gemessen (§6 Punkt 7). Für die
Ansicht „ungelesen“ lief die Vorschau einmal mit Anmeldung als `claude_test`. Ein zweiter Anmeldeversuch für eine
weitere Messung schlug fehl; er wurde nicht wiederholt, die Messung lief stattdessen als Gast.

Weg: Paket-Update statt Neuinstallation, weil 0.3.0 keine nativen Variablen ändert (nur `individualScss` und ein
neues Bild, §6 Punkt 4) und so der Update-Pfad auf der Forum-Instanz mitgeprüft wird. Konto `claude_test`,
`LO_POST_GAP_MS=20000`, eine Anmeldung. Protokoll 2026-12-07: 13:28–13:30 `install-package.cjs
dist/com.example.lootandorder.style_v0.3.0.tar.gz` (SHA-256
`bd5ba1eca28cc7267a248d291d676e01cd482feb0018b4e8999388956f41f016`): Anmeldung, Upload, 5 Schritte bis
`step=success`, alle POST-Antworten HTTP 200, keine WAF-403; Paketliste zeigt ID 10, Version 0.3.0.

Prüfung danach (Gast, nur GET): Stil-ID 3 unverändert (`style/style-3.css`), `images/style-3/textures/
parchment-light.webp` HTTP 200, 5048 B, SHA-256 identisch mit `assets/`; neue Regeln im ausgelieferten CSS.
`check-frontend.cjs` 6 Seiten (Dashboard, Forenübersicht, Forum 4, Thema 7, Mitgliederliste, Anmeldung) ×
4 Viewports (1920/1440/1024/390): 24/24 ohne Befund, Exit 0. `check-components.cjs`: 0 Verstöße; Such-Overlay
beginnt jetzt bündig an der Navigationsunterkante (1440 px: `top` 313 = `navBottom` 313; in 0.2.0 3 px Überdeckung).
`measure-contrast.cjs` auf Forenübersicht, Forum 4/5, Themen 3/4/6/7 an 1440/390 px (4 Läufe): 41 Selektoren mit
Treffer (31 weitere ohne Treffer: ohne eigenen Textknoten oder nicht in den Testdaten), kleinster Wert 5,36 : 1 (Autor letzter Beitrag auf Pergament), 0 unter 4,5. Screenshots nur im
Arbeitsverzeichnis (Box „Team-Mitglieder online“ kann echte Benutzernamen zeigen).

Lokal vorher: Update 0.2.0 → 0.3.0 (Paket 11, Stil 10 bleibt Standard), Textur in `images/style-10/textures/`
(SHA-256 identisch), `check-frontend.cjs` 20/20 ohne Befund, `check-components.cjs` 0 Verstöße. Forenansichten
sind lokal nicht prüfbar (kein Forum-Paket, lizenzpflichtig).

### 5c-5. Update auf v0.4.0 und v0.4.1 (Phase 6, freigegeben 2026-12-07)

Weg: Paket-Update (keine Änderung nativer Variablen; neu sind SCSS, `<coverPhoto>` – das `StyleEditor::import()`
auch beim Update übernimmt, Z. 808–836 – und `cover-photo.jpg`). Konto `claude_test`, `LO_POST_GAP_MS=20000`, je
Lauf eine Anmeldung. Protokoll 2026-12-07:
- 14:39–14:41 `install-package.cjs dist/com.example.lootandorder.style_v0.4.0.tar.gz` (SHA-256
  `4fa8cff03c818b9fd34bfec0908ebb0ba5fab7bf38f7f0f43b49b86d78938731`): Anmeldung, Upload, 5 Schritte bis
  `step=success`, alle POST-Antworten HTTP 200, keine WAF-403; Paketliste: ID 10, Version 0.4.0.
- Befund danach (gerenderte Kontrastmessung, siehe unten): Signaturlink 3,80 : 1 → Korrektur
  `$lo-signature-opacity`, Version 0.4.1 (gleiche Version lässt sich nicht erneut installieren).
- 14:50–14:52 `install-package.cjs dist/com.example.lootandorder.style_v0.4.1.tar.gz` (SHA-256
  `e33eebb256a119258a41508d9dc873d19c7aaf5c1e3672192e8be9142f423c2a`): wie oben, alle POST HTTP 200; Paketliste:
  ID 10, Version 0.4.1.

Prüfung (Gast, nur GET, Stand 0.4.1 sofern nicht anders angegeben): Stil-ID 3 unverändert;
`images/style-3/coverPhoto.jpg` HTTP 200, 82 710 B, `image/jpeg`; Profil `user/5` zeigt das Titelbild (Sichtprüfung
0.4.0); neue Regeln im ausgelieferten CSS (`style/style-3.css?m=…`). `check-frontend.cjs` 6 Seiten (Dashboard,
Forenübersicht, Forum 4, Thema 4, Mitgliederliste, Anmeldung) × 4 Viewports (1920/1440/1024/390): 24/24 ohne
Befund (0.4.0 und 0.4.1). Phase-6-Seiten an 1440/390 px (0.4.0): Registrierung, Passwort vergessen, Suche,
Profil 5, Impressum, Thema 4 Seite 2 ohne Befund; `user/99999` liefert erwartungsgemäß HTTP 404 (Fehlerseite
sichtgeprüft). `check-components.cjs`: 0 Verstöße. `measure-contrast.cjs`:
- Signatur (Themen 4/7, 1440/1024 px): Text 8,89 : 1, Link 5,79 : 1 bei Deckkraft 0,8 (0.4.0 mit Core-Deckkraft
  0,6: 5,52 bzw. **3,80 : 1**); Reaktionszähler 6,49 : 1; Seitennavigation 5,93 : 1.
- Nachmessung Phase 5 mit dem korrigierten Werkzeug (Deckkraft, §6 Punkt 7): Forenübersicht, Foren 4/5,
  Themen 3/4/6/7 an 1440/390 px, 60 Selektoren, kleinster Wert weiterhin 5,36 : 1. Einziger Treffer unter 4,5:
  `.messageFooter *` mit 2,25 : 1 = Messartefakt: `woltlab-core-reaction-summary` ist ein Custom Element, das
  Skript misst dessen ganze Box einschließlich des Reaktions-Emojis (Bild); der Text darin (`.reactionCount`)
  hat 6,49 : 1.

Angemeldeter Lesedurchlauf (eine Anmeldung, danach nur GET, 1440/390 px, 0.4.1): Konversationsliste,
Benachrichtigungen, Suchergebnisse „Test“ HTTP 200, ohne horizontales Scrollen und Seitenfehler; Treffermarkierung
ist Core `.highlight` (`#000` auf `#FFD61E`). Das Benutzermenü von `claude_test` enthält keinen Eintrag für
moderierte Benutzergruppen (Links: ACP, Benutzerkonto verwalten, Einstellungen, Community); die Seite wurde daher
nicht geprüft und keine URL geraten. Konversationsdetail und Verwarnungen: keine Daten vorhanden (Anlage bräuchte
Freigabe). Screenshots nur im Arbeitsverzeichnis (können echte Benutzernamen zeigen).

### 5c-6. Update auf v0.5.0 (Phase 7, freigegeben 2026-12-07)

Weg: Paket-Update (nur SCSS und neue Bilder, keine nativen Variablen). Konto `claude_test`, `LO_POST_GAP_MS=20000`,
eine Anmeldung. Protokoll 2026-12-07: 15:38–15:40 `install-package.cjs
dist/com.example.lootandorder.style_v0.5.0.tar.gz` (SHA-256
`ce91221e5491950bb12a7c2dde85c034305bd58c7103ee0b2e9cb3b82c8d1168`): Anmeldung, Upload, Schritte bis
`step=success`, alle POST-Antworten HTTP 200, keine WAF-403; Paketliste: ID 10, Version 0.5.0.

Prüfung (Gast, nur GET): `check-responsive.cjs` 6 Seiten (Dashboard, Forenübersicht, Forum 4, Thema 7,
Mitgliederliste, Anmeldung) × 8 Viewports (2560/1920/1440/1280/1024/768/390/360): 48/48 ohne Befund, kein
horizontales Scrollen; Eckornamente nur bei 2560/1920 (je 2 Pseudo-Elemente, 10 px Überstand, Motivtiefe 14 px <
36 px Rahmen + Innenabstand); abgeschnittene Texte nur `.wbbBoardNode__lastPostLink` (Core-Ellipsis, Anzahl wie in
der Bestandsaufnahme 0.4.1, 24 vergleichbare Fälle). `check-frontend.cjs` und `check-components.cjs` (gleiche 6 Seiten):
je 0 Befunde. `position: relative` der Inhaltsfläche ab 1600 px: Auf 11 Seiten (Dashboard, Forenübersicht, Foren 4/5,
Themen 3/4/6/7, Mitglieder, Anmeldung, Registrierung) beziehen sich nur `dt.visuallyHidden` (Core: `clip`, ohne
`top`/`left`, Lage = statische Position) neu auf die Fläche – keine sichtbare Änderung. Geladene Stilbilder
(Startseite, `images/style-3/`): 390/1024 px 260 371 B (0.4.1: 519 593 B), 1440 px 519 593 B, 1920 px 532 367 B
(+ 12 774 B Ornamente). `measure-contrast.cjs` (Forenübersicht, Forum 4, Thema 7 an 1920/390 px): 7 Selektoren,
kleinster Wert 5,59 : 1 (`.wbbBoardNode__lastPostLink`), Forentitel 9,44, Beschreibung 5,70, Boxtitel 7,45 : 1.

### 5c-7. Update auf v0.5.1 (Boxen auf Pergament, 2026-12-07)

Vorab Vorschau ohne Installation (`preview-css.cjs` mit `LO_STORAGE_STATE`, nur GET): Gast und `lo_test_veteran`,
Dashboard, Forenübersicht, Thema 7, Mitglieder, Artikel, Konversationen, Einstellungen an 1440/390 px, 0 Fehler.
Update: Konto `claude_test`, `LO_POST_GAP_MS=20000`, eine Anmeldung; 16:46–16:49 `install-package.cjs
dist/com.example.lootandorder.style_v0.5.1.tar.gz` (SHA-256
`70dbf0533e6d971fbf2097d7575248efe6e09d4977857d4cfddf954b6376169a`): 5 POST-Antworten HTTP 200, `step=success`,
keine WAF-403; Paketliste ID 10, Version 0.5.1.

Prüfung danach (nur GET): `check-responsive.cjs` als Gast (Dashboard, Forenübersicht, Forum 4, Thema 7, Mitglieder,
Anmeldung) × 8 Viewports 48/48 ohne Befund; angemeldet (vorhandene Sitzung `lo_test_veteran`: Dashboard, Artikel,
Konversationen, Einstellungen, Mitglieder) × 8 Viewports 40/40 ohne Befund, nachdem ein Fehlalarm des Werkzeugs
behoben war (unsichtbares Core-Optionsmenü der Konversationsliste, §6 Punkt 8). `check-frontend.cjs`,
`check-components.cjs`: je 0 Befunde. `measure-contrast.cjs` auf der installierten Fassung (Gast, Dashboard,
Forenübersicht, Thema 7 an 1440/390 px): 12 Selektoren, kleinster Wert 5,15 : 1; mit Vorschau angemeldet zusätzlich
Box-Menüs 5,35, Speicherplatz 5,57, „Angemeldet als“ 5,77, Rang-Plakette 8,70 : 1.

### 5c-8. Updates auf v0.6.0 bis v0.6.3 (Phase 8a Schaltflächen, 2026-12-07)

Vorab Vorschau ohne Installation (nur GET; Inventar-Skript im Arbeitsverzeichnis, injiziert das gebaute CSS wie
`preview-css.cjs`): `lo_test_veteran` auf 10 Seiten (Dashboard, Forenübersicht, Forum 5, Thema 1, Konversation 1,
Einstellungen, Mitglieder, Artikel 1, Benachrichtigungen, Suche), 0 Seitenfehler; lokal Gast und angemeldet. Updates je mit Konto `claude_test`,
`LO_POST_GAP_MS=20000`, eine Anmeldung je Lauf, alle POST-Antworten HTTP 200, `step=success`, keine WAF-403:
- 17:31–17:34 `dist/com.example.lootandorder.style_v0.6.0.tar.gz` (SHA-256
  `23f9bf41ca1b955ab455f224179b76d3e4dedaddaa61181397279eb20df9fcab`), Paketliste ID 10, Version 0.6.0.
- 17:48–17:50 `…_v0.6.1.tar.gz` (`6d8d82806fc3301d063cf24213a17fbcbb23d3b34407e29314e9724b44eeeaae`), Version 0.6.1.
- 17:56–17:58 `…_v0.6.2.tar.gz` (`f357eba6da9b5ebce9d175693a6f92248ea2c55d0285cdb39607ce9d65c5d1cf`), Version 0.6.2.
- 18:19–18:21 `…_v0.6.3.tar.gz` (`8b80d00a3a556e7d3f3ed1b3eb8390e4666b24772a16895c24368b606e5fe599`), Version 0.6.3.

Prüfung (nur GET): auf 0.6.0 `check-responsive.cjs` Gast 6 Seiten × 8 Viewports 48/48, angemeldet (`lo_test_veteran`:
Dashboard, Thema 1, Konversation 1, Einstellungen, Mitglieder) 40/40 ohne Befund; `check-frontend.cjs`,
`check-components.cjs` je 0 (0.6.0 und 0.6.2). `measure-contrast.cjs` (Selektoren `.button`, `.button span`; Gast
Dashboard/Anmeldung/Suche/Mitglieder an 1440/390 px, angemeldet Thema 1/Forum 5 an 1440 px): kleinster Wert 7,16 : 1
(weiß auf Primär), Sekundär 8,18 : 1. `check-focus-clip.cjs` auf 0.6.2 (angemeldet, 10 Seiten, 1440/390 px, Details
aufgeklappt): 106 Schaltflächen, 0 abgeschnitten (0.6.0: 15 abgeschnitten in Interaktionsleisten, dazu die
Datumsauswahl der Suchfilter). Auf 0.6.3 (Abstände, Umbruch der Interaktionsleiste): `check-responsive.cjs` Gast
48/48, Moderator `lo_test_officer` (Forenübersicht, Forum 5, Thema 1, Mitglieder, Artikel, Konversation) 48/48 ohne
Befund, inklusive der neuen Prüfung auf Schaltflächen in Scroll-Containern (Gegenprobe auf 0.6.2: Befund);
`check-focus-clip.cjs` 162 Schaltflächen bei 1440/932/430 px, 0 abgeschnitten; `check-frontend.cjs`/
`check-components.cjs` je 0. Hinweis: Ein Gast-Lauf von `check-responsive.cjs` auf 0.6.0 wurde versehentlich
doppelt gestartet (einmal mit Standardseiten, einmal mit der Seitenliste; beide ohne Befund). Screenshots der
Testinstanz nur im Arbeitsverzeichnis.

### 5c-9. Update auf v0.6.4 (Phase 8c Beiträge auf Pergament, 2026-12-07)

Vorab Vorschau ohne Installation (nur GET; Skripte im Arbeitsverzeichnis injizieren das gebaute CSS wie
`preview-css.cjs`): `lo_test_veteran` bzw. `lo_test_officer` auf Thema 1, 3, 4, 6, 7 und Konversation 1 an 1440/430 px.
Einmalig zur Sichtprüfung des Editors im Beitrag: als `lo_test_veteran` im eigenen Beitrag (Thema 7) „Bearbeiten“ →
„Beitrag bearbeiten“ geöffnet, nicht gespeichert; dabei drei POST-Anfragen des Core (zweimal `ajax-proxy` für Menü und
Editor, einmal `background-queue-perform`), zwei Läufe mit ≥ 20 s Abstand, keine Daten geändert.
Update mit Konto `claude_test`, `LO_POST_GAP_MS=20000`, eine Anmeldung, alle POST-Antworten HTTP 200, `step=success`:
- 19:06–19:08 `dist/com.example.lootandorder.style_v0.6.4.tar.gz` (SHA-256
  `40f0a625305671784c3eb5170c406131946f5dad9a75f6a7a582229ced13f781`), Paketliste ID 10, Version 0.6.4, keine
  Seitenfehler. Die kompilierte Datei `style/style-3.css` lieferte direkt danach per curl HTTP 404 (vom Core nach dem
  Update gelöscht); nach einem Seitenaufruf neu erzeugt (`style-3.css?m=1796670604`, 441 958 B, neue Regeln enthalten).

Prüfung (nur GET): Vorschau `check-focus-clip.cjs` (`lo_test_veteran`, Themen 3/6/7, Konversation 1, 1440/932/430 px,
`LO_OPEN_DETAILS=1`) 125 Schaltflächen, 0 abgeschnitten; `measure-contrast.cjs` 25 Selektoren, min. 4,77 : 1. Auf der
installierten 0.6.4: `check-responsive.cjs` Gast (Dashboard, Forenübersicht, Forum 4, Thema 7, Mitglieder, Anmeldung)
48/48, Moderator `lo_test_officer` (Forenübersicht, Forum 5, Themen 1/3/6/7, Konversation 1) 56/56 ohne Befund;
zusätzlich je ein Lauf mit den Standardseiten (Gast und Moderator) ohne Befund; `check-frontend.cjs`/
`check-components.cjs` je 0. Lokal (Paket 13, Stil 12, 0.5.x-Seitenliste): Responsive 48/48, `check-focus-clip.cjs`
24 Schaltflächen, 0 abgeschnitten, Frontend/Komponenten 0. Screenshots der Testinstanz nur im Arbeitsverzeichnis.

### 5c-10. Update auf v0.6.5 (Korrektur Erwähnung im Beitragsblatt, 2026-12-07)

Anlass: Die in Phase 8c angelegte Erwähnung (Beitrag 27, §5d) war in 0.6.4 kaum lesbar (Core-Erwähnung nutzt die vom
Blatt umgestellten Sidebar-Variablen). Update mit Konto `claude_test`, `LO_POST_GAP_MS=20000`, eine Anmeldung, alle
POST-Antworten HTTP 200, `step=success`:
- 19:37–19:39 `dist/com.example.lootandorder.style_v0.6.5.tar.gz` (SHA-256
  `f7e369aec6a8896a317c48eba3ae8dece404939b7d6f481e4448efa82bc1f7cf`), Paketliste ID 10, Version 0.6.5, keine
  Seitenfehler. Kompilierte Datei nach dem ersten Seitenaufruf neu erzeugt (`style-3.css?m=1796672399`, 442 317 B).

Prüfung (nur GET, installierte 0.6.5): `measure-contrast.cjs` Thema 7 als `lo_test_officer` (1440/430 px), alle Werte
in `docs/implementation-plan.md` 8c (Erwähnung 7,45 : 1; der Wert 1,18 für `.messageText p` ist ein belegtes
Messartefakt des Absatzes mit Erwähnungs-Chip); `check-focus-clip.cjs` Thema 7 (1440/932/430 px, Details offen) 65
Schaltflächen, 0 abgeschnitten; `check-responsive.cjs` Moderator (Forenübersicht, Forum 5, Themen 1/3/6/7,
Konversation 1) 56/56 ohne Befund; `check-frontend.cjs` mit derselben Seitenliste als Moderator 35/35 ohne Befund
(neue Option `LO_STORAGE_STATE`; der erste Lauf ohne sie lief als Gast und meldete für Konversation 1 korrekt HTTP 403,
das Skript wurde danach mit Sitzung zweimal ausgeführt); `check-components.cjs` (Gast) 0. Lokal (Paket 13, Stil 12):
Responsive 48/48, `check-focus-clip.cjs` 24/0, Frontend/Komponenten 0. Screenshots der Beiträge 27–29 nur im
Arbeitsverzeichnis.

### 5c-11. Update auf v0.6.6 (Phase 8a-2 Reiter und Kopfsuche, 2026-12-07)

Vorab Vorschau ohne Installation (nur GET; gebautes CSS injiziert): Testinstanz als `lo_test_officer` Forenübersicht
an 1440/1100 px (Reiter, Hover, Untermenüs, geöffnete Suche, Tastaturfokus; das Öffnen der Suche ist rein clientseitig).
Lokal 20:06 Paket 13 auf 0.6.6 (`step=success`, keine Seitenfehler). Testinstanz mit Konto `claude_test`,
`LO_POST_GAP_MS=20000`, eine Anmeldung, alle POST-Antworten HTTP 200, `step=success`:
- 20:07–20:09 `dist/com.example.lootandorder.style_v0.6.6.tar.gz` (SHA-256
  `252667753f5f5ea6f9e38a6229b28698390012a5ba095216916a173ddde2f011`), Paketliste ID 10, Version 0.6.6, keine
  Seitenfehler. Kompilierte Datei nach dem ersten Seitenaufruf neu erzeugt (`style-3.css?m=1796674178`, 446 667 B).

Prüfung (nur GET, installierte 0.6.6): `check-responsive.cjs` Gast (Dashboard, Forenübersicht, Forum 4, Thema 7,
Mitglieder, Anmeldung) 48/48 und Moderator (Forenübersicht, Forum 5, Themen 1/3/6/7, Konversation 1) 56/56 ohne
Befund; `check-frontend.cjs` Gast (Standardseiten) und Moderator (35 Läufe) je 0; `check-components.cjs` 0;
`check-focus-clip.cjs` mit `LO_FOCUS_SELECTOR` (Menülinks, Benutzerleiste, Schaltflächen; Forenübersicht, Thema 7;
1440/1100/430 px) 110, 0 abgeschnitten; `measure-contrast.cjs` Reiterbeschriftung min. 8,76 : 1, Zähler 19,25 : 1.
Lokal: Responsive 48/48, Frontend/Komponenten 0, `check-focus-clip.cjs` 24/0, Reiterbeschriftung 8,78 : 1.
Screenshots der Testinstanz nur im Arbeitsverzeichnis.

### 5c-12. Update auf v0.6.8 (Phase 8a-3 Metallleiste, Ketten, Banner-Ecken, 2026-12-07)

Lokal: 0.6.7 als Zwischenstand installiert (nicht auf der Testinstanz), danach 20:35 0.6.8 (`step=success`, keine
Seitenfehler); Zwischenschritte als Vorschau mit injiziertem CSS. Testinstanz mit Konto `claude_test`,
`LO_POST_GAP_MS=20000`, eine Anmeldung, alle POST-Antworten HTTP 200, `step=success`:
- 20:35–20:38 `dist/com.example.lootandorder.style_v0.6.8.tar.gz` (SHA-256
  `3c6e3ecf847a7755deff4ee3630bd82fce7675f2d5b5269c80a1ef08d139792b`), Paketliste ID 10, Version 0.6.8, keine
  Seitenfehler. Kompilierte Datei nach dem ersten Seitenaufruf neu erzeugt (`style-3.css?m=1796675904`, 451 444 B).

Prüfung (nur GET, installierte 0.6.8): `check-responsive.cjs` Gast 48/48, Moderator 56/56 ohne Befund (Seitenlisten wie
§5c-11); `check-frontend.cjs` Gast und Moderator je 0; `check-components.cjs` 0; `check-focus-clip.cjs` mit
`LO_FOCUS_SELECTOR` (Dashboard, Forenübersicht, Thema 7; 1920/1440/1100/430 px) 197, 0 abgeschnitten;
`measure-contrast.cjs` Reiter 8,76 : 1, Benutzerleiste 10,94 : 1; Geometrie der Dekorationen (`check-decorations.cjs`; Dashboard Gast,
Forenübersicht Moderator; 390–2560 px) ohne Befund. Lokal: Responsive 48/48, Frontend/Komponenten 0, Fokus 120/0,
Geometrie ohne Befund. Screenshots der Testinstanz nur im Arbeitsverzeichnis.

### 5c-13. Update auf v0.6.11 (Phase 8a-4 Kopf als Einheit, Kappen, lange Ketten, Brotkrumen, Suchfeld, 2026-12-07)

Vorab Vorschau ohne Installation (nur GET; gebautes CSS injiziert, Reste der installierten 0.6.8 per Vorschau-Regel
abgeschaltet): lokal 1100–2560 px, Testinstanz als `lo_test_officer` Forenübersicht 1280/1440/1920 px. Lokal 0.6.9 und
0.6.10 als Zwischenstände (0.6.10: Kette um eine Gliederperiode verlängert, weil ihre Oberkante bei y = 4 sichtbar war;
0.6.11: Fokusring um das Suchfeld, weil die Eingabe ab 1280 px ein Tab-Stopp ist), danach 0.6.11 (`step=success`, keine
Seitenfehler). Testinstanz mit Konto `claude_test`, `LO_POST_GAP_MS=20000`, eine Anmeldung, alle POST-Antworten HTTP 200,
`step=success`:
- 21:20–21:23 `dist/com.example.lootandorder.style_v0.6.11.tar.gz` (SHA-256
  `e22ee3d3f0e71484552c5d2ea56de5442307daec61d3903cdd28268d60a6115a`), Paketliste ID 10, Version 0.6.11, keine
  Seitenfehler. Kompilierte Datei nach dem ersten Seitenaufruf neu erzeugt (`style-3.css?m=1796678596`).

Prüfung (nur GET, installierte 0.6.11): `check-responsive.cjs` Gast (Dashboard, Forenübersicht, Forum 4, Thema 7,
Mitglieder, Anmeldung) 48/48 und Moderator (Forenübersicht, Forum 5, Themen 1/3/6/7, Konversation 1; Anmeldung geprüft)
56/56 ohne Befund; `check-frontend.cjs` Gast 20 und Moderator 35 Läufe je 0; `check-components.cjs` 0 (neu: ab 1280 px
dauerhaftes Feld – klickbar, fokussiert, kein Suchknopf, Bereichsauswahl öffnet über dem Inhalt; 1100 px Overlay;
≤ 1024 px mobiles Overlay; Fokusring der Eingabe am Feld); `check-focus-clip.cjs` mit `LO_FOCUS_SELECTOR` (Menülinks,
Benutzerleiste, Bereichsauswahl, Lupe, Brotkrumen, Schaltflächen; Dashboard, Forenübersicht, Thema 7;
1920/1440/1280/1100/430 px, Moderator) 288, 0 abgeschnitten; `measure-contrast.cjs` (Moderator, 1100/1280/1920 px)
Brotkrumen 8,49 : 1, Reiter 8,78 : 1, Bereichsauswahl 13,41 : 1; `check-decorations.cjs` (Dashboard Gast, Forenübersicht
Moderator 390–2560 px, Thema 7 Moderator 1280 px) ohne Befund: Ketten 15–57 / 1543–1585 px (1600), 155–197 / 1723–1765 px
(1920), Oberkante −23 px, Spitze 290 px unter der Leiste; Suchfeld zwischen den Schienen (y 267–303, Leiste 260–310),
keine Überschneidung mit Menü/Benutzerleiste; kein Menüpunkt unter einer Kappe; kein waagerechtes Scrollen.
Lokal: Responsive 48/48, Frontend 0, Komponenten 0, Fokus 44/0 (Standard) und 49/0 (Kopf-Selektor), Kontrast Brotkrumen
8,49, Reiter 8,78, Benutzerleiste 10,96 : 1, Geometrie ohne Befund; Kontrast-Gate 164 Paare, 0 unter Soll.
Screenshots der lokalen Instanz: `tests/screenshots/phase8a4-v0.6.11/`; die der Testinstanz nur im Arbeitsverzeichnis.

### 5c-14. Update auf v0.6.14 (Phase 8a-5 Seitenleisten-Boxen, Benutzerleiste als Reiter, Footer, 2026-12-08)

Vorab Vorschau ohne Installation (`preview-css.cjs`, nur GET): lokal 390/1100/1920 px, Testinstanz Dashboard und
Forenübersicht 1280/1920 px (Reste der installierten 0.6.11 dort sichtbar). Lokal 0.6.12 (erster Stand) und 0.6.13 als
Zwischenstände. **Befund 0.6.13** (`check-decorations.cjs`, neu: Footer-Links per `elementFromPoint` erreichbar): Der ganze
Footer lag mit `z-index: -1` unter `.pageContainer`, beide Footer-Links waren an allen Desktop-Breiten nicht klickbar
(Treffer `DIV.pageContainer`). Korrektur 0.6.14: Szene und Maske in `.pageFooter::before` (`z-index: -1`,
`pointer-events: none`), Footer ohne `z-index`; danach Treffer auf den Links selbst. 0.6.13 wurde nicht auf der
Testinstanz installiert.
- Lokal: `dist/com.example.lootandorder.style_v0.6.14.tar.gz` (SHA-256
  `9e89db938b7df6a7a8184f20534a27a56176bbee70e18dd076cacf90507bc6c0`), Paketliste ID 13, Version 0.6.14, keine
  Seitenfehler.
- Testinstanz mit Konto `claude_test` (Passwort nur aus der Umgebungsvariable), `LO_POST_GAP_MS=20000`, eine Anmeldung:
  dasselbe Archiv, Abschluss 08:14 (`step=success`), Paketliste ID 10, Version 0.6.14, keine Seitenfehler.

Prüfung (nur GET, installierte 0.6.14):
- `check-decorations.cjs` (390–2560 px) Testinstanz Gast und `lo_test_officer`, je Dashboard und Forenübersicht: 0
  Befunde; Linie der Szene auf der Unterkante des vorangehenden Elements (Dashboard `.main`, Forenübersicht
  `.boxesFooterBoxes`) mit höchstens 0,1 px Abweichung, Zierleiste mittig, kein Text unter der Zierleiste, Footer-Links
  erreichbar, kein Titel der Seitenleiste abgeschnitten (Registrierung, Team-Mitglieder online, Statistiken, Letzte
  Beiträge, Heiße Themen). Lokal ebenso 0.
- `check-frontend.cjs` Gast 20 Läufe 0; als Offizier 15 Läufe 0, 5 Läufe mit HTTP 403 auf `index.php?register/`
  (angemeldete Benutzer dürfen sich nicht registrieren – Verhalten des Core, kein Stilbefund). Lokal 0.
- `check-components.cjs` 0 (Testinstanz und lokal).
- `check-responsive.cjs` Testinstanz Gast (Dashboard, Forenübersicht; 1920/1280/1100/768/390 px) 0 Befunde; lokal
  (Standardseiten, 2560/1920/1440/1280/1100/768/390/360 px) 0 Befunde.
- `check-focus-clip.cjs` Testinstanz Offizier (Dashboard, Forenübersicht; 1440/1100/390 px) 22 Schaltflächen, 0
  abgeschnitten (Benutzerleiste als Reiter mit Avatar, Glocke, Verwarnungen mit Zähler, Konversationen); lokal
  (1440/1100/390 px) 31, 0 abgeschnitten.
- `measure-contrast.cjs` gerendert: Titelschild 8,80 (lokal) / 8,66 : 1 (Testinstanz), Footer-Links 13,23 / 12,94 : 1,
  Copyright-Link 8,14 : 1 (fetter Teil 5,91 : 1), Titel der Footer-Boxen 14,44 : 1, Benutzerleiste (Gast, Text) 12,61 : 1;
  die Benutzerleiste des Offiziers besteht nur aus Symbolen (kein Textknoten, nicht messbar). Kontrast-Gate 169 Paare
  (5 neue für Titelschild und Footer), 0 unter Soll.
- **Schrift im Testcontainer:** Die Core-Datei `font/families/Inter/font.css` nennt zuerst `local('Inter Regular')`. Im
  Container ist Inter statisch installiert (`/usr/share/fonts/opentype/inter`), Chromium nimmt dann die statische
  Regular für den ganzen Bereich 100–900 (`CSS.getPlatformFontsForNode`: `isCustomFont: false`), alle Schriftstärken
  erscheinen normal. Mit ausgeblendeter System-Inter (`FONTCONFIG_FILE` mit `rejectfont`) lädt die variable Webschrift
  (`isCustomFont: true`) und 700/600 erscheinen fett – so sehen es Besucher ohne lokal installierte Inter. Frühere
  Screenshots im Repository zeigen deshalb zu dünne Schrift. Die Screenshots von 0.6.14 sind mit der Webschrift
  aufgenommen; die Titelprüfung (`plates`) lief in beiden Varianten ohne Befund.
Screenshots der lokalen Instanz: `tests/screenshots/phase8a5-v0.6.14/`; die der Testinstanz nur im Arbeitsverzeichnis.

### 5c-15. Update auf v0.6.19 (Phase 8a-6 Kopf-Ecken, Rahmen mit Eckverzierungen, Gildenzeile, 2026-12-08)

Zwischenstände 0.6.15–0.6.17 nur lokal (Geometrie der Kopf-Ecken: 627 px ohne Versatz ließ den Arm den Kopf
beherrschen; 760 px passte bei 1600 px nicht in den Seitenrand – Speerspitze 71 px bei 68 px Platz → Größe
`min(760px, 42.5vw)`). Lokal 0.6.18 vollständig geprüft.
- **0.6.18 auf der Testinstanz abgelehnt:** Upload von `dist/com.example.lootandorder.style_v0.6.18.tar.gz` (2 147 426
  Byte, SHA-256 beginnt mit `bcf8cb8c`) mit der Meldung „größer als das PHP-Limit upload_max_filesize und/oder
  post_max_size“; nichts installiert. Korrektur 0.6.19: Kopf-Ecken als 1064-px-Ableitung, WebP q80.
- Lokal: `dist/com.example.lootandorder.style_v0.6.19.tar.gz` (2 063 422 Byte, SHA-256
  `99b2b0d5541c1b2b59f84e74076e68b00ebc53d989e4204f41c3f01defb750a1`), Paketliste ID 13, Version 0.6.19.
- Testinstanz mit Konto `claude_test` (Passwort nur aus der Umgebungsvariable), `LO_POST_GAP_MS=20000`, eine Anmeldung:
  dasselbe Archiv, Abschluss 08:57 UTC, Paketliste ID 10, Version 0.6.19.

Prüfung (nur GET, installierte 0.6.19, Testinstanz):
- `check-decorations.cjs` (390–2560 px) Gast und `lo_test_officer`, je `/`, `/forum/`, `/forum/index.php?thread/7/`:
  0 Befunde (neu: Kopf-Ecken – Speerspitze im Viewport, nicht über Rahmen + 12 px Überstand, Bild nicht am Logo;
  Bannerrahmen – Quelle `sidebar-frame-9slice`, Rahmen + Überstand im Viewport). Lage der Ecken siehe
  `docs/decoration-integration.md`. Footer-Zeile 1025–1920 px: Spalten ohne Überlappung (Copyright bricht bei 1025 px um).
- `check-frontend.cjs` Gast 0; Offizier 15 Läufe 0 plus 5 Läufe HTTP 403 auf `index.php?register/` (Core-Verhalten).
- `check-components.cjs` 0.
- `check-responsive.cjs` Gast (Dashboard, Forenübersicht, Thema 7, Mitglieder; 8 Viewports) 0; Offizier (Forenübersicht,
  Thema 7, Profil Benutzer 1; 4 Viewports) 0.
- `check-focus-clip.cjs` Offizier 89 Schaltflächen, 0 abgeschnitten.
- `measure-contrast.cjs` gerendert: Gildenzeile 6,76, Footer-Links 12,94, Copyright 8,14, Bannertitel 6,86,
  Bannertext 8,57, Titelschild 8,66 : 1. Kontrast-Gate 169 Paare, 0 unter Soll (keine neuen Farbpaare).

Lokal: 0.6.18 – `check-decorations.cjs` (`/` und Profil) 0, Frontend 0, Komponenten 0, Responsive (9 Viewports) 0,
Fokus 31/0; gerendert Gildenzeile 6,76, Links 13,23, Copyright 8,14, Banner 6,86/8,56, Titelschild 8,80 : 1. 0.6.19
(Unterschied nur die Bilddichte der Kopf-Ecken): `check-decorations.cjs` 0; Profilseite: Rahmen über die Teilflächen
durchgehend (berechnete `border-image-width`/`-outset` der Nahtkanten 0).
Screenshots der lokalen Instanz (mit Webschrift, `FONTCONFIG_FILE` wie §5c-14): `tests/screenshots/phase8a6-v0.6.19/`;
die der Testinstanz nur im Arbeitsverzeichnis.

### 5c-16. Update auf v0.6.20 (Kopf-Ecken in voller Auflösung, Korrektur Footer-Klickfläche, 2026-12-08)

- Lokal: `dist/com.example.lootandorder.style_v0.6.20.tar.gz` (2 147 646 Byte, SHA-256
  `26c45807d58e711c9a047de523a06bd17f277e4b92b8ee86d04efde13a8b7b8e`), Paketliste ID 13, Version 0.6.20.
- Testinstanz (`claude_test`, `LO_POST_GAP_MS=20000`, eine Anmeldung): dasselbe Archiv, Abschluss 09:45 UTC, Paketliste
  ID 10, Version 0.6.20. Das Archiv ist größer als das am Vormittag wegen des Upload-Limits abgelehnte 0.6.18
  (2 147 426 Byte) – das angehobene Limit (16M, Angabe des Projektverantwortlichen) ist damit praktisch bestätigt; der
  Wert selbst wurde nicht ausgelesen.
- **Befund vor der Installation (lokal, 0.6.19):** Beim Avatar-Test fing der Footer den Klick auf „Absenden“ im
  Profileditor ab („footer#pageFooter intercepts pointer events“). Gemessen: Footer überlappt `.main` um 82/105/139 px
  (1100/1440/1920 px); neue Stichprobe in `check-decorations.cjs` an 0.6.19: 30 von 30 Punkten im Überlappungsbereich
  blockiert, an jeder Desktop-Breite (1100–2560 px). Ursache 8a-5 (negativer Außenabstand des Footers), Korrektur
  0.6.20 `pointer-events` (`docs/decoration-integration.md`).

Prüfung (nur GET, installierte 0.6.20):
- `check-decorations.cjs` Testinstanz Gast und `lo_test_officer`, `/`, `/forum/`, `/forum/index.php?thread/7/`,
  390–2560 px: 0 Befunde (inkl. Überlappungsstichprobe, Footer-Links erreichbar). Lokal `/` und Profil: 0.
- `check-frontend.cjs` Testinstanz Gast 0; Offizier 20 Läufe, Befunde nur die 5 erwarteten HTTP 403 auf
  `index.php?register/` (je 2 Meldungen). Lokal 0.
- `check-components.cjs` 0 (Testinstanz, lokal).
- `check-responsive.cjs` Testinstanz Gast (Dashboard, Forenübersicht, Thema 7, Mitglieder) 0; Offizier (Forenübersicht,
  Thema 7, Profil `lo_test_officer`; 1920/1440/1100/390 px) 0. Lokal 0.
- `check-focus-clip.cjs` Testinstanz Offizier 89 Schaltflächen, 0 abgeschnitten; lokal 26/0.
- Kontrast nicht neu gemessen (keine Farbänderung; Kontrast-Gate 169 Paare, 0 unter Soll).

**Avatar-Paket (nur lokal):** Installation, Update, Deinstallation, Neuinstallation und Funktionstests siehe
`docs/avatar-package.md` §Tests. Für das Hochladen eines eigenen Bilds wurde lokal eine selbst erzeugte Testgrafik
(256 × 256 px, einfarbig mit Rahmen) für `TestAdmin` hochgeladen und danach wieder gelöscht.
Screenshots: `tests/screenshots/phase8a6-v0.6.20/`, `tests/screenshots/avatars-v0.1.1/` (lokale Instanz).

### 5c-17. Update auf v0.6.21 und Installation des Avatar-Pakets v0.1.2 (2026-12-08)

Freigabe (Projektverantwortlicher, 2026-12-08): „zu 1: ja“ (Avatar-Paket auf der Testinstanz installieren, Volk/Klasse
für `lo_test_*` setzen), „zu 2: Himmelsgeborenen“, „zu 3: nur Paketbilder eckig“, „zu 4: Pflichtfelder nicht, aber
gerne auch bei der Registrierung als freiwillige Angabe abfragen“.

- Archive: Stil `dist/com.example.lootandorder.style_v0.6.21.tar.gz` (SHA-256
  `976a4a15cdf95918ded12c48a2ee14a85cdbb345737aaa5d36edca35db22b2c1`, 2 148 070 Byte); Avatar-Paket
  `dist/avatars/com.example.lootandorder.avatars_v0.1.2.tar.gz` (4 097 510 Byte, SHA-256
  `2134a0143ad134cbb31b57709309cc894865b023f05017c59a8896f7c8358b3f`, zweiter Build identisch).
- Lokal: Avatar-Paket Update 0.1.1 → 0.1.2 (ID 15), Stil Update auf 0.6.21 (ID 13), jeweils `step=success`, keine
  Seitenfehler. Für die Registrierungsprobe lokal Benutzer `lo_reg_test` (ID 2, nur lokale Instanz, E-Mail
  `@example.invalid`, zufälliges Passwort nicht gespeichert, E-Mail-Aktivierung offen) über das Registrierungsformular
  mit Troll/Priester angelegt.
- Testinstanz (`claude_test`, `LO_POST_GAP_MS=20000`, je Lauf eine Anmeldung): Stil 10:35 UTC Update auf 0.6.21
  (Paketliste ID 10); Avatar-Paket 10:37 UTC Neuinstallation 0.1.2 (Paketliste **ID 11**), jeweils `step=success`,
  keine Seitenfehler.
- Testinstanz, Profilwerte der Testbenutzer: über die eigene Sitzung des jeweiligen Testbenutzers (vorhandene
  Sitzungen, keine Anmeldung) im Profileditor des Core (`scripts/testenv/check-avatars.cjs`, Abstand 20 s), Details
  §5d. Konto 1 nicht verändert.

Prüfung:
- Lokal Datenbank nach dem Update: `lootAndOrderRace`/`lootAndOrderClass` `required` 0, `askDuringRegistration` 1
  (Update übernimmt die Werte, `UserOptionPackageInstallationPlugin` → `UserOptionEditor::update`); Sprachvariable
  `…lootAndOrderRace.skyborne` de „Himmelsgeborenen“, en „Skyborne“.
- Registrierungsformular (Gast; lokal und Testinstanz): beide Auswahlfelder sichtbar, ohne Pflichtkennzeichen
  (`required` false), Vorgabe „Keine Angabe“, Werte wie im Profil. Lokale Probe-Registrierung: Werte troll/priest in
  `wcf1_user_option_value` gespeichert, Profil zeigt `troll-priest.png`.
- `check-avatars.cjs` lokal 4 Fälle (u. a. Himmelsgeborenen/Druide → `skyborne-druid.png`), Seiten Startseite,
  Mitgliederliste, Team, „Benutzer online“: 0 Initialen. Testinstanz: 4 Testbenutzer (§5d) gesetzt und anschließend
  nur lesend erneut geprüft, Seiten Startseite (24 Avatare), Mitgliederliste (18), Team (7), „Benutzer online“ (9, davon
  8 aus dem Paket, 1 Gastbild des Core): 0 Initialen. Korrektur am Skript: Der Reiter „Über mich“ wurde beim ersten Lauf
  für Benutzer 6 nicht gelesen (Hash-Wechsel ohne Neuladen) – Werte waren gespeichert (nachgeprüft), Skript lädt jetzt
  vollständig neu.
- Radius (Messskript im Scratch-Verzeichnis, `getComputedStyle`): jedes Paketbild 0 px – lokal Profil, Mitgliederliste,
  Startseite, „Benutzer online“; Testinstanz Profil `lo_test_officer`, Mitgliederliste, Thema 7 (Autorenspalte,
  Zitat, Kopf). Ringe `.userProfileHeader__avatarBorder` und `.userCard__header__avatar` nicht mehr rund; Gastbilder
  weiter 50 %; Online-Punkt rund.
- Stil-Regression lokal: `check-decorations.cjs`, `check-frontend.cjs`, `check-components.cjs`,
  `check-responsive.cjs` je 0, `check-focus-clip.cjs` 30/0. Testinstanz (Gast): `check-decorations.cjs`,
  `check-frontend.cjs`, `check-components.cjs` je 0. Nicht wiederholt auf der Testinstanz: Responsive und Fokus als
  Offizier (Änderung betrifft nur `border-radius` von Avatar-Bildern und zwei Ringen; keine Maße, keine Farben).
- Nebenwirkung des Pakets (erwartet, nur lesend festgestellt): Konten ohne eigenes Bild und ohne Auswahl zeigen statt
  der Initialen des Core das neutrale `default.png` – auf der Testinstanz auch Konto 1 (Profil öffentlich, Daten des
  Kontos unverändert).

Screenshots: `tests/screenshots/avatars-v0.1.2/` (lokale Instanz).

### 5c-18. Updates auf v0.6.22 bis v0.6.27 (Phase 8b QS-Suite, 2026-12-08)

Freigabe: Phase 8b (Projektverantwortlicher 2026-12-08: „zu 4: ja“); Stil-Updates je Phase auf der Testinstanz sind
freigegeben. Je Update eine Anmeldung `claude_test`, `LO_POST_GAP_MS=20000`, Ergebnis `step=success`, keine
Seitenfehler; das Paket bleibt ID 10 (Testinstanz) bzw. 13 (lokal).

| Version | Inhalt | SHA-256 (Anfang) | Testinstanz |
|---|---|---|---|
| 0.6.22 | Unterstreichung von Links im Fließtext (Teil 1) | nicht festgehalten | nur lokal |
| 0.6.23 | `.boxEditButton` im Fokus sichtbar | `177f7e10…` | 11:32 UTC |
| 0.6.24 | Linkunterstreichung (Teil 2), Editor-Reiter ≤ 768 px mit zugänglichem Namen | `512532cd…` | Uhrzeit nicht festgehalten |
| 0.6.25 | Abstand `dl.dataList` ≥ 24 px | `045c6931…` | Uhrzeit nicht festgehalten |
| 0.6.26 | Pflichtfeld-Sternchen 5,30 : 1 statt 3,03 : 1 | `8e2b2e3000bc7c250b6038889735d3dbbc75c15d1ced89e62cc0541bb149d152` | 12:10–12:12 UTC |
| 0.6.27 | Reaktionszahl in Themenlisten 5,65 : 1 statt 3,45 : 1 | `d5925844eba7069bf3e4e34d650f186552fc4cc33c627a18fb6e2c93e4202e58` | 12:17–12:20 UTC |

Prüfung: `docs/qa-suite.md` (Endlauf 0.6.27, Kontrast-Gegenprüfung, Render-Test der moderierten Gruppe).
Screenshots im Repository: `tests/screenshots/phase8b-v0.6.27/` (lokale Instanz, Mockup-Vergleich); Screenshots der
Testinstanz nur im Arbeitsverzeichnis.

### 5c-19. Update auf v0.6.28, Avatar-Paket 0.1.3 lokal, Box „Dein Charakter“ lokal (2026-12-08)

Rückmeldung (Projektverantwortlicher, 2026-12-08) zu 8b: Avatare in „Letzte Aktivitäten“ nicht einheitlich mittig;
Kappen der Plaketten „gespiegelt und verdreht“; dunkler Grund hinter den Plaketten „sehr abgesetzt“; eigene Benutzerbox
mit Plakette und den Elementen der Benutzerleiste; „zu 2: nein“ (A12 und Ellipsis bleiben), „zu 3: ja“ (A14 im
Forum-ACP lesend prüfen), „zu 4: ja, kann bleiben“ (Gruppe 6).

- Stil 0.6.28 (Freigabe: Stil-Updates je Phase): lokal ID 13 und Testinstanz ID 10 (15:03:51 UTC, `claude_test`,
  `LO_POST_GAP_MS=20000`), `step=success`, keine Seitenfehler. Installiert ist Build `109d4332d08073c19c8cec0cb70009eb
  4040c1e8cc3ea716c9c77a57fac414b2` (2 149 964 Byte). Danach wurde nur ein SCSS-Kommentar in `_sidebar.scss` geändert;
  der Commit-Stand baut `0b8496a3d2bfade4ad48efa2bcfcc765167706048a610544444dc5aa0625b9e9` (zweiter Build identisch).
  Nachweis: Kopie mit dem alten Kommentar ergibt wieder `109d4332…`, kompiliertes CSS beider Stände byte-identisch
  (`cmp`). Eine erneute Installation derselben Versionsnummer lehnt WoltLab ab („bereits in Version 0.6.28 installiert“).
- Avatar-Paket 0.1.3 (`docs/avatar-package.md` §0.1.3): lokal Update 0.1.2 → 0.1.3 (ID 15) `step=success`,
  ausgeliefertes `orc-rogue.png` byte-identisch mit dem Repository. **Testinstanz nicht aktualisiert:** Der Versuch
  wurde vor dem Absenden von der Rechteprüfung der Sitzung abgelehnt (Paketinstallation braucht eine eigene Freigabe);
  dort weiter 0.1.2.
- Box „Dein Charakter“ (`content/README.md`): lokal mit `scripts/testenv/create-character-box.cjs` angelegt (Box 22,
  Typ Template, rechte Seitenleiste, Reihenfolge 2, Seite Dashboard wie „Angemeldet als“, Zugang „Registrierte
  Benutzer“), „Angemeldet als“ (Box 7) deaktiviert. Rückbau `--revert` lokal zweimal ausgeführt (Box gelöscht, Box 7
  wieder aktiv), danach neu angelegt. **Testinstanz: nicht angelegt** (Freigabe offen).
- A14 (Freigabe „zu 3: ja“): Forum-ACP der Testinstanz nur gelesen (eine Anmeldung, keine Formulare abgeschickt):
  `/forum/acp/index.php?board-list/` (12 Bearbeiten-Links), Forum 2 bearbeiten: Abschnitt `#boardIconContainer` mit
  `iconData[default|unread|closed|external][iconName]` (`folder-open;false`, `folder-open;true`, `lock;false`,
  `globe;false`) und Farbe je Zustand → Symbole je Forum sind Inhalt im ACP.

Prüfung: `docs/qa-suite.md` §Endlauf 0.6.28. Sichtprüfung Testinstanz als `lo_test_officer` (1672 × 941): alle drei
Titelplaketten mit `border-image-slice: 0 39 fill`, `border-image-width: 0 19.5px`; Boxen mit Titel haben
`parchment-light.webp` als Hintergrund. Screenshots im Repository: `tests/screenshots/phase8b-v0.6.28/` (lokal),
`tests/screenshots/avatars-v0.1.3/recenter-before-after.webp` (aus den Bilddateien, vorher/nachher); Screenshots der
Testinstanz nur im Arbeitsverzeichnis.

### 5c-20. Avatar-Paket 0.1.3 und Box „Dein Charakter“ auf der Testinstanz, Update auf v0.6.30 (2026-12-08)

Rückmeldung (Projektverantwortlicher, 2026-12-08) zu 0.6.28: „zu 1: ja / zu 2: ja / zu 3: Pergament Hintergrund ja,
Kappen nein. Die Kappen sehen nicht sauber integriert aus“ (mit Screenshot der Box „Team-Mitglieder online“).

- Avatar-Paket 0.1.3 auf der Testinstanz (Freigabe „zu 1: ja“): 15:34–15:36 UTC `install-package.cjs
  dist/avatars/com.example.lootandorder.avatars_v0.1.3.tar.gz` (SHA-256 `23371ee4…`), `claude_test`,
  `LO_POST_GAP_MS=20000`, eine Anmeldung; `step=success`, Paketliste ID 11 Version 0.1.3, keine Seitenfehler.
- Box „Dein Charakter“ auf der Testinstanz (Freigabe „zu 2: ja“, mit Konversationen): 15:37–15:38 UTC
  `LO_WITH_CONVERSATIONS=1 create-character-box.cjs https://woltlab.pf90.de`, eine Anmeldung, drei POST-Anfragen im
  Abstand von ≥ 20 s (Gruppensuche der Zugangsbeschränkung per AJAX, Box anlegen, „Angemeldet als“ deaktivieren).
  „Angemeldet als“: Box 7, rechte Seitenleiste, Reihenfolge 2, nur Seite 49 (Dashboard) – übernommen; Zugang
  „Registrierte Benutzer“; Box 7 deaktiviert. Rückbau: `create-character-box.cjs https://woltlab.pf90.de --revert`.
  Das Paket `com.woltlab.wcf.conversation` ist dort installiert (§2, ID 2).
- Kappen (Punkt 3): Ursache gemessen – das Schild lag 1 px über der Außenkante, seine Spitzen 19 px darunter auf der
  Innenfläche; die 9-px-Rahmenleiste traf das rechte Ende an der oberen Schräge statt an der Spitze, die linke Spitze lag
  auf der Leiste neben der Eckspitze. Im Original (`frames/sidebar-widget-frame.webp`) liegt die Spitze bei 84 % der
  Leistenhöhe (Leiste y 128–166, Spitze y 160), die Leiste läuft in die Spitze. Lokal fünf Lagen (1, 7, 10, 12, 13 px)
  und drei Glühvarianten verglichen (nur lokal, CSS-Zusatz, Bilder im Arbeitsverzeichnis); gewählt 12 px
  (`$lo-box-plate-raise`, Spitze 8 px unter der Außenkante) und rotes Glühen oben (`$lo-box-plate-glow`). Die
  Seitenleiste schneidet ab (Core `aside.sidebar` `overflow: hidden`, `elementFromPoint` lokal: Oberkante des Schilds
  verdeckt), daher `padding-top: 15px` an der Seitenleiste. 0.6.29 wurde nur lokal installiert (ohne die 3 px für das
  Glühen), 0.6.30 ist der Stand.
- Stil 0.6.30 (Freigabe: Stil-Updates je Phase): Archiv `b1334458892760180fa79d8d3b8d26ce3d8edbdb4aa1ca12b204597a83b2aef8`
  (zweiter Build identisch); lokal ID 13 `step=success`; Testinstanz ID 10 15:40–15:42 UTC, `claude_test`,
  `LO_POST_GAP_MS=20000`, `step=success`, keine Seitenfehler.

Prüfung: `docs/qa-suite.md` §Endlauf 0.6.30. Testinstanz als `lo_test_officer` (nur GET, vorhandene Sitzung): Box
„Dein Charakter“ vorhanden mit Kontrollzentrum, Benachrichtigungen, Moderation (Zähler 1), Konversationen; „Angemeldet
als“ nicht mehr im HTML; alle vier Titelschilder 12 px über der Box, Filter mit dem roten Glühen, Seitenleiste
`padding-top: 15px`; vier in „Letzte Aktivitäten“ ausgelieferte Avatare (`troll-shaman`, `skyborne-shaman`,
`orc-warrior`, `undead-paladin`) SHA-256-gleich mit den Dateien im Repository; keine Anfragen an fremde Hosts.
Lokal in 1440, 1024, 768 und 375 px: Oberkante aller Titelschilder sichtbar (`elementFromPoint`). Screenshots im
Repository: `tests/screenshots/phase8b-v0.6.30/` (lokal); Screenshot der Testinstanz nur im Arbeitsverzeichnis.

### 5c-21. Update auf v0.6.31 (Steingrund im rechten Schildende, QS-Einordnung `covered`, 2026-12-08)

Rückmeldung (Projektverantwortlicher, 2026-12-08) zu 0.6.30: „zu 1: nein … Die Kappen sind jetzt synchron und
harmonisch. Aber auf der rechten Seite passt der Hintergrund bei der Kappe nicht zum Rest des Badges. Das trifft auf
alle Karten mit dem Badge und den Kappen zu / zu 2: ja / zu 3: erstelle Vorschläge, wie das Paket am besten heißen
soll und welche Lizenz genutzt werden soll“.

- Ursache (gemessen in der Ableitung, 532 × 102): Das rechte Ende ist das gespiegelte linke Ende und trägt dessen
  dunklen Steingrund (Helligkeit innen x 470–483, y 30–71: 25,1) direkt neben dem helleren Grund am Ende der Mitte
  (x 450–469: 50,6). Korrektur in `scripts/make-derivatives.py` (Grund der Mitte an der Naht gespiegelt fortgesetzt),
  nachher 50,1; im 2x-Bild 50,2 zu 51,0. Nur `sidebar-title-plate.webp` geändert (9010 B, `e7e38d9f…`).
- Stil 0.6.31 (Freigabe: Stil-Updates je Phase): Archiv `e98ec15b2e8b716cf3b380794e8fd7993c0e49536c0a8585ed357025c61fd5f8`
  (zweiter Build identisch); lokal ID 13 `step=success` (MariaDB/Apache waren gestoppt und wurden neu gestartet);
  Testinstanz ID 10 18:32–18:34 UTC, `claude_test`, `LO_POST_GAP_MS=20000`, `step=success`, keine Seitenfehler.
- QS-Suite (Freigabe „zu 2: ja“): Einordnung `covered` für `target-size` hinter dem geöffneten Mobilmenü
  (`docs/qa-suite.md` §Einordnung) mit Gegenprobe.
- Paketkennung und Lizenz: Vorschläge in `docs/license-information.md` (entschieden 2026-12-08, umgesetzt in §5c-22).

Prüfung: `docs/qa-suite.md` §Endlauf 0.6.31; Screenshot `tests/screenshots/phase8b-v0.6.31/` (lokal, vorher/nachher).

### 5c-22. Wechsel der Paketkennung auf `de.pf90.*` und Lizenz (lokal getestet, 2026-12-08)

Entscheidung (Projektverantwortlicher, 2026-12-08): „zu 1: ja, das Titelschild und die Kappen passen jetzt / zu 2: mir
gehört pf90.de. Ich gehe mit der Empfehlung. / zu 3: ich gehe mit deiner Empfehlung“ – 0.6.31 abgenommen, Kennungen
`de.pf90.lootandorder.style` / `de.pf90.lootandorder.avatars`, Lizenz nach Bestandteil (`docs/license-information.md`).

- Pakete: Stil 0.6.32 (`dist/de.pf90.lootandorder.style_v0.6.32.tar.gz`, `3f62d240f2d9c8ef89d3d6f647e233620c17c3d055a63af5093c251ac86ec5bd`,
  zweiter Build identisch, XSD gültig), Avatar-Paket 0.1.4 (`dist/avatars/de.pf90.lootandorder.avatars_v0.1.4.tar.gz`,
  4 119 229 B, `66dbec491656343f93757169dcd093e4a89f6b9cbe60fc1a6544940b74e53f32`, zweiter Build identisch). Inhaltlich
  gegenüber 0.6.31 / 0.1.3 nur Kennung, `<license>`, `<copyright>` und Versionsnummer geändert.
- Warum Deinstallation statt Update (Core 6.2.9): Eine andere Kennung ist ein anderes Paket. Ein Paket darf keine Dateien
  eines anderen Pakets überschreiben (FilePIP) – lokal bestätigt: die Installation des neuen Stils neben dem alten brach mit
  HTTP 500 ab („A package can't overwrite files from other packages … `font/lootandorder/LICENSE-Cinzel-OFL.txt`“, Besitzer
  `com.example.lootandorder.style`). Beim Avatar-Paket gilt dasselbe für `images/lootandorder/avatars/`; zudem trägt
  `wcf1_user_option` einen eindeutigen Schlüssel (optionName, packageID), gleichnamige Optionen zweier Pakete wären mehrdeutig.
- Reihenfolge (lokal ausgeführt, Protokoll im Scratch-Verzeichnis): (1) altes Avatar-Paket deinstallieren, (2) neues
  installieren, (3) alten Stil deinstallieren – `StylePackageInstallationPlugin::uninstall` macht den Stil mit der kleinsten
  ID (Core-Stil 1) zum Standard, (4) neuen Stil installieren (`default="true"` → Standard), (5) Volk/Klasse der Testbenutzer
  neu setzen, (6) prüfen.
- Gemessene Folgen (lokal, `wcf1_*` vorher/nachher):
  - Profilfelder: alte Optionen 25/26 (Paket 15) gelöscht, neue 27/28 (Paket 16). **Werte gehen verloren:** Benutzer 2
    vorher `troll`/`priest`, nach dem Wechsel `0`/`0`; mit `check-avatars.cjs 2:troll:priest:troll-priest.png` neu gesetzt
    (ein POST), danach Avatar `troll-priest.png` HTTP 200 256 × 256, Startseite 5/5 und Mitgliederliste 7/7 Avatare aus dem
    Paket, 0 Fehler. Listener neu (ID 6, Paket 16).
  - Stil: alte Stil-ID 12 und `images/style-12/` entfernt, neuer Stil 13 Standard, `images/style-13/`. Die Variablenwerte
    des alten Stils werden mitgelöscht (Fremdschlüssel `wcf1_style_variable_value.styleID`): **im ACP am alten Stil
    geänderte Variablen gehen verloren.** Benutzer mit fest gewähltem alten Stil fallen auf den Standardstil zurück
    (`StyleHandler::changeStyle`, Rückfall bei unbekannter ID).
  - CMS-Boxen („Dein Charakter“ 22, Willkommensbanner 17, Gildenzeile 18) gehören Paket 1 (Core) und bleiben unverändert.
- Werkzeug: `uninstall-package.cjs` vergleicht den Anzeigenamen jetzt exakt mit der Namensspalte (vorher Teiltreffer, auch
  in der Autorspalte anderer Pakete → „not found or not uninstallable“) und wählt mit `LO_PACKAGE_VERSION` zwischen
  gleichnamigen Paketen.
- Aufgeräumt: Der abgebrochene Installationsversuch hinterließ das teilinstallierte Paket 17 (deinstalliert über das ACP)
  und den offenen Warteschlangeneintrag 72 (`done = 0`, `packageID NULL`, direkt in der lokalen DB gelöscht). Ein älterer
  verwaister Eintrag 14 derselben Art (aus einer früheren lokalen Installation) bleibt unverändert.
- Prüfung nach dem Wechsel (lokal): QS-Suite Gast 40 Läufe / 0 Befunde, Admin 12 Läufe / 0 Befunde; Pixelvergleich
  gegen den 0.6.31-Lauf: 42 von 52 Screenshots identisch (Schwelle 16), die 10 Mitgliederlisten-Bilder weichen nur im Feld
  „Letzte Aktivität“/„Aufenthaltsort“ des Administrators ab (Inhalt, nicht Stil).
- Testinstanz: umgestellt am 2026-12-08 nach Freigabe, siehe §5c-23.

### 5c-23. Kennungswechsel auf der Testinstanz (freigegeben und ausgeführt 2026-12-08)

Freigabe (Projektverantwortlicher, 2026-12-08): „zu 1: ja, Umstellung auf der Testinstanz freigegeben“. Anmeldung
`claude_test`, `LO_POST_GAP_MS=20000`, je Lauf eine Anmeldung; Konto 1 nicht verändert.

- Vorab nur lesend: Profilwerte der Testbenutzer (`check-avatars.cjs` mit `-`, keine Profiländerung) wie in §5d (3 Orc/
  Krieger, 4 Troll/Schamane, 5 Tauren/Magier, 6 Himmelsgeborenen/Schamane). Stil 3 über das ACP-Exportformular exportiert
  (`export-style.cjs`) und gegen einen lokalen Export desselben Pakets verglichen: `individualScss` nur in `$lo-version`
  verschieden; sechs zusätzliche Werte der Testinstanz (`individualScssDarkMode` und `overrideScss` leer,
  `messageSidebarOrientation` `left`, `wcfLayoutFixedWidth` `1200px`, `wcfLayoutMinWidth` `1000px`, `wcfPageThemeColor`
  = `wcfHeaderBackground`) entsprechen den Core-Vorgaben bzw. dem abgeleiteten Wert (`StyleCompiler`, Rückfall auf
  `wcfHeaderBackground`) – es ging keine eigene Anpassung verloren.
- Umstellung (Ablaufskript im Scratch-Verzeichnis, Abbruch beim ersten Fehler), jeweils `step=success`, keine Seitenfehler:

  | Zeit (UTC) | Schritt | Ergebnis |
  |---|---|---|
  | 19:17–19:18 | `com.example.lootandorder.avatars` 0.1.3 (Paket 11) deinstalliert | aus der Paketliste entfernt |
  | 19:18–19:21 | `de.pf90.lootandorder.avatars` 0.1.4 installiert | Paket 13 |
  | 19:21–19:22 | `com.example.lootandorder.style` 0.6.31 (Paket 10) deinstalliert | aus der Paketliste entfernt |
  | 19:22–19:25 | `de.pf90.lootandorder.style` 0.6.32 installiert | Paket 14, Stil-ID 4 Standard (Gast-Startseite lädt `images/style-4/`, `images/style-3/…` HTTP 404) |

- Profilwerte neu gesetzt (19:25–19:32, je Testbenutzer eigene Sitzung, ein Lauf je Benutzer, ≥ 25 s Abstand):
  alle vier wie vorher; Avatare `orc-warrior.png`, `troll-shaman.png`, `mage.png`, `skyborne-shaman.png` HTTP 200
  256 × 256; Startseite 25–31 und Mitgliederliste 18 Avatare, alle aus dem Paket, 0 Initialen.
- QS-Suite: `docs/qa-suite.md` §Endlauf 0.6.32 – je 5 Befunde `color-contrast`, alle am Fremdpaket „Gamification —
  Benutzerlevel und Fortschritt“ (Darkwood.Design 6.2.1, Paketliste ID 12), das zwischen 18:39 und 19:20 UTC auf der
  Testinstanz hinzukam (nicht durch diese Umstellung). Paketliste nur lesend über das ACP ausgelesen.
- CMS-Boxen (Paket 1) unverändert: Startseite als `lo_test_officer` (nur GET, 19:4x UTC) zeigt rechts „Dein Charakter“
  (Avatar, Rang, Beiträge 6, Punkte 40, Links), „Team-Mitglieder online“, „Statistiken“, „Letzte Beiträge“ und neu
  „Benutzer-Fortschritt“ (Box des Fremdpakets; roter Balken im Pergament, Text „40 / 6 Aktivitätspunkte bis Level 2“ vom
  Paket).

### 5c-24. Fremdpaket „Gamification“ in Horde-Palette, Box „Dein Charakter“ mit Fortschritt und ACP-Link (2026-12-08)

Rückmeldung (Projektverantwortlicher, 2026-12-08): „Plugin kommt auf die Zielseite, an Horde-Palette anpassen“;
Fortschritt „direkt in der Box ‚Dein Charakter‘ … zwischen Avatar und Kontrollzentrum … nur wenn das Plugin auch wirklich
installiert und verfügbar ist“; „Unterhalb des Administrator Badges … direkter Link zur Administrationsoberfläche … nur
wenn der User auch ein Admin ist und Zugriff auf das Backend hat“. Nachtrag: „Der Text des Links
Administrationsoberfläche ist abgeschnitten. Es muss ein kürzerer Begriff verwendet werden“.

- Bestandsaufnahme nur lesend (Gast und `lo_test_officer`, GET): Paket „Gamification — Benutzerlevel und Fortschritt“
  (Darkwood.Design 6.2.1, Paketliste ID 12). Ausgabe an zwei Stellen: Box `design.darkwood.userlevel.gamification.box`
  (`.boxContent > .gamificationMeter > .meter > span[style=width] + .progress > p`) und Autorenspalte in Beitrag und
  Konversation (`div.userLevelContainer.level-N > div.userLevel + a.username.userLink > span`; der Core-Name wird mit
  `display: none` ausgeblendet). Profil, Mitgliederliste, Forenübersicht, geöffnetes Benutzermenü: keine Ausgabe.
  Ursache der unlesbaren Namen (1,18 : 1): Paketregel `.userLevelContainer .username { color: var(--wcfSidebarText) }`,
  im Beitragsblatt ist `--wcfSidebarText` Pergament-Tinte (`_messages.scss`).
- Stil 0.6.33/0.6.34: `src/scss/_gamification.scss` (Stufenfarben, Name auf Stahl in Hellgold, Balken in Horde-Rot,
  Selektoren `html .userLevelContainer.level-N` mit Spezifität 0-2-1 über den Paketregeln 0-2-0; Tokens und Messwerte
  `docs/design-tokens.md`). 0.6.34 gegenüber 0.6.33: Ziffer in der Fließtextschrift (die „1“ der Cinzel liest sich wie
  ein römisches „I“) und Umbruchregel für den ACP-Link. Archiv 0.6.34 `70b910cf…` reproduzierbar (zweiter Build
  gleicher SHA-256).
- Box-Vorlage (`content/boxes/character-box.tpl`, `content/README.md`): Fortschritt über
  `WCF::getBoxHandler()->getBoxByIdentifier()` (Core 6.2.9 `BoxHandler.class.php` Z. 113, `null` wenn die Box für die
  Seite nicht geladen ist; `loadBoxes()` schließt `isDisabled = 1` aus) – ohne Paket entfällt der Block ohne Fehler; die
  eigenständige Paketbox blendet der Stil per `:has()` aus. ACP-Link mit `admin.general.canUseAcp` und
  `{link isACP=true}{/link}` wie `pageHeaderUser.tpl` Z. 57–63; Text `wcf.global.acp.short` („Administration“) statt
  `wcf.global.acp` (lokal gemessen 88 px Textbreite statt 188 px bei 151 px Spalte; kein Überlauf bei 1440/1024/390 px).
  `create-character-box.cjs --update` aktualisiert die vorhandene Box (genau ein Treffer, ein POST).
- Lokal (Paket 18, Box 22): 0.6.33 und 0.6.34 installiert, Box aktualisiert; Administrator sieht „Administration“ mit
  Ziel `…/acp/`, ohne Gamification-Paket kein Fortschrittsblock, keine Seitenfehler. Gespeicherte Vorlage = Datei im
  Repository (bis auf den lokal leeren Konversationsblock).
- Testinstanz (Anmeldung `claude_test`, `LO_POST_GAP_MS=20000`, Konto 1 nicht verändert; Uhrzeiten UTC):

  | Zeit | Schritt | Ergebnis |
  |---|---|---|
  | 19:57–19:59 | Stil 0.6.33 (Update Paket 14) | `step=success`, keine Seitenfehler |
  | 20:00 | Box 26 aktualisiert (`--update`, Text noch `wcf.global.acp`) | POST 200 |
  | 20:03–20:04 | Stil 0.6.34 (Update Paket 14) | `step=success`, keine Seitenfehler |
  | 20:12 | Box 26 aktualisiert (Text `wcf.global.acp.short`, nach Ende der QS-Läufe) | POST 200 |

- Prüfung als `lo_test_officer` (Moderator ohne ACP-Zugriff, GET) nach 0.6.33: kein ACP-Link; Reihenfolge Profil →
  Fortschritt → Links; eigenständige Paketbox `display: none`; Text „40 / 6 Aktivitätspunkte bis Level 2“ mit vollem
  Balken (Berechnung des Pakets, nicht des Stils); keine Seitenfehler. Nach dem
  Box-Update 20:12 erneut geprüft: gleiches Ergebnis.
- Prüfung als `claude_test` (eine ACP-Anmeldung 20:13, danach nur GET der Startseite): Link „Administration“ mit Ziel
  `https://woltlab.pf90.de/acp/index.php?index/`, Textbreite 88 px bei Spalte 151/164/219 px (1440/1024/390), kein
  Überlauf; Fortschrittsblock vorhanden; keine Seitenfehler. Die Rückmeldung zeigte „Administrationsober…“ im Konto des
  Projektverantwortlichen; dieses Konto wurde nicht verwendet.
- Stufenvorschau (nur lesend: Beitragsseite 7 als Gast geladen, Leiste clientseitig für Level 1, 10 … 140, 150 kopiert):
  berechnete Hintergründe, Ziffern- und Namensfarben aller 16 Kopien entsprechen den Tokens; Namenspixel `#F5C463`.
- QS-Suite 0.6.34: `docs/qa-suite.md` §Endlauf 0.6.34.
- Abnahme 2026-12-08 (Projektverantwortlicher): „zu 1: ja, zu 2: ja, zu 3: ja“ – Stufenfarben, Box mit Fortschritt und
  „Administration“, Wegfall des Fortschritts bei deaktivierter Paketbox akzeptiert.

### 5c-25. Phase 8: Firefox/WebKit, Level-Ziffer 19 px (0.6.35), Schnelloptionen (0.6.36) (2026-12-08)

Freigabe 2026-12-08: „zu 2: ja, installieren, zu 3: ja“ (Playwright-Firefox/WebKit installieren; Performance-Messung
nur lesend).

- Browser: `playwright install firefox webkit` (Playwright 1.63.0 unter `/opt/node-tools`, Ablage `/opt/pw-browsers`:
  `firefox-1543` = Firefox 155, `webkit-2359` = WebKit 26.6) und `playwright install-deps` (100 Systempakete per apt).
  Chromium 158 war vorinstalliert und blieb unverändert. Einrichtung für vergleichbare Läufe (Sprache, Systemschrift
  Inter, Firefox-Profil mit Proxy-CA, Fokusende, ResizeObserver): `docs/qa-suite.md` §Browser.
- Selbst gefundener Fehler: Die Level-Ziffer des Fremdpakets (18 px, fett) war in 0.6.33/0.6.34 als „große Schrift“
  mit Ziel 3 : 1 eingestuft. Große Schrift beginnt fett erst bei 14 pt = 18,67 px (WCAG 1.4.3); 7 Ziffernpaare lagen
  zwischen 3,36 und 4,45 : 1. axe meldete sie nicht (Verlaufshintergrund → „incomplete“). Behebung 0.6.35:
  `font-size: 19px` (`_gamification.scss`), Testinstanz ausgeliefert `html .userLevelContainer .userLevel
  { color: #f5c463; font-size: 19px }` nach der Paketregel mit 18 px.
- Neuer Befund aus dem WebKit-Lauf: Schnelloptionen im Beitragskopf (Testinstanz, Officer, Thema 7, 1440 und 1024 px)
  `target-size` je 2 Knoten („Teilen“ und Markier-Checkbox), sicherer Klickbereich 23,6 statt 24 px. Ursache gemessen:
  WebKit setzt die native Checkbox 2 px weiter links (x 1336 statt 1338), Core-Abstand 5 px; der Stil setzt dort nichts.
  Vorab clientseitig eingespielt `column-gap: 8px`: WebKit 2 → 0, Chromium 0 → 0 (1440/1024/768/390 px).
  Behebung 0.6.36 (`_buttons.scss`, `$lo-btn-gap`). Gegenprobe mit dem Core-Stil nicht gemacht (die Checkbox gibt es nur
  für Moderatoren in Beiträgen; lokal gibt es kein Forum, auf der Testinstanz hätte das die Stilwahl des Officer-Kontos
  geändert).

  | Zeit (UTC) | Instanz | Schritt | Ergebnis |
  |---|---|---|---|
  | 20:45 | lokal | Stil 0.6.35 (Paket 18) | `step=success`, keine Seitenfehler |
  | 20:46–20:48 | Testinstanz | Stil 0.6.35 (Paket 14) | `step=success`, keine Seitenfehler |
  | 20:50–21:25 | beide | QS 0.6.35, drei Browser (nur GET) | `docs/qa-suite.md` §Endlauf 0.6.35/0.6.36 |
  | 21:27 | lokal | Stil 0.6.36 | `step=success`, keine Seitenfehler |
  | 21:28–21:30 | Testinstanz | Stil 0.6.36 | `step=success`, keine Seitenfehler |

- Builds: 0.6.35 `718cdc98…` (zweimal gebaut, gleich), 0.6.36 `b99fe6b2…`; Quellunterschied 0.6.35 → 0.6.36 nur die
  Regel `.messageQuickOptions` und `LO_VERSION`.

### 5c-26. Phase 9: Strukturvergleich, frische Instanz, Installation/Update/Deinstallation/Import (2026-12-09)

Freigabe 2026-12-09 („Zu 2: ja“). Alles lokal; die Testinstanz wurde nicht verändert.

- **Build:** neuer Schritt 9 in `scripts/build.sh` – eigenständiges Importarchiv `…_v0.6.36_import.tgz` ohne Cinzel
  (genau der `@font-face`- und der Preload-Block werden entfernt, Assertion je ein Treffer; Testkompilat ohne
  Verweis auf `font/lootandorder`). Paket unverändert `b99fe6b2…`, Importarchiv `c201cbde…`, zweimal gebaut gleich.
  Gegenprobe Reproduzierbarkeit über Zeit: 0.6.32 aus Commit `d19b898` neu gebaut = dokumentierte Prüfsumme
  `3f62d240…`.
- **Strukturvergleich mit ACP-Export** (`export-style.cjs 13`, als Stil und als Paket, lokaler Stil 13 = 0.6.36):
  gleiche Archivteile (`style.xml`, `variables.xml`, `images.tar`, `coverPhoto.jpg`); alle 156 eigenen Variablen mit
  gleichem Wert im Export. Nur im Export: `individualScssDarkMode`, `overrideScss` (leer), `messageSidebarOrientation`,
  `wcfLayoutFixedWidth`, `wcfLayoutMinWidth` (Core-Vorgaben) und `wcfPageThemeColor` (vom Core aus
  `wcfHeaderBackground` abgeleitet, `Style.class.php` Z. 231); im Export-`images.tar` zusätzlich vom Core erzeugte
  `coverPhoto.webp`, `manifest-1.json`, `manifest-2.json`; `style.xml` des Exports mit `images path="images/style-13/"`.
  Das exportierte Paket hat weder File-PIP (Cinzel) noch Update-Anweisung – beides ergänzt unser Paket. Der Core-Export
  schreibt tar-Archive mit „lone zero block“ (GNU tar warnt, entpackt vollständig).
- **Frische Instanz:** lokale Instanz gesichert (`mysqldump`, Dokumentverzeichnis, Statusverzeichnis; SHA-256 vor dem
  Zurückspielen geprüft), `reset.sh`, `setup-native.sh` (zwischengespeichertes Core-Archiv, SHA-256 geprüft),
  `install-wsc.cjs`, `first-time-setup.cjs`; danach Sicherung zurückgespielt und verglichen (Dateizahl und Paketliste
  identisch, QS Gast 40 Läufe 0 Befunde, ACP-Anmeldung).

  | Zeit (UTC) | Test | Ergebnis |
  |---|---|---|
  | 06:02 | A: Neuinstallation 0.6.36 | Stil-ID 2, Standard; 156 Variablen + `individualScss` = Paket; 25 Dateien in `images/style-2/`; Cinzel HTTP 200; QS 40 Läufe 0 Befunde |
  | 06:05 | B: Deinstallation | Stil, 0 Variablenwerte, `images/style-2/`, `font/lootandorder/` entfernt; Dateiprotokoll 0; Core-Stil Standard; Cinzel 404; Frontend 200 |
  | 06:05 | C: Installation 0.6.32, Update auf 0.6.36 | Stil-ID 3 und Standard bleiben; `individualScss` = 0.6.36; Bilder byte-gleich; native Variablen 0.6.32 = 0.6.36; QS 40 Läufe 0 Befunde |
  | 06:08 | D0: Deinstallation nach Update | wie B |
  | 06:08 | D: Import `…_import.tgz` (ACP „Stil importieren“) | Stil 4, nicht Standard; als Standard gesetzt: Überschriften `Cinzel, Georgia, …` ohne geladenes Cinzel, 0 Requests auf `font/lootandorder/`; QS 40 Läufe 0 Befunde; Löschen als Standard abgelehnt (`assertion_failed`), nach Umstellung gelöscht (Variablen und Bilder entfernt) |
  | 06:09 | Paketdatei über „Stil importieren“ | Weiterleitung zur Paketinstallation (`package-installation-confirm`, Queue 7), nicht abgeschlossen |

- Neues Werkzeug `scripts/testenv/import-style.cjs` (Import über das ACP-Formular, `--delete`/`--set-default` über
  die RPC-Endpunkte `core/styles/{id}` und `core/styles/{id}/set-as-default` des Core 6.2.9).
- Anleitung: `docs/installation.md`.
- Nebenbefund: Der Container war zwischenzeitlich neu gestartet worden; MariaDB und Apache liefen nicht und wurden mit
  `service mariadb start` / `service apache2 start` gestartet (Daten unverändert vorhanden).

### 5c-27. Phase 10: Release 1.0.0 (2026-12-09)

Freigabe 2026-12-09: „Zu 1: ja / Zu 2: ja / Zu 3: ja“ (Phase 9 abgenommen, Phase 10 freigegeben, 1.0.0 auf der
Testinstanz installieren). Zielseite: nicht berührt.

- **Build:** `src/release.conf` `LO_VERSION=1.0.0`, `LO_DATE=2026-12-09` (Datum auch Zeitstempel der Archiveinträge).
  Paket `76cb1573…` (2 154 225 Byte), Importarchiv `fca230a1…` (2 102 277 Byte); zweimal gebaut, gleich. XSD-Prüfung,
  Kontrastprüfung (205 Paare, 0 Fehler) und Testkompilat (96 407 Byte CSS) im Build bestanden. Entpackt mit 0.6.36
  verglichen: Unterschiede nur `<version>`/`<date>` in `package.xml` und `style.xml` und `$lo-version` in
  `individualScss` (Cache-Parameter der Cinzel-Adresse); `files.tar`- und `images.tar`-Inhalte gleich.
- **Update 0.6.36 → 1.0.0:**

  | Zeit (UTC) | Instanz | Schritt | Ergebnis |
  |---|---|---|---|
  | 07:34 | lokal | `install-package.cjs` (Paket 18) | `step=success`, keine Seitenfehler; Stil 13 Standard, Version 1.0.0; CSS lädt `cinzel-wght.woff2?v=1.0.0` |
  | 07:34–07:35 | lokal | QS Gast, Chromium | 40 Läufe, 0 Befunde; Screenshots `tests/screenshots/release-v1.0.0/` (Auswahl, übrige im Notizbereich) |
  | 07:36–07:38 | Testinstanz | `install-package.cjs` (Paket 14), `LO_POST_GAP_MS=20000`, eine Anmeldung | 5 Schritte bis `step=success`, alle POST HTTP 200, keine WAF-403, keine Seitenfehler; ausgeliefert `style-4.css`, Cinzel `?v=1.0.0` HTTP 200 `font/woff2` 47 888 Byte |
  | 07:38–07:46 | Testinstanz | QS Chromium (nur GET): Gast 12 Seiten × 5 Breiten, Officer 6 Seiten × 3 Breiten | Gast 60 Läufe 0 Befunde, Officer 18 Läufe 0 Befunde |
  | 07:47 | Testinstanz | ACP-Paketliste lesen (eine Anmeldung, sonst nur GET) | s. u. |

  Gegen den 0.6.36-Lauf (Chromium): Officer identisch; Gast `aria-prohibited-attr` (Core-Markup) 83 → 72 nur an den
  Online-Anzeigen des Core in Mitgliederliste und Profil (weniger Benutzer online), Fokushalte 511 → 507 (je einer
  weniger auf Profil 1440/390, Forum 390, Thema 390; Ursache nicht einzeln belegt, das Stil-CSS unterscheidet sich nur
  im Cache-Parameter der Schrift).
- **Frische Instanz mit dem Release-Archiv** (lokal; vorher gesichert, danach zurückgespielt): 07:48 `reset.sh`,
  `setup-native.sh` (zwischengespeichertes Archiv, SHA-256 geprüft), `install-wsc.cjs`, `first-time-setup.cjs`
  (Frontend HTTP 200); installiert nur WoltLab Suite Core 6.2.9.

  | Zeit (UTC) | Test | Ergebnis |
  |---|---|---|
  | 07:49 | Neuinstallation 1.0.0 | Stil-ID 2, Standard; 156 Variablen gleich dem Paket (`individualScss` byte-gleich, 121 112 Byte); 25 Dateien in `images/style-2/`; Cinzel HTTP 200; QS 40 Läufe 0 Befunde |
  | 07:51 | Deinstallation | Stil, Variablenwerte, `images/style-2/`, `font/lootandorder/` entfernt; Dateiprotokoll 0; Core-Stil Standard; Cinzel 404; Frontend 200 |
  | 07:51 | Import `…_import.tgz` | Stil 3, nicht Standard; als Standard gesetzt QS 40 Läufe 0 Befunde (kein fehlgeschlagener Request; das Archiv enthält nur noch die unbenutzte Variable `$lo-font-file-cinzel` und einen Kommentar); Löschen als Standard abgelehnt (`assertion_failed`), nach Umstellung gelöscht (0 Variablenwerte, Bilder entfernt) |

  Zurückgespielt: Prüfsummen der Sicherung vor dem Einspielen geprüft; Dateizahl (9 298) und Paketliste identisch mit
  dem Stand davor; Stil 13 (1.0.0) Standard; QS 40 Läufe 0 Befunde.
- **Installierte Anwendungen** (Endabnahme):
  - Frische lokale Instanz: WoltLab Suite Core 6.2.9, dazu nur das getestete Paket.
  - Lokale Entwicklungsinstanz: Core 6.2.9, Avatar-Paket 0.1.4 (ID 16), Stil 1.0.0 (ID 18).
  - Testinstanz (ACP-Paketliste 2026-12-09): WoltLab Suite Core 6.2.9 (1), Konversationen 6.2.7 (2), Verwarnungen
    6.2.9 (3), Forum 6.2.9 (4), Importer 6.2.9 (5), Impressum 6.2.0 (6), Moderierte Benutzergruppen 6.2.8 (7),
    Gamification — Benutzerlevel und Fortschritt 6.2.1, Darkwood.Design (12), Loot & Order – Avatare 0.1.4 (13),
    Loot & Order – Horde Edition 1.0.0 (14).
- Core-Nachweis zur Update-Anweisung (für künftige Releases, `installation.md` §4): ohne passende `fromversion` lehnt
  `PackageValidationArchive` das Update mit `NO_UPDATE_PATH` ab; `fromversion="*"` allein wird übergangen.

### 5c-28. Avatar-Paket 1.0.0 und Stil 1.0.1 (2026-12-09, lokal und Testinstanz)

Auftrag „Avatar-Paket überarbeiten“; Umfang: nur die 10 Medaillons, Klassen je Volk wie die Bildliste, Version 1.0.0
mit Versionshinweisen. Rückmeldung danach: „Zu 1: ja / Zu 2: bleibt / Zu 3: kürzer“ (Testinstanz aktualisieren,
Paketname bleibt, Fehlermeldung ohne Liste). Zielseite nicht berührt.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| (früher, vor den Browsertests) | `build-avatars.sh` (zweimal), Update Avatar-Paket 16: 0.1.4 → 1.0.0 | Archiv byte-gleich `82e951aa…` (1 348 646 Byte); `step=success`; 10 Bilder (= Repository), Dateiprotokoll 13, 3 Listener |
| bis 08:49 | `check-avatars.cjs` (Profileditor, Benutzer 1), `forms.cjs` (Notizbereich: Registrierung als Gast, ACP Benutzer 2) | 5 + 4 Fälle ohne Befund, darunter Ablehnung Orc/Druide (HTTP 400, Werte unverändert) und Tauren/Magier (Feldfehler); kein Konto angelegt |
| 08:49 | Sichtprüfung Profilkopf/Mitgliederkarten mit Stil 1.0.0 | **Befund:** weißes Quadrat hinter den Medaillons (Core `background-color: #fff`, Stil `border-radius: 0`) |
| 08:51 | Stil 1.0.1 gebaut (`5727fbaa…`), Update Paket 18: 1.0.0 → 1.0.1 | `step=success`, keine Seitenfehler (neuer Update-Weg `fromversion="1.*"` belegt); Medaillons rund, Hintergrund transparent (gemessen und gesehen, 1440/390 px) |
| 08:51–08:54 | QS-Suite Chromium, Gast | 40 Läufe, 0 Befunde (klassifiziert wie bisher: `aria-prohibited-attr` Core-Markup 6, `target-size` verdeckt 1) |
| 08:54 | Deinstallation Avatar-Paket 16 | Paket, Listener, Optionen, 40 Sprachvariablen, Dateiprotokoll, 10 Bilder, `lib/system/lootandorder/` entfernt |
| 08:55 | Neuinstallation 1.0.0 (Paket 19), danach `check-avatars.cjs` (3 Fälle, Benutzer 2 wieder Troll/Priester) und `forms.cjs` | `step=success`; Optionen 29/30; alle Fälle ohne Befund |

Kurze Meldung (Neubau 1.0.0 `17c6f681…`, 1 348 642 Byte, zweimal gebaut, gleich): lokal 09:06 deinstalliert und neu
installiert (Paket 20), `check-avatars.cjs` 3 Fälle und `forms.cjs` 4 Fälle ohne Befund.

Testinstanz (`claude_test`, `LO_POST_GAP_MS=20000`, eine Anmeldung je Lauf, Konto 1 nicht verändert):

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 09:07–09:09 | Avatar-Paket 13: 0.1.4 → 1.0.0 | `step=success`, keine Seitenfehler |
| 09:10–09:12 | Stil 14: 1.0.0 → 1.0.1 | `step=success`, keine Seitenfehler |
| 09:12–09:13 | Bilder per GET | 10 Medaillons SHA-256 = Repository; 5 alte Volk-Klasse-Bilder (Stichprobe) HTTP 404 |
| 09:13–09:15 | `check-avatars.cjs` nur lesend (Benutzer 3–6) | `warrior`, `shaman`, `mage`, `shaman`; 30 + 18 Avatare aus dem Paket, 0 Initialen |
| 09:15–09:18, 09:19–09:22 | Ablehnungsfall Benutzer 5 Orc/Druide (zwei Läufe) | Speicher-POST je viermal Apache-403 „You don't have permission“ (WAF, auch nach 3 Wiederholungen à 20 s), kein Dialog, Werte unverändert |
| 09:18 | Beitragsansicht Thema 7 (Gast, GET) | Medaillons rund, transparent, Kontur folgt dem Kreis (1440/390 px) |
| 09:22–09:24 | Gültiges Speichern Benutzer 3 (Orc/Krieger unverändert) | HTTP 200, `warrior.png` – der Profileditor ist nicht allgemein gesperrt |
| 09:25–09:32 | QS Chromium nur GET: Gast 12 Seiten × 5 Breiten, Officer 6 × 3 | Gast 60 / Officer 18 Läufe, 0 Befunde (Officer-Sitzung aktiv: Konversation 3× HTTP 200) |

Debug-Modus-Test (Freigabe „Zu 1: b“: kurz aus, Ablehnungsfall, wieder an; Skript `debug-toggle.cjs` im Notizbereich,
ändert nur `values[enable_debug_mode]`, prüft vorher alle 21 Formularfelder):

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 09:38 | Debug-Modus aus | **vorgefunden: schon aus** (`enable_debug_mode=0`, `enable_production_debug_mode=1`, `enable_developer_tools=0`) – nichts geändert. Laut §5c-25 am 2026-12-08 noch an; ausgeschaltet außerhalb dieses Projekts (keines der Projektskripte hat die Option seit 2026-12-07 berührt), Zeitpunkt unbekannt |
| 09:39–09:42 | Ablehnungsfall Benutzer 5 Orc/Druide | wieder viermal WAF-403, Werte unverändert → Vermutung „Stacktrace im Debug-Modus“ widerlegt |
| 09:42:40 | „Wieder an“ laut Ablauf | **Fehler:** schaltete den Debug-Modus ein, obwohl der Ausgangszustand „aus“ war |
| 09:43:54 | Ausgangszustand wiederhergestellt | `enable_debug_mode=0`, übrige Felder unverändert; Frontend `ENABLE_DEBUG_MODE = false` (GET). Debug-Modus war ca. 74 s ungewollt an |

Ursache der WAF-403 offen (Regel auf Anfrage oder Antwort); nur über das WAF-/Serverprotokoll klärbar.

Lokaler Stand danach: Stil 1.0.1 (Paket 18), Avatar-Paket 1.0.0 (Paket 20); Benutzer 1 ohne Angabe, Benutzer 2
Troll/Priester. Testinstanz: Stil 1.0.1 (Paket 14, Stil-ID 4), Avatar-Paket 1.0.0 (Paket 13). Einzelheiten: `docs/avatar-package.md` Abschnitt „1.0.0“.

### 5c-29. Avatar-Paket 1.1.0: Klasse nach Volk gefiltert (2026-12-09, lokal und Testinstanz)

Auftrag (Rückmeldung mit Bildschirmfoto der WAF-Fehlerseite): „Zuerst Volk auswählen, danach erscheint die Klasse mit
ausschließlich den dafür verfügbaren Klassen.“ Testinstanz und Zielseite nicht berührt (Update der Testinstanz braucht
Freigabe; erteilt danach: „Zu 1: ja / Zu 2: Tauren/Schamane“, Tabelle „Testinstanz“ unten).

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| bis 09:57 | Optionstyp `lootAndOrderClass` (Entwicklungsstand 1.1.0), Update lokal, `ui.cjs`, `check-avatars.cjs` | Filter in Registrierung, Profileditor, ACP ohne Befund |
| 09:59:48 | `acp-pages.cjs`: ACP „Profilfeld bearbeiten“ (Klasse) | **Befund:** HTTP 500 „Unknown value 'lootAndOrderClass' for field 'optionType'“ (Core kennt nur feste Optionstypen) |
| bis 10:02 | Listener `LootAndOrderUserOptionEditListener` ergänzt, Neubau | `cbcc5f8f…`, 1 350 418 Byte; Logiktest 26 Prüfungen |
| 10:02–10:03:28 | Entwicklungsstand deinstalliert, 1.0.0 (`17c6f681…`) installiert (Paket 21), Update auf 1.1.0 | `step=success`; Optionstyp Klasse `lootAndOrderClass`, 4 Listener, Werte unverändert |
| 10:03:46–10:03:57 | `acp-edit.cjs` (Profilfeld bearbeiten Klasse/Volk, hinzufügen, Liste, Benutzersuche; Speichern Klasse ohne Änderung) | alle HTTP 200; Typ nur im Bearbeiten-Formular; Datenbankzeile vorher/nachher gleich |
| bis 10:05:56 | `ui.cjs` | erster Lauf 2 Fehlschläge durch **meine falschen Testdaten** (Benutzer 1 und 2 vertauscht befüllt; Verhalten selbst korrekt); mit richtigen Voraussetzungen 29/29 |
| bis 10:06:19 | `check-avatars.cjs` (5 Fälle) | 0 Fehler |
| 10:06:51–10:08:10 | Deinstallation 1.1.0, Neuinstallation 1.1.0 (Paket 22), dann `acp-edit.cjs`, `ui.cjs`, `check-avatars.cjs` | Reste 0; 29/29, 5/5, ACP ohne Befund |
| bis 10:09:06 | QS-Suite Chromium (Startseite, Registrierung, Mitglieder, Profil; 1440/390 px) | 8 Läufe, 0 Befunde |

WSC-Fehlerprotokoll: letzter Eintrag 09:59:48 (der Befund oben), danach keiner. Lokaler Stand danach: Stil 1.0.1
(Paket 18), Avatar-Paket 1.1.0 (Paket 22, Optionen 35/36); Benutzer 1 ohne Angabe, Benutzer 2
Troll/Priester (Datenbank 10:11). Einzelheiten: `docs/avatar-package.md` Abschnitt „1.1.0 (lokal)“.

Vor dem Lauf auf der Testinstanz: Prüfskript `ti-check.cjs` (Notizbereich; Registrierung als Gast ohne Absenden,
ACP-Profilfelder nur GET, Profileditor öffnen und abbrechen) lokal gegen Benutzer 2 erprobt: 0 Fehler, Werte
unverändert. Dafür nach einem Neustart des Containers MariaDB und Apache neu gestartet.

Testinstanz (`claude_test`, `LO_POST_GAP_MS=20000`, eine Anmeldung je Skript, Konto 1 nicht verändert; Skript
`run-ti110.sh` im Notizbereich):

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 10:28:36–10:30:40 | Avatar-Paket 13: 1.0.0 → 1.1.0 (Archiv `cbcc5f8f…`) | `step=success`, keine Seitenfehler, Paketliste 1.1.0 |
| 10:31:08 | 10 Medaillons per GET | SHA-256 = Repository |
| 10:31:26–10:32:35 | `ti-check.cjs` (Registrierung Gast, ACP-Profilfelder 31/32 und „hinzufügen“, Profileditor Benutzer 3 abgebrochen) | 0 Fehler; Typ Klasse `lootAndOrderClass`, im Hinzufügen-Formular nicht angeboten; POSTs 10:31:36, 10:31:54, 10:32:14 je HTTP 200 |
| 10:32:35–10:37:39 | `check-avatars.cjs`: Benutzer 5 → Tauren/Schamane (Freigabe „Zu 2“), Benutzer 3 Orc/Druide `reject`, 3/4/6 nur lesend | 5/5 ok: 5 `shaman.png`, Druide bei Orc nicht angeboten, 3 `warrior.png`, 4/6 `shaman.png`; Startseite 30, Mitglieder 18 Paket-Avatare, 0 Initialen; 15 POSTs (inkl. 3 × `background-queue-perform` des Core) im 20-s-Takt, alle HTTP 200 |
| 10:37:39–10:44:08 | QS Chromium nur GET: Gast 12 Seiten × 5 Breiten, Officer 6 × 3 | Gast 60 / Officer 18 Läufe, 0 Befunde |

Keine WAF-403. Stand Testinstanz danach: Stil 1.0.1 (Paket 14, Stil-ID 4), Avatar-Paket 1.1.0 (Paket 13); Testbenutzer
3 Orc/Krieger, 4 Troll/Schamane, 5 Tauren/Schamane, 6 Himmelsgeborenen/Schamane.

### 5c-30. Build im Repository: CI, Release-Workflow, `releases/` (2026-12-09)

Auftrag: „Ich möchte den Build der Pakete nicht selbst ausführen. Das muss im Repo passieren für die aktuellen Versionen
und alle folgenden Versionen. Die Pakete müssen entsprechend durchversioniert in den passenden Ordner liegen. Vermutlich
ist es sinnhaft im gleichem Zuge auch entsprechende CI Regeln und Prüfungen für die PRs anzulegen und zu etablieren.“
Umsetzung und Regeln: `docs/ci.md`. Testinstanz und Zielseite nicht berührt.

| Schritt | Ergebnis |
|---|---|
| Abhängigkeiten der Builds erhoben | `tar`, `gzip`, `python3` (+ Pillow), `php` (Logiktest, SCSS-Testkompilat mit scssphp 2.1.0 aus dem Core), `xmllint`, `curl` (XSDs von `raw.githubusercontent.com`, Commit und SHA-256 gepinnt) |
| Core-Teile ohne lokale Installation | `github.com/WoltLab/WCF` Commit `a0c961b3…` (Tag 6.2.9) enthält `wcfsetup/install/files/lib/system/api/` (scssphp, Autoloader) und `style/bootstrap/` (HTTP 200); Sparse-Checkout 26 MB (`scripts/ci/setup-wcf.sh`) |
| Frischer Klon, `LC_ALL=C`, Core aus GitHub | Stil 1.0.1 `5727fbaa…`, Import `d03ba711…`, Avatar-Paket 1.1.0 `cbcc5f8f…` – identisch mit den getesteten Archiven; `LC_ALL=C` danach fest in beide Build-Skripte |
| `scripts/ci/releases.sh` im Sandkasten (Bare-Repository als `origin`) | 10 Fälle wie erwartet: neu → ok; `publish` legt beide Versionen mit `SHA256SUMS` ab; zweiter Lauf ändert nichts; `check` gegen veröffentlichten Stand ok; Inhalt geändert ohne Version → Fehler; 1.2.0 ohne Versionshinweise → Fehler, mit → ok; 1.0.5 < 1.1.0 → Fehler; Branch ändert `releases/` → Fehler; „1.2.0 Beta 1“ → Fehler. Ein Ausgabefehler (zusätzliche Zeile „build identical“ nach dem Fehler) gefunden und behoben |
| `scripts/ci/lint.sh` | 42 Dateien ohne Befund |

### 5c-31. Roster-Paket 0.1.0 auf der Testinstanz (Phase 3 der Gilden-Plugins, 2026-12-09)

Freigabe: „Ja, Phase 3 ist freigegeben, so vorgehen“ (Testversion der Battle.net-Verknüpfung auf der Testinstanz).
Paket `de.pf90.lootandorder.roster` 0.1.0, 15 826 Byte, SHA-256 `392f7b7a…` (lokal und CI byte-gleich).

- Erster Installationsversuch: Bei Schritt 36 % antwortete der Server mit HTTP 503. Kurz danach lieferten ACP-Seiten
  502, und die Startseite gab um 12:32:15 keine Antwort, ab 12:32:51 wieder 200.
- Zurück blieb Paket 17 ohne Installationsdatum: Dateien vorhanden, Tabellen fehlten. Das Paket wurde deinstalliert.
- Zweiter Versuch vollständig: Paket 18.
- Die Ursache des 503 ist ohne Serverprotokolle nicht feststellbar. Derselbe Schritt lief beim zweiten Versuch mit
  200 durch.
- Einzelheiten und Prüfungen: `docs/roster-package.md`, Abschnitt „0.1.0 auf der Testinstanz“.
- Bei einem erneuten Abbruch einer Installation: erst lesend prüfen (Paketliste, Installationsdatum, betroffene
  Seiten), dann das eigene Teilpaket deinstallieren und neu installieren. Nicht mehrfach blind wiederholen.
  **Gilt nur für Erstinstallationen.** Bricht ein **Update** ab, nie deinstallieren (löscht alle Daten des Pakets), sondern dasselbe
  Update erneut hochladen, nachdem der Abbruch lokal nachgestellt ist (`docs/roster-package.md` „Etappe 9 auf der Testinstanz“).

### 5c-32. Schritt 1 „Basis“: Gruppe „Offizier“, Gildenforen, Bewerbungsformular, Guide-Kategorien (2026-12-09)

Freigabe: „Ja, mit Schritt 1 Basis auf der Testinstanz weitermachen. Lege zudem eine Benutzergruppe "Offizier" an …
Lege zudem eine generelle sinnvolle Struktur im Forum an für eine WoW-Gilde, die primär eine Feierabendgilde ist.“
Angelegt über die regulären ACP-Formulare (Skripte unter `scripts/testenv/`), `LO_POST_GAP_MS=20000`:

- Gruppe 7 „Offizier“ (Kopie der Moderatoren ohne Mitglieder, plus ACP-Zugang, „Charaktere zuordnen“, Roster sehen).
- Foren 13–31 (4 öffentliche Kategorien, Bewerbungen mit privatem Forum, Offiziersbereich), Themenformular 1
  „Bewerbung“ für Forum 18, Artikel-Kategorien 3–7.
- Testkonten (freigegeben: „Ja, Testkonten anlegen und Prüfung durchführen“): Benutzer 7 `lo_test_member`, Benutzer 8
  `lo_test_offizier` (Gruppe 7); Testthemen 9 und 10 (Ankündigungen, Gildeninfo, von `claude_test`) und 11
  (Testbewerbung im Forum 18, von `lo_test_member`).
- Befund: Ein „Nein“ für „Jeder“ bzw. „Registrierte Benutzer“ sperrte auch Offiziere und Administratoren aus
  (Forenrechte zählen nur die Gruppen mit eigenem Eintrag). Vorgabe korrigiert, Foren 14, 15, 24, 29 mit
  `update-guild-board-acl.cjs` angeglichen.
- Danach geprüft als Gast, Mitglied, anderer registrierter Benutzer, Offizier (auch ACP-Menü) und Administrator:
  alles wie vorgesehen.
- Einzelheiten, Zeiten und Prüfergebnisse: `docs/guild-forum-structure.md`, Abschnitt „Testinstanz“.

### 5c-33. Stil 1.0.2: Symbol der Verweis-Foren (2026-12-10, lokal und Testinstanz)

Freigabe: „Ja, Symbolfarbe im Stil-Paket korrigieren und lokal testen.“ Anlass: Befund bei E9
(`docs/guild-forum-structure.md`, „Umstellung E9“). Testinstanz nicht verändert (nur GET als Gast), Zielseite nicht
berührt. Installation auf der Testinstanz danach mit eigener Freigabe („Ja, Stil 1.0.2 auf der Testinstanz
installieren.“, Tabelle unten).

Markup im Forum 6.2.9 (Forenübersicht der Testinstanz, GET): normale Foren `.wbbBoardNode__icon >
.wbbBoardNode__markAsRead > …__unreadIcon/__defaultIcon > fa-icon`; Verweis-Foren (`.wbbBoardNode--externalLink`,
dort Forum 12 und 32) `.wbbBoardNode__icon > fa-icon` ohne Zwischencontainer. Core-CSS: `fa-icon` ist
`display: inline-flex`, Breite/Höhe über `--icon-size`, Glyphe als Schrift (`size="32"` → 28 px) zentriert; Breite und
Höhe sind nicht `!important` und lassen sich überschreiben. Korrektur: Selektor
`.wbbBoardNode--externalLink .wbbBoardNode__icon > fa-icon` in die Plakettenregel aufgenommen (`src/scss/_forum.scss`).

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 12:30 | `LO_WCF_DIR=/var/www/wsc bash scripts/build.sh` (zweimal) | XSD gültig, Kontrastpaare 205/0, scssphp 2.1.0; Paket `ddc5f60f…` (2 154 390 Byte), Import `07752360…` (2 102 336 Byte), beide Läufe byte-gleich |
| 12:31 | Vorschau Testinstanz `preview-css.cjs` (Forenübersicht, Gast, 1440/390 px) | 0 Probleme, keine Skriptfehler |
| 12:31 | Geometrie (eigenes Prüfskript, nur GET) | Verweis-Plakette 52 × 52 px bei x = 64 (390 px: 44 × 44 bei x = 32), Titel bei x = 126 (81) – gleich der Plakette und dem Titel von Forum 2; Farbe `#5a3e33`, Symbol weiß |
| 12:32 | Kontrast der Glyphenfläche (28 × 28 px in der Mitte, Symbol transparent geschaltet, Pixel gegen Weiß) | vorher (installiert 1.0.1) 1,64–1,92 : 1, nachher 9,67 : 1 (Forum 12 und 32, 1440 und 390 px) |
| 12:33 | lokal: Installation 1.0.1 (`releases/style/1.0.1/`, SHA-256 `5727fbaa…` = Versionshinweise), Update auf 1.0.2 | beide `step=success`, keine Seitenfehler (Paket 12) |
| 12:34 | `check-frontend.cjs http://localhost`; kompiliertes `style/style-3.css` | 0 Probleme; Regel einschließlich 44-px-Fassung (`max-width: 768px`) enthalten |
| 12:34 | Deinstallation | `step=success`, kein Stilpaket mehr, Core-Stil wieder Standard (Ausgangszustand) |

Grenze der Messung: `measure-contrast.cjs` misst bei Custom Elements die ganze Elementbox. Beim Verweis ist das jetzt
die Plakette selbst, deren abgerundete Ecken (6 px) Pergament zeigen; bei 44 px sind das rund 1,6 % der Pixel, und das
Skript wertet das ungünstigste 1. Perzentil (Ergebnis dort 2,41 : 1 bei 390 px, 1440 px darüber). Diese Pixel liegen
nicht unter der Glyphe, deshalb oben die Messung der Glyphenfläche. Lokal gibt es kein Forum (lizenziert); die
Darstellung im Forum ist bis zur Installation auf der Testinstanz nur als Vorschau belegt.

Testinstanz (`claude_test`, `LO_POST_GAP_MS=20000`, eine Anmeldung, Konto 1 nicht verändert):

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 13:04–13:06:23 | `install-package.cjs` (Paket 14: 1.0.1 → 1.0.2, Archiv `ddc5f60f…`) | 5 POST HTTP 200, `step=success`, keine WAF-403, keine Seitenfehler |
| 13:07 | ausgeliefertes `style-4.css` (GET) | Plakettenregel mit `.wbbBoardNode--externalLink .wbbBoardNode__icon>fa-icon` enthalten |
| 13:07 | Glyphenfläche und Geometrie am installierten Stil (Gast, ohne eingefügtes CSS) | Forum 12 und 32: 9,67 : 1 bei 1440 und 390 px; 52 × 52 bei x = 64 (44 × 44 bei x = 32), Titel x = 126 (81) wie Forum 2; keine Skriptfehler |
| 13:08–13:11:31 | QS Chromium nur GET: Gast 12 Seiten (Dashboard, Forum, Board 5, Thema 7, Profil 4, Mitglieder, Mitglieder-Filter, Suche, Suche geöffnet, Menü geöffnet, Anmeldung, Registrierung) × 5 Breiten | 60 Läufe, 0 Befunde (eingeordnet wie bisher: `aria-prohibited-attr` markup 51, `target-size` inline 86 und verdeckt 1, `label-content-name-mismatch` core 14, `button-name` core 1) |

### 5c-34. Bewerbungen 0.2.0 und Roster 0.8.3: Stufe 2 (2026-12-10, lokal und Testinstanz)

Freigabe: „Ja zu allen drei Empfehlungen, Stufe 2 umsetzen.“ Installation auf der Testinstanz mit eigener Freigabe („Ja“); Zielseite nicht berührt. Einzelheiten und
alle Zählungen in `docs/applications-package.md` („Tests 0.2.0“) und `docs/roster-package.md` („Tests 0.8.3“).

| Schritt | Ergebnis |
|---|---|
| `scripts/build-roster.sh`, Einheitstests Roster | grün; getestetes Paket 72 951 Byte, SHA-256 `342452dd…`; Stand des Commits `a5be8873…` (nur SCSS-Kommentar anders, `docs/roster-package.md`) |
| Roster 0.8.2 aus `releases/` installieren, Ausgangsstand der Armory aufnehmen (Profil-Box, Roster, 3 Seiten direkt), Update auf 0.8.3 | `step=success`; normalisiertes HTML aller 5 Aufnahmen gleich, 0 JavaScript-Fehler |
| `scripts/build-applications.sh`, Regeltest | grün, 57/57; Paket 42 063 Byte, SHA-256 `dbc6d074…` |
| Bewerbungen 0.1.2 aus `releases/` installieren, Bewerbung anlegen und annehmen, Update auf 0.2.0 | zuerst HTTP 500 im letzten Schritt (`Data too long for column 'packageDescription'`), nach Kürzung der Beschreibung `step=success` |
| Browser-Ablauf (Übernahme, Armory mit Fixtures, Bildzugriff, Missbrauchsfälle) | 51/51 |
| Wartung mit verschobener Zeit; echter Cronjob-Lauf | 9/9; HTTP 200 mit neuen Zählern |
| Roster-Armory nach Installation von 0.2.0 | HTML weiter gleich |
| Testinstanz (Freigabe „Ja“): Roster 0.8.3, dann Bewerbungen 0.2.0 aus dem CI-Artefakt | beide `step=success`; Prüfung nur lesend ohne Befund (Einzelheiten in den Paket-Dokumenten, Abschnitte „… auf der Testinstanz“) |

Hilfsmittel nur in der lokalen Instanz (nicht im Repository): ein Test-Client mit erfundenen Fixtures, der das
App-Token nur im Speicher setzt, und ein vorübergehendes PHP-Skript unter dem Web-Verzeichnis für Zeitverschiebung und
Armory-Abruf; das Skript wurde nach den Tests gelöscht. Nebenbefund lokal: eine Protokolldatei unter `log/` gehörte
`root` und verhinderte das Protokollieren durch den Webserver; Eigentümer auf `www-data` gesetzt.

### 5c-35. Bewerbungen 0.2.1 und Roster 0.8.4: Umbruch und Symbole (2026-12-11, lokal und Testinstanz)

Auftrag: Rückmeldung des Inhabers vom 2026-12-11 (Umbruch der grünen Box, Symbole für Klasse, Volk und Rolle).
Installation auf der Testinstanz mit eigener Freigabe („Ja“, Abschnitte „… auf der Testinstanz“ der Paket-Dokumente); Zielseite nicht berührt. Einzelheiten in `docs/applications-package.md` („Tests 0.2.1“),
`docs/roster-package.md` („Tests 0.8.4“) und `docs/blizzard-api-forever.md` Abschnitt 6.

| Schritt | Ergebnis |
|---|---|
| Recherche über die Blizzard-API und Blizzards Bildserver (Token über das Netzwerk-Secret der Umgebung) | Klassen: Medien-Endpunkt 200 (9/9); Völker: kein Endpunkt (404), 7 Dateinamen auf dem Bildserver belegt, Nachtelf und 95/96 nicht; Rollen: keine Quelle |
| Stil 1.0.2 aus `releases/` lokal installiert (Prüfsumme gleich) | `step=success`, danach wieder deinstalliert |
| Fehlerbild mit 0.2.0 (iPhone-13-Emulation) | Text bis 496 px bei 378 px Boxbreite |
| `build-roster.sh`, `build-applications.sh` | grün; Roster `612deb09…`, Bewerbungen `06599dc0…` |
| Update Roster 0.8.3 → 0.8.4; Bewerbungen 0.1.2 → 0.2.1 | `step=success` |
| `game-icons-test.php`, `api-client-test.php`, echter Abruf `storeGameIcons()` | 21/21, 94/94; 9 + 7 Symbole gespeichert, kein Token in der Registry |
| Formular und Statusseite (iPhone 13, 1440 px) | 11/11 Symbole, 3 Rollen-Symbole, Text 367 px in 378 px Box, 0 Fehler |

Beim Testen gefunden und behoben: Core-Regel `dl:not(.plain) > dd > label { display: block }` schob Symbole und
Text unter den Auswahlknopf; danach wurde ein Auswahlknopf neben langem Text gestaucht. Die Hilfsskripte (Auswahl in
der Sitzung, echter Abruf) lagen nur vorübergehend in der lokalen Instanz und sind gelöscht. Der echte Abruf brauchte
den Token im Prozessspeicher: Beim Token-Abruf aus PHP setzte der Proxy die Zugangsdaten nicht ein (HTTP 401).

### 5c-36. Bewerbungen 0.2.2: Status-Schnellaktion (2026-12-11, nur lokal)

Auftrag: Wunsch des Inhabers vom 2026-12-11 (Pfeil mit Dropdown in der Status-Plakette für Berechtigte). Nur lokal
gebaut und getestet; Testinstanz und Zielseite nicht berührt. Einzelheiten in `docs/applications-package.md`
(„Versionshinweise 0.2.2“, „Tests 0.2.2“). Das Hilfsskript für den Testzustand (vorbereitete Texte, Recht einer
Testgruppe) lag nur vorübergehend außerhalb des Webverzeichnisses und ist gelöscht; Texte und Recht sind
zurückgesetzt, Stil 1.0.2 wieder deinstalliert. Um 0.2.2 nach einer Korrektur erneut einzuspielen, wurde lokal die
Versionsnummer in `wcf1_package` auf 0.2.1 zurückgesetzt (gleiche Version lässt sich nicht erneut installieren).

### 5c-37. Roster 0.9.0 und Bewerbungen 0.2.3: Spezialisierung, Rolle, Symbole (2026-12-11, nur lokal)

Auftrag: Wunsch des Inhabers vom 2026-12-11, Plan freigegeben („Ja, Plan freigegeben, mit Hinweis ab Stufe 10“). Nur
lokal gebaut und getestet; Testinstanz und Zielseite nicht berührt. Einzelheiten in `docs/roster-package.md`
(„Versionshinweise 0.9.0“, „Tests 0.9.0“), `docs/applications-package.md` („… 0.2.3“) und
`docs/blizzard-api-forever.md` Abschnitt 7.

| Schritt | Ergebnis |
|---|---|
| Blizzard-API (Spezialisierungen, Token wie in Abschnitt 1) | 14 Abrufe; 27 Spezialisierungen, kein Feld `role` |
| `build-roster.sh`, `build-applications.sh`, `lint.sh` | grün; Roster `1b4d36fc…` (117 082 B), Bewerbungen `a0e16583…` (46 420 B) |
| Update Roster 0.8.4 → 0.9.0, Bewerbungen 0.2.2 → 0.2.3 | `step=success`; Roster nach Korrekturen dreimal neu eingespielt (Versionsnummer in `wcf1_package` dafür auf 0.8.4 zurückgesetzt) |
| PHP-Tests | `game-data` 148/148, `armory-data` 62/62, `game-icons` 25/25 (mit Gildenabgleich), Besitzerwechsel 8/8 (Transaktion zurückgerollt) |
| Browser (Playwright, 1440 px und iPhone 13) | Bearbeitung 27/27, Gilden-Roster/Armory 30/30, Bewerbungen 24/24; 0 Skript- und Serverfehler |

Vorübergehend und wieder entfernt: Zuordnung von Charakter M07 an den Testadministrator (Druiden-Fall), alle
gespeicherten Rollen; ein Hilfsskript in der lokalen Instanz für die Charakterauswahl der Bewerbung (gelöscht). Ein
Eintrag im lokalen Fehlerprotokoll stammt absichtlich aus `game-icons-test` Fall 8 (HTTP 500 der Attrappe).

### 5c-38. Raid-Guides als Artikel (2026-12-14, Testinstanz)

Auftrag: Rückfrage „Soll ich die drei Artikel samt 34 Bildern auf der Testinstanz woltlab.pf90.de anlegen, zunächst
unveröffentlicht, und dort Import und Darstellung prüfen?“, Antwort des Inhabers „Ja“. Konto `claude_test`,
`LO_POST_GAP_MS=20000`, Skript `scripts/testenv/create-raid-articles.cjs`; Einzelheiten in
`content/articles/raids/README.md`.

| Schritt (UTC) | Ergebnis |
|---|---|
| Bestand, nur lesend | Kategorie „Dungeons & Raids“ = 6, Artikel nur 2, keine Medien; mehrere Sprachen (Formular nur mit `isMultilingual=0`) |
| Editor-Roundtrip ohne Absenden | Text gleich; `small` und `data-width` gehen verloren → Generator ohne `small` |
| 19:30–19:34 Onyxias Hort | Medien 3–5 hochgeladen und beschrieben, Artikel 3 angelegt |
| 19:38 | Medium 3 ersetzt (korrigierte Übersichtsgrafik, gleiche ID) |
| 19:38–20:10 Tiefengrabhügel, Hyjalgipfel | Medien 6–36, Artikel 4 und 5; alle POST-Antworten 200, keine WAF-403 |
| 20:10–20:11 | Artikel 3–5 erneut gespeichert mit Bildgröße „large“ (Lightbox) |
| 20:15–20:17 | Artikel 3–5 erneut gespeichert: Übersicht als Teaser-Bild statt Artikelbild |
| Endprüfung, nur lesend | Editorinhalt gleich der Datei, 34/34 Bilder geladen mit Lightbox, keine Fehler, kein Überlauf (1440 px, iPhone 13) |
| 21:26 Veröffentlichen (Auftrag „Raid guides auf der testinstanz veröffentlichen“) | `scripts/testenv/publish-articles.cjs` (Core-Aktion `ArticleAction::publish`): eine Anmeldung, eine Anfrage, beide HTTP 200; danach Artikel 3–5 ohne „Unveröffentlicht“, keine Seitenfehler |
| Gastprüfung danach, nur lesend | 3 × HTTP 200 in Liste und Kategorie 6; Bilder, Tabellen und Tabellenkopf wie oben (1440 px, iPhone 13); erster Durchlauf mit vorübergehenden HTTP-502 des Servers für JS-Dateien, Wiederholung ohne Fehler; `check-frontend.cjs` 30 Läufe, 27 ohne Befund, 3 × `net::ERR_FAILED` bei 3 gesperrten POSTs |

| 2026-12-15 04:47–04:51 Teaser-Bilder (Freigabe „Ja, erst Testinstanz, dann Zielseite“) | `create-raid-articles.cjs` mit `LO_UPDATE=1`: Medien 37–39 hochgeladen und beschrieben, Artikel 3–5 mit neuem Teaser-Bild gespeichert; 10 POST ohne Fehler; Prüfung in `content/articles/raids/README.md`, Abschnitt „Teaser-Bilder“ |
| 2026-12-15 05:18–05:23 Stil 1.0.6, Vorschau ohne Installation (Freigabe „Ja und ja“) | als `claude_test` angemeldet (2 Durchläufe, je 1 Login-POST, sonst nur GET; 2 × `background-queue-perform` gesperrt); Kompilat 1.0.6 im Browser eingefügt; Kategorie 6, Artikelliste, Dashboard × 7 Breiten; keine Artikelseite aufgerufen (Gelesen-Status bleibt); Ergebnis in `docs/release-notes.md`, 1.0.6 |
| 2026-12-15 05:23–05:24 Inhaltsspalte der Artikelseite (Freigabe „Messung auf der Testinstanz“) | als Gast, nur GET (3 × `POST /index.php` gesperrt); Artikel 3–5 × 7 Breiten, alle HTTP 200; Artikelbild nur im Browser eingesetzt; Ergebnis in `docs/article-images.md`, Abschnitt 3 |
| 2026-12-15 05:30–05:33 Stil 1.0.6 installiert (Freigabe „Ja“) | `install-package.cjs` mit `claude_test`, `LO_POST_GAP_MS=20000`: Paket 14 1.0.5 → 1.0.6 aus `releases/style/1.0.6/` (`03a04dae…`), 7 POST (Anmeldung und 5 Schritte HTTP 200, Hochladen ohne protokollierten Status), `step=success` |
| 2026-12-15 05:33–05:40 Prüfung danach | Kartenseiten als `claude_test` (2 Anmeldungen, sonst nur GET), QS als Gast mit `check-frontend.cjs` (jeder POST gesperrt), 80 Läufe; Ergebnis in `docs/release-notes.md`, 1.0.6 |
| 2026-12-15 06:14–06:18 Teaser-Bilder, zweite Fassung (Auftrag „… die alten ersetzen und danach überprüfen“) | `create-raid-articles.cjs`: Dateien der Medien 37–39 ersetzt (`replaceFile`, IDs bleiben) und neu beschrieben, Artikel nicht gespeichert; 7 POST ohne Fehler; Prüfung als Gast in `content/articles/raids/README.md`, Abschnitt „Zweite Fassung“ |
| 2026-12-15 06:41 Veröffentlichungszeiten (Auftrag „Befund B bitte umsetzen“) | `set-article-times.cjs`: Artikel 4 → 22:25:54, Artikel 3 → 22:24:54 MEZ, Artikel 5 bleibt 22:26:54; 3 POST HTTP 200; Prüfung in `content/articles/raids/README.md` |
| 2026-12-15 07:17–07:18 Teaser-Bilder, dritte Fassung (Auftrag „… Bitte einspielen und die vorherigen ersetzen. Danach prüfen“) | `create-raid-articles.cjs`: Dateien der Medien 37–39 ersetzt (`replaceFile`, IDs bleiben), Alternativtexte unverändert, Artikel nicht gespeichert; 4 POST ohne Fehler; Prüfung als Gast in `content/articles/raids/README.md`, Abschnitt „Dritte Fassung“ |
| 2026-12-15 07:35–07:36 Teaser-Bilder als Artikelbild (Auftrag „Setze die Bilder auch als Artikel Bilder.“) | `set-article-image.cjs`: Artikel 3 → Medium 39, 4 → 37, 5 → 38 (vorher leer); 4 POST HTTP 200, Rücklesen gleich; Prüfung in `content/articles/raids/README.md` |
| 2026-12-15 13:31–13:33 Hotfix vom 14.12. in den Raid-Guides (Auftrag „prüfen und dann ausrollen auf dem Testsystem und dem Live System“) | `update-raid-article-content.cjs`: Probelauf (1 POST), dann Artikel 3–5 nur Inhalt ersetzt; 4 POST HTTP 200, Rücklesen gleich, übrige Felder unverändert; Prüfung in `content/articles/raids/README.md`, Abschnitt „Hotfix vom 14.12.2026“ |
| 2026-12-15 15:49–15:51 Titel der Raid-Guides ohne „(WoW Forever)“ (Auftrag „Ja“) | `set-raid-article-titles.cjs`: Probelauf (1 POST), dann Artikel 3–5 nur Titel; 4 POST HTTP 200, übrige Felder und Inhalt unverändert; als Gast geprüft (`content/articles/raids/README.md`, Abschnitt „Titel“) |

Angelegt: Artikel 3, 4, 5 (Kategorie 6, seit 2026-12-14 21:26 UTC veröffentlicht), Medien 3–39 (Benutzer `claude_test`).
Entfernen: Artikel im ACP löschen (Papierkorb, dann endgültig), danach Medien 3–39 in der Medienliste löschen.
Befund Stil: Tabellenkopf in Artikeln Kontrast 1,2 : 1 (README, „Stand auf der Testinstanz“). Behoben in Stil 1.0.5,
auf der Testinstanz installiert 2026-12-14 20:33–20:35 UTC (Paket 14: 1.0.4 → 1.0.5, Freigabe „Ja“). Danach
Tabellenkopf in Artikel 3–5 = 8,70 : 1 und QS als Gast 60/60 ohne Befund (`docs/release-notes.md`, 1.0.5).

### 5d. Synthetische Testdaten (angelegt 2026-12-07, entfernt 2026-12-26)

**Entfernt am 2026-12-26, 22:04–22:17 UTC** (Auftrag des Inhabers: „Testdaten auf der Testinstanz löschen“), Konto `claude_test`, Abstand der
Schreibanfragen mindestens 20 s, vor jedem Schritt ID, Name und Besitzer verglichen:
- Termine 6, 7, 8, 9 und 11 (`docs/raids-package.md`), Themen 9 und 10, Foren 3–12 mit den Themen 1–8;
- Konten 3–8 (`lo_test_*`) und 11 (`Raidtest_Mitglied`). Artikel 1 gab es schon vorher nicht mehr.
- Vorher geprüft: in den Foren nur die Themen 1–8, Beiträge nur von Testkonten.
- Behalten, weil Einrichtung oder nicht von hier angelegt: Foren 1, 2 und ab 13, fünf Artikel, Kalender-Kategorien, Willkommensbanner,
  Konten `philipp` und `claude_test`.
- Konto 10 `Battlenettest` (nicht von hier angelegt, ohne Beiträge und Charaktere) nach eigener Freigabe gelöscht am 2026-12-27, 06:52 UTC
  („Ja, Battlenettest auch löschen“).
- Nicht prüfbar: Konversationen 1 und 2 (HTTP 403 für `claude_test`, kein Teilnehmer).
- Nachkontrolle: 31 Seitenaufrufe ohne Befund, Fehlerprotokoll leer. Leere Foren liefern HTTP 404, sind aber vorhanden und benutzbar
  (`docs/guild-forum-structure.md`). Spätere Prüfungen mit Testkonten oder Testthemen brauchen neue Testdaten.

Das Protokoll der Anlage bleibt als Nachweis stehen:

Alle Inhalte sind erfunden; Titel enden auf „(Test)“, Benutzer beginnen mit `lo_test_`. Benutzer-ID 1 und die
Standardforen 1/2 wurden nicht verändert. Werkzeug: Playwright über die regulären ACP-/Frontend-Formulare
(Skripte nur im flüchtigen Scratch-Verzeichnis). Zugangsdaten der Testbenutzer wurden zufällig erzeugt und nur im
flüchtigen Scratch-Verzeichnis gehalten (nicht im Repository; nach Sitzungsende verloren – bei Bedarf im ACP neu
setzen).

**Benutzer** (ACP → Benutzer hinzufügen; E-Mail `<name mit Bindestrichen>@example.com`):

| ID | Name | Gruppen | Rang/Titel (ausgeliefert) |
|---:|---|---|---|
| 3 | `lo_test_grunt` | Registrierte Benutzer | „Anfänger“ |
| 4 | `lo_test_officer` | Registrierte Benutzer, **Moderatoren** | „Moderator“ (`userTitleBadge blue`) |
| 5 | `lo_test_veteran` | Registrierte Benutzer | eigener Benutzertitel „Veteran der Testgilde“ |
| 6 | `lo_test_shaman` | Registrierte Benutzer | „Anfänger“; Profilfeld Wohnort „Orgrimmar (fiktiv)“ |

**Foren** (Forum-ACP → Forum hinzufügen; Typ 1 = Kategorie, 0 = Forum, 2 = Link):

| ID | Titel | Typ | Übergeordnet | Besonderheit |
|---:|---|---|---|---|
| 3 | Gildenhalle (Test) | Kategorie | – | |
| 4 | Ankündigungen (Test) | Forum | 3 | |
| 5 | Allgemeines (Test) | Forum | 3 | |
| 6 | Vorstellungen (Test) | Forum | 5 | **Unterforum** |
| 7 | Raids & Dungeons (Test) | Kategorie | – | |
| 8 | Raidplanung (Test) | Forum | 7 | `postsPerPage = 5` (Seitennavigation) |
| 9 | Taktiken (Test) | Forum | 7 | |
| 10 | Handel & Berufe (Test) | Kategorie | – | |
| 11 | Marktplatz (Test) | Forum | 10 | |
| 12 | Externer Link (Test) | Link | 10 | `https://example.com/` |

**Themen und Beiträge** (Beitrags-IDs 1–26 lückenlos; Frontend-Formulare bzw. Schnellantwort):

| Thema | Titel | Forum | Startbeitrag (Autor) | Antworten (Beitrags-IDs, Autoren) | Merkmal |
|---:|---|---:|---|---|---|
| 1 | Willkommen in der Testgilde (Test, angepinnt) | 4 | 1 (officer) | 2 (grunt), 25 (veteran) | **angepinnt**; Liste, Tabelle |
| 2 | Gildenregeln (Test, geschlossen) | 4 | 3 (officer) | – | **geschlossen** beim Erstellen |
| 3 | Hallo aus Orgrimmar (Test, mit Anhang) | 6 | 4 (shaman) | 21 (grunt), 22 (officer) | **Anhang** ID 1 |
| 4 | Raidplanung Woche 1 (Test, mehrseitig) | 8 | 5 (veteran) | 9–11 (grunt), 12–15 (shaman), 16–18 (officer) | 11 Beiträge → **3 Seiten** |
| 5 | Biete Kräuter, suche Erz (Test) | 11 | 6 (grunt) | 24 (shaman) | |
| 6 | Umfrage: Bester Raidtag (Test) | 5 | 7 (grunt) | 19 (veteran), 20 (shaman) | **Umfrage** ID 1 |
| 7 | BBCode-Beispiele: Zitat, Code, Spoiler, Liste, Tabelle (Test) | 9 | 8 (veteran) | 23 (grunt, mit Zitat); Phase 8c: 27 (veteran), 28 (grunt, **deaktiviert**), 29 (shaman, **im Papierkorb**) | `[quote]`, `[code=php]`, `[spoiler]`, `[list=1]`, `[table]`, Inline-BBCodes; 27: Überschriften, Inline-Code, Tabellenkopf, Erwähnung |
| 8 | Neues Thema, für claude_test ungelesen (Test) | 5 | 26 (shaman) | – | zuletzt erstellt; von `claude_test` nie geöffnet |

- BBCodes wurden als Text eingegeben; die serverseitige Umwandlung wurde vorab über die Editor-**Vorschau**
  (ohne Speichern) geprüft (`quoteBox`, `codeBox`, `spoilerBox`, Liste, `messageTableOverflow`).
- **Umfrage 1** „Welcher Raidtag passt am besten? (Test)“, Optionen Mittwoch/Donnerstag/Sonntag, 1 Stimme je
  Benutzer; Stimmen: veteran → Mittwoch, shaman → Sonntag, grunt → Mittwoch (Badge „Insgesamt 3 Stimmen“).
- **Anhang 1** an Beitrag 4: selbst erzeugte Testgrafik (PNG 480 × 240, SHA-256
  `00c93dd066cb698db66d24b44fb49af26cf654a3bfa22581a588edbb31c46c5f`); der Upload-Client hat sie vor dem Hochladen
  in WebP umgewandelt (`testgrafik.webp`, 3,1 kB; `data-resize-configuration` des Upload-Elements), ausgeliefert
  über `index.php?file-download/1/`.
- **Artikel 1** „Testartikel: Gildennachrichten (Test)“, Kategorie 1 („Default Category“), veröffentlicht,
  Autor `claude_test` (ACP → Artikel hinzufügen, einsprachig).
- Nebeneffekte: Die Autoren haben ihre Themen abonniert (Formular-Standard „Thema abonnieren“), dadurch
  Benachrichtigungen an Testbenutzer; Aktivitätspunkte/Statistiken der Testbenutzer; Sitzungen der Testbenutzer.
- Ungelesen für `claude_test`: Alle neuen Themen waren beim Selektor-Abruf ungelesen (`wbbThread new`,
  Forum-Badges); Themenseiten wurden für das Inventar bewusst als `lo_test_officer` bzw. Gast abgerufen.
  Thema 8 wurde von `claude_test` nie geöffnet.
- **Phase 6 (freigegeben 2026-12-07), Protokoll 14:17:** Signatur für Benutzer 5 (`lo_test_veteran`) über ACP →
  Benutzer bearbeiten (POST `user-edit/5/` HTTP 200, Erfolgsmeldung; vorher leer):
  `<p>Für die Horde! – Testsignatur (Test)</p><p><a href="https://example.com/">Gildenseite (Beispiel)</a></p>`.
  Reaktion von `claude_test` auf Beitrag 8 (Thema 7) mit dem ersten Reaktionstyp (Popover `reactionTypeButton`,
  AJAX-POST HTTP 200); Gast-HTML zeigt `woltlab-core-reaction-summary data="[[1,1]]"`; Profil von `lo_test_veteran` zeigt
  „Reaktionen 1“. Vermutlich auch eine Benachrichtigung an `lo_test_veteran` (Core-Standard, nicht geprüft).
- **Phase-6-Nachtrag (freigegeben 2026-12-07), Konversation:** 15:06 `lo_test_officer` startet Konversation 1
  „Raidplanung intern (Test)“ (Formular `conversation-add`, POST HTTP 302 → `conversation/1/`), Nachricht 1: Absatz
  und Liste (synthetisch). Teilnehmer: `lo_test_officer`, `lo_test_veteran`; `lo_test_grunt` sollte ebenfalls
  eingeladen werden, wurde vom Eingabefeld aber nicht übernommen (nicht nachgeholt, um weitere Schreibzugriffe zu
  vermeiden). 15:06:47 Antwort von `lo_test_veteran` (Nachricht 2, Schnellantwort, AJAX-POST HTTP 200). Hinweis
  WAF-Abstand: Die Namensvorschläge des Teilnehmerfelds lösen einen AJAX-POST aus (15:06:15), 1 s vor dem
  Absenden; keine WAF-403.
- **Phase-6-Nachtrag, Verwarnung:** 15:12 `lo_test_officer` verwarnt `lo_test_grunt` für Beitrag 2 (Thema 1)
  über „Verwarnen“ am Beitrag: individuelle Verwarnung „Testverwarnung (Test)“, 0 Punkte, Ablauf nach 168 Stunden
  (angezeigt 14. Dezember 2026, 16:12 Uhr Ortszeit), Begründung „Synthetische Testverwarnung zur
  Darstellungsprüfung des Stils (Test).“ POST `user-warn` HTTP 200 (`{"result":[]}`); das Öffnen des Dialogs löst
  selbst einen AJAX-POST aus (15:12:21, 4 s vor dem Absenden); keine WAF-403. Sichtbar im Profil von
  `lo_test_grunt`, Reiter „Verwarnungen“ (Verwarnung ID 1); am Beitrag selbst zeigt der Core keinen Hinweis.
  0 Punkte gewählt, weil automatische Sperren in WoltLab an Punktgrenzen hängen; die Sperr-Konfiguration der
  Instanz wurde nicht eingesehen.
- **Phase-6-Nachtrag, Darstellung** (vorhandene Sitzungen, nur GET, 1440/390 px, Stand 0.4.1, `measure-contrast.cjs`
  vor der Phase-7-Korrektur): Konversation 1 und Konversationsliste ohne Wert unter 4,5 : 1 – Nachrichtentext 13,36,
  Benutzerdaten der Autorenspalte 7,81, Rang-Plakette 6,00, Datum 6,49, Signatur 8,89/5,79, Listeneinträge 13,36/6,49,
  kleinster Wert `.box small` 5,76 : 1. Reiter „Verwarnungen“ (Profil `lo_test_grunt`): `.gridView__column *`
  8,27 : 1. Befund Core: Bei 1440 px ist die Tabelle 1010 px breit im 1000 px breiten Container
  (`.gridView__tableContainer { overflow: auto }`), scrollt also waagerecht; die klebende Aktionsspalte
  (`.gridView__actionColumn`) überdeckt dabei die Datumsspalte. Kein Stilfehler, nicht angepasst.

- **Phase 8c (freigegeben 2026-12-07), Darstellungszustände der Beiträge, Thema 7** – je Schreibzugriff ≥ 20 s
  Abstand, ohne Anmeldung (vorhandene Sitzungen der Testbenutzer), Protokoll aller Nicht-GET-Anfragen im
  flüchtigen Scratch-Verzeichnis:
  - 19:29:37 `lo_test_veteran`, Schnellantwort → **Beitrag 27**: Überschrift Ebene 2 „Abschnitt mit Überschrift
    (Test)“, Ebene 3 „Unterabschnitt (Test)“, Inline-Code (`/raid start`, `loot = true`; der Editor speichert ihn als
    `<kbd>`), Tabelle mit Kopfzeile (Klasse/Rolle; Schamane/Heiler, Krieger/Tank), Erwähnung von `lo_test_grunt`
    (über die Vorschlagsliste des Editors, `woltlab-metacode data-name="user"`). Vorher Editor-Vorschau ohne
    Speichern geprüft (19:28:32). Nebeneffekt: vermutlich Erwähnungs-Benachrichtigung an `lo_test_grunt` (nicht
    geprüft).
  - 19:30:31 `lo_test_grunt` → **Beitrag 28** „Synthetische Antwort, wird zur Darstellungsprüfung deaktiviert
    (Test).“; 19:31:12 `lo_test_shaman` → **Beitrag 29** „… in den Papierkorb verschoben (Test).“
  - 19:32:07 `lo_test_officer` deaktiviert Beitrag 28 (Bearbeiten-Menü → „Deaktivieren“, AJAX-POST HTTP 200;
    Gäste sehen ihn nicht); 19:34:10 verschiebt Beitrag 29 in den Papierkorb (Bearbeiten-Menü → „Löschen“, Grund
    „Darstellungsprüfung des Stils (Test)“, AJAX-POST HTTP 200; eingeklappt mit Hinweis, auch für Gäste sichtbar).
  - Je Seitenaufruf sendet der Core zusätzlich einen AJAX-POST (`ajax-proxy`), beim Öffnen des Bearbeiten-Menüs
    einen weiteren; alle HTTP 200, keine WAF-403.

- **Phase 8a-6 (freigegeben 2026-12-08: „zu 1: ja“), Footer-Box Gildenzeile:** `scripts/testenv/create-footer-box.cjs`
  über das ACP-Formular `box-add` (Typ HTML): Name „Loot & Order – Gildenzeile im Footer“, Titel „Gildenzeile“ (nicht
  angezeigt), Inhalt `<p>Loot &amp; Order – World of Warcraft Gilde</p>`, Position `footer`, CSS-Klasse `loFooterGuild`,
  ohne Titelzeile, überall sichtbar. Testinstanz 08:52 UTC (POST HTTP 200, eine Anmeldung, `LO_POST_GAP_MS=20000`),
  ausgeliefert als `data-box-identifier="com.woltlab.wcf.genericBox25"`; lokal Box-ID 18
  (`com.woltlab.wcf.genericBox18`).

- **Avatar-Paket (freigegeben 2026-12-08: „zu 1: ja“), Profilwerte Volk/Klasse** über den Profileditor des Core, je
  Testbenutzer mit dessen eigener Sitzung (je Lauf 4 AJAX-POSTs: Editor öffnen, Speichern, zwei Hintergrundanfragen des
  Core; alle HTTP 200, Abstand 20 s; Benutzer 3 10:38–10:39 UTC, Benutzer 4–6 nacheinander bis 10:49 UTC, Einzelzeiten
  nicht festgehalten):

  | ID | Name | Volk | Klasse | Avatar (Kette) |
  |---:|---|---|---|---|
  | 3 | `lo_test_grunt` | Orc (`orc`) | Krieger (`warrior`) | `orc-warrior.png` (Volk-Klasse) |
  | 4 | `lo_test_officer` | Troll (`troll`) | Schamane (`shaman`) | `troll-shaman.png` (Volk-Klasse) |
  | 5 | `lo_test_veteran` | Tauren (`tauren`) | Magier (`mage`) | `mage.png` (Klasse, kein Bild Tauren-Magier) |
  | 6 | `lo_test_shaman` | Himmelsgeborenen (`skyborne`) | Schamane (`shaman`) | `skyborne-shaman.png` (Volk-Klasse) |

- **Phase 8b (freigegeben 2026-12-07: „eine moderierte Benutzergruppe auf der Testinstanz“), moderierte Gruppe:**
  `scripts/testenv/create-moderated-group.cjs` über das ACP-Formular `user-group-add` (Felder vorher nur lesend
  ausgelesen): Name „Testgruppe Raid (QS)“, Beschreibung „Testgruppe für die Stilprüfung Loot & Order (Phase 8b). Kann
  nach der Abnahme gelöscht werden.“, Typ „Moderierte Benutzergruppe“ (`groupType` 6), Gruppenleiter
  `lo_test_officer`, alle übrigen Felder und Rechte auf den Vorgaben des Formulars. Testinstanz 2026-12-08, eine
  Anmeldung `claude_test`, `LO_POST_GAP_MS=20000`: 12:34:00 Anmeldung, 12:34:19 AJAX-POST (vermutlich
  Namensvorschläge des Leiterfelds), 12:34:39 POST `user-group-add` HTTP 200, Meldung „Der Eintrag wurde gespeichert.“
  → **Gruppe ID 6**. Keine Mitglieder hinzugefügt, keine Bewerbung abgeschickt.

### 5e. Entfernen der Testdaten (Anleitung, noch nicht ausgeführt)

1. Forum-ACP → Foren: Foren 12, 11, 10, 9, 8, 6, 5, 4, 7, 3 löschen (entfernt Themen 1–8, Beiträge 1–29,
   Umfrage 1, Anhang 1 mit den Foren). Einzeln für Phase 8c: als Moderator Beitrag 28 freischalten oder endgültig
   löschen, Beitrag 29 wiederherstellen oder endgültig löschen, Beitrag 27 löschen (Bearbeiten-Menü).
2. ACP → Artikel: Artikel 1 löschen.
3. ACP → Benutzer: Benutzer 3, 4, 5, 6 löschen (entfernt auch die Phase-6-Signatur von Benutzer 5). Die Reaktion
   von `claude_test` auf Beitrag 8 verschwindet mit Forum 9 (Schritt 1); einzeln: Beitrag 8 → Reaktion erneut
   anklicken.
   Konversation 1: Beide Teilnehmer (`lo_test_officer`, `lo_test_veteran`) wählen „Verlassen“; ob der Core sie
   danach löscht bzw. ob das Löschen der Benutzer sie entfernt, ist nicht geprüft. Verwarnung 1: im Profil von
   `lo_test_grunt` (Reiter „Verwarnungen“) über das Aktionsmenü der Zeile; Verhalten beim Löschen von Benutzer 3
   nicht geprüft.
4. Avatar-Paket: Profilwerte der Testbenutzer verschwinden mit dem Löschen der Benutzer (Schritt 3); einzeln im
   Profileditor auf „Keine Angabe“ setzen. Das Paket selbst (Paketliste ID 11) über ACP → Pakete deinstallieren, falls es
   nicht bleiben soll – das löscht die Auswahl **aller** Benutzer (Spalten der Benutzeroptionen) und stellt die
   Initialen des Core wieder her.
5. ACP → Benutzer → Benutzergruppen: Gruppe 6 „Testgruppe Raid (QS)“ löschen (Phase 8b) – laut Rückmeldung 2026-12-08
   („zu 4: ja, kann bleiben. Es ist nur eine Testinstanz“) nicht nötig.
6. ACP → Darstellung → Boxen: Box „Loot & Order – Gildenzeile im Footer“ löschen (8a-6; nur falls die Gildenzeile nicht
   bleiben soll – sie ist Inhalt für den Footer nach Mockup). Falls auf der Testinstanz angelegt: Box „Loot & Order –
   Dein Charakter“ mit `node scripts/testenv/create-character-box.cjs <baseUrl> --revert` entfernen (aktiviert „Angemeldet
   als“ wieder).
7. Schritt 1 „Basis“ (§5c-32): Testthemen 9 und 10 löschen (als Moderator; verschwinden auch mit ihren Foren; Thema 11 seit E9 gelöscht) und
   Benutzer 7 `lo_test_member` und 8 `lo_test_offizier` löschen (ACP → Benutzer). Nur falls die Struktur nicht bleiben
   soll: Forum-ACP → Foren: Foren 30, 31, 29, 32, 17, 24, 20–23, 19, 26–28, 25, 14–16, 13 löschen (Unterforen
   zuerst; Forum 18 und Themenformular 1 sind seit E9 am 2026-12-10 gelöscht, Forum 32 ist der Verweis auf die
   Bewerbungsseite); ACP → Artikel → Kategorien: 4–7, dann 3 löschen; ACP → Benutzergruppen: Gruppe 7 „Offizier“ löschen.
8. ACP → Wartung → Daten aktualisieren (Statistiken, Benutzerzähler) und Cache leeren.

Kontrolle: Paketliste und Stilliste bleiben durch das Entfernen der Testdaten unverändert, sofern Schritt 4 das
Avatar-Paket nicht deinstalliert (das Stilpaket ist davon getrennt, §5c-2 ff.; keine Systemoptionen geändert).

## 6. Arbeitsablauf (Build und Test, umgesetzt in Phase 3, getestet 2026-12-07)

1. Build: `LO_WCF_DIR=/var/www/wsc scripts/build.sh` (oder `--wcf-dir DIR`) → `dist/<paket>_v<version>.tar.gz`
   und `dist/SHA256SUMS`; Zwischenstände in `build/stage/` (beide nicht versioniert). Schritte: SCSS-Partials laut
   `src/scss/order.txt` verketten → `variables.xml` (= `src/style/variables.base.xml` + `individualScss`) →
   `style.xml`/`package.xml` aus Vorlagen und `src/release.conf` → `images.tar` laut `src/style/images.txt` →
   `style.tgz` → `files.tar` (Cinzel + OFL) → `scripts/validate.sh` (XSD, Archivregeln) →
   `scripts/check-contrast.py` → SCSS-Testkompilat (`scripts/compile-scss.php`, scssphp 2.1.0 der angegebenen
   Installation, nur lesend) → Paket. Archive mit festen Zeitstempeln/Eigentümern, `gzip -n`: zwei Läufe ergaben
   dieselbe SHA-256.
2. Installation (lokal): `node scripts/testenv/install-package.cjs dist/<archiv> "<packagename>"`;
   Deinstallation: `node scripts/testenv/uninstall-package.cjs "<packagename>"`. Die ACP-Paketliste zeigt den
   Anzeigenamen (`packagename`), nicht die Kennung. Zugangsdaten wie `acp-login.cjs`.
3. Frontend-Prüfung (Gast, nur lesend): `node scripts/testenv/check-frontend.cjs [baseUrl] [screenshotDir]` –
   4 Seiten × 5 Viewports (1920/1440/1024/768/390), meldet Konsolen-/Seitenfehler, HTTP ≥ 400, externe Requests,
   horizontales Scrollen, berechnete Basis-Styles und geladene Schriften.
4. Update vs. Neuinstallation (Core-Code geprüft und lokal getestet 2026-12-07, 0.1.0 → 0.2.0): Das Paket hat ab
   0.2.0 eine Update-Anweisung (`fromversion="0.*"`, File-PIP + Style-PIP ohne `default`). Der Style-PIP sucht den
   vorhandenen Stil desselben Pakets (`StyleHandler::getStyleByName()`) und importiert in ihn hinein; Stil-ID und
   Standardstil-Wahl bleiben. `StyleEditor::import()` (Z. 669–707) übernimmt beim Update aber **nur**
   `individualScss`, `individualScssDarkMode`, `overrideScss` (eigene Ergänzungen nach dem Trennkommentar bleiben)
   und die Bilder; **alle übrigen Variablen behalten ihren bisherigen Wert**. Lokal nachgewiesen: nach dem Update
   blieb `pageLogo` leer, `hasFavicon` wurde 1, neue Bilder lagen in `images/style-9/`. Folge: Releases, die
   native Variablen ändern (Farben, Logo, Schriftgrößen), brauchen Deinstallation + Neuinstallation (neue Stil-ID)
   oder eine Anpassung im ACP-Stileditor; reine SCSS-/Bildänderungen gehen per Update. Versionshinweise müssen das
   je Release angeben (Phase 9).
5. Willkommensbanner (Phase 4): `node scripts/testenv/create-hero-box.cjs [baseUrl] [seitenkennung,…]` legt über
   das ACP-Formular `box-add` eine HTML-Box an (Position `contentTop`, CSS-Klasse `loHero`, Titel anzeigen, nur auf
   den genannten Seiten, Standard `com.woltlab.wcf.Dashboard`). Inhalt ist synthetischer Testinhalt mit den Klassen
   `loHero__kicker`, `loHero__lead`, `loHero__actions` (`src/scss/_hero.scss`). Legt nichts an, wenn eine Box mit
   gleichem Namen existiert. Entfernen: ACP → Boxen → „Loot & Order – Willkommensbanner (Testinhalt)“ löschen.
6. Unkomprimiertes CSS erfordert `ENABLE_DEBUG_MODE` **und** `ENABLE_DEVELOPER_TOOLS`
   (`StyleCompiler.class.php` Z. 77–78); auf der Testinstanz des Projektverantwortlichen ist nur der Debug-Modus aktiv.
7. Vorschau und gerenderter Kontrast (Phase 5, nur GET; ändern nichts auf der Instanz):
   `node scripts/testenv/preview-css.cjs <baseUrl> build/stage/individual.css <screenshotDir>` injiziert das neu
   gebaute `individualScss` als `<style>` in die ausgelieferten Seiten (Bildpfade auf die aktive Stil-ID
   umgeschrieben, Bilder aus `build/stage/images` per `route.fulfill`) und meldet Seitenfehler, HTTP ≥ 400 und
   horizontales Scrollen. `node scripts/testenv/measure-contrast.cjs <baseUrl> "<selektor>,…" [css]` misst je
   sichtbarem Element mit eigenem Textknoten die Textfarbe gegen die tatsächlich gerenderten Hintergrundpixel
   (Text transparent, Screenshot, 1. Perzentil der Leuchtdichte, auf den Elementrahmen beschnitten); Ausgabe der
   schlechteste Wert je Selektor, Exit 1 unter `LO_MIN_RATIO` (Standard 4,5). Seit Phase 6 werden Farb-Alpha und
   die Deckkraft (`opacity`) des Elements und aller Vorfahren mit dem Pixel darunter verrechnet (vorher ignoriert:
   die Signatur mit Core-Deckkraft 0,6 wurde mit 8,39 statt 3,80 : 1 gemessen). Grenze: Bei Custom Elements wird
   die ganze Box gemessen; enthält sie Bilder (z. B. Reaktions-Emoji), ist der Wert ein Artefakt. Beide: `LO_PAGES="name=/pfad,…"`,
   `LO_VIEWPORTS="1440x900,390x844"`, `LO_LOGIN=1` (eine Anmeldung je Viewport – auf der Testinstanz sparsam).
   Ohne `css`-Argument misst `measure-contrast.cjs` den installierten Stil. Seit Phase 7: `LO_STORAGE_STATE=<datei>`
   (vorhandene Sitzung statt Anmeldung); gemessen wird nur der sichtbare Teil eines Textes – beschnitten auf
   Vorfahren mit `overflow ≠ visible`, die Viewportbreite und den Bereich, in dem `elementFromPoint` das Element
   selbst trifft. Anlass: Bei 390 px meldete das Werkzeug für die Profil-Reiter 1,59 : 1; gemessen war der
   Scroll-Pfeil `.tabMenuOverlayRight` (Farbe 230,222,210) über dem abgeschnittenen Reiter, nicht lesbarer Text
   (nach der Korrektur 8,39 : 1). Gegenprobe alte/neue Fassung auf 4 lokalen Seiten × 1920/390 px, 10 Selektoren: alle
   übrigen Werte identisch. Die Ausgabe nennt je Selektor die Zahl gemessener Textboxen (`n=`), damit stilles
   Auslassen auffällt. Ebenen ohne eigene Darstellung (transparent, ohne Hintergrundbild und eigenen Text; bei
   Treffern außerhalb der eigenen Box zählen nur gezeichnete `::before`/`::after`) gelten nicht als Überdeckung –
   Anlass v0.5.1: Der gestreckte Link `a.recentActivityListItem__link::after` über jedem Eintrag von „Letzte
   Aktivitäten“ ließ alle Beschreibungen ausfallen (`n/a`; danach n=18, 9,53 : 1). Grenze: Überdeckung durch
   Elemente mit `pointer-events: none` wird nicht erkannt.
8. Responsive-Prüfung (Phase 7, nur GET): `node scripts/testenv/check-responsive.cjs [baseUrl] [screenshotDir]`,
   Standard 8 Viewports (2560/1920/1440/1280/1024/768/390/360), `LO_PAGES`, `LO_LOGIN=1` oder
   `LO_STORAGE_STATE`. Je Seite und Viewport: horizontales Scrollen und überstehende Elemente (außer in
   Scroll-/Clip-Containern, fixierten und links versteckten Elementen), Kopf- und Navigationshöhe, Logobreite,
   Rahmenbreite, Seitenleiste neben/unter dem Inhalt, Hintergrund fixiert, Eckornamente (`::before`/`::after` der
   Inhaltsfläche: im Viewport, `pointer-events: none`, Überstand, Motivtiefe ≤ Rahmen + Innenabstand der betroffenen
   Kanten; Motivtiefe = 30 % der Kantenlänge laut Alphakanal minus Überstand), abgeschnittene Texte, kleinste
   Schrift (Befund < 12 px), Ziele in Kopf/Navigation < 24 px (nur berichtet). Exit 1 bei Befund. Als unsichtbar
   gelten auch Elemente mit Deckkraft 0 eines Vorfahren (v0.5.1; Core-Optionsmenü der Konversationsliste). Seit
   v0.6.3 Befund auch für Schaltflächen, die teilweise außerhalb eines Scroll-/Clip-Containers liegen (`display:
   contents` zählt nicht als Container); Anlass: abgeschnittene Interaktionsleiste bei 430 px, die der Overflow-Test
   nicht sah, weil er Scroll-Container ausnimmt. Beobachtung
   2026-12-07 (lokal): Mit `LO_LOGIN=1` scheiterte die 7. Anmeldung eines Laufs („login form still shown“); eine
   einzelne Anmeldung danach gelang. Ursache nicht untersucht; empfohlen ist eine Anmeldung je Lauf über
   `LO_STORAGE_STATE`.
9. Fokusrahmen-Prüfung (Phase 8, nur GET): `node scripts/testenv/check-focus-clip.cjs <baseUrl> [css]`,
   `LO_PAGES`, `LO_VIEWPORTS` (Standard 1440/390), `LO_STORAGE_STATE`, `LO_OPEN_DETAILS=1` (alle `<details>`
   aufklappen). Erzwingt je sichtbarer Schaltfläche `:focus` und `:focus-visible` über das DevTools-Protokoll
   (`CSS.forcePseudoState`), liest die tatsächliche Ausdehnung des Rahmens (`outline-width` + `outline-offset`) und
   meldet Vorfahren mit `overflow ≠ visible`, deren Innenbereich den Rahmen abschneidet (Seiten L/R/T/B in px), sowie
   Schaltflächen ohne Fokusrahmen. Exit 1 bei Befund. Grenze: erfasst nur beim Laden sichtbare Schaltflächen (keine
   Dialoge/Dropdowns). Anlass v0.6.0: Mit programmatischem `focus()` setzt Chromium bei Links kein `:focus-visible`;
   ein Screenshot zeigte deshalb fälschlich keinen Rahmen – erst die Tab-Taste und dieses Werkzeug zeigten die
   tatsächliche Ursache (Core-Container schneiden den Rahmen ab, `implementation-plan.md` Phase 8a).
10. QS-Suite (Phase 8b, nur GET): `node scripts/testenv/qa-suite.cjs <baseUrl> [screenshotDir]` – Seiten ×
   Viewports mit HTTP, Konsole, Netzwerk, Überlauf, axe-core (lokal aus `tests/qa`, einmalig `cd tests/qa && npm ci`)
   und Tastaturfokus; Kontrast-Gegenprüfung mit `axe-incomplete-selectors.cjs` + `measure-contrast.cjs`. Aufruf,
   Umgebungsvariablen, Einordnung und Ergebnisse: `docs/qa-suite.md`.
11. Moderierte Testgruppe (nur mit Freigabe, ein POST): `node scripts/testenv/create-moderated-group.cjs <baseUrl>
   <Name> <Leiter[,…]> [groupType]` – Plugin `com.woltlab.wcf.moderatedUserGroup` (lokal nicht installiert).

Bekannte Abweichung vom Schema: `<instruction type="style" default="true">` – der Style-PIP wertet `default` aus
(`StylePackageInstallationPlugin.class.php` Z. 42, `isset`), `package.xsd` 6.2.9 erlaubt das Attribut nicht.
`validate.sh` prüft deshalb eine Kopie ohne genau dieses Attribut. Format A1 mit `default="true"` war freigegeben und
lokal getestet (Installation setzt den Stil als Standard).

Lokale Instanz nach Phase 3: Testpaket `com.example.lootandorder.a2a5test` deinstalliert (Ordner
`font/lootandorder-a2test/`, `images/style-3/` entfernt); `com.example.lootandorder.style` 0.1.0 installiert
(Paket 5, Stil 5 Standard, `hasDarkMode = 0`); Deinstallation von 0.1.0 einmal getestet (`font/lootandorder/`,
`images/style-4/` entfernt, Stil 1 wieder Standard). `font/families/Inter/` bleibt nach Deinstallation (vom
`FontManager` verwaltet, nicht Teil des Pakets).

Lokale Instanz nach Phase 4 (2026-12-07): Update 0.1.0 → 0.2.0 getestet (Paket 10, Stil 9), danach deinstalliert
und 0.2.0 neu installiert (Paket 11, Stil 10 Standard, `pageLogo`/`pageLogoMobile`/220 × 220 gesetzt,
`hasFavicon = 1`); Box 17 „Loot & Order – Willkommensbanner (Testinhalt)“ auf dem Dashboard.

Lokale Instanz nach Phase 5 (2026-12-07): Update 0.2.0 → 0.3.0 (Paket 11, Stil 10 Standard, Box 17 unverändert).

Lokale Instanz in Phase 6 (2026-12-07): 0.4.0 deinstalliert und neu installiert (Paket 12, Stil 11,
`coverPhotoExtension = jpg`, `images/style-11/coverPhoto.jpg` + vom Core erzeugtes `coverPhoto.webp`);
`check-frontend.cjs` und `check-components.cjs` je 0 Befunde. Danach Update-Pfad: deinstalliert, 0.3.0 (aus Commit
`5396f97` neu gebaut, SHA-256 identisch mit dem ausgelieferten Paket `bd5ba1ec…`) installiert – Titelbild leer –,
Update auf 0.4.0 → `coverPhotoExtension = jpg`, Datei SHA-256 identisch mit `assets/backgrounds/cover-photo.jpg`,
Profil zeigt `images/style-12/coverPhoto.webp`; Update auf 0.4.1 (Paket 13, Stil 12 Standard), danach
`check-frontend.cjs`/`check-components.cjs` je 0 Befunde. Lokale Testdaten: Signatur für den lokalen Benutzer 1
(`TestAdmin` der lokalen Instanz, nicht die Testinstanz). Wartungsmodus lokal kurz aktiviert (Seitenprüfung),
danach zurückgesetzt.

Lokale Instanz in Phase 7 (2026-12-07): Update 0.4.1 → 0.5.0 (Paket 13, Stil 12 Standard, `step=success`).
`check-responsive.cjs` (Dashboard, Mitglieder, Anmeldung, Profil 1; angemeldet über `LO_STORAGE_STATE`) × 8 Viewports:
32/32 ohne Befund; `check-frontend.cjs` und `check-components.cjs` je 0 Befunde. `position: relative` ab 1600 px:
auf 9 lokalen Seiten beziehen sich nur zwei visuell versteckte Radio-Buttons der Einstellungen (`left: -3000px`,
`opacity: 0`) neu auf die Fläche; senkrechte Lage gleich (y = 1065 bei 1440 und 1920 px), weiter außerhalb des
Viewports. Screenshots `tests/screenshots/phase7-v0.5.0/`.
Update 0.5.0 → 0.5.1 (2026-12-07, Paket 13, Stil 12): `check-responsive.cjs` (Dashboard, Mitglieder, Anmeldung,
Profil 1, Einstellungen, Artikel) × 8 Viewports 48/48 ohne Befund, `check-frontend.cjs`/`check-components.cjs` je 0.
Vorher waren Apache und MariaDB der lokalen Instanz nicht gestartet (Container neu gestartet); mit `service mariadb
start` und `service apache2 start` wieder gestartet. Screenshots `tests/screenshots/phase7-v0.5.1/`.
Updates 0.5.1 → 0.6.0 → 0.6.1 → 0.6.2 → 0.6.3 (2026-12-07, Paket 13, Stil 12, je `step=success`): auf 0.6.0 und 0.6.3
`check-responsive.cjs` (Dashboard, Mitglieder, Anmeldung, Profil 1, Einstellungen, Artikel) × 8 Viewports 48/48,
`check-frontend.cjs`/`check-components.cjs` je 0 (0.6.0, 0.6.2, 0.6.3); `check-focus-clip.cjs` auf 0.6.2 und 0.6.3 (7 Seiten
inkl. Suche, 1440/390 px) 39 Schaltflächen, 0 abgeschnitten. Apache und MariaDB waren nach einem Container-Neustart
erneut gestoppt und wurden mit `service` gestartet. Screenshots `tests/screenshots/phase8-v0.6.0/`.

Korrektur `scripts/validate.sh` (Phase 6): Die Prüfung „referenziertes Bild in `images.tar`“ nutzte
`tar -tf | grep -q` unter `pipefail`; `grep -q` beendet sich beim ersten Treffer, `tar` erhält SIGPIPE (141), und
die Prüfung schlug zeitabhängig fehl, obwohl die Datei vorhanden war (aufgetreten beim Neubau von 0.3.0). Die Liste
wird jetzt einmal eingelesen. Neue Prüfung: in `style.xml` genanntes `<coverPhoto>` muss neben `style.xml` liegen,
PNG/JPEG/GIF sein und ≥ 500 × 200 px messen.

## 7. Offene Punkte

- (erledigt 2026-12-07) Zusatzpakete: Zielseite hat dieselben fünf Pakete (§5c)
- (erledigt 2026-12-07) WAF: Plesk-Standard bleibt, Schreibzugriffe ≥ 20 s Abstand (§5c)
- (erledigt 2026-12-07) Debug-Modus der Testinstanz aktiviert; Entwicklerwerkzeuge (für unkomprimiertes CSS) nicht
  freigegeben – bei Bedarf gesondert anfragen
- (erledigt 2026-12-07) A2-Rest: Cinzel unter Apache (lokal) und nginx (Testinstanz) mit `font/woff2` ausgeliefert
- Testdaten bei Projektende oder auf Wunsch nach §5e entfernen
- Testblog 1 „(Test) Stilprüfung Blog“ mit Artikeln 1 und 2 (2026-12-27, Sichtbarkeit „Nur ich“, Gast HTTP 403) auf der Testinstanz
