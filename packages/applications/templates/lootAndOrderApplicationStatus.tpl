{capture assign='headContent'}
	<meta name="robots" content="noindex,nofollow">
	<meta name="referrer" content="no-referrer">
{/capture}

{capture assign='contentDescription'}{lang}wcf.lootandorder.application.status{/lang}: {unsafe:$application->getStatusBadge(true)}{/capture}

{include file='header'}

{if $issued}
	<woltlab-core-notice type="success">
		<p>{lang}wcf.lootandorder.application.issued{/lang}</p>
		<p><code class="lootAndOrderApplication__link">{$statusLink}</code></p>
	</woltlab-core-notice>
{/if}

{if $canClaim}
	{include file='__lootAndOrderApplicationClaim'}
{/if}

{include file='__lootAndOrderApplicationData'}

{include file='__lootAndOrderApplicationArmory'}

{include file='__lootAndOrderApplicationMessages' showMessageAuthor=false}

<section class="section">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.lootandorder.application.reply{/lang}</h2>
	</header>

	{unsafe:$form->getHtml()}
</section>

<section class="section">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.lootandorder.application.withdraw{/lang}</h2>
		<p class="sectionDescription">{lang}wcf.lootandorder.application.withdraw.description{/lang}</p>
	</header>

	<form method="post" action="{$withdrawAction}">
		<dl>
			<dt></dt>
			<dd>
				<label><input type="checkbox" name="confirm" value="1" required> {lang}wcf.lootandorder.application.withdraw.confirm{/lang}</label>
			</dd>
		</dl>
		<div class="formSubmit">
			<button type="submit" class="button">{lang}wcf.lootandorder.application.withdraw{/lang}</button>
		</div>
		{if $key}<input type="hidden" name="key" value="{$key}">{/if}
		{csrfToken}
	</form>
</section>

{include file='footer'}
