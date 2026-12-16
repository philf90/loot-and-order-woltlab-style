# Raid-Guides für „Dungeons & Raids“ (WoW Forever)

Drei eigene Artikel für die Artikel-Kategorie „Dungeons & Raids“ (Entscheidung E10 in `docs/raids-plan.md`: eigene
Artikel, externe Seiten nur als Link). Stand der Inhalte: 14.12.2026, fünf Tage nach dem Start der Raids am 09.12.2026.

| Artikel | Datei | Bosse | Bilder |
|---|---|---|---|
| Raid-Guide: Tiefengrabhügel | `tiefengrabhuegel.html` | 8 (5 mit Taktik, 3 hinter der verschlossenen Tür nur mit Stand) | 13 |
| Raid-Guide: Hyjalgipfel | `hyjalgipfel.html` | 13 | 18 |
| Raid-Guide: Onyxias Hort | `onyxias-hort.html` | 1 | 3 |

Je Boss: Ablauf, Aufstellungskarte und/oder Phasen- bzw. Zeitleiste, Prioritäten, Fähigkeiten mit Gegenmaßnahme,
„Kurz für deine Rolle“ (Tank, Heiler, Schaden), Abweichungen zwischen den Quellen (Spoiler), Quellen. Am Ende jedes
Artikels steht die Quellenliste.

**Titel:** seit 15.12.2026 ohne den Zusatz „(WoW Forever)“ (`manifest.json`, Generator). Auf der Zielseite wurden die
Titel am 15.12.2026 von Hand gekürzt (Abschnitt „Hotfix vom 14.12.2026 eingearbeitet“); das Manifest folgt ihr. Auf der
Testinstanz am 15.12.2026 um 15:50–15:51 UTC angeglichen (Auftrag „Ja“) mit `scripts/testenv/set-raid-article-titles.cjs`:
nur der Titel, 4 POST HTTP 200 (Anmeldung, 3 × Speichern), Teaser, Status, Zeit, Kategorie, Bilder und Inhalt
zurückgelesen und unverändert. Als Gast danach: Artikel 3–5 HTTP 200, Text zeichengleich mit dem Stand davor, Zeit,
og:image und Artikelbild gleich, Bilder 3/3, 13/13, 18/18; Artikelliste und Kategorie 6 mit den neuen Titeln.
`create-raid-articles.cjs` erkennt Artikel mit und ohne den alten Zusatz.

Die Dateien sind **nicht** Teil eines Pakets. Sie werden im ACP als Artikel angelegt und sind danach dort frei
bearbeitbar (wie die übrigen Inhalte unter `content/`).

## Dateien

| Pfad | Inhalt |
|---|---|
| `data/*.js` | Inhalte je Raid (Texte, Fähigkeiten, Rollen, Kartenelemente, Quellen). **Nur hier ändern.** |
| `preview/template.html`, `preview/app.js` | Darstellung der Vorschau; aus ihr werden die Grafiken aufgenommen |
| `*.html` | Editor-HTML für WoltLab 6.2.9; Bilder als Platzhalter `{{media:<datei>}}` |
| `images/*.png` | 34 Grafiken (Übersicht, Karten, Phasen, Zeitleisten), 2× Pixeldichte, auf 256 Farben reduziert, zusammen 1,5 MB |
| `teaser/*-teaser.jpg` | 3 Teaser-Bilder für Listen und Karten (2172 × 724, 3 : 1, JPEG), aus Bildern des Projektverantwortlichen umgewandelt mit `scripts/build-raid-teasers.py`; Abschnitt „Teaser-Bilder“, dritte Fassung |
| `manifest.json` | Kategorie, Titel, Teaser, Übersichtsgrafik (`image`), Teaser-Bild (`teaserImage`) und je Bild Titel, Alternativtext und Bildunterschrift |

Erzeugen: `node scripts/build-raid-articles.cjs`. Das Skript braucht Playwright mit Chromium, `python3` mit Pillow und
Netzzugang zu Google Fonts (Cinzel, Inter in den Grafiken). Zusätzlich schreibt es `build/raid-articles/preview.html`.
Ein zweiter Lauf am 14.12.2026 ergab byte-gleiche Dateien (md5 aller 38 Ausgabedateien unverändert). Ein Lauf am
15.12.2026 in einer neuen Sitzung ergab dagegen andere PNG-Dateien bei gleichem Inhalt: gleiche Bildgrößen, im Mittel
0,04 % und höchstens 0,15 % der Pixel um mehr als 8/255 abweichend (Kantenglättung, Farbreduktion), HTML unverändert.
Die Grafiken im Repository wurden deshalb nicht ersetzt; sie sind byte-gleich mit den Medien auf Testinstanz und
Zielseite. Wer die Grafiken neu erzeugt, muss sie danach mit `LO_UPDATE=1` auch auf den Instanzen ersetzen.

Die Vorschau entspricht dem privaten Vorschau-Artefakt, das der Projektverantwortliche am 14.12.2026 gesehen hat.

## Prüfung gegen den Eingabefilter des Core

`scripts/check-raid-articles.php` bildet die Konfiguration von `MessageHtmlInputFilter` aus WoltLab Suite 6.2.9 nach
(Commit `a0c961b3`, HTMLPurifier 4.19.0, zusätzliche Elemente und Attribute, erlaubte CSS-Eigenschaften, Tabellenregel
aus `HtmlInputNodeTable`). Es vergleicht vor und nach dem Filter, welche Elemente, Attribute und Texte vorhanden sind.
Bei jedem Verlust endet es mit Exit-Code 1.

```sh
php scripts/check-raid-articles.php "$(scripts/ci/setup-wcf.sh)" content/articles/raids/*.html
```

Ergebnis 14.12.2026: Exit 0, keine Verluste.

| Datei | Elemente | Mediathek-Bilder |
|---|---|---|
| `hyjalgipfel.html` | 1472 | 18 |
| `onyxias-hort.html` | 278 | 3 |
| `tiefengrabhuegel.html` | 920 | 13 |

Als Gegenprobe wurde ein Text mit `p@id`, `style="display:…"`, `<svg>` und einer leeren Tabellenzeile geprüft. Das
Skript meldete alle vier Verluste und endete mit Exit 1.

Verwendet werden nur Elemente, die der Editor selbst erzeugt:

- `h2`–`h4`, `p`, `ul`/`ol`, `strong`, `em`, `a`
- Tabellen mit `thead`/`th`; Zwischenüberschriften als `td colspan="4"`
- `figure class="image"` mit `img class="woltlabSuiteMedia" data-media-id data-media-size`
- `woltlab-spoiler data-label`

Es gibt keine `style`-Attribute. Inline-Bilder ohne Mediathek würde der Core ohne die BBCode-Berechtigung `[img]`
entfernen (`HtmlInputNodeImg`). Deshalb laufen alle Bilder über die Mediathek.

