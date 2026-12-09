<?php

namespace wcf\system\event\listener;

use wcf\acp\form\UserAddForm;
use wcf\data\user\UserProfileAction;
use wcf\system\cache\runtime\UserProfileRuntimeCache;
use wcf\system\exception\NamedUserException;
use wcf\system\lootandorder\CharacterRules;
use wcf\system\WCF;

/**
 * Lehnt Kombinationen von Volk und Klasse ab, die CharacterRules nicht erlaubt (WoltLab Suite 6.2.9).
 *
 * - Formulare (Registrierung wcf\form\RegisterForm, ACP „Benutzer hinzufügen/bearbeiten“; alle erben von UserAddForm):
 *   Ereignis „validate“ von AbstractForm. AbstractOptionListForm::validate() hat die Optionswerte zu diesem Zeitpunkt
 *   schon geprüft (optionValues) und wirft danach UserInputException, wenn errorType nicht leer ist; der Fehler erscheint
 *   am Feld „Klasse“ (Sprachvariable wcf.user.option.error.<Typ>, Vorlagen userOptionFieldList/optionFieldList).
 * - Profil-Editor („Über mich“ bearbeiten, UserProfileAction::save per AJAX): Ereignis „validateAction“ vor dem
 *   Speichern; die Rohwerte stehen in parameters[values]. Ein Feldfehler lässt sich dort nicht setzen, deshalb
 *   NamedUserException: der Core zeigt die Meldung als Fehlerdialog, nichts wird gespeichert.
 */
final class LootAndOrderCharacterValidationListener implements IParameterizedEventListener
{
    public const ERROR_TYPE = 'lootAndOrderClassNotForRace';

    #[\Override]
    public function execute($eventObj, $className, $eventName, array &$parameters)
    {
        if ($eventObj instanceof UserAddForm) {
            $this->validateForm($eventObj);
        } elseif ($eventObj instanceof UserProfileAction) {
            $this->validateProfileAction($eventObj);
        }
    }

    private function validateForm(UserAddForm $form): void
    {
        $values = $form->optionHandler->optionValues;
        // Felder nicht im Formular (z. B. bei der Registrierung abgeschaltet)
        if (!\array_key_exists('lootAndOrderRace', $values) || !\array_key_exists('lootAndOrderClass', $values)) {
            return;
        }
        if (isset($form->errorType['lootAndOrderClass'])) {
            return;
        }

        if (!CharacterRules::isAllowed((string)$values['lootAndOrderRace'], (string)$values['lootAndOrderClass'])) {
            $form->errorType['lootAndOrderClass'] = self::ERROR_TYPE;
        }
    }

    private function validateProfileAction(UserProfileAction $action): void
    {
        if ($action->getActionName() !== 'save') {
            return;
        }

        $values = $action->getParameters()['values'] ?? [];
        if (!\is_array($values) || (!isset($values['lootAndOrderRace']) && !isset($values['lootAndOrderClass']))) {
            return;
        }

        $race = $values['lootAndOrderRace'] ?? null;
        $class = $values['lootAndOrderClass'] ?? null;
        if ($race === null || $class === null) {
            // nur eines der beiden Felder gesendet: das andere aus dem gespeicherten Profil
            $objectIDs = $action->getObjectIDs();
            $profile = UserProfileRuntimeCache::getInstance()->getObject((int)\reset($objectIDs));
            $race ??= $profile?->getUserOption('lootAndOrderRace');
            $class ??= $profile?->getUserOption('lootAndOrderClass');
        }

        if (!\is_scalar($race) || !\is_scalar($class)) {
            return;
        }

        if (!CharacterRules::isAllowed((string)$race, (string)$class)) {
            throw new NamedUserException(WCF::getLanguage()->get('wcf.user.option.error.' . self::ERROR_TYPE));
        }
    }
}
