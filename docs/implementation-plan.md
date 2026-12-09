# Implementierungsplan

Projekt: **Loot & Order – Horde Edition** · Ziel: WoltLab Suite 6.2.9 · Stand: 2026-12-06 (Ende Phase 1)

Grundlage: `docs/technical-analysis.md`. Alle Aussagen zu WoltLab-Interna sind dort mit Quelle belegt.
Statuswerte: **geplant** · **begonnen** · **abgeschlossen** · **getestet**.

---

## 1. Architekturentscheidungen

Entscheidungen mit „Empfehlung“ werden umgesetzt, sofern der Projektverantwortliche nicht widerspricht.
Punkte mit erheblicher Folgewirkung sind als **Rückmeldung erforderlich** markiert.

### A1 – Auslieferungsform · *Rückmeldung erforderlich*

| Option | Inhalt | Vorteile | Nachteile |
|---|---|---|---|
| **a) Reiner Stilimport** (`.tgz`) | `style.xml`, `variables.xml`, `images.tar` | einfachste Form, ACP → Stile → Importieren | keine Schriftdateien möglich (`woff2` nicht erlaubt); Updates nur per Re-Import; keine Lizenzdateien im Zielsystem |
| **b) Installationspaket** (`.tar.gz` mit `package.xml`) | Style-PIP (`style.tgz` aus a) + File-PIP (Schriften, Lizenztexte) | Cinzel lokal auslieferbar; versionierte Updates über die Paketverwaltung; saubere Deinstallation; entspricht dem ACP-Export „als Paket“ zzgl. File-PIP | etwas mehr Build-Aufwand; Zielverzeichnis der Schriftdateien muss an der Testinstanz verifiziert werden |
| c) Paket + Zusatz-Plugin | b) + eigene PHP-/Template-Erweiterung | maximale Freiheit | nicht erforderlich, höherer Wartungsaufwand |

**Empfehlung: b) Installationspaket** als Hauptartefakt; das enthaltene `style.tgz` wird zusätzlich als
eigenständig importierbares Archiv veröffentlicht (dann ohne Cinzel, mit Fallback-Schrift).

### A2 – Schriften

- **Inter** über die native Stilvariable `wcfFontFamilyGoogle = Inter` (Fallback `wcfFontFamilyFallback = system`).
  WoltLab lädt die Datei einmalig vom offiziellen Mirror `fonts.woltlab.com` und liefert sie danach lokal aus.
- **Cinzel** (47 888 Byte, OFL 1.1) über den File-PIP des Pakets, eingebunden per `@font-face` im
  `individualScss`. Zielpfad (eigener Unterordner, **nicht** `font/families/`, das vom `FontManager` verwaltet
  wird) wird in Phase 2 an der Testinstanz verifiziert.
  **Geprüft 2026-12-07 (lokal):** File-PIP legt Dateien unter `WCF_DIR/font/<unterordner>/` ab, Auslieferung per HTTP
  funktioniert, Einbindung per `url(getFont("lootandorder/<datei>.woff2", ""))` → `../font/lootandorder/<datei>.woff2`
  (`development-environment.md` §3a). Zielpfad: `font/lootandorder/`.
- Rückfalloption ohne Paket: Cinzel als Base64-Data-URI im `individualScss` (≈ 64 KB CSS-Zuwachs) – nur falls A1 = a.
- Fallback-Stapel: Überschriften `Cinzel, Georgia, "Times New Roman", serif`; Text über WoltLab-Systemschriften.
- Lizenztexte (OFL 1.1) aus den offiziellen Projekt-Repositories ins Repository (`assets/fonts/LICENSE-*.txt`)
  und ins Paket; Quelle und Version in `docs/license-information.md`.
- Hinweis Performance: Die variablen Inter-Dateien sind groß (342 KiB normal, 377 KiB kursiv). Nur der Normalschnitt
  wird vorgeladen; eine Untermengenbildung wird erst nach Messung und Lizenzprüfung erwogen.

### A3 – Stilvariablen vs. SCSS-Tokens

- Farben, Schriftgrößen, Layoutbreite und Logo werden über die **nativen Stilvariablen** gesetzt
  (ACP-editierbar, vom Core-SCSS als `var(--wcf…)` genutzt). Zuordnung siehe Abschnitt 3.
- Projektspezifische Tokens (Texturen, Rahmen, Pergament, Abstände, Schatten) als **SCSS-Variablen** im
  `individualScss` (eigene Stilvariablen werden beim Import verworfen).
- Wartungsregel aus dem Update-Verhalten: Nach v1.0.0 werden visuelle Korrekturen bevorzugt im SCSS umgesetzt,
  weil Re-Import/Update nur das SCSS, nicht aber die übrigen Variablen aktualisiert. Notwendige Variablenänderungen
  werden in `docs/release-notes.md` als manuelle ACP-Schritte dokumentiert.

### A4 – Templates

**Empfehlung: v1.0.0 ohne Template-Overrides.** Begründung: alle Entwurfselemente sind mit nativen Boxen und CSS
erreichbar; Templates verhindern automatische Core-Template-Updates und führen beim Paketexport zu
`excludedpackage com.woltlab.wcf version="6.3.0 Alpha 1"` (ohne Templates erst `7.0.0 Alpha 1`).
Abweichungen, die nur per Template lösbar wären (z. B. Avatare in „Aktuell online“), werden dokumentiert statt
umgesetzt, sofern nicht ausdrücklich gewünscht.

### A5 – Dunkelmodus

**Empfehlung:** v1.0.0 mit `hasDarkMode = 0`. Der Stil ist gestalterisch dunkel; ein zweiter Farbsatz verdoppelt
die Test- und Kontrastmatrix. In Phase 3 an der Testinstanz zu prüfen: Verhalten des Farbschema-Umschalters bei
`hasDarkMode = 0`.
**Geprüft 2026-12-07 (lokal):** `data-color-scheme` bleibt immer `light`, kein Dark-Variablensatz im CSS. Wichtig für
den Build: `<hasDarkMode>` in `style.xml` **weglassen** – schon `<hasDarkMode>0</hasDarkMode>` aktiviert den
Dunkelmodus (`StyleEditor::readStyleData()` wertet nur das Vorhandensein aus). Die Farbschema-Auswahl in den
Benutzereinstellungen bleibt sichtbar, ohne Wirkung (`development-environment.md` §3b).

### A6 – Build-Werkzeuge

- SCSS-Partials (`src/scss/_*.scss`) werden in fester Reihenfolge zu **einem** `individualScss`-String
  zusammengeführt (scssphp 2.1.0 unterstützt kein `@use`).
- Validierung mit **scssphp 2.1.0** (identische Version wie WoltLab 6.2.9) über Composer im Build; Testkompilat
  gegen Core-Bootstrap und Mixins aus dem öffentlichen Tag `6.2.9` (nur zur Build-Zeit, nicht im Repository).
- XML-Validierung gegen `style.xsd`, `styleVariables.xsd`, `package.xsd` mit `xmllint`.
- Reproduzierbare Archive: sortierte Einträge, feste Zeitstempel, `gzip -n`, SHA-256 in `dist/SHA256SUMS`.
- Abgleich der erzeugten Struktur mit einem echten ACP-Export (Phase 9, erledigt 2026-12-09 mit dem Export der lokalen Instanz, `development-environment.md` §5c-26).

---

## 2. Gestaltungsentscheidungen · *Rückmeldung erforderlich*

| ID | Thema | Befund | Empfehlung |
|---|---|---|---|
| E1 | Logo-Komposition | Entwurfslogo (einzeilig, ≈ 2 : 1) ≠ Originallogo (quadratisch) | Originalgetreue quadratische Variante `guild-logo-compact.webp` zentral, 200–240 px, ragt in die Navigationsleiste. Optional neue Breitvariante (G3), nur mit Freigabe |
| E2 | Reihenfolge Header | Core: Navigation fixiert **oben**, Logo darunter. Entwurf: Logo oben, Navigation darunter | Entwurfsreihenfolge per CSS (`order`, `.pageHeaderPanel { position: static }`); dafür entfällt die beim Scrollen klebende Navigation. Fallback: native Reihenfolge |
| E3 | Suchfeld | Entwurf: dauerhaft sichtbares Feld in der Navigation. Core: Lupen-Button öffnet Overlay | Nativen Such-Button beibehalten und gestalten; dauerhaftes Feld nur nach erfolgreichem Test. **Geändert 2026-12-07 (8a-4, Wunsch des Projektverantwortlichen):** ab 1280 px dauerhaftes Feld in der Leiste, 1025–1279 px Overlay |
| E4 | Begrüßungstext in oberer Leiste | kein natives Element | entfällt; Begrüßung im Willkommensbanner |
| E5 | Mobiler Header | Spezifikation 120–180 px, Core: fixierte 50-px-Leiste | Native Leiste behalten (kompaktes Logo); darunter nicht fixierter, dekorativer Bereich (Header-Grafik, 120–160 px) – nach visuellem Test |
| E6 | „Aktuell online“ mit Avataren | Core-Box zeigt nur Namen | native Darstellung (Namen), Abweichung dokumentiert |
| E7 | Pergamenthelligkeit | Textur (`#CFA367`) dunkler als Entwurf (`≈#E4CBAF`) | Aufhellende Überlagerung (z. B. 30–45 % helles Pergament) über der Textur; Wert per Screenshot-Vergleich festlegen |

---

## 3. Design-Tokens (Vorschlag, in Phase 3 per Kontrastmessung zu bestätigen)

| Token (SCSS) | Wert | Native Stilvariablen (Auswahl) |
|---|---|---|
| `$lo-obsidian` | `#100E0D` | `wcfContentBackground` (Seitengrund), `wcfFooterCopyrightBackground` |
| `$lo-steel` | `#242222` | `wcfSidebarBackground`, `wcfDropdownBackground`, `wcfHeaderMenuBackground` |
| `$lo-red` | `#C51B14` | `wcfButtonPrimaryBackground`, `wcfHeaderMenuLinkBackgroundActive` |
| `$lo-red-dark` | ≈ `#7A110D` (Text/Links auf Pergament) | `wcfContentLink` im Pergamentkontext (per SCSS) |
| `$lo-silver` | `#B9B2A8` | `wcfSidebarText`, `wcfHeaderMenuLink`, `wcfFooterText` |
| `$lo-gold` | `#E9A52B` | `wcfSidebarLink`, `wcfSidebarHeadlineText`, Fokus-Akzent |
| `$lo-parchment` | `#D8BC94` | Pergamentflächen (Forenliste, Beiträge) per SCSS |
| `$lo-ink` | `#190101`–`#291510` (aus Entwurf gemessen) | Text auf Pergament |
| Status | aus Palette abgeleitet, je ≥ 4,5 : 1 | `wcfStatus{Info,Success,Warning,Error}{Background,Text,Border,Link}` |

Layout: `wcfLayoutMaxWidth = 1440px`, `useFluidLayout = 1`; Abstände/Gutter per SCSS (24 px Desktop, 12–16 px mobil).
Fokus: sichtbarer Ring ≥ 2 px in Gold auf dunklem und dunklem Rot/Obsidian auf hellem Grund (≥ 3 : 1 gegen beide
angrenzenden Farben).

---

## 4. Geplante Repository-Struktur (Erweiterung)

```text
src/
├── scss/                     # Partials, Reihenfolge in scss/order.txt (Build), kein @use
│   ├── _variables.scss  _mixins.scss  _typography.scss  _layout.scss  _header.scss
│   ├── _navigation.scss _hero.scss    _frames.scss      _forum.scss   _threads.scss
│   ├── _messages.scss   _sidebar.scss _buttons.scss     _forms.scss   _tables.scss
│   ├── _profiles.scss   _dialogs.scss _notifications.scss _footer.scss _decorations.scss
│   └── _responsive.scss _accessibility.scss
├── style/
│   ├── style.xml.in          # Vorlage, Version/Datum per Build
│   └── variables.base.xml    # native Stilvariablen (ohne individualScss)
├── package/
│   └── package.xml.in        # nur bei A1 = b
└── templates/                # bleibt leer (A4)
scripts/
├── build.sh  validate.sh  extract-style-variables.py  check-assets.py  compile-scss.php
tests/
├── responsive/  (Playwright-Spezifikationen)  screenshots/
dist/                          # Build-Ausgabe, nicht versioniert
```

Die Partial-Liste entspricht der Vorgabe; `_forum.scss`/`_threads.scss`/`_messages.scss` werden erst nach
Verifikation der Forum-Selektoren gefüllt.

