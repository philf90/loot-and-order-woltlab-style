# Mockup-Vergleich (Phase 8b)

Vergleich (2026-12-08) des Entwurfs `reference/design-mockup.png` (1672 × 941 px) mit dem installierten Stil 0.6.27 bei gleicher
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
- Forenübersicht (Testinstanz, 1672 × 941): Kategoriekopf in Kapitälchen auf dunklem Band, Foren auf Pergament mit
  Symbolkachel, letzte Beiträge mit Avatar rechts (Phase 5).

## Abweichungen

| # | Bereich | Mockup | Stil 0.6.27 | Einordnung |
|---|---|---|---|---|
| A1 | Obere Leiste | schmale Leiste über dem Kopf: Begrüßung links, Anmelden/Registrieren/Sprache rechts | keine eigene Leiste; Begrüßung im Willkommensbanner, Benutzerleiste als Reiter in der Metallleiste | Entscheidung E4 (`implementation-plan.md`), 8a-5 (Benutzerleiste als Reiter) |
| A2 | Logo | breite Wortmarke (≈ 2 : 1), ragt tief in die Leiste | Originallogo (quadratisch), steht über der Leiste | Entscheidung E1; das Originallogo wird nicht verändert |
| A3 | Hauptmenü | Symbole vor jedem Punkt, Punkte „News, Forum, Raids …“ | Text ohne Symbole, Punkte je Instanz | Core/Inhalt: Menüpunkte und ihre Symbole kommen aus dem ACP-Menü, nicht aus dem Stil |
| A4 | Suche | einfaches Feld „Forum durchsuchen …“ | Core-Suchfeld mit Bereichsauswahl („Alles“) | Core: Die Bereichsauswahl gehört zum Core-Suchfeld; Entscheidung E3 (dauerhaftes Feld ab 1280 px) |
| A5 | Seitentitel | Startseite ohne Titel, nur Brotkrumen | Dashboard mit Seitentitel (Seitenname aus dem ACP) | Core/Inhalt |
| A6 | Seitenleiste | dunkle Boxen: Anmeldeformular, Gildentermine, „Aktuell online“ mit Avataren, Gilden-/Serverinfos | Boxen auf Pergament; Inhalt je Instanz (lokal: Registrierung, Statistiken) | Entscheidung 2026-12-07 (Phase 7 Nachtrag: Pergament für alle Boxen, bewusst abweichend); Anmeldebox und Termine gibt es im Core nicht (Kalender nicht installiert); „Aktuell online“ ohne Avatare: Entscheidung E6 |
| A7 | Statistikleiste unter dem Forum | Leiste mit Gildenmitgliedern, Themen, Beiträgen, Events, neuestem Mitglied | Box „Statistik“ in der Seitenleiste (Forenübersicht der Testinstanz) | Core/Inhalt: eigenes Element des Mockups ohne Core-Gegenstück |
| A8 | Footer rechts | „Powered by WoltLab Suite®“ mit Logo | Copyright-Text des Core | Entscheidung 8a-5 (Template-Text des Core) |
| A9 | Footer Mitte | Impressum, Datenschutz, Nutzungsbedingungen, Kontakt | Footer-Menü der Instanz | Core/Inhalt (ACP-Menü) |
| A10 | Schaltflächen im Banner | Symbol vor dem Text | ohne Symbol | Core/Inhalt: Banner ist eine Inhaltsbox (HTML im ACP); Symbole wären Inhalt |
| A11 | Banner-Kopfzeile | „WORLD OF WARCRAFT GILDE“ über dem Titel | Unterzeile unter dem Titel | Core/Inhalt (Text der Inhaltsbox) |
| A12 | Titel-Badges in Boxen | – | Zähler-Badge (z. B. „Profil-Besucher 1“) liegt auf der rechten Endkappe der Titelplakette | offen (gefunden in der Kontrast-Gegenprüfung, `qa-suite.md`); kein Kontrastproblem |
| A13 | Forenzeile | Themen/Beiträge als eigene Spalte zwischen Beschreibung und letztem Beitrag | „Themen: n Beiträge: n“ unter der Beschreibung (`.wbbBoardNode__stats`) | Core: Anordnung der Forenausgabe (WBB); `_forum.scss` setzt nur Fläche, Innenabstand und Trennlinien, keine Positionen |
| A14 | Forensymbole | je Forum ein eigenes Symbol (Megafon, Sprechblase, Schwerter …) | alle Foren mit `folder-open` (Standardsymbol des Forums) | offen: Ob das Forum je Forum eigene Symbole erlaubt (ACP), ist nicht geprüft; falls ja, wäre es Inhalt |

## Fazit

Alle Abweichungen außer A12 und A14 sind entweder dokumentierte Entscheidungen oder betreffen Inhalte und Core-Elemente, die
ein vorlagenfreier Stil nicht erzeugt. A12 ist eine kleine optische Unsauberkeit, A14 eine offene Prüffrage; beide werden als offene Punkte geführt. Außerdem
beobachtet (kein Mockup-Bezug): Lange Boxtitel werden auf der Titelplakette mit Ellipsis gekürzt, z. B. „Einstellungen
und Privatsphäre“ in der Kontoseitenleiste (1440 px, 18 px zu breit; gewollt laut `frame-integration.md`, aber
Informationsverlust).
