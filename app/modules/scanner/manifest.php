<?php defined('SM_VERSION') || exit;
/** Werkzeug „Scanner“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Scanner',
    'desc'    => 'QR- und Barcodes mit Kamera oder aus Bildern lesen, mit Link-Röntgen',
    'icon'    => '📷',
    'group'   => 'QR-Codes und Scanner',
    'order'   => 20,
    'kw'      => 'scan kamera webcam barcode ean isbn lesen quishing',
    'new'     => true,
    'bangs'   => ['scan' => ''],
    'access'  => 'public',
    'advice'  => 'Läuft ganz im Browser, die Kamera bleibt auf dem Gerät. Nur das Link-Röntgen fragt den Server und braucht ein Konto. Kann öffentlich bleiben.',
    'app'     => true,
    'offline' => true,
    'uses'    => ['cf/qr', 'cf/render', 'cf/bars', 'cf/numbers', 'cf/gs1', 'cf/ticket', 'cf/parse', 'cf/store', 'cf/engine'],
    'scripts' => ['scanner.js'],
    'wasm'    => true,
    'camera'  => true,
];
