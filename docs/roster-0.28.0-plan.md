# Roster 0.28.0: Plan (Gildenhalle mit Quest-Gefährten, Dungeon-Siege speichern)

Stand: **2026-12-27**. Status: **freigegeben mit den Empfehlungen E1 bis E7 und lokal gebaut**
(„Plan freigegeben mit deinen Empfehlungen, baue Roster 0.28.0“, 2026-12-27). Umsetzung und Testnachweise:
`docs/roster-package.md`, Abschnitt „Versionshinweise 0.28.0“. Auftrag des Inhabers vom 2026-12-27: „Ja, Plan für Roster 0.28.0 erstellen. Plan als Artefakt mit gerenderten Bildern erstellen und zusätzlich
aufzeigen wo auf welchen Seiten welche neuen Boxen und Informationen angezeigt werden. Zudem prüfen, ob dafür und für weitere
Ausbauideen eine neue gildeneigene und gildeninterne Seite sinnvoll ist.“ Die Bilder stehen im Artefakt zum Plan.

Kennzeichnung: **geprüft** = am 2026-12-27 im Quelltext, mit lesenden API-Abrufen (EU, `profile-forever-eu`/
`static-forever-eu`, `de_DE`, 7 Gildencharaktere) oder lesend auf der Zielseite belegt; **offen** = erst bei der Umsetzung oder
im Test zu klären.

## 1. Ziel

1. **Gildenhalle:** eine neue Seite nur für Gildenmitglieder. Erster Inhalt sind die **Quest-Gefährten**: Welche offenen Quests
   haben mehrere Charaktere der Gilde gleichzeitig, zuerst die Dungeon-Quests.
2. **Dungeon-Siege** ab jetzt speichern. Daraus entsteht später die Dungeon-Chronik.

Nicht enthalten: Chronik-Seite, Ruhmeshalle, Werkbank, Verabredung über Kalender oder Unterhaltung, Benachrichtigungen,
Fortschritt oder Stufe einer Quest (beides liefert die API nicht, 3.1).

## 2. Entscheidungen (wie empfohlen freigegeben, 2026-12-27)

| Nr. | Frage | Empfehlung | Alternative |
|---|---|---|---|
| E1 | Eigene Seite? | Ja, „Gildenhalle“ unter „Mitglieder“ (Abschnitt 4) | nur eine Box oder je Idee eine Einzelseite |
| E2 | Wer sieht sie? | Neues Gruppenrecht `user.lootandorder.canViewGuildHall`, Vorgabe nur Administratoren. Danach im ACP für „Gildenmitglied“, „Offizier“ und „Moderatoren“ einschalten | bestehendes Roster-Recht; dann sehen auch Gäste die Quests |
| E3 | Charaktere ohne Benutzerkonto mitzeigen? | Ja, nur in der Gildenhalle. Heute sind 2 von 7 Charakteren verknüpft, beide mit demselben Konto. Ohne die übrigen gäbe es **0** gemeinsame Quests | nur verknüpfte Charaktere; die Seite bleibt leer, bis sich weitere Mitglieder registrieren |
| E4 | Wie lange gilt ein Questlog als aktuell? | 14 Tage seit dem letzten Login: 10 gemeinsame Quests | ohne Grenze: 15, davon 5 nur durch einen Charakter, der seit 19,9 Tagen nicht gespielt hat |
| E5 | Was sehen Gäste und Registrierte ohne Gildencharakter? | Auf dem Dashboard nur die Zahl der gemeinsamen Quests, ohne Namen und Titel | keine Box |
| E6 | Gespeicherte Siege schon zeigen? | Ja, als Box „Dungeon-Siege“ in der Gildenhalle | nur speichern, Anzeige erst mit der Chronik |
| E7 | Quests eines Charakters ausblendbar? | Ja, Schalter je Charakter unter „Meine Charaktere“, Vorgabe sichtbar | kein Schalter |

## 3. Befunde

### 3.1 Quests (geprüft)

- `/profile/wow/character/{slug}/quests`: 1 Abruf je Charakter. `in_progress` nennt je Quest nur ID und Namen. **Kein
  Fortschritt, keine Stufe, kein Zeitpunkt.** Der Name ist immer englisch, auch mit `locale=de_DE` (ergänzt bei der Umsetzung);
  den deutschen Titel liefert erst der Katalog.
