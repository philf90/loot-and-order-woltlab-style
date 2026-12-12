# Roster 0.13.0 und Trophäen-Paket 0.1.0: Plan (Trophäen)

Stand: **2026-12-12**. Status: **umgesetzt, lokal und auf der Testinstanz getestet, abgenommen 2026-12-12** (Ergebnisse: `docs/trophies-package.md`, Roster
„Versionshinweise 0.13.0“ und „Tests 0.13.0“ in `docs/roster-package.md`); Plan **freigegeben** (Inhaber 2026-12-12 auf die vier Fragen nach den
Trophäen-Vorschlägen: „zu 1: alle / zu 2: ja / zu 3: eigene Bilder, diese liegen im Repo. Wenn nicht möglich, dann die
Badges aus dem Artefakt / zu 4: ja, Regel gilt fürs Entziehen“). Grundlage: Artefakt „Trophäen-Vorschläge
Loot & Order“ (36 Katalogeinträge, Klassenwappen als 9 Einzeltrophäen, zusammen 44) und das Grafikpaket des Inhabers
(`docs/trophy-asset-manifest.md`, `assets/trophies/`, 44 Motive, Prüfsummen `docs/trophy-assets-sha256.txt`
228/228 OK am 2026-12-12).

Kennzeichnung: **geprüft** = im Quelltext (Repository oder Core 6.2.9, Commit `a0c961b`) selbst belegt; **offen** =
nicht geprüft oder erst bei der Umsetzung zu klären.

## 1. Entscheidungen des Inhabers (2026-12-12)

| Nr. | Frage | Entscheidung |
|---|---|---|
| T1 | Welche Trophäen | alle 36 Katalogeinträge (44 Trophäen, je Klasse ein Wappen) |
| T2 | Roster-Erweiterung | ja: neue Trophäen-Bedingungen, mit Plan, lokalen Tests und Test auf der Testinstanz |
| T3 | Darstellung | eigene Bilder aus dem Repository (`assets/trophies/`); Rückfall Badges nur, wenn Bilder nicht gehen |
| T4 | Entziehen | Zustand (Rang, Rolle, Verknüpfung, Mitgliedschaft) wird entzogen, Erfolg (Stufe, Beruf, Treue) bleibt |

T3 ist ohne Rückfall umsetzbar (**geprüft**): Der Core verlangt für den Typ „Bild-Datei“ ein quadratisches Bild ab
64 × 64 px (`wcf.acp.trophy.imageUpload.error.*`); alle 44 Bilder liegen quadratisch in 64, 128, 256 und 512 px vor.
Verwendet wird die 128-px-Fassung (Abweichung von der Empfehlung 256 px des Grafikpakets, **geprüft**): Beim Hochladen
im ACP verkleinert der Core jedes Trophäenbild über 128 px Höhe auf 128 × 128 px (`TrophyAction::upload()`). 128 px
entsprechen also dem, was das ACP selbst speichert, und halten das Paket klein (44 Bilder 1,8 MB statt 6,4 MB).

## 2. Befunde (Core 6.2.9, geprüft)

1. Automatische Vergabe: `AssignTrophiesCronjob` alle 5 Minuten, je Lauf höchstens 100 Vergaben und 100 Entzüge
   (`TrophyConditionHandler`). Vergabe über `UserList` mit allen Bedingungen der Trophäe; Entzug über
   `NOT(<Bedingungen>)` mit den festen Joins (`sqlJoins`) der Benutzerliste. Eigene Bedingungen müssen deshalb als
   Unterabfrage auf `user_table.userID` formuliert sein, nicht als Join.
2. Bedingungen sind Objekttypen der Definition `com.woltlab.wcf.condition.trophy` mit einer Klasse, die
   `IObjectListCondition` und `IUserCondition` erfüllt. Die Bedingungsgruppe (`conditiongroup`) wird ein eigener Reiter
   im Trophäen-Formular; die Überschrift ist `wcf.user.condition.conditionGroup.<gruppe>`
   (`shared_userConditions.tpl`).
