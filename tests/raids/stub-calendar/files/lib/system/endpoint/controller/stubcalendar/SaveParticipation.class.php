<?php

namespace wcf\system\endpoint\controller\stubcalendar;

use calendar\data\event\date\EventDate;
use calendar\data\event\date\participation\EventDateParticipationList;
use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use wcf\system\endpoint\IController;
use wcf\system\endpoint\PostRequest;
use wcf\system\exception\PermissionDeniedException;
use wcf\system\WCF;

/**
 * TEST-STUB: speichert die Teilnahme des aktuellen Benutzers und liefert die neue Teilnehmerliste.
 */
#[PostRequest('/stubcalendar/dates/{id:\d+}/save')]
final class SaveParticipation implements IController
{
    public function __invoke(ServerRequestInterface $request, array $variables): ResponseInterface
    {
        if (!WCF::getUser()->userID) {
            throw new PermissionDeniedException();
        }
        $body = $request->getParsedBody();
        $eventDateID = (int)$variables['id'];
        $sql = "INSERT INTO             wcf1_stubcal_participation (eventDateID, userID, decision, participants)
                VALUES                  (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE decision = VALUES(decision), participants = VALUES(participants)";
        WCF::getDB()->prepare($sql)->execute([
            $eventDateID,
            WCF::getUser()->userID,
            (string)($body['decision'] ?? ''),
            1 + \max(0, (int)($body['companions'] ?? 0)),
        ]);
        $list = new EventDateParticipationList($eventDateID);
        $list->readObjects();

        return new JsonResponse(['template' => WCF::getTPL()->render('wcf', 'eventDateParticipationList', [
            'eventDate' => new EventDate($eventDateID),
            'participantList' => $list,
        ])]);
    }
}
