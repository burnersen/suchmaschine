<?php defined('SM_VERSION') || exit;
/* Werkzeug „Währungen“: Tageskurse der EZB (über Frankfurter, einmal am Tag geholt und gemerkt) und Kursverlauf */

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

/** $range: 1 = 30 Tage, 2 = 90 Tage, 3 = 1 Jahr, 4 = 5 Jahre. Liefert ['cur', 'points' => [[Datum, Kurs], …]] */
function smFxHistory(string $cur, int $range): array
{
    if (!preg_match('/^[A-Z]{3}$/', $cur) || $cur === 'EUR') throw new RuntimeException(t('Bitte eine Währung außer Euro wählen.'));
    $days = [1 => 31, 2 => 92, 3 => 366, 4 => 1830][$range] ?? 366;
    $ck = 'fxh|' . $cur . '|' . $days . '|' . date('Y-m-d');
    if ($hit = smCacheGet($ck)) return $hit;
    $from = date('Y-m-d', strtotime('-' . $days . ' days'));
    $r = smNetOnce('https://data-api.ecb.europa.eu/service/data/EXR/D.' . $cur . '.EUR.SP00.A?startPeriod=' . $from . '&format=csvdata', ['limit' => 2000000, 'timeout' => 12, 'accept' => 'text/csv']);
    if ($r['status'] !== 200) throw new RuntimeException(t('Die EZB hat gerade keinen Kursverlauf geliefert.'));
    $lines = preg_split('/\r?\n/', trim($r['body']));
    $head = str_getcsv((string)array_shift($lines), ',', '"', '\\');
    $it = array_search('TIME_PERIOD', $head, true);
    $iv = array_search('OBS_VALUE', $head, true);
    if ($it === false || $iv === false) throw new RuntimeException(t('Die EZB hat gerade keinen Kursverlauf geliefert.'));
    $pts = [];
    foreach ($lines as $l) {
        $c = str_getcsv($l, ',', '"', '\\');
        if (isset($c[$it], $c[$iv]) && is_numeric($c[$iv])) $pts[] = [$c[$it], (float)$c[$iv]];
    }
    $out = ['cur' => $cur, 'points' => $pts];
    smCacheSet($ck, $out, 6 * 3600);
    return $out;
}
