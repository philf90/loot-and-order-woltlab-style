# Übergabe O1: Raid-Anmeldung mit Rolle im Kalender

Stand: **2026-12-13.** Übergabe für eine eigene Session (Inhaber: „O1 wird später in separater Session angegangen.
Übergabetext dafür erforderlich“). Kein Code, keine Freigabe zur Umsetzung.

## Auftrag

Teilnehmer eines Kalendertermins (z. B. Raid) wählen bei der Anmeldung zusätzlich eine **Rolle: Tank, Heiler oder
Schaden**. Auf der Terminseite steht eine Übersicht: wie viele je Rolle, mit Namen.

Gewollt ist eine kleine Erweiterung des Kalenders von WoltLab, **kein eigener Raidplaner**. Priorität 2 im Backlog.

**Erster Schritt der neuen Session:** die offenen technischen Fragen nur lesend klären (eigene Freigabe), danach einen
Plan mit Entscheidungen zur Freigabe vorlegen. Umgesetzt wird erst nach Freigabe des Plans.

## Pflichtlektüre im Repository

- `AGENTS.md`, `CLAUDE.md`, `DESIGN.md`, `ROADMAP.md`, `docs/acceptance-criteria.md`: Arbeitsregeln, Zielversion
  **WoltLab Suite 6.2.9**.
- `docs/guild-plugins-open-items.md`, Abschnitt O1: Stand und offene Fragen.
- `docs/guild-plugins-evaluation.md`:
  - §2.5: Kalender-Teilnahme, keine Rolle vorhanden;
  - **§2.7: Erweiterungspunkte, geprüft 2026-12-09 auf der Testinstanz**;
  - §6 Nr. 4 und 5: Kalender auf beiden Systemen installiert und lizenziert.
- `docs/roster-package.md`, Versionshinweise 0.9.0: Rolle und Spezialisierung je Charakter.
- Vorlagen für Paketaufbau, Build, CI und Release:
  - `packages/trophies/` (kleinstes eigenes Paket);
  - `scripts/build-*.sh`;
  - `docs/ci.md`;
  - `scripts/ci/releases.sh`.

## Bekannte Befunde (geprüft)

1. **Kalender 6.2.9:** Teilnehmerliste, öffentlich, umentscheidbar, maximale Teilnehmer und Begleiter, Anmeldeschluss.
   **Keine Rolle.**
2. **Teilnahme-Dialog:** Das Template `eventDateParticipationForm` hat das Event `{event name='eventDateParticipation'}`.
   Ein Template-Listener kann dort ein Auswahlfeld einfügen.
3. **Speichern:**
   - Es läuft per AJAX über `calendar\data\event\date\EventDateAction`, Aktion `save`, mit festen Parametern
     (`companions`, `decision`, `invitedUsernames`, `inviteUserGroups`, `message`, `username`).
   - Ein zusätzliches Feld wird **nicht** mitgeschickt.
   - Vor dem Speichern feuert das JavaScript
     `WCF.System.Event.fireEvent("Calendar.Event.Date.Participation.Manager", "validate", {api, isValid})`. Dort kann
     eigener Code die Rolle prüfen und an einen eigenen Endpunkt senden.
4. **Teilnehmerliste:** Das Template `eventDateParticipationListItems` hat **kein** Template-Event. Eine Rolle je
   Zeile ginge nur mit Template-Änderung; deshalb ist eine eigene Übersicht vorgesehen.
5. **Terminseite:** Das Template `event` hat u. a. die Events `eventData`, `eventBoxes`, `afterMessageText` und
   `eventButtons`; dort passt die Übersicht hin.
6. **Core 6.2.9:**
   - `AJAXProxyAction` gibt `$_POST['parameters']` vollständig weiter.
   - `AbstractDatabaseObjectAction` feuert `initializeAction`, `validateAction` und `finalizeAction`.
7. **Roster** (`de.pf90.lootandorder.roster`, auf beiden Systemen 0.16.2):
   - Je Benutzer und Charakter sind Spezialisierung und Rolle gespeichert (`wcf1_lootandorder_character_to_user`:
     `specializationID`, `role` mit den Werten `tank`/`healer`/`damage`; `GameData::ROLES`).
   - Den Main-Charakter setzt der Benutzer selbst (`isMain`).
   - Damit lässt sich die Rollenwahl vorbelegen.
   - Rollen-Symbole (PNG) liegen im Roster unter `images/lootandorder/roles/`, Template `__lootAndOrderRoleIcon`.

