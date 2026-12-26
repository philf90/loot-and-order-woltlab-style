# Trophäen-Paket „Loot & Order – Gilden-Trophäen“

Fünftes WoltLab-Paket neben Stil, Avatar-, Roster- und Bewerbungs-Paket. Grundlage: Entscheidungen des Inhabers vom
2026-12-12 zu den Trophäen-Vorschlägen (Artefakt „Trophäen-Vorschläge Loot & Order“): „zu 1: alle / zu 2: ja / zu 3:
eigene Bilder, diese liegen im Repo. Wenn nicht möglich, dann die Badges aus dem Artefakt / zu 4: ja, Regel gilt fürs
Entziehen“. Plan und Befunde: `docs/roster-0.13.0-plan.md`. Quelle `packages/trophies/`, Build
`scripts/build-trophies.sh`, Ausgabe `dist/trophies/`. Bilder: Grafikpaket des Inhabers (`assets/trophies/`,
`docs/trophy-asset-manifest.md`).

Stand: **0.1.1 (unfertige Trophäen nach einem Abbruch fertigstellen) gebaut und lokal getestet (2026-12-26, Abschnitt
„Versionshinweise 0.1.1“).** Davor: **0.1.0 gebaut und lokal getestet (2026-12-12; Abschnitte „Versionshinweise 0.1.0“ und „Tests 0.1.0“), auf
der Testinstanz installiert (2026-12-12; Abschnitt „0.1.0 auf der Testinstanz“), vom Inhaber abgenommen
(2026-12-12, „Eigenes Paket und 128 px bestätigt, beide abgenommen, PR öffnen“), veröffentlicht (PR #23,
`releases/trophies/0.1.0/`, Tag `trophies-v0.1.0`) und auf der Zielseite installiert (2026-12-12, Paket 15; Abschnitt
„0.1.0 auf der Zielseite“).** Bestätigt mit der Abnahme: eigenes Paket statt Teil des Roster-Pakets
(Begründung in `docs/roster-0.13.0-plan.md` §3.2) und Bilder in 128 px statt 256 px.

## Was das Paket tut

Es legt im Trophäensystem des Core (ACP → Benutzer → Trophäen) einmalig 7 Kategorien und 44 Trophäen mit den Bildern
des Inhabers an. Danach sind es gewöhnliche Trophäen des Core: im ACP änderbar, deaktivierbar und löschbar. Das Paket
selbst enthält keine Seiten, Optionen oder Templates.

| Kategorie | Trophäen | Vergabe | Entzug |
|---|---|---|---|
| Lager & Forum | Erster Funke, Stimme im Kriegsrat, Gehört am Lagerfeuer, Ein Mond im Lager, Ein Jahr unter dem Banner, Trophäensammler | automatisch, Bedingungen des Core | nein |
| Charakter & Treue | Blut und Ehre, Unter dem Banner, Großfamilie | automatisch, Roster | ja |
| Stufen | Erste Narben, Kampferprobt, Veteran der Steppe, Sturmerprobt, Eisenhart, Gipfel der Macht, Heerschar | automatisch, Roster | nein |
| Stufen | Frisch aufgestiegen | automatisch, Roster | ja (wandert weiter) |
| Rollen & Klassen | Schildwall, Heilende Hände, Vielseitig, 9 Klassenwappen | automatisch, Roster | ja |
| Rollen & Klassen | Klassensammler | automatisch, Roster | nein |
| Berufe & Rezepte | Geselle, Experte, Meister seines Fachs, Feldkoch, Feldscher, Geduld des Anglers, Rezeptbuch | automatisch, Roster | nein |
| Berufe & Rezepte | Einziger seiner Art | automatisch, Roster | ja |
| Gildenrang | Gildenleitung, Offizier | automatisch, Roster | ja |
| Ehrungen | Gründungsmitglied, Bezwinger, Helfende Hand, Werber | von Hand (Offiziere mit `admin.trophy.canAwardTrophy`) | – |

