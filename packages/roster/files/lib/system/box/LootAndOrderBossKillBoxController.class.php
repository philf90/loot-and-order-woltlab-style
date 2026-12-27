<?php

namespace wcf\system\box;

use wcf\data\lootandorder\character\Character;
use wcf\page\LootAndOrderGuildHallPage;
use wcf\system\lootandorder\ActivityData;
use wcf\system\lootandorder\ArmoryImages;
use wcf\system\lootandorder\ArmoryView;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\GameData;
use wcf\system\WCF;

/**
 * Box „Dungeon-Siege“ (ab Roster 0.28.0, docs/roster-0.28.0-plan.md E6): die jüngsten Siege der Gildenmitglieder über
 * Endgegner (CharacterActivity), neueste zuerst; Anzahl aus `<limit>` in box.xml. Nur mit dem Recht der Gildenhalle.
 *
 * Blizzards Zeitpunkt taugt nur als Tag: Siege in zwei verschiedenen Dungeons tragen dieselbe Sekunde (geprüft 2026-12-27).
 *
 * @license MIT
 */
class LootAndOrderBossKillBoxController extends AbstractBoxController
{
    private const DEFAULT_LIMIT = 10;

    /**
     * @inheritDoc
     */
    protected static $supportedPositions = ['sidebarLeft', 'sidebarRight', 'contentTop', 'contentBottom'];

    #[\Override]
    protected function loadContent()
    {
        if (!WCF::getSession()->getPermission(LootAndOrderGuildHallPage::PERMISSION)) {
            return;
        }

        $limit = (int)($this->box->limit ?? 0);
        // eigene Aliase: Die Charaktertabelle hat ebenfalls Spalten `name` und `time`
        $sql = "SELECT      c.*, k.name AS killName, k.quantity, k.time AS killTime
                FROM        wcf1_lootandorder_character_boss_kill k
                INNER JOIN  wcf1_lootandorder_character c
                ON          c.characterID = k.characterID
                WHERE       c.region = ?
                        AND c.guildRank IS NOT NULL
                ORDER BY    k.time DESC, k.bossKillID DESC";
        $statement = WCF::getDB()->prepare($sql, $limit > 0 ? $limit : self::DEFAULT_LIMIT);
        $statement->execute([BlizzardApiClient::getRegion()]);

        $kills = [];
        while ($row = $statement->fetchArray()) {
            $kills[] = [
                'character' => new Character(null, $row),
                'name' => $row['killName'],
                'parts' => ActivityData::splitBossKillName($row['killName']),
                'quantity' => (int)$row['quantity'],
                'time' => (int)$row['killTime'],
            ];
        }
        if ($kills === []) {
            return;
        }

        $iconTimes = ArmoryImages::getTimes(ArmoryImages::gameIconKeys(\array_keys(GameData::SPECIALIZATIONS), []));
        foreach ($kills as &$kill) {
            $kill['classIconUrl'] = ArmoryView::imageUrl('class-' . $kill['character']->classID, $iconTimes);
        }
        unset($kill);

        $this->content = WCF::getTPL()->render('wcf', 'boxLootAndOrderBossKills', [
            'box' => $this->box,
            'bossKills' => $kills,
        ]);
    }
}
