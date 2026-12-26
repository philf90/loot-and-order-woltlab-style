<?php

namespace wcf\system\condition;

use wcf\data\condition\Condition;
use wcf\data\DatabaseObjectList;
use wcf\data\user\User;
use wcf\data\user\UserList;
use wcf\system\exception\UserInputException;
use wcf\system\WCF;
use wcf\util\StringUtil;

/**
 * Grundlage der Trophäen-Bedingungen des Roster-Pakets (ab 0.13.0, docs/roster-0.13.0-plan.md §3.1). Die Felder
 * beschreibt jede Bedingung in fields(); Darstellung, Formularwerte, Prüfung und gespeicherte Daten erledigt diese
 * Klasse. Die SQL-Unterabfragen liefert subqueries() (aus TrophyConditionSql); jede wird als
 * `user_table.userID IN (…)` an die Benutzerliste gehängt, so dass Vergabe und Entzug (NOT(…)) des Core funktionieren.
 *
 * Feldtypen: `int` (leer = nicht gesetzt, Grenzen min/max), `bool` (Kontrollkästchen), `select` (eine Auswahl aus
 * options, '' = keine), `multi` (Kontrollkästchen je Option). Eine Bedingung gilt als gesetzt, sobald eines der Felder
 * aus activeFields() einen Wert hat; erst dann speichert der Core sie (getData() !== null).
 *
 * @license MIT
 */