## Editor und Mediathek (Befunde auf der Testinstanz, 14.12.2026)

**Editor-Roundtrip** ohne Absenden: alle drei Dateien mit `setHtml()` in den Editor des Formulars „Artikel hinzufügen“
geladen und mit `getHtml()` wieder gelesen; dabei wurde jede POST-Anfrage außer der Anmeldung blockiert.

- Text in allen drei Artikeln gleich (11 872 / 28 998 / 40 019 Zeichen).
- `h4`, Spoiler, `colspan` und Medien-IDs bleiben erhalten.
- Folgende Änderungen nimmt CKEditor vor:
  - aus `em` wird `i`
  - Tabellen und Bilder werden in `figure` gefasst
  - Listen erhalten `data-list-item-id`
- Verloren gehen `<small>` (nur die Formatierung, der Text bleibt) und `data-width`.
- Folge: Der Generator schreibt seither kein `<small>` mehr.

**Alternativtext und Titel gehören zum Medium.** Der Core verwirft das `alt`-Attribut im Artikel und speichert nur
`[wsm=ID,Größe,Ausrichtung,Breite]` (`HtmlInputNodeImg::handleMedium()`). Ausgegeben werden `alt` und `title` des
Mediums (`shared_bbcode_wsm.tpl`). Beides speichert der Core mit höchstens 255 Zeichen (`MediaAction::update()`).

- Der Generator kürzt längere Alternativtexte an einer Satzgrenze.
- Was dabei wegfällt, steht in der Bildunterschrift im Artikel. Bei der Übersichtsgrafik steht es im Teaser.
- Die Bildunterschrift des Mediums bleibt leer, weil der Artikel sie schon als Text enthält.

**Bildgröße „large“:**

- Bei „original“ gibt der Core das Bild ohne Link aus.
- Bei einer Vorschaugröße gibt er das Vorschaubild mit Link und Lightbox zum Original aus. Das hilft auf dem Telefon bei
  kleinen Kartenbeschriftungen.
- Die Größe liest der Core aus `thumbnail=…` im `src` (`HtmlInputNodeImg::handleMedium()`). Das Skript setzt deshalb
  `src` auf `index.php?media/<id>/&thumbnail=large`.
- Vorgabe des Core für „large“: höchstens 1200 × 900 px bei erhaltenem Seitenverhältnis (`option.xml`). Alle 34 Grafiken
  sind breiter.

## Anlegen mit dem Skript

```sh
WSC_ADMIN_USER=claude_test WSC_ADMIN_PASSWORD="$WSC_TEST_ADMIN_PASSWORD" LO_POST_GAP_MS=20000 \
  node scripts/testenv/create-raid-articles.cjs https://woltlab.pf90.de [tiefengrabhuegel hyjalgipfel onyxias-hort]
```

Mit `LO_ARTICLE_DIR` legt dasselbe Skript auch andere Artikel mit gleichem Aufbau an (seit 16.12.2026,
`content/articles/guides/README.md`); ohne die Variable verhält es sich wie bisher.

`scripts/testenv/create-raid-articles.cjs` arbeitet über die ACP-Oberfläche und die Core-JavaScript-APIs, ohne Eingriff
in Core-Dateien:

1. **Mediathek:**
   - Upload über die Schaltfläche der Medienliste (`MediaAction::upload`).
   - Titel und Alternativtext setzen wie der Medien-Editor (`MediaAction::update`, einsprachig in der Sprache der
     Sitzung).
   - Ein vorhandenes Medium, dessen ausgelieferte Datei (SHA-256) von der lokalen abweicht, wird wie mit „Datei
     ersetzen“ ausgetauscht (`MediaAction::replaceFile`). Die Medien-ID bleibt dabei gleich.
2. **Artikel:** „Artikel hinzufügen“ mit `isMultilingual=0&categoryID=6`; ohne `isMultilingual` leitet der Core bei
   mehreren Sprachen zum Auswahldialog um (`ArticleAddForm::readMultilingualSetting()`). Das Formular füllt:
   - Status „nicht veröffentlicht“ (`LO_PUBLICATION_STATUS`, Vorgabe 0)
   - Titel und Teaser aus `manifest.json`
   - Teaser-Bild `teaserImageID[0]` und Artikelbild `imageID[0]` = Teaser-Banner (`teaser/*-teaser.jpg`, seit
     2026-12-15). Listen und Boxen zeigen das Teaser-Bild (`ViewableArticleContent::getTeaserImage()`), die
     Artikelseite das Artikelbild über dem Text. Ursprünglich war das Teaser-Bild die Übersichtsgrafik und das
     Artikelbild leer (sie stünde sonst zugeschnitten und doppelt über dem Text); die Abschnitte unten halten den
     jeweiligen Stand fest.
   - Inhalt über `getCkeditorById('content0').setHtml()`
3. **Wiederaufnehmbar:**
   - Die Medien-IDs stehen in `build/raid-articles/media-<host>.json`.
   - Medien mit gleichem Dateinamen in der Medienliste und Artikel mit gleichem Titel werden übersprungen.
   - `LO_UPDATE=1` ersetzt bei vorhandenen Artikeln Titel, Teaser, Bilder und Inhalt; Status und Kategorie bleiben.
4. **Abstand:** Mindestens 20 s zwischen zwei POST-Anfragen (`LO_POST_GAP_MS`). Ein Bild kostet drei POST-Anfragen,
   alle 34 Bilder zusammen etwa 35 Minuten.

## Stand auf der Testinstanz (14.12.2026)

Angelegt mit Freigabe des Projektverantwortlichen („Ja“ auf die Frage, die Artikel samt Bildern auf der Testinstanz
unveröffentlicht anzulegen und dort zu prüfen). Protokoll: `docs/development-environment.md` §5c-38.

Veröffentlicht am 2026-12-14 um 21:26 UTC (Auftrag „Raid guides auf der testinstanz veröffentlichen“) mit
`scripts/testenv/publish-articles.cjs`. Das Skript nutzt die Core-Aktion `ArticleAction::publish`, wie der Knopf
„Veröffentlichen“. Der Inhalt bleibt unverändert, das Datum ist der Zeitpunkt der Veröffentlichung, Beobachter der
Kategorie werden benachrichtigt. Danach als Gast (nur lesend, jeder POST gesperrt) bei 1440 px und auf dem iPhone 13:

- Alle drei Artikel HTTP 200, in Artikelliste und Kategorie „Dungeons & Raids“ sichtbar, ohne Abzeichen
  „Unveröffentlicht“.
