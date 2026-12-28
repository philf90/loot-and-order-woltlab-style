# Roster 0.29.0: Plan (Gildenhalle mit Überblick, Dungeon-Chronik und Ruhmeshalle)

Stand: **2026-12-28**. Status: **freigegeben am 2026-12-28 mit E1 bis E8 wie empfohlen**
(„Plan freigegeben mit deinen Empfehlungen, baue Roster 0.29.0“), gebaut und lokal getestet; Abweichungen in §10. Auftrag des Inhabers vom 2026-12-28: „Ja“ auf die Frage
„Soll ich den Plan für Roster 0.29.0 mit Überblick, Dungeon-Chronik und Ruhmeshalle erstellen, wieder als Artefakt mit gerenderten
Bildern und Entscheidungen zur Freigabe?“. Die Bilder stehen im Artefakt zum Plan.

Kennzeichnung: **geprüft** = im Quelltext, mit lesenden API-Abrufen (EU, `profile-forever-eu`, `de_DE`, 7 Gildencharaktere, 27. und
28.12.2026) oder lesend auf der Zielseite belegt; **offen** = erst bei der Umsetzung oder im Test zu klären.

## 1. Ziel

1. **Überblick:** Startseite der Gildenhalle mit einer Kachel je Thema und Reitern zu allen Themen. Die heutige Seite wird der Reiter
   „Quest-Gefährten“ und bleibt inhaltlich gleich.
2. **Dungeon-Chronik:** wann die Gilde welchen Endgegner zum ersten Mal besiegt hat, mit Anzahl der Siege und Charakteren.
3. **Ruhmeshalle:** Summen der Gilde, Monatswerte und Bestwerte aus der Charakterstatistik.

Nicht enthalten: Werkbank mit Auktionspreisen (die Zuordnung des Auktionshauses 114 zum Realm ist unbestätigt), Raid-Bereitschaft,
Benachrichtigungen, automatische Vergabe der Trophäe „Bezwinger“ (laut Trophäenkatalog eine Ehrung von Hand durch Offiziere).

## 2. Entscheidungen (freigegeben wie empfohlen)

| Nr. | Frage | Empfehlung | Alternative |
|---|---|---|---|
| E1 | Womit öffnet die Gildenhalle? | Mit dem Überblick. Jeder Reiter ist eine eigene Seite mit eigener Adresse, im Menü bleibt nur „Gildenhalle“ | weiter mit den Quest-Gefährten, ohne Überblick |
| E2 | Wo stehen die Boxen „Dungeon-Siege“ und „Aufstiege“? | Überblick und Quest-Gefährten; Chronik und Ruhmeshalle nutzen die volle Breite | auf allen vier Reitern |
| E3 | Wer sieht die Chronik? | nur Mitglieder, Recht `canViewGuildHall` wie bisher | Gäste sehen Endgegner und Tag, ohne Namen |
| E4 | Was geschieht mit der Chronik, wenn ein Charakter gelöscht wird? | Seine Siege entfallen mit ihm, der nächste Charakter rückt nach. Heute hängen 9 von 14 Endgegnern an einem einzigen Charakter | Endgegner und Tag bleiben ohne Namen stehen; in einer kleinen Gilde trotzdem leicht zuzuordnen |
| E5 | Welche Werte zeigt die Ruhmeshalle? | Kreaturen, Quests, Dungeons, Flugrouten, Fische, Getränke, Heiltränke, Tode | andere Auswahl aus den 92 belegten Werten |
| E6 | Wie erscheinen Tode? | nur als Summe der Gilde, nie mit Namen (heute 47 von 86 bei einem Charakter) | mit Namen in den Bestwerten oder gar nicht |
| E7 | Wie lange bleiben Monatswerte? | laufender und voriger Monat, danach löschen | 12 Monate |
| E8 | Kann man sich aus den Bestwerten nehmen? | Ja, eigener Schalter je Charakter, Vorgabe sichtbar; in der Summe zählt er namenlos weiter | der vorhandene Quest-Schalter gilt für beides |

## 3. Befunde

### 3.1 Dungeon-Siege (geprüft)