3. Bild-Trophäen: Datei `images/trophy/trophyImage-<trophyID>.<endung>` (Namensschema von `TrophyAction`); beim
   Löschen der Trophäe im ACP entfernt der Core die Datei. (Nur über den ACP-Weg: `TrophyAction::delete()` löscht die
   Bilder, bevor es die Objekte liest; ohne vorherige Validierung, etwa aus einem eigenen Skript, bleibt die Datei
   liegen. Lokal beobachtet, betrifft das Paket nicht.)
4. Titel und Beschreibung legt das ACP als Sprachvariablen `wcf.user.trophy.title<ID>` bzw.
   `wcf.user.trophy.description<ID>` (Kategorie `wcf.user.trophy`, Paket Core) an; Kategorien als
   `wcf.category.category.title.category<ID>` (Kategorie `wcf.category`).
5. Eine automatisch vergebene Trophäe kann nicht von Hand verliehen werden
   (`wcf.acp.trophy.userTrophy.trophy.error.awardAutomatically`).

## 3. Umsetzung

### 3.1 Roster 0.13.0: acht Trophäen-Bedingungen

Neuer Reiter „Loot & Order“ im Trophäen-Formular (Gruppe `lootAndOrder`). Gemeinsame Regel: nur Charaktere mit
`guildRank IS NOT NULL` (beim letzten Roster-Abruf in der Gilde) und nur über die Zuordnung Charakter → Benutzer.

| Bedingung | Eingabe | Datenquelle |
|---|---|---|
| Battle.net | Konto verknüpft (ja) | `lootandorder_battlenet_account` |
| Gildencharaktere | Mindestanzahl | `lootandorder_character_to_user`, `lootandorder_character` |
| Stufe | Mindeststufe oder Höchststufe laut Option, Mindestanzahl Charaktere, Mindestanzahl Klassen | `level`, `classID`, Option `lootandorder_max_level` |
| Aufstieg | in den letzten N Tagen (1–30) | `lootandorder_character_level_up.time` |
| Rolle und Klasse | Rollen (alle gewählten kommen vor), Klasse des Hauptcharakters | `character_to_user.role`, `isMain`, `classID` |
| Beruf | beliebiger Hauptberuf oder ein bestimmter Beruf, Mindestfertigkeit | `lootandorder_character_profession` |
| Rezepte | Mindestanzahl, Rezept, das sonst kein Gildencharakter kennt | `lootandorder_character_recipe`, `lootandorder_recipe.isCraftable` |
| Gildenrang | Rang-Abzeichen GL oder Offi laut Option „Rangnamen“ | `guildRank`, `GuildRankNames` |

Das SQL jeder Bedingung erzeugt eine Klasse ohne Core-Abhängigkeit (`TrophyConditionSql`), damit es im Build geprüft
und auf der lokalen Instanz gegen MariaDB getestet werden kann.

### 3.2 Neues Paket „Loot & Order – Trophäen“ 0.1.0

Abweichung von T2 im Zuschnitt (vom Inhaber bestätigt 2026-12-12 mit der Abnahme, „Eigenes Paket und 128 px bestätigt, beide abgenommen, PR öffnen“, ebenso die 128-px-Bilder aus T3): Bilder und das Anlegen der Trophäen kommen
in ein **eigenes Paket** `de.pf90.lootandorder.trophies`, nicht ins Roster-Paket. Grund: 44 Bilder in 256 px sind
etwa 6,4 MB (in 128 px 1,8 MB, s. T3); das Roster-Paket hatte bisher 12 Versionen in drei Tagen, und jede Version liegt dauerhaft unter
`releases/`. Das Trophäen-Paket ändert sich selten. Es setzt Roster 0.13.0 voraus.

- **Installation und Update:** ein Skript legt sieben Trophäen-Kategorien und die 44 Trophäen mit Bild, Bedingungen,
  „automatisch vergeben“ und „automatisch entziehen“ (T4) an. Titel, Beschreibungen und Kategorienamen werden wie im
  ACP als Sprachvariablen des Core angelegt (Deutsch und Englisch; weitere Sprachen erhalten den englischen Text). Die
  Bilder kopiert das Skript nach `images/trophy/trophyImage-<ID>.png`. Danach sind die Trophäen gewöhnliche Trophäen:
  im ACP frei änderbar und löschbar.
