<?php

namespace wcf\action;

use GuzzleHttp\Psr7\Header;
use Laminas\Diactoros\Response;
use Laminas\Diactoros\Response\EmptyResponse;
use Laminas\Diactoros\Stream;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use wcf\data\lootandorder\character\Character;
use wcf\http\Helper;
use wcf\system\exception\IllegalLinkException;
use wcf\system\exception\PermissionDeniedException;
use wcf\system\lootandorder\ArmoryImages;
use wcf\system\lootandorder\CharacterArmory;

/**
 * Liefert ein lokal gespeichertes Armory-Bild aus (ab 0.8.0): `index.php?loot-and-order-armory-image/&key=…`.
 * Schlüssel siehe ArmoryImages::isValidKey(). Charakterbilder nur mit derselben Sichtbarkeit wie die
 * Armory-Seite (CharacterArmory::canView()), eine Stunde im Browser-Cache; Item-Symbole sind statische Spieldaten,
 * eine Woche. `private` setzt der Core für jede Antwort selbst (Middleware EnforceCacheControlPrivate seit 6.0, verwirft
 * `public`), ein geteilter Cache speichert die Bilder also nicht.
 *
 * @license MIT
 */
final class LootAndOrderArmoryImageAction implements RequestHandlerInterface
{
    #[\Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $parameters = Helper::mapQueryParameters(
            $request->getQueryParams(),
            <<<'EOT'
                array {
                    key: non-empty-string
                }
                EOT,
        );

        $key = $parameters['key'];
        $image = ArmoryImages::get($key);
        if ($image === null || !\in_array($image['mimeType'], ['image/png', 'image/jpeg', 'image/webp'], true)) {
            throw new IllegalLinkException();
        }

        if ($image['characterID'] !== null) {
            $character = new Character($image['characterID']);
            if (!$character->characterID) {
                throw new IllegalLinkException();
            }
            if (!CharacterArmory::canViewCurrentUser($character, CharacterArmory::getOwnerUserID($character->characterID))) {
                throw new PermissionDeniedException();
            }
            $cacheControl = 'max-age=3600';
        } else {
            $cacheControl = 'max-age=604800';
        }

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
