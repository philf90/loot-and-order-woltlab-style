# Design-Tokens und native Stilvariablen

Stand: 2026-12-08 (Phase 3, Build v0.1.0; ergänzt bis v0.6.34 – Gamification-Stufen, Kontrasttabelle neu erzeugt). Quellen im Repository:

| Datei | Inhalt |
|---|---|
| `src/scss/_variables.scss` | projektspezifische SCSS-Tokens (Palette, Schriften, Gutter, Rahmen, Fokus) |
| `src/style/variables.base.xml` | 151 der 162 nativen WoltLab-Stilvariablen (alle 141 Farbvariablen + 10 Layout-/Typografie-Variablen) |
| `scripts/check-contrast.py` | WCAG-2.x-Kontrastmessung der Variablenpaare; Pflichtschritt in `scripts/build.sh` |

Nicht gesetzt (Core-Standard bzw. spätere Phasen): `pageLogo*` (Phase 4), `messageSidebarOrientation`,
`wcfLayoutFixedWidth`, `wcfLayoutMinWidth`, `overrideScss`, `individualScssDarkMode`; `individualScss` erzeugt der
Build. `wcfPageThemeColor` wird bewusst nicht gesetzt: `Style::loadVariables()` überschreibt sie immer mit
`wcfHeaderBackground` (`Style.class.php` Z. 231).

Alle Farbvariablen werden gesetzt, weil beim Import fehlende Variablen den hellen Core-Standardwert behalten würden.

## 1. Palette und abgeleitete Töne

| Token | Wert | Verwendung |
|---|---|---|
| `$lo-obsidian` | `#100E0D` | Seitengrund, Header, `wcfContentBackground` |
| `$lo-steel` | `#242222` | Seitenleiste, Dropdowns, Hauptmenü |
| `$lo-surface` | `#1A1716` | Container, Navigation, Footer-Boxen |
| `$lo-surface-raised` / `$lo-border` | `#3A3533` | Schaltflächen, innere Rahmen |
| `$lo-border-strong` | `#6E665F` | Kontur von Eingabefeldern (≥ 3 : 1) |
| `$lo-bone` | `#E6DED2` | Fließtext auf dunklem Grund |
| `$lo-text-dimmed` | `#A39B90` | gedimmter Text |
| `$lo-silver` | `#B9B2A8` | Text in Seitenleiste/Footer |
| `$lo-gold` / `$lo-gold-light` | `#E9A52B` / `#F5C463` | Links (normal/hover), Seitenleisten-Überschriften, Fokus |
| `$lo-red` / `$lo-red-active` | `#C51B14` / `#A01510` | Primärschaltfläche, aktiver Menüpunkt (nur als Fläche mit weißem Text) |
| `$lo-red-dark` | `#7A110D` | Links auf Pergament (Phase 5) |
| `$lo-parchment` | `#D8BC94` | Feldbeschriftungen; Pergamentflächen (Phase 5) |
| `$lo-ink` | `#1E0E0A` | Text auf Pergament (Phase 5) |
| Status Fehler / Hinweis / Erfolg / Warnung | Grund `#4A100C` / `#10303A` / `#0F3A26` / `#4A3208` | `wcfStatus*`; Text jeweils hell, Links weiß |

Fremdpaket „Gamification — Benutzerlevel und Fortschritt“ (v0.6.33/0.6.34, `_gamification.scss`; Freigabe
2026-12-08 „Plugin kommt auf die Zielseite, an Horde-Palette anpassen“): Stufenfarben ersetzen die Paketfarben (Stufen
1–9 `#95a5a6` … 90 `#222`, Verläufe ab 100). Stufen 1–90 Verlauf 180° von `-a` nach `-b`, ab 100 Verlauf 90°; Stufe
≥ 150 nutzt das Aussehen von 140. Level-Ziffer ab 0.6.35 19 px fett (Paket 18 px/700): fett ist erst ab 14 pt =
18,67 px „große Schrift“ nach WCAG 1.4.3, erst dann gilt das Ziel 3 : 1 aus §2 (Paare „Level-Ziffer“). Bis 0.6.34 war
die Ziffer 18 px und damit fälschlich als groß eingestuft; 7 Ziffernpaare lagen dort zwischen 3,36 und 4,45 : 1.

| Stufe ab | `$lo-level-N-a` | `$lo-level-N-b` | Ziffer `$lo-level-N-text` | Kante |
|---:|---|---|---|---|
| 1 | `#5A4A40` | `#2A221E` | `#E6DED2` | `$lo-level-edge` `#100E0D` |
| 10 | `#6E665F` | `#3A3533` | `#E6DED2` | `$lo-level-edge` |
| 20 | `#8A5A14` | `#3D2006` | `#E6DED2` | `$lo-level-edge` |
| 30 | `#D17501` | `#6B3A08` | `#FFFFFF` | `$lo-level-edge` |
| 40 | `#C9C1B9` | `#6E6660` | `#100E0D` | `$lo-level-edge` |
| 50 | `#F5C463` | `#D17501` | `#1E0E0A` | `$lo-level-edge` |
| 60 | `#C51B14` | `#5E0F0C` | `#E6DED2` | `$lo-level-edge` |
| 70 | `#AE0D0E` | `#3A0604` | `#E6DED2` | `$lo-level-edge` |
| 80 | `#2A221E` | `#0E0B0A` | `#F5C463` | `$lo-level-edge-red` `#C51B14` |
| 90 | `#2A221E` | `#0E0B0A` | `#F5C463` | `$lo-level-edge-gold` `#E9A52B` |
| 100 | `#C51B14` | `#E9A52B` | `#E6DED2` | `$lo-level-edge` |
| 110 | `#F5C463` | `#C51B14` | `#1E0E0A` | `$lo-level-edge` |
| 120 | `#AE0D0E` | `#0E0B0A` | `#E6DED2` | `$lo-level-edge-red` |
| 130 | `#8A5A14` | `#F5C463` | `#E6DED2` | `$lo-level-edge` |
| 140 | `#2A221E` | `#E9A52B` | `#F5C463` | `$lo-level-edge-gold` |

Im Beitragsblatt ab 1.1.3 keine Leiste mehr: Name in `$lo-parchment-ink` (9,09 : 1), Level als Siegel am Avatar mit Grund
`$lo-level-seal-a` `#1A1512` → `$lo-level-seal-b` `#0E0B0A`, Ziffer `$lo-gold-light` (≥ 11,17 : 1) und dem Stufenverlauf als Ring;
ohne Avatar als Plakette. Der folgende Absatz gilt seitdem für die Leiste außerhalb des Beitragsblatts.

Name neben der Stufe: `$lo-steel` mit `$lo-gold-light` (9,77 : 1), :hover/:focus-visible `$lo-gold` (7,45 : 1) – das
Paket färbt ihn mit `--wcfSidebarText`, das im Beitragsblatt Tinte ist (vorher 1,18 : 1). Fortschrittsbalken: Spur
`$lo-meter-track` `#242222` mit Kante `$lo-meter-track-edge` `#6E665F`, Füllung `$lo-meter-fill-a` `#F43012` →
`$lo-meter-fill-b` `#C51B14` mit Innenkante `$lo-meter-fill-edge` `#FC895B`. Messwerte in §2 (37 Paare „Gamification“).

Schriften: Überschriften (`.contentTitle`, `.sectionTitle`, `.boxTitle`) `Cinzel, Georgia, "Times New Roman", serif`,
Gewicht 600; Fließtext Inter über `wcfFontFamilyGoogle` mit Systemschrift-Fallback. Größen: 15 px Text (Zeilenhöhe
1,5), 13 px klein, 20/24/28 px Überschrift/Abschnitt/Titel.

Layout: `wcfLayoutMaxWidth = 1440px`, `useFluidLayout = 1`; Gutter 24 px (≥ 1025 px), 16 px (545–1024 px),
12 px (≤ 544 px); Seitenleiste 310 px, Abstand 16 px laut `layout-specification.md` (Core: 30 px; Phase 3 hatte
versehentlich 24 px, korrigiert in Phase 4, gemessen 16 px bei 1100–1920 px).

Phase-4-Tokens (`_variables.scss`): Header 260 px Desktop / 140 px dekorativer Mobil-Kopf, Logo 220 px / 120 px,
Navigation 50 px (+ 3 px Kanten = 53 px gemessen), Willkommensbanner min. 200 px; Rahmen panel 12 px (Slice 20),
heavy 24 px (Slice 32, ≤ 768 px 12 px), Rückfallfarbe `#827970`.

Phase-5-Tokens (`_variables.scss`, Forum):

| Token | Wert | Verwendung |
|---|---|---|
| `$lo-parchment-bg` | `#DEBE90` | Rückfallfarbe der Pergamentfläche (Mittelwert der Textur `parchment-light.webp`) |
| `$lo-parchment-ink` / `-dimmed` / `-link` | `#1E0E0A` / `#4E3B2C` / `#7A110D` | Text / gedimmter Text / Links auf Pergament |
| `$lo-parchment-hover` | `rgba(30,14,10,.07)` | Hover-Fläche der Pergamentzeilen (`wcfTabularBoxBackgroundActive`) |
| `$lo-parchment-rule` | `rgba(78,59,44,.35)` | Trennlinien zwischen Pergamentzeilen |
| `$lo-node-icon-unread` / `-read` / `-fg` | `#C51B14` / `#5A3E33` / `#FFFFFF` | Forensymbol-Plakette ungelesen (goldene Kontur) / gelesen / Symbol |
| `$lo-category-bg-top` / `-bottom` / `-text` | `#34302E` / `#1A1716` / `#D8BC94` | Stahlleiste der Kategorie- und Listenköpfe |
| `$lo-code-bg` | `#0B0A09` | Codefläche (`.codeBox`) |

