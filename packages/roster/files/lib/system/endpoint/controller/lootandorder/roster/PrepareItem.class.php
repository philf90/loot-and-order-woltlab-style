<?php

namespace wcf\system\endpoint\controller\lootandorder\roster;

use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use wcf\system\endpoint\IController;
use wcf\system\endpoint\PostRequest;
use wcf\system\lootandorder\ItemDetails;

/**
 * Holt Werte und Symbol eines im Editor ausgewählten Gegenstands, damit Vorschau und Beitrag sie sofort zeigen (ab Roster 0.32.0). Höchstens
 * zwei Abrufe bei Blizzard und einer beim Bildserver, begrenzt je Benutzer (ItemDetails::prepare()). Die Antwort ist immer leer: Was hier
 * fehlt, holt der Cronjob nach.
 *
 * @license MIT
 */
#[PostRequest('/lootandorder/roster/items/{id:[1-9]\d{0,8}}/prepare')]
final class PrepareItem implements IController
{
    #[\Override]
    public function __invoke(ServerRequestInterface $request, array $variables): ResponseInterface
    {
        ItemDetails::prepare((int)$variables['id']);

        return new JsonResponse([]);
    }
}
