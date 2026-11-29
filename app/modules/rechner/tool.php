<?php defined('SM_VERSION') || exit;
/** Werkzeug „Rechner“: Haken für die Werkzeug-Seite (siehe app/modules/README.md) */
return [
    // Ohne JavaScript: Feld x → Anfrage wie im Suchfeld
    'query' => function (callable $g): string { return mb_substr($g('x'), 0, 300); },
];