- `/data/wow/quest/{id}`: 99 von 99 abgefragten Quests antworten mit 200. Gebiet bei 94, eine Kategorie bei den übrigen 5
  (zum Beispiel „Druide“). Typ bei 21: 15 „Dungeon“ (ID 81), 5 „Elite“, 1 „PvP“. Eine Stufe fehlt in allen 99 Antworten.
- Heute 96 verschiedene offene Quests bei 7 Charakteren, 15 davon bei mindestens zwei Charakteren verschiedener Spieler. Mit der
  Grenze aus E4 sind es 85 und 10. Von den 10 sind 3 Dungeon-Quests, alle im Ragefireabgrund, mit denselben 2 Charakteren.
- Der einzige Charakter über Stufe 50 teilt keine Quest. Der Nutzen liegt heute bei den Charakteren der Stufen 10 bis 28.
- Gleicher Titel heißt nicht gleiche Quest: „Verborgene Feinde“ gibt es offen als 5726 (Orgrimmar) und 5728
  (Ragefireabgrund, Dungeon). Verglichen wird deshalb die ID.
- Die Stufen können weit auseinanderliegen (Ragefireabgrund: 28 und 11). Deshalb steht die Stufe am Namen.

### 3.2 Dungeon-Siege (geprüft, soweit nicht anders vermerkt)

- `/achievements/statistics`: 1 Abruf je Charakter. Unter „Boss-Kills“ je Endgegner ID, Name mit Dungeon in Klammern, Anzahl und
  Zeitpunkt. Heute 18 Einträge bei 3 Charakteren, 14 verschiedene Endgegner, 21 Siege.
- Ein Login ändert den Zeitpunkt nicht: Bei einem Charakter mit neuem Login änderten sich 29 von 65 Werten, darunter kein Sieg.
- Der Zeitpunkt taugt als Tag, nicht als Uhrzeit: Zwei verschiedene Endgegner (Scharlachrotes Kloster, Scharlachrote Hallen)
  tragen dieselbe Sekunde.
- **Offen:** Ob ein weiterer Sieg den Zeitpunkt überschreibt. Der Feldname `last_updated_timestamp` spricht dafür. Dann ist das
  Datum des ersten Siegs ohne eigene Speicherung verloren.
- **Offen:** Ob Raidbosse hier erscheinen. Bisher hat kein Charakter einen besiegt.
- Quest und Statistik nennen denselben Dungeon verschieden: „Ragefireabgrund“ und „Flammenschlund“ (Bazzalan kommt in beiden
  vor). Beide Namen bleiben, wie die API sie liefert.

### 3.3 Abruf (geprüft)

- Bei 5 von 5 Charakteren mit unverändertem `last_login_timestamp` waren Quests und Statistik gleich. Ein neuer Abruf ist also
  nur nach einem neuen Login nötig.
- Heute 8 Anfragen je Charakter. Mit Quests und Statistik höchstens 10, bei der heutigen Obergrenze von 40 Charakteren je Stunde
  also höchstens 400 statt 320. Laut Blizzard sind 36.000 je Stunde erlaubt.

### 3.4 Zielseite (geprüft)

- Gruppen: 3 Benutzer insgesamt, davon 2 Administratoren, **1 in „Gildenmitglied“**, 0 in „Offizier“ und „Moderatoren“.
- „Mitglieder“ hat als Gast 7, angemeldet 8 Unterpunkte.
- Ein siebter Hauptpunkt „Gilde“ passt mit dem Administratorkonto bei 1440 px. Bei 1280, 1100 und 1025 px reicht er in die
  Benutzerleiste; bei 1280 px angesehen: Der Core schiebt ihn hinter einen Blätterpfeil. Mitglieder ohne Moderationssymbol haben
  etwas mehr Platz (nicht gemessen).

## 4. Prüfung: Lohnt sich eine gildeninterne Seite?

**Ja, als eine Seite mit späteren Unterseiten. Der Nutzen hängt aber daran, dass sich mehr Mitglieder registrieren:** Heute
sähe sie außer den Administratoren niemand (3.4).

| Weg | Dafür | Dagegen |
|---|---|---|
| A: nur Boxen auf vorhandenen Seiten | wenig Aufwand | Das Dashboard ist öffentlich und die Seitenleiste hat schon 5 Boxen. Für 10 Quests mit Namen ist eine Box zu klein |
| B: je Idee eine Einzelseite | jede Seite ist direkt verlinkt | „Mitglieder“ wächst mit Quests, Chronik, Ruhmeshalle und Werkbank von 8 auf 12 Unterpunkte |
| **C: Gildenhalle (Empfehlung)** | ein Menüpunkt, ein Recht, ein Ort für alles Interne; weitere Themen kommen als Reiter dazu | ein Klick mehr zu den späteren Themen; braucht die Box auf dem Dashboard als Einstieg |

