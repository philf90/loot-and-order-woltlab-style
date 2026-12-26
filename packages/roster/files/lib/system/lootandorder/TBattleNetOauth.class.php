<?php

namespace wcf\system\lootandorder;

use GuzzleHttp\Psr7\Request;
use wcf\system\lootandorder\login\BattleNetLogin;
use wcf\system\user\authentication\oauth\Success as OAuth2Success;
use wcf\util\JSON;

/**
 * Gemeinsamer OAuth-Teil für Aktionen, die von `AbstractOauth2AuthAction` erben und Battle.net mit dem Client des
 * Rosters ansprechen (Verknüpfung `LootAndOrderBattleNetAction`, Anmeldung `LootAndOrderBattleNetAuthAction` ab
 * 0.16.0, im Bewerbungspaket `LootAndOrderApplicationAuthAction` ab 0.26.0). Bis 0.15.0 stand derselbe Code in der Verknüpfung.
 *
 * Ablauf: Authorization Code mit `state`-Prüfung der Core-Basisklasse; Token-Tausch mit Client-Authentifizierung per
 * HTTP-Basic (Blizzard-Dokumentation) statt im Body.
 *
 * @license MIT
 */
trait TBattleNetOauth
{
    private BlizzardApiClient $apiClient;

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
    protected function supportsState(): bool
    {
        return true;
    }

    #[\Override]
    protected function getProviderName(): string
    {
        return BattleNetLogin::PROVIDER;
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

    /**
     * API-Client für userinfo und Kontoprofil (eigene Instanz je Aktion; Tests setzen sie per Reflection).
     */
    protected function getApiClient(): BlizzardApiClient
    {
        if (!isset($this->apiClient)) {
            $this->apiClient = new BlizzardApiClient();
        }

        return $this->apiClient;
    }

    /**
     * Konto-ID aus der Antwort von /oauth/userinfo (`sub`, sonst `id`).
     */
    protected static function getAccountID(array $userInfo): string
    {
        $accountID = $userInfo['sub'] ?? ($userInfo['id'] ?? null);
        if (!\is_scalar($accountID) || (string)$accountID === '') {
            throw new \Exception('Battle.net userinfo without account id');
        }

        return (string)$accountID;
    }

    /**
     * Charaktere des Kontos und Aufbau der Kontoantwort ohne Werte (AccountProfileReport, ACP-Übersicht).
     *
     * @return array{characters: list<array>, complete: bool, wowAccountCount: int} `complete` siehe
     *         CharacterData::isCompleteAccountProfile()
     */
    protected function readAccountProfile(#[\SensitiveParameter] string $userAccessToken): array
    {
        $accountProfile = $this->getApiClient()->getUserAccountProfile($userAccessToken);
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

        return [
            'characters' => $characters,
            'complete' => CharacterData::isCompleteAccountProfile($accountProfile, $characters),
            'wowAccountCount' => \is_array($accountProfile['wow_accounts'] ?? null)
                ? \count($accountProfile['wow_accounts'])
                : 0,
        ];
    }

    /**
     * Gildenabgleich (ein Abruf; API-Fehler stehen im Status, andere Fehler dürfen den Ablauf nicht verhindern) und
     * danach die Gruppe für Gildenmitglieder (ab 0.15.0; auch wenn der Abruf scheitert, Charaktere mit Rang zählen
     * sofort). Öffentlich für den Listener der Registrierung.
     */
    public static function syncGuildAfterLink(): void
    {
        try {
            GuildRosterSync::run();
        } catch (\Throwable $e) {
            \wcf\functions\exception\logThrowable($e);
        }
        GuildMemberGroupSync::runSafely();
    }
}
