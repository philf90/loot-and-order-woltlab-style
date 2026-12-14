<?php

namespace wcf\system\endpoint\controller\lootandorder\raids;

use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use wcf\data\lootandorder\raid\Raid;
use wcf\data\lootandorder\raid\RaidAction;
use wcf\http\Helper;
use wcf\system\endpoint\DeleteRequest;
use wcf\system\endpoint\IController;
use wcf\system\WCF;

/**
 * Löscht eine Raid-Vorlage (ACP-Liste, DeleteInteraction). Kategorie-Zuordnungen entfallen per Fremdschlüssel;
 * Anmeldungen bleiben, werden aber ohne Vorlage nicht mehr angezeigt.
 *
 * @license MIT
 */
#[DeleteRequest('/lootandorder/raids/{id:\d+}')]
final class DeleteRaid implements IController
{
    #[\Override]
    public function __invoke(ServerRequestInterface $request, array $variables): ResponseInterface
    {
        $raid = Helper::fetchObjectFromRequestParameter($variables['id'], Raid::class);
        WCF::getSession()->checkPermissions([RaidAction::PERMISSION]);

        (new RaidAction([$raid], 'delete'))->executeAction();

        return new JsonResponse([]);
    }
}
