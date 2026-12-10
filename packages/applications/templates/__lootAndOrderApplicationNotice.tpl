<div class="lootAndOrderApplication__notice">
	{if $applicationNotice|trim}
		<p>{unsafe:$applicationNotice|newlineToBreak}</p>
	{else}
		<p>{lang}wcf.lootandorder.application.notice.default{/lang}</p>
	{/if}
</div>
