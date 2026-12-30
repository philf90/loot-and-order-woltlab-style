{* Quest der Einstimmung als Questlink (ab Roster 0.39.0), erwartet $raidQuestID und $raidQuests (RaidReadiness::getQuests()). Fehlt sie im
   Verzeichnis, steht ihre Nummer da. *}
{if $raidQuests[$raidQuestID]|isset}{include file='__lootAndOrderQuest' linkedQuest=$raidQuests[$raidQuestID]}{else}{lang}wcf.lootandorder.quest.type{/lang} {$raidQuestID}{/if}
