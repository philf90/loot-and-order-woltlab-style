<?php

namespace wcf\data\lootandorder\application;

use wcf\data\DatabaseObject;
use wcf\data\ILinkableObject;
use wcf\page\LootAndOrderApplicationDetailPage;
use wcf\system\lootandorder\application\ApplicationRules;
use wcf\system\request\IRouteController;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;
use wcf\util\StringUtil;

/**
 * Eine Bewerbung (Tabelle wcf1_lootandorder_application, docs/applications-package.md).
 *
 * @property-read int $applicationID
 * @property-read string $status
 * @property-read string $accessTokenHash
 * @property-read string $accountHash
 * @property-read int|null $userID
 * @property-read string $region
 * @property-read int|null $blizzardCharacterID
 * @property-read string $characterSlug
 * @property-read string $characterName
 * @property-read string $characterSurname
 * @property-read int $level
 * @property-read int $classID
 * @property-read int $raceID
 * @property-read int $characterUpdated
 * @property-read int $characterAttempt
 * @property-read int $characterExpired
 * @property-read string $roles
 * @property-read string $playDays
 * @property-read string $onlineTime
 * @property-read string $experience
 * @property-read string $motivation
 * @property-read int $time
 * @property-read int $lastActivity
 * @property-read int $decisionTime
 * @property-read int $claimTime
 * @property-read int $comments
 *
 * @license MIT
 */
class Application extends DatabaseObject implements IRouteController, ILinkableObject
{
    public const PERMISSION_VIEW = 'mod.lootandorder.canViewApplications';

    public const PERMISSION_COMMENT = 'mod.lootandorder.canCommentApplications';

    public const PERMISSION_MESSAGE = 'mod.lootandorder.canMessageApplicants';

    public const PERMISSION_STATUS = 'mod.lootandorder.canChangeApplicationStatus';

    public const PERMISSION_DELETE = 'mod.lootandorder.canDeleteApplications';

    public const PERMISSION_APPLY = 'user.lootandorder.canApply';

    protected static $databaseTableName = 'lootandorder_application';

    protected static $databaseTableIndexName = 'applicationID';

    /**
     * Vor- und Nachname des Charakters (für Links, Listen und Benachrichtigungen; nicht HTML-kodiert).
     */
    #[\Override]
    public function getTitle(): string
    {
        return ApplicationRules::fullName($this->characterName, $this->characterSurname);
    }

    /**
     * Detailseite für die Gilde (nicht die Statusseite des Bewerbers).
     */
    #[\Override]
    public function getLink(): string
    {
        return LinkHandler::getInstance()->getControllerLink(LootAndOrderApplicationDetailPage::class, ['object' => $this]);
    }

    public function isOpen(): bool
    {
        return ApplicationRules::isOpen($this->status);
    }

    /**
     * In ein Benutzerkonto übernommen (E13, ab 0.2.0)?
     */
    public function isClaimed(): bool
    {
        return $this->claimTime > 0;
    }

    /**
     * Kann die Bewerbung noch übernommen werden (angenommen, ohne Konto, nicht übernommen; E13, E14)?
     */
    public function canBeClaimed(): bool
    {
        return ApplicationRules::canClaim($this->status, $this->userID ? (int)$this->userID : null, (int)$this->claimTime);
    }

    /**
     * Ab wann eine neue Bewerbung möglich wäre, wenn diese jetzt gelöscht wird; 0 = sofort (F4, ab 0.4.0).
     */
    public function getReapplyTime(): int
    {
        return $this->status === ApplicationRules::STATUS_REJECTED
            ? ApplicationRules::reapplyTime((int)$this->decisionTime, \TIME_NOW)
            : 0;
    }

    public function getStatusLabel(): string
    {
        return WCF::getLanguage()->get('wcf.lootandorder.application.status.' . $this->status);
    }

    /**
     * Status als Plakette (HTML, kodiert); Gestaltung in style/lootAndOrderApplication.scss.
     */
    public function getStatusBadge(bool $large = false): string
    {
        return '<span class="badge lootAndOrderApplicationStatus lootAndOrderApplicationStatus--'
            . StringUtil::encodeHTML($this->status)
            . ($large ? ' lootAndOrderApplicationStatus--large' : '') . '">'
            . StringUtil::encodeHTML($this->getStatusLabel()) . '</span>';
    }

    public function getClassName(): string
    {
        return $this->getLabel('class', $this->classID);
    }

    public function getRaceName(): string
    {
        return $this->getLabel('race', $this->raceID);
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        return ApplicationRules::splitKeys($this->roles, ApplicationRules::ROLES);
    }

    /**
     * @return list<string>
     */
    public function getPlayDays(): array
    {
        return ApplicationRules::splitKeys($this->playDays, ApplicationRules::DAYS);
    }

    public function getRoleLabels(): string
    {
        return \implode(', ', \array_map(
            static fn (string $role): string => WCF::getLanguage()->get('wcf.lootandorder.application.role.' . $role),
            $this->getRoles()
        ));
    }

    public function getPlayDayLabels(): string
    {
        return \implode(', ', \array_map(
            static fn (string $day): string => WCF::getLanguage()->get('wcf.lootandorder.application.day.' . $day),
            $this->getPlayDays()
        ));
    }

    public static function canView(): bool
    {
        return (bool)WCF::getSession()->getPermission(self::PERMISSION_VIEW);
    }

    /**
     * Wie im Roster-Paket: wcf.lootandorder.class.<id> / wcf.lootandorder.race.<id>; unbekannte IDs als Zahl, 0 leer.
     */
    private function getLabel(string $type, int $id): string
    {
        if ($id <= 0) {
            return '';
        }

        $value = WCF::getLanguage()->get("wcf.lootandorder.{$type}.{$id}", true);

        return $value !== '' ? $value : (string)$id;
    }
}
