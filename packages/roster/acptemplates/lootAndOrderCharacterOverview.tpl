{include file='header' pageTitle='wcf.acp.menu.link.lootandorder.characters'}

<header class="contentHeader">
	<div class="contentHeaderTitle">
		<h1 class="contentTitle">{lang}wcf.acp.menu.link.lootandorder.characters{/lang}</h1>
		<p class="contentHeaderDescription">{lang}wcf.acp.lootandorder.overview.description{/lang}</p>
	</div>
</header>

{if $guildSyncResult !== null}
	<woltlab-core-notice type="{if $guildSyncResult === 'ok'}success{elseif $guildSyncResult === 'shrunk'}warning{else}error{/if}">{lang}wcf.acp.lootandorder.guildSync.result.{$guildSyncResult}{/lang}</woltlab-core-notice>
{/if}

<section class="section">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.acp.lootandorder.guildSync{/lang}</h2>
		<p class="sectionDescription">{lang}wcf.acp.lootandorder.guildSync.description{/lang}</p>
	</header>

	<dl>
		<dt>{lang}wcf.acp.option.lootandorder_guild_slug{/lang}</dt>
		<dd>{if $guildSlug !== ''}<kbd>{$guildSlug}</kbd>{else}–{/if}</dd>
	</dl>
	<dl>
		<dt>{lang}wcf.acp.lootandorder.guildSync.lastRun{/lang}</dt>
		<dd>{if $guildSync === null}{lang}wcf.acp.lootandorder.guildSync.never{/lang}{else}{time time=$guildSync[time]} – {lang}wcf.acp.lootandorder.guildSync.result.{$guildSync[result]}{/lang}{if $guildSync[message] !== ''} <small>({$guildSync[message]})</small>{/if}{/if}</dd>
	</dl>
	<dl>
		<dt>{lang}wcf.acp.lootandorder.guildSync.lastSuccess{/lang}</dt>
		<dd>{if $guildSync === null || $guildSync[lastSuccess] == 0}{lang}wcf.acp.lootandorder.guildSync.never{/lang}{else}{time time=$guildSync[lastSuccess]} – {lang members=$guildSync[members]}wcf.acp.lootandorder.guildSync.members{/lang}{/if}</dd>
	</dl>
	<dl>
		<dt>{lang}wcf.acp.lootandorder.guildSync.dataTime{/lang}</dt>
		<dd>
			{if $guildSync === null || $guildSync[dataTime] == 0}{lang}wcf.acp.lootandorder.guildSync.dataTime.unknown{/lang}{else}{time time=$guildSync[dataTime]}{/if}
			<small>{lang}wcf.acp.lootandorder.guildSync.dataTime.description{/lang}</small>
		</dd>
	</dl>
	<dl>
		<dt>{lang}wcf.acp.option.lootandorder_guild_member_group{/lang}</dt>
		<dd>
			{if $guildMemberGroupID == 0}{lang}wcf.acp.option.lootandorder_guild_member_group.none{/lang}{elseif $guildMemberGroupName !== ''}{$guildMemberGroupName}{else}{lang groupID=$guildMemberGroupID}wcf.acp.lootandorder.guildMemberGroup.missing{/lang}{/if}<br>
			{if $guildMemberGroup === null}{lang}wcf.acp.lootandorder.guildSync.never{/lang}{else}{time time=$guildMemberGroup[time]} – {lang members=$guildMemberGroup[members] added=$guildMemberGroup[added] removed=$guildMemberGroup[removed]}wcf.acp.lootandorder.guildMemberGroup.result.{$guildMemberGroup[result]}{/lang}{/if}
			<small>{lang}wcf.acp.lootandorder.guildMemberGroup.description{/lang}</small>
		</dd>
	</dl>
	<dl>
		<dt>{lang}wcf.acp.lootandorder.guildRanks{/lang}</dt>
		<dd>
			{if $guildRanks|empty}
				–
			{else}
				<ul>
					{foreach from=$guildRanks item=guildRank}
						<li>{lang rank=$guildRank[number] label=$guildRank[label] members=$guildRank[members] named=$guildRank[named]}wcf.acp.lootandorder.guildRanks.item{/lang}</li>
					{/foreach}
				</ul>
			{/if}
			{if $rankNamesInvalid}<small class="innerError">{lang invalid=$rankNamesInvalid}wcf.acp.lootandorder.guildRanks.invalid{/lang}</small>{/if}
			<small>{lang}wcf.acp.lootandorder.guildRanks.description{/lang}</small>
		</dd>
	</dl>

	{if $isConfigured && $guildSlug !== ''}
		<form method="post" action="{$syncLink}">
			<div class="formSubmit">
				<button type="submit" class="button buttonPrimary">{lang}wcf.acp.lootandorder.guildSync.button{/lang}</button>
				{csrfToken}
			</div>
		</form>
		{if $guildSync !== null && $guildSync[result] === 'shrunk'}
			<woltlab-core-notice type="warning">
				<p><strong>{lang}wcf.acp.lootandorder.guildSync.shrunk{/lang}</strong></p>
				{if $guildSync[pending] > 0}
					<p>{lang pending=$guildSync[pending]}wcf.acp.lootandorder.guildSync.shrunk.confirm{/lang}</p>
					<form method="post" action="{$syncLink}">
						<button type="submit" name="confirmShrink" value="1" class="button small">{lang}wcf.acp.lootandorder.guildSync.shrunk.button{/lang}</button>
						{csrfToken}
					</form>
				{else}
					<p>{lang missing=$guildSync[missing]}wcf.acp.lootandorder.guildSync.shrunk.wait{/lang}</p>
				{/if}
			</woltlab-core-notice>
		{/if}
	{/if}
