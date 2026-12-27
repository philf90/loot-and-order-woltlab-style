# Roster 0.27.0: Plan (Talentbaum und Gildenfoto)

Stand: **2026-12-27**. Status: **freigegeben und umgesetzt, lokale Tests noch nicht abgeschlossen, nicht installiert.** Auftrag des Inhabers vom 2026-12-27:
„Mit Talentbaum und Gildenfoto anfangen, Plan dafür erstellen“; Freigabe am selben Tag: „Plan freigegeben mit deinen
Empfehlungen.“ Ergebnis und Tests: `docs/roster-package.md` „Versionshinweise 0.27.0“, Abweichungen in Abschnitt 10.

Kennzeichnung: **geprüft** = im Quelltext des Repositorys oder mit lesenden API-Abrufen am 2026-12-27 selbst belegt
(Region EU, `static-forever-eu`/`profile-forever-eu`, `de_DE`, 7 Gildencharaktere); **offen** = erst bei der Umsetzung
oder im Test zu klären.

## 1. Ziel

1. **Talentbaum:** Die Armory zeigt statt „Vergeltung: 31 Punkte“ den ganzen Baum mit Symbolen, Rängen und deutschen
   Beschreibungen.
2. **Gildenfoto:** Eine Box zeigt die Charaktere der Gilde gemeinsam in einem Bild, mit ihrer aktuellen Ausrüstung.

Nicht enthalten: ein Talentrechner, der Vergleich zweier Verteilungen und der Knopf „Verteilung als Link kopieren“ aus der
Vorschau. Für einen solchen Link ist kein Zielformat belegt.

## 2. Entscheidungen des Inhabers (2026-12-27, alle wie empfohlen)

| Nr. | Frage | Empfehlung = Entscheidung |
|---|---|---|
| E1 | Wo steht das Gildenfoto? | Dashboard und Gilden-Roster, jeweils unter dem Inhalt (`contentBottom`). Beim Roster gilt damit die Regel aus 0.11.0: Boxen unter der Liste. Im ACP änderbar. |
| E2 | Hintergrund des Fotos | Horde-Kulisse wie in der Vorschau. Sie liegt im Stil, deshalb braucht es zusätzlich **Stil 1.1.6**. Ohne ihn bleibt der Hintergrund schlicht. |
| E3 | Wer kommt aufs Foto, wenn die Gilde wächst? | Höchstens 15 Figuren: zuerst Mains, dann nach Rang und Stufe. Der Rest steht als „und N weitere“ mit Verweis auf das Roster. |
| E4 | Bäume ohne Punkte | Eingeklappt zeigen, aufklappbar. So bleibt die Seite auf dem Handy kurz. |
| E5 | Wer darf beides sehen? | Wer heute Roster und Armory sieht (`user.lootandorder.canViewRoster`), kein neues Recht. Nach der Entscheidung vom 2026-12-09 sind das auch Gäste. |

## 3. Befunde

### 3.1 Talente im Charakterabruf (geprüft)

- `/specializations` wird bereits je Charakter abgerufen. `ArmoryData::talents()` speichert davon nur Name, Punkte und
  Spezialisierungs-ID. Die Antwort nennt zusätzlich je Talent `talent.id` und `talent_rank`: **kein neuer Abruf je
  Charakter.**
- 7 Charaktere, 12 Bäume mit Punkten: Die Summe der Ränge entspricht in allen 12 Bäumen `spent_points`. Alle 39
  vergebenen Talente sind über `talent.id` im Baum vorhanden.
- Alle 7 Charaktere haben genau eine Talentgruppe. Wie mehrere Gruppen aussehen, ist **offen**. Es bleibt bei der aktiven
  Gruppe wie heute.

### 3.2 Aufbau der Bäume (geprüft, alle 27)

- `/data/wow/talent-tree/` nennt alle 27 Adressen `/data/wow/talent-tree/{Baum}/playable-specialization/{Spezialisierung}`.
- 467 Talente, 16 bis 20 je Baum, 1.292 Ränge. Jeder Rang hat eine deutsche Beschreibung (längste 603 Zeichen, keine
  Steuerzeichen des Spiels, 33 mit Zeilenumbruch).
- `display_row` läuft in jedem Baum von 1 bis 7. `display_col` beginnt je Baum bei 1, 7 oder 14 und umfasst höchstens 4
  Spalten. Kein Platz ist doppelt belegt, jede Talent-ID kommt genau einmal vor.
