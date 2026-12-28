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

## Nachtrag Schritt 10 (Upload des Projektverantwortlichen, `docs/asset-addendum-step-10.md`, übernommen 2026-12-08)

Originale aus dem Commit `b74bd2d` auf `main` unverändert übernommen (nicht bearbeitet, nur gelesen). Nicht übernommen:
`assets/avatars/**` (Commit `6508ab2`, für 8a-5 nicht benötigt, Entscheidung offen). `SHA256SUMS` deckt weiterhin nur
die 29 Dateien der Vorbereitung ab; die Prüfsummen der neuen Dateien stehen hier.

| Path | Dimensions | Modus | Bytes | SHA-256 | Verwendung |
|---|---:|---|---:|---|---|
| `assets/backgrounds/footer-background.webp` | 2172 × 724 | RGB | 154976 | `52e9f43dc97b441e1387e9c7001405d6169cc76bd9395476464d6abb01ba87fd` | Footer-Szene (unverändert im Paket, ab 1025 px) |
| `assets/frames/footer-bar.webp` | 2172 × 724 | RGBA | 527294 | `6bb3b6593a64cdbb15b7e606e30aee159e88806fc99a58476ab5627983ac5956` | Quelle von `footer-bar-560.webp` |
| `assets/frames/sidebar-widget-frame.webp` | 1448 × 1086 | RGBA | 1168158 | `0001b653361d0bfacfcdadd2a9c37e40b7e27b92879c3692c1ec71af1512b6d5` | Quelle von `sidebar-frame-9slice.webp` und `sidebar-title-plate.webp` |
| `assets/decorations/header-corner-top-left.webp` | 1254 × 1254 | RGBA | 556064 | `96bb081bacd80a93b8ccd767e5a01fcb63ae4c18c10199033062e5fb6ac96d80` | Quelle von `header-corner-left-1064.webp` (8a-6) |
| `assets/decorations/header-corner-top-right.webp` | 1254 × 1254 | RGBA | 528012 | `151d6a3d42f73ee2900190ddf035fcf4f8b0574796e4d8ee054e77f2e8f51ad0` | Quelle von `header-corner-right-1064.webp` (8a-6) |
| `reference/footer-background-source.png` | 2172 × 724 | RGB | 1931956 | `63d22f1c97b93e15dcf5fd58b51af5ff7d8ed7a85f3620c453ad024d217c2e48` | Quelle (nicht im Paket) |
| `reference/footer-bar-source.png` | 2172 × 724 | RGBA | 790175 | `47fe3850d4ab465482a85b6262f1f83125b7d13aaf56fe01723b8037c213c1a7` | Quelle (nicht im Paket) |
| `reference/header-corner-top-left-source.png` | 1254 × 1254 | RGBA | 804457 | `ff7b3045d4110ced96bd3672884cb37b6eb5441b727abe859822ce6cbf3b74f3` | Quelle (nicht im Paket) |
| `reference/header-corner-top-right-source.png` | 1254 × 1254 | RGBA | 754905 | `515cf206a386fd8349ef62d35c184a47f9025112426ce9d202c5e376dd9e9df2` | Quelle (nicht im Paket) |
| `reference/sidebar-widget-frame-source.png` | 1448 × 1086 | RGBA | 1931453 | `d12654254357f0f0072ee9a4153c278539a4b85a8f4405c73078d722f2e1799a` | Quelle (nicht im Paket) |

## Technische Ableitungen Phase 8a-5 (2026-12-08)

Erzeugt mit `python3 -I scripts/make-derivatives.py` (erneuter Lauf byte-identisch, geprüft 2026-12-08). Zuschnitt,
Spiegelung, Maskierung und Skalierung der gelieferten Elemente, keine neue Gestaltung.

