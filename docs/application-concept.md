# Konzept: Bewerbung ohne Benutzerkonto (Weg C)

Stand: **Freigegeben (2026-12-10).** Alle Entscheidungen E1–E12 getroffen (Abschnitt 5 und 7). Für Stufe 2 E13–E16
entschieden und Anforderung E17 (Armory) samt Teilfragen entschieden, Abschnitt 9 (2026-12-10). Freigabe des Inhabers:
„Ja, Stufe 1 nach diesem Konzept umsetzen.“ Stufe 1 ist als Paket `de.pf90.lootandorder.applications` 0.1.0 umgesetzt,
Stufe 2 (E13–E17) als 0.2.0 mit Roster 0.8.3 (beide lokal getestet, 2026-12-10); Abweichungen und Testnachweise in
`docs/applications-package.md`. Vorgeschichte und Entscheidung für Weg C: `docs/guild-plugins-evaluation.md` §7. Auftrag des Inhabers vom
2026-12-10: „Ja, mit dem Konzept für Weg C beginnen.“ Dazu zwei Ideen des Inhabers (Abschnitt 3 und 4).

Kennzeichnung in diesem Dokument: **geprüft** = im Quelltext von WoltLab Suite Core 6.2.9, auf der Testinstanz oder in
einer genannten Quelle nachgesehen; **Vorschlag** = Entwurf zur Entscheidung; **ungeprüft** = Annahme, die vor einer
Umsetzung zu prüfen ist.

## 1. Anforderungen

Aus §7 der Bewertung und den Ideen des Inhabers vom 2026-12-10:

| Nr. | Anforderung | Quelle |
|---|---|---|
| A1 | Bewerbung ohne Benutzerkonto, „im Idealfall anonym“; Konto erst später für Mitglieder | Inhaber, §7 |
| A2 | Nur gültige Kombinationen von Volk und Klasse, wie in Profil und Registrierung (`CharacterRules`) | Inhaber, §7 |
| A3 | Sichtbarkeit einstellbar: nur Administratoren, auch Offiziere „oder sonst wer“ | Inhaber (beide Ideen) |
| A4 | Der Bewerber sieht seine eigene Bewerbung nach dem Absenden (nur lesend) | Inhaber (Idee 1: Deeplink) |
| A5 | Die Gilde kann dem Bewerber antworten; Kommentarfunktion | Inhaber (Idee 2), §7 |
| A6 | Aktionen: annehmen, ablehnen usw. | Inhaber (Idee 2) |
| A7 | Falls doch registriert werden muss: Hürde minimal, Registrierung im Bewerbungsformular, möglichst über Battle.net | Inhaber (Idee 1) |
| A8 | Keine vielen ungenutzten Konten | Inhaber, §7 |

## 2. Geprüfte Fakten

