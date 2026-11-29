<?php defined('SM_VERSION') || exit;
/** Werkzeug „Nummern-Detektiv“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Nummern-Detektiv',
    'desc'    => 'IBAN, EAN, ISBN, IMEI prüfen, mit Prüfziffer und Zahlendreher-Suche',
    'icon'    => '🔢',
    'group'   => 'QR-Codes und Scanner',
    'order'   => 40,
    'kw'      => 'iban ean isbn imei prüfziffer gtin upc pzn kreditkarte',
    'new'     => true,
    'bangs'   => ['iban' => 'q', 'ean' => 'q', 'isbn' => 'q'],
    'access'  => 'public',
    'advice'  => 'Läuft ganz im Browser, der Server hat damit keine Arbeit. Kann öffentlich bleiben.',
    'app'     => true,
    'offline' => true,
    'uses'    => ['cf/qr', 'cf/render', 'cf/bars', 'cf/numbers', 'cf/gs1', 'cf/ticket', 'cf/parse', 'cf/store', 'cf/engine', 'cf/create'],
    'scripts' => ['nummern.js'],
    'wasm'    => true,
];
