{* Aktionen der Gilde als eine Knopfzeile (ab 0.8.0). „Annehmen“, „Ablehnen“ und „Löschen“ öffnen ihr Formular darunter,
   immer nur eines. Prüfungen: LootAndOrderApplicationManageAction. *}
<section class="section lootAndOrderApplicationActions" id="lootAndOrderApplicationActions">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.lootandorder.application.actions{/lang}</h2>
	</header>

	<div class="lootAndOrderApplicationActions__buttons">
		{if $canChangeStatus}
			{if $application->status != 'review'}
				<form method="post" action="{$manageAction}">
					<button type="submit" class="button">{lang}wcf.lootandorder.application.action.review{/lang}</button>
					<input type="hidden" name="id" value="{$application->applicationID}">
					<input type="hidden" name="do" value="status">
					<input type="hidden" name="fromStatus" value="{$application->status}">
					<input type="hidden" name="status" value="review">
					{csrfToken}
				</form>
			{/if}
			{foreach from=$statusTargets item=targetStatus}
				{if $application->status != $targetStatus}
					<button type="button" class="button" aria-expanded="false" aria-controls="lootAndOrderApplicationAction_{$targetStatus}">{lang}wcf.lootandorder.application.action.{$targetStatus}{/lang} …</button>
				{/if}
			{/foreach}
		{/if}
		{if $canDelete}
			<button type="button" class="button" aria-expanded="false" aria-controls="lootAndOrderApplicationAction_delete">{lang}wcf.lootandorder.application.action.delete{/lang} …</button>
		{/if}
	</div>

	{if $canChangeStatus}
		{foreach from=$statusTargets item=targetStatus}
			{if $application->status != $targetStatus}
				<form method="post" action="{$manageAction}" class="lootAndOrderApplicationActions__panel" id="lootAndOrderApplicationAction_{$targetStatus}" hidden>
					<h3 class="sectionTitle">{lang}wcf.lootandorder.application.status.quick.confirm.{$targetStatus}{/lang}</h3>
					{if $canMessage}
						<dl>
							<dt></dt>
							<dd><label><input type="checkbox" name="sendMessage" value="1" checked> {lang}wcf.lootandorder.application.action.sendMessage{/lang}</label></dd>
							<dt><label for="statusMessage_{$targetStatus}">{lang}wcf.lootandorder.application.message{/lang}</label></dt>
							<dd><textarea id="statusMessage_{$targetStatus}" name="message" rows="5" maxlength="5000">{if $targetStatus == 'accepted'}{$acceptText}{else}{$rejectText}{/if}</textarea></dd>
						</dl>
					{/if}
					<div class="formSubmit">
						<button type="submit" class="button buttonPrimary">{lang}wcf.lootandorder.application.action.{$targetStatus}{/lang}</button>
					</div>
					<input type="hidden" name="id" value="{$application->applicationID}">
					<input type="hidden" name="do" value="status">
					<input type="hidden" name="fromStatus" value="{$application->status}">
					<input type="hidden" name="status" value="{$targetStatus}">
					{csrfToken}
				</form>
			{/if}
		{/foreach}
	{/if}

	{if $canDelete}
		<form method="post" action="{$manageAction}" class="lootAndOrderApplicationActions__panel" id="lootAndOrderApplicationAction_delete" hidden>
			<h3 class="sectionTitle">{lang}wcf.lootandorder.application.delete{/lang}</h3>
			<dl>
				<dt></dt>
				<dd>
					<label><input type="checkbox" name="confirm" value="1" required> {lang}wcf.lootandorder.application.delete.confirm{/lang}</label>
					<small>{lang}wcf.lootandorder.application.delete.description{/lang}</small>
				</dd>
			</dl>
			<div class="formSubmit">
				<button type="submit" class="button buttonPrimary">{lang}wcf.lootandorder.application.delete{/lang}</button>
			</div>
			<input type="hidden" name="id" value="{$application->applicationID}">
			<input type="hidden" name="do" value="delete">
			{csrfToken}
		</form>
	{/if}
</section>

<script data-relocate="true">
	{
		const buttons = document.querySelectorAll("#lootAndOrderApplicationActions button[aria-controls]");
		const update = (opened) => {
			for (const button of buttons) {
				button.setAttribute("aria-expanded", String(button === opened));
				button.classList.toggle("active", button === opened);
				document.getElementById(button.getAttribute("aria-controls")).hidden = button !== opened;
			}
		};
		for (const button of buttons) {
			button.addEventListener("click", () => update(button.getAttribute("aria-expanded") === "true" ? null : button));
		}
	}
</script>
