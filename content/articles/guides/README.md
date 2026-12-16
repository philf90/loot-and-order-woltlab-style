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
| `teaser/*-teaser.png` | Teaser- und Artikelbild 2400 × 800 (3 : 1), eigene Grafik |
| `manifest.json` | Kategorie, Kategorie-ID, Titel, Teaser, Teaser-Bild und je Bild Titel, Alternativtext und Bildunterschrift |

Erzeugen: `node scripts/build-guide-articles.cjs` (Playwright mit Chromium, `python3` mit Pillow, Netzzugang zu Google
Fonts für Cinzel und Inter). Zusätzlich entsteht `build/guide-articles/preview.html`.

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
der Artikel nennt das und zeigt den Punkt gestrichelt. Station 6 gilt auf der Karte des Hügellands, nicht des
Arathihochlands (wow.gg beschriftet sein Bild anders).

**Bilder:** Keine Screenshots aus dem Spiel und keine Bilder fremder Seiten. Die Koordinatenkarten zeigen nur das
0–100-Raster der Zonenkarte mit den Punkten aus den Quellen, keine erfundene Geografie. Das Teaser-Bild hält die Zonen aus
`docs/article-images.md` ein: Motiv in x 216–984 (bei 1200 × 400), oben links frei für Plaketten.

**Nicht im Spiel geprüft:** deutsche Objektnamen (nur deutschsprachige Guides), Name der 12-Platz-Tasche (Wowhead
„Stabile Vesperdose“, Method „Old Toolbox“), Zustand des Beta-Fehlers mit männlichen Nachtelfen am Thoradinswall.

## Prüfungen (16.12.2026)

- **Eingabefilter:** `php scripts/check-raid-articles.php "$(scripts/ci/setup-wcf.sh)" content/articles/guides/*.html`
  (das Skript prüft beliebige Artikeldateien): 283 Elemente, 7 Mediathek-Bilder, Text unverändert, keine Verluste,
  Tabellen in Ordnung, Exit 0. Die Raid-Guides danach unverändert ebenfalls Exit 0.
- **Elemente:** nur `h2`–`h3`, `p`, `ul`, `strong`, `em`, `a`, Tabellen mit `thead`/`th`, `figure class="image"` mit
  Mediathek-`img`, `woltlab-spoiler`; keine `style`-Attribute, kein `<code>`, kein `<small>`.
- **Alternativtexte und Titel:** alle höchstens 255 Zeichen (Generator bricht sonst ab); längster 250.
- **Formular:** `ArticleAddForm` (6.2.9, Commit aus `scripts/validate.sh`) begrenzt die Länge des Teasers nicht.
- **Reproduzierbar:** zweiter Lauf des Generators byte-gleich (md5 aller 10 Ausgabedateien).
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
`build/guide-articles/media-<host>.json`. Acht Bilder kosten je drei POST-Anfragen, dazu Anmeldung und Speichern: etwa 26, mit 20 s Abstand rund 9 Minuten.
Bisher nicht ausgeführt.
