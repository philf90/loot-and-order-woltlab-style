{* Klassen-, Volks- oder (ab 0.25.0) Berufs-Symbol vor einem Text (ab Roster 0.9.0), 20 px. Parameter: gameIconUrl (null = kein Symbol bekannt,
   z. B. Nachtelf und Himmelsgeborene), gameIconTitle (Name). Schmuck (alt leer), der Name steht daneben als Text; ohne
   Symbol bleibt ein Platzhalter gleicher Breite, damit die Texte bündig sind. *}
{if $gameIconUrl !== null}<img src="{$gameIconUrl}" width="20" height="20" alt="" title="{$gameIconTitle}" class="lootAndOrderGameIcon" loading="lazy">{else}<span class="lootAndOrderGameIcon lootAndOrderGameIcon--none" aria-hidden="true"></span>{/if}
