# Slideshow-Paket „Loot & Order – Artikel-Slideshow“

Achtes WoltLab-Paket (`de.pf90.lootandorder.slideshow`). Auftrag des Inhabers vom 2026-12-27: Die Teaser-Slideshow auf dem Dashboard
soll „die neuesten Artikel und News beinhalten“ und die Box „Neu bei Loot & Order“ ablösen; auf die Frage nach einem Paket, das neue
Artikel und News automatisch übernimmt: „ja“. Grund: „Teaser Slideshow Pro“ (Darkwood.Design, 6.2.2) kennt nur von Hand angelegte
Slides. Quelle `packages/slideshow/`, Build `scripts/build-slideshow.sh`, Ausgabe `dist/slideshow/`.

Stand: **0.1.0 gebaut, lokal getestet und am 2026-12-27 auf Testinstanz und Zielseite installiert.** Veröffentlicht mit PR #79
(`releases/slideshow/0.1.0/`, Tag `slideshow-v0.1.0`). Sichtprüfung auf dem iPhone 2026-12-27: Abstand des Knopfs
(Stil 1.1.5) und Höhe je Slide (0.2.0). **0.2.1 veröffentlicht mit PR #81 und auf
Testinstanz und Zielseite installiert**, Abnahme auf dem iPhone 2026-12-27: „Passt jetzt“.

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
- **Höhe je Slide (ab 0.2.0):** Die Box ist so hoch wie der gezeigte Slide. Größer wird sie beim Wechsel, kleiner erst 0,4 s danach, wenn der
  höhere Slide aus dem Bild ist; jeweils 0,3 s. **Folge:** Der Inhalt darunter rückt bei jedem Wechsel zwischen verschieden hohen Slides mit
  (alle 5 s; bei 390 px bis 47 px). Ist die Slideshow aus dem Bild gescrollt, bleibt die Höhe stehen. Ohne JavaScript sind alle Slides so
  hoch wie der höchste, bei „weniger Bewegung“ stehen sie wie bisher ohne Wechsel nebeneinander.

## Aufbau

- `LootAndOrderArticleSlideshowBoxController` erbt von `ArticleListBoxController` (Core 6.2.9) und ersetzt nur die Ausgabe: das
  Template `boxTeaserSlideshow` des Plugins, dazu dessen Skript und Stylesheet. Kein Quelltext des Plugins im Paket.
- `js/lootandorder/slideshow.js` (ab 0.2.0) liest den gezeigten Slide am Auswahlbalken ab (`.slideshowProItemIndicator > .active`) und setzt
  die Höhe der Liste. Das Skript des Plugins bleibt unberührt. **Nach Änderungen auch in WebKit prüfen.**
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
| `articles-test.php` (CI `slideshow`): neuer Artikel vorn, Reihenfolge, Leserechte, Entwürfe, Löschen, Maskierung, Skript | 17 von 17 (0.2.0); Gegenprobe ohne Filter: 1 Fehler wie erwartet |
| derselbe Test mit dem echten Template 6.2.2 (lokal, nicht im Repository) | 16 von 16 (0.1.0) |
| `install-window.sh` (CI `slideshow-install`): Abrufe während Deinstallation, Installation und Update von 0.1.0 | ohne Fehler |
| `check-slideshow-blog.cjs` mit `LO_SCRIPT` auf der Testinstanz (Stil 1.1.5, echtes Plugin, nur lesend): Höhe je Slide, Stillstand außerhalb des Bilds, Tastatur, Fensterbreite, reduzierte Bewegung | 12 Breiten, 574 Prüfungen, 0 Fehler; Gegenprobe ohne Stillstand: 9 Fehler wie erwartet. Chromium |
| `check-slideshow-webkit.py` (WebKitGTK 2.52, Engine von Safari; Testinstanz, nur lesend): gezeigter Slide und Höhe nach 12 Klicks, selbsttätiger Wechsel, andere Breite | 0.2.1 bei 447, 900 und 1280 px je 38 Prüfungen, 0 Fehler; Gegenprobe 0.2.0: 6 Fehler wie erwartet |
| PHPStan | 0 Fehler |

