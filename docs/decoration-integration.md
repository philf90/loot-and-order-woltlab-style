# Optional decorative assets

- `assets/decorations/chain.webp`: hanging chain; anchor near the outer header edge.
- `assets/decorations/brazier.webp`: fire bowl; anchor in outer page gutters, not over content.
- `assets/decorations/corner-top-right.webp`: top-right ornament; mirror horizontally or vertically for other corners if desired.

All are static transparent WebP assets. Use decorative pseudo-elements with pointer-events: none, or empty alt text on images. Keep them outside interactive content. Hide by default on narrow viewports; enable only if sufficient gutter width is available (e.g. at 1600px and above after testing). Existing background art already contains chains and braziers: avoid duplication. Do not add a fixed overlay that intercepts input. Verify contrast and horizontal overflow in WoltLab 6.2.9. The source atlas has artwork close to the top edge; inspect the chain mount and flame when placing. Browser integration test: see the Phase 7 status below.

Integration status (Phase 7, v0.5.0, 2026-12-07): corner ornaments only, as derivatives `corner-top-right-160.webp` /
`corner-top-left-160.webp` (cropped to alpha > 32, 160 px, left = mirrored) on `.main > .layoutBoundary::before`
(top corners of the first frame) and `::after` (bottom corners of the last frame, `scaleY(-1)`), from 1600 px
viewport width, 80 px, 10 px beyond the frame edge, `pointer-events: none`. Tested in WoltLab 6.2.9 (local Core and the
owner's Core+Forum test instance) with `scripts/testenv/check-responsive.cjs`: no horizontal overflow, ornaments inside
the viewport, opaque pixels reach at most 14 px behind the frame edges (border 12 px + padding 24 px stay clear).
Chain and brazier are not used (already part of the body background art).

Integration status (Phase 8a-3, v0.6.8, 2026-12-07, owner feedback: "fehlen mir die weiteren dekorativen Elemente …
wie z.B. die Ketten an den Seiten"; the background art shows no chain at common widths):
- Chain: derivative `chain-136.webp` (cropped to alpha > 32, box 154,10–350,715, 136 px wide = 68 CSS px at 2x) on
  `.pageHeaderPanel::before/::after`, from 1600 px, 68 × 245 px, centre 44 px outside the layout edge, top 10 px above
  the bottom of the navigation bar (bracket under the bar end caps), `z-index: -1` (behind the bar), `pointer-events:
  none`. Measured (`scripts/testenv/check-decorations.cjs`): occupies 10–78 px outside the layout edge, inside the viewport at
  1600 px (2..70 / 1530..1598), no overlap with the content frame and its corner ornaments, no horizontal overflow.
- Corner ornaments also on the welcome banner (`.box.loHero::before/::after`), 64 px (40 px ≤ 768 px), 4 px beyond the
  banner frame; measured against the banner's text lines and buttons at 390–2560 px: no overlap.
- Brazier: still not used (part of the body background art, visible at the page sides).

