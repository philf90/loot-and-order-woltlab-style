{* Rolle und Spezialisierung eines Charakters (ab Roster 0.9.0): Rollen-Symbol (Name als alt/title) und Name der
   Spezialisierung. Parameter: role (null = keine), roleLabel (Name der Rolle), specialization (leer = keine).
   Genutzt von „Meine Charaktere“, dem Gilden-Roster (LootAndOrderRosterGridView) und der Armory-Seite. *}
<span class="lootAndOrderRoleText">{if $role !== null}{include file='__lootAndOrderRoleIcon' roleIconAlt=$roleLabel}{/if}{if $specialization !== ''}<span>{$specialization}</span>{/if}</span>
