<?php defined('SM_VERSION') || exit;
/** Werkzeug „Text vergleichen“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Text vergleichen',
    'desc'    => 'Unterschiede zwischen zwei Texten, zeilen- und wortweise',
    'icon'    => '🆚',
    'group'   => 'Für Entwickler',
    'order'   => 80,
    'kw'      => 'diff vergleichen unterschiede text',
    'new'     => true,
    'access'  => 'public',
    'advice'  => 'Läuft ganz im Browser, der Server hat damit keine Arbeit. Kann öffentlich bleiben.',
    'app'     => true,
    'offline' => true,
    'uses'    => ['kit/dev'],
    'scripts' => ['diff.js'],
];
