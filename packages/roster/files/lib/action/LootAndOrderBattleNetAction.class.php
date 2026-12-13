<?php

namespace wcf\action;

use GuzzleHttp\Psr7\Request;
use Laminas\Diactoros\Response\RedirectResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use wcf\page\LootAndOrderCharacterListPage;
use wcf\system\exception\NamedUserException;
use wcf\system\exception\PermissionDeniedException;
use wcf\system\lootandorder\AccountProfileReport;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\CharacterData;
use wcf\system\lootandorder\CharacterStore;
use wcf\system\lootandorder\GuildMemberGroupSync;
use wcf\system\lootandorder\GuildRosterSync;
use wcf\system\request\LinkHandler;
use wcf\system\user\authentication\oauth\Success as OAuth2Success;
use wcf\system\user\authentication\oauth\User as OauthUser;
use wcf\system\WCF;
use wcf\util\HtmlString;
use wcf\util\JSON;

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
 * Redirect-URL für den Blizzard-API-Client: Link auf diesen Controller (Seite „Meine Charaktere“ zeigt ihn an).
 *
 * @license MIT
 */
final class LootAndOrderBattleNetAction extends AbstractOauth2AuthAction
{
    public const SESSION_RESULT = 'de.pf90.lootandorder.roster.linkResult';

    #[\Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        if (!WCF::getUser()->userID) {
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
        return 'lootAndOrderBattleNet';
    }

    /**
     * Wie die Basisklasse, aber Client-Authentifizierung per HTTP-Basic (Blizzard-Dokumentation) statt im Body.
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
            // wie in der Basisklasse: state erst nach dem Tausch prüfen, damit der Code verbraucht ist
            $this->validateState($auth2Success);
        }

        $parsed = JSON::decode((string)$response->getBody());
        if (!empty($parsed['error'])) {
            throw new \Exception(\sprintf("Access token response indicates an error: '%s'", $parsed['error']));
        }
        if (empty($parsed['access_token'])) {
            throw new \Exception("Access token response does not have the 'access_token' key.");
        }

        return $parsed;
    }

    #[\Override]
    protected function getUser(array $accessToken): OauthUser
    {
        $client = new BlizzardApiClient();
        $userInfo = $client->getUserInfo($accessToken['access_token']);

        $accountID = $userInfo['sub'] ?? ($userInfo['id'] ?? null);
        if (!\is_scalar($accountID) || (string)$accountID === '') {
            throw new \Exception('Battle.net userinfo without account id');
        }

        $accountProfile = $client->getUserAccountProfile($accessToken['access_token']);
        $characters = $accountProfile === null ? [] : CharacterData::fromAccountProfile($accountProfile);
        // vor linkBattleNetAccount(): Die gespeicherten Slugs stammen dann noch aus dem Gildenabgleich
        AccountProfileReport::save(
            $accountProfile,
            $characters,
            CharacterStore::getRosterSlugs(
                BlizzardApiClient::getRegion(),
                \array_column($characters, 'blizzardCharacterID')
            ),
            \TIME_NOW
        );

        return new OauthUser([
            '__id' => (string)$accountID,
            // Pflichtfeld der Core-Klasse; die BattleTag wird nicht gespeichert
            '__username' => \is_string($userInfo['battletag'] ?? null) && $userInfo['battletag'] !== ''
                ? $userInfo['battletag']
                : 'Battle.net',
            'characters' => $characters,
            'wowAccountCount' => \is_array($accountProfile['wow_accounts'] ?? null)
                ? \count($accountProfile['wow_accounts'])
                : 0,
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
        if ($linkedUserID !== null && $linkedUserID !== $userID) {
            throw new NamedUserException(HtmlString::fromSafeHtml(
                WCF::getLanguage()->getDynamicVariable('wcf.lootandorder.battlenet.error.inUse')
            ));
        }

        $characters = $oauthUser['characters'];
        $count = CharacterStore::linkBattleNetAccount($userID, $region, $oauthUser->getId(), $characters, \TIME_NOW);

        // Gildenabgleich: ein Abruf; API-Fehler stehen im Status, andere Fehler dürfen die Verknüpfung nicht verhindern
        try {
            GuildRosterSync::run();
        } catch (\Throwable $e) {
            \wcf\functions\exception\logThrowable($e);
        }
        // ab 0.15.0: Gruppe für Gildenmitglieder, auch wenn der Abruf scheitert (Charaktere mit Rang zählen sofort)
        GuildMemberGroupSync::runSafely();

        WCF::getSession()->register(self::SESSION_RESULT, [
            'characters' => $count,
            'wowAccounts' => $oauthUser['wowAccountCount'],
        ]);

        return new RedirectResponse(
            LinkHandler::getInstance()->getControllerLink(LootAndOrderCharacterListPage::class)
        );
    }
}
