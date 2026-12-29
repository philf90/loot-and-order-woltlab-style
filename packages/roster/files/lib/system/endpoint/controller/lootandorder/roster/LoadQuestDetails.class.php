<?php

namespace wcf\system\endpoint\controller\lootandorder\roster;

use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use wcf\data\lootandorder\quest\QuestList;
use wcf\http\Helper;
use wcf\system\endpoint\IController;
use wcf\system\endpoint\PostRequest;
use wcf\system\exception\UserInputException;
use wcf\system\lootandorder\QuestDetails;

/**
 * Lädt die Belohnungen gleichnamiger Treffer im Dialog „Quest einfügen“ (ab Roster 0.33.0), gebündelt und begrenzt (QuestDetails::load()).
 * Antwort: `summaries`, Nummer => Zeile unter dem Namen; was fehlt, bleibt ohne Belohnung.
 *
 * @license MIT
 */
#[PostRequest('/lootandorder/roster/quests/details')]
final class LoadQuestDetails implements IController
{
    #[\Override]
    public function __invoke(ServerRequestInterface $request, array $variables): ResponseInterface
    {
        $questIDs = \array_values(\array_unique(Helper::mapApiParameters($request, LoadQuestDetailsParameters::class)->questIDs));
        if ($questIDs === [] || \count($questIDs) > SearchQuests::LIMIT) {
            throw new UserInputException('questIDs');
        }
        QuestDetails::load($questIDs);

        $list = new QuestList();
        $list->setObjectIDs($questIDs);
        $list->readObjects();
        $summaries = [];
        foreach ($list->getObjects() as $quest) {
            if ($quest->details !== null) {
                $summaries[$quest->questID] = $quest->getSummary();
            }
        }

        return new JsonResponse(['summaries' => (object)$summaries]);
    }
}

/** @internal */
final class LoadQuestDetailsParameters
{
    public function __construct(
        /** @var list<positive-int> */
        public readonly array $questIDs,
    ) {
    }
}
