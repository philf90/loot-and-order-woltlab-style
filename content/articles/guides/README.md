# Guides außerhalb der Raids (WoW Forever)

Eigene Artikel für die Artikel-Kategorien unter „Guides“. Aufbau und Regeln wie bei den Raid-Guides
(`content/articles/raids/README.md`): eigene Texte und eigene Grafiken, fremde Seiten nur als Link. Die Dateien sind
**nicht** Teil eines Pakets; sie werden im ACP als Artikel angelegt und sind danach dort frei bearbeitbar.

| Artikel | Datei | Kategorie | Bilder |
|---|---|---|---|
| Guide: Gemütlicher Schlafsack | `gemuetlicher-schlafsack.html` | Einsteiger (ID 4 auf Testinstanz und Zielseite) | 7 im Text, 1 Teaser |

Die Kategorie „Einsteiger“ ist ein Vorschlag (Questreihe ab Stufe 14, Leveling). Zum Ändern in
`data/gemuetlicher-schlafsack.js` `category` (Name wie im ACP) und `categoryID` setzen und neu erzeugen.

## Dateien

| Pfad | Inhalt |
|---|---|
| `data/*.js` | Inhalte je Guide (Texte, Stationen mit Koordinaten, Quests, Quellen). **Nur hier ändern.** |
| `preview/template.html`, `preview/app.js` | Darstellung der Grafiken; aus ihr werden die PNG-Dateien aufgenommen |
| `*.html` | Editor-HTML für WoltLab 6.2.9; Bilder als Platzhalter `{{media:<datei>}}` |
| `images/*.png` | Routenschema (2000 × 708) und je Station eine Koordinatenkarte (2000 × 922), 2× Pixeldichte, 256 Farben |
| `teaser/*-teaser.jpg` | Artikelbild 2172 × 724 (3 : 1), Bild des Projektverantwortlichen, umgewandelt mit `scripts/build-guide-teasers.py` (Abschnitt „Teaser-Bild“) |
| `teaser/*-karte.jpg` | Teaser-Bild für Listen und Karten 2172 × 828: dasselbe Bild mit 52 px dunklem Rand oben und unten (Abschnitt „Teaser-Bild für Karten“) |
| `manifest.json` | Kategorie, Kategorie-ID, Titel, Teaser, Teaser-Bild (`teaserImage`), Artikelbild (`articleImage`) und je Bild Titel, Alternativtext und Bildunterschrift |

Erzeugen: `node scripts/build-guide-articles.cjs` (Playwright mit Chromium, `python3` mit Pillow, Netzzugang zu Google
Fonts für Cinzel und Inter). Zusätzlich entsteht `build/guide-articles/preview.html`. Das Teaser-Bild muss vorher mit
`python3 -I scripts/build-guide-teasers.py <verzeichnis-mit-originalen>` erzeugt sein.

## Gemütlicher Schlafsack (Stand 16.12.2026)

**Recherche:** Method (Roguery, 12.11.2026), Conquest Capped (Sibop, aktualisiert 25.11.2026), wow.gg (Fouren,
aktualisiert 06.11.2026), Warcraft Tavern (Luxrah) und Mein-MMO (12.02.2024, Season of Discovery, nur für deutsche
Objektnamen) gelesen; Questnamen deutsch/englisch und Belohnungen der Quests 79007, 79008, 79192, 79980, 79974, 79975
und 79976 bei Wowhead geprüft. Nicht abrufbar (HTTP 403): Icy Veins, Playnews. Von Warcraft Tavern und Conquest Capped
lag nur der Anfang wörtlich vor; der Rest kam als Zusammenfassung des Abrufwerkzeugs. Angaben nur aus diesen Teilen sind
im Artikel mit der Quelle benannt (z. B. 1.750 und 1.950 EP, Hotfix vom 17.11.2026).

**Koordinaten:** Je Station die Mehrheit der Quellen; Method liefert zwei Nachkommastellen und die Karten-IDs für die
TomTom-Befehle (`#1413` Brachland, `#1436` Westfall, `#1442` Steinkrallengebirge, `#1432` Loch Modan, `#1424`
Vorgebirge des Hügellands). Für das Lager im Steinkrallengebirge weicht Method ab (54,63 / 52,44 statt 40,6 / 52,4);
der Artikel nennt das. Bis 0.36.0 zeigte die Grafik den Punkt gestrichelt; er ist auf Wunsch entfernt (30.12.2026), weil ihn keine Beobachtung in
Forever stützt (ForeverDB.net: Abgaben bei 40,8 / 52,6). Station 6 gilt auf der Karte des Hügellands, nicht des
Arathihochlands (wow.gg beschriftet sein Bild anders).

