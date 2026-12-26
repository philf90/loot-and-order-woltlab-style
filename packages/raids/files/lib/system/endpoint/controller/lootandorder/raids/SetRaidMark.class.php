<?php

namespace wcf\system\endpoint\controller\lootandorder\raids;

use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use wcf\http\Helper;
use wcf\system\endpoint\IController;
use wcf\system\endpoint\PostRequest;
use wcf\system\exception\IllegalLinkException;
use wcf\system\exception\PermissionDeniedException;
use wcf\system\exception\UserInputException;
use wcf\system\lootandorder\raid\CalendarBridge;
use wcf\system\lootandorder\raid\LootAndOrderRaidHandler;
use wcf\system\lootandorder\raid\RaidRoster;
use wcf\system\lootandorder\raid\RaidStore;
use wcf\system\WCF;

/**
 * Setzt Raidleiter (`mark: leader`, `userID: 0` entfernt ihn) oder Tank-Kennzeichen (`main`, `off`, `none`) je
 * Termin-Datum (E13–E17). Recht: Bearbeitungsrecht des Termins oder Gruppenrecht „Kann Raid-Roster verwalten“; Tank-
 * Kennzeichen zusätzlich der Raidleiter des Termin-Datums. Immer nur, wenn der Benutzer die Teilnehmerliste sieht.
 *
 * @license MIT
 */
#[PostRequest('/lootandorder/raids/dates/{id:\d+}/marks')]
final class SetRaidMark implements IController
{
    #[\Override]
    public function __invoke(ServerRequestInterface $request, array $variables): ResponseInterface
    {
        $userID = (int)WCF::getUser()->userID;
        if ($userID <= 0) {
            throw new PermissionDeniedException();
        }
        // K17: ohne Leserecht dieselbe Antwort wie für ein Termin-Datum, das es nicht gibt
        $handler = LootAndOrderRaidHandler::getInstance();
        $eventDate = $handler->getReadableRaidDate((int)$variables['id']);
        $raid = $eventDate !== null ? $handler->getRaid($eventDate) : null;
        if ($raid === null) {
            throw new IllegalLinkException();
        }
        if (!CalendarBridge::canViewParticipationList($eventDate)) {
            throw new PermissionDeniedException();
        }

        $parameters = Helper::mapApiParameters($request, SetRaidMarkParameters::class);
        $eventDateID = CalendarBridge::getEventDateID($eventDate);
        $canManage = CalendarBridge::canEditEvent($eventDate)
            || (bool)WCF::getSession()->getPermission(LootAndOrderRaidHandler::PERMISSION_MANAGE);
        $isLeader = RaidStore::getLeaderUserID($eventDateID) === $userID;
        $target = $parameters->userID > 0 ? RaidStore::getSignup($eventDateID, $parameters->userID) : null;

        $error = RaidRoster::checkMark($parameters->mark, $parameters->userID, $target, $canManage, $isLeader);
        if ($error === 'permission') {
            throw new PermissionDeniedException();
        }
        if ($error !== null) {
            throw new UserInputException('mark', $error);
        }
        // E20 (ab 0.2.0): Kennzeichen nur für Zusagen mit berechtigtem Charakter (wie die Menüs im Roster)
        if ($parameters->userID > 0 && $parameters->mark !== 'none'
            && !$handler->isEligibleSignup($parameters->userID, $target, $raid)) {
            throw new UserInputException('mark', 'ineligible');
        }

        if ($parameters->mark === 'leader') {
            RaidStore::setLeader($eventDateID, $parameters->userID > 0 ? $parameters->userID : null, $userID);
        } elseif (!RaidStore::setTankMark($eventDateID, $parameters->userID, $parameters->mark === 'none' ? '' : $parameters->mark)) {
            throw new UserInputException('mark', 'notTank');
        }

        return new JsonResponse([]);
    }
}

/** @internal */
final class SetRaidMarkParameters
{
    public function __construct(
        /** @var non-empty-string */
        public readonly string $mark,
        /** @var non-negative-int */
        public readonly int $userID,
    ) {
    }
}
