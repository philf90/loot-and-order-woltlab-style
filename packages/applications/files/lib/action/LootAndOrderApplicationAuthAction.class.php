<?php

namespace wcf\action;

use GuzzleHttp\Psr7\Request;
use Laminas\Diactoros\Response\RedirectResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use wcf\data\lootandorder\application\Application;
use wcf\form\LootAndOrderApplicationForm;
use wcf\form\LootAndOrderApplicationStatusForm;
use wcf\system\exception\NamedUserException;
use wcf\system\exception\PermissionDeniedException;
use wcf\system\lootandorder\application\ApplicationRules;
use wcf\system\lootandorder\application\ApplicationService;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\CharacterData;
use wcf\system\request\LinkHandler;
use wcf\system\user\authentication\oauth\Success as OAuth2Success;
use wcf\system\user\authentication\oauth\User as OauthUser;
use wcf\system\WCF;
use wcf\util\HtmlString;
use wcf\util\JSON;

/**
 * Battle.net-Anmeldung für die Bewerbung, ohne Benutzerkonto (docs/application-concept.md §6.1, E2, E11).
 *
 * Ablauf wie die Verknüpfung im Roster-Paket (LootAndOrderBattleNetAction, Scope `openid wow.profile`, `state`-Prüfung
 * der Core-Basisklasse), aber auch für Gäste und ohne Speichern einer Verknüpfung:
 * 1. `/oauth/userinfo` → Konto-ID; gespeichert wird später nur ihr HMAC (ApplicationService::hashAccount()).
 * 2. Gibt es zu diesem Konto schon eine Bewerbung, wird ein neuer Link ausgestellt (der alte ist damit ungültig) und
 *    der Bewerber landet auf seiner Statusseite. Eine Bewerbung je Konto (E11). Ist sie schon in ein Benutzerkonto
 *    übernommen (E13, ab 0.2.0), gibt es keinen neuen Link: der Besitzer landet angemeldet auf der Statusseite, alle
 *    anderen erhalten den Hinweis, sich mit dem Konto anzumelden.
 *    Ohne Bewerbung, aber in der Wartezeit nach einer Ablehnung (F4, ab 0.4.0): Hinweis mit dem Datum.
 * 3. Sonst: `/profile/user/wow` → Charaktere des Kontos, gefiltert auf die Fraktion der Gilde (Gildenobjekt der API,
 *    Feld `faction.type`), in der Sitzung abgelegt; weiter zum Formular. Das Benutzer-Token wird nicht gespeichert.
 *
 * Redirect-URL für den Blizzard-API-Client: Link auf diesen Controller. Sie muss zusätzlich zur Redirect-URL des
 * Roster-Pakets im Blizzard-Entwicklerportal eingetragen sein (die Liste der Bewerbungen zeigt sie an).
 *
 * @license MIT
 */
