<?php
/* Suchmaschine – die Pläne der Suchdienste einheitlich (bei Brave: Search, Autosuggest, Spellcheck, Answers).
   Jeder Dienst bringt seine Pläne in app/providers/<id>.php mit. Der Plan mit der Id des Dienstes ist die Suche selbst,
   die anderen sind Zusatzdienste (extras.php). Gezählt wird überall in Requests (wie im Dashboard des Dienstes).
   Die Dollar rechnet die Suchmaschine daraus aus: credit = Guthaben pro Monat, Beträge auf volle Cent abgerundet. */
defined('SM_VERSION') || exit;

/** Monatsguthaben pro Plan in Dollar, wenn der Plan nichts anderes sagt */
const SM_PLAN_CREDIT = 5.0;

/**
 * Alle Pläne aller Suchdienste, in der Reihenfolge der Dienste und ihrer Dashboards. price = Dollar pro Request
 * (bei Answers ein Richtwert, dort zählt der echte Durchschnitt), limit = Standard-Bremse in Requests, credit = Guthaben pro Monat.
 * provider = der Dienst, zu dem der Plan gehört.
 */
function smPlans(): array
{
    $out = [];
    foreach (smProviders() as $pid => $d) {
        foreach ($d['plans'] as $id => $pl) $out[$id] = $pl + ['provider' => $pid, 'credit' => SM_PLAN_CREDIT, 'desc' => '', 'name' => $pl['plan'] ?? $id];
        // Dienst ohne eigene Pläne: die Suche selbst als ein Plan
        if (!isset($out[$pid])) $out[$pid] = ['plan' => $d['badge'] ?? $pid, 'name' => t('Suche'), 'price' => 0.0, 'limit' => (int)$d['limit'], 'credit' => 0.0, 'desc' => '', 'provider' => $pid];
    }
    return $out;
}

/** Nur die Pläne der freigeschalteten Dienste: nur die werden angezeigt (Suchdienste, Verbrauch, Warnungen) */
function smPlansShown(): array
{
    $on = smProvEnabled();
    return array_filter(smPlans(), function ($pl) use ($on) { return in_array($pl['provider'], $on, true); });
}

/** Ist der Plan die Suche eines Dienstes (sonst ein Zusatzdienst)? */
function smPlanIsSearch(string $id): bool
{
    return isset(smProviders()[$id]);
}

/** Zählername im Verbrauchsprotokoll */
function smPlanCol(string $id): string
{
    return smPlanIsSearch($id) ? $id : 'x_' . $id;
}

function smPlanKey(string $id): string
{
    return smPlanIsSearch($id) ? trim(smProvGet($id, 'key')) : smExKey($id);
}

function smPlanOn(string $id): bool
{
    if (!smPlanIsSearch($id) && !empty(smExtras()[$id]['default_off'])) return smExGet($id, 'on') === '1';
    return (smPlanIsSearch($id) ? smProvGet($id, 'on') : smExGet($id, 'on')) !== '0';
}

/** Monatsanfang (Y-m-d), ab dem gezählt wird. Die Suche folgt dem Reset-Datum, das der Dienst meldet (in der Regel der Monatserste). */
function smPlanFrom(string $id): string
{
    return smPlanIsSearch($id) ? smProvCycle($id)['from'] : date('Y-m-01');
}

/** Nächster Reset (Unix-Zeit) */
function smPlanReset(string $id): int
{
    return smPlanIsSearch($id) ? smProvCycle($id)['end'] : mktime(0, 0, 0, (int)date('n') + 1, 1, (int)date('Y'));
}

/** Requests im laufenden Monat */
function smPlanRequests(string $id): float
{
    return smPlanIsSearch($id) ? smUsageSum($id, smPlanFrom($id)) : smExUsed($id);
}

/** Bremse in Requests (0 = ohne Grenze) */
function smPlanLimit(string $id): int
{
    return smPlanIsSearch($id) ? (int)smProvGet($id, 'limit') : (int)smExLimit($id);
}

