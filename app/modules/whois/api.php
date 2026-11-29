<?php defined('SM_VERSION') || exit;
/**
 * Werkzeug „WHOIS“: Aktionen der Schnittstelle (Aufruf aus whois.js mit CF.api('whois', { q })).
 * Anmeldung, Tempo und Antwortformat prüft der Kern (smToolsApi), hier steht nur die eigentliche Arbeit.
 */
return [
    'whois' => function (array $d, ?array $me): array {
        return smWhois(smApiStr($d, 'q', 300));
    },
];
