<?php

namespace wcf\system\event\listener;

use wcf\acp\form\UserOptionAddForm;

/**
 * Macht den Optionstyp „lootAndOrderClass“ (wcf\system\option\LootAndOrderClassOptionType) im ACP-Formular
 * „Profilfeld bearbeiten“ bekannt (WoltLab Suite 6.2.9).
 *
 * UserOptionAddForm::buildForm() (geerbt von UserOptionEditForm) belegt das Feld „optionType“ mit den Werten aus
 * UserOptionAddForm::$availableOptionTypes; SingleSelectionFormField lehnt jeden anderen Wert mit „Unknown value“ ab
 * (HTTP 500). Das Ereignis „readParameters“ löst AbstractPage::readParameters() vor checkPermissions() und damit vor
 * buildForm() aus. Der Listener ist nur an UserOptionEditForm gebunden (ohne inherit): Im Formular „Profilfeld
 * hinzufügen“ wird der Typ nicht angeboten. In $optionTypesUsingSelectOptions, damit die Auswahloptionen wie bei
 * „select“ sichtbar und speicherbar bleiben.
 */
final class LootAndOrderUserOptionEditListener implements IParameterizedEventListener
{
    public const OPTION_TYPE = 'lootAndOrderClass';

    #[\Override]
    public function execute($eventObj, $className, $eventName, array &$parameters)
    {
        if (!\in_array(self::OPTION_TYPE, UserOptionAddForm::$availableOptionTypes, true)) {
            UserOptionAddForm::$availableOptionTypes[] = self::OPTION_TYPE;
        }
        if (!\in_array(self::OPTION_TYPE, UserOptionAddForm::$optionTypesUsingSelectOptions, true)) {
            UserOptionAddForm::$optionTypesUsingSelectOptions[] = self::OPTION_TYPE;
        }
    }
}