---

## 5. Phasenplan

### Phase 2 – Entwicklungsumgebung · *geplant*
1. Reproduzierbare Testumgebung gemäß `docs/development-environment.md` (PHP 8.3, MariaDB ≥ 10.5.15),
   Download des offiziellen Core-Pakets mit SHA-256-Prüfung.
2. Installation WoltLab Suite Core 6.2.9; **Forum nur nach Bereitstellung der Lizenz/Installationsdatei (V2)**.
3. Testdaten (synthetisch): Kategorien, Foren, Unterforen, Themen in allen Zuständen, Beiträge mit Zitaten,
   Spoilern, Code, Tabellen, Anhängen; Testbenutzer; keine Produktivdaten.
4. ACP-Export des Standardstils (mit/ohne Bilder, als Paket) → `reference/woltlab-base-style-6.2.9*.tgz`;
   vollständige Strukturanalyse; Ermittlung zusätzlicher App-Variablen.
5. Ermittlung der Forum-Selektoren am gerenderten DOM; Dokumentation in `docs/architecture.md`.
6. Verifikation: Zielpfad für Schriftdateien (A2), Verhalten bei `hasDarkMode = 0` (A5).
- Ergebnis: dokumentierte, wiederherstellbare Instanz; Basisstilexport; Selektor-Inventar.

### Phase 3 – Stilgrundlagen · *abgeschlossen, lokal getestet (2026-12-07)*
- Design-Tokens, native Variablen (`variables.base.xml`), Typografie inkl. Schriften, SCSS-Grundgerüst,
  Grundlayout (Breiten, Gutter), Body-Hintergrund mit dunklem Fallback, Asset-Einbindung über `$style_image_path`.
- Build v0 (`scripts/build.sh`) erzeugt importierbares Archiv; erster Import in die Testinstanz.
- Prüfung: Import fehlerfrei, CSS kompiliert, keine Konsolenfehler, Kontrastmessung der Tokens.
- **Ergebnis:** `src/scss/` (5 Partials + `order.txt`), `src/style/variables.base.xml` (151 Variablen),
  `src/style/style.xml.in`, `src/style/images.txt`, `src/package/package.xml.in`, `src/release.conf`,
  `scripts/build.sh`, `scripts/validate.sh`, `scripts/check-contrast.py`, `scripts/compile-scss.php`; Cinzel + OFL in
  `assets/fonts/`. Tokens und Kontraste: `docs/design-tokens.md`; Lizenzen: `docs/license-information.md`.
- **Getestet (lokale Core-Instanz):** Paketinstallation fehlerfrei, CSS kompiliert (`style-5.css`), Cinzel/Inter
  geladen und vorgeladen, 20 Seiten/Viewport-Kombinationen ohne Konsolen-/HTTP-Fehler, ohne externe Requests,
  ohne horizontales Scrollen; 76 Kontrastpaare im Soll; Deinstallation sauber.
- **Abweichungen/Offen:** „erster Import in die Testinstanz“ nur lokal (Core ohne Forum) – Installation auf der
  Testinstanz des Projektverantwortlichen braucht Freigabe; Paketkennung `com.example.lootandorder.style` war
  vorläufig (entschieden 2026-12-08: `de.pf90.lootandorder.style` ab 0.6.32); das eigenständige Stilarchiv ohne Paket (A1-Zusatz, ohne Cinzel) baut `build.sh` seit Phase 9 (`…_import.tgz`);
  `default`-Attribut am Style-PIP nicht im XSD (siehe `development-environment.md` §6).

### Phase 4 – Zentrale Komponenten · *erledigt 2026-12-07 (v0.2.0)*
- Header (E1, E2, E5), Logo (`pageLogo`/`pageLogoMobile`), Hauptnavigation inkl. Dropdowns, Benutzerpanel,
  Willkommensbanner als CMS-Box (`contentTop`, Inhalte konfigurierbar, Hintergrund `hero-background.webp`),
  Nine-Slice-Rahmen (`border-image`, Slice 32/24 px bzw. 20/12 px, mobil reduziert), Sidebar-Boxen, Footer.
- Prüfung: Screenshots 1920/1440/1024, Tastaturbedienung Navigation, kein horizontales Scrollen.
- **Ergebnis:** neue Partials `_frames.scss` (dunkle, gerahmte Inhaltsfläche um `.main > .layoutBoundary`),
  `_header.scss` (Desktop: Kopfbereich 260 px mit Header-Grafik und zentriertem Logo 220 px über der Navigation,
  Navigation `position: relative` statt fixiert, Such-Overlay unter der Navigation; ≤ 1024 px: native 50-px-Leiste
  bleibt, darunter dekorativer, nicht interaktiver Kopf 140 px mit Logo 120 px), `_navigation.scss`
  (Stahlverlauf, rote Unterkante, aktiv rot mit goldener Unterlinie, Dropdown-Oberkante), `_hero.scss` (Box-Klasse
  `loHero`, heavy-Rahmen 24 px / ≤ 768 px 12 px, Overlay), `_sidebar.scss` (panel-Rahmen 12 px, `.boxInfo` in
  Seitenleistenfarben), `_footer.scss`; Mixins `lo-frame*`; Logo-Variablen; Seitenleistenabstand 16 px; Favicons
  und Mobil-Logo als reproduzierbare Ableitungen (`scripts/make-derivatives.py`); Bild-Abbildung `quelle => ziel`
  im Build; Update-Anweisung `fromversion="0.*"`; Skripte `create-hero-box.cjs`, `check-components.cjs`.
- **Getestet lokal (Core):** Update 0.1.0 → 0.2.0 und Neuinstallation; 4 Seiten × 5 Viewports ohne Konsolen-/HTTP-
  Fehler, externe Requests, Overflow; Maße im Soll (Header 260, Navigation 53, Logo 220, Seitenleiste 310, Abstand
  16 px bei 1100–1920 px); Dropdown sichtbar über der Inhaltsfläche; Such-Overlay an 1440/1024/390 px bedienbar;
  10 Tab-Stopps mit 2-px-Fokusring; Hero-Textkontrast ≥ 6,34 : 1 (gemessen über Bild); 76 Kontrastpaare im Soll.
  Screenshots `tests/screenshots/phase4-v0.2.0/`.
- **Abweichungen/Offen:** Update übernimmt keine Variablen (Core-Verhalten, `development-environment.md` §6) →
  0.2.0 auf der Testinstanz per Neuinstallation; Fokusreihenfolge Navigation vor Logo (DOM); kein heavy-Rahmen um
  die Navigation (Höhenvorgabe); leere Breadcrumb-Leiste → Phase 6; Such-Overlay überdeckt bei Desktop 3 px der
  Navigationsunterkante (kosmetisch, nächstes Release); Dekorationen (≥ 1600 px) → Phase 7.

### Phase 5 – Forum · *erledigt 2026-12-07 (v0.3.0)*
- Forenübersicht (Pergamentzeilen, dunkle Kategorieköpfe, Icons, Statistik, letzter Beitrag, ungelesen),
  Themenliste (angeheftet, geschlossen, ungelesen, Filter, Sortierung, Pagination, Moderation),
  Beitragsansicht (Autor, Avatar, Rang, Signatur, Zitat, Spoiler, Code, Tabellen, Anhänge, Reaktionen).
- **Ergebnis:** neue Partials `_forum.scss` (Kategorie-Container mit panel-Rahmen, Kategorieköpfe als Stahlleiste mit
  Cinzel in Versalien, Forenzeilen auf Pergament, Forensymbol als Plakette 52 px – ungelesen rot mit goldener
  Kontur, gelesen braun –, Unterforen, „Foren ignorieren“), `_threads.scss` (Themenliste auf Pergament,
  Listenkopf mit Sortierung als Stahlleiste, ungelesen: rote Kante links, angeheftet: dunkle Kante, geschlossen:
  kursiver Titel), `_messages.scss` (Autorenspalte, Rang-Plakette ohne Farbklasse auf Pergament, Zitat mit
  Goldkante, Codeblock dunkel mit Stahlkopf und lesbaren Prism-Farben, Spoiler, Tabellen, Umfrage, Anhänge);
  Mixins `lo-parchment-surface` (lokal umdefinierte Core-Variablen) und `lo-steel-bar`; Pergamenttextur als
  Ableitung `textures/parchment-light.webp` mit Kontrast-Gate in `make-derivatives.py`; Info-Boxen über/unter dem
  Inhalt in Seitenleistenfarben; Such-Overlay-Überdeckung aus Phase 4 behoben. Werkzeuge `preview-css.cjs` und
  `measure-contrast.cjs` (`development-environment.md` §6 Punkt 7). 98 Kontrastpaare im Soll.
- **Getestet (Testinstanz, Forum 6.2.9):** Update 0.2.0 → 0.3.0 (Stil-ID bleibt); 6 Seiten × 4 Viewports ohne
  Befund; Komponentenprüfung 0 Verstöße; gerenderter Kontrast an 1440/390 px auf Forenübersicht, Foren und Themen:
  41 Selektoren, min. 5,36 : 1; ungelesen-Zustand angemeldet in der Vorschau sichtgeprüft. Lokal (Core): Update,
  20/20 Seiten ohne Befund. Protokoll `development-environment.md` §5c-4.
- **Abweichungen/Offen:** Signaturen und Reaktionen kommen in den Testdaten nicht vor → nicht gerendert geprüft;
  Seitennavigation in Core-Darstellung (lesbar, 7,26 bzw. 9,69 : 1), Gestaltung in Phase 6; Moderations-Checkboxen
  sind native weiße Checkboxen → Phase 6 (Formulare); der Filter der Themenliste ist ein Core-Dialog
  (`wbbBoardSortFilter`), öffnet an 1440/390 px und ist bedienbar (Sichtprüfung, nicht abgesendet), eigene
  Dialoggestaltung → Phase 6; keine Repository-Screenshots, weil das Forum nur auf der Testinstanz läuft und deren Seiten echte
  Benutzernamen zeigen können (Screenshots dort nur im Arbeitsverzeichnis).

### Phase 6 – Weitere Komponenten · *erledigt 2026-12-07 (v0.4.1), offene Prüfpunkte siehe unten*
- Formulare inkl. Validierung, Schaltflächen (Primary/Secondary/Success/Warning/Danger/Disabled), Dialoge,
  Dropdowns, Tooltips, Profile, Mitgliederliste, Login/Registrierung/Passwort, Benachrichtigungen,
  Konversationen, Tabellen, Breadcrumbs, Pagination, Suche, Fehler-/Wartungsseiten, CKEditor 5.
- **Ergebnis:** neue Partials `_forms.scss` (`color-scheme: dark` und `accent-color` für native Bedienelemente,
  Ja/Nein-Gruppen `.flexibleButtonGroup` in Schaltflächenfarben mit Fokusring, Passwortstärke-Leiste, Fehler-/
  Erfolgsfarben `.formError`/`.formSuccess` für dunklen Grund), `_buttons.scss` (Verlauf und Kontur ≥ 3 : 1 für alle
  Core-Schaltflächen, Primär- und deaktivierter Zustand, Opt-in-Klassen `loButton--success/--warning/--danger` mit
  Hover/Fokus), `_overlays.scss` (Dialog: dunklerer Hintergrund, Rahmen mit roter Oberkante, Cinzel-Titel;
  Dropdowns und Kopfmenüs `.userMenu` mit Kontur; Tooltip- und Popover-Kontur; CKEditor-Fokusfarbe Gold),
  `_pages.scss` (Reitermenüs in Cinzel, Profilkopf und Inhalt als ein Rahmen, Fehlersymbol rot, aktuelle Seite der
  Seitennavigation in Primärfarben, leere Breadcrumb-Leiste ausgeblendet); Signatur-Deckkraft 0,8 statt 0,6
  (`_messages.scss`); Standard-Titelbild über `<coverPhoto>` (Ableitung `cover-photo.jpg`, Build und
  `validate.sh` erweitert). 110 Kontrastpaare im Soll. `measure-contrast.cjs` verrechnet jetzt Deckkraft; Fehler in
  `validate.sh` (SIGPIPE unter `pipefail`) behoben.
