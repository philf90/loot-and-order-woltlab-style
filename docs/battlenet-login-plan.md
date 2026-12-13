# E7: Registrierung und Anmeldung mit Battle.net – Plan

Stand: **2026-12-13**. Status: **umgesetzt, lokal getestet und auf der Testinstanz installiert** (Roster 0.16.0,
Bewerbungen 0.3.0; Abschnitt 12; Option dort aus). Entschieden: D1 am 2026-12-12 (Abschnitt 4.7), D2–D7 am 2026-12-12 wie vorgeschlagen
(Abschnitt 5); D8 am 2026-12-13 wie vorgeschlagen, ohne Filter (Abschnitt 11). Registrierungseinstellungen beider
Systeme lesend geprüft (2026-12-12, Abschnitt 10). Auftrag des Inhabers
(2026-12-12): „Punkt E7 die Registrierung über Battle.net bitte als Nächstes ausplanen. Planungsdokument dafür erstellen
und die Ergebnisse als Artefakt präsentieren.“ Herkunft: E7 in `docs/application-concept.md` („ja, gerne später als
eigener Baustein“), O5 in `docs/guild-plugins-open-items.md`.

Kennzeichnung: **geprüft** = im Quelltext (Repository oder Core 6.2.9, lokal installiert unter `/var/www/wsc`) selbst
nachgelesen; **Drittquelle** = nicht von Blizzard oder WoltLab selbst; **offen** = nicht geprüft oder erst bei der
Umsetzung zu klären.

## 1. Ziel

Mitglieder legen ihr Forenkonto mit ihrem Battle.net-Konto an und melden sich danach mit Battle.net an. Die
Charaktere des Kontos sind dabei sofort verknüpft, ohne den zweiten Schritt „Mit Battle.net verknüpfen“ auf
„Meine Charaktere“.

**Was E7 nicht leisten kann (geprüft, s. Befunde 6 und 7):** eine Registrierung „mit einem Klick“. Battle.net gibt keine
E-Mail-Adresse heraus; der Core verlangt bei jeder Registrierung Benutzername und E-Mail-Adresse und bestätigt die
Adresse dann je nach Einstellung per Mail. Es entfallen Passwort und Captcha, nicht das Formular.

## 2. Befunde

