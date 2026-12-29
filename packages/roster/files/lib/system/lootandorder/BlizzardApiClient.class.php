<?php

namespace wcf\system\lootandorder;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\BadResponseException;
use GuzzleHttp\Promise\Utils;
use GuzzleHttp\Psr7\FnStream;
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
 *   beschrieben, ohne die Angabe gilt deshalb ApiThrottle::DEFAULT_SECONDS (docs/roster-package.md, Version 0.22.0). Ausgenommen ist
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

    private const OAUTH_HOST = 'https://oauth.battle.net';

    private const TIMEOUT = 10;

    /** je Liste eines Auktionshauses; übertragen rund 2 MB, gemessen 1 Sekunde */
    private const AUCTION_TIMEOUT = 60;

    /** Höchstzahl der Suche; eine Antwort hat ausgepackt rund 1,9 MB */
    private const ITEM_PAGE_SIZE = 1000;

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
     * Unterseiten für offene Quests und Dungeon-Siege (CharacterActivity, geprüft 2026-12-27 an 7 Charakteren: je HTTP 200);
     * getrennt von CHARACTER_RESOURCES, weil sie nur nach einem neuen Login nötig sind. Seit 0.28.0.
     */
    public const ACTIVITY_RESOURCES = [
        'quests' => 'quests',
        'bossKills' => 'achievements/statistics',
    ];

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
        // Während der Installation gibt es die Konstante noch nicht, die Box „Quest-Gefährten“ aber schon (ab 0.28.0)
        $region = \defined('LOOTANDORDER_REGION') ? StringUtil::trim((string)\LOOTANDORDER_REGION) : '';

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

    /**
     * Namespace für Spielstatus und Auktionshaus. Seit 0.30.0.
     */
    public static function getDynamicNamespace(): string
    {
        return \defined('LOOTANDORDER_NAMESPACE_DYNAMIC') ? StringUtil::trim((string)\LOOTANDORDER_NAMESPACE_DYNAMIC) : 'dynamic-forever-eu';
    }

    /**
     * Namespace von WoW Classic: nennt Namen, die im Namespace von Forever fehlen, vor allem von Rüstungen und Waffen
     * (docs/roster-0.31.0-plan.md). Seit 0.31.0.
     */
    public static function getClassicNamespace(): string
    {
        return 'static-classic1x-' . self::getRegion();
    }

    /**
     * Namespace der Questlinks (ab 0.33.0): immer WoW Forever, bewusst nicht aus der Einstellung, damit das Verzeichnis nie Quests eines
     * anderen Spiels enthält (Vorgabe des Inhabers, docs/roster-0.33.0-plan.md).
     */
    public static function getForeverNamespace(): string
    {
        return 'static-forever-' . self::getRegion();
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
     *
     * @param ?int $lastModified ab 0.29.2: Stand der Daten bei Blizzard (Header `Last-Modified`), null ohne lesbare Angabe.
     *        Blizzard erneuert die Liste nur in größeren Abständen (docs/blizzard-api-forever.md §12)
     * @param-out ?int $lastModified
     */
    public function getGuildRoster(string $guildSlug, ?int &$lastModified = null): ?array
    {
        return $this->request($this->buildGet(
            '/data/wow/guild/' . \rawurlencode($guildSlug) . '/roster',
            self::getProfileNamespace(),
            $this->getAppToken()
        ), lastModified: $lastModified);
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
     * Wie getCharacterResources() für ACTIVITY_RESOURCES, mit den Fehlern je Unterseite in `$errors`. Seit 0.28.0.
     *
     * @param list<string> $keys Schlüssel aus ACTIVITY_RESOURCES
     * @param ?array<string, BlizzardApiException> $errors siehe requestMany()
     * @param-out array<array-key, BlizzardApiException> $errors
     * @return array<string, ?array>
     */
    public function getCharacterActivity(string $slug, array $keys, string $locale, ?array &$errors): array
    {
        $token = $this->getAppToken();
        $requests = [];
        foreach ($keys as $key) {
            $requests[$key] = $this->buildGet(
                '/profile/wow/character/' . \rawurlencode($slug) . '/' . self::ACTIVITY_RESOURCES[$key],
                self::getProfileNamespace(),
                $token,
                $locale
            );
        }

        return $this->requestMany($requests, $errors);
    }

    /**
     * Mehrere Quests gleichzeitig (`/data/wow/quest/{id}`, statischer Namespace, falls nicht anders angegeben, in der angegebenen Sprache; Felder geprüft
     * 2026-12-27 an 99 Antworten, docs/blizzard-api-forever.md); null je Quest bei 404. Seit 0.28.0.
     *
     * @param list<int> $questIDs
     * @param ?array<int, BlizzardApiException> $errors siehe requestMany()
     * @param-out array<array-key, BlizzardApiException> $errors
     * @return array<int, ?array>
     */
    public function getQuests(array $questIDs, string $locale, ?array &$errors, ?string $namespace = null): array
    {
        $token = $this->getAppToken();
        $requests = [];
        foreach ($questIDs as $questID) {
            $requests[(int)$questID] = $this->buildGet(
                '/data/wow/quest/' . (int)$questID,
                $namespace ?? self::getStaticNamespace(),
                $token,
                $locale
            );
        }

        return $this->requestMany($requests, $errors);
    }

    /**
     * Gruppen, nach denen Blizzard die Quests ordnet, je Art (ab 0.33.0). Zusammen enthalten sie jede Quest; eine Suche gibt es nicht
     * (docs/blizzard-api-forever.md §11).
     *
     * @return array<'type'|'area'|'category', list<int>>
     */
    public function getQuestGroupIndexes(string $locale): array
    {
        $keys = ['type' => 'types', 'area' => 'areas', 'category' => 'categories'];
        $token = $this->getAppToken();
        $responses = $this->requestMany(\array_map(
            fn (string $kind) => $this->buildGet("/data/wow/quest/{$kind}/index", self::getForeverNamespace(), $token, $locale),
            \array_combine(\array_keys($keys), \array_keys($keys))
        ));

        $result = [];
        foreach ($keys as $kind => $key) {
            $result[$kind] = \array_values(\array_filter(
                \array_column(\is_array($responses[$kind][$key] ?? null) ? $responses[$kind][$key] : [], 'id'),
                static fn (mixed $id) => \is_int($id) && $id > 0
            ));
            if ($result[$kind] === []) {
                throw new BlizzardApiException("Quest index '{$kind}' is empty");
            }
        }

        return $result;
    }

    /**
     * Liest mehrere Gruppen, z. B. `area/17` (ab 0.33.0); null, wenn Blizzard die Gruppe nicht kennt.
     *
     * @param list<string> $groups
     * @param ?array<string, BlizzardApiException> $errors siehe requestMany()
     * @param-out array<array-key, BlizzardApiException> $errors
     * @return array<string, ?array>
     */
    public function getQuestGroups(array $groups, string $locale, ?array &$errors): array
    {
        $token = $this->getAppToken();
        $requests = [];
        foreach ($groups as $group) {
            $requests[$group] = $this->buildGet("/data/wow/quest/{$group}", self::getForeverNamespace(), $token, $locale);
        }

        return $this->requestMany($requests, $errors);
    }

    /**
     * Gebiete der Quests aus WoW Forever: englischer Name => Name in der angegebenen Sprache (ab 0.35.0).
     *
     * @return non-empty-array<string, string>
     */
    public function getQuestAreaNames(string $locale): array
    {
        $token = $this->getAppToken();
        $names = [];
        foreach (
            $this->requestMany(\array_map(
                fn (string $locale) => $this->buildGet('/data/wow/quest/area/index', self::getForeverNamespace(), $token, $locale),
                ['english' => 'en_US', 'local' => $locale]
            )) as $key => $response
        ) {
            foreach (\is_array($response['areas'] ?? null) ? $response['areas'] : [] as $area) {
                if (\is_int($area['id'] ?? null) && \is_string($area['name'] ?? null) && $area['name'] !== '') {
                    $names[$key][$area['id']] = $area['name'];
                }
            }
        }

        $result = [];
        foreach ($names['english'] ?? [] as $id => $name) {
            if (isset($names['local'][$id])) {
                $result[$name] ??= $names['local'][$id];
            }
        }
        if ($result === []) {
            throw new BlizzardApiException("Quest index 'area' has no names");
        }

        return $result;
    }

    /**
     * Medien mehrerer Items gleichzeitig (`/data/wow/media/item/{id}`, statischer Namespace); null je Item bei 404.
     *
     * @param list<int> $mediaIDs
     * @param ?array<int, BlizzardApiException> $errors siehe requestMany(), ab 0.22.0
     * @param-out array<array-key, BlizzardApiException> $errors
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
     * @param-out array<array-key, BlizzardApiException> $errors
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
     * @param-out array<array-key, BlizzardApiException> $errors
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
     * Namen und Qualität vieler Gegenstände über die Suche `/data/wow/search/item` (geprüft 2026-12-28: bis 250 Nummern je Anfrage,
     * bei 500 HTTP 403). Fehlende Nummern kennt der Namespace nicht. Seit 0.31.0.
     *
     * @param list<list<int>> $chunks Gegenstandsnummern je Anfrage
     * @return array<int, array{name: string, quality: string}> Name und Qualität '' ohne brauchbare Angabe
     */
    public function searchItems(array $chunks, string $namespace, string $locale): array
    {
        $token = $this->getAppToken();
        $requests = [];
        foreach ($chunks as $chunk) {
            $request = $this->buildGet('/data/wow/search/item', $namespace, $token);
            // ohne `locale`: die Suche nennt die Namen immer in allen Sprachen
            $requests[] = $request->withUri($request->getUri()->withQuery(
                $request->getUri()->getQuery() . '&_pageSize=' . \count($chunk) . '&id=' . \rawurlencode(\implode('||', \array_map('intval', $chunk)))
            ));
        }

        $items = [];
        foreach ($this->requestMany($requests) as $response) {
            $items += self::parseItemSearch($response, $locale);
        }

        return $items;
    }

    /**
     * Eine Seite aller Gegenstände eines Namespace nach Nummer: die ersten ITEM_PAGE_SIZE mit einer Nummer über $afterID und unter $beforeID
     * (null = ohne Grenze); leer nach der letzten (geprüft 2026-12-28 für beide Namespaces). Seit 0.32.0.
     *
     * @return array<int, array{name: string, quality: string}> Name und Qualität '' ohne brauchbare Angabe
     */
    public function listItems(string $namespace, string $locale, int $afterID, ?int $beforeID = null): array
    {
        $request = $this->buildGet('/data/wow/search/item', $namespace, $this->getAppToken())->withHeader('Accept-Encoding', 'gzip');
        $response = $this->request($request->withUri($request->getUri()->withQuery(
            $request->getUri()->getQuery() . '&orderby=id&_pageSize=' . self::ITEM_PAGE_SIZE
                . '&id=' . \rawurlencode('(' . $afterID . ',' . ($beforeID !== null ? $beforeID . ')' : ']'))
        )));
        if (!\is_array($response['results'] ?? null)) {
            throw new BlizzardApiException("Item search in {$namespace} without results");
        }

        return self::parseItemSearch($response, $locale);
    }

    /**
     * @return array<int, array{name: string, quality: string}>
     */
    private static function parseItemSearch(?array $response, string $locale): array
    {
        $items = [];
        foreach (\is_array($response['results'] ?? null) ? $response['results'] : [] as $result) {
            $data = $result['data'] ?? null;
            if (\is_int($data['id'] ?? null)) {
                $quality = $data['quality']['type'] ?? null;
                $items[$data['id']] = [
                    'name' => ArmoryData::cleanText($data['name'][$locale] ?? null) ?? '',
                    'quality' => \in_array($quality, ArmoryData::QUALITIES, true) ? $quality : '',
                ];
            }
        }

        return $items;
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
     * Übersicht der Talentbäume `/data/wow/talent-tree/` (statischer Namespace); null bei 404. Geprüft 2026-12-27: 27
     * Einträge unter `spec_talent_trees`, Baum- und Spezialisierungs-ID stehen nur in der Adresse. Seit 0.27.0.
     */
    public function getTalentTreeIndex(): ?array
    {
        return $this->getWithAppToken('/data/wow/talent-tree/', self::getStaticNamespace());
    }

    /**
     * Mehrere Talentbäume gleichzeitig (`/data/wow/talent-tree/{Baum}/playable-specialization/{Spezialisierung}`,
     * statischer Namespace, in der angegebenen Sprache; geprüft 2026-12-27 für alle 27: je HTTP 200, 27 bis 35 KB); null je
     * Spezialisierung bei 404. Seit 0.27.0.
     *
     * @param array<int, int> $treeIDs Spezialisierungs-ID => Baum-ID
     * @param ?array<int, BlizzardApiException> $errors siehe requestMany()
     * @param-out array<array-key, BlizzardApiException> $errors
     * @return array<int, ?array> je Spezialisierungs-ID
     */
    public function getTalentTrees(array $treeIDs, string $locale, ?array &$errors = null): array
    {
        $collect = \func_num_args() > 2;
        $token = $this->getAppToken();
        $requests = [];
        foreach ($treeIDs as $specializationID => $treeID) {
            $requests[(int)$specializationID] = $this->buildGet(
                '/data/wow/talent-tree/' . (int)$treeID . '/playable-specialization/' . (int)$specializationID,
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
     * Medien mehrerer Zauber gleichzeitig (`/data/wow/media/spell/{id}`, statischer Namespace; Symbol unter
     * `assets[key=icon]`, geprüft 2026-12-27 für die Zauber aller 467 Talente: je HTTP 200 mit Symbol); null je Zauber bei
     * 404. Seit 0.27.0.
     *
     * @param list<int> $spellIDs
     * @param ?array<int, BlizzardApiException> $errors siehe requestMany()
     * @param-out array<array-key, BlizzardApiException> $errors
     * @return array<int, ?array>
     */
    public function getSpellMedia(array $spellIDs, ?array &$errors = null): array
    {
        $collect = \func_num_args() > 1;
        $token = $this->getAppToken();
        $requests = [];
        foreach ($spellIDs as $spellID) {
            $requests[(int)$spellID] = $this->buildGet('/data/wow/media/spell/' . (int)$spellID, self::getStaticNamespace(), $token);
        }
        $result = $this->requestMany($requests, $errors);
        if ($errors !== [] && !$collect) {
            throw self::getMainError($errors);
        }

        return $result;
    }

    /**
     * Lädt Bilder von Blizzards Bildserver (nur Adressen, die ArmoryData::isRenderUrl() erlaubt), gleichzeitig.
     * Ergebnis je Adresse: Bytes und MIME-Typ (nur PNG, JPEG, WebP; geprüft mit getimagesizefromstring) oder null
     * bei 404, zu großer oder ungültiger Antwort. Andere HTTP-Fehler werfen eine BlizzardApiException.
     *
     * Ab 0.22.0: Der Abruf endet, sobald MAX_SIZE überschritten ist (nach dem Kopf `Content-Length`, sonst beim
     * Empfang), statt das Bild erst ganz zu laden; Weiterleitungen werden nicht verfolgt.
     *
     * @param list<string> $urls
     * @param ?array<string, BlizzardApiException> $errors wenn übergeben, stehen die Fehler hier je Adresse, statt den
     *        ersten zu werfen (die übrigen Bilder bleiben nutzbar)
     * @param-out ?array<array-key, BlizzardApiException> $errors
     * @return array<string, ?array{data: string, mimeType: string, width: int, height: int}>
     */
    public function downloadImages(array $urls, ?array &$errors = null): array
    {
        $download = new ImageDownload($this->getHttpClient());

        return \func_num_args() > 1 ? $download->download($urls, $errors) : $download->download($urls);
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

    /**
     * Regelwerk mit seinem Status `/data/wow/ruleset/{id}` (geprüft 2026-12-28 für 1 bis 3); null bei 404. Seit 0.30.0.
     */
    public function getRuleset(int $rulesetID, string $locale): ?array
    {
        return $this->request($this->buildGet(
            '/data/wow/ruleset/' . $rulesetID,
            self::getDynamicNamespace(),
            $this->getAppToken(),
            $locale
        ));
    }

    /**
     * Liest eine der beiden Listen eines Auktionshauses `/data/wow/ruleset/{Regelwerk}/auctions/{Haus}[/commodities]`, ohne die
     * ganze Antwort im Speicher zu halten (AuctionReader). Seit 0.30.0.
     *
     * @param bool $commodities Handelswaren statt Einzelstücke
     * @param list<int> $itemIDs gesuchte Gegenstände
     * @param ?int $modifiedSince `lastModified` des letzten Abrufs
     * @return array{reader: AuctionReader, lastModified: ?int}|null null, wenn sich seit $modifiedSince nichts geändert hat
     */
    public function readAuctions(
        int $rulesetID,
        int $houseID,
        bool $commodities,
        array $itemIDs,
        string $locale,
        ?int $modifiedSince = null
    ): ?array {
        ApiThrottle::assertInactive();
        $request = $this->buildGet(
            "/data/wow/ruleset/{$rulesetID}/auctions/{$houseID}" . ($commodities ? '/commodities' : ''),
            self::getDynamicNamespace(),
            $this->getAppToken(),
            $locale
        )->withHeader('Accept-Encoding', 'gzip');
        if ($modifiedSince !== null) {
            $request = $request->withHeader('If-Modified-Since', \gmdate('D, d M Y H:i:s \G\M\T', $modifiedSince));
        }

        $reader = new AuctionReader($itemIDs);
        try {
            $response = $this->getHttpClient()->send($request, [
                RequestOptions::TIMEOUT => self::AUCTION_TIMEOUT,
                RequestOptions::SINK => FnStream::decorate(Psr7Utils::streamFor(''), [
                    'write' => $reader->write(...),
                    'isSeekable' => static fn () => false,
                ]),
            ]);
        } catch (ClientExceptionInterface $e) {
            throw $this->wrapException($e, $request);
        }
        if ($response->getStatusCode() === 304) {
            return null;
        }

        try {
            $reader->finish();
        } catch (\UnexpectedValueException $e) {
            throw new BlizzardApiException('Unusable response from ' . $request->getUri()->withQuery('') . ': ' . $e->getMessage());
        }

        return [
            'reader' => $reader,
            'lastModified' => self::parseHttpDate($response->getHeaderLine('Last-Modified')),
        ];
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
     * @param-out array<array-key, BlizzardApiException> $errors
     * @return array<array-key, ?array>
     */
    private function requestMany(array $requests, ?array &$errors = null): array
    {
        $collect = \func_num_args() > 1;
        $errors = [];
        ApiThrottle::assertInactive();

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
     * @param ?int $lastModified Header `Last-Modified` der Antwort als Zeitstempel, null ohne lesbare Angabe
     * @param-out ?int $lastModified
     */
    private function request(Request $request, bool $throttled = true, ?int &$lastModified = null): ?array
    {
        $lastModified = null;
        if ($throttled) {
            ApiThrottle::assertInactive();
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

        $data = $this->decode($response, $request);
        $lastModified = self::parseHttpDate($response->getHeaderLine('Last-Modified'));

        return $data;
    }

    /**
     * Zeitangabe eines HTTP-Headers (`Sun, 27 Dec 2026 12:00:22 GMT`) als Zeitstempel; null bei jeder anderen Form.
     */
    private static function parseHttpDate(string $value): ?int
    {
        $date = \DateTimeImmutable::createFromFormat('!D, d M Y H:i:s \G\M\T', $value, new \DateTimeZone('UTC'));

        return $date !== false && $date->getTimestamp() > 0 ? $date->getTimestamp() : null;
    }

    /**
     * Fehler einer Anfrage als BlizzardApiException: bei HTTP-Fehlern nur Status, Methode und URL ohne Query (nicht
     * die Antwort des Servers), sonst Methode, URL ohne Query und die Meldung des HTTP-Clients.
     */
    private function wrapException(mixed $reason, Request $request): BlizzardApiException
    {
        $throttledUntil = null;
        if ($reason instanceof BadResponseException) {
            // Drosselung nur durch die API und die Token-Ausgabe, nicht durch Bildserver oder `/userinfo`
            $host = $request->getUri()->getHost();
            if (\str_ends_with($host, '.api.blizzard.com') || (string)$request->getUri() === self::getOauthTokenUrl()) {
                $throttledUntil = ApiThrottle::read($reason->getResponse(), \time());
                if ($throttledUntil !== null) {
                    ApiThrottle::save($throttledUntil);
                }
            }
        }

        return BlizzardApiException::fromFailure($reason, $request, $throttledUntil);
    }

    /**
     * JSON der Antwort. Bei ungültigem JSON ohne die Exception des Core als Vorgänger: Ihre Meldung und ihre Aufrufkette
     * enthalten den Anfang der Antwort, bei der Token-Anfrage also das Token (ab 0.20.1).
     */
    private function decode(ResponseInterface $response, Request $request): array
    {
        try {
            return JSON::decode((string)$response->getBody(), true);
        } catch (\Throwable) {
            throw new BlizzardApiException('Invalid JSON from ' . $request->getUri()->withQuery(''));
        }
    }

    private function getHttpClient(): ClientInterface
    {
        if (!isset($this->httpClient)) {
            $this->httpClient = HttpFactory::makeClientWithTimeout(self::TIMEOUT);
        }

        return $this->httpClient;
    }
}