- **Getestet:** lokal (Core) Neuinstallation 0.4.0 und Update-Pfad 0.3.0 → 0.4.0 → 0.4.1 (Titelbild in beiden
  Wegen übernommen), Frontend- und Komponentenprüfung je 0 Befunde; angemeldet sichtgeprüft an 1440/390 px:
  Profil, Mitgliederliste, Einstellungen (Ja/Nein-Gruppe, Selects), Benutzerkonto, Signatur-Editor mit Fokus,
  Filterdialog, Sortier-Dropdown, Benachrichtigungs-Dropdown, Tooltip, Registrierung mit Fehlerzustand,
  Wartungsseite; gerendert gemessen: Reiter 8,39, Ja/Nein 5,13, Schaltflächen 8,27 : 1; Screenshots der lokalen
  Instanz (0.4.1) in `tests/screenshots/phase6-v0.4.1/`. Testinstanz (Forum
  6.2.9): Update 0.3.0 → 0.4.0 → 0.4.1, 24/24 Seiten ohne Befund, Phase-6-Seiten als Gast und angemeldet
  (Konversationsliste, Benachrichtigungen, Suche) ohne Befund, Signatur 8,89/5,79 : 1, Seitennavigation 5,93 : 1,
  Komponentenprüfung 0 Verstöße. Protokoll `development-environment.md` §5c-5.
- **Nachtrag (freigegeben 2026-12-07):** Test-Konversation 1 und Test-Verwarnung 1 (0 Punkte) auf der Testinstanz
  angelegt und gerendert geprüft (1440/390 px, Stand 0.4.1): kleinster Kontrast 5,76 : 1, Verwarnungstabelle
  8,27 : 1; die Verwarnungstabelle scrollt bei 1440 px waagerecht (Core `.gridView`, 1010 px in 1000 px), nicht
  angepasst. Protokoll `development-environment.md` §5d.
- **Abweichungen/Offen:** ~~Konversationsdetail und Verwarnungen nicht gerendert geprüft~~ (Nachtrag oben); Seite der moderierten Benutzergruppen ohne
  Einstieg im Menü des Testkontos (vermutlich erst mit einer moderierten Gruppe) → nicht geprüft; Impressum auf der
  Testinstanz ohne Inhalt (nur Rahmen geprüft); Importer ist nur im ACP (Frontend-Stil wirkt dort nicht);
  Wartungsseite nur lokal geprüft (keine Systemoption der Testinstanz geändert); Tooltip nur an einem Element
  (Such-Symbol) geprüft; `loButton--*` sind Opt-in-Klassen, der Core nutzt sie nicht. Reitermenü bei 390 px
  scrollt horizontal (Core-Verhalten, Pfeil sichtbar) – in Phase 7 bewerten.

### Phase 7 – Responsive · *erledigt 2026-12-07 (v0.5.0)*
- Viewports 2560/1920/1440/1280/1024/768/390/360; native mobile Navigation; Dekorationen nur ab ausreichendem
  Rand (Startwert ≥ 1600 px, per Test); Rahmenbreiten mobil reduziert; Hintergründe mobil sparsam.
- **Bestandsaufnahme (0.4.1, lokal und Testinstanz, 8 Viewports):** kein horizontales Scrollen, keine Schrift
  < 12 px; mobile Navigation ist die native Core-Leiste (unverändert). Befunde: ≤ 1024 px lud die Startseite
  514 545 B Stilbilder wie am Desktop, davon Seitenhintergrund 111 740 B, sichtbar nur als ca. 40 px hoher Streifen
  unter dem Kopf, und das Kopfbild in voller Größe (2172 px, 212 258 B); Reiter bei 390 px mit 20 px in Versalien
  (Profil: 708 px Reiterbreite auf 314 px); Seitenleisten-Boxen auch mobil mit 12-px-Rahmen. Bei 1440 px reicht die
  1440 px breite Fläche bis an den Rand – Dekorationen erst ab 1600 px (dort 80 px Rand je Seite).
- **Ergebnis:** neues Partial `_decorations.scss` (Eckornamente als `::before`/`::after` der Inhaltsfläche ab
  `$lo-ornament-min-viewport` 1600 px, 80 px, 10 px Überstand, `pointer-events: none`, Fläche dafür
  `position: relative`); `_layout.scss` (Seitenhintergrundbild nur ab 1025 px); `_header.scss` (mobiler Kopf mit
  Ableitung `header-background-md.webp`, 1536 px, 64 776 B); `_sidebar.scss` (Boxrahmen ≤ 768 px 8 px);
  `_pages.scss` (Reiter ≤ 768 px 14 px, Laufweite 0,03 em). Ableitungen in `scripts/make-derivatives.py`
  (Kopfbild, Ornament zugeschnitten und gespiegelt). Neues Prüfwerkzeug `scripts/testenv/check-responsive.cjs`;
  `measure-contrast.cjs` misst nur noch sichtbare Textteile (vorher Fehlalarm 1,59 : 1 durch den Core-Scroll-Pfeil
  über einem abgeschnittenen Reiter).
- **Getestet:** lokal (Core) Update 0.4.1 → 0.5.0, `check-responsive.cjs` 4 Seiten × 8 Viewports 32/32 ohne
  Befund, Frontend- und Komponentenprüfung je 0 Befunde, Reiter 8,39 : 1. Testinstanz (Forum 6.2.9): Update
  0.4.1 → 0.5.0, `check-responsive.cjs` 6 Seiten × 8 Viewports 48/48 ohne Befund, Frontend/Komponenten je 0,
  Kontrast min. 5,59 : 1; Stilbilder der Startseite ≤ 1024 px 260 371 B statt 519 593 B (−50 %), ab 1600 px
  + 12 774 B für die Ornamente. Ornament-Tiefe 14 px < 36 px (Rahmen + Innenabstand) auf allen geprüften Seiten.
  `position: relative` der Fläche: einzig visuell versteckte Elemente beziehen sich neu darauf (keine sichtbare
  Änderung). Protokoll `development-environment.md` §5c-6; Screenshots der lokalen Instanz
  `tests/screenshots/phase7-v0.5.0/`.
- **Abweichungen/Offen:** layout-specification nennt „body background cover with dark fallback“ – ≤ 1024 px gilt
  jetzt nur der dunkle Grund (Begründung oben). Ketten/Feuerschalen nicht eingesetzt (im Hintergrundbild enthalten).
  Reiter scrollen bei 390 px weiterhin waagerecht (Core, Pfeil sichtbar), bei 390 px jetzt 2 statt 1 vollständig sichtbare Reiter (Profil, gemessen).
  Abgeschnittene Texte (Ellipsis) nur Core: „letzter Beitrag“ der Forenübersicht, Verwarnungstabelle. Ziele unter
  24 px in Kopf/Navigation: keine gefunden. Echte Geräte (iOS/Android) nicht getestet – nur Chromium mit
  Viewport-Emulation; Breakpoint 1600 px mit klassischer Scrollleiste (15 px) nicht separat gemessen (Rand dann
  72 px statt 80 px, rechnerisch ausreichend für 10 px Überstand).

### Phase 7 Nachtrag – Boxen einheitlich auf Pergament · *erledigt 2026-12-07 (v0.5.1)*
- **Anlass:** Vorgabe des Projektverantwortlichen vom 2026-12-07: Boxen wie „Letzte Aktivitäten“ sollen wie
  „Ungelesene Themen“ auf Pergament stehen, „durchgängig und einheitlich bei allen Boxen“. Bis 0.5.0 lag Pergament nur
  in Forenlisten (wie im Mockup, `reference/design-mockup.png`: Seitenleisten-Boxen dunkel); „Ungelesene Themen“ war
  nur deshalb Pergament, weil die Box intern eine Themenliste rendert. Die Vorgabe weicht damit bewusst vom Mockup ab.
- **Ergebnis:** neues Partial `_boxes.scss`: In allen Inhaltspositionen (Seitenleiste links/rechts, Inhalt oben/
  unten, oben/unten, Footer-Boxen) wird `.box > .boxContent` Pergament (Mixin `lo-parchment-surface` plus lokal
  umdefinierte Seitenleisten-, Footer-Box- und Info-Variablen), Box-Container und Titel bleiben dunkel. Steht der
  Titel im Inhalt (`.section > .sectionHeader`, „Letzte Aktivitäten“), wird nur der Teil darunter Pergament. In der
  Seitenleiste reicht das Pergament seitlich und unten bis an den Rahmen (eingerückt fehlten 24 px Breite: Benutzer-
  name brach um, Rang-Plakette abgeschnitten). Box-Menüs: aktiver Eintrag mit Tintenschleier und roter Kante; Rang-
  Plakette ohne Farbklasse auf Pergament dunkel (8,70 : 1). Ausnahmen: Willkommensbanner `.loHero` (Bild), Status-
  Boxen `.boxError/.boxWarning/.boxSuccess` (Farbe trägt Bedeutung), Boxen mit Tabelle (`.tabularBox`, schon
  Pergamentzeilen), Haupt- und Footer-Menü (Navigation, keine Inhaltsposition). Selektoren mit `:is()`, `:not()`-
  Listen und `:has()` (CSS 32 525 statt 48 194 B bei verschachtelter Schreibweise).
- **Getestet:** Vorschau ohne Installation (nur GET) auf der Testinstanz, Gast und angemeldet, 1440/390 px; danach
  lokal (Update 0.5.0 → 0.5.1, `check-responsive.cjs` 6 Seiten × 8 Viewports 48/48, Frontend/Komponenten 0 Befunde)
  und Testinstanz (Update 0.5.0 → 0.5.1; Gast 6 Seiten × 8 Viewports 48/48, angemeldet 5 Seiten × 8 Viewports
  40/40, Frontend/Komponenten 0). Gerenderter Kontrast aller Box-Inhalte (Statistik, Letzte Beiträge/Heiße Themen,
  Neueste/Aktivste Mitglieder, Letzte Aktivitäten, Angemeldet als, Box-Menüs, Speicherplatz, Registrierung/„Jetzt
  mitmachen!“, Footer-Boxen): kleinster Wert 5,15 : 1 (`.boxContent dt`, gedimmte Tinte). Screenshots der lokalen
  Instanz `tests/screenshots/phase7-v0.5.1/`.
- **Werkzeugkorrekturen dabei:** `measure-contrast.cjs` übersprang Texte unter transparenten Ebenen (gestreckter Link
  `a.recentActivityListItem__link::after` in „Letzte Aktivitäten“: 0 statt 18 gemessene Beschreibungen, sichtbar
  geworden durch die Zählung `n=`); jetzt zählen nur Ebenen als Überdeckung, die selbst etwas zeichnen.
  `check-responsive.cjs` meldete ein unsichtbares Element (Core-Optionsmenü der Konversationsliste, `opacity: 0`,
  5 px über dem Rand bei 390 px) – Elemente mit Deckkraft 0 eines Vorfahren zählen nicht mehr als sichtbar.
  `preview-css.cjs` kann `LO_STORAGE_STATE`.
- **Offen:** Browser ohne `:has()` (z. B. Firefox < 121) verwerfen die Pergament-Regel und zeigen die Boxen dunkel
  wie bis 0.5.0 – nicht getestet, nur aus der CSS-Regel abgeleitet. Box-Positionen „Kopfbereich“ (`.boxesHeaderBoxes`)
  und „Hero“ nicht einbezogen (auf den Instanzen nicht belegt). Status-Boxen und Willkommensbanner bleiben bewusst
  ohne Pergament – bitte bestätigen.

### Phase 8 – Qualitätskontrolle · *freigegeben 2026-12-07, begonnen; 8a erledigt und abgenommen (v0.6.3), 8a-2/8a-3 umgesetzt (v0.6.6/v0.6.8), 8a-4 abgenommen (v0.6.11), 8a-5 umgesetzt (v0.6.14), 8a-5/8a-6 abgenommen (v0.6.14/v0.6.19), Nachtrag v0.6.20, Avatar-Paket v0.1.2 und v0.6.21 lokal und Testinstanz (abgenommen), 8b umgesetzt (v0.6.27), Rückmeldung zu 8b umgesetzt (v0.6.28, Avatar-Paket 0.1.3), Kappen nachgebessert und abgenommen (v0.6.30/v0.6.31), Kennung `de.pf90.*` und Lizenz (v0.6.32, Avatar-Paket 0.1.4, lokal und Testinstanz), Fremdpaket „Gamification“ und Box mit Fortschritt/ACP-Link abgenommen (v0.6.34), 8c abgenommen (v0.6.4/v0.6.5), QS in Chromium/Firefox/WebKit und Performance-Messung (v0.6.35/v0.6.36); Phase 8 abgenommen 2026-12-09*
Freigaben 2026-12-07: Phase 7 inkl. v0.5.1 abgenommen (Pergament-Boxen und Ausnahmen bestätigt), Phase 8 freigegeben,
eine moderierte Benutzergruppe auf der Testinstanz und eine lokale axe-core-Installation genehmigt.
Freigaben 2026-12-08: 8b abgenommen; Playwright-Firefox/WebKit installieren; Performance-Messung nur lesend.

