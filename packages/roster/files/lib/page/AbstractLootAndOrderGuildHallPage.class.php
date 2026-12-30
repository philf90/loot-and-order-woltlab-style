<?php

namespace wcf\page;

use wcf\system\lootandorder\ArmoryImages;
use wcf\system\lootandorder\ArmoryView;
use wcf\system\lootandorder\GameData;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;

/**
 * Gemeinsames der Seiten der Gildenhalle (ab Roster 0.29.0, docs/roster-0.29.0-plan.md): Gruppenrecht, Reiter und Klassensymbole.
 * Jeder Reiter ist eine eigene Seite; in der page.xml ist der Überblick (LootAndOrderGuildHallPage) die übergeordnete Seite, damit
 * Menü und Brotkrumen stimmen.
 *
 * @license MIT
 */
abstract class AbstractLootAndOrderGuildHallPage extends AbstractPage
{
    /** Eigenes Gruppenrecht, Vorgabe nur Administratoren (Entscheidung des Inhabers 2026-12-27, 0.28.0 E2) */
    public const PERMISSION = 'user.lootandorder.canViewGuildHall';

    /** Reiter: Schlüssel der Sprachvariablen => Seite */
    private const TABS = [
        'overview' => LootAndOrderGuildHallPage::class,
        'quests' => LootAndOrderGuildHallQuestsPage::class,
        'chronicle' => LootAndOrderGuildHallChroniclePage::class,
        'fame' => LootAndOrderGuildHallFamePage::class,
        'workbench' => LootAndOrderGuildHallWorkbenchPage::class,
        'raid' => LootAndOrderGuildHallRaidPage::class,
    ];

    /**
     * @inheritDoc
     */
    public $neededPermissions = [self::PERMISSION];

    #[\Override]
    public function assignVariables()
    {
        parent::assignVariables();

        $iconTimes = ArmoryImages::getTimes(ArmoryImages::gameIconKeys(\array_keys(GameData::SPECIALIZATIONS), []));
        $classIconUrls = [];
        foreach (\array_keys(GameData::SPECIALIZATIONS) as $classID) {
            $classIconUrls[$classID] = ArmoryView::imageUrl("class-{$classID}", $iconTimes);
        }
        $tabs = [];
        foreach (self::TABS as $key => $page) {
            $tabs[$key] = [
                'link' => LinkHandler::getInstance()->getControllerLink($page),
                'active' => $page === static::class,
            ];
        }

        WCF::getTPL()->assign([
            'classIconUrls' => $classIconUrls,
            'guildHallTabs' => $tabs,
        ]);
    }

    /**
     * Datum in der Sprache und Zeitzone des Benutzers. `$skeleton` nennt nur die Bestandteile (z. B. „dMMM“), die Reihenfolge
     * bestimmt die Sprache.
     */
    protected static function formatDate(int $time, string $skeleton, ?\DateTimeZone $timeZone = null): string
    {
        $locale = WCF::getLanguage()->getLocale();
        $pattern = (new \IntlDatePatternGenerator($locale))->getBestPattern($skeleton);

        return (string)\IntlDateFormatter::formatObject(
            (new \DateTimeImmutable("@{$time}"))->setTimezone($timeZone ?? WCF::getUser()->getTimeZone()),
            $pattern !== false ? $pattern : null,
            $locale
        );
    }

    /**
     * Ergänzt Einträge aus DungeonChronicle um Tag, Monat und die Angabe für `<time datetime>`.
     *
     * @param array{time: int, ...} $entry
     * @return array{time: int, date: string, isoDate: string, monthName: string, ...}
     */
    protected static function addDates(array $entry): array
    {
        return $entry + [
            'date' => self::formatDate($entry['time'], 'dMMM'),
            'isoDate' => (new \DateTimeImmutable("@{$entry['time']}"))->setTimezone(WCF::getUser()->getTimeZone())->format('Y-m-d'),
            'monthName' => self::formatDate($entry['time'], 'yMMMM'),
        ];
    }
}
