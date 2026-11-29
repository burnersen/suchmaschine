<?php defined('SM_VERSION') || exit;
/**
 * Werkzeug „Währungen“: Aktionen der Schnittstelle. Aufruf aus waehrung.js mit CF.api('fxhist', { cur, days }).
 * Anmeldung, Tempo und Antwortformat prüft der Kern (smToolsApi), hier steht nur die eigentliche Arbeit.
 */
return [
    // Kursverlauf einer Währung gegen den Euro (EZB). Laut Manifest nur mit Konto, auch wenn das Werkzeug öffentlich ist.
    'fxhist' => function (array $d, ?array $me): array {
        return smFxHistory(strtoupper(smApiStr($d, 'cur', 3)), (int)smApiStr($d, 'days', 4));
    },
];