/** Dollar pro Request. Bei Answers der echte Durchschnitt dieses Monats (Brave meldet den Preis jeder Antwort mit). */
function smPlanPrice(string $id): float
{
    if ($id === 'answer') {
        $a = json_decode(smExGet('answer', 'usd'), true);
        if (is_array($a) && ($a['m'] ?? '') === date('Y-m') && (int)($a['n'] ?? 0) > 0) return max(0.001, (float)$a['c'] / (int)$a['n']);
    }
    return smPlans()[$id]['price'];
}

/** Echten Preis einer Antwort merken (für den Durchschnitt) */
function smPlanAddCost(string $id, float $usd): void
{
    $a = json_decode(smExGet($id, 'usd'), true);
    if (!is_array($a) || ($a['m'] ?? '') !== date('Y-m')) $a = ['m' => date('Y-m'), 'c' => 0.0, 'n' => 0];
    $a['c'] = round((float)$a['c'] + $usd, 5);
    $a['n'] = (int)$a['n'] + 1;
    smExSet($id, 'usd', json_encode($a));
}

/** Echte Dollar dieses Kalendermonats (aus smPlanAddCost) */
function smPlanRealUsd(string $id): float
{
    $a = json_decode(smExGet($id, 'usd'), true);
    return is_array($a) && ($a['m'] ?? '') === date('Y-m') ? (float)$a['c'] : 0.0;
}

/** Auf volle Cent abrunden, wie das Brave-Dashboard */
function smCents(float $v): float
{
    return floor($v * 100 + 1e-6) / 100;
}

/**
 * Alles für die Karte wie im Dashboard: Requests, Credits used/remaining, Prozent, Burn rate, Runway, Bremse, Reset.
 */
function smPlanStats(string $id): array
{
    $req = smPlanRequests($id);
    $pl = smPlans()[$id];
    // Dienste, die den Preis jeder Anfrage mitschicken (real): die echten Dollar dieses Monats, sonst Requests × Preis
    $usd = !empty($pl['real']) ? smPlanRealUsd($id) : $req * smPlanPrice($id);
    $credit = (float)($pl['credit'] ?? SM_PLAN_CREDIT);
    // Guthaben direkt vom Dienst (balance, z. B. DataForSEO): verfällt nicht, darum zählt der Stand dort
    $live = !empty($pl['balance']) && smPlanKey($id) !== '' ? ($pl['balance'])() : null;
    // Burn rate wie bei Brave: ab dem ersten Tag, an dem in diesem Monat wirklich gesucht wurde
    $first = smQ('SELECT MIN(day) FROM usage_log WHERE provider = ? AND user_id <> -1 AND day >= ?', [smPlanCol($id), smPlanFrom($id)])->fetchColumn();
    $start = strtotime($first ?: smPlanFrom($id));
    $days = max(1.0, (time() - $start) / 86400);
    $burn = $usd / $days;
    $remaining = max(0.0, $credit - $usd);
    $limit = smPlanLimit($id);
    return [
        'requests' => $req, 'limit' => $limit, 'left' => $limit > 0 ? max(0.0, $limit - $req) : INF, 'credit' => $credit,
        'used' => smCents($usd), 'remaining' => smCents($remaining), 'pct' => $credit > 0 ? (int)floor(min(1.0, $usd / $credit) * 100) : 0,
        'burn' => smCents($burn), 'runway' => $burn > 0 ? (int)floor(($live ? $live['balance'] : $remaining) / $burn) : null, 'reset' => smPlanReset($id),
        'stop' => $limit > 0 && $req >= $limit, 'live' => $live, 'exact' => $usd,
    ];
}

/** Requests laut Dashboard übernehmen: der Zähler steht danach genau auf $n */
function smPlanSetRequests(string $id, int $n): void
{
    if (smPlanIsSearch($id)) smProvSetUsed($id, (float)$n);
    else smExSetUsed($id, (float)$n, $n);
}

