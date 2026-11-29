<?php defined('SM_VERSION') || exit;
/* Werkzeug „Datumsrechner und Alter“: Funktionen des Moduls */

/** Datumsrechner: Abstand, plus/minus, Alter. null = keine Datumsrechnung. */
function smCardDate(string $l): ?array
{
    $d = '(\d{1,2}\.\d{1,2}\.\d{2,4}|\d{4}-\d{1,2}-\d{1,2}|heute|today|morgen|tomorrow|gestern|yesterday)';
    // Abstand: „tage zwischen 1.1.2026 und 24.12.2026“, „von … bis …“
    if (preg_match('/^(?:tage |days )?(?:zwischen|between|von|from)\s+' . $d . '\s+(?:und|and|bis|to|until)\s+' . $d . '$/u', $l, $m)) {
        $a = smParseDate($m[1]);
        $b = smParseDate($m[2]);
        if ($a === null || $b === null) return null;
        $n = smDayDiff($a, $b);
        $lo = min($a, $b);
        $hi = max($a, $b);
        $work = 0;
        for ($t = $lo, $i = 0; $t < $hi && $i < 40000; $t = strtotime('+1 day', $t), $i++) if ((int)date('N', $t) <= 5) $work++;
        return ['type' => 'datecalc', 'mode' => 'diff', 'a' => $a, 'b' => $b, 'days' => $n, 'weeks' => intdiv(abs($n), 7), 'rest' => abs($n) % 7, 'work' => $work];
    }
    // Plus/minus: „heute + 30 tage“, „1.3.2026 - 2 wochen“
    if (preg_match('/^' . $d . '\s*([+-])\s*(\d{1,5})\s*(tage?n?|tag|d|days?|wochen?|w|weeks?|monate?n?|monat|m|months?|jahre?n?|jahr|y|years?)$/u', $l, $m)) {
        $a = smParseDate($m[1]);
        if ($a === null) return null;
        $u = $m[4];
        $unit = preg_match('/^(w|woche|wochen|week|weeks)$/', $u) ? 'week' : (preg_match('/^(m|monat|monate|monaten|month|months)$/', $u) ? 'month' : (preg_match('/^(y|jahr|jahre|jahren|year|years)$/', $u) ? 'year' : 'day'));
        $b = strtotime($m[2] . (int)$m[3] . ' ' . $unit, $a);
        return ['type' => 'datecalc', 'mode' => 'add', 'a' => $a, 'b' => $b, 'sign' => $m[2], 'n' => (int)$m[3], 'unit' => $unit, 'days' => smDayDiff(mktime(0, 0, 0), $b)];
    }
    // Alter: „alter 12.05.1940“, „geboren 12.5.1940“, „age 1940-05-12“
    if (preg_match('/^(?:alter|wie alt|age|geboren|geburtstag|birthday|born)(?:\s+(?:am|on|bei|ist|von))?\s+' . $d . '$/u', $l, $m)) {
        $b = smParseDate($m[1]);
        $now = mktime(0, 0, 0);
        if ($b === null || $b > $now) return null;
        $y = (int)date('Y', $now) - (int)date('Y', $b);
        if (date('md', $now) < date('md', $b)) $y--;
        // Nächster Geburtstag (29. Februar: in Nicht-Schaltjahren am 28.)
        $mo = (int)date('n', $b);
        $dd = (int)date('j', $b);
        $next = null;
        for ($yy = (int)date('Y', $now); $yy <= (int)date('Y', $now) + 1; $yy++) {
            $t = mktime(0, 0, 0, $mo, min($dd, (int)date('t', mktime(0, 0, 0, $mo, 1, $yy))), $yy);
            if ($t >= $now) { $next = $t; break; }
        }
        return ['type' => 'datecalc', 'mode' => 'age', 'a' => $b, 'years' => $y, 'next' => $next, 'until' => smDayDiff($now, (int)$next),
                'turns' => $y + ($next === $now ? 0 : 1), 'lived' => smDayDiff($b, $now)];
    }
    return null;
}
