# ACP-Inhalte (nicht Teil der Pakete)

Vorlagen für Inhalte, die im ACP einer Instanz angelegt werden. Sie sind **nicht** im Stilpaket oder im Avatar-Paket
enthalten: Der Stil bleibt ohne Templates und funktioniert ohne diese Inhalte. Angelegt werden sie mit Skripten unter
`scripts/testenv/`, danach sind sie im ACP frei bearbeitbar.

| Datei | Inhalt | Anlage | Darstellung |
|---|---|---|---|
| `boxes/character-box.tpl` | Box „Dein Charakter“ (CMS-Box Typ „Template“, CSS-Klasse `loCharacterBox`): Profilteil wie die Core-Box „Angemeldet als“ (`boxSignedInAs.tpl` 6.2.9) plus Kontrollzentrum, Benachrichtigungen, Moderation mit Zählern wie in der Benutzerleiste (`pageHeaderUser.tpl`) | `scripts/testenv/create-character-box.cjs` (übernimmt Position, Reihenfolge und Seitenzuordnung von „Angemeldet als“, beschränkt den Zugang auf „Registrierte Benutzer“, deaktiviert „Angemeldet als“; `--revert` löscht die Box und aktiviert „Angemeldet als“) | `src/scss/_sidebar.scss` (Gäste ausblenden, Linkliste) |
| `boxes/character-box-conversations.tpl` | Eintrag Konversationen; wird mit `LO_WITH_CONVERSATIONS=1` an der Stelle `{*@CONVERSATIONS@*}` eingesetzt. Nur mit installiertem Paket `com.woltlab.wcf.conversation` (nutzt `MODULE_CONVERSATION` und `$__wcf->getConversationHandler()`; geprüft gegen `__userPanelConversationDropdown.tpl` und `ConversationHandler.class.php` des Pakets, GitHub `WoltLab/com.woltlab.wcf.conversation`, Zweig `6.2`) | wie oben | wie oben |

Verwendete Core-Bestandteile (WoltLab Suite 6.2.9, lokal im Quelltext geprüft): Boxtyp `tpl`
(`Box::$availableBoxTypes`), Controller `AccountManagement`, `NotificationList`, `ModerationList`, Sprachvariablen
`wcf.user.controlPanel` („Kontrollzentrum“), `wcf.user.notification.notifications`, `wcf.moderation.moderation`,
Symbole `user-gear`, `bell`, `triangle-exclamation`, `comments` (`lib/system/style/fa-metadata.php`).

Angelegt (2026-12-08): lokal (Box 22) und auf der Testinstanz mit `LO_WITH_CONVERSATIONS=1` (Freigabe des
Projektverantwortlichen „zu 2: ja“; Protokoll `docs/development-environment.md` §5c-20).

Gäste: Das Skript setzt die Zugangsbeschränkung der Box (Reiter „Zugangsbeschränkung“: nicht für alle sichtbar, Zugang
für „Registrierte Benutzer“, Gruppentyp 3). Der Core gibt die Box dann Gästen nicht aus (`Box::isAccessible()` über
`SimpleAclResolver`; lokal geprüft: 0 Treffer für `loCharacterBox` im Gast-HTML). Rückfall, falls die Beschränkung
entfernt wird: Der Core zeigt eine Box vom Typ „Template“ auch dann, wenn die Vorlage nichts ausgibt (`Box::hasContent()`
prüft den Vorlagentext); der Stil blendet sie dann per CSS aus. Bedingungen (Reiter „Bedingungen“) sind nur
Seitenbedingungen; Objekttypen für `com.woltlab.wcf.condition.box` gibt es im Core 6.2.9 lokal keine.
