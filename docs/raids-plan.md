# O1 Raid-Anmeldung mit Rolle: Klärung und Plan (freigegeben 2026-12-14)

Grundlage: `docs/o1-handover.md`. Klärung 2026-12-13, Freigabe des Inhabers 2026-12-14: „Die Punkte E1 bis E17 sind
freigegeben wie empfohlen. Bei E16 auch bitte den Off Tank kennzeichnen.“ Gerenderte Entwürfe, alle Quellen und das
Zugriffsprotokoll stehen im Artefakt „O1 Raid-Anmeldung“ (privat beim Inhaber).

Kennzeichen wie in den übrigen Dokus: **geprüft**, **abgeleitet** (aus Belegen geschlossen, nicht gesehen), **offen**,
**Community** (nur Drittquelle).

## 1. Zugriffe

Freigabe 2026-12-13 nur für „Testinstanz, nur lesen“ und „Blizzard-API, nur lesen“; Paketserver und Zielseite nicht
freigegeben. E11 (2026-12-14) gab einen Download-Versuch frei.

| Zeit (UTC) | System | Zugriff | Ergebnis |
|---|---|---|---|
| 2026-12-13 20:30:02–20:30:29 | Blizzard-API (EU) | 1 Token, 9 GET (≥ 1 s Abstand) | s. §3 |
| 2026-12-13 20:31:43–20:31:57 | Testinstanz, `claude_test` | 1 POST (Anmeldung), sonst GET | Template-Suche ohne Wirkung (falscher Filtername) |
| 2026-12-13 20:32:24–20:33:21 | Testinstanz | 1 POST (Anmeldung), 289 GET | 54 Kalender-Templates gelistet, 11 gelesen, `Calendar.min.js` (12 473 Byte); nur im Scratchpad |
| 2026-12-13 20:34:05–20:34:19 | Testinstanz | 1 POST (Anmeldung), 65 GET | Kategorien, Eingabefelder, anstehende Termine |
| 2026-12-14 08:57:36 | Paketserver | 1 POST (Kalender 6.2.9) | HTTP 401 „Please enter a valid WoltLab license number and serial.“ |
| 2026-12-14 09:34:09–09:34:21 | Testinstanz | 1 POST (Anmeldung), 49 GET; Formular „Termin hinzufügen“ nicht abgeschickt | Vorgaben s. §2 |
| 2026-12-14 09:34:37–09:34:56 | Zielseite, `lao_bot` | 1 POST (Anmeldung), 84 GET | Frage 4; ein GET auf eine nicht vorhandene Liste ergab 404 |

Abstand der Anmeldungen ≥ 20 s (41 s, 102 s). Kalender-Quelltexte nicht ins Repository übernommen. Core 6.2.9
(Commit `a0c961b3`) öffentlich von GitHub gelesen.

## 2. Offene Fragen der Übergabe

| Nr. | Ergebnis | Status |
|---|---|---|
| 1 | Erbt `EventDateAction` von `AbstractDatabaseObjectAction`? Nicht feststellbar. Core-`AJAXProxyAction` verlangt nur `IDatabaseObjectAction`. Der Plan braucht keinen PHP-Listener auf diese Aktion. | offen, für den Plan unnötig |
| 2 | Entscheidungswerte `yes`, `maybe`, `no`, zusätzlich `invited`. Teilnehmer-Felder in Templates: `decision`, `participants` (Person + Begleiter), `decisionTime`, `message`. Aktionsklasse `calendar\data\event\date\participation\EventDateParticipationAction` → Tabelle vermutlich `calendar1_event_date_participation`. Der Plan liest die Tabelle nicht, sondern `$participantList` der Terminseite. | Werte geprüft, Tabelle abgeleitet |
| 3 | Nach erfolgreichem Speichern ersetzt das Kalender-Skript den Inhalt von `#calendarParticipationContainer`; kein Neuladen, kein Ereignis danach. Eigenes Skript erkennt das per `MutationObserver`. | geprüft |
| 4 | Zielseite (2026-12-14, Freigabe „Lesende Zugriffe freigegeben“): 1 Kategorie („Default Category“), 0 Eingabefelder, „Anstehende Termine“: „Es wurden keine Einträge gefunden.“ Vergangene Termine nicht geprüft. Testinstanz gleich (1 Kategorie, 0 Eingabefelder). Raid-Kategorien (E2) werden neu angelegt. | geprüft |
| 5 | Eigenes Paket (E1). | entschieden |
| 6 | Paketserver 401 (2026-12-14) → lokal nur Logiktests, Ende-zu-Ende auf der Testinstanz. | geprüft |

Weitere Befunde (geprüft, Templates der Testinstanz):
- Template-Events der Terminseite: `eventData` (Liste in der Box „Termin-Informationen“), `eventBoxes` (Seitenleiste),
  `afterMessageText` (Hauptspalte unter dem Text, über der Teilnehmerliste), `eventButtons`.
