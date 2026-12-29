{* Quest als Schaltfläche mit Tooltip (ab Roster 0.33.0): in Beiträgen (BBCode `quest`) und auf dem Reiter „Quest-Gefährten“; erwartet
   $linkedQuest (wcf\data\lootandorder\quest\Quest). Die Vorlage steht direkt hinter der Schaltfläche, siehe js/lootandorder/itemTooltip.js. *}
<button type="button" class="lootAndOrderQuest" data-quest-tooltip="{$linkedQuest->name}" aria-haspopup="dialog">{icon name='scroll'}<span class="lootAndOrderQuest__name">{$linkedQuest->name}</span></button><template>{include file='__lootAndOrderQuestTooltip'}</template>
