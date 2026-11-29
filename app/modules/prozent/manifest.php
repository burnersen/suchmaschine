<?php defined('SM_VERSION') || exit;
/** Werkzeug „Prozent und MwSt“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Prozent und MwSt',
    'desc'    => 'Brutto/Netto, Rabatt, Prozent-Veränderung, Dreisatz',
    'icon'    => '💯',
    'group'   => 'Rechnen und Umrechnen',
    'order'   => 20,
    'kw'      => 'prozent mwst mehrwertsteuer brutto netto rabatt dreisatz',
    'new'     => true,
    'bangs'   => ['mwst' => '', 'vat' => ''],
    'access'  => 'public',
    'advice'  => 'Läuft ganz im Browser, der Server hat damit keine Arbeit. Kann öffentlich bleiben.',
    'app'     => true,
    'offline' => true,
    'uses'    => ['kit/calc'],
    'scripts' => ['prozent.js'],
];
