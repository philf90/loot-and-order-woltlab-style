<?php

namespace wcf\system\lootandorder;

use wcf\util\JSON;

/**
 * Hält das Verzeichnis der Quests und die Angaben der gebrauchten aktuell (ab Roster 0.33.0, docs/roster-0.33.0-plan.md, Cronjob alle
 * 15 Minuten):
 *
 * 1. Verzeichnis (QuestDirectory) einmal pro Woche: Blizzard ordnet die Quests in Arten, Gebiete und Kategorien, zusammen 176 Gruppen mit je
 *    einem Abruf. Ein Lauf hört nach TIME_BUDGET auf, der nächste macht dort weiter.
 * 2. Angaben der Quests, die in Beiträgen stehen oder ein Charakter offen hat, und Symbole ihrer Belohnungen (QuestDetails).
 *
 * Nach einem Fehler bleibt der letzte Stand; der nächste Lauf wiederholt nur die fehlenden Gruppen. `dataTime` ist der Beginn des letzten
 * vollständigen Durchgangs, 0 = noch keiner; `walk` der laufende (null = keiner): Beginn, noch offene Gruppen, Zahl der gelesenen Quests.
 * QuestRefresh (ab 0.28.0) bleibt davon unberührt: Es benennt die offenen Quests der Charaktere.
 *
 * @method static array{time: int, result: string, message: string, details: int, icons: int, dataTime: int, basis: string, walk: ?array{start: int, groups: list<string>, count: int}}|null getStatus()
 *
 * @license MIT
 */
final class QuestLinkRefresh
{
    use TStoredStatus;

    public const RESULT_OK = 'ok';

    public const RESULT_ERROR = 'error';

    public const RESULT_NOT_CONFIGURED = 'notConfigured';

    public const RESULT_THROTTLED = 'throttled';

    private const MAX_AGE = 7 * 86400;

    private const TIME_BUDGET = 20;

    /** Gruppen, die gleichzeitig abgerufen werden */
    private const GROUP_BATCH = 10;

    /** Bei Änderungen am gespeicherten Umfang erhöhen: Der erste Lauf nach dem Update liest dann alles neu */
    private const DATA_VERSION = 1;

    private const REGISTRY_STATUS = 'questLinkRefresh';

    /**
     * @param ?BlizzardApiClient $client für Tests mit vorgegebenem HTTP-Client; ohne Angabe der echte
     * @param ?\Closure(): float $clock Sekundenzähler für das Zeitbudget (Tests); ohne Angabe microtime(true)
     */
    public static function run(?BlizzardApiClient $client = null, ?int $time = null, ?\Closure $clock = null): array
    {
        $time ??= \TIME_NOW;
        $clock ??= static fn (): float => \microtime(true);
        $status = [
            'time' => $time,
            'result' => self::RESULT_OK,
            'message' => '',
            'details' => 0,
            'icons' => 0,
        ] + (self::getStatus() ?? []) + self::getStatusDefaults();

        if ($client === null) {
            if (!BlizzardApiClient::isConfigured()) {
                return self::storeStatus(['result' => self::RESULT_NOT_CONFIGURED] + $status);
            }
            $client = new BlizzardApiClient();
        }

        $basis = self::getBasis($client);
        if ($status['basis'] !== $basis) {
            QuestDirectory::invalidate();
            $status = ['basis' => $basis, 'dataTime' => 0, 'walk' => null] + $status;
        }

        $error = null;
        try {
            if ($status['walk'] === null && $status['dataTime'] < $time - self::MAX_AGE) {
                $status['walk'] = ['start' => $time, 'groups' => self::getGroups($client), 'count' => 0];
            }
            self::walk($client, $status, $clock);
        } catch (BlizzardApiException $e) {
            $error = $e;
        }
        if (!$error?->isThrottled()) {
            $status = QuestDetails::refreshUsed($client, $time, $detailsError) + $status;
            $error = $detailsError?->isThrottled() ? $detailsError : ($error ?? $detailsError);
        }
        if ($error !== null) {
            $status['result'] = $error->isThrottled() ? self::RESULT_THROTTLED : self::RESULT_ERROR;
            $status['message'] = \mb_substr($error->getMessage(), 0, 300);
        }

        return self::storeStatus($status);
    }

    /**
     * @return list<string> z. B. `area/17`
     */
    private static function getGroups(BlizzardApiClient $client): array
    {
        $groups = [];
        foreach ($client->getQuestGroupIndexes(CharacterArmory::getLocale()) as $kind => $ids) {
            foreach ($ids as $id) {
                $groups[] = "{$kind}/{$id}";
            }
        }

        return $groups;
    }

    /**
     * Liest die offenen Gruppen, bis das Zeitbudget verbraucht ist, und hält den Fortschritt in $status fest.
     *
     * @param \Closure(): float $clock
     */
    private static function walk(BlizzardApiClient $client, array &$status, \Closure $clock): void
    {
        $start = $clock();
        while ($status['walk'] !== null && $clock() - $start < self::TIME_BUDGET) {
            ['start' => $seen, 'groups' => $groups, 'count' => $count] = $status['walk'];
            $batch = \array_slice($groups, 0, self::GROUP_BATCH);
            $errors = [];
            $responses = $client->getQuestGroups($batch, CharacterArmory::getLocale(), $errors);
            $done = [];
            foreach ($responses as $group => $response) {
                if ($response !== null && !QuestDirectory::isForever($response)) {
                    $errors[$group] = new BlizzardApiException("Quest group '{$group}' is not from WoW Forever");
                    continue;
                }
                // null: Die Gruppe steht im Index, aber Blizzard kennt sie nicht
                $count += $response !== null ? QuestDirectory::storeGroup(\explode('/', $group)[0], $response, $seen) : 0;
                $done[] = $group;
            }
            $status['walk'] = ['start' => $seen, 'groups' => \array_values(\array_diff($groups, $done)), 'count' => $count];
            if ($errors !== []) {
                throw BlizzardApiClient::getMainError($errors);
            }
            if ($status['walk']['groups'] !== []) {
                continue;
            }

            $status['walk'] = null;
            if ($count === 0) {
                throw new BlizzardApiException('Quest groups are empty');
            }
            $status['dataTime'] = $seen;
            QuestDirectory::deleteExpired($seen);
        }
    }

    /**
     * Wovon Namen und Angaben abhängen; bei einer Änderung wird alles neu gelesen.
     */
    private static function getBasis(BlizzardApiClient $client): string
    {
        return \hash('sha256', JSON::encode([
            self::DATA_VERSION,
            $client->getApiBaseUrl(),
            BlizzardApiClient::getForeverNamespace(),
            CharacterArmory::getLocale(),
        ]));
    }

    private static function getStatusDefaults(): array
    {
        return ['dataTime' => 0, 'basis' => '', 'walk' => null, 'details' => 0, 'icons' => 0];
    }
}
