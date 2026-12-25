<?php

namespace wcf\system\event\listener;

use wcf\action\LootAndOrderBattleNetAuthAction;
use wcf\data\user\User;
use wcf\form\RegisterForm;
use wcf\system\exception\NamedUserException;
use wcf\system\lootandorder\AvatarProfile;
use wcf\system\lootandorder\AvatarSuggestion;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\CharacterStore;
use wcf\system\lootandorder\login\BattleNetLogin;
use wcf\system\user\authentication\oauth\User as OauthUser;
use wcf\system\WCF;
use wcf\util\HtmlString;

/**
 * Registrierung mit Battle.net (E7, Roster 0.16.0, Plan 4.2 Schritt 8) an vier Ereignissen von RegisterForm:
 *
 * - `readData` (ab 0.17.0, O6, docs/avatar-suggestion-plan.md): belegt Volk und Klasse des Avatar-Pakets mit dem
 *   Gildencharakter der höchsten Stufe vor (wie den Benutzernamen, D5), nur beim ersten Aufruf (ohne POST) und nur
 *   leere Felder. Der Core setzt danach in AbstractOptionListForm::readData() nur noch fehlende Werte auf die Vorgabe.
 * - `assignVariables` (ab 0.16.2): BattleTag, Zahl der gefundenen Charaktere und ob ein Benutzername vorgeschlagen
 *   ist, für den Hinweis oben auf der Registrierungsseite (`wcf.user.3rdparty.lootAndOrderBattleNet.register`).
 *   Rückmeldung des Inhabers zum ersten echten Test: Ohne diese Angaben war nicht eindeutig, dass Battle.net schon
 *   verbunden ist. Die BattleTag stammt aus der Sitzung (`__oauthUser`) und wird nicht gespeichert.
 * - `registerVia3rdParty` (vor dem Anlegen): setzt `authData` (der Core tut das nur für seine vier Anbieter, Befund 6).
 *   Prüft erneut, ob die Option noch an ist und das Battle.net-Konto weder als `authData` noch im Roster vergeben ist;
 *   sonst bricht die Registrierung ab (ein Konto ohne Passwort und ohne `authData` darf nicht entstehen, Befund 8).
 *   `registerVia3rdParty` bleibt unverändert `false` (keine E-Mail vom Anbieter): Die Aktivierung folgt den
 *   Einstellungen des Forums.
 * - `saved` (nach dem Anlegen, Sitzung gehört schon dem neuen Benutzer): Verknüpfung und Charaktere wie bei
 *   CharacterStore::linkBattleNetAccount(), danach Gildenabgleich und Gruppe für Gildenmitglieder.
 *
 * Die Sitzungsvariablen `__3rdPartyProvider`, `__oauthUser`, `__username` verwirft der Core beim Wechsel des Benutzers
 * in RegisterForm::save() (SessionHandler::changeUserVirtual()); deshalb merkt sich der Listener die Daten zwischen
 * den beiden Ereignissen derselben Anfrage statisch.
 *
 * @license MIT
 */
final class LootAndOrderBattleNetRegisterListener implements IParameterizedEventListener
{
    /**
     * @var array{region: string, accountID: string, characters: list<array>}|null
     */
    private static ?array $pending = null;

    /**
     * Volk oder Klasse wurden in dieser Anfrage vorbelegt (für den Hinweis, ab 0.17.0).
     */
    private static bool $avatarPrefilled = false;

    /**
     * @param RegisterForm $eventObj
     */
    #[\Override]
    public function execute($eventObj, $className, $eventName, array &$parameters)
    {
        if ($eventName === 'readData') {
            $this->prefillAvatar($eventObj);
        } elseif ($eventName === 'assignVariables') {
            $this->assign($eventObj);
        } elseif ($eventName === 'registerVia3rdParty') {
            $this->prepare($eventObj);
        } elseif ($eventName === 'saved') {
            $this->link();
        }
    }

    private function assign(RegisterForm $form): void
    {
        if (!$form->isExternalAuthentication || WCF::getSession()->getVar('__3rdPartyProvider') !== BattleNetLogin::PROVIDER) {
            return;
        }

        $oauthUser = WCF::getSession()->getVar('__oauthUser');
        $characters = $oauthUser instanceof OauthUser ? $oauthUser['characters'] : null;
        WCF::getTPL()->assign('lootAndOrderBattleNetRegister', [
            'characters' => \is_array($characters) ? \count($characters) : 0,
            // ab 0.21.0: false, wenn Blizzard die Charakterliste nicht geliefert hat
            'charactersKnown' => !$oauthUser instanceof OauthUser || ($oauthUser['charactersKnown'] ?? true),
            'battleTag' => $oauthUser instanceof OauthUser
                ? BattleNetLogin::displayBattleTag($oauthUser['battleTag'])
                : '',
            'usernameSuggested' => (string)WCF::getSession()->getVar('__username') !== '',
            'avatarPrefilled' => self::$avatarPrefilled,
        ]);
    }

