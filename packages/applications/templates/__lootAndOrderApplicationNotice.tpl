<div class="lootAndOrderApplication__notice">
	{if $applicationNotice|trim}
		<p>{unsafe:$applicationNotice|newlineToBreak}</p>
	{else}
		{* zwei Absätze stehen in der Phrase *}
		{lang}wcf.lootandorder.application.notice.default{/lang}
	{/if}
</div>
