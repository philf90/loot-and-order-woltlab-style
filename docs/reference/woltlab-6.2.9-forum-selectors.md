# WoltLab Suite 6.2.9 + Forum 6.2.9 – Selektor-Inventar (aus ausgeliefertem HTML)

Stand: 2026-12-07 · Status: **erhoben** (nur Lesezugriffe, Stil „WoltLab Suite Core 6.0“, `style-1`, ohne Anpassungen)

## Quelle und Methode

- Instanz: Core+Forum-Testinstanz des Projektverantwortlichen (`https://woltlab.pf90.de/`), WoltLab Suite Core 6.2.9,
  Forum (`com.woltlab.wbb`) 6.2.9; installierte Pakete siehe `docs/development-environment.md` §5c.
- Inhalte: ausschließlich die synthetischen Testdaten aus `docs/development-environment.md` §5d.
- Abruf mit Playwright/Chromium am 2026-12-07; gespeichert wurde das gerenderte DOM (`page.content()`), also
  **inklusive** der durch JavaScript ergänzten Elemente. Desktop 1440 × 900, mobil 375 × 900 (`isMobile`, Touch).
- Klassen wurden mit `scripts/extract-selectors.py` aus diesen Dateien gezogen (erste Fundstelle, Anzahl, Bereich).
  Die HTML-Dateien selbst werden **nicht** versioniert (sie enthalten u. a. Benutzernamen aus der „Benutzer online“-Box).
- „Sichtbar“ in Abschnitt 11 heißt: `display ≠ none`, `visibility ≠ hidden` und Box größer 0 × 0 (per
  `getComputedStyle()`/`getBoundingClientRect()` gemessen).
- **Nicht** erhoben: Zustände ohne Testdaten (z. B. gelöschte/deaktivierte Beiträge, Moderationswarteschlange,
  Reaktionen mit Werten, beste Antwort, Labels/Präfixe, Themenformulare), Konversationen, Fehlerseiten,
  Login/Registrierung. Diese folgen bei Bedarf in Phase 5/6.

Die Spalte **Fundstelle** nennt Seite (Template laut `body[data-template]`), Betrachter und den Beleg (gekürzter
öffnender Tag aus dem ausgelieferten DOM; Daten-URIs gekürzt, Attribute teilweise weggelassen).

Betrachter: **CT** = `claude_test` (Administrator + Moderator), **OF** = `lo_test_officer` (Moderatoren),
**AN** = Gast.

## 1. Seitenrahmen (alle Frontend-Seiten)

