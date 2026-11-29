<?php
/* Suchmaschine – gemeinsame Aktionen der Werkzeug-Apps (POST …/?a=tools&api=<aktion>). Den Ablauf und alle Prüfungen
   (Anmeldung, Tempo, Antwortformat) macht smToolsApi() in app/lib/modules.php. */
defined('SM_VERSION') || exit;

/**
 * Aktionen, die mehrere Werkzeuge brauchen (alle nur mit Konto): Aktion => ['run' => function (array $d, array $me): array, 'rate' => [Anzahl, Sekunden]].
 * Aktionen eines einzelnen Werkzeugs stehen in dessen Ordner: app/modules/<id>/api.php
 */
function smCoreApi(): array
{
    return [
        // Weiterleitungskette einer Adresse (Link-Röntgen im Scanner, Kurzlinks)
        'resolve' => ['rate' => [60, 300], 'run' => function (array $d, ?array $me): array {
            $c = smNetChain(smApiUrl($d), ['method' => 'HEAD', 'limit' => 65536, 'timeout' => 6, 'max' => 10, 'meta' => true]);
            $hops = array_map(function ($h) { return ['url' => $h['url'], 'status' => $h['status'], 'note' => $h['note'] ?? '', 'next' => $h['next'] ?? '']; }, $c['hops']);
            return ['hops' => $hops, 'final' => $c['final']];
        }],
        // Viele Adressen auf einmal prüfen (Link-Checker, Lesezeichen aufräumen)
        'check' => ['rate' => [40, 300], 'run' => function (array $d, ?array $me): array {
            $list = [];
            foreach ((array)($d['urls'] ?? []) as $u) {
                if (!is_string($u)) continue;
                $n = smNetUrl($u);
                if ($n !== '') $list[] = $n;
                if (count($list) >= 50) break;
            }
            if (!$list) throw new SmFail(t('Keine gültigen Adressen gefunden.'));
            $res = smNetCheckMany($list, 8);
            foreach ($res as &$r) $r['errText'] = $r['error'] !== '' ? smNetErrText($r['error']) : '';
            unset($r);
            return ['results' => $res];
        }],
    ];
}

/** Aktionen der noch nicht umgezogenen Werkzeuge (nur während des Umbaus) */
function smLegacyApi(?array $me, string $action): void
{
    $send = function (array $d): void { echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE); exit; };
    $fail = function (string $m) use ($send): void { $send(['ok' => false, 'message' => $m]); };
    if (!$me) $fail(t('Bitte zuerst anmelden.'));
    $d = json_decode((string)($_POST['data'] ?? '{}'), true);
    if (!is_array($d)) $d = [];
    $s = function (string $k, int $max = 2000) use ($d): string { return isset($d[$k]) && (is_string($d[$k]) || is_numeric($d[$k])) ? mb_substr(trim((string)$d[$k]), 0, $max) : ''; };
    @set_time_limit(60);
    try {
        switch ($action) {
            case 'htpasswd':
                $user = $s('user', 100);
                $pass = isset($d['pass']) && is_string($d['pass']) ? $d['pass'] : '';
                if ($user === '' || strpos($user, ':') !== false || preg_match('/\s/', $user)) $fail(t('Der Benutzername darf keine Leerzeichen und keinen Doppelpunkt enthalten.'));
                if ($pass === '' || strlen($pass) > 72) $fail(t('Bitte ein Passwort mit 1 bis 72 Zeichen eingeben.'));
                $line = $s('algo') === 'sha' ? $user . ':{SHA}' . base64_encode(sha1($pass, true)) : $user . ':' . password_hash($pass, PASSWORD_BCRYPT, ['cost' => 10]);
                $send(['ok' => true, 'line' => $line]);
            case 'fxhist':
                $send(['ok' => true] + smFxHistory(strtoupper($s('cur', 3)), (int)$s('days', 4)));

            /* ---------- Kurzlinks ---------- */
            case 'short_list':
                $send(['ok' => true, 'links' => smShortList($me['id']), 'on' => smSetting('shortener') === '1']);
            case 'short_create':
            case 'short_update':
                if (smSetting('shortener') !== '1') $fail(t('Kurzlinks sind ausgeschaltet.'));
                $o = [];
                foreach (['url', 'code', 'note', 'pass'] as $k) if (array_key_exists($k, $d)) $o[$k] = is_string($d[$k]) ? $d[$k] : '';
                foreach (['max_hits', 'active', 'strip', 'title'] as $k) if (array_key_exists($k, $d)) $o[$k] = (int)$d[$k];
                if (array_key_exists('expires', $d)) {
                    $e = is_string($d['expires']) ? trim($d['expires']) : '';
                    $o['expires'] = $e === '' ? 0 : (preg_match('/^\d{4}-\d{2}-\d{2}(T\d{2}:\d{2})?$/', $e) ? (int)strtotime(str_replace('T', ' ', $e) . (strlen($e) === 10 ? ' 23:59:59' : '')) : 0);
                }
                if ($action === 'short_create') {
                    [$code, $err] = smShortCreate($me['id'], (string)($o['url'] ?? ''), $o + ['title' => 1]);
                    if ($err !== '') $fail($err);
                } else {
                    $code = $s('old', 40);
                    $err = smShortUpdate($me['id'], $code, $o);
                    if ($err !== '') $fail($err);
                    if (!empty($o['code'])) $code = (string)$o['code'];
                }
                $row = smQ('SELECT * FROM shortlinks WHERE code = ? AND user_id = ?', [$code, $me['id']])->fetch();
                $send(['ok' => true, 'link' => $row ? smShortPublic($row) : null]);
            case 'short_delete':
                smShortDelete($me['id'], $s('code', 40));
                $send(['ok' => true]);
            case 'short_stats':
                $send(['ok' => true, 'days' => smShortStats($me['id'], $s('code', 40), (int)$s('days', 4) ?: 30)]);
            case 'short_check':
                $r = smShortCheck($me['id']);
                $send(['ok' => true] + $r + ['links' => smShortList($me['id'])]);

            /* ---------- Text-Schnipsel ---------- */
            case 'note_create':
                if (smSetting('shortener') !== '1') $fail(t('Kurzlinks und Text-Schnipsel sind ausgeschaltet.'));
                [$id, $err] = smNoteCreate($me['id'], is_string($d['data'] ?? null) ? $d['data'] : '', (int)($d['hours'] ?? 24), (int)($d['views'] ?? 1), !empty($d['pass']), $s('label', 80), $s('auth', 64));
                if ($err !== '') $fail($err);
                $send(['ok' => true, 'id' => $id, 'url' => smOrigin() . '?n=' . $id]);
            case 'note_list':
                $send(['ok' => true, 'notes' => smNoteList($me['id']), 'base' => smOrigin() . '?n=']);
            case 'note_delete':
                smNoteDelete($me['id'], $s('id', 40));
                $send(['ok' => true]);
        }
    } catch (Throwable $e) {
        $fail(t('Das hat nicht geklappt: %s', $e->getMessage()));
    }
}

/* ---------- DNS ---------- */

/* ---------- WHOIS über RDAP (mit klassischem WHOIS als Ersatz) ---------- */

/* ---------- SSL-Zertifikat ---------- */

/* ---------- Kursverlauf der EZB ---------- */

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
