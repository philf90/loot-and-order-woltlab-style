<?php

namespace wcf\system\cronjob;

use wcf\data\cronjob\Cronjob;
use wcf\system\lootandorder\GuildMemberGroupSync;
use wcf\system\lootandorder\GuildRosterSync;

/**
 * Stündlicher Abgleich der Gildenzugehörigkeit mit dem Gilden-Roster der Blizzard-API (GuildRosterSync).
 * Ein Roster-Abruf je Lauf; Fehler der API landen im Status (ACP-Übersicht), nicht im Fehlerprotokoll. Seit 0.9.0 holt
 * ein erfolgreicher Lauf zusätzlich fehlende Klassen- und Volks-Symbole (Fehler dabei im Fehlerprotokoll). Seit 0.15.0
 * gleicht jeder Lauf danach die Gruppe für Gildenmitglieder ab (GuildMemberGroupSync), auch wenn der Roster-Abruf
 * scheitert oder abgeschaltet ist.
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
        GuildMemberGroupSync::runSafely();
    }
}
