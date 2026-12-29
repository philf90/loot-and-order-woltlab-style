<?php

namespace wcf\system\lootandorder;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Psr7\DroppingStream;
use GuzzleHttp\Psr7\Utils;
use GuzzleHttp\RequestOptions;
use Psr\Http\Message\ResponseInterface;

/**
 * Lädt die Questdateien des Addons von ForeverDB.net (ab Roster 0.35.0, docs/quest-places.md). Blizzards Schnittstelle nennt weder Beginn
 * noch Abgabe. Lizenz der Dateien: GPL-3.0 mit Namensnennung, deshalb nennt jede Anzeige NAME mit Link auf URL; die Daten liegen nur in
 * der Datenbank der Website, nie im Paket.
 *
 * Das Verzeichnis der Dateien nennt zu jeder Größe und SHA-256. Geladen wird nur bei einer Änderung; übertragen wird dabei nichts über
 * Quests, Mitglieder oder Besucher.
 *
 * @license MIT
 */
final class QuestPlaceSource
{
    public const NAME = 'ForeverDB.net';

    public const URL = 'https://foreverdb.net';

    private const MANIFEST = '/downloads/addon-manifest.json';

    /** Die größte Datei hatte am 2026-12-29 1,3 MB, das Verzeichnis 15 KB */
    private const MAX_SIZE = 8 * 1024 * 1024;

    /** Pause, wenn die Seite zu viele Abrufe meldet und keine Dauer nennt, nicht antwortet oder einen Fehler hat */
    private const PAUSE = 3600;

    /** Pause, wenn die Seite den Abruf ablehnt; zugleich die längste */
    private const MAX_PAUSE = 86400;

    public function __construct(private readonly ClientInterface $httpClient, private readonly int $time)
    {
    }

    /**
     * @return array{version: string, hash: string, files: array<string, array{url: string, sha256: string, bytes: int}>} `hash` ändert sich
     *     mit jeder der gebrauchten Dateien
     * @throws QuestPlaceException
     */
    public function getManifest(): array
    {
        $data = \json_decode($this->request(self::MANIFEST), true);
        $version = $data['data']['version'] ?? null;
        $files = [];
        foreach (\is_array($data['data']['files'] ?? null) ? $data['data']['files'] : [] as $file) {
            $name = \is_string($file['path'] ?? null) ? \preg_replace('~^Data/(.*)\.lua$~', '$1', $file['path']) : null;
            if (
                \in_array($name, QuestPlaceData::FILES, true)
                && \is_string($file['url'] ?? null)
                && \preg_match("~^downloads/addon-data/{$name}\\.lua(?:\\?v=\\w+)?$~D", $file['url']) === 1
                && \is_string($file['sha256'] ?? null)
                && \preg_match('~^[0-9a-f]{64}$~D', $file['sha256']) === 1
                && \is_int($file['bytes'] ?? null)
            ) {
                $files[$name] = ['url' => '/' . $file['url'], 'sha256' => $file['sha256'], 'bytes' => $file['bytes']];
            }
        }
        $missing = \array_diff(QuestPlaceData::FILES, \array_keys($files));
        if (!\is_string($version) || $missing !== []) {
            throw new QuestPlaceException('Unexpected list of files' . ($missing !== [] ? ', missing: ' . \implode(', ', $missing) : ''));
        }
        \ksort($files);

        return ['version' => \mb_substr($version, 0, 50), 'hash' => \hash('sha256', \implode(',', \array_column($files, 'sha256'))), 'files' => $files];
    }

    /**
     * @param array<string, array{url: string, sha256: string, bytes: int}> $files aus getManifest()
     * @throws QuestPlaceException
     */
    public function load(array $files): QuestPlaceData
    {
        $contents = [];
        foreach ($files as $name => $file) {
            $content = $this->request($file['url']);
            if (\strlen($content) !== $file['bytes'] || \hash('sha256', $content) !== $file['sha256']) {
                // Wahrscheinlich ist gerade ein neuer Stand erschienen
                throw new QuestPlaceException("Checksum of {$name} does not match", $this->time + self::PAUSE);
            }
            $contents[$name] = $content;
        }

        return new QuestPlaceData($contents);
    }

    private function request(string $path): string
    {
        // bricht ab, sobald die Antwort zu groß wird (wie ImageDownload)
        $body = Utils::streamFor('');
        try {
            $response = $this->httpClient->request('GET', self::URL . $path, [
                RequestOptions::ALLOW_REDIRECTS => false,
                RequestOptions::HTTP_ERRORS => false,
                RequestOptions::DECODE_CONTENT => 'gzip',
                RequestOptions::SINK => new DroppingStream($body, self::MAX_SIZE + 1),
            ]);
        } catch (GuzzleException $e) {
            throw new QuestPlaceException("Request failed for {$path}: {$e->getMessage()}", $this->time + self::PAUSE, $e);
        }
        if ($response->getStatusCode() !== 200) {
            throw new QuestPlaceException("HTTP {$response->getStatusCode()} for {$path}", $this->time + $this->getPause($response));
        }
        if ($body->getSize() > self::MAX_SIZE) {
            throw new QuestPlaceException("Response too large for {$path}");
        }

        return (string)$body;
    }

    private function getPause(ResponseInterface $response): int
    {
        if (!\in_array($response->getStatusCode(), [408, 429], true) && $response->getStatusCode() < 500) {
            return self::MAX_PAUSE;
        }
        $retryAfter = $response->getHeaderLine('Retry-After');
        $seconds = \ctype_digit($retryAfter) ? (int)$retryAfter : (int)\strtotime($retryAfter) - $this->time;

        return $seconds > 0 ? \max(60, \min(self::MAX_PAUSE, $seconds)) : self::PAUSE;
    }
}
