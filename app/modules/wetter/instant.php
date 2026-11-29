<?php defined('SM_VERSION') || exit;
/** Sofort-Antwort: „wetter“, „wetter berlin“, „weather in paris“ im Suchfeld. $raw = Eingabe, $l = klein und ohne doppelte Leerzeichen */
return function (string $raw, string $l, ?array $me): ?array {
    if (!preg_match('/^(wetter|weather|wettervorhersage|wetterbericht|forecast|weather forecast)(?:\s+(?:in|für|fuer|for|bei))?(?:\s+(.{2,60}))?$/u', $l, $m)) return null;
    return smCardWeather(trim($m[2] ?? ''), $me);
};