/** Gestört und pausiert? Liefert die Uhrzeit, bis wann, oder 0 */
function smPlanPausedUntil(string $id): int
{
    $t = smPlanIsSearch($id) ? (int)smProvStat($id)['pause_until'] : (int)smExGet($id, 'pause');
    return $t > time() ? $t : 0;
}

/**
 * Speichert die Pläne aus einem Formular (Verwaltung → Suchdienste oder → Verbrauch). Nur die der freigeschalteten Dienste.
 * pkey[id], preq[id], plimit[id], pon[id] (mit pshown[id]), pdel = id, cache[id]. Liefert einen Fehlertext oder ''.
 */
function smSavePlans(): string
{
    $err = '';
    $del = is_string($_POST['pdel'] ?? null) ? $_POST['pdel'] : '';
    foreach (smPlansShown() as $id => $pl) {
        $label = $pl['plan'];
        $search = smPlanIsSearch($id);
        if ($del === $id) {
            if ($search) smProvSet($id, 'key', ''); else smExSet($id, 'key', '');
            continue;
        }
        $key = trim((string)($_POST['pkey'][$id] ?? ''));
        if ($key !== '') {
            if (!preg_match('/^[\x21-\x7e]{8,300}$/', $key)) $err = t('%s: Der API-Key sieht nicht richtig aus.', $label);
            elseif (($e = $search ? smProvTest($id, $key) : smExTest($id, $key)) !== '') $err = t('%s: %s Der Key wurde nicht gespeichert.', $label, $e);
            elseif ($search) { smProvSet($id, 'key', $key); smProvUnpause($id); smProvOk($id, 0); }
            else { smExSet($id, 'key', $key); smExSet($id, 'pause', '0'); }
        }
        if (isset($_POST['plimit'][$id]) && is_string($_POST['plimit'][$id]) && trim($_POST['plimit'][$id]) !== '') {
            $l = smParseAmount($_POST['plimit'][$id]);
            if ($l === null) $err = t('%s: Das Limit muss eine Zahl sein.', $label);
            else {
                $l = (string)(int)max(0, min(10000000, round($l)));
                if ($search) smProvSet($id, 'limit', $l); else smExSet($id, 'limit', $l);
            }
        }
        if (!empty($_POST['pshown'][$id])) {
            $on = empty($_POST['pon'][$id]) ? '0' : '1';
            if ($search) smProvSet($id, 'on', $on); else smExSet($id, 'on', $on);
        }
        if (isset($_POST['preq'][$id]) && is_string($_POST['preq'][$id]) && trim($_POST['preq'][$id]) !== '') {
            $n = smParseAmount($_POST['preq'][$id]);
            if ($n === null) $err = t('%s: Die Requests laut Dashboard müssen eine Zahl sein.', $label);
            else smPlanSetRequests($id, (int)max(0, min(10000000, round($n))));
        }
        if ($search && isset($_POST['cache'][$id]) && is_string($_POST['cache'][$id])) {
            $max = (int)(smProviders()[$id]['cache_minutes'] ?? 168);
            smProvSet($id, 'cache', (string)max(0, min($max, (int)$_POST['cache'][$id])));
        }
    }
    return $err;
}

/** Warnhinweise für Administratoren: Pläne, bei denen es knapp wird oder die Bremse schon greift */
function smPlanWarnings(): array
{
    $pct = max(1, min(100, (int)smSetting('warn_pct'))) / 100;
    $w = [];
    foreach (smPlansShown() as $id => $pl) {
        if (smPlanKey($id) === '' || !smPlanOn($id)) continue;
        $s = smPlanStats($id);
        if ($s['limit'] <= 0) continue;
        if ($s['stop']) $w[] = t('%s: Bremse erreicht, neu ab %s.', $pl['plan'], smDate($s['reset']));
        elseif ($s['requests'] / $s['limit'] >= $pct) $w[] = t('%s: %d %% der Bremse verbraucht, noch %s Requests bis %s.', $pl['plan'], (int)round($s['requests'] / $s['limit'] * 100), smNumF($s['left']), smDate($s['reset']));
    }
    return $w;
}
