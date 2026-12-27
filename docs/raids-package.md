# Raid-Paket „Loot & Order – Raid-Anmeldung“

Sechstes WoltLab-Paket neben Stil, Avatar-, Roster-, Bewerbungs- und Trophäen-Paket. Es setzt O1 um: Raid-Anmeldung
mit Rolle (Tank / Heiler / Schaden) im WoltLab-Kalender 6.2.9. Grundlage sind Klärung und Plan in
`docs/raids-plan.md` mit den Entscheidungen E1–E17. Freigegeben hat sie der Inhaber am 2026-12-14 („Die Punkte E1 bis
E17 sind freigegeben wie empfohlen. Bei E16 auch bitte den Off Tank kennzeichnen.“; E12 mit Weg B). Die Umsetzung von
0.1.0 hat er am 2026-12-14 beauftragt („Ja“), und zwar mit Selbstprüfung der noch nicht belegten Kalender-Stellen und
Abschaltung, falls sie fehlen. Die Installation auf der Testinstanz braucht eine eigene Freigabe.
Die Entscheidungen E19–E26 für 0.2.0 (Stufengrenze, Buff-Prüfung, Aufräumen) stehen in `docs/raids-0.2.0-plan.md`;
freigegeben am 2026-12-14 („Freigegeben wie empfohlen.“).

| | |
|---|---|
| Quelle | `packages/raids/` |
| Build | `scripts/build-raids.sh` |
| Ausgabe | `dist/raids/` |
| Lokaler Kalender-Ersatz für Tests | `tests/raids/stub-calendar/` (wird nie ausgeliefert) |

Stand (2026-12-14):
- **0.1.0** lokal gegen einen Kalender-Ersatz getestet (s. „Tests 0.1.0“), dann auf der Testinstanz mit dem echten
  Kalender installiert und getestet (Freigabe „Ja, auf der Testinstanz installieren und testen“; s. „0.1.0 auf der
  Testinstanz“). Dort zwei Fehler gefunden.
- **0.1.1** behebt beide (s. „Versionshinweise 0.1.1“), lokal getestet einschließlich Update von 0.1.0, auf der
  Testinstanz als Update installiert und am selben Termin erneut getestet (Freigabe „Ja“; s. „0.1.1 auf der
  Testinstanz“). Nicht abgenommen, nicht veröffentlicht.
- **Massentest** mit 45 Testkonten auf einem 40er-Raid (Freigabe „Ja. Ergebnisse davon als Screenshots und Artefakt
  festhalten.“): 17/17 Prüfungen bestanden, Konten und Termin danach gelöscht (s. „Massentest auf der Testinstanz“).
- **0.1.2** fasst offene Plätze je Rolle zu einer Zeile zusammen (Freigabe „Ja“ auf den Befund des Massentests; s.
  „Versionshinweise 0.1.2“). Lokal getestet, auf der Testinstanz als Update installiert und an Termin 6 geprüft
  (Freigabe „Ja“; s. „0.1.2 auf der Testinstanz“). **Vom Inhaber abgenommen am 2026-12-14** („Angenommen. PR
  öffnen, beobachten und mergen wenn grün“). Veröffentlichung von `releases/raids/0.1.2/` und Tag `raids-v0.1.2`
  durch GitHub Actions nach dem Merge.
- **Veröffentlicht** am 2026-12-14: PR #36 gemergt (`202fa5e`), Release-Lauf grün, `releases/raids/0.1.2/` mit
  SHA-256 `742c7c08…a67d` (gleich dem abgenommenen Archiv), Tag `raids-v0.1.2`.
- **Auf der Zielseite installiert** am 2026-12-14; Kategorien je Raid angelegt und zugeordnet (s. „Installation auf der
  Zielseite“).
- **Kategorie-Rechte der Raid-Kategorien auf der Zielseite gesetzt** am 2026-12-14: Nur Offiziere und Administratoren
  tragen Raid-Termine ein; Gildenmitglieder und Moderatoren sehen sie; Gäste, Registrierte Benutzer und „Jeder“ sehen
  sie nicht. Als Gast geprüft: verborgen; als `lao_bot` angeboten (s. „Kategorie-Rechte auf der Zielseite“).
- **0.2.0** (E19–E26, einschließlich serverseitiger Sperre E20 Punkt 5) lokal gebaut und getestet, einschließlich Update
  vom veröffentlichten 0.1.2 und Neuinstallation (s. „Versionshinweise 0.2.0“, „Tests 0.2.0“). Auf der Testinstanz als
  Update installiert und geprüft (s. „0.2.0 auf der Testinstanz“). **Vom Inhaber abgenommen am 2026-12-14**
  („Aktuell abgenommen“), im vorliegenden Stand: Buff-Namen 11 von 14 noch englisch, bis der Inhaber die deutschen
  Namen im Spiel abliest; Anmeldung mit berechtigtem Charakter auf der Testinstanz nicht geprüft (noch kein Charakter
  der Stufe 60). Nicht veröffentlicht, nicht auf der Zielseite.
- **0.2.1** (2026-12-18): offizielles Symbol der Spezialisierung in der Raid-Aufstellung, setzt Roster 0.20.0 voraus
  (s. „Versionshinweise 0.2.1“). Lokal gebaut und getestet, einschließlich Update von 0.2.0. Auf der Testinstanz als
  Update installiert und lesend geprüft (2026-12-18; s. „0.2.1 auf der Testinstanz“). **Vom Inhaber abgenommen am
  2026-12-18** („Abgenommen, PR öffnen, beobachten und mergen wenn grün“). Veröffentlichung von `releases/raids/0.2.1/`
  und Tag `raids-v0.2.1` durch GitHub Actions nach dem Merge von PR #56 (Release-Commit `6e459ba`, Prüfsumme =
  getestetes Archiv); 0.2.0 wird nicht eigens veröffentlicht, sein Inhalt steckt in 0.2.1. **Auf der Zielseite als
  Update von 0.2.0 installiert** (2026-12-18; s. „0.2.1 auf der Zielseite“).
- **0.3.0** (2026-12-26, Etappe 6): Anmeldeschluss auf dem Server, Raidleitung ändert jederzeit auch die Anmeldungen
  anderer, höchstens ein Main Tank, Meldung bei gescheitertem Speichern, gleiche Antwort für verborgene Termine,
  Deinstallation ohne Fehlerseiten (s. „Versionshinweise 0.3.0“, „Tests 0.3.0“). Lokal getestet, auf der Testinstanz
  installiert (s. „0.3.0 auf der Testinstanz“). Nicht veröffentlicht.
- **0.3.1** (2026-12-26): Hinweis statt leerem Dialog, wenn sich niemand eintragen lässt (s. „Versionshinweise 0.3.1“). Lokal
  getestet, auf der Testinstanz installiert und am echten Kalender geprüft (s. „0.3.1 auf der Testinstanz“).
- **0.3.2** (2026-12-26): Abstand zwischen Info-Box und Hinweis (s. „Versionshinweise 0.3.2“). Lokal getestet,
  auf der Testinstanz installiert und nachgemessen. **Vom Inhaber abgenommen am 2026-12-26** („Etappe 6 abgenommen, PR öffnen und bei
  grüner CI mergen“), veröffentlicht (PR #70, Release-Commit `b96faac`, `releases/raids/0.3.2/`, Tag `raids-v0.3.2`,
  Prüfsumme = abgenommenes Archiv). **Auf der Zielseite als Update von 0.2.1 installiert** (2026-12-26; s. „0.3.2 auf der
  Zielseite“).
