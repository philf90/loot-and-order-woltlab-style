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
| 5 | Kontoübersicht mit Benutzer-Token | `GET /profile/user/wow?namespace=profile-forever-eu` | **belegt** 2026-12-09: Verknüpfung des Inhabers auf der Testinstanz → 200, 1 Spielkonto, 6 Charaktere, 6/6 übernommen. Je Charakter `id`, `name`, **`surname`**, `level`, `playable_class`, `playable_race`, `faction`, `gender`, `ruleset`, `character.href`, `protected_character.href`; **kein `slug`, kein Realm** (s. 4.) |

Weitere Befunde:
- Gilden-Erfolge und Gilden-Aktivität: beide 200, enthalten aber **nur den Gildenverweis**, keine Einträge
  (`guild-achievements.json`, `guild-activity.json`; Gilde hat 0 Erfolgspunkte). Backlog-Idee „Gilden-Erfolge und
  Aktivität“ hat derzeit keine Daten.
- 404-Format: `{"code":404,"type":"BLZWEBAPI00000404","detail":"Not Found"}` (Profil und Status gleich).
  404 auch für Großschreibung (Slug des Gildenmeisters mit großen Anfangsbuchstaben, maskiert `M01-Surname`) und nur Vorname (maskiert `m01`) – Community-Angabe bestätigt.
- Slug-Regel: bei 8/8 Mitgliedern `slug == lowercase(name + "-" + surname)`; keine Sonderzeichen im Bestand, daher für
  Umlaute/Apostrophe **nicht geprüft** → Slug immer aus dem Roster übernehmen, nicht selbst bilden.
- Statische Daten: `static-forever-eu` (ohne Versionsnummer) liefert 200 für `playable-class/index` (9 Klassen:
  1 Krieger, 2 Paladin, 3 Jäger, 4 Schurke, 5 Priester, 7 Schamane, 8 Magier, 9 Hexenmeister, 11 Druide) und
  `playable-race/index` (u. a. 2 Orc, 5 Untoter, 6 Tauren, 8 Troll, **95 „Himmelsgeborener des Hohen Ordens“, 96
  „Himmelsgeborener der Windformer“**). Die Links im Roster zeigen auf den versionierten Namespace
  `static-1.60.1_70399-forever-eu`. Die Community-Angabe „unversioniert = 403“ (Stand 2026-11-02) gilt nicht mehr.
- Anzahl Abrufe dieser Prüfung: 1 Token, 32 API-Abrufe, mit ≥ 1 s Abstand.

## 2a. Online-Status und „zuletzt online“ (Live-Prüfung 2026-12-12, 21:10 UTC)

Frage des Inhabers: Lässt sich ein Online-Indikator oder „zuletzt online“ im Gilden-Roster anzeigen? Abrufe mit
App-Token im Namespace `profile-forever-eu` (1 Token, 1 Roster, 7 Profile, 1 Status, 1 Gilden-Aktivität):

| Abruf | Ergebnis |
|---|---|
| `/data/wow/guild/loot-and-order/roster` | 200, 7 Mitglieder; Felder je Charakter `id`, `name`, `surname`, `slug`, `level`, `playable_class`, `playable_race`, `faction`, `key`, dazu `rank`: **kein Online- oder Login-Feld** |
| `/profile/wow/character/{slug}` | 7/7 200; einziges Zeitfeld **`last_login_timestamp`** (Millisekunden). Werte von 2026-12-07 23:20 bis 2026-12-12 19:36 UTC. Bei 7/7 ist der Header **`Last-Modified` gleich `last_login_timestamp`** |
| `/profile/wow/character/{slug}/status` | nur `id`, `is_valid` |
| `/data/wow/guild/loot-and-order/activity` | 200, 0 Einträge |

