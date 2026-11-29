<?php
/* Suchmaschine – Seite Werkzeuge: Übersicht und einzelne Werkzeuge. Die Werkzeuge selbst liegen in app/modules/ */
defined('SM_VERSION') || exit;

/**
 * Werkzeuge: Übersicht, ein einzelnes Werkzeug oder die Schnittstelle der Apps (?api=…).
 * Was ein Werkzeug ist und kann, steht in seinem Ordner app/modules/<id>/ (siehe app/lib/modules.php).
 */
function smPageTools(?array $me, bool $post): void
{
    if (isset($_GET['api']) && is_string($_GET['api'])) {
        if (!$post) { http_response_code(405); exit; }
        smToolsApi($me, $_GET['api']);
    }
    $tool = isset($_GET['tool']) && is_string($_GET['tool']) && smToolInfo($_GET['tool']) !== null ? $_GET['tool'] : '';
    // Ältere Adressen (?a=tools&qr=…, ?a=tools&new=…, ?a=tools&tool=losen) öffnen das passende Werkzeug
    if ($tool === '' && isset($_GET['qr']) && is_string($_GET['qr']) && smToolInfo('qr')) $tool = 'qr';
    if ($tool === '' && isset($_GET['new']) && smToolInfo('kurzlinks')) $tool = 'kurzlinks';
    if ($tool === '' && $post && in_array($_POST['do'] ?? '', ['short_add', 'short_del'], true) && smToolInfo('kurzlinks')) $tool = 'kurzlinks';
    if (isset($_GET['tool']) && $tool === '' && $_GET['tool'] === 'losen') smRedirect(smUrl(['a' => 'tools']));
    $info = $tool !== '' ? smToolInfo($tool) : null;
    $allowed = $info !== null && smToolAllowed($tool, $me);
    $legacy = $info !== null && $info['legacy'] !== null;
    // Haken des Moduls (tool.php): post = Formular ohne JavaScript, open = eigene Ausgabe vor der Seite, query = Felder → Anfrage,
    // error = Fehlertext statt Karte, boot = Daten für die App
    $hooks = $allowed ? smModuleLoad($tool, 'tool') : null;
    if (!is_array($hooks)) $hooks = [];
    if ($legacy && $allowed) $hooks += smLegacyHooks($tool);
    if ($post) {
        if ($allowed && $me && isset($hooks['post'])) $hooks['post']($me);
        smRedirect(smToolUrl($tool));
    }
    if (isset($hooks['open'])) $hooks['open']($me);
    $card = null;
    $err = '';
    if (isset($hooks['query'])) {
        // Werkzeuge mit Formular: aus den Feldern die Anfrage bauen und mit derselben Rechnung wie im Suchfeld beantworten
        $ia = isset($_GET['ia']) && is_string($_GET['ia']) ? mb_substr(trim($_GET['ia']), 0, 3000) : (string)$hooks['query'](smToolFields());
        $_GET['ia'] = $ia;
        if ($ia !== '') {
            $card = smInstant($ia, $me);
            if ($card === null) $err = t('Das hat nicht geklappt. Bitte die Eingaben prüfen.');
            elseif (isset($hooks['error'])) $err = (string)$hooks['error']($card);   // Karte lieber als Fehlermeldung zeigen?
        }
    }
    $scripts = [];
    $styles = ['tools.css'];
    if ($info && $allowed) {
        if ($legacy) {
            if (!empty($info['legacy']['app'])) {
                $scripts[] = 'cf/ui.js';
                foreach ($info['legacy']['app'] as $m) $scripts[] = $m . '.js';
                $scripts[] = 'cf/boot.js';
                if (smLang() === 'en') array_unshift($scripts, 'cf/en.js', 'kit/en.js', 'tools/en.js');
                $scripts = array_values(array_unique($scripts));
            }
            if (!empty($info['legacy']['wasm'])) $GLOBALS['sm_csp_wasm'] = true;
            if (!empty($info['legacy']['cam'])) $GLOBALS['sm_camera'] = true;
        } else {
            [$scripts, $styles] = smToolAssets($info);
            if ($info['wasm']) $GLOBALS['sm_csp_wasm'] = true;   // Scan-Engine (WebAssembly)
            if ($info['camera']) $GLOBALS['sm_camera'] = true;   // Kamera nur, wo ein Werkzeug sie braucht
        }
        [$cs, $cc] = smCardAssets($card);
        $scripts = array_values(array_unique(array_merge($scripts, $cs)));
        $styles = array_values(array_unique(array_merge($styles, $cc)));
    }
    $isApp = $info && ($legacy ? !empty($info['legacy']['app']) : $info['app']);
    $boot = null;
    if ($isApp && $allowed) {
        $boot = [
            'v' => SM_VERSION, 'lang' => smLang(), 'base' => smBase(), 'origin' => smOrigin(), 'tool' => $tool, 'tools' => array_keys(smTools()),
            'csrf' => $me['csrf'] ?? '', 'user' => $me ? ['name' => $me['name'], 'admin' => (bool)$me['is_admin']] : null,
            'login' => smUrl(['a' => 'login', 'next' => smSelf()]), 'search' => smBase() . '?q=',
            'settings' => ['resolve' => (bool)$me, 'shortener' => smSetting('shortener') === '1'],
        ];
        if (isset($hooks['boot'])) $boot['data'] = $hooks['boot']($me);
    }
    smRender('tools', ['me' => $me, 'prefs' => smPrefs($me), 'title' => ($info ? t($info['name']) . ' – ' : '') . t('Werkzeuge') . ' – ' . smSiteName(),
        'tool' => $tool, 'info' => $info, 'allowed' => $allowed, 'isApp' => $isApp, 'card' => $card, 'toolErr' => $err, 'scripts' => $scripts, 'styles' => $styles, 'cfBoot' => $boot,
        // nur für noch nicht umgezogene Werkzeuge
        'new' => isset($_GET['new']) && is_string($_GET['new']) && preg_match('/^[A-Za-z0-9_-]{3,40}$/', $_GET['new']) ? $_GET['new'] : '',
        'qr' => isset($_GET['qr']) && is_string($_GET['qr']) ? mb_substr($_GET['qr'], 0, SM_QR_MAX) : '']);
}