</section>

<section class="section">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.acp.lootandorder.profileRefresh{/lang}</h2>
		<p class="sectionDescription">{lang batch=$profileRefreshRules[batch] refreshDays=$profileRefreshRules[refreshDays] retryHours=$profileRefreshRules[retryHours] expireDays=$profileRefreshRules[expireDays]}wcf.acp.lootandorder.profileRefresh.description{/lang}</p>
	</header>

	<dl>
		<dt>{lang}wcf.acp.lootandorder.guildSync.lastRun{/lang}</dt>
		<dd>{if $profileRefresh === null}{lang}wcf.acp.lootandorder.guildSync.never{/lang}{else}{time time=$profileRefresh[time]} – {lang}wcf.acp.lootandorder.profileRefresh.result.{$profileRefresh[result]}{/lang}{if $profileRefresh[message] !== ''} <small>({$profileRefresh[message]})</small>{/if}<br>{lang checked=$profileRefresh[checked] updated=$profileRefresh[updated] notFound=$profileRefresh[notFound] idMismatch=$profileRefresh[idMismatch] invalid=$profileRefresh[invalid] expired=$profileRefresh[expired]}wcf.acp.lootandorder.profileRefresh.counts{/lang}{if $profileRefresh[armoryExpired]|isset}; {lang armoryExpired=$profileRefresh[armoryExpired] expireDays=$profileRefreshRules[expireDays]}wcf.acp.lootandorder.profileRefresh.armoryExpired{/lang}{/if}{/if}</dd>
	</dl>
	<dl>
		<dt>{lang}wcf.acp.lootandorder.profileRefresh.backlog{/lang}</dt>
		<dd>{lang due=$profileBacklog[due] expiringSoon=$profileBacklog[expiringSoon] refreshDays=$profileRefreshRules[refreshDays] warningDays=$profileRefreshRules[warningDays]}wcf.acp.lootandorder.profileRefresh.backlogValue{/lang}</dd>
	</dl>
</section>

<section class="section">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.acp.lootandorder.armoryRefresh{/lang}</h2>
		<p class="sectionDescription">{lang batch=$armoryRefreshRules[batch] timeBudget=$armoryRefreshRules[timeBudget] refreshMinutes=$armoryRefreshRules[refreshMinutes] retryHours=$armoryRefreshRules[retryHours] maxAgeHours=$armoryRefreshRules[maxAgeHours]}wcf.acp.lootandorder.armoryRefresh.description{/lang}</p>
	</header>

	<dl>
		<dt>{lang}wcf.acp.lootandorder.guildSync.lastRun{/lang}</dt>
		<dd>{if $armoryRefresh === null}{lang}wcf.acp.lootandorder.guildSync.never{/lang}{else}{time time=$armoryRefresh[time]} – {lang}wcf.acp.lootandorder.armoryRefresh.result.{$armoryRefresh[result]}{/lang}{if $armoryRefresh[message] !== ''} <small>({$armoryRefresh[message]})</small>{/if}<br>{lang checked=$armoryRefresh[checked] updated=$armoryRefresh[updated] notFound=$armoryRefresh[notFound]}wcf.acp.lootandorder.armoryRefresh.counts{/lang}{/if}</dd>
	</dl>
	<dl>
		<dt>{lang}wcf.acp.lootandorder.profileRefresh.backlog{/lang}</dt>
		<dd>{lang due=$armoryBacklog refreshMinutes=$armoryRefreshRules[refreshMinutes]}wcf.acp.lootandorder.armoryRefresh.backlogValue{/lang}</dd>
	</dl>