| Selektor | Element | Fundstelle / Beleg | Hinweis |
|---|---|---|---|
| `html[data-color-scheme]` | `html` | alle Seiten: `<html dir="ltr" lang="de" data-color-scheme="light">` | Wert `light`/`dark`; bei `hasDarkMode = 0` immer `light` (lokal geprüft, siehe `development-environment.md` §3b) |
| `body#tpl_<app>_<template>` | `body` | `boardList` CT: `<body id="tpl_wbb_boardList" data-template="boardList" data-application="wbb" data-page-identifier="com.woltlab.wbb.BoardList">` | seitenspezifisches Scoping; weitere IDs siehe Tabelle 1a |
| `.pageContainer` › `.pageHeaderContainer` › `#pageHeader.pageHeader` | `div`/`header` | alle Seiten | |
| `.pageHeaderPanel` | `div` | im `#pageHeader` | enthält `.mainMenu` und `.userPanel` |
| `.mainMenu .boxMenu`, `.boxMenuLink`, `.boxMenuLinkTitle`, `.boxMenuHasChildren`, `.boxMenuDepth1`, `.boxMenuLinkOutstandingItems` | `ol`/`a`/`span` | `boardList` CT, Box `data-box-identifier="com.woltlab.wcf.MainMenu"` | `.boxMenuLinkOutstandingItems` = Zähler „8“ am Menüpunkt Forum |
| `.userPanel.userPanelLoggedIn`, `.userPanelItems` | `nav`/`ul` | `boardList` CT | |
| `.pageHeaderMenuMobile`, `.pageHeaderUserMobile`, `.pageHeaderSearchMobile` | `button` | `boardList` CT | nur mobil sichtbar (§11) |
| `.pageHeaderFacade` › `.pageHeaderLogo` › `.pageHeaderLogoLarge` / `.pageHeaderLogoSmall` | `div`/`img` | `boardList` CT | Large = Desktop, Small = mobil (§11) |
| `.pageHeaderSearch`, `.pageHeaderSearchInputContainer`, `.pageHeaderSearchType`, `#pageHeaderSearchInput.pageHeaderSearchInput`, `.pageHeaderSearchInputButton` | `div`/`input`/`button` | `boardList` CT | bei 1440 px **nicht sichtbar** (Overlay über Such-Button, vgl. E3) |
| `.pageNavigation` › `nav.breadcrumbs` › `.breadcrumbs__list` › `.breadcrumbs__item` › `.breadcrumbs__link`, `.breadcrumbs__title`, `.breadcrumbs__parent_indicator` | | `boardList` CT | BEM-Schreibweise in 6.2.9 |
| `section#main.main` | `section` | alle Seiten | |
| `#content.content`, `.content--sidebar-right` | `div` | `user` CT: `<div id="content" class="content content--sidebar-right">` | Modifikator nur bei Seitenleiste |
| `aside.sidebar.boxesSidebarRight` › `.boxContainer` › `section.box` › `h2.boxTitle` + `.boxContent` | | `boardList` CT | |
| `.boxWithEditButton`, `.boxEditButton` | `section`/`a` | `boardList` CT | nur für Benutzer mit Box-Bearbeitungsrecht |
| `.boxesFooterBoxes` › `.layoutBoundary` › `.boxContainer` › `section.box` | | `boardList` CT/AN | Statistik + „Benutzer online“; die Forum-Statistik ist ein `section.box` **ohne** `data-box-identifier` |
| `footer#pageFooter.pageFooter`, `.boxesFooter`, `.pageFooterCopyright` | | alle Seiten | |
| `.pageAction`, `.pageActionButtons`, `.pageActionButtonToTop` | | alle Seiten | |
| `.contentHeader`, `.contentHeaderTitle`, `h1.contentTitle`, `.contentHeaderDescription`, `nav.contentHeaderNavigation` | | `board` CT | |
| `.contentInteraction`, `.contentInteractionButtonContainer`, `.contentInteractionButtons`, `.contentInteractionButton`, `.contentInteractionDropdown` | | `board` CT | Aktionsleiste über Listen |
| `footer.contentFooter`, `nav.contentFooterNavigation` | | `board` CT | |

### 1a. Seitenkennungen (`body`)

| Seite | `body#id` | `data-page-identifier` | Abruf |
|---|---|---|---|
| Forenübersicht | `tpl_wbb_boardList` | `com.woltlab.wbb.BoardList` | `/forum/` |
| Forum | `tpl_wbb_board` | `com.woltlab.wbb.Board` | `/forum/index.php?board/5/` (zusätzlich `data-board-id`) |
| Thema | `tpl_wbb_thread` | `com.woltlab.wbb.Thread` | `/forum/index.php?thread/7/` (zusätzlich `data-board-id`, `data-thread-id`) |
| Thema erstellen | `tpl_wbb_threadAdd` | `com.woltlab.wbb.ThreadAdd` | `/forum/index.php?thread-add/&id=9` |
| Benutzerprofil | `tpl_wcf_user` | `com.woltlab.wcf.User` | `/index.php?user/3/` |
| Mitgliederliste | `tpl_wcf_membersList` | `com.woltlab.wcf.MembersList` | `/index.php?members-list/` |
| Artikel | `tpl_wcf_article` | `com.woltlab.wcf.Article` | `/index.php?article/1/` |
| Startseite (Dashboard) | `tpl_wcf_cms` | `com.woltlab.wcf.Dashboard` | `/` |

## 2. Forenübersicht (`boardList`)

