<?php

namespace wcf\page;

use wcf\data\lootandorder\application\Application;
use wcf\system\lootandorder\application\ApplicationCharacterOptions;
use wcf\system\lootandorder\application\ApplicationService;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\WCF;

/**
 * Seite „Bewerbung“ (docs/application-concept.md §6.1, Schritt 1): Hinweis zu den Daten und Anmeldung mit Battle.net.
 * Ohne Konto erreichbar (Recht „Kann sich bewerben“). Angemeldete Benutzer mit eigener Bewerbung (E8) sehen einen
 * Verweis auf ihre Statusseite.
 *
 * @license MIT
 */
class LootAndOrderApplyPage extends AbstractPage
{
    /**
     * Gesetzt von LootAndOrderApplicationForm, wenn das Battle.net-Konto keinen Charakter der Fraktion der Gilde hat.
     */
    public const SESSION_NO_CHARACTERS = 'de.pf90.lootandorder.applications.noCharacters';

    public const SESSION_GUILD_MEMBERS = 'de.pf90.lootandorder.applications.guildCharacters';

    /**
     * @inheritDoc
     */
    public $neededPermissions = [Application::PERMISSION_APPLY];

    public bool $noCharacters = false;

    /**
     * Alle passenden Charaktere sind schon in der Gilde: ab 0.4.1.
     *
     * @var list<array>
     */
    public array $guildMembers = [];

    public ?Application $ownApplication = null;

    /**
     * Zu viele Bewerbungen in 24 Stunden: ab wann es wieder geht, sonst 0 (ab 0.8.1).
     */
    public int $nextApplicationTime = 0;

    #[\Override]
    public function readData()
    {
        parent::readData();

        $this->noCharacters = (bool)WCF::getSession()->getVar(self::SESSION_NO_CHARACTERS);
        WCF::getSession()->unregister(self::SESSION_NO_CHARACTERS);
        $this->guildMembers = WCF::getSession()->getVar(self::SESSION_GUILD_MEMBERS) ?? [];
        WCF::getSession()->unregister(self::SESSION_GUILD_MEMBERS);

        if (WCF::getUser()->userID) {
            $this->ownApplication = ApplicationService::findByUser(WCF::getUser()->userID);
        }
        if ($this->ownApplication === null) {
            $this->nextApplicationTime = ApplicationService::getNextApplicationTime();
        }
    }

    #[\Override]
    public function assignVariables()
    {
        parent::assignVariables();

        WCF::getTPL()->assign([
            'isConfigured' => BlizzardApiClient::isConfigured() && BlizzardApiClient::getGuildSlug() !== '',
            'noCharacters' => $this->noCharacters,
            'guildMemberOptions' => ApplicationCharacterOptions::render($this->guildMembers, false),
            'guildMembersOnly' => true,
            'ownApplication' => $this->ownApplication,
            'nextApplicationTime' => $this->nextApplicationTime,
            'limit' => ApplicationService::FLOOD_LIMIT,
            'applicationNotice' => \LOOTANDORDER_APPLICATION_NOTICE,
        ]);
    }
}
