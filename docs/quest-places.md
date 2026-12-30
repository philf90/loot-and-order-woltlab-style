# Beginn und Abgabe der Quests: Orte und Quellen

Stand: **2026-12-29**, Roster 0.35.1. Blizzards Schnittstelle nennt keine Questgeber und keine Orte (`docs/blizzard-api-forever.md` §16). Der Quest-Tooltip nimmt sie deshalb aus zwei Quellen:

1. **Selbsttätig (ab 0.35.0):** `QuestPlaceRefresh` lädt einmal am Tag Beginn und Abgabe **aller** Quests aus Blizzards Verzeichnis aus den Datendateien von ForeverDB.net. Eine neu verlinkte oder neu
   angenommene Quest hat ihre Orte damit sofort, sofern ForeverDB sie kennt.
2. **Von Hand (0.34.0, 0.34.1):** 47 Quests in `QuestPlaces`, unten mit Quellen. **Seit 0.35.1 haben die geladenen Orte Vorrang** (Inhaber 2026-12-29: „Ist die Umsetzung mit ForeverDB an allen Stellen erfolgt …?“). Die Liste
   ergänzt nur noch, was ForeverDB nicht nennt, und muss für neue Quests nicht wachsen:
   - deutsche Namen von Personen und Gegenständen in der Welt, „läuft umher“ statt eines Punkts, Name des Dungeons
   - fehlende Seiten: Beginn von 80001, Abgabe von 96266
   - 79192: Beginn je Fraktion verschieden, ForeverDB nennt nur den der Allianz
   - Kuriertasche und Beutel (79975, 79976): Der Schlafsack-Guide erklärt sie auf der Karte des Vorgebirges, ForeverDB nennt denselben Ort auf der des Arathihochlands
   - alle 47 Quests, wenn der Abruf abgeschaltet ist oder noch nie gelaufen ist

Jeder Tooltip mit Orten nennt seit 0.35.1 die Herkunft: „Ortsdaten von ForeverDB.net“ mit Link, dahinter „Beginn von Hand ergänzt“, „Abgabe von Hand ergänzt“ oder „Beginn und Abgabe von Hand ergänzt“, wenn die Liste
beteiligt ist; sonst „Ortsdaten von Hand gepflegt“ (nur 79976). 82 der 94 Angaben der Liste nennt ForeverDB genauso; anders sind außer den obigen Fällen jetzt: Abgabe von 79007 und 79008 bei den Ausgebrannten Überresten
statt der Planke daneben, Beginn von 4903 durch den Gegenstand „Warlord Goretooth's Command“ (Forever-Client und Classic übereinstimmend; Spieler nahmen sie bei 3,9 / 47,4 im Ödland an, in Kargath) statt bei Goretooth.

**Wo Quests erscheinen:** Tooltip mit Orten bei Questlinks in Beiträgen und Artikeln und auf dem Reiter „Quest-Gefährten“; ohne Orte im Dialog „Quest einfügen“ (Name, Gebiet, Belohnung), auf der Übersicht der Gildenhalle und
in der Box „Quest-Gefährten“ (nur Anzahl). Armory, Raids und Bewerbungen zeigen keine Quests.

**Keiner der Punkte ist von uns im Spiel geprüft.** Was keine Quelle nennt, fehlt im Tooltip.

**Karten (ab 0.36.0):** Jeder Ort mit Koordinaten führt zur Karte von ForeverDB.net mit Markierung (`https://foreverdb.net/maps/<Karte>?pin=<x>,<y>,<Name>`), auch für Gäste. Mitglieder mit dem Recht „Kann Karten im Quest-Tooltip
sehen“ bekommen dazu Kartenausschnitte, sobald Karten hochgeladen sind (`docs/quest-map-plan.md`).

**Zielorte (ab 0.37.0):** nur auf der Karte der Gefährten, nicht im Tooltip. `qfSeen[quest].o` in `QuestForever` nennt je Ziel die Punkte, an denen Spieler es in Forever erfüllt haben. `QuestPlaceData::getGoals()` übernimmt sie
nur, wenn Beginn oder Abgabe bekannt ist, ohne Kontinentkarten und ohne Punkte im Abstand bis 1 um Beginn und Abgabe, je Ziel nur in der Zone mit eindeutig den meisten Punkten und höchstens 20. In den Dateien vom 2026-12-29 haben danach
1 776 von 6 828 Quests (26,0 %) einen Zielort. Es sind Standorte von Spielern, oft nur ein oder zwei je Quest, keine geprüften Fundorte.

