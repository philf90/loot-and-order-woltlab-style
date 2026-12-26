<?php
// Logiktest des Avatar-Pakets ohne WoltLab (Stub-Klassen); Aufruf: php tests/avatars/listener-test.php <files/lib>
// Prüft: Zuordnung Klasse → Bild (LootAndOrderAvatarListener), erlaubte Kombinationen (CharacterRules) und beide Wege der
// Prüfung Volk/Klasse (LootAndOrderCharacterValidationListener: Formular und Profil-Editor).
// Läuft in scripts/build-avatars.sh; Exit-Code 1 bei Fehler.
namespace wcf\system\event\listener { interface IParameterizedEventListener { public function execute($o, $c, $e, array &$p); } }
namespace wcf\data\user\avatar { final class StaticAvatar { public function __construct(public string $p) {} } }
namespace wcf\data\user {
    class UserProfile { public $userID = 0; public array $opt = []; public function getUserOption($n) { return $this->opt[$n] ?? null; } }
    class UserProfileAction { public function __construct(public string $a, public array $p, public array $ids) {} public function getActionName() { return $this->a; } public function getParameters() { return $this->p; } public function getObjectIDs() { return $this->ids; } }
}
namespace wcf\system\cache\runtime { class UserProfileRuntimeCache { public static $o; public static function getInstance() { return new self; } public function getObject($id) { return self::$o; } } }
namespace wcf\data\option { class Option { public $optionName = 'lootAndOrderClass'; } }
namespace wcf\system\option {
    class OptionHandler { public array $optionValues = []; }
    class SelectOptionType { public function getFormElement(\wcf\data\option\Option $option, $value) { return '<select name="values[' . $option->optionName . ']"></select>'; } }
}
namespace wcf\acp\form { class UserOptionAddForm { public static $availableOptionTypes = ['select', 'text']; public static $optionTypesUsingSelectOptions = ['select']; } class UserAddForm { public array $errorType = []; public \wcf\system\option\OptionHandler $optionHandler; public function __construct() { $this->optionHandler = new \wcf\system\option\OptionHandler; } } }
namespace wcf\form { class RegisterForm extends \wcf\acp\form\UserAddForm {} }
namespace wcf\system\exception { class NamedUserException extends \Exception {} }
namespace wcf\data\user { class User { public static ?int $optionID = 42; public static function getUserOptionID($n) { return $n === 'lootAndOrderClass' ? self::$optionID : null; } } }
namespace wcf\system {
    class WCF {
        public static array $rows = []; public static array $queries = [];
        public static function getLanguage() { return new class { public function get($k) { return $k; } }; }
        public static function getDB() { return new class { public function prepare($sql) { WCF::$queries[] = $sql; return new class { private int $i = 0; public function execute(array $p = []) {} public function fetchArray() { return WCF::$rows[$this->i++] ?? false; } }; } }; }
    }
}
namespace {
$lib = rtrim($argv[1], '/');
require $lib . '/system/lootandorder/CharacterRules.class.php';
require $lib . '/system/event/listener/LootAndOrderAvatarListener.class.php';
require $lib . '/system/event/listener/LootAndOrderCharacterValidationListener.class.php';
require $lib . '/system/option/LootAndOrderClassOptionType.class.php';
require $lib . '/system/event/listener/LootAndOrderUserOptionEditListener.class.php';
use wcf\system\event\listener\LootAndOrderAvatarListener as L;
use wcf\system\event\listener\LootAndOrderCharacterValidationListener as V;
use wcf\system\lootandorder\CharacterRules as R;
$fail = 0; $n = 0;
$check = function (bool $ok, string $msg) use (&$fail, &$n) { $n++; if (!$ok) { $fail++; echo "FAIL $msg\n"; } };

// Avatar: Klasse → Bild, sonst neutral
foreach ([['shaman', 'shaman.png'], ['mage', 'mage.png'], ['0', 'default.png'], ['', 'default.png'], ['x', 'default.png']] as [$c, $e]) {
    $check(L::getFilename($c) === $e, "avatar $c => " . L::getFilename($c));
}
$l = new L; $p = new wcf\data\user\UserProfile; $par = ['avatar' => null]; $l->execute($p, '', '', $par);
$check($par['avatar']->p === 'images/lootandorder/avatars/default.png', 'guest');
$p->userID = 5; $p->opt = ['lootAndOrderRace' => 'troll', 'lootAndOrderClass' => 'priest']; $par = ['avatar' => null]; $l->execute($p, '', '', $par);
$check($par['avatar']->p === 'images/lootandorder/avatars/priest.png', 'loaded options (race ignored)');
$check(wcf\system\WCF::$queries === [], 'loaded options: no query');
// Benutzer ohne Optionswerte (Besucherliste usw.): eine Abfrage für alle
wcf\system\WCF::$rows = [['userID' => '5', 'class' => 'warlock'], ['userID' => '6', 'class' => 'mage']];
$images = [];
foreach ([5, 6, 7] as $id) {
    $q = new wcf\data\user\UserProfile; $q->userID = $id; $par = ['avatar' => null]; $l->execute($q, '', '', $par); $images[] = basename($par['avatar']->p);
}
$check($images === ['warlock.png', 'mage.png', 'default.png'], 'partial profiles: ' . implode(' ', $images));
$check(count(wcf\system\WCF::$queries) === 1 && str_contains(wcf\system\WCF::$queries[0], 'userOption42'), 'partial profiles: one query');
$par = ['avatar' => 'other']; $l->execute($p, '', '', $par); $check($par['avatar'] === 'other', 'preset avatar kept');

// Regeln: 28 erlaubte Kombinationen, 5 × 9 − 28 = 17 abgelehnte; ohne Angabe immer erlaubt
$allowed = 0; $denied = 0;
foreach (array_keys(R::RACE_CLASSES) as $r) { foreach (R::CLASSES as $c) { R::isAllowed($r, $c) ? $allowed++ : $denied++; } }
$check($allowed === 28 && $denied === 17, "rules allowed $allowed denied $denied");
$check(R::isAllowed('tauren', 'druid') && !R::isAllowed('tauren', 'mage') && !R::isAllowed('orc', 'druid') && R::isAllowed('undead', 'paladin'), 'rules samples');
$check(R::isAllowed('0', 'mage') && R::isAllowed('tauren', '0') && R::isAllowed('0', '0') && R::isAllowed('', ''), 'no declaration allowed');

// Formular (Registrierung erbt von UserAddForm)
$v = new V;
$f = new wcf\form\RegisterForm; $f->optionHandler->optionValues = ['lootAndOrderRace' => 'tauren', 'lootAndOrderClass' => 'mage']; $x = []; $v->execute($f, '', 'validate', $x);
$check(($f->errorType['lootAndOrderClass'] ?? null) === V::ERROR_TYPE, 'form invalid combination');
$f = new wcf\form\RegisterForm; $f->optionHandler->optionValues = ['lootAndOrderRace' => 'tauren', 'lootAndOrderClass' => 'druid']; $v->execute($f, '', 'validate', $x);
$check($f->errorType === [], 'form valid combination');
$f = new wcf\acp\form\UserAddForm; $f->optionHandler->optionValues = ['lootAndOrderClass' => 'mage']; $v->execute($f, '', 'validate', $x);
$check($f->errorType === [], 'form without race field');
$f = new wcf\acp\form\UserAddForm; $f->errorType = ['lootAndOrderClass' => 'empty']; $f->optionHandler->optionValues = ['lootAndOrderRace' => 'orc', 'lootAndOrderClass' => 'druid']; $v->execute($f, '', 'validate', $x);
$check($f->errorType['lootAndOrderClass'] === 'empty', 'form keeps existing field error');

// Profil-Editor
$thrown = function ($a) use ($v) { $x = []; try { $v->execute($a, '', 'validateAction', $x); return false; } catch (wcf\system\exception\NamedUserException $e) { return $e->getMessage(); } };
$check($thrown(new wcf\data\user\UserProfileAction('save', ['values' => ['lootAndOrderRace' => 'orc', 'lootAndOrderClass' => 'druid']], [5])) === 'wcf.user.option.error.' . V::ERROR_TYPE, 'profile invalid');
$check($thrown(new wcf\data\user\UserProfileAction('save', ['values' => ['lootAndOrderRace' => 'orc', 'lootAndOrderClass' => 'warlock']], [5])) === false, 'profile valid');
$check($thrown(new wcf\data\user\UserProfileAction('beginEdit', ['values' => ['lootAndOrderRace' => 'orc', 'lootAndOrderClass' => 'druid']], [5])) === false, 'profile other action ignored');
$check($thrown(new wcf\data\user\UserProfileAction('save', ['values' => ['aboutMe' => 'x']], [5])) === false, 'profile without fields');
$stored = new wcf\data\user\UserProfile; $stored->opt = ['lootAndOrderRace' => 'undead', 'lootAndOrderClass' => '0']; wcf\system\cache\runtime\UserProfileRuntimeCache::$o = $stored;
$check($thrown(new wcf\data\user\UserProfileAction('save', ['values' => ['lootAndOrderClass' => 'druid']], [5])) !== false, 'profile only class sent, stored race used');

// Optionstyp „lootAndOrderClass“: Core-Auswahlfeld unverändert + Filter-Skript mit genau den Regeln aus CharacterRules
$html = (new wcf\system\option\LootAndOrderClassOptionType)->getFormElement(new wcf\data\option\Option, 'mage');
$check(str_starts_with($html, '<select name="values[lootAndOrderClass]"></select><script>') && str_ends_with($html, '</script>'), 'option type: core select + script');
$check(substr_count($html, '<script') === 1 && substr_count($html, '</script') === 1 && !str_contains($html, '__RULES__'), 'option type: one script, placeholder replaced');
$check(preg_match('/\}\)\((\{.*\})\);<\/script>$/s', $html, $m) === 1 && json_decode($m[1], true) === R::RACE_CLASSES, 'option type: rules JSON = CharacterRules');

// ACP „Profilfeld bearbeiten“: Optionstyp in beiden Listen, genau einmal (Listener zweimal ausgeführt)
$edit = new \wcf\system\event\listener\LootAndOrderUserOptionEditListener(); $none = [];
$edit->execute(null, '', 'readParameters', $none); $edit->execute(null, '', 'readParameters', $none);
$check(\wcf\acp\form\UserOptionAddForm::$availableOptionTypes === ['select', 'text', 'lootAndOrderClass'], 'option edit: available option types');
$check(\wcf\acp\form\UserOptionAddForm::$optionTypesUsingSelectOptions === ['select', 'lootAndOrderClass'], 'option edit: select options types');

if ($fail) { echo "FAILURES $fail of $n\n"; exit(1); }
echo "listener test: $n checks ok (avatar mapping, rules 28/17, form and profile validation, option type, ACP option edit)\n";
}
