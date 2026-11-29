<?php defined('SM_VERSION') || exit;
/** Werkzeug „Timer und Stoppuhr“: Haken für die Werkzeug-Seite (siehe app/modules/README.md) */
return [
    // Felder des Formulars → Anfrage wie im Suchfeld
    'query' => function (callable $g): string {
        $min = preg_replace('/[^\d.,\-]/', '', $g('min'));
        return $g('watch') === '1' ? 'stoppuhr' : ($min !== '' ? 'timer ' . $min . ' min' : '');
    },
];
