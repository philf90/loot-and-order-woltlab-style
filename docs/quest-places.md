# Beginn und Abgabe der Quests: Orte und Quellen

Stand: **2026-12-29**, Roster 0.34.1. Gespeichert in `packages/roster/files/lib/system/lootandorder/QuestPlaces.class.php`; angezeigt im Quest-Tooltip. Blizzards Schnittstelle nennt keine Questgeber und
keine Orte (`docs/blizzard-api-forever.md` §16), deshalb sind die Angaben von Hand gepflegt. Enthalten sind die 25 Quests der Guides (0.34.0) und die 23 der „Quest-Gefährten“ auf der Testinstanz (0.34.1), je Ort mit Quelle. Neue Quests in den Quest-Gefährten bekommen Orte erst mit einer neuen Version. Was nicht belegt ist oder widersprüchlich bleibt, fehlt im
Tooltip. **Keiner der Punkte ist im Spiel geprüft.**

**Ändern oder ergänzen:** Klasse und diese Tabelle anpassen, Version erhöhen. `tests/roster/quest-places-test.php` prüft, dass jede in den Guides verlinkte Quest enthalten oder dort als unbelegt genannt ist und dass die 23 Quests der Quest-Gefährten Beginn und Abgabe haben.

## Personen der Guides

| Name im Tooltip (englisch) | Ort | Quelle | Abweichung |
|---|---|---|---|
| Kriegsherr Goretooth (Warlord Goretooth) | Ödland 5,8 / 47,6 (Kargath) | Method | Warcraft Tavern: 5,8 / 47,4 |
| Thrall | Orgrimmar 32,0 / 37,8 | Method, Warcraft Tavern | – |
| Rexxar | Desolace, läuft umher | Questtext von 6567 | – |
| Myranda die Vettel (Myranda the Hag) | Westliche Pestländer 50,8 / 77,8 | Method, Warcraft Tavern | – |
| Aschenschwinge (Emberstrife) | Marschen von Dustwallow 55,0 / 84,0 | Method | Warcraft Tavern: 56,2 / 86,4 |
| Thera Duskwhisper | Winterspring 52,9 / 40,4 | Method (52,89 / 40,38), wow.gg | – |

## Quests der Guides

| Quest | Beginn | Abgabe |
|---|---|---|
| 79007 | Ausgebrannte Überreste, Brachland 46,1 / 74,3 | Festgenagelte Planke, Westfall 37,1 / 50,1 |
| 79008 | Ausgebrannte Überreste, Westfall 37,1 / 50,1 | Festgenagelte Planke, Brachland 46,1 / 74,3 |
| 79192 | Festgenagelte Planke, Westfall 37,1 / 50,1 (Horde), Brachland 46,1 / 74,3 (Allianz) | Taschenmüll, Steinkrallengebirge 40,6 / 52,4 |
| 79980 | Taschenmüll, Steinkrallengebirge 40,6 / 52,4 | Erdhaufen, Steinkrallengebirge 39,6 / 49,8 |
| 79974 | Erdhaufen, Steinkrallengebirge 39,6 / 49,8 | Geschnitzte Figur, Loch Modan 49,4 / 12,9 |
| 79975 | Geschnitzte Figur, Loch Modan 49,4 / 12,9 | Kuriertasche, Vorgebirge von Hillsbrad 87,3 / 49,6 |
| 79976 | Kuriertasche, Vorgebirge von Hillsbrad 87,3 / 49,6 | Hastig eingerollter Beutel, ebenda |
| 80001 | Erloschene Feuerstelle, Steinkrallengebirge 40,6 / 52,4 | ebenda |
| 98325 | **nicht angezeigt**, Quellen widersprechen sich | Goretooth |
| 4903 | Goretooth | Goretooth |
| 4941 | Goretooth | Thrall (vorher Eitrigg) |
| 4974, 6566 | Thrall | Thrall |
| 6567 | Thrall | Rexxar |
| 6568 | Rexxar | Myranda |
| 6569 | Myranda | Myranda |
| 6570 | Myranda | Aschenschwinge |
| 6582–6585 | Aschenschwinge | Aschenschwinge |
| 6601 | Aschenschwinge | Rexxar |
| 6602 | Rexxar | Rexxar |
| 96266 | Thera Duskwhisper | Thera Duskwhisper |
| 97252 | **nicht angezeigt**, nicht belegt | **nicht angezeigt**, nicht belegt |

- **Schlafsack (79007 bis 80001):** Orte aus den Quellen des Guides, Method und Warcraft Tavern.
- **98325:** Method beschreibt eine Hinführquest, die zu Goretooth schickt; games.gg lässt sie bei ihm annehmen. Angezeigt wird nur die Abgabe.
- **96266:** wow.gg nennt die Quest „from Thera Duskwhisper“, Method nennt sie als Abgabe.
- **97252:** Keine der gelesenen Seiten (wow.gg, Method, skycoach.gg) beschreibt diese Quest.

## Quest-Gefährten (0.34.1)

Koordinaten aus der WoW-Forever-Datenbank von Out of Games (outof.games, je Quest eine Seite mit „Starts at“ und „Ends at“). Zugeordnet nach Questnummer; Erfahrung und Geld stimmen bei 22 der 23 mit der
Anzeige der Testinstanz überein, bei 3446 fehlt dort nur das Geld. Gegengeprüft mit Rankedboost (RB), Warcraft Tavern (WT) und metabot.gg (MB, nennt seine Punkte selbst „Classic data“). Die Seiten
können dieselbe Datengrundlage haben; Übereinstimmung ist deshalb kein Beweis.

