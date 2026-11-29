<?php defined('SM_VERSION') || exit;
/** Sofort-Antwort: „100 km in meilen“, „20 °C in F“ im Suchfeld. $raw = Eingabe, $l = klein und ohne doppelte Leerzeichen */
return function (string $raw, string $l, ?array $me): ?array {
    if (!preg_match('/^(-?[\d.,]*\d)\s*([^\d\s][^\s]*?(?:\s[a-zäöü]+)?)\s+(?:in|to|nach|zu|=|->|→|als|into)\s+([^\s].*?)$/u', $l, $m)) return null;
    $amount = smParseNumber($m[1]);
    return $amount !== null ? smCardUnit($amount, $m[2], $m[3]) : null;
};
