<?php

namespace wcf\system\lootandorder\application;

use wcf\system\lootandorder\ArmoryView;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\WCF;

/**
 * Charaktere des Battle.net-Kontos als HTML (Symbole von Klasse und Volk, Name, Stufe, Klasse, Volk): für die Auswahl im
 * Bewerbungsformular und (ab 0.4.2) für die Liste der Charaktere, die schon in der Gilde sind. Die Stufe stammt aus der
 * Antwort von Blizzard bei der Anmeldung mit Battle.net.
 *
 * @license MIT
 */
final class ApplicationCharacterOptions
{
    /**
     * @param list<array> $characters wie in ApplicationService::SESSION_SELECTION
     * @param bool $showHint Hinweis „Armory erst ab Stufe 10“
     * @return array<int, string> Blizzard-Charakter-ID => HTML; die Texte darin sind maskiert
     */
    public static function render(array $characters, bool $showHint = true): array
    {
        if ($characters === []) {
            return [];
        }

        $iconTimes = self::loadGameIcons(\array_column($characters, 'classID'), \array_column($characters, 'raceID'));
        $options = [];
        foreach ($characters as $character) {
            $className = WCF::getLanguage()->get('wcf.lootandorder.class.' . $character['classID'], true);
            $raceName = WCF::getLanguage()->get('wcf.lootandorder.race.' . $character['raceID'], true);
            $icons = [];
            foreach (["class-{$character['classID']}" => $className, "race-{$character['raceID']}" => $raceName] as $key => $title) {
                $icons[] = [
                    'url' => isset($iconTimes[$key]) ? ArmoryView::imageUrl($key, $iconTimes) : null,
                    'title' => $title,
                ];
            }
            // Für manche Völker ist kein Symbol bekannt (CharacterArmory::RACE_ICONS): Platzhalter wie im Roster (ab
            // 0.4.2); ohne jedes Symbol, z. B. wenn die API nicht antwortet, bleibt es beim Text
            if (\array_filter(\array_column($icons, 'url')) === []) {
                $icons = [];
            }
            $options[$character['blizzardCharacterID']] = WCF::getTPL()->render('wcf', '__lootAndOrderApplicationOption', [
                'optionLabel' => WCF::getLanguage()->getDynamicVariable(
                    'wcf.lootandorder.application.characterOption',
                    [
                        'name' => ApplicationRules::fullName($character['name'], $character['surname'] ?? ''),
                        'level' => $character['level'],
                        'className' => $className,
                        'raceName' => $raceName,
                    ]
                ),
                'optionImages' => $icons,
                'optionRole' => null,
                // unter Stufe 10 gibt es laut Inhaber noch kein Armory-Profil (ab 0.2.3, nicht selbst geprüft)
                'optionHint' => $showHint && (int)$character['level'] < ApplicationRules::ARMORY_MIN_LEVEL
                    ? WCF::getLanguage()->getDynamicVariable(
                        'wcf.lootandorder.application.characterOption.armoryMinLevel',
                        ['level' => ApplicationRules::ARMORY_MIN_LEVEL]
                    )
                    : null,
            ]);
        }

        return $options;
    }

    /**
     * Gespeicherte Klassen- und Volks-Symbole; fehlende holt das Roster-Paket über die API (ab 0.2.1, Roster 0.8.4).
     * Ein Fehler beim Abruf wird protokolliert, das Formular erscheint dann ohne die fehlenden Symbole.
     *
     * @param list<mixed> $classIDs
     * @param list<mixed> $raceIDs
     * @return array<string, int>
     */
    private static function loadGameIcons(array $classIDs, array $raceIDs): array
    {
        $classIDs = \array_map('intval', $classIDs);
        $raceIDs = \array_map('intval', $raceIDs);
        // ab 0.4.0 (K10): beim Absenden keine Anfrage an Blizzard, sonst wartet der Bewerber auf eine langsame API
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' && BlizzardApiClient::isConfigured()) {
            try {
                $client = new BlizzardApiClient();

                return (new CharacterArmory($client))->storeGameIcons($client, $classIDs, $raceIDs, \TIME_NOW);
            } catch (\Throwable $e) {
                \wcf\functions\exception\logThrowable($e);
            }
        }

        return CharacterArmory::getImageTimes(CharacterArmory::gameIconKeys($classIDs, $raceIDs));
    }
}
