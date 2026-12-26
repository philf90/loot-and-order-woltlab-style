{capture assign='pageTitle'}{$__wcf->getActivePage()->getTitle()}{if $gridView->getPageNo() > 1} - {lang pageNo=$gridView->getPageNo()}wcf.page.pageNo{/lang}{/if}{/capture}

{include file='header'}

<div class="section">
	{unsafe:$gridView->render()}
</div>

<section class="section">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.lootandorder.application.setup{/lang}</h2>
	</header>

	<dl>
		<dt>{lang}wcf.lootandorder.application.callbackUrl{/lang}</dt>
		<dd>
			<code>{$callbackUrl}</code>
			<small>{lang}wcf.lootandorder.application.callbackUrl.description{/lang}</small>
		</dd>
		<dt>{lang}wcf.lootandorder.application.maintenance{/lang}</dt>
		<dd>
			{if $maintenance === null}
				{lang}wcf.lootandorder.application.maintenance.never{/lang}
			{else}
				{time time=$maintenance[time]}: {lang maintenance=$maintenance}wcf.lootandorder.application.maintenance.result{/lang}
				{if $maintenance[error]}<br><small>{lang}wcf.lootandorder.application.maintenance.error{/lang}: {$maintenance[error]}</small>{/if}
			{/if}
		</dd>
	</dl>
</section>

<section class="section">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.lootandorder.application.deletions{/lang}</h2>
		<p class="sectionDescription">{lang}wcf.lootandorder.application.deletions.description{/lang}</p>
	</header>

	{if $deletions}
		<ul class="lootAndOrderApplication__log">
			{foreach from=$deletions item=deletion}
				<li>{time time=$deletion[time]} – {lang}wcf.lootandorder.application.deletions.entry{/lang}{if $deletion[username]} ({$deletion[username]}){/if}</li>
			{/foreach}
		</ul>
	{else}
		<p>{lang}wcf.lootandorder.application.deletions.none{/lang}</p>
	{/if}
</section>

{include file='footer'}
