# Installation, Update und Deinstallation

Stand: 2026-12-10, Stil **1.0.2** (Versionshinweise `docs/release-notes.md`; gegenüber 1.0.1 nur das Symbol der
Verweis-Foren, gegenüber 1.0.0 zusätzlich die Darstellung der Paket-Avatare und der Update-Weg aus 1.x). Alle Angaben unten sind in einer
frisch installierten WoltLab Suite 6.2.9 getestet (lokal; 0.6.36 in `development-environment.md` §5c-26, 1.0.0 in
§5c-27, 1.0.1 als Update lokal in §5c-28, 1.0.2 als Update lokal in §5c-33), sofern nicht ausdrücklich „nicht getestet“ dasteht. Menünamen sind die
deutschen Bezeichnungen des Core (`language/1_wcf.acp.menu.php`), dazu die ACP-Adresse.

## 1. Voraussetzungen

- WoltLab Suite Core **6.2.9** oder neuer innerhalb von 6.x (`package.xml`: `requiredpackage minversion="6.2.9"`,
  ausgeschlossen ab `7.0.0 Alpha 1`). Weitere Pakete sind nicht nötig.
- PHP-Uploadgrenze größer als das Archiv: Das Paket 1.0.2 hat 2 154 390 Byte (1.0.1: 2 154 243). Eine Grenze von 2 MB reicht **nicht**
  (Testinstanz 2026-12-07: Ablehnung „größer als das PHP-Limit upload_max_filesize und/oder post_max_size“ schon bei
  2 147 426 Byte). Die Testinstanz und laut Projektverantwortlichem auch die Zielseite haben 16M.
- Benutzer mit dem Recht, Pakete zu installieren.

## 2. Artefakte und Prüfsummen

**Fertige Pakete liegen im Repository** unter `releases/style/<version>/` und `releases/avatars/<version>/`, jeweils
mit `SHA256SUMS`; GitHub Actions baut und legt sie nach jedem Merge in `main` ab (`docs/ci.md`), ein eigener Build ist
nicht nötig. Prüfen nach dem Herunterladen: im Versionsordner `sha256sum -c SHA256SUMS`.

`scripts/build.sh` erzeugt reproduzierbar (feste Zeitstempel, sortierte Einträge, `gzip -n`; zweimal gebaut, gleich):

| Datei | Inhalt | Verwendung |
|---|---|---|
| `de.pf90.lootandorder.style_v1.0.2.tar.gz` | Paket: `package.xml`, `files.tar` (Cinzel + OFL-Lizenz → `font/lootandorder/`), `style.tgz` | **empfohlen** – Installation und Update |
| `de.pf90.lootandorder.style_v1.0.2_import.tgz` | nur Stilarchiv (`style.xml`, `variables.xml`, `images.tar`, `coverPhoto.jpg`), **ohne Cinzel** | Notlösung ohne Paketverwaltung (§6) |
| `SHA256SUMS` | Prüfsummen beider Dateien | `sha256sum -c SHA256SUMS` |

Prüfsummen 1.0.2: Paket `ddc5f60f07578f0309b7211747e79a0e41138a11fd2d51af51fefd4a5d4a069c` (2 154 390 Byte),
Importarchiv `077523604212f545561ef33d9ad3b81927161734d68b43eb4ba3b71da077e8a5` (2 102 336 Byte).
Prüfsummen 1.0.1: Paket `5727fbaa927b5d0265549018ae76843c4228a66d49bf196ee140a515d46b90d3` (2 154 243 Byte),
Importarchiv `d03ba7115adbd57e56cd67e86d45f258bf8b6cd8cbfb6fedd75240d9c4ec19d9` (2 102 201 Byte).
Prüfsummen 1.0.0: Paket `76cb157307fa75774bbcdf3cda8079be664a2b28209378a4d68cde07a5ca9aac` (2 154 225 Byte),
Importarchiv `fca230a154ee9d161d837f49b8b32c86a0ba7633430c40ee024bc6cc2f4b8484` (2 102 277 Byte).

## 3. Installation (Paket)

