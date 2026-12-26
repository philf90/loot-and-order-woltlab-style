<?php

namespace wcf\system\lootandorder;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\BadResponseException;
use GuzzleHttp\Promise\Utils;
use GuzzleHttp\Psr7\DroppingStream;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Utils as Psr7Utils;
use GuzzleHttp\RequestOptions;
use Psr\Http\Message\ResponseInterface;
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
 * - Drosselung (ab 0.22.0): Antwortet Blizzard mit HTTP 429 (oder 503 mit `Retry-After`), geht bis zum genannten
 *   Zeitpunkt keine weitere Anfrage hinaus; auch andere Aufrufe des Forums warten (Registry). Laut Blizzard gelten
 *   36 000 Anfragen je Stunde und 100 je Sekunde, 429 „for the remainder of the second“; `Retry-After` ist dort nicht
 *   beschrieben, ohne die Angabe gilt deshalb THROTTLE_DEFAULT (docs/roster-package.md, Version 0.22.0). Ausgenommen ist
 *   nur `/userinfo` (anderer Server, Anmeldung mit Battle.net).
 *
 * Region, Namespaces und Gildenslug kommen aus den ACP-Optionen (option.xml).
 *
 * @license MIT
 */
final class BlizzardApiClient
{
    private const REGISTRY_PACKAGE = 'de.pf90.lootandorder.roster';

    private const REGISTRY_TOKEN = 'appToken';

    private const REGISTRY_THROTTLE = 'throttledUntil';

    private const OAUTH_HOST = 'https://oauth.battle.net';

    private const TIMEOUT = 10;

    /**
     * Unterseiten eines Charakterprofils, die die Armory abruft (alle in Forever mit HTTP 200 geprüft, 2026-12-10).
     */
    public const CHARACTER_RESOURCES = [
        'equipment' => 'equipment',
        'media' => 'character-media',
        'statistics' => 'statistics',
        'pvp' => 'pvp-summary',
        'specializations' => 'specializations',
        'professions' => 'professions',
        'mounts' => 'collections/mounts',
    ];

    /**
     * Höchstgröße eines heruntergeladenen Bildes (Ganzkörperbild 1600 × 1200 PNG: 333 954 B gemessen).
     */
    public const MAX_IMAGE_SIZE = 4 * 1024 * 1024;

    /**
     * Höchstzahl an Bildpunkten (ab 0.22.0): GD braucht je Punkt mindestens 4 Byte, eine kleine Datei kann also sehr viel
     * Speicher belegen. Das Ganzkörperbild hat 1600 × 1200 = 1,92 Millionen.
     */
    public const MAX_IMAGE_PIXELS = 8_000_000;

    /**
     * Wartezeit nach HTTP 429 ohne (lesbares) `Retry-After` und Obergrenze für die Angabe des Servers, in Sekunden.
     */
    public const THROTTLE_DEFAULT = 60;

    public const THROTTLE_MAX = 86400;

    private ClientInterface $httpClient;

    /**
     * Token dieser Anfrage (RegistryHandler::set() aktualisiert den eigenen Cache nicht, solange für das Paket noch kein
     * Registry-Eintrag geladen war; ohne diese Kopie holte ein zweiter Abruf in derselben Anfrage ein neues Token).
     */
    private static ?array $appToken = null;

