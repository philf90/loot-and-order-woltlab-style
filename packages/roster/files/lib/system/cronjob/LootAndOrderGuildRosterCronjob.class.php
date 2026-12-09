<?php

namespace wcf\system\cronjob;

use wcf\data\cronjob\Cronjob;
use wcf\system\lootandorder\GuildRosterSync;

/**
 * Stündlicher Abgleich der Gildenzugehörigkeit mit dem Gilden-Roster der Blizzard-API (GuildRosterSync).
 * Ein Abruf je Lauf; Fehler der API landen im Status (ACP-Übersicht), nicht im Fehlerprotokoll.
 *
 * @license MIT
 */
final class LootAndOrderGuildRosterCronjob extends AbstractCronjob
{
    #[\Override]
    public function execute(Cronjob $cronjob)
    {
        parent::execute($cronjob);

        GuildRosterSync::run();
    }
}
