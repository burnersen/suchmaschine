<?php defined('SM_VERSION') || exit;
/** Werkzeug „Zinsen, Sparplan, Kredit“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Zinsen, Sparplan, Kredit',
    'desc'    => 'Zinseszins, monatlich sparen, Kreditrate und Tilgungsplan',
    'icon'    => '📈',
    'group'   => 'Rechnen und Umrechnen',
    'order'   => 50,
    'kw'      => 'zinsen zinseszins sparplan kredit rate tilgung darlehen',
    'new'     => true,
    'access'  => 'public',
    'advice'  => 'Läuft ganz im Browser, der Server hat damit keine Arbeit. Kann öffentlich bleiben.',
    'app'     => true,
    'offline' => true,
    'uses'    => ['kit/calc'],
    'scripts' => ['finanzen.js'],
];
