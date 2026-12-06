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
