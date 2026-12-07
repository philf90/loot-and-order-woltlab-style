# Roadmap

Status legend: [x] done · [~] in progress / partially done · [ ] open. "Tested" is stated explicitly where applicable.

## Preparation (ChatGPT phase)
- [x] Repository and target version defined
- [x] Initial visual concept and logo created
- [x] Initial repository structure and documentation
- [x] Transfer original references and header artwork — all 24 manifest files present, byte sizes and dimensions verified (2026-12-06); SHA-256 verified: `sha256sum -c SHA256SUMS` 29/29 OK
- [~] Generate and approve remaining graphics; optimize derivatives — visual approval of derivative logo/optimized images still open; 512 × 512 favicon template delivered (`assets/logo/favicon-512.png`)
- [x] Obtain WoltLab 6.2.9 base style export and test installation — Core test instance built and tested (2026-12-07); Core base export in `reference/woltlab-base-style-6.2.9-core.tgz`; Core+Forum export analysed 2026-12-07 (content identical, not stored; V4 done)
- [x] Handover to Codex or Claude Code for implementation

## Implementation (see docs/implementation-plan.md)
- [x] Phase 1 – Technical inventory (2026-12-06): docs/technical-analysis.md, docs/implementation-plan.md, docs/development-environment.md, docs/reference/woltlab-6.2.9-style-variables.md
- [x] Phase 2 – Development environment (approved 2026-12-06; A1 and E1–E7 accepted) — tasks completed 2026-12-07; reviewed, Phase 3 approved 2026-12-07
  - [x] Core 6.2.9 test instance, native, reproducible via `scripts/testenv/` — **tested** 2026-12-07 (install log ends `nodeType: end`, frontend HTTP 200, first-time setup completed without licence data)
  - [x] Default style export from Core instance (V4, Core part) — **tested**: `reference/woltlab-base-style-6.2.9-core.tgz`, `variables.xml`/`variables_dark.xml` empty
  - [x] V3 package list: Core + Forum 6.2.9 plus the 5 further WoltLab packages of the test instance (owner, corrected 2026-12-07); further packages only after go-live
  - [x] Forum 6.2.9 test instance — owner instance `https://woltlab.pf90.de/`; ACP login as `claude_test` **tested** 2026-12-07; Core 6.2.9 + Forum 6.2.9 confirmed (plus 5 further WoltLab packages, see open decisions); package-server route abandoned
  - [x] Core+Forum style export (V4) — **tested** 2026-12-07: byte-identical to Core export except instance title/UID in `images.tar`; not stored, analysis in `docs/technical-analysis.md` §7
  - [x] Synthetic test data on owner instance — created 2026-12-07: boards 3–12, users 3–6, threads 1–8, posts 1–26, poll 1, attachment 1, article 1; protocol and removal steps in `docs/development-environment.md` §5d/§5e
  - [x] Forum selector inventory — 2026-12-07 from delivered HTML (desktop 1440 px, mobile 375 px): `docs/reference/woltlab-6.2.9-forum-selectors.md`; extractor `scripts/extract-selectors.py`
  - [x] Local Core instance rebuilt 2026-12-07 — **tested** after two script fixes (`apt-get update`; run Node scripts without `sudo` because `sudo` drops `NODE_PATH`); scripts accept `WSC_ADMIN_USER`/`WSC_ADMIN_PASSWORD`
  - [x] A2 font path — **tested** locally 2026-12-07 with a throw-away package (file PIP + style PIP): `font/lootandorder/` + `getFont("lootandorder/…", "")`; install and uninstall clean
  - [x] A5 `hasDarkMode = 0` — **tested** locally 2026-12-07: always `data-color-scheme="light"`; element must be omitted in `style.xml` (`<hasDarkMode>0</hasDarkMode>` enables dark mode); colour-scheme select in user settings stays visible without effect
