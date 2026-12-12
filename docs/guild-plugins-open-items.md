# Gilden-Plugins: offene Punkte (Planung)

Stand: **2026-12-11**, nach Roster 0.9.0 und Bewerbungen 0.2.3 (veröffentlicht mit PR #13, auf Testinstanz und
Zielseite installiert). Sammelt alles, was aus der ursprünglichen Ideensammlung (`docs/guild-plugins-evaluation.md`,
Backlog §4, Fahrplan §5) und aus den Paket-Dokus noch offen ist. Neue Arbeit beginnt hier; jeder Punkt braucht vor der
Umsetzung eine eigene Freigabe des Inhabers (AGENTS.md).

Kennzeichnung wie in den übrigen Dokus: **geprüft** = selbst belegt (Quelltext, Testinstanz, API-Antwort), **offen** =
nicht geprüft oder nicht entschieden.

## Übersicht

| Nr. | Punkt | Priorität (§4) | Stand | Nächster Schritt |
|---|---|---|---|---|
| O1 | Raid-Anmeldung mit Rolle im Kalender | 2 | Machbarkeit geprüft (§2.7), kein Code | technische Restfragen lesend klären, Plan zur Freigabe |
| O2 | Gildenrang → Benutzergruppe | 2 | nicht begonnen | Konzept (Zuordnung, Entfernen, Schutz privilegierter Gruppen) |
| O3 | Discord-Anbindung | 3 (kaufen) | vermutlich hinfällig | Bestätigung durch den Inhaber |
| O4 | Anzeigen: Level-Fortschritt, Berufe-Verzeichnis, Gilden-Erfolge/-Aktivität | 3 | Roster 0.10.0 (B1, L1, L2) umgesetzt, auf der Testinstanz abgenommen (2026-12-11) | PR, danach Zielseite (Freigabe); danach B2 |
| O5 | Bewerbungen: Battle.net-Registrierung (E7), Rechte für registrierte Bewerber (E8) | – | „später“ entschieden | erst auf Wunsch des Inhabers |
| O6 | Avatar-Paket: Klasse aus der API statt aus dem Profilfeld | – | nicht entschieden (§3) | Entscheidung, welche Quelle gilt |
| O7 | Guides als Artikel | 1 | Kategorien angelegt | Inhalte (Redaktion, kein Code) |
| O8 | Ungetestete Fälle | – | offen | bei Gelegenheit mit echten Konten |
| O9 | Betrieb der Zielseite im Wartungsmodus | – | Wartungsmodus seit 2026-12-11 aus | prüfen, ob alle Cronjobs wieder regelmäßig laufen |
| O10 | Weltereignisse (Feiertage, Dunkelmond-Jahrmarkt) im Kalender | – | Machbarkeit geprüft, iCal-Import auf der Testinstanz belegt (ohne Aktualisierung bestehender Termine), kein Code | Entscheidungen des Inhabers (§O10 „Offen“), danach Plan zur Freigabe |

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
- **Offen:** Erbt `calendar\data\event\date\EventDateAction` von `AbstractDatabaseObjectAction`? Name der
  Teilnahmetabelle? Aktualisierung der Übersicht ohne Neuladen? Ob auf der Zielseite schon Raid-Termine oder
  Kalender-Kategorien bestehen (nicht geprüft). Kalender-Quelltexte nicht ins Repository übernehmen (Lizenz).

## O2 Gildenrang → Benutzergruppe

- **Ausgangslage (geprüft, §2.3):** `UserGroupAssignmentCronjob` des Core fügt nur hinzu (`deleteOldGroups => false`);
  bei Rangverlust oder Gildenaustritt entfernt er niemanden → eigene Logik nötig.
- **Vorgaben aus der Bewertung (§3 Punkt 5):** nur nach **nachgewiesener** Verknüpfung (Battle.net oder ACP-Zuordnung);
  nur für Gruppen ohne Moderations- oder Admin-Rechte.
- **Offen:** Zuordnung Rang → Gruppe (ACP-Option je Rang wie die Rangnamen?), Verhalten bei mehreren Charakteren eines
  Benutzers (höchster Rang? Main?), Entfernen bei Austritt, Umgang mit manuell gesetzten Gruppen.

