# Bewertung: Roster-/Charakter-Plugin, Ideen-Backlog und Fahrplan (Stand 2026-12-09)

Status: **Entscheidungen §6 am 2026-12-09 getroffen; Phasen einzeln freigegeben (Phase 2, Phase 3, Schritt 1).** Bewertet werden die Ideen aus einer anderen Sitzung
(Roster-Plugin, Backlog mit Prioritäten 1–3, Fahrplan in vier Phasen). Jede Aussage ist gekennzeichnet als
**geprüft** (eigene Prüfung in dieser Sitzung), **Community** (nicht von Blizzard dokumentiert, von Dritten ermittelt)
oder **offen** (nicht geprüft, vor der Umsetzung klären).

## 1. Prüfgrundlage

| Quelle | Was geprüft wurde | Art |
|---|---|---|
| Testinstanz `woltlab.pf90.de`, ACP als `claude_test`, nur GET nach dem Login (2026-12-09) | Paketliste, Themenformulare, Kalender-Teilnahme, Kalender-Eingabefelder | geprüft |
| WoltLab Suite Core 6.2.9 Quelltext, Commit `a0c961b3` (wie `scripts/validate.sh`) | OAuth2-Basisklassen, Cronjobs, automatische Gruppenzuordnung, Bedingungen | geprüft |
| Home-Assistant-Integration `wow_character` 0.35.0 (`philf90/HA-WOW`), Eintrag „Battle.net API“ | Charakter des Gildenmeisters (Fixture `M01`, Name maskiert) mit Regelwerk „Normal“ im Namespace `profile-forever-eu` liefert Live-Daten (letzter Login 2026-12-09 10:59 UTC, Level-Ereignis 2026-12-09 11:07 UTC, Berufe, Ausrüstung, Quests) | geprüft (nur Entitäten, Quellcode nicht gelesen) |
| docs.woltlab.com 6.2 (List Views, Grid Views, Interactions, RPC-API, Cronjobs) | Entwickler-APIs | geprüft (Doku gelesen) |
| Blizzard-Forum, wowdb.dev, GitHub `christofferbraun/wow-forever-tracker` (Beiträge 2026-09-29 bis 2026-12-01) | Forever-API | Community |
| WoltLab-Plugin-Store | Battle.net-Login, Discord-Sync, Formular-Plugins | Herstellerangaben |

## 2. Wichtigste Befunde

### 2.1 Die WoW-Forever-API ist nicht offiziell dokumentiert
- Blizzard hat die Forever-Endpunkte bis 2026-12-01 nicht dokumentiert; alle Angaben stammen aus Community-Tests
  (Forum-Thread 60334: „nothing is official and documented yet“). Endpunkte können sich ohne Ankündigung ändern
  (Beispiel laut README: Das Forever-Update vom 2026-11-24 hat `average_item_level`/`equipped_item_level` entfernt –
  passt zur HA-Entität „Itemlevel: unavailable“).
- Realmlos (Community): Charakter `/profile/wow/character/{vorname}-{nachname}?namespace=profile-forever-eu`,
  Gilde `/data/wow/guild/{gildenslug}` mit `/roster`, `/achievements`, `/activity` im Namespace `profile-forever-eu`.
  Das Profil enthält `ruleset` statt `realm`. Die Plugin-Idee „name-surname“ und Namespaces/Pfade aus ACP-Optionen
  ist damit **richtig und notwendig**.
- 404 ist im Normalbetrieb häufig (Community): Charakter unter Level 10, noch nie ausgeloggt, Profil 20–40 min hinter
  der Kontoübersicht, Medien teils > 12 h verzögert, falsche Schreibweise (Großbuchstaben, nur Vorname). Laut
  Blizzard-FAQ außerdem, wenn der Spieler „Spieldaten teilen“ deaktiviert hat.
- **Geprüft in Phase 2 (2026-12-09, `docs/blizzard-api-forever.md`):** Gildenslug `loot-and-order` (API-Name „Loot and
  Order“); Roster liefert je Mitglied ID, Level, Klasse, Volk, Slug und Rang **nur als Zahl**; Profil und `/status` für
  8/8 Mitglieder 200 mit identischer ID; Gilden-Erfolge/-Aktivität ohne Einträge. `/profile/user/wow` in Phase 3 belegt (eigenes Feld `surname`, Slug nur
  im Link, kein Realm).

