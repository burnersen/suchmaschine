<?php defined('SM_VERSION') || exit;
/** Werkzeug „QR-Studio“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'QR-Studio',
    'desc'    => 'WLAN, Kontakt, GiroCode, Termin und mehr, mit Farben, Logo und Lesetest',
    'icon'    => '🔳',
    'group'   => 'QR-Codes und Scanner',
    'order'   => 10,
    'kw'      => 'qr code generator barcode wlan wifi vcard girocode design logo',
    'new'     => true,
    'bangs'   => ['qr' => 'text'],
    'access'  => 'public',
    'advice'  => 'Läuft ganz im Browser. Nur „dynamische Codes“ (über Kurzlinks) brauchen ein Konto. Kann öffentlich bleiben.',
    'app'     => true,
    'offline' => true,
    'uses'    => ['cf/qr', 'cf/render', 'cf/bars', 'cf/numbers', 'cf/gs1', 'cf/ticket', 'cf/parse', 'cf/store', 'cf/engine', 'cf/print', 'cf/create'],
    'scripts' => ['qr.js'],
    'wasm'    => true,
    'instant' => 16,
    'help'    => [
        ['QR-Code für eine Adresse oder einen Text', ['qr https://example.org', 'qr WLAN-Passwort ist geheim'], ['qr https://example.org', 'qr hello world']],
    ],
];
