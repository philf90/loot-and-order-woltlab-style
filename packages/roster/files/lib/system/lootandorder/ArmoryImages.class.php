<?php

namespace wcf\system\lootandorder;

use wcf\system\WCF;

/**
 * Lokal gespeicherte Bilder der Armory (Tabelle `lootandorder_armory_image`): Charakterbilder und Symbole für Gegenstände, Klassen,
 * Völker, Spezialisierungen und Berufe. Der Browser lädt dadurch keine Bilder von Blizzard-Servern. Bis 0.25.0 Teil von
 * CharacterArmory.
 *
 * @license MIT
 */
final class ArmoryImages
{
    public const CHARACTER_IMAGE_TTL = 86400;

    /**
     * Dateinamen der Volks-Symbole auf Blizzards Bildserver (Verzeichnis der Klassensymbole). Die API liefert keine
     * Volks-Symbole; die Namen folgen der Benennung der Spieldateien und wurden 2026-12-11 unter `forever-eu/icons/56/`
     * einzeln geprüft (HTTP 200). Ohne Symbol (HTTP 403 für alle geprüften Namen): 4 Nachtelf, 95 und 96
     * Himmelsgeborene; dort zeigt die Seite nur den Text. Weibliche Varianten fehlen dort (`race_orc_female` 403).
     */
    public const RACE_ICONS = [
        1 => 'race_human_male.jpg',
        2 => 'race_orc_male.jpg',
        3 => 'race_dwarf_male.jpg',
        5 => 'race_undead_male.jpg',
        6 => 'race_tauren_male.jpg',
        7 => 'race_gnome_male.jpg',
        8 => 'race_troll_male.jpg',
    ];

    /**
     * Schlüssel lokal gespeicherter Bilder: „character-<id>-avatar“, „character-<id>-main“, „item-<mediaID>“, ab 0.8.4
     * „class-<Klassen-ID>“ und „race-<Volk-ID>“, ab 0.20.0 „spec-<Spezialisierungs-ID>“, ab 0.25.0
     * „prof-<Berufs-ID>“ (storeGameIcons()), ab 0.27.0 „spell-<Zauber-ID>“ (Talente, storeSpellIcons()).
     */
    public static function isValidKey(string $key): bool
    {
        return (bool)\preg_match(
            '~^(?:character-[1-9]\d{0,9}-(?:avatar|main)|(?:item|spell)-[1-9]\d{0,9}|(?:class|race|spec|prof)-[1-9]\d{0,2})$~',
            $key
        );
    }