- [x] Phase 3 – Style foundation (approved 2026-12-07) — completed 2026-12-07, **tested on the local Core instance only**
  - [x] Design tokens (`src/scss/_variables.scss`) and 151 native style variables (`src/style/variables.base.xml`, all 141 colour variables); documented in `docs/design-tokens.md`
  - [x] Typography: Cinzel 2.000 (OFL 1.1, 47 888 B, SHA-256 verified) via file PIP → `font/lootandorder/`, preloaded; Inter via `wcfFontFamilyGoogle` (downloaded by WoltLab on import) — **tested**: both fonts loaded, `font/woff2` served; licences in `docs/license-information.md`
  - [x] SCSS skeleton: 5 partials concatenated per `src/scss/order.txt` (no `@use`)
  - [x] Base layout: 1440 px max width, gutters 24/16/12 px, sidebar 310 px + 24 px gap (corrected to 16 px in Phase 4); body background with dark fallback, fixed only ≥ 1025 px
  - [x] Build v0: `scripts/build.sh` → `dist/com.example.lootandorder.style_v0.1.0.tar.gz`, reproducible (identical SHA-256 on rebuild), XSD validation (`scripts/validate.sh`), contrast gate (`scripts/check-contrast.py`, 76 pairs, 0 failing after fixing the toggle colour), scssphp 2.1.0 test compile
  - [x] Local install/uninstall/reinstall — **tested**: no errors, CSS compiled, 4 pages × 5 viewports without console/HTTP errors, external requests or horizontal overflow; visible 2 px gold focus ring; screenshots `tests/screenshots/phase3-v0.1.0/`
  - [x] Install on the owner test instance (approved 2026-12-07) — **tested**: package 9 / style 2 default; first attempt aborted by a bug in my install script (completion detected too early), recovered by ACP uninstall and clean reinstall (details `docs/development-environment.md` §5c-2); nginx serves Cinzel as `font/woff2`; 6 pages × 3 viewports without console/HTTP errors or overflow
- [x] Phase 4 – Core components (approved 2026-12-07) — completed 2026-12-07 as v0.2.0
  - [x] Header E1/E2/E5: desktop header art 260 px with centred 220 px logo above the navigation (navigation no longer fixed); ≤ 1024 px native 50 px bar plus decorative 140 px header; logo variables `pageLogo`/`pageLogoMobile` — **tested** locally
  - [x] Main navigation + dropdowns, user panel, search overlay repositioned below the navigation — **tested**: dropdown on top, search usable at 1440/1024/390 px, 2 px focus ring on all tested tab stops
  - [x] Dark framed content surface (fixes readability finding of Phase 3), panel frames on sidebar boxes, `.boxInfo` in sidebar palette, footer edges; sidebar gap corrected to 16 px — **tested** (measured 16 px, 1100–1920 px)
  - [x] Welcome banner as CMS box (`contentTop`, class `loHero`, heavy frame) via `scripts/testenv/create-hero-box.cjs` — **tested** locally; text contrast over image ≥ 6.34 : 1 (measured)
  - [x] Favicon set and 160 px mobile logo as reproducible derivatives (`scripts/make-derivatives.py`)
  - [x] Package update path (`fromversion="0.*"`) — **tested** locally; finding: WoltLab updates keep all variables except SCSS → variable changes need reinstall (documented)
  - [x] Owner test instance: v0.1.0 uninstalled, v0.2.0 installed, banner box created — **tested** 2026-12-07: 6 pages × 4 viewports (1920/1440/1024/390) without console/HTTP errors, external requests or overflow; component check 0 violations; Phase 3 readability finding fixed (`docs/development-environment.md` §5c-3)