### 2.2 Vieles aus Phase 1 und 2 ist bereits erledigt oder Bordmittel
- Testinstanz (geprüft): Core, Forum **und Kalender 6.2.9** (Pakete 15/16 inkl. „Diskussionsthemen für Termine“),
  Artikel mit Kategorien, Stil 1.0.1, Avatar-Paket 1.1.0, Gamification 6.2.1. Der Kalender ist neu seit der
  Paketliste vom 2026-12-09 in `docs/development-environment.md` §5c-27.
- **Themenformulare im Forum 6.2.9** (geprüft): pro Forum zuweisbar; Feldtypen Ja/Nein, Checkboxen, Datum, Ganze Zahl,
  Dezimalzahl, Multi-Select, Radio-Buttons, Select, Einzeiliger Text, Mehrzeiliger Text, Link; Standardwert,
  Regex-Validierung, Pflichtfeld. → Ein strukturiertes Bewerbungsformular mit Anlage als Thema ist **ohne
  Eigenentwicklung** möglich. Offen: wie die Werte im Thema dargestellt werden und ob es Erweiterungspunkte für eine
  serverseitige Prüfung gibt.
- Lokale Testinstanz: reproduzierbar über `scripts/testenv/` (muss je Cloud-Sitzung neu aufgebaut werden).
  Paket-Gerüst, Build und CI existieren mit dem Avatar-Paket als Vorlage (`packages/avatars/`, `docs/ci.md`).
- „Gilden-Design“ (Backlog Prio 2) ist mit Stil 1.0.1 **erledigt**.

### 2.3 Core-Bausteine, die den Aufwand senken (geprüft im Quelltext 6.2.9)
- `wcf\action\AbstractOauth2AuthAction`: fertiger OAuth2-Ablauf mit `state` und wahlweise PKCE (bietet Blizzard nicht an, `docs/roster-package.md` „Versionshinweise 0.22.0“); eigene Anbieter implementieren
  ca. 10 Methoden (`GithubAuthAction` hat 123 Zeilen). Ein Battle.net-Login ist damit **klein**.
- List Views (`AbstractListView`, `AbstractListViewPage`) und Grid Views gibt es ab 6.2 (Doku) → Roster-Seite und
  ACP-Liste ohne eigenes Listen-Gerüst.
- Cronjobs: Ausführung ist nicht garantiert, sondern hängt an Seitenaufrufen mit JavaScript (Doku). Für einen
  Roster-Sync unkritisch, aber „täglich“ heißt „beim ersten Besuch nach Fälligkeit“.
- Automatische Gruppenzuordnung (`UserGroupAssignmentCronjob`) mit Bedingung „Benutzer-Optionen“ existiert, **fügt aber
  nur hinzu** (`deleteOldGroups => false`). Bei Rangverlust oder Gildenaustritt entfernt sie niemanden → für
  Rang → Gruppe ist eigene Logik nötig.

### 2.4 Plugin-Store-Lage
- „Login with Battle.net“ (Krymonota, 14,99 €): laut Store-Seite nur WoltLab Suite 3.1 und 5.2–5.5, letzte
  Aktualisierung 08/2020 → **nicht für 6.2** nutzbar.
- „Discord-Sync“ (Hanashi) 1.4.2: laut Store-Seite WoltLab Suite 6.2, Gruppen → Discord-Rollen, braucht das
  Basisprodukt „Discord API“ (Preis nicht geprüft) → Discord-Anbindung **kaufen statt bauen**; mit Rang → Gruppe
  ergibt sich Rang → Discord-Rolle ohne eigenen Bot.
- Raid-Rollen für den Kalender: kein aktuelles Plugin gefunden (Treffer 2009–2022).

### 2.5 Kalender-Teilnahme (geprüft im Formular „Termin hinzufügen“)
Teilnehmerliste, öffentlich, umentscheidbar, maximale Teilnehmer, maximale Begleiter, Anmeldeschluss. **Keine Rolle
(Tank/Heal/DD).** Die „Eingabefelder“ des Kalenders (17 Typen) gelten für den Termin, nicht für die Teilnahme.
→ Raid-Anmeldung mit Rolle = **kleine Kalender-Erweiterung**, kein eigener Raidplaner. Erweiterungspunkte: 2.7.