Zusammen 40 automatische (19 davon mit Entzug) und 4 manuelle Trophäen. Die Entzugsregel ist die des Inhabers (T4):
Zustand (Verknüpfung, Mitgliedschaft, Rolle, Klasse, Rang, Aufstieg, eigenes Rezept) wird entzogen, Erfolg (Stufe,
Beruf, Treue, Forum) bleibt. Schwellen und Bedingungen stehen in `TrophyCatalog` und sind nach der Installation im ACP
je Trophäe änderbar. Die Roster-Bedingungen (Reiter „Loot & Order“ im Trophäen-Formular) liefert Roster ab 0.13.0
(`docs/roster-package.md`, „Versionshinweise 0.13.0“).

Der Cronjob des Core (`AssignTrophiesCronjob`, alle 5 Minuten, je Lauf höchstens 100 Entzüge und 100 Vergaben) vergibt
die automatischen Trophäen; im Wartungsmodus laufen keine Cronjobs.

## 0.1.0 auf der Zielseite (2026-12-12)

Freigabe: „Pakete auf der Zielseite installieren“ (2026-12-12). Archiv aus `releases/trophies/0.1.0/`,
`sha256sum -c` OK, SHA-256 `ed2a6fa9…` = lokal getestetes, auf der Testinstanz installiertes und abgenommenes Archiv.
Installiert auf `https://lootandorder.de` direkt nach Roster 0.13.0 (`docs/roster-package.md`, „0.13.0 auf der
Zielseite“) mit `scripts/testenv/install-package.cjs`, Anmeldung `lao_bot`, `LO_POST_GAP_MS=20000`. Der Wartungsmodus
ist aus; die Vergaben gehen also an echte Mitglieder. Ausgegeben wurden nur Titel der Trophäen und Zählwerte, keine
Benutzer- oder Charakternamen; im ACP wurde außer der Installation nichts gespeichert.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 20:47:48–20:49:57 | Trophäen-Paket 0.1.0 installiert | Installationsschritte je mit HTTP 200 und 20 s Abstand (Fortschritt 0/20/40/80/100), `step=success`, Paket 15; 0 Seitenfehler |
| 20:50:01–20:51:00 | `trophy-overview.cjs` | ACP-Liste 44 Trophäen; Gast: Trophäenliste HTTP 200, 2 Seiten, **44 von 44 Bildern geladen**, 128 px, 44 Verweise; noch 0 Vergaben (der Cronjob war seit der Installation nicht gelaufen); 0 Skriptfehler |
| 20:58:07–20:59:29 | `trophy-overview.cjs`, zweimal | wie oben, dazu **13 Vergaben an 13 Trophäen**: Erster Funke, Blut und Ehre, Unter dem Banner, Erste Narben, Kampferprobt, Veteran der Steppe, Sturmerprobt, Eisenhart, Frisch aufgestiegen, Wappen der Paladine, Geselle, Einziger seiner Art, Gildenleitung je 1; alle übrigen 0; 0 Skriptfehler |
| 20:59:38–21:00:22 | Kopie des Skripts, die die volle Adresse jedes POST ausgibt | 13 Vergaben; die 3 POST nach der Anmeldung sind alle `background-queue-perform` des Core. Die Zielseite nutzt Adressen ohne `?`, deshalb zeigte das Skript im Lauf davor (4 POST) leere Angaben |

Abgleich: Dieselben 13 Trophäen hat auf der Testinstanz um 20:15 der Cronjob vergeben (dort Erster Funke 5 wegen
weiterer Benutzer). Beide Instanzen gleichen dieselbe Gilde ab: Gilden-Roster beider Instanzen als Gast (nur GET,
21:00–21:02) mit denselben 7 Charakteren (verglichen über die ersten 8 Stellen des SHA-256 der Namen, keine Namen
ausgegeben) und denselben Stufen; Gildenmeister Stufe 52, Paladin, Vergeltung. Ein erster Lauf zeigte auf der
Testinstanz für den Gildenmeister einmal Stufe 51; zwei Läufe unmittelbar danach zeigten 52, Ursache nicht geklärt. Trophäensammler (10 Trophäen) noch 0; auf der Testinstanz kam sie erst in einem späteren
Lauf des Cronjobs. Nicht geprüft: wer die Vergaben erhalten hat (keine Namen ausgegeben), Benachrichtigungen der
Empfänger, Entzug.

