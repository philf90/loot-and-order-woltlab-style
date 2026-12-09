# Installation, Update und Deinstallation (Phase 9)

Stand: 2026-12-09, Stil **0.6.36**. Alle Angaben unten sind in einer frisch installierten WoltLab Suite 6.2.9 getestet
(lokal, `development-environment.md` §5c-26), sofern nicht ausdrücklich „nicht getestet“ dasteht. Menünamen sind die
deutschen Bezeichnungen des Core (`language/1_wcf.acp.menu.php`), dazu die ACP-Adresse.

## 1. Voraussetzungen

- WoltLab Suite Core **6.2.9** oder neuer innerhalb von 6.x (`package.xml`: `requiredpackage minversion="6.2.9"`,
  ausgeschlossen ab `7.0.0 Alpha 1`). Weitere Pakete sind nicht nötig.
- PHP-Uploadgrenze größer als das Archiv: Das Paket hat 2 154 247 Byte. Eine Grenze von 2 MB reicht **nicht**
  (Testinstanz 2026-12-07: Ablehnung „größer als das PHP-Limit upload_max_filesize und/oder post_max_size“ schon bei
  2 147 426 Byte). Die Testinstanz und laut Projektverantwortlichem auch die Zielseite haben 16M.
- Benutzer mit dem Recht, Pakete zu installieren.

## 2. Artefakte und Prüfsummen

`scripts/build.sh` erzeugt reproduzierbar (feste Zeitstempel, sortierte Einträge, `gzip -n`; zweimal gebaut, gleich):

| Datei | Inhalt | Verwendung |
|---|---|---|
| `de.pf90.lootandorder.style_v0.6.36.tar.gz` | Paket: `package.xml`, `files.tar` (Cinzel + OFL-Lizenz → `font/lootandorder/`), `style.tgz` | **empfohlen** – Installation und Update |
| `de.pf90.lootandorder.style_v0.6.36_import.tgz` | nur Stilarchiv (`style.xml`, `variables.xml`, `images.tar`, `coverPhoto.jpg`), **ohne Cinzel** | Notlösung ohne Paketverwaltung (§6) |
| `SHA256SUMS` | Prüfsummen beider Dateien | `sha256sum -c SHA256SUMS` |

Prüfsummen 0.6.36: Paket `b99fe6b2a67e1c8b8e7f964e3cdc26cddb2e21d8e67b3931da7d1bc02f8500e9`, Importarchiv
`c201cbde4e0dbea70b6b320aa588771175fba57fda0260a69eca6bacc4b24ff7`.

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
eigenes Paket und wird nach dem Release überarbeitet.

## 4. Update (Paket)

1. Neue Paketdatei wie in §3 hochladen; der Core zeigt die Aktualisierung von der installierten Version an
   (`instructions type="update" fromversion="0.*"`).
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
