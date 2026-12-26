{* Wert mit Balken (ab Roster 0.10.0, ArmoryView::meter()): Fertigkeit im Berufe-Verzeichnis, Stufe im Gilden-Roster.
   Der Balken ist Beiwerk (aria-hidden), der Text bleibt der Inhalt. meterIsMaxLevel (ab 0.25.0): Höchststufe erreicht. *}
<span class="lootAndOrderMeter{if $meterIsMaxLevel} lootAndOrderMeter--maxLevel{/if}"{if $meterIsMaxLevel} title="{lang}wcf.lootandorder.character.maxLevel{/lang}"{/if}><span class="lootAndOrderMeter__value">{$meterText}</span><span class="lootAndOrderMeter__bar" aria-hidden="true"><span style="width: {$meterPercent}%"></span></span></span>
