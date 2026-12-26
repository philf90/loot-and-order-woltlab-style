<?php

namespace wcf\system\event\listener;

use wcf\page\UserPage;
use wcf\system\gridView\user\LootAndOrderRosterGridView;
use wcf\system\lootandorder\CharacterSelection;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\lootandorder\GuildRosterSync;
use wcf\system\WCF;

/**
 * Stellt dem Benutzerprofil den Main-Charakter des Profilinhabers bereit (Ereignis assignVariables von UserPage);
 * die Box in der Profil-Sidebar (Template-Listener userSidebar/boxes) zeigt ihn an.
 * Nur mit der Berechtigung, das Gilden-Roster zu sehen, und nicht bei geschützten Profilen.
 *
 * @license MIT
 */
final class LootAndOrderUserPageMainCharacterListener implements IParameterizedEventListener
{
    /**
     * @param UserPage $eventObj
     */
    public function execute($eventObj, $className, $eventName, array &$parameters)
    {
        $character = null;
        if (
            $eventObj->user !== null
            && !$eventObj->user->isProtected()
            && WCF::getSession()->getPermission(LootAndOrderRosterGridView::PERMISSION)
        ) {
            $character = CharacterSelection::getMainCharacter((int)$eventObj->user->userID);
        }

        WCF::getTPL()->assign([
            'lootAndOrderMainCharacter' => $character,
            'lootAndOrderGuildSynced' => $character !== null && GuildRosterSync::hasSucceeded(),
            // Name als Link zur Armory nur, wenn der Betrachter sie sehen darf (ab 0.8.0)
            'lootAndOrderMainCharacterCanView' => $character !== null
                && CharacterArmory::canViewCurrentUser($character, (int)$eventObj->user->userID),
        ]);
    }
}
