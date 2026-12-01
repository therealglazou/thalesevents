<?php
declare(strict_types=1);
/**
 * Contrôle du dictionnaire anglais : liste les textes passés à __() absents de lang/en.php
 * et les entrées du dictionnaire qui ne sont plus utilisées.
 * Usage : php bin/i18n-check.php [--keys]   (--keys : affiche toutes les clés trouvées)
 */
$root = dirname(__DIR__);
$keys = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($it as $file) {
    $path = $file->getPathname();
    if (!str_ends_with($path, '.php') || preg_match('#/(lang|tests|mysql|storage|vendor)/#', $path)) {
        continue;
    }
    $tokens = token_get_all((string) file_get_contents($path));
    $n = count($tokens);
    for ($i = 0; $i < $n; $i++) {
        if (!is_array($tokens[$i]) || $tokens[$i][0] !== T_STRING || $tokens[$i][1] !== '__') {
            continue;
        }
        $j = $i + 1;
        while ($j < $n && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) {
            $j++;
        }
        if (($tokens[$j] ?? null) !== '(') {
            continue;
        }
        $j++;
        while ($j < $n && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) {
            $j++;
        }
        if (is_array($tokens[$j]) && $tokens[$j][0] === T_CONSTANT_ENCAPSED_STRING) {
            $keys[eval('return ' . $tokens[$j][1] . ';')][] = str_replace($root . '/', '', $path) . ':' . $tokens[$j][2];
        } else {
            $k = $i - 1;
            while ($k > 0 && is_array($tokens[$k]) && $tokens[$k][0] === T_WHITESPACE) {
                $k--;
            }
            if (is_array($tokens[$k]) && $tokens[$k][0] === T_FUNCTION) {
                continue; // définition de la fonction __()
            }
            fwrite(STDERR, "Appel __() non littéral : $path:{$tokens[$i][2]}\n");
        }
    }
}
ksort($keys);
if (in_array('--keys', $argv, true)) {
    foreach (array_keys($keys) as $k) {
        echo var_export($k, true), "\n";
    }
    exit(0);
}
$dict = require $root . '/lang/en.php';
$missing = array_diff_key($keys, $dict);
$unused = array_diff_key($dict, $keys);
$badArgs = [];
foreach ($dict as $fr => $en) {
    preg_match_all('/%[sd]/', $fr, $a);
    preg_match_all('/%[sd]/', $en, $b);
    if ($a[0] !== $b[0]) {
        $badArgs[] = $fr;
    }
}
foreach ($missing as $k => $where) {
    echo "MANQUANT : ", var_export($k, true), "  (", $where[0], ")\n";
}
foreach (array_keys($unused) as $k) {
    echo "INUTILISÉ : ", var_export($k, true), "\n";
}
foreach ($badArgs as $k) {
    echo "ARGUMENTS INCOHÉRENTS : ", var_export($k, true), "\n";
}
printf("%d textes, %d traduits, %d manquants, %d inutilisés, %d incohérents\n", count($keys), count($keys) - count($missing), count($missing), count($unused), count($badArgs));
exit($missing || $badArgs ? 1 : 0);