### 2.7 Kalender-Erweiterungspunkte für die Raid-Rolle (geprüft 2026-12-09 auf der Testinstanz)

Der Paket-Download vom Paketserver scheiterte (HTTP 401, s. §6 Nr. 5); geprüft wurde daher wie vom Inhaber
freigegeben direkt auf der Testinstanz, nur lesend: Template-Quelltexte über ACP → Templates („Kopieren“-Formular,
GET), öffentliches JavaScript `calendar/js/Calendar.min.js` (12 473 Bytes), Core-Quelltext 6.2.9. Die Kalender-Quelltexte
werden wegen der Lizenz nicht ins Repository übernommen.

| Baustein | Befund | Bedeutung |
|---|---|---|
| Teilnahme-Dialog, Template `eventDateParticipationForm` | Template-Event `{event name='eventDateParticipation'}` am Ende des Abschnitts; Felder Entscheidung, Begleiter, Nachricht (max. 255 Zeichen) | Rollen-Auswahl per Template-Listener einfügbar |
| Speichern (JS) | AJAX `calendar\data\event\date\EventDateAction`, Aktion `save`, feste Parameter `companions`, `decision`, `invitedUsernames`, `inviteUserGroups`, `message`, `username` | ein zusätzliches Feld wird **nicht** automatisch mitgeschickt |
| JS-Ereignis vor dem Speichern | `WCF.System.Event.fireEvent("Calendar.Event.Date.Participation.Manager", "validate", {api, isValid})` | eigener Code kann die Rolle prüfen und speichern, ohne Kalender-Dateien zu ändern |
| Core: AJAX-Parameter | `AJAXProxyAction` übernimmt `$_POST['parameters']` vollständig an die Aktion | — |
| Core: Aktions-Ereignisse | `AbstractDatabaseObjectAction` feuert `initializeAction`, `validateAction`, `finalizeAction` | PHP-Listener auf `EventDateAction` möglich, **sofern** sie davon erbt (wahrscheinlich, nicht geprüft) |
| Teilnehmerliste, Template `eventDateParticipationListItems` | **kein** Template-Event | Rolle je Teilnehmer nicht ohne Template-Änderung anzeigbar |
| Terminseite, Template `event` | Events u. a. `eventData`, `eventBoxes`, `afterMessageText`, `eventButtons` | Rollen-Übersicht (Tank/Heal/DD mit Namen und Anzahl) als eigener Bereich möglich |

Vorgeschlagene Umsetzung (Entwurf, nicht freigegeben):
1. Template-Listener auf `eventDateParticipation` fügt ein Auswahlfeld Tank/Heal/DD ein (Vorbelegung später aus dem
   Main-Charakter des Roster-Plugins).
2. Eigenes JS am `validate`-Ereignis sendet die Rolle an einen eigenen Endpunkt (6.2-RPC-API) und speichert sie in einer
   eigenen Tabelle (Termin-Datum × Benutzer). Keine Änderung an Kalender-Dateien oder am Kalender-Request.
3. Angezeigt werden nur Rollen von Teilnehmern, deren Kalender-Entscheidung „ja“ oder „vielleicht“ ist (Abgleich mit der
   Kalender-Teilnahme) – so bleibt eine Rolle nicht stehen, wenn das Speichern im Kalender scheitert (z. B. voll).
4. Übersicht über das Template-Event `eventData` oder `eventBoxes` auf der Terminseite.

Offen für die Umsetzung: Vererbung von `EventDateAction` und Name der Kalender-Teilnahmetabelle (erst mit dem
Paketquelltext oder einem Diagnose-Listener feststellbar); Aktualisierung der Übersicht ohne Neuladen nach dem Speichern.

### 2.6 30-Tage-Regel und 404-Regel gegen Blizzard-Vorgaben
- Die 30-Tage-Regel entspricht der Blizzard-Datenschutzvorgabe (Sekundärquelle: Blizzard-Daten innerhalb von 30 Tagen
  aktualisieren oder löschen; Status-Prüfung der Charakter-ID als leichter Weg). Blizzard-FAQ: Wer ungültige oder
  veraltete Spielerdaten behält, kann den API-Zugang verlieren; nach Transfer/ID-Wechsel alte Daten löschen.
