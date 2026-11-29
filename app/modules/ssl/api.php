<?php defined('SM_VERSION') || exit;
/**
 * Werkzeug „SSL-Zertifikat“: Aktionen der Schnittstelle (Aufruf aus ssl.js mit CF.api('ssl', { host, port })).
 * Anmeldung, Tempo und Antwortformat prüft der Kern (smToolsApi), hier steht nur die eigentliche Arbeit.
 */
return [
    'ssl' => function (array $d, ?array $me): array {
        return smSslCheck(smApiStr($d, 'host', 300), (int)smApiStr($d, 'port', 6));
    },
];
