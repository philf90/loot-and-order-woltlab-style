# Questlinks in den Guides

Stand: **2026-12-29**. Auftrag des Inhabers: „Ja“ zum Einarbeiten auf der Testinstanz, vor der Abnahme von Roster 0.33.0 (Entscheidung E6 aus `docs/roster-0.33.0-plan.md` sah es erst danach vor).
Regeln und Ablauf wie bei den Gegenständen (`docs/guide-item-links.md`).

## Vorgehen

- Alle vier Guides mit den deutschen und englischen Namen der 7.024 Quests aus `static-forever-eu` abgeglichen (Build 1.60.1). Dazu die Nummern, die im Text stehen.
- Alle 25 Nummern einzeln abgerufen: vorhanden in WoW Forever, Name gleich dem Verzeichnis.
- Die Nummern der Einstimmung (Onyxias Hort) stehen auch im Forever-Guide von Method, der jede Quest verlinkt.

## Liste

### Gemütlicher Schlafsack: 8 Quests, 15 Links

| Nr. | Name im Spiel (deutsch / englisch) |
|---|---|
| 79007 | ... und diese Notiz, die Ihr gefunden habt. / ...and that note you found (Horde) |
| 79008 | gleicher Name (Allianz) |
| 79192 | Trittsteine / Stepping Stones |
| 79980 | Weg hier / Scramble |
| 79974 | Feuchte Angelegenheit / Wet Job |
| 79975 | Adlerfaust / Eagle's Fist |
| 79976 | Das muss der Ort sein / This Must Be The Place |
| 80001 | Neu entfachen / Rekindle |

### Onyxias Hort, Einstimmung der Horde: 15 Quests, 15 Links

| Nr. | Name im Spiel (deutsch / englisch) |
|---|---|
| 98325 | Blut und Donner / Blood and Thunder |
| 4903 | Befehl des Kriegsherrn / Warlord's Command |
| 4941 | Eitriggs Weisheit / Eitrigg's Wisdom |
| 4974 | Für die Horde! / For The Horde! |
| 6566 | Was der Wind erzählt / What the Wind Carries |
| 6567 | Der Champion der Horde / The Champion of the Horde |
| 6568 | Nachricht von Rexxar / The Testament of Rexxar |
| 6569 | Oculus-Illusionen / Oculus Illusions |
| 6570 | Aschenschwinge / Emberstrife |
| 6582 bis 6585 | Die Prüfung der Schädel, Scryer, Somnus, Chronalis, Axtroz / The Test of Skulls |
| 6601 | Aufstieg... / Ascension... |
| 6602 | Blut des schwarzen Großdrachen-Helden / Blood of the Black Dragon Champion |

### Tiefengrabhügel: 2 Quests, 2 Links

| Nr. | Name im Spiel (deutsch / englisch) |
|---|---|
| 96266 | Das Geheimnis der Tiefengrabhügel / Secret of the Barrow Deeps (Reagenzien) |
| 97252 | gleicher Name (Belohnung: Brosche der Wächterinnen) |

### Hyjalgipfel: keine

Gleiche Namen wie „Starfall“ (5250) oder „Elune's Grace“ (5672 bis 5675) sind im Text Fähigkeiten, „Darkwhisper Gorge“ (85458) ist ein Ort.

## Gleiche Namen

- **„Für die Horde!“:** 4974 und 85883. Method verlinkt für die Einstimmung 4974; nur diese gibt laut Spieldaten Ruf bei Orgrimmar.
- **„Das Geheimnis der Tiefengrabhügel“:** 96265, 96266 und 97252. Nur der Questtext von 96266 nennt Nelanna, die Filigranarbeit und die Reagenzien, also den Schritt im Guide. 96265 handelt vom Edelstein
  für die Behüter. 97252 gibt die Brosche der Wächterinnen (277136) als Belohnung; der englische Text spricht vom Zugang zu den Vord'anaar-Gefängnissen. Der deutsche Text gehört nicht dazu
  (Luftelement, Brachland, Tausend Nadeln). So liefert ihn Blizzard, und so steht er im Tooltip.