| Path | Quelle | Dimensions | Bytes | SHA-256 |
|---|---|---:|---:|---|
| `assets/frames/sidebar-frame-9slice.webp` | `sidebar-widget-frame.webp`: Rahmen (54,75)–(1392,1000) zugeschnitten; Ecke oben links = gespiegelte Ecke oben rechts (oben links trägt die Quelle das Titelschild); Kanten aus sauberen Abschnitten (oben x 850, unten x 700, links/rechts y 300); Ecken 175 px, Kanten 150 px zu 500 × 500 zusammengesetzt; Innenfläche per Achteck-Maske transparent; auf 160 px skaliert | 160 × 160 | 9440 | `3e91d00eacb31bd1ba89cf41cdf5387d83e254b484b3d22a042e4f8121dfb9c8` |
| `assets/frames/sidebar-title-plate.webp` | `sidebar-widget-frame.webp`: Titelschild (138,116)–(670,218) mit Sechseck-Maske; seit Stil 0.6.28 spiegelsymmetrisch: linkes Ende (x 0–61) links und gespiegelt rechts, dazwischen die Mitte des Originals (x 62–469); auf 396 × 76 skaliert. Seit 0.6.31 ist der Steingrund im rechten Ende die an der Naht gespiegelte Mitte (vorher dunkler Grund des linken Rands, Helligkeit 25 neben 51; 0.6.28–0.6.30: 9006 B, `231d5fcf…`). Bis 0.6.27 unverändert übernommen (8850 B, `4a000a55…`): Spitze links y 54, rechts y 44, Enden 46/36 px – um 180° gedreht statt gespiegelt (Rückmeldung 2026-12-08) | 396 × 76 | 9010 | `e7e38d9f8e192f1ecfa01c0be3ecc314d0a6a943c1a6bc1462209359609ef2e3` |
| `assets/frames/footer-bar-560.webp` | `footer-bar.webp`: auf die Alpha-Hülle (11,232)–(2161,561) zugeschnitten (im Skript per `assert` geprüft), auf 1120 px Breite skaliert (560 CSS-px bei 2x) | 1120 × 171 | 34820 | `a06ec860d2d29e1079ad59d8ace5797953a7e763de8eef0b7b9722da3d0c946d` |

## Technische Ableitungen Phase 8a-6 (2026-12-08)

Erzeugt mit `python3 -I scripts/make-derivatives.py`. Zuschnitt und Skalierung der gelieferten Kopf-Ecken, keine neue
Gestaltung. Dichte 1,4x (Anzeige höchstens 760 CSS-px): Das Paket muss unter dem Upload-Limit der Testinstanz bleiben
(Paket 0.6.18 mit 1254 px / q85: 2 147 426 Byte, abgelehnt; 0.6.19: 2 063 422 Byte, angenommen).

| Path | Quelle | Dimensions | Bytes | SHA-256 |
|---|---|---:|---:|---|
| `assets/decorations/header-corner-left-1064.webp` | `header-corner-top-left.webp`: unten auf 1254 × 1180 zugeschnitten (Alpha > 32 endet bei Zeile 1173, per `assert` geprüft), auf 1064 px Breite skaliert (LANCZOS), WebP q80 | 1064 × 1001 | 110842 | `f178cc52acc1b60c951b6f5d32d011ef2b82c0bf5f16eba75525d14e304fe857` |
| `assets/decorations/header-corner-right-1064.webp` | `header-corner-top-right.webp`: wie links (Alpha > 32 endet bei Zeile 1178) | 1064 × 1001 | 94630 | `9295e3b37be137de44e08b2656ea7650acb13436cbbbd5e5c6f565761fb2ae17` |

Entfernt bzw. nicht mehr im Paket (8a-6): `assets/decorations/chain-long.webp` (Ableitung aus 8a-4, gelöscht; ersetzt durch
die Kopf-Ecken); `corner-top-left-160.webp`, `corner-top-right-160.webp` und `frames/frame-heavy.png` bleiben in
`assets/`, stehen aber nicht mehr in `src/style/images.txt` (Inhaltsfläche und Banner tragen den Rahmen
`sidebar-frame-9slice.webp`). Geprüft am Archiv `dist/com.example.lootandorder.style_v0.6.19.tar.gz`: unter
`decorations/` nur die beiden Kopf-Ecken.

## Technische Ableitungen v0.6.20 (2026-12-08)

Kopf-Ecken in voller Breite (Upload-Limit der Testinstanz auf 16M angehoben, Angabe des Projektverantwortlichen; Paket
0.6.20 angenommen). Ersetzen `header-corner-*-1064.webp` (gelöscht).

