# Konzept: Bewerbung ohne Benutzerkonto (Weg C)

Stand: **Entwurf zur Abstimmung, 2026-12-10.** Keine Umsetzung vor der Freigabe der endgültigen Fassung durch den
Inhaber. Vorgeschichte und Entscheidung für Weg C: `docs/guild-plugins-evaluation.md` §7. Auftrag des Inhabers vom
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

## 5. Empfehlung

**Idee 2 als Plugin, mit zwei Elementen aus Idee 1:**
- der Link für den Bewerber (als Statusseite des Moduls statt Forenthema);
- Battle.net im Formular (als Anmeldung ohne Konto statt Registrierung).

Begründung:
- Nur so sind alle Anforderungen erfüllbar, ohne in das Forum-Paket einzugreifen, dessen Quelltext fehlt.
- Nur so entstehen keine Konten für Bewerber.
- Die Battle.net-Anmeldung ohne Konto ist schon zur Hälfte gebaut (Roster-Paket, F3).
- Sie löst A2 besser als jede Auswahlliste: Volk und Klasse kommen aus dem Spiel, nicht vom Bewerber.

Optional kann das Modul später zusätzlich ein Thema in „Bewerbungsbesprechung“ anlegen, ohne personenbezogene Daten
und nur mit Link zur Bewerbung. Das hängt wieder an Forum-Interna (F2) und ist deshalb nicht Teil des ersten
Umfangs.

## 6. Entwurf des Moduls (Vorschlag)

### 6.1 Ablauf für den Bewerber

1. Seite „Bewerbung“, ohne Konto erreichbar. Kurzer Text, was mit den Daten geschieht.
2. Charakter angeben, einer von zwei Wegen:
   - **mit Battle.net** (empfohlen): anmelden, Charakter aus der Liste des eigenen Kontos wählen (nur Charaktere
     mit passender Fraktion). Name, Volk, Klasse und Stufe kommen aus der API und sind nicht änderbar. Der Zugriffstoken
     wird nur für diesen Abruf genutzt und nicht gespeichert, wie im Roster-Paket.
   - **ohne Battle.net:** Name eingeben, Volk wählen, danach nur die Klassen dieses Volks (`CharacterRules`, wie
     Avatar-Paket 1.1.0), Stufe eingeben. Optional prüft der Server über die öffentliche Profil-API, ob es den
     Charakter gibt, und übernimmt dann Volk, Klasse und Stufe (ungeprüft, ob die Profilabfrage nach Name auf WoW
     Forever für Nicht-Gildenmitglieder antwortet).
3. Übrige Felder wie im heutigen Themenformular (`docs/guild-forum-structure.md`): gewünschte Rolle, Spielabende,
   Onlinezeit, Erfahrung, Motivation, Gildenregeln gelesen.
4. Kontaktweg, siehe Entscheidung E3.
5. Zustimmung zur Datenschutzerklärung, Captcha.
6. Nach dem Absenden: Bestätigungsseite mit dem **persönlichen Link** und dem Hinweis, ihn aufzubewahren. Bei Angabe
   einer E-Mail-Adresse kommt er zusätzlich per Mail.

### 6.2 Statusseite für den Bewerber (geheimer Link)

- Zeigt die eigenen Angaben (nur lesend), den Status und die Nachrichten der Gilde an den Bewerber.
- Der Bewerber kann antworten (Klartext mit Zeilenumbrüchen, kein HTML; Captcha und Flood Control) und seine
  Bewerbung zurückziehen bzw. löschen.
- Link mit mindestens 128 Bit Zufall; in der Datenbank nur als Hash gespeichert, damit ein Datenbankauszug keine
  gültigen Links enthält. Ein verlorener Link lässt sich nur über die E-Mail-Adresse neu anfordern, falls eine
  angegeben wurde.
- Interne Kommentare der Gilde erscheinen dort nie.

### 6.3 Ansicht der Gilde

- **Liste** (Grid View wie das Gilden-Roster): Datum, Charakter, Klasse, Rolle, Status, Battle.net belegt ja/nein,
  letzte Aktivität; Filter nach Status und Klasse.
- **Detailseite:** alle Angaben und die Charakterdaten aus der API. Zwei getrennte Bereiche:
  - Nachrichten an den Bewerber, die er auf seiner Statusseite sieht;
  - interne Kommentare über die Kommentarfunktion des Core, nie für den Bewerber sichtbar.
  - Dazu der Statusverlauf (wer hat wann was geändert).
- **Aktionen:** in Prüfung, annehmen, ablehnen, löschen. Beim Annehmen und Ablehnen optional eine Nachricht an den
  Bewerber mit vorbereitetem Text, den der Inhaber im ACP pflegt.
- **Benachrichtigungen** über das Benachrichtigungssystem des Core: neue Bewerbung, neue Antwort des Bewerbers. Wer
  sie bekommt, folgt aus den Rechten.

### 6.4 Rechte (Gruppenrechte, im ACP je Gruppe einstellbar wie beim Forum)

| Recht | Vorschlag Standard |
|---|---|
| Kann sich bewerben | Gäste ja, Registrierte ja |
| Kann Bewerbungen sehen | nur Administratoren; Offiziere vergibt der Inhaber |
| Kann intern kommentieren | wie „sehen“ |
| Kann dem Bewerber schreiben | wie „sehen“ |
| Kann Status ändern (annehmen, ablehnen) | nur Administratoren |
| Kann Bewerbungen löschen | nur Administratoren |
| Erhält Benachrichtigungen | wer sehen darf, abschaltbar in den Benachrichtigungseinstellungen |

