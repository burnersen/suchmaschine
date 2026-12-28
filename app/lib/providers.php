<?php
/* Suchmaschine – die Suchdienste (APIs), für alle gleich: welche es gibt und welche freigeschaltet sind,
   Key, Monatslimit, Zähler, Prognose, Zwischenspeicher und Zustand (ein gestörter Dienst pausiert kurz),
   dazu Kontingente pro Konto. Jeder Dienst ist eine Datei in app/providers/ (Anleitung dort in README.md).
   Kann der Dienst nicht, leitet die Suche zur Ausweich-Suchmaschine weiter (smFallback…). */
defined('SM_VERSION') || exit;

/** Wenn der Suchdienst nicht kann: kein Key, Limit erreicht, gestört oder für das Konto nicht erlaubt */
class SmSearchExhausted extends SmSearchError
{
}

/**
 * Alle bekannten Suchdienste: jede Datei app/providers/<id>.php mit einer Funktion smProvider_<id>().
 * Felder: siehe app/providers/README.md (name, badge, kinds, request, normalize, plans …).
 */
function smProviders(): array
{
    static $cache = [];
    $lang = smLang();
    if (isset($cache[$lang])) return $cache[$lang];
    $out = [];
    foreach (smProvIds() as $id) {
        $d = ('smProvider_' . $id)();
        if (!is_array($d) || empty($d['request']) || empty($d['normalize'])) continue;
        $out[$id] = $d + ['free' => 0, 'limit' => 0, 'cost' => 1, 'unit' => t('Suchen'), 'kinds' => ['web'], 'site' => '', 'key_hint' => '',
                          'plans' => [], 'extras' => [], 'legacy' => []];
    }
    return $cache[$lang] = $out;
}

/** Ids der Dateien in app/providers/ (Kleinbuchstaben, Ziffern, _), deren Funktion es gibt */
function smProvIds(): array
{
    $ids = [];
    foreach ((array)glob(SM_APP . '/providers/*.php') as $f) {
        $id = basename((string)$f, '.php');
        if (preg_match('/^[a-z][a-z0-9_]{1,30}$/', $id) && function_exists('smProvider_' . $id)) $ids[] = $id;
    }
    sort($ids);
    // Brave zuerst: war lange der einzige Dienst
    usort($ids, function ($a, $b) { return ($b === 'brave') <=> ($a === 'brave'); });
    return $ids;
}

/** Name eines Dienstes (oder die Id, wenn es ihn nicht mehr gibt) */
function smProvName(string $id, string $field = 'name'): string
{
    return (string)(smProviders()[$id][$field] ?? $id);
}

/* ---------- Freigeschaltet und gewählt ---------- */

/**
 * Vom Administrator freigeschaltete Dienste (Verwaltung → Suchdienste). Nur diese werden angezeigt, gezählt und genutzt.
 * Ohne Eintrag (alte Installationen): Brave. '-' = keiner.
 */
function smProvEnabled(): array
{
    $v = smSetting('prov_on');
    $ids = $v === '-' ? [] : array_filter(explode(',', $v));
    return array_values(array_intersect(array_keys(smProviders()), $ids));
}

function smProvSetEnabled(array $ids): void
{
    $ids = array_values(array_intersect(array_keys(smProviders()), $ids));
    smSetSetting('prov_on', $ids ? implode(',', $ids) : '-');
    if (!in_array(smSetting('prov_default'), $ids, true)) smSetSetting('prov_default', $ids[0] ?? '');
}

/** Standard-Dienst der Installation ('' = keiner, dann sucht jeder bei der Ausweich-Suchmaschine) */
function smProvDefault(): string
{
    $on = smProvEnabled();
    $d = smSetting('prov_default');
    return in_array($d, $on, true) ? $d : ($on[0] ?? '');
}

/** Dienste, zwischen denen ein Konto wählen darf: freigeschaltet und für das Konto erlaubt */
function smProvChoices(int $userId): array
{
    if ($userId <= 0) return [];
    $q = smQuotaOf($userId);
    return array_values(array_filter(smProvEnabled(), function ($id) use ($q) { return $q['allow'] === null || in_array($id, $q['allow'], true); }));
}

/** Der Dienst, bei dem dieses Konto sucht: eigene Wahl (wenn erlaubt), sonst der Standard */
function smProvFor(?array $me): string
{
    if (!$me) return '';
    $own = (string)($me['prefs']['provider'] ?? '');
    if ($own !== '' && in_array($own, smProvChoices((int)$me['id']), true)) return $own;
    return smProvDefault();
}

/** Was ein Dienst kann (Reiter): ohne Dienst alles, das übernimmt dann die Ausweich-Suchmaschine */
function smProvKinds(string $id): array
{
    return $id !== '' && isset(smProviders()[$id]) ? smProviders()[$id]['kinds'] : ['web', 'images', 'news', 'videos'];
}

/**
 * Kann der Dienst des Kontos diesen Reiter nicht (z. B. Perplexity: nur Web), sucht dafür ein anderer eingerichteter Dienst des Kontos
 * (z. B. Brave für Bilder). Gilt nur für diese Suche, gespeichert wird nichts. Liefert das Konto mit der Wahl oder unverändert.
 */