**Browser und Performance (v0.6.35/v0.6.36, 2026-12-08)** – QS-Suite in Chromium 158, Firefox 155 und WebKit 26.6
(`docs/qa-suite.md` §Browser, §Endlauf 0.6.35/0.6.36): Sprache fest de-DE, `tests/qa/fonts.conf` gegen die
System-Inter, Firefox-Profilvorlage mit Proxy-CA, Fokusende in Firefox, ResizeObserver-Meldung von WebKit als Core
eingeordnet. Korrekturen: Level-Ziffer 19 px (0.6.35; 18 px fett war fälschlich „große Schrift“), Schnelloptionen im
Beitragskopf 8 px Abstand (0.6.36; WebKit `target-size`). Ergebnis 0.6.36: Testinstanz Gast 60 / Officer 18 Läufe je
Browser 0 Befunde; lokal 0.6.35 Gast 40 / Administrator 12 je Browser 0 Befunde. Performance (`docs/qa-suite.md`
§Performance): Stil kalt rund 1,0–1,1 MB bei 1920 px, 0,29–0,38 MB bei 390 px; warm 7–14 KB je Seite. Nicht getestet:
echtes Safari (macOS/iOS), echte Mobilgeräte.

**8a – Schaltflächen nach Mockup** (Anlass: Rückfrage des Projektverantwortlichen, die Mockup-Schaltflächen haben eine
andere Form und Rahmen; bis 0.5.1 nur Farben/Kontur aus Phase 6 auf dem Core-Rechteck)
- **Mockup-Analyse** (`reference/design-mockup.png`, Ausschnitte „Zur Forenübersicht“, „Jetzt bewerben“,
  „Anmelden“): abgeschrägte (achteckige) Ecken, Verlauf von oben nach unten, leuchtende Außenkontur, halbfette
  Beschriftung; Primär rot mit hellroter Kontur, Sekundär bernsteinbraun mit Goldkontur und cremefarbener Schrift.
  Farben aus Pixelwerten gemessen und für die Kontraste angepasst (`docs/design-tokens.md`, Phase-8-Tokens).
- **Technik:** Form als SVG-Data-URI aus den Tokens (`lo-button-svg()` in `_mixins.scss`: Fläche mit Verlauf,
  Außenkontur mit Verlauf, Innenkontur), eingesetzt als Nine-Slice `border-image` mit `fill` (Slice 10, Breite 10 px,
  `.small` 7 px). Begründung: `clip-path`/`mask` würden den außen liegenden Fokusrahmen abschneiden; das
  `border-image` ändert weder `border-width` noch Größe (Layout unverändert), braucht keine Pseudo-Elemente (gilt
  auch für `<input>`) und keine Bilddatei. Hintergrundfarbe transparent mit `!important`, weil der Core den
  deaktivierten Zustand mit `!important` setzt.
- **Zustände:** Standard = Sekundär (Gold), Primär (`.buttonPrimary`, `input[type=submit]` wie im Core), `:hover`
  nur ohne Touch (wie Core), `.active` und geöffnetes Dropdown wie Hover, deaktiviert dunkel ohne Leuchtkontur,
  Opt-in `loButton--success/--warning/--danger` in derselben Form.
- **Ausnahmen** (`$lo-btn-exclude`): Geister-Schaltflächen der Diskussionslisten (Core: transparent) und die Segmente
  der Kopfsuche (`.pageHeaderSearchInputContainer`: Bereichsauswahl und Lupe bilden mit dem Feld ein Steuerelement;
  als Achtecke wirkten sie zerstückelt, Sichtprüfung 1440/390 px) – dort bleibt die Phase-6-Kontur.
- **Fokusrahmen** (bestehender Fehler seit Phase 6, bei der Prüfung gefunden): Der Core setzt
  `.contentInteractionButtons { overflow: auto }`, `.contentInteractionButton { overflow: hidden }`
  (`style/layout/content.scss`) und ab md-up `.searchFilters > :is(div, dl) { overflow: hidden }`
  (`style/ui/search.scss`); der außen liegende Ring (2 px Abstand + 2 px) wurde dort vollständig bzw. unten
  abgeschnitten (15 von 106 Schaltflächen auf 10 Seiten der Testinstanz, dazu die Datumsauswahl der erweiterten
  Suchfilter). Lösung ohne Eingriff in Core-Overflow: in diesen Containern liegt der Ring 3–5 px innen in hellerem
  Gold (`$lo-focus-color-inset`, ≥ 3,01 : 1 gegen alle Schaltflächenflächen). Neues Prüfwerkzeug
  `scripts/testenv/check-focus-clip.cjs` (erzwingt `:focus-visible` per DevTools-Protokoll).
- **Versionen:** 0.6.0 (Form), 0.6.1 (Fokus innen in Interaktionsleisten), 0.6.2 (auch Suchfilter), 0.6.3
  (Abstände, Umbruch der Interaktionsleiste, Nachtrag unten); jeweils lokal
  und auf der Testinstanz per Paket-Update installiert.
- **Getestet:** Kontrast-Gate 127 Paare, 0 unter Soll (Text gegen beide Verlaufsenden; kleinster Wert Primär-Hover
  oben 4,87 : 1). Gerendert (`measure-contrast.cjs`, Testinstanz): `.button` min. 7,16 : 1, `.button span` 7,22 : 1;
  `<input>`-Beschriftungen haben keinen Textknoten und sind nur über die Token-Paare geprüft. Schaltflächen-Inventar
  (Testinstanz, angemeldet, 10 Seiten): 58 erfasste Schaltflächen (davon 2 im zugeklappten Suchfilter), alle in der neuen Form. `check-responsive.cjs`
  auf 0.6.0 (halbfette Schrift macht Schaltflächen breiter): lokal 48/48, Testinstanz Gast 48/48, angemeldet 40/40
  ohne Befund; 0.6.1/0.6.2 ändern nur `outline-color`/`outline-offset` (kein Einfluss auf das Layout).
  `check-frontend.cjs`/`check-components.cjs` je 0 Befunde (0.6.0 und 0.6.2). `check-focus-clip.cjs` auf 0.6.2:
  Testinstanz 106, lokal 39 Schaltflächen, 0 abgeschnitten. Tab-Navigation: Fokusrahmen an allen geprüften
  Schaltflächen sichtbar (`tests/screenshots/phase8-v0.6.0/`).
- **Freigegeben 2026-12-07:** abgeschrägte Hauptnavigations-Reiter und gerundetes Suchfeld mit Metallrand wie im
  Mockup – umgesetzt in 8a-2 (v0.6.6, unten).
- **Nachtrag v0.6.3 (Rückmeldung 2026-12-07 mit Handy-Screenshots: Schaltflächen abgenommen; mobil wird eine
  Schaltfläche abgeschnitten, im Querformat fehlen Abstände):**
  - *Ursache abgeschnitten:* Der Core lässt die Interaktionsleiste seitlich scrollen
    (`.contentInteractionButtons { overflow: auto }`); bei 430 px war ihr Inhalt 386 px breit, sichtbar 324 px
    („1. offizieller Beitrag“ abgeschnitten). Lösung: Hülle per `display: contents` aufgelöst (kein Core-JS greift
    auf die Klasse zu, nur Templates), `.contentInteractionButtonContainer` bricht rechtsbündig um.
  - *Ursache Abstände:* Der Core reiht Schaltflächen als verbundene Gruppe mit 1 px (Interaktionsleiste,
    Beitrags-Fußleisten über `.buttonGroup`, Artikel-Fußleiste) bzw. mit 5 px. Für abgeschrägte Einzelschaltflächen
    jetzt einheitlich `$lo-btn-gap` 8 px.
  - *Lücke im Test:* `check-responsive.cjs` nahm Überstand in Scroll-Containern bewusst aus und meldete den Fehler
    deshalb nicht; es prüft jetzt zusätzlich, ob Schaltflächen teilweise außerhalb eines Scroll-/Clip-Containers
    liegen (Gegenprobe auf der installierten 0.6.2: Befund „1. offizieller Beitrag“ bei 430 px).
  - *Weiterer Punkt auf dem Screenshot:* Die goldene Schaltfläche hinter „Zum Seitenanfang“ ist „Reagieren“ unter dem
    ersten Beitrag (gemessen x 371–407 px, 20 px unter der Tabelle), die unter die fest positionierte Schaltfläche
    scrollt – Core-Verhalten, keine Änderung.
  - Kopfkommentar in `_buttons.scss` korrigiert (Rahmenbreite/Innenabstand unverändert, Bernstein).
  - *Getestet (0.6.3, installiert):* Testinstanz Responsive Gast 48/48 und Moderator `lo_test_officer` (Forenübersicht,
    Forum 5, Thema 1, Mitglieder, Artikel, Konversation) 48/48, Fokusrahmen 162 Schaltflächen bei 1440/932/430 px
    0 abgeschnitten, keine Schaltflächenabstände < 6 px, Frontend/Komponenten 0; lokal Responsive 48/48,
    Fokusrahmen 39/0, Frontend/Komponenten 0. Emuliert mit Chromium (Touch, 430 × 932, 932 × 430, 360 × 780),
    nicht auf einem echten iPhone/Safari.
- **Nicht getestet:** Touch-Geräte (dort kein Hover, wie Core), Browser ohne SVG-`border-image` (nicht bekannt;
  Rückfall wäre die transparente Fläche mit Text – nicht geprüft), Schaltflächen in Dialogen/Dropdowns nur
  stichprobenartig (Filterdialog der Mitgliederliste, Sortier-Dropdown).

**8a-2 – Hauptnavigation als Reiter, Kopfsuche als Feld mit Metallrand** (freigegeben 2026-12-07; v0.6.6)
- **Bestandsaufnahme:** Mockup (`reference/design-mockup.png`, Pixel gemessen): Reiter direkt nebeneinander mit
  kleiner Schräge, inaktiv dunkel (Fläche #231C1A → #080706, Kontur oben #5A4A40), aktiv rot (#AE0D0E → #620B08, Kontur
  #FA7143 → #D71610); Suchfeld abgerundet (≈ 8 px), dunkle Fläche (#040404 → #1C1B1B), 1 px Metallrand (oben #8A8179,
  seitlich #4C4541), Lupe rechts. Core 6.2.9 (`style/layout/pageHeader.scss`, `templates/pageHeaderSearch.tpl`,
  `js/WoltLabSuite/Core/Ui/Search.js`): Menüpunkte `.mainMenu .boxMenu > li > a` 50 px hoch in `.boxMenu
  { overflow: hidden }`; die Kopfsuche ist ab 1025 px ein Overlay unter der Leiste (Lupe `#userPanelSearchButton`,
  `.searchBarOpen`) aus drei Segmenten: Bereichsauswahl, Eingabe, Lupe. **Befund (bestehend seit Phase 4):** Der
  Fokusrahmen der Menülinks wurde von `.boxMenu` oben und unten (am ersten Reiter auch links) abgeschnitten –
  `check-focus-clip.cjs` mit neuer Option `LO_FOCUS_SELECTOR`: lokal 3 von 3 Menülinks betroffen.
