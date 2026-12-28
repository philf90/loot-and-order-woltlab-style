<?php

namespace wcf\system\endpoint\controller\lootandorder\roster;

use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use wcf\data\lootandorder\item\Item;
use wcf\data\lootandorder\item\ItemList;
use wcf\http\Helper;
use wcf\system\endpoint\GetRequest;
use wcf\system\endpoint\IController;
use wcf\system\exception\UserInputException;
use wcf\system\lootandorder\ItemDirectory;

/**
 * Sucht Gegenstände für den Knopf im Editor (ab Roster 0.32.0). Fragt nur das eigene Verzeichnis ab, nie Blizzard. Für alle offen, die
 * schreiben dürfen, auch Gäste: Es sind Spieldaten, die auch in jedem Beitrag stehen dürfen.
 *
 * `isReady` ist false, solange das Verzeichnis nach der Installation noch leer ist.
 *
 * @license MIT
 */
#[GetRequest('/lootandorder/roster/items')]
final class SearchItems implements IController
{
    private const MIN_LENGTH = 2;

    private const MAX_LENGTH = 100;

    public const LIMIT = 20;

    #[\Override]
    public function __invoke(ServerRequestInterface $request, array $variables): ResponseInterface
    {
        $query = \trim(Helper::mapApiParameters($request, SearchItemsParameters::class)->query);
        if (\mb_strlen($query) < self::MIN_LENGTH || \mb_strlen($query) > self::MAX_LENGTH) {
            throw new UserInputException('query', 'length');
        }

        $itemIDs = ItemDirectory::search($query, self::LIMIT + 1);
        $items = [];
        if ($itemIDs !== []) {
            $list = new ItemList();
            $shownIDs = \array_slice($itemIDs, 0, self::LIMIT);
            $list->setObjectIDs($shownIDs);
            $list->readObjects();
            $items = \array_map(static fn (int $itemID) => $list->getObjects()[$itemID], $shownIDs);
        }

        return new JsonResponse([
            'items' => \array_map(static fn (Item $item) => [
                'itemID' => $item->itemID,
                'name' => $item->name,
                'quality' => $item->getQuality(),
                'qualityName' => $item->getQualityName(),
                'iconUrl' => $item->getIconUrl(),
            ], $items),
            'hasMore' => \count($itemIDs) > self::LIMIT,
            'isReady' => $items !== [] || (new ItemList())->countObjects() > 0,
        ]);
    }
}

/** @internal */
final class SearchItemsParameters
{
    public function __construct(
        public readonly string $query,
    ) {
    }
}