| Selektor | Element | Fundstelle / Beleg | Hinweis |
|---|---|---|---|
| `.wbbBoardNodeContainerList` | `div` | CT: `<div class="wbbBoardNodeContainerList">` | Wurzel aller Kategorien |
| `.wbbBoardNodeContainer` + `--category`, `--collapsible` | `div` | CT: `<div class="wbbBoardNodeContainer wbbBoardNodeContainer--category" data-board-id="1">` | 4 × (Main Category + 3 Testkategorien) |
| `.wbbBoardNodeContainer__header`, `__headline`, `h2.wbbBoardNodeContainer__title`, `a.wbbBoardNodeContainer__link`, `__collapsibleButton` | | CT | dunkler Kategoriekopf laut Entwurf |
| `.wbbBoardNodeList` | `div` | CT: `<div id="wbbBoardNodeList1" class="wbbBoardNodeList">` | Pergamentfläche laut Entwurf |
| `.wbbBoardNode` + `--depth1`/`--depth2` | `div` | CT: `<div class="wbbBoardNode wbbBoardNode--depth2" data-board-id="2">` | eine Forenzeile |
| `.wbbBoardNode--unread` | `div` | CT, z. B. `data-board-id="4"` | Forum mit ungelesenen Themen |
| `.wbbBoardNode--externalLink` | `div` | CT, `data-board-id="12"` | Weiterleitungsforum; Statistik zeigt „Zugriffe“ |
| `.wbbBoardNode__icon`, `__markAsRead`, `__unreadIcon`, `__defaultIcon` | `div` | CT | Ordner-Icon; ungelesen = gefülltes Icon |
| `.wbbBoardNode__content`, `__headline`, `h3.wbbBoardNode__title`, `a.wbbBoardNode__link`, `__badge`, `__description` | | CT | `__badge` = Zahl ungelesener Themen |
| `.wbbBoardNode__stats`, `dl.plain.wbbBoardNode__statItem` + `--threads`/`--posts` | `div`/`dl` | CT: `<dl class="plain wbbBoardNode__statItem wbbBoardNode__statItem--threads">` | |
| `.wbbBoardNode__lastPosts` › `.wbbBoardNode__lastPost` › `__lastPostAvatar`, `__lastPostTitle`, `a.wbbBoardNode__lastPostLink.wbbTopicLink`, `__lastPostMeta`, `__lastPostAuthor`, `__lastPostTime` | | CT | bis zu zwei letzte Themen je Forum (Ankündigungen: 2) |
| `.wbbBoardNode__subBoards` › `dd.wbbBoardNode__subBoardList` › `.wbbBoardNode__subBoard` (+ `--unread`), `__subBoardIcon`, `__subBoardUnreadIcon`, `__subBoardDefaultIcon`, `__subBoardTitle`, `a.wbbBoardNode__subBoardLink` | | CT: `<div class="wbbBoardNode__subBoard wbbBoardNode__subBoard--unread" data-board-id="6">` | Unterforum „Vorstellungen (Test)“ |
| `ol.sidebarList.wbbSidebarThreadList` › `li.sidebarListItem` (+ `--unread`) › `__image`, `__content`, `h3.sidebarListItem__title`, `a.sidebarListItem__link`, `__meta`, `__meta__item`, `__meta__author`, `__meta__time` | | CT, Box `com.woltlab.wbb.LatestPosts` in `.boxesSidebarRight` | Sidebar „Letzte Beiträge“ |
| `a.ignoreBoardsButton` | `a` | CT | außerhalb `#content` |

## 3. Forum / Themenliste (`board`)