| Path | Quelle | Dimensions | Bytes | SHA-256 |
|---|---|---:|---:|---|
| `assets/decorations/header-corner-left-1254.webp` | `header-corner-top-left.webp`: unten auf 1254 × 1180 zugeschnitten, nicht skaliert, WebP q85 | 1254 × 1180 | 156078 | `7ec1e0430fcc68a0538a265648518c9bdd11a717cbfda3b895f8f6c9d3b30f42` |
| `assets/decorations/header-corner-right-1254.webp` | `header-corner-top-right.webp`: wie links | 1254 × 1180 | 134228 | `626452c893644cb2874f0ffc4327712459ba221fa4f0483dc88e47bcacc36f75` |

## Avatare im Avatar-Paket (2026-12-08)

`assets/avatars/256/*.png` (10) und `assets/avatars/horde/*/256/*.png` (28) aus Commit `6508ab2` unverändert in den
Entwicklungszweig übernommen (`git checkout origin/main -- …`; Git-Blob je Datei identisch mit `main`, geprüft). Nur im
Avatar-Paket (`docs/avatar-package.md`), nicht im Stilpaket. Die 128- und 512-px-Fassungen bleiben auf `main` und werden
nicht ausgeliefert.

**Avatar-Paket 0.1.3 (2026-12-08): 26 der 28 Volk-Klasse-Bilder neu zentriert.** Rückmeldung zum Dashboard der
Testinstanz („Letzte Aktivitäten“): „Manche sind korrekt zentriert, manche nach links verrutscht.“ Gemessen (Spiegelachse
der silbernen Rahmenlinien, `scripts/recenter-avatars.py --check`): 15 Bilder mit dem Rahmen 21–42 px (von 512) links der
Mitte (z. B. `orc-rogue` −42, `skyborne-shaman` −34,5, `troll-priest` −28,5), dazu Versätze bis 7 px senkrecht; bei 48 px
Anzeige 2–4 px. Neu erzeugt mit `python3 -I scripts/recenter-avatars.py <512-px-Ordner>` aus den 512-px-Fassungen von
`main` (Verschiebung auf die Mitte, frei werdende Ränder mit der gespiegelten Gegenseite gefüllt, LANCZOS auf 256 px);
unverändert: `tauren-warrior`, `undead-mage` (Versatz < 2 px) und die 10 Klassenbilder (`assets/avatars/256/`, Schild
zentriert, Achse ±2 px). Nachmessung der neuen Dateien: Achse 254,5–256,5 (Soll 255,5). Erneuter Lauf byte-identisch
(geprüft). Die Bilder teilen den Rechtestatus der Quellen (Verschiebung, keine neue Gestaltung). Prüfsummen der
26 geänderten Dateien: `git ls-files -s assets/avatars` bzw. Paket-`SHA256SUMS`.

**Zusammenführung mit `main` (2026-12-09, vor dem PR für Release 1.0.0):** Auf `main` lagen acht Uploads des
Projektverantwortlichen, die der Entwicklungszweig nicht enthielt. Konflikte nur bei den 36 Avatarbildern in 256 px,
aufgelöst wie ein Drei-Wege-Merge: die 26 in 0.1.3 neu zentrierten Volk-Klasse-Bilder (und die 2 unveränderten) aus dem
Entwicklungszweig; die 10 Klassenbilder `assets/avatars/256/*.png` von `main` (Upload `892e054`, 2026-12-08 15:43,
RGBA statt RGB; im Entwicklungszweig unverändert seit `9564077`). Dazu kommen die 128- und 512-px-Fassungen von `main`
(`cd754bb` aktualisierte die 128-px-Klassenbilder). Das installierte Avatar-Paket 0.1.4 wurde noch mit den alten
Klassenbildern gebaut; ein Neubau übernimmt die neuen (vorgesehen bei der Überarbeitung nach dem Release). Das Stilpaket
ist nicht betroffen (nach dem Merge gebaut: Prüfsummen von 1.0.0 unverändert).

**Avatar-Paket 1.0.0 (2026-12-09):** liefert nur noch die 10 Klassen-Medaillons `assets/avatars/256/*.png` aus
(Entscheidung des Projektverantwortlichen „Ja, nur die 10 Medaillons“). Die 28 Volk-Klasse-Bilder
`assets/avatars/horde/*/` und alle 128-/512-px-Fassungen bleiben unverändert im Repository, werden aber nicht mehr
ausgeliefert; beim Update aus 0.x löscht das Paket die installierten Volk-Klasse-Bilder (`docs/avatar-package.md`).

