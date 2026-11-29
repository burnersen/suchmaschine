<?php defined('SM_VERSION') || exit;
/* Werkzeug „Header und Weiterleitungen“: Funktionen des Moduls */

/** Stationen für die Oberfläche: Kopfzeilen als Liste, Fehler als Text */
function smApiHops(array $hops): array
{
    return array_map(function ($h) {
        return ['url' => $h['url'], 'status' => $h['status'], 'ms' => $h['ms'] ?? 0, 'ip' => $h['ip'] ?? '', 'http' => $h['http'] ?? '', 'type' => $h['type'] ?? '',
                'headers' => $h['headers'] ?? [], 'error' => isset($h['note']) ? smNetErrText((string)$h['note']) : '', 'next' => $h['next'] ?? ''];
    }, $hops);
}

/** Sicherheits-Kopfzeilen bewerten: [[Name, gut|mittel|fehlt, Hinweis], …] */
function smSecurityHeaders(array $headers, string $url): array
{
    $hv = function ($n) use ($headers) { return smNetHeader($headers, $n); };
    $https = stripos($url, 'https://') === 0;
    $out = [];
    $hsts = $hv('strict-transport-security');
    $age = preg_match('/max-age\s*=\s*(\d+)/i', $hsts, $m) ? (int)$m[1] : 0;
    $out[] = ['Strict-Transport-Security', !$https ? 'bad' : ($hsts === '' ? 'bad' : ($age >= 15552000 ? 'ok' : 'mid')), $hsts !== '' ? $hsts : t('Fehlt: Browser könnten auch unverschlüsselt verbinden.')];
    $csp = $hv('content-security-policy');
    $out[] = ['Content-Security-Policy', $csp === '' ? 'bad' : (preg_match("/'unsafe-inline'|'unsafe-eval'|\\*/", $csp) ? 'mid' : 'ok'), $csp !== '' ? $csp : t('Fehlt: schützt gegen eingeschleuste Skripte (XSS).')];
    $xcto = $hv('x-content-type-options');
    $out[] = ['X-Content-Type-Options', strtolower($xcto) === 'nosniff' ? 'ok' : 'bad', $xcto !== '' ? $xcto : t('Fehlt: sollte „nosniff“ sein.')];
    $xfo = $hv('x-frame-options');
    $fa = stripos($csp, 'frame-ancestors') !== false;
    $out[] = ['X-Frame-Options', $xfo !== '' || $fa ? 'ok' : 'bad', $xfo !== '' ? $xfo : ($fa ? t('über CSP frame-ancestors geregelt') : t('Fehlt: Seite kann in fremde Rahmen eingebettet werden (Clickjacking).'))];
    $rp = $hv('referrer-policy');
    $out[] = ['Referrer-Policy', $rp === '' ? 'mid' : (preg_match('/no-referrer|same-origin|strict-origin/i', $rp) ? 'ok' : 'mid'), $rp !== '' ? $rp : t('Fehlt: der Browser nimmt dann meist strict-origin-when-cross-origin.')];
    $pp = $hv('permissions-policy');
    $out[] = ['Permissions-Policy', $pp !== '' ? 'ok' : 'mid', $pp !== '' ? $pp : t('Fehlt: regelt Kamera, Mikrofon, Standort und Co.')];
    $coop = $hv('cross-origin-opener-policy');
    $out[] = ['Cross-Origin-Opener-Policy', $coop !== '' ? 'ok' : 'mid', $coop !== '' ? $coop : t('Fehlt (optional).')];
    foreach (['server', 'x-powered-by', 'x-aspnet-version'] as $leak) {
        $v = $hv($leak);
        if ($v !== '' && preg_match('/\d/', $v)) $out[] = [ucwords($leak, '-'), 'mid', t('Verrät Software und Version: %s', $v)];
    }
    return $out;
}
