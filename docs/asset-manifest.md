# Asset manifest — final preparation revision 09

Files included in the archive; GitHub upload pending. Original logo and mockup byte-identical to initial files. Logo derivatives are AI-reinterpreted, not pixel-identical. Runtime WebP logo and decoration variants recompressed at quality 90 with unchanged alpha; visual approval pending. Textures retained lossless. Fonts and WoltLab base export not included.

| Path | Dimensions | Bytes |
|---|---:|---:|
| `assets/backgrounds/body-background.webp` | 1672 × 941 | 111740 |
| `assets/backgrounds/header-background.webp` | 2172 × 724 | 212258 |
| `assets/backgrounds/hero-background.webp` | 1672 × 351 | 66892 |
| `assets/decorations/brazier.webp` | 685 × 709 | 119234 |
| `assets/decorations/chain.webp` | 633 × 717 | 50434 |
| `assets/decorations/corner-top-right.webp` | 661 × 627 | 64744 |
| `assets/frames/frame-heavy.png` | 192 × 192 | 4588 |
| `assets/frames/frame-heavy.svg` | 192 × 192 (SVG) | 2406 |
| `assets/frames/frame-panel.png` | 192 × 192 | 3081 |
| `assets/frames/frame-panel.svg` | 192 × 192 (SVG) | 2406 |
| `assets/logo/favicon.png` | 64 × 64 | 9407 |
| `assets/logo/guild-logo-compact.webp` | 512 × 512 | 99442 |
| `assets/logo/guild-logo-transparent.webp` | 1254 × 1254 | 408722 |
| `assets/textures/metal.webp` | 512 × 512 | 337624 |
| `assets/textures/parchment.webp` | 512 × 512 | 318826 |
| `assets/textures/stone.webp` | 512 × 512 | 256124 |
| `reference/body-background-source.png` | 1672 × 941 | 1966934 |
| `reference/decoration-atlas-source.png` | 2172 × 724 | 1002480 |
| `reference/design-mockup.png` | 1672 × 941 | 2619590 |
| `reference/guild-logo-original.webp` | 1254 × 1254 | 173740 |
| `reference/guild-logo-transparent-source.png` | 1254 × 1254 | 2424472 |
| `reference/header-background-source.png` | 2172 × 724 | 2212547 |
| `reference/hero-background-source-sheet.png` | 1672 × 941 | 1909307 |
| `reference/texture-atlas-source.png` | 2172 × 724 | 2933754 |

## Technische Ableitungen (Phase 4 bis 6, 2026-12-07)

Erzeugt mit `python3 -I scripts/make-derivatives.py` (Pillow, LANCZOS; Quellen werden nur gelesen; erneuter Lauf
liefert byte-identische Dateien, geprüft 2026-12-07). Keine neue Gestaltung, nur Skalierung freigegebener Assets
bzw. (Phase 5) Aufhellung der freigegebenen Pergamenttextur bzw. (Phase 6) Formatwandlung des Hero-Bilds bzw.
(Phase 7) Verkleinerung des Kopfbilds sowie Zuschnitt, Skalierung und Spiegelung des Eckornaments.
Im Paket landen die Favicon-Dateien im Wurzelverzeichnis des Stil-Bildordners (Abbildung `quelle => ziel` in
`src/style/images.txt`), weil WoltLab sie dort erwartet (`favicon-template.png` setzt beim Import `hasFavicon`).

