# ACP-Inhalte (nicht Teil der Pakete)

Vorlagen für Inhalte, die im ACP einer Instanz angelegt werden. Sie sind **nicht** im Stilpaket oder im Avatar-Paket
enthalten: Der Stil bleibt ohne Templates und funktioniert ohne diese Inhalte. Angelegt werden sie mit Skripten unter
`scripts/testenv/`, danach sind sie im ACP frei bearbeitbar.

Bildmaße für Artikel (Teaserbild, Artikelbild, Bilder im Text) mit Herleitung aus Core 6.2.9 und Messungen:
`docs/article-images.md`.

| Datei | Inhalt | Anlage | Darstellung |
|---|---|---|---|
| `boxes/character-box.tpl` | Box „Dein Charakter“ (CMS-Box Typ „Template“, CSS-Klasse `loCharacterBox`): Profilteil wie die Core-Box „Angemeldet als“ (`boxSignedInAs.tpl` 6.2.9) plus Kontrollzentrum, Benachrichtigungen, Moderation mit Zählern wie in der Benutzerleiste (`pageHeaderUser.tpl`); seit 2026-12-08 Link zur Administrationsoberfläche unter dem Rang (nur mit `admin.general.canUseAcp`) und Fortschritt des Fremdpakets „Gamification“ zwischen Profil und Links (nur wenn dessen Box geladen ist) | `scripts/testenv/create-character-box.cjs` (übernimmt Position, Reihenfolge und Seitenzuordnung von „Angemeldet als“, beschränkt den Zugang auf „Registrierte Benutzer“, deaktiviert „Angemeldet als“; `--revert` löscht die Box und aktiviert „Angemeldet als“; `--update` ersetzt nur den Vorlagentext) | `src/scss/_sidebar.scss` (Gäste ausblenden, Linkliste, ACP-Link), `src/scss/_gamification.scss` (Fortschritt, eigenständige Box ausblenden) |
| `boxes/character-box-conversations.tpl` | Eintrag Konversationen; wird mit `LO_WITH_CONVERSATIONS=1` an der Stelle `{*@CONVERSATIONS@*}` eingesetzt. Nur mit installiertem Paket `com.woltlab.wcf.conversation` (nutzt `MODULE_CONVERSATION` und `$__wcf->getConversationHandler()`; geprüft gegen `__userPanelConversationDropdown.tpl` und `ConversationHandler.class.php` des Pakets, GitHub `WoltLab/com.woltlab.wcf.conversation`, Zweig `6.2`) | wie oben | wie oben |
| `articles/raids/*.html` | Raid-Guides Tiefengrabhügel, Hyjalgipfel, Onyxias Hort (WoW Forever) für die Artikel-Kategorie „Dungeons & Raids“: Editor-HTML mit Mediathek-Platzhaltern, 34 Grafiken, 3 Teaser-Bilder (`teaser/`, Bilder des Inhabers, zugeschnitten mit `scripts/build-raid-teasers.py`), `manifest.json`; Erzeugung, Filterprüfung und Anlage in `articles/raids/README.md` | erzeugt mit `scripts/build-raid-articles.cjs`, geprüft mit `scripts/check-raid-articles.php`, angelegt mit `scripts/testenv/create-raid-articles.cjs`; Testinstanz 2026-12-14: Artikel 3–5, Medien 3–36, veröffentlicht, Teaser-Bilder 37–39 seit 2026-12-15; Zielseite 2026-12-14: Artikel 2–4, Medien 1–34, veröffentlicht, Teaser-Bilder 35–37 seit 2026-12-15 | Core-Artikelansicht, keine eigene Stilregel |
| `articles/guides/*.html` | Guide „Gemütlicher Schlafsack“ (WoW Forever, Questreihe ab Stufe 14) für die Artikel-Kategorie „Einsteiger“: Editor-HTML mit Mediathek-Platzhaltern, 7 Grafiken (Routenschema, Koordinatenkarte je Station), Artikelbild und Teaser-Bild für Karten (Bild des Inhabers, erzeugt mit `scripts/build-guide-teasers.py`), `manifest.json`; Recherche, Prüfungen und Anlage in `articles/guides/README.md` | erzeugt mit `scripts/build-guide-articles.cjs`, geprüft mit `scripts/check-raid-articles.php`, anzulegen mit `LO_ARTICLE_DIR=content/articles/guides scripts/testenv/create-raid-articles.cjs`; Testinstanz 2026-12-16: Artikel 6, Medien 40–48; Zielseite 2026-12-16: Artikel 5, Medien 38–46; beide veröffentlicht 2026-12-16 | Core-Artikelansicht, keine eigene Stilregel |

