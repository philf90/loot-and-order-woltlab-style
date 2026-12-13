# Roster 0.15.0: Plan (Gruppe für Gildenmitglieder, Weg C)

Stand: **2026-12-13**. Status: **umgesetzt und lokal getestet** (Ergebnisse: `docs/roster-package.md` „Versionshinweise
0.15.0“ und „Tests 0.15.0“); Auf der Testinstanz installiert und Option gesetzt 2026-12-13 (`docs/roster-package.md` „0.15.0 auf der
Testinstanz“); Zielseite: installiert und eingestellt 2026-12-13 („0.15.0 auf der Zielseite“). Grundlage: `docs/guild-member-group.md` (Vergleich der Gruppenrechte,
Vorschlag „Gildenmitglied“, Wege A–H) und die Entscheidungen des Inhabers vom 2026-12-13:

| Nr. | Frage | Entscheidung |
|---|---|---|
| 1 | Name der Gruppe | „Gildenmitglied“ |
| 2 | Weg | **C**: das Roster-Paket weist die Gruppe zu und entzieht sie |
| 3 | Zählt eine Offiziers-Zuordnung ohne Battle.net? | ja, „dann ist es identisch zu heute“ (wie Trophäe „Unter dem Banner“) |
| 4 | „Testgruppe Raid (QS)“ auf der Testinstanz | löschen |
| 5 | 18 abweichende ACP-Optionen ohne Gruppenrechte | nicht angleichen |

Kennzeichnung: **geprüft** = im Quelltext (Repository oder Core 6.2.9, Commit `a0c961b`) selbst belegt; **offen** =
erst bei der Umsetzung oder im Test zu klären.

## 1. Befunde (geprüft)

1. Mitgliedschaft ist heute über `TrophyConditionSql::guildCharacters(1)` festgelegt: Benutzer mit mindestens einer
   Zeile in `wcf1_lootandorder_character_to_user`, deren Charakter `guildRank IS NOT NULL` hat; beide
   Verifikationsarten (`battlenet`, `officer`). Gebannte oder nicht freigeschaltete Benutzer werden dort nicht
   ausgeschlossen, ebenso nicht in der Core-Zuweisung (`UserGroupAssignmentHandler`) und im Trophäen-Abgleich
   (`TrophyConditionHandler`). Entscheidung 3 verlangt dieselbe Menge, also ebenfalls ohne diese Filter.
2. Die Menge ändert sich nur über `CharacterStore`:
   `applyGuildRoster()` (Rang setzen und entziehen, Offiziers-Zuordnungen rangloser Charaktere löschen),
   `linkBattleNetAccount()`, `unlinkBattleNetAccount()`, `assignCharacterByOfficer()`, `removeOfficerAssignment()`,
   `deleteExpired()` (Charakter gelöscht, Zuordnung per Fremdschlüssel `ON DELETE CASCADE`). `upsertCharacters()`
   schreibt `guildRank` nicht; `deleteOrphans()` löscht nur Charaktere ohne Benutzer. Ein gelöschter Benutzer verliert
   Zuordnungen und Gruppen über die Fremdschlüssel des Core bzw. des Pakets.
3. Aufrufer: Gilden-Cronjob (`@hourly`), ACP-Knopf „Gilde jetzt abgleichen“, Battle.net-Verknüpfung (danach
   `GuildRosterSync::run()`), Trennen, ACP-Formular „Charakter zuordnen“, ACP-Aktion „Zuordnung entfernen“,
   `ProfileRefresh::run()` (Cronjob, ruft `deleteExpired()`).
4. Core-Werkzeuge: `UserAction` mit `addToGroups` (Parameter `groups`, `deleteOldGroups`, `addDefaultGroups`) und
   `removeFromGroups` (Parameter `groups`). Beide setzen danach den Gruppen-Cache aller Benutzer zurück
   (`UserEditor::resetCache()`) und aktualisieren Rang und Online-Markierung (`updateUserRank`,
   `updateUserOnlineMarking`), `addToGroups` prüft zusätzlich die automatischen Zuweisungen des Core.
5. Optionstyp des Core `userGroup` ist eine Mehrfachauswahl (Kästchen); eine Einfachauswahl braucht einen eigenen
   Optionstyp. Fehlermeldungen der Optionsseite: `{$langPrefix}error.<Typ>` (`optionFieldList.tpl`), für Optionen
   also `wcf.acp.option.error.<Typ>`.
6. `UserGroup::isAdminGroup()` erkennt nur Gruppen, die alle Gruppen verwalten dürfen; „Offizier“ (ACP-Zugang für die
   Charakter-Zuordnung) wäre damit keine Admin-Gruppe. Strenger und einfach prüfbar: eigene Werte der Gruppe für
   Gruppenrechte `admin.*` und `mod.*`. Live (Abzug 2026-12-13): „Registrierte Benutzer“ 0 solche Rechte,
   Administratoren 130, Moderatoren 57, Offizier 59.

