<?php defined('SM_VERSION') || exit;
/** Werkzeug „Link-Vorschau“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Link-Vorschau',
    'desc'    => 'So sieht dein Link in Messengern und sozialen Netzen aus',
    'icon'    => '🖼️',
    'group'   => 'Netz und Web',
    'order'   => 80,
    'kw'      => 'link vorschau open graph og image whatsapp twitter meta',
    'new'     => true,
    'bangs'   => ['vorschau' => 'q'],
    'access'  => 'login',
    'advice'  => 'Ruft fremde Server von deinem Server aus ab. Öffentlich könnte das jemand ausnutzen, um über deinen Server andere Seiten abzufragen. Empfehlung: nur mit Konto.',
    'app'     => true,
    'uses'    => ['kit/net'],
    'scripts' => ['vorschau.js'],
    'api'     => ['preview' => ['rate' => [30, 300]]],
];
