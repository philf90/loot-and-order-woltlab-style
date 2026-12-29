# Beginn und Abgabe der Quests: Orte und Quellen

Stand: **2026-12-29**, Roster 0.34.0. Gespeichert in `packages/roster/files/lib/system/lootandorder/QuestPlaces.class.php`; angezeigt im Quest-Tooltip. Blizzards Schnittstelle nennt keine Questgeber und
keine Orte (`docs/blizzard-api-forever.md` §16), deshalb sind die Angaben von Hand gepflegt. Nur die 25 Quests der Guides, je Ort mit Quelle. Was nicht belegt ist oder widersprüchlich bleibt, fehlt im
Tooltip. **Keiner der Punkte ist im Spiel geprüft.**

**Ändern oder ergänzen:** Klasse und diese Tabelle anpassen, Version erhöhen. `tests/roster/quest-places-test.php` prüft, dass jede in den Guides verlinkte Quest enthalten oder dort als unbelegt genannt ist.

## Personen

| Name im Tooltip (englisch) | Ort | Quelle | Abweichung |
|---|---|---|---|
| Kriegsherr Goretooth (Warlord Goretooth) | Ödland 5,8 / 47,6 (Kargath) | Method | Warcraft Tavern: 5,8 / 47,4 |
| Thrall | Orgrimmar 32,0 / 37,8 | Method, Warcraft Tavern | – |
| Rexxar | Desolace, läuft umher | Questtext von 6567 | – |
| Myranda die Vettel (Myranda the Hag) | Westliche Pestländer 50,8 / 77,8 | Method, Warcraft Tavern | – |
| Aschenschwinge (Emberstrife) | Marschen von Dustwallow 55,0 / 84,0 | Method | Warcraft Tavern: 56,2 / 86,4 |
| Thera Duskwhisper | Winterspring 52,9 / 40,4 | Method (52,89 / 40,38), wow.gg | – |

## Quests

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

## Namen

- **Zonen** wie in Blizzards Verzeichnis der Quests, weil derselbe Tooltip darüber das Gebiet nennt: „Vorgebirge von Hillsbrad“, „Marschen von Dustwallow“, „Winterspring“. Die Guides schreiben Vorgebirge des
  Hügellands, Düstermarschen und Winterquell. Welche Namen die Karte im Spiel zeigt, ist nicht geprüft.
- **Personen** wie in Blizzards deutschen Questtexten (4903, 6568, 6570). Für Thera Duskwhisper gibt es dort keine deutsche Form.
- **Gegenstände in der Welt:** deutsche Namen aus deutschsprachigen Guides, im Spiel nicht geprüft; „Erloschene Feuerstelle“ aus dem Questtext von 80001.