    private function prefillAvatar(RegisterForm $form): void
    {
        self::$avatarPrefilled = false;
        if (
            !empty($_POST)
            || !$form->isExternalAuthentication
            || WCF::getSession()->getVar('__3rdPartyProvider') !== BattleNetLogin::PROVIDER
            || AvatarProfile::getOptions(false) === null
            || !isset($form->optionHandler->options[AvatarSuggestion::RACE_OPTION])
            || !isset($form->optionHandler->options[AvatarSuggestion::CLASS_OPTION])
        ) {
            return;
        }

        $oauthUser = WCF::getSession()->getVar('__oauthUser');
        $characters = $oauthUser instanceof OauthUser ? $oauthUser['characters'] : null;
        if (!\is_array($characters) || $characters === []) {
            return;
        }

        $guild = \array_flip(CharacterStore::getGuildCharacterIDs(
            BlizzardApiClient::getRegion(),
            \array_column($characters, 'blizzardCharacterID')
        ));
        $rows = [];
        foreach ($characters as $character) {
            $rows[] = [
                'name' => (string)$character['name'],
                'level' => (int)$character['level'],
                'isMain' => false,
                'inGuild' => isset($guild[$character['blizzardCharacterID']]),
            ];
        }
        $key = AvatarSuggestion::pickCharacter($rows);
        if ($key === null) {
            return;
        }

        $rules = AvatarProfile::getRules();
        $values = $form->optionHandler->getOptionValues();
        $current = [
            'race' => (string)($values[AvatarSuggestion::RACE_OPTION] ?? AvatarSuggestion::NONE),
            'class' => (string)($values[AvatarSuggestion::CLASS_OPTION] ?? AvatarSuggestion::NONE),
        ];
        $prefill = AvatarSuggestion::prefill(
            AvatarSuggestion::fromIDs((int)$characters[$key]['raceID'], (int)$characters[$key]['classID'], $rules),
            $current,
            $rules
        );
        if ($prefill === $current) {
            return;
        }

        $values[AvatarSuggestion::RACE_OPTION] = $prefill['race'];
        $values[AvatarSuggestion::CLASS_OPTION] = $prefill['class'];
        $form->optionHandler->setOptionValues($values);
        self::$avatarPrefilled = true;
    }

    private function prepare(RegisterForm $form): void
    {
        self::$pending = null;
        if (WCF::getSession()->getVar('__3rdPartyProvider') !== BattleNetLogin::PROVIDER) {
            return;
        }

        $oauthUser = WCF::getSession()->getVar('__oauthUser');
        $region = BlizzardApiClient::getRegion();
        $allowed = false;
        if ($oauthUser instanceof OauthUser && LootAndOrderBattleNetAuthAction::isLoginEnabled()) {
            $authDataUser = User::getUserByAuthData(BattleNetLogin::getAuthData($region, $oauthUser->getId()));
            $allowed = BattleNetLogin::canRegister(
                (int)$authDataUser->userID,
                CharacterStore::getUserIDByAccount($region, $oauthUser->getId())
            );
        }

        if (!$allowed) {
            WCF::getSession()->unregister('__3rdPartyProvider');
            WCF::getSession()->unregister('__oauthUser');
            WCF::getSession()->unregister('__username');
            WCF::getSession()->unregister('noRegistrationCaptcha');

            throw new NamedUserException(HtmlString::fromSafeHtml(
                WCF::getLanguage()->getDynamicVariable('wcf.user.3rdparty.lootAndOrderBattleNet.register.error')
            ));
        }

        $form->additionalFields['authData'] = BattleNetLogin::getAuthData($region, $oauthUser->getId());
        $characters = $oauthUser['characters'];
        self::$pending = [
            'region' => $region,
            'accountID' => $oauthUser->getId(),
            'characters' => \is_array($characters) ? $characters : [],
        ];
    }

    private function link(): void
    {
        $pending = self::$pending;
        self::$pending = null;
        $userID = (int)WCF::getUser()->userID;
        if ($pending === null || $userID === 0) {
            return;
        }

        try {
            CharacterStore::linkBattleNetAccount(
                $userID,
                $pending['region'],
                $pending['accountID'],
                $pending['characters'],
                \TIME_NOW
            );
        } catch (\Throwable $e) {
            // Das Konto besteht schon und meldet sich über authData an; die Verknüpfung lässt sich auf
            // „Meine Charaktere“ nachholen.
            \wcf\functions\exception\logThrowable($e);

            return;
        }
        LootAndOrderBattleNetAuthAction::syncGuildAfterLink();
    }
}
