<section class="section lootAndOrderApplicationMessages" id="messages">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.lootandorder.application.messages{/lang} <span class="badge">{#$messages|count}</span></h2>
		<p class="sectionDescription">{if $showMessageAuthor}{lang}wcf.lootandorder.application.messages.description{/lang}{else}{lang}wcf.lootandorder.application.messages.description.applicant{/lang}{/if}</p>
	</header>

	{if $messages|count}
		<ul class="containerList lootAndOrderApplication__messages">
			{foreach from=$messages item=message}
				<li class="lootAndOrderApplication__message{if $message->fromApplicant} lootAndOrderApplication__message--applicant{/if}">
					<div class="containerHeadline">
						<h3>{if $message->fromApplicant}{lang}wcf.lootandorder.application.message.fromApplicant{/lang}{else}{lang}wcf.lootandorder.application.message.fromGuild{/lang}{if $showMessageAuthor && $message->username} ({$message->username}){/if}{/if}</h3>
						<p><small>{time time=$message->time}</small></p>
					</div>
					<div class="htmlContent">
						<p>{unsafe:$message->message|newlineToBreak}</p>
					</div>
				</li>
			{/foreach}
		</ul>
	{else}
		<woltlab-core-notice type="info">{lang}wcf.lootandorder.application.messages.none{/lang}</woltlab-core-notice>
	{/if}

	{* Eingabefeld der Gilde (ab 0.8.0 im selben Kasten); auf der Statusseite gibt es dafür ein eigenes Formular *}
	{if $showMessageAuthor && $canMessage}
		<form method="post" action="{$manageAction}" class="lootAndOrderApplication__messageForm">
			<dl>
				<dt><label for="applicationMessage">{lang}wcf.lootandorder.application.message.new{/lang}</label></dt>
				<dd>
					<textarea id="applicationMessage" name="message" rows="5" maxlength="5000" required></textarea>
					<small>{lang}wcf.lootandorder.application.message.new.description{/lang}</small>
				</dd>
			</dl>
			<div class="formSubmit">
				<button type="submit" class="button buttonPrimary">{lang}wcf.lootandorder.application.message.send{/lang}</button>
			</div>
			<input type="hidden" name="id" value="{$application->applicationID}">
			<input type="hidden" name="do" value="message">
			{csrfToken}
		</form>
	{/if}
</section>
