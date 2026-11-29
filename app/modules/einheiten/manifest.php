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
    'offline' => true,
    'uses'    => ['kit/calc'],
    'scripts' => ['einheiten.js'],
    'instant' => 85,
    'help'    => [
        ['Einheiten: Länge, Gewicht, Temperatur, Daten, Volumen, Fläche, Tempo, Zeit', ['10 km in meilen', '5 kg in lb', '20 °c in f', '1 gib in mb', '3 l in gal', '100 km/h in mph', '2 h in min'], ['10 km in miles', '5 kg in lb', '20 °c in f', '1 gib in mb', '3 l in gal', '100 km/h in mph', '2 h in min']],
    ],
];
