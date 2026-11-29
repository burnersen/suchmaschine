<?php defined('SM_VERSION') || exit;
/**
 * Werkzeug „DNS-Abfrage“: Aktionen der Schnittstelle. Aufruf aus dns.js mit CF.api('dns', { name }).
 * Anmeldung, Tempo und Antwortformat prüft der Kern (smToolsApi), hier steht nur die eigentliche Arbeit.
 */
return [
    'dns' => function (array $d, ?array $me): array {
        return smDnsLookup(smApiStr($d, 'name', 300));
    },
];
