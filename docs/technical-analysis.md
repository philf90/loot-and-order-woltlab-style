# Technische Bestandsaufnahme – Phase 1

Projekt: **Loot & Order – Horde Edition** · Zielplattform: **WoltLab Suite 6.2.9**
Stand: 2026-12-06 · Basis-Commit des Repositorys: `7bbfed9` (identisch mit `origin/main`)
Nachträge Phase 2 (2026-12-07): §6.11, §7, §8, §11 – an der Core-Testinstanz verifiziert.

Dieses Dokument hält fest, was in Phase 1 **tatsächlich geprüft** wurde, mit welchen Quellen und mit welchem
Ergebnis. Aussagen über WoltLab-Interna sind mit Datei und Zeile der verifizierten Quelle belegt. Nicht
verifizierte Punkte sind ausdrücklich als solche markiert.

---

## 1. Methodik und Quellen

| Quelle | Version / Identifikation | Verwendung |
|---|---|---|
| `github.com/WoltLab/WCF` (WoltLab Suite Core, LGPL-2.1+) | Tag `6.2.9`, Commit `a0c961b3c1613fa115f10e6560cf8e457e707b78` („Release 6.2.9“, 2026-11-02) | PHP-, SCSS-, TS-, Template- und XSD-Analyse |
| Offizielles Release `woltlab-suite-6.2.9.zip` von `assets.woltlab.com/release/` | 12 723 891 Byte, SHA-256 `baf6efcbbe7bc18422195a28e21ca4b48ba13effef73f341e1c867319cd8f40b` | Abgleich mit Git-Tag, Systemanforderungen (Readme) |
| `github.com/WoltLab/docs.woltlab.com` | Branch `6.2`, Commit `a9e84d884c7c8b00f92f1b857dbb1ce6179efee8` | Offizielle Entwicklerdokumentation |
| `fonts.woltlab.com` (offizieller WoltLab-Font-Mirror) | `families.json`, `Inter/manifest.json`, `Cinzel/manifest.json` (abgerufen 2026-12-06) | Verfügbarkeit und Lizenzangaben der Schriften |
| `scssphp/scssphp` | `v2.1.0` (laut `wcfsetup/install/files/lib/system/api/composer.lock`) | Lokaler Funktionstest des SCSS-Compilers |

Abgleich Release ↔ Git-Tag: `setup/db/install.sql` aus `WCFSetup.tar.gz` und aus dem Git-Tag sind
byte-identisch (SHA-256 `b3ee55f0…a8ec0`); `com.woltlab.wcf.tar/package.xml` meldet `<version>6.2.9</version>`.
Die Code-Analyse am Git-Tag ist damit für die Zielversion repräsentativ.

Nicht verfügbar und daher **nicht** analysiert: Quelltext von WoltLab Suite Forum (kein öffentliches Repository
unter `WoltLab/WBB`, `WoltLab/com.woltlab.wbb`, `WoltLab/WoltLab-Suite-Forum` gefunden; kommerzielles Produkt).

Die Quellen liegen nur im temporären Arbeitsverzeichnis der Analyse und sind **nicht** Bestandteil des
Repositorys.

---

## 2. Repository- und Git-Status

| Prüfpunkt | Ergebnis |
|---|---|
| Arbeitsbranch | `claude/sweet-lamport-ck8nr0` (von der Sitzungsumgebung vorgegeben; entspricht inhaltlich dem vorgeschlagenen `feature/technical-analysis`) |
| Ausgangscommit | `7bbfed9` „Add files via upload“ – identisch mit `main`/`origin/main` |
| Arbeitsverzeichnis | sauber, keine uncommitteten Änderungen |
| Historie | 4 Commits (2026-12-06, 20:55–21:31 +0100), alle vom Projektverantwortlichen |
| Branch-Schutzregeln | nicht geprüft (über die verfügbare API nicht relevant für Phase 1; kein Push auf `main` vorgesehen) |
| `.gitignore` | ignoriert `dist/*` (außer `.gitkeep`), `.env*`, `node_modules/`, `*.log` |

### 2.1 Struktur Soll ↔ Ist

Die in der Aufgabenstellung vorgegebene Struktur ist vollständig angelegt. Abweichungen:

| Element | Status |
|---|---|
| `SHA256SUMS` | **fehlt** (nie im Repository; `git log --all -- SHA256SUMS` leer) |
| `reference/woltlab-base-style.tgz` | **fehlt** (siehe Abschnitt 7) |
| `assets/fonts/` | leer (nur `.gitkeep`) – laut `docs/asset-manifest.md` bewusst nicht im Asset Pack |
| `src/scss/`, `src/templates/`, `src/style/`, `scripts/`, `tests/*`, `dist/` | leer (nur `.gitkeep`) – erwartungsgemäß vor Phase 3 |

---

## 3. Prüfung der Projektdokumentation

Alle geforderten Dokumente wurden vollständig gelesen: `README.md`, `AGENTS.md`, `CLAUDE.md`, `DESIGN.md`,
`ROADMAP.md`, `docs/design-system.md`, `docs/asset-manifest.md`, `docs/acceptance-criteria.md`,
`docs/frame-integration.md`, `docs/decoration-integration.md`, `docs/layout-specification.md`,
`docs/codex-handover.md`. `SHA256SUMS` existiert nicht.

Festgestellte Inkonsistenzen (sachlich, keine Wertung des Designs):

| Dokument | Aussage | Tatsächlicher Stand |
|---|---|---|
| `DESIGN.md` | Mockup und Originallogo „pending transfer“ | Beide im Repository (Commit `65745a8`), Größe/Abmessungen manifestkonform |
| `docs/asset-manifest.md` | „GitHub upload pending“ | Upload erfolgt (Commits `65745a8`, `7bbfed9`) |
| `docs/codex-handover.md` | „Verify SHA256SUMS from root“ | Datei fehlt – Verifikation nicht möglich |
| `docs/acceptance-criteria.md` | Viewports 1920/1440/1024/768/390 | Aufgabenstellung fordert zusätzlich 2560/1280/360 → in `docs/implementation-plan.md` übernommen |
| `docs/frame-integration.md` | Beispielklassen `.loot-frame` | ausdrücklich „illustrative class names, not WoltLab selectors“ – korrekt gekennzeichnet |

---

## 4. Asset-Prüfung

