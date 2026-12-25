<?php

/**
 * Bootstrap des Bewerbungspakets (vom Core als lib/bootstrap/<paket>.php geladen, ab 0.2.0).
 *
 * Die Registrierung des Core wechselt in RegisterForm::save() den Benutzer der Sitzung, bevor das Ereignis `saved`
 * feuert; dabei werden alle Sitzungsvariablen verworfen außer denen, die über PreserveVariablesCollecting gemeldet
 * werden (SessionHandler::changeUserVirtual()). Die Übernahme einer Bewerbung (E13) muss den Wechsel überleben.
 *
 * Ab 0.3.0: Die Übernahme gilt nur für eine Registrierung. Meldet sich jemand stattdessen an (Ereignis UserLoggedIn;
 * die Registrierung löst es nicht aus), wird die gemerkte Bewerbung verworfen. Sonst bliebe sie in der Sitzung und
 * eine spätere Registrierung im selben Browser würde sie übernehmen. Ein angemeldeter Benutzer übernimmt eine
 * Bewerbung über die Statusseite mit Bestätigung.
 *
 * @license MIT
 */

use wcf\event\session\PreserveVariablesCollecting;
use wcf\event\user\authentication\UserLoggedIn;
use wcf\system\event\EventHandler;
use wcf\system\lootandorder\application\ApplicationAccess;
use wcf\system\lootandorder\application\ApplicationService;
use wcf\system\WCF;

return static function (): void {
    EventHandler::getInstance()->register(
        PreserveVariablesCollecting::class,
        static function (PreserveVariablesCollecting $event): void {
            $event->keys[] = ApplicationService::SESSION_CLAIM;
            // ab 0.4.0: Der Weg über Battle.net führt nach der Anmeldung zurück zur Statusseite, ohne Link in der Adresse
            $event->keys[] = ApplicationAccess::SESSION_ACCESS;
        }
    );
    EventHandler::getInstance()->register(
        UserLoggedIn::class,
        static function (UserLoggedIn $event): void {
            WCF::getSession()->unregister(ApplicationService::SESSION_CLAIM);
        }
    );
};
