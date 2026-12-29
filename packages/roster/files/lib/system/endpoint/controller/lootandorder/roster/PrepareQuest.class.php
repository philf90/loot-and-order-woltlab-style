<?php

namespace wcf\system\endpoint\controller\lootandorder\roster;

use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use wcf\system\endpoint\IController;
use wcf\system\endpoint\PostRequest;
use wcf\system\lootandorder\QuestDetails;

/**
 * Holt Angaben und Symbole der Belohnungen einer im Editor ausgewählten Quest, damit Vorschau und Beitrag sie sofort zeigen (ab Roster 0.33.0),
 * begrenzt je Benutzer (QuestDetails::prepare()). Die Antwort ist immer leer: Was hier fehlt, holt der Cronjob nach.
 *
 * @license MIT
 */
#[PostRequest('/lootandorder/roster/quests/{id:[1-9]\d{0,8}}/prepare')]
final class PrepareQuest implements IController
{
    #[\Override]
    public function __invoke(ServerRequestInterface $request, array $variables): ResponseInterface
    {
        QuestDetails::prepare((int)$variables['id']);

        return new JsonResponse([]);
    }
}
