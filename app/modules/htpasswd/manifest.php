<?php defined('SM_VERSION') || exit;
/** Werkzeug „.htpasswd-Generator“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => '.htpasswd-Generator',
    'desc'    => 'Zugangsschutz für Ordner auf dem Webspace',
    'icon'    => '🧱',
    'group'   => 'Für Entwickler',
    'order'   => 130,
    'kw'      => 'htpasswd htaccess passwortschutz apache bcrypt',
    'new'     => true,
    'access'  => 'login',
    'advice'  => 'Rechnet Passwort-Prüfsummen auf dem Server, das kostet Rechenzeit. Empfehlung: nur mit Konto.',
    'app'     => true,
    'uses'    => ['kit/dev'],
    'scripts' => ['htpasswd.js'],
    'api'     => ['htpasswd' => ['rate' => [20, 300]]],
];
