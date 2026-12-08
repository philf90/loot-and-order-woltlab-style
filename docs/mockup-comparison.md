# Mockup-Vergleich (Phase 8b)

Vergleich des Entwurfs `reference/design-mockup.png` (1672 × 941 px) mit dem installierten Stil 0.6.27 bei gleicher
Viewportgröße (1672 × 941, deviceScaleFactor 1) und bei 1920 × 1080. Bilder im Repository nur von der lokalen
Instanz: `tests/screenshots/phase8b-v0.6.27/` (Dashboard). Die Forenübersicht gibt es nur auf der Testinstanz
(Forum lizenzpflichtig, lokal nicht installiert). Diese Screenshots bleiben im Arbeitsverzeichnis, weil sie echte
Benutzernamen zeigen können; der Vergleich unten ist textlich festgehalten.

Einordnung jeder Abweichung:

- **Entscheidung**: bewusst so entschieden, mit Fundstelle
- **Core/Inhalt**: Element gibt es im Core nicht oder es ist Inhalt im ACP (Menü, Boxen, Texte), nicht Stil; der Stil
  bleibt ohne Templates
- **offen**: optischer Unterschied, den der Stil angehen könnte. Nur mit Auftrag umsetzen.

## Übereinstimmungen

- Kopfbereich: Burg-/Fahnenszene, Seitenhintergrund mit Äxten, Kopf-Ecken (Axtblatt, Kette, Speerspitze ab 1600 px)
  und Feuerschalen; das Originallogo steht zentral über der Metallleiste.
- Metallleiste mit Endkappen, Reiter direkt nebeneinander, aktiver Reiter rot, dauerhaftes Suchfeld rechts ab 1280 px.
- Inhaltsfläche und Willkommensbanner mit Metallrahmen, Banner mit Szene, Kapitälchen-Titel, Unterzeile in Gold und
  zwei abgeschrägten Schaltflächen (rot primär, gold sekundär).
- Seitenleisten-Boxen mit Kopfband und Eckverzierungen.
- Footer: Metalllinie mit Mittelemblem über der Szene, dreispaltig (Gildenzeile, Menü, Copyright).
- Forenübersicht (Testinstanz): Kategoriekopf auf dunklem Band, Foren auf Pergament mit Symbolen, Statistik- und
  Letzter-Beitrag-Spalte (Phase 5).

## Abweichungen

| # | Bereich | Mockup | Stil 0.6.27 | Einordnung |
|---|---|---|---|---|
| A1 | Obere Leiste | schmale Leiste über dem Kopf: Begrüßung links, Anmelden/Registrieren/Sprache rechts | keine eigene Leiste; Begrüßung im Willkommensbanner, Benutzerleiste als Reiter in der Metallleiste | Entscheidung E4 (`implementation-plan.md`), 8a-5 (Benutzerleiste als Reiter) |
| A2 | Logo | breite Wortmarke (≈ 2 : 1), ragt tief in die Leiste | Originallogo (quadratisch), steht über der Leiste | Entscheidung E1; das Originallogo wird nicht verändert |
| A3 | Hauptmenü | Symbole vor jedem Punkt, Punkte „News, Forum, Raids …“ | Text ohne Symbole, Punkte je Instanz | Core/Inhalt: Menüpunkte und ihre Symbole kommen aus dem ACP-Menü, nicht aus dem Stil |
| A4 | Suche | einfaches Feld „Forum durchsuchen …“ | Core-Suchfeld mit Bereichsauswahl („Alles“) | Core: Die Bereichsauswahl gehört zum Core-Suchfeld; Entscheidung E3 (dauerhaftes Feld ab 1280 px) |
| A5 | Seitentitel | Startseite ohne Titel, nur Brotkrumen | Dashboard mit Seitentitel (Seitenname aus dem ACP) | Core/Inhalt |
| A6 | Seitenleiste | dunkle Boxen: Anmeldeformular, Gildentermine, „Aktuell online“ mit Avataren, Gilden-/Serverinfos | Boxen auf Pergament; Inhalt je Instanz (lokal: Registrierung, Statistiken) | Entscheidung 2026-12-07 (Phase 7 Nachtrag: Pergament für alle Boxen, bewusst abweichend); Anmeldebox und Termine gibt es im Core nicht (Kalender nicht installiert); „Aktuell online“ ohne Avatare: Entscheidung E6 |
| A7 | Statistikleiste unter dem Forum | Leiste mit Gildenmitgliedern, Themen, Beiträgen, Events, neuestem Mitglied | Statistik als Box in der Seitenleiste bzw. unter der Forenliste (Core-Ausgabe des Forums) | Core/Inhalt: eigenes Element des Mockups ohne Core-Gegenstück |
| A8 | Footer rechts | „Powered by WoltLab Suite®“ mit Logo | Copyright-Text des Core | Entscheidung 8a-5 (Template-Text des Core) |
| A9 | Footer Mitte | Impressum, Datenschutz, Nutzungsbedingungen, Kontakt | Footer-Menü der Instanz | Core/Inhalt (ACP-Menü) |
| A10 | Schaltflächen im Banner | Symbol vor dem Text | ohne Symbol | Core/Inhalt: Banner ist eine Inhaltsbox (HTML im ACP); Symbole wären Inhalt |
| A11 | Banner-Kopfzeile | „WORLD OF WARCRAFT GILDE“ über dem Titel | Unterzeile unter dem Titel | Core/Inhalt (Text der Inhaltsbox) |
| A12 | Titel-Badges in Boxen | – | Zähler-Badge (z. B. „Profil-Besucher 1“) liegt auf der rechten Endkappe der Titelplakette | offen (gefunden in der Kontrast-Gegenprüfung, `qa-suite.md`); kein Kontrastproblem |

## Fazit

Alle Abweichungen außer A12 sind entweder dokumentierte Entscheidungen oder betreffen Inhalte und Core-Elemente, die
ein vorlagenfreier Stil nicht erzeugt. A12 ist eine kleine optische Unsauberkeit und wird als offener Punkt geführt.