| Nr. | Befund | Beleg |
|---|---|---|
| F1 | Ein Forum mit „Themen sind privat“ sperrt Gäste vollständig aus (Forum „Bewerbung einreichen“: HTTP 403, nicht in der Forenliste). Gäste können darin weder schreiben noch ihr Thema danach sehen. | geprüft, Testinstanz (`docs/guild-forum-structure.md`) |
| F2 | Der Quelltext des Forums (WoltLab Suite Forum) liegt hier nicht vor (Lizenz). Ob und wie sich die Rechteprüfung eines Themas für einen Gast mit Link umgehen lässt, und wie man ein Thema per Code anlegt, ist deshalb **nicht prüfbar**. | geprüft (nur Core lokal installiert) |
| F3 | Battle.net-Anmeldung braucht kein Benutzerkonto: Der Core bietet `AbstractOauth2Action` bzw. `AbstractOauth2AuthAction`; Gäste haben eine Sitzung. Das Roster-Paket nutzt das bereits (Bereich `openid wow.profile`), lässt es aber nur für angemeldete Benutzer zu. Die Charakterliste eines Kontos (`/profile/user/wow`) funktioniert mit WoW Forever: Der Inhaber hat 6 Charaktere aus 1 Spielkonto übernommen. | geprüft, Core 6.2.9 und `docs/roster-package.md` |
| F4 | Battle.net gibt keine E-Mail-Adresse heraus; die Benutzerinfo enthält `sub`, `id` und `battletag`. | Drittquellen: [Ory](https://www.ory.com/docs/integrates-with/social-sign-in/battle-net), [Auth.js](https://authjs.dev/reference/core/providers/battlenet), [Blizzard-Forum](https://us.forums.blizzard.com/en/blizzard/t/userinfo-endpoint-403/2756); keine offizielle Feldliste gefunden |
| F5 | Registrierung über einen Drittanbieter im Core 6.2.9 (`RegisterForm`): Es bleibt ein Formular mit **Benutzername und E-Mail-Adresse** (ohne Passwort). Die E-Mail gilt nur dann als bestätigt, wenn der Anbieter sie geliefert hat; sonst folgt je nach Einstellung die Bestätigung per Mail. Fest eingebaut sind nur GitHub, Facebook, Google und Twitter; ein Paket kann Battle.net über das Ereignis `registerVia3rdParty` anbinden (`additionalFields` ist öffentlich). | geprüft, `lib/form/RegisterForm.class.php`, `lib/action/AbstractOauth2AuthAction.class.php` |
| F6 | Fertiges Plugin „Login with Battle.net“: kompatibel nur bis WoltLab Suite 5.5, einzige Version 1.0.0 vom 12.08.2020. Für 6.2.9 nicht verwendbar. | [Plugin-Store](https://www.woltlab.com/pluginstore/file/6620-login-with-battle-net/) |
| F7 | Eine WoltLab-„App“ (wie Forum oder Kalender) ist laut WoltLab fast nie die richtige Wahl: „the result is almost always: No.“ Apps kosten Leistung bei jeder Anfrage, auch ungenutzt, und die Entscheidung ist nicht umkehrbar. Eigene Seiten, Menüpunkt, Gruppenrechte und Listen gehen auch als Plugin. | [WoltLab-Doku 6.2, Apps](https://docs.woltlab.com/6.2/php/apps/) |
| F8 | Bausteine des Core 6.2.9 für ein eigenes Modul: Captcha (`CaptchaHandler`, Fragen oder reCAPTCHA), Flood Control für Gäste je IP (`FloodControl::countGuestContent()`, Einträge nach 31 Tagen gelöscht), E-Mail-Versand, Benachrichtigungen, Kommentare (nur für angemeldete Benutzer), Grid Views mit Filtern, Gruppenrechte. Das Roster-Paket nutzt davon bereits Grid View, Gruppenrechte und Cronjobs. | geprüft, Core 6.2.9 |
| F9 | Gültige Kombinationen von Volk und Klasse gibt es schon an einer Stelle: `CharacterRules::RACE_CLASSES` im Avatar-Paket, geprüft im Browser und auf dem Server (Registrierung und Profil). | geprüft, `packages/avatars/` |

## 3. Idee 1: Bewerbung als Forenthema

Ein eigenes Formular (kein Themenformular) legt je Bewerbung ein Thema im Forum an. Die Sichtbarkeit regeln die
Forenrechte; der Bewerber bekommt nach dem Absenden einen Link, der nur dieses Thema lesbar macht.

**Variante 1a: anonym mit Link.**
- Der Link müsste die Rechteprüfung des Forums für genau ein Thema aufheben. Das ist ein Eingriff in das Forum-Paket,
  dessen Quelltext wir nicht haben (F2). Er ist nicht vorab prüfbar, kann bei jedem Forum-Update brechen und ist
  sicherheitskritisch: Ein Fehler öffnet private Themen.
- Das Thema enthielte auch die Antworten der Offiziere. Interne Einschätzungen müssten in ein zweites Thema; das gibt
  es heute schon („Bewerbungsbesprechung“).
- Antworten des Bewerbers im Thema gingen nur über einen zweiten Eingriff, denn Gäste dürfen im privaten Forum nicht
  schreiben (F1).
- Das Anlegen des Themas per Code hängt ebenfalls an Interna des Forums (F2, ungeprüft).

**Variante 1b: mit Registrierung im Formular über Battle.net.**
- Battle.net liefert keine E-Mail (F4). Der Core verlangt auch bei Drittanbietern Benutzername und E-Mail und
  bestätigt die Adresse dann per Mail (F5). Ein „Registrieren mit einem Klick“ gibt es also nicht; es bleiben
  mindestens Benutzername, E-Mail und Bestätigungsmail.
- Jeder Bewerber bekommt ein Konto, auch bei Ablehnung. Das widerspricht A1 und A8.
- Ein fertiges Plugin gibt es für 6.2.9 nicht (F6); die Battle.net-Registrierung wäre Eigenentwicklung.

**Vorteile von Idee 1:** Antworten, Benachrichtigungen, Moderation und Rechte bringt das Forum mit; die Offiziere
arbeiten in gewohnter Umgebung.

**Bewertung:** 1a hängt an nicht prüfbaren und sicherheitskritischen Eingriffen ins Forum. 1b verfehlt A1 und A8 und
behebt nur die Hürde, nicht ihr Ergebnis. Beide bilden A2 nur mit eigenem Formular ab.

## 4. Idee 2: eigenes Bewerbungsmodul

Ein eigenes Formular speichert die Bewerbungen in eigenen Tabellen. Ein eigener Bereich, technisch ein Plugin (F7), mit
Menüpunkt, Liste, Detailseite, Rechten, Kommentaren und Aktionen.

- Erfüllt A1–A6 und A8 ohne Eingriff in fremde Pakete; alles läuft auf geprüften Core-Bausteinen (F3, F8, F9).
- Der Bewerber bekommt Zugriff über einen geheimen Link zu einer Statusseite des Moduls, nicht zu einem Forenthema.
  Die Rechteprüfung bleibt damit vollständig in unserem Code.
- A7 entfällt als Pflicht. Battle.net kommt trotzdem ins Formular, aber als **Anmeldung ohne Konto** (F3): Sie belegt,
  dass der Charakter dem Bewerber gehört, und füllt Volk, Klasse und Stufe aus der API.
- Nachteil: mehr Eigenentwicklung als Idee 1. Liste, Detailseite, Statusseite, Antworten und Aufräumen müssen gebaut
  und getestet werden.

## 5. Entscheidungen des Inhabers (2026-12-10)

| Nr. | Frage | Entscheidung (wörtlich) | Folge für den Entwurf |
|---|---|---|---|
| E1 | Grundlage | „Idee 2 als Grundlage“ | eigenes Modul als Plugin (F7) |
| E2 | Battle.net im Formular | „Battle.net ist Pflicht. Jeder WOW Spieler hat einen Battle.net Account“ | kein Weg ohne Battle.net; Charakter nur aus der Liste des eigenen Kontos, Volk, Klasse und Stufe aus der API; `CharacterRules` wird für das Formular nicht gebraucht |
| E3 | Kontaktweg | „nur der Link“ | keine E-Mail-Adresse; Nachrichten nur auf der Statusseite; zum verlorenen Link siehe E11 |
| E4 | Wer sieht Bewerbungen | „Admins, Moderatoren und Offiziere“ | Standard über `moddefaultvalue` (6.4); wer annehmen und löschen darf, siehe E12 |
| E5 | Löschfristen | „Dein Vorschlag“ | abgelehnt 30 Tage nach Entscheidung; ohne Entscheidung 90 Tage nach letzter Aktivität; angenommen bis zur Registrierung, höchstens 30 Tage; zur 30-Tage-Regel siehe E10 |
| E6 | Paket | „Eigenes Paket“ | `de.pf90.lootandorder.applications`, setzt das Roster-Paket voraus |
| E7 | Battle.net-Registrierung für Mitglieder | „ja, gerne später als eigener Baustein“ | nicht Teil dieses Moduls |
| E8 | Formular auch für Registrierte | „ja. Eventuell bieten sich hier dann mehr Möglichkeiten oder Rechte während der Bewerbungsphase für registrierte Benutzer. später zu prüfen und zu evaluieren“ | Bewerbung wird dem Konto zugeordnet; weitere Möglichkeiten später |
| E9 | Themenformular und Forum | „Forum entfernen. Durch einen Link ersetzen, der auf das Formular zeigt“ | erst, wenn das Modul auf der Testinstanz läuft (6.9) |
| E10 | 30-Tage-Regel bei offenen Bewerbungen | „dein Vorschlag“ | Auffrischen alle 7 Tage, nach 30 Tagen ohne Erfolg Charakterdaten entfernen (6.6) |
| E11 | Verlorener Link | „dein Vorschlag“ | neuer Link nach erneuter Battle.net-Anmeldung; Konto-ID nur als Hash; eine offene Bewerbung je Konto (6.2) |
| E12 | Wer darf annehmen, ablehnen, löschen | „dein Vorschlag“ | Administratoren, Moderatoren und Offiziere (6.4) |

## 6. Entwurf des Moduls

Stufe 2 (Übergang zum Mitglied) und das Armory auf der Bewerbung: Abschnitt 9.

### 6.1 Ablauf für den Bewerber

1. Seite „Bewerbung“, ohne Konto erreichbar. Kurzer Text, was mit den Daten geschieht, und dass eine Anmeldung mit
   Battle.net nötig ist.
2. **Mit Battle.net anmelden** (Pflicht, E2). Ablauf wie die Verknüpfung im Roster-Paket, aber ohne Benutzerkonto
   (F3). Der Zugriffstoken dient nur dem Abruf der Charakterliste und wird nicht gespeichert.
3. **Charakter wählen** aus der Liste des eigenen Kontos. Angeboten werden nur Charaktere der Fraktion der Gilde.
   Name, Volk, Klasse und Stufe kommen aus der API und sind nicht änderbar. Damit ist auch belegt, dass der Charakter
   dem Bewerber gehört.
4. Übrige Felder wie im heutigen Themenformular (`docs/guild-forum-structure.md`): gewünschte Rolle, Spielabende,
   Onlinezeit, Erfahrung, Motivation, Gildenregeln gelesen.
5. Zustimmung zur Datenschutzerklärung, Captcha.
6. Nach dem Absenden: Bestätigungsseite mit dem **persönlichen Link** und dem deutlichen Hinweis, ihn aufzubewahren
   (kopieren; ab 0.4.0 steht er nur dieses eine Mal auf der Seite und nicht mehr in der Adresse, ein Lesezeichen der
   Seite reicht deshalb nicht). Eine Kopie per E-Mail gibt es nicht (E3).

Für angemeldete Benutzer (E8) entfällt nichts davon; die Bewerbung wird zusätzlich ihrem Konto zugeordnet, und die
Statusseite ist auch ohne Link über das Konto erreichbar.

### 6.2 Statusseite für den Bewerber (geheimer Link)

- Zeigt die eigenen Angaben (nur lesend), den Status und die Nachrichten der Gilde an den Bewerber.
- Der Bewerber kann antworten (Klartext mit Zeilenumbrüchen, kein HTML; Captcha und Flood Control) und seine
  Bewerbung zurückziehen; sie wird dann sofort gelöscht.
- Link mit mindestens 128 Bit Zufall; in der Datenbank nur als Hash gespeichert, damit ein Datenbankauszug keine
  gültigen Links enthält.
- Ab 0.4.0 (A1) prüft die Seite den Link einmal, merkt sich den Zugriff in der Sitzung und leitet auf eine Adresse
  weiter, die nur die Nummer der Bewerbung enthält. Ohne Zugriff erscheint für jede Nummer derselbe Hinweis.
- Interne Kommentare der Gilde erscheinen dort nie.
- **Verlorener Link (E11):** Der Bewerber meldet sich auf der Seite „Bewerbung“ erneut mit Battle.net an. Gibt es eine
  offene Bewerbung dieses Kontos, stellt das Modul einen neuen Link aus; der alte wird sofort ungültig. Dafür wird die
  Battle.net-Konto-ID gespeichert, aber nur als Hash mit einem geheimen Schlüssel der Installation (HMAC), nicht im
  Klartext.
- **Eine offene Bewerbung je Battle.net-Konto:** Wer schon eine offene Bewerbung hat, landet beim erneuten Anmelden bei
  ihr statt bei einem neuen Formular.

### 6.3 Ansicht der Gilde

- **Liste** (Grid View wie das Gilden-Roster): Datum, Charakter, Klasse, Stufe, Rolle, Status, letzte Aktivität;
  Filter nach Status und Klasse.
- **Detailseite:** alle Angaben und die Charakterdaten aus der API. Getrennt davon:
  - Nachrichten an den Bewerber, die er auf seiner Statusseite sieht;
  - interne Kommentare über die Kommentarfunktion des Core, nie für den Bewerber sichtbar;
  - der Statusverlauf (wer hat wann was geändert).
- **Aktionen:** in Prüfung, annehmen, ablehnen, löschen. Beim Annehmen und Ablehnen optional eine Nachricht an den
  Bewerber mit vorbereitetem Text, den der Inhaber im ACP pflegt.
- **Benachrichtigungen** über das Benachrichtigungssystem des Core: neue Bewerbung, neue Antwort des Bewerbers. Wer
  sie bekommt, folgt aus dem Recht „Kann Bewerbungen sehen“; abschaltbar in den Benachrichtigungseinstellungen.

### 6.4 Rechte (Gruppenrechte, im ACP je Gruppe einstellbar)

Standardwerte über die Gruppenrechte-Installation des Core (geprüft, Core 6.2.9):
- `admindefaultvalue` gilt für Administratorgruppen;
- `moddefaultvalue` gilt für alle Gruppen mit „Kann Moderation nutzen“ (`UserGroup::isModGroup()`). Darunter fallen
  Moderatoren und eine Offiziersgruppe, die wie auf der Testinstanz als Kopie der Moderatoren angelegt wurde.
- Die Werte gelten für Gruppen, die bei der Installation schon bestehen. Eine später angelegte Offiziersgruppe bekommt
  die Rechte im ACP; wird sie aus den Moderatoren kopiert, übernimmt sie sie.

| Recht | Gäste | Registrierte | Moderatoren, Offiziere | Administratoren |
|---|---|---|---|---|
| Kann sich bewerben | ja | ja | ja | ja |
| Kann Bewerbungen sehen (E4) | nein | nein | ja | ja |
| Kann intern kommentieren | nein | nein | ja | ja |
| Kann dem Bewerber schreiben | nein | nein | ja | ja |
| Kann Status ändern (annehmen, ablehnen) (E12) | nein | nein | ja | ja |
| Kann Bewerbungen löschen (E12) | nein | nein | ja | ja |

Rechte je einzelner Bewerbung (wie Objektrechte im Forum) sind nicht vorgesehen. Sie lösen keine der Anforderungen
und machen das Modul deutlich größer.

### 6.5 Nach der Annahme

Präzisiert durch E13–E16 (Abschnitt 9).

- Die Nachricht an den Bewerber enthält einen Link zur Registrierung.
- Nach der Registrierung wird die Bewerbung dem neuen Konto zugeordnet; die Charaktere verknüpft der Bewerber wie jedes
  Mitglied über „Mit Battle.net verknüpfen“ im Roster-Paket.
- Registrierung und Anmeldung mit Battle.net für Mitglieder folgen später als eigener Baustein (E7). Benutzername und
  E-Mail bleiben dort Pflicht (F4, F5).

### 6.6 Datenschutz und Aufräumen

- Gespeichert werden nur die Angaben aus dem Formular und die Charakterdaten des gewählten Charakters. Keine
  E-Mail-Adresse (E3), keine IP-Adresse in der Bewerbung; Flood Control des Core speichert sie getrennt und löscht
  nach 31 Tagen (F8).
- Löschfristen (E5) per Cronjob: abgelehnt 30 Tage nach der Entscheidung, ohne Entscheidung 90 Tage nach der letzten
  Aktivität, angenommen bis zur Registrierung und höchstens 30 Tage. Zurückgezogene Bewerbungen sofort. Ab 0.4.0 (F4)
  bleiben von gelöschten abgelehnten Bewerbungen bis 30 Tage nach der Ablehnung Konto-Hash und Zeitpunkt.
- **30-Tage-Regel (E10):** Blizzard verlangt, Spielerdaten spätestens alle 30 Tage aufzufrischen oder zu löschen
  ([Data Protection Notice and FAQ](https://us.forums.blizzard.com/en/blizzard/t/data-protection-notice-and-faq/609),
  2019; den aktuellen Wortlaut der API-Nutzungsbedingungen habe ich nicht gelesen). Das Modul frischt die
  Charakterdaten offener Bewerbungen alle 7 Tage über die Profil-API auf, wie die 30-Tage-Aktualisierung des
  Roster-Pakets. Schlägt das 30 Tage lang fehl, entfernt es die Charakterdaten; Name und Freitext bleiben, mit dem
  Hinweis „Charakterdaten veraltet“. Abgelehnte und angenommene Bewerbungen sind ohnehin nach höchstens 30 Tagen
  gelöscht.
- Hinweistext und Verweis auf die Datenschutzerklärung im Formular; den Text liefert der Inhaber.

### 6.7 Paket

`de.pf90.lootandorder.applications` (E6). Setzt das Roster-Paket voraus und nutzt dessen API-Client, die
Battle.net-Einstellungen und die Übersetzungen von Volk und Klasse. Die Fraktion der Gilde steht im Gildenobjekt der
API (Feld `faction`, geprüft in der gespeicherten Antwort `tests/fixtures/blizzard-forever/guild.json`); das
Roster-Paket speichert sie bisher nur je Charakter, nicht für die Gilde. Das Avatar-Paket wird nicht gebraucht, weil
Volk und Klasse aus der API kommen (E2).

### 6.8 Umfang in Stufen

1. **Grundumfang:** Formular mit Battle.net-Anmeldung und Charakterauswahl, Captcha und Flood Control, Statusseite mit
   Link, Liste und Detailseite für die Gilde, Status-Aktionen, Nachrichten in beide Richtungen, interne Kommentare,
   Benachrichtigungen, Rechte, Löschfristen.
2. **Übergang zum Mitglied:** Einladung zur Registrierung, Bewerbung dem Konto zuordnen.
3. **Später, getrennt zu prüfen:** zusätzliche Möglichkeiten für registrierte Bewerber (E8), Registrierung und Anmeldung
   mit Battle.net (E7), optional Thema in „Bewerbungsbesprechung“ (F2).

Je Stufe gilt wie bisher: lokal testen, dokumentieren, Freigabe für die Testinstanz einholen.

### 6.9 Umstellung im Forum (E9)

**Auf der Testinstanz durchgeführt am 2026-12-10** (Freigabe: „Ja, Forenumstellung (E9) auf der Testinstanz
durchführen.“): Forum 18 mit Testthema 11 gelöscht, Verweis „Bewerbung einreichen“ als Forum 32, Themenformular 1
gelöscht, Beschreibungen und Blaupause angepasst. Protokoll in `docs/guild-forum-structure.md` „Umstellung E9“.

Erst wenn das Modul auf der Testinstanz installiert und geprüft ist, jeweils mit eigener Freigabe:
- Forum „Bewerbung einreichen“ entfernen. Dabei gehen die darin liegenden Themen verloren, auf der Testinstanz das
  Testthema 11.
- An seiner Stelle ein Forum vom Typ „Externer Verweis“ mit Ziel auf das Bewerbungsformular. Geprüft am 2026-12-10,
  nur lesend im ACP der Testinstanz (Formular „Forum hinzufügen“): Forentypen „Forum“, „Kategorie“, „Externer
  Verweis“; zum Verweis gibt es ein Feld für die Zieladresse.
- Themenformular „Bewerbung“ entfernen.
- Blaupause für das Zielsystem anpassen (`docs/guild-forum-structure.md`, `scripts/testenv/guild-forum-structure.json`),
  ebenso die Beschreibung von „Bewerbungsbesprechung“.

## 7. Folgefragen (entschieden 2026-12-10)

E10–E12 hat der Inhaber nach den Vorschlägen entschieden („zu E10: dein Vorschlag, zu E11: dein Vorschlag, zu E12:
dein Vorschlag“); eingearbeitet in 6.2, 6.4 und 6.6.

## 8. Prüfpunkte während der Umsetzung

- Liefert `/profile/user/wow` bei einer Anmeldung ohne Konto dieselben Daten wie bei der Verknüpfung? Zu erwarten, weil
  der Ablauf derselbe ist. Prüfbar nur mit einer echten Battle.net-Anmeldung, also auf der Testinstanz mit dem
  Inhaber.
- Für E10: Antwortet die Profil-API von WoW Forever auch für Charaktere außerhalb der Gilde? Belegt ist bisher nur die
  Abfrage von Gildenmitgliedern. Falls nicht, gilt der Rückfall aus 6.6 (Charakterdaten nach 30 Tagen entfernen).
- Aktueller Wortlaut der Blizzard-API-Nutzungsbedingungen zur Datenhaltung (bisher nur die Datenschutz-FAQ von 2019).
- Text der Datenschutzerklärung (liefert der Inhaber).

Erledigt: Forentyp „Externer Verweis“ im Forum der Testinstanz vorhanden (6.9).

## 9. Stufe 2 und Armory (entschieden 2026-12-10)

Vorschläge vom 2026-12-10 zu den in 6.5 offenen Punkten, Entscheidung des Inhabers: „Ja, so entscheiden, E13-E16
eintragen.“ Grundlage (**geprüft**):

- Core 6.2.9 `lib/form/RegisterForm.class.php::save()`: legt das Konto über `UserAction::create` an, stellt die Sitzung
  mit `WCF::getSession()->changeUser($user)` auf das neue Konto um und löst danach das Ereignis `saved` aus
  (`AbstractForm::saved()`). Ein Listener des Pakets kann dort zuordnen, ohne Core-Dateien zu ändern.
- Paket 0.1.2: Spalte `userID` in `wcf1_lootandorder_application` (E8) mit Fremdschlüssel `ON DELETE SET NULL`;
  angenommene Bewerbungen werden 30 Tage nach der Entscheidung gelöscht, unabhängig von einer Zuordnung
  (`ApplicationRules::isDue`, `DELETE_ACCEPTED_AFTER`).

| Nr. | Frage | Entscheidung | Folge für den Entwurf |
|---|---|---|---|
| E13 | Woran erkennt die Zuordnung das richtige Konto? | Vorschlag angenommen | Über den geheimen Statuslink: Auf der Statusseite einer angenommenen Bewerbung erscheint „Konto anlegen und Bewerbung übernehmen“; die Seite prüft den Link, merkt sich die Bewerbung in der Sitzung und leitet zur Registrierung des Core; ein Listener auf `RegisterForm` (`saved`) ordnet zu. Angemeldet: „Bewerbung meinem Konto zuordnen“ mit Bestätigung. Kein zusätzlicher Schlüssel; der Knopf erscheint automatisch, nicht im Nachrichtentext der Offiziere. Verlorener Link: wie E11 (neuer Link nach erneuter Battle.net-Anmeldung) |
| E14 | Gültigkeit des Einladungslinks | Vorschlag angenommen | Keine eigene Frist: möglich, solange die Bewerbung angenommen ist und besteht (E5). Einmalig: nach der Zuordnung keine weitere Übernahme, der Statuslink wird ungültig; das Mitglied sieht die Bewerbung über sein Konto (wie E8) |
| E15 | Automatische Gruppe für das neue Konto | Vorschlag angenommen | Keine automatische Gruppe. Benachrichtigung an alle mit „Kann Bewerbungen sehen“: „‚X‘ hat sich registriert und die Bewerbung übernommen“ mit Link zum Benutzer; die Gruppe tragen Offiziere ein. Eine Option „Gruppe nach Übernahme“ nur auf späteren Wunsch (dann vorher klären, wie der Core Gruppen bei nicht freigeschalteten Konten behandelt, `REGISTER_ACTIVATION_METHOD`) |
| E16 | Daten nach der Zuordnung | Vorschlag angenommen | Bei der Zuordnung die Kopie der Charakterdaten in der Bewerbung löschen (das Roster führt die aktuellen Daten, 30-Tage-Regel); Text, Nachrichten, interne Kommentare und Verlauf bleiben. Löschen 30 Tage nach der Zuordnung statt nach der Entscheidung. Ohne Registrierung unverändert 30 Tage nach der Annahme. Die Frist gehört in den Datenschutztext des Inhabers |

**Restrisiko zu E13/E14:** Wer den Statuslink kennt, kann die Bewerbung einem fremden Konto zuordnen – dasselbe
Vertrauensniveau wie heute (der Link erlaubt Lesen und Zurückziehen). Ohne automatische Gruppe (E15) bringt das keine
Rechte.

### 9.1 E17: Armory des gewählten Charakters auf der Bewerbung

Anforderung des Inhabers (2026-12-10, wörtlich): „Zusätzlich möchte ich auf der Seite der Bewerbung, dass das Armory des
ausgewählten Charakters erscheint. Das Armory ist bereits im roster Plugin enthalten und kann verwendet werden.“

Stand des Roster-Pakets 0.8.2 (**geprüft**, `packages/roster/`):

- Die Armory hängt an der Charaktertabelle des Rosters: Daten in `wcf1_lootandorder_character_armory` mit Fremdschlüssel
  auf `wcf1_lootandorder_character`; `CharacterArmory::get()/refresh()` erwarten ein Roster-`Character`-Objekt, und
  `refresh()` schreibt über `ProfileRefresh::applyProfile()` Stufe, Klasse usw. in die Roster-Tabelle. Sichtbarkeit
  (`canView()`): Gildenmitglieder für alle mit „Roster sehen“, andere Charaktere nur für den verknüpften Benutzer und
  die ACP-Übersicht.
- Ein Bewerbercharakter steht in der Regel nicht in dieser Tabelle (weder Gildenmitglied noch verknüpft). Die Klasse
  `CharacterArmory` ist daher nicht unverändert nutzbar.
- Ohne Bindung an die Roster-Tabelle nutzbar: `BlizzardApiClient::getCharacterProfile()` und
  `getCharacterResources()`, `ArmoryData::fromResponses()` (Aufbereitung), die Item-Symbole in
  `wcf1_lootandorder_armory_image` (Schlüssel `item-<mediaID>`, ohne Charakter) samt Auslieferung
  (`LootAndOrderArmoryImageAction`), die Vorlagen `__lootAndOrderArmorySlot`/`__lootAndOrderArmoryTooltip` und
  `style/lootAndOrderArmory.scss`.
- Profil-API außerhalb der Gilde (Testinstanz, Roster 0.8.2): ein Charakter außerhalb der Gilde (Stufe 26) mit
  vollständiger Armory, vier (Stufe 1–8) ohne Profil, Ursache **nicht belegt** (`docs/roster-package.md`). Die Anzeige
  braucht also den Zustand „kein Profil“.

**Vorschlag (zur Entscheidung, Abschnitt 9.2):** eigener Armory-Stand je Bewerbung im Bewerbungs-Paket, aufgebaut aus
den oben genannten Bausteinen des Roster-Pakets; keine Einträge in der Roster-Tabelle (sonst erschienen Bewerber im
Roster und in der ACP-Übersicht und fielen unter dessen Abgleich- und Löschregeln). Abruf beim Absenden der
Bewerbung und mit der 7-Tage-Auffrischung (E10); gelöscht mit der Bewerbung, bei der Zuordnung (E16) und nach der
30-Tage-Regel. Charakterbilder (Avatar, Ganzkörperbild) nur, wenn das Roster-Paket dafür einen Schlüssel ohne
Roster-Charakter anbietet, sonst Ausrüstung ohne Ganzkörperbild (bei der Umsetzung zu prüfen). Setzt Roster ≥ 0.8.2
voraus (`requiredpackage minversion`).

### 9.2 Teilfragen zu E17 (entschieden 2026-12-10)

1. ~~Wo erscheint die Armory?~~ **Entschieden 2026-12-10** (wörtlich): „Stand heute erscheint das Armory, wenn ich in
   meinem Profil auf in der Box "Main-Charakter" auf den Namen klicke. Es erscheint ebenso, wenn ich im Gilden Roster
   auf einen Namen klicke. Das muss zwingend erhalten bleiben. Zusätzlich muss das Armory natürlich in der Statusseite
   der Bewerbung erscheinen.“ Folge:
   - **Pflicht, unverändert:** die Armory-Seite des Roster-Pakets mit ihren Zugängen (Name in der Box „Main-Charakter“
     im Profil, Namen im Gilden-Roster). Stufe 2 ändert daran nichts; jede Änderung am Roster-Paket (etwa für
     Charakterbilder) wird an beiden Zugängen als Regression geprüft.
   - **Pflicht, neu:** Armory auf der Statusseite des Bewerbers.
   - Detailseite der Gilde (`LootAndOrderApplicationDetailPage`, erreichbar über „Mitglieder“ → „Bewerbungen“, nur
     mit „Kann Bewerbungen sehen“): ebenfalls, **entschieden 2026-12-10** („Ja zu allen drei Empfehlungen“).
2. ~~Umsetzung~~ **Entschieden 2026-12-10:** eigener Stand im Bewerbungs-Paket (Vorschlag), aus den Bausteinen des
   Rosters; keine Zeilen in der Charaktertabelle des Rosters.
3. ~~Auffrischen~~ **Entschieden 2026-12-10:** beim Absenden und mit der 7-Tage-Auffrischung (Vorschlag, E10).

**Umsetzung (2026-12-10):** Bewerbungen 0.2.0 mit Roster 0.8.3, lokal getestet (`docs/applications-package.md`
„Versionshinweise 0.2.0“, `docs/roster-package.md` „Versionshinweise 0.8.3“). Der im Vorschlag offene Punkt
Charakterbilder ist gelöst: Avatar und Ganzkörperbild speichert das Bewerbungs-Paket in einer eigenen Tabelle je
Bewerbung (Zuschnitt mit dem Roster-Code), die Gegenstandssymbole im gemeinsamen Speicher des Rosters. Abweichung vom
Vorschlag: Voraussetzung ist Roster ≥ 0.8.3 statt 0.8.2, weil die Darstellung dafür in geteilte Bausteine
(`ArmoryView`, `__lootAndOrderArmoryDoll`, `__lootAndOrderArmoryPanels`) ausgelagert wurde. Beide bisherigen Zugänge
(Profil-Box, Gilden-Roster) sind unverändert (Regression in `docs/roster-package.md` „Tests 0.8.3“).
