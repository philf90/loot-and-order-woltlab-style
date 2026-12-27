<?php

namespace wcf\system\lootandorder\slideshow;

use wcf\data\article\ViewableArticle;
use wcf\system\style\StyleHandler;
use wcf\system\WCF;
use wcf\util\StringUtil;

/**
 * Ein Artikel in der Form, die das Template boxTeaserSlideshow (Teaser Slideshow Pro 6.2.2) von einem Slide erwartet.
 *
 * Das Template gibt Titel, Text, Betreff, Knopftext und Bildadresse ohne Maskierung aus ({@…}). Diese Klasse liefert sie
 * deshalb fertig maskiert. Nur getUrl() maskiert das Template selbst.
 */
final class ArticleSlide
{
    /** Zeichen im Text unter dem Bild */
    public const TEXT_LENGTH = 180;

    public bool $centerContent = false;

    public bool $headerWithBackground = false;

    public bool $headerLightBackground = false;

    public string $textColor = '';

    /** false: Knopf unter dem Text statt verlinktem Bild; der Stil macht den ganzen Slide anklickbar */
    public bool $linkImage = false;

    public bool $openExternal = false;

    public readonly string $subject;

    public function __construct(
        public readonly int $entryID,
        string $title,
        private readonly string $text,
        private readonly string $url,
        private readonly string $imageUrl,
        private readonly string $buttonText
    ) {
        $this->subject = StringUtil::encodeHTML($title);
    }

    public static function fromArticle(ViewableArticle $article): self
    {
        $image = $article->getImage() ?? $article->getTeaserImage();

        return new self(
            $article->articleID,
            $article->getTitle(),
            self::plainText($article->getTeaser() ?: $article->getFormattedTeaser(), !$article->getTeaser()),
            $article->getLink(),
            // „large“ wie auf der Artikelseite; ohne Vorschaubild liefert der Core die Originaldatei. Ohne Artikelbild das
            // Titelbild des Stils wie in den Artikelkarten des Core.
            $image !== null
                ? $image->getThumbnailLink('large')
                : StyleHandler::getInstance()->getStyle()->getCoverPhotoUrl(),
            WCF::getLanguage()->get('wcf.lootandorder.slideshow.readArticle')
        );
    }

    /** Eine Zeile Text, höchstens TEXT_LENGTH Zeichen, an einer Wortgrenze gekürzt. */
    public static function plainText(string $text, bool $isHtml): string
    {
        if ($isHtml) {
            // Blockgrenzen als Leerzeichen, sonst kleben die Wörter zweier Absätze aneinander
            $text = StringUtil::decodeHTML(\strip_tags(\str_replace('<', ' <', $text)));
        }
        $text = \trim(\preg_replace('/[\s\x{00A0}]+/u', ' ', $text) ?? '');
        if (\mb_strlen($text) <= self::TEXT_LENGTH) {
            return $text;
        }
        $text = \mb_substr($text, 0, self::TEXT_LENGTH);
        $space = \mb_strrpos($text, ' ');
        if ($space !== false && $space > self::TEXT_LENGTH / 2) {
            $text = \mb_substr($text, 0, $space);
        }

        return \preg_replace('/[\s,;:.–-]+$/u', '', $text) . '…';
    }

    public function getTitle(): string
    {
        return $this->subject;
    }

    public function getMessage(): string
    {
        return StringUtil::encodeHTML($this->text);
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function getButtonText(): string
    {
        return StringUtil::encodeHTML($this->buttonText);
    }

    /** Steht im Template in src="…" und in style="background-image: url('…')". */
    public function getBackgroundImageUrl(): string
    {
        return StringUtil::encodeHTML(\strtr($this->imageUrl, ["'" => '%27', '"' => '%22', '\\' => '%5C', "\n" => '']));
    }

    public function getForegroundImageUrl(): string
    {
        return '';
    }

    public function getForegroundImageWidth(): string
    {
        return 'auto';
    }
}
