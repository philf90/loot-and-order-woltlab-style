<?php

namespace wcf\system\lootandorder;

use wcf\data\user\group\UserGroup;
use wcf\data\user\UserAction;
use wcf\system\registry\RegistryHandler;
use wcf\system\WCF;
use wcf\util\JSON;

/**
 * Weist die Gruppe für Gildenmitglieder (Option `lootandorder_guild_member_group`, ab 0.15.0) zu und entzieht sie
 * (docs/roster-0.15.0-plan.md, Entscheidung des Inhabers 2026-12-13 „Weg C“).
 *
 * Gildenmitglied ist, wer mindestens einen Charakter mit Gildenrang zugeordnet hat, per Battle.net oder per Offizier
 * (TrophyConditionSql::GUILD_CHARACTERS, dieselbe Menge wie die Trophäe „Unter dem Banner“). Die Gruppe gehört dem
 * Paket: Jeder Abgleich macht ihre Mitglieder deckungsgleich mit dieser Menge, auch von Hand hinzugefügte Benutzer
 * werden entfernt.
 *
 * Wählbar sind nur Gruppen vom Typ „Sonstige“ ohne Administrations- und Moderationsrechte (getEligibility()); eine
 * gespeicherte Gruppe, die das nicht mehr erfüllt, wird nicht abgeglichen.
 *
 * Aufrufer: Gilden-Cronjob (stündlich, immer), ACP-Knopf „Gilde jetzt abgleichen“, Battle.net verknüpfen und trennen,
 * Charakter zuordnen und Zuordnung entfernen (ACP), ProfileRefresh nach gelöschten Charakteren. Der Status des letzten
 * Abgleichs liegt in der Registry (nur Zeit, Ergebnis, Gruppe und Anzahlen, keine Benutzer).
 *
 * @license MIT
 */
final class GuildMemberGroupSync
{
    public const RESULT_OK = 'ok';

    public const RESULT_DISABLED = 'disabled';

    public const RESULT_GROUP_MISSING = 'groupMissing';

    public const RESULT_GROUP_NOT_ELIGIBLE = 'groupNotEligible';

    public const ELIGIBLE = 'eligible';

    public const NOT_ELIGIBLE_TYPE = 'type';

    public const NOT_ELIGIBLE_ADMIN = 'admin';

    public const NOT_ELIGIBLE_RIGHTS = 'rights';

    private const REGISTRY_PACKAGE = 'de.pf90.lootandorder.roster';

    private const REGISTRY_STATUS = 'guildMemberGroup';

    /**
     * Zuletzt gelesener bzw. geschriebener Status dieser Anfrage (wie GuildRosterSync::$status).
     */
    private static ?array $status = null;

    private function __construct()
    {
    }

    /**
     * Die eingestellte Gruppen-ID (0 = aus).
     */
    public static function getGroupID(): int
    {
        return \defined('LOOTANDORDER_GUILD_MEMBER_GROUP') ? \max(0, (int)\LOOTANDORDER_GUILD_MEMBER_GROUP) : 0;
    }

    /**
     * Ob die Gruppe zugewiesen werden darf: Typ „Sonstige“, keine Administratorgruppe und kein eigener Wert, der ein
     * Gruppenrecht `admin.*` oder `mod.*` gewährt (alles außer leer, 0 und -1 „Nie“). Nur die Werte dieser Gruppe zählen;
     * was andere Gruppen des Benutzers gewähren, ändert die Zuweisung nicht.
     *
     * @return string self::ELIGIBLE oder ein Grund self::NOT_ELIGIBLE_*
     */
    public static function getEligibility(UserGroup $group): string
    {
        if ((int)$group->groupType !== UserGroup::OTHER) {
            return self::NOT_ELIGIBLE_TYPE;
        }
        if ($group->isAdminGroup()) {
            return self::NOT_ELIGIBLE_ADMIN;
        }
        if (self::getGrantedPrivilegedOptions((int)$group->groupID) !== []) {
            return self::NOT_ELIGIBLE_RIGHTS;
        }

        return self::ELIGIBLE;
    }

