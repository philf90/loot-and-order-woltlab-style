<section class="section" id="messages">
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
</section>
