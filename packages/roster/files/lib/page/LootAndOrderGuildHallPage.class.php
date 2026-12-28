<?php

namespace wcf\page;

use wcf\system\lootandorder\ArmoryImages;
use wcf\system\lootandorder\ArmoryView;
use wcf\system\lootandorder\GameData;
use wcf\system\lootandorder\QuestCompanions;
use wcf\system\WCF;

/**
 * „Gildenhalle“ (ab Roster 0.28.0, docs/roster-0.28.0-plan.md): interne Seite der Gilde. Erster Inhalt sind die
 * Quest-Gefährten (QuestCompanions); mit `onlyMine=1` nur Quests, die ein eigener Charakter offen hat.
 *
 * @license MIT
 */
class LootAndOrderGuildHallPage extends AbstractPage
{
    /** Eigenes Gruppenrecht, Vorgabe nur Administratoren (Entscheidung des Inhabers 2026-12-27, E2) */
    public const PERMISSION = 'user.lootandorder.canViewGuildHall';

    /** Sichtbare Gebiete je Abschnitt und Charaktere je Quest, der Rest hinter „Mehr anzeigen“ (ab 0.28.1) */
    private const MAX_AREAS = 5;

    private const MAX_CHARACTERS = 6;

    /**
     * @inheritDoc
     */
    public $neededPermissions = [self::PERMISSION];

    public bool $onlyMine = false;

    private array $companions;

    #[\Override]
    public function readParameters()
    {
        parent::readParameters();

        $this->onlyMine = !empty($_GET['onlyMine']) && WCF::getUser()->userID;
    }

    #[\Override]
    public function readData()
    {
        parent::readData();

        $this->companions = QuestCompanions::get((int)WCF::getUser()->userID, $this->onlyMine);
    }

    #[\Override]
    public function assignVariables()
    {
        parent::assignVariables();

        $iconTimes = ArmoryImages::getTimes(ArmoryImages::gameIconKeys(\array_keys(GameData::SPECIALIZATIONS), []));
        $classIconUrls = [];
        foreach (\array_keys(GameData::SPECIALIZATIONS) as $classID) {
            $classIconUrls[$classID] = ArmoryView::imageUrl("class-{$classID}", $iconTimes);
        }

        WCF::getTPL()->assign([
            'companions' => $this->companions,
            'classIconUrls' => $classIconUrls,
            'lastQuestUpdate' => QuestCompanions::getLastUpdate(),
            'maxAreas' => self::MAX_AREAS,
            'maxCharacters' => self::MAX_CHARACTERS,
            'maxLoginDays' => \intdiv(QuestCompanions::MAX_LOGIN_AGE, 86400),
            'onlyMine' => $this->onlyMine,
        ]);
    }
}
