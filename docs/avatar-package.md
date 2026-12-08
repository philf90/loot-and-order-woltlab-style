# Avatar-Paket „Loot & Order – Avatare nach Volk und Klasse“

Eigenes WoltLab-Paket neben dem Stil (Rückmeldung des Projektverantwortlichen 2026-12-08: „Ein eigenes Paket dafür wäre
vermutlich am sinnvollsten“, Konzept „zu 3: ja, freigegeben“). Quelle `packages/avatars/`, Build
`scripts/build-avatars.sh`, Ausgabe `dist/avatars/`.

Stand: **v0.1.1, lokal installiert und getestet (2026-12-08); auf der Testinstanz noch nicht installiert** (Freigabe für
Paketinstallation und Profilwerte der Testbenutzer offen).

## Anforderung (Projektverantwortlicher, 2026-12-08)

> Es gibt einen neutralen Avatar, der immer als Default Avatar gesetzt werden soll. Die restlichen sind alle Klassen und
> Rassen bezogen. Das heißt, dass ein Nutzer in seinem Profil die Rasse und die Klasse auswählen soll und auf Basis
> dessen den dafür passenden Default Avatar bekommt.

## Umsetzung

| Teil | Datei | Inhalt |
|---|---|---|
| Paket | `packages/avatars/package.xml.in`, `release.conf` | vorläufige Kennung `com.example.lootandorder.avatars` (wie beim Stil; endgültige Kennung vor der Zielseite), benötigt `com.woltlab.wcf` ≥ 6.2.9, < 7.0.0 Alpha 1; Install- und Update-Anweisungen (Update aus `0.*`) |
| Benutzeroptionen | `packages/avatars/userOption.xml` | Kategorie `profile.lootAndOrder` („Charakter“) unter „Persönliche Daten“; Auswahlfelder `lootAndOrderRace` („Volk“) und `lootAndOrderClass` („Klasse“), Vorgabe `0` = „Keine Angabe“, sichtbar für alle (15), bearbeitbar durch Benutzer und Administration (3), durchsuchbar; Vorlage: Option `gender` des Core |
| Ereignis-Listener | `packages/avatars/eventListener.xml`, `files/lib/system/event/listener/LootAndOrderAvatarListener.class.php` | `wcf\data\user\UserProfile` / `getAvatar`, Umgebung `all` (Frontend und ACP), `inherit` 1 |
| Sprache | `packages/avatars/language/de.xml`, `en.xml` | Kategorie, Optionen, Beschreibungen, alle Werte |
| Bilder | `assets/avatars/256/*.png`, `assets/avatars/horde/*/256/*.png` | 38 Dateien aus Commit `6508ab2` (unverändert, Git-Blob identisch mit `main`), installiert nach `WCF_DIR/images/lootandorder/avatars/` (flach: `default.png`, `<klasse>.png`, `<volk>-<klasse>.png`) |

### Werte

- Völker: Orc (`orc`), Skyborne (`skyborne`), Tauren (`tauren`), Troll (`troll`), Untote (`undead`). „Skyborne“ ist der
  Ordnername der gelieferten Bilder und wird unverändert angezeigt – die gewünschte Bezeichnung ist offen.
- Klassen: Druide, Jäger, Magier, Paladin, Priester, Schurke, Schamane, Hexenmeister, Krieger.
- Bilder je Volk (vorhanden laut Lieferung): Orc 6 (Jäger, Magier, Schurke, Schamane, Hexenmeister, Krieger), Skyborne 5
  (Druide, Jäger, Schurke, Schamane, Krieger), Tauren 4 (Druide, Jäger, Schamane, Krieger), Troll 7 (Jäger, Magier,
  Priester, Schurke, Schamane, Hexenmeister, Krieger), Untote 6 (Magier, Paladin, Priester, Schurke, Hexenmeister,
  Krieger).

### Auswahl des Bilds

Kette: **Volk-Klasse → Klasse → neutraler Avatar** (`default.png`).
- Volk und Klasse mit eigenem Bild → `<volk>-<klasse>.png` (z. B. Troll/Priester → `troll-priest.png`).
- Klasse ohne Bild für dieses Volk oder ohne Volk → `<klasse>.png` (z. B. Tauren/Magier → `mage.png`).
- ohne Klasse (auch mit Volk) → `default.png`; Gäste → `default.png`.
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
- `php -l` und Logiktest `tests/avatars/listener-test.php` (ohne WoltLab, Stub-Klassen): 8 Zuordnungsfälle, Gast,
  geladene Optionen, Rückfall auf den Laufzeit-Cache, vorbelegter Avatar bleibt; Gegenprobe mit absichtlich falscher
  Zuordnung schlägt fehl (geprüft).
- Zuordnung Listener ↔ Bilder: jedes Bild der Kette vorhanden, jedes ausgelieferte Bild erreichbar, alle 256 × 256 px;
  Werte der Auswahlfelder = Werte im Listener; jede Sprachvariable in jeder Sprachdatei.
- Reproduzierbar: zwei Läufe ergeben dasselbe Archiv (SHA-256 geprüft für 0.1.0).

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

## Grenzen und offene Punkte

- Gäste und Suchmaschinen in der Liste „Benutzer online“ und im Zitat-Dialog zeigen weiter das Gastbild des Core
  (`images/avatars/avatar-default.svg`, direkt im Template `usersOnlineList.tpl` bzw. `messageQuoteList.tpl`, kein
  Ereignis).
- Darstellung: Der Core rundet Avatare (`border-radius: 50%`); die gelieferten Bilder haben einen eigenen achteckigen
  Rahmen auf dunklem Quadrat, dessen Ecken der Kreis anschneidet. Entscheidung offen (rund lassen, alle Avatare eckig,
  oder nur die Paketbilder eckig über `img.userAvatarImage[src*="/images/lootandorder/avatars/"]` im Stil).
- Pflichtfeld / Abfrage bei der Registrierung: im Paket aus (freiwillig); im ACP je Option umstellbar (Menü
  „Profilfelder“, Einstellungen „Das Feld muss zwingend durch den Eigentümer ausgefüllt werden.“ / „Das Feld wird im
  Registrierungs-Formular angezeigt.“ – Texte aus der Sprachdatenbank der lokalen Instanz).
- Nicht im Paket: Einschränkung der Klassen je Volk im Formular (alle Klassen wählbar; ohne passendes Bild greift die
  Kette).
- Endgültige Paketkennung, Bezeichnung „Skyborne“, Installation auf der Testinstanz: Rückmeldung erforderlich.
