# Lizenzinformationen

Stand: 2026-12-07. Nur Bestandteile, die im Paket ausgeliefert oder zur Laufzeit geladen werden.

## Schriften

| Schrift | Datei im Repository / Paket | Quelle | Version | Lizenz | SHA-256 |
|---|---|---|---|---|---|
| **Cinzel** (Natanael Gama, „Copyright 2020 The Cinzel Project Authors (https://github.com/NDISCOVER/Cinzel)“) | `assets/fonts/cinzel-wght.woff2` → Paket `files.tar` → `WCF_DIR/font/lootandorder/cinzel-wght.woff2` | offizieller WoltLab-Font-Mirror `https://fonts.woltlab.com/Cinzel/Cinzel%5Bwght%5D.woff2` (Manifest `https://fonts.woltlab.com/Cinzel/manifest.json`), abgerufen 2026-12-07 | name-Tabelle: „Version 2.000“; variable Achse `wght` 400–900; 548 Glyphen, inkl. ÄÖÜäöüß€–„“… | SIL Open Font License 1.1, kein Reserved Font Name angegeben | `9368832db476d492f8218aefbca053dfabeb0877af208875bff0cd78b2c714ab` (47 888 Byte) |
| Cinzel – Lizenztext | `assets/fonts/LICENSE-Cinzel-OFL.txt` → Paket → `WCF_DIR/font/lootandorder/LICENSE-Cinzel-OFL.txt` | Feld `license_text` des obigen Manifests (unverändert) | – | OFL 1.1 | `f2b3029aba64c378bf0963b62945eee15e564fe4330b934c8f2eb058282b5e83` |
| **Inter** (Rasmus Andersson) | nicht im Repository/Paket | lädt WoltLab beim Stilimport selbst über `wcfFontFamilyGoogle = Inter` vom Mirror `fonts.woltlab.com` nach `font/families/Inter/` (`StyleEditor::import()`, `FontManager::downloadFamily()`) und liefert sie danach lokal aus | lt. Manifest | SIL OFL 1.1 (lt. Manifest) | – |

Umbenennung der Cinzel-Datei (`Cinzel[wght].woff2` → `cinzel-wght.woff2`) betrifft nur den Dateinamen; der
Schriftname bleibt „Cinzel“, die Datei ist unverändert (gleiche Prüfsumme wie der Download). OFL-Bedingung 2
(Copyright-Hinweis und Lizenz bei Weitergabe) ist durch die mitgelieferte Lizenzdatei erfüllt.

## Bilder

Herkunft, Größen und Prüfsummen der Bild-Assets: `docs/asset-manifest.md`, `SHA256SUMS`. Rechteprüfung zu
Fan-Art/Marken vor öffentlicher Bereitstellung ist offen (V8, `docs/technical-analysis.md`).
Die in Phase 4 erzeugten Ableitungen (Mobil-Logo 160 px, Favicon-Größen) sind reine Skalierungen vorhandener
Assets und teilen deren Rechtestatus; Liste und Prüfsummen in `docs/asset-manifest.md` (Abschnitt „Technische
Ableitungen“). Die Phase-5-Ableitung `parchment-light.webp` ist eine farblich aufgehellte Fassung von
`assets/textures/parchment.webp` und teilt deren Rechtestatus. Das Phase-6-Titelbild `cover-photo.jpg` ist
`assets/backgrounds/hero-background.webp` in anderem Dateiformat und teilt dessen Rechtestatus (Fan-Art-Prüfung V8
gilt entsprechend). Die Phase-7-Ableitungen `header-background-md.webp` (verkleinert) und `corner-top-right-160.webp`/
`corner-top-left-160.webp` (zugeschnitten, skaliert, gespiegelt) teilen den Rechtestatus ihrer Quellen
`header-background.webp` bzw. `corner-top-right.webp`. Das Original-Gildenlogo (`reference/guild-logo-original.webp`) wird nicht verwendet oder verändert.

**Teaser-Bilder der Raid-Guides (2026-12-15):** `content/articles/raids/teaser/*-teaser.jpg` sind Ausschnitte aus
drei Bildern, die der Inhaber mit ChatGPT erzeugt und am 2026-12-15 zur Verwendung für die Raid-Guides bereitgestellt
hat (Auftrag „… abrufen und für Befund 2 nutzen“). Sie sind kein Paketinhalt, sondern Inhalt der Artikel auf den
Instanzen. Herkunft, Prüfsummen und Zuschnitt: `content/articles/raids/README.md`, Abschnitt „Teaser-Bilder“. Die
Bilder zeigen Horde-Banner (Marke von Blizzard) wie die übrigen Grafiken der Horde Edition; für sie gilt die offene
Fan-Art-/Markenprüfung V8 entsprechend. Der Schriftzug „Loot & Order“ der Originale ist nicht das Gildenlogo und ist im
Ausschnitt nicht enthalten.

**Teaser-Bilder, zweite Fassung (2026-12-15):** Seit 06:14 UTC ersetzen drei neue Bilder des Inhabers die erste
Fassung (Auftrag „Hier sind 3 neue teaser Bilder. Bitte die alten ersetzen …“). Auch sie sind mit ChatGPT erzeugt und
kein Paketinhalt. Sie werden unbeschnitten verwendet und enthalten den Raid-Namen und einen Schriftzug
„Loot & Order“ mit Wappen. Der Schriftzug ist eine Bilderzeugung, nicht das Gildenlogo des Stils; das Logo selbst
bleibt unverändert. Die Bilder zeigen Szenen aus World of Warcraft; V8 gilt entsprechend. Herkunft und Prüfsummen:
`content/articles/raids/README.md`, Abschnitt „Zweite Fassung“.

**Teaser-Bilder, dritte Fassung (2026-12-15):** Seit 07:17 UTC (Testinstanz) bzw. 07:21 UTC (Zielseite) ersetzen
überarbeitete Bilder des Inhabers die zweite Fassung: gleiche Szenen, Schriftzug tiefer gesetzt. Herkunft, Rechtelage
und Hinweise wie bei der zweiten Fassung. Prüfsummen: `content/articles/raids/README.md`, Abschnitt „Dritte Fassung“.

**Rollen-Symbole (Roster 0.9.0, 2026-12-11):** `assets/icons/roles/{tank,healer,dps}-{16x16,32x32,48x48,64x64}.png`,
vom Inhaber „selbst erstellt“ (Aussage vom 2026-12-11) und mit Commit `bf72c2d` hochgeladen. Die Größen 32 und 64 px
liegen byte-gleich im Roster-Paket (`images/lootandorder/roles/`, `dps` als `damage`) und gelten nach LICENSE Teil 2
(„alle daraus erzeugten Bilder in den Paketen“); der `<license>`-Text des Roster-Pakets nennt das seit 0.9.0. Die
Klassen- und Volks-Symbole (ab Roster 0.8.4) sind Spieldateien von Blizzard; das Paket enthält sie nicht, sondern holt
sie zur Laufzeit von Blizzard und liefert sie aus dem eigenen Forum aus (`docs/blizzard-api-forever.md` Abschnitt 6).

**Bilder der Ruhmeshalle (Roster 0.29.1, 2026-12-28):** acht verkleinerte Trophäenbilder des Inhabers (`assets/trophies/`) liegen im Roster-Paket
(`images/lootandorder/statistics/`, Zuordnung in `docs/asset-manifest.md`) und gelten nach LICENSE Teil 2; der `<license>`-Text des Pakets nennt sie.

## Übernommene Farbwerte

Die Farben der Syntaxhervorhebung in Codeblöcken (`src/scss/_messages.scss`, 8 Hex-Werte) entsprechen den Werten,
die WoltLab Suite Core 6.2.9 im eigenen CSS für das dunkle Farbschema ausliefert (`html[data-color-scheme=dark]
.prism-token…`, gelesen aus dem kompilierten Stil der Testinstanz). Es wird kein Code übernommen, nur Farbwerte;
Core-Lizenz: LGPL-2.1-or-later.

## Nur zur Build-Zeit verwendet (nicht im Repository, nicht im Paket)

| Bestandteil | Verwendung | Lizenz |
|---|---|---|
| WoltLab-XSDs `types.xsd`, `style.xsd`, `styleVariables.xsd`, `package.xsd` aus `github.com/WoltLab/WCF`, Commit `a0c961b3c1613fa115f10e6560cf8e457e707b78` (Tag 6.2.9) | XML-Validierung in `scripts/validate.sh` (SHA-256 gepinnt, Cache in `build/xsd/`) | LGPL-2.1-or-later (WoltLab Suite Core) |
| scssphp 2.1.0 und Core-Mixins einer lokalen WoltLab-Suite-6.2.9-Installation | SCSS-Testkompilat in `scripts/compile-scss.php` (nur lesend) | scssphp: MIT; Core: LGPL-2.1-or-later |
| axe-core 4.14.1 (© 2015–2026 Deque Systems, Inc.), npm-Paket `axe-core`; im Repository nur `tests/qa/package.json` und `package-lock.json` (Version und Integritätsprüfsumme gepinnt), die Bibliothek selbst liegt nach `npm ci` in `tests/qa/node_modules/` (per `.gitignore` ausgeschlossen) | QS-Suite (`docs/qa-suite.md`): wird zur Testzeit lokal in die geprüften Seiten eingespielt, nicht verteilt | MPL-2.0 (Lizenztext im npm-Paket, `LICENSE`) |

## Eigener Code und Stil

**Entschieden 2026-12-08** (Projektverantwortlicher: „zu 2: mir gehört pf90.de. Ich gehe mit der Empfehlung. / zu 3:
ich gehe mit deiner Empfehlung“): Paketkennung Variante A, Lizenz getrennt nach Bestandteil (Tabellen unten).

Umgesetzt ab Stil 0.6.32 / Avatar-Paket 0.1.4:

| Stelle | Inhalt |
|---|---|
| `LICENSE` (Repository) | Teil 1 MIT für Code (`src/`, `scripts/`, `content/`, `packages/avatars/` ohne Bilder, Tests, Doku), Teil 2 Grafiken „alle Rechte vorbehalten“ mit Hinweis auf Blizzard-Marken, Teil 3 Cinzel unter OFL 1.1, Teil 4 Hinweis, dass der WoltLab-Core (LGPL) nicht beiliegt |
| `src/package/package.xml.in`, `packages/avatars/package.xml.in` | `<license>` (deutsch) und `<license language="en">`; der Core speichert den Text nur (keine Zustimmungsabfrage bei der Installation) |
| `src/style/style.xml.in` | `<copyright>© 2026 Loot & Order – Horde Edition (pf90.de)</copyright>`, `<license>Code: MIT; Grafiken: alle Rechte vorbehalten (nur Loot & Order)</license>` |
| `src/release.conf`, `packages/avatars/release.conf` | `LO_PACKAGE=de.pf90.lootandorder.style`, `AV_PACKAGE=de.pf90.lootandorder.avatars` |

Wechsel auf der Testinstanz: Ablauf und lokal gemessene Folgen in `development-environment.md` §5c-22.

### Vorschläge zu Lizenz und Paketkennung (2026-12-08, entschieden: Variante A, Lizenz nach Empfehlung)

Erstellt auf Wunsch des Projektverantwortlichen („erstelle Vorschläge, wie das Paket am besten heißen soll und welche
Lizenz genutzt werden soll“). Keine Rechtsberatung.

Paketkennung (Feld `name` in `package.xml`; Core 6.2.9 `Package::isValidPackageName()`: mindestens drei durch Punkte
getrennte Teile aus `[a-zA-Z0-9_-]`, 3–191 Zeichen; WoltLab selbst nutzt umgekehrte Domains, z. B. `com.woltlab.wcf`):

| Variante | Stil | Avatar-Paket | Voraussetzung |
|---|---|---|---|
| A (empfohlen) | `de.pf90.lootandorder.style` | `de.pf90.lootandorder.avatars` | Domain `pf90.de` gehört dem Projektverantwortlichen (bisher nur als Host der Testinstanz belegt) |
| B | `<gildendomain>.lootandorder.style` | `<gildendomain>.lootandorder.avatars` | eigene Domain der Gilde |
| C | `com.github.philf90.lootandorder.style` | `com.github.philf90.lootandorder.avatars` | ohne eigene Domain; an das GitHub-Konto gebunden |

Die Kennung ist für WoltLab die Identität des Pakets: Eine geänderte Kennung ist ein neues Paket. Wechsel daher vor
dem Einsatz auf der Zielseite; auf der Testinstanz alte Pakete deinstallieren und neu installieren (Profilfelder Volk/
Klasse des Avatar-Pakets vorher lokal auf Datenverlust prüfen). Anzeigenamen können bleiben („Loot & Order – Horde
Edition“, „Loot & Order – Avatare nach Volk und Klasse“).

Lizenz – Empfehlung: getrennt nach Bestandteil.

| Bestandteil | Vorschlag | Begründung |
|---|---|---|
| Eigener Code (SCSS, Variablen, Skripte, `content/`-Vorlagen) | MIT (`SPDX: MIT`) | kurz, erlaubt Weitergabe und Anpassung, nur Hinweis auf Urheber und Lizenz nötig; verträglich mit der LGPL des Core (es wird kein Core-Code gebündelt) |
| Grafiken (Logo-Ableitungen, Hintergründe, Rahmen, Avatare) | „Alle Rechte vorbehalten – Nutzung nur für Loot & Order“ | enthalten das Horde-Emblem und Warcraft-Motive (Marken bzw. geschützte Gestaltungen von Blizzard, §10 `technical-analysis.md`, V8): dafür kann das Projekt keine offene Lizenz erteilen; KI-erzeugte Bilder sind urheberrechtlich zudem unsicher |
| Cinzel | SIL OFL 1.1 (bleibt) | Lizenzdatei liegt bei |

Alternative: alles „Alle Rechte vorbehalten“ (einfachste Variante, wenn keine Weitergabe geplant ist). Nicht empfohlen:
GPL/LGPL (Copyleft ohne Nutzen für einen Gildenstil), CC BY-SA für die Grafiken (Rechte an Blizzard-Motiven nicht
übertragbar). Umsetzung nach Entscheidung: `<license>` in `package.xml` (Text, mehrfach je Sprache möglich),
`<license>`/`<copyright>` in `style.xml` (je ein Textfeld), `LICENSE` im Repository.