**Bilder im Text:** Keine Screenshots aus dem Spiel und keine Bilder fremder Seiten. Die Koordinatenkarten zeigen nur
das 0–100-Raster der Zonenkarte mit den Punkten aus den Quellen, keine erfundene Geografie.

## Teaser-Bild (16.12.2026)

Auftrag: „nutze das Bild als Teaser und Artikelbild“ (Freigabelink des Projektverantwortlichen, Titel „Schlafsack-
Questreihe im Mondlicht“). Vorher war eine eigene Grafik vorgesehen (Commit `d0aefa0`), die nie hochgeladen wurde.

- **Herkunft:** mit ChatGPT erzeugtes Bild, im Browser in Originalgröße abgerufen: PNG 2172 × 724 (3 : 1), SHA-256
  `f3bc4112…06f335c0` (vollständig in `scripts/build-guide-teasers.py`). Das Original liegt nicht im Repository.
- **Umwandlung:** unbeschnitten nach JPEG, Qualität 88 (`gemuetlicher-schlafsack-teaser.jpg`, 509 385 Byte, SHA-256
  `7c7d0709…d4182a01`); zwei Läufe byte-gleich.
- **Inhalt:** Lagerplatz mit Schlafsack, Feuer und Wegweiser; unten mittig der Schriftzug „Schlafsack Questreihe“, oben
  mittig „Loot & Order“ mit Wappen (nicht das Original-Logo).
- **Bildzonen** (gemessen im Original, Goldschrift ohne Rahmen): Schriftzug unten x 330–1772, y 430–650; Schriftzug oben
  x 942–1247, y 39–75. Sichtbarer Ausschnitt der Karten (Vorschau medium 560 × 187, 150 px hoch, `object-fit: cover`,
  Breiten aus `docs/article-images.md`): 313 px x 329–1843, 330 px x 288–1884, 477 px y 21–703.
  - In allen Karten ab 313 px Breite sind beide Schriftzüge vollständig.
  - **Befund (kosmetisch):** Bei 360 px Fensterbreite (Karten 300 und 288 px, sichtbar ab x 361 bzw. 390) fehlen links
    31 bzw. 60 Bildpixel, also etwa 6 bzw. 12 CSS-Pixel vom „S“ in „Schlafsack“. **Behoben** mit eigenem Teaser-Bild
    für Karten (Abschnitt „Teaser-Bild für Karten“).
  - Die Plakette „Neu“ (oben links) liegt über Landschaft, nicht über Schrift.
- **Artikelbild:** 3 : 1 wird in der höchstens 1000 px breiten Spalte ohne Zuschnitt gezeigt (`docs/article-images.md`).

Die Grafiken im Text wurden nach dem Wechsel nicht ersetzt: Ein neuer Lauf des Generators ergab bei gleichem Inhalt
andere PNG-Dateien (Kantenglättung; höchstens 0,03 % der Pixel um mehr als 8/255 abweichend), weil die Vorschau ohne
Teaser-Grafik die Elemente an anderer Stelle aufnimmt. Die Dateien im Repository sind die hochgeladenen.

**Nicht im Spiel geprüft:** deutsche Objektnamen (nur deutschsprachige Guides), Name der 12-Platz-Tasche (Wowhead
„Stabile Vesperdose“, Method „Old Toolbox“), Zustand des Beta-Fehlers mit männlichen Nachtelfen am Thoradinswall.

## Prüfungen (16.12.2026)

- **Eingabefilter:** `php scripts/check-raid-articles.php "$(scripts/ci/setup-wcf.sh)" content/articles/guides/*.html`
  (das Skript prüft beliebige Artikeldateien): 281 Elemente (vor der Liste „Auf einen Blick“ 283), 7 Mediathek-Bilder, Text unverändert, keine Verluste,
  Tabellen in Ordnung, Exit 0. Die Raid-Guides danach unverändert ebenfalls Exit 0.
- **Elemente:** nur `h2`–`h3`, `p`, `ul`, `strong`, `em`, `a`, Tabellen mit `thead`/`th`, `figure class="image"` mit
  Mediathek-`img`, `woltlab-spoiler`; keine `style`-Attribute, kein `<code>`, kein `<small>`.
- **Alternativtexte und Titel:** alle höchstens 255 Zeichen (Generator bricht sonst ab); längster 250, Teaser-Bild 253.
- **Formular:** `ArticleAddForm` (6.2.9, Commit aus `scripts/validate.sh`) begrenzt die Länge des Teasers nicht.
- **Reproduzierbar:** zweiter Lauf des Generators byte-gleich (md5 aller 10 Ausgabedateien, Stand mit eigener
  Teaser-Grafik; zum Stand danach siehe „Teaser-Bild“).