| Nr. | Befund | Beleg |
|---|---|---|
| 1 | Der Core 6.2.9 hat eine allgemeine OAuth-2-Basisklasse `AbstractOauth2AuthAction` (seit 6.1) mit `state`-Prüfung gegen CSRF und Abweisung von Suchmaschinen-Sitzungen. Die Rosterverknüpfung und die Bewerbungsanmeldung erben bereits davon. | geprüft, `lib/action/AbstractOauth2AuthAction.class.php` Z. 57, 162; `packages/roster/files/lib/action/LootAndOrderBattleNetAction.class.php`; `packages/applications/files/lib/action/LootAndOrderApplicationAuthAction.class.php` |
| 2 | Ablauf der Basisklasse (`processUser()`, Z. 260 ff.): Ist das externe Konto über `wcf1_user.authData` = `<anbieter>:<id>` einem Benutzer zugeordnet, meldet sie den Gast direkt an (`changeUser`, Ereignis `UserLoggedIn`). Kennt sie das Konto nicht, leitet sie Gäste zur Registrierung um und angemeldete Benutzer zur Kontoverwaltung (`#3rdParty`). | geprüft, Z. 260–305, 311 |
| 3 | Bei der Anmeldung über einen Drittanbieter fragt der Core **keinen zweiten Faktor** ab: `processUser()` ruft `changeUser()` direkt auf, das Anmeldeformular dagegen `changeUserAfterMultifactorAuthentication()`. | geprüft, `AbstractOauth2AuthAction` Z. 274; `lib/form/LoginForm.class.php` Z. 37 |
| 4 | Konten mit Zugriff auf die Administrationsoberfläche können im Core keinen Drittanbieter verbinden; die Kontoverwaltung blendet die Knöpfe aus und liest die Felder nicht. | geprüft, `lib/form/AccountManagementForm.class.php` Z. 193; `templates/accountManagement.tpl` Z. 190 |
| 5 | Umleitung zur Registrierung (`redirectToRegistration()`, Z. 331 ff.): Die Basisklasse legt Benutzername und E-Mail des Anbieters in die Sitzung und schaltet das Captcha für diese Registrierung ab. | geprüft, Z. 331–345 |
| 6 | `RegisterForm` mit Drittanbieter: kein Passwortfeld, das Konto wird **ohne Passwort** angelegt. `authData` setzt der Core nur für GitHub, Facebook, Google und Twitter; jedes andere Paket setzt es über das Ereignis `registerVia3rdParty` in `additionalFields` (öffentlich). Als bestätigt gilt die E-Mail nur, wenn sie der Anbieter geliefert hat und unverändert blieb; sonst folgt die Aktivierung nach `REGISTER_ACTIVATION_METHOD`. | geprüft, `lib/form/RegisterForm.class.php` Z. 140, 344, 373–420; `lib/form/AbstractForm.class.php` Z. 51 |
| 7 | Battle.net liefert keine E-Mail-Adresse. `/oauth/userinfo` enthält `sub`, `id` und die BattleTag. Keine offizielle Feldliste gefunden; Blizzards OpenID-Konfiguration nennt weder Scopes noch Felder. Endgültig belegt erst durch die Prüfung der Feldnamen (4.8). | Drittquellen, schon in `docs/application-concept.md` F4; dazu (abgerufen 2026-12-13): `https://oauth.battle.net/.well-known/openid-configuration` (ohne `scopes_supported` und `claims_supported`); Blizzard-Forum „Get email on oauth“ (2020) und „User's personnel information reteirival“ (2022), Antworten von Forums-MVPs, nicht von Blizzard-Mitarbeitern; Auth.js `@auth/core` 0.34.3 `providers/battlenet.ts` Z. 96–100 (`email: null`). Die Entwicklerdokumentation auf develop.battle.net ließ sich ohne Browser nicht lesen |
| 8 | Die Kontoverwaltung verlangt für jede Änderung das aktuelle Passwort, **außer** das Konto hat `authData`. Ein Konto ohne Passwort und ohne `authData` könnte dort also nichts ändern. Wie `User::checkPassword()` mit leerem Passwort reagiert, ist **offen**; der Entwurf vermeidet diesen Zustand. | geprüft, `AccountManagementForm` Z. 217–224, 251–254, 398 |
| 9 | Verbinden und Trennen in der Kontoverwaltung behandelt der Core nur für die vier eingebauten Anbieter. Das Template zeigt für jedes Konto mit `authData` den Haken „`{anbieter}Disconnect`“ und hat das Ereignis `3rdpartyFields`. Das Trennen setzt `authData` auf leer; das Passwort bleibt leer, der Benutzer setzt es über „Passwort vergessen“. | geprüft, `AccountManagementForm` Z. 180–204, 405–470; `accountManagement.tpl` Z. 183–243 |
| 10 | „Passwort vergessen“ leitet Konten mit `authData` zum Controller `ucfirst(<anbieter>) . 'Auth'` weiter. Der Name des Anbieters muss also zum Namen der Anmelde-Aktion passen. | geprüft, `lib/form/LostPasswordForm.class.php` Z. 136–150; `User::getAuthProvider()` |
| 11 | Die Knöpfe für Drittanbieter stehen in `thirdPartySsoButtons.tpl` (Anmeldeformular und Registrierungsseite) mit dem Template-Ereignis `3rdpartyButtons`. Ein Symbol `battle-net` liefert der Core mit (Font Awesome 7, Marken). | geprüft, `templates/thirdPartySsoButtons.tpl`; `LoginForm.class.php` Z. 27; `templates/register.tpl` Z. 201; `icon/font-awesome/v7/brands/battle-net.svg` |
| 12 | Gesperrte Benutzer weist der Core bei jeder Anfrage ab, unabhängig vom Anmeldeweg (Middleware). | geprüft, `lib/http/middleware/CheckUserBan.class.php` Z. 29–60 |
| 13 | Das Roster speichert die Verknüpfung in `wcf1_lootandorder_battlenet_account` (`userID` Primärschlüssel, `region` + `accountID` eindeutig, Löschung mit dem Benutzer). `CharacterStore::getUserIDByAccount()` findet den Benutzer zu einem Konto. Die Verknüpfung prüft den Besitz der Charaktere über `/profile/user/wow`. | geprüft, `install_de.pf90.lootandorder.roster.php` Z. 170–195; `CharacterStore.class.php` Z. 38, 265 ff. |
| 14 | Die Rosterverknüpfung lehnt Gäste ab und ist bewusst „kein Login-Ersatz“. Für die Bewerbungsanmeldung musste im Blizzard-Client eine **zweite Weiterleitungs-URL** eingetragen werden; jede neue Anmelde-Aktion braucht eine eigene. | geprüft, `LootAndOrderBattleNetAction` Z. 25–26, 45 ff.; `docs/applications-package.md` „Einrichtung (Inhaber)“ Nr. 2 |
| 15 | Die Übernahme einer angenommenen Bewerbung (E13) hängt am Ereignis `saved` von `RegisterForm` und an einer Sitzungsvariable. Sie funktioniert unabhängig davon, wie das Formular erreicht wurde. | geprüft, `LootAndOrderApplicationRegisterListener.class.php` |
| 16 | Lokal ist `REGISTER_ACTIVATION_METHOD` = 1 (Bestätigung per E-Mail), die Registrierung ist offen, Captcha an. Testinstanz und Zielseite: Registrierung offen, Aktivierung per E-Mail, Nutzungsbedingungen an (Abschnitt 10). | geprüft lokal, `/var/www/wsc/options.inc.php`; Testinstanz und Zielseite im ACP, nur lesend |
| 17 | Ein fertiges Plugin für 6.2.9 gibt es nicht („Login with Battle.net“ nur bis 5.5). | Plugin-Store, schon in `docs/application-concept.md` F6 |
| 18 | Templates sucht der Core nach Anwendung und Name, nicht nach Paket. Jedes Paket kann also Templates eines anderen einbinden, wenn es dieses voraussetzt. Das Bewerbungs-Paket bindet heute schon `__lootAndOrderArmoryDoll` und `__lootAndOrderArmoryPanels` des Rosters ein. | geprüft, `lib/system/template/TemplateEngine.class.php` Z. 499–545; `packages/applications/templates/__lootAndOrderApplicationArmory.tpl` Z. 36, 41; `packages/applications/package.xml.in` Z. 26 |
| 19 | Optionen und Tabellen gehören dem Paket, das sie angelegt hat. Eine Option gleichen Namens aus einem anderen Paket bricht die Installation ab; Tabellen fremder Pakete lassen sich weder ändern noch löschen. Ein Umzug von Client-ID, Secret, Region oder Verknüpfungstabelle in ein anderes Paket bräuchte neue Namen und eine Datenmigration. Ob Dateien den Besitzer wechseln können, ist **offen**. | geprüft, `OptionPackageInstallationPlugin.class.php` Z. 169–170; `DatabaseTableChangeProcessor.class.php` Z. 1123–1183 (`foreignTableDrop`, `foreignColumnChange`) |

## 3. Zwei Modelle

| | Modell A: Konto aus Battle.net | Modell B: zusätzliche Anmeldeart |
|---|---|---|
| Für wen | neue Konten, über Battle.net registriert | bestehende Konten mit Passwort, deren Battle.net im Roster verknüpft ist |
| Anmeldung | nur mit Battle.net (kein Passwort, Befund 6) | Passwort **oder** Battle.net |
| Speicherung | `authData` = `lootAndOrderBattleNet:<region>:<konto-id>` und Zeile in der Rostertabelle | nur die vorhandene Rostertabelle (Befund 13) |
| Core-Funktionen | „Passwort vergessen“ leitet zu Battle.net (Befund 10), Kontoverwaltung ohne Passwortabfrage (Befund 8), Trennen (Befund 9) | unverändert |
| Risiko | Zugang hängt am Battle.net-Konto; ohne Battle.net hilft „Passwort vergessen“ nach dem Trennen oder ein Administrator | umgeht Passwort und zweiten Faktor (Befund 3) → Ausnahmen nötig (D3) |

Der Vorschlag nutzt **beide**: A für neue Konten, B für bestehende (D2, D3). Den Core-Weg „bestehendes Konto in der
Kontoverwaltung verbinden“ nutzt der Entwurf **nicht**, weil der Core dabei das Passwort löscht (Befund 9:
`password = null` beim Verbinden) und das für bestehende Mitglieder ein unnötiger Eingriff wäre.

## 4. Entwurf (entschieden 2026-12-12)

### 4.1 Ort und Bausteine

**Roster 0.16.0** (geplant als 0.13.0; 0.13.0–0.15.0 sind inzwischen anders vergeben, Abschnitt 11), als abgegrenzter Teil (D1, entschieden 2026-12-12, Abschnitt 4.7). Das Roster hat Client-ID,
Secret, Region, API-Client und die Verknüpfungstabelle; ein eigenes Paket müsste all das ohnehin voraussetzen.

