<?php defined('SM_VERSION') || exit;
/** Sofort-Antwort: „tage zwischen 1.1. und 24.12.“, „heute + 30 tage“, „alter 12.05.1940“, „wochentag 24.12.2027“, „arbeitstage zwischen … und … bayern“ im Suchfeld. $raw = Eingabe, $l = klein und ohne doppelte Leerzeichen */
return function (string $raw, string $l, ?array $me): ?array {
    $d = '(\d{1,2}\.\d{1,2}\.\d{2,4}|\d{4}-\d{1,2}-\d{1,2}|heute|today|morgen|tomorrow|gestern|yesterday)';
    if (preg_match('/^(?:wochentag|welcher tag ist|weekday|day of week)(?:\s+(?:am|von|of|on))?\s+' . $d . '$/u', $l, $m)) {
        $a = smParseDate($m[1]);
        if ($a === null) return null;
        $hol = smHolidayNames((int)date('Y', $a), '');
        return ['type' => 'datecalc', 'mode' => 'weekday', 'a' => $a, 'kw' => (int)date('W', $a), 'doy' => (int)date('z', $a) + 1, 'left' => (int)date('L', $a) + 365 - (int)date('z', $a) - 1,
                'holiday' => $hol[date('Y-m-d', $a)] ?? '', 'days' => smDayDiff(mktime(0, 0, 0), $a)];
    }
    $st = '(?:\s+(?:in\s+)?([a-zäöü][a-zäöü -]{1,40}))?';
    if (preg_match('/^(?:arbeitstage|werktage|workdays|working days|business days)\s+(?:zwischen|between|von|from)\s+' . $d . '\s+(?:und|and|bis|to|until)\s+' . $d . $st . '$/u', $l, $m)) {
        $a = smParseDate($m[1]);
        $b = smParseDate($m[2]);
        $state = smStateCode($m[3] ?? '');
        if ($a === null || $b === null || (($m[3] ?? '') !== '' && $state === '')) return null;
        if ($a > $b) [$a, $b] = [$b, $a];
        if ($b - $a > 3660 * 86400) return null;
        [$work, $hits] = smWorkdays($a, $b, $state);
        return ['type' => 'datecalc', 'mode' => 'work', 'a' => $a, 'b' => $b, 'state' => $state, 'work' => $work, 'days' => smDayDiff($a, $b) + 1, 'hol' => $hits];
    }
    if (preg_match('/^' . $d . '\s*([+-])\s*(\d{1,4})\s*(?:arbeitstage?n?|werktage?n?|workdays?|business days?)' . $st . '$/u', $l, $m)) {
        $a = smParseDate($m[1]);
        $state = smStateCode($m[4] ?? '');
        if ($a === null || (($m[4] ?? '') !== '' && $state === '')) return null;
        $n = (int)$m[3];
        $step = $m[2] === '-' ? -1 : 1;
        $t = $a;
        $set = [];
        for ($i = 0, $guard = 0; $i < $n && $guard < 20000; $guard++) {
            $t = strtotime(($step > 0 ? '+' : '-') . '1 day', $t);
            $y = (int)date('Y', $t);
            if (!isset($set[$y])) $set[$y] = smHolidayNames($y, $state);
            if ((int)date('N', $t) <= 5 && !isset($set[$y][date('Y-m-d', $t)])) $i++;
        }
        return ['type' => 'datecalc', 'mode' => 'addwork', 'a' => $a, 'b' => $t, 'sign' => $m[2], 'n' => $n, 'state' => $state, 'days' => smDayDiff(mktime(0, 0, 0), $t)];
    }
    return smCardDate($l);
};
