{* Quests nach Gebiet (ab Roster 0.28.0): questAreas aus QuestCompanions::evaluate(), classIconUrls = Klassen-ID => Adresse
   des Symbols oder null. *}
{foreach from=$questAreas item=questArea}
	<section class="lootAndOrderQuests">
		<header class="lootAndOrderQuests__header">
			<h3 class="lootAndOrderQuests__area">{if $questArea[name] !== ''}{$questArea[name]}{else}{lang}wcf.lootandorder.quests.noArea{/lang}{/if}</h3>
			<span class="lootAndOrderQuests__count">{lang characters=$questArea[characters] quests=$questArea[quests]|count}wcf.lootandorder.quests.count{/lang}</span>
		</header>
		<ul class="lootAndOrderQuests__list">
			{foreach from=$questArea[quests] item=quest}
				<li class="lootAndOrderQuests__quest">
					<span class="lootAndOrderQuests__title">{$quest[title]}{if $quest[typeName] !== ''} <span class="badge">{$quest[typeName]}</span>{/if}</span>
					<ul class="lootAndOrderQuests__characters">
						{foreach from=$quest[characters] item=questEntry}
							{assign var=questCharacter value=$questEntry[character]}
							<li>
								{assign var=questClassID value=$questCharacter->classID}{if $classIconUrls[$questClassID]|isset}{include file='__lootAndOrderGameIcons' gameIconUrl=$classIconUrls[$questClassID] gameIconTitle=$questCharacter->getClassName()}{/if}
								<a href="{$questCharacter->getLink()}">{$questCharacter->getTitle()}</a>
								<span class="lootAndOrderQuests__level">{lang level=$questCharacter->level}wcf.lootandorder.armory.level{/lang}</span>
								{if $questEntry[mine]}<span class="badge">{lang}wcf.lootandorder.quests.mine{/lang}</span>{/if}
							</li>
						{/foreach}
					</ul>
				</li>
			{/foreach}
		</ul>
	</section>
{/foreach}