### 4.1 Vollständigkeit gegen Manifest

Alle **24** im Manifest (`docs/asset-manifest.md`, Revision 09) gelisteten Dateien sind vorhanden. Für jede Datei
stimmen **Bytegröße und Pixelabmessungen exakt** mit dem Manifest überein (automatisierte Prüfung mit Pillow 13.0).
Es gibt keine nicht gelisteten Dateien unter `assets/` oder `reference/` (außer `.gitkeep`).

| Bereich | Dateien | Summe |
|---|---:|---:|
| `assets/` (produktiv) | 16 | 2 067 928 Byte (≈ 1,97 MiB) |
| `reference/` (nur Entwicklung) | 8 | 15 242 824 Byte (≈ 14,5 MiB) |

### 4.2 SHA-256-Prüfsummen

**Ergebnis: nicht verifizierbar.** `SHA256SUMS` aus dem Asset Pack wurde nicht in das Repository übernommen.
Die Größen- und Abmessungsübereinstimmung mit dem Manifest ist ein starkes, aber kein kryptografisches Indiz für
eine unversehrte Übertragung. Die aktuellen SHA-256-Werte des Repository-Stands sind in Anhang A dokumentiert;
sie können mit einer nachgereichten `SHA256SUMS` abgeglichen werden.

**Nachtrag 2026-12-06:** `SHA256SUMS` wurde vom Projektverantwortlichen nachgereicht (Commit `35311b2`). `sha256sum -c SHA256SUMS` meldet für alle **29** Einträge (16 Assets, 8 Referenzen, 5 Dokumente) `OK`; die Werte stimmen mit Anhang A überein. V1 ist damit erledigt.

Bewusst **nicht** getan: eine neue `SHA256SUMS` aus dem Repository-Stand zu erzeugen und unter diesem Namen
abzulegen – sie würde sonst fälschlich als Prüfsummendatei des Asset Packs erscheinen.

### 4.3 Technische Eigenschaften (gemessen)

| Asset | Format / Modus | Befund |
|---|---|---|
| `guild-logo-transparent.webp` (1254²) | WebP RGBA | 30,1 % voll transparent, 68,2 % Alpha ≥ 250 – saubere Freistellung. Mittlere Abweichung zur PNG-Quelle 1,9–6,5 Tonwerte/Kanal (Verlustkompression q90, wie dokumentiert) |
| `guild-logo-compact.webp` (512²) | WebP RGBA | Verkleinerung von `guild-logo-transparent` (mittlere Abweichung zu einer Lanczos-Verkleinerung 2,4–4,8 Tonwerte/Kanal). 99 442 Byte – für eine Anzeige bis 256 px @2x geeignet |
| `favicon.png` (64²) | PNG **RGB, ohne Alpha** | Zu klein für den WoltLab-Favicon-Generator (verlangt exakt 512 × 512 px, siehe 6.9) |
| `stone/metal/parchment.webp` (512²) | WebP RGB, verlustfrei | Gegenüberliegende Kanten identisch (mittlere Differenz 0,0) → nahtlos kachelbar. Gesamt 912 574 Byte – vergleichsweise groß (siehe 9) |
| `header-background.webp` (2172 × 724) | WebP RGB | Seitenverhältnis 3 : 1 |
| `body-background.webp` (1672 × 941) | WebP RGB | ≈ 16 : 9; bei 1920 px Breite 1,15-fach, bei 2560 px 1,53-fach hochskaliert (Unschärferisiko) |
| `hero-background.webp` (1672 × 351) | WebP RGB | ≈ 4,76 : 1 |
| `brazier/chain/corner-top-right.webp` | WebP RGBA | Motiv reicht bis an die Bildkanten (Alpha-Bounding-Box = Bildgröße), wie in `decoration-integration.md` beschrieben |
| `frame-heavy.png/.svg` | PNG RGBA / SVG | Mitte transparent; Rahmenband endet in Bildmitte bei x = 28 px → Slice 32 enthält das Band vollständig |
| `frame-panel.png/.svg` | PNG RGBA / SVG | Mitte transparent; Rahmenband endet bei x = 16 px → Slice 20 enthält das Band vollständig |

Mittlere Texturfarben: Stein `#110F0D`, Metall `#302D2A`, Pergament `#CFA367` (dunkelstes 1 %: `#BC894C`).

### 4.4 Logo

- `reference/guild-logo-original.webp` ist vorhanden (1254 × 1254, RGB, schwarzer Hintergrund) und bleibt unverändert.
- Die transparenten Varianten sind – wie im Manifest angegeben – **KI-Neuinterpretationen**, nicht pixelidentisch.
  Visuelle Freigabe steht laut Manifest aus.
- **Wichtiger Befund:** Das Logo im Designentwurf ist eine **andere Komposition** als das Originallogo:
  einzeiliger Schriftzug „LOOT & ORDER“ mit seitlich ausgestellten Äxten, Seitenverhältnis ca. 2 : 1
  (≈ 430 × 215 px im 1672 px breiten Entwurf). Das Originallogo ist quadratisch mit zweizeiligem Schriftzug.
  Mit den vorhandenen Assets lässt sich der Header daher **nicht exakt** wie im Entwurf reproduzieren.
  Da das Originallogo verbindlich ist, wird das quadratische Logo verwendet (Entscheidungspunkt E1).

---

## 5. Analyse des Designentwurfs (`reference/design-mockup.png`, 1672 × 941)

### 5.1 Komposition (Messwerte im Entwurf)

| Bereich | Lage im Entwurf | Beobachtung |
|---|---|---|
| Obere Leiste | y ≈ 0–30 | Begrüßungstext links; „Anmelden“, „Registrieren“, Sprachwahl rechts |
| Header | y ≈ 0–205 | Festungspanorama mit Bannern; Logo zentral, ragt in die Navigationsleiste |
| Hauptnavigation | y ≈ 205–257 | Metallleiste mit Icon-Menüpunkten, aktiver Punkt rot (`≈#922725`); **Suchfeld rechts in der Leiste** |
| Inhaltsrahmen | x ≈ 160–1512 (≈ 1352 px) | ≈ 81 % der Entwurfsbreite |
| Hauptspalte | x ≈ 160–1158 (≈ 998 px) | Breadcrumb, Hero (y ≈ 293–473, ≈ 180 px), Forenliste, Statistikleiste |
| Sidebar | x ≈ 1173–1512 (≈ 339 px) | Benutzerkonto (Login), Gildentermine, Aktuell online (Avatare), Gilden-/Serverinfos |
| Forenliste | y ≈ 488–795 | Dunkle Kategorieleiste mit Horde-Emblem; Pergamentzeilen (`≈#E4CBAF`), rote Icon-Kacheln, Statistik- und „Letzter Beitrag“-Spalte |
| Footer | y ≈ 880–941 | Dunkle Leiste, mittiges Emblem, Rechtslinks, „Powered by WoltLab Suite®“ |
| Außenbereiche | links/rechts | Ketten und Feuerschalen (im Body-Hintergrund bereits enthalten) |

