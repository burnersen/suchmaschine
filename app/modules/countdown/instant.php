<?php defined('SM_VERSION') || exit;
/** Sofort-Antwort: „countdown weihnachten“, „tage bis 24.12.“ im Suchfeld. $raw = Eingabe, $l = klein und ohne doppelte Leerzeichen */
return function (string $raw, string $l, ?array $me): ?array {
    if (preg_match('/^(countdown|wie lange (?:noch )?bis|wie viele tage (?:noch )?bis|tage bis|days until|how long until|time until)\s+(.+)$/u', $l, $m)) {
        $c = smCountdownTarget($m[2]);
        if ($c) return ['type' => 'countdown', 'ts' => $c[0], 'label' => $c[1]];
    }
    return null;
};