Pergament funktioniert über lokal umdefinierte Core-Variablen (Mixin `lo-parchment-surface`: `--wcfContentText`,
`--wcfContentDimmedText`, `--wcfContentLink*`, `--wcfContentBorder*`, `--wcfTabularBoxBackgroundActive`,
`--wcfContentBackground`), weil die Forenlisten des Core ihre Farben aus diesen Variablen beziehen. Die Textur
selbst prüft `scripts/make-derivatives.py` gegen das dunkelste Prozent ihrer Pixel (Tinte 9,67, gedimmt 5,47,
Link 5,67; mit Hover-Fläche 8,46 / 4,78 / 4,96). Syntaxhervorhebung in `.codeBox`: Werte des dunklen Core-Schemas
(Prism), weil die Core-Werte des hellen Schemas für helle Codeflächen gedacht sind (`#905` = 2,34 : 1 und
`#07a` = 3,97 : 1 auf `#0B0A09`).

Phase-6-Tokens (`_variables.scss`, Formulare, Schaltflächen, Dialoge):

| Token | Wert | Verwendung |
|---|---|---|
| `$lo-success` / `$lo-warning` / `$lo-danger` | `#145F3B` / `#E9A52B` / `#7A110D` | Opt-in-Schaltflächen `.button.loButton--success` / `--warning` (Tintentext) / `--danger` |
| `$lo-form-error` / `$lo-form-success` | `#FF4747` / `#3FB37A` | `.formError` (`--color-error`) / `.formSuccess` (`--color-success`); Core hell `#C00` = 3,03 : 1 bzw. `rgb(46,139,87)` = 4,20 : 1 auf dem Container |
| `$lo-dialog-backdrop` | `rgba(0,0,0,.66)` | `.dialog::backdrop` (Core `.34`) |
| `$lo-signature-opacity` | `0.8` | Deckkraft der Signatur ab 769 px (Core `.6`: Link gerendert 3,80 : 1) |

Phase-7-Tokens (`_variables.scss`, Responsive):

| Token | Wert | Verwendung |
|---|---|---|
| `$lo-ornament-min-viewport` | `1600px` | Dekorationen im Seitenrand erst ab dieser Viewportbreite (Fläche 1440 px; bei 1440 px reicht sie bis an den Rand); seit 8a-6 für Kappen und Kopf-Ecken |
| `$lo-ornament-size` | `80px` | *entfernt in 8a-6* (Eckornamente der Inhaltsfläche ersetzt durch den Rahmen mit Eckverzierungen) |
| `$lo-ornament-offset` | `10px` | *entfernt in 8a-6* |
| `$lo-box-parchment-padding` | `12px` | Innenabstand der Pergamentfläche in Boxen (v0.5.1, `_boxes.scss`); in der Seitenleiste seitlich/unten der Box-Innenabstand (16 bzw. 10/20 px) |
| `$lo-user-title-badge-plain` | Selektor | Rang-Plakette ohne Core-Farbklasse; Pergament auf dunklem Grund (`_messages.scss`), Stahl `#242222` mit Pergamentschrift auf Pergament (`_boxes.scss`, 8,70 : 1) |

Phase-8-Tokens (`_variables.scss`, Schaltflächen nach Mockup, `_buttons.scss`):

| Token | Wert | Verwendung |
|---|---|---|
| `$lo-btn-top` / `-bottom` | `#6B3A08` / `#3D2006` | Standard-(Sekundär-)Schaltfläche, Verlauf; Text `#E6DED2` 7,05 / 11,18 : 1 |
| `$lo-btn-stroke-top` / `-bottom` | `#FFC64D` / `#D17501` | Außenkontur als Verlauf (Mockup „Jetzt bewerben“) |
| `$lo-btn-hover-*` | `#81470B` / `#4A2808`, Kontur `#FFD77A` / `#E98C12` | `:hover` (ohne Touch), `.active`, geöffnetes Dropdown; Text weiß 7,40 / 13,14 : 1 |
| `$lo-btn-primary-top` / `-bottom` | `#CD1A14` / `#5E0F0C` | Primärschaltfläche (`.buttonPrimary`, `input[type=submit]`); Text weiß 5,59 / 13,55 : 1 |
| `$lo-btn-primary-stroke-top` / `-bottom` | `#FC895B` / `#F43012` | Außenkontur Primär |
| `$lo-btn-primary-hover-*` | `#DC2418` / `#74140E`, Kontur `#FFA47C` / `#FF4A22` | Primär `:hover`; Text weiß 4,87 / 11,36 : 1 |
| `$lo-btn-disabled-top` / `-bottom` | `#2A2725` / `#221F1D` | deaktiviert (Kontur `$lo-border`, Text Core `#7A7068`) |
| `$lo-btn-success-*` / `-warning-*` / `-danger-*` | `#1B7A4C`/`#0F4A2D` · `#F0B440`/`#C98A1C` · `#9A1610`/`#5A0C08` | Opt-in `loButton--*` (weiß 5,34 / Tinte 6,36 / weiß 8,41 : 1 am ungünstigeren Ende) |
| `$lo-btn-font-weight` | `600` | Beschriftung halbfett (Mockup); Inter ist variabel, keine synthetische Fettung |
| `$lo-btn-chamfer-width` / `-small` | `10px` / `7px` | Kantenbereich des Nine-Slice (`border-image-width`); Schräge 6,3 bzw. ca. 4,4 px |
| `$lo-btn-gap` | `8px` | Abstand zwischen nebeneinander liegenden Schaltflächen (v0.6.3; Core: Gruppen 1 px, sonst 5 px) |
| `$lo-focus-color-inset` / `$lo-focus-offset-inset` | `$lo-gold-light` / `-5px` | Fokusrahmen innen in Core-Containern mit `overflow` ≠ visible; ≥ 3,01 : 1 gegen alle Schaltflächenflächen |
| `$lo-focus-inset-scope` | `.contentInteractionButtons, .searchFilters` | diese Container (Core: `overflow: auto/hidden`) |

Phase 8a-2 – Hauptnavigation und Kopfsuche (v0.6.6, `_navigation.scss`/`_header.scss`; Farben am Mockup gemessen,
Werte in `docs/implementation-plan.md` 8a-2):

| Token | Wert | Verwendung |
|---|---|---|
| `$lo-nav-tab-inset-y` / `$lo-nav-tab-gap` | `6px` / `4px` | Reiter 38 px hoch in der 50-px-Leiste; Abstände = Ausdehnung des Fokusrahmens (Core `.boxMenu { overflow: hidden }`) |
| `$lo-nav-tab-top/-bottom`, `-stroke-top/-bottom`, `-hl` | `#2A221E` → `#0E0B0A`, Kontur `#5A4A40` → `#241B17` | inaktiver Reiter; Beschriftung 11,70 / 14,70 : 1 |
| `$lo-nav-tab-hover-*` | `#3A2E27` → `#15100E`, Kontur `#E9A52B` → `#8A5A14` | Reiter :hover / geöffnetes Untermenü; Beschriftung weiß 13,12 / 18,88 : 1, Kontur 7,45 : 1 gegen die Leiste |
| `$lo-nav-tab-active-*` | `#AE0D0E` → `#620B08`, Kontur `#FA7143` → `#D71610` | aktiver Reiter; Beschriftung weiß 7,33 / 13,37 : 1, Kontur 5,66 : 1 gegen die Leiste |
| `$lo-search-radius` / `$lo-search-rim-width` | `8px` / `2px` | Kopfsuche: Radius, Metallrand |
| `$lo-search-rim-top/-bottom` | `#A39B93` → `#6E6660` | Metallrand; unten 3,42 : 1 gegen den Seitengrund, 3,05 : 1 gegen das Feld; bei Fokus Gold (`$lo-gold-light` → `$lo-gold`) |
| `$lo-search-fill-top/-bottom` | `#0B0A0A` → `#1C1B1B` | Feld; Eingabe 12,88 : 1, Platzhalter 5,60 : 1 |
| `$lo-search-divider` / `$lo-search-segment-hover` | `#3A3533` / `rgba(255, 255, 255, 0.08)` | Trennlinie hinter der Bereichsauswahl / Hover der Segmente |

Phase 8a-3/8a-4 – Metallleiste, Ketten, Banner-Ecken, Kopf als Einheit, Suche in der Leiste (v0.6.8, überarbeitet
v0.6.11; `_navigation.scss`/`_decorations.scss`/`_hero.scss`/`_header.scss`/`_layout.scss`):

