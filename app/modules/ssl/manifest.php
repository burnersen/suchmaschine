<?php defined('SM_VERSION') || exit;
/** Werkzeug „SSL-Zertifikat“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'SSL-Zertifikat',
    'desc'    => 'Gültig bis wann, von wem, für welche Namen',
    'icon'    => '🔒',
    'group'   => 'Netz und Web',
    'order'   => 40,
    'kw'      => 'ssl tls zertifikat https ablauf lets encrypt',
    'new'     => true,
    'bangs'   => ['ssl' => 'q'],
    'access'  => 'login',
    'advice'  => 'Ruft fremde Server von deinem Server aus ab. Öffentlich könnte das jemand ausnutzen, um über deinen Server andere Seiten abzufragen. Empfehlung: nur mit Konto.',
    'app'     => true,
    'uses'    => ['kit/net'],
    'scripts' => ['ssl.js'],
    'api'     => ['ssl' => ['rate' => [30, 300]]],
];