Eine im ACP angelegte Seite (ohne Paket) scheidet aus: Die Auswertung braucht ohnehin Paketcode, und Seite, Recht und Texte wären
dann nicht versioniert und nicht getestet.

| Ausbauidee | Ort | Sichtbar für |
|---|---|---|
| Quest-Gefährten (0.28.0) | Gildenhalle, Kurzfassung auf dem Dashboard | Mitglieder; Gäste nur die Zahl |
| Dungeon-Chronik | Gildenhalle, eigener Reiter | Mitglieder; Erstsiege wären auch als öffentliche Werbung denkbar |
| Ruhmeshalle, Ruf der Gilde | Gildenhalle, eigener Reiter | Mitglieder |
| Werkbank mit Auktionspreisen | Gildenhalle, Verweis von „Rezepte“ | Mitglieder |
| Raid-Bereitschaft | Gildenhalle und Raid-Termin | Mitglieder |
| Spielstatus | Dashboard | alle |
| Gegenstandslinks | Forum | wie der Beitrag |

Roster, Berufe, Rezepte und Armory bleiben, wo sie sind, und so sichtbar wie bisher (Entscheidung 2026-12-09).

## 5. Seitenplan 0.28.0

| Seite | Neu | Wo | Wer |
|---|---|---|---|
| **Gildenhalle** (neu) | „Gemeinsam in den Dungeon“, „Gemeinsame Quests“ nach Gebiet, „Mitstreiter gesucht“; Filter „Nur mit meinen Charakteren“ | Inhalt | Recht aus E2 |
| Gildenhalle | Box „Dungeon-Siege“ (E6), vorhandene Box „Aufstiege“ | Seitenleiste rechts | Recht aus E2 |
| **Dashboard** | Box „Quest-Gefährten“: bis zu 3 Gebiete und Verweis zur Gildenhalle | Seitenleiste rechts, über „Statistiken“ | Recht aus E2 |
| Dashboard | dieselbe Box, nur Zahl (E5) | gleiche Stelle | alle anderen |
| **Menü „Mitglieder“** | Unterpunkt „Gildenhalle“ | an erster Stelle der Gildenseiten, vor „Gilden-Roster“ | Recht aus E2 |
| **Meine Charaktere** | Schalter „Offene Quests in der Gildenhalle zeigen“ (E7) | je Charakter | eigener Charakter |
| **ACP, Gruppenrechte** | Recht „Kann die Gildenhalle sehen“ | Kategorie „Loot & Order“ | Administratoren |
| Datenexport des Kontos | offene Quests und Siege der eigenen Charaktere | Exportdatei | eigenes Konto |
| Gilden-Roster, Berufe, Rezepte, Armory, Kalender, Forum | nichts | – | unverändert |

Ohne gemeinsame Quests erscheint die Dashboard-Box nicht; die Gildenhalle zeigt dann einen Hinweis. Beide Boxen lassen sich im
ACP verschieben und abschalten.

## 6. Umsetzung

1. **Tabellen** (alle mit Fremdschlüssel auf den Charakter, gelöscht mit ihm):
   `lootandorder_character_quest` (Charakter, Quest-ID), `lootandorder_character_boss_kill` (Charakter, Statistik-ID, Anzahl,
   Zeitpunkt; ein neuer Eintrag je gestiegener Anzahl). Dazu der Katalog `lootandorder_quest` (ID, Sprache, Titel, Gebiet oder
   Kategorie, Typ, Abrufstand) ohne Personenbezug und je Charakter der Login, zu dem die Daten gehören, sowie der Schalter aus E7.
2. **Abruf:** im bestehenden Armory-Cronjob (alle 15 Minuten), nur wenn sich der Login geändert hat. Ein Fehler bei Quests oder
   Statistik darf die Armory nicht aufhalten. Leere oder unvollständige Antworten löschen keinen gespeicherten Stand.
3. **Questnamen:** eigener Cronjob nach dem Muster von `RecipeRefresh` (25 je Lauf, `RefreshBackoff`). Bei 99 Quests sind das 4
   Läufe, also rund eine Stunde nach dem Update. Bis dahin steht der englische Name aus dem Charakterabruf da.
