<?php

namespace wcf\system\lootandorder;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Psr7\DroppingStream;
use GuzzleHttp\Psr7\Utils;
use GuzzleHttp\RequestOptions;
use Psr\Http\Message\ResponseInterface;

/**
 * Liest Beginn und Abgabe einer Quest aus der WoW-Forever-Datenbank von Out of Games (ab Roster 0.35.0, docs/quest-places.md). Blizzards
 * Schnittstelle nennt beides nicht. Abgerufen wird nur die Seite einer Quest, übertragen wird nur deren Nummer.
 *
 * Aufbau der Seite geprüft am 2026-12-29 an 108 Quests; passt er nicht mehr, meldet parse() einen Fehler, statt zu raten.
 *
 * @phpstan-type LoadedPlace array{kind: 'npc'|'object'|'item', id: int, name: string, zone?: string, point?: array{float, float}, inside?: true, also?: string}
 *
 * @license MIT
 */
final class QuestPlaceSource
{
    public const NAME = 'Out of Games';

    private const BASE_URL = 'https://outof.games';

    /** Eine Seite hat rund 200 KB */
    private const MAX_SIZE = 2 * 1024 * 1024;

    private const MAX_REDIRECTS = 2;

    private const NAME_LENGTH = 191;

    /** Pause, wenn die Seite zu viele Abrufe meldet und keine Dauer nennt, nicht antwortet oder einen Fehler hat */
    private const PAUSE = 3600;

    /** Pause, wenn die Seite den Abruf ablehnt; zugleich die längste */
    private const MAX_PAUSE = 86400;

    public function __construct(private readonly ClientInterface $httpClient)
    {
    }

    /**
     * @return ?array{start?: LoadedPlace, end?: LoadedPlace} null, wenn die Datenbank die Quest nicht kennt; ohne Angaben, die dort fehlen
     * @throws QuestPlaceException
     */
    public function load(int $questID, int $time): ?array
    {
        $path = "/realms/forever/quest/{$questID}/";
        for ($i = 0; $i <= self::MAX_REDIRECTS; $i++) {
            [$response, $html] = $this->request($path, $time);
            $status = $response->getStatusCode();
            if ($status === 404 || $status === 410) {
                return null;
            }
            if ($status === 200) {
                return self::parse($html, $questID);
            }
            if ($status < 300 || $status >= 400) {
                throw new QuestPlaceException("HTTP {$status} for {$path}", $time + self::getPause($response, $time));
            }

            // Die Seite leitet von der Nummer auf die Adresse mit dem Namen um; alles andere wird nicht verfolgt
            $location = \preg_replace('~^' . \preg_quote(self::BASE_URL, '~') . '(?=/)~', '', $response->getHeaderLine('Location')) ?? '';
            if (\preg_match("~^/realms/forever/quest/{$questID}(?:-[^/?#\\s]*)?/$~", $location) !== 1) {
                throw new QuestPlaceException("Unexpected redirect for {$path}");
            }
            $path = $location;
        }

        throw new QuestPlaceException("Too many redirects for {$path}");
    }

    /**
     * @return array{ResponseInterface, string}
     */
    private function request(string $path, int $time): array
    {
        // bricht ab, sobald die Antwort zu groß wird (wie ImageDownload)
        $body = Utils::streamFor('');
        try {
            $response = $this->httpClient->request('GET', self::BASE_URL . $path, [
                RequestOptions::ALLOW_REDIRECTS => false,
                RequestOptions::HTTP_ERRORS => false,
                RequestOptions::HEADERS => ['Accept' => 'text/html'],
                RequestOptions::SINK => new DroppingStream($body, self::MAX_SIZE + 1),
            ]);
        } catch (GuzzleException $e) {
            throw new QuestPlaceException("Request failed for {$path}: {$e->getMessage()}", $time + self::PAUSE, $e);
        }
        if ($body->getSize() > self::MAX_SIZE) {
            throw new QuestPlaceException("Response too large for {$path}");
        }

        return [$response, (string)$body];
    }

    private static function getPause(ResponseInterface $response, int $time): int
    {
        if (\in_array($response->getStatusCode(), [401, 403, 451], true)) {
            return self::MAX_PAUSE;
        }
        $retryAfter = $response->getHeaderLine('Retry-After');
        $seconds = \ctype_digit($retryAfter) ? (int)$retryAfter : (int)\strtotime($retryAfter) - $time;

        return $seconds > 0 ? \max(60, \min(self::MAX_PAUSE, $seconds)) : self::PAUSE;
    }

