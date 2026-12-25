<?php

namespace wcf\action;

use Laminas\Diactoros\Response\RedirectResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use wcf\data\user\User;
use wcf\event\user\authentication\UserLoggedIn;
use wcf\form\RegisterForm;
use wcf\page\LootAndOrderCharacterListPage;
use wcf\system\event\EventHandler;
use wcf\system\exception\NamedUserException;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\CharacterStore;
use wcf\system\lootandorder\login\BattleNetLogin;
use wcf\system\lootandorder\login\LoginResponseReport;
use wcf\system\lootandorder\TBattleNetOauth;
use wcf\system\request\LinkHandler;
use wcf\system\user\authentication\LoginRedirect;
use wcf\system\user\authentication\oauth\User as OauthUser;
use wcf\system\WCF;
use wcf\util\HtmlString;
use wcf\util\UserRegistrationUtil;
use wcf\util\UserUtil;

/**
 * Anmeldung und Registrierung mit Battle.net für Gäste (E7, Roster 0.16.0, `docs/battlenet-login-plan.md` 4.2).
 *
 * Ablauf: OAuth wie die Verknüpfung (TBattleNetOauth), dann Zuordnung nach BattleNetLogin::resolve():
 * - Modell A (`authData`) oder Modell B (Roster-Verknüpfung, nur bei eingeschalteter Option, nicht für Administratoren
 *   und Konten mit zweitem Faktor): anmelden wie der Core (`changeUser`, Ereignis `UserLoggedIn`); die Charakterliste
 *   wird aufgefrischt, wenn das Konto im Roster mit diesem Benutzer verknüpft ist.
 * - unbekannt: Registrierung des Core mit vorgeschlagenem Benutzernamen (D5), ohne E-Mail, ohne Passwort, ohne
 *   Captcha. `authData`, Verknüpfung und Charaktere setzt `LootAndOrderBattleNetRegisterListener`.
 *
 * Angemeldete Benutzer werden zu „Meine Charaktere“ geleitet (dort ist die Verknüpfung). Der Anbietername
 * `lootAndOrderBattleNet` passt zu diesem Controller (`LostPasswordForm` leitet Konten mit `authData` hierher).
 * Benutzer-Token, BattleTag und Werte der Antworten werden nicht gespeichert (die BattleTag liegt ab 0.16.2 nur für
 * die Anzeige auf der Registrierungsseite in der Sitzung); LoginResponseReport hält nur Feldnamen
 * und Typen fest (4.8).
 *
 * Redirect-URL für den Blizzard-API-Client: Link auf diesen Controller (Beschreibung der Option „Client-ID“).
 *
 * @license MIT
 */
final class LootAndOrderBattleNetAuthAction extends AbstractOauth2AuthAction
{
    use TBattleNetOauth;

    public const AVAILABLE_DURING_OFFLINE_MODE = true;