## Offene Fragen (erst klären, dann planen)

1. Erbt `EventDateAction` von `AbstractDatabaseObjectAction`? Davon hängt ab, ob ein PHP-Listener auf die Aktion
   möglich ist.
2. Wie heißt die Teilnahmetabelle des Kalenders, und welche Werte hat die Entscheidung („ja“, „vielleicht“, „nein“)?
3. Lässt sich die Übersicht nach dem Speichern ohne Neuladen aktualisieren?
4. Gibt es auf der Zielseite schon Raid-Termine oder Kalender-Kategorien? Nicht geprüft.
5. Ort der Umsetzung: eigenes Paket, das Kalender und Roster voraussetzt, oder Teil des Rosters? Das entscheidet der
   Inhaber; nach den bisherigen Paketen spricht mehr für ein eigenes Paket.
6. Lokale Testbarkeit: Auf der lokalen Entwicklungsinstanz ist der Kalender nicht installiert. Der Download vom
   Paketserver scheiterte 2026-12-09 mit HTTP 401 (Lizenz). In der Cloud-Umgebung dieser Session war
   `update.woltlab.com` am 2026-12-13 als verbundener Dienst mit Zugangsdaten eingetragen; ob ein Download damit geht,
   ist nicht geprüft.

Entwurf aus §2.7, nicht freigegeben:
- Template-Listener mit Auswahlfeld.
- Eigenes JavaScript am `validate`-Ereignis speichert über einen eigenen RPC-Endpunkt in eine eigene Tabelle
  (Termin-Datum × Benutzer).
- Anzeige nur für Teilnehmer mit Entscheidung „ja“ oder „vielleicht“.
- Übersicht über `eventData` oder `eventBoxes`.
- Keine Änderung an Kalender-Dateien.

## Regeln, die in dieser Session galten

- **Freigaben:** Jede Änderung, Installation oder Speicherung auf Testinstanz und Zielseite braucht eine eigene,
  ausdrückliche Freigabe des Inhabers. Das gilt auch für nur lesende Zugriffe. Eine Freigabe gilt nur für die genannte
  Aktion.
- **Systeme und Zugänge:**
  - Testinstanz `https://woltlab.pf90.de`, Konto `claude_test`;
  - Zielseite `https://lootandorder.de`, Konto `lao_bot`;
  - Kennwörter nur über die Umgebungsvariablen `WSC_TEST_ADMIN_PASSWORD` und `WSC_TARGET_ADMIN_PASSWORD`, nie
    ausgeben;
  - Skripte unter `scripts/testenv/` mit `WSC_ADMIN_USER` und `WSC_ADMIN_PASSWORD`.
- **Schreibanfragen:** mindestens 20 s Abstand (`LO_POST_GAP_MS=20000`). Wiederholte Fehlanmeldungen auf der Zielseite
  vermeiden.
- **Wartungsmodus der Zielseite:** bewusst aus (Inhaber 2026-12-12); nicht ändern.
- **Lizenz:** Kalender- und Forum-Quelltexte von WoltLab **nicht ins Repository** übernehmen; nur lesen und das
  Ergebnis in eigenen Worten dokumentieren. Keine Core-Dateien ändern.
- **Datenschutz:**
  - keine echten Charakter- oder Benutzernamen in Repository, PR-Texten oder Artefakten;
  - von den Instanzen nur Zählwerte oder maskierte Werte ausgeben;
  - keine Screenshots von ACP-Bereichen mit Client-ID oder Secret.
- **Versionen und Releases:**
  - Paketinhalt geändert → Version erhöhen und Versionshinweise schreiben;
  - `releases/` erzeugt nur GitHub Actions, nie von Hand;
  - PR nur auf Auftrag;
  - CI-Lauf für PRs aus demselben Repository ist der Push-Lauf (`ci.yml`).
- **Bisheriger Ablauf je Version:** Plan → Entscheidungen des Inhabers → Umsetzung mit lokalen Tests (Logiktests,
  Ende-zu-Ende mit Playwright) → Testinstanz (Freigabe) → Abnahme → PR, Merge, Release → Zielseite (Freigabe).

## Hinweise zum Betrieb

- Cronjobs der Zielseite laufen nur bei Seitenaufrufen (O9, geprüft 2026-12-13).
- Eine Rollen-Übersicht sollte deshalb nicht von Cronjobs abhängen.
