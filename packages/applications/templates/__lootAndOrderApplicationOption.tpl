{* Beschriftung einer Auswahl im Bewerbungsformular (ab 0.2.1): Klassen- und Volks-Symbol bzw. Rollen-Symbol vor dem
   Text. $optionLabel ist bereits maskiertes HTML (Sprachvariable bzw. StringUtil::encodeHTML); die Symbole sind
   Schmuck (alt leer), Klasse und Volk stehen im Text. *}
<span class="lootAndOrderApplicationOption">
	{if $optionImages}
		<span class="lootAndOrderApplicationOption__icons">
			{foreach from=$optionImages item=optionImage}
				<img src="{$optionImage[url]}" class="lootAndOrderApplicationOption__image" width="24" height="24" alt="" title="{$optionImage[title]}" loading="lazy">
			{/foreach}
		</span>
	{/if}
	{if $optionIcon}
		<span class="lootAndOrderApplicationOption__role{if $optionRole|isset} lootAndOrderApplicationOption__role--{$optionRole}{/if}">{icon size=16 name=$optionIcon type='solid'}</span>
	{/if}
	<span class="lootAndOrderApplicationOption__label">{unsafe:$optionLabel}</span>
</span>
