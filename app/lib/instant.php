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
    if (preg_match('/^(meine ip|meine ip-?adresse|was ist meine ip(-?adresse)?|my ip|my ip address|what is my ip( address)?|ip|ip-?adresse)$/u', $l)) {
        $ip = smClientIp();
        return ['type' => 'ip', 'ip' => $ip, 'v6' => strpos($ip, ':') !== false];
    }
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

    // Währungen und Einheiten: „50 usd in eur“, „100 km in meilen“
    if (preg_match('/^(-?[\d.,]*\d)?\s*([^\d\s][^\s]*?(?:\s[a-zäöü]+)?)\s+(?:in|to|nach|zu|=|->|→|als|into)\s+([^\s].*?)$/u', $l, $m)) {
        $amount = ($m[1] ?? '') !== '' ? smParseNumber($m[1]) : 1.0;
        if ($amount !== null) {
            if ($c = smCardCurrency($amount, $m[2], $m[3])) return $c;
            if (($m[1] ?? '') !== '' && ($c = smCardUnit($amount, $m[2], $m[3]))) return $c;
        }
    }
    if (preg_match('/^(-?[\d.,]*\d)\s*([€$£¥]|[a-z]{3})\s*$/u', $l, $m) && ($amount = smParseNumber($m[1])) !== null) {
        // „100 usd“: in Euro umrechnen (bzw. Euro in Dollar)
        $from = smCurrencyCode($m[2]);
        if ($from !== '' && ($c = smCardCurrency($amount, $m[2], $from === 'EUR' ? 'usd' : 'eur'))) return $c;
    }

    // Rechner zuletzt: nur wenn der Text wirklich wie eine Rechnung aussieht
    if ($c = smCardCalc($raw)) return $c;
    return null;
}

/* ---------- Rechner: eigener kleiner Parser, kein eval ---------- */

/** Zahl mit Komma oder Punkt („1.234,5“, „1,234.5“, „3,5“, „3.5“). null = keine Zahl. */
function smParseNumber(string $s): ?float
{
    $s = trim($s);
    if (!preg_match('/^-?[\d.,]+$/', $s) || !preg_match('/\d/', $s)) return null;
    $neg = $s[0] === '-';
    $s = ltrim($s, '-');
    $dot = strrpos($s, '.');
    $com = strrpos($s, ',');
    if ($dot !== false && $com !== false) {
        $dec = $dot > $com ? '.' : ',';
        $s = str_replace($dec === '.' ? ',' : '.', '', $s);
        $s = str_replace(',', '.', $s);
    } elseif ($com !== false) {
        // Nur Kommas: Tausendertrennung im Englischen („1,000,000“), sonst Dezimalkomma
        if (smLang() === 'en' && preg_match('/^\d{1,3}(,\d{3})+$/', $s)) $s = str_replace(',', '', $s);
        elseif (substr_count($s, ',') > 1) $s = str_replace(',', '', $s);
        else $s = str_replace(',', '.', $s);
    } elseif ($dot !== false) {
        // Nur Punkte: „1.000.000“ und im Deutschen „1.000“ sind Tausender, sonst Dezimalpunkt
        if (preg_match('/^[1-9]\d{0,2}(\.\d{3}){2,}$/', $s) || (smLang() === 'de' && preg_match('/^[1-9]\d{0,2}\.\d{3}$/', $s))) $s = str_replace('.', '', $s);
        elseif (substr_count($s, '.') > 1) return null;
    }
    if (!is_numeric($s)) return null;
    return $neg ? -(float)$s : (float)$s;
}

/** Zahl hübsch für die Anzeige, bis zu 12 gültige Stellen */
function smFmtNumber(float $v, int $maxDec = 10): string
{
    if (!is_finite($v)) return '∞';
    if ($v != 0 && (abs($v) >= 1e15 || abs($v) < 1e-7)) {
        return str_replace(['.', 'E+', 'E'], [smLang() === 'de' ? ',' : '.', ' × 10^', ' × 10^'], sprintf('%.8E', $v));
    }
    $dec = max(0, min($maxDec, 12 - (int)floor(log10(max(abs($v), 1e-12))) - 1));
    $s = number_format(round($v, $dec), $dec, smLang() === 'de' ? ',' : '.', smLang() === 'de' ? '.' : ',');
    if ($dec > 0) $s = rtrim(rtrim($s, '0'), smLang() === 'de' ? ',' : '.');
    return $s === '-0' ? '0' : $s;
}