Verwendete Core-Bestandteile (WoltLab Suite 6.2.9, lokal im Quelltext geprüft): Boxtyp `tpl`
(`Box::$availableBoxTypes`), Controller `AccountManagement`, `NotificationList`, `ModerationList`, Sprachvariablen
`wcf.user.controlPanel` („Kontrollzentrum“), `wcf.user.notification.notifications`, `wcf.moderation.moderation`,
Symbole `user-gear`, `bell`, `triangle-exclamation`, `comments`, `wrench` (`lib/system/style/fa-metadata.php`).

Ergänzung 2026-12-08 (Rückmeldung des Projektverantwortlichen: Fortschritt „direkt in der Box ‚Dein Charakter‘ …
zwischen Avatar und Kontrollzentrum … nur wenn das Plugin auch wirklich installiert und verfügbar ist“; „Unterhalb des
Administrator Badges … direkter Link zur Administrationsoberfläche … nur wenn der User auch ein Admin ist und Zugriff auf
das Backend hat“):

- ACP-Link: Bedingung `$__wcf->session->getPermission('admin.general.canUseAcp')`, Ziel `{link isACP=true}{/link}`, Text
  `wcf.global.acp.short` („Administration“, Core-Sprachvariable aus Paket 1, `language/1_wcf.global.php`). Bedingung
  und Ziel wie der Eintrag im Benutzermenü des Core (`pageHeaderUser.tpl` 6.2.9, Z. 57–63); dessen Text
  `wcf.global.acp` („Administrationsoberfläche“) wurde neben dem Avatar abgeschnitten (Rückmeldung 2026-12-08: „Es
  muss ein kürzerer Begriff verwendet werden“). Gilt für jede Gruppe mit ACP-Zugriff, nicht nur für „Administratoren“.
- Fortschritt: `$__wcf->getBoxHandler()->getBoxByIdentifier('design.darkwood.userlevel.gamification.box')` (Kennung aus
  der ausgelieferten Seite der Testinstanz). Der BoxHandler kennt nur Boxen, die für die aktuelle Seite geladen und
  nicht deaktiviert sind (`BoxHandler::loadBoxes()`, `box.isDisabled = 0`); ohne Paket oder bei deaktivierter Box ist
  das Ergebnis `null` und der Block entfällt. Inhalt über `Box::getContent()`; der Controller berechnet ihn nur einmal
  (`AbstractBoxController::getContent()`), die eigenständige Box blendet der Stil aus, sobald der Block ausgegeben ist.
  Folge: Wer die Paketbox im ACP deaktiviert, entfernt den Fortschritt auch aus „Dein Charakter“.

Angelegt (2026-12-08): lokal (Box 22) und auf der Testinstanz mit `LO_WITH_CONVERSATIONS=1` (Freigabe des
Projektverantwortlichen „zu 2: ja“; Protokoll `docs/development-environment.md` §5c-20). Aktualisiert mit `--update`
(2026-12-08): lokal Box 22, Testinstanz Box 26 (§5c-24).

Gäste: Das Skript setzt die Zugangsbeschränkung der Box (Reiter „Zugangsbeschränkung“: nicht für alle sichtbar, Zugang
für „Registrierte Benutzer“, Gruppentyp 3). Der Core gibt die Box dann Gästen nicht aus (`Box::isAccessible()` über
`SimpleAclResolver`; lokal geprüft: 0 Treffer für `loCharacterBox` im Gast-HTML). Rückfall, falls die Beschränkung
entfernt wird: Der Core zeigt eine Box vom Typ „Template“ auch dann, wenn die Vorlage nichts ausgibt (`Box::hasContent()`
prüft den Vorlagentext); der Stil blendet sie dann per CSS aus. Bedingungen (Reiter „Bedingungen“) sind nur
Seitenbedingungen; Objekttypen für `com.woltlab.wcf.condition.box` gibt es im Core 6.2.9 lokal keine.
