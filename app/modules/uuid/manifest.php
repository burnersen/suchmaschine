<?php defined('SM_VERSION') || exit;
/** Werkzeug „UUID und IDs“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'UUID und IDs',
    'desc'    => 'UUID v4 und v7, ULID, Nano-ID, viele auf einmal',
    'icon'    => '🆔',
    'group'   => 'Für Entwickler',
    'order'   => 50,
    'kw'      => 'uuid guid ulid nanoid id generator',
    'new'     => true,
    'access'  => 'public',
    'advice'  => 'Läuft ganz im Browser, der Server hat damit keine Arbeit. Kann öffentlich bleiben.',
    'app'     => true,
    'offline' => true,
    'uses'    => ['kit/dev'],
    'scripts' => ['uuid.js'],
];
