<?php
/**
 * Prüft die Raid-Guide-Artikel (content/articles/raids/*.html) mit dem HTML-Filter des Editors von
 * WoltLab Suite 6.2.9: gleiche HTMLPurifier-Konfiguration wie MessageHtmlInputFilter::getPurifier() und
 * ::setAttributeDefinitions() (lib/system/html/input/filter/MessageHtmlInputFilter.class.php, Tag 6.2.9; ohne das
 * Ereignis setAttributeDefinitions, an dem im Core kein Lauscher hängt) sowie die Tabellenregel von
 * HtmlInputNodeTable (jede Zeile braucht td, im thead th).
 *
 * Aufruf: php scripts/check-raid-articles.php "$(scripts/ci/setup-wcf.sh)" content/articles/raids/*.html
 * Ergebnis: je Datei Anzahl der Elemente und Attribute vor und nach dem Filter; Exitcode 1, wenn etwas verloren geht.
 */
declare(strict_types=1);

[$self, $wcfDir] = $argv + [null, null];
$files = \array_slice($argv, 2);
if (!$wcfDir || !$files) {
    \fwrite(\STDERR, "usage: php {$self} <wcf files dir> <article.html> …\n");
    exit(2);
}
require $wcfDir . '/lib/system/api/ezyang/htmlpurifier/library/HTMLPurifier.auto.php';

function purifier(): \HTMLPurifier
{
    $config = \HTMLPurifier_Config::createDefault();
    $config->autoFinalize = false;
    $config->set('CSS.AllowedProperties', ['color', 'font-family', 'font-size']);
    $config->set('HTML.ForbiddenAttributes', ['*@lang', '*@xml:lang']);
    $config->set('Cache.DefinitionImpl', null);
    $definition = $config->getHTMLDefinition(true);
    $definition->addAttribute('br', 'data-cke-filler', new \HTMLPurifier_AttrDef_Enum(['true']));
    $definition->addAttribute('pre', 'data-file', 'Text');
    $definition->addAttribute('pre', 'data-line', 'Number');
    $definition->addAttribute('pre', 'data-highlighter', 'Text');
    $definition->addAttribute('img', 'data-media-id', 'Number');
    $definition->addAttribute('img', 'data-media-size', new \HTMLPurifier_AttrDef_Enum(['small', 'medium', 'large', 'original']));
    $definition->addElement('woltlab-quote', 'Block', 'Flow', '', ['data-author' => 'Text', 'data-link' => 'URI']);
    $definition->addElement('woltlab-spoiler', 'Block', 'Flow', '', ['data-label' => 'Text']);
    $definition->addElement('woltlab-metacode', 'Inline', 'Inline', '', ['data-attributes' => 'Text', 'data-name' => 'Text']);
    $definition->addElement('woltlab-metacode-marker', 'Inline', 'Empty', '', ['data-attributes' => 'Text', 'data-name' => 'Text', 'data-source' => 'Text', 'data-use-text' => 'Text', 'data-uuid' => 'Text']);
    $definition->addAttribute('img', 'data-attachment-id', 'Number');
    $definition->addAttribute('img', 'srcset', 'Text');
    $definition->addAttribute('img', 'data-width', 'Text');
    $definition->addElement('figure', 'Block', 'Flow', '', ['class' => 'Text', 'data-width' => 'Text']);
    $definition->addElement('mark', 'Inline', 'Inline', '', ['class' => 'Text']);
    $config->autoFinalize = true;
    $config->finalize();
    return new \HTMLPurifier($config);
}

/** @return array{0: array<string,int>, 1: string} Zählung "element" und "element@attribut" sowie reiner Text */
function inventory(string $html): array
{
    $doc = new \DOMDocument();
    \libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8"><body>' . $html . '</body>', \LIBXML_NOERROR);
    $count = [];
    foreach ($doc->getElementsByTagName('body')->item(0)->getElementsByTagName('*') as $el) {
        $count[$el->nodeName] = ($count[$el->nodeName] ?? 0) + 1;
        foreach ($el->attributes as $a) {
            $k = $el->nodeName . '@' . $a->name;
            $count[$k] = ($count[$k] ?? 0) + 1;
        }
    }
    \ksort($count);
    $text = \preg_replace('/\s+/u', ' ', $doc->getElementsByTagName('body')->item(0)->textContent);
    return [$count, \trim($text)];
}

function tableProblems(string $html): array
{
    $doc = new \DOMDocument();
    $doc->loadHTML('<?xml encoding="UTF-8"><body>' . $html . '</body>', \LIBXML_NOERROR);
    $problems = [];
    foreach ($doc->getElementsByTagName('tr') as $i => $tr) {
        $child = $tr->parentNode->nodeName === 'thead' ? 'th' : 'td';
        if ($tr->getElementsByTagName($child)->length === 0) {
            $problems[] = "Zeile {$i} ohne {$child}";
        }
    }
    return $problems;
}

$purifier = purifier();
$failed = false;
foreach ($files as $file) {
    $html = (string)\file_get_contents($file);
    // Platzhalter der Mediathek wie nach dem Hochladen durch Zahlen ersetzen
    $n = 0;
    $html = \preg_replace_callback('/\{\{media:[^}]+\}\}/', static function () use (&$n) {
        return (string)(1000 + ++$n);
    }, $html);
    // gleiche Vor- und Nachbehandlung wie MessageHtmlInputFilter::apply()
    $out = \str_replace('&nbsp;', ' ', $purifier->purify(\str_replace('> <', '>&nbsp;<', $html)));
    [$before, $textBefore] = inventory($html);
    [$after, $textAfter] = inventory($out);
    $lost = [];
    foreach ($before as $k => $v) {
        if (($after[$k] ?? 0) !== $v) {
            $lost[] = "{$k}: {$v} → " . ($after[$k] ?? 0);
        }
    }
    $tables = tableProblems($out);
    $textOk = $textBefore === $textAfter;
    echo \basename($file), ': ', \array_sum(\array_filter($before, static fn ($k) => !\str_contains($k, '@'), \ARRAY_FILTER_USE_KEY)),
        ' Elemente, ', $n, ' Mediathek-Bilder, Text ', ($textOk ? 'unverändert' : 'VERÄNDERT'),
        ', Verluste: ', ($lost ? \implode('; ', $lost) : 'keine'),
        ', Tabellen: ', ($tables ? \implode('; ', $tables) : 'in Ordnung'), "\n";
    if ($lost || $tables || !$textOk) {
        $failed = true;
    }
}
exit($failed ? 1 : 0);
