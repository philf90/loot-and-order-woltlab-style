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
| O4 | Anzeigen: Level-Fortschritt, Berufe-Verzeichnis, Gilden-Erfolge/-Aktivität | 3 | in Bewertung (2026-12-11) | Ergebnis der Bewertung, dann Entscheidung |
| O5 | Bewerbungen: Battle.net-Registrierung (E7), Rechte für registrierte Bewerber (E8) | – | „später“ entschieden | erst auf Wunsch des Inhabers |
| O6 | Avatar-Paket: Klasse aus der API statt aus dem Profilfeld | – | nicht entschieden (§3) | Entscheidung, welche Quelle gilt |
| O7 | Guides als Artikel | 1 | Kategorien angelegt | Inhalte (Redaktion, kein Code) |
| O8 | Ungetestete Fälle | – | offen | bei Gelegenheit mit echten Konten |
| O9 | Betrieb der Zielseite im Wartungsmodus | – | Befund 2026-12-11 | Entscheidung des Inhabers, wann der Wartungsmodus endet |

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

In Bewertung seit 2026-12-11 (Auftrag: „Punkt 4 … gründlich prüfen und evaluieren, wie sich das umsetzen lässt“);
Ergebnis wird hier nachgetragen.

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
UTC) für einen Gildenabgleich (`docs/roster-package.md` „0.9.0 auf der Zielseite“). **Offen:** wann der Wartungsmodus
dauerhaft endet; bis dahin gelten die Daten der letzten Läufe. Die 30-Tage-Regel (§2.6) greift dann ebenfalls erst
wieder mit den Cronjobs.