    #[\Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        if (WCF::getUser()->userID) {
            return new RedirectResponse(
                LinkHandler::getInstance()->getControllerLink(LootAndOrderCharacterListPage::class)
            );
        }

        return parent::handle($request);
    }

    /**
     * Ob neue Registrierungen und die Anmeldung über die Roster-Verknüpfung erlaubt sind (Option, Vorgabe aus).
     * Konten aus Modell A melden sich auch bei ausgeschalteter Option an.
     */
    public static function isLoginEnabled(): bool
    {
        return \defined('LOOTANDORDER_BATTLENET_LOGIN')
            && \LOOTANDORDER_BATTLENET_LOGIN
            && BlizzardApiClient::isConfigured();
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
        // nur Feldnamen und Typen (4.8)
        LoginResponseReport::save(
            $userInfo,
            BattleNetLogin::decodeIdTokenPayload($accessToken['id_token'] ?? null),
            \array_key_exists('id_token', $accessToken),
            \TIME_NOW
        );
        $accountID = self::getAccountID($userInfo);
        try {
            $profile = $this->readAccountProfile($accessToken['access_token']);
        } catch (\Throwable $e) {
            // ab 0.21.0: Blizzard hat die Person bestätigt, nur die Charakterliste fehlt. Sie gilt als unbekannt
            // (nichts wird übernommen oder entfernt) und wird bei der nächsten Anmeldung gelesen
            \wcf\functions\exception\logThrowable($e);
            $profile = null;
        }

        return new OauthUser([
            '__id' => $accountID,
            // Pflichtfeld der Core-Klasse; fester Wert (die BattleTag ist kein Benutzername, D5)
            '__username' => 'Battle.net',
            'characters' => $profile['characters'] ?? [],
            'charactersComplete' => $profile['complete'] ?? false,
            'charactersKnown' => $profile !== null,
            // ab 0.16.2 nur zur Anzeige auf der Registrierungsseite; liegt in der Sitzung, nicht im Benutzerkonto
            'battleTag' => BattleNetLogin::displayBattleTag($userInfo['battletag'] ?? null),
        ]);
    }

    #[\Override]
    protected function processUser(OauthUser $oauthUser): ResponseInterface
    {
        $region = BlizzardApiClient::getRegion();
        $accountID = $oauthUser->getId();

        $authDataUser = User::getUserByAuthData(BattleNetLogin::getAuthData($region, $accountID));
        $rosterUserID = CharacterStore::getUserIDByAccount($region, $accountID);
        $rosterUser = null;
        if ($rosterUserID !== null) {
            $user = new User($rosterUserID);
            if ($user->userID) {
                $rosterUser = [
                    'userID' => (int)$user->userID,
                    'administrative' => $user->hasAdministrativeAccess(),
                    'multifactor' => (bool)$user->multifactorActive,
                ];
            }
        }

        $decision = BattleNetLogin::resolve(self::isLoginEnabled(), (int)$authDataUser->userID, $rosterUser);
        switch ($decision['result']) {
            case BattleNetLogin::LOGIN:
                return $this->login(
                    $authDataUser->userID ? $authDataUser : new User($decision['userID']),
                    $rosterUserID,
                    $oauthUser
                );

            case BattleNetLogin::REGISTER:
                return $this->redirectToRegistration($oauthUser);

            case BattleNetLogin::EXCLUDED:
                throw new NamedUserException(HtmlString::fromSafeHtml(
                    WCF::getLanguage()->getDynamicVariable('wcf.user.3rdparty.lootAndOrderBattleNet.login.error.excluded')
                ));

            default:
                throw new NamedUserException(HtmlString::fromSafeHtml(
                    WCF::getLanguage()->getDynamicVariable('wcf.user.3rdparty.lootAndOrderBattleNet.login.error.disabled')
                ));
        }
    }

    private function login(User $user, ?int $rosterUserID, OauthUser $oauthUser): ResponseInterface
    {
        if ($oauthUser['charactersKnown'] && BattleNetLogin::shouldRefreshLink((int)$user->userID, $rosterUserID)) {
            try {
                CharacterStore::linkBattleNetAccount(
                    (int)$user->userID,
                    BlizzardApiClient::getRegion(),
                    $oauthUser->getId(),
                    $oauthUser['characters'],
                    \TIME_NOW,
                    $oauthUser['charactersComplete']
                );
                self::syncGuildAfterLink();
            } catch (\Throwable $e) {
                // Auffrischen ist Beiwerk; die Anmeldung soll daran nicht scheitern
                \wcf\functions\exception\logThrowable($e);
            }
        }

        // wie AbstractOauth2AuthAction::processUser()
        WCF::getSession()->changeUser($user);
        WCF::getSession()->update();
        EventHandler::getInstance()->fire(new UserLoggedIn($user));

        return new RedirectResponse(LoginRedirect::getUrl());
    }

    #[\Override]
    protected function redirectToRegistration(OauthUser $oauthUser): ResponseInterface
    {
        $region = BlizzardApiClient::getRegion();
        $characters = $oauthUser['characters'];
        $username = BattleNetLogin::suggestUsername(
            $characters,
            CharacterStore::getGuildCharacterIDs($region, \array_column($characters, 'blizzardCharacterID')),
            static fn (string $name): bool => UserRegistrationUtil::isValidUsername($name)
                && UserUtil::isAvailableUsername($name)
        );

        $session = WCF::getSession();
        $session->register('__3rdPartyProvider', $this->getProviderName());
        $session->register('__oauthUser', $oauthUser);
        if ($username !== '') {
            $session->register('__username', $username);
        } else {
            $session->unregister('__username');
        }
        // Battle.net liefert keine Adresse (Befund 7): die Aktivierung folgt den Einstellungen des Forums
        $session->unregister('__email');
        // wie der Core: Wer sich zuerst bei einem externen Konto anmeldet, gilt nicht als Bot
        $session->register('noRegistrationCaptcha', true);
        $session->update();

        return new RedirectResponse(LinkHandler::getInstance()->getControllerLink(RegisterForm::class));
    }
}
