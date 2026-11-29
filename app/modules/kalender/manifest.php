<?php defined('SM_VERSION') || exit;
/** Werkzeug „Kalenderwoche und Jahreskalender“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Kalenderwoche und Jahreskalender',
    'desc'    => 'KW heute, KW suchen, Jahreskalender zum Drucken',
    'icon'    => '🗓️',
    'group'   => 'Zeit und Datum',
    'order'   => 50,
    'kw'      => 'kalenderwoche kw jahreskalender drucken',
    'access'  => 'public',
    'advice'  => 'Rechnet kurz auf dem Server, ohne fremde Dienste zu fragen. Öffentlich unbedenklich.',
    'instant' => 12,
    'card'    => ['scripts' => ['card.js']],
    'help'    => [
        ['Kalenderwoche mit Datumsspanne', ['kw', 'kw 12', 'kw 1 2027'], ['week', 'week 12', 'week 1 2027']],
        ['Datum und Uhrzeit', ['datum', 'uhrzeit', 'heute'], ['date', 'time', 'today']],
        ['Jahreskalender', ['jahreskalender 2027'], ['year calendar 2027']],
    ],
];
