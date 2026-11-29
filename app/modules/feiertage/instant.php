<?php defined('SM_VERSION') || exit;
/** Sofort-Antwort: „feiertage 2027 bayern“, „brückentage 2027 nrw“ im Suchfeld. $raw = Eingabe, $l = klein und ohne doppelte Leerzeichen */
return function (string $raw, string $l, ?array $me): ?array {
    $st = '(?:\s+(?:in\s+)?([a-zäöü][a-zäöü -]{1,40}))?';
    if (preg_match('/^(?:brückentage|brueckentage|brückentag|bridge days)(?:\s+(\d{4}))?' . $st . '(?:\s+(\d{4}))?$/u', $l, $m)) {
        $y = (int)(($m[1] ?? '') !== '' ? $m[1] : (($m[3] ?? '') !== '' ? $m[3] : date('Y')));
        $state = smStateCode($m[2] ?? '');
        if ($y < 1995 || $y > 2100 || (($m[2] ?? '') !== '' && $state === '')) return null;
        if ($state === '' && $me) $state = (string)($me['prefs']['state'] ?? '');
        return ['type' => 'bridges', 'year' => $y, 'state' => $state, 'list' => smBridgeDays($y, $state)];
    }
    return smCardHolidays($l, $me);
};