- **Darstellung:** Artikel-HTML lokal mit den Bildern bei 1000 px und 390 px gerendert, 7/7 Bilder geladen. Nicht in
  einer WoltLab-Instanz geprüft (kein Editor-Roundtrip, keine Artikelseite).

## Anlegen

Mit `scripts/testenv/create-raid-articles.cjs` und `LO_ARTICLE_DIR` (nur mit Freigabe des Projektverantwortlichen, erst
Testinstanz, dann Zielseite):

```sh
LO_ARTICLE_DIR=content/articles/guides WSC_ADMIN_USER=claude_test WSC_ADMIN_PASSWORD="$WSC_TEST_ADMIN_PASSWORD" \
  LO_POST_GAP_MS=20000 node scripts/testenv/create-raid-articles.cjs https://woltlab.pf90.de gemuetlicher-schlafsack
```

Das Skript öffnet „Artikel hinzufügen“ mit `categoryID` aus dem Manifest, prüft, dass das Formular „Einsteiger“ zeigt,
legt den Artikel unveröffentlicht an und setzt das Teaser-Banner als Teaser- und Artikelbild. Medien-IDs:
`build/guide-articles/media-<host>.json`. Acht Bilder kosten je drei POST-Anfragen, dazu Anmeldung und Speichern: etwa
26, mit 20 s Abstand rund 9 Minuten.

## Stand auf der Testinstanz (16.12.2026)

Auftrag: „Ja, erst Testinstanz, dann Zielseite“ (Angebot: unveröffentlicht anlegen und prüfen). Konto `claude_test`,
`LO_POST_GAP_MS=20000`, alle POST-Anfragen HTTP 200 bzw. Upload erfolgreich, keine WAF-403. Zeiten UTC.

| Zeit | Schritt | Ergebnis |
|---|---|---|
| 14:32–14:39 | erster Lauf | Medien 40–46 (7 Grafiken) hochgeladen und beschrieben; Abbruch vor dem Teaser, weil die eigene Teaser-Grafik inzwischen durch das Bild des Inhabers ersetzt war (Abschnitt „Teaser-Bild“); kein POST für den Teaser |
| 14:40–14:41 | zweiter Lauf | 7 Medien erkannt und byte-gleich, Medium 47 (Teaser-JPEG) hochgeladen und beschrieben, **Artikel 6** angelegt (6 POST) |
| 14:43 | `LO_UPDATE=1` | Inhalt mit Liste „Auf einen Blick“ statt Faktentabelle gespeichert (2 POST); Grund unten |

**Prüfung nur lesend** (jede POST-Anfrage außer der Anmeldung blockiert; Skript im Sitzungsverzeichnis, nicht im
Repository):

- **Editor:** Titel und Teaser gleich `manifest.json`, Kategorie „Einsteiger“, Status 0 (nicht veröffentlicht),
  Artikel- und Teaser-Bild = Medium 47, Text gleich der Datei (ohne Leerraum verglichen), Medien 40–46 vollständig und
  in Reihenfolge, alle Größe `large`, 2 Spoiler, 2 Tabellen.
- **Medien:** alle 8 ausgelieferten Dateien byte-gleich mit den lokalen (SHA-256).
- **Artikelseite angemeldet, 1440 px und iPhone 13:** HTTP 200, Artikelbild über dem Text, Bilder 7/7 geladen, jedes
  mit Alternativtext und Lightbox-Link, 2 Tabellen mit Kopf `rgb(216,188,148)` auf `rgb(36,34,34)`, beide Spoiler mit
  Beschriftung, kein seitliches Scrollen, keine Skript- oder HTTP-Fehler. Gesperrt nur einmal die
  Hintergrund-Warteschlange (iPhone, erster Lauf der Prüfung).
- **Befund und Korrektur:** Der Core setzt automatisch ein Inhaltsverzeichnis rechts neben den Textanfang. Die
  Faktentabelle mit sechs Spalten stand daneben und war bei 1440 px rechts abgeschnitten („Buffda…“, scrollbar). Seit
  Commit „Fakten als Liste statt Tabelle“ eine Liste; nach dem Speichern geprüft wie oben.
- `strong` erscheint mit Schriftstärke 600 (Inter), wie in den Raid-Guides (Artikel 3 verglichen); Stilvorgabe.

## Stand auf der Zielseite (16.12.2026)

