# Gilden-Plugins: offene Punkte (Planung)

Stand: **2026-12-13**, nach Roster 0.16.2 und Bewerbungen 0.3.0 (veröffentlicht mit PR #30, auf Testinstanz und
Zielseite installiert; Übersicht nachgeführt). Erstfassung 2026-12-11 nach Roster 0.9.0 und Bewerbungen 0.2.3. Sammelt alles, was aus der ursprünglichen Ideensammlung (`docs/guild-plugins-evaluation.md`,
Backlog §4, Fahrplan §5) und aus den Paket-Dokus noch offen ist. Neue Arbeit beginnt hier; jeder Punkt braucht vor der
Umsetzung eine eigene Freigabe des Inhabers (AGENTS.md).

Kennzeichnung wie in den übrigen Dokus: **geprüft** = selbst belegt (Quelltext, Testinstanz, API-Antwort), **offen** =
nicht geprüft oder nicht entschieden.

## Übersicht

| Nr. | Punkt | Priorität (§4) | Stand | Nächster Schritt |
|---|---|---|---|---|
| O1 | Raid-Anmeldung mit Rolle im Kalender | 2 | Plan mit E1–E17 freigegeben (2026-12-14, `docs/raids-plan.md`); Paket `de.pf90.lootandorder.raids`: 0.1.0 lokal und auf der Testinstanz mit dem echten Kalender getestet, 0.1.1 behebt zwei dort gefundene Fehler und ist auf der Testinstanz installiert und getestet, Massentest mit 45 Zusagen bestanden; 0.1.2 fasst offene Plätze je Rolle zu einer Zeile zusammen, lokal und auf der Testinstanz getestet, vom Inhaber abgenommen, veröffentlicht (`raids-v0.1.2`) und auf der Zielseite installiert, Kategorien je Raid angelegt und zugeordnet; Kategorie-Rechte gesetzt (nur Offiziere und Admins tragen ein, Gildenmitglieder und Moderatoren sehen, Gäste und Registrierte nicht), als Gast verborgen, als `lao_bot` im Termin-Formular angeboten (2026-12-14, `docs/raids-package.md`) | 0.2.0 (E19–E26 freigegeben: Mindeststufe 60, nur Gildencharaktere, Buff- und Werkzeug-Chips, Aufräum-Cronjob) einschließlich serverseitiger Sperre der Teilnahme (E20 Punkt 5) lokal gebaut und getestet (87/87 im Browser), auf der Testinstanz installiert und geprüft, vom Inhaber abgenommen (2026-12-14, „Aktuell abgenommen“); offen: PR, Release, Zielseite (Auftrag bzw. Freigaben nötig); Anmeldung mit berechtigtem Charakter auf der Testinstanz, sobald ein Gildencharakter Stufe 60 erreicht; Webserver der Testinstanz ersetzt Fehlerantworten des Ajax-Proxys durch eine 403-Seite; deutsche Buff-Namen im Spiel ablesen (Inhaber); Sicht von Gildenmitglied, Registriertem ohne Gilde und Offizier ohne Adminrechte auf der Zielseite prüfen (keine Testkonten, Freigabe nötig); offene Punkte in `docs/raids-package.md` |
| O2 | Gildenrang → Benutzergruppe | 2 | Gruppe „Gildenmitglied“ mit Weg C (Roster 0.15.0) umgesetzt; auf Testinstanz und Zielseite installiert und eingestellt (Zielseite durch den Inhaber, lesend bestätigt 2026-12-13) | Rang → Gruppe (mehrere Gruppen je Rang) nur auf Wunsch |
| O3 | Discord-Anbindung | 3 (kaufen) | entfällt vorerst (Inhaber 2026-12-13) | – |
| O4 | Anzeigen: Level-Fortschritt, Berufe-Verzeichnis, Gilden-Erfolge/-Aktivität | 3 | B1, L1, L2 (0.10.0), B2 Rezeptsuche (0.11.x), Rang-Badges (0.12.0) veröffentlicht und auf der Zielseite installiert (2026-12-11) | erledigt: Offiziersränge vom Inhaber eingestellt, Rezeptdaten auf der Zielseite vorhanden (beides lesend geprüft 2026-12-12, `docs/roster-package.md` „Nachprüfung 2026-12-12“); E2/E3 nur auf Wunsch |
| O5 | Bewerbungen: Battle.net-Registrierung (E7), Rechte für registrierte Bewerber (E8) | – | E7 umgesetzt (Roster 0.16.2, Bewerbungen 0.3.0), veröffentlicht (PR #30) und auf der Zielseite installiert, Option an, Datenschutzerklärung ergänzt (2026-12-13) | E7: erste echte Anmeldung auf der Zielseite (Inhaber); Platzhalter der Datenschutzerklärung (Inhaber); E8: erst auf Wunsch |
| O6 | Avatar-Paket: Klasse aus der API statt aus dem Profilfeld | – | entschieden 2026-12-13: API als Vorschlag | Plan `docs/avatar-suggestion-plan.md` (A1–A4) freigegeben 2026-12-13; Roster 0.17.0 auf der Testinstanz (2026-12-13); A4 entschieden 2026-12-13 (Völker ohne Zuordnung: kein Vorschlag), umgesetzt in 0.17.1, lokal getestet, auf der Testinstanz installiert und vom Inhaber abgenommen (2026-12-13, ohne Test mit echtem Battle.net-Konto), veröffentlicht (PR #33) und auf der Zielseite installiert (2026-12-13); **erledigt** |
| O7 | Guides als Artikel | 1 | Kategorien angelegt | Inhalte (Redaktion, kein Code) |
| O8 | Ungetestete Fälle | – | offen | bei Gelegenheit mit echten Konten |
| O9 | Betrieb der Zielseite im Wartungsmodus | – | Wartungsmodus seit 2026-12-11 aus; Cronjobs geprüft 2026-12-13: alle erfolgreich, aber nur bei Besuchern (Lücken bis 8½ h) | Cron-Aufruf beim Hoster seit 2026-12-27 eingerichtet; erste Nacht prüfen |
| O11 | Talentbaum in der Armory und Gildenfoto (Forever-API) | – | Plan freigegeben 2026-12-27 („Plan freigegeben mit deinen Empfehlungen.“), gebaut als Roster 0.27.0 bis 0.27.2 mit den Stilen 1.1.6 bis 1.1.8 (`docs/roster-0.27.0-plan.md`), abgenommen, veröffentlicht (PR #84) und auf der Zielseite installiert | erledigt |
| O12 | Gildenhalle mit Quest-Gefährten, Dungeon-Siege speichern (Forever-API) | – | Plan freigegeben 2026-12-27 (`docs/roster-0.28.0-plan.md`, E1–E7 wie empfohlen); Roster 0.28.1 seit 2026-12-28 auf der Zielseite | – |
| O13 | Gildenhalle mit Reitern, Überblick, Dungeon-Chronik und Ruhmeshalle | – | Plan freigegeben 2026-12-28 (`docs/roster-0.29.0-plan.md`, E1–E8 wie empfohlen); Roster 0.29.1 abgenommen, veröffentlicht (PR #88), Datenschutzsatz und Zielseite am selben Tag | Zuwachs mit echten Daten nach dem nächsten Login; Seiten mit einem reinen Mitgliedskonto auf einer echten Instanz |
| O14 | Werkbank mit Auktionspreisen, Boxen „Marktpreise“ und „Spielstatus“ | – | Plan freigegeben 2026-12-28, Auktionshaus 114 im Spiel bestätigt; Roster 0.30.0 und Stil 1.1.9 gebaut, lokal getestet und auf der Testinstanz installiert (`docs/roster-0.30.0-plan.md` §9), abgenommen, veröffentlicht (PR #92) und auf der Zielseite installiert 2026-12-28 | erledigt |
| O15 | Werkbank: Suche im ganzen Auktionshaus, Preishinweis über der Liste | – | freigegeben 2026-12-28 („Ja“); Roster 0.31.0 gebaut, lokal getestet und auf der Testinstanz installiert (`docs/roster-0.31.0-plan.md`), Textkorrektur 0.31.1 lokal getestet, abgenommen 2026-12-28; Roster 0.31.1 veröffentlicht (PR #94) und auf der Zielseite installiert | erledigt |
| O16 | Gegenstandslinks in Beiträgen: Tooltip, Knopf mit Suche im Editor | – | Plan freigegeben 2026-12-28 (`docs/roster-0.32.0-plan.md`, E1–E7 wie empfohlen); Roster 0.32.1 gebaut, lokal getestet, auf der Testinstanz installiert und in Forum und Konversationen geprüft, abgenommen, veröffentlicht (PR #97) und auf der Zielseite installiert 2026-12-29 | Vier Guides mit 44 Gegenständen nachgerüstet, auf Testinstanz und Zielseite seit 2026-12-29 (`docs/guide-item-links.md`) |
| O17 | Roster-Deinstallation: ein Seitenaufruf kann im selben Moment HTTP 500 liefern | – | Behoben in Roster 0.33.0 (2026-12-29, PR #99): Die Caches werden unmittelbar vor dem Löschen der Klassen noch einmal geleert. Nachgestellt mit einem veralteten Cache: ohne Korrektur 8 von 300 Abrufen mit HTTP 500, mit ihr keiner (`docs/roster-0.33.0-plan.md` §5) | – |
| O18 | Questlinks in Beiträgen, nur Quests aus WoW Forever: Tooltip, Knopf mit Suche im Editor, Tooltip bei den Quest-Gefährten | – | Plan freigegeben 2026-12-29 (`docs/roster-0.33.0-plan.md`, E1–E7 wie empfohlen); Roster 0.33.0 abgenommen, veröffentlicht (PR #99) und auf der Zielseite installiert, 25 Quests in den Guides verlinkt (`docs/guide-quest-links.md`), alles 2026-12-29 | – |
| O19 | Questgeber, Abgabeort und Koordinaten im Quest-Tooltip; Karte später | – | Nicht über Blizzards Schnittstelle möglich (`docs/blizzard-api-forever.md` §16). Inhaber 2026-12-29: zuerst Beginn und Abgabe als Text, Karte für später speichern. Roster 0.34.0 (Guides) und 0.34.1 (23 Quests der Quest-Gefährten) gebaut, Orte von Hand mit Quelle (`docs/quest-places.md`); ab 0.35.0 lädt die Website sie selbst (Inhaber: „Die Ortsangaben sollen automatisch geladen werden“); Kartenplan am 2026-12-30 freigegeben, Roster 0.36.0 (Karten im Tooltip) abgenommen und auf der Zielseite (2026-12-30, `docs/quest-map-plan.md`); Roster 0.37.0 (Karte der Gefährten mit Zielorten, Karten im Schlafsack-Guide) gebaut (`docs/roster-0.37.0-plan.md`) | 0.34.1 abgenommen und auf der Zielseite (2026-12-29). 0.35.0 (Quelle ForeverDB.net) auf der Testinstanz (2026-12-29), Abruf dort erfolgreich; 0.35.1 (ForeverDB auch bei den 47 Quests von Hand, Herkunft in jedem Tooltip) abgenommen und auf der Zielseite (2026-12-29), Abruf auch dort erfolgreich. Im Spiel prüfen: Abgabe von 97252, Aschenschwinge, Kuriertasche |
| O20 | Ruf der Charaktere (Forever-API, `/reputations`) | – | Inhaber 2026-12-30: „Der Gilden Ruf macht je Charakter auf dessen Armory Seite Sinn.“ Also kein eigener Reiter und keine Gildenübersicht | Plan freigegeben 2026-12-30 (`docs/roster-0.38.0-plan.md`), Roster 0.38.0 und Stil 1.1.11 abgenommen, veröffentlicht (PR #110) und seit 2026-12-30 auf der Zielseite |
| O21 | Raid-Bereitschaft: Einstimmung für Onyxias Hort und Hinweise zur Ausrüstung | – | Plan mit allen Empfehlungen freigegeben 2026-12-30 (`docs/raid-readiness-plan.md`) | Etappe 1 (Roster 0.39.0, Stil 1.1.12) abgenommen, veröffentlicht (PR #112) und seit 2026-12-30 auf der Zielseite. Etappe 2 (Raid-Termine, Raid-Anmeldung 0.5.0), sobald der erste Charakter Stufe 55 hat |

## O1 Raid-Anmeldung mit Rolle im Kalender

- **Ausgangslage (geprüft, §2.5):** Der Kalender 6.2.9 hat Teilnehmerliste, maximale Teilnehmer, Begleiter und
  Anmeldeschluss, aber **keine Rolle** (Tank/Heiler/Schaden). Geplant ist eine kleine Kalender-Erweiterung, kein eigener
  Raidplaner. Kalender auf beiden Systemen installiert und lizenziert (§6 Nr. 4).
- **Erweiterungspunkte (geprüft 2026-12-09, §2.7):** Template-Event `eventDateParticipation` im Teilnahme-Dialog;
  JS-Ereignis `validate` vor dem Speichern; Template-Events `eventData`/`eventBoxes` auf der Terminseite. Die
  Teilnehmerliste (`eventDateParticipationListItems`) hat **kein** Template-Event: Rolle je Teilnehmer nur in einer
  eigenen Übersicht.
- **Entwurf (nicht freigegeben):** Rollenauswahl im Teilnahme-Dialog, Speichern über eigenen Endpunkt in eigener Tabelle
  (Termin-Datum × Benutzer), Anzeige nur für Teilnehmer mit „ja“/„vielleicht“, Übersicht auf der Terminseite. Keine
  Änderung an Kalender-Dateien.
- **Neu seit Roster 0.9.0:** Rolle und Spezialisierung je Charakter sind gespeichert (`wcf1_lootandorder_character_to_user`)
  und können die Auswahl vorbelegen (Main-Charakter).
- **2026-12-14:** Klärung und Plan in `docs/raids-plan.md`, Entscheidungen E1–E17 freigegeben (E16 mit Off Tank).
- **2026-12-14:** Paket 0.1.0 gebaut und lokal getestet (57/57 im Browser, gegen einen Kalender-Ersatz unter
  `tests/raids/stub-calendar/`, weil der Kalender lokal nicht installierbar ist). Stand, Tests und offene Punkte:
  `docs/raids-package.md`. Die nicht belegten Kalender-Stellen prüft das Paket selbst und schaltet sich sonst ab.
- **2026-12-14:** 0.1.0 auf der Testinstanz installiert und mit dem echten Kalender getestet (21/21); zwei Fehler
  (Listeneinzug im Roster, doppelte Anfrage) in 0.1.1 behoben. 0.1.1 auf der Testinstanz als Update installiert, 23/23.
- **2026-12-14:** Massentest mit 45 Testkonten auf einem 40er-Raid bestanden (17/17); Befund „lange Liste offener
  Plätze“ in 0.1.2 umgesetzt (eine Zeile je Rolle), lokal 63/63 und auf der Testinstanz geprüft. 0.1.2 vom Inhaber
  abgenommen, veröffentlicht und auf der Zielseite installiert; Kategorien Tiefengrabhügel, Hyjalgipfel und
  Onyxias Hort dort angelegt und zugeordnet. Gruppe „Offizier“ darf Raid-Roster verwalten.
- **2026-12-14:** Kategorie-Rechte der drei Raid-Kategorien auf der Zielseite gesetzt und nachgelesen (0 Abweichungen):
  Eintragen nur Offizier und Administratoren; Sehen zusätzlich Gildenmitglied und Moderatoren; Jeder, Gäste und
  Registrierte Benutzer weder noch. Der Kalender hat keine Einstellung „wer darf teilnehmen“, daher das Verbergen.
  Als Gast geprüft: Raid-Kategorien auf keiner Kalender-Seite sichtbar. Als `lao_bot` lesend geprüft: Termin-Formular
  bietet alle drei an.
- **2026-12-14:** Auftrag „erst alle Entscheidungen und damit 0.2.0 abarbeiten“ mit Ergänzung „nur Charaktere der
  Maximalstufe 60“. Plan mit E19–E26 in `docs/raids-0.2.0-plan.md`, freigegeben („Freigegeben wie empfohlen.“).
  Befund: Die Blizzard-Entwicklernotizen zu den raidweiten Buffs antworten mit HTTP 404, die Liste ist nur noch über
  Drittseiten belegt.
- **2026-12-14:** 0.2.0 gebaut und lokal getestet: Logiktest 77/77, Cronjob-Test 8/8, Browser 85/85, Update vom
  veröffentlichten 0.1.2 und Neuinstallation ohne Fehler (`docs/raids-package.md`, „Tests 0.2.0“).
- **2026-12-14:** Lesende Prüfung auf der Testinstanz: Der Kalender speichert die Teilnahme über den Ajax-Proxy
  (`EventDateAction`, `save`). Darauf serverseitige Sperre als Event-Listener umgesetzt (lokal 87/87). 0.2.0 auf der
  Testinstanz als Update installiert und geprüft: Sperre im Browser wirkt; am Skript vorbei bleibt die Zusage
  unverändert, die Antwort ist aber eine 403-Seite des Webservers statt der Meldung von WoltLab (auch bei anderen
  Fehlern des Ajax-Proxys). Buff-Namen bleiben vorerst englisch (Inhaber liest die deutschen später ab).
- **2026-12-14:** 0.2.0 vom Inhaber abgenommen („Aktuell abgenommen“), mit englischen Buff-Namen und ohne Test der
  Anmeldung mit berechtigtem Charakter auf der Testinstanz (laut Inhaber noch kein Charakter der Stufe 60).
- **Offen:** Erbt `calendar\data\event\date\EventDateAction` von `AbstractDatabaseObjectAction`? Name der
  Teilnahmetabelle? (Aktualisierung der Übersicht ohne Neuladen: erledigt, Skript erkennt das Speichern und lädt Roster und Kurzfassung im Hintergrund; auf der Testinstanz geprüft.) Zielseite am 2026-12-14 lesend geprüft: nur
  „Default Category“, keine anstehenden Termine. Kalender-Quelltexte nicht ins Repository übernehmen (Lizenz).

## O2 Gildenrang → Benutzergruppe

- **Ausgangslage (geprüft, §2.3):** `UserGroupAssignmentCronjob` des Core fügt nur hinzu (`deleteOldGroups => false`);
  bei Rangverlust oder Gildenaustritt entfernt er niemanden → eigene Logik nötig.
- **Vorgaben aus der Bewertung (§3 Punkt 5):** nur nach **nachgewiesener** Verknüpfung (Battle.net oder ACP-Zuordnung);
  nur für Gruppen ohne Moderations- oder Admin-Rechte.
- **Offen:** Zuordnung Rang → Gruppe (ACP-Option je Rang wie die Rangnamen?), Verhalten bei mehreren Charakteren eines
  Benutzers (höchster Rang? Main?), Entfernen bei Austritt, Umgang mit manuell gesetzten Gruppen.
- **2026-12-13 (Auftrag des Inhabers):** zunächst nur eine Gruppe „Gildenmitglied“ (Kopie von „Registrierte Benutzer“)
  statt Rang → Gruppe. Sofort ohne Code möglich: Core-Zuweisung mit Bedingung Trophäe „Unter dem Banner“ (fügt nur
  hinzu), Entfernen per Massenbearbeitung; dauerhaft mit Entfernen: Roster-Abgleich (Weg C). Einzelheiten, Belege und
  offene Entscheidungen: `docs/guild-member-group.md`.
- **2026-12-13 (Entscheidungen des Inhabers):** Gruppe heißt „Gildenmitglied“; **Weg C** wird umgesetzt; die
  Offiziers-Zuordnung zählt wie heute bei der Trophäe. Umsetzung Roster 0.15.0: Option „Gruppe für Gildenmitglieder“
  (nur Gruppen vom Typ „Sonstige“ ohne `admin.*`/`mod.*`-Rechte), Abgleich mit Hinzufügen und Entfernen nach jeder
  Änderung und stündlich; die Gruppe gehört dem Paket (`docs/roster-0.15.0-plan.md`). Rang → Gruppe bleibt offen.
- **Zielseite (2026-12-13, lesend bestätigt):** Roster 0.15.0 vom Inhaber installiert, Option „Gruppe für
  Gildenmitglieder“ = „Gildenmitglied“ (`docs/roster-package.md` „0.16.2 auf der Zielseite“).

## O3 Discord-Anbindung

- Vorschlag 2026-12-09: kaufen („Discord-Sync“ für 6.2, braucht „Discord API“; §2.4), sinnvoll erst nach O2.
- **Wahrscheinlich hinfällig:** Vorgabe des Inhabers zu den Gildenregeln (2026-12-11, `docs/guild-forum-structure.md`):
  „kein Discord und kein TeamSpeak im Einsatz“. **Entschieden 2026-12-13 (Inhaber):** „O3 entfällt vorerst noch.“

## O4 Anzeigen mit Priorität 3

| Teil | Stand heute |
|---|---|
| Level-Fortschritt | Stufe steht im Roster (Spalte „Stufe“) und in der Armory; kein Verlauf gespeichert |
| Berufe-Verzeichnis | Berufe je Charakter in der Armory (seit 0.8.0, `ArmoryData::professions()`); kein gildenweites Verzeichnis |
| Gilden-Erfolge und -Aktivität | zurückgestellt: Endpunkte antworten 200, lieferten in Phase 2 für die Gilde keine Einträge |

### Bewertung vom 2026-12-11

Auftrag: „Punkt 4 … gründlich prüfen und evaluieren, wie sich das umsetzen lässt“. Grundlage: Code und Fixtures im
Repository, Core-Quelltext 6.2.9 und 29 lesende Abrufe der Blizzard-API (Region EU, WoW Forever). Ergebnisse nur als
Summen, keine Charakternamen. Ausführliche Darstellung im Artefakt „Prio-3-Anzeigen bewertet“ (privat beim Inhaber).

**Befunde (geprüft):**

- **Roster:** 7 Mitglieder, Stufen zwischen 10 und 51. Die Stufe kommt mit jedem Gildenabgleich und steht schon in
  `wcf1_lootandorder_character`.
- **Erfahrung:** Das Profil liefert `experience` als Ganzzahl, aber keinen Wert für die nächste Stufe. Einen Endpunkt mit
  Erfahrungstabelle habe ich nicht gefunden (nicht gezielt geprüft).
- **Höchststufe:** Die Klassen-Erfolge enden bei Stufe 60 (z. B. Erfolg 61999 „Meisterpaladin“, davor 25 und 45). Das
  ist ein Indiz, keine Bestätigung von Blizzard.
- **Berufe:** `/professions` liefert für alle 7 Mitglieder Daten: 10 Berufe in Gebrauch, 347 Rezept-Einträge,
  202 verschiedene Rezepte. `ArmoryData::professions()` speichert nur Name, Skill, Maximum und Hauptberuf; Berufs-ID
  und Rezepte werden verworfen.
- **Sprache:** Berufs-, Rezept- und Erfolgsnamen kommen aus der Charakter-API trotz `locale=de_DE` englisch. Die
  statischen Endpunkte liefern Deutsch (`/data/wow/profession/index`: 12 Berufe; `/data/wow/recipe/1846`: „Gold
  verhütten“ → „Goldbarren“; `/data/wow/achievement/{id}`).
- **Nebenbefund:** Die Armory zeigt Berufsnamen deshalb heute englisch an (z. B. „Mining“ statt „Bergbau“).
- **Gilden-Erfolge und -Aktivität:** `/achievements` und `/activity` der Gilde antworten weiterhin 200 ohne Listen (wie
  in Phase 2).
- **Charakter-Erfolge:** gefüllt und mit Zeitstempel: 68 abgeschlossene Erfolge, davon 60 in den letzten 30 Tagen,
  35 verschiedene. Dazu je Charakter höchstens 10 letzte Ereignisse. `total_points` ist 0, Erfolgspunkte gibt es nicht.

**Varianten:**

| Nr. | Variante | Bewertung | Zusätzliche Abrufe |
|---|---|---|---|
| L1 | Stufe im Verhältnis zur Höchststufe im Roster | empfohlen | keine |
| L2 | Aufstiege: Gildenabgleich vergleicht neue und gespeicherte Stufe (Genauigkeit eine Stunde) | empfohlen | keine |
| L3 | Erfahrungsbalken innerhalb der Stufe | nicht empfohlen (keine belegte Erfahrungstabelle) | – |
| B1 | Seite „Berufe“: Verzeichnis nach Beruf als Grid View | empfohlen | keine; Berufs-ID zusätzlich speichern |
| B2 | Rezeptsuche („Wer kann Goldbarren herstellen?“) | danach | einmalig 202 statische Abrufe, danach nur neue Rezepte |
| E1 | offizielle Gilden-Erfolge und -Aktivität | nicht umsetzbar (Endpunkte ohne Inhalt) | – |
| E2 | Gildenchronik aus Charakter-Erfolgen | später, auf Wunsch | ein Abruf je Mitglied, z. B. täglich; 35 statische einmalig |
| E3 | Einträge in „Letzte Aktivitäten“ des Core | optional, nur für verknüpfte Konten | wie E2 |

**Folgen für den Code (offen, nicht umgesetzt):** ~~B1 braucht ein erweitertes Armory-Format (Version 2).~~
Korrigiert am 2026-12-11 bei der Planung von 0.10.0: `ArmoryData::VERSION` prüft auch das Bewerbungspaket
(`ApplicationArmory::read()`). Eine neue Version würde die Armories offener Bewerbungen bis zur nächsten Auffrischung
(alle 7 Tage) ausblenden. Deshalb bleibt die Version 1, und die Berufs-ID kommt als zusätzliches Feld dazu
(`docs/roster-0.10.0-plan.md` §2). Mit B1 wären die englischen Berufsnamen nebenbei behoben.
Alle Varianten hängen an Cronjobs (O9).

**Empfehlung:** Roster 0.10.0 mit B1, L1 und L2 (nur vorhandene Abrufe; geschätzter Umfang kleiner als 0.9.0, kein
Formular). Danach B2. E2 und E3 nur auf Wunsch. L3 und E1 nicht bauen; E1 beobachten.

**Offen, Entscheidungen des Inhabers:**

1. Reihenfolge (Vorschlag: B1 + L1 + L2, dann B2).
2. Höchststufe als ACP-Option (Vorschlag: Vorgabe 60).
3. Aufbewahrung der Aufstiege (Vorschlag: 30 Tage).
4. Sichtbarkeit (Vorschlag: wie das Roster, für alle).
5. Deutsche Rezeptnamen über die einmaligen 202 statischen Abrufe (Vorschlag: ja, mit B2).
6. Ort (Vorschlag: Seite „Berufe“ unter „Mitglieder“; Aufstiege im Roster und als Box im Dashboard).

**Entschieden am 2026-12-11:** „Entscheidungen alle wie vorgeschlagen, Plan für Roster 0.10.0 erstellen“. Plan:
`docs/roster-0.10.0-plan.md` (B1, L1, L2; B2 danach).

**Umgesetzt am 2026-12-11** nach Freigabe des Plans („Ja, Plan freigegeben, Roster 0.10.0 umsetzen“): Roster 0.10.0
mit Seite „Berufe“, Stufenbalken (Option `lootandorder_max_level`, Vorgabe 60) und Box „Aufstiege“; lokal getestet
(`docs/roster-package.md` „Tests 0.10.0“) und auf der Testinstanz installiert („0.10.0 auf der Testinstanz“). Vom Inhaber
abgenommen (2026-12-11, „Freigegeben“). Veröffentlicht mit PR #20
und auf der Zielseite installiert (2026-12-11; damals im Wartungsmodus; seit 0.12.0 bewusst aus, Inhaber 2026-12-12, „0.12.0 auf der Zielseite“). Offen: B2, Plan
`docs/roster-0.11.0-plan.md` (2026-12-11, zur Freigabe; Entscheidungen R1–R5).

**B2 umgesetzt am 2026-12-11** nach Freigabe des Plans („Ja“ auf R4 = ja und R1, R2, R3, R5): Roster 0.11.0 mit Seite
„Rezepte“ (Suche nach Rezept und Gegenstand, Symbole, Reagenzien, „Bekannt bei“) und Nachladen der deutschen Namen im
Hintergrund; lokal getestet (`docs/roster-package.md` „Tests 0.11.0“), auf der Testinstanz installiert (2026-12-11, „0.11.0 auf der Testinstanz“); mit 0.11.2 und 0.12.0 abgenommen (2026-12-11).

**Rang-Badges (Roster 0.12.0, 2026-12-11)** auf Wunsch des Inhabers, Vorschläge als Artefakt, Entscheidung „Variante A, GL
und Offi, alle sieben Stellen“: „GL“ und „Offi“ hinter den Charakternamen, Zuordnung je Rang unter „Rangnamen“ im ACP;
lokal getestet (`docs/roster-package.md` „Tests 0.12.0“), auf der Testinstanz installiert (2026-12-11, „0.12.0 auf der
Testinstanz“); Offiziersränge dort noch nicht gewählt; abgenommen („Beide Versionen sind abgenommen“, 2026-12-11), veröffentlicht
(PR #21) und auf der Zielseite installiert (2026-12-11, „0.12.0 auf der Zielseite“).

## O5 Bewerbungen: spätere Bausteine

- **E7** Battle.net-Registrierung und -Anmeldung für Mitglieder: „ja, gerne später als eigener Baustein“
  (`docs/application-concept.md`). Auftrag 2026-12-12 („als Nächstes ausplanen“): Plan `docs/battlenet-login-plan.md`; D1
  entschieden (im Roster, jetzt Version 0.16.0), D2–D7 wie vorgeschlagen (beides 2026-12-12); Umsetzung beauftragt 2026-12-13, D8 am 2026-12-13 ohne Filter. Roster 0.16.0 und Bewerbungen 0.3.0
  gebaut, lokal getestet und auf der Testinstanz installiert (2026-12-13, Option aus; Plan Abschnitt 12). Als Roster
  0.16.2 und Bewerbungen 0.3.0 vom Inhaber abgenommen, veröffentlicht (PR #30) und auf der Zielseite installiert
  (2026-12-13, Option eingeschaltet, Datenschutzerklärung um „Registrierung und Anmeldung mit Battle.net“ ergänzt).
  **Offen:** erste echte Anmeldung auf der Zielseite; die Datenschutzerklärung der Zielseite ist sonst die unveränderte
  Vorlage des Core mit Platzhaltern wie „[Name und Anschrift der verantwortlichen Stelle]“ (Inhaber).
- **E8** mehr Möglichkeiten oder Rechte für registrierte Bewerber: „später zu prüfen“.

## O6 Avatar-Paket und API

Das Avatar-Paket fragt Volk und Klasse manuell ab; mit verknüpftem Main-Charakter könnten beide aus der API kommen
(§3, „Synergie“). **Entschieden 2026-12-13 (Inhaber):** „O6: Deine Empfehlung ist akzeptiert.“, also API als Vorschlag;
Plan mit Befunden und Entscheidungen A1–A4: `docs/avatar-suggestion-plan.md`, wie vorgeschlagen freigegeben (2026-12-13).
**Umsetzung:** Roster 0.17.0, lokal getestet (2026-12-13; `docs/roster-package.md`, „Tests 0.17.0“). Auf der Testinstanz installiert
(2026-12-13). Befund „nur Klasse“ entschieden (2026-12-13, „Bei Völkern ohne
Zuordnung gar nichts vorschlagen“), umgesetzt in Roster 0.17.1, lokal getestet und auf der Testinstanz installiert
(2026-12-13). **Abgenommen** (Inhaber, 2026-12-13, wörtlich): „Ich habe keine weiteren Battle.net Accounts die ich
dafür verwenden kann. Daher abgenommen.“ Ein Test mit echtem Battle.net-Konto fand nicht statt. Veröffentlicht
(PR #33, Tag `roster-v0.17.1`) und auf der Zielseite installiert (2026-12-13; `docs/roster-package.md`, „0.17.1 auf der
Zielseite“).

## O7 Guides als Artikel

Artikel-Kategorien 3–7 (Guides, Einsteiger, Klassen, Dungeons & Raids, Berufe) auf Testinstanz und Zielseite angelegt
(`docs/guild-forum-structure.md`). Inhalte sind Redaktionsarbeit; ob schon Artikel bestehen, ist **nicht geprüft**.

## O8 Ungetestete Fälle

| Fall | Quelle |
|---|---|
| Bearbeiten von Spezialisierung und Rolle auf Testinstanz und Zielseite (eigene Konten ohne Charaktere; lokal 27/27; auf der Zielseite ist eine gesetzte Rolle sichtbar) | `docs/roster-package.md` „0.9.0 auf der Testinstanz/Zielseite“ |
| Rollen-Symbole und Hinweis „Armory erst ab Stufe 10“ in der Charakterauswahl mit echter Battle.net-Anmeldung; ob das Armory unter Stufe 10 wirklich fehlt | `docs/applications-package.md` „Tests 0.2.3“ |
| Übernahme einer Bewerbung mit einem bestehenden Konto; Captcha; E-Mail-Benachrichtigungen des Bewerbungs-Pakets | `docs/applications-package.md` |
| Echte Bewerbung auf der Zielseite; Sicht als Offizier und Mitglied dort (keine Konten) | `docs/guild-forum-structure.md` „Zielseite“ |
| Safari auf einem echten iPhone (nur Emulation) | Paket-Dokus |
| Battle.net-Weg beim Besitzerwechsel leert Rolle und Spezialisierung (nur durch Lesen des Codes geprüft) | `docs/roster-package.md` „Tests 0.9.0“ |

## O9 Betrieb der Zielseite im Wartungsmodus

**Geprüft 2026-12-11:** Im Wartungsmodus stößt der Core keine Cronjobs an (`lib/bootstrap/com.woltlab.wcf.php` setzt
`executeCronjobs` nur bei `!OFFLINE`). Folge: kein Gildenabgleich, keine Auffrischung von Charakterdaten und Armory,
keine Löschfristen der Bewerbungen, kein Abruf neuer Symbole. Einmal kurz ausgeschaltet am 2026-12-11 (13:09:55–13:10:32
UTC) für einen Gildenabgleich (`docs/roster-package.md` „0.9.0 auf der Zielseite“).

**Seit 2026-12-11, 13:36:58 UTC ist der Wartungsmodus aus** (Auftrag des Inhabers; `docs/guild-forum-structure.md`,
„Wartungsmodus aus und Prüfung als Gast“). Laut ACP-Cronjob-Liste um 13:40 UTC liefen „Armory“ und „Charakterdaten“ um
13:37:07 UTC; „Gildenabgleich“ und „Bewerbungen“ waren noch nicht wieder fällig (`docs/roster-package.md`). **Offen:**
ob alle vier Cronjobs danach regelmäßig laufen (nicht geprüft).

**Geprüft 2026-12-13, 18:59–19:00 UTC** (Freigabe: „Cronjob-Liste im ACP der Zielseite nur lesend prüfen“; ACP-Liste und
Cronjob-Protokoll, nach der Anmeldung nur GET, 0 blockierte Anfragen, 0 Skriptfehler):

| Cronjob (ID, Ausdruck) | letzte Ausführung (UTC) | Protokoll (je 20 neueste Einträge) |
|---|---|---|
| Armory (31, `*/15`) | 18:46 | 20 × erfolgreich, seit 2026-12-12 21:00 |
| Charakterdaten (30, `35 *`) | 18:37 | 20 × erfolgreich, seit 2026-12-11 13:37 |
| Gildenabgleich (29, `11 *`) | 18:15 | 20 × erfolgreich, seit 2026-12-11 13:10 |
| Rezepte (33, `*/15`) | 18:46 | 20 × erfolgreich, seit 2026-12-12 21:00 |
| Bewerbungen (32, `48 *`) | 18:15 | 20 × erfolgreich, seit 2026-12-11 13:10 |
| Gruppenzuweisung des Core (13), Trophäen des Core (18) | 18:43 | je 20 × erfolgreich |

Fehler im Protokoll (Filter „Fehler“): **keine**. Alle Cronjobs laufen, aber **nicht im Takt ihres Ausdrucks**: Der
Gildenabgleich (stündlich) lief in den 24 Stunden vor der Prüfung 10-mal; die größten Lücken waren 2026-12-12
11:31–19:54 und 22:13–2026-12-13 06:53 UTC (je rund 8½ Stunden). Ursache (geprüft im Core 6.2.9): Cronjobs startet nur
ein Seitenaufruf (`headIncludeJavaScript.tpl` setzt `executeCronjobs` auf den Controller `CronjobPerform`, wenn ein
Cronjob fällig ist; `BootstrapFrontend.js` ruft ihn auf). Ohne Besucher läuft nichts. Folgen: Gildenabgleich und Gruppe
für Gildenmitglieder bis zu einigen Stunden verzögert; die 30-Tage-Löschung bleibt praktisch unberührt.

**Möglich, nicht umgesetzt (Entscheidung des Inhabers, Hosting):** ein Cron-Eintrag beim Hoster, der alle 5 bis 15
Minuten `https://lootandorder.de/cronjob-perform/` aufruft (`CronjobPerformAction` prüft die Methode nicht und führt die
fälligen Cronjobs aus). Nicht auf der Zielseite getestet, weil ein Aufruf Cronjobs ausführt.

**2026-12-27:** Lücke auf der Zielseite erneut gelesen (Gildenabgleich 2026-12-26 22:39 bis 2026-12-27 08:04 deutscher Zeit). Der Inhaber möchte die
Anleitung („Ja“): `docs/installation.md` „Regelmäßiger Aufruf der Hintergrundaufgaben“. Am selben Tag vom Inhaber eingerichtet,
erster automatischer Lauf 08:40:01. **Offen:** Prüfung der ersten Nacht.

## O10 Prüfung vom 2026-12-25: Etappen und Entscheidungen

Neutrale Prüfung von Stil und Paketen (43 Befunde) und Umsetzungsplan in neun Etappen. Jede Etappe braucht eine eigene
Freigabe. Reihenfolge: 1 Sofortkorrekturen, 2 Tests in der CI, 3 Datenverlust verhindern, 4 Bewerbungen absichern,
5 Zugang und Betrieb im Roster, 6 Raid-Anmeldung, 7 Datenschutz-Anbindung, 8 Oberfläche, 9 Pflege.

Entscheidungen des Inhabers vom 2026-12-25 („Zu 1: ja, freigegeben / Zu 2: Anpassung bei F6. Ein Raidleiter sollte immer
Änderungen machen dürfen, auch nach Anmeldeschluss“):

| Nr. | Entscheidung | Etappe |
|---|---|---|
| F1 | Datenschutzhinweis im Bewerbungsformular: Text freigegeben am 2026-12-25 (`docs/applications-package.md` „Versionshinweise 0.3.1“) | 1 |
| F2 | Die CI darf ein vollständiges WoltLab von `assets.woltlab.com` laden | 2 |
| F3 | Austritt erst, wenn ein Mitglied in zwei Abgleichen mit mindestens 6 Stunden Abstand fehlt; fehlt mehr als die Hälfte der Gilde, wird nichts entfernt | 3 |
| F4 | Abgelehnte dürfen zurückziehen; neu bewerben erst 30 Tage nach der Ablehnung (gespeichert bleibt nur der Konto-Hash mit Datum) | 4 |
| F5 | Verknüpfen mit Battle.net verlangt das Kennwort, dazu eine Benachrichtigung; Konten ohne Kennwort überspringen die Abfrage | 5 |
| F6 | Nach Anmeldeschluss und nach dem Raid keine Änderungen mehr, **außer durch Raidleiter: immer** | 6 |
| F7 | Raid-Anmeldungen 90 Tage nach dem Termin löschen | 7 |

Zu F6 ergänzt am 2026-12-25: „Raidleiter dürfen auch die Anmeldungen anderer Mitglieder ändern, anpassen oder ergänzen.
Der Raidleiter darf es. Zusätzlich auch Admins der Seite. Offiziere auch, wenn es sich sinnvoll abbilden lässt“. Das
ersetzt E6 (jeder nur die eigene Rolle) für diese Personen. Umsetzung in Etappe 6:

- Berechtigt sind der im Termin gesetzte Raidleiter und alle mit dem Recht „Kann Raid-Roster verwalten“
  (`user.lootandorder.canManageRaidRoster`). Administratoren haben es ab Werk, für die Offiziersgruppe wird es im ACP
  eingeschaltet. Kein neues Recht nötig.
- Vorher am echten Kalender prüfen: Zu- und Absagen speichert der Kalender, das Raid-Paket nur Charakter, Rolle und
  Spezialisierung. Geklärt am
  2026-12-26 auf der Testinstanz: Vor dem Anmeldeschluss geht das im Kalender, danach für niemanden (HTTP 403). Deshalb trägt
  die Raidleitung Mitglieder im Raid-Roster ein.

**Stand:** Etappe 1 freigegeben (2026-12-25), umgesetzt, lokal getestet und auf der
Testinstanz installiert: Roster 0.20.1, Bewerbungen 0.3.1. Abgenommen am 2026-12-25; Etappe 2 am selben Tag
freigegeben und umgesetzt: neuer CI-Job `integration` (`docs/ci.md` „Datenbank- und Browsertests“).
Abgenommen am 2026-12-25 („Wenn CI grün, Etappe 2 abgenommen, PR mergen“); grün mit Commit `6847fca`, 12 von 12 Tests.
Roster 0.20.1 und Bewerbungen 0.3.1 am 2026-12-25 auf der Zielseite installiert (`docs/roster-package.md` „0.20.1 auf der
Zielseite“); der Link zu den Regeln ist dort eingetragen. Etappe 3 freigegeben am 2026-12-25 („Etappe 3 freigegeben,
Installation auf der Zielseite auch“), umgesetzt und lokal getestet als Roster 0.21.0, auf der
Testinstanz installiert und abgenommen am 2026-12-25 („Wenn Abgleich erfolgreich, Etappe 3 abgenommen, PR mergen“),
veröffentlicht (PR #67) und auf der Zielseite installiert.
Etappe 4 freigegeben am 2026-12-25 („Danach Roster 0.21.0 auf der Zielseite installieren, Etappe 4 freigegeben“). Etappe 4 ist als Bewerbungen 0.4.0
umgesetzt, lokal getestet und auf der Testinstanz installiert; der neue Satz im Datenschutzhinweis ist freigegeben (beides
2026-12-25: „Ja und ja“). Nach Rückmeldung des Inhabers (2026-12-26) folgt
0.4.1 (Charaktere der Gilde nicht zur Auswahl, Abstand des Knopfs), seit 2026-12-26 auf der
Testinstanz. Darauf folgt 0.4.2 (diese Charaktere als Liste mit
Symbolen und Stufe), seit 2026-12-26 auf der Testinstanz. Testbewerbung des Inhabers
mit echtem Konto angekommen; daraus 0.4.3 (Abstände, Armory-Hinweis). Abgenommen am 2026-12-26, dazu
Winter-Paket 0.1.3 (Schalter über der Kopfleiste). Beides seit 2026-12-26 auf der Zielseite.
Etappe 5 freigegeben am 2026-12-26 („Ja, Etappe 5 mit beiden Korrekturen freigegeben“), umgesetzt und lokal getestet als
Roster 0.22.0 (`docs/roster-package.md` „Versionshinweise 0.22.0“). Zusätzlich enthalten: Erfolglose Armory-Abrufe werden
nicht mehr stündlich als „älter als 30 Tage“ gelöscht und gemeldet, und der Satz „etwa stündlich aufgefrischt“ ist
berichtigt. PKCE (K7) bietet Blizzard nicht an. Seit 2026-12-26 auf der Testinstanz,
abgenommen am selben Tag, veröffentlicht (PR #69) und auf der Zielseite installiert.
Etappe 6 freigegeben am 2026-12-26 („Ja, Roster 0.22.0 auf der Zielseite installieren, Etappe 6 freigegeben“), umgesetzt und
lokal getestet als Raids 0.3.0 (`docs/raids-package.md` „Versionshinweise 0.3.0“).
Seit 2026-12-26 auf der Testinstanz; dort gefunden: leerer Dialog ohne berechtigte Charaktere, behoben in 0.3.1.
0.3.1 seit 2026-12-26 auf der Testinstanz, dort auch die Ablehnung nach dem Anmeldeschluss und das Eintragen geprüft.
Rückmeldung des Inhabers (Abstand unter der Info-Box) behoben in 0.3.2, seit
2026-12-26 auf der Testinstanz. Abgenommen am 2026-12-26 („Etappe 6 abgenommen, PR öffnen und bei grüner CI mergen“),
veröffentlicht (PR #70).
Raids 0.3.2 seit 2026-12-26 auf der Zielseite. Etappe 7 freigegeben am selben Tag („Ja“), umgesetzt und lokal getestet als Roster
0.23.0, Bewerbungen 0.5.0 und Raids 0.4.0 (`docs/roster-package.md` „Tests Etappe 7“).
Seit 2026-12-26 auf der Testinstanz. Entschieden am selben Tag: Interne Kommentare bleiben aus dem Export
(`docs/applications-package.md` „Export persönlicher Daten“); Satz zur 90-Tage-Löschung für die Datenschutzerklärung freigegeben.
Zusammenführen zweier Testkonten am echten Kalender geprüft (`docs/roster-package.md` „Etappe 7 auf der Testinstanz“).
Abgenommen am 2026-12-26 („Etappe 7 abgenommen, PR öffnen, mergen und auf Zielseite installieren“),
veröffentlicht (PR #71) und auf der Zielseite installiert. Etappe 8 freigegeben am 2026-12-26 („Wenn Installation erfolgreich,
Etappe 8 freigegeben“); Entwurf der Kartenansicht freigegeben am selben Tag („Ja“). Lokal umgesetzt und getestet:
Stil 1.1.0, Roster 0.24.0, Bewerbungen 0.6.0, am selben Tag auf der Testinstanz installiert; Druckkorrekturen in Stil 1.1.1 und 1.1.2 (beide Testinstanz)
(`docs/release-notes.md` „1.1.0“ bis „1.1.2“). Die Bewerbungsseite mit zwei Spalten war nicht
Teil der Freigabe (2026-12-27 verworfen, stattdessen eine Spalte in Bewerbungen 0.8.0, mit 0.8.2 veröffentlicht und auf der Zielseite installiert, `docs/applications-package.md`). Karten vom Inhaber auf dem iPhone angesehen („Die Sachen sind gut zu lesen“); dazu gewünscht: Berufs-Symbole und
Hervorhebung der Höchststufe, umgesetzt in Roster 0.25.0, am selben Tag auf der Testinstanz installiert (`docs/roster-package.md` „Versionshinweise 0.25.0“).
Etappe 8 abgenommen am 2026-12-26 („Ja“ auf die Frage nach Abnahme, Pull Request und Merge bei grünem Prüflauf),
veröffentlicht am selben Tag (PR #72, Release-Commit `5f78ead`), auf der Zielseite installiert am selben Tag
(`docs/release-notes.md` „Etappe 8 auf der Zielseite“). Etappe 9 (Pflege: K8, K12, K20–K23) freigegeben am 2026-12-26 („Wenn Installation
erfolgreich, Etappe 9 freigegeben“). Lokal umgesetzt und getestet am selben Tag: Avatare 1.1.1 (K21), Trophäen 0.1.1 (K20),
Winter 0.1.4 (K22, K23), Roster 0.26.0 (K8), Bewerbungen 0.7.0 (K12, K8), dazu PHPStan in der CI (`docs/ci.md`). `LootAndOrderRaidHandler`
(512 Zeilen) blieb ungeteilt, weil der Plan für das Raid-Paket keine neue Version vorsieht. Am selben Tag auf der Testinstanz
installiert (`docs/roster-package.md` „Etappe 9 auf der Testinstanz“); vom Inhaber geprüft, dazu gewünscht: Battle.net-Logo auf dem Verknüpfungsknopf
(Roster 0.26.1), ebenso auf der Bewerbungsseite (Bewerbungen 0.7.1).
Beide am selben Tag auf der Testinstanz installiert. Etappe 9 abgenommen am 2026-12-26 („Wenn Installation erfolgreich, Etappe 9
abgenommen, PR öffnen und mergen“), veröffentlicht am selben Tag (PR #73, Release-Commit `391024f`). Am selben Tag auf der Zielseite
installiert (`docs/roster-package.md` „Etappe 9 auf der Zielseite“). Damit sind alle neun Etappen umgesetzt; zurückgestellt bleiben K5 und K27.
