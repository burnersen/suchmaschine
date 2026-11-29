<?php defined('SM_VERSION') || exit;
/** Werkzeug „JWT-Decoder“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'JWT-Decoder',
    'desc'    => 'Token aufschlüsseln, Ablauf und Inhalt anzeigen',
    'icon'    => '🎫',
    'group'   => 'Für Entwickler',
    'order'   => 40,
    'kw'      => 'jwt token json web token decode',
    'new'     => true,
    'bangs'   => ['jwt' => 'text'],
    'access'  => 'public',
    'advice'  => 'Läuft ganz im Browser, der Server hat damit keine Arbeit. Kann öffentlich bleiben.',
    'app'     => true,
    'offline' => true,
    'uses'    => ['kit/dev'],
    'scripts' => ['jwt.js'],
];
