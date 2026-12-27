# Forenstruktur, Gruppe „Offizier“ und Bewerbung (Schritt 1 „Basis“)

Schritt 1 des Fahrplans der Gilden-Plugins (`docs/guild-plugins-evaluation.md` §5): Einrichtung mit Bordmitteln von
Core 6.2.9 und Forum 6.2.9, ohne Eigenentwicklung. Freigegeben vom Projektverantwortlichen am 2026-12-09: „Ja, mit
Schritt 1 Basis auf der Testinstanz weitermachen. Lege zudem eine Benutzergruppe "Offizier" an, die an den Moderator
angelehnt ist und auch die notwendigen Rechte für das Roster hat. Lege zudem eine generelle sinnvolle Struktur im Forum
an für eine WoW-Gilde, die primär eine Feierabendgilde ist.“

Dieses Dokument ist zugleich die Vorlage für die Zielseite, die der Projektverantwortliche selbst einrichtet. Die
Skripte unter `scripts/testenv/` legen dasselbe über die regulären ACP-Formulare an.

Stand: siehe Abschnitt „Testinstanz“.

## Leitlinien

- **Feierabendgilde:** wenige, klar benannte Foren; keine Pflichttermine in den Texten; Abwesenheiten als freiwilliger
  Hinweis für die Raidplanung.
- **Öffentlich, was neugierig macht** (Ankündigungen, Gildeninfo, Vorstellungen, Gildenleben, Taverne): Gäste dürfen
  lesen, schreiben nur angemeldete Benutzer. Das entspricht der Entscheidung vom 2026-12-09, dass alle das Roster
  sehen dürfen.
- **Privat, was Personen betrifft:** Bewerbungen sieht nur die Gilde (Bewerbungs-Paket seit E9; vorher private Themen),
  Abwesenheiten nur
  für angemeldete Benutzer, der Offiziersbereich nur für Offiziere und Administratoren.
- **Rechte über Gruppen, nicht über Einzelbenutzer;** möglichst wenige Ausnahmen je Forum. Alles, was nicht genannt
  ist, kommt aus den Gruppenrechten der Instanz.

## Benutzergruppe „Offizier“

Angelegt als **Kopie der Gruppe „Moderatoren“** (ACP → Benutzergruppen → Moderatoren bearbeiten → „Mehr Optionen“ →
„Kopieren“):

| Einstellung beim Kopieren | Wert | Grund |
|---|---|---|
| Mitglieder kopieren | Nein | Offiziere werden einzeln zugewiesen |
| Berechtigungen kopieren | Ja | alle Rechte der Moderatoren, u. a. die globalen Moderationsrechte im Forum (51 `mod.*`, darunter „Kann private Themen sehen“ für die Bewerbungen) |
| Objekt-Berechtigungen kopieren | Ja | Rechte der Moderatoren in einzelnen Foren, Kategorien usw. übernehmen |

Danach in der Bearbeitung der Kopie:

| Feld / Recht | Wert |
|---|---|
| Name | „Offizier“ (Sprachauswahl vor dem Feld auf „einsprachig“, sonst bliebe „Moderatoren (2)“ als Sprachvariable) |
| Beschreibung | „Gildenoffiziere von Loot & Order: moderieren das Forum wie die Moderatoren, sehen private Bewerbungen und den Offiziersbereich, ordnen im ACP Charaktere Benutzern zu.“ |
| Administration → Allgemein → „Kann die Administrationsoberfläche aufrufen“ | Ja |
| Administration → Benutzer → Loot & Order → „Kann Charaktere Benutzern zuordnen“ | Ja |
| Benutzer → Loot & Order → „Kann das Gilden-Roster sehen“ | Ja (schon von den Moderatoren übernommen) |

Weitere Administrationsrechte hat die Gruppe nicht; das ACP sollte Offizieren deshalb nur „Charaktere zuordnen“ zeigen
(lokal mit Roster-Paket 0.5.0 für einen Benutzer mit nur diesem Recht geprüft, auf der Testinstanz noch nicht). Priorisierung (100), Online-Markierung und „Auf Team-Seite anzeigen“ stammen von den
Moderatoren. Einen eigenen Benutzerrang „Offizier“ gibt es nicht (nicht beauftragt); Offiziere zeigen den Rang ihrer
übrigen Gruppen.

Skript: `node scripts/testenv/create-officer-group.cjs <baseUrl>`.

## Forenstruktur

Vorgabe: `scripts/testenv/guild-forum-structure.json`, Skript: `node scripts/testenv/create-guild-boards.cjs <baseUrl>`.
Rechte (ACL) im Reiter „Berechtigungen“ des Forums; je Recht und Gruppe „Standard“, „Ja“ oder „Nein“. Vorhandene Foren
gleicht `node scripts/testenv/update-guild-board-acl.cjs <baseUrl>` an die Vorgabe an.

**Wichtig für die Zielseite – so werden die Forenrechte verrechnet** (auf der Testinstanz am 2026-12-09 beobachtet,
siehe „Testinstanz“; derselbe Ablauf steht im Core-Quelltext 6.2.9 in `CategoryPermissionHandler::getPermissions`, den
Forum-Quelltext haben wir nicht eingesehen):
- Haben im Forum eine oder mehrere Gruppen des Benutzers einen Eintrag für ein Recht, zählen **nur diese Einträge**;
  eines davon „Ja“ genügt. Die allgemeinen Gruppenrechte seiner übrigen Gruppen zählen dann nicht.
- Hat keine seiner Gruppen einen Eintrag, gilt das allgemeine Gruppenrecht (bzw. das übergeordnete Forum).
- Jeder Benutzer ist in „Jeder“, jeder angemeldete Benutzer in „Registrierte Benutzer“. Ein „Nein“ für eine dieser
  Gruppen sperrt deshalb auch Offiziere und Administratoren aus, solange deren Gruppen im Forum nicht ausdrücklich
  „Ja“ haben. Für „nur Gäste aussperren“ genügt ein „Nein“ für „Gäste“.

| Kategorie / Forum | Beschreibung | Besonderheiten |
|---|---|---|
| **Willkommen bei Loot & Order** | Alles Wichtige für Mitglieder, Gäste und Bewerber. | |
| – Ankündigungen | Neuigkeiten der Gildenleitung. Themen starten die Offiziere, antworten dürfen alle Mitglieder. | Registrierte Benutzer: „Kann Themen starten“ Nein; Offizier, Administratoren: Ja |
| – Gildeninfo & Regeln | Wer wir sind und wie wir spielen: entspannt nach Feierabend, ohne Pflichttermine. Gepflegt von den Offizieren. | Registrierte Benutzer: Themen starten, antworten, auf eigene Themen antworten jeweils Nein; Offizier, Administratoren: jeweils Ja |
| – Vorstellungen | Neu dabei? Erzähl kurz, wer du bist, was du spielst und wann du meistens online bist. | |
| **Bewerbungen** | Der Weg in die Gilde. Bewerben kannst du dich ohne Benutzerkonto, mit deinem Battle.net-Konto. | seit E9 (2026-12-10) |
| – Bewerbung einreichen | Du möchtest zu uns? Hier geht es zum Bewerbungsformular: Anmeldung mit Battle.net, Charakter auswählen, fertig. Ein Benutzerkonto im Forum brauchst du nicht. | Forentyp „Externer Verweis“ auf `<Seite>/index.php?loot-and-order-apply/` (Bewerbungs-Paket, `docs/applications-package.md`); seit E9, vorher privates Forum mit Themenformular |
| **Gildenleben** | Raids, Gruppen, Klassen und Berufe. | |
| – Raids & Termine | Absprachen zu Raids und Gildenabenden. Die Termine selbst stehen im Kalender. | |
| – Dungeons & Gruppensuche | Spontan eine Gruppe für heute Abend? Hier findest du Mitspieler für Dungeons, Quests und zum Leveln. | |
| – Klassen, Talente & Fragen | Fragen und Tipps zu Klassen, Talenten und Ausrüstung. Ausführliche Anleitungen stehen bei den Guides. | „Hilfreichste Antwort“ aktiv |
| – Berufe & Handel | Wer stellt was her, wer braucht welche Materialien? Gegenseitige Hilfe innerhalb der Gilde. | |
| – Abwesenheiten | Urlaub, Schichtdienst oder einfach keine Zeit? Kurz Bescheid geben hilft bei der Raidplanung. Nur für angemeldete Benutzer sichtbar. | Gäste: „Kann Forum sehen“ und „Kann Forum betreten“ Nein |
| **Taverne** | Für alles abseits von Azeroth. | |
| – Plauderecke | Feierabendgespräche, Hobbys, Musik: alles, was nichts mit dem Spiel zu tun hat. | |
| – Screenshots & Erlebnisse | Lustige Momente, schöne Orte und erste Erfolge aus Azeroth. | |
| – Feedback & Vorschläge | Ideen und Kritik zur Gilde und zum Forum. | |
| **Offiziersbereich** | Nur für Offiziere. | Jeder: „Kann Forum sehen“ und „Kann Forum betreten“ Nein; Offizier, Administratoren: jeweils Ja |
| – Offiziersbesprechung | Interne Absprachen der Gildenleitung. | Rechte vom Offiziersbereich |
| – Bewerbungsbesprechung | Einschätzungen zu laufenden Bewerbungen. Die Bewerbungen selbst stehen unter „Mitglieder“ → „Bewerbungen“. | Rechte vom Offiziersbereich |

