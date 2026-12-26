<?php

namespace wcf\action;

use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use wcf\data\lootandorder\character\Character;
use wcf\data\lootandorder\raid\Raid;
use wcf\data\user\User;
use wcf\http\Helper;
use wcf\system\exception\IllegalLinkException;
use wcf\system\exception\PermissionDeniedException;
use wcf\system\form\builder\field\dependency\ValueFormFieldDependency;
use wcf\system\form\builder\field\SingleSelectionFormField;
use wcf\system\form\builder\Psr15DialogForm;
use wcf\system\lootandorder\GameData;
use wcf\system\lootandorder\raid\CalendarBridge;
use wcf\system\lootandorder\raid\LootAndOrderRaidHandler;
use wcf\system\lootandorder\raid\RaidStore;
use wcf\system\WCF;
use wcf\util\StringUtil;

/**
 * Dialog der Raidleitung (F6, ab 0.3.0): Anmeldung eines Mitglieds ändern (`userID`) oder ein Mitglied eintragen
 * (`userID` 0). Jederzeit möglich, auch nach dem Anmeldeschluss.
 *
 * Nötig als eigener Weg, weil der Kalender nach dem Anmeldeschluss niemanden mehr an die Teilnahme lässt, auch keine
 * Administratoren (Testinstanz 2026-12-26: HTTP 403). Gespeichert wird nur in der Raid-Anmeldung (`isOverride`,
 * RaidRoster::applyOverrides()); die Teilnehmerliste des Kalenders bleibt unverändert.
 *
 * Auch hier zählen nur Gildencharaktere ab der Mindeststufe (E20). Hat das Mitglied keinen, bleibt nur „nicht dabei“.
 *
 * @license MIT
 */