## Selbsttätiger Abruf

| | |
|---|---|
| Quelle | `https://foreverdb.net/downloads/addon-manifest.json` und daraus `QuestForever`, `QuestQuestie`, `QuestClassic`, `QuestAtt` (zusammen 2 090 018 Byte am 2026-12-29) |
| Übertragen | nichts über Quests, Mitglieder oder Besucher; der Server der Website lädt nur diese fünf Adressen |
| Takt | einmal am Tag das Verzeichnis der Dateien (15 KB), die vier Dateien nur bei neuem Stand; außerdem, sobald Blizzards Verzeichnis eine Quest mehr oder weniger hat |
| Prüfung | nur Adressen dieses Pfads, keine Umleitung, Größe und SHA-256 je Datei, UTF-8, Aufbau jeder Zeile; höchstens 1 % unlesbare Zeilen je Tabelle; mindestens halb so viele Quests mit Ort wie zuvor |
| Fehler | HTTP 408, 429, 5xx: Pause nach `Retry-After`, sonst 1 Stunde; nicht erreichbar oder falsche Prüfsumme: 1 Stunde; alles andere: 1 Tag. Gespeicherte Orte bleiben immer stehen, der Grund steht in der ACP-Übersicht |
| Rangfolge | wie im Addon: von Spielern in Forever gesehen, Karte des Forever-Clients, QuestieDB, Classic (CMaNGOS), All The Things |
| Classic | Ist eine Person oder ein Ort nur für Classic belegt, steht „Stand Classic, für Forever nicht bestätigt“ dabei |
| Mehrere Orte | bis 3 % der Karte auseinander gelten als ein Ort; sonst „an mehreren Stellen“ oder „in mehreren Gebieten“. Weitere Personen stehen unter „auch: …“ (höchstens drei) |
| Unbrauchbar | Punkte auf der Karte eines ganzen Kontinents (1414, 1415) und auf Karten, die `QuestPlaces::ZONES` nicht kennt |
| Namen | Zonen aus `QuestPlaces::ZONES`, startende Gegenstände aus dem Verzeichnis der Gegenstände; Personen und Objekte englisch, soweit sie nicht unten stehen (Blizzard hat für Forever keine Namen von Personen, HTTP 404) |
| Abschalten | ACP → Einstellung „Beginn und Abgabe der Quests laden“; dann keine Abrufe mehr, und der Tooltip zeigt nur noch die 47 Quests von Hand |

**Lizenz:** Das Addon steht unter GPL-3.0 mit einer Zusatzbedingung (§ 7 b): Wer Daten daraus zeigt, auch auf einer Website, nennt „Data from ForeverDB.net“ mit Link. Deshalb steht unter jedem Tooltip mit geladenen
Orten „Ortsdaten von ForeverDB.net“ mit Link (bedienbar im Dialog, den Tippen, Klick und Tastatur öffnen) und dasselbe in der ACP-Übersicht. Die Daten liegen nur in der Datenbank der Website, weder in diesem Repo noch im
Paket; `scripts/build-roster.sh` bricht ab, wenn eine Lua-Datei hineingerät. Die Auswertung ist selbst geschrieben und enthält keinen Code des Addons. Das ist unsere Lesart der Lizenz, keine Rechtsberatung.

**Abdeckung am 2026-12-29** (Datenstand `2026-12-29.b313eee4`):

| Quests | mit Beginn und Abgabe |
|---|---|
| 99 offene der Charaktere (Stichprobe vom 2026-12-29) | 99, davon keine nur mit Classic-Angaben |
| 126 mit denen der Guides | 125; es fehlt die Abgabe von 97252 |
| 7 024 aus Blizzards Verzeichnis (mit Platzhaltern) | 5 367, dazu 121 mit nur einer Angabe |

**Grenzen:** ob eine Person umherläuft, nennen die Dateien nicht; Punkte „von Spielern gesehen“ sind der Standort des Spielers, also bis etwa 1 % neben der Person; bei Orten im Dungeon fehlt der Name des Dungeons;
neue Zonen brauchen eine neue Version. Ändert sich der Aufbau der Dateien, bleiben die Orte bis zu einer neuen Version auf dem alten Stand. ForeverDB warnt, dass seine Bot-Prüfung Hoster sperren kann;
die Server der Testinstanz und der Zielseite dürfen die Dateien laden (erste Abrufe am 2026-12-29 erfolgreich). Ausweg bei einer Sperre wäre die bezahlte Schnittstelle.

