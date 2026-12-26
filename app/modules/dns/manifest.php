<?php defined('SM_VERSION') || exit;
/** Werkzeug „DNS-Abfrage“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'   => 'DNS-Abfrage',
    'desc'   => 'A, AAAA, MX, TXT, NS, CAA, dazu SPF und DMARC',
    'icon'   => '🧭',
    'group'  => 'Netz und Web',
    'order'  => 50,
    'kw'     => 'dns mx txt spf dmarc nameserver',
    'bangs'  => ['dns' => 'q'],
    'access' => 'login',
    'rare'    => true,
    'advice' => 'Ruft fremde Server von deinem Server aus ab. Öffentlich könnte das jemand ausnutzen, um über deinen Server andere Seiten abzufragen. Empfehlung: nur mit Konto.',
    'app'     => true,
    'uses'    => ['kit/net'],
    'scripts' => ['dns.js'],
    'api'     => ['dns' => ['rate' => [30, 300]]],
];
