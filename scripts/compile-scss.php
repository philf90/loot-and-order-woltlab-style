<?php
/**
 * Testkompilat des individualScss mit scssphp aus einer WoltLab-Suite-6.2.9-Installation.
 *
 * Aufruf: php scripts/compile-scss.php <WCF_DIR> <individual.scss> <variables.xml> <out.css>
 *
 * Nachgebildet wird nur der Teil von StyleCompiler::bootstrap(), den das individualScss braucht:
 * Core-Mixins (style/bootstrap/mixin.scss, style/bootstrap/mixin/*.scss), die Funktionen
 * preload()/getFont() und die Stilvariablen als SCSS-Variablen. Das echte Kompilat entsteht erst
 * beim Import in WoltLab; dieses Skript findet Syntax- und Referenzfehler vorher.
 * Es liest nur aus <WCF_DIR> und verändert die Installation nicht.
 */
declare(strict_types=1);

use ScssPhp\ScssPhp\Compiler;
use ScssPhp\ScssPhp\OutputStyle;
use ScssPhp\ScssPhp\ValueConverter;
use ScssPhp\ScssPhp\Version;

if ($argc !== 5) {
    \fwrite(\STDERR, "usage: php compile-scss.php <WCF_DIR> <individual.scss> <variables.xml> <out.css>\n");
    exit(2);
}
[, $wcfDir, $scssFile, $variablesFile, $outFile] = $argv;
$wcfDir = \rtrim($wcfDir, '/') . '/';

require $wcfDir . 'lib/system/api/autoload.php';
if (Version::VERSION !== '2.1.0') {
    \fwrite(\STDERR, "scssphp " . Version::VERSION . " found, expected 2.1.0 (WoltLab Suite 6.2.9)\n");
    exit(1);
}

// Stilvariablen wie StyleCompiler: Werte als SCSS-Werte, sonst als Zeichenkette
$xml = new \DOMDocument();
$xml->load($variablesFile);
$variables = [];
foreach ($xml->getElementsByTagName('variable') as $node) {
    $name = $node->getAttribute('name');
    if ($name === 'individualScss' || $name === 'overrideScss') {
        continue;
    }
    $variables[$name] = $node->textContent;
}
$variables['style_image_path'] = "'../images/style-0/'";
$variables['wcfFontFamily'] = 'system-ui';

$converted = [];
foreach ($variables as $name => $value) {
    if ($value === '') {
        $converted[$name] = ValueConverter::fromPhp($value);
        continue;
    }
    try {
        $converted[$name] = ValueConverter::parseValue($value);
    } catch (\Throwable $e) {
        $converted[$name] = ValueConverter::fromPhp($value);
    }
}

$bootstrap = \file_get_contents($wcfDir . 'style/bootstrap/mixin.scss');
$mixins = \glob($wcfDir . 'style/bootstrap/mixin/*.scss');
\sort($mixins);
foreach ($mixins as $mixin) {
    $bootstrap .= "\n" . \file_get_contents($mixin);
}
// identisch zu StyleCompiler::bootstrap() (WoltLab Suite 6.2.9)
$bootstrap .= <<<'EOT'

@function preload($filename, $as, $crossorigin: false, $type: "") {
    @if $crossorigin {
        @return preload_dummy($filename, $as, 1, $type);
    } @else {
        @return preload_dummy($filename, $as, 0, $type);
    }
}
@function getFont($filename, $family: "/", $version: "") {
    @if ($family != "") {
        $family: "families/" + $family + "/";
    }
    @if ($version != "") {
        $version: "?v=" + $version;
    }
    @return "../font/" + $family + $filename + $version;
}

EOT;

$compiler = new Compiler();
$compiler->setOutputStyle(OutputStyle::EXPANDED);
$compiler->replaceVariables($converted);
try {
    $css = $compiler->compileString($bootstrap . \file_get_contents($scssFile))->getCss();
} catch (\Throwable $e) {
    \fwrite(\STDERR, "SCSS compile error: " . $e->getMessage() . "\n");
    exit(1);
}
\file_put_contents($outFile, $css);
echo "scssphp " . Version::VERSION . ": " . \strlen($css) . " bytes CSS\n";