**Liste berichtigen:** Klasse und die Tabellen unten anpassen, Version erhöhen. `tests/roster/quest-places-test.php` prüft die Liste, `tests/roster/quest-place-refresh-test.php` den Abruf.

## Vergleich der Quellen (2026-12-29)

Frage des Inhabers: „Ist der Abruf bei Out of Games generell die beste und optimalste Möglichkeit … Welche automatischen Alternativen stehen zur Verfügung?“ Vor dem Bau war das nicht vollständig verglichen.
Ergebnis: Der frei lizenzierte Datenbestand von ForeverDB ist die bessere Quelle. Der Inhaber hat am selben Tag entschieden: „Ja, Roster 0.35.0 auf ForeverDB umstellen und lokal testen“.

| Weg | Befund | Bewertung |
|---|---|---|
| ForeverDB, Datendateien des Addons (`foreverdb.net/downloads/addon-manifest.json`) | GPL-3.0 mit Namensnennung; `LICENSE.txt` nennt Websites ausdrücklich, `robots.txt` verweist auf die Dateien. Vier Questdateien, zusammen 2 090 018 Byte, mit SHA-256; Datenstand vom Prüftag. Vereint Beobachtungen aus Forever, QuestieDB, All The Things und CMaNGOS und kennzeichnet sie | **gewählt** |
| Out of Games, einzelne Questseiten | keine Lizenz, Erlaubnis offen, HTML-Seiten, zwei Anfragen je Quest | zuerst gebaut (Commit `76b37e0`), dann ersetzt |
| ForeverDB, bezahlte Schnittstelle | ab 5,99 US-Dollar im Monat, 10 000 Anfragen am Tag, JSON, dokumentiert | Ausweg, falls der Server die Dateien nicht laden darf |
| QuestieDB, All The Things, CMaNGOS unmittelbar | GPL-3.0, MIT, GPL-3.0; bei ForeverDB schon zusammengeführt. CMaNGOS enthält nur Classic. Nicht selbst gelesen, Angaben aus `NOTICE.txt` von ForeverDB | kein Vorteil |
| Eigenes Addon der Gilde | technisch möglich, ForeverDB zeichnet so auf. Mitglieder müssten es installieren und Dateien hochladen; kennt nur, was die Gilde selbst gespielt hat | hoher Aufwand, lückenhaft |
| WarcraftMaps | nennt rund 5 780 Quests mit Koordinaten; `robots.txt` sperrt `/api/` bis auf zwei Pfade, keine Lizenz gefunden | nicht weiter geprüft |
| MetaBot, Wowhead und andere | nur Classic-Daten bzw. automatische Abrufe gesperrt | scheidet aus |
| Blizzard, Client-Dateien über wago.tools | Blizzard nennt weder Personen noch Orte; der Client kennt laut ForeverDB nur wenige Questgeber | scheidet aus |

Gemessen mit Datenstand `2026-12-29.b313eee4`:

- **Alle 6 855 Quests** aus Blizzards Verzeichnis mit Namen: 5 383 (79 %) mit Beginn und Abgabe, 4 489 (65 %) von Spielern in Forever gesehen.
- **Dieselbe Stichprobe von 147 Quests:** ForeverDB 112, Out of Games 121 mit beidem. Elf Quests kennt nur Out of Games vollständig, zwei nur ForeverDB.
- **Übereinstimmung:** 222 von 226 Personen oder Objekten gleich, 198 von 206 Punkten höchstens 1 Einheit auseinander.
- **47 Quests von Hand:** ForeverDB nennt zu 45 beides (es fehlen der Beginn von 80001 und die Abgabe von 96266).
- **Offene Punkte aus dem Spiel:** 98325 beginnt bei Goretooth (48 Spieler); Aschenschwinge steht bei 56,7 / 87,6 statt 55,0 / 84,0; 97252 beginnt laut All The Things bei Thera Duskwhisper, die Abgabe fehlt.

## Personen der Guides