/** Haken der noch nicht umgezogenen Werkzeuge (nur während des Umbaus) */
function smLegacyHooks(string $tool): array
{
    $h = [];
    if ($tool === 'kurzlinks') $h['post'] = function (array $me): void {
        // Ohne JavaScript: Kurzlink anlegen oder löschen
        $do = (string)($_POST['do'] ?? '');
        if ($do === 'short_add') {
            if (smSetting('shortener') !== '1') {
                smFlash('error', t('Kurzlinks sind ausgeschaltet.'));
            } else {
                [$code, $err] = smShortCreate($me['id'], (string)($_POST['url'] ?? ''), ['strip' => !empty($_POST['strip']), 'code' => (string)($_POST['code'] ?? ''), 'title' => 1]);
                if ($err !== '') smFlash('error', $err); else smFlash('ok', t('Kurzlink: %s', smShortUrl($code)));
                if ($code !== '') smRedirect(smToolUrl('kurzlinks', ['new' => $code]));
            }
        } elseif ($do === 'short_del') {
            smShortDelete($me['id'], (string)($_POST['code'] ?? ''));
            smFlash('ok', t('Kurzlink gelöscht.'));
        }
    };
    // „Bilder groß“ ist eine eigene Seite (?a=pics), als Werkzeug nur der Einstieg: !bilder https://… im Suchfeld landet hier
    if ($tool === 'bilder') $h['open'] = function (?array $me): void { smPagePics($me, false); exit; };
    // Feiertage als Kalenderdatei
    if ($tool === 'feiertage') $h['open'] = function (?array $me): void { if (($_GET['ics'] ?? '') === '1') smServeHolidayIcs((int)($_GET['y'] ?? date('Y')), (string)($_GET['st'] ?? '')); };
    if ($tool === 'waehrung') $h['open'] = function (?array $me): void { if (($_GET['fx_refresh'] ?? '') === '1') smFxRates(true); };
    $info = smToolInfo($tool);
    if (empty($info['legacy']['app']) && $tool !== 'bilder' || in_array($tool, ['rechner', 'einheiten', 'waehrung', 'timer', 'countdown', 'ip'], true)) {
        $h['query'] = function (callable $g) use ($tool): string {
            if ($tool === 'wetter') $GLOBALS['sm_weather_more'] = true;
            return smLegacyToolQuery($tool);
        };
    }
    if ($tool === 'wetter') $h['error'] = function (array $card): string { return ($card['type'] ?? '') === 'weather' && ($card['error'] ?? '') !== '' && $card['error'] !== 'noplace' ? (string)$card['error'] : ''; };
    if ($tool === 'waehrung') $h['boot'] = function (?array $me): array { return smToolData('waehrung'); };
    if ($tool === 'ip') $h['boot'] = function (?array $me): array { return smToolIpData(); };
    return $h;
}

/** Daten für die Live-Werkzeuge im Browser (rechnen ohne Server) */
function smToolData(string $tool): array
{
    if ($tool === 'waehrung') {
        $fx = smFxRates();
        return ['rates' => $fx['rates'] + ['EUR' => 1.0], 'date' => $fx['date'] ?? '', 'fetched' => $fx['fetched'] ?? 0];
    }
    if ($tool === 'einheiten') {
        $u = [];
        foreach (smUnits() as $k => $row) $u[$k] = $row;
        return ['units' => $u];
    }
    return [];
}

