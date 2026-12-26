# Avatar-Paket „Loot & Order – Avatare nach Volk und Klasse“

Eigenes WoltLab-Paket neben dem Stil (Rückmeldung des Projektverantwortlichen 2026-12-08: „Ein eigenes Paket dafür wäre
vermutlich am sinnvollsten“, Konzept „zu 3: ja, freigegeben“). Quelle `packages/avatars/`, Build
`scripts/build-avatars.sh`, Ausgabe `dist/avatars/`.

Stand: **1.1.1 (weniger Abfragen auf Profilseiten) gebaut und lokal getestet (2026-12-26, Abschnitt „Versionshinweise 1.1.1“).** Davor: **1.1.0 gebaut, lokal getestet und auf der Testinstanz installiert (2026-12-09, Freigabe „Zu 1: ja“) und
abgenommen (2026-12-09, „Ja, abgenommen“)**. 1.1.0 filtert die Klassen nach dem Volk direkt im Formular (Abschnitte „Versionshinweise 1.1.0“, „1.1.0 (lokal)“
und „1.1.0 auf der Testinstanz“). Vorher: 1.0.0 abgenommen (2026-12-09, „Zu 2: ja“), Testinstanz Paket 13 auf 1.0.0 (Freigabe „Zu 1: ja“). Für die
Darstellung der runden Medaillons gehört Stil **1.0.1** dazu. Die Abschnitte ab „Tests“ beschreiben frühere Versionen
und bleiben als Nachweis stehen.

## Versionshinweise 1.1.1 (2026-12-26)

Etappe 9 (`docs/guild-plugins-open-items.md` O10), Befund K21.

- Profilseiten zeigen „Besucher“, „Folgt“ und „Follower“ aus Listen ohne Optionswerte. Bis 1.1.0 las das Paket die Klasse dort je
  Benutzer einzeln nach, bis zu 14 Abfragen je Seite. Jetzt liest es beim ersten Bedarf die Klassen aller Benutzer mit einer Angabe:
  **1 statt 14 Abfragen** (gemessen mit 14 Besuchern, `tests/avatars/query-count-test.php`).
- Grenze: Die eine Abfrage geht über alle Benutzer mit einer Klassen-Angabe, nicht nur über die der Seite. Das ist für ein Gildenforum
  ausgelegt; bei Zehntausenden Benutzern wäre eine Eingrenzung nötig.
- Bilder und Zuordnung unverändert. Paket 1 351 000 Byte, SHA-256 `7b16a94f16b08c6f1a4e751bae0ff96e61dd78eef0e9cd9184de240fee0b24a4`.
- Tests: `listener-test.php` (28), `query-count-test.php` (17; mit 1.1.0 rot), neue Gruppe `avatars` in der CI.

## Versionshinweise 1.1.0 (2026-12-09)

Anlass (Projektverantwortlicher, 2026-12-09, mit Bildschirmfoto der WAF-Fehlerseite „Forbidden … 400 Bad Request …
ErrorDocument“): „Die Fehlermeldung kommt, wenn ich eine falsche Kombination auswähle. Die Meldung in der Art ist
untragbar und darf so nicht erscheinen. Wenn ich ein Volk auswähle, dürfen darunter ausschließlich die dafür
verfügbaren Klassen erscheinen, nichts anderes. Zuerst Volk auswählen, danach erscheint die Klasse mit ausschließlich
den dafür verfügbaren Klassen.“

- **Klasse nach Volk gefiltert:** Das Feld „Klasse“ hat den eigenen Optionstyp `lootAndOrderClass`
  (`wcf\system\option\LootAndOrderClassOptionType`, erbt von `SelectOptionType`): Auswahlfeld des Core (Vorlage
  `selectOptionType`) plus ein kurzes Skript. Ohne Volk ist „Klasse“ ausgeblendet und steht auf „Keine Angabe“; mit Volk
  enthält die Liste nur „Keine Angabe“ und die Klassen dieses Volks. Beim Wechsel des Volks bleibt eine Klasse stehen,
  wenn das neue Volk sie hat, sonst springt sie auf „Keine Angabe“. Gilt in Registrierung, Profileditor („Profil
  bearbeiten“) und ACP „Benutzer hinzufügen/bearbeiten“. Eine unerlaubte Kombination lässt sich über die Formulare
  damit nicht mehr auswählen, die Fehlermeldung (und auf der Testinstanz die WAF-Seite) entsteht so nicht mehr.
- **Regeln aus einer Quelle:** Das Skript bekommt die erlaubten Klassen als JSON aus `CharacterRules::RACE_CLASSES`
  (dieselbe Liste wie die Prüfung beim Speichern; `JSON_HEX_*` gegen HTML-Sonderzeichen). Kein externes Skript, keine
  Vorlage, kein CDN.
- **Prüfung beim Speichern bleibt** als zweite Sicherung (z. B. ohne JavaScript oder bei manuell gebauten Anfragen):
  unverändert seit 1.0.0. Ohne JavaScript zeigt „Klasse“ wie bisher alle Klassen.
- **ACP „Profilfeld bearbeiten“:** Das Core-Formular kennt nur seine festen Optionstypen und brach mit dem neuen Typ ab
  (HTTP 500 „Unknown value 'lootAndOrderClass' for field 'optionType'“, lokal gefunden). Neuer Listener
  `LootAndOrderUserOptionEditListener` (`wcf\acp\form\UserOptionEditForm` / `readParameters`, Umgebung `admin`, ohne
  `inherit`) nimmt den Typ dort in `UserOptionAddForm::$availableOptionTypes` und `$optionTypesUsingSelectOptions` auf;
  „Profilfeld hinzufügen“ bietet ihn nicht an.
