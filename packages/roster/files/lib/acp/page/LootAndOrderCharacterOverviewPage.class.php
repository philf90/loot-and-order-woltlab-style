<?php

namespace wcf\acp\page;

use wcf\acp\action\LootAndOrderGuildSyncAction;
use wcf\acp\form\LootAndOrderQuestMapForm;
use wcf\data\lootandorder\character\Character;
use wcf\data\user\group\UserGroup;
use wcf\page\AbstractPage;
use wcf\system\lootandorder\AccountProfileReport;
use wcf\system\lootandorder\ArmoryRefresh;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\lootandorder\CharacterStore;
use wcf\system\lootandorder\QuestDetails;
use wcf\system\lootandorder\QuestDirectory;
use wcf\system\lootandorder\QuestLinkRefresh;
use wcf\system\lootandorder\QuestMaps;
use wcf\system\lootandorder\QuestPlaceRefresh;
use wcf\system\lootandorder\QuestRefresh;
use wcf\system\lootandorder\RecipeRefresh;
use wcf\system\lootandorder\RulesetStatus;
use wcf\system\lootandorder\GuildMemberGroupSync;
use wcf\system\lootandorder\GuildRankNames;
use wcf\system\lootandorder\GuildRosterSync;
use wcf\system\lootandorder\ItemDetails;
use wcf\system\lootandorder\ItemDirectory;
use wcf\system\lootandorder\ItemRefresh;
use wcf\system\lootandorder\login\LoginResponseReport;
use wcf\system\lootandorder\MarketItemNames;
use wcf\system\lootandorder\MarketRefresh;
use wcf\system\lootandorder\ProfileRefresh;
use wcf\system\lootandorder\ResponseShape;
use wcf\system\lootandorder\TalentTreeRefresh;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;

/**
 * ACP-Übersicht „Charaktere (Loot & Order)“, nur lesend: Status des Gildenabgleichs (mit Knopf „jetzt abgleichen“)
 * mit den Rängen der Mitglieder (ab 0.7.0) und der 30-Tage-Aktualisierung,
 * Aufbau der letzten Antwort von /profile/user/wow (ohne Werte), verknüpfte Battle.net-Konten und alle gespeicherten
 * Charaktere mit Benutzer und Nachweis. Konto-IDs werden nicht angezeigt.
 *
 * @license MIT
 */
final class LootAndOrderCharacterOverviewPage extends AbstractPage
{
    /**
     * Wer die API-Zugangsdaten verwalten darf, sieht auch die Übersicht.
     */
    public const PERMISSION = 'admin.configuration.canEditOption';

    public $activeMenuItem = 'wcf.acp.menu.link.lootandorder.characters';

    public $neededPermissions = [self::PERMISSION];

    /**
     * @var list<array{character: Character, userID: ?int, username: ?string, verification: ?string, suspended: bool, isMain: int}>
     */
    public array $characters = [];

    /**
     * @var list<array{userID: int, username: string, region: string, characters: int, time: int, lastUpdate: int}>
     */
    public array $accounts = [];

    public ?array $guildSync = null;

    public ?string $guildSyncResult = null;

    public ?array $profileReport = null;

    /**
     * Aufbau der letzten Kontoantwort als Text (eine Zeile je Feld), leer ohne Bericht.
     */
    public string $profileShape = '';

    /**
     * Feldnamen der letzten Anmeldung mit Battle.net (ab 0.16.0, LoginResponseReport), null ohne Anmeldung.
     */
    public ?array $loginReport = null;

    public string $loginUserInfoShape = '';

    public string $loginIdTokenShape = '';

    /**
     * Slug-Prüfung der letzten Kontoantwort (AccountProfileReport::checkSlugs()), null bei Antworten vor 0.1.2.
     */
    public ?array $slugCheck = null;

    /**
     * Ränge der Gildenmitglieder mit Anzahl und Anzeigename (ab 0.7.0).
     *
     * @var list<array{rank: int, label: string, named: bool, members: int}>
     */
    public array $guildRanks = [];

    /**
     * Nicht erkannte Zeilen der Option „Rangnamen“.
     */
    public int $rankNamesInvalid = 0;

