# Blizzard-API für WoW Forever – Prüfprotokoll Phase 2 (2026-12-09)

Freigabe: Inhaber 2026-12-09 („Phase 2 ist freigegeben, API-Client ist angelegt“). Eigener Blizzard-API-Client für das
Forum (Entscheidung §6 Nr. 3 in `docs/guild-plugins-evaluation.md`). Zugangsdaten liegen nur als Netzwerk-Secret der
Cloud-Umgebung für `oauth.battle.net` (Basic-Auth, vom Proxy eingesetzt); das Zugriffstoken lag nur in einer Datei im
Scratchpad, wurde nie ausgegeben und ist nicht im Repository.

Alle Angaben unten sind **eigene Abrufe** vom 2026-12-09 (Region EU, `locale=de_DE`), nicht Community-Angaben.
Bereinigte Antworten: `tests/fixtures/blizzard-forever/` (Namen, Slugs, Charakter-IDs ersetzt durch `M01 …`,
`m01-surname …`, `900001 …`; Login-Zeitpunkt und Erfahrungspunkte entfernt), erzeugt mit
`python3 -I scripts/sanitize-blizzard-fixtures.py <rohdaten> tests/fixtures/blizzard-forever`.

## 1. Token
- `POST https://oauth.battle.net/token`, `grant_type=client_credentials`, Basic-Auth Client-ID/Secret → HTTP 200,
  `token_type: bearer`, `expires_in: 86399` (24 h). Ein Token pro Tag genügt; im Plugin zwischenspeichern.

## 2. Ergebnisse

| Nr. | Prüfpunkt (Phase 2) | Abruf | Ergebnis |
|---|---|---|---|
| 1 | Gildenslug | `GET /data/wow/guild/{slug}?namespace=profile-forever-eu` | **`loot-and-order`** → 200. 404 für `loot-order`, `loot-%26-order`, `lootorder`. Der Gildenname in der API ist **„Loot and Order“** (nicht „Loot & Order“), ID 3296162, Horde, Regelwerk `Normal` (ID 2), `member_count` 8, `achievement_points` 0, kein Realm |
| 2 | Roster-Inhalt | `GET /data/wow/guild/loot-and-order/roster?namespace=profile-forever-eu` | 200, 8 Mitglieder. Je Mitglied: `character.id`, `name`, `surname`, `slug`, `level`, `playable_class.id`, `playable_race.id`, `faction.type` und **`rank` nur als Zahl** (gesehen: 0 ×1, 3 ×7). **Keine Rangnamen** in Roster oder Gildenobjekt |
| 3 | Charakterprofil | `GET /profile/wow/character/{slug}?namespace=profile-forever-eu` | 8/8 Mitglieder 200 (Level 10–49). Level und Klasse identisch mit dem Roster; enthält `guild.slug`, `last_login_timestamp`, `surname`, `ruleset`, Links zu Unterseiten (u. a. `professions` – 200, 14 342 B für einen Charakter) |
| 4 | Status | `GET /profile/wow/character/{slug}/status?namespace=profile-forever-eu` | 8/8 200 mit `id` und `is_valid: true`; **ID aus Status = ID aus Roster = ID aus Profil** bei 8/8 |
| 5 | Kontoübersicht mit Benutzer-Token | `GET /profile/user/wow?namespace=profile-forever-eu` | **teilweise belegt** 2026-12-09: Verknüpfung des Inhabers mit Roster-Paket 0.1.0 auf der Testinstanz → 200, „6 Charaktere aus 1 Spielkonto übernommen“; Feldaufbau steht noch aus (s. 4.) |

Weitere Befunde:
- Gilden-Erfolge und Gilden-Aktivität: beide 200, enthalten aber **nur den Gildenverweis**, keine Einträge
  (`guild-achievements.json`, `guild-activity.json`; Gilde hat 0 Erfolgspunkte). Backlog-Idee „Gilden-Erfolge und
  Aktivität“ hat derzeit keine Daten.
- 404-Format: `{"code":404,"type":"BLZWEBAPI00000404","detail":"Not Found"}` (Profil und Status gleich).
  404 auch für Großschreibung (`Knochen-Werner`) und nur Vorname (`knochen`) – Community-Angabe bestätigt.
- Slug-Regel: bei 8/8 Mitgliedern `slug == lowercase(name + "-" + surname)`; keine Sonderzeichen im Bestand, daher für
  Umlaute/Apostrophe **nicht geprüft** → Slug immer aus dem Roster übernehmen, nicht selbst bilden.