## 0.1.0 auf der Testinstanz (2026-12-12)

Freigabe: „zu 2: ja“ (2026-12-12, Roster-Erweiterung mit Test auf der Testinstanz). Konto `claude_test`,
`LO_POST_GAP_MS=20000`. Ausgegeben wurden nur Titel der Trophäen und Zählwerte, keine Benutzer- oder Charakternamen;
im ACP wurde außer den Installationen nichts gespeichert.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 20:09:17–20:11:30 | Roster: Update Paket 18 von 0.12.0 auf 0.13.0 (SHA-256 `6f3aa692…`) | `step=success`, Paketliste 0.13.0, 0 Seitenfehler |
| 20:11:48–20:14:00 | Trophäen-Paket 0.1.0 installiert (SHA-256 `ed2a6fa9…`) | `step=success`, Paket 20, 0 Seitenfehler |
| 20:15:14–20:15:56 | `trophy-overview.cjs` (nur GET nach der Anmeldung, außer `background-queue-perform` des Core) | ACP-Liste 44 Trophäen; Gast: Trophäenliste HTTP 200, 30 Bilder auf Seite 1, alle geladen, 128 px; der Cronjob war schon gelaufen: **17 Vergaben an 13 Trophäen** (bis 2026-12-12 hier verzählt als 14; Erster Funke 5; Blut und Ehre, Unter dem Banner, Erste Narben, Kampferprobt, Veteran der Steppe, Sturmerprobt, Eisenhart, Frisch aufgestiegen, Wappen der Paladine, Geselle, Einziger seiner Art, Gildenleitung je 1; alle übrigen 0); 0 Skriptfehler |
| 20:16 | Gegenprobe Gilden-Roster als Gast (nur GET) | 7 Gildencharaktere, höchste Stufe 52; genau ein Charakter mit „GL“: Stufe 52, Paladin, Vergeltung |
| vor 20:33:39 | Nach dem Release (Tags `roster-v0.13.0`, `trophies-v0.1.0`, Commit `3fbdf2f`): ACP-Paketliste (nur GET nach der Anmeldung) | Paket 18 Roster 0.13.0, Paket 20 Gilden-Trophäen 0.1.0; Stil 1.0.2, Avatare 1.1.0, Bewerbungen 0.2.3 unverändert; 0 POST. Die Release-Archive sind byte-gleich mit den installierten (SHA-256 wie oben), daher keine erneute Installation |
| 20:33:39–20:34:15 | `trophy-overview.cjs` (Stand vor der Korrektur unten) | ACP-Liste 44; **18 Vergaben an 14 Trophäen**: zusätzlich Trophäensammler 1 (Trophäenpunkte ≥ 10; vergibt der Cronjob erst in einem späteren Lauf, wenn die übrigen Trophäen vergeben sind, wie im lokalen Vergabetest), sonst wie um 20:15; Gast: nur 29 von 30 Bildern auf Seite 1 als geladen gezählt; 0 Skriptfehler |
| danach | Nachprüfung der Bilder als Gast (nur GET, Hilfsskript) | Seite 1: 30 von 30, Seite 2: 14 von 14 geladen, nachdem die Seite vollständig geladen war; jedes der 44 Bilder einzeln abgerufen: HTTP 200; keine Antwort ≠ 200. Ursache der 29: Der Core gibt Trophäenbildern `loading="lazy"`, das Skript zählte ohne Warten und nur Seite 1 |
| 20:37:14–20:38:35 | `trophy-overview.cjs` korrigiert, zweimal | je 2 Seiten, **44 von 44 Bildern geladen**, 128 px, 44 Verweise; ACP-Liste 44; 18 Vergaben; POST nach der Anmeldung 1 bzw. 0 (`background-queue-perform` des Core); 0 Skriptfehler |
| 20:38:35–20:39:16 | Gegenprobe: Kopie des Skripts, die im Browser ein Bild (`trophyImage-40.png`) blockiert (am Server nichts geändert) | 43 von 44 geladen, Breiten 128/0: ein fehlendes Bild wird erkannt |

