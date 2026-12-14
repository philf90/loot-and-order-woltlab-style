{* Felder im Teilnahme-Dialog des Kalenders (Template-Event eventDateParticipation, E4–E6, E12).
   Variable: $lootAndOrderRaidSignup (RaidSignupView). Das Skript prüft die Rolle am Kalender-Ereignis „validate“,
   setzt die Begleiter auf 0 und speichert die Rolle, sobald der Kalender die Teilnahme gespeichert hat. *}
<div id="lootAndOrderRaidSignup" class="lootAndOrderRaidSignup" data-event-date-id="{$lootAndOrderRaidSignup->eventDateID}">
	<header class="sectionHeader">
		<h3 class="sectionTitle">{lang}wcf.lootandorder.raid.signup.title{/lang}</h3>
		<p class="sectionDescription">{lang raid=$lootAndOrderRaidSignup->raid->getTitle()}wcf.lootandorder.raid.signup.description{/lang}</p>
	</header>

	{if $lootAndOrderRaidSignup->characters|count}
		<dl>
			<dt><label for="lootAndOrderRaidCharacter">{lang}wcf.lootandorder.raid.signup.character{/lang}</label></dt>
			<dd>
				<select id="lootAndOrderRaidCharacter" name="lootAndOrderRaidCharacter">
					<option value="0" data-class-id="0" data-specialization-id="0" data-role="">{lang}wcf.lootandorder.raid.signup.character.none{/lang}</option>
					{foreach from=$lootAndOrderRaidSignup->characters item=lootAndOrderRaidCharacter}
						<option value="{$lootAndOrderRaidCharacter->characterID}" data-class-id="{$lootAndOrderRaidCharacter->classID}" data-specialization-id="{if $lootAndOrderRaidCharacter->getSpecializationID() !== null}{$lootAndOrderRaidCharacter->getSpecializationID()}{else}0{/if}" data-role="{if $lootAndOrderRaidCharacter->getRole() !== null}{$lootAndOrderRaidCharacter->getRole()}{/if}"{if $lootAndOrderRaidCharacter->characterID == $lootAndOrderRaidSignup->selectedCharacterID} selected{/if}>{$lootAndOrderRaidCharacter->getTitle()} · {$lootAndOrderRaidCharacter->level} · {$lootAndOrderRaidCharacter->getClassName()}{if $lootAndOrderRaidCharacter->isMain} ({lang}wcf.lootandorder.raid.signup.character.main{/lang}){/if}</option>
					{/foreach}
				</select>
			</dd>
		</dl>
		<dl class="lootAndOrderRaidSignup__specialization">
			<dt><label for="lootAndOrderRaidSpecialization">{lang}wcf.lootandorder.raid.signup.specialization{/lang}</label></dt>
			<dd>
				<select id="lootAndOrderRaidSpecialization" name="lootAndOrderRaidSpecialization">
					<option value="0" data-class-id="0" data-roles="">{lang}wcf.lootandorder.raid.signup.specialization.none{/lang}</option>
					{foreach from=$lootAndOrderRaidSignup->specializations item=lootAndOrderRaidSpecialization}
						<option value="{$lootAndOrderRaidSpecialization->id}" data-class-id="{$lootAndOrderRaidSpecialization->classID}" data-roles="{$lootAndOrderRaidSpecialization->roles}"{if $lootAndOrderRaidSpecialization->id == $lootAndOrderRaidSignup->selectedSpecializationID} selected{/if}>{$lootAndOrderRaidSpecialization->name}</option>
					{/foreach}
				</select>
			</dd>
		</dl>
	{else}
		<woltlab-core-notice type="info">{lang}wcf.lootandorder.raid.signup.noCharacter{/lang}</woltlab-core-notice>
	{/if}

	<dl>
		<dt><label for="lootAndOrderRaidRole">{lang}wcf.lootandorder.raid.signup.role{/lang}</label></dt>
		<dd>
			<select id="lootAndOrderRaidRole" name="lootAndOrderRaidRole">
				<option value="">{lang}wcf.lootandorder.raid.signup.role.choose{/lang}</option>
				{foreach from=$lootAndOrderRaidSignup->roles item=lootAndOrderRaidRole}
					<option value="{$lootAndOrderRaidRole}"{if $lootAndOrderRaidRole == $lootAndOrderRaidSignup->selectedRole} selected{/if}>{lang}wcf.lootandorder.role.{$lootAndOrderRaidRole}{/lang}</option>
				{/foreach}
			</select>
			{* Text für die Fehlermeldung; das Skript erzeugt daraus <small class="innerError">, das der Kalender nach
			   erfolgreicher Prüfung selbst entfernt (_submit) *}
			<span class="lootAndOrderRaidSignup__errorText" hidden>{lang}wcf.lootandorder.raid.signup.error.role{/lang}</span>
			<small>{lang}wcf.lootandorder.raid.signup.role.description{/lang}</small>
		</dd>
	</dl>
</div>
{include file='__lootAndOrderRaidScript'}
<script>
	window.LootAndOrderRaid && window.LootAndOrderRaid.initFields(document.getElementById("lootAndOrderRaidSignup"));
</script>