- Bilder 3/3, 13/13, 18/18 geladen, jedes mit Alternativtext und Lightbox; Tabellen 2/10/14; Spoiler 1/5/13.
- Tabellenköpfe 9/39/57, alle `rgb(216,188,148)` auf `rgb(36,34,34)` (Stil 1.0.5).
- Kein seitliches Scrollen, keine Skript- oder HTTP-Fehler. Im ersten Durchlauf lieferte der Server einige
  JavaScript-Dateien und eine Rahmengrafik mit HTTP 502. Danach kamen die Dateien bei Einzelabrufen mit 200, und eine
  Wiederholung war ohne Fehler. Ursache serverseitig, nicht geklärt.
- QS mit `check-frontend.cjs`: Dashboard, Artikelliste, Kategorie 6 und die drei Guides × 5 Breiten = 30 Läufe,
  27 ohne Befund. Die 3 Befunde lauten „Failed to load resource: net::ERR_FAILED“; es wurden genau 3 POSTs gesperrt
  (Seite der einzelnen Anfrage in diesem Lauf nicht protokolliert).

| Artikel | ID | Medien | Teaser-Bild | Status |
|---|---:|---|---:|---|
| Raid-Guide: Onyxias Hort | 3 | 3–5, 39 | 39 (bis 15.12.: 3) | veröffentlicht 2026-12-14 |
| Raid-Guide: Tiefengrabhügel | 4 | 6–18, 37 | 37 (bis 15.12.: 6) | veröffentlicht 2026-12-14 |
| Raid-Guide: Hyjalgipfel | 5 | 19–36, 38 | 38 (bis 15.12.: 19) | veröffentlicht 2026-12-14 |

Titel seit 15.12.2026 ohne „(WoW Forever)“ (Abschnitt „Titel“ oben).

Prüfung nur lesend (jede POST-Anfrage außer der Anmeldung blockiert):

- **Editor:** Jeder Artikel wurde im Bearbeitungsformular neu geladen. Text gleich der Datei, Medien-IDs vollständig und
  in Reihenfolge, alle Bilder mit `thumbnail=large`, Kategorie „Dungeons & Raids“, Status 0, Titel und Teaser gleich
  `manifest.json`.
- **Artikelseite, 1440 px und iPhone 13:**
  - Bilder geladen: 3/3, 13/13, 18/18, jedes mit Lightbox-Link und Alternativtext.
  - Spoiler 1/5/13, Tabellen 2/10/14.
  - Kein horizontaler Überlauf der Seite, keine Skript- oder HTTP-Fehler, kein Titelbild.
  - Breite Tabellen laufen auf dem Telefon im Core-Container `messageTableOverflow` (`overflow-x: auto`).
- **Kategorieseite:** Alle drei Artikel mit Teaser-Bild.
- **Medien:** Alle 34 ausgelieferten Dateien gleich den lokalen (SHA-256).

**Befund im Stil:**

- Der Tabellenkopf in Artikeln ist Gold #E9A52B auf dem Blatt rgb(222,190,144), Kontrast 1,2 : 1 (gefordert 4,5 : 1).
- `src/scss/_articles.scss` setzt für `.htmlContent table` nur Linien und Zebra. Beiträge haben dagegen einen
  Stahl-Kopf mit Pergament-Schrift (`_messages.scss`).
- Korrektur in Stil 1.0.5 (Stahl-Kopf, 8,70 : 1; `docs/release-notes.md`). Auf der Testinstanz installiert
  (2026-12-14 20:33–20:35 UTC, 1.0.4 → 1.0.5). Danach in Artikel 3–5 bei 1440 px und auf dem iPhone 13 gemessen:
  Kopf `rgb(216,188,148)` auf `rgb(36,34,34)`. Zielseite: installiert 2026-12-14 21:04–21:07 UTC
  (`docs/guild-forum-structure.md`).

## Stand auf der Zielseite (14.12.2026)

Angelegt und veröffentlicht mit Freigabe des Projektverantwortlichen („Freigabe erteilt“ auf das Angebot, die Raid-Guides samt 34 Bildern
auf der Zielseite anzulegen) mit demselben Skript, Konto `lao_bot`, `LO_POST_GAP_MS=20000`. Protokoll:
`docs/guild-forum-structure.md`. Die IDs weichen von der Testinstanz ab.

| Artikel | ID | Medien | Teaser-Bild | Status |
|---|---:|---|---:|---|
| Raid-Guide: Tiefengrabhügel | 2 | 1–13, 35 | 35 (bis 15.12.: 1) | veröffentlicht 2026-12-14 |
| Raid-Guide: Hyjalgipfel | 3 | 14–31, 36 | 36 (bis 15.12.: 14) | veröffentlicht 2026-12-14 |
| Raid-Guide: Onyxias Hort | 4 | 32–34, 37 | 37 (bis 15.12.: 32) | veröffentlicht 2026-12-14 |

Titel seit 15.12.2026 ohne „(WoW Forever)“ (von Hand gekürzt, Abschnitt „Hotfix vom 14.12.2026 eingearbeitet“).

- **Bestand vorher (nur lesend):** Kategorie 6 = „Dungeons & Raids“, zwei Sprachen (Formular mit `isMultilingual=0`),
  Vorschaubilder mit den Standardgrößen (groß 1200 × 900, Seitenverhältnis bleibt), nur Artikel 1, keine Medien (die
  neuen Medien beginnen bei ID 1).
- **Editor:** Text gleich der Datei, Medien-IDs vollständig und in Reihenfolge, alle Bilder `thumbnail=large`,
  Kategorie „Dungeons & Raids“, Status 0, Titel und Teaser gleich `manifest.json`, kein Artikelbild.
- **Artikelseite (angemeldet), 1440 px und iPhone 13:** Bilder 13/13, 18/18, 3/3 geladen, jedes mit Alternativtext und
  Lightbox; Tabellen 10/14/2, Spoiler 5/13/1; Tabellenkopf `rgb(216,188,148)` auf `rgb(36,34,34)` (Stil 1.0.5); kein
  seitliches Scrollen, keine Skript- oder HTTP-Fehler.
- **Als Gast:** Artikel 2–4 HTTP 403 (nicht veröffentlicht), nicht in Artikelliste und Kategorie. Die Bilddateien sind
  für Gäste abrufbar (HTTP 200, wie auf der Testinstanz); alle 34 byte-gleich mit den lokalen Dateien.
- **Veröffentlicht** am 2026-12-14 um 22:22 UTC (Freigabe „Ja“ auf die Frage, die Raid-Guides 2–4 auf der Zielseite zu
  veröffentlichen) mit `scripts/testenv/publish-articles.cjs https://lootandorder.de 2,3,4`: eine Anmeldung, eine
  Anfrage, beide HTTP 200, keine Seitenfehler. Beobachter der Kategorie wurden dabei vom Core benachrichtigt (nicht
  geprüft, wie viele).
