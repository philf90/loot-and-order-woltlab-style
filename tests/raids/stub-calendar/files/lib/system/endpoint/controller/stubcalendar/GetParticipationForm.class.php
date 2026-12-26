<?php

namespace wcf\system\endpoint\controller\stubcalendar;

use calendar\data\event\date\EventDate;
use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use wcf\system\endpoint\GetRequest;
use wcf\system\endpoint\IController;
use wcf\system\exception\PermissionDeniedException;
use wcf\system\WCF;

/**
 * TEST-STUB: Teilnahme-Formular (Template eventDateParticipationForm).
 */
#[GetRequest('/stubcalendar/dates/{id:\d+}/form')]
final class GetParticipationForm implements IController
{
    public function __invoke(ServerRequestInterface $request, array $variables): ResponseInterface
    {
        $eventDate = new EventDate((int)$variables['id']);
        if (!$eventDate->canParticipate()) {
            throw new PermissionDeniedException();
        }

        return new JsonResponse(['template' => WCF::getTPL()->render('wcf', 'eventDateParticipationForm', [
            'eventDate' => $eventDate,
            'canParticipate' => true,
        ])]);
    }
}
