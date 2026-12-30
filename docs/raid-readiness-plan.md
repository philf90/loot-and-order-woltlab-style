# Raid-Bereitschaft: Einstimmung und Ausrüstung

Status: **freigegeben am 2026-12-30 („Plan freigegeben mit deinen Empfehlungen, baue Roster 0.39.0“); es gilt die Spalte „Empfehlung“.** Auftrag: „Jetzt ist noch die Raid Bereitschaft offen. Erarbeite einen detaillierten Plan als Artefakt dafür.“ (2026-12-30). Die gerenderten Entwürfe stehen im privaten Artefakt „Plan Raid-Bereitschaft“.

## Entscheidungen

| Nr. | Frage | Empfehlung | Alternative |
|---|---|---|---|
| E1 | Was zuerst? | zwei Etappen: Gildenhalle und Armory (Roster 0.39.0), danach Raid-Termine (Raid-Anmeldung 0.5.0), sobald der erste Charakter Stufe 55 hat | beides sofort, Termine nur mit nachgebauten Daten geprüft |
| E2 | Wer sieht die Einstimmung? | Gildenmitglieder mit `canViewGuildHall` | nur Raidleitung und Besitzer |
| E3 | Wer sieht Hinweise zur Ausrüstung? | Besitzer und Raidleitung (`canManageRaidRoster`, im Termin auch der Raidleiter) | alle Gildenmitglieder |
| E4 | Ab welcher Stufe? | 55 | 60 |
| E5 | Welche Plätze müssen verzaubert sein? | Brust, Beine, Hände, Füße, Handgelenke, Umhang, Waffe; mit Schild acht | auch Kopf, Schultern, Hals, Distanzwaffe |
| E6 | Wann „Reparieren“? | unter 50 % im Schnitt oder ein Teil bei 0 | unter 75 % |
| E7 | Feuerresistenz | nur die Zahl, kein Soll (kein Mindestwert belegt) | Wunschwert je Raid-Vorlage |
| E8 | Sperrt fehlende Einstimmung? | nein, nur Hinweis (wie E24 der Buffs) | Zusage bei Onyxias Hort nur mit Einstimmung |
| E9 | Abschalten | mit dem vorhandenen Quest-Schalter; löscht den Fortschritt, Raidleitung sieht „keine Angabe“ | eigener Schalter |

## Befunde (2026-12-30, sieben Charaktere, nur gelesen)

- `/quests/completed`: 7 von 7 HTTP 200, 8 bis 122 KB (834 Quests bei Stufe 53). Kein Charakter hat einen Schritt der Einstimmung erledigt.
- `/equipment`: 83 Gegenstände, `level` (Itemlevel) bei keinem. `durability` bei 58, dauerhafte Verzauberungen (`enchantment_slot.type` = `PERMANENT`) bei fünf Charakteren, bei zweien keine. Zweihandwaffen sind an `inventory_type` = `TWOHWEAPON` erkennbar.
- `/statistics`: `fire_resistance` und die übrigen Resistenzen vorhanden. `/encounters/raids`: bei allen sieben ohne Einträge.
- Tascheninhalt (Tränke, mitgeführtes Amulett) liefert die API nicht. Stand ist das letzte Ausloggen.
- Verzauberkunst (`profession/333/skill-tier/2940`): Kategorien für Armschienen, Brust, Umhang, Waffen, Stiefel, Schild, Handschuhe, Schildhand und Amulett. Rüstungssets gelten für Brust, Beine, Hände und Füße, Arkana für Kopf oder Beine (Texte der Gegenstände 252487, 18329, 11642).
- Kalender auf Test- und Zielseite: keine Termine. Höchster Charakter: Stufe 53.

## Einstimmung für Onyxias Hort

Reihenfolge: 98325, 4903, 4941, 4974 (oder 85883), 6566, 6567, 6568, 6569, 6570, 6582 bis 6584 beliebig, 6585, 6601, 6602 (Belohnung: Drachenfeueramulett 16309).

- Blizzard nennt eine Voraussetzung nur bei 6585 (6582, 6583 und 6584). Übrige Reihenfolge und Mindeststufe 55: ForeverDB.net; dessen Classic-Daten (CMaNGOS) nennen für 14 der 15 Quests dieselbe Stufe, 98325 fehlt dort.
- Eingestimmt: 6602 erledigt oder 16309 angelegt. Ist ein späterer Schritt erledigt, gelten die früheren als erledigt.

## Umsetzung

1. **Roster 0.39.0:** `/quests/completed` nur für Gildencharaktere ab Stufe 55 nach neuem Login, bis 6602 erledigt ist; gespeichert werden nur Nummern der Einstimmung. `ArmoryData` um dauerhafte Verzauberung, Haltbarkeit als Zahlen und Zweihandwaffe
   ergänzen. Reiter „Raid“, Kachel im Überblick, Block „Raid-Vorbereitung“ nach dem Ruf. Quest-Schalter, Datenexport, Löschung nach 30 Tagen ohne Bestätigung.
2. **Raid-Anmeldung 0.5.0:** Feld „Einstimmung nötig“ in der Vorlage, Bereitschaft über dem Raid-Roster, Kennzeichen je Anmeldung, eigener Charakter im Termin und im Dialog.
3. Prüfen: 390 bis 1920 px, Tastatur, Kontrast, Gast, Mitglied, Besitzer, Raidleitung, Update, Deinstallation, alle Prüfgruppen; Stil 1.1.12 nur bei neuen Farben.

## Datenschutz

Vorschlag nach dem Satz zum Ruf: „Ab Stufe 55 speichern wir außerdem, welche Quests der Einstimmung für Schlachtzüge Ihre Charaktere abgeschlossen haben, und zeigen dies Mitgliedern der Gilde. Hinweise zur Ausrüstung sehen nur Sie selbst und die
Raidleitung. Den Questfortschritt können Sie unter „Meine Charaktere“ abschalten; gespeicherte Werte löschen wir dann.“ Am 2026-12-30 mit eigener Freigabe auf der Zielseite eingefügt, dazu die englische Fassung. Haltbarkeit und Verzauberungen stehen schon heute für Gäste in den Tooltips der Armory.

## Offen

- Kein Charakter hat die Questreihe begonnen; bis dahin nur nachgebaute Antworten.
- Ob 98325 Pflicht ist und ob das Relikt bei allen Klassen im Platz `RANGED` liegt, ist nicht belegt.
- Zugang zu den hinteren Bossen der Tiefengrabhügel (Quest 97252, Brosche 277136) ist nicht enthalten: Ob die Brosche allein die Tür öffnet, ist nicht belegt.
