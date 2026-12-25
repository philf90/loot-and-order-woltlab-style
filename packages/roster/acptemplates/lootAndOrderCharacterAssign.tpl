{include file='header' pageTitle='wcf.acp.menu.link.lootandorder.assign'}

<header class="contentHeader">
	<div class="contentHeaderTitle">
		<h1 class="contentTitle">{lang}wcf.acp.menu.link.lootandorder.assign{/lang}</h1>
		<p class="contentHeaderDescription">{lang}wcf.acp.lootandorder.assign.description{/lang}</p>
	</div>
</header>

{if $unassignResult !== null}
	<woltlab-core-notice type="success">{lang}wcf.acp.lootandorder.assign.{$unassignResult}{/lang}</woltlab-core-notice>
{/if}

{unsafe:$form->getHtml()}

<section class="section">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.acp.lootandorder.assign.list{/lang} <span class="badge badgeInverse">{#$assignments|count}</span></h2>
	</header>

	{if $assignments|count}
		<form method="post" action="{$unassignLink}" class="tabularBox">
			<table class="table">
				<thead>
					<tr>
						<th>{lang}wcf.lootandorder.character.name{/lang}</th>
						<th class="columnDigits">{lang}wcf.lootandorder.character.level{/lang}</th>
						<th>{lang}wcf.lootandorder.character.class{/lang}</th>
						<th>{lang}wcf.lootandorder.character.guild{/lang}</th>
						<th>{lang}wcf.user.username{/lang}</th>
						<th>{lang}wcf.acp.lootandorder.assign.assignedBy{/lang}</th>
						<th>{lang}wcf.acp.lootandorder.assign.time{/lang}</th>
						<th></th>
					</tr>
				</thead>
				<tbody>
					{foreach from=$assignments item=row}
						<tr>
							<td>{if $row[character]->isInGuild()}<a href="{$row[character]->getFrontendLink()}">{$row[character]->getTitle()}</a>{else}{$row[character]->getTitle()}{/if}</td>
							<td class="columnDigits">{#$row[character]->level}</td>
							<td>{$row[character]->getClassName()}</td>
							<td>{if $row[character]->isInGuild()}{$row[character]->getGuildRankLabel()}{else}{lang}wcf.lootandorder.character.notInGuild{/lang} <span class="badge">{lang}wcf.acp.lootandorder.assign.suspended{/lang}</span>{/if}</td>
							<td>{$row[username]}</td>
							<td>{if $row[assignedByUsername] !== null}{$row[assignedByUsername]}{else}–{/if}</td>
							<td>{time time=$row[time]}</td>
							<td>
								<button type="submit" name="characterID" value="{$row[character]->characterID}" class="button small" aria-label="{lang name=$row[character]->getTitle()}wcf.acp.lootandorder.assign.remove.label{/lang}">{lang}wcf.acp.lootandorder.assign.remove{/lang}</button>
							</td>
						</tr>
					{/foreach}
				</tbody>
			</table>
			{csrfToken}
		</form>
	{else}
		<woltlab-core-notice type="info">{lang}wcf.acp.lootandorder.assign.list.empty{/lang}</woltlab-core-notice>
	{/if}
</section>

{include file='footer'}
