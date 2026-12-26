<?php

/**
 * Handler ohne Optionskonstanten: Zustand während der Erstinstallation (Fehler auf der Zielseite, 2026-12-24).
 *   php tests/winter/winter-handler-test.php [<verzeichnis mit LootAndOrderWinterHandler.class.php>]
 */

namespace wcf\system {
    abstract class SingletonFactory
    {
        final public static function getInstance(): static
        {
            return new static();
        }
    }
}

namespace wcf\system\style {
    final class StyleHandler
    {
        public static string $packageName = 'de.pf90.lootandorder.style';
        public static string $scss = '';

        public static function getInstance(): self
        {
            return new self();
        }

        public function getStyle(): object
        {
            return new class {
                public string $packageName;
                public function __construct()
                {
                    $this->packageName = StyleHandler::$packageName;
                }
                public function getVariables(): array
                {
                    return ['individualScss' => StyleHandler::$scss];
                }
            };
        }
    }
}

namespace {
    use wcf\system\lootandorder\winter\LootAndOrderWinterHandler;
    use wcf\system\style\StyleHandler;

    $dir = $argv[1] ?? __DIR__ . '/../../packages/winter/files/lib/system/lootandorder/winter';
    require $dir . '/WinterSeason.class.php';
    require $dir . '/LootAndOrderWinterHandler.class.php';
    \define('TIME_NOW', \gmmktime(12, 0, 0, 12, 24, 2026));
    \define('TIMEZONE', 'Europe/Berlin');

    $handler = LootAndOrderWinterHandler::getInstance();
    $checks = $failed = 0;
    $check = static function (string $label, bool $expected) use ($handler, &$checks, &$failed): void {
        $checks++;
        try {
            $result = $handler->isActive();
        } catch (\Error $e) {
            $result = $e->getMessage();
        }
        if ($result !== $expected) {
            $failed++;
            echo "FAIL {$label}: ", \var_export($result, true), "\n";
        }
    };

    $check('keine Option definiert', false);
    \define('LOOTANDORDER_WINTER_ENABLE', 1);
    $check('nur „aktivieren“ definiert', false);
    \define('LOOTANDORDER_WINTER_FROM', '01.12.');
    $check('letzter Tag fehlt', false);
    \define('LOOTANDORDER_WINTER_TO', '06.01.');
    $check('alle Optionen definiert, 24.12.', true);
    // Stil im ACP freigegeben oder kopiert: Paketkennung leer, SCSS des Stils bleibt (ab 0.1.4)
    StyleHandler::$packageName = '';
    $check('anderer Stil ohne Kennung', false);
    StyleHandler::$scss = (string)file_get_contents(__DIR__ . '/../../src/scss/_variables.scss');
    $check('Stil freigegeben, Kennzeichen im SCSS', true);
    StyleHandler::$packageName = 'com.woltlab.wcf';
    StyleHandler::$scss = '.box { color: red; }';
    $check('Core-Stil mit eigenem SCSS', false);

    echo "winter-handler-test: {$checks} checks, {$failed} failed\n";
    exit($failed ? 1 : 0);
}