- Gespeichert sind 18 Einträge mit 21 Siegen über 14 verschiedene Endgegner von 3 Charakteren. Kein zusätzlicher Abruf nötig.
- **Tag des ersten Siegs:** Bei Anzahl 1 ist der Zeitpunkt der Tag des Siegs; bei mehreren Siegen ist es der letzte
  (`docs/blizzard-api-forever.md` §11). Belastbar ist das Datum damit bei 13 von 14. Ausnahme: Häuptling Ukorz Sandskalp, 4 Siege,
  bekannt ist nur der 11.12. Anzeige: „bis 11. Dez.“.
- Dasselbe gilt künftig, wenn ein Charakter zwischen zwei Abrufen mehrmals siegt: Steigt die Anzahl beim ersten Eintrag direkt auf 2
  oder mehr, ist der erste Tag unbekannt.
- Die Siege gehören Charakteren, nicht der Gilde. Sie können vor dem Beitritt liegen; ein Beitrittsdatum liefert die API nicht.
- Sind mehrere Charaktere am selben Tag zum ersten Mal dabei, stehen sie gemeinsam in der Zeile. Heute kommt das nicht vor. Ob sie in
  derselben Gruppe waren, ist nicht erkennbar; der Text behauptet es nicht.
- Raidbosse: weiterhin **offen**, bisher hat kein Charakter einen besiegt.

### 3.2 Statistik (geprüft)

`/achievements/statistics` ist derselbe Abruf, aus dem die Dungeon-Siege stammen. Er enthält 92 verschiedene Werte. Stand 28.12.:

| ID | Wert | Summe | Charaktere mit Wert | höchster Einzelwert |
|---|---|---|---|---|
| 107 | Kreaturen getötet | 15.454 | 7 | 9.008 (58 %) |
| 98 | Quests abgeschlossen | 1.395 | 7 | 779 (56 %) |
| 932 | 5-Spieler-Dungeons betreten | 25 | 3 | 19 (76 %) |
| 349 | Bereiste Flugrouten | 276 | 5 | 162 (59 %) |
| 1518 | Gefangene Fische | 105 | 4 | 55 (52 %) |
| 346 | Getränke verbraucht | 148 | 6 | 69 (47 %) |
| 345 | Heiltränke verbraucht | 91 | 7 | 35 (38 %, zwei Charaktere gleichauf) |
| 60 | Tode insgesamt | 86 | 6 | 47 (55 %) |

- **Ein Charakter führt bei 5 der 7 Bestwerte** (Tode nicht mitgezählt, einmal geteilt). Eine reine Rangliste wäre damit entschieden.
  Deshalb stehen die Gildensummen vorn und die Monatswerte vor den Gesamtwerten.
- Werte, die ein Charakter noch nicht hat, fehlen in der Antwort. Sie gelten als 0.
- Die API liefert nur Gesamtstände. Einen Monatswert gibt es nur als Differenz zu einem selbst gespeicherten Anfangsstand.
- Verglichen werden IDs, die Bezeichnungen kommen aus den eigenen Sprachdateien.

### 3.3 Reiter im Core (geprüft)

- `PageLocationManager::addParents()` nimmt die übergeordneten Seiten aus `parentPageID` auf, `MenuItemNodeTree` markiert den Menüpunkt
  über diese Liste. Mit `<parent>` in der `page.xml` bleibt „Mitglieder“ auf jedem Reiter aktiv und die Brotkrumen führen zurück.
- Der Stil gestaltet `.tabMenu` bereits (`src/scss/_pages.scss`). Bei 390 px passen nicht alle vier Reiter in die Zeile, sie wird
  waagerecht gescrollt. Der aktive Reiter muss beim Laden in den sichtbaren Bereich geholt werden, ohne Skript bleibt die Zeile bedienbar.

## 4. Seitenplan

| Seite | Neu | Wer |
|---|---|---|
| **Gildenhalle, Überblick** (Adresse wie bisher) | Reiter; Kacheln Quest-Gefährten, Dungeon-Chronik, Ruhmeshalle; Boxen „Dungeon-Siege“ und „Aufstiege“ wie bisher | `canViewGuildHall` |
| **Quest-Gefährten** (neue Adresse) | Inhalt der heutigen Seite samt Filter und „Mehr anzeigen“, darüber die Reiter; beide Boxen | `canViewGuildHall` |
| **Dungeon-Chronik** | Erstsiege nach Monat, neueste zuerst: Tag, Endgegner, Dungeon, Charaktere, Anzahl | `canViewGuildHall` |
| **Ruhmeshalle** | „Gemeinsam geschafft“ (8 Summen mit Monatszuwachs), „Bestwerte“ (7 Zeilen: Monat, insgesamt) | `canViewGuildHall` |
| **Dashboard** | Box „Quest-Gefährten“ verweist auf den Reiter „Quest-Gefährten“ statt auf den Überblick | wie bisher |
| **Meine Charaktere** | Schalter „In den Bestwerten der Ruhmeshalle nennen“ (E8) | eigener Charakter |
| Datenexport des Kontos | die 8 Werte und die Monatsstände der eigenen Charaktere, der Schalter | eigenes Konto |
| Menü, Gruppenrechte, übrige Seiten | nichts | – |