- **0.4.0** (2026-12-26, Etappe 7): Export persönlicher Daten, Zusammenführen von Konten, Löschen der Anmeldungen 90 Tage nach
  dem Termin (s. „Versionshinweise 0.4.0“). Lokal getestet, auf der Testinstanz installiert (`docs/roster-package.md` „Etappe 7
  auf der Testinstanz“). **Vom Inhaber abgenommen am 2026-12-26** („Etappe 7 abgenommen, PR öffnen, mergen
  und auf Zielseite installieren“), veröffentlicht (PR #71, Tag `raids-v0.4.0`) und **auf der Zielseite installiert**
  (`docs/roster-package.md` „Etappe 7 auf der Zielseite“).
- **0.4.1** (2026-12-27): keine Fehlerseite mehr auf Terminseiten während der Deinstallation (s. „Versionshinweise 0.4.1“).
  Lokal getestet, auf der Testinstanz installiert (s. „0.4.1 auf der Testinstanz“), veröffentlicht am 2026-12-27 (PR #84, Release-Commit `b7aa509`, Tag
  `raids-v0.4.1`) und auf der Zielseite installiert (`docs/roster-package.md` „0.27.2, Stil 1.1.8 und Raids 0.4.1 auf der Zielseite“).

## Was das Paket tut

### Raid-Vorlagen im ACP

Zu finden unter Apps → „Raids (Loot & Order)“ → „Raid-Vorlagen“.

- Eine Vorlage hat Name (mehrsprachig), Spielerzahl, Plätze je Rolle, Mindeststufe (ab 0.2.0, E19), Reihenfolge,
  Kalender-Kategorien und optional einen Guide-Artikel.
- Die Mindeststufe ist mit der Roster-Option „Höchststufe“ vorbelegt (Vorgabe 60). Beim Update auf 0.2.0 erhalten
  vorhandene Vorlagen 60.
- Die Installation legt drei Vorlagen an:

  | Vorlage | Spielerzahl | Tank / Heiler / Schaden |
  |---|---|---|
  | Tiefengrabhügel | 10 | 2 / 2 / 6 |
  | Hyjalgipfel | 20 | 2 / 5 / 13 |
  | Onyxias Hort | 40 | 3 / 10 / 27 |

- Alle Vorlagen sind änderbar und löschbar.
- Eine Kalender-Kategorie gehört zu höchstens einer Vorlage (E2, E3).
- Recht: `admin.lootandorder.canManageRaids`.

### Anmeldung im Teilnahme-Dialog des Kalenders

Template-Event `eventDateParticipation`; gilt nur für Termine in einer zugeordneten Kategorie.

- **Felder:** Charakter, Spezialisierung (nur die der Klasse) und Rolle (E5).
- **Wer sich anmelden kann (ab 0.2.0, E20):** Zur Wahl stehen nur eigene Gildencharaktere (Gildenrang gesetzt) mit
  Stufe ≥ Mindeststufe der Vorlage, der Main zuerst. Ein Charakter ist bei „ja“ und „vielleicht“ Pflicht.
  - Ohne solchen Charakter zeigt der Dialog einen Hinweis mit dem Grund; nur „nein“ lässt sich speichern.
  - Der Endpunkt lehnt fehlenden, fremden oder nicht berechtigten Charakter ab (HTTP 400).
  - Stufe und Gilde kommen aus dem Roster-Paket: Gildencharaktere gleicht es stündlich ab, andere verknüpfte
    Charaktere frühestens nach 7 Tagen.
- **Buff-Hinweis (ab 0.2.0, E24):** „Dein Charakter bringt …“ (je nach Charakter und Spezialisierung) und „Im Raid fehlt
  noch …“ (aus den gespeicherten Zusagen „ja“ der anderen mit berechtigtem Charakter). Nur Hinweis, keine Sperre.
- **Pflicht:** Die Rolle ist bei „ja“ und „vielleicht“ Pflicht. Geprüft wird am Kalender-Ereignis `validate`, also vor
  dem Speichern (E4).
- **Für andere Benutzer:** Wer einen anderen Benutzer einträgt, sieht die Felder nicht (E6). Rolle und Charakter anderer
  ändert die Raidleitung im Raid-Roster (s. „Raidleitung“).
- **Anmeldeschluss (ab 0.3.0, F6):** Der Dialog nennt ihn. Es gilt die Frist des Termins, ohne eigene Angabe der Beginn,
  spätestens das Ende. Danach lehnt der Endpunkt Rolle und Charakter ab (HTTP 400, `param` „participation“), außer für die
  Raidleitung. 30 Sekunden Nachlauf, weil die Rolle erst nach der Zusage gespeichert wird.
- **Begleiter:** Das Feld „Begleiter“ ist ausgeblendet und wird vor dem Senden auf 0 gesetzt (E12, Weg B).
- **Speichern:** Erst nachdem der Kalender die Teilnahme gespeichert hat, speichert ein eigener RPC-Endpunkt die
  Rolle. Den Zeitpunkt erkennt ein `MutationObserver` an `#calendarParticipationContainer`.
- **Abgleich mit dem Kalender:** Der Endpunkt speichert nur, wenn die Entscheidung des Kalenders (`getDecision()`) der
  gesendeten entspricht. Sonst wiederholt das Skript bis zu 8-mal im Abstand von 1,5 s. Bleibt es dabei oder schlägt die Anfrage fehl,
  erscheint ab 0.3.0 eine Meldung mit „Erneut versuchen“ (vorher nichts).
- **Absage:** Bei „nein“ wird die Anmeldung gelöscht. Damit entfallen auch die Tank-Kennzeichen (E16).

### Raid-Termine anlegen (E18)

Raid-Termine immer mit „Teilnehmerliste aktivieren: Ja“ und „Öffentliche Teilnehmerliste: Ja“ anlegen. Sonst sehen
nur Ersteller und Berechtigte das Roster, und ein Raidleiter ohne weitere Rechte kann keine Tank-Kennzeichen setzen.

### Raid-Roster auf der Terminseite

Template-Event `afterMessageText`, nur für Benutzer, die die Teilnehmerliste sehen dürfen.

- **Spalten:** je Rolle eine Spalte mit Ist/Soll, Einträgen und offenen Plätzen.
- **Einträge:** Benutzer, Charakter, Klasse und Spezialisierung, Abzeichen RL / MT / OT / „+N Begleiter“.
- **Weitere Gruppen:** „Nicht berechtigt“ (ab 0.2.0 statt „ohne Rolle“) und „vielleicht“ stehen getrennt;
  „vielleicht“ belegt keinen Platz (E8).
  - „Nicht berechtigt“: Zusagen „ja“ ohne berechtigten Charakter oder ohne Rolle. Sie zählen als Zusage (Kalender),
    belegen aber keinen Rollenplatz und bekommen keine Kennzeichen.
  - „vielleicht“ ohne berechtigten Charakter trägt das Abzeichen „nicht berechtigt“.
- **Warnungen:** über Soll (weich, keine Sperre; E7), mehr Zusagen als Plätze, Begleiter, Zusagen ohne berechtigten
  Charakter, Raidleiter ohne Zusage (E15).
- **Buffs und Werkzeuge (ab 0.2.0, E21–E25):** zwei Chip-Zeilen unter dem Roster, für alle, die das Roster sehen.
  - Je Eintrag: „abgedeckt durch N“ (grün), „unklar“ (gelb: Klasse passt, Spezialisierung fehlt) oder „fehlt“ (rot).
  - Gezählt werden nur Zusagen „ja“ mit berechtigtem Charakter. Die Anzeige sagt „möglich“: Ob ein Effekt im Spiel
    aktiv ist, weiß das Forum nicht.
  - Einträge, die nur Community-Seiten belegen, sind gestrichelt umrandet; Quelle als Tooltip, ab 0.3.0 auch für
    Screenreader.
  - Feste Tabelle `RaidBuffs::EFFECTS` mit 14 Einträgen (10 Buffs, 4 Werkzeuge) nach Plan §3. Deutsche Namen nur für
    die drei von Blizzard belegten (Göttlicher Wille, Segen der Könige, Verbessertes Mal der Wildnis); die übrigen
    stehen englisch, bis der Inhaber sie im Spiel abliest.
- **Charaktere:** Ein Charakter wird nur angezeigt, solange er noch dem angemeldeten Benutzer gehört.
- **Kurzfassung:** Template-Event `eventData`, in der Box „Termin-Informationen“. Sie zeigt Raid und Belegung, Ist/Soll
  je Rolle, Raidleiter, Main Tank und Off Tanks.

### Raidleitung (ab 0.3.0, F6)

Berechtigt sind der im Termin gesetzte Raidleiter und alle mit `user.lootandorder.canManageRaidRoster` (Administratoren ab
Werk, Offiziere über das Gruppenrecht). Sie dürfen jederzeit, auch nach dem Anmeldeschluss und nach dem Raid:

- **Anmeldung bearbeiten** (Menü am Eintrag): „Dabei“, „Vielleicht“ oder „Nicht dabei“, Charakter, Spezialisierung, Rolle;
- **Mitglied eintragen** (Knopf über dem Roster): jeden verknüpften Gildencharakter ab der Mindeststufe.

Solche Einträge tragen das Abzeichen „durch Raidleitung“. Sie gelten nur im Raid-Roster und in der Kurzfassung; **die
Teilnehmerliste des Kalenders bleibt unverändert**, weil der Kalender nach dem Anmeldeschluss niemanden mehr etwas ändern
lässt, auch keine Administratoren (gemessen, s. „Tests 0.3.0“). Entscheidet sich das Mitglied im Kalender danach selbst neu
(etwa nach verlängerter Frist), gilt wieder seine Entscheidung.

### Kennzeichen

Gesetzt über das Menü am Roster-Eintrag (E13–E17, je Termin-Datum).

- **Raidleiter:** setzen dürfen der Bearbeiter des Termins und die Gruppe mit `user.lootandorder.canManageRaidRoster`.
  Wählbar sind nur Zusagen „ja“; es gibt keine Automatik (E14). Ab 0.2.0 nur Zusagen mit berechtigtem Charakter; ein
  schon gesetzter Raidleiter ohne Berechtigung lässt sich weiter entfernen.
- **Main Tank und Off Tank:** setzen dürfen dieselben und zusätzlich der Raidleiter. Wählbar sind nur Zusagen „ja“ mit
  Rolle Tank.
  - Je Termin-Datum gibt es einen Main Tank und beliebig viele Off Tanks.
  - Setzt man einen neuen Main Tank, wird der bisherige frei.
  - Bei Rollenwechsel oder Absage entfällt das Kennzeichen.
- Nach jeder Änderung lädt das Skript Roster und Kurzfassung neu, ohne die ganze Seite neu zu laden.

### Aufräumen verwaister und abgelaufener Einträge (ab 0.2.0, E26; ab 0.4.0, F7)

- Cronjob `de.pf90.lootandorder.raids.cleanup`, täglich zu einer bei der Installation gewürfelten Uhrzeit.
- Löscht Anmeldungen und Raidleiter zu Termin-Daten, die der Kalender nicht mehr findet
  (`CalendarBridge::getEventDate()` gibt `null`).
- Ab 0.4.0 auch zu Terminen, die seit mehr als 90 Tagen beendet sind (`RaidRoster::KEEP_DAYS`, F7). Der Termin und die Zu- und
  Absagen bleiben im Kalender. Statt des Raid-Rosters steht dort ein Hinweis; neue Einträge sind nicht mehr möglich.
- Höchstens 100 Termin-Daten je Lauf; ein Cursor in der Registry merkt sich die zuletzt geprüfte ID.
- Läuft nur, wenn die Selbstprüfung gelingt. Sonst wäre jedes Termin-Datum „unbekannt“, und alles würde gelöscht.

### Selbstprüfung

Einige Kalender-Stellen sind nur abgeleitet, nicht gesehen (s. „Offen“). Deshalb prüft `CalendarBridge::isAvailable()`
bei jedem Aufruf, ob es Folgendes gibt:

- die Klasse `calendar\data\event\date\EventDate`;
- die Methoden `getEvent()`, `getDecision()`, `canViewParticipationList()` und ab 0.3.0 `getParticipationEndTime()`, auch an
  Dekoratoren; am Termin `canRead()`;
- Kategorie-Objekttypen des Pakets `com.woltlab.calendar`.

Fehlt etwas, zeigt das Paket nichts an und die Endpunkte lehnen ab. Der Kalender selbst läuft unverändert weiter.

## Zielseite vor der Installation (2026-12-14)

Freigabe des Inhabers: „Ja“ auf die Frage, die Zielseite zuerst nur lesend zu prüfen (Kalender-Kategorien und
Raid-Termine). Konto `lao_bot`, ein Anmeldeversuch. Das Skript ließ nur die Anmeldung als Schreibanfrage zu; eine
weitere Schreibanfrage einer Seite wurde gesperrt.

| Prüfung | Ergebnis |
|---|---|
| WoltLab Suite Core | 6.2.9 |
| WoltLab Suite Calendar | 6.2.9 (dazu „Diskussionsthemen für Termine“ 6.2.7) |
| Roster und Charaktere | 0.17.1 |
| Raid-Paket | nicht installiert |
| Kalender-Kategorien | nur „Default Category“ (id 2) |
| Anstehende Termine | 0, auch in „Default Category“ |

- Die Voraussetzungen des Pakets sind erfüllt: Core 6.2.9, Kalender 6.2.9 und Roster 0.17.1.
- Es gibt noch keine Raid-Kategorien und keine Raid-Termine. Nach der Installation zeigt das Paket deshalb erst etwas,
  wenn Kategorien angelegt und den Vorlagen zugeordnet sind (E2). Raid-Termine werden mit öffentlicher Teilnehmerliste
  angelegt (E18).
- Die Installation legt die drei Vorlagen Tiefengrabhügel (10), Hyjalgipfel (20) und Onyxias Hort (40) an, ohne
  Kategorie.
- Gruppenrechte „Kann Raid-Roster verwalten“ und „Kann Raid-Vorlagen verwalten“: Vorgabe 0, für Administratoren 1.

## Installation auf der Zielseite (2026-12-14)

Freigabe des Inhabers: „Ja, installieren und Kategorien anlegen“. Konto `lao_bot`, Schreibanfragen im Abstand von
mindestens 20 s, der Wartungsmodus blieb unberührt.

- **Installation:** `releases/raids/0.1.2/` (`sha256sum -c` OK) mit `install-package.cjs`, Paket 17,
  `step=success`, 0 Seitenfehler.
- **Kategorien:** „Tiefengrabhügel“, „Hyjalgipfel“ und „Onyxias Hort“ im Kalender-ACP angelegt, alle auf oberster
  Ebene.
- **Zuordnung:** Jede Kategorie ist der gleichnamigen Vorlage zugeordnet (E2).

| Vorlage | Plätze | Tank / Heiler / Schaden | Kategorie |
|---|---|---|---|
| 1 Tiefengrabhügel | 10 | 2 / 2 / 6 | Tiefengrabhügel |
| 2 Hyjalgipfel | 20 | 2 / 5 / 13 | Hyjalgipfel |
| 3 Onyxias Hort | 40 | 3 / 10 / 27 | Onyxias Hort |

- Das Termin-Formular bietet jetzt „Onyxias Hort“, „Hyjalgipfel“, „Tiefengrabhügel“ und „Default Category“ an.
- **Nachkontrolle:**
  - im ACP 0 JS-Fehler;
  - als Gast lesend: Startseite und Kalender HTTP 200, 0 JS-Fehler, noch keine Raid-Teile (es gibt keine
    Raid-Termine).
- Erster Lauf des Zuordnungs-Skripts ohne Wirkung: Es suchte die Vorlagen am Link-Text, der aber „Bearbeiten“ lautet.
  Im zweiten Lauf über ID und Titel der Tabellenzeile zugeordnet; vorhandene Kategorien wurden übersprungen.
- **Gruppenrecht (2026-12-14):** Der Inhaber hat entschieden: „Offiziere dürfen Raid-Roster verwalten, bitte
  einstellen“.
  - Gruppe „Offizier“ (id 6): `user.lootandorder.canManageRaidRoster` 0 → 1, mit `set-group-options.cjs`.
  - Nachgelesen nach dem Neuladen: Wert 1, 269 Felder, keine weiteren Änderungen.
- **Kategorie- und Gruppenrechte lesend geprüft (2026-12-14):** Auftrag „Prüfe die Kategorie-Rechte auf der Zielseite
  lesend“. Konto `lao_bot`.
  - Erlaubt waren nur die Anmeldung und die lesende ACL-Anfrage `loadAll` der Kategorie-Seiten, mit 20 s Abstand; 0
    weitere Schreibanfragen.
  - Benutzer-Einträge in den Rechten wären nur gezählt worden; es gab keine.
  - **Kategorien:** „Tiefengrabhügel“, „Hyjalgipfel“, „Onyxias Hort“ und „Default Category“ haben keine eigenen
    Rechte-Einträge (0 Gruppen, 0 Benutzer). Die Rechte-Optionen je Kategorie sind:
    - „Kann Kategorie sehen“ (`canViewCategory`);
    - „Kann Termine in Kategorie eintragen“ (`canUseCategory`);
    - „Kann Termine aus dieser Kategorie exportieren“ (`canExportCategory`).

    Die Raid-Kategorien verhalten sich damit wie „Default Category“. Wie der Kalender ohne Einträge auf die
    Gruppenrechte zurückfällt, ist nicht im Quelltext nachgesehen.
  - **Gruppenrechte des Kalenders** (1 = ja, 0 = nein, – = Option für die Gruppe nicht vorhanden):

| Gruppe | Termine sehen | anlegen | ohne Freischaltung | eigene bearbeiten | eigene löschen | Teilnehmer hinzufügen | mod: bearbeiten | mod: Teilnehmerliste sehen | mod: moderieren | Raid-Roster verwalten |
|---|---|---|---|---|---|---|---|---|---|---|
| Administratoren | 1 | 1 | 1 | 1 | 1 | 1 | 1 | 1 | 1 | 1 |
| Moderatoren | 1 | 1 | 1 | 1 | 1 | 1 | 1 | 1 | 1 | 0 |
| Offizier | 1 | 1 | 1 | 1 | 1 | 1 | 1 | 1 | 1 | 1 |
| Gildenmitglied | 1 | 1 | 1 | 1 | 0 | 1 | 0 | 0 | 0 | 0 |
| Registrierte Benutzer | 1 | 1 | 1 | 1 | 0 | 1 | 0 | 0 | 0 | 0 |
| Jeder | 1 | 0 | 1 | 1 | 0 | 0 | 0 | 0 | 0 | 0 |
| Gäste | 1 | – | – | – | – | – | – | – | – | 0 |

  - **Folgen für Raid-Termine (aus den Werten geschlossen, nicht ausprobiert):**
    - Jeder registrierte Benutzer, nicht nur Gildenmitglieder, darf Termine ohne Freischaltung anlegen. Da die
      Raid-Kategorien keine eigenen Rechte haben, gilt das auch dort.
    - Gäste dürfen Termine sehen. Ob sie bei öffentlicher Teilnehmerliste (E18) auch Teilnehmer und damit das
      Roster mit Charakteren sehen, ist nicht geprüft.
    - Moderatoren haben kein Recht „Raid-Roster verwalten“. Sie dürfen aber jeden Termin bearbeiten und können
      damit über das Bearbeitungsrecht (E13) trotzdem kennzeichnen.
  - Bei dieser Prüfung wurde nichts geändert. Die Rechte hat der Inhaber danach festgelegt (s. „Kategorie-Rechte auf
    der Zielseite“); die Folgen oben gelten für die Raid-Kategorien nicht mehr.
- Raid-Termine immer mit öffentlicher Teilnehmerliste anlegen (E18).

## Kategorie-Rechte auf der Zielseite (2026-12-14)

Auftrag des Inhabers: „Nur Offiziere und Admins dürfen Raid-Termine anlegen, Gäste nicht sehen, Gildenmitglieder sind
normale Teilnehmer des Raids, die sich dafür anmelden können, normale registrierte Benutzer können sich nicht dafür
anmelden.“ Ergänzt: „Registrierte Benutzer sollen Raid-Kategorien nicht sehen“ und „Danach als Gast prüfen, ob
Raid-Kategorien versteckt sind“.

### Warum über Kategorie-Rechte

- Der Kalender 6.2.9 hat **keine** Einstellung, wer sich an einem Termin anmelden darf. Im Termin-Formular gibt es nur
  Teilnahme an/aus, öffentliche Teilnehmerliste, änderbare Entscheidung, maximale Teilnehmer und Begleiter sowie
  Anmeldeschluss. Unter den Gruppenrechten des Kalenders gibt es kein Recht „teilnehmen“.
- „Registrierte Benutzer können sich nicht anmelden“ lässt sich daher nur erreichen, indem sie die Raid-Kategorien gar
  nicht sehen. Deshalb hat der Inhaber das Verbergen beauftragt.
- Termine in „Default Category“ bleiben davon unberührt: Dort gelten weiter die Gruppenrechte (s. Tabelle oben).

### Wie WoltLab Kategorie-Rechte zusammenführt

Im Core 6.2.9 gelesen (`CategoryPermissionHandler`, `Category::getPermission`), in eigenen Worten:
- Hat ein Benutzer mehrere Gruppen mit Eintrag, gewinnt „Ja“: Ein „Nein“ in einer Gruppe wird von einem „Ja“ in einer
  anderen überstimmt. Gruppen ohne Eintrag zählen nicht.
- Hat keine Gruppe des Benutzers einen Eintrag, fällt das Recht auf die übergeordnete Kategorie und danach auf einen
  Standardwert zurück.
- Benutzer-Einträge gehen den Gruppen vor.

Deshalb haben alle 7 Gruppen einen ausdrücklichen Eintrag, damit kein Rückfall greift. Ob der Kalender diese Regel
für seine Kategorien ändert, ist nicht im Quelltext nachgesehen.

### Gesetzte Rechte

Gleich in allen drei Raid-Kategorien („Tiefengrabhügel“, „Hyjalgipfel“, „Onyxias Hort“):

| Gruppe | Kann Kategorie sehen | Kann Termine in Kategorie eintragen |
|---|---|---|
| Jeder | Nein | Nein |
| Gäste | Nein | Nein |
| Registrierte Benutzer | Nein | Nein |
| Gildenmitglied | Ja | Nein |
| Moderatoren | Ja | Nein |
| Offizier | Ja | Ja |
| Administratoren | Ja | Ja |

- „Kann Termine aus dieser Kategorie exportieren“ blieb ohne Eintrag.
- Mitglieder einer der drei letzten Gruppen sind immer auch „Registrierte Benutzer“ und „Jeder“. Nach der Regel oben
  überstimmt ihr „Ja“ das „Nein“ dieser Gruppen.
- Moderatoren sehen die Raid-Termine (für ihre Moderationsrechte), tragen aber keine ein. Das war nicht ausdrücklich
  vorgegeben; abgeleitet aus „Nur Offiziere und Admins dürfen Raid-Termine anlegen“.

### Ablauf und Nachkontrolle

- Konto `lao_bot`, Kategorie-Bearbeitung im Kalender-ACP, je Gruppe ein Eintrag, dann Speichern.
- 32 Schreibanfragen, alle mit mindestens 20 s Abstand; 0 JS-Fehler.
- Je Kategorie nach dem Speichern neu geladen und nachgelesen: 7 Gruppen, 0 Benutzer, 0 Abweichungen vom Soll, 0
  zusätzliche Gruppen.
- „Default Category“ danach unverändert ohne Einträge.
- Zwei frühere Läufe brachen vor dem Speichern ab: Der erste wurde nach der geänderten Vorgabe gestoppt, beim zweiten
  schloss sich das Gruppen-Suchmenü vor dem Klick. In beiden Fällen wurde nichts gespeichert.

### Als Gast geprüft

Ohne Anmeldung, nur lesend (alle anderen Anfragen an die Zielseite blockiert, 3 von den Seiten-Skripten versuchte
Nicht-GET-Anfragen abgefangen, Ziel nicht ausgewertet); 0 JS-Fehler.
- `/calendar/` und alle 11 dort verlinkten Kalender-Ansichten (u. a. anstehende Termine, Monat, Woche, Tag, Jahr):
  HTTP 200, die drei Raid-Kategorien kommen weder im Text noch im HTML vor.
- Als Gegenprobe erscheint „Default Category“ auf allen 12 Seiten; ihr Filter-Link
  (`/calendar/calendar/<Jahr>/<Monat>/?categoryID=2`) ist der einzige Kategorie-Link.
- Direkter Aufruf des Filters mit `categoryID=1` bis `15`: 1 → HTTP 404, 2 → HTTP 200, 3 bis 15 → HTTP 403; in keiner
  Antwort ein Raid-Name.
  - Die IDs der Raid-Kategorien sind nicht nachgesehen. Der Bereich 3–15 enthält auch Kategorien anderer Pakete,
    die 403 sagen also nur, dass ein Gast keine dieser Kategorien öffnen kann.

### Angemeldet als `lao_bot` geprüft

Freigabe des Inhabers: „Ja“ auf die Frage, nur lesend zu prüfen, ob das Termin-Formular die Raid-Kategorien weiter
anbietet. Nur die Anmeldung als Schreibanfrage; 1 weitere vom Seiten-Skript versuchte Schreibanfrage abgefangen; 0
JS-Fehler.
- Termin-Formular (`event-add`): HTTP 200, Kategorien „Onyxias Hort“, „Hyjalgipfel“, „Tiefengrabhügel“, „Default
  Category“, also alle 3 Raid-Kategorien zum Eintragen angeboten.
- `/calendar/`: Filter-Links für dieselben vier Kategorien.
- Das Konto ist wie jedes Konto auch „Registrierter Benutzer“ (dort „Nein“). Dass es die Raid-Kategorien sieht und
  eintragen darf, bestätigt für dieses Konto, dass im Kalender ein „Ja“ einer anderen Gruppe das „Nein“ überstimmt.
  Über welche Gruppe das Konto berechtigt ist, ist nicht nachgesehen.

### Nicht geprüft

- Sicht eines Gildenmitglieds, eines registrierten Benutzers ohne Gilde, eines Moderators und eines Offiziers ohne
  Administratorrechte: Auf der Zielseite gibt es dafür keine Testkonten.
- Ob ein Gildenmitglied sich an einem Raid-Termin anmelden kann: Das Recht „Termine sehen“ hat die Gruppe; die
  Anmeldung selbst ist nicht ausprobiert.

## Versionshinweise 0.4.1 (2026-12-27)

Beauftragt vom Inhaber am 2026-12-27 („Ja, behebe den Fehler als Raid-Anmeldung 0.4.1“).

- **Terminseite während der Deinstallation (K18).** Die Prüfung, ob ein Raid seit mehr als 90 Tagen beendet ist (F7, neu in
  0.4.0), lief in `renderRoster()` außerhalb der Absicherung aus 0.3.0. Traf ein Abruf genau den Moment, in dem Klassen oder
  Tabellen schon gelöscht waren, endete er mit HTTP 500. Jetzt läuft sie innerhalb: Die Seite erscheint ohne Raid-Angaben,
  der Fehler steht im Protokoll. Im normalen Betrieb ändert sich nichts.
- Gefunden im Prüflauf 52161482124 (Gruppe `raids-install`: 1 von 540 Abrufen, „Class RaidRoster not found“). In neun
  ausgewerteten früheren Läufen derselben Gruppe trat es nicht auf.
- Paket 53 023 Byte, SHA-256 `4f68b32bce73463bab2e1ae1017d91395919cf87dc98c06842ca44f90a17e115`.
- Tests: `tests/raids/signup-store-test.php` prüft jetzt in einem eigenen Prozess, dass bei fehlender Klasse und bei fehlender
  Tabelle nichts ausgegeben wird, sowie den Hinweis für abgelaufene Raids (26 Prüfungen, vorher 22). Gegenprobe mit dem
  Handler aus 0.4.0: genau die zwei neuen Fehlerfälle rot.
- Lokale Gruppen mit 0.4.1 (Update von 0.4.0, `step=success`, 0 Seitenfehler), alle grün: `raids`, `raids-leadership` (47),
  `raids-store` (26), `raids-install` (Fehlerseiten: 0), `privacy` (31).
- Prüflauf 52166433015 zu `76bf59b` grün: 28 von 28 Gruppen, Prüfsumme gleich.

### 0.4.1 auf der Testinstanz (2026-12-27)

Freigabe des Inhabers: „Ja, installiere Raid-Anmeldung 0.4.1 auf der Testinstanz.“ Konto `claude_test`, `LO_POST_GAP_MS=20000`, Zeiten in UTC.

| Zeit | Schritt | Ergebnis |
|---|---|---|
| 20:43:39–20:44:00 | vorher, nur lesend | Raids 0.4.0 (Paket 21), 3 Vorlagen, Fehlerprotokoll leer |
| 20:44:06–20:46:15 | Raids 0.4.0 → 0.4.1 | `step=success`, 0 Seitenfehler |
| bis 20:46:40 | Nachkontrolle, nur lesend | 3 Vorlagen; je 5 Seiten (Start, Mitglieder, 3 Kalenderseiten) als Administrator 1440 und 390 px und Gast 360 px ohne Überbreite und Skriptfehler, gleiche Antworten wie vorher (Gast 403 auf „Termin-Teilnahme“); Fehlerprotokoll leer |

**Nicht geprüft am echten Kalender:** die Terminseite mit Raid-Roster, denn dort gibt es derzeit keinen Termin. Lokal mit dem Kalender-Stub geprüft.

## Versionshinweise 0.4.0 (2026-12-26)

Etappe 7 (`docs/guild-plugins-open-items.md` O10), freigegeben am 2026-12-26 („Ja“ auf die Frage „Soll ich Raids 0.3.2 auf der Zielseite lootandorder.de installieren, und gibst du Etappe 7 frei?“).

- **Anmeldungen 90 Tage nach dem Raid löschen (F7).** Der tägliche Cronjob löscht Anmeldungen, Kennzeichen und Raidleitung zu
  Terminen, deren Ende mehr als 90 Tage zurückliegt. Der Termin selbst und die Zu- und Absagen gehören dem Kalender und bleiben.
  Auf der Terminseite steht dann „Die Raid-Anmeldungen zu diesem Termin sind nicht mehr verfügbar. Sie werden 90 Tage nach dem
  Raid gelöscht.“ Neue Einträge lehnt der Server ab, auch für Raidleitung und Administratoren.
- **Export persönlicher Daten (Q1).** Der Export des Core (ACP → Benutzer → Benutzer bearbeiten) enthält unter
  `de.pf90.lootandorder.raids` alle Anmeldungen (Raid, Ende, Charakter, Rolle, Spezialisierung, Kennzeichen, Zusage, ob durch die
  Raidleitung) und die Termine, deren Raidleiter das Konto ist.
- **Konten zusammenführen (Q1).** Anmeldungen und Raidleitung gehen auf das Zielkonto über. Sind mehrere der Konten zum selben Raid
  angemeldet, bleibt die Anmeldung des Zielkontos, sonst die zuletzt gespeicherte.
- Paket 52 952 Byte, SHA-256 `13f0bec668350c9f9e046ee85035a05e534c4031b0ddd8987575fdd11486d614`.
- Tests: `docs/roster-package.md` „Tests Etappe 7“.
- **Satz für die Datenschutzerklärung**, vom Inhaber freigegeben am 2026-12-26 („Zu 2: ja“), auf der Zielseite eingetragen am
  selben Tag (dort „Ihre“ statt „deine“): „Raid-Anmeldungen (Charakter, Rolle, Spezialisierung und Zusage) löschen wir 90 Tage nach dem Raid. Der Termin
  und deine Zu- oder Absage bleiben im Kalender gespeichert.“
- **Echter Kalender** (Testinstanz, 2026-12-26): Er überträgt Zu- und Absagen beim Zusammenführen selbst. Nicht geprüft: welchen
  Eintrag er behält, wenn beide Konten geantwortet haben (`docs/roster-package.md` „Etappe 7 auf der Testinstanz“).

## 0.3.2 auf der Zielseite (2026-12-26)

Freigabe des Inhabers (2026-12-26): „Ja“ auf die Frage „Soll ich Raids 0.3.2 auf der Zielseite lootandorder.de installieren, und gibst du Etappe 7 frei?“. Konto `lao_bot`, `LO_POST_GAP_MS=20000`. Archiv aus `releases/raids/0.3.2/`,
SHA-256 `feeecad1…` = abgenommenes Archiv.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| vorher | Paketliste und Kalender, nach der Anmeldung nur GET | Raids 0.2.1 (Paket 17), 0 Termine |
| 13:19:49–13:22:08 | Update Paket 17: 0.2.1 → 0.3.2 | `step=success`, alle POST 200, 0 Seitenfehler |
| 13:22:26 | Nachkontrolle, nach der Anmeldung nur GET | 0.3.2, kein neuer Protokolleintrag, keine HTTP- oder Skriptfehler |
| 13:23:54 | Raid-Vorlagen und Kalender | drei Vorlagen unverändert (10, 20 und 40 Plätze, Mindeststufe 60), Kalender erreichbar |

- **Nicht geprüft:** das Raid-Roster selbst; auf der Zielseite gibt es noch keinen Raid-Termin.

## Versionshinweise 0.3.2 (2026-12-26)

- **Abstand:** Der Hinweis „Mitglieder lassen sich eintragen, sobald …“ klebte an der Info-Box darüber (Rückmeldung des Inhabers
  mit Bildschirmfoto; gemessen 0 px). Jetzt 15 px. Alle 16 Kombinationen aus Info-Box, Knopf oder Hinweis, Warnbox und den
  Breiten 390 und 1280 px gemessen: 14 bis 20 px.
- Enthält alles aus 0.3.0 und 0.3.1, die nicht einzeln veröffentlicht werden.
- Paket 50 776 Byte, SHA-256 `feeecad1e927d99e97db59e19e8b0aaf16afbb070586668cabc225ba617461df`.
- Tests (lokal): `leadership-local.cjs` 42/42 (neu: Abstand), `raids-store` und `raids-install` grün.
- **Testinstanz** (Freigabe „Ja“, 2026-12-26): CI zu `29d8798` grün (19 von 19), Archiv identisch; Update 0.3.1 → 0.3.2 bis
  13:08:03 UTC, `step=success`, alle POST 200, 0 Seitenfehler. Testtermin 11 bei 390 und 1280 px: 15 px über und unter dem
  Hinweis, keine Überbreite, 0 Skriptfehler.

## Versionshinweise 0.3.1 (2026-12-26)

- **Kein leerer Dialog mehr:** Hat kein Mitglied einen verknüpften Gildencharakter ab der Mindeststufe, öffnete „Mitglied
  eintragen“ einen Dialog ohne Felder (auf der Testinstanz gesehen). Jetzt steht an der Stelle des Knopfs ein Hinweis mit dem
  Grund.
- Enthält alles aus 0.3.0.
- Paket 50 724 Byte, SHA-256 `824ffbc631a1a5bbb3852691dc972204e643bd6551493789788e2d61320b8f73`.
- Tests (lokal): `leadership-local.cjs` 41/41, `raids`, `raids-store` und `raids-install` grün; Updates 0.2.1 → 0.3.1 und
  0.3.0 → 0.3.1 `step=success`, danach 41/41.

## 0.3.1 auf der Testinstanz (2026-12-26)

Freigabe des Inhabers (2026-12-26, wörtlich): „Ja“ auf die Frage, ob bei grüner CI Raids 0.3.1 installiert, das Passwort von
`Raidtest_Mitglied` neu gesetzt und die Mindeststufe von „Tiefengrabhügel“ für den Test kurz gesenkt werden soll. CI zu
`754b875` grün (19 von 19), Archiv der CI identisch.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| bis 12:38:36 | Update Paket 21: 0.3.0 → 0.3.1 | `step=success`, alle POST 200, 0 Seitenfehler |
| 12:38:59 | Testtermin 11, niemand berechtigt | Hinweis statt „Mitglied eintragen“ |
| 12:39:37 | Passwort von `Raidtest_Mitglied` (Konto 11) neu gesetzt | übrige Felder unverändert |
| 12:40:02 | als `Raidtest_Mitglied` | Hinweis „geschlossen“, kein Teilnahme-Knopf, keine Aktionen im Roster |
| 12:40:43–12:41:25 | Dialog für eine fremde Anmeldung, Kennzeichen, Teilnahme im Kalender | je HTTP 403 |
| 12:42:12 | Rolle über den Endpunkt ändern, als Mitglied | **abgelehnt** (s. u.) |
| 12:42:38 | dieselbe Anfrage als Administrator | HTTP 200, also nicht durch die Frist gesperrt |
| 12:43:15 | Mindeststufe „Tiefengrabhügel“ 60 → 1 | übrige Felder unverändert |
| 12:45:09 | „Mitglied eintragen“: Knochen Werner, Schutz · Tank | im Roster unter Tank mit „durch Raidleitung“, auch in der Kurzfassung; Teilnehmerliste des Kalenders unverändert |
| 12:45:50 | derselbe Eintrag auf „Nicht dabei“ | aus dem Roster entfernt |
| 12:46:20 | Mindeststufe 1 → 60 | zurückgestellt, übrige Felder unverändert |

- **Warum die Ablehnung an der Frist liegt:** Das Paket antwortet mit HTTP 400, der Webserver der Testinstanz macht daraus eine
  403-Seite („a 400 Bad Request error was encountered“). Gesendet wurde „vielleicht“, im Kalender steht „ja“. Bei offener Frist
  ergibt das HTTP 200 `{"saved":false}`; lokal mit demselben Zustand bestätigt (offen 200, geschlossen 400 `closed`).
- **Folge der ersetzten Fehlerseite:** Läuft die Frist ab, während der Dialog offen ist, erscheint dort die allgemeine Meldung
  „nicht gespeichert“ statt der Meldung „geschlossen“.
- Kein Skriptfehler, keine Protokolldatei.
- **Nicht am echten Kalender geprüft:** Raidleiter ohne Gruppenrecht (alle verknüpften Charaktere gehören zu einem Konto; mit dem
  Kalender-Ersatz geprüft).

## 0.3.0 auf der Testinstanz (2026-12-26)

Freigabe des Inhabers (2026-12-26, wörtlich): „… Etappe 6 freigegeben“, auf die Frage nach Etappe 6 „einschließlich eines
Testtermins und der Installation von Raids 0.3.0 auf der Testinstanz woltlab.pf90.de bei grüner CI“. CI zu `abed3d5` grün (19 von 19 Testgruppen), Archiv der CI identisch. Konto `claude_test`, `LO_POST_GAP_MS=20000`.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 12:14:36–12:16:55 | Update Paket 21: 0.2.1 → 0.3.0 | `step=success`, alle POST 200, 0 Seitenfehler |
| 12:17:13 | Testtermin 11, Anmeldeschluss 11:17 UTC vorbei | Raid-Roster und Hinweis „geschlossen“ sichtbar; damit sind `getParticipationEndTime()` und `canRead()` am echten Kalender belegt. Kein Teilnahme-Knopf des Kalenders |
| 12:17:13 | „Mitglied eintragen“ | leerer Dialog, weil kein berechtigter Charakter verknüpft ist → 0.3.1 |
| 12:18:30 | Anmeldung von `Raidtest_Mitglied` auf „Nicht dabei“ | HTTP 200, aus dem Roster entfernt; Teilnehmerliste des Kalenders unverändert; 0 Skriptfehler |

Die Ablehnung für ein einfaches Mitglied und das Eintragen mit Charakter und Rolle folgten mit 0.3.1.

## Versionshinweise 0.3.0 (2026-12-26)

Etappe 6 des Umsetzungsplans (`docs/guild-plugins-open-items.md` O10), freigegeben am 2026-12-26 („Ja, Roster 0.22.0 auf der
Zielseite installieren, Etappe 6 freigegeben“).

- **Anmeldeschluss gilt auf dem Server (P1, F6).** Bisher sperrte ihn nur der Kalender für Zu- und Absagen; Rolle und
  Charakter ließen sich über den eigenen Endpunkt weiter ändern.
- **Raidleitung ändert und ergänzt Anmeldungen, jederzeit** (F6; s. „Raidleitung“). Neue Aktion
  `LootAndOrderRaidSignupEditAction`, neue Spalte `isOverride`.
- **Ein Charakter zählt einmal (K14):** Nach einem Besitzerwechsel zählt er nur für den jetzigen Besitzer, auch bei den Buffs.
- **Höchstens ein Main Tank (K15):** 0.2.1 las beim Speichern das alte Kennzeichen und schrieb es danach zurück. Wurde
  dazwischen ein anderer Main Tank gesetzt, gab es zwei. Jetzt entscheidet die Datenbank in einer Anweisung. Beim Setzen
  sind die Anmeldungen des Termins gesperrt, damit niemand ein Kennzeichen erhält, der gerade die Rolle wechselt.
- **Meldung mit „Erneut versuchen“ (K16),** wenn die Rolle nicht gespeichert wurde.
- **Barrierefreiheit (K19):** Fehler stehen am Feld (`aria-invalid`, `aria-describedby`) und erhalten den Fokus; nach einer
  Aktion im Roster kehrt der Fokus zum Eintrag zurück; Abzeichen RL, MT, OT und die Quelle der Buffs sind ausgeschrieben für
  Screenreader; „Raidleiter entfernen“ ist ein echter Knopf.
- **Verborgene Termine (K17)** beantworten Endpunkte und Dialog wie nicht vorhandene.
- **Deinstallation ohne Fehlerseiten (K18):** Statt über ein Core-Objekt erhalten die Templates den Handler über einen
  Event-Listener. Fehlt während der Deinstallation ein Teil, bleibt nur die Raid-Anzeige leer; der Fehler steht im Protokoll.
- Voraussetzung unverändert Roster 0.20.0. Update über `fromversion="0.*"`; vorhandene Anmeldungen bleiben.
- Paket 50 446 Byte, SHA-256 `149ac1a26b97a0d529e636b99eafafd7be562747120f8a12adff9bbf2bfb927e`.

### Tests 0.3.0 (lokal und am echten Kalender, 2026-12-26)

**Echter Kalender (Testinstanz, eigener Testtermin, Termin-Datum 11, Anmeldeschluss 11:17 UTC):**

| Anfrage an den Kalender | vor dem Anmeldeschluss | danach |
|---|---|---|
| Formular öffnen (Administrator) | 200 | 403 |
| eigene Entscheidung (Administrator) | 200 | 403 |
| Entscheidung für ein anderes Mitglied (`username`) | 200 | 403 |

Termine ohne eigene Frist zeigen den Beginn als Anmeldeschluss. Der Kalender-Ersatz bildet das jetzt nach.

**Lokal** (Core 6.2.9, Kalender-Ersatz):

| Prüfung | Ergebnis |
|---|---|
| Build | `raid-roster-test` 90/90, XSD, SCSS, Phrasen- und Template-Prüfungen grün |
| `signup-store-test.php` | 22/22; fünf Prozesse schreiben 4 s gleichzeitig, dabei nie zwei Main Tanks |
| `leadership-local.cjs` | 39/39 im Browser, darunter Bedienung nur mit der Tastatur und axe-core (WCAG 2.2 A/AA) an Feldern, Meldung, Dialog und Roster ohne Verstoß; viermal hintereinander gleich |
| `e2e-local.cjs`, `cleanup-local.php` | alle bestanden |
| Sichtprüfung | Roster und Dialog deutsch und englisch, 1280 px und 390 px, keine Überbreite |

Abrufe während des Vorgangs (`tests/install-window.sh`: Startseite, Terminseite mit Raid-Roster, Mitgliederliste):

| Vorgang | 0.2.1 | 0.3.0 |
|---|---|---|
| Deinstallation | 32 Fehler (HTTP 500) bei 447 Abrufen | 0 bei 471 |
| Installation | – | 0 bei 621 |
| Update 0.2.1 → 0.3.0 | – | 0 bei 459 |

**Gegenproben** (Code gezielt beschädigt, Test muss rot werden): Speichern wie in 0.2.1 → zwei Main Tanks; ohne Sperre →
Kennzeichen bei einem Heiler; ohne Besitzerprüfung → Charakter zählt doppelt; ohne Zeitvergleich, ohne Fristprüfung, ohne
Leserecht, ohne Recht des Raidleiters, ohne Rechteprüfung im Dialog → je rot.

**Beim Testen gefunden:** Die erste Fassung des Tests auf zwei Main Tanks blieb auch ohne Sperre grün; ergänzt um den
Rollenwechsel während des Setzens. Der Core schließt offene Menüs beim Scrollen; der Test wartet das ab.

## 0.2.1 auf der Zielseite (2026-12-18)

Freigabe des Inhabers (2026-12-18, wörtlich): „Ja“ auf die Frage „Soll ich Roster 0.20.0 und danach Raids 0.2.1 auf
der Zielseite installieren?“. Vorher Roster 0.20.0 installiert (`docs/roster-package.md`, „0.20.0 auf der
Zielseite“). Konto `lao_bot`, `LO_POST_GAP_MS=20000`, Wartungsmodus unberührt.

- **Vorher:** Laut Paketliste stand auf der Zielseite Raid-Anmeldung **0.2.0** (Paket 17). So stand es dort schon am
  2026-12-17 (`docs/roster-package.md`, „0.19.0 auf der Zielseite“). Dieses Dokument nannte 0.2.0 bis hierher „nicht
  auf der Zielseite“. Wer 0.2.0 wann installiert hat, ist im Repository nicht festgehalten.
- **Update 0.2.0 → 0.2.1 (08:39:03–08:41:14 UTC):** `releases/raids/0.2.1/` (`sha256sum -c` OK, SHA-256
  `1ba9c5b4…dcd8`, = lokal und auf der Testinstanz getestet); `step=success`, alle POST HTTP 200, Paketliste 0.2.1
  (Paket 17), keine Seitenfehler.
- **Nachkontrolle, nur lesend (08:43 UTC, als `lao_bot`, jede Anfrage außer GET/HEAD gesperrt, 0 abgefangen):**
  Kalender und „Kommende Termine“ HTTP 200, 0 Termine, 0 Skriptfehler. Ohne Termin gibt es keine Raid-Aufstellung;
  das Symbol in der Aufstellung ist auf der Zielseite deshalb noch nicht gesehen (auf der Testinstanz an Termin 7
  geprüft).

## 0.2.1 auf der Testinstanz (2026-12-18)

Freigabe des Inhabers (2026-12-18, wörtlich): „Ja“ auf die Frage „Soll ich Roster 0.20.0 und danach Raids 0.2.1 auf
der Testinstanz installieren?“. Vorher Roster 0.20.0 installiert (`docs/roster-package.md`, „0.20.0 auf der
Testinstanz“).

- **Update 0.2.0 → 0.2.1 (07:02:52–07:05:03 UTC):**
  - lokal gebautes Archiv (41 616 Byte, SHA-256 `1ba9c5b4…dcd8`), byte-gleich mit dem CI-Build des Commits `16549b8`;
  - Testkonto `claude_test`, POST-Abstand 20 s; `step=success`, Paketliste 0.2.1 (Paket 21), keine Seitenfehler,
    keine POST-Antwort 403 oder 5xx.
- **Nachkontrolle, nur lesend (außer der Anmeldung), 07:09 UTC:** als `claude_test` die 4 Termine der Kalender-Übersicht
  (6–9, alle Testraids) mit Raid-Aufstellung (5, 5, 3 und 3 Einträge).
  - Nur Termin 7 hat eine Anmeldung mit Charakter: „Knochen Werner · Paladin · Vergeltung“ mit Symbol `spec-184`,
    geladen in 56 × 56 px. Die übrigen Einträge haben keinen Charakter und deshalb weder Spezialisierung noch Symbol.
  - Keine Skriptfehler auf den Terminseiten. Der eine gemeldete 404 stammt von meiner eigenen Probe-URL
    `calendar/index.php?event-list/` (gibt es nicht), nicht von einer Terminseite.
- **Nicht geprüft:** Raid-Aufstellung mit mehreren Spezialisierungen (keine weiteren Anmeldungen mit Charakter
  vorhanden), Mobilansicht der Terminseiten auf der Testinstanz (lokal geprüft, s. „Tests 0.2.1“).

## Versionshinweise 0.2.1 (2026-12-18)

Auftrag des Inhabers (2026-12-18): Symbole der Spezialisierungen aus der API „überall dort wo die Spezialisierung heute
schon als Text steht“. Im Raid-Paket ist das die Charakterzeile eines Eintrags in der Raid-Aufstellung („Name · Klasse ·
Spezialisierung“).

- Vor dem Namen der Spezialisierung steht ihr Symbol (20 px, `alt` leer, Name als `title`). Es kommt aus dem Roster-Paket
  (`ArmoryView::specializationIconUrl()`, Template `__lootAndOrderGameIcons`). Das Roster holt die Symbole beim
  Gildenabgleich und liefert sie vom eigenen Server aus (`docs/roster-package.md`, „Versionshinweise 0.20.0“). Solange
  kein Symbol gespeichert ist, steht der Name wie bisher allein.
- Das Symbol steht direkt im Fließtext, nicht in einer `inline-flex`-Hülle. Mit Hülle saß der Name einige Pixel höher
  als „Name · Klasse ·“ (beim Testen gesehen). Jetzt ist die Grundlinie gleich (gemessen).
- Nicht in der Auswahl der Spezialisierung im Anmeldedialog: Ein natives `<option>` kann kein Bild enthalten.
- `RaidRosterEntry` hat das neue Feld `specializationIconUrl` (optional, null).
- **Voraussetzung Roster 0.20.0** (vorher 0.17.1).
- Keine Änderung an Datenbank, Phrasen, Endpunkten und Rechten. Update von 0.2.0 über `fromversion="0.*"`.
- Paket (lokaler Build, zweimal byte-gleich) 41 616 Byte, SHA-256
  `1ba9c5b44798a491904d022c8732572bd92bfb86e3f27d2956020c53bb3ddcd8` (= lokal installiert und getestet).

### Tests 0.2.1 (lokal, 2026-12-18)

Lokale WSC 6.2.9 mit Kalender-Ersatz (`tests/raids/stub-calendar/`). Roster 0.19.0 → 0.20.0, danach Raid-Paket 0.2.0
aus `releases/` (Prüfsumme OK) → 0.2.1: je `step=success`, 0 Seitenfehler. Die Zahlen stammen aus dem letzten
Durchlauf mit den finalen Archiven.

| Prüfung | Ergebnis |
|---|---|
| Build | `raid-roster-test` 77/77, XSD, SCSS, Phrasen- und Template-Prüfungen grün |
| `e2e-local.cjs` | **87/87** (wie 0.2.0) |
| `cleanup-local.php` | 8/8 |
| Raid-Aufstellung (Playwright, 1440 px und iPhone 13; Loot-&-Order-Stil 1.0.6) | „Testdruide · Druide · Wiederherstellung“ mit `spec-573`, „Testkaempfer · Krieger · Waffen“ mit `spec-26`; beide vom eigenen Server geladen (56 × 56), Grundlinie der Textteile gleich, keine Skriptfehler, keine fehlgeschlagenen Anfragen, keine Überbreite. Bildschirmfoto angesehen |

Beim Testen gefunden: `seed-local.php` übernimmt Charaktere mit denselben Blizzard-IDs aus
`scripts/testenv/seed-character-recipes.php`, ohne deren Klasse zu ändern; mit beiden Seeds schlugen 6 Prüfungen fehl.
Ohne die Roster-Testcharaktere: 87/87. Kein Fehler im Paket.

Nicht geprüft: echter Kalender (nur Ersatz), Testinstanz und Zielseite, englische Darstellung.

## Versionshinweise 0.2.0 (2026-12-14)

Setzt E19–E26 aus `docs/raids-0.2.0-plan.md` um. Freigabe des Inhabers: „Freigegeben wie empfohlen.“ Auftrag:
„… es können sich für einen raid nur Charaktere der maximalstufe 60 anmelden“.

- **Mindeststufe je Vorlage (E19):** neue Spalte `minLevel` in `wcf1_lootandorder_raid` (Vorgabe 60), Feld im ACP-Formular
  (1–255), Spalte in der Liste. Neue Installation: vorbelegt mit der Roster-Option „Höchststufe“.
- **Berechtigung (E20):** Dialog nur mit eigenen Gildencharakteren ab Mindeststufe, Charakter Pflicht bei „ja“ und
  „vielleicht“, ohne berechtigten Charakter nur „nein“ (Prüfung am Kalender-Ereignis `validate`). Die Option „Ohne
  Charakter“ entfällt.
  - Endpunkt `…/signup`: lehnt `characterID` 0, fremde und nicht berechtigte Charaktere ab (HTTP 400).
  - Endpunkt `…/marks`: lehnt Kennzeichen für Zusagen ohne berechtigten Charakter ab (HTTP 400); Entfernen bleibt
    möglich.
  - Roster: Gruppe „Nicht berechtigt“ statt „Zusage ohne Rolle“, Warnung `ineligible` statt `noRole`, Abzeichen „nicht
    berechtigt“ bei „vielleicht“.
  - **Serverseitige Sperre der Kalender-Teilnahme (Punkt 5):** neuer Event-Listener
    `LootAndOrderRaidParticipationListener` (`eventListener.xml`: `wcf\action\AJAXProxyAction`, Ereignis `execute`,
    Umgebung `user`). Er greift nur bei `className` = `calendar\data\event\date\EventDateAction`, `actionName` =
    `save`, Entscheidung „ja“ oder „vielleicht“ und leerem `username` (Anmeldung für sich selbst). Gehört der Termin zu
    einem Raid und hat der Benutzer keinen eigenen Gildencharakter ab Mindeststufe, bricht er mit
    `NamedUserException` ab; WoltLab antwortet dann mit HTTP 400 und der Meldung „Ohne Gildencharakter ab Stufe … ist
    nur „Nein“ möglich.“. Die Anfrage-Form (Ajax-Proxy, Klasse, Aktion, Parameter) ist auf der Testinstanz
    beobachtet (s. „0.2.0 auf der Testinstanz“), nicht aus Kalender-Quelltext übernommen.
  - Grenzen der Sperre: Sie prüft nur, ob der Benutzer überhaupt einen berechtigten Charakter hat, nicht welchen er im
    Dialog gewählt hat (das prüft der Endpunkt `…/signup`). Anmeldungen für andere Benutzer (`username` gesetzt, E6)
    sperrt sie nicht. Ändert der Kalender Klasse, Aktion oder Parameter, greift sie nicht mehr; das Roster zeigt solche
    Zusagen weiter unter „Nicht berechtigt“.
  - Kalender-Ersatz für die lokalen Tests: speichert die Teilnahme jetzt über den Ajax-Proxy mit derselben Klasse und
    Aktion wie der Kalender (`stub-calendar/files/lib/stubcalendar/data/event/date/EventDateAction.class.php`); die
    eigene Aktion `SaveParticipation` entfällt.
- **Buffs und Werkzeuge (E21–E25):** neue Klasse `RaidBuffs` (feste Tabelle, Zählung, Zustände), Chips im Roster,
  Hinweise im Dialog, Stile in `lootAndOrderRaid.scss`.
- **Aufräumen (E26):** Cronjob `LootAndOrderRaidCleanupCronjob` mit `RaidCleanup`; neue PIP-Anweisung `cronjob` bei
  Installation und Update.
- **Sprachvariablen:** 102 je Sprache (vorher 71). Entfernt: `…signup.character.none`, `…roster.noRole`,
  `…roster.warning.noRole`. Geändert: `…signup.noCharacter` (Text mit Mindeststufe).
- Update von 0.1.x über `fromversion="0.*"`; die Datenbank-PIP ergänzt die Spalte.
- Paket (lokaler Build mit Listener) 41 333 Byte, SHA-256
  `6fdd7a231b4b3bba3e3b6fe64005697ea31db347a5ba1f2d49564808b71d7d70`.
  Das endgültige Archiv erzeugt GitHub Actions; es kann wegen des Datums im Paket abweichen.

## Tests 0.2.0 (lokal, 2026-12-14)

Umgebung wie bei 0.1.x: lokale WSC 6.2.9 mit Kalender-Ersatz (`tests/raids/stub-calendar/`), Roster 0.17.1.

- **Build:** `scripts/build-raids.sh` ok. XML gültig (neu: `cronjob.xml` gegen `cronjob.xsd`), 102 Sprachvariablen in
  beiden Sprachen, SCSS kompiliert.
- **Logiktest** `tests/raids/raid-roster-test.php`: 77/77 (vorher 46). Neu: Berechtigung nach Gilde und Stufe,
  nicht berechtigte Zusagen ohne Rollenplatz und ohne Main Tank, Buff-Zuordnung je Klasse und Spezialisierung
  („unklar“ ohne Spezialisierung, „A oder B“), Zählung.
- **Update vom veröffentlichten 0.1.2** (`releases/raids/0.1.2/`, `sha256sum -c` OK) auf 0.2.0 über das ACP:
  Version 0.2.0, 0 Seitenfehler; `minLevel` 60 bei allen 3 Vorlagen; 2 vorhandene Anmeldungen und die
  Kategorie-Zuordnung erhalten; Cronjob angelegt.
- **Neuinstallation** 0.2.0 nach Deinstallation: `step=success`, 0 Seitenfehler, 3 Vorlagen mit `minLevel` 60.
- **Cronjob** `tests/raids/cleanup-local.php` (neu): 8/8. Ein angelegtes verwaistes Termin-Datum wird gelöscht
  (Anmeldung und Raidleiter), die Zeilen des vorhandenen Termins bleiben, zweiter Lauf löscht nichts.
- **`e2e-local.cjs`: 87/87 bestanden** (vorher 63; 85/85 vor dem Listener). Testdaten (`seed-local.php`, alle erfunden): neu ein Konto mit
  Gildencharakter der Stufe 58 und Charakter der Stufe 60 außerhalb der Gilde, ein Konto mit Zusage „ja“ und
  Krieger außerhalb der Gilde. Neu geprüft unter anderem:
  - ACP: Mindeststufe 60 in Liste, Formular und neuer Vorlage;
  - Roster: Gruppe „Nicht berechtigt“, Warnung, Abzeichen bei „vielleicht“, keine Kennzeichen-Menüs für nicht
    Berechtigte; Belegung zählt die nicht berechtigte Zusage mit (3/10), die Rollen nicht;
  - Buffs: 14 Chips; „Verbessertes Mal der Wildnis: abgedeckt durch 1“; Battle Shout „fehlt“, obwohl der nicht
    berechtigte Krieger zugesagt hat, nach Anmeldung des berechtigten Kriegers „abgedeckt“; Community-Einträge
    gestrichelt, Blizzard-Einträge durchgezogen;
  - Dialog: keine Option „ohne Charakter“; „Dein Charakter bringt: Battle Shout“ (Krieger), „Göttlicher Wille · Power
    Word: Fortitude“ (Priester); „Im Raid fehlt noch“ ohne Mal der Wildnis;
  - ohne berechtigten Charakter: Hinweis mit „Stufe 60“, keine Auswahl, „vielleicht“ blockiert, „nein“ gespeichert;
  - Server: „ja“ ohne Charakter, Gildencharakter unter Stufe 60, Charakter außerhalb der Gilde, Raidleiter für nicht
    Berechtigte: je HTTP 400;
  - Kalender-Teilnahme ohne berechtigten Charakter direkt über den Ajax-Proxy („vielleicht“, am Skript vorbei):
    HTTP 400 mit „Stufe 60“ in der Meldung, gespeicherte Entscheidung danach unverändert;
  - genau die erwarteten 10 Ablehnungen (8× 400, 2× 403), keine weiteren JS-Fehler.
- **Nach Einbau des Listeners erneut:** Kalender-Ersatz neu installiert, veröffentlichtes 0.1.2 installiert und auf
  0.2.0 aktualisiert: Erfolg, 0 Seitenfehler, 2 Anmeldungen und Kategorie-Zuordnung erhalten, Listener registriert.
  Logiktest 77/77, Cronjob-Test 8/8, e2e 87/87, Lint ok.
- **Darstellung:** Desktop (1440 px) und iPhone 13 ohne waagerechten Überlauf, 0 JS-Fehler; Roster 898 px bzw. 1490 px
  hoch (mit Chips). Screenshot angesehen; dabei gefunden und behoben: `.htmlContent` gab jedem Chip 5 px Rand oben und
  unten (gemessen), jetzt 0; im Dialog trennt „·“ die Einträge, weil einzelne Namen Kommas enthalten.

## 0.2.0 auf der Testinstanz (2026-12-14)

Freigaben des Inhabers: Update auf der Testinstanz installieren und mit `claude_test` prüfen; lesend prüfen, wie der
Kalender die Teilnahme speichert. Alle Schreibanfragen mit mindestens 20 s Abstand. Geprüft nur an Termin 6.

- **Lesende Prüfung der Teilnahme (vor dem Listener):** Den Speichern-Aufruf des Teilnahme-Dialogs abgefangen und
  abgebrochen, nichts gespeichert. Befund: `POST index.php?ajax-proxy/&t=…` mit `className`
  `calendar\data\event\date\EventDateAction`, `actionName` `save`, `objectIDs[0]` = Termin-Datum, Parameter
  `companions`, `decision`, `invitedUsernames`, `message`, `username` (leer = für sich selbst). Das Formular lädt der
  Kalender mit `actionName` `getParticipationForm`. Darauf beruht der Listener.
- **Update 0.1.2 → 0.2.0** über das ACP (Archiv mit SHA-256 `6fdd7a23…7d70`): `step=success`, Version 0.2.0,
  0 Seitenfehler.
- **Lesende Prüfung nach dem Update:**
  - ACP: Spalte „Mindeststufe“, alle 3 Vorlagen mit 60; Cronjob gelistet (1).
  - Roster Termin 6: 14 Chips, alle „fehlt“; Rahmen durchgezogen und gestrichelt; Chip-Rand 0 px. Die 2 vorhandenen
    Zusagen stehen jetzt unter „Nicht berechtigt“ (Tank, Heiler, Schaden je 0), 1 Warnung `ineligible`, Belegung 2/10.
  - Dialog für `claude_test`: kein berechtigter Charakter, Hinweis mit „Stufe 60“, keine Charakter-Auswahl.
  - Desktop und iPhone 13 ohne waagerechten Überlauf, 0 JS-Fehler.
- **Sperre im Browser:** „vielleicht“ im Dialog: Meldung „Ohne Gildencharakter ab Stufe 60 ist nur „Nein“ möglich.“,
  Dialog bleibt offen, keine Anfrage an den Server.
- **Sperre auf dem Server:** „vielleicht“ direkt über den Ajax-Proxy (am Skript vorbei), 4 Läufe (der erste mit
  falscher URL, 404). Antwort jeweils **HTTP 403 vom Webserver** („You don't have permission …“ mit dem Zusatz, beim
  Ausliefern der Fehlerseite sei ein 400 aufgetreten), nicht die JSON-Antwort von WoltLab. Gespeicherte Entscheidung
  vorher und nachher in allen Läufen „ja“, also nicht überschrieben.
- **Gegenproben:** Ein nicht vorhandenes Termin-Datum und eine unbekannte Klasse, auf die WoltLab mit HTTP 400
  antwortet, liefern dieselbe 403-Seite; `getParticipationForm` liefert 200. Folgerung: Der Webserver der Testinstanz
  ersetzt Fehlerantworten (400) des Ajax-Proxys durch eine eigene 403-Seite. Das betrifft auch Fehlermeldungen des
  Kalenders selbst. Benutzer sähen bei einer Sperre durch den Listener deshalb eine allgemeine Fehlerseite statt der
  Meldung; im normalen Ablauf sperrt aber schon das Skript im Dialog.
- **Nicht sicher belegt:** Dass der Listener (und nicht eine vorgelagerte Sperre des Webservers) die Speicherung
  verhindert hat. Ein Gegenbeweis bräuchte eine erfolgreiche Schreibprobe (z. B. „nein“), die die Zusage von
  `claude_test` auf „nein“ setzt; ohne berechtigten Charakter lässt sie sich mit 0.2.0 nicht wieder auf „ja“
  zurückstellen. Nicht gemacht. Lokal ist die Sperre mit HTTP 400 und Meldung belegt (e2e). Dafür, dass der Listener
  sperrt, spricht: Mit 0.1.0 hat derselbe Webserver dieselbe Anfrage (Ajax-Proxy, `EventDateAction`, `save`) von
  `claude_test` mit „ja“ und mit „vielleicht“ durchgelassen und gespeichert (s. „0.1.0 auf der Testinstanz“). Woher die
  403-Seite genau kommt (Webserver-Regel für Fehlerantworten oder vorgeschaltete Sperre), ist nicht geklärt.
- **Nicht geprüft:** Anmeldung mit berechtigtem Charakter (kein Testkonto hat einen Gildencharakter ab Stufe 60; laut
  Inhaber gibt es am 2026-12-14 noch keinen Charakter der Stufe 60), „nein“ ohne berechtigten Charakter, Lauf des
  Cronjobs.

## Versionshinweise 0.1.2 (2026-12-14)

Setzt den Befund des Massentests um (s. „Massentest auf der Testinstanz“). Freigabe des Inhabers: „Ja“ auf die Frage,
die freien Plätze im Roster in einer neuen Version je Rolle zu einer Zeile zusammenzufassen.

- **Offene Plätze in einer Zeile:** Statt einer Zeile „offen“ je freiem Platz zeigt jede Rollengruppe höchstens eine
  Zeile, z. B. „27 Plätze offen“ oder „1 Platz offen“. Englisch: „27 slots open“, „1 slot open“.
  - Ist eine Rolle voll oder überbelegt, entfällt die Zeile.
  - Bei einem leeren 40er-Raid stehen damit 3 statt 40 Zeilen im Roster.
- Geändert:
  - Template `__lootAndOrderRaidRoster`;
  - Sprachvariable `wcf.lootandorder.raid.roster.open` (jetzt mit Anzahl);
  - `RaidRosterGroup::getOpenSlots()` entfernt, nicht mehr verwendet.
- Keine Änderung an Datenbank, Rechten oder Skript. Update von 0.1.0 und 0.1.1 über `fromversion="0.*"`.
- Paket (lokaler Build) 31 615 Byte, SHA-256 `742c7c0834b59cf9202ffe4cb6f86ec1c56cb85d061457cd9b1fd93711aba67d`.

## Tests 0.1.2 (lokal, 2026-12-14)

- **Build:** `scripts/build-raids.sh` ok.
  - XML gültig, Logiktest 46/46.
  - 71 Sprachvariablen in beiden Sprachen.
  - SCSS kompiliert.
- **Update 0.1.1 → 0.1.2** über das ACP: `step=success`, 0 Seitenfehler.
- **`e2e-local.cjs`: 63/63 bestanden.** Zwei Prüfungen sind neu: Je Rollengruppe steht genau eine Zeile „N Plätze
  offen“ (N = Soll − Zusagen) oder keine, wenn die Rolle voll ist.
  - Vor der Anmeldung: Tank „2 Plätze offen“, Heiler „1 Platz offen“, Schaden „6 Plätze offen“.
  - Nach der Anmeldung als Tank: Tank „1 Platz offen“.
- **Darstellung:** auf Desktop (1440 px) und iPhone 13 kein waagerechter Überlauf, 0 JS-Fehler.

## 0.1.2 auf der Testinstanz (2026-12-14)

Freigabe des Inhabers: „Ja“ auf die Frage, 0.1.2 als Update zu installieren und das Roster an Termin 6 zu prüfen.
Konto `claude_test`, Schreibanfragen im Abstand von 20 s.

- **Update:** 0.1.1 → 0.1.2 mit `install-package.cjs` (SHA-256 `742c7c08…a67d`), Paket 21, `step=success`,
  0 Seitenfehler.
- **Prüfung an Termin-Datum 6** (Tiefengrabhügel, 2/2/6), nur lesend: Schreibanfragen im Browser gesperrt, 0 versucht.

| Prüfung | Desktop (1440 px) | iPhone 13 |
|---|---|---|
| Zeilen „offen“ je Rolle | Tank 1/2: „1 Platz offen“; Heiler 0/2: „2 Plätze offen“; Schaden 1/6: „5 Plätze offen“ | gleich |
| waagerechter Überlauf | 0 px | 0 px |
| Höhe des Rosters | 269 px | 598 px |
| JS-Fehler | 0 | 0 |

- Screenshot (Desktop) angesehen: Horde-Stil, gestrichelte Zeilen „offen“ unter den Einträgen, Abzeichen MT und RL
  unverändert. Im Bild stehen nur die Testkonten `claude_test` und `Raidtest_Mitglied`.
- Termin 7 wurde nicht geprüft, weil dort die Anmeldung eines echten Benutzers steht.

## Versionshinweise 0.1.1 (2026-12-14)

Behebt zwei Fehler, die erst mit dem echten Kalender auf der Testinstanz sichtbar wurden (s. „0.1.0 auf der
Testinstanz“):

- **Roster-Listen eingerückt:** Im Kalender steht `afterMessageText` innerhalb von `div.section.htmlContent`. Dessen
  Regeln für Text (`style/layout/global.scss` des Core: `ul` mit Rand 1em 0 1em 40px und Aufzählungszeichen, `h1`–`h6`
  mit Rand 1.5em 0 1em, `p` mit Rand 1em 0) galten auch im Roster. Das Paket setzt sie innerhalb von
  `.lootAndOrderRaidRoster` zurück.
- **Anmeldung doppelt gesendet:** Der Zeitgeber (1 s) und der `MutationObserver` konnten beide eine Anfrage auslösen,
  wenn das Speichern des Kalenders länger als 1 s dauert. Folgen hatte das keine (dieselben Daten zweimal
  gespeichert), es war aber unnötig. Jetzt läuft höchstens eine Anfrage; ihre Antwort entscheidet über eine
  Wiederholung, und eine inzwischen neu abgeschickte Auswahl wird danach gesendet.
- Keine Änderung an Datenbank, Sprachvariablen oder Rechten. Update von 0.1.0 über `fromversion="0.*"`.
- Paket (lokaler Build) 31 647 Byte, SHA-256 `6ff13827cce27b61120990d2458e697c94e9404b5eaf4c0f09c478105240fa85`.

## Tests 0.1.1 (lokal, 2026-12-14)

- Der Kalender-Ersatz bildet jetzt auch die Umgebung des Rosters nach (`div.section.htmlContent`, wie auf der
  Testinstanz gesehen).
- `tests/raids/e2e-local.cjs` hat drei neue Prüfungen:
  - Roster ohne Listeneinzug innerhalb von `.htmlContent`, Kurzfassung in `dl.dataList`;
  - genau eine Anmelde-Anfrage je Speichern;
  - dasselbe bei langsamem Kalender: Der Test verzögert die Antwort des Kalenders um 1,5 s und die eigene um 3 s.
- **Gegenprobe mit 0.1.0:** 59 bestanden, genau 2 fehlgeschlagen, nämlich Listeneinzug (`margin-left` 40px, `disc`)
  und langsamer Kalender (2 Anfragen). Beide Befunde der Testinstanz sind damit lokal nachgestellt.
- **Update 0.1.0 → 0.1.1** über das ACP: `step=success`, 0 Seitenfehler; 3 Vorlagen und die Kategorie-Zuordnung
  bleiben erhalten; der Stil wird neu kompiliert.
- Danach `e2e-local.cjs`: 61/61 bestanden.
- Testdaten: `seed-local.php` setzt jetzt `lastUpdate` der Testcharaktere. Sonst löscht sie der Roster-Cronjob nach
  der 30-Tage-Regel (`CharacterStore::deleteExpired`). Das trat nach einem Neustart des Containers auf und ist ein
  Fehler der Testdaten, nicht des Pakets.

## 0.1.1 auf der Testinstanz (2026-12-14)

Freigabe des Inhabers: „Ja“ (auf die Frage, das Update auf 0.1.1 zu installieren und den Ablauf am vorhandenen
Testtermin erneut zu prüfen). Konto `claude_test`, Schreibanfragen im Abstand von 20 s.

- **Update:** 0.1.0 → 0.1.1 (SHA-256 `6ff13827…fa85`) mit `install-package.cjs`, Paket 21, `step=success`,
  0 Seitenfehler.
- **Ablauf am Termin-Datum 6:** derselbe wie bei 0.1.0 und zusätzlich die beiden Fehler, 23/23 bestanden.
  - Roster-Listen in `.htmlContent` ohne Einzug (`margin-left` 0px, `list-style` none); Gruppentitel ohne Textrand.
  - Je Speichern genau eine Anmelde-Anfrage, bei Zusage, „vielleicht“ und Absage. Nach jeder Antwort wartet der Test
    25 s, länger als der Abstand von 20 s, in dem eine zweite Anfrage käme. Protokoll: 3× `signup` bei 3 Speichervorgängen.
  - Alle übrigen Prüfungen wie bei 0.1.0 bestanden; keine JS-Fehler.
- **Darstellung (Screenshot mit gesetzten Kennzeichen):** Das Roster steht bündig zwischen Termintext und
  Teilnehmerliste; die Abzeichen RL und MT erscheinen im Horde-Stil.
- **Stand danach:** `claude_test` hat abgesagt, es ist kein Raidleiter gesetzt.

### Zweites Testkonto (2026-12-14)

Freigabe des Inhabers: „Freigabe dafür“ (auf den Vorschlag, die offenen Punkte mit einem zweiten Testkonto zu
prüfen). Angelegt im ACP: Konto `Raidtest_Mitglied`, nur Standardgruppen, also ohne Gruppenrecht „Kann Raid-Roster
verwalten“. Das Passwort ist zufällig und steht nur im Arbeitsverzeichnis der Sitzung. Schreibanfragen beider Konten
liefen über eine gemeinsame Drossel mit 20 s Abstand.

| Prüfung | Ergebnis |
|---|---|
| Mitglied, Termin mit nicht öffentlicher Teilnehmerliste | Kalender zeigt dem Mitglied keine Teilnehmerliste, auch nach eigener Zusage; das Paket folgerichtig auch kein Roster und keine Kurzfassung |
| Mitglied im Dialog | Raid-Felder vorhanden, kein Feld für andere Benutzer (kein `canAddParticipant`), Begleiter ausgeblendet; Zusage als Schaden gespeichert, 1 Anfrage |
| Mitglied ohne Recht | Raidleiter setzen über die Schnittstelle: 403 |
| Verwalter (`claude_test`) | sieht das Mitglied unter Schaden; setzt es als Raidleiter |
| Raidleiter ohne Gruppenrecht, Teilnehmerliste öffentlich (am Testtermin umgestellt) | sieht Roster und RL-Abzeichen; am Tank die Aktionen Main Tank und Off Tank, keine Raidleiter-Aktion; setzt Main Tank (200); Raidleiter setzen über die Schnittstelle: 403; am eigenen Eintrag (Schaden) keine Aktionen |
| Ersteller ohne Gruppenrecht (`canEdit()` allein) | Mitglied legt einen eigenen Termin in „Raids“ an (Termin-Datum 7): Roster erscheint; am eigenen Eintrag Raidleiter, Main Tank, Off Tank; setzt sich als Raidleiter (200) |
| Browser | keine JS-Fehler außer den beabsichtigten 403 |

Eine Prüfung im Skript schlug zunächst fehl, weil der Test einen Fehler hatte, nicht das Paket: Nach dem Anlegen
eines Termins bleibt die Adresse `event-add/`, und das Neuladen öffnete das leere Formular. Auf der Terminseite selbst
wurde nachgeprüft.

**Befund für die Planung:** Bei einem Termin mit „Öffentliche Teilnehmerliste: Nein“ sehen nur Ersteller und
Berechtigte das Roster. Ein Raidleiter ohne weitere Rechte kann dann keine Tank-Kennzeichen setzen, weil Anzeige und
Schnittstelle der Sichtbarkeit der Teilnehmerliste folgen (Plan §2). Für Raid-Termine heißt das: „Öffentliche
Teilnehmerliste“ auf Ja stellen. **Entscheidung E18 (2026-12-14):** „Ja immer mit öffentlicher Teilnehmerliste“.
Das Paket bleibt unverändert und folgt weiter der Regel des Kalenders.

**Nicht auf der Testinstanz geprüft:**
- **Anmeldung mit verknüpftem Charakter durch eines der Testkonten:** Dafür hätte das Testkonto einen echten
  Gilden-Charakter gebraucht, also eine Änderung echter Roster-Daten. Lokal ist der Weg geprüft. Auf der Testinstanz
  hat sich später ein anderer Benutzer mit Charakter angemeldet (s. u.).
- **Viele Teilnehmer:** später mit 45 Testkonten geprüft (s. „Massentest auf der Testinstanz“).

**Kategorien je Raid (2026-12-14):** Freigabe „Ja“ auf die Frage, je Raid eine eigene Kalender-Kategorie anzulegen und
zuzuordnen (E2: Eine Kategorie gehört zu höchstens einer Vorlage, das Paket erkennt den Raid an der Kategorie des
Termins).
- „Raids“ in „Tiefengrabhügel“ umbenannt; Zuordnung und Termine bleiben erhalten.
- „Hyjalgipfel“ und „Onyxias Hort“ neu angelegt und den gleichnamigen Vorlagen zugeordnet.
- Das Termin-Formular bietet die drei Kategorien und „Default Category“ an.
- Termine 6 und 7 werden weiter als „Tiefengrabhügel“ erkannt.
- Eine Zuordnung gilt nur für genau die Kategorie des Termins. Liegen die Raid-Kategorien unter einer gemeinsamen
  übergeordneten Kategorie, wird jede einzeln zugeordnet; die übergeordnete wirkt nicht auf ihre Unterkategorien.

**Anmeldung mit Charakter:** Auf Termin 7 hat sich ein weiterer Benutzer angemeldet, weder `claude_test` noch
`Raidtest_Mitglied`: als Schaden, mit verknüpftem Charakter. Das Roster zeigt Charakter, Klasse und Spezialisierung.
Namen werden hier nicht genannt.

**Testdaten auf der Testinstanz** (Termine und Konto entfernt am 2026-12-26, `docs/development-environment.md` 5d; Kategorien behalten):
- Kalender-Kategorien „Tiefengrabhügel“ (vorher „Raids“), „Hyjalgipfel“ und „Onyxias Hort“, je der gleichnamigen
  Vorlage zugeordnet.
- Termin-Datum 6 von `claude_test`, mit öffentlicher Teilnehmerliste. Dort: `claude_test` Tank und Main Tank,
  `Raidtest_Mitglied` Schaden und Raidleiter.
- Termin-Datum 7 von `Raidtest_Mitglied`: zugesagt als Tank und Raidleiter.
- Konto `Raidtest_Mitglied`.

## Massentest auf der Testinstanz (2026-12-14)

Freigabe des Inhabers: „Ja. Ergebnisse davon als Screenshots und Artefakt festhalten.“ Sie galt für diesen Vorschlag:
- 45 Testkonten anlegen;
- einen Termin in „Onyxias Hort“ (40 Plätze) anlegen;
- alle Konten als Teilnehmer „ja“ eintragen;
- prüfen;
- Konten und Termin danach löschen.

Konto `claude_test`, alle Schreibanfragen im Abstand von mindestens 20 s, Prüfung nur lesend (Schreibanfragen im
Browser gesperrt).

**Ablauf:**
1. 45 Konten `Raidtest_01` bis `Raidtest_45` im ACP angelegt: Standardgruppen, Adressen `raidtest-NN@example.com`,
   Zufallskennwörter ohne Speicherung. Ergebnis: 45 angelegt, 0 Fehler, 15 min.
2. Termin „Massentest Raid-Paket (Test, bitte ignorieren)“ (Termin-Datum 10) angelegt:
   - Kategorie „Onyxias Hort“, Vorlage mit 3 Tank, 10 Heiler, 27 Schaden;
   - Teilnahme aktiv, änderbar, öffentliche Teilnehmerliste (E18).
3. Alle 45 Konten über den Kalender-Dialog eingetragen, Option „anderer Benutzer“, Entscheidung „ja“.
   - 45 eingetragen, 0 Fehler.
   - Der erste Lauf endete nach 41 Einträgen an der 30-Minuten-Grenze für Hintergrundbefehle der Testumgebung. Der
     zweite Lauf übersprang vorhandene Einträge und trug die restlichen 4 ein.
   - Je Eintrag zwei Schreibanfragen: Dialog laden, speichern.

**Ergebnisse:**

| Prüfung | Ergebnis |
|---|---|
| Kalender: Teilnehmer in „Termin-Informationen“, Badge und Einträge der Liste „Zusagen“ | je 45; alle 45 Testkonten in der Liste |
| Roster: Badge | 45/40 |
| Roster: „Zusage ohne Rolle“ | 45 Einträge, alle 45 Testkonten, gleiche Reihenfolge wie die Teilnehmerliste |
| Roster: Warnungen | „5 Personen mehr als Plätze im Raid.“ und „45 Zusagen haben noch keine Rolle.“ |
| Roster: Rollengruppen | 0/3, 0/10, 0/27 mit 3, 10, 27 Zeilen „offen“ |
| Kurzfassung | „Onyxias Hort · 45/40“ |
| Dialog für andere Benutzer (E6) | Raid-Felder ausgeblendet bei allen 8 Stichproben (jeder 5. Eintrag); 0 Anfragen an den Signup-Endpunkt laut Protokoll aller Schreibanfragen |
| Darstellung | kein waagerechter Überlauf auf Desktop (1440 px) und iPhone 13 |
| Browser | 0 JS-Fehler bei der Prüfung und im zweiten Eintragelauf; der erste Lauf endete vor seiner Schlussausgabe |

Insgesamt 17/17 automatische Prüfungen bestanden. Damit ist der offene Punkt `$participantList` für 45 Teilnehmer
geklärt: Der Kalender übergibt alle Teilnehmer, das Roster zählt vollständig.

**Befund (Gestaltung, in 0.1.2 umgesetzt):**
- Jeder offene Platz steht als eigene Zeile im Roster. Bei 40 leeren Plätzen ist das Roster auf dem Desktop
  2054 px und auf dem iPhone 13 3671 px hoch.
- Vorschlag: offene Plätze je Rolle zu einer Zeile („27 offen“) zusammenfassen. Der Inhaber hat ihn freigegeben
  („Ja“); umgesetzt in 0.1.2 (s. „Versionshinweise 0.1.2“).

**Screenshots und Bericht:** Artefakt „Raid-Paket: Massentest mit 45 Zusagen“ (privat, https://claude.ai/artifact/Ap3aQCC1t3RE6wGHtnwjBT).
- Vier Bilder: Roster Desktop und iPhone 13, Teilnehmerliste des Kalenders, „Termin-Informationen“.
- Vor jeder Aufnahme prüfte das Skript, dass alle Benutzernamen im Bildbereich Testkonten sind. Danach wurden die
  Bilder einzeln angesehen.
- Die Bilder liegen nicht im Repository.

**Aufräumen:**
- 45 Konten im ACP einzeln gelöscht, mit exaktem Namensvergleich: 45 gelöscht, 0 Fehler.
- Der Termin kam zuerst in den Papierkorb und wurde dann endgültig gelöscht.
- Gegenprüfung (nur lesend):
  - kein Konto `Raidtest_NN` mehr in der Benutzerliste, `Raidtest_Mitglied` unberührt;
  - Terminseite 10 liefert HTTP 404, Termine 6 und 7 liefern HTTP 200.
- Für Termin-Datum 10 hat das Paket keine Anmeldung gespeichert (0 Signup-Anfragen) und kein Kennzeichen gesetzt.
- Die übrigen Testdaten (s. „Testdaten auf der Testinstanz“) bleiben; ihr Löschen braucht eine eigene Freigabe.

## 0.1.0 auf der Testinstanz (2026-12-14)

Freigabe des Inhabers: „Ja, auf der Testinstanz installieren und testen“. Konto `claude_test`, Schreibanfragen im
Abstand von 20 s (`LO_POST_GAP_MS=20000`).

**Vorher gelesen:** Core 6.2.9, Calendar 6.2.9, Roster 0.17.1 installiert, eine Kalender-Kategorie („Default
Category“).

**Installation:** `install-package.cjs` mit dem Archiv 0.1.0 (SHA-256 `bffeebd8…a52e`) → Paket 21, `step=success`,
0 Seitenfehler.

**Testdaten auf der Testinstanz** (Termine und Konto entfernt am 2026-12-26, `docs/development-environment.md` 5d; Kategorien behalten):
- Kalender-Kategorie „Raids“, der Vorlage „Tiefengrabhügel“ zugeordnet.
- Termin „Testraid Raid-Paket (Test, bitte ignorieren)“ (Termin-Datum 6), 15.12.2026 19:00–22:00, mit
  Teilnehmerliste, Umentscheiden erlaubt, maximal 2 Begleiter. Die 2 Begleiter sind Absicht: Ohne das Paket würde der
  Kalender das Feld anzeigen.
- Kategorie und Termin sind noch vorhanden, für den Test von 0.1.1.

**Ergebnisse mit dem echten Kalender** (21/21 im Browser, Skript im Arbeitsverzeichnis, nicht im Repository):

| Prüfung | Ergebnis |
|---|---|
| Selbstprüfung | Paket aktiv: Die ACP-Seite zeigt keinen Hinweis „Kalender nicht verfügbar“, die Vorlage bietet die Kalender-Kategorien an. Damit sind Klasse, Methoden und Kategorie-Objekttypen bestätigt. |
| Terminseite | Roster unter dem Termintext, Kurzfassung in „Termin-Informationen“ (`dl.plain.dataList`) |
| Dialog | Abschnitt „Raid-Anmeldung“ im Dialog. Begleiter-Feld auch bei „ja“ und maximal 2 Begleitern ausgeblendet. `claude_test` hat keinen verknüpften Charakter, daher Hinweis und Rollenauswahl |
| Prüfung | „ja“ ohne Rolle blockiert (Fehlermeldung, Dialog bleibt offen) |
| Zusage als Tank | gespeichert (`saved:true`); Roster, Kurzfassung (1/10) und Teilnehmerliste des Kalenders ohne Neuladen aktualisiert. Damit ist bestätigt, dass der Kalender `#calendarParticipationContainer` ersetzt. Nach Neuladen: Tank 1/2 |
| Kennzeichen | Raidleiter, Main Tank, Off Tank: jeweils 200, Abzeichen und Kurzfassung stimmen, Main Tank → Off Tank gibt den Main Tank frei |
| Umentscheiden | Dialog mit gespeicherter Rolle vorbelegt; „vielleicht“ als Heiler gespeichert, steht unter „Vielleicht“, Tank 0/2; Off-Tank-Kennzeichen entfällt beim Rollenwechsel; Warnung „Raidleiter hat nicht (mehr) zugesagt“ |
| Absage | Eintrag verschwindet; Raidleiter über den Link in der Warnung entfernt |
| Browser | keine JS-Fehler |

**Gefunden (behoben in 0.1.1):**
- Listen im Roster eingerückt: `margin-left` 40px und `disc`, weil das Roster in `.htmlContent` steht. Der
  Kalender-Ersatz hatte diese Umgebung nicht.
- Jede Anmeldung wurde zweimal gesendet (Protokoll: 2× `signup` je Speichern, beide 200).

**Nicht geprüft:**
- **Rechte:** `$event->canEdit()` allein. `claude_test` ist Administrator und hat zugleich das Gruppenrecht
  „Kann Raid-Roster verwalten“, das Ergebnis trennt die beiden Wege also nicht.
- **Andere Benutzer:** Sicht eines Mitglieds ohne Recht, Anmeldung mit Charakter. Es gibt nur ein Testkonto.
- **Viele Teilnehmer:** ob `$participantList` alle Teilnehmer enthält (seitenweises Laden).

## Versionshinweise 0.1.0 (2026-12-14)

- **Neues Paket** `de.pf90.lootandorder.raids`.
  - Setzt Core 6.2.9, Kalender `com.woltlab.calendar` 6.2.9 und Roster 0.17.1 voraus.
  - 7.0.0 Alpha 1 von Core und Kalender ist ausgeschlossen.
  - Keine Änderung an Core- oder Kalender-Dateien.
- **Datenbank:** 4 Tabellen.

  | Tabelle | Inhalt |
  |---|---|
  | `wcf1_lootandorder_raid` | Vorlage |
  | `wcf1_lootandorder_raid_category` | Kategorie → Vorlage |
  | `wcf1_lootandorder_raid_signup` | Termin-Datum × Benutzer → Charakter, Spezialisierung, Rolle, Tank-Kennzeichen, Entscheidung |
  | `wcf1_lootandorder_raid_date` | Termin-Datum → Raidleiter |

  - Fremdschlüssel nur auf Core- und Roster-Tabellen (Benutzer, Kategorie, Artikel, Charakter), keine auf
    Kalender-Tabellen (Plan §5).
- **Installation (Skript-PIP):** legt die drei Vorlagen nur an, wenn die Tabelle leer ist.
  - Die Namen sind Sprachvariablen `wcf.lootandorder.raid.title.raid<ID>`: Deutsch für Sprachen mit Code `de…`,
    Englisch für alle anderen.
  - Ein Update legt nichts neu an.
- **Gruppenrechte:**
  - `user.lootandorder.canManageRaidRoster` („Kann Raid-Roster verwalten“);
  - `admin.lootandorder.canManageRaids` („Kann Raid-Vorlagen verwalten“);
  - für beide gilt: Standard nein, Administratoren ja.
- **RPC-Endpunkte (API 6.1+):**

  | Methode | Pfad | Zweck |
  |---|---|---|
  | POST | `lootandorder/raids/dates/{id}/signup` | Anmeldung speichern oder löschen |
  | POST | `lootandorder/raids/dates/{id}/marks` | Raidleiter, Main/Off Tank setzen oder entfernen |
  | DELETE | `lootandorder/raids/{id}` | Vorlage löschen |

  - Geprüft werden der Body (strikt), Login, Sichtbarkeit der Teilnehmerliste und Rechte.
  - Die Rolle wird gegen die Rollen des Roster-Pakets geprüft.
  - Der Charakter muss dem Benutzer gehören.
  - Spezialisierung und Rolle werden mit `GameData::normalize` abgeglichen.
- **Templates:**
  - 3 Template-Listener: `eventDateParticipationForm` / `eventDateParticipation`, `event` / `afterMessageText`,
    `event` / `eventData`.
  - Ein gemeinsames Skript, eingebunden mit `data-relocate`, auch bei mehrfacher Einbindung nur einmal aktiv.
  - Ein Core-Objekt `LootAndOrderRaidHandler` für die Templates.
- **Stil:** `style/lootAndOrderRaid.scss` nutzt nur Stilvariablen `var(--wcf…)`, damit es zu hellen und dunklen Stilen
  passt.
  - Die Kurzfassung hat ein eigenes Raster nach dem Vorbild von `dl.dataList`. Die Kern-Regeln `dl.dataList > dt/dd`
    greifen wegen des umschließenden `<div>` nicht (beim Testen gefunden).
- **Sprachen:** de und en, je 71 Sprachvariablen. Frontend in „du“, ACP in „Sie“.
- **Build** (`scripts/build-raids.sh`):
  - alle XML gegen die XSD 6.2.9, festgelegt über SHA-256;
  - PHP-Syntax;
  - Logiktest `tests/raids/raid-roster-test.php` (46 Prüfungen);
  - SCSS-Kompilierung mit dem SCSS-Compiler des Core (bei gesetztem `LO_WCF_DIR`);
  - JS-Syntax der Skripte in Templates;
  - de- und en-Schlüssel gleich;
  - jede benutzte Sprachvariable vorhanden, auch die aus dem Roster-Paket;
  - nur bekannte Template-Tags, eingebundene Templates vorhanden;
  - Endpunkte im Bootstrap registriert;
  - Core-Objekt ist `SingletonFactory`.
- Paket (lokaler Build) 31 255 Byte, SHA-256 `bffeebd8b3f6f31b2515ec1e2a02543f17348772350b9875f366e0879e73a52e`.
  Ein zweiter Build ist byte-gleich.

## Tests 0.1.0 (lokal, 2026-12-14)

### Umgebung und Grenzen

- Lokale Instanz WoltLab Suite 6.2.9 (`scripts/testenv/setup-native.sh`, Sprachen de und en).
- Roster 0.17.1 aus dem Repository gebaut und über das ACP installiert.
- **Kalender-Ersatz:** Der echte Kalender ist lokal nicht verfügbar (Paketserver 401, E11). Deshalb ersetzt ihn ein
  Test-Paket mit dem Paketnamen `com.woltlab.calendar` (`tests/raids/stub-calendar/`, Build
  `tests/raids/build-stub-calendar.sh`). Es enthält:
  - Klassen mit den im Plan belegten Methoden;
  - die Templates `event`, `eventDateParticipationForm` und `eventDateParticipationList` mit denselben
    Template-Events und Feld-IDs;
  - einen Dialog, der wie der Kalender erst `validate` auslöst, dann speichert und den Container ersetzt.

  Er beruht auf dem, was auf der Testinstanz gelesen wurde (`docs/raids-plan.md` §2). Seine Quelltexte sind eigene,
  keine Kalender-Quelltexte. **Ein Test gegen den Ersatz beweist nicht, dass das Paket mit dem echten Kalender
  funktioniert.** Dafür ist der Test auf der Testinstanz nötig.
- **Ablauf:**
  1. Kalender-Ersatz und Raid-Paket über das ACP installiert (`install-package.cjs`, `step=success`, 0 Seitenfehler).
  2. Raid-Paket deinstalliert und neu installiert (`uninstall-package.cjs`, `install-package.cjs`).
  3. Testdaten mit `tests/raids/seed-local.php` angelegt:
     - Kategorien „Raids“ und „Allgemein“;
     - zwei Termine;
     - Benutzer RaidHealer und RaidMember;
     - erfundene Charaktere „Testkrieger“, „Testpriester“ und „Testdruide“.
  4. Browser-Test `tests/raids/e2e-local.cjs` ausgeführt.

### Ergebnisse

| Prüfung | Ergebnis |
|---|---|
| Installation | 4 Tabellen, 3 Vorlagen mit 10/2/2/6, 20/2/5/13, 40/3/10/27, Sprachvariablen de/en, Core-Objekt, 2 Gruppenrechte |
| Deinstallation, danach Neuinstallation | `step=success`. Danach nur Sprachvariablen des neuen Pakets, 3 Vorlagen, keine alten Zuordnungen |
| `tests/raids/e2e-local.cjs`, 57/57 | Einzelheiten in den folgenden Zeilen |
| – ACP | Liste mit 3 Vorlagen; Kategorie zuordnen. Neue Vorlage: Plätze über Spielerzahl abgelehnt, belegte Kategorie abgelehnt; danach gespeichert, gelistet, über „Löschen“ (DELETE) gelöscht |
| – Termin ohne Raid-Kategorie | kein Roster, keine Rollenfelder, Begleiter sichtbar |
| – Raid-Termin | Roster und Kurzfassung; Seed-Anmeldung mit Charakter; Begleiter-Warnung; „vielleicht“ getrennt; Belegung 2/10 |
| – Dialog | Rollenfelder; Begleiter ausgeblendet; Main-Charakter und dessen Rolle vorbelegt; nur die 3 Spezialisierungen der Klasse; Charakterwechsel übernimmt die Rolle |
| – Prüfung und Speichern | „ja“ ohne Rolle blockiert (Fehlermeldung, Dialog bleibt offen); mit Tank gespeichert (`saved:true`); Roster und Kurzfassung ohne Neuladen auf 3/10 |
| – Kennzeichen als Verwalter | Raidleiter, Main Tank, Off Tank, Entfernen, erneut Main Tank: jeweils 200, Abzeichen und Kurzfassung stimmen; Main Tank → Off Tank gibt den Main Tank frei; Dropdown-Menüs sammeln sich beim Neuladen nicht an |
| – Server lehnt ab (400) | Off Tank für einen Heiler, unbekannte Rolle, fremder Charakter |
| – Anderer Benutzer im Dialog | Rollenfelder ausgeblendet, beim eigenen Benutzer wieder sichtbar (E6) |
| – Raidleiter ohne Gruppenrecht | darf Main/Off Tank setzen, keinen Raidleiter (Menü ohne Eintrag; Server 403) |
| – Mitglied ohne Recht | keine Aktionen; Server 403 |
| – Mitglied ohne Charakter | Hinweis statt Charakterauswahl; „vielleicht“ mit Rolle gespeichert, im Roster mit Rolle |
| – Absage | Anmeldung entfernt; Eintrag, Main Tank und Off Tank verschwinden aus Roster und Kurzfassung |
| – Browser-Fehler | genau die 5 beabsichtigten Ablehnungen (3× 400, 2× 403), sonst keine Fehler |
| Selbstprüfung | `getDecision()` in der installierten Ersatz-Klasse vorübergehend umbenannt: Terminseite 200 ohne Raid-Teile und ohne Fehlerseite, Endpunkt lehnt ab (400). Wiederhergestellt: Roster wieder da, Speichern 200 |
| Darstellung | Desktop 1440 px, iPhone 13 (kein waagerechtes Überlaufen) und dunkles Farbschema: geprüft per Screenshot |
| Logs | WSC-Log ohne Einträge des Pakets; Installations-Logs ohne Fehler |
| Build | `build-raids.sh` grün, Archiv reproduzierbar |

### Beim Testen gefunden und behoben

- **Kurzfassung ohne Layout:** Das `<div>` um dt/dd verhinderte die Kern-Regeln von `dl.dataList`. Behoben mit einem
  eigenen Raster.
- **Verwaiste Dropdown-Menüs:** WSC hängt jedes Menü in einen globalen Container. Beim Neuladen des Rosters blieben
  die alten Menüs dort liegen. Behoben: vor dem Ersetzen `UiDropdownSimple.destroy()`.

### Prüfannahmen, keine Fehler des Pakets

- WSC schließt offene Dropdowns bei jedem Scroll-Ereignis (`Ui/Dropdown/Simple.js`, `onScroll`). Playwright scrollt
  vor dem Klick; der Test scrollt deshalb vorher und wartet.
- Formular-Absenden: Der Test wartet auf die Navigation, nicht auf `networkidle` der alten Seite.

## Offen und Grenzen

- **Echter Kalender:** Auf der Testinstanz bestätigt: Klasse und Methoden, Kategorie, Markup von `eventData`,
  Ersetzen von `#calendarParticipationContainer`, der ganze Anmelde- und Kennzeichen-Ablauf, `canEdit()` ohne
  Gruppenrecht, die Sicht eines Mitglieds und der Raidleiter ohne Gruppenrecht. Im Massentest auch: `$participantList`
  ist bei 45 Teilnehmern vollständig (s. „Massentest auf der Testinstanz“). Größere Zahlen sind nicht geprüft.
- **Kategorie-Rechte der Zielseite:** als Gast und als `lao_bot` geprüft. Offen sind die Sicht von Gildenmitglied,
  registriertem Benutzer ohne Gilde, Moderator und Offizier ohne Administratorrechte (s. „Kategorie-Rechte auf der
  Zielseite“, „Nicht geprüft“).
- **Nicht öffentliche Teilnehmerliste:** Roster und Kennzeichen nur für Ersteller und Berechtigte; ein Raidleiter ohne
  Rechte kann dann nichts setzen (s. „Zweites Testkonto“). Entscheidung E18: Raid-Termine immer mit öffentlicher
  Teilnehmerliste anlegen; das Paket bleibt bei der Regel des Kalenders.
- **Einträge der Raidleitung stehen nicht im Kalender:** Seine Teilnehmerliste, Zahlen und Benachrichtigungen kennen sie
  nicht. Das betroffene Mitglied erhält keine Benachrichtigung.
- **Teils nur im Browser wirksam:** Rollen-Pflicht und Begleiter = 0 hängen am Kalender-Skript; wer den Kalender ohne
  dieses Skript bedient, umgeht sie. Serverseitig gesperrt ist seit 0.2.0 nur „ja“/„vielleicht“ für sich selbst ohne
  jeden berechtigten Charakter (Listener am Ajax-Proxy, s. „Versionshinweise 0.2.0“). Nicht gesperrt: Anmeldungen für
  andere (E6) und geänderte Aufrufe einer künftigen Kalender-Version. Das Roster zeigt solche Teilnehmer unter „Nicht
  berechtigt“ bzw. mit Begleiter-Warnung, sie belegen keinen Rollenplatz. Auf der Testinstanz ersetzt der Webserver
  die Fehlermeldung durch eine 403-Seite (s. „0.2.0 auf der Testinstanz“).
- **Aktualität der Stufe:** Charaktere außerhalb der Gilde gleicht das Roster-Paket frühestens nach 7 Tagen ab; für die
  Berechtigung zählen sie ohnehin nicht. Wer die Gilde verlässt, verliert die Berechtigung erst, wenn der Charakter
  in zwei Gilden-Abgleichen mit mindestens sechs Stunden Abstand fehlt (Roster-Paket ab 0.21.0,
  `CharacterStore::LEAVE_AFTER`; bis 0.20.1 nach etwa zwei Stunden). Eine schon gespeicherte Zusage
  steht dann unter „Nicht berechtigt“.
- **Entscheidung über andere Wege:** Ändert sich die Entscheidung ohne das Skript, bleibt die gespeicherte Anmeldung
  stehen. Beispiele: der Ersteller entfernt einen Teilnehmer, eine Absage per E-Mail-Link.
  - Das Roster richtet sich nach der Teilnehmerliste des Kalenders. Wer dort fehlt, erscheint nicht.
  - Die Rolle bleibt aber für eine spätere Zusage erhalten.
- **Gelöschte Termine:** Es gibt keinen Fremdschlüssel auf Kalender-Tabellen (Plan §5). Seit 0.2.0 löscht ein
  täglicher Cronjob die Einträge (E26). Bis zu einem Tag bleiben sie stehen; bei mehr als 100 Termin-Daten mit
  Einträgen braucht ein voller Durchlauf mehrere Tage. Geprüft nur mit dem Kalender-Ersatz.
- **Große Raids auf dem Smartphone:**
  - Bis 0.1.1 stand jeder freie Platz als eigene Zeile da, bei 40 Spielern bis zu 27 Zeilen in der Spalte Schaden.
  - Im Massentest ohne Rollen war das Roster damit auf dem iPhone 13 3671 px hoch, auf dem Desktop 2054 px.
  - Seit 0.1.2 steht je Rolle höchstens eine Zeile „N Plätze offen“.
  - Die Zusagen ohne Rolle stehen weiter einzeln da: Bei 45 Konten sind das auf dem iPhone 23 Zeilen zu je zwei
    Namen.
- **Buff-Prüfung (E9):** seit 0.2.0 umgesetzt (E21–E25).
  - Nur 3 der 14 Einträge sind von Blizzard belegt, 11 nur von Community-Seiten (Plan §3). Die Entwicklernotizen, auf
    die sie sich berufen, antworteten mit HTTP 404.
  - Englische Namen bei 11 Einträgen, bis der Inhaber die deutschen im Spiel abliest.
  - Die Tabelle ist fest im Paket; Änderungen brauchen eine neue Version.