Gemessene Kontraste im Entwurf: Forentitel auf Pergament ≈ 12,9 : 1; Beschreibung ≈ 11,1 : 1.
Das Pergament im Entwurf (`≈#E4CBAF`) ist **deutlich heller** als die gelieferte Textur (Mittel `#CFA367`).

### 5.2 Abbildung auf native WoltLab-Mechanismen

| Entwurfselement | Nativer Mechanismus (verifiziert im Core 6.2.9) | Bewertung |
|---|---|---|
| Header-Hintergrund, Logo | `.pageHeaderContainer`, Stilvariablen `pageLogo`, `pageLogoMobile`, `pageLogoWidth/Height` (`pageHeaderLogo.tpl`) | ohne Template-Änderung umsetzbar |
| Reihenfolge Logo oben / Navigation unten | DOM in `pageHeader.tpl`: zuerst `#pageHeaderPanel` (Menü + Benutzerpanel), dann `#pageHeaderFacade` (Logo + Suche) | per CSS umkehrbar, aber mit Folgen (5.3, E2) |
| Hauptnavigation | Box `com.woltlab.wcf.MainMenu` (`.mainMenu`) – dynamische Menüpunkte | umsetzbar |
| Suchfeld in Navigationsleiste | `.pageHeaderSearch` ist auf allen Breiten `display:none; position:fixed` und wird per JS als Overlay geöffnet (`ts/WoltLabSuite/Core/Ui/Search.ts`) | dauerhaft sichtbares Feld nur mit riskanter CSS-Übersteuerung (E3) |
| Willkommensbanner | Box-Positionen `hero` (volle Breite im Header-Container) und `contentTop` (in der Hauptspalte) – `Box::$availablePositions` | CMS-Box (HTML/Text) in `contentTop` entspricht dem Entwurf; keine Template-Änderung |
| Forenübersicht | WoltLab Suite Forum | **Selektoren nicht verifizierbar** ohne Forum-Installation |
| Statistikleiste unter dem Forum | Box `com.woltlab.wcf.Statistics` (Mitglieder, Rekord, neuestes Mitglied); Themen-/Beitragszahlen stammen aus dem Forum | Inhalt weicht vom Entwurf ab; nur native Daten |
| Sidebar „Benutzerkonto“ | native Login-Box der Sidebar | umsetzbar |
| „Nächste Gildentermine“ | erfordert Kalender-App (z. B. WoltLab Suite Calendar) oder Plugin | nur falls installiert; keine Eigenentwicklung |
| „Aktuell online“ mit Avataren | `boxUsersOnlineSidebar.tpl` gibt **kommagetrennte Benutzernamen ohne Avatare** aus | Avatare nur per Template-Override (nicht empfohlen) |
| „Gilden- & Serverinfos“ | frei konfigurierbare CMS-Box | umsetzbar; **das im Entwurf gezeigte WoW-„W“-Logo ist eine Blizzard-Marke und nicht im Asset Pack – nicht verwenden** |
| Breadcrumb, Footer, Rechtslinks | `breadcrumbs.tpl`, `pageFooter.tpl`, `pageFooterCopyright.tpl` | umsetzbar |
| Begrüßungstext in oberer Leiste | kein natives Element im Header-Panel | entfällt oder als Box (E4) |

Statische Inhalte des Entwurfs (Zahlen, Namen, Termine, „Patch 11.1.5“, „Blackhand (EU)“) sind Platzhalter und
werden nicht übernommen.

### 5.3 Header-Verhalten im Core 6.2.9 (verifiziert)

- **Desktop (≥ 1025 px):** `.pageHeaderPanel` ist `position: fixed; top: 0` mit 50 px reserviertem Abstand
  (`style/layout/pageHeader.scss`, Z. 1–37). Die Navigation klebt also oben; Logo und Suche scrollen darunter weg.
- **Mobil/Tablet (≤ 1024 px):** `.pageHeader` wird zu einer fixierten 50-px-Leiste mit CSS-Grid
  `"logo search user menu"`; das kleine Logo ist auf `max-height: 30px` begrenzt (Z. 270–302, 426 ff.).
- **JavaScript-Abhängigkeit:** `ts/WoltLabSuite/Core/Ui/Scroll.ts` (Z. 66–77) und `ts/WoltLabSuite/Core/Ui/Alignment.ts` (Z. 63–72) verwenden die Höhe
  von `#pageHeaderPanel` als Offset, **wenn dessen `position` `fixed` oder `static` ist**, sonst 0.
  `ts/WoltLabSuite/Core/Ui/Search.ts` (Z. 151) positioniert das Such-Overlay unter dem Panel.

Folgerungen:
1. Die Entwurfsreihenfolge (Logo über Navigation) ist per CSS (`order`/Flexbox auf `.pageHeader`,
   `.pageHeaderPanel { position: static }`) erreichbar. Dabei entfällt die klebende Navigation; die
   DOM-/Fokusreihenfolge (Menü vor Logo) weicht von der visuellen Reihenfolge ab. Beides ist zu testen.
2. Die Layout-Spezifikation (mobile Header-Höhe 120–180 px, Logo 120–150 px) **widerspricht** dem nativen
   mobilen 50-px-Header. Empfohlen wird, die native Leiste beizubehalten und darunter einen nicht fixierten
   dekorativen Kopfbereich zu ergänzen (E5).

---

## 6. WoltLab-Suite-6.2.9-Architektur (verifiziert)

Pfadangaben (`lib/…`, `style/…`) relativ zu `wcfsetup/install/files/` im Repository `WoltLab/WCF`, Tag `6.2.9`.
Ausnahmen: `XSD/…`, `com.woltlab.wcf/…`, `defaultStyle/…` und `ts/…` liegen im Wurzelverzeichnis dieses Repositorys.