- **Als Gast nach dem Veröffentlichen** (nur lesend, jeder POST gesperrt):
  - Artikel 2–4 HTTP 200, in Artikelliste und Kategorie 6; bei 1440 px und auf dem iPhone 13 Bilder 13/13, 18/18, 3/3
    mit Alternativtext und Lightbox, Tabellenköpfe 39/57/9 `rgb(216,188,148)` auf `rgb(36,34,34)`, kein seitliches
    Scrollen, keine Skript- oder HTTP-Fehler, keine Anfrage gesperrt.
  - `check-frontend.cjs`: Dashboard, Artikelliste, Kategorie 6 und die drei Guides × 5 Breiten = 30 Läufe, 26 ohne
    Befund. Die 4 Befunde („Failed to load resource: net::ERR_FAILED“) stammen von den 4 gesperrten POSTs an die
    Hintergrund-Warteschlange, jeweils von genau der Seite mit dem Befund.
- **Kategorieseite als Gast und angemeldet** (2026-12-15, `lao_bot`, eine Anmeldung, jeder weitere POST gesperrt, keiner
  gesperrt außer einmal der Hintergrund-Warteschlange als Gast; 1440 px und iPhone 13):
  - Beide Ansichten HTTP 200, „Dungeons & Raids“ unter Loot & Order › Artikel › Guides, 3 Karten (neueste zuerst:
    Onyxia, Hyjal, Tiefengrabhügel), Teaser-Bilder geladen (Größe „medium“, 560 px), Teaser vollständig, Kartentitel
    `#1E0E0A` auf Pergament `#DEBE90`, kein seitliches Scrollen, keine Skript- oder HTTP-Fehler.
  - Nur angemeldet: „Artikel hinzufügen“, „Abonnieren“, „Alle als gelesen markieren“, Kontrollkästchen und
    „Bearbeiten“ in der Listenleiste (Rechte von `lao_bot`; Ansicht als einfaches Mitglied nicht geprüft, kein
    Testkonto auf der Zielseite).
  - **Befund 1, Abzeichen „Neu“:** Für angemeldete Benutzer setzt der Core bei ungelesenen Artikeln das Abzeichen „Neu“
    oben links auf das Teaser-Bild (`articleListItems.tpl`, `.entryCardList__item__badges`). Der Stil färbt es
    `#1E0E0A` mit Schrift `#DEBE90` (Text 10,58 : 1, gut lesbar). Der Hintergrund der Übersichtsgrafiken ist aber
    `#14100E`: Abzeichen zu Bild 1,01 : 1. Das Abzeichen hat dadurch keine sichtbare Kante, wirkt wie loses Wort und
    verdeckt Beschriftungen der Grafik (Tiefengrabhügel: Kasten links oben; Hyjal: „DERGROVE“). Für Gäste erscheint es
    nicht.
  - **Befund 2, Bildausschnitt:** Der Core zeigt Kartenbilder 150 px hoch mit `object-fit: cover`
    (`entryCardList.scss`). Bei 313 bzw. 330 px Breite sind von den Übersichtsgrafiken nur 66–73 % der Höhe sichtbar,
    oben und unten fehlen Beschriftungen.

Optional: In den Raid-Vorlagen (Paket Raids, `docs/raids-package.md`) den jeweiligen Artikel als Guide-Artikel
eintragen.

## Teaser-Bilder (15.12.2026)

Anlass: Befund 2 auf der Kategorieseite der Zielseite (Übersichtsgrafik als Teaser-Bild zu stark beschnitten).
Erste Fassung 04:47–04:58 UTC (dieser Abschnitt); seit 06:14–06:22 UTC gilt die zweite Fassung (Abschnitt „Zweite
Fassung“ unten).

**Herkunft:** drei Bilder des Projektverantwortlichen, mit ChatGPT erzeugt und am 15.12.2026 als Freigabelink
bereitgestellt (Auftrag: „Kannst du dir drei Bilder unter … abrufen und für Befund 2 nutzen?“). Abgerufen im Browser in
Originalgröße (PNG, 1555 × 1011); die Seite selbst liefert ohne JavaScript nur ein verkleinertes Vorschaubild
(1200 × 630, JPEG). Die Originale liegen nicht im Repository.

| Raid | Titel im Freigabelink | SHA-256 des Originals | Teaser-Datei | SHA-256 |
|---|---|---|---|---|
| Onyxias Hort | Onyxias Hort im Lavabann | `003c2450…0829883` | `onyxias-hort-teaser.jpg` (219 831 Byte) | `9c502d11…1c823` |
| Hyjalgipfel | Hyjalgipfel: Das Heiligtum des Weltenbaums | `aaa49672…6fc62fb` | `hyjalgipfel-teaser.jpg` (290 640 Byte) | `dcdd5056…b04e2` |
| Tiefengrabhügel | Tiefengrabhügel: Illidans versiegeltes Gefängnis | `83b06237…0e3675f` | `tiefengrabhuegel-teaser.jpg` (246 317 Byte) | `ba4132f2…d4a74` |

Vollständige Prüfsummen der Originale standen in `scripts/build-raid-teasers.py` bis Commit `5a7d70a` (das Skript bricht bei Abweichung ab).

**Zuschnitt:** volle Breite, Zeilen 170–690 (1555 × 520, 2,99 : 1), JPEG Qualität 88; zwei Läufe byte-gleich.
Begründung aus Messungen auf der Zielseite (als Gast, nur GET):

- Der Core zeigt Kartenbilder 150 px hoch mit `object-fit: cover`, mittig (`entryCardList.scss`), und lädt die
  Vorschaugröße „medium“ (höchstens 560 × 420).
- Kartenbreiten: Kategorie und Artikelliste 300–454 px, Dashboard-Box 288–477 px (1920/1440/1280/1024/768/390/360 px
  Fensterbreite), also 1,9 : 1 bis 3,2 : 1.
- In den Originalen steht der Raid-Name in Zeile 705–890 und „Loot & Order“ mit Wappen in Zeile 30–165. Unverändert
  verwendet, würde der Name bei 399 und 477 px Breite angeschnitten (simuliert). Der Ausschnitt enthält deshalb nur die
  Szene; den Raid-Namen zeigt die Karte direkt darunter als Titel. Der Schriftzug im Bild ist nicht das Original-Logo
  und ist im Ausschnitt nicht enthalten.

**Vorschau ohne Installation** (Zielseite als Gast, nur GET; die drei bisherigen Teaser-Bilder im Browser durch die
neuen in Größe „medium“, 560 × 187, ersetzt): Kategorie und Dashboard bei 1920/1440/1280/1024/768/390/360 px, jeweils
3 Karten, Bild 288–477 × 150 px, kein angeschnittener Text; Drache, Heiligtum und Tor stehen bei allen Breiten im
Ausschnitt.

