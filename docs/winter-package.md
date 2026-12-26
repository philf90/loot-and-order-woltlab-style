# Winter-Paket „Loot & Order – Winter“

Siebtes WoltLab-Paket neben Stil, Avatar-, Roster-, Bewerbungs-, Trophäen- und Raid-Paket. Grundlage: Anfrage des
Inhabers vom 2026-12-24 (weihnachtlicher Schleier, Schneeflocken und Schneehaufen, „ohne den kompletten Stil als Winter
Version zu generieren“), Vorschau als Artefakt „Winter für Loot & Order“ und Entscheidung vom selben Tag: „Winter-Paket
mit Vorlage „Winterlich“ umsetzen, Zeitraum passt, Logo bleibt schneefrei“. Quelle `packages/winter/`, Build
`scripts/build-winter.sh`, Ausgabe `dist/winter/`.

Stand: **0.1.4 (Winter auch bei bearbeitetem Stil, eindeutiger Schalter) gebaut und lokal getestet (2026-12-26, Abschnitt
„Versionshinweise 0.1.4“).** Davor: **0.1.3 (Schneefall-Schalter nicht mehr über der Kopfleiste) gebaut und lokal getestet (2026-12-26, Abschnitt
„Versionshinweise 0.1.3“) und auf der Testinstanz installiert; veröffentlicht am 2026-12-26 (PR #68,
`releases/winter/0.1.3/`, Tag `winter-v0.1.3`, SHA-256 wie getestet). Auf der Zielseite
installiert am 2026-12-26 (Abschnitt „0.1.3 auf der Zielseite“).** Davor: **0.1.2 veröffentlicht (2026-12-25, PR #61, `releases/winter/0.1.2/`, Tag `winter-v0.1.2`) und auf der Zielseite
installiert** (Abschnitt „0.1.2 auf der Zielseite“). Sichtprüfung durch den Inhaber offen.

## Was das Paket tut

| Baustein | Ort | Umsetzung |
|---|---|---|
| Schneehauben mit Eiszapfen | Willkommensbanner (`.box.loHero`), Rahmen der Inhaltsfläche (ab 1025 px) | `::before` mit `border-image` |
| Kleine Schneehauben | Boxen der Seitenleisten, Hauptmenü-Leiste (ab 1025 px) | `::before` bzw. `.pageHeaderPanel::after` |
| Frostschleier | Kopfbild | Verlauf hinter dem Logo; mobil mit ausgespartem Logo |
| Schneefall | Kopfbild | Canvas, 70 Flocken bei 1440 px, schmaler anteilig weniger |

- **Zeitraum:** jedes Jahr 1. Dezember bis einschließlich 6. Januar, in der Zeitzone der Website.
- **Einstellungen:** ACP → Konfiguration → Loot & Order → Winter: an/aus, erster und letzter Tag (TT.MM.).
- **Nur im Stil „Loot & Order“** (Kennung `de.pf90.lootandorder.style`), nie im ACP und nie in anderen Stilen.
- **Logo:** ohne Schneehaube und ohne Schleier. Einzelne Flocken fallen davor.
- **Schalter „Schnee ausschalten“** (bis 0.1.3 „Schneefall aus“) im Kopfbild für Besucher, die Wahl speichert der Browser (localStorage
  `loWinterSnow`). Grund: WCAG 2.2.2 verlangt für Bewegung, die von selbst startet und länger als 5 Sekunden läuft,
  eine Möglichkeit zum Anhalten.
- **„Weniger Bewegung“** (prefers-reduced-motion): kein Schneefall, die Hauben bleiben.
- Der Schneefall pausiert in verborgenen Tabs und sobald der Kopf weggescrollt ist.

## Aufbau

- Template-Listener an `headIncludeJavaScript`, Ereignis `javascriptInclude` (Core 6.2.9), fragt
  `LootAndOrderWinterHandler::isActive()` und setzt die Klasse `loWinter` am Element `html`, bevor die Seite aufgebaut
  wird. Den Handler stellt ein Event-Listener (`wcf\system\WCF`, Ereignis `initialized`) als Template-Variable bereit.
- **Kein Core-Objekt, kein eigenes Template (ab 0.1.2):** Der Core entfernt bei der Deinstallation beides vor dem
  Template-Listener (gleiche Priorität in `PackageUninstallationNodeBuilder`), Dateien erst zuletzt. Neue Optionen
  schreibt er erst im letzten Installationsschritt in die `options.inc.php` (`ClearCache`), daher die Prüfung mit
  `defined()`.
- `style/lootAndOrderWinter.scss` liegt im kompilierten Stylesheet, wirkt aber nur unter `.loWinter`. Die Grafiken lädt
  der Browser erst, wenn der Effekt aktiv ist.
- Grafiken: `scripts/generate-winter-assets.py` (eigene Zeichnung per Skript, keine fremden Quellen). Der Build bricht ab,
  wenn sie vom Skript abweichen.
- Voraussetzung Roster ab 0.20.0: Von dort stammt die Optionskategorie „Loot & Order“.
- Belegte Pseudo-Elemente: Ein neuer Stil darf `::before` an `.box.loHero`, Seitenleisten-Boxen,
  `.main > .layoutBoundary` und `.pageHeaderFacade` sowie `::after` an `.pageHeaderPanel` und (mobil)
  `.pageHeaderContainer` nicht selbst verwenden, sonst überschreiben sie sich.

## 0.1.0 auf der Testinstanz (2026-12-24)

Freigabe des Inhabers (2026-12-24, wörtlich): „Ja, auf der Testinstanz installieren und prüfen“.

- **Installation (10:32:15–10:34:27 UTC):** Konto `claude_test`, POST-Abstand 20 s, `step=success`, Paket 22, keine
  Seitenfehler, keine POST-Antwort 403 oder 5xx. Die Instanz meldet WoltLab Suite 6.2.10, nicht 6.2.9.
- **Prüfung, nur lesend (außer der Anmeldung):** 38 von 38 Ansichten ohne Befund bei 1440 und 390 px, als Gast und als
  `claude_test`: Startseite, Artikel, Roster, Berufe, Rezepte, Forum, Kategorie, Thema, Kalender, Raid-Termin, Profil.
  Geprüft: Layout mit und ohne Effekt gleich, kein seitliches Scrollen, kein Link vom Schalter verdeckt, keine
  Skriptfehler. ACP ohne Winter, Optionen mit den Vorgaben.
- **Befund bei der Sichtprüfung der Bilder:** Auf Benutzerprofilen lag eine zweite Schneekante frei unter dem Profilkopf,
  behoben mit 0.1.1.

## 0.1.3 auf der Zielseite (2026-12-26)

Freigabe wie bei Bewerbungen 0.4.3 (`docs/applications-package.md`, „0.4.3 auf der Zielseite“).

- **Update 0.1.2 → 0.1.3 (09:23:06–09:25:06 UTC):** Archiv aus `releases/winter/0.1.3/`, `lao_bot`, POST-Abstand 20 s,
  `step=success`, Paket 18, keine Seitenfehler.
- **Prüfung, nur lesend:** Startseite und Bewerbungsseite als Gast (iPhone 13, 1024 und 1440 px), je 41 Scrollstellungen:
  Kopfleiste nie verdeckt, 0 Skriptfehler, keine neue Protokolldatei.

## 0.1.3 auf der Testinstanz (2026-12-26)

Freigabe des Inhabers (2026-12-26, wörtlich): „Ja, Schneefall-Knopf korrigieren und auf der Testinstanz installieren“.

- **Update 0.1.2 → 0.1.3 (09:10:37–09:12:36 UTC):** `claude_test`, POST-Abstand 20 s, `step=success`, Paket 22, keine
  Seitenfehler. CI zu Commit `5b22665` 14 von 14 grün, Archiv byte-gleich mit dem CI-Build.
- **Prüfung, nur lesend:** Startseite und Bewerbungsseite als Gast (iPhone 13, 1024 und 1440 px), je 41 Scrollstellungen:
  Kopfleiste nie verdeckt (vorher bei iPhone und 1024 px je 3 Stellungen), 0 Skriptfehler, keine Protokolldatei.

## 0.1.2 auf der Zielseite (2026-12-25)

Freigabe wie im folgenden Abschnitt.

- **Update 0.1.1 → 0.1.2 (07:52:03–07:54:16 UTC):** Archiv aus `releases/winter/0.1.2/` (SHA-256 `a501e635…66a5`),
  Anmeldung `lao_bot`, POST-Abstand 20 s; `step=success`, Paket 18, keine Seitenfehler. Während des Updates 72 Gastabrufe
  (Startseite, Kalender, Forum), alle HTTP 200.
- **Prüfung, nur lesend (außer der Anmeldung):** 36 von 36 Ansichten ohne Befund (1440 und 390 px, Gast und angemeldet).
  Die am 2026-12-24 gemeldete Seite `/calendar/daily/2025/2/2/` antwortet mit 200 und Winter-Effekt. Im Fehlerprotokoll
  steht weiterhin nur der eine Eintrag vom 2026-12-24.

## 0.1.2 auf der Testinstanz (2026-12-25)

Freigabe des Inhabers (2026-12-25, wörtlich): „Ja“ auf die Frage, 0.1.2 auf der Testinstanz zu prüfen, nach `main` zu
mergen und auf der Zielseite zu installieren.

- **Update 0.1.1 → 0.1.2 (07:47:00–07:49:14 UTC):** `claude_test`, POST-Abstand 20 s, `step=success`, Paket 22. Während
  des Updates 72 Gastabrufe (Startseite, Kalender, Forum), alle HTTP 200.
- **Prüfung, nur lesend (außer der Anmeldung):** 30 von 30 Ansichten ohne Befund (1440 und 390 px, Gast und angemeldet),
  Forenthema gesondert geprüft, kein neuer Eintrag im Fehlerprotokoll.

## 0.1.1 auf der Zielseite (2026-12-24)

Freigabe des Inhabers (2026-12-24, wörtlich): „Ja, auf der Zielseite installieren und prüfen“.

- **Vorher, nur lesend:** Core 6.2.10, Stil 1.0.6, Roster 0.20.0, Wartungsmodus aus.
- **Installation (10:51:26–10:53:36 UTC):** Archiv aus `releases/winter/0.1.1/` (SHA-256 `bd1298c5…3e00`), Anmeldung
  `lao_bot`, POST-Abstand 20 s; `step=success`, Paket 18, keine Seitenfehler.
- **Prüfung, nur lesend (außer der Anmeldung):** 36 von 36 Ansichten ohne Befund bei 1440 und 390 px, je als Gast und als
  `lao_bot`: Startseite, Artikel, Roster, Berufe, Rezepte, Forum, Kalender, Thema, Profil. Bilder durchgesehen. ACP ohne
  Winter, Optionen mit den Vorgaben.
- **Nicht geprüft:** Raid-Terminseite (kein Termin im Kalender verlinkt; auf der Testinstanz geprüft).

## 0.1.1 auf der Testinstanz (2026-12-24)

- **Update 0.1.0 → 0.1.1 (10:37:12–10:39:24 UTC):** gleiches Vorgehen, `step=success`, Paketliste 0.1.1 (Paket 22), keine
  Seitenfehler. Archiv byte-gleich mit dem CI-Build.
- **Prüfung derselben 38 Ansichten:** 36 ohne Befund. Zwei Meldungen (Forenthema, 1440 und 390 px: kein Schnee
  gezeichnet) kamen von der Prüfung selbst: Der Link `action=firstNew` springt im inzwischen gelesenen Thema zum letzten
  Beitrag, der Kopf ist weggescrollt und der Schneefall pausiert wie vorgesehen. Nachgeprüft: nach dem Zurückscrollen und
  beim direkten Aufruf des Themas schneit es, bei beiden Breiten.
- Profilseite im Bild geprüft: nur noch eine Schneekante, am oberen Rahmen.

## Versionshinweise 0.1.4 (2026-12-26)

Etappe 9 (`docs/guild-plugins-open-items.md` O10), Befunde K22 und K23.

- **Winter bleibt bei bearbeitetem Stil:** Gibt ein Administrator den Stil im ACP zum Bearbeiten frei, leert der Core die Paketkennung
  (`StyleAction::markAsTainted()`), und nach dem nächsten Speichern verschwand der Schnee. Jetzt gilt zusätzlich das Kennzeichen
  `$lo-version:` im SCSS des Stils (seit Stil 1.0.1). Es bleibt auch in einer Kopie erhalten. Andere Stile zeigen weiter keinen Schnee.
- **Schalter eindeutig:** „Schnee ausschalten“ und „Schnee einschalten“ statt „Schneefall aus“ und „Schneefall an“. Englisch
  unverändert („Stop snowfall“, „Start snowfall“).
- **Handy:** Der Schnee beginnt unter der festen Kopfleiste. Der Schalter ist schmaler und bis 409 px zweizeilig, damit er neben dem
  Logo liegt.
- Der Stil darf die Variable `$lo-version` nicht umbenennen; `winter-handler-test.php` prüft das beim Build gegen `src/scss/`.
- Paket 10 393 Byte, SHA-256 `6cba9d8ccd50bc34259148d79f3cc60a85ee91a8de95f898b99cea005959d657`.
- Tests: `winter-handler-test.php` (7), `e2e-local.cjs` (66), neu `tainted-style-test.php` (4; mit 0.1.3 rot), `winter-install`.

## Versionshinweise 0.1.3 (2026-12-26)

- Unter 1025 px Breite liegen „Schneefall aus“ und die Flocken beim Scrollen nicht mehr über der Kopfleiste (Suche, Anmeldung,
  Menü), sondern dahinter; ebenso hinter der geöffneten Suche.

Paket 9991 Byte, SHA-256 `bdfe68ad16bde23388d09df59c5558af5d5d538c60b8c2b69c38efdc18fd2b65`.

**Anlass:** Bildschirmfoto des Inhabers (iPhone, Testinstanz, 2026-12-26). Ursache: Der Core fixiert `.pageHeader` mobil ohne
`z-index`, Schalter und Flocken haben 6 und 5. Behebung: `z-index: 7` für die Leiste, nur unter `.loWinter` und nur mobil.

Tests (lokal, Core 6.2.9, 2026-12-26): Update 0.1.2 → 0.1.3 `step=success`; `tests/winter/e2e-local.cjs` 56/56 (vorher 51; neu
je Breite „beim Scrollen nichts verdeckt“, 41 Scrollstellungen). Die neue Prüfung schlägt mit 0.1.2 bei 390, 768 und 1024 px
fehl. Suche und Menü am Handy (390 px) mit und ohne Behebung verglichen: beide öffnen sich, nichts zusätzlich verdeckt.

## Versionshinweise 0.1.2 (2026-12-25)

- Keine Fehlerseite mehr für Besucher, die während der Erstinstallation eine Seite aufrufen.
- Keine Fehlerseiten mehr während der Deinstallation (bei der Fehlersuche gefunden).

Paket 9903 Byte, SHA-256 `a501e6351056c78300f8df09d2d81a66dd78852fdc68eaaaabdfea8b24d166a5`.

**Anlass:** Meldung des Inhabers, Zielseite, 2026-12-24 10:53:22 UTC, `Undefined constant "LOOTANDORDER_WINTER_ENABLE"`,
Aufruf `/calendar/daily/2025/2/2/` durch einen Bot. Der Zeitpunkt liegt zwischen den Installationsschritten 89 %
(10:53:08) und 100 % (10:53:28); der Abstand von 20 s zwischen den Schritten hat das Zeitfenster verlängert. Im
Fehlerprotokoll der Zielseite steht genau dieser eine Eintrag, danach keiner mehr.

Tests (lokal, Core 6.2.9, 2026-12-25), Seitenabrufe während des Vorgangs (`tests/install-window.sh`, damals `tests/winter/install-window.sh`):

| Vorgang | 0.1.1 | 0.1.2 |
|---|---|---|
| Installation | 6 Fehler bei 510 Abrufen | 0 bei 576 |
| Update 0.1.1 → 0.1.2 | – | 0 bei 435 |
| Deinstallation | 209 Fehler bei 612 Abrufen | 0 bei 564 |

- Der Installationstest hängt vom Timing ab (0.1.1 blieb bei 800 ms Schrittabstand ohne Fehler). Fester Nachweis bei jedem
  Build: `tests/winter/winter-handler-test.php`, 0.1.1 besteht 1 von 4 Prüfungen, 0.1.2 alle 4.
- Nach dem Update sind Core-Objekt und Template von 0.1.1 entfernt; `tests/winter/e2e-local.cjs` 51/51.

## Versionshinweise 0.1.1 (2026-12-24)

- Benutzerprofile: Schnee nur noch auf der ersten Inhaltsfläche. Profile haben zwei Flächen untereinander, die zweite
  hat keine obere Rahmenleiste.

Paket 9294 Byte, SHA-256 `bd1298c5fe33ee4b7cacaa4baec0e96c29c6bb203c918a3072d05ef3cbae3e00`.

Tests (lokal, 2026-12-24): Update 0.1.0 → 0.1.1 `step=success`; `tests/winter/e2e-local.cjs` 51/51. Die neue Prüfung
„Profil“ schlägt mit 0.1.0 fehl und besteht mit 0.1.1.

## Versionshinweise 0.1.0 (2026-12-24)

Erste Version. Paket 9202 Byte, SHA-256 `5d6c16afdd74fcfdf9c8bbc297c131ae327f4b3699c00a892de8f9bad8b78df2`.

### Tests 0.1.0 (lokal, 2026-12-24)

Core 6.2.9 (`scripts/testenv/`), Stil 1.0.6, Roster 0.20.0, Chromium.

- Build: XSD, PHP- und JS-Syntax, SCSS-Testkompilat, Sprachvariablen; zweimal gebaut, byte-gleich.
- Zeitraum-Logik (`tests/winter/winter-season-test.php`): 23/23, mit Jahreswechsel, Grenztagen, 29. Februar und
  ungültigen Angaben.
- Oberfläche (`tests/winter/e2e-local.cjs`): 50/50 bei 1920, 1440, 1024, 768 und 390 px. Layout mit und ohne Effekt
  gleich, kein seitliches Scrollen, keine Skriptfehler, Schalter per Maus und Tastatur, ACP-Optionen einschließlich
  abgelehnter Falscheingabe, angemeldeter Benutzer.
- Benutzer mit Core-Stil: kein Effekt.
- Deinstallation `step=success`: keine Optionen, Listener, Sprachvariablen, Dateien oder Regeln übrig; erneute
  Installation erfolgreich.
- Vorab, nur als Prototyp in den geladenen Seiten (2026-12-24): Startseite, Forum, Roster und Artikel der Zielseite als
  Gast bei 1440 und 390 px. Rechenlast im Haupt-Thread 2,5 bis 4,6 % (Testrechner ohne Grafikkarte), ohne Effekt 0,02 %.

### Nicht geprüft

- Firefox und Safari/WebKit (in dieser Umgebung nicht installiert), echte Mobilgeräte.
