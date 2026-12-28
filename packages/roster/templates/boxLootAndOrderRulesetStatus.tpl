{* Box „Spielstatus“ (ab Roster 0.30.0, LootAndOrderRulesetStatusBoxController); rulesetStatus aus RulesetStatus::getCurrent(). Der Punkt ist
   Schmuck, der Status steht als Text daneben. *}
<div class="lootAndOrderRulesetStatus{if $rulesetStatus[isUp]} lootAndOrderRulesetStatus--up{elseif !$rulesetStatus[isKnown]} lootAndOrderRulesetStatus--unknown{/if}">
	<span class="lootAndOrderRulesetStatus__dot" aria-hidden="true"></span>
	<div>
		<strong>{if $rulesetStatus[name] !== ''}{$rulesetStatus[name]}: {/if}{if !$rulesetStatus[isKnown]}{lang}wcf.lootandorder.rulesetStatus.unknown{/lang}{elseif $rulesetStatus[isUp]}{lang}wcf.lootandorder.rulesetStatus.up{/lang}{else}{$rulesetStatus[label]}{/if}</strong>
		<small>{lang}wcf.lootandorder.rulesetStatus.game{/lang}. {lang}wcf.lootandorder.workbench.dataTime{/lang} {time time=$rulesetStatus[time]}</small>
	</div>
</div>
