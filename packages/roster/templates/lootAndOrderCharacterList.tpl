{include file='userMenuSidebar'}

{include file='header' __disableAds=true __sidebarLeftHasMenu=true}

{if $linkResult !== null}
	<woltlab-core-notice type="{if $linkResult[kept] > 0}warning{else}success{/if}">{lang characters=$linkResult[characters] wowAccounts=$linkResult[wowAccounts] kept=$linkResult[kept]}wcf.lootandorder.battlenet.linked{/lang}</woltlab-core-notice>
{/if}
{if $unlinked}
	<woltlab-core-notice type="success">{lang}wcf.lootandorder.battlenet.unlinked{/lang}</woltlab-core-notice>
{/if}
{if $mainResult !== null}
	<woltlab-core-notice type="success">{lang}wcf.lootandorder.character.main.{$mainResult}{/lang}</woltlab-core-notice>
{/if}
{if $editedCharacter !== null}
	<woltlab-core-notice type="success">{lang name=$editedCharacter->getTitle()}wcf.lootandorder.character.edit.saved{/lang}</woltlab-core-notice>
{/if}
{if $avatarSuggestionSaved}
	<woltlab-core-notice type="success">{lang}wcf.lootandorder.avatarSuggestion.saved{/lang}</woltlab-core-notice>
{/if}
{if $avatarSuggestion !== null}
	<woltlab-core-notice type="info" class="lootAndOrderAvatarSuggestion">
		<p>{lang name=$avatarSuggestion[character]->getTitle() race=$avatarSuggestionRace class=$avatarSuggestionClass isMain=$avatarSuggestion[character]->isMain}wcf.lootandorder.avatarSuggestion{/lang}</p>
		<form method="post" action="{$avatarSuggestionLink}" class="lootAndOrderAvatarSuggestion__form">
			<button type="submit" class="button small buttonPrimary">{lang}wcf.lootandorder.avatarSuggestion.button{/lang}</button>
			{csrfToken}
		</form>
	</woltlab-core-notice>
{/if}

<section class="section">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.lootandorder.battlenet{/lang}</h2>
		<p class="sectionDescription">{lang expireDays=$expireDays}wcf.lootandorder.battlenet.description{/lang}</p>
	</header>

	{if !$isConfigured}
		<woltlab-core-notice type="info">{lang}wcf.lootandorder.battlenet.notConfigured{/lang}</woltlab-core-notice>
	{else}
		<div class="formSubmit lootAndOrderBattleNet__actions">
			<a href="{$connectLink}" class="button buttonPrimary">{icon size=24 name='battle-net' type='brand'} <span>{if $hasAccount}{lang}wcf.lootandorder.battlenet.refresh{/lang}{else}{lang}wcf.lootandorder.battlenet.connect{/lang}{/if}</span></a>
			{if $hasAccount}
				<form method="post" action="{$disconnectLink}" class="lootAndOrderBattleNet__disconnect" id="lootAndOrderBattleNetDisconnect">
					<button type="button" class="button">{lang}wcf.lootandorder.battlenet.disconnect{/lang}</button>
					{csrfToken}
				</form>
			{/if}
		</div>
		{if $hasBattleNetLogin}
			<p class="lootAndOrderBattleNet__loginHint"><small>{lang}wcf.lootandorder.battlenet.loginHint{/lang}</small></p>
		{/if}
	{/if}
</section>