- Im Teilnahme-Dialog kann, wer `canAddParticipant` hat, einen anderen Benutzer eintragen (→ E6).
- Teilnehmerliste nur bei `$eventDate->canViewParticipationList()`; Roster folgt derselben Bedingung.
- In Templates verwendet: `$event->getUserProfile()` (Ersteller), `$event->canEdit()`, `$event->getCategory()->getTitle()`,
  `$eventDate->getEvent()`, `$eventDate->getDecision()`, `$eventDate->canRemoveParticipant()`.
- Das Skript begrenzt Begleiter auf freie Plätze; „ja“ ist gesperrt, wenn `$canParticipate` falsch ist. Serverseitige
  Prüfungen des Kalenders nicht eingesehen.
- Das Feld „Begleiter“ ist im Dialog nur bei „ja“/„vielleicht“ und „maximale Begleiter“ > 0 sichtbar; bei „nein“ setzt
  das Skript 0. Ein schon gespeicherter Wert bleibt (unsichtbar) stehen, wenn das Maximum später auf 0 sinkt.
- Vorgaben im Formular „Termin hinzufügen“ (Testinstanz 2026-12-14): „Maximale Teilnehmeranzahl“ 0 (das Skript wertet
  0 als unbegrenzt), „Maximale Begleiteranzahl“ 0.

## 3. Raids, Guides, Buffs

- **Blizzard-API (eigene Abrufe 2026-12-13):** `journal-instance/index`, `journal-encounter/index`,
  `journal-expansion/index` in `static-forever-eu` → 200 nur mit Selbstverweis, keine Einträge;
  `journal-instance/741`, `/760`, `search/journal-instance`, `spell/1243`, `media/spell/1243` → 404. Raids, Bosse
  und Buffs kommen **nicht** aus der API.
