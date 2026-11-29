<?php defined('SM_VERSION') || exit;
/** Werkzeug „chmod-Rechner“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'chmod-Rechner',
    'desc'    => 'Dateirechte als Zahl und als rwx',
    'icon'    => '🛡️',
    'group'   => 'Für Entwickler',
    'order'   => 120,
    'kw'      => 'chmod rechte rwx 755 644 linux',
    'new'     => true,
    'access'  => 'public',
    'advice'  => 'Läuft ganz im Browser, der Server hat damit keine Arbeit. Kann öffentlich bleiben.',
    'app'     => true,
    'offline' => true,
    'uses'    => ['kit/dev'],
    'scripts' => ['chmod.js'],
];
