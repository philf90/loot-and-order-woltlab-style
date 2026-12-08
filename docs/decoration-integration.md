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
  they compete with the long chains from 8a-4; owner decision pending. *(Integrated in 8a-6, see below.)*
- Brazier asset `decorations/brazier.webp`: still not used (the footer scene and the body art contain braziers).

Integration status (Phase 8a-6, v0.6.19, 2026-12-08; owner: "ja, einbauen. aktuelle Ketten ersetzen bzw vorerst
entfernen" for the header corners, "ja" for the new frame style on the content area and the welcome banner):
- Header corners replace the long chains of 8a-4: derivatives `decorations/header-corner-left-1064.webp` /
  `-right-1064.webp` (from `header-corner-top-left/right.webp`, 1254 × 1254 px: cropped at the bottom to 1254 × 1180 —
  alpha > 32 ends at row 1173 left / 1178 right —, scaled to 1064 × 1001 px, WebP q80; `scripts/make-derivatives.py`).
  1064 px = 1.4x density at the largest display size of 760 CSS px; the full-size 1254 px / q85 version (0.6.18,
  2 147 426 bytes package) was rejected by the owner instance's upload limit ("größer als das PHP-Limit
  upload_max_filesize und/oder post_max_size"); 0.6.19 is 2 063 422 bytes.
- Placement: one pseudo-element `.pageHeader::after` across the full width, two background layers, from 1600 px,
  `pointer-events: none`, `z-index: 1` in the `.pageHeader` stacking context (above the header art, below the bar and its
  caps). Size `min(760px, 42.5vw)`; top `size × −0.15789` (−120 px at 760 px): as in the mockup the arm and the upper
  part of the axe blade lie above the page, visible are blade and chain. Size and offset derived from the mockup
  (`reference/design-mockup.png`, 1672 × 941: chain from y ≈ 95 to the spearhead at y ≈ 585). The chain of the motif
  (measured in the original, alpha > 128: centre x 214 left / 1050 right, links 189–239 / 1017–1084) is placed at the
  chain position of 8a-4: centre = max(margin × 0.45, margin − 64 px) from the viewport edge. Below 1789 px the motif
  scales with the viewport so that the spearhead (117 original px) fits between the viewport edge and the content
  frame incl. its 12 px outset.
- Measured (`scripts/testenv/check-decorations.cjs`, new corner check: spearhead inside the viewport, clear of the frame
  incl. outset, image not reaching the logo): 1600 px size 680, tip at y 530, spearhead x 4–68, right image edge 600
  vs. logo 690; 1920 px 760 / 592 / 141–211 / 806 vs. 850; 2560 px 760 / 592 / 461–531 / 1126 vs. 1170. No horizontal
  overflow. Owner instance (installed 0.6.19) guest and officer, `/`, `/forum/`, thread 7: 0 findings; local `/` and
  profile: 0.
- Removed: `chain-long.webp` (deleted from `assets/`), chain tokens; the corner ornaments of the content frame
  (`corner-top-*-160.webp`, Phase 7) and of the welcome banner (8a-3) — both surfaces now carry the frame with corner
  ornaments (`docs/frame-integration.md`); the 160 px files stay in `assets/` but are no longer packaged.
- Note: the right source image is not an exact mirror of the left one, so the chain positions are measured per side
  (ratios 0.17065 / 0.16268). Brazier asset `decorations/brazier.webp`: still not used.

Addendum v0.6.20 (2026-12-08):
- Header corners in full resolution: `decorations/header-corner-left-1254.webp` / `-right-1254.webp` (crop 1254 × 1180,
  no scaling, WebP q85; 1.65x at 760 CSS px), replacing the 1064 px / q80 files of 0.6.19. The owner raised the PHP
  upload limit to 16M ("ist bereits auf 16M angepasst. wird auch auf dem Zielsystem so sein"); the 0.6.20 package
  (2 147 646 bytes, larger than the rejected 0.6.18 with 2 147 426 bytes) was accepted by the owner instance. Geometry
  unchanged (same ratios).
- **Fix (regression since 8a-5/0.6.14):** the footer is pulled up so that the scene's line lies on the content frame's
  bottom edge; its box therefore overlaps the bottom of the element before it by line height + 6 px (measured 82 / 105 /
  116 / 139 / 183 px at 1100 / 1440 / 1600 / 1920 / 2560 px). Frame (12 px) and inner padding (40 px) absorb only 52 px —
  above that the footer caught clicks on content (found during the avatar test: Playwright "footer#pageFooter intercepts
  pointer events" on the profile editor's submit button). 0.6.20: `.pageFooter { pointer-events: none }`, the grid items
  of the footer row (`.boxesFooter .box`, `.pageFooterCopyright`, `.styleChanger`) `pointer-events: auto`.
  `check-decorations.cjs` now samples the overlap area (5 × 6 points, `elementFromPoint` must not land in the footer):
  0.6.19 locally 30 of 30 points blocked at every desktop width; 0.6.20 locally and on the owner instance (guest and
  officer, `/`, `/forum/`, thread 7) 0, footer links still hit-testable.