- 74 Voraussetzungen (`locked_by`): 70 führen in derselben Spalte nach unten, ohne dass ein Talent dazwischen liegt, 2
  zur Seite. **2 zeigen nach oben** und sind die Gegenrichtung einer vorhandenen Verbindung (Tierherrschaft
  „Einschüchterung“/„Zorn des Wildtiers“, Gleichgewicht „Erhabenheit der Natur“/„Pracht der Natur“). Sie werden
  übergangen.
- Die Regel „X Punkte für die nächste Reihe“ steht nicht in den Antworten und wird nicht angezeigt.
- Größe: 27 bis 35 KB je Antwort, auf die benötigten Felder gekürzt 203 KB für alle, höchstens 11 KB je Baum.

### 3.3 Talentsymbole (geprüft)

- `/data/wow/media/spell/{id}`: 467 von 467 mit Symbol, 366 verschiedene Dateien (JPEG, zusammen 940 KB, größte 3,5 KB).
- Bilder, die 30 Tage nicht erneuert wurden, löscht `CharacterArmory::deleteExpired()`.
  Die Symbole müssen also wie die übrigen nach 29 Tagen erneuert werden. **Es bleibt nicht bei einem einmaligen Abruf.**

### 3.4 Figuren (geprüft)

- `main-raw` jedes Charakters liegt zugeschnitten und freigestellt unter `character-<id>-main` (1600 × 1200 px vom
  Server, danach 11 bis 28 KB als WebP, 7 Figuren zusammen 140 KB). **Kein neuer Abruf.**
- Gespeicherte Größen: 348 bis 606 px breit, 628 bis 720 px hoch. Breite und Höhe stehen nicht in der Datenbank.
- Der Zuschnitt begrenzt die Höhe auf 720 px, 4 von 7 Figuren liegen genau dort. Die Größenverhältnisse der Völker sind
  aus den Bildern also nicht zuverlässig ablesbar.
- `LootAndOrderArmoryImageAction` prüft je Bild die Sichtbarkeit des Charakters.

### 3.5 Bestehende Bausteine (geprüft)

- `__lootAndOrderArmoryPanels.tpl` und `ArmoryView::variables()` nutzt auch das Bewerbungspaket. Der Baum erscheint dort
  ohne Änderung am Bewerbungspaket, sobald ein Stand mit Rängen vorliegt.
- Das Tooltip-Skript zeigt mit der Maus ein Fenster und beim Tippen oder per Tastatur einen Dialog. Es liest den Titel
  aus `.lootAndOrderArmory__itemName`.
- Der Export persönlicher Daten gibt den Armory-Stand vollständig aus. Die Ränge sind damit ohne Änderung enthalten.

## 4. Umsetzung: Talentbaum

### 4.1 Daten je Charakter

- `ArmoryData::talents()` ergänzt je Baum `ranks` (`talent.id` => Rang). `ArmoryData::VERSION` bleibt 1. Alte Stände ohne
  `ranks` zeigen die bisherige Zeile, bis der Cronjob sie erneuert (`ArmoryRefresh::REFRESH_AGE` 45 Minuten).
- Löschregel, Sichtbarkeit und Export gelten unverändert, weil die Ränge im selben Datensatz liegen.

### 4.2 Bäume und Symbole

- Neue Tabelle `wcf1_lootandorder_talent_tree` mit einer Zeile je Spezialisierung: Spezialisierungs-ID (Schlüssel),
  Baum-ID, Klasse, Name, gekürzte Talente als JSON, Sprache, letzter Abruf, letzter Versuch, Fehlversuche.
- `BlizzardApiClient`: `getTalentTreeIndex()`, `getTalentTrees()`, `getSpellMedia()` über das vorhandene `requestMany()`.
- `TalentTreeData` (ohne Core-Abhängigkeit): prüft und kürzt die Antwort, rechnet Spalten auf 1 bis 4 um, übergeht
  Voraussetzungen nach oben.
- `TalentTreeRefresh` mit eigenem Cronjob alle 15 Minuten nach dem Muster von `RecipeRefresh`: höchstens 9 Bäume und 25
  Symbole je Lauf, zuerst die Klassen der Gilde, `TIME_BUDGET` 20 Sekunden, `RefreshBackoff` bei Fehlern, Ende bei
  Drosselung. Fällig nach 29 Tagen oder bei einem Wechsel der Forensprache.
