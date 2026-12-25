# Build, CI und Releases

Die Pakete werden im Repository gebaut, nicht von Hand: Der Projektverantwortliche führt keinen Build aus
(Auftrag 2026-12-09: „Ich möchte den Build der Pakete nicht selbst ausführen. Das muss im Repo passieren für die
aktuellen Versionen und alle folgenden Versionen. Die Pakete müssen entsprechend durchversioniert in den passenden
Ordner liegen.“). GitHub Actions baut, prüft und legt jede neue Version ab.

## Wo die Pakete liegen

```
releases/
  style/<version>/de.pf90.lootandorder.style_v<version>.tar.gz          Paket (empfohlen)
  style/<version>/de.pf90.lootandorder.style_v<version>_import.tgz      nur Stilarchiv, ohne Cinzel (Notlösung)
  style/<version>/SHA256SUMS
  avatars/<version>/de.pf90.lootandorder.avatars_v<version>.tar.gz      Avatar-Paket
  avatars/<version>/SHA256SUMS
  roster/<version>/de.pf90.lootandorder.roster_v<version>.tar.gz        Roster-Paket (ab 0.1.0, docs/roster-package.md)
  roster/<version>/SHA256SUMS
  applications/<version>/de.pf90.lootandorder.applications_v<version>.tar.gz  Bewerbungs-Paket (ab 0.1.0, docs/applications-package.md)
  applications/<version>/SHA256SUMS
  trophies/<version>/de.pf90.lootandorder.trophies_v<version>.tar.gz          Trophäen-Paket (ab 0.1.0, docs/trophies-package.md)
  trophies/<version>/SHA256SUMS
  raids/<version>/de.pf90.lootandorder.raids_v<version>.tar.gz                Raid-Paket (ab 0.1.0, docs/raids-package.md)
  raids/<version>/SHA256SUMS
  winter/<version>/de.pf90.lootandorder.winter_v<version>.tar.gz              Winter-Paket (ab 0.1.0, docs/winter-package.md)
  winter/<version>/SHA256SUMS
```

Eine Version liegt dort, sobald ihr Stand in `main` ist (Workflow „Release“). Zusätzlich setzt der Workflow die Tags
`style-v<version>`, `avatars-v<version>`, `roster-v<version>`, `applications-v<version>`, `trophies-v<version>`, `raids-v<version>` und `winter-v<version>`. Eine veröffentlichte Version wird nie geändert oder gelöscht.

## Ablauf für eine neue Version

1. Änderung auf einem Branch; bei Änderungen am Paketinhalt die Version erhöhen (`src/release.conf` `LO_VERSION`,
   `LO_DATE` bzw. `packages/avatars/release.conf` `AV_VERSION`, `AV_DATE` bzw. `packages/roster/release.conf`
   `RO_VERSION`, `RO_DATE`, `packages/applications/release.conf` `AP_VERSION`, `AP_DATE` bzw. `packages/trophies/release.conf` `TR_VERSION`, `TR_DATE` bzw. `packages/raids/release.conf` `RA_VERSION`, `RA_DATE` bzw. `packages/winter/release.conf` `WI_VERSION`, `WI_DATE`) und Versionshinweise schreiben (Stil: Überschrift `## <version>` in
   `docs/release-notes.md`; Avatar-Paket: `## Versionshinweise <version>` in `docs/avatar-package.md`; Roster-Paket:
   `## Versionshinweise <version>` in `docs/roster-package.md`; Bewerbungs-Paket: `## Versionshinweise <version>` in
   `docs/applications-package.md`; Trophäen-Paket: `## Versionshinweise <version>` in `docs/trophies-package.md`; Raid-Paket: `## Versionshinweise <version>` in `docs/raids-package.md`; Winter-Paket: `## Versionshinweise <version>` in `docs/winter-package.md`). Bei Paketen mit Update-Weg die `fromversion`-Anweisung in `package.xml.in` prüfen.