Entscheidungen beim Anlegen (bei Bedarf ändern):
- „Moderatoren“ sehen den Offiziersbereich nicht (sie fallen unter das „Nein“ für „Jeder“): Offiziere übernehmen die
  Moderation der Gilde. Administratoren haben dort ausdrücklich „Ja“.
- Bewerbungen laufen seit E9 (2026-12-10) über die Bewerbungsseite des Bewerbungs-Pakets, ohne Benutzerkonto und mit
  Anmeldung über Battle.net (`docs/application-concept.md`). Das Forum „Bewerbung einreichen“ ist nur noch ein Verweis
  dorthin; für Gäste sichtbar (keine eigenen Rechte, Vererbung von „Bewerbungen“). Vorher: privates Forum mit
  Themenformular; Gäste sahen es nicht (Forum 6.2.9 blendet Foren mit „Themen sind privat“ für Gäste aus, HTTP 403).
- Der Verweis setzt das installierte Bewerbungs-Paket voraus, sonst führt er ins Leere.
- Eine eigene Gruppe „Gildenmitglied“ gibt es noch nicht. Bereiche „nur für Mitglieder“ sind daher „nur für angemeldete
  Benutzer“. Eine Mitgliedergruppe ergibt sich mit „Gildenrang → Benutzergruppe“ (Fahrplan Schritt 5).

## Themenformular „Bewerbung“ (entfallen)

Bis 2026-12-10 lief die Bewerbung über ein Themenformular mit 10 Feldern im privaten Forum „Bewerbung einreichen“.
Es erfüllte die Anforderungen des Inhabers nicht (Bewerbung nur mit Benutzerkonto, Klasse nicht nach Volk gefiltert,
Charakter nicht geprüft; `docs/guild-plugins-evaluation.md` §7). Mit E9 wurde es auf der Testinstanz gelöscht und ist
nicht mehr Teil der Blaupause; das Skript `create-application-form.cjs` ist entfernt (frühere Fassung in der
Git-Historie). Nachfolger: Bewerbungs-Paket `de.pf90.lootandorder.applications`.

## Artikel-Kategorien für Guides

Skript: `node scripts/testenv/create-article-categories.cjs <baseUrl>`. Rechte auf den Vorgaben (alle dürfen lesen).

| Kategorie | Beschreibung |
|---|---|
| Guides | Anleitungen von Mitgliedern für Mitglieder. |
| – Einsteiger | Erste Schritte im Spiel und in der Gilde. |
| – Klassen | Talente, Rotation und Ausrüstung je Klasse. |
| – Dungeons & Raids | Taktiken und Vorbereitung für Instanzen. |
| – Berufe | Leveln, Rezepte und Materialien. |

Kategorie **„Hilfe“** (2026-12-14, oberste Ebene, Reihenfolge 0, also vor „Guides“): „Anleitungen zur Website:
Benutzerkonto, Battle.net, Charaktere, Forum und Kalender.“ Rechte auf den Vorgaben. Darin der Artikel „Willkommen bei
Loot & Order: deine ersten Schritte auf der Seite“ (einsprachig, veröffentlicht). Auf dem Dashboard zeigt die Core-Box
„Artikel“ die neuesten Artikel: Name „Neue Artikel (Dashboard)“, Position „Im Inhaltsbereich oben“ direkt unter dem
Willkommensbanner, 3 Artikel, neueste zuerst, alle Kategorien, nur Seite „Dashboard“, Titel „Neu bei Loot & Order“ /
„New at Loot & Order“. Angelegt über die ACP-Formulare (Playwright, `LO_POST_GAP_MS=20000`), kein Skript im Repository.

| Objekt | Testinstanz | Zielseite |
|---|---|---|
| Kategorie „Hilfe“ | ID 18 | ID 18 |
| Artikel | ID 2 (Autor `claude_test`) | ID 1 (Autor `lao_bot`) |
| Box „Neue Artikel (Dashboard)“ | ID 34, Reihenfolge 1 (Banner 24); **deaktiviert** 2026-12-27 | ID 35, Reihenfolge 1 (Banner 27); **deaktiviert** 2026-12-27 |
| Slider „Neu bei Loot & Order (Dashboard)“ | ID 1, 4 Slides; **gelöscht** 2026-12-27 | – |
| Box „Artikel-Slideshow (Loot & Order)“ (Slideshow-Paket) | seit 2026-12-27 | seit 2026-12-27 |
| Box „Teaser Slideshow Pro“ | ID 40, Reihenfolge 1; **deaktiviert** 2026-12-27 | nicht eingerichtet |

**Teaser-Slideshow (2026-12-27, soll die Box „Neue Artikel (Dashboard)“ ablösen):** Box des Plugins „Teaser Slideshow Pro“, von
„Hero“ nach „Im Inhaltsbereich oben“ verschoben, Titel „Neu bei Loot & Order“ / „New at Loot & Order“ sichtbar, CSS-Klasse `loSlideshow`
(Stil ab 1.1.4), Layout „Pro“, nur Dashboard. Slides: `scripts/testenv/create-article-slides.cjs <baseUrl> <slider-id> [anzahl]`
(neueste Artikel mit Artikelbild; „Willkommen …“ hat keins und fehlt daher). **Das Plugin übernimmt neue Artikel nicht von selbst**;
Slides sind Handarbeit im ACP oder ein erneuter Lauf des Skripts, das nur fehlende Slides ergänzt (Reihenfolge danach im ACP
prüfen). Box „Neue Artikel (Dashboard)“ auf der Testinstanz am 2026-12-27, 13:47:57 UTC deaktiviert (Freigabe „ja“). Abgelöst durch das
Slideshow-Paket (`docs/slideshow-package.md`): Slider 1 und seine vier Slides am 2026-12-27, 16:13–16:15 UTC gelöscht (Auftrag „Entferne den
Testblog und den alten Slider“). Box 40 ist deaktiviert und verweist auf den gelöschten Slider; vor einem erneuten Einschalten im ACP
einen neuen wählen. Artikel-Kategorie „News“ (ID 19) ist auf der Testinstanz noch leer.

## Testinstanz

Angelegt am 2026-12-09 auf `https://woltlab.pf90.de` (Core 6.2.9, Forum 6.2.9), Anmeldung `claude_test`,
`LO_POST_GAP_MS=20000`. Zeiten in UTC laut Skriptprotokoll bzw. Ende der Protokolldatei.

| Was | Zeit | Ergebnis |
|---|---|---|
| Gruppe „Offizier“ (`create-officer-group.cjs`) | 18:25:05–18:25:46 | Kopie der Gruppe 5 „Moderatoren“ → **Gruppe 7**; danach gelesen: Name „Offizier“, 51 `mod.*`-Rechte, Administration nur `canUseAcp` und `canAssignCharacters`, `canViewRoster` = 1 |
| Foren (`create-guild-boards.cjs`) | 18:28:17–19:02:37 | **Foren 13–31** wie in der Tabelle oben, Rechte wie angegeben; 104 POST-Anfragen, alle HTTP 200, keine Sperre der Firewall |
| Beschreibung „Bewerbungen“ (Forum 17) nachträglich ergänzt | nach 19:02 | gespeichert und wieder gelesen: gleich |
| Themenformular (`create-application-form.cjs`) | 19:30:30–19:33:55 | **Themenformular 1** „Bewerbung“ mit 10 Feldern, zugewiesen Forum 18 |
| Artikel-Kategorien (`create-article-categories.cjs`) | 19:37:50–19:41:50 | **Kategorien 3–7** (Guides 3, Einsteiger 4, Klassen 5, Dungeons & Raids 6, Berufe 7) |