- Statische Daten: `static-forever-eu` (ohne Versionsnummer) liefert 200 für `playable-class/index` (9 Klassen:
  1 Krieger, 2 Paladin, 3 Jäger, 4 Schurke, 5 Priester, 7 Schamane, 8 Magier, 9 Hexenmeister, 11 Druide) und
  `playable-race/index` (u. a. 2 Orc, 5 Untoter, 6 Tauren, 8 Troll, **95 „Himmelsgeborener des Hohen Ordens“, 96
  „Himmelsgeborener der Windformer“**). Die Links im Roster zeigen auf den versionierten Namespace
  `static-1.60.1_70399-forever-eu`. Die Community-Angabe „unversioniert = 403“ (Stand 2026-11-02) gilt nicht mehr.
- Anzahl Abrufe dieser Prüfung: 1 Token, 32 API-Abrufe, mit ≥ 1 s Abstand.

## 3. Folgen für das Roster-Plugin
- ACP-Optionen: Region (`eu`), Namespace-Profil (`profile-forever-eu`), Namespace-Statisch (`static-forever-eu`),
  **Gildenslug `loot-and-order`** (nicht ableiten).
- Ein Roster-Abruf liefert schon Level, Klasse, Volk, Rang und den Slug → für Roster-Seite, Level-Fortschritt und
  Rang → Gruppe sind **keine Profilabrufe nötig**. Profilabrufe nur für Zusatzdaten (letzter Login, Berufe) und
  gestaffelt.
- Rang → Gruppe: Zuordnung im ACP **pro Rangnummer** (0 = Gildenleitung in der Spiellogik; Namen der Ränge 1–9 legt
  die Gilde fest und müssen im Forum gepflegt werden).
- Löschregeln (Entscheidung §6 Nr. 2): Schlüssel `character.id`; `/status` liefert dieselbe ID → leichte Prüfung nach
  Blizzard-FAQ möglich (`is_valid`, ID-Vergleich).
- Avatar-Paket: Die API kennt zwei Himmelsgeborenen-Völker (95/96); das Avatar-Paket hat eines („skyborne“). Bei einer
  späteren Übernahme der Klasse/des Volks aus der API ist eine Zuordnung nötig.

## 4. Prüfpunkt 5: `/profile/user/wow`
Braucht ein Benutzer-Token: Anmeldung des Inhabers bei Battle.net im Browser, Rückleitung an eine im API-Client
eingetragene Redirect-URL, Tausch des Codes gegen ein Token mit dem Client-Secret. Umgesetzt in Phase 3 mit der
Battle.net-Verknüpfung des Roster-Pakets (`docs/roster-package.md`, Core-Klasse `AbstractOauth2AuthAction`).

**Stand 2026-12-09:** Der Inhaber hat sich auf der Testinstanz verknüpft (Paket 0.1.0, Redirect-URL
`https://woltlab.pf90.de/index.php?loot-and-order-battle-net/`). Belegt durch Rückmeldung und Bildschirmfoto des
Inhabers:

- Token-Tausch, `https://oauth.battle.net/userinfo` und `/profile/user/wow` im Namespace `profile-forever-eu`
  funktionieren. Seit der Installation steht kein Eintrag im Fehlerprotokoll der Instanz.
- Meldung „6 Charaktere aus 1 Spielkonto übernommen“: Der Parser hat 6 Charaktere gelesen. Angezeigt werden
  zweiteilige Namen; ob der zweite Teil aus einem eigenen Feld `surname` stammt, zeigt erst der Feldaufbau. Stufe,
  Klasse und Volk sind vorhanden. Alle Klassen- und Volksnamen erscheinen übersetzt, ihre IDs gehören also zum
  statischen Index aus §2.
- Ein Charakter ist der Gildenmeister. Stufe, Klasse und Volk stimmen mit dem Roster-Mitglied mit Rang 0 überein
  (Fixture `M01`). Damit ist belegt: **Rang 0 = Gildenmeister** (Angabe des Inhabers, die API liefert keine
  Rangnamen).
- Noch offen: der Feldaufbau der Antwort. 0.1.0 speichert die Antwort bewusst nicht. Ab 0.1.1 hält die ACP-Übersicht
  den Aufbau ohne Werte fest (Feldnamen, Typen, Anzahl). Dafür muss der Inhaber einmal „Charaktere neu einlesen“.