2. Push → Workflow „CI“ prüft (unten); die gebauten Archive stehen 7 Tage als Artefakt `pakete-<commit>` am Lauf
   (für Tests auf der Testinstanz vor dem Merge). Scheitert nur der Upload, z. B. bei vollem Artefakt-Speicher,
   bleibt der Job grün und zeigt eine Warnung; fehlende Pakete, Builds und Prüfungen machen ihn weiterhin rot.
   Downloads von GitHub (XSD-Dateien, Core-Teile) versuchen die Skripte bis zu 4-mal im Abstand von 2 s.
3. Pull Request nach `main`, Merge nur bei grüner CI.
4. Nach dem Merge baut der Workflow „Release“ alle Pakete erneut, legt jede noch nicht veröffentlichte Version unter
   `releases/` ab und committet sie als `github-actions[bot]` direkt nach `main` („Release: … (automatisch, Quelle
   <commit>)“). Wer danach weiterarbeitet, holt diesen Commit zuerst (`git pull` bzw. `main` in den Branch mergen).

## Prüfungen

| Workflow | Auslöser | Job | Prüft |
|---|---|---|---|
| CI (`.github/workflows/ci.yml`) | Push auf jeden Branch außer `main`; Pull Requests (aus Forks; für Branches dieses Repositorys zählt der Push-Lauf auf demselben Commit) | `lint` | `scripts/ci/lint.sh`: `bash -n`, `php -l`, `node --check`, Python-Syntax, JSON; keine `.env`-Dateien |
| | | `build` | alle sieben Builds mit allen eingebauten Prüfungen (XSD 6.2.9, SCSS-Testkompilat mit scssphp 2.1.0 des Core, Archivregeln, Avatar-Logiktest, Bildregeln, Roster-Logiktest gegen die bereinigten API-Fixtures, Bewerbungs-Regeltest und SCSS-Testkompilat des Bewerbungs-Pakets, Sprachvariablen-Abdeckung, Trophäen-Katalog gegen Manifest, Roster-Bedingungen und Bild-Prüfsummen, Raid-Logiktest, SCSS-Testkompilat, JS-Syntax und Template-/Sprach-/Endpunkt-Prüfungen des Raid-Pakets, Zeitraum-Logiktest, SCSS-Testkompilat und Grafik-Abgleich des Winter-Pakets); `SHA256SUMS` im Wurzelverzeichnis; Release-Regeln (`scripts/ci/releases.sh check`) |
| Release (`.github/workflows/release.yml`) | Push auf `main`, manuell | `release` | wie oben, dann `releases.sh publish`, Commit, Tags |

Release-Regeln (`scripts/ci/releases.sh`), geprüft gegen den veröffentlichten Stand auf `origin/main`:
- Eine veröffentlichte Version muss byte-gleich gebaut werden. Ändert ein Branch den Paketinhalt, ohne die Version zu
  erhöhen, schlägt `build` fehl („sources changed without a version bump“).
- Eine neue Version hat die Form `x.y.z`, ist größer als jede veröffentlichte Version des Pakets und hat
  Versionshinweise (Überschriften oben).
- `releases/` schreibt nur der Release-Workflow; ändert ein Branch dort etwas, schlägt `build` fehl.
- Jede veröffentlichte Version hat eine `SHA256SUMS`, die genau zu ihren Dateien passt.

Lokal dieselben Prüfungen (nach den Builds): `bash scripts/ci/lint.sh`, `git fetch origin main`,
`bash scripts/ci/releases.sh check`.

## Reproduzierbarkeit

Die Archive sind byte-gleich, egal wo gebaut wird: feste Zeitstempel aus `LO_DATE`/`AV_DATE`/`RO_DATE`/`AP_DATE`, sortierte Einträge,
Eigentümer 0, normierte Rechte, `gzip -n`, `LC_ALL=C` in allen Build-Skripten. Für das SCSS-Testkompilat holt
`scripts/ci/setup-wcf.sh` scssphp und die Core-Mixins aus `github.com/WoltLab/WCF` am selben gepinnten Commit wie die
XSDs (Tag 6.2.9, `a0c961b3…`; nur lesend, nach `build/wcf/`, nicht versioniert). `update.woltlab.com` wird nicht
angesprochen.

