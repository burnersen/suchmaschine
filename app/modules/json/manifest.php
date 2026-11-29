<?php defined('SM_VERSION') || exit;
/** Werkzeug „JSON“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'JSON',
    'desc'    => 'Formatieren, prüfen, verkleinern, nach CSV',
    'icon'    => '🧾',
    'group'   => 'Für Entwickler',
    'order'   => 10,
    'kw'      => 'json formatieren validieren minify csv',
    'new'     => true,
    'bangs'   => ['json' => 'text'],
    'access'  => 'public',
    'advice'  => 'Läuft ganz im Browser, der Server hat damit keine Arbeit. Kann öffentlich bleiben.',
    'app'     => true,
    'offline' => true,
    'uses'    => ['kit/dev'],
    'scripts' => ['json.js'],
];
