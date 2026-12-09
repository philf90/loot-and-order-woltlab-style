<?php

namespace wcf\system\event\listener;

use wcf\data\user\avatar\StaticAvatar;
use wcf\data\user\UserProfile;
use wcf\system\cache\runtime\UserProfileRuntimeCache;
use wcf\system\lootandorder\CharacterRules;

/**
 * Standard-Avatar nach Klasse (Benutzeroption lootAndOrderClass).
 *
 * UserProfile::getAvatar() (WoltLab Suite 6.2.9) löst das Ereignis „getAvatar“ nur aus, wenn der Benutzer kein eigenes
 * Bild hat (avatarPathname null), Avatare nicht gesperrt sind und der Betrachter sie sehen darf. Ohne Ergebnis setzt der
 * Core DefaultAvatar (Initialen); dieser Listener liefert stattdessen immer ein Bild: Klasse → neutraler Avatar.
 * Seit 1.0.0 nur die Medaillons der Klassen (Entscheidung des Projektverantwortlichen 2026-12-09); das Volk bestimmt
 * kein Bild mehr, nur die wählbaren Klassen (CharacterRules).
 * Bilder 256 × 256 px (wie UserAvatarFileProcessor::AVATAR_SIZE_2X, die Größe, die der Core für hochgeladene Avatare
 * ausliefert), installiert nach WCF_DIR/images/lootandorder/avatars/.
 */
final class LootAndOrderAvatarListener implements IParameterizedEventListener
{
    private const PATH = 'images/lootandorder/avatars/';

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

        $parameters['avatar'] = new StaticAvatar(self::PATH . self::getFilename($this->getClass($eventObj)));
    }

    /**
     * Dateiname für die Klasse; unbekannte Werte (z. B. „0“ = keine Angabe) führen zum neutralen Avatar.
     */
    public static function getFilename(string $class): string
    {
        if (\in_array($class, CharacterRules::CLASSES, true)) {
            return $class . '.png';
        }

        return 'default.png';
    }

    private function getClass(UserProfile $profile): string
    {
        if (!$profile->userID) {
            return '';
        }

        $class = $profile->getUserOption('lootAndOrderClass');

        // Manche Listen laden nur einzelne Spalten der Benutzertabelle ohne Optionswerte (z. B. UserProfileVisitorList,
        // UserFollowerList); getUserOption() liefert dann null (ein gespeicherter Wert ist mindestens „0“). In diesem
        // Fall den Wert aus dem vollständigen Profil des Laufzeit-Caches lesen (UserProfileList mit Optionswerten).
        if ($class === null) {
            $full = UserProfileRuntimeCache::getInstance()->getObject($profile->userID);
            if ($full !== null && $full !== $profile) {
                $class = $full->getUserOption('lootAndOrderClass');
            }
        }

        return (string)$class;
    }
}