- **Altwerte:** Gespeicherte Kombinationen, die nicht erlaubt sind (z. B. Tauren/Magier), bleiben beim Update unverändert.
  Im Formular erscheint dann die Klasse als „Keine Angabe“ mit den Klassen des Volks; wer so speichert, speichert die
  Klasse „Keine Angabe“ (Avatar danach neutral, bis eine Klasse gewählt wird).
- **Beschreibungen:** Volk „Zuerst das Volk wählen; danach erscheint die Klasse mit den für dieses Volk verfügbaren
  Klassen.“; Klasse „Es werden nur die Klassen des gewählten Volks angeboten. Bestimmt den Standard-Avatar, …“ (die
  Liste je Volk entfällt). Englisch entsprechend.
- **Update-Weg:** neue Anweisung `fromversion="1.*"` (Dateien, Sprache, Benutzeroptionen, Listener; ohne `fileDelete`);
  die Anweisung für `0.*` bleibt. Der Core übernimmt den neuen Optionstyp beim Update (`UserOptionEditor::update`).
- Paket 1 350 418 Byte, SHA-256 `cbcc5f8fd634807d2d9f527b9bbbe94840a5a1443b88ba25ac2d122544eeaefd` (zwei Builds
  byte-gleich). Stil 1.0.1 unverändert.

## Versionshinweise 1.0.0 (2026-12-09)

Überarbeitung nach dem Release, Umfang vom Projektverantwortlichen festgelegt (2026-12-09): „Neue Klassenbilder,
Klassen je Volk begrenzen, Version 1.0.0 + Versionshinweise“; Bilder: „im Repo liegen neue Bilddateien für Avatare.
Nur diese verwenden.“ → „Ja, nur die 10 Medaillons“; Kombinationen: „Wie die Bildliste oben“.

- **Neue Bilder:** nur noch die 10 runden Medaillons `assets/avatars/256/*.png` (neutral + 9 Klassen, RGBA, Upload
  `892e054`). Der Avatar hängt nur noch von der **Klasse** ab; das Volk wählt keine Bilder mehr. Die 28 sechseckigen
  Volk-Klasse-Bilder werden nicht mehr ausgeliefert und beim Update aus 0.x gelöscht (`fileDelete.xml`; der Core löscht
  nur Dateien, die das Dateiprotokoll diesem Paket zuordnet). Paket 1 348 642 statt 4 097 209 Byte.
- **Klassen je Volk begrenzt** (28 Kombinationen, wie die frühere Bildliste): Orc – Jäger, Magier, Schurke, Schamane,
  Hexenmeister, Krieger; Himmelsgeborenen – Druide, Jäger, Schurke, Schamane, Krieger; Tauren – Druide, Jäger, Schamane,
  Krieger; Troll – Jäger, Magier, Priester, Schurke, Schamane, Hexenmeister, Krieger; Untote – Magier, Paladin, Priester,
  Schurke, Hexenmeister, Krieger. Eine andere Kombination wird beim Speichern abgelehnt: in Registrierung und
  ACP-Benutzerformularen als Fehler am Feld „Klasse“, im Profileditor als Fehlerdialog (nichts wird gespeichert).
  Nur eines der Felder gewählt („Keine Angabe“ beim anderen) bleibt erlaubt. Meldung kurz: „Diese Klasse ist für das
  gewählte Volk nicht wählbar.“ (Rückmeldung 2026-12-09 „Zu 3: kürzer“; die Liste je Volk steht in der Beschreibung
  des Felds „Klasse“).
- **Bestehende Werte:** Bereits gespeicherte, jetzt unerlaubte Kombinationen bleiben unverändert stehen (keine
  Datenänderung beim Update); der Avatar folgt der Klasse. Erst beim nächsten Speichern des Profils muss die
  Kombination passen. Testinstanz: `lo_test_*` mit Tauren/Magier betroffen (Stand 0.1.4, §5c-23; seit 2026-12-09 Tauren/Schamane, §5c-29).
- **Beschreibungen:** Volk „Bestimmt, welche Klassen wählbar sind.“; Klasse nennt den Standard-Avatar und die Liste je
  Volk. Neue Sprachvariable `wcf.user.option.error.lootAndOrderClassNotForRace` (de/en).
- **Darstellung:** Stil 1.0.1 nötig (runde Darstellung, kein weißer Bildhintergrund; Abschnitt „Darstellung (Stil
  1.0.1)“). Mit Stil 1.0.0 erscheinen die Medaillons auf einem weißen Quadrat.
- **Update-Weg:** aus `0.*` (0.1.0–0.1.4). Für ein späteres 1.x-Release braucht `package.xml.in` eine weitere
  Anweisung (z. B. `fromversion="1.*"`), siehe `docs/installation.md` §4.
- Paketname bleibt („… nach Volk und Klasse“, Rückmeldung 2026-12-09 „Zu 2: bleibt“).

Rückmeldung zu 0.1.1 (Projektverantwortlicher, 2026-12-08): „zu 1: ja“ (Installation auf der Testinstanz, Werte der
Testbenutzer), „zu 2: Himmelsgeborenen“, „zu 3: nur Paketbilder eckig“, „zu 4: Pflichtfelder nicht, aber gerne auch bei
der Registrierung als freiwillige Angabe abfragen“ → 0.1.2 (Paket) und Stil 0.6.21 (Darstellung).

## Anforderung (Projektverantwortlicher, 2026-12-08)

> Es gibt einen neutralen Avatar, der immer als Default Avatar gesetzt werden soll. Die restlichen sind alle Klassen und
> Rassen bezogen. Das heißt, dass ein Nutzer in seinem Profil die Rasse und die Klasse auswählen soll und auf Basis
> dessen den dafür passenden Default Avatar bekommt.

## Umsetzung

