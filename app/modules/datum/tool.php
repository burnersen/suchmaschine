<?php defined('SM_VERSION') || exit;
/** Werkzeug „Datumsrechner und Alter“: Haken für die Werkzeug-Seite (siehe app/modules/README.md) */
return [
    // Felder des Formulars → Anfrage wie im Suchfeld. Ein Datum aus <input type="date"> (2026-11-26) versteht der Datumsrechner direkt.
    'query' => function (callable $g): string {
        $date = function (string $k) use ($g): string { return preg_match('/^\d{4}-\d{2}-\d{2}$/', $g($k)) ? $g($k) : ''; };
        $d1 = $date('d1');
        if ($d1 === '') return '';
        if ($g('m') === 'age') return 'alter ' . $d1;
        if ($g('m') === 'weekday') return 'wochentag ' . $d1;
        if ($g('m') === 'work') return $date('d2') !== '' ? 'arbeitstage zwischen ' . $d1 . ' und ' . $date('d2') . ($g('st') !== '' && isset(smStates()[$g('st')]) ? ' ' . mb_strtolower(smStates()[$g('st')]) : '') : '';
        if ($g('m') === 'add') {
            $u = in_array($g('u'), ['tage', 'wochen', 'monate', 'jahre', 'arbeitstage'], true) ? $g('u') : 'tage';
            return $d1 . ' ' . ($g('sign') === '-' ? '-' : '+') . ' ' . (int)$g('k', '0') . ' ' . $u;
        }
        return $date('d2') !== '' ? 'tage zwischen ' . $d1 . ' und ' . $date('d2') : '';
    },
];
