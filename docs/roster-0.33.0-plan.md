# Roster 0.33.0: Questlinks (Umfang, Befunde, Umsetzung)

Stand: **2026-12-29**. Freigabe des Inhabers: „Plan freigegeben mit deinen Empfehlungen, baue Roster 0.33.0“. Vorgabe: „Wichtig ist hier das es ausschließlich wow
Forever quests sind und sein dürfen“. Der Plan lag als Artefakt mit gerenderten Bildern vor; dieses Dokument hält Entscheidungen, Befunde und Abweichungen fest.

## 1. Entscheidungen

| Nr. | Frage | Entscheidung |
|---|---|---|
| E1 | Einfügen | eigener Knopf „Quest einfügen“ neben dem für Gegenstände; er setzt `[quest=NUMMER]Name[/quest]` |
| E2 | Umfang | alle Quests aus WoW Forever mit richtigem Namen; ohne 196 namenlose und 15 interne |
| E3 | Questtext | Auszug bis rund 160 Zeichen; Platzhalter als `<Name>`, `<Klasse>`, `<Volk>` |
| E4 | Rechte und Klick | wie bei Gegenständen: sehen, wer den Beitrag sieht; je Gruppe über die erlaubten BBCodes sperrbar; der Klick bleibt auf der eigenen Seite |
| E5 | Quest-Gefährten | derselbe Tooltip bei den Quests in der Gildenhalle |
| E6 | Vorhandene Guides | nach der Abnahme in einem eigenen Schritt mit eigener Freigabe |
| E7 | Fehler bei der Deinstallation (O17) | in dieser Version mit behoben |

## 2. Nur WoW Forever

- Questlinks fragen immer `static-forever-{Region}`. Der Namespace steht im Code und hängt nicht an der Einstellung „API-Namespace“ im ACP.
- Jede Antwort wird geprüft: Nennt ihr Verweis auf sich selbst nicht `static-forever-`, wird sie verworfen (`QuestDirectory::isForever`).
- Es gibt keine zweite Quelle. Kennt Forever eine Nummer nicht, bleibt der getippte Text ohne Tooltip stehen.
- `quest-link-refresh-test.php` stellt die ACP-Einstellung absichtlich auf Classic und verlangt trotzdem nur Abrufe aus Forever. Gegenprobe: Mit dem Namespace aus der
  Einstellung schlägt der Test fehl. `scripts/build-roster.sh` prüft dieselbe Regel am Quelltext.

## 3. Befunde (geprüft 2026-12-29, nur lesend, Region Europa)

- **Verzeichnis:** 7.024 Quests über die Gebiete und Kategorien, davon 6.813 mit richtigem Namen. 0 Abweichungen gegen unabhängig geladene Rohdaten.
- **Einzelangaben:** 1.161 Quests verglichen, 0 Abweichungen. Der längste Auszug hat 161 Zeichen (160 und „…“), keiner enthält geschweifte Klammern.
- **Arten:** Dungeon 603, Elite 454, Schlachtzug 453, PvP 215, Legendär 1; drei Quests haben weder Gebiet noch Kategorie.
- **Mengen** der Belohnungsgegenstände nennt Blizzard nicht, der Tooltip deshalb auch nicht.
- **Dauer:** Verzeichnis und Angaben für 19 offene Quests in einem Lauf, 13,2 Sekunden. Der zweite Lauf fragt nichts ab.

## 4. Umsetzung

- **Verzeichnis** (`QuestDirectory`, Tabelle `wcf1_lootandorder_quest_directory`): einmal pro Woche. Ein Lauf hört nach 20 Sekunden auf, der nächste macht dort weiter.
- **Angaben** (`QuestDetails`): nur für Quests in Beiträgen oder offene der Charaktere, höchstens 25 je Lauf, neu nach 28 Tagen. Seitenaufrufe fragen nie bei Blizzard nach.
- **Cronjob** `LootAndOrderQuestLinkRefreshCronjob`, alle 15 Minuten (`QuestLinkRefresh`); Stand in der ACP-Übersicht („Quests in Beiträgen“).
- **BBCode** `quest` (`LootAndOrderQuestBBCode`): Den Namen bestimmt das Verzeichnis. E-Mails und Feeds bekommen nur den Namen.
- **Knopf und Suche:** `itemPicker.js` bedient jetzt beide Arten. Endpunkte `lootandorder/roster/quests`, `…/quests/details` und `…/quests/{id}/prepare`. Mehrere Quests mit
  gleichem Namen im selben Gebiet unterscheidet die Liste an der Belohnung, die der Dialog bei Bedarf nachlädt; die Nummer steht immer dabei.
- **Grenze für Abrufe aus dem Editor** (`EditorFetchLimit`): 60 in zehn Minuten je Benutzer, für Quests und Gegenstände getrennt gezählt.
- **Deinstallation:** `ItemUninstallGuard` meldet auch `quest` ab. Neu leert `acp/uninstall/de.pf90.lootandorder.roster.php` die Caches unmittelbar bevor der Core die Klassen löscht.

## 5. O17: HTTP 500 während der Deinstallation

Ein Seitenaufruf, der beim Abmelden schon lange lief, konnte den Cache der Object Types mit dem alten Stand zurückschreiben. Sobald die Klassen fehlten, endete jede Seite mit
einem Fehler. `tests/roster/uninstall-local.sh` stellt das jetzt bei jedem Lauf nach: Es legt den alten Cache vier Sekunden nach dem Abmelden wieder hin.

| | Abrufe | HTTP 500 |
|---|---|---|
| ohne die Korrektur | 308 | 23 |
| mit der Korrektur | @N@ | 0 |

Es bleibt ein sehr kleines Fenster: Ein Aufruf müsste den Cache genau zwischen dem letzten Leeren und dem Löschen der Dateien schreiben.

## 6. Abweichungen vom Entwurf und Hinweise

- Die Schriftrolle vor dem Namen hat die Farbe des Links, im Entwurf war sie bräunlich. So hebt sie sich in jedem Stil gleich gut ab.
- Die gedämpften Zeilen aller Tooltips, auch bei Gegenständen und in der Armory, sind etwas kräftiger. Im Core-Stil erreichten sie nur einen Kontrast von 4,44.
- Belohnungen, die das Gegenstandsverzeichnis nicht kennt, erscheinen mit Namen und leerem Rahmen.
- Beim Bearbeiten schreibt der Core die Nummer in Anführungszeichen: `[quest='801']…[/quest]`. Beides funktioniert.
- Nach der Installation füllt sich das Verzeichnis mit dem ersten Lauf des Cronjobs; bis dahin sagt die Suche, dass es aufgebaut wird.

## 7. Offen

- Forum und Konversationen: lokal nicht installiert, Prüfung auf der Testinstanz.
- Safari und Firefox: nicht geprüft.
- E6: Guides nachrüsten.