## Rollen-Symbole im Roster-Paket (Roster 0.9.0, 2026-12-11)

Quelle: `assets/icons/roles/` (Upload des Inhabers, Commit `bf72c2d`, 2026-12-11; laut Inhaber „selbst erstellt“). Ins
Roster-Paket kopiert, byte-gleich (SHA-256 geprüft), nur umbenannt (`dps` → `damage`, `-32x32` → `-32`). Die Größen 16 und
48 px werden nicht ausgeliefert.

| Paketdatei (`packages/roster/files/images/lootandorder/roles/`) | Quelle | Größe | SHA-256 |
|---|---|---|---|
| `tank-32.png` | `assets/icons/roles/tank-32x32.png` | 32 × 32 px, 2402 B | `41c25058b29a922b0980da08a9d11fe472cef6e005f1a6621594c66ac402860f` |
| `tank-64.png` | `assets/icons/roles/tank-64x64.png` | 64 × 64 px, 7371 B | `5d57039deffa7347fac195d6ed5d09bb8a0b7122ae42755974104ed75a7d07b7` |
| `healer-32.png` | `assets/icons/roles/healer-32x32.png` | 32 × 32 px, 2384 B | `777511dd98a8eb3dd55f9dd8b3e62b226784b01e5f0f3a51c3029940cf53fc12` |
| `healer-64.png` | `assets/icons/roles/healer-64x64.png` | 64 × 64 px, 7454 B | `cc16cc80b4bae8684a68ddc2e270f122dc38435e62947f2d5f73e1b4831de73a` |
| `damage-32.png` | `assets/icons/roles/dps-32x32.png` | 32 × 32 px, 2399 B | `c9ca90d7b1fd4315a39ad6d7b08764c9edcaa9af6b23bf997589de3f7e9d9d91` |
| `damage-64.png` | `assets/icons/roles/dps-64x64.png` | 64 × 64 px, 7413 B | `98de2f3d4b80ba3fdec5e6666cbe99d63673c2d35279807469e6aa513f513640` |

## Bilder der Ruhmeshalle im Roster-Paket (Roster 0.29.1, 2026-12-28)

Quelle: `assets/trophies/512/<Trophäe>.png` (Trophäen-Grafikpaket des Inhabers, `docs/trophy-asset-manifest.md`). Mit Pillow 13.0.0 auf 144 × 144 px
verkleinert (Lanczos) und als WebP gespeichert (Qualität 86, Methode 6), Inhalt unverändert. Anzeige mit 72 px. `dungeons.webp` steht auch im Banner der
Dungeon-Chronik. Lizenz wie die Trophäen (LICENSE Teil 2).

| Paketdatei (`packages/roster/files/images/lootandorder/statistics/`) | Trophäe | Größe | SHA-256 |
|---|---|---|---|
| `creatures.webp` | `kampferprobt` | 10256 B | `6b7cfd521cf6ddb103c3d497c22f074b0169f7bbc58469e454bccac50cd21b3d` |
| `quests.webp` | `erste-narben` | 9106 B | `eecdb21292ae1508895ec68a4f7dece2195a89319871deace151f9e258485abd` |
| `dungeons.webp` | `bezwinger` | 11476 B | `439589b6417bc64c63fcafdf3bd6a83b9cf1390bebdfb167f70f4fbb892762a7` |
| `flights.webp` | `unter-dem-banner` | 9720 B | `cc5fd0c34387e7edde1c4c3c97fb978cbcb79e5ca8c3edb1b4f0571cbea66b85` |
| `fish.webp` | `geduld-des-anglers` | 10784 B | `2bb26b962ccae37d6b4a8198a9174796c3b2b27bffda9d0bc33856a5b35503a7` |
| `drinks.webp` | `feldkoch` | 11058 B | `4b9404c9e83049d05c97b8ed12c5888d9b3550dc7441ae8449152d0b2d29697d` |
| `potions.webp` | `feldscher` | 11120 B | `673960aa0f0589d56210234e78ec5cc61cdef8d3510d5c56992aaba30cc98d87` |
| `deaths.webp` | `blut-und-ehre` | 8826 B | `ecd792be0c09f7f73d698f6105236b335b7b9ae2ab929995b5805944b6e82312` |