- **Nur einmal je Trophäe:** Welche Trophäen schon angelegt wurden, merkt sich das Paket in `wcf1_registry`, und zwar
  unter dem Core-Paket (Feld `de.pf90.lootandorder.trophies.created`): Registry-Zeilen des eigenen Pakets löscht der
  Core bei der Deinstallation, die Trophäen bleiben aber; eine erneute Installation hätte sonst alle doppelt angelegt
  (lokal nachgewiesen). Ein Update oder eine Neuinstallation legt nur neue Katalogeinträge an, ändert keine
  bestehenden und legt gelöschte nicht neu an.
- **Aktiv ab Installation:** Die Trophäen sind sofort aktiv; der Cronjob vergibt die automatischen innerhalb von
  5 Minuten (bei 100 je Lauf ggf. über mehrere Läufe). Die vier Ehrungen vergeben Offiziere von Hand.
- **Deinstallation:** entfernt die Quellbilder des Pakets, nicht die angelegten Trophäen (Inhalt des Core). Die
  Bedingungen von Roster bleiben bestehen, solange Roster installiert ist. Roster lässt sich erst deinstallieren, wenn
  das Trophäen-Paket entfernt ist (der Core bietet die Deinstallation eines Pakets mit abhängigen Paketen nicht an,
  lokal geprüft).
- **Schutz bei der Deinstallation von Roster (Roster 0.13.0):** Mit Roster löscht der Core dessen Bedingungen
  (Fremdschlüssel). Eine automatische Trophäe ohne Bedingungen bekäme beim nächsten Cronjob jeder Benutzer (lokal
  nachgewiesen: 34 Trophäen an den einzigen Benutzer). Deshalb stellt Roster beim Ereignis
  `PackageUninstallationStarted` (vor dem ersten Schritt) jede automatische Trophäe mit Roster-Bedingung auf manuelle
  Vergabe um; Trophäen und Inhaber bleiben (`TrophyUninstallGuard`).

### 3.3 Katalog (Werte aus dem Artefakt)

Schwellen: Aktivitätspunkte > 0 bzw. > 250, erhaltene Reaktionen > 25, Registrierung > 30 bzw. > 365 Tage, mehr als
9 Trophäen; Stufen 10/20/30/40/50 und Höchststufe, 3 Charaktere auf Höchststufe, 5 Klassen ab Stufe 20, Aufstieg in
7 Tagen; Hauptberuf ab 150/225/300, Kochkunst/Erste Hilfe/Angeln ab 150, 100 Rezepte, ein einzigartiges Rezept.
Entziehen (T4) bei: Blut und Ehre, Unter dem Banner, Großfamilie, Frisch aufgestiegen, Schildwall, Heilende Hände,
Vielseitig, Klassenwappen, Einziger seiner Art, Gildenleitung, Offizier.

## 4. Tests

- Build: XSD, PHP-Syntax, Sprachvariablen, Logiktest des SQL-Bausteins, Bilder (Anzahl, Größe, Prüfsumme gegen das
  Grafikpaket), Katalog gegen `assets/trophies/manifest.json`.
- Lokale Instanz 6.2.9: Roster 0.12.0 → 0.13.0, Trophäen-Paket installieren; Testdaten für alle Bedingungen;
  Cronjob-Lauf: erwartete Vergaben je Trophäe, Entzug nach Änderung der Testdaten, kein Entzug bei Erfolgs-Trophäen;
  ACP-Formular mit dem neuen Reiter (Anzeigen, Speichern, Fehler); Update ohne Doppelanlage; Deinstallation.
- Testinstanz: nach den lokalen Tests (Freigabe T2).

Ergebnis: alle Punkte umgesetzt, s. `docs/trophies-package.md` („Tests 0.1.0“).

## 5. Offen

- Fertigkeit 300 in WoW Forever nicht belegt (Trophäe „Meister seines Fachs“ ggf. nie erreichbar).
- „Einziger seiner Art“ hängt davon ab, dass die Rezepte aller Gildencharaktere abgerufen sind (Armory erst ab Stufe 10).
