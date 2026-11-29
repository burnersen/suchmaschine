<?php defined('SM_VERSION') || exit;
/** Sofort-Antwort: Rechnungen im Suchfeld („200 + 19%“, „sqrt 2“). Läuft als Letztes ('instant' => 90), nur wenn der Text wirklich wie eine Rechnung aussieht. */
return function (string $raw, string $l, ?array $me): ?array {
    return smCardCalc($raw);
};
