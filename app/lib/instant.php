<?php
/* Suchmaschine – Sofort-Antworten: werden vor jedem Suchdienst erkannt und kosten darum kein Guthaben.
   Rechner (eigener Parser, kein eval), Währungen (EZB-Kurse über Frankfurter, einmal am Tag), Einheiten, eigene IP,
   Kalenderwoche, Datum und Uhrzeit, Wetter (Bright Sky/DWD, Open-Meteo, wttr.in), Würfel, Münze, Zufallszahl,
   Timer, Countdown, Passwort-Generator, QR-Code, Kurzlinks. Dazu die Wikipedia-Kurzinfo für Suchdienste ohne Infobox. */
defined('SM_VERSION') || exit;

/** Noch nicht umgezogene Sofort-Antworten (nur während des Umbaus) */
function smLegacyInstant(string $raw, string $l, ?array $me): ?array
{
    // Feste Kurzbefehle
    if (preg_match('/^(?:kw|kalenderwoche|welche kw(?: ist heute| haben wir)?|aktuelle kw|welche kalenderwoche(?: ist heute| haben wir)?|week|week number|calendar week|current week)(?:\s+(?<w>\d{1,2}))?(?:\s+(?<y>\d{4}))?$/u', $l, $m)) {
        return smCardWeek(isset($m['w']) && $m['w'] !== '' ? (int)$m['w'] : 0, isset($m['y']) && $m['y'] !== '' ? (int)$m['y'] : 0);
    }
    if (preg_match('/^(datum|uhrzeit|zeit|heute|welcher tag ist heute|wie spät ist es|wie viel uhr ist es|wieviel uhr ist es|date|time|today|what time is it|what day is it|what is the date)$/u', $l)) {
        return ['type' => 'time', 'ts' => time()];
    }
    if (preg_match('/^(qr|qr-?code)\s+(.+)$/isu', $raw, $m)) {
        $text = trim($m[2]);
        if ($text !== '' && strlen($text) <= SM_QR_MAX) return ['type' => 'qr', 'text' => $text];
    }
    if (preg_match('/^(kurz|kürzen|kurzlink|short|shorten|shortlink)\s+(\S+)$/iu', $raw, $m)) {
        return ['type' => 'short', 'url' => smCleanShortTarget($m[2]), 'raw' => $m[2]];
    }
    if (preg_match('/^(münze|muenze|münzwurf|kopf oder zahl|coin|coin ?flip|flip a coin|heads or tails)$/u', $l)) {
        return ['type' => 'coin', 'heads' => random_int(0, 1) === 1];
    }
    if (preg_match('/^(?:(würfel|wuerfel|würfeln|dice|roll|roll dice)(?:\s+(\d{1,2}))?(?:\s*[wd](\d{1,4}))?|(\d{1,2})\s*[wd]\s*(\d{1,4}))$/u', $l, $m)) {
        $n = (int)(($m[4] ?? '') !== '' ? $m[4] : (($m[2] ?? '') !== '' ? $m[2] : 1));
        $f = (int)(($m[5] ?? '') !== '' ? $m[5] : (($m[3] ?? '') !== '' ? $m[3] : 6));
        $n = max(1, min(20, $n));
        $f = max(2, min(1000, $f));
        $rolls = [];
        for ($i = 0; $i < $n; $i++) $rolls[] = random_int(1, $f);
        return ['type' => 'dice', 'n' => $n, 'faces' => $f, 'rolls' => $rolls, 'sum' => array_sum($rolls)];
    }
    if (preg_match('/^(zufallszahl|zufall|random|random number|zahl zwischen)(?:\s+(-?\d{1,12})\s*(?:-|bis|und|to|and|\.\.)\s*(-?\d{1,12}))?$/u', $l, $m)) {
        $a = isset($m[2]) && $m[2] !== '' ? (int)$m[2] : 1;
        $b = isset($m[3]) && $m[3] !== '' ? (int)$m[3] : 100;
        if ($a > $b) [$a, $b] = [$b, $a];
        return ['type' => 'random', 'min' => $a, 'max' => $b, 'value' => random_int($a, $b)];
    }
    if (preg_match('/^(timer|stoppuhr|stopwatch|wecker)(?:\s+(\d{1,4}(?:[.,]\d+)?)\s*(s|sek|sekunden|sec|secs|seconds?|m|min|mins|minuten|minutes?|h|std|stunden|hours?)?)?$/u', $l, $m)) {
        $sec = 0;
        if (!empty($m[2])) {
            $v = (float)str_replace(',', '.', $m[2]);
            $u = $m[3] ?? 'min';
            $mul = preg_match('/^(s|sek|sekunden|sec|secs|second|seconds)$/', $u) ? 1 : (preg_match('/^(h|std|stunden|hour|hours)$/', $u) ? 3600 : 60);
            $sec = (int)min(359999, round($v * $mul));
        }
        return ['type' => 'timer', 'sec' => $m[1] === 'stoppuhr' || $m[1] === 'stopwatch' ? 0 : $sec, 'watch' => $sec === 0];
    }
    if (preg_match('/^(countdown|wie lange (?:noch )?bis|wie viele tage (?:noch )?bis|tage bis|days until|how long until|time until)\s+(.+)$/u', $l, $m)) {
        $c = smCountdownTarget($m[2]);
        if ($c) return ['type' => 'countdown', 'ts' => $c[0], 'label' => $c[1]];
    }

    // Lotto, Karte, Ja/Nein, Wochentag, Arbeitstage, Brückentage, Jahreskalender (seit 2.0)
    if ($c = smCardMore($l, $me)) return $c;
    // Datumsrechner, Alter, Feiertage
    if ($c = smCardDate($l)) return $c;
    if ($c = smCardHolidays($l, $me)) return $c;

    return null;
}