- Bildschlüssel `spell-<id>` in `ArmoryImages`.
- **Dauer der ersten Füllung (berechnet):** Bäume 3 Läufe, also rund 45 Minuten. Symbole 467 ÷ 25 = 19 Läufe, also rund
  4¾ Stunden. Die fünf Klassen, die heute in der Gilde vorkommen, sind mit 258 Symbolen nach 11 Läufen fertig (rund 2¾
  Stunden). Fehlt ein Symbol noch, steht dort der gestrichelte Platzhalter.
- **Last (berechnet):** höchstens rund 960 Anfragen je Füllung (1 Übersicht, 27 Bäume, 467 Medien, bis zu 467 Bilder),
  danach etwa alle 29 Tage erneut.
- **Nach einem Patch:** Fehlt ein Talent des Charakters im gespeicherten Baum, übersteigt ein Rang dessen Höchstrang oder
  passt die Summe nicht zu den Punkten, zeigt die Seite für diesen Baum die bisherige Zeile und merkt ihn zum Neuabruf
  vor (höchstens einmal je Tag).
- ACP-Übersicht: Status des letzten Laufs wie bei den Rezepten.

### 4.3 Darstellung

- Neues Template `__lootAndOrderArmoryTalentTree`, Raster 4 × 7. Je Talent ein Knopf mit Symbol und Rang (`3/5`).
  Zustände: voll (Gold), teilweise (Grün), ohne Punkte (entsättigt). Der Rang steht immer als Text, die Farbe ist nicht
  der einzige Hinweis.
- Tooltip bzw. Dialog: Name, Rang, Beschreibung des aktuellen Rangs, nächster Rang, Voraussetzung.
- Bäume mit Punkten nebeneinander, auf dem Handy untereinander, der mit den meisten Punkten zuerst. Bäume ohne Punkte
  nach E4 in `<details>`.
- Knöpfe mindestens 44 × 44 px. `aria-label` mit Name und Rang, zum Beispiel „Überzeugung, Rang 3 von 3“.
- Farben nur über Stilvariablen (wie `lootAndOrderArmory.scss`), damit es in jedem Stil passt.

## 5. Umsetzung: Gildenfoto

### 5.1 Daten

- `wcf1_lootandorder_armory_image` erhält `width` und `height` (NULL erlaubt), gesetzt beim Speichern. Ohne sie springt
  die Seite beim Laden. Vorhandene Figuren haben die Werte nach der nächsten Erneuerung (`CHARACTER_IMAGE_TTL` 24
  Stunden). Bis dahin fehlen sie auf dem Foto.
- `GuildPhoto` wählt die Charaktere: in der Gilde (`guildRank IS NOT NULL`), Figur gespeichert, Reihenfolge und
  Höchstzahl nach E3.
- `GuildPhotoLayout` (ohne Core-Abhängigkeit) berechnet die Plätze: Der erste steht in der Mitte vorn, die übrigen
  abwechselnd links und rechts, ab 9 Figuren in zwei Reihen. Gleiche Eingabe ergibt gleiche Plätze.

### 5.2 Darstellung

- Box-Controller `LootAndOrderGuildPhotoBoxController`, Rechteprüfung wie „Aufstiege“. Ohne Recht oder mit weniger als zwei
  Figuren erscheint die Box nicht. Zwei Boxen in `box.xml` nach E1.
- Die Seite setzt das Foto aus den einzelnen Figuren zusammen. Es entsteht keine neue Bilddatei auf dem Server, und
  jedes Bild behält seine Rechteprüfung.
- Alle Figuren ungefähr gleich hoch, hintere Reihe kleiner. Unterschrift „7 Charaktere, 162 Stufen“.
- Darunter die Namen als Liste mit Verweis auf die Armory. Die Figuren sind für Screenreader Schmuck, die Namen tragen
  die Information.
- Bilder werden erst beim Scrollen geladen (`loading="lazy"`). Datenmenge heute 140 KB, bei 15 Figuren rund 300 KB
  (hochgerechnet mit 20 KB je Figur).
- Kulisse nach E2 in Stil 1.1.6 mit einem vorhandenen Hintergrundbild, kein neues Bild. **Offen:** Welche Regeln der
  Pergament-Boxen (`_boxes.scss`) für diese Box aufgehoben werden müssen.

## 6. Datenschutz

- Keine neue Datenquelle und kein neuer Empfänger. Neu sichtbar ist, **welche** Talente ein Charakter hat. Die Punkte
  je Baum zeigt die Armory schon heute.
- Das Foto zeigt nur Figuren und Namen, die Roster und Armory denselben Besuchern schon zeigen.
- Gegen den Text der Datenschutzerklärung auf der Zielseite wurde nicht geprüft (**offen**, vor der Installation dort).