</section>

<section class="section">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.acp.lootandorder.recipeRefresh{/lang}</h2>
		<p class="sectionDescription">{lang batch=$recipeRefreshRules[batch] iconBatch=$recipeRefreshRules[iconBatch] tooltipBatch=$recipeRefreshRules[tooltipBatch] tooltipMaxAgeDays=$recipeRefreshRules[tooltipMaxAgeDays] notFoundRetryDays=$recipeRefreshRules[notFoundRetryDays]}wcf.acp.lootandorder.recipeRefresh.description{/lang}</p>
	</header>

	<dl>
		<dt>{lang}wcf.acp.lootandorder.guildSync.lastRun{/lang}</dt>
		<dd>{if $recipeRefresh === null}{lang}wcf.acp.lootandorder.guildSync.never{/lang}{else}{time time=$recipeRefresh[time]} – {lang}wcf.acp.lootandorder.armoryRefresh.result.{$recipeRefresh[result]}{/lang}{if $recipeRefresh[message] !== ''} <small>({$recipeRefresh[message]})</small>{/if}<br>{lang checked=$recipeRefresh[checked] updated=$recipeRefresh[updated] notFound=$recipeRefresh[notFound] icons=$recipeRefresh[icons] tooltips=$recipeRefresh[tooltips]}wcf.acp.lootandorder.recipeRefresh.counts{/lang}{/if}</dd>
	</dl>
	<dl>
		<dt>{lang}wcf.acp.lootandorder.profileRefresh.backlog{/lang}</dt>
		<dd>{lang total=$recipeProgress[total] loaded=$recipeProgress[loaded] pending=$recipeProgress[pending] iconsMissing=$recipeProgress[iconsMissing] tooltipsMissing=$recipeProgress[tooltipsMissing]}wcf.acp.lootandorder.recipeRefresh.backlogValue{/lang}</dd>
	</dl>
</section>

<section class="section">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.acp.lootandorder.talentTreeRefresh{/lang}</h2>
		<p class="sectionDescription">{lang batch=$talentTreeRefreshRules[batch] iconTrees=$talentTreeRefreshRules[iconTrees] maxAgeDays=$talentTreeRefreshRules[maxAgeDays]}wcf.acp.lootandorder.talentTreeRefresh.description{/lang}</p>
	</header>

	<dl>
		<dt>{lang}wcf.acp.lootandorder.guildSync.lastRun{/lang}</dt>
		<dd>{if $talentTreeRefresh === null}{lang}wcf.acp.lootandorder.guildSync.never{/lang}{else}{time time=$talentTreeRefresh[time]} – {lang}wcf.acp.lootandorder.armoryRefresh.result.{$talentTreeRefresh[result]}{/lang}{if $talentTreeRefresh[message] !== ''} <small>({$talentTreeRefresh[message]})</small>{/if}<br>{lang checked=$talentTreeRefresh[checked] updated=$talentTreeRefresh[updated] icons=$talentTreeRefresh[icons]}wcf.acp.lootandorder.talentTreeRefresh.counts{/lang}{/if}</dd>
	</dl>
	<dl>
		<dt>{lang}wcf.acp.lootandorder.profileRefresh.backlog{/lang}</dt>
		<dd>{lang total=$talentTreeProgress[total] loaded=$talentTreeProgress[loaded] iconsMissing=$talentTreeProgress[iconsMissing]}wcf.acp.lootandorder.talentTreeRefresh.backlogValue{/lang}</dd>
	</dl>
</section>