function smProvForKind(?array $me, string $kind): ?array
{
    $own = smProvFor($me);
    if ($own === '' || in_array($kind, smProvKinds($own), true)) return $me;
    foreach (smProvChoices((int)$me['id']) as $id) {
        if (!smProvActive($id) || !in_array($kind, smProvKinds($id), true)) continue;
        $me['prefs']['provider'] = $id;
        unset($me['prefs']['engine']);
        return $me;
    }
    return $me;
}

/**
 * Suchmaschinen, zwischen denen ein Dienst wählen kann (engines, z. B. DataForSEO: Google, Yahoo, Bing). Leer = keine Wahl.
 * Gilt für den Reiter Web, die anderen Reiter nimmt der Dienst selbst.
 */
function smProvEngines(string $id): array
{
    return (array)(smProviders()[$id]['engines'] ?? []);
}

/** Suchmaschine für dieses Konto: eigene Wahl, sonst der Standard in der Verwaltung, sonst die erste ('' = keine Wahl) */
function smProvEngineFor(?array $me, string $prov = ''): string
{
    $prov = $prov !== '' ? $prov : ($me ? smProvFor($me) : smProvDefault());
    $e = smProvEngines($prov);
    if (!$e) return '';
    $own = (string)($me['prefs']['engine'] ?? '');
    if (isset($e[$own])) return $own;
    $def = smProvGet($prov, 'engine');
    return isset($e[$def]) ? $def : (string)array_key_first($e);
}

/**
 * Was ein Konto beim Suchen umschalten darf (Filterleiste „Quelle“): jeder freigeschaltete und erlaubte Dienst,
 * Dienste mit mehreren Suchmaschinen einzeln. Wert für ?src= => Bezeichnung, z. B. brave => Brave, dataforseo.yahoo => Yahoo
 */
function smSrcChoices(?array $me): array
{
    $out = [];
    if (!$me) return $out;
    foreach (smProvChoices((int)$me['id']) as $id) {
        $e = smProvEngines($id);
        if (!$e) { $out[$id] = smProvName($id, 'badge'); continue; }
        foreach ($e as $k => $label) $out[$id . '.' . $k] = $label;
    }
    return $out;
}

/** Aktuelle Quelle eines Kontos als Wert für ?src= */
function smSrcOf(?array $me): string
{
    $id = $me ? smProvFor($me) : '';
    if ($id === '') return '';
    $e = smProvEngineFor($me, $id);
    return $e !== '' ? $id . '.' . $e : $id;
}

/** ?src= anwenden: nur für diese Suche (nicht gespeichert), nur was das Konto darf. Liefert das Konto mit der Wahl oder unverändert. */
function smSrcApply(?array $me, string $src): ?array
{
    if (!$me || $src === '' || !isset(smSrcChoices($me)[$src])) return $me;
    [$id, $eng] = array_pad(explode('.', $src, 2), 2, '');
    $me['prefs']['provider'] = $id;
    if ($eng !== '') $me['prefs']['engine'] = $eng; else unset($me['prefs']['engine']);
    return $me;
}

/* ---------- Einstellungen pro Dienst ---------- */

/**
 * Einstellung eines Dienstes. Manche Dienste nutzen aus Kompatibilität alte Namen (legacy, z. B. Brave: api_key).
 * Felder: key, start (Stichtag Y-m-d), limit, cost, cache (mit cache_minutes: Minuten, sonst Stunden), on
 */
function smProvGet(string $id, string $field): string
{
    $legacy = smProviders()[$id]['legacy'] ?? [];
    if (isset($legacy[$field])) return smSetting($legacy[$field]);
    $v = smSetting('p_' . $id . '_' . $field);
    if ($v !== '') return $v;
    $p = smProviders()[$id] ?? [];
    switch ($field) {
        case 'limit': return (string)($p['limit'] ?? 0);
        case 'cost':  return (string)($p['cost'] ?? 1);
        case 'cache': return '6';      // Stunden
        case 'on':    return '1';
    }
    return '';
}

function smProvSet(string $id, string $field, string $v): void
{
    $legacy = smProviders()[$id]['legacy'] ?? [];
    if (isset($legacy[$field])) { smSetSetting($legacy[$field], $v); return; }
    smSetSetting('p_' . $id . '_' . $field, $v);
}

/** Alle Einstellungsnamen der Dienste (für die Sicherung der Installation) */
function smProvSettingKeys(): array
{
    $k = [];
    foreach (smProviders() as $id => $d) {
        foreach (['key', 'start', 'limit', 'cost', 'cache', 'on', 'engine', 'wait'] as $f) {
            if (isset($d['legacy'][$f])) continue;
            $k[] = 'p_' . $id . '_' . $f;
        }
    }
    return $k;
}

/** Ist der Dienst freigeschaltet, hat einen Key und ist eingeschaltet? */
function smProvActive(string $id): bool
{
    return in_array($id, smProvEnabled(), true) && trim(smProvGet($id, 'key')) !== '' && smProvGet($id, 'on') !== '0';
}

/** Eingerichtete Dienste (mit Key und eingeschaltet), mit $activeOnly = false alle bekannten */
function smProvOrder(bool $activeOnly = true): array
{
    $all = array_keys(smProviders());
    return $activeOnly ? array_values(array_filter($all, 'smProvActive')) : $all;
}

/** Zwischenspeicher in Sekunden. Manche Dienste erlauben nur kurzes Speichern (cache_minutes, Brave: höchstens 60 Minuten). */
function smProvTtl(string $id): int
{
    if (isset(smProviders()[$id]['cache_minutes'])) return max(0, min((int)smProviders()[$id]['cache_minutes'], (int)smProvGet($id, 'cache'))) * 60;
    return max(0, min(168, (int)smProvGet($id, 'cache'))) * 3600;
}

