<?php defined('SM_VERSION') || exit;
/** Werkzeug „Rechner“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Rechner',
    'desc'    => 'Rechnet beim Tippen, mit Verlauf und wissenschaftlichen Funktionen',
    'icon'    => '🧮',
    'group'   => 'Rechnen und Umrechnen',
    'order'   => 10,
    'kw'      => 'rechner taschenrechner rechnen sinus wurzel',
    'bangs'   => ['calc' => 'x', 'rechner' => 'x'],
    'access'  => 'public',
    'advice'  => 'Läuft ganz im Browser, der Server hat damit keine Arbeit. Kann öffentlich bleiben.',
    'app'     => true,
    'uses'    => ['kit/calc'],
    'scripts' => ['rechner.js'],
    'instant' => 90,
];
