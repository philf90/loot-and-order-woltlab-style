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

/**
 * Lädt Bilder von Blizzards Bildserver und prüft sie (Größe, Bildpunkte, Format). Aufruf über
 * BlizzardApiClient::downloadImages(); bis 0.25.0 Teil davon.
 *
 * @license MIT
 */
final class ImageDownload
{
    /**
     * Höchstgröße eines heruntergeladenen Bildes (Ganzkörperbild 1600 × 1200 PNG: 333 954 B gemessen).
     */
    public const MAX_SIZE = 4 * 1024 * 1024;

    /**
     * Höchstzahl an Bildpunkten (ab 0.22.0): GD braucht je Punkt mindestens 4 Byte, eine kleine Datei kann also sehr viel
     * Speicher belegen. Das Ganzkörperbild hat 1600 × 1200 = 1,92 Millionen.
     */
    public const MAX_PIXELS = 8_000_000;

    public function __construct(private readonly ClientInterface $httpClient)
    {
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
     * @param-out array<array-key, BlizzardApiException> $errors
     * @return array<string, ?array{data: string, mimeType: string, width: int, height: int}>
     */
    public function download(array $urls, ?array &$errors = null): array
    {
        $collect = \func_num_args() > 1;
        $errors = [];
        ApiThrottle::assertInactive();

        $promises = $sinks = $tooLarge = [];
        foreach (\array_unique($urls) as $url) {
            if (!ArmoryData::isRenderUrl($url)) {
                throw new \InvalidArgumentException('Refusing to download an image from an unexpected host');
            }
            // nimmt ein Byte mehr als erlaubt an; danach meldet der Puffer weniger geschriebene Bytes, und cURL bricht ab
            $sinks[$url] = new DroppingStream(Psr7Utils::streamFor(''), self::MAX_SIZE + 1);
            $promises[$url] = $this->httpClient->sendAsync(new Request('GET', $url, ['Accept' => 'image/*']), [
                RequestOptions::ALLOW_REDIRECTS => false,
                RequestOptions::SINK => $sinks[$url],
                RequestOptions::ON_HEADERS => static function (ResponseInterface $response) use ($url, &$tooLarge): void {
                    if ((int)$response->getHeaderLine('Content-Length') > self::MAX_SIZE) {
                        $tooLarge[$url] = true;

                        throw new \RuntimeException('Image too large');
                    }
                },
            ]);
        }

        $result = [];
        foreach (Utils::settle($promises)->wait() as $url => $outcome) {
            if (isset($tooLarge[$url]) || $sinks[$url]->getSize() > self::MAX_SIZE) {
                $result[$url] = null;
                continue;
            }
            if ($outcome['state'] !== 'fulfilled') {
                $reason = $outcome['reason'];
                if ($reason instanceof BadResponseException && $reason->getResponse()->getStatusCode() === 404) {
                    $result[$url] = null;
                    continue;
                }
                $errors[$url] = BlizzardApiException::fromFailure($reason, new Request('GET', $url));
                continue;
            }
            $result[$url] = self::readImage($outcome['value']);
        }
        if ($errors !== [] && !$collect) {
            throw BlizzardApiClient::getMainError($errors);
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
        if ($data === '' || \strlen($data) > self::MAX_SIZE) {
            return null;
        }
        $info = @\getimagesizefromstring($data);
        if ($info === false || $info[0] * $info[1] > self::MAX_PIXELS) {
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
}
