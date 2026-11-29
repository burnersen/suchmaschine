<?php defined('SM_VERSION') || exit;
/** Werkzeug „Kalenderwoche und Jahreskalender“: Haken für die Werkzeug-Seite (siehe app/modules/README.md) */
return [
    // Felder des Formulars → Anfrage wie im Suchfeld
    'query' => function (callable $g): string {
        if ($g('now') === '1') return 'datum';
        if ($g('year') === '1') return 'jahreskalender ' . max(1970, min(2100, (int)$g('y', date('Y'))));
        return 'kw' . ((int)$g('w') > 0 ? ' ' . (int)$g('w') . ' ' . max(1970, min(2100, (int)$g('y', date('Y')))) : '');
    },
];
