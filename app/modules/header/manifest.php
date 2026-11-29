<?php defined('SM_VERSION') || exit;
/** Werkzeug „Header und Weiterleitungen“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Header und Weiterleitungen',
    'desc'    => 'HTTP-Kopfzeilen, Weiterleitungskette, Sicherheits-Check',
    'icon'    => '📨',
    'group'   => 'Netz und Web',
    'order'   => 30,
    'kw'      => 'http header weiterleitung redirect sicherheit hsts csp',
    'new'     => true,
    'bangs'   => ['header' => 'q'],
    'access'  => 'login',
    'advice'  => 'Ruft fremde Server von deinem Server aus ab. Öffentlich könnte das jemand ausnutzen, um über deinen Server andere Seiten abzufragen. Empfehlung: nur mit Konto.',
    'app'     => true,
    'uses'    => ['kit/net'],
    'scripts' => ['header.js'],
    'api'     => ['headers' => ['rate' => [30, 300]]],
];
