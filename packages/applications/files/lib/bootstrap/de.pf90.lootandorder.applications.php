<?php

/**
 * Bootstrap des Bewerbungspakets (vom Core als lib/bootstrap/<paket>.php geladen, ab 0.2.0).
 *
 * Die Registrierung des Core wechselt in RegisterForm::save() den Benutzer der Sitzung, bevor das Ereignis `saved`
 * feuert; dabei werden alle Sitzungsvariablen verworfen außer denen, die über PreserveVariablesCollecting gemeldet
 * werden (SessionHandler::changeUserVirtual()). Die Übernahme einer Bewerbung (E13) muss den Wechsel überleben.
 *
 * @license MIT
 */

use wcf\event\session\PreserveVariablesCollecting;
use wcf\system\event\EventHandler;
use wcf\system\lootandorder\application\ApplicationService;

return static function (): void {
    EventHandler::getInstance()->register(
        PreserveVariablesCollecting::class,
        static function (PreserveVariablesCollecting $event): void {
            $event->keys[] = ApplicationService::SESSION_CLAIM;
        }
    );
};
