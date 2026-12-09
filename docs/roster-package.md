# Roster-Paket „Loot & Order – Roster und Charaktere“

Drittes WoltLab-Paket neben Stil und Avatar-Paket. Phase 3 der Gilden-Plugins, freigegeben vom Projektverantwortlichen
am 2026-12-09 („Ja, Phase 3 ist freigegeben, so vorgehen“). Grundlagen: Bewertung und Entscheidungen in
`docs/guild-plugins-evaluation.md` (§2.6 Löschregeln, §6 Entscheidungen), API-Befunde in `docs/blizzard-api-forever.md`.
Quelle `packages/roster/`, Build `scripts/build-roster.sh`, Ausgabe `dist/roster/`.

Stand: **0.1.0 gebaut und lokal getestet (2026-12-09)**. 0.1.0 ist der erste Schritt von Phase 3, die
Battle.net-Verknüpfung. Damit lässt sich offene Prüfung 5 aus Phase 2 nachholen (`/profile/user/wow` mit
Benutzer-Token). Der Gildenabgleich (Cronjob), die Roster-Seite, Main/Twink, die Profil-Sidebar und die
ACP-Zuordnung folgen in späteren Versionen.

## Versionshinweise 0.1.0 (2026-12-09)

- **Einstellungen** im ACP unter „Konfiguration › Optionen › Loot & Order“:
  - Tab „Blizzard-API“: Client-ID, Client-Secret, Region (EU/US/KR/TW, Standard EU), Namespace Profil-API (Standard
    `profile-forever-eu`) und Namespace statische Daten (Standard `static-forever-eu`).
  - Tab „Gilde“: Gilden-Slug (Standard `loot-and-order`).
  - Die Beschreibung der Client-ID zeigt die Redirect-URL, die im Blizzard-API-Client eingetragen werden muss.
  - Zugangsdaten kommen nur ins ACP, nicht ins Repository (AGENTS.md).
- **Battle.net-Verknüpfung** (`wcf\action\LootAndOrderBattleNetAction`, URL `index.php?loot-and-order-battle-net/`):
  - Nur für angemeldete Benutzer, kein Login-Ersatz. Ohne Zugangsdaten antwortet die Seite mit 404, wie es die
    Core-Basisklasse vorsieht.
  - Ablauf über die Core-Basisklasse `AbstractOauth2AuthAction` (6.2.9) mit `state`-Prüfung. Scope `openid wow.profile`.
    Die Client-Authentifizierung beim Token-Tausch läuft per HTTP-Basic, wie in Blizzards Dokumentation gezeigt.
  - Gelesen werden die Konto-ID (`https://oauth.battle.net/userinfo`, Feld `sub`) und die Charaktere des Kontos (`/profile/user/wow` im
    eingestellten Profil-Namespace).
  - Gespeichert werden nur die Konto-ID und die Charakterdaten. BattleTag und Benutzer-Token werden nicht gespeichert.
  - Ein Battle.net-Konto gehört höchstens einem Benutzer. Ist es schon mit einem anderen Benutzer verknüpft, erscheint
    die Meldung „bereits mit einem anderen Benutzerkonto verknüpft“.
- **Seite „Meine Charaktere“** im Benutzermenü unter „Benutzerkonto verwalten“
  (`index.php?loot-and-order-character-list/`):
  - Knöpfe „Mit Battle.net verknüpfen“, „Charaktere neu einlesen“ und „Verknüpfung aufheben“. Aufheben geht nur per
    POST mit CSRF-Token.
  - Tabelle mit Name, Stufe, Klasse, Volk, Gilde (Rang) und Nachweis (Battle.net/Offizier).
  - Klassen- und Volksnamen sind Sprachvariablen nach Blizzard-ID (9 Klassen, 10 Völker aus dem statischen Index).
    Unbekannte IDs erscheinen als Zahl.
- **Datenbank** (Database-PIP, `acp/database/install_de.pf90.lootandorder.roster.php`; bei der Deinstallation entfernt):
  - `wcf1_lootandorder_character`: Schlüssel (Region, Blizzard-Charakter-ID).
  - `wcf1_lootandorder_character_to_user`: ein Benutzer je Charakter, Nachweisart, Main-Kennzeichen.
  - `wcf1_lootandorder_battlenet_account`: ein Konto je Benutzer, Konto eindeutig je Region.
  - Fremdschlüssel mit `ON DELETE CASCADE` auf `wcf1_user`: Wird ein Benutzer gelöscht, verschwinden sein Konto und
    seine Zuordnungen.
- **Regeln beim Speichern** (`CharacterStore`, §2.6/§6):
  - Ein Battle.net-Nachweis hat Vorrang vor einer Zuordnung durch Offiziere.
  - Wechselt der Besitzer, wird das Main-Kennzeichen zurückgesetzt.
  - Ein Charakter, der nicht mehr im Konto ist, verliert die Zuordnung.
  - Ein Charakter ohne Gildenrang und ohne Zuordnung wird gelöscht.
- Voraussetzung: WoltLab Suite Core 6.2.9; 7.0.0 Alpha 1 ist ausgeschlossen. Keine Abhängigkeit von Forum, Kalender oder
  den anderen Loot-&-Order-Paketen.