**Befund 1 bleibt:** Das Abzeichen „Neu“ (`#1E0E0A`) hebt sich auch von den neuen Bildern nur schwach ab (Mittelwert
unter dem Abzeichen, je nach Breite 1,14–3,91 : 1); es verdeckt aber keine Schrift mehr. Abhilfe nur im Stil:
Stil 1.0.6 (2026-12-15, veröffentlicht, auf Testinstanz und Zielseite installiert und geprüft) setzt Plaketten
auf Kartenbildern mit hellem und dunklem Ring ab: gemessen mindestens 3,25 : 1 gegen das Bild, vorher 65–76 % der
Randpixel unter 3 : 1 (`docs/release-notes.md`). Bildmaße für Teaser- und Artikelbilder:
`docs/article-images.md`.

**Einspielen:** `create-raid-articles.cjs` lädt `teaserImage` mit hoch und setzt es als Teaser-Bild; vorhandene
Artikel mit `LO_UPDATE=1` (Inhalt bleibt gleich, Status bleibt). Freigabe „Ja, erst Testinstanz, dann Zielseite“:

| Instanz | Zeit (UTC) | Konto | Medien | Artikel → Teaser-Bild | Anfragen |
|---|---|---|---|---|---|
| Testinstanz | 15.12. 04:47–04:51 | `claude_test` | 37 Tiefengrabhügel, 38 Hyjal, 39 Onyxia | 4 → 37, 5 → 38, 3 → 39 | 10 POST, alle HTTP 200 bzw. Upload erfolgreich, keine WAF-403 |
| Zielseite | 15.12. 04:53–04:58 | `lao_bot` | 35 Tiefengrabhügel, 36 Hyjal, 37 Onyxia | 2 → 35, 3 → 36, 4 → 37 | 10 POST, alle HTTP 200 bzw. Upload erfolgreich, keine WAF-403 |

Prüfung danach, auf beiden Instanzen gleich:

- **Editor (nur lesend, angemeldet):** Teaser-Bild wie oben, kein Artikelbild, Status 1 (veröffentlicht), Kategorie,
  Titel, Teaser und Text gleich den Dateien, Medien im Text vollständig und in Reihenfolge.
- **Medien:** ausgelieferte Teaser-Dateien byte-gleich mit `teaser/*.jpg`; Vorschaugröße „medium“ 560 × 187.
- **Karten als Gast** (jeder POST gesperrt): Kategorie 6, Artikelliste und Dashboard bei 1920/1440/1280/1024/768/390/360
  px, je 3 Karten mit dem neuen Bild (288–477 × 150 px), geladen, kein seitliches Scrollen, keine Skript- oder
  HTTP-Fehler (42 Seitenaufrufe je Instanz, 0 mit Befund).
- **Artikelseiten als Gast**, 1440 px und iPhone 13: Bilder 3/13/18 geladen mit Lightbox, Tabellenköpfe wie vorher,
  keine Fehler.

Die bisherigen Teaser-Bilder (Übersichtsgrafiken) bleiben als Bilder im Artikeltext; es wurde nichts gelöscht.

### Zweite Fassung (15.12.2026)

Auftrag: „Hier sind 3 neue teaser Bilder. Bitte die alten ersetzen und danach überprüfen“ (Freigabelink des
Projektverantwortlichen).

**Herkunft:**
- Drei mit ChatGPT erzeugte Bilder, im Browser in Originalgröße abgerufen: PNG, je **2172 × 724** (3 : 1, das in
  `docs/article-images.md` empfohlene Format).
- Jedes Bild zeigt die Szene, unten mittig den Raid-Namen und oben mittig den Schriftzug „Loot & Order“ mit Wappen.
- Die Originale liegen nicht im Repository.
- `scripts/build-raid-teasers.py` prüft die SHA-256 und wandelt die Bilder **unbeschnitten** in JPEG (Qualität 88)
  um. Zwei Läufe ergaben byte-gleiche Dateien.

| Raid | Titel im Freigabelink | SHA-256 des Originals | Teaser-Datei | SHA-256 |
|---|---|---|---|---|
| Onyxias Hort | Onyxias Hort im Feuergewölbe | `6d52d991…2329b26` | `onyxias-hort-teaser.jpg` (369 944 Byte) | `08896890…b3d8` |
| Hyjalgipfel | Hyjalgipfel: Heiliger Gipfel der Druiden | `c71c5062…1db747` | `hyjalgipfel-teaser.jpg` (466 428 Byte) | `7d07c604…29e1` |
| Tiefengrabhügel | Tiefengrabhügel: Das versiegelte Tor | `67f2dfa8…df27f759` | `tiefengrabhuegel-teaser.jpg` (414 421 Byte) | `5ca3633b…1132` |

Alternativtexte (`manifest.json`, `scripts/build-raid-articles.cjs`) nennen jetzt auch den Raid-Namen und den
Schriftzug im Bild.

**Vorab lokal geprüft** (Nachbildung der Karte, Bild in Größe medium 560 × 187, Breiten 288–477 px):
- Der Raid-Name ist in jeder Breite vollständig sichtbar.
- Die Plakette „Neu“ verdeckt nichts.
- **Befund A (kosmetisch):** Der Schriftzug „Loot & Order“ steht im Bild ganz oben (über der sicheren Zone y ≥ 20 bei
  dieser Größe). In der 477-px-Karte (Dashboard bei 1920 und 1440 px) schneidet der Core 4,5 px oben ab, also die
  Oberkanten der Buchstaben. Bei 452/454 px ist es rechnerisch weniger als 1 px, darunter nichts. Abhilfe nur über
  ein Bild mit mehr Rand über dem Schriftzug. **Behoben mit der dritten Fassung** (unten).

**Eingespielt** mit `create-raid-articles.cjs`:
- Ablauf:
  - Die Medien-IDs bleiben.
  - Der Dateiinhalt wird ersetzt (`MediaAction::replaceFile`, wie „Datei ersetzen“). Der Core erzeugt dabei alle
    Vorschaugrößen neu.
  - Danach werden Titel und Alternativtext gesetzt.
- Die Artikel wurden nicht gespeichert (Teaser-ID unverändert).

| Instanz | Zeit (UTC) | Konto | Medien | Anfragen |
|---|---|---|---|---|
| Testinstanz | 15.12. 06:14–06:17 | `claude_test` | 37, 38, 39 ersetzt und beschrieben | 7 POST: Anmeldung und 3 × Beschreiben HTTP 200, 3 × Hochladen erfolgreich; keine WAF-403 |
| Zielseite | 15.12. 06:19–06:22 | `lao_bot` | 35, 36, 37 ersetzt und beschrieben | 7 POST wie oben |

