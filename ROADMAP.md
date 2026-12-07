# Roadmap

Status legend: [x] done · [~] in progress / partially done · [ ] open. "Tested" is stated explicitly where applicable.

## Preparation (ChatGPT phase)
- [x] Repository and target version defined
- [x] Initial visual concept and logo created
- [x] Initial repository structure and documentation
- [x] Transfer original references and header artwork — all 24 manifest files present, byte sizes and dimensions verified (2026-12-06); SHA-256 verified: `sha256sum -c SHA256SUMS` 29/29 OK
- [~] Generate and approve remaining graphics; optimize derivatives — visual approval of derivative logo/optimized images still open; 512 × 512 favicon template delivered (`assets/logo/favicon-512.png`)
- [~] Obtain WoltLab 6.2.9 base style export and test installation — Core test instance built and tested (2026-12-07); Core base export in `reference/woltlab-base-style-6.2.9-core.tgz`; Forum package and Core+Forum export pending
- [x] Handover to Codex or Claude Code for implementation

## Implementation (see docs/implementation-plan.md)
- [x] Phase 1 – Technical inventory (2026-12-06): docs/technical-analysis.md, docs/implementation-plan.md, docs/development-environment.md, docs/reference/woltlab-6.2.9-style-variables.md
- [~] Phase 2 – Development environment (approved 2026-12-06; A1 and E1–E7 accepted)
  - [x] Core 6.2.9 test instance, native, reproducible via `scripts/testenv/` — **tested** 2026-12-07 (install log ends `nodeType: end`, frontend HTTP 200, first-time setup completed without licence data)
  - [x] Default style export from Core instance (V4 partial) — **tested**: `reference/woltlab-base-style-6.2.9-core.tgz`, `variables.xml`/`variables_dark.xml` empty
  - [x] V3 package list: Core + Forum only, no further plugins (owner, 2026-12-07)
  - [ ] Forum 6.2.9 test instance — package server rejected the licence credentials 4× (401, "Please enter a valid WoltLab license number and serial."; owner confirms values are correct). Decision 2026-12-07: owner builds a separate Core+Forum test instance; local Core instance stays for Core tests
  - [ ] Synthetic test data, Core+Forum style export, Forum selector inventory, verification A2 (font path) and A5 (`hasDarkMode = 0`)
- [ ] Phase 3 – Style foundation (tokens, typography, SCSS architecture, base layout)
- [ ] Phase 4 – Core components (header, logo, navigation, hero, frames, sidebar, footer)
- [ ] Phase 5 – Forum components (blocked until Forum is installed in the test instance)
- [ ] Phase 6 – Further WoltLab components
- [ ] Phase 7 – Responsive design
- [ ] Phase 8 – Quality control (browser, accessibility, performance, mockup comparison)
- [ ] Phase 9 – Packaging (build, validation, import/update/uninstall test)
- [ ] Phase 10 – Release 1.0.0 after approval

## Open decisions (owner feedback required)
- V2 Forum access: owner instance `https://woltlab.pf90.de/` reachable, Forum present (checked read-only 2026-12-07); ACP login pending (`WSC_TEST_ADMIN_PASSWORD` only visible in a new session); synthetic test data still missing
- (decided 2026-12-06: A1 installation package with style PIP + file PIP; E1–E7 accepted)