<section class="section">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.acp.lootandorder.questRefresh{/lang}</h2>
		<p class="sectionDescription">{lang batch=$questRefreshRules[batch] maxAgeDays=$questRefreshRules[maxAgeDays]}wcf.acp.lootandorder.questRefresh.description{/lang}</p>
	</header>

	<dl>
		<dt>{lang}wcf.acp.lootandorder.guildSync.lastRun{/lang}</dt>
		<dd>{if $questRefresh === null}{lang}wcf.acp.lootandorder.guildSync.never{/lang}{else}{time time=$questRefresh[time]} – {lang}wcf.acp.lootandorder.armoryRefresh.result.{$questRefresh[result]}{/lang}{if $questRefresh[message] !== ''} <small>({$questRefresh[message]})</small>{/if}<br>{lang checked=$questRefresh[checked] updated=$questRefresh[updated] notFound=$questRefresh[notFound]}wcf.acp.lootandorder.questRefresh.counts{/lang}{/if}</dd>
	</dl>
	<dl>
		<dt>{lang}wcf.acp.lootandorder.profileRefresh.backlog{/lang}</dt>
		<dd>{lang total=$questProgress[total] loaded=$questProgress[loaded]}wcf.acp.lootandorder.questRefresh.backlogValue{/lang}</dd>
	</dl>
</section>

<section class="section">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.acp.lootandorder.marketRefresh{/lang}</h2>
		<p class="sectionDescription">{lang iconBatch=$marketIconBatch}wcf.acp.lootandorder.marketRefresh.description{/lang}</p>
	</header>

	<dl>
		<dt>{lang}wcf.acp.lootandorder.guildSync.lastRun{/lang}</dt>
		<dd>{if $marketRefresh === null}{lang}wcf.acp.lootandorder.guildSync.never{/lang}{else}{time time=$marketRefresh[time]} – {lang}wcf.acp.lootandorder.armoryRefresh.result.{$marketRefresh[result]}{/lang}{if $marketRefresh[message] !== ''} <small>({$marketRefresh[message]})</small>{/if}{/if}</dd>
	</dl>
	<dl>
		<dt>{lang}wcf.acp.lootandorder.marketRefresh.house{/lang}</dt>
		<dd>{if $marketRefresh !== null && $marketRefresh[houseID] === $marketHouseID && $marketRefresh[houseName] !== ''}{$marketRefresh[houseName]} ({$marketHouseID}){else}{$marketHouseID}{/if}</dd>
	</dl>
	<dl>
		<dt>{lang}wcf.acp.lootandorder.guildSync.dataTime{/lang}</dt>
		<dd>{if $marketRefresh === null || !$marketRefresh[dataTime]}{lang}wcf.acp.lootandorder.guildSync.never{/lang}{else}{time time=$marketRefresh[dataTime]}, {lang auctions=$marketRefresh[auctions]}wcf.acp.lootandorder.marketRefresh.auctions{/lang}{/if}</dd>
	</dl>
	{if $marketItemCounts[listed]}
		<dl>
			<dt>{lang}wcf.acp.lootandorder.marketRefresh.items{/lang}</dt>
			<dd>{lang itemCounts=$marketItemCounts}wcf.acp.lootandorder.marketRefresh.items.value{/lang}</dd>
		</dl>
	{/if}
	<dl>
		<dt>{lang}wcf.acp.lootandorder.rulesetStatus{/lang}</dt>
		<dd>{if $rulesetStatus === null}{lang}wcf.acp.lootandorder.guildSync.never{/lang}{else}{if $rulesetStatus[dataTime] && $rulesetStatus[rulesetID] === $rulesetID}{$rulesetStatus[name]} ({$rulesetID}): {$rulesetStatus[label]} <kbd>{$rulesetStatus[type]}</kbd>, {time time=$rulesetStatus[dataTime]}<br>{/if}{lang}wcf.acp.lootandorder.guildSync.lastRun{/lang}: {time time=$rulesetStatus[time]} – {lang}wcf.acp.lootandorder.armoryRefresh.result.{$rulesetStatus[result]}{/lang}{if $rulesetStatus[message] !== ''} <small>({$rulesetStatus[message]})</small>{/if}{/if}</dd>
	</dl>
</section>

