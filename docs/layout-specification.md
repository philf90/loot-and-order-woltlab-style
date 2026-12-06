# Layout and typography — proposed implementation targets
Target: WoltLab Suite 6.2.9. Match the reference visually, using native components and verified selectors.
- Desktop content max-width: 1440px; gutters 24px; main/sidebar split roughly 75/25 with sidebar 300–320px; gap 16px.
- Header: 220–280px desktop; centered logo 200–240px, preserve aspect ratio; use header artwork cover. User controls remain accessible.
- Navigation: 48–56px minimum height; native responsive navigation, no custom menu replacement without necessity.
- Hero: 180–240px desktop, flexible height with live text and buttons, dark overlay as needed for contrast.
- At <=1024px stack or use native sidebar behavior; <=768px reduce header to 120–180px, logo 120–150px, gutters 12–16px. Hide optional decoration where it overlaps; mobile menu must remain usable.
- Use body background cover with dark fallback; no forced fixed background on mobile. Heavy frames 24px and panel frames 12px desktop, reduce for narrow widths.
- Proposed fonts: Cinzel headings and Inter UI/body. Neither is bundled or license-verified in this pack. Use Georgia and system sans-serif fallbacks first; obtain official font files and applicable license notices before bundling. No external CDN.
- Body 15–16px, line-height 1.5; heading 20–28px; contrast WCAG AA as acceptance target. Use actual responsive tests to refine these provisional sizes.
- Review rights to Warcraft/Horde marks and fan artwork before public distribution. No claim of Blizzard affiliation.
