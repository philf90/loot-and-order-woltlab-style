<?php

namespace wcf\data\lootandorder\raid;

use wcf\data\article\Article;
use wcf\data\DatabaseObject;
use wcf\data\ITitledObject;
use wcf\system\WCF;

/**
 * Raid-Vorlage (Tabelle wcf1_lootandorder_raid, E3): Name, Spielerzahl und Soll-Plätze je Rolle. Der Name ist eine
 * Sprachvariable `wcf.lootandorder.raid.title.raid<ID>` (mehrsprachig im ACP) oder ein einfacher Text.
 *
 * @property-read int $raidID
 * @property-read string $title
 * @property-read int $raidSize
 * @property-read int $tanks
 * @property-read int $healers
 * @property-read int $damage
 * @property-read int|null $articleID
 * @property-read int $showOrder
 * @property-read int $minLevel ab 0.2.0: Mindeststufe der Charaktere (E19)
 *
 * @license MIT
 */
class Raid extends DatabaseObject implements ITitledObject
{
    protected static $databaseTableName = 'lootandorder_raid';

    protected static $databaseTableIndexName = 'raidID';

    #[\Override]
    public function getTitle(): string
    {
        return WCF::getLanguage()->get($this->title);
    }

    /**
     * Soll-Plätze je Rolle (Schlüssel wie GameData::ROLES).
     *
     * @return array{tank: int, healer: int, damage: int}
     */
    public function getSlots(): array
    {
        return ['tank' => (int)$this->tanks, 'healer' => (int)$this->healers, 'damage' => (int)$this->damage];
    }

    /**
     * Mindeststufe der Charaktere für die Anmeldung (E19), mindestens 1.
     */
    public function getMinLevel(): int
    {
        return \max(1, (int)$this->minLevel);
    }

    /**
     * Kalender-Kategorien, die diese Vorlage nutzen (E2).
     *
     * @return list<int>
     */
    public function getCategoryIDs(): array
    {
        $sql = "SELECT    categoryID
                FROM      wcf1_lootandorder_raid_category
                WHERE     raidID = ?
                ORDER BY  categoryID";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$this->raidID]);

        return \array_map('intval', $statement->fetchList('categoryID'));
    }

    /**
     * Guide-Artikel (E10), nur wenn er existiert und der aktuelle Benutzer ihn lesen darf.
     */
    public function getReadableArticle(): ?Article
    {
        if (!$this->articleID) {
            return null;
        }
        $article = new Article($this->articleID);
        if (!$article->articleID || !$article->canRead()) {
            return null;
        }

        return $article;
    }
}
