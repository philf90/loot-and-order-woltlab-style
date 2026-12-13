<?php

namespace wcf\system\lootandorder;

use wcf\data\lootandorder\character\Character;
use wcf\data\user\option\UserOption;
use wcf\data\user\User;
use wcf\data\user\UserAction;
use wcf\system\cache\builder\UserOptionCacheBuilder;
use wcf\system\WCF;

/**
 * Anbindung des Avatar-Vorschlags (AvatarSuggestion, O6, Roster 0.17.0) an den Core: Benutzeroptionen des
 * Avatar-Pakets finden, Vorschlag für „Meine Charaktere“ berechnen und speichern.
 *
 * Das Roster hängt nicht vom Avatar-Paket ab (A1). Ohne die beiden Benutzeroptionen (Paket nicht installiert, Option im
 * ACP deaktiviert oder für den Benutzer nicht bearbeitbar) gibt es keinen Vorschlag; ohne CharacterRules gilt jede
 * Kombination als erlaubt.
 *
 * @license MIT
 */
final class AvatarProfile
{
    private function __construct()
    {
    }

    /**
     * Beide Optionen, wenn vorhanden, aktiv und (mit `$forOwner`) vom Benutzer selbst bearbeitbar; sonst null.
     *
     * @return array{race: UserOption, class: UserOption}|null
     */
    public static function getOptions(bool $forOwner): ?array
    {
        $options = UserOptionCacheBuilder::getInstance()->getData([], 'options');
        $race = $options[AvatarSuggestion::RACE_OPTION] ?? null;
        $class = $options[AvatarSuggestion::CLASS_OPTION] ?? null;
        foreach ([$race, $class] as $option) {
            if (!($option instanceof UserOption) || $option->isDisabled) {
                return null;
            }
            if ($forOwner && !($option->editable & UserOption::EDITABILITY_OWNER)) {
                return null;
            }
        }

        return ['race' => $race, 'class' => $class];
    }

    /**
     * Prüfung des Avatar-Pakets (CharacterRules::isAllowed()), null ohne Avatar-Paket.
     *
     * @return callable(string, string): bool|null
     */
    public static function getRules(): ?callable
    {
        $className = 'wcf\system\lootandorder\CharacterRules';
        if (!\class_exists($className)) {
            return null;
        }

        return [$className, 'isAllowed'];
    }

    /**
     * Vorschlag für „Meine Charaktere“: Charakter und Zielwerte, nur wenn das Profil abweicht; sonst null.
     *
     * @param iterable<Character> $characters Charaktere des Benutzers (UserCharacterList)
     * @return array{character: Character, race: string, class: string}|null
     */
    public static function forUser(User $user, iterable $characters): ?array
    {
        if (!$user->userID || self::getOptions(true) === null) {
            return null;
        }

        $list = [];
        $rows = [];
        foreach ($characters as $character) {
            $list[] = $character;
            $rows[] = [
                'name' => $character->name,
                'level' => (int)$character->level,
                'isMain' => (bool)$character->isMain,
                'inGuild' => $character->isInGuild(),
            ];
        }
        $key = AvatarSuggestion::pickCharacter($rows);
        if ($key === null) {
            return null;
        }

        $character = $list[$key];
        $rules = self::getRules();
        $target = AvatarSuggestion::target(
            AvatarSuggestion::fromIDs((int)$character->raceID, (int)$character->classID, $rules),
            self::getCurrent($user),
            $rules
        );
        if ($target === null) {
            return null;
        }

        return ['character' => $character] + $target;
    }

    /**
     * Gespeicherte Werte des Benutzers („0“ = keine Angabe).
     *
     * @return array{race: string, class: string}
     */
    public static function getCurrent(User $user): array
    {
        return [
            'race' => (string)($user->getUserOption(AvatarSuggestion::RACE_OPTION) ?? AvatarSuggestion::NONE),
            'class' => (string)($user->getUserOption(AvatarSuggestion::CLASS_OPTION) ?? AvatarSuggestion::NONE),
        ];
    }

    /**
     * Speichert beide Felder (Knopf auf „Meine Charaktere“).
     *
     * @param array{race: string, class: string} $target
     */
    public static function save(User $user, array $target): void
    {
        $options = self::getOptions(true);
        if ($options === null) {
            return;
        }

        $action = new UserAction([$user], 'update', [
            'options' => [
                $options['race']->optionID => $target['race'],
                $options['class']->optionID => $target['class'],
            ],
        ]);
        $action->executeAction();
    }

    /**
     * Sprachvariable für die Anzeige eines Werts.
     */
    public static function getLabel(string $option, string $value): string
    {
        if ($value === AvatarSuggestion::NONE || $value === '') {
            return WCF::getLanguage()->get('wcf.global.noDeclaration');
        }

        return WCF::getLanguage()->get('wcf.user.option.' . $option . '.' . $value);
    }
}
