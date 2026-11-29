<?php defined('SM_VERSION') || exit;
/** Werkzeug „Einheiten“: Haken für die Werkzeug-Seite (siehe app/modules/README.md) */
return [
    // Ohne JavaScript: Wert, von, in → Anfrage wie im Suchfeld
    'query' => function (callable $g): string {
        $n = preg_replace('/[^\d.,\-]/', '', $g('n'));
        return $n !== '' && $g('from') !== '' && $g('to') !== '' ? $n . ' ' . mb_strtolower($g('from')) . ' in ' . mb_strtolower($g('to')) : '';
    },
];
