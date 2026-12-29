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
- **Belohnungen:** Der Name kommt aus der Quest, also aus Forever. Qualität und Symbol kommen aus dem Verzeichnis der Gegenstände (0.32.0). In der Stichprobe
  standen alle 510 verschiedenen Belohnungen dort als Gegenstände aus Forever mit gleichem Namen; auf Classic griff keine zurück.
- **Deinstallation:** `ItemUninstallGuard` meldet auch `quest` ab. Neu leert `acp/uninstall/de.pf90.lootandorder.roster.php` die Caches unmittelbar bevor der Core die Klassen löscht.

## 5. O17: HTTP 500 während der Deinstallation

Ein Seitenaufruf, der beim Abmelden schon lange lief, kann den Cache der Object Types mit dem alten Stand zurückschreiben. Sobald die Klassen fehlen, endet die Startseite mit einem
Fehler. Die Korrektur leert die Caches unmittelbar vor dem Löschen, wartet zwei Sekunden und leert sie noch einmal.

`tests/roster/uninstall-local.sh` stellt das bei jedem Lauf nach: Das Deinstallationsskript des Pakets legt zuerst den alten Cache hin. Ohne die Korrektur antworteten 8 von 300 Abrufen
mit HTTP 500 und derselben Meldung wie in der CI, mit ihr keiner.

Nicht nachgewiesen ist, dass der eine Fehler in der CI genau so entstand; Meldung und Zeitpunkt passen. Ein Aufruf, der länger als vier Sekunden läuft und erst nach dem Löschen schreibt,
könnte den Fehler weiter auslösen.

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