### 6.1 Stilarchiv-Format (importierbarer Stil)

Quelle: `lib/data/style/StyleEditor.class.php` (`readStyleData()` Z. 257–398, `import()` Z. 462–854,
`export()` Z. 937–1260), Schema `XSD/style.xsd`, `XSD/styleVariables.xsd`.

Ein Stilarchiv ist ein (gzip-komprimiertes) Tar-Archiv mit:

| Datei | Pflicht | Inhalt |
|---|---|---|
| `style.xml` | ja | `<general>` (u. a. `stylename` **Pflicht**, `packageName`, `date`, `version` – muss `Package::isValidVersion()` bestehen –, `image`, `image2x`, `copyright`, `license`, `description[@language]`, `coverPhoto`, `hasDarkMode`, `default`), `<author>`, `<files>` |
| `variables.xml` | ja | `<variables><variable name="…">Wert</variable>…</variables>` |
| `variables_dark.xml` | nein | Dunkelmodus-Werte (nur mit `hasDarkMode`) |
| `images.tar` | nein | Bilddateien; Ziel: `images/style-{styleID}/` |
| `templates.tar` | nein | Templates, erste Pfadebene = Paketname der Anwendung (z. B. `com.woltlab.wcf/…tpl`) |
| Vorschaubilder, Cover-Foto | nein | im Hauptarchiv, referenziert aus `style.xml` |

Export schreibt `xsi:schemaLocation="http://www.woltlab.com/XSD/6.0/style.xsd"` (Z. 977–981).

Wesentliche Import-Regeln:
- **Unbekannte Variablen werden verworfen:** `setVariables()` (Z. 1268–1300) übernimmt nur Namen aus
  `wcf1_style_variable`. Eigene Design-Tokens können daher **nicht** als Stilvariablen angelegt werden; sie
  gehören als SCSS-Variablen in `individualScss`. Die 162 Core-Variablen sind in
  `docs/reference/woltlab-6.2.9-style-variables.md` aufgelistet.
- **Erlaubte Bilddateiendungen:** `gif, jpg, jpeg, png, svg, xml, json, webp, ico` (Z. 53). **`woff2` ist nicht
  erlaubt** – Schriftdateien können nicht über `images.tar` ausgeliefert werden.
- Dateien unter `images/style-{id}/custom/` werden bei einem Re-Import **nicht überschrieben**, wenn sie
  existieren (Z. 745–752) – geeignet für vom Administrator austauschbare Grafiken.
- Templates werden nur für **installierte Anwendungen** importiert (`isApplication = 1`, Z. 586–637); dafür wird
  automatisch eine Template-Gruppe angelegt.

### 6.2 Update-Verhalten (kritisch für die Wartung)

Existiert bereits ein *nicht veränderter* („untainted“) Stil mit gleichem `packageName`, aktualisiert der Import
diesen Stil (Z. 484–487, 671–714). Dabei werden **nur** die Preset-Teile von `individualScss`,
`individualScssDarkMode` und `overrideScss` ersetzt (Administrator-Ergänzungen nach der Markierung
`/* WCF_STYLE_CUSTOM_USER_MODIFICATIONS */` bleiben erhalten, `Style::splitLessVariables()`), Bilder werden neu
entpackt. **Alle übrigen Stilvariablen (Farben, Logo, Breiten …) behalten ihre bisherigen Werte.**

Konsequenz: Visuelle Änderungen, die nach v1.0.0 per Update ausgerollt werden sollen, müssen im SCSS liegen.
Änderungen an Stilvariablen wirken nur bei Neuinstallation oder müssen manuell im ACP nachgezogen werden.
→ Architekturentscheidung A3 in `docs/implementation-plan.md`.

### 6.3 Paketformat (WoltLab-Installationspaket)

Quellen: `XSD/package.xsd`, `com.woltlab.wcf/package.xml`, `lib/system/package/plugin/StylePackageInstallationPlugin.class.php`,
Doku `docs/package/pip/style.md`, `docs/package/pip/file.md`.

- Ein Paket ist ein Tar(.gz)-Archiv mit `package.xml` (`packageinformation`, `authorinformation`,
  `requiredpackages`, `excludedpackages`, `instructions type="install|update"`).
- Der **Style-PIP** (`<instruction type="style">style.tgz</instruction>`) ruft `StyleEditor::import()` auf und
  verknüpft den Stil mit der Paket-ID; bei Deinstallation wird der Stil entfernt. Attribut `default` setzt ihn
  als Standardstil.
- Der **File-PIP** liefert beliebige Dateien (außer Templates) aus; Dateien anderer Pakete können nicht
  überschrieben werden.
- Der ACP-Export „als Paket“ erzeugt `requiredpackage com.woltlab.wcf minversion=<installierte Version>` und
  `excludedpackage com.woltlab.wcf version="6.3.0 Alpha 1"` **wenn Templates enthalten sind**, sonst
  `"7.0.0 Alpha 1"` (`StyleEditor::EXCLUDE_WCF_VERSION*`, Z. 48–49, 1237–1245). Ein Stil **mit Templates** ist
  also bereits mit WoltLab Suite 6.3 formal inkompatibel.
- Offizielle Empfehlung (`docs/package/pip/style.md`): Stilarchive über den **ACP-Export** erzeugen.

### 6.4 SCSS-Kompilierung

Quelle: `lib/system/style/StyleCompiler.class.php`.

- Compiler: **scssphp v2.1.0**. Lokal verifiziert: Verschachtelung, Variablen, globale Farbfunktionen
  (`darken()`), `clamp()`, `border-image`, CSS-Custom-Properties funktionieren; **`@use` und `sass:*`-Module
  werfen „Sass modules are not implemented yet.“** → kein modulares `@use`; die Partials müssen im Build zu einem
  String zusammengeführt werden.
- Reihenfolge (Z. 308–316): Header → Bootstrap (Stilvariablen als CSS-Custom-Properties auf `html`, Reset,
  Mixins, `preload()`, `getFont()`) → alle Core- und App-SCSS-Dateien → **`individualScss`** → per Event
  ergänztes SCSS. `individualScss` kann damit Core-Regeln bei gleicher Spezifität überschreiben.
