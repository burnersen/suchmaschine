<?php defined('SM_VERSION') || exit;
/** Werkzeug „Regex-Tester“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Regex-Tester',
    'desc'    => 'Muster testen, Treffer und Gruppen markiert, Ersetzen',
    'icon'    => '🔍',
    'group'   => 'Für Entwickler',
    'order'   => 60,
    'kw'      => 'regex regulärer ausdruck pattern test ersetzen',
    'new'     => true,
    'access'  => 'public',
    'advice'  => 'Läuft ganz im Browser, der Server hat damit keine Arbeit. Kann öffentlich bleiben.',
    'app'     => true,
    'offline' => true,
    'uses'    => ['kit/dev'],
    'scripts' => ['regex.js'],
];
