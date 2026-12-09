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
