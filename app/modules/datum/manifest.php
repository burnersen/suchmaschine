<?php defined('SM_VERSION') || exit;
/** Werkzeug „Datumsrechner und Alter“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Datumsrechner und Alter',
    'desc'    => 'Tage, Arbeitstage, plus und minus, Wochentag',
    'icon'    => '📅',
    'group'   => 'Zeit und Datum',
    'order'   => 30,
    'kw'      => 'datum tage zwischen arbeitstage alter wochentag',
    'access'  => 'public',
    'advice'  => 'Rechnet kurz auf dem Server, ohne fremde Dienste zu fragen. Öffentlich unbedenklich.',
    'scripts' => ['form.js'],
    'instant' => 30,
    'help'    => [
        ['Datumsrechner und Alter', ['tage zwischen 1.1.2026 und 24.12.2026', 'heute + 6 wochen', 'alter 12.05.1940'], ['days between 2026-01-01 and 2026-12-24', 'today + 30 days', 'age 1940-05-12']],
        ['Arbeitstage mit Feiertagen, Wochentag', ['arbeitstage zwischen 1.12.2026 und 31.12.2026 bayern', 'heute + 10 arbeitstage', 'wochentag 24.12.2027'], ['workdays between 2026-12-01 and 2026-12-31', 'today + 10 workdays', 'weekday 2027-12-24']],
    ],
];