- Konflikt: „Ein 404 löscht keinen Charakter“ ist für Forever fachlich richtig (404 im Normalbetrieb, s. 2.1), darf
  aber nicht dazu führen, dass Profildaten > 30 Tage stehen bleiben. Vorschlag:
  - Basisdaten aus dem **aktuellen** Roster-Abruf sind gültig (sie kommen bei jedem Sync neu).
  - Profil-Details mit 404: behalten und erneut versuchen, aber spätestens 30 Tage nach dem letzten erfolgreichen
    Abruf löschen (nicht den Charakter, nur die Details).
  - Charakter fehlt im Roster: nach z. B. zwei aufeinanderfolgenden erfolgreichen Roster-Abrufen löschen (Schutz gegen
    fehlerhafte Teilantworten). Ab Roster 0.21.0: zwei Abrufe mit mindestens sechs Stunden Abstand (F3).
  - Schlüssel ist die Blizzard-Charakter-ID, nicht der Name (Namensänderung, ID-Vergleich laut FAQ).
  - Ob `/status` auf Forever eine ID liefert: Community meldet den Endpunkt als funktionierend; Inhalt **offen**.
- Die Formulierung „älter als 30 Tage aktualisieren **oder** löschen“ ist mehrdeutig → Entscheidung nötig (Abschnitt 6).

## 3. Bewertung des Plugin-Entwurfs (Punkte 1–6)

| Punkt | Bewertung | Änderung |
|---|---|---|
| 1 API-Client | richtig. „Portierung“ ist eine Neuimplementierung in PHP (HA-Integration ist Python); übernehmbar sind Endpunkte, Slug-Regeln, Intervalle und Fehlerbehandlung | Zugangsdaten nur in ACP-Optionen, nie im Repo (AGENTS.md); eigener Blizzard-API-Client für das Forum statt der HA-Zugangsdaten; Region/Namespace/Gildenslug als Optionen |
| 2 Datenmodell | richtig | Blizzard-Charakter-ID als eindeutiger Schlüssel; Felder `lastRosterSeen`, `lastProfileFetched`, `profileStatus`; `ruleset` statt Realm |
| 3 Sync per Cronjob | richtig | Löschregeln wie 2.6; Rate-Limit laut README 36 000/h und 100/s (Community) – bei einer Gilde unkritisch, Pakete trotzdem drosseln |
| 4 Verknüpfung | Reihenfolge umdrehen (s. 4.) | Battle.net-Verknüpfung als Hauptweg, manuelle Zuordnung durch Offiziere im ACP als Rückfallweg |
| 5 Anzeige | richtig; List View 6.2 vorhanden | Rang → Gruppe nur nach **nachgewiesener** Verknüpfung und nur für unprivilegierte Gruppen (keine Moderations-/Admin-Rechte automatisch) |
| 6 Fehlerfälle | richtig, aber zu ergänzen | 30-Tage-Obergrenze für Profildaten (2.6) |

Synergie: Das Avatar-Paket fragt Volk/Klasse manuell ab. Mit verknüpftem Main-Charakter könnte die Klasse aus der API
kommen. Vorher entscheiden, welche Quelle gilt (manuelles Profilfeld oder API).

## 4. Prioritäten – Vorschlag

