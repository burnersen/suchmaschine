<?php defined('SM_VERSION') || exit;
/** Sofort-Antwort: „50 usd in eur“, „100 dollar“ im Suchfeld. $raw = Eingabe, $l = klein und ohne doppelte Leerzeichen */
return function (string $raw, string $l, ?array $me): ?array {
    if (preg_match('/^(-?[\d.,]*\d)?\s*([^\d\s][^\s]*?(?:\s[a-zäöü]+)?)\s+(?:in|to|nach|zu|=|->|→|als|into)\s+([^\s].*?)$/u', $l, $m)) {
        $amount = ($m[1] ?? '') !== '' ? smParseNumber($m[1]) : 1.0;
        if ($amount !== null && ($c = smCardCurrency($amount, $m[2], $m[3]))) return $c;
    }
    if (preg_match('/^(-?[\d.,]*\d)\s*([€$£¥]|[a-z]{3})\s*$/u', $l, $m) && ($amount = smParseNumber($m[1])) !== null) {
        // „100 usd“: in Euro umrechnen (bzw. Euro in Dollar)
        $from = smCurrencyCode($m[2]);
        if ($from !== '' && ($c = smCardCurrency($amount, $m[2], $from === 'EUR' ? 'usd' : 'eur'))) return $c;
    }
    return null;
};
