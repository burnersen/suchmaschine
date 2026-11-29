<?php defined('SM_VERSION') || exit;
/* Werkzeug „Countdown“: Funktionen des Moduls */

/** Ziel aus Text: „24.12.“, „24.12.2026“, „2026-12-24“, „weihnachten“, „silvester“, „ostern“ … */
function smCountdownTarget(string $s): ?array
{
    $s = trim($s);
    $now = time();
    $y = (int)date('Y');
    $next = function (int $mo, int $d) use ($y, $now) { $t = mktime(0, 0, 0, $mo, $d, $y); return $t + 86400 <= $now ? mktime(0, 0, 0, $mo, $d, $y + 1) : $t; };
    $named = [
        'weihnachten' => [12, 24, t('Heiligabend')], 'heiligabend' => [12, 24, t('Heiligabend')], 'christmas' => [12, 25, 'Christmas'],
        'silvester' => [12, 31, t('Silvester')], 'neujahr' => [1, 1, t('Neujahr')], 'new year' => [1, 1, 'New Year'],
        'nikolaus' => [12, 6, t('Nikolaus')], 'valentinstag' => [2, 14, t('Valentinstag')], 'halloween' => [10, 31, 'Halloween'],
        'tag der deutschen einheit' => [10, 3, t('Tag der Deutschen Einheit')],
    ];
    if (isset($named[$s])) return [$next($named[$s][0], $named[$s][1]), $named[$s][2]];
    if ($s === 'ostern' || $s === 'easter') {
        $e = smEaster($y);
        if ($e + 86400 <= $now) $e = smEaster($y + 1);
        return [$e, t('Ostersonntag')];
    }
    if (preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{2,4})?$/', $s, $m) && checkdate((int)$m[2], (int)$m[1], isset($m[3]) && $m[3] !== '' ? (int)$m[3] : 2000)) {
        if (isset($m[3]) && $m[3] !== '') {
            $yy = (int)$m[3] < 100 ? 2000 + (int)$m[3] : (int)$m[3];
            return [mktime(0, 0, 0, (int)$m[2], (int)$m[1], $yy), smDate(mktime(0, 0, 0, (int)$m[2], (int)$m[1], $yy))];
        }
        $t = $next((int)$m[2], (int)$m[1]);
        return [$t, smDate($t)];
    }
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
        $t = mktime(0, 0, 0, (int)$m[2], (int)$m[3], (int)$m[1]);
        return [$t, smDate($t)];
    }
    return null;
}
