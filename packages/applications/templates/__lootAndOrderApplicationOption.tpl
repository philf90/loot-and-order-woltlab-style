{* Beschriftung einer Auswahl im Bewerbungsformular (ab 0.2.1): Klassen- und Volks-Symbol bzw. Rollen-Symbol vor dem
   Text. $optionLabel ist bereits maskiertes HTML (Sprachvariable bzw. StringUtil::encodeHTML); die Symbole sind
   Schmuck (alt leer), Klasse, Volk und Rolle stehen im Text. Seit 0.2.3: $optionRole (null = keine Rolle) zeigt das
   Rollen-Symbol des Roster-Pakets (__lootAndOrderRoleIcon), $optionHint (null = keiner) einen Hinweis darunter.
   Ohne bekanntes Symbol (optionImage[url] null, ab 0.4.2) steht ein Platzhalter wie im Roster. *}
<span class="lootAndOrderApplicationOption">
	{if $optionImages}
		<span class="lootAndOrderApplicationOption__icons">
			{foreach from=$optionImages item=optionImage}
				{if $optionImage[url] === null}
					<span class="lootAndOrderApplicationOption__image lootAndOrderApplicationOption__image--none" aria-hidden="true"></span>
				{else}
					<img src="{$optionImage[url]}" class="lootAndOrderApplicationOption__image" width="24" height="24" alt="" title="{$optionImage[title]}" loading="lazy">
				{/if}
			{/foreach}
		</span>
	{/if}
	{if $optionRole !== null}
		<span class="lootAndOrderApplicationOption__role">{include file='__lootAndOrderRoleIcon' role=$optionRole roleIconSize=24}</span>
	{/if}
	<span class="lootAndOrderApplicationOption__label">{unsafe:$optionLabel}{if $optionHint !== null}<small class="lootAndOrderApplicationOption__hint">{$optionHint}</small>{/if}</span>
</span>