| Idee | bisher | Vorschlag | Begründung |
|---|---|---|---|
| Guides als Artikel | 1 | **1** | Bordmittel, keine Entwicklung, sofort möglich |
| Bewerbung mit Charakter-Check | 1 | **1a / 2b** | 1a: Themenformular im Bewerbungsforum = Bordmittel, sofort. 2b: Charakter-Check und Live-Anzeige brauchen den Roster-Client |
| Roster-Sync | 1 | **1** | Fundament; Risiko: undokumentierte API |
| Battle.net-Login | 2 | **1** (als „Konto verknüpfen“ im Roster-Plugin) | Core-Basisklasse vorhanden (klein); Besitznachweis ist Voraussetzung für Rang → Gruppe; ersetzt einen Freigabe-Workflow, der mehr Code wäre (Antrag, Liste, Freigabe, Benachrichtigung). Kein 6.2-Plugin im Store |
| Gildenrang → Benutzergruppe | 2 | **2** | eigene Entfernen-Logik nötig (2.3); erst nach nachgewiesener Verknüpfung |
| Raid-Anmeldung mit Rolle | 2 | **2** | Kalender 6.2.9 vorhanden; nur die Rolle fehlt → Erweiterung nach Machbarkeitsprüfung |
| Gilden-Design | 2 | **erledigt** | Stil 1.0.1 |
| Level-Fortschritt | 3 | **3** (billig) | Level kommt mit dem Sync, nur eine Anzeige |
| Berufe-Verzeichnis | 3 | **3** | Endpunkt liefert Daten (HA-Entitäten zeigen 5 Berufe mit Stufen); 1 Abruf je Charakter zusätzlich |
| Gilden-Erfolge/Aktivität | 3 | **3, zurückstellen** | Endpunkte antworten 200, liefern für die Gilde aber keine Einträge (Phase 2) |
| Discord-Anbindung | 3 | **3, kaufen** | Discord-Sync 1.4.2 für 6.2 vorhanden |

## 5. Fahrplan – Vorschlag

1. **Basis (Bordmittel, keine Entwicklung):** Auf der Testinstanz vorhanden: Core, Forum, Kalender, Artikel. Offen:
   Artikel-Kategorien für Guides, Bewerbungsforum mit Themenformular, Offiziersforum, Gruppen und Rechte; danach auf der
   Zielseite durch den Inhaber. Fertig, wenn Bewerbungen **per Themenformular** laufen (statt Freitext).
   **Stand 2026-12-09 (freigegeben: „Ja, mit Schritt 1 Basis auf der testinstanz weitermachen“):** auf der
   Testinstanz angelegt: Gruppe „Offizier“ (Kopie der Moderatoren mit Roster-Rechten), Gildenforen mit privatem
   Bewerbungsforum und Offiziersbereich, Themenformular „Bewerbung“ (10 Felder), Artikel-Kategorien für Guides.
   Vorlage für die Zielseite: `docs/guild-forum-structure.md`. Geprüft als Gast, Mitglied, Offizier und
   Administrator mit einer Testbewerbung per Themenformular (sichtbar nur für Verfasser, Offiziere, Administratoren);
   dabei die Forenrechte korrigiert (ein „Nein“ für „Jeder“ sperrte auch Offiziere aus). Auf der Testinstanz erfüllt;
   die Einrichtung der Zielseite übernimmt der Inhaber.
2. **API-Prüfung (kurz):** Voraussetzungen: eigener Blizzard-API-Client (Inhaber), Redirect-URI für die spätere
   Verknüpfung. Echte Abrufe dokumentieren und als bereinigte Testdaten ablegen: Gildenslug, Roster-Inhalt (Level,
   Klasse, Rang als Nummer oder Name), Charakterprofil, `/status`, `/profile/user/wow` mit Benutzer-Token.
   Fertig, wenn diese fünf Antworten belegt sind.
   **Stand 2026-12-09:** 5 von 5 belegt (`docs/blizzard-api-forever.md`, `tests/fixtures/blizzard-forever/`).
   `/profile/user/wow` über die Verknüpfung des Inhabers in Phase 3: 6 Charaktere aus 1 Spielkonto, Feldaufbau aus der
   ACP-Übersicht von 0.1.1 (eigenes Feld `surname`, Slug nur im Link, kein Realm, zusätzlich `ruleset`).