    /**
     * Namen der Gruppenrechte `admin.*` und `mod.*`, die die Gruppe mit eigenem Wert gewährt.
     *
     * @return list<string>
     */
    public static function getGrantedPrivilegedOptions(int $groupID): array
    {
        $sql = "SELECT      group_option.optionName, option_value.optionValue
                FROM        wcf1_user_group_option_value option_value
                INNER JOIN  wcf1_user_group_option group_option
                ON          group_option.optionID = option_value.optionID
                WHERE       option_value.groupID = ?
                        AND (group_option.optionName LIKE ? OR group_option.optionName LIKE ?)";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$groupID, 'admin.%', 'mod.%']);
        $granted = [];
        while ($row = $statement->fetchArray()) {
            $value = \trim((string)$row['optionValue']);
            if ($value !== '' && $value !== '0' && $value !== '-1') {
                $granted[] = $row['optionName'];
            }
        }
        \sort($granted);

        return $granted;
    }

    /**
     * Benutzer, die die Bedingung erfüllen (aufsteigend).
     *
     * @return list<int>
     */
    public static function getQualifiedUserIDs(): array
    {
        $sql = "SELECT  DISTINCT c2u.userID
                FROM    " . TrophyConditionSql::GUILD_CHARACTERS . "
                INNER JOIN wcf1_user user_table
                ON      user_table.userID = c2u.userID
                ORDER BY c2u.userID";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute();

        return \array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * @return list<int>
     */
    public static function getMemberIDs(int $groupID): array
    {
        $sql = "SELECT      userID
                FROM        wcf1_user_to_group
                WHERE       groupID = ?
                ORDER BY    userID";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$groupID]);

        return \array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * Gleicht die Gruppe ab. Gibt den gespeicherten Status zurück. $groupID nur für Tests (sonst die Option); die
     * Gruppe wird direkt aus der Datenbank gelesen, nicht aus dem Gruppen-Cache.
     *
     * @return array{time: int, result: string, groupID: int, members: int, added: int, removed: int}
     */
    public static function run(?int $groupID = null, ?int $time = null): array
    {
        $groupID ??= self::getGroupID();
        if ($groupID <= 0) {
            return self::saveStatus(self::RESULT_DISABLED, 0, $time);
        }
        $group = new UserGroup($groupID);
        if (!$group->groupID) {
            return self::saveStatus(self::RESULT_GROUP_MISSING, $groupID, $time);
        }
        if (self::getEligibility($group) !== self::ELIGIBLE) {
            return self::saveStatus(self::RESULT_GROUP_NOT_ELIGIBLE, $groupID, $time);
        }

        $qualified = self::getQualifiedUserIDs();
        $current = self::getMemberIDs($groupID);
        $add = \array_values(\array_diff($qualified, $current));
        $remove = \array_values(\array_diff($current, $qualified));

        if ($add !== []) {
            (new UserAction($add, 'addToGroups', [
                'groups' => [$groupID],
                'addDefaultGroups' => false,
                'deleteOldGroups' => false,
            ]))->executeAction();
        }
        if ($remove !== []) {
            (new UserAction($remove, 'removeFromGroups', [
                'groups' => [$groupID],
            ]))->executeAction();
        }

        return self::saveStatus(
            self::RESULT_OK,
            $groupID,
            $time,
            \count(self::getMemberIDs($groupID)),
            \count($add),
            \count($remove)
        );
    }

    /**
     * Wie run(), Fehler landen im Fehlerprotokoll statt die auslösende Aktion abzubrechen.
     */
    public static function runSafely(): void
    {
        try {
            self::run();
        } catch (\Throwable $e) {
            \wcf\functions\exception\logThrowable($e);
        }
    }

    /**
     * @return array{time: int, result: string, groupID: int, members: int, added: int, removed: int}|null
     */
    public static function getStatus(): ?array
    {
        if (self::$status !== null) {
            return self::$status;
        }

        $value = RegistryHandler::getInstance()->get(self::REGISTRY_PACKAGE, self::REGISTRY_STATUS);
        if ($value === null) {
            return null;
        }
        $data = JSON::decode($value, true);
        self::$status = \is_array($data) ? $data : null;

        return self::$status;
    }

    private static function saveStatus(
        string $result,
        int $groupID,
        ?int $time,
        int $members = 0,
        int $added = 0,
        int $removed = 0
    ): array {
        $status = [
            'time' => $time ?? \TIME_NOW,
            'result' => $result,
            'groupID' => $groupID,
            'members' => $members,
            'added' => $added,
            'removed' => $removed,
        ];
        RegistryHandler::getInstance()->set(self::REGISTRY_PACKAGE, self::REGISTRY_STATUS, JSON::encode($status));
        self::$status = $status;

        return $status;
    }
}
