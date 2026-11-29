<?php defined('SM_VERSION') || exit;
/** Werkzeug „Countdown“: Haken für die Werkzeug-Seite (siehe app/modules/README.md) */
return [
    // Felder des Formulars → Anfrage wie im Suchfeld
    'query' => function (callable $g): string {
        if ($g('named') !== '' && preg_match('/^[a-z]+$/', $g('named'))) return 'countdown ' . $g('named');
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $g('d')) ? 'countdown ' . $g('d') : '';
    },
];