Leere Zustände: ohne Siege oder ohne Statistik zeigt die Kachel einen Hinweis statt einer Null. Beginnt die Zählung mitten im Monat,
steht „seit 5. Januar“ statt „im Januar“. Am Monatsanfang ohne neue Werte steht der vorige Monat mit seinem Namen da.

## 5. Umsetzung

1. **Tabellen**, beide mit Fremdschlüssel auf den Charakter: `lootandorder_character_statistic` (Charakter, Statistik-ID, Wert) und
   `lootandorder_character_statistic_month` (Charakter, Monat, Statistik-ID, Anfangsstand, Endstand, Beginn). Gespeichert werden nur
   die 8 Werte aus E5, nicht alle 92. Dazu die Spalte `hideStatistics` in `lootandorder_character_to_user`; beim Wechsel des Benutzers
   gilt wieder die Vorgabe, wie bei `hideQuests`.
2. **Speichern** in `CharacterActivity` aus derselben Antwort wie die Siege. Anfangsstand eines Monats ist der letzte Stand davor; fehlt
   er, der erste gespeicherte Stand. Sinkt ein Wert, bleibt der Monatswert bei mindestens 0.
3. **Erster Abruf:** Charaktere mit unverändertem Login würden sonst erst nach dem nächsten Login gezählt. Das Update setzt deshalb
   den gemerkten Login der Siege zurück; das sind einmalig 7 Abrufe. Die Siege selbst bleiben unverändert.
4. **Auswertung** in zwei Klassen ohne Ausgabe (`DungeonChronicle`, `HallOfFame`) nach dem Muster von `QuestCompanions`.
5. **Seiten:** drei neue Seitenklassen, eine gemeinsame Vorlage für die Reiter. Die bisherige Adresse mit `onlyMine=1` leitet auf den
   Reiter „Quest-Gefährten“ weiter. **Offen:** ob das Update die Zuordnung der Boxen zur neuen Quest-Seite über `box.xml` setzt oder
   ein Update-Skript braucht.
6. **Darstellung:** Bausteine der Armory (`lootAndOrderArmory__panel`), Regeln im Roster-Paket. Eine neue Stilversion ist nach den
   Entwürfen nicht nötig (Stil 1.1.8).
7. **Löschung:** mit dem Charakter, nach 30 Tagen ohne Bestätigung durch Blizzard, Monatsstände nach E7.

**Last:** kein zusätzlicher laufender Abruf bei Blizzard.

**Monatsgrenze:** Die Werte kommen erst mit dem Abruf nach dem Spielen. Wer über Mitternacht am Monatsende spielt, zählt mit diesem
Abend im neuen Monat.

**Januar:** Vollständig zählt der Januar nur, wenn 0.29.0 vor dem Jahreswechsel auf der Zielseite läuft. Dafür wird kein Test gekürzt;
sonst zählt der Januar ab dem Tag der Installation, und das steht so auf der Seite.

## 6. Datenschutz

- Neu gespeichert werden Spielstatistiken je Charakter. Vorschlag für den Battle.net-Abschnitt, nach dem Satz zu Quests und Endgegnern:
  „Ebenfalls nur Mitgliedern zeigen wir ausgewählte Spielstatistiken Ihrer Charaktere, zum Beispiel besiegte Kreaturen, abgeschlossene
  Quests oder geangelte Fische, auch als Monatswerte. Die Nennung in den Bestwerten können Sie unter „Meine Charaktere“ abschalten. Tode
  zeigen wir nur als Summe der Gilde. Monatswerte löschen wir nach Ablauf des Folgemonats.“ Einfügen erst mit eigener Freigabe.
- Wie bei 0.28.0 erscheinen auch Charaktere ohne Benutzerkonto (5 von 7). Für sie gibt es weder eine Einwilligung beim Verknüpfen noch
  den Schalter aus E8. Das ist ein Hinweis, keine Rechtsberatung.

