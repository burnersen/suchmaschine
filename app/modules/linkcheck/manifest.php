<?php defined('SM_VERSION') || exit;
/** Werkzeug „Link-Checker“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Link-Checker',
    'desc'    => 'Viele Links auf einmal prüfen: tot, umgeleitet, ok',
    'icon'    => '🩺',
    'group'   => 'Netz und Web',
    'order'   => 70,
    'kw'      => 'link check tote links 404 weiterleitung',
    'new'     => true,
    'bangs'   => ['linkcheck' => 'text'],
    'access'  => 'login',
    'advice'  => 'Ruft fremde Server von deinem Server aus ab. Öffentlich könnte das jemand ausnutzen, um über deinen Server andere Seiten abzufragen. Empfehlung: nur mit Konto.',
    'app'     => true,
    'uses'    => ['kit/net'],
    'scripts' => ['linkcheck.js'],
];
