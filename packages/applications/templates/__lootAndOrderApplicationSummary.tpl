{* Charakter und Angaben in einem Kasten, nur Detailseite der Gilde (ab 0.8.0); der Name steht im Seitentitel. Die
   Statusseite des Bewerbers nutzt weiter __lootAndOrderApplicationData. *}
<section class="section">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.lootandorder.application.section.details{/lang}</h2>
	</header>

	{if $application->isClaimed()}
		<woltlab-core-notice type="info">{lang}wcf.lootandorder.application.characterRemovedOnClaim{/lang}</woltlab-core-notice>
	{elseif $application->characterExpired}
		<woltlab-core-notice type="warning">{lang}wcf.lootandorder.application.characterExpired{/lang}</woltlab-core-notice>
	{/if}

	<div class="lootAndOrderApplicationFacts">
		{if !$application->characterExpired}
			<dl>
				<dt>{lang}wcf.lootandorder.application.level{/lang}</dt>
				<dd>{#$application->level}</dd>
			</dl>
			<dl>
				<dt>{lang}wcf.lootandorder.application.class{/lang}</dt>
				<dd>{$application->getClassName()}</dd>
			</dl>
			<dl>
				<dt>{lang}wcf.lootandorder.application.race{/lang}</dt>
				<dd>{$application->getRaceName()}</dd>
			</dl>
		{/if}
		<dl>
			<dt>{lang}wcf.lootandorder.application.roles{/lang}</dt>
			<dd>
				<ul class="inlineList lootAndOrderApplicationRoles">
					{foreach from=$application->getRoles() item=applicationRole}
						<li class="lootAndOrderRoleText">{include file='__lootAndOrderRoleIcon' role=$applicationRole}{lang}wcf.lootandorder.application.role.{$applicationRole}{/lang}</li>
					{/foreach}
				</ul>
			</dd>
		</dl>
		<dl>
			<dt>{lang}wcf.lootandorder.application.playDays{/lang}</dt>
			<dd>{if $application->playDays}{$application->getPlayDayLabels()}{else}–{/if}</dd>
		</dl>
		<dl>
			<dt>{lang}wcf.lootandorder.application.onlineTime{/lang}</dt>
			<dd>{if $application->onlineTime}{$application->onlineTime}{else}–{/if}</dd>
		</dl>
	</div>

	<dl>
		<dt>{lang}wcf.lootandorder.application.experience{/lang}</dt>
		<dd>{if $application->experience}{unsafe:$application->experience|newlineToBreak}{else}–{/if}</dd>
		<dt>{lang}wcf.lootandorder.application.motivation{/lang}</dt>
		<dd>{unsafe:$application->motivation|newlineToBreak}</dd>
	</dl>
</section>