/* ---------- Abrechnungszeitraum, Verbrauch, Prognose ---------- */

/* ---------- Stand direkt vom Dienst: Reset-Datum und Restguthaben ---------- */

/**
 * Was der Dienst selbst über sein Kontingent meldet (Brave in jeder Antwort):
 * end = nächster Reset (Unix-Zeit), left = Rest laut Dienst, base = eigener Zähler beim Abruf, from = Zeitraum beim Abruf, at = Abrufzeit.
 * Angaben, die über 40 Tage nicht bestätigt wurden, gelten nicht mehr.
 */
function smProvApi(string $id): array
{
    $a = json_decode(smSetting('p_' . $id . '_api'), true);
    if (!is_array($a) || (int)($a['at'] ?? 0) < time() - 40 * 86400) return [];
    return $a;
}

function smProvApiSave(string $id, array $a): void
{
    $a['at'] = time();
    smProvSet($id, 'api', json_encode($a));
}

/** Tag im Monat, an dem das Kontingent neu startet, und woher er kommt: api (vom Dienst gemeldet), manual (Stichtag), default (Monatserster) */
function smProvAnchor(string $id): array
{
    $a = smProvApi($id);
    if (!empty($a['end'])) return [(int)date('j', (int)$a['end']), 'api'];
    if (preg_match('/^\d{4}-\d{2}-(\d{2})$/', smProvGet($id, 'start'), $m)) return [max(1, min(31, (int)$m[1])), 'manual'];
    return [1, 'default'];
}

/** Rest laut Dienst, heruntergerechnet mit allem, was seit dem Abruf gezählt wurde, oder null (unbekannt) */
function smProvApiLeft(string $id): ?float
{
    $a = smProvApi($id);
    if (!isset($a['left']) || !is_numeric($a['left'])) return null;
    $c = smProvCycle($id);
    if (($a['from'] ?? '') !== $c['from']) return null;     // inzwischen neuer Zeitraum: alte Angabe passt nicht mehr
    return max(0.0, (float)$a['left'] - max(0.0, smUsageSum($id, $c['from']) - (float)($a['base'] ?? 0)));
}

/** Meldet der Dienst seinen Verbrauch selbst? Dann braucht es kein Feld „schon verbraucht“. */
function smProvApiKnowsUsage(string $id): bool
{
    return smProvApiLeft($id) !== null;
}

/**
 * Korrektur im laufenden Zeitraum: Credits, die schon verbraucht waren, bevor die Suchmaschine mitgezählt hat
 * (oder der Abgleich mit dem Dienst). Steht als eigene Zeile (Konto -1) am ersten Tag des Zeitraums und verfällt mit ihm.
 */
function smProvAdjust(string $id): float
{
    return (float)smQ("SELECT COALESCE(SUM(credits), 0) FROM usage_log WHERE provider = ? AND user_id = -1 AND day >= ?", [$id, smProvCycle($id)['from']])->fetchColumn();
}

/** Korrekturzeile setzen. Darf auch negativ sein, wenn das Dashboard weniger zeigt, als hier gezählt wurde. */
function smProvSetAdjust(string $id, float $credits): void
{
    $from = smProvCycle($id)['from'];
    smQ("DELETE FROM usage_log WHERE provider = ? AND user_id = -1 AND day >= ?", [$id, $from]);
    if (abs($credits) >= 0.0005) smQ("INSERT INTO usage_log (day, provider, kind, user_id, credits, req) VALUES (?, ?, 'adjust', -1, ?, 0)", [$from, $id, round($credits, 3)]);
}

/**
 * Zähler auf den Stand laut Dashboard setzen: Danach ist der Verbrauch im laufenden Zeitraum genau $used,
 * und alles, was ab jetzt gezählt wird, kommt dazu. Für Dienste, die ihren Verbrauch nicht selbst melden.
 */
function smProvSetUsed(string $id, float $used): void
{
    $now = smUsageSum($id, smProvCycle($id)['from']);
    smProvSetAdjust($id, smProvAdjust($id) + ($used - $now));
    smProvSet($id, 'usedset', (string)time());
}

/** Beginn (Y-m-d) des Zeitraums, der zu einem Reset-Zeitpunkt gehört (ein Monat davor, gleicher Tag) */
function smProvCycleFor(int $end): string
{
    $d = (int)date('j', $end);
    $y = (int)date('Y', $end);
    $mo = (int)date('n', $end) - 1;
    if ($mo < 1) { $mo = 12; $y--; }
    return date('Y-m-d', mktime(0, 0, 0, $mo, min($d, (int)date('t', mktime(0, 0, 0, $mo, 1, $y))), $y));
}

/**
 * Der laufende Abrechnungszeitraum. Der Stichtag legt den Tag im Monat fest, an dem das Kontingent neu startet
 * (ohne Stichtag: Monatserster). Tage, die es in einem Monat nicht gibt (31.), rücken auf den letzten Tag.
 */