- **Raids (Blizzard, geprüft):** Tiefengrabhügel (The Barrow Deeps) 10 Spieler, 8 Bosse; Hyjalgipfel (Hyjal Summit)
  20 Spieler, 13 Bosse; Onyxias Hort (Onyxia's Lair) 40 Spieler, 1 Boss, Zugang „Drakefire Amulet“. Alle Stufe 60, seit
  09.12., Reset „Mittwochs um 5:00 Uhr MEZ“. Keine offizielle Gruppenaufteilung.
- **Aufteilung (Community, Skycoach 10.12.2026):** 2/2/6, 2/5/13, 3/10/27 (Tank/Heiler/Schaden).
- **Angekündigt (Community):** Frühjahr 2027 je ein Raid für 10 und 20 Spieler, Sommer 2027 ein neuer und ein
  überarbeiteter Raid; Piraten-Raid (10) angeteasert; „Scarlet Enclave“ geplant.
- **Guides:** keine offizielle Quelle; Warcraft Tavern, Wowhead (Raidseiten „Coming Soon“), warcraft.wiki.gg,
  Method.gg nur als Link, keine Lizenz zur Übernahme genannt.
- **Buffs (geprüft, Blizzard):** Paladin und Schamane in beiden Fraktionen; Divine Spirit, Blessing of Kings und
  Improved Mark of the Wild ohne Talent. Raidweit laut Entwicklernotizen (16.10., nur über Zusammenfassung gelesen):
  Battle Shout, Trueshot Aura, Moonkin Aura, Leader of the Pack, Strength of Earth, Grace of Air, Windfury,
  Flametongue; Leader of the Pack und Moonkin Aura exklusiv (03.11.). Übrige Zuordnungen Community (RankedBoost,
  ConquestCapped), teils widersprüchlich.

## 4. Entscheidungen (freigegeben 2026-12-14)

| Nr. | Thema | Entscheidung |
|---|---|---|
| E1 | Ort | eigenes Paket `de.pf90.lootandorder.raids`, setzt Kalender und Roster voraus |
| E2 | Raid ↔ Termin | über die Kalender-Kategorie (je Raid eine Kategorie, Zuordnung in der Vorlage) |
| E3 | Vorlagen | ACP-Liste, vorbelegt mit den 3 Raids und 2/2/6, 2/5/13, 3/10/27, änderbar |
| E4 | Pflicht | Rolle Pflicht bei „ja“ und „vielleicht“ in Raid-Terminen (Prüfung im Browser über `validate`) |
| E5 | Charakter | Auswahl aus eigenen verknüpften Charakteren, Vorgabe Main; ohne Charakter nur Rolle |
| E6 | Für andere | Rolle nur für sich selbst; bei fremdem Benutzer Feld ausgeblendet |
| E7 | Rolle voll | weich: Zähler rot, „über Soll“, keine Sperre |
| E8 | Darstellung | Roster über `afterMessageText`, Kurzfassung über `eventData`; „vielleicht“ getrennt, belegt keinen Platz |
| E9 | Buff-Prüfung | 0.2.0, nur raidweite Effekte und Werkzeuge, nur Hinweis, Community-Einträge gekennzeichnet |
| E10 | Guides | eigene Artikel in „Dungeons & Raids“, optionaler Artikel je Vorlage, externe Seiten nur als Link. **Stand 2026-12-14:** Artikel für die drei Raids vorbereitet (`content/articles/raids/`, Freigabe „Ja, bereite die Artikel für Dungeons & Raids auf“); auf der Testinstanz als Artikel 3–5 angelegt und geprüft (Freigabe „Ja“; `docs/development-environment.md` §5c-38), am 2026-12-14 veröffentlicht (Auftrag „Raid guides auf der testinstanz veröffentlichen“); auf der Zielseite als Artikel 2–4 nicht veröffentlicht angelegt und geprüft (Freigabe „Freigabe erteilt“; `docs/guild-forum-structure.md`), Veröffentlichen offen |
| E11 | Lokale Tests | Download versucht: 401 → Alternative: lokal Logiktests, Ende-zu-Ende auf der Testinstanz |
| E12 | Begleiter | Kalender-Feld „Begleiter“ (zusätzliche Personen eines Teilnehmers, keine Hunter-Pets); in Raid-Termin „maximale Begleiter“ = 0. **Erweitert 2026-12-14 (Weg B, „Ja E12 um die Empfehlung B erweitern“):** in Raid-Kategorien blendet das Paket das Feld immer aus und setzt die Zahl vor dem Senden auf 0 (`validate`, nur im Browser wirksam); sind trotzdem Begleiter eingetragen, zeigt das Roster sie am Eintrag und warnt, dass sie Plätze belegen |
| E13 | Wer kennzeichnet | Bearbeitungsrecht des Termins (`$event->canEdit()`) und neues Gruppenrecht „Kann Raid-Roster verwalten“; Main/Off Tank zusätzlich der Raidleiter |
| E14 | Vorgabe Raidleiter | keine Automatik, ausdrücklich setzen |
| E15 | Raidleiter sagt ab | Kennzeichen bleibt, Roster warnt; wählbar nur Zusagen „ja“ |
| E16 | Main/Off Tank | ein Main Tank, beliebig viele Off Tanks je Termin-Datum; nur Zusagen mit Rolle Tank; je Person Main oder Off; entfällt automatisch bei Rollenwechsel oder Absage |
| E17 | Wiederholungen | Kennzeichen je Termin-Datum |
| E18 | Sichtbarkeit (2026-12-14, nach dem Test auf der Testinstanz) | Raid-Termine immer mit „Öffentliche Teilnehmerliste: Ja“ anlegen; das Paket bleibt bei der Regel des Kalenders (Roster und Kennzeichen nur, wenn die Teilnehmerliste sichtbar ist). Inhaber: „Ja immer mit öffentlicher Teilnehmerliste“ |

## 5. Plan

- **Paket** `de.pf90.lootandorder.raids` nach Vorlage `packages/trophies/`; eigenes Build-Skript, CI, Release wie
  bisher; keine Änderung an Kalender- oder Core-Dateien.
- **Daten:** `wcf1_lootandorder_raid` (Vorlage: Name, Größe, Plätze T/H/S, Artikel), `wcf1_lootandorder_raid_category`
  (Kategorie → Vorlage), `wcf1_lootandorder_raid_signup` (Termin-Datum × Benutzer → Charakter, Spezialisierung,
  Rolle, Tank-Kennzeichen Main/Off, Zeit), `wcf1_lootandorder_raid_date` (Termin-Datum → Raidleiter, gesetzt von,
  Zeit). Keine Fremdschlüssel auf Kalender-Tabellen.
- **Ablauf Anmeldung:** Template-Listener `eventDateParticipation` → eigenes Skript am `validate`-Ereignis merkt die
  Auswahl (und setzt in Raid-Kategorien die Begleiter auf 0, Feld ausgeblendet; E12) → Kalender speichert → `MutationObserver` am `#calendarParticipationContainer` → eigener RPC-Endpunkt
  speichert oder löscht je nach eigener Entscheidung (`getDecision()`) → Roster neu gerendert.
- **Ablauf Kennzeichen:** Menü am Roster-Eintrag für Berechtigte → RPC-Endpunkt prüft Recht, Zusage „ja“ und bei
  Tank-Kennzeichen die Rolle Tank → speichern → Roster neu gerendert.
- **Stufen:** 0.1.0 Rolle, Charakter, Roster, Raidleiter, Main/Off Tank, Vorlagen, Kurzfassung; 0.2.0 Buff-Prüfung.
- **Vor der Umsetzung auf der Testinstanz zu prüfen (eigene Freigabe):** PHP-Klasse des Termin-Datums
  (`calendar\data\event\date\EventDate` abgeleitet) mit `getDecision()` und `getEvent()`; `$event->canEdit()` im
  Endpunkt; Kategorie-ID über `$event->getCategory()`; `$participantList` im Template-Listener auf `afterMessageText`.
- **Frage 4** geklärt (2026-12-14), s. §2.
- **Umsetzung:** 0.1.0 gebaut und lokal getestet (2026-12-14), s. `docs/raids-package.md`. Abweichung: Statt eines
  eigenen Endpunkts „Roster rendern“ (Artefakt, Bausteine) lädt das Skript die Terminseite im Hintergrund und übernimmt
  Roster und Kurzfassung daraus; so gelten dieselben Rechte und Templates wie beim normalen Aufruf. Die Prüfung der Klassennamen auf der Testinstanz ersetzt bis zur Freigabe eine Selbstprüfung im Paket
  (Auftrag 2026-12-14).