## 7. Tests

1. Chronik: ein Sieg, mehrere Siege im ersten Eintrag („bis“), steigende Anzahl, mehrere Charaktere am selben Tag, ausgetretener und
   gelöschter Charakter, kein Sieg.
2. Ruhmeshalle: Monatswechsel, Jahreswechsel, Beginn mitten im Monat, neuer Charakter, fehlender Wert, sinkender Wert, Gleichstand,
   Schalter aus E8, Tode nirgends mit Namen (geprüft im HTML).
3. Datenbank mit API-Attrappe: Login unverändert, neuer Login, 404, Fehler, Drosselung; Siege nach dem Zurücksetzen nicht doppelt.
4. Rechte: alle vier Seiten als Gast, Registrierter, Gildenmitglied und Administrator; Weiterleitung der alten Adresse; Export.
5. Browser bei 390, 768, 1024 und 1440 px, im Core-Stil und im Stil „Loot & Order“: Überbreite, Skriptfehler, Tastatur, Kontrast, axe,
   aktiver Reiter sichtbar.
6. Update 0.28.1 → 0.29.0, Neuinstallation und Deinstallation lokal; alle 30 bestehenden Prüfgruppen.

## 8. Ablauf

1. Freigabe dieses Plans mit E1 bis E8.
2. Bau in getrennten Commits (Speichern, Auswertung, Reiter und Überblick, Chronik, Ruhmeshalle, Schalter und Export), lokale Tests.
3. Je mit eigener Freigabe: Testinstanz und Abnahme, PR und Veröffentlichung, Datenschutztext, Zielseite. Gruppenrechte ändern sich nicht.

## 9. Risiken

| Risiko | Umgang |
|---|---|
| Ein Charakter prägt Chronik und Bestwerte | Gildensummen und Monatswerte vorn; die Verteilung bessert sich erst mit mehr aktiven Charakteren |
| Mitglieder empfinden Bestwerte als Vergleich | nur Spitzenwert statt Rangliste, Schalter (E8), Tode ohne Namen (E6) |
| Kaum Leser, solange wenige Mitglieder ein Konto haben | unverändert; das Paket kann das nicht lösen |
| Die Forever-API ist nicht dokumentiert, IDs oder Felder können sich ändern | Prüfung der Antwortform; fehlt ein Wert, bleibt der letzte Stand |

## 10. Abweichungen beim Bau (2026-12-28)

| Plan | Gebaut | Grund |
|---|---|---|
| §5.1 Tabelle mit Anfangs- und Endstand je Monat | `lootandorder_character_statistic_gain` mit dem Zuwachs je Monat | Der Zuwachs genügt für die Anzeige; „Beginn“ steht einmal für alle in der Registry (`statisticsSince`) |
| §5.2 sinkender Wert: Monatswert mindestens 0 | Ein niedrigerer Wert als der gespeicherte ändert nichts | Sonst zählte derselbe Zuwachs nach einem Ausreißer doppelt |
| §5.3 gemerkten Login der Siege zurücksetzen | eigener Merker `statisticLogin` | gleiche Zahl an Abrufen (einmalig einer je Charakter), die Siege bleiben unberührt |
| §5.5 Boxen offen: `box.xml` oder Skript | Update-Skript, einmalig | `box.xml` ändert vorhandene Boxen beim Update nicht; eigene Anordnungen des Administrators werden übernommen |
| Chronik: weitere Charaktere | „Außerdem: …“ statt „danach auch“ | Bei „bis“ ist nicht belegt, wer zuerst gesiegt hat |
| – | Knopf zum vorigen Monat in der Ruhmeshalle | Er bleibt nach E7 gespeichert und wäre sonst nur am Monatsanfang zu sehen |
| – | „bis“ auch, wenn nur ein anderer Charakter mehrere Siege im ersten Eintrag hat | Er könnte vor dem ersten belegten Tag gesiegt haben |
| Planbilder: Zahlen rot in der Zierschrift | dunkle Grundschrift | Versehen, bei der Rückfrage des Inhabers aufgefallen, in 0.29.1 behoben |
| Aussehen der Ideen vom 2026-12-27 (Karten, Trophäenbilder, Banner) | schlichte Tafeln | Im Plan neu gezeichnet, ohne den Inhaber darauf hinzuweisen; in 0.29.1 nachgeholt |