**Prüfung danach**, auf beiden Instanzen gleich (als Gast, nur GET, jeder POST gesperrt):
- **Dateien:** Original byte-gleich mit `teaser/*.jpg`.
  - Vorschaugrößen: medium 560 × 187, large 1200 × 400, tiny 144 × 144, wie in `docs/article-images.md` berechnet.
  - medium weicht im Mittel 3,3–4,3 Tonwerte von der lokal verkleinerten neuen Fassung ab (JPEG). Von der alten
    Fassung weicht es 41–58 Tonwerte ab, ist also neu.
- **Karten:** Kategorie 6, Artikelliste und Dashboard bei 1920/1440/1280/1024/768/390/360 px.
  - Je 3 Karten mit neuem Bild 560 × 187, 288–477 × 150 px.
  - 63 Kartenbilder je Instanz, 0 Seiten mit Befund.
  - Sichtprüfung: Befund A wie vorhergesagt, sonst ohne Befund.
- **og:image** der drei Artikel: das jeweilige Teaser-Medium, Größe large, 1200 × 400.
- **Artikelseiten**, 1440 px und iPhone 13: Bilder 3/13/18 geladen, kein seitliches Scrollen, keine Fehler.
- **Alternativtexte:** gespeichert ohne Fehler (`MediaAction::update`), aber nicht zurückgelesen. Die Teaser-Bilder
  geben ihren Alternativtext im Frontend nirgends aus (Karten mit `alt=""`). Lesbar ist er nur über den Medien-Editor,
  und der lädt per POST.

**Befund B (schon vorher, nicht durch die Bilder):** Die Vor/Zurück-Navigation unter dem Artikel erscheint bei
den drei Guides nicht.
- Ursache: Alle drei haben dieselbe Veröffentlichungszeit (Testinstanz 2026-12-14 22:26:54, Zielseite 23:22:07
  MEZ), weil `publish-articles.cjs` sie in einer Aktion veröffentlicht hat.
- `ArticlePage` sucht den Nachbarn nur mit strikt kleinerer oder größerer Zeit in derselben Kategorie, und
  Kategorie 6 enthält nur diese drei Artikel.
- Abhilfe wären unterschiedliche Veröffentlichungszeiten (eigene Freigabe nötig).

**Befund B behoben** (Auftrag „Befund B bitte umsetzen“, 2026-12-15):
- Werkzeug: neues Skript `scripts/testenv/set-article-times.cjs`. Es setzt im ACP-Formular „Artikel bearbeiten“ nur
  das Feld `time` (Datumsauswahl des Core) und liest danach zurück.
- Zeiten: Der bisher zuerst gelistete Guide behält seine Zeit, die anderen beiden gehen 1 bzw. 2 Minuten zurück. Die
  Reihenfolge in Listen bleibt damit gleich.

| Instanz | Zeit (UTC) | Konto | Änderung (MEZ) | Anfragen |
|---|---|---|---|---|
| Testinstanz | 15.12. 06:41 | `claude_test` | Artikel 4 Tiefengrabhügel 22:26:54 → 22:25:54, Artikel 3 Onyxia → 22:24:54; Artikel 5 Hyjal bleibt 22:26:54 | 3 POST HTTP 200 (Anmeldung, 2 × Speichern) |
| Zielseite | 15.12. 06:42–06:43 | `lao_bot` | Artikel 3 Hyjal 23:22:07 → 23:21:07, Artikel 2 Tiefengrabhügel → 23:20:07; Artikel 4 Onyxia bleibt 23:22:07 | 3 POST HTTP 200 |

Prüfung danach, als Gast (nur GET):
- Titel, Teaser und gerenderter Inhalt sind zeichengleich mit dem Stand vor der Änderung.
- `datePublished` hat die neuen Zeiten.
- Die Vor/Zurück-Navigation erscheint:
  - Testinstanz: Onyxia → Tiefengrabhügel → Hyjal.
  - Zielseite: Tiefengrabhügel → Hyjal → Onyxia.
- Navigationsbilder: Miniatur tiny des jeweiligen Teaser-Mediums, HTTP 200, 144 × 144, angezeigt mit 96 × 96. Sie
  werden verzögert geladen (`loading="lazy"`); erst nach dem Scrollen messbar.
- Reihenfolge in Kategorie 6 unverändert (Testinstanz 5, 4, 3; Zielseite 4, 3, 2).
- **Hinweis C (kosmetisch):** Die Navigation zeigt nur das mittlere Quadrat des 3 : 1-Bildes (Core: Miniatur tiny,
  mittiger Zuschnitt). Der Raid-Name ist breiter als dieses Drittel und erscheint dort angeschnitten
  (z. B. „nyxias Hor“).

### Dritte Fassung (15.12.2026, Befund A behoben)

Auftrag: „Hier sind nochmal überarbeitete Teaser Bilder entsprechend dem Befund. … Bitte einspielen und die vorherigen
ersetzen. Danach prüfen“. Der erste Link (Bibliotheksfreigabe) war hinter einer Cloudflare-Prüfung und wurde nicht
abgerufen; der Projektverantwortliche hat danach einen Freigabelink geschickt („Hier die neuen Bilder“).

**Herkunft:** wie bei der zweiten Fassung (ChatGPT, PNG je **2172 × 724**, im Browser in Originalgröße abgerufen,
Originale nicht im Repository). Gleiche Szenen und Raid-Namen; der Schriftzug „Loot & Order“ steht tiefer.
`scripts/build-raid-teasers.py` (neue Prüfsummen) wandelt unbeschnitten in JPEG um; zwei Läufe byte-gleich.

| Raid | Titel im Freigabelink | SHA-256 des Originals | Teaser-Datei | SHA-256 |
|---|---|---|---|---|
| Onyxias Hort | Fantasybanner mit Onyxias Hort | `67306eee…b1e06` | `onyxias-hort-teaser.jpg` (349 677 Byte) | `98a0b3ef…88f0` |
| Hyjalgipfel | Lumineuse Fantasy-Landschaft mit verschobenem Logo | `4b9a5b17…2991c8` | `hyjalgipfel-teaser.jpg` (431 540 Byte) | `b5543c60…c4ad` |
| Tiefengrabhügel | Magisches Tiefengrabhügel-Festungsbanner | `8c6afcfa…eed3740` | `tiefengrabhuegel-teaser.jpg` (401 868 Byte) | `184c6185…4ed5` |

Alternativtexte unverändert (Inhalt der Bilder gleich); die Medien wurden deshalb nicht neu beschrieben.

**Befund A, gemessen** (Originalpixel, 2172 × 724). In der 477-px-Karte schneidet der Core oben rund 21,7 px ab
(Abschnitt „Zweite Fassung“). Erste Zeile der Buchstaben (Gold, „LOOT“):

