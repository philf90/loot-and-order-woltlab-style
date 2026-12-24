# Winter-Paket „Loot & Order – Winter“

Siebtes WoltLab-Paket neben Stil, Avatar-, Roster-, Bewerbungs-, Trophäen- und Raid-Paket. Grundlage: Anfrage des
Inhabers vom 2026-12-24 (weihnachtlicher Schleier, Schneeflocken und Schneehaufen, „ohne den kompletten Stil als Winter
Version zu generieren“), Vorschau als Artefakt „Winter für Loot & Order“ und Entscheidung vom selben Tag: „Winter-Paket
mit Vorlage „Winterlich“ umsetzen, Zeitraum passt, Logo bleibt schneefrei“. Quelle `packages/winter/`, Build
`scripts/build-winter.sh`, Ausgabe `dist/winter/`.

Stand: **0.1.0 gebaut und lokal getestet (2026-12-24).** Nicht auf der Testinstanz und nicht auf der Zielseite
installiert, Abnahme durch den Inhaber offen.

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
- **Schalter „Schneefall aus“** im Kopfbild für Besucher, die Wahl speichert der Browser (localStorage
  `loWinterSnow`). Grund: WCAG 2.2.2 verlangt für Bewegung, die von selbst startet und länger als 5 Sekunden läuft,
  eine Möglichkeit zum Anhalten.
- **„Weniger Bewegung“** (prefers-reduced-motion): kein Schneefall, die Hauben bleiben.
- Der Schneefall pausiert in verborgenen Tabs und sobald der Kopf weggescrollt ist.

## Aufbau

- Template-Listener an `headIncludeJavaScript`, Ereignis `javascriptInclude` (Core 6.2.9), fragt
  `LootAndOrderWinterHandler::isActive()` und bindet `__lootAndOrderWinter` ein. Das Template setzt die Klasse
  `loWinter` am Element `html`, bevor die Seite aufgebaut wird.
- `style/lootAndOrderWinter.scss` liegt im kompilierten Stylesheet, wirkt aber nur unter `.loWinter`. Die Grafiken lädt
  der Browser erst, wenn der Effekt aktiv ist.
- Grafiken: `scripts/generate-winter-assets.py` (eigene Zeichnung per Skript, keine fremden Quellen). Der Build bricht ab,
  wenn sie vom Skript abweichen.
- Voraussetzung Roster ab 0.20.0: Von dort stammt die Optionskategorie „Loot & Order“.
- Belegte Pseudo-Elemente: Ein neuer Stil darf `::before` an `.box.loHero`, Seitenleisten-Boxen,
  `.main > .layoutBoundary` und `.pageHeaderFacade` sowie `::after` an `.pageHeaderPanel` und (mobil)
  `.pageHeaderContainer` nicht selbst verwenden, sonst überschreiben sie sich.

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
- Installiertes Paket zusammen mit Forum und Kalender (lokal nicht vorhanden).
- Update-Weg: Es gibt noch keine Vorversion.
