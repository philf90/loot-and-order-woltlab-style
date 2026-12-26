<?php

namespace wcf\action;

use Laminas\Diactoros\Response\RedirectResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use wcf\data\user\User;
use wcf\page\LootAndOrderCharacterListPage;
use wcf\system\exception\NamedUserException;
use wcf\system\exception\PermissionDeniedException;
use wcf\system\lootandorder\AccountInUseException;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\CharacterStore;
use wcf\system\lootandorder\login\BattleNetLogin;
use wcf\system\lootandorder\TBattleNetOauth;
use wcf\system\request\LinkHandler;
use wcf\system\user\authentication\oauth\User as OauthUser;
use wcf\system\user\authentication\TReauthenticationCheck;
use wcf\system\user\notification\object\LootAndOrderBattleNetAccountUserNotificationObject;
use wcf\system\user\notification\UserNotificationHandler;
use wcf\system\WCF;
use wcf\util\HtmlString;

/**
 * Verknüpft das Battle.net-Konto des angemeldeten Benutzers (Besitznachweis für Charaktere; Entscheidung 2026-12-09
 * „Verknüpfung über Battle.net zuerst“). Kein Login-Ersatz: ohne Anmeldung im Forum wird der Aufruf abgelehnt.
 *
 * Ablauf (Authorization Code, Core-Basisklasse mit `state`-Prüfung):
 * 1. Weiterleitung zu https://oauth.battle.net/authorize mit Scope `openid wow.profile`.
 * 2. Rückkehr mit `code`; Tausch gegen ein Benutzer-Token (Basic-Auth wie in Blizzards Dokumentation).
 * 3. `https://oauth.battle.net/userinfo` → Konto-ID; `/profile/user/wow` → Charaktere des Kontos im eingestellten Namespace.
 * 4. Speichern über CharacterStore::linkBattleNetAccount(); das Benutzer-Token wird nicht gespeichert.
 * 5. Aufbau der Kontoantwort ohne Werte festhalten (AccountProfileReport, ACP-Übersicht) und die Gildenzugehörigkeit
 *    abgleichen (GuildRosterSync), damit die Seite „Meine Charaktere“ sofort den Gildenrang zeigt.
 *
 * Kennwort (ab 0.22.0, Entscheidung des Inhabers 2026-12-25): Eine neue Verknüpfung setzt die Kennwortabfrage des Core
 * voraus (TReauthenticationCheck, wie bei der Verwaltung des zweiten Faktors: gilt danach 2 Stunden in dieser Sitzung);
 * Konten ohne Kennwort (`authData`) überspringt der Core. Geprüft wird vor der Weiterleitung zu Blizzard und noch einmal
 * vor dem Speichern, falls bei Blizzard ein anderes Konto gewählt wurde als das bisher verknüpfte. „Charaktere neu
 * einlesen“ mit demselben Konto fragt nicht nach dem Kennwort. Über jede neue Verknüpfung wird das Mitglied benachrichtigt.
 *
 * Redirect-URL für den Blizzard-API-Client: Link auf diesen Controller (Seite „Meine Charaktere“ zeigt ihn an).
 *
 * @license MIT
 */
final class LootAndOrderBattleNetAction extends AbstractOauth2AuthAction
{
    use TBattleNetOauth;
    use TReauthenticationCheck;

    public const SESSION_RESULT = 'de.pf90.lootandorder.roster.linkResult';

    #[\Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        if (!WCF::getUser()->userID) {
            throw new PermissionDeniedException();
        }
        if ($this->isEnabled() && !CharacterStore::hasAccount(WCF::getUser()->userID)) {
            $this->requestReauthentication($this->getCallbackUrl());
        }

        return parent::handle($request);
    }

    #[\Override]
    protected function getCallbackUrl(): string
    {
        return LinkHandler::getInstance()->getControllerLink(self::class);
    }

    #[\Override]
    protected function getUser(#[\SensitiveParameter] array $accessToken): OauthUser
    {
        $userInfo = $this->getApiClient()->getUserInfo($accessToken['access_token']);
        $accountID = self::getAccountID($userInfo);
        $profile = $this->readAccountProfile($accessToken['access_token']);

        return new OauthUser([
            '__id' => $accountID,
            // Pflichtfeld der Core-Klasse; ab 0.16.0 fester Wert, die BattleTag wird weder gelesen noch gespeichert
            '__username' => 'Battle.net',
            'characters' => $profile['characters'],
            'charactersComplete' => $profile['complete'],
            'wowAccountCount' => $profile['wowAccountCount'],
        ]);
    }

    #[\Override]
    protected function processUser(OauthUser $oauthUser): ResponseInterface
    {
        $userID = WCF::getUser()->userID;
        if (!$userID) {
            throw new PermissionDeniedException();
        }

        $region = BlizzardApiClient::getRegion();
        $linkedUserID = CharacterStore::getUserIDByAccount($region, $oauthUser->getId());
        // ab 0.16.0 auch, wenn das Konto als Anmeldung (authData) eines anderen Benutzers eingetragen ist (Plan 4.3)
        $authDataUserID = (int)User::getUserByAuthData(BattleNetLogin::getAuthData($region, $oauthUser->getId()))->userID;
        if (
            ($linkedUserID !== null && $linkedUserID !== $userID)
            || ($authDataUserID !== 0 && $authDataUserID !== $userID)
        ) {
            throw $this->getInUseException();
        }
        $isNewLink = $linkedUserID === null;
        if ($isNewLink) {
            // bei Blizzard wurde ein anderes Konto gewählt als das bisher verknüpfte: Ablauf nach dem Kennwort neu beginnen
            $this->requestReauthentication($this->getCallbackUrl());
        }

        try {
            $count = CharacterStore::linkBattleNetAccount(
                $userID,
                $region,
                $oauthUser->getId(),
                $oauthUser['characters'],
                \TIME_NOW,
                $oauthUser['charactersComplete']
            );
        } catch (AccountInUseException) {
            // ein anderer Benutzer hat dasselbe Konto seit der Prüfung oben verknüpft
            throw $this->getInUseException();
        }

        if ($isNewLink) {
            self::notify(WCF::getUser());
        }
        self::syncGuildAfterLink();

        WCF::getSession()->register(self::SESSION_RESULT, [
            'characters' => $count,
            // ab 0.21.0: bisherige Charaktere, die in der Antwort fehlten und trotzdem bleiben
            'kept' => \max(0, CharacterStore::countBattleNetCharacters($userID) - $count),
            'wowAccounts' => $oauthUser['wowAccountCount'],
        ]);

        return new RedirectResponse(
            LinkHandler::getInstance()->getControllerLink(LootAndOrderCharacterListPage::class)
        );
    }

    /**
     * Benachrichtigt das Mitglied über die neue Verknüpfung; ein Fehler dabei macht sie nicht rückgängig.
     */
    public static function notify(User $user): void
    {
        try {
            UserNotificationHandler::getInstance()->fireEvent(
                'linked',
                'de.pf90.lootandorder.roster.battleNetAccount',
                new LootAndOrderBattleNetAccountUserNotificationObject($user),
                [$user->userID],
                ['time' => \TIME_NOW]
            );
        } catch (\Throwable $e) {
            \wcf\functions\exception\logThrowable($e);
        }
    }

    private function getInUseException(): NamedUserException
    {
        return new NamedUserException(HtmlString::fromSafeHtml(
            WCF::getLanguage()->getDynamicVariable('wcf.lootandorder.battlenet.error.inUse')
        ));
    }
}