    /**
     * Gespeichertes Bild oder null.
     *
     * @return array{characterID: ?int, mimeType: string, data: string, time: int}|null
     */
    public static function get(string $key): ?array
    {
        if (!self::isValidKey($key)) {
            return null;
        }
        $sql = "SELECT  characterID, mimeType, data, time
                FROM    wcf1_lootandorder_armory_image
                WHERE   imageKey = ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$key]);
        $row = $statement->fetchArray();
        if ($row === false || !\is_string($row['data']) || $row['data'] === '') {
            return null;
        }

        return [
            'characterID' => $row['characterID'] !== null ? (int)$row['characterID'] : null,
            'mimeType' => (string)$row['mimeType'],
            'data' => $row['data'],
            'time' => (int)$row['time'],
        ];
    }

    /**
     * Zeitpunkte der gespeicherten Bilder je Schlüssel (für die Anzeige: Bild vorhanden, Cache-Parameter der Adresse).
     *
     * @param list<string> $keys
     * @return array<string, int>
     */
    public static function getTimes(array $keys): array
    {
        $keys = \array_values(\array_filter($keys, self::isValidKey(...)));
        if ($keys === []) {
            return [];
        }
        $sql = "SELECT  imageKey, time
                FROM    wcf1_lootandorder_armory_image
                WHERE   imageKey IN (?" . \str_repeat(',?', \count($keys) - 1) . ")";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute($keys);

        return \array_map('intval', $statement->fetchMap('imageKey', 'time'));
    }

    /**
     * Item-Symbole, die noch nicht (oder vor über 30 Tagen) gespeichert wurden, abrufen und speichern; setzt
     * `hasIcon` je Item. Öffentlich seit 0.8.3 (Armory der Bewerbungen; Symbole sind nicht personenbezogen und liegen
     * für alle in der Roster-Tabelle). Ab 0.22.0 hält ein fehlerhaftes Symbol die übrigen nicht auf: Alle gelieferten
     * werden gespeichert, erst danach wirft die Methode den Fehler.
     *
     * @template TKey of array-key
     * @param array<TKey, array> $items
     * @return array<TKey, array>
     */
    public static function storeItemIcons(BlizzardApiClient $client, array $items, int $time): array
    {
        $mediaIDs = \array_values(\array_unique(\array_filter(\array_map(
            static fn (array $item) => $item['mediaID'] ?? null,
            $items
        ))));
        $known = self::getTimes(\array_map(static fn (int $id) => "item-{$id}", $mediaIDs));
        $missing = \array_values(\array_filter(
            $mediaIDs,
            static fn (int $id) => ($known["item-{$id}"] ?? 0) < $time - ProfileRefresh::EXPIRE_AGE + self::CHARACTER_IMAGE_TTL
        ));

        if ($missing !== []) {
            $urls = $errors = $imageErrors = [];
            foreach ($client->getItemMedia($missing, $errors) as $mediaID => $media) {
                $icon = ArmoryData::itemIcon($media);
                if ($icon !== null) {
                    $urls[$mediaID] = $icon['url'];
                }
            }
            // nach einer Drosselung beim Abruf der Medien wirft downloadImages() sofort, ohne Anfrage
            $images = $urls !== [] ? $client->downloadImages(\array_values($urls), $imageErrors) : [];
            foreach ($urls as $mediaID => $url) {
                if (($image = $images[$url] ?? null) !== null) {
                    self::saveImage("item-{$mediaID}", null, $image, $time);
                    $known["item-{$mediaID}"] = $time;
                }
            }
            if ($errors !== [] || $imageErrors !== []) {
                throw BlizzardApiClient::getMainError(\array_merge(\array_values($errors), \array_values($imageErrors)));
            }
        }

        return self::markIcons($items, $known);
    }

    /**
     * Symbole von Zaubern (Talente, TalentTreeRefresh) abrufen und speichern (ab 0.27.0). Wie storeItemIcons(): Ein
     * fehlerhaftes Symbol hält die übrigen nicht auf, erst danach wirft die Methode den Fehler. Mehrere Zauber teilen sich
     * dieselbe Datei; downloadImages() lädt jede Adresse nur einmal.
     *
     * @param list<int> $spellIDs
     */
    public static function storeSpellIcons(BlizzardApiClient $client, array $spellIDs, int $time): void
    {
        $urls = $errors = $imageErrors = [];
        foreach ($client->getSpellMedia($spellIDs, $errors) as $spellID => $media) {
            $icon = ArmoryData::itemIcon($media);
            if ($icon !== null) {
                $urls[$spellID] = $icon['url'];
            }
        }
        $images = $urls !== [] ? $client->downloadImages(\array_values($urls), $imageErrors) : [];
        foreach ($urls as $spellID => $url) {
            if (($image = $images[$url] ?? null) !== null) {
                self::saveImage("spell-{$spellID}", null, $image, $time);
            }
        }
        if ($errors !== [] || $imageErrors !== []) {
            throw BlizzardApiClient::getMainError(\array_merge(\array_values($errors), \array_values($imageErrors)));
        }
    }

    /**
     * Setzt `hasIcon` je Item nach den gespeicherten Symbolen (öffentlich seit 0.8.3).
     *
     * @param array<string, array> $items
     * @param ?array<string, int> $known Zeitpunkte je Bildschlüssel; null = aus der Datenbank lesen
     * @return array<string, array>
     */
    public static function markIcons(array $items, ?array $known = null): array
    {
        $known ??= self::getTimes(\array_values(\array_filter(\array_map(
            static fn (array $item) => isset($item['mediaID']) ? "item-{$item['mediaID']}" : null,
            $items
        ))));
        foreach ($items as $slot => $item) {
            $items[$slot]['hasIcon'] = isset($item['mediaID'], $known["item-{$item['mediaID']}"]);
        }

        return $items;
    }

    /**
     * Bildschlüssel der Klassen- und Volks-Symbole (Völker nur mit bekanntem Symbol, RACE_ICONS). Seit 0.8.4; ab 0.20.0
     * auch der Spezialisierungs-Symbole (nur bekannte Spezialisierungen, GameData::isSpecialization()), ab 0.25.0 der
     * Berufs-Symbole (nur bekannte Berufe, GameData::isKnownProfession()).
     *
     * @param list<int> $classIDs
     * @param list<int> $raceIDs
     * @param list<int> $specializationIDs
     * @param list<int> $professionIDs
     * @return list<string>
     */
    public static function gameIconKeys(
        array $classIDs,
        array $raceIDs,
        array $specializationIDs = [],
        array $professionIDs = []
    ): array {
        $keys = [];
        foreach (self::positiveIDs($classIDs) as $classID) {
            $keys[] = "class-{$classID}";
        }
        foreach (self::positiveIDs($raceIDs) as $raceID) {
            if (isset(self::RACE_ICONS[$raceID])) {
                $keys[] = "race-{$raceID}";
            }
        }
        foreach (self::specializationIconIDs($specializationIDs) as $specializationID) {
            $keys[] = "spec-{$specializationID}";
        }
        foreach (self::professionIconIDs($professionIDs) as $professionID) {
            $keys[] = "prof-{$professionID}";
        }

        return $keys;
    }

    /**
     * Klassen- und Volks-Symbole, die noch nicht (oder vor über 30 Tagen) gespeichert wurden, abrufen und speichern
     * (wie storeItemIcons(); nicht personenbezogen, für alle ausgeliefert). Klassen über die API
     * (getPlayableClassMedia()), Völker mit dem Dateinamen aus RACE_ICONS im Verzeichnis eines Klassensymbols
     * (ArmoryData::siblingIconUrl()). Seit 0.8.4. Ab 0.20.0 auch Spezialisierungs-Symbole über die API
     * (getPlayableSpecializationMedia()); der Parameter steht hinten, damit bestehende Aufrufe (Bewerbungspaket)
     * unverändert gelten. Ab 0.25.0 ebenso Berufs-Symbole (getProfessionMedia()).
     *
     * @param list<int> $classIDs
     * @param list<int> $raceIDs
     * @param list<int> $specializationIDs
     * @param list<int> $professionIDs
     * @return array<string, int> Zeitpunkte je Bildschlüssel (gespeicherte Symbole)
     */
    public static function storeGameIcons(
        BlizzardApiClient $client,
        array $classIDs,
        array $raceIDs,
        int $time,
        array $specializationIDs = [],
        array $professionIDs = []
    ): array {
        $classIDs = self::positiveIDs($classIDs);
        $known = self::getTimes(self::gameIconKeys($classIDs, $raceIDs, $specializationIDs, $professionIDs));
        $stale = static fn (string $key): bool
            => ($known[$key] ?? 0) < $time - ProfileRefresh::EXPIRE_AGE + self::CHARACTER_IMAGE_TTL;
        $classes = \array_values(\array_filter($classIDs, static fn (int $id) => $stale("class-{$id}")));
        $races = \array_values(\array_filter(
            self::positiveIDs($raceIDs),
            static fn (int $id) => isset(self::RACE_ICONS[$id]) && $stale("race-{$id}")
        ));
        $specializations = \array_values(\array_filter(
            self::specializationIconIDs($specializationIDs),
            static fn (int $id) => $stale("spec-{$id}")
        ));
        $professions = \array_values(\array_filter(
            self::professionIconIDs($professionIDs),
            static fn (int $id) => $stale("prof-{$id}")
        ));
        if ($classes === [] && $races === [] && $specializations === [] && $professions === []) {
            return $known;
        }

        // Völker brauchen das Verzeichnis eines Klassensymbols; sind alle Klassensymbole aktuell, eine Klasse abfragen
        $urls = [];
        if ($classes !== [] || $races !== []) {
            $base = null;
            foreach ($client->getPlayableClassMedia($classes !== [] ? $classes : [$classIDs[0] ?? 1]) as $classID => $media) {
                $icon = ArmoryData::itemIcon($media);
                if ($icon === null) {
                    continue;
                }
                $base ??= $icon['url'];
                if (\in_array($classID, $classes, true)) {
                    $urls["class-{$classID}"] = $icon['url'];
                }
            }
            if ($base !== null) {
                foreach ($races as $raceID) {
                    $url = ArmoryData::siblingIconUrl($base, self::RACE_ICONS[$raceID]);
                    if ($url !== null) {
                        $urls["race-{$raceID}"] = $url;
                    }
                }
            }
        }
        // Spezialisierungen (ab 0.20.0): Waffen/Meucheln und Heilig (Paladin/Priester) haben in WoW Forever dieselbe
        // Datei (geprüft 2026-12-18); downloadImages() lädt jede Adresse nur einmal
        if ($specializations !== []) {
            foreach ($client->getPlayableSpecializationMedia($specializations) as $specializationID => $media) {
                $icon = ArmoryData::itemIcon($media);
                if ($icon !== null) {
                    $urls["spec-{$specializationID}"] = $icon['url'];
                }
            }
        }
        // Berufe (ab 0.25.0)
        if ($professions !== []) {
            foreach ($client->getProfessionMedia($professions) as $professionID => $media) {
                $icon = ArmoryData::itemIcon($media);
                if ($icon !== null) {
                    $urls["prof-{$professionID}"] = $icon['url'];
                }
            }
        }
        if ($urls === []) {
            return $known;
        }

        $images = $client->downloadImages(\array_values($urls));
        foreach ($urls as $key => $url) {
            if (($image = $images[$url] ?? null) !== null) {
                self::saveImage($key, null, $image, $time);
                $known[$key] = $time;
            }
        }

        return $known;
    }

    /**
     * Avatar und Ganzkörperbild speichern, wenn sie fehlen oder älter als CHARACTER_IMAGE_TTL sind. Ab 0.27.0 auch, wenn
     * dem Ganzkörperbild die Maße fehlen (Stand von vor 0.27.0; das Gildenfoto braucht sie).
     *
     * @param array{avatar: ?string, main: ?string} $media
     */
    public static function storeCharacterImages(BlizzardApiClient $client, int $characterID, array $media, int $time): void
    {
        $known = self::getTimes(["character-{$characterID}-avatar", "character-{$characterID}-main"]);
        if (!self::hasDimensions("character-{$characterID}-main")) {
            unset($known["character-{$characterID}-main"]);
        }
        $urls = [];
        foreach (['avatar', 'main'] as $type) {
            $url = $media[$type] ?? null;
            if ($url !== null && ($known["character-{$characterID}-{$type}"] ?? 0) < $time - self::CHARACTER_IMAGE_TTL) {
                $urls[$type] = $url;
            }
        }
        if ($urls === []) {
            return;
        }

        $images = $client->downloadImages(\array_values($urls));
        foreach ($urls as $type => $url) {
            $image = $images[$url] ?? null;
            if ($image === null) {
                continue;
            }
            if ($type === 'main') {
                $image = ArmoryImageProcessor::cropFigure($image);
            }
            self::saveImage("character-{$characterID}-{$type}", $characterID, $image, $time);
        }
    }

    /**
     * Sind Breite und Höhe des Bildes gespeichert (ab 0.27.0)?
     */
    private static function hasDimensions(string $key): bool
    {
        $sql = "SELECT  COUNT(*)
                FROM    wcf1_lootandorder_armory_image
                WHERE   imageKey = ?
                    AND width IS NOT NULL
                    AND height IS NOT NULL";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$key]);

        return (bool)$statement->fetchSingleColumn();
    }

    /**
     * @param array{data: string, mimeType: string, width: int, height: int} $image
     */
    private static function saveImage(string $key, ?int $characterID, array $image, int $time): void
    {
        $sql = "INSERT INTO wcf1_lootandorder_armory_image
                            (imageKey, characterID, mimeType, data, width, height, time)
                VALUES      (?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                            characterID = VALUES(characterID),
                            mimeType = VALUES(mimeType),
                            data = VALUES(data),
                            width = VALUES(width),
                            height = VALUES(height),
                            time = VALUES(time)";
        WCF::getDB()->prepare($sql)->execute([
            $key,
            $characterID,
            $image['mimeType'],
            $image['data'],
            $image['width'],
            $image['height'],
            $time,
        ]);
    }

    /**
     * Bekannte Spezialisierungs-IDs ohne Doppelte (ab 0.20.0).
     *
     * @param list<mixed> $ids
     * @return list<int>
     */
    private static function specializationIconIDs(array $ids): array
    {
        return \array_values(\array_filter(self::positiveIDs($ids), GameData::isSpecialization(...)));
    }

    /**
     * Bekannte Berufs-IDs ohne Doppelte (ab 0.25.0).
     *
     * @param list<mixed> $ids
     * @return list<int>
     */
    private static function professionIconIDs(array $ids): array
    {
        return \array_values(\array_filter(self::positiveIDs($ids), GameData::isKnownProfession(...)));
    }

    /**
     * @param list<mixed> $ids
     * @return list<int>
     */
    private static function positiveIDs(array $ids): array
    {
        return \array_values(\array_unique(\array_filter(
            \array_map(static fn ($id) => \is_int($id) ? $id : (int)$id, $ids),
            static fn (int $id) => $id > 0 && $id < 1000
        )));
    }
}
