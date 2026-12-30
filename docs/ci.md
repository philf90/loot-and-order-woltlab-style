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
  slideshow/<version>/de.pf90.lootandorder.slideshow_v<version>.tar.gz        Slideshow-Paket (ab 0.1.0, docs/slideshow-package.md)
  slideshow/<version>/SHA256SUMS
```

Eine Version liegt dort, sobald ihr Stand in `main` ist (Workflow „Release“). Zusätzlich setzt der Workflow die Tags
`style-v<version>`, `avatars-v<version>`, `roster-v<version>`, `applications-v<version>`, `trophies-v<version>`, `raids-v<version>`, `winter-v<version>` und `slideshow-v<version>`. Eine veröffentlichte Version wird nie geändert oder gelöscht.

## Ablauf für eine neue Version

1. Änderung auf einem Branch; bei Änderungen am Paketinhalt die Version erhöhen (`src/release.conf` `LO_VERSION`,
   `LO_DATE` bzw. `packages/avatars/release.conf` `AV_VERSION`, `AV_DATE` bzw. `packages/roster/release.conf`
   `RO_VERSION`, `RO_DATE`, `packages/applications/release.conf` `AP_VERSION`, `AP_DATE` bzw. `packages/trophies/release.conf` `TR_VERSION`, `TR_DATE` bzw. `packages/raids/release.conf` `RA_VERSION`, `RA_DATE` bzw. `packages/winter/release.conf` `WI_VERSION`, `WI_DATE` bzw. `packages/slideshow/release.conf` `SL_VERSION`, `SL_DATE`) und Versionshinweise schreiben (Stil: Überschrift `## <version>` in
   `docs/release-notes.md`; Avatar-Paket: `## Versionshinweise <version>` in `docs/avatar-package.md`; Roster-Paket:
   `## Versionshinweise <version>` in `docs/roster-package.md`; Bewerbungs-Paket: `## Versionshinweise <version>` in
   `docs/applications-package.md`; Trophäen-Paket: `## Versionshinweise <version>` in `docs/trophies-package.md`; Raid-Paket: `## Versionshinweise <version>` in `docs/raids-package.md`; Winter-Paket: `## Versionshinweise <version>` in `docs/winter-package.md`; Slideshow-Paket: `## Versionshinweise <version>` in `docs/slideshow-package.md`). Bei Paketen mit Update-Weg die `fromversion`-Anweisung in `package.xml.in` prüfen.
   Neue Version und Hinweise gehören in denselben Push, sonst endet der Job `build` bei „Release-Regeln“. Vorher prüfbar mit `bash scripts/ci/releases.sh check`.
2. Push → Workflow „CI“ prüft (unten); die gebauten Archive stehen 7 Tage als Artefakt `pakete-<commit>` am Lauf
   (für Tests auf der Testinstanz vor dem Merge). Scheitert nur der Upload, z. B. bei vollem Artefakt-Speicher,
   bleibt der Job grün und zeigt eine Warnung; fehlende Pakete, Builds und Prüfungen machen ihn weiterhin rot.
   Downloads von GitHub (XSD-Dateien, Core-Teile) wiederholen die Skripte bei Fehlern
   (XSD bis zu 6-mal mit wachsendem Abstand, Core bis zu 4 Versuche; am 2026-12-25 reichten 4 Versuche in 6 s nicht).
   Die XSD-Dateien kommen ab 2026-12-27 aus einem Zwischenspeicher (s. „Zwischenspeicher der XSD-Dateien“).
3. Pull Request nach `main`, Merge nur bei grüner CI.
4. Nach dem Merge baut der Workflow „Release“ alle Pakete erneut, legt jede noch nicht veröffentlichte Version unter
   `releases/` ab und committet sie als `github-actions[bot]` direkt nach `main` („Release: … (automatisch, Quelle
   <commit>)“). Wer danach weiterarbeitet, holt diesen Commit zuerst (`git pull` bzw. `main` in den Branch mergen).

## Prüfungen

