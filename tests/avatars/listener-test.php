<?php
// Logiktest des Avatar-Listeners ohne WoltLab (Stub-Klassen); Aufruf: php tests/avatars/listener-test.php <Listener-Datei>
// Läuft in scripts/build-avatars.sh; Exit-Code 1 bei Fehler.
namespace wcf\system\event\listener { interface IParameterizedEventListener { public function execute($o,$c,$e,array &$p); } }
namespace wcf\data\user\avatar { final class StaticAvatar { public function __construct(public string $p) {} } }
namespace wcf\data\user { class UserProfile { public $userID = 0; public array $opt = []; public function getUserOption($n) { return $this->opt[$n] ?? null; } } }
namespace wcf\system\cache\runtime { class UserProfileRuntimeCache { public static $o; public static function getInstance() { return new self; } public function getObject($id) { return self::$o; } } }
namespace {
require $argv[1];
use wcf\system\event\listener\LootAndOrderAvatarListener as L;
$cases = [['orc','shaman','orc-shaman.png'],['tauren','mage','mage.png'],['','warrior','warrior.png'],['troll','0','default.png'],['0','0','default.png'],['undead','paladin','undead-paladin.png'],['x','druid','druid.png'],['skyborne','druid','skyborne-druid.png']];
$fail=0; foreach ($cases as [$r,$c,$e]) { $g=L::getFilename($r,$c); if ($g!==$e) { $fail++; echo "FAIL $r/$c => $g (exp $e)\n"; } }
$l = new L; $p = new wcf\data\user\UserProfile; $par=['avatar'=>null]; $l->execute($p,'','',$par); if ($par['avatar']->p !== 'images/lootandorder/avatars/default.png') { $fail++; echo "FAIL guest\n"; }
$p->userID=5; $p->opt=['lootAndOrderRace'=>'troll','lootAndOrderClass'=>'priest']; $par=['avatar'=>null]; $l->execute($p,'','',$par); if ($par['avatar']->p !== 'images/lootandorder/avatars/troll-priest.png') { $fail++; echo "FAIL loaded options\n"; }
$q = new wcf\data\user\UserProfile; $q->userID=5; $full = new wcf\data\user\UserProfile; $full->opt=['lootAndOrderRace'=>'orc','lootAndOrderClass'=>'warlock']; wcf\system\cache\runtime\UserProfileRuntimeCache::$o=$full;
$par=['avatar'=>null]; $l->execute($q,'','',$par); if ($par['avatar']->p !== 'images/lootandorder/avatars/orc-warlock.png') { $fail++; echo "FAIL runtime cache fallback\n"; }
$par=['avatar'=>'other']; $l->execute($p,'','',$par); 
if ($par['avatar'] !== 'other') { $fail++; }
if ($fail) { echo "FAILURES $fail\n"; exit(1); }
echo "listener test: ".count($cases)." mapping cases, guest, loaded options, runtime-cache fallback, preset avatar ok\n";
}
