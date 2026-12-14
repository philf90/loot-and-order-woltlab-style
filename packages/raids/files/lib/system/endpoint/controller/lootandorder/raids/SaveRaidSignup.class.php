<?php

namespace wcf\system\endpoint\controller\lootandorder\raids;

use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use wcf\data\lootandorder\character\UserCharacterList;
use wcf\http\Helper;
use wcf\system\endpoint\IController;
use wcf\system\endpoint\PostRequest;
use wcf\system\exception\IllegalLinkException;
use wcf\system\exception\PermissionDeniedException;
use wcf\system\exception\UserInputException;
use wcf\system\lootandorder\GameData;
use wcf\system\lootandorder\raid\CalendarBridge;
use wcf\system\lootandorder\raid\LootAndOrderRaidHandler;
use wcf\system\lootandorder\raid\RaidRoster;
use wcf\system\lootandorder\raid\RaidStore;
use wcf\system\WCF;

/**
 * Speichert die eigene Rolle zu einem Raid-Termin, nachdem der Kalender die Teilnahme gespeichert hat.
 *
 * Das Skript sendet die im Dialog gewählte Entscheidung mit (`decision`). Gespeichert wird nur, wenn der Kalender
 * dieselbe Entscheidung für den aktuellen Benutzer liefert (`getDecision()`); sonst `{"saved": false}` und das Skript
 * versucht es kurz darauf erneut (der Kalender speichert unabhängig von diesem Paket, docs/raids-plan.md §5).
 * „ja“/„vielleicht“ → Anmeldung speichern (Rolle Pflicht, E4; ab 0.2.0 auch ein eigener Gildencharakter ab der
 * Mindeststufe der Vorlage, E19/E20); sonst Anmeldung löschen. Die Teilnahme selbst speichert der Kalender: Wer das
 * Skript umgeht, steht danach im Roster unter „nicht berechtigt“.
 *
 * @license MIT
 */
#[PostRequest('/lootandorder/raids/dates/{id:\d+}/signup')]
final class SaveRaidSignup implements IController
{
    #[\Override]
    public function __invoke(ServerRequestInterface $request, array $variables): ResponseInterface
    {
        $userID = (int)WCF::getUser()->userID;
        if ($userID <= 0) {
            throw new PermissionDeniedException();
        }
        $eventDate = CalendarBridge::getEventDate((int)$variables['id']);
        if ($eventDate === null) {
            throw new IllegalLinkException();
        }
        $raid = LootAndOrderRaidHandler::getInstance()->getRaid($eventDate);
        if ($raid === null) {
            throw new IllegalLinkException();
        }

        $parameters = Helper::mapApiParameters($request, SaveRaidSignupParameters::class);
        $eventDateID = CalendarBridge::getEventDateID($eventDate);
        $decision = CalendarBridge::getDecision($eventDate);
        if ($decision !== $parameters->decision) {
            return new JsonResponse(['saved' => false]);
        }

        if ($decision !== 'yes' && $decision !== 'maybe') {
            RaidStore::deleteSignup($eventDateID, $userID);

            return new JsonResponse(['saved' => true]);
        }

        if (!GameData::isRole($parameters->role)) {
            throw new UserInputException('role');
        }
        // E20 (ab 0.2.0): Charakter Pflicht; nur eigener Gildencharakter ab der Mindeststufe der Vorlage
        if ($parameters->characterID <= 0) {
            throw new UserInputException('characterID');
        }
        // ganze Liste lesen: mit setObjectIDs() fiele die Bedingung auf den Benutzer weg (DatabaseObjectList, 6.2.9)
        $characters = new UserCharacterList($userID);
        $characters->readObjects();
        $character = $characters->getObjects()[$parameters->characterID] ?? null;
        if ($character === null) {
            throw new UserInputException('characterID');
        }
        if (!RaidRoster::isEligibleCharacter(
            (int)$character->level,
            $character->guildRank !== null ? (int)$character->guildRank : null,
            $raid->getMinLevel()
        )) {
            throw new UserInputException('characterID', 'ineligible');
        }
        $selection = GameData::normalize(
            (int)$character->classID,
            $parameters->specializationID > 0 ? $parameters->specializationID : null,
            $parameters->role
        );
        if ($selection === null) {
            throw new UserInputException('role', 'invalid');
        }

        RaidStore::saveSignup(
            $eventDateID,
            $userID,
            $parameters->characterID,
            $selection['specializationID'],
            $parameters->role,
            $decision
        );

        return new JsonResponse(['saved' => true]);
    }
}

/** @internal */
final class SaveRaidSignupParameters
{
    public function __construct(
        public readonly string $decision,
        public readonly string $role,
        /** @var non-negative-int */
        public readonly int $characterID,
        /** @var non-negative-int */
        public readonly int $specializationID,
    ) {
    }
}