    #[\Override]
    public function readData()
    {
        parent::readData();

        $sql = "SELECT      c.*, ctu.userID, ctu.verification, ctu.isMain, u.username
                FROM        wcf1_lootandorder_character c
                LEFT JOIN   wcf1_lootandorder_character_to_user ctu
                ON          ctu.characterID = c.characterID
                LEFT JOIN   wcf1_user u
                ON          u.userID = ctu.userID
                ORDER BY    c.guildRank IS NULL, c.guildRank, c.level DESC, c.name";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute();
        while ($row = $statement->fetchArray()) {
            $this->characters[] = [
                'character' => new Character(null, $row),
                'userID' => $row['userID'] !== null ? (int)$row['userID'] : null,
                'username' => $row['username'],
                'verification' => $row['verification'],
                // ab 0.21.0: Zuordnung durch Offiziere ruht, solange der Charakter nicht in der Gilde ist
                'suspended' => $row['verification'] === CharacterStore::VERIFICATION_OFFICER && $row['guildRank'] === null,
                'isMain' => (int)($row['isMain'] ?? 0),
            ];
        }

        $sql = "SELECT      a.userID, a.region, a.time, a.lastUpdate, u.username,
                            (
                                SELECT  COUNT(*)
                                FROM    wcf1_lootandorder_character_to_user ctu
                                WHERE   ctu.userID = a.userID
                                    AND ctu.verification = 'battlenet'
                            ) AS characters
                FROM        wcf1_lootandorder_battlenet_account a
                INNER JOIN  wcf1_user u
                ON          u.userID = a.userID
                ORDER BY    u.username";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute();
        while ($row = $statement->fetchArray()) {
            $row['region'] = \strtoupper($row['region']);
            $this->accounts[] = $row;
        }

        $sql = "SELECT      guildRank, COUNT(*) AS members
                FROM        wcf1_lootandorder_character
                WHERE       guildRank IS NOT NULL
                GROUP BY    guildRank
                ORDER BY    guildRank";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute();
        $named = GuildRankNames::getConfigured();
        while ($row = $statement->fetchArray()) {
            $rank = (int)$row['guildRank'];
            $this->guildRanks[] = [
                'rank' => $rank,
                'number' => GuildRankNames::displayNumber($rank),
                'label' => GuildRankNames::getLabel($rank),
                'named' => isset($named[$rank]),
                'members' => (int)$row['members'],
            ];
        }
        $rawRankNames = \defined('LOOTANDORDER_GUILD_RANK_NAMES') ? (string)\LOOTANDORDER_GUILD_RANK_NAMES : '';
        $this->rankNamesInvalid = GuildRankNames::parse($rawRankNames)['invalid'];

        $this->guildSync = GuildRosterSync::getStatus();
        $result = WCF::getSession()->getVar(LootAndOrderGuildSyncAction::SESSION_RESULT);
        if (\is_string($result)) {
            $this->guildSyncResult = $result;
            WCF::getSession()->unregister(LootAndOrderGuildSyncAction::SESSION_RESULT);
        }

        $this->profileReport = AccountProfileReport::get();
        if (\is_array($this->profileReport['shape'] ?? null)) {
            $this->profileShape = \implode("\n", ResponseShape::toLines($this->profileReport['shape']));
        }
        if (\is_array($this->profileReport['slugCheck'] ?? null)) {
            $this->slugCheck = $this->profileReport['slugCheck'];
        }

        $this->loginReport = LoginResponseReport::get();
        if (\is_array($this->loginReport['userInfo'] ?? null)) {
            $this->loginUserInfoShape = \implode("\n", ResponseShape::toLines($this->loginReport['userInfo']));
        }
        if (\is_array($this->loginReport['idToken'] ?? null)) {
            $this->loginIdTokenShape = \implode("\n", ResponseShape::toLines($this->loginReport['idToken']));
        }
    }