| Teil | Datei | Inhalt |
|---|---|---|
| Paket | `packages/avatars/package.xml.in`, `release.conf` | Kennung `de.pf90.lootandorder.avatars` (ab 0.1.4, entschieden 2026-12-08; bis 0.1.3 vorläufig `com.example.lootandorder.avatars`), benötigt `com.woltlab.wcf` ≥ 6.2.9, < 7.0.0 Alpha 1; Install- und Update-Anweisungen (Update aus `0.*`, ab 1.1.0 auch aus `1.*`) |
| Benutzeroptionen | `packages/avatars/userOption.xml` | Kategorie `profile.lootAndOrder` („Charakter“) unter „Persönliche Daten“; Auswahlfelder `lootAndOrderRace` („Volk“) und `lootAndOrderClass` („Klasse“), Vorgabe `0` = „Keine Angabe“, freiwillig (`required` 0), im Registrierungsformular abgefragt (`askduringregistration` 1), sichtbar für alle (15), bearbeitbar durch Benutzer und Administration (3), durchsuchbar; Vorlage: Option `gender` des Core |
| Ereignis-Listener | `packages/avatars/eventListener.xml`, `files/lib/system/event/listener/LootAndOrderAvatarListener.class.php` | `wcf\data\user\UserProfile` / `getAvatar`, Umgebung `all` (Frontend und ACP), `inherit` 1 |
| Kombinationsprüfung (ab 1.0.0) | `files/lib/system/lootandorder/CharacterRules.class.php`, `files/lib/system/event/listener/LootAndOrderCharacterValidationListener.class.php` | Erlaubte Klassen je Volk (eine Quelle für Listener, Build-Prüfung und Test). `wcf\acp\form\UserAddForm` / `validate`, Umgebung `all`, `inherit` 1 (erfasst `RegisterForm`, `UserEditForm`; Ereignis feuert in `AbstractOptionListForm::validate()` vor der Fehlerauswertung, Fehler `errorType['lootAndOrderClass']`); `wcf\data\user\UserProfileAction` / `validateAction`, Umgebung `user` (Profileditor, `save`; fehlt ein Feld in der Anfrage, gilt der gespeicherte Wert; Fehler als `NamedUserException`) |
| Klassenfilter (ab 1.1.0) | `files/lib/system/option/LootAndOrderClassOptionType.class.php`, `userOption.xml` (`optiontype` `lootAndOrderClass`) | Auswahlfeld des Core + Skript: Klassen nach Volk gefiltert, ohne Volk ausgeblendet; Regeln als JSON aus `CharacterRules` |
| ACP-Profilfeld (ab 1.1.0) | `files/lib/system/event/listener/LootAndOrderUserOptionEditListener.class.php` | `wcf\acp\form\UserOptionEditForm` / `readParameters`, Umgebung `admin`: Optionstyp in die Typlisten des Formulars (sonst HTTP 500) |
| Dateien löschen (ab 1.0.0) | `packages/avatars/fileDelete.xml` | die 28 Volk-Klasse-Bilder, nur in der Update-Anweisung aus `0.*` |
| Sprache | `packages/avatars/language/de.xml`, `en.xml` | Kategorie, Optionen, Beschreibungen, alle Werte |
| Bilder | `assets/avatars/256/*.png` | ab 1.0.0 nur die 10 Medaillons (Upload `892e054`), installiert nach `WCF_DIR/images/lootandorder/avatars/` (`default.png`, `<klasse>.png`); bis 0.1.4 zusätzlich 28 × `<volk>-<klasse>.png` aus `assets/avatars/horde/*/256/` (bleiben im Repository, werden nicht mehr ausgeliefert) |

### Werte

- Völker: Orc (`orc`), Himmelsgeborenen (`skyborne`), Tauren (`tauren`), Troll (`troll`), Untote (`undead`). Deutsche
  Bezeichnung für `skyborne` wie vom Projektverantwortlichen angegeben („Himmelsgeborenen“; als Nominativ ohne Artikel
  wäre „Himmelsgeborene“ üblich – bei Bedarf nur die Sprachvariable `wcf.user.option.lootAndOrderRace.skyborne` ändern);
  englisch „Skyborne“ (Ordnername der gelieferten Bilder). Der Schlüssel `skyborne` bleibt (Dateinamen, gespeicherte Werte).
- Klassen: Druide, Jäger, Magier, Paladin, Priester, Schurke, Schamane, Hexenmeister, Krieger.
- Erlaubte Klassen je Volk (ab 1.0.0, gleich der früheren Bildliste): Orc 6 (Jäger, Magier, Schurke, Schamane, Hexenmeister, Krieger), Skyborne 5
  (Druide, Jäger, Schurke, Schamane, Krieger), Tauren 4 (Druide, Jäger, Schamane, Krieger), Troll 7 (Jäger, Magier,
  Priester, Schurke, Schamane, Hexenmeister, Krieger), Untote 6 (Magier, Paladin, Priester, Schurke, Hexenmeister,
  Krieger).

### Auswahl des Bilds

Ab 1.0.0: **Klasse → neutraler Avatar** (`default.png`); das Volk spielt keine Rolle.
- Klasse gewählt → `<klasse>.png` (z. B. Troll/Priester → `priest.png`).
- ohne Klasse (auch mit Volk) oder unbekannter Wert → `default.png`; Gäste → `default.png`.
- Bis 0.1.4: Kette Volk-Klasse → Klasse → `default.png` (z. B. Troll/Priester → `troll-priest.png`).
- Eigenes hochgeladenes Bild hat Vorrang: Der Core löst das Ereignis nur ohne eigenes Bild aus
  (`UserProfile::getAvatar()`, `avatarPathname === null`), ebenso nicht bei gesperrtem Avatar oder fehlender
  Berechtigung des Betrachters.
