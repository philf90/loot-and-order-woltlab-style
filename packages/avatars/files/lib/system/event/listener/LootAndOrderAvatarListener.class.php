<?php

namespace wcf\system\event\listener;

use wcf\data\user\avatar\StaticAvatar;
use wcf\data\user\UserProfile;
use wcf\system\cache\runtime\UserProfileRuntimeCache;

/**
 * Standard-Avatar nach Volk und Klasse (Benutzeroptionen lootAndOrderRace / lootAndOrderClass).
 *
 * UserProfile::getAvatar() (WoltLab Suite 6.2.9) löst das Ereignis „getAvatar“ nur aus, wenn der Benutzer kein eigenes
 * Bild hat (avatarPathname null), Avatare nicht gesperrt sind und der Betrachter sie sehen darf. Ohne Ergebnis setzt der
 * Core DefaultAvatar (Initialen); dieser Listener liefert stattdessen immer ein Bild:
 * Volk-Klasse → Klasse → neutraler Standard-Avatar.
 * Bilder 256 × 256 px (wie UserAvatarFileProcessor::AVATAR_SIZE_2X, die Größe, die der Core für hochgeladene Avatare
 * ausliefert), installiert nach WCF_DIR/images/lootandorder/avatars/.
 */
final class LootAndOrderAvatarListener implements IParameterizedEventListener
{
    private const PATH = 'images/lootandorder/avatars/';

    /**
     * Klassen mit eigenem Bild je Volk (Bilder <volk>-<klasse>.png); geprüft vom Build (scripts/build-avatars.sh).
     */
    private const RACE_CLASSES = [
        'orc' => ['hunter', 'mage', 'rogue', 'shaman', 'warlock', 'warrior'],
        'skyborne' => ['druid', 'hunter', 'rogue', 'shaman', 'warrior'],
        'tauren' => ['druid', 'hunter', 'shaman', 'warrior'],
        'troll' => ['hunter', 'mage', 'priest', 'rogue', 'shaman', 'warlock', 'warrior'],
        'undead' => ['mage', 'paladin', 'priest', 'rogue', 'warlock', 'warrior'],
    ];

    /**
     * Klassen mit Bild ohne Volk (Bilder <klasse>.png).
     */
    private const CLASSES = ['druid', 'hunter', 'mage', 'paladin', 'priest', 'rogue', 'shaman', 'warlock', 'warrior'];

    /**
     * @param UserProfile $eventObj
     * @param array{avatar: mixed} $parameters
     */
    #[\Override]
    public function execute($eventObj, $className, $eventName, array &$parameters)
    {
        // ein anderer Listener hat bereits ein Bild gesetzt
        if ($parameters['avatar'] !== null) {
            return;
        }

        [$race, $class] = $this->getSelection($eventObj);
        $parameters['avatar'] = new StaticAvatar(self::PATH . self::getFilename($race, $class));
    }

    /**
     * Dateiname für die Auswahl; unbekannte Werte (z. B. „0“ = keine Angabe) führen zum nächsten Glied der Kette.
     */
    public static function getFilename(string $race, string $class): string
    {
        if (\in_array($class, self::RACE_CLASSES[$race] ?? [], true)) {
            return $race . '-' . $class . '.png';
        }
        if (\in_array($class, self::CLASSES, true)) {
            return $class . '.png';
        }

        return 'default.png';
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function getSelection(UserProfile $profile): array
    {
        if (!$profile->userID) {
            return ['', ''];
        }

        $race = $profile->getUserOption('lootAndOrderRace');
        $class = $profile->getUserOption('lootAndOrderClass');

        // Manche Listen laden nur einzelne Spalten der Benutzertabelle ohne Optionswerte (z. B. UserProfileVisitorList,
        // UserFollowerList); getUserOption() liefert dann null (ein gespeicherter Wert ist mindestens „0“). In diesem
        // Fall die Werte aus dem vollständigen Profil des Laufzeit-Caches lesen (UserProfileList mit Optionswerten).
        if ($race === null || $class === null) {
            $full = UserProfileRuntimeCache::getInstance()->getObject($profile->userID);
            if ($full !== null && $full !== $profile) {
                $race = $full->getUserOption('lootAndOrderRace');
                $class = $full->getUserOption('lootAndOrderClass');
            }
        }

        return [(string)$race, (string)$class];
    }
}
