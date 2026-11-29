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
];