| Token | Wert | Verwendung |
|---|---|---|
| `$lo-nav-cap-width` / `$lo-nav-cap-height` | `72px` / `80px` | Endkappe (SVG `lo-nav-cap-svg`, nur Metallband, innen transparent), ragt 15 px über/unter die Leiste; Maße am Mockup abgenommen (8a-3: 60 px, eigene Kappenfarben) |
| `$lo-nav-cap-out` | `36px` | ab 1600 px: Überstand der Kappe in den Seitenrand |
| `$lo-nav-cap-clip-x` / `$lo-nav-cap-clip-tip` | `40px` / `6px` | Körper-Polygon (`clip-path`): Körper läuft bis in die Kappenspitze, Kanten liegen unter dem Kappenband |
| `$lo-nav-bar-padding-narrow` | `66px` | 1025–1599 px: Innenabstand der Leiste (Fuge der Kappe bei 62 px) |
| `$lo-nav-rail-width` | `6px` | Schiene oben/unten = Stärke des Kappenbands (1 px hell außen, 4 px Mitte, 1 px dunkel innen; 8a-3: 5 px Schiene, Kappenband 8 px) |
| `$lo-nav-bar-body` / `$lo-nav-bar-veil` | `#1F1A18` / `rgba(22, 18, 16, 0.62)` | Leistenkörper: Rückfall / Abdunklung von `metal-256.webp`; Benutzerleiste gerendert 10,96 : 1 |
| `$lo-nav-bar-rail-light/-rail/-rail-dark` | `#C9C1B9` / `#6E6660` / `#0C0A09` | Schienen und Kappenband (gleiche Farben) |
| `$lo-nav-bar-glow` | `rgba(196, 24, 15, 0.3)` | rotes Glühen um die Leiste (`.pageHeaderPanel::before`, außerhalb des `clip-path`) |
| `$lo-nav-cap-edge` | `#E0301A` | glühende Unterkante der Kappe |
| `$lo-layout-margin` | `max(0px, (100% - var(--wcfLayoutMaxWidth)) / 2)` | Seitenrand neben der Layoutbreite (CSS-Ausdruck, als Zeichenkette an scssphp vorbei) |
| `$lo-body-art-height` | `calc(100vw * 941 / 1672)` | Höhe des Seitenhintergrunds bei Viewportbreite; unten 30 % Verlauf in den Grundton |
| `$lo-header-art-mask` | `radial-gradient(ellipse 40% 115% at 50% 0%, #000 55%, transparent 100%)` | Maske des Kopfbilds: blendet dessen Säulen/Banner und Unterkante aus |
| `$lo-search-inline-min-viewport` | `1280px` | ab hier Suchfeld dauerhaft in der Leiste; darunter Overlay wie 8a-2 |
| `$lo-search-inline-width` / `-height` / `-gap` | `320px` / `36px` / `12px` | dauerhaftes Suchfeld (zwischen den Schienen) / Abstand zur Benutzerleiste |
| `$lo-chain-width` / `$lo-chain-height` | `42px` / `623px` | *entfernt in 8a-6* (lange Seitenkette `chain-long.webp`, ersetzt durch die Kopf-Ecken) |
| `$lo-chain-end` | `290px` | *entfernt in 8a-6* |
| `$lo-chain-center` / `$lo-chain-inset` | `0.45` / `64px` | Mitte der Kette = max(Rand × 0,45, Rand − 64 px); seit 8a-6 für die Kette der Kopf-Ecken |
| `$lo-hero-ornament-size` / `-offset` | `64px` / `4px` | *entfernt in 8a-6* (Banner trägt den Rahmen mit Eckverzierungen) |

Phase 8a-5 – Seitenleisten-Boxen, Benutzerleiste als Reiter, Footer nach Mockup (v0.6.14, `_sidebar.scss`/
`_boxes.scss`/`_navigation.scss`/`_footer.scss`; Bilder aus `docs/asset-addendum-step-10.md`, Ableitungen in
`scripts/make-derivatives.py`):

| Token | Wert | Verwendung |
|---|---|---|
| `$lo-box-frame-slice` / `-image-width` / `-outset` | `56` / `28px` / `8px` | Nine-Slice `frames/sidebar-frame-9slice.webp` (160 × 160 px, Ecken 56 px) als `border-image`, 2x-Dichte, 8 px nach außen |
| `$lo-box-frame-width-y` / `-x` | `9px` / `8px` | Rahmenstärke im Layout (Innenlinie des Rahmens) |
| `$lo-box-frame-fallback` / `$lo-box-bg` | `#6E665F` / `#181817` | Rückfall-Rahmenfarbe ohne Bild / Boxfläche (Innenfläche des gelieferten Rahmens, Mittel RGB 24,24,23) |
| `$lo-box-plate-height` | `38px` | Titelschild (`frames/sidebar-title-plate.webp`, 3-Slice mit `fill`) |
| `$lo-box-plate-slice-left/-right`, `$lo-box-plate-cap-left/-right` | `39`/`39`, `19.5px`/`19.5px` | Spitzen des Schilds (Bildpixel / CSS-px bei 2x); seit 0.6.28 symmetrisch (bis 0.6.27 rechts `33`/`16.5px`) |
| `$lo-box-plate-left` | `12px` | Schild beginnt 12 px innerhalb der Außenkante des Rahmens |
| `$lo-box-plate-raise` | `12px` | Schild-Oberkante über der Außenkante des Rahmens (seit 0.6.30; bis 0.6.28 `1px`): Leiste läuft wie im Original in die rechte Spitze; Seitenleiste `padding-top` = Wert + 3 px |
| `$lo-box-plate-glow` | `drop-shadow(0 -1.5px 1.5px rgba(190, 25, 18, 0.8))` | rotes Glühen an der Oberseite des Schilds wie an der Außenkante des Rahmens (seit 0.6.30) |
| `$lo-box-plate-text` / `-text-hover` | `#F3E9D8` / `$lo-gold-light` | Titel auf dem Schild (Inter 17 px, 700); gerendert 8,66–8,80 : 1 |
| `$lo-user-tab-padding-x` / `-icon` / `-icon-font` / `-avatar` | `12px` / `24px` / `20px` / `26px` | Benutzerleiste als Reiter (Form und Farben wie Hauptmenü-Reiter) |
| `$lo-footer-bg-line-ratio` | `6.90608%` | obere Metalllinie der Szene `footer-background.webp` (Zeile 150 von 2172 px), Anteil der Breite |
| `$lo-footer-bar-width` / `-height` / `-band-center` | `560px` / `85.5px` / `32px` | Zierleiste mit Wappen (`footer-bar-560.webp`); Mitte des Bands 32 px unter der Oberkante |
| `$lo-footer-edge-center` | `6px` | Mitte des 12-px-Rahmens der Inhaltsfläche über deren Unterkante (Linie und Zierleiste liegen dort) |
| `$lo-footer-row-gap` | `62px` | Abstand Linie → Textzeile des Footers |
| `$lo-footer-link` / `-link-hover` / `-text` | `#E6D9C3` / `$lo-gold-light` / `#B9B2A8` | Footer-Links / Hover / Text; gerendert auf der Szene Links 12,94–13,23, Copyright 8,14 (fett 5,91) : 1 |
| `$lo-footer-link-gap` | `28px` | Abstand der Footer-Links |

Phase 8a-6 – Kopf-Ecken, Rahmen mit Eckverzierungen für Inhaltsfläche und Banner (v0.6.19, `_decorations.scss`/
`_frames.scss`/`_hero.scss`/`_pages.scss`; entfernt: `$lo-frame-heavy`/`$lo-frame-heavy-slice`, Ketten- und
Ornament-Tokens, siehe oben):

| Token | Wert | Verwendung |
|---|---|---|
| `$lo-corner-size` | `min(760px, 42.5vw)` | Breite der Kopf-Ecken (`header-corner-*-1064.webp`, 1,4x); unter 1789 px mit der Viewportbreite, damit die Speerspitze in den Seitenrand passt (1600 px: 680 px) |
| `$lo-corner-height-ratio` | `0.94099` | Höhe : Breite der Ableitung (1180 / 1254) |
| `$lo-corner-top-ratio` | `-0.15789` | Oberkante über der Seite (−120 px bei 760 px); Spitze 589 px unter der Seitenoberkante |
| `$lo-corner-chain-left-ratio` / `-right-ratio` | `0.17065` / `0.16268` | Mitte der Kette vom linken bzw. rechten Bildrand (Original x 214 bzw. 1254 − 1050, gemessen) |
| `$lo-frame-ornate-image-width` / `-outset` / `-width` | `42px` / `12px` / `12px` | Rahmen `sidebar-frame-9slice.webp` 1,5-fach auf Inhaltsfläche und Banner; Metallband 0–11 px innerhalb der Außenkante = bisherige Rahmenstärke 12 px |

Mixin `lo-frame-ornate($image-width, $outset, $width)` (`_mixins.scss`, ersetzt `lo-frame-heavy`): Nine-Slice
`frames/sidebar-frame-9slice.webp` (Slice 56, stretch, `background-clip: padding-box`, Rückfallfarbe
`$lo-box-frame-fallback`, `border-radius: 0`); Standardwerte = Seitenleisten-Boxen (28 px / 8 px / 9 px 8 px).

Phase 8c – Beiträge auf Pergament (v0.6.4, `_messages.scss`; Overlays liegen über der Textur):

| Token | Wert | Verwendung |
|---|---|---|
| `$lo-post-sidebar-veil` | `rgba(30, 14, 10, 0.08)` | Autorenspalte als getönte Spalte des Beitragsblatts; Tinte 9,09, gedimmt 5,14, Benutzername 5,33 : 1 |
| `$lo-post-zebra` | `rgba(30, 14, 10, 0.05)` | jede zweite Tabellenzeile im Beitrag; Tinte 9,60, Link 5,63 : 1 |
| `$lo-post-meter-track` | `rgba(30, 14, 10, 0.18)` | Umfrage: Balkenbahn; Balken `$lo-red-dark` 4,32 : 1 (`$lo-red` nur 2,34 : 1) |
| `$lo-post-sheet-shadow` | `inset 0 0 18px rgba(60,35,15,.28), 0 2px 8px rgba(0,0,0,.45)` | Blattschatten (Innenschatten wie Themenliste) |
| `$lo-signature-opacity-parchment` | `0.85` | Signatur im Blatt ab 769 px; Link 4,88 : 1 (0,8 ergäbe 4,45 : 1) |