- Listen, die keine Optionswerte laden (z. B. `UserProfileVisitorList`, `UserFollowerList`: `getUserOption()` liefert
  `null`), lesen die Werte aus dem vollständigen Profil des Laufzeit-Caches (`UserProfileRuntimeCache`).

Bildgröße 256 × 256 px: Der Core liefert hochgeladene Avatare ebenfalls in 256 px (`UserAvatarFileProcessor::
AVATAR_SIZE_2X`) für alle Anzeigegrößen aus; `AvatarDecorator::getURL()` gibt keine Größe weiter. Die gelieferten 128-
und 512-px-Fassungen werden deshalb nicht ausgeliefert (512 px allein wären 12,7 MB). Paketgröße 4 097 209 Byte.

### Warum ein eigenes Paket

Der Stil bleibt ohne PHP, Templates und Benutzeroptionen und funktioniert ohne das Avatar-Paket; das Paket funktioniert
mit jedem Stil. Die beiden lassen sich unabhängig aktualisieren und entfernen.

## Build und Prüfung (`scripts/build-avatars.sh`)

- XML gegen die WoltLab-XSDs 6.2.9 (Commit `a0c961b…`, SHA-256 gepinnt): `package.xsd`, `eventListener.xsd`,
  `userOption.xsd` (+ `optionTypes.xsd`), `language.xsd`.
- **Bekannte Abweichung:** `<askduringregistration>` steht nicht in `userOption.xsd` 6.2.9, wird aber von
  `UserOptionPackageInstallationPlugin` 6.2.9 gelesen (`$data['askDuringRegistration']`, bei Installation und bei Update
  über `UserOptionEditor::update`; lokal in der Datenbank nach dem Update 0.1.1 → 0.1.2 bestätigt). Der Build prüft eine
  Kopie ohne genau dieses Element gegen das XSD und bricht ab, wenn das Original noch andere XSD-Fehler hat
  (Gegenprobe mit einem zusätzlichen unbekannten Element: Abbruch, geprüft).
- `php -l` und Logiktest `tests/avatars/listener-test.php` (ohne WoltLab, Stub-Klassen): 8 Zuordnungsfälle, Gast,
  geladene Optionen, Rückfall auf den Laufzeit-Cache, vorbelegter Avatar bleibt; Gegenprobe mit absichtlich falscher
  Zuordnung schlägt fehl (geprüft).
- Zuordnung Listener ↔ Bilder: jedes Bild der Kette vorhanden, jedes ausgelieferte Bild erreichbar, alle 256 × 256 px;
  Werte der Auswahlfelder = Werte im Listener; jede Sprachvariable in jeder Sprachdatei.
- Reproduzierbar: zwei Läufe ergeben dasselbe Archiv (SHA-256 geprüft für 0.1.0, 0.1.2 und 0.1.3). 0.1.2: 4 097 510
  Byte, SHA-256 `2134a0143ad134cbb31b57709309cc894865b023f05017c59a8896f7c8358b3f`; 0.1.3: 4 119 065 Byte, SHA-256
  `23371ee4e9f7cd9070102f594d7977b58448703edb00323dcd9791b3b291e537`.

## Tests (lokale Instanz, WoltLab Suite 6.2.9 Core, 2026-12-08)

- Installation 0.1.0 (Paket-ID 14), Update auf 0.1.1, Deinstallation, Neuinstallation 0.1.1 (Paket-ID 15): jeweils
  `step=success`, keine Seitenfehler. Datenbank nach Installation: Optionen 23/24 mit den Werten aus `userOption.xml`,
  Kategorie mit Elternkategorie `profile`, Listener mit Umgebung `all` und `inherit` 1; 38 Bilder und die Klasse im
  Dateisystem. Nach der Deinstallation: Optionen, Spalten `userOption23/24`, Kategorie, Listener, Sprachvariablen,
  Bilder und Klasse entfernt; wieder Initialen-Avatar des Core. **Hinweis:** Die Deinstallation löscht die gewählten
  Werte aller Benutzer.
- `scripts/testenv/check-avatars.cjs` (Werte über den Profileditor des Core gesetzt, danach Profil neu geladen): 11
  Fälle ohne Befund – keine Angabe → `default.png`; Troll/Priester → `troll-priest.png`; Tauren/Magier → `mage.png`;
  –/Krieger → `warrior.png`; Untote/– → `default.png`; Skyborne/Druide → `skyborne-druid.png`; Orc/Schamane →
  `orc-shaman.png`; Untote/Paladin → `undead-paladin.png`; Troll/Druide → `druid.png`; jeweils HTTP 200, 256 × 256 px
  geladen; „Über mich“ zeigt die gewählten Werte (bei „Keine Angabe“ keinen Eintrag).
- Eigenes Bild: Testbild hochgeladen → Profil zeigt das hochgeladene Bild, auch mit Orc/Schamane; Bild gelöscht → sofort
  `orc-shaman.png`.
- Weitere Stellen: Mitgliederliste (angemeldet und Gast), Benutzerleiste, Box „Team-Mitglieder online“, Teamseite,
  „Benutzer online“, ACP-Benutzerliste zeigen das Paketbild. **Befund 0.1.0:** Die Box „Team-Mitglieder online“ zeigte
  noch Initialen – sie nutzt `wcf\data\user\online\UserOnline extends UserProfile`, und der EventHandler ruft ohne
  `inherit` nur Listener der exakten Klasse. Korrektur 0.1.1: `inherit` 1; die Seitenprüfung von `check-avatars.cjs`
  meldet seitdem jeden Initialen-Avatar (0 auf Startseite, Mitgliederliste, Teamseite, „Benutzer online“).

### 1.1.0 (lokal, 2026-12-09)

