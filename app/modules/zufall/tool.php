<?php defined('SM_VERSION') || exit;
/** Werkzeug „Würfel, Münze, Lotto“: Haken für die Werkzeug-Seite (siehe app/modules/README.md) */
return [
    // Knöpfe des Formulars → Anfrage wie im Suchfeld
    'query' => function (callable $g): string {
        if ($g('z') === 'coin') return 'münze';
        if ($g('z') === 'random') return 'zufallszahl ' . (int)$g('ra', '1') . '-' . (int)$g('rb', '100');
        if ($g('z') === 'lotto') return 'lotto';
        if ($g('z') === 'euro') return 'eurojackpot';
        if ($g('z') === 'card') return 'karte ziehen';
        if ($g('z') === 'yesno') return 'ja oder nein';
        return $g('z') === 'dice' ? 'würfel ' . max(1, min(20, (int)$g('dn', '1'))) . 'w' . max(2, min(1000, (int)$g('df', '6'))) : '';
    },
];
