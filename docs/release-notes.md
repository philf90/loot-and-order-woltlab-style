# Versionshinweise – Loot & Order – Horde Edition

## 1.1.12 (2026-12-30) – Farben für die Raid-Bereitschaft

Stand: gebaut, lokal getestet und am 2026-12-30 auf der Testinstanz abgenommen, veröffentlicht (PR #112, Tag `style-v1.1.12`) und auf der Zielseite installiert. Gehört zu Roster 0.39.0 (`docs/roster-package.md`, „Versionshinweise 0.39.0“); ohne diese Roster-Version ändert sich nichts. Update 1.1.11 → 1.1.12 im Installationsfenster: 393 Abrufe, 0 Fehler.

- **Gildenhalle, Reiter „Raid“, und Armory, Block „Raid-Vorbereitung“** (`src/scss/_armory.scss`): Grün, Ocker und Rot für Texte und Fortschrittsbalken auf dem Pergament. Der Zustand steht immer auch als Text da.
- **Geprüft:** Kontrast der Texte zum Pergament mindestens 4,5 : 1 bei 390 und 1440 px; Einzelheiten beim Roster-Paket. Nicht geprüft: Safari, Firefox.
- **Update-Weg:** aus `1.*` und `0.*` (unverändert).

| Datei | Größe | SHA-256 |
|---|---|---|
| `de.pf90.lootandorder.style_v1.1.12.tar.gz` (Paket, empfohlen) | 2 165 309 Byte | `c9fc78c23a7719ea69dff61eb9f59d15c31ee46a2c225743351f3f18a4a0dffd` |
| `de.pf90.lootandorder.style_v1.1.12_import.tgz` (nur Stil, ohne Cinzel) | 2 113 402 Byte | `34f5053a8440b2296e2e81f2fc65ecae41ace2039165960002779c352e99390b` |

## 1.1.11 (2026-12-30) – Farben für den Ruf

Stand: gebaut, lokal getestet und auf der Testinstanz installiert (2026-12-30, 16:21–16:23 UTC, `step=success`, Archiv aus CI-Lauf 52784830340, Prüfsumme gleich), abgenommen am selben Tag („Abgenommen, PR öffnen und bei grüner CI mergen“), veröffentlicht (PR #110, Release-Commit `42001c2`, Tag `style-v1.1.11`) und auf der Zielseite installiert (16:53–16:55 UTC, 1.1.9 → 1.1.11 in einem Schritt, enthält 1.1.10). Gehört zu Roster 0.38.0 (`docs/roster-package.md`, „Versionshinweise 0.38.0“); ohne diese Roster-Version ändert sich nichts. Update 1.1.10 → 1.1.11 im Installationsfenster: 638 Abrufe, 0 Fehler.

- **Armory, Block „Ruf“** (`src/scss/_armory.scss`): Balken auf dem Pergament grün ab Freundlich, ocker bei Neutral, rot darunter. Die Rufstufe steht immer als Text daneben.
- **Geprüft:** Kontrast der Balken zum Pergament mindestens 3 : 1, Texte mindestens 4,5 : 1; Einzelheiten beim Roster-Paket. Nicht geprüft: Safari, Firefox.
- **Hinweis zur Installation:** Ruft jemand die Seite genau im Moment des Updates auf, kann der Core `style/style-<ID>.css` noch mit dem alten Stand schreiben (lokal am 2026-12-30 einmal beobachtet: nach dem Update stand dort `?v=1.1.9`). Danach
  die ausgelieferte Datei prüfen (`cinzel-wght.woff2?v=<Version>`); steht dort die alte Version, den Cache im ACP leeren. Werden Stil und Roster zusammen aktualisiert, zuerst den Stil: Die Roster-Installation verwirft die Stil-Dateien noch einmal.
- **Update-Weg:** aus `1.*` und `0.*` (unverändert).

| Datei | Größe | SHA-256 |
|---|---|---|
| `de.pf90.lootandorder.style_v1.1.11.tar.gz` (Paket, empfohlen) | 2 165 212 Byte | `56abe60111ebbe6a9101912c5d3667591d1b8f2818610798210c25581ad62f4e` |
| `de.pf90.lootandorder.style_v1.1.11_import.tgz` (nur Stil, ohne Cinzel) | 2 113 147 Byte | `b9b902c59cc4626bddb272083878dfcdda6f9c464789be9954ca9a4f00d46101` |

## 1.1.10 (2026-12-30) – Listen des Rosters auf Pergament

Stand: abgenommen am 2026-12-30 („Ja und ja“ auf die Frage nach Abnahme, PR und Merge). Anlass: Rückmeldung des Inhabers 2026-12-30 mit Bildschirmfotos („die Ansicht des Gilden Roster ohne die Pergament Darstellung. Damit ist keine einheitliche Ansicht mehr gegeben“).

- **Gilden-Roster, Berufe, Rezepte und Rezepte eines Charakters:** jede Zeile ein Blatt Pergament mit roter Kante, bis 768 px als Karte, gleich der Werkbank (`src/scss/_workbench.scss`).
  Der Inhaber nannte das Roster; die drei anderen Listen haben denselben Aufbau, sind von dort und aus der Armory verlinkt und wären sonst als Einzige dunkel geblieben.
- **Unverändert:** Hinweistext, Filter und Sortierleiste auf dunklem Grund wie bei der Werkbank; Bewerbungsliste. Kein neues Bild, keine Änderung am Roster-Paket.
- **Ursache:** kein Fehler aus Roster 0.37.x. Diese Listen waren im Stil nie auf Pergament; die dunklen Karten am Handy stammen aus 1.1.0 (`_cards.scss`). Aufgefallen ist es, seit
  Armory (1.1.7) und Werkbank (1.1.9) Pergament sind.
- **Geprüft (lokal, Chromium):** Kontrastprüfung 222 Paare, 0 Fehler; Update 1.1.9 → 1.1.10 `step=success`, 666 Abrufe ohne Fehler; `cards-local.cjs` 73 (vorher 44; neu: Pergament, Schriftfarbe,
  Beschriftung und Wert überlagern sich nicht; Gegenprobe mit zu hoher Spezifität fällt in 9 Fällen durch), `workbench-local.cjs` 359, `media-local.cjs` 40, `talent-photo-local.cjs` 133,
  `guild-hall-local.cjs` 538, `companion-map-local.cjs` 263: 0 Fehler. Dazu die neuen Regeln im eigenen Browser über die Zielseite gelegt (nur lesend): Roster, Berufe und Rezepte bei
  1440, 1024, 768 und 390 px ohne seitliches Scrollen. Nicht geprüft: 1920 px, Safari und Firefox.
- **Testinstanz (2026-12-30, 15:25–15:27 UTC, Freigabe „Ja und ja“):** Archiv aus CI-Lauf 52775853997, Prüfsumme gleich; Update 1.1.9 → 1.1.10 `step=success`, keine Seitenfehler. Danach nur gelesen: Roster, Berufe,
  Rezepte und Werkbank bei 390, 768, 1024, 1440 und 1920 px vollständig auf Pergament mit dunkler Schrift, keine Überlagerung; Gildenhalle und Startseite ebenfalls ohne seitliches Scrollen; keine Skriptfehler, Fehlerprotokoll
  leer. Nicht geprüft: Safari, Firefox.
- **Veröffentlicht** am 2026-12-30 (PR #109, Release-Commit `33ef37e`, Tag `style-v1.1.10`).
- **Update-Weg:** aus `1.*` und `0.*` (unverändert).

| Datei | Größe | SHA-256 |
|---|---|---|
| `de.pf90.lootandorder.style_v1.1.10.tar.gz` (Paket, empfohlen) | 2 165 026 Byte | `094b3f04e41c568a9af9365e849e082373529bb04a99568c0042816a68354167` |
| `de.pf90.lootandorder.style_v1.1.10_import.tgz` (nur Stil, ohne Cinzel) | 2 113 013 Byte | `32a19cfdfb6de6ffb34279a862c1177af195a603f47a2e2d3dc8205746b0b73f` |

## 1.1.9 (2026-12-28) – Werkbank auf Pergament

Stand: gebaut, lokal getestet und am 2026-12-28 auf der Testinstanz installiert (Paket 14, 15:22:23–15:24:37 UTC, `step=success`), am selben Tag abgenommen, veröffentlicht (PR #92, Tag `style-v1.1.9`) und auf der Zielseite installiert (Paket 9, 15:52:08–15:54:12 UTC, `step=success`). Gehört zu Roster 0.30.0 (`docs/roster-0.30.0-plan.md` §9); ohne dieses Paket wirkungslos.

- **Werkbank der Gildenhalle** (`src/scss/_workbench.scss`, neu): jede Zeile ein Blatt Pergament mit roter Kante, bis 768 px als Karte. Kein neues Bild.
- **Farben auf Pergament:** Gold, Silber, Kupfer, positive Differenz und Qualität der Gegenstände. Münzen und Grün sind dunkler als im Entwurf, weil sie
  dort unter 4,5 : 1 lagen.
- **Geprüft (lokal, Chromium):** Kontrastprüfung 222 Paare, 0 Fehler (7 neu); Update 1.1.8 → 1.1.9 `step=success`; `workbench-local.cjs`, `media-local.cjs`,
  `cards-local.cjs`: 246, 40 und 44 Prüfungen, 0 Fehler.
- **Update-Weg:** aus `1.*` und `0.*` (unverändert).

| Datei | Größe | SHA-256 |
|---|---|---|
| `de.pf90.lootandorder.style_v1.1.9.tar.gz` (Paket, empfohlen) | 2 164 882 Byte | `4c73a46d8183b890a4b73bbdf7eb2e23fa63b043c448c0c673477480ff7a4418` |
| `de.pf90.lootandorder.style_v1.1.9_import.tgz` (nur Stil, ohne Cinzel) | 2 112 855 Byte | `f5c0587d402284d2b2651832de5ef771ce9aea8c76ec8843acb6098ee4fb0365` |

## 1.1.8 (2026-12-27) – Armory: Figur freigestellt auf Pergament

Stand: gebaut, lokal getestet und am 2026-12-27 auf der Testinstanz installiert, nicht veröffentlicht. Anlass: Wunsch des Inhabers nach der Sichtung von 1.1.7
(„sodass es nur der Charakter auf dem Pargament ist“).

- **Figur in der Armory** (auch in der Bewerbung) steht ohne Kulisse und Rahmen direkt auf dem Pergament, mit weichem Schatten entlang der
  Kontur. Das Bild von Blizzard ist bereits freigestellt; kein neues Bild, keine Änderung am Roster-Paket.
- Das Gildenfoto behält seine Kulisse.
- **Geprüft (lokal, Chromium):** Update 1.1.7 → 1.1.8, `talent-photo-local.cjs` (110), `media-local.cjs` (40), `cards-local.cjs` (44): 0 Fehler. Dazu alle
  7 echten Figuren der Testinstanz mit dem neuen CSS im eigenen Browser angesehen: keine Farbsäume.
- **Testinstanz (2026-12-27, Freigabe „ja“):** Paket 14, 1.1.7 → 1.1.8, `claude_test`, `LO_POST_GAP_MS=20000`: 19:33:17–19:35:28 UTC, `step=success`,
  0 Seitenfehler. Nachkontrolle, nur lesend: 33 Seitenaufrufe (Administrator 1440 und 390 px, Gast 360 px) ohne Befund, Figur auf allen 7
  Armory-Seiten freigestellt, Fehlerprotokoll leer.
- **Prüflauf 52156927812** zu `c8b5eea`: im ersten Versuch vor den Tests abgebrochen (503 beim Laden der XSD-Dateien von
  `raw.githubusercontent.com`), Wiederholung mit demselben Code grün.
- **Update-Weg:** aus `1.*` und `0.*` (unverändert).

| Datei | Größe | SHA-256 |
|---|---|---|
| `de.pf90.lootandorder.style_v1.1.8.tar.gz` (Paket, empfohlen) | 2 164 176 Byte | `d4b7c3d235eaf83efbacb0bed1baa9a047aa3e33f5c2a2d0a46e11a097e6b8f9` |
| `de.pf90.lootandorder.style_v1.1.8_import.tgz` (nur Stil, ohne Cinzel) | 2 112 168 Byte | `232f6213c29a17b6b82b918e60b21b75f48805c1ea21ac2facaed8fb7fee00e7` |

## 1.1.7 (2026-12-27) – Armory auf Pergament

Stand: gebaut, lokal getestet und am 2026-12-27 auf der Testinstanz installiert (Paket 14, 1.1.6 → 1.1.7, `step=success`), nicht veröffentlicht. Anlass: Sichtung des Inhabers auf der Testinstanz („die Pergament
Anteile komplett fehlen“).

- **Armory-Seite** (`src/scss/_armory.scss`, neu): Ausrüstung, Werte, Talente und Berufe im Metallrahmen auf Pergament, Überschriften als
  Stahlleiste wie bei der Themenliste. Die Figur steht vor dem vorhandenen Bild des Seitenhintergrunds (Banner, Festung, Feuerschale). Kein neues Bild.
- Dieselben Bausteine gelten für den **Armory-Teil einer Bewerbung**; die übrigen Abschnitte dort bleiben dunkel.
- Tooltip und Dialog bleiben dunkel. Druck und Kontrastmodus: dünner Rahmen wie bei den übrigen Flächen (`_media.scss`).
- Zusammen mit Roster 0.27.1 gedacht (Talentbäume mittig); ohne Roster wirkungslos.
- **Geprüft (lokal, Chromium):** Build mit Kontrastprüfung, Update 1.1.6 → 1.1.7, `talent-photo-local.cjs` (110), `media-local.cjs` (40),
  `cards-local.cjs` (44): 0 Fehler. Dazu das CSS nur im eigenen Browser über eine echte Armory-Seite der Testinstanz gelegt (1440 und 390 px):
  keine Überbreite, keine defekten Bilder.
- **Update-Weg:** aus `1.*` und `0.*` (unverändert).

| Datei | Größe | SHA-256 |
|---|---|---|
| `de.pf90.lootandorder.style_v1.1.7.tar.gz` (Paket, empfohlen) | 2 164 201 Byte | `94ba7e57290e2d84cbfcb388841524d2476cb401f36f9173621f95d002c368c3` |
| `de.pf90.lootandorder.style_v1.1.7_import.tgz` (nur Stil, ohne Cinzel) | 2 112 195 Byte | `1f3b020a7c9762c9556b28b07e0b57425a1a0a63e934035ab614fde5afbb72a7` |

## 1.1.6 (2026-12-27) – Kulisse für das Gildenfoto

Stand: gebaut, lokal getestet und am 2026-12-27 auf der Testinstanz installiert (Paket 14, 1.1.5 → 1.1.6, `step=success`), nicht veröffentlicht. Anlass: Box „Gildenfoto“ in Roster 0.27.0, Entscheidung E2 des Inhabers
(„Plan freigegeben mit deinen Empfehlungen.“, `docs/roster-0.27.0-plan.md`).

- **Gildenfoto:** Metallrahmen wie beim Willkommensbanner, dahinter das vorhandene Bild des Seitenhintergrunds, Unterschrift in Cinzel und
  Gold. Kein neues Bild. Neue Datei `src/scss/_guild-photo.scss`; ohne Roster 0.27.0 wirkungslos.
- Sonst unverändert.
- **Geprüft (lokal, Chromium):** Build mit 215 Kontrastpaaren, Update 1.1.5 → 1.1.6, `talent-photo-local.cjs` bei 390, 768, 1024 und 1440 px mit axe
  (83 Prüfungen), `media-local.cjs` (40) und `cards-local.cjs` (44): 0 Fehler.
- **Update-Weg:** aus `1.*` und `0.*` (unverändert).

| Datei | Größe | SHA-256 |
|---|---|---|
| `de.pf90.lootandorder.style_v1.1.6.tar.gz` (Paket, empfohlen) | 2 162 826 Byte | `fd0069755faf500c20abc73839008e03d699bfa252d95c0b30933846ecef7e5d` |
| `de.pf90.lootandorder.style_v1.1.6_import.tgz` (nur Stil, ohne Cinzel) | 2 110 774 Byte | `00c8e328e63e00071ec945af0f1361e78bf62cf2de58efedcd6a86abe498ddcf` |

## 1.1.5 (2026-12-27) – Slideshow: gleicher Abstand zwischen Text und Knopf

Stand: gebaut, geprüft und am 2026-12-27 auf der Testinstanz installiert (Paket 14, 1.1.4 → 1.1.5, Freigabe „Ja“; `step=success`,
483 Prüfungen gegen das ausgelieferte CSS, 0 Fehler). Abnahme auf dem iPhone: „Passt jetzt“. Veröffentlicht mit PR #81
(`releases/style/1.1.5/`, Tag `style-v1.1.5`), am selben Tag auf der Zielseite (unten). Anlass: Rückmeldung vom 2026-12-27 mit zwei iPhone-Aufnahmen der Zielseite (Safari;
Darstellung sonst wie vorgesehen).

- **Bis 768 px** stand „Artikel lesen“ am unteren Rand des Slides, je nach Textlänge 12, 36 oder 60 px unter dem Text. Jetzt immer 12 px.
- **Text dort höchstens vier Zeilen**, damit die Slides ähnlich hoch werden: Slideshow bei 320, 360 und 390 px 45, 23 und 23 px niedriger.
- **Keine Höhe je Slide im Stil** (das übernimmt auf Wunsch des Inhabers das Slideshow-Paket ab 0.2.0): Alle bleiben so hoch wie der höchste, der Rest (bis 48 px, durch ein- bis dreizeilige Titel) steht unter dem Knopf.
  Sonst verschöbe der Wechsel alle 5 s jedes Mal die Seite darunter.
- Ab 769 px unverändert (Knopf neben dem Text).
- **Geprüft** (Zielseite, nur lesend, kompiliertes CSS im Browser eingespielt; Chromium): `check-slideshow-blog.cjs` mit neuem Prüfpunkt für den
  Abstand, 12 Breiten, 470 Prüfungen, 0 Fehler; gegen 1.1.4 schlägt er wie erwartet an. 215 Kontrastpaare, 0 Fehler.
- **Zielseite (2026-12-27, Freigabe „Danach Installation auf dem Live System“):** Paket 9: 1.1.4 → 1.1.5, Archiv aus `releases/`, Konto `lao_bot`,
  `LO_POST_GAP_MS=20000`: `step=success` 15:44:47 UTC, 0 Seitenfehler; danach Slideshow 0.2.1. Nachkontrolle: `docs/slideshow-package.md`.
- **Update-Weg:** aus `1.*` und `0.*` (unverändert).

| Datei | Größe | SHA-256 |
|---|---|---|
| `de.pf90.lootandorder.style_v1.1.5.tar.gz` (Paket, empfohlen) | 2 162 581 Byte | `0b4c5b9f009c45ac525d943e8ee53b545d26112ce6e52789856112fcce21ea36` |
| `de.pf90.lootandorder.style_v1.1.5_import.tgz` (nur Stil, ohne Cinzel) | 2 110 464 Byte | `14037c13f424476947a6cfcc4d5c090ecac36f34ab9f39fc40b6437fef8bc39e` |

## 1.1.4 (2026-12-27) – Blog-Artikel auf Pergament, Teaser-Slideshow

Stand: gebaut, geprüft und am 2026-12-27 auf der Testinstanz installiert (Paket 14, 1.1.3 → 1.1.4, Freigabe „ja“; 387 Prüfungen gegen
das ausgelieferte CSS, 0 Fehler). Veröffentlicht mit PR #79 (`releases/style/1.1.4/`, Tag `style-v1.1.4`) und am selben Tag auf der
Zielseite installiert (unten). Sichtprüfung auf dem iPhone: ein Punkt, behoben in 1.1.5. Anlass: WoltLab Suite Blog 6.2.10 und Teaser Slideshow Pro 6.2.2
(Darkwood.Design) sind neu auf Test- und Zielseite.

- **Blog, Artikelseite:** stand als einzige Inhaltsseite auf dunklem Grund, weil der Stil nur `.entry.article` kannte. Jetzt
  Pergamentblatt wie Core-Artikel (Zitat, Tabelle, Code, unterstrichene Links). Alle übrigen Blogseiten passten ohne Änderung:
  Blog- und Artikellisten, Karten, Seitenleisten-Boxen, Formulare, Zuschneide-Dialog.
- **Leere Kartenlisten** (Blog, Artikel): kein leerer Pergamentstreifen mehr über „Es wurden keine Einträge gefunden“.
- **Navigation:** Durch den Menüpunkt „Blog“ erschien der Scrollpfeil des Core (angemeldet bei 1280 px: 68 px zu wenig, Gäste bei
  1440 px: 21 px). Suchfeld dort 250 statt 320 px; angemeldet ab 1366 px und für alle ab 1600 px unverändert.
- **Teaser-Slideshow** (`_slideshow.scss`, Box mit CSS-Klasse `loSlideshow`, Layout „Pro“): Das Plugin legt Titel, Text und Knopf auf das
  Bild; unsere Teaserbilder tragen den Titel schon als Schrift. Jetzt Bild vollständig (3 : 1), darunter Titel in Cinzel, Text und
  Primärknopf auf Pergament; ganzer Slide anklickbar; Auswahlbalken mit 24 px Klickhöhe. Bei reduzierter Bewegung stehen alle
  Slides nebeneinander, weil das Plugin sonst trotzdem weiterschaltet.
- **Geprüft** (Testinstanz, nur lesend, kompiliertes CSS im Browser eingespielt; Chromium): `check-slideshow-blog.cjs`, 12 Breiten von 320
  bis 1920 px, 387 Prüfungen, 0 Fehler. 215 Kontrastpaare, 0 Fehler.
- **Grenzen:** Gästen fehlen bei 1366 px weiterhin 25 px und bei 1280 px 111 px (Scrollpfeil). Safari/WebKit und Firefox nicht geprüft.
  Nicht per Stil lösbar, Sache des Plugins: Auswahlbalken ohne Beschriftung für Screenreader, kein Pausenknopf, Slide-Titel als `h1`.
  Blog-Kommentare und ein selbst hochgeladenes Titelbild waren im Testinhalt nicht vorhanden.
- **Zielseite (2026-12-27, Freigabe „Ja“):** ab 14:30:52 UTC Paket 9: 1.1.3 → 1.1.4, Archiv aus `releases/style/1.1.4/`, Konto `lao_bot`,
  `LO_POST_GAP_MS=20000`: `step=success`, 0 Seitenfehler; danach das Slideshow-Paket 0.1.0 (`docs/slideshow-package.md`). Nachkontrolle, nach
  der Anmeldung nur GET: `check-slideshow-blog.cjs` 458 Prüfungen, 0 Fehler (ohne Blog-Artikel, dort gibt es noch keinen); 16 Seiten bei 390
  und 1440 px als Gast und als `lao_bot`, 64 Ansichten HTTP 200, kein Querscrollen, 0 Skriptfehler.
- **Update-Weg:** aus `1.*` und `0.*` (unverändert).

| Datei | Größe | SHA-256 |
|---|---|---|
| `de.pf90.lootandorder.style_v1.1.4.tar.gz` (Paket, empfohlen) | 2 162 292 Byte | `8cf727bcbe430c45326a9a9419bf92bea38f9c1f71781046c49f073742b3a06b` |
| `de.pf90.lootandorder.style_v1.1.4_import.tgz` (nur Stil, ohne Cinzel) | 2 110 251 Byte | `d648ea5ee4b8e184cc1072f9aa8f7c4386e9d705256e7c8ad83c2be8b8e3d612` |

## 1.1.3 (2026-12-27) – Level als Siegel am Avatar, Abstand der Ungelesen-Kante

Stand: gebaut, geprüft und am 2026-12-27 auf der Testinstanz installiert (Paket 14, 1.1.2 → 1.1.3, Freigabe „Ja“); vom Inhaber
auf dem iPhone abgenommen („Ja, passt“). Anlass: Rückmeldung vom 2026-12-27 mit zwei iPhone-Aufnahmen; Variante A von
drei Vorschlägen freigegeben („A“).

- **Beitrag, Level und Name** (Gamification-Paket): Die dunkle Leiste entfällt im Beitragsblatt. Der Name steht in Tinte auf dem
  Pergament (9,09 : 1), das Level als Siegel unten rechts am Avatar: Ziffer Gold auf Obsidian (≥ 11,17 : 1), Ring in der
  bisherigen Stufenfarbe. Der Beitragskopf wird auf dem Handy 12 px niedriger (81 → 69 px). Ohne Avatar steht das Level als Plakette vor
  dem Namen; im Druck umrandet vor dem Namen. Außerhalb des Beitragsblatts bleibt die Leiste.
- **Themenliste ≤ 768 px:** Die rote Kante ungelesener Themen überlappte den Avatar um 4 px; jetzt 8 px Abstand (angepinnt und
  ungelesen: 4 px). Alle Zeilen rücken 8 px ein, gelesene und ungelesene Titel bleiben in einer Flucht. Ab 769 px unverändert.
- **Schnellantwort ≤ 768 px:** Der Name lag auf dem Avatar, weil das Gamification-Paket den Abstand auf 0 setzt; ebenso bei Beiträgen
  ohne Titel und Trophäe. Jetzt wieder 58 px wie im Core, mittig neben dem Avatar.
- **Geprüft** (Testinstanz, nur lesend, kompiliertes CSS im Browser eingespielt; Chromium): 48 Prüfungen bei 320, 390, 768, 769, 1024,
  1025, 1440 und 1920 px, 0 Fehler. Je Breite 20 Beitragsköpfe (alle 15 Stufen, Level 150, langer Name, ohne Avatar, ohne Titel): nichts
  überlappt, kein Querscrollen. Sichtprüfung: Tastaturfokus, Kontrastmodus, Systemfarben, PDF in A4. 213 Kontrastpaare, 0 Fehler.
- **Installation:** 12:21:45–12:23:56 UTC mit `install-package.cjs` als `claude_test`, `LO_POST_GAP_MS=20000`: `step=success`, 0
  Seitenfehler. Dieselben 48 Prüfungen danach gegen das ausgelieferte CSS: 0 Fehler.
- **Grenze:** Safari/WebKit nicht automatisch geprüft, nur Sichtprüfung durch den Inhaber. Forum und Gamification-Paket gibt es auf der lokalen Instanz nicht; dafür kein
  dauerhafter Test. „Ungelesen“, „angepinnt“ und die Level wurden für die Prüfung im Browser gesetzt.
- **Zielseite (2026-12-27, Freigabe „Ja“):** 12:40:05–12:42:04 UTC Paket 9: 1.1.2 → 1.1.3, Archiv aus `releases/style/1.1.3/`, Konto
  `lao_bot`, `LO_POST_GAP_MS=20000`: `step=success`, 0 Seitenfehler. Nachkontrolle, nach der Anmeldung nur GET: Start, Themenliste und
  Thema bei 390, 768 und 1440 px als Gast und als `lao_bot`, 18 Ansichten HTTP 200, kein Querscrollen, 0 Skriptfehler, Siegel am Avatar.
  390 px: Kante–Avatar 8 px, bei zwei Kanten 4 px („ungelesen“ im Browser gesetzt); Schnellantwort: Name 10 px neben dem Avatar.
- **Update-Weg:** aus `1.*` und `0.*` (unverändert).

| Datei | Größe | SHA-256 |
|---|---|---|
| `de.pf90.lootandorder.style_v1.1.3.tar.gz` (Paket, empfohlen) | 2 160 730 Byte | `69a5e0e0ec3a322a1bc049c7ffd20f431e3afb247f3ec74b4699668c6ab6c5f1` |
| `de.pf90.lootandorder.style_v1.1.3_import.tgz` (nur Stil, ohne Cinzel) | 2 108 654 Byte | `092e511ad12134eed4fbc9b4712cc2ab15940cf61eead95a040f5299ca661f1d` |

## 1.1.2 (2026-12-26) – Druck und Kontrastmodus auf allen Seitentypen

Stand: lokal gebaut und geprüft. Anlass: Nachkontrolle von 1.1.1 auf der Testinstanz, danach systematische Suche über 24 Seitentypen
(Startseite, Mitglieder, Team, Profil, Artikel, Forum, Themen, Kalender, Termin, Konversationen und die Seiten der Pakete). Auf der
Testinstanz installiert (2026-12-26 17:58:04–18:00:16 UTC, Freigabe „Ja“, `step=success`, 6 POST, alle 200). Abgenommen am 2026-12-26 („Ja“) und
veröffentlicht am selben Tag (PR #72, Release-Commit `5f78ead`, Tag `style-v1.1.2`); ersetzt 1.1.1.

- **Benutzerkarten** (Mitglieder, Team): „Letzte Aktivität“ und „Aufenthaltsort“ brechen im Druck um statt nach einer Zeile zu enden.
- **Forenliste:** Name des letzten Autors und Datum stehen im Druck vollständig da; vorher fehlte der Name, das Datum ragte über den Rand.
- **Kalender, Monatsansicht:** Terminnamen vollständig, Wochentage ohne Umbruch im Wort.
- **Metallrahmen** von Forum, Themenliste und Artikelliste: 1 px statt 12 px Vollton, im Druck und im Kontrastmodus.
- **Ergebnis:** Seitentypen mit Befund im Druck 7 von 24 → 0, dicke Rahmen im Kontrastmodus 4 → 0. Gemessen auf der Testinstanz, nur
  lesend: vor der Installation mit im Browser eingespielten Regeln, danach mit dem installierten Stil (gleiches Ergebnis; Fehlerprotokoll
  leer, 0 Skriptfehler, Karten bei 390 px unverändert). Avatarringe (5 px) sind gewollt.
- **Grenze:** Forum und Kalender gibt es auf der lokalen Instanz nicht; dafür kein dauerhafter Test. Benutzerkarten und Artikelliste
  prüft `tests/style/media-local.cjs` (40 Prüfungen).
- **Update-Weg:** aus `1.*` und `0.*` (unverändert).

| Datei | Größe | SHA-256 |
|---|---|---|
| `de.pf90.lootandorder.style_v1.1.2.tar.gz` (Paket, empfohlen) | 2 159 226 Byte | `f34f920c8b2d8388a887352208a6b26a9b46fd857eae81677f967bad6e4a264f` |
| `de.pf90.lootandorder.style_v1.1.2_import.tgz` (nur Stil, ohne Cinzel) | 2 107 131 Byte | `ad5f68e1f4ff7e6de269dc5bf3a0eb6a0c57ffbd962cb2ef36fb6835b5f18e70` |

## 1.1.1 (2026-12-26) – Artikelkarten und rechte Rahmenlinie im Druck

Stand: lokal gebaut und geprüft. Anlass: Nachkontrolle von 1.1.0 auf der Testinstanz. Dort installiert (2026-12-26 17:28:52–17:31:04
UTC, Freigabe „Ja“, `step=success`, 6 POST, alle 200). Nicht veröffentlicht, ersetzt durch 1.1.2. Ersetzt 1.1.0 (gleicher Inhalt plus zwei Korrekturen).

- **Artikelkarten im Druck** (Startseite, Artikelliste): Der Core schreibt im Druck das volle Datum aus, die Fußzeile der Karte ist
  aber einzeilig. Das Datum lief unter das Kommentarsymbol und war 37 px abgeschnitten. Jetzt bricht es um; die Bedienknöpfe der
  Karten entfallen auf Papier. Geändert nur im `@media print`-Block von `src/scss/_media.scss`.
- **Rechte Rahmenlinie im Druck:** Boxen schlossen bündig mit der Blattkante ab und verloren dort ihre 1 px breite Linie, weil die
  Blattbreite kein ganzer Pixelwert ist. Jetzt 2 px Abstand an beiden Seiten. Geprüft an echten PDFs: sechs Seiten, je A4 mit 10 und
  12,7 mm Rand und Letter; die rechte Linie ist überall so lang wie die linke (Abweichung höchstens 4 von 158–1415 Pixeln).
- **Warum lokal nicht aufgefallen:** Die lokale Instanz hatte keine Artikel, und gezählt wurden nur Elemente jenseits der Kante. Neu:
  `scripts/testenv/seed-articles.php` und elf Prüfungen mehr in `tests/style/media-local.cjs` (37/37). Mit 1.1.0 schlägt die Prüfung
  der Rahmenlinie auf allen sechs Seiten fehl, die der Artikelkarten ebenfalls.
- **Update-Weg:** aus `1.*` und `0.*` (unverändert).

| Datei | Größe | SHA-256 |
|---|---|---|
| `de.pf90.lootandorder.style_v1.1.1.tar.gz` (Paket, empfohlen) | 2 158 837 Byte | `6a0b20535938d4298a77312e7fec8333f57a2b0b10ec5111fb4d91879295ae82` |
| `de.pf90.lootandorder.style_v1.1.1_import.tgz` (nur Stil, ohne Cinzel) | 2 106 784 Byte | `fae36c4855138dba4ce488a4b284cb3ef1bb793f6a9a8b3f04c21e0864eba0c9` |

## 1.1.0 (2026-12-26) – Karten auf dem Handy, Druck, Kontrastmodus, reduzierte Bewegung

Stand: lokal gebaut und geprüft (Etappe 8, Befunde S1, K24, K25, K26; Freigabe des Inhabers 2026-12-26: „Wenn Installation
erfolgreich, Etappe 8 freigegeben“; Entwurf der Karten freigegeben am selben Tag mit „Ja“). Auf der Testinstanz
installiert (2026-12-26, Freigabe „Ja“; Abschnitt „Etappe 8 auf der Testinstanz“). Nicht veröffentlicht, ersetzt durch 1.1.1.

- **Neu:** `src/scss/_cards.scss` und `src/scss/_media.scss`, die letzten beiden Partials. Alle neuen Regeln stehen in Media-Blöcken.
- **Tabellen als Karten bis 768 px:** gilt nur für Tabellen, deren Spalten ein Paket dafür kennzeichnet (Roster ab 0.24.0,
  Bewerbungen ab 0.6.0). Die Spaltenköpfe werden zur Sortierleiste, leere Felder entfallen, die Seitenauswahl steht unter der Liste.
  Ohne die neuen Pakete bleibt die bisherige Tabelle; Browser ohne `:has()` behalten sie ebenfalls.
- **Druck:** Mindestbreite 1000 px des Core aufgehoben (A4 mit 10 mm Rand: 718 px), Rahmenbilder entfernt, Boxrahmen 1 px, Tabellen
  brechen zwischen Wörtern um, Filterleiste und Seitenauswahl entfallen.
- **Kontrastmodus** (`forced-colors`): keine Hintergrund- und Rahmenbilder, Rahmen 1 px, Schaltflächen mit Kontur, aktiver Reiter
  markiert. Das Kopflogo auf dem Handy und die Titelbilder der Profile bleiben.
- **Erhöhter Kontrast** (`prefers-contrast: more`): nur Hintergrundbilder weg. Rahmenbilder bleiben, sie liefern die Fläche der
  Schaltflächen.
- **Reduzierte Bewegung** (`prefers-reduced-motion`): Übergänge und Animationen enden nach 0,01 ms.
- **Update-Weg:** aus `1.*` und `0.*` (unverändert).

| Datei | Größe | SHA-256 |
|---|---|---|
| `de.pf90.lootandorder.style_v1.1.0.tar.gz` (Paket, empfohlen) | 2 158 683 Byte | `ae07b1ced3844481bdd4f21ccbf93d3afbb4d28db9dd6b0511b1d5cdaee34f46` |
| `de.pf90.lootandorder.style_v1.1.0_import.tgz` (nur Stil, ohne Cinzel) | 2 106 631 Byte | `8d9d1080183133c3be5fd85570b5af6cc68a7991a121ee3e13dd395963de6b34` |

Getestet (2026-12-26, lokal, Update 1.0.6 → 1.1.0):

- **Normale Ansicht unverändert:** Das Kompilat 1.1.0 beginnt zeichengleich mit dem Kompilat aus `main` (103 522 Zeichen, bis auf die
  Versionsangabe), danach folgen nur die neuen Media-Blöcke. Kontrastpaare 211/0.
- **Messung vorher → nachher:**

  | Prüfung | 1.0.6 | 1.1.0 |
  |---|---|---|
  | Druck, 5 Seiten: Elemente rechts außerhalb | 50–393 je Seite | 0 |
  | Kontrastmodus, 14 Seiten: Schmuck- und Rahmenbilder | 9–39 je Seite | 0 |
  | Handy, 390 px: Spalten rechts außerhalb (Rezepte, Roster, Berufe, Bewerbungen) | 4, 5, 2, 4 | 0 |
  | Reduzierte Bewegung, 14 Seiten: bewegte Elemente | 3–15 je Seite | 0 |

- **Dauerhafter Test:** `tests/style/media-local.cjs` (26/26), Gruppe `style-media` in `scripts/ci/integration-test.sh`. Gegenprobe
  mit Stil 1.0.6: 23 von 26 Prüfungen schlagen fehl.
- **Karten:** `tests/style/cards-local.cjs` (42/42), Gruppe `style-cards`: vier Tabellen bei 320, 390, 768 und 769 px, Sortieren mit
  Finger und Tastatur, Filter ohne Treffer, Blättern, Englisch; die Tabelle am PC ist mit und ohne die neuen Markierungen
  deckungsgleich.
- **Offen:**
  - Der Schneefall des Winter-Pakets bleibt im Kontrastmodus sichtbar (nur im Kopfbereich, abschaltbar).
  - Echter Windows-Kontrastmodus und echter Drucker nicht geprüft (Chromium-Nachbildung, PDF).

### Etappe 8 auf der Zielseite (2026-12-26, UTC)

Freigabe des Inhabers: „Ja“ auf die Frage nach Stil 1.1.2, Roster 0.25.0 und Bewerbungen 0.6.0 auf der Zielseite. Konto `lao_bot`,
`LO_POST_GAP_MS=20000`, Archive aus `releases/` (Release-Commit `5f78ead`), SHA-256 = abgenommene Archive.

| Zeit | Schritt | Ergebnis |
|---|---|---|
| 19:02:57–19:05:07 | Update Paket 9: Stil 1.0.6 → 1.1.2 | `step=success`, alle POST 200, keine Seitenfehler |
| 19:05:27–19:07:39 | Update Paket 13: Roster 0.23.0 → 0.25.0 | wie oben |
| 19:07:59–19:10:10 | Update Paket 14: Bewerbungen 0.5.0 → 0.6.0 | wie oben |
| 19:10:40 | Nachkontrolle, nach der Anmeldung nur GET | 8 Ansichten bei 390 und 1440 px HTTP 200, keine Überbreite, Karten bei 390 px, 0 Skriptfehler; 4 Seiten im Druck ohne Überstand; 0 Rahmenbilder im Kontrastmodus |
| 19:11:37 | Berufs-Symbole | Berufe 29, erste Rezeptseite 50, 0 Platzhalter (während der ersten Kontrolle noch Platzhalter) |

Protokoll: nur der bekannte Eintrag vom 24.12. (`LOOTANDORDER_WINTER_ENABLE`), kein neuer. Nicht zu prüfen: Karten der Bewerbungen
(keine Bewerbung vorhanden) und die Hervorhebung der Höchststufe (höchster Charakter Stufe 53).

### Etappe 8 auf der Testinstanz (2026-12-26, UTC)

| Zeit | Schritt | Ergebnis |
|---|---|---|
| 16:49:27–16:51:37 | Stil 1.0.6 → 1.1.0 | `step=success`, keine Seitenfehler |
| 16:51:57–16:54:08 | Roster 0.23.0 → 0.24.0 | `step=success`, keine Seitenfehler |
| 16:54:28–16:56:38 | Bewerbungen 0.5.0 → 0.6.0 | `step=success`, keine Seitenfehler |
| 16:57 | Nachkontrolle, nach der Anmeldung nur GET | siehe unten |

- 18 POST, alle 200; Abstand 20 s. Kein Eintrag im Fehlerprotokoll, 0 Skriptfehler.
- Handy, 390 px: Rezepte, Roster, Berufe und Bewerbungen als Karten, Elemente rechts außerhalb 719, 77, 235 und 19 → 0.
- PC, 1440 px: Startseite und die vier Tabellen ohne Überbreite.
- Kontrastmodus, Startseite: Rahmenbilder 32 → 0.
- Druck: Roster, Rezepte, Mitglieder und Charakter 84, 466, 138 und 131 → 0; gekürzte Gegenstandsnamen 6 → 0. **Startseite 183 → 4:**
  Datum der Artikelkarten abgeschnitten. Außerdem fehlte im PDF die rechte Rahmenlinie der Boxen. Beides behoben in 1.1.1.

## 1.0.6 (2026-12-15) – Plaketten auf Kartenbildern

Stand: lokal gebaut und geprüft (Auftrag 2026-12-15: Frage „Soll ich für Befund 1 den Stil 1.0.6 zunächst nur
lokal bauen und testen?“, Antwort „Ja und ja“). Vorschau ohne Installation auf der Testinstanz (Freigabe „Ja“ auf die
Frage nach einer nur lesenden Prüfung als `claude_test`). Veröffentlicht nach Merge (PR #47, Release-Lauf 49471091614,
Tag `style-v1.0.6`). Testinstanz: installiert und geprüft (2026-12-15, 1.0.5 → 1.0.6, Freigabe „Ja“ auf die Frage
„Soll ich Stil 1.0.6 aus dem veröffentlichten Paket auf der Testinstanz installieren (Update von 1.0.5) und die
Kartenseiten dort danach noch einmal prüfen?“). Zielseite: installiert und geprüft (2026-12-15, 1.0.5 → 1.0.6, Auftrag
„Ja auf der Zielseite installieren und prüfen“; Protokoll in `docs/guild-forum-structure.md`).

- **Plaketten auf dem Kartenbild** (Befund 1 der Kategorieprüfung, `content/articles/raids/README.md`): Core legt
  „Neu“ (angemeldete Benutzer, ungelesen), „Nicht veröffentlicht“ und „Gelöscht“ auf das Teaserbild. Auf Pergament
  ist „Neu“ dunkel (`#1E0E0A`, Schrift `#DEBE90`) und hob sich von dunklen Bildern nicht ab.
  - Neu: Ring 2 px in der Schriftfarbe der Plakette (`--color`), außen 1 px `$lo-parchment-ink`; Abstand zwischen
    gestapelten Plaketten 9 statt 3 px (`src/scss/_articles.scss`).
  - Begründung: Gegen jede Bildfarbe ist von hellem Ring und dunklem Rand mindestens einer um die Wurzel aus ihrem
    Verhältnis abgesetzt.
    - Pergament: √10,58 = 3,25 : 1.
    - Grün: √17,97 = 4,24 : 1.
    - Rot: √16,68 = 4,08 : 1.
    - Drei neue Paare mit Soll 9 : 1 in `scripts/check-contrast.py`.
- **Nicht betroffen:** Plaketten außerhalb von `.entryCardList__item__badges`, Kartentitel, Bilder, alles andere.
- **Update-Weg:** aus `1.*` und `0.*` (unverändert).

| Datei | Größe | SHA-256 |
|---|---|---|
| `de.pf90.lootandorder.style_v1.0.6.tar.gz` (Paket, empfohlen) | 2 155 743 Byte | `03a04dae7501724647826ec598d1ae52c3e08b0fed31024f6c412236c152f4ee` |
| `de.pf90.lootandorder.style_v1.0.6_import.tgz` (nur Stil, ohne Cinzel) | 2 103 710 Byte | `723d543811c62b9146249d2213c518cf463d8342e42882d43280bfdeae616020` |

Getestet (2026-12-15, lokal gebaut):

- **Build:** zweimal byte-gleich; XSD 6.2.9 gültig; SCSS-Testkompilat mit scssphp 2.1.0 des Core; Kontrastpaare
  211/0; `lint.sh` ok.
- **Release-Regeln:** `releases.sh check` mit allen sechs Builds: Stil 1.0.6 neu, übrige Pakete „build identical“.
- **Unterschied zum Kompilat 1.0.5:**
  - Das Kompilat 1.0.5 wurde aus Tag `style-v1.0.5` neu gebaut; das Paket ist byte-gleich mit dem veröffentlichten
    (`b3c862c8…`).
  - Es unterscheidet sich vom Kompilat 1.0.6 nur durch die Versionsangabe an der Schrift-URL (2 Zeilen) und die neue
    Regel (8 Zeilen).
- **Lokale Nachbildung der Karte** (ohne Zugriff auf eine Instanz):
  - Aufbau:
    - Core-Regeln aus `entryCardList.scss` und `ui/badge.scss` nachgebaut.
    - Die neue Regel kommt unverändert aus dem Kompilat.
    - Bilder: die drei Raid-Teaser in Größe medium (560 × 187).
    - Kartenbreiten 288/313/340/399/454/477 × 150 px.
    - Plaketten „Neu“ und „Nicht veröffentlicht“.
  - Ringfarben am Pixel nachgeprüft.
  - Gemessen wurde jedes Randpixel der Plakette gegen das Bildpixel daneben.

  | Plakette | 1.0.5: Randpixel < 3 : 1 | 1.0.5: Minimum | 1.0.6: Randpixel < 3 : 1 | 1.0.6: Minimum |
  |---|---|---|---|---|
  | „Neu“ | 55,7–96,5 % | 1,00 : 1 | 0 % | 3,25 : 1 |
  | „Nicht veröffentlicht“ | 59,5–77,8 % | 1,00 : 1 | 0 % | 4,24 : 1 |

- **Vorschau ohne Installation auf der Testinstanz** (2026-12-15 05:21–05:23 UTC):
  - Ablauf:
    - Angemeldet als `claude_test`; Anmeldung als einziger POST, 2 × `background-queue-perform` gesperrt.
    - Kompilat 1.0.6 (`build/stage/individual.css`) im Browser über Stil 1.0.5 eingefügt.
    - Kategorie 6, Artikelliste und Dashboard bei 1920/1440/1280/1024/768/390/360 px.
    - Keine Artikelseite aufgerufen, damit der Gelesen-Status unverändert bleibt.
  - Echte Plaketten:
    - `claude_test` hat die Artikel schon gelesen und sieht kein „Neu“.
    - Deshalb wurde in jede Karte das Core-Markup `<div class="entryCardList__item__badges"><span class="badge">Neu</span></div>`
      nur im Browser eingesetzt. Seitenaufbau, Bilder und Stil-CSS sind echt.
  - Berechnete Stile aller Elemente vorher/nachher: In allen 21 Aufrufen ändern sich nur die Plaketten und ihr Behälter
    (je 3 bzw. 4 Karten). Kein seitliches Scrollen, keine Skript- oder HTTP-Fehler.
  - Randpixel gegen das Bild (70 Kartenbilder, 288–477 px breit; Ringfarben am Pixel nachgeprüft):

    | Seite | 1.0.5: < 3 : 1 | 1.0.5: Minimum | 1.0.6: < 3 : 1 | 1.0.6: Minimum |
    |---|---|---|---|---|
    | Kategorie 6 | 65,0 % | 1,00 : 1 | 0 % | 3,25 : 1 |
    | Artikelliste | 69,4 % | 1,00 : 1 | 0 % | 3,26 : 1 |
    | Dashboard | 76,0 % | 1,00 : 1 | 0 % | 3,26 : 1 |

  - Erster Durchlauf (05:18–05:20): Bei 390/360 px lag die feste Kopfleiste über der ersten Karte der Aufnahme. Das war
    ein Fehler der Messmethode. Wiederholt mit mittig gescrollten Karten.
  - „Nicht veröffentlicht“ und „Gelöscht“ kamen auf der Testinstanz nicht vor; geprüft nur in der lokalen
    Nachbildung.
- **Installation auf der Testinstanz (2026-12-15 05:30–05:33 UTC):**
  - Archiv aus `releases/style/1.0.6/` (SHA-256 `03a04dae…`, gleich dem lokal geprüften Build).
  - `install-package.cjs` mit Konto `claude_test` und `LO_POST_GAP_MS=20000`: Paket 14 von 1.0.5 auf 1.0.6.
  - 7 POST: Anmeldung und 5 Installationsschritte HTTP 200; das Hochladen protokolliert keinen Status, der nächste
    Schritt lief. `step=success`, keine WAF-403, keine Seitenfehler.
  - Ausgeliefertes `style-4.css?m=1797312801` enthält
    `.entryCardList__item__badges{gap:9px}` und
    `.entryCardList__item__badges>.badge{box-shadow:0 0 0 2px var(--color),0 0 0 3px #1e0e0a}`.
  - Cinzel `?v=1.0.6`: HTTP 200 `font/woff2`.
- **Prüfung nach der Installation:**
  - Kartenseiten als `claude_test` (05:34–05:36):
    - Ablauf wie in der Vorschau: nur Login-POST; Kategorie 6, Artikelliste und Dashboard × 7 Breiten; synthetische
      Plakette „Neu“ im Core-Markup.
    - Ohne eingefügtes CSS: berechneter Ring `rgb(222,190,144) 0 0 0 2px, rgb(30,14,10) 0 0 0 3px`.
    - 70 Kartenbilder, 0 % der Randpixel unter 3 : 1, Minimum 3,25 : 1; gleich der Vorschau.
    - Kein seitliches Scrollen, keine Fehler.
    - Ein erster Aufruf um 05:33 brach vor der Messung ab: Das Skript lehnte leeres CSS ab. Er bestand nur aus der
      Anmeldung, ohne weiteren POST.
  - QS als Gast mit `check-frontend.cjs` (05:36–05:40, jeder POST gesperrt):
    - 16 Seiten × 1920/1440/1024/768/390 px = 80 Läufe. Seiten: die 12 Seiten der QS zu 1.0.5, dazu Kategorie 6 und
      Artikel 3–5.
    - 73 Läufe ohne Befund.
    - Die 7 Befunde lauten alle „Failed to load resource: net::ERR_FAILED“. Sie entsprechen den 7 gesperrten
      `POST /index.php` in Reihenfolge und Seite.
    - Kein seitliches Scrollen, Cinzel überall geladen.
- **Installation auf der Zielseite (2026-12-15 06:01–06:03 UTC):**
  - Archiv aus `releases/style/1.0.6/` (SHA-256 `03a04dae…`).
  - `install-package.cjs` mit Konto `lao_bot` und `LO_POST_GAP_MS=20000`: Paket 9 von 1.0.5 auf 1.0.6,
    `step=success`, keine Seitenfehler.
  - Ausgeliefertes `style-2.css?m=1797314605` enthält die neue Regel; Cinzel `?v=1.0.6` HTTP 200 `font/woff2`.
  - Kartenseiten als Gast mit eingesetzter Plakette: 70 Kartenbilder, 0 % der Randpixel unter 3 : 1,
    Minimum 3,25 : 1.
  - QS als Gast (jeder POST gesperrt): 17 Seiten × 5 Breiten = 85 Läufe, 69 ohne Befund. Die 16 Befunde
    „net::ERR_FAILED“ entsprechen den 16 gesperrten POSTs, gleiche Seite und Reihenfolge.
  - Kein seitliches Scrollen, keine Skriptfehler.

## 1.0.5 (2026-12-14) – Tabellenkopf im Artikel

Stand: nur lokal gebaut und geprüft (Auftrag 2026-12-14: Frage „Soll ich den Stil so anpassen, dass Tabellenköpfe in
Artikeln wie in Beiträgen aussehen (dunkler Kopf, helle Schrift), und das zunächst nur lokal bauen und testen?“,
Antwort „Ja“). Testinstanz: installiert und geprüft (2026-12-14, 1.0.4 → 1.0.5, Freigabe „Ja“ auf die Frage „Soll ich
Stil 1.0.5 aus dem CI-Paket auf der Testinstanz woltlab.pf90.de installieren (Update von 1.0.4) und die Artikel dort
danach noch einmal prüfen?“). Zielseite: installiert und geprüft (2026-12-14, 1.0.4 → 1.0.5, Auftrag „Stil 1.0.5 auf
der Zielseite installieren“; Protokoll in `docs/guild-forum-structure.md`).

- **Tabellenkopf im Artikel:** `th` in `.htmlContent` des Artikelblatts mit Stahl-Hintergrund und Pergament-Schrift wie
  im Forenbeitrag (`src/scss/_articles.scss`, Werte aus `_messages.scss`). Vorher galt `--wcfTabularBoxHeadline`
  (Gold für dunkle Container): auf dem Blatt 1,2 : 1 (gemessen auf der Testinstanz an den Raid-Guides, Artikel 3–5).
  Neu 8,70 : 1 (`$lo-parchment` auf `$lo-steel`, neues Paar „Artikel: Tabellenkopf“ in `scripts/check-contrast.py`).
- **Nicht betroffen:** Tabellen in Beiträgen, Boxen und im ACP; Zeilen, Linien und Zebra im Artikel unverändert.
- **Update-Weg:** aus `1.*` und `0.*` (unverändert).

| Datei | Größe | SHA-256 |
|---|---|---|
| `de.pf90.lootandorder.style_v1.0.5.tar.gz` (Paket, empfohlen) | 2 155 316 Byte | `b3c862c82bea4265e349a6b9ec7972d1f9f6fdc32597b84092d67d5cbbbb4ea7` |
| `de.pf90.lootandorder.style_v1.0.5_import.tgz` (nur Stil, ohne Cinzel) | 2 103 295 Byte | `4843c3c15970b1abbc98d53e3ff65c0d4dd81780e0c33b6cc670ad1eeb5ca1dc` |

Getestet (2026-12-14, lokal gebaut):

- **Build:** zweimal byte-gleich; XSD 6.2.9 gültig; SCSS-Testkompilat mit scssphp 2.1.0 des Core; Kontrastpaare 208/0;
  `lint.sh` ok.
- **Release-Regeln:** `releases.sh check` mit allen sechs Builds: Stil 1.0.5 neu, übrige Pakete „build identical“.
- **Unterschied zum Kompilat 1.0.4:** Das Kompilat 1.0.4 wurde aus Tag `style-v1.0.4` neu gebaut und ist byte-gleich
  mit dem veröffentlichten Paket. Es unterscheidet sich vom Kompilat 1.0.5 nur durch die neue Regel (4 Zeilen).
- **Vorschau ohne Installation auf der Testinstanz:**
  - Ablauf: nur lesend (jede POST-Anfrage außer der Anmeldung blockiert), Kompilat im Browser eingefügt; berechnete
    Stile aller Elemente vorher und nachher verglichen; 1440 px und iPhone 13.
  - Artikel 3/4/5: geändert nur 9/39/57 `th`, Kopf `rgb(216,188,148)` auf `rgb(36,34,34)` = 8,70 : 1.
  - Artikel 2, Dashboard, Artikelliste, Forum, Thema 7, Kalender: keine Änderung.
  - Ausnahme Thema 7 auf dem iPhone: 15 Elemente weichen ab, genauso beim Einfügen des Kompilats 1.0.4. Das ist ein
    Effekt der Methode (Stil-CSS doppelt eingefügt), nicht von 1.0.5.
  - Kein seitliches Scrollen, keine Skript- oder HTTP-Fehler.
- **Installation auf der Testinstanz (2026-12-14 20:33–20:35 UTC):**
  - Paket aus dem CI-Artefakt `pakete-164bd30…` (Lauf 49385010746); SHA-256 `b3c862c8…` gleich dem lokalen Build.
  - `install-package.cjs` mit Konto `claude_test` und `LO_POST_GAP_MS=20000`: Paket 14 von 1.0.4 auf 1.0.5, alle POST
    HTTP 200, `step=success`, keine WAF-403, keine Seitenfehler.
  - Ausgeliefertes `style-4.css?m=1797280548` enthält die Regel
    `.content>.section.entry.article .htmlContent table th,…{background-color:#242222;color:#d8bc94}`.
- **Prüfung nach der Installation:**
  - Raid-Guides (Artikel 3–5, nicht veröffentlicht, als `claude_test`), 1440 px und iPhone 13: Tabellenkopf
    `rgb(216,188,148)` auf `rgb(36,34,34)`, alle Bilder geladen mit Lightbox, kein seitliches Scrollen, keine Fehler.
  - QS als Gast mit `check-frontend.cjs`: 12 Seiten (Dashboard, Artikelliste, Artikel 2, Forum, Forum 15, Mitglieder,
    Gilden-Roster, Kalender, Trophäen, Anmeldung, Kategorie „Hilfe“, Thema 7) × 1920/1440/1024/768/390 px = 60 Läufe,
    0 Befunde (keine Skript- oder HTTP-Fehler, kein seitliches Scrollen, Cinzel geladen).
- **Installation auf der Zielseite (2026-12-14 21:04–21:07 UTC):**
  - Archiv aus `releases/style/1.0.5/` (SHA-256 `b3c862c8…`, gleich dem getesteten).
  - `install-package.cjs` mit Konto `lao_bot` und `LO_POST_GAP_MS=20000`: Paket 9 von 1.0.4 auf 1.0.5, alle POST
    HTTP 200, `step=success`, keine Seitenfehler.
  - Ausgeliefertes `style-2.css?m=1797282415` enthält die neue Regel; Cinzel `?v=1.0.5` HTTP 200 `font/woff2`.
  - QS als Gast, nur lesend (jeder POST gesperrt): 13 Seiten × 5 Breiten = 65 Läufe, 56 ohne Befund. Die 9 Befunde
    lauten alle „Failed to load resource: net::ERR_FAILED“ und stammen von den 9 gesperrten POSTs. Gegenprobe mit den
    betroffenen Seiten: 6 Befunde = 6 gesperrte POSTs, gleiche Seite und Reihenfolge (5 × Core-Abfrage „neue
    Beiträge“ in Thema 2, 1 × Hintergrund-Warteschlange). Kein seitliches Scrollen, keine Skriptfehler.
- **Nicht getestet:** lokale Installation (keine lokale Instanz in dieser Sitzung). Tabelle im Artikel als Gast: auf
  der Testinstanz sind die Raid-Guides nicht veröffentlicht; auf der Zielseite gibt es nur Artikel 1 ohne Tabelle,
  die Regel ist dort also noch an keinem Inhalt sichtbar.

## 1.0.4 (2026-12-14) – Artikel auf Pergament

Stand: gebaut und auf der Testinstanz installiert und geprüft (2026-12-14, 1.0.3 → 1.0.4, Auftrag „Die Übersicht der
Artikel und der Artikel selbst haben nicht den Pergament Hintergrund … Anpassung erforderlich.“); Zielseite:
Projektverantwortlicher.

| Datei | Größe | SHA-256 |
|---|---|---|
| `de.pf90.lootandorder.style_v1.0.4.tar.gz` (Paket, empfohlen) | 2 155 242 Byte | `6ce3392f6df8736b864580d4602ab4878645a6c5440cc2cc8155d1c5da075a68` |
| `de.pf90.lootandorder.style_v1.0.4_import.tgz` (nur Stil, ohne Cinzel) | 2 103 223 Byte | `9ecfdac24baf878885f70477b1e25ff90a1b98b2c5783bbb1a4de04f2725354e` |

- **Artikelliste wie die Themenliste:** Auf `article-list` und `category-article-list` stand die Kartenliste
  (`.content > .section.entryCardList__container`) auf der dunklen Core-Karte. Neu (`src/scss/_articles.scss`, in
  `order.txt` nach `_messages.scss`): Metallrahmen (`lo-frame-panel`, ≤ 768 px 8 px) auf Obsidian, Kopf mit
  Bearbeiten/Sortierung/Filter als Stahlleiste mit roter Unterkante (`lo-steel-bar`), Karten auf Pergament
  (`lo-parchment-surface`, Kartentitel in Tinte über `--wcfContentHeadline*`, Innenschatten wie die Themenliste).
  Hinweis „keine Einträge“ und Blätterleiste bleiben auf der dunklen Rahmenfläche.
- **Artikel wie ein Forenbeitrag:** `.content > .section.entry.article` ist ein Pergamentblatt mit denselben Werten wie
  `$lo-post-sheet` (Rahmen `$lo-border-strong`, rote Kopfkante 3 px, `$lo-post-sheet-shadow`); Zitat, Codeblock
  (dunkle Einlage), Tabellen und Erwähnung wie im Beitrag. Links in Anreißer und Artikeltext unterstrichen (WCAG 1.4.1,
  Link zu Text auf Pergament 1,12 : 1, wie `.messageText`); Inhaltsverzeichnis, Schaltflächen, Bildlinks, Erwähnungen
  und Codeblock-Links ohne Unterstreichung.
- **Nicht betroffen:** Die Core-Box „Artikel“ im Inhaltsbereich nutzt ebenfalls `.entryCardList__container`, steht
  aber nicht als `.section` direkt in `.content`; alle Listenselektoren beginnen deshalb mit `.content > .section`
  (erste Vorschau ohne diese Einschränkung hatte die Box 34 auf dem Dashboard mit verändert, behoben vor dem Build).
- **Kontrast:** keine neuen Farbpaare; es gelten die vorhandenen Paare Pergament Text 10,58 : 1, gedimmt 5,98 : 1,
  Link 6,21 : 1 (`scripts/check-contrast.py`, 207/0). Die Stahlleiste trägt nur Schaltflächen (eigene Paare).
- **Update-Weg:** aus `1.*` und `0.*` (unverändert).
- Getestet: Build zweimal byte-gleich, SCSS-Testkompilat (scssphp 2.1.0), Kontrastpaare 207/0, `lint.sh` ok,
  `releases.sh check` (übrige Pakete unverändert, „build identical“). Vorschau auf der Testinstanz ohne Installation
  (nur GET, Kompilat im Browser eingefügt), 10 Seiten (Dashboard, Artikelliste, Artikel, Forum, Forum 15, Mitglieder,
  Gilden-Roster, Kalender, Trophäen, Anmeldung) × 1440/390 px als Gast: geändert haben sich nur Artikelliste und
  Artikel, sonst 0 Elemente (Dashboard mit Box 34 eingeschlossen). Lokale Installation nicht wiederholt (keine lokale
  Instanz in dieser Sitzung). Testinstanz 2026-12-14 17:14–17:17 UTC: `install-package.cjs` (Konto `claude_test`,
  `LO_POST_GAP_MS=20000`, Paket 14: 1.0.3 → 1.0.4, Archiv `6ce3392f…`), alle POST HTTP 200, `step=success`, keine
  WAF-403, keine Seitenfehler. Regeln im ausgelieferten `style-4.css` (`section.entry.article`,
  `entryCardList__container`). QS Gast 12 Seiten (wie oben, dazu Kategorie „Hilfe“ und Thema 7) ×
  1920/1440/1024/768/390 px = 60 Läufe, 0 Befunde (keine Skript- oder HTTP-Fehler, kein seitliches Scrollen); bei allen
  Breiten Artikelliste und Kategorieliste mit Pergamenttextur und Kartentitel `#1E0E0A`, Artikel `#1E0E0A` auf
  Pergament mit roter Kopfkante 3 px (`#7A110D`); Textlinks im Artikel unterstrichen, Inhaltsverzeichnis nicht. Nicht
  getestet: Seiten nur für angemeldete Benutzer, Artikel mit Zitat, Code, Tabelle oder Erwähnung (Testartikel 2 enthält
  keine; Regeln aus dem Forenbeitrag übernommen), Liste ohne Einträge, Blätterleiste (nur 1 Artikel).

## 1.0.3 (2026-12-14) – Kartentitel in Inhaltsboxen

Stand: gebaut und auf der Testinstanz installiert und geprüft (2026-12-14, 1.0.2 → 1.0.3, Freigabe „Ja“ auf die Frage „Soll ich die
Titelfarbe der Artikelkarten in Inhaltsboxen im Stil-Paket korrigieren …?“); Zielseite: Projektverantwortlicher.
Anlass: Core-Box „Artikel“ (Box 34 „Neue Artikel (Dashboard)“, Position „Im Inhaltsbereich oben“) auf dem Dashboard der
Testinstanz.

| Datei | Größe | SHA-256 |
|---|---|---|
| `de.pf90.lootandorder.style_v1.0.3.tar.gz` (Paket, empfohlen) | 2 154 486 Byte | `c257a5562f99117fba34676206981e8af9de9c963cb852bebbfc00176ecbfd77` |
| `de.pf90.lootandorder.style_v1.0.3_import.tgz` (nur Stil, ohne Cinzel) | 2 102 428 Byte | `40f50e675c94b53f6907e2356173c17b3c6ace5528936a1c9e123d490ce4e575` |

- **Überschriften in Boxen auf Pergament:** Die Kartentitel der Core-Box „Artikel“ im Inhaltsbereich (oben, unten,
  über/unter dem Inhaltsbereich) standen hell auf Pergament (`#E6DED2` auf `#DEBE90`, gemessen 1,33 : 1). Ursache: Der
  Core färbt `.entryCardList__item__title` mit `--wcfContentHeadlineLink`, das die Pergamentfläche der Boxen nicht
  umstellte. Das Mixin `lo-box-parchment` (`src/scss/_boxes.scss`) setzt jetzt `--wcfContentHeadlineText`,
  `--wcfContentHeadlineLink` (Tinte `#1E0E0A`, 10,58 : 1) und `--wcfContentHeadlineLinkActive` (`#7A110D`,
  6,21 : 1), dieselben Werte wie im Forenbeitrag (`_messages.scss`). Zwei neue Paare in `scripts/check-contrast.py`.
  Sonst keine Änderung; native Variablen unverändert.
- **Update-Weg:** aus `1.*` und `0.*` (unverändert).
- Getestet: Build zweimal byte-gleich, SCSS-Testkompilat (scssphp 2.1.0), Kontrastpaare 207/0, Regel im Kompilat.
  Vorschau auf der Testinstanz ohne Installation (nur GET, Regel im Browser eingefügt), 10 Seiten (Dashboard,
  Artikelliste, Artikel, Forum, Forum 15, Mitglieder, Gilden-Roster, Kalender, Trophäen, Anmeldung) × 1440/390 px als
  Gast: geändert haben sich nur die Kartentitel der Box (hell → Tinte), sonst 0 Elemente. Lokale Installation nicht
  wiederholt (keine lokale Instanz in dieser Sitzung). Testinstanz 2026-12-14 16:24–16:26 UTC: `install-package.cjs`
  (Konto `claude_test`, `LO_POST_GAP_MS=20000`, Paket 14: 1.0.2 → 1.0.3, Archiv `c257a556…`), alle POST HTTP 200,
  `step=success`, keine WAF-403, keine Seitenfehler. Regel im ausgelieferten `style-4.css` (Selektor der Box-Positionen
  mit `--wcfContentHeadlineLink: #1e0e0a`). QS Gast 10 Seiten (wie oben) × 1920/1440/1024/768/390 px = 50 Läufe,
  0 Befunde (keine Skript- oder HTTP-Fehler, kein seitliches Scrollen); Kartentitel der Box 34 bei allen Breiten
  `#1E0E0A` auf `#DEBE90`.

## 1.0.2 (2026-12-10) – Symbol der Verweis-Foren

Stand: gebaut, lokal getestet und auf der Testinstanz installiert (2026-12-10, Paket 14: 1.0.1 → 1.0.2, Freigabe „Ja,
Stil 1.0.2 auf der Testinstanz installieren.“); veröffentlicht mit PR #8 (Merge `decddcb`, Bot-Commit `58d49d0`,
`releases/style/1.0.2/`, Tag `style-v1.0.2`, Prüfsummen = Tabelle); Zielseite: Projektverantwortlicher. Anlass: Befund
bei der Forenumstellung E9 (`docs/guild-forum-structure.md`), Freigabe „Ja, Symbolfarbe im Stil-Paket korrigieren und
lokal testen.“

| Datei | Größe | SHA-256 |
|---|---|---|
| `de.pf90.lootandorder.style_v1.0.2.tar.gz` (Paket, empfohlen) | 2 154 390 Byte | `ddc5f60f07578f0309b7211747e79a0e41138a11fd2d51af51fefd4a5d4a069c` |
| `de.pf90.lootandorder.style_v1.0.2_import.tgz` (nur Stil, ohne Cinzel) | 2 102 336 Byte | `077523604212f545561ef33d9ad3b81927161734d68b43eb4ba3b71da077e8a5` |

- **Verweis-Foren (Forentyp „Externer Verweis“):** Das Symbol (z. B. Globus) steht jetzt auf derselben dunkelbraunen
  Plakette wie bei normalen Foren (52 × 52 px, ab 768 px Breite abwärts 44 × 44 px). Bisher war es weiß direkt auf dem
  Pergament (gemessen 1,64–1,92 : 1, WCAG 1.4.11 verlangt 3 : 1); jetzt 9,67 : 1. Ursache: Verweis-Foren haben im
  Forum kein `.wbbBoardNode__markAsRead`, an dem die Plakette hing (`src/scss/_forum.scss`). Sonst keine Änderung;
  native Variablen unverändert.
- **Update-Weg:** aus `1.*` (vorhanden seit 1.0.1) und `0.*`.
- Getestet: Build zweimal byte-gleich, SCSS-Testkompilat (scssphp 2.1.0), Kontrastpaare 205/0; lokal Installation
  1.0.1 (aus `releases/`) → Update 1.0.2 `step=success`, Regel im kompilierten Stil-CSS, Frontend-Prüfung 0 Probleme,
  danach deinstalliert. Darstellung im Forum vorab ohne Installation auf der Testinstanz (nur GET, neues CSS im Browser
  eingefügt; lokal gibt es kein Forum): Forum 12 und 32 bei 1440/390 px, Lage und Größe gleich den normalen Foren,
  keine Skriptfehler. Testinstanz: Update `step=success` (alle POST HTTP 200, keine WAF-403), Regel im ausgelieferten
  `style-4.css`, Glyphenfläche 9,67 : 1 und Geometrie wie in der Vorschau, QS Gast 12 Seiten × 5 Breiten 60 Läufe,
  0 Befunde. Einzelheiten `docs/development-environment.md` §5c-33.

## Avatar-Paket 1.1.0 (2026-12-09) – Stil bleibt 1.0.1

Stand: gebaut, lokal getestet und auf der Testinstanz installiert (2026-12-09, Paket 13: 1.0.0 → 1.1.0); abgenommen 2026-12-09 („Ja, abgenommen“). Anlass:
Rückmeldung des Projektverantwortlichen 2026-12-09 („Zuerst Volk auswählen, danach erscheint die Klasse mit
ausschließlich den dafür verfügbaren Klassen.“).

| Datei | Größe | SHA-256 |
|---|---|---|
| `de.pf90.lootandorder.avatars_v1.1.0.tar.gz` (Avatar-Paket) | 1 350 418 Byte | `cbcc5f8fd634807d2d9f527b9bbbe94840a5a1443b88ba25ac2d122544eeaefd` |

- **Klasse nach Volk gefiltert:** ohne Volk ausgeblendet, mit Volk nur dessen Klassen (Registrierung, Profileditor,
  ACP „Benutzer hinzufügen/bearbeiten“). Eine unerlaubte Kombination ist über die Formulare nicht mehr wählbar; die
  Prüfung beim Speichern bleibt als zweite Sicherung.
- **ACP „Profilfeld bearbeiten“** für „Klasse“ funktioniert mit dem neuen Optionstyp (eigener Listener; ohne ihn
  HTTP 500, lokal gefunden und behoben).
- **Update-Weg** aus `1.*` neu; aus `0.*` bleibt. Stil 1.0.1 unverändert (Stil-Artefakte unten gelten weiter).
- Getestet (lokal): Update 1.0.0 → 1.1.0, Deinstallation, Neuinstallation; Formularfilter je 29/29 Prüfungen;
  `check-avatars.cjs` 5/5; ACP-Profilfeld bearbeiten und speichern ohne Datenänderung; QS 8 Läufe 0 Befunde.
  Testinstanz: Update `step=success`, Filter in Registrierung und Profileditor bestätigt, ACP-Profilfelder HTTP 200,
  Benutzer 5 auf Tauren/Schamane gesetzt (`shaman.png`), QS Gast 60 / Officer 18 Läufe, 0 Befunde, keine WAF-403.
  Einzelheiten `docs/avatar-package.md`.

## 1.0.1 (2026-12-09) – mit Avatar-Paket 1.0.0

Stand: abgenommen 2026-12-09 („Zu 2: ja“); gebaut, lokal getestet und auf der Testinstanz installiert; Zielseite: Projektverantwortlicher.

| Datei | Größe | SHA-256 |
|---|---|---|
| `de.pf90.lootandorder.style_v1.0.1.tar.gz` (Paket, empfohlen) | 2 154 243 Byte | `5727fbaa927b5d0265549018ae76843c4228a66d49bf196ee140a515d46b90d3` |
| `de.pf90.lootandorder.style_v1.0.1_import.tgz` (nur Stil, ohne Cinzel) | 2 102 201 Byte | `d03ba7115adbd57e56cd67e86d45f258bf8b6cd8cbfb6fedd75240d9c4ec19d9` |
| `de.pf90.lootandorder.avatars_v1.0.0.tar.gz` (Avatar-Paket, eigenes Paket) | 1 348 642 Byte | `17c6f681a1b38ccbf8f1a3d2276e96e1f34a8cc50238c57c9753a88ca71e6057` |

- **Avatare (Stil):** Paketbilder wieder rund, ohne weißen Bildhintergrund des Core – passend zu den runden
  Medaillons des Avatar-Pakets 1.0.0 (`src/scss/_pages.scss`; Befund und Messung in `docs/avatar-package.md`,
  Abschnitt „Darstellung (Stil 1.0.1)“). Sonst keine Änderung; native Variablen unverändert.
- **Update-Weg:** neue Update-Anweisung `fromversion="1.*"` (Update 1.0.0 → 1.0.1 lokal getestet, Paket 18,
  `step=success`); die Anweisung für `0.*` bleibt.
- **Avatar-Paket 1.0.0:** nur noch 10 Medaillons (Avatar nach Klasse), Klassen je Volk auf 28 Kombinationen begrenzt,
  28 alte Bilder werden beim Update gelöscht – Versionshinweise in `docs/avatar-package.md`.
- **Zusammen aktualisieren:** Stil 1.0.1 mit Avatar-Paket 0.1.x beschneidet die alten Quadratbilder rund; Stil 1.0.0
  mit Avatar-Paket 1.0.0 zeigt die Medaillons auf weißem Quadrat.
- Getestet (lokal): Build beider Pakete reproduzierbar; QS-Suite Chromium 40 Läufe, 0 Befunde; Avatar-Paket Update,
  Deinstallation, Neuinstallation, Kombinationsprüfung (Registrierung, ACP, Profileditor). Testinstanz: beide Updates
  `step=success`, QS Gast 60 / Officer 18 Läufe, 0 Befunde; Beitragsansicht mit Medaillons ohne Befund.
- **Bekannt (Testinstanz):** Eine abgelehnte Kombination im Profileditor endet dort mit HTTP 403 der WAF statt der
  Paketmeldung (nichts gespeichert); gültiges Speichern geht durch. Nicht vom Debug-Modus abhängig (getestet, Debug-Modus
  aus); Ursache nur über das WAF-Protokoll klärbar (`docs/avatar-package.md`). Auf der Zielseite den Fall einmal prüfen.

## 1.0.0

Release: 2026-12-09 (Phase 10, freigegeben 2026-12-09: „Zu 2: ja“; abgenommen 2026-12-09: „zu 1: ja“). Stil für **WoltLab Suite 6.2.9**, Gilde Loot & Order
(World of Warcraft Forever, Horde, EU Normal). Installation, Update und Deinstallation: `docs/installation.md`.

## Artefakte

| Datei | Größe | SHA-256 |
|---|---|---|
| `de.pf90.lootandorder.style_v1.0.0.tar.gz` (Paket, empfohlen) | 2 154 225 Byte | `76cb157307fa75774bbcdf3cda8079be664a2b28209378a4d68cde07a5ca9aac` |
| `de.pf90.lootandorder.style_v1.0.0_import.tgz` (nur Stil, ohne Cinzel) | 2 102 277 Byte | `fca230a154ee9d161d837f49b8b32c86a0ba7633430c40ee024bc6cc2f4b8484` |

Erzeugt mit `LO_WCF_DIR=<WoltLab-Verzeichnis> bash scripts/build.sh` (zweimal gebaut, gleiche Prüfsummen). Die Archive
liegen nicht im Repository (`dist/` ist ausgeschlossen) und entstehen aus dem Commit dieses Releases neu. Ab Stil 1.0.1 und
Avatar-Paket 1.1.0 legt GitHub Actions jede Version unter `releases/<paket>/<version>/` ab (`docs/ci.md`).

- Paketkennung `de.pf90.lootandorder.style`, benötigt `com.woltlab.wcf` ≥ 6.2.9, ausgeschlossen ab 7.0.0 Alpha 1.
- Inhalt gegenüber 0.6.36 nur Version und Datum (`package.xml`, `style.xml`, `$lo-version` als Cache-Parameter der
  Cinzel-Adresse); Bilder, Schrift und alle Variablen gleich (entpackt verglichen).
- Das Avatar-Paket `de.pf90.lootandorder.avatars` 0.1.4 ist **nicht** Teil dieses Releases; es bleibt ein eigenes Paket
  und wird nach dem Release überarbeitet (Projektverantwortlicher 2026-12-08).

## Umfang

Vorlagenfreier Stil (keine Template-Overrides, keine Änderungen an Core-Dateien): native Stilvariablen und SCSS.

- **Grundlage:** Horde-Palette (155 native Stilvariablen plus `individualScss`, `docs/design-tokens.md`), Inter für Text, Cinzel 2.000 (OFL 1.1)
  für Überschriften, lokal über das Paket ausgeliefert. Kontrastprüfung im Build: 205 Farbpaare, 0 unter Zielwert.
- **Kopf und Rahmen:** Kopfbild mit Gildenlogo, Kopf-Ecken, Metallleiste mit Endkappen und Reitern für Hauptmenü und
  Benutzerleiste, dauerhaftes Suchfeld in der Leiste ab 1280 px, dunkle gerahmte Inhaltsfläche, Willkommensbanner mit
  Eckornamenten, Footer nach Mockup.
- **Boxen:** Titelschilder mit Kappen, Inhalt auf Pergament (Ausnahmen: Banner, Statusboxen, Tabellenboxen, Menüs).
- **Forum:** Kategorieköpfe in Stahl, Board- und Themenzeilen auf Pergament, Beiträge als Pergamentblatt mit
  integrierter Autorenspalte, lesbare Zitate, Codeblöcke, Spoiler, Umfragen, Anhänge, Signaturen.
- **Komponenten:** abgeschrägte Schaltflächen (Neun-Teile-Rahmen aus Tokens), Formulare, Dialoge, Dropdowns, Tooltips,
  Editor, Profile, Mitgliederliste, Konversationen, Verwarnungen, Paginierung, Fehler- und Wartungsseite.
- **Fremdpaket:** Gamification (Darkwood.Design 6.2.1) in Horde-Palette, Stufenfarben mit geprüftem Kontrast.
- **Responsive:** 360–2560 px; Dekorationen ab 1600 px; unter 1025 px ohne Körperhintergrund und mit kleinerem Kopfbild (Startseite: Stilbilder −50 %, Phase 7).

Inhalte, die nicht im Paket sind, weil sie Inhalte der Seite sind (ACP, Anleitung in `content/README.md`):
Willkommensbanner (`create-hero-box.cjs`), Gildenzeile im Footer (`create-footer-box.cjs`), Box „Dein Charakter“
(`create-character-box.cjs`, Vorlagen in `content/boxes/`).

## Bekannte Einschränkungen

- **Rechte an Grafiken (V8, offen):** Die Bilder enthalten Fan-Art und Marken/Motive von Blizzard Entertainment.
  Die Rechteprüfung vor öffentlicher Bereitstellung liegt beim Projektverantwortlichen (`docs/technical-analysis.md`).
  Lizenz der Grafiken: alle Rechte vorbehalten, Nutzung nur für Loot & Order (`LICENSE`).
- **Updates und native Variablen (Core-Verhalten):** Ein Stil-Update übernimmt nur SCSS und Bilder. Ändert ein
  künftiges Release native Variablen, steht das in dessen Versionshinweisen (`docs/installation.md` §4). 1.0.0 ändert
  keine.
- **Update-Weg:** Updates werden aus `0.*` angeboten (0.6.32–0.6.36). Versionen bis 0.6.31 hatten eine andere
  Paketkennung und brauchen Deinstallation und Neuinstallation. Für 1.x-Releases ist eine weitere Update-Anweisung nötig
  (ab 1.0.1 vorhanden: `fromversion="1.*"`).
- **Kein dunkles Farbschema:** Der Stil ist selbst dunkel und meldet `data-color-scheme="light"`; die Farbschema-Auswahl
  in den Benutzereinstellungen bleibt sichtbar, ohne Wirkung (Core zeigt sie immer).
- **Eigenständiges Importarchiv:** ohne Cinzel (Überschriften in Georgia), wird beim Import nicht Standard, kein
  Update-Weg; erneuter Import desselben Archivs nicht getestet.
- **Logo doppelt geladen:** Core-Markup (`pageHeaderLogo.tpl`) lädt großes und mobiles Logo (97 + 16 KB).
- **Offen aus dem Mockup-Vergleich:** A12 Zähler-Badge auf der rechten Titelkappe (bewusst belassen, 2026-12-08);
  übrige Abweichungen entschieden (`docs/mockup-comparison.md`).
- **axe-Hinweise des Core:** verbleibende Treffer stammen aus Core-Markup oder Inline-Stilen des Core und sind einzeln
  eingeordnet (`docs/qa-suite.md`); 0 Befunde, die dem Stil zuzuordnen sind.

## Nicht getestet

- Echte iOS-/Android-Geräte (nur Viewport-Emulation in Chromium, Firefox, WebKit).
- Breakpoint 1600 px mit klassischer 15-px-Scrollleiste (rechnerisch 72 px Abstand).
- Impressum mit Inhalt (auf der Testinstanz leer); Wartungsseite nur lokal.
- Deinstallation bei Benutzern mit ausdrücklicher Stilwahl.
- Installation auf der Zielseite (führt der Projektverantwortliche selbst durch, Entscheidung 2026-12-09).

## Endabnahme gegen `docs/acceptance-criteria.md`

| Kriterium | Ergebnis | Nachweis |
|---|---|---|
| Import in saubere 6.2.9-Testinstanz ohne Fehler; installierte Anwendungen festgehalten | **erfüllt** – 1.0.0 in frischer Instanz installiert, deinstalliert, Importarchiv importiert und gelöscht, jeweils ohne Seitenfehler | `development-environment.md` §5c-27 (Paketlisten beider Instanzen), §5c-26 |
| Native Navigation, Suche, Login, Registrierung, Forenlisten, Themen, Editor, Profile, Dialoge, Sidebar funktionsfähig; nur installierte Zusatz-Apps | **erfüllt mit Einschränkung** – QS-Suite (Seiten, Menü, Suche, Filterdialog, Fokusfalle) ohne Befund; Editor in Phase 6/8c; Zusatz-Apps Konversationen, Verwarnungen, moderierte Gruppen, Gamification gerendert; Impressum ohne Inhalt nicht prüfbar | `qa-suite.md`, §5c-5, §5c-24 |
| Original-Logo und freigegebene Vorlage respektiert; dynamische Daten, keine erfundenen Statistiken | **erfüllt** – `reference/guild-logo-original.webp` unverändert (SHA-256 wie übergeben) und nicht verwendet; Statistiken und Inhalte vom Core; Mockup-Vergleich mit Entscheidungen | `SHA256SUMS`, `mockup-comparison.md` |
| Keine Core-Änderungen; Template-Overrides und Update-Folgen dokumentiert | **erfüllt** – vorlagenfrei, keine Core-Datei geändert; Update-Folgen in `installation.md` §4 | `installation.md` |
| 1920, 1440, 1024, 768, 390 px; kein ungewollter horizontaler Bildlauf; Tastatur, Fokus, Kontrast | **erfüllt** (Emulation) – jeder QS-Lauf mit diesen 5 Breiten: Overflow 0, Fokusreihenfolge und sichtbarer Fokus geprüft, axe ohne Stilbefund, Kontrastprüfung 205 Paare | `qa-suite.md` |
| Lokale optimierte Assets, Lizenzen dokumentiert, reproduzierbarer Build, Installationsanleitung | **erfüllt** – keine externen Abhängigkeiten zur Laufzeit außer dem WoltLab-Font-Mirror beim Import (Inter, Core-Mechanismus); Lizenzen in `license-information.md`; Build reproduzierbar; Rechteprüfung V8 offen (s. o.) | `license-information.md`, `installation.md` |
| Screenshots, Tests, offene Punkte festgehalten; kein Erfolg ohne Nachweis | **erfüllt** – `tests/screenshots/release-v1.0.0/` (lokal), Protokolle §5c-1 bis §5c-27, offene Punkte oben | dieses Dokument |

Die Bereitstellung auf der Zielseite ist nicht Teil dieser Abnahme; sie übernimmt der Projektverantwortliche selbst.