<section class="section">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.lootandorder.characters{/lang} <span class="badge">{#$characterList|count}</span></h2>
		{if $characterList|count}<p class="sectionDescription">{lang}wcf.lootandorder.character.main.description{/lang}</p>{/if}
	</header>

	{if $characterList|count}
		<form method="post" action="{$mainLink}" class="tabularBox">
			<table class="table">
				<thead>
					<tr>
						<th>{lang}wcf.lootandorder.character.name{/lang}</th>
						<th class="columnDigits">{lang}wcf.lootandorder.character.level{/lang}</th>
						<th>{lang}wcf.lootandorder.character.class{/lang}</th>
						<th>{lang}wcf.lootandorder.character.race{/lang}</th>
						<th>{lang}wcf.lootandorder.character.role{/lang}</th>
						<th>{lang}wcf.lootandorder.character.guild{/lang}</th>
						<th>{lang}wcf.lootandorder.character.verification{/lang}</th>
						<th>{lang}wcf.lootandorder.character.main{/lang}</th>
					</tr>
				</thead>
				<tbody>
					{foreach from=$characterList item=character}
						<tr>
							<td><a href="{$character->getLink()}">{$character->getTitle()}</a>{unsafe:$character->getRankBadgeHtml()}{if $character->isMain} <span class="badge">{lang}wcf.lootandorder.character.main{/lang}</span>{/if}{if $character->hideQuests} <span class="badge">{lang}wcf.lootandorder.character.questsHidden{/lang}</span>{/if}{if $character->hideStatistics} <span class="badge">{lang}wcf.lootandorder.character.statisticsHidden{/lang}</span>{/if}{if $character->hideReputation} <span class="badge">{lang}wcf.lootandorder.character.reputationHidden{/lang}</span>{/if}</td>
							<td class="columnDigits"><span{if $character->isMaxLevel()} class="lootAndOrderMaxLevel" title="{lang}wcf.lootandorder.character.maxLevel{/lang}"{/if}>{#$character->level}</span></td>
							<td>{$character->getClassName()}</td>
							<td>{$character->getRaceName()}</td>
							<td class="lootAndOrderCharacterList__role">
								{if $character->getRole() !== null || $character->getSpecializationName() !== ''}
									{include file='__lootAndOrderRoleText' role=$character->getRole() roleLabel=$character->getRoleLabel() specialization=$character->getSpecializationName() specializationIconUrl=$character->getSpecializationIconUrl()}
								{/if}
								<a href="{link controller='LootAndOrderCharacterEdit' id=$character->characterID}{/link}" class="button small" aria-label="{lang name=$character->getTitle()}wcf.lootandorder.character.edit.label{/lang}">{lang}wcf.lootandorder.character.edit.button{/lang}</a>
							</td>
							<td>{if $character->isInGuild()}{$character->getGuildRankLabel()}{elseif !$guildSynced}{lang}wcf.lootandorder.character.guildUnknown{/lang}{else}{lang}wcf.lootandorder.character.notInGuild{/lang}{/if}</td>
							<td>{lang}wcf.lootandorder.character.verification.{$character->verification}{/lang}</td>
							<td>
								{if $character->isMain}
									<button type="submit" name="characterID" value="0" class="button small" aria-label="{lang name=$character->getTitle()}wcf.lootandorder.character.unsetMain.label{/lang}">{lang}wcf.lootandorder.character.unsetMain{/lang}</button>
								{else}
									<button type="submit" name="characterID" value="{$character->characterID}" class="button small" aria-label="{lang name=$character->getTitle()}wcf.lootandorder.character.setMain.label{/lang}">{lang}wcf.lootandorder.character.setMain{/lang}</button>
								{/if}
							</td>
						</tr>
					{/foreach}
				</tbody>
			</table>
			{csrfToken}
		</form>
	{else}
		<woltlab-core-notice type="info">{lang}wcf.lootandorder.characters.empty{/lang}</woltlab-core-notice>
	{/if}
</section>

{if $isConfigured && $hasAccount}
	<script data-relocate="true">
		require(["WoltLabSuite/Core/Component/Confirmation"], ({ confirmationFactory }) => {
			const form = document.getElementById("lootAndOrderBattleNetDisconnect");
			form.querySelector("button").addEventListener("click", async () => {
				const confirmed = await confirmationFactory()
					.custom("{jslang}wcf.lootandorder.battlenet.disconnect.question{/jslang}")
					.message("{jslang}wcf.lootandorder.battlenet.disconnect.message{/jslang}");
				if (confirmed) {
					form.submit();
				}
			});
		});
	</script>
{/if}

{include file='footer'}