Bewertung:
- **Echter Online-Status: nicht verfügbar.** Kein Endpunkt liefert ihn; laut Blizzard-Forum (keine offizielle
  Dokumentation) gilt er als persönliche Angabe des Battle.net-Kontos und wird nicht ausgegeben
  ([Is it possible to get Guild Members Online Status](https://us.forums.blizzard.com/en/blizzard/t/is-it-possible-to-get-guild-members-online-status/11739)).
- **„Zuletzt online“: möglich** über `last_login_timestamp`. Bedeutung nicht belegt: laut Forum trotz des Namens der
  Zeitpunkt des Ausloggens, weil Blizzard Charakterdaten beim Logout speichert
  ([WoW Last Login Timestamp and API Performance](https://us.forums.blizzard.com/en/blizzard/t/wow-last-login-timestamp-and-api-performance/9028));
  der gleiche `Last-Modified`-Header passt dazu, beweist es aber nicht. **Geprüft 2026-12-14 (s. u.): Der Wert
  entsteht am Ende der Sitzung, nicht beim Einloggen.**
- **Prüfung Login oder Logout (2026-12-14):** Testsitzung des Inhabers mit dem Gildenmeister-Charakter, eingeloggt
  10:38 UTC, ausgeloggt 10:44 UTC (Angabe des Inhabers, 11:38/11:44 deutsche Zeit). Profil abgerufen 10:45:17 und
  10:45:19 UTC: unverändert der Wert der vorigen Sitzung (11.12. 14:41:21 UTC). Abruf 10:46:19 UTC:
  `last_login_timestamp` **14.12. 10:46:00 UTC**, `Last-Modified` gleich, Stufe unverändert. Der Wert liegt 8 Minuten
  nach dem Einloggen und 2 Minuten nach dem angegebenen Ausloggen; er ist also **nicht** der Login-Zeitpunkt, sondern
  das Sitzungsende. Die 2 Minuten Abstand sind nicht geklärt (mögliche Ursachen: Uhrzeit des Ausloggens gerundet, Weg
  über die Charakterauswahl, Speichern nach dem Trennen). Die API zeigte den neuen Wert spätestens 19 Sekunden nach dem
  Zeitstempel. Beobachtung am Vortag passend dazu: Ein anderes Mitglied bekam um 19:33:17 UTC einen neuen Wert, danach
  bis 21:20 UTC keinen weiteren (Abruf jede Minute).
- Umgesetzt in Roster 0.14.0 (`docs/roster-package.md`, „Versionshinweise 0.14.0“): Anzeige „Zuletzt online“, kein
  „Online“-Kennzeichen nach einer Faustregel (wäre bei einem Logout-Zeitstempel genau falsch herum).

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
- Zählung (2026-12-10): Die API zählt Ränge ab 0, der Rangdialog im Spiel ab 1. Belegt für beide besetzten Ränge:
  API 0 = Spiel „Rang 1“ (Gildenmeister, s. o.) und API 3 = Spiel „Rang 4“ („Mitglied“; Bild des Rangdialogs und
  Bestätigung des Inhabers: „Ja, die 7 Mitglieder sind im Spiel Mitglied.“). Für unbesetzte Ränge liefert die API
  nichts; dort folgt die Zuordnung aus derselben Reihenfolge. Umgesetzt in Roster 0.7.2.
- Feldaufbau: 0.1.0 speichert die Antwort bewusst nicht. Ab 0.1.1 hält die ACP-Übersicht den Aufbau ohne Werte fest
  (Feldnamen, Typen, Anzahl; `ResponseShape`). Ergebnis siehe unten.

### Feldaufbau (neu eingelesen 2026-12-09 13:15:47 UTC, Paket 0.1.1)
Quelle: ACP-Übersicht der Testinstanz, Abschnitt „Letzte Battle.net-Kontoantwort“, abgerufen mit einer reinen
Leseanfrage. Inhalt: „1 Spielkonto, 6 Charaktere, davon 6 übernommen“. Der Aufbau steht wortgleich in
`tests/fixtures/blizzard-forever/account-profile-shape.txt` (102 Zeilen, keine Werte). Gekürzt:

```
(Antwort): object
  _links: object            profile.href, self.href, user.href (string)
  collections: object       href (string)
  id: int
  wow_accounts: list (1)
    []: object
      id: int
      characters: list (6)
        []: object
          character: object            href: string
          faction: object              type: string, name: object (12 Sprachen)
          gender: object               type: string, name: object (12 Sprachen)
          id: int
          level: int
          name: string
          playable_class: object       id: int, key.href: string, name: object (11 Sprachen)
          playable_race: object        id: int, key.href: string, name: object (11 Sprachen)
          protected_character: object  href: string
          ruleset: object              id: int, key.href: string, name: object (11 Sprachen)
          surname: string
```

Lesart: `ResponseShape` vereinigt die Felder aller Listeneinträge. Ein Feld im Aufbau steht also in **mindestens
einem** der 6 Einträge. Abweichende Typen würden als `int|null` o. ä. erscheinen; es gibt keine.

Befunde:
1. **`surname` ist ein eigenes Feld** (string). Die zweiteiligen Namen aller 6 Charaktere in „Meine Charaktere“ kommen
   aus `name` und `surname`.
2. **Kein Feld `slug`.** Der Parser nimmt den Slug aus `character.href` (`CharacterData::slugFromHref`, Muster
   `/profile/wow/character/{slug}`). Da 6/6 übernommen wurden, passte jeder Link auf dieses Muster.
   **Slug-Prüfung mit Paket 0.1.2 (neu eingelesen 2026-12-09 13:37:40 UTC, nur Zahlen):** 6 von 6 Slugs folgen der
   Regel `lowercase(name-surname)` (0 nur Name, 0 anders, 0 ohne Nachnamen). Beim einzigen Charakter mit Slug aus
   dem Gildenabgleich (dem Gildenmeister; die übrigen 5 sind nicht in der Gilde) ist der Slug gleich (1 von 1).
   Damit ist belegt: Der Slug aus `character.href` hat dieselbe Form wie der Roster-Slug und taugt für spätere
   Profilabrufe. Für Namen mit Umlauten oder Apostrophen ist die Regel weiterhin **nicht geprüft** (keine im
   Bestand), deshalb bildet das Plugin Slugs nie selbst.
3. **Kein Realm-Feld** (WoW Forever ist realmlos, wie Roster und Profil in §2).
4. **`ruleset`** (Regelwerk) steht in jedem Charaktereintrag, aufgebaut wie im Charakterprofil (`id`, `key.href`,
   `name`; dort Fixture `character-profile-m01.json`: ID 2 „Normal“, wie bei der Gilde in §2). Das Plugin nutzt es
   derzeit nicht.
5. Übersetzte Namen: `faction.name` und `gender.name` haben 12 Sprachen (mit `it_IT`), `playable_class.name`,
   `playable_race.name` und `ruleset.name` nur 11 (ohne `it_IT`). Das Plugin verwendet nur die IDs bzw. `faction.type`
   und übersetzt selbst, ist also nicht betroffen.
6. Alle Felder, die der Parser liest (`id`, `name`, `surname`, `level`, `playable_class.id`, `playable_race.id`,
   `faction.type`, `character.href`), sind vorhanden. **Keine Änderung am Parser nötig.**

Test: `tests/fixtures/blizzard-forever/account-profile-synthetic.json` ist eine erfundene Antwort mit genau diesem
Aufbau (6 Charaktere, `M01` wie im Roster, übrige `X02 … X06`). `tests/roster/character-data-test.php` prüft, dass
ihr Aufbau zeilengleich dem festgehaltenen entspricht, und liest sie mit `CharacterData::fromAccountProfile` ein.

## 5. Armory-Abrufe (Roster 0.8.0, 2026-12-10)

Echte Abrufe für drei Gildenmitglieder, alle HTTP 200; bereinigt in `tests/fixtures/blizzard-forever/armory-*.json`.
- Unterseiten von `/profile/wow/character/{slug}` (ohne Realm): `equipment`, `character-media`, `statistics`,
  `pvp-summary`, `specializations`, `professions`, `collections/mounts`.
- **`locale` nötig:** Ohne `locale` steht jeder Text als Objekt mit allen Sprachen in der Antwort (`{"de_DE": …,
  "en_US": …}`), mit `locale=de_DE` als Text. In der Region EU geprüft: `de_DE`, `en_US`, `en_GB` (je HTTP 200,
  Platzname als Text). Der Profil-Cronjob des Rosters liest nur IDs, Name, Slug, Stufe und Fraktionstyp und fragt
  weiter ohne `locale`.
- Items haben **kein Itemlevel**; das Profil hat kein `active_spec` und keinen Titel. Talente stehen in
  `specialization_groups[].specializations[]` als `specialization_name` mit `spent_points`.
- Berufsnamen kommen trotz `locale=de_DE` englisch („Mining“, „Blacksmithing“).
- Erfolge: `total_quantity` passt nicht zur Länge der Liste; angezeigt wird nur `achievement_points` aus dem Profil.
- Item-Symbole: `/data/wow/media/item/{id}` (`static-forever-eu`) liefert
  `https://render.worldofwarcraft.com/forever-eu/icons/56/<fileDataID>.jpg`; `/data/wow/item/{id}` lieferte für das
  geprüfte Item 274654 404. **Korrektur 2026-12-14** (eigene Abrufe, 1 Token, 6 API-Abrufe, `locale=de_DE`):
  `/data/wow/item/{id}` liefert für die hergestellten Gegenstände 2679, 2849 und 3577 **200**, unversioniert
  (`static-forever-eu`) wie versioniert (`static-1.60.1_70399-forever-eu`); 274654 bleibt auch versioniert 404 (Ursache
  nicht geprüft). `preview_item` hat denselben Aufbau wie ein Item aus `/equipment` (Qualität, Bindung, Platz, Waffe,
  Werte, Benutzen-Effekte, Haltbarkeit, Stufe, Verkaufspreis); `ArmoryData::tooltip()` liest es unverändert. Genutzt
  ab Roster 0.18.0 für die Tooltips im Rezept-Verzeichnis (Fixtures `item-2679/2849/3577.json`).
- Ganzkörperbild `main-raw`: PNG 1600 × 1200 mit transparentem Grund; Figur des Gildenmeisters bei x 497–940,
  y 414–975 (333 954 Byte). Das Roster schneidet es auf die Figur zu (516 × 628, WebP 22 770 Byte).

## 6. Klassen-, Volks- und Rollen-Symbole (Roster 0.8.4, 2026-12-11)

Eigene Abrufe für die Symbole im Bewerbungsformular (Bewerbungen 0.2.1). Zugangsdaten wie in Abschnitt 1
(Netzwerk-Secret für `oauth.battle.net`, Token nur im Scratchpad); Namespace `static-forever-eu`.
- `GET /data/wow/media/playable-class/{id}` → **200 für alle 9 Klassen**, je ein Asset `key: icon` unter
  `https://render.worldofwarcraft.com/forever-eu/icons/56/<fileDataID>.jpg` (1 → 626008, 2 → 626003, 3 → 626000,
  4 → 626005, 5 → 626004, 7 → 626006, 8 → 626001, 9 → 626007, 11 → 625999), JPEG 56 × 56. Bereinigt in
  `tests/fixtures/blizzard-forever/playable-class-media-1.json`.
- `GET /data/wow/media/playable-race/2` → **404**; `/data/wow/playable-race/{id}` enthält keinen Medienverweis.
  Die API liefert also **keine Volks-Symbole**.
- Volks-Symbole liegen auf Blizzards Bildserver unter den Dateinamen der Spieldateien, im selben Verzeichnis wie die
  Klassensymbole (`…/forever-eu/icons/56/`). Einzeln geprüft (GET ohne Anmeldung): **200** für `race_human_male`,
  `race_orc_male`, `race_dwarf_male`, `race_undead_male`, `race_tauren_male`, `race_gnome_male`, `race_troll_male`;
  **403** (Bildserver-Antwort für unbekannte Dateien) für `race_scourge_male`, `race_orc_female`,
  `race_nightelf_male`, `race_night_elf_male`, `race_nightelf_female`, `race_night-elf_male`, `race_skyborne_male`,
  `race_skyborn_male`, `race_skyborne`, `race_windformer_male`, `race_skyborne_windshaper_male`,
  `race_highborne_male`. Für Nachtelf (4) und die beiden Himmelsgeborenen-Völker (95, 96) ist **kein Symbol
  belegt**; weibliche Varianten fehlen unter `forever-eu`.
- `GET /data/wow/playable-specialization/375` enthält **kein Feld `role`**; `/data/wow/media/playable-specialization/{id}`
  liefert nur das Symbol der Spezialisierung. **Rollen-Symbole (Tank/Heiler/Schaden) gibt es in der API nicht**;
  im Spiel sind sie Teil einer Oberflächen-Textur, nicht der Symboldateien unter `icons/56/`.
- Fraktion der Völker (`/data/wow/playable-race/{id}`): Horde 2 Orc, 5 Untoter, 6 Tauren, 8 Troll,
  96 „Himmelsgeborener der Windformer“; Allianz u. a. 95 „Himmelsgeborener des Hohen Ordens“.
- Anzahl Abrufe: 1 Token, 22 API-Abrufe (dazu 1 ohne Token → 404), 29 Bildserver-Abrufe (≥ 0,5 s Abstand); dazu ein Lauf von
  `CharacterArmory::storeGameIcons()` in der lokalen Instanz (9 Klassenmedien, 16 Bilder).

## 7. Spezialisierungen und Rollen (Roster 0.9.0, 2026-12-11)

Eigene Abrufe für die Auswahl von Spezialisierung und Rolle (Wunsch des Inhabers vom 2026-12-11: „Es sollen nur
valide Kombinationen möglich sein. Am Beispiel meines Paladins sollen als Spezialisierung nur Heilig, Vergeltung oder
Schutz auswählbar sein.“). Zugangsdaten wie in Abschnitt 1; Namespace `static-forever-eu`.

- `GET /data/wow/playable-specialization/index` (`locale=de_DE` und `en_US`) → **27 Spezialisierungen**;
  `GET /data/wow/playable-class/{id}` für die 9 Klassen → je **3 Spezialisierungen** unter `specializations`.
  Inhaltlich unverändert gespeichert in `tests/fixtures/blizzard-forever/specializations*.json` und `playable-class-<id>.json`;
  `GameData::SPECIALIZATIONS` und die Sprachvariablen `wcf.lootandorder.specialization.<id>` prüft der Build dagegen.

  | Klasse | Spezialisierungen (ID Name) |
  |---|---|
  | 1 Krieger | 26 Waffen, 256 Furor, 257 Schutz |
  | 2 Paladin | 594 Heilig, 267 Schutz, 184 Vergeltung |
  | 3 Jäger | 50 Tierherrschaft, 163 Treffsicherheit, 51 Überleben |
  | 4 Schurke | 253 Meucheln, 38 Kampf, 39 Feingefühl |
  | 5 Priester | 613 Disziplin, 56 Heilig, 78 Schattenmagie |
  | 7 Schamane | 375 Elementarkampf, 373 Verstärkung, 374 Wiederherstellung |
  | 8 Magier | 237 Arkan, 8 Feuer, 6 Frost |
  | 9 Hexenmeister | 355 Gebrechen, 354 Dämonologie, 593 Zerstörung |
  | 11 Druide | 574 Gleichgewicht, 134 Wilder Kampf, 573 Wiederherstellung |

- `GET /data/wow/playable-specialization/{id}` für 134, 267 und 594 (wie 375 in Abschnitt 6): **kein Feld `role`**.
  Die API liefert also **keine Rolle je Spezialisierung**.
- Rollen aus anderen Quellen (gelesen 2026-12-11):
  - Blizzard nennt Rollen nur je Klasse und nur für Jäger und Druide („Hunters only have one combat role, damage“;
    Druiden „are fully capable tanks and damage dealers“), nicht je Spezialisierung:
    https://news.blizzard.com/en-us/article/24301515/. Der Artikel zu den Himmelsgeborenen
    (https://worldofwarcraft.blizzard.com/en-us/news/24302071/wow-forever-meet-the-new-skyborne) nennt keine Rollen.
  - Je Spezialisierung nur bei einem Drittanbieter: Tabelle „Specializations & Roles“ von Warcraft Tavern
    (https://www.warcrafttavern.com/forever/guides/classes/). Dort zwei Rollen nur bei Wilder Kampf („Tank/Melee DPS“),
    Verstärkung („Melee DPS/Tank“) und Überleben („Melee DPS/Ranged DPS“, beides Schaden).
- **Entscheidung des Inhabers** (2026-12-11): „dein Vorschlag. Verstärkung Schamane ist kein Tank“. Umsetzung in
  `GameData::SPECIALIZATIONS`: Schutz (Krieger, Paladin) Tank; Heilig (Paladin, Priester), Disziplin und beide
  Wiederherstellungen Heiler; Wilder Kampf **Tank oder Schaden**; alle übrigen Schaden.
- Armory: `specialization_groups` nennt je Baum `specialization.id` (seit Roster 0.9.0 in `ArmoryData::talents()`
  übernommen); daraus der Vorschlag mit den meisten Talentpunkten. Ältere gespeicherte Stände ohne ID werden über die
  Namen in allen installierten Sprachen zugeordnet.
- **Stufe 10 (Bewerbungen 0.2.3):** Laut Inhaber (2026-12-11) legt das offizielle Armory erst ab Stufe 10 ein Profil
  an, „dass dann vermutlich über die API abrufbar ist“. **Nicht selbst geprüft** (kein Charakter unter Stufe 10
  abgefragt); das Formular zeigt deshalb nur einen Hinweis, der Charakter bleibt wählbar.
- Anzahl Abrufe: 2 Index-, 9 Klassen- und 3 Spezialisierungs-Abrufe (Antworten im Scratchpad belegt; Token wie in Abschnitt 1).

## 8. Symbole der Spezialisierungen (Roster 0.20.0, 2026-12-18)

Frage des Inhabers (2026-12-18), ob sich über die angebundene API Symbole der Spezialisierungen abrufen lassen. Eigene
Abrufe: 1 Token (`POST https://oauth.battle.net/token`, Client-Credentials über den Netzwerk-Proxy, HTTP 200,
`expires_in` 86 399 s), Namespace `static-forever-eu`, Region EU.

- `GET /data/wow/media/playable-specialization/{id}` → **HTTP 200 für alle 27 Spezialisierungen** (IDs aus Abschnitt 7).
  Jede Antwort hat genau ein Asset `key: icon` mit `https://render.worldofwarcraft.com/forever-eu/icons/56/<fileDataID>.jpg`
  und `file_data_id`, Aufbau wie bei den Klassen (Abschnitt 6). Inhaltlich unverändert, ohne `_links`, in
  `tests/fixtures/blizzard-forever/playable-specialization-media.json`.
- Bildserver: **27 von 27 Bildern HTTP 200**, JPEG 56 × 56, 1 915–3 124 Byte.
- **Zwei Dateien sind doppelt** (byte-gleich, SHA-256 verglichen): 132292 für Krieger **Waffen (26)** und Schurke
  **Meucheln (253)**, 135920 für Paladin **Heilig (594)** und Priester **Heilig (56)**. Es sind also 25 verschiedene
  Dateien. Innerhalb einer Klasse sind die drei Symbole immer verschieden.

  | Klasse | Spezialisierung → `file_data_id` |
  |---|---|
  | 1 Krieger | 26 → 132292, 256 → 132347, 257 → 132341 |
  | 2 Paladin | 594 → 135920, 267 → 135893, 184 → 135873 |
  | 3 Jäger | 50 → 132164, 163 → 132222, 51 → 132215 |
  | 4 Schurke | 253 → 132292, 38 → 132090, 39 → 132320 |
  | 5 Priester | 613 → 135987, 56 → 135920, 78 → 136207 |
  | 7 Schamane | 375 → 136048, 373 → 136051, 374 → 136052 |
  | 8 Magier | 237 → 135932, 8 → 135810, 6 → 135846 |
  | 9 Hexenmeister | 355 → 136145, 354 → 136172, 593 → 136186 |
  | 11 Druide | 574 → 136096, 134 → 132276, 573 → 136041 |

- Damit bestätigt sich der Nebensatz in Abschnitt 6. Rollen-Symbole liefert die API weiterhin nicht; die eigenen
  Rollen-Symbole des Inhabers bleiben.
- Derselbe Abruf über den Code des Pakets (`CharacterArmory::storeGameIcons()`, lokale Testinstanz, Token nur im
  statischen Cache der Klasse): 27/27 gespeichert (`docs/roster-package.md`, „Tests 0.20.0“).
- Anzahl Abrufe: je Lauf 1 Token, 27 API- und 27 Bildserver-Abrufe (beim Paket 25, geteilte Dateien einmal); gesamt 4
  Läufe (1 manuelle Prüfung, 3 Läufe über das Paket auf der lokalen Testinstanz). Dazu ein Token-Abruf mit den
  erfundenen Test-Zugangsdaten der Instanz, HTTP 401 (der Proxy ersetzt einen vorhandenen `Authorization`-Kopf nicht).
  Antworten und Bilder im Scratchpad, Token nicht gespeichert.

## 9. Symbole der Berufe (2026-12-26, Roster 0.25.0)

Anlass: Frage des Inhabers, ob die Symbole der Berufe über die API kommen. Namespace `static-forever-eu`, `locale=de_DE`.

- `GET /data/wow/media/profession/{id}` → **HTTP 200 für alle 12 Berufe** aus `GameData::PROFESSIONS`, je genau ein Asset `key: icon`
  unter `https://render.worldofwarcraft.com/forever-eu/icons/56/<fileDataID>.jpg`, zwölf verschiedene Dateien. Ohne `_links` in
  `tests/fixtures/blizzard-forever/profession-media.json`.
- `GET /data/wow/profession/{id}` → HTTP 200 für alle 12, mit Feld `media`.
- Bildserver: 12 von 12 Bildern HTTP 200, JPEG 56 × 56.
- Anzahl Abrufe: 1 Token, 24 API- und 12 Bildserver-Abrufe. Das Token lag nur kurz im Scratchpad und ist gelöscht.

## 10. Talentbäume und Talentsymbole (2026-12-27, Roster 0.27.0)

Namespace `static-forever-eu`, `locale=de_DE`. Zahlen und Aufbau im Einzelnen: `docs/roster-0.27.0-plan.md` §3.

- `GET /data/wow/talent-tree/` → HTTP 200, 27 Einträge unter `spec_talent_trees`. Baum- und Spezialisierungs-ID stehen nur in der
  Adresse.
- `GET /data/wow/talent-tree/{Baum}/playable-specialization/{Spezialisierung}` → HTTP 200 für alle 27, je 27 bis 35 KB. Zusammen 467
  Talente mit 1.292 Rängen, jeder Rang mit Beschreibung. `spec_talent_nodes[]`: `id`, `display_row`, `display_col`, `locked_by`,
  `unlocks`, `ranks[].tooltip.talent` und `.spell_tooltip`.
- `display_col` beginnt je Baum bei 1, 7 oder 14. Zwei Voraussetzungen stehen in beiden Richtungen.
- `GET /data/wow/media/spell/{id}` → HTTP 200 mit `key: icon` für alle 467 Zauber, 366 verschiedene Dateien.
- `/profile/wow/character/{slug}/specializations` nennt je Talent `talent.id` und `talent_rank`. Bei 7 Charakteren mit 12 Bäumen
  stimmen die Summen mit `spent_points` überein.
- Aufbau nicht dokumentiert. Passt eine Antwort nicht dazu, verwirft `TalentTreeData::parse()` den ganzen Baum.

## 11. Quests und Dungeon-Siege (2026-12-27, Roster 0.28.0)

Namespace `profile-forever-eu` und `static-forever-eu`, `locale=de_DE`, 7 Gildencharaktere. Zahlen und Folgerungen:
`docs/roster-0.28.0-plan.md` §3.

- `GET /profile/wow/character/{slug}/quests` → `in_progress[]` mit `id`, `name`, `key`; `completed` ist nur ein Verweis. 8 bis 34
  offene Quests je Charakter. **Die Namen sind immer englisch**, auch mit `locale=de_DE`. Kein Fortschritt, keine Stufe.
- `GET /data/wow/quest/{id}` → 99 von 99 mit HTTP 200: `title` in der angefragten Sprache, `area` (94) oder `category` (5), `type` bei
  21 (81 „Dungeon“, 1 „Elite“, 41 „PvP“). Quest 99187 ist eine Dungeon-Quest ohne Gebiet, ihre Kategorie ist eine Klasse.
- `GET /profile/wow/character/{slug}/achievements/statistics` → Kategorie 14807, Unterkategorie 14821 „Boss-Kills“ mit `id`, `name`,
  `quantity`, `last_updated_timestamp` (Millisekunden). Ohne Siege fehlt die Kategorie. Namen: de „Siege über X (Y)“, en „X kills (Y)“.
- `last_updated_timestamp` taugt nur als Tag. **Ungeklärt:** ob Raidbosse hier erscheinen.
- **Ein höherer Wert bringt einen neuen Zeitpunkt** (Vergleich 2026-12-27 abends mit 2026-12-28, 7 Charaktere): Bei 8 von 8 gestiegenen Werten war auch der
  Zeitpunkt neu, bei 35 weiteren änderte er sich ohne neuen Wert. An einem Endgegner war es noch nicht zu beobachten (kein neuer Sieg); der Zeitpunkt
  eines unveränderten Siegs blieb trotz neuem Login gleich. Folgerung: Bei Anzahl 1 ist es der Tag des Siegs, bei mehr der des letzten.
- Beides ändert sich nur mit einem neuen `last_login_timestamp` (5 von 5 geprüften Charakteren).

## 12. Alter der Gildenliste (2026-12-28, Roster 0.29.2)

Anlass: Der Inhaber hatte den Rang eines Charakters am 27.12. im Spiel geändert, das Roster zeigte am 28.12. um 10:41 Uhr noch den alten.
Namespace `profile-forever-eu`, Zeiten in UTC.

| Abruf | `Last-Modified` | Stufe | `rank` |
|---|---|---|---|
| 28.12. 09:43:58, `/data/wow/guild/loot-and-order/roster` | 27.12. 12:00:22 | 16 | 6 |
| 28.12. 09:44:00, `/profile/wow/character/{slug}` | 27.12. 21:27:27 (= `last_login_timestamp`) | 17 | – |
| 28.12. 12:32:45, Roster | 28.12. 11:50:29 | 17 | 5 |

- **Die Gildenliste kann fast einen Tag alt sein**, das Profil ist nach dem Ausloggen aktuell. Gildenobjekt und Gilden-Aktivität
  hatten um 09:44 denselben `Last-Modified` wie das Roster.
- Zwischen den zwei gesehenen Ständen liegen 23 Stunden 50 Minuten. **Ein fester Takt ist damit nicht belegt** (ein einziger Abstand), eine Angabe
  von Blizzard dazu nicht gefunden. Im Forum nennt ein Nutzer (nicht als Blizzard gekennzeichnet) „fixed time windows“
  ([2021](https://us.forums.blizzard.com/en/blizzard/t/guild-roster-information-long-time-update/19717)) und 4 Stunden
  ([2025](https://us.forums.blizzard.com/en/blizzard/t/guild-api-broke/56547)); die 4 Stunden passen nicht zu dieser Messung.
- `Cache-Control: public, max-age=10800` an Roster, Gilde und Aktivität; ein anderer `locale` lieferte denselben Stand.
- Der Rang steht nur in der Gildenliste, das Profil enthält ihn nicht. Schneller geht es über die API also nicht.

## 13. Auktionshaus und Regelwerk (2026-12-27 und 28, Roster 0.30.0)

Namespace `dynamic-forever-eu`, `locale=de_DE`. Zahlen und Folgerungen: `docs/roster-0.30.0-plan.md` §3 und §4.

- `GET /data/wow/ruleset/{id}` → `name` und `status` mit `type` und `name`. Regelwerk 2 ist „Normal“, beobachtet ist nur `UP` / „Verfügbar“.
- `GET /data/wow/ruleset/{id}/auctions/` → Regelwerke 1 (PvP), 2 (Normal) und 3 (Rollenspiel) nennen dieselben 15 Häuser. **Haus 114** gehört zur Horde auf
  „Normal“, vom Inhaber im Spiel an vier Preisen bestätigt (2026-12-28).
- `GET /data/wow/ruleset/{id}/auctions/{haus}` und `…/{haus}/commodities` → `auctions[]`. Ein Gegenstand steht nur in einer der beiden Listen, beide sind nötig.
  Ausgepackt 17,6 und 10,2 MB, mit gzip 1,87 und 1,16 MB.
- Angebote mit `bonus_lists`, `modifiers` oder `context` sind Varianten mit anderen Werten; das Roster lässt sie aus, ebenso reine Gebote.
- `If-Modified-Since` mit dem Wert aus `Last-Modified` → 304 ohne Inhalt, solange Blizzard keine neuen Daten hat.
- **Namen zu vielen Nummern** (Roster 0.31.0): `GET /data/wow/search/item?namespace=…&_pageSize=250&id=1||2||3` (`|` als `%7C`) → `results[].data` mit `id`, `name` in allen
  Sprachen und `quality.type`. 100 und 250 Nummern je Anfrage gehen, 500 ergibt HTTP 403. Unbekannte Nummern fehlen einfach.
- **`static-forever-eu` kennt nicht alle Gegenstände:** 3.125 von 7.459 angebotenen fehlen (Einzelabruf 404), vor allem Rüstungen und Waffen. `static-classic1x-eu` nennt
  2.859 davon, 266 keiner. `media/item/{id}` in `static-forever-eu` liefert trotzdem das Symbol (20 von 20).
- **Die API nennt keine Händler.** `purchase_price` am Gegenstand steht auch bei Waren, die kein Händler führt.

## 14. Verzeichnis aller Gegenstände (2026-12-28, Roster 0.32.0)

- **Alle Gegenstände der Reihe nach:** `GET /data/wow/search/item?namespace=…&orderby=id&_pageSize=1000&id=(NACH,]` (Klammern und Komma kodiert), mit `NACH` = letzte gelesene Nummer. Eine leere
  Liste ist das Ende. Eine obere Grenze geht als `(NACH,VOR)`. Eine Seite hat ausgepackt rund 1,9 MB.
- **Umfang ohne namenlose Einträge und „Monster -“:** `static-forever-eu` 16.688, dazu 4.884 nur in `static-classic1x-eu` unter 190000. 38 Abrufe, drei Läufe mit rund 20, 22 und 6 Sekunden.
- Ab Nummer 190000 kennt Classic nur Gegenstände der Saison (5.124).
- **Namenssuche:** `name.de_DE=…` findet nur ganze Wörter.
- **Werte:** `/data/wow/item/{id}` in Forever stimmt mit der getragenen Ausrüstung überein (45 von 45 Stücken), in Classic nur bei 11 von 28. Für viele getragene Stücke antwortet Forever mit
  404; die Ausrüstung des Charakters enthält deren Werte trotzdem.
- **Zufallszusatz:** Stücke wie „… des Adlers“ haben in der Ausrüstung eine `bonus_list`; Nummer und Name im Verzeichnis sind die des Grundgegenstands.
- **Symbole:** `media/item/{id}` in Forever für alle 77 geprüften Stücke.

## 15. Verzeichnis aller Quests (2026-12-29, Roster 0.33.0)

- **Keine Suche für Quests.** Vollständig sind nur die Gruppen: `GET /data/wow/quest/{type|area|category}/index`, dann `…/{type|area|category}/{id}` mit `quests[]` (`id`, `name`).
- **Umfang `static-forever-eu`:** 7.024 Quests, davon 196 ohne Namen und 15 mit internem Namen, bleiben 6.813. Drei haben weder Gebiet noch Kategorie.
- **Arten:** Dungeon 603, Elite 454, Schlachtzug 453, PvP 215, Legendär 1; die übrigen haben keine.
- **Angaben:** `GET /data/wow/quest/{id}` mit `description`, `requirements` und `rewards` (Erfahrung, Geld, Gegenstände, Ruf). 1.161 von 1.161 erhaltenen Antworten verweisen in
  `_links.self.href` auf `static-forever-eu`. Mengen der Gegenstände nennt Blizzard nicht.
- **Drosselung:** 20 parallele Abrufe führten zu HTTP 429 (339 von 1.500); das Roster fragt höchstens 10 Gruppen zugleich ab.

## 16. Questgeber, Abgabeort und Karte (2026-12-29)

Geprüft auf die Frage, ob sich Questgeber und Abgabeort mit Koordinaten und Kartenausschnitt zeigen lassen. Nur lesende Abrufe, `static-forever-eu`, Build 1.60.1.

- **Quests:** 400 abgerufen (die 25 der Guides und 375 zufällige), alle HTTP 200. Kein Feld für Questgeber, Abgabe oder Koordinaten. Ein Gebiet haben 313 von 400.
- **NPCs, Zonen, Karten:** `creature/index`, `creature/10182`, `map/index`, `zone/index`, `region/index`, `game-object/index` und `search/map` antworten mit 404. `search/creature` liefert keine Treffer,
  `journal-instance/index` und `journal-encounter/index` sind leer.
- **Kartenbilder:** Blizzards Rechts-FAQ erlaubt Material nur privat und nichtkommerziell und nicht verändert. Ob ein zugeschnittener Ausschnitt auf der Gildenseite darunterfällt, ist nicht geklärt.
- **Andere Quellen:** Method und Warcraft Tavern nennen für die Einstimmung (Horde) Koordinaten, nicht immer gleiche (Emberstrife: 55,0 / 84,0 und 56,2 / 86,4). Die Datenbank des Addons „All The Things“ steht laut
  Websuche unter der MIT-Lizenz; Lizenz, Abdeckung und Abgabeorte sind nicht geprüft.

## 17. Ruf (2026-12-30, Roster 0.38.0)

Namespace `profile-forever-eu` und `static-forever-eu`, `locale=de_DE`, 7 Gildencharaktere. Zahlen: `docs/roster-0.38.0-plan.md`, Abschnitt „Befunde“.

- `GET /profile/wow/character/{slug}/reputations` → `reputations[]` mit `faction.id`, `faction.name` und `standing` (`raw`, `value`, `max`, `tier`, `name`); 7 von 7 mit HTTP 200. Namen der Stufen deutsch, Ortsnamen englisch.
- `tier` 0 (Hasserfüllt) bis 7 (Ehrfürchtig). Neutral mit 0 Punkten kommt vor (2 von 66 Einträgen). Fraktion 2807 hat im Verzeichnis keinen Namen.
- **Nicht beobachtet:** Feindselig, Unfreundlich und Ehrfürchtig; der Wert von `max` bei Ehrfürchtig ist deshalb nicht belegt, die Anzeige kommt dort ohne ihn aus.

## 18. Erledigte Quests, Verzauberungen und Haltbarkeit (2026-12-30, Roster 0.39.0)

Namespace `profile-forever-eu`, 7 Gildencharaktere. Zahlen: `docs/raid-readiness-plan.md`, Abschnitt „Befunde“.

- `GET /profile/wow/character/{slug}/quests/completed` → `character.id` und `quests[]` mit `id` und `name` (Name englisch); 7 von 7 mit HTTP 200, 8 bis 122 KB, größte Liste 834 Quests.
- `/equipment`: dauerhafte Verzauberung = `enchantments[].enchantment_slot.type` `PERMANENT`. `durability.value` ist der aktuelle Wert, den **Höchstwert nennt nur der Text** `durability.display_string` („Haltbarkeit 94 / 100“).
- **Nicht beobachtet:** ein Charakter mit einem erledigten Schritt der Einstimmung für Onyxias Hort (höchster Charakter Stufe 53). Quest „Für die Horde!“ gibt es unter 4974 und 85883; welche Nummer die Liste nennt, ist nicht belegt, das Paket nimmt beide.
