{* Übernahme ins Benutzerkonto (E13, ab 0.2.0) auf der Statusseite: nur mit geheimem Link und solange die Bewerbung
   angenommen, ohne Konto und nicht übernommen ist (Application::canBeClaimed()). *}
<section class="section lootAndOrderApplicationClaim">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.lootandorder.application.claim{/lang}</h2>
		<p class="sectionDescription">{if $__wcf->user->userID}{lang}wcf.lootandorder.application.claim.description.user{/lang}{else}{lang}wcf.lootandorder.application.claim.description.guest{/lang}{/if}</p>
	</header>

	{if !$__wcf->user->userID && $registerDisabled}
		<woltlab-core-notice type="info">{lang}wcf.lootandorder.application.claim.error.registerDisabled{/lang}</woltlab-core-notice>
	{else}
		<form method="post" action="{$claimAction}">
			{if $__wcf->user->userID}
				<dl>
					<dt></dt>
					<dd><label><input type="checkbox" name="confirm" value="1" required> {lang}wcf.lootandorder.application.claim.confirm{/lang}</label></dd>
				</dl>
			{/if}
			<div class="formSubmit">
				<button type="submit" class="button buttonPrimary">{if $__wcf->user->userID}{lang}wcf.lootandorder.application.claim.button.user{/lang}{else}{lang}wcf.lootandorder.application.claim.button.guest{/lang}{/if}</button>
				{if !$__wcf->user->userID && $battleNetLogin}
					<button type="submit" name="via" value="battleNet" class="button lootAndOrderBattleNetLoginButton">{icon size=16 name='battle-net' type='brand'} <span>{lang}wcf.lootandorder.application.claim.button.battleNet{/lang}</span></button>
				{/if}
			</div>
			<input type="hidden" name="key" value="{$key}">
			{csrfToken}
		</form>
	{/if}
</section>