<section class="section">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.acp.lootandorder.itemRefresh{/lang}</h2>
		<p class="sectionDescription">{lang iconBatch=$itemBatch}wcf.acp.lootandorder.itemRefresh.description{/lang}</p>
	</header>

	<dl>
		<dt>{lang}wcf.acp.lootandorder.guildSync.lastRun{/lang}</dt>
		<dd>{if $itemRefresh === null}{lang}wcf.acp.lootandorder.guildSync.never{/lang}{else}{time time=$itemRefresh[time]} – {lang}wcf.acp.lootandorder.armoryRefresh.result.{$itemRefresh[result]}{/lang}{if $itemRefresh[message] !== ''} <small>({$itemRefresh[message]})</small>{/if}{/if}</dd>
	</dl>
	<dl>
		<dt>{lang}wcf.acp.lootandorder.itemRefresh.directory{/lang}</dt>
		<dd>
			{lang itemCounts=$itemCounts}wcf.acp.lootandorder.itemRefresh.directory.value{/lang}{if $itemRefresh !== null && $itemRefresh[dataTime]}. {lang}wcf.acp.lootandorder.itemRefresh.directory.time{/lang} {time time=$itemRefresh[dataTime]}{/if}{if $itemRefresh !== null && $itemRefresh[walk] !== null} ({lang}wcf.acp.lootandorder.itemRefresh.directory.running{/lang}){/if}
		</dd>
	</dl>
	<dl>
		<dt>{lang}wcf.acp.lootandorder.itemRefresh.used{/lang}</dt>
		<dd>{lang itemCounts=$itemCounts}wcf.acp.lootandorder.itemRefresh.used.value{/lang}</dd>
	</dl>
</section>

<section class="section">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.acp.lootandorder.questLinkRefresh{/lang}</h2>
		<p class="sectionDescription">{lang questBatch=$questBatch}wcf.acp.lootandorder.questLinkRefresh.description{/lang}</p>
	</header>

	<dl>
		<dt>{lang}wcf.acp.lootandorder.guildSync.lastRun{/lang}</dt>
		<dd>{if $questLinkRefresh === null}{lang}wcf.acp.lootandorder.guildSync.never{/lang}{else}{time time=$questLinkRefresh[time]} – {lang}wcf.acp.lootandorder.armoryRefresh.result.{$questLinkRefresh[result]}{/lang}{if $questLinkRefresh[message] !== ''} <small>({$questLinkRefresh[message]})</small>{/if}{/if}</dd>
	</dl>
	<dl>
		<dt>{lang}wcf.acp.lootandorder.itemRefresh.directory{/lang}</dt>
		<dd>
			{lang questCounts=$questCounts}wcf.acp.lootandorder.questLinkRefresh.directory.value{/lang}{if $questLinkRefresh !== null && $questLinkRefresh[dataTime]}. {lang}wcf.acp.lootandorder.itemRefresh.directory.time{/lang} {time time=$questLinkRefresh[dataTime]}{/if}{if $questLinkRefresh !== null && $questLinkRefresh[walk] !== null} ({lang}wcf.acp.lootandorder.itemRefresh.directory.running{/lang}){/if}
		</dd>
	</dl>
	<dl>
		<dt>{lang}wcf.acp.lootandorder.questLinkRefresh.used{/lang}</dt>
		<dd>{lang questCounts=$questCounts}wcf.acp.lootandorder.questLinkRefresh.used.value{/lang}</dd>
	</dl>
	<dl>
		<dt>{lang}wcf.acp.lootandorder.questPlaces{/lang}</dt>
		<dd>
			{lang questPlaceCounts=$questPlaceCounts}wcf.acp.lootandorder.questPlaces.value{/lang}<br>
			{if !$questPlacesEnabled}{lang}wcf.acp.lootandorder.questPlaces.disabled{/lang}{elseif $questPlaceRefresh === null}{lang}wcf.acp.lootandorder.guildSync.never{/lang}{else}{lang}wcf.acp.lootandorder.guildSync.lastRun{/lang}: {time time=$questPlaceRefresh[time]} – {lang}wcf.acp.lootandorder.questPlaces.result.{$questPlaceRefresh[result]}{/lang}{if $questPlaceRefresh[result] === 'paused'} {time time=$questPlaceRefresh[pausedUntil]}{/if}{if $questPlaceRefresh[message] !== ''} <small>({$questPlaceRefresh[message]})</small>{/if}{if $questPlaceRefresh[version] !== ''}{if $questPlaceRefresh[message] === ''}<br>{/if}{lang}wcf.acp.lootandorder.questPlaces.data{/lang}{/if}{/if}
			<small>{lang}wcf.acp.lootandorder.questPlaces.description{/lang}</small>
		</dd>
	</dl>
	<dl>
		<dt>{lang}wcf.acp.lootandorder.questMaps{/lang}</dt>
		<dd><a href="{$questMapLink}">{lang}wcf.acp.lootandorder.questMaps.count{/lang}</a>{if !$questMapsEnabled} – {lang}wcf.acp.lootandorder.questMaps.disabled{/lang}{/if}</dd>
	</dl>
