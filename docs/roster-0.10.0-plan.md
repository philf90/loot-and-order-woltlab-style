# Roster 0.10.0: Plan (Berufe-Verzeichnis, Stufe zur Höchststufe, Aufstiege)

Stand: **2026-12-11**. Status: **freigegeben** („Ja, Plan freigegeben, Roster 0.10.0 umsetzen“), **umgesetzt und lokal
getestet** (`docs/roster-package.md` „Versionshinweise 0.10.0“ und „Tests 0.10.0“, mit den Abweichungen dort) und auf der
Testinstanz installiert (Abschnitt „0.10.0 auf der Testinstanz“), vom Inhaber abgenommen, veröffentlicht (PR #20) und auf der Zielseite installiert (alles 2026-12-11). Grundlage: Bewertung der Prio-3-Anzeigen
(`docs/guild-plugins-open-items.md` O4) und die Entscheidungen des Inhabers vom 2026-12-11: „Entscheidungen alle wie
vorgeschlagen, Plan für Roster 0.10.0 erstellen“.

Kennzeichnung: **geprüft** = im Quelltext (Repository oder Core 6.2.9) oder in einer API-Antwort selbst belegt;
**offen** = nicht geprüft oder erst bei der Umsetzung zu klären.

## 1. Umfang

| Nr. | Baustein | Entscheidung (2026-12-11) |
|---|---|---|
| B1 | Seite „Berufe“: Verzeichnis nach Beruf | in 0.10.0 |
| L1 | Stufe im Verhältnis zur Höchststufe im Roster | in 0.10.0; Höchststufe als ACP-Option, Vorgabe 60 |
| L2 | Aufstiege: wer ist wann aufgestiegen | in 0.10.0; Aufbewahrung 30 Tage |
| – | Sichtbarkeit | wie das Roster: Gruppenrecht `user.lootandorder.canViewRoster` |
| – | Ort | Seite „Berufe“ unter „Mitglieder“; Aufstiege im Roster und als Box im Dashboard |
| B2 | Rezeptsuche mit deutschen Rezeptnamen (202 statische Abrufe) | **nicht** in 0.10.0, danach (eigener Plan) |

Nicht im Umfang: L3 Erfahrungsbalken, E1 Gilden-Erfolge, E2 Gildenchronik, E3 „Letzte Aktivitäten“.

Nur das Roster-Paket ändert sich. Das Bewerbungspaket braucht keine neue Version: Es nutzt `ArmoryData` und
`ArmoryView` aus dem Roster-Paket und bekommt die deutschen Berufsnamen dadurch mit (s. 3.2).

## 2. Befunde aus dem Code, die den Plan bestimmen

1. **Die Stufe wird an drei Stellen geschrieben (geprüft):**
   - `CharacterStore::applyGuildRoster()`: Gildenabgleich, stündlich.
   - `CharacterStore::upsertCharacters()`, aufgerufen von `ProfileRefresh::applyProfile()`. Das geschieht bei der
     7-Tage-Auffrischung und **bei jedem Armory-Abruf** (`CharacterArmory::refresh()` ruft `applyProfile()` auf), also
     etwa alle 45 Minuten.
   - `CharacterStore::upsertCharacters()` bei der Battle.net-Verknüpfung (`CharacterStore.class.php` Zeile 273).

   Folge für L2: Ein Vergleich nur im Gildenabgleich würde Aufstiege verpassen, die vorher ein Armory-Abruf
   geschrieben hat. Der Vergleich gehört deshalb in beide Schreibwege von `CharacterStore`.
2. **Armory-Version (geprüft):** `ArmoryData::VERSION` (1) prüfen zwei Stellen:
   - `CharacterArmory::read()` im Roster;
   - `ApplicationArmory::read()` im Bewerbungspaket.

   Eine neue Version würde die gespeicherten Armories offener Bewerbungen bis zu ihrer nächsten Auffrischung (alle
   7 Tage, `ApplicationRules::needsArmoryRefresh()`) als „keine Daten“ zeigen. **Deshalb bleibt die Version 1.** Die
   Berufs-ID kommt als zusätzliches Feld dazu. Ältere Daten ohne ID bleiben gültig und zeigen bis zum nächsten Abruf
   den Namen aus der API. Das korrigiert die Annahme in O4, B1 brauche ein Format in Version 2.
3. **Berufsdaten (geprüft, API 2026-12-11):**
   - `/professions` liefert je Beruf `profession.id` und je Stufe `skill_points`, `max_skill_points` und
     `known_recipes`.
   - Die Namen kommen trotz `locale=de_DE` englisch.
   - `/data/wow/profession/index` (`static-forever-eu`, de_DE) liefert 12 Berufe mit deutschem Namen: 129, 164, 165,
     171, 182, 185, 186, 197, 202, 333, 356, 393. Dazu kommt 2933 ohne Namen.
4. **Dashboard (geprüft, Core 6.2.9):** Die Seite `com.woltlab.wcf.Dashboard` gibt es (`page.xml`, Typ `text`, URL
   `dashboard`). Core-Boxen wie „Letzte Aktivitäten“ sind per `visibilityExceptions` genau dort sichtbar (`box.xml`).
   **Offen:** ob das Dashboard auf der Zielseite die Startseite ist.
5. **Keine Box-Infrastruktur im Paket (geprüft):** `package.xml.in` hat bisher weder `box` noch `objectType`. Beide
   PIPs kommen dazu, für den Box-Controller (Definition `com.woltlab.wcf.boxController`).

## 3. Umsetzung

### 3.1 Daten

- **Neue Tabelle `wcf1_lootandorder_character_level_up`** (`install_de.pf90.lootandorder.roster.php`, idempotent wie
  bisher):
  - Spalten: `levelUpID` (Primärschlüssel), `characterID` (Fremdschlüssel, CASCADE), `oldLevel`, `newLevel`, `time`.
  - Indizes auf `time` und `characterID`.
- **Neue Tabelle `wcf1_lootandorder_character_profession`:**
  - Spalten: `characterProfessionID` (Primärschlüssel, für Grid View und `DatabaseObject`), `characterID`
    (Fremdschlüssel, CASCADE), `professionID`, `name` (Name aus der API als Rückfall), `skill`, `maxSkill`, `isPrimary`
    (Haupt- oder Nebenberuf), `time`.
  - Eindeutiger Index auf (`characterID`, `professionID`); Index auf `professionID`.
- **Neue ACP-Option `lootandorder_max_level`:** Kategorie `lootandorder.guild`, Typ `integer`, Vorgabe 60, Grenzen
  1–255 (die Spalte `level` ist `tinyint(3)`).
- **Deutsche und englische Berufsnamen:** Sprachvariablen `wcf.lootandorder.profession.<id>` für die 12 Berufe, nach
  dem Muster der Spezialisierungen (`GameData`, ab 0.9.0).
  - Quelle: Fixtures `profession-index-de.json` und `profession-index-en.json`. Das sind zwei einmalige statische
    Abrufe, nur Spieldaten. Die englischen Namen von 197 und 202 kommen in keiner gespeicherten Antwort vor, deshalb
    braucht es den zweiten Abruf.
  - Der Build prüft die Sprachvariablen gegen die Fixtures, wie `game-data-test.php` die Spezialisierungen prüft.
  - Zur Laufzeit gibt es **keine** zusätzlichen Abrufe.

### 3.2 B1 Berufe-Verzeichnis

1. **`ArmoryData::professions()`:** zusätzlich `id` (`profession.id`) je Beruf; der Test kommt in
   `armory-data-test.php`.
2. **`CharacterArmory::refresh()`:**
   - Nach dem Speichern der Armory ersetzt der Abruf die Berufszeilen des Charakters in einer Transaktion: erst
     löschen, dann einfügen.
   - Fehlt die Antwort (404), gilt das als „keine Berufe“.
   - Schlägt der Abruf fehl (`BlizzardApiException`), bleiben die alten Zeilen.
   - Nur Roster-Charaktere: `ApplicationArmory` schreibt nicht in diese Tabelle, Bewerber erscheinen nicht im
     Verzeichnis.
3. **Löschung:** `CharacterArmory::deleteExpired()` löscht auch Berufszeilen ohne neuen Abruf seit 30 Tagen (wie die
   Armory). Mit dem Charakter gehen sie per Fremdschlüssel.
4. **Seite `LootAndOrderProfessionListPage`:**
   - Aufbau als `AbstractGridViewPage` mit `LootAndOrderProfessionGridView`, wie das Roster.
   - Spalten: Beruf (Filter als Auswahl), Charakter (Verweis auf die Armory), Fertigkeit (`skill`/`maxSkill` mit
     Balken, sortierbar), Haupt- oder Nebenberuf, Spieler.
   - Nur Gildenmitglieder (`guildRank IS NOT NULL`).
   - Recht `user.lootandorder.canViewRoster`, geprüft in `isAccessible()` wie beim Roster.
5. **Einbindung:** `page.xml` (`de.pf90.lootandorder.roster.ProfessionList`) und `menuItem.xml` unter
   `com.woltlab.wcf.MembersList`.
6. **Armory:** `ArmoryView::professions()` zeigt den Namen aus der Sprachvariable, wenn die ID bekannt ist, sonst den
   API-Namen. Damit ist der Nebenbefund behoben („Mining“ statt „Bergbau“), auch in der Armory der Bewerbungen.

### 3.3 L1 Stufe zur Höchststufe

Die Spalte „Stufe“ im Roster (`LootAndOrderRosterGridView`) zeigt die Zahl wie bisher und darunter einen schmalen
Balken: Stufe ÷ `lootandorder_max_level`, höchstens 100 %. Sortierung und Filter bleiben. Der Balken ist
`aria-hidden`, die Zahl bleibt der Inhalt.

### 3.4 L2 Aufstiege

1. **Erfassen:** In `applyGuildRoster()` und `upsertCharacters()` liest der Code vor dem Schreiben die bisherigen Stufen
   der betroffenen Charaktere (je Region und Blizzard-ID). Danach schreibt er für jeden Charakter mit
   `0 < alte Stufe < neue Stufe` einen Eintrag, in derselben Transaktion.
   - Neue Charaktere bekommen keinen Eintrag.
   - Ein Sprung über mehrere Stufen ergibt einen Eintrag (z. B. 17 → 19).
   - Für sinkende Stufen gibt es keinen Eintrag.
2. **Genauigkeit:** Der Zeitpunkt ist der Abruf, der die neue Stufe zuerst sah. Das ist bei Gildenmitgliedern etwa
   eine Stunde (Gildenabgleich) oder 45 Minuten (Armory).
3. **Löschen nach 30 Tagen:** `ProfileRefresh` (stündlich, dort laufen schon die 30-Tage-Löschungen) löscht Einträge
   mit `time` älter als 30 Tage. Mit dem Charakter gehen sie per Fremdschlüssel.
4. **Box „Aufstiege“:**
   - `box.xml`, Box-Controller `LootAndOrderLevelUpBoxController` (Object Type in `objectType.xml`), Template.
   - Inhalt: die letzten Aufstiege der Gildenmitglieder aus den letzten 30 Tagen, neueste zuerst, Vorgabe 10 Einträge.
     Je Eintrag Klassensymbol, Charakter (Verweis auf die Armory), „Stufe 24 → 25“ und Zeit.
   - Ohne Recht oder ohne Einträge zeigt die Box nichts.
   - Sichtbar per Vorgabe auf dem Dashboard und auf dem Gilden-Roster (`visibilityExceptions`), Position
     `sidebarRight`. Über die Box-Verwaltung des Core im ACP (Menüpunkt `wcf.acp.menu.link.cms.box.list`) anderen Seiten zuordenbar.
5. **Kein Verlauf vor dem Update:** Erste Einträge entstehen beim ersten Aufstieg nach der Installation.

### 3.5 Version, Doku, Lizenz

- `release.conf`: `RO_VERSION=0.10.0`.
- Versionshinweise und Tests in `docs/roster-package.md`; Stand in README und ROADMAP; O4 in
  `docs/guild-plugins-open-items.md`.
- `package.xml.in` bekommt `box.xml` und `objectType.xml` (Installation und Update).
- Keine neuen Bilder; die Lizenz bleibt.

## 4. Tests

| Test | Was | Wo |
|---|---|---|
| `armory-data-test.php` | Berufs-ID aus den Fixtures m01/m03/m07; Daten ohne ID bleiben lesbar | Build |
| `game-data-test.php` (erweitert) oder neuer Test | Berufsnamen de/en gegen beide Fixtures | Build |
| `character-store-test.php` (erweitert) | Aufstiege: neue Charaktere ohne Eintrag, 17 → 19 ein Eintrag, sinkende Stufe ohne Eintrag, beide Schreibwege, 30-Tage-Löschung | lokale Testinstanz, Transaktion zurückgerollt |
| `armory-refresh-test.php` (erweitert) | Berufszeilen ersetzt; 404 leert; Fehler lässt alte Zeilen | lokale Testinstanz |
| Lint, `php -l`, SCSS, `releases.sh check`, `SHA256SUMS` | wie bisher | Build/CI |
| Testinstanz (nach Freigabe) | Update 0.9.0 → 0.10.0; Seite „Berufe“ mit Filter; Roster-Balken; Box auf Dashboard und Roster; Gast ohne Zugriff; Armory deutsch; Bewerbungs-Armory unverändert lesbar | https://woltlab.pf90.de |

## 5. Abnahmekriterien

1. Das Update von 0.9.0 läuft ohne Fehler. Bestehende Armories (Roster und Bewerbungen) bleiben sichtbar.
2. „Berufe“ steht unter „Mitglieder“ und ist mit dem Roster-Recht sichtbar, für Gäste nicht. Die Seite listet je
   Gildenmitglied und Beruf eine Zeile, lässt sich nach Beruf filtern und nach Fertigkeit sortieren und zeigt
   deutsche Namen.
3. Spätestens nach dem ersten Armory-Lauf für alle Mitglieder ist das Verzeichnis gefüllt (bei 7 Mitgliedern ein Lauf
   zu höchstens 10 Charakteren). Bis dahin zeigt die Seite einen Hinweis statt einer leeren Tabelle.
4. Die Roster-Spalte „Stufe“ zeigt Zahl und Balken. Eine Änderung von `lootandorder_max_level` im ACP ändert den
   Balken.
5. Ein Aufstieg erscheint nach dem nächsten Gildenabgleich oder Armory-Abruf in der Box, auf dem Dashboard und im
   Roster. Nach 30 Tagen ist er gelöscht.
6. Es gibt keine zusätzlichen Abrufe bei der Blizzard-API im Betrieb (Ausnahme: die zwei einmaligen Abrufe für die
   Fixtures bei der Entwicklung).
7. Die Armory zeigt deutsche Berufsnamen, wenn das Forum Deutsch als Standardsprache hat.

## 6. Ablauf und Freigaben

1. Umsetzung in Commits nach Bausteinen: Daten, L2, B1, L1, Box, Version/Doku. Lokale Tests nach jedem Schritt.
2. Zwei statische API-Abrufe (Berufsliste de/en) für die Fixtures, nur lesend.
3. Push auf den Arbeitszweig, CI grün. Release erst nach Merge (GitHub Actions).
4. **Freigabe nötig:** Installation auf der Testinstanz; danach Abnahme; danach PR; danach Installation auf der
   Zielseite. Jede Freigabe gilt nur für ihren Schritt (AGENTS.md).

## 7. Offen

- Ob das Dashboard die Startseite der Zielseite ist (nicht geprüft). Ist es das nicht, sieht man die Box per Vorgabe
  nur auf dem Dashboard (`/dashboard`) und im Roster; im ACP lässt sie sich anderen Seiten zuordnen.
- Höchststufe 60 ist ein Indiz aus den Klassen-Erfolgen, keine Bestätigung von Blizzard; deshalb ist sie eine Option.
- Ob die Sprachvariablen für Berufe auch die id 2933 (ohne Namen) brauchen. Vorschlag: nein, unbekannte IDs zeigen den
  API-Namen.
- Aufwand: Schätzung kleiner als 0.9.0 (kein Formular), neu sind zwei Tabellen, eine Seite und eine Box.