- `individualScssDarkMode` wird in `html[data-color-scheme="dark"] { … }` eingebettet (Z. 271–276).
- Alle Variablen `wcf[A-Z]…` werden als `--wcfName` auf `html` ausgegeben, Farben zusätzlich als `--wcfName-rgb`
  (Z. 812–859). Core-SCSS nutzt durchgängig `var(--wcf…)`.
- `$style_image_path` enthält den relativen Pfad vom Verzeichnis `style/` zum Bildordner des Stils
  (z. B. `'../images/style-3/'`) – so werden Asset-URLs gebildet (auch in der offiziellen Doku `view/css.md`).
- Global gesetzt: `wcfBorderRadius 4px`, `wcfBorderRadiusContainer 8px`, Box-Schatten (Z. 683–687).
- Ausgabe: `style/style-{id}.css`, `-rtl.css`, `-preload.json`; komprimiert, außer im Debug-/Entwicklermodus.
- `overrideScss` überschreibt nur Zeilen der Form `@name: wert;` (Regex Z. 293).

### 6.5 Breakpoints (`style/bootstrap/mixin/mediaQuery.scss`, bestätigt durch `docs/view/css.md`)

| Mixin | Media Query |
|---|---|
| `screen-xs` | `max-width: 544px` |
| `screen-sm` | `545px – 768px` |
| `screen-sm-down` | `max-width: 768px` |
| `screen-sm-up` | `min-width: 545px` |
| `screen-sm-md` | `545px – 1024px` |
| `screen-md` | `769px – 1024px` |
| `screen-md-down` | `max-width: 1024px` |
| `screen-md-up` | `min-width: 769px` |
| `screen-lg` | `min-width: 1025px` |
| `screen-lg-only` | `1025px – 1280px` |
| `screen-lg-down` | `max-width: 1280px` |
| `screen-xl` | `min-width: 1281px` |

### 6.6 Layout-Grundwerte

- `.layoutBoundary` (`style/layout/global.scss`): Desktop-Innenabstand 20 px, mobil 10 px; Breite über
  `useFluidLayout` (Default 1), `wcfLayoutMaxWidth` (Default 1400px), `wcfLayoutMinWidth` (1000px),
  `wcfLayoutFixedWidth` (1200px).
- Sidebar (`style/layout/layout.scss`): `flex: 0 0 310px`, Abstand 30 px, ab `screen-lg`.
- Box-Positionen (`lib/data/box/Box.class.php`): `hero, headerBoxes, top, sidebarLeft, contentTop, sidebarRight,
  contentBottom, bottom, footerBoxes, footer`.

Abgleich mit der Layout-Spezifikation: Sidebar 310 px liegt im Zielkorridor 300–320 px. Inhaltsbreite 1440 px
→ `wcfLayoutMaxWidth`; Seitenabstände 24/12–16 px und Sidebar-Abstand 16 px erfordern SCSS-Überschreibungen.

### 6.7 Template-System

- Frontend-Templates des Cores: 373 Dateien in `com.woltlab.wcf/templates/`. Relevante, verifizierte Namen:
  `pageHeader`, `pageHeaderLogo`, `pageHeaderMenu`, `pageHeaderSearch`, `pageHeaderUser`, `pageNavbarTop`,
  `breadcrumbs`, `pageFooter`, `pageFooterCopyright`, `header`, `footer`, `boxUsersOnlineSidebar`,
  `boxStatistics`.
- Template-Overrides erfolgen über eine Template-Gruppe des Stils (automatisch beim Import angelegt).
  Überschriebene Templates werden bei Core-Updates **nicht** automatisch angepasst und führen beim Paketexport
  zum Ausschluss ab 6.3.0 (6.3).
- Ergebnis der Analyse: Für den Entwurf ist **kein Template-Override zwingend erforderlich**.

### 6.8 Schriften

- `FontManager` (`lib/system/style/FontManager.class.php`) lädt **genau eine** Familie (`wcfFontFamilyGoogle`)
  vom offiziellen Mirror `https://fonts.woltlab.com/` nach `font/families/<Familie>/` herunter (beim Import und
  beim Speichern im Stileditor). Danach wird lokal ausgeliefert – keine Laufzeitabhängigkeit von Google.
  Voraussetzung: ausgehende HTTPS-Verbindung des Servers (laut offizieller Readme ohnehin Systemanforderung).
- Die gewählte Familie wird zur globalen Schrift (`wcfFontFamily = "<Familie>", <Fallback>`).
- Verfügbarkeit auf dem Mirror (geprüft 2026-12-06): **Inter** (`Inter[opsz,wght].woff2`,
  `Inter-Italic[opsz,wght].woff2`, Gewichte 100–900, Designer Rasmus Andersson) und **Cinzel**
  (`Cinzel[wght].woff2`, 400–900, Designer Natanael Gama); beide laut Manifest **SIL Open Font License 1.1**
  mit mitgeliefertem Lizenztext.
- Eine zweite Familie (Cinzel neben Inter) kann **nicht** über den `FontManager` und **nicht** über `images.tar`
  (keine `woff2`-Freigabe) ausgeliefert werden. Optionen siehe Entscheidung A2 im Implementierungsplan.

### 6.9 Favicon

`StyleAction::updateFavicons()` erzeugt aus einer **512 × 512 px**-Vorlage (`Style::FAVICON_IMAGE_WIDTH/HEIGHT`)
die Dateien `favicon-48x48.png`, `android-chrome-192x192.png`, `-256x256.png`, `-512x512.png`,
`apple-touch-icon.png` (180), `mstile-150x150.png` (150). Beim Import setzt eine Datei
`favicon-template.(png|jpg|gif)` im Bildordner `hasFavicon = 1` (`StyleEditor::import()`, Z. 762–766); die
abgeleiteten Dateien müssen dann ebenfalls im `images.tar` liegen (beim ACP-Export ist das automatisch der Fall).
Das vorhandene `favicon.png` (64 × 64) genügt nicht.

### 6.10 Cache

Das kompilierte CSS wird beim Speichern bzw. Import neu erzeugt (`StyleHandler::resetStylesheet()` nach
`setVariables()`); manuell über ACP → *Wartung → Cache leeren*. Die Stil-Datei ist versioniert
(`style-{id}.css`), Browser-Caching wird über WoltLab gesteuert.

