<?php defined('SM_VERSION') || exit;
/** Werkzeug „Text-Werkzeuge“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Text-Werkzeuge',
    'desc'    => 'Zählen, Groß/klein, Slug, sortieren, Duplikate, Lorem ipsum',
    'icon'    => '✂️',
    'group'   => 'Für Entwickler',
    'order'   => 140,
    'kw'      => 'text zeichen zählen wörter slug sortieren duplikate lorem ipsum',
    'access'  => 'public',
    'rare'    => true,
    'advice'  => 'Läuft ganz im Browser, der Server hat damit keine Arbeit. Kann öffentlich bleiben.',
    'app'     => true,
    'offline' => true,
    'uses'    => ['kit/dev'],
    'scripts' => ['textwerk.js'],
];