| Path | Quelle | Dimensions | Bytes | SHA-256 |
|---|---|---:|---:|---|
| `assets/logo/guild-logo-compact-160.webp` | `assets/logo/guild-logo-compact.webp` (WebP q90) | 160 × 160 | 16544 | `54fb812573a53a957408705b6ea165bbfa343e7edbbf9e2f77cce27b0f84b63d` |
| `assets/favicon/favicon-template.png` | Kopie von `assets/logo/favicon-512.png` | 512 × 512 | 316008 | `54a53108c03b89e413275848f1f161e8011e5f0a776ed7c544b18e2f3c94459e` |
| `assets/favicon/android-chrome-512x512.png` | `favicon-512.png` (neu gespeichert, PNG optimize) | 512 × 512 | 308009 | `de00231765965edf4ee345ea9724ff616a73ffcfd6b1ee6ca693582ddb649b30` |
| `assets/favicon/android-chrome-256x256.png` | `favicon-512.png` | 256 × 256 | 105224 | `b060088cf2dc67a9e0a811599a039cf42f570f1179d4d24984d5a3f61e979581` |
| `assets/favicon/android-chrome-192x192.png` | `favicon-512.png` | 192 × 192 | 63850 | `2c90ddcd0ef7c26d86cef44f7db920dd5ccfe5fc2fd70049169810839cb82cbe` |
| `assets/favicon/apple-touch-icon.png` | `favicon-512.png` | 180 × 180 | 57131 | `c28b2764500e9b438b96c1b2725d4e0c123ce297877a28b4f3104f5a3c31e373` |
| `assets/favicon/mstile-150x150.png` | `favicon-512.png` | 150 × 150 | 41342 | `484cdf43a6462580ba70fe292c731563ee9411047b51625f0bfdbab75d6c247f` |
| `assets/favicon/favicon-48x48.png` | `favicon-512.png` | 48 × 48 | 5764 | `b7e05dd1ef9cc3e6be2e256ce81996ae93851bedccb7beb0bcd346d0da53a167` |
| `assets/textures/parchment-light.webp` | `assets/textures/parchment.webp`, 50 % mit `#ECD9B8` gemischt (`Image.blend`), WebP q80; Mittelwert `#DEBE90` | 512 × 512 | 5048 | `4d0fcc105109d95b63b2354e8f7bb42ca04fdf5312d01882025ce3153448388b` |
| `assets/backgrounds/cover-photo.jpg` | `assets/backgrounds/hero-background.webp`, unverändert in JPEG q85 (optimize) umgewandelt | 1672 × 351 | 82710 | `cac2d007d00ecd2fe5da25ef9d9945f6b3d3c7a3b70ef12bb0f4cd3e84df4e51` |
| `assets/backgrounds/header-background-md.webp` | `assets/backgrounds/header-background.webp`, auf 1536 px Breite skaliert (LANCZOS), WebP q75 | 1536 × 512 | 64776 | `f71961ab3ca3712f8cc3cf41057492d06183e405ec2d9e5e9a8dfc14512f65e3` |
| `assets/decorations/corner-top-right-160.webp` | `assets/decorations/corner-top-right.webp`, auf die Pixel mit Alpha > 32 zugeschnitten (36,3–653,621), auf 160 px skaliert, WebP q85 | 160 × 160 | 6406 | `8f7a9158c2acd29c41c5c08a9ee4cd2d5e61132fc6380232467b8138e234df88` |
| `assets/decorations/corner-top-left-160.webp` | wie `corner-top-right-160.webp`, horizontal gespiegelt | 160 × 160 | 6368 | `3ed3b170fb8ec56cccc627b211d394561a6d1d4bb8607e671d85565ecf7823c4` |

`src/style/browserconfig.xml` (Kachel `mstile-150x150.png`, Farbe `#100e0d`) wird vom Build ebenfalls in den
Wurzelordner von `images.tar` gelegt. `parchment-light.webp` liegt im Paket unter `textures/` (Pergamentzeilen der
Forenlisten, Phase 5); das Skript bricht ab, wenn ein Textkontrast auf der Textur unter 4,5 : 1 fällt.
`cover-photo.jpg` (Phase 6) ist das Standard-Titelbild des Stils (`<coverPhoto>` in `style.xml`); es liegt im
Stilarchiv neben `style.xml` als `coverPhoto.jpg`, nicht in `images.tar`, weil `StyleEditor::import()` es von dort
liest und nur PNG/JPEG/GIF annimmt (WebP-Fassung erzeugt der Core beim Import selbst). Mindestgröße 500 × 200 px
(`UserCoverPhoto`), geprüft im Skript und in `scripts/validate.sh`.
Phase 7: `header-background-md.webp` ist der dekorative Kopf ≤ 1024 px (`.pageHeaderContainer::before`; 1536 px
decken ein 768-px-Tablet bei 2x ab, bei 1024 px und 2x wird leicht hochskaliert – unter dem Verlauf hingenommen).
Die Eckornamente (`corner-top-*-160.webp`, 80 CSS-px bei 2x) liegen ab 1600 px auf den Ecken der Inhaltsfläche; die
unteren Ecken entstehen per `transform: scaleY(-1)` aus denselben Dateien. `chain.webp` und `brazier.webp` werden
nicht verwendet (bereits im Seitenhintergrund enthalten, `docs/decoration-integration.md`).
