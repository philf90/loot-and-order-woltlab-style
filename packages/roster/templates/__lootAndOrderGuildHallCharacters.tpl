{* Charaktere mit Klassensymbol in der Gildenhalle (ab Roster 0.29.0), Elemente einer Liste. Parameter: hallCharacters (Liste von Character),
   hallLimit (sichtbare, 0 = alle), hallListID (je Seite eindeutig; leer = der Rest nur als Anzahl). Erwartet classIconUrls. *}
{foreach from=$hallCharacters item=hallCharacter name=hallCharacters}
	{if !$hallLimit || $tpl[foreach][hallCharacters][iteration] <= $hallLimit || $hallListID !== ''}
		<li{if $hallLimit && $tpl[foreach][hallCharacters][iteration] > $hallLimit} data-more="{$hallListID}" hidden{/if}>
			{assign var=hallClassID value=$hallCharacter->classID}{if $classIconUrls[$hallClassID]|isset}{include file='__lootAndOrderGameIcons' gameIconUrl=$classIconUrls[$hallClassID] gameIconTitle=$hallCharacter->getClassName()}{/if}
			<a href="{$hallCharacter->getLink()}">{$hallCharacter->getTitle()}</a>
		</li>
	{/if}
{/foreach}
{if $hallLimit && $hallCharacters|count > $hallLimit}
	{assign var=hallCount value=$hallCharacters|count}
	<li>{if $hallListID !== ''}<button type="button" class="button small lootAndOrderMore" aria-expanded="false" data-more-target="{$hallListID}" data-less="{lang}wcf.lootandorder.more.less{/lang}">{lang count=$hallCount-$hallLimit}wcf.lootandorder.more.characters{/lang}</button>{else}{lang count=$hallCount-$hallLimit}wcf.lootandorder.more.characters{/lang}{/if}</li>
{/if}
