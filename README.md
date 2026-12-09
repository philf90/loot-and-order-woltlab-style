# Loot & Order – Horde Edition

Custom style for WoltLab Suite 6.2.9, for the World of Warcraft Forever Horde guild Loot & Order (EU Normal).

Status (2026-12-09): **Packages built in the repository** — style 1.0.1 and avatar package 1.1.0 ready to install under `releases/` (docs/ci.md). **Avatar package 1.1.0** built, tested locally and installed on the test instance, accepted 2026-12-09 (class list filtered by race in the form). **Style 1.0.1 and avatar package 1.0.0** accepted 2026-12-09, tested locally and installed on the test instance (avatar rework: 10 class medallions, classes limited per race; style shows the medallions round; `docs/avatar-package.md`). **Release 1.0.0** built, tested and accepted (2026-12-09); installation on the target site by the owner — release notes `docs/release-notes.md`, installation guide `docs/installation.md`; Phases 1–9 accepted. Earlier: 8b QA suite done with style v0.6.27, owner feedback implemented in v0.6.28–v0.6.31 (accepted). Final package identifiers `de.pf90.lootandorder.style` (v0.6.32) and `de.pf90.lootandorder.avatars` (v0.1.4) installed and tested locally and on the owner's test instance (switch done 2026-12-08); style v0.6.34 adds the Horde look for the third-party Gamification plugin and the box "Dein Charakter" embeds its progress bar and an ACP link (installed on both instances, accepted 2026-12-08); v0.6.35/v0.6.36 add browser tests in Chromium, Firefox and WebKit (0 findings) and a read-only performance measurement, with two accessibility fixes (level digit 19 px, quick-option spacing). Not on the target site. Two packages:

- **Ready-to-install packages:** `releases/style/<version>/` and `releases/avatars/<version>/`, built and published by GitHub Actions after every merge into `main`; checks on every branch and pull request — see docs/ci.md. Nobody needs to build by hand.
- Style: sources in `src/`, build `LO_WCF_DIR=<wcf-dir> bash scripts/build.sh` → `dist/` (CI: `scripts/ci/setup-wcf.sh` provides the core parts).
- Avatar package (default avatar by class; race limits the selectable classes; from 1.0.0): sources in `packages/avatars/`, build `bash scripts/build-avatars.sh` → `dist/avatars/`; see docs/avatar-package.md.
- ACP content (not part of either package, e.g. sidebar box "Dein Charakter"): `content/`, created with scripts under `scripts/testenv/`; see content/README.md.

QA suite (Playwright, axe-core locally, focus, network): docs/qa-suite.md (`cd tests/qa && npm ci` once); mockup comparison: docs/mockup-comparison.md.

See ROADMAP.md, DESIGN.md, AGENTS.md, docs/implementation-plan.md and docs/development-environment.md. Licence: see LICENSE (code MIT, graphics all rights reserved, Cinzel OFL 1.1). Do not deploy to production until import and functional tests pass.
