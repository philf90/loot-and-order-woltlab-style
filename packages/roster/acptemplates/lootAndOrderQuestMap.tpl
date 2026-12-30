{include file='header' pageTitle='wcf.acp.menu.link.lootandorder.questMaps'}

<header class="contentHeader">
	<div class="contentHeaderTitle">
		<h1 class="contentTitle">{lang}wcf.acp.menu.link.lootandorder.questMaps{/lang}</h1>
		<p class="contentHeaderDescription">{lang}wcf.acp.lootandorder.questMaps.description{/lang}</p>
	</div>
</header>

{include file='shared_formError'}

{if !$questMapsEnabled}
	<woltlab-core-notice type="info">{lang}wcf.acp.lootandorder.questMaps.disabled{/lang}</woltlab-core-notice>
{/if}
{if $questMapResult !== null}
	{if $questMapResult[stored] || $questMapResult[deleted]}
		<woltlab-core-notice type="success">{lang}wcf.acp.lootandorder.questMaps.saved{/lang}</woltlab-core-notice>
	{/if}
	{if $questMapResult[rejected]|count}
		<woltlab-core-notice type="warning">
			<p>{lang}wcf.acp.lootandorder.questMaps.rejected{/lang}</p>
			<ul class="nativeList">
				{foreach from=$questMapResult[rejected] item=rejectedMap}<li>{$rejectedMap[file]}: {lang}wcf.acp.lootandorder.questMaps.rejected.{$rejectedMap[reason]}{/lang}</li>{/foreach}
			</ul>
		</woltlab-core-notice>
	{/if}
{/if}

<form method="post" action="{link controller='LootAndOrderQuestMap'}{/link}" enctype="multipart/form-data">
	<section class="section">
		<h2 class="sectionTitle">{lang}wcf.acp.lootandorder.questMaps.upload{/lang}</h2>

		<dl{if $errorField == 'maps'} class="formError"{/if}>
			<dt><label for="maps">{lang}wcf.acp.lootandorder.questMaps.files{/lang}</label></dt>
			<dd>
				<input type="file" id="maps" name="maps[]" accept=".zip,.webp,.png,.jpg,.jpeg" multiple>
				{if $errorField == 'maps'}
					<small class="innerError">{if $errorType == 'empty'}{lang}wcf.global.form.error.empty{/lang}{else}{lang}wcf.acp.lootandorder.questMaps.error.{$errorType}{/lang}{/if}</small>
				{/if}
				<small>{lang}wcf.acp.lootandorder.questMaps.files.description{/lang}</small>
			</dd>
		</dl>
		<dl>
			<dt></dt>
			<dd>
				<label><input type="checkbox" name="deleteAll" value="1"> {lang}wcf.acp.lootandorder.questMaps.deleteAll{/lang}</label>
				<small>{lang}wcf.acp.lootandorder.questMaps.deleteAll.description{/lang}</small>
			</dd>
		</dl>
	</section>

	<div class="formSubmit">
		<input type="submit" value="{lang}wcf.global.button.submit{/lang}" accesskey="s">
		{csrfToken}
	</div>
</form>

<section class="section tabularBox">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.acp.lootandorder.questMaps.zones{/lang} <span class="badge badgeInverse">{lang}wcf.acp.lootandorder.questMaps.count{/lang}</span></h2>
	</header>
	<table class="table">
		<thead>
			<tr>
				<th>{lang}wcf.acp.lootandorder.questMaps.zone{/lang}</th>
				<th class="columnDigits">{lang}wcf.acp.lootandorder.questMaps.number{/lang}</th>
				<th>{lang}wcf.acp.lootandorder.questMaps.image{/lang}</th>
				<th>{lang}wcf.acp.lootandorder.questMaps.time{/lang}</th>
			</tr>
		</thead>
		<tbody>
			{foreach from=$questMaps item=questMapRow}
				<tr>
					<td>{$questMapRow[zone]}</td>
					<td class="columnDigits">{$questMapRow[mapID]}</td>
					{if $questMapRow[map] === null}
						<td>{lang}wcf.acp.lootandorder.questMaps.missing{/lang}</td>
						<td>–</td>
					{else}
						<td>{#$questMapRow[map][width]} × {#$questMapRow[map][height]}, {@$questMapRow[map][size]|filesize}</td>
						<td>{time time=$questMapRow[map][time]}</td>
					{/if}
				</tr>
			{/foreach}
		</tbody>
	</table>
</section>

{include file='footer'}