- **Reiter (`_navigation.scss`):** dieselbe Nine-Slice-Form wie die Schaltflächen (`lo-button-shape`, Schräge 6 px),
  38 px hoch, 6 px Abstand oben/unten in der 50-px-Leiste, 4 px zwischen den Reitern (erster Reiter 4 px links) – genau
  die Ausdehnung des außen liegenden Fokusrahmens, der damit nicht mehr abgeschnitten wird. Zustände: inaktiv dunkel,
  Hover/geöffnetes Untermenü mit Goldkontur, aktiv rot mit hellroter Kontur (bleibt beim Überfahren rot). Die bisherige
  goldene Unterkante entfällt. Zähler im aktiven Reiter (Core `.badgeUpdate` #CC0001 auf Rot kaum abgegrenzt) dunkel mit
  Konturfarbe. Untermenüs unverändert (Lage geprüft: direkt unter der Leiste).
- **Kopfsuche (`_header.scss`, ab 1025 px):** Segmente bilden ein Feld: Fläche und Metallrand als zwei
  Hintergrundebenen (padding-box/border-box), Rand 2 px, Radius 8 px, Rand für ≥ 3 : 1 gegen den Seitengrund
  aufgehellt (#A39B93 → #6E6660); Segmente transparent, Trennlinie hinter der Bereichsauswahl, Hover hellt das Segment
  auf. Fokus: Goldrand am ganzen Feld (`:focus-within`), Bereichsauswahl und Lupe zusätzlich mit innen liegendem
  Fokusrahmen; die Eingabe zeigt den Fokus über den Goldrand und die Einfügemarke (kein zusätzlicher Ring über dem
  Rand). Mobil (≤ 1024 px) bleibt das Core-Overlay unverändert. Das Feld bleibt ein Overlay hinter der Lupe (E3);
  ein dauerhaft sichtbares Feld wie im Mockup wurde nicht umgesetzt (nicht beauftragt).
- **Getestet:** Kontrast-Gate 163 Paare, 0 unter Soll (20 neue Paare: Beschriftung gegen beide Verlaufsenden aller
  Reiterzustände min. 7,33 : 1, aktive Kontur 5,66 und Goldkontur 7,45 : 1 gegen die Leiste, Platzhalter 5,60 : 1,
  Metallrand 3,42 : 1 gegen den Seitengrund und 3,05 : 1 gegen das Feld, innerer Fokusrahmen 8,47 : 1; info: aktive
  vs. inaktive Fläche 2,13 : 1, zusätzlich unterscheidet die Kontur). Gerendert (`measure-contrast.cjs`): Reiter-
  beschriftung min. 8,76 : 1 (Testinstanz) bzw. 8,78 : 1 (lokal), Zähler 19,25 : 1. Fokus: Menülinks vorher lokal
  3/3 abgeschnitten, Vorschau 0.6.6 lokal 14 und Testinstanz 18 Links (1440/1100 px), 0 abgeschnitten; installiert
  Testinstanz (Forenübersicht, Thema 7; 1440/1100/430 px; Menülinks, Benutzerleiste und Schaltflächen) 110, 0
  abgeschnitten; lokal Standardschaltflächen 24/0. Tastaturprüfung mit Screenshot: Fokus auf Reiter, Lupe und
  Bereichsauswahl sichtbar. `check-responsive.cjs` Testinstanz Gast 48/48, Moderator 56/56, lokal 48/48 ohne Befund;
  `check-frontend.cjs` Testinstanz Gast und Moderator, lokal je 0; `check-components.cjs` (u. a. Such-Overlay öffnet,
  Eingabe fokussiert und klickbar, Dropdown über der Inhaltsfläche) Testinstanz und lokal je 0. Screenshots der lokalen
  Instanz: `tests/screenshots/phase8a2-v0.6.6/`.
- **Nicht getestet:** Menü mit so vielen Punkten, dass der Core Blätterpfeile einblendet (breitere Reiter: + 4 px je
  Punkt); Touch-Geräte ≥ 1025 px; nur Chromium.

**8a-3 – Metallleiste, Seitenketten, Banner-Ecken** (Rückmeldung des Projektverantwortlichen 2026-12-07 zu 0.6.6 mit
Screenshots: „Die Leiste selbst ist aber noch Default und sieht nicht so aus wie auf dem Mockup. Das muss zwingend
angepasst werden. Des Weiteren fehlen mir die weiteren dekorativen Elemente … wie z.B. die Ketten an den Seiten. Das Hero
Bild braucht in den Ecken auch zusätzliche dekorative Elemente“; v0.6.8)
- **Mockup (Pixel/Ausschnitte):** Die Leiste ist kein voll breiter Streifen, sondern eine Metallleiste in der
  Layoutbreite: helle Metallschienen oben/unten, dunkler Körper, rotes Glühen, an beiden Enden eine Kappe mit Horn oben
  und unten, hohler Außenkante und Spitze nach außen; daneben läuft das Kopfbild weiter. Kette links im Seitenrand mit
  Halterung und Spitze (unten Feuerschale im Seitenhintergrund). Das Banner hat im Mockup keine Eckornamente (Wunsch
  des Projektverantwortlichen, über den Mockup hinaus).
- **Leiste (`_navigation.scss`, ab 1025 px):** `.pageHeaderPanel` ohne eigenen Hintergrund; das Kopfbild liegt jetzt auf
  `.pageHeader` (Logo- und Leistenbereich, `_header.scss`, weicher Schatten zum Seitenhintergrund statt der früheren roten
  Unterkante). `.pageHeaderPanel > .layoutBoundary::before` = Körper (Ableitung `metal-256.webp`, abgedunkelt; Schienen 1 + 3
  + 1 px als Innenschatten; rotes Glühen), `::after` = beide Kappen als SVG aus Tokens (`lo-nav-cap-svg`, 60 × 80 px, ragt
  15 px über/unter die 50-px-Leiste, rotes Glühen per `drop-shadow`). Beide `z-index: -1` im eigenen Stapelkontext
  (`isolation`), ohne Interaktion. 1025–1599 px füllt die Leiste die Breite, die Kappen liegen im Innenabstand (64 px statt
  24 px); ab 1600 px ragen sie 36 px in den Seitenrand (Innenabstand wie zuvor). Reiter, Benutzerleiste, Untermenüs und
  Kopfsuche unverändert; das Such-Overlay schwebt 3 px unter der Leiste (vorher bündig an der roten Unterkante).
  Mobil (≤ 1024 px) unverändert.
- **Ketten (`_decorations.scss`, ab 1600 px; in 8a-4 ersetzt):** `chain-136.webp` (Ableitung aus `chain.webp`) an `.pageHeaderPanel::before/
  ::after`, 68 × 245 px, hinter den Kappen; Lage und Prüfung in `docs/decoration-integration.md`. Die Phase-7-Entscheidung
  „Ketten entfallen“ ist damit auf Wunsch aufgehoben.
- **Banner-Ecken (`_hero.scss`):** die Eckornamente der Inhaltsfläche an allen vier Ecken von `.box.loHero` (64 px, ≤ 768 px
  40 px), auf dem Bannerrahmen.
- **Zwischenstand:** 0.6.7 wurde nur lokal installiert (danach Kappen vergrößert, Schienen verstärkt, Ketten hinter die
  Kappen gelegt); dieselbe Version lässt sich nicht erneut installieren, daher 0.6.8 als Ergebnis (lokal und Testinstanz).
- **Getestet (installierte 0.6.8):** Kontrast-Gate 164 Paare, 0 unter Soll; gerendert Reiter 8,76 : 1, Benutzerleiste auf
  der Metalltextur 10,94 : 1 (Testinstanz und lokal, 1100/1440/1920 px). Geometrie der neuen Dekorationen (`scripts/testenv/check-decorations.cjs`, misst Pseudo-Element-Boxen gegen Viewport, Inhaltsrahmen, Menülinks und Textzeilen/Schaltflächen
  des Banners; 390/1100/1440/1600/1920/2560 px; lokal Dashboard, Testinstanz Dashboard als Gast und Forenübersicht als
  Moderator): 0 Befunde – kein waagerechtes Scrollen, Ketten im Seitenrand, kein Menüpunkt unter einer Kappe.
  `check-responsive.cjs` Testinstanz Gast 48/48, Moderator 56/56, lokal 48/48 ohne Befund; `check-frontend.cjs`
  Testinstanz Gast/Moderator und lokal je 0; `check-components.cjs` je 0; `check-focus-clip.cjs` (Menülinks,
  Benutzerleiste, Schaltflächen) Testinstanz 197 (Dashboard, Forenübersicht, Thema 7; 1920/1440/1100/430 px), lokal 120,
  0 abgeschnitten. Screenshots der lokalen Instanz: `tests/screenshots/phase8a3-v0.6.8/`.
- **Nicht umgesetzt / offen:** dauerhaft sichtbares Suchfeld in der Leiste (Mockup; E3, Rückfrage offen); der voll breite
  Brotkrumen-Streifen unter der Leiste auf Forenseiten (Mockup: Brotkrumen innerhalb der Layoutbreite, ohne Streifen);
  nur Chromium.

**8a-4 – Kopf und Seite als Einheit, Kappen nach Mockup, lange Ketten, Brotkrumen, Suchfeld in der Leiste**
(Rückmeldung des Projektverantwortlichen 2026-12-07 zu 0.6.8 mit Screenshot: „Brotkrumen ja, Suchfeld dauerhaft in die
Leiste. … Die Ketten sind zu kurz und entfalten damit keinerlei Wirkung. Header und die Seiten passen nicht mehr zueinander
und haben ein komisches Scrollverhalten. … Header und Seiten müssen zwingend als eine Einheit wirken. Die Leiste hat an den
neuen nachgebauten Kappen einen dickeren Rand als an der Leiste selbst. … Die Kappen müssen wie im Mockup aussehen.“;
v0.6.11, 0.6.9/0.6.10 nur lokal)
- **Ursachen (gemessen, 0.6.8 bei 1920 px):** Der Seitenhintergrund war `background-attachment: fixed`, der Kopf mit
  eigenem Bild scrollte darüber; Säulen und Banner kamen doppelt (Kopfbild und Seitenhintergrund in verschiedenen
  Maßstäben); harte Kante unter dem Brotkrumen-Band (y 350) und Schatten unter dem Kopf. Kappenband 8 px plus 1-px-Konturen
  gegen 5-px-Schienen.
- **Kopf/Seite (`_layout.scss`, `_header.scss`, ab 1025 px):** Seitenhintergrund scrollt mit (Breite = Viewport, Höhe nach
  Seitenverhältnis, unten 30 % Verlauf in den Grundton). Kopf ohne eigene Fläche und ohne Schatten; das Kopfbild liegt als
  `.pageHeader::before` mit elliptischer Maske nur noch als Burgkulisse hinter dem Logo und geht ohne Kante in den
  Seitenhintergrund über. ≤ 1024 px unverändert.
- **Leiste/Kappen (`_navigation.scss`, `_mixins.scss`):** Kappe neu gezeichnet, Maße am Mockup abgenommen (Horn ≈ 11 px über
  der Schiene, Spitze mittig, hohle Außenkante, Fuge am Ansatz); sie besteht nur aus dem Metallband in Stärke und Farben der
  Schienen (6 px: 1 hell, 4 Mitte, 1 dunkel) und ist innen transparent. Der Leistenkörper reicht bis in die Kappenspitzen
  (`clip-path`-Sechseck unter dem Band), Textur und Schienen laufen ohne Absatz in die Kappe. Schatten/Glühen auf
  `.pageHeaderPanel::before` (das `clip-path` würde äußere Schatten abschneiden).
- **Ketten (`_decorations.scss`):** lang und dünn wie im Mockup (`chain-long.webp`, 42 × 623 px), von oberhalb der Seite bis
  290 px unter die Leiste, nahe der Inhaltsfläche; Details in `docs/decoration-integration.md`.
- **Brotkrumen (`_pages.scss`, ab 769 px):** kein voll breites Band mehr; die Liste selbst ist ein kleines deckendes Feld
  (gleiche Farbe `wcfNavigationBackground`, damit die geprüften Kontrastpaare gelten) in der Layoutbreite.
- **Suchfeld (`_header.scss`, ab 1280 px; ersetzt E3 auf Wunsch):** `#pageHeaderSearch` dauerhaft rechts in der Leiste
  (320 × 36 px), Suchknopf der Benutzerleiste ausgeblendet; Search.js setzt Inline-Werte nur nach Klick auf diesen Knopf
  (6.2.9 `Ui/Search.js`, `openSearch()`), Formular und Bereichsauswahl unverändert. Eingabe ist jetzt ein regulärer
  Tab-Stopp: Goldring 2 px um das Feld (`:has(:focus-visible)`). 1025–1279 px bleibt das Overlay aus 8a-2, weil das Feld dort
  Menüpunkte verdrängte (Vorschau 1100 px, Gast: Menü bis „Mi…“ mit Blätterpfeil).
- **Getestet:** siehe `docs/development-environment.md` §5c-13.

**8a-5 – Seitenleisten-Boxen, Benutzerleiste als Reiter, Footer nach Mockup** (Rückmeldung des Projektverantwortlichen
2026-12-08 zu 0.6.11 mit Screenshot: „zu 1: ja“ (8a-4 abgenommen), „zu 2: ja, der aktuelle Default passt nicht mehr
wirklich dazu“ (Benutzerleiste als Reiter), „zu 3: der Footer soll exakt wie auf dem Mockup aussehen“, „zu 4: ja“
(Suchfeld ab 1280 px); „Die Überschriften darin bzw der Block der Überschriften wirkt leblos und nicht sauber
ineinanderpassend. Zudem sind auf dem Mockup an den Ecken der Rahmen kleinere Verzierungen“; danach: „Für die Aufgabe
sind neue Elemente im Repo abgelegt. Nutze diese dafür“ → `docs/asset-addendum-step-10.md`, Commit `b74bd2d`; v0.6.14,
0.6.12/0.6.13 nur lokal)
- **Seitenleisten-Boxen (`_sidebar.scss`, `_boxes.scss`):** Rahmen aus dem gelieferten `sidebar-widget-frame.webp` als
  Nine-Slice-Ableitung (Ecken mit den Verzierungen des Mockups, 8 px nach außen, Fläche `$lo-box-bg` = Innenfläche des
  Bilds). Überschrift als Titelschild aus demselben Bild (3-Slice mit `fill`, 38 px, Inter 17 px/700, Breite nach Text),
  das auf der oberen Rahmenkante sitzt; ersetzt Unterkante und Abstand der Überschrift aus Phase 4. Inhalt 8 px unter dem
  Schild (Pergament- und Tabellenboxen mit eigener Kopfzeile ausgenommen). `.boxInfo`: Core setzt `color: inherit` auf
  den Titel, deshalb Farbe explizit aus `--wcfSidebarHeadlineText`. Einzelheiten `docs/frame-integration.md`.
- **Benutzerleiste (`_navigation.scss`, ab 1025 px):** jeder Eintrag ein Reiter in Form und Zuständen der Hauptmenü-Reiter
  (Nine-Slice, 38 px, Hover/geöffnet Goldkontur); Symbole 24 px, Avatar 26 px; Zähler (Core absolut bei left 35 px) an die
  rechte obere Ecke des Reiters. Gast: „Anmelden“/„Registrieren“/Sprache als Textreiter.
- **Footer (`_footer.scss`):** ab 1025 px wie im Mockup: Die Unterkante der Inhaltsfläche läuft als Metalllinie der Szene
  `footer-background.webp` über die Seite, mittig die Zierleiste mit Wappen (`footer-bar-560.webp`), seitlich die
  Feuerschalen der Szene; darunter eine Zeile in drei Spalten (links weitere Footer-Boxen, Mitte Footer-Menü, rechts
  Copyright des Core). Ohne Template-Änderung: Die Zwischencontainer des Core werden mit `display: contents` aufgelöst;
  `.main` wächst nicht mehr bis ans Fensterende (sonst läge die Linie unter dem Rahmen), stattdessen der Footer. Szene in
  `::before` unter dem Inhalt (`z-index: -1`; der ganze Footer mit `z-index: -1` machte in 0.6.13 die Links unklickbar).
  ≤ 1024 px schlichter Footer (Grundton, feine Linie, zentriert). Einzelheiten `docs/decoration-integration.md`.
- **Bewusste Abweichungen vom Mockup:** Gildenzeile links (Mockup: „Loot & Order – World of Warcraft Gilde“) gibt es im Core nicht; sie
  wäre eine Footer-Text-Box im ACP (Inhalt, nicht Stil – Anlage auf der Testinstanz nicht freigegeben; *in 8a-6 freigegeben und angelegt*). Rechts steht der
  Copyright-Text des Core („Community-Software: WoltLab Suite™ 6.2.9“) statt „Powered by WoltLab Suite®“ mit Logo (Template-
  Text des Core, der Stil bleibt ohne Templates). Die Links der Mitte (Mockup: Impressum, Datenschutz,
  Nutzungsbedingungen, Kontakt) sind Inhalt des Footer-Menüs im ACP; lokal steht nur „Datenschutzerklärung“, auf der Testinstanz
  „Datenschutzerklärung“, „Kontakt“, „Impressum“. Mittlere Zacken an den Seiten des gelieferten Rahmens entfallen (Nine-Slice).
  Inhaltsfläche und Willkommensbanner behalten ihre Rahmen aus Phase 4/8a-3. Auf kurzen Seiten erscheinen die
  Feuerschalen des Seitenhintergrunds und der Footer-Szene zugleich.
- **Getestet:** siehe `docs/development-environment.md` §5c-14.

**8a-6 – Kopf-Ecken statt Ketten, Rahmen mit Eckverzierungen für Inhaltsfläche und Banner, Gildenzeile** (Rückmeldung
des Projektverantwortlichen 2026-12-08 zu 0.6.14: „zu 1: ja“ (Footer-Text-Box mit Gildenzeile im ACP der Testinstanz),
„zu 2: ja, einbauen. aktuelle Ketten ersetzen bzw vorerst entfernen“ (Kopf-Ecken), „zu 3: ja“ (neuer Rahmenstil auch für
Inhaltsfläche und Willkommensbanner), zu 4 (Avatare): eigenes Paket – Konzept siehe unten; v0.6.19, 0.6.15–0.6.17 nur
lokal, 0.6.18 von der Testinstanz wegen Größe abgelehnt)
- **Kopf-Ecken (`_decorations.scss`):** `header-corner-*-1064.webp` ab 1600 px oben in den Seitenecken, wie im Mockup
  nach oben über die Seite versetzt (Arm weitgehend oberhalb, sichtbar Axtblatt und Kette); die Kette des Motivs hängt
  an der Stelle der Kette aus 8a-4 im Seitenrand, Speerspitze 589 px unter der Seitenoberkante. Ersetzt die langen Ketten
  (`chain-long.webp` gelöscht). Einzelheiten und Messwerte `docs/decoration-integration.md`.
- **Rahmen (`_frames.scss`, `_hero.scss`, `_pages.scss`, `_sidebar.scss`, Mixin `lo-frame-ornate`):** Inhaltsfläche und
  Willkommensbanner im Rahmen der Seitenleisten-Boxen (gleiche Nine-Slice-Grafik 1,5-fach, Metallband in der bisherigen
  Rahmenstärke 12 px – Layout und Footer-Linie unverändert); Eckornamente aus Phase 7/8a-3 entfernt; Profilseite mit
  durchgehendem Rahmen über mehrere Teilflächen. Einzelheiten `docs/frame-integration.md`.
- **Gildenzeile (Inhalt, nicht Stil):** HTML-Box „Loot & Order – Gildenzeile im Footer“ an Position „footer“, CSS-Klasse
  `loFooterGuild`, ohne Titelzeile, überall sichtbar, Inhalt `<p>Loot &amp; Order – World of Warcraft Gilde</p>`; angelegt
  mit `scripts/testenv/create-footer-box.cjs` (ACP-Formular, bricht ab, wenn die Box existiert) lokal und auf der
  Testinstanz (Protokoll `docs/development-environment.md` §5d). `_footer.scss` setzt im Raster den Core-Abstand
  `margin-top: 20px` (box.scss, `.boxesFooter .box:not(:first-child)`) zurück – sonst lag die Zeile 10 px unter den
  Links. Für die Zielseite muss die Box dort im ACP angelegt werden (Skript oder von Hand).
- **Paketgröße:** Die Testinstanz lehnte 0.6.18 (2 147 426 Byte, Kopf-Ecken in 1254 px / q85) ab: „größer als das
  PHP-Limit upload_max_filesize und/oder post_max_size“; 0.6.14 (rund 1,91 MB) war angenommen worden. Mit 1064 px / q80
  ist 0.6.19 2 063 422 Byte groß. Das Limit selbst ist nicht ausgelesen (Systemoption, nicht eingesehen); aus den beiden
  Werten folgt nur, dass es zwischen 2 063 422 und 2 147 426 Byte liegt – vermutlich 2 MiB (2 097 152 Byte), dann
  bleiben 33 730 Byte Reserve.
- **Avatare (Rückmeldung „zu 4“), Konzept für ein eigenes Paket – nicht umgesetzt, Freigabe und Paketkennung offen:**
  geprüft im Core 6.2.9: `UserProfile::getAvatar()` (`lib/data/user/UserProfile.class.php`) löst das Ereignis
  `getAvatar` mit `['avatar' => null]` aus, wenn der Benutzer kein eigenes Bild hat (`avatarPathname === null`), Avatare
  nicht gesperrt sind und der Betrachter sie sehen darf; ein Ergebnis, das `IUserAvatar` implementiert, ersetzt den
  `DefaultAvatar`. Paket mit (1) zwei Benutzeroptionen (userOption-PIP) „Volk“ und „Klasse“ als Auswahlfelder im Profil,
  (2) einem Ereignis-Listener (eventListener-PIP) auf `wcf\data\user\UserProfile`/`getAvatar`, der aus
  `getUserOption()` den Pfad wählt (Volk-Klasse → Klasse → neutraler Standard) und ein `StaticAvatar` liefert, (3) den
  Bildern aus Commit `6508ab2` (`assets/avatars/`, file-PIP). Getrennt vom Stil, weil ein Stilpaket keine
  PHP-Klassen und Benutzeroptionen mitbringen soll und der Stil ohne das Paket weiter funktionieren muss.
- **Getestet:** siehe `docs/development-environment.md` §5c-15.
- **Abnahme und Nachtrag v0.6.20 / Avatar-Paket** (Rückmeldung 2026-12-08 zu 0.6.19: „zu 1: ja“ (8a-5 und 8a-6
  abgenommen), „zu 2: ist bereits auf 16M angepasst. wird auch auf dem Zielsystem so sein“ (Upload-Limit), „zu 3: ja,
  freigegeben“ (Avatar-Paket)):
  - Kopf-Ecken wieder in voller Auflösung (`header-corner-*-1254.webp`, 1,65x); 0.6.20 = 2 147 646 Byte, von der
    Testinstanz angenommen.
  - **Korrektur einer Regression aus 8a-5:** Der nach oben gezogene Footer fing im unteren Bereich der Inhaltsfläche
    Klicks ab (Überlappung 82–183 px, davon 52 px Rahmen und Innenabstand); gefunden beim Avatar-Test. Footer jetzt
    `pointer-events: none`, Inhalte der Footer-Zeile wieder `auto`; neue Prüfung in `check-decorations.cjs`. Betroffen
    waren 0.6.14–0.6.19 auf allen Desktop-Breiten ab 1025 px.
  - Avatar-Paket v0.1.1 (eigene Kennung, vorläufig `com.example.lootandorder.avatars`): umgesetzt und lokal getestet,
    Einzelheiten `docs/avatar-package.md`; 0.1.0 griff in der Box „Team-Mitglieder online“ nicht (Unterklasse
    `UserOnline`), korrigiert mit `inherit`.
  - Getestet: `docs/development-environment.md` §5c-16.
- **Avatar-Paket v0.1.2 und Stil v0.6.21** (Rückmeldung 2026-12-08 zu 0.1.1: „zu 1: ja / zu 2: Himmelsgeborenen / zu 3:
  nur Paketbilder eckig / zu 4: Pflichtfelder nicht, aber gerne auch bei der Registrierung als freiwillige Angabe
  abfragen“):
  - Paket: deutsche Bezeichnung „Himmelsgeborenen“ für `skyborne`; beide Felder freiwillig und im
    Registrierungsformular (`askduringregistration`, vom Core-PIP gelesen, nicht im XSD 6.2.9 – dokumentierte
    Abweichung im Build); auf der Testinstanz installiert (ID 11), Volk/Klasse der Testbenutzer 3–6 gesetzt.
  - Stil: nur Paketbilder und die Ringe dahinter (Profilkopf, Benutzerkarte) eckig; andere Avatare bleiben rund.
  - Getestet: `docs/development-environment.md` §5c-17, `docs/avatar-package.md`.

**8c – Forenbeiträge auf Pergament** (Vorgabe des Projektverantwortlichen 2026-12-07: „Auch die eigentlichen
Forenbeiträge sollen in der Pergament Optik dargestellt werden … Überlege zusätzlich wie die Seitenleiste mit dem
User … nahtlos eingebunden … wird“; löst die Phase-5-Entscheidung „Beiträge bleiben dunkel“ ab)
- **Bestandsaufnahme** (Testinstanz, nur GET, 1440/430 px, Themen 1/3/4/6/7, Konversation 1, Schnellantwort):
  Core `style/ui/message.scss` – Beitrag `.message` ab 769 px als Flex-Zeile, Autorenspalte als eigener Kasten
  (`align-self: flex-start`, `--wcfSidebarBackground`, Rand, Radius) mit 20/30 px Außenabstand zur Inhaltsspalte;
  ≤ 768 px Spalte als Kopfleiste (`margin: 0 -10px`). Liste mit Trennlinien in `--wcfContentBorder` und 30 px
  Abstand. Zitat, Spoiler und Codeblock nutzen `--wcfContentBackground`, Code und Editor zusätzlich
  `--wcfContentText`; Tabellenkopf, Kennzahlen (`dl.dataList > dt`: `--wcfContentDimmedText`), Überschriften
  (`--wcfContentHeadline*`) und Umfrage (`--wcfContentContainerBackground`) lesen weitere Variablen.
- **Gestaltung:** Jeder Beitrag ist ein Blatt (`lo-parchment-surface`, Kontur `$lo-border-strong`, rote Kopfkante
  3 px wie zuvor die Autorenspalte, Innenschatten wie die Themenliste). Die Autorenspalte ist kein eigener Kasten mehr,
  sondern eine Spalte desselben Blatts: Textur läuft durch, abgesetzt nur durch einen Tintenschleier
  (`$lo-post-sidebar-veil`) und eine Trennlinie (`$lo-parchment-rule`), über die volle Blatthöhe (`align-self:
  stretch`); bei „Seitenleiste rechts“ liegt die Linie links. ≤ 768 px wird sie zur Kopfleiste des Blatts mit
  Trennlinie unten; das Blatt übernimmt den Core-Versatz von 10 px. Rang-Plakette ohne Farbklasse dunkel wie in
  Boxen; Avatar mit feiner Tintenkontur. Die Core-Außenabstände zwischen Spalte und Inhalt werden Innenabstände
  (15 px bzw. 20/24 px), Spaltenbreiten des Core (200/240 px) bleiben. Trennlinien der Liste entfallen, Abstand
  zwischen Blättern 30 px.
- **Elemente im Blatt:** Zitat mit Tintenschleier und roter Kante (Gold auf Pergament 1,4 : 1), Titel in Tinte;
  Codeblock bleibt dunkle Einlage (Mixin `lo-dark-content-vars` stellt Inhaltsvariablen und Goldfokus zurück; Prism-
  Farben unverändert geprüft); Spoiler: Stahlleiste, Inhalt auf Pergament; Tabellen: Linien in Tinte, Zebra
  `$lo-post-zebra`; Umfrage ohne dunkle Fläche, Balkenbahn in Tinte, Balken `$lo-red-dark` (`$lo-red` nur 2,34 : 1);
  Signatur ab 769 px mit Deckkraft 0,85 statt 0,8 (Link sonst 4,45 : 1), Hover des Core weiter wirksam; Bearbeiten im
  Beitrag (`.messageBody.editor`) als dunkle Editor-Einlage. Kopf, Fußnotizen, Kennzahlen, Anhänge, Reaktionen,
  Plaketten und Schaltflächen folgen über die umdefinierten Variablen bzw. bleiben unverändert.
- **Links im Beitragstext und in der Signatur unterstrichen** (gilt auch für dunkle Kontexte): Link- und Textfarbe
  unterscheiden sich auf Pergament nur um 1,12 : 1, auf dunklem Grund um 1,56 : 1 – WCAG 1.4.1 verlangt dann ein
  zweites Merkmal (bisher nicht erfüllt, bei dieser Prüfung gefunden). Ausnahmen: Schaltflächen, Bildlinks,
  Zeilennummern im Codeblock.
- **Bewusst ausgenommen:** Schnellantwort (`li#messageQuickReply`) bleibt ein dunkles Editorformular wie alle
  übrigen Formulare; reduzierte Listen (`.messageReducedList`).
- **Aufgeräumt:** verwaister Kommentar am Dateiende von `_messages.scss` (seit Phase 5 ohne Regel) entfernt.
- **Getestet:** Kontrast-Gate 140 Paare, 0 unter Soll (13 neue Paare; zwei Entwurfswerte fielen durch und wurden vor
  der Installation korrigiert: Umfragebalken `$lo-red` 2,34 : 1 → `$lo-red-dark` 4,32 : 1, Signatur-Link bei 0,8
  Deckkraft 4,45 : 1 → 0,85 mit 4,88 : 1). Gerendert (`measure-contrast.cjs`, Testinstanz, Themen 1/3/6/7, 1440/430 px,
  Vorschau 0.6.4): 25 Selektoren mit Textknoten, alle ≥ 4,5 : 1, kleinster Wert Benutzername in der Autorenspalte
  4,77 : 1 (Textur), Signatur-Link 4,78 : 1, Beitragstext 8,49 : 1, Zeitangabe 5,33 : 1; Zeilennummern im Code sind
  ein `::before`-Inhalt (nicht messbar), berechnete Farbe Gold auf `$lo-code-bg`. Fokus: `check-focus-clip.cjs`
  (Themen 3/6/7, Konversation 1, 1440/932/430 px, Details offen) 125 Schaltflächen, 0 abgeschnitten; Tab-Navigation
  mit Screenshot: Tintenring sichtbar an Benutzername, Textlink, Spoiler, Fußschaltfläche, Goldring an der
  Kopierschaltfläche im Codeblock. Schaltflächenabstände < 6 px: keine (Themen 4/6/7, 3 Viewports). Installiert
  (0.6.4): `check-responsive.cjs` Testinstanz Gast (Dashboard, Forenübersicht, Forum 4, Thema 7, Mitglieder,
  Anmeldung) 48/48 und Moderator `lo_test_officer` (Forenübersicht, Forum 5, Themen 1/3/6/7, Konversation 1) 56/56
  ohne Befund; `check-frontend.cjs`/`check-components.cjs` je 0; lokal (Core, ohne Forum) Responsive 48/48,
  Fokusrahmen 24/0, Frontend/Komponenten 0. Sichtprüfung 1440/932/430 px als Veteran und Moderator (Auswahl-
  Checkbox im Beitragskopf), Schnellantwort, Konversation, Umfrage, Anhang, geöffneter Spoiler, Editor im Beitrag.
- **Nachtrag 0.6.5 – zusätzliche Testdaten (freigegeben 2026-12-07) und Korrektur:** Auf der Testinstanz in Thema 7
  angelegt: Beitrag 27 (`lo_test_veteran`: Überschriften h2/h3, Inline-Code, Tabelle mit Kopfzeile `th`, Erwähnung),
  Beitrag 28 (`lo_test_grunt`, deaktiviert), Beitrag 29 (`lo_test_shaman`, gelöscht mit Grund); Protokoll in
  `docs/development-environment.md` §5d. **Befund:** Die Erwähnung (`.userMention`) war in 0.6.4 kaum lesbar – der
  Core färbt sie mit `--wcfSidebarBackground`/`--wcfSidebarLink`, und das Blatt hatte die Sidebar-Variablen für die
  Autorenspalte auf Tinte/Dunkelrot umgestellt (dunkelrot auf dunklem Grund). **Korrektur 0.6.5:** Erwähnung (auch im
  Editor, `.ck.ck-content .mention`) setzt die drei Variablen lokal zurück (Stahl, Gold, Hellgold), ohne Unterstreichung
  (Chip ist zweites Merkmal); gerendert 7,45 : 1. Kontrast-Gate jetzt 143 Paare, 0 unter Soll.
- **Getestet 0.6.5 (installiert, Testinstanz, nur GET):** `measure-contrast.cjs` Thema 7 (Moderator, 1440/430 px):
  Erwähnung 7,45, h2 9,57, h3 9,43, `th` 8,70, Inline-Code (`kbd`, Core-Kasten) 9,74, eingeklappter gelöschter Beitrag
  Titel 9,63 / Text 9,69 / Link 6,00, Plakette „Deaktiviert“ (Core grün) 4,63, Signatur Text 7,34 / Link 4,56,
  Zeitangabe 5,33, Benutzername 4,77, Beitragstext 8,49 : 1. Der Selektor `.messageText p` meldete zunächst 1,18 : 1:
  **Messartefakt**, belegt – betroffen ist nur der Absatz mit Erwähnung (`p:has(.userMention)` 1,18, alle übrigen 16
  Absätze 8,49); das Werkzeug misst die Textbox aller Inhalte des Absatzes, die den dunklen Chip einschließt; die
  Textknoten des Absatzes enden exakt am Chip (1440 px: Text x 322–410,70, Chip ab 410,70; 430 px: 24–106,78 / ab
  106,78), keine Überdeckung. Grenze im Kopf von `measure-contrast.cjs` dokumentiert. Fokus Thema 7 (1440/932/430 px,
  Details offen) 65 Schaltflächen, 0 abgeschnitten; `check-responsive.cjs` Moderator (Forenübersicht, Forum 5, Themen
  1/3/6/7, Konversation 1) 56/56 ohne Befund; `check-frontend.cjs` als Moderator (neu: `LO_STORAGE_STATE`; bisher lief
  das Skript nur als Gast, Konversation 1 lieferte dann korrekt HTTP 403) 35/35 ohne Befund; `check-components.cjs`
  (Gast) 0. Lokal 0.6.5: Responsive 48/48, Fokusrahmen 24/0, Frontend/Komponenten 0. Sichtprüfung der Beiträge
  27–29 an 1440/430 px (Screenshots nur im Arbeitsverzeichnis).
- **Nicht getestet:** Beiträge ignorierter Benutzer, eingebettete Medien, Benutzernamen mit Gruppenfarbe aus dem ACP
  (Kontrast hängt von der gewählten Farbe ab); nur Chromium. Keine Repository-Screenshots (Forum nur auf der
  Testinstanz).

**8b – QS-Suite** (begonnen 2026-12-08 nach Freigabe „zu 4: ja“; umgesetzt und getestet mit v0.6.27; Rückmeldung umgesetzt mit v0.6.28, Kappen mit v0.6.30/v0.6.31, abgenommen 2026-12-08; Kennungswechsel v0.6.32 lokal und auf der Testinstanz)
- **Plan → Stand:** Playwright-Suite `scripts/testenv/qa-suite.cjs` mit Startseite, Forum, Board, Thema (Beiträge),
  Seitenleisten, Profil, Anmeldung, Registrierung, Dialog (Mitgliederfilter, Fokusfalle), Formular (Registrierung,
  Gruppenbewerbung), Suche (geöffnet), mobiler Navigation (geöffnet), Konversation; 5 Viewports, Screenshots je
  Seite/Viewport (Arbeitsverzeichnis), horizontales Scrollen, Konsole/Seitenfehler, HTTP, Netzwerk (fremde Hosts,
  `/reference/`), axe-core 4.14.1 lokal (WCAG 2.0–2.2 A/AA), Tastaturfokus (sichtbar, Indikator, Verdeckung,
  Reihenfolge). Einzelheiten, Einordnung mit Belegen und Ergebnisse: `docs/qa-suite.md`.
- **Kontrast über axe hinaus:** Die als „incomplete“ gemeldeten Textknoten (Pseudo-Elemente des Stils) wurden per
  Pixelmessung nachgeprüft (`axe-incomplete-selectors.cjs` + `measure-contrast.cjs`). Zwei echte Befunde behoben:
  Pflichtfeld-Sternchen 3,03 → 5,30 : 1 (0.6.26), Reaktionszahl in Themenlisten 3,45 → 5,65 : 1 (0.6.27). Ein
  Messfehler des Werkzeugs (Core-`!important` schlug die Transparenzregel) wurde korrigiert.
- **Durch den Stil behobene Core-Lücken (0.6.22–0.6.25):** Linkunterstreichung im Fließtext, `.boxEditButton` im
  Fokus, Editor-Reiter mobil mit Namen, Abstand `dl.dataList` ≥ 24 px.
- **Moderierte Benutzergruppe:** Gruppe 6 „Testgruppe Raid (QS)“ auf der Testinstanz (Leiter `lo_test_officer`),
  Gruppenliste und Bewerbungsformular als `lo_test_grunt`/`lo_test_officer` je 10 Läufe 0 Befunde, Gast HTTP 403
  (erwartet) 0 Befunde.
- **Endlauf 0.6.27:** alle Läufe 0 Befunde (Testinstanz Gast 60, Offizier 18, Gruppenseiten 22; lokal Gast 40,
  Administrator 12), 0 Netzwerkbefunde.
- **Mockup-Vergleich:** `docs/mockup-comparison.md` (A1–A14; offen A12 Badge auf der Titelplakette, A14 Forensymbole).
- **Bewusste Abweichung:** Fokusreihenfolge im Kopf Navigation → Benutzerleiste → Logo (E2).
- **Nicht behebbar im Stil (Core/Forum-Markup):** siehe `docs/qa-suite.md` §Core-Lücken.
- **Nicht getestet:** andere Browser als Chromium; Bildschirmleser (nur axe-/Fokusprüfung); Seiten mit Bewerbungen
  oder Gruppenmitgliedern (keine Bewerbung angelegt).
- **Rückmeldung 2026-12-08 → v0.6.28 / Avatar-Paket 0.1.3:**
  - Avatare „nicht einheitlich mittig“: Ursache in den Bildern (Rahmen bei 15 Volk-Klasse-Bildern bis 42 von 512 px
    links der Mitte), nicht im CSS; 26 Bilder neu zentriert (`scripts/recenter-avatars.py`), Avatar-Paket 0.1.3 lokal
    installiert, Testinstanz wartet auf Freigabe.
  - Plakettenkappen „gespiegelt und verdreht“: Das Titelschild der Quelle ist um 180° gedreht statt gespiegelt
    (Spitzen y 54/44, Enden 46/36 px); neue Ableitung mit gespiegeltem linken Ende, Slices 39/39.
  - Dunkler Grund hinter den Plaketten: drei Varianten lokal verglichen (aktuell, Pergament bis an den Rahmen, warmes
    Braunband); umgesetzt Pergament bis an den Rahmen für Boxen mit Pergamentinhalt, Schild mit leichtem Schatten.
  - Benutzerbox: CMS-Box „Dein Charakter“ (Typ Template, `content/boxes/`, Skript mit Rückbau), Profil wie „Angemeldet
    als“ plus Kontrollzentrum, Benachrichtigungen, Moderation, Konversationen (mit Zählern); Zugang nur registrierte
    Benutzer. Inhalt im ACP, nicht im Stilpaket (Stil bleibt ohne Templates). Lokal angelegt; Testinstanz wartet auf
    Freigabe.
  - A14 geklärt (Forum-ACP: Symbol je Forum und Zustand einstellbar → Inhalt). A12 und Ellipsis bleiben („zu 2: nein“).
  - Endlauf 0.6.28: Testinstanz Gast 60, Offizier 18; lokal Gast 40, Administrator 12 Läufe, alle 0 Befunde.
- **Rückmeldung 2026-12-08 zu 0.6.28 → v0.6.30** („zu 1: ja / zu 2: ja / zu 3: Pergament Hintergrund ja, Kappen nein“):
  - Avatar-Paket 0.1.3 und Box „Dein Charakter“ (mit Konversationen) auf der Testinstanz; Pergament abgenommen.
  - Kappen: Schild 12 px höher auf der Rahmenleiste wie im Original (Leiste läuft in die Spitze), rotes Glühen oben,
    Seitenleiste `padding-top: 15px` (Core schneidet die Seitenleiste ab); fünf Lagen und drei Glühvarianten lokal
    verglichen.
  - Endlauf 0.6.30: Testinstanz Gast 60, Offizier 18 (0 Befunde); lokal Administrator 12 (0), Gast 40 mit 1 Befund
    (`target-size` hinter dem offenen Mobilmenü, gemessen als Messartefakt eingeordnet, `docs/qa-suite.md`).
- **Rückmeldung 2026-12-08 zu 0.6.30 → v0.6.31** (Kappen „synchron und harmonisch“, aber Grund im rechten Ende passt
  nicht; „zu 2: ja“; „zu 3: erstelle Vorschläge“ zu Paketname und Lizenz):
  - Steingrund im rechten Ende = an der Naht gespiegelte Mitte (Helligkeit 25 → 50, Mitte 51).
  - QS-Suite: Einordnung `covered` (Ziel hinter dem offenen Mobilmenü) mit Gegenprobe.
  - Vorschläge zu Paketkennung und Lizenz in `docs/license-information.md`.
  - Endlauf 0.6.31: Testinstanz Gast 60, Offizier 18; lokal Gast 40, Administrator 12 Läufe, alle 0 Befunde.
- **Rückmeldung 2026-12-08 zu 0.6.31 → v0.6.32 / Avatar-Paket 0.1.4** (Titelschild und Kappen abgenommen; Kennung
  Variante A `de.pf90.*`; Lizenz nach Empfehlung):
  - Kennung, `<license>`, `<copyright>`, `LICENSE` umgesetzt; sonst keine inhaltliche Änderung.
  - Wechsel lokal getestet (Deinstallation alt, Installation neu): Volk-/Klasse-Werte gehen verloren, Variablen des alten
    Stils ebenso, CMS-Boxen bleiben; QS lokal Gast 40, Administrator 12 Läufe, 0 Befunde (`development-environment.md` §5c-22).
  - Testinstanz: umgestellt nach Freigabe (Pakete 13/14, §5c-23); QS dort je 5 Befunde, alle am neu installierten
    Fremdpaket „Gamification — Benutzerlevel und Fortschritt“ (Benutzername in der Autorenspalte 1,18:1) – Umfang offen.
- **Rückmeldung 2026-12-08 zum Fremdpaket „Gamification“ → v0.6.33/v0.6.34 und Box-Vorlage** („Plugin kommt auf die
  Zielseite, an Horde-Palette anpassen“; Fortschritt in „Dein Charakter“ zwischen Avatar und Links, nur wenn das Plugin
  installiert und verfügbar ist; ACP-Link unter dem Rang nur mit Backend-Zugriff; Nachtrag: Linktext abgeschnitten,
  kürzerer Begriff):
  - `_gamification.scss`: 15 Stufen in Horde-Farben (Level 1–149, ab 150 Höchststufe), Name auf Stahl in Hellgold,
    Balken in Horde-Rot; 35 neue Kontrastpaare, gesamt 205, 0 unter Soll (`docs/design-tokens.md`).
  - Box: Paketbox über `BoxHandler::getBoxByIdentifier()` eingebettet (ohne Paket oder bei deaktivierter Box entfällt der
    Block), eigenständige Paketbox per CSS ausgeblendet; ACP-Link mit `admin.general.canUseAcp`, Text
    `wcf.global.acp.short` „Administration“; `create-character-box.cjs --update`.
  - Lokal (Box 22) und Testinstanz (Paket 14 → 0.6.34, Box 26) aktualisiert; QS Testinstanz Gast 60 und Offizier 18
    Läufe, je 0 Befunde (vorher je 5 am Fremdpaket); Details `development-environment.md` §5c-24, `qa-suite.md`.
  - **Abgenommen 2026-12-08** („zu 1: ja, zu 2: ja, zu 3: ja“: Stufenfarben, Box mit Fortschritt und Link
    „Administration“, Wegfall des Fortschritts bei deaktivierter Paketbox).

### Phase 9 – Packaging · *freigegeben 2026-12-09, umgesetzt und getestet, abgenommen 2026-12-09*
- `scripts/build.sh` (Struktur- und Asset-Prüfung, SCSS zusammenführen + testkompilieren, Variablen erzeugen,
  `images.tar`, `style.tgz`, Paket, SHA-256), `scripts/validate.sh` (XSD, Archivinhalt, Dateiendungen,
  Pfade, Größen), Strukturvergleich mit ACP-Export, Installation **und** Update-Test in frischer Instanz,
  Deinstallationstest, `docs/installation.md`.
- **Ergebnis:** `build.sh` erzeugt zusätzlich das eigenständige Importarchiv ohne Cinzel (A1-Zusatz) und
  `SHA256SUMS` für beide Artefakte; Paket 0.6.36 dabei unverändert. Strukturvergleich mit dem ACP-Export: keine
  fehlende Variable, Unterschiede nur Core-Vorgaben/abgeleitete Werte und vom Core erzeugte Dateien. In frischer
  Instanz getestet: Neuinstallation, Deinstallation, Update 0.6.32 → 0.6.36, Deinstallation nach Update, Import und
  Löschen des Importarchivs – je QS 40 Läufe 0 Befunde, Aufräumen vollständig (`development-environment.md` §5c-26).
  Anleitung `docs/installation.md`. Nicht getestet: erneuter Import desselben Importarchivs, Deinstallation bei
  Benutzern mit eigener Stilwahl.

### Phase 10 – Release · *freigegeben 2026-12-09, umgesetzt und getestet, abgenommen 2026-12-09*
- Release Notes, bekannte Einschränkungen, Lizenzinformationen, Version 1.0.0, finale Abnahme gegen
  `docs/acceptance-criteria.md`; Bereitstellung erst nach Freigabe.
- **Ergebnis:** Version 1.0.0 (Inhalt = 0.6.36 bis auf Version/Datum), `docs/release-notes.md` mit Umfang, bekannten
  Einschränkungen, nicht Getestetem und Endabnahme (6 Kriterien erfüllt, 1 mit Einschränkung: Impressum ohne Inhalt
  nicht prüfbar). Update 0.6.36 → 1.0.0 lokal und auf der Testinstanz, Neuinstallation/Deinstallation/Import mit dem
  Release-Archiv in frischer Instanz – QS jeweils 0 Befunde (`development-environment.md` §5c-27). Lizenzinformationen
  unverändert gültig (`license-information.md`). Zielseite: installiert der Projektverantwortliche selbst (Entscheidung 2026-12-09).

---

## 6. Zusätzliche Grafikanforderungen

| ID | Zweck | Dateiname | Größe / Format | Anforderungen | Priorität |
|---|---|---|---|---|---|
| G1 | WoltLab-Favicon-Vorlage | `assets/logo/favicon-template.png` | 512 × 512 px, PNG, RGBA | Motiv wie `favicon.png` (Horde-Emblem auf dunklem Grund), bei 48 px noch erkennbar, kräftige Kontur, kein Text; volle Deckung oder saubere Transparenz | **erforderlich** |
| G2 | Body-Hintergrund für große Monitore | `assets/backgrounds/body-background-2560.webp` | 2560 × 1440 px, WebP q≈80, RGB | identische Komposition zu `body-background.webp`, Mitte ruhig/dunkel für Inhalte, keine Texte | optional (nur falls Unschärfe bei 2560 px sichtbar) |
| G3 | Breite Header-Logo-Variante nach Entwurf | `assets/logo/guild-logo-wide.webp` | ≈ 960 × 480 px (2 : 1), WebP, RGBA | **nur mit ausdrücklicher Freigabe**, da Ableitung des Originallogos; einzeiliger Schriftzug wie im Entwurf | optional |

---

## 7. Testmatrix (Soll)

| Bereich | 2560 | 1920 | 1440 | 1280 | 1024 | 768 | 390 | 360 |
|---|:-:|:-:|:-:|:-:|:-:|:-:|:-:|:-:|
| Header/Logo/Navigation | ● | ● | ● | ● | ● | ● | ● | ● |
| Forenübersicht/Themen/Beiträge | ● | ● | ● | ● | ● | ● | ● | ● |
| Sidebar | ● | ● | ● | ● | ● (gestapelt) | ● | ● | ● |
| Formulare/Dialoge/Login | – | ● | – | ● | ● | ● | ● | ● |
| Dekorationen sichtbar | ● | ● | geprüft | – | – | – | – | – |

Browser: Chromium (vorinstalliert, automatisiert); Firefox/WebKit über Playwright, sofern installierbar;
Ergebnis wird je Browser getrennt dokumentiert.

---

## 8. Risiken

| Risiko | Wahrscheinlichkeit | Auswirkung | Maßnahme |
|---|---|---|---|
| Forum-Lizenz nicht verfügbar | mittel | Forum-Komponenten unverifiziert | Core-Arbeiten vorziehen; Forum-SCSS erst nach Verifikation |
| Header-Umordnung (E2) bricht Offsets/Overlays | mittel | Dropdowns/Suche falsch positioniert | gezielte Playwright-Tests, Fallback native Reihenfolge |
| Updates übernehmen Variablenänderungen nicht | sicher (Core-Verhalten) | Farbänderungen nach v1.0 nicht automatisch | Logik im SCSS, Release Notes mit ACP-Schritten |
| Pergamentkontrast an dunklen Texturstellen | mittel | WCAG-Verfehlung | Aufhellung (E7), dunkles Rot + Unterstreichung für Links |
| Große Assets/Schriften | mittel | Ladezeit | Logo 512 px, Dekorationen nur Desktop, Textur-Optimierung nach Freigabe |
| Marken-/Fan-Art-Rechte | unbekannt | öffentliche Verbreitung | Prüfung durch Projektverantwortlichen vor Release |
| Installierte Plugins unbekannt | hoch | ungeprüfte Darstellung | Liste anfordern (V3), nur installierte Apps testen |
