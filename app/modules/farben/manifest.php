<?php defined('SM_VERSION') || exit;
/** Werkzeug „Farben“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Farben',
    'desc'    => 'HEX, RGB, HSL umrechnen, Kontrast nach WCAG, Paletten',
    'icon'    => '🎨',
    'group'   => 'Für Entwickler',
    'order'   => 90,
    'kw'      => 'farbe hex rgb hsl kontrast wcag palette',
    'new'     => true,
    'bangs'   => ['farbe' => '', 'color' => ''],
    'access'  => 'public',
    'advice'  => 'Läuft ganz im Browser, der Server hat damit keine Arbeit. Kann öffentlich bleiben.',
    'app'     => true,
    'offline' => true,
    'uses'    => ['kit/dev'],
    'scripts' => ['farben.js'],
];
