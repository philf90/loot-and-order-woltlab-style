{*
	Einbau-Baustein „Mit Battle.net anmelden“ (Roster 0.16.0, docs/battlenet-login-plan.md 4.1 Nr. 2). Jede Seite und
	jedes Paket mit Roster-Abhängigkeit kann ihn einbinden: {include file='__lootAndOrderBattleNetLoginButton'}
	Zeigt nichts für angemeldete Benutzer, bei ausgeschalteter Option oder ohne Client-Zugangsdaten, und ab 0.16.2 nichts
	während einer Registrierung über einen Drittanbieter (register.tpl zeigt die Knöpfe sonst auch dann; der Knopf ließ
	dort offen, ob Battle.net schon verbunden ist).
	Parameter: lootAndOrderBattleNetListItem=true setzt den Knopf in ein <li> (Liste thirdPartySsoButtons des Core).
*}
{if !$__wcf->user->userID && !($isExternalAuthentication|isset && $isExternalAuthentication) && LOOTANDORDER_BATTLENET_LOGIN && LOOTANDORDER_CLIENT_ID !== '' && LOOTANDORDER_CLIENT_SECRET !== ''}
	{if $lootAndOrderBattleNetListItem|isset && $lootAndOrderBattleNetListItem}<li id="lootAndOrderBattleNetAuth" class="thirdPartyLogin">{/if}
	<a
		href="{link controller='LootAndOrderBattleNetAuth'}{/link}"
		class="button thirdPartyLoginButton lootAndOrderBattleNetLoginButton"
		rel="nofollow"
	>{icon size=24 name='battle-net' type='brand'} <span>{lang}wcf.user.3rdparty.lootAndOrderBattleNet.login{/lang}</span></a>
	{if $lootAndOrderBattleNetListItem|isset && $lootAndOrderBattleNetListItem}</li>{/if}
{/if}
