<?php defined('SM_VERSION') || exit;
/** Werkzeug „Meine IP und was Seiten sehen“: Haken für die Werkzeug-Seite (siehe app/modules/README.md) */
return [
    // Ohne JavaScript: dieselbe Antwort wie „meine ip“ im Suchfeld
    'query' => function (callable $g): string { return 'meine ip'; },
    // Startdaten für die App (ip.js liest sie aus CF.boot.data)
    'boot' => function (?array $me): array { return smIpData(); },
];