## Nachträglich ergänzt (freigegeben 2026-12-29: „Ja, beide Stellen auf der Testinstanz ergänzen“)

- **Tiefengrabhügel:** Der Satz, die Belohnung der Quest sei nicht belegt, ist durch die Angabe aus den Spieldaten ersetzt, mit Link auf 97252. Im Spiel geprüft ist das nicht.
- **Onyxias Hort, Schritt 3:** „Eitriggs Weisheit“ (4941) genannt und verlinkt; so auch bei Method und Warcraft Tavern.

## Umsetzung

Quellen sind die Datendateien `content/articles/*/data/*.js` mit `[quest=NUMMER]Name[/quest]`. Verlinkt sind die erste Nennung und die Tabellen im Schlafsack-Guide. Onyxias Hort nannte die Quests nur
englisch, jetzt steht der deutsche Name als Link und der englische in Klammern. Bilder, Teaser und Titel sind unverändert.

Beide Generatoren halten die Kürzel aus Vorschau, Grafiken und Bildtexten heraus. `LO_MEDIA_SIZE` für `update-raid-article-content.cjs`: Testinstanz und Zielseite `large` (mit `original` bricht das Skript ab, ohne zu
speichern).

| Instanz | Artikel | Zeit (UTC) | Ergebnis |
|---|---|---|---|
| Lokal (6.2.9, Roster 0.33.0) | 1, 2, 4 | 29.12. 11:49 | gespeichert, zweiter Lauf speichert nichts; Hyjalgipfel unverändert; echte Angaben für alle 23 Quests; als Gast mit 1440 px und iPhone 13 je 20 von 20 Prüfungen grün, auch die 50 Gegenstandslinks |
| Testinstanz | 6, 3, 4 | 29.12. 11:53 bis 11:55 | je Artikel erst Vergleich mit dem alten Stand, dann gespeichert und zurückgelesen; Titel, Teaser, Status, Zeit, Bilder und Kategorie unverändert |
| Testinstanz, Prüfung | 3 bis 6 | 29.12. 12:01 | als Gast mit 1440 px und iPhone 13: alle 30 Questlinks mit Name, Tooltip, Text und Angaben, alle 50 Gegenstandslinks weiter in Ordnung, 80 von 80 Prüfungen grün |
| Testinstanz, Nachtrag | 3, 4 | 29.12. 12:05 | 4941 und 97252 ergänzt, zuvor lokal geprüft; gespeichert und zurückgelesen, übrige Felder unverändert |
| Testinstanz, Prüfung | 3 bis 6 | 29.12. 12:17 | alle 32 Questlinks mit Text und Angaben, alle 50 Gegenstandslinks in Ordnung, 80 von 80 Prüfungen grün |
| Zielseite | 5, 4, 2 | 29.12. 13:21 bis 13:23 | gespeichert („Danach die Guides mit Questlinks auf lootandorder.de speichern“), nach dem ersten Lauf des Verzeichnisses; Vergleich mit dem alten Stand, zurückgelesen, übrige Felder unverändert |
| Zielseite, Prüfung | 2 bis 5 | 29.12. 13:30 | als Gast mit 1440 px und iPhone 13: alle 32 Questlinks mit Text und Angaben, alle 50 Gegenstandslinks in Ordnung, 80 von 80 Prüfungen grün |

**Nach dem Speichern** zeigen neue Quests zuerst „Text und Belohnungen sind noch nicht geladen.“ Verlinkte Quests lädt der Cronjob zuerst, höchstens 25 je Lauf (alle 15 Minuten, nur bei Besuchen im
Browser). Beide Male waren sie nach einem Lauf vollständig, 6 und 12 Minuten nach dem Speichern.