function smCardCalc(string $raw): ?array
{
    $e = trim($raw);
    $e = preg_replace('/^=\s*|\s*=\s*$/u', '', $e);
    $e = str_replace(['×', '·', '÷', '−', '–', '√', '²', '³', 'π'], ['*', '*', '/', '-', '-', 'sqrt', '^2', '^3', 'pi'], $e);
    $low = mb_strtolower($e);
    // „10 % von 200“, „15% of 80“
    $low = preg_replace('/([\d.,]+)\s*%\s*(?:von|of|vom)\s*([\d.,]+)/u', '($2*$1/100)', $low);
    $low = preg_replace('/\b(wurzel|wurzel aus|sqrt of|root)\b\s*/u', 'sqrt', $low);
    if (!preg_match('/^[\d\s.,+\-*\/^%()a-z]+$/', $low)) return null;
    if (preg_match('/[a-z]/', preg_replace('/sqrt|pi|mod/', '', $low))) return null;
    if (!preg_match('/\d|pi/', $low)) return null;
    // Muss nach Rechnung aussehen: ein Operator zwischen Werten, eine Funktion, oder ein = am Anfang
    $isCalc = preg_match('/[\d)i]\s*([+*\/^%]|mod|-(?=\s*[\d(sp]))\s*[\d(sp.]?/', $low) || strpos($low, 'sqrt') !== false || preg_match('/^\s*=/', $raw);
    if (!$isCalc) return null;
    // Nichts, was eher ein Datum, eine Telefonnummer oder eine Version ist
    if (preg_match('/^\d{1,4}([.\/-])\d{1,2}\1\d{1,4}$/', trim($low)) || preg_match('/^\d{3,}(-\d{2,}){2,}$/', trim($low))
        || preg_match('/^(19|20)\d\d\s*[-\/]\s*(19|20)?\d\d$/', trim($low))) return null;
    $p = new SmCalc($low);
    try {
        $v = $p->run();
    } catch (RuntimeException $ex) {
        return $ex->getMessage() === 'div0' ? ['type' => 'calc', 'expr' => trim($raw), 'result' => t('nicht definiert (Division durch 0)'), 'value' => ''] : null;
    }
    if (!is_finite($v)) return null;
    return ['type' => 'calc', 'expr' => trim(preg_replace('/^=\s*|\s*=\s*$/u', '', $raw)), 'result' => smFmtNumber($v), 'value' => rtrim(rtrim(sprintf('%.12F', $v), '0'), '.')];
}

/**
 * Rechnet + - * / ^ % mod, Klammern, sqrt(), pi. Prozent wie im Taschenrechner: 200 + 10% = 220, 50 * 10% = 5.
 * Rekursiver Abstieg, keine Ausführung von Code.
 */
class SmCalc
{
    private $t = [];
    private $i = 0;

    public function __construct(string $s)
    {
        $pos = 0;
        $len = strlen($s);
        while ($pos < $len) {
            if (!preg_match('/\s*(\d[\d.,]*|\.\d+|sqrt|pi|mod|[+\-*\/^%()])\s*/A', $s, $m, 0, $pos)) throw new RuntimeException('syntax');
            $this->t[] = $m[1];
            $pos += strlen($m[0]);
            if (count($this->t) > 200) throw new RuntimeException('long');
        }
    }

    public function run(): float
    {
        $v = $this->expr(0);
        if ($this->i < count($this->t)) throw new RuntimeException('syntax');
        return $v;
    }

    private function peek(): ?string { return $this->t[$this->i] ?? null; }
    private function next(): ?string { return $this->t[$this->i++] ?? null; }

    private function expr(int $depth): float
    {
        if ($depth > 50) throw new RuntimeException('deep');
        $v = $this->term($depth);
        while (($op = $this->peek()) === '+' || $op === '-') {
            $this->i++;
            [$r, $pct] = $this->termPct($depth);
            $r = $pct ? $v * $r / 100 : $r;     // 200 + 10% → 200 + 20
            $v = $op === '+' ? $v + $r : $v - $r;
        }
        return $v;
    }

    /** Ein Summand. Steht er allein als „x%“ da, merkt sich das der Aufrufer. */
    private function termPct(int $depth): array
    {
        $start = $this->i;
        $v = $this->term($depth);
        $pct = $this->i - $start === 2 && ($this->t[$start + 1] ?? '') === '%';
        return $pct ? [$v * 100, true] : [$v, false];
    }

