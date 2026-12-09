# QS-Suite (Phase 8b)

Automatisierte Prüfung des installierten Stils im Browser (Playwright/Chromium), nur lesend. Ergänzt die
Einzelprüfungen aus `docs/development-environment.md` §6 (`check-frontend`, `check-decorations`, `check-components`,
`check-responsive`, `check-focus-clip`, `measure-contrast`). Kein Bestandteil der Pakete.

## Werkzeuge

| Datei | Zweck |
|---|---|
| `scripts/testenv/qa-suite.cjs` | Seiten × Viewports: HTTP, Konsole, Netzwerk, Überlauf, axe-core, Tastaturfokus, Screenshots |
| `scripts/testenv/axe-incomplete-selectors.cjs` | sammelt die Textknoten, deren Kontrast axe nicht berechnen kann (Gegenprüfung §Kontrast) |
| `scripts/testenv/measure-contrast.cjs` | Pixelmessung des Textkontrasts im Rendering (seit Phase 3) |
| `tests/qa/package.json`, `package-lock.json` | Entwicklungsabhängigkeit axe-core 4.14.1 (gepinnt, Integritätsprüfsumme im Lockfile) |

axe-core wird **lokal** aus `tests/qa/node_modules/axe-core/axe.min.js` in die geprüfte Seite eingespielt
(`page.addScriptTag({ path })`), es gibt keinen CDN-Abruf. `node_modules/` ist per `.gitignore` ausgeschlossen.
Einrichtung einmalig:

```bash
cd tests/qa && npm ci
```

## Aufruf

```bash
node scripts/testenv/qa-suite.cjs <baseUrl> [screenshotDir]
```

Je Seite und Viewport wird die Seite frisch geladen (`networkidle`) und geprüft:

| Prüfung | Befund, wenn … |
|---|---|
| HTTP | Seitenstatus ≥ 400 oder eine Antwort ≥ 400 (außer `LO_EXPECT_HTTP`) |
| Konsole | `console.error` oder `pageerror` (Chromiums Meldung „Failed to load resource … status of N“ zu einer in `LO_EXPECT_HTTP` erwarteten Antwort gilt als Hinweis) |
| Netzwerk | Request an einen fremden Host oder auf einen Pfad mit `/reference/` (Entwurfsvorlagen) |
| Überlauf | `scrollWidth > clientWidth` |
| axe-core | Verstoß gegen WCAG 2.0/2.1/2.2 A/AA (Tags `wcag2a`, `wcag2aa`, `wcag21a`, `wcag21aa`, `wcag22aa`), der nicht vollständig eingeordnet ist (§Einordnung) |
| Fokus | Stopp unsichtbar, ohne sichtbare Änderung gegenüber dem unfokussierten Zustand, in der Mitte von einer gemalten Ebene verdeckt oder (Filterdialog) außerhalb des Dialogs |

Umgebungsvariablen: `LO_PAGES="name=/pfad[|aktion],…"`, `LO_VIEWPORTS` (Vorgabe `1920x1080,1440x900,1024x768,768x1024,390x844`),
`LO_STORAGE_STATE` (vorhandene Sitzung, nur gelesen), `LO_EXPECT_HTTP` (RegExp), `LO_AXE=0`, `LO_AXE_IGNORE`
(nur melden; in den Endläufen nicht verwendet), `LO_TAB_STEPS` (40), `LO_TAB_WAIT` (250 ms), `LO_FOCUS_VIEWPORTS`
(`1440,390`), `LO_FOCUS_LIST=1` (alle Fokusstopps ausgeben). Aktionen: `menu` (mobiles Hauptmenü, ≤ 1024 px),
`search` (Suche öffnen, Feld muss den Fokus haben), `filter` (Filterdialog der Listenansicht; Fokusfalle: 15 Tab-Schritte
müssen im Dialog bleiben, `woltlab-core-dialog dialog[open]`).

Der Fokusdurchlauf endet, sobald der erste Stopp wieder erreicht ist (kurze Seiten). Rücksprünge nach oben um mehr als
200 px werden nur gezählt und von Hand gesichtet (§Fokusreihenfolge). Core-Schaltflächen mit `.visuallyHidden`
(„Menü anzeigen“, im Fokus 1 × 1 px laut Core `layout/global.scss`) werden als Hinweis statt als Befund gemeldet.

## Browser (Chromium, Firefox, WebKit)

Freigabe 2026-12-08 („zu 2: ja, installieren“). Playwright 1.63.0 (`/opt/node-tools`), Browser in `/opt/pw-browsers`:
Chromium 158 (vorinstalliert), Firefox 155 (`firefox-1543`) und WebKit 26.6 (`webkit-2359`) mit
`playwright install firefox webkit` und `playwright install-deps` (100 Systempakete) nachinstalliert. Auswahl mit
`LO_BROWSER`. Die Engines laufen headless unter Linux; WebKit ist nicht Safari (kein macOS/iOS getestet).

Was für vergleichbare Läufe nötig war (alle Punkte gemessen 2026-12-08):

- **Sprache:** ohne Accept-Language lieferte WoltLab Chromium Deutsch, Firefox und WebKit Englisch. Die Suite setzt
  `locale` fest auf `de-DE` (`LO_LOCALE`).
