{* Rollen-Symbol (ab Roster 0.9.0, vom Inhaber erstellt). Parameter: role (GameData::ROLES), roleIconSize (px,
   Standard 20), roleIconAlt (Text für Bildschirmleser; leer = Schmuck, wenn die Rolle daneben als Text steht).
   Auch vom Bewerbungs-Paket eingebunden. *}
{if !$roleIconSize|isset}{assign var=roleIconSize value=20}{/if}
{if !$roleIconAlt|isset}{assign var=roleIconAlt value=''}{/if}
<img src="{$__wcf->getPath()}images/lootandorder/roles/{$role}-32.png" srcset="{$__wcf->getPath()}images/lootandorder/roles/{$role}-64.png 2x" width="{$roleIconSize}" height="{$roleIconSize}" alt="{$roleIconAlt}" class="lootAndOrderRoleIcon lootAndOrderRoleIcon--{$role}"{if $roleIconAlt !== ''} title="{$roleIconAlt}"{/if} loading="lazy">
