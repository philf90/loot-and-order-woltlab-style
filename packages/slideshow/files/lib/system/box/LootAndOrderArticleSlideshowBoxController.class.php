<?php

namespace wcf\system\box;

use wcf\data\article\Article;
use wcf\system\lootandorder\slideshow\ArticleSlide;
use wcf\system\WCF;

/**
 * Neueste Artikel als Slideshow, ausgegeben mit dem Template des Plugins „Teaser Slideshow Pro“. Leserechte, Kategorien,
 * Anzahl und Sortierung kommen von der Artikelbox des Core; es gibt keine eigenen Slides, die veralten könnten.
 */
class LootAndOrderArticleSlideshowBoxController extends ArticleListBoxController
{
    protected static $supportedPositions = ['contentTop', 'contentBottom'];

    public $defaultLimit = 5;

    /** Bei jedem Seitenaufruf liegen alle Slides im HTML. */
    public $maximumLimit = 10;

    #[\Override]
    protected function getObjectList()
    {
        // Wer Artikel verwalten darf, bekommt vom Core auch Entwürfe und gelöschte Artikel. Die Artikelbox kennzeichnet sie,
        // das Template der Slideshow kann das nicht.
        $objectList = parent::getObjectList();
        $objectList->getConditionBuilder()->add('article.isDeleted = ?', [0]);
        $objectList->getConditionBuilder()->add('article.publicationStatus = ?', [Article::PUBLISHED]);

        return $objectList;
    }

    #[\Override]
    public function hasContent()
    {
        // Artikel ohne Inhalt in der Sprache des Besuchers fallen erst in getTemplate() weg
        return parent::hasContent() && $this->content !== '';
    }

    #[\Override]
    protected function getTemplate()
    {
        $slides = [];
        foreach ($this->getListView()->getItems() as $article) {
            if ($article->getArticleContent() !== null) {
                $slides[] = ArticleSlide::fromArticle($article);
            }
        }
        if ($slides === []) {
            return '';
        }

        return WCF::getTPL()->render('wcf', 'boxTeaserSlideshow', [
            'slideshowEntries' => $slides,
            // Name einer JavaScript-Konstante im Template, daher ohne Bindestrich
            'slideshowContainerID' => 'lootAndOrderSlideshow' . $this->box->boxID,
            'legacyLayout' => false,
            'stretchWidth' => false,
            'fullSize' => false,
        ]);
    }
}