function smProvCycle(string $id, ?int $now = null): array
{
    $now = $now ?? time();
    $anchor = smProvAnchor($id)[0];
    $at = function (int $y, int $mo) use ($anchor): int {
        return mktime(0, 0, 0, $mo, min($anchor, (int)date('t', mktime(0, 0, 0, $mo, 1, $y))), $y);
    };
    $y = (int)date('Y', $now);
    $mo = (int)date('n', $now);
    $start = $at($y, $mo);
    if ($start > $now) {
        if (--$mo < 1) { $mo = 12; $y--; }
        $start = $at($y, $mo);
    }
    $ny = $y;
    $nm = $mo + 1;
    if ($nm > 12) { $nm = 1; $ny++; }
    $end = $at($ny, $nm);
    return [
        'start' => $start, 'end' => $end, 'from' => date('Y-m-d', $start), 'to' => date('Y-m-d', $end),
        'days' => max(1, (int)round(($end - $start) / 86400)),
        'elapsed' => max(0.0, ($now - $start) / 86400), 'left' => max(0.0, ($end - $now) / 86400),
    ];
}

/** Verbrauch und Prognose eines Dienstes im laufenden Zeitraum */
function smProvForecast(string $id): array
{
    $c = smProvCycle($id);
    $used = smUsageSum($id, $c['from']);
    $limit = (int)smProvGet($id, 'limit');
    $today = smUsageSum($id, date('Y-m-d'));
    $avg = $used / max(1.0, $c['elapsed']);                 // Durchschnitt pro Tag (mindestens über einen Tag gerechnet)
    $projected = $used + $avg * $c['left'];
    $fits = $limit <= 0 || $projected <= $limit;
    $empty = null;
    if ($limit > 0 && !$fits && $avg > 0) $empty = time() + (int)(max(0, $limit - $used) / $avg * 86400);
    $left = $limit > 0 ? max(0.0, $limit - $used) : INF;
    $apiLeft = smProvApiLeft($id);
    if ($apiLeft !== null) $left = min($left, $apiLeft);
    return [
        'used' => $used, 'limit' => $limit, 'left' => $left, 'api_left' => $apiLeft, 'today' => $today,
        'avg' => $avg, 'projected' => $projected, 'fits' => $fits, 'empty_at' => $empty,
        'pct' => $limit > 0 ? min(1.0, $used / $limit) : 0.0, 'cycle' => $c,
        'per_day' => is_finite($left) && $c['left'] > 0 ? $left / max(1.0, ceil($c['left'])) : INF,
    ];
}

/* ---------- Kontingente pro Konto ---------- */

/** Kontingent eines Kontos: ['allow' => [Dienste] oder null = alle, 'lim' => [Dienst => Credits]]. Gäste suchen nie bei einem Suchdienst. */
function smQuotaOf(int $userId): array
{
    if ($userId <= 0) return ['allow' => [], 'lim' => []];
    return smCleanQuota(json_decode((string)smQ('SELECT quota FROM users WHERE id = ?', [$userId])->fetchColumn(), true));
}

function smCleanQuota($q): array
{
    $q = is_array($q) ? $q : [];
    $ids = array_keys(smProviders());
    $out = ['allow' => null, 'lim' => []];
    if (isset($q['allow']) && is_array($q['allow'])) $out['allow'] = array_values(array_intersect($ids, $q['allow']));
    foreach ((array)($q['lim'] ?? []) as $k => $v) {
        if (in_array($k, $ids, true) && is_numeric($v) && (int)$v >= 0) $out['lim'][$k] = (int)$v;
    }
    return $out;
}

function smQuotaSave(int $userId, array $q): void
{
    if ($userId > 0) smQ('UPDATE users SET quota = ? WHERE id = ?', [json_encode(smCleanQuota($q)), $userId]);
}

/** Darf das Konto diesen Dienst nutzen? Liefert '' oder den Grund (denied, quota). */
function smQuotaCheck(string $id, int $userId, float $cost = 0.0): string
{
    $q = smQuotaOf($userId);
    if ($q['allow'] !== null && !in_array($id, $q['allow'], true)) return 'denied';
    if (isset($q['lim'][$id])) {
        $used = smUsageSum($id, smProvCycle($id)['from'], $userId);
        if ($used + max($cost, 0.001) > $q['lim'][$id]) return 'quota';
    }
    return '';
}

/* ---------- Zustand: letzter Erfolg, letzter Fehler, Pause bei Störungen ---------- */

function smProvStat(string $id): array
{
    $r = smQ('SELECT * FROM pstat WHERE provider = ?', [$id])->fetch();
    return $r ?: ['provider' => $id, 'ok_at' => 0, 'err_at' => 0, 'err' => '', 'pause_until' => 0, 'ms_avg' => 0, 'ms_n' => 0, 'fails' => 0];
}

