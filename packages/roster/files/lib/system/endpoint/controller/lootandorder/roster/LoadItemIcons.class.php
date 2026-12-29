<?php

namespace wcf\system\endpoint\controller\lootandorder\roster;

use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use wcf\data\lootandorder\item\ItemList;
use wcf\http\Helper;
use wcf\system\endpoint\IController;
use wcf\system\endpoint\PostRequest;
use wcf\system\exception\UserInputException;
use wcf\system\lootandorder\ItemDetails;

/**
 * Lädt fehlende Symbole der Treffer im Dialog „Gegenstand einfügen“ (ab Roster 0.32.0), gebündelt und begrenzt
 * (ItemDetails::prepareIcons()). Antwort: `icons`, Nummer => Adresse; was fehlt, bleibt ohne Symbol.
 *
 * @license MIT
 */
#[PostRequest('/lootandorder/roster/items/icons')]
final class LoadItemIcons implements IController
{
    #[\Override]
    public function __invoke(ServerRequestInterface $request, array $variables): ResponseInterface
    {
        $itemIDs = \array_values(\array_unique(Helper::mapApiParameters($request, LoadItemIconsParameters::class)->itemIDs));
        if ($itemIDs === [] || \count($itemIDs) > SearchItems::LIMIT) {
            throw new UserInputException('itemIDs');
        }
        ItemDetails::prepareIcons($itemIDs);

        $list = new ItemList();
        $list->setObjectIDs($itemIDs);
        $list->readObjects();
        $icons = [];
        foreach ($list->getObjects() as $item) {
            if (($url = $item->getIconUrl()) !== null) {
                $icons[$item->itemID] = $url;
            }
        }

        return new JsonResponse(['icons' => (object)$icons]);
    }
}

/** @internal */
final class LoadItemIconsParameters
{
    public function __construct(
        /** @var list<positive-int> */
        public readonly array $itemIDs,
    ) {
    }
}
