<?php defined('SM_VERSION') || exit;
/** Werkzeug „Zahlensysteme“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Zahlensysteme',
    'desc'    => 'Binär, Oktal, Dezimal, Hex, beliebige Basis',
    'icon'    => '🔣',
    'group'   => 'Für Entwickler',
    'order'   => 100,
    'kw'      => 'binär hex oktal dezimal basis zahlensystem',
    'new'     => true,
    'access'  => 'public',
    'advice'  => 'Läuft ganz im Browser, der Server hat damit keine Arbeit. Kann öffentlich bleiben.',
    'app'     => true,
    'offline' => true,
    'uses'    => ['kit/dev'],
    'scripts' => ['zahlen.js'],
];
