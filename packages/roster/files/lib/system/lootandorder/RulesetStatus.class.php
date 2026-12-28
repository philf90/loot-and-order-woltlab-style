<?php

namespace wcf\system\lootandorder;

/**
 * Status des Regelwerks der Gilde (WoW Forever kennt PvP, Normal und Rollenspiel) für die Box „Spielstatus“ (ab Roster 0.30.0,
 * docs/roster-0.30.0-plan.md, Cronjob alle 15 Minuten).
 *
 * Blizzard liefert Art und Text des Status; beobachtet ist bisher nur `UP` / „Verfügbar“. Jede andere Art zeigt die Box mit dem Text
 * von Blizzard. Nach einem Fehler bleibt der letzte Stand, der nach MAX_AGE als unbekannt gilt.
 *
 * @method static array{time: int, result: string, message: string, dataTime: int, rulesetID: int, name: string, type: string, label: string}|null getStatus()
 *
 * @license MIT
 */
final class RulesetStatus
{
    use TStoredStatus;

    public const RESULT_OK = 'ok';

    public const RESULT_ERROR = 'error';

    public const RESULT_NOT_CONFIGURED = 'notConfigured';

    public const RESULT_THROTTLED = 'throttled';

    public const MAX_AGE = 3600;

    private const TYPE_UP = 'UP';

    private const DEFAULT_RULESET = 2;

    private const REGISTRY_STATUS = 'rulesetStatus';

    /**
     * @param ?BlizzardApiClient $client für Tests mit vorgegebenem HTTP-Client; ohne Angabe der echte
     */
    public static function run(?BlizzardApiClient $client = null, ?int $time = null): array
    {
        $time ??= \TIME_NOW;
        $status = ['time' => $time, 'result' => self::RESULT_OK, 'message' => '']
            + (self::getStatus() ?? [])
            + self::getStatusDefaults();

        if ($client === null) {
            if (!BlizzardApiClient::isConfigured()) {
                return self::storeStatus(['result' => self::RESULT_NOT_CONFIGURED] + $status);
            }
            $client = new BlizzardApiClient();
        }

        $rulesetID = self::getRulesetID();
        try {
            $response = $client->getRuleset($rulesetID, CharacterArmory::getLocale());
            $type = $response['status']['type'] ?? null;
            if (!\is_string($type) || $type === '') {
                throw new BlizzardApiException("Ruleset {$rulesetID} not found or without status");
            }
            $status = [
                'dataTime' => $time,
                'rulesetID' => $rulesetID,
                'name' => \mb_substr(ArmoryData::cleanText($response['name'] ?? null) ?? '', 0, 100),
                'type' => \mb_substr($type, 0, 50),
                'label' => \mb_substr(ArmoryData::cleanText($response['status']['name'] ?? null) ?? $type, 0, 100),
            ] + $status;
        } catch (BlizzardApiException $e) {
            $status['result'] = $e->isThrottled() ? self::RESULT_THROTTLED : self::RESULT_ERROR;
            $status['message'] = \mb_substr($e->getMessage(), 0, 300);
        }

        return self::storeStatus($status);
    }

    /**
     * Angaben für die Box. `isKnown` ist false, solange kein höchstens MAX_AGE alter Status des eingestellten Regelwerks vorliegt.
     *
     * @return array{isKnown: bool, isUp: bool, name: string, label: string, time: int}
     */
    public static function getCurrent(int $time): array
    {
        $status = self::getStatus() ?? self::getStatusDefaults();
        $isSame = $status['rulesetID'] === self::getRulesetID();
        $isKnown = $isSame && $status['dataTime'] >= $time - self::MAX_AGE;

        return [
            'isKnown' => $isKnown,
            'isUp' => $isKnown && $status['type'] === self::TYPE_UP,
            'name' => $isSame ? $status['name'] : '',
            'label' => $status['label'],
            'time' => $isSame ? $status['dataTime'] : 0,
        ];
    }

    public static function getRulesetID(): int
    {
        return \defined('LOOTANDORDER_RULESET') ? (int)\LOOTANDORDER_RULESET : self::DEFAULT_RULESET;
    }

    private static function getStatusDefaults(): array
    {
        return ['dataTime' => 0, 'rulesetID' => 0, 'name' => '', 'type' => '', 'label' => ''];
    }
}