| Quest | Beginn und Abgabe | Gegenprobe |
|---|---|---|
| 5723 | Rahauro, Thunder Bluff 70,1 / 29,5 | RB, MB gleich |
| 5722 | Beginn Rahauro; Abgabe Maur Grimmtotem, Ragefireabgrund | RB, WT gleich |
| 5761 | Neeru Fireblade, Orgrimmar 49,5 / 50,6 | RB gleich |
| 765 | Morin Cloudstalker, Mulgore, **läuft umher** | Datenbanken nennen verschiedene Punkte: 54,8 / 64,3 und MB 50,3 / 62,9; ein Guide: „wanders a bit along the road“ |
| 773 | Beginn Seer Wiserunner, Mulgore 34,3 / 43,3; Abgabe Vorfahrengeist, Mulgore 58,3 / 30,7 | MB gleich |
| 99080 | Baine Bloodhoof, Mulgore 46,7 / 63,4 | MB gleich |
| 846 | Gann Stonespire, Brachland, **läuft umher** | Datenbank 45,9 / 77,0; Warcraft Wiki: „wandering on the road west of Bael Modan“ |
| 870 | Tonga Runetotem, Brachland 52,3 / 31,9 | MB gleich; Questtext von 886: „in Crossroads“ |
| 1131 | Melor Stonehoof, Thunder Bluff 61,5 / 80,9 | RB 61,3 / 80,5 |
| 914 | Nara Wildmane, Thunder Bluff 75,7 / 31,6 | RB 75,6 / 31,6; WT 75,7 / 31,0 |
| 962 | Apothekerin Zamah, Thunder Bluff 22,8 / 20,9 | RB 22,8 / 20,9 und 23,1 / 21,0 |
| 1486, 1487 | Nalpak, Ebru, beide Brachland 46,0 / 35,7 | RB, MB gleich |
| 1491 | Mebok Mizzyrix, Brachland 62,4 / 37,6 | RB, MB gleich |
| 1446 | Verbannter der Atal'ai, Hinterland 33,8 / 75,2 | RB 33,7 / 75,2 |
| 3446 | Beginn Marvon Rivetseeker, Tanaris 52,7 / 45,9; Abgabe Altar von Hakkar, Versunkener Tempel | RB 52,8 / 46; WT Abgabe gleich |
| 3447 | Beginn Marvon Rivetseeker; Abgabe Idol of Hakkar, Versunkener Tempel | WT gleich (Beschreibung; dessen Tabelle nennt als Beginn den Altar) |
| 6563 | Je'neu Sancrea, Ashenvale 11,6 / 34,3 | MB gleich |
| 2936 | Meister Gadrin, Durotar 56,0 / 74,7 | MB 55,9 / 74,7; WT Person und Zone |
| 95697 | Borstan, Orgrimmar 57,2 / 53,3 | WT 57,3 / 53,3; RB 57,5 / 53,6 |
| 96986 | Melisara, Vorgebirge von Hillsbrad 62,6 / 20,7 | WT 62,6 / 20,6; RB 62,5 / 20,6 |
| 96988 | Doctor Martin Felben, Undercity 46,6 / 74,1 | WT 46,4 / 74,3; RB 46,7 / 74,7 |
| 99187 | Ritter der Trauer, Tirisfal 17,6 / 67,6 | **Koordinaten nur aus einer Quelle**; Destructoid bestätigt Person und Zone |

Bei Abgaben in einem Dungeon steht nur dessen Name, ohne Koordinaten. Gleichnamige Quests (3446, 3447, 1446 gibt es ein zweites Mal als Schlachtzug, 846 als Teil 2 und 3) sind über Text und Belohnung zugeordnet.

**Abweichungen dieser Datenbank bei den Quests der Guides**, dort noch nicht übernommen: Aschenschwinge 56,7 / 87,7 (Tooltip 55,0 / 84,0), Goretooth auch als Beginn von 98325, Rexxar 55,3 / 68,5, die Kuriertasche
im Arathihochland 22,5 / 24,1 (Tooltip: Vorgebirge von Hillsbrad 87,3 / 49,6). Die übrigen weichen höchstens 0,7 ab. Zu 97252 nennt auch sie keinen Ort.

## Namen

- **Zonen** wie in Blizzards Verzeichnis der Quests, weil derselbe Tooltip darüber das Gebiet nennt: „Vorgebirge von Hillsbrad“, „Marschen von Dustwallow“, „Winterspring“. Die Guides schreiben Vorgebirge des
  Hügellands, Düstermarschen und Winterquell. Welche Namen die Karte im Spiel zeigt, ist nicht geprüft.
- **Personen** wie in Blizzards deutschen Questtexten (4903, 6568, 6570). Für Thera Duskwhisper gibt es dort keine deutsche Form. Für 0.34.1 aus Titeln und Texten: Maur Grimmtotem (5722), Vorfahrengeist (773), Meister Gadrin (2935), Apothekerin Zamah (853), Verbannter der Atal'ai (1429), Ritter der Trauer (93030). Seer Wiserunner und Doctor Martin Felben kommen dort nicht vor und bleiben englisch.
- **Gegenstände in der Welt:** deutsche Namen aus deutschsprachigen Guides, im Spiel nicht geprüft; „Erloschene Feuerstelle“ aus dem Questtext von 80001; „Altar von Hakkar“ aus einem deutschen Guide (conquestcapped.com), für „Idol of Hakkar“ keine deutsche Form gefunden.
