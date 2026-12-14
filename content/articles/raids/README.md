# Raid-Guides für „Dungeons & Raids“ (WoW Forever)

Drei eigene Artikel für die Artikel-Kategorie „Dungeons & Raids“ (Entscheidung E10 in `docs/raids-plan.md`: eigene
Artikel, externe Seiten nur als Link). Stand der Inhalte: 14.12.2026, fünf Tage nach dem Start der Raids am 09.12.2026.

| Artikel | Datei | Bosse | Bilder |
|---|---|---|---|
| Raid-Guide: Tiefengrabhügel (WoW Forever) | `tiefengrabhuegel.html` | 8 (5 mit Taktik, 3 hinter der verschlossenen Tür nur mit Stand) | 13 |
| Raid-Guide: Hyjalgipfel (WoW Forever) | `hyjalgipfel.html` | 13 | 18 |
| Raid-Guide: Onyxias Hort (WoW Forever) | `onyxias-hort.html` | 1 | 3 |

Je Boss: Ablauf, Aufstellungskarte und/oder Phasen- bzw. Zeitleiste, Prioritäten, Fähigkeiten mit Gegenmaßnahme,
„Kurz für deine Rolle“ (Tank, Heiler, Schaden), Abweichungen zwischen den Quellen (Spoiler), Quellen. Am Ende jedes
Artikels steht die Quellenliste.

Die Dateien sind **nicht** Teil eines Pakets. Sie werden im ACP als Artikel angelegt und sind danach dort frei
bearbeitbar (wie die übrigen Inhalte unter `content/`).

## Dateien

| Pfad | Inhalt |
|---|---|
| `data/*.js` | Inhalte je Raid (Texte, Fähigkeiten, Rollen, Kartenelemente, Quellen). **Nur hier ändern.** |
| `preview/template.html`, `preview/app.js` | Darstellung der Vorschau; aus ihr werden die Grafiken aufgenommen |
| `*.html` | Editor-HTML für WoltLab 6.2.9; Bilder als Platzhalter `{{media:<datei>}}` |
| `images/*.png` | 34 Grafiken (Übersicht, Karten, Phasen, Zeitleisten), 2× Pixeldichte, auf 256 Farben reduziert, zusammen 1,5 MB |
| `manifest.json` | Kategorie, Titel, Teaser, Artikelbild und je Bild der Alternativtext |

Erzeugen: `node scripts/build-raid-articles.cjs`. Das Skript braucht Playwright mit Chromium, `python3` mit Pillow und
Netzzugang zu Google Fonts (Cinzel, Inter in den Grafiken). Zusätzlich schreibt es `build/raid-articles/preview.html`.
Ein zweiter Lauf am 14.12.2026 ergab byte-gleiche Dateien (md5 aller 38 Ausgabedateien unverändert).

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

- `h2`–`h4`, `p`, `ul`/`ol`, `strong`, `em`, `small`, `a`
- Tabellen mit `thead`/`th`; Zwischenüberschriften als `td colspan="4"`
- `figure class="image"` mit `img class="woltlabSuiteMedia" data-media-id data-media-size="original"`
- `woltlab-spoiler data-label`

Es gibt keine `style`-Attribute. Inline-Bilder ohne Mediathek würde der Core ohne die BBCode-Berechtigung `[img]`
entfernen (`HtmlInputNodeImg`). Deshalb laufen alle Bilder über die Mediathek.

**Nicht geprüft** (geht nur auf einer Instanz):

- ob das Modell von CKEditor 5 beim Einfügen (`setHtml`) etwas verändert, vor allem Abbildungen, Spoiler, `colspan` und `h4`
- die Darstellung im Stil Loot & Order auf Desktop und Telefon
- der Upload in die Mediathek

## Anlegen (erst nach Freigabe)

Die Reihenfolge ist: zuerst die Testinstanz, dann nach eigener Freigabe die Zielseite. Kategorie „Dungeons & Raids“ hat
auf beiden die ID 6 (`docs/guild-forum-structure.md`; angelegt mit `create-article-categories.cjs`).

1. **Mediathek:** Alle PNGs aus `images/` hochladen, jeweils mit dem Titel und Alternativtext aus `manifest.json`. Der
   Upload nimmt `image/png` an (`DefaultUploadFileSaveStrategy` 6.2.9). Die vergebene Medien-ID je Datei notieren.
2. **HTML vorbereiten:** In der Artikeldatei jedes `{{media:<datei>}}` durch die zugehörige Medien-ID ersetzen.
3. **ACP → Inhalte → Artikel → Artikel hinzufügen** (einsprachig):
   - Kategorie: „Dungeons & Raids“.
   - Titel und Teaser aus `manifest.json`.
   - Bild: `<raid>-uebersicht.png` (Feld `imageID[0]`).
   - Inhalt im Editor `content0` über `getCkeditorById('content0').setHtml(html)`. Das ist die Core-API aus
     `WoltLabSuite/Core/Component/Ckeditor`; Einfügen über die Zwischenablage würde Struktur verlieren.
   - Veröffentlichung: zuerst „nicht veröffentlicht“ (`publicationStatus` 0).
   - Abstand zwischen zwei Absendungen wie bei den bisherigen Skripten mindestens 20 s (`LO_POST_GAP_MS=20000`).
4. **Prüfen:**
   - Artikel im Editor erneut öffnen und mit der Datei vergleichen (Bilder, Spoiler, Tabellen, Überschriften).
   - Ansicht im Stil auf 1440 px und iPhone-Emulation; Bilder in Originalgröße und Lightbox; Links der Quellen.
   - Danach veröffentlichen.
5. **Optional:** In den Raid-Vorlagen (Paket Raids, `docs/raids-package.md`) den jeweiligen Artikel als Guide-Artikel
   eintragen.

Ein Anlage-Skript (`scripts/testenv/`) gibt es noch nicht. Es wird erst geschrieben, wenn ein Zugang zur Testinstanz
vorliegt und Schritt 3 dort einmal geprüft ist.

## Inhalte, Quellen, Rechte

- Texte und Grafiken sind eigene Arbeit. Recherchiert wurde unter anderem bei Blizzard (Ankündigungen, Hotfixes im
  Forum), Method, Warcraft Tavern, Conquest Capped, Talents Forever, Icy Veins, Skycoach und warcraft.wiki.gg. Die
  vollständige Liste (35 / 30 / 14 Einträge) steht am Ende jedes Artikels.
- Von den Guide-Seiten wurden weder Text noch Bilder übernommen. Für deren Inhalte gibt es keine Lizenz. Sie sind nur
  verlinkt.
- Karten sind schematisch, nicht maßstabsgetreu und keine Spielgrafik.
- Boss- und Fähigkeitsnamen stehen auf Englisch, wie in den meisten Quellen und in den Logs.
- Unsichere Angaben sind im Text gekennzeichnet:
  - „nicht belegt“, „unbestätigt“ oder nur eine Quelle
  - Werte aus Logs vor einem Hotfix
- Die Bosse 6–8 im Tiefengrabhügel hatte bis 14.12.2026, 18:03 UTC, niemand besiegt. Ihre Fähigkeiten stammen nur aus
  den Spieldateien (Talents Forever). Deshalb gibt es dort weder Grafiken noch Rollenhinweise, nur den bekannten Stand.
- Die Inhalte veralten mit jedem Hotfix. Zum Aktualisieren `data/*.js` ändern und neu erzeugen. Bei einem schon
  angelegten Artikel den Inhalt im ACP ersetzen und neue oder geänderte Bilder in der Mediathek austauschen.
