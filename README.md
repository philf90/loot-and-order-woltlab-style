# Loot & Order – Horde Edition

Custom style for WoltLab Suite 6.2.9, for the World of Warcraft Forever Horde guild Loot & Order (EU Normal).

Status (2026-12-08): Phase 8 (quality control) in progress, 8b QA suite done with style v0.6.27 (acceptance pending); style package v0.6.27 and avatar package v0.1.2 installed and tested on the local test instance and the owner's test instance (not on the target site). Two packages:

- Style: sources in `src/`, build `LO_WCF_DIR=<wcf-dir> bash scripts/build.sh` → `dist/`.
- Avatar package (default avatar by race and class): sources in `packages/avatars/`, build `bash scripts/build-avatars.sh` → `dist/avatars/`; see docs/avatar-package.md.

QA suite (Playwright, axe-core locally, focus, network): docs/qa-suite.md (`cd tests/qa && npm ci` once); mockup comparison: docs/mockup-comparison.md.

See ROADMAP.md, DESIGN.md, AGENTS.md, docs/implementation-plan.md and docs/development-environment.md. Package identifiers are provisional (`com.example.…`). Do not deploy to production until import and functional tests pass.
