{* Ausrüstungsplätze aus GearCheck als Aufzählung (ab Roster 0.39.0), erwartet $raidSlots. *}
{foreach from=$raidSlots item=raidSlot name=raidSlots}{if !$tpl[foreach][raidSlots][first]}, {/if}{lang}wcf.lootandorder.readiness.slot.{$raidSlot}{/lang}{/foreach}
