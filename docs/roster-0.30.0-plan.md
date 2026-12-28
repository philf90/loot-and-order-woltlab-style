# Roster 0.30.0: Plan (Werkbank, Marktpreise, Spielstatus)

Stand: **2026-12-28**. Status: **freigegeben am 2026-12-28** („Plan freigegeben mit deinen Empfehlungen, Auktionshaus 114
stimmt“), gebaut und lokal getestet; Ergebnis und Abweichungen in §9. Auftrag: „Ja, Plan für Roster 0.30.0 als Artefakt erstellen“. Die
Bilder stehen im Artefakt zum Plan. Aussehen und Spalten folgen dem Ideen-Artefakt vom 2026-12-27.

Kennzeichnung: **geprüft** = im Quelltext oder mit lesenden API-Abrufen (EU, `dynamic-forever-eu`, `static-forever-eu`, 27. und 28.12.2026) belegt;
**offen** = vor oder bei der Umsetzung zu klären.

## 1. Ziel

1. **Werkbank:** fünfter Reiter der Gildenhalle. Je Rezept der Gilde Materialkosten, günstigstes Angebot, Differenz, angebotene Stücke, Hersteller.
2. **Marktpreise:** Box auf dem Dashboard mit fünf Waren.
3. **Spielstatus:** Box auf dem Dashboard mit dem Status des Regelwerks „Normal“.

## 2. Entscheidungen (freigegeben 2026-12-28: jeweils die Empfehlung)

| Nr. | Frage | Empfehlung | Alternative |
|---|---|---|---|
| E1 | Umfang | Werkbank, Marktpreise, Spielstatus | zusätzlich „Neues aus der Gilde“ (Aufstiege und Dungeon-Siege haben schon Boxen, Ruf ist nicht gespeichert) |
| E2 | Preisregel | günstigstes Angebot; Material = günstigste Stücke in der benötigten Menge | Mittel der günstigsten 10 % (66 statt 68 Rezepte über Material) |
| E3 | Grenze für „Lohnt sich“ | ab 10 angebotenen Stücken | ohne Grenze |
| E4 | Liste für Händlerware | vorerst keine | Liste im ACP, Waren im Spiel zu prüfen |
| E5 | Sichtbarkeit | Werkbank und Marktpreise `canViewGuildHall`, Spielstatus alle | Marktpreise auch für Gäste |
| E6 | Waren der Box | ACP-Feld, Vorgabe 2842, 3577, 3859, 4306, 2450 | die fünf häufigsten Materialien |
| E7 | Preisverlauf | nein, nur der letzte Stand | Tiefstpreis je Tag, 30 Tage |

## 3. Voraussetzung vor dem Bau (erfüllt)

**Bestätigt vom Inhaber im Spiel am 2026-12-28** („Auktionshaus 114 stimmt“). Ausgangslage:

Dass Haus 114 zu Horde und „Normal“ gehört, sagt nur ein Forenbeitrag. `/data/wow/ruleset/{1,2,3}/auctions/` (PvP, Normal, Rollenspiel) nennt überall dieselben
15 Häuser (geprüft). Der Inhaber vergleicht im Spiel; günstigstes Angebot, Stand 28.12. 13:14:40 UTC:

| Ware | 114 | 113 | 120 | 124 |
|---|---|---|---|---|
| Bergsilberweisling | 3 S 88 K | 5 S 89 K | 6 S 71 K | 6 S 95 K |
| Elixier der großen Verteidigung | 9 S 50 K | 16 S 15 K | 15 S 7 K | 17 S 99 K |
| Verdichteter Wetzstein | 6 S 47 K | 9 S 10 K | 13 S | 11 S 21 K |
| Schwerer Thoriumbarren | 41 S 89 K | 59 S 96 K | 69 S 98 K | 69 S 96 K |

Haus 115 hatte keine Angebote.

## 4. Befunde (geprüft)

- **Abrufe:** `/data/wow/ruleset/2/auctions/114` (170.075 Angebote) und `…/114/commodities` (116.674). Beide sind nötig: 91 bzw. 87 der hergestellten Gegenstände
  stehen nur dort bzw. dort. Übertragen 1,87 + 1,16 MB (gzip), ausgepackt 17,6 + 10,2 MB, je rund 1 Sekunde.
- **Unverändert:** `If-Modified-Since` mit dem Wert aus `Last-Modified` ergibt 304 mit 0 Byte.
- **PHP:** `json_decode` der größeren Datei am Stück 236 MB Spitze; Angebot für Angebot gelesen 2,1 MB und 0,22 + 0,14 Sekunden, 0 Einträge unlesbar.
- **Rezepte:** 210 bekannt; 191 mit Gegenstand, 6 nur mit Reagenzien (Verzauberungen), 13 ohne beides. Materialpreise bei 191 von 191, dazu ein Angebot bei 177.
  Bei 68 liegt das Angebot über dem Material, bei 66 davon mit mindestens 10 Stücken.