</section>

<section class="section">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.acp.lootandorder.profileReport{/lang}</h2>
		<p class="sectionDescription">{lang}wcf.acp.lootandorder.profileReport.description{/lang}</p>
	</header>

	{if $profileReport === null}
		<woltlab-core-notice type="info">{lang}wcf.acp.lootandorder.profileReport.none{/lang}</woltlab-core-notice>
	{else}
		<dl>
			<dt>{lang}wcf.acp.lootandorder.profileReport.time{/lang}</dt>
			<dd>{time time=$profileReport[time]}</dd>
		</dl>
		<dl>
			<dt>{lang}wcf.acp.lootandorder.profileReport.counts{/lang}</dt>
			<dd>{if $profileReport[notFound]}{lang}wcf.acp.lootandorder.profileReport.notFound{/lang}{else}{lang accounts=$profileReport[accounts] characters=$profileReport[characters] accepted=$profileReport[accepted]}wcf.acp.lootandorder.profileReport.countsValue{/lang}{/if}</dd>
		</dl>
		{if !$profileReport[notFound]}
			<dl>
				<dt>{lang}wcf.acp.lootandorder.profileReport.slugRule{/lang}</dt>
				<dd>{if $slugCheck !== null}{lang checked=$slugCheck[checked] rule=$slugCheck[rule] nameOnly=$slugCheck[nameOnly] other=$slugCheck[other] withoutSurname=$slugCheck[withoutSurname]}wcf.acp.lootandorder.profileReport.slugRuleValue{/lang}{else}{lang}wcf.acp.lootandorder.profileReport.slugCheckMissing{/lang}{/if}</dd>
			</dl>
			{if $slugCheck !== null}
				<dl>
					<dt>{lang}wcf.acp.lootandorder.profileReport.slugRoster{/lang}</dt>
					<dd>{lang compared=$slugCheck[rosterCompared] matches=$slugCheck[rosterMatches]}wcf.acp.lootandorder.profileReport.slugRosterValue{/lang}</dd>
				</dl>
			{/if}
		{/if}
		{if $profileShape !== ''}
			<dl>
				<dt>{lang}wcf.acp.lootandorder.profileReport.shape{/lang}</dt>
				<dd><pre class="lootAndOrderShape">{$profileShape}</pre></dd>
			</dl>
		{/if}
	{/if}
</section>

<section class="section">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.acp.lootandorder.loginReport{/lang}</h2>
		<p class="sectionDescription">{lang}wcf.acp.lootandorder.loginReport.description{/lang}</p>
	</header>

	<dl>
		<dt>{lang}wcf.acp.lootandorder.loginReport.option{/lang}</dt>
		<dd>{if $battleNetLoginEnabled}{lang}wcf.acp.lootandorder.loginReport.option.on{/lang}{else}{lang}wcf.acp.lootandorder.loginReport.option.off{/lang}{/if}</dd>
	</dl>
	{if $loginReport === null}
		<woltlab-core-notice type="info">{lang}wcf.acp.lootandorder.loginReport.none{/lang}</woltlab-core-notice>
	{else}
		<dl>
			<dt>{lang}wcf.acp.lootandorder.profileReport.time{/lang}</dt>
			<dd>{time time=$loginReport[time]}</dd>
		</dl>
		<dl>
			<dt>{lang}wcf.acp.lootandorder.loginReport.email{/lang}</dt>
			<dd>{if $loginReport[emailFields]|count}{lang}wcf.acp.lootandorder.loginReport.email.found{/lang} <kbd>{implode from=$loginReport[emailFields] item=emailField glue=', '}{$emailField}{/implode}</kbd>{else}{lang}wcf.acp.lootandorder.loginReport.email.none{/lang}{/if}</dd>
		</dl>
		<dl>
			<dt>{lang}wcf.acp.lootandorder.loginReport.userInfo{/lang}</dt>
			<dd><pre class="lootAndOrderShape">{$loginUserInfoShape}</pre></dd>
		</dl>
		<dl>
			<dt>{lang}wcf.acp.lootandorder.loginReport.idToken{/lang}</dt>
			<dd>{if $loginIdTokenShape !== ''}<pre class="lootAndOrderShape">{$loginIdTokenShape}</pre>{elseif $loginReport[idTokenPresent]}{lang}wcf.acp.lootandorder.loginReport.idToken.unreadable{/lang}{else}{lang}wcf.acp.lootandorder.loginReport.idToken.missing{/lang}{/if}</dd>
		</dl>
	{/if}