1. ACP → **Paket installieren** (`acp/index.php?package-start-install/`) → Paketdatei hochladen → bestätigen.
   Gleichwertig: ACP → **Stil importieren** (`acp/index.php?style-import/`) mit derselben Paketdatei – der Core erkennt
   das Paket und leitet zur Paketinstallation weiter (`StyleImportForm`, getestet bis zur Bestätigungsseite).
2. Ergebnis: Stil „Loot & Order – Horde Edition“ ist installiert und wird **sofort Standardstil**
   (`instruction type="style" default="true"`). Benutzer ohne eigene Stilwahl sehen ihn sofort; wer vorher nur testen
   will, installiert zuerst auf einer Testinstanz.
3. Geprüft nach der Installation: alle 156 Variablen und das `individualScss` stehen unverändert in der Datenbank,
   25 Dateien unter `images/style-<ID>/` (23 aus `images.tar`, dazu das Titelbild als `coverPhoto.jpg`/`.webp`), Cinzel unter `font/lootandorder/` (HTTP 200), QS-Suite 40 Läufe 0 Befunde.

Nicht im Paket (bewusst, der Stil kommt ohne Templates aus und funktioniert ohne sie): Willkommensbanner,
Box „Dein Charakter“, Gildenzeile im Footer. Vorlagen und Anlage: `content/README.md` und die Skripte
`scripts/testenv/create-hero-box.cjs`, `create-character-box.cjs`, `create-footer-box.cjs`; danach im ACP unter
**Boxen** frei bearbeitbar. Das Avatar-Paket (`de.pf90.lootandorder.avatars`, `docs/avatar-package.md`) ist ein
eigenes Paket; ab Avatar-Paket 1.0.0 gehört Stil 1.0.1 oder neuer dazu (beide zusammen aktualisieren).

**Nach der Installation des Avatar-Pakets auf der Zielseite einmal prüfen** (Entscheidung 2026-12-09: „Belassen, auf
der Zielseite prüfen“; ab Avatar-Paket 1.1.0 angepasst): Im eigenen Profil „Profil bearbeiten“ öffnen. Erwartet: ohne
Volk ist „Klasse“ ausgeblendet; nach Wahl eines Volks enthält „Klasse“ nur „Keine Angabe“ und die Klassen dieses Volks
(z. B. Orc: Jäger, Magier, Schurke, Schamane, Hexenmeister, Krieger – kein Druide); Speichern einer angebotenen
Kombination geht durch. Mit Avatar-Paket 1.0.0 kam auf der Testinstanz beim Speichern einer unerlaubten Kombination
eine Fehlerseite der Server-Firewall (HTTP 403, Plesk-WAF; Ursache nicht geklärt, `docs/avatar-package.md`); ab 1.1.0
ist diese Kombination über das Formular nicht mehr wählbar. Erscheint die Fehlerseite trotzdem, zeigt das
WAF-Protokoll in Plesk die auslösende Regel.

## 4. Update (Paket)

1. Neue Paketdatei wie in §3 hochladen; der Core zeigt die Aktualisierung von der installierten Version an
   (`instructions type="update" fromversion="0.*"` und ab 1.0.1 `fromversion="1.*"`).
2. Stil-ID, Standardstil-Wahl und Benutzerzuordnungen bleiben erhalten.
3. **Wichtig – Core-Verhalten:** Beim Update übernimmt `StyleEditor::import()` nur `individualScss`,
   `individualScssDarkMode`, `overrideScss` und die Bilder; **alle anderen Stilvariablen behalten ihren bisherigen
   Wert** (`development-environment.md` §6 Punkt 4, lokal nachgewiesen 2026-12-07). Ändert ein Release native
   Variablen (Farben, Logo, Schriftgrößen), steht das in den Versionshinweisen; dann Deinstallation und
   Neuinstallation (neue Stil-ID) oder die Werte im Stileditor anpassen.
4. Getestet 2026-12-09: 0.6.32 → 0.6.36 in frischer Instanz – `individualScss` danach identisch mit 0.6.36, Bilder
   byte-gleich, Stil-ID und Standard unverändert, QS-Suite 40 Läufe 0 Befunde. Zwischen 0.6.32 und 0.6.36 hat sich
   keine native Variable geändert (Vergleich der `variables.xml`: nur `individualScss` verschieden); ein per Update
   gepflegter Stand ab 0.6.32 entspricht daher einer Neuinstallation von 0.6.36.