/** Was der Server über den Besucher sieht (für „Was Seiten sehen“) */
function smToolIpData(): array
{
    $h = [];
    foreach (['HTTP_USER_AGENT' => 'User-Agent', 'HTTP_ACCEPT_LANGUAGE' => 'Accept-Language', 'HTTP_ACCEPT' => 'Accept', 'HTTP_ACCEPT_ENCODING' => 'Accept-Encoding',
              'HTTP_DNT' => 'DNT', 'HTTP_SEC_GPC' => 'Sec-GPC', 'HTTP_SEC_CH_UA' => 'Sec-CH-UA', 'HTTP_SEC_CH_UA_PLATFORM' => 'Sec-CH-UA-Platform', 'HTTP_SEC_CH_UA_MOBILE' => 'Sec-CH-UA-Mobile',
              'HTTP_VIA' => 'Via', 'HTTP_X_FORWARDED_FOR' => 'X-Forwarded-For'] as $k => $n) {
        if (isset($_SERVER[$k]) && is_string($_SERVER[$k]) && $_SERVER[$k] !== '') $h[] = [$n, mb_substr($_SERVER[$k], 0, 500)];
    }
    $ip = smClientIp();
    $host = $ip !== '' ? @gethostbyaddr($ip) : '';
    return ['ip' => $ip, 'v6' => strpos($ip, ':') !== false, 'host' => $host && $host !== $ip ? $host : '', 'headers' => $h, 'https' => smIsHttps(),
            'proto' => (string)($_SERVER['SERVER_PROTOCOL'] ?? ''), 'other' => smIpOtherSources(strpos($ip, ':') !== false)];
}

/** Anfrage im Format der Sofort-Antworten aus den Feldern eines Werkzeugs ('' = nichts zu tun) */
function smLegacyToolQuery(string $tool): string
{
    $g = function (string $k, string $def = ''): string { return isset($_GET[$k]) && is_string($_GET[$k]) ? trim(mb_substr($_GET[$k], 0, 3000)) : $def; };
    $num = function (string $k, string $def = '') use ($g): string { return preg_replace('/[^\d.,\-]/', '', $g($k, $def)); };
    // Datum aus <input type="date"> (2026-11-26) bleibt so, das versteht der Datumsrechner
    $date = function (string $k) use ($g): string { $v = $g($k); return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : ''; };
    switch ($tool) {
        case 'rechner':  return mb_substr($g('x'), 0, 300);
        case 'einheiten':
        case 'waehrung': return $num('n') !== '' && $g('from') !== '' && $g('to') !== '' ? $num('n') . ' ' . mb_strtolower($g('from')) . ' in ' . mb_strtolower($g('to')) : '';
        case 'timer':    return $g('watch') === '1' ? 'stoppuhr' : ($num('min') !== '' ? 'timer ' . $num('min') . ' min' : '');
        case 'countdown':
            if ($g('named') !== '' && preg_match('/^[a-z]+$/', $g('named'))) return 'countdown ' . $g('named');
            return $date('d') !== '' ? 'countdown ' . $date('d') : '';
        case 'datum':
            $d1 = $date('d1');
            if ($d1 === '') return '';
            if ($g('m') === 'age') return 'alter ' . $d1;
            if ($g('m') === 'weekday') return 'wochentag ' . $d1;
            if ($g('m') === 'work') return $date('d2') !== '' ? 'arbeitstage zwischen ' . $d1 . ' und ' . $date('d2') . ($g('st') !== '' && isset(smStates()[$g('st')]) ? ' ' . mb_strtolower(smStates()[$g('st')]) : '') : '';
            if ($g('m') === 'add') {
                $u = in_array($g('u'), ['tage', 'wochen', 'monate', 'jahre', 'arbeitstage'], true) ? $g('u') : 'tage';
                return $d1 . ' ' . ($g('sign') === '-' ? '-' : '+') . ' ' . (int)$g('k', '0') . ' ' . $u;
            }
            return $date('d2') !== '' ? 'tage zwischen ' . $d1 . ' und ' . $date('d2') : '';
        case 'feiertage':
            $st = smStates()[$g('st')] ?? '';
            if ($g('m') === 'bridge') return 'brückentage ' . max(1995, min(2100, (int)$g('y', date('Y')))) . ($st !== '' ? ' ' . mb_strtolower($st) : '');
            return 'feiertage ' . max(1995, min(2100, (int)$g('y', date('Y')))) . ($st !== '' ? ' ' . mb_strtolower($st) : '');
        case 'kalender':
            if ($g('now') === '1') return 'datum';
            if ($g('year') === '1') return 'jahreskalender ' . max(1970, min(2100, (int)$g('y', date('Y'))));
            return 'kw' . ((int)$g('w') > 0 ? ' ' . (int)$g('w') . ' ' . max(1970, min(2100, (int)$g('y', date('Y')))) : '');
        case 'zufall':
            if ($g('z') === 'coin') return 'münze';
            if ($g('z') === 'random') return 'zufallszahl ' . (int)$g('ra', '1') . '-' . (int)$g('rb', '100');
            if ($g('z') === 'lotto') return 'lotto';
            if ($g('z') === 'euro') return 'eurojackpot';
            if ($g('z') === 'card') return 'karte ziehen';
            if ($g('z') === 'yesno') return 'ja oder nein';
            return $g('z') === 'dice' ? 'würfel ' . max(1, min(20, (int)$g('dn', '1'))) . 'w' . max(2, min(1000, (int)$g('df', '6'))) : '';
        case 'wetter':   return $g('ort') !== '' ? 'wetter ' . mb_substr($g('ort'), 0, 60) : '';
        case 'ip':       return 'meine ip';
    }
    return '';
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
