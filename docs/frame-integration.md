# Metallic frame assets

Original scalable SVG artwork plus 192 x 192 PNG fallback. Both variants have a transparent center. Use the PNG fallback for predictable numeric nine-slice coordinates. The SVGs are editable source assets.

| Asset | Slice (source pixels) | Suggested CSS border width | Use |
|---|---:|---:|---|
| frame-heavy.png | 32 | 24px | hero, main navigation surround |
| frame-panel.png | 20 | 12px | sidebar, forum category headings |

Example (illustrative class names, not WoltLab selectors):

```css
.loot-frame {
  border: 12px solid #827970;
  border-image: url("../assets/frames/frame-panel.png") 20 stretch;
  background-color: #100e0d;
}
.loot-frame--heavy {
  border-width: 24px;
  border-image: url("../assets/frames/frame-heavy.png") 32 stretch;
}
```

Resolve paths and actual selectors against WoltLab 6.2.9. Do not use the fill keyword; the center must remain available for native content. Prefer wrapper borders or pseudo-elements where a thick border would disrupt layout. Reduce widths on mobile; check focus outlines and padding. Use solid borders as fallback. PNG transparency and simulated nine-slice rendering checked; browser and WoltLab integration not yet tested. These clean geometric frames approximate the mockup rather than reproducing every engraved detail.

Integration status (Phase 8a-5, v0.6.14, 2026-12-08; owner feedback on 0.6.11: sidebar headings look lifeless and do
not fit together, the mockup frames have small corner ornaments; new owner assets per `docs/asset-addendum-step-10.md`):
- Sidebar boxes (`.boxesSidebarLeft/Right .box:not(.boxBorderless)`) no longer use `frame-panel.png`. They use the
  derivative `frames/sidebar-frame-9slice.webp` (160 × 160 px, `scripts/make-derivatives.py`) from the owner asset
  `frames/sidebar-widget-frame.webp`: opaque frame cropped, the top-left corner replaced by the mirrored top-right corner
  (the source's top-left corner carries the title plate), edges taken from clean sections (top x 850, bottom x 700,
  left/right y 300), interior made transparent with an octagonal mask (no `fill`; the box keeps its own surface
  `$lo-box-bg`). `border-image-slice: 56`, `border-image-width: 28px` (2x), `border-image-outset: 8px`, layout border
  9 px / 8 px, fallback colour `#6E665F`.
- Title plate: derivative `frames/sidebar-title-plate.webp` (396 × 76 px, hexagon mask) as a 3-slice
  (`border-image-slice: 0 39 0 39 fill` since 0.6.28, both ends mirrored from the left end; before: `0 33 0 39`, the
  source plate is rotated by 180° rather than mirrored) on the `.boxTitle` itself, 38 px high, width follows the text
  (`width: fit-content`, `nowrap` with ellipsis); it sits on the top frame edge like the plate in the mockup.
- Since 0.6.31 the stone inside the right end continues the middle (owner feedback on 0.6.30: "auf der rechten Seite
  passt der Hintergrund bei der Kappe nicht zum Rest des Badges"): the mirrored left end carried the darker stone of the
  left edge (mean luminance 25.1 next to 50.6 at the end of the middle); `scripts/make-derivatives.py` now replaces, row
  by row, everything between the seam and the first bright metal column with the middle mirrored at the seam (3 px of
  the original kept before the metal, 4 px blend) → 50.1.
- Since 0.6.30 the plate sits 12 px above the outer edge (`$lo-box-plate-raise`; owner feedback on 0.6.28: caps "nicht
  sauber integriert"). Measured in the source: the plate tip lies at 84 % of the rail height (rail y 128–166, tip y 160),
  the top rail runs into the right tip. Here the rail is 9 px and the tip 20 px below the plate top → 12 px raise (tip
  8 px below the outer edge); until 0.6.28 the plate sat 1 px above the edge and both tips lay on the inner surface. The
  plate gets the frame's red glow on its upper side (`$lo-box-plate-glow`). Core clips the sidebar (`aside.sidebar`
  `overflow: hidden`, measured), so the sidebar gets `padding-top: 15px` (raise + 3 px for the glow); box spacing stays
  the Core 30 px (18 px clear above a raised plate).
- Since 0.6.28 boxes whose content is parchment are parchment up to the frame (no dark band behind the plate; the plate
  casts a light shadow, `_boxes.scss`). Boxes with tables or section headers keep `$lo-box-bg`. Limitation: if the plate
  image failed to load, its light text would sit on parchment instead of `$lo-box-bg` (the image is part of the package).
- Known deviation: the mid-side spikes of the source frame (y 470–570) are not part of the nine-slice (a stretched edge
  cannot hold a centred ornament without a fixed box height).
- Tested in WoltLab 6.2.9 (installed 0.6.14, local Core and owner Core+Forum instance as guest and officer) with
  `scripts/testenv/check-decorations.cjs`: no truncated sidebar title at 390–2560 px.

Integration status (Phase 8a-6, v0.6.19, 2026-12-08; owner: "ja" to the new frame style with corner ornaments for the
content area and the welcome banner):
- Mixin `lo-frame-ornate` (`_mixins.scss`) replaces `lo-frame-heavy`; it sets the nine-slice
  `frames/sidebar-frame-9slice.webp` (`border-image-slice: 56`, stretch, `background-clip: padding-box`, fallback colour
  `#6E665F`) with configurable image width, outset and layout border. Used by the sidebar boxes (defaults 28 px / 8 px /
  9 px 8 px, values unchanged from 8a-5), the content area and the welcome banner.
- Content area (`.main > .layoutBoundary`, from 1025 px, `_frames.scss`) and welcome banner (`.box.loHero`, `_hero.scss`):
  the same image at 1.5x — `border-image-width: 42px`, `border-image-outset: 12px`, layout border 12 px. The metal band
  of the graphic (rows 24–39 of 56) then lies 0–11 px inside the outer edge, i.e. inside the former 12 px frame
  (`$lo-frame-panel`): layout, paddings and the footer line (centre 6 px above the bottom edge) are unchanged.
  Up to 1440 px viewport width the 12 px outset of the content area is clipped at the viewport edge (the layout reaches
  the edge; no horizontal overflow, measured).
- Welcome banner: padding 32 px 44 px; ≤ 768 px the sidebar values (28 px / 8 px) and padding so that the text keeps
  16 px from the visible inner line; the separate corner ornaments (`::before/::after`, 8a-3) are removed.
- Profile page (`_pages.scss`): the content area consists of several `.layoutBoundary` parts there; the seams between
  them set `border-image-width`/`-outset` to 0 on the inner edges (a length in `border-image-width` draws regardless of
  `border-width`), so the frame runs continuously around all parts (verified locally, `/index.php?user/1/`).
- `frames/frame-heavy.png` is no longer packaged (still in `assets/`); `frame-panel.png` stays as before for the
  remaining panel frames.
- Tested (installed 0.6.19, owner instance guest and officer, local): `check-decorations.cjs` hero frame check (source
  `sidebar-frame-9slice`, frame + outset inside the viewport, no images on the banner pseudo-elements) 0 findings;
  rendered hero title 6.86 and text 8.57 : 1 (owner).
