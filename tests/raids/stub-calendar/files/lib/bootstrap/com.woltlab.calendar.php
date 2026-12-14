<?php

/**
 * TEST-STUB: lädt Klassen im Namensraum calendar\ aus lib/stubcalendar/ und registriert den Stub-Endpunkt für das
 * Formular. Gespeichert wird wie im Kalender über den Ajax-Proxy (calendar\data\event\date\EventDateAction).
 */

use wcf\event\endpoint\ControllerCollecting;
use wcf\system\endpoint\controller\stubcalendar\GetParticipationForm;
use wcf\system\event\EventHandler;

return static function (): void {
    \spl_autoload_register(static function (string $className): void {
        if (\str_starts_with($className, 'calendar\\')) {
            $file = \WCF_DIR . 'lib/stubcalendar/' . \str_replace('\\', '/', \substr($className, 9)) . '.class.php';
            if (\is_file($file)) {
                require_once $file;
            }
        }
    });

    EventHandler::getInstance()->register(ControllerCollecting::class, static function (ControllerCollecting $event): void {
        $event->register(new GetParticipationForm());
    });
};