Abgleich mit den bekannten Daten (`docs/roster-package.md`: verknüpft ist nur das Konto des Gildenmeisters, nur dessen
Charakter ist in der Gilde, Rang 2 hat kein Mitglied): Blut und Ehre, Unter dem Banner und Gildenleitung je 1,
Großfamilie und Offizier 0; Stufe 52 ergibt die Stufen-Trophäen bis 50, nicht „Gipfel der Macht“ (60) und nicht
„Heerschar“; Paladin als Hauptcharakter das Paladin-Wappen; Rolle Schaden ergibt weder Schildwall noch Heilende Hände
noch Vielseitig; ein Gildencharakter ergibt keinen Klassensammler. Nicht unabhängig nachgeprüft (Daten nur in der
Datenbank der Testinstanz): Fertigkeit des Hauptberufs (≥ 150, < 225), Aufstieg in den letzten 7 Tagen, das eigene
Rezept, die Aktivitätspunkte der 5 Benutzer mit „Erster Funke“. Entzug auf der Testinstanz bis 20:39 noch nicht
beobachtet (kein Zustandswechsel im Prüfzeitraum).

## Versionshinweise 0.1.1 (2026-12-26)

Etappe 9 (`docs/guild-plugins-open-items.md` O10), Befund K20.

- **Nach einem Abbruch geht es weiter:** Brach die Installation mitten in einer Trophäe ab, blieb sie deaktiviert, ohne Titel, Bild und
  Bedingungen, und galt für immer als erledigt. Der nächste Lauf (Update oder erneute Installation) erkennt das und stellt sie fertig.
- **Erkennung:** im Paket vermerkt, deaktiviert, Titel und Bild leer. Beides setzt erst der letzte Schritt. Im ACP ist der Titel
  Pflicht, deshalb bleiben von Hand deaktivierte, umbenannte oder gelöschte Trophäen unberührt.
- Kategorie bzw. Trophäe und ihr Vermerk entstehen jetzt gemeinsam in einer Transaktion; ein Abbruch genau dazwischen hinterlässt
  keine namenlose Kategorie oder doppelte Trophäe mehr.
- Auf Instanzen mit vollständigen Trophäen ändert das Update nichts. Paket 1 804 474 Byte, SHA-256
  `4c1dfd9a5d7f8128e23a1835c6fcb8d1b75b542e65794b5996da768b806562fc`.
- Tests: `install-check.php` (513), neu `resume-test.php` (18; mit 0.1.0 rot): erzwingt den Abbruch über ein nicht schreibbares Bild.

## Versionshinweise 0.1.0 (2026-12-12)

- **Neues Paket** `de.pf90.lootandorder.trophies`, setzt Core 6.2.9 und Roster 0.13.0 voraus.
- **Installation (Skript-PIP, `TrophyInstaller`):** Kategorien und Trophäen werden so angelegt, wie es die
  ACP-Formulare des Core 6.2.9 speichern: Titel und Beschreibung als Sprachvariablen `wcf.user.trophy.title<ID>` /
  `wcf.user.trophy.description<ID>` (Kategorie `wcf.user.trophy`), Kategorienamen als
  `wcf.category.category.title.category<ID>`, Deutsch für Sprachen mit Code `de…`, Englisch für alle anderen; Bild
  nach `images/trophy/trophyImage-<ID>.png`; Bedingungen als serialisierte Formulardaten. Reihenfolge wie im Katalog,
  hinter vorhandenen Trophäen und Kategorien.
- **Bilder:** die 128-px-Fassung des Grafikpakets (44 Bilder, 1,8 MB). Der Core verkleinert beim Hochladen im ACP jedes
  Trophäenbild über 128 px auf 128 × 128 px (`TrophyAction::upload()`); 256 px hätten nur das Paket vergrößert. Der
  Build prüft jedes Bild gegen `docs/trophy-assets-sha256.txt`.
- **Nur einmal je Trophäe:** Eine Markierung in `wcf1_registry` (Feld `de.pf90.lootandorder.trophies.created`, Paket
  Core) hält fest, welche Kategorien und Trophäen angelegt wurden. Update und Neuinstallation legen nur neue
  Katalogeinträge an; geänderte bleiben, gelöschte entstehen nicht neu. Die Markierung gehört dem Core-Paket, weil der
  Core die Registry-Zeilen eines Pakets bei dessen Deinstallation löscht, die Trophäen aber bleiben: Sonst hätte eine
  erneute Installation alle Trophäen doppelt angelegt (lokal nachgewiesen, s. Tests). Sie wird nach jeder angelegten
  Trophäe sofort geschrieben, damit ein Abbruch keine Doppelanlage nach sich zieht.