    #[\Override]
    public function assignVariables()
    {
        parent::assignVariables();

        WCF::getTPL()->assign([
            'characters' => $this->characters,
            'accounts' => $this->accounts,
            'guildSync' => $this->guildSync,
            'guildSyncResult' => $this->guildSyncResult,
            // ab 0.15.0: Gruppe für Gildenmitglieder (Name leer, wenn die Gruppe gelöscht wurde)
            'guildMemberGroup' => GuildMemberGroupSync::getStatus(),
            'guildMemberGroupID' => GuildMemberGroupSync::getGroupID(),
            'guildMemberGroupName' => GuildMemberGroupSync::getGroupID() !== 0
                ? (UserGroup::getGroupByID(GuildMemberGroupSync::getGroupID())?->getName() ?? '')
                : '',
            'guildSlug' => BlizzardApiClient::getGuildSlug(),
            'isConfigured' => BlizzardApiClient::isConfigured(),
            'profileRefresh' => ProfileRefresh::getStatus(),
            'profileBacklog' => ProfileRefresh::getBacklog(\TIME_NOW),
            'profileRefreshRules' => [
                'batch' => ProfileRefresh::BATCH_SIZE,
                'refreshDays' => intdiv(ProfileRefresh::REFRESH_AGE, 86400),
                'retryHours' => intdiv(ProfileRefresh::RETRY_AFTER, 3600),
                'expireDays' => intdiv(ProfileRefresh::EXPIRE_AGE, 86400),
                'warningDays' => intdiv(ProfileRefresh::EXPIRE_WARNING, 86400),
            ],
            'recipeRefresh' => RecipeRefresh::getStatus(),
            'recipeProgress' => RecipeRefresh::getProgress(CharacterArmory::getLocale(), \TIME_NOW),
            'recipeRefreshRules' => [
                'batch' => RecipeRefresh::BATCH_SIZE,
                'iconBatch' => RecipeRefresh::ICON_BATCH_SIZE,
                'tooltipBatch' => RecipeRefresh::TOOLTIP_BATCH_SIZE,
                'tooltipMaxAgeDays' => intdiv(RecipeRefresh::TOOLTIP_MAX_AGE, 86400),
                'notFoundRetryDays' => intdiv(RecipeRefresh::NOT_FOUND_RETRY, 86400),
            ],
            // ab 0.27.0
            'talentTreeRefresh' => TalentTreeRefresh::getStatus(),
            'talentTreeProgress' => TalentTreeRefresh::getProgress(CharacterArmory::getLocale(), \TIME_NOW),
            'talentTreeRefreshRules' => [
                'batch' => TalentTreeRefresh::BATCH_SIZE,
                'iconTrees' => TalentTreeRefresh::ICON_TREES,
                'maxAgeDays' => intdiv(TalentTreeRefresh::MAX_AGE, 86400),
            ],
            // ab 0.28.0
            'questRefresh' => QuestRefresh::getStatus(),
            'questProgress' => QuestRefresh::getProgress(CharacterArmory::getLocale()),
            'questRefreshRules' => [
                'batch' => QuestRefresh::BATCH_SIZE,
                'maxAgeDays' => intdiv(QuestRefresh::MAX_AGE, 86400),
            ],
            // ab 0.30.0
            'marketRefresh' => MarketRefresh::getStatus(),
            'marketHouseID' => MarketRefresh::getHouseID(),
            'marketItemCounts' => MarketItemNames::getCounts(),
            'marketIconBatch' => MarketRefresh::ICON_BATCH_SIZE,
            // ab 0.32.0
            'itemRefresh' => ItemRefresh::getStatus(),
            'itemCounts' => ItemDirectory::getCounts(),
            'itemBatch' => ItemDetails::BATCH_SIZE,
            // ab 0.33.0
            'questLinkRefresh' => QuestLinkRefresh::getStatus(),
            'questCounts' => QuestDirectory::getCounts(),
            'questBatch' => QuestDetails::BATCH_SIZE,
            // ab 0.35.0
            'questPlacesEnabled' => QuestPlaceRefresh::isEnabled(),
            'questPlaceRefresh' => QuestPlaceRefresh::getStatus(),
            'questPlaceCounts' => QuestPlaceRefresh::getCounts(),
            // ab 0.36.0
            'questMapsEnabled' => QuestMaps::isEnabled(),
            'questMapCounts' => QuestMaps::getCounts(),
            'questMapLink' => LinkHandler::getInstance()->getControllerLink(LootAndOrderQuestMapForm::class),
            'rulesetStatus' => RulesetStatus::getStatus(),
            'rulesetID' => RulesetStatus::getRulesetID(),
            'armoryRefresh' => ArmoryRefresh::getStatus(),
            'armoryBacklog' => ArmoryRefresh::getBacklog(BlizzardApiClient::getRegion(), \TIME_NOW),
            'armoryRefreshRules' => [
                'batch' => ArmoryRefresh::BATCH_SIZE,
                'timeBudget' => ArmoryRefresh::TIME_BUDGET,
                'refreshMinutes' => intdiv(ArmoryRefresh::REFRESH_AGE, 60),
                'retryHours' => intdiv(ArmoryRefresh::RETRY_AFTER, 3600),
                'maxAgeHours' => intdiv(CharacterArmory::MAX_AGE, 3600),
            ],
            'profileReport' => $this->profileReport,
            'profileShape' => $this->profileShape,
            'slugCheck' => $this->slugCheck,
            'loginReport' => $this->loginReport,
            'loginUserInfoShape' => $this->loginUserInfoShape,
            'loginIdTokenShape' => $this->loginIdTokenShape,
            'battleNetLoginEnabled' => \defined('LOOTANDORDER_BATTLENET_LOGIN') && \LOOTANDORDER_BATTLENET_LOGIN,
            'guildRanks' => $this->guildRanks,
            'rankNamesInvalid' => $this->rankNamesInvalid,
            'syncLink' => LinkHandler::getInstance()->getControllerLink(LootAndOrderGuildSyncAction::class),
        ]);
    }
}
