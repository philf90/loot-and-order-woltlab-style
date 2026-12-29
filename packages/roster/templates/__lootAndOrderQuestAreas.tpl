{* Quests nach Gebiet (ab Roster 0.28.0): questAreas aus QuestCompanions::evaluate(), classIconUrls = Klassen-ID => Adresse
   des Symbols oder null. Ab 0.28.1: questListID (je Seite eindeutig), maxAreas Gebiete und maxCharacters Charaktere je Quest
   sichtbar, der Rest hinter „Mehr anzeigen“ (__lootAndOrderMoreScript). Ab 0.33.0: questLinks, Nummer => Quest aus dem
   Verzeichnis, mit Tooltip; ohne Eintrag nur der Name. *}
{foreach from=$questAreas item=questArea name=questAreas}
	<section class="lootAndOrderQuests"{if $tpl[foreach][questAreas][iteration] > $maxAreas} data-more="{$questListID}" hidden{/if}>
		<header class="lootAndOrderQuests__header">
			<h3 class="lootAndOrderQuests__area">{if $questArea[name] !== ''}{$questArea[name]}{else}{lang}wcf.lootandorder.quests.noArea{/lang}{/if}</h3>
			<span class="lootAndOrderQuests__count">{lang characters=$questArea[characters] quests=$questArea[quests]|count}wcf.lootandorder.quests.count{/lang}</span>
		</header>
		<ul class="lootAndOrderQuests__list">
			{foreach from=$questArea[quests] item=quest}
				<li class="lootAndOrderQuests__quest">
					<span class="lootAndOrderQuests__title">{assign var=questID value=$quest[questID]}{if $questLinks[$questID]|isset}{include file='__lootAndOrderQuest' linkedQuest=$questLinks[$questID]}{else}{$quest[title]}{/if}{if $quest[typeName] !== ''} <span class="badge">{$quest[typeName]}</span>{/if}</span>
					<ul class="lootAndOrderQuests__characters">
						{foreach from=$quest[characters] item=questEntry name=questCharacters}
							{assign var=questCharacter value=$questEntry[character]}
							<li{if $tpl[foreach][questCharacters][iteration] > $maxCharacters} data-more="{$questListID}-{$quest[questID]}" hidden{/if}>
								{assign var=questClassID value=$questCharacter->classID}{if $classIconUrls[$questClassID]|isset}{include file='__lootAndOrderGameIcons' gameIconUrl=$classIconUrls[$questClassID] gameIconTitle=$questCharacter->getClassName()}{/if}
								<a href="{$questCharacter->getLink()}">{$questCharacter->getTitle()}</a>
								<span class="lootAndOrderQuests__level">{lang level=$questCharacter->level}wcf.lootandorder.armory.level{/lang}</span>
								{if $questEntry[mine]}<span class="badge">{lang}wcf.lootandorder.quests.mine{/lang}</span>{/if}
							</li>
						{/foreach}
						{if $quest[characters]|count > $maxCharacters}
							{assign var=moreCharacters value=$quest[characters]|count}
							<li><button type="button" class="button small lootAndOrderMore" aria-expanded="false" data-more-target="{$questListID}-{$quest[questID]}" data-less="{lang}wcf.lootandorder.more.less{/lang}">{lang count=$moreCharacters-$maxCharacters}wcf.lootandorder.more.characters{/lang}</button></li>
						{/if}
					</ul>
				</li>
			{/foreach}
		</ul>
	</section>
{/foreach}
{if $questAreas|count > $maxAreas}
	{assign var=moreAreas value=$questAreas|count}
	<p class="lootAndOrderMore__row"><button type="button" class="button lootAndOrderMore" aria-expanded="false" data-more-target="{$questListID}" data-less="{lang}wcf.lootandorder.more.less{/lang}">{lang count=$moreAreas-$maxAreas}wcf.lootandorder.more.areas{/lang}</button></p>
{/if}