Gleicher Auftrag. Konto `lao_bot`, `LO_POST_GAP_MS=20000`, 14:44–14:53 UTC, mit dem Stand nach der Liste „Auf einen
Blick“: 26 POST-Anfragen (Anmeldung, je Bild Upload und zweimal Beschreiben, Speichern), alle HTTP 200 bzw. Upload
erfolgreich, keine WAF-403. Die IDs weichen von der Testinstanz ab.

| Instanz | Artikel | Medien im Text | Teaser- und Artikelbild | Status |
|---|---:|---|---:|---|
| Testinstanz | 6 | 40–46 | 47 (ab 15:18 UTC nur Artikelbild, Teaser-Bild 48) | veröffentlicht 16.12.2026 (unten) |
| Zielseite | 5 | 38–44 | 45 (ab 15:20 UTC nur Artikelbild, Teaser-Bild 46) | veröffentlicht 16.12.2026 (unten) |

Prüfung nur lesend wie auf der Testinstanz, Ergebnis gleich: Editor (Titel, Teaser, Kategorie „Einsteiger“, Status 0,
Bilder, Text, Medien in Reihenfolge, Größe `large`), 8/8 Medien byte-gleich, Artikelseite angemeldet bei 1440 px und
iPhone 13 mit Artikelbild, Bildern 7/7 mit Alternativtext und Lightbox, 2 Tabellen, 2 Spoilern, ohne seitliches
Scrollen, Skript- oder HTTP-Fehler; keine Anfrage gesperrt. Als Gast: Artikel 5 HTTP 403 (nicht veröffentlicht).

## Veröffentlicht (16.12.2026)

Auftrag: „Ja, erst Testinstanz, dann Zielseite veröffentlichen“. Mit `scripts/testenv/publish-articles.cjs`
(Core-Aktion `ArticleAction::publish`, wie der Knopf „Veröffentlichen“; Inhalt unverändert, Beobachter der Kategorie
werden vom Core benachrichtigt, nicht geprüft wie viele), je eine Anmeldung und eine Anfrage, beide HTTP 200, keine
Seitenfehler.

| Instanz | Artikel | Zeit (UTC) | Konto |
|---|---:|---|---|
| Testinstanz | 6 | 15:05:44 | `claude_test` |
| Zielseite | 5 | 15:08:20 | `lao_bot` |

**Prüfung als Gast danach** (nur GET, jede POST-Anfrage blockiert), auf beiden Instanzen gleich:

- **Artikelseite, 1440 px und iPhone 13:** HTTP 200, Brotkrumen „Artikel › Guides › Einsteiger“, kein Hinweis
  „nicht veröffentlicht“, Artikelbild 1200 × 400 (large) angezeigt mit 1000 × 333 bzw. 344 × 115 px ohne Zuschnitt,
  `og:image` = Teaser-Medium in Größe large, Bilder 7/7 mit Alternativtext und Lightbox, kein seitliches Scrollen,
  keine Skript- oder HTTP-Fehler.
- **Karten:** Kategorie „Einsteiger“, Artikelliste und Dashboard bei 1920/1440/1280/1024/768/390/360 px, 21 Aufrufe je
  Instanz, jeweils Karte mit Titel und Teaser-Bild (medium 560 × 187, geladen) in 288–477 × 150 px, wie in
  `docs/article-images.md` gemessen; kein seitliches Scrollen, keine Skriptfehler. Gesperrt wurde nur die
  Hintergrund-Warteschlange (Testinstanz 1-mal, Zielseite 3-mal).
- **Sichtprüfung der Karten:** bei 1920 px (477 px) beide Schriftzüge vollständig; in der 288-px-Karte (Dashboard bei
  360 px) ist das „S“ links knapp angeschnitten, wie im Abschnitt „Teaser-Bild“ vorhergesagt (danach behoben, nächster
  Abschnitt).
- **Vor/Zurück-Navigation:** erscheint nicht, weil der Guide der einzige Artikel in „Einsteiger“ ist (`ArticlePage`
  sucht nur in derselben Kategorie). Kein Fehler.
- Plakette „Neu“ (nur für angemeldete Benutzer) nicht geprüft.

## Teaser-Bild für Karten (16.12.2026)

Auftrag: „Verschieb das Teaser-Bild, damit das S nicht abgeschnitten wird“.

**Warum Verschieben allein nicht reicht:** Karten zeigen das Bild 150 px hoch mit `object-fit: cover`. In der
schmalsten Karte (288 × 150, Verhältnis 1,92) ist darum nur ein Ausschnitt von 1,92 × Bildhöhe sichtbar, beim Original
1,92 × 724 = 1390 px. Der Schriftzug ist 1442 px breit (x 330–1772) und damit breiter als jeder mögliche Ausschnitt;
mittig verschoben fehlten links und rechts noch je etwa 26 px. Mehr Breite wird nur sichtbar, wenn das Bild höher wird.

