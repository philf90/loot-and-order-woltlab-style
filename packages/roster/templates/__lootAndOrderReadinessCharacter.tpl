{* Charakter mit Klassensymbol, Klasse und Stufe (ab Roster 0.39.0); erwartet $raidCharacter und classIconUrls. *}
{assign var=raidClassID value=$raidCharacter->classID}
<span class="lootAndOrderReadiness__character">{if $classIconUrls[$raidClassID]|isset}{include file='__lootAndOrderGameIcons' gameIconUrl=$classIconUrls[$raidClassID] gameIconTitle=$raidCharacter->getClassName()}{/if}<span><a href="{$raidCharacter->getLink()}">{$raidCharacter->getTitle()}</a> <small>{$raidCharacter->getClassName()}, {lang level=$raidCharacter->level}wcf.lootandorder.armory.level{/lang}</small></span></span>