Mixin `lo-dark-content-vars` (`_mixins.scss`): stellt in dunklen Einlagen des Blatts (Codeblock, Bearbeiten im
Beitrag) die von `lo-parchment-surface` umdefinierten Inhaltsvariablen auf die Werte aus `variables.base.xml` zurück
und setzt den Fokusring wieder in Gold.

Erwähnung im Blatt (v0.6.5): Der Core färbt `.userMention` mit `--wcfSidebarBackground`/`--wcfSidebarLink`; weil das
Blatt die Sidebar-Variablen für die Autorenspalte auf Tinte/Dunkelrot umstellt, setzt die Erwähnung (auch im Editor,
`.ck.ck-content .mention`) sie lokal auf `$lo-steel`, `$lo-gold`, `$lo-gold-light` zurück: Gold auf Stahl 7,45 : 1
(Gate und gerendert), Hellgold auf Stahl (:hover) 9,77 : 1, Stahlmarke vs. Pergament 8,95 : 1; ohne Unterstreichung (der Chip ist das
zweite Merkmal nach WCAG 1.4.1).

Farbwerte am Mockup gemessen (Pixel von „Jetzt bewerben“ und „Anmelden“ in `reference/design-mockup.png`: Sekundär
Fläche `#6B2D03` → `#3E2006`, Kontur `#FFC64D` → `#D17501`; Primär Fläche `#CD1012` → `#490D0C`, Kontur `#FC895B` →
`#F43012`) und für die Textkontraste angepasst (Sekundär oben etwas heller/weniger rot, Primär unten etwas heller).

Entscheidungen Phase 7: Rahmen der Seitenleisten-Boxen ≤ 768 px 8 statt 12 px (wie Forenkategorien und
Themenlisten; *abgelöst in 8a-5: Nine-Slice-Rahmen 9/8 px auf allen Breiten*); Reiter ≤ 768 px 14 px mit 0,03 em Laufweite (Core 20 px; gemessen 8,39 : 1); kein Seitenhintergrund-
bild ≤ 1024 px (nur `$lo-obsidian`); dekorativer Kopf ≤ 1024 px mit verkleinerter Bildableitung.
Nachtrag v0.5.1: alle Inhaltsboxen mit Pergament-Inhalt (Vorgabe des Projektverantwortlichen, Abweichung vom Mockup);
Ausnahmen Willkommensbanner, Status-Boxen, Tabellen-Boxen.

Entscheidungen Phase 6:
- `html { color-scheme: dark }`: Ohne `hasDarkMode` liefert der Core immer `data-color-scheme="light"` und setzt
  `color-scheme: dark` nur im dunklen Schema; native Bedienelemente (Checkboxen, Radios, Select-Pfeile,
  Scrollleisten) erschienen deshalb hell. Zusätzlich `accent-color: $lo-red` für Checkbox, Radio, Range, Progress,
  Meter.
- Schaltflächen behalten die nativen Farben (`wcfButton*`); dazu ein dezenter Verlauf und eine 1-px-Kontur
  `$lo-border-strong` (3,17 : 1 zum Container, behebt das info-Paar „Schaltflächenfläche vs. Container“).
  *Abgelöst in Phase 8 (v0.6.0) durch die Mockup-Form; die nativen Variablen bleiben für Core-Ausnahmen.*
  Success/Warning/Danger gibt es im Core nicht als Schaltflächenklasse; die Klassen `loButton--*` sind eigene
  Opt-in-Klassen für eigene Inhalte (z. B. CMS-Boxen), der Core verwendet sie nicht.
- Kontrollfeld-Gruppen (`.flexibleButtonGroup`, z. B. Ja/Nein) auf Schaltflächenfarben statt Core-Hellgrau
  (`#CFD8DC`/`#212121`).
- Titelbild: `<coverPhoto>` in `style.xml` (Ableitung `cover-photo.jpg`, `asset-manifest.md`); Profil- und
  Mitgliederkarten ohne eigenes Titelbild zeigen es statt des Core-Standardbilds.

## 2. Kontrastmessung (`python3 -I scripts/check-contrast.py --markdown`)

Text ≥ 4,5 : 1, UI-Konturen und Fokus ≥ 3 : 1 (WCAG 2.x, 1.4.3/1.4.11). „info“ = nur berichtet (deaktivierte
Elemente sind nach 1.4.3 ausgenommen; die übrigen info-Paare sind unten begründet).