Rechte je einzelner Bewerbung (wie Objektrechte im Forum) sind nicht vorgesehen. Sie lösen keine der Anforderungen
und machen das Modul deutlich größer.

### 6.5 Nach der Annahme

- Die Nachricht an den Bewerber enthält einen Link zur Registrierung.
- Nach der Registrierung wird die Bewerbung dem neuen Konto zugeordnet. Hat der Bewerber Battle.net im Formular
  genutzt, kann das Roster-Paket seine Charaktere ohne zweite Anmeldung zuordnen (ungeprüft, ob das ohne erneute
  Anmeldung geht; sonst einmal „Mit Battle.net verknüpfen“).
- **Registrierung und Anmeldung mit Battle.net** für Mitglieder ist technisch machbar (F5: Ereignis
  `registerVia3rdParty`). Benutzername und E-Mail bleiben dabei Pflicht (F4, F5). Das ist ein eigener späterer
  Baustein des Roster-Pakets, unabhängig von der Bewerbung (Entscheidung E7).

### 6.6 Datenschutz und Aufräumen (Vorschlag)

- Nur die Felder, die die Gilde zur Entscheidung braucht. Keine IP-Adresse in der Bewerbung; Flood Control des Core
  speichert sie getrennt und löscht nach 31 Tagen (F8).
- Löschfristen per Cronjob, Werte siehe Entscheidung E5. Zurückgezogene Bewerbungen werden sofort gelöscht.
- Hinweistext und Verweis auf die Datenschutzerklärung im Formular; den Text der Datenschutzerklärung liefert der
  Inhaber.

### 6.7 Paket

Vorschlag: eigenes Paket `de.pf90.lootandorder.applications`, das das Roster-Paket voraussetzt (API-Client,
Battle.net-Einstellungen, Charakterdaten) und `CharacterRules` aus dem Avatar-Paket nutzt. So bleibt das Roster
unverändert, und die Bewerbung lässt sich getrennt installieren oder entfernen (Entscheidung E6).

### 6.8 Umfang in Stufen (Vorschlag)

1. **Grundumfang:** Formular mit Weg „ohne Battle.net“ (`CharacterRules`), Captcha und Flood Control, Statusseite mit
   Link, Liste und Detailseite für die Gilde, Status-Aktionen, Nachrichten in beide Richtungen, interne Kommentare,
   Benachrichtigungen, Rechte, Löschfristen.
2. **Battle.net im Formular:** Anmeldung ohne Konto, Auswahl aus der Charakterliste.
3. **Übergang zum Mitglied:** Einladung zur Registrierung, Bewerbung dem Konto zuordnen.
4. **Optional:** Thema in „Bewerbungsbesprechung“ (F2), Registrierung und Anmeldung mit Battle.net (E7).

Je Stufe gilt wie bisher: lokal testen, dokumentieren, Freigabe für die Testinstanz einholen.

## 7. Entscheidungen für den Inhaber

| Nr. | Frage | Vorschlag |
|---|---|---|
| E1 | Idee 1 oder Idee 2 als Grundlage? | Idee 2 mit Link und Battle.net aus Idee 1 (Abschnitt 5) |
| E2 | Battle.net im Formular: Pflicht, empfohlen oder weglassen? | empfohlen, mit Weg ohne Battle.net als Rückfall; Pflicht würde Bewerber ohne Zugang zu ihrem Konto ausschließen |
| E3 | Kontaktweg: keiner (nur Link), E-Mail freiwillig oder E-Mail Pflicht? | E-Mail freiwillig: ohne E-Mail ist der Link der einzige Zugang, mit E-Mail kommen Antworten per Mail und der Link lässt sich neu anfordern |
| E4 | Wer sieht Bewerbungen standardmäßig? | nur Administratoren; Offiziere schaltet der Inhaber im ACP frei |
| E5 | Löschfristen | abgelehnt: 30 Tage nach Entscheidung; ohne Entscheidung: 90 Tage nach letzter Aktivität; angenommen: bis zur Registrierung, höchstens 30 Tage, danach nur noch am Konto |
| E6 | Eigenes Paket oder Teil des Roster-Pakets? | eigenes Paket, setzt das Roster-Paket voraus |
| E7 | Registrierung und Anmeldung mit Battle.net für Mitglieder später als eigener Baustein? | ja, getrennt planen; nicht Voraussetzung für die Bewerbung |
| E8 | Dürfen auch Registrierte das Formular nutzen, etwa Gäste, die schon ein Konto haben? | ja; die Bewerbung wird dann gleich dem Konto zugeordnet |
| E9 | Was passiert mit dem Themenformular „Bewerbung“ und dem Forum „Bewerbung einreichen“? | bleiben bis zur Freigabe des Moduls auf der Testinstanz, danach entfernen bzw. auf das Modul verweisen |

## 8. Offene Prüfpunkte vor der Umsetzung

- Antwortet die Profil-API auf WoW Forever für Charaktere außerhalb der Gilde (Abfrage nach Name und Realm)? Bisher
  belegt ist nur die Abfrage von Gildenmitgliedern über die 30-Tage-Aktualisierung.
- Liefert `/profile/user/wow` bei einer Anmeldung ohne Konto dieselben Daten wie bei der Verknüpfung (zu erwarten,
  da derselbe Ablauf; ungeprüft)?
- Erlauben die Blizzard-Nutzungsbedingungen das kurzzeitige Speichern der Charakterdaten von Nicht-Mitgliedern für die
  Bewerbung? Zu prüfen wie die 30-Tage-Regel in `docs/guild-plugins-evaluation.md` §2.6.
- Text der Datenschutzerklärung (liefert der Inhaber).