### 6.11 Systemanforderungen WoltLab Suite 6.2.9

| Anforderung | Quelle `WCFSetup.class.php` | Quelle Release-Readme |
|---|---|---|
| PHP | 8.1.2 bis 8.4.x | „8.1.2+, 8.2.x oder 8.3.x“ |
| 64-Bit-PHP | ja | ja |
| Datenbank | MySQL ≥ 8.0.30 oder MariaDB ≥ 10.5.15, mysqlnd | identisch, InnoDB |
| PHP-Erweiterungen | openssl, curl; GD oder ImageMagick | ctype, dom, exif, intl, libxml, mbstring, pdo, pdo_mysql, zlib; GD oder Imagick **mit WebP** |
| zusätzlich laut `test.php` | fileinfo; **gmp oder bcmath** (am 2026-12-07 an der Testinstanz festgestellt: ohne gmp/bcmath bricht `test.php` ab) | – |
| memory_limit | ≥ 128 MiB | ≥ 128 MiB |
| Sicherer Kontext | TLS **oder** `HTTP_HOST` exakt `localhost`/`127.0.0.1`/`*.localhost` (`RouteHandler::secureContext()`); mit Port (z. B. `localhost:8080`) **nicht** erfüllt – an der Testinstanz bestätigt | – |
| Netzwerk | – | ausgehende HTTPS-Verbindungen |

Empfehlung für die Testumgebung: **PHP 8.3** (von beiden Quellen abgedeckt), MariaDB ≥ 10.5.15 oder MySQL ≥ 8.0.30.

---

## 7. WoltLab-Basisstilexport

**Stand 2026-12-07:** Export des Standardstils aus der **Core-Testinstanz** (ohne Forum) liegt vor:
`reference/woltlab-base-style-6.2.9-core.tgz` (7 384 Byte, SHA-256
`3b17ef2c52772d0fa30a16f25401729744a4428fcee2d5ab873eea72933a6c2f`, LGPL-2.1+ wie der Core), erzeugt mit
`scripts/testenv/export-style.cjs 1 …` (Optionen: ohne Templates, kein Paket). Inhalt:

| Datei | Befund |
|---|---|
| `style.xml` | `stylename` „WoltLab Suite Core 6.0“, `packageName` com.woltlab.wcf, `version` 6.0.0, `hasDarkMode` 1; verweist auf `variables.xml`, `variables_dark.xml` (als `variablesDarkMode`), `images.tar` mit `path="images/style-1/"` |
| `variables.xml` | **0 Variablen** |
| `variables_dark.xml` | **0 Variablen** |
| `images.tar` | `manifest-1.json`, `manifest-2.json` |
| `stylePreview.png`, `stylePreview@2x.png` | Vorschaubilder |

`tar` meldet beim Entpacken „A lone zero block“ – kosmetisch, Inhalt vollständig lesbar.
Damit ist der Phase-1-Befund am echten Export bestätigt (siehe unten).

**Export mit Forum (2026-12-07):** Standardstil (ID 1) der Core+Forum-Testinstanz (`woltlab.pf90.de`, Core 6.2.9 +
Forum 6.2.9), ACP-Formular ohne Templates, kein Paket, mit `scripts/testenv/export-style.cjs` (Login über
`WSC_ADMIN_USER`/`WSC_ADMIN_PASSWORD`). Archiv `woltlab-suite-core-60-style.tgz`, 7 385 Byte, SHA-256
`37d01f4a61184ff50a9a0f608e1a5ae3e2260b0e79609b9f7f3e9b4495c76565`. Vergleich mit dem Core-Export:

| Datei | Befund |
|---|---|
| `style.xml`, `variables.xml`, `variables_dark.xml`, `stylePreview.png`, `stylePreview@2x.png` | **byte-identisch** (`diff` ohne Unterschied); `variables.xml` und `variables_dark.xml` je 0 Variablen |
| `images.tar` | gleiche zwei Dateien `manifest-1.json`, `manifest-2.json`; einziger Unterschied: `"name"` = Seitentitel der jeweiligen Instanz |
| Tar-Header | Besitzer `10000/1003` (Systembenutzer des Servers) statt `33/33` |

Die Forum-Installation fügt dem Standardstil-Export also **nichts** hinzu (keine Forum-Dateien, keine zusätzlichen
Variablenwerte). Ergänzend: Das kompilierte Frontend-CSS definiert in beiden Instanzen dieselben 158
`--wcf…`-Custom-Properties (Core-only lokal ↔ Core+Forum extern, Differenz leer); der Stileditor der
Forum-Instanz zeigt keine Variablen mit `wbb`-Präfix. Ein Nachweis, dass das Forum keine nicht als
Custom Property ausgegebene Stilvariable registriert, ist ohne Datenbankzugriff nicht möglich – es gibt aber
keinen Hinweis darauf.

Das Archiv wird **nicht** als `reference/woltlab-base-style-6.2.9-forum.tgz` abgelegt: Es enthält instanzspezifische
Daten (Seitentitel in den Manifesten, Server-UID/GID) und keinen Informationsgewinn gegenüber dem Core-Export.
**V4 ist damit abgeschlossen.**

Ursprüngliche Analyse (Phase 1):

Ergebnis der Analyse: Der Standardstil des Cores wird aus `com.woltlab.wcf/defaultStyle.tar` installiert; dessen
`variables.xml` ist **leer**. Der Standardstil verwendet also ausschließlich die Defaultwerte aus
`wcf1_style_variable` (`install.sql`). Diese sind vollständig in
`docs/reference/woltlab-6.2.9-style-variables.md` dokumentiert (reproduzierbar per Skript).

Ein ACP-Export einer **Testinstallation mit installiertem Forum** bleibt dennoch erforderlich, weil
1. installierte Anwendungen weitere Stilvariablen registrieren können,
2. nur ein echter Export das exakte, von 6.2.9 erzeugte Archivformat (inkl. `images.tar`) belegt,
3. die offizielle Doku den ACP-Export als Erzeugungsweg empfiehlt.

Anleitung zum Export: ACP → *Anpassung → Stile* → beim Stil „Exportieren“ → Optionen (Templates, als Paket)
wählen → Archiv herunterladen; direkt erreichbar über `acp/index.php?style-export/<styleID>/`
(an der Testinstanz am 2026-12-07 bestätigt; der in Phase 1 genannte Pfad „Gestaltung → Stile“ war falsch).