Build: Prüfungen wie 1.0.0, `eventListener.xml` gegen XSD 6.2.9; Logiktest 26 Prüfungen (neu: Optionstyp gibt das
Auswahlfeld des Core plus genau ein Skript aus, Platzhalter ersetzt, JSON = `CharacterRules::RACE_CLASSES`; Listener
nimmt den Typ genau einmal in beide Typlisten auf). Zwei Builds byte-gleich (SHA-256 oben).

Lokale Instanz (WoltLab Suite 6.2.9 Core); Testskripte im Scratchpad (`ui.cjs`, `acp-edit.cjs`), Avatarprüfung
`scripts/testenv/check-avatars.cjs`:
- **Update 1.0.0 → 1.1.0** (1.0.0-Archiv per SHA-256 `17c6f681…` geprüft, Paket 21): `step=success`; Optionstyp der
  Klasse danach `lootAndOrderClass`, Volk `select`; 4 Listener; Werte der Benutzer unverändert.
- **Neuinstallation 1.1.0** nach Deinstallation (Paket 22): Deinstallation entfernt Optionen, Listener, Optionstyp-
  und Listener-Dateien und die Bilder (je 0 bzw. nicht vorhanden); danach 2 Optionen, 4 Listener.
- **Filter im Formular** (`ui.cjs`, nach Update und nach Neuinstallation je 29 von 29 Prüfungen ok): Registrierung,
  Profileditor und ACP „Benutzer bearbeiten“ – ohne Volk ist „Klasse“ ausgeblendet und „Keine Angabe“; je Volk genau die
  erlaubten Klassen plus „Keine Angabe“ (z. B. Tauren: Druide, Jäger, Schamane, Krieger); Tauren/Druide → Orc: Klasse auf
  „Keine Angabe“, Druide nicht angeboten; Orc/Hexenmeister → Troll: Hexenmeister bleibt; Altwert Tauren/Magier (ACP):
  „Keine Angabe“ mit den Tauren-Klassen. Speichern: Profileditor Orc/Hexenmeister HTTP 200, Avatar `warlock.png`; ACP
  Troll/Priester gespeichert. Bildschirmfotos `ui-register-tauren.png`, `ui-register-none.png`.
- **Avatarprüfung** (`check-avatars.cjs`, 5 Fälle, 0 Fehler): Troll/Priester → `priest.png`; Orc/Druide und
  Tauren/Magier → Klasse nach Wahl des Volks nicht angeboten (kein Speichern); keine Angabe → `default.png`;
  Startseite und Mitgliederliste ohne Initialen-Avatare.
- **ACP „Profilfeld bearbeiten“**: erster Stand ohne Listener HTTP 500 („Unknown value 'lootAndOrderClass' for field
  'optionType'“, WSC-Fehlerprotokoll 09:59:48). Mit Listener: Klasse und Volk HTTP 200, Auswahloptionen sichtbar (9
  bzw. 5 Werte); „Speichern“ ohne Änderung → Erfolgsmeldung, Datenbankzeile (Typ, Auswahloptionen, Ausgabeklasse,
  Zusatzdaten, Einstellungen) vorher/nachher gleich; „Profilfeld hinzufügen“ ohne den Typ; Benutzersuche und
  Profilfeldliste HTTP 200. Kein neuer Eintrag im WSC-Fehlerprotokoll.
- **QS-Suite** (Chromium, Startseite, Registrierung, Mitglieder, Profil; 1440 × 900 und 390 × 844): 8 Läufe, 0 Befunde.

### 1.1.0 auf der Testinstanz (2026-12-09, Freigabe „Zu 1: ja / Zu 2: Tauren/Schamane“)

`claude_test`, `LO_POST_GAP_MS=20000` (alle POST-Anfragen ≥ 20 s auseinander, auch die eigenen Hintergrundaufrufe des
Core), Konto 1 nicht verändert, Zielseite nicht berührt (`development-environment.md` §5c-29).
- **Update 1.0.0 → 1.1.0** (Paket 13): `step=success`, keine Seitenfehler; Paketliste 1.1.0. Die 10 Medaillons per GET
  byte-gleich mit dem Repository.
- **Registrierung (Gast, nicht abgeschickt):** ohne Volk „Klasse“ ausgeblendet und „Keine Angabe“; je Volk genau dessen
  Klassen plus „Keine Angabe“; Tauren/Druide → Orc: Klasse „Keine Angabe“, Druide nicht angeboten.
- **ACP „Profilfeld bearbeiten“** (nur GET): Klasse (32) Typ `lootAndOrderClass`, 9 Auswahloptionen; Volk (31) `select`,
  5; je HTTP 200 ohne Fehler. „Profilfeld hinzufügen“ ohne den Typ.
- **Profileditor Benutzer 3** (Orc/Krieger; geöffnet, alle Völker durchgeschaltet, abgebrochen): Ausgangsliste nur
  Orc-Klassen; je Volk dessen Klassen; nichts gespeichert (danach weiter Orc/Krieger).
- **Benutzer 5** auf Tauren/Schamane gesetzt (Freigabe „Zu 2“; vorher Altwert Tauren/Magier): gespeichert, Avatar
  `shaman.png`, „Über mich“ Tauren/Schamane. Benutzer 3: Orc gewählt → Druide nicht angeboten, kein Speichern.
  Benutzer 3/4/6 nur gelesen: `warrior.png`, `shaman.png`, `shaman.png`. Startseite 30 und Mitgliederliste 18 Avatare
  aus dem Paket, 0 Initialen.
- **QS Chromium nur GET:** Gast 12 Seiten × 5 Breiten = 60 Läufe, Officer 6 × 3 = 18 Läufe, je 0 Befunde.
- Keine WAF-403 in diesem Lauf (alle POST-Antworten HTTP 200). Der frühere Ablehnungsfall ist über das Formular nicht
  mehr erreichbar und wurde deshalb nicht erneut ausgelöst.