| Vordergrund | Hintergrund | Kontext | Verhältnis | Soll | Ergebnis |
|---|---|---|---:|---:|:-:|
| `ContentText` #E6DED2 | `ContentBackground` #100E0D | Fließtext auf Seitengrund | 14.44 | 4.5 | ok |
| `ContentText` #E6DED2 | `ContentContainerBackground` #1A1716 | Fließtext in Containern | 13.36 | 4.5 | ok |
| `ContentDimmedText` #A39B90 | `ContentBackground` #100E0D | gedimmter Text | 7.01 | 4.5 | ok |
| `ContentDimmedText` #A39B90 | `ContentContainerBackground` #1A1716 | gedimmter Text in Containern | 6.49 | 4.5 | ok |
| `ContentLink` #E9A52B | `ContentBackground` #100E0D | Link | 9.06 | 4.5 | ok |
| `ContentLink` #E9A52B | `ContentContainerBackground` #1A1716 | Link in Containern | 8.39 | 4.5 | ok |
| `ContentLinkActive` #F5C463 | `ContentContainerBackground` #1A1716 | Link :hover | 11.00 | 4.5 | ok |
| `ContentDimmedLink` #B9B2A8 | `ContentContainerBackground` #1A1716 | gedimmter Link | 8.49 | 4.5 | ok |
| `ContentHeadlineText` #E6DED2 | `ContentContainerBackground` #1A1716 | Überschrift | 13.36 | 4.5 | ok |
| `ContentHeadlineLinkActive` #E9A52B | `ContentContainerBackground` #1A1716 | Überschriften-Link :hover | 8.39 | 4.5 | ok |
| `TabularBoxHeadline` #E9A52B | `ContentContainerBackground` #1A1716 | Tabellenkopf | 8.39 | 4.5 | ok |
| `ButtonText` #E6DED2 | `ButtonBackground` #3A3533 | Schaltfläche | 9.06 | 4.5 | ok |
| `ButtonTextActive` #FFFFFF | `ButtonBackgroundActive` #4A4340 | Schaltfläche :hover | 9.69 | 4.5 | ok |
| `ButtonPrimaryText` #FFFFFF | `ButtonPrimaryBackground` #C51B14 | Primärschaltfläche | 5.93 | 4.5 | ok |
| `ButtonPrimaryTextActive` #FFFFFF | `ButtonPrimaryBackgroundActive` #A01510 | Primärschaltfläche :hover | 8.05 | 4.5 | ok |
| `ButtonDisabledText` #7A7068 | `ButtonDisabledBackground` #2A2725 | deaktiviert (ausgenommen) | 3.07 | – | info |
| `DropdownText` #E6DED2 | `DropdownBackground` #242222 | Dropdown | 11.86 | 4.5 | ok |
| `DropdownLink` #E6DED2 | `DropdownBackground` #242222 | Dropdown-Link | 11.86 | 4.5 | ok |
| `DropdownLinkActive` #FFFFFF | `DropdownBackgroundActive` #3A3533 | Dropdown-Link :hover | 12.09 | 4.5 | ok |
| `EditorButtonText` #E6DED2 | `EditorButtonBackground` #3A3533 | Editor-Schaltfläche | 9.06 | 4.5 | ok |
| `EditorButtonTextActive` #FFFFFF | `EditorButtonBackgroundActive` #4A4340 | Editor-Schaltfläche :hover | 9.69 | 4.5 | ok |
| `EditorButtonTextDisabled` #7A7068 | `EditorButtonBackground` #3A3533 | Editor deaktiviert (ausgenommen) | 2.50 | – | info |
| `FooterText` #B9B2A8 | `FooterBackground` #0B0A09 | Footer | 9.42 | 4.5 | ok |
| `FooterLink` #E9A52B | `FooterBackground` #0B0A09 | Footer-Link | 9.31 | 4.5 | ok |
| `FooterLinkActive` #F5C463 | `FooterBackground` #0B0A09 | Footer-Link :hover | 12.21 | 4.5 | ok |
| `FooterHeadlineText` #E6DED2 | `FooterBackground` #0B0A09 | Footer-Überschrift | 14.83 | 4.5 | ok |
| `FooterBoxText` #B9B2A8 | `FooterBoxBackground` #1A1716 | Footer-Box | 8.49 | 4.5 | ok |
| `FooterBoxLink` #E9A52B | `FooterBoxBackground` #1A1716 | Footer-Box-Link | 8.39 | 4.5 | ok |
| `FooterBoxHeadlineText` #E6DED2 | `FooterBoxBackground` #1A1716 | Footer-Box-Überschrift | 13.36 | 4.5 | ok |
| `FooterCopyrightText` #B9B2A8 | `FooterCopyrightBackground` #070605 | Copyright | 9.64 | 4.5 | ok |
| `FooterCopyrightLink` #E6DED2 | `FooterCopyrightBackground` #070605 | Copyright-Link | 15.18 | 4.5 | ok |
| `HeaderText` #E6DED2 | `HeaderBackground` #100E0D | Header | 14.44 | 4.5 | ok |
| `HeaderLink` #E6DED2 | `HeaderBackground` #100E0D | Header-Link | 14.44 | 4.5 | ok |
| `HeaderLinkActive` #E9A52B | `HeaderBackground` #100E0D | Header-Link :hover | 9.06 | 4.5 | ok |
| `HeaderMenuLink` #E6DED2 | `HeaderMenuLinkBackground` #242222 | Hauptmenü | 11.86 | 4.5 | ok |
| `HeaderMenuLinkActive` #FFFFFF | `HeaderMenuLinkBackgroundActive` #C51B14 | Hauptmenü aktiv | 5.93 | 4.5 | ok |
| `HeaderMenuDropdownLink` #E6DED2 | `HeaderMenuDropdownBackground` #242222 | Hauptmenü-Dropdown | 11.86 | 4.5 | ok |
| `HeaderMenuDropdownLinkActive` #FFFFFF | `HeaderMenuDropdownBackgroundActive` #3A3533 | Hauptmenü-Dropdown :hover | 12.09 | 4.5 | ok |
| `HeaderSearchBoxText` #E6DED2 | `HeaderSearchBoxBackground` #1A1716 | Suchfeld | 13.36 | 4.5 | ok |
| `HeaderSearchBoxPlaceholder` #9A9288 | `HeaderSearchBoxBackground` #1A1716 | Suchfeld-Platzhalter | 5.81 | 4.5 | ok |
| `InputText` #E6DED2 | `InputBackground` #171413 | Eingabefeld | 13.74 | 4.5 | ok |
| `InputTextActive` #FFFFFF | `InputBackgroundActive` #1E1A19 | Eingabefeld :focus | 17.26 | 4.5 | ok |
| `InputPlaceholder` #9A9288 | `InputBackground` #171413 | Platzhalter | 5.97 | 4.5 | ok |
| `InputLabel` #D8BC94 | `ContentContainerBackground` #1A1716 | Feldbeschriftung | 9.80 | 4.5 | ok |
| `InputLabel` #D8BC94 | `ContentBackground` #100E0D | Feldbeschriftung auf Seitengrund | 10.58 | 4.5 | ok |
| `InputDisabledText` #7A7068 | `InputDisabledBackground` #221F1E | Eingabe deaktiviert (ausgenommen) | 3.39 | – | info |
| `InputBorder` #6E665F | `InputBackground` #171413 | Feldkontur | 3.25 | 3.0 | ok |
| `InputBorderActive` #E9A52B | `InputBackground` #171413 | Feldkontur :focus | 8.62 | 3.0 | ok |
| `NavigationText` #A39B90 | `NavigationBackground` #1A1716 | Breadcrumbs-Text | 6.49 | 4.5 | ok |
| `NavigationLink` #B9B2A8 | `NavigationBackground` #1A1716 | Breadcrumbs-Link | 8.49 | 4.5 | ok |
| `NavigationLinkActive` #E9A52B | `NavigationBackground` #1A1716 | Breadcrumbs-Link :hover | 8.39 | 4.5 | ok |
| `SidebarText` #B9B2A8 | `SidebarBackground` #242222 | Seitenleiste | 7.53 | 4.5 | ok |
| `SidebarLink` #E9A52B | `SidebarBackground` #242222 | Seitenleisten-Link | 7.45 | 4.5 | ok |
| `SidebarLinkActive` #F5C463 | `SidebarBackground` #242222 | Seitenleisten-Link :hover | 9.77 | 4.5 | ok |
| `SidebarHeadlineText` #E9A52B | `SidebarBackground` #242222 | Seitenleisten-Überschrift | 7.45 | 4.5 | ok |
| `SidebarDimmedText` #A39B90 | `SidebarBackground` #242222 | Seitenleiste gedimmt | 5.76 | 4.5 | ok |
| `SidebarDimmedLink` #B9B2A8 | `SidebarBackground` #242222 | Seitenleiste gedimmter Link | 7.53 | 4.5 | ok |
| `StatusErrorText` #F2C9C4 | `StatusErrorBackground` #4A100C | Fehlermeldung | 10.16 | 4.5 | ok |
| `StatusErrorLink` #FFFFFF | `StatusErrorBackground` #4A100C | Fehlermeldung-Link | 15.32 | 4.5 | ok |
| `StatusInfoText` #C6E2EA | `StatusInfoBackground` #10303A | Hinweis | 10.27 | 4.5 | ok |
| `StatusInfoLink` #FFFFFF | `StatusInfoBackground` #10303A | Hinweis-Link | 13.95 | 4.5 | ok |
| `StatusSuccessText` #C3E6D2 | `StatusSuccessBackground` #0F3A26 | Erfolg | 9.42 | 4.5 | ok |
| `StatusSuccessLink` #FFFFFF | `StatusSuccessBackground` #0F3A26 | Erfolg-Link | 12.70 | 4.5 | ok |
| `StatusWarningText` #F2DDB0 | `StatusWarningBackground` #4A3208 | Warnung | 8.99 | 4.5 | ok |
| `StatusWarningLink` #FFFFFF | `StatusWarningBackground` #4A3208 | Warnung-Link | 11.99 | 4.5 | ok |
| `TooltipText` #FFFFFF | `TooltipBackground` #020101 | Tooltip | 20.85 | 4.5 | ok |
| `UserMenuText` #E6DED2 | `UserMenuBackground` #242222 | Benutzermenü | 11.86 | 4.5 | ok |
| `UserMenuTextDimmed` #A39B90 | `UserMenuBackground` #242222 | Benutzermenü gedimmt | 5.76 | 4.5 | ok |
| `UserMenuTextActive` #FFFFFF | `UserMenuBackgroundActive` #3A3533 | Benutzermenü :hover | 12.09 | 4.5 | ok |
| `Fokus` #E9A52B | `ContentBackground` #100E0D | Fokusring auf Seitengrund | 9.06 | 3.0 | ok |
| `Fokus` #E9A52B | `ContentContainerBackground` #1A1716 | Fokusring in Containern | 8.39 | 3.0 | ok |
| `Fokus` #E9A52B | `SidebarBackground` #242222 | Fokusring in der Seitenleiste | 7.45 | 3.0 | ok |
| `Fokus` #E9A52B | `HeaderMenuLinkBackgroundActive` #C51B14 | Fokusring auf rotem Menüpunkt | 2.79 | – | info |
| `ButtonBackground` #3A3533 | `ContentContainerBackground` #1A1716 | Schaltflächenfläche vs. Container (Beschriftung trägt die Erkennbarkeit) | 1.47 | – | info |
| `ToggleButtonBackground` #7A7068 | `ContentContainerBackground` #1A1716 | Schalter (aus) vs. Container | 3.69 | 3.0 | ok |
| `ToggleButtonBackgroundActive` #1A7A4C | `ContentContainerBackground` #1A1716 | Schalter (an) vs. Container | 3.34 | 3.0 | ok |
| `$lo-parchment-ink` #1E0E0A | `$lo-parchment-bg` #DEBE90 | Pergament: Text | 10.58 | 4.5 | ok |
| `$lo-parchment-dimmed` #4E3B2C | `$lo-parchment-bg` #DEBE90 | Pergament: gedimmter Text | 5.98 | 4.5 | ok |
| `$lo-parchment-link` #7A110D | `$lo-parchment-bg` #DEBE90 | Pergament: Link | 6.21 | 4.5 | ok |
| `$lo-parchment-ink` #1E0E0A | `$lo-parchment-bg+hover` #D1B287 | Pergament :hover: Text | 9.29 | 4.5 | ok |
| `$lo-parchment-dimmed` #4E3B2C | `$lo-parchment-bg+hover` #D1B287 | Pergament :hover: gedimmter Text | 5.25 | 4.5 | ok |
| `$lo-parchment-link` #7A110D | `$lo-parchment-bg+hover` #D1B287 | Pergament :hover: Link | 5.45 | 4.5 | ok |
| `$lo-node-icon-fg` #FFFFFF | `$lo-node-icon-unread` #C51B14 | Forensymbol ungelesen | 5.93 | 3.0 | ok |
| `$lo-node-icon-fg` #FFFFFF | `$lo-node-icon-read` #5A3E33 | Forensymbol gelesen | 9.67 | 3.0 | ok |
| `$lo-node-icon-unread` #C51B14 | `$lo-parchment-bg` #DEBE90 | Plakette ungelesen vs. Pergament | 3.35 | 3.0 | ok |
| `$lo-node-icon-read` #5A3E33 | `$lo-parchment-bg` #DEBE90 | Plakette gelesen vs. Pergament | 5.47 | 3.0 | ok |
| `$lo-category-text` #D8BC94 | `$lo-category-bg-top` #34302E | Kategoriekopf (helle Kante) | 7.18 | 4.5 | ok |
| `$lo-category-text` #D8BC94 | `$lo-category-bg-bottom` #1A1716 | Kategoriekopf (dunkle Kante) | 9.80 | 4.5 | ok |
| `Fokus` #E9A52B | `$lo-parchment-bg` #DEBE90 | Fokusring auf Pergament (eigener dunkler Ring, siehe unten) | 1.20 | – | info |
| `$lo-parchment-ink` #1E0E0A | `$lo-parchment-bg` #DEBE90 | Fokusring auf Pergament (Tintenfarbe) | 10.58 | 3.0 | ok |
| `#8292a2` #8292A2 | `$lo-code-bg` #0B0A09 | Code: Kommentar/Prolog/Doctype/CDATA | 6.20 | 4.5 | ok |
| `#f8f8f2` #F8F8F2 | `$lo-code-bg` #0B0A09 | Code: Satzzeichen/Operator/Entity/URL/Variable | 18.56 | 4.5 | ok |
| `#f92672` #F92672 | `$lo-code-bg` #0B0A09 | Code: Property/Tag/Konstante/Symbol/deleted | 5.23 | 4.5 | ok |
| `#ae81ff` #AE81FF | `$lo-code-bg` #0B0A09 | Code: Boolean/Zahl | 6.96 | 4.5 | ok |
| `#a6e22e` #A6E22E | `$lo-code-bg` #0B0A09 | Code: Selektor/Attributname/String/Char/Builtin/inserted | 12.75 | 4.5 | ok |
| `#e6db74` #E6DB74 | `$lo-code-bg` #0B0A09 | Code: At-Rule/Attributwert/Funktion/Klassenname | 13.89 | 4.5 | ok |
| `#66d9ef` #66D9EF | `$lo-code-bg` #0B0A09 | Code: Schlüsselwort | 12.00 | 4.5 | ok |
| `#fd971f` #FD971F | `$lo-code-bg` #0B0A09 | Code: Regex/important | 9.06 | 4.5 | ok |
| `$lo-form-error` #FF4747 | `ContentContainerBackground` #1A1716 | Formular: Beschriftung im Fehlerzustand | 5.30 | 4.5 | ok |
| `$lo-form-success` #3FB37A | `ContentContainerBackground` #1A1716 | Formular: Beschriftung im Erfolgszustand | 6.74 | 4.5 | ok |
| `$lo-form-error` #FF4747 | `ContentBackground` #100E0D | Formular: Pflichtfeld-Sternchen auf Seitengrund | 5.73 | 4.5 | ok |
| `StatusErrorText` #F2C9C4 | `StatusErrorBackground` #4A100C | Formular: Fehlermeldung unter dem Feld (.innerError) | 10.16 | 4.5 | ok |
| `ButtonText` #E6DED2 | `$lo-btn-top` #6B3A08 | Schaltfläche (Verlauf oben) | 7.05 | 4.5 | ok |
| `ButtonText` #E6DED2 | `$lo-btn-bottom` #3D2006 | Schaltfläche (Verlauf unten) | 11.18 | 4.5 | ok |
| `ButtonTextActive` #FFFFFF | `$lo-btn-hover-top` #81470B | Schaltfläche :hover (Verlauf oben) | 7.40 | 4.5 | ok |
| `ButtonTextActive` #FFFFFF | `$lo-btn-hover-bottom` #4A2808 | Schaltfläche :hover (Verlauf unten) | 13.14 | 4.5 | ok |
| `ButtonPrimaryText` #FFFFFF | `$lo-btn-primary-top` #CD1A14 | Primärschaltfläche (Verlauf oben) | 5.59 | 4.5 | ok |
| `ButtonPrimaryText` #FFFFFF | `$lo-btn-primary-bottom` #5E0F0C | Primärschaltfläche (Verlauf unten) | 13.55 | 4.5 | ok |
| `ButtonPrimaryTextActive` #FFFFFF | `$lo-btn-primary-hover-top` #DC2418 | Primärschaltfläche :hover (Verlauf oben) | 4.87 | 4.5 | ok |
| `ButtonPrimaryTextActive` #FFFFFF | `$lo-btn-primary-hover-bottom` #74140E | Primärschaltfläche :hover (Verlauf unten) | 11.36 | 4.5 | ok |
| `ButtonDisabledText` #7A7068 | `$lo-btn-disabled-top` #2A2725 | deaktiviert, Verlauf oben (ausgenommen) | 3.07 | – | info |
| `$lo-focus-color-inset` #F5C463 | `$lo-btn-top` #6B3A08 | innerer Fokusrahmen auf Schaltfläche | 5.80 | 3.0 | ok |
| `$lo-focus-color-inset` #F5C463 | `$lo-btn-hover-top` #81470B | innerer Fokusrahmen auf Schaltfläche :hover | 4.56 | 3.0 | ok |
| `$lo-focus-color-inset` #F5C463 | `$lo-btn-primary-top` #CD1A14 | innerer Fokusrahmen auf Primärschaltfläche | 3.45 | 3.0 | ok |
| `$lo-focus-color-inset` #F5C463 | `$lo-btn-primary-hover-top` #DC2418 | innerer Fokusrahmen auf Primärschaltfläche :hover | 3.01 | 3.0 | ok |
| `$lo-btn-stroke-bottom` #D17501 | `ContentContainerBackground` #1A1716 | Schaltflächenkontur (unten) vs. Container | 5.31 | 3.0 | ok |
| `$lo-btn-primary-stroke-bottom` #F43012 | `ContentContainerBackground` #1A1716 | Primärkontur (unten) vs. Container | 4.48 | 3.0 | ok |
| `#ffffff` #FFFFFF | `$lo-btn-success-top` #1B7A4C | Schaltfläche loButton--success (Verlauf oben) | 5.34 | 4.5 | ok |
| `#ffffff` #FFFFFF | `$lo-btn-success-bottom` #0F4A2D | Schaltfläche loButton--success (Verlauf unten) | 10.31 | 4.5 | ok |
| `$lo-ink` #1E0E0A | `$lo-btn-warning-top` #F0B440 | Schaltfläche loButton--warning (Verlauf oben) | 10.07 | 4.5 | ok |
| `$lo-ink` #1E0E0A | `$lo-btn-warning-bottom` #C98A1C | Schaltfläche loButton--warning (Verlauf unten) | 6.36 | 4.5 | ok |
| `#ffffff` #FFFFFF | `$lo-btn-danger-top` #9A1610 | Schaltfläche loButton--danger (Verlauf oben) | 8.41 | 4.5 | ok |
| `#ffffff` #FFFFFF | `$lo-btn-danger-bottom` #5A0C08 | Schaltfläche loButton--danger (Verlauf unten) | 14.09 | 4.5 | ok |
| `$lo-red` #C51B14 | `ContentContainerBackground` #1A1716 | Fehlerseite: Symbol | 3.01 | 3.0 | ok |
| `ButtonPrimaryText` #FFFFFF | `ButtonPrimaryBackground` #C51B14 | Seitennavigation: aktuelle Seite | 5.93 | 4.5 | ok |
| `ContentText@$lo-signature-opacity` #BDB6AC | `ContentContainerBackground` #1A1716 | Signatur: Text (Deckkraft) | 8.87 | 4.5 | ok |
| `ContentLink@$lo-signature-opacity` #C08927 | `ContentContainerBackground` #1A1716 | Signatur: Link (Deckkraft) | 5.81 | 4.5 | ok |
| `$lo-parchment` #D8BC94 | `$lo-steel` #242222 | Box auf Pergament: Rang-Plakette | 8.70 | 4.5 | ok |
| `$lo-parchment` #D8BC94 | `$lo-steel` #242222 | Artikel: Tabellenkopf | 8.70 | 4.5 | ok |
| `$lo-parchment-bg` #DEBE90 | `$lo-parchment-ink` #1E0E0A | Artikelkarte: Plakette auf Bild (Ring : Tinte, Soll √9 = 3) | 10.58 | 9.0 | ok |
| `#eeffee` #EEFFEE | `$lo-parchment-ink` #1E0E0A | Artikelkarte: Plakette .green auf Bild (Ring : Tinte) | 17.97 | 9.0 | ok |
| `#ffeeee` #FFEEEE | `$lo-parchment-ink` #1E0E0A | Artikelkarte: Plakette .red auf Bild (Ring : Tinte) | 16.68 | 9.0 | ok |
| `$lo-parchment-dimmed` #4E3B2C | `$lo-parchment-bg` #DEBE90 | Slideshow: Auswahlbalken | 5.98 | 3.0 | ok |
| `$lo-red-dark` #7A110D | `$lo-parchment-bg` #DEBE90 | Slideshow: Auswahlbalken aktiv/:hover | 6.21 | 3.0 | ok |
| `$lo-parchment-ink` #1E0E0A | `$lo-parchment-bg` #DEBE90 | Box auf Pergament: Überschrift/Kartentitel | 10.58 | 4.5 | ok |
| `$lo-parchment-link` #7A110D | `$lo-parchment-bg` #DEBE90 | Box auf Pergament: Kartentitel :hover | 6.21 | 4.5 | ok |
| `$lo-parchment-ink` #1E0E0A | `$lo-parchment-bg+$lo-post-sidebar-veil` #CFB085 | Beitrag: Autorenspalte Text | 9.09 | 4.5 | ok |
| `$lo-parchment-dimmed` #4E3B2C | `$lo-parchment-bg+$lo-post-sidebar-veil` #CFB085 | Beitrag: Autorenspalte gedimmt (Credits) | 5.14 | 4.5 | ok |
| `$lo-parchment-link` #7A110D | `$lo-parchment-bg+$lo-post-sidebar-veil` #CFB085 | Beitrag: Autorenspalte Benutzername | 5.33 | 4.5 | ok |
| `$lo-parchment-ink` #1E0E0A | `$lo-parchment-bg+$lo-post-sidebar-veil` #CFB085 | Beitrag: Fokusring in der Autorenspalte | 9.09 | 3.0 | ok |
| `$lo-parchment-ink` #1E0E0A | `$lo-parchment-bg+$lo-post-zebra` #D4B589 | Beitrag: Tabellenzeile (Zebra) | 9.60 | 4.5 | ok |
| `$lo-parchment-link` #7A110D | `$lo-parchment-bg+$lo-post-zebra` #D4B589 | Beitrag: Link in Tabellenzeile (Zebra) | 5.63 | 4.5 | ok |
| `$lo-parchment-ink@$lo-signature-opacity-parchment` #3B281E | `$lo-parchment-bg` #DEBE90 | Beitrag: Signatur Text (Deckkraft) | 7.87 | 4.5 | ok |
| `$lo-parchment-link@$lo-signature-opacity-parchment` #892B21 | `$lo-parchment-bg` #DEBE90 | Beitrag: Signatur Link (Deckkraft) | 4.88 | 4.5 | ok |
| `$lo-red-dark` #7A110D | `$lo-parchment-bg+$lo-post-meter-track` #BB9E78 | Beitrag: Umfragebalken vs. Bahn | 4.32 | 3.0 | ok |
| `$lo-post-meter-track` #BB9E78 | `$lo-parchment-bg` #DEBE90 | Beitrag: Umfrage-Balkenbahn vs. Pergament (dekorativ) | 1.43 | – | info |
| `$lo-red-dark` #7A110D | `$lo-parchment-bg+hover` #D1B287 | Beitrag: Zitatkante (dekorativ, Zitat hat Symbol und Titel) | 5.45 | – | info |
| `$lo-btn-bottom` #3D2006 | `$lo-parchment-bg` #DEBE90 | Beitrag: Schaltflächenfüllung (unten) vs. Pergament | 8.44 | 3.0 | ok |
| `$lo-btn-primary-bottom` #5E0F0C | `$lo-parchment-bg` #DEBE90 | Beitrag: Primärfüllung (unten) vs. Pergament | 7.66 | 3.0 | ok |
| `$lo-gold` #E9A52B | `$lo-steel` #242222 | Beitrag: Erwähnung (Marke) | 7.45 | 4.5 | ok |
| `$lo-gold-light` #F5C463 | `$lo-steel` #242222 | Beitrag: Erwähnung :hover | 9.77 | 4.5 | ok |
| `$lo-steel` #242222 | `$lo-parchment-bg` #DEBE90 | Beitrag: Erwähnungsmarke vs. Pergament | 8.95 | 3.0 | ok |
| `HeaderMenuLink` #E6DED2 | `$lo-nav-tab-top` #2A221E | Reiter (Verlauf oben) | 11.70 | 4.5 | ok |
| `HeaderMenuLink` #E6DED2 | `$lo-nav-tab-bottom` #0E0B0A | Reiter (Verlauf unten) | 14.70 | 4.5 | ok |
| `HeaderMenuLinkActive` #FFFFFF | `$lo-nav-tab-hover-top` #3A2E27 | Reiter :hover/geöffnet (oben) | 13.12 | 4.5 | ok |
| `HeaderMenuLinkActive` #FFFFFF | `$lo-nav-tab-hover-bottom` #15100E | Reiter :hover/geöffnet (unten) | 18.88 | 4.5 | ok |
| `HeaderMenuLinkActive` #FFFFFF | `$lo-nav-tab-active-top` #AE0D0E | aktiver Reiter (oben) | 7.33 | 4.5 | ok |
| `HeaderMenuLinkActive` #FFFFFF | `$lo-nav-tab-active-bottom` #620B08 | aktiver Reiter (unten) | 13.37 | 4.5 | ok |
| `HeaderMenuLinkActive` #FFFFFF | `$lo-obsidian` #100E0D | Zähler im aktiven Reiter | 19.25 | 4.5 | ok |
| `$lo-nav-tab-active-stroke-top` #FA7143 | `$lo-steel` #242222 | aktiver Reiter: Kontur vs. Leiste | 5.66 | 3.0 | ok |
| `$lo-nav-tab-hover-stroke-top` #E9A52B | `$lo-steel` #242222 | Reiter :hover: Goldkontur vs. Leiste | 7.45 | 3.0 | ok |
| `$lo-nav-tab-active-top` #AE0D0E | `$lo-nav-tab-top` #2A221E | aktiver vs. inaktiver Reiter (Fläche oben; zusätzlich Kontur) | 2.13 | – | info |
| `$lo-nav-tab-stroke-top` #5A4A40 | `$lo-steel` #242222 | inaktiver Reiter: Kontur vs. Leiste (dekorativ, Beschriftung trägt) | 1.88 | – | info |
| `Fokus` #E9A52B | `$lo-steel` #242222 | Fokusring um Reiter (liegt auf der Leiste) | 7.45 | 3.0 | ok |
| `HeaderMenuLink` #E6DED2 | `$lo-nav-bar-body` #1F1A18 | Benutzerleiste auf Leistenkörper (Rückfall ohne Textur; gerendert gemessen) | 12.91 | 4.5 | ok |
| `HeaderSearchBoxText` #E6DED2 | `$lo-search-fill-bottom` #1C1B1B | Kopfsuche: Eingabe | 12.88 | 4.5 | ok |
| `HeaderSearchBoxTextActive` #FFFFFF | `$lo-search-fill-bottom` #1C1B1B | Kopfsuche: Eingabe (Fokus) | 17.19 | 4.5 | ok |
| `HeaderSearchBoxPlaceholder` #9A9288 | `$lo-search-fill-bottom` #1C1B1B | Kopfsuche: Platzhalter | 5.60 | 4.5 | ok |
| `HeaderMenuLink` #E6DED2 | `$lo-search-fill-bottom+$lo-search-segment-hover` #2E2D2D | Kopfsuche: Bereichsauswahl/Lupe :hover | 10.29 | 4.5 | ok |
| `$lo-search-rim-bottom` #6E6660 | `$lo-obsidian` #100E0D | Kopfsuche: Metallrand (unten) vs. Seitengrund | 3.42 | 3.0 | ok |
| `$lo-search-rim-bottom` #6E6660 | `$lo-search-fill-bottom` #1C1B1B | Kopfsuche: Metallrand (unten) vs. Feld | 3.05 | 3.0 | ok |
| `$lo-gold` #E9A52B | `$lo-obsidian` #100E0D | Kopfsuche: Goldrand bei Fokus vs. Seitengrund | 9.06 | 3.0 | ok |
| `$lo-focus-color-inset` #F5C463 | `$lo-search-fill-bottom+$lo-search-segment-hover` #2E2D2D | Kopfsuche: innerer Fokusrahmen | 8.47 | 3.0 | ok |
| `$lo-box-plate-text` #F3E9D8 | `$lo-box-bg` #181817 | Seitenleiste: Titelschild Text (Rückfall ohne Bild) | 14.77 | 4.5 | ok |
| `$lo-box-plate-text-hover` #F5C463 | `$lo-box-bg` #181817 | Seitenleiste: Titelschild Link :hover (Rückfall ohne Bild) | 10.96 | 4.5 | ok |
| `$lo-footer-link` #E6D9C3 | `$lo-obsidian` #100E0D | Footer: Link (Rückfall ohne Szene) | 13.82 | 4.5 | ok |
| `$lo-footer-link-hover` #F5C463 | `$lo-obsidian` #100E0D | Footer: Link :hover (Rückfall ohne Szene) | 11.88 | 4.5 | ok |
| `$lo-footer-text` #B9B2A8 | `$lo-obsidian` #100E0D | Footer: Text (Rückfall ohne Szene) | 9.17 | 4.5 | ok |
| `$lo-level-1-text` #E6DED2 | `$lo-level-1-a` #5A4A40 | Gamification: Level-Ziffer Stufe 1 Leder (oben/links) | 6.33 | 3.0 | ok |
| `$lo-level-1-text` #E6DED2 | `$lo-level-1-b` #2A221E | Gamification: Level-Ziffer Stufe 1 Leder (unten) | 11.70 | 3.0 | ok |
| `$lo-level-10-text` #E6DED2 | `$lo-level-10-a` #6E665F | Gamification: Level-Ziffer Stufe 10 Eisen (oben/links) | 4.22 | 3.0 | ok |
| `$lo-level-10-text` #E6DED2 | `$lo-level-10-b` #3A3533 | Gamification: Level-Ziffer Stufe 10 Eisen (unten) | 9.06 | 3.0 | ok |
| `$lo-level-20-text` #E6DED2 | `$lo-level-20-a` #8A5A14 | Gamification: Level-Ziffer Stufe 20 Bronze (oben/links) | 4.43 | 3.0 | ok |
| `$lo-level-20-text` #E6DED2 | `$lo-level-20-b` #3D2006 | Gamification: Level-Ziffer Stufe 20 Bronze (unten) | 11.18 | 3.0 | ok |
| `$lo-level-30-text` #FFFFFF | `$lo-level-30-a` #D17501 | Gamification: Level-Ziffer Stufe 30 Bernstein (oben/links) | 3.36 | 3.0 | ok |
| `$lo-level-30-text` #FFFFFF | `$lo-level-30-b` #6B3A08 | Gamification: Level-Ziffer Stufe 30 Bernstein (unten) | 9.40 | 3.0 | ok |
| `$lo-level-40-text` #100E0D | `$lo-level-40-a` #C9C1B9 | Gamification: Level-Ziffer Stufe 40 Silber (oben/links) | 10.83 | 3.0 | ok |
| `$lo-level-40-text` #100E0D | `$lo-level-40-b` #6E6660 | Gamification: Level-Ziffer Stufe 40 Silber (unten) | 3.42 | 3.0 | ok |
| `$lo-level-50-text` #1E0E0A | `$lo-level-50-a` #F5C463 | Gamification: Level-Ziffer Stufe 50 Gold (oben/links) | 11.55 | 3.0 | ok |
| `$lo-level-50-text` #1E0E0A | `$lo-level-50-b` #D17501 | Gamification: Level-Ziffer Stufe 50 Gold (unten) | 5.57 | 3.0 | ok |
| `$lo-level-60-text` #E6DED2 | `$lo-level-60-a` #C51B14 | Gamification: Level-Ziffer Stufe 60 Rot (oben/links) | 4.45 | 3.0 | ok |
| `$lo-level-60-text` #E6DED2 | `$lo-level-60-b` #5E0F0C | Gamification: Level-Ziffer Stufe 60 Rot (unten) | 10.16 | 3.0 | ok |
| `$lo-level-70-text` #E6DED2 | `$lo-level-70-a` #AE0D0E | Gamification: Level-Ziffer Stufe 70 Blutrot (oben/links) | 5.50 | 3.0 | ok |
| `$lo-level-70-text` #E6DED2 | `$lo-level-70-b` #3A0604 | Gamification: Level-Ziffer Stufe 70 Blutrot (unten) | 13.04 | 3.0 | ok |
| `$lo-level-80-text` #F5C463 | `$lo-level-80-a` #2A221E | Gamification: Level-Ziffer Stufe 80 Obsidian/Rot (oben/links) | 9.63 | 3.0 | ok |
| `$lo-level-80-text` #F5C463 | `$lo-level-80-b` #0E0B0A | Gamification: Level-Ziffer Stufe 80 Obsidian/Rot (unten) | 12.10 | 3.0 | ok |
| `$lo-level-90-text` #F5C463 | `$lo-level-90-a` #2A221E | Gamification: Level-Ziffer Stufe 90 Obsidian/Gold (oben/links) | 9.63 | 3.0 | ok |
| `$lo-level-90-text` #F5C463 | `$lo-level-90-b` #0E0B0A | Gamification: Level-Ziffer Stufe 90 Obsidian/Gold (unten) | 12.10 | 3.0 | ok |
| `$lo-level-100-text` #E6DED2 | `$lo-level-100-a` #C51B14 | Gamification: Level-Ziffer Stufe 100 Rot–Gold (oben/links) | 4.45 | 3.0 | ok |
| `$lo-level-100-text` #E6DED2 | `$lo-level-100-b` #E9A52B | Gamification: Stufe 100 rechtes Ende (Ziffer steht links) | 1.59 | – | info |
| `$lo-level-110-text` #1E0E0A | `$lo-level-110-a` #F5C463 | Gamification: Level-Ziffer Stufe 110 Gold–Rot (oben/links) | 11.55 | 3.0 | ok |
| `$lo-level-110-text` #1E0E0A | `$lo-level-110-b` #C51B14 | Gamification: Stufe 110 rechtes Ende (Ziffer steht links) | 3.15 | – | info |
| `$lo-level-120-text` #E6DED2 | `$lo-level-120-a` #AE0D0E | Gamification: Level-Ziffer Stufe 120 Blutrot–Obsidian (oben/links) | 5.50 | 3.0 | ok |
| `$lo-level-120-text` #E6DED2 | `$lo-level-120-b` #0E0B0A | Gamification: Stufe 120 rechtes Ende (Ziffer steht links) | 14.70 | – | info |
| `$lo-level-130-text` #E6DED2 | `$lo-level-130-a` #8A5A14 | Gamification: Level-Ziffer Stufe 130 Bronze–Gold (oben/links) | 4.43 | 3.0 | ok |
| `$lo-level-130-text` #E6DED2 | `$lo-level-130-b` #F5C463 | Gamification: Stufe 130 rechtes Ende (Ziffer steht links) | 1.21 | – | info |
| `$lo-level-140-text` #F5C463 | `$lo-level-140-a` #2A221E | Gamification: Level-Ziffer Stufe 140 Obsidian–Gold (oben/links) | 9.63 | 3.0 | ok |
| `$lo-level-140-text` #F5C463 | `$lo-level-140-b` #E9A52B | Gamification: Stufe 140 rechtes Ende (Ziffer steht links) | 1.31 | – | info |
| `$lo-gold-light` #F5C463 | `$lo-steel` #242222 | Gamification: Name im Stahlfeld | 9.77 | 4.5 | ok |
| `$lo-gold` #E9A52B | `$lo-steel` #242222 | Gamification: Name im Stahlfeld :hover | 7.45 | 4.5 | ok |
| `$lo-gold-light` #F5C463 | `$lo-level-seal-a` #1A1512 | Gamification: Ziffer im Siegel am Avatar (oben) | 11.17 | 4.5 | ok |
| `$lo-gold-light` #F5C463 | `$lo-level-seal-b` #0E0B0A | Gamification: Ziffer im Siegel am Avatar (unten) | 12.10 | 4.5 | ok |
| `$lo-meter-fill-edge` #FC895B | `$lo-meter-track` #242222 | Gamification: Balkenkontur vs. Bahn | 6.68 | 3.0 | ok |
| `$lo-meter-fill-b` #C51B14 | `$lo-meter-track` #242222 | Gamification: Balkenfüllung (unten) vs. Bahn (Kontur trägt) | 2.67 | – | info |
| `$lo-meter-track` #242222 | `$lo-parchment-bg` #DEBE90 | Gamification: Bahn vs. Pergament | 8.95 | 3.0 | ok |

