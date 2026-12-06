# Optional decorative assets

- `assets/decorations/chain.webp`: hanging chain; anchor near the outer header edge.
- `assets/decorations/brazier.webp`: fire bowl; anchor in outer page gutters, not over content.
- `assets/decorations/corner-top-right.webp`: top-right ornament; mirror horizontally or vertically for other corners if desired.

All are static transparent WebP assets. Use decorative pseudo-elements with pointer-events: none, or empty alt text on images. Keep them outside interactive content. Hide by default on narrow viewports; enable only if sufficient gutter width is available (e.g. at 1600px and above after testing). Existing background art already contains chains and braziers: avoid duplication. Do not add a fixed overlay that intercepts input. Verify contrast and horizontal overflow in WoltLab 6.2.9. The source atlas has artwork close to the top edge; inspect the chain mount and flame when placing. No browser integration test performed yet.