Die vorhandenen Testforen 1–12 („(Test)“, `docs/development-environment.md` §5d) bleiben für die Stilprüfung bestehen.

Ergänzt nach der ersten Prüfung (Freigabe: „Ja, Testkonten anlegen und Prüfung durchführen“):

| Was | Zeit | Ergebnis |
|---|---|---|
| Testkonten (ACP „Benutzer hinzufügen“) | 19:59:00, 19:59:20 | **Benutzer 7** `lo_test_member`, **Benutzer 8** `lo_test_offizier` (E-Mail `@example.com`, Zufallspasswörter nur außerhalb des Repositorys); Benutzer 8 um 20:34:02 der Gruppe 7 „Offizier“ zugewiesen |
| Korrektur der Forenrechte (`update-guild-board-acl.cjs`) | 20:12:26–20:24:13 | Foren 14, 15, 24, 29 wie in der Tabelle oben; nach dem Speichern zurückgelesen: gleich der Vorgabe. Anlass: Befund unten |
| Testthemen (`create-test-thread.cjs`) | 20:24–20:28 | **Thema 9** in Ankündigungen und **Thema 10** in Gildeninfo (von `claude_test`), **Thema 11** „(Test) Bewerbung Rechteprüfung“ im Forum 18 (von `lo_test_member`, alle Formularfelder ausgefüllt, fiktiver Charakter). Genaue Zeiten nicht protokolliert: Der erste Lauf erkannte die Weiterleitung nach dem Absenden nicht (behoben), die Themen waren trotzdem angelegt; der zweite Lauf fand sie und legte keine weiteren an |

Alle Schreibanfragen mit mindestens 20 s Abstand, keine Sperre der Firewall.

**Befund und Korrektur:** In der ersten Fassung hatten „Abwesenheiten“ ein „Nein“ für „Jeder“ und der Offiziersbereich
ein „Nein“ für „Jeder“, „Gäste“, „Registrierte Benutzer“ und „Moderatoren“; Ankündigungen und Gildeninfo ein „Nein“ für
„Registrierte Benutzer“, jeweils ohne „Ja“ für andere Gruppen. Die Prüfung als Mitglied (Ende 20:01:44 UTC) und als
Administrator (Ende 20:08:17 UTC) zeigte:
- Abwesenheiten auch für angemeldete Benutzer und den Administrator gesperrt (HTTP 403, nicht in der Liste);
- Offiziersbereich auch für den Administrator gesperrt;
- „Thema erstellen“ in Ankündigungen und Gildeninfo auch für den Administrator nicht vorhanden.

Ursache ist die oben beschriebene Verrechnung der Forenrechte. Korrigiert wurde die Vorgabe (`guild-forum-structure.json`)
und danach die Testinstanz; alle folgenden Prüfungen beziehen sich auf den korrigierten Stand.

### Prüfungen nach der Korrektur (2026-12-09, 20:29–20:48 UTC, nur GET)

`node scripts/testenv/check-guild-permissions.cjs https://woltlab.pf90.de [--guest | --acp-only]` mit
`LO_BOARD_IDS` für die nicht verlinkten Foren und `LO_THREAD_IDS=…9,…10,…11`. „Liste“ = in der Forenliste verlinkt,
„Start“ = Knopf „Thema erstellen“, „Antw.“ = Schnellantwort oder Knopf „Antworten“ im Thema.

| Forum / Thema | Gast | Mitglied (`lo_test_member`) | anderer registrierter Benutzer (`lo_test_offizier` ohne Gruppe) | Offizier (`lo_test_offizier` in Gruppe 7) | Administrator (`claude_test`) |
|---|---|---|---|---|---|
| 13, 17, 19, 25 (Kategorien) | Liste, 200 | Liste, 200 | Liste, 200 | Liste, 200 | Liste, 200 |
| 14 Ankündigungen | Liste, 200, kein Start | Liste, 200, **kein Start** | Liste, 200, **kein Start** | Liste, 200, **Start** | Liste, 200, **Start** |
| 15 Gildeninfo & Regeln | Liste, 200, kein Start | Liste, 200, **kein Start** | Liste, 200, **kein Start** | Liste, 200, **Start** | Liste, 200, **Start** |
| 16, 20–23, 26–28 | Liste, 404 leer, kein Start | Liste, Start | Liste, Start | Liste, Start | Liste, Start |
| 18 Bewerbung einreichen | **nicht in der Liste, 403** | Liste, 200 (eigene Bewerbung), Start | Liste, 404 (leer für ihn), Start | Liste, 200, Start | Liste, 200, Start |
| 24 Abwesenheiten | **nicht in der Liste, 403** | Liste, Start | Liste, Start | Liste, Start | Liste, Start |
| 29 Offiziersbereich, 30, 31 | **nicht in der Liste, 403** | **nicht in der Liste, 403** | **nicht in der Liste, 403** | Liste, 200 / 30, 31 Start | Liste, 200 / 30, 31 Start |
| Thema 9 (Ankündigungen) | sichtbar, keine Antw. | sichtbar, **Antw.** | sichtbar, **Antw.** | sichtbar, Antw. | sichtbar, Antw. |
| Thema 10 (Gildeninfo) | sichtbar, keine Antw. | sichtbar, **keine Antw.** | sichtbar, **keine Antw.** | sichtbar, **Antw.** | sichtbar, Antw. |
| Thema 11 (Bewerbung) | **403** | sichtbar (Verfasser), Antw. | **403** | **sichtbar**, Antw. | sichtbar, Antw. |

Weitere Prüfungen:
- **Offizier im ACP** (`--acp-only`, Passwortbestätigung der Frontend-Sitzung): Menü nur „Benutzer“ → „Charaktere
  zuordnen (Loot & Order)“.
- **Inhalt der Bewerbung aus Offizierssicht:** Verfasser `lo_test_member`; alle 14 erwarteten Bezeichnungen und Werte
  (Charaktername, Volk Orc, Klasse Krieger, Stufe 20, Rolle Tank, Abend Mittwoch, „20 Uhr“, Begründung, Gildenregeln)
  im Beitrag sichtbar.
- **Vererbung:** 30 und 31 haben keine eigenen Rechte und folgen Forum 29 (gesperrt für Gast und Mitglied, offen für
  Offizier und Administrator).

Ergebnis: alle Felder wie vorgesehen. Nicht geprüft: ein Benutzer nur in „Moderatoren“ (kein Testkonto; nach der
Verrechnung oben fällt er unter das „Nein“ für „Jeder“ im Offiziersbereich) und das Verhalten beim Antworten selbst
(geprüft wurde, ob Schnellantwort bzw. „Antworten“ angeboten wird, abgeschickt wurde nichts).

Hinweis: Die folgenden Prüfungen sind Stand 2026-12-09. Forum 18, Thema 11 und Themenformular 1 gibt es seit der
Umstellung E9 (2026-12-10, unten) nicht mehr.

### Erste Prüfung als Gast (2026-12-09, 19:45 UTC, Stand vor der Korrektur)

`node scripts/testenv/check-guild-permissions.cjs https://woltlab.pf90.de --guest`, nur GET:

| Forum | In der Forenliste | HTTP | „Thema erstellen“ |
|---|---|---|---|
| 13, 17, 19, 25 (Kategorien) | ja | 200 | nein |
| 14–16, 20–23, 26–28 | ja | 404 (leeres Forum: „Es ist kein Thema in diesem Forum vorhanden“, wie das bestehende „Default Forum“) | nein |
| 18 Bewerbung einreichen | nein | 403 | nein |
| 24 Abwesenheiten | nein | 403 | nein |
| 29–31 Offiziersbereich | nein | 403 | nein |

Ergebnis: wie vorgesehen. Die Unterforen 30 und 31 haben keine eigenen Rechte und sind über Forum 29 gesperrt
(Vererbung der Forenrechte belegt).

### Prüfung als Administrator (2026-12-09, nur GET)

Forum 18 zeigt „Thema erstellen“; das Formular „Thema erstellen“ enthält die 10 Felder in der Reihenfolge der Tabelle
oben, Pflichtfelder mit Stern, Auswahlwerte wie angegeben. Nicht abgeschickt.

