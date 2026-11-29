<?php defined('SM_VERSION') || exit;
/** Werkzeug „Unix-Zeitstempel“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Unix-Zeitstempel',
    'desc'    => 'Zeitstempel und Datum hin und her, ISO 8601',
    'icon'    => '🕰️',
    'group'   => 'Für Entwickler',
    'order'   => 150,
    'kw'      => 'unix timestamp zeitstempel epoch iso 8601',
    'new'     => true,
    'bangs'   => ['ts' => '', 'unix' => ''],
    'access'  => 'public',
    'advice'  => 'Läuft ganz im Browser, der Server hat damit keine Arbeit. Kann öffentlich bleiben.',
    'app'     => true,
    'offline' => true,
    'uses'    => ['kit/dev'],
    'scripts' => ['zeitstempel.js'],
];
