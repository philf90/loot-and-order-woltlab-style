<?php
// Statischer Test (R1, Etappe 1): Jeder Parameter, der ein Token, ein Geheimnis oder ein Kennwort trägt, hat das
// Attribut #[\SensitiveParameter]. Ohne es schreibt der Core den Wert mit der Aufrufkette ins Fehlerprotokoll
// (core.functions.php, sanitizeStacktrace(): geschwärzt wird nur nach Attribut oder nach den Namen password,
// passphrase und secret). Ohne WoltLab lauffähig, läuft in den Builds von Roster und Bewerbungen.
// Aufruf: php tests/sensitive-parameters-test.php <lib-Verzeichnis>   (Exit-Code 0 = alle Prüfungen bestanden)
declare(strict_types=1);

$libDir = rtrim($argv[1] ?? '', '/');
if ($libDir === '' || !is_dir($libDir)) {
    fwrite(STDERR, "usage: php tests/sensitive-parameters-test.php <lib-dir>\n");
    exit(2);
}

/**
 * Parameter eines Quelltexts, die geschützt sein müssten: [Name, geschützt].
 *
 * @return list<array{0: string, 1: bool}>
 */
$scan = static function (string $source): array {
    $found = [];
    $tokens = array_values(array_filter(
        PhpToken::tokenize($source),
        static fn (PhpToken $t): bool => !$t->isIgnorable()
    ));
    for ($i = 0, $n = count($tokens); $i < $n; $i++) {
        if (!$tokens[$i]->is([T_FUNCTION, T_FN])) {
            continue;
        }
        while ($i < $n && $tokens[$i]->text !== '(') {
            $i++;
        }
        // Parameterliste bis zur schließenden Klammer; Kommas auf oberster Ebene trennen die Parameter
        $depth = 0;
        $text = '';
        $name = null;
        for (; $i < $n; $i++) {
            $t = $tokens[$i]->text;
            if ($t === '(' || $t === '[' || $t === '#[') {
                $depth++;
            } elseif ($t === ')' || $t === ']') {
                $depth--;
            }
            if ($tokens[$i]->is(T_VARIABLE) && $name === null) {
                $name = $t;
            }
            if (($depth === 1 && $t === ',') || $depth === 0) {
                // Wahrheitswerte und Zahlen verraten nichts
                if (
                    $name !== null
                    && preg_match('/token|secret|password|passphrase/i', $name)
                    && !preg_match('/^(?:.*\])?\??(?:bool|int|float)\$/', $text)
                ) {
                    $found[] = [$name, str_contains($text, '#[\SensitiveParameter]')];
                }
                $text = '';
                $name = null;
                if ($depth === 0) {
                    break;
                }
                continue;
            }
            // die öffnende Klammer der Liste gehört nicht zum ersten Parameter
            if ($depth !== 1 || $t !== '(') {
                $text .= $t;
            }
        }
    }

    return $found;
};

$checks = 0;
$failed = 0;
$check = static function (bool $ok, string $label) use (&$checks, &$failed): void {
    $checks++;
    if (!$ok) {
        $failed++;
        echo "FAIL: {$label}\n";
    }
};

// Selbsttest des Suchmusters
$check($scan('<?php function a(string $userToken, int $b) {}') === [['$userToken', false]], 'self test: unprotected');
$check($scan('<?php function a(int $b, #[\SensitiveParameter] ?string $accessToken = null) {}') === [['$accessToken', true]], 'self test: protected');
$check($scan('<?php function a(bool $hasToken, array $x = [1, 2], string $s = "token") {}') === [], 'self test: harmless');
$check($scan('<?php $f = static fn (string $clientSecret): string => $clientSecret;') === [['$clientSecret', false]], 'self test: arrow function');

$total = 0;
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($libDir, FilesystemIterator::SKIP_DOTS)) as $file) {
    if ($file->getExtension() !== 'php') {
        continue;
    }
    foreach ($scan(file_get_contents($file->getPathname())) as [$name, $protected]) {
        $total++;
        $check($protected, substr($file->getPathname(), strlen($libDir) + 1) . ": {$name} without #[\\SensitiveParameter]");
    }
}
$check($total > 0, 'at least one parameter found');

echo "sensitive-parameters: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
