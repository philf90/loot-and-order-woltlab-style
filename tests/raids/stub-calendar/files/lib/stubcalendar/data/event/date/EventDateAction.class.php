<?php

namespace calendar\data\event\date;

use calendar\data\event\date\participation\EventDateParticipationList;
use wcf\data\IDatabaseObjectAction;
use wcf\system\exception\PermissionDeniedException;
use wcf\system\exception\UserInputException;
use wcf\system\WCF;

/**
 * TEST-STUB: Speichern der Teilnahme über den Ajax-Proxy des Core wie im echten Kalender (Klasse und Aktion `save` mit
 * `decision`, `companions`, `username` auf der Testinstanz am 2026-12-14 an der abgefangenen Anfrage beobachtet).
 * Speichert nur für den aktuellen Benutzer; `username` wird nicht ausgewertet.
 */
class EventDateAction implements IDatabaseObjectAction
{
    public function __construct(
        private array $objectIDs,
        private string $action,
        private array $parameters = [],
    ) {
    }

    public function validateAction()
    {
        if ($this->action !== 'save') {
            throw new UserInputException('actionName');
        }
        if (!WCF::getUser()->userID) {
            throw new PermissionDeniedException();
        }
        if (\count($this->objectIDs) !== 1 || (new EventDate((int)\reset($this->objectIDs)))->eventDateID === null) {
            throw new UserInputException('objectIDs');
        }
        if (!\in_array($this->parameters['decision'] ?? '', ['yes', 'maybe', 'no'], true)) {
            throw new UserInputException('decision');
        }
    }

    public function executeAction()
    {
        $eventDateID = (int)\reset($this->objectIDs);
        $sql = "INSERT INTO             wcf1_stubcal_participation (eventDateID, userID, decision, participants)
                VALUES                  (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE decision = VALUES(decision), participants = VALUES(participants)";
        WCF::getDB()->prepare($sql)->execute([
            $eventDateID,
            WCF::getUser()->userID,
            (string)$this->parameters['decision'],
            1 + \max(0, (int)($this->parameters['companions'] ?? 0)),
        ]);
        $list = new EventDateParticipationList($eventDateID);
        $list->readObjects();

        return [
            'actionName' => $this->action,
            'objectIDs' => $this->objectIDs,
            'returnValues' => ['template' => WCF::getTPL()->render('wcf', 'eventDateParticipationList', [
                'eventDate' => new EventDate($eventDateID),
                'participantList' => $list,
            ])],
        ];
    }

    public function getActionName()
    {
        return $this->action;
    }

    public function getObjectIDs()
    {
        return $this->objectIDs;
    }

    public function getParameters()
    {
        return $this->parameters;
    }

    public function getReturnValues()
    {
        return [];
    }
}