## Umstellung E9 auf der Testinstanz (2026-12-10)

Freigabe: „Ja, Forenumstellung (E9) auf der Testinstanz durchführen.“ Über die ACP-Formulare (Forum-ACP), Anmeldung
`claude_test`, Schreibanfragen mit mindestens 20 s Abstand, keine Sperre der Firewall. Vorher nur lesend erfasst:
Forum 18 „Bewerbung einreichen“ unter 17 mit genau einem Thema (11, Testbewerbung von `lo_test_member`),
Themenformular 1 „Bewerbung“, „Bewerbungsbesprechung“ = Forum 31.

| Was | Zeit (UTC) | Ergebnis |
|---|---|---|
| Forum 18 gelöscht (Forenliste → Löschen → OK) | 12:08:29 | Forum nicht mehr in der Liste; Thema 11 mitgelöscht (als Administrator HTTP 404) |
| Verweis „Bewerbung einreichen“ angelegt (Forum hinzufügen, Typ „Externer Verweis“) | 12:09:49 | **Forum 32** unter 17; zurückgelesen: Typ 2, Ziel `https://woltlab.pf90.de/index.php?loot-and-order-apply/`, Beschreibung gleich |
| Beschreibung „Bewerbungen“ (17) | 12:12:25 | zurückgelesen: gleich der Tabelle oben |
| Beschreibung „Bewerbungsbesprechung“ (31) | 12:14:45 | zurückgelesen: gleich der Tabelle oben |
| Themenformular 1 gelöscht (Themenformulare → Löschen → OK) | 12:16:25 | Liste danach leer |

Prüfung danach (nur GET): Als Gast zeigt die Forenübersicht unter „Bewerbungen“ die neue Beschreibung und den Verweis
„Bewerbung einreichen“ (`forum/index.php?board/32-…`); ein Klick führt auf `index.php?loot-and-order-apply/`
(Überschrift „Bewerbung“). Forum 18 liefert 404, den Offiziersbereich sehen Gäste weiterhin nicht. Als Administrator
dasselbe, „Bewerbungsbesprechung“ mit neuer Beschreibung sichtbar. Keine Skriptfehler.

**Befund (Stil-Paket, nicht E9):** Das Symbol des Verweises (Globus) ist weiß auf Pergament (rechnerisch etwa 1,8 : 1;
WCAG 1.4.11 verlangt für Grafiken 3 : 1). Ursache in `src/scss/_forum.scss`: Die Farbe Weiß gilt für jedes
Forensymbol, die dunkle Plakette dahinter hängt aber an `.wbbBoardNode__markAsRead`, das Verweise nicht haben.
Behoben in Stil 1.0.2 (9,67 : 1; `docs/release-notes.md`), auf der Testinstanz installiert 2026-12-10.

## Zielseite (`https://lootandorder.de`)

Auftrag des Inhabers am 2026-12-10: „Schritte 1–7 Zielseite, Gruppe ‚Offizier‘ nur prüfen“, Anmeldung `lao_bot`
(Passwort als Umgebungs-Secret). Die Schritte folgen der Reihenfolge unter „Offene Punkte“: 1 Bestandsaufnahme,
2 Gruppe „Offizier“ (nur prüfen), 3 Bewerbungs-Paket, 4 Probelauf Foren, 5 Foren, 6 Artikel-Kategorien, 7 Prüfung als
Gast und Administrator.

### Schritte 1 und 2: Bestandsaufnahme und Gruppe „Offizier“ (2026-12-10, ca. 14:10 UTC, nur lesend)

Lese-Skript mit Sperre für jeden POST außer der ACP-Anmeldung; Protokoll: 1 POST (Anmeldung), 0 gesperrte POST.

| Was | Befund |
|---|---|
| Frontend | **Wartungsmodus**: jede Frontend-Seite HTTP 503, Vorlage `offline` („Die Seite befindet sich zurzeit im Wartungsmodus.“); ACP erreichbar |
| ACP | Sprache Deutsch (Standard), daneben Englisch |
| Pakete | Core 6.2.9, Forum 6.2.9, Kalender 6.2.9 (+ Diskussionsthemen 6.2.7), Konversationen 6.2.7, Verwarnungen 6.2.9, Importer 6.2.9, Impressum 6.2.0, Moderierte Benutzergruppen 6.2.8, Gamification 6.2.1, Stil 1.0.2 (installiert 2026-12-10 14:50), Avatar-Paket 1.1.0, Roster 0.8.2 (installiert 2026-12-10 14:51); **Bewerbungs-Paket nicht installiert** |
| Stile | „Loot & Order – Horde Edition Standard“ 1.0.2 (Standard), „WoltLab Suite Core 6.0“ |
| Benutzergruppen | 1 Jeder, 2 Gäste, 3 Registrierte Benutzer, 4 Administratoren, 5 Moderatoren, **6 Offizier** — gleiche Namen wie auf der Testinstanz (dort Offizier = 7; die Skripte arbeiten mit Namen, nicht mit IDs) |
| Foren | nur die Vorgaben der Installation: 1 „Main Category“, 2 „Default Forum“ |
| Artikel-Kategorien | nur 1 „Default Category“ |
| Themenformulare | keine |

Gruppe „Offizier“ (ID 6) gegen den Abschnitt „Benutzergruppe ‚Offizier‘“ oben:

| Prüfpunkt | Soll | Ist | Ergebnis |
|---|---|---|---|
| Name | „Offizier“ | „Offizier“ | erfüllt |
| Beschreibung | Text oben | gleich | erfüllt |
| Priorisierung | 100 (von den Moderatoren) | 100 | erfüllt |
| „Kann die Administrationsoberfläche aufrufen“ | Ja | Ja | erfüllt |
| „Kann Charaktere Benutzern zuordnen“ | Ja | Ja | erfüllt |
| „Kann das Gilden-Roster sehen“ | Ja | Ja | erfüllt |
| weitere Administrationsrechte | keine | keine (nur die zwei oben) | erfüllt |
| Moderationsrechte `mod.*` | wie Moderatoren | 52 von 52 „Ja“, gleich den Moderatoren (Testinstanz: 51) | erfüllt |
| übrige Gruppenrechte | wie Moderatoren | 246 Optionen verglichen, **2 Abweichungen**: `user.board.maxPostLength` 10000 statt 100000, `user.board.floodControlTime` 30 statt 0 (Werte wie im Formular; Bezeichnungen im ACP nicht ausgelesen) | **abweichend** |
| Mitglieder | einzeln zuweisen | 0 | Hinweis |

Nicht geprüft: die von den Moderatoren kopierten Objekt-Berechtigungen (es gibt noch keine Gildenforen) und ob der
Name als fester Text oder als Sprachvariable gespeichert ist. Wie sich die zwei abweichenden Werte für Offiziere
auswirken, hängt davon ab, wie WoltLab die Werte mehrerer Gruppen verrechnet; das ist ohne Forum-Quelltext nicht
geprüft. Nichts geändert (Auftrag: nur prüfen).

### Schritte 3–7 und Anpassung der Gruppe „Offizier“ (2026-12-10)

Freigabe: „Ja, Bewerbungs-Paket 0.1.2 installieren und weitermachen. Wartungsmodus für Prüfung als Gast ausschalten,
nach Abschluss der Prüfung wieder einschalten. Die zwei abweichenden Werte bitte anpassen.“ Alle Läufe mit
`LO_POST_GAP_MS=20000`, Anmeldung `lao_bot`; alle POST-Anfragen HTTP 200, keine Sperre. Zeiten in UTC.