4. **Auswertung** in einer eigenen Klasse ohne Ausgabe: gleiche Quest-ID bei mindestens zwei Charakteren in der Gilde, Login
   höchstens 14 Tage alt, Schalter an. Mehrere Charaktere mit demselben Benutzerkonto zählen als einer. **Grenze:** Bei nicht
   verknüpften Charakteren ist nicht erkennbar, ob sie demselben Spieler gehören. Die Texte sprechen deshalb von „Charakteren“.
5. **Darstellung:** Seite und Boxen mit den Bausteinen der Armory (Metallrahmen, Stahlleiste, Pergament). Ob dafür eine neue
   Stilversion nötig ist, ist **offen**; die Vorschau nutzt Stil 1.1.8 und einige zusätzliche Regeln. **Ergebnis:** nicht nötig, die
   Regeln stehen im Roster-Paket.
6. **Pakete:** `release.conf` 0.28.0, Sprachdateien de/en, Versionshinweise in `docs/roster-package.md`.

## 7. Datenschutz

- Neu ist, **was** jemand gerade spielt. Das ist persönlicher als Stufe oder Ausrüstung. Deshalb E2 (nur intern) und E7
  (abschaltbar).
- Der heutige Text nennt Quests und Dungeon-Siege nicht. Vorschlag für den Battle.net-Abschnitt: „Offene Quests und besiegte
  Dungeon-Endgegner Ihrer Charaktere zeigen wir nur Mitgliedern der Gilde. Die Anzeige der Quests können Sie unter „Meine
  Charaktere“ abschalten. Öffentlich nennen wir nur die Anzahl gemeinsamer Quests.“ Einfügen erst mit eigener Freigabe.
- **Zu bedenken bei E3:** Der Abschnitt stützt sich auf die Einwilligung beim Verknüpfen. Für Charaktere ohne Benutzerkonto gibt
  es keine. Das gilt schon heute für Roster und Armory; die Quests kämen dazu. Das ist keine Rechtsberatung.
- Löschung: mit dem Charakter, nach der bestehenden Regel (30 Tage ohne Aktualisierung bei Blizzard).

## 8. Tests

1. Logik: gleiche und verschiedene IDs bei gleichem Titel, ein Konto mit zwei Charakteren, 14-Tage-Grenze, Schalter, ausgetretene
   Mitglieder, Quest ohne Gebiet, leeres Questlog, 0 Treffer.
2. Datenbank mit API-Attrappe: Login unverändert (kein Abruf), neuer Login, 404, Fehler, Drosselung; Anzahl steigt, bleibt
   gleich, sinkt.
3. Rechte: Seite, Boxen, Menü und Export als Gast, Registrierter, Gildenmitglied und Administrator. **Die Gastansicht darf weder
   Namen noch Questtitel enthalten**, geprüft im HTML.
4. Browser bei 390, 768, 1024 und 1440 px, im Core-Stil und im Stil „Loot & Order“: Überbreite, Skriptfehler, Tastatur,
   Kontrast, axe.
5. Update 0.27.2 → 0.28.0, Neuinstallation und Deinstallation lokal; alle bestehenden Prüfgruppen.

## 9. Ablauf

1. Freigabe dieses Plans mit E1 bis E7.
2. Bau in getrennten Commits (Speichern, Auswertung, Seite, Boxen, Schalter), lokale Tests, Bildschirmfotos.
3. Je mit eigener Freigabe: Testinstanz und Abnahme, PR und Veröffentlichung, Datenschutztext, Zielseite, Gruppenrecht setzen.

## 10. Risiken

| Risiko | Umgang |
|---|---|
| Kaum jemand sieht die Seite, solange nur 1 Mitglied registriert ist | Zahl auf dem Dashboard als Anreiz (E5); Mitglieder im Spiel oder Discord einladen |
| Wenige Überschneidungen bei 7 Charakteren | „Mitstreiter gesucht“ zeigt auch Dungeon-Quests ohne Partner |
| Quest abgegeben oder abgebrochen, Anzeige veraltet | Stand steht im Seitenkopf; Quests erneuern sich nach dem nächsten Ausloggen |
| Die Forever-API ist nicht dokumentiert, Felder können sich ändern | Prüfung der Antwortform, sonst bleibt der letzte Stand |
