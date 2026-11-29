<?php defined('SM_VERSION') || exit;
/** Werkzeug „Feiertage und Brückentage“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Feiertage und Brückentage',
    'desc'    => 'Nach Bundesland, als Kalenderdatei, mit Brückentage-Planer',
    'icon'    => '🎉',
    'group'   => 'Zeit und Datum',
    'order'   => 40,
    'kw'      => 'feiertage brückentage urlaub bundesland ics kalender',
    'access'  => 'public',
    'advice'  => 'Rechnet kurz auf dem Server, ohne fremde Dienste zu fragen. Öffentlich unbedenklich.',
    'instant' => 32,
    'help'    => [
        ['Feiertage', ['feiertage', 'feiertage 2027 bayern', 'feiertage nrw'], ['holidays', 'holidays 2027 bavaria']],
        ['Brückentage', ['brückentage 2027 nrw'], ['bridge days 2027']],
    ],
];
