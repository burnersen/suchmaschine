<?php
/* Suchmaschine – Datum und Feiertage: Datum lesen, Tage zählen, Bundesländer, gesetzliche Feiertage, Arbeitstage.
   Gemeinsame Grundlage der Werkzeuge Datumsrechner, Feiertage, Kalender und Countdown (app/modules/). */
defined('SM_VERSION') || exit;

/** Datum aus „12.05.1940“, „12.5.40“, „2026-11-26“, „heute“, „morgen“, „gestern“. Liefert Mitternacht oder null. */
function smParseDate(string $s): ?int
{
    $s = trim(mb_strtolower($s));
    $today = mktime(0, 0, 0);
    $named = ['heute' => 0, 'today' => 0, 'morgen' => 1, 'tomorrow' => 1, 'gestern' => -1, 'yesterday' => -1];
    if (isset($named[$s])) return strtotime(($named[$s] >= 0 ? '+' : '') . $named[$s] . ' day', $today);
    if (preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{2}|\d{4})$/', $s, $m)) {
        $y = (int)$m[3];
        if ($y < 100) $y += $y > (int)date('y') + 1 ? 1900 : 2000;
        return checkdate((int)$m[2], (int)$m[1], $y) ? mktime(0, 0, 0, (int)$m[2], (int)$m[1], $y) : null;
    }
    if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $s, $m)) {
        return checkdate((int)$m[2], (int)$m[3], (int)$m[1]) ? mktime(0, 0, 0, (int)$m[2], (int)$m[3], (int)$m[1]) : null;
    }
    return null;
}

/** Ganze Tage zwischen zwei Mitternachten (Sommerzeit egal) */
function smDayDiff(int $a, int $b): int
{
    return (int)round(($b - $a) / 86400);
}

/** Ostersonntag (Gaußsche Osterformel, ohne die calendar-Erweiterung) */
function smEaster(int $y): int
{
    $a = $y % 19; $b = intdiv($y, 100); $c = $y % 100; $d = intdiv($b, 4); $e = $b % 4; $f = intdiv($b + 8, 25); $g = intdiv($b - $f + 1, 3);
    $h = (19 * $a + $b - $d - $g + 15) % 30; $i = intdiv($c, 4); $k = $c % 4; $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
    $m = intdiv($a + 11 * $h + 22 * $l, 451);
    $mo = intdiv($h + $l - 7 * $m + 114, 31);
    $day = (($h + $l - 7 * $m + 114) % 31) + 1;
    return mktime(0, 0, 0, $mo, $day, $y);
}

/** Bundesländer: Kürzel => Name */
function smStates(): array
{
    return ['BW' => 'Baden-Württemberg', 'BY' => 'Bayern', 'BE' => 'Berlin', 'BB' => 'Brandenburg', 'HB' => 'Bremen', 'HH' => 'Hamburg',
            'HE' => 'Hessen', 'MV' => 'Mecklenburg-Vorpommern', 'NI' => 'Niedersachsen', 'NW' => 'Nordrhein-Westfalen', 'RP' => 'Rheinland-Pfalz',
            'SL' => 'Saarland', 'SN' => 'Sachsen', 'ST' => 'Sachsen-Anhalt', 'SH' => 'Schleswig-Holstein', 'TH' => 'Thüringen'];
}

/** Bundesland aus Kürzel oder Name („bayern“, „nrw“, „BW“) */
function smStateCode(string $s): string
{
    $s = trim(mb_strtolower($s));
    if ($s === '') return '';
    $alias = ['nrw' => 'NW', 'meck-pomm' => 'MV', 'mecklenburg' => 'MV', 'sachsen anhalt' => 'ST', 'rheinland pfalz' => 'RP', 'baden württemberg' => 'BW', 'baden-wuerttemberg' => 'BW', 'thueringen' => 'TH'];
    if (isset($alias[$s])) return $alias[$s];
    foreach (smStates() as $k => $n) if ($s === mb_strtolower($k) || $s === mb_strtolower($n)) return $k;
    return '';
}

