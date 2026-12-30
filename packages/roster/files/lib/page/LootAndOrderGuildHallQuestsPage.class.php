<?php

namespace wcf\page;

use wcf\data\lootandorder\quest\Quest;
use wcf\data\lootandorder\quest\QuestList;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\lootandorder\QuestCompanionMap;
use wcf\system\lootandorder\QuestCompanions;
use wcf\system\lootandorder\QuestMaps;
use wcf\system\lootandorder\QuestPlaces;
use wcf\system\lootandorder\QuestPlaceSource;
use wcf\system\WCF;

/**
 * Reiter „Quest-Gefährten“ der Gildenhalle (QuestCompanions; in Roster 0.28.x die ganze Gildenhalle, docs/roster-0.28.0-plan.md).
 * Mit `onlyMine=1` nur Quests, die ein eigener Charakter offen hat. Ab 0.37.0 oben die Karte der Gefährten (QuestCompanionMap), wenn der
 * Benutzer Karten sehen darf.
 *
 * @license MIT
 */
class LootAndOrderGuildHallQuestsPage extends AbstractLootAndOrderGuildHallPage
{
    /** Sichtbare Gebiete je Abschnitt und Charaktere je Quest, der Rest hinter „Mehr anzeigen“ (ab 0.28.1) */
    private const MAX_AREAS = 5;

    private const MAX_CHARACTERS = 6;

    /** Sichtbare Zonen zur Auswahl über der Karte (ab 0.37.0) */
    private const MAX_ZONES = 5;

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

        $questLinks = $this->getQuestLinks();
        WCF::getTPL()->assign([
            'companionMap' => $this->getCompanionMap($questLinks),
            'companions' => $this->companions,
            'lastQuestUpdate' => QuestCompanions::getLastUpdate(),
            'mapSource' => ['name' => QuestPlaceSource::NAME, 'url' => QuestPlaceSource::URL],
            'maxAreas' => self::MAX_AREAS,
            'maxCharacters' => self::MAX_CHARACTERS,
            'maxLoginDays' => \intdiv(QuestCompanions::MAX_LOGIN_AGE, 86400),
            'maxZones' => self::MAX_ZONES,
            'onlyMine' => $this->onlyMine,
            'questLinks' => $questLinks,
        ]);
    }

    /**
     * Karte der Gefährten (ab 0.37.0): je Zone Name, Bild, Markierungen und die Quests mit Charakteren und Zielorten als Text.
     *
     * @param array<int, Quest> $questLinks
     * @return list<array<string, mixed>> leer ohne Karten oder Orte
     */
    private function getCompanionMap(array $questLinks): array
    {
        $urls = QuestMaps::getVisibleUrls();
        if ($urls === []) {
            return [];
        }
        $names = QuestPlaces::getMapNames(CharacterArmory::getLocale());
        $input = $rows = [];
        foreach (['dungeons', 'shared', 'wanted'] as $list) {
            foreach ($this->companions[$list] as $area) {
                foreach ($area['quests'] as $row) {
                    $quest = $questLinks[$row['questID']] ?? null;
                    if ($quest === null) {
                        continue;
                    }
                    $goals = $quest->getGoals();
                    $input[] = [
                        'questID' => $quest->questID,
                        'isShared' => $list !== 'wanted',
                        'factions' => \array_values(\array_unique(\array_map(static fn (array $entry) => \strtolower((string)$entry['character']->faction), $row['characters']))),
                        'places' => $quest->getMapPlaces(),
                        'goals' => $goals,
                    ];
                    $rows[$quest->questID] = [
                        'quest' => $quest,
                        'typeName' => $row['typeName'],
                        'characters' => \array_column($row['characters'], 'character'),
                        'goals' => \implode(' · ', \array_map(static fn (array $goal) => Quest::getPointLabel($names[$goal['map']] ?? '', QuestCompanionMap::getCenter($goal['points'])), $goals)),
                    ];
                }
            }
        }

        return \array_map(static fn (array $zone) => [
            'name' => $names[$zone['map']] ?? '',
            'url' => $urls[$zone['map']],
            'kinds' => \array_values(\array_intersect(['goal', 'end', 'start'], \array_column($zone['pins'], 'kind'))),
            'quests' => \array_map(static fn (array $entry) => $entry + $rows[$entry['questID']], $zone['quests']),
        ] + $zone, QuestCompanionMap::build($input, $urls));
    }

    /**
     * Quests dieser Seite aus dem Verzeichnis, für die Tooltips (ab 0.33.0).
     *
     * @return array<int, Quest>
     */
    private function getQuestLinks(): array
    {
        $questIDs = [];
        foreach (['dungeons', 'shared', 'wanted'] as $list) {
            foreach ($this->companions[$list] as $area) {
                \array_push($questIDs, ...\array_column($area['quests'], 'questID'));
            }
        }
        if ($questIDs === []) {
            return [];
        }
        $quests = new QuestList();
        $quests->setObjectIDs($questIDs);
        $quests->readObjects();

        return $quests->getObjects();
    }
}