function smProvOk(string $id, int $ms): void
{
    smQ('INSERT INTO pstat (provider, ok_at, ms_avg, ms_n) VALUES (?, ?, ?, 1)
         ON CONFLICT(provider) DO UPDATE SET ok_at = excluded.ok_at, fails = 0, pause_until = 0,
         ms_avg = (ms_avg * MIN(ms_n, 49) + excluded.ms_avg) / (MIN(ms_n, 49) + 1), ms_n = ms_n + 1', [$id, time(), $ms]);
}

/** Fehler merken. Ab dem ersten Fehler pausiert der Dienst eine Weile, damit nicht jede Suche auf ihn wartet. */
function smProvFail(string $id, string $msg, int $pause): void
{
    smQ('INSERT INTO pstat (provider, err_at, err, pause_until, fails) VALUES (?, ?, ?, ?, 1)
         ON CONFLICT(provider) DO UPDATE SET err_at = excluded.err_at, err = excluded.err, pause_until = excluded.pause_until, fails = fails + 1',
        [$id, time(), mb_substr($msg, 0, 300), $pause > 0 ? time() + $pause : 0]);
}

function smProvUnpause(string $id): void
{
    smQ('UPDATE pstat SET pause_until = 0 WHERE provider = ?', [$id]);
}

/**
 * Kann dieser Dienst für dieses Konto und diesen Reiter jetzt suchen?
 * Liefert '' oder den Grund: kind, off, paused, limit, denied, quota
 */
function smProvBlock(string $id, string $kind, int $userId): string
{
    $p = smProviders()[$id] ?? null;
    if (!$p || !in_array($kind, $p['kinds'], true)) return 'kind';
    if (!smProvActive($id)) return 'off';
    if ((int)smProvStat($id)['pause_until'] > time()) return 'paused';
    $limit = (int)smProvGet($id, 'limit');
    $cost = (float)smProvGet($id, 'cost');
    if ($limit > 0 && smUsageSum($id, smProvCycle($id)['from']) + $cost > $limit) return 'limit';
    if (($al = smProvApiLeft($id)) !== null && $al < $cost) return 'limit';
    return smQuotaCheck($id, $userId, $cost);
}

/** Verständlicher Grund für die Oberfläche */
function smBlockText(string $id, string $why): string
{
    switch ($why) {
        case 'limit':  return t('Limit für diesen Zeitraum erreicht (neu ab %s)', smDate(smProvCycle($id)['end']));
        case 'quota':  return t('dein Kontingent ist aufgebraucht');
        case 'denied': return t('für dein Konto nicht freigegeben');
        case 'paused': return t('gestört, Pause bis %s Uhr', date('H:i', (int)smProvStat($id)['pause_until']));
        case 'off':    return t('nicht eingerichtet');
        case 'kind':   return t('kann diese Art der Suche nicht');
    }
    return $why;
}

/* ---------- Die eigentliche Suche ---------- */

/** Schlüssel für den Zwischenspeicher: alles, was die Anfrage an den Dienst beeinflusst (Filter danach gehören nicht dazu) */
function smSearchParams(string $kind, string $q, array $o): array
{
    return [
        'kind' => $kind, 'q' => $q, 'page' => $kind === 'images' ? 1 : max(1, min(10, (int)($o['page'] ?? 1))),
        'country' => (string)($o['country'] ?? 'ALL'), 'lang' => (string)($o['search_lang'] ?? 'en'),
        'safe' => (string)($o['safesearch'] ?? 'moderate'), 'fresh' => isset(smFreshness()[$o['freshness'] ?? '']) ? (string)($o['freshness'] ?? '') : '',
        'exact' => !empty($o['exact']), 'count' => !empty($o['endless']) ? 20 : max(5, min(20, (int)smSetting('per_page'))),
        'ui' => smLang(),
        // Eigener Zeitraum (Y-m-d), Wortgenau, ausdrücklich gewählte Sprache
        'from' => (string)($o['from'] ?? ''), 'to' => (string)($o['to'] ?? ''), 'verb' => !empty($o['verb']), 'lr' => (string)($o['lr'] ?? ''),
        // Suchmaschine beim Dienst (nur Dienste mit engines, z. B. DataForSEO: google, yahoo, bing), '' = keine Wahl
        'engine' => $kind === 'web' && is_string($o['engine'] ?? null) ? $o['engine'] : '',
    ];
}

/**
 * Sucht beim Dienst des Kontos (oder im Zwischenspeicher).
 * $o: provider (Id, sonst der Standard), country, search_lang, safesearch, page, freshness, exact, endless, from, to, verb, lr
 * Kann der Dienst gerade nicht (kein Key, Limit, Kontingent, Störung), kommt SmSearchExhausted: dann geht es zur Ausweich-Suchmaschine.
 */
function smSearch(string $kind, string $q, array $o, int $userId = 0): array
{
    $id = isset($o['provider']) && is_string($o['provider']) ? $o['provider'] : smProvDefault();
    if ($id === '') throw new SmSearchExhausted(smExhaustedText('off', ''));
    $params = smSearchParams($kind, $q, $o);
    // Reiter, bei denen der Dienst keinen Zeitraum kennt (no_fresh, z. B. YouTube über DataForSEO): einmal ohne fragen
    // und hier filtern. So kosten weitere Zeitstufen nichts und kommen sofort aus dem Zwischenspeicher.
    $want = $params;
    if (in_array($kind, (array)(smProviders()[$id]['no_fresh'] ?? []), true)) {
        $params['fresh'] = $params['from'] = $params['to'] = '';
    }
    $ck = $id . '|' . json_encode($params);
    if ($hit = smCacheGet($ck)) {
        $hit['cached'] = true;
        return smFreshCut(smProvLinks($id, $hit), $want, $params);
    }
    $why = smProvBlock($id, $kind, $userId);
    if ($why !== '') throw new SmSearchExhausted(smExhaustedText($why, $id));
    try {
        $out = smProvRun($id, $params, $userId);
    } catch (SmSearchError $e) {
        throw new SmSearchExhausted($e->getMessage());
    }
    $out['source'] = $id;
    $ttl = smProvTtl($id);
    // News und Treffer der letzten Stunde/24 Stunden veralten schnell
    if ($kind === 'news' || in_array($params['fresh'], ['ph', 'pd'], true)) $ttl = min($ttl, 1800);
    smCacheSet($ck, $out, $ttl);
    $out['cached'] = false;
    return smFreshCut(smProvLinks($id, $out), $want, $params);
}

/** Adressen beim Anzeigen nachbessern, falls der Dienst das will ('links', z. B. Google-Umleitungen bei DataForSEO). Gespeichert bleibt die Antwort, wie sie kam. */
function smProvLinks(string $id, array $res): array
{
    $fn = (string)(smProviders()[$id]['links'] ?? '');
    return $fn !== '' && function_exists($fn) ? $fn($res) : $res;
}

/**
 * ?a=go&p=<Dienst>&u=<Adresse>: Link, den der Dienst erst beim Klick auflöst ('go', z. B. Google-Umleitungen bei DataForSEO).
 * Mit &j=1 fragt das Skript im Hintergrund und bekommt {"url": Ziel oder ""}, sonst geht es per Umleitung weiter.
 */
function smServeGo(?array $me): void
{
    $id = (string)($_GET['p'] ?? '');
    $u = (string)($_GET['u'] ?? '');
    $bg = isset($_GET['j']);
    $fn = (string)(smProviders()[$id]['go'] ?? '');
    $to = $fn !== '' && function_exists($fn) && $u !== '' && smRateOk('go', 300, 60, $me) ? smLink($fn($u, $bg)) : '';
    header('Referrer-Policy: no-referrer');
    if ($bg) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(['url' => $to], JSON_UNESCAPED_SLASHES);
        exit;
    }
    smRedirect($to !== '' ? $to : smBase());
}