    /**
     * Ende der Drosselung, in dieser Anfrage gesetzt (aus demselben Grund wie bei $appToken); null = Registry fragen.
     */
    private static ?int $throttledUntil = null;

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
     * Charakterprofil `/profile/wow/character/{slug}`; null bei 404. $locale (z. B. `de_DE`) nur für Texte (Armory);
     * ohne Angabe wie bisher alle Sprachen.
     */
    public function getCharacterProfile(string $slug, ?string $locale = null): ?array
    {
        return $this->request($this->buildGet(
            '/profile/wow/character/' . \rawurlencode($slug),
            self::getProfileNamespace(),
            $this->getAppToken(),
            $locale
        ));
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
     * Mehrere Unterseiten eines Charakterprofils gleichzeitig (`/profile/wow/character/{slug}/{unterseite}`), Schlüssel
     * aus CHARACTER_RESOURCES; null je Unterseite bei 404. Ein anderer Fehler bei einer Unterseite wirft eine
     * BlizzardApiException (erst nach Abschluss aller Anfragen).
     *
     * @param list<string> $keys Schlüssel aus CHARACTER_RESOURCES
     * @param ?string $locale Sprache der Texte (z. B. `de_DE`), ohne Angabe alle Sprachen je Text
     * @return array<string, ?array>
     */
    public function getCharacterResources(string $slug, array $keys, ?string $locale = null): array
    {
        $token = $this->getAppToken();
        $requests = [];
        foreach ($keys as $key) {
            if (!isset(self::CHARACTER_RESOURCES[$key])) {
                throw new \InvalidArgumentException("Unknown character resource '{$key}'");
            }
            $requests[$key] = $this->buildGet(
                '/profile/wow/character/' . \rawurlencode($slug) . '/' . self::CHARACTER_RESOURCES[$key],
                self::getProfileNamespace(),
                $token,
                $locale
            );
        }

        return $this->requestMany($requests);
    }

    /**
     * Medien mehrerer Items gleichzeitig (`/data/wow/media/item/{id}`, statischer Namespace); null je Item bei 404.
     *
     * @param list<int> $mediaIDs
     * @param ?array<int, BlizzardApiException> $errors siehe requestMany(), ab 0.22.0
     * @return array<int, ?array>
     */
    public function getItemMedia(array $mediaIDs, ?array &$errors = null): array
    {
        $collect = \func_num_args() > 1;
        $token = $this->getAppToken();
        $requests = [];
        foreach ($mediaIDs as $mediaID) {
            $requests[(int)$mediaID] = $this->buildGet('/data/wow/media/item/' . (int)$mediaID, self::getStaticNamespace(), $token);
        }
        $result = $this->requestMany($requests, $errors);
        if ($errors !== [] && !$collect) {
            throw self::getMainError($errors);
        }

        return $result;
    }

    /**
     * Mehrere Rezepte gleichzeitig (`/data/wow/recipe/{id}`, statischer Namespace, in der angegebenen Sprache; Felder
     * geprüft 2026-12-11 an 197 Antworten, tests/fixtures/blizzard-forever/recipes-de.json); null je Rezept bei 404.
     * Ein anderer Fehler wirft eine BlizzardApiException (erst nach Abschluss aller Anfragen). Seit 0.11.0.
     *
     * @param list<int> $recipeIDs
     * @param ?array<int, BlizzardApiException> $errors siehe requestMany(), ab 0.22.0
     * @return array<int, ?array>
     */
    public function getRecipes(array $recipeIDs, string $locale, ?array &$errors = null): array
    {
        $collect = \func_num_args() > 2;
        $token = $this->getAppToken();
        $requests = [];
        foreach ($recipeIDs as $recipeID) {
            $requests[(int)$recipeID] = $this->buildGet(
                '/data/wow/recipe/' . (int)$recipeID,
                self::getStaticNamespace(),
                $token,
                $locale
            );
        }
        $result = $this->requestMany($requests, $errors);
        if ($errors !== [] && !$collect) {
            throw self::getMainError($errors);
        }

        return $result;
    }

    /**
     * Mehrere Gegenstände gleichzeitig (`/data/wow/item/{id}`, statischer Namespace, in der angegebenen Sprache; der
     * Tooltip steht in `preview_item` im selben Aufbau wie die Items aus `/equipment`, geprüft 2026-12-14 an den
     * hergestellten Gegenständen 2679, 2849 und 3577, docs/blizzard-api-forever.md §5); null je Gegenstand bei 404.
     * Ein anderer Fehler wirft eine BlizzardApiException (erst nach Abschluss aller Anfragen). Seit 0.18.0.
     *
     * @param list<int> $itemIDs
     * @param ?array<int, BlizzardApiException> $errors siehe requestMany(), ab 0.22.0
     * @return array<int, ?array>
     */
    public function getItems(array $itemIDs, string $locale, ?array &$errors = null): array
    {
        $collect = \func_num_args() > 2;
        $token = $this->getAppToken();
        $requests = [];
        foreach ($itemIDs as $itemID) {
            $requests[(int)$itemID] = $this->buildGet(
                '/data/wow/item/' . (int)$itemID,
                self::getStaticNamespace(),
                $token,
                $locale
            );
        }
        $result = $this->requestMany($requests, $errors);
        if ($errors !== [] && !$collect) {
            throw self::getMainError($errors);
        }

        return $result;
    }

    /**
     * Medien mehrerer Klassen gleichzeitig (`/data/wow/media/playable-class/{id}`, statischer Namespace; Symbol unter
     * `assets[key=icon]`, geprüft 2026-12-11 für alle 9 Klassen von WoW Forever); null je Klasse bei 404. Seit 0.8.4.
     *
     * @param list<int> $classIDs
     * @return array<int, ?array>
     */
    public function getPlayableClassMedia(array $classIDs): array
    {
        $token = $this->getAppToken();
        $requests = [];
        foreach ($classIDs as $classID) {
            $requests[(int)$classID] = $this->buildGet(
                '/data/wow/media/playable-class/' . (int)$classID,
                self::getStaticNamespace(),
                $token
            );
        }

        return $this->requestMany($requests);
    }

    /**
     * Medien mehrerer Spezialisierungen gleichzeitig (`/data/wow/media/playable-specialization/{id}`, statischer
     * Namespace; Symbol unter `assets[key=icon]`, geprüft 2026-12-18 für alle 27 Spezialisierungen von WoW Forever:
     * je HTTP 200, JPEG 56 × 56); null je Spezialisierung bei 404. Seit 0.20.0.
     *
     * @param list<int> $specializationIDs
     * @return array<int, ?array>
     */
    public function getPlayableSpecializationMedia(array $specializationIDs): array
    {
        $token = $this->getAppToken();
        $requests = [];
        foreach ($specializationIDs as $specializationID) {
            $requests[(int)$specializationID] = $this->buildGet(
                '/data/wow/media/playable-specialization/' . (int)$specializationID,
                self::getStaticNamespace(),
                $token
            );
        }

        return $this->requestMany($requests);
    }

    /**
     * Medien mehrerer Berufe gleichzeitig (`/data/wow/media/profession/{id}`, statischer Namespace; Symbol unter
     * `assets[key=icon]`, geprüft 2026-12-26 für alle 12 Berufe von WoW Forever: je HTTP 200); null je Beruf bei 404.
     * Seit 0.25.0.
     *
     * @param list<int> $professionIDs
     * @return array<int, ?array>
     */
    public function getProfessionMedia(array $professionIDs): array
    {
        $token = $this->getAppToken();
        $requests = [];
        foreach ($professionIDs as $professionID) {
            $requests[(int)$professionID] = $this->buildGet(
                '/data/wow/media/profession/' . (int)$professionID,
                self::getStaticNamespace(),
                $token
            );
        }

        return $this->requestMany($requests);
    }

    /**
     * Zeitpunkt, bis zu dem Blizzard diesen API-Client drosselt, sonst null (ab 0.22.0).
     */
    public static function getThrottledUntil(?int $time = null): ?int
    {
        $until = self::$throttledUntil
            ?? (int)RegistryHandler::getInstance()->get(self::REGISTRY_PACKAGE, self::REGISTRY_THROTTLE);

        return $until > ($time ?? \time()) ? $until : null;
    }

    /**
     * Wirft, solange Blizzard drosselt; steht vor jeder Anfrage außer `/userinfo`.
     */
    private static function assertNotThrottled(): void
    {
        $until = self::getThrottledUntil();
        if ($until !== null) {
            throw new BlizzardApiException('Throttled by Blizzard until ' . \gmdate('Y-m-d H:i:s', $until) . ' UTC', 0, null, $until);
        }
    }

    /**
     * Ende der Drosselung laut Antwort oder null, wenn sie keine meldet.
     */
    private static function readThrottle(ResponseInterface $response, int $time): ?int
    {
        $status = $response->getStatusCode();
        $header = \trim($response->getHeaderLine('Retry-After'));
        if ($status !== 429 && ($status !== 503 || $header === '')) {
            return null;
        }

        // Sekunden oder HTTP-Datum (RFC 9110 §10.2.3)
        if (\preg_match('~^\d{1,9}$~', $header)) {
            $seconds = (int)$header;
        } else {
            $date = $header !== '' ? \strtotime($header) : false;
            $seconds = $date !== false ? $date - $time : self::THROTTLE_DEFAULT;
        }

        return $time + \max(1, \min($seconds, self::THROTTLE_MAX));
    }

    /**
     * Merkt eine Drosselung für diese und alle folgenden Anfragen des Forums (eine längere bleibt bestehen).
     */
    private static function saveThrottle(int $until): void
    {
        $until = \max($until, self::getThrottledUntil() ?? 0);
        self::$throttledUntil = $until;
        RegistryHandler::getInstance()->set(self::REGISTRY_PACKAGE, self::REGISTRY_THROTTLE, (string)$until);
    }

    /**
     * Lädt Bilder von Blizzards Bildserver (nur Adressen, die ArmoryData::isRenderUrl() erlaubt), gleichzeitig.
     * Ergebnis je Adresse: Bytes und MIME-Typ (nur PNG, JPEG, WebP; geprüft mit getimagesizefromstring) oder null
     * bei 404, zu großer oder ungültiger Antwort. Andere HTTP-Fehler werfen eine BlizzardApiException.
     *
     * Ab 0.22.0: Der Abruf endet, sobald MAX_IMAGE_SIZE überschritten ist (nach dem Kopf `Content-Length`, sonst beim
     * Empfang), statt das Bild erst ganz zu laden; Weiterleitungen werden nicht verfolgt.
     *
     * @param list<string> $urls
     * @param ?array<string, BlizzardApiException> $errors wenn übergeben, stehen die Fehler hier je Adresse, statt den
     *        ersten zu werfen (die übrigen Bilder bleiben nutzbar)
     * @return array<string, ?array{data: string, mimeType: string, width: int, height: int}>
     */
    public function downloadImages(array $urls, ?array &$errors = null): array
    {
        $collect = \func_num_args() > 1;
        $errors = [];
        self::assertNotThrottled();

        $promises = $sinks = $tooLarge = [];
        foreach (\array_unique($urls) as $url) {
            if (!ArmoryData::isRenderUrl($url)) {
                throw new \InvalidArgumentException('Refusing to download an image from an unexpected host');
            }
            // nimmt ein Byte mehr als erlaubt an; danach meldet der Puffer weniger geschriebene Bytes, und cURL bricht ab
            $sinks[$url] = new DroppingStream(Psr7Utils::streamFor(''), self::MAX_IMAGE_SIZE + 1);
            $promises[$url] = $this->getHttpClient()->sendAsync(new Request('GET', $url, ['Accept' => 'image/*']), [
                RequestOptions::ALLOW_REDIRECTS => false,
                RequestOptions::SINK => $sinks[$url],
                RequestOptions::ON_HEADERS => static function (ResponseInterface $response) use ($url, &$tooLarge): void {
                    if ((int)$response->getHeaderLine('Content-Length') > self::MAX_IMAGE_SIZE) {
                        $tooLarge[$url] = true;

                        throw new \RuntimeException('Image too large');
                    }
                },
            ]);
        }

        $result = [];
        foreach (Utils::settle($promises)->wait() as $url => $outcome) {
            if (isset($tooLarge[$url]) || $sinks[$url]->getSize() > self::MAX_IMAGE_SIZE) {
                $result[$url] = null;
                continue;
            }
            if ($outcome['state'] !== 'fulfilled') {
                $reason = $outcome['reason'];
                if ($reason instanceof BadResponseException && $reason->getResponse()->getStatusCode() === 404) {
                    $result[$url] = null;
                    continue;
                }
                $errors[$url] = $this->wrapException($reason, new Request('GET', $url));
                continue;
            }
            $result[$url] = self::readImage($outcome['value']);
        }
        if ($errors !== [] && !$collect) {
            throw self::getMainError($errors);
        }

        return $result;
    }

    /**
     * @return array{data: string, mimeType: string, width: int, height: int}|null
     */
    private static function readImage(ResponseInterface $response): ?array
    {
        // Weiterleitungen (3xx) sind keine Bilder
        if ($response->getStatusCode() !== 200) {
            return null;
        }
        $data = (string)$response->getBody();
        if ($data === '' || \strlen($data) > self::MAX_IMAGE_SIZE) {
            return null;
        }
        $info = @\getimagesizefromstring($data);
        if ($info === false || $info[0] * $info[1] > self::MAX_IMAGE_PIXELS) {
            return null;
        }
        $mimeType = match ($info[2]) {
            \IMAGETYPE_PNG => 'image/png',
            \IMAGETYPE_JPEG => 'image/jpeg',
            \IMAGETYPE_WEBP => 'image/webp',
            default => null,
        };
        if ($mimeType === null) {
            return null;
        }

        return ['data' => $data, 'mimeType' => $mimeType, 'width' => (int)$info[0], 'height' => (int)$info[1]];
    }

    /**
     * Kontoübersicht `/profile/user/wow` mit dem Token des Benutzers (Scope `wow.profile`); null bei 404
     * (Konto ohne Charaktere in diesem Namespace).
     */
    public function getUserAccountProfile(#[\SensitiveParameter] string $userAccessToken): ?array
    {
        return $this->get('/profile/user/wow', self::getProfileNamespace(), $userAccessToken);
    }

    /**
     * Konto-Information `https://oauth.battle.net/userinfo` (Scope `openid`): `sub`/`id`, `battletag`.
     */
    public function getUserInfo(#[\SensitiveParameter] string $userAccessToken): array
    {
        $data = $this->request(new Request('GET', self::OAUTH_HOST . '/userinfo', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $userAccessToken,
        ]), false);
        if ($data === null) {
            throw new BlizzardApiException('userinfo returned 404');
        }

        return $data;
    }

    private function getWithAppToken(string $path, string $namespace): ?array
    {
        return $this->get($path, $namespace, $this->getAppToken());
    }

    private function get(string $path, string $namespace, #[\SensitiveParameter] string $accessToken): ?array
    {
        return $this->request($this->buildGet($path, $namespace, $accessToken));
    }

    /**
     * GET-Anfrage mit Namespace. Ohne `locale` liefert die API jeden Text als Objekt mit allen Sprachen
     * (`{"de_DE": …, "en_US": …}`); mit `locale` als einfachen Text (geprüft 2026-12-10, profile-forever-eu).
     */
    private function buildGet(
        string $path,
        string $namespace,
        #[\SensitiveParameter] string $accessToken,
        ?string $locale = null
    ): Request {
        $query = ['namespace' => $namespace];
        if ($locale !== null) {
            if (!\preg_match('~^[a-z]{2}_[A-Z]{2}$~', $locale)) {
                throw new \InvalidArgumentException("Invalid locale '{$locale}'");
            }
            $query['locale'] = $locale;
        }
        $url = $this->getApiBaseUrl() . $path . '?' . \http_build_query($query, '', '&');

        return new Request('GET', $url, [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $accessToken,
        ]);
    }

    /**
     * Führt mehrere Anfragen gleichzeitig aus; je Schlüssel das dekodierte JSON oder null (404). Nach Abschluss aller
     * Anfragen wird der erste andere Fehler als BlizzardApiException geworfen (gleiche Texte wie request()).
     *
     * @param array<array-key, Request> $requests
     * @param ?array<array-key, BlizzardApiException> $errors ab 0.22.0: Wenn übergeben, stehen die Fehler hier je
     *        Schlüssel, statt den ersten zu werfen; im Ergebnis fehlen diese Schlüssel, die übrigen Antworten bleiben
     *        nutzbar. Eine schon bekannte Drosselung wirft weiterhin (keine Anfrage).
     * @return array<array-key, ?array>
     */
    private function requestMany(array $requests, ?array &$errors = null): array
    {
        $collect = \func_num_args() > 1;
        $errors = [];
        self::assertNotThrottled();

        $promises = [];
        foreach ($requests as $key => $request) {
            $promises[$key] = $this->getHttpClient()->sendAsync($request);
        }

        $result = [];
        foreach (Utils::settle($promises)->wait() as $key => $outcome) {
            $request = $requests[$key];
            if ($outcome['state'] !== 'fulfilled') {
                $reason = $outcome['reason'];
                if ($reason instanceof BadResponseException && $reason->getResponse()->getStatusCode() === 404) {
                    $result[$key] = null;
                    continue;
                }
                $errors[$key] = $this->wrapException($reason, $request);
                continue;
            }
            try {
                $result[$key] = $this->decode($outcome['value'], $request);
            } catch (BlizzardApiException $e) {
                $errors[$key] = $e;
            }
        }
        if ($errors !== [] && !$collect) {
            throw self::getMainError($errors);
        }

        return $result;
    }

    /**
     * Fehler, der für alle steht: eine Drosselung vor allen anderen, sonst der erste.
     *
     * @param non-empty-array<array-key, BlizzardApiException> $errors
     */
    public static function getMainError(array $errors): BlizzardApiException
    {
        foreach ($errors as $error) {
            if ($error->isThrottled()) {
                return $error;
            }
        }

        return \reset($errors);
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
     *
     * @param bool $throttled ob die Anfrage eine laufende Drosselung beachtet
     */
    private function request(Request $request, bool $throttled = true): ?array
    {
        if ($throttled) {
            self::assertNotThrottled();
        }
        try {
            $response = $this->getHttpClient()->send($request);
        } catch (BadResponseException $e) {
            if ($e->getResponse()->getStatusCode() === 404) {
                return null;
            }

            throw $this->wrapException($e, $request);
        } catch (ClientExceptionInterface $e) {
            throw $this->wrapException($e, $request);
        }

        return $this->decode($response, $request);
    }

    /**
     * Fehler einer Anfrage als BlizzardApiException: bei HTTP-Fehlern nur Status, Methode und URL ohne Query (nicht
     * die Antwort des Servers), sonst Methode, URL ohne Query und die Meldung des HTTP-Clients.
     */
    private function wrapException(mixed $reason, Request $request): BlizzardApiException
    {
        if ($reason instanceof BadResponseException) {
            $throttledUntil = null;
            // Drosselung nur durch die API und die Token-Ausgabe, nicht durch Bildserver oder `/userinfo`
            $host = $request->getUri()->getHost();
            if (\str_ends_with($host, '.api.blizzard.com') || (string)$request->getUri() === self::getOauthTokenUrl()) {
                $throttledUntil = self::readThrottle($reason->getResponse(), \time());
                if ($throttledUntil !== null) {
                    self::saveThrottle($throttledUntil);
                }
            }

            return new BlizzardApiException(\sprintf(
                'HTTP %d for %s %s',
                $reason->getResponse()->getStatusCode(),
                $request->getMethod(),
                $request->getUri()->withQuery('')
            ), 0, $reason, $throttledUntil);
        }

        return new BlizzardApiException(\sprintf(
            'Request failed for %s %s: %s',
            $request->getMethod(),
            $request->getUri()->withQuery(''),
            $reason instanceof \Throwable ? $reason->getMessage() : 'unknown error'
        ), 0, $reason instanceof \Throwable ? $reason : null);
    }

    /**
     * JSON der Antwort. Bei ungültigem JSON ohne die Exception des Core als Vorgänger: Ihre Meldung und ihre Aufrufkette
     * enthalten den Anfang der Antwort, bei der Token-Anfrage also das Token (ab 0.20.1).
     */
    private function decode(ResponseInterface $response, Request $request): ?array
    {
        try {
            $data = JSON::decode((string)$response->getBody(), true);
        } catch (\Throwable) {
            throw new BlizzardApiException('Invalid JSON from ' . $request->getUri()->withQuery(''));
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