    private function term(int $depth): float
    {
        $v = $this->power($depth);
        while (true) {
            $op = $this->peek();
            if ($op === '*' || $op === '/' || $op === 'mod') {
                $this->i++;
                $r = $this->power($depth);
                if ($op === '*') $v *= $r;
                elseif ($r == 0) throw new RuntimeException('div0');
                elseif ($op === '/') $v /= $r;
                else $v = fmod($v, $r);
            } elseif ($op === '(' || $op === 'sqrt' || $op === 'pi') {
                $v *= $this->power($depth);          // 2(3+4), 2pi
            } else {
                return $v;
            }
        }
    }

    private function power(int $depth): float
    {
        $b = $this->unary($depth);
        if ($this->peek() === '^') {
            $this->i++;
            $e = $this->power($depth + 1);
            if (abs($e) > 1000) throw new RuntimeException('big');
            $b = $b ** $e;
            if (is_nan($b)) throw new RuntimeException('nan');
        }
        return $b;
    }

    private function unary(int $depth): float
    {
        $t = $this->peek();
        if ($t === '-') { $this->i++; return -$this->unary($depth); }
        if ($t === '+') { $this->i++; return $this->unary($depth); }
        $v = $this->primary($depth);
        while ($this->peek() === '%') {
            // „x%“ ist x/100, außer direkt als Summand (das erledigt termPct)
            $this->i++;
            $v /= 100;
        }
        return $v;
    }

    private function primary(int $depth): float
    {
        $t = $this->next();
        if ($t === null) throw new RuntimeException('end');
        if ($t === '(') {
            $v = $this->expr($depth + 1);
            if ($this->next() !== ')') throw new RuntimeException('paren');
            return $v;
        }
        if ($t === 'pi') return M_PI;
        if ($t === 'sqrt') {
            $v = $this->unary($depth + 1);
            if ($v < 0) throw new RuntimeException('nan');
            return sqrt($v);
        }
        $n = smParseNumber($t);
        if ($n === null) throw new RuntimeException('num');
        return $n;
    }
}

/* ---------- Währungen: Kurse der EZB über Frankfurter, einmal am Tag geholt und gespeichert ---------- */

function smCurrencyCode(string $s): string
{
    $s = trim(mb_strtolower($s), " .");
    $alias = [
        '€' => 'EUR', 'euro' => 'EUR', 'euros' => 'EUR', 'eur' => 'EUR',
        '$' => 'USD', 'dollar' => 'USD', 'dollars' => 'USD', 'us-dollar' => 'USD', 'us dollar' => 'USD', 'usd' => 'USD',
        '£' => 'GBP', 'pfund' => 'GBP', 'pound' => 'GBP', 'pounds' => 'GBP', 'gbp' => 'GBP',
        '¥' => 'JPY', 'yen' => 'JPY', 'franken' => 'CHF', 'franc' => 'CHF', 'francs' => 'CHF', 'fr.' => 'CHF',
        'kronen' => 'SEK', 'złoty' => 'PLN', 'zloty' => 'PLN', 'yuan' => 'CNY', 'renminbi' => 'CNY', 'lira' => 'TRY', 'rubel' => 'RUB',
        'forint' => 'HUF', 'rupie' => 'INR', 'rupee' => 'INR', 'real' => 'BRL',
    ];
    if (isset($alias[$s])) return $alias[$s];
    if (preg_match('/^[a-z]{3}$/', $s)) {
        $up = strtoupper($s);
        return $up === 'EUR' || isset(smFxRates()['rates'][$up]) ? $up : '';
    }
    return '';
}

/**
 * Kurse mit Euro als Basis: ['date' => Tag der EZB-Kurse, 'rates' => ['USD' => 1.05, …], 'fetched' => Abrufzeit]. Leer, wenn nie abrufbar.
 * Die EZB veröffentlicht einmal pro Werktag gegen 16 Uhr. Darum wird einmal am Tag geholt, und zwar nach 16:30 Uhr.
 * $force: sofort neu holen (Knopf im Werkzeug), höchstens einmal pro Minute. Klappt ein Abruf nicht, bleiben die letzten Kurse.
 */
function smFxRates(bool $force = false): array
{
    static $fx = null;
    if ($fx !== null && !$force) return $fx;
    $old = smCacheGet('fx|ezb');
    $due = strtotime('today 16:30');
    if ($due > time()) $due = strtotime('yesterday 16:30');
    $stale = !$old || (int)($old['fetched'] ?? 0) < $due;
    if ($force && $old && (int)($old['fetched'] ?? 0) > time() - 60) $force = false;
    if ($stale || $force) {
        $d = smFetchJson('https://api.frankfurter.dev/v1/latest', 0);
        if (is_array($d) && is_array($d['rates'] ?? null) && $d['rates']) {
            $old = ['date' => (string)($d['date'] ?? ''), 'rates' => array_filter($d['rates'], 'is_numeric'), 'fetched' => time()];
            smCacheSet('fx|ezb', $old, 30 * 86400);   // lange aufheben: fällt der Dienst aus, gelten die letzten Kurse weiter
        }
    }
    return $fx = $old ?: ['date' => '', 'rates' => [], 'fetched' => 0];
}

