<?php defined('SM_VERSION') || exit;
/** Werkzeug „Ist die Seite down?“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Ist die Seite down?',
    'desc'    => 'Erreichbar oder nur bei dir gestört?',
    'icon'    => '🚦',
    'group'   => 'Netz und Web',
    'order'   => 20,
    'kw'      => 'down erreichbar online offline störung status',
    'new'     => true,
    'bangs'   => ['down' => 'q'],
    'access'  => 'login',
    'advice'  => 'Ruft fremde Server von deinem Server aus ab. Öffentlich könnte das jemand ausnutzen, um über deinen Server andere Seiten abzufragen. Empfehlung: nur mit Konto.',
    'app'     => true,
    'uses'    => ['kit/net'],
    'scripts' => ['down.js'],
    'api'     => ['down' => ['rate' => [30, 300]]],
];
