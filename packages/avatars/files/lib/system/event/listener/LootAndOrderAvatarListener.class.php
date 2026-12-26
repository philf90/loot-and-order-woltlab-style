<?php

namespace wcf\system\event\listener;

use wcf\data\user\avatar\StaticAvatar;
use wcf\data\user\User;
use wcf\data\user\UserProfile;
use wcf\system\lootandorder\CharacterRules;
use wcf\system\WCF;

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
     * Klassen aller Benutzer mit einer Angabe, je Anfrage höchstens einmal gelesen (storedClass()).
     *
     * @var ?array<int, string>
     */
    private static ?array $storedClasses = null;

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
        // UserFollowerList); getUserOption() liefert dann null (ein gespeicherter Wert ist mindestens „0“).
        return (string)($class ?? self::storedClass((int)$profile->userID));
    }

    /**
     * Klasse aus der Datenbank. Das Ereignis kommt je Benutzer einzeln; bis 1.1.0 lud der Listener dafür jedes Mal das
     * vollständige Profil (eine Abfrage je Avatar, bis zu 14 auf einer Profilseite). Ab 1.1.1 liest er beim ersten Bedarf
     * die Klassen aller Benutzer mit einer Angabe: eine Abfrage je Anfrage, nur zwei Spalten, immer aktuell.
     */
    private static function storedClass(int $userID): string
    {
        if (self::$storedClasses === null) {
            self::$storedClasses = [];
            $optionID = User::getUserOptionID('lootAndOrderClass');
            if ($optionID !== null) {
                $column = 'userOption' . (int)$optionID;
                $sql = "SELECT  userID, {$column} AS class
                        FROM    wcf1_user_option_value
                        WHERE   {$column} IS NOT NULL
                            AND {$column} NOT IN ('', '0')";
                $statement = WCF::getDB()->prepare($sql);
                $statement->execute();
                while ($row = $statement->fetchArray()) {
                    self::$storedClasses[(int)$row['userID']] = (string)$row['class'];
                }
            }
        }

        return self::$storedClasses[$userID] ?? '';
    }
}