/** Zeitraum nachträglich anwenden, wenn der Dienst ihn nicht selbst kann (Treffer ohne Datum bleiben) */
function smFreshCut(array $res, array $want, array $asked): array
{
    if ($want['fresh'] === $asked['fresh'] && $want['from'] === $asked['from'] && $want['to'] === $asked['to']) return $res;
    $min = 0;
    $max = PHP_INT_MAX;
    if ($want['from'] !== '' || $want['to'] !== '') {
        if ($want['from'] !== '') $min = (int)strtotime($want['from']);
        if ($want['to'] !== '') $max = (int)strtotime($want['to'] . ' 23:59:59');
    } elseif ($want['fresh'] !== '') {
        $min = time() - (['ph' => 3600, 'pd' => 86400, 'pw' => 7 * 86400, 'pm' => 31 * 86400, 'py' => 366 * 86400][$want['fresh']] ?? 0);
    }
    $res['results'] = array_values(array_filter($res['results'] ?? [], function ($r) use ($min, $max) {
        $ts = (int)($r['ts'] ?? 0);
        return $ts <= 0 || ($ts >= $min && $ts <= $max);
    }));
    return $res;
}

/** Warum der Dienst gerade nicht sucht, als Satz */
function smExhaustedText(string $why, string $id = ''): string
{
    if ($why === 'off' || $id === '') return t('Es ist noch kein Suchdienst eingerichtet. Ein Administrator kann unter Verwaltung → Suchdienste einen API-Key hinterlegen.');
    return smProvName($id) . ': ' . smBlockText($id, $why) . '.';
}

/** Bucht Credits vorab, falls Limit und Kontingent es erlauben (gleichzeitige Suchen zählen sauber mit) */
function smProvReserve(string $id, string $kind, int $userId, float $cost): bool
{
    $db = smDb();
    $db->exec('BEGIN IMMEDIATE');
    try {
        $limit = (int)smProvGet($id, 'limit');
        $al = smProvApiLeft($id);
        if (($limit > 0 && smUsageSum($id, smProvCycle($id)['from']) + $cost > $limit) || ($al !== null && $al < $cost) || smQuotaCheck($id, $userId, $cost) !== '') {
            $db->exec('ROLLBACK');
            return false;
        }
        smUsageAdd($id, $kind, $userId, $cost);
        $db->exec('COMMIT');
        return true;
    } catch (Throwable $e) {
        $db->exec('ROLLBACK');
        throw $e;
    }
}

/** Eine Suche bei einem Dienst: buchen, fragen, Zustand merken, Treffer vereinheitlichen. Fehler kommen als SmSearchError. */
function smProvRun(string $id, array $params, int $userId): array
{
    $cost = (float)smProvGet($id, 'cost');
    if (!smProvReserve($id, $params['kind'], $userId, $cost)) throw new SmSearchError(smBlockText($id, smProvBlock($id, $params['kind'], $userId) ?: 'limit'));
    $r = smHttpMulti(['x' => smProvRequest($id, $params, trim(smProvGet($id, 'key')))], smProvTimeout($id))['x'];
    $out = smProvHandle($id, $r, $params, $userId, $cost);
    if (isset($out['error'])) throw new SmSearchError($out['error']);
    return $out;
}

/**
 * Anfrage ging raus, aber die Antwort kam nicht (ganz) an, z. B. weil es zu lange dauerte: Der Dienst kann sie trotzdem berechnen.
 * Solche Anfragen bleiben gezählt. Gutgeschrieben wird nur, was sicher nichts kostet (keine Verbindung oder eine Fehlermeldung vom Dienst).
 */
function smHttpUnsure(array $r): bool
{
    return $r['errno'] !== 0 && $r['sent'];
}

