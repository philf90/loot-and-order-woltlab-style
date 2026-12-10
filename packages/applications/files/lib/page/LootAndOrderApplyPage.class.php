<?php

namespace wcf\page;

use wcf\data\lootandorder\application\Application;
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

    /**
     * @inheritDoc
     */
    public $neededPermissions = [Application::PERMISSION_APPLY];

    public bool $noCharacters = false;

    public ?Application $ownApplication = null;

    #[\Override]
    public function readData()
    {
        parent::readData();

        $this->noCharacters = (bool)WCF::getSession()->getVar(self::SESSION_NO_CHARACTERS);
        WCF::getSession()->unregister(self::SESSION_NO_CHARACTERS);

        if (WCF::getUser()->userID) {
            $this->ownApplication = ApplicationService::findByUser(WCF::getUser()->userID);
        }
    }

    #[\Override]
    public function assignVariables()
    {
        parent::assignVariables();

        WCF::getTPL()->assign([
            'isConfigured' => BlizzardApiClient::isConfigured() && BlizzardApiClient::getGuildSlug() !== '',
            'noCharacters' => $this->noCharacters,
            'ownApplication' => $this->ownApplication,
            'applicationNotice' => \LOOTANDORDER_APPLICATION_NOTICE,
        ]);
    }
}