215 Paare, 0 unter Soll

Begründung der info-Paare:
- Fokusring auf Pergament (Gold, 1,20 : 1): Innerhalb von Pergamentflächen setzt `lo-parchment-surface` die
  Fokusfarbe auf Tinte (`#1E0E0A`, 10,58 : 1); das Gold-Paar dokumentiert, warum.
- Fokusring auf rotem Menüpunkt (2,79 : 1): Der Ring liegt außerhalb des Elements (`outline-offset: 2px`) auf
  `wcfHeaderMenuBackground` `#242222` (7,45 : 1); die Messung gegen Rot ist eine Obergrenze des Risikos.
  Sichtprüfung im Header folgt in Phase 4.
- Schaltflächenfläche vs. Container (1,47 : 1): betrifft nur noch Schaltflächen mit Core-Darstellung (Geister-
  Schaltflächen der Diskussionslisten, Kopfsuche mit Kontur `$lo-border-strong`). Seit Phase 8 zeichnen alle
  übrigen Schaltflächen eine Außenkontur (unten `#D17501` 5,31 : 1, Primär `#F43012` 4,48 : 1 zum Container).
- Deaktivierte Schaltfläche (Verlauf oben `#2A2725`): nach WCAG 1.4.3 ausgenommen, nur berichtet.