| Selektor | Element | Fundstelle / Beleg | Hinweis |
|---|---|---|---|
| `.wbbBoardNodeContainerList` … `.wbbBoardNode--depth1` | | CT, `board/5/` | Unterforen oberhalb der Themenliste nutzen dieselben Klassen wie §2 |
| `.section.tabularBox.messageGroupList.wbbThreadList.jsClipboardContainer` | `div` | CT: `<div class="section tabularBox messageGroupList wbbThreadList jsClipboardContainer" id="wcf4">` | Container |
| `ol.tabularList` › `li.tabularListRow` (+ `.tabularListRowHead`, `.divider`) › `ol.tabularListColumns` | | CT | |
| `.columnMark`, `.columnSort`, `.columnApplyFilter` | `li` | CT, Kopfzeile | Sortierung „Letzte Antwort“, Filter |
| `ol.wbbThread.messageGroup` mit `data-thread-id`, `data-is-closed`, `data-is-sticky`, `data-is-deleted`, `data-is-disabled`, `data-is-announcement` | `ol` | CT, `board/4/`: `<ol id="thread1" class="tabularListColumns messageGroup wbbThread jsClipboardObject new wbbThreadSticky" data-thread-id="1" data-is-closed="0" data-is-sticky="1">` | Themenzeile |
| `.wbbThread.new` | | CT, alle Themen ungelesen | **ungelesen** |
| `.wbbThreadSticky` | | CT, Thema 1 | **angepinnt**; zusätzlich `span.wbbStickyIcon` (`aria-label="Angepinnt"`) |
| `.wbbThread[data-is-closed="1"]`, `span.jsIconClosed` | | CT, Thema 2: `<span class="jsIconClosed" data-tooltip="Geschlossen" aria-label="Geschlossen">` | **geschlossen**; keine eigene Zeilenklasse beobachtet |
| `.columnIcon.columnAvatar`, `.columnSubject`, `a.messageGroupLink.wbbTopicLink`, `aside.statusDisplay`, `ul.statusIcons` | | CT | |
| `ul.messageGroupInfo` (`.inlineList.dotSeparated.small`) › `.messageGroupAuthor`, `.messageGroupTime`, `.messageGroupEditLink` | | CT | |
| `ul.messageGroupInfoMobile` › `.messageGroupAuthorMobile`, `.messageGroupLastPostTimeMobile`; `span.badge.messageGroupCounterMobile` | | CT | nur mobil sichtbar (§11) |
| `.columnStats` › `dl.plain.statsDataList`, `.messageGroupListStatsSimple` | | CT | Antworten/Zugriffe |
| `.columnLastPost` | `li` | CT | |
| `.markAsReadButton`, `.jsSubscribeButton.subscribeBoard` | `button` | CT | in `.contentInteraction` |

## 4. Thema und Beitrag (`thread`)

| Selektor | Element | Fundstelle / Beleg | Hinweis |
|---|---|---|---|
| `header.contentHeader.messageGroupContentHeader.wbbThread` (`data-thread-id`, `data-is-closed`, `data-is-sticky`) | `header` | OF, `thread/7/` | Thementitel; `.contentHeaderIcon`, `ul.contentHeaderMetaData` |
| `li.wbbPostAddButton` › `a.button.buttonPrimary.jsQuickReply` | | OF | „Antworten“ |
| `.jsThreadInlineEditorContainer`, `.jsSubscribeButton.subscribeThread`, `.contentInteractionShareButton`, `.wsShareButton` | | OF | |
| `ul.wbbThreadPostList.messageList` | `ul` | OF: `<ul class="wbbThreadPostList messageList jsClipboardContainer" id="wcf6">` | Beitragsliste |
| `li#post<ID>.anchorFixedHeader`, `.messageGroupStarter` | `li` | OF: `<li id="post8" class="anchorFixedHeader messageGroupStarter">` | Starter = erster Beitrag |
| `article.wbbPost.message.messageSidebarOrientationLeft` (`data-object-id`, `data-is-closed`) | `article` | OF | ein Beitrag; Orientierung über Stilvariable `messageSidebarOrientation` |
| `.userOnlineGroupMarking<GroupID>` | `article` | OF: `userOnlineGroupMarking3`, `…5` | Gruppenmarkierung, Nummer = Gruppen-ID |
| `aside.messageSidebar` (+ `.userOnline`, `.member`) › `.messageAuthor` › `.userAvatar`, `span.badge.green.badgeOnline`, `.messageAuthorContainer`, `a.username.userLink` | | OF | Autorenspalte |
| `.userTitle` › `span.badge.userTitleBadge` (+ Farbklasse, z. B. `.blue`) | | OF: `<span class="badge userTitleBadge blue">Moderator` / `<span class="badge userTitleBadge">Anfänger` | Rang/Benutzertitel; Farbklasse kommt aus der Rangdefinition |
| `.userCredits` › `dl.plain.dataList` | | OF | Beiträge/Punkte; mobil ausgeblendet |
| `.messageContent` › `header.messageHeader` › `.messageHeaderBox`, `ul.messageHeaderMetaData`, `a.permalink.messagePublicationTime`, `ul.messageStatus`, `span.badge.label.newMessageBadge`, `ul.messageQuickOptions` | | OF | |
| `.messageBody` › `.messageText` | | OF | Beitragstext; im Thema **ohne** `htmlContent` (die Editor-Vorschau umschließt den Text dagegen mit `div.htmlContent`) |
| `footer.messageFooter` › `.messageFooterNotes`, `.messageFooterGroup`, `ul.messageFooterButtons`, `ul.messageFooterButtonsExtra` (`.buttonList.smallButtons`) | | OF | |
| `.jsMessageEditButton`, `li.jsQuoteMessage`, `button.reactButton` | | OF | |
| `woltlab-core-pagination.pagination__wrapper[page][count][url]` | Custom Element | OF, `thread/4/`: `<woltlab-core-pagination page="2" count="3" … class="pagination__wrapper">` | Seitennavigation (oben und unten; mobil nur eine sichtbar) |

