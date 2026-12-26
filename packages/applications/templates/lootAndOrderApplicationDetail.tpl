{capture assign='pageTitle'}{$application->getTitle()} - {$__wcf->getActivePage()->getTitle()}{/capture}
{capture assign='contentTitle'}{lang}wcf.lootandorder.application.detail.title{/lang}{/capture}
{* Status-Schnellaktion (ab 0.2.2): Für Berechtigte („Kann Status ändern“) wird die Plakette per Skript durch eine
   Plakette mit Pfeil und Auswahlmenü ersetzt. Das Menü steht in einem <template>, weil der Core die Beschreibung als <p>
   ausgibt und ein <ul> darin ungültig wäre; ohne Skript bleibt die normale Plakette, die Aktionen unten gelten weiter. *}
{capture assign='contentDescription'}{lang}wcf.lootandorder.application.status{/lang}: <span id="lootAndOrderApplicationStatusBadge">{unsafe:$application->getStatusBadge(true)}</span>{if $canChangeStatus}<template id="lootAndOrderApplicationStatusQuickTemplate"><span class="dropdown lootAndOrderApplicationStatusQuick"><button type="button" class="dropdownToggle badge lootAndOrderApplicationStatus lootAndOrderApplicationStatus--{$application->status} lootAndOrderApplicationStatus--large lootAndOrderApplicationStatus--quick" aria-label="{lang}wcf.lootandorder.application.status.quick{/lang}: {$application->getStatusLabel()}" title="{lang}wcf.lootandorder.application.status.quick{/lang}"><span class="lootAndOrderApplicationStatusQuick__label">{$application->getStatusLabel()}</span><span class="lootAndOrderApplicationStatusQuick__arrow">{icon size=16 name='chevron-down' type='solid'}</span></button><ul class="dropdownMenu">{foreach from=$quickStatusTargets item=targetStatus}<li data-status="{$targetStatus}"{if $application->status == $targetStatus} class="active"{/if}{if $targetStatus == 'accepted' && $canMessage && $acceptText !== ''} data-message="{$acceptText}"{elseif $targetStatus == 'rejected' && $canMessage && $rejectText !== ''} data-message="{$rejectText}"{/if}{if $targetStatus != 'review'} data-question="{lang}wcf.lootandorder.application.status.quick.confirm.{$targetStatus}{/lang}"{/if}><a href="#"><span class="lootAndOrderApplicationStatusQuick__dot lootAndOrderApplicationStatusQuick__dot--{$targetStatus}"></span> {lang}wcf.lootandorder.application.status.{$targetStatus}{/lang}</a></li>{/foreach}</ul></span></template>{/if} · {lang}wcf.lootandorder.application.time{/lang}: {time time=$application->time}{/capture}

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
	<section class="section lootAndOrderApplicationActions">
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
				<input type="hidden" name="fromStatus" value="{$application->status}">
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
					<input type="hidden" name="fromStatus" value="{$application->status}">
					<input type="hidden" name="status" value="{$targetStatus}">
					{csrfToken}
				</form>
			{/if}
		{/foreach}
	</section>
{/if}

{if $canChangeStatus}
	<form method="post" action="{$manageAction}" id="lootAndOrderApplicationStatusQuickForm" hidden>
		<input type="hidden" name="id" value="{$application->applicationID}">
		<input type="hidden" name="do" value="status">
		<input type="hidden" name="fromStatus" value="{$application->status}">
		<input type="hidden" name="status" value="">
		<input type="hidden" name="sendMessage" value="">
		<input type="hidden" name="message" value="">
		{csrfToken}
	</form>
	<script data-relocate="true">
		require(["WoltLabSuite/Core/Component/Confirmation", "WoltLabSuite/Core/Ui/Dropdown/Simple"], ({ confirmationFactory }, UiDropdownSimple) => {
			const badge = document.getElementById("lootAndOrderApplicationStatusBadge");
			const template = document.getElementById("lootAndOrderApplicationStatusQuickTemplate");
			const form = document.getElementById("lootAndOrderApplicationStatusQuickForm");
			if (badge === null || template === null || form === null) {
				return;
			}

			const fragment = template.content.cloneNode(true);
			const menu = fragment.querySelector(".dropdownMenu");
			const submit = (status, message) => {
				form.elements.status.value = status;
				form.elements.sendMessage.value = message === "" ? "" : "1";
				form.elements.message.value = message;
				form.submit();
			};

			menu.addEventListener("click", async (event) => {
				const item = event.target.closest("li[data-status]");
				if (item === null) {
					return;
				}
				event.preventDefault();
				UiDropdownSimple.closeAll();
				if (item.classList.contains("active")) {
					return;
				}

				const status = item.dataset.status;
				if (item.dataset.question === undefined) {
					// „In Prüfung“: ohne Rückfrage, ohne Nachricht (wie die Schaltfläche unter „Aktionen“)
					submit(status, "");
					return;
				}

				const message = (item.dataset.message || "").trim();
				let checkbox = null;
				const { result } = await confirmationFactory()
					.custom(item.dataset.question)
					.withFormElements((dialog) => {
						if (message === "") {
							return;
						}
						const label = document.createElement("label");
						checkbox = document.createElement("input");
						checkbox.type = "checkbox";
						checkbox.checked = true;
						label.append(checkbox, " {jslang}wcf.lootandorder.application.status.quick.message{/jslang}");
						const preview = document.createElement("div");
						preview.className = "lootAndOrderApplicationStatusQuick__preview";
						preview.textContent = message;
						const hint = document.createElement("p");
						hint.className = "lootAndOrderApplicationStatusQuick__hint";
						hint.textContent = "{jslang}wcf.lootandorder.application.status.quick.hint{/jslang}";
						dialog.content.append(label, preview, hint);
					});
				if (result) {
					submit(status, checkbox !== null && checkbox.checked ? message : "");
				}
			});

			badge.replaceChildren(fragment);
		});
	</script>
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
				<dd>
					<label><input type="checkbox" name="confirm" value="1" required> {lang}wcf.lootandorder.application.delete.confirm{/lang}</label>
					<small>{lang}wcf.lootandorder.application.delete.description{/lang}</small>
				</dd>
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