/** Antwort eines Dienstes auswerten: Fehler gutschreiben und merken, sonst Treffer vereinheitlichen */
function smProvHandle(string $id, array $r, array $params, int $userId, float $cost): array
{
    $data = json_decode((string)$r['body'], true);
    if ($r['status'] !== 200 || !is_array($data)) {
        if (!smHttpUnsure($r)) smUsageAdd($id, $params['kind'], $userId, -$cost, -1);
        [$msg, $pause] = smProvErrorText($id, $r, is_array($data) ? $data : null);
        smProvFail($id, $msg, $pause);
        error_log('Suchmaschine: ' . $id . ' HTTP ' . $r['status'] . ' ' . $r['error'] . ' ' . substr((string)$r['body'], 0, 300));
        return ['error' => $msg];
    }
    // Manche Dienste melden Fehler im JSON trotz HTTP 200 (z. B. DataForSEO: status_code der Aufgabe). Dann wie oben gutschreiben.
    try {
        $out = smProvNormalize($id, $params, $data);
    } catch (SmSearchError $e) {
        smUsageAdd($id, $params['kind'], $userId, -$cost, -1);
        smProvFail($id, $e->getMessage(), 0);
        return ['error' => $e->getMessage()];
    }
    smProvOk($id, $r['ms']);
    smProvHeaders($id, $r['headers']);
    return $out;
}

/* ---------- HTTP: Anfragen (auch mehrere gleichzeitig) ---------- */

/**
 * Offene Verbindungen zu den Suchdiensten für die nächste Suche behalten (ab PHP 8.5, sonst null und alles bleibt wie bisher).
 * Spart bei jeder weiteren Suche den Verbindungsaufbau (DNS, TCP, TLS). Geteilt wird nur die Verbindung, nie Keys oder Cookies.
 */
function smCurlShare(): ?object
{
    static $sh = false;
    if ($sh !== false) return $sh;
    $sh = null;
    if (function_exists('curl_share_init_persistent')) {
        try {
            $sh = curl_share_init_persistent([CURL_LOCK_DATA_DNS, CURL_LOCK_DATA_CONNECT, CURL_LOCK_DATA_SSL_SESSION]);
        } catch (Throwable $e) {
            // geht hier nicht: dann baut jede Suche ihre Verbindung neu auf
        }
    }
    return $sh;
}

/** Ein curl-Griff für eine Anfrage. Kopfzeilen zum Kontingent und zu den Kosten (z. B. X-RateLimit-…, X-Request-…) landen in $hdr. */
function smCurlNew(array $r, int $timeout, array &$hdr)
{
    $ch = curl_init($r['url']);
    $opt = [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_ENCODING => '', CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => $timeout,
        CURLOPT_HTTPHEADER => $r['headers'], CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
        CURLOPT_USERAGENT => 'Suchmaschine/' . SM_VERSION . ' (+https://github.com/' . SM_REPO . ')',
    ];
    if ($sh = smCurlShare()) $opt[CURLOPT_SHARE] = $sh;
    if (($r['method'] ?? 'GET') === 'POST') {
        $opt[CURLOPT_POST] = true;
        $opt[CURLOPT_POSTFIELDS] = $r['body'];
    }
    $hdr = [];
    $opt[CURLOPT_HEADERFUNCTION] = function ($c, $line) use (&$hdr) {
        $p = strpos($line, ':');
        if ($p !== false) {
            $k = strtolower(trim(substr($line, 0, $p)));
            if (strpos($k, 'x-ratelimit-') === 0 || strpos($k, 'x-request-') === 0 || $k === 'retry-after') $hdr[$k] = trim(substr($line, $p + 1));
        }
        return strlen($line);
    };
    curl_setopt_array($ch, $opt);
    return $ch;
}

/** Ergebnis eines fertigen curl-Griffs */
function smCurlResult($ch, float $t0, array $hdr): array
{
    return [
        'status' => (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE), 'body' => (string)curl_multi_getcontent($ch),
        'errno' => curl_errno($ch), 'error' => curl_error($ch), 'headers' => $hdr,
        'sent' => (float)curl_getinfo($ch, CURLINFO_PRETRANSFER_TIME) > 0,   // Verbindung stand, die Anfrage ging raus
        'ms' => (int)round((float)curl_getinfo($ch, CURLINFO_TOTAL_TIME) * 1000) ?: (int)round((microtime(true) - $t0) * 1000),
    ];
}

/** $reqs: id => ['url', 'method', 'headers', 'body']. Liefert id => ['status', 'body', 'errno', 'error', 'headers', 'sent', 'ms']. */
function smHttpMulti(array $reqs, int $timeout): array
{
    if (!$reqs) return [];
    $mh = curl_multi_init();
    $hs = [];
    $hdr = [];
    foreach ($reqs as $id => $r) {
        $hdr[$id] = [];
        $ch = smCurlNew($r, $timeout, $hdr[$id]);
        curl_multi_add_handle($mh, $ch);
        $hs[$id] = [$ch, microtime(true)];
    }
    do {
        $st = curl_multi_exec($mh, $running);
        if ($running) curl_multi_select($mh, 0.5);
    } while ($running && $st === CURLM_OK);
    while (curl_multi_info_read($mh)) {
        // Erst dadurch kennt curl_errno() den Fehler jeder Anfrage (z. B. zu lange gedauert), sonst steht dort immer 0
    }
    $out = [];
    foreach ($hs as $id => [$ch, $t0]) {
        $out[$id] = smCurlResult($ch, $t0, $hdr[$id]);
        curl_multi_remove_handle($mh, $ch);
        if (PHP_VERSION_ID < 80000) curl_close($ch);
    }
    curl_multi_close($mh);
    return $out;
}

