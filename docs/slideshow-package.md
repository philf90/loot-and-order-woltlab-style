# Slideshow-Paket „Loot & Order – Artikel-Slideshow“

Achtes WoltLab-Paket (`de.pf90.lootandorder.slideshow`). Auftrag des Inhabers vom 2026-12-27: Die Teaser-Slideshow auf dem Dashboard
soll „die neuesten Artikel und News beinhalten“ und die Box „Neu bei Loot & Order“ ablösen; auf die Frage nach einem Paket, das neue
Artikel und News automatisch übernimmt: „ja“. Grund: „Teaser Slideshow Pro“ (Darkwood.Design, 6.2.2) kennt nur von Hand angelegte
Slides. Quelle `packages/slideshow/`, Build `scripts/build-slideshow.sh`, Ausgabe `dist/slideshow/`.

Stand: **0.1.0 gebaut, lokal getestet und am 2026-12-27 auf Testinstanz und Zielseite installiert.** Veröffentlicht mit PR #79
(`releases/slideshow/0.1.0/`, Tag `slideshow-v0.1.0`). Sichtprüfung auf dem iPhone offen.

## Was das Paket tut

- **Eine Box** „Artikel-Slideshow (Loot & Order)“ im Inhaltsbereich oben auf dem Dashboard, Titel „Neu bei Loot & Order“ / „New at
  Loot & Order“, CSS-Klasse `loSlideshow` (gestaltet ab Stil 1.1.4).
- **Immer aktuell:** Die Box liest bei jedem Aufruf die fünf neuesten Artikel. Es gibt keine Kopien, die veralten; geänderte Titel,
  Bilder und Texte erscheinen sofort, gelöschte Artikel verschwinden und der nächste rückt nach.
- **Alle Kategorien**, also auch „News“. Einschränken, Anzahl (1–10) und Sortierung: ACP → Box bearbeiten.
- **Leserechte wie im Core:** nur Artikel aus Kategorien, die der Besucher lesen darf. Entwürfe, geplante und gelöschte Artikel
  erscheinen für niemanden, auch nicht für Verwalter (die Artikelbox des Core zeigt sie Verwaltern mit Kennzeichnung).
- **Bild:** Artikelbild, sonst Teaserbild, jeweils in der Vorschaugröße „large“ (1200 × 400 statt 2172 × 724; vier Teaserbilder der
  Testinstanz: 678 KB statt 1,69 MB). Ohne Bild das Titelbild des Stils, wie in den Artikelkarten des Core.
- **Text:** Teaser, sonst der Anfang des Artikels; höchstens 180 Zeichen, an einer Wortgrenze gekürzt. Knopf „Artikel lesen“.
- Blog-Artikel sind nicht enthalten.

## Aufbau

- `LootAndOrderArticleSlideshowBoxController` erbt von `ArticleListBoxController` (Core 6.2.9) und ersetzt nur die Ausgabe: das
  Template `boxTeaserSlideshow` des Plugins, dazu dessen Skript und Stylesheet. Kein Quelltext des Plugins im Paket.
- `ArticleSlide` bildet einen Artikel auf die Eigenschaften ab, die das Template liest. Das Template gibt Titel, Text und Bildadresse
  unmaskiert aus, daher maskiert diese Klasse.
- **Voraussetzung:** `de.darkwood-studios.wcf.slideshow` ab 6.2.2. **Vor einem Update des Plugins** auf der Testinstanz prüfen, ob das
  Template neue Variablen verlangt. Wechselgeschwindigkeit und Höhe stellt weiterhin das Plugin ein (gilt für alle Slideshows).
- **Installationsreihenfolge:** Der Core liest Boxen aus der Datenbank, Objekttypen aus einem Zwischenspeicher, den er erst am Ende
  leert. Dazwischen fand eine Anfrage die Box ohne Controller (einmal Fehler 500 in 351 Abrufen). Ein Skript leert den Speicher vor
  `box.xml`, die Box steht in einem eigenen Schritt. Nachgestellt mit 150 ms Pause zwischen beiden Zugriffen, je zwei Installationen: vorher
  24 Treffer, nur mit eigenem Schritt 24, mit Skript und Schritt 0.