- **Systemschrift Inter** (`fonts-inter` 4.0, statische OTF im Container): Die Core-Regel `@font-face` für Inter nennt
  zuerst `local("Inter Regular")`/`local("Inter-Regular")` und gilt für Gewicht 100–900. Ist eine statische Inter
  installiert, nehmen Chromium und Firefox diese eine Regular-Datei für alle Gewichte; WebKit wählt je Gewicht die
  passende lokale Datei. Messung (Textbreite einer 20-px-Zeile bei 400/600/700, lokal, Skript im Notizbereich):

  | Engine | System-Inter sichtbar | mit `tests/qa/fonts.conf` |
  |---|---|---|
  | Chromium | 391 / 391 / 391 px | 381 / 389 / 393 px |
  | Firefox | 391 / 391 / 391 px | 381 / 389 / 393 px |
  | WebKit | 391 / 396 / 399 px | 391 / 396 / 399 px |

  `tests/qa/fonts.conf` blendet die Familie Inter für fontconfig aus; die Suite setzt `FONTCONFIG_FILE` darauf, außer
  bei `LO_SYSTEM_FONTS=1`. Dann laden Chromium und Firefox die Webschrift des Core mit echten Gewichten. WebKit
  (lokale Schriften laut Messung nicht über fontconfig gefiltert) bleibt bei der System-Inter mit richtigen Gewichten. Folge
  für frühere Läufe in diesem Container: Chromium-Screenshots und Überlaufprüfungen bis 0.6.34 liefen mit
  Regular-Inter für alle Gewichte (Farben, Kontrast und axe sind davon unabhängig). Besucher sind nur betroffen, wenn
  sie selbst eine statische Inter installiert haben – das ist Verhalten der Core-Regel, nicht des Stils.
- **Firefox und TLS-Proxy:** Firefox nutzt einen eigenen Zertifikatsspeicher, die Proxy-CA des Containers war ihm
  unbekannt (`SEC_ERROR_UNKNOWN_ISSUER`). Lösung ohne Abschalten der Prüfung: Profilvorlage mit `certutil -N` und
  `certutil -A -t "C,,"` (CA aus `/root/.ccr/agent-proxy-ca.crt`), Pfad in `LO_FIREFOX_PROFILE`; die Suite kopiert
  sie je Viewport und startet mit `launchPersistentContext`. Sitzungen (`LO_STORAGE_STATE`) werden dabei als Cookies
  und `localStorage` übernommen. `policies.json` (Distribution und `/etc`) wirkte nicht und wurde entfernt.
- **Fokusende in Firefox:** Nach dem letzten Element behält Firefox den Fokus dort (mit `:focus-visible`), statt in
  die Browserleiste zu wechseln. Die Suite wertete das als 21 Stopps „ohne sichtbare Änderung“; seit 0.6.35 endet der
  Durchlauf, wenn ein Tab-Schritt auf demselben Element bleibt (`leftDocument`).
  Folge: Firefox springt nicht an den Seitenanfang zurück. Auf Seiten mit Autofokus des Core (Anmeldung: Feld Benutzername,
  `wcf\acp\form\LoginForm` `->autoFocus()`; Suche: `#searchQuery autofocus` in `search.tpl`) beginnt der Durchlauf dort und endet im Footer; die Kopfelemente davor erreicht er auf diesen Seiten
  nicht (lokal 1440 px: Suche 5 statt 18, Anmeldung 6 statt 9 Stopps gegenüber Chromium, Liste mit `LO_FOCUS_LIST=1`).
  Dieselben Kopfelemente sind auf den übrigen Seiten erfasst (Dashboard 19 = 19 Stopps).
- **WebKit, Filterdialog:** Beim Öffnen des Filterdialogs der Mitgliederliste meldet WebKit
  `ResizeObserver loop completed with undelivered notifications` als `pageerror`. Gegenprobe mit dem Core-Standardstil
  (lokal, Stilwechsel über `StyleAction::changeStyle` in der Gastsitzung, abwechselnd Stil 1 und Stil 13): Core-Stil 1
  3 von 3 und Loot & Order 3 von 3 Ladevorgängen mit derselben Meldung. Sie
  wird deshalb nur bei WebKit, nur bei der Aktion `filter` und nur mit genau diesem Text als Hinweis `core` gezählt.

## Einordnung von axe-Verstößen

Der Stil ist vorlagenfrei (nur CSS). Verstöße, die ausschließlich HTML-Attribute oder Core-/Forum-JavaScript betreffen,
kann er nicht beheben. Sie werden als **Hinweis** gezählt, aber nur, wenn **alle** Knoten eines Verstoßes eingeordnet
sind. Ein einziger nicht eingeordneter Knoten macht den ganzen Verstoß zum Befund. Belege aus den Endläufen:

