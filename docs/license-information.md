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

Lizenz des Stils selbst (SCSS, Variablen, Build-Skripte) ist noch nicht festgelegt; `style.xml` enthält deshalb
kein `license`-/`copyright`-Element. Festlegung durch den Projektverantwortlichen vor Release (Phase 10).
