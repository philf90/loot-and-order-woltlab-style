# Roster 0.37.0: Karte der Gefährten und Karten im Schlafsack-Guide 

Status: **freigegeben am 2026-12-30 („Plan freigegeben mit deinen Empfehlungen, baue Roster 0.37.0“), als 0.37.2 abgenommen und auf der Zielseite** (`docs/roster-package.md`, „Versionshinweise 0.37.0“). Bei E1 bis E5 gilt die
Spalte „Empfehlung“. Auftrag für den Plan: „Ja, Plan für Roster 0.37.0 als Artefakt erstellen“ (E4 aus `docs/quest-map-plan.md`). Die Entwürfe stehen im privaten Artefakt „Plan Roster 0.37.0“;
Kartenbilder gehören nicht in dieses öffentliche Repo.

## Entscheidungen

| Nr. | Frage | Empfehlung | Alternative |
|---|---|---|---|
| E1 | Wo kommt die Karte bei den Quest-Gefährten hin? | eine große Karte oben auf dem Reiter mit Auswahl der Zone, Listen darunter unverändert | kleine Karten je Gebiet; Dungeon-Gebiete bräuchten mehrere |
| E2 | Auch Zielorte? | ja, soweit ForeverDB sie kennt; die Quests sind schon angenommen | nur Beginn und Abgabe |
| E3 | Was sehen Gäste an den Stationen? | das heutige gezeichnete Raster, Mitglieder die echte Karte | Karten für alle (weicht von E2 in 0.36.0 ab) |
| E4 | Umfang des Karten-Befehls (BBCode) | in jedem Beitrag und Artikel, ohne Knopf im Editor | zusätzlich ein Fenster „Karte einfügen“ |
| E5 | Abweichender Method-Punkt an Station 3 (54,6 / 52,4) | entfernen | stehen lassen |

## Befunde (Testinstanz 2026-12-30, ForeverDB 2026-12-29)

- **Zielorte:** `ns.qfSeen[quest].o` in `QuestForever` nennt je Ziel die Punkte, an denen Spieler es in Forever erfüllt haben. Die Datei lädt der tägliche Abruf schon. 1 730 von 6 828 Quests (25 %) haben danach einen
  brauchbaren Zielort. Regel der Zählung: ohne Kontinentkarten, ohne Punkte näher als 3 an Beginn oder Abgabe, nur die Zone mit eindeutig den meisten Punkten. Die Grenze 3 trifft auch Dungeons direkt neben dem Questgeber
  (1486, Höhlen des Wehklagens); beim Bau prüfen.
- **Reiter „Quest-Gefährten“:** 23 Quests in 13 Zonen; 18 mit Abgabeort, 10 mit Zielort, 3 nur mit Beginn (Abgabe im Dungeon). Alle 23 kommen damit auf eine Karte. Höchstens sechs Quests je Zone (Brachland).
- **Stationen:** Beobachtete Punkte weichen bei fünf Stationen höchstens 0,6 vom Guide ab. Station 3: 40,8 / 52,6, der Method-Punkt ist nicht gestützt. Station 6 steht auf der Nachbarkarte (`docs/quest-places.md`).
- **BBCode:** Der Inhalt eines eigenen BBCodes kommt als fertiges HTML an. Ob ein Medienbild darin im Artikel sauber gespeichert und ausgegeben wird, ist ungeprüft und als Erstes zu testen. Ausweg: Gäste sehen Koordinaten als Text mit Link.
- **Nicht geprüft:** Orte im Spiel. Zielpunkte sind Standorte von Spielern, oft nur einer oder zwei je Quest; bei Dungeons möglicherweise der Eingang.

## Abweichungen beim Bau

- **Grenze um Beginn und Abgabe 1 statt 3:** 3 strich auch Ziele direkt neben dem Questgeber (1486). Damit haben 1 776 statt 1 730 Quests einen Zielort, auf dem Reiter 11 statt 10 von 23 (auf der Testinstanz bestätigt).
- **Zielnummer auf einem gesehenen Punkt** (dem mit der kleinsten Abstandssumme), nicht auf dem Mittelwert; der läge zwischen zwei Gruppen auf einer Stelle, an der niemand war.
- **Text nennt die Zone** neben den Koordinaten, weil die Abgabe oft in einer anderen Zone liegt.
- **BBCode:** Medienbild als Inhalt wird sauber gespeichert und ausgegeben, der Ausweg war nicht nötig.

## Umsetzung

1. Zielorte in `QuestPlaceData` auswerten und mitspeichern; geänderter Aufbau, deshalb liest der Abruf die Dateien nach dem Update einmal neu ein.
2. Karte auf dem Reiter: Zone mit den meisten gemeinsamen Quests zuerst, Ziel rot, Abgabe gelb mit „?“, Beginn nur ohne beides; „Nur meine Quests“ filtert mit; nur das sichtbare Kartenbild lädt; ohne Kartenrecht wie bisher.
3. BBCode für Zone und Punkte; sein Inhalt erscheint ohne Karte oder Recht. Guide-Daten und Artikel anpassen.
4. Prüfen: 390 bis 1920 px, Tastatur, Kontrast, Rechte, Update, Deinstallation, alle Prüfgruppen.

Keine neuen Abrufadressen, Rechte oder Kartenbilder. Nicht enthalten: Reiserouten, frei verschiebbare Karte, Zielorte im Questtooltip.