5. Getestet 2026-12-09: 0.6.36 → 1.0.0 lokal (Paket 18) und auf der Testinstanz (Paket 14, Stil-ID 4) – `step=success`,
   Stil-ID und Standard unverändert, Cinzel mit `?v=1.0.0` HTTP 200. Inhaltlich unterscheidet sich 1.0.0 von 0.6.36 nur
   in Version und Datum (`package.xml`, `style.xml`, `$lo-version` als Cache-Parameter der Schrift); Bilder, Schrift
   und alle Variablen sind gleich. Ein Update von 0.6.32–0.6.36 auf 1.0.0 entspricht daher einer Neuinstallation.
6. Bis 1.0.0 gab es nur die Anweisung für `fromversion="0.*"`; 1.0.1 ergänzt `fromversion="1.*"` (Core:
   `Package::checkFromversion()` wandelt `*` in einen regulären Ausdruck, `1.*` trifft 1.0.0; mehrere Update-Anweisungen
   je `fromversion` sind zulässig, `PackageArchive::getUpdateInstructionsFor()`). Getestet 2026-12-09: 1.0.0 → 1.0.1
   lokal (Paket 18), `step=success`, keine Seitenfehler, QS-Suite 40 Läufe 0 Befunde. Ohne passende Anweisung lehnt der Core das Update mit
   `NO_UPDATE_PATH` ab (`PackageValidationArchive.class.php` Z. 240–246). `fromversion="*"` allein ist nicht zulässig
   (wird übergangen, im Debug-Modus `FROMVERSION_CONTAINS_ONLY_WILDCARD`, `PackageArchive.class.php` Z. 529–535).
7. **Avatar-Paket** (`de.pf90.lootandorder.avatars`, eigenes Paket): Update aus `0.*` und ab 1.1.0 aus `1.*`.
   Getestet 2026-12-09 lokal: 1.0.0 → 1.1.0 (`step=success`, Optionstyp der Klasse danach `lootAndOrderClass`, Werte
   unverändert); Einzelheiten `docs/avatar-package.md`, Abschnitt „1.1.0 (lokal)“.
8. Versionen bis 0.6.31 trugen die vorläufige Kennung `com.example.lootandorder.style` und werden **nicht** per
   Update übernommen (andere Paketkennung): alte Kennung deinstallieren, dann die aktuelle Version installieren
   (`development-environment.md` §5c-22).

## 5. Deinstallation (Paket)

ACP → **Pakete** (`acp/index.php?package-list/`) → „Loot & Order – Horde Edition“ → **Deinstallieren**.
Getestet (nach Neuinstallation und nach Update): Stil, Variablenwerte, `images/style-<ID>/` und `font/lootandorder/`
werden entfernt, keine Dateien bleiben im Paket-Dateiprotokoll; der Core-Stil wird wieder Standard, Frontend HTTP 200.
Nicht getestet: Benutzer, die den Stil ausdrücklich gewählt hatten (in der Testinstanz hatte niemand eine eigene Wahl).
Mit dem Stil angelegte Boxen (§3) bleiben bestehen und müssen bei Bedarf unter **Boxen** gelöscht werden.

## 6. Eigenständiger Stilimport (ohne Paket)

Für Instanzen, auf denen keine Pakete installiert werden dürfen. ACP → **Stil importieren** → `…_import.tgz`.

- Ohne Cinzel: Überschriften fallen auf `Georgia, "Times New Roman", serif` zurück; es wird keine Schriftdatei
  angefragt (getestet: 0 Requests auf `font/lootandorder/`). Sonst gleicher Stil (CSS-Unterschied nur `@font-face`
  und Preload, im Build geprüft).
- Wird **nicht** automatisch Standard (im ACP unter **Stile** als Standard festlegen).
- Kein Update-Weg über die Paketverwaltung; ein erneuter Import desselben Archivs ist **nicht getestet**.
- Löschen unter **Stile**; der Core lehnt das Löschen ab, solange der Stil Standard ist (getestet:
  `assertion_failed`), danach werden Stil, Variablen und Bilder entfernt (getestet).
