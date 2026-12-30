<?php

namespace wcf\action;

use GuzzleHttp\Psr7\Header;
use Laminas\Diactoros\Response;
use Laminas\Diactoros\Response\EmptyResponse;
use Laminas\Diactoros\Stream;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use wcf\http\Helper;
use wcf\system\exception\IllegalLinkException;
use wcf\system\exception\PermissionDeniedException;
use wcf\system\lootandorder\QuestMaps;

/**
 * Liefert die Karte einer Zone aus (ab 0.36.0): `index.php?loot-and-order-quest-map/&map=1454&v=…`, nur mit eingeschalteter Einstellung und
 * dem Recht der Gruppe. Eine Woche im Cache des Browsers (`private`: nicht in dem eines Proxys, der sie auch Gästen gäbe); nach einem neuen Bild ändert sich `v`.
 *
 * @license MIT
 */
final class LootAndOrderQuestMapAction implements RequestHandlerInterface
{
    #[\Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $parameters = Helper::mapQueryParameters(
            $request->getQueryParams(),
            <<<'EOT'
                array {
                    map: positive-int
                }
                EOT,
        );

        if (!QuestMaps::isEnabled()) {
            throw new IllegalLinkException();
        }
        if (!QuestMaps::canView()) {
            throw new PermissionDeniedException();
        }
        $map = QuestMaps::get($parameters['map']);
        if ($map === null) {
            throw new IllegalLinkException();
        }

        $eTag = '"' . \substr($map['hash'], 0, 16) . '"';
        $ifNoneMatch = \array_map(
            static fn ($tag) => \preg_replace('~^W/~', '', $tag),
            Header::splitList($request->getHeaderLine('if-none-match'))
        );
        if (\in_array($eTag, $ifNoneMatch, true)) {
            return (new EmptyResponse(304))
                ->withHeader('cache-control', 'private, max-age=604800')
                ->withHeader('etag', $eTag);
        }

        $body = new Stream('php://temp', 'wb+');
        $body->write($map['data']);
        $body->rewind();

        return (new Response($body))
            ->withHeader('content-type', $map['mimeType'])
            ->withHeader('content-length', (string)\strlen($map['data']))
            ->withHeader('cache-control', 'private, max-age=604800')
            ->withHeader('etag', $eTag)
            ->withHeader('x-content-type-options', 'nosniff')
            ->withHeader('x-robots-tag', 'noindex');
    }
}
