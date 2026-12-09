<?php

namespace wcf\system\lootandorder;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\BadResponseException;
use GuzzleHttp\Psr7\Request;
use Psr\Http\Client\ClientExceptionInterface;
use wcf\system\io\HttpFactory;
use wcf\system\registry\RegistryHandler;
use wcf\util\JSON;
use wcf\util\StringUtil;

/**
 * Client für die Blizzard-API (WoW Forever).
 *
 * - App-Token per Client-Credentials (`POST https://oauth.battle.net/token`, Basic-Auth Client-ID/Secret, wie in
 *   Phase 2 geprüft: HTTP 200, `expires_in` 86 399 s); zwischengespeichert in der Registry bis 5 min vor Ablauf.
 * - Abrufe `GET https://{region}.api.blizzard.com{pfad}?namespace=…` mit Bearer-Token.
 * - HTTP 404 ist im Normalbetrieb häufig (unter Level 10, nie ausgeloggt, „Spieldaten teilen“ aus) und wird als
 *   `null` zurückgegeben, nicht als Fehler. Andere Fehler werfen eine BlizzardApiException.
 *
 * Region, Namespaces und Gildenslug kommen aus den ACP-Optionen (option.xml).
 *
 * @license MIT
 */
final class BlizzardApiClient
{
    private const REGISTRY_PACKAGE = 'de.pf90.lootandorder.roster';

    private const REGISTRY_TOKEN = 'appToken';

    private const OAUTH_HOST = 'https://oauth.battle.net';

    private const TIMEOUT = 10;

    private ClientInterface $httpClient;

    /**
     * Token dieser Anfrage (RegistryHandler::set() aktualisiert den eigenen Cache nicht, solange für das Paket noch kein
     * Registry-Eintrag geladen war; ohne diese Kopie holte ein zweiter Abruf in derselben Anfrage ein neues Token).
     */
    private static ?array $appToken = null;

    public static function isConfigured(): bool
    {
        return self::getClientId() !== '' && self::getClientSecret() !== '';
    }

    public static function getClientId(): string
    {
        return StringUtil::trim(\LOOTANDORDER_CLIENT_ID);
    }

    public static function getClientSecret(): string
    {
        return StringUtil::trim(\LOOTANDORDER_CLIENT_SECRET);
    }

    public static function getRegion(): string
    {
        $region = StringUtil::trim(\LOOTANDORDER_REGION);

        return \in_array($region, ['eu', 'us', 'kr', 'tw'], true) ? $region : 'eu';
    }

    public static function getProfileNamespace(): string
    {
        return StringUtil::trim(\LOOTANDORDER_NAMESPACE_PROFILE);
    }

    public static function getStaticNamespace(): string
    {
        return StringUtil::trim(\LOOTANDORDER_NAMESPACE_STATIC);
    }

    public static function getGuildSlug(): string
    {
        return StringUtil::trim(\LOOTANDORDER_GUILD_SLUG);
    }

    public static function getOauthAuthorizeUrl(): string
    {
        return self::OAUTH_HOST . '/authorize';
    }

    public static function getOauthTokenUrl(): string
    {
        return self::OAUTH_HOST . '/token';
    }

    public function getApiBaseUrl(): string
    {
        return \sprintf('https://%s.api.blizzard.com', self::getRegion());
    }

    /**
     * Gildenobjekt `/data/wow/guild/{slug}`; null bei 404.
     */
    public function getGuild(string $guildSlug): ?array
    {
        return $this->getWithAppToken('/data/wow/guild/' . \rawurlencode($guildSlug), self::getProfileNamespace());
    }

    /**
     * Roster `/data/wow/guild/{slug}/roster`; null bei 404.
     */
    public function getGuildRoster(string $guildSlug): ?array
    {
        return $this->getWithAppToken(
            '/data/wow/guild/' . \rawurlencode($guildSlug) . '/roster',
            self::getProfileNamespace()
        );
    }

    /**
     * Charakterprofil `/profile/wow/character/{slug}`; null bei 404.
     */
    public function getCharacterProfile(string $slug): ?array
    {
        return $this->getWithAppToken('/profile/wow/character/' . \rawurlencode($slug), self::getProfileNamespace());
    }

    /**
     * Status `/profile/wow/character/{slug}/status` (`id`, `is_valid`); null bei 404.
     */
    public function getCharacterStatus(string $slug): ?array
    {
        return $this->getWithAppToken(
            '/profile/wow/character/' . \rawurlencode($slug) . '/status',
            self::getProfileNamespace()
        );
    }

