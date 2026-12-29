<?php

namespace wcf\system\endpoint\controller\lootandorder\roster;

use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use wcf\data\lootandorder\quest\Quest;
use wcf\data\lootandorder\quest\QuestList;
use wcf\http\Helper;
use wcf\system\endpoint\GetRequest;
use wcf\system\endpoint\IController;
use wcf\system\exception\UserInputException;
use wcf\system\lootandorder\QuestDirectory;

/**
 * Sucht Quests aus WoW Forever für den Knopf im Editor (ab Roster 0.33.0). Fragt nur das eigene Verzeichnis ab, nie Blizzard. Für alle offen,
 * die schreiben dürfen, auch Gäste: Es sind Spieldaten, die auch in jedem Beitrag stehen dürfen.
 *
 * `needsDetails`: Eine andere Quest heißt genauso und liegt im selben Gebiet, die Belohnung ist aber noch nicht geladen; der Dialog holt sie
 * dann über LoadQuestDetails. `isReady` ist false, solange das Verzeichnis nach der Installation noch leer ist.
 *
 * @license MIT
 */
#[GetRequest('/lootandorder/roster/quests')]
final class SearchQuests implements IController
{
    private const MIN_LENGTH = 2;

    private const MAX_LENGTH = 100;

    public const LIMIT = 20;

    #[\Override]
    public function __invoke(ServerRequestInterface $request, array $variables): ResponseInterface
    {
        $query = \trim(Helper::mapApiParameters($request, SearchQuestsParameters::class)->query);
        if (\mb_strlen($query) < self::MIN_LENGTH || \mb_strlen($query) > self::MAX_LENGTH) {
            throw new UserInputException('query', 'length');
        }

        $questIDs = QuestDirectory::search($query, self::LIMIT + 1);
        $quests = $ambiguous = [];
        if ($questIDs !== []) {
            $list = new QuestList();
            $shownIDs = \array_slice($questIDs, 0, self::LIMIT);
            $list->setObjectIDs($shownIDs);
            $list->readObjects();
            $quests = \array_map(static fn (int $questID) => $list->getObjects()[$questID], $shownIDs);
            $ambiguous = QuestDirectory::getAmbiguous($shownIDs);
        }

        return new JsonResponse([
            'quests' => \array_map(static fn (Quest $quest) => [
                'questID' => $quest->questID,
                'name' => $quest->name,
                'summary' => $quest->getSummary(),
                'needsDetails' => $quest->details === null && \in_array($quest->questID, $ambiguous, true),
            ], $quests),
            'hasMore' => \count($questIDs) > self::LIMIT,
            'isReady' => $quests !== [] || (new QuestList())->countObjects() > 0,
        ]);
    }
}

/** @internal */
final class SearchQuestsParameters
{
    public function __construct(
        public readonly string $query,
    ) {
    }
}