- **Sicherheit:** Eine automatische Trophäe ohne Bedingungen bekäme jeder Benutzer. Der Installer prüft deshalb vor
  dem ersten Schreiben alle Bedingungstypen und Bilder und legt jede Trophäe deaktiviert an; aktiviert wird sie erst,
  wenn Bild und Bedingungen stehen.
- **Deinstallation:** entfernt Klassen, Skript und Quellbilder des Pakets. Die angelegten Trophäen, ihre Bilder und
  die vergebenen Trophäen bleiben (Inhalt des Core). Roster lässt sich erst danach deinstallieren; dabei stellt Roster
  0.13.0 die Trophäen mit Roster-Bedingungen auf manuelle Vergabe um (s. Roster „Versionshinweise 0.13.0“).
- **Build** (`scripts/build-trophies.sh`): package.xml gegen die XSD 6.2.9, PHP-Syntax, Bilder (Prüfsummen, genau
  eines je Trophäe, 128 × 128 px), Katalog gegen `assets/trophies/manifest.json` (Schlüssel, Reihenfolge, deutsche
  Namen, Kategorien), jede Bedingung gegen die Objekttypen des Core bzw. die acht Roster-Bedingungen und deren Felder
  und Feldtypen, Berufs-IDs gegen `GameData::PROFESSIONS`, Entzugsregel T4. Gegenproben: mit „Heerschar“ entziehbar
  bricht der Build ab (`('revoke', ['heerschar'])`), ebenso mit Berufs-ID 999 bei „Geduld des Anglers“.
- Paket (lokaler Build) 1 803 486 Byte, SHA-256 `ed2a6fa93af24746e5f759fa8c1152aeb9b8dc97a130596d9ecdb700e72bb6ad`.

## Tests 0.1.0 (lokal, 2026-12-12)

Lokale Instanz WoltLab Suite 6.2.9 (Sprachen de, en). Ablauf: Roster 0.12.0 (`releases/roster/0.12.0/`) installiert,
Update auf 0.13.0, Trophäen-Paket 0.1.0 installiert, alles über das ACP (`install-package.cjs`, jeweils
`step=success`, 0 Seitenfehler).

