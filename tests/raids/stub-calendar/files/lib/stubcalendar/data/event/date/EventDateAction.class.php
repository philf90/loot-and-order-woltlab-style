<?php

namespace calendar\data\event\date;

use calendar\data\event\date\participation\EventDateParticipationList;
use wcf\data\IDatabaseObjectAction;
use wcf\data\user\User;
use wcf\system\exception\PermissionDeniedException;
use wcf\system\exception\UserInputException;
use wcf\system\WCF;

/**
 * TEST-STUB: Speichern der Teilnahme über den Ajax-Proxy des Core wie im echten Kalender (Klasse und Aktion `save` mit
 * `decision`, `companions`, `username` auf der Testinstanz am 2026-12-14 an der abgefangenen Anfrage beobachtet).
 * Mit `username` für einen anderen Benutzer; nach dem Anmeldeschluss für niemanden (HTTP 403, Testinstanz 2026-12-26).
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
        $eventDate = new EventDate((int)\reset($this->objectIDs));
        if (!$eventDate->canParticipate() || ($this->getUsername() !== '' && !$eventDate->canAddParticipant())) {
            throw new PermissionDeniedException();
        }
        if ($this->getUsername() !== '' && !User::getUserByUsername($this->getUsername())->userID) {
            throw new UserInputException('username');
        }
        if (!\in_array($this->parameters['decision'] ?? '', ['yes', 'maybe', 'no'], true)) {
            throw new UserInputException('decision');
        }
    }

    public function executeAction()
    {
        $eventDateID = (int)\reset($this->objectIDs);
        $sql = "INSERT INTO             wcf1_stubcal_participation (eventDateID, userID, decision, participants, decisionTime)
                VALUES                  (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE decision = VALUES(decision), participants = VALUES(participants),
                                        decisionTime = VALUES(decisionTime)";
        WCF::getDB()->prepare($sql)->execute([
            $eventDateID,
            $this->getUsername() !== '' ? User::getUserByUsername($this->getUsername())->userID : WCF::getUser()->userID,
            (string)$this->parameters['decision'],
            1 + \max(0, (int)($this->parameters['companions'] ?? 0)),
            \TIME_NOW,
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

    private function getUsername(): string
    {
        return \trim((string)($this->parameters['username'] ?? ''));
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
