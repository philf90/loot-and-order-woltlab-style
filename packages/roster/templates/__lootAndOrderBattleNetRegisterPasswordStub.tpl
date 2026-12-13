{* Ersatz für das fehlende Kennwortfeld bei der Registrierung mit Battle.net (Roster 0.16.0).
   register.tpl des Core 6.2.9 ruft Registration.setup() und PasswordStrength auch im Drittanbieter-Modus mit dem
   Kennwortfeld auf, das dort fehlt; das ergibt zwei Skriptfehler je Aufruf (auch bei Core-Anbietern). Dieses Feld hat
   nur die erwartete ID: kein Name, unsichtbar, in einem deaktivierten fieldset, daher wird nichts davon gesendet
   (auch nicht das versteckte Feld, das PasswordStrength daneben einfügt). Nur für den eigenen Anbieter. *}
{if $isExternalAuthentication|isset && $isExternalAuthentication && $__wcf->session->getVar('__3rdPartyProvider') === 'lootAndOrderBattleNet'}
	<fieldset class="lootAndOrderBattleNetPasswordStub" hidden disabled aria-hidden="true">
		<div class="inputAddon">
			<input type="password" id="{$randomFieldNames[password]}" autocomplete="off" tabindex="-1">
		</div>
	</fieldset>
{/if}