Nachweis 2026-12-09 (frischer Klon, `LC_ALL=C`, Core aus GitHub statt der lokalen Installation): Stil 1.0.1
`5727fbaa…`, Importarchiv `d03ba711…`, Avatar-Paket 1.1.0 `cbcc5f8f…` – identisch mit den lokal gebauten, auf der
Testinstanz getesteten und abgenommenen Archiven. Erster Lauf auf GitHub (Commit `340db30`, Ubuntu 24.04): `lint` und
`build` grün auf beiden Branches, dieselben drei Prüfsummen (Hinweise am Prüflauf). Erster Release-Lauf nach dem Merge von
#3 (`3df251d`): grün, Bot-Commit `3ed043b` mit `releases/style/1.0.1/` und `releases/avatars/1.1.0/`, Tags
`style-v1.0.1` und `avatars-v1.1.0`; `sha256sum -c` in beiden Ordnern OK, Prüfsummen wie oben. Release nach dem Merge
von #8 (`decddcb`, 2026-12-10): grün, Bot-Commit `58d49d0` mit `releases/style/1.0.2/` und
`releases/applications/0.1.2/`, Tags `style-v1.0.2` und `applications-v0.1.2`; Prüfsummen `ddc5f60f…`, `07752360…`,
`08068220…` = die lokal und auf der Testinstanz getesteten Archive. Release nach dem Merge von #11 (`f117764`,
2026-12-11, Lauf 48750723099): grün, Bot-Commit `3b796ce` mit `releases/roster/0.8.4/` und
`releases/applications/0.2.2/`, Tags `roster-v0.8.4` und `applications-v0.2.2`; `sha256sum -c` in beiden Ordnern OK,
Prüfsummen `612deb09…` und `1decf618…` = die lokal und auf der Testinstanz getesteten Archive. Release nach dem Merge
von #13 (`43abee6`, 2026-12-11, Lauf 48775154459): grün, Bot-Commit `3441c3d` mit `releases/roster/0.9.0/` und
`releases/applications/0.2.3/`, Tags `roster-v0.9.0` und `applications-v0.2.3`; `sha256sum -c` in beiden Ordnern OK,
Prüfsummen `1b4d36fc…` und `a0e16583…` = die lokal und auf der Testinstanz getesteten Archive. Release nach dem Merge
von #36 (`202fa5e`, 2026-12-14, Lauf 49305674409): grün, Bot-Commit `ff94723` mit `releases/raids/0.1.2/`, Tag
`raids-v0.1.2`; Prüfsumme `742c7c08…` = das lokal und auf der Testinstanz getestete und abgenommene Archiv. Die Regeln oben wurden in einem Sandkasten-Repository mit zehn Fällen
geprüft (neu, Veröffentlichung, erneuter Lauf ohne Änderung, Prüfung gegen veröffentlichten Stand; Inhalt geändert ohne
Version, neue Version ohne Versionshinweise, mit Versionshinweisen, niedrigere Version, Änderung an `releases/`,
Version mit Leerzeichen) – Ergebnis jeweils wie erwartet (`docs/development-environment.md` §5c-30).

## Grenzen

- Die Workflows nutzen nur `actions/checkout` und `actions/upload-artifact` (offizielle Actions, auf Commit gepinnt)
  und Pakete aus den Ubuntu-Quellen des Runners.
- `main` bleibt ungeschützt (Entscheidung 2026-12-09: „ungeschützt lassen“): Die CI verhindert einen Merge nicht
  technisch; gemergt wird nur bei grüner CI. Eine Regel „CI muss grün sein“ würde in der klassischen Form auch den
  Release-Commit des Workflows blockieren (er hat beim Push noch keine Prüfungen).
- Ältere Versionen (Stil bis 1.0.0, Avatar-Paket bis 1.0.0) liegen nicht unter `releases/`; sie sind aus ihren Commits
  reproduzierbar (Prüfsummen in `docs/release-notes.md` und `docs/avatar-package.md`).
- Größe: je Release etwa 2,1 MB (Stil-Paket) + 2,1 MB (Importarchiv) bzw. 1,4 MB (Avatar-Paket) im Repository.