| Prüfung | Ergebnis |
|---|---|
| `tests/trophies/install-check.php` (513/513) | **Anlage:** Markierung mit 7 Kategorien und 44 Trophäen in Katalogreihenfolge; je Kategorie Typ, Titel je Sprache, Reihenfolge; je Trophäe Kategorie, Typ Bild, aktiv, Schalter Vergabe/Entzug, Reihenfolge, Titel und Beschreibung je Sprache, Bild 128 × 128 px mit derselben Prüfsumme wie die Quelle, Bedingungen gleich dem Katalog. **Bedingungsklassen:** jede der 40 Bedingungen über die echte Klasse `setData()` → `getData()` unverändert (erneutes Speichern ändert nichts) und `validate()` ohne Fehler. **Vergabe und Entzug** (Transaktion, am Ende zurückgerollt): fünf Testbenutzer und Roster-Daten, zwei Läufe `assignTrophies()` wie der Cronjob: A erhält genau 26 erwartete Trophäen (Trophäensammler im zweiten Lauf), B 5, C 1, D 0, E 5; Trophäenpunkte = Anzahl; keine manuelle Trophäe automatisch vergeben; ein Charakter ohne Gildenrang bewirkt nichts (Stufe, Rolle, Beruf, Rezept), ein nicht herstellbares Rezept zählt nicht. Danach Zustand geändert und `revokeTrophies()` + `assignTrophies()`: A verliert genau die 10 Zustands-Trophäen und behält 16 (Stufen, Klassensammler, Berufe, Rezeptbuch, Unter dem Banner); B erhält Rezeptbuch mit dem 100. Rezept; C, E unverändert; ein weiterer Lauf vergibt Entzogenes nicht neu. Gegenprobe: mit einer falschen Erwartung bei B 3 Fehler |
| `scripts/testenv/check-trophies.cjs` (34/34, ACP im Browser) | Reiter „Loot & Order“ im Trophäen-Formular (sichtbar nach „Automatisch vergeben“, wie im Core), alle 14 Felder der 8 Bedingungen, Klassenauswahl 9 + „Keine Auswahl“, Berufsauswahl 12 + Hauptberuf + „Keine Auswahl“, keine unübersetzte Sprachvariable. Fehler nacheinander (der Core bricht bei der ersten fehlerhaften Bedingung ab): Mindeststufe und Höchststufe zugleich, Beruf ohne Fertigkeit, Fertigkeit 5000 (Serverprüfung, Browser-Grenze dafür entfernt); dabei keine Trophäe gespeichert (44). Bearbeiten von Heerschar, Vielseitig, Geduld des Anglers zeigt die gespeicherten Werte; Speichern ohne Änderung: Erfolgsmeldung, beide Sprachen des Titels erhalten, Bedingungen in der Datenbank byte-gleich (Vergleich vor/nach) |
| Update (Zwischenbuild 0.1.1, nicht veröffentlicht) nach Löschen von „Werber“ | `step=success`; 43 Trophäen, 7 Kategorien, 40 Bedingungen: nichts doppelt, Gelöschtes nicht neu angelegt |
| Deinstallation Trophäen-Paket, danach Neuinstallation | Trophäen bleiben (44), Markierung bleibt; Neuinstallation `step=success`, weiter 44 Trophäen, 7 Kategorien, 40 Bedingungen; `install-check` 513/513 |
| Deinstallation Roster bei installiertem Trophäen-Paket | vom Core nicht angeboten (kein Deinstallieren-Knopf, abhängiges Paket) |
| Deinstallation Trophäen-Paket, dann Roster | 34 Trophäen mit Roster-Bedingungen auf manuelle Vergabe umgestellt (`awardAutomatically` 40 → 6, die 6 Forum-Trophäen behalten ihre Core-Bedingungen); keine automatische Trophäe ohne Bedingungen; `assignTrophies()` vergibt nichts (Transaktion) |
| Erneute Installation Roster 0.13.0 und Trophäen-Paket | `step=success`; keine neuen Trophäen (Markierung), die 34 bleiben manuell |
| Build-Tests | `build-trophies.sh` und `build-roster.sh` grün; Archiv reproduzierbar (zweiter Build byte-gleich) |

Beim Testen gefunden und behoben:
- **Doppelanlage nach Neuinstallation:** In der ersten Fassung lag die Markierung unter dem eigenen Paket; nach
  Deinstallation (Trophäen bleiben, Markierung weg) hätte eine Neuinstallation alle 44 Trophäen ein zweites Mal
  angelegt. Jetzt unter dem Core-Paket und per SQL sofort geschrieben (vorher `RegistryHandler::set()`, das erst am Ende
  der Anfrage schreibt).
- **Alle Trophäen an alle nach Deinstallation von Roster:** ohne Schutz blieben 34 automatische Trophäen ohne
  Bedingungen, und `assignTrophies()` vergab alle 34 an den einzigen Benutzer (Transaktion, zurückgerollt). Behoben
  in Roster 0.13.0 (`TrophyUninstallGuard`), s. o.
- Prüfannahmen, keine Fehler des Pakets: Das Bearbeitungsformular zeigt die Mehrsprachigkeit erst nach dem Laden des
  Skripts; die Prüfung liest deshalb die Sprachwerte aus der Seite. Testbenutzer brauchen die Standardgruppen
  (`UserAction` statt `UserEditor`), sonst scheitert die Vergabe an fehlenden Gruppenrechten. `TrophyAction::delete()`
  ohne vorherige Validierung (eigenes Skript) entfernt das Bild nicht; im ACP schon.

Nicht lokal prüfbar: echte Vergaben mit Gildendaten (Testinstanz), ob Fertigkeit 300 in WoW Forever erreichbar ist
(„Meister seines Fachs“), Laufzeit des Cronjobs bei vielen Benutzern.