3. **Roster-Plugin:** Datenmodell (ID-Schlüssel), Cronjob-Sync mit Löschregeln 2.6, Roster-Seite (List View),
   Battle.net-Verknüpfung, manuelle Zuordnung im ACP, Main/Twink, Main in der Profil-Sidebar.
   Fertig, wenn das Roster ohne Handpflege aktuell bleibt und Charaktere nachweisbar verknüpft sind.
   **Stand 2026-12-09 (freigegeben: „Ja, Phase 3 ist freigegeben, so vorgehen“):** Paket
   `de.pf90.lootandorder.roster` (`docs/roster-package.md`): 0.1.0 Datenmodell, eigener API-Client,
   Battle.net-Verknüpfung, Seite „Meine Charaktere“; 0.1.1 stündlicher Gildenabgleich mit Löschregeln und
   ACP-Übersicht; 0.1.2 Slug-Prüfung; 0.2.0 Seite „Gilden-Roster“ (Grid View des Core statt List View, weil das Roster
   eine Tabelle ist) mit Gruppenrecht; 0.3.0 Main-Auswahl; 0.4.0 Main in der Profil-Sidebar; 0.5.0
   ACP-Zuordnung durch Offiziere (endet, wenn der Charakter die Gilde verlässt); 0.6.0 30-Tage-Aktualisierung
   (gestaffelte Profilabrufe mit ID-Vergleich, Löschung nach 30 Tagen ohne Erfolg); 0.6.1 Tests für den API-Client
   mit zwei Korrekturen der Fehlerbehandlung. Verknüpfung des Inhabers und Cronjob-Lauf auf der Testinstanz belegt.
   Alle Punkte der Phase 3 umgesetzt. Entschieden 2026-12-09: Gäste dürfen das Roster sehen; Offiziersrechte werden
   im Zielsystem eingerichtet.
4. **Bewerbung:** Charakter-Check und Live-Anzeige zum Themenformular. Vorher prüfen, ob das Themenformular eine
   serverseitige Prüfung erlaubt. Fertig, wenn Offiziere ohne Rückfragen bewerten können.
   **Stand 2026-12-10:** Der Inhaber verlangt Bewerbungen ohne Benutzerkonto und zuverlässige Kombinationen von Volk
   und Klasse; Bewertung in §7. Entschieden: eigene Bewerbungsseite (Weg C) als Eigenentwicklung, Ausarbeitung nach
   Abschluss des Rosters, Umsetzung erst nach Freigabe der finalen Ausformulierung. Konzept `docs/application-concept.md`,
   freigegeben 2026-12-10; Stufe 1 umgesetzt als Paket `de.pf90.lootandorder.applications` 0.1.0, lokal getestet
   (`docs/applications-package.md`).
5. **Danach:** Rang → Gruppe (danach Discord-Sync), Raid-Rolle im Kalender, Prio-3-Anzeigen.
   **Stand 2026-12-11:** keiner dieser Punkte umgesetzt; offene Punkte gesammelt in `docs/guild-plugins-open-items.md`.

## 6. Entscheidungen des Inhabers (getroffen 2026-12-09)

Antwort des Inhabers: „zu 1: Verknüpfung über Battle.net zuerst / zu 2: ja / zu 3: ja, eigener API Client / zu 4: ja,
auch auf dem Zielsystem installiert und lizensiert / zu 5: ja“.

| Nr. | Frage | Entscheidung |
|---|---|---|
| 1 | Verknüpfung | **Battle.net zuerst**; manuelle Zuordnung im ACP bleibt Rückfallweg |
| 2 | Löschregeln | **wie 2.6** (Profildetails spätestens 30 Tage nach letztem Erfolg löschen; Charakter erst nach zwei Roster-Abrufen ohne ihn; Schlüssel Blizzard-ID) |
| 3 | API-Client | **eigener Blizzard-API-Client für das Forum**, nicht die HA-Zugangsdaten |
| 4 | Kalender auf der Zielseite | **installiert und lizenziert** → Raid-Rolle als Kalender-Erweiterung ist auf beiden Systemen möglich |
| 5 | Kalender-Erweiterungspunkte lokal prüfen | **ja**; Download vom Paketserver scheiterte (HTTP 401 „Please enter a valid WoltLab license number and serial.“, Kalender und Forum, auch nach neuem Speichern der Lizenzangaben). Inhaber 2026-12-09: „kann und darf direkt in der Testinstanz gearbeitet werden“ → **geprüft**, Ergebnis 2.7: machbar ohne Änderung an Kalender-Dateien |

## 7. Bewerbung ohne Benutzerkonto (Bewertung 2026-12-10, Richtung entschieden)

