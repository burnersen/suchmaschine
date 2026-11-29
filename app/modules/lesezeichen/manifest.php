<?php defined('SM_VERSION') || exit;
/** Werkzeug „Lesezeichen aufräumen“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Lesezeichen aufräumen',
    'desc'    => 'Browser-Export hochladen, Doppelte und tote Links finden',
    'icon'    => '🔖',
    'group'   => 'Netz und Web',
    'order'   => 90,
    'kw'      => 'lesezeichen bookmarks favoriten doppelt tot aufräumen export',
    'new'     => true,
    'access'  => 'public',
    'advice'  => 'Die Datei bleibt im Browser. Das Prüfen der Links fragt den Server und geht nur mit Konto. Kann öffentlich bleiben.',
    'app'     => true,
    'uses'    => ['kit/net'],
    'scripts' => ['lesezeichen.js'],
];
