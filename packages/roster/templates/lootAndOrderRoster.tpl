{capture assign='pageTitle'}{$__wcf->getActivePage()->getTitle()}{if $gridView->getPageNo() > 1} - {lang pageNo=$gridView->getPageNo()}wcf.page.pageNo{/lang}{/if}{/capture}

{capture assign='contentDescription'}{if $lastSuccess}{lang}wcf.lootandorder.roster.lastSync{/lang} {time time=$lastSuccess}{if $dataTime} · {lang}wcf.lootandorder.roster.dataTime{/lang} {time time=$dataTime}{/if}{else}{lang}wcf.lootandorder.roster.neverSynced{/lang}{/if}{/capture}

{include file='header'}

<div class="section">
	<p class="lootAndOrderRoster__hint">{lang}wcf.lootandorder.roster.description{/lang}{if $__wcf->session->getPermission('user.lootandorder.canViewLastLogin')} {lang}wcf.lootandorder.roster.lastLogin.description{/lang}{/if}</p>
	{unsafe:$gridView->render()}
</div>

{include file='footer'}