/* ---------- Rechner: eigener kleiner Parser, kein eval ---------- */

/* ---------- Währungen: Kurse der EZB über Frankfurter, einmal am Tag geholt und gespeichert ---------- */

/* ---------- Einheiten ---------- */

/* ---------- Kalenderwoche ---------- */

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

/* ---------- Countdown ---------- */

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

/* ---------- Abrufen von kostenlosen Diensten (fest eingebaute Adressen, mit Zwischenspeicher) ---------- */

/* ---------- Wetter: Bright Sky (Deutscher Wetterdienst), Open-Meteo (DWD-Modell ICON), wttr.in ---------- */

/* ---------- Wikipedia-Kurzinfo (wenn der Suchdienst keine Infobox liefert) ---------- */

function smWikiCard(string $q): ?array
{
    $q = trim(preg_replace('/\b(site|filetype|ext|intitle|inbody|inpage|lang|loc):\S+/i', '', $q));
    $q = trim(str_replace(['"', '+'], ' ', $q));
    if (mb_strlen($q) < 3 || mb_strlen($q) > 80 || str_word_count($q) > 6) return null;
    $lang = smLang();
    $d = smFetchJson('https://' . $lang . '.wikipedia.org/w/api.php?' . http_build_query([
        'action' => 'query', 'format' => 'json', 'formatversion' => 2, 'generator' => 'search', 'gsrsearch' => $q, 'gsrlimit' => 1,
        'prop' => 'extracts|pageimages|info', 'exintro' => 1, 'explaintext' => 1, 'exsentences' => 4, 'inprop' => 'url',
        'piprop' => 'thumbnail', 'pithumbsize' => 320, 'redirects' => 1,
    ]), 86400, 4);
    $p = $d['query']['pages'][0] ?? null;
    if (!is_array($p) || empty($p['title']) || empty($p['extract'])) return null;
    // Nur zeigen, wenn der Artikel wirklich zur Suche passt
    $norm = function (string $s) { return preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower($s)); };
    $t = $norm((string)$p['title']);
    $n = $norm($q);
    if ($t === '' || (mb_strpos($n, $t) === false && mb_strpos($t, $n) === false)) {
        similar_text($t, $n, $pct);
        if ($pct < 70) return null;
    }
    if (preg_match('/(steht für|may refer to|ist der Name folgender|bezeichnet:)/u', (string)$p['extract'])) return null;
    $url = smLink($p['fullurl'] ?? '');
    $thumb = (string)($p['thumbnail']['source'] ?? '');
    return [
        'title' => smPlain((string)$p['title']), 'subtitle' => '', 'desc' => mb_substr(smPlain((string)$p['extract']), 0, 700), 'url' => $url,
        'website' => '', 'thumb' => $thumb !== '' && strpos($thumb, 'https://upload.wikimedia.org/') === 0 ? smImgProxyUrl($thumb) : '',
        'attrs' => [], 'profiles' => [], 'source' => 'Wikipedia', 'license' => 'CC BY-SA 4.0',
    ];
}

/** Töne für Timer und Hinweise: Kürzel => Name (Dateien in app/assets/sounds/, selbst erzeugt, frei verwendbar) */
function smSounds(): array
{
    return ['glocke' => t('Glocke'), 'gong' => t('Gong'), 'dingdong' => t('Ding-Dong'), 'sanft' => t('Sanfte Tonfolge'), 'vogel' => t('Vogelzwitschern'), 'wecker' => t('Wecker')];
}

/* ---------- Datumsrechner, Alter, Feiertage (seit 1.4.1) ---------- */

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
