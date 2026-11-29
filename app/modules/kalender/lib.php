<?php defined('SM_VERSION') || exit;
/* Werkzeug „Kalenderwoche und Jahreskalender“: Funktionen des Moduls */

function smCardWeek(int $week, int $year): array
{
    $year = $year >= 1900 && $year <= 2200 ? $year : (int)date('o');
    $cur = $week === 0;
    if ($cur) { $week = (int)date('W'); $year = (int)date('o'); }
    $max = (int)date('W', mktime(0, 0, 0, 12, 28, $year));
    $week = max(1, min($max, $week));
    $mon = (new DateTimeImmutable())->setISODate($year, $week, 1)->setTime(0, 0);
    return ['type' => 'week', 'week' => $week, 'year' => $year, 'from' => $mon->getTimestamp(), 'to' => $mon->modify('+6 days')->getTimestamp(),
            'current' => $cur, 'weeks' => $max];
}