### 1.0.0 (lokal, 2026-12-09)

Build (`scripts/build-avatars.sh`, zusätzlich zu den Prüfungen oben): `fileDelete.xml` gegen `fileDelete.xsd` 6.2.9
(SHA-256 gepinnt); ausgelieferte Bilder = {neutral} ∪ Klassen aus `CharacterRules`; erlaubte Klassen ⊂ Klassen;
`fileDelete.xml` = genau die 28 Volk-Klasse-Pfade, keiner davon ausgeliefert; Fehler-Sprachvariable in jeder
Sprachdatei. Logiktest 21 Prüfungen (Zuordnung, Gast, Volk ohne Einfluss, Cache-Rückfall, vorbelegter Avatar; 28
erlaubte / 17 abgelehnte Kombinationen; Formular und Profileditor je mit gültiger, ungültiger und unvollständiger
Eingabe). Gegenprobe: Tauren/Magier zusätzlich erlaubt → Build bricht ab (3 Fehler). Zwei Läufe byte-gleich:
1 348 642 Byte, SHA-256 `17c6f681a1b38ccbf8f1a3d2276e96e1f34a8cc50238c57c9753a88ca71e6057` (mit der kurzen Meldung; der erste Stand mit der Liste in der
Meldung, `82e951aa…`, war nur lokal installiert und wurde nie verteilt – Version deshalb unverändert 1.0.0).

Lokale Instanz (WoltLab Suite 6.2.9 Core):
- **Update 0.1.4 → 1.0.0** (Paket 16): `step=success`, keine Seitenfehler; `images/lootandorder/avatars/` danach genau
  die 10 Dateien des Repositorys (die 28 Volk-Klasse-Bilder gelöscht), Dateiprotokoll 13 Einträge, 3 Listener,
  Fehler-Sprachvariable de/en.
- **Profileditor** (`check-avatars.cjs`, neu mit erwarteter Ablehnung `reject`): Orc/Hexenmeister → `warlock.png`;
  Orc/Druide → HTTP 400, Fehlerdialog „Diese Klasse ist für das gewählte Volk nicht wählbar. …“, Werte in „Über mich“
  vorher/nachher gleich; Troll/Priester → `priest.png`; keine Angabe → `default.png`; jeweils 256 × 256 px, HTTP 200.
  Startseite und Mitgliederliste: 0 Initialen-Avatare.
- **Registrierung (Gast)**, übrige Pflichtfelder leer, damit kein Konto entsteht: Tauren/Magier → Fehler am Feld
  „Klasse“, gewählter Wert bleibt; Tauren/Druide → kein Fehler an „Klasse“. Benutzerzahl danach unverändert (2).
- **ACP → Benutzer bearbeiten** (Benutzer 2): Tauren/Magier → Fehler am Feld „Klasse“, keine Erfolgsmeldung, Werte
  unverändert; Troll/Priester → gespeichert, kein Fehler.
- **Deinstallation:** Paket, 3 Listener, 2 Optionen, 40 Sprachvariablen, 13 Dateiprotokoll-Einträge, 10 Bilder und
  `lib/system/lootandorder/` entfernt (je 0). **Neuinstallation 1.0.0** (Paket 19): 3 Listener, Optionen 29/30,
  40 Sprachvariablen, 10 Bilder; danach Profileditor, Registrierung und ACP wie oben, ohne Befund.
- Kurze Meldung (09:06): lokal deinstalliert und neu installiert (Paket 20; gleiche Versionsnummer, daher kein Update
  möglich); Sprachvariable de/en kurz; Profileditor (Orc/Druide abgelehnt, Dialog mit kurzer Meldung, Werte gleich),
  Registrierung und ACP wie oben ohne Befund.
- Nicht lokal prüfbar: Beitragsansicht (lokal kein Forum installiert) – auf der Testinstanz geprüft (unten).

### 1.0.0 auf der Testinstanz (2026-12-09, Freigabe „Zu 1: ja“)

`claude_test`, `LO_POST_GAP_MS=20000`, eine Anmeldung je Lauf; Konto 1 nicht verändert (`development-environment.md`
§5c-28).
- Update Avatar-Paket 13: 0.1.4 → 1.0.0 (09:07–09:09 UTC) und Stil 14: 1.0.0 → 1.0.1 (09:10–09:12): jeweils
  `step=success`, keine Seitenfehler.
- Bilder (GET): alle 10 Medaillons SHA-256-gleich mit dem Repository; Stichprobe von 5 alten Volk-Klasse-Bildern
  (`orc-warrior`, `troll-shaman`, `tauren-druid`, `undead-paladin`, `skyborne-shaman`) HTTP 404 – gelöscht.
- Testbenutzer (nur lesend): 3 Orc/Krieger → `warrior.png`, 4 Troll/Schamane → `shaman.png`, 5 Tauren/Magier →
  `mage.png` (jetzt unerlaubte Altkombination, bleibt bis zum nächsten Speichern), 6 Himmelsgeborenen/Schamane →
  `shaman.png`; Startseite 30 und Mitgliederliste 18 Avatare aus dem Paket, 0 Initialen.
- Beitragsansicht Thema 7 (Gast, 1440/390 px): Medaillons rund (50 %), Hintergrund transparent, 1-px-Kontur folgt dem
  Kreis; Sichtprüfung auf Pergament ohne Befund.
- Gültiges Speichern im Profileditor (Benutzer 3, Orc/Krieger unverändert): HTTP 200, `warrior.png`.
- **Ablehnungsfall im Profileditor (Benutzer 5, Orc/Druide), zwei Läufe:** Die Speicher-Anfrage wurde jedes Mal mit
  der Apache-Fehlerseite „You don't have permission“ (HTTP 403, keine WoltLab-Antwort) abgewiesen, auch nach drei
  Wiederholungen im Abstand von 20 s; der Browser zeigt keinen Dialog. Gespeichert wurde nichts (Werte vorher/nachher
  gleich). Die Anfrage hat WoltLab also nicht erreicht oder die Antwort wurde ersetzt.