- **Schwankung:** 27.12.: 72 Rezepte, 28.12.: 68, an beiden Tagen 50.
- **Varianten:** Angebote mit `bonus_lists` oder weiteren Merkmalen haben andere Werte und zählen nicht mit; betroffen war ein Rezept.
- **Händlerware:** `purchase_price` steht auch bei Waren, die kein Händler führt (Kupferbarren 40 K); die API nennt keine Händler. Mit zwölf mutmaßlichen
  Händlerwaren ändert sich „Lohnt sich“ bei je einem Rezept. Die Materialkosten sinken am 27.12. bei 15 Rezepten um mehr als 10 %, am 28.12. bei 2.
- **Status:** `/data/wow/ruleset/2` liefert `status.type` `UP`, `status.name` „Verfügbar“. Andere Werte sind nicht beobachtet.

## 5. Umsetzung

1. **Optionen:** Namespace `dynamic-forever-eu`, Regelwerk 2, Auktionshaus 114, Waren der Box.
2. **Client:** Abruf als Strom mit eigenem Zeitlimit und `If-Modified-Since`; Drosselung wie bisher. Ohne Zwischendatei möglich (§9).
3. **Tabellen:** Preis je Gegenstand (günstigster Preis, Stücke) und Ergebnis je Rezept (Material, Angebot, Differenz, Stücke). Nur benötigte Gegenstände, heute rund 280.
   Ersetzt wird erst, wenn beide Antworten vollständig gelesen sind.
4. **Cronjobs:** Preise alle 15 Minuten nachfragen, Status alle 15 Minuten. Fehlende Symbole der Materialien (höchstens 111) gestaffelt wie bei den Rezepten.
5. **Werkbank:** Grid View mit den Ansichten „Lohnt sich“, „Alle Rezepte“, „Material“, Suche, Beruf; Karten auf dem Handy. Rechteprüfung in `isAccessible()`.
6. **Überblick:** Kachel „Werkbank“. **Rezepte:** Verweis für Berechtigte.
7. **Alter:** Hinweis ab 3 Stunden; Status ab 1 Stunde „unbekannt“. Vor dem ersten Abruf ein Hinweis.

## 6. Datenschutz

Keine neuen personenbezogenen Daten; wer welches Rezept kennt, steht schon auf der Seite „Rezepte“. Einschätzung, keine Rechtsberatung.

## 7. Tests

1. Preisregeln: zu wenige Stücke, mehrere Stücke je Rezept, fehlende Ware, Varianten, Menge 0, Grenze E3.
2. Einlesen: Grenze zwischen zwei Blöcken, abgebrochene und leere Antwort, 304, 404, Drosselung, Speicherobergrenze mit voller Datenmenge.
3. Rechte: Reiter, Kachel, Boxen und Nachladen der Zeilen als Gast, Registrierter, Mitglied, Administrator.
4. Browser bei 390, 768, 1024, 1440 px im Core-Stil und im Stil „Loot & Order“, Tastatur, Kontrast, axe.
5. Neuinstallation, Update, Deinstallation; alle 30 bestehenden Prüfgruppen.

## 8. Risiken

| Risiko | Umgang |
|---|---|
| Haus 114 ist nicht das der Gilde | §3 vor dem Bau, Nummer einstellbar |
| Angebot wird mit Verkauf verwechselt | Hinweis unter der Liste, Stücke in jeder Zeile, E3 |
| Verkaufsgebühren | nicht eingerechnet, Höhe in Forever nicht belegt; steht auf der Seite |
| Status bei Wartung unbekannt | Text von Blizzard anzeigen, grüner Punkt nur bei `UP` |
| API ohne Dokumentation | unvollständige Antworten verwerfen, letzter Stand bleibt |
| Zweite Session arbeitet am Paket | vor dem Bau `main` prüfen, Versionsnummer abgleichen |

## 9. Umsetzung und Abweichungen (2026-12-28)

- **Ohne Zwischendatei:** Die Antwort wird beim Empfang gelesen (`AuctionReader`), gemerkt werden nur die Preise der gesuchten Gegenstände. Echter Abruf auf der
  lokalen Instanz: 307.490 Angebote in 4,3 Sekunden, Speicherspitze +2,8 MB; der zweite Lauf ergab 304 ohne neue Daten.
- **Zusätzliches Paket Stil 1.1.9:** Der Plan ging nicht darauf ein. Pergamentzeilen mit roter Kante wie im Entwurf brauchen Regeln im Stil. Ohne 1.1.9 funktioniert die
  Werkbank, sieht aber aus wie das Rezept-Verzeichnis.
- **Farben dunkler als im Entwurf:** Münzbuchstaben und das Grün der Differenz lagen dort unter 4,5 : 1.
- **Filterknopf bis 768 px** in eigener Zeile unter den Ansichten, darüber wie im Entwurf rechts daneben.
- **Verweis auch zurück:** Unter der Werkbank steht „Alle Rezepte im Verzeichnis“ für Berechtigte.
- **Rundung:** Ab einem Gold entfällt das Kupfer in der Anzeige; gerechnet und sortiert wird mit dem genauen Betrag.
- **Nicht geprüft:** Verhalten der API bei einer Wartung; andere Werte als `UP` sind weiterhin nicht beobachtet.
