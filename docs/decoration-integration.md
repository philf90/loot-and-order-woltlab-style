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

Integration status (Phase 8a-4, v0.6.11, 2026-12-07; owner feedback on 0.6.8: "Die Ketten sind zu kurz und entfalten
damit keinerlei Wirkung"; Phase 8a-3/v0.6.8 had a 68 × 245 px chain hanging under the bar caps):
- Chain: derivative `chain-long.webp` (from `chain.webp`: the links repeat with a period of 129 px — mean deviation
  2.5/255 between row y and y + 129 — so the tile rows 132–260 are repeated 19 times plus the original end piece with two
  links and the spearhead; no mount, cropped to x 154–350; 84 px wide = 42 CSS px at 2x, 1246 px high = 623 CSS px).
  One pseudo-element `.pageHeader::after` across the full width with two background layers (left/right), from 1600 px.
  Like the mockup the thin chain comes down from above the page (top 23 px above the page) and ends with the spearhead
  290 px below the bar, beside the top of the content frame. Horizontal centre = max(margin × 0.45, margin − 64 px):
  close to the content frame over the dark rock area instead of over the banners of the background art. Above the header
  art, below the bar and its caps (`z-index` 1 vs. 300 in the `.pageHeader` stacking context), `pointer-events: none`.
  Measured (`scripts/testenv/check-decorations.cjs`, installed 0.6.11, local): 1600 px 15–57 / 1543–1585, 1920 px
  155–197 / 1723–1765, 2560 px 475–517 / 2043–2085; inside the viewport, clear of the content frame and its corner
  ornaments (10 px), no horizontal overflow. The derivative `chain-136.webp` from 8a-3 is removed.
- Corner ornaments also on the welcome banner (`.box.loHero::before/::after`), 64 px (40 px ≤ 768 px), 4 px beyond the
  banner frame; measured against the banner's text lines and buttons at 390–2560 px: no overlap.
- Brazier: still not used (part of the body background art, visible at the page sides).

Integration status (Phase 8a-5, v0.6.14, 2026-12-08; owner: "der Footer soll exakt wie auf dem Mockup aussehen"; assets
per `docs/asset-addendum-step-10.md`):
- Footer scene: `backgrounds/footer-background.webp` (2172 × 724 px, original, no derivative) on `.pageFooter::before`
  from 1025 px, `100% auto`, `z-index: -1`, `pointer-events: none`, top 4vw faded in by a mask. The footer is pulled up so
  that the scene's top metal line (row 150) lies on the bottom edge of the element before it (`.main`, or
  `.boxesFooterBoxes`/`.boxesBottom` where present): the content frame's bottom edge continues as a line across the page,
  braziers of the scene at the sides. The footer itself keeps no `z-index` (0.6.13 first build: `z-index: -1` on the
  whole footer put `.pageContainer` above the links — not clickable; found by `check-decorations.cjs`).
- Footer bar with emblem: derivative `frames/footer-bar-560.webp` (1120 × 171 px, cropped to the alpha bounding box of
  `frames/footer-bar.webp`) as `::after` of the element before the footer, 560 × 85.5 px, band centred on the frame edge.
- Measured (installed 0.6.14, local and owner instance, guest and officer, `/` and `/forum/`): line on the frame edge
  ±0.1 px at 1100–2560 px, bar centred, no text under the bar, footer links hit-testable. ≤ 1024 px plain footer
  (no frame edge to continue).
- Header corners (`decorations/header-corner-top-left/right.webp`, delivered with the addendum): not yet integrated —
  they compete with the long chains from 8a-4; owner decision pending.
- Brazier asset `decorations/brazier.webp`: still not used (the footer scene and the body art contain braziers).

