<?php defined('SM_VERSION') || exit;
/** Werkzeug „QR drucken“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'QR drucken',
    'desc'    => 'WLAN-Schild, Tischkarte, Visitenkarte, Etiketten mit Seriennummern',
    'icon'    => '🖨️',
    'group'   => 'QR-Codes und Scanner',
    'order'   => 30,
    'kw'      => 'drucken etiketten aufsteller visitenkarte avery herma label print',
    'new'     => true,
    'access'  => 'public',
    'advice'  => 'Läuft ganz im Browser, der Server hat damit keine Arbeit. Kann öffentlich bleiben.',
    'app'     => true,
    'offline' => true,
    'uses'    => ['cf/qr', 'cf/render', 'cf/bars', 'cf/numbers', 'cf/gs1', 'cf/ticket', 'cf/parse', 'cf/store', 'cf/engine', 'cf/print', 'cf/create'],
    'scripts' => ['qrdruck.js'],
    'wasm'    => true,
];
