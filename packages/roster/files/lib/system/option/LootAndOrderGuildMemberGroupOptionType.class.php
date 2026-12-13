<?php

namespace wcf\system\option;

use wcf\data\option\Option;
use wcf\data\user\group\UserGroup;
use wcf\system\exception\UserInputException;
use wcf\system\lootandorder\GuildMemberGroupSync;
use wcf\system\WCF;

/**
 * Optionstyp „Gruppe für Gildenmitglieder“ (ab 0.15.0, docs/roster-0.15.0-plan.md): Einfachauswahl einer Gruppe, die
 * GuildMemberGroupSync zuweist und entzieht; 0 = aus. Angeboten werden nur Gruppen, die
 * GuildMemberGroupSync::getEligibility() zulässt und die der Bearbeiter verwalten darf (UserGroup::isAccessible()).
 * Ist die gespeicherte Gruppe gelöscht oder ungeeignet, steht sie mit Hinweis in der Liste und lässt sich nicht
 * erneut speichern.
 *
 * Der Core findet die Klasse über den Optionstyp `lootAndOrderGuildMemberGroup` (OptionHandler::getClassName(),
 * WoltLab Suite 6.2.9); der Core-Typ `userGroup` ist eine Mehrfachauswahl.
 *
 * @license MIT
 */
final class LootAndOrderGuildMemberGroupOptionType extends AbstractOptionType
{
    #[\Override]
    public function getFormElement(Option $option, $value)
    {
        $value = \max(0, (int)$value);
        $groups = $this->getSelectableGroups();
        $current = null;
        if ($value !== 0 && !isset($groups[$value])) {
            $group = UserGroup::getGroupByID($value);
            $current = [
                'groupID' => $value,
                'name' => $group !== null ? $group->getName() : '',
                'reason' => $group === null
                    ? 'missing'
                    : (GuildMemberGroupSync::getEligibility($group) === GuildMemberGroupSync::ELIGIBLE
                        ? 'notAccessible'
                        : GuildMemberGroupSync::getEligibility($group)),
            ];
        }

        return WCF::getTPL()->render('wcf', 'lootAndOrderGuildMemberGroupOptionType', [
            'option' => $option,
            'value' => $value,
            'groups' => $groups,
            'current' => $current,
        ]);
    }

    #[\Override]
    public function validate(Option $option, $newValue)
    {
        $groupID = \max(0, (int)$newValue);
        if ($groupID !== 0 && !isset($this->getSelectableGroups()[$groupID])) {
            throw new UserInputException($option->optionName, 'lootAndOrderGroupNotEligible');
        }
    }

    #[\Override]
    public function getData(Option $option, $newValue)
    {
        return \max(0, (int)$newValue);
    }

    #[\Override]
    public function compare($value1, $value2)
    {
        return (int)$value1 <=> (int)$value2;
    }

    /**
     * Wählbare Gruppen, nach Namen sortiert.
     *
     * @return array<int, UserGroup>
     */
    private function getSelectableGroups(): array
    {
        $groups = [];
        foreach (UserGroup::getSortedGroupsByType([UserGroup::OTHER]) as $group) {
            if ($group->isAccessible() && GuildMemberGroupSync::getEligibility($group) === GuildMemberGroupSync::ELIGIBLE) {
                $groups[(int)$group->groupID] = $group;
            }
        }

        return $groups;
    }
}
