<?php

namespace wcf\system\interaction\admin;

use wcf\data\lootandorder\raid\Raid;
use wcf\data\lootandorder\raid\RaidAction;
use wcf\system\interaction\AbstractInteractionProvider;
use wcf\system\interaction\DeleteInteraction;
use wcf\system\WCF;

/**
 * Aktionen an einer Raid-Vorlage in der ACP-Liste (Löschen über DeleteRaid).
 *
 * @license MIT
 */
final class LootAndOrderRaidInteractions extends AbstractInteractionProvider
{
    public function __construct()
    {
        if (!WCF::getSession()->getPermission(RaidAction::PERMISSION)) {
            return;
        }

        $this->addInteractions([
            new DeleteInteraction('lootandorder/raids/%s'),
        ]);
    }

    #[\Override]
    public function getObjectClassName(): string
    {
        return Raid::class;
    }
}
