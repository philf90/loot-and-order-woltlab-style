# Bewerbungs-Paket „Loot & Order – Bewerbungen“

Viertes WoltLab-Paket neben Stil, Avatar-Paket und Roster-Paket. Umsetzung von Weg C nach dem Konzept
`docs/application-concept.md` (Entscheidungen E1–E12), Stufe 1 „Grundumfang“ (Konzept 6.8). Auftrag des Inhabers vom
2026-12-10: „Ja, Stufe 1 nach diesem Konzept umsetzen.“ Quelle `packages/applications/`, Build
`scripts/build-applications.sh`, Ausgabe `dist/applications/`.

Stand: **0.1.2 gebaut, lokal getestet und auf der Testinstanz installiert (2026-12-10, Update von Paket 19)**, auf der Zielseite installiert (2026-12-10, Paket 14; Abschnitt „0.1.2 auf der Zielseite“). Die echte
Anmeldung mit Battle.net hat der Inhaber unter 0.1.0 bis zur Charakterauswahl durchlaufen (Abschnitt „Rückmeldung zu
0.1.0“).

- 0.1.0: Grundumfang (Konzept 6.8 Stufe 1).
- 0.1.1: Charaktere mit Vor- und Nachnamen.
- 0.1.2: Status als farbige Plakette (Badge) im Stil der Seite.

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

### Abweichungen vom Konzept und bewusste Entscheidungen

- **Eine Bewerbung je Battle.net-Konto, nicht nur eine offene.** Das Konzept (6.2) spricht von „einer offenen
  Bewerbung“. Umgesetzt ist eine Bewerbung je Konto, egal in welchem Status: Wer abgelehnt wurde, kann sich erst nach
  der Löschung (30 Tage nach der Entscheidung) neu bewerben und landet bis dahin bei seiner alten Bewerbung. Grund: Der
  Bewerber soll die Entscheidung und die Nachricht der Gilde weiter lesen können. Ebenso stellt die erneute Anmeldung
  einen neuen Link für jede gespeicherte Bewerbung aus, nicht nur für offene. Ändern lässt sich das, wenn der Inhaber
  es anders möchte.
- **Kein Menüeintrag für die Seite „Bewerbung“.** Der Zugang ist der Verweis „Bewerbung einreichen“ im Forum (E9; auf
  der Testinstanz seit 2026-12-10, Abschnitt „Forenumstellung E9“).
- **Stufe 2 nicht enthalten:** keine Einladung zur Registrierung in der Nachricht beim Annehmen, keine Zuordnung nach
  einer späteren Registrierung (Konzept 6.5).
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
- **E-Mail-Benachrichtigungen**: nicht geprüft.
- **Text der Datenschutzerklärung und des Hinweistexts**: liefert der Inhaber.
- Aktueller Wortlaut der Blizzard-API-Nutzungsbedingungen zur Datenhaltung (bisher nur die Datenschutz-FAQ von 2019).