- **Vermutung Debug-Modus widerlegt** (Test nach Freigabe „Zu 1: b“, 09:38–09:42 UTC): Vermutet war, dass die WAF die
  Fehlerantwort wegen Dateipfad und Stacktrace blockt, die der Core nur im Debug-Modus mitsendet
  (`AJAXException.class.php` Z. 80–128; lokal ohne Debug-Modus nur die Meldung, `file`/`line` null, gemessen). Vorgefunden
  war der Debug-Modus aber **schon aus** (`enable_debug_mode=0`, Frontend `ENABLE_DEBUG_MODE = false`; laut §5c-25 am
  2026-12-08 noch an, ausgeschaltet außerhalb dieses Projekts, Zeitpunkt unbekannt). Der Ablehnungsfall ergab auch so
  viermal WAF-403. Ursache damit offen: WAF-Regel auf die Anfrage oder auf die Antwort (HTTP 400 mit JSON-Meldung);
  klärbar nur über das WAF-/Serverprotokoll. Paketlogik lokal vollständig geprüft; Registrierung und ACP auf der Testinstanz nicht
  geprüft (Registrierung legt bei Erfolg ein Konto an, ACP-Speichern ändert Testdaten).

### 0.1.2 (lokal und Testinstanz, 2026-12-08)

- Lokal Update 0.1.1 → 0.1.2: Datenbank `required` 0, `askDuringRegistration` 1 für beide Optionen; Sprachvariable de
  „Himmelsgeborenen“, en „Skyborne“. Registrierungsformular als Gast: beide Felder ohne Pflichtkennzeichen, Vorgabe
  „Keine Angabe“. Probe-Registrierung (lokaler Benutzer `lo_reg_test`) mit Troll/Priester: Werte gespeichert, Profil
  zeigt `troll-priest.png`. `check-avatars.cjs`: 4 Fälle, 4 Seiten, 0 Initialen.
- Testinstanz: Neuinstallation 0.1.2 (ID 11); Volk/Klasse der Testbenutzer 3–6 über deren eigene Sitzung im
  Profileditor gesetzt (Orc/Krieger, Troll/Schamane, Tauren/Magier → `mage.png`, Himmelsgeborenen/Schamane), danach
  nur lesend geprüft: Profilkopf und „Über mich“ korrekt, Startseite, Mitgliederliste, Team, „Benutzer online“ 0
  Initialen; Registrierungsformular (Gast) wie lokal.
- Nebenwirkung: Konten ohne eigenes Bild und ohne Auswahl zeigen `default.png` statt der Initialen des Core (auf der
  Testinstanz auch Konto 1; Kontodaten unverändert).

### Zusammenführung mit `main` (2026-12-09)

Klassenbilder `assets/avatars/256/*.png` jetzt in der Fassung des Uploads `892e054` von `main` (2026-12-08); die
neu zentrierten Volk-Klasse-Bilder aus 0.1.3 bleiben. Das installierte Paket 0.1.4 enthält noch die alten Klassenbilder;
wirksam erst mit einem Neubau (Überarbeitung nach dem Release). Einzelheiten: `docs/asset-manifest.md`.

### 0.1.3 (lokal und Testinstanz, 2026-12-08): Rahmen zentriert

Rückmeldung zum Dashboard der Testinstanz: „schaue im Bereich Letzte Aktivitäten auf die Avatare. Manche sind korrekt
zentriert, manche nach links verrutscht. Das muss einheitlich mittig sein“.

- Ursache (gemessen, nicht die Darstellung): Alle Bilder liegen im DOM gleich (48 × 48 px an derselben Stelle). Der
  Versatz steckt in den gelieferten Bildern. Der sechseckige Rahmen sitzt bei 15 Volk-Klasse-Bildern 21–42 px (von 512)
  links der Mitte, die linke Spitze ist abgeschnitten, rechts steht ein Rest des Nachbarbilds; senkrecht bis 7 px.
  Messung: Spiegelachse der silbernen Rahmenlinien in der Randzone (`scripts/recenter-avatars.py --check`), Beispiele
  `orc-rogue` 213,5, `skyborne-shaman` 221,0, `troll-priest` 227,0, `orc-warlock` 233,0 (Soll 255,5). Visuell
  gegengeprüft (Achse eingezeichnet). Die Klassenbilder (`<klasse>.png`, schmales Schild auf Schwarz) liegen bei
  255,5–257,5 und bleiben unverändert.
- Korrektur: `python3 -I scripts/recenter-avatars.py <512-px-Ordner>` (Quelle: 512-px-Fassungen von `main`), verschiebt
  den Rahmen auf die Bildmitte, füllt frei werdende Ränder mit der gespiegelten Gegenseite (Rahmen ist symmetrisch) und
  skaliert mit LANCZOS auf 256 px (wie die bisherigen 256-px-Dateien). 26 Dateien geändert; `tauren-warrior` und
  `undead-mage` lagen schon unter 2 px Abweichung.
- Nachmessung der ausgelieferten 256-px-Dateien (auf 512 px hochskaliert gemessen): Achse 254,5–256,5, Rahmen senkrecht
  mittig ±1 px. Lokal nach dem Update: ausgeliefertes `orc-rogue.png` byte-identisch mit der Datei im Repository.
- Testinstanz (Update 0.1.2 → 0.1.3, 15:36 UTC, `development-environment.md` §5c-20): die vier in „Letzte Aktivitäten“
  ausgelieferten Bilder `troll-shaman`, `skyborne-shaman`, `orc-warrior`, `undead-paladin` SHA-256-gleich mit dem
  Repository.