Die CI nutzt den Ersatz `tests/slideshow/stub-slideshow/`, weil das Plugin kommerziell ist. Vom Plugin bleiben: kein Pausenknopf, Auswahlbalken ohne Beschriftung für Screenreader.

## 0.1.0 auf der Testinstanz (2026-12-27)

Freigabe des Inhabers: „Ja“ auf die Frage nach Installation und Abschalten der Box „Teaser Slideshow Pro“.

- **Installation (13:50:49–13:53 UTC):** Konto `claude_test`, POST-Abstand 20 s, `step=success`, Paket 25, keine Seitenfehler.
- **Umstieg:** neue Box als Gast und als `claude_test` mit fünf Slides gesehen, danach Box 40 „Teaser Slideshow Pro“ deaktiviert
  (13:53:48). Slider 1 mit den vier Slides am selben Tag gelöscht, ebenso der Testblog der Stilprüfung.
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

## 0.2.0 auf der Testinstanz (2026-12-27)

Freigabe des Inhabers: „Ja“. Konto `claude_test`, POST-Abstand 20 s, `step=success` 15:10:29 UTC, Paket 25, keine Seitenfehler; 587 Prüfungen in
Chromium ohne Fehler. **Rückmeldung vom iPhone (Bildschirmfoto):** Höhe wechselt weich, „sehr gut“, aber bei Balken 5 steht noch Slide 4 da,
mit der Höhe von Slide 5. Ursache und Behebung: 0.2.1.

## 0.2.1 auf Testinstanz und Zielseite (2026-12-27)

- **Testinstanz (Freigabe „Ja“):** `step=success` 15:28:23 UTC; Chromium 587, WebKitGTK drei Breiten je 38 Prüfungen, 0 Fehler.
- **Zielseite (Freigabe „Danach Installation auf dem Live System“):** Paket 21: 0.1.0 → 0.2.1 nach Stil 1.1.5, `step=success` 15:47:17 UTC, keine
  Seitenfehler, keine POST-Antwort 403 oder 5xx; Startseite während der Installation durchgehend HTTP 200. Nachkontrolle: Chromium 574
  Prüfungen, WebKitGTK bei 447 und 1280 px je 38, 0 Fehler; 16 Seiten bei 390 und 1440 px als Gast und als `lao_bot`, 64 Ansichten
  HTTP 200, kein Querscrollen, 0 Skriptfehler.

## Versionshinweise 0.2.1 (2026-12-27)

- **Behoben: In Safari blieb der vorige Slide stehen, wenn der nächste höher ist.** Ändert sich während des Gleitens das Layout, rastet WebKit wegen
  `scroll-snap` (Plugin) sofort am nächstgelegenen Slide ein. In WebKitGTK 2.52 nachgestellt: 0.2.0 vier von vier Wechseln zu Slide 5
  falsch, ohne Einrasten keiner. Das Skript schaltet das Einrasten ab und richtet den Slide selbst aus (Fensterbreite, Tastatur, spätestens
  1,5 s nach dem Wechsel).
- **Update-Weg:** aus `0.*`.
- `de.pf90.lootandorder.slideshow_v0.2.1.tar.gz`, 6293 Byte, SHA-256
  `ecfc719dc0989c3a836286c677aa3ea731266c7ff3c4512d3c2b6f782a8b8744`.

## Versionshinweise 0.2.0 (2026-12-27, nur Testinstanz, nicht veröffentlicht)

- Die Höhe der Slideshow folgt dem gezeigten Slide (Wunsch des Inhabers vom 2026-12-27: „Bitte auch bewusst die Höhe je slide wechseln“).
- Empfohlen mit Stil 1.1.5: Mit 1.1.4 folgt die Höhe auch, der Text ist mobil aber nicht auf vier Zeilen begrenzt.

## Versionshinweise 0.1.0 (2026-12-27)

Erste Fassung. `de.pf90.lootandorder.slideshow_v0.1.0.tar.gz`, 4467 Byte, SHA-256
`4918ff0be1656b02f526e334f367856c2815b6e0be4077b1a52e56df2bc16dc6`.