**Abgrenzung im Roster (Ergänzungen zu D1):**
1. **Eigener Namensraum:** Logik und Hilfsklassen der Anmeldung unter `wcf\system\lootandorder\login\`, getrennt vom
   übrigen Roster-Code. Vom Roster nutzt die Anmeldung nur `BlizzardApiClient` und `CharacterStore`.
2. **Einbau-Baustein:** Template `__lootAndOrderBattleNetLoginButton`, das jede Seite und jedes Paket mit Roster-Abhängigkeit
   einbinden kann (Befund 18). Die Knöpfe auf Anmelde- und Registrierungsseite nutzen denselben Baustein.
3. **Schalter im ACP:** Option „Anmeldung mit Battle.net erlauben“ (`lootandorder_battlenet_login`), Vorgabe **aus**.
   Aus bedeutet: keine Knöpfe, keine neuen Registrierungen, keine Anmeldung bestehender Konten über die
   Roster-Verknüpfung (Modell B). Konten, die schon über Battle.net registriert wurden (Modell A, ohne Passwort),
   können sich weiter mit Battle.net anmelden; sonst wären sie ausgesperrt (Befunde 6, 10).

| Baustein | Aufgabe |
|---|---|
| `LootAndOrderBattleNetAuthAction` (neu, erbt `AbstractOauth2AuthAction`) | Anmeldung und Registrierung für Gäste. Anbietername `lootAndOrderBattleNet`, damit „Passwort vergessen“ die Aktion findet (Befund 10). Token-Tausch wie die Rosterverknüpfung (HTTP-Basic). Scope `openid wow.profile`. Angemeldete Benutzer werden zu „Meine Charaktere“ geleitet. |
| `BattleNetLogin` (neu, reine Logik) | Welches Forenkonto gehört zum Battle.net-Konto; ob es sich so anmelden darf (D3); Vorschlag für den Benutzernamen (D5); Format von `authData`. Ohne Datenbank testbar. |
| Listener auf `RegisterForm` (`registerVia3rdParty`, `saved`) | setzt `authData`; legt nach dem Speichern die Verknüpfung und die Charaktere an (wie `CharacterStore::linkBattleNetAccount()`) und räumt die Sitzungsvariablen ab. |
| Listener auf `AccountManagementForm` | Haken „Battle.net trennen“ verarbeiten (Befund 9). |
| Template `__lootAndOrderBattleNetLoginButton` (neu) | Einbau-Baustein für den Knopf „Mit Battle.net anmelden“, Symbol `battle-net` des Core; zeigt nichts, wenn die Option aus ist oder der Besucher angemeldet ist. |
| Template-Listener `3rdpartyButtons` | bindet den Baustein auf Anmelde- und Registrierungsseite ein (Befund 11). |
| `LoginResponseReport` (neu, wie `AccountProfileReport`) | Feldnamen und Typen von `userinfo` und `id_token` ohne Werte für die ACP-Übersicht (4.8). |
| Option `lootandorder_battlenet_login` (neu) | Schalter „Anmeldung mit Battle.net erlauben“, Vorgabe aus (s. o.). |
| Sprachvariablen | `wcf.user.3rdparty.lootAndOrderBattleNet`, `.login`, `.register`, `.disconnect`, `.disconnect.success`, `.connect.error.inuse` u. a. (de, en) |
| ACP | Beschreibung der Option „Client-ID“ zeigt zusätzlich die neue Weiterleitungs-URL. |

### 4.2 Ablauf

1. Gast klickt auf **„Mit Battle.net anmelden“** (Anmelde- oder Registrierungsseite oder eine Seite mit dem
   Einbau-Baustein; nur bei eingeschalteter Option).
2. Battle.net-Anmeldung; zurück mit `code`; Tausch gegen ein Benutzer-Token (wird nicht gespeichert).
3. `/oauth/userinfo` → Konto-ID; `/profile/user/wow` → Charaktere (wie bei der Verknüpfung).
4. Suche nach dem Forenkonto, in dieser Reihenfolge:
   1. `authData` = `lootAndOrderBattleNet:<region>:<id>` (Modell A);
   2. Rostertabelle (`region`, `accountID`) (Modell B).
5. **Gefunden und zulässig (D3):** anmelden, Charakterliste auffrischen (wie bei der Verknüpfung), weiter zur Seite,
   von der der Gast kam.
6. **Gefunden, aber ausgeschlossen (D3):** Hinweis „Für dieses Konto bitte mit Passwort anmelden“, keine Anmeldung.
7. **Nicht gefunden:** weiter zur Registrierung des Core. Benutzername vorbelegt (D5), E-Mail leer, kein Passwort,
   kein Captcha (Befunde 5, 6). Nutzungsbedingungen wie bei jeder Registrierung.
8. Nach dem Absenden: Konto mit `authData`; Verknüpfung und Charaktere sofort angelegt; Gildenabgleich wie nach der
   Verknüpfung. Aktivierung nach den Einstellungen des Forums (bei „per E-Mail“ also Bestätigungsmail).
9. Gruppen: Der Core vergibt die Standardgruppen (bei Aktivierung per E-Mail bis dahin „Jeder“ und „Gäste“). Danach
   läuft wie nach jeder Verknüpfung `GuildMemberGroupSync::runSafely()` (Roster 0.15.0): Ist ein Charakter mit
   Gildenrang dabei und die Option „Gruppe für Gildenmitglieder“ gesetzt, kommt die Gruppe sofort dazu, auch vor der
   E-Mail-Bestätigung (Abschnitt 11, D8).

### 4.3 Regeln

- **Ein Battle.net-Konto gehört höchstens einem Forenkonto.** Geprüft in beiden Speichern: Registrierung nur, wenn
  weder `authData` noch Rostertabelle das Konto kennen. Die Rosterverknüpfung lehnt ein Konto zusätzlich ab, wenn es
  als `authData` eines anderen Benutzers eingetragen ist (heute prüft sie nur die eigene Tabelle).
- **Trennen auf „Meine Charaktere“** bei einem Konto aus Modell A: Die Charaktere werden gelöst; die Anmeldung über
  `authData` bleibt. Hinweis im Dialog.
- **Trennen in der Kontoverwaltung** (Modell A): `authData` leer; die Rosterverknüpfung bleibt. Hinweis, dass danach
  „Passwort vergessen“ ein Passwort setzt (Befund 9).
- Gesperrte Benutzer: Core-Middleware (Befund 12); keine eigene Prüfung.
- Wartungsmodus: wie `GithubAuthAction` (`AVAILABLE_DURING_OFFLINE_MODE = true`); Zugriff regeln weiter die
  Gruppenrechte.

### 4.4 Bewerbungen (D6)

Auf der Statusseite einer angenommenen Bewerbung zusätzlich **„Konto mit Battle.net anlegen“**. Es setzt dieselbe
Sitzungsvariable wie „Konto anlegen und Bewerbung übernehmen“ (E13) und leitet zu Battle.net statt zum Formular. Die
Übernahme selbst bleibt unverändert (Befund 15). Bewerbungen 0.3.0, Voraussetzung Roster ≥ 0.16.0.

### 4.5 Datenschutz

- Neu gespeichert wird nur `authData` (Konto-ID, die die Rostertabelle schon heute führt). BattleTag und Token werden
  nicht gespeichert. Ab Roster 0.16.2 zeigt die Registrierungsseite die BattleTag der Person selbst an („Dein
  Battle.net-Konto Name#1234 ist verbunden.“; Inhaber 2026-12-13: „Das BattleTag anzuzeigen ist der deutlichste und eindeutigste Weg. Bitte umsetzen.“); sie liegt dafür nur in der Sitzung, bis
  die Registrierung abgeschlossen ist oder die Sitzung abläuft.
- Der Text der Datenschutzerklärung (Inhaber) sollte die Anmeldung mit Battle.net nennen. **Umgesetzt 2026-12-13 auf
  der Zielseite** (Auftrag des Inhabers: „Entwerfe und ergänze einen sinnvollen passenden Satz für die
  Datenschutzerklärung“): neuer Abschnitt in der CMS-Seite „Datenschutzerklärung“ des Core, Teil 3 nach „Registrierung
  mit GitHub“, nach dessen Muster; deutsch und englisch. Nicht rechtlich geprüft. Wortlaut (deutsch):

  > **Registrierung und Anmeldung mit Battle.net**
  >
  > Statt einer direkten Registrierung auf unserer Website können Sie sich mit Ihrem Battle.net-Konto registrieren und
  > anmelden. Außerdem können Sie Ihr Battle.net-Konto unter „Meine Charaktere“ mit Ihrem Benutzerkonto verknüpfen.
  > Anbieter dieses Dienstes ist die Blizzard Entertainment Ireland Limited, Blackpool Retail Park, Co. Cork, Cork,
  > Irland; für bestimmte Plattformdienste die Blizzard Entertainment, Inc., One Blizzard Way, Irvine, CA 92618-3616, USA.
  >
  > Wenn Sie sich für die Registrierung, Anmeldung oder Verknüpfung mit Battle.net entscheiden, werden Sie auf die
  > Plattform von Battle.net weitergeleitet. Dort melden Sie sich mit Ihren Battle.net-Zugangsdaten an und stimmen der
  > Weitergabe zu. Wir erhalten dadurch folgende Daten: Battle.net-Konto-ID; BattleTag; Liste Ihrer
  > World-of-Warcraft-Charaktere.
  >
  > Ihr Battle.net-Passwort und Ihre E-Mail-Adresse erhalten wir nicht. Die Konto-ID speichern wir, um Sie bei der
  > Anmeldung wiederzuerkennen. Ihren BattleTag zeigen wir nur während der Registrierung an; er wird nicht dauerhaft
  > gespeichert. Zu Ihren Charakteren speichern wir öffentliche Spieldaten (z. B. Name, Realm, Stufe, Klasse, Volk,
  > Gildenrang, Ausrüstung und Berufe) und zeigen sie im Gilden-Roster an. Charakterdaten, die wir 30 Tage lang nicht
  > bei Blizzard aktualisieren können, werden gelöscht.
  >
  > Die Registrierung, Anmeldung und Verknüpfung mit Battle.net und die damit verbundenen Datenverarbeitungsvorgänge
  > erfolgen auf Grundlage Ihrer Einwilligung (Art. 6 Abs. 1 lit. a DSGVO). Diese Einwilligung können Sie jederzeit mit
  > Wirkung für die Zukunft widerrufen, indem Sie die Verknüpfung unter „Meine Charaktere“ aufheben und die Anmeldung
  > mit Battle.net in Ihren Kontoeinstellungen trennen.
  >
  > Weitere Informationen finden Sie in der Datenschutzerklärung von Blizzard:
  > https://www.blizzard.com/de-de/legal/8c41e7e6-0b61-42c4-a674-c91d8e8d68d3/blizzard-entertainment-datenschutzerklarung

  Belege: Datenfelder Abschnitt 4.8 und Code (`openid wow.profile`, Konto-ID in `authData` und Rostertabelle, BattleTag
  nur in der Sitzung); 30-Tage-Löschung Roster 0.6.0; Anbieter aus der Blizzard-Datenschutzerklärung „Europa, Naher Osten
  und Afrika, aktualisiert 11/14/2022“ (gelesen 2026-12-13). Ablauf: `docs/roster-package.md` „0.16.2 auf der Zielseite“.

### 4.6 Einrichtung durch den Inhaber

1. Im Blizzard-Entwicklerportal beim bestehenden Client eine **dritte Weiterleitungs-URL** eintragen (je Instanz, URL
   steht nach dem Update in der Beschreibung der Option „Client-ID“).
2. Sonst nichts: Client-ID und Secret sind schon eingetragen.

### 4.7 Entscheidung D1: Roster statt eigenem Paket (2026-12-12)

Rückfrage des Inhabers: Wäre ein eigenständiges Paket, das vom Roster aufgerufen wird, besser, damit sich die Anmeldung
auf weiteren Seiten leichter einbinden lässt? Neutrale Bewertung von drei Varianten:

| | V1: im Roster | V2: eigenes Paket, setzt das Roster voraus | V3: Basispaket „Battle.net“, Roster und Bewerbungen setzen es voraus |
|---|---|---|---|
| Einbinden auf weiteren Seiten | ja (Befund 18) | ja, genauso | ja, genauso |
| Wirklich eigenständig | nein | nein: Client, Tabelle und Verknüpfung bleiben im Roster | ja |
| Ganz entfernen | nein, nur abschalten | durch Deinstallation | durch Deinstallation |
| Mehraufwand | keiner | eigenes Build-Skript, Einträge in CI und Release, Versionen, Doku, Installation auf zwei Systemen | wie V2, dazu Umbau von Roster und Bewerbungen |
| Risiko | gering | gering; Roster-Klassen werden zur Schnittstelle | hoch: Optionen und Tabelle umziehen, Live-Daten migrieren (Befund 19) |

Die Richtung „vom Roster aufgerufen“ trifft nicht zu: Den Login startet der Benutzer auf den Seiten des Core, und
die Anmeldung braucht ihrerseits das Roster. Für V1 und V2 gilt gleichermaßen: Fehlt die Anmelde-Aktion, sind Konten
ohne Passwort ausgesperrt; bei V2 ist eine Deinstallation naheliegender.

**Entscheidung des Inhabers (2026-12-12, wörtlich):** „Ja halte D1 im Plan fest mit V1 und den drei Ergänzungen.“
Gemeint sind eigener Namensraum, Einbau-Baustein und Schalter im ACP (4.1). V3 wäre ein eigenes Umbauprojekt mit
Migrationsplan und eigener Freigabe, erst wenn ein Paket Battle.net ohne das Roster braucht.

### 4.8 Prüfung der Feldnamen bei der ersten echten Anmeldung

Auftrag des Inhabers (2026-12-13): „Ja, Prüfung der Feldnamen in den Plan aufnehmen“. Anlass: die Frage, ob sich die
E-Mail-Adresse doch aus dem Battle.net-Konto lesen lässt (Befund 7).

**Ergebnis (2026-12-13, Testinstanz, echte Anmeldungen des Inhabers, im ACP gelesen nach Freigabe „Ja“):** `userinfo`: `battletag` (string), `id` (int), `sub` (string). `id_token`: `at_hash`, `aud`, `azp`, `battle_tag`,
`iss`, `jti`, `nonce`, `sub` (string), `exp`, `iat` (int). Felder mit E-Mail-Bezug: **keine**.
Befund 7 ist damit bestätigt: Battle.net liefert mit diesen Scopes keine E-Mail-Adresse; die Abfrage auf der
Registrierungsseite und die E-Mail-Bestätigung des Core bleiben nötig. Weitere Scopes für eine E-Mail-Adresse sind bei
Blizzard nicht dokumentiert gefunden (Befund 7).

- **Was erfasst wird:** nur die **Namen** (und Typen) der Felder in
  1. der Antwort von `/oauth/userinfo` und
  2. dem `id_token` der Token-Antwort, falls Blizzard eines mitschickt (Scope `openid`); gelesen wird nur der Inhalt
     (Base64url), ohne die Werte zu speichern.
- **Keine Werte:** keine Konto-ID, keine BattleTag, kein Token, kein Bezug zu einem Benutzer. Umsetzung wie
  `AccountProfileReport` mit `ResponseShape::describe()` (Feldnamen und Typen); gespeichert im Registry des Pakets,
  überschrieben bei jeder Anmeldung (nur der letzte Stand).
- **Wo sichtbar:** ACP-Übersicht des Rosters, neben dem Aufbau der Kontoantwort, mit Zeitpunkt.
- **Wann:** bei jeder Anmeldung oder Registrierung über die neue Aktion; ausgewertet nach der ersten echten Anmeldung
  des Inhabers auf der Testinstanz. Ich lese die Feldnamen dann im ACP der Testinstanz (nur lesend, eigene Freigabe).
- **Auswertung:**
  - Kein Feld mit E-Mail-Bezug (`email`, `email_verified` o. ä.): Befund 7 ist bestätigt; der Plan bleibt.
  - Ein solches Feld vorhanden: Folgeversion zur Entscheidung des Inhabers. Die Adresse würde in die Registrierung
    vorbelegt; der Core sieht sie dann als bestätigt an, das Konto ist ohne Bestätigungsmail sofort aktiv
    (Befund 6). Übernommen werden sollte sie nur, wenn Blizzard sie als bestätigt kennzeichnet.

## 5. Entscheidungen des Inhabers

D2–D7 entschieden am 2026-12-12 (wörtlich): „Die Vorschläge für D2 bis D7 sind akzeptiert.“ Die Spalte „Vorschlag“
ist damit die Entscheidung; die Alternativen sind verworfen.

| Nr. | Frage | Entscheidung | Verworfene Alternative |
|---|---|---|---|
| D1 | Wo? | **entschieden 2026-12-12:** Roster mit eigenem Namensraum (Version 0.16.0, Abschnitt 11), Einbau-Baustein und Schalter im ACP (4.1, 4.7) | – |
| D2 | Konten aus der Battle.net-Registrierung | **ohne Passwort, nur Battle.net** (Modell A, Core-Standard für Drittanbieter) | Passwort bei der Registrierung zusätzlich verlangen (zwei Wege, aber mehr Hürde) |
| D3 | Battle.net-Anmeldung für bestehende Konten mit Roster-Verknüpfung | **ja, außer** Konten mit Administrationszugang und Konten mit aktivem zweiten Faktor (Befunde 3, 4) | nein, nur Konten aus D2 |
| D4 | Wer darf sich über Battle.net registrieren? | **jeder mit Battle.net-Konto**: Solange die normale Registrierung offen ist (auf Testinstanz und Zielseite offen, Abschnitt 10), schützt eine Beschränkung nichts | nur Konten mit einem Charakter in der Gilde oder einer angenommenen Bewerbung |
| D5 | Vorschlag für den Benutzernamen | **Charaktername** (Gildencharakter mit der höchsten Stufe, sonst leer), änderbar | BattleTag ohne Nummer (würde die BattleTag öffentlich machen) oder leer |
| D6 | Knopf auf der Statusseite angenommener Bewerbungen | **ja**, Bewerbungen 0.3.0 | später |
| D7 | Reihenfolge | **nach** der Prüfung der Registrierungseinstellungen auf Testinstanz und Zielseite (nur lesend) | sofort |
| D8 | Gruppe „Gildenmitglied“ vor der E-Mail-Bestätigung (Abschnitt 11) | **entschieden 2026-12-13: ohne Filter** („D8 bleibt ohne Filter.“), wie Roster 0.15.0 | erst nach der Bestätigung |

## 6. Sicherheit

| Risiko | Maßnahme |
|---|---|
| CSRF im OAuth-Ablauf | `state` der Basisklasse (Befund 1) |
| Zweiter Faktor und Passwort umgangen | Modell B nicht für Administratoren und Konten mit zweitem Faktor (D3) |
| Übernahme fremder Konten über Battle.net | Zuordnung nur aus belegter Verknüpfung (Konto-ID von Blizzard); ein Battle.net-Konto je Forenkonto (4.3) |
| Unbestätigte E-Mail | `registerVia3rdParty` bleibt `false` (Battle.net liefert keine Adresse, Befund 6) |
| Verlust des Battle.net-Zugangs | „Passwort vergessen“ nach dem Trennen oder Administrator (Befund 9) |
| Bots | Battle.net-Konto als Hürde (Core-Annahme, Befund 5); Spam-Prüfung des Core bleibt aktiv |

## 7. Tests

| Ebene | Prüfung |
|---|---|
| Build | `BattleNetLogin`: Zuordnung, Ausschlüsse, Namensvorschlag (gültig nach `UserRegistrationUtil::isValidUsername()`), `authData`-Format; Sprachvariablen vollständig |
| Lokal (Instanz `/var/www/wsc`) | Blizzard-Antworten über Guzzle-`MockHandler` (wie in „Tests 0.6.1“ des Rosters): Anmeldung über `authData` und über die Rostertabelle; Ausschluss Administrator und zweiter Faktor; Registrierung → Konto mit `authData`, ohne Passwort, Verknüpfung und Charaktere angelegt; Doppelbelegung abgelehnt; Trennen in Kontoverwaltung und auf „Meine Charaktere“; „Passwort vergessen“ leitet zur Aktion; Übernahme einer Bewerbung (E13) über Battle.net; Schalter aus: keine Knöpfe, keine Registrierung, keine Anmeldung nach Modell B, Konten aus Modell A weiter anmeldbar; Einbau-Baustein auf einer zweiten Seite; Feldnamen-Erfassung (4.8) mit nachgestellter Antwort samt `id_token`: im Registry stehen nur Feldnamen und Typen, keiner der Testwerte |
| Oberfläche | Knöpfe auf Anmelde- und Registrierungsseite, 1440 px und iPhone 13, keine Überbreite, keine Skriptfehler |
| Regression | Rosterverknüpfung, Bewerbungsanmeldung, normale Anmeldung und Registrierung |
| Testinstanz (Freigabe) | Weiterleitung zu `oauth.battle.net` mit richtiger `redirect_uri`; **echte Anmeldung nur durch den Inhaber** (eigenes Battle.net-Konto; ich habe keins); danach Feldnamen von `userinfo` und `id_token` im ACP lesen (4.8) |

## 8. Offen

- ~~Ob Battle.net doch eine E-Mail-Adresse liefert~~ geklärt am 2026-12-13 (4.8): **nein**, weder in `userinfo` noch
  im `id_token` (Scope `openid wow.profile`).
- ~~Registrierungseinstellungen auf Testinstanz und Zielseite~~ geprüft am 2026-12-12 (Abschnitt 10).
- Ob auf der Zielseite die Schlüssel für reCAPTCHA eingetragen sind: nicht gelesen (Zugangsdaten). Für die
  Battle.net-Registrierung ohne Belang, weil sie kein Captcha zeigt (Befund 5).
- Ob die Konto-ID einer Region auf allen Regionen gleich ist: nicht belegt; deshalb steht die Region in `authData`.
- Vorgaben Blizzards zur Gestaltung eines „Mit Battle.net anmelden“-Knopfs: nicht gelesen. Umgesetzt ist ein
  neutraler dunkelgrauer Knopf mit dem Battle.net-Symbol aus Font Awesome (wie der GitHub-Knopf des Core).
- Aktueller Wortlaut der Blizzard-API-Nutzungsbedingungen (wie schon in `docs/application-concept.md` §8).
- `User::checkPassword()` mit leerem Passwort (Befund 8): nur relevant, falls D2 anders entschieden wird.

## 9. Umfang und Schritte

1. ~~Entscheidungen D1–D7~~ erledigt (2026-12-12).
2. ~~Lesend: Registrierungseinstellungen beider Systeme~~ erledigt (2026-12-12, Abschnitt 10).
3. ~~Roster 0.16.0 und Bewerbungen 0.3.0: Code, Tests, Doku, Versionen~~ erledigt (2026-12-13, lokal; Abschnitt 12).
4. Abnahme lokal, dann Testinstanz (Freigabe), Weiterleitungs-URL durch den Inhaber, echte Anmeldung durch den
   Inhaber, Zielseite (Freigabe).

Geschätzter Umfang: kleiner als Roster 0.9.0, größer als 0.12.0 (eine Aktion, eine Logikklasse, drei Listener, ein
Template-Listener, ein Einbau-Template, eine Option, Sprachvariablen; keine neue Tabelle).

## 10. Prüfung der Registrierungseinstellungen (2026-12-12)

Freigabe: „Ja lesend prüfen“ (2026-12-12), Ablauf nach D7. Skript mit Playwright: Anmeldung im ACP, danach jeder POST
im Browser abgebrochen; alle 9 Optionsseiten aus dem ACP-Menü durchsucht. Ausgegeben wurden nur Optionswerte; Listen
(verbotene Namen u. a.) nur als Zeilenzahl, Schlüssel nicht gelesen. Nichts gespeichert.

| | Testinstanz (`claude_test`) | Zielseite (`lao_bot`) |
|---|---|---|
| Zeit (UTC) | 10:09:24–10:09:36 und 10:10:07–10:10:22 | 10:09:46–10:10:03 |
| Registrierung deaktivieren | nein | nein |
| Aktivierungsmethode | Benutzer aktiviert sich durch E-Mail-Bestätigung (1) | Benutzer aktiviert sich durch E-Mail-Bestätigung (1) |
| Nutzungsbedingungen | an | an |
| Aktion bei Spam-Erkennung | Registrierung erfordert manuelle Freischaltung | Registrierung erfordert manuelle Freischaltung |
| Benutzername | 3–25 Zeichen; irreführende Kombinationen von Schriftsystemen beschränkt | 3–25 Zeichen; irreführende Kombinationen von Schriftsystemen beschränkt |
| Mindestalter | 0 | 0 |
| Captcha in der Registrierung | an, Captcha-Art „(Kein Captcha)“ | an, Captcha-Art reCAPTCHA |
| Seiten mit den Optionen | `option/32` (Registrierung), `option/46` (Captcha) | `option/32`, `option/46` |
| Prüfwerte | 0 Skriptfehler, 0 HTTP-5xx, 1 POST (Anmeldung), danach 0 | 0 Skriptfehler, 0 HTTP-5xx, 1 POST (Anmeldung), danach 0 |

Die Testinstanz wurde zweimal gelesen, weil der erste Lauf nach der Registrierungsseite stoppte und die Captcha-Seite
nicht erfasste.

**Folgen für die Umsetzung:**
- Battle.net liefert keine E-Mail (Befund 7); `registerVia3rdParty` bleibt `false`. Auf beiden Systemen endet die
  Registrierung mit Battle.net deshalb wie jede andere mit der Bestätigungsmail (Befund 6). Bis zur Bestätigung ist
  das Konto in den Gruppen „Jeder“ und „Gäste“ (`RegisterForm::save()`). Die Verknüpfung der Charaktere entsteht
  trotzdem sofort.
- Nutzungsbedingungen sind an: Der Haken erscheint auch bei der Registrierung mit Battle.net (`RegisterForm::validate()`).
- Benutzername mindestens 3 Zeichen: Ist der vorgeschlagene Charaktername kürzer oder sonst ungültig, bleibt das Feld
  leer (D5).
- Die Spam-Prüfung des Core verlangt bei einem Treffer eine Freischaltung durch Administratoren; das gilt für beide Wege.
- D4 bleibt begründet: Die normale Registrierung ist auf beiden Systemen offen.

## 11. Abgleich mit Roster 0.13.0–0.15.0 (2026-12-13)

Auftrag des Inhabers (2026-12-13): „Ja, Roster und Bewerbungen umsetzen. Für Roster gab es allerdings zwischenzeitlich
Updates. Zuerst den frischen Stand holen und nochmal gegen den Plan prüfen“. Grundlage: `main` bis `bf49aae` (Roster
0.13.0 Trophäen-Bedingungen, 0.14.0 „Zuletzt online“, 0.15.0 Gruppe für Gildenmitglieder; neues Paket Trophäen 0.1.0),
gelesen im Diff `972e63b..bf49aae`. Bewerbungs-Paket unverändert (0.2.3).

| Nr. | Befund | Folge für den Plan |
|---|---|---|
| A1 | Roster-Versionen 0.13.0–0.15.0 sind vergeben, 0.15.0 ist veröffentlicht (Release `bf49aae`), aber laut O2 noch nicht abgenommen und nicht auf der Zielseite. | E7 wird **Roster 0.16.0** auf Basis 0.15.0; Bewerbungen 0.3.0 setzen Roster ≥ 0.16.0 voraus. Die Zielseite braucht vorher 0.15.0 (Freigabe O2) oder bekommt beides in einem Update. |
| A2 | Die Verknüpfung und das Trennen rufen seit 0.15.0 nach dem Gildenabgleich `GuildMemberGroupSync::runSafely()` auf (`LootAndOrderBattleNetAction`, `LootAndOrderBattleNetDisconnectAction`). | Registrierung und Anmeldung mit Battle.net verknüpfen ebenfalls und rufen danach dasselbe auf (4.2 Schritt 8, Anmeldung Schritt 5). |
| A3 | Die Gruppe „Gildenmitglied“ bekommt jeder mit einem Charakter mit Gildenrang, ohne Filter für gesperrte oder **nicht freigeschaltete** Konten (`docs/roster-0.15.0-plan.md` Befund 1, Entscheidung 3: „identisch zu heute“). Rechte liest der Core für angemeldete Benutzer direkt aus `wcf1_user_to_group` (`User::getGroupIDs()`); die Aktivierung (`UserAction::enable()`) fügt nur „Registrierte Benutzer“ hinzu und entfernt nichts. | Wer sich mit Battle.net registriert und einen Gildencharakter hat, hat die Rechte der Gruppe schon vor der E-Mail-Bestätigung. Neu ist das nicht (gilt seit 0.15.0 auch für normal registrierte Konten nach der Verknüpfung), E7 macht es aber zum Regelfall → **D8**. |
| A4 | Trophäen 0.1.0 / Roster 0.13.0: Bedingung „Battle.net verknüpft“ und „Gildencharaktere“ lesen die Verknüpfungstabelle. | Konten aus der Battle.net-Registrierung erfüllen sie wie verknüpfte Konten; keine Änderung nötig. |
| A5 | Roster 0.13.0 stellt vor der Deinstallation automatische Trophäen um (`TrophyUninstallGuard`, Ereignis `PackageUninstallationStarted`). | Eine Deinstallation des Rosters sperrt Konten ohne Passwort aus (4.3). Keine automatische Gegenmaßnahme; Hinweis in den Versionshinweisen und in der Beschreibung der neuen Option. |
| A6 | 0.14.0 schreibt `lastLogin` in `upsertCharacters()`; die Kontoantwort liefert den Wert nicht (bleibt erhalten). | keine Folge. |
| A7 | Die ACP-Übersicht zeigt seit 0.15.0 zusätzlich den Status des Gruppenabgleichs. | `LoginResponseReport` (4.8) kommt in dieselbe Übersicht. |

**D8 (entschieden 2026-12-13: Vorschlag, ohne Filter; Inhaber: „D8 bleibt ohne Filter.“):** Gruppe „Gildenmitglied“ für Konten mit noch offener E-Mail-Bestätigung:

| Vorschlag | Alternative |
|---|---|
| **wie 0.15.0, ohne Filter**: Die Mitgliedschaft hängt am Besitz eines Gildencharakters, und den belegt Battle.net; die E-Mail-Bestätigung belegt nur das Postfach. Gruppe und Trophäe „Unter dem Banner“ bleiben deckungsgleich (Entscheidung 3 aus 0.15.0). | erst nach der Bestätigung: Filter `activationCode = 0` in `GuildMemberGroupSync` und Abgleich bei der Aktivierung; Gruppe und Trophäe wären dann nicht mehr deckungsgleich. |

Umgesetzt ist der Vorschlag; `GuildMemberGroupSync` bleibt unverändert. Die Alternative ist verworfen.

## 12. Umsetzung (2026-12-13)

Roster 0.16.0 und Bewerbungen 0.3.0, gebaut und lokal getestet; Einzelheiten und Nachweise in `docs/roster-package.md`
(„Versionshinweise 0.16.0“, „Tests 0.16.0“) und `docs/applications-package.md` („Versionshinweise 0.3.0“, „Tests
0.3.0“). Ende-zu-Ende 73/73 mit nachgestellten Blizzard-Antworten (Guzzle-`MockHandler`), Logiktest 49/49,
Regressionstests grün. Abschnitt 7 ist bis auf die Zeile „Testinstanz“ abgedeckt.

**Abweichungen vom Entwurf (4.1–4.4):**

| Nr. | Plan | Umsetzung | Grund |
|---|---|---|---|
| U1 | Die Anmeldung nutzt vom Roster nur `BlizzardApiClient` und `CharacterStore` (4.1, Ergänzung 1). | Zusätzlich `CharacterData`, `AccountProfileReport`, `GuildRosterSync`, `GuildMemberGroupSync` und `ResponseShape`. | Charaktere lesen, Gildenabgleich und Gruppenabgleich wie bei der Verknüpfung (A2); Feldnamen-Bericht wie `AccountProfileReport`. |
| U2 | Logik unter `wcf\system\lootandorder\login\`. | `BattleNetLogin` und `LoginResponseReport` dort; die gemeinsamen OAuth-Teile von Verknüpfung und Anmeldung als Trait `wcf\system\lootandorder\TBattleNetOauth`. Aktion und Listener liegen dort, wo der Core sie verlangt (`wcf\action`, `wcf\system\event\listener`). | Verknüpfung und Anmeldung tauschen das Token gleich aus und lesen dieselben Daten; ohne Trait wäre der Code doppelt. Verhalten der Verknüpfung unverändert (Regressionsprüfung im Ende-zu-Ende-Test). |
| U3 | Hinweis „im Dialog“ beim Trennen auf „Meine Charaktere“ (4.3). | Hinweis als Text auf „Meine Charaktere“, nur für Konten mit Battle.net-Anmeldung. | Der Bestätigungsdialog gehört zum bestehenden Trennen-Knopf; ein fester Hinweis auf der Seite ist ohne Eingriff in den Dialog sichtbar. |
| U4 | Listener auf `saved` räumt die Sitzungsvariablen ab (4.1). | Der Core räumt sie ab: `changeUser()` vor `saved` behält nur gemeldete Sitzungsvariablen. Der Listener räumt nur ab, wenn er die Registrierung ablehnt. | geprüft im Core 6.2.9 (`RegisterForm`, `SessionHandler::changeUserVirtual()`). |
| U5 | Knopf mit Symbol `battle-net` (4.1). | Zusätzlich eigene Farbe (dunkelgrau, wie GitHub im Core). | Der Core färbt nur seine eigenen Anbieter; ohne Farbe stand weiße Schrift auf hellem Grund. |
| U6 | Bewerbung: Übernahme wie E13 (4.4). | Zusätzlich: Eine Anmeldung (`UserLoggedIn`) verwirft die gemerkte Übernahme. | Sonst hätte eine spätere Registrierung im selben Browser die Bewerbung übernommen; Lücke seit 0.2.0, durch E7 öfter erreichbar. |

**Befunde bei der Umsetzung:**

- **Modell A unterliegt D3 nicht:** Ein Konto aus der Battle.net-Registrierung meldet sich immer mit Battle.net an,
  auch wenn es später Zugang zur Administrationsoberfläche bekommt; es hat kein Kennwort, ein Ausschluss würde es
  aussperren. Empfehlung: solchen Konten erst nach dem Setzen eines Kennworts (Trennen, „Kennwort vergessen“)
  Administrationsrechte geben. Ob der Core für ein Konto ohne Kennwort einen zweiten Faktor einrichten lässt: nicht
  geprüft.
- **Kennwort:** Der Core speichert für Konten ohne Kennwort einen ungültigen Hash (`Invalid:`), nicht leer;
  Befund 8 (`checkPassword()` mit leerem Kennwort) ist damit gegenstandslos.
- **Skriptfehler des Core:** Die Registrierungsseite im Drittanbieter-Modus wirft im Core 6.2.9 zwei Skriptfehler je
  Aufruf (Kennwort-Skripte ohne Kennwortfeld), gleich mit dem Core-Anbieter GitHub; im `6.2`-Zweig von WoltLab/WCF
  unverändert (gelesen 2026-12-13). Für Battle.net abgefangen mit einem unsichtbaren, deaktivierten Ersatzfeld ohne
  Namen (Template-Listener `register`/`generalFields`), ohne Core-Dateien zu ändern; danach 0 Skriptfehler. Andere
  Anbieter behalten das Core-Verhalten; die eigentliche Korrektur gehört in den Core (Meldung an WoltLab möglich).
- **Knöpfe im Drittanbieter-Modus:** `register.tpl` zeigt die Drittanbieter-Knöpfe auch während einer
  Battle.net-Registrierung (Core-Verhalten, auch bei GitHub).
- **D8** ist wie vorgeschlagen umgesetzt (kein Filter): Das neue Konto erfüllt schon vor der E-Mail-Bestätigung die
  Regel der Gruppe für Gildenmitglieder (Ende-zu-Ende geprüft). Vom Inhaber so entschieden (2026-12-13).
- **Einrichtung:** Im Blizzard Developer Portal muss zusätzlich die Weiterleitungs-URL der Aktion
  `LootAndOrderBattleNetAuth` eingetragen werden (Beschreibung der Client-ID im ACP nennt die beiden des Rosters; mit
  der des Bewerbungs-Pakets sind es drei); danach die Option einschalten.

**Testinstanz (2026-12-13):** Freigabe des Inhabers: „D8 bleibt ohne Filter. Installation auf der Testinstanz ist freigegeben.“ Roster 0.16.0 und
Bewerbungen 0.3.0 installiert, Option „Anmeldung mit Battle.net erlauben“ bewusst **aus** gelassen (nicht freigegeben;
ohne die neue Weiterleitungs-URL im Blizzard-Portal führte der Knopf zu einer Fehlerseite von Blizzard). Nachweis in
`docs/roster-package.md`, „0.16.0 auf der Testinstanz“. Die Aktion sendet als `redirect_uri`
`https://woltlab.pf90.de/index.php?loot-and-order-battle-net-auth/`; dieselbe Adresse steht in der Beschreibung der
Client-ID im ACP.

