{* Felder im Teilnahme-Dialog des Kalenders (Template-Event eventDateParticipation, E4–E6, E12, E19–E24).
   Variable: $lootAndOrderRaidSignup (RaidSignupView). Das Skript prüft Charakter und Rolle am Kalender-Ereignis
   „validate“, setzt die Begleiter auf 0 und speichert die Auswahl, sobald der Kalender die Teilnahme gespeichert hat.
   Ab 0.3.0 stehen die Texte für die Meldung, wenn das Speichern scheitert, als data-Attribute am Rahmen (K16).
   Ab 0.2.0: nur berechtigte Charaktere (Gildencharakter ab Mindeststufe); ohne sie ist nur eine Absage möglich. *}
<div id="lootAndOrderRaidSignup" class="lootAndOrderRaidSignup" data-event-date-id="{$lootAndOrderRaidSignup->eventDateID}" data-eligible="{if $lootAndOrderRaidSignup->characters|count}1{else}0{/if}" data-failure-title="{lang}wcf.lootandorder.raid.signup.failure.title{/lang}" data-failure-text="{lang}wcf.lootandorder.raid.signup.failure{/lang}" data-failure-retry="{lang}wcf.lootandorder.raid.signup.failure.retry{/lang}" data-closed-text="{lang}wcf.lootandorder.raid.signup.failure.closed{/lang}">
	<header class="sectionHeader">
		<h3 class="sectionTitle">{lang}wcf.lootandorder.raid.signup.title{/lang}</h3>
		<p class="sectionDescription">{lang raid=$lootAndOrderRaidSignup->raid->getTitle()}wcf.lootandorder.raid.signup.description{/lang}</p>
		{* F6: Danach lässt der Kalender niemanden mehr an die Teilnahme; ändern kann dann nur die Raidleitung *}
		<p class="sectionDescription lootAndOrderRaidSignup__closing">{lang}wcf.lootandorder.raid.signup.closing{/lang} {time time=$lootAndOrderRaidSignup->closingTime type='plainTime'}</p>
	</header>

	{if $lootAndOrderRaidSignup->characters|count}
		<dl>
			<dt><label for="lootAndOrderRaidCharacter">{lang}wcf.lootandorder.raid.signup.character{/lang}</label></dt>
			<dd>
				<select id="lootAndOrderRaidCharacter" name="lootAndOrderRaidCharacter" aria-describedby="lootAndOrderRaidCharacterDescription">
					{foreach from=$lootAndOrderRaidSignup->characters item=lootAndOrderRaidCharacter}
						<option value="{$lootAndOrderRaidCharacter->characterID}" data-class-id="{$lootAndOrderRaidCharacter->classID}" data-specialization-id="{if $lootAndOrderRaidCharacter->getSpecializationID() !== null}{$lootAndOrderRaidCharacter->getSpecializationID()}{else}0{/if}" data-role="{if $lootAndOrderRaidCharacter->getRole() !== null}{$lootAndOrderRaidCharacter->getRole()}{/if}"{if $lootAndOrderRaidCharacter->characterID == $lootAndOrderRaidSignup->selectedCharacterID} selected{/if}>{$lootAndOrderRaidCharacter->getTitle()} · {$lootAndOrderRaidCharacter->level} · {$lootAndOrderRaidCharacter->getClassName()}{if $lootAndOrderRaidCharacter->isMain} ({lang}wcf.lootandorder.raid.signup.character.main{/lang}){/if}</option>
					{/foreach}
				</select>
				<small id="lootAndOrderRaidCharacterDescription">{lang minLevel=$lootAndOrderRaidSignup->minLevel}wcf.lootandorder.raid.signup.character.description{/lang}</small>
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
		<dl>
			<dt><label for="lootAndOrderRaidRole">{lang}wcf.lootandorder.raid.signup.role{/lang}</label></dt>
			<dd>
				<select id="lootAndOrderRaidRole" name="lootAndOrderRaidRole" aria-describedby="lootAndOrderRaidRoleDescription">
					<option value="">{lang}wcf.lootandorder.raid.signup.role.choose{/lang}</option>
					{foreach from=$lootAndOrderRaidSignup->roles item=lootAndOrderRaidRole}
						<option value="{$lootAndOrderRaidRole}"{if $lootAndOrderRaidRole == $lootAndOrderRaidSignup->selectedRole} selected{/if}>{lang}wcf.lootandorder.role.{$lootAndOrderRaidRole}{/lang}</option>
					{/foreach}
				</select>
				{* Text für die Fehlermeldung; das Skript erzeugt daraus <small class="innerError">, das der Kalender nach
				   erfolgreicher Prüfung selbst entfernt (_submit) *}
				<span class="lootAndOrderRaidSignup__errorText" hidden>{lang}wcf.lootandorder.raid.signup.error.role{/lang}</span>
				<small id="lootAndOrderRaidRoleDescription">{lang}wcf.lootandorder.raid.signup.role.description{/lang}</small>
			</dd>
		</dl>

		{* E24: Hinweis zu Buffs; „bringt“ füllt das Skript je nach Charakter und Spezialisierung aus der Liste unten *}
		<div class="lootAndOrderRaidSignup__effects">
			<p class="lootAndOrderRaidSignup__brings" hidden>{lang}wcf.lootandorder.raid.signup.effects.brings{/lang} <span></span></p>
			{if $lootAndOrderRaidSignup->getMissingEffects()|count}
				<p class="lootAndOrderRaidSignup__missing">{lang}wcf.lootandorder.raid.signup.effects.missing{/lang} {implode from=$lootAndOrderRaidSignup->getMissingEffects() item=lootAndOrderRaidEffect glue=' · '}{lang}wcf.lootandorder.raid.buff.{$lootAndOrderRaidEffect->key}{/lang}{/implode}</p>
			{/if}
			<ul class="lootAndOrderRaidSignup__effectList" hidden>
				{foreach from=$lootAndOrderRaidSignup->effects item=lootAndOrderRaidEffect}
					<li data-effect="{$lootAndOrderRaidEffect->key}" data-providers="{$lootAndOrderRaidEffect->providers}">{lang}wcf.lootandorder.raid.buff.{$lootAndOrderRaidEffect->key}{/lang}</li>
				{/foreach}
			</ul>
			<small>{lang}wcf.lootandorder.raid.signup.effects.description{/lang}</small>
		</div>
	{else}
		<woltlab-core-notice type="info" class="lootAndOrderRaidSignup__notEligible">{lang minLevel=$lootAndOrderRaidSignup->minLevel}wcf.lootandorder.raid.signup.noCharacter{/lang}</woltlab-core-notice>
		<span class="lootAndOrderRaidSignup__errorText" hidden>{lang minLevel=$lootAndOrderRaidSignup->minLevel}wcf.lootandorder.raid.signup.error.noCharacter{/lang}</span>
	{/if}
</div>
{include file='__lootAndOrderRaidScript'}
<script>
	window.LootAndOrderRaid && window.LootAndOrderRaid.initFields(document.getElementById("lootAndOrderRaidSignup"));
</script>
