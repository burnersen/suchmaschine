<?php defined('SM_VERSION') || exit;
/** Werkzeug „Countdown“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Countdown',
    'desc'    => 'Bis zu deinem Termin, mit Titel, Vollbild und Link',
    'icon'    => '⏳',
    'group'   => 'Zeit und Datum',
    'order'   => 20,
    'kw'      => 'countdown weihnachten silvester tage bis',
    'access'  => 'public',
    'advice'  => 'Läuft ganz im Browser, der Server hat damit keine Arbeit. Kann öffentlich bleiben.',
    'app'     => true,
    'offline' => true,
    'uses'    => ['kit/time'],
    'scripts' => ['countdown.js'],
    'instant' => 24,
    'card'    => ['scripts' => ['card.js']],
    'help'    => [
        ['Countdown', ['countdown weihnachten', 'countdown silvester', 'countdown 1.5.', 'tage bis ostern'], ['countdown christmas', 'countdown 2027-01-01', 'days until easter']],
    ],
];
