# Bewerbungs-Paket „Loot & Order – Bewerbungen“

Viertes WoltLab-Paket neben Stil, Avatar-Paket und Roster-Paket. Umsetzung von Weg C nach dem Konzept
`docs/application-concept.md` (Entscheidungen E1–E12), Stufe 1 „Grundumfang“ (Konzept 6.8). Auftrag des Inhabers vom
2026-12-10: „Ja, Stufe 1 nach diesem Konzept umsetzen.“ Quelle `packages/applications/`, Build
`scripts/build-applications.sh`, Ausgabe `dist/applications/`.

Stand: **0.8.3 (Hinweis auf die Grenze von 5 Antworten je Stunde) gebaut, lokal getestet und auf der Testinstanz
installiert, vom Inhaber abgenommen, veröffentlicht (PR #76, Tag `applications-v0.8.3`) und auf der Zielseite installiert
(2026-12-27).** Davor: **0.8.2 (Porträt neben dem Armory-Titel) gebaut, lokal getestet und auf der Testinstanz
installiert, vom Inhaber abgenommen, veröffentlicht (PR #75, Tag `applications-v0.8.2`) und auf der Zielseite installiert
(2026-12-27).** Davor: **0.8.1 (Hinweis auf die Grenze von 3 Bewerbungen in 24 Stunden) gebaut, lokal getestet und auf der Testinstanz
installiert (2026-12-27).** Davor: **0.8.0 (Bearbeitungsseite: eine Spalte, Aktionen als Knopfzeile) gebaut und lokal getestet (2026-12-27, Abschnitt
„Versionshinweise 0.8.0“) und auf der Testinstanz installiert.** Davor: **0.7.1 (Battle.net-Logo auf dem Anmeldeknopf) gebaut und lokal getestet (2026-12-26).** Davor: **0.7.0 (gemeinsamer Anmeldebaustein, Verhalten unverändert) gebaut und lokal getestet (2026-12-26, Abschnitt
„Versionshinweise 0.7.0“).** Davor: **0.6.0 (Etappe 8: Bewerbungsliste als Karten auf dem Handy) lokal getestet und auf der Testinstanz installiert
(2026-12-26; Abschnitt „Versionshinweise 0.6.0“), braucht Roster 0.24.0; abgenommen („Ja“) und veröffentlicht am selben Tag (PR #72, Tag `applications-v0.6.0`).** Davor: **0.5.0 (Etappe 7: Export persönlicher Daten, Zusammenführen von Konten) gebaut und lokal getestet (2026-12-26;
Abschnitt „Versionshinweise 0.5.0“) und auf der Testinstanz installiert (`docs/roster-package.md` „Etappe 7 auf der
Testinstanz“); abgenommen, veröffentlicht (PR #71, Tag `applications-v0.5.0`) und auf der Zielseite installiert am 2026-12-26.** Davor: **0.4.3 (Abstände, Armory-Hinweis unter Stufe 10) gebaut und lokal getestet (2026-12-26; Abschnitte
„Versionshinweise 0.4.3“ und „Tests 0.4.3“) und auf der Testinstanz installiert (Abschnitt „0.4.3 auf der
Testinstanz“); vom Inhaber abgenommen am 2026-12-26 (Etappe 4); veröffentlicht am selben Tag
(PR #68, `releases/applications/0.4.3/`, Tag `applications-v0.4.3`, SHA-256 wie getestet). 0.4.0 bis
0.4.2 werden nicht einzeln veröffentlicht. Auf der Zielseite installiert am 2026-12-26
(Abschnitt „0.4.3 auf der Zielseite“).** Davor: **0.4.2 (Charaktere der Gilde im Hinweis als Liste mit Symbolen und Stufe) gebaut und lokal getestet (2026-12-26;
Abschnitte „Versionshinweise 0.4.2“ und „Tests 0.4.2“) und auf der Testinstanz installiert
(Abschnitt „0.4.2 auf der Testinstanz“); noch nicht abgenommen. 0.4.0 und 0.4.1 werden nicht
einzeln veröffentlicht, 0.4.2 enthält alles daraus.** Davor: **0.4.1 (Rückmeldung des Inhabers zu 0.4.0: Charaktere der Gilde nicht mehr zur Auswahl, Abstand über dem Knopf)
gebaut und lokal getestet (2026-12-26; Abschnitte „Versionshinweise 0.4.1“ und „Tests 0.4.1“) und auf der Testinstanz
installiert (Abschnitt „0.4.1 auf der Testinstanz“); noch nicht abgenommen.** Davor: **0.4.0 (Etappe 4: Link nicht mehr in der Adresse, 30 Tage Wartezeit nach einer Ablehnung, gleichzeitige
Entscheidungen, Armory im Hintergrund, Hinweis bei internen Kommentaren) gebaut und lokal getestet (2026-12-25;
Abschnitte „Versionshinweise 0.4.0“ und „Tests 0.4.0“) und auf der Testinstanz installiert (Abschnitt „0.4.0 auf der
Testinstanz“); noch nicht abgenommen.** Davor: **0.3.1 (Etappe 1: Benachrichtigungen, 30-Tage-Regel für jeden Status, Texte, Datenschutzhinweis) gebaut und lokal
getestet (2026-12-25; Abschnitte „Versionshinweise 0.3.1“ und „Tests 0.3.1“) und auf der Testinstanz
installiert (`docs/roster-package.md` „0.20.1 auf der Testinstanz“); abgenommen am 2026-12-25; veröffentlicht mit dem Merge
nach `main`; am selben Tag auf der Zielseite installiert (`docs/roster-package.md` „0.20.1 auf der Zielseite“).** Davor: **0.3.0 („Konto mit Battle.net anlegen“ auf der Statusseite angenommener Bewerbungen, E7) gebaut und lokal
getestet (2026-12-13; Abschnitte „Versionshinweise 0.3.0“ und „Tests 0.3.0“), braucht Roster 0.16.0; auf der
Testinstanz installiert (2026-12-13, Update von Paket 19; Abschnitt „0.3.0 auf der Testinstanz“), vom Inhaber
abgenommen (2026-12-13, mit Roster 0.16.2: „Abgenommen. PR öffnen, beobachten und mergen wenn grün“), veröffentlicht (PR #30,
`releases/applications/0.3.0/`, Tag `applications-v0.3.0`) und auf der Zielseite installiert (2026-12-13, Update von
Paket 14 von 0.2.3, nach Roster 0.16.2; Abschnitt „0.3.0 auf der Zielseite“).** Davor: **0.2.3 (Rollen-Symbole des Inhabers, Hinweis unter Stufe 10) gebaut und lokal getestet (2026-12-11; Abschnitte
„Versionshinweise 0.2.3“ und „Tests 0.2.3“), braucht Roster 0.9.0; beide auf der Testinstanz installiert (2026-12-11,
Update von Paket 19; Abschnitt „0.2.3 auf der Testinstanz“), vom Inhaber abgenommen (2026-12-11: „Roster 0.9.0 und Bewerbungen 0.2.3 abgenommen, PR vorbereiten“), veröffentlicht (PR #13,
`releases/applications/0.2.3/`, Tag `applications-v0.2.3`) und auf der Zielseite installiert (2026-12-11, Update von
Paket 14; Abschnitt „0.2.3 auf der Zielseite“).** Davor: **0.2.2 (Status-Schnellaktion in der Plakette der Detailseite) gebaut, lokal getestet und auf der Testinstanz
installiert (2026-12-11, Update von Paket 19; Abschnitt „0.2.2 auf der Testinstanz“), vom Inhaber abgenommen
(2026-12-11: „Bewerbungen 0.2.2 abgenommen, PR vorbereiten“) und veröffentlicht (PR #11, `releases/applications/0.2.2/`,
Tag `applications-v0.2.2`)**; braucht Roster 0.8.4 (mit PR #11 veröffentlicht). Auf der Zielseite war 0.2.2 installiert
(2026-12-11, Update von Paket 14 aus 0.1.2; Abschnitt „0.2.2 auf der Zielseite“). Die echte Anmeldung mit Battle.net hat der Inhaber unter
0.1.0 bis zur Charakterauswahl durchlaufen (Abschnitt „Rückmeldung zu 0.1.0“).

- 0.1.0: Grundumfang (Konzept 6.8 Stufe 1).
- 0.1.1: Charaktere mit Vor- und Nachnamen.
- 0.1.2: Status als farbige Plakette (Badge) im Stil der Seite.
- 0.2.0: Stufe 2: Übernahme einer angenommenen Bewerbung ins Benutzerkonto (E13–E16) und Armory des Charakters (E17).
- 0.2.1: Link in der Erfolgsmeldung bricht auf dem Handy um; Klassen-, Volks- und Rollen-Symbole im Formular.
- 0.2.2: Status-Schnellaktion: Pfeil mit Auswahlmenü in der Status-Plakette der Detailseite.
- 0.2.3: Rollen-Symbole des Inhabers (aus Roster 0.9.0) im Formular und auf der Detailseite; Hinweis „Armory erst ab
  Stufe 10“.
- 0.3.0: Knopf „Konto mit Battle.net anlegen“ auf der Statusseite angenommener Bewerbungen (braucht Roster 0.16.0).
- 0.3.1: Benachrichtigungen beim Öffnen bestätigt, 30-Tage-Regel für jeden Status, Link zu den Regeln, eigener Satz für
  Bewerber.
- 0.4.0: persönlicher Link nur einmal sichtbar, Wartezeit nach einer Ablehnung, Schutz bei gleichzeitigen Entscheidungen,
  Armory im Hintergrund, interne Kommentare mit Benachrichtigung, Liste der Löschungen.
- 0.4.1: Charaktere, die schon in der Gilde sind, stehen nicht mehr zur Auswahl; kleinerer Abstand über „Mit Battle.net
  anmelden“.
- 0.4.3: Abstände auf Status- und Detailseite, richtiger Armory-Hinweis unter Stufe 10.
- 0.4.2: Charaktere der Gilde im Hinweis als Liste mit Symbolen und Stufe; Platzhalter für Völker ohne Symbol.

## 0.4.3 auf der Zielseite (2026-12-26)

Freigabe des Inhabers (2026-12-26): „Ja“ auf die Frage, ob Bewerbungen 0.4.3 und Winter 0.1.3 auf der Zielseite installiert
werden sollen. Archiv aus `releases/applications/0.4.3/`, Konto `lao_bot`, POST-Abstand 20 s. Keine Sicherung angelegt (dem
Inhaber vorher mitgeteilt).

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 09:19:25 | Vorher, nur lesend | Core 6.2.10, Bewerbungen 0.3.1, 0 Bewerbungen, Regeln-Link gesetzt, Standardtext, Protokoll nur `2026-12-24.txt` |
| 09:19:55–09:22:34 | Update Paket 14: 0.3.1 → 0.4.3 | `step=success`, 0 Seitenfehler |
| 09:25–09:27 | Nachher, nur lesend, nach dem Winter-Update | 8 Seiten als Gast (iPhone 13 und 1440 px) alle 200, keine Überbreite, 0 Skriptfehler; Satz zur Wartezeit sichtbar, Abstand über dem Knopf 20 px; Bewerbungsliste und Löschprotokoll 200 und leer; Regeln-Link unverändert; keine neue Protokolldatei |

Nicht geprüft: Anmeldung und Bewerbung auf der Zielseite (nur auf der Testinstanz mit echtem Konto); erster Lauf des
Bewerbungs-Cronjobs mit 0.4.3 dort (letzter Lauf 09:19:38 UTC, noch mit 0.3.1, erfolgreich).

## 0.4.3 auf der Testinstanz (2026-12-26)

Freigabe wie bei 0.4.2 („Ja, 0.4.2 und weitere Korrekturen installieren“). CI zu Commit `d751a56`: 14 von 14 Tests grün;
Archiv byte-gleich mit dem CI-Build.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 08:59:15–09:01:14 | Update Paket 19: 0.4.2 → 0.4.3 (`claude_test`, POST-Abstand 20 s) | `step=success`, 0 Seitenfehler |
| danach | Gast (iPhone 13) und Administrator, nur GET | Seiten 200, keine Überbreite, keine Protokolldatei. Bewerbung Nr. 3 nicht mehr vorhanden, ohne Eintrag im Löschprotokoll; vermutlich vom Bewerber zurückgezogen (vom Inhaber nicht ausdrücklich bestätigt). Lokal bleibt eine Bewerbung beim Update auf 0.4.3 erhalten |
| 09:07:43 | Inhaber mit echtem Battle.net-Konto: neue Bewerbung (Stufe 26) | „Alles korrekt, auch beim neu laden. Armory erscheint auch“ |
| 09:08:45 | `claude_test`, nur GET | Bewerbung Nr. 5 mit allen Angaben, Benachrichtigung vorhanden, Armory mit Bild, Ausrüstung, Werten, Talenten und Berufen, kein Schlüssel im HTML der Gilde, keine Protokolldatei |

**Abnahme (2026-12-26):** „Ja“ auf die Frage, ob Etappe 4 abgenommen ist und der PR mit Bewerbungen 0.4.3 und Winter 0.1.3 bei
grüner CI gemergt werden soll.

Offen (Roster-Paket, Vorschlag für Etappe 5): Unter der Armory einer Bewerbung steht „etwa stündlich aufgefrischt“
(`wcf.lootandorder.armory.source`); für Bewerbungen gilt der Text darüber, alle 7 Tage.

## 0.4.2 auf der Testinstanz (2026-12-26)

Freigabe des Inhabers (2026-12-26, wörtlich): „Ja, 0.4.2 und weitere Korrekturen installieren“. Sie gilt für Korrekturen zu
Etappe 4 auf der Testinstanz, jeweils bei grüner CI; PR, Merge und Zielseite brauchen weiter eine eigene. Konto `claude_test`,
`LO_POST_GAP_MS=20000`. CI zu Commit `21437d5`: 14 von 14 Tests grün; Archiv byte-gleich mit dem CI-Build.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 08:28:49–08:30:47 | Update Paket 19: 0.4.1 → 0.4.2 | `step=success`, alle POST 200, 0 Seitenfehler |
| danach | Gast (iPhone 13) und Administrator, nur GET | Bewerbungsseite und Liste 200, keine Überbreite, keine Bewerbung vorhanden, keine Protokolldatei, 0 Skriptfehler |

**Rückmeldung des Inhabers (2026-12-26, iPhone, echtes Battle.net-Konto):** Liste der Gildencharaktere mit Symbolen richtig
(„Charakter Anzeige jetzt korrekt“), Bewerbung abgeschickt, Statusseite mit persönlichem Link erschienen. Beanstandet: zu
wenig Abstand über „Link kopieren“ → 0.4.3.

Nachgesehen (`claude_test`, nur GET, 08:43 UTC): Bewerbung Nr. 3 (Stufe 3, „Eingegangen“, 08:42:24 UTC) in der Liste und auf
der Detailseite, Benachrichtigung „Neue Bewerbung“ vorhanden, kein Schlüssel im HTML der Gilde, keine Protokolldatei.
Armory-Abruf im Hintergrund gelaufen, Ergebnis „kein Profil“ (Charakter unter Stufe 10).

Nicht geprüft: Link nach dem Neuladen weg und über den kopierten Link wieder erreichbar (echtes Konto), Armory mit Inhalt
(braucht einen Charakter ab Stufe 10).

## 0.4.1 auf der Testinstanz (2026-12-26)

Freigabe des Inhabers (2026-12-26): „Ja“ auf die Frage nach der Installation von 0.4.1, sobald die CI grün ist. Konto
`claude_test`, `LO_POST_GAP_MS=20000`. CI zu Commit `b528be1`: 14 von 14 Tests grün; Archiv byte-gleich mit dem CI-Build.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 08:02:15–08:04:14 | Update Paket 19: 0.4.0 → 0.4.1 | `step=success`, alle POST 200, 0 Seitenfehler |
| danach | Gast, iPhone 13 | Bewerbungsseite 200, Abstand über dem Knopf 20 px, keine Überbreite, 0 Skriptfehler |
| danach | Administrator, nur GET | Liste 200, keine Bewerbung vorhanden; keine Protokolldatei; 0 Skriptfehler |

**Rückmeldung des Inhabers (2026-12-26, iPhone, echtes Battle.net-Konto):** Die Charaktere der Gilde (zwei) stehen richtig im
Hinweis und fehlen in der Auswahl. Wunsch: dort auch als Liste mit den Symbolen von Volk und Klasse und der aktuellen Stufe →
0.4.2. Nachgesehen 08:13 UTC: noch keine Bewerbung vorhanden.

Nicht geprüft (braucht eine echte Battle.net-Anmeldung): Absenden, einmalige Anzeige des
Links, Armory im Hintergrund.

## 0.4.0 auf der Testinstanz (2026-12-25)

Freigabe des Inhabers (2026-12-25, wörtlich): „Ja und ja“ auf die Fragen nach dem neuen Satz im Datenschutzhinweis und nach
der Installation auf der Testinstanz, sobald die CI grün ist. Konto `claude_test`, `LO_POST_GAP_MS=20000`. CI zu Commit
`e33bef5`: 14 von 14 Tests grün; Archiv byte-gleich mit dem CI-Build (Prüfsumme in den Versionshinweisen).

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 21:39:11 | Vorher, nach der Anmeldung nur GET | Bewerbungen 0.3.1 (19), Roster 0.21.0 (18), Core 6.2.10; kein eigener Datenschutzhinweis im ACP; 1 Bewerbung |
| 21:42:26–21:45:06 | Update Paket 19: 0.3.1 → 0.4.0 | `step=success`, alle POST 200, 0 Seitenfehler |
| danach | Gast, iPhone 13 | Bewerbungsseite 200 mit dem neuen Satz, keine Überbreite; Statusseite ohne Zugriff 403 mit Hinweis; ungültiger Link 404 |
| danach | Administrator, nur GET | Liste 200 mit „Gelöschte Bewerbungen“ (keine); Detailseite 200; neues Ereignis in den Benachrichtigungseinstellungen; 0 Skriptfehler; kein neuer Eintrag im Fehlerprotokoll |

**Rückmeldung des Inhabers (2026-12-26, iPhone, privates Fenster, echtes Battle.net-Konto):** Anmeldung, Auswahl mit acht
Charakteren und Datenschutzhinweis in Ordnung. Zwei Punkte, umgesetzt in 0.4.1: Der Knopf „Mit Battle.net anmelden“ steht zu
weit vom Text entfernt; Charaktere, die schon in der Gilde sind, sollen nicht zur Auswahl stehen, mit Hinweis. Die alte
Testbewerbung hat der Inhaber gelöscht; „Gelöschte Bewerbungen“ zeigt sie mit Status und Person. Nachgesehen 07:43 UTC:
Es liegt keine neue Bewerbung vor, das Absenden mit echtem Konto ist also noch nicht geprüft.

Nicht geprüft: einmalige Anzeige des Links und Abruf der Armory im Hintergrund auf
dieser Instanz. Der Bewerbungs-Cronjob läuft mit 0.4.0 (2026-12-26, 07:00:19 und 07:39:19 UTC), kein Protokolleintrag.

## 0.2.3 auf der Zielseite (2026-12-11)

Freigabe: „Roster 0.9.0 und Bewerbungen 0.2.3 auf der Zielseite installieren“ (2026-12-11). Update auf
`https://lootandorder.de` mit `scripts/testenv/install-package.cjs`, Anmeldung `lao_bot`, `LO_POST_GAP_MS=20000`, direkt
nach Roster 0.9.0 (`docs/roster-package.md` „0.9.0 auf der Zielseite“). Archiv aus `releases/applications/0.2.3/`,
SHA-256 gegen `SHA256SUMS` geprüft (`a0e16583…`, gleich dem auf der Testinstanz installierten Archiv).

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 11:47:42–11:49:54 | Update Paket 14: 0.2.2 → 0.2.3 | 7 POST (Anmeldung, Hochladen, 5 Installationsschritte; alle protokollierten Antworten HTTP 200); `step=success`; Paketliste danach 0.2.3; keine Seitenfehler |
| 11:50–11:53 | Administrator, nur GET | Liste der Bewerbungen 200, 0 Bewerbungen; Formular 200; 0 Skriptfehler, 0 HTTP-Fehler |

Nicht geprüft: Rollen-Symbole im Formular und auf der Detailseite, Hinweis unter Stufe 10 (keine Bewerbung vorhanden,
die Charakterauswahl braucht eine echte Battle.net-Anmeldung). Der Bewerbungs-Cronjob (Löschfristen, Auffrischung) läuft
im Wartungsmodus nicht (Befund in `docs/roster-package.md` „0.9.0 auf der Zielseite“).

## 0.3.0 auf der Zielseite (2026-12-13)

Freigabe und Ablauf mit Roster 0.16.2: `docs/roster-package.md` „0.16.2 auf der Zielseite“. Archiv aus
`releases/applications/0.3.0/`, `sha256sum -c` OK, SHA-256 `d351bfdd…` = abgenommenes Archiv. Erst nach dem Roster
installiert (Voraussetzung Roster ≥ 0.16.0). Update von Paket 14 (0.2.3 → 0.3.0) 18:28:06–18:30:05 UTC, alle POST 200,
`step=success`, Paketliste 0.3.0, 0 Seitenfehler. Nicht geprüft: der Knopf „Konto mit Battle.net anlegen“ (braucht eine
angenommene Bewerbung).

## 0.3.0 auf der Testinstanz (2026-12-13)

Freigabe: „D8 bleibt ohne Filter. Installation auf der Testinstanz ist freigegeben.“ Zusammen mit Roster 0.16.0 (Nachweis und Zeiten in
`docs/roster-package.md`, „0.16.0 auf der Testinstanz“). Update Paket 19: 0.2.3 → 0.3.0 (15:32:07–15:34:11 UTC),
`step=success`, 0 Seitenfehler. Der Knopf „Konto mit Battle.net anlegen“ erscheint erst, wenn im Roster die Option
„Anmeldung mit Battle.net erlauben“ an ist (dort aus); auf der Testinstanz nicht geprüft, weil das eine angenommene
Bewerbung mit gültigem Link bräuchte.

## 0.2.3 auf der Testinstanz (2026-12-11)

Freigabe: „Ja, auf der Testinstanz installieren“ (2026-12-11). Archiv aus dem CI-Lauf 48771013278 (Commit `40dcab2`),
SHA-256 `a0e16583…` = lokal getesteter Build (46 420 Byte). Konto `claude_test`, `LO_POST_GAP_MS=20000`. Vorher Roster
0.9.0 installiert (Abschnitt „0.9.0 auf der Testinstanz“ in `docs/roster-package.md`).

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 11:18:04–11:20:17 | `install-package.cjs` (Paket 19: 0.2.2 → 0.2.3) | 7 POST (Anmeldung, Hochladen, 5 Installationsschritte) mit HTTP 200, `step=success`; Paketliste 0.2.3; 0 Seitenfehler |
| 11:21 | `claude_test`, nur GET | Liste 200 (1 Bewerbung); Detailseite 200: gewünschte Rolle als Liste `lootAndOrderApplicationRoles` mit PNG-Symbol `damage-32.png` und Beschriftung „Schaden“, 0 kaputte Bilder; Formular 200; 0 Skriptfehler, **0 POST nach der Anmeldung** |

Nicht geprüft auf der Testinstanz: Rollen-Symbole und der Hinweis „Armory erst ab Stufe 10“ in der Charakterauswahl des
Formulars. Die Auswahl erscheint erst nach einer Battle.net-Anmeldung, also nur mit einem echten Konto (lokal belegt,
Tests 0.2.3).

## 0.2.2 auf der Zielseite (2026-12-11)

Freigabe: „Roster 0.8.4 und Bewerbungen 0.2.2 auf der Zielseite installieren“ (2026-12-11). Update auf
`https://lootandorder.de` mit `scripts/testenv/install-package.cjs`, Anmeldung `lao_bot`, `LO_POST_GAP_MS=20000`, direkt
nach Roster 0.8.4 (`docs/roster-package.md` „0.8.4 auf der Zielseite“). Archiv aus `releases/applications/0.2.2/`,
SHA-256 gegen `SHA256SUMS` geprüft (`1decf618…`).

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 09:11:35–09:14:47 | Update Paket 14: 0.1.2 → 0.2.2 (direkt, ohne 0.2.0 und 0.2.1) | 10 POST (Anmeldung, Hochladen, 8 Installationsschritte; alle protokollierten Antworten HTTP 200); `step=success`; Paketliste danach 0.2.2; keine Seitenfehler (die Paketbeschreibung passt in die Spalte, vgl. Befund 0.2.0) |
| 09:15 | Gast, nur GET | HTTP 503 auf allen Frontend-Seiten: **Wartungsmodus** (Vorlage `offline`, „Die Seite befindet sich zurzeit im Wartungsmodus.“), wie am 2026-12-10 hinterlassen; nicht ausgeschaltet |
| 09:16–09:17 | Administrator, nur GET | „Bewerbung“ 200 mit Anmelde-Verweis zu Battle.net; Liste der Bewerbungen 200, 0 Bewerbungen; 0 Skriptfehler, 0 HTTP-5xx |
| 09:17 | ACP-Cronjobs (nur lesen) | Bewerbungs-Cronjob mit der Beschreibung aus 0.2.0 („… frischt Charakterdaten und Armory offener Bewerbungen auf …“), stündlich zur Minute 48 |
| 09:35:55–09:37:19 | Gastprüfung bei kurz abgeschaltetem Wartungsmodus (Freigabe: „Ja, kurz ausschalten für die Gastprüfung, danach wieder einschalten“) | Startseite 200 mit Verweis „Bewerbung einreichen“; „Bewerbung“ 200 mit Anmelde-Verweis zu Battle.net, kein Hinweis auf fehlende Zugangsdaten; Liste der Bewerbungen als Gast 403; Armory-Bild einer Bewerbung ohne Berechtigung 404; 0 Skriptfehler, 0 HTTP-5xx, 0 fremde Hosts |

Lese-Skripte mit Sperre für jeden POST außer der ACP-Anmeldung. Im ersten Prüflauf (09:15) wurde ein POST aus dem
Frontend der angemeldeten Sitzung gesperrt; welcher, hat das Skript nicht festgehalten (im zweiten Lauf mit
Protokollierung trat keiner auf). In der Gastprüfung war der einzige gesperrte POST `/background-queue-perform/`, der
Anstoß der Hintergrund-Warteschlange des Core bei Seitenaufrufen; vermutlich war das auch der POST im ersten Lauf
(nicht belegt).

Wartungsmodus (ACP → Optionen → Allgemein, Reiter „Wartungsmodus“), neues Skript
`scripts/testenv/set-offline-mode.cjs`: aus 09:35:55, wieder an 09:37:19 UTC; jeweils neu geladen und nachgelesen
(0 bzw. 1), Startseite als Gast danach 200 bzw. 503 mit der Vorlage `offline` und dem bisherigen Text. Gespeichert wurde
das Formular unverändert bis auf `offline` (wie am 2026-12-10). Zwei Versuche davor (09:32 und 09:35) brachen in meinem
Skript **vor** dem Speichern ab: Das Feld liegt in einem ausgeblendeten Reiter, und die Radiofelder liegen im Stil
außerhalb des sichtbaren Bereichs. Ein Versuch, wieder einzuschalten, brach ebenfalls vor dem Speichern ab (falsche ID
`offline_yes` angenommen, richtig ist `offline`). Dadurch war der Wartungsmodus von 09:35:55 bis 09:37:19 aus, statt
nur während der Prüfung (09:36:06–09:36:41). Das Skript bedient jetzt das Label, wählt das Feld über seinen Wert und
speichert nur, wenn das Feld danach den gewünschten Wert hat; lokal geprüft (ein, erneut ein ohne Änderung, aus).

Nicht geprüft: Status-Schnellaktion, Übernahme und Armory einer Bewerbung (es gibt auf der Zielseite keine Bewerbung;
keine Testbewerbung ohne gesonderte Freigabe).

## 0.2.2 auf der Testinstanz (2026-12-11)

Freigabe: „ja, installieren“ (2026-12-11). Archiv aus dem CI-Lauf 48738443496 (Commit `b629113`), SHA-256 `1decf618…` =
lokal getesteter Build. Konto `claude_test`, `LO_POST_GAP_MS=20000`.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 07:43:30–07:45:42 | `install-package.cjs` (Paket 19: 0.2.1 → 0.2.2) | POST 200, `step=success`; Paketliste 0.2.2; 0 Seitenfehler |
| 07:46 | `claude_test`, nur GET; Menü nur geöffnet, nichts ausgewählt | Liste 200, Plakette dort unverändert (`span`); Detailseite der Testbewerbung 200: Plakette mit Pfeil (Status „Eingegangen“, 28 px), normale Plakette im Kopf ersetzt; Menü mit In Prüfung, Angenommen, Abgelehnt, Rückfrage bei Annehmen/Ablehnen; Formulare unter „Aktionen“ vorhanden; iPhone 13: Plakette endet bei 226 px, kein waagrechtes Scrollen; 0 Skriptfehler, 0 HTTP-Fehler, **0 POST nach der Anmeldung** |

Kein Status geändert. `claude_test` darf dem Bewerber schreiben (Nachrichtenformular vorhanden), aber die
vorbereiteten Texte für Annahme und Ablehnung sind auf der Testinstanz leer (Länge 0, ACP-Optionen unverändert). Der
Dialog zeigt das Häkchen „Vorbereitete Nachricht …“ daher erst, wenn im ACP ein Text eingetragen ist; ohne Text ändert
er nur den Status.

Befund beim Prüfen (Core-Verhalten, nicht geändert): Wird das Menü **mit der Maus** geöffnet, schließt Escape es nicht.
`WoltLabSuite/Core/Ui/Dropdown/Simple` setzt bei Mausklicks `disableAutoFocus`, der Fokus bleibt auf dem Umschalter,
und Escape wird nur ausgewertet, wenn ein Menüeintrag den Fokus hat; das gilt für alle einfachen Dropdowns des Core.
Mit der Maus schließt ein Klick daneben (lokal geprüft), mit der Tastatur Escape (Tests 0.2.2).

### Annahme und Übernahme durch den Inhaber; Aktivierungsmail (2026-12-11, geprüft 07:57–08:00 UTC, nur GET)

Der Inhaber hat seine Testbewerbung angenommen und über den Statuslink „Konto anlegen und Bewerbung übernehmen“ ein
Konto registriert.

- **Bewerbung:** Status „Angenommen“; Verlauf „Bewerbung eingegangen – Angenommen – In ein Benutzerkonto übernommen“;
  Hinweis „Übernommen in das Benutzerkonto …“, Charakterdaten und Armory entfernt (E16). Übernahme mit
  Registrierung damit auf der Testinstanz belegt.
- **Konto:** neue Benutzer-ID 9, registriert am 2026-12-11, **nicht aktiviert**, E-Mail nicht bestätigt
  (ACP-Benutzerliste `data-enabled=false`, `data-email-confirmed=false`). Aktivierung laut Option
  „Benutzer aktiviert sich durch E-Mail-Bestätigung“ (`REGISTER_ACTIVATION_METHOD` = 1).
- **Aktivierungsmail:** vom Core erzeugt und **nicht zugestellt**. E-Mail-Protokoll des ACP (einziger Eintrag der
  Instanz): Betreff „Aktivierung der Reg…“ (der Core kürzt im Protokoll auf 20 Zeichen), Empfänger = Konto 9, erzeugt
  2026-12-11 08:53:26 MEZ, Status **„Vorübergehendes Problem“**, Meldung **`mail() returned false`**.
  Versandart `php` (PHP-Funktion `mail()`, `sendmail_path = /usr/sbin/sendmail -t -i`, `mail` nicht in
  `disable_functions`), Parameter `-f` mit der Absenderadresse eingeschaltet; die Absenderadresse liegt nicht unter
  der Domain der Website.
- **Einordnung:** `PhpEmailTransport` meldet `mail() returned false`, wenn der Aufruf des Mailprogramms des Servers
  scheitert. Warum, steht nur in den Protokollen des Servers (nicht lesbar). Mögliche Ursachen, nicht belegt: Das
  Mailprogramm lehnt die Absenderadresse mit `-f` ab, oder es funktioniert in diesem Hosting nicht. Das Paket ist
  nicht beteiligt: `RegisterForm::save()` schickt die Mail vor dem Ereignis `saved`, in dem
  `LootAndOrderApplicationRegisterListener` die Bewerbung übernimmt, und das Protokoll zeigt, dass die Mail erzeugt
  und versucht wurde. Da es der einzige Eintrag im Protokoll ist (Aufbewahrung 30 Tage, Instanz seit 2026-12-07),
  ist auf der Testinstanz bisher kein Mailversand belegt; Benachrichtigungen per E-Mail (auch des Pakets) sind
  ebenso betroffen.
- **Wiederholung:** Der Core versucht die Zustellung bis zu 25-mal mit wachsenden Abständen (15 min, 45 min, 1 h,
  2 h, … bis 24 h; `EmailDeliveryBackgroundJob`). Wird der Versand repariert, kann die Mail noch ankommen.

### Konto 9 freigeschaltet; SMTP-Versand (2026-12-11, 08:01–08:03 UTC)

Freigabe: „Ja, Konto 9 freischalten“ (2026-12-11). Der Inhaber hatte die Versandart inzwischen auf SMTP umgestellt.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 08:01:17 | ACP-Benutzerliste → Konto 9 → „Aktivieren“ (`UserAction::enable`, 1 POST `ajax-proxy`, HTTP 200) | `data-enabled` false → true; „E-Mail bestätigt“ bleibt false (bei Aktivierung durch E-Mail setzt `enable` sie nicht); 0 Skriptfehler |
| 08:01:15 (Zeit des Protokolleintrags) | Core erzeugt die Mail „Benutzerkonto … wurde freigeschaltet“ (`email_adminActivation`) | E-Mail-Protokoll Eintrag 2, „Wartend“ |
| 08:02:38 | Frontend-Seite aufgerufen; die Seite löste die Hintergrund-Warteschlange selbst aus (`background-queue-perform`, HTTP 200) | Eintrag 2 **„Endgültig fehlgeschlagen“**: SMTP-Antwort **553 5.7.1 „Sender address rejected: not owned by user“** auf `RCPT TO` |

**Ursache belegt:** Der SMTP-Server nimmt nur Absenderadressen an, die dem angemeldeten SMTP-Benutzer gehören. In den
ACP-Optionen ist die Absenderadresse nicht gleich dem SMTP-Benutzer und liegt nicht unter dessen Domain (Vergleich nur
als Ja/Nein ausgelesen; Port 587, Verschlüsselung `encrypt`). Abhilfe: im ACP (Optionen → Allgemein → E-Mail) als
Absenderadresse die Adresse des SMTP-Kontos oder eine Adresse eintragen, die diesem Konto gehört (Alias). Ein
SMTP-Fehler der Klasse 5xx ist endgültig: Der Core versucht solche Mails nicht erneut (Eintrag 2 ist verloren). Die
Aktivierungsmail (Eintrag 1, noch „Vorübergehendes Problem“ vom `mail()`-Versuch) ist für den nächsten Versuch fällig
und scheitert mit derselben Einstellung ebenso endgültig; nach der Freischaltung wird sie nicht mehr gebraucht.

### Absenderadresse angepasst (2026-12-11, 08:14–08:16 UTC)

Der Inhaber hat die Absenderadresse angepasst. Prüfung: Absenderadresse = SMTP-Benutzer (vorher nein). Warteschlange
um 08:15:06 einmal über einen Frontend-Seitenaufruf ausgelöst (`background-queue-perform`, HTTP 200): Die
Aktivierungsmail (Eintrag 1) ist beim fälligen Wiederholungsversuch über SMTP ebenfalls mit **553 5.7.1** endgültig
gescheitert. Die abgelehnte Absenderadresse in der Meldung ist **nicht** die aktuelle (auch andere Domain; Vergleich nur
als Ja/Nein). Grund: `Email::getSender()` übernimmt `MAIL_FROM_ADDRESS` beim Erzeugen der Mail, und der
Warteschlangen-Auftrag behält diesen Absender bei jedem Versuch. Die Korrektur wirkt nur auf neu erzeugte Mails und ist
damit noch nicht geprüft; dafür braucht es eine neue Mail.

### Testmail an Konto 9 (2026-12-11, 08:18–08:21 UTC)

Freigabe: „Ja, Testmail an Konto 9 schicken“ (2026-12-11). ACP „E-Mail senden“ (`UserMailForm`, `user-mail/&id=9`),
Empfängerfeld vor dem Absenden geprüft (genau 1 Empfänger), Betreff „Testmail (Loot & Order)“, Text ohne Inhalt von
Belang. 3 POST im Abstand von 20 s (08:18:48 Formular, 08:19:08 und 08:19:28 Worker), Worker 100 %, 0 Skriptfehler.

Ergebnis im E-Mail-Protokoll: Eintrag 3, erzeugt 09:19:29 MEZ, Betreff „Testmail (Loot & Or…“, Empfänger-Link auf
Benutzer 9, Status **„Versand erfolgt“**, Antwort des SMTP-Servers **„2.0.0 Ok: queued as …“**. Der SMTP-Versand mit der
angepassten Absenderadresse ist damit belegt. Der Inhaber hat bestätigt: „Testmail ist angekommen“ (2026-12-11).

### E-Mail-Bestätigung für Konto 9 (2026-12-11, 08:23 UTC)

Freigabe: „Ja, E-Mail-Bestätigung für Konto 9 setzen“ (2026-12-11). ACP-Benutzerliste → Konto 9 → „E-Mail-Adresse
bestätigen“ (`UserAction::confirmEmail`, 1 POST `ajax-proxy`, HTTP 200): `data-email-confirmed` false → true, Konto
weiter aktiv, 0 Skriptfehler. Nebenwirkung des Core: `confirmEmail` ruft bei Aktivierung ohne Administrator
anschließend `enable()` auf, das erneut die Mail „Benutzerkonto … wurde freigeschaltet“ erzeugt (E-Mail-Protokoll
Eintrag 4, 09:23:16 MEZ, zunächst „Wartend“; beim nächsten Abarbeiten der Warteschlange durch einen Seitenaufruf
verschickt, von mir nicht ausgelöst). Stand 08:26 UTC: Eintrag 4 „Versand erfolgt“ („2.0.0 Ok: queued as …“); der
Inhaber hat die Ankunft bestätigt („Jetzt kam die Mail an“). Die Verzögerung kam daher, dass die Warteschlange erst bei
einem Seitenaufruf läuft (`BootstrapFrontend`: etwa jeder zehnte Aufruf oder erzwungen in der erzeugenden Sitzung).

## Versionshinweise 0.8.3 (2026-12-27)

Fortsetzung von 0.8.1 für die Statusseite. Freigabe des Inhabers am 2026-12-27: „Hinweis mit Uhrzeit auch für Antworten der Bewerber
umsetzen“. Die Grenze bleibt: 5 Antworten je Stunde je Internetanschluss oder Benutzerkonto.

- **Grenze erreicht:** Statt des Antwortfelds steht dort ein Hinweis mit dem Zeitpunkt der nächsten möglichen Antwort, auf die volle Minute
  aufgerundet. Er erscheint gleich nach der fünften Antwort.
- **Grenze erst beim Schreiben erreicht** (zweiter Tab, gemeinsamer Anschluss): Meldung im Formular statt der allgemeinen Fehlerseite, der Text
  bleibt stehen.
- **Sprungziel:** Nach dem Absenden öffnet sich die Seite beim Antwortfeld, auch bei anderen Eingabefehlern. Vorher stand man am Anfang der langen
  Seite und sah die Meldung nicht. `scroll-margin-top` hält die Überschrift unter der festen Kopfleiste frei.
- `ApplicationService`: eine gemeinsame Berechnung für beide Grenzen (`getNextApplicationTime()`, `getNextReplyTime()`).
- Paket 59 949 Byte, SHA-256 `80a21962fd0e0f9e9419224251d07537799edee160027788fce299f779226f7e`.
- Tests (lokal, Core 6.2.9): `e2e-local.cjs` 66 (vorher 59), `application-store-test.php` 73 (vorher 70), `privacy` grün. Update 0.8.2 → 0.8.3
  ohne Seitenfehler. Von Hand: deutsche und englische Texte für Gast und Benutzer, Sprungziele bei 768 und 1440 px.

### 0.8.3 auf der Testinstanz (2026-12-27)

Freigabe des Inhabers: „Ja, 0.8.3 auf der Testinstanz installieren“. CI zu Commit `6587446`: 23 von 23 Tests grün, Archiv byte-gleich mit dem
CI-Build. Konto `claude_test`, `LO_POST_GAP_MS=20000`.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 10:21:11 | Vorher, nur GET | Bewerbungen 0.8.2, keine Bewerbung, Fehlerprotokoll leer |
| 10:29:55–10:31:54 | Update Paket 19: 0.8.2 → 0.8.3 | `step=success`, 0 Seitenfehler |
| 10:32:12–10:33:02 | Nachher, nur GET | 31 Seitenaufrufe ohne Befund, neue Stilregeln im CSS, Fehlerprotokoll leer, 0 Skriptfehler |

Abgenommen vom Inhaber am 2026-12-27: „Alles gepasst, 0.8.3 abgenommen, PR mergen und auf Zielseite installieren“.

### 0.8.3 auf der Zielseite (2026-12-27)

Veröffentlicht mit PR #76 (Merge `11d2d60`, Release-Commit `dbba47f`). Installiert wurde das Archiv aus `releases/applications/0.8.3/` (SHA-256 wie
getestet). Konto `lao_bot`, `LO_POST_GAP_MS=20000`.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 10:45:44 | Vorher, nur GET | Bewerbungen 0.8.2, keine Bewerbung; im Fehlerprotokoll nur der bekannte Eintrag vom 2026-12-24 |
| 10:47:40–10:49:39 | Update Paket 14: 0.8.2 → 0.8.3 | `step=success`, 0 Seitenfehler |
| 10:50:01–10:50:56 | Nachher, nur GET, ohne Cronjob-Aufrufe | 31 Seitenaufrufe ohne Befund, neue Stilregeln im CSS, kein neuer Eintrag im Fehlerprotokoll, 0 Skriptfehler |

Den Hinweis selbst hat der Inhaber auf der Testinstanz geprüft; auf der Zielseite gibt es keine Bewerbung.

## Versionshinweise 0.8.2 (2026-12-27)

Fund des Inhabers am iPhone mit einer echten Bewerbung auf der Testinstanz („Am Armory ist oben links ein Icon. Was soll das sein?“).
Freigabe am 2026-12-27 („Ja“ auf die Frage nach Korrektur und Installation bei grünem Prüflauf).

- **Porträt neben „Armory“** auf Status- und Bearbeitungsseite: Der Text daneben drückte den Rahmen zusammen. Gemessen 16 px bei 320, 21 px bei
  390, 44 px bei 768 und 55 px bei 1024 px Breite statt 64 px. Jetzt immer 64 × 64 px (`flex: 0 0 auto`).
- Der Kopf stammt aus 0.2.0. Lokal fiel der Fehler nicht auf, weil die Testdaten kein Porträt hatten.
- Paket 59 441 Byte, SHA-256 `4c7b02f1077f4a7585faf28542db702b6e06f844a257d8742ecf1b708e55c44e`.
- Tests: `e2e-local.cjs` 59 (vorher 57), neu die Größe des Porträts bei fünf Breiten auf beiden Seiten. Gegenprobe mit 0.8.1: 2 Fehler.
  `application-store` und `privacy` grün, Update 0.8.1 → 0.8.2 ohne Seitenfehler.
- Bearbeitungsseite aus 0.8.0 mit der echten Bewerbung Nr. 6 geprüft (nur GET, 390, 768 und 1440 px): Angaben, Armory und Aktionen
  vollständig, keine Überbreite, 0 kaputte Bilder, 0 Skriptfehler.

### 0.8.2 auf der Testinstanz (2026-12-27)

CI zu Commit `ad7cd1e`: 23 von 23 Tests grün, Archiv byte-gleich mit dem CI-Build. Konto `claude_test`, `LO_POST_GAP_MS=20000`.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 09:54:22–09:56:21 | Update Paket 19: 0.8.1 → 0.8.2 | `step=success`, 0 Seitenfehler |
| danach | Bewerbung Nr. 6, nur GET | Porträt 64 × 64 px bei 320, 390, 430, 600, 768 und 1024 px; Angaben, Armory und Aktionen vollständig |
| bis 09:57:49 | Übrige Seiten, nur GET | 31 Seitenaufrufe ohne Befund, Fehlerprotokoll leer, 0 Skriptfehler |

Abgenommen vom Inhaber am 2026-12-27 nach Prüfung am iPhone (Porträt auf der Statusseite, Bearbeitungsseite mit Aktionen, Nachricht der
Gilde an den Bewerber): „Hat alles gepasst. Abgenommen. PR öffnen, bei Grün mergen und danach auf der Zielseite installieren“. Das
gilt für 0.8.0 bis 0.8.2.

### 0.8.2 auf der Zielseite (2026-12-27)

Veröffentlicht mit PR #75 (Merge `47d91be`, Release-Commit `bb7acbb`); 0.8.0 und 0.8.1 werden nicht einzeln veröffentlicht. Installiert wurde das
Archiv aus `releases/applications/0.8.2/` (SHA-256 wie getestet). Konto `lao_bot`, `LO_POST_GAP_MS=20000`.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 10:02:48 | Vorher, nur GET | Bewerbungen 0.7.1, Roster 0.26.1, keine Bewerbung; im Fehlerprotokoll nur der bekannte Eintrag vom 2026-12-24 |
| 10:03:04–10:05:03 | Update Paket 14: 0.7.1 → 0.8.2 | `step=success`, alle POST 200, 0 Seitenfehler |
| 10:05:24–10:06:18 | Nachher, nur GET | 31 Seitenaufrufe ohne Befund, neue Stilregeln im CSS, kein neuer Eintrag im Fehlerprotokoll, 0 Skriptfehler |

Die Bearbeitungsseite ist auf der Zielseite nicht mit einer Bewerbung geprüft, weil es dort keine gibt. Die Seitenaufrufe der Nachprüfung können
um 10:05 und 10:06 Uhr UTC zusätzliche Cronjob-Läufe ausgelöst haben.

## Versionshinweise 0.8.1 (2026-12-27)

Anlass: Der Inhaber stieß auf der Testinstanz beim Absenden auf „Sie haben zu viele Aktionen dieser Art ausgeführt“ (Testbewerbungen vom
Vortag). Freigabe am 2026-12-27: „Ja, Hinweis als Bewerbungen 0.8.1 umsetzen“. Die Grenze bleibt: 3 Bewerbungen in 24 Stunden je
Internetanschluss (IPv4-Adresse bzw. IPv6-Netz /64, Core) oder Benutzerkonto.

- **Vor dem Ausfüllen:** Die Seite „Bewerbung“ nennt die Grenze und den Zeitpunkt der nächsten möglichen Bewerbung, auf die volle Minute
  aufgerundet. Das Formular leitet bis dahin dorthin zurück. Die Anmeldung mit Battle.net bleibt offen: Wer sich schon beworben hat,
  bekommt darüber wie bisher einen neuen Link.
- **Grenze erst während des Ausfüllens erreicht:** Meldung im Formular statt Fehlerseite; Texte und Auswahl bleiben stehen. Der
  irreführende Kasten „Anmeldung“ der Fehlerseite entfällt.
- **Nicht geändert:** Antworten auf der Statusseite (höchstens 5 je Stunde) nutzen weiter die allgemeine Meldung des Core (geändert in 0.8.3).
- Paket 59 395 Byte, SHA-256 `75c1a7031870ec81c25b0cdfed381831fd40c58264ed0d0202b2f25fdd300b40`.
- Tests (lokal, Core 6.2.9): `application-store-test.php` 70 (vorher 65), `e2e-local.cjs` 57 (vorher 49), `privacy` grün. Update 0.8.0 →
  0.8.1 ohne Seitenfehler. Von Hand: angemeldeter Benutzer und englische Fassung.
- **Fehler vor der Auslieferung gefunden:** `{lang}` mit festem Namen in einem Sprachtext derselben Kategorie führt zu Fehler 500 auf jeder
  Seite („Circular dependency detected“), obwohl die Installation Erfolg meldet. Behoben; `scripts/ci/lint.sh` weist solche Texte
  in allen Paketen jetzt ab.
- **Testumgebung:** `privacy` schwankte lokal (1 von 4 Läufen grün): Apache las bis zu 2 s lang alte Cache-Dateien aus dem OPcache, wenn
  ein Test Daten über die Kommandozeile anlegt. `opcache.revalidate_freq = 0` in `setup-native.sh`; danach 6 von 6 grün.

### 0.8.1 auf der Testinstanz (2026-12-27)

Freigabe des Inhabers („Ja“ auf die Frage nach der Installation bei grünem Prüflauf). CI zu Commit `767a726`: 23 von 23 Tests grün, Archiv
byte-gleich mit dem CI-Build. Konto `claude_test`, `LO_POST_GAP_MS=20000`.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 09:02:15 | Vorher, nur GET | Bewerbungen 0.8.0, keine Bewerbung, Fehlerprotokoll leer |
| 09:15:17–09:17:16 | Update Paket 19: 0.8.0 → 0.8.1 | `step=success`, 0 Seitenfehler |
| ab 09:17:35 | Nachher, nur GET | 31 Seitenaufrufe ohne Befund, Fehlerprotokoll leer, 0 Skriptfehler |

Offen: Hinweis auf die Grenze am echten iPhone; Bearbeitungsseite (0.8.0) mit einer echten Bewerbung.

## Versionshinweise 0.8.0 (2026-12-27)

Detailseite der Gilde neu gegliedert. Anlass: Frage des Inhabers zum zurückgestellten Entwurf „Bewerbungsseite mit zwei Spalten“. Freigabe
am 2026-12-27: „Ja, eine Spalte als Bewerbungen 0.8.0 umsetzen“.

- **Warum keine zwei Spalten:** Der alte Entwurf entstand mit einer Bewerbung ohne Armory. Mit vollem Armory (Fixture m01) schnitt er
  bei 1280 px 12 von 19 Gegenstandsnamen ab, bei 1440 px 6. Eine Mischform mit Armory in voller Breite ließ Leerräume
  neben ungleich hohen Kästen (Inhaber: „Es wirkt sehr zerstückelt“).
- **Aktionen** stehen oben als eine Knopfzeile. „Annehmen“, „Ablehnen“ und „Löschen“ öffnen ihr Formular darunter, immer nur
  eines; die Knöpfe bleiben an ihrem Platz. „In Prüfung nehmen“ wirkt wie bisher sofort.
- **Angaben:** Charakter und Angaben in einem Kasten, kurze Angaben nebeneinander. Der Name steht nur noch im Seitentitel.
- **Nachrichten:** Verlauf und Eingabefeld in einem Kasten. Danach Verlauf und interne Kommentare wie bisher.
- **Unverändert:** Formular und Statusseite des Bewerbers, Rechte, Bestätigung, Sicherheitstoken und Schutz bei gleichzeitigen
  Entscheidungen (`LootAndOrderApplicationManageAction` ohne Änderung), Statusfeld oben auf der Seite.
- Der Hinweis im Statusfeld verweist auf „Aktionen“ ohne „weiter unten“.

| Seitenhöhe mit vollem Armory (lokal) | 0.7.1 | 0.8.0 |
|---|---|---|
| 1440 px | 5436 px | 3919 px (−28 %) |
| 390 px | 6130 px | 4902 px (−20 %) |

- Paket 58 443 Byte, SHA-256 `e980c0bb981a969fe494b63a93f9a52ebc10d3e1d61b9ea2496bce1d2d690961`.
- Tests (lokal, Core 6.2.9): Update 0.7.1 → 0.8.0 ohne Seitenfehler, vorhandene Bewerbung erhalten. `e2e-local.cjs` 49 (vorher 42): neu
  Reihenfolge der Kästen, gleiche Höhe der Angaben, Knopfzeile, nur ein offenes Formular, feste Knöpfe, iPhone-Breite, Nachricht der Gilde,
  Statusseite ohne Aktionen. `application-store` und `privacy` grün.
- Von Hand geprüft: nur ansehen, nur löschen, Status ohne Löschrecht, ohne Nachrichtenrecht; alle vier Status; Charakterdaten
  abgelaufen; übernommene Bewerbung; 320, 390, 768, 1280 und 1440 px ohne Überbreite, 0 Skriptfehler.
- Offen: Safari auf einem echten iPhone.

### 0.8.0 auf der Testinstanz (2026-12-27)

Freigabe des Inhabers („Ja“ auf die Frage nach der Installation bei grünem Prüflauf). CI zu Commit `a846ad2`: 23 von 23 Tests grün, Archiv
byte-gleich mit dem CI-Build. Konto `claude_test`, `LO_POST_GAP_MS=20000`.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 08:29:18 | Vorher, nur GET | Bewerbungen 0.7.1, Roster 0.26.1, keine Bewerbung, Fehlerprotokoll leer |
| 08:32:37–08:34:35 | Update Paket 19: 0.7.1 → 0.8.0 | `step=success`, alle POST 200, 0 Seitenfehler |
| ab 08:34:51 | Nachher, nur GET | 31 Seitenaufrufe ohne Befund, neue Stilregeln im CSS der Seite, Fehlerprotokoll leer, 0 Skriptfehler |

Offen: Die neue Seite selbst ist dort noch nicht angesehen, weil es keine Bewerbung gibt.

## Versionshinweise 0.7.1 (2026-12-26)

- Der Knopf „Mit Battle.net anmelden“ auf der Bewerbungsseite zeigt links das Symbol `battle-net` des Core, wie der Knopf unter „Meine
  Charaktere“ (Roster 0.26.1). Freigabe des Inhabers am 2026-12-26 („Ja und ja“).
- Paket 57 505 Byte, SHA-256 `7d2b7abc1209ca528eefaf10a6147f8d11b901718a11621998b9260d3b1f5930`.
- Tests: `e2e-local.cjs` 42 (vorher 41). Gegenprobe mit 0.7.0: 1 Fehler.

## Versionshinweise 0.7.0 (2026-12-26)

Etappe 9 (`docs/guild-plugins-open-items.md` O10), Befunde K12 und K8. **Keine sichtbare Änderung.**

- **Anmeldung mit Battle.net:** Die Bewerbung nutzt jetzt den Anmeldebaustein des Roster-Pakets (`TBattleNetOauth`) statt einer
  eigenen Kopie. Rücksprungadresse, Rechte (`openid wow.profile`) und Ablauf bleiben gleich; im Blizzard-Portal ist nichts zu ändern.
- **Setzt Roster 0.26.0 voraus:** zuerst Roster, dann Bewerbungen aktualisieren.
- `ApplicationService` geteilt (537 → 347 Zeilen): `ApplicationNotifications` (Benachrichtigungen) und `ApplicationDeletion` (Löschen,
  Löschvermerke, Wartezeit).
- Paket 57 497 Byte, SHA-256 `847f3ad0e9bd1b411f3afef9e4bedcb49ea237707d2c40b54a7dec74eba9fcd8`.
- Tests: neu `application-login-test.php` (39): Tausch des Codes, Reihenfolge und Zahl der Abrufe, Fraktionsfilter, Übernahme ins
  Benutzerkonto, Empfänger der Benachrichtigungen. Unverändert `application-store-test.php` (65) und `e2e-local.cjs` (41).

## Versionshinweise 0.6.0 (2026-12-26)

Etappe 8 (`docs/guild-plugins-open-items.md` O10), Entwurf der Karten vom Inhaber freigegeben am 2026-12-26 („Ja“).

- **Bewerbungsliste als Karten auf dem Handy (S1)** mit dem Stil ab 1.1.0; der Status steht oben rechts.
- **Voraussetzung:** Roster ab 0.24.0 (bisher 0.16.0), daher Roster zuerst aktualisieren.
- Paket 57 729 Byte, SHA-256 `3cc9a1280cc0daf50c83697d08a1a13c7467d0fd43addc5bed8993cae7db00b9`.
- Tests und Testinstanz: `docs/release-notes.md` „1.1.0“.

## Versionshinweise 0.5.0 (2026-12-26)

Etappe 7 (`docs/guild-plugins-open-items.md` O10), freigegeben am 2026-12-26.

- **Export persönlicher Daten (Q1):** Umfang im Abschnitt „Export persönlicher Daten“.
- **Konten zusammenführen (Q1):** Bewerbungen, Nachrichten, Verlauf und Löschvermerke gehen auf das Zielkonto über. Haben mehrere
  der Konten eine Bewerbung, bleiben alle erhalten; der Bewerber sieht auf seiner Seite die neuere. Interne Kommentare überträgt
  der Core selbst.
- **Grenze:** Eine Bewerbung ohne Benutzerkonto hängt nur über die Prüfsumme am Battle.net-Konto. Fällt dieses beim Zusammenführen
  weg (`docs/roster-package.md` „Versionshinweise 0.23.0“), bleibt sie bestehen und über ihren Link erreichbar, steht aber nicht
  mehr im Export des Zielkontos.
- Paket 57 580 Byte, SHA-256 `6606a8873b3abde8072ef64126680b43cf0c6910cb91e8ff7c943fa08436f6ad`.
- Tests: `docs/roster-package.md` „Tests Etappe 7“.

## Versionshinweise 0.4.3 (2026-12-26)

Rückmeldung des Inhabers zu 0.4.2 und Befunde der Prüfung danach.

- **Persönlicher Link:** Zwischen Text, Link und „Link kopieren“ je 12 px (vorher 0; der Core setzt Absätze auf 0).
- **Detailseite, Aktionen:** „Annehmen“ und „Ablehnen“ mit 30 px Abstand zum Knopf davor (eigener Befund).
- **Armory-Hinweis unter Stufe 10:** nennt die Stufe als Grund statt „länger nicht gespielt“ (eigener Befund). Dass es erst ab
  Stufe 10 ein Profil gibt, ist Angabe des Inhabers (0.2.3).
- **Sprache:** 1 neue Phrase (de, en). Keine Datenbankänderung. Update über `fromversion="0.*"`.
- Paket (lokaler Build) 55 683 Byte, SHA-256 `a32b6618a96b41e71941b12265b70f6447481389569bde4458f4e66a84babcb3`
  (= lokal installiert und getestet).

## Tests 0.4.3 (lokal, 2026-12-26)

| Prüfung | Ergebnis |
|---|---|
| Build | alle Prüfungen ohne Fehler |
| `tests/applications/e2e-local.cjs` | **41/41** (vorher 38); neu: Abstände am Link und bei den Aktionen, Armory-Hinweis bei Stufe 3 und 10 |
| Gegenprobe Abstand am Link mit 0.4.2 | Prüfung rot (0 und 0 px) |

## Versionshinweise 0.4.2 (2026-12-26)

Wunsch des Inhabers zu 0.4.1 auf der Testinstanz (2026-12-26).

- **Charaktere der Gilde als Liste:** Der Hinweis zeigt sie wie die Auswahl darunter, mit Klassen- und Volks-Symbol, Name, Stufe,
  Klasse und Volk; ebenso auf der Seite „Bewerbung“, wenn alle in der Gilde sind. Die Stufe stammt aus der Antwort von Blizzard
  bei der Anmeldung, nicht aus dem Roster. Gemeinsamer Code: `ApplicationCharacterOptions`.
- **Platzhalter für Völker ohne Symbol** (Himmelsgeborene, Nachtelf), gestrichelt wie im Gilden-Roster. Für diese Völker ist auf
  Blizzards Bildserver kein Symbol bekannt (`CharacterArmory::RACE_ICONS`, geprüft 2026-12-11).
- **Sprache:** 2 Phrasen geändert (de, en). Keine Datenbankänderung. Update über `fromversion="0.*"`.
- Paket (lokaler Build) 55 494 Byte, SHA-256 `a0a1193c87d8f83eaaae49e38a631928328aa0d69ae5b05e6275f826f4ceefe6`
  (= lokal installiert und getestet).

## Tests 0.4.2 (lokal, 2026-12-26)

| Prüfung | Ergebnis |
|---|---|
| Build | `application-rules-test` 69/69; 169 Phrasen je Sprache |
| `tests/applications/e2e-local.cjs` | **38/38** (vorher 37); prüft Text, Titel und Laden beider Symbole je Zeile sowie den Platzhalter |
| Bildschirmfotos iPhone 13 | Liste im Hinweis und auf der Seite „Bewerbung“ bündig, keine Überbreite |

## Versionshinweise 0.4.1 (2026-12-26)

Rückmeldung des Inhabers zu 0.4.0 auf der Testinstanz (2026-12-26).

- **Charaktere, die schon in der Gilde sind, stehen nicht mehr zur Auswahl.** Ein Hinweis über der Auswahl nennt ihre Namen.
  Sind alle passenden Charaktere in der Gilde, erscheint statt des Formulars ein Hinweis auf der Seite „Bewerbung“. Geprüft
  wird beim Öffnen und beim Absenden. Grundlage ist der letzte Gildenabgleich (`CharacterStore::getGuildCharacterIDs()`,
  Roster ab 0.16.0): Wer gerade erst beigetreten ist, fehlt dort bis zum nächsten Lauf; wer ausgetreten ist, zählt mit Roster
  0.21.0 noch mindestens sechs Stunden als Mitglied. Mit anderen Charakteren kann sich ein Mitglied weiterhin bewerben.
- **Abstand über „Mit Battle.net anmelden“** 20 statt 44 px (14 px unter dem letzten Absatz + 30 px des Core).
- **Sprache:** 2 neue Phrasen (de, en). Keine Datenbankänderung. Update über `fromversion="0.*"`.
- Paket (lokaler Build) 54 944 Byte, SHA-256 `7c7d071eb54049864dfd516730f16dd79ee9811cfa45c9eaf705997ba8b50189`
  (= lokal installiert und getestet).

## Tests 0.4.1 (lokal, 2026-12-26)

| Prüfung | Ergebnis |
|---|---|
| Build | `application-rules-test` 69/69 (vorher 65); 169 Phrasen je Sprache |
| `tests/applications/e2e-local.cjs` | **37/37** (vorher 30); mit 0.3.1 → 0.4.1 aktualisiert. Mit 0.4.0 sind 6 der 7 neuen Prüfungen rot (die siebte, „Hinweis nur einmal“, kann dort nicht scheitern) |
| Manipulierte Auswahl eines Gildenmitglieds beim Absenden | abgelehnt, keine Bewerbung angelegt |
| Abstand, gemessen bei 390 und 1280 px | 20 px (0.4.0: 44 und 45 px) |

Im ersten Gesamtlauf brach der Browsertest einmal ab: Die verzögerte Weiterleitung nach einem Statuswechsel (Core, Meldeseite)
unterbrach einen späteren Aufruf des Tests. Der Test folgt ihr jetzt sofort; danach dreimal lokal und in der CI grün. Das Paket
war nicht betroffen.

## Versionshinweise 0.4.0 (2026-12-25)

Etappe 4 nach der Prüfung vom 2026-12-25 (Befunde A1, A2, K9, K10, K11), Freigabe des Inhabers vom selben Tag: „Etappe 4
freigegeben“. Wartezeit: Entscheidung F4 (`docs/guild-plugins-open-items.md` O10).

- **Der persönliche Link steht nicht mehr in der Adresse (A1).** Die Statusseite prüft ihn einmal, merkt sich den Zugriff in
  der Sitzung und leitet auf eine Adresse mit der Nummer der Bewerbung weiter; Formulare und Weiterleitungen enthalten
  ihn auch nicht. Der Core speichert die Adresse jeder Anfrage in der Sitzungstabelle und bei Fehlern im Protokoll; dort
  taucht der Schlüssel nicht mehr auf. **Folgen für Bewerber:** Der Link erscheint nach dem Absenden genau einmal, mit
  Knopf „Link kopieren“; ein Lesezeichen der Seite reicht nicht. Nach zwei Stunden ohne Aktivität braucht ein Gast den
  Link wieder. Bestehende Links gelten weiter. Ein neuer Link oder die Übernahme beendet den alten Zugriff.
  Bleibt: Beim Öffnen des Links steht er einmal im Zugriffsprotokoll des Webservers; das Paket kann das nicht verhindern.
- **30 Tage Wartezeit nach einer Ablehnung (A2, F4).** Zurückziehen bleibt möglich. Von einer abgelehnten Bewerbung, die
  zurückgezogen oder von der Gilde gelöscht wird, bleiben bis 30 Tage nach der Ablehnung der Hash des Battle.net-Kontos und
  der Zeitpunkt (Tabelle `lootandorder_application_block`). Wer sich vorher neu bewerben will, sieht das Datum. Die
  Statusseite nennt es schon vor dem Zurückziehen. Soll jemand früher dürfen: Bewerbung vor dem Löschen in Prüfung nehmen.
- **Gleichzeitige Entscheidungen (K9).** Hat jemand den Status geändert, während die Seite bei einem anderen offen war, wird
  nichts überschrieben und keine Nachricht gesendet; ein Hinweis nennt Stand, Person und Zeit. Bis 0.3.1 galt der letzte Klick.
- **Armory im Hintergrund (K10).** Das Absenden wartet nicht mehr auf Blizzard. Die Statusseite sagt, dass der Abruf läuft;
  klappt er nicht, holt ihn der stündliche Cronjob nach.
- **Interne Kommentare (K11)** lösen eine Benachrichtigung aus (neues Ereignis „Interner Kommentar zu einer Bewerbung“, für
  alle mit dem Recht außer der schreibenden Person, abschaltbar) und zählen als Aktivität: Die Löschfrist von 90 Tagen für
  offene Bewerbungen beginnt neu.
- **Löschungen durch die Gilde (K11)** stehen 90 Tage auf der Seite „Bewerbungen“: Nummer, letzter Status, Person, Zeit,
  keine Inhalte und nichts zum Bewerber. Zurückgezogene Bewerbungen erscheinen dort nicht.
- **Datenschutzhinweis im Formular** (Vorgabetext, de und en) nennt die Wartezeit und was dafür gespeichert bleibt. Den
  neuen Satz hat der Inhaber am 2026-12-25 freigegeben; keine rechtliche Prüfung. Ein eigener Text im ACP geht vor.
- **Datenbank:** zwei neue Tabellen. **Sprache:** 14 neue Phrasen (de, en). Update über `fromversion="0.*"`.
- Paket (lokaler Build) 54 136 Byte, SHA-256 `b39d7eaa3a110393d6b6f80523f24c30ad34c001eff6e08d686ff8e8c62fa152`
  (= lokal installiert und getestet).

## Tests 0.4.0 (lokal, 2026-12-25)

| Prüfung | Ergebnis |
|---|---|
| Build | `application-rules-test` 65/65 (vorher 61); 167 Phrasen je Sprache |
| `tests/applications/application-store-test.php` (echte Datenbank, zurückgerollt) | **65/65** (vorher 16) |
| `tests/applications/e2e-local.cjs` (neu): Gast auf iPhone 13, zweiter Browser, Administrator mit zwei Fenstern | **30/30** (auch der Kopierknopf), keine Skriptfehler, keine Überbreite |
| Absenden, während die Verbindung zu Blizzard hängt | 0.3.1: nach 10 s noch keine Antwort; 0.4.0: 0,3 s |
| Gegenproben: 11 gezielte Rückbauten im Datenbanktest, 1 im Browsertest | alle rot |
| Update 0.3.1 → 0.4.0 | ohne Seitenfehler |

Beim Schreiben gefunden: Auch die Klassen- und Volks-Symbole des Formulars fragten beim Absenden bei Blizzard an; das
Formular holt sie jetzt nur noch beim Öffnen.

Nicht geprüft: echte Anmeldung mit Battle.net (der Rückweg ist ohne Blizzard geprüft), Captcha (lokal keines), Zustellung der Benachrichtigung per E-Mail.

## Versionshinweise 0.3.1 (2026-12-25)

Etappe 1 nach der Prüfung vom 2026-12-25 (Befunde R1, A3, A4, K13), Freigabe des Inhabers vom selben Tag: „Zu 1: ja,
freigegeben“. Übrige Etappen und Entscheidungen: `docs/guild-plugins-open-items.md` O10.

- **Datenschutzhinweis im Formular vollständig (A5).** Der Vorgabetext nannte nicht alle gespeicherten Daten. Der neue
  Text (zwei Absätze, de und en) nennt auch Armory und Bilder, Nachrichten, interne Kommentare, Verlauf, Benutzerkonto,
  den Hash des Battle.net-Kontos und den Eintrag der Flood Control des Core (Hash, 31 Tage) sowie alle Fristen. Vom
  Inhaber freigegeben am 2026-12-25 (F1: „Zu 1: ja“); keine rechtliche Prüfung. **Ein eigener Text im ACP geht vor**:
  auf Testinstanz und Zielseite prüfen, ob einer gesetzt ist.
- **Benachrichtigungen werden beim Öffnen der Bewerbung bestätigt (A3).** Bis 0.3.0 blieben sie offen, und der Core legt
  zu einer offenen Benachrichtigung keine zweite an: Weitere Antworten fielen nicht auf. Bestätigt wird nur für den
  aktuellen Benutzer und nur diese Bewerbung (`ApplicationService::confirmNotifications()`).
- **30-Tage-Regel für jeden Status (A4).** Charakterdaten ohne Auffrischung verschwinden nach 30 Tagen auch bei
  angenommenen und abgelehnten Bewerbungen. Bis 0.3.0 galt das nur für offene; die Daten konnten dadurch bis rund 60 Tage
  alt werden (30 Tage bis zur Entscheidung, 30 Tage bis zur Löschung). Name, Freitext, Nachrichten und Status bleiben.
- **Texte im Formular und auf der Statusseite (K13):** neue Option „Link zu den Regeln im Bewerbungsformular“ (ACP →
  Optionen → Loot & Order → Bewerbungen, Vorgabe leer). Ist sie gesetzt, verweist das Häkchen „Gildeninfo & Regeln“ in
  einem neuen Tab darauf. Über den Nachrichten steht für Bewerber ein eigener Satz statt des Texts für die Gilde.
- **Statusschlüssel, Zugangstoken und Konto-ID nicht mehr in der Aufrufkette des Fehlerprotokolls (R1),** wie Roster
  0.20.1. Das Token im API-Client schützt erst Roster 0.20.1; die Mindestversion 0.16.0 bleibt, weil der Code auch mit
  älteren läuft. Beide Pakete zusammen aktualisieren.
- **Sprache:** 3 neue Phrasen (de, en), 3 geändert. Keine Datenbankänderung. Update über `fromversion="0.*"`.
- Paket (lokaler Build) 48 551 Byte, SHA-256 `35b291550961c880013549c464d8abd6b5dd5f7f355ad94a40de0332ab146c2c`
  (= lokal installiert und getestet).

## Tests 0.3.1 (lokal, 2026-12-25)

Zusammen mit Roster 0.20.1 (`docs/roster-package.md` „Tests 0.20.1“).

| Prüfung | Ergebnis |
|---|---|
| Build | `application-rules-test` 61/61 (vorher 57); 153 Phrasen je Sprache; neue Prüfung: jedes Ereignis aus `userNotificationEvent.xml` wird beim Öffnen bestätigt |
| `tests/applications/application-store-test.php` (neu, echte Datenbank, alles zurückgerollt) | **16/16**; vor der Änderung 4 Fehlschläge (A3: 2, A4: 2) |
| Browser (Gast und Administrator): Bewerbung absenden, Antwort, Öffnen, zweite Antwort, Texte, Häkchen mit und ohne Link, ACP-Option | 13/13, keine Skriptfehler; zwei Antworten mit Öffnen dazwischen ergeben zwei Benachrichtigungen |
| Datenschutzhinweis | beide Absätze mit 10 px Abstand, 1280 und 390 px deutsch, 1280 px englisch, ohne Überbreite |
| Update 0.3.0 → 0.3.1 (endgültiges Archiv), Deinstallation; Neuinstallation (Stand vor A5) | ohne Seitenfehler |

Einmal aufgefallen, nicht wiederholbar: Direkt nach der Installation landete der Browsertest auf der Startseite der
Bewerbung statt im Formular. Laut Zugriffsprotokoll lief zur selben Sekunde der Hintergrundaufruf der Cronjobs; vermutlich
hat er die gerade gesetzte Charakterauswahl in der Sitzung überschrieben. Im Test liegen zwischen beiden Aufrufen
Millisekunden, bei einer echten Anmeldung mit Battle.net Sekunden. Folge wäre eine zweite Anmeldung, kein Datenverlust.

Nicht geprüft: Captcha (lokal keines eingestellt).

## Versionshinweise 0.3.0 (2026-12-13)

D6 aus `docs/battlenet-login-plan.md` (4.4, entschieden 2026-12-12). Auftrag des Inhabers (2026-12-13): „Ja, Roster
und Bewerbungen umsetzen.“

- **Knopf „Konto mit Battle.net anlegen“** auf der Statusseite einer angenommenen Bewerbung neben „Konto anlegen“, nur
  für Gäste und nur, wenn im Roster die Option „Anmeldung mit Battle.net erlauben“ an ist und die API-Zugangsdaten
  eingetragen sind (`LootAndOrderBattleNetAuthAction::isLoginEnabled()`).
- **Ablauf:** Die Übernahme-Aktion merkt die Bewerbung in der Sitzung wie bei „Konto anlegen“ (E13), setzt das Ziel
  nach der Anmeldung auf die Statusseite mit Link und leitet zur Anmeldung mit Battle.net des Rosters weiter.
  Unbekanntes Battle.net-Konto → Registrierung mit Battle.net (Roster 0.16.0) → Übernahme wie bisher, danach
  Weiterleitung auf die Statusseite ohne Link (der Link ist nach der Übernahme ungültig). Gehört das Battle.net-Konto
  schon zu einem Benutzer, wird er angemeldet und landet auf der Statusseite, wo er die Übernahme wie jeder angemeldete
  Benutzer bestätigt. Bei ausgeschalteter Option lehnt die Aktion ab (Meldung `claim.error.battleNetDisabled`).
- **Gemerkte Übernahme wird bei einer Anmeldung verworfen** (Core-Ereignis `UserLoggedIn`; die Registrierung löst es
  nicht aus). Sonst bliebe sie in der Sitzung, und eine spätere Registrierung im selben Browser hätte die Bewerbung
  übernommen. Das gilt auch für „Konto anlegen“ mit anschließender Anmeldung mit Kennwort.
- **Sprache:** 2 neue Phrasen (de, en). Keine Datenbankänderung. Voraussetzung Roster 0.16.0 (`package.xml`,
  Build-Prüfung angepasst; die Build-Prüfung verlangt außerdem die Anmeldeaktion im Roster-Quelltext).
- Paket (lokaler Build) 47 279 Byte, SHA-256 `d351bfdd3ae61ddd1a0bb88e2aaec8caab81ee673571c200bfa748fe4d8379da`
  (reproduzierbar, nach den Tests erneut gebaut).

## Tests 0.3.0 (lokal, 2026-12-13)

Zusammen mit Roster 0.16.0 auf der lokalen Instanz (Aufbau, Prüfskript und Zurücksetzen: `docs/roster-package.md`,
„Tests 0.16.0“). Update 0.2.3 → 0.3.0 über das ACP: `step=success`, keine Seitenfehler.

| Prüfung | Ergebnis |
|---|---|
| Build (`scripts/build-applications.sh`) | XSD, PHP-Syntax, `application-rules` 57/57, 150 Phrasen je Sprache; Voraussetzung Roster 0.16.0 geprüft |
| Ende-zu-Ende (Teil der 73/73 aus Roster „Tests 0.16.0“) | Gast auf der Statusseite sieht „Konto mit Battle.net anlegen“; Klick merkt die Bewerbung und führt über die Anmeldeaktion zu Battle.net; unbekanntes Konto → Registrierung; Konto mit Battle.net angelegt; Bewerbung vom neuen Konto übernommen (E13 unverändert); Ziel danach Statusseite ohne Link; Statusseite über das Konto erreichbar; „Konto anlegen“, dann Anmeldung mit Kennwort: Bewerbung nicht übernommen, gemerkte Übernahme verworfen |
| Oberfläche | beide Knöpfe auf dem iPhone 13 ohne Überbreite, keine Skriptfehler auf der Statusseite |

Nicht geprüft: Knopf und Meldung bei ausgeschalteter Option (Bedingung ist dieselbe Prüfung, die in Roster „Tests
0.16.0“ die Registrierung bei ausgeschalteter Option ablehnt); bestehendes Battle.net-Konto über diesen Knopf
(Anmeldung selbst ist im Roster geprüft); Testinstanz und Zielseite.

## Versionshinweise 0.2.3 (2026-12-11)

Wunsch des Inhabers vom 2026-12-11: „Im Repo liegen noch Icons für Heiler, Tank und DD. Diese sollen die bestehenden
Icons in der Bewerbung ersetzen.“ Zur Armory in der Bewerbung: „dafür wird nur mindestens LVL10 vorausgesetzt“; Plan
freigegeben „mit Hinweis ab Stufe 10“.

- **Rollen-Symbole:** Die PNG des Inhabers (mit Roster 0.9.0 ausgeliefert, Template `__lootAndOrderRoleIcon`)
  ersetzen die Font-Awesome-Symbole des Core (`shield-halved`, `kit-medical`, `burst`) im Formular (24 px). Neu auch
  auf der Detailseite der Gilde in der Zeile „Gewünschte Rolle“ (Symbol und Name je Rolle). Die Liste zeigt die Rollen
  weiter als Text. `ApplicationRules::ROLE_ICONS` entfällt.
- **Hinweis unter Stufe 10:** Charaktere unter Stufe 10 tragen im Formular den Zusatz „Armory erst ab Stufe 10“
  (`ApplicationRules::ARMORY_MIN_LEVEL`) und bleiben wählbar. Grundlage ist die Aussage des Inhabers, dass das
  offizielle Armory erst ab Stufe 10 ein Profil anlegt, „dass dann vermutlich über die API abrufbar ist“ – **nicht
  selbst geprüft** (`docs/blizzard-api-forever.md` Abschnitt 7).
- **Voraussetzung:** Roster ab 0.9.0 (`requiredpackage minversion="0.9.0"`).
- **Build:** prüft, dass `ApplicationRules::ROLES` mit `GameData::ROLES` des Rosters übereinstimmt, dass alle 6 PNG und
  das Template im Roster-Paket liegen und dass die Voraussetzung 0.9.0 lautet.
- Neue Sprachvariable `wcf.lootandorder.application.characterOption.armoryMinLevel` (de/en).
- Paket (lokaler Build) 46 420 Byte, SHA-256 `a0e16583cf3d044605e98f878992f6115a09e94bc90c06da184a3b1f99f46629`.

## Tests 0.2.3 (lokal, 2026-12-11)

Lokale Instanz mit Core 6.2.9 und Roster 0.9.0; Update 0.2.2 → 0.2.3 `step=success`. Die Charakterauswahl der
Battle.net-Anmeldung setzte ein Hilfsskript, das nur während der Tests in der lokalen Instanz lag und danach gelöscht
wurde (erfundene Charaktere „Testeins“, Stufe 5, und „Testzwei“, Stufe 17).

| Prüfung | Ergebnis |
|---|---|
| Formular als Gast (1440 px, iPhone 13) und als Administrator, 24/24 | Hinweis nur bei Stufe 5; 3 Rollen-PNG (32 px geladen, Anzeige 24 px), kein Font-Awesome-Symbol bei den Rollen; keine Überbreite; 0 Skript- und HTTP-Fehler |
| Detailseite einer vorhandenen Bewerbung (Heiler) | Zeile „Gewünschte Rolle“ mit Heiler-Symbol und Text |
| Liste | Rollen als Text wie bisher |
| Build | Regeltest 57/57, Sprachvariablen 148/148, SCSS kompiliert, neue Prüfungen grün |

**Nicht geprüft:** echte Battle.net-Anmeldung (nur mit synthetischer Auswahl in der Sitzung); ob das Armory unter
Stufe 10 wirklich fehlt; Safari auf einem echten iPhone.

## Versionshinweise 0.2.2 (2026-12-11)

Wunsch des Inhabers vom 2026-12-11 (mit Bildschirmfoto der Detailseite): „Quick Actions im Status Badge. Im Status
Badge sollte für die Admins und Offiziere, Rollen die Bewerbungen bearbeiten dürfen, ein Pfeil mit Dropdown in der
rechten Seite des Badges sein um per Quick Action den Status zu ändern.“

- **Wer:** nur mit dem Recht „Kann Status ändern“ (`mod.lootandorder.canChangeApplicationStatus`; auf der Testinstanz
  Administratoren, Moderatoren und Offiziere). Alle anderen sehen die Plakette wie bisher; die Statusseite des
  Bewerbers und die Liste sind unverändert.
- **Wo:** Plakette im Kopf der Detailseite der Gilde. Rechts in der Plakette ein abgetrennter Pfeil
  (`chevron-down`, Font Awesome des Core); die ganze Plakette öffnet das Menü, damit die Fläche auf dem Handy groß
  genug ist. Menü (Dropdown des Core, `WoltLabSuite/Core/Ui/Dropdown/Simple`): In Prüfung, Angenommen, Abgelehnt mit
  farbigem Punkt; der aktuelle Status ist markiert und bewirkt nichts. „Eingegangen“ ist kein Ziel (wie bisher,
  `ApplicationRules::canChangeStatus`).
- **Ablauf:** „In Prüfung“ wird sofort gespeichert (wie die Schaltfläche unter „Aktionen“, ohne Nachricht).
  „Angenommen“ und „Abgelehnt“ fragen nach (Bestätigungsdialog des Core, `confirmationFactory().custom()`); ist ein
  vorbereiteter Text im ACP hinterlegt und darf der Benutzer dem Bewerber schreiben, zeigt der Dialog den Text und
  ein vorbelegtes Häkchen „Vorbereitete Nachricht an den Bewerber senden“ (wie das Formular unter „Aktionen“). Eine
  eigene Nachricht schreibt man weiterhin unter „Aktionen“; darauf weist der Dialog hin.
- **Technik:** Kein neuer Server-Code für das Speichern: Die Schnellaktion sendet dasselbe POST-Formular mit
  Sicherheitstoken an `LootAndOrderApplicationManageAction` (`do=status`), die Rechte und Regeln dort gelten
  unverändert. Der Core gibt die Beschreibung im Seitenkopf als `<p>` aus; ein `<ul>` darin wäre ungültig und würde
  vom Browser aus dem Absatz geschoben. Plakette mit Menü stehen deshalb in einem `<template>` und ersetzen per
  Skript die normale Plakette; ohne JavaScript bleibt die normale Plakette, die Aktionen unten funktionieren weiter.
- Build: Die Prüfung der Sprachvariablen kennt die zusammengesetzten Namen `…status.quick.confirm.accepted|rejected`.

## Tests 0.2.2 (lokal, 2026-12-11)

Lokale Instanz mit Core 6.2.9, Roster 0.8.4; Update 0.2.1 → 0.2.2 `step=success`. Erfundene Bewerbungen (M01, M02).
Für die Tests vorübergehend gesetzt und danach zurückgesetzt: vorbereitete Texte für Annahme/Ablehnung (lokal leer)
und „Kann Bewerbungen sehen“ für eine lokale Testgruppe ohne „Kann Status ändern“; Stil Loot & Order 1.0.2 aus
`releases/` (Prüfsumme gleich) für die Darstellungsprüfung installiert und wieder deinstalliert.

| Prüfung | Ergebnis |
|---|---|
| Administrator, 1440 px (Core-Stil und Loot-&-Order-Stil) | 30/30: Plakette ist Schaltfläche mit Pfeil, `aria-haspopup`/`aria-expanded`, `aria-label` „Status ändern: …“; Menü mit 3 Zielen; „In Prüfung“ ohne Rückfrage gespeichert (Verlauf +1, keine Nachricht); Klick auf den aktuellen Status ohne Wirkung; „Bewerbung annehmen?“ mit vorbelegtem Häkchen und Vorschau (Zeilenumbruch erhalten); Abbrechen ändert nichts; Annehmen ohne Häkchen: Status ohne Nachricht; Ablehnen mit Häkchen: Nachricht = vorbereiteter Text; Verlauf vollständig; 0 Skriptfehler, 0 HTTP-Fehler |
| iPhone 13 (Emulation) | Plakette 28 px hoch, innerhalb 390 px; Menü innerhalb des Bildschirms; kein waagrechtes Scrollen |
| Tastatur | Enter öffnet, Fokus auf dem aktuellen Status; Escape schließt, Fokus zurück auf der Plakette; Pfeiltasten + Enter wählt einen Eintrag und speichert |
| Benutzer ohne „Kann Status ändern“ | 7/7: normale Plakette, kein Menü, kein Formular, kein Template |
| Ohne JavaScript | 7/7: normale Plakette, Template inert, Absatz im Seitenkopf vollständig |
| Formular „Ablehnen“ unter „Aktionen“, Liste | vorbelegt, eigener Text gespeichert; Plaketten der Liste unverändert |
| Build | Regeltest 57/57, Sprachvariablen 147/147, SCSS kompiliert; Archiv 45 914 B, SHA-256 `1decf618…` (= getestete Installation) |

Beim Testen gefunden und behoben: `line-height: inherit` auf der Schaltfläche machte die Plakette 31 statt 28 px hoch
(höher als die normale Plakette); entfernt, beide jetzt 27,9 px. Der hellblaue Schleier über der Plakette in der
iPhone-Emulation war die Touch-Hervorhebung von Chromium (`-webkit-tap-highlight-color`), nach 1,5 s verschwunden;
kein Stil des Pakets.

**Nicht geprüft:** Safari auf einem echten iPhone; der vorhandene Ende-zu-Ende-Test aus 0.2.0 lief nicht (sein
Hilfsskript liegt nicht mehr in der lokalen Instanz; ein Fehlstart löschte die lokalen Testbewerbungen, danach neu
angelegt). Die unveränderten Formulare unter „Aktionen“ sind einzeln geprüft (oben).

## 0.2.1 auf der Testinstanz (2026-12-11)

Freigabe: „Ja“ (2026-12-11). Archiv aus dem CI-Lauf 48731606409 (Commit `e886cc9`), SHA-256 `06599dc0…` = lokaler
Build. Konto `claude_test`, `LO_POST_GAP_MS=20000`. Vorher Roster 0.8.4 (`docs/roster-package.md`).

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 07:07:07–07:09:16 | `install-package.cjs` (Paket 19: 0.2.0 → 0.2.1) | 7 POST; Paketliste danach (GET) 0.2.1, ebenso Roster 0.8.4, Stil 1.0.2, Avatare 1.1.0 |
| 07:10 | Gast, nur GET | „Bewerbung“ 200; Statusseite mit falschem Schlüssel 404; Armory-Bild ohne Berechtigung 404 |
| 07:10 | `claude_test`, nur GET | Liste 200, **0 Bewerbungen** (am 2026-12-10 noch 1, angenommen); Ergebnis des Wartungslaufs mit „Armory: …“; 0 Skriptfehler, 0 HTTP-5xx |

Die Bewerbung vom 2026-12-10 ist nicht mehr vorhanden. Warum, lässt sich nur lesend nicht belegen (eine gelöschte
Bewerbung hinterlässt keinen Verlauf; Fristablauf scheidet aus, angenommene Bewerbungen werden erst 30 Tage nach der
Entscheidung gelöscht). Symbole, Formular und Umbruch auf dem Handy prüft der Inhaber mit einer neuen Testbewerbung;
die Symbole werden dabei beim ersten Aufruf des Formulars über die API geholt.

**Testbewerbung des Inhabers (2026-12-11, geprüft 07:21–07:30 UTC, `claude_test`, nur GET und Klicks ohne Speichern):**

| Prüfung | Ergebnis |
|---|---|
| Liste | 1 Bewerbung, Plakette „Eingegangen“ (`new`); Wartungslauf „Armory: 0 abgerufen, 0 ohne Ergebnis, 0 Einträge gelöscht“ |
| Detailseite der Gilde | 200; Armory-Abschnitt mit Avatar und Ganzkörperbild, 19 Plätze, Bilder 18/18 geladen, **kein Hinweis** (Status `ok`, also echter Abruf beim Absenden); Werte, Talente, Berufe (3 Panels, 7 Wertegruppen, 28 Werte, 5 Berufe); 16 Tooltip-Plätze, Tooltip bei Mausberührung und Dialog beim Klick öffnen sich; 0 Skriptfehler, 0 HTTP-Fehler, 0 fremde Hosts |
| Symbole (beim Aufruf des Formulars über die echte API geholt) | Klasse 1, 2, 3, 7, 8, 11 → 200; Volk 2, 5, 6, 8 → 200; Klasse 4, 5, 9 → 404 (kommen unter den Charakteren des Kontos nicht vor, werden nur bei Bedarf geholt); Volk 96 → 404 (kein Symbol vorhanden, erwartet) |

Nicht von mir geprüft: Darstellung von Erfolgsmeldung und Formular auf dem iPhone (sieht nur der Inhaber) und die
Statusseite selbst (braucht den geheimen Link aus der Erfolgsmeldung).

## Versionshinweise 0.2.1 (2026-12-11)

Rückmeldung des Inhabers vom 2026-12-11 mit zwei iPhone-Bildschirmfotos der Testinstanz (0.2.0): „Der Text in der
grünen Box bricht nicht sauber um, betrifft sowohl Text als auch den Link. Visuell muss noch ein bisschen
nachgearbeitet werden bei der Auswahl der Charakter und der Rollen. Es sollen unterstützende Icons eingebaut werden.
Suche und implementiere im besten Fall kleine offizielle Icons für die Rollen (Tank, Heiler, Schaden) und für die
jeweiligen Klassen und Rassen. Die Icons für Klasse und Rasse sollen bei der Charakterauswahl stehen, Rolle bei der
gewünschten Rolle.“

- **Umbruch der Erfolgsmeldung** (Statusseite nach dem Absenden): Ursache war der Core-Baustein
  `woltlab-core-notice` – ein Raster `grid-template-columns: max-content auto`, dessen Textspalte so breit wird wie
  das längste nicht trennbare Wort, hier der Link mit dem 40-stelligen Schlüssel. Der Link (`.lootAndOrderApplication__link`)
  darf jetzt an jeder Stelle umbrechen (`overflow-wrap: anywhere`, `word-break: break-all`); damit passt sich auch
  der Text der Box an.
- **Charakterauswahl:** vor jedem Charakter das **Klassen-Symbol** (offiziell über die Blizzard-API) und das
  **Volks-Symbol** (Blizzards Bildserver; die API hat keinen Endpunkt dafür), beide 24 px, lokal gespeichert und
  ausgeliefert vom Roster-Paket 0.8.4 (der Browser lädt nichts von Blizzard). Fehlende Symbole holt das Formular beim
  Aufruf einmalig über die API; ein Fehler wird protokolliert, das Formular erscheint dann ohne diese Symbole.
  **Für Nachtelf und beide Himmelsgeborenen-Völker gibt es kein belegtes Symbol** (`docs/blizzard-api-forever.md`
  Abschnitt 6); dort steht nur das Klassen-Symbol, der Platz des Volks-Symbols bleibt frei, damit die Texte bündig
  sind. Die Symbole sind Schmuck (`alt=""`, Klasse und Volk stehen im Text; `title` mit dem Namen).
- **Rollen:** Symbole aus Font Awesome 6 des Core (Free, solid): Tank `shield-halved`, Heiler `kit-medical`,
  Schaden `burst` (`ApplicationRules::ROLE_ICONS`), Farbe `--wcfContentLink` des Stils. **Keine offiziellen
  Rollen-Symbole:** Die Blizzard-API liefert keine (auch kein Rollenfeld in den Spezialisierungen von WoW Forever),
  und Bilder aus Spieldateien von Drittseiten werden nicht verwendet.
- Neues Template `__lootAndOrderApplicationOption.tpl` für die Beschriftungen (Texte maskiert); Layout in
  `style/lootAndOrderApplication.scss` (Auswahlknopf, Symbole und Text nebeneinander, Text bricht um).
- **Befund beim Testen und behoben:** Die Core-Regel `dl:not(.plain) > dd > label { display: block }` ist spezifischer
  als ein einfacher Selektor; Symbole und Text standen deshalb unter dem Auswahlknopf. Danach wurde ein Auswahlknopf
  neben einem langen Text gestaucht. Beides im SCSS behoben (längerer Selektor, `flex: 0 0 auto` für den Knopf).
- Keine Sprach-, Tabellen- oder Rechteänderung. Paket (lokaler Build) 43 607 Byte, SHA-256
  `06599dc0f0d9297d0ac88ed82da26d25a1ac99d5af0fb616b918a48c39a75882`.

## Tests 0.2.1 (lokal, 2026-12-11)

Lokale Instanz mit Core 6.2.9, Stil Loot & Order 1.0.2 (aus `releases/`, Prüfsumme gleich), Roster 0.8.4. Erfundene
Charakterauswahl in der Sitzung (M01–M06 mit denselben Klasse/Volk-Paaren wie auf dem Bildschirmfoto des Inhabers:
Paladin/Untoter, Schamane/Orc, Jäger/Windformer, Magier/Troll, Druide/Tauren, Krieger/Tauren) über ein vorübergehendes
Hilfsskript, danach gelöscht.

- **Vorher (0.2.0), iPhone 13 (390 px):** Erfolgsmeldung bis 378 px breit, Text und Link reichen bis 496 px –
  Fehlerbild des Inhabers nachgestellt.
- **Nachher (0.2.1):** Text und Link enden bei 367 px innerhalb der Box (378 px), kein waagrechtes Scrollen; am
  Desktop (1440 px) ebenfalls innerhalb der Box (1383 von 1404 px).
- Formular (iPhone 13 und 1440 px): 6 Charaktere, 11/11 Symbole geladen (5 × Klasse + Volk, 1 × nur Klasse für
  Windformer), 3 Rollen-Symbole (`shield-halved`, `kit-medical`, `burst`), Auswahlknopf, Symbole und Text in einer
  Zeile, lange Texte umbrochen und bündig; 0 Skriptfehler, 0 HTTP-Fehler, 0 Anfragen an fremde Hosts. Absenden mit
  der Rolle Heiler: gespeichert `healer`, Weiterleitung zur Statusseite mit Link.
- Update-Pfad: 0.1.2 aus `releases/` (Prüfsumme gleich) → 0.2.1 (Endstand) `step=success`; davor lief auch 0.2.0 →
  0.2.1 (Zwischenstand vor den beiden SCSS-Korrekturen) durch.
- Build: Regeltest 57/57, Sprachvariablen 142/142, SCSS kompiliert.
- **Nicht geprüft:** der Abruf fehlender Symbole durch das Formular selbst mit eingetragenem API-Client (lokal ist
  keiner eingetragen; geprüft sind `storeGameIcons()` mit Testdaten und einmal echt, siehe Roster „Tests 0.8.4“, und
  der Weg ohne API-Client, der nur gespeicherte Symbole zeigt); Safari auf einem echten iPhone (nur Chromium mit
  iPhone-13-Emulation).

## Versionshinweise 0.2.0 (2026-12-10)

Auftrag des Inhabers vom 2026-12-10: „Ja zu allen drei Empfehlungen, Stufe 2 umsetzen.“ Grundlage:
`docs/application-concept.md` §9 (E13–E17). Voraussetzung: **Roster-Paket ab 0.8.3** (geteilte Armory-Bausteine,
`docs/roster-package.md` „Versionshinweise 0.8.3“). Das Update kommt aus jeder 0.1.x (`fromversion="0.*"`).

### Übernahme ins Benutzerkonto (E13–E16)

- Auf der Statusseite einer **angenommenen** Bewerbung ohne Konto erscheint ein Kasten „Bewerbung übernehmen“, nur
  beim Aufruf über den geheimen Link (E13):
  - **Gast:** Schaltfläche „Konto anlegen und Bewerbung übernehmen“. Die Bewerbung wird in der Sitzung vorgemerkt
    (Bewerbungs-ID und Hash des Links), dann geht es zur Registrierung des Core. Nach erfolgreicher Registrierung
    ordnet ein Listener auf `RegisterForm`/`saved` die Bewerbung dem neuen Konto zu. Damit die Vormerkung den
    Benutzerwechsel der Registrierung übersteht, meldet das Paket den Sitzungsschlüssel über das Core-Ereignis
    `PreserveVariablesCollecting` an (Bootstrap-Datei). Nach der Registrierung leitet der Core zurück zur Statusseite
    (ohne Link-Schlüssel; Parameter `url` der Registrierung). Ist die Registrierung im ACP abgeschaltet, erscheint
    stattdessen ein Hinweis.
  - **Angemeldet:** Schaltfläche „Bewerbung meinem Konto zuordnen“ mit Pflicht-Bestätigung.
- Die Übernahme ist **einmalig** und hat keine eigene Frist (E14): Die Zuordnung ist eine einzelne, bedingte
  Datenbank-Änderung (nur „angenommen“, ohne Konto, noch nicht übernommen); der geheime Link wird dabei ungültig
  (neuer, nie angezeigter Hash). Danach sieht der Bewerber seine Bewerbung über sein Konto. Eine erneute Anmeldung mit
  Battle.net stellt für eine übernommene Bewerbung **keinen** neuen Link mehr aus: Der Besitzer wird angemeldet zur
  Statusseite geleitet, alle anderen bekommen den Hinweis, sich mit dem Benutzerkonto anzumelden.
- **Keine automatische Gruppe** (E15). Benachrichtigung an alle mit „Kann Bewerbungen sehen“: „X hat sich
  registriert und die Bewerbung von Y übernommen“ bzw. bei einem bestehenden Konto „X hat die Bewerbung von Y dem
  eigenen Benutzerkonto zugeordnet“; der Link der Benachrichtigung führt zum Profil des Benutzers. Neuer
  Verlaufseintrag „übernommen“.
- **Daten** (E16): Bei der Übernahme werden die Charakterdaten der Bewerbung (Blizzard-ID, Slug, Stufe, Klasse, Volk)
  und die Armory entfernt; Name, Freitext, Nachrichten, interne Kommentare und Verlauf bleiben. Die Bewerbung wird
  **30 Tage nach der Übernahme** gelöscht (neue Spalte `claimTime`). Die Status- und die Detailseite zeigen den Hinweis,
  dass die Charakterdaten mit der Übernahme entfernt wurden; die Detailseite verlinkt das Benutzerkonto.

### Armory des Charakters (E17)

- Die Statusseite (Bewerber) und die Detailseite (Gilde) zeigen die Armory des gewählten Charakters: Ausrüstungspuppe
  mit 19 Slots und Tooltips, Figur, Kennzahlen, Werte, Talente, Berufe – dieselbe Darstellung wie im Roster (Bausteine
  `__lootAndOrderArmoryDoll`/`__lootAndOrderArmoryPanels` aus Roster 0.8.3). Dazu ein Kopf mit Avatar, Abrufzeit und
  Hinweisen (nicht eingerichtet, Fehler, noch kein Abruf, Charakter nicht gefunden, veraltet).
- **Eigener Armory-Stand je Bewerbung** (Entscheidung „Ja zu allen drei Empfehlungen“): neue Tabellen
  `wcf1_lootandorder_application_armory` (Daten, Abrufzeiten, Status) und `wcf1_lootandorder_application_image`
  (Avatar und Figur). **Keine** Zeilen in der Charaktertabelle des Rosters; das Gilden-Roster bleibt unverändert.
  Gegenstandssymbole liegen im gemeinsamen Bildspeicher des Rosters (sie enthalten keine personenbezogenen Daten).
- **Abruf:** beim Absenden der Bewerbung (Fehler werden protokolliert, die Bewerbung wird trotzdem gespeichert), danach
  durch den stündlichen Cronjob mit der Auffrischung nach E10: offene Bewerbungen alle 7 Tage, nach einem Fehler
  frühestens nach einem Tag, höchstens 5 Abrufe je Lauf, Abbruch beim ersten API-Fehler. Daten werden nur übernommen,
  wenn die Blizzard-Charakter-ID gleich ist.
- **Bilder** über eine eigene Aktion `LootAndOrderApplicationArmoryImageAction` (`id`, `type`): nur für Benutzer mit
  „Kann Bewerbungen sehen“, den Besitzer (Konto) oder eine Sitzung, die die Statusseite mit gültigem Link geöffnet hat
  (die letzten 10 Bewerbungen je Sitzung); sonst 404. Der geheime Link steht nie in einer Bild-URL. Nach der Übernahme
  404. Eine Stunde Browser-Cache (`private`), ETag, `nosniff`, `noindex`.
- **Löschen:** mit der Bewerbung (Fremdschlüssel), bei der Übernahme (E16), mit dem Entfernen der Charakterdaten
  (E10) und nach 30 Tagen ohne erfolgreichen Abruf.
- Das Ergebnis des Wartungslaufs unter der Liste nennt zusätzlich „Armory: n abgerufen, n ohne Ergebnis, n Einträge
  gelöscht“.

### Abweichungen und bewusste Entscheidungen

- **Bildzugriff über die Sitzung statt über den Link in der URL.** Der Schlüssel in Bild-URLs würde in Browser-Verlauf,
  Cache und Protokollen landen. Stattdessen merkt sich die Sitzung, welche Statusseiten mit gültigem Link geöffnet
  wurden.
- **Zwei Texte der Benachrichtigung** (registriert / bestehendes Konto zugeordnet). Das Konzept nennt nur den ersten;
  für ein bestehendes Konto wäre „hat sich registriert“ falsch gewesen (Befund beim Testen).
- **Befund beim Testen und behoben:** Die Paketbeschreibung (de/en je 262 Zeichen) war länger als die Spalte
  `wcf1_package.packageDescription` (varchar 255); das Update brach im letzten Schritt mit HTTP 500 ab. Beide Texte
  gekürzt (200/201 Zeichen); neue Build-Prüfung: Paketname und -beschreibung höchstens 255 Zeichen (Gegenprobe mit 256
  Zeichen bricht ab).
- **Weitere Build-Prüfungen** (`scripts/build-applications.sh`): `eventListener.xml` gegen das XSD, Klasse des
  Listeners vorhanden, eingebundene Roster-Templates müssen im Roster-Paket liegen, Sprachvariablen
  `wcf.lootandorder.armory.*` und `wcf.lootandorder.character.*` müssen in den Sprachdateien des Rosters stehen,
  9 Verlaufsaktionen.
- Sprachdateien: 142 Einträge je Sprache. Paket (lokaler Build) 42 063 Byte, SHA-256
  `dbc6d0746663c4a699b71dc8beac79993617667d24dade66efee5d62da6d4b1e`.

## Tests 0.2.0 (lokal, 2026-12-10)

Lokale Instanz mit WoltLab Suite Core 6.2.9 und Roster 0.8.3. Ohne Blizzard-Zugangsdaten: Abrufe beim Absenden
liefern dort „nicht eingerichtet“; die Armory wurde mit einem Test-Client aus erfundenen Fixtures (Charaktere M03,
M99) gefüllt, der nur im Speicher eines Test-Skripts lief.

- **Build:** alle Prüfungen grün (XSD, Längen, Sprachvariablen 142/142, SCSS); Regeltest
  `tests/applications/application-rules-test.php` 57/57 (neu: Fristen nach der Übernahme, `canClaim`,
  Armory-Auffrischung und -Ablauf).
- **Update-Pfad:** Bewerbungen deinstalliert, 0.1.2 aus `releases/` installiert (Prüfsumme gleich), unter 0.1.2 eine
  Gast-Bewerbung angelegt und angenommen, dann Update auf 0.2.0 (`step=success`, keine hängende Warteschlange). Die alte
  Bewerbung hat `claimTime` 0; über den alten Link: HTTP 200, Schaltfläche „Konto anlegen und Bewerbung übernehmen“,
  Armory-Hinweis „noch keine Armory abgerufen“, 0 JavaScript-Fehler.
- **Browser-Ablauf (Playwright) 51/51:** Absenden speichert den Armory-Stand (lokal „nicht eingerichtet“); mit
  Fixtures: Armory „ok“ (10 Abrufe an den Test-Client), 2 Bilder gespeichert, keine zusätzliche Zeile in der
  Charaktertabelle des Rosters, 19 Slots, 18 Bilder geladen, keine Bild-URL enthält den Link-Schlüssel, Tooltip öffnet;
  Bildzugriff: andere Gast-Sitzung 404, eigene Sitzung 200 (`private`), Offizier 200; Detailseite mit Armory;
  Annehmen; Klick auf „Konto anlegen …“ führt zur Registrierung ohne Datenänderung; nach der Registrierung: Konto und
  `claimTime` gesetzt, Charakterdaten und Armory entfernt, Name bleibt, Verlaufseintrag „übernommen“,
  Benachrichtigung an den Administrator (Text „hat sich registriert“, Link führt zum Profil), keine zusätzliche
  Gruppe, Weiterleitung zur Statusseite ohne Schlüssel; alter Link 404; das Mitglied sieht die Bewerbung über sein
  Konto ohne Übernahme-Kasten und ohne Armory; Bild nach der Übernahme 404; erneute Battle.net-Anmeldung: Gast bekommt
  den Hinweis, der Besitzer die Statusseite, kein neuer Link; Charakter nicht gefunden (M99) zeigt den Hinweis;
  gefälschte Übernahme vor dem Annehmen, ohne Sicherheitstoken und per GET abgelehnt; angemeldete Zuordnung nur mit
  Bestätigung, danach alter Link 404, Benachrichtigung „dem eigenen Benutzerkonto zugeordnet“; Roster-Seite weiter
  19 Slots; 0 JavaScript-Fehler, 0 HTTP-5xx.
- **Wartung 9/9** (Zeit verschoben): sofort nichts fällig; nach 8 Tagen Charakterdaten und Armory aufgefrischt; nach
  29 Tagen zwei übernommene Bewerbungen noch da, nach 31 Tagen gelöscht, die Armory der offenen Bewerbung bleibt;
  Armory-Stand 31 Tage ohne Abruf gelöscht.
- **Echter Cronjob-Lauf** (lokal nicht eingerichtet): Ergebnis mit den neuen Zählern, Liste zeigt „…; Armory: 0
  abgerufen, 0 ohne Ergebnis, 0 Einträge gelöscht“, HTTP 200.
- **Regression Roster:** siehe `docs/roster-package.md` „Tests 0.8.3“ (Armory über Profil-Box und Roster unverändert,
  auch nach der Installation von 0.2.0).
- **Nicht geprüft:** echter Armory-Abruf bei Blizzard für einen Bewerber (lokal keine Zugangsdaten), Captcha und
  E-Mail bei der Registrierung (lokal kein Captcha-Typ, kein Mailversand), Registrierung mit Freischaltung durch
  einen Administrator oder per E-Mail (lokal Aktivierungsart 1). Laut Core-Code ruft `RegisterForm::save()` das
  Ereignis `saved` in allen Aktivierungsarten auf (Zeile 492, nach `changeUser()` in Zeile 446); die Zuordnung sollte
  also auch dort beim Speichern der Registrierung geschehen – nur gelesen, nicht getestet.

## 0.2.0 auf der Testinstanz (2026-12-10)

Freigabe: „Ja“ (2026-12-10) auf die Frage, Roster 0.8.3 und danach Bewerbungen 0.2.0 auf der Testinstanz zu
installieren. Archiv aus dem CI-Lauf 48654044066 (Commit `0b1cfb1`), SHA-256 `dbc6d074…` = lokaler Build. Konto
`claude_test`, `LO_POST_GAP_MS=20000`. Vorher Roster 0.8.3 (`docs/roster-package.md`).

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 21:52:02–21:55:15 | `install-package.cjs` (Paket 19: 0.1.2 → 0.2.0) | 10 POST (Anmeldung, Hochladen, 8 Installationsschritte) ohne Fehler, `step=success`, keine Seitenfehler (die Paketbeschreibung passt in die Spalte) |
| 21:55 | Gast, nur GET | „Bewerbung“ 200; Statusseite mit falschem Schlüssel 404; Armory-Bild ohne Berechtigung 404 |
| 21:55 | `claude_test`, nur GET | Liste 200 (1 Bewerbung, Status „angenommen“); Detailseite 200 mit Armory-Bereich und Hinweis „noch keine Armory abgerufen“; 0 Skriptfehler, 0 HTTP-5xx; einzige fremde Anfrage `newsfeed.woltlab.com` (Nachrichten im ACP-Dashboard des Core beim Login, nicht aus dem Paket) |
| 21:56 | ACP-Cronjobs (nur lesen) | Bewerbungs-Cronjob mit neuer Beschreibung, Lauf stündlich zur Minute 35 |

Einordnung: Die vorhandene Bewerbung wurde vor 0.2.0 abgeschickt und ist angenommen. Nach der Entscheidung
(„beim Absenden und mit der 7-Tage-Auffrischung“, die nur offene Bewerbungen betrifft) bekommt sie keine Armory mehr;
der Hinweis ist also erwartet. Der Zähler „Armory: …“ unter der Liste erscheint erst nach dem nächsten Wartungslauf.

Auf der Testinstanz noch nicht geprüft (braucht eine neue Bewerbung bzw. den geheimen Link, den nur der Bewerber
hat): echter Armory-Abruf beim Absenden, Übernahme mit Registrierung oder bestehendem Konto, Benachrichtigung
„übernommen“.

## Versionshinweise 0.1.2 (2026-12-10)

Rückmeldung des Inhabers nach seiner Testbewerbung auf der Testinstanz: „Der Status einer Bewerbung sollte deutlicher
hervorkommen. Gerne mit Badges im passenden Stil der Seite arbeiten.“

- Status als Plakette (Core-Klasse `.badge` mit eigener Gestaltung) in der Liste und – größer – im Seitenkopf der
  Status- und der Detailseite (vorher nur Text). Eine gemeinsame Ausgabe `Application::getStatusBadge()`.
- Farben aus dem Stil-Paket (`docs/design-tokens.md`): „Eingegangen“ Gold mit Tintenschrift, „In Prüfung“ Stahl mit
  goldener Kontur und Schrift, „Angenommen“ Grün, „Abgelehnt“ Rot (Farbpaare der Schaltflächen
  `loButton--warning/--success/--danger`); Verlauf, metallische Kontur, Großbuchstaben, halbfett. Kontrast der
  Schrift am dunkleren Ende des Verlaufs: 6,36 / 7,46 / 5,34 / 8,41 : 1. Der Status steht immer auch als Text da,
  die Farbe ist nur Zusatz.
- Neue Datei `style/lootAndOrderApplication.scss`: Der Core 6.2.9 kompiliert SCSS-Dateien, die ein Paket unter
  `style/` installiert, in jeden Stil (`StyleCompiler::getFiles()`); die Datei-Installation setzt die Stile zurück
  (`FilePackageInstallationPlugin` → `StyleHandler::resetStylesheets()`). Keine Änderung am Stil-Paket. Feste Werte
  statt Stilvariablen, daher in jedem Stil gleich; Eigenschaften direkt gesetzt, damit der Dunkelmodus des Core sie
  nicht überschreibt.
- Build: `style/` im Archiv; SCSS-Testkompilat mit scssphp 2.1.0 des Core, wenn `LO_WCF_DIR` gesetzt ist (in der CI
  immer); ein Syntaxfehler bricht den Build ab.

## Tests 0.1.2 (lokal, 2026-12-10)

- **Build** mit `LO_WCF_DIR=/var/www/wsc`: SCSS-Testkompilat ok (Gegenprobe: fehlerhafte Datei → Abbruch, Exit 255),
  Sprachvariablen 121/121 (keine neuen), Regeltest 40/40. Archiv 30 505 Byte, SHA-256 `08068220…`.
- **Update** 0.1.1 → 0.1.2 über das ACP der lokalen Instanz: erfolgreich, keine Seitenfehler; Datei
  `style/lootAndOrderApplication.scss` im Installationsprotokoll, Regeln im kompilierten Stil vorhanden.
- **Browser-Ablauf** 55/55 (unverändert).
- **Sichtprüfung** mit vier erfundenen Bewerbungen in allen Status, im Standardstil des Core und im Loot-&-Order-Stil
  1.0.1 (dafür nur lokal installiert und danach wieder entfernt): Liste, Kopf der Detailseite, Kopf der Statusseite;
  angewendete Farben wie vorgesehen (Schrift, Verlauf, Kontur je Status), Schriftstärke 600; bei 390 px Breite kein
  waagerechtes Überlaufen; keine Skriptfehler. Bildschirmfoto im Loot-&-Order-Stil:
  `docs/images/applications-status-badges.png`.

## 0.1.2 auf der Zielseite (2026-12-10)

Freigabe: „Ja, Bewerbungs-Paket 0.1.2 installieren und weitermachen.“ Neuinstallation auf `https://lootandorder.de` über
das ACP mit `scripts/testenv/install-package.cjs`, Anmeldung `lao_bot`, `LO_POST_GAP_MS=20000`: 14:13:31–14:16:30 UTC,
`step=success`, **Paket 14**, keine Seitenfehler. Archiv aus `releases/applications/0.1.2/`, SHA-256 gegen
`SHA256SUMS` geprüft. Roster 0.8.2 war installiert (Voraussetzung ab 0.7.2).

Danach geprüft (nur lesend bzw. als Gast bei kurz abgeschaltetem Wartungsmodus): Seite „Bewerbung“ 200 mit
Anmelde-Verweis zu Battle.net und ohne Hinweis auf fehlende Zugangsdaten; Verweis-Forum 8 „Bewerbung einreichen“ führt
dorthin; Gruppenrechte wie vorgesehen (bewerben: alle Gruppen; Moderationsrechte: Administratoren, Moderatoren,
Offizier). Nicht geprüft: Weiterleitungs-URL im Blizzard-Entwicklerportal, echte Bewerbung, Optionstexte, Captcha
(Schritte 2, 3 und 5 der Einrichtung durch den Inhaber). Einzelheiten: `docs/guild-forum-structure.md` „Zielseite“.

## 0.1.2 auf der Testinstanz (2026-12-10)

Freigabe: „Ja, 0.1.2 auf der Testinstanz installieren.“ Update von Paket 19 über das ACP mit
`scripts/testenv/install-package.cjs`, Anmeldung `claude_test`, `LO_POST_GAP_MS=20000`: 11:53:25–11:55:38 UTC,
keine Sperre der Firewall, Paketliste danach 0.1.2, keine Seitenfehler. Archiv byte-gleich mit dem lokal getesteten
und dem CI-Build (Lauf 48537395092 auf `95b9db5`, SCSS-Testkompilat in der CI gelaufen, SHA-256 `08068220…`).

Danach nur lesend geprüft (11:56 UTC): Testbewerbung des Inhabers in der Liste mit Plakette „In Prüfung“ (Stahl,
goldene Kontur und Schrift, halbfett), im Kopf der Detailseite als große Plakette; angewendete Farben wie lokal, also
wurde das SCSS in den Stil der Testinstanz kompiliert. Seite „Bewerbung“ für Gäste 200; keine Seitenfehler.

## Versionshinweise 0.1.1 (2026-12-10)

Rückmeldung des Inhabers nach der ersten echten Anmeldung mit Battle.net (Charakterauswahl unter 0.1.0, nur Vornamen):
„Es müssen Vorname und Nachname der Charaktere gelistet werden.“

- Neue Spalte `characterSurname` (Nachname aus dem API-Feld `surname`, wie im Roster-Paket). Angezeigt wird
  „Vorname Nachname“, ohne Nachnamen nur der Vorname: in der Charakterauswahl, auf Status- und Detailseite, in der
  Liste (Spalte „Charakter“, Sortierung weiter nach Vorname), im Seitentitel, in Benachrichtigungen und Kommentaren.
- Die Auffrischung durch den Cronjob übernimmt auch den Nachnamen.
- Update von 0.1.0: Die Spalte wird angelegt (leer). Bewerbungen, die unter 0.1.0 abgeschickt wurden, zeigen bis zur
  nächsten Auffrischung (7 Tage nach der Übernahme der Charakterdaten) nur den Vornamen.

## Tests 0.1.1 (lokal, 2026-12-10)

- **Build**: XSD, PHP-Syntax, Sprachvariablen 121/121, `application-rules-test.php` 40/40 (neu: Vor- und Nachname,
  ohne Nachname kein Leerzeichen am Ende, Nachname getrimmt). Archiv 29 533 Byte, SHA-256 `184b762a…`.
- **Update** 0.1.0 → 0.1.1 über das ACP der lokalen Instanz: erfolgreich, keine Seitenfehler; Spalte
  `characterSurname varchar(100) NOT NULL` vorhanden.
- **Browser-Ablauf** 55/55 (wie 0.1.0, erfundener Testcharakter mit Nachnamen und einer ohne): Auswahl zeigt
  „Testtroll Steinfaust – Stufe 42 …“ und „Testork – Stufe 60 …“ (ohne Lücke); Datenbank Vor- und Nachname getrennt;
  vollständiger Name auf Statusseite, in der Liste, auf der Detailseite und in beiden Benachrichtigungstexten.
- **Wartung** 13/14 (unverändert der bekannte Prüffehler im selben Prozess): Auffrischung setzt Nachnamen,
  `getTitle()` liefert „Vorname Nachname“.

## 0.1.1 auf der Testinstanz (2026-12-10)

Freigabe: „Ja, 0.1.1 auf der Testinstanz installieren.“ Update von Paket 19 über das ACP mit
`scripts/testenv/install-package.cjs`, Anmeldung `claude_test`, `LO_POST_GAP_MS=20000`: 11:22:02–11:24:34 UTC,
keine Sperre der Firewall, Paketliste danach 0.1.1, keine Seitenfehler. Archiv byte-gleich mit dem lokal getesteten
und dem CI-Build (Lauf 48533969853 auf `c9d6321`, SHA-256 `184b762a…`). Vor dem Update lag keine Bewerbung vor
(nur lesend geprüft).

Danach nur lesend geprüft (11:25 UTC): wie bei 0.1.0 (Seite „Bewerbung“ mit Battle.net-Schaltfläche, Weiterleitung
zu `oauth.battle.net` mit derselben `redirect_uri`, Status ohne/mit falschem Schlüssel 404, Liste für Gäste 403, für
den Administrator 200 ohne Einträge, Benachrichtigungsarten und Cronjob vorhanden), keine Seitenfehler. Die Anzeige
der Nachnamen mit echten Charakteren prüft der Inhaber bei der nächsten Anmeldung.

## Versionshinweise 0.1.0 (2026-12-10)

Voraussetzungen: WoltLab Suite Core 6.2.9 (nicht 7.0), Roster-Paket ab 0.7.2. Das Paket nutzt den API-Client, die
Battle.net-Einstellungen (Client-ID, Secret, Region, Gilde) und die Übersetzungen von Volk und Klasse des
Roster-Pakets. Es legt keine eigenen Zugangsdaten an.

### Für den Bewerber

- Seite **„Bewerbung“** (`index.php?loot-and-order-apply/`), für Gäste und angemeldete Benutzer mit dem Recht
  „Kann sich bewerben“. Hinweistext aus dem ACP (Option „Hinweis im Bewerbungsformular“). Ohne Client-ID und Secret im
  Roster-Paket zeigt die Seite nur einen Hinweis, dass Bewerbungen derzeit nicht möglich sind.
- **Anmeldung mit Battle.net** (Pflicht, E2), Bereich `openid wow.profile`. Der Zugriffstoken wird nur für die
  Charakterliste genutzt und nicht gespeichert. Angeboten werden nur Charaktere der Fraktion der Gilde (aus dem
  Gildenobjekt der API). Die Auswahl gilt eine Stunde, danach ist eine neue Anmeldung nötig.
- **Formular**: Charakter (Name, Volk, Klasse, Stufe aus der API, nicht änderbar), gewünschte Rollen (Pflicht),
  Spielabende, Onlinezeit, Erfahrung, Motivation (Pflicht), „Gildenregeln gelesen“ und Zustimmung zur
  Datenschutzerklärung (beide Pflicht, mit Verweis auf die Datenschutzseite des Core). Captcha für Gäste (Captcha-Typ
  des Core). Flood Control des Core: höchstens 3 Bewerbungen in 24 Stunden.
- **Statusseite mit persönlichem Link** (`index.php?loot-and-order-application-status/&key=…`): eigene Angaben, Status,
  Nachrichten der Gilde; Antworten (Klartext mit Zeilenumbrüchen, Captcha für Gäste, höchstens 5 in einer Stunde);
  Zurückziehen mit Bestätigung, die Bewerbung wird dann sofort gelöscht. Der Link wird nach dem Absenden einmal
  deutlich angezeigt; keine E-Mail (E3). Die Seite setzt `noindex` und `no-referrer`, damit der Link nicht in
  Suchmaschinen oder Verweis-Kopfzeilen landet.
- **Verlorener Link** (E11): erneute Anmeldung mit Battle.net auf der Seite „Bewerbung“. Gibt es zu diesem Konto eine
  Bewerbung, wird ein neuer Link ausgestellt und der alte ist sofort ungültig.
- **Angemeldete Benutzer** (E8): Die Bewerbung wird dem Konto zugeordnet; die Seite „Bewerbung“ verweist dann direkt
  auf die Statusseite, die auch ohne Link erreichbar ist.

### Für die Gilde

- **Liste** „Bewerbungen“ (`index.php?loot-and-order-application-list/`, Menüeintrag unter „Mitglieder“, nur mit dem
  Recht „Kann Bewerbungen sehen“): Grid View des Core mit Datum, Charakter, Klasse, Stufe, Rollen, Status, letzter
  Aktivität; Filter nach Klasse und Status; Standardsortierung nach letzter Aktivität. Unter der Liste: die
  Weiterleitungs-URL für den Blizzard-Client und das Ergebnis des letzten Wartungslaufs.
- **Detailseite** (`index.php?loot-and-order-application-detail/<ID>/`): alle Angaben, Nachrichten an den Bewerber,
  interne Kommentare (Kommentarfunktion des Core, für den Bewerber nie sichtbar), Verlauf (wer hat wann was getan).
- **Aktionen**: „In Prüfung“, „Annehmen“, „Ablehnen“ (beim Annehmen und Ablehnen optional mit Nachricht an den
  Bewerber, vorbelegt mit dem Text aus dem ACP), Nachricht schreiben, Löschen.
- **Benachrichtigungen** des Core: neue Bewerbung, neue Antwort des Bewerbers. Empfänger: alle mit „Kann Bewerbungen
  sehen“, außer dem Auslöser; in den Benachrichtigungseinstellungen abschaltbar (Kategorie „Bewerbungen“).

### Rechte (Gruppenrechte)

| Recht | Gäste | Registrierte | Moderationsgruppen | Administratoren |
|---|---|---|---|---|
| Kann sich bewerben (`user.lootandorder.canApply`) | ja | ja | ja | ja |
| Kann Bewerbungen sehen (`mod.lootandorder.canViewApplications`) | nein | nein | ja | ja |
| Kann intern kommentieren (`…canCommentApplications`) | nein | nein | ja | ja |
| Kann dem Bewerber schreiben (`…canMessageApplicants`) | nein | nein | ja | ja |
| Kann Status ändern (`…canChangeApplicationStatus`) | nein | nein | ja | ja |
| Kann Bewerbungen löschen (`…canDeleteApplications`) | nein | nein | ja | ja |

„Moderationsgruppen“ sind Gruppen mit „Kann Moderation nutzen“ (`moddefaultvalue`, Konzept 6.4). Die Werte gelten für
Gruppen, die bei der Installation bestehen. Eine später angelegte Offiziersgruppe bekommt die Rechte im ACP.

### Datenschutz und Aufräumen

- Gespeichert werden die Angaben aus dem Formular und die Daten des gewählten Charakters. Keine E-Mail-Adresse, keine
  IP-Adresse in der Bewerbung (Flood Control des Core speichert sie getrennt).
- Der Link ist 160 Bit Zufall (20 Byte); in der Datenbank steht nur sein SHA-256-Hash. Die Battle.net-Konto-ID steht
  nur als HMAC-SHA-256 mit dem geheimen Schlüssel der Installation (`SIGNATURE_SECRET`), nicht im Klartext.
- Cronjob (stündlich, „Löscht Bewerbungen nach Ablauf der Fristen und frischt Charakterdaten offener Bewerbungen auf
  oder entfernt sie“): löscht abgelehnte Bewerbungen 30 Tage nach der Entscheidung, angenommene
  nach 30 Tagen, Bewerbungen ohne Entscheidung nach 90 Tagen ohne Aktivität (E5). Frischt die Charakterdaten offener
  Bewerbungen alle 7 Tage auf (höchstens 10 Abrufe je Lauf, nach einem Fehler frühestens nach einem Tag erneut; Daten
  werden nur übernommen, wenn die Blizzard-Charakter-ID gleich ist). Nach 30 Tagen ohne erfolgreiche Auffrischung
  entfernt er die Charakterdaten; Name und Freitext bleiben mit dem Hinweis „Charakterdaten veraltet“ (E10).
- Beim Löschen einer Bewerbung werden Nachrichten, Verlauf, interne Kommentare und Benachrichtigungen mitgelöscht.

### Export persönlicher Daten

Der Export des Core (Recht `admin.user.canExportGdprData`) enthält ab 0.5.0 unter `de.pf90.lootandorder.applications`:

- alle Bewerbungen des Kontos und solche, die mit dem jetzt verknüpften Battle.net-Konto ohne Benutzerkonto gestellt wurden, mit
  allen Angaben, Status, Zeiten, Charakterdaten und den Nachrichten beider Seiten;
- das Ende der Wartezeit nach einer Ablehnung.

Nicht enthalten: Namen der Bearbeiter, Prüfsummen von Link und Battle.net-Konto, Bilder und **interne Kommentare der Gilde**.

**Interne Kommentare – bleiben draußen.** Entscheidung des Inhabers vom 2026-12-26 („Zu 1: ja“) nach diesen Quellen, gelesen am
selben Tag:

- Art. 20 Abs. 1 DSGVO (Datenübertragbarkeit) umfasst nur Daten, „die sie einem Verantwortlichen bereitgestellt hat“
  ([Wortlaut](https://dsgvo-gesetz.de/art-20-dsgvo/)). Daten, die der Verantwortliche selbst erzeugt, etwa Bewertungen, fallen laut
  Leitlinien WP 242 rev.01, S. 11–12 „in der Regel“ nicht darunter
  ([deutsche Fassung](https://lfd.niedersachsen.de/download/123975)).
- Fußnote 20 derselben Leitlinien: Die Auskunft nach Art. 15 DSGVO bleibt davon unberührt.
- Der EuGH hat in C-434/16 (Nowak, 20.12.2017, noch zur alten Richtlinie 95/46/EG) Anmerkungen eines Prüfers als
  personenbezogene Daten des Prüflings eingestuft, „hinsichtlich deren er grundsätzlich ein Auskunftsrecht hat“
  ([Pressemitteilung](https://curia.europa.eu/jcms/upload/docs/application/pdf/2017-12/cp170140de.pdf)).
- Art. 15 Abs. 4 DSGVO: Die Kopie „darf die Rechte und Freiheiten anderer Personen nicht beeinträchtigen“
  ([Wortlaut](https://dsgvo-gesetz.de/art-15-dsgvo/)).

Folge: Im Export als Datei zum Mitnehmen dürfen interne Kommentare fehlen. Bei einem Auskunftsersuchen genügt der Export allein
deshalb wahrscheinlich nicht; die Kommentare über die Person sind dann von Hand zu prüfen, ohne Namen und Angaben anderer. Das ist
eine Auswertung der Quellen, keine Rechtsberatung.

### Abweichungen vom Konzept und bewusste Entscheidungen

- **Eine Bewerbung je Battle.net-Konto, nicht nur eine offene.** Das Konzept (6.2) spricht von „einer offenen
  Bewerbung“. Umgesetzt ist eine Bewerbung je Konto, egal in welchem Status: Wer abgelehnt wurde, kann sich erst nach
  der Löschung (30 Tage nach der Entscheidung) neu bewerben und landet bis dahin bei seiner alten Bewerbung. Grund: Der
  Bewerber soll die Entscheidung und die Nachricht der Gilde weiter lesen können. Ebenso stellt die erneute Anmeldung
  einen neuen Link für jede gespeicherte Bewerbung aus, nicht nur für offene. Ändern lässt sich das, wenn der Inhaber
  es anders möchte.
- **Kein Menüeintrag für die Seite „Bewerbung“.** Der Zugang ist der Verweis „Bewerbung einreichen“ im Forum (E9; auf
  der Testinstanz seit 2026-12-10, Abschnitt „Forenumstellung E9“).
- **Stufe 2 nicht enthalten** (in 0.1.x): keine Einladung zur Registrierung in der Nachricht beim Annehmen, keine
  Zuordnung nach einer späteren Registrierung (Konzept 6.5). Umgesetzt in 0.2.0.
- Die Detailseite heißt `LootAndOrderApplicationDetailPage`, weil eine Seite `LootAndOrderApplicationPage` dieselbe
  Adresse wie das Formular `LootAndOrderApplicationForm` (`loot-and-order-application`) hätte; das Formular war lokal
  damit nicht erreichbar (404).

### Einrichtung (Inhaber)

1. Paket installieren (nach dem Roster-Paket).
2. Im Blizzard-Entwicklerportal beim bestehenden Client eine zweite Weiterleitungs-URL eintragen:
   `https://<Seite>/index.php?loot-and-order-application-auth/` (auf der Testinstanz
   `https://woltlab.pf90.de/index.php?loot-and-order-application-auth/`). Die genaue URL steht auch unter der Liste
   „Bewerbungen“ (Abschnitt „Einrichtung“). In der ACP-Optionsgruppe erscheint sie nicht (Befund im Abschnitt
   „0.1.0 auf der Testinstanz“).
3. ACP → Optionen → Loot & Order → Bewerbungen: „Hinweis im Bewerbungsformular“ (mit Datenschutzhinweis, Text vom
   Inhaber), „Vorbereitete Nachricht beim Annehmen“ und „… beim Ablehnen“.
4. Gruppenrechte der Offiziersgruppe prüfen (siehe oben).
5. Captcha des Core prüfen (ACP → Optionen → Sicherheit → Anti-Spam, „Captcha-Art“); ohne Captcha-Art entfällt das
   Captcha.

## Tests 0.1.0 (lokal, 2026-12-10)

Lokale Instanz mit WoltLab Suite Core 6.2.9 und Roster-Paket 0.7.2. Ohne Blizzard-Zugangsdaten. Die Anmeldung mit
Battle.net wurde dafür mit einem nur lokal abgelegten Hilfsskript ersetzt: Es legt die Charakterauswahl so in die
Sitzung, wie es die Anmelde-Aktion nach der Antwort von Blizzard tut, und ruft für den Fall „Bewerbung vorhanden“ die
echte Methode `processUser()` der Aktion auf. Hilfsskript und Browser-Tests (Playwright) liegen nicht im Repository,
wie bei den Browser-Tests des Roster-Pakets; das Hilfsskript wurde nach den Tests von der lokalen Instanz entfernt.

- **Build** `scripts/build-applications.sh`: XSD 6.2.9 für alle PIP-Dateien (11 XSDs, Prüfsummen gepinnt), PHP-Syntax,
  Sprachvariablen vollständig (121 verwendet, 121 je Sprache, keine unbenutzten), Klassen und Vorlagen zu allen
  Verweisen vorhanden, `application-rules-test.php` 37/37. Archiv 29 403 Byte, SHA-256 `928cd383…`; zweiter Build
  byte-gleich.
- **Installation, Deinstallation, Neuinstallation** über das ACP: ohne Fehler. Nach der Deinstallation keine Tabellen,
  Objekttypen, Optionen oder Seiten des Pakets mehr vorhanden.
- **Standardrechte** nach der Installation: Administratoren, Moderatoren und die Offiziersgruppe (Moderationsgruppe)
  haben die fünf Gildenrechte, Gäste, Registrierte und eine Gruppe ohne „Kann Moderation nutzen“ nicht; „Kann sich
  bewerben“ haben alle.
- **Browser-Ablauf** 53/53 Prüfungen bestanden:
  - Seite „Bewerbung“ ohne Zugangsdaten: Hinweis; Anmelde-Aktion ohne Client: 404.
  - Formular ohne Auswahl, ohne Charaktere und mit abgelaufener Auswahl (> 1 Stunde): Weiterleitung zur Seite
    „Bewerbung“ mit passendem Hinweis.
  - Fehlende Pflichtangabe (Motivation, Browserprüfung abgeschaltet): Fehlermeldung, nichts gespeichert. Längen und
    die übrigen Pflichtfelder wurden im Browser nicht einzeln geprüft.
  - Nach dem Absenden: in der Datenbank nur der SHA-256-Hash des Links und der HMAC des Kontos; Charakterdaten wie
    ausgewählt; der Link wird genau einmal angezeigt; Freitext mit Sonderzeichen und Zeilenumbrüchen richtig maskiert.
  - Statusseite: `noindex` und `no-referrer` gesetzt; falscher oder fehlender Schlüssel: 404; Antwort gespeichert.
  - Zweite Bewerbung desselben Kontos abgelehnt; erneute Anmeldung über `processUser()`: alter Link 404, neuer Link
    gültig; anderes Konto kommt zum Formular.
  - Liste, Detailseite, Verlauf; Nachricht der Gilde; „In Prüfung“, dann „Annehmen“ mit Nachricht; interner
    Kommentar über die Oberfläche des Core, Zähler aktualisiert.
  - Benachrichtigungen „neue Bewerbung“ und „neue Antwort“ beim Administrator (der Auslöser war jeweils der Gast),
    Texte in der Benachrichtigungsliste. Empfang durch Moderatoren- und Offiziersgruppe nicht einzeln geprüft (gleiche
    Rechteabfrage).
  - Bewerber sieht Status und Nachrichten, aber keine internen Kommentare und keine Namen der Offiziere.
  - Registrierter Benutzer ohne Recht: 403 auf Liste und Detailseite.
  - Angemeldeter Bewerber (E8): Bewerbung dem Konto zugeordnet, Verweis auf der Seite „Bewerbung“, Statusseite ohne
    Schlüssel erreichbar.
  - Flood Control: die 6. Antwort in einer Stunde abgelehnt, genau 5 gespeichert.
  - 390 px Breite: kein waagerechtes Überlaufen.
  - Zurückziehen löscht Bewerbung, Nachrichten, Verlauf, Kommentare und Benachrichtigungen; Link danach 404. Löschen durch die Gilde
    funktioniert.
  - Keine Skriptfehler. Alle HTTP-Fehlerantworten im Lauf waren gewollt (404/403-Prüfungen).
- **Wartung** (PHP-Test gegen die lokale Datenbank, Profilabruf durch eine Testfunktion ersetzt) 13/14:
  Löschfristen (löschen und behalten), Entfernen der Charakterdaten nach 30 Tagen, Auffrischung (Erfolg, 404,
  andere Charakter-ID), Zähler, keine Abrufe für veraltete oder frische Daten, Verlaufseintrag, Wartezeit nach einem
  Fehler, Abbruch nach einem API-Fehler, Aufräumen. Die eine Abweichung: Der Status des Cronjobs ist im selben Prozess
  nicht lesbar, weil `RegistryHandler::set()` den eigenen Zwischenspeicher nicht aktualisiert; in einem neuen Prozess
  ist der gespeicherte Wert vorhanden und richtig. Kein Fehler des Pakets.
- Bildschirmfoto der Liste mit erfundenen Testcharakteren: `docs/images/applications-list.png`.
- `scripts/ci/lint.sh` ohne Befund; `scripts/ci/releases.sh check` ohne Befund.
- CI-Lauf 48530900200 (Commit `3c9fa73`): `lint` und `build` grün; CI-Build gleich dem lokalen Build: 29 403 Byte,
  SHA-256 `928cd383…`.

## 0.1.0 auf der Testinstanz (2026-12-10)

Freigabe: „Ja, 0.1.0 auf der Testinstanz installieren.“ Neuinstallation über das ACP mit
`scripts/testenv/install-package.cjs`, Anmeldung `claude_test`, `LO_POST_GAP_MS=20000`: 11:02:47–11:05:59 UTC,
9 POST-Anfragen, keine Sperre der Firewall, Paketliste danach Paket 19 „Loot & Order – Bewerbungen“ 0.1.0, keine
Seitenfehler. Archiv byte-gleich mit dem lokal getesteten und dem CI-Build (SHA-256 `928cd383…`). Roster-Paket dort
0.7.2.

Danach nur lesend geprüft (11:06–11:07 UTC, nichts gespeichert):
- Gast: Seite „Bewerbung“ 200 mit Schaltfläche „Mit Battle.net anmelden“ (Zugangsdaten des Roster-Pakets erkannt);
  Formular ohne Auswahl leitet zur Seite „Bewerbung“; Statusseite ohne und mit falschem Schlüssel 404; Liste 403.
- Anmelde-Aktion (Weiterleitung nur gelesen, nicht gefolgt): 302 zu `oauth.battle.net`, `redirect_uri`
  `https://woltlab.pf90.de/index.php?loot-and-order-application-auth/`, `scope` `openid wow.profile`.
- Administrator: Liste 200, keine Bewerbungen, Menüeintrag „Bewerbungen“ unter „Mitglieder“, Abschnitt „Einrichtung“
  mit der Weiterleitungs-URL und „Letzter Lauf des Cronjobs: noch nicht gelaufen“. Benachrichtigungseinstellungen
  enthalten „Neue Bewerbung“ und „Neue Antwort eines Bewerbers“.
- ACP-Optionen „Loot & Order“ → Reiter „Bewerbungen“: drei leere Textfelder mit Beschreibung. Cronjob vorhanden
  (stündlich, Minute 35).
- Gruppenrechte (Kann sich bewerben / sehen / kommentieren / schreiben / Status ändern / löschen): Gruppen 4
  (Administratoren), 5 (Moderatoren) und 7 (Offizier) alle „ja“; Gruppen 1 (Jeder), 2 (Gäste), 3 (Registrierte) und
  6 (moderierte Testgruppe, keine Moderationsgruppe) nur „Kann sich bewerben“.
- **Befund:** Die Beschreibung der Optionskategorie mit der Weiterleitungs-URL wird im ACP nicht angezeigt. Ursache
  (geprüft in `acp/templates/option.tpl` des Core 6.2.9): Beschreibungen erscheinen nur für Abschnitte innerhalb
  eines Reiters, „Bewerbungen“ ist selbst ein Reiter. Die URL steht unter der Liste „Bewerbungen“; die Einrichtung ist
  dadurch nicht blockiert. Behebung in einer Folgeversion möglich (Optionen in einen Abschnitt unter dem Reiter legen).

## Rückmeldung zu 0.1.0 (Inhaber, 2026-12-10)

Der Inhaber hat sich in einem privaten Fenster (ohne Forenanmeldung) über
`https://woltlab.pf90.de/index.php?loot-and-order-apply/` mit Battle.net angemeldet: Die Charakterauswahl zeigte
6 Charaktere seines Kontos (alle Horde, Volk, Klasse und Stufe aus der API). Damit sind die Weiterleitungs-URL beim
Blizzard-Client, die Anmeldung ohne Benutzerkonto und `/profile/user/wow` mit Fraktionsfilter belegt (Konzept 8,
erster Prüfpunkt). Befund: nur Vornamen → 0.1.1. Den Weg zur Einstiegsseite gab es damals bewusst noch nicht (seit E9: Verweis im Forum).

## Testbewerbung des Inhabers (0.1.1, 2026-12-10)

Der Inhaber hat eine Testbewerbung abgeschickt und als Gilde zwei Nachrichten geschrieben und „In Prüfung“ gesetzt.
Nur lesend geprüft (als Administrator `claude_test`): Liste 1 Eintrag mit Vor- und Nachnamen, Klasse, Stufe, Rolle,
Status „In Prüfung“, Eingangszeit und letzter Aktivität; Detailseite mit allen Angaben (Volk und Klasse aus der API),
beiden Nachrichten und Verlauf (eingegangen, 2× Nachricht, In Prüfung, jeweils mit Namen des Bearbeiters);
Benachrichtigung „Neue Bewerbung von …“ beim Administrator; keine Seitenfehler. Damit ist der Ablauf mit echten Daten
von der Anmeldung bis zur Ansicht der Gilde belegt. Rückmeldung: Status deutlicher → 0.1.2.

## Forenumstellung E9 (Testinstanz, 2026-12-10)

Freigabe: „Ja, Forenumstellung (E9) auf der Testinstanz durchführen.“ Das private Forum „Bewerbung einreichen“
(Forum 18, mit Testthema 11) und das Themenformular „Bewerbung“ sind gelöscht; an ihrer Stelle steht der Verweis
„Bewerbung einreichen“ (Forum 32, Typ „Externer Verweis“) auf `index.php?loot-and-order-apply/`. Gäste sehen ihn und
kommen mit einem Klick auf die Bewerbungsseite. Protokoll, Texte und Prüfung: `docs/guild-forum-structure.md`
„Umstellung E9“. Befund dabei (Stil-Paket): Das Symbol von Verweis-Foren ist auf Pergament kaum sichtbar; behoben in Stil 1.0.2.

## Offen

- **Profil-API für Charaktere außerhalb der Gilde** (Konzept 8, E10): nicht geprüft. Antwortet sie nicht, greift der
  Rückfall (Charakterdaten nach 30 Tagen entfernen).
- **Captcha**: lokal nicht geprüft, weil lokal kein Captcha-Typ eingestellt ist.
- **E-Mail-Benachrichtigungen des Pakets**: nicht geprüft. Der Mailversand der Testinstanz selbst ist seit 2026-12-11
  belegt (SMTP, Testmail angekommen; Abschnitt „Testmail an Konto 9“).
- **Text der Datenschutzerklärung und des Hinweistexts**: liefert der Inhaber.
- Aktueller Wortlaut der Blizzard-API-Nutzungsbedingungen zur Datenhaltung (bisher nur die Datenschutz-FAQ von 2019).