final class LootAndOrderRaidSignupEditAction implements RequestHandlerInterface
{
    #[\Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        if (!WCF::getUser()->userID) {
            throw new PermissionDeniedException();
        }
        $parameters = Helper::mapQueryParameters($request->getQueryParams(), LootAndOrderRaidSignupEditParameters::class);

        $handler = LootAndOrderRaidHandler::getInstance();
        $eventDate = $handler->getReadableRaidDate($parameters->id);
        $raid = $eventDate !== null ? $handler->getRaid($eventDate) : null;
        if ($raid === null) {
            throw new IllegalLinkException();
        }
        if (!CalendarBridge::canViewParticipationList($eventDate) || !$handler->canEditSignups($eventDate)) {
            throw new PermissionDeniedException();
        }

        $user = null;
        if ($parameters->userID > 0) {
            $user = new User($parameters->userID);
            if (!$user->userID) {
                throw new IllegalLinkException();
            }
        }
        $candidates = $handler->getCandidates($raid, $parameters->userID);
        if ($user === null && $candidates === []) {
            // Das Roster zeigt dann einen Hinweis statt des Knopfs; ein Dialog ohne Felder hülfe niemandem
            throw new IllegalLinkException();
        }
        $form = $this->getForm($raid, $parameters, $user, $candidates);

        if ($request->getMethod() === 'GET') {
            return $form->toResponse();
        } elseif ($request->getMethod() === 'POST') {
            $response = $form->validateRequest($request);
            if ($response !== null) {
                return $response;
            }
            $this->save($parameters, $candidates, $form->getData()['data']);

            return new JsonResponse([]);
        } else {
            throw new \LogicException('Unreachable');
        }
    }

    /**
     * @param array<int, Character> $candidates characterID => Charakter
     */
    private function getForm(Raid $raid, LootAndOrderRaidSignupEditParameters $parameters, ?User $user, array $candidates): Psr15DialogForm
    {
        $language = WCF::getLanguage();
        $form = new Psr15DialogForm(
            'lootAndOrderRaidEdit',
            $user !== null
                ? $language->getDynamicVariable('wcf.lootandorder.raid.edit.title', ['username' => $user->username])
                : $language->get('wcf.lootandorder.raid.edit.add')
        );

        $decisions = [];
        foreach ($candidates !== [] ? ['yes', 'maybe'] : [] as $decision) {
            $decisions[$decision] = $language->get('wcf.lootandorder.raid.edit.decision.' . $decision);
        }
        if ($user !== null) {
            $decisions['no'] = $language->get('wcf.lootandorder.raid.edit.decision.no');
        }
        $decision = SingleSelectionFormField::create('raidDecision')
            ->label('wcf.lootandorder.raid.edit.decision')
            ->description($candidates !== [] ? 'wcf.lootandorder.raid.edit.decision.description' : 'wcf.lootandorder.raid.edit.noCharacter', [
                'minLevel' => $raid->getMinLevel(),
            ])
            ->required()
            ->options($decisions, false, false);
        $decision->value(isset($decisions[$parameters->decision]) ? $parameters->decision : \array_key_first($decisions));
        $form->appendChild($decision);

        if ($candidates !== []) {
            $this->appendCharacterFields($form, $raid, $parameters, $user, $candidates);
        }
        $form->markRequiredFields(false);
        $form->build();

        return $form;
    }

    /**
     * Charakter und je Klasse ein Feld „Spezialisierung und Rolle“, das nur zu Charakteren dieser Klasse erscheint.
     *
     * @param array<int, Character> $candidates
     */
    private function appendCharacterFields(Psr15DialogForm $form, Raid $raid, LootAndOrderRaidSignupEditParameters $parameters, ?User $user, array $candidates): void
    {
        $language = WCF::getLanguage();
        $signup = $user !== null ? RaidStore::getSignup($parameters->id, $user->userID) : null;
        $selected = $candidates[$signup['characterID'] ?? 0] ?? null;
        $isSaved = $selected !== null;
        $selected ??= $candidates[\array_key_first($candidates)];

        $options = $classes = [];
        foreach ($candidates as $characterID => $character) {
            $label = "{$character->getTitle()} · {$character->level} · {$character->getClassName()}";
            if ($user === null) {
                $label .= " ({$character->ownerName})";
            }
            // Beschriftungen gibt das Formular unverändert als HTML aus (TSelectionFormField, 6.2.9)
            $options[$characterID] = StringUtil::encodeHTML($label);
            $classes[(int)$character->classID][] = $characterID;
        }
        $form->appendChild(
            SingleSelectionFormField::create('raidCharacter')
                ->label('wcf.lootandorder.raid.signup.character')
                ->description('wcf.lootandorder.raid.edit.character.description', ['minLevel' => $raid->getMinLevel()])
                ->required()
                ->options($options, false, false)
                ->value((int)$selected->characterID)
                ->addDependency(
                    ValueFormFieldDependency::create('decision')
                        ->fieldId('raidDecision')
                        ->values(['yes', 'maybe'])
                )
        );

        foreach ($classes as $classID => $characterIDs) {
            $selections = [];
            foreach ([...GameData::specializationIDs($classID), 0] as $specializationID) {
                $name = $language->get($specializationID > 0
                    ? 'wcf.lootandorder.specialization.' . $specializationID
                    : 'wcf.lootandorder.raid.edit.specialization.none');
                foreach (GameData::roles($classID, $specializationID ?: null) as $role) {
                    $selections["{$specializationID}:{$role}"] = StringUtil::encodeHTML(
                        "{$name} · " . $language->get('wcf.lootandorder.role.' . $role)
                    );
                }
            }
            $field = SingleSelectionFormField::create('raidSelection' . $classID)
                ->label('wcf.lootandorder.raid.edit.selection')
                ->required()
                ->options($selections, false, false)
                ->value((string)\array_key_first($selections))
                ->addDependency(
                    ValueFormFieldDependency::create('character')
                        ->fieldId('raidCharacter')
                        ->values($characterIDs)
                );
            if ((int)$selected->classID === $classID) {
                $current = $isSaved
                    ? (int)($signup['specializationID'] ?? 0) . ':' . $signup['role']
                    : (int)($selected->getSpecializationID() ?? 0) . ':' . (string)$selected->getRole();
                if (isset($selections[$current])) {
                    $field->value($current);
                }
            }
            $form->appendChild($field);
        }
    }

    /**
     * @param array<int, Character> $candidates
     * @param array<string, mixed> $data
     */
    private function save(LootAndOrderRaidSignupEditParameters $parameters, array $candidates, array $data): void
    {
        if ($data['raidDecision'] === 'no') {
            // Charakter und Rolle bleiben stehen: Vorbelegung, falls die Raidleitung das Mitglied wieder einträgt
            $signup = RaidStore::getSignup($parameters->id, $parameters->userID);
            RaidStore::saveSignup(
                $parameters->id,
                $parameters->userID,
                $signup['characterID'] ?? null,
                $signup['specializationID'] ?? null,
                $signup['role'] ?? '',
                'no',
                true
            );

            return;
        }

        $character = $candidates[(int)$data['raidCharacter']];
        [$specializationID, $role] = \explode(':', (string)$data['raidSelection' . (int)$character->classID]);
        RaidStore::saveSignup(
            $parameters->id,
            (int)$character->ownerID,
            (int)$character->characterID,
            (int)$specializationID ?: null,
            $role,
            $data['raidDecision'],
            true
        );
    }
}

/** @internal */
final class LootAndOrderRaidSignupEditParameters
{
    public function __construct(
        /** @var positive-int */
        public readonly int $id,
        /** @var non-negative-int */
        public readonly int $userID = 0,
        public readonly string $decision = 'yes',
    ) {
    }
}