**Lösung:** eigenes Teaser-Bild `gemuetlicher-schlafsack-karte.jpg`, 2172 × 828: das Original unverändert und
unskaliert, oben und unten je 52 px Rand in der Farbe des schon vorhandenen dunklen Außenrands (Mittel der obersten
8 Zeilen: RGB 10/8/7; verwendet 10/8/6). Erzeugt von `scripts/build-guide-teasers.py`, zwei Läufe byte-gleich
(SHA-256 `19bda727…219bd0e9`, 510 671 Byte).

- Sichtbar in der 288-px-Karte: 1,92 × 828 = 1590 px, x 291–1881; Abstand des „S“ zum Rand 39 Bildpixel = 7 CSS-px.
- In der 477-px-Karte (Verhältnis 3,18) bleiben 683 px der Höhe sichtbar (y 73–756): Der Rand ist dort ganz
  abgeschnitten, beide Schriftzüge liegen innerhalb (y 91–127 und 432–717).
- In den Karten 288–340 px erscheint der Rand als dunkler Streifen von etwa 9 CSS-px oben und unten.
- Der Schriftzug wird in diesen Karten entsprechend kleiner (Faktor 724/828 = 0,87).
- **Artikelbild** über dem Text bleibt das Original 3 : 1 (`gemuetlicher-schlafsack-teaser.jpg`, Medium 47 bzw. 45).
  Es wird in der Spalte ohne Zuschnitt gezeigt, ein Rand hätte dort nur einen Balken ergeben. Dafür hat
  `manifest.json` jetzt `articleImage`. `scripts/testenv/create-raid-articles.cjs` setzt `imageID` auf
  `articleImage`, sonst wie bisher auf das Teaser-Bild; für die Raids ändert sich nichts.
- `og:image` (Vorschau beim Teilen) kommt vom Teaser-Bild und zeigt damit die Fassung mit Rand.

**Umsetzung** mit `LO_UPDATE=1` und `LO_ARTICLE_DIR=content/articles/guides`: Upload, zweimal Beschreiben,
Speichern des Artikels mit `teaserImageID` = neues Medium. Status, Kategorie und Inhalt bleiben gleich; die 8
vorhandenen Medien wurden nur per GET verglichen (byte-gleich, nicht ersetzt).

| Instanz | Artikel | neues Medium | Zeit (UTC) | POST |
|---|---:|---:|---|---|
| Testinstanz | 6 | 48 | 15:16–15:18 | Anmeldung, Upload, 2× Beschreiben, Speichern; alle HTTP 200 |
| Zielseite | 5 | 46 | 15:20 | gleiche Schritte, alle erfolgreich (das Skript bricht sonst ab) |

**Prüfung danach**, auf beiden Instanzen gleich:

- **Editor:** Status 1 (veröffentlicht), Kategorie „Einsteiger“, Artikelbild = Medium 47 bzw. 45, Teaser-Bild = 48 bzw.
  46, Text unverändert, 9/9 Medien byte-gleich mit dem Repository.
- **Als Gast:** Artikelseite bei 1440 px und iPhone 13 HTTP 200, Artikelbild 1200 × 400 (Original) mit 1000 × 333 bzw.
  344 × 115 px angezeigt, Bilder 7/7 mit Alternativtext und Lightbox, `og:image` = neues Medium (large).
- **Karten:** alle 21 Aufrufe je Instanz (Kategorie, Artikelliste, Dashboard bei 1920 bis 360 px) zeigen das neue
  Medium in medium 560 × 213, geladen, 288–477 × 150 px, kein seitliches Scrollen, keine Skriptfehler. Gesperrt nur die
  Hintergrund-Warteschlange (Zielseite 2-mal bei 360 px).
- **Sichtprüfung** (Bildschirmfotos der Karten bei 360 px, 288 und 300 px breit, und bei 1920 px, 477 px breit):
  „Schlafsack Questreihe“ und „Loot & Order“ vollständig. Auf dem Bildschirmfoto der Kategorie bei 360 px liegt die
  fixierte Kopfleiste der Seite über dem oberen Kartenrand, das kommt vom Bildschirmfoto der Seite, nicht vom Bild.
- Die bisherigen Teaser-Medien 47 bzw. 45 bleiben als Artikelbild in Gebrauch; kein Medium ist verwaist.