| Name im Tooltip (englisch) | Ort | Quelle | Abweichung |
|---|---|---|---|
| Kriegsherr Goretooth (Warlord Goretooth) | Ödland 5,8 / 47,6 (Kargath) | Method | Warcraft Tavern: 5,8 / 47,4 |
| Thrall | Orgrimmar 32,0 / 37,8 | Method, Warcraft Tavern | – |
| Rexxar | Desolace, läuft umher | Questtext von 6567 | – |
| Myranda die Vettel (Myranda the Hag) | Westliche Pestländer 50,8 / 77,8 | Method, Warcraft Tavern | – |
| Aschenschwinge (Emberstrife) | Marschen von Dustwallow 56,2 / 86,4 (ab 0.35.1) | Warcraft Tavern | ForeverDB: 56,7 / 87,6, von 29 Spielern gesehen (Quest 6582), das zeigt der Tooltip; Method und bis 0.34.1: 55,0 / 84,0 |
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
| 98325 | nicht in der Liste, Quellen widersprechen sich; ab 0.35.0 lädt der Abruf Goretooth | Goretooth |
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
| 97252 | nicht in der Liste; ab 0.35.0 lädt der Abruf Thera Duskwhisper, Winterspring 52,9 / 40,4 | **nicht angezeigt**, nicht belegt |

- **Schlafsack (79007 bis 80001):** Orte aus den Quellen des Guides, Method und Warcraft Tavern.
- **98325:** Method beschreibt eine Hinführquest, die zu Goretooth schickt; games.gg lässt sie bei ihm annehmen. Bis 0.34.1 stand im Tooltip deshalb nur die Abgabe; ab 0.35.0 zeigt er Goretooth auch als Beginn, mit dem Hinweis auf die Quelle. Im Spiel zu prüfen.
- **96266:** wow.gg nennt die Quest „from Thera Duskwhisper“, Method nennt sie als Abgabe.
- **97252:** Keine der gelesenen Seiten (wow.gg, Method, skycoach.gg) beschreibt diese Quest. Ab 0.35.0 zeigt der Tooltip Thera Duskwhisper als Beginn (All The Things, über ForeverDB), die Abgabe fehlt.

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

**Berichtigt:** Aschenschwinge, Out of Games und ForeverDB nennen 56,7 / 87,7 bzw. 87,6 (Liste vorher 55,0 / 84,0). 0.35.0 enthielt den Wert von ForeverDB in der Liste, ohne die Quelle im Tooltip zu nennen;
0.35.1 behebt das: geladener Wert mit Quelle, in der Liste der von Warcraft Tavern.
**Nicht geändert:** die Kuriertasche. Beide Datenbanken nennen sie auf der Karte des Arathihochlands (22,5 / 24,1 bzw. 24,2), der Schlafsack-Guide ausdrücklich auf der des Vorgebirges (87,3 / 49,6). Sie hängt am
Thoradinswall an der Zonengrenze; umgerechnet liegen beide Punkte rund 75 Yards auseinander. Rexxar nennen sie an verschiedenen Orten (55,3 / 68,5 und 49,0 / 75,8), er läuft umher.

## Namen

- **Zonen** wie in Blizzards Verzeichnis der Quests, weil derselbe Tooltip darüber das Gebiet nennt: „Vorgebirge von Hillsbrad“, „Marschen von Dustwallow“, „Winterspring“. Die Guides schreiben Vorgebirge des
  Hügellands, Düstermarschen und Winterquell. Die Karte des Forever-Clients (1.60.1.71619, Tabelle `UiMap`, deutsch) zeigt dieselben Namen wie der Tooltip, außer „Das Brachland“, „Stormwind“ und „Insel Zephras“.
- **Personen** wie in Blizzards deutschen Questtexten (4903, 6568, 6570). Für Thera Duskwhisper gibt es dort keine deutsche Form. Für 0.34.1 aus Titeln und Texten: Maur Grimmtotem (5722), Vorfahrengeist (773), Meister Gadrin (2935), Apothekerin Zamah (853), Verbannter der Atal'ai (1429), Ritter der Trauer (93030). Seer Wiserunner und Doctor Martin Felben kommen dort nicht vor und bleiben englisch.
- **Gegenstände in der Welt:** deutsche Namen aus deutschsprachigen Guides, im Spiel nicht geprüft; „Erloschene Feuerstelle“ aus dem Questtext von 80001; „Altar von Hakkar“ aus einem deutschen Guide (conquestcapped.com), für „Idol of Hakkar“ keine deutsche Form gefunden.