## O3 Discord-Anbindung

- Vorschlag 2026-12-09: kaufen („Discord-Sync“ für 6.2, braucht „Discord API“; §2.4), sinnvoll erst nach O2.
- **Wahrscheinlich hinfällig:** Vorgabe des Inhabers zu den Gildenregeln (2026-12-11, `docs/guild-forum-structure.md`):
  „kein Discord und kein TeamSpeak im Einsatz“. **Offen:** Bestätigung, dass der Punkt entfällt.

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
abgenommen (2026-12-11, „Freigegeben“). Offen: PR, Zielseite (mit Freigabe); danach B2.

## O5 Bewerbungen: spätere Bausteine

- **E7** Battle.net-Registrierung und -Anmeldung für Mitglieder: „ja, gerne später als eigener Baustein“
  (`docs/application-concept.md`).
- **E8** mehr Möglichkeiten oder Rechte für registrierte Bewerber: „später zu prüfen“.

## O6 Avatar-Paket und API

Das Avatar-Paket fragt Volk und Klasse manuell ab; mit verknüpftem Main-Charakter könnten beide aus der API kommen
(§3, „Synergie“). **Offen:** welche Quelle gilt (Profilfeld, API oder API als Vorschlag).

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

## O10 Weltereignisse im Kalender (Feiertage, Dunkelmond-Jahrmarkt)

Wunsch des Inhabers (2026-12-11): globale Events wie den Dunkelmond-Jahrmarkt in den Kalender der Webseite übernehmen.
Auswahl: „Feiertage und Jahrmarkt, Plan festhalten und Format prüfen“.

### Befunde (geprüft 2026-12-11)

- **Blizzard-API ohne Termine.** Die Dokumentation (im Browser geladen) listet 38 Game-Data-, 20 Profile- und 13
  Classic-Gruppen; keine heißt „holiday“, „calendar“, „event“ oder „schedule“ (0 Treffer). Eigene Abrufe (EU): `holiday`,
  `world-event`, `event`, `calendar` → 404 in `static-forever-eu`, `dynamic-forever-eu` und `static-eu`/`dynamic-eu`;
  Gegenprobe `playable-class/index`, `achievement-category/index`, `quest/category/index` → 200. Die API kennt die
  Feste nur als Quest-Kategorien ohne Termine (z. B. 364 „Dunkelmond-Jahrmarkt“, 366 „Mondfest“, 369 „Sonnenwendfest“).
  14 API-Abrufe, 1 Token.
- **Termine stehen im Spielclient**, Tabellen `Holidays`, `HolidayNames`, `HolidayDescriptions` (Zweig `wowf`,
  bezogen als CSV über den Datenbank-Betrachter wago.tools, Build 1.60.1.71346 (neuester gelistet am 2026-12-11; CSV
  ohne Build-Angabe byte-gleich); keine Veröffentlichung von Blizzard). Kodierung des Feldes
  `Date_n` (selbst dekodiert): Bits 0–5 Minute, 6–10 Stunde, 14–19 Tag − 1, 20–23 Monat − 1, 24–28 Jahr − 2000
  (31 = jedes Jahr); `Duration_n` in Stunden.
- **Dunkelmond-Jahrmarkt:** zwei Einträge im Wechsel, je 168 h ab Montag 04:00. Der Ort steht in der Beschreibung:
  ID 263 „diesmal im Wald von Elwynn“, ID 264 „diesmal am Fuße von Donnerfels“. Die Termine lassen sich **nicht
  berechnen**: Die Regel „Montag nach dem ersten Freitag“ trifft für 2026-08-03 und 2027-05-03 nicht zu. Die Tabelle
  reicht für Elwynn bis 2027-11-08 und für Donnerfels bis 2028-02-07; der Termin im Januar 2028 fehlt noch.