**Roster 0.16.1 (2026-12-13):** Auf Hinweis des Inhabers steht die Redirect-URL jetzt auch direkt bei der Option
„Anmeldung mit Battle.net erlauben“ („Voraussetzung: …“), nicht nur bei „Client-ID“; lokal getestet und auf der
Testinstanz installiert (2026-12-13).

**Stand Testinstanz (2026-12-13):** Roster 0.16.1 und Bewerbungen 0.3.0 installiert; Weiterleitungs-URL im
Blizzard-Portal vom Inhaber eingetragen und Option von ihm eingeschaltet („Ja selbst eingeschaltet und URL
eingetragen“).

**Erster echter Test (Inhaber, 2026-12-13):** Ausschluss (Modell B, Konto mit ACP-Zugang oder zweitem Faktor) und Registrierung mit einem
Battle.net-Konto ohne World of Warcraft erfolgreich. Rückmeldung: Auf der Registrierungsseite war nicht eindeutig, dass
Battle.net schon verbunden ist → Roster 0.16.2 (Hinweis „Dein Battle.net-Konto Name#1234 ist verbunden.“ mit Zahl der
Charaktere, kein Battle.net-Knopf unter dem Formular; `docs/roster-package.md` „Versionshinweise 0.16.2“).

**Testinstanz:** Roster 0.16.2 installiert (2026-12-13); Feldnamen gelesen (4.8: keine E-Mail-Adresse).

**Abnahme:** Roster 0.16.2 und Bewerbungen 0.3.0 vom Inhaber abgenommen (2026-12-13, „Abgenommen. PR öffnen, beobachten und mergen wenn grün“).

**Veröffentlichung:** PR #30 gemergt (`74420fe`), Release `1ec2dd3` (Tags `roster-v0.16.2`, `applications-v0.3.0`).

**Zielseite (2026-12-13, Freigabe des Inhabers):** Vorabprüfung nur lesend (Roster 0.15.0 vom Inhaber installiert),
Roster 0.16.2 und danach Bewerbungen 0.3.0 eingespielt (`step=success`), Option eingeschaltet, Weiterleitung zu
Battle.net mit `redirect_uri` `https://lootandorder.de/loot-and-order-battle-net-auth/` ohne Fehlermeldung,
Datenschutzerklärung ergänzt (4.5). Einzelheiten: `docs/roster-package.md` „0.16.2 auf der Zielseite“.

**Offen:** erste echte Registrierung oder Anmeldung mit Battle.net auf der Zielseite (Inhaber); Datenschutzerklärung
der Zielseite ist sonst die unveränderte Vorlage des Core mit Platzhaltern (Inhaber).