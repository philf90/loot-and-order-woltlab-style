<?php

namespace wcf\system\lootandorder\application;

use wcf\data\lootandorder\application\Application;
use wcf\page\LootAndOrderApplyPage;
use wcf\system\exception\NamedUserException;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;
use wcf\util\HtmlString;

/**
 * Zugriff des Bewerbers auf seine Bewerbung (A1, ab 0.4.0). Der geheime Link wird nur einmal geprüft
 * (LootAndOrderApplicationStatusForm); danach merkt sich die Sitzung den Zugriff, und alle weiteren Adressen und
 * Formulare enthalten nur noch die Nummer der Bewerbung. Gemerkt wird je Bewerbung der Hash des Links: Wird der Link
 * neu ausgestellt oder die Bewerbung übernommen, endet der Zugriff.
 *
 * Die Freigabe übersteht Anmeldung und Registrierung (PreserveVariablesCollecting im Bootstrap) und endet mit der
 * Sitzung, bei Gästen nach zwei Stunden ohne Aktivität. Danach braucht es den Link oder eine Anmeldung mit Battle.net.
 *
 * @license MIT
 */
final class ApplicationAccess
{
    /**
     * applicationID => accessTokenHash
     */
    public const SESSION_ACCESS = 'de.pf90.lootandorder.applications.access';

    private const MAX_GRANTS = 10;

    public static function grant(Application $application): void
    {
        $grants = self::getGrants();
        // ans Ende: ohne Nummer in der Adresse gilt die zuletzt geöffnete Bewerbung
        unset($grants[$application->applicationID]);
        $grants[$application->applicationID] = $application->accessTokenHash;
        WCF::getSession()->register(self::SESSION_ACCESS, \array_slice($grants, -self::MAX_GRANTS, null, true));
    }

    /**
     * Darf dieser Besucher die Bewerbung als Bewerber öffnen: über das eigene Konto oder den Link in dieser Sitzung?
     */
    public static function isGranted(Application $application): bool
    {
        if (!$application->applicationID) {
            return false;
        }
        if ($application->userID && (int)$application->userID === (int)WCF::getUser()->userID) {
            return true;
        }
        $hash = self::getGrants()[$application->applicationID] ?? null;

        return \is_string($hash) && \hash_equals($application->accessTokenHash, $hash);
    }

    /**
     * Bewerbung zur Nummer; ohne Nummer die des eigenen Kontos, sonst die zuletzt über den Link geöffnete.
     *
     * @throws NamedUserException ohne Zugriff; derselbe Text wie bei einer unbekannten Nummer, damit sich nicht erkennen
     *         lässt, welche Bewerbungen es gibt
     */
    public static function getApplication(int $applicationID): Application
    {
        if ($applicationID !== 0) {
            $application = new Application($applicationID);
        } else {
            $userID = (int)WCF::getUser()->userID;
            $application = $userID !== 0 ? ApplicationService::findByUser($userID) : null;
            $application ??= new Application(\array_key_last(self::getGrants()) ?? 0);
        }
        if (!self::isGranted($application)) {
            throw new NamedUserException(HtmlString::fromSafeHtml(WCF::getLanguage()->getDynamicVariable(
                'wcf.lootandorder.application.error.noAccess',
                ['applyLink' => LinkHandler::getInstance()->getControllerLink(LootAndOrderApplyPage::class)]
            )));
        }

        return $application;
    }

    /**
     * Entfernt den geheimen Link aus der Adresse der laufenden Anfrage. Der Core speichert sie am Ende jeder Anfrage in
     * der Sitzungstabelle und schreibt sie in Fehlerprotokolle.
     */
    public static function removeKeyFromRequest(): void
    {
        foreach (['REQUEST_URI', 'QUERY_STRING'] as $name) {
            if (isset($_SERVER[$name])) {
                $_SERVER[$name] = \preg_replace('~(?<=[?&])key=[^&#]*&?|^key=[^&#]*&?~i', '', $_SERVER[$name]);
            }
        }
        unset($_GET['key'], $_REQUEST['key']);
    }

    /**
     * @return array<int, string>
     */
    private static function getGrants(): array
    {
        $grants = WCF::getSession()->getVar(self::SESSION_ACCESS);

        return \is_array($grants) ? $grants : [];
    }
}
