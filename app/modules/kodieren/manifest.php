<?php defined('SM_VERSION') || exit;
/** Werkzeug „Kodieren und Dekodieren“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Kodieren und Dekodieren',
    'desc'    => 'Base64, URL, HTML, Hex, Binär, Unicode',
    'icon'    => '🔁',
    'group'   => 'Für Entwickler',
    'order'   => 20,
    'kw'      => 'base64 url encode decode html entities hex',
    'new'     => true,
    'bangs'   => ['b64' => '', 'base64' => ''],
    'access'  => 'public',
    'advice'  => 'Läuft ganz im Browser, der Server hat damit keine Arbeit. Kann öffentlich bleiben.',
    'app'     => true,
    'offline' => true,
    'uses'    => ['kit/dev'],
    'scripts' => ['kodieren.js'],
];
