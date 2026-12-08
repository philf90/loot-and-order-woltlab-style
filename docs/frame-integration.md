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
  (`border-image-slice: 0 33 0 39 fill`) on the `.boxTitle` itself, 38 px high, width follows the text
  (`width: fit-content`, `nowrap` with ellipsis); it sits on the top frame edge like the plate in the mockup.
- Known deviation: the mid-side spikes of the source frame (y 470–570) are not part of the nine-slice (a stretched edge
  cannot hold a centred ornament without a fixed box height).
- Tested in WoltLab 6.2.9 (installed 0.6.14, local Core and owner Core+Forum instance as guest and officer) with
  `scripts/testenv/check-decorations.cjs`: no truncated sidebar title at 390–2560 px.