| Workflow | Auslöser | Job | Prüft |
|---|---|---|---|
| CI (`.github/workflows/ci.yml`) | Push auf jeden Branch außer `main`; Pull Requests (aus Forks; für Branches dieses Repositorys zählt der Push-Lauf auf demselben Commit) | `lint` | `scripts/ci/lint.sh`: `bash -n`, `php -l`, `node --check`, Python-Syntax, JSON; keine `.env`-Dateien |
| | | `build` | alle acht Builds mit allen eingebauten Prüfungen (XSD 6.2.9, SCSS-Testkompilat mit scssphp 2.1.0 des Core, Archivregeln, Avatar-Logiktest, Bildregeln, Roster-Logiktest gegen die bereinigten API-Fixtures, Bewerbungs-Regeltest und SCSS-Testkompilat des Bewerbungs-Pakets, Sprachvariablen-Abdeckung, Trophäen-Katalog gegen Manifest, Roster-Bedingungen und Bild-Prüfsummen, Raid-Logiktest, SCSS-Testkompilat, JS-Syntax und Template-/Sprach-/Endpunkt-Prüfungen des Raid-Pakets, Zeitraum-Logiktest, SCSS-Testkompilat und Grafik-Abgleich des Winter-Pakets, Logiktest und Template-Abgleich des Slideshow-Pakets); `SHA256SUMS` im Wurzelverzeichnis; Release-Regeln (`scripts/ci/releases.sh check`) |
| | | `integration` | Datenbank- und Browsertests gegen ein vollständiges WoltLab 6.2.9 mit allen Paketen (Abschnitt unten) |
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

## Statische Analyse (PHPStan, seit 2026-12-26)

`scripts/ci/phpstan.sh` läuft im Job `build` vor den Builds und prüft alle Pakete auf Stufe 5 gegen die Klassen des Core 6.2.9
(derselbe gepinnte Commit wie die Builds). Dauer rund 7 Sekunden. Die Version steht in `tests/ci/phpstan/composer.lock` (2.4.1).

- Einstellungen und begründete Ausnahmen: `tests/ci/phpstan/phpstan.neon`. Es gibt keine Sammelliste alter Fehler (Baseline); eine nicht
  mehr nötige Ausnahme lässt den Lauf scheitern.
- Beim Einrichten fand sie im Umbau zu Roster 0.26.0 einen Aufruf mit sechs statt vier Parametern: Symbole für Spezialisierungen und
  Berufe wären nicht mehr geladen worden. Gegenprobe: mit diesem Fehler endet der Lauf rot.
- Der Kalender von WoltLab ist nicht frei verfügbar; geprüft wird gegen den Ersatz `tests/raids/stub-calendar/`.

## Datenbank- und Browsertests (Job `integration`, seit 2026-12-25)

Freigabe des Inhabers: F2 (die CI darf ein vollständiges WoltLab von `assets.woltlab.com` laden) und Etappe 2
(`docs/guild-plugins-open-items.md` O10).

1. `scripts/ci/integration-setup.sh` installiert das offizielle Archiv 6.2.9 (SHA-256 geprüft) und über das ACP nacheinander
   Stil, Avatare, Roster, Bewerbungen, Trophäen, den Kalender-Ersatz `tests/raids/stub-calendar/`, Raids, Winter,
   den Slideshow-Ersatz `tests/slideshow/stub-slideshow/` und Slideshow, jeweils den frischen Build des Commits. Danach legt es einen Schnappschuss von Datenbank und Dateien an.
2. `scripts/ci/integration-test.sh [test …]` setzt vor **jedem** Test auf den Schnappschuss zurück und führt alle Tests aus,
   auch wenn einer fehlschlägt. Bei einem Fehler zeigt es alle fehlgeschlagenen Prüfungen, das Ende der Ausgabe und die letzten Einträge im Fehlerprotokoll.

