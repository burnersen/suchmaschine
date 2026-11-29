<?php defined('SM_VERSION') || exit;
/** Sofort-Antwort: „kw“, „kw 14 2027“, „uhrzeit“, „jahreskalender 2027 bayern“ im Suchfeld. $raw = Eingabe, $l = klein und ohne doppelte Leerzeichen */
return function (string $raw, string $l, ?array $me): ?array {
    if (preg_match('/^(?:kw|kalenderwoche|welche kw(?: ist heute| haben wir)?|aktuelle kw|welche kalenderwoche(?: ist heute| haben wir)?|week|week number|calendar week|current week)(?:\s+(?<w>\d{1,2}))?(?:\s+(?<y>\d{4}))?$/u', $l, $m)) {
        return smCardWeek(isset($m['w']) && $m['w'] !== '' ? (int)$m['w'] : 0, isset($m['y']) && $m['y'] !== '' ? (int)$m['y'] : 0);
    }
    if (preg_match('/^(datum|uhrzeit|zeit|heute|welcher tag ist heute|wie spät ist es|wie viel uhr ist es|wieviel uhr ist es|date|time|today|what time is it|what day is it|what is the date)$/u', $l)) {
        return ['type' => 'time', 'ts' => time()];
    }
    $st = '(?:\s+(?:in\s+)?([a-zäöü][a-zäöü -]{1,40}))?';
    if (preg_match('/^(?:(?:jahreskalender|year calendar)(?:\s+(\d{4}))?|(?:kalender|calendar)\s+(\d{4}))' . $st . '$/u', $l, $m)) {
        if (($m[1] ?? '') === '' && ($m[2] ?? '') !== '') $m[1] = $m[2];
        $m[2] = $m[3] ?? '';
        $y = (int)(($m[1] ?? '') !== '' ? $m[1] : date('Y'));
        $state = smStateCode($m[2] ?? '');
        if ($y < 1970 || $y > 2100 || (($m[2] ?? '') !== '' && $state === '')) return null;
        if ($state === '' && $me) $state = (string)($me['prefs']['state'] ?? '');
        return ['type' => 'yearcal', 'year' => $y, 'state' => $state, 'hol' => smHolidayNames($y, $state)];
    }
    return null;
};