### 4a. BBCodes im Beitrag

Belegt in Thema 7 („BBCode-Beispiele …“, OF) und identisch in der Vorschau des Editors.

| BBCode | Selektor | Beleg |
|---|---|---|
| `[quote]` | `blockquote.quoteBox.collapsibleBbcode` › `.quoteBoxIcon`, `.quoteBoxTitle`, `.quoteBoxContent` | `<blockquote class="quoteBox collapsibleBbcode">`, Titel „Zitat von lo_test_officer“ |
| `[code=php]` | `div.codeBox.collapsibleBbcode.highlighted` › `.codeBoxHeader` › `.codeBoxHeadline`; `pre.codeBoxCode.collapsibleBbcodeOverflow` › `code.language-php` › `span.codeBoxLine` › `a.lineAnchor`; Token `span.prism-token.prism-…` | `<div class="codeBox collapsibleBbcode highlighted">` |
| `[spoiler]` | `details.spoilerBox` › `summary.spoilerSummary` + `.spoilerContent` | `<details class="spoilerBox">` |
| `[list]`, `[list=1]` | `ul`/`ol` ohne eigene Klasse im Beitragstext | `<ul><li>Eins</li>…` |
| `[table]` | `div.messageTableOverflow` › `table` | `<div class="messageTableOverflow"><table>` |
| `[icode]`, `[b]`, `[i]`, `[u]`, `[s]`, `[url]` | im Beitragstext von Thema 7 enthalten; eigene Klassen nicht gesondert inventarisiert | – |

## 5. Umfrage

| Selektor | Element | Fundstelle / Beleg | Hinweis |
|---|---|---|---|
| `div.pollContainer#poll<ID>` (`data-poll-id`, `data-can-vote`, `data-can-view-result`, `data-in-vote`, `data-question`) | `div` | `thread/6/`: `<div id="poll1" class="pollContainer" data-poll-id="1" …>` | |
| `span.badge.pollTotalVotesBadge` | `span` | OF/AN: `aria-label="Insgesamt 3 Stimmen"` | |
| `.pollInnerContainer` | `div` | OF/AN | |
| `dl.wide.pollVoteContainer[data-max-votes]`, `input[name="pollOptions<ID>[]"]`, `button.votePollButton` | | OF (noch nicht abgestimmt): `data-in-vote="true"` | Abstimmungsansicht |
| `ol.pollResultList` › `li.pollResultItem` › `.pollResultItemCaption` › `.pollOptionName`, `.pollOptionRelativeValue`; `.pollMeter` › `.pollMeterValue` | | AN: `data-in-vote="false"` | Ergebnisansicht |

## 6. Anhang

| Selektor | Element | Fundstelle / Beleg | Hinweis |
|---|---|---|---|
| `section.section.attachmentThumbnailList` › `li.attachmentThumbnail[data-attachment-id]` | | AN, `thread/3/`: `<li class="attachmentThumbnail" data-attachment-id="1">` | Bildanhang unter dem Beitrag |
| `a[data-type="image"][data-fancybox]` › `.attachmentThumbnailContainer` › `.attachmentThumbnailImage` › `img.attachmentThumbnailImageScalable` | | AN: Link `index.php?file-download/1/`, Thumbnail unter `_data/public/thumbnail/…webp` | |
| `.attachmentThumbnailData` › `.attachmentFilename`; `ul.attachmentMetaData.inlineList` | | AN: Dateiname `testgrafik.webp` | Upload als PNG, ausgeliefert als WebP (siehe `development-environment.md` §5d) |

