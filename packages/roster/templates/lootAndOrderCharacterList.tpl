{include file='userMenuSidebar'}

{include file='header' __disableAds=true __sidebarLeftHasMenu=true}

{if $linkResult !== null}
	<woltlab-core-notice type="success">{lang characters=$linkResult[characters] wowAccounts=$linkResult[wowAccounts]}wcf.lootandorder.battlenet.linked{/lang}</woltlab-core-notice>
{/if}
{if $unlinked}
	<woltlab-core-notice type="success">{lang}wcf.lootandorder.battlenet.unlinked{/lang}</woltlab-core-notice>
{/if}

<section class="section">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.lootandorder.battlenet{/lang}</h2>
		<p class="sectionDescription">{lang}wcf.lootandorder.battlenet.description{/lang}</p>
	</header>

	{if !$isConfigured}
		<woltlab-core-notice type="info">{lang}wcf.lootandorder.battlenet.notConfigured{/lang}</woltlab-core-notice>
	{else}
		<div class="formSubmit lootAndOrderBattleNet__actions">
			<a href="{$connectLink}" class="button buttonPrimary">{if $hasAccount}{lang}wcf.lootandorder.battlenet.refresh{/lang}{else}{lang}wcf.lootandorder.battlenet.connect{/lang}{/if}</a>
			{if $hasAccount}
				<form method="post" action="{$disconnectLink}" class="lootAndOrderBattleNet__disconnect">
					<button type="submit" class="button">{lang}wcf.lootandorder.battlenet.disconnect{/lang}</button>
					{csrfToken}
				</form>
			{/if}
		</div>
	{/if}
</section>

<section class="section">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.lootandorder.characters{/lang} <span class="badge">{#$characterList|count}</span></h2>
	</header>

	{if $characterList|count}
		<div class="tabularBox">
			<table class="table">
				<thead>
					<tr>
						<th>{lang}wcf.lootandorder.character.name{/lang}</th>
						<th class="columnDigits">{lang}wcf.lootandorder.character.level{/lang}</th>
						<th>{lang}wcf.lootandorder.character.class{/lang}</th>
						<th>{lang}wcf.lootandorder.character.race{/lang}</th>
						<th>{lang}wcf.lootandorder.character.guild{/lang}</th>
						<th>{lang}wcf.lootandorder.character.verification{/lang}</th>
					</tr>
				</thead>
				<tbody>
					{foreach from=$characterList item=character}
						<tr>
							<td>{$character->getTitle()}</td>
							<td class="columnDigits">{#$character->level}</td>
							<td>{$character->getClassName()}</td>
							<td>{$character->getRaceName()}</td>
							<td>{if $character->isInGuild()}{lang rank=$character->guildRank}wcf.lootandorder.character.guildRank{/lang}{elseif !$guildSynced}{lang}wcf.lootandorder.character.guildUnknown{/lang}{else}{lang}wcf.lootandorder.character.notInGuild{/lang}{/if}</td>
							<td>{lang}wcf.lootandorder.character.verification.{$character->verification}{/lang}</td>
						</tr>
					{/foreach}
				</tbody>
			</table>
		</div>
	{else}
		<woltlab-core-notice type="info">{lang}wcf.lootandorder.characters.empty{/lang}</woltlab-core-notice>
	{/if}
</section>

{include file='footer'}
