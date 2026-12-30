# Testdaten Blizzard-API (WoW Forever)

Bereinigte echte Antworten vom 2026-12-09 (Region EU, Namespace `profile-forever-eu` bzw. `static-forever-eu`), erzeugt mit
`scripts/sanitize-blizzard-fixtures.py`. Charakternamen, Nachnamen, Slugs und Charakter-IDs sind ersetzt (`M01`, `Surname`,
`m01-surname`, `900001` …); `last_login_timestamp` und `experience` sind entfernt. Gilde, Regelwerk, Klassen und Völker
sind unverändert. Protokoll und Abrufe: `docs/blizzard-api-forever.md`.

| Datei | Abruf |
|---|---|
| `guild.json` | `/data/wow/guild/loot-and-order` |
| `guild-roster.json` | `/data/wow/guild/loot-and-order/roster` |
| `guild-achievements.json`, `guild-activity.json` | Gilden-Erfolge/-Aktivität (ohne Einträge) |
| `character-profile-mNN.json` | `/profile/wow/character/{slug}` |
| `character-status-mNN.json` | `/profile/wow/character/{slug}/status` |
| `character-not-found.json` | 404-Antwort |
| `classes.json`, `races.json` | `/data/wow/playable-class/index`, `/data/wow/playable-race/index` |

Kontoübersicht `/profile/user/wow` (Benutzer-Token, Phase 3):

| Datei | Inhalt |
|---|---|
| `account-profile-shape.txt` | Aufbau der echten Antwort **ohne Werte** (Feldnamen, Typen, Anzahl), aus der ACP-Übersicht des Roster-Pakets 0.1.1 auf der Testinstanz, 2026-12-09 |
| `account-profile-synthetic.json` | **erfundene** Antwort mit genau diesem Aufbau (`M01` wie im Roster, `X02 … X06`, Links im Muster der übrigen Fixtures); keine echten Werte |

Armory (Roster 0.8.0): bereinigte echte Antworten vom 2026-12-10 für die Roster-Mitglieder 1, 3 und 7, abgerufen mit
`locale=de_DE` (ohne `locale` liefert die API jeden Text als Objekt mit allen Sprachen), erzeugt mit
`scripts/sanitize-blizzard-armory.py <roh> <ziel> 1 3 7`. Ersetzt wie oben (Namen, Nachnamen, Slugs, Charakter-IDs);
Bildadressen zusätzlich auf `…/character/0000/000/9000NN-<art>.<ext>`. Das Skript bricht ab, wenn ein Name oder eine ID
übrig bleibt. Item-Namen, Werte und Gildenname sind unverändert (Spieldaten). Verwendet von
`tests/roster/armory-data-test.php`.

| Datei | Abruf |
|---|---|
| `armory-profile-mNN.json` | `/profile/wow/character/{slug}` |
| `armory-equipment-mNN.json` | `…/equipment` |
| `armory-character-media-mNN.json` | `…/character-media` |
| `armory-statistics-mNN.json` | `…/statistics` |
| `armory-pvp-summary-mNN.json` | `…/pvp-summary` |
| `armory-specializations-mNN.json` | `…/specializations` |
| `armory-professions-mNN.json` | `…/professions` (Berufsnamen kommen trotz `locale=de_DE` englisch) |
| `armory-collections_mounts-mNN.json` | `…/collections/mounts` |
| `item-media-274654.json` | `/data/wow/media/item/274654` (`static-forever-eu`; `/data/wow/item/274654` liefert dort 404, auch im versionierten Namespace, geprüft 2026-12-14; andere Gegenstände liefern 200, siehe unten) |
| `playable-class-media-1.json` | `/data/wow/media/playable-class/1` (`static-forever-eu`, 2026-12-11; ohne `_links`, sonst unverändert – Spieldaten, nichts Personenbezogenes). `/data/wow/media/playable-race/{id}` liefert dort 404 |

Spezialisierungen (Roster 0.9.0): echte Antworten vom 2026-12-11 (`static-forever-eu`, inhaltlich unverändert und wie die übrigen Dateien eingerückt – Spieldaten,
nichts Personenbezogenes). Grundlage von `GameData::SPECIALIZATIONS` und der Sprachvariablen
`wcf.lootandorder.specialization.<id>`; der Build prüft beides dagegen. Die Antworten haben **kein Feld `role`**
(`docs/blizzard-api-forever.md` Abschnitt 7).

| Datei | Abruf |
|---|---|
| `specializations.json` | `/data/wow/playable-specialization/index`, `locale=de_DE` (27 Spezialisierungen) |
| `specializations-en.json` | dasselbe mit `locale=en_US` |
| `playable-class-<id>.json` | `/data/wow/playable-class/{id}`, `locale=de_DE`, für die 9 Klassen (je 3 Spezialisierungen unter `specializations`) |
| `playable-specialization-media.json` | `/data/wow/media/playable-specialization/{id}` für alle 27 Spezialisierungen (Abruf 2026-12-18, Roster 0.20.0), gesammelt als `{"<id>": <Antwort>}` in der Reihenfolge des Index, ohne `_links`, sonst unverändert. Je Antwort genau ein Symbol unter `…/forever-eu/icons/56/`; Waffen/Meucheln und Heilig/Heilig teilen sich je eine Datei (`docs/blizzard-api-forever.md` Abschnitt 8). Verwendet von `game-data-test.php` (Build) und `game-icons-test.php` |

