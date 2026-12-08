{* Loot & Order – Box „Dein Charakter“ (CMS-Box vom Typ „Template“, Position sidebarRight, CSS-Klasse loCharacterBox).
   Ersetzt die Core-Box „Angemeldet als“ (com.woltlab.wcf.SignedInAs, wird deaktiviert). Profilteil wie
   templates/boxSignedInAs.tpl des Core 6.2.9; darunter die Ziele der Benutzerleiste (pageHeaderUser.tpl):
   Kontrollzentrum (Benutzerkonto-Verwaltung), Benachrichtigungen, Moderation (nur mit mod.general.canUseModeration),
   Konversationen (nur mit installiertem Paket com.woltlab.wcf.conversation, Block unten; Vorlage
   __userPanelConversationDropdown.tpl des Pakets 6.2). Zähler wie in der Benutzerleiste.
   Gäste: Zugangsbeschränkung der Box auf „Registrierte Benutzer“ (Box::isAccessible()), der Core gibt sie Gästen nicht
   aus. Rückfall ohne Beschränkung: Die Vorlage gibt nichts aus und der Stil blendet die Box aus (_sidebar.scss), weil
   der Core Inhalt nur am Vorlagentext misst (Box::hasContent()).
   Erstellt mit scripts/testenv/create-character-box.cjs; danach im ACP frei bearbeitbar. *}
{if $__wcf->user->userID}
<div class="box96 loCharacterBox__profile">
	{unsafe:$__wcf->getUserProfileHandler()->getAvatar()->getImageTag(96)}

	<div>
		<div class="containerHeadline">
			<h3>{user object=$__wcf->getUserProfileHandler()->getUserProfile()}</h3>
			{if MODULE_USER_RANK}
				{if $__wcf->getUserProfileHandler()->getUserTitle()}
					<p><span class="badge userTitleBadge{if $__wcf->getUserProfileHandler()->getRank() && $__wcf->getUserProfileHandler()->getRank()->cssClassName} {$__wcf->getUserProfileHandler()->getRank()->cssClassName}{/if}">{$__wcf->getUserProfileHandler()->getUserTitle()}</span></p>
				{/if}
				{if $__wcf->getUserProfileHandler()->getRank() && $__wcf->getUserProfileHandler()->getRank()->rankImage}
					<p><span class="userRankImage">{unsafe:$__wcf->getUserProfileHandler()->getRank()->getImage()}</span></p>
				{/if}
			{/if}
		</div>

		<dl class="plain dataList containerContent small">
			{include file='userInformationStatistics' user=$__wcf->getUserProfileHandler()->getUserProfile()}
		</dl>
	</div>
</div>

<nav class="loCharacterBox__links" aria-label="{lang}wcf.user.controlPanel{/lang}">
	<ol class="boxMenu">
		<li>
			<a href="{link controller='AccountManagement'}{/link}" class="boxMenuLink">
				{icon name='user-gear' type='solid'}
				<span class="boxMenuLinkTitle">{lang}wcf.user.controlPanel{/lang}</span>
			</a>
		</li>
		<li>
			<a href="{link controller='NotificationList'}{/link}" class="boxMenuLink">
				{icon name='bell' type='solid'}
				<span class="boxMenuLinkTitle">{lang}wcf.user.notification.notifications{/lang}</span>
				{if $__wcf->getUserNotificationHandler()->getNotificationCount()}
					<span class="boxMenuLinkOutstandingItems badge badgeUpdate">{#$__wcf->getUserNotificationHandler()->getNotificationCount()}</span>
				{/if}
			</a>
		</li>
		{if $__wcf->session->getPermission('mod.general.canUseModeration')}
			<li>
				<a href="{link controller='ModerationList'}filters[status]=0{/link}" class="boxMenuLink">
					{icon name='triangle-exclamation' type='solid'}
					<span class="boxMenuLinkTitle">{lang}wcf.moderation.moderation{/lang}</span>
					{if $__wcf->getModerationQueueManager()->getUnreadModerationCount()}
						<span class="boxMenuLinkOutstandingItems badge badgeUpdate">{#$__wcf->getModerationQueueManager()->getUnreadModerationCount()}</span>
					{/if}
				</a>
			</li>
		{/if}
		{*@CONVERSATIONS@*}
	</ol>
</nav>
{/if}
