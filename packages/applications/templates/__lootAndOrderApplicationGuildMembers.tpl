{* Charaktere, die schon in der Gilde sind (ab 0.4.1), ab 0.4.2 als Liste wie in der Auswahl (ApplicationCharacterOptions).
   $guildMembersOnly: alle passenden Charaktere sind in der Gilde (Seite „Bewerbung“), sonst über der Auswahl. *}
<woltlab-core-notice type="info">
	<p>{if $guildMembersOnly}{lang}wcf.lootandorder.application.guildMembers.all{/lang}{else}{lang}wcf.lootandorder.application.guildMembers{/lang}{/if}</p>
	<ul class="lootAndOrderApplicationGuildMembers">
		{foreach from=$guildMemberOptions item=guildMemberOption}
			<li>{unsafe:$guildMemberOption}</li>
		{/foreach}
	</ul>
</woltlab-core-notice>
