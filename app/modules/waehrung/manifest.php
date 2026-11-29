<?php defined('SM_VERSION') || exit;
/** Werkzeug „Währungen“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Währungen',
    'desc'    => 'Tageskurse der EZB, mehrere Währungen, Kursverlauf',
    'icon'    => '💶',
    'group'   => 'Rechnen und Umrechnen',
    'order'   => 40,
    'kw'      => 'währung euro dollar kurs wechselkurs ezb',
    'access'  => 'public',
    'advice'  => 'Die Kurse holt der Server einmal am Tag von der EZB, mehr Last entsteht nicht. Der Kursverlauf bleibt Konten vorbehalten. Öffentlich unbedenklich.',
    'app'     => true,
    'uses'    => ['kit/calc'],
    'scripts' => ['waehrung.js'],
    'api'     => ['fxhist' => ['login' => true, 'rate' => [30, 300]]],
    'instant' => 80,
    'help'    => [
        ['Währungen (Kurse der EZB, einmal am Tag aktualisiert)', ['100 usd in eur', '50 chf in eur', '20 € in £', '1000 jpy to usd', '100 usd']],
    ],
];
