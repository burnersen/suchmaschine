<?php defined('SM_VERSION') || exit;
/* Werkzeug „Meine IP und was Seiten sehen“: Funktionen des Moduls */

/** Was der Server über den Besucher sieht (für „Was Seiten sehen“) */
function smIpData(): array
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
