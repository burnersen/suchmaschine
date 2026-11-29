<?php defined('SM_VERSION') || exit;
/** Werkzeug „Römische Zahlen“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Römische Zahlen',
    'desc'    => 'Hin und her, von I bis MMMCMXCIX',
    'icon'    => '🏛️',
    'group'   => 'Alltag und Zufall',
    'order'   => 40,
    'kw'      => 'römische zahlen roman numerals',
    'new'     => true,
    'access'  => 'public',
    'advice'  => 'Läuft ganz im Browser, der Server hat damit keine Arbeit. Kann öffentlich bleiben.',
    'app'     => true,
    'offline' => true,
    'uses'    => ['kit/calc'],
    'scripts' => ['roemisch.js'],
];