/** Wie lange auf den Dienst gewartet wird (Sekunden). Manche brauchen live länger (timeout in der Beschreibung, DataForSEO: 40). */
function smProvTimeout(string $id): int
{
    $own = (int)smProvGet($id, 'wait');   // eigene Wartegrenze aus der Verwaltung (z. B. DataForSEO), 0 = Standard des Dienstes
    return max(2, min(60, $own > 0 ? $own : (int)(smProviders()[$id]['timeout'] ?? 15)));
}

/** Basisadresse eines Dienstes. Nur zum Testen per Umgebungsvariable umlenkbar (SM_API_BASE_<ID>). */
function smProvBase(string $id, string $default): string
{
    return getenv('SM_API_BASE_' . strtoupper($id)) ?: $default;
}

/** Baut die Anfrage für einen Dienst: ['url', 'method', 'headers', 'body'] */
function smProvRequest(string $id, array $p, string $key): array
{
    $d = smProviders()[$id] ?? null;
    if (!$d) throw new SmSearchError('unknown provider');
    return $d['request']($p, $key);
}

/** Kopfzeilen der Antwort auswerten (z. B. Kontingent und Reset-Datum), falls der Dienst das kann */
function smProvHeaders(string $id, array $h): void
{
    $f = smProviders()[$id]['headers'] ?? null;
    if ($f) $f($h);
}

/** Verständliche Fehlermeldung und Pause in Sekunden */
function smProvErrorText(string $id, array $r, ?array $data): array
{
    $name = smProviders()[$id]['name'];
    $st = $r['status'];
    // Kurze Pausen: Dienste sind meist schnell wieder da, und bis dahin übernimmt die Ausweich-Suchmaschine
    if ($st === 0) {
        // Zu langsam ist meist ein Ausreißer: nur kurz pausieren
        return $r['errno'] === CURLE_OPERATION_TIMEDOUT ? [t('%s hat zu lange gebraucht.', $name), 30] : [t('%s ist gerade nicht erreichbar.', $name), 120];
    }
    $detail = '';
    if ($data) {
        foreach ([$data['error']['detail'] ?? null, $data['error']['message'] ?? null, $data['detail']['error'] ?? null, $data['detail'] ?? null, $data['error'] ?? null, $data['message'] ?? null] as $c) {
            if (is_string($c) && $c !== '') { $detail = $c; break; }
        }
    }
    if ($st === 401 || $st === 403 || $st === 407) { $msg = t('%s nimmt den API-Key nicht an.', $name); $pause = 3600; }
    elseif ($st === 402 || $st === 432 || $st === 433) { $msg = t('Das Guthaben bei %s ist aufgebraucht.', $name); $pause = 3600; }
    elseif ($st === 429) { $msg = t('%s bremst gerade (zu viele Anfragen oder Kontingent erschöpft).', $name); $pause = 300; }
    elseif ($st >= 500) { $msg = t('%s hat gerade technische Probleme.', $name); $pause = 120; }
    elseif ($st === 400 || $st === 422) { $msg = t('%s hat die Anfrage abgelehnt.', $name); $pause = 0; }
    elseif ($st === 200) { $msg = t('%s hat unverständlich geantwortet.', $name); $pause = 120; }
    else { $msg = t('Unerwartete Antwort von %s (HTTP %d).', $name, $st); $pause = 600; }
    if ($detail !== '') $msg .= ' (' . mb_substr(smPlain($detail), 0, 160) . ')';
    return [$msg, $pause];
}

/** Prüft einen Key mit einer echten Suche (kostet eine Suche). Liefert Fehlertext oder ''. */
function smProvTest(string $id, string $key): string
{
    $p = smSearchParams('web', 'test', ['page' => 1]);
    $p['count'] = 5;
    $r = smHttpMulti(['x' => smProvRequest($id, $p, trim($key))], max(30, smProvTimeout($id)))['x'];   // beim Prüfen lieber etwas länger warten
    $data = json_decode($r['body'], true);
    $cost = (float)smProvGet($id, 'cost');
    if ($r['status'] !== 200 || !is_array($data)) {
        if (smHttpUnsure($r)) smUsageAdd($id, 'test', 0, $cost);
        return smProvErrorText($id, $r, is_array($data) ? $data : null)[0];
    }
    // Wie bei einer Suche auswerten: findet Fehler trotz HTTP 200 (z. B. DataForSEO: status_code der Aufgabe) und merkt sich den echten Preis
    try {
        $out = smProvNormalize($id, $p, $data);
    } catch (SmSearchError $e) {
        return $e->getMessage();
    }
    // Auch der Test kostet beim Dienst eine Suche: mitzählen
    smUsageAdd($id, 'test', 0, $cost);
    if (empty($out['results'])) return smProvErrorText($id, $r, null)[0];   // „test“ findet immer etwas, sonst war das keine Suche
    smProvHeaders($id, $r['headers']);   // der getestete Key wird gleich gespeichert
    return '';
}

/* ---------- Antworten vereinheitlichen ---------- */

/** Antwort ins einheitliche Format: ['results' => [...], 'more' => bool, …] (siehe app/providers/README.md) */
function smProvNormalize(string $id, array $p, array $d): array
{
    return smProviders()[$id]['normalize']($p, $d);
}
