<?php defined('SM_VERSION') || exit;
/** Werkzeug „Sprit und Rechnung teilen“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Sprit und Rechnung teilen',
    'desc'    => 'Fahrtkosten, Kosten pro Person, Trinkgeld',
    'icon'    => '⛽',
    'group'   => 'Rechnen und Umrechnen',
    'order'   => 60,
    'kw'      => 'sprit benzin fahrtkosten verbrauch rechnung teilen trinkgeld',
    'new'     => true,
    'access'  => 'public',
    'advice'  => 'Läuft ganz im Browser, der Server hat damit keine Arbeit. Kann öffentlich bleiben.',
    'app'     => true,
    'offline' => true,
    'uses'    => ['kit/calc'],
    'scripts' => ['kosten.js'],
];
