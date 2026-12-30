<?php

namespace wcf\acp\form;

use wcf\acp\page\LootAndOrderCharacterOverviewPage;
use wcf\form\AbstractForm;
use wcf\system\exception\UserInputException;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\lootandorder\QuestMapImport;
use wcf\system\lootandorder\QuestMaps;
use wcf\system\WCF;

/**
 * ACP-Formular „Questkarten (Loot & Order)“ (ab 0.36.0): Karten der Zonen hochladen, ersetzen und löschen, darunter jede Zone mit ihrem
 * Stand. Dateien siehe QuestMapImport.
 *
 * @license MIT
 */
final class LootAndOrderQuestMapForm extends AbstractForm
{
    public $activeMenuItem = 'wcf.acp.menu.link.lootandorder.questMaps';

    public $neededPermissions = [LootAndOrderCharacterOverviewPage::PERMISSION];

    /**
     * @var list<array{name: string, path: string, error: int}>
     */
    private array $files = [];

    private bool $deleteAll = false;

    /**
     * @var ?array{stored: int, deleted: bool, rejected: list<array{file: string, reason: string}>}
     */
    private ?array $result = null;

    #[\Override]
    public function readFormParameters()
    {
        parent::readFormParameters();

        $this->deleteAll = !empty($_POST['deleteAll']);
        $upload = $_FILES['maps'] ?? null;
        if (\is_array($upload['name'] ?? null)) {
            foreach ($upload['name'] as $i => $name) {
                if ($upload['error'][$i] !== \UPLOAD_ERR_NO_FILE) {
                    $this->files[] = ['name' => (string)$name, 'path' => (string)$upload['tmp_name'][$i], 'error' => (int)$upload['error'][$i]];
                }
            }
        }
    }

    #[\Override]
    public function validate()
    {
        parent::validate();

        if ($this->files === [] && !$this->deleteAll) {
            throw new UserInputException('maps');
        }
        foreach ($this->files as $file) {
            if ($file['error'] !== \UPLOAD_ERR_OK || !\is_uploaded_file($file['path'])) {
                throw new UserInputException('maps', \in_array($file['error'], [\UPLOAD_ERR_INI_SIZE, \UPLOAD_ERR_FORM_SIZE], true) ? 'tooLarge' : 'uploadFailed');
            }
        }
    }

    #[\Override]
    public function save()
    {
        parent::save();

        $import = new QuestMapImport();
        foreach ($this->files as $file) {
            $import->addFile($file['path'], $file['name']);
        }
        $images = $import->getImages();

        WCF::getDB()->beginTransaction();
        if ($this->deleteAll) {
            QuestMaps::deleteAll();
        }
        foreach ($images as $mapID => $image) {
            QuestMaps::store($mapID, $image, \TIME_NOW);
        }
        WCF::getDB()->commitTransaction();

        $this->result = ['stored' => \count($images), 'deleted' => $this->deleteAll, 'rejected' => $import->getRejected()];
        $this->saved();
    }

    #[\Override]
    public function assignVariables()
    {
        parent::assignVariables();

        WCF::getTPL()->assign([
            'questMaps' => QuestMaps::getOverview(CharacterArmory::getLocale()),
            'questMapCounts' => QuestMaps::getCounts(),
            'questMapsEnabled' => QuestMaps::isEnabled(),
            'questMapResult' => $this->result,
            'questMapLimits' => [
                'file' => (string)\ini_get('upload_max_filesize'),
                'total' => (string)\ini_get('post_max_size'),
                'image' => \intdiv(QuestMapImport::MAX_IMAGE_SIZE, 1024 * 1024),
                'width' => QuestMapImport::MIN_WIDTH,
            ],
        ]);
    }
}
