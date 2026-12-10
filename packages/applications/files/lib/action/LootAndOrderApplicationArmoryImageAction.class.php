<?php

namespace wcf\action;

use GuzzleHttp\Psr7\Header;
use Laminas\Diactoros\Response;
use Laminas\Diactoros\Response\EmptyResponse;
use Laminas\Diactoros\Stream;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use wcf\data\lootandorder\application\Application;
use wcf\http\Helper;
use wcf\system\exception\IllegalLinkException;
use wcf\system\lootandorder\application\ApplicationArmory;

/**
 * Avatar und Ganzkörperbild der Armory einer Bewerbung (E17, ab 0.2.0):
 * `index.php?loot-and-order-application-armory-image/&id=…&type=avatar|main&t=…`. Nur für Besucher, die die Bewerbung
 * sehen dürfen (ApplicationArmory::canViewImages()); sonst wie bei einer unbekannten Bewerbung „nicht gefunden“, damit
 * sich nicht erkennen lässt, welche Bewerbungen es gibt. Eine Stunde im Browser-Cache; `private` setzt der Core selbst
 * (EnforceCacheControlPrivate).
 *
 * @license MIT
 */
final class LootAndOrderApplicationArmoryImageAction implements RequestHandlerInterface
{
    #[\Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $parameters = Helper::mapQueryParameters(
            $request->getQueryParams(),
            <<<'EOT'
                array {
                    id: positive-int,
                    type: non-empty-string
                }
                EOT,
        );

        $application = new Application($parameters['id']);
        if (!$application->applicationID || $application->claimTime || !ApplicationArmory::canViewImages($application)) {
            throw new IllegalLinkException();
        }
        $image = ApplicationArmory::getImage($application->applicationID, $parameters['type']);
        if ($image === null || !\in_array($image['mimeType'], ['image/png', 'image/jpeg', 'image/webp'], true)) {
            throw new IllegalLinkException();
        }

        $cacheControl = 'max-age=3600';
        $eTag = '"' . \substr(\sha1($image['data']), 0, 16) . '"';
        $ifNoneMatch = \array_map(
            static fn ($tag) => \preg_replace('~^W/~', '', $tag),
            Header::splitList($request->getHeaderLine('if-none-match'))
        );
        if (\in_array($eTag, $ifNoneMatch, true)) {
            return (new EmptyResponse(304))
                ->withHeader('cache-control', $cacheControl)
                ->withHeader('etag', $eTag);
        }

        $body = new Stream('php://temp', 'wb+');
        $body->write($image['data']);
        $body->rewind();

        return (new Response($body))
            ->withHeader('content-type', $image['mimeType'])
            ->withHeader('content-length', (string)\strlen($image['data']))
            ->withHeader('cache-control', $cacheControl)
            ->withHeader('etag', $eTag)
            ->withHeader('x-content-type-options', 'nosniff')
            ->withHeader('x-robots-tag', 'noindex');
    }
}