- Paket 15 829 Byte, SHA-256 `bc8941838d918cb4475c357aeaa0bd1e843b575a4e3bbefdae66e36f557510c5` (zwei Builds
  byte-gleich).

## Einrichtung (Projektverantwortlicher)

1. Paket installieren (CI-Artefakt `pakete-<commit>` oder nach dem Merge `releases/roster/<version>/`).
2. Im Blizzard Developer Portal beim API-Client die Redirect-URL aus der Beschreibung der Option „Client-ID“
   eintragen. Für die Testinstanz ist das `https://woltlab.pf90.de/index.php?loot-and-order-battle-net/`.
3. Client-ID und Client-Secret im ACP eintragen (Konfiguration › Optionen › Loot & Order).
4. „Meine Charaktere“ → „Mit Battle.net verknüpfen“.

## Tests 0.1.0 (lokal, 2026-12-09)

Lokale Instanz: WoltLab Suite Core 6.2.9, PHP 8.3.6, MariaDB 10.11.14.

| Prüfung | Ergebnis |
|---|---|
| `scripts/build-roster.sh`: XSD 6.2.9 (package, option, page, userMenu, language de/en) | gültig |
| PHP-Syntax aller Paketdateien | ohne Fehler |
| `php tests/roster/character-data-test.php` (Umwandlung der API-Antworten, bereinigte Fixtures) | 28 Prüfungen, 0 Fehler |
| Sprachvariablen: jede in PHP/Templates/XML verwendete Variable in de und en, gleiche Menge in beiden | 54 verwendet, je 59 vorhanden (5 Optionsbeschreibungen zusätzlich) |
| Reproduzierbarkeit: zwei Builds | byte-gleich |
| Installation über das ACP | ohne Fehler; 3 Tabellen, 6 Optionen, Seite, Benutzermenüpunkt angelegt |
| Deinstallation | Tabellen, Optionen und Sprachvariablen entfernt; Neuinstallation ohne Fehler |
| `tests/roster/character-store-test.php /var/www/wsc` (als `www-data`; Integrationstest in einer Transaktion, die zurückgerollt wird) | 21 Prüfungen, 0 Fehler; Instanz danach unverändert |
| ACP-Seite „Loot & Order“ | 2 Tabs, 6 Felder, Region mit 4 Werten, Redirect-URL in der Beschreibung der Client-ID |
| Gast ruft Verknüpfung bzw. „Meine Charaktere“ auf | 403 |
| Angemeldet, ohne Zugangsdaten: Verknüpfung | 404 (`isEnabled()` der Core-Basisklasse) |
| Angemeldet, mit Platzhalter-Zugangsdaten: Verknüpfung | 302 auf `https://oauth.battle.net/authorize` mit `response_type=code`, `scope=openid wow.profile`, `redirect_uri`, `state` (32 Hex-Zeichen) |
| Rückkehr mit falschem `state` | Core-Meldung „Die Anfrage konnte nicht zugeordnet werden …“ |
| Rückkehr mit `error=access_denied` | Core-Meldung „Da Sie die Berechtigungen verweigert haben …“ |
| „Verknüpfung aufheben“ über das Formular | Konto und Battle.net-Zuordnungen entfernt, Charakter außerhalb der Gilde gelöscht, Gildencharaktere und Offiziers-Zuordnung bleiben |
| POST auf das Aufheben ohne CSRF-Token / GET | 400 / 404 |
| Darstellung „Meine Charaktere“ mit 3 Testcharakteren | Main zuerst, Klassen/Völker übersetzt, unbekannte IDs als Zahl, keine Skriptfehler |

Der Integrationstest zeigt auch, dass MariaDB die Zuweisungen in `INSERT … ON DUPLICATE KEY UPDATE` von links nach
rechts auswertet. Davon hängt das Zurücksetzen von `isMain` und `time` beim Besitzerwechsel ab. Ohne diese Reihenfolge
schlüge die Prüfung „isMain reset on owner change“ fehl.

Hinweis zum Test „falscher `state`“: Wie die Core-Basisklasse prüft die Action den `state` erst nach dem Token-Tausch
(der Code wird so verbraucht). Dabei ging eine Token-Anfrage mit den Platzhalter-Zugangsdaten an `oauth.battle.net`.
Es wurden keine echten Zugangsdaten verwendet.

Nicht lokal prüfbar, offen für die Testinstanz:

- echter Token-Tausch;
- Antwort von `https://oauth.battle.net/userinfo`;
- Struktur von `/profile/user/wow` im Namespace `profile-forever-eu` (Phase-2-Prüfung 5).

Der Parser (`CharacterData::fromAccountProfile`) erwartet die Struktur der WoW-Profil-API (`wow_accounts[].characters[]`
mit `id`, `name`, `level`, `playable_class.id`, `playable_race.id`, `faction.type`, Slug aus `character.href`). Für
Forever ist diese Struktur nicht dokumentiert. Liefert die echte Antwort eine andere Struktur, zeigt die Seite
„0 Charaktere übernommen“, und der Parser wird mit der bereinigten Antwort als Fixture angepasst.
