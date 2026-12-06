# Roadmap

Status legend: [x] done · [~] in progress / partially done · [ ] open. "Tested" is stated explicitly where applicable.

## Preparation (ChatGPT phase)
- [x] Repository and target version defined
- [x] Initial visual concept and logo created
- [x] Initial repository structure and documentation
- [x] Transfer original references and header artwork — all 24 manifest files present, byte sizes and dimensions verified (2026-12-06); SHA-256 not verifiable because `SHA256SUMS` is missing
- [~] Generate and approve remaining graphics; optimize derivatives — visual approval of derivative logo/optimized images still open; 512 × 512 favicon template required (see docs/implementation-plan.md, G1)
- [ ] Obtain WoltLab 6.2.9 base style export and test installation — Core package verified as freely available; Forum licence and base export pending
- [x] Handover to Codex or Claude Code for implementation

## Implementation (see docs/implementation-plan.md)
- [x] Phase 1 – Technical inventory (2026-12-06): docs/technical-analysis.md, docs/implementation-plan.md, docs/development-environment.md, docs/reference/woltlab-6.2.9-style-variables.md
- [ ] Phase 2 – Development environment (awaiting approval; Forum licence required for full scope)
- [ ] Phase 3 – Style foundation (tokens, typography, SCSS architecture, base layout)
- [ ] Phase 4 – Core components (header, logo, navigation, hero, frames, sidebar, footer)
- [ ] Phase 5 – Forum components (blocked until Forum is installed in the test instance)
- [ ] Phase 6 – Further WoltLab components
- [ ] Phase 7 – Responsive design
- [ ] Phase 8 – Quality control (browser, accessibility, performance, mockup comparison)
- [ ] Phase 9 – Packaging (build, validation, import/update/uninstall test)
- [ ] Phase 10 – Release 1.0.0 after approval

## Open decisions (owner feedback required)
- A1 delivery form (recommended: installation package with style PIP + file PIP)
- E1–E7 design deviations caused by native WoltLab structure (see docs/implementation-plan.md §2)