- [x] Phase 5 – Forum components (approved 2026-12-07) — completed 2026-12-07 as v0.3.0
  - [x] Board list: steel category headers (Cinzel, uppercase), parchment rows (texture derivative `parchment-light.webp`), 52 px board badges (unread red with gold edge, read brown), stats, last post, sub-boards — **tested** on the owner instance (guest + logged-in preview)
  - [x] Thread list: parchment rows, steel list head with sort links, unread red edge, sticky dark edge, closed italic title — **tested** on the owner instance
  - [x] Post view: author sidebar, rank badge, quote, code (readable syntax colours on dark code surface), spoiler, tables, poll, attachments — **tested** on the owner instance; signatures and reactions not present in the test data → not rendered/tested
  - [x] Phase 4 leftover fixed: search overlay no longer overlaps the navigation (measured `top` = `navBottom` = 313 px)
  - [x] Tools: `preview-css.cjs` (inject new CSS into delivered pages, GET only), `measure-contrast.cjs` (contrast against rendered pixels); contrast gate 98 pairs, 0 failing
  - [x] Owner test instance: update 0.2.0 → 0.3.0 (style ID 3 kept) — **tested** 2026-12-07: 6 pages × 4 viewports without findings, component check 0 violations, rendered contrast 41 selectors ≥ 5.36 : 1 (`docs/development-environment.md` §5c-4); local Core instance: update tested, 20/20 pages without findings
  - [ ] Moved to Phase 6: pagination styling (core rendering legible), native moderation checkboxes, dialog styling (thread-list filter dialog opens and is usable at 1440/390 px, visual check only)
- [x] Phase 6 – Further WoltLab components (approved 2026-12-07) — completed 2026-12-07 as v0.4.1 (open test points below)
  - [x] Forms: dark native controls (`color-scheme: dark`, red `accent-color`), yes/no groups in button colours, error/success colours for dark ground — **tested** locally (settings, registration error state, 1440/390 px)
  - [x] Buttons: gradient + contour ≥ 3 : 1 for all core buttons, primary/disabled states, opt-in classes `loButton--success/--warning/--danger` — contrast gate; rendered 8.27 : 1
  - [x] Dialogs, dropdowns, header menus (`.userMenu`), tooltips, popovers, CKEditor focus colour — **tested** locally (filter dialog, sort dropdown, notification dropdown, tooltip, editor focus)
  - [x] Pages: tab menus in Cinzel, profile header + content as one frame, default cover photo via `<coverPhoto>`, red error icon, current pagination page in primary colours, empty breadcrumb band hidden — **tested** locally and on the owner instance
  - [x] Signature opacity 0.8 instead of core 0.6 (link was 3.80 : 1 rendered) — **tested** on the owner instance: text 8.89, link 5.79 : 1
  - [x] Tools: `measure-contrast.cjs` now accounts for opacity (Phase 5 values re-measured: min. 5.36 : 1 unchanged); `validate.sh` SIGPIPE false failure fixed, cover-photo check added; contrast gate 110 pairs, 0 failing
  - [x] Local: clean install 0.4.0 and update path 0.3.0 → 0.4.0 → 0.4.1 — **tested** (cover photo imported both ways, 0 findings); owner instance: update 0.3.0 → 0.4.0 → 0.4.1 — **tested** 2026-12-07: 24/24 pages, Phase 6 pages as guest and logged in, component check 0 violations (`docs/development-environment.md` §5c-5)
  - [x] Addendum (approved 2026-12-07): test conversation 1 and test warning 1 (0 points) created on the owner instance — **tested** rendering at 1440/390 px: min. contrast 5.76 : 1, warnings table 8.27 : 1; warnings table scrolls horizontally at 1440 px (core `.gridView`), not changed (`docs/development-environment.md` §5d)
  - [ ] Not rendered/tested: moderated user groups page (no menu entry for the test account; would need a moderated group), legal notice content (empty on the owner instance), maintenance page on the owner instance (only tested locally; would need a system option change)
