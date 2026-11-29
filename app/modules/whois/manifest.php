<?php defined('SM_VERSION') || exit;
/** Werkzeug „WHOIS“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'WHOIS',
    'desc'    => 'Wem gehört eine Domain oder IP? Über RDAP',
    'icon'    => '🪪',
    'group'   => 'Netz und Web',
    'order'   => 60,
    'kw'      => 'whois rdap domain registrar ablauf inhaber ip netz',
    'new'     => true,
    'bangs'   => ['whois' => 'q'],
    'access'  => 'login',
    'advice'  => 'Ruft fremde Server von deinem Server aus ab. Öffentlich könnte das jemand ausnutzen, um über deinen Server andere Seiten abzufragen. Empfehlung: nur mit Konto.',
    'app'     => true,
    'uses'    => ['kit/net'],
    'scripts' => ['whois.js'],
    'api'     => ['whois' => ['rate' => [20, 300]]],
];
