<?php defined('SM_VERSION') || exit;
/** Sofort-Antwort: „meine ip“, „my ip“ im Suchfeld. $raw = Eingabe, $l = klein und ohne doppelte Leerzeichen */
return function (string $raw, string $l, ?array $me): ?array {
    if (!preg_match('/^(meine ip|meine ip-?adresse|was ist meine ip(-?adresse)?|my ip|my ip address|what is my ip( address)?|ip|ip-?adresse)$/u', $l)) return null;
    $ip = smClientIp();
    return ['type' => 'ip', 'ip' => $ip, 'v6' => strpos($ip, ':') !== false];
};
