{* Rolle und Spezialisierung eines Charakters (ab Roster 0.9.0): Rollen-Symbol (Name als alt/title) und Name der
   Spezialisierung. Parameter: role (null = keine), roleLabel (Name der Rolle), specialization (leer = keine),
   ab 0.20.0 specializationIconUrl (optional; null bzw. nicht gesetzt = kein Symbol): offizielles Symbol der
   Spezialisierung vor dem Namen, Schmuck wie die Klassen-Symbole (__lootAndOrderGameIcons, alt leer). Ohne
   gespeichertes Symbol bleibt hier kein Platzhalter, die Rolle steht schon davor.
   Genutzt von „Meine Charaktere“, dem Gilden-Roster (LootAndOrderRosterGridView) und der Armory-Seite. *}
{if !$specializationIconUrl|isset}{assign var=specializationIconUrl value=null}{/if}
<span class="lootAndOrderRoleText">{if $role !== null}{include file='__lootAndOrderRoleIcon' roleIconAlt=$roleLabel}{/if}{if $specialization !== ''}{if $specializationIconUrl !== null}{include file='__lootAndOrderGameIcons' gameIconUrl=$specializationIconUrl gameIconTitle=$specialization}{/if}<span>{$specialization}</span>{/if}</span>