Rückmeldung des Inhabers am 2026-12-10: „Gäste zu zwingen sich zu registrieren für eine Bewerbung endet meistens in
Ablehnung und in keiner Bewerbung. Zusätzlich gibt es dann vermutlich viele ungenutzte Accounts in Zukunft. Bewerbungen
sollten anonym ohne Account erstellt werden können. Account-Pflicht besteht erst später für Mitglieder. Das
Themenformular … bildet zum Beispiel die Völker-Klassen-Kombinationen nicht zuverlässig ab, wie es im Profil und der
Registrierung ist.“

**Anforderungen:** (1) Bewerbung ohne Konto, (2) nur gültige Kombinationen von Volk und Klasse wie im Avatar-Paket
(`CharacterRules`, Prüfung im Browser und auf dem Server), (3) Bewerbung nur für Offiziere sichtbar, (4) Offiziere
können dem Bewerber antworten.

**Was das Themenformular kann (geprüft):**
- Feldtypen im ACP-Dialog (Testinstanz): Ja/Nein, Kontrollkästchen, Datum, Ganzzahl, Gleitkommazahl, Mehrfachauswahl,
  Optionsfelder, Auswahlliste, Text, Textbereich, URL. Auswahlwerte sind feste Listen je Feld; es gibt keine
  Abhängigkeit zwischen Feldern. Anforderung (2) ist mit Bordmitteln **nicht** erfüllbar.
- Mit „Themen sind privat“ sperrt das Forum Gäste vollständig aus (Forum 18: HTTP 403 und nicht in der Liste, obwohl
  Gäste dieselben Gruppenrechte haben wie in den offenen Foren; `docs/guild-forum-structure.md`). Anforderungen (1) und
  (3) schließen sich damit im privaten Forum aus.

**Nicht geprüft:** ob Gäste in einem nicht privaten Forum Themen starten dürfen, ohne Themen lesen zu dürfen („Kann
Themen starten“ ja, „Kann Themen lesen“ nein), und ob die Themenliste dann Titel anderer Bewerbungen zeigt. Selbst wenn
das geht, bleibt (4) offen: Ein Gast hat kein Konto, an das Antworten oder Benachrichtigungen gehen; er sieht sein
eigenes Thema danach nicht.

**Möglichkeiten:**

| | Weg | (1) ohne Konto | (2) Volk/Klasse | (3) nur Offiziere | (4) Antwort | Aufwand / Risiko |
|---|---|---|---|---|---|---|
| A | Themenformular + kleine Erweiterung (Klassenfilter per JavaScript, Prüfung über das Ereignis „validate“ des Formulars) | nur mit der ungeprüften Rechte-Variante oben | ja, mit Code | nur mit der ungeprüften Variante | nein | klein bis mittel; hängt an Interna des Forum-Pakets, deren Quelltext wir nicht haben (Namen der Formularwerte) |
| B | Kontaktformular des Core 6.2.9 (`wcf\form\ContactForm`, eigene Felder, Empfänger per E-Mail) + Prüfung über „validate“ | ja | ja, mit Code (Core-Quelltext vorhanden) | ja (nur Empfänger) | per E-Mail außerhalb des Forums | klein; aber Bewerbungen nur als E-Mail, kein Status, keine Ablage im Forum, und das allgemeine Kontaktformular wird zum Bewerbungsformular |
| C | **Eigene Bewerbungsseite** als Teil der Gilden-Plugins (Fahrplan Schritt 4) | ja | ja (`CharacterRules`, Server und Browser) | ja (eigenes Recht für Offiziere) | ja (Kontaktangabe des Bewerbers, Status-Link ohne Konto) | mittel bis groß; dafür alles in eigener Hand und Grundlage für den Charakter-Check |

**Empfehlung: C.** Nur C erfüllt alle vier Anforderungen ohne ungeprüfte Annahmen. Sie passt zu Schritt 4 des
Fahrplans („Charakter-Check und Live-Anzeige“), der damit nicht mehr auf dem Themenformular aufsetzt, sondern auf
eigenen Daten. Umrisse (vor der Umsetzung abzustimmen):
- Seite „Bewerbung“, für Gäste erreichbar, Captcha des Core, Felder wie das heutige Themenformular; Klasse nach Volk
  gefiltert und auf dem Server geprüft; Zustimmung zur Datenschutzerklärung.
- Pflichtangabe eines Kontaktwegs (z. B. E-Mail-Adresse mit Bestätigungslink gegen Missbrauch, oder Battle.net-/
  Discord-Name). Ablage in einer eigenen Tabelle, nicht als Forenthema.