| Was | Zeit | Ergebnis |
|---|---|---|
| 3: Bewerbungs-Paket 0.1.2 (`install-package.cjs`, Archiv aus `releases/applications/0.1.2/`, SHA-256 gegen `SHA256SUMS` geprüft) | 14:13:31–14:16:30 | `step=success`, **Paket 14** „Loot & Order – Bewerbungen“ 0.1.2, keine Seitenfehler |
| Gruppe „Offizier“: `user.board.maxPostLength` und `user.board.floodControlTime` auf die Werte der Moderatoren | 14:17:05–14:17:24 | nachgelesen: 100000 und 0; keine andere Option geändert; Unterschied zu den Moderatoren jetzt nur noch `admin.general.canUseAcp` und `admin.lootandorder.canAssignCharacters` |
| 4: Probelauf (`LO_DRY_RUN`) für Offiziersbereich, Ankündigungen, Abwesenheiten, Bewerbung einreichen | 14:17:47–14:22:58 | Gruppen, Rechte-Optionen und Felder gefunden; nicht abgeschickt (danach weiter 2 Foren) |
| 5: Foren (`create-guild-boards.cjs`) | 14:23:15–14:58:20 | **Foren 3–21** in der Reihenfolge der Tabelle oben (Kategorien 3, 7, 9, 15, 19; Verweis „Bewerbung einreichen“ = 8; Abwesenheiten 14; Offiziersbesprechung 20, Bewerbungsbesprechung 21); 106 POST |
| Nachlese Forenrechte (`update-guild-board-acl.cjs`, speichert nur bei Abweichung) | 14:58:38–15:01:17 | 4, 5, 14, 19: gespeicherte Rechte gleich der Vorgabe, nichts gespeichert |
| 6: Artikel-Kategorien (`create-article-categories.cjs`) | 15:01:37–15:06:37 | **Kategorien 3–7** (Guides 3, Einsteiger 4, Klassen 5, Dungeons & Raids 6, Berufe 7) |
| 7: Prüfung als Administrator (`check-guild-permissions.cjs`, im Wartungsmodus) | nach 15:06 | alle 19 Einträge in der Liste und aufrufbar, „Thema erstellen“ in allen Foren außer Kategorien (404 = leeres Forum, wie auf der Testinstanz) |
| Wartungsmodus aus (ACP → Optionen, Seite 8, Feld `offline`) | 15:09:02 | nachgelesen: aus |
| 7: Prüfung als Gast (`check-guild-permissions.cjs --guest`, Prüfskript für Verweis und Bewerbungsseite) | 15:09–15:10 | siehe unten |
| Wartungsmodus wieder an | 15:11:03 | nachgelesen: an; Frontend danach wieder HTTP 503 |

Prüfung als Gast: Startseite 200; Ankündigungen, Gildeninfo, Vorstellungen, Gildenleben-Foren und Taverne in der Liste,
aufrufbar, ohne „Thema erstellen“; **Abwesenheiten (14) und Offiziersbereich (19–21) nicht in der Liste, HTTP 403**.
Der Verweis „Bewerbung einreichen“ steht in der Forenliste und führt auf `index.php?loot-and-order-apply/`
(Überschrift „Bewerbung“, HTTP 200, Anmelde-Verweis zu Battle.net vorhanden, kein Hinweis auf fehlende Zugangsdaten);
keine Seitenfehler, keine Anfragen an fremde Hosts.

Rechte nach der Installation (ACP, nur lesend): „Kann sich bewerben“ alle Gruppen; die fünf Bewerbungs-Moderationsrechte
nur Administratoren, Moderatoren und Offizier. **Befund:** „Kann das Gilden-Roster sehen“ ist für „Jeder“ und „Gäste“
auf Nein (Registrierte Benutzer, Administratoren, Moderatoren, Offizier: Ja). Auf der Testinstanz sehen Gäste das
Roster, und der Inhaber hat am 2026-12-09 entschieden, dass alle das Roster sehen dürfen. Freigabe 2026-12-10 („Ja“
auf die Frage, das Recht für „Jeder“ auf Ja zu setzen): für „Jeder“ gesetzt 16:51:28 UTC, nachgelesen 1, keine andere
Option geändert; „Gäste“ bleibt auf Nein (Stand vor der Änderung). Auf der Testinstanz hat ebenfalls „Jeder“ das Recht
und Gäste sehen das Roster (`docs/roster-package.md`, „0.8.0 auf der Testinstanz“); ob dort „Gäste“ Nein hat, ist nicht festgehalten.
Prüfung als Gast (Freigabe: „Ja kurz ausschalten für deine Prüfung als Gast. Danach wieder einschalten.“): Wartungsmodus
aus 16:56:37, wieder an 16:57:17 UTC (nachgelesen, Frontend danach wieder HTTP 503). Ergebnis: Menüeintrag
„Gilden-Roster“ vorhanden; Roster-Seite HTTP 200 mit 8 Zeilen und 8 Verweisen auf Armory-Seiten; die erste Armory-Seite
HTTP 200; keine Seitenfehler, keine Anfragen an fremde Hosts. Das Recht über „Jeder“ genügt also, obwohl „Gäste“ Nein hat.
Im Seitenquelltext stand zusätzlich ein Hinweis „Es wurden keine Einträge gefunden.“; ob er sichtbar war, hat das
Skript nicht geprüft (vermutlich der ausgeblendete Leerzustand der Tabelle, nicht belegt).

Nicht geprüft: Sicht eines Offiziers und eines Mitglieds (keine Testkonten auf der Zielseite; Gruppe „Offizier“ ohne
Mitglieder), Offiziers-ACP-Menü, echte Bewerbung mit Battle.net (Weiterleitungs-URL
`https://lootandorder.de/index.php?loot-and-order-application-auth/` im Blizzard-Entwicklerportal nicht einsehbar),
Optionstexte und Captcha des Bewerbungs-Pakets (Einrichtung durch den Inhaber, `docs/applications-package.md`), die
übrigen Felder der Optionsseite 8 vor und nach dem Speichern (gespeichert wurde das Formular unverändert bis auf
`offline`).

### Foren- und Gildenregeln als Entwurf und Freischaltung (2026-12-11)

Auftrag des Inhabers am 2026-12-11: „Bitte die Forenregeln und Gildenregeln jeweils als separates Topic im Entwurf im
Livesystem hinterlegen im passenden Forum“; Vorgabe dazu: kein Discord und kein TeamSpeak im Einsatz (Gildenregel 3
deshalb „Ton im Gildenchat“, ohne Sprachchat). Texte: Entwurf von Claude, vorher vom Inhaber als Vorschau gesehen.
Anmeldung `lao_bot` im Frontend (Wartungsmodus an; Administratoren dürfen die Seite trotzdem benutzen). Zeiten in UTC.

**„Entwurf“ in WBB 6.2.9:** Das Formular „Thema erstellen“ hat keine Entwurfsfunktion (Felder am 2026-12-11 in Forum 5
ausgelesen, nur lesend: Themenstatus Normal/Angepinnt/Ankündigung, Titel, Tags, „Thema zu einem späteren Zeitpunkt
veröffentlichen“ `disableThread` mit optionalem Veröffentlichungsdatum `enableTime`, Nachricht, im Reiter
„Einstellungen“ „Thema abonnieren“, „Thema schließen“, „Als ‚Offiziell‘ markieren“, Umfrage). Als Entwurf dient deshalb
`disableThread` **ohne** Datum: Das Thema bleibt deaktiviert, bis es von Hand freigeschaltet wird.

| Was | Zeit | Ergebnis |
|---|---|---|
| Formular auslesen (nur lesend; jeder POST außer der Anmeldung gesperrt) | vor 12:18 | Forum 5 = „Gildeninfo & Regeln“, leer (HTTP 404 wie bei leeren Foren üblich); Felder wie oben |
| Probeläufe (Formular ausgefüllt, nicht abgeschickt) | 12:18–12:29 | Text als HTML eingefügt; Editor danach: Forenregeln 8 × `h3`, 14 Listenpunkte; Gildenregeln 3 × `h2`, 10 × `h3`, 8 Listenpunkte; „Angepinnt“ und `disableThread` gesetzt, `enableTime` leer |
| Anlage Forenregeln (POST gedrosselt, 20 s Abstand) | 12:29:48–12:31:27 | **Thema 2** „Forenregeln – unser Wohnzimmer“; `POST /forum/thread-add/5/` HTTP 200. Das Skript meldete einen Fehler, weil WBB nach einem deaktivierten Thema nicht zum Thema weiterleitet; nachgeprüft (nur lesend): Thema angelegt, nicht wiederholt |
| Anlage Gildenregeln | 12:35:23–12:36:31 | **Thema 3** „Gildenregeln – so spielen wir“; Thema 2 am Titel erkannt und nicht doppelt angelegt |
| Prüfung (nur lesend) | 12:37 | siehe unten |

Prüfung: Forenliste Forum 5 mit Thema 2 und 3, beide `data-is-disabled="1"`, `data-is-sticky="1"`, `data-is-closed="0"`;
im Beitrag die Kennzeichen „Deaktiviert“ und „Offizieller Beitrag“. Gespeicherter Inhalt wie im Editor (Anzahl
Überschriften und Listenpunkte gleich, Thema 2: 3 599 Zeichen Text, Thema 3: 4 108); die kursive Schlusszeile ist
als `<i>` gespeichert. Autor `lao_bot` (Rang „Administrator“).

