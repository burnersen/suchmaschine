<?php defined('SM_VERSION') || exit;
/** Werkzeug „Subnetz-Rechner“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Subnetz-Rechner',
    'desc'    => 'IPv4 und IPv6, CIDR, Netz, Broadcast, Bereich',
    'icon'    => '🕸️',
    'group'   => 'Für Entwickler',
    'order'   => 110,
    'kw'      => 'subnetz cidr netzmaske ipv4 ipv6 broadcast',
    'new'     => true,
    'access'  => 'public',
    'advice'  => 'Läuft ganz im Browser, der Server hat damit keine Arbeit. Kann öffentlich bleiben.',
    'app'     => true,
    'offline' => true,
    'uses'    => ['kit/dev'],
    'scripts' => ['subnetz.js'],
];
