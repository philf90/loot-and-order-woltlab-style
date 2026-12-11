<?php

namespace wcf\page;

use wcf\system\gridView\user\LootAndOrderProfessionGridView;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\WCF;

/**
 * Berufe-Verzeichnis (Grid View, ab Roster 0.10.0): Berufe aller Gildenmitglieder laut letztem Gildenabgleich, aus dem
 * Armory-Abruf (docs/roster-0.10.0-plan.md, B1).
 *
 * @license MIT
 * @extends AbstractGridViewPage<LootAndOrderProfessionGridView>
 */
class LootAndOrderProfessionListPage extends AbstractGridViewPage
{
    /**
     * @inheritDoc
     */
    public $neededPermissions = [LootAndOrderProfessionGridView::PERMISSION];

    #[\Override]
    protected function createGridView(): LootAndOrderProfessionGridView
    {
        return new LootAndOrderProfessionGridView();
    }

    #[\Override]
    public function assignVariables()
    {
        parent::assignVariables();

        // Stand der Daten: jüngster Armory-Abruf eines Gildenmitglieds mit Berufen (0: noch keine Berufsdaten, z. B.
        // direkt nach dem Update auf 0.10.0, bis der Armory-Cronjob gelaufen ist)
        $sql = "SELECT      MAX(p.time)
                FROM        wcf1_lootandorder_character_profession p
                INNER JOIN  wcf1_lootandorder_character c
                ON          c.characterID = p.characterID
                WHERE       c.region = ?
                        AND c.guildRank IS NOT NULL";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([BlizzardApiClient::getRegion()]);

        WCF::getTPL()->assign([
            'lastProfessionUpdate' => (int)$statement->fetchSingleColumn(),
        ]);
    }
}
