<?php
// Logiktest für ArticleSlide ohne WoltLab-Instanz:  php tests/slideshow/article-slide-test.php <lib-verzeichnis> <wcf-lib-verzeichnis>
declare(strict_types=1);

use wcf\system\lootandorder\slideshow\ArticleSlide;

require $argv[2] . '/util/StringUtil.class.php';
require $argv[1] . '/system/lootandorder/slideshow/ArticleSlide.class.php';

$failed = $count = 0;
$is = static function (string $label, mixed $want, mixed $got) use (&$failed, &$count): void {
    $count++;
    if ($want !== $got) {
        $failed++;
        echo "FAIL $label\n  want: " . var_export($want, true) . "\n  got:  " . var_export($got, true) . "\n";
    }
};

$slide = new ArticleSlide(7, '<b>"A" & \'B\'</b>', 'x < y & "z"', 'https://e.test/?a=1&b=2', "https://e.test/a'b\"c\\d.jpg?x=1&y=2", 'Lesen <3');
$is('Titel maskiert', '&lt;b&gt;&quot;A&quot; &amp; &#039;B&#039;&lt;/b&gt;', $slide->getTitle());
$is('Betreff maskiert', $slide->getTitle(), $slide->subject);
$is('Text maskiert', 'x &lt; y &amp; &quot;z&quot;', $slide->getMessage());
$is('Knopf maskiert', 'Lesen &lt;3', $slide->getButtonText());
$is('Link unmaskiert (macht das Template)', 'https://e.test/?a=1&b=2', $slide->getUrl());
// der Browser löst &#039; vor dem CSS auf, daher müssen Anführungszeichen prozentkodiert sein
$is('Bildadresse sicher in url()', 'https://e.test/a%27b%22c%5Cd.jpg?x=1&amp;y=2', $slide->getBackgroundImageUrl());
$is('kein Vordergrundbild', '', $slide->getForegroundImageUrl());

$is('kurzer Text bleibt', 'Kurz.', ArticleSlide::plainText(" Kurz.\n", false));
$is('Zeilen zusammengefasst', 'a b c', ArticleSlide::plainText("a\r\n\r\nb\u{A0} c", false));
$is('Klartext behält spitze Klammern', '<b>a</b>', ArticleSlide::plainText('<b>a</b>', false));
$is('HTML zu Text', 'Eins Zwei & drei', ArticleSlide::plainText('<p>Eins</p><p>Zwei &amp; drei</p>', true));
$is('leer', '', ArticleSlide::plainText('', true));
$long = ArticleSlide::plainText(str_repeat('Hordenlager ', 40), false);
$is('Wortgrenze', 'Hordenlager…', mb_substr($long, -12));
$is('Höchstlänge', true, mb_strlen($long) <= ArticleSlide::TEXT_LENGTH + 1);
$is('ohne Leerzeichen hart gekürzt', ArticleSlide::TEXT_LENGTH + 1, mb_strlen(ArticleSlide::plainText(str_repeat('x', 400), false)));
// Ó endet auf dasselbe Byte wie –; byteweises rtrim() würde das Zeichen zerstören
$umlaut = ArticleSlide::plainText(str_repeat('a', 170) . ' –ÓÓÓÓ, ' . str_repeat('b', 50), false);
$is('Satzzeichen am Ende entfernt, UTF-8 intakt', str_repeat('a', 170) . ' –ÓÓÓÓ…', $umlaut);

echo $failed ? "article-slide: $failed of $count FAILED\n" : "article-slide: $count of $count OK\n";
exit($failed ? 1 : 0);
