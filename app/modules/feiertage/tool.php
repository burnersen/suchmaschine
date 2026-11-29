<?php defined('SM_VERSION') || exit;
/** Werkzeug „Feiertage und Brückentage“: Haken für die Werkzeug-Seite (siehe app/modules/README.md) */
return [
    // Knopf „Als Kalenderdatei (.ics)“
    'open' => function (?array $me): void {
        if (($_GET['ics'] ?? '') === '1') smServeHolidayIcs((int)($_GET['y'] ?? date('Y')), (string)($_GET['st'] ?? ''));
    },
    // Felder des Formulars → Anfrage wie im Suchfeld
    'query' => function (callable $g): string {
        $st = smStates()[$g('st')] ?? '';
        $y = max(1995, min(2100, (int)$g('y', date('Y'))));
        return ($g('m') === 'bridge' ? 'brückentage ' : 'feiertage ') . $y . ($st !== '' ? ' ' . mb_strtolower($st) : '');
    },
];
