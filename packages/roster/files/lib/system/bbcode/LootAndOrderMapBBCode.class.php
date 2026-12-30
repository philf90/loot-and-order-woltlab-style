<?php

namespace wcf\system\bbcode;

use wcf\data\lootandorder\quest\Quest;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\lootandorder\PlaceMap;
use wcf\system\lootandorder\QuestMaps;
use wcf\system\lootandorder\QuestPlaces;
use wcf\system\lootandorder\QuestPlaceSource;
use wcf\system\request\RequestHandler;
use wcf\system\WCF;

/**
 * BBCode `[karte=1442,'40.6/52.4 Lager; 50.9/52.3 Einstieg Bergpfad']…[/karte]` (ab Roster 0.37.0, docs/roster-0.37.0-plan.md): Karte einer Zone
 * mit Punkten. Der Inhalt erscheint statt der Karte, wenn der Leser keine Karten sehen darf, die Zone keine hat oder die Angaben nicht
 * passen, dazu in E-Mails, Feeds und im ACP.
 *
 * @license MIT
 */
final class LootAndOrderMapBBCode extends AbstractBBCode
{
    #[\Override]
    public function getParsedTag(array $openingTag, $content, array $closingTag, BBCodeParser $parser): string
    {
        $mapID = (int)($openingTag['attributes'][0] ?? 0);
        $spots = PlaceMap::parse((string)($openingTag['attributes'][1] ?? ''));
        if ($spots === [] || $parser->getOutputType() !== 'text/html' || RequestHandler::getInstance()->isACPRequest()) {
            // bereits HTML
            return $content;
        }
        $url = QuestMaps::getVisibleUrls()[$mapID] ?? null;
        $zone = QuestPlaces::getMapNames(CharacterArmory::getLocale())[$mapID] ?? null;
        if ($url === null || $zone === null) {
            return $content;
        }

        return \trim(WCF::getTPL()->render('wcf', '__lootAndOrderPlaceMap', [
            'placeMapSourceName' => QuestPlaceSource::NAME,
            'placeMapSpots' => \array_map(static fn (array $spot) => $spot + [
                'label' => Quest::getPointLabel('', [$spot['x'], $spot['y']]),
                'url' => QuestMaps::getSourceUrl($mapID, [$spot['x'], $spot['y']], $spot['name']),
            ], $spots),
            'placeMapUrl' => $url,
            'placeMapZone' => $zone,
        ]));
    }
}
