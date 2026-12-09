<?php

namespace wcf\system\option;

use wcf\data\option\Option;
use wcf\system\lootandorder\CharacterRules;

/**
 * Optionstyp „lootAndOrderClass“ (Benutzeroption lootAndOrderClass, ab Avatar-Paket 1.1.0).
 *
 * Gibt das Auswahlfeld des Core unverändert aus (SelectOptionType, Template selectOptionType) und hängt ein kleines
 * Skript an: Die Klassenliste zeigt nur die Klassen, die für das gewählte Volk erlaubt sind (CharacterRules); ohne Volk
 * ist das Feld ausgeblendet und steht auf „Keine Angabe“. Wechselt das Volk und passt die gewählte Klasse nicht mehr,
 * springt sie auf „Keine Angabe“ (Rückmeldung 2026-12-09: „Zuerst Volk auswählen, danach erscheint die Klasse mit
 * ausschließlich den dafür verfügbaren Klassen“).
 *
 * Der Core findet die Klasse über den Namen des Optionstyps (OptionHandler::getClassName():
 * wcf\system\option\<Typ>OptionType). Das Skript läuft beim Laden der Seite (Registrierung, ACP) und im Profileditor,
 * dessen Formular per AJAX nachgeladen wird (DomUtil::setInnerHtml() führt enthaltene Skripte aus).
 * Prüfung beim Speichern bleibt serverseitig (LootAndOrderCharacterValidationListener).
 */
class LootAndOrderClassOptionType extends SelectOptionType
{
    /**
     * Platzhalter __RULES__ = JSON der erlaubten Klassen je Volk.
     */
    private const SCRIPT = <<<'JS'
(function (rules) {
	var classes = document.querySelectorAll('select[name="values[lootAndOrderClass]"]');
	Array.prototype.forEach.call(classes, function (cls) {
		if (cls.getAttribute('data-loot-and-order-filter') === '1') {
			return;
		}
		var scope = cls.form || document;
		var race = scope.querySelector('select[name="values[lootAndOrderRace]"]');
		if (!race) {
			return;
		}
		cls.setAttribute('data-loot-and-order-filter', '1');
		var all = Array.prototype.map.call(cls.options, function (o) { return o.cloneNode(true); });
		var field = cls.closest('dl') || cls.parentNode;
		var apply = function () {
			var allowed = Object.prototype.hasOwnProperty.call(rules, race.value) ? rules[race.value] : null;
			var current = cls.value;
			while (cls.firstChild) {
				cls.removeChild(cls.firstChild);
			}
			all.forEach(function (o) {
				if (o.value === '' || o.value === '0' || (allowed && allowed.indexOf(o.value) !== -1)) {
					cls.appendChild(o.cloneNode(true));
				}
			});
			cls.value = allowed && allowed.indexOf(current) !== -1 ? current : '0';
			field.style.display = allowed ? '' : 'none';
		};
		race.addEventListener('change', apply);
		apply();
	});
})(__RULES__);
JS;

    /**
     * @inheritDoc
     */
    public function getFormElement(Option $option, $value)
    {
        return parent::getFormElement($option, $value) . self::getFilterScript();
    }

    /**
     * Skript-Element mit den Regeln aus CharacterRules (JSON, HTML-sicher kodiert).
     */
    public static function getFilterScript(): string
    {
        $rules = \json_encode(
            CharacterRules::RACE_CLASSES,
            \JSON_HEX_TAG | \JSON_HEX_AMP | \JSON_HEX_APOS | \JSON_HEX_QUOT | \JSON_THROW_ON_ERROR
        );

        return '<script>' . \str_replace('__RULES__', $rules, self::SCRIPT) . '</script>';
    }
}
