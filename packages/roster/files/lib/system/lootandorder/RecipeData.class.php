<?php

namespace wcf\system\lootandorder;

/**
 * Wertet die Antwort `/data/wow/recipe/{id}` (statischer Namespace, eine Sprache) für das Rezept-Verzeichnis aus
 * (Roster 0.11.0, docs/roster-0.11.0-plan.md).
 *
 * Grundlage sind 197 echte Antworten vom 2026-12-11 (tests/fixtures/blizzard-forever/recipes-de.json):
 * - 171 haben `crafted_item` (ID, Name); 21 Verzauberungen haben Reagenzien, aber keinen Gegenstand;
 * - 5 Berufszauber (Angeln, Bergbau, Entzaubern) haben weder Reagenzien noch Gegenstand; sie gelten nicht als
 *   herstellbar und erscheinen nicht im Verzeichnis;
 * - `crafted_quantity` ist `{"value": 1.0}` (auch 2.0 und 3.0) oder fehlt;
 * - `horde_crafted_item` / `alliance_crafted_item` (Retail-API) kommen nicht vor und werden nur als Rückfall gelesen;
 * - ein Reagenz hat Menge 0 (Rezept 55455, „Große Astralessenz“); die Bedeutung ist nicht dokumentiert, der Eintrag
 *   bleibt wie geliefert erhalten und die Seite zeigt ihn ohne Menge.
 *
 * Ohne Abhängigkeit zum Core, damit tests/roster/recipe-data-test.php die Klasse direkt prüfen kann. Texte bleiben
 * unkodiert; das Template kodiert sie.
 *
 * @license MIT
 */
final class RecipeData
{
    /**
     * Höchstlängen der Spalten in wcf1_lootandorder_recipe.
     */
    public const NAME_LENGTH = 191;

    public const DESCRIPTION_LENGTH = 1000;

    /**
     * Mehr Reagenzien hat kein Rezept der Fixtures (höchstens 6); die Grenze schützt nur die Spalte.
     */
    public const MAX_REAGENTS = 20;

    /**
     * Nutzdaten eines Rezepts; null, wenn die Antwort nicht zur angefragten ID passt oder keinen Namen hat.
     *
     * @return ?array{
     *     name: string,
     *     description: string,
     *     craftedItemID: int,
     *     craftedItemName: string,
     *     craftedQuantity: int,
     *     reagents: list<array{id: int, name: string, quantity: int}>,
     *     isCraftable: bool
     * }
     */
    public static function parse(?array $response, int $recipeID): ?array
    {
        if ($response === null || ($response['id'] ?? null) !== $recipeID) {
            return null;
        }
        $name = self::text($response['name'] ?? null, self::NAME_LENGTH);
        if ($name === '') {
            return null;
        }

        $item = null;
        foreach (['crafted_item', 'horde_crafted_item', 'alliance_crafted_item'] as $key) {
            $candidate = $response[$key] ?? null;
            if (\is_array($candidate) && \is_int($candidate['id'] ?? null) && $candidate['id'] > 0) {
                $item = $candidate;
                break;
            }
        }

        $reagents = [];
        foreach (\is_array($response['reagents'] ?? null) ? $response['reagents'] : [] as $entry) {
            $id = \is_array($entry) ? ($entry['reagent']['id'] ?? null) : null;
            $quantity = \is_array($entry) ? ($entry['quantity'] ?? null) : null;
            if (!\is_int($id) || $id <= 0 || !\is_int($quantity) || $quantity < 0) {
                continue;
            }
            $reagents[] = [
                'id' => $id,
                'name' => self::text($entry['reagent']['name'] ?? null, self::NAME_LENGTH),
                'quantity' => \min($quantity, 9999),
            ];
            if (\count($reagents) === self::MAX_REAGENTS) {
                break;
            }
        }

        $quantity = $response['crafted_quantity']['value'] ?? null;

        return [
            'name' => $name,
            'description' => self::text($response['description'] ?? null, self::DESCRIPTION_LENGTH),
            'craftedItemID' => $item !== null ? $item['id'] : 0,
            'craftedItemName' => $item !== null ? self::text($item['name'] ?? null, self::NAME_LENGTH) : '',
            'craftedQuantity' => (\is_int($quantity) || \is_float($quantity)) && $quantity >= 1
                ? \min((int)\round($quantity), 9999)
                : 0,
            'reagents' => $reagents,
            'isCraftable' => $reagents !== [],
        ];
    }

    /**
     * Tooltip des hergestellten Gegenstands aus der Antwort `/data/wow/item/{id}` (ab 0.18.0): ArmoryData::tooltip()
     * auf `preview_item`, das denselben Aufbau hat wie ein Item aus `/equipment` (geprüft 2026-12-14 an den Antworten
     * für 2679, 2849 und 3577, tests/fixtures/blizzard-forever/item-*.json). null, wenn die Antwort fehlt (404), zu
     * einem anderen Gegenstand gehört oder der Tooltip keinen Namen hat.
     *
     * @return array<string, mixed>|null
     */
    public static function parseItem(?array $response, int $itemID): ?array
    {
        $preview = $response['preview_item'] ?? null;
        if (!\is_array($preview) || ($response['id'] ?? null) !== $itemID) {
            return null;
        }
        $tooltip = ArmoryData::tooltip($preview);

        return isset($tooltip['name']) ? $tooltip : null;
    }

    private static function text(mixed $value, int $length): string
    {
        $value = ArmoryData::cleanText($value);

        return $value !== null ? \mb_substr($value, 0, $length) : '';
    }
}