    /**
     * @return array{start?: LoadedPlace, end?: LoadedPlace}
     * @throws QuestPlaceException wenn die Seite nicht den bekannten Aufbau hat oder eine andere Quest beschreibt
     */
    public static function parse(string $html, int $questID): array
    {
        $facts = self::getFacts($html);
        if (!isset($facts['Quest ID']) || self::text($facts['Quest ID']) !== (string)$questID) {
            throw new QuestPlaceException("Unexpected page for quest {$questID}");
        }

        $places = [];
        foreach (['start' => 'Starts at', 'end' => 'Ends at'] as $key => $label) {
            if (!isset($facts[$label])) {
                continue;
            }
            $place = self::getPlace($facts[$label], $places['start'] ?? null);
            if ($place === null) {
                throw new QuestPlaceException("Unexpected value of '{$label}' for quest {$questID}");
            }
            $places[$key] = $place;
        }

        return $places;
    }

    /**
     * Die Liste „Quick facts“: Bezeichnung => Wert.
     *
     * @return array<string, \DOMElement>
     */
    private static function getFacts(string $html): array
    {
        if ($html === '') {
            return [];
        }
        $useErrors = \libxml_use_internal_errors(true);
        $document = new \DOMDocument();
        // ohne diese Angabe liest libxml die Seite als ISO-8859-1
        $document->loadHTML('<?xml encoding="UTF-8">' . $html, \LIBXML_NONET);
        \libxml_clear_errors();
        \libxml_use_internal_errors($useErrors);

        $facts = [];
        $xpath = new \DOMXPath($document);
        foreach ($xpath->query('//dl[contains(concat(" ", @class, " "), " fdb-facts ")]//dt') ?: [] as $term) {
            $value = $xpath->query('following-sibling::dd[1]', $term)->item(0);
            if ($value instanceof \DOMElement) {
                $facts[\trim($term->textContent)] ??= $value;
            }
        }

        return $facts;
    }

    /**
     * @param ?LoadedPlace $start
     * @return ?LoadedPlace null = unbekannter Aufbau
     */
    private static function getPlace(\DOMElement $value, ?array $start): ?array
    {
        $xpath = new \DOMXPath($value->ownerDocument);
        $link = $xpath->query('.//a[@href]', $value)->item(0);
        $note = self::text($xpath->query('.//*[contains(concat(" ", @class, " "), " fdb-fact-note ")]', $value)->item(0));
        if (
            !($link instanceof \DOMElement)
            || \preg_match('~^/realms/forever/(npc|object|item)/([1-9]\d{0,8})(?:-|/)~', $link->getAttribute('href'), $match) !== 1
            || self::text($link) === ''
        ) {
            return null;
        }
        $place = ['kind' => $match[1], 'id' => (int)$match[2], 'name' => \mb_substr(self::text($link), 0, self::NAME_LENGTH)];

        // weitere Person oder weiterer Gegenstand, ohne Ort
        if (\preg_match('~^(.+?)\. Also (.+)$~u', $note, $match) === 1) {
            $note = $match[1];
            if ($match[2] !== $place['name']) {
                $place['also'] = \mb_substr($match[2], 0, self::NAME_LENGTH);
            }
        }
        if ($note === 'Where it starts') {
            return $start !== null ? \array_diff_key($start, ['also' => 1]) : null;
        }
        if ($note === 'Location unknown' || ($note === 'An item that starts the quest' && $place['kind'] === 'item')) {
            return $place;
        }
        if (\preg_match('~^Inside (.{1,' . self::NAME_LENGTH . '})$~u', $note, $match) === 1) {
            return $place + ['zone' => $match[1], 'inside' => true];
        }
        if (
            \preg_match('~^(.{1,' . self::NAME_LENGTH . '}) (\d{1,3}(?:\.\d+)?), (\d{1,3}(?:\.\d+)?)$~u', $note, $match) === 1
            && (float)$match[2] <= 100
            && (float)$match[3] <= 100
        ) {
            return $place + ['zone' => $match[1], 'point' => [(float)$match[2], (float)$match[3]]];
        }

        return null;
    }

    private static function text(?\DOMNode $node): string
    {
        return $node !== null ? \trim(\preg_replace('~\s+~u', ' ', $node->textContent) ?? '') : '';
    }
}