## 7. Antwort- und Themenformular

| Selektor | Element | Fundstelle / Beleg | Hinweis |
|---|---|---|---|
| `li#messageQuickReply.jsOnly` (`data-object-id`, `data-last-post-time`, `data-page-no`) › `article.message.jsInvalidQuoteTarget` › `.messageContent.messageQuickReplyContent` | | OF, `thread/7/` | Schnellantwort; Absenden über `button.buttonPrimary[data-type="save"]` |
| `form#messageContainer.jsFormGuard` | `form` | OF, `threadAdd` | Thema erstellen |
| `#subject`, `dl#boardIDsContainer.wbbAnnouncementSelection`, `input[name=type]` (Normal/Angepinnt/Ankündigung) | | OF, `threadAdd` | `input[name=type]` fehlt im Formular von `lo_test_grunt` (Registrierte Benutzer), vorhanden bei OF |
| `textarea#text.wysiwygTextarea` + CKEditor-5-Klassen `.ck…` | | OF | Editor-API: `WoltLabSuite/Core/Component/Ckeditor` → `getCkeditorById("text")` (ausgeliefertes JS) |
| `.messageTabMenu` › `nav.messageTabMenuNavigation` (`li[data-name=attachments|poll|quotes|settings]`) › `.messageTabMenuContent` (+ `--quotes`, `.settingsContent`) | | OF | |
| `woltlab-core-file-upload` › `button.woltlabCoreFileUpload__button`, `input.woltlabCoreFileUpload__input`; `ol.fileList` | | OF | Datei-Upload (Endungen laut `data-file-extensions`: gif, jpg, jpeg, png, webp, bmp, zip, txt, pdf; max. 2 000 000 Byte) |
| `dd#pollOptionContainer.pollOptionContainer.sortableListContainer` › `ol.sortableList` › `li.sortableNode` › `.pollOptionInput`, `.sortableNodeHandle`, `.jsAddOption`, `.jsDeleteOption` | | OF | Umfrage-Editor |
| `.inputAddon.inputAddonDatePicker`, `input.inputDatePicker`, `button.inputSuffix` | | OF | Datumsauswahl |
| `div.formSubmit` | `div` | OF | |

## 8. Benutzerprofil (`user`)

| Selektor | Element | Fundstelle / Beleg |
|---|---|---|
| `header.userProfileHeader[data-object-id]` | `header` | CT, `user/3/` |
| `.userProfileHeader__coverPhotoContainer`, `__coverPhoto`, `img.userProfileHeader__coverPhotoImage`, `__manageButtons` | | CT |
| `.userProfileHeader__content`, `__avatar`, `__avatarBorder`, `span.userProfileHeader__onlineIndicator` | | CT |
| `.userProfileHeader__title`, `__headline`, `h1.userProfileHeader__username` › `.userProfileUsername`, `__statusIcons`, `__rank` › `.userTitleBadge` | | CT |
| `.userProfileHeader__stats` › `button.userProfileHeader__statItem` (+ `.activityPointsDisplay`) › `__statTitle`, `__statValue` | | CT |
| `.userProfileHeader__buttons` › `button.userProfileHeader__button`, `.userProfileHeader__meta` › `dl.plain.userProfileHeader__meta__dataList` | | CT |
| `#profileContent.section.tabMenuContainer.userProfileContent` › `nav.tabMenu`, `.tabMenuContent` | | CT |
| `.commentListContainer#userProfileCommentList`, `.commentList`, `.commentList__item`, `.commentAdd` (+ `--collapsed`) | | CT |

## 9. Mitgliederliste (`membersList`)