| Raid | Buchstaben ab y | Abstand zur Schnittgrenze | in der 477-px-Karte |
|---|---|---|---|
| Onyxias Hort | 48 | 26 px | 5,8 CSS-px unter dem Kartenrand |
| Hyjalgipfel | 74 | 52 px | 11,5 CSS-px |
| Tiefengrabhügel | 64 | 42 px | 9,3 CSS-px |

- Vorher (zweite Fassung) lagen die Oberkanten der Buchstaben innerhalb der abgeschnittenen Zeilen.
- Abgeschnitten werden jetzt nur die dünnen Rahmenlinien am oberen Bildrand (y 16–20).
- **Hinweis D (kosmetisch):** Bei Onyxias Hort reicht die Spitze des Wappens schon im Original bis an den oberen
  Bildrand (erste rote Zeile y = 0); in der 477-px-Karte fehlen davon zusätzlich die obersten 21,7 px. Bei
  Tiefengrabhügel beginnt das Wappen bei y = 22, bei Hyjalgipfel bei y = 32.

**Eingespielt** mit `create-raid-articles.cjs` (`LO_MEDIA_SIZE=original`, `LO_POST_GAP_MS=20000`): Dateien ersetzt
(`replaceFile`, IDs bleiben, alle Vorschaugrößen neu); Artikel nicht gespeichert.

| Instanz | Zeit (UTC) | Konto | Medien | Anfragen |
|---|---|---|---|---|
| Testinstanz | 15.12. 07:17–07:18 | `claude_test` | 37, 38, 39 ersetzt | 4 POST: Anmeldung HTTP 200, 3 × Hochladen erfolgreich |
| Zielseite | 15.12. 07:21–07:22 | `lao_bot` | 35, 36, 37 ersetzt | 4 POST wie oben |

**Prüfung danach**, auf beiden Instanzen gleich (als Gast, nur GET, jeder POST gesperrt):
- **Dateien:** Original byte-gleich mit `teaser/*.jpg`; tiny 144 × 144, medium 560 × 187, large 1200 × 400, alle
  HTTP 200.
  - Abweichung zur zweiten Fassung im Mittel 7–17 Tonwerte je Kanal, also neu erzeugt. medium weicht von der lokal
    verkleinerten neuen Fassung 2,9–4,6 Tonwerte ab (JPEG, anderes Verkleinern).
  - Die Vorschaugrößen der Zielseite sind byte-gleich mit denen der Testinstanz.
- **Karten:** Kategorie 6, Artikelliste und Dashboard bei 1920/1440/1280/1024/768/390/360 px: je 3 Karten mit
  Bild 560 × 187, 288–477 × 150 px; 63 Kartenbilder je Instanz, 0 Seiten mit Befund.
  - Sichtprüfung der 477-px-Karten (Dashboard 1440 px): Schriftzug vollständig sichtbar.
- **og:image** der drei Artikel: Teaser-Medium, large, 1200 × 400.
- **Artikelseiten**, 1440 px und iPhone 13: Bilder 3/13/18 geladen, kein seitliches Scrollen, keine Fehler.
- **Vor/Zurück-Navigation:** wie nach Befund B; Bilder tiny HTTP 200, 144 × 144, angezeigt 96 × 96.
  Hinweis C besteht weiter (mittleres Quadrat, Raid-Name angeschnitten, z. B. „…fengrabhü…“).

### Teaser-Bilder auch als Artikelbild (15.12.2026)

Auftrag: „Setze die Bilder auch als Artikel Bilder.“ Das Banner jedes Guides ist jetzt zusätzlich das Artikelbild
(ACP: „Bild“, Feld `imageID`) und steht über dem Text. Vorher war das Feld leer.

- Darstellung (Core `article.tpl`, `figure.entry__coverPhoto`): Miniatur large 1200 × 400, so breit wie die
  Inhaltsspalte, höchstens 400 px hoch. Ein 3 : 1-Bild wird dabei nirgends beschnitten (`docs/article-images.md`,
  Abschnitt 3).
- Werkzeug: neues Skript `scripts/testenv/set-article-image.cjs`. Es setzt im Formular „Artikel bearbeiten“ nur das
  Feld `imageID`, speichert und liest Titel, Status, Veröffentlichungszeit, Teaser-Bild und Artikelbild zurück.
- `create-raid-articles.cjs` setzt das Artikelbild jetzt ebenfalls auf das Teaser-Medium. Sonst würde ein späterer
  Lauf mit `LO_UPDATE=1` es wieder leeren.

| Instanz | Zeit (UTC) | Konto | Änderung | Anfragen |
|---|---|---|---|---|
| Testinstanz | 15.12. 07:35–07:36 | `claude_test` | Artikel 3 → Medium 39, 4 → 37, 5 → 38 | 4 POST HTTP 200 (Anmeldung, 3 × Speichern); Rücklesen gleich |
| Zielseite | 15.12. 07:39–07:40 | `lao_bot` | Artikel 2 → Medium 35, 3 → 36, 4 → 37 | 4 POST HTTP 200; Rücklesen gleich |

Prüfung danach, auf beiden Instanzen gleich (als Gast, nur GET, jeder POST gesperrt):
- **Artikelbild** bei 1920/1440/1280/1024/768/390/360 px: vor dem Inhalt, Quelle large 1200 × 400, angezeigt
  1000 × 333, 1000 × 333, 840 × 280, 950 × 317, 714 × 238, 344 × 115, 314 × 105. Seitenverhältnis gleich dem Bild,
  also kein Zuschnitt; kein seitliches Scrollen, keine Fehler. 21 Fälle je Instanz, 0 mit Befund.
- **Titel, Teaser, gerenderter Inhalt, Veröffentlichungszeit, Vor/Zurück-Navigation:** zeichengleich mit dem Stand
  direkt vor der Änderung.
- **og:image:** unverändert das Teaser-Medium, large.
- **Karten** (Kategorie 6 und Dashboard, 7 Breiten): unverändert, 0 Seiten mit Befund.

## Hotfix vom 14.12.2026 eingearbeitet (15.12.2026)

Auftrag: Vorschlag (Patch `loot-and-order-raid-hotfix-2026-12-14.patch`) prüfen und auf Testinstanz und Zielseite
ausrollen.

**Prüfung des Patches** gegen die offizielle Quelle „WoW: Forever Hotfixes – December 14, 2026“
(news.blizzard.com/en-us/article/24315281, am 15.12.2026 abgerufen, neu als `BLZ-1214` in allen drei Quellenlisten):