| Test | Datei | Prüfungen |
|---|---|---|
| `api-client`, `armory-lock`, `armory-refresh`, `character-store`, `game-icons`, `guild-member-group`, `incomplete-responses`, `log-secrets`, `recipe-refresh` | `tests/roster/<name>-test.php` | 131 + 5, 6, 62, 113, 68, 38, 52, 147, 96 |
| `talent-tree-refresh`, `guild-photo` | `tests/roster/<name>-test.php` | 54, 19 |
| `talent-photo` | `tests/roster/talent-photo-local.cjs` | 83 im Browser, mit axe-core |
| `guild-hall` | `tests/roster/guild-hall-test.php` | 90 |
| `guild-hall-browser` | `tests/roster/guild-hall-local.cjs` | 538 im Browser, mit axe-core und Kontrastmessung |
| `market-refresh` | `tests/roster/market-refresh-test.php` | 68 |
| `workbench-browser` | `tests/roster/workbench-local.cjs` | 359 im Browser, mit axe-core und Kontrastmessung |
| `item-refresh`, `quest-link-refresh` | `tests/roster/<name>-test.php` | 46, 55 |
| `quest-place-refresh` | `tests/roster/quest-place-refresh-test.php`, dazu mit abgeschalteter Einstellung | 76, 32 |
| `quest-map` | `tests/roster/quest-map-test.php` (mit `scripts/testenv/seed-quest-maps.php`, erfundene Karten) | 26 |
| `quest-maps-browser` | `tests/roster/quest-maps-local.cjs` (mit `scripts/testenv/seed-quest-maps.php`) | 1003 im Browser, mit axe-core und Kontrastmessung |
| `companion-map-browser` | `tests/roster/companion-map-local.cjs` (mit `scripts/testenv/seed-companion-map.php`) | 263 im Browser, mit axe-core und Kontrastmessung |
| `item-links-browser` | `tests/roster/item-links-local.cjs` (mit `scripts/testenv/seed-items.php`) | 101 im Browser, mit axe-core und Kontrastmessung |
| `quest-links-browser` | `tests/roster/quest-links-local.cjs` (mit `scripts/testenv/seed-quests.php`) | 231 im Browser, mit axe-core und Kontrastmessung |
| `roster-uninstall` | `tests/roster/uninstall-local.sh` (mit `tests/install-window.sh`) | Abrufe während der Deinstallation mit Gegenständen in einem Artikel, danach keine Reste |
| `battlenet-link` | `tests/roster/battlenet-link-test.php`, `battlenet-link-local.cjs` | 15, 15 im Browser |
| `application-store` | `tests/applications/application-store-test.php`, `application-login-test.php` | 65, 39 |
| `applications` | `tests/applications/e2e-local.cjs` (mit `e2e-helper.php`) | 42 im Browser |
| `avatars` | `tests/avatars/query-count-test.php` | 17 |
| `trophies` | `tests/trophies/install-check.php`, `resume-test.php` | 513, 18 |
| `raids` | `tests/raids/seed-local.php`, `e2e-local.cjs`, `cleanup-local.php` | 87 im Browser, 12 |
| `winter` | `tests/winter/e2e-local.cjs`, `tainted-style-test.php` | 66 im Browser, 4 |
| `raids-leadership` | `tests/raids/leadership-local.cjs` | 47 im Browser, mit axe-core |
| `raids-store` | `tests/raids/signup-store-test.php` | 22 |
| `privacy` | `tests/privacy/merge-store-test.php`, `privacy-local.cjs` | 12, 31 im Browser (Export und Zusammenführen im ACP) |
| `raids-install` | `tests/install-window.sh` | Abrufe während Deinstallation und Installation |
| `winter-install` | `tests/install-window.sh` | Abrufe während Installation und Deinstallation |
| `slideshow` | `tests/slideshow/articles-test.php` | 17 |
| `slideshow-install` | `tests/install-window.sh` | Abrufe während Deinstallation, Installation und Update von 0.1.0 |

**Keine Anfragen an Blizzard:** Die Zugangsdaten sind erfunden, der Proxy der Instanz zeigt auf einen geschlossenen Port.
Die Tests nutzen Attrappen und die bereinigten Fixtures.

**Kosten:** Der Job dauert auf GitHub 8 bis 15 Minuten (fünf Läufe: 8:05, 10:14, 11:08, 11:47 und mit 23 Gruppen 15:13; je nach Runner), mit 34 Gruppen 22:12 (28.12.2026). Abbruch nach 35 (bis dahin 25). Vom 1. bis 25. Dezember 2026 gab es 309 CI-Läufe durch Pushes; bei
170 von 265 auswertbaren war der Stand ohne Doku auf demselben Branch schon geprüft. Solche Pushes überspringen die Tests
(Hinweis am Lauf). Verglichen wird alles außer Markdown in `docs/` und im Hauptverzeichnis, `releases/` und
`tests/screenshots/`. Gemerkt wird nur ein grüner Lauf.

**Datum:** Der Winter-Test galt nur vom 01.12. bis 06.01.; er setzt den Zeitraum jetzt selbst. Nachgewiesen mit einer auf den
15.07.2027 gestellten Uhr (`faketime`): alle zwölf Tests grün. Für `winter-install` braucht das `NO_FAKE_STAT=1`: Der Core
markiert verfallene Caches mit dem Dateidatum 1, das `faketime` sonst mit verschiebt (dann scheinbar 500 bei der Deinstallation).

**Langsame Runner:** Der Lauf zu `6ba6b22` war rot, weil der Winter-Test 0,7 s nach dem Laden einmal ablas, ob Schnee gezeichnet
ist („1920: Schneefall gezeichnet“). Lokal auf einem überlasteten Kern nachgestellt: alte Fassung mit demselben Fehler rot,
neue Fassung (wartet bis zu 15 s) 51/51. Gegenprobe: Zeichnen abgeschaltet → 5 Fehler, Pause abgeschaltet → 1 Fehler.

