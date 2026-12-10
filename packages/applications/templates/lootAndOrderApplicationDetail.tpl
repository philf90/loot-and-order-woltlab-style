{capture assign='pageTitle'}{$application->getTitle()} - {$__wcf->getActivePage()->getTitle()}{/capture}
{capture assign='contentTitle'}{lang}wcf.lootandorder.application.detail.title{/lang}{/capture}
{capture assign='contentDescription'}{lang}wcf.lootandorder.application.status{/lang}: {unsafe:$application->getStatusBadge(true)} · {lang}wcf.lootandorder.application.time{/lang}: {time time=$application->time}{/capture}

{include file='header'}

{if $application->isClaimed()}
	<woltlab-core-notice type="info">{lang}wcf.lootandorder.application.claimed.notice{/lang}</woltlab-core-notice>
{elseif $applicant !== null}
	<woltlab-core-notice type="info">{lang}wcf.lootandorder.application.account.notice{/lang}</woltlab-core-notice>
{/if}

{include file='__lootAndOrderApplicationData'}

{include file='__lootAndOrderApplicationArmory'}

{include file='__lootAndOrderApplicationMessages' showMessageAuthor=true}

{if $canMessage}
	<section class="section">
		<header class="sectionHeader">
			<h2 class="sectionTitle">{lang}wcf.lootandorder.application.message.new{/lang}</h2>
			<p class="sectionDescription">{lang}wcf.lootandorder.application.message.new.description{/lang}</p>
		</header>

		<form method="post" action="{$manageAction}">
			<dl>
				<dt><label for="applicationMessage">{lang}wcf.lootandorder.application.message{/lang}</label></dt>
				<dd><textarea id="applicationMessage" name="message" rows="5" maxlength="5000" required></textarea></dd>
			</dl>
			<div class="formSubmit">
				<button type="submit" class="button buttonPrimary">{lang}wcf.lootandorder.application.message.send{/lang}</button>
			</div>
			<input type="hidden" name="id" value="{$application->applicationID}">
			<input type="hidden" name="do" value="message">
			{csrfToken}
		</form>
	</section>
{/if}

{if $canChangeStatus}
	<section class="section">
		<header class="sectionHeader">
			<h2 class="sectionTitle">{lang}wcf.lootandorder.application.actions{/lang}</h2>
		</header>

		{if $application->status != 'review'}
			<form method="post" action="{$manageAction}">
				<div class="formSubmit">
					<button type="submit" class="button">{lang}wcf.lootandorder.application.action.review{/lang}</button>
				</div>
				<input type="hidden" name="id" value="{$application->applicationID}">
				<input type="hidden" name="do" value="status">
				<input type="hidden" name="status" value="review">
				{csrfToken}
			</form>
		{/if}

		{foreach from=$statusTargets item=targetStatus}
			{if $application->status != $targetStatus}
				<form method="post" action="{$manageAction}">
					<h3 class="sectionTitle">{lang}wcf.lootandorder.application.action.{$targetStatus}{/lang}</h3>
					{if $canMessage}
						<dl>
							<dt></dt>
							<dd><label><input type="checkbox" name="sendMessage" value="1" checked> {lang}wcf.lootandorder.application.action.sendMessage{/lang}</label></dd>
							<dt><label for="statusMessage_{$targetStatus}">{lang}wcf.lootandorder.application.message{/lang}</label></dt>
							<dd><textarea id="statusMessage_{$targetStatus}" name="message" rows="5" maxlength="5000">{if $targetStatus == 'accepted'}{$acceptText}{else}{$rejectText}{/if}</textarea></dd>
						</dl>
					{/if}
					<div class="formSubmit">
						<button type="submit" class="button{if $targetStatus == 'accepted'} buttonPrimary{/if}">{lang}wcf.lootandorder.application.action.{$targetStatus}{/lang}</button>
					</div>
					<input type="hidden" name="id" value="{$application->applicationID}">
					<input type="hidden" name="do" value="status">
					<input type="hidden" name="status" value="{$targetStatus}">
					{csrfToken}
				</form>
			{/if}
		{/foreach}
	</section>
{/if}

<section class="section">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.lootandorder.application.log{/lang}</h2>
	</header>

	<ul class="lootAndOrderApplication__log">
		{foreach from=$logEntries item=entry}
			<li>{time time=$entry->time} – {lang}wcf.lootandorder.application.log.{$entry->action}{/lang}{if $entry->username} ({$entry->username}){/if}</li>
		{/foreach}
	</ul>
</section>

<section id="comments" class="section sectionContainerList">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.lootandorder.application.comments{/lang}{if $application->comments} <span class="badge">{#$application->comments}</span>{/if}</h2>
		<p class="sectionDescription">{lang}wcf.lootandorder.application.comments.description{/lang}</p>
	</header>

	{include file='comments' commentContainerID='lootAndOrderApplicationCommentList' commentObjectID=$application->applicationID}
</section>

{if $canDelete}
	<section class="section">
		<header class="sectionHeader">
			<h2 class="sectionTitle">{lang}wcf.lootandorder.application.delete{/lang}</h2>
		</header>

		<form method="post" action="{$manageAction}">
			<dl>
				<dt></dt>
				<dd><label><input type="checkbox" name="confirm" value="1" required> {lang}wcf.lootandorder.application.delete.confirm{/lang}</label></dd>
			</dl>
			<div class="formSubmit">
				<button type="submit" class="button">{lang}wcf.lootandorder.application.delete{/lang}</button>
			</div>
			<input type="hidden" name="id" value="{$application->applicationID}">
			<input type="hidden" name="do" value="delete">
			{csrfToken}
		</form>
	</section>
{/if}

{include file='footer'}
