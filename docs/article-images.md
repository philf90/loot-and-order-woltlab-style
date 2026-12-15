# Bildmaße für Artikel

Stand 2026-12-15. Grundlage:

- Code von WoltLab Suite Core 6.2.9 (Commit `a0c961b3…`, gepinnt in `scripts/validate.sh`). Gelesen wurden
  `articleListItems.tpl`, `article.tpl`, `articlePopover.tpl`, `entryCardList.scss`, `entry.scss`, `Media`,
  `ViewableMedia`, `AbstractArticlePage`, `DefaultUploadFileSaveStrategy` und `ImageAdapter` mit GD- und
  Imagick-Adapter.
- Miniaturoptionen im ACP der Zielseite, gelesen 2026-12-15.
- Kartenmaße, gemessen auf Zielseite und Testinstanz als Gast (2026-12-15, beide gleich; siehe
  `content/articles/raids/README.md`).
- Inhaltsspalte der Artikelseite, gemessen auf der Testinstanz als Gast (2026-12-15, Artikel 3–5, Stil 1.0.5). Auf
  der Zielseite nicht gemessen: Dort kann eine andere Seitenleiste die Spalte verändern.

## 1. Wie der Core Bilder verkleinert

Beim Hochladen in die Mediathek erzeugt der Core je Größe eine Miniatur, aber nur, wenn das Original in Breite **oder**
Höhe größer als die Größe ist (`DefaultUploadFileSaveStrategy::generateThumbnails`). Sonst liefert der Core das Original
aus (`Media::getThumbnailLink`). Es wird nie vergrößert (`ImageAdapter::createThumbnail` begrenzt auf die
Originalmaße). Ist das Original höchstens so groß wie „tiny“, entstehen gar keine Miniaturen.

| Größe | Maße (Zielseite) | Seitenverhältnis | Verwendung bei Artikeln |
|---|---|---|---|
| tiny | 144 × 144 (fest im Core) | Zuschnitt auf Quadrat, mittig | Vor/Zurück-Navigation unter dem Artikel (96 px) |
| small | 280 × 210 | eingepasst (`retain_dimensions` = 1) | – |
| medium | 560 × 420 | eingepasst | Teaserbild in Karten und im Artikel-Popover |
| large | 1200 × 900 | eingepasst | Artikelbild über dem Text, `og:image` |

„Eingepasst“ heißt: Das Bild wird verkleinert, bis es in den Rahmen passt, das Seitenverhältnis bleibt. Aus einem
Teaserbild 1555 × 520 entsteht also medium **560 × 187** (an den drei Raid-Teasern nachgeprüft) und large 1200 × 401.

## 2. Teaserbild (Editor: „Teaserbild“)

**Anzeige in Karten** (Kategorie, Artikelliste, Dashboard-Box „Artikel“):

- Quelle: Miniatur medium.
- Immer **150 px hoch**. Die Breite hängt von Seite und Fensterbreite ab:

  | Fenster | 1920 | 1440 | 1280 | 1024 | 768 | 390 | 360 |
  |---|---|---|---|---|---|---|---|
  | Kategorie / Artikelliste | 313 | 313 | 399 | 454 | 340 | 330 | 300 |
  | Dashboard-Box | 477 | 477 | 397 | 452 | 334 | 318 | 288 |

  Werte in CSS-px. Das sichtbare Format reicht also von 1,92 : 1 bis 3,18 : 1.
- CSS: `object-fit: cover; object-position: center`. Alles, was nicht passt, wird gleichmäßig an beiden Seiten
  abgeschnitten.
- Plaketten („Neu“ für angemeldete Benutzer bei ungelesenen Artikeln; für Redakteure „Nicht veröffentlicht“ oder
  „Gelöscht“) liegen 10 px vom linken oberen Kartenrand entfernt.

**Weitere Verwendungen:**

- Vor/Zurück-Navigation: tiny, mittiger quadratischer Ausschnitt, angezeigt als 96 × 96.
- Artikel-Popover: medium. Die Anzeigegröße wurde nicht gemessen.
- `og:image` (Vorschau beim Teilen eines Links): large, aber nur, wenn das Original mindestens 200 × 200 px groß ist
  (`AbstractArticlePage`). Sonst nimmt der Core das Artikelbild.

**Empfehlung: 1200 × 400 px (3 : 1)** oder größer im gleichen Verhältnis. Die Raid-Teaser haben 1555 × 520 px.

- **Breite ≥ 1200 px:** Dann entsteht eine Miniatur large in voller Breite für `og:image`. Medium ist mit 560 px
  Breite schon ab 560 px Originalbreite ausgeschöpft.
- **3 : 1:** liegt mitten im Bereich der Karten. Bei 1200 × 400 bleibt in **jeder** gemessenen Karte sichtbar:
  - x 216–984 und y 11–389, also die mittleren 64 % der Breite und 94 % der Höhe.
  - Wichtiges Motiv und Schrift gehören in diesen Bereich.
- **Oben links frei lassen:** Die Plakette „Neu“ samt 1.0.6-Ring reicht im Bild bis x 344, y 97 (bei 1200 × 400).
  Die Plaketten für Redakteure sind breiter.
