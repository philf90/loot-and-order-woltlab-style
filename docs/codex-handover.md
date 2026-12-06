# Codex / Claude Code handover
Target repo: philf90/loot-and-order-woltlab-style; WoltLab Suite 6.2.9.
1. Unpack final asset archive into repo root, preserving paths. Review git status and commit assets. Verify SHA256SUMS from root (macOS: shasum -a 256 -c SHA256SUMS).
2. Read AGENTS.md, CLAUDE.md, DESIGN.md, ROADMAP.md, docs/acceptance-criteria.md, docs/layout-specification.md, docs/asset-manifest.md, docs/frame-integration.md and docs/decoration-integration.md. Inspect reference/design-mockup.png and original logo.
3. Create a feature branch; inspect actual WoltLab 6.2.9 base style export and test installation. If absent, document blocker and prepare only version-independent work; do not fabricate package format or selectors.
4. Implement native style variables and modular SCSS first; templates only if necessary. Keep all content live. Resolve asset paths against the actual installed style. Never edit core or production.
5. Create reproducible build and importable archive only after verifying export format. Test actual import, responsive screenshots, keyboard/contrast, forum, editor, navigation, login and installed optional apps. Compare to mockup. Report test evidence and discrepancies.
6. Open a reviewable PR. Do not deploy or mark release ready without user approval.
Open items: base style export, licensed test instance, list of installed apps, font acquisition/license review, public fan-art rights review, visual approval of derivative logo and optimized images. No WoltLab import/browser tests completed.
