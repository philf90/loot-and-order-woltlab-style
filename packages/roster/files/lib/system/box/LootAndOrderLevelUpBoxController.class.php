<?php

namespace wcf\system\box;

use wcf\data\lootandorder\character\Character;
use wcf\page\LootAndOrderRosterPage;
use wcf\system\gridView\user\LootAndOrderRosterGridView;
use wcf\system\lootandorder\ArmoryView;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\lootandorder\CharacterStore;
use wcf\system\lootandorder\GameData;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;

/**
 * Box „Aufstiege“ (ab Roster 0.10.0, docs/roster-0.10.0-plan.md L2): die letzten Aufstiege der Gildenmitglieder aus
 * den letzten 30 Tagen (CharacterStore::LEVEL_UP_AGE), neueste zuerst; Anzahl aus `<limit>` in box.xml (10; im ACP nicht einstellbar, das ginge nur
 * mit AbstractDatabaseObjectListBoxController).
 * Sichtbar wie das Roster mit dem Gruppenrecht `user.lootandorder.canViewRoster`; ohne Recht oder ohne Einträge hat die
 * Box keinen Inhalt und erscheint nicht.
 *
 * @license MIT
 */
class LootAndOrderLevelUpBoxController extends AbstractBoxController
{
    private const DEFAULT_LIMIT = 10;

    /**
     * @inheritDoc
     */
    protected static $supportedPositions = ['sidebarLeft', 'sidebarRight', 'contentTop', 'contentBottom'];

    #[\Override]
    public function getLink(): string
    {
        return WCF::getSession()->getPermission(LootAndOrderRosterGridView::PERMISSION)
            ? LinkHandler::getInstance()->getControllerLink(LootAndOrderRosterPage::class)
            : '';
    }

    #[\Override]
    public function hasLink()
    {
        return $this->getLink() !== '';
    }

    #[\Override]
    protected function loadContent()
    {
        if (!WCF::getSession()->getPermission(LootAndOrderRosterGridView::PERMISSION)) {
            return;
        }

        $limit = (int)($this->box->limit ?? 0);
        // c.* zuerst: die Charaktertabelle hat ebenfalls eine Spalte `time`, die sonst die Zeit des Aufstiegs überdeckt
        $sql = "SELECT      c.*, l.oldLevel, l.newLevel, l.time AS levelUpTime
                FROM        wcf1_lootandorder_character_level_up l
                INNER JOIN  wcf1_lootandorder_character c
                ON          c.characterID = l.characterID
                WHERE       c.region = ?
                        AND c.guildRank IS NOT NULL
                        AND l.time >= ?
                ORDER BY    l.time DESC, l.levelUpID DESC";
        $statement = WCF::getDB()->prepare($sql, $limit > 0 ? $limit : self::DEFAULT_LIMIT);
        $statement->execute([BlizzardApiClient::getRegion(), \TIME_NOW - CharacterStore::LEVEL_UP_AGE]);

        $levelUps = [];
        while ($row = $statement->fetchArray()) {
            $levelUps[] = [
                'character' => new Character(null, $row),
                'oldLevel' => (int)$row['oldLevel'],
                'newLevel' => (int)$row['newLevel'],
                'time' => (int)$row['levelUpTime'],
            ];
        }
        if ($levelUps === []) {
            return;
        }

        $iconTimes = CharacterArmory::getImageTimes(CharacterArmory::gameIconKeys(
            \array_keys(GameData::SPECIALIZATIONS),
            []
        ));
        foreach ($levelUps as &$levelUp) {
            $levelUp['classIconUrl'] = ArmoryView::imageUrl('class-' . $levelUp['character']->classID, $iconTimes);
        }
        unset($levelUp);

        $this->content = WCF::getTPL()->render('wcf', 'boxLootAndOrderLevelUps', [
            'box' => $this->box,
            'levelUps' => $levelUps,
        ]);
    }
}
