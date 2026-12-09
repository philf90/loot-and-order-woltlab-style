# Forenstruktur, Gruppe „Offizier“ und Bewerbungsformular (Schritt 1 „Basis“)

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
- **Privat, was Personen betrifft:** Bewerbungen sind private Themen (nur Verfasser und Offiziere), Abwesenheiten nur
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
Rechte (ACL) im Reiter „Berechtigungen“ des Forums; „Nein“ für eine Gruppe überschreibt dort deren Gruppenrecht. Ein
Benutzer erhält ein Recht, wenn mindestens eine seiner Gruppen es hat; deshalb behalten Offiziere und Administratoren
ihre Rechte, auch wenn „Registrierte Benutzer“ auf „Nein“ steht.

| Kategorie / Forum | Beschreibung | Besonderheiten |
|---|---|---|
| **Willkommen bei Loot & Order** | Alles Wichtige für Mitglieder, Gäste und Bewerber. | |
| – Ankündigungen | Neuigkeiten der Gildenleitung. Themen starten die Offiziere, antworten dürfen alle Mitglieder. | Registrierte Benutzer: „Kann Themen starten“ Nein |
| – Gildeninfo & Regeln | Wer wir sind und wie wir spielen: entspannt nach Feierabend, ohne Pflichttermine. Gepflegt von den Offizieren. | Registrierte Benutzer: Themen starten, antworten, auf eigene Themen antworten jeweils Nein |
| – Vorstellungen | Neu dabei? Erzähl kurz, wer du bist, was du spielst und wann du meistens online bist. | |
| **Bewerbungen** | Der Weg in die Gilde. Zum Bewerben bitte registrieren und anmelden; danach erscheint hier das Forum „Bewerbung einreichen“. | Hinweis ergänzt, weil Gäste das private Forum nicht sehen (siehe Testinstanz) |
| – Bewerbung einreichen | Du möchtest zu uns? Bewirb dich hier über das Formular. Dein Thema sehen nur du und die Offiziere. | „Themen sind privat“; Themenformular „Bewerbung“ |
| **Gildenleben** | Raids, Gruppen, Klassen und Berufe. | |
| – Raids & Termine | Absprachen zu Raids und Gildenabenden. Die Termine selbst stehen im Kalender. | |
| – Dungeons & Gruppensuche | Spontan eine Gruppe für heute Abend? Hier findest du Mitspieler für Dungeons, Quests und zum Leveln. | |
| – Klassen, Talente & Fragen | Fragen und Tipps zu Klassen, Talenten und Ausrüstung. Ausführliche Anleitungen stehen bei den Guides. | „Hilfreichste Antwort“ aktiv |
| – Berufe & Handel | Wer stellt was her, wer braucht welche Materialien? Gegenseitige Hilfe innerhalb der Gilde. | |
| – Abwesenheiten | Urlaub, Schichtdienst oder einfach keine Zeit? Kurz Bescheid geben hilft bei der Raidplanung. Nur für angemeldete Benutzer sichtbar. | Jeder, Gäste: „Kann Forum sehen“ und „Kann Forum betreten“ Nein |
| **Taverne** | Für alles abseits von Azeroth. | |
| – Plauderecke | Feierabendgespräche, Hobbys, Musik: alles, was nichts mit dem Spiel zu tun hat. | |
| – Screenshots & Erlebnisse | Lustige Momente, schöne Orte und erste Erfolge aus Azeroth. | |
| – Feedback & Vorschläge | Ideen und Kritik zur Gilde und zum Forum. | |
| **Offiziersbereich** | Nur für Offiziere. | Jeder, Gäste, Registrierte Benutzer, Moderatoren: „Kann Forum sehen“ und „Kann Forum betreten“ Nein |
| – Offiziersbesprechung | Interne Absprachen der Gildenleitung. | Rechte vom Offiziersbereich |
| – Bewerbungsbesprechung | Einschätzungen zu laufenden Bewerbungen. Die Bewerbung selbst bleibt im Forum „Bewerbung einreichen“. | Rechte vom Offiziersbereich |

Entscheidungen beim Anlegen (bei Bedarf ändern):
- „Moderatoren“ sehen den Offiziersbereich nicht: Offiziere übernehmen die Moderation der Gilde. Administratoren sehen
  ihn über ihre eigenen Gruppenrechte.
- Bewerber brauchen ein Benutzerkonto. Gäste sehen das Forum „Bewerbung einreichen“ gar nicht (Forum 6.2.9 blendet
  Foren mit „Themen sind privat“ für Gäste aus, HTTP 403); die Kategorie „Bewerbungen“ weist deshalb auf die
  Registrierung hin.
- Eine eigene Gruppe „Gildenmitglied“ gibt es noch nicht. Bereiche „nur für Mitglieder“ sind daher „nur für angemeldete
  Benutzer“. Eine Mitgliedergruppe ergibt sich mit „Gildenrang → Benutzergruppe“ (Fahrplan Schritt 5).

## Themenformular „Bewerbung“

Forum-ACP → Themenformulare, zugewiesen dem Forum „Bewerbung einreichen“. Feldtypen laut
`docs/guild-plugins-evaluation.md` §2.2. Volk und Klasse wie im Avatar-Paket (`CharacterRules`, 5 Völker, 9 Klassen).