function smCardCurrency(float $amount, string $from, string $to): ?array
{
    $to = preg_replace('/^(euro|dollar|us-dollar|pfund|franken)\s*$/u', '$1', trim($to));
    $f = smCurrencyCode($from);
    $t = smCurrencyCode($to);
    if ($f === '' || $t === '' || abs($amount) > 1e12) return null;
    $fx = smFxRates();
    if (!$fx['rates']) return ['type' => 'currency', 'error' => t('Die Wechselkurse sind gerade nicht abrufbar.'), 'from' => $f, 'to' => $t, 'amount' => $amount];
    $rate = function (string $c) use ($fx) { return $c === 'EUR' ? 1.0 : (float)($fx['rates'][$c] ?? 0); };
    if ($rate($f) <= 0 || $rate($t) <= 0) return null;
    $one = $rate($t) / $rate($f);
    return ['type' => 'currency', 'from' => $f, 'to' => $t, 'amount' => $amount, 'result' => $amount * $one, 'rate' => $one, 'date' => $fx['date'], 'fetched' => (int)$fx['fetched'],
            'list' => array_merge(['EUR'], array_keys($fx['rates']))];
}

/* ---------- Einheiten ---------- */

/** Einheit => [Gruppe, Faktor zur Grundeinheit, Anzeige] */
function smUnits(): array
{
    $u = [];
    $add = function (string $g, array $names, float $f, string $show) use (&$u) { foreach ($names as $n) $u[$n] = [$g, $f, $show]; };
    // Länge (Meter)
    $add('len', ['mm', 'millimeter'], 0.001, 'mm');
    $add('len', ['cm', 'zentimeter', 'centimeter'], 0.01, 'cm');
    $add('len', ['dm', 'dezimeter'], 0.1, 'dm');
    $add('len', ['m', 'meter', 'metre', 'meters'], 1, 'm');
    $add('len', ['km', 'kilometer', 'kilometre', 'kilometers'], 1000, 'km');
    $add('len', ['in', 'inch', 'inches', 'zoll', '"'], 0.0254, 'in');
    $add('len', ['ft', 'foot', 'feet', 'fuß', 'fuss'], 0.3048, 'ft');
    $add('len', ['yd', 'yard', 'yards'], 0.9144, 'yd');
    $add('len', ['mi', 'mile', 'miles', 'meile', 'meilen'], 1609.344, 'mi');
    $add('len', ['nmi', 'seemeile', 'seemeilen', 'nautical mile', 'nautical miles'], 1852, 'nmi');
    // Gewicht (Kilogramm)
    $add('mass', ['mg', 'milligramm', 'milligram'], 1e-6, 'mg');
    $add('mass', ['g', 'gramm', 'gram', 'grams'], 0.001, 'g');
    $add('mass', ['kg', 'kilo', 'kilogramm', 'kilogram', 'kilograms'], 1, 'kg');
    $add('mass', ['t', 'tonne', 'tonnen', 'ton', 'tons'], 1000, 't');
    $add('mass', ['oz', 'unze', 'unzen', 'ounce', 'ounces'], 0.028349523125, 'oz');
    $add('mass', ['lb', 'lbs', 'pound-mass', 'pounds-mass'], 0.45359237, 'lb');
    $add('mass', ['st', 'stone'], 6.35029318, 'st');
    // Datenmengen (Byte)
    $add('data', ['bit', 'bits'], 0.125, 'bit');
    $add('data', ['kbit', 'kilobit'], 125, 'kbit');
    $add('data', ['mbit', 'megabit'], 125000, 'Mbit');
    $add('data', ['gbit', 'gigabit'], 125000000, 'Gbit');
    $add('data', ['b', 'byte', 'bytes'], 1, 'B');
    $add('data', ['kb', 'kilobyte', 'kilobytes'], 1e3, 'kB');
    $add('data', ['mb', 'megabyte', 'megabytes'], 1e6, 'MB');
    $add('data', ['gb', 'gigabyte', 'gigabytes'], 1e9, 'GB');
    $add('data', ['tb', 'terabyte', 'terabytes'], 1e12, 'TB');
    $add('data', ['pb', 'petabyte', 'petabytes'], 1e15, 'PB');
    $add('data', ['kib', 'kibibyte'], 1024, 'KiB');
    $add('data', ['mib', 'mebibyte'], 1048576, 'MiB');
    $add('data', ['gib', 'gibibyte'], 1073741824, 'GiB');
    $add('data', ['tib', 'tebibyte'], 1099511627776, 'TiB');
    // Volumen (Liter)
    $add('vol', ['ml', 'milliliter'], 0.001, 'ml');
    $add('vol', ['cl', 'zentiliter'], 0.01, 'cl');
    $add('vol', ['dl', 'deziliter'], 0.1, 'dl');
    $add('vol', ['l', 'liter', 'litre', 'liters'], 1, 'l');
    $add('vol', ['m3', 'm³', 'kubikmeter'], 1000, 'm³');
    $add('vol', ['gal', 'gallon', 'gallons', 'gallone', 'gallonen'], 3.785411784, 'gal');
    $add('vol', ['qt', 'quart'], 0.946352946, 'qt');
    $add('vol', ['pt', 'pint', 'pints'], 0.473176473, 'pt');
    $add('vol', ['cup', 'cups', 'tasse', 'tassen'], 0.2365882365, 'cup');
    $add('vol', ['floz', 'fl oz', 'fluid ounce'], 0.0295735295625, 'fl oz');
    // Geschwindigkeit (Meter pro Sekunde)
    $add('speed', ['m/s', 'mps'], 1, 'm/s');
    $add('speed', ['km/h', 'kmh', 'kph', 'stundenkilometer'], 1 / 3.6, 'km/h');
    $add('speed', ['mph'], 0.44704, 'mph');
    $add('speed', ['kn', 'knoten', 'knot', 'knots'], 1852 / 3600, 'kn');
    // Fläche (Quadratmeter)
    $add('area', ['cm2', 'cm²'], 1e-4, 'cm²');
    $add('area', ['m2', 'm²', 'qm', 'quadratmeter'], 1, 'm²');
    $add('area', ['ha', 'hektar', 'hectare', 'hectares'], 1e4, 'ha');
    $add('area', ['km2', 'km²', 'quadratkilometer'], 1e6, 'km²');
    $add('area', ['ft2', 'ft²', 'sqft'], 0.09290304, 'ft²');
    $add('area', ['acre', 'acres'], 4046.8564224, 'acre');
    // Zeit (Sekunden)
    $add('time', ['ms', 'millisekunden', 'milliseconds'], 0.001, 'ms');
    $add('time', ['s', 'sek', 'sekunde', 'sekunden', 'sec', 'second', 'seconds'], 1, 's');
    $add('time', ['min', 'minute', 'minuten', 'minutes'], 60, 'min');
    $add('time', ['h', 'std', 'stunde', 'stunden', 'hour', 'hours'], 3600, 'h');
    $add('time', ['tag', 'tage', 'tagen', 'd', 'day', 'days'], 86400, t('Tage'));
    $add('time', ['woche', 'wochen', 'week', 'weeks'], 604800, t('Wochen'));
    $add('time', ['jahr', 'jahre', 'jahren', 'year', 'years'], 31557600, t('Jahre'));
    // Temperatur (eigene Formeln)
    foreach (['c' => '°C', '°c' => '°C', 'celsius' => '°C', 'grad' => '°C', 'grad celsius' => '°C', 'f' => '°F', '°f' => '°F', 'fahrenheit' => '°F', 'k' => 'K', 'kelvin' => 'K'] as $n => $s) {
        $u[$n] = ['temp', 0, $s];
    }
    return $u;
}

function smCardUnit(float $v, string $from, string $to): ?array
{
    $u = smUnits();
    $from = trim(mb_strtolower($from));
    $to = trim(mb_strtolower($to));
    if (!isset($u[$from], $u[$to]) || $u[$from][0] !== $u[$to][0]) return null;
    [$g, $ff, $fs] = $u[$from];
    [, $tf, $ts] = $u[$to];
    if ($g === 'temp') {
        $c = $fs === '°C' ? $v : ($fs === '°F' ? ($v - 32) * 5 / 9 : $v - 273.15);
        $r = $ts === '°C' ? $c : ($ts === '°F' ? $c * 9 / 5 + 32 : $c + 273.15);
    } else {
        $r = $v * $ff / $tf;
    }
    return ['type' => 'unit', 'value' => $v, 'from' => $fs, 'to' => $ts, 'result' => $r, 'group' => $g];
}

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