- Offiziere (eigenes Gruppenrecht) sehen eine Liste mit Status (neu, in Prüfung, angenommen, abgelehnt) und internen
  Notizen; optional Benachrichtigung der Offiziere und ein Thema in „Bewerbungsbesprechung“.
- Bewerber erhält einen persönlichen Link zum Status ohne Konto; nach der Annahme Einladung zur Registrierung und
  Verknüpfung der Bewerbung mit dem neuen Konto.
- Löschfrist für abgelehnte und alte Bewerbungen (Datenschutz), später Charakter-Check über den Blizzard-API-Client
  des Roster-Pakets.

**Entscheidung des Inhabers (2026-12-10):** „Ja, Weg C als Eigenentwicklung festhalten, aber noch mit Anpassungen und
eventuellen Diskussionen und Erklärungen, nachdem das Roster abgeschlossen ist. Umsetzung erst nach Freigabe und
finaler Ausformulierung.“ Die Umrisse oben sind damit ein Entwurf, keine Vorgabe. Offene Fragen für die
Ausformulierung: Pflicht-Kontaktweg (E-Mail mit Bestätigung, Battle.net- oder Discord-Name), Ansicht der Offiziere
(eigene Seite, zusätzlich Thema in „Bewerbungsbesprechung“), Löschfrist, Paket (eigenes Paket oder Teil des
Roster-Pakets), Abhängigkeit von `CharacterRules` aus dem Avatar-Paket.

Bis dahin bleibt das Themenformular „Bewerbung“ auf der Testinstanz unverändert.

**Konzept (Entwurf 2026-12-10):** `docs/application-concept.md`. Es bewertet die beiden Ideen des Inhabers
(Forenthema mit Link bzw. eigenes Modul), empfiehlt das eigene Modul mit Statuslink und Battle.net-Anmeldung ohne Konto
und listet die offenen Entscheidungen E1–E9. Entscheidungen des Inhabers vom 2026-12-10 dort in Abschnitt 5
(u. a. Idee 2, Battle.net Pflicht, nur Link, eigenes Paket, Forum durch Link auf das Formular ersetzen); Folgefragen
E10–E12 nach Vorschlag entschieden; endgültige Fassung zur Freigabe vorgelegt.

## 8. Quellen

- Blizzard-Forum: [WoW: Forever API – what works so far](https://us.forums.blizzard.com/en/blizzard/t/wow-forever-api-what-works-so-far-plus-a-ts-client/60334),
  [World of Warcraft: Forever API Namespace?](https://us.forums.blizzard.com/en/blizzard/t/world-of-warcraft-forever-api-namespace/59774),
  [Data Protection Notice and FAQ](https://us.forums.blizzard.com/en/blizzard/t/data-protection-notice-and-faq/609)
- [wowdb.dev – Forever API](https://wowdb.dev/forever-api) (Prüfstand 2026-11-23),
  [christofferbraun/wow-forever-tracker](https://github.com/christofferbraun/wow-forever-tracker)
- [API-Compliance (Drupal-Modul wow, Sekundärquelle zur 30-Tage-Regel)](https://project.pages.drupalcode.org/wow/development/api-compliance/)
- WoltLab-Doku 6.2: [List Views](https://docs.woltlab.com/6.2/php/api/list_views/),
  [Grid Views](https://docs.woltlab.com/6.2/php/api/grid_views/),
  [Interactions](https://docs.woltlab.com/6.2/php/api/interactions/),
  [RPC-API](https://docs.woltlab.com/6.2/php/api/rpc_api/),
  [Cronjobs](https://docs.woltlab.com/6.2/php/api/cronjobs/)
- Plugin-Store: [Login with Battle.net](https://pluginstore.woltlab.com/file/6620-login-with-battle-net/),
  [Discord-Sync](https://www.woltlab.com/pluginstore/file/6047-discord-sync/)
- WoltLab-Forum, Kalender-Rollen als bekannte Lücke: [Mehrere Terminleader; Rollen-Anmeldung](https://www.woltlab.com/community/thread/284292-mehrere-terminleader-f%C3%BCr-wechselnde-termine-rollen-anmeldung/)