Skript: `node scripts/testenv/create-application-form.cjs <baseUrl>`. Auswahlwerte stehen als `schlüssel:Bezeichnung`
im Feld „Auswahlmöglichkeiten“; die Schlüssel entsprechen denen des Avatar-Pakets, damit Schritt 4 (Charakter-Check)
sie vergleichen kann.

| Nr. | Feld | Typ | Pflicht | Auswahl |
|---:|---|---|---|---|
| 1 | Charaktername | Textfeld | ja | |
| 2 | Volk | Auswahlliste | ja | `orc` Orc, `skyborne` Himmelsgeborenen, `tauren` Tauren, `troll` Troll, `undead` Untote |
| 3 | Klasse | Auswahlliste | ja | `druid` Druide, `hunter` Jäger, `mage` Magier, `paladin` Paladin, `priest` Priester, `rogue` Schurke, `shaman` Schamane, `warlock` Hexenmeister, `warrior` Krieger |
| 4 | Stufe | Ganzzahl | ja | |
| 5 | Gewünschte Rolle | Mehrfachauswahl (Kontrollkästchen) | ja | `tank` Tank, `healer` Heiler, `damage` Schaden |
| 6 | An welchen Abenden spielst du meistens? | Mehrfachauswahl (Kontrollkästchen) | nein | Montag bis Sonntag |
| 7 | Ab wann bist du abends meistens online? | Textfeld | nein | |
| 8 | Bisherige Erfahrung und Gilden | Textbereich | nein | |
| 9 | Warum möchtest du zu Loot & Order? | Textbereich | ja | |
| 10 | Gildenregeln | Mehrfachauswahl (ein Kontrollkästchen) | ja | „Ich habe „Gildeninfo & Regeln“ gelesen.“ |

Grenzen: Das Themenformular prüft nur Pflichtfelder und Typ. Die Klasse wird nicht nach Volk gefiltert (anders als im
Avatar-Paket 1.1.0), und ob der Charakter existiert, prüft erst Schritt 4.

## Artikel-Kategorien für Guides

Skript: `node scripts/testenv/create-article-categories.cjs <baseUrl>`. Rechte auf den Vorgaben (alle dürfen lesen).

| Kategorie | Beschreibung |
|---|---|
| Guides | Anleitungen von Mitgliedern für Mitglieder. |
| – Einsteiger | Erste Schritte im Spiel und in der Gilde. |
| – Klassen | Talente, Rotation und Ausrüstung je Klasse. |
| – Dungeons & Raids | Taktiken und Vorbereitung für Instanzen. |
| – Berufe | Leveln, Rezepte und Materialien. |

## Testinstanz

Angelegt am 2026-12-09 auf `https://woltlab.pf90.de` (Core 6.2.9, Forum 6.2.9), Anmeldung `claude_test`,
`LO_POST_GAP_MS=20000`. Zeiten in UTC laut Skriptprotokoll.

| Was | Zeit | Ergebnis |
|---|---|---|
| Gruppe „Offizier“ (`create-officer-group.cjs`) | 18:25:05–18:25:46 | Kopie der Gruppe 5 „Moderatoren“ → **Gruppe 7**; danach gelesen: Name „Offizier“, 51 `mod.*`-Rechte, Administration nur `canUseAcp` und `canAssignCharacters`, `canViewRoster` = 1 |
| Foren (`create-guild-boards.cjs`) | 18:28:17–19:02:37 | **Foren 13–31** wie in der Tabelle oben, Rechte wie angegeben; 104 POST-Anfragen, alle HTTP 200, keine Sperre der Firewall |
| Beschreibung „Bewerbungen“ (Forum 17) nachträglich ergänzt | nach 19:02 | gespeichert und wieder gelesen: gleich |
| Themenformular (`create-application-form.cjs`) | 19:30:30–19:33:55 | **Themenformular 1** „Bewerbung“ mit 10 Feldern, zugewiesen Forum 18 |
| Artikel-Kategorien (`create-article-categories.cjs`) | 19:37:50–19:41:50 | **Kategorien 3–7** (Guides 3, Einsteiger 4, Klassen 5, Dungeons & Raids 6, Berufe 7) |

Die vorhandenen Testforen 1–12 („(Test)“, `docs/development-environment.md` §5d) bleiben für die Stilprüfung bestehen.

### Prüfung als Gast (2026-12-09, 19:45 UTC)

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

### Noch nicht geprüft

Dafür sind Testkonten nötig (ein registrierter Benutzer, ein Benutzer in der Gruppe „Offizier“); sie sind auf der
Testinstanz noch nicht angelegt:
- Registrierte Benutzer: dürfen in „Ankündigungen“ nicht starten, aber antworten; in „Gildeninfo & Regeln“ weder
  starten noch antworten; sehen „Abwesenheiten“, nicht den Offiziersbereich.
- Bewerbung: Ein Thema in „Bewerbung einreichen“ sehen nur Verfasser, Offiziere und Administratoren.
- Offiziere: sehen den Offiziersbereich und private Bewerbungen; das ACP zeigt nur „Charaktere zuordnen“.