final class LootAndOrderApplicationAuthAction extends AbstractOauth2AuthAction
{
    #[\Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        if (!WCF::getSession()->getPermission(Application::PERMISSION_APPLY)) {
            throw new PermissionDeniedException();
        }

        return parent::handle($request);
    }

    #[\Override]
    protected function getTokenEndpoint(): string
    {
        return BlizzardApiClient::getOauthTokenUrl();
    }

    #[\Override]
    protected function getAuthorizeUrl(): string
    {
        return BlizzardApiClient::getOauthAuthorizeUrl();
    }

    #[\Override]
    protected function getClientId(): string
    {
        return BlizzardApiClient::getClientId();
    }

    #[\Override]
    protected function getClientSecret(): string
    {
        return BlizzardApiClient::getClientSecret();
    }

    #[\Override]
    protected function getScope(): string
    {
        return 'openid wow.profile';
    }

    #[\Override]
    protected function getCallbackUrl(): string
    {
        return LinkHandler::getInstance()->getControllerLink(self::class);
    }

    #[\Override]
    protected function supportsState(): bool
    {
        return true;
    }

    #[\Override]
    protected function getProviderName(): string
    {
        return 'lootAndOrderApplication';
    }

    /**
     * Wie LootAndOrderBattleNetAction: Client-Authentifizierung per HTTP-Basic (Blizzard-Dokumentation).
     */
    #[\Override]
    protected function getAccessToken(OAuth2Success $auth2Success): array
    {
        $payload = [
            'grant_type' => 'authorization_code',
            'redirect_uri' => $this->getCallbackUrl(),
            'code' => $auth2Success->code,
        ];

        $request = new Request('POST', $this->getTokenEndpoint(), [
            'Accept' => 'application/json',
            'Authorization' => 'Basic ' . \base64_encode($this->getClientId() . ':' . $this->getClientSecret()),
            'Content-Type' => 'application/x-www-form-urlencoded',
        ], \http_build_query($payload, '', '&', \PHP_QUERY_RFC1738));

        try {
            $response = $this->getHttpClient()->send($request);
        } finally {
            $this->validateState($auth2Success);
        }

        try {
            $parsed = JSON::decode((string)$response->getBody());
        } catch (\Throwable) {
            // ohne Vorgänger: Meldung und Aufrufkette des Core enthalten den Anfang der Antwort und damit das Token
            throw new \Exception('Access token response is not valid JSON.');
        }
        if (!empty($parsed['error'])) {
            throw new \Exception(\sprintf("Access token response indicates an error: '%s'", $parsed['error']));
        }
        if (empty($parsed['access_token'])) {
            throw new \Exception("Access token response does not have the 'access_token' key.");
        }

        return $parsed;
    }

    #[\Override]
    protected function getUser(#[\SensitiveParameter] array $accessToken): OauthUser
    {
        $client = new BlizzardApiClient();
        $userInfo = $client->getUserInfo($accessToken['access_token']);

        $accountID = $userInfo['sub'] ?? ($userInfo['id'] ?? null);
        if (!\is_scalar($accountID) || (string)$accountID === '') {
            throw new \Exception('Battle.net userinfo without account id');
        }

        $accountHash = ApplicationService::hashAccount((string)$accountID);
        $characters = [];
        if (
            ApplicationService::findByAccountHash($accountHash) === null
            && ApplicationService::getReapplyTime($accountHash) === 0
        ) {
            $guild = $client->getGuild(BlizzardApiClient::getGuildSlug());
            $faction = \is_string($guild['faction']['type'] ?? null) ? $guild['faction']['type'] : '';
            if ($faction === '') {
                throw new NamedUserException(HtmlString::fromSafeHtml(
                    WCF::getLanguage()->getDynamicVariable('wcf.lootandorder.application.error.guildUnavailable')
                ));
            }

            $accountProfile = $client->getUserAccountProfile($accessToken['access_token']);
            $all = $accountProfile === null ? [] : CharacterData::fromAccountProfile($accountProfile);
            $characters = ApplicationRules::filterByFaction($all, $faction);
        }

        return new OauthUser([
            '__id' => $accountHash,
            // Pflichtfeld der Core-Klasse; die BattleTag wird nicht gespeichert
            '__username' => 'Battle.net',
            'characters' => $characters,
        ]);
    }

    #[\Override]
    protected function processUser(OauthUser $oauthUser): ResponseInterface
    {
        $accountHash = $oauthUser->getId();
        $application = ApplicationService::findByAccountHash($accountHash);
        if ($application !== null) {
            // übernommen (E13, E14): kein neuer Link; die Bewerbung ist nur noch über das Benutzerkonto erreichbar
            if ($application->isClaimed()) {
                WCF::getSession()->unregister(ApplicationService::SESSION_SELECTION);
                if ($application->userID && (int)$application->userID === (int)WCF::getUser()->userID) {
                    return new RedirectResponse(
                        LinkHandler::getInstance()->getControllerLink(LootAndOrderApplicationStatusForm::class)
                    );
                }

                throw new NamedUserException(HtmlString::fromSafeHtml(
                    WCF::getLanguage()->getDynamicVariable('wcf.lootandorder.application.claim.loginRequired')
                ));
            }

            $token = ApplicationService::renewToken($application);
            WCF::getSession()->unregister(ApplicationService::SESSION_SELECTION);
            ApplicationService::issueAccess($application->applicationID, $token);

            return new RedirectResponse(LinkHandler::getInstance()->getControllerLink(
                LootAndOrderApplicationStatusForm::class,
                ['id' => $application->applicationID]
            ));
        }

        // Wartezeit nach einer Ablehnung (F4, ab 0.4.0)
        $reapplyTime = ApplicationService::getReapplyTime($accountHash);
        if ($reapplyTime !== 0) {
            WCF::getSession()->unregister(ApplicationService::SESSION_SELECTION);
            throw new NamedUserException(HtmlString::fromSafeHtml(WCF::getLanguage()->getDynamicVariable(
                'wcf.lootandorder.application.error.reapply',
                ['reapplyTime' => $reapplyTime]
            )));
        }

        WCF::getSession()->register(ApplicationService::SESSION_SELECTION, [
            'accountHash' => $accountHash,
            'characters' => $oauthUser['characters'],
            'time' => \TIME_NOW,
        ]);

        return new RedirectResponse(
            LinkHandler::getInstance()->getControllerLink(LootAndOrderApplicationForm::class)
        );
    }
}