**Nachweis, dass Fehler auffallen (2026-12-25):** Commit `5a8a42b` kehrte die 30-Tage-Löschung im Roster um. Der Job
wurde rot, genau `character-store` schlug fehl, die elf anderen Tests liefen weiter und waren grün. Auch `build` wurde rot
(Paketinhalt ohne neue Version geändert). Danach zurückgenommen; die Pakete sind byte-gleich mit den veröffentlichten. Lokal zusätzlich: Bestätigung der
Benachrichtigungen abgeschaltet (`application-store` rot), Methode entfernt (`character-store` rot), Rechteprüfung der
Raid-Kennzeichen mit falschem Fehlercode (`raids` rot).

**Lokal** (flüchtige Umgebung, als root, nach allen Builds; eine vorhandene Instanz löscht nur `reset.sh`):

```bash
bash scripts/testenv/reset.sh                 # nur bei vorhandener Instanz: löscht sie
bash scripts/ci/integration-setup.sh          # rund 2 Minuten
bash scripts/ci/integration-test.sh           # alle, rund 5 Minuten; oder z. B. … character-store raids
```

**Grenzen:** Der Kalender ist ein Ersatz (der echte ist nur mit Lizenz erhältlich). Nicht abgedeckt sind Updates von der
veröffentlichten Version, das Bewerbungsformular im Browser, das Forum, echte Antworten von Blizzard und E-Mail-Versand.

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

## Zwischenspeicher der XSD-Dateien (ab 2026-12-27)

Beauftragt vom Inhaber am 2026-12-27 („Ja, bau den Zwischenspeicher nach der Installation ein“). Anlass: Zwei Läufe an diesem Tag
(52156927812, 52161482124) wurden beim Bauen rot, weil `raw.githubusercontent.com` mit HTTP 503 antwortete; kein Test war gelaufen.

- Gespeichert wird `build/xsd` (21 Dateien des gepinnten Commits) mit `actions/cache`. `build` und `release` lesen und
  schreiben, `integration` liest nur. Gespeichert wird erst, wenn alle acht Builds durch sind.
- Die Build-Skripte sind unverändert: Sie laden nur fehlende Dateien und prüfen jede bei jedem Lauf gegen die eingetragene
  SHA-256, auch die aus dem Zwischenspeicher. Eine veränderte Datei macht den Build rot.
- Schlüssel: `scripts/ci/xsd-key.sh` aus `WCF_COMMIT` und allen eingetragenen Prüfsummen, ohne Ersatzschlüssel. Ändert sich
  etwas davon, werden alle Dateien neu geladen.
- Fehlt der Speicher (erster Lauf eines Branches ohne Stand auf `main`, von GitHub nach 7 Tagen ohne Zugriff gelöscht), laden
  die Skripte wie bisher mit Wiederholungen.
- Nicht gespeichert: die Core-Teile aus `scripts/ci/setup-wcf.sh`. Ein Ausfall von `github.com` kann einen Lauf weiterhin rot
  machen.
- Lokal geprüft: vier Builds mit gespeicherten Dateien und gesperrtem `curl` grün, 0 Abrufe; veränderte Datei → „checksum
  mismatch“; anderer Commit → anderer Schlüssel.

## Grenzen

- Die Workflows nutzen nur `actions/checkout`, `actions/upload-artifact` und `actions/cache` (offizielle Actions, auf Commit
  gepinnt), Pakete aus den Ubuntu-Quellen des Runners und für `integration` Playwright (Version und Prüfsummen in
  `tests/ci/package-lock.json`) sowie das WoltLab-Archiv (SHA-256 geprüft).
- `main` bleibt ungeschützt (Entscheidung 2026-12-09: „ungeschützt lassen“): Die CI verhindert einen Merge nicht
  technisch; gemergt wird nur bei grüner CI. Eine Regel „CI muss grün sein“ würde in der klassischen Form auch den
  Release-Commit des Workflows blockieren (er hat beim Push noch keine Prüfungen).
- Ältere Versionen (Stil bis 1.0.0, Avatar-Paket bis 1.0.0) liegen nicht unter `releases/`; sie sind aus ihren Commits
  reproduzierbar (Prüfsummen in `docs/release-notes.md` und `docs/avatar-package.md`).
- Größe: je Release etwa 2,1 MB (Stil-Paket) + 2,1 MB (Importarchiv) bzw. 1,4 MB (Avatar-Paket) im Repository.
