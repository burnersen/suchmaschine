<?php defined('SM_VERSION') || exit;
/** Sofort-Antwort: „kurz https://example.org/lange/adresse“ im Suchfeld. $raw = Eingabe, $l = klein und ohne doppelte Leerzeichen */
return function (string $raw, string $l, ?array $me): ?array {
    if (preg_match('/^(kurz|kürzen|kurzlink|short|shorten|shortlink)\s+(\S+)$/iu', $raw, $m)) {
        return ['type' => 'short', 'url' => smCleanShortTarget($m[2]), 'raw' => $m[2]];
    }
    return null;
};