- **Feiertage im Zeitraum 12/2026–12/2027** (Serverzeit laut Tabelle):

  | Fest (ID) | Beginn | Ende |
  |---|---|---|
  | Winterhauchfest (141, jährlich) | 15.12.2026 06:00 (ebenso 15.12.2027) | 02.01.2027 06:00 |
  | Mondfest (327) | 02.02.2027 10:00 | 16.02.2027 10:00 |
  | Liebe liegt in der Luft (335, jährlich) | 11.02.2027 06:00 | 16.02.2027 06:00 |
  | Nobelgartenfest (181) | 29.03.2027 10:00 | **keine Dauer in der Tabelle** |
  | Sonnenwendfest (341, jährlich) | 21.06.2027 04:00 | 05.07.2027 04:00 |
  | Feuerwerksspektakel (62, Region 1) | 04.07.2027 06:00 | 05.07.2027 00:00 |
  | Erntedankfest (321) | 11.09.2027 10:00 | 18.09.2027 10:00 |
  | Schlotternächte (324, jährlich) | 18.10.2027 04:00 | 02.11.2027 04:00 |

  Nicht übernommen: „Zu den Waffen“ (Schlachtfelder, wöchentlich), das Angelturnier im Schlingendorntal (jeden Sonntag
  14–16 Uhr), Einträge ohne Namen (IDs 1, 161, 281, 1879, 1896) und die Kinderwoche (letzter Termin 2025).
  Feuerwerksspektakel hat als einziger Eintrag `Region` 1; die Fanseite undying.app nennt es „Americas only“ → für EU
  vermutlich nicht relevant (abgeleitet, nicht belegt).
- **Abgleich:** undying.app nennt dieselben Jahrmarkt- und Festtermine und dieselbe Quelle. warcraftmaps.com führt den
  Jahrmarkt im November 2026 nicht, die Tabelle enthält ihn (09.11.2026, ID 263).
- **Kalender-Import (Testinstanz, WoltLab Suite Calendar 6.2.9):**
  - ACP „Termin-Importe“: Titel, URL, Kategorie, Autor, Deaktivieren. Sprachvariable
    `calendar.event.import.description`: „Unterstützt den Import von Terminen im vCalendar- und iCalendar-Format.“
  - Speichern prüft den Inhalt nicht (Import mit einer HTML-Seite als URL wurde ohne Fehler gespeichert und lief ohne
    Fehlermeldung).
  - **iCalendar belegt:** Testdatei mit zwei Terminen (`UID`, `DTSTART`/`DTEND` mit `TZID=Europe/Berlin` und
    `VTIMEZONE`), über die Mediathek öffentlich abrufbar (`text/calendar`). Cronjob „Importiert Kalender-Termine“
    (`15 * * * *`) von Hand ausgeführt → beide Termine angelegt, Zeiten richtig (`2026-12-07T04:00:00+01:00` bis
    `2026-12-14T04:00:00+01:00`), Titel aus `SUMMARY`, Text aus `DESCRIPTION`, Autor und Kategorie wie im Import.
  - **Mindestabstand:** Ein zweiter Lauf zwei Minuten später ließ denselben Import aus („Letzter Durchlauf“ unverändert,
    Datei nicht abgerufen); ein neu angelegter Import lief sofort. Auch der reguläre Lauf um 21:17 ließ einen Import
    aus, dessen letzter Durchlauf 21:00 war, ebenso die Läufe um 22:18 und am 2026-12-12 um 08:28; erst der Lauf am
    2026-12-12 um 21:15:19 las ihn wieder ein → Abstand **mehr als 11 h, höchstens etwa 24 h** (vermutlich täglich,
    nicht belegt). Bearbeiten des Imports setzt den letzten Durchlauf nicht zurück.
  - Der Cronjob lief nur nach Seitenaufrufen im Browser (mit JavaScript); drei Abrufe der Startseite per `curl` um
    22:17–22:18 stießen den fälligen Lauf von 22:15 nicht an, ein Browseraufruf direkt danach schon (22:18:16).
  - **Gleiche `UID` in einem zweiten Import → Duplikate:** Ein neuer Import mit geänderter Datei (gleiche UIDs, Titel
    und Endzeit des Jahrmarkts geändert) legte zwei weitere Termine an; die beiden vorhandenen blieben unverändert. Der
    Kalender gleicht UIDs also nicht importübergreifend ab.
  - **Löschen eines Imports löscht seine Termine nicht** (die Termine des gelöschten Imports blieben erhalten).
  - **Geänderter Termin im selben Import → neuer Termin, keine Aktualisierung** (geprüft 2026-12-12): Import 2 las
    die geänderte Datei (gleiche UIDs; Jahrmarkt mit neuem Titel und Ende 05:00 statt 04:00, Winterhauch unverändert).
    Ergebnis: neuer Termin 5 „… v2“ (Ende 05:00); Termin 1 blieb unverändert stehen; der unveränderte Winterhauch wurde
    **nicht** doppelt angelegt. Der Abgleich hängt also nicht nur an der `UID`, sondern auch am Inhalt (genaue Regel
    nicht belegt). Folge: Jede Änderung an einem schon importierten Termin erzeugt ein Duplikat; der alte Termin muss
    von Hand gelöscht werden.
  - Nicht geprüft: ob Termine entfernt werden, die aus dem Feed verschwinden (nach den Befunden oben unwahrscheinlich).
  - Testdaten aufgeräumt: am 2026-12-11 Importe 1 und 3, Termine 3 und 4, Mediathek-Datei 1; am 2026-12-12 Import 2,
    Termine 1, 2 und 5, Mediathek-Datei 2 (Termine endgültig gelöscht, alle Seiten 404; Import-Liste und Mediathek leer).