/** Gesetzliche Feiertage eines Jahres: [Zeitpunkt, Name, Länder ('' = bundesweit), Hinweis] */
function smHolidays(int $y): array
{
    $e = smEaster($y);
    $d = function (int $mo, int $day) use ($y) { return mktime(0, 0, 0, $mo, $day, $y); };
    $o = function (int $days) use ($e) { return strtotime(($days >= 0 ? '+' : '') . $days . ' day', $e); };
    $bb = strtotime('last wednesday', $d(11, 23));   // Buß- und Bettag: Mittwoch vor dem 23. November
    $h = [
        [$d(1, 1), t('Neujahr'), '', ''],
        [$d(1, 6), t('Heilige Drei Könige'), 'BW BY ST', ''],
        [$d(3, 8), t('Internationaler Frauentag'), $y >= 2023 ? 'BE MV' : 'BE', ''],
        [$o(-2), t('Karfreitag'), '', ''],
        [$e, t('Ostersonntag'), 'BB', ''],
        [$o(1), t('Ostermontag'), '', ''],
        [$d(5, 1), t('Tag der Arbeit'), '', ''],
        [$o(39), t('Christi Himmelfahrt'), '', ''],
        [$o(49), t('Pfingstsonntag'), 'BB', ''],
        [$o(50), t('Pfingstmontag'), '', ''],
        [$o(60), t('Fronleichnam'), 'BW BY HE NW RP SL', t('in Sachsen und Thüringen nur in einigen Gemeinden')],
        [$d(8, 15), t('Mariä Himmelfahrt'), 'SL BY', t('in Bayern nur in Gemeinden mit überwiegend katholischer Bevölkerung')],
        [$d(9, 20), t('Weltkindertag'), 'TH', ''],
        [$d(10, 3), t('Tag der Deutschen Einheit'), '', ''],
        [$d(10, 31), t('Reformationstag'), 'BB HB HH MV NI SN ST SH TH', ''],
        [$d(11, 1), t('Allerheiligen'), 'BW BY NW RP SL', ''],
        [$bb, t('Buß- und Bettag'), 'SN', ''],
        [$d(12, 25), t('1. Weihnachtstag'), '', ''],
        [$d(12, 26), t('2. Weihnachtstag'), '', ''],
    ];
    usort($h, function ($a, $b) { return $a[0] <=> $b[0]; });
    return $h;
}

/** Feiertage eines Jahres als ['Y-m-d' => Name]: bundesweite und die des Bundeslands (ohne Land nur bundesweite) */
function smHolidayNames(int $y, string $state): array
{
    $out = [];
    foreach (smHolidays($y) as [$ts, $name, $where]) {
        if ($where === '' || ($state !== '' && in_array($state, explode(' ', $where), true))) {
            // Oster- und Pfingstsonntag fallen ohnehin auf einen Sonntag
            $out[date('Y-m-d', $ts)] = $name;
        }
    }
    return $out;
}

/** Arbeitstage (Mo–Fr ohne Feiertage) von $a bis $b einschließlich. Liefert [Zahl, Feiertage im Zeitraum an Werktagen] */
function smWorkdays(int $a, int $b, string $state): array
{
    $n = 0;
    $hits = [];
    $sets = [];
    for ($t = $a, $i = 0; $t <= $b && $i < 4000; $t = strtotime('+1 day', $t), $i++) {
        $y = (int)date('Y', $t);
        if (!isset($sets[$y])) $sets[$y] = smHolidayNames($y, $state);
        if ((int)date('N', $t) > 5) continue;
        $k = date('Y-m-d', $t);
        if (isset($sets[$y][$k])) { $hits[] = [$t, $sets[$y][$k]]; continue; }
        $n++;
    }
    return [$n, $hits];
}