| Selektor | Element | Fundstelle / Beleg | Hinweis |
|---|---|---|---|
| `.section.userCardList__container` › `.listView` | `div` | CT | neue `listView`-Komponente |
| `.listView__header`, `__filters`, `__header__buttons`, `__header__button`, `button.listView__editMode__toggle` | | CT | |
| `.listView__itemContainer` › `.listView__items.userCardList` › `.listView__item.userCardList__item[data-object-id]` | | CT | 6 Mitglieder |
| `.userCard` › `.userCard__header` › `__header__background`, `img.userCard__header__background__image`, `__header__avatar`, `span.userCard__onlineIndicator`, `__header__interactions` | | CT | |
| `.userCard__content` › `__headline`, `h3.userCard__username` › `a.userCard__link`, `__statusIcons`, `__title` › `.userTitleBadge`, `__details` › `dl.plain.dataList` | | CT | |
| `.userCard__footer` › `.userCard__footer__stats` | | CT | bei 4 von 6 Karten vorhanden (die vier Testbenutzer mit Beiträgen) |

## 10. Artikel (`article`) und Sidebar-Boxen

| Selektor | Element | Fundstelle / Beleg |
|---|---|---|
| `header.contentHeader.articleContentHeader`, `ul.articleMetaData` | | AN, `article/1/` |
| `.section.entry.article[data-object-id]` › `.entry__teaser.htmlContent`, `.entry__content.htmlContent`, `footer.entry__footer`, `.article__reactionSummary`, `.entry__footerButtons` | | AN |
| Boxen mit `data-box-identifier` (Auszug): `com.woltlab.wbb.LatestPosts`, `com.woltlab.wbb.UnreadThreads`, `com.woltlab.wcf.UsersOnline`, `com.woltlab.wcf.Statistics`, `com.woltlab.wcf.StaffOnline`, `com.woltlab.wcf.NewestMembers`, `com.woltlab.wcf.MostActiveMembers`, `com.woltlab.wcf.RecentActivity`, `com.woltlab.wcf.SignedInAs`, `com.woltlab.wcf.MainMenu`, `com.woltlab.wcf.FooterMenu` | `section.box` | CT (Startseite, Forum, Profil, Mitgliederliste); Attribut auch für Gäste vorhanden (AN `/forum/`) |

## 11. Mobilansicht (375 px) – gemessene Sichtbarkeit

Betrachter OF. Format: sichtbar/vorhanden.

| Selektor | 1440 px | 375 px |
|---|---|---|
| `.pageHeaderPanel` / `.mainMenu` / `.userPanelItems` | 1/1 / 1/1 / 1/1 | 0/1 / 0/1 / 0/1 |
| `.pageHeaderMenuMobile` / `.pageHeaderUserMobile` / `.pageHeaderSearchMobile` | 0/1 je | 1/1 je |
| `.pageHeaderLogoLarge` / `.pageHeaderLogoSmall` | 1/1 / 0/1 | 0/1 / 1/1 |
| `.pageHeaderSearch` | 0/1 | 0/1 |
| `.sidebar` / `.breadcrumbs` / `.boxesFooterBoxes` | 1/1 je | 1/1 je |
| `.wbbBoardNode__stats` | 7/7 | 0/7 |
| `.wbbBoardNode__lastPosts` | 7/7 | 5/7 |
| `.wbbBoardNode__subBoards` | 1/1 | 0/1 |
| `.wbbBoardNode__icon`, `.wbbBoardNode__description`, `.wbbBoardNodeContainer__collapsibleButton` | sichtbar | sichtbar |
| `.columnMark` / `.columnStats` / `.columnLastPost` / `.messageGroupInfo` | 2/2 / 1/1 / 1/1 / 1/1 | 0/2 / 0/1 / 0/1 / 0/1 |
| `.messageGroupInfoMobile` / `.messageGroupCounterMobile` | 0/1 / 0/1 | 1/1 / 1/1 |
| `.messageSidebar` / `.userTitle` / `.messageHeader` / `.messageFooterButtons` | sichtbar | sichtbar |
| `.userCredits` / `.messageFooterButtonsExtra` | 5/5 / 5/5 | 0/5 / 0/5 |
| `woltlab-core-pagination` | 2/2 | 1/2 |

Horizontales Scrollen trat mit dem Standardstil bei 375 px auf keiner der fünf geprüften Seiten auf
(`scrollWidth = clientWidth = 375` für Forenübersicht, Forum, Thema, Thema Seite 2, Mitgliederliste).
