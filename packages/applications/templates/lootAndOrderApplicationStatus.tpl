{capture assign='headContent'}
	<meta name="robots" content="noindex,nofollow">
	<meta name="referrer" content="no-referrer">
{/capture}

{capture assign='contentDescription'}{lang}wcf.lootandorder.application.status{/lang}: {unsafe:$application->getStatusBadge(true)}{/capture}

{include file='header'}

{if $issuedLink}
	{* ab 0.4.0 (A1): nur dieses eine Mal; die Adresse der Seite enthält den Schlüssel nicht mehr *}
	<woltlab-core-notice type="success" class="lootAndOrderApplicationIssued">
		<p>{lang}wcf.lootandorder.application.issued{/lang}</p>
		<p><a href="{$issuedLink}" id="lootAndOrderApplicationLink" class="lootAndOrderApplication__link">{$issuedLink}</a></p>
		<p><button type="button" id="lootAndOrderApplicationLinkCopy" class="button small" hidden>{icon size=16 name='copy'} <span>{lang}wcf.lootandorder.application.issued.copy{/lang}</span></button></p>
	</woltlab-core-notice>
	<script data-relocate="true">
		require(["WoltLabSuite/Core/Clipboard", "WoltLabSuite/Core/Ui/Notification"], ({ copyTextToClipboard }, UiNotification) => {
			const link = document.getElementById("lootAndOrderApplicationLink");
			const button = document.getElementById("lootAndOrderApplicationLinkCopy");
			// ohne HTTPS gibt es die Zwischenablage nicht; der Link bleibt markierbar
			if (!navigator.clipboard) {
				return;
			}
			button.hidden = false;
			button.addEventListener("click", async () => {
				await copyTextToClipboard(link.href);
				UiNotification.show("{jslang}wcf.lootandorder.application.issued.copied{/jslang}");
			});
		});
	</script>
{/if}

{if $canClaim}
	{include file='__lootAndOrderApplicationClaim'}
{/if}

{include file='__lootAndOrderApplicationData'}

{include file='__lootAndOrderApplicationArmory'}

{include file='__lootAndOrderApplicationMessages' showMessageAuthor=false}

<section class="section lootAndOrderApplicationReply" id="reply">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.lootandorder.application.reply{/lang}</h2>
	</header>

	{if $nextReplyTime}
		<woltlab-core-notice type="info">{lang}wcf.lootandorder.application.error.replyLimit{/lang}</woltlab-core-notice>
	{else}
		{unsafe:$form->getHtml()}
	{/if}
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
		<input type="hidden" name="id" value="{$application->applicationID}">
		{csrfToken}
	</form>
</section>

{include file='footer'}
