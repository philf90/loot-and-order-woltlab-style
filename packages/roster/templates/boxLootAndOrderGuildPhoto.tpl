{* Box „Gildenfoto“ (ab Roster 0.27.0, LootAndOrderGuildPhotoBoxController): guildPhoto aus GuildPhoto::get(). Die Figuren
   sind für Screenreader Schmuck (alt leer), die Namen darunter tragen die Information und die Links zur Armory. *}
<div class="lootAndOrderGuildPhoto">
	<div class="lootAndOrderGuildPhoto__scene">
		<div class="lootAndOrderGuildPhoto__stage">
			{foreach from=$guildPhoto[figures] item=figure}
				<img class="lootAndOrderGuildPhoto__figure" src="{$figure[imageUrl]}" alt="" width="{$figure[width]}" height="{$figure[height]}" style="{$figure[style]}" loading="lazy">
			{/foreach}
		</div>
		<p class="lootAndOrderGuildPhoto__caption">{lang characters=$guildPhoto[figures]|count levels=$guildPhoto[levels]}wcf.lootandorder.guildPhoto.caption{/lang}</p>
	</div>
	<ul class="lootAndOrderGuildPhoto__names" aria-label="{lang}wcf.lootandorder.guildPhoto.names{/lang}">
		{foreach from=$guildPhoto[figures] item=figure}
			<li><a href="{$figure[character]->getLink()}">{$figure[character]->getTitle()}</a></li>
		{/foreach}
		{if $guildPhoto[more]}<li><a href="{$guildPhotoRosterLink}">{lang count=$guildPhoto[more]}wcf.lootandorder.guildPhoto.more{/lang}</a></li>{/if}
	</ul>
</div>