---

## 8. Test- und Entwicklungsumgebung

| Prüfpunkt | Ergebnis |
|---|---|
| WoltLab-Suite-6.2.9-Testinstallation | **Core: vorhanden** (2026-12-07, `scripts/testenv/`, getestet); **Core+Forum:** Instanz des Projektverantwortlichen (`development-environment.md` §5b–§5e) |
| WoltLab Suite Core 6.2.9 Installationspaket | frei und rechtmäßig verfügbar (`assets.woltlab.com/release/woltlab-suite-6.2.9.zip`, LGPL) |
| WoltLab Suite Forum | kommerziell lizenziert – bereitgestellt über die Testinstanz des Projektverantwortlichen (6.2.9) |
| PHP in der Arbeitsumgebung | 8.3.6, alle geforderten Erweiterungen vorhanden, GD 2.3.3 mit WebP, `memory_limit = -1` |
| Datenbankserver | MariaDB aus Ubuntu-Paketen (durch `setup-native.sh` installiert) |
| Docker | Client 29.9.3 und `dockerd` installiert, Daemon läuft nicht |
| Playwright/Chromium | vorinstalliert |
| Liste der installierten Apps/Plugins der Zielseite | Core + Forum, keine weiteren Plugins (Auskunft 2026-12-07) |

Details und Vorschlag: `docs/development-environment.md`.

---

## 9. Performance-Befunde (vorläufig, ohne Browsermessung)

| Befund | Auswirkung | Empfehlung |
|---|---|---|
| Texturen verlustfrei, zusammen ≈ 891 KiB | höchster Einzelanteil der produktiven Assets | nach visueller Prüfung verlustbehaftete Varianten (q≈80) testen; nur mit Freigabe ersetzen |
| `guild-logo-transparent.webp` 1254² / 399 KiB | für Anzeige ≤ 240 px überdimensioniert | `guild-logo-compact.webp` (512², 97 KiB) als `pageLogo` verwenden |
| `body-background.webp` 1672 px breit | Hochskalierung ab 1920 px | Fixierte Hintergründe mobil vermeiden; optional größere Variante (Spezifikation G2) |
| Schriften | 3 WOFF2-Dateien (Inter normal/kursiv, Cinzel) | Preload nur der Normalschnitte (`preload()`-Funktion des Compilers) |
| Dekorationen | ca. 230 KiB | erst ab großen Viewports laden (Media Query um `background-image`) |

---

## 10. Rechtliche Hinweise (keine Rechtsberatung)

- Horde-Emblem, „World of Warcraft“ und „Warcraft“ sind Marken bzw. geschützte Gestaltungen von Blizzard
  Entertainment. Das Emblem ist in Logo, Header-, Hero- und Body-Hintergrund, Favicon und Dekorationen enthalten.
  `docs/layout-specification.md` und `docs/codex-handover.md` fordern bereits eine Rechteprüfung vor öffentlicher
  Verbreitung. Für eine gildeninterne Fanseite üblich, aber nicht abschließend bewertbar.
- Das „W“-Logo aus dem Entwurf (Sidebar) darf nicht nachgebaut werden.
- WoltLab Suite Core: LGPL-2.1+; enthaltene kommerziell lizenzierte Komponenten (CKEditor 5, Fancybox) dürfen nur
  innerhalb von WoltLab Suite verwendet werden. Das Stilprojekt bündelt keinen WoltLab-Code.
- Inter und Cinzel: SIL OFL 1.1 – Lizenztext muss bei eigener Bündelung beigelegt werden.

---

## 11. Zusammenfassung fehlender Voraussetzungen

| ID | Voraussetzung | Blockiert | Verantwortlich |
|---|---|---|---|
| V1 | `SHA256SUMS` des Asset Packs | kryptografische Asset-Verifikation | **erledigt** (29/29 OK) |
| V2 | Lizenz/Installationspaket **WoltLab Suite Forum** für die Testinstanz | Forum-Selektoren, Phasen 5, 8, 9 | **erledigt (2026-12-07):** Core+Forum-Testinstanz des Projektverantwortlichen, ACP-Zugang funktioniert, Forum 6.2.9; Paketserver-Weg aufgegeben (`development-environment.md` §5c) |
| V3 | Liste der auf der Zielseite installierten Apps und Plugins (inkl. Versionen) | Kompatibilitätstests, Sidebar-Inhalte | **erledigt:** Core + Forum 6.2.9; **korrigiert 2026-12-07:** zusätzlich Konversationen 6.2.7, Verwarnungen 6.2.9, Importer 6.2.9, Impressum 6.2.0, Moderierte Benutzergruppen 6.2.8 (wie Testinstanz); weitere Pakete erst nach Go-live |
| V4 | ACP-Export des Standardstils aus der Testinstanz (mit Forum) | finale Archivstruktur | **erledigt (2026-12-07):** Core-Export `reference/woltlab-base-style-6.2.9-core.tgz`; Forum-Export inhaltlich identisch, nur Analyse dokumentiert (§7) |
| V5 | 512 × 512-Favicon-Vorlage | Favicon | **erledigt:** `assets/logo/favicon-512.png` (Commit `1886872`), 512 × 512 PNG RGB, deckend; bei 48/32 px lesbar. Build legt sie als `favicon-template.png` ab |
| V6 | Entscheidungen E1–E5 / A1–A3 | Phasen 3–4 | **teilweise:** A1 und E1–E7 am 2026-12-06 freigegeben; A2 und A5 am 2026-12-07 lokal geprüft (`development-environment.md` §3a/§3b); A3 in Phase 3 |
| V7 | Visuelle Freigabe der KI-abgeleiteten Logo-Varianten (laut Manifest offen) | Header | Projektverantwortlicher |
| V8 | Rechteprüfung Fan-Art/Marken vor öffentlicher Bereitstellung | Release | Projektverantwortlicher |

Unabhängig davon durchführbar: Core-Testinstanz, Design-Tokens, SCSS-Grundgerüst, Build- und Validierungsskripte,
Kompilierungstest mit scssphp 2.1.0 gegen die Core-SCSS-Dateien.

---

## Anhang A – SHA-256 des Repository-Stands `7bbfed9`

Zum späteren Abgleich mit einer nachgereichten `SHA256SUMS`. **Keine** Prüfsummendatei des Asset Packs.

