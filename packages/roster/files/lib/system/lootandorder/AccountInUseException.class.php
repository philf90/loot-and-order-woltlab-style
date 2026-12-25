<?php

namespace wcf\system\lootandorder;

/**
 * Das Battle.net-Konto ist bereits mit einem anderen Benutzer verknüpft (CharacterStore::linkBattleNetAccount()).
 *
 * @license MIT
 */
final class AccountInUseException extends \RuntimeException
{
}
