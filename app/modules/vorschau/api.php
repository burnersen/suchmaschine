<?php defined('SM_VERSION') || exit;
/**
 * Werkzeug „Link-Vorschau“: Aktionen der Schnittstelle (Aufruf aus vorschau.js mit CF.api('preview', { url })).
 * Anmeldung, Tempo und Antwortformat prüft der Kern (smToolsApi), hier steht nur die eigentliche Arbeit.
 */
return [
    'preview' => function (array $d, ?array $me): array {
        return smLinkPreview(smApiUrl($d));
    },
];