## 2. Umsetzung

### 2.1 Option „Gruppe für Gildenmitglieder“

- `lootandorder_guild_member_group` in der Kategorie `lootandorder.guild`, Vorgabe `0` (aus).
- Eigener Optionstyp `lootAndOrderGuildMemberGroup`: Auswahlliste „keine“ plus alle **geeigneten** Gruppen:
  - Typ „Sonstige“ (`UserGroup::OTHER`, also nicht Jeder, Gäste, Registrierte Benutzer, Inhaber),
  - keine Admin-Gruppe (`isAdminGroup()`),
  - kein eigener Wert ungleich `0`, `-1` oder leer bei einem Gruppenrecht `admin.*` oder `mod.*` (Vorgabe O2).
- Speichern einer ungeeigneten Gruppe wird abgelehnt (Fehlermeldung an der Option). Ist die gespeicherte Gruppe
  inzwischen ungeeignet oder gelöscht, zeigt die Liste sie mit Hinweis und der Abgleich ändert nichts.

### 2.2 Abgleich `GuildMemberGroupSync`

- Soll-Menge: `SELECT DISTINCT c2u.userID FROM <GUILD_CHARACTERS>` (dieselbe Bedingung wie die Trophäe), nur
  vorhandene Benutzer.
- Ist-Menge: Mitglieder der gewählten Gruppe (`wcf1_user_to_group`).
- Fehlende hinzufügen (`UserAction::addToGroups`, ohne Standardgruppen, ohne Löschen alter Gruppen), überzählige
  entfernen (`UserAction::removeFromGroups`).
- **Die Gruppe gehört dem Plugin:** Wer die Bedingung nicht erfüllt, wird entfernt, auch wenn ein Administrator ihn
  von Hand hinzugefügt hat. Entscheidung 3 macht die Gruppe deckungsgleich mit der Bedingung; eine Ausnahme per Hand
  bräuchte eine zweite Gruppe.
- Wechsel der Option auf eine andere Gruppe: Die bisherige Gruppe behält ihre Mitglieder (das Plugin merkt sich keine
  frühere Gruppe); im ACP-Hinweis zur Option beschrieben.
- Ergebnis als Status in der Registry (Zeit, Ergebnis, Gruppe, Mitglieder, hinzugefügt, entfernt; keine Namen),
  angezeigt in der ACP-Übersicht „Charaktere (Loot & Order)“ im Abschnitt Gildenabgleich.
- Auslöser: alle Aufrufer aus Befund 3, jeweils nach der Änderung. Der stündliche Gilden-Cronjob gleicht immer ab
  (auch wenn der Roster-Abruf scheitert oder abgeschaltet ist), damit auch eine neu gewählte Gruppe spätestens nach
  einer Stunde gefüllt ist; der ACP-Knopf sofort. Ein Fehler im Abgleich wird protokolliert und bricht die
  auslösende Aktion nicht ab.

### 2.3 Sonstiges

- Sprache de/en: Option, Beschreibung, Fehler, „keine“, Hinweis „ungeeignet“, Status in der Übersicht.
- `release.conf` 0.15.0, Versionshinweise und Tests in `docs/roster-package.md`. Keine Datenbankänderung.
- Kein Gruppenrecht, keine neue Seite.

## 3. Tests (lokal)

1. Build (`scripts/build-roster.sh`) mit allen bisherigen Prüfungen.
2. Integrationstest `tests/roster/guild-member-group-test.php` (Transaktion, zurückgerollt): leere Option, ungeeignete
   Gruppen (Typ USERS, Admin, Moderation, eigenes `admin.*`-Recht), geeignete Gruppe; Hinzufügen per Battle.net und per
   Offizier, Entfernen nach Rangverlust, Trennen, Entfernen der Offiziers-Zuordnung, von Hand hinzugefügtes Mitglied
   wird entfernt, wiederholter Lauf ändert nichts, Menge gleich `guildCharacters(1)`.
3. Update 0.14.0 → 0.15.0 auf einer frischen lokalen Instanz über das ACP; Option im ACP (Auswahl, Ablehnung einer
   ungeeigneten Gruppe), ACP-Knopf, Status in der Übersicht, Rechte eines Mitglieds nach dem Abgleich.

## 4. Danach (je mit eigener Freigabe)

- Installation auf der Testinstanz, Option auf „Gildenmitglied“ (dort ID 8, angelegt 2026-12-13), Nachweis.
- Zielseite: Gruppe „Gildenmitglied“ anlegen (Kopie von „Registrierte Benutzer“), Paket installieren, Option setzen.
