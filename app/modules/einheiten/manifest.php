<?php defined('SM_VERSION') || exit;
/** Werkzeug „Einheiten“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Einheiten',
    'desc'    => 'Länge, Gewicht, Temperatur, Verbrauch und mehr, live',
    'icon'    => '📏',
    'group'   => 'Rechnen und Umrechnen',
    'order'   => 30,
    'kw'      => 'einheiten umrechnen meter meilen kilo pfund grad',
    'access'  => 'public',
    'advice'  => 'Läuft ganz im Browser, der Server hat damit keine Arbeit. Kann öffentlich bleiben.',
    'app'     => true,
    'uses'    => ['kit/calc'],
    'scripts' => ['einheiten.js'],
    'instant' => 85,
];