- **Mitte für die Navigation:** Der quadratische Ausschnitt der Navigation ist die mittlere Bildfläche, bei
  1200 × 400 also x 400–800.
  - Schrift, die breiter ist, erscheint dort angeschnitten (so bei den Raid-Teasern, 2026-12-15).
  - Die Navigation erscheint nur, wenn es in derselben Kategorie einen Artikel mit echt früherer oder späterer
    Veröffentlichungszeit gibt (`ArticlePage`).
- **Keine Schrift im Bild an den Rändern:** Bei schmalen Karten fehlen links und rechts je 18 % der Breite
  (Befund 2, 2026-12-15).

**Grenze der Schärfe:**

- Die Karte zeigt die Miniatur medium, also 560 × 187 bei 3 : 1. In der breitesten Karte (477 × 150) sind das
  1,17 Bildpixel je CSS-Pixel.
- Bildschirme mit doppelter Pixeldichte bräuchten 2. Das liegt an der ACP-Option „medium“ (560 × 420), nicht an der
  Größe der hochgeladenen Datei.
- Ein Bild 2 : 1 (z. B. 1200 × 600) wäre in schmalen Karten schärfer: 1,87 statt 1,25 Bildpixel je CSS-Pixel bei
  288 × 150. In der 477-px-Karte bliebe davon aber nur 63 % der Höhe sichtbar.

## 3. Artikelbild (Editor: „Bild“)

- Erscheint über dem Text (`article.tpl`, `figure.entry__coverPhoto`), wenn `Media::hasThumbnail('large')` gilt.
- Das ist praktisch immer der Fall: Entweder passt das Original in 1200 × 900, oder es gibt eine Miniatur large. Nur
  wenn das Erzeugen scheitert (z. B. an der Speichergrenze), fehlt das Bild.
- Quelle: Miniatur large, höchstens 1200 × 900.
- CSS (`entry.scss`): `width: 100%; height: auto; max-height: 400px; object-fit: cover`. Das Bild ist so breit wie die
  Inhaltsspalte und höchstens 400 px hoch. Was darüber hinausgeht, wird oben und unten gleichmäßig abgeschnitten.
- Ohne Zuschnitt angezeigt wird ein Bild, wenn **Spaltenbreite ÷ Seitenverhältnis ≤ 400 px** ist.

**Gemessene Inhaltsspalte** (Testinstanz, Gast, 2026-12-15):

- Messung: Breite des Pergamentblatts `.section.entry.article` abzüglich Innenabstand, gleich der Breite von
  `.entry__content`.
- Das Artikelbild wurde im Core-Markup nur im Browser eingesetzt (Graufläche 1200 × 400 und 1200 × 900) und
  gemessen.
- Artikel 3, 4 und 5 ergaben identische Werte.

| Fenster | 1920 | 1440 | 1280 | 1024 | 768 | 390 | 360 |
|---|---|---|---|---|---|---|---|
| Inhaltsspalte (CSS-px) | 1000 | 1000 | 840 | 950 | 714 | 344 | 314 |
| Seitenleiste | rechts, 310 | rechts, 310 | rechts, 310 | darunter | darunter | darunter | darunter |
| Bild 1200 × 400 (3 : 1) angezeigt | 1000 × 333 | 1000 × 333 | 840 × 280 | 950 × 317 | 714 × 238 | 344 × 115 | 314 × 105 |
| Bild 1200 × 900 (4 : 3) angezeigt | 1000 × 400 | 1000 × 400 | 840 × 400 | 950 × 400 | 714 × 400 | 344 × 258 | 314 × 236 |

Folgerungen:

- Die Spalte ist höchstens **1000 px** breit.
- Ohne Zuschnitt bleibt jedes Bild, das **2,5 : 1 oder breiter** ist (1000 ÷ 400).
- Bei 4 : 3 sind auf dem Desktop nur 53 % der Höhe sichtbar (400 von 750 px), bei 16 : 9 sind es 71 %.

**Empfehlung: 1200 × 480 px (2,5 : 1).**

- Das ist die Miniatur large in voller Breite. In der breitesten Spalte wird sie als 1000 × 400 angezeigt
  (1,2 Bildpixel je CSS-Pixel) und nirgends beschnitten.
- Ein 3 : 1-Bild wie die Teaser geht auch: ebenfalls ohne Zuschnitt, nur flacher (höchstens 333 px).
- Die Raid-Guides nutzen ihr Teaser-Banner (3 : 1) seit 2026-12-15 auch als Artikelbild. Gemessen als Gast auf beiden
  Instanzen: angezeigt wie in der Tabelle oben, ohne Zuschnitt (`content/articles/raids/README.md`).

## 4. Bilder im Text

- Die Raid-Guides binden ihre 34 Bilder mit `data-media-size="original"` ein. Das ist das Original, durch das
  Core-CSS auf die Spaltenbreite begrenzt (`global.scss`: `.htmlContent img { max-width: 100%; height: auto }`).
- Breiten: Übersichten 2000 px, Bossgrafiken 1240 px oder 1522 px (`content/articles/raids/images/`).
- Angezeigt werden sie höchstens 1000 px breit (Inhaltsspalte, Abschnitt 3). Die 2000-px-Übersichten reichen
  damit auch für doppelte Pixeldichte.
- Für eingebundene Miniaturen gelten die Größen aus Abschnitt 1.
