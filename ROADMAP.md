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
- [x] Phase 2 – Development environment (approved 2026-12-06; A1 and E1–E7 accepted) — tasks completed 2026-12-07; awaiting owner review before Phase 3
  - [x] Core 6.2.9 test instance, native, reproducible via `scripts/testenv/` — **tested** 2026-12-07 (install log ends `nodeType: end`, frontend HTTP 200, first-time setup completed without licence data)
  - [x] Default style export from Core instance (V4, Core part) — **tested**: `reference/woltlab-base-style-6.2.9-core.tgz`, `variables.xml`/`variables_dark.xml` empty
  - [x] V3 package list: Core + Forum only, no further plugins (owner, 2026-12-07)
  - [x] Forum 6.2.9 test instance — owner instance `https://woltlab.pf90.de/`; ACP login as `claude_test` **tested** 2026-12-07; Core 6.2.9 + Forum 6.2.9 confirmed (plus 5 further WoltLab packages, see open decisions); package-server route abandoned
  - [x] Core+Forum style export (V4) — **tested** 2026-12-07: byte-identical to Core export except instance title/UID in `images.tar`; not stored, analysis in `docs/technical-analysis.md` §7
  - [x] Synthetic test data on owner instance — created 2026-12-07: boards 3–12, users 3–6, threads 1–8, posts 1–26, poll 1, attachment 1, article 1; protocol and removal steps in `docs/development-environment.md` §5d/§5e
  - [x] Forum selector inventory — 2026-12-07 from delivered HTML (desktop 1440 px, mobile 375 px): `docs/reference/woltlab-6.2.9-forum-selectors.md`; extractor `scripts/extract-selectors.py`
  - [x] Local Core instance rebuilt 2026-12-07 — **tested** after two script fixes (`apt-get update`; run Node scripts without `sudo` because `sudo` drops `NODE_PATH`); scripts accept `WSC_ADMIN_USER`/`WSC_ADMIN_PASSWORD`
  - [x] A2 font path — **tested** locally 2026-12-07 with a throw-away package (file PIP + style PIP): `font/lootandorder/` + `getFont("lootandorder/…", "")`; install and uninstall clean
  - [x] A5 `hasDarkMode = 0` — **tested** locally 2026-12-07: always `data-color-scheme="light"`; element must be omitted in `style.xml` (`<hasDarkMode>0</hasDarkMode>` enables dark mode); colour-scheme select in user settings stays visible without effect
- [ ] Phase 3 – Style foundation (tokens, typography, SCSS architecture, base layout)
- [ ] Phase 4 – Core components (header, logo, navigation, hero, frames, sidebar, footer)
- [ ] Phase 5 – Forum components (no longer blocked: Forum test instance with test data available)
- [ ] Phase 6 – Further WoltLab components
- [ ] Phase 7 – Responsive design
- [ ] Phase 8 – Quality control (browser, accessibility, performance, mockup comparison)
- [ ] Phase 9 – Packaging (build, validation, import/update/uninstall test)
- [ ] Phase 10 – Release 1.0.0 after approval

## Open decisions (owner feedback required)
- (V2 done 2026-12-07: owner Core+Forum instance with ACP access and synthetic test data)
- Test instance has 5 WoltLab packages beyond Core + Forum (Conversations 6.2.7, Infractions 6.2.9, Importer 6.2.9, Legal Notice 6.2.0, Moderated User Groups 6.2.8) — does the target site have them too? (V3 said Core + Forum only)
- Test instance returns sporadic server-side `403 Forbidden` (Apache page, not WoltLab) on write requests a few seconds apart — rate limit/WAF? Relevant before style imports/tests
- Test instance debug mode is off (minified CSS); enabling it requires approval (system option)
- Approval needed for Phase 3, and later for style import/package installation on the owner instance
- (decided 2026-12-06: A1 installation package with style PIP + file PIP; E1–E7 accepted)