### Vorschlag (nicht freigegeben)

1. **Neues kleines Paket „Weltereignisse“** (statt Roster-Paket: kein Bezug zu Charakteren, unabhängig installierbar;
   braucht nur den Core, nicht den Kalender).
2. **Daten im Paket:** ein Build-Skript wandelt die drei Tabellen eines Client-Builds in eine JSON-Datei (nur Feiertage
   und Jahrmarkt, Region 0); kein Abruf von Drittanbietern zur Laufzeit. Je Patch mit neuen Terminen eine neue
   Paketversion. Testdaten unter `tests/fixtures/`.
3. **Feed:** öffentliche Seite des Pakets liefert `text/calendar` mit Terminen von −30 bis +400 Tagen. Je Termin eine
   feste `UID` aus Tabellen-ID und Beginn (z. B. `holiday-264-20261207@<Domain>`), Titel deutsch („Dunkelmond-Jahrmarkt
   (Donnerfels)“), Beschreibung aus `HolidayDescriptions`.
4. **Kalender:** eigene Kategorie (z. B. „Weltereignisse“) und ein Termin-Import mit der Feed-URL, auf Testinstanz und
   Zielseite von Hand im ACP (jeweils mit Freigabe). Keine Änderung an Kalender-Dateien.
   Wegen der Befunde oben: genau **ein** Import je Feed und Seite; den Import nie löschen und neu anlegen (sonst
   Duplikate, alte Termine bleiben). Ein einmal ausgelieferter Termin darf sich im Feed **nie ändern** (UID, Titel,
   Zeiten, Beschreibung): Texte vor der ersten Auslieferung festlegen. Verschiebt Blizzard einen Termin, entsteht ein
   neuer Termin; den alten löscht ein Offizier von Hand. Neue Termine erscheinen spätestens etwa einen Tag nach dem
   Update des Pakets.
5. **Alternative ohne diese Einschränkung:** Das Paket legt Termine selbst im Kalender an und aktualisiert sie
   (eigene Zuordnung Tabellen-ID → Termin). Braucht die Programmierschnittstelle des Kalenders (Quelltext lizenziert,
   nicht im Repository, nicht geprüft) → mehr Aufwand und Abhängigkeit von Kalender-Interna.

### Offen

- Zeitzone der Serverzeit (EU): Die Tabelle speichert Zeiten ohne Zone. Prüfung durch den Inhaber im Spiel: Endet der
  laufende Jahrmarkt am Montag, 14.12.2026, um 04:00 deutscher Zeit?
- Nobelgartenfest ohne Dauer: als ganztägiger Termin am Starttag eintragen oder weglassen?
- Name der Kategorie, Autor der Termine (eigenes Benutzerkonto oder Administrator), Sichtbarkeit (Vorschlag: für alle).
- Rechtliches: Nutzungsbedingungen von wago.tools und Übernahme von Daten aus dem Spielclient nicht geprüft.