Korrektur während Phase 3: `wcfToggleButtonBackground` von `#5A534D` (2,36 : 1, durchgefallen) auf `#7A7068`
(3,69 : 1). Die Messung lief vor dem lokalen Test und fand den Fehler.

## 3. Offene Gestaltungspunkte

- (erledigt Phase 4) Die Core-Box „Registrierung“ (`.boxInfo`) nutzt in den Seitenleisten jetzt die
  Seitenleistenfarben statt Info-Petrol (`_sidebar.scss`); Kontrast wie Seitenleiste (geprüfte Paare in §2).
- Willkommensbanner (Text über Bild): gemessen an 1920/1440/1024/390 px gegen das hellste Prozent der
  Hintergrundpixel unter jedem Textblock (Text ausgeblendet): min. 6,34 : 1 (Titel), Leitsatz 8,55 : 1, Fließtext
  11,83 : 1. Gilt für das mitgelieferte Hero-Bild; ein im ACP getauschtes Bild muss neu geprüft werden.
- (erledigt Phase 6) Leere Breadcrumb-Leiste: ab 769 px ausgeblendet, wenn ihr `.layoutBoundary` kein Element
  enthält (`.pageNavigation:not(:has(.layoutBoundary > *))`); Seiten mit Brotkrumen unverändert.
- Hauptnavigation hat keinen „heavy“-Rahmen (frame-integration.md nennt ihn als Option): 24 px Rand ergäbe eine
  ca. 100 px hohe Leiste und kollidiert mit der Vorgabe 48–56 px; stattdessen Stahlverlauf mit roter Unterkante.
- Fokusreihenfolge Desktop: Navigation vor Logo (DOM-Reihenfolge des Core), visuell steht das Logo darüber
  (E2 per CSS `order`). Bedienbarkeit unverändert; als bekannte Abweichung von der visuellen Reihenfolge notiert.
- (erledigt Phase 6) Native Checkboxen: dunkel über `color-scheme: dark`, Akzent Rot.
- (erledigt Phase 6) Seitennavigation: aktuelle Seite in Primärfarben (`.pagination__link[aria-current=page]`,
  5,93 : 1 gerendert); übrige Links Core-Darstellung.
- (erledigt Phase 6) Signatur und Reaktion mit synthetischen Testdaten gerendert geprüft: Signaturtext 8,89 : 1,
  Signaturlink 5,79 : 1 (bei `$lo-signature-opacity`), Reaktionszähler 6,49 : 1.