| Änderung im Guide | Blizzard-Text (14.12.) | Ergebnis |
|---|---|---|
| alle drei: Überblick „Bossbeute (Hotfix 14.12.)“ | „Most gear rewards from raid encounters in Barrow Deeps, Hyjal Summit, and Onyxia’s Lair have been modestly improved“ | gedeckt |
| Well of Sorrow: Fehler PO + Clearcasting behoben | „Fixed an issue that prevented spells from being cast while both Power Overwhelming and Clearcasting are active.“ | gedeckt |
| Well of Sorrow: PO nicht mehr außerhalb der Raidinstanz | „Resolved an issue that allowed Power Overwhelming to be brought outside of raid instances.“ (Abschnitt Spells) | gedeckt |
| Hyjal: Nahkampfstärke der Underdusk Frenzies deutlich gesenkt, ohne Zahl | „Significantly reduced the melee power of the Underdusk Frenzies.“ | gedeckt; dass es die Gruppen bei Gharalis sind, belegt Method („Guarding the pearls are packs of Underdusk Frenzy mobs“), nicht Blizzard |
| Onyxia: kein Hotfix zum Kampf bis 14.12. | auf der Seite keine Einträge vom 12. und 13.12.; „Onyxia“ nur im Beute-Eintrag | gedeckt |
| Hyjal „Hotfixes vom 10., 11. und 14.12.“ | Hyjal-Einträge am 10., 11. und 14.12. | gedeckt |

Nicht hotfixbedingt, aber im Patch: Tiefengrabhügel „hatte … noch niemand besiegt“ → „waren … keine Kills öffentlich
dokumentiert“ (vorsichtigere Aussage, gleiche Datenlage); Hyjal „treffen am härtesten (CC)“ → „Conquest Capped
beschreibt … als besonders gefährlich“. Das Editor-HTML des Patches ist byte-gleich mit der Ausgabe von
`scripts/build-raid-articles.cjs`. Die Grafiken ändern sich nicht (Status, Überblick und Boss-Einleitungen stehen in
keiner Grafik); die bei diesem Lauf neu erzeugten PNG-Dateien wurden verworfen (Kantenglättung, siehe „Dateien“).

**Ausrollen** mit dem neuen Skript `scripts/testenv/update-raid-article-content.cjs`. `create-raid-articles.cjs` mit
`LO_UPDATE=1` kam nicht in Frage: Auf der Zielseite hat der Benutzer „Knochen Werner“ am 15.12.2026 um
11:58–11:59 UTC alle drei Artikel bearbeitet (ACP-Versionsliste) und die Titel gekürzt („Raid-Guide: Tiefengrabhügel“
usw., ohne „(WoW Forever)“). Das alte Skript sucht Artikel über den Titel aus `manifest.json`; es hätte die Artikel
nicht gefunden und neue angelegt, und es überschreibt Titel und Teaser. Das neue Skript ersetzt nur den Inhalt und
speichert nur, wenn der Inhalt auf dem Server dem Stand vor dem Patch entspricht (Gegenprobe gegen den neuen Stand:
bricht an der geänderten Stelle ab).

Einzige Abweichung vom Stand vor dem Patch: In Artikel 2 der Zielseite lag seit der Bearbeitung vom 15.12. ein Link
`<a href="tel:+140156">` um „+ 140–156“ (Schaden je Sekunde bei Amethrax, Telefonnummern-Erkennung). Er wurde mit
`LO_IGNORE_TEL_LINKS=1` beim Vergleich übergangen und beim Speichern entfernt; die Version davor steht in der
Versionsliste des Artikels. Die gekürzten Titel und die Teaser blieben unverändert.
Danach wurden `manifest.json` und der Generator auf die gekürzten Titel umgestellt (Auftrag „Ja“ auf die Frage, die Titel im Manifest anzugleichen); die Teaser waren auf beiden Instanzen schon gleich
dem Manifest (nur lesend geprüft).

| Instanz | Zeit (UTC) | Konto | Artikel | Anfragen |
|---|---|---|---|---|
| Testinstanz | 15.12. 13:32–13:33 | `claude_test` | 3, 4, 5 | 4 POST HTTP 200 (Anmeldung, 3 × Speichern); vorher Probelauf mit 1 POST (Anmeldung) |
| Zielseite | 15.12. 13:37–13:38 | `lao_bot` | 2, 3, 4 | 4 POST HTTP 200; vorher zwei Probeläufe mit je 1 POST, eine Versionsliste je Artikel nur lesend |

Prüfung danach, auf beiden Instanzen gleich:
- **Rücklesen im Editor:** Inhalt gleich der Datei (Medien-ID und Größe, Text, Struktur); Titel, Teaser, Status,
  Veröffentlichungszeit, Kategorie, Artikelbild und Teaser-Bild unverändert.
- **Als Gast** (nur GET, jeder POST gesperrt), 1440 px: HTTP 200; Bilder 3/3, 13/13, 18/18 geladen; Tabellen 2/10/14;
  Spoiler 1/5/13; Textlänge 12 050 / 30 103 / 40 870 Zeichen auf beiden Instanzen; neue Texte vorhanden; Titel,
  Veröffentlichungszeit, og:image und Artikelbild gleich dem Stand vor der Änderung; kein seitliches Scrollen,
  keine Skript- oder HTTP-Fehler. Gesperrt: 1 POST auf der Testinstanz (Hintergrund-Warteschlange).
- **iPhone 13:** HTTP 200, kein seitliches Scrollen, kein `tel:`-Link, keine Fehler.

## Inhalte, Quellen, Rechte

- Texte und Grafiken sind eigene Arbeit. Recherchiert wurde unter anderem bei Blizzard (Ankündigungen, Hotfixes im
  Forum), Method, Warcraft Tavern, Conquest Capped, Talents Forever, Icy Veins, Skycoach und warcraft.wiki.gg. Die
  vollständige Liste (36 / 32 / 15 Einträge, Stand 15.12.2026; vor dem Hotfix-Nachtrag 35 / 31 / 14) steht am Ende jedes
  Artikels.
- Von den Guide-Seiten wurden weder Text noch Bilder übernommen. Für deren Inhalte gibt es keine Lizenz. Sie sind nur
  verlinkt.
- Karten sind schematisch, nicht maßstabsgetreu und keine Spielgrafik.
- Boss- und Fähigkeitsnamen stehen auf Englisch, wie in den meisten Quellen und in den Logs.
- Unsichere Angaben sind im Text gekennzeichnet:
  - „nicht belegt“, „unbestätigt“ oder nur eine Quelle
  - Werte aus Logs vor einem Hotfix
- Für die Bosse 6–8 im Tiefengrabhügel waren bis 14.12.2026, 18:03 UTC, keine Kills öffentlich dokumentiert. Ihre Fähigkeiten stammen nur aus
  den Spieldateien (Talents Forever). Deshalb gibt es dort weder Grafiken noch Rollenhinweise, nur den bekannten Stand.
- Die Inhalte veralten mit jedem Hotfix. Zum Aktualisieren `data/*.js` ändern und neu erzeugen. Bei einem schon
  angelegten Artikel den Inhalt im ACP ersetzen und neue oder geänderte Bilder in der Mediathek austauschen.