Berufe (Roster 0.10.0): echte Antworten vom 2026-12-11 (`static-forever-eu`, inhaltlich unverändert und wie die übrigen
Dateien eingerückt – Spieldaten, nichts Personenbezogenes). Grundlage von `GameData::PROFESSIONS` und der
Sprachvariablen `wcf.lootandorder.profession.<id>`; der Build und `tests/roster/game-data-test.php` prüfen beides
dagegen. 12 Berufe mit Namen; die ID 2933 heißt in `en_US` „Test Profession [DNT]“ und hat in `de_DE` keinen Namen, sie
ist nicht aufgenommen.

| Datei | Abruf |
|---|---|
| `profession-index-de.json` | `/data/wow/profession/index`, `locale=de_DE` |
| `profession-index-en.json` | dasselbe mit `locale=en_US` |
| `profession-media.json` | `/data/wow/media/profession/{id}` für alle 12 Berufe (Abruf 2026-12-26, Roster 0.25.0, alle HTTP 200), gesammelt als `{"<id>": <Antwort>}` in der Reihenfolge des Index, ohne `_links`, sonst unverändert. Je Antwort genau ein Symbol unter `…/forever-eu/icons/56/`, 12 verschiedene Dateien |

Rezepte (Roster 0.11.0): echte Antworten vom 2026-12-11 (`static-forever-eu`, `locale=de_DE`, inhaltlich unverändert –
Spieldaten, nichts Personenbezogenes). 197 Einzelabrufe, alle HTTP 200: genau die Rezepte, die `known_recipes` in
`armory-professions-m01/m03/m07.json` nennt. Davon haben 192 Reagenzien und 171 einen hergestellten Gegenstand
(`crafted_item`); 21 Verzauberungen haben Reagenzien, aber keinen Gegenstand; 5 Einträge ohne Reagenzien sind die
Berufszauber selbst (2 × Angeln, 2 × Bergbau, Entzaubern). `horde_crafted_item` oder `alliance_crafted_item` kommt in
keiner Antwort vor. Verwendet von `tests/roster/recipe-data-test.php` und `tests/roster/recipe-refresh-test.php`.

| Datei | Abruf |
|---|---|
| `recipes-de.json` | `/data/wow/recipe/{id}` für die 197 Rezepte, gesammelt als `{"recipes": [...]}`, nach ID sortiert |
| `media-item-3577.json` | `/data/wow/media/item/3577` (hergestellter Gegenstand „Goldbarren“ aus Rezept 1846) |

Gegenstands-Tooltips (Roster 0.18.0): echte Antworten vom 2026-12-14 (`locale=de_DE`, inhaltlich unverändert – Spieldaten,
nichts Personenbezogenes). Der Tooltip steht in `preview_item` im selben Aufbau wie ein Item aus `/equipment`;
`ArmoryData::tooltip()` liest ihn unverändert. Verwendet von `tests/roster/recipe-data-test.php`.

| Datei | Abruf |
|---|---|
| `item-2679.json` | `/data/wow/item/2679` „Verkohltes Wolfsfleisch“ (`static-forever-eu`; Benutzen-Effekt) |
| `item-2849.json` | `/data/wow/item/2849` „Bronzene Axt“ (`static-forever-eu`; Waffe mit Werten, Haltbarkeit, Stufe) |
| `item-3577.json` | `/data/wow/item/3577` „Goldbarren“ (`static-1.60.1_70399-forever-eu`, der Namespace aus den Verweisen der Rezepte; Handwerkswaren) |

Talentbäume (Roster 0.27.0): unveränderte Antworten vom 2026-12-27, reine Spieldaten ohne Personenbezug. Heilig, Schutz und
Vergeltung (Paladin, m01), Disziplin (m03), Gleichgewicht (m07) und Tierherrschaft; die beiden letzten enthalten je eine
Voraussetzung, die in beiden Richtungen steht. Verwendet von `tests/roster/talent-tree-data-test.php` und
`tests/roster/talent-tree-refresh-test.php`.

| Datei | Abruf |
|---|---|
| `talent-tree-index.json` | `/data/wow/talent-tree/` |
| `talent-tree-NNN.json` | `/data/wow/talent-tree/{Baum}/playable-specialization/NNN` |
| `media-spell-20060.json` | `/data/wow/media/spell/20060` |

Quests und Dungeon-Siege (Roster 0.28.0): echte Antworten vom 2026-12-27. Die Charakterantworten sind bereinigt wie die Armory
(Name `M01`, Slug `m01-surname`, ID ab 900001), die Zeitpunkte der Statistik um einen festen Betrag verschoben. Von der Statistik
bleiben nur die Kategorie 14807 und zwei Werte der Kategorie 130. Bei den Quests (Spieldaten) fehlen `_links`, `description`,
`requirements` und `rewards`. m03 ist hier ein anderer Charakter als in den Armory-Dateien (dort Klasse 5, hier 11). m03 und m07
haben 870 und 5726 gemeinsam. Verwendet von `tests/roster/activity-data-test.php`, `guild-hall-test.php` und
`scripts/testenv/seed-guild-hall.php`.

| Datei | Abruf |
|---|---|
| `armory-quests-mNN.json` | `/profile/wow/character/{slug}/quests` (24, 8 und 11 offene Quests, Namen englisch) |
| `armory-reputations-mNN.json` | `/profile/wow/character/{slug}/reputations` (17, 12 und 5 Fraktionen; abgerufen 2026-12-30) |
| `armory-achievements_statistics-mNN.json` | `…/achievements/statistics` (13, 1 und 0 Siege) |
| `quests-de.json` | `/data/wow/quest/{id}` für 99 Quests, gesammelt als `{"quests": [...]}`, nach ID sortiert |
