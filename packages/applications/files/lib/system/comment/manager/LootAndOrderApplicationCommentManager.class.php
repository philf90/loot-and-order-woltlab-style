<?php

namespace wcf\system\comment\manager;

use wcf\data\lootandorder\application\Application;
use wcf\data\lootandorder\application\ApplicationEditor;
use wcf\data\user\UserProfile;
use wcf\system\WCF;

/**
 * Interne Kommentare der Gilde zu einer Bewerbung (docs/application-concept.md §6.3), Aufbau wie
 * ModerationQueueCommentManager des Core: sichtbar mit „Kann Bewerbungen sehen“, schreiben mit „Kann intern
 * kommentieren“; eigene Kommentare bearbeiten und löschen. Keine Reaktionen, keine Meldungen. Der Bewerber sieht sie
 * nie: Die Statusseite lädt keine Kommentare, und Gäste haben das Recht nicht.
 *
 * @license MIT
 */
final class LootAndOrderApplicationCommentManager extends AbstractCommentManager implements ICommentPermissionManager
{
    /**
     * @inheritDoc
     */
    protected $permissionAdd = Application::PERMISSION_COMMENT;

    /**
     * @inheritDoc
     */
    protected $permissionEdit = Application::PERMISSION_COMMENT;

    /**
     * @inheritDoc
     */
    protected $permissionDelete = Application::PERMISSION_COMMENT;

    #[\Override]
    public function isAccessible($objectID, $validateWritePermission = false)
    {
        if (!Application::canView()) {
            return false;
        }
        if (!(new Application($objectID))->applicationID) {
            return false;
        }

        // nicht über canAdd(): AbstractCommentManager::canAdd() ruft isAccessible($objectID, true) auf
        return !$validateWritePermission || WCF::getSession()->getPermission(Application::PERMISSION_COMMENT);
    }

    #[\Override]
    public function canModerateObject(int $objectTypeID, int $objectID, UserProfile $user): bool
    {
        return (bool)$user->getPermission(Application::PERMISSION_VIEW)
            && (bool)$user->getPermission(Application::PERMISSION_DELETE);
    }

    #[\Override]
    public function canAddWithoutApproval($objectID)
    {
        return true;
    }

    #[\Override]
    public function getLink($objectTypeID, $objectID)
    {
        return (new Application($objectID))->getLink();
    }

    #[\Override]
    public function getTitle($objectTypeID, $objectID, $isResponse = false)
    {
        return (new Application($objectID))->getTitle();
    }

    #[\Override]
    public function updateCounter($objectID, $value)
    {
        $application = new Application($objectID);
        if ($application->applicationID) {
            (new ApplicationEditor($application))->updateCounters(['comments' => $value]);
        }
    }

    #[\Override]
    public function supportsLike()
    {
        return false;
    }

    #[\Override]
    public function supportsReport()
    {
        return false;
    }
}