abstract class AbstractLootAndOrderTrophyCondition extends AbstractMultipleFieldsCondition implements
    IObjectListCondition,
    IUserCondition
{
    use TObjectListUserCondition;

    /**
     * Kurzname der Bedingung (Teil der Feldnamen und Sprachvariablen).
     */
    protected string $key = '';

    /**
     * @var array<string, mixed> aktuelle Werte je Feld
     */
    protected array $values = [];

    /**
     * Felder: Name => [type, label, description?, min?, max?, default?, options?].
     *
     * @return array<string, array{type: 'int'|'bool'|'select'|'multi', label: string, description?: string, min?: int,
     *         max?: int, default?: int, options?: array<int|string, string>}>
     */
    abstract protected function fields(): array;

    /**
     * Felder, von denen mindestens eines gesetzt sein muss, damit die Bedingung gilt.
     *
     * @return list<string>
     */
    abstract protected function activeFields(): array;

    /**
     * Unterabfragen für die gespeicherten Daten (TrophyConditionSql).
     *
     * @param array<string, mixed> $data
     * @return list<array{0: string, 1: list<int|string>}>
     */
    abstract protected function subqueries(array $data): array;

    /**
     * Zusätzliche Prüfung über mehrere Felder; wirft UserInputException mit einem Feldnamen aus fields().
     */
    protected function validateCombination(): void
    {
    }

    protected function fieldName(string $field): string
    {
        return 'lootAndOrderTrophy_' . $this->key . '_' . $field;
    }

    /**
     * @param array{type: 'int'|'bool'|'select'|'multi', ...} $field
     */
    protected function emptyValue(array $field): mixed
    {
        return match ($field['type']) {
            'int' => null,
            'bool' => 0,
            'select' => '',
            'multi' => [],
        };
    }

    protected function isSet(mixed $value): bool
    {
        return $value !== null && $value !== 0 && $value !== '' && $value !== [];
    }

    /**
     * @inheritDoc
     */
    public function addObjectListCondition(DatabaseObjectList $objectList, array $conditionData)
    {
        $subqueries = $this->subqueries($conditionData);
        if ($subqueries === []) {
            // ungültige oder leere Daten: niemand erfüllt die Bedingung (statt alle)
            $objectList->getConditionBuilder()->add('1 = 0');

            return;
        }
        foreach ($subqueries as [$sql, $params]) {
            $objectList->getConditionBuilder()->add('user_table.userID IN (' . $sql . ')', $params);
        }
    }

    /**
     * @inheritDoc
     */
    public function checkUser(Condition $condition, User $user)
    {
        $userList = new UserList();
        $userList->getConditionBuilder()->add('user_table.userID = ?', [$user->userID]);
        $this->addObjectListCondition($userList, $condition->conditionData);

        return $userList->countObjects() > 0;
    }

    /**
     * @inheritDoc
     */
    public function getData()
    {
        $active = false;
        foreach ($this->activeFields() as $name) {
            if ($this->isSet($this->values[$name] ?? null)) {
                $active = true;
                break;
            }
        }
        if (!$active) {
            return null;
        }

        $data = [];
        foreach ($this->fields() as $name => $field) {
            $value = $this->values[$name] ?? $this->emptyValue($field);
            if ($field['type'] === 'int' && $value === null && isset($field['default'])) {
                $value = $field['default'];
            }
            if ($this->isSet($value)) {
                $data[$name] = $value;
            }
        }

        return $data;
    }

    /**
     * @inheritDoc
     */
    public function getHTML()
    {
        $html = '';
        foreach ($this->fields() as $name => $field) {
            $id = $this->fieldName($name);
            $value = $this->values[$name] ?? $this->emptyValue($field);
            $label = StringUtil::encodeHTML(WCF::getLanguage()->get($field['label']));
            switch ($field['type']) {
                case 'int':
                    $attributes = '';
                    if (isset($field['min'])) {
                        $attributes .= ' min="' . $field['min'] . '"';
                    }
                    if (isset($field['max'])) {
                        $attributes .= ' max="' . $field['max'] . '"';
                    }
                    if (isset($field['default'])) {
                        $attributes .= ' placeholder="' . $field['default'] . '"';
                    }
                    $input = '<input type="number" id="' . $id . '" name="' . $id . '" value="'
                        . ($value === null ? '' : (int)$value) . '"' . $attributes . ' class="short">';
                    $dt = '<label for="' . $id . '">' . $label . '</label>';
                    break;
                case 'bool':
                    $input = '<label><input type="checkbox" id="' . $id . '" name="' . $id . '" value="1"'
                        . ($value ? ' checked' : '') . '> ' . $label . '</label>';
                    $dt = '';
                    break;
                case 'select':
                    $input = '<select id="' . $id . '" name="' . $id . '"><option value="">'
                        . StringUtil::encodeHTML(WCF::getLanguage()->get('wcf.global.noSelection')) . '</option>';
                    foreach ($field['options'] as $optionValue => $optionLabel) {
                        $input .= '<option value="' . StringUtil::encodeHTML((string)$optionValue) . '"'
                            . ((string)$value === (string)$optionValue ? ' selected' : '') . '>'
                            . StringUtil::encodeHTML(WCF::getLanguage()->get($optionLabel)) . '</option>';
                    }
                    $input .= '</select>';
                    $dt = '<label for="' . $id . '">' . $label . '</label>';
                    break;
                case 'multi':
                    $input = '';
                    foreach ($field['options'] as $optionValue => $optionLabel) {
                        $input .= '<label><input type="checkbox" name="' . $id . '[]" value="'
                            . StringUtil::encodeHTML((string)$optionValue) . '"'
                            . (\in_array((string)$optionValue, \array_map('strval', $value), true) ? ' checked' : '') . '> '
                            . StringUtil::encodeHTML(WCF::getLanguage()->get($optionLabel)) . '</label> ';
                    }
                    $dt = $label;
                    break;
            }
            $description = isset($field['description'])
                ? '<small>' . WCF::getLanguage()->get($field['description']) . '</small>'
                : '';
            $html .= '<dl' . $this->getErrorClass($name) . '><dt>' . $dt . '</dt><dd>' . $input . $description
                . $this->getErrorMessageElement($name) . '</dd></dl>';
        }

        return $html;
    }

    /**
     * @inheritDoc
     */
    public function readFormParameters()
    {
        foreach ($this->fields() as $name => $field) {
            $raw = $_POST[$this->fieldName($name)] ?? null;
            $this->values[$name] = match ($field['type']) {
                'int' => (\is_string($raw) && \trim($raw) !== '') ? (int)$raw : null,
                'bool' => empty($raw) ? 0 : 1,
                'select' => \is_string($raw) ? \trim($raw) : '',
                'multi' => \is_array($raw)
                    ? \array_values(\array_filter(\array_map('strval', $raw), static fn ($v) => $v !== ''))
                    : [],
            };
        }
    }

    /**
     * @inheritDoc
     */
    public function reset()
    {
        $this->values = [];
    }

    /**
     * @inheritDoc
     */
    public function setData(Condition $condition)
    {
        $this->values = [];
        foreach ($this->fields() as $name => $field) {
            $this->values[$name] = $condition->conditionData[$name] ?? $this->emptyValue($field);
        }
    }

    /**
     * @inheritDoc
     */
    public function validate()
    {
        $this->errorMessages = [];
        foreach ($this->fields() as $name => $field) {
            $value = $this->values[$name] ?? $this->emptyValue($field);
            if ($field['type'] === 'int' && $value !== null) {
                if ((isset($field['min']) && $value < $field['min']) || (isset($field['max']) && $value > $field['max'])) {
                    $this->fail($name, 'range');
                }
            } elseif ($field['type'] === 'select' && $value !== '' && !isset($field['options'][$value])) {
                $this->fail($name, 'noValidSelection');
            } elseif ($field['type'] === 'multi') {
                foreach ($value as $item) {
                    if (!isset($field['options'][$item])) {
                        $this->fail($name, 'noValidSelection');
                    }
                }
            }
        }
        if ($this->getData() !== null) {
            $this->validateCombination();
        }
    }

    /**
     * Merkt den Fehler am Feld (Ausgabe in getHTML()) und bricht die Prüfung des Formulars ab.
     *
     * @throws UserInputException
     */
    protected function fail(string $name, string $type): void
    {
        $this->errorMessages[$name] = 'wcf.lootandorder.trophyCondition.error.' . $type;

        throw new UserInputException($this->fieldName($name), $type);
    }

    /**
     * @inheritDoc
     */
    protected function getErrorMessageElement($identifier)
    {
        if (isset($this->errorMessages[$identifier])) {
            return '<small class="innerError">'
                . WCF::getLanguage()->get($this->errorMessages[$identifier]) . '</small>';
        }

        return '';
    }
}