- [x] Phase 7 – Responsive design (approved 2026-12-07) — completed 2026-12-07 as v0.5.0
  - [x] Audit of 0.4.1 at 2560/1920/1440/1280/1024/768/390/360 px, locally and on the owner instance: no overflow, no font < 12 px; findings: mobile loaded desktop-size images (514,545 B), body image visible only as a ~40 px strip, 20 px uppercase tabs at 390 px, 12 px box frames on mobile
  - [x] Corner ornaments from 1600 px (`_decorations.scss`, pseudo-elements, `pointer-events: none`, 80 px, 10 px beyond the frame; opaque pixels ≤ 14 px behind the edges, frame + padding = 36 px) — **tested** locally and on the owner instance
  - [x] Mobile (≤ 1024 px): no body background image, header derivative 1536 px (64,776 B instead of 212,258 B) — **tested**: home page style images 260,371 B instead of 519,593 B (−50 %)
  - [x] Sidebar box frames 8 px and tabs 14 px at ≤ 768 px — **tested** (tabs 8.39 : 1)
  - [x] Tools: new `check-responsive.cjs`; `measure-contrast.cjs` measures only visible text (false alarm 1.59 : 1 from the core scroll arrow fixed), reports sample counts; `LO_STORAGE_STATE` for both
  - [x] Local: update 0.4.1 → 0.5.0, 32/32 responsive cases, frontend/components 0 findings; owner instance: update 0.4.1 → 0.5.0 — **tested** 2026-12-07: 48/48 responsive cases, frontend/components 0 findings, contrast min. 5.59 : 1 (`docs/development-environment.md` §5c-6)
  - [ ] Not tested: real iOS/Android devices (Chromium viewport emulation only); 1600 px breakpoint with a classic 15 px scrollbar (calculated margin 72 px)
  - [x] Addendum v0.5.1 (owner requirement 2026-12-07: all boxes uniformly on parchment like "Unread threads"; deviates from the mockup) — `_boxes.scss`: box content on parchment in all content positions, container/title dark; exceptions: welcome banner, status boxes (error/warning/success), table boxes, main/footer menu — **tested** locally (48/48) and on the owner instance (guest 48/48, logged in 40/40), rendered contrast of all box contents min. 5.15 : 1 (`docs/development-environment.md` §5c-7)
  - [x] Tool fixes: `measure-contrast.cjs` no longer treats transparent overlays (stretched links) as covering; `check-responsive.cjs` ignores elements with opacity 0; `preview-css.cjs` accepts `LO_STORAGE_STATE`
- [ ] Phase 8 – Quality control (browser, accessibility, performance, mockup comparison)
- [ ] Phase 9 – Packaging (build, validation, import/update/uninstall test)
- [ ] Phase 10 – Release 1.0.0 after approval

## Open decisions (owner feedback required)
- (V2 done 2026-12-07: owner Core+Forum instance with ACP access and synthetic test data)
- (decided 2026-12-07: target site has the same 5 extra WoltLab packages as the test instance — Conversations, Infractions, Importer, Legal Notice, Moderated User Groups; they are in scope for Phase 6)
- (decided 2026-12-07: WAF stays on Plesk defaults; scripts keep ≥ 20 s between write requests to the test instance)
- (done 2026-12-07: debug mode enabled on the test instance; developer tools — needed for unminified CSS — not approved, not enabled)
- (approved 2026-12-07: Phase 3 and installation of v0.1.0 on the owner instance)
- Final package identifier needed before the first installation on the target site (currently provisional `com.example.lootandorder.style`; updates are matched by this identifier)
- Licence/copyright of the style itself (SCSS, build scripts) not yet defined — needed before release
- (approved 2026-12-07: Phase 4 and installation on the test instance)
- (approved 2026-12-07: Phase 4 accepted, Phase 5 approved; reinstall on the test instance for releases with variable changes is OK — style ID changes each time)
- (approved 2026-12-07: Phase 5 accepted, Phase 6 approved; synthetic test data for a signature and a reaction on the test instance approved)
- (approved 2026-12-07: Phase 6 accepted, Phase 7 approved; synthetic test conversation and test warning approved — created and tested)
- Moderated user groups page: render test would need a moderated user group on the test instance (system configuration) — not answered yet, not done
- Phase 7 review: accept Phase 7 incl. v0.5.1 (boxes on parchment) / approve Phase 8 (quality control); confirm the box exceptions (welcome banner, status boxes keep their colours)
- (decided 2026-12-06: A1 installation package with style PIP + file PIP; E1–E7 accepted)