    /**
     * Kontoübersicht `/profile/user/wow` mit dem Token des Benutzers (Scope `wow.profile`); null bei 404
     * (Konto ohne Charaktere in diesem Namespace).
     */
    public function getUserAccountProfile(string $userAccessToken): ?array
    {
        return $this->get('/profile/user/wow', self::getProfileNamespace(), $userAccessToken);
    }

    /**
     * Konto-Information `https://oauth.battle.net/userinfo` (Scope `openid`): `sub`/`id`, `battletag`.
     */
    public function getUserInfo(string $userAccessToken): array
    {
        $data = $this->request(new Request('GET', self::OAUTH_HOST . '/userinfo', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $userAccessToken,
        ]));
        if ($data === null) {
            throw new BlizzardApiException('userinfo returned 404');
        }

        return $data;
    }

    private function getWithAppToken(string $path, string $namespace): ?array
    {
        return $this->get($path, $namespace, $this->getAppToken());
    }

    private function get(string $path, string $namespace, string $accessToken): ?array
    {
        $url = $this->getApiBaseUrl() . $path . '?' . \http_build_query(['namespace' => $namespace], '', '&');

        return $this->request(new Request('GET', $url, [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $accessToken,
        ]));
    }

    /**
     * App-Token aus der Registry oder neu per Client-Credentials.
     */
    public function getAppToken(): string
    {
        $cached = self::$appToken !== null
            ? JSON::encode(self::$appToken)
            : RegistryHandler::getInstance()->get(self::REGISTRY_PACKAGE, self::REGISTRY_TOKEN);
        if ($cached !== null) {
            try {
                $data = JSON::decode($cached, true);
            } catch (\Throwable) {
                // kaputter Eintrag: wie kein Eintrag behandeln, sonst schlüge jeder Abruf bis zum Löschen fehl
                $data = null;
            }
            if (
                \is_array($data)
                && isset($data['token'], $data['expires'], $data['clientId'])
                && $data['clientId'] === \hash('sha256', self::getClientId())
                && $data['expires'] > \TIME_NOW + 300
            ) {
                return $data['token'];
            }
        }

        if (!self::isConfigured()) {
            throw new BlizzardApiException('Blizzard API client is not configured');
        }

        $data = $this->request(new Request('POST', self::getOauthTokenUrl(), [
            'Accept' => 'application/json',
            'Authorization' => 'Basic ' . \base64_encode(self::getClientId() . ':' . self::getClientSecret()),
            'Content-Type' => 'application/x-www-form-urlencoded',
        ], 'grant_type=client_credentials'));
        if ($data === null || empty($data['access_token']) || !\is_string($data['access_token'])) {
            throw new BlizzardApiException('Token response without access_token');
        }

        $expiresIn = isset($data['expires_in']) && \is_int($data['expires_in']) ? $data['expires_in'] : 3600;
        self::$appToken = [
            'token' => $data['access_token'],
            'expires' => \TIME_NOW + $expiresIn,
            // Wechsel des API-Clients im ACP verwirft das gespeicherte Token
            'clientId' => \hash('sha256', self::getClientId()),
        ];
        RegistryHandler::getInstance()->set(self::REGISTRY_PACKAGE, self::REGISTRY_TOKEN, JSON::encode(self::$appToken));

        return $data['access_token'];
    }

    /**
     * Führt die Anfrage aus; 404 → null, andere Fehler → BlizzardApiException (ohne Token im Text). Bei HTTP-Fehlern
     * (4xx und 5xx) nur Status, Methode und URL ohne Query, nicht die Antwort des Servers.
     */
    private function request(Request $request): ?array
    {
        try {
            $response = $this->getHttpClient()->send($request);
        } catch (BadResponseException $e) {
            if ($e->getResponse()->getStatusCode() === 404) {
                return null;
            }

            throw new BlizzardApiException(\sprintf(
                'HTTP %d for %s %s',
                $e->getResponse()->getStatusCode(),
                $request->getMethod(),
                $request->getUri()->withQuery('')
            ), 0, $e);
        } catch (ClientExceptionInterface $e) {
            throw new BlizzardApiException(\sprintf(
                'Request failed for %s %s: %s',
                $request->getMethod(),
                $request->getUri()->withQuery(''),
                $e->getMessage()
            ), 0, $e);
        }

        try {
            $data = JSON::decode((string)$response->getBody(), true);
        } catch (\Throwable $e) {
            throw new BlizzardApiException('Invalid JSON from ' . $request->getUri()->withQuery(''), 0, $e);
        }

        return \is_array($data) ? $data : null;
    }

    private function getHttpClient(): ClientInterface
    {
        if (!isset($this->httpClient)) {
            $this->httpClient = HttpFactory::makeClientWithTimeout(self::TIMEOUT);
        }

        return $this->httpClient;
    }
}