## Umstieg auf einer Website

1. Stil 1.1.4 und das Plugin müssen installiert sein, dann dieses Paket installieren. Die Box steht sofort auf dem Dashboard.
2. Box „Neue Artikel (Dashboard)“ deaktivieren.
3. Box „Teaser Slideshow Pro“ mit den von Hand angelegten Slides deaktivieren, sonst stehen zwei Slideshows untereinander.

## Tests

| Prüfung | Ergebnis |
|---|---|
| `article-slide-test.php` (im Build): Maskierung, Kürzen, UTF-8 | 16 von 16 |
| `articles-test.php` (CI `slideshow`): neuer Artikel vorn, Reihenfolge, Leserechte, Entwürfe, Löschen, Maskierung | 16 von 16; Gegenprobe ohne Filter: 1 Fehler wie erwartet |
| derselbe Test mit dem echten Template 6.2.2 (lokal, nicht im Repository) | 16 von 16 |
| `install-window.sh` (CI `slideshow-install`): Abrufe während Deinstallation und Installation | zweimal ohne Fehler |
| PHPStan | 0 Fehler |

Die CI nutzt den Ersatz `tests/slideshow/stub-slideshow/`, weil das Plugin kommerziell ist. Vom Plugin bleiben: kein Pausenknopf, Auswahlbalken ohne Beschriftung für Screenreader.

## 0.1.0 auf der Testinstanz (2026-12-27)

Freigabe des Inhabers: „Ja“ auf die Frage nach Installation und Abschalten der Box „Teaser Slideshow Pro“.

- **Installation (13:50:49–13:53 UTC):** Konto `claude_test`, POST-Abstand 20 s, `step=success`, Paket 25, keine Seitenfehler.
- **Umstieg:** neue Box als Gast und als `claude_test` mit fünf Slides gesehen, danach Box 40 „Teaser Slideshow Pro“ deaktiviert
  (13:53:48). Slider 1 mit den vier Slides ist noch vorhanden, wird aber nicht angezeigt.
- **Anzeige mit echtem Plugin:** Schlafsack, Hyjalgipfel, Tiefengrabhügel, Onyxias Hort und „Willkommen …“ (ohne Artikelbild, mit
  Titelbild des Stils). `check-slideshow-blog.cjs`: 12 Breiten, 471 Prüfungen, 0 Fehler. Selbsttätiger Wechsel bei 390 und 1440 px
  läuft. Nur Chromium.
- **Nicht auf der Testinstanz geprüft:** ein neu angelegter Artikel (nur lokal, `articles-test.php`).

## 0.1.0 auf der Zielseite (2026-12-27)

Freigabe des Inhabers: „Ja“ auf die Frage nach Stil 1.1.4, diesem Paket und dem Abschalten der alten Box.

- **Installation (bis 14:35:46 UTC, nach Stil 1.1.4):** Konto `lao_bot`, POST-Abstand 20 s, `step=success`, Paket 21, keine Seitenfehler, keine
  POST-Antwort 403 oder 5xx. Voraussetzung „Teaser Slideshow Pro“ 6.2.2 war vorhanden (Paket 20).
- **Umstieg:** neue Box als Gast und als `lao_bot` mit fünf Slides gesehen, danach Box 35 „Neue Artikel (Dashboard)“ deaktiviert (14:36:34).
  Box 41 „Teaser Slideshow Pro“ (Position „Hero“) ist aktiv, aber ohne Slides und zeigt nichts; nicht verändert.
- **Nachkontrolle:** `docs/release-notes.md` 1.1.4. Nur Chromium.

## Versionshinweise 0.1.0 (2026-12-27)

Erste Fassung. `de.pf90.lootandorder.slideshow_v0.1.0.tar.gz`, 4467 Byte, SHA-256
`4918ff0be1656b02f526e334f367856c2815b6e0be4077b1a52e56df2bc16dc6`.