- Hinweis: Die Bild-URLs bleiben gleich (`StaticAvatar` hängt keinen Versionsparameter an); der Server antwortet ohne
  `Cache-Control`, mit `ETag`/`Last-Modified` (Testinstanz, `curl -I`, 2026-12-08). Browser können alte Bilder kurz aus
  dem Cache zeigen, bis sie neu laden.

### Darstellung (Stil 1.0.1, ab Avatar-Paket 1.0.0)

Befund 2026-12-09 mit Stil 1.0.0: Die Medaillons haben einen transparenten Rand; der Core gibt jedem
`.userAvatarImage` `background-color: #fff` (`style/ui/userProfile.scss:215`), und die eckige Darstellung aus 0.6.21
machte daraus ein sichtbares weißes Quadrat (Profilkopf, Mitgliederkarten). Gemessen: alle 10 Medaillons liegen
vollständig im Inkreis (0 deckende Pixel außerhalb, größter Radius 127,4 von 128 px). Stil 1.0.1 nimmt deshalb
`border-radius: 0` für Paketbilder und Ringe zurück (Core-Rundung 50 % gilt wieder) und setzt nur für Paketbilder
`background-color: transparent` (`src/scss/_pages.scss`). Gemessen (`getComputedStyle`, lokal): Profilkopf,
Mitgliederkarten, Kopfleiste – Bild 50 %, Hintergrund transparent, Ring 50 %; Sichtprüfung 1440 und 390 px.
Mit Avatar-Paket 0.1.x und Stil 1.0.1 würden die alten Quadratbilder rund beschnitten: beide Pakete zusammen
aktualisieren.

### Darstellung (Stil 0.6.21 bis 1.0.0, Avatar-Paket bis 0.1.4)

Nur die Paketbilder sind eckig (Rückmeldung „nur Paketbilder eckig“): `img.userAvatarImage[src*="/images/lootandorder/
avatars/"]` und die runden Ringe dahinter im Profilkopf (`.userProfileHeader__avatarBorder`) und in der Benutzerkarte
(`.userCard__header__avatar`, über `:has()`) erhalten `border-radius: 0` (`src/scss/_pages.scss`). Hochgeladene Avatare,
Initialen und das Gastbild des Core bleiben rund; der Online-Punkt bleibt rund an seiner Core-Position. Ohne das Paket
greift der Selektor nicht. Gemessen (`getComputedStyle`): jedes Paketbild 0 px auf Profil, Mitgliederliste, Startseite,
„Benutzer online“, Beitragsansicht; Gastbilder 50 %.

## Grenzen und offene Punkte

- Gäste und Suchmaschinen in der Liste „Benutzer online“ und im Zitat-Dialog zeigen weiter das Gastbild des Core
  (`images/avatars/avatar-default.svg`, direkt im Template `usersOnlineList.tpl` bzw. `messageQuoteList.tpl`, kein
  Ereignis).
- Mit anderen Stilen rundet der Core die Medaillons ebenfalls (passt, da sie im Inkreis liegen), zeigt im transparenten
  Rand aber seine Bildhintergrundfarbe (#fff, im dunklen Farbschema #333).
- Die Kombinationsprüfung greift in Registrierung, ACP „Benutzer hinzufügen/bearbeiten“ und Profileditor (geprüft).
  Andere Wege, die Profilfelder schreiben (z. B. Fremdpakete), prüft sie nicht. Gespeicherte Altwerte bleiben bis zum
  nächsten Speichern stehen.
- Testinstanz (1.0.0): Ablehnung im Profileditor endet mit einer WAF-403 statt der Paketmeldung, unabhängig vom
  Debug-Modus (siehe „1.0.0 auf der Testinstanz“); Ursache nur über das WAF-Protokoll klärbar. Ab 1.1.0 ist eine
  unerlaubte Kombination über die Formulare nicht mehr wählbar; die Ablehnung entsteht nur noch ohne JavaScript oder
  bei manuell gebauten Anfragen. Testinstanz mit 1.1.0 (2026-12-09): Filter in Registrierung und Profileditor
  bestätigt, Speichern gültiger Werte ohne WAF-403.
- Pflichtfeld / Abfrage bei der Registrierung: freiwillig, bei der Registrierung abgefragt; im ACP je Option umstellbar
  (Menü „Profilfelder“, Einstellungen „Das Feld muss zwingend durch den Eigentümer ausgefüllt werden.“ / „Das Feld wird
  im Registrierungs-Formular angezeigt.“ – Texte aus der Sprachdatenbank der lokalen Instanz). Hinweis: Ein Paket-Update
  setzt beide Einstellungen wieder auf die Werte aus `userOption.xml` (der Core übernimmt sie beim Update).
- Klassenfilter (ab 1.1.0) braucht JavaScript; ohne JavaScript zeigt „Klasse“ alle Klassen und die Prüfung beim
  Speichern greift. Fremdpakete, die dieselben Felder in eigenen Formularen ausgeben, filtern nicht.
- Paketkennung: entschieden 2026-12-08 (`de.pf90.lootandorder.avatars`, ab 0.1.4). Wechsel von `com.example.…` nur über
  Deinstallation und Neuinstallation; dabei gehen die Volk-/Klasse-Werte verloren (lokal gemessen,
  `development-environment.md` §5c-22). Testinstanz: umgestellt am 2026-12-08 (Paket 13, Werte der `lo_test_*` neu gesetzt, §5c-23).
- Überarbeitung nach dem Release (Projektverantwortlicher 2026-12-08) umgesetzt in 1.0.0 (2026-12-09), siehe
  Versionshinweise oben.