```text
3c3736d1c568b95cdf1ce82531ca0d02377c04269646a8e40d501bf25b6e784d  assets/backgrounds/body-background.webp
830adcb013309d80aa5536290e1cb00ab7b1c7655dfab44e92871baed8caa6a8  assets/backgrounds/header-background.webp
b09c5455e1dd4767f7d086e9239cfa4b261061f12a33a6c9cfa4805b203aef8b  assets/backgrounds/hero-background.webp
6450610211eb1173ff0dc6de6268d318a38b15f3cf6e8e8907a2f29bcd957070  assets/decorations/brazier.webp
31c0634ae271ff05b4b5908fdf7021813fd9b86131fec0067de13ac1364d193d  assets/decorations/chain.webp
db3763c79948fcd84a7b66fb198fe352b351b0a6a6f8ee0f89004ac0796345cc  assets/decorations/corner-top-right.webp
b866f4f6a3e5d7fc9be381988a7e1fb33224dd801fbadbaba8404cf7f4aca01e  assets/frames/frame-heavy.png
70a2a4361ca024842f2ad193a7059afc3185a3c832aa472e36e77894dd42c86d  assets/frames/frame-heavy.svg
bec7cde152aabef667b8fa657d4ab6676503648a5457a8663bc81d8c5c5fc9cb  assets/frames/frame-panel.png
51659cfd9828687237a9154207ec0a60199bc0898574e72296ee1f5386931677  assets/frames/frame-panel.svg
297687cbe033cc869bc5430c9310cbd97c5f126b40a711925747c66d26e30002  assets/logo/favicon.png
8c3fc8317faad264f3de16935b3fc64fd4c5500ab547de8fb0357c897ef1bec4  assets/logo/guild-logo-compact.webp
f6fafd11851b509f3cafbe6682b3f1c14bcbd1a440ac848204c0fdc13683afd5  assets/logo/guild-logo-transparent.webp
2ef0a26f1a730bcbf45947ccde33de3970944a342543c9e04ea46eeaaf20c778  assets/textures/metal.webp
f203f8e1fb8992d019b376c80984a29df7dc58a9285fdc04c536c5240bb519fa  assets/textures/parchment.webp
f32221aa4e39c720ad937ebfe05b8032691f27e212776a04c10126e9e4cc72d2  assets/textures/stone.webp
d4ab05a2d907686f1aaa781c820276c3850d7d9d621d9defc8f14c7dd5fe208b  reference/body-background-source.png
a205b12f76a738ec2d477efc95346d2fbd56217195ef65c7ecf59a5ba97d09bf  reference/decoration-atlas-source.png
c20270d181c831d08ed0b2930b1819d53866f62b642d2ec030333519b54c629b  reference/design-mockup.png
a8829428bb32b068dafd7b4d5f332fc0eb766dd690e7a2d90981ecb62a0d3e50  reference/guild-logo-original.webp
baa92c9dbbdc1f9df3a0989590643d7e72b54052791c61d775ce249a62865c08  reference/guild-logo-transparent-source.png
570179ab84458f5c7f792250cd5c2be65c3eccaae7a084264089c10d9af48d75  reference/header-background-source.png
c99870eea51206d63740aff9ccfc9d441e4e1de29151c8e41d70b97e820c650c  reference/hero-background-source-sheet.png
b4168666841bb08e414e219cec412397d0cd445cdfc702574171a11bbf122bbc  reference/texture-atlas-source.png
```

## Anhang B – WCAG-Kontraste der Basispalette (berechnet, WCAG-2.x-Formel)

| Vordergrund | Hintergrund | Verhältnis | Normaltext ≥ 4,5 | Großtext/UI ≥ 3 |
|---|---|---:|:-:|:-:|
| Forged Silver `#B9B2A8` | Obsidian `#100E0D` | 9,17 | ✓ | ✓ |
| Forged Silver | Dark Steel `#242222` | 7,53 | ✓ | ✓ |
| Loot Gold `#E9A52B` | Obsidian | 9,06 | ✓ | ✓ |
| Loot Gold | Dark Steel | 7,45 | ✓ | ✓ |
| Ancient Parchment `#D8BC94` | Obsidian | 10,58 | ✓ | ✓ |
| Obsidian | Parchment-Textur Mittel `#CFA367` | 8,33 | ✓ | ✓ |
| Obsidian | Parchment-Textur dunkelstes 1 % `#BC894C` | 6,32 | ✓ | ✓ |
| Dark Steel | Parchment-Textur dunkelstes 1 % | 5,19 | ✓ | ✓ |
| Weiß `#FFFFFF` | Horde Red `#C51B14` | 5,93 | ✓ | ✓ |
| Horde Red | Obsidian | 3,25 | ✗ | ✓ |
| Horde Red | Dark Steel | 2,67 | ✗ | ✗ |
| Horde Red | Parchment-Textur Mittel | 2,57 | ✗ | ✗ |
| `#7A110D` (dunkles Rot, Vorschlag) | Parchment-Textur Mittel | 4,75 | ✓ | ✓ |
| `#7A110D` | Parchment-Textur dunkelstes 1 % | 3,60 | ✗ | ✓ |
| Loot Gold | Parchment `#D8BC94` | 1,17 | ✗ | ✗ |
| Weiß | Loot Gold | 2,13 | ✗ | ✗ |
| Obsidian | Loot Gold | 9,06 | ✓ | ✓ |
| Forged Silver / Gold | Metall-Textur hellstes 1 % `#64615C` | 2,91 / 2,87 | ✗ | ✗ |

Folgerungen für das Designsystem:
- Horde Red **nicht** als Textfarbe auf dunklem Grund oder Pergament verwenden; als Fläche mit weißem Text
  (5,93 : 1) geeignet. Links auf Pergament benötigen ein dunkleres Rot (≈ `#7A110D` oder dunkler) **und** ein
  zweites Merkmal (z. B. Unterstreichung), da das dunkelste Prozent der Textur 4,5 : 1 unterschreitet.
- Gold nur auf dunklem Grund als Text; auf Gold-Flächen dunkler Text (9,06 : 1).
- Texte auf der Metalltextur benötigen eine abdunkelnde Überlagerung, weil helle Texturstellen den Kontrast
  unter 3 : 1 drücken.
