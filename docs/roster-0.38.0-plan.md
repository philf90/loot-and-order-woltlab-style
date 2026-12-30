# Roster 0.38.0: Ruf je Charakter auf der Armory-Seite

Status: **freigegeben am 2026-12-30 („Ja und ja“ auf die Frage nach der Freigabe mit den Empfehlungen).** Bei E1 bis E5 gilt die Spalte „Empfehlung“. Auftrag: „Der Gilden Ruf macht je Charakter auf dessen Armory Seite Sinn.“ und „Ja und ja“ auf die Frage nach diesem Plan (2026-12-30). Keine Übersicht für die Gilde.
Die Entwürfe stehen im privaten Artefakt „Plan Roster 0.38.0“.

## Entscheidungen

| Nr. | Frage | Empfehlung | Alternative |
|---|---|---|---|
| E1 | Wer sieht den Ruf? | Gildenmitglieder mit `canViewGuildHall`; Gäste sehen die Armory wie heute | alle, die die Armory sehen |
| E2 | Welche Fraktionen? | alle mit Ruf, in Gruppen; Neutral mit 0 Punkten entfällt | feste Auswahl |
| E3 | Platz | unten nach den Berufen, am Handy nur „Horde“ offen | am Handy alles offen (rund 1 300 statt 540 px) |
| E4 | Balkenfarbe | nach Rufstufe: grün ab Freundlich, ocker Neutral, rot darunter; Stufe steht immer als Text dabei | einheitlich rot wie bei den Berufen |
| E5 | Abschalten | je Charakter unter „Meine Charaktere“, Vorgabe sichtbar; Abschalten löscht die Werte und beendet den Abruf | nur ausblenden |

## Befunde (Blizzard-API 2026-12-30, sieben Charaktere, nur gelesen)

- `/profile/wow/character/{slug}/reputations`: 7 von 7 HTTP 200, 1,5 bis 4,4 KB. Je Eintrag `faction.id`, `faction.name` und `standing` mit `raw`, `value`, `max`, `tier`, `name`, auf Deutsch (Ortsnamen bleiben englisch).
- 66 Einträge bei 19 Fraktionen: 33 Neutral, 21 Freundlich, 9 Wohlwollend, 2 Hasserfüllt, 1 Respektvoll. Stufe 53: 17 Fraktionen, Stufe 10 und 11: je 5. Zwei Einträge stehen auf Neutral mit 0 Punkten.
- `reputation-tiers/0`: acht Stufen, Grenzen −42 000, −6 000, −3 000, 0, 3 000, 9 000, 21 000, 42 000 bis 43 000. Feindselig, Unfreundlich und Ehrfürchtig kommen in der Gilde nicht vor.
- `reputation-faction/index`: 56 Einträge, davon 5 Überschriften (`is_header`) und einer ohne Namen (2807); alle 56 Detailseiten HTTP 200. Gruppen: Horde 68, 76, 81, 530; Steamwheedle-Kartell 21, 369, 470, 577, 2827; Streitkräfte der
  Horde 510, 729, 889, 2798.
- Vergleich mit dem 2026-12-27: drei Charaktere mit neuem Login, bei einem änderte sich der Ruf; bei den vier ohne neuen Login gleich.
- Die Armory-Seite ist auf der Zielseite für Gäste lesbar (HTTP 200).
- Kontrast der Balken zum Pergament rgb(220, 186, 141): grün `#3d6b1f` 3,45, ocker `#87600c` 3,09, rot `#8d1212` 5,14.

## Umsetzung

1. `ACTIVITY_RESOURCES` um `reputations` erweitern; `ActivityData::reputations()` prüft die Antwort und lässt Einträge ohne Namen weg; eigener Login wie bei den Statistikwerten, damit der Ruf nach dem Update einmal geholt wird. Neue Tabelle je
   Charakter und Fraktion. Nur Charaktere der Gilde.
2. Block in `lootAndOrderCharacter.tpl` nach den Berufen, nicht im Bewerbungspaket. Gruppen fest hinterlegt, Unbekanntes unter „Weitere Fraktionen“, unter Neutral „Verfeindet“; in der Gruppe höchster Ruf zuerst. Farben für das Pergament im Stil (1.1.11).
3. Schalter `hideReputation` in „Charakter bearbeiten“, Datenexport, Löschung nach 30 Tagen ohne Bestätigung und beim Abschalten.
4. Prüfen: 390 bis 1920 px, Tastatur, Kontrast, Gast, Mitglied ohne Recht, Mitglied, alle acht Stufen mit nachgebauten Antworten, Update, Deinstallation, alle Prüfgruppen.

## Datenschutz

Vorschlag für den Battle.net-Abschnitt nach dem Satz zu den Monatswerten: „Den Ruf Ihrer Charaktere bei den Fraktionen des Spiels zeigen wir ebenfalls nur Mitgliedern der Gilde. Sie können diese Anzeige unter „Meine Charaktere“ abschalten;
gespeicherte Werte löschen wir dann.“ Eingefügt am 2026-12-30 auf der Zielseite (Freigabe „Ja, Satz einfügen und danach beide auf lootandorder.de installieren“), mit englischer Fassung. Charaktere ohne Benutzerkonto haben den Schalter nicht (wie bei 0.28.0); das ist ein Hinweis, keine Rechtsberatung.

## Nicht enthalten

Übersicht für die Gilde, Verlauf über die Zeit, Belohnungen je Rufstufe.

## Abweichungen beim Bau

- Ocker `#7d580a` statt `#87600c`: Der Entwurf lag mit 3,09 nur knapp über 3 : 1, dunklere Stellen des Pergaments hätten ihn unterschritten. Rot ist das vorhandene Dunkelrot des Stils (`$lo-red-dark`, `#7a110d`) statt `#8d1212`.
- Die Punkte stehen in normaler statt gedämpfter Schriftfarbe: Im Core-Stil hätte sie nur 4,44 : 1.
- Block als eigenes Template `__lootAndOrderArmoryReputation.tpl` in den gemeinsamen Armory-Bereichen; das Bewerbungspaket übergibt keinen Ruf und zeigt deshalb keinen Block.
- Ab Ehrfürchtig entfällt die Zahl, der Balken ist voll: Es gibt keine nächste Stufe, und der Höchstwert von Blizzard ist dort nicht belegt.