| Klasse | Regel | Knoten (Beispiele aus den Endläufen) | Begründung |
|---|---|---|---|
| `markup` | `aria-prohibited-attr` | `span[aria-label="Antworten"]` in `.messageGroupListStatsSimple` (Forum), `.wbbStickyIcon` (Forum), `.userProfileHeader__onlineIndicator`, `span[data-tooltip="… ist online"]` (Core) | `aria-label` an `<span>` ohne Rolle ist nach ARIA 1.2 unzulässig; reine Attributfrage |
| `core` | `button-name` | `.tabMenuOverlayRight` | `WoltLabSuite.Core.min.js` erzeugt die Scroll-Schaltfläche schmaler Reitermenüs als `<button>` nur mit Icon |
| `core` | `label-content-name-mismatch` | `.reactionSummary` (sichtbar Zahl, `aria-label` „Reaktionen auflisten“), `.wsShareButton` (sichtbar „#1“, `aria-label` „Teilen“), Menü-/Benutzerleisten-Links mit `.badge` (`a[aria-label="Forum (2 neue Einträge)"]`, `a[data-tooltip="Moderation"]`) | Beschriftung und sichtbarer Text kommen aus Core-/Forum-Templates |
| `core` | `label` | `.jsClipboardItem` in `label.messageClipboardCheckbox` | Auswahl-Checkbox der Zwischenablage ohne Text (nur für Moderatoren sichtbar) |
| `covered` | `target-size` | „Benutzerkonto erstellen“ (`.formSubmit > .buttonPrimary.button`, Box „Registrierung“) bei geöffnetem Mobilmenü, lokal 390 × 844 (§Endlauf 0.6.30) | Ziel liegt hinter dem offenen Mobilmenü und ist nicht erreichbar, solange es offen ist. Regel der Suite (Freigabe des Projektverantwortlichen 2026-12-08, „zu 2: ja“): Menü offen (`.pageHeaderMenuMobile[aria-expanded="true"]`), Ziel nicht in `.pageMenuContainer`, und an allen Prüfpunkten (Raster 8 px) seines sichtbaren Teils im Fenster liegt ein Element des Menüs obenauf (`elementFromPoint`). Gegenprobe 2026-12-08 (Klassifizierungscode der Suite auf die Seite angewandt): zwei eingefügte, sichtbare 10-px-Links außerhalb des Menüs bleiben Befunde |
| `inline` | `target-size` | Autor- und Forenlink in `.messageGroupInfo` (Themenzeile „Autor · Forum · Datum“) | WCAG 2.5.8, Ausnahme „Inline“: Ziel steht in einer Textzeile, Größe durch die Zeilenhöhe begrenzt. Regel der Suite: das nächste `ul/ol/p/dd/td` enthält mindestens 3 Zeichen weiteren Text. Das ist eine Heuristik. Die Suite gibt je Verstoß nur 4 Knoten aus; deshalb wurden alle `target-size`-Knoten einmal vollständig abgeglichen (Testinstanz, 1440 px: Dashboard und Board 5 als Gast, Dashboard als Offizier; 15 Knoten): alle in `ul.inlineList.dotSeparated.small` mit 26–47 Zeichen weiterem Text |

Die Muster stehen in `qa-suite.cjs` (`MARKUP_RULES`, `CORE_PATTERNS`). Neue Muster nur mit Beleg in dieser Tabelle.

## Kontrast: Gegenprüfung der „incomplete“-Knoten

axe meldet in den Endläufen viele `color-contrast`-Knoten als **incomplete** (nicht berechenbar). Gründe laut
axe (`messageKey`, lokal und auf der Testinstanz ausgelesen):

- `pseudoContent`: Text über Pseudo-Elementen (Rahmen, Ecken, Plaketten des Stils). Gemessen bei 1440 und 1920 px;
  bei 390 px lokal 0 Knoten.
- `nonBmp`: ausschließlich `fa-icon`-Elemente (Symbole, kein Text; Nicht-Text-Kontrast 3 : 1, nicht Teil dieser Messung).

Die `pseudoContent`-Knoten wurden per Pixelmessung nachgeprüft:

```bash
node scripts/testenv/axe-incomplete-selectors.cjs <baseUrl> 1440x900 <outDir> register=/index.php?register/
LO_PAGES="register=/index.php?register/" LO_VIEWPORTS=1440x900 node scripts/testenv/measure-contrast.cjs <baseUrl> "$(cat <outDir>/register-1440.txt)"
```

Ergebnis (2026-12-08):

| Fund | Ursache | Maßnahme | Nachher |
|---|---|---|---|
| `.formFieldRequired` (Pflichtfeld-Sternchen) 3,03 : 1 | Core `layout/form.scss`: `rgba(204, 0, 1) !important` für helle Schemata; der Stil läuft als `data-color-scheme="light"` (kein Dunkelschema, A5) | 0.6.26: `html :is(.formFieldRequired, .customOptionRequired) { color: $lo-form-error !important }` (`_forms.scss`), Paar in `check-contrast.py` ergänzt | 5,30 : 1 (lokal, 1920–390 px) |
| `.reactionCount` in Themenlisten 3,45 : 1 | Core `ui/messageGroup.scss`: `.columnSubject > .statusDisplay { opacity: 0.75 }` auf dem gedimmten Pergament-Braun | 0.6.27: `.wbbThreadList .columnSubject > .statusDisplay { opacity: 1 }` (`_threads.scss`) | 5,65 : 1 (Testinstanz) |
| `dd > label` (Registrierung) 4,48 : 1 | **Messfehler des Werkzeugs**: `measure-contrast.cjs` schaltete Text mit `sel *` transparent, die Core-Regel `.formFieldRequired { color … !important }` war spezifischer, die roten Sternchen-Pixel zählten als Hintergrund | Werkzeug: Transparenzregel mit `:not(#lo-mc)` (Spezifität +1,0,0) | 8,40 : 1 |
| `h2.boxTitle` „Profil-Besucher“ 1,11 : 1 | **Messartefakt**: Die Textbox umfasst die `.badge`, die über der hellen Endkappe der Titelplakette liegt | ohne Badge gemessen: Titel 8,80 : 1; Badge selbst 14,44 : 1 | kein Kontrastbefund; optische Beobachtung siehe §Offene Punkte |

Nach 0.6.27 wurden geprüft: Testinstanz als Gast (Dashboard, Forum, Board, Thema, Profil, Mitglieder, Registrierung,
Anmeldung, Suche; 1440 px, zusätzlich Dashboard/Forum/Thema/Registrierung bei 1920 px) und als Offizier (Dashboard,
Forum, Thema, Konversation; 1440 px), lokal Dashboard, Mitglieder, Anmeldung, Registrierung (1440 px). Außer dem
belegten Artefakt `h2.boxTitle` lag kein Wert unter 4,5 : 1.

Grenzen: `measure-contrast.cjs` misst nur Elemente mit eigenem Textknoten. Eingabefelder (`input`, `select`) werden
übersprungen; ihre Farbpaare prüft `scripts/check-contrast.py` statisch (Eingabefeld, Platzhalter, Beschriftung).

## Fokusreihenfolge

Gezählte Rücksprünge nach oben (> 200 px) wurden in den Fokuslisten (`LO_FOCUS_LIST=1`) gesichtet:

- Kopfbereich: Hauptmenü → Benutzerleiste → Logo. Das ist die dokumentierte Entscheidung E2 (2026-12-06,
  `docs/implementation-plan.md`): Das Logo steht per CSS `order` über der Navigation, im DOM des Core danach.
  Abweichung von „visuelle = Fokusreihenfolge“ akzeptiert.
- Inhalt → Seitenleiste, Autorenspalte → Beitragskopf, Benutzerkarten-Raster, umbrechender Footer,
  Schließen-Schaltfläche des Dialogs: entsprechen der DOM-Reihenfolge des Core, nicht durch den Stil verursacht.

## Durch den Stil behobene Core-Lücken (Phase 8b)

| Version | Lücke | Maßnahme |
|---|---|---|
| 0.6.22/0.6.24 | Links im Fließtext nur farblich unterschieden (1,29 : 1 bzw. 1,59 : 1 gegen den Text) | Unterstreichung in `.contentHeaderDescription`, `label`, Profil-Metadaten (`_typography.scss`) |
| 0.6.23 | `.boxEditButton` im Fokus unsichtbar (Core: `opacity: 0`, nur bei Hover) | `:focus-visible { opacity: 1 }` (`_boxes.scss`) |
| 0.6.24 | Editor-Reiter ≤ 768 px ohne zugänglichen Namen (Core: Beschriftung `display: none`) | Beschriftung visuell verborgen statt entfernt (`_forms.scss`) |
| 0.6.25 | Abstand in `dl.dataList` 23 px (< 24 px, WCAG 2.5.8) | `margin-bottom: 5px` (`_boxes.scss`) |
| 0.6.26 | Pflichtfeld-Sternchen 3,03 : 1 | siehe §Kontrast |
| 0.6.27 | Reaktionszahl in Themenlisten 3,45 : 1 | siehe §Kontrast |

## Core-Lücken, die der Stil nicht beheben kann

Nur über Templates/JavaScript lösbar (außerhalb des vorlagenfreien Stils, keine Core-Änderungen):

- Untermenü-Schaltfläche „Menü anzeigen“ (`.visuallyHidden`) bleibt im Fokus unsichtbar.
- Icon-Schaltfläche `.tabMenuOverlayRight` ohne Namen.
- `aria-label` an `<span>` ohne Rolle (Forum-Statistik, angepinnt-Symbol, Online-Anzeige).
- Teilen-Knopf „#1“ und Zähler in Badges weichen vom `aria-label` ab.
- Zwischenablage-Checkbox ohne Beschriftung (nur Moderatoren).
- Links innerhalb von Zeilen mit „gestrecktem Link“ (`.mobileLinkShadow`, `.userCard__link::before`) sind per Tastatur
  erreichbar, mit der Maus aber nicht direkt anklickbar, weil die transparente Ebene darüber liegt.

## Endlauf 0.6.27 (2026-12-08)

Stil 0.6.27 lokal (Paket-ID 13) und auf der Testinstanz (ID 10), Schriften wie in den Screenshot-Läufen
(`fonts-noint.conf`, siehe `development-environment.md` §6). Alle Läufe tatsächlich ausgeführt:

| Instanz / Rolle | Seiten | Viewports | Läufe | Befunde | Hinweise (eingeordnet) | Fokusstopps / Rücksprünge |
|---|---|---|---:|---:|---|---|
| Testinstanz, Gast | Dashboard, Forum, Board 5, Thema 7, Profil 4, Mitglieder, Mitglieder-Filter (Dialog), Suche, Suche geöffnet, Menü geöffnet, Anmeldung, Registrierung | 5 | 60 | 0 | markup 83, inline 86, core 15 | 506 / 18 |
| Testinstanz, `lo_test_officer` | Dashboard, Forum, Thema 7, Profil 4, Konversation 1, Mitglieder-Filter | 1440, 1024, 390 | 18 | 0 | markup 7, inline 8, core 36 | 370 / 10 |
| Testinstanz, `lo_test_grunt` | Benutzergruppen, Bewerbung Gruppe 6 (§moderierte Gruppe) | 5 | 10 | 0 | core 16 | 83 / 4 |
| Testinstanz, `lo_test_officer` | Benutzergruppen, Bewerbung Gruppe 6 | 5 | 10 | 0 | core 8 | 85 / 4 |
| Testinstanz, Gast | Benutzergruppen (HTTP 403 erwartet) | 1440, 390 | 2 | 0 | – | 28 / 1 |
| lokal, Gast | Vorgabeseiten (8) | 5 | 40 | 0 | – | 157 / 10 |
| lokal, Administrator | Dashboard, Profil 2, Mitglieder-Filter, Kontoverwaltung | 1440, 1024, 390 | 12 | 0 | markup 1, core 1 | 144 / 6 |

Netzwerk: in keinem Lauf ein Request an einen fremden Host oder auf `/reference/`. Einzelprüfungen 0.6.27: lokal
`check-decorations`, `check-frontend`, `check-components`, `check-responsive` je 0; Testinstanz (Gast)
`check-decorations`, `check-components` je 0. Kontrast-Gegenprüfung siehe §Kontrast.

Werkzeugkorrektur in diesem Lauf: Der erwartete 403 der Gastseite „Benutzergruppen“ erschien zusätzlich als
Konsolenfehler und wurde als Befund gezählt; seither gleicht die Suite diese Meldung mit `LO_EXPECT_HTTP` ab
(Gegenprobe ohne die Variable: weiterhin 3 Befunde – HTTP 403, Konsole, Seitenstatus).

## Endlauf 0.6.28 (2026-12-08)

Rückmeldung 2026-12-08 umgesetzt (Plakette symmetrisch, Pergament bis an den Rahmen, Box „Dein Charakter“ lokal,
Avatar-Paket 0.1.3 lokal). Getestet wurde Build `109d4332…` (lokal ID 13, Testinstanz ID 10); er unterscheidet sich vom
Commit-Stand (`0b8496a3…`) nur in einem SCSS-Kommentar, das kompilierte CSS ist byte-identisch (nachgebaut und mit
`cmp` verglichen, `development-environment.md` §5c-19). Alle Läufe tatsächlich ausgeführt:

| Instanz / Rolle | Seiten | Viewports | Läufe | Befunde | Hinweise (eingeordnet) | Fokusstopps / Rücksprünge |
|---|---|---|---:|---:|---|---|
| Testinstanz, Gast | wie 0.6.27 (12 Seiten) | 5 | 60 | 0 | markup 72, inline 86, core 15 | 507 / 19 |
| Testinstanz, `lo_test_officer` | wie 0.6.27 (6 Seiten) | 1440, 1024, 390 | 18 | 0 | markup 7, inline 8, core 36 | 370 / 10 |
| lokal, Gast | Vorgabeseiten (8) | 5 | 40 | 0 | markup 6 (`.userCard__onlineIndicator`, Core: Administrator war angemeldet und erscheint in „Team-Mitglieder online“) | 159 / 10 |
| lokal, Administrator | Dashboard (mit „Dein Charakter“), Kontoverwaltung, Benachrichtigungen, Moderation | 1440, 1024, 390 | 12 | 0 | – | 148 / 6 |

Netzwerk: kein Request an fremde Hosts oder `/reference/`. Der erste lokale Administrator-Lauf überschnitt sich mit dem
Neuanlegen der Box (Zugangsbeschränkung ergänzt) und wurde mit dem Endstand wiederholt; gezählt ist nur die Wiederholung.
Box „Dein Charakter“ lokal zusätzlich geprüft: Administrator sieht Profil, Kontrollzentrum, Benachrichtigungen,
Moderation (Ziele `account-management/`, `notification-list/`, `moderation-list/&filters[status]=0`), keine
Konsolenfehler; Gast: Box nicht im HTML (Zugangsbeschränkung). Zähler per DOM simuliert nur für die Layoutprobe.

## Endlauf 0.6.30 (2026-12-08)

Rückmeldung zu 0.6.28 umgesetzt (Titelschild 12 px höher auf der Rahmenleiste, rotes Glühen, Seitenleiste
`padding-top: 15px`), Avatar-Paket 0.1.3 und Box „Dein Charakter“ jetzt auch auf der Testinstanz. Getestet wurde Build
`b1334458…` (lokal ID 13, Testinstanz ID 10), gleiche Seitenlisten wie 0.6.28, alle Läufe tatsächlich ausgeführt:

| Instanz / Rolle | Läufe | Befunde | Hinweise (eingeordnet) | Fokusstopps / Rücksprünge |
|---|---:|---:|---|---|
| Testinstanz, Gast | 60 | 0 | markup 72, inline 78, core 15 | 507 / 19 |
| Testinstanz, `lo_test_officer` (jetzt mit „Dein Charakter“) | 18 | 0 | markup 7, inline 8, core 36 | 374 / 10 |
| lokal, Gast | 40 | **1** | markup 6 | 159 / 10 |
| lokal, Administrator | 12 | 0 | – | 148 / 6 |

Netzwerk: kein Request an fremde Hosts oder `/reference/`.

Der lokale Befund (dreimal wiederholt, reproduzierbar): `target-size` auf „Benutzerkonto erstellen“
(`.formSubmit > .buttonPrimary.button`, Box „Registrierung“) in `menu-open` bei 390 × 844 px, also **hinter dem
geöffneten Mobilmenü**. axe: „partially obscured (smallest space 330px by 3.4px)“, verdeckendes Ziel ein Menülink.
Gemessen: Der Knopf liegt bei y 809,4–846,4 px, das feste Menü (`.pageMenuContainer`) reicht von 50 bis 844 px (=
Fensterunterkante); `elementFromPoint` liefert an allen Punkten des Knopfs im Fenster den Menülink. Der von axe
gezählte freie Streifen liegt damit unterhalb der Fensterkante, der Knopf ist bei offenem Menü nicht erreichbar.
Ausgelöst durch die 15 px Abstand über der Seitenleiste (Knopf rutscht an die Fensterkante); bis 0.6.28 lag er ganz
unter einem Menülink. Eingeordnet als Messartefakt, die Suite wurde dafür **nicht** geändert, der Befund bleibt gezählt.
Auf der Testinstanz tritt er nicht auf (andere Seitenhöhe).

## Endlauf 0.6.31 (2026-12-08)

Rückmeldung zu 0.6.30 umgesetzt (Steingrund im rechten Ende des Titelschilds wie die Mitte) und Einordnung `covered`
ergänzt (§Einordnung). Getestet wurde Build `e98ec15b…` (lokal ID 13, Testinstanz ID 10), gleiche Seitenlisten, alle
Läufe tatsächlich ausgeführt:

| Instanz / Rolle | Läufe | Befunde | Hinweise (eingeordnet) | Fokusstopps / Rücksprünge |
|---|---:|---:|---|---|
| Testinstanz, Gast | 60 | 0 | markup 72, inline 78, core 15 | 505 / 19 |
| Testinstanz, `lo_test_officer` | 18 | 0 | markup 7, inline 8, core 36 | 374 / 10 |
| lokal, Gast | 40 | 0 | markup 6, covered 1 (der Fall aus §Endlauf 0.6.30) | 159 / 10 |
| lokal, Administrator | 12 | 0 | – | 148 / 6 |

Netzwerk: kein Request an fremde Hosts oder `/reference/`. Testinstanz: ausgeliefertes
`images/style-3/frames/sidebar-title-plate.webp` SHA-256-gleich mit dem Repository.

## Endlauf 0.6.32 (2026-12-08)

Kennungswechsel auf `de.pf90.*` (Stil inhaltlich gleich 0.6.31, nur Kennung, Lizenz, Version; `development-environment.md`
§5c-22/§5c-23). Getestet wurde Build `3f62d240…` (lokal ID 13, Testinstanz ID 4), gleiche Seitenlisten, alle Läufe
tatsächlich ausgeführt:

| Instanz / Rolle | Läufe | Befunde | Hinweise (eingeordnet) | Fokusstopps / Rücksprünge |
|---|---:|---:|---|---|
| Testinstanz, Gast | 60 | **5** (`color-contrast`, 15 Knoten) | markup 101, inline 80, core 15 | 511 / 19 |
| Testinstanz, `lo_test_officer` | 18 | **5** (`color-contrast`, 16 Knoten) | markup 9, inline 10, core 36 | 376 / 10 |
| lokal, Gast | 40 | 0 | markup 6, covered 1 | nicht gesichert |
| lokal, Administrator | 12 | 0 | – | nicht gesichert |

Alle 10 Befunde der Testinstanz liegen in Beitrag (`thread`) und Konversation an `.userLevelContainer.level-1 > .username
> span` (1,18:1, `#1e0e0a` auf `#242222`). Das Markup stammt vom Fremdpaket „Gamification — Benutzerlevel und Fortschritt“
(Darkwood.Design 6.2.1, Paketliste ID 12), das zwischen dem 0.6.31-Lauf (18:39 UTC, Leiste im Screenshot nicht vorhanden)
und der Umstellung (Pakete 13/14 ab 19:20 UTC) auf der Testinstanz installiert wurde. Es blendet den Core-Namen in der
Autorenspalte aus (`display: none`) und setzt eine eigene Leiste ein; dessen Regel `.userLevelContainer .username { color:
var(--wcfSidebarText) }` wird von der spezifischeren Pergament-Regel des Stils für Namen in der Autorenspalte
überschrieben. Kein Fehler des Kennungswechsels; Stilanpassung offen (Rückmeldung zum Umfang erforderlich). Pixelvergleich
gegen 0.6.31: Login, Registrierung, Suche, Board identisch; übrige Abweichungen sind Inhalte (Online-Status, „Letzte
Aktivität“, Profilbesucher) und die Leiste des Fremdpakets. Mehr Hinweise `markup` (101 statt 72): zusätzliche
`aria-prohibited-attr`-Treffer an Online-Anzeigen des Core (`span[data-tooltip="… ist online"]` in der Mitgliederliste,
`.userProfileHeader__onlineIndicator` im Profil), weil die Testbenutzer beim Setzen der Profilwerte kurz zuvor angemeldet
waren (Mitglieder 5 → 25, Mitglieder gefiltert 1 → 5, Profil 0 → 5; übrige Seiten gleich).

## Endlauf 0.6.34 (2026-12-08)

Fremdpaket „Gamification“ in Horde-Palette und Box „Dein Charakter“ mit Fortschritt und ACP-Link
(`development-environment.md` §5c-24). Getestet wurde Build `70b910cf…` (lokal Paket 18 / Stil-ID 13, Testinstanz
Paket 14 / Stil-ID 4), gleiche Seitenlisten wie 0.6.32, alle Läufe tatsächlich ausgeführt (Testinstanz 20:04–20:11 UTC,
also vor dem Box-Update 20:12, das nur den Linktext für Administratoren ändert; lokal 20:13–20:16 UTC mit neuer Vorlage):

| Instanz / Rolle | Läufe | Befunde | Hinweise (eingeordnet) | Fokusstopps / Rücksprünge |
|---|---:|---:|---|---|
| Testinstanz, Gast | 60 | 0 | markup 83, inline 78, core 15 | 510 / 19 |
| Testinstanz, `lo_test_officer` | 18 | 0 | markup 7, inline 8, core 36 | 376 / 10 |
| lokal, Gast | 40 | 0 | markup 6, covered 1 | nicht gesichert |
| lokal, Administrator | 12 | 0 | – | nicht gesichert |

Die 10 `color-contrast`-Befunde aus 0.6.32 (Name in der Leiste des Fremdpakets, 1,18 : 1) sind behoben. Alle Seiten
HTTP 200, keine Konsolen- oder Netzwerkprobleme, kein horizontaler Überlauf. Hinweise `markup` auf der Testinstanz
83 statt 101: nur Mitgliederliste (25 → 10) und gefilterte Mitgliederliste (5 → 2) verschieden, übrige Seiten gleich – die
Seiten mit den Online-Anzeigen des Core (`aria-prohibited-attr`, siehe 0.6.32); Inhalt, nicht Stil.

## Endlauf 0.6.35/0.6.36 in Chromium, Firefox und WebKit (2026-12-08)

Erster Endlauf in drei Engines (§Browser). Chromium 158.0.8127.88, Firefox 155.0 (Testinstanz mit Profilvorlage,
TLS-Prüfung an), WebKit 26.6; alle mit `tests/qa/fonts.conf`, `locale` de-DE; gleiche Seitenlisten wie 0.6.34. Alle
Läufe tatsächlich ausgeführt, nacheinander, nur GET.

**0.6.35** (Build `718cdc98…`, Level-Ziffer 19 px), 20:50–21:25 UTC:

| Instanz / Rolle | Läufe je Browser | Chromium | Firefox | WebKit |
|---|---:|---|---|---|
| lokal, Gast | 40 | 0 Befunde; markup 6, covered 1; Fokus 159 / 10 | 0; markup 6, covered 1; 130 / 3 | 0; markup 6, covered 1, core 5 (ResizeObserver); 159 / 9 |
| lokal, Administrator | 12 | 0; –; 150 / 6 | 0; –; 150 / 6 | 0; –; 150 / 6 |
| Testinstanz, Gast | 60 | 0; markup 75, inline 86, core 15; 509 / 19 | 0; markup 83, inline 86, core 15; 481 / 14 | 0; markup 81, inline 78, core 15 (+5 ResizeObserver); 508 / 20 |
| Testinstanz, `lo_test_officer` | 18 | 0; markup 7, inline 8, core 36; 376 / 10 | 0; markup 7, inline 8, core 36; 375 / 9 | **2**: `target-size` auf Thema 7 (1440, 1024 px) |

Befund WebKit: Schnelloptionen im Beitragskopf („Teilen“, Markier-Checkbox), sicherer Klickbereich 23,6 statt 24 px;
Ursache und Behebung `development-environment.md` §5c-25.

**0.6.36** (Build `b99fe6b2…`, Schnelloptionen `column-gap: 8px`), Testinstanz 21:30–21:57 UTC:

| Instanz / Rolle | Läufe je Browser | Chromium | Firefox | WebKit |
|---|---:|---|---|---|
| Testinstanz, Gast | 60 | 0 Befunde; markup 83, inline 86, core 15; Fokus 511 / 19 | 0; markup 83, inline 86, core 15; 481 / 14 | 0; markup 83, inline 78, core 15 (+5 ResizeObserver); 508 / 20 |
| Testinstanz, `lo_test_officer` | 18 | 0; markup 7, inline 8, core 36; 376 / 10 | 0; markup 7, inline 8, core 36; 375 / 9 | 0; markup 7, inline 8, core 36 (+3 ResizeObserver); 378 / 10 |

Lokal wurde 0.6.36 nicht erneut durchlaufen: Der Quellunterschied zu 0.6.35 ist nur die Regel `.messageQuickOptions`,
und das Element kommt auf keiner lokal geprüften Seite vor (`grep -c messageQuickOptions` im ausgelieferten HTML von
Dashboard, Mitglieder, Suche, Anmeldung, Kontoverwaltung je 0).

Einordnung der Unterschiede zwischen den Engines: `inline` (`target-size` an Links im Fließtext, Ausnahme „inline“ der
WCAG 2.5.8) zählt WebKit 78 statt 86 – axe misst die Zielgrößen je nach Textumbruch der Engine. `markup` schwankt
zwischen Läufen derselben Engine (Chromium 75 in 0.6.35, 83 in 0.6.36): verschieden sind nur Mitglieder (6 → 10),
Mitglieder gefiltert (1 → 2) und Profil 4 (2 → 5); die zusätzlichen Knoten sind Online-Anzeigen des Core
(`span[data-tooltip="… ist online"]`, `aria-prohibited-attr`, §0.6.32) – ihre Zahl hängt davon ab, wer gerade online ist. Weniger Fokusstopps in Firefox:
§Browser (kein Rücksprung an den Seitenanfang). In keinem Lauf ein Request an einen fremden Host oder auf `/reference/`,
kein horizontaler Überlauf, alle Seiten HTTP 200.

## Performance (0.6.36, 2026-12-08)

Freigabe 2026-12-08 („zu 3: ja“, nur lesend). `scripts/testenv/measure-performance.cjs`, je Seite und Viewport ein
kalter Aufruf (neuer Kontext, leerer Cache) und ein warmer (Neuladen); Bytes = `transferSize` der Resource-Timing-API
(inkl. Header). „Stil“ = `/images/style-N/`, `/font/lootandorder/` und `/style/style-N.css` – die CSS-Datei enthält
auch das Core-CSS (63 KB übertragen, 472 KB entpackt). Läufe nacheinander nach den QS-Läufen (21:57–22:05 UTC):
Testinstanz Chromium, Chromium mit `LO_THROTTLE=4g`, WebKit; lokal Chromium. Rohdaten nur im Notizbereich.

Wichtig für die Einordnung: Die Testinstanz läuft mit `ENABLE_DEBUG_MODE = true` (ausgeliefertes HTML), das JavaScript
kommt dort einzeln (110–158 Dateien, 440–535 KB). Lokal ist der Debug-Modus aus: 5 gebündelte Dateien, 398 KB. Zahl
der Requests und Ladezeiten der Testinstanz sind deshalb nicht die der Zielseite; die Stil-Bytes sind davon unabhängig.

Kalt, Chromium, Testinstanz (Gast):

| Seite | 1920 × 1080: Requests / gesamt / Stil | 390 × 844: Requests / gesamt / Stil |
|---|---|---|
| Dashboard | 145 / 2 577 KB / 1 105 KB (43 %) | 138 / 1 829 KB / 377 KB (21 %) |
| Forum | 143 / 2 312 KB / 1 043 KB (45 %) | 138 / 1 584 KB / 315 KB (20 %) |
| Thema 7 | 184 / 2 878 KB / 1 030 KB (36 %) | 177 / 2 141 KB / 293 KB (14 %) |
| Mitglieder | 153 / 2 550 KB / 1 086 KB (43 %) | 148 / 1 822 KB / 358 KB (20 %) |
| Anmeldung | 128 / 1 956 KB / 1 020 KB (52 %) | 122 / 1 223 KB / 287 KB (24 %) |

Lokal (Chromium, Debug aus; Forum und Thema gibt es lokal nicht): Dashboard 27 Requests / 1 986 KB / Stil 1 111 KB
(1920) und 20 / 1 258 KB / 383 KB (390); Mitglieder 28 / 2 167 KB / 1 092 KB und 22 / 1 439 KB / 364 KB; Anmeldung
23 / 1 920 KB / 1 026 KB und 17 / 1 187 KB / 293 KB. WebKit (Testinstanz) lädt dieselben Bytes (± 3 KB).

- **Größte Stil-Dateien** (Dashboard 1920, übertragen): `header-background.webp` 208 KB, `header-corner-left-1254.webp`
  153 KB, `footer-background.webp` 152 KB, `header-corner-right-1254.webp` 131 KB, `body-background.webp` 109 KB,
  `guild-logo-compact.webp` 97 KB, `hero-background.webp` 66 KB, `style-4.css` 63 KB. Bei 390 px entfallen Kopf-Ecken,
  Footer-Szene und großes Kopfbild (Media Queries); dort `header-background-md.webp` 64 KB.
- **Logo doppelt:** Core `pageHeaderLogo.tpl` gibt das große und das mobile Logo als zwei `<img>` aus; der Browser lädt
  beide (97 KB + 16 KB), auch das per CSS ausgeblendete. Das ist Core-Markup; der Stil ist vorlagenfrei.
- **Schriften:** Inter variabel 342 KB, auf Beitragsseiten zusätzlich Inter kursiv 377 KB, Font Awesome 117 + 19 KB
  (alle Core); Cinzel (Stil) 47 KB.
- **Warm:** 7–14 KB übertragen auf allen Seiten (alles aus dem Cache), in keinem Lauf ein Request an einen fremden
  Host.
- **Ladezeiten** (nur Anhaltswerte: Container hinter einem Proxy, Testinstanz mit Debug-Modus). Chromium 4G-Drosselung,
  kalt: FCP 0,9–1,4 s, LCP 1,3–2,9 s, `load` 4,9–6,5 s; warm FCP 0,26–0,42 s. Ungedrosselt lag der allererste Aufruf
  der Reihe (Dashboard 1920) mit FCP 2,6 s über dem gedrosselten Wert, Ursache nicht untersucht. WebKit kalt FCP 1,5–2,2 s
  (Ausreißer Mitglieder 390: 3,9 s). Lokal (ohne Netz) FCP 0,15–0,31 s.

Bewertung: Bei 1920 px stammen rund 1 MB je kaltem Aufruf vom Stil, fast alles Bilder der Dekoration ab 1600 px und der
Hintergründe; bei 390 px rund 0,3–0,4 MB. Ein zweiter Aufruf lädt sie nicht erneut. Eine weitere Verkleinerung (z. B.
stärkere WebP-Kompression der Kopf-Ecken und Hintergründe) wäre möglich, ist aber nicht umgesetzt und bräuchte einen
Sichtvergleich.

## Endlauf 1.0.0 (2026-12-09)

Chromium 158, nur GET, Seitenlisten wie §Endlauf 0.6.35/0.6.36. Ablauf und Vergleich: `development-environment.md`
§5c-27.

| Lauf | Läufe | Befunde | Einordnung |
|---|---|---|---|
| lokal, Gast (nach Update) | 40 | 0 | covered 1 |
| lokal, frische Instanz: Neuinstallation 1.0.0 | 40 | 0 | markup 6 |
| lokal, frische Instanz: Importarchiv als Standard | 40 | 0 | markup 6 |
| lokal, nach dem Zurückspielen | 40 | 0 | covered 1 |
| Testinstanz, Gast | 60 | 0 | markup 72, inline 86, core 15 |
| Testinstanz, Officer | 18 | 0 | markup 7, core 36, inline 8 |

Firefox und WebKit wurden für 1.0.0 nicht erneut ausgeführt: Das CSS unterscheidet sich von 0.6.36 (dort in allen drei
Engines 0 Befunde) nur im Cache-Parameter der Cinzel-Adresse.

## Moderierte Benutzergruppe (Render-Test)

Gruppe 6 „Testgruppe Raid (QS)“ (Typ „Moderierte Benutzergruppe“, Gruppenleiter `lo_test_officer`; Anlage siehe
`development-environment.md` §5d). Die Seite wurde über den Link „Benutzergruppen“ in der Kontoseitenleiste gefunden
(`/index.php?user-group-list/`, nur für angemeldete Benutzer verlinkt), die Bewerbungsseite über den Link „Für
Gruppenbeitritt bewerben“ (`/index.php?user-group-apply/6/`), keine URL geraten. Das Bewerbungsformular wurde nur
geladen (GET), keine Bewerbung abgeschickt. Ergebnis siehe Tabelle oben; Sichtprüfung der Screenshots (1440 px):
Gruppenkarte auf dunkler Fläche mit Typ-Badge (#100e0d auf #e6ded2), Leiter-Link in Gold, Schaltfläche im
Sekundärstil; Bewerbungsformular mit Abschnitten „Gruppen-Informationen“ und „Begründung“, Editor und primärer
Schaltfläche „Absenden“. Gast: Fehlerseite „Zugriff verweigert“ im Stil.
