<?php

namespace wcf\system\lootandorder;

/**
 * Beschreibt den Aufbau einer JSON-Antwort ohne ihre Werte: Feldnamen, Typen und die Zahl der Listeneinträge.
 * Dient als Beleg, welche Struktur eine nicht dokumentierte API (WoW Forever) tatsächlich liefert, ohne Namen, IDs
 * oder andere personenbezogene Werte zu speichern.
 *
 * Form einer Beschreibung:
 * - `['type' => 'object', 'keys' => [<feld> => <beschreibung>, …]]`
 * - `['type' => 'list', 'count' => <einträge>, 'items' => <zusammengeführte beschreibung>|null]`
 * - `['type' => 'int'|'string'|'bool'|'float'|'null'|'int|string'|…]`
 *
 * Listen fassen die Beschreibungen aller Einträge zusammen (Vereinigung der Felder, `count` verschachtelter Listen
 * summiert). Feldnamen, die nicht wie Bezeichner aussehen, werden als `?` geführt (kein Wert gelangt als Name hinein).
 *
 * Keine Abhängigkeit vom Core (Logiktest ohne Installation).
 *
 * @license MIT
 */
final class ResponseShape
{
    private const MAX_DEPTH = 8;

    private const MAX_KEYS = 64;

    public static function describe(mixed $value, int $depth = 0): array
    {
        if (\is_array($value)) {
            if ($depth >= self::MAX_DEPTH) {
                return ['type' => 'truncated'];
            }

            if (\array_is_list($value)) {
                $items = null;
                foreach ($value as $item) {
                    $shape = self::describe($item, $depth + 1);
                    $items = $items === null ? $shape : self::merge($items, $shape);
                }

                return ['type' => 'list', 'count' => \count($value), 'items' => $items];
            }

            $keys = [];
            foreach ($value as $key => $item) {
                if (\count($keys) >= self::MAX_KEYS) {
                    $keys['…'] = ['type' => 'truncated'];
                    break;
                }
                $name = \is_string($key) && \preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $key) ? $key : '?';
                $shape = self::describe($item, $depth + 1);
                $keys[$name] = isset($keys[$name]) ? self::merge($keys[$name], $shape) : $shape;
            }
            \ksort($keys, \SORT_STRING);

            return ['type' => 'object', 'keys' => $keys];
        }

        return ['type' => match (true) {
            \is_int($value) => 'int',
            \is_float($value) => 'float',
            \is_bool($value) => 'bool',
            \is_string($value) => 'string',
            $value === null => 'null',
            default => 'other',
        }];
    }

    public static function merge(array $a, array $b): array
    {
        if ($a['type'] === 'list' && $b['type'] === 'list') {
            $items = $a['items'] ?? null;
            if (($b['items'] ?? null) !== null) {
                $items = $items === null ? $b['items'] : self::merge($items, $b['items']);
            }

            return ['type' => 'list', 'count' => $a['count'] + $b['count'], 'items' => $items];
        }

        if ($a['type'] === 'object' && $b['type'] === 'object') {
            $keys = $a['keys'];
            foreach ($b['keys'] as $name => $shape) {
                $keys[$name] = isset($keys[$name]) ? self::merge($keys[$name], $shape) : $shape;
            }
            \ksort($keys, \SORT_STRING);

            return ['type' => 'object', 'keys' => $keys];
        }

        if ($a['type'] === $b['type']) {
            return $a;
        }

        $types = \array_unique(\array_merge(\explode('|', $a['type']), \explode('|', $b['type'])));
        \sort($types, \SORT_STRING);

        return ['type' => \implode('|', $types)];
    }

    /**
     * Textdarstellung, eine Zeile je Feld, eingerückt nach Tiefe (für die ACP-Übersicht und die Dokumentation).
     *
     * @return list<string>
     */
    public static function toLines(array $shape, string $name = '(Antwort)', int $indent = 0): array
    {
        $prefix = \str_repeat('  ', $indent) . $name . ': ';
        switch ($shape['type']) {
            case 'object':
                $lines = [$prefix . 'object'];
                foreach ($shape['keys'] as $key => $child) {
                    \array_push($lines, ...self::toLines($child, (string)$key, $indent + 1));
                }

                return $lines;

            case 'list':
                $lines = [$prefix . 'list (' . $shape['count'] . ')'];
                if ($shape['items'] !== null) {
                    \array_push($lines, ...self::toLines($shape['items'], '[]', $indent + 1));
                }

                return $lines;

            default:
                return [$prefix . $shape['type']];
        }
    }
}