- Getestet 2026-12-09: Import ohne Fehler, QS-Suite 40 Läufe 0 Befunde.

## 7. Bekannte Core-Eigenheiten

- Farbschema-Umschalter in den Benutzereinstellungen bleibt sichtbar, hat aber keine Wirkung (Stil ohne Dunkelmodus,
  A5 in `implementation-plan.md`).
- Der Core lädt das große und das mobile Logo (zwei `<img>` in `pageHeaderLogo.tpl`), `qa-suite.md` §Performance.
- Mit eingeschaltetem Debug-Modus liefert der Core JavaScript einzeln aus (110–158 Dateien statt 5); für die
  Zielseite Debug-Modus aus lassen.

## Regelmäßiger Aufruf der Hintergrundaufgaben (Plesk)

WoltLab führt Cronjobs nur aus, wenn jemand die Seite aufruft. Ein Aufruf durch den Server schließt die Lücken ohne Besucher.

- Plesk: Websites & Domains → Geplante Aufgaben → Aufgabe hinzufügen; Typ „URL abrufen“, `https://lootandorder.de/cronjob-perform/`,
  alle 10 Minuten (`*/10 * * * *`). Menünamen laut Plesk-Dokumentation, nicht in der Oberfläche des Hosters geprüft.
- Adresse: Die Zielseite nennt sie selbst im Quelltext (`executeCronjobs`, gelesen 2026-12-27). Kein Kennwort nötig; es ist derselbe Aufruf, den
  sonst der Browser eines Besuchers auslöst.
- Lokal gemessen am 2026-12-27 (Core 6.2.9, `index.php?cronjob-perform/`, ohne Cookies, ein fälliger Core-Cronjob): dreimal HTTP 204 mit
  0 Bytes; der erste Aufruf führte den Cronjob aus, die beiden folgenden nichts; Zahl der Sitzungen unverändert (41).
- Zwei gleichzeitige Aufrufe führen einen Cronjob nicht doppelt aus (`CronjobScheduler::loadCronjobs()`: Sperre, Zustand `PENDING`).
- Im Wartungsmodus wirkt der Aufruf nicht (`CheckForOfflineMode`, gelesen).
- Plesk wertet die leere Antwort 204 als Erfolg (Bildschirmfoto des Inhabers, 2026-12-27, „erfolgreich in 0 Sekunden abgeschlossen“).
- Eingerichtet vom Inhaber am 2026-12-27. Cronjob-Protokoll der Zielseite, nur gelesen: Handstarts 08:34:41 und 08:36:11, erster
  automatischer Lauf 08:40:01 (7 Aufgaben), 0 Fehler in den letzten 120 Einträgen.
- **Erste Nacht geprüft am 2026-12-28 um 07:30 Uhr** (ACP „Protokoll → Cronjobs“, Konto `lao_bot`, nur GET, eigene Cronjob-Aufrufe blockiert; deutsche
  Zeit). 928 Einträge von 27.12. 20:00 bis 28.12. 07:30, laufende Nummern lückenlos, **alle erfolgreich**:

  | Prüfung | Ergebnis |
  |---|---|
  | Läufe zur vollen 10. Minute | 70 von 70, je 1 bis 2 s nach der vollen Minute; dazu 7 Läufe durch Seitenaufrufe (21:55 bis 23:12) |
  | Größte Lücke zwischen zwei Läufen | 10 min 1 s (Nacht davor: Gildenabgleich 22:39 bis 08:04, rund 9½ Stunden) |
  | Gildenabgleich | 12-mal, größte Lücke 1 h 8 min |
  | Charakterdaten, Bewerbungen | je 11-mal, größte Lücke 1 h |
  | Armory, Rezepte | je 47-mal, größte Lücke 20 min (Ausdruck `*/15`, Aufruf alle 10 Minuten) |
  | Talentbäume (seit Roster 0.27.2, erster Lauf 22:00) | 39-mal, größte Lücke 20 min |
  | Raid-Aufräumen (täglich, `57 9 * * *`) | nicht in der Nacht fällig; zuletzt 27.12. 10:00:01, nächster Termin 28.12. 09:57 |
  | Fehlerprotokoll | keine neue Datei nach `2026-12-24.txt` |