</section>

<section class="section">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.acp.lootandorder.accounts{/lang} <span class="badge badgeInverse">{#$accounts|count}</span></h2>
	</header>

	{if $accounts|count}
		<div class="tabularBox">
			<table class="table">
				<thead>
					<tr>
						<th>{lang}wcf.user.username{/lang}</th>
						<th>{lang}wcf.acp.option.lootandorder_region{/lang}</th>
						<th class="columnDigits">{lang}wcf.lootandorder.characters{/lang}</th>
						<th>{lang}wcf.acp.lootandorder.accounts.linked{/lang}</th>
						<th>{lang}wcf.acp.lootandorder.accounts.lastUpdate{/lang}</th>
					</tr>
				</thead>
				<tbody>
					{foreach from=$accounts item=account}
						<tr>
							<td><a href="{link controller='UserEdit' id=$account[userID]}{/link}">{$account[username]}</a></td>
							<td>{$account[region]}</td>
							<td class="columnDigits">{#$account[characters]}</td>
							<td>{time time=$account[time]}</td>
							<td>{time time=$account[lastUpdate]}</td>
						</tr>
					{/foreach}
				</tbody>
			</table>
		</div>
	{else}
		<woltlab-core-notice type="info">{lang}wcf.acp.lootandorder.accounts.none{/lang}</woltlab-core-notice>
	{/if}
</section>

<section class="section">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.lootandorder.characters{/lang} <span class="badge badgeInverse">{#$characters|count}</span></h2>
	</header>

	{if $characters|count}
		<div class="tabularBox">
			<table class="table">
				<thead>
					<tr>
						<th>{lang}wcf.lootandorder.character.name{/lang}</th>
						<th class="columnDigits">{lang}wcf.lootandorder.character.level{/lang}</th>
						<th>{lang}wcf.lootandorder.character.class{/lang}</th>
						<th>{lang}wcf.lootandorder.character.race{/lang}</th>
						<th>{lang}wcf.lootandorder.character.guild{/lang}</th>
						<th>{lang}wcf.user.username{/lang}</th>
						<th>{lang}wcf.lootandorder.character.verification{/lang}</th>
						<th>{lang}wcf.acp.lootandorder.character.lastUpdate{/lang}</th>
					</tr>
				</thead>
				<tbody>
					{foreach from=$characters item=row}
						<tr>
							<td>{if $row[suspended]}{$row[character]->getTitle()}{else}<a href="{$row[character]->getFrontendLink()}">{$row[character]->getTitle()}</a>{/if}{if $row[isMain]} <span class="badge">{lang}wcf.acp.lootandorder.character.main{/lang}</span>{/if}</td>
							<td class="columnDigits">{#$row[character]->level}</td>
							<td>{$row[character]->getClassName()}</td>
							<td>{$row[character]->getRaceName()}</td>
							<td>{if $row[character]->isInGuild()}{$row[character]->getGuildRankLabel()}{elseif $guildSync === null || $guildSync[lastSuccess] == 0}{lang}wcf.lootandorder.character.guildUnknown{/lang}{else}{lang}wcf.lootandorder.character.notInGuild{/lang}{/if}</td>
							<td>{if $row[userID] !== null}<a href="{link controller='UserEdit' id=$row[userID]}{/link}">{$row[username]}</a>{else}–{/if}</td>
							<td>{if $row[verification] !== null}{lang}wcf.lootandorder.character.verification.{$row[verification]}{/lang}{if $row[suspended]} <span class="badge">{lang}wcf.acp.lootandorder.assign.suspended{/lang}</span>{/if}{else}–{/if}</td>
							<td>{time time=$row[character]->lastUpdate}</td>
						</tr>
					{/foreach}
				</tbody>
			</table>
		</div>
	{else}
		<woltlab-core-notice type="info">{lang}wcf.acp.lootandorder.characters.none{/lang}</woltlab-core-notice>
	{/if}
</section>

{include file='footer'}