Befunde:
- **„Offizieller Beitrag“** ist gesetzt, obwohl das Skript das Kästchen nicht angehakt hat; vermutlich war es für
  diesen Benutzer im Reiter „Einstellungen“ vorbelegt (nicht ausgelesen). Inhaber am 2026-12-11: Kennzeichen bleibt.
- „Thema abonnieren“ war vorbelegt; das Skript hat es abgewählt.
- Fettschrift (`strong`, berechnet `font-weight: 600`, Inter) war im Screenshot (Chromium, 1440 px) kaum vom Fließtext
  zu unterscheiden; Ursache nicht untersucht (Stilfrage, nicht Teil des Auftrags).

**Freischaltung** (Auftrag des Inhabers am 2026-12-11: „mergen, wenn grün. Schalte danach die beiden Regelthemen frei“;
gemergt als PR #15, `83a815b`). Weg im Frontend: Thema → „Thema bearbeiten“ → „Freischalten“. Der Eintrag öffnet
einen Dialog (`prepareEnable`) mit „Sofort veröffentlichen“ (vorbelegt: an) und „Erstellungsdatum auf die aktuelle
Uhrzeit setzen“ (vorbelegt: aus) und „Absenden“; erst „Absenden“ schaltet frei. Vorbelegung unverändert gelassen,
die Themen behalten also ihr Erstellungsdatum. POST gedrosselt (20 s), Anmeldung `lao_bot`.

| Was | Zeit | Ergebnis |
|---|---|---|
| Menü auslesen (nur lesend; jeder POST außer der Anmeldung gesperrt) | 13:20:37–13:20:46 | Thema 2 und 3: „Schließen“, „Nicht mehr anpinnen“, „Freischalten“, „Verschieben“, „Löschen“, „Thema markieren“, „Alle Beiträge markieren“, „Erweitert“ |
| Erster Lauf | 13:21:00–13:22:45 | nur `prepareEnable` (Dialog geöffnet, nicht bestätigt); danach beide Themen weiter deaktiviert |
| Dialog auslesen, nicht bestätigt | 13:23:05–13:24:44 | Inhalt wie oben, mit Escape geschlossen; nichts geändert |
| Freischalten Thema 2 | 13:24:58–13:25:56 | `enable` HTTP 200; das Skript brach danach ab (Antwort nach dem Neuladen der Seite nicht mehr lesbar) |
| Freischalten Thema 3 | 13:26:10–13:27:15 | Thema 2 als freigeschaltet erkannt und übersprungen; Thema 3 `enable` HTTP 200 |

Prüfung (nur lesend, 13:27): Forenliste Forum 5, Thema 2 und 3 mit `data-is-disabled="0"`, `data-is-sticky="1"`,
`data-is-closed="0"`; im Beitrag kein Kennzeichen „Deaktiviert“ mehr; Inhalt unverändert (Überschriften,
Listenpunkte und Zeichenzahl wie bei der Anlage).

Bis zum Ausschalten des Wartungsmodus (unten) waren die Themen für Gäste nicht sichtbar (Gast: HTTP 503 für Forum 5).

### Wartungsmodus aus und Prüfung als Gast (2026-12-11)

Auftrag des Inhabers am 2026-12-11: „Wartungsmodus ausschalten und Gastansicht prüfen“. Anders als bei den früheren
Gastprüfungen (oben, `docs/applications-package.md`, `docs/roster-package.md`) bleibt der Wartungsmodus **aus**; die
Zielseite ist seitdem öffentlich erreichbar. Mit `scripts/testenv/set-offline-mode.cjs 0`, Anmeldung `lao_bot`,
`LO_POST_GAP_MS=20000`. Zeiten in UTC.

| Zeit | Was | Ergebnis |
|---|---|---|
| 13:36:40–13:37:08 | Wartungsmodus aus (ACP → Optionen, Seite 8, Option `offline`) | vorher 1; Formular gespeichert 13:36:58, nur `offline` geändert; neu geladen und nachgelesen: 0; Startseite als Gast 200 |
| 13:37–13:40 | Gast, nur GET (jeder POST gesperrt), 1440 px und 390 px | siehe unten |
| 13:40 | ACP-Cronjob-Liste, nur lesend | siehe unten |

Prüfung als Gast: Startseite und Forenübersicht 200, „Gildeninfo & Regeln“ in der Liste; Forum 5 200 mit Thema 2 und 3
(`data-is-disabled="0"`, `data-is-sticky="1"`); Thema 2 und 3 jeweils 200, Inhalt vollständig (Thema 2: 8 × `h3`,
14 Listenpunkte, 3 599 Zeichen; Thema 3: 3 × `h2`, 10 × `h3`, 8 Listenpunkte, 4 108 Zeichen), kein Kennzeichen
„Deaktiviert“, kein Hinweis auf den Wartungsmodus; weder „Thema erstellen“ noch „Antworten“ für Gäste; Abwesenheiten
(Forum 14) 403. 0 Skriptfehler, 0 HTTP-5xx, keine Anfragen an fremde Hosts. Gesperrt wurden 4 POST des Browsers
(Ziele nicht protokolliert; bei früheren Gastprüfungen war es `/background-queue-perform/`).

Cronjobs (Befund in `docs/roster-package.md`: im Wartungsmodus laufen keine): laut ACP-Cronjob-Liste um 13:40 liefen
„Armory“ (ID 31) und „Charakterdaten“ (ID 30) um 13:37:07, 9 s nach dem Ausschalten; „Gildenabgleich“ (ID 29) und
„Bewerbungen“ (ID 32) zuletzt 13:10:05, nächste Läufe 14:11 bzw. 13:48 (zum Zeitpunkt der Prüfung noch nicht fällig).

Nicht geprüft: Ansicht als Mitglied und als Offizier (keine Testkonten auf der Zielseite; Gruppe „Offizier“ ohne
Mitglieder).

### Hilfe-Kategorie, Artikel, Dashboard-Box und Stil 1.0.4 (2026-12-14)

Auftrag des Inhabers am 2026-12-14: „Installiere das Stil Update auch auf der Zielseite. Artikel Kategorie dort anlegen,
Box auf dem Dashboard platzieren und Artikel übernehmen mit den links korrekt angepasst auf lootandorder.de“. Anmeldung
`lao_bot`, `LO_POST_GAP_MS=20000`. Zeiten in UTC.

| Zeit | Was | Ergebnis |
|---|---|---|
| vor 17:37 | Bestandsaufnahme, nur lesend (Sperre für jeden POST außer der Anmeldung) | Stil **1.0.2** (nicht 1.0.3), keine Artikel, Artikel-Kategorien Guides 3, Einsteiger 4, Klassen 5, Dungeons & Raids 6, Berufe 7; im Inhaltsbereich oben nur Box 27 (Banner); Foren Gildeninfo & Regeln 5, Vorstellungen 6, Klassen, Talente & Fragen 12, Berufe & Handel 13, Abwesenheiten 14 |
| 17:37–17:40 | Stil 1.0.4 aus `releases/style/1.0.4/` (SHA-256 `6ce3392f…`, gleich dem Release) mit `install-package.cjs` | Paket 9: 1.0.2 → 1.0.4, alle POST HTTP 200, `step=success`, keine Seitenfehler |
| 17:40 | Kategorie „Hilfe“ | ID 18, keine Formularfehler |
| 17:41 | Artikel (Text wie Testinstanz-Artikel 2, Links umgestellt) | ID 1, veröffentlicht, 14 Links im Editor, Meldung „gespeichert“ |
| 17:42 | Box „Neue Artikel (Dashboard)“ (Controller „Artikel“ 248, Seite „Dashboard“ 49) | ID 35, Reihenfolge 1 unter Box 27 |

Links im Artikel: alle von `woltlab.pf90.de/index.php?…` auf die umgeschriebenen Adressen der Zielseite umgestellt
(`/calendar/`, `/loot-and-order-roster/`, `/loot-and-order-character-list/`, `/loot-and-order-profession-list/`,
`/loot-and-order-recipe-list/`, `/trophy-list/`, `/forum/board/<ID>-<name>/` mit den IDs oben). Zusätzlich verweisen die
beiden Regelpunkte wie im Entwurf auf die Themen 2 und 3. Jedes Ziel als Gast abgerufen (nur GET): 8 × 200, 5 × 403
(die vier Mitgliederforen und „Meine Charaktere“, nur für angemeldete Benutzer), kein 404, keine Weiterleitung.

Prüfung danach (nur GET, ACP nur lesend): Box 35 in der ACP-Liste; als Gast bei 1440 px und auf dem iPhone 13
Dashboard mit Box „Neu bei Loot & Order“ und Karte des Artikels (Titel `#1E0E0A`), Artikelliste mit Pergamenttextur,
Artikel `https://lootandorder.de/article/1-willkommen-bei-loot-order-deine-ersten-schritte-auf-der-seite/` als
Pergamentblatt (rote Kopfkante 3 px), Brotkrumen Loot & Order › Artikel › Hilfe, 14 Links ohne fremden Host,
Kategorie `/category-article-list/18-hilfe/` mit 1 Artikel. QS Gast 13 Seiten (Dashboard, Artikelliste, Artikel,
Kategorie „Hilfe“, Forum, Forum 5, Thema 2, Mitglieder, Gilden-Roster, Berufe, Kalender, Trophäen, Anmeldung) ×
1920/1440/1024/768/390 px = 65 Läufe, 0 Befunde (alle HTTP 200, keine Skript- oder HTTP-Fehler, kein seitliches
Scrollen). Nicht geprüft: Ansicht als angemeldetes Mitglied; englische Oberfläche (Artikel nur Deutsch).

### Stil 1.0.5 (2026-12-14)

Auftrag des Inhabers am 2026-12-14: „Stil 1.0.5 auf der Zielseite installieren“. Die Entscheidung vom 2026-12-09
(Stil-Updates installiert der Projektverantwortliche selbst) ist damit für diese Version durch den Auftrag ersetzt.
Anmeldung `lao_bot`, `LO_POST_GAP_MS=20000`, eine Anmeldung. Zeiten in UTC.

| Zeit | Was | Ergebnis |
|---|---|---|
| vor 21:04 | Stand als Gast (nur GET) | Stil 1.0.4 (Cinzel `?v=1.0.4`), `style-2.css` |
| 21:04–21:07 | Stil 1.0.5 aus `releases/style/1.0.5/` (SHA-256 `b3c862c8…`, gleich dem Release und dem auf der Testinstanz getesteten Archiv) mit `install-package.cjs` | Paket 9: 1.0.4 → 1.0.5, alle POST HTTP 200, `step=success`, keine Seitenfehler; übrige Pakete unverändert (Avatare 1.1.0, Roster 0.18.0, Bewerbungen 0.3.0, Trophäen 0.1.0, Raids 0.2.0) |

Prüfung danach als Gast (nur GET, jeder POST gesperrt): `style-2.css?m=1797282415` enthält die Regel für den
Tabellenkopf im Artikel (`#242222` / `#d8bc94`); Cinzel `?v=1.0.5` HTTP 200. QS 13 Seiten wie bei 1.0.4 × 5 Breiten =
65 Läufe: 56 ohne Befund; 9 × „Failed to load resource: net::ERR_FAILED“, verursacht durch die Sperre (9 gesperrte
POSTs; Gegenprobe 6 = 6, gleiche Seite und Reihenfolge: Core-Abfrage „neue Beiträge“ in Thema 2 und
Hintergrund-Warteschlange). Kein seitliches Scrollen, keine Skriptfehler. Nicht sichtbar prüfbar: Artikel 1 enthält
keine Tabelle, weitere Artikel gibt es nicht.

### Stil 1.0.6 (2026-12-15)

Auftrag des Inhabers am 2026-12-15: „Ja auf der Zielseite installieren und prüfen“, als Antwort auf die Frage „Soll
ich Stil 1.0.6 auf der Zielseite installieren (Update von 1.0.5, als lao_bot, Archiv aus `releases/style/1.0.6/`) und
dort anschließend als Gast prüfen?“. Anmeldung `lao_bot`, `LO_POST_GAP_MS=20000`, eine Anmeldung. Zeiten in UTC.

| Zeit | Was | Ergebnis |
|---|---|---|
| vor 06:01 | Stand | Stil 1.0.5 (seit 2026-12-14) |
| 06:01–06:03 | Stil 1.0.6 aus `releases/style/1.0.6/` (SHA-256 `03a04dae…`, gleich dem Release und dem auf der Testinstanz getesteten Archiv) mit `install-package.cjs` | Paket 9: 1.0.5 → 1.0.6. 7 POST: Anmeldung und 5 Schritte HTTP 200, das Hochladen ohne protokollierten Status. `step=success`, keine Seitenfehler. Übrige Pakete unverändert (Avatare 1.1.0, Roster 0.18.0, Bewerbungen 0.3.0, Trophäen 0.1.0, Raids 0.2.0) |
| 06:03 | Gast, nur GET | `style-2.css?m=1797314605` enthält `.entryCardList__item__badges{gap:9px}` und den Ring `0 0 0 2px var(--color),0 0 0 3px #1e0e0a`; Cinzel `?v=1.0.6` HTTP 200 `font/woff2`; kein Wartungshinweis |
| 06:03–06:05 | Kartenseiten als Gast (jeder POST gesperrt, 1 × `background-queue-perform`): Kategorie 6, Artikelliste, Dashboard × 7 Breiten | siehe unten |
| 06:05–06:09 | QS als Gast mit `check-frontend.cjs` (jeder POST gesperrt) | siehe unten |

**Kartenseiten:**

- Gäste sehen keine Plakette „Neu“. Darum wurde in jede Karte das Core-Markup
  `<div class="entryCardList__item__badges"><span class="badge">Neu</span></div>` nur im Browser eingesetzt.
- Berechneter Ring: `rgb(222,190,144) 0 0 0 2px, rgb(30,14,10) 0 0 0 3px`.
- 70 Kartenbilder (288–477 px breit): 0 % der Randpixel unter 3 : 1 gegen das Bild, Minimum 3,25 : 1.
- Sonst keine Änderung, kein seitliches Scrollen, keine Fehler.

**QS:**

- 17 Seiten × 1920/1440/1024/768/390 px = 85 Läufe. Seiten: die 13 Seiten wie bei 1.0.5, dazu Kategorie 6 und
  Artikel 2–4.
- 69 Läufe ohne Befund.
- 16 × „Failed to load resource: net::ERR_FAILED“. Das sind genau die 16 gesperrten POSTs, gleiche Seite und
  Reihenfolge: 5 × Core-Abfrage „neue Beiträge“ in Thema 2, 11 × Hintergrund-Warteschlange.
- Kein seitliches Scrollen, Cinzel überall geladen.

### Raid-Guides (2026-12-14)

Auftrag des Inhabers am 2026-12-14: „Freigabe erteilt“ auf das Angebot, die Raid-Guides samt 34 Bildern auf der
Zielseite anzulegen. Anmeldung `lao_bot`, `LO_POST_GAP_MS=20000`, Skript `scripts/testenv/create-raid-articles.cjs`
(Vorgabe: nicht veröffentlicht, Bildgröße „large“). Zeiten in UTC. Einzelheiten in `content/articles/raids/README.md`.

| Zeit | Was | Ergebnis |
|---|---|---|
| 21:37 | Bestand, nur lesend (eine Anmeldung, jeder weitere POST gesperrt, keiner gesperrt) | Kategorie 6 „Dungeons & Raids“; Sprachen Deutsch (Standard) und Englisch; Vorschaubilder Standardgrößen; nur Artikel 1; Artikel-Formular mit `isMultilingual=0` und Kategorie 6 erreichbar |
| 21:37–22:12 | 34 Bilder hochgeladen und beschrieben (Titel, Alternativtext), Artikel angelegt | 72 Anfragen HTTP 200, 34 Uploads, keine WAF-403, keine Fehler; Medien 1–34; Artikel 2 Tiefengrabhügel, 3 Hyjalgipfel, 4 Onyxias Hort (nicht veröffentlicht) |
| danach | Endprüfung, nur lesend | Editorinhalt gleich der Datei, Medien in Reihenfolge, Teaser-Bilder 1/14/32, kein Artikelbild; 34/34 Bilder geladen mit Lightbox und Alternativtext, Tabellenkopf 8,70 : 1, kein Überlauf, keine Fehler (1440 px, iPhone 13); als Gast Artikel 403, Bilder 200 und byte-gleich |

| 22:21–22:22 | Veröffentlichen (Freigabe „Ja“) mit `scripts/testenv/publish-articles.cjs` (Core-Aktion `ArticleAction::publish`) | Anmeldung und Anfrage HTTP 200, Artikel 2–4 ohne „Unveröffentlicht“, keine Seitenfehler |
| danach | Gast, nur lesend (jeder POST gesperrt) | Artikel 2–4 HTTP 200, in Liste und Kategorie 6; Bilder, Tabellen und Tabellenkopf wie oben; `check-frontend.cjs` 30 Läufe, 26 ohne Befund, 4 × `net::ERR_FAILED` = 4 gesperrte POSTs an die Hintergrund-Warteschlange (gleiche Seite) |

| 2026-12-15 03:03–03:05 | Kategorieseite 6 als Gast und als `lao_bot` (Auftrag „Kategorieseite als angemeldeter Benutzer prüfen“; je eine Anmeldung, jeder weitere POST gesperrt) | beide HTTP 200, 3 Karten mit Bild und Teaser, keine Fehler, kein Überlauf; angemeldet zusätzlich Schaltflächen nach Rechten; Befunde: Abzeichen „Neu“ auf dem dunklen Teaser-Bild ohne sichtbare Kante (1,01 : 1) und verdeckt Beschriftungen; Kartenbild zeigt nur 66–73 % der Grafikhöhe (`content/articles/raids/README.md`) |

| 2026-12-15 04:53–04:58 | Teaser-Bilder (Freigabe „Ja, erst Testinstanz, dann Zielseite“) mit `create-raid-articles.cjs`, `LO_UPDATE=1` | Medien 35–37 hochgeladen und beschrieben, Artikel 2–4 mit neuem Teaser-Bild gespeichert (Status bleibt veröffentlicht); 10 POST ohne Fehler, keine WAF-403; danach Editor gleich der Datei, Dateien byte-gleich, als Gast 42 Seitenaufrufe (Kategorie, Artikelliste, Dashboard × 7 Breiten) ohne Befund |
| 2026-12-15 06:19–06:22 | Teaser-Bilder, zweite Fassung (Auftrag „Hier sind 3 neue teaser Bilder. Bitte die alten ersetzen und danach überprüfen“) mit `create-raid-articles.cjs` | Dateien der Medien 35–37 ersetzt (`replaceFile`, IDs bleiben) und neu beschrieben, Artikel nicht gespeichert; 7 POST ohne Fehler, keine WAF-403; danach als Gast: Dateien byte-gleich, medium 560 × 187, large 1200 × 400, og:image 1200 × 400, 63 Kartenbilder ohne Befund, Artikelseiten ohne Fehler; Befund A (Schriftzug oben in der 477-px-Karte 4,5 px beschnitten) und B (keine Vor/Zurück-Navigation, gleiche Veröffentlichungszeit) in `content/articles/raids/README.md` |
| 2026-12-15 06:42–06:43 | Veröffentlichungszeiten der Raid-Guides (Auftrag „Befund B bitte umsetzen“) mit `set-article-times.cjs` | Artikel 3 → 23:21:07, Artikel 2 → 23:20:07 MEZ, Artikel 4 bleibt 23:22:07; 3 POST HTTP 200, Rücklesen gleich; danach als Gast: Inhalte zeichengleich, Vor/Zurück-Navigation mit Bildern 96 × 96 vorhanden, Reihenfolge in Kategorie 6 unverändert |
| 2026-12-15 07:21–07:22 | Teaser-Bilder, dritte Fassung (Auftrag „… Bitte einspielen und die vorherigen ersetzen. Danach prüfen“, Freigabelink „Hier die neuen Bilder“) mit `create-raid-articles.cjs` | Dateien der Medien 35–37 ersetzt (`replaceFile`, IDs bleiben), Alternativtexte unverändert, Artikel nicht gespeichert; 4 POST ohne Fehler; danach als Gast: Dateien byte-gleich, Vorschaugrößen byte-gleich mit der Testinstanz, og:image 1200 × 400, 63 Kartenbilder ohne Befund, Schriftzug in der 477-px-Karte vollständig (Befund A behoben), Artikelseiten und Navigation ohne Fehler |
| 2026-12-15 07:39–07:40 | Teaser-Bilder auch als Artikelbild (Auftrag „Setze die Bilder auch als Artikel Bilder.“) mit `set-article-image.cjs` | Artikel 2 → Medium 35, 3 → 36, 4 → 37 (vorher leer); 4 POST HTTP 200, Rücklesen gleich (Titel, Status, Zeit, Teaser-Bild unverändert); danach als Gast: Artikelbild in 7 Breiten ohne Zuschnitt (1000 × 333 bis 314 × 105), Inhalt, Zeit und Navigation zeichengleich, og:image und Karten unverändert |
| 2026-12-15 13:34–13:38 | Hotfix vom 14.12. in den Raid-Guides (Auftrag „prüfen und dann ausrollen auf dem Testsystem und dem Live System“) mit `update-raid-article-content.cjs`, nur Inhalt | Probeläufe: Artikel 3 und 4 gleich dem Stand vor dem Patch, Artikel 2 mit einem `tel:`-Link aus der Bearbeitung durch „Knochen Werner“ am 15.12. 11:58–11:59 UTC (Titel dabei gekürzt); Artikel 2–4 gespeichert, `tel:`-Link entfernt, Titel und Teaser unverändert; 4 POST HTTP 200; als Gast 1440 px und iPhone 13 ohne Befund (`content/articles/raids/README.md`) |

Entfernen: Artikel 2–4 im ACP löschen (Papierkorb, dann endgültig), danach Medien 1–37 in der Medienliste löschen.

## Offene Punkte (Stand 2026-12-11)

- **Übertragung auf die Zielseite:** Schritte 1–7 erledigt am 2026-12-10 (Abschnitt „Zielseite“). Offen dort: Einrichtung des Bewerbungs-Pakets durch den Inhaber, Prüfung als Offizier, sobald die
  Gruppe Mitglieder hat. Ursprünglicher Plan: mit denselben Skripten über die
  ACP-Formulare, Reihenfolge Bestandsaufnahme (nur lesend) → Gruppe „Offizier“ → Bewerbungs-Paket (für den Verweis
  „Bewerbung einreichen“) → Foren (vorher Probelauf `LO_DRY_RUN`) → Artikel-Kategorien → Prüfung als Gast und
  Administrator. Voraussetzungen:
  ausdrückliche Freigabe, Adresse der Zielseite in den Netzwerkeinstellungen der Umgebung, eigenes Administratorkonto
  (Passwort als Umgebungs-Secret), deutsche ACP-Oberfläche und gleiche Gruppennamen (sonst Skripte anpassen), für die
  Rechte der Gruppe „Offizier“ das installierte Roster-Paket (sonst Gruppe vorher von Hand anlegen; die Foren brauchen
  sie). Keine Testkonten und Testthemen auf der Zielseite ohne gesonderte Freigabe. Das Themenformular entfällt (E9).
- **Regelthemen:** Thema 2 (Forenregeln) und Thema 3 (Gildenregeln) in „Gildeninfo & Regeln“ am 2026-12-11
  freigeschaltet (Abschnitt „Foren- und Gildenregeln als Entwurf und Freischaltung“); seit dem Ausschalten des
  Wartungsmodus am 2026-12-11 als Gast lesbar (Abschnitt „Wartungsmodus aus und Prüfung als Gast“). Das Kästchen im Bewerbungsformular heißt „Ich habe „Gildeninfo & Regeln“ gelesen.“
  (Sprachvariable `wcf.lootandorder.application.rules`, ohne Verweis und ohne Option für eine Adresse). Ein Verweis auf
  die Regeln bräuchte eine Änderung der Sprachvariable (ob das Feld HTML ausgibt, ist nicht geprüft) oder des Pakets.
- **Bewerbung ohne Benutzerkonto:** erledigt. Eigene Bewerbungsseite (Bewerbungs-Paket, `docs/applications-package.md`),
  auf der Testinstanz seit 2026-12-10; Forum „Bewerbung einreichen“ ist ein Verweis dorthin (E9, oben).
- **Symbol der Verweis-Foren** kaum sichtbar (Befund oben): behoben in Stil 1.0.2 (auf der Testinstanz seit
  2026-12-10); auf der Zielseite ist seit 2026-12-14 Stil 1.0.4 installiert (Abschnitt „Hilfe-Kategorie, Artikel, Dashboard-Box und Stil 1.0.4“).