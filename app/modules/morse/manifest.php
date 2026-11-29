<?php defined('SM_VERSION') || exit;
/** Werkzeug „Morsecode“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Morsecode',
    'desc'    => 'Text in Morse und zurück, mit Ton und Licht',
    'icon'    => '📡',
    'group'   => 'Alltag und Zufall',
    'order'   => 50,
    'kw'      => 'morse morsecode sos',
    'new'     => true,
    'access'  => 'public',
    'advice'  => 'Läuft ganz im Browser, der Server hat damit keine Arbeit. Kann öffentlich bleiben.',
    'app'     => true,
    'offline' => true,
    'uses'    => ['kit/calc'],
    'scripts' => ['morse.js'],
];
