<?php defined('SM_VERSION') || exit;
/** Werkzeug „Weltzeituhr“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Weltzeituhr',
    'desc'    => 'Uhrzeit in anderen Städten, Termin-Planer über Zeitzonen',
    'icon'    => '🌍',
    'group'   => 'Zeit und Datum',
    'order'   => 60,
    'kw'      => 'weltzeit zeitzone uhrzeit new york tokio meeting',
    'new'     => true,
    'bangs'   => ['tz' => '', 'zeitzone' => ''],
    'access'  => 'public',
    'advice'  => 'Läuft ganz im Browser, der Server hat damit keine Arbeit. Kann öffentlich bleiben.',
    'app'     => true,
    'offline' => true,
    'uses'    => ['kit/time'],
    'scripts' => ['weltzeit.js'],
];
