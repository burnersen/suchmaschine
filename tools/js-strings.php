<?php
/**
 * Suchmaschine – prüft die Texte der Werkzeug-Apps (JavaScript): Jeder T('…')-Text braucht eine englische Fassung.
 *   Gemeinsame Bausteine (app/assets/cf/, app/assets/kit/):  in app/assets/cf/en.js oder app/assets/kit/en.js
 *   Ein Werkzeug (app/modules/<id>/*.js):                     in dessen en.js oder in den beiden gemeinsamen
 * Wird auch von tests/run.php benutzt.
 *
 *   php tools/js-strings.php          listet fehlende Texte
 *   php tools/js-strings.php --json   dasselbe als JSON
 */

/** Schlüssel eines englischen Wörterbuchs (eine Datei en.js) */
function smJsEnKeysOf(string $file): array
{
    $keys = [];
    if (!is_file($file)) return $keys;
    preg_match_all("~^\\s*'((?:[^'\\\\]|\\\\.)*)'\\s*:~m", (string)file_get_contents($file), $m);
    foreach ($m[1] as $k) $keys[stripcslashes($k)] = true;
    return $keys;
}

/** Schlüssel der gemeinsamen Wörterbücher */
function smJsEnKeys(string $assets): array
{
    return smJsEnKeysOf($assets . '/cf/en.js') + smJsEnKeysOf($assets . '/kit/en.js');
}

/** T('…')-Texte einer Datei, die in $keys fehlen: Text => Dateiname */
function smJsMissingIn(string $file, array $keys): array
{
    $miss = [];
    preg_match_all("~\\bT\\(\\s*'((?:[^'\\\\]|\\\\.)*)'~", (string)file_get_contents($file), $m);
    foreach ($m[1] as $s) {
        $s = stripcslashes($s);
        if (!isset($keys[$s]) && preg_match('/[a-zäöüß]/i', $s)) $miss[$s] = basename(dirname($file)) . '/' . basename($file);
    }
    return $miss;
}

/** Fehlende Texte in den gemeinsamen Bausteinen und in allen Modulen ($modules = Ordner app/modules) */
function smJsMissing(string $assets, ?string $modules = null): array
{
    $shared = smJsEnKeys($assets);
    $miss = [];
    foreach (array_merge((array)glob($assets . '/cf/*.js'), (array)glob($assets . '/kit/*.js')) as $f) {
        if (basename($f) !== 'en.js') $miss += smJsMissingIn($f, $shared);
    }
    foreach ((array)glob(($modules ?? dirname($assets) . '/modules') . '/*', GLOB_ONLYDIR) as $dir) {
        $keys = $shared + smJsEnKeysOf($dir . '/en.js');
        foreach ((array)glob($dir . '/*.js') as $f) if (basename($f) !== 'en.js') $miss += smJsMissingIn($f, $keys);
    }
    return $miss;
}

if (PHP_SAPI === 'cli' && realpath($argv[0] ?? '') === __FILE__) {
    $miss = smJsMissing(dirname(__DIR__) . '/app/assets');
    if (in_array('--json', $argv, true)) { echo json_encode(array_keys($miss), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), "\n"; exit; }
    foreach ($miss as $s => $f) echo $f, "\t", $s, "\n";
    echo count($miss), " fehlen\n";
}