## 7. Tests

1. Build `scripts/build-roster.sh` und (E2) `scripts/build.sh` mit allen bisherigen Prüfungen, PHPStan und CI.
2. `tests/roster/talent-tree-test.php` (Logik): Rohantworten von Vergeltung, Tierherrschaft und Gleichgewicht als
   Fixture (reine Spieldaten; die beiden letzten enthalten die übergangenen Voraussetzungen), Raster, Ränge gegen Punkte,
   unvollständige und unbekannte Antworten. Die übrigen 24 Bäume einmalig mit einem lesenden Abruf durch dieselbe Klasse.
3. `tests/roster/talent-tree-refresh-test.php` (Datenbank, Attrappe für die API): Füllung in Etappen, Vorrang der
   Gildenklassen, Fehler, Drosselung, Sprachwechsel, Erneuerung nach 29 Tagen, Neuabruf nach einem Patch.
4. `tests/roster/guild-photo-test.php`: 0, 1, 2, 7, 8, 9, 15 und 40 Charaktere; Reihenfolge, fehlende Figur, ausgetretene
   Mitglieder, Betrachter ohne Recht.
5. Bestehende Tests erweitern: `armory-data-test` (Ränge, alter Stand ohne `ranks`), `api-client-test`,
   `armory-image-test`, `game-icons-test` (Schlüssel), Datenexport.
6. Browser (Playwright) bei 390, 768, 1024 und 1440 px, im Core-Stil und im Stil „Loot & Order“: keine Überbreite, keine
   Skriptfehler, Tastatur, Tooltip und Dialog, Kontrast, axe. Dazu die Armory einer Bewerbung.
7. Update 0.26.1 → 0.27.0 und Neuinstallation lokal über das ACP, danach Deinstallation.

## 8. Ablauf

1. Freigabe dieses Plans mit E1–E5.
2. Talentbaum, dann Gildenfoto, in getrennten Commits. Lokale Tests und Bildschirmfotos zur Ansicht.
3. Je mit eigener Freigabe: Testinstanz (dort Zahlen gegen das Spiel vergleichen), Abnahme, PR und Veröffentlichung,
   Zielseite.

`release.conf` 0.27.0 (Stil 1.1.6 nach E2), Versionshinweise und Testergebnisse in `docs/roster-package.md`, API-Befunde
aus Abschnitt 3 in `docs/blizzard-api-forever.md`.

## 9. Risiken

| Risiko | Umgang |
|---|---|
| Die Forever-API ist nicht dokumentiert, Felder können sich ändern | Prüfung in `TalentTreeData`, sonst die bisherige Anzeige |
| Bis zu 54 Tooltips je Armory-Seite vergrößern das HTML | im Test messen; bei Bedarf Tooltips erst beim Öffnen laden (**offen**) |
| Breite Waffen verdecken Nachbarn auf dem Foto | Abstand nach Bildbreite, Sichtprüfung mit echten Figuren |
| Neue Charaktere ohne Figur | fehlen auf dem Foto bis zum nächsten Armory-Abruf |

## 10. Abweichungen bei der Umsetzung

| Plan | Umgesetzt | Grund |
|---|---|---|
| 25 Symbole je Lauf | die Symbole von 2 Bäumen je Lauf (höchstens 40) | Eine Wiederholsperre je Baum reicht; für einzelne Symbole wäre eine eigene Tabelle nötig. Im Test nach 14 Läufen fertig (rund 3½ Stunden), die 15 Bäume der heutigen Gildenklassen nach 8 (rund 2 Stunden) |
| zwei Boxen | eine Box für beide Seiten | Inhalt und Position sind gleich; im ACP je Seite abwählbar |
| Figuren mit Maßen nach höchstens 24 Stunden | beim nächsten Armory-Abruf | Ein Bild ohne Maße gilt als veraltet, auch wenn es jünger als 24 Stunden ist |
| Pergament-Regeln der Box aufheben | nicht nötig | Kulisse und Rahmen liegen auf dem Bild, die Namen bleiben auf Pergament |
| `aria-label` je Talent | ausgeblendeter Text im Knopf | gleicher Name für Screenreader, zum Beispiel „Abwehr, Rang 5 von 5“ |
| Zustand „voll“ in Gold | Farbe der Hauptknöpfe des Stils, hier Rot | Das Paket nutzt nur Stilvariablen, eine für Gold gibt es im Core nicht |
