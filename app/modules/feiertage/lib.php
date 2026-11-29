<?php defined('SM_VERSION') || exit;
/* Werkzeug „Feiertage und Brückentage“: Funktionen des Moduls */

/** „feiertage 2027 bayern“, „feiertage nrw“, „holidays 2027“ */
function smCardHolidays(string $l, ?array $me): ?array
{
    if (!preg_match('/^(?:feiertage|feiertag|holidays|public holidays)(?:\s+(?:in|für|fuer|for))?(?:\s+(\d{4}))?(?:\s+(?:in\s+)?([a-zäöü][a-zäöü -]{1,40}))?(?:\s+(\d{4}))?$/u', $l, $m)) return null;
    $y = (int)(($m[1] ?? '') !== '' ? $m[1] : (($m[3] ?? '') !== '' ? $m[3] : date('Y')));
    if ($y < 1995 || $y > 2100) return null;
    $state = smStateCode($m[2] ?? '');
    if (($m[2] ?? '') !== '' && $state === '') return null;
    $list = [];
    foreach (smHolidays($y) as [$ts, $name, $where, $note]) {
        $in = $where === '' || ($state !== '' && in_array($state, explode(' ', $where), true));
        if ($state !== '' && !$in && !($note !== '' && in_array($state, ['SN', 'TH', 'BY'], true) && strpos($note, smStates()[$state]) !== false)) continue;
        $list[] = ['ts' => $ts, 'name' => $name, 'where' => $where, 'note' => $note];
    }
    $next = null;
    foreach ($list as $h) if ($h['ts'] >= mktime(0, 0, 0)) { $next = $h; break; }
    return ['type' => 'holidays', 'year' => $y, 'state' => $state, 'list' => $list, 'next' => $next];
}

/**
 * Brückentage-Planer: Wo bringen wenige Urlaubstage viele freie Tage am Stück?
 * Liefert Vorschläge [from, to, total, vacation, days (Urlaubstage), names (Feiertage)], beste zuerst, je Feiertag höchstens zwei.
 */
function smBridgeDays(int $y, string $state): array
{
    $hol = smHolidayNames($y - 1, $state) + smHolidayNames($y, $state) + smHolidayNames($y + 1, $state);
    $start = mktime(0, 0, 0, 12, 1, $y - 1);
    $days = [];   // Index => [ts, frei?, Feiertagsname]
    for ($t = $start, $i = 0; $i < 430; $t = strtotime('+1 day', $t), $i++) {
        $k = date('Y-m-d', $t);
        $days[$i] = [$t, (int)date('N', $t) >= 6 || isset($hol[$k]), $hol[$k] ?? ''];
    }
    $out = [];
    $seen = [];
    foreach ($days as $hi => [$ht, $free, $hname]) {
        if ($hname === '' || (int)date('N', $ht) >= 6 || (int)date('Y', $ht) !== $y) continue;
        $cands = [];
        for ($s = max(0, $hi - 9); $s <= $hi; $s++) {
            for ($e = $hi; $e <= min(count($days) - 1, $hi + 9); $e++) {
                $need = [];
                for ($i = $s; $i <= $e; $i++) if (!$days[$i][1]) $need[] = $days[$i][0];
                if (count($need) < 1 || count($need) > 5) continue;
                // Block bis zum nächsten Arbeitstag ausdehnen
                $a = $s;
                while ($a > 0 && $days[$a - 1][1]) $a--;
                $b = $e;
                while ($b < count($days) - 1 && $days[$b + 1][1]) $b++;
                $total = $b - $a + 1;
                $names = [];
                for ($i = $a; $i <= $b; $i++) if ($days[$i][2] !== '' && (int)date('N', $days[$i][0]) <= 5) $names[] = $days[$i][2];
                $cands[] = ['from' => $days[$a][0], 'to' => $days[$b][0], 'total' => $total, 'vacation' => count($need), 'days' => $need, 'names' => array_values(array_unique($names)), 'ratio' => $total / count($need)];
            }
        }
        usort($cands, function ($x, $z) { return [$z['ratio'], $z['total']] <=> [$x['ratio'], $x['total']]; });
        $taken = 0;
        foreach ($cands as $c) {
            $key = $c['from'] . '-' . $c['to'];
            if (isset($seen[$key]) || $c['total'] < 4) continue;
            $seen[$key] = true;
            $out[] = $c;
            if (++$taken >= 2) break;
        }
    }
    usort($out, function ($x, $z) { return [$z['ratio'], $z['total']] <=> [$x['ratio'], $x['total']]; });
    $out = array_slice($out, 0, 14);
    usort($out, function ($x, $z) { return $x['from'] <=> $z['from']; });
    return $out;
}

/** Feiertage eines Jahres als Kalenderdatei (.ics) */
function smServeHolidayIcs(int $y, string $st): void
{
    $y = max(1995, min(2100, $y));
    $c = smInstant('feiertage ' . $y . (isset(smStates()[$st]) ? ' ' . mb_strtolower(smStates()[$st]) : ''), null);
    $esc = function (string $s): string { return addcslashes($s, ",;\\"); };
    $out = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//Suchmaschine//Feiertage//DE\r\nCALSCALE:GREGORIAN\r\nX-WR-CALNAME:" . $esc(t('Feiertage %d', $y) . (isset(smStates()[$st]) ? ' ' . smStates()[$st] : '')) . "\r\n";
    foreach ((array)($c['list'] ?? []) as $hd) {
        $d = date('Ymd', $hd['ts']);
        $out .= "BEGIN:VEVENT\r\nUID:" . $d . '-' . substr(sha1($hd['name']), 0, 10) . "@suchmaschine\r\nDTSTAMP:" . gmdate('Ymd\THis\Z') . "\r\nDTSTART;VALUE=DATE:" . $d
              . "\r\nDTEND;VALUE=DATE:" . date('Ymd', $hd['ts'] + 86400 + 3600) . "\r\nSUMMARY:" . $esc($hd['name']) . "\r\n"
              . ($hd['where'] !== '' && $st === '' ? 'DESCRIPTION:' . $esc(t('nur in: %s', $hd['where'])) . "\r\n" : '')
              . "TRANSP:TRANSPARENT\r\nEND:VEVENT\r\n";
    }
    $out .= "END:VCALENDAR\r\n";
    smHeaders();
    header('Content-Type: text/calendar; charset=utf-8');
    header('Content-Disposition: attachment; filename="feiertage-' . $y . ($st !== '' && isset(smStates()[$st]) ? '-' . strtolower($st) : '') . '.ics"');
    header('Cache-Control: no-store');
    echo $out;
    exit;
}
