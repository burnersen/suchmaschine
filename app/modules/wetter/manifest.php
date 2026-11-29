<?php defined('SM_VERSION') || exit;
/** Werkzeug „Wetter“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Wetter',
    'desc'    => 'Vorhersage, Stunden, 7 Tage und Unwetterwarnungen',
    'icon'    => '🌦️',
    'group'   => 'Alltag und Zufall',
    'order'   => 30,
    'kw'      => 'wetter vorhersage regen warnung dwd',
    'bangs'   => ['wetter' => 'ort', 'weather' => 'ort'],
    'access'  => 'public',
    'advice'  => 'Fragt Wetterdienste über deinen Server ab. Für Gäste ist das auf 30 Abfragen pro Stunde und Adresse begrenzt. Öffentlich vertretbar.',
    'instant' => 26,
    'help'    => [
        ['Wetter mit Vorhersage (DWD über Bright Sky, Open-Meteo oder wttr.in)', ['wetter berlin', 'wetter in hamburg', 'wetter'], ['weather london', 'weather in paris', 'weather']],
    ],
];
